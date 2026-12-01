<?php
/**
 * Multilingual + multi-currency compatibility (GAP-08).
 *
 * Multilingual (Polylang / WPML, only when active):
 * - wpml-config.xml (plugin root) copies the calculator settings to product translations and makes the
 *   text settings translatable. Polylang reads the same file.
 * - A translation that has no calculator settings of its own (for example created without copying the
 *   custom fields) reads them from the product in the default language.
 * - Formula calculator texts (field labels, option labels, units, result label) are registered as
 *   translatable strings and translated on the front end through the 'apc_calculator_config' filter.
 *
 * Multi-currency:
 * - Cart prices are set with $product->set_price() from raw shop-currency values and WooCommerce reads them
 *   back with get_price(), which currency switchers already convert. So the cart is not converted here
 *   (doing it would convert twice).
 * - Prices the plugin prints itself (pricing table, live calculator prices) pass through
 *   apply_filters( 'apc_convert_price', $amount ). No currency plugin = amount returned unchanged.
 *   Built-in callbacks: WPML WooCommerce Multilingual, FOX / WOOCS, CURCY, Aelia (first one found).
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Compat {

	/**
	 * String group / WPML context.
	 */
	const STRING_GROUP = 'Price Calculator';

	/**
	 * Product ID => default language product ID (0 = none) for this request.
	 *
	 * @var array
	 */
	protected static $sources = array();

	/**
	 * Re-entry guard for the meta fallback.
	 *
	 * @var bool
	 */
	protected static $busy = false;

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'plugins_loaded', array( __CLASS__, 'setup' ), 20 );
	}

	/**
	 * Add the hooks that are needed by the active plugins.
	 */
	public static function setup() {
		if ( self::multilingual() ) {
			add_filter( 'get_post_metadata', array( __CLASS__, 'fallback_meta' ), 20, 4 );
			add_filter( 'apc_calculator_for_product', array( __CLASS__, 'calculator_from_source' ), 99, 2 );
			add_filter( 'apc_calculator_config', array( __CLASS__, 'translate_config' ), 10, 2 );
			add_action( 'admin_init', array( __CLASS__, 'register_strings_polylang' ) );
			add_action( 'save_post_apc_calculator', array( __CLASS__, 'register_strings_wpml' ), 20 );
		}
		add_filter( 'apc_convert_price', array( __CLASS__, 'convert_price' ), 10 );
	}

	/**
	 * Polylang or WPML is active.
	 *
	 * @return bool
	 */
	public static function multilingual() {
		return self::polylang() || self::wpml();
	}

	/**
	 * Polylang is active.
	 *
	 * @return bool
	 */
	protected static function polylang() {
		return function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' );
	}

	/**
	 * WPML is active.
	 *
	 * @return bool
	 */
	protected static function wpml() {
		return defined( 'ICL_SITEPRESS_VERSION' );
	}

	/*
	 * ------------------------------------------------------------------
	 * Translated products.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Plugin product meta key (calculator settings, never stock or order data).
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	protected static function is_calculator_key( $key ) {
		if ( ! is_string( $key ) || '' === $key || 0 === strpos( $key, '_apc_quote_status' ) ) {
			return false;
		}
		return (bool) preg_match( '/^(_pc_|_pcv_|_ext_|_mpc_|_apc_)|^(min|max)_[a-z_]+_measurement_meta$|^(volumeadv|wall)_(min|max)_[a-z]+_meta$/', $key );
	}

	/**
	 * Same product in the default language, when $post_id is a translation of it.
	 *
	 * @param int $post_id Product ID.
	 * @return int Source product ID or 0.
	 */
	public static function source_id( $post_id ) {
		$post_id = (int) $post_id;
		if ( isset( self::$sources[ $post_id ] ) ) {
			return self::$sources[ $post_id ];
		}
		$source = 0;
		if ( self::polylang() ) {
			$default = pll_default_language();
			$source  = $default ? (int) pll_get_post( $post_id, $default ) : 0;
		} elseif ( self::wpml() ) {
			$default = apply_filters( 'wpml_default_language', null ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- WPML hook.
			$source  = $default ? (int) apply_filters( 'wpml_object_id', $post_id, get_post_type( $post_id ), false, $default ) : 0; // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- WPML hook.
		}
		self::$sources[ $post_id ] = ( $source && $source !== $post_id ) ? $source : 0;
		return self::$sources[ $post_id ];
	}

	/**
	 * A translated product without its own calculator setting reads it from the default language product.
	 *
	 * @param mixed  $value     Value from earlier filters (null = not short-circuited).
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @param bool   $single    Single value requested.
	 * @return mixed
	 */
	public static function fallback_meta( $value, $object_id, $meta_key, $single ) {
		if ( null !== $value || self::$busy || ! self::is_calculator_key( $meta_key ) ) {
			return $value;
		}
		if ( ! in_array( get_post_type( $object_id ), array( 'product', 'product_variation' ), true ) ) {
			return $value;
		}

		self::$busy = true;
		$own        = get_post_meta( $object_id, $meta_key, true );
		$source     = ( '' === $own || array() === $own ) ? self::source_id( $object_id ) : 0;
		$result     = $source ? get_post_meta( $source, $meta_key, $single ) : null;
		self::$busy = false;

		if ( null === $result ) {
			return $value;
		}
		// get_metadata() takes [0] of the array for single values.
		return $single ? array( $result ) : $result;
	}

	/**
	 * Calculator assignment rules (products / categories) are set on the default language products.
	 *
	 * @param int        $id      Calculator ID found so far.
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public static function calculator_from_source( $id, $product ) {
		if ( $id || ! is_a( $product, 'WC_Product' ) ) {
			return $id;
		}
		$source = self::source_id( $product->get_id() );
		return $source ? APC_Calculator::for_product( $source ) : $id;
	}

	/*
	 * ------------------------------------------------------------------
	 * Formula calculator strings.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Translatable texts of a calculator config: string name => text.
	 *
	 * @param int   $id     Calculator ID.
	 * @param array $config Config.
	 * @return array
	 */
	protected static function strings( $id, $config ) {
		$out = array();
		if ( ! empty( $config['result_label'] ) ) {
			$out[ 'calculator ' . $id . ' result label' ] = (string) $config['result_label'];
		}
		foreach ( (array) ( isset( $config['fields'] ) ? $config['fields'] : array() ) as $field ) {
			$name = isset( $field['name'] ) ? (string) $field['name'] : '';
			foreach ( array( 'label', 'unit' ) as $part ) {
				if ( ! empty( $field[ $part ] ) ) {
					$out[ 'calculator ' . $id . ' ' . $name . ' ' . $part ] = (string) $field[ $part ];
				}
			}
			foreach ( (array) ( isset( $field['options'] ) ? $field['options'] : array() ) as $i => $option ) {
				if ( ! empty( $option['label'] ) ) {
					$out[ 'calculator ' . $id . ' ' . $name . ' option ' . $i ] = (string) $option['label'];
				}
			}
		}
		return $out;
	}

	/**
	 * Translate one string.
	 *
	 * @param string $name String name.
	 * @param string $text Text.
	 * @return string
	 */
	protected static function translate( $name, $text ) {
		if ( self::polylang() && function_exists( 'pll__' ) ) {
			return pll__( $text );
		}
		return (string) apply_filters( 'wpml_translate_single_string', $text, self::STRING_GROUP, $name ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- WPML hook.
	}

	/**
	 * Translate the texts of a calculator on the front end (the admin editor keeps the saved texts).
	 *
	 * @param array $config Config.
	 * @param int   $id     Calculator ID.
	 * @return array
	 */
	public static function translate_config( $config, $id ) {
		if ( ! is_array( $config ) || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $config;
		}
		if ( ! empty( $config['result_label'] ) ) {
			$config['result_label'] = self::translate( 'calculator ' . $id . ' result label', $config['result_label'] );
		}
		if ( empty( $config['fields'] ) || ! is_array( $config['fields'] ) ) {
			return $config;
		}
		foreach ( $config['fields'] as $f => $field ) {
			$name = isset( $field['name'] ) ? (string) $field['name'] : '';
			foreach ( array( 'label', 'unit' ) as $part ) {
				if ( ! empty( $field[ $part ] ) ) {
					$config['fields'][ $f ][ $part ] = self::translate( 'calculator ' . $id . ' ' . $name . ' ' . $part, $field[ $part ] );
				}
			}
			if ( ! empty( $field['options'] ) && is_array( $field['options'] ) ) {
				foreach ( $field['options'] as $i => $option ) {
					if ( ! empty( $option['label'] ) ) {
						$config['fields'][ $f ]['options'][ $i ]['label'] = self::translate( 'calculator ' . $id . ' ' . $name . ' option ' . $i, $option['label'] );
					}
				}
			}
		}
		return $config;
	}

	/**
	 * Polylang: list calculator texts on Languages > Translations.
	 */
	public static function register_strings_polylang() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides whether to list strings.
		if ( ! self::polylang() || ! function_exists( 'pll_register_string' ) || ! isset( $_GET['page'] ) || 'mlang_strings' !== $_GET['page'] ) {
			return;
		}
		foreach ( self::calculator_ids() as $id ) {
			foreach ( self::strings( $id, (array) APC_Calculator::get_config( $id ) ) as $name => $text ) {
				pll_register_string( $name, $text, self::STRING_GROUP );
			}
		}
	}

	/**
	 * WPML: register calculator texts in String Translation when a calculator is saved.
	 *
	 * @param int $post_id Calculator ID.
	 */
	public static function register_strings_wpml( $post_id ) {
		if ( ! self::wpml() || wp_is_post_revision( $post_id ) ) {
			return;
		}
		foreach ( self::strings( $post_id, (array) APC_Calculator::get_config( $post_id ) ) as $name => $text ) {
			do_action( 'wpml_register_single_string', self::STRING_GROUP, $name, $text ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- WPML hook.
		}
	}

	/**
	 * Published calculator IDs.
	 *
	 * @return int[]
	 */
	protected static function calculator_ids() {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => APC_Calculator::POST_TYPE,
					'post_status'    => 'publish',
					'posts_per_page' => 500,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			)
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * Multi-currency.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Convert a shop-currency amount to the customer's currency (built-in callback of 'apc_convert_price').
	 * Returns the amount untouched when no supported currency plugin is active.
	 *
	 * @param mixed $amount Amount in the shop base currency.
	 * @return mixed
	 */
	public static function convert_price( $amount ) {
		if ( ! is_numeric( $amount ) ) {
			return $amount;
		}
		global $WOOCS; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- FOX / WOOCS global.

		if ( defined( 'WCML_VERSION' ) && has_filter( 'wcml_raw_price_amount' ) ) {
			return apply_filters( 'wcml_raw_price_amount', (float) $amount ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- WCML hook.
		}
		if ( is_object( $WOOCS ) && method_exists( $WOOCS, 'woocs_exchange_value' ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
			return $WOOCS->woocs_exchange_value( (float) $amount ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
		}
		if ( function_exists( 'wmc_get_price' ) ) {
			return wmc_get_price( (float) $amount );
		}
		if ( class_exists( 'WC_Aelia_CurrencySwitcher' ) ) {
			return apply_filters( 'wc_aelia_cs_convert', (float) $amount, get_option( 'woocommerce_currency' ), get_woocommerce_currency() ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- Aelia hook.
		}
		return $amount;
	}

	/**
	 * Conversion rate shop currency -> customer currency (1 when no currency plugin), for front-end scripts.
	 *
	 * @return float
	 */
	public static function rate() {
		$rate = (float) apply_filters( 'apc_convert_price', 1 ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- Documented in the file header.
		return $rate > 0 ? $rate : 1.0;
	}
}

APC_Compat::init();
