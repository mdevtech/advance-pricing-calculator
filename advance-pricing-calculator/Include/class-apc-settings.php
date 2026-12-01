<?php
/**
 * Global settings: WooCommerce > Settings > Price Calculator.
 *
 * Each feature adds its own section from its own file:
 *   add_filter( 'apc_settings_sections', function ( $sections ) { $sections['quotes'] = __( 'Quotes', '...' ); return $sections; } );
 *   add_filter( 'apc_settings_fields_quotes', function ( $fields ) { return array( ...WooCommerce settings API fields... ); } );
 * Option IDs must start with `apc_`. Read them with APC_Settings::get( 'apc_x', $default ).
 * The first section ('' = General) lists links to the other parts of the plugin.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Settings {

	const TAB = 'apc';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'woocommerce_settings_tabs_array', array( __CLASS__, 'add_tab' ), 60 );
		add_action( 'woocommerce_sections_' . self::TAB, array( __CLASS__, 'output_sections' ) );
		add_action( 'woocommerce_settings_' . self::TAB, array( __CLASS__, 'output' ) );
		add_action( 'woocommerce_settings_save_' . self::TAB, array( __CLASS__, 'save' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PC_PCALCULATOR_INVOICES_DIR . 'advance-pricing-calculator.php' ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Read a setting.
	 *
	 * @param string $key     Option name.
	 * @param mixed  $default Default when not saved.
	 * @return mixed
	 */
	public static function get( $key, $default = '' ) {
		$value = get_option( $key, null );
		return null === $value ? $default : $value;
	}

	/**
	 * Settings page URL.
	 *
	 * @param string $section Section key.
	 * @return string
	 */
	public static function url( $section = '' ) {
		return admin_url( 'admin.php?page=wc-settings&tab=' . self::TAB . ( $section ? '&section=' . rawurlencode( $section ) : '' ) );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function add_tab( $tabs ) {
		$tabs[ self::TAB ] = __( 'Price Calculator', 'advance-pricing-calculator' );
		return $tabs;
	}

	/**
	 * Sections ('' = General).
	 *
	 * @return array
	 */
	public static function sections() {
		/**
		 * Filters the settings sections.
		 *
		 * @since 1.2.0
		 * @param array $sections Key => label.
		 */
		$sections = (array) apply_filters( 'apc_settings_sections', array() );
		// The General section only holds an intro; show it only when something adds fields to it.
		if ( empty( $sections ) || has_filter( 'apc_settings_fields_general' ) ) {
			$sections = array( '' => __( 'General', 'advance-pricing-calculator' ) ) + $sections;
		}
		return $sections;
	}

	/**
	 * Current section key.
	 *
	 * @return string
	 */
	private static function current() {
		global $current_section;
		$section  = (string) $current_section;
		$sections = self::sections();
		if ( array_key_exists( $section, $sections ) ) {
			return $section;
		}
		$keys = array_keys( $sections );
		return (string) reset( $keys );
	}

	/**
	 * Section links.
	 */
	public static function output_sections() {
		$sections = self::sections();
		if ( count( $sections ) < 2 ) {
			return;
		}
		$current = self::current();
		echo '<ul class="subsubsub">';
		$keys = array_keys( $sections );
		foreach ( $sections as $key => $label ) {
			printf(
				'<li><a href="%1$s" class="%2$s">%3$s</a>%4$s</li>',
				esc_url( self::url( $key ) ),
				$current === $key ? 'current' : '',
				esc_html( $label ),
				end( $keys ) === $key ? '' : ' | '
			);
		}
		echo '</ul><br class="clear" />';
	}

	/**
	 * Fields of a section.
	 *
	 * @param string $section Section key.
	 * @return array
	 */
	public static function fields( $section ) {
		if ( '' === $section ) {
			$fields = array(
				array(
					'title' => __( 'Price Calculator', 'advance-pricing-calculator' ),
					'type'  => 'title',
					/* translators: %s: link to the calculators list */
					'desc'  => sprintf( __( 'Global settings for measurement products and formula calculators. Manage your calculators under %s.', 'advance-pricing-calculator' ), '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . APC_Calculator::POST_TYPE ) ) . '">' . esc_html__( 'Price Calculators', 'advance-pricing-calculator' ) . '</a>' ),
					'id'    => 'apc_general',
				),
			);
			/**
			 * Filters the General section fields.
			 *
			 * @since 1.2.0
			 * @param array $fields Fields (after the title).
			 */
			$fields   = array_merge( $fields, (array) apply_filters( 'apc_settings_fields_general', array() ) );
			$fields[] = array(
				'type' => 'sectionend',
				'id'   => 'apc_general',
			);
			return $fields;
		}

		/**
		 * Filters the fields of a settings section.
		 *
		 * @since 1.2.0
		 * @param array $fields Fields (WooCommerce settings API format, option IDs start with apc_).
		 */
		return (array) apply_filters( 'apc_settings_fields_' . $section, array() );
	}

	/**
	 * Output the current section.
	 */
	public static function output() {
		WC_Admin_Settings::output_fields( self::fields( self::current() ) );
	}

	/**
	 * Save the current section.
	 */
	public static function save() {
		WC_Admin_Settings::save_fields( self::fields( self::current() ) );
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'advance-pricing-calculator' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . APC_Calculator::POST_TYPE ) ) . '">' . esc_html__( 'Calculators', 'advance-pricing-calculator' ) . '</a>'
		);
		return $links;
	}
}

APC_Settings::init();
