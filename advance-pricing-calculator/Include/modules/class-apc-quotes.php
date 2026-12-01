<?php
/**
 * Quotes (FEAT-06): "Request a quote" on measurement and formula calculator products.
 *
 * Off by default. When enabled in WooCommerce > Settings > Price Calculator > Quotes, products
 * can show a "Request a quote" button next to Add to cart, or replace Add to cart above a
 * threshold. Requests are priced on the server, saved as private `apc_quote` posts, emailed to
 * the store and the customer, and can be converted to a pending order with a payment link.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/quotes/class-apc-quotes-pricing.php';
require_once __DIR__ . '/quotes/class-apc-quotes-store.php';
require_once __DIR__ . '/quotes/class-apc-quotes-mail.php';
require_once __DIR__ . '/quotes/class-apc-quotes-front.php';
require_once __DIR__ . '/quotes/class-apc-quotes-admin.php';

/**
 * Settings, quote mode resolution and shared helpers.
 */
class APC_Quotes {

	const SECTION    = 'quotes';
	const POST_TYPE  = 'apc_quote';
	const MODE_META  = '_apc_quote_mode';
	const TOTAL_META = '_apc_quote_threshold_total';
	const QTY_META   = '_apc_quote_threshold_qty';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'apc_settings_sections', array( __CLASS__, 'add_section' ) );
		add_filter( 'apc_settings_fields_' . self::SECTION, array( __CLASS__, 'fields' ) );
		add_action( 'init', array( 'APC_Quotes_Store', 'register' ) );

		APC_Quotes_Front::init();
		APC_Quotes_Admin::init();
	}

	/*
	 * ------------------------------------------------------------------
	 * Settings.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Add the "Quotes" settings section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function add_section( $sections ) {
		$sections[ self::SECTION ] = __( 'Quotes', 'advance-pricing-calculator' );
		return $sections;
	}

	/**
	 * Mode labels.
	 *
	 * @param bool $with_global Add the "Use global setting" choice.
	 * @return array
	 */
	public static function modes( $with_global = false ) {
		$modes = array(
			'off'       => __( 'Off', 'advance-pricing-calculator' ),
			'button'    => __( 'Show "Request a quote" next to Add to cart', 'advance-pricing-calculator' ),
			'threshold' => __( 'Replace Add to cart above a threshold', 'advance-pricing-calculator' ),
		);
		if ( $with_global ) {
			$modes = array( '' => __( 'Use global setting', 'advance-pricing-calculator' ) ) + $modes;
		}
		return $modes;
	}

	/**
	 * Settings fields.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			array(
				'title' => __( 'Quotes', 'advance-pricing-calculator' ),
				'type'  => 'title',
				'desc'  => __( 'Let customers request a quote for measurement products and products with a formula calculator. Quotes are listed under Price Calculators > Quotes.', 'advance-pricing-calculator' ),
				'id'    => 'apc_quotes',
			),
			array(
				'title'   => __( 'Enable quotes', 'advance-pricing-calculator' ),
				'desc'    => __( 'Allow quote requests on the product page', 'advance-pricing-calculator' ),
				'id'      => 'apc_quotes_enabled',
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'title'    => __( 'Default quote mode', 'advance-pricing-calculator' ),
				'id'       => 'apc_quotes_mode',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'css'      => 'width:350px;max-width:100%;',
				'default'  => 'button',
				'options'  => self::modes(),
				'desc_tip' => __( 'Used by every measurement product and formula calculator product unless the product or calculator sets its own quote mode.', 'advance-pricing-calculator' ),
			),
			array(
				'title'             => __( 'Quote when total is above', 'advance-pricing-calculator' ),
				'id'                => 'apc_quotes_threshold_total',
				'type'              => 'number',
				'css'               => 'width:350px;max-width:100%;',
				'default'           => '',
				'placeholder'       => __( 'Not used', 'advance-pricing-calculator' ),
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
				/* translators: %s: currency symbol */
				'desc_tip'          => sprintf( __( 'Line total in %s. Above this amount Add to cart is replaced by "Request a quote". Leave empty to not use it.', 'advance-pricing-calculator' ), get_woocommerce_currency_symbol() ),
			),
			array(
				'title'             => __( 'Quote when measured quantity is above', 'advance-pricing-calculator' ),
				'id'                => 'apc_quotes_threshold_qty',
				'type'              => 'number',
				'css'               => 'width:350px;max-width:100%;',
				'default'           => '',
				'placeholder'       => __( 'Not used', 'advance-pricing-calculator' ),
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
				'desc_tip'          => __( 'Measured quantity in the pricing unit of a measurement product (for example square feet). Formula calculators use the total only. Leave empty to not use it.', 'advance-pricing-calculator' ),
			),
			array(
				'title'       => __( 'Send requests to', 'advance-pricing-calculator' ),
				'id'          => 'apc_quotes_recipient',
				'type'        => 'text',
				'css'         => 'width:350px;max-width:100%;',
				'default'     => '',
				'placeholder' => get_option( 'admin_email' ),
				'desc_tip'    => __( 'Email address that receives new quote requests. Separate several addresses with commas. Empty = site admin email.', 'advance-pricing-calculator' ),
			),
			array(
				'title'             => __( 'Quote valid for (days)', 'advance-pricing-calculator' ),
				'id'                => 'apc_quotes_validity',
				'type'              => 'number',
				'css'               => 'width:350px;max-width:100%;',
				'default'           => '30',
				'custom_attributes' => array(
					'min'  => '1',
					'step' => '1',
				),
				'desc_tip'          => __( 'Shown on the quote as "Valid until".', 'advance-pricing-calculator' ),
			),
			array(
				'title'       => __( 'Form intro text', 'advance-pricing-calculator' ),
				'id'          => 'apc_quotes_intro',
				'type'        => 'textarea',
				'css'         => 'width:350px;max-width:100%;height:80px;',
				'default'     => '',
				'placeholder' => self::default_intro(),
				'desc_tip'    => __( 'Short text shown at the top of the quote request form.', 'advance-pricing-calculator' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'apc_quotes',
			),
		);
	}

	/**
	 * Default form intro.
	 *
	 * @return string
	 */
	public static function default_intro() {
		return __( 'Leave your details and we will send you a quote for the size you entered.', 'advance-pricing-calculator' );
	}

	/**
	 * Quotes switched on.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return 'yes' === APC_Settings::get( 'apc_quotes_enabled', 'no' );
	}

	/**
	 * Quote validity in days.
	 *
	 * @return int
	 */
	public static function validity_days() {
		return max( 1, absint( APC_Settings::get( 'apc_quotes_validity', 30 ) ) );
	}

	/**
	 * Admin recipients.
	 *
	 * @return array
	 */
	public static function recipients() {
		$raw  = (string) APC_Settings::get( 'apc_quotes_recipient', '' );
		$list = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', $raw ) ) ), 'is_email' );
		return $list ? array_values( $list ) : array( get_option( 'admin_email' ) );
	}

	/**
	 * Form intro text.
	 *
	 * @return string
	 */
	public static function intro() {
		$text = trim( (string) APC_Settings::get( 'apc_quotes_intro', '' ) );
		return '' === $text ? self::default_intro() : $text;
	}

	/*
	 * ------------------------------------------------------------------
	 * Mode resolution.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Parent product (for variations).
	 *
	 * @param WC_Product|int $product Product or ID.
	 * @return WC_Product|null
	 */
	public static function parent_product( $product ) {
		$product = is_numeric( $product ) ? wc_get_product( $product ) : $product;
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return null;
		}
		if ( $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
		}
		return $product ? $product : null;
	}

	/**
	 * Formula calculator ID of a product (0 = none or unusable).
	 *
	 * @param WC_Product $product Parent product.
	 * @return int
	 */
	public static function calculator_id( $product ) {
		if ( ! $product->is_type( array( 'simple', 'variable' ) ) ) {
			return 0;
		}
		$id = APC_Calculator::for_product( $product );
		if ( ! $id ) {
			return 0;
		}
		$config = APC_Calculator::get_config( $id );
		if ( ! $config || empty( $config['fields'] ) || '' === trim( (string) $config['formula'] ) ) {
			return 0;
		}
		return $id;
	}

	/**
	 * Product kind for quotes: 'classic', 'formula' or '' (not eligible).
	 *
	 * @param WC_Product $product Parent product.
	 * @return string
	 */
	public static function kind( $product ) {
		if ( APC_Calculator::uses_classic_measurement( $product ) ) {
			return 'classic';
		}
		return self::calculator_id( $product ) ? 'formula' : '';
	}

	/**
	 * Clean a mode value.
	 *
	 * @param mixed $mode       Raw.
	 * @param bool  $allow_none Allow '' (use global).
	 * @return string
	 */
	public static function clean_mode( $mode, $allow_none = true ) {
		$mode = is_string( $mode ) ? $mode : '';
		if ( array_key_exists( $mode, self::modes( $allow_none ) ) ) {
			return $mode;
		}
		return $allow_none ? '' : 'off';
	}

	/**
	 * Clean a threshold value ('' = not used).
	 *
	 * @param mixed $value Raw.
	 * @return string
	 */
	public static function clean_threshold( $value ) {
		$value = str_replace( ',', '.', trim( (string) $value ) );
		if ( '' === $value || ! is_numeric( $value ) || (float) $value < 0 ) {
			return '';
		}
		return (string) (float) $value;
	}

	/**
	 * Quote settings that apply to a product.
	 *
	 * Order: product override > formula calculator override > global default.
	 *
	 * @param WC_Product|int $product Product, variation or ID.
	 * @return array { mode: off|button|threshold, kind, total: float|null, qty: float|null }
	 */
	public static function settings_for( $product ) {
		$off     = array(
			'mode'  => 'off',
			'kind'  => '',
			'total' => null,
			'qty'   => null,
		);
		$product = self::parent_product( $product );
		if ( ! $product || ! self::enabled() ) {
			return $off;
		}
		$kind = self::kind( $product );
		if ( '' === $kind ) {
			return $off;
		}

		$calc_id = 'formula' === $kind ? self::calculator_id( $product ) : 0;
		$mode    = self::clean_mode( $product->get_meta( self::MODE_META ) );
		if ( '' === $mode && $calc_id ) {
			$mode = self::clean_mode( get_post_meta( $calc_id, self::MODE_META, true ) );
		}
		if ( '' === $mode ) {
			$mode = self::clean_mode( APC_Settings::get( 'apc_quotes_mode', 'button' ), false );
		}

		$total = self::clean_threshold( $product->get_meta( self::TOTAL_META ) );
		if ( '' === $total && $calc_id ) {
			$total = self::clean_threshold( get_post_meta( $calc_id, self::TOTAL_META, true ) );
		}
		if ( '' === $total ) {
			$total = self::clean_threshold( APC_Settings::get( 'apc_quotes_threshold_total', '' ) );
		}

		$qty = '';
		if ( 'classic' === $kind ) {
			$qty = self::clean_threshold( $product->get_meta( self::QTY_META ) );
			if ( '' === $qty ) {
				$qty = self::clean_threshold( APC_Settings::get( 'apc_quotes_threshold_qty', '' ) );
			}
		}

		$settings = array(
			'mode'  => $mode,
			'kind'  => $kind,
			'total' => '' === $total ? null : (float) $total,
			'qty'   => '' === $qty ? null : (float) $qty,
		);

		/**
		 * Filters the quote settings of a product.
		 *
		 * @since 1.2.0
		 * @param array      $settings Mode, kind, total and qty thresholds.
		 * @param WC_Product $product  Parent product.
		 */
		return (array) apply_filters( 'apc_quote_settings', $settings, $product );
	}

	/**
	 * Is an evaluated price over the threshold of these settings ("above" = strictly greater).
	 *
	 * @param array $settings From settings_for().
	 * @param array $eval     From APC_Quotes_Pricing::evaluate().
	 * @return bool
	 */
	public static function is_over( array $settings, array $eval ) {
		if ( 'threshold' !== $settings['mode'] || empty( $eval['ok'] ) ) {
			return false;
		}
		if ( null !== $settings['total'] && (float) $eval['total'] > (float) $settings['total'] ) {
			return true;
		}
		if ( null !== $settings['qty'] && null !== $eval['measure'] && (float) $eval['measure'] > (float) $settings['qty'] ) {
			return true;
		}
		return false;
	}

	/**
	 * Path of a template (theme override: yourtheme/advance-pricing-calculator/quotes/<file>).
	 *
	 * @param string $file File name in templates/quotes/.
	 * @param array  $args Variables for the template.
	 */
	public static function template( $file, array $args = array() ) {
		wc_get_template( 'quotes/' . $file, $args, 'advance-pricing-calculator/', PC_PCALCULATOR_INVOICES_DIR . 'templates/' );
	}

	/**
	 * Template output as a string.
	 *
	 * @param string $file File name in templates/quotes/.
	 * @param array  $args Variables.
	 * @return string
	 */
	public static function template_html( $file, array $args = array() ) {
		return wc_get_template_html( 'quotes/' . $file, $args, 'advance-pricing-calculator/', PC_PCALCULATOR_INVOICES_DIR . 'templates/' );
	}

	/**
	 * Asset version (cache busting).
	 *
	 * @param string $file File in assets/modules/.
	 * @return string
	 */
	public static function asset_version( $file ) {
		$path = PC_PCALCULATOR_INVOICES_DIR . 'assets/modules/' . $file;
		return PC_PCALCULATOR_VERSION . '.' . ( file_exists( $path ) ? filemtime( $path ) : '0' );
	}
}

APC_Quotes::init();
