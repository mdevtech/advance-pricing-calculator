<?php
/**
 * Calculator design (FEAT-07), tier price display (FEAT-08), slider (FEAT-10) and stepper (FEAT-11) inputs.
 *
 * Everything here only adds to the existing markup: classes, a tier block inside the add to cart form
 * and small JS controls that drive the existing inputs. With the default settings ("Theme default",
 * "Tab", "Box") nothing is printed and no file is loaded, so existing stores see no change.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Design {

	/**
	 * Settings section key.
	 */
	const SECTION = 'design';

	/**
	 * Meta keys (product and calculator).
	 */
	const META_LAYOUT   = '_apc_design_layout';
	const META_TIERS    = '_apc_tier_display';
	const META_STYLE    = '_apc_input_style';
	const META_STEP     = '_apc_input_step';
	const META_STEPPERS = '_apc_design_steppers';
	const META_SCHEME   = '_apc_design_scheme';

	/**
	 * Single value measurement types (slider / stepper allowed).
	 */
	const SINGLE_TYPES = array( 'weight', 'area', 'length', 'volume', 'incremental_length' );

	/**
	 * Resolved settings of the product page being shown (null = not computed yet, false = nothing to do).
	 *
	 * @var array|false|null
	 */
	private static $page = null;

	/**
	 * Hook up.
	 */
	public static function init() {
		// Settings.
		add_filter( 'apc_settings_sections', array( __CLASS__, 'settings_section' ) );
		add_filter( 'apc_settings_fields_' . self::SECTION, array( __CLASS__, 'settings_fields' ) );

		// Admin.
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'product_tab' ), 30 );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'product_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product' ), 30 );
		add_action( 'add_meta_boxes_apc_calculator', array( __CLASS__, 'calculator_box' ) );
		add_action( 'save_post_apc_calculator', array( __CLASS__, 'save_calculator' ), 20, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_enqueue' ), 30 );

		// Front.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 30 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'apc_calculator_classes', array( __CLASS__, 'calculator_classes' ), 10, 4 );
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'product_tabs' ), 99 );
		add_action( 'pc_before_add_to_cart_button', array( __CLASS__, 'render_tiers' ), 20 );
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'render_tiers_variable' ), 20 );
	}

	/*
	 * ------------------------------------------------------------------
	 * Options.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Layouts.
	 *
	 * @return array
	 */
	public static function layouts() {
		return array(
			'theme'   => __( 'Theme default', 'advance-pricing-calculator' ),
			'minimal' => __( 'Minimal card', 'advance-pricing-calculator' ),
			'dark'    => __( 'Dark', 'advance-pricing-calculator' ),
			'split'   => __( 'Split panel', 'advance-pricing-calculator' ),
		);
	}

	/**
	 * Colour schemes.
	 *
	 * @return array
	 */
	public static function schemes() {
		return array(
			'neutral' => __( 'Neutral', 'advance-pricing-calculator' ),
			'blue'    => __( 'Blue', 'advance-pricing-calculator' ),
			'green'   => __( 'Green', 'advance-pricing-calculator' ),
			'red'     => __( 'Red', 'advance-pricing-calculator' ),
			'purple'  => __( 'Purple', 'advance-pricing-calculator' ),
			'orange'  => __( 'Orange', 'advance-pricing-calculator' ),
			'custom'  => __( 'Custom', 'advance-pricing-calculator' ),
		);
	}

	/**
	 * Pricing table displays.
	 *
	 * @return array
	 */
	public static function tier_displays() {
		return array(
			'tab'     => __( 'Tab (below the product)', 'advance-pricing-calculator' ),
			'list'    => __( 'List above Add to cart', 'advance-pricing-calculator' ),
			'stepped' => __( 'Stepped buttons above Add to cart', 'advance-pricing-calculator' ),
			'table'   => __( 'Table (regular vs sale) above Add to cart', 'advance-pricing-calculator' ),
		);
	}

	/**
	 * Input styles.
	 *
	 * @return array
	 */
	public static function input_styles() {
		return array(
			'box'     => __( 'Box', 'advance-pricing-calculator' ),
			'slider'  => __( 'Slider', 'advance-pricing-calculator' ),
			'both'    => __( 'Box + slider', 'advance-pricing-calculator' ),
			'stepper' => __( 'Stepper (− value +)', 'advance-pricing-calculator' ),
		);
	}

	/**
	 * Global layout.
	 *
	 * @return string
	 */
	public static function global_layout() {
		$value = (string) APC_Settings::get( 'apc_design_layout', 'theme' );
		return array_key_exists( $value, self::layouts() ) ? $value : 'theme';
	}

	/**
	 * Global colour scheme.
	 *
	 * @return string
	 */
	public static function global_scheme() {
		$value = (string) APC_Settings::get( 'apc_design_scheme', 'neutral' );
		return array_key_exists( $value, self::schemes() ) ? $value : 'neutral';
	}

	/**
	 * Custom primary colour.
	 *
	 * @return string
	 */
	public static function custom_primary() {
		$value = sanitize_hex_color( (string) APC_Settings::get( 'apc_design_custom_primary', '#2271b1' ) );
		return $value ? $value : '#2271b1';
	}

	/**
	 * Global tier display.
	 *
	 * @return string
	 */
	public static function global_tiers() {
		$value = (string) APC_Settings::get( 'apc_tier_display', 'tab' );
		return array_key_exists( $value, self::tier_displays() ) ? $value : 'tab';
	}

	/*
	 * ------------------------------------------------------------------
	 * Settings section.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Add the "Design" section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings_section( $sections ) {
		$sections[ self::SECTION ] = __( 'Design', 'advance-pricing-calculator' );
		return $sections;
	}

	/**
	 * Fields of the "Design" section.
	 *
	 * @return array
	 */
	public static function settings_fields() {
		return array(
			array(
				'title' => __( 'Calculator design', 'advance-pricing-calculator' ),
				'type'  => 'title',
				'desc'  => __( 'Look of the calculator box on the product page, for formula calculators and Measurement products. Products and calculators can override the layout.', 'advance-pricing-calculator' ),
				'id'    => 'apc_design',
			),
			array(
				'title'    => __( 'Default layout', 'advance-pricing-calculator' ),
				'id'       => 'apc_design_layout',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'default'  => 'theme',
				'options'  => self::layouts(),
				'desc_tip' => __( '"Theme default" keeps the current look and uses your theme styles.', 'advance-pricing-calculator' ),
			),
			array(
				'title'    => __( 'Colour scheme', 'advance-pricing-calculator' ),
				'id'       => 'apc_design_scheme',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'default'  => 'neutral',
				'options'  => self::schemes(),
				'desc_tip' => __( 'Colour of buttons, the active price tier, focus rings and the total. Used by every layout except "Theme default" and by the pricing tiers, slider and stepper.', 'advance-pricing-calculator' ),
			),
			array(
				'title'    => __( 'Primary colour', 'advance-pricing-calculator' ),
				'id'       => 'apc_design_custom_primary',
				'type'     => 'color',
				'css'      => 'width:6em;',
				'default'  => '#2271b1',
				'desc_tip' => __( 'Used when the colour scheme is "Custom". Text on this colour turns white or dark automatically.', 'advance-pricing-calculator' ),
			),
			array(
				'title'    => __( 'Pricing table display', 'advance-pricing-calculator' ),
				'id'       => 'apc_tier_display',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'default'  => 'tab',
				'options'  => self::tier_displays(),
				'desc_tip' => __( 'Where Measurement products show their pricing ranges. Above Add to cart, the tier that matches the entered measurement is highlighted as the customer types.', 'advance-pricing-calculator' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'apc_design',
			),
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * Product context.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Measurement type of a classic product ('' when it does not use the classic calculator).
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function classic_type( $product ) {
		if ( ! $product || ! class_exists( 'APC_Calculator' ) || ! APC_Calculator::uses_classic_measurement( $product ) ) {
			return '';
		}
		$type = (string) get_post_meta( $product->get_id(), '_pc_measurement_type', true );
		if ( '' === $type || 'none' === $type || 'yes' !== get_post_meta( $product->get_id(), '_ext_' . $type . '_price_meta', true ) ) {
			return '';
		}
		return $type;
	}

	/**
	 * Formula calculator ID of a product (0 = none).
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public static function formula_id( $product ) {
		if ( ! $product || ! class_exists( 'APC_Calculator' ) || ! $product->is_type( array( 'simple', 'variable' ) ) ) {
			return 0;
		}
		$id = APC_Calculator::for_product( $product );
		if ( ! $id ) {
			return 0;
		}
		$config = APC_Calculator::get_config( $id );
		return ( $config && ! empty( $config['fields'] ) && '' !== trim( (string) $config['formula'] ) ) ? $id : 0;
	}

	/**
	 * Layout for a product: product setting, then calculator setting, then global.
	 *
	 * @param WC_Product $product       Product.
	 * @param int        $calculator_id Formula calculator ID (0 = none).
	 * @return string
	 */
	public static function layout_for( $product, $calculator_id = 0 ) {
		$layouts = self::layouts();
		$own     = $product ? (string) get_post_meta( $product->get_id(), self::META_LAYOUT, true ) : '';
		if ( isset( $layouts[ $own ] ) ) {
			return $own;
		}
		if ( $calculator_id ) {
			$calc = (string) get_post_meta( $calculator_id, self::META_LAYOUT, true );
			if ( isset( $layouts[ $calc ] ) ) {
				return $calc;
			}
		}
		return self::global_layout();
	}

	/**
	 * Colour scheme for a product: product setting, then calculator setting, then global.
	 *
	 * @param WC_Product $product       Product.
	 * @param int        $calculator_id Formula calculator ID (0 = none).
	 * @return string
	 */
	public static function scheme_for( $product, $calculator_id = 0 ) {
		$schemes = self::schemes();
		$own     = $product ? (string) get_post_meta( $product->get_id(), self::META_SCHEME, true ) : '';
		if ( isset( $schemes[ $own ] ) ) {
			return $own;
		}
		if ( $calculator_id ) {
			$calc = (string) get_post_meta( $calculator_id, self::META_SCHEME, true );
			if ( isset( $schemes[ $calc ] ) ) {
				return $calc;
			}
		}
		return self::global_scheme();
	}

	/**
	 * Tier display for a classic product: product setting, then global.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function tiers_for( $product ) {
		$own = (string) get_post_meta( $product->get_id(), self::META_TIERS, true );
		return array_key_exists( $own, self::tier_displays() ) ? $own : self::global_tiers();
	}

	/**
	 * Pricing ranges shown by the tier display (same conditions as the legacy Pricing Table tab).
	 *
	 * @param WC_Product $product Product.
	 * @param string     $type    Measurement type.
	 * @return array
	 */
	public static function ranges_for( $product, $type ) {
		if ( '' === $type || 'boxtiles' === $type ) {
			return array();
		}
		$ranges = get_post_meta( $product->get_id(), '_pc_product_price_ranges', true );
		$rows   = array();
		if ( is_array( $ranges ) ) {
			foreach ( $ranges as $range ) {
				if ( ! is_array( $range ) || ! isset( $range['start_rang'], $range['end_rang'] ) || '' === (string) $range['start_rang'] || '' === (string) $range['end_rang'] ) {
					continue;
				}
				$rows[] = array(
					'start'   => (float) $range['start_rang'],
					'end'     => (float) $range['end_rang'],
					'regular' => isset( $range['price_per_unit'] ) && '' !== (string) $range['price_per_unit'] ? (float) $range['price_per_unit'] : null,
					'sale'    => isset( $range['sale_price_per_unit'] ) && '' !== (string) $range['sale_price_per_unit'] ? (float) $range['sale_price_per_unit'] : null,
				);
			}
		}
		return $rows;
	}

	/**
	 * Pricing unit label of a classic product (the unit the ranges are in).
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       Measurement type.
	 * @return string
	 */
	public static function pricing_unit( $product_id, $type ) {
		$keys = array(
			'weight'             => '_ext_weight_output_meta',
			'area'               => '_ext_area_output_meta',
			'length'             => '_ext_length_output_meta',
			'volume'             => '_ext_volume_output_meta',
			'incremental_length' => '_ext_incremental_length_output_unit_meta',
		);
		$key  = isset( $keys[ $type ] ) ? $keys[ $type ] : '_ext_' . $type . '_unit_meta';
		return self::unit_label( (string) get_post_meta( $product_id, $key, true ) );
	}

	/**
	 * Input unit label of a single value type.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       Measurement type.
	 * @return string
	 */
	public static function input_unit( $product_id, $type ) {
		return self::unit_label( (string) get_post_meta( $product_id, '_ext_' . $type . '_unit_meta', true ) );
	}

	/**
	 * Readable unit (sq_ft -> sq ft).
	 *
	 * @param string $unit Stored unit.
	 * @return string
	 */
	public static function unit_label( $unit ) {
		return trim( str_replace( '_', ' ', $unit ) );
	}

	/**
	 * Unit conversion of a single value type, as the product page and the server do it.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       Measurement type.
	 * @param string $context    'simple' or 'variable'.
	 * @return array|null array( operator, factor, decimals ) or null when no conversion.
	 */
	public static function conversion( $product_id, $type, $context ) {
		$keys = array(
			'weight'             => array( '_ext_weight_unit_meta', '_ext_weight_output_meta' ),
			'area'               => array( '_ext_area_unit_meta', '_ext_area_output_meta' ),
			'length'             => array( '_ext_length_unit_meta', '_ext_length_output_meta' ),
			'incremental_length' => array( '_ext_incremental_length_unit_meta', '_ext_incremental_length_output_unit_meta' ),
			'volume'             => array( '_ext_volume_unit_meta', '_ext_volume_output_meta' ),
		);
		if ( ! isset( $keys[ $type ] ) ) {
			return null;
		}
		$from = (string) get_post_meta( $product_id, $keys[ $type ][0], true );
		$to   = (string) get_post_meta( $product_id, $keys[ $type ][1], true );
		if ( $from === $to ) {
			return null;
		}
		static $table = null;
		if ( null === $table ) {
			$file  = PC_PCALCULATOR_INVOICES_DIR . 'Include/apc-unit-conversions.php';
			$table = file_exists( $file ) ? include $file : array();
		}
		$pair = $from . '>' . $to;
		return isset( $table[ $context ][ $type ][ $pair ] ) ? array_values( $table[ $context ][ $type ][ $pair ] ) : null;
	}

	/**
	 * Saved min / max of a single value type.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       Measurement type.
	 * @return array array( min|'', max|'' ).
	 */
	public static function min_max( $product_id, $type ) {
		$key = 'incremental_length' === $type ? 'il' : $type;
		$min = trim( (string) get_post_meta( $product_id, 'min_' . $key . '_measurement_meta', true ) );
		$max = trim( (string) get_post_meta( $product_id, 'max_' . $key . '_measurement_meta', true ) );
		return array( is_numeric( $min ) ? (float) $min : '', is_numeric( $max ) ? (float) $max : '' );
	}

	/**
	 * Measurement inputs of a classic product with their saved limits.
	 * Multi value types use the per dimension minimum / maximum of the Measurement tab.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       Measurement type.
	 * @param bool   $variable   Variable product.
	 * @return array List of array( selector, min|'', max|'', unit ).
	 */
	public static function input_fields( $product_id, $type, $variable ) {
		if ( in_array( $type, self::SINGLE_TYPES, true ) ) {
			list( $min, $max ) = self::min_max( $product_id, $type );
			return array( array( $variable ? '#input_qty' : '#pc_quantity_needed', $min, $max, self::input_unit( $product_id, $type ) ) );
		}
		$map = array(
			'area_lw'   => array(
				array( '#length_qty_area', '#vlength_qty_area', 'min_area_length_measurement_meta', 'max_area_length_measurement_meta' ),
				array( '#width_qty_area', '#vwidth_qty_area', 'min_area_width_measurement_meta', 'max_area_width_measurement_meta' ),
			),
			'wall'      => array(
				array( '#length_qty_wall', '#vlength_qty_area', 'wall_min_length_meta', 'wall_max_length_meta' ),
				array( '#width_qty_wall', '#vwidth_qty_area', 'wall_min_width_meta', 'wall_max_width_meta' ),
			),
			'volumeadv' => array(
				array( '#length_qty_vol', '#vlength_qty_vol', 'volumeadv_min_length_meta', 'volumeadv_max_length_meta' ),
				array( '#width_qty_vol', '#vwidth_qty_vol', 'volumeadv_min_width_meta', 'volumeadv_max_width_meta' ),
				array( '#height_qty_vol', '#vheight_qty_vol', 'volumeadv_min_height_meta', 'volumeadv_max_height_meta' ),
			),
			'boxtiles'  => array(
				array( '#length_qty', '', '', '' ),
				array( '#width_qty', '', '', '' ),
			),
		);
		if ( ! isset( $map[ $type ] ) ) {
			return array();
		}
		$fields = array();
		foreach ( $map[ $type ] as $row ) {
			$selector = $variable ? $row[1] : $row[0];
			if ( '' === $selector ) {
				continue;
			}
			$min      = '' === $row[2] ? '' : trim( (string) get_post_meta( $product_id, $row[2], true ) );
			$max      = '' === $row[3] ? '' : trim( (string) get_post_meta( $product_id, $row[3], true ) );
			$fields[] = array( $selector, is_numeric( $min ) ? (float) $min : '', is_numeric( $max ) ? (float) $max : '', '' );
		}
		return $fields;
	}

	/**
	 * Can a field show a slider (needs a maximum above the minimum)?
	 *
	 * @param array $field array( selector, min, max, unit ).
	 * @return bool
	 */
	private static function slidable( $field ) {
		return '' !== $field[2] && $field[2] > ( '' === $field[1] ? 0 : $field[1] );
	}

	/**
	 * Input style of a classic product, after checking it can be used
	 * (slider needs a maximum on at least one field; dropdown inputs keep the box).
	 *
	 * @param WC_Product $product Product.
	 * @param string     $type    Measurement type.
	 * @return string
	 */
	public static function input_style_for( $product, $type ) {
		$style = (string) get_post_meta( $product->get_id(), self::META_STYLE, true );
		if ( ! array_key_exists( $style, self::input_styles() ) || 'box' === $style ) {
			return 'box';
		}
		// Limited fraction options render a dropdown: nothing to slide or step.
		if ( in_array( $type, self::SINGLE_TYPES, true ) && 'limited_options' === get_post_meta( $product->get_id(), '_ext_' . $type . '_input_type', true ) ) {
			return 'box';
		}
		$fields = self::input_fields( $product->get_id(), $type, $product->is_type( 'variable' ) );
		if ( ! $fields ) {
			return 'box';
		}
		if ( 'stepper' !== $style && ! array_filter( $fields, array( __CLASS__, 'slidable' ) ) ) {
			return 'box';
		}
		return $style;
	}

	/**
	 * Step for slider / stepper.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $type    Measurement type.
	 * @return float
	 */
	public static function step_for( $product, $type ) {
		if ( 'incremental_length' === $type ) {
			$inc = (float) get_post_meta( $product->get_id(), '_ext_incremental_length_value_meta', true );
			if ( $inc > 0 ) {
				return $inc;
			}
		}
		$step = (float) get_post_meta( $product->get_id(), self::META_STEP, true );
		return $step > 0 ? $step : 1.0;
	}

	/**
	 * Everything the current product page needs (false = default look, nothing to load).
	 *
	 * @return array|false
	 */
	public static function page() {
		if ( null !== self::$page ) {
			return self::$page;
		}
		self::$page = false;
		if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) {
			return false;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product ) {
			return false;
		}

		$type    = self::classic_type( $product );
		$calc_id = $type ? 0 : self::formula_id( $product );
		if ( ! $type && ! $calc_id ) {
			return false;
		}

		$page = array(
			'product'  => $product->get_id(),
			'kind'     => $type ? 'classic' : 'formula',
			'type'     => $type,
			'variable' => $product->is_type( 'variable' ),
			'calc'     => $calc_id,
			'layout'   => self::layout_for( $product, $calc_id ),
			'scheme'   => self::scheme_for( $product, $calc_id ),
			'tiers'    => 'tab',
			'ranges'   => array(),
			'style'    => 'box',
			'steppers' => false,
		);

		if ( $type ) {
			$ranges = self::ranges_for( $product, $type );
			if ( $ranges ) {
				$page['tiers']  = self::tiers_for( $product );
				$page['ranges'] = $ranges;
			}
			$page['style'] = self::input_style_for( $product, $type );
		} else {
			$page['steppers'] = 'yes' === get_post_meta( $calc_id, self::META_STEPPERS, true );
		}

		$active = 'theme' !== $page['layout'] || 'tab' !== $page['tiers'] || 'box' !== $page['style'] || $page['steppers'];
		self::$page = $active ? $page : false;
		return self::$page;
	}

	/**
	 * Layout classes (empty for Theme default).
	 *
	 * @param string $layout Layout.
	 * @param string $scheme Colour scheme.
	 * @return array
	 */
	private static function layout_classes( $layout, $scheme ) {
		if ( 'theme' === $layout ) {
			return array();
		}
		return array( 'apc-design', 'apc-layout-' . $layout, 'apc-scheme-' . $scheme );
	}

	/*
	 * ------------------------------------------------------------------
	 * Front.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Body classes on a designed product page.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		$page = self::page();
		if ( $page ) {
			$classes = array_merge( $classes, self::layout_classes( $page['layout'], $page['scheme'] ) );
		}
		return $classes;
	}

	/**
	 * Formula calculator box classes.
	 *
	 * @param array      $classes Classes.
	 * @param int        $id      Calculator ID.
	 * @param array      $config  Config.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public static function calculator_classes( $classes, $id, $config, $product ) {
		$classes = array_merge( (array) $classes, self::layout_classes( self::layout_for( $product, $id ), self::scheme_for( $product, $id ) ) );
		if ( 'yes' === get_post_meta( $id, self::META_STEPPERS, true ) ) {
			$classes[] = 'apc-calculator--steppers';
		}
		return array_values( array_unique( $classes ) );
	}

	/**
	 * Remove the Pricing Table tab when the ranges are shown above Add to cart.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function product_tabs( $tabs ) {
		$page = self::page();
		if ( $page && 'tab' !== $page['tiers'] && isset( $tabs['product_question'] ) ) {
			unset( $tabs['product_question'] );
		}
		return $tabs;
	}

	/**
	 * Assets + client settings.
	 */
	public static function enqueue() {
		$page = self::page();
		if ( ! $page ) {
			return;
		}
		$dir = PC_PCALCULATOR_INVOICES_DIR . 'assets/modules/';
		$url = PC_PCALCULATOR_INVOICES_URL . 'assets/modules/';
		$ver = static function ( $file ) use ( $dir ) {
			return PC_PCALCULATOR_VERSION . '.' . ( file_exists( $dir . $file ) ? filemtime( $dir . $file ) : '0' );
		};

		$deps = wp_style_is( 'apc-calculator-front', 'enqueued' ) ? array( 'apc-calculator-front' ) : array();
		wp_enqueue_style( 'apc-design', $url . 'design.css', $deps, $ver( 'design.css' ) );
		if ( 'custom' === $page['scheme'] ) {
			wp_add_inline_style( 'apc-design', self::custom_css() );
		}

		wp_enqueue_script( 'apc-design', $url . 'design.js', array( 'jquery' ), $ver( 'design.js' ), true );
		wp_localize_script( 'apc-design', 'apcDesign', self::client_data( $page ) );
	}

	/**
	 * Custom scheme tokens.
	 *
	 * @return string
	 */
	public static function custom_css() {
		$primary = self::custom_primary();
		$rgb     = self::rgb( $primary );
		$text    = self::luminance( $rgb ) > 0.179 ? '#1d2327' : '#ffffff';
		$soft    = self::mix( $rgb, array( 255, 255, 255 ), 0.92 );
		$border  = self::mix( $rgb, array( 255, 255, 255 ), 0.7 );
		// Total on white: darken until AA. Accent on the dark surface: lighten until AA.
		$total = $rgb;
		for ( $i = 0; $i < 20 && self::contrast( $total, array( 255, 255, 255 ) ) < 4.5; $i++ ) {
			$total = self::mix( $total, array( 0, 0, 0 ), 0.1 );
		}
		$accent = $rgb;
		for ( $i = 0; $i < 20 && self::contrast( $accent, array( 29, 35, 39 ) ) < 4.5; $i++ ) {
			$accent = self::mix( $accent, array( 255, 255, 255 ), 0.15 );
		}
		return sprintf(
			'.apc-scheme-custom,.apc-calculator.apc-scheme-custom{--apc-primary:%1$s;--apc-primary-text:%2$s;--apc-header-bg:%3$s;--apc-border:%4$s;--apc-total-color:%5$s;--apc-accent-dark:%6$s;}',
			$primary,
			$text,
			self::hex( $soft ),
			self::hex( $border ),
			self::hex( $total ),
			self::hex( $accent )
		);
	}

	/**
	 * Hex to RGB.
	 *
	 * @param string $hex Colour.
	 * @return array
	 */
	private static function rgb( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	/**
	 * RGB to hex.
	 *
	 * @param array $rgb Colour.
	 * @return string
	 */
	private static function hex( $rgb ) {
		return sprintf( '#%02x%02x%02x', max( 0, min( 255, (int) round( $rgb[0] ) ) ), max( 0, min( 255, (int) round( $rgb[1] ) ) ), max( 0, min( 255, (int) round( $rgb[2] ) ) ) );
	}

	/**
	 * Mix two colours.
	 *
	 * @param array $a     Colour.
	 * @param array $b     Colour.
	 * @param float $share Share of $b.
	 * @return array
	 */
	private static function mix( $a, $b, $share ) {
		return array( $a[0] + ( $b[0] - $a[0] ) * $share, $a[1] + ( $b[1] - $a[1] ) * $share, $a[2] + ( $b[2] - $a[2] ) * $share );
	}

	/**
	 * Relative luminance.
	 *
	 * @param array $rgb Colour.
	 * @return float
	 */
	private static function luminance( $rgb ) {
		$c = array();
		foreach ( $rgb as $v ) {
			$v   = $v / 255;
			$c[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	/**
	 * Contrast ratio.
	 *
	 * @param array $a Colour.
	 * @param array $b Colour.
	 * @return float
	 */
	private static function contrast( $a, $b ) {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Settings for design.js.
	 *
	 * @param array $page Page settings.
	 * @return array
	 */
	private static function client_data( $page ) {
		$decode = static function ( $text ) {
			return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
		};
		$data = array(
			'kind'     => $page['kind'],
			'type'     => $page['type'],
			'variable' => $page['variable'],
			'layout'   => $page['layout'],
			'scheme'   => $page['scheme'],
			'style'    => $page['style'],
			'steppers' => $page['steppers'],
			'tiers'    => 'tab' !== $page['tiers'] && $page['ranges'] ? array(
				'ranges'     => $page['ranges'],
				'conversion' => self::conversion( $page['product'], $page['type'], $page['variable'] ? 'variable' : 'simple' ),
			) : null,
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
				'decrease' => __( 'Decrease', 'advance-pricing-calculator' ),
				'increase' => __( 'Increase', 'advance-pricing-calculator' ),
				/* translators: %s: field label */
				'slider'   => __( '%s slider', 'advance-pricing-calculator' ),
				/* translators: %s: amount */
				'active'   => __( 'Price tier applied: %s', 'advance-pricing-calculator' ),
			),
		);

		if ( 'classic' === $page['kind'] && 'box' !== $page['style'] ) {
			$product = wc_get_product( $page['product'] );
			$fields  = array();
			foreach ( self::input_fields( $page['product'], $page['type'], $page['variable'] ) as $field ) {
				$fields[] = array(
					'sel'    => $field[0],
					'min'    => '' === $field[1] ? 0 : $field[1],
					'max'    => $field[2],
					'unit'   => $field[3],
					'slider' => self::slidable( $field ),
				);
			}
			$data['input'] = array(
				'step'   => self::step_for( $product, $page['type'] ),
				'fields' => $fields,
			);
		}
		return $data;
	}

	/**
	 * Tier block for a simple Measurement product (inside the form, below the calculator).
	 */
	public static function render_tiers() {
		global $product;
		$page = self::page();
		if ( ! $page || 'classic' !== $page['kind'] || $page['variable'] || ! $product || $product->get_id() !== $page['product'] ) {
			return;
		}
		self::tiers_html( $product, $page );
	}

	/**
	 * Tier block for a variable product with a measurement type.
	 */
	public static function render_tiers_variable() {
		global $product;
		$page = self::page();
		if ( ! $page || 'classic' !== $page['kind'] || ! $page['variable'] || ! $product || $product->get_id() !== $page['product'] ) {
			return;
		}
		self::tiers_html( $product, $page );
	}

	/**
	 * Tier block markup.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $page    Page settings.
	 */
	private static function tiers_html( $product, $page ) {
		if ( 'tab' === $page['tiers'] || ! $page['ranges'] ) {
			return;
		}
		$display = $page['tiers'];
		$unit    = self::pricing_unit( $product->get_id(), $page['type'] );
		$adds    = $page['variable'] && 'yes' !== get_post_meta( $product->get_id(), '_mpc_replace_price', true );
		$classes = array( 'apc-tiers', 'apc-tiers--' . $display );
		if ( 'theme' === $page['layout'] ) {
			$classes[] = 'apc-scheme-' . $page['scheme'];
		}
		$per    = '' !== $unit ? ' / ' . $unit : '';
		$prefix = $adds ? '+' : '';

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" role="group" aria-labelledby="apc-tiers-title">';
		echo '<p class="apc-tiers__title" id="apc-tiers-title">' . esc_html__( 'Volume pricing', 'advance-pricing-calculator' ) . '</p>';

		if ( 'table' === $display ) {
			echo '<table class="apc-tiers__table"><thead><tr>';
			echo '<th scope="col">' . esc_html__( 'Quantity', 'advance-pricing-calculator' ) . '</th>';
			echo '<th scope="col">' . esc_html__( 'Regular', 'advance-pricing-calculator' ) . '</th>';
			echo '<th scope="col">' . esc_html__( 'Sale', 'advance-pricing-calculator' ) . '</th>';
			echo '</tr></thead><tbody>';
			foreach ( $page['ranges'] as $i => $range ) {
				$has_sale = null !== $range['sale'];
				echo '<tr class="apc-tier" data-apc-tier="' . esc_attr( $i ) . '">';
				echo '<th scope="row"><span class="apc-tier__mark" aria-hidden="true"></span>' . esc_html( self::range_label( $range, $unit ) ) . '</th>';
				echo '<td>' . ( null === $range['regular'] ? '&mdash;' : ( $has_sale ? '<del>' . wp_kses_post( wc_price( apply_filters( 'apc_convert_price', $range['regular'] ) ) ) . '</del>' : wp_kses_post( $prefix . wc_price( apply_filters( 'apc_convert_price', $range['regular'] ) ) ) ) ) . '</td>';
				echo '<td>' . ( $has_sale ? wp_kses_post( $prefix . wc_price( apply_filters( 'apc_convert_price', $range['sale'] ) ) ) : '&mdash;' ) . '</td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
			if ( '' !== $unit ) {
				/* translators: %s: unit */
				echo '<p class="apc-tiers__note">' . esc_html( sprintf( __( 'Prices per %s.', 'advance-pricing-calculator' ), $unit ) ) . ( $adds ? ' ' . esc_html__( 'Added to the price of the chosen option.', 'advance-pricing-calculator' ) : '' ) . '</p>';
			} elseif ( $adds ) {
				echo '<p class="apc-tiers__note">' . esc_html__( 'Added to the price of the chosen option.', 'advance-pricing-calculator' ) . '</p>';
			}
		} else {
			echo '<ol class="apc-tiers__list">';
			foreach ( $page['ranges'] as $i => $range ) {
				echo '<li class="apc-tier" data-apc-tier="' . esc_attr( $i ) . '">';
				if ( 'list' === $display ) {
					echo '<span class="apc-tier__mark" aria-hidden="true"></span>';
				}
				echo '<span class="apc-tier__range">' . esc_html( self::range_label( $range, $unit ) ) . '</span>';
				echo '<span class="apc-tier__price">' . self::price_html( $range, $prefix, $per ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from wc_price() and esc_html().
				echo '</li>';
			}
			echo '</ol>';
			if ( $adds ) {
				echo '<p class="apc-tiers__note">' . esc_html__( 'Added to the price of the chosen option.', 'advance-pricing-calculator' ) . '</p>';
			}
		}

		/* translators: %s: amount saved */
		$save = sprintf( esc_html__( 'You save %s', 'advance-pricing-calculator' ), '<strong class="apc-tiers__save-amount"></strong>' );
		echo '<p class="apc-tiers__save" aria-live="polite" hidden>' . wp_kses_post( $save ) . '</p>';
		echo '<span class="screen-reader-text apc-tiers__status" aria-live="polite"></span>';
		echo '</div>';
	}

	/**
	 * "0.001 – 10 kg".
	 *
	 * @param array  $range Range.
	 * @param string $unit  Unit.
	 * @return string
	 */
	private static function range_label( $range, $unit ) {
		$text = wc_format_localized_decimal( wc_format_decimal( $range['start'] ) ) . ' – ' . wc_format_localized_decimal( wc_format_decimal( $range['end'] ) );
		return trim( $text . ' ' . $unit );
	}

	/**
	 * Tier price with strike-through regular.
	 *
	 * @param array  $range  Range.
	 * @param string $prefix '+' when added to the variation price.
	 * @param string $per    ' / unit'.
	 * @return string
	 */
	private static function price_html( $range, $prefix, $per ) {
		if ( null === $range['regular'] && null === $range['sale'] ) {
			return '&mdash;';
		}
		$html = '';
		if ( null !== $range['sale'] ) {
			if ( null !== $range['regular'] ) {
				$html .= '<del>' . wc_price( apply_filters( 'apc_convert_price', $range['regular'] ) ) . '</del> ';
			}
			$html .= '<ins>' . $prefix . wc_price( apply_filters( 'apc_convert_price', $range['sale'] ) ) . '</ins>';
		} else {
			$html .= $prefix . wc_price( apply_filters( 'apc_convert_price', $range['regular'] ) );
		}
		return $html . '<span class="apc-tier__per">' . esc_html( $per ) . '</span>';
	}

	/*
	 * ------------------------------------------------------------------
	 * Admin: product.
	 * ------------------------------------------------------------------
	 */

	/**
	 * "Calculator display" product data tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function product_tab( $tabs ) {
		$tabs['apc_design'] = array(
			'label'    => __( 'Calculator display', 'advance-pricing-calculator' ),
			'target'   => 'apc_design_product_data',
			'class'    => array( 'show_if_price_calculator', 'show_if_simple', 'show_if_variable', 'hide_if_grouped', 'hide_if_external' ),
			'priority' => 75,
		);
		return $tabs;
	}

	/**
	 * Panel.
	 */
	public static function product_panel() {
		global $post;
		if ( ! $post ) {
			return;
		}
		$layouts = self::layouts();
		$tiers   = self::tier_displays();
		$type    = (string) get_post_meta( $post->ID, '_pc_measurement_type', true );

		echo '<div id="apc_design_product_data" class="panel woocommerce_options_panel hidden">';
		echo '<div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'          => self::META_LAYOUT,
				'label'       => __( 'Calculator design', 'advance-pricing-calculator' ),
				/* translators: %s: global layout name */
				'options'     => array( '' => sprintf( __( 'Use global setting (%s)', 'advance-pricing-calculator' ), $layouts[ self::global_layout() ] ) ) + $layouts,
				'value'       => (string) get_post_meta( $post->ID, self::META_LAYOUT, true ),
				'desc_tip'    => true,
				'description' => __( 'Layout of the calculator box on this product page. Overrides the calculator and the global setting.', 'advance-pricing-calculator' ),
			)
		);
		$schemes = self::schemes();
		woocommerce_wp_select(
			array(
				'id'          => self::META_SCHEME,
				'label'       => __( 'Colour scheme', 'advance-pricing-calculator' ),
				/* translators: %s: global colour scheme name */
				'options'     => array( '' => sprintf( __( 'Use global setting (%s)', 'advance-pricing-calculator' ), $schemes[ self::global_scheme() ] ) ) + $schemes,
				'value'       => (string) get_post_meta( $post->ID, self::META_SCHEME, true ),
				'desc_tip'    => true,
				'description' => __( 'Colour of the button, active price tier, slider, stepper and total. "Custom" uses the primary colour of the global Design settings.', 'advance-pricing-calculator' ),
			)
		);
		echo '</div>';

		echo '<div class="options_group apc-design-classic">';
		woocommerce_wp_select(
			array(
				'id'          => self::META_TIERS,
				'label'       => __( 'Pricing table display', 'advance-pricing-calculator' ),
				/* translators: %s: global display name */
				'options'     => array( '' => sprintf( __( 'Use global setting (%s)', 'advance-pricing-calculator' ), $tiers[ self::global_tiers() ] ) ) + $tiers,
				'value'       => (string) get_post_meta( $post->ID, self::META_TIERS, true ),
				'desc_tip'    => true,
				'description' => __( 'Where the pricing ranges of the Measurement tab are shown. Box tiles products have no pricing table.', 'advance-pricing-calculator' ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'          => self::META_STYLE,
				'label'       => __( 'Input style', 'advance-pricing-calculator' ),
				'options'     => self::input_styles(),
				'value'       => (string) get_post_meta( $post->ID, self::META_STYLE, true ),
				'desc_tip'    => true,
				'description' => __( 'Slider and stepper drive the measurement boxes of every Measurement type. The slider uses the minimum and maximum of the Measurement tab (per length, width and height); Box tiles have no maximum, so they use the stepper only.', 'advance-pricing-calculator' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => self::META_STEP,
				'label'             => __( 'Step', 'advance-pricing-calculator' ),
				'type'              => 'number',
				'placeholder'       => '1',
				'value'             => (string) get_post_meta( $post->ID, self::META_STEP, true ),
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
				'desc_tip'          => true,
				'description'       => __( 'How much one slider or stepper move changes the value. Empty = 1. Incremental length uses its own increment.', 'advance-pricing-calculator' ),
			)
		);

		$has_max = (bool) array_filter( self::input_fields( $post->ID, $type, false ), array( __CLASS__, 'slidable' ) );
		echo '<p class="form-field apc-design-nomax"' . ( $has_max ? ' data-has-max="1"' : '' ) . '><span class="description">' . esc_html__( 'The slider needs a maximum value for this measurement (Measurement tab, minimum and maximum). Fields without one keep the box.', 'advance-pricing-calculator' ) . '</span></p>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Save product settings (WooCommerce checked the nonce and capability before this hook).
	 *
	 * @param int $post_id Product ID.
	 */
	public static function save_product( $post_id ) {
		if ( ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WooCommerce before woocommerce_process_product_meta.
		$map = array(
			self::META_LAYOUT => array_keys( self::layouts() ),
			self::META_SCHEME => array_keys( self::schemes() ),
			self::META_TIERS  => array_keys( self::tier_displays() ),
			self::META_STYLE  => array_diff( array_keys( self::input_styles() ), array( 'box' ) ),
		);
		foreach ( $map as $key => $allowed ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}
			$value = sanitize_key( wp_unslash( $_POST[ $key ] ) );
			if ( in_array( $value, $allowed, true ) ) {
				update_post_meta( $post_id, $key, $value );
			} else {
				delete_post_meta( $post_id, $key );
			}
		}
		if ( isset( $_POST[ self::META_STEP ] ) ) {
			$step = wc_format_decimal( sanitize_text_field( wp_unslash( $_POST[ self::META_STEP ] ) ) );
			if ( '' !== $step && (float) $step > 0 ) {
				update_post_meta( $post_id, self::META_STEP, $step );
			} else {
				delete_post_meta( $post_id, self::META_STEP );
			}
		}
		// phpcs:enable
	}

	/*
	 * ------------------------------------------------------------------
	 * Admin: calculator.
	 * ------------------------------------------------------------------
	 */

	/**
	 * "Design" side box on the calculator screen.
	 */
	public static function calculator_box() {
		add_meta_box( 'apc-calc-design', __( 'Design', 'advance-pricing-calculator' ), array( __CLASS__, 'calculator_box_html' ), 'apc_calculator', 'side', 'default' );
	}

	/**
	 * Box content.
	 *
	 * @param WP_Post $post Calculator.
	 */
	public static function calculator_box_html( $post ) {
		$layouts = self::layouts();
		$current = (string) get_post_meta( $post->ID, self::META_LAYOUT, true );
		$schemes = self::schemes();
		$scheme  = (string) get_post_meta( $post->ID, self::META_SCHEME, true );
		wp_nonce_field( 'apc_design_calculator', 'apc_design_nonce' );
		?>
		<p class="post-attributes-label-wrapper"><label class="post-attributes-label" for="apc-design-layout"><?php esc_html_e( 'Layout', 'advance-pricing-calculator' ); ?></label></p>
		<select name="apc_design_layout" id="apc-design-layout" class="widefat">
			<?php /* translators: %s: global layout name */ ?>
			<option value=""><?php echo esc_html( sprintf( __( 'Use global setting (%s)', 'advance-pricing-calculator' ), $layouts[ self::global_layout() ] ) ); ?></option>
			<?php foreach ( $layouts as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="post-attributes-label-wrapper"><label class="post-attributes-label" for="apc-design-scheme"><?php esc_html_e( 'Colour scheme', 'advance-pricing-calculator' ); ?></label></p>
		<select name="apc_design_scheme" id="apc-design-scheme" class="widefat">
			<?php /* translators: %s: global colour scheme name */ ?>
			<option value=""><?php echo esc_html( sprintf( __( 'Use global setting (%s)', 'advance-pricing-calculator' ), $schemes[ self::global_scheme() ] ) ); ?></option>
			<?php foreach ( $schemes as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $scheme, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<p>
			<label for="apc-design-steppers">
				<input type="checkbox" name="apc_design_steppers" id="apc-design-steppers" value="yes" <?php checked( 'yes', get_post_meta( $post->ID, self::META_STEPPERS, true ) ); ?> />
				<?php esc_html_e( 'Number fields as steppers (− value +)', 'advance-pricing-calculator' ); ?>
			</label>
		</p>
		<p class="description"><?php esc_html_e( 'Steppers are used for number fields whose step is empty (moves by 1) or 1 or more. A product can override the layout and colour scheme. Custom colour and defaults: WooCommerce > Settings > Price Calculator > Design.', 'advance-pricing-calculator' ); ?></p>
		<?php
	}

	/**
	 * Save the box.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save_calculator( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! isset( $_POST['apc_design_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['apc_design_nonce'] ) ), 'apc_design_calculator' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$layout = isset( $_POST['apc_design_layout'] ) ? sanitize_key( wp_unslash( $_POST['apc_design_layout'] ) ) : '';
		if ( array_key_exists( $layout, self::layouts() ) ) {
			update_post_meta( $post_id, self::META_LAYOUT, $layout );
		} else {
			delete_post_meta( $post_id, self::META_LAYOUT );
		}
		$scheme = isset( $_POST['apc_design_scheme'] ) ? sanitize_key( wp_unslash( $_POST['apc_design_scheme'] ) ) : '';
		if ( array_key_exists( $scheme, self::schemes() ) ) {
			update_post_meta( $post_id, self::META_SCHEME, $scheme );
		} else {
			delete_post_meta( $post_id, self::META_SCHEME );
		}
		if ( isset( $_POST['apc_design_steppers'] ) && 'yes' === sanitize_key( wp_unslash( $_POST['apc_design_steppers'] ) ) ) {
			update_post_meta( $post_id, self::META_STEPPERS, 'yes' );
		} else {
			delete_post_meta( $post_id, self::META_STEPPERS );
		}
	}

	/**
	 * Admin script: dependent fields on the Design settings section and the product panel.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function admin_enqueue( $hook ) {
		$screen   = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$settings = 'woocommerce_page_wc-settings' === $hook && isset( $_GET['tab'], $_GET['section'] ) && APC_Settings::TAB === sanitize_key( wp_unslash( $_GET['tab'] ) ) && self::SECTION === sanitize_key( wp_unslash( $_GET['section'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen check only.
		$product  = $screen && 'product' === $screen->post_type && 'post' === $screen->base;
		if ( ! $settings && ! $product ) {
			return;
		}
		$file = PC_PCALCULATOR_INVOICES_DIR . 'assets/modules/design.js';
		wp_enqueue_script( 'apc-design-admin', PC_PCALCULATOR_INVOICES_URL . 'assets/modules/design.js', array( 'jquery' ), PC_PCALCULATOR_VERSION . '.' . ( file_exists( $file ) ? filemtime( $file ) : '0' ), true );
		wp_localize_script(
			'apc-design-admin',
			'apcDesignAdmin',
			array(
				'screen' => $settings ? 'settings' : 'product',
				'single' => self::SINGLE_TYPES,
			)
		);
	}
}

APC_Design::init();
