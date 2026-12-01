<?php
/**
 * Safe formula parser and evaluator (no eval()).
 *
 * Grammar (same as assets/calculator/apc-formula.js):
 *   expression := comparison
 *   comparison := additive ( ( '<' | '>' | '<=' | '>=' | '==' | '!=' ) additive )?
 *   additive   := term ( ( '+' | '-' ) term )*
 *   term       := unary ( ( '*' | '/' | '%' ) unary )*
 *   unary      := ( '-' | '+' ) unary | power
 *   power      := primary ( '^' unary )?
 *   primary    := number | name | name '(' arguments ')' | '(' expression ')'
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Formula_Error extends Exception {}

class APC_Formula {

	/**
	 * Allowed functions => array( min args, max args ).
	 *
	 * @var array
	 */
	const FUNCTIONS = array(
		'round' => array( 1, 2 ),
		'ceil'  => array( 1, 1 ),
		'floor' => array( 1, 1 ),
		'min'   => array( 1, 20 ),
		'max'   => array( 1, 20 ),
		'abs'   => array( 1, 1 ),
		'sqrt'  => array( 1, 1 ),
		'pow'   => array( 2, 2 ),
		'if'    => array( 3, 3 ),
	);

	/**
	 * Names that cannot be used for fields.
	 *
	 * @var array
	 */
	const RESERVED = array( 'round', 'ceil', 'floor', 'min', 'max', 'abs', 'sqrt', 'pow', 'if', 'price', 'quantity' );

	/**
	 * Tokens of the formula being parsed.
	 *
	 * @var array
	 */
	private $tokens = array();

	/**
	 * Current token index.
	 *
	 * @var int
	 */
	private $pos = 0;

	/**
	 * Variables for evaluation.
	 *
	 * @var array
	 */
	private $vars = array();

	/**
	 * Evaluate a formula.
	 *
	 * @param string $formula Formula text.
	 * @param array  $vars    Name => number.
	 * @return float
	 * @throws APC_Formula_Error On any error.
	 */
	public static function evaluate( $formula, array $vars ) {
		$parser         = new self();
		$parser->tokens = self::tokenize( $formula );
		$parser->pos    = 0;
		$parser->vars   = $vars;

		if ( empty( $parser->tokens ) ) {
			throw new APC_Formula_Error( __( 'The formula is empty.', 'advance-pricing-calculator' ) );
		}

		$value = $parser->comparison();

		if ( $parser->pos < count( $parser->tokens ) ) {
			/* translators: %s: unexpected text in the formula */
			throw new APC_Formula_Error( sprintf( __( 'Unexpected "%s" in the formula.', 'advance-pricing-calculator' ), $parser->tokens[ $parser->pos ][1] ) );
		}

		if ( ! is_finite( $value ) ) {
			throw new APC_Formula_Error( __( 'The formula result is not a number.', 'advance-pricing-calculator' ) );
		}

		return (float) $value;
	}

	/**
	 * Check a formula against field names without real values (each name = 1).
	 *
	 * @param string $formula Formula.
	 * @param array  $names   Allowed variable names.
	 * @return true|string True or error message.
	 */
	public static function validate( $formula, array $names ) {
		try {
			$used = self::variables( $formula );
			foreach ( $used as $name ) {
				if ( ! in_array( $name, $names, true ) ) {
					/* translators: %s: variable name */
					return sprintf( __( 'Unknown field "%s". Use one of the field names listed.', 'advance-pricing-calculator' ), $name );
				}
			}
			self::evaluate( $formula, array_fill_keys( $names, 1 ) );
		} catch ( APC_Formula_Error $e ) {
			// Division by zero with sample values of 1 is impossible unless written literally; report the message.
			return $e->getMessage();
		}
		return true;
	}

	/**
	 * Variable names used in a formula.
	 *
	 * @param string $formula Formula.
	 * @return array
	 * @throws APC_Formula_Error On bad characters.
	 */
	public static function variables( $formula ) {
		$names  = array();
		$tokens = self::tokenize( $formula );
		foreach ( $tokens as $i => $token ) {
			if ( 'name' === $token[0] ) {
				$next = isset( $tokens[ $i + 1 ] ) ? $tokens[ $i + 1 ] : null;
				if ( $next && 'op' === $next[0] && '(' === $next[1] ) {
					continue; // Function call.
				}
				$names[] = $token[1];
			}
		}
		return array_values( array_unique( $names ) );
	}

	/**
	 * Is a field name valid.
	 *
	 * @param string $name Name.
	 * @return bool
	 */
	public static function is_valid_name( $name ) {
		return (bool) preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,39}$/', $name ) && ! in_array( strtolower( $name ), self::RESERVED, true );
	}

	/**
	 * Split a formula into tokens.
	 *
	 * @param string $formula Formula.
	 * @return array List of array( type, text ).
	 * @throws APC_Formula_Error On bad characters.
	 */
	private static function tokenize( $formula ) {
		$formula = (string) $formula;
		$tokens  = array();
		$length  = strlen( $formula );
		$i       = 0;

		while ( $i < $length ) {
			$c = $formula[ $i ];

			if ( ctype_space( $c ) ) {
				++$i;
				continue;
			}

			if ( ctype_digit( $c ) || ( '.' === $c && $i + 1 < $length && ctype_digit( $formula[ $i + 1 ] ) ) ) {
				if ( ! preg_match( '/\G\d*\.?\d+(?:[eE][+-]?\d+)?|\G\d+\.?/', $formula, $m, 0, $i ) ) {
					throw new APC_Formula_Error( __( 'Invalid number in the formula.', 'advance-pricing-calculator' ) );
				}
				$tokens[] = array( 'num', $m[0] );
				$i       += strlen( $m[0] );
				continue;
			}

			if ( ctype_alpha( $c ) || '_' === $c ) {
				preg_match( '/\G[A-Za-z_][A-Za-z0-9_]*/', $formula, $m, 0, $i );
				$tokens[] = array( 'name', $m[0] );
				$i       += strlen( $m[0] );
				continue;
			}

			$two = substr( $formula, $i, 2 );
			if ( in_array( $two, array( '<=', '>=', '==', '!=' ), true ) ) {
				$tokens[] = array( 'op', $two );
				$i       += 2;
				continue;
			}

			if ( false !== strpos( '+-*/%^(),<>', $c ) ) {
				$tokens[] = array( 'op', $c );
				++$i;
				continue;
			}

			/* translators: %s: character */
			throw new APC_Formula_Error( sprintf( __( 'Character "%s" is not allowed in the formula.', 'advance-pricing-calculator' ), $c ) );
		}

		return $tokens;
	}

	/**
	 * Is the current token this operator.
	 *
	 * @param string $op Operator.
	 * @return bool
	 */
	private function peek( $op ) {
		return isset( $this->tokens[ $this->pos ] ) && 'op' === $this->tokens[ $this->pos ][0] && $op === $this->tokens[ $this->pos ][1];
	}

	/**
	 * Consume an expected operator.
	 *
	 * @param string $op Operator.
	 * @throws APC_Formula_Error When missing.
	 */
	private function expect( $op ) {
		if ( ! $this->peek( $op ) ) {
			/* translators: %s: expected character */
			throw new APC_Formula_Error( sprintf( __( 'Missing "%s" in the formula.', 'advance-pricing-calculator' ), $op ) );
		}
		++$this->pos;
	}

	/** Comparison level. */
	private function comparison() {
		$left = $this->additive();
		foreach ( array( '<=', '>=', '==', '!=', '<', '>' ) as $op ) {
			if ( $this->peek( $op ) ) {
				++$this->pos;
				$right = $this->additive();
				switch ( $op ) {
					case '<=':
						return $left <= $right ? 1 : 0;
					case '>=':
						return $left >= $right ? 1 : 0;
					case '==':
						return abs( $left - $right ) < 1e-9 ? 1 : 0;
					case '!=':
						return abs( $left - $right ) >= 1e-9 ? 1 : 0;
					case '<':
						return $left < $right ? 1 : 0;
					default:
						return $left > $right ? 1 : 0;
				}
			}
		}
		return $left;
	}

	/** Addition level. */
	private function additive() {
		$value = $this->term();
		while ( $this->peek( '+' ) || $this->peek( '-' ) ) {
			$op = $this->tokens[ $this->pos ][1];
			++$this->pos;
			$right = $this->term();
			$value = ( '+' === $op ) ? $value + $right : $value - $right;
		}
		return $value;
	}

	/** Multiplication level. */
	private function term() {
		$value = $this->unary();
		while ( $this->peek( '*' ) || $this->peek( '/' ) || $this->peek( '%' ) ) {
			$op = $this->tokens[ $this->pos ][1];
			++$this->pos;
			$right = $this->unary();
			if ( '*' === $op ) {
				$value *= $right;
				continue;
			}
			if ( 0.0 === (float) $right ) {
				throw new APC_Formula_Error( __( 'Division by zero.', 'advance-pricing-calculator' ) );
			}
			$value = ( '/' === $op ) ? $value / $right : fmod( $value, $right );
		}
		return $value;
	}

	/** Unary sign. */
	private function unary() {
		if ( $this->peek( '-' ) ) {
			++$this->pos;
			return -$this->unary();
		}
		if ( $this->peek( '+' ) ) {
			++$this->pos;
			return $this->unary();
		}
		return $this->power();
	}

	/** Power. */
	private function power() {
		$base = $this->primary();
		if ( $this->peek( '^' ) ) {
			++$this->pos;
			return pow( $base, $this->unary() );
		}
		return $base;
	}

	/** Number, variable, function call or group. */
	private function primary() {
		if ( ! isset( $this->tokens[ $this->pos ] ) ) {
			throw new APC_Formula_Error( __( 'The formula ends too early.', 'advance-pricing-calculator' ) );
		}

		list( $type, $text ) = $this->tokens[ $this->pos ];

		if ( 'num' === $type ) {
			++$this->pos;
			return (float) $text;
		}

		if ( 'op' === $type && '(' === $text ) {
			++$this->pos;
			$value = $this->comparison();
			$this->expect( ')' );
			return $value;
		}

		if ( 'name' === $type ) {
			++$this->pos;

			if ( $this->peek( '(' ) ) {
				return $this->call( $text );
			}

			if ( ! array_key_exists( $text, $this->vars ) ) {
				/* translators: %s: field name */
				throw new APC_Formula_Error( sprintf( __( 'Unknown field "%s".', 'advance-pricing-calculator' ), $text ) );
			}
			return (float) $this->vars[ $text ];
		}

		/* translators: %s: unexpected text */
		throw new APC_Formula_Error( sprintf( __( 'Unexpected "%s" in the formula.', 'advance-pricing-calculator' ), $text ) );
	}

	/**
	 * Function call.
	 *
	 * @param string $name Function name.
	 * @return float
	 * @throws APC_Formula_Error On unknown function or wrong argument count.
	 */
	private function call( $name ) {
		$key = strtolower( $name );
		if ( ! isset( self::FUNCTIONS[ $key ] ) ) {
			/* translators: %s: function name */
			throw new APC_Formula_Error( sprintf( __( 'Unknown function "%s".', 'advance-pricing-calculator' ), $name ) );
		}

		$this->expect( '(' );
		$args = array();
		if ( ! $this->peek( ')' ) ) {
			$args[] = $this->comparison();
			while ( $this->peek( ',' ) ) {
				++$this->pos;
				$args[] = $this->comparison();
			}
		}
		$this->expect( ')' );

		list( $min, $max ) = self::FUNCTIONS[ $key ];
		if ( count( $args ) < $min || count( $args ) > $max ) {
			/* translators: %s: function name */
			throw new APC_Formula_Error( sprintf( __( 'Wrong number of values in %s().', 'advance-pricing-calculator' ), $key ) );
		}

		switch ( $key ) {
			case 'round':
				return round( $args[0], isset( $args[1] ) ? (int) $args[1] : 0 );
			case 'ceil':
				return ceil( $args[0] );
			case 'floor':
				return floor( $args[0] );
			case 'min':
				return min( $args );
			case 'max':
				return max( $args );
			case 'abs':
				return abs( $args[0] );
			case 'sqrt':
				if ( $args[0] < 0 ) {
					throw new APC_Formula_Error( __( 'Square root of a negative number.', 'advance-pricing-calculator' ) );
				}
				return sqrt( $args[0] );
			case 'pow':
				return pow( $args[0], $args[1] );
			default: // if.
				return ( 0.0 !== (float) $args[0] ) ? $args[1] : $args[2];
		}
	}
}
