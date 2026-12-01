<?php
/**
 * Text & labels (GAP-06): WooCommerce > Settings > Price Calculator > Text & labels.
 *
 * The front-end strings pass through the 'apc_label' filter:
 *   apply_filters( 'apc_label', $default_text, $key, $args );
 * An empty setting returns the default text untouched, so existing stores see no change.
 * Placeholders {min}, {max} and {unit} are replaced from $args. The result is plain text (saved values are
 * cleaned by the WooCommerce settings API); call sites escape it on output.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Labels {

	/**
	 * Settings section key.
	 */
	const SECTION = 'labels';

	/**
	 * Label key => option name.
	 */
	const OPTIONS = array(
		'add_to_cart'   => 'apc_label_add_to_cart',
		'price'         => 'apc_label_price',
		'total_price'   => 'apc_label_price',
		'measurement'   => 'apc_label_measurement',
		'range_between' => 'apc_label_range_between',
		'range_min'     => 'apc_label_range_min',
		'range_max'     => 'apc_label_range_max',
		'out_of_range'  => 'apc_label_out_of_range',
	);

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'apc_settings_sections', array( __CLASS__, 'add_section' ) );
		add_filter( 'apc_settings_fields_' . self::SECTION, array( __CLASS__, 'fields' ) );
		add_filter( 'apc_label', array( __CLASS__, 'filter_label' ), 10, 3 );
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( __CLASS__, 'add_to_cart_text' ), 20, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'script_text' ), 99 );
	}

	/**
	 * Saved text for a label key ('' = not set).
	 *
	 * @param string $key Label key.
	 * @return string
	 */
	public static function saved( $key ) {
		if ( ! isset( self::OPTIONS[ $key ] ) ) {
			return '';
		}
		return trim( (string) APC_Settings::get( self::OPTIONS[ $key ], '' ) );
	}

	/**
	 * Text for a label key: the saved text, or the given default.
	 *
	 * @param string $key     Label key.
	 * @param string $default Default text (already translated).
	 * @param array  $args    Placeholder values (min, max, unit).
	 * @return string
	 */
	public static function get( $key, $default = '', $args = array() ) {
		/**
		 * Filters a front-end text of the plugin.
		 *
		 * @since 1.2.0
		 * @param string $text Text (default or saved).
		 * @param string $key  Label key.
		 * @param array  $args Placeholder values.
		 */
		return (string) apply_filters( 'apc_label', $default, $key, (array) $args );
	}

	/**
	 * 'apc_label' filter: use the saved text when one is set.
	 *
	 * @param string $text Default text.
	 * @param string $key  Label key.
	 * @param array  $args Placeholder values.
	 * @return string
	 */
	public static function filter_label( $text, $key = '', $args = array() ) {
		$saved = self::saved( $key );
		if ( '' === $saved ) {
			return $text;
		}
		// A formula calculator keeps its own result label; only the default one follows the setting.
		if ( 'total_price' === $key && __( 'Total price', 'advance-pricing-calculator' ) !== $text ) {
			return $text;
		}
		$args  = (array) $args;
		$pairs = array();
		foreach ( array( 'min', 'max', 'unit' ) as $name ) {
			$pairs[ '{' . $name . '}' ] = isset( $args[ $name ] ) && is_scalar( $args[ $name ] ) ? (string) $args[ $name ] : '';
		}
		// Plain text; every call site escapes on output.
		return strtr( $saved, $pairs );
	}

	/**
	 * Add to cart button text on the product page of calculator products.
	 *
	 * @param string          $text    Button text.
	 * @param WC_Product|null $product Product.
	 * @return string
	 */
	public static function add_to_cart_text( $text, $product = null ) {
		$saved = self::saved( 'add_to_cart' );
		if ( '' === $saved || ! $product instanceof WC_Product || ! class_exists( 'APC_Calculator' ) ) {
			return $text;
		}
		if ( APC_Calculator::uses_classic_measurement( $product ) || APC_Calculator::for_product( $product ) ) {
			return $saved;
		}
		return $text;
	}

	/**
	 * Pass the "out of range" text to the classic front-end script (only when set).
	 */
	public static function script_text() {
		$saved = self::saved( 'out_of_range' );
		if ( '' === $saved || ! wp_script_is( 'pc-frontend-js', 'enqueued' ) ) {
			return;
		}
		wp_add_inline_script( 'pc-frontend-js', 'window.apcLabels = ' . wp_json_encode( array( 'out_of_range' => $saved ) ) . ';', 'before' );
	}

	/**
	 * Settings section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function add_section( $sections ) {
		$sections[ self::SECTION ] = __( 'Text & labels', 'advance-pricing-calculator' );
		return $sections;
	}

	/**
	 * Settings fields.
	 *
	 * @return array
	 */
	public static function fields() {
		$text = function ( $id, $title, $tip, $placeholder ) {
			return array(
				'id'          => $id,
				'title'       => $title,
				'type'        => 'text',
				'default'     => '',
				'placeholder' => $placeholder,
				'desc_tip'    => $tip,
				'css'         => 'min-width:350px;',
			);
		};

		return array(
			array(
				'id'    => 'apc_labels_title',
				'type'  => 'title',
				'title' => __( 'Text & labels', 'advance-pricing-calculator' ),
				'desc'  => __( 'Change the texts customers see on calculator products. Leave a field empty to keep the default text (it is translated with the plugin).', 'advance-pricing-calculator' ),
			),
			$text(
				'apc_label_add_to_cart',
				__( 'Add to cart button', 'advance-pricing-calculator' ),
				__( 'Button text on the product page of measurement products and products with a price calculator.', 'advance-pricing-calculator' ),
				__( 'Add to cart', 'advance-pricing-calculator' )
			),
			$text(
				'apc_label_price',
				__( 'Price label', 'advance-pricing-calculator' ),
				__( 'Label of the calculated price ("Price" on measurement products, "Total price" on price calculators that use the default label).', 'advance-pricing-calculator' ),
				__( 'Price', 'advance-pricing-calculator' )
			),
			$text(
				'apc_label_measurement',
				__( 'Measurement field label', 'advance-pricing-calculator' ),
				__( 'Shown before the measurement field of weight, area, length, incremental length and volume products when the product has no label of its own. Use {unit} for the unit.', 'advance-pricing-calculator' ),
				__( 'Required quantity ({unit})', 'advance-pricing-calculator' )
			),
			$text(
				'apc_label_range_between',
				__( 'Allowed range message', 'advance-pricing-calculator' ),
				__( 'Shown when a measurement has a minimum and a maximum. Use {min}, {max} and {unit}.', 'advance-pricing-calculator' ),
				__( 'Value should be between {min} and {max} {unit}', 'advance-pricing-calculator' )
			),
			$text(
				'apc_label_range_min',
				__( 'Minimum message', 'advance-pricing-calculator' ),
				__( 'Shown when a measurement has only a minimum. Use {min} and {unit}.', 'advance-pricing-calculator' ),
				__( 'Value should be greater than {min} {unit}', 'advance-pricing-calculator' )
			),
			$text(
				'apc_label_range_max',
				__( 'Maximum message', 'advance-pricing-calculator' ),
				__( 'Shown when a measurement has only a maximum. Use {max} and {unit}.', 'advance-pricing-calculator' ),
				__( 'Value should be less than {max} {unit}', 'advance-pricing-calculator' )
			),
			$text(
				'apc_label_out_of_range',
				__( 'Out of range message', 'advance-pricing-calculator' ),
				__( 'Shown under the Add to cart button when the quantity is outside the allowed range.', 'advance-pricing-calculator' ),
				__( '*Quantity is not in range*', 'advance-pricing-calculator' )
			),
			array(
				'id'   => 'apc_labels_title',
				'type' => 'sectionend',
			),
		);
	}
}

APC_Labels::init();
