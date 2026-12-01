<?php
/**
 * Formula calculator: front side (FEAT-01).
 *
 * Product page fields + live price, add to cart checks, server-side cart price,
 * cart / checkout / order display.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Calculator_Front {

	/**
	 * Cart item key holding the calculator data.
	 */
	const CART_KEY = 'apc';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'render' ), 5 );

		// Add to cart.
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 20, 6 );
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'add_cart_item_data' ), 20, 3 );
		add_filter( 'woocommerce_add_cart_item', array( __CLASS__, 'add_cart_item' ), 30 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( __CLASS__, 'cart_item_from_session' ), 30, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'before_calculate_totals' ), 20 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'check_cart_items' ) );
		add_filter( 'woocommerce_order_again_cart_item_data', array( __CLASS__, 'order_again_cart_item_data' ), 10, 2 );

		// Display.
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'get_item_data' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'create_order_line_item' ), 20, 3 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( __CLASS__, 'hidden_order_itemmeta' ) );

		// Shop loop: these products need the product page.
		add_filter( 'woocommerce_product_add_to_cart_url', array( __CLASS__, 'loop_add_to_cart_url' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( __CLASS__, 'loop_add_to_cart_text' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_description', array( __CLASS__, 'loop_add_to_cart_description' ), 20, 2 );
		add_filter( 'woocommerce_product_supports', array( __CLASS__, 'product_supports' ), 20, 3 );
	}

	/**
	 * Calculator ID for a simple or variable product (0 = none).
	 *
	 * @param WC_Product|int $product Product.
	 * @return int
	 */
	protected static function calculator_for( $product ) {
		$product = is_numeric( $product ) ? wc_get_product( $product ) : $product;
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return 0;
		}
		if ( ! $product->is_type( array( 'simple', 'variable', 'variation' ) ) ) {
			return 0;
		}
		return APC_Calculator::for_product( $product );
	}

	/**
	 * Calculator config of a product, or null.
	 *
	 * @param WC_Product|int $product Product.
	 * @return array|null array( id, config ).
	 */
	protected static function product_calculator( $product ) {
		$id = self::calculator_for( $product );
		if ( ! $id ) {
			return null;
		}
		$config = APC_Calculator::get_config( $id );
		if ( ! $config || empty( $config['fields'] ) || '' === trim( (string) $config['formula'] ) ) {
			return null;
		}
		return array( $id, $config );
	}

	/*
	 * ------------------------------------------------------------------
	 * Product page.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Scripts and styles, only on product pages with a calculator.
	 */
	public static function enqueue() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product || ! self::product_calculator( $product ) ) {
			return;
		}

		$url = PC_PCALCULATOR_INVOICES_URL . 'assets/calculator/';
		$dir = PC_PCALCULATOR_INVOICES_DIR . 'assets/calculator/';
		$ver = static function ( $file ) use ( $dir ) {
			return PC_PCALCULATOR_VERSION . '.' . ( file_exists( $dir . $file ) ? filemtime( $dir . $file ) : '0' );
		};

		wp_enqueue_style( 'apc-calculator-front', $url . 'front.css', array(), $ver( 'front.css' ) );
		wp_enqueue_style( 'apc-calculator-choices', $url . 'choices.css', array( 'apc-calculator-front' ), $ver( 'choices.css' ) );
		wp_register_script( 'apc-formula', $url . 'apc-formula.js', array(), $ver( 'apc-formula.js' ), true );
		wp_localize_script( 'apc-formula', 'apcFormulaI18n', self::formula_i18n() );
		wp_enqueue_script( 'apc-calculator-front', $url . 'front.js', array( 'jquery', 'apc-formula' ), $ver( 'front.js' ), true );

		$decode = static function ( $text ) {
			return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
		};
		wp_localize_script(
			'apc-calculator-front',
			'apcCalculatorFront',
			array(
				'currency' => array(
					'symbol'    => $decode( get_woocommerce_currency_symbol() ),
					'format'    => $decode( get_woocommerce_price_format() ),
					'decimals'  => wc_get_price_decimals(),
					'decimal'   => wc_get_price_decimal_separator(),
					'thousand'  => wc_get_price_thousand_separator(),
					/** This filter is documented in woocommerce/includes/wc-formatting-functions.php */
					'trimZeros' => (bool) apply_filters( 'woocommerce_price_trim_zeros', false ),
				),
				'i18n'     => array(
					/* translators: %s: field label */
					'enter'       => __( 'Please enter %s.', 'advance-pricing-calculator' ),
					/* translators: %s: field label */
					'choose'      => __( 'Please choose %s.', 'advance-pricing-calculator' ),
					/* translators: %s: field label */
					'number'      => __( '%s must be a number.', 'advance-pricing-calculator' ),
					/* translators: 1: field label, 2: minimum */
					'min'         => __( '%1$s must be at least %2$s.', 'advance-pricing-calculator' ),
					/* translators: 1: field label, 2: maximum */
					'max'         => __( '%1$s must be at most %2$s.', 'advance-pricing-calculator' ),
					/* translators: %s: formula error message */
					'formula'     => __( 'The price cannot be calculated: %s', 'advance-pricing-calculator' ),
					'zero'        => __( 'Please complete the calculator before adding to cart.', 'advance-pricing-calculator' ),
					'chooseFirst' => __( 'Choose product options to see the price.', 'advance-pricing-calculator' ),
				),
			)
		);
	}

	/**
	 * Translated messages for the JS formula engine.
	 *
	 * @return array
	 */
	protected static function formula_i18n() {
		return array(
			/* translators: %s: character */
			'badChar'          => __( 'Character "%s" is not allowed in the formula.', 'advance-pricing-calculator' ),
			/* translators: %s: character such as ) */
			'missing'          => __( 'Missing "%s" in the formula.', 'advance-pricing-calculator' ),
			'divZero'          => __( 'Division by zero.', 'advance-pricing-calculator' ),
			'early'            => __( 'The formula ends too early.', 'advance-pricing-calculator' ),
			/* translators: %s: field name */
			'unknownField'     => __( 'Unknown field "%s".', 'advance-pricing-calculator' ),
			/* translators: %s: formula part */
			'unexpected'       => __( 'Unexpected "%s" in the formula.', 'advance-pricing-calculator' ),
			/* translators: %s: function name */
			'unknownFunc'      => __( 'Unknown function "%s".', 'advance-pricing-calculator' ),
			/* translators: %s: function name */
			'argCount'         => __( 'Wrong number of values in %s().', 'advance-pricing-calculator' ),
			'sqrtNeg'          => __( 'Square root of a negative number.', 'advance-pricing-calculator' ),
			'empty'            => __( 'The formula is empty.', 'advance-pricing-calculator' ),
			'nan'              => __( 'The formula result is not a number.', 'advance-pricing-calculator' ),
			/* translators: %s: field name */
			'unknownFieldList' => __( 'Unknown field "%s". Use one of the field names listed.', 'advance-pricing-calculator' ),
		);
	}

	/**
	 * Number for an HTML attribute ('' stays '').
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	protected static function attr_number( $value ) {
		return '' === $value || null === $value ? '' : wc_format_decimal( $value );
	}

	/**
	 * Fields + total, inside the add to cart form.
	 */
	public static function render() {
		global $product;
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}
		$calc = self::product_calculator( $product );
		if ( ! $calc ) {
			return;
		}
		list( $id, $config ) = $calc;

		$visible = array();
		$client  = array();
		foreach ( $config['fields'] as $f ) {
			$item = array(
				'name'     => $f['name'],
				'label'    => $f['label'],
				'type'     => $f['type'],
				'min'      => $f['min'],
				'max'      => $f['max'],
				'required' => (bool) $f['required'],
				'value'    => $f['value'],
				'options'  => in_array( $f['type'], APC_Calculator::CHOICE_TYPES, true ) ? wp_list_pluck( $f['options'], 'value' ) : array(),
				'percent'  => APC_Calculator::is_percent( $f ),
			);
			if ( ! empty( $f['conditions'] ) ) {
				$item['conditions']  = $f['conditions'];
				$item['hiddenValue'] = APC_Calculator::hidden_value( $f );
			}
			$client[] = $item;
			if ( 'hidden' !== $f['type'] ) {
				$visible[] = $f;
			}
		}

		$is_variable = $product->is_type( 'variable' );
		$data        = array(
			'formula'  => $config['formula'],
			'fields'   => $client,
			'variable' => $is_variable,
			'price'    => $is_variable ? null : (float) $product->get_price(),
		);

		$count   = count( $visible );
		$classes = array( 'apc-calculator' );
		if ( 1 === $count ) {
			$classes[] = 'apc-calculator--single';
		}
		/**
		 * Filters the CSS classes of the calculator box (design presets use this).
		 *
		 * @since 1.2.0
		 * @param array      $classes Classes.
		 * @param int        $id      Calculator ID.
		 * @param array      $config  Calculator config.
		 * @param WC_Product $product Product.
		 */
		$classes = (array) apply_filters( 'apc_calculator_classes', $classes, $id, $config, $product );
		$uid     = 'apc-' . absint( $id ) . '-' . absint( $product->get_id() );
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" id="<?php echo esc_attr( $uid ); ?>" data-apc="<?php echo esc_attr( wp_json_encode( $data ) ); ?>">
			<input type="hidden" name="apc_calculator_id" value="<?php echo esc_attr( $id ); ?>" />
			<?php if ( $count ) : ?>
				<div class="apc-calculator__fields">
					<?php
					foreach ( $visible as $f ) {
						self::render_field( $f, $uid );
					}
					?>
				</div>
			<?php endif; ?>
			<div class="apc-calculator__total">
				<span class="apc-calculator__total-label" id="<?php echo esc_attr( $uid ); ?>-total-label"><?php echo esc_html( apply_filters( 'apc_label', $config['result_label'], 'total_price', array() ) ); ?></span>
				<output class="apc-calculator__total-price" aria-live="polite" aria-labelledby="<?php echo esc_attr( $uid ); ?>-total-label">&mdash;</output>
			</div>
			<p class="apc-calculator__error" role="alert" hidden></p>
			<?php
			/**
			 * Fires at the end of the calculator box (tier tables, notes, quote links).
			 *
			 * @since 1.2.0
			 * @param int        $id      Calculator ID.
			 * @param array      $config  Calculator config.
			 * @param WC_Product $product Product.
			 */
			do_action( 'apc_calculator_after_total', $id, $config, $product );
			?>
		</div>
		<?php
	}

	/**
	 * One field.
	 *
	 * @param array  $f   Field config.
	 * @param string $uid Calculator element ID.
	 */
	protected static function render_field( array $f, $uid ) {
		$input_id = $uid . '-' . sanitize_html_class( $f['name'] );
		$name     = 'apc_field[' . $f['name'] . ']';
		$required = ! empty( $f['required'] );
		$unit     = (string) $f['unit'];
		$default  = self::attr_number( $f['default'] );
		$step     = '' === $f['step'] ? 'any' : self::attr_number( $f['step'] );

		echo '<div class="apc-field apc-field--' . esc_attr( $f['type'] ) . '" data-apc-field="' . esc_attr( $f['name'] ) . '">';

		if ( 'checkbox' === $f['type'] ) {
			echo '<label class="apc-field__check" for="' . esc_attr( $input_id ) . '">';
			echo '<input type="checkbox" id="' . esc_attr( $input_id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( '' !== $default && 0.0 !== (float) $default, true, false ) . ' /> ';
			echo '<span>' . esc_html( $f['label'] );
			if ( APC_Calculator::is_percent( $f ) && '' !== $f['value'] && 0.0 !== (float) $f['value'] ) {
				echo ' <span class="apc-choice__price">' . esc_html( ( (float) $f['value'] > 0 ? '+' : '' ) . wc_format_localized_decimal( $f['value'] ) . '%' ) . '</span>';
			}
			echo '</span>';
			echo '</label>';
			echo '</div>';
			return;
		}

		if ( 'radio' === $f['type'] || 'swatch' === $f['type'] ) {
			self::render_choices( $f, $input_id, $name );
			return;
		}

		echo '<label class="apc-field__label" for="' . esc_attr( $input_id ) . '">' . esc_html( $f['label'] );
		if ( $required ) {
			echo ' <span class="apc-field__req" aria-hidden="true">*</span>';
		}
		echo '</label>';

		if ( 'dropdown' === $f['type'] ) {
			echo '<select id="' . esc_attr( $input_id ) . '" name="' . esc_attr( $name ) . '"' . ( $required ? ' required aria-required="true"' : '' ) . '>';
			echo '<option value="">' . esc_html__( 'Choose an option', 'advance-pricing-calculator' ) . '</option>';
			foreach ( $f['options'] as $index => $option ) {
				$selected = '' !== $f['default'] && (float) $option['value'] === (float) $f['default'];
				echo '<option value="' . esc_attr( $index ) . '"' . selected( $selected, true, false ) . '>' . esc_html( $option['label'] ) . '</option>';
			}
			echo '</select>';
			echo '</div>';
			return;
		}

		$min = self::attr_number( $f['min'] );
		$max = self::attr_number( $f['max'] );

		if ( 'slider' === $f['type'] ) {
			$range_default = '' !== $default ? $default : ( '' !== $min ? $min : '0' );
			echo '<div class="apc-field__slider">';
			echo '<div class="apc-field__range">';
			echo '<input type="range" class="apc-range" aria-hidden="true" tabindex="-1" min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" step="' . esc_attr( $step ) . '" value="' . esc_attr( $range_default ) . '" />';
			echo '<span class="apc-field__ends" aria-hidden="true"><span>' . esc_html( trim( wc_format_localized_decimal( $min ) . ' ' . $unit ) ) . '</span><span>' . esc_html( trim( wc_format_localized_decimal( $max ) . ' ' . $unit ) ) . '</span></span>';
			echo '</div>';
			$default = $range_default;
		}

		echo '<span class="apc-input' . ( '' !== $unit ? ' apc-input--unit' : '' ) . '"' . ( '' !== $unit ? ' style="--apc-unit-ch:' . esc_attr( max( 1, function_exists( 'mb_strlen' ) ? mb_strlen( $unit ) : strlen( $unit ) ) ) . '"' : '' ) . '>';
		echo '<input type="number" inputmode="decimal" class="apc-number" id="' . esc_attr( $input_id ) . '" name="' . esc_attr( $name ) . '"';
		echo ' min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" step="' . esc_attr( $step ) . '" value="' . esc_attr( $default ) . '"';
		echo $required ? ' required aria-required="true"' : '';
		echo '' !== $unit ? ' aria-describedby="' . esc_attr( $input_id ) . '-unit"' : '';
		echo ' />';
		if ( '' !== $unit ) {
			echo '<span class="apc-input__unit" id="' . esc_attr( $input_id ) . '-unit">' . esc_html( $unit ) . '</span>';
		}
		echo '</span>';

		if ( 'slider' === $f['type'] ) {
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Radio buttons or image swatches. The chosen option index is mirrored into one hidden
	 * apc_field[...] input, so code that fills fields by name (edit from cart) sets a single value.
	 *
	 * @param array  $f        Field config (type radio or swatch).
	 * @param string $input_id Base element ID.
	 * @param string $name     Field input name.
	 */
	protected static function render_choices( array $f, $input_id, $name ) {
		$swatch   = 'swatch' === $f['type'];
		$required = ! empty( $f['required'] );
		$percent  = APC_Calculator::is_percent( $f );
		$chosen   = '';
		foreach ( $f['options'] as $index => $option ) {
			if ( '' !== $f['default'] && (float) $option['value'] === (float) $f['default'] ) {
				$chosen = (string) $index;
				break;
			}
		}

		echo '<fieldset class="apc-choices' . ( $swatch ? ' apc-choices--swatch' : '' ) . '">';
		echo '<legend class="apc-field__label">' . esc_html( $f['label'] );
		if ( $required ) {
			echo ' <span class="apc-field__req" aria-hidden="true">*</span>';
		}
		echo '</legend>';
		echo '<input type="hidden" class="apc-choice-value" name="' . esc_attr( $name ) . '" value="' . esc_attr( $chosen ) . '" />';
		echo '<div class="apc-choices__list">';
		foreach ( $f['options'] as $index => $option ) {
			$id    = $input_id . '-' . $index;
			$extra = ( $percent && 0.0 !== (float) $option['value'] ) ? ( (float) $option['value'] > 0 ? '+' : '' ) . wc_format_localized_decimal( $option['value'] ) . '%' : '';

			echo '<label class="' . ( $swatch ? 'apc-swatch' : 'apc-choice' ) . '" for="' . esc_attr( $id ) . '">';
			echo '<input type="radio" class="apc-choice__input" id="' . esc_attr( $id ) . '" name="' . esc_attr( 'apc_choice[' . $f['name'] . ']' ) . '" value="' . esc_attr( $index ) . '"' . checked( $chosen, (string) $index, false ) . ' />';
			if ( $swatch ) {
				echo '<span class="apc-swatch__box" aria-hidden="true">';
				$image = ! empty( $option['image'] ) ? wp_get_attachment_image(
					absint( $option['image'] ),
					'thumbnail',
					false,
					array(
						'class'   => 'apc-swatch__img',
						'alt'     => '',
						'loading' => 'lazy',
					)
				) : '';
				if ( $image ) {
					echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
				} else {
					echo '<span class="apc-swatch__blank"></span>';
				}
				echo '</span>';
			}
			echo '<span class="apc-choice__text">' . esc_html( $option['label'] );
			if ( '' !== $extra ) {
				echo ' <span class="apc-choice__price">' . esc_html( $extra ) . '</span>';
			}
			echo '</span>';
			echo '</label>';
		}
		echo '</div>';
		echo '</fieldset>';
		echo '</div>';
	}

	/*
	 * ------------------------------------------------------------------
	 * Input handling.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Clean raw input: only config fields, one string per visible field.
	 *
	 * @param array $config Config.
	 * @param array $raw    Raw input (may be slashed).
	 * @return array Name => string.
	 */
	public static function normalize_input( array $config, $raw ) {
		$raw   = is_array( $raw ) ? $raw : array();
		$input = array();
		foreach ( $config['fields'] as $f ) {
			if ( 'hidden' === $f['type'] ) {
				continue;
			}
			$name  = $f['name'];
			$value = isset( $raw[ $name ] ) && is_scalar( $raw[ $name ] ) ? trim( (string) wc_clean( wp_unslash( $raw[ $name ] ) ) ) : '';

			switch ( $f['type'] ) {
				case 'checkbox':
					$value = ( '' !== $value && '0' !== $value ) ? '1' : '';
					break;
				case 'dropdown':
				case 'radio':
				case 'swatch':
					$value = ( '' === $value ) ? '' : ( ctype_digit( $value ) ? (string) absint( $value ) : '-1' );
					break;
				default:
					$value = str_replace( ',', '.', $value );
					if ( '' !== $value && is_numeric( $value ) ) {
						$value = (string) ( (float) $value );
					}
			}
			$input[ $name ] = $value;
		}
		return $input;
	}

	/**
	 * Raw calculator fields from the request.
	 *
	 * @return array
	 */
	protected static function posted_fields() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce add to cart has no nonce; values are cleaned in normalize_input().
		$fields = isset( $_REQUEST['apc_field'] ) && is_array( $_REQUEST['apc_field'] ) ? $_REQUEST['apc_field'] : array();
		// Radio / swatch without JavaScript: the hidden mirror input stays empty, use the checked radio.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- as above.
		$choices = isset( $_REQUEST['apc_choice'] ) && is_array( $_REQUEST['apc_choice'] ) ? $_REQUEST['apc_choice'] : array();
		foreach ( $choices as $key => $value ) {
			if ( ! isset( $fields[ $key ] ) || '' === $fields[ $key ] ) {
				$fields[ $key ] = $value;
			}
		}
		return $fields;
	}

	/**
	 * Posted calculator ID.
	 *
	 * @return int
	 */
	protected static function posted_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce add to cart has no nonce.
		return isset( $_REQUEST['apc_calculator_id'] ) ? absint( wp_unslash( $_REQUEST['apc_calculator_id'] ) ) : 0;
	}

	/**
	 * Compute values + price.
	 *
	 * @param array $config Config.
	 * @param array $input  Normalized input.
	 * @param float $base   Base price.
	 * @return array array( price|null, display, errors[] ).
	 */
	protected static function compute( array $config, array $input, $base ) {
		list( $values, $display, $errors ) = APC_Calculator::read_values( $config, $input );
		if ( $errors ) {
			return array( null, $display, $errors );
		}
		try {
			$price = APC_Calculator::price( $config, $values, $base );
		} catch ( APC_Formula_Error $e ) {
			/* translators: %s: formula error message */
			return array( null, $display, array( sprintf( __( 'The price cannot be calculated: %s', 'advance-pricing-calculator' ), $e->getMessage() ) ) );
		}
		if ( $price <= 0 ) {
			return array( null, $display, array( __( 'Please complete the calculator before adding to cart.', 'advance-pricing-calculator' ) ) );
		}
		return array( (float) $price, $display, array() );
	}

	/**
	 * Add to cart check.
	 *
	 * @param bool  $passed         Passed so far.
	 * @param int   $product_id     Product ID.
	 * @param int   $quantity       Quantity.
	 * @param int   $variation_id   Variation ID.
	 * @param array $variations     Attributes.
	 * @param array $cart_item_data Extra data (order again).
	 * @return bool
	 */
	public static function validate_add_to_cart( $passed, $product_id, $quantity = 1, $variation_id = 0, $variations = array(), $cart_item_data = array() ) {
		$product = wc_get_product( $product_id );
		$calc    = $product ? self::product_calculator( $product ) : null;
		if ( ! $calc ) {
			return $passed;
		}
		list( $id, $config ) = $calc;

		if ( is_array( $cart_item_data ) && isset( $cart_item_data[ self::CART_KEY ]['input'] ) ) {
			$posted_id = absint( $cart_item_data[ self::CART_KEY ]['id'] );
			$input     = self::normalize_input( $config, $cart_item_data[ self::CART_KEY ]['input'] );
		} else {
			$posted_id = self::posted_id();
			$input     = self::normalize_input( $config, self::posted_fields() );
		}

		if ( $posted_id !== $id ) {
			wc_add_notice( __( 'Please complete the calculator before adding to cart.', 'advance-pricing-calculator' ), 'error' );
			return false;
		}

		$base_product = $variation_id ? wc_get_product( $variation_id ) : $product;
		if ( $product->is_type( 'variable' ) && ( ! $base_product || ! $base_product->is_type( 'variation' ) ) ) {
			// WooCommerce itself asks for the variation; nothing to price yet.
			return $passed;
		}

		list( $price, , $errors ) = self::compute( $config, $input, (float) $base_product->get_price( 'edit' ) );
		if ( null === $price ) {
			foreach ( $errors as $error ) {
				wc_add_notice( esc_html( $error ), 'error' );
			}
			return false;
		}
		return $passed;
	}

	/**
	 * Store the calculator input with the cart item (each different input = its own line).
	 *
	 * @param array $data         Cart item data.
	 * @param int   $product_id   Product ID.
	 * @param int   $variation_id Variation ID.
	 * @return array
	 */
	public static function add_cart_item_data( $data, $product_id, $variation_id = 0 ) {
		if ( isset( $data[ self::CART_KEY ] ) ) {
			return $data;
		}
		$calc = self::product_calculator( $product_id );
		if ( ! $calc ) {
			return $data;
		}
		list( $id, $config ) = $calc;
		$data[ self::CART_KEY ] = array(
			'id'    => $id,
			'input' => self::normalize_input( $config, self::posted_fields() ),
		);
		return $data;
	}

	/**
	 * Price a cart item from its stored input. Never uses a browser price.
	 *
	 * @param array $item       Cart item.
	 * @param bool  $fresh_base Read the base price again from the product (product object is fresh).
	 * @return array
	 */
	protected static function apply_price( $item, $fresh_base ) {
		if ( empty( $item[ self::CART_KEY ] ) || empty( $item['data'] ) || ! is_a( $item['data'], 'WC_Product' ) ) {
			return $item;
		}
		$product = $item['data'];

		if ( $fresh_base || ! isset( $item['apc_base'] ) ) {
			$item['apc_base'] = (float) $product->get_price( 'edit' );
		}
		unset( $item['apc_error'] );

		$id     = absint( $item[ self::CART_KEY ]['id'] );
		$config = APC_Calculator::get_config( $id );
		if ( ! $config || self::calculator_for( $product ) !== $id ) {
			$item['apc_error'] = __( 'its calculator has changed', 'advance-pricing-calculator' );
			$product->set_price( 0 );
			return $item;
		}

		$input                    = isset( $item[ self::CART_KEY ]['input'] ) ? (array) $item[ self::CART_KEY ]['input'] : array();
		list( $price, , $errors ) = self::compute( $config, $input, $item['apc_base'] );
		if ( null === $price ) {
			$item['apc_error'] = implode( ' ', $errors );
			$product->set_price( 0 );
			return $item;
		}
		$product->set_price( $price );
		return $item;
	}

	/**
	 * New cart item.
	 *
	 * @param array $item Cart item.
	 * @return array
	 */
	public static function add_cart_item( $item ) {
		return self::apply_price( $item, true );
	}

	/**
	 * Cart item loaded from the session (product object is fresh, so read its current price).
	 *
	 * @param array $item   Cart item.
	 * @param array $values Session values.
	 * @return array
	 */
	public static function cart_item_from_session( $item, $values ) {
		if ( isset( $values[ self::CART_KEY ] ) ) {
			$item[ self::CART_KEY ] = $values[ self::CART_KEY ];
		}
		return self::apply_price( $item, true );
	}

	/**
	 * Re-price every calculator item before totals.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function before_calculate_totals( $cart ) {
		if ( ! is_a( $cart, 'WC_Cart' ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $key => $item ) {
			if ( empty( $item[ self::CART_KEY ] ) ) {
				continue;
			}
			$cart->cart_contents[ $key ] = self::apply_price( $item, false );
		}
	}

	/**
	 * Block checkout when a calculator item can no longer be priced.
	 */
	public static function check_cart_items() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( empty( $item[ self::CART_KEY ] ) || empty( $item['apc_error'] ) ) {
				continue;
			}
			wc_add_notice(
				sprintf(
					/* translators: 1: product name, 2: reason */
					esc_html__( '"%1$s" cannot be bought as it is (%2$s). Please remove it and add it again.', 'advance-pricing-calculator' ),
					esc_html( $item['data']->get_name() ),
					esc_html( $item['apc_error'] )
				),
				'error'
			);
		}
	}

	/**
	 * Order again: bring back the stored input.
	 *
	 * @param array                 $data Cart item data.
	 * @param WC_Order_Item_Product $item Order item.
	 * @return array
	 */
	public static function order_again_cart_item_data( $data, $item ) {
		$id    = absint( $item->get_meta( '_apc_calculator_id' ) );
		$input = json_decode( (string) $item->get_meta( '_apc_input' ), true );
		if ( $id && is_array( $input ) ) {
			$data[ self::CART_KEY ] = array(
				'id'    => $id,
				'input' => $input,
			);
		}
		return $data;
	}

	/*
	 * ------------------------------------------------------------------
	 * Display.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Label => display text lines for a stored input.
	 *
	 * @param array $calc_data Stored calculator data (id, input).
	 * @return array
	 */
	protected static function display_lines( $calc_data ) {
		$config = APC_Calculator::get_config( absint( $calc_data['id'] ) );
		if ( ! $config ) {
			return array();
		}
		$input              = isset( $calc_data['input'] ) ? (array) $calc_data['input'] : array();
		list( , $display, ) = APC_Calculator::read_values( $config, $input );
		$lines              = array();
		foreach ( $config['fields'] as $f ) {
			if ( 'hidden' === $f['type'] || ! isset( $display[ $f['name'] ] ) || '' === (string) $display[ $f['name'] ] ) {
				continue;
			}
			$lines[] = array( $f['label'], (string) $display[ $f['name'] ] );
		}
		return $lines;
	}

	/**
	 * Cart, mini cart, checkout and Store API lines.
	 *
	 * @param array $item_data Lines.
	 * @param array $item      Cart item.
	 * @return array
	 */
	public static function get_item_data( $item_data, $item ) {
		if ( empty( $item[ self::CART_KEY ] ) ) {
			return $item_data;
		}
		foreach ( self::display_lines( $item[ self::CART_KEY ] ) as $line ) {
			$item_data[] = array(
				'key'     => esc_html( $line[0] ),
				'value'   => esc_html( $line[1] ),
				'display' => esc_html( $line[1] ),
			);
		}
		return $item_data;
	}

	/**
	 * Order line meta (classic and block checkout).
	 *
	 * @param WC_Order_Item_Product $order_item Order item.
	 * @param string                $key        Cart item key.
	 * @param array                 $values     Cart item.
	 */
	public static function create_order_line_item( $order_item, $key, $values ) {
		if ( empty( $values[ self::CART_KEY ] ) ) {
			return;
		}
		foreach ( self::display_lines( $values[ self::CART_KEY ] ) as $line ) {
			$order_item->add_meta_data( $line[0], $line[1] );
		}
		$order_item->add_meta_data( '_apc_calculator_id', absint( $values[ self::CART_KEY ]['id'] ), true );
		$order_item->add_meta_data( '_apc_input', wp_json_encode( (array) $values[ self::CART_KEY ]['input'] ), true );
	}

	/**
	 * Keep the stored raw input out of the admin order screen.
	 *
	 * @param array $keys Hidden meta keys.
	 * @return array
	 */
	public static function hidden_order_itemmeta( $keys ) {
		$keys[] = '_apc_calculator_id';
		$keys[] = '_apc_input';
		return $keys;
	}

	/*
	 * ------------------------------------------------------------------
	 * Shop loop.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Simple product that needs its page because of a calculator.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	protected static function needs_product_page( $product ) {
		return is_a( $product, 'WC_Product' ) && $product->is_type( 'simple' ) && self::calculator_for( $product );
	}

	/**
	 * Loop button URL.
	 *
	 * @param string     $url     URL.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function loop_add_to_cart_url( $url, $product ) {
		return self::needs_product_page( $product ) ? $product->get_permalink() : $url;
	}

	/**
	 * Loop button text.
	 *
	 * @param string     $text    Text.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function loop_add_to_cart_text( $text, $product ) {
		return self::needs_product_page( $product ) && $product->is_purchasable() && $product->is_in_stock() ? __( 'Select options', 'advance-pricing-calculator' ) : $text;
	}

	/**
	 * Loop button screen reader text.
	 *
	 * @param string     $text    Text.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function loop_add_to_cart_description( $text, $product ) {
		/* translators: %s: product name */
		return self::needs_product_page( $product ) ? sprintf( __( 'Select options for &ldquo;%s&rdquo;', 'advance-pricing-calculator' ), $product->get_name() ) : $text;
	}

	/**
	 * No AJAX add to cart for these products.
	 *
	 * @param bool       $supports Supports.
	 * @param string     $feature  Feature.
	 * @param WC_Product $product  Product.
	 * @return bool
	 */
	public static function product_supports( $supports, $feature, $product ) {
		if ( 'ajax_add_to_cart' === $feature && $supports && self::needs_product_page( $product ) ) {
			return false;
		}
		return $supports;
	}
}

APC_Calculator_Front::init();
