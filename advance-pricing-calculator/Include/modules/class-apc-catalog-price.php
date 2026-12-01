<?php
/**
 * Catalogue price (GAP-07): "From $X / unit" for calculator products on the shop, archives and
 * the product page price line.
 *
 * - Classic Measurement products: lowest price per unit of the pricing ranges (sale price when set),
 *   fallback the minimum price, with the pricing unit. Variable: lowest across variations.
 * - Formula calculators: lowest total the calculator can give (every field at its minimum) when it can
 *   be worked out, otherwise a short text instead of the product's own (misleading) price.
 *
 * Off by default: stores that do not turn it on see exactly the old prices.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Catalog_Price {

	const SECTION     = 'catalog';
	const OPTION_MODE = 'apc_catalog_price_display';
	const OPTION_PRE  = 'apc_catalog_price_prefix';
	const OPTION_TEXT = 'apc_catalog_price_text';

	/**
	 * Per request cache: product ID => HTML.
	 *
	 * @var array
	 */
	protected static $cache = array();

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'apc_settings_sections', array( __CLASS__, 'add_section' ) );
		add_filter( 'apc_settings_fields_' . self::SECTION, array( __CLASS__, 'fields' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_enqueue' ) );

		if ( ! self::enabled() ) {
			return;
		}
		// After the classic code empties the price of measurement products (priority 100).
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 110, 2 );
	}

	/**
	 * Feature switched on.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return 'from_unit' === APC_Settings::get( self::OPTION_MODE, 'off' );
	}

	/*
	 * ------------------------------------------------------------------
	 * Settings.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Add the "Catalogue" section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function add_section( $sections ) {
		$sections[ self::SECTION ] = __( 'Catalogue', 'advance-pricing-calculator' );
		return $sections;
	}

	/**
	 * Fields of the section.
	 *
	 * @param array $fields Fields.
	 * @return array
	 */
	public static function fields( $fields ) {
		return array_merge(
			(array) $fields,
			array(
				array(
					'title' => __( 'Catalogue price', 'advance-pricing-calculator' ),
					'type'  => 'title',
					'desc'  => __( 'Price shown for measurement and calculator products on the shop, category pages and the product page price line.', 'advance-pricing-calculator' ),
					'id'    => 'apc_catalog_options',
				),
				array(
					'title'    => __( 'Catalogue price display', 'advance-pricing-calculator' ),
					'desc_tip' => __( 'Off keeps the current behaviour. "From price per unit" shows the lowest price per unit of measurement products (for example "From $3 / sq ft") and the lowest total of formula calculators.', 'advance-pricing-calculator' ),
					'id'       => self::OPTION_MODE,
					'type'     => 'select',
					'class'    => 'wc-enhanced-select',
					'default'  => 'off',
					'css'      => 'width:350px;max-width:100%;',
					'options'  => array(
						'off'       => __( 'Off', 'advance-pricing-calculator' ),
						'from_unit' => __( 'From price per unit', 'advance-pricing-calculator' ),
					),
				),
				array(
					'title'       => __( 'Prefix text', 'advance-pricing-calculator' ),
					'desc_tip'    => __( 'Text before the lowest price. Leave empty to show the price only.', 'advance-pricing-calculator' ),
					'id'          => self::OPTION_PRE,
					'type'        => 'text',
					'default'     => __( 'From', 'advance-pricing-calculator' ),
					'placeholder' => __( 'From', 'advance-pricing-calculator' ),
					'css'         => 'width:350px;max-width:100%;',
				),
				array(
					'title'       => __( 'Text when no price can be shown', 'advance-pricing-calculator' ),
					'desc_tip'    => __( 'Shown for calculator products whose lowest price cannot be worked out (for example a field without a minimum), instead of the product\'s own price.', 'advance-pricing-calculator' ),
					'id'          => self::OPTION_TEXT,
					'type'        => 'text',
					'default'     => __( 'Price calculated on page', 'advance-pricing-calculator' ),
					'placeholder' => __( 'Price calculated on page', 'advance-pricing-calculator' ),
					'css'         => 'width:350px;max-width:100%;',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'apc_catalog_options',
				),
			)
		);
	}

	/**
	 * Show the two text fields only while the display is on.
	 *
	 * @param string $hook Admin page.
	 */
	public static function admin_enqueue( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen check only.
		if ( 'woocommerce_page_wc-settings' !== $hook || ! isset( $_GET['tab'], $_GET['section'] ) || APC_Settings::TAB !== $_GET['tab'] || self::SECTION !== $_GET['section'] ) {
			return;
		}
		wp_add_inline_script(
			'jquery-core',
			'jQuery(function($){var m=$("#' . self::OPTION_MODE . '"),r=$("#' . self::OPTION_PRE . ',#' . self::OPTION_TEXT . '").closest("tr");function t(){r.toggle("off"!==m.val());}m.on("change",t);t();});'
		);
	}

	/**
	 * Prefix text.
	 *
	 * @return string
	 */
	protected static function prefix() {
		return trim( (string) APC_Settings::get( self::OPTION_PRE, __( 'From', 'advance-pricing-calculator' ) ) );
	}

	/**
	 * Text when no price can be shown.
	 *
	 * @return string
	 */
	protected static function fallback_text() {
		$text = trim( (string) APC_Settings::get( self::OPTION_TEXT, '' ) );
		return '' === $text ? __( 'Price calculated on page', 'advance-pricing-calculator' ) : $text;
	}

	/*
	 * ------------------------------------------------------------------
	 * Price HTML.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Replace the price HTML of calculator products.
	 *
	 * @param string     $html    Price HTML.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function price_html( $html, $product ) {
		if ( ! $product instanceof WC_Product || $product->is_type( 'variation' ) || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $html;
		}
		$id = $product->get_id();
		if ( ! array_key_exists( $id, self::$cache ) ) {
			self::$cache[ $id ] = self::build( $product );
		}
		return null === self::$cache[ $id ] ? $html : self::$cache[ $id ];
	}

	/**
	 * Build the HTML for a product.
	 *
	 * @param WC_Product $product Product.
	 * @return string|null Null = not a calculator product (keep the price).
	 */
	protected static function build( WC_Product $product ) {
		if ( APC_Calculator::uses_classic_measurement( $product ) ) {
			$data = self::classic( $product );
		} else {
			$calculator_id = APC_Calculator::for_product( $product );
			if ( ! $calculator_id ) {
				return null;
			}
			$data = self::formula( $product, $calculator_id );
		}

		/**
		 * Filters the catalogue price of a calculator product.
		 *
		 * @since 1.2.0
		 * @param array|null $data    array( 'amount' => float, 'unit' => string, 'from' => bool ), null = no price.
		 * @param WC_Product $product Product.
		 */
		$data = apply_filters( 'apc_catalog_price', $data, $product );

		if ( ! is_array( $data ) || empty( $data['amount'] ) || $data['amount'] <= 0 ) {
			return '<span class="apc-catalog-price apc-catalog-price--none">' . esc_html( self::fallback_text() ) . '</span>';
		}

		$amount = wc_get_price_to_display( $product, array( 'price' => (float) $data['amount'] ) );
		$prefix = ! empty( $data['from'] ) ? self::prefix() : '';
		$out    = '<span class="apc-catalog-price">';
		if ( '' !== $prefix ) {
			$out .= '<span class="apc-catalog-price__prefix">' . esc_html( $prefix ) . '</span> ';
		}
		$out .= wc_price( $amount );
		if ( ! empty( $data['unit'] ) ) {
			/* translators: %s: unit, for example "sq ft" */
			$out .= ' <span class="apc-catalog-price__unit">' . esc_html( sprintf( __( '/ %s', 'advance-pricing-calculator' ), $data['unit'] ) ) . '</span>';
		}
		return $out . '</span>';
	}

	/**
	 * Classic Measurement product: lowest price per unit.
	 *
	 * @param WC_Product $product Product (price_calculator or variable).
	 * @return array|null
	 */
	protected static function classic( WC_Product $product ) {
		$id   = $product->get_id();
		$type = (string) get_post_meta( $id, '_pc_measurement_type', true );

		if ( 'boxtiles' === $type ) {
			$box = (float) get_post_meta( $id, '_ext_boxtiles_persqft', true ) * (float) get_post_meta( $id, '_ext_boxtiles_totalarea_covered', true );
			return array(
				'amount' => $box,
				'unit'   => __( 'box', 'advance-pricing-calculator' ),
				'from'   => false,
			);
		}

		$ranges = get_post_meta( $id, '_pc_product_price_ranges', true );
		$ranges = is_array( $ranges ) ? $ranges : array();

		if ( $product->is_type( 'variable' ) ) {
			$amount = self::variable_lowest( $product, $ranges );
		} else {
			$amount = self::ranges_lowest( $ranges );
			if ( null === $amount ) {
				$amount = (float) get_post_meta( $id, '_pc_minimum_price', true );
			}
		}

		return array(
			'amount' => (float) $amount,
			'unit'   => self::unit( $id, $type ),
			'from'   => true,
		);
	}

	/**
	 * Price of one range row (sale price when set, like the price engine), or null when empty.
	 *
	 * @param array $range Range row.
	 * @return float|null
	 */
	protected static function range_price( $range ) {
		if ( ! is_array( $range ) ) {
			return null;
		}
		$sale  = isset( $range['sale_price_per_unit'] ) ? (string) $range['sale_price_per_unit'] : '';
		$price = isset( $range['price_per_unit'] ) ? (string) $range['price_per_unit'] : '';
		$value = '' !== $sale ? (float) $sale : ( '' !== $price ? (float) $price : 0.0 );
		return $value > 0 ? $value : null;
	}

	/**
	 * Lowest range price.
	 *
	 * @param array $ranges Ranges.
	 * @return float|null
	 */
	protected static function ranges_lowest( array $ranges ) {
		$lowest = null;
		foreach ( $ranges as $range ) {
			$value = self::range_price( $range );
			if ( null !== $value && ( null === $lowest || $value < $lowest ) ) {
				$lowest = $value;
			}
		}
		return $lowest;
	}

	/**
	 * Variable classic product: lowest variation price per unit, ranges replace or add to it
	 * (same rule as APC_Price_Engine::variation_unit_price()).
	 *
	 * @param WC_Product $product Variable product.
	 * @param array      $ranges  Ranges.
	 * @return float
	 */
	protected static function variable_lowest( WC_Product $product, array $ranges ) {
		// Cached by WooCommerce (product transient), no query per variation.
		$base = (float) $product->get_variation_price( 'min' );
		if ( ! $ranges ) {
			return $base;
		}
		$replace = 'yes' === get_post_meta( $product->get_id(), '_mpc_replace_price', true );
		$lowest  = null;
		foreach ( $ranges as $range ) {
			$value = self::range_price( $range );
			$value = null === $value ? $base : ( $replace ? $value : $value + $base );
			if ( null === $lowest || $value < $lowest ) {
				$lowest = $value;
			}
		}
		return (float) $lowest;
	}

	/**
	 * Pricing unit text of a classic product.
	 *
	 * @param int    $id   Product ID.
	 * @param string $type Measurement type.
	 * @return string
	 */
	protected static function unit( $id, $type ) {
		$keys = array(
			'weight'             => '_ext_weight_output_meta',
			'area'               => '_ext_area_output_meta',
			'length'             => '_ext_length_output_meta',
			'incremental_length' => '_ext_incremental_length_output_unit_meta',
			'volume'             => '_ext_volume_output_meta',
			'area_lw'            => '_ext_area_lw_unit_meta',
			'wall'               => '_ext_wall_unit_meta',
			'volumeadv'          => '_ext_volumeadv_unit_meta',
		);
		$code = isset( $keys[ $type ] ) ? (string) get_post_meta( $id, $keys[ $type ], true ) : '';
		$unit = str_replace( '_', ' ', $code );

		/**
		 * Filters the unit shown after the catalogue price.
		 *
		 * @since 1.2.0
		 * @param string $unit Unit text (for example "sq ft").
		 * @param string $code Unit code (for example "sq_ft").
		 * @param int    $id   Product ID.
		 */
		return (string) apply_filters( 'apc_catalog_price_unit', $unit, $code, $id );
	}

	/**
	 * Formula calculator: lowest total = every field at its lowest value.
	 * Not shown when a number / slider field has no minimum (the lowest total is unknown).
	 *
	 * @param WC_Product $product       Product.
	 * @param int        $calculator_id Calculator ID.
	 * @return array|null
	 */
	protected static function formula( WC_Product $product, $calculator_id ) {
		$config = APC_Calculator::get_config( $calculator_id );
		if ( ! $config || '' === trim( (string) $config['formula'] ) ) {
			return null;
		}

		$used   = APC_Formula::variables( $config['formula'] );
		$values = array();
		foreach ( $config['fields'] as $f ) {
			$name = $f['name'];
			switch ( $f['type'] ) {
				case 'hidden':
					$values[ $name ] = (float) $f['value'];
					break;
				case 'checkbox':
					$on              = (float) ( '' === $f['value'] ? 1 : $f['value'] );
					$values[ $name ] = min( 0.0, $on );
					break;
				case 'dropdown':
				case 'radio':
				case 'swatch':
					$options = wp_list_pluck( (array) $f['options'], 'value' );
					if ( ! $options ) {
						return null;
					}
					$values[ $name ] = (float) min( array_map( 'floatval', $options ) );
					break;
				default: // number, slider.
					if ( '' === (string) $f['min'] || ! is_numeric( $f['min'] ) ) {
						if ( in_array( $name, $used, true ) ) {
							return null;
						}
						$values[ $name ] = 0.0;
						break;
					}
					$values[ $name ] = (float) $f['min'];
			}
		}

		$base = $product->is_type( 'variable' ) ? (float) $product->get_variation_price( 'min' ) : (float) $product->get_price( 'edit' );
		try {
			$total = APC_Calculator::price( $config, $values, $base );
		} catch ( APC_Formula_Error $e ) {
			return null;
		}

		// Minimum charge and setup fee of the calculator (FEAT pricing extras), when that module is on.
		if ( class_exists( 'APC_Pricing_Extras' ) && is_callable( array( 'APC_Pricing_Extras', 'calculator_settings' ) ) ) {
			$set   = APC_Pricing_Extras::calculator_settings( $calculator_id );
			$total = max( (float) $total, (float) $set['min'] ) + (float) $set['fee'];
		}

		return array(
			'amount' => (float) $total,
			'unit'   => '',
			'from'   => true,
		);
	}
}

APC_Catalog_Price::init();
