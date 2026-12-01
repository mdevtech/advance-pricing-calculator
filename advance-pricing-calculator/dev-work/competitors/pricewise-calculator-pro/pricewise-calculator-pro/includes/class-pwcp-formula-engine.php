<?php
/**
 * Formula Engine (v2)
 *
 * Server-side price evaluation shared by the live AJAX calculator and the
 * WooCommerce add-to-cart recompute. The server is the single source of truth
 * for price; the browser-submitted price is never trusted.
 *
 * Safe by construction: NO eval(). The formula is turned into tokens and read
 * by a small recursive-descent parser. Field keys are replaced with their
 * numeric values first; only numbers, a fixed set of functions, math operators,
 * comparisons and AND/OR remain.
 *
 * Supported in formulas:
 *   - math:        + - * / %  and parentheses ( )
 *   - functions:   if(cond, a, b), min(...), max(...), round(x [,decimals]),
 *                  ceil(x), floor(x), abs(x), sqrt(x), pow(base, exp)
 *   - comparisons: >  <  >=  <=  ==  !=
 *   - logic:       and / && , or / || , not / !
 *
 * @package PriceWise_Calculator_Pro
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PWCP_Formula_Engine {

	/**
	 * Reserved words that must NOT be treated as (unfilled) field variables.
	 *
	 * @var string[]
	 */
	private static $reserved = array( 'if', 'min', 'max', 'round', 'ceil', 'floor', 'abs', 'sqrt', 'pow', 'and', 'or', 'not', 'mod' );

	/**
	 * Evaluate a calculator formula against submitted field values.
	 *
	 * @param string $formula Raw formula (field keys + operators/functions).
	 * @param array  $values  Map of field_key => value (string or array).
	 * @param array  $fields  Field row objects for the calculator.
	 * @return float Calculated price (callers should clamp to >= 0).
	 */
	public static function calculate( $formula, $values, $fields ) {
		$values = is_array( $values ) ? $values : array();
		$fields = is_array( $fields ) ? $fields : array();

		// Resolve every submitted value to a single number (arrays are summed).
		$resolved = array();
		foreach ( $values as $key => $value ) {
			$resolved[ $key ] = self::resolve_value( $key, $value, $fields );
		}

		// Sum each field's contribution. A field with a "price per unit" rate is
		// multiplied by it (so "area x rate" works with no formula at all); fields
		// without a rate add as-is. Rates are only used here, in the no-formula sum —
		// when a custom formula is set, the formula controls the maths instead.
		$fallback_sum = 0.0;
		foreach ( $resolved as $key => $num ) {
			$fallback_sum += $num * self::field_rate( $key, $fields );
		}

		if ( '' === trim( (string) $formula ) ) {
			return (float) $fallback_sum;
		}

		try {
			$processed = (string) $formula;

			// 1) Replace submitted field keys with their numeric values.
			foreach ( $resolved as $key => $num ) {
				$processed = preg_replace(
					'/\b' . preg_quote( $key, '/' ) . '\b/',
					self::num_to_string( $num ),
					$processed
				);
			}

			// 2) Any remaining identifiers that are field keys the user has not
			//    filled in yet get a neutral default (1 for * or /, else 0).
			//    Function names and logic keywords are skipped.
			preg_match_all( '/[a-zA-Z_][a-zA-Z0-9_]*/', $processed, $matches );
			foreach ( array_unique( $matches[0] ) as $ident ) {
				if ( in_array( strtolower( $ident ), self::$reserved, true ) ) {
					continue;
				}
				$default   = self::smart_default_value( $ident, $processed );
				$processed = preg_replace( '/\b' . preg_quote( $ident, '/' ) . '\b/', $default, $processed );
			}

			// 3) Parse + evaluate (no eval()).
			$parser = new PWCP_Formula_Parser( $processed );
			$result = $parser->evaluate();

			if ( ! is_numeric( $result ) || ! is_finite( (float) $result ) ) {
				return (float) $fallback_sum;
			}

			return (float) $result;

		} catch ( \Throwable $e ) {
			// Any tokenizing/parsing/math error falls back to a safe sum.
			return (float) $fallback_sum;
		}
	}

	/**
	 * Resolve a submitted value (single or array) to a numeric contribution.
	 *
	 * @param string $field_key Field key.
	 * @param mixed  $value     Submitted value (string or array).
	 * @param array  $fields    Field row objects.
	 * @return float
	 */
	protected static function resolve_value( $field_key, $value, $fields ) {
		if ( is_array( $value ) ) {
			$sum = 0.0;
			foreach ( $value as $item ) {
				$sum += self::resolve_single( $field_key, $item, $fields );
			}
			return $sum;
		}

		return self::resolve_single( $field_key, $value, $fields );
	}

	/**
	 * Apply calculator-level pricing rules to a computed price: a minimum charge
	 * (floor) and a one-time setup fee. Read from the calculator's settings JSON.
	 * Rules only apply once there is a real price (> 0) so an empty calculator does
	 * not show the minimum before anything is configured.
	 *
	 * @param float  $price      Price from the formula.
	 * @param object $calculator Calculator row (its ->settings holds the rules).
	 * @return float
	 */
	public static function apply_price_rules( $price, $calculator ) {
		$price = (float) $price;
		if ( $price <= 0 ) {
			return $price;
		}

		$settings = array();
		if ( $calculator && ! empty( $calculator->settings ) ) {
			$decoded = json_decode( $calculator->settings, true );
			if ( is_array( $decoded ) ) {
				$settings = $decoded;
			}
		}

		$min   = ( isset( $settings['min_charge'] ) && is_numeric( $settings['min_charge'] ) ) ? (float) $settings['min_charge'] : 0.0;
		$setup = ( isset( $settings['setup_fee'] ) && is_numeric( $settings['setup_fee'] ) ) ? (float) $settings['setup_fee'] : 0.0;

		if ( $min > 0 && $price < $min ) {
			$price = $min;
		}
		if ( $setup > 0 ) {
			$price += $setup;
		}

		return $price;
	}

	/**
	 * Read the calculator's variable-product pricing mode.
	 *
	 * Controls how a variable product's selected-variation price (the "base price")
	 * combines with the calculator result:
	 *   - replace (default): ignore the base price; the calculator is the whole price.
	 *   - add:               final = calculator result + base price.
	 *   - formula:           expose the base price to the formula as `base_price`.
	 *
	 * @param object $calculator Calculator row (its ->settings holds the mode).
	 * @return string One of 'replace', 'add', 'formula'.
	 */
	public static function get_price_mode( $calculator ) {
		$settings = array();
		if ( $calculator && ! empty( $calculator->settings ) ) {
			$decoded = json_decode( $calculator->settings, true );
			if ( is_array( $decoded ) ) {
				$settings = $decoded;
			}
		}
		$mode = isset( $settings['variation_price_mode'] ) ? sanitize_text_field( $settings['variation_price_mode'] ) : 'replace';
		return in_array( $mode, array( 'replace', 'add', 'formula' ), true ) ? $mode : 'replace';
	}

	/**
	 * Full price pipeline in one place: base formula, base-price handling, add-ons,
	 * then calculator-level rules. Both the live calculator and the add-to-cart
	 * recompute call this so they always agree.
	 *
	 * Order: formula (with base_price injected in "formula" mode) -> add base price
	 * ("add" mode) -> add-ons (so a percentage add-on like a rush fee covers the base
	 * too) -> minimum charge + setup fee.
	 *
	 * @param object $calculator Calculator row.
	 * @param array  $values     Map of field_key => submitted value.
	 * @param array  $fields     Field row objects.
	 * @param float  $base_price The selected variation's price (0 for simple products).
	 * @return float Calculated price (callers should clamp to >= 0).
	 */
	public static function compute_total( $calculator, $values, $fields, $base_price = 0.0 ) {
		$values     = is_array( $values ) ? $values : array();
		$fields     = is_array( $fields ) ? $fields : array();
		$base_price = max( 0.0, (float) $base_price );

		$mode = self::get_price_mode( $calculator );

		// In "formula" mode the admin can reference `base_price` in the formula, so
		// hand it in as a value. We do not override a real field named base_price.
		if ( 'formula' === $mode && ! isset( $values['base_price'] ) ) {
			$values['base_price'] = $base_price;
		}

		$price = (float) self::calculate( $calculator->formula ?? '', $values, $fields );

		// In "add" mode the variation price is the base the calculator builds on.
		if ( 'add' === $mode ) {
			$price += $base_price;
		}

		$price = (float) self::apply_price_rules( $price, $calculator );

		return $price;
	}

	/**
	 * Build an itemised breakdown of the price for the customer.
	 *
	 * Returns the separable parts only — the base/configured price, each selected
	 * add-on, the minimum-charge top-up, and the setup fee — plus the total. The
	 * lines deliberately sum to the same total as compute_total(); we never try to
	 * split an arbitrary formula into per-field pieces (that can't be done honestly).
	 *
	 * @param object $calculator Calculator row.
	 * @param array  $values     Map of field_key => value.
	 * @param array  $fields     Field row objects.
	 * @param float  $base_price Selected variation price (0 for simple products).
	 * @return array{lines: array<int, array{label:string, amount:float}>, total: float}
	 */
	public static function breakdown( $calculator, $values, $fields, $base_price = 0.0 ) {
		$values     = is_array( $values ) ? $values : array();
		$fields     = is_array( $fields ) ? $fields : array();
		$base_price = max( 0.0, (float) $base_price );
		$mode       = self::get_price_mode( $calculator );

		if ( 'formula' === $mode && ! isset( $values['base_price'] ) ) {
			$values['base_price'] = $base_price;
		}

		$core = (float) self::calculate( $calculator->formula ?? '', $values, $fields );
		if ( 'add' === $mode ) {
			$core += $base_price;
		}

		$lines = array();
		if ( abs( round( $core, 2 ) ) > 0 ) {
			$lines[] = array(
				'label'  => __( 'Price', 'pricewise-calculator-pro' ),
				'amount' => round( $core, 2 ),
			);
		}

		$price = $core;

		// Calculator rules (min charge floor, setup fee), only when there's a real price.
		$settings = array();
		if ( $calculator && ! empty( $calculator->settings ) ) {
			$decoded = json_decode( $calculator->settings, true );
			if ( is_array( $decoded ) ) {
				$settings = $decoded;
			}
		}
		$min   = ( isset( $settings['min_charge'] ) && is_numeric( $settings['min_charge'] ) ) ? (float) $settings['min_charge'] : 0.0;
		$setup = ( isset( $settings['setup_fee'] ) && is_numeric( $settings['setup_fee'] ) ) ? (float) $settings['setup_fee'] : 0.0;

		if ( $price > 0 ) {
			if ( $min > 0 && $price < $min ) {
				$lines[] = array(
					'label'  => __( 'Minimum charge', 'pricewise-calculator-pro' ),
					'amount' => round( $min - $price, 2 ),
				);
				$price = $min;
			}
			if ( $setup > 0 ) {
				$lines[] = array(
					'label'  => __( 'Setup fee', 'pricewise-calculator-pro' ),
					'amount' => round( $setup, 2 ),
				);
				$price += $setup;
			}
		}

		return array(
			'lines' => $lines,
			'total' => round( $price, 2 ),
		);
	}

	/**
	 * Resolve one option/value to a number.
	 *
	 * Handles three cases:
	 *  - already numeric (radio/dropdown/number/slider post numeric values)
	 *  - checkbox "opt_N" -> the Nth option's price (this fixes the old bug where
	 *    checkboxes always added 0)
	 *  - legacy label match against "Label|Value" options
	 *
	 * @param string $field_key Field key.
	 * @param mixed  $item      Single submitted value.
	 * @param array  $fields    Field row objects.
	 * @return float
	 */
	protected static function resolve_single( $field_key, $item, $fields ) {
		$field      = self::find_field( $field_key, $fields );
		$field_type = $field ? sanitize_text_field( $field->field_type ?? '' ) : '';

		// Number fields submit a numeric value directly.
		if ( is_numeric( $item ) ) {
			return (float) $item;
		}

		if ( ! $field ) {
			return 0.0;
		}

		$item          = (string) $item;
		$field_options = $field->field_options ?? '';

		if ( ! in_array( $field_type, array( 'dropdown', 'radio', 'checkbox' ), true ) || '' === $field_options ) {
			return 0.0;
		}

		$options = self::parse_options( $field_options );

		// Checkbox values arrive as "opt_0", "opt_1", ... (index into options).
		if ( preg_match( '/^opt_(\d+)$/', $item, $m ) ) {
			$index = (int) $m[1];
			return isset( $options[ $index ] ) ? (float) $options[ $index ]['value'] : 0.0;
		}

		// Legacy: match by option label.
		foreach ( $options as $option ) {
			if ( $option['label'] === $item ) {
				return (float) $option['value'];
			}
		}

		return 0.0;
	}

	/**
	 * Find a field row by its key.
	 *
	 * @param string $field_key Field key.
	 * @param array  $fields    Field row objects.
	 * @return object|null
	 */
	protected static function find_field( $field_key, $fields ) {
		foreach ( $fields as $field ) {
			if ( sanitize_key( $field->field_key ?? '' ) === $field_key ) {
				return $field;
			}
		}
		return null;
	}

	/**
	 * A field's "price per unit" rate (e.g. 4.50 per m²), used in the no-formula sum.
	 *
	 * Returns 1.0 when no rate is set, so the field contributes its plain value. A
	 * rate of exactly 0 is treated as "no rate" (1.0) so a blank/zero box never
	 * silently zeroes the field.
	 *
	 * @param string $field_key Field key.
	 * @param array  $fields    Field row objects.
	 * @return float
	 */
	protected static function field_rate( $field_key, $fields ) {
		$field = self::find_field( $field_key, $fields );
		if ( ! $field || empty( $field->field_validation ) ) {
			return 1.0;
		}
		$decoded = json_decode( $field->field_validation, true );
		if ( is_array( $decoded ) && isset( $decoded['price_per_unit'] ) && is_numeric( $decoded['price_per_unit'] ) ) {
			$rate = (float) $decoded['price_per_unit'];
			return ( 0.0 !== $rate ) ? $rate : 1.0;
		}
		return 1.0;
	}

	/**
	 * Parse a "Label|Value" options blob the same way the renderer does, so
	 * option indexes line up with the "opt_N" values the frontend submits.
	 *
	 * @param string $raw Options text (one "Label|Value" per line).
	 * @return array<int, array{label:string, value:float}>
	 */
	protected static function parse_options( $raw ) {
		$raw   = (string) $raw;
		$lines = preg_split( '/\r\n|\r|\n/', $raw );
		$out   = array();

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}

			// Label | Value | Swatch — the optional 3rd part (a colour/image swatch) is
			// not part of pricing, so split into 3 and ignore it here.
			$parts     = explode( '|', $line, 3 );
			$label     = isset( $parts[0] ) ? trim( wp_strip_all_tags( $parts[0] ) ) : '';
			$value_raw = isset( $parts[1] ) ? trim( $parts[1] ) : '';
			$value_raw = str_replace( ',', '.', $value_raw );
			$value     = is_numeric( $value_raw ) ? (float) $value_raw : 0.0;

			$out[] = array(
				'label' => $label,
				'value' => $value,
			);
		}

		return $out;
	}

	/**
	 * Neutral default for a field the user has not filled in: 1 after * or /,
	 * otherwise 0. Keeps partial formulas sensible during live calculation.
	 *
	 * @param string $var     Identifier.
	 * @param string $formula Processed formula.
	 * @return string
	 */
	protected static function smart_default_value( $var, $formula ) {
		$pattern = '/([*\/])\s*' . preg_quote( $var, '/' ) . '\b/';
		if ( preg_match( $pattern, $formula ) ) {
			return '1';
		}
		return '0';
	}

	/**
	 * Format a float as a plain parseable string (no scientific notation,
	 * no trailing zeros), preserving a leading minus.
	 *
	 * @param float $num Number.
	 * @return string
	 */
	protected static function num_to_string( $num ) {
		$num = (float) $num;
		$str = number_format( $num, 6, '.', '' );

		if ( false !== strpos( $str, '.' ) ) {
			$str = rtrim( rtrim( $str, '0' ), '.' );
		}

		if ( '' === $str || '-0' === $str || '-' === $str ) {
			return '0';
		}

		return $str;
	}

	/**
	 * Check a formula's syntax (used by the admin "Validate" button). It does a
	 * dry run with every field treated as filled, so it accepts exactly what the
	 * engine can actually evaluate.
	 *
	 * @param string $formula Formula text.
	 * @return array {valid: bool, error?: string, variables: string[]}
	 */
	public static function validate( $formula ) {
		$formula = (string) $formula;

		if ( '' === trim( $formula ) ) {
			return array(
				'valid'     => true,
				'variables' => array(),
			);
		}

		if ( substr_count( $formula, '(' ) !== substr_count( $formula, ')' ) ) {
			return array(
				'valid'     => false,
				'error'     => __( 'Unbalanced parentheses ( )', 'pricewise-calculator-pro' ),
				'variables' => array(),
			);
		}

		preg_match_all( '/[a-zA-Z_][a-zA-Z0-9_]*/', $formula, $matches );
		$variables = array();
		foreach ( array_unique( $matches[0] ) as $ident ) {
			if ( ! in_array( strtolower( $ident ), self::$reserved, true ) ) {
				$variables[] = $ident;
			}
		}

		// Dry run: pretend every field is filled with 1 and confirm it parses.
		$expr = $formula;
		foreach ( $variables as $v ) {
			$expr = preg_replace( '/\b' . preg_quote( $v, '/' ) . '\b/', '1', $expr );
		}

		try {
			$parser = new PWCP_Formula_Parser( $expr );
			$parser->evaluate();
		} catch ( \Throwable $e ) {
			return array(
				'valid'     => false,
				'error'     => __( 'Formula has a syntax error - please check your operators and functions.', 'pricewise-calculator-pro' ),
				'variables' => $variables,
			);
		}

		return array(
			'valid'     => true,
			'variables' => $variables,
		);
	}

	/**
	 * Sanitize a formula for storage while preserving every character the engine
	 * understands - including comparison operators like "<" that
	 * sanitize_textarea_field() would otherwise turn into "&lt;".
	 *
	 * Output is always escaped (esc_textarea in admin, JSON-encoded on the
	 * frontend), and only admins can set formulas, so keeping these characters
	 * raw in storage is safe.
	 *
	 * @param string $raw Raw formula.
	 * @return string
	 */
	public static function sanitize_formula( $raw ) {
		$raw   = (string) $raw;
		$clean = preg_replace( '/[^0-9a-zA-Z_+\-*\/().,<>=!%&|\s]/', '', $raw );
		$clean = preg_replace( '/\s+/', ' ', $clean );
		return trim( (string) $clean );
	}
}

/**
 * Recursive-descent parser/evaluator for the numbers-and-functions expression
 * produced by PWCP_Formula_Engine. No eval(); only the whitelisted operators
 * and functions are ever executed.
 *
 * @since 1.1.0
 */
class PWCP_Formula_Parser {

	/** @var array<int, array{0:string,1:mixed}> */
	private $tokens;

	/** @var int */
	private $pos = 0;

	/**
	 * @param string $expression Numbers + operators + functions only.
	 */
	public function __construct( $expression ) {
		$this->tokens = $this->tokenize( (string) $expression );
		$this->pos    = 0;
	}

	/**
	 * Evaluate the whole expression.
	 *
	 * @return float
	 * @throws Exception On any malformed input.
	 */
	public function evaluate() {
		if ( empty( $this->tokens ) ) {
			throw new Exception( 'Empty expression' );
		}

		$value = $this->parse_or();

		if ( $this->pos < count( $this->tokens ) ) {
			throw new Exception( 'Unexpected trailing token' );
		}

		return (float) $value;
	}

	/**
	 * Break the expression into tokens.
	 *
	 * @param string $s Expression.
	 * @return array<int, array{0:string,1:mixed}>
	 * @throws Exception On an unexpected character.
	 */
	private function tokenize( $s ) {
		$tokens = array();
		$i      = 0;
		$n      = strlen( $s );

		while ( $i < $n ) {
			$c = $s[ $i ];

			if ( ctype_space( $c ) ) {
				$i++;
				continue;
			}

			// Number (supports leading dot, e.g. .5)
			if ( ctype_digit( $c ) || ( '.' === $c && $i + 1 < $n && ctype_digit( $s[ $i + 1 ] ) ) ) {
				$num = '';
				$dot = false;
				while ( $i < $n && ( ctype_digit( $s[ $i ] ) || ( '.' === $s[ $i ] && ! $dot ) ) ) {
					if ( '.' === $s[ $i ] ) {
						$dot = true;
					}
					$num .= $s[ $i ];
					$i++;
				}
				$tokens[] = array( 'num', (float) $num );
				continue;
			}

			// Identifier / keyword
			if ( ctype_alpha( $c ) || '_' === $c ) {
				$id = '';
				while ( $i < $n && ( ctype_alnum( $s[ $i ] ) || '_' === $s[ $i ] ) ) {
					$id .= $s[ $i ];
					$i++;
				}
				$low = strtolower( $id );
				if ( in_array( $low, array( 'and', 'or', 'not', 'mod' ), true ) ) {
					$tokens[] = array( 'op', $low );
				} else {
					$tokens[] = array( 'name', $id );
				}
				continue;
			}

			// Two-character operators
			$two = ( $i + 1 < $n ) ? substr( $s, $i, 2 ) : '';
			if ( in_array( $two, array( '>=', '<=', '==', '!=', '&&', '||' ), true ) ) {
				$tokens[] = array( 'op', $two );
				$i       += 2;
				continue;
			}

			// Single-character operators
			if ( false !== strpos( '+-*/%(),<>!', $c ) ) {
				$tokens[] = array( 'op', $c );
				$i++;
				continue;
			}

			throw new Exception( 'Unexpected character: ' . $c );
		}

		return $tokens;
	}

	/* ----- token helpers ----- */

	private function peek() {
		return isset( $this->tokens[ $this->pos ] ) ? $this->tokens[ $this->pos ] : null;
	}

	private function is_op( $val ) {
		$t = $this->peek();
		return $t && 'op' === $t[0] && $t[1] === $val;
	}

	private function expect_op( $val ) {
		if ( ! $this->is_op( $val ) ) {
			throw new Exception( 'Expected "' . $val . '"' );
		}
		$this->pos++;
	}

	/* ----- grammar (lowest precedence first) ----- */

	private function parse_or() {
		$left = $this->parse_and();
		while ( $this->is_op( '||' ) || $this->is_op( 'or' ) ) {
			$this->pos++;
			$right = $this->parse_and();
			$left  = ( 0 != $left || 0 != $right ) ? 1.0 : 0.0;
		}
		return $left;
	}

	private function parse_and() {
		$left = $this->parse_equality();
		while ( $this->is_op( '&&' ) || $this->is_op( 'and' ) ) {
			$this->pos++;
			$right = $this->parse_equality();
			$left  = ( 0 != $left && 0 != $right ) ? 1.0 : 0.0;
		}
		return $left;
	}

	private function parse_equality() {
		$left = $this->parse_comparison();
		while ( true ) {
			if ( $this->is_op( '==' ) ) {
				$this->pos++;
				$right = $this->parse_comparison();
				$left  = ( abs( $left - $right ) < 1e-9 ) ? 1.0 : 0.0;
			} elseif ( $this->is_op( '!=' ) ) {
				$this->pos++;
				$right = $this->parse_comparison();
				$left  = ( abs( $left - $right ) >= 1e-9 ) ? 1.0 : 0.0;
			} else {
				break;
			}
		}
		return $left;
	}

	private function parse_comparison() {
		$left = $this->parse_additive();
		while ( true ) {
			if ( $this->is_op( '>=' ) ) {
				$this->pos++;
				$left = ( $left >= $this->parse_additive() ) ? 1.0 : 0.0;
			} elseif ( $this->is_op( '<=' ) ) {
				$this->pos++;
				$left = ( $left <= $this->parse_additive() ) ? 1.0 : 0.0;
			} elseif ( $this->is_op( '>' ) ) {
				$this->pos++;
				$left = ( $left > $this->parse_additive() ) ? 1.0 : 0.0;
			} elseif ( $this->is_op( '<' ) ) {
				$this->pos++;
				$left = ( $left < $this->parse_additive() ) ? 1.0 : 0.0;
			} else {
				break;
			}
		}
		return $left;
	}

	private function parse_additive() {
		$left = $this->parse_multiplicative();
		while ( true ) {
			if ( $this->is_op( '+' ) ) {
				$this->pos++;
				$left += $this->parse_multiplicative();
			} elseif ( $this->is_op( '-' ) ) {
				$this->pos++;
				$left -= $this->parse_multiplicative();
			} else {
				break;
			}
		}
		return $left;
	}

	private function parse_multiplicative() {
		$left = $this->parse_unary();
		while ( true ) {
			if ( $this->is_op( '*' ) ) {
				$this->pos++;
				$left *= $this->parse_unary();
			} elseif ( $this->is_op( '/' ) ) {
				$this->pos++;
				$right = $this->parse_unary();
				if ( 0 == $right ) {
					throw new Exception( 'Division by zero' );
				}
				$left /= $right;
			} elseif ( $this->is_op( '%' ) || $this->is_op( 'mod' ) ) {
				$this->pos++;
				$right = $this->parse_unary();
				if ( 0 == $right ) {
					throw new Exception( 'Modulo by zero' );
				}
				$left = fmod( $left, $right );
			} else {
				break;
			}
		}
		return $left;
	}

	private function parse_unary() {
		$t = $this->peek();
		if ( $t && 'op' === $t[0] && in_array( $t[1], array( '-', '+', '!', 'not' ), true ) ) {
			$this->pos++;
			$value = $this->parse_unary();
			if ( '-' === $t[1] ) {
				return -$value;
			}
			if ( '+' === $t[1] ) {
				return $value;
			}
			return ( 0 == $value ) ? 1.0 : 0.0; // ! / not
		}
		return $this->parse_primary();
	}

	private function parse_primary() {
		$t = $this->peek();
		if ( null === $t ) {
			throw new Exception( 'Unexpected end of expression' );
		}

		if ( 'num' === $t[0] ) {
			$this->pos++;
			return (float) $t[1];
		}

		if ( 'name' === $t[0] ) {
			$this->pos++;
			if ( $this->is_op( '(' ) ) {
				$this->pos++;
				$args = $this->parse_args();
				$this->expect_op( ')' );
				return $this->call_function( strtolower( $t[1] ), $args );
			}
			// Bare identifier that was never filled in -> treat as 0.
			return 0.0;
		}

		if ( 'op' === $t[0] && '(' === $t[1] ) {
			$this->pos++;
			$value = $this->parse_or();
			$this->expect_op( ')' );
			return $value;
		}

		throw new Exception( 'Unexpected token' );
	}

	private function parse_args() {
		$args = array();
		if ( $this->is_op( ')' ) ) {
			return $args;
		}
		$args[] = $this->parse_or();
		while ( $this->is_op( ',' ) ) {
			$this->pos++;
			$args[] = $this->parse_or();
		}
		return $args;
	}

	/**
	 * Execute one of the whitelisted functions.
	 *
	 * @param string $name Lowercased function name.
	 * @param float[] $args Evaluated arguments.
	 * @return float
	 * @throws Exception On unknown function or bad arity.
	 */
	private function call_function( $name, $args ) {
		switch ( $name ) {
			case 'if':
				if ( 3 !== count( $args ) ) {
					throw new Exception( 'if() needs 3 arguments' );
				}
				return ( 0 != $args[0] ) ? (float) $args[1] : (float) $args[2];

			case 'min':
				if ( count( $args ) < 1 ) {
					throw new Exception( 'min() needs at least 1 argument' );
				}
				return (float) min( $args );

			case 'max':
				if ( count( $args ) < 1 ) {
					throw new Exception( 'max() needs at least 1 argument' );
				}
				return (float) max( $args );

			case 'round':
				if ( 1 === count( $args ) ) {
					return (float) round( (float) $args[0] );
				}
				if ( 2 === count( $args ) ) {
					return (float) round( (float) $args[0], (int) $args[1] );
				}
				throw new Exception( 'round() needs 1 or 2 arguments' );

			case 'ceil':
				if ( 1 !== count( $args ) ) {
					throw new Exception( 'ceil() needs 1 argument' );
				}
				return (float) ceil( (float) $args[0] );

			case 'floor':
				if ( 1 !== count( $args ) ) {
					throw new Exception( 'floor() needs 1 argument' );
				}
				return (float) floor( (float) $args[0] );

			case 'abs':
				if ( 1 !== count( $args ) ) {
					throw new Exception( 'abs() needs 1 argument' );
				}
				return (float) abs( (float) $args[0] );

			case 'sqrt':
				if ( 1 !== count( $args ) ) {
					throw new Exception( 'sqrt() needs 1 argument' );
				}
				if ( $args[0] < 0 ) {
					throw new Exception( 'sqrt() of a negative number' );
				}
				return (float) sqrt( (float) $args[0] );

			case 'pow':
				if ( 2 !== count( $args ) ) {
					throw new Exception( 'pow() needs 2 arguments' );
				}
				return (float) pow( (float) $args[0], (float) $args[1] );

			default:
				throw new Exception( 'Unknown function: ' . $name );
		}
	}
}
