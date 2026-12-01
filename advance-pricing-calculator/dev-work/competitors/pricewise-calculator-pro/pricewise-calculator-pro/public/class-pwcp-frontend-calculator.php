<?php
/**
 * Frontend Calculator
 * 
 * File: public/class-pwcp-frontend-calculator.php
 * 
 * @package PriceWise_Calculator_Pro
 * @since 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load dependencies
require_once PWCP_PLUGIN_DIR . 'includes/class-pwcp-base-ajax-handler.php';
require_once PWCP_PLUGIN_DIR . 'includes/traits/trait-pwcp-security-validation.php';
require_once PWCP_PLUGIN_DIR . 'includes/class-pwcp-input-sanitizer.php';
require_once PWCP_PLUGIN_DIR . 'includes/class-pwcp-response-factory.php';

/**
 * PWCP Frontend Calculator Class
 * 
 * @since 1.0.0
 */
class PWCP_Frontend_Calculator extends PWCP_Base_Ajax_Handler {
	
	use PWCP_Security_Validation_Trait;
	
	/**
	 * Cache group
	 *
	 * @var string
	 */
	private $cache_group = 'pwcp_frontend';
	
	/**
	 * Admin settings cache
	 *
	 * @var array|null
	 */
	private $general_settings = null;
	
	/**
	 * Design settings cache
	 *
	 * @var array|null
	 */
	private $design_settings = null;
	
	/**
	 * Calculation settings cache
	 *
	 * @var array|null
	 */
	private $calculation_settings = null;

	/**
	 * Customer-facing text labels cache
	 *
	 * @var array|null
	 */
	private $text_settings = null;

	/**
	 * Constructor
	 *
	 * Initialize frontend calculator functionality
	 */
	public function __construct() {
		// AJAX methods called by PWCP_Ajax_Handler router
		
		// Frontend assets and shortcode
		add_action( 'wp_enqueue_scripts', array( $this, 'pwcp_enqueue_frontend_assets' ) );
		add_shortcode( 'pwcp_calculator', array( $this, 'pwcp_calculator_shortcode' ) );
		
		add_action( 'wp_head', array( $this, 'pwcp_output_dynamic_css' ), 100 );
	}
	
	/**
	 * Check if we're in a WooCommerce context
	 *
	 * @return bool
	 */
	private function pwcp_is_wc_context() {
		return function_exists( 'is_shop' )
			&& ( is_product() || is_shop() || is_product_category() );
	}
	
	/**
	 * Load admin settings with caching
	 */
	private function pwcp_load_admin_settings() {
		if ( null === $this->general_settings ) {
			$this->general_settings = get_option( 'pwcp_general_settings', array() );
		}
		
		if ( null === $this->design_settings ) {
			$this->design_settings = get_option( 'pwcp_design_settings', array() );
		}
		
		if ( null === $this->calculation_settings ) {
			$this->calculation_settings = get_option( 'pwcp_calculation_settings', array() );
		}

		if ( null === $this->text_settings ) {
			$this->text_settings = get_option( 'pwcp_text_settings', array() );
		}
	}
	
	/**
	 * Unified setting getter
	 *
	 * @param string $type Setting type.
	 * @param string $key Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	private function get_setting( $type, $key, $default = '' ) {
		$this->pwcp_load_admin_settings();
		
		$settings_map = array(
			'general'     => $this->general_settings,
			'design'      => $this->design_settings,
			'calculation' => $this->calculation_settings,
			'text'        => $this->text_settings,
		);

		return isset( $settings_map[ $type ][ $key ] ) ? $settings_map[ $type ][ $key ] : $default;
	}

	/**
	 * Get a customer-facing text label: the shop owner's saved value if set,
	 * otherwise the (translatable) English default from the shared registry.
	 *
	 * @param string $key Label key.
	 * @return string
	 */
	private function pwcp_text( $key ) {
		$value = $this->get_setting( 'text', $key, '' );
		if ( is_string( $value ) && '' !== $value ) {
			return $value;
		}
		$labels = function_exists( 'pwcp_customer_text_labels' ) ? pwcp_customer_text_labels() : array();
		return isset( $labels[ $key ]['default'] ) ? $labels[ $key ]['default'] : '';
	}

	/**
	 * Build all customer-facing labels (saved value or translatable default)
	 * for handing to the frontend JavaScript.
	 *
	 * @return array
	 */
	private function pwcp_all_text_labels() {
		$labels = array();
		if ( function_exists( 'pwcp_customer_text_labels' ) ) {
			foreach ( pwcp_customer_text_labels() as $key => $def ) {
				$labels[ $key ] = $this->pwcp_text( $key );
			}
		}
		return $labels;
	}
	
	/**
	 * Output dynamic CSS
	 */
public function pwcp_output_dynamic_css() {
    if (is_admin()) {
        return;
    }
    
    $this->pwcp_load_admin_settings();
    
    // THESE ARE THE DEFAULTS - MUST MATCH YOUR ADMIN SETTINGS
    $header_bg_color = $this->get_setting( 'design', 'header_background_color', '#844CA9' );
    $title_color = $this->get_setting( 'design', 'title_color', '#ffffff' );
    $subtitle_color = $this->get_setting( 'design', 'subtitle_color', '#e5e7eb' );
    $background_color = $this->get_setting( 'design', 'background_color', '#ffffff' );
    $text_color = $this->get_setting( 'design', 'text_color', '#333333' );
    $add_to_cart_button_color = $this->get_setting( 'design', 'add_to_cart_button_color', '#844CA9' );
    $next_button_color = $this->get_setting( 'design', 'next_button_color', '#844CA9' );
    $previous_button_color = $this->get_setting( 'design', 'previous_button_color', '#6b7280' );
    $validation_bg_color = $this->get_setting( 'design', 'validation_background_color', '#e45949' );
    $validation_text_color = $this->get_setting( 'design', 'validation_text_color', '#ffffff' );
    $price_badge_bg_color = $this->get_setting( 'design', 'price_badge_background_color', '#844CA9' );
    $price_badge_text_color = $this->get_setting( 'design', 'price_badge_text_color', '#ffffff' );
    $selection_indicator_color = $this->get_setting( 'design', 'selection_indicator_color', '#6b7280' );
    $selected_option_bg_color = $this->get_setting( 'design', 'selected_option_background_color', '#844CA9' );
    $footer_bg_color = $this->get_setting( 'design', 'footer_background_color', '#e1ccf0' );
    $footer_price_color = $this->get_setting( 'design', 'footer_price_color', '#844CA9' );
    $price_label_color = $this->get_setting( 'design', 'price_label_color', '#844CA9' );
    $footer_text_color = $this->get_setting( 'design', 'footer_text_color', '#844CA9' );
    $progress_bar_color = $this->get_setting( 'design', 'progress_bar_color', '#844CA9' );
    $border_radius = absint( $this->get_setting( 'design', 'border_radius', 12 ) );
    $box_shadow = $this->get_setting( 'design', 'box_shadow', true );
    $animation_effects = $this->get_setting( 'design', 'animation_effects', true );
    $calculator_width = $this->get_setting( 'design', 'calculator_width', 'auto' );
    
		/*
		 * Readable words, whatever colours the shop picks (from PriceWise Pro 2.5.4). Every word
		 * drawn on a colour from these settings is checked against that colour (4.5 to 1) and made
		 * darker or lighter only when it could not be read. Before, with StoreWise's starter colours
		 * the footer words were dark on dark, the purple price was faint on the light purple footer,
		 * and a light brand colour hid the white title.
		 */
		$pwcp_hdr_dark      = $this->pwcp_adjust_color_brightness( $header_bg_color, -10 );
		$title_color        = $this->pwcp_readable_on( $title_color, array( $header_bg_color, $pwcp_hdr_dark ), 4.5 );
		$subtitle_color     = $this->pwcp_readable_on( $subtitle_color, array( $header_bg_color, $pwcp_hdr_dark ), 4.5 );
		$price_badge_text_color = $this->pwcp_readable_on( $price_badge_text_color, array( $price_badge_bg_color ), 4.5 );
		$footer_text_color  = $this->pwcp_readable_on( $footer_text_color, array( $footer_bg_color ), 4.5 );
		$price_label_color  = $this->pwcp_readable_on( $price_label_color, array( $footer_bg_color ), 4.5 );
		$footer_price_color = $this->pwcp_readable_on( $footer_price_color, array( $footer_bg_color ), 4.5 );
		$validation_text_color = $this->pwcp_readable_on( $validation_text_color, array( $validation_bg_color, $this->pwcp_adjust_color_brightness( $validation_bg_color, -20 ) ), 4.5 );

		// Build CSS string
		$css = '/* PriceWise Calculator Pro - Dynamic CSS */';
		$css .= '.pwcp-cond-hidden{display:none !important;}';
		$css .= '.pwcp-calculator-container.pwcp-display-inline{background:transparent !important;box-shadow:none !important;border-radius:0 !important;width:100% !important;max-width:none !important;}';
		$css .= '.pwcp-display-inline .pwcp-calculator-header,.pwcp-display-inline .pwcp-nav-header,.pwcp-display-inline .pwcp-step-progress-bar{display:none !important;}';
		$css .= '.pwcp-display-inline .pwcp-form-section{padding:0 !important;}';
		$css .= '.pwcp-display-inline .pwcp-field-step{background:transparent !important;}';
		$css .= '.pwcp-display-inline .pwcp-footer-section{background:transparent !important;box-shadow:none !important;border-radius:0 !important;padding:14px 0 0 !important;}';
		$css .= '.pwcp-display-all .pwcp-validation-message{display:none !important;}';
		// Stepped calculators: give each step a stable minimum height so short
		// single-field steps (a dropdown, a number) don't resize - and clip - as the
		// shopper moves between them. Taller steps still grow past this on their own.
		$css .= '.pwcp-calculator-container[data-display-style="steps"] .pwcp-field-step{min-height:120px;}';
		// Hide the step counter until JS has set the correct (visible) count, so a
		// default-hidden step never shows a wrong total like "7" before it becomes "6".
		$css .= '.pwcp-steps-initializing .pwcp-step-counter{visibility:hidden;}';
		$css .= '.pwcp-display-all .pwcp-nav-header,.pwcp-display-all .pwcp-step-progress-bar{display:none !important;}';
		$css .= '.pwcp-display-inline .pwcp-progress-bar,.pwcp-display-inline .pwcp-progress-text,.pwcp-single-field .pwcp-progress-bar,.pwcp-single-field .pwcp-progress-text{display:none !important;}';
		
		$css .= '.pwcp-calculator-container.pwcp-modern-design {';
		$css .= 'background-color: ' . esc_attr( $background_color ) . ';';
		$css .= 'color: ' . esc_attr( $text_color ) . ';';
		$css .= 'border-radius: ' . esc_attr( $border_radius ) . 'px;';
		if ( 'auto' !== $calculator_width ) {
			$css .= 'width: ' . esc_attr( $calculator_width ) . ';';
			$css .= 'max-width: 100%;';
		}
		if ( $box_shadow ) {
			$css .= 'box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);';
		}
		$css .= '}';
		
		$css .= '.pwcp-calculator-header {';
		$css .= 'background: ' . esc_attr( $header_bg_color ) . ';';
		$css .= 'background: linear-gradient(135deg, ' . esc_attr( $header_bg_color ) . ' 0%, ' . esc_attr( $this->pwcp_adjust_color_brightness( $header_bg_color, -10 ) ) . ' 100%);';
		$css .= 'border-radius: ' . esc_attr( $border_radius ) . 'px ' . esc_attr( $border_radius ) . 'px 0 0;';
		$css .= '}';
		
		$css .= '.pwcp-calculator-header .pwcp-calculator-title {';
		$css .= 'color: ' . esc_attr( $title_color ) . ';';
		$css .= '}';
		
		$css .= '.pwcp-calculator-header .pwcp-calculator-description {';
		$css .= 'color: ' . esc_attr( $subtitle_color ) . ';';
		$css .= '}';
		
		$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-next-btn,';
$css .= '.pwcp-calculator-container.pwcp-modern-design button.pwcp-next-btn,';
$css .= '.pwcp-calculator-container.pwcp-modern-design button[type="button"].pwcp-next-btn {';
$css .= 'background: ' . esc_attr( $next_button_color ) . ';';
$css .= 'background-color: ' . esc_attr( $next_button_color ) . ';';
$css .= 'background-image: none;';
$css .= 'color: white;';
$css .= 'border: none;';
$css .= 'border-width: 0;';
$css .= 'border-style: none;';
$css .= 'border-radius: ' . esc_attr( $border_radius ) . 'px;';
if ( $animation_effects ) {
    $css .= 'transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);';
}
$css .= '}';
		
		$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-prev-btn,';
$css .= '.pwcp-calculator-container.pwcp-modern-design button.pwcp-prev-btn,';
$css .= '.pwcp-calculator-container.pwcp-modern-design button[type="button"].pwcp-prev-btn {';
$css .= 'background: ' . esc_attr( $previous_button_color ) . ';';
$css .= 'background-color: ' . esc_attr( $previous_button_color ) . ';';
$css .= 'background-image: none;';
$css .= 'color: white;';
$css .= 'border: none;';
$css .= 'border-width: 0;';
$css .= 'border-style: none;';
$css .= 'border-radius: ' . esc_attr( $border_radius ) . 'px;';
if ( $animation_effects ) {
    $css .= 'transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);';
}
$css .= '}';
		
		$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-next-btn:hover:not(:disabled),';
$css .= '.pwcp-calculator-container.pwcp-modern-design button.pwcp-next-btn:hover:not(:disabled),';
$css .= '.pwcp-calculator-container.pwcp-modern-design button[type="button"].pwcp-next-btn:hover:not(:disabled) {';
$css .= 'background: ' . esc_attr( $this->pwcp_adjust_color_brightness( $next_button_color, -10 ) ) . ';';
$css .= 'background-color: ' . esc_attr( $this->pwcp_adjust_color_brightness( $next_button_color, -10 ) ) . ';';
$css .= 'background-image: none;';
if ( $animation_effects ) {
    $css .= 'transform: translateY(-2px);';
    $css .= 'box-shadow: 0 8px 25px rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $next_button_color ) ) . ', 0.4);';
}
$css .= '}';
		
		$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-prev-btn:hover:not(:disabled),';
$css .= '.pwcp-calculator-container.pwcp-modern-design button.pwcp-prev-btn:hover:not(:disabled),';
$css .= '.pwcp-calculator-container.pwcp-modern-design button[type="button"].pwcp-prev-btn:hover:not(:disabled) {';
$css .= 'background: ' . esc_attr( $this->pwcp_adjust_color_brightness( $previous_button_color, -10 ) ) . ';';
$css .= 'background-color: ' . esc_attr( $this->pwcp_adjust_color_brightness( $previous_button_color, -10 ) ) . ';';
$css .= 'background-image: none;';
if ( $animation_effects ) {
    $css .= 'transform: translateY(-2px);';
    $css .= 'box-shadow: 0 8px 25px rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $previous_button_color ) ) . ', 0.4);';
}
$css .= '}';
		
		$css .= '.pwcp-btn-primary {';
		$css .= 'background: ' . esc_attr( $next_button_color ) . ';';
		$css .= 'border-radius: ' . esc_attr( $border_radius ) . 'px;';
		if ( $animation_effects ) {
			$css .= 'transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);';
		}
		$css .= '}';
		
		$css .= '.pwcp-btn-primary:hover {';
		$css .= 'background: ' . esc_attr( $this->pwcp_adjust_color_brightness( $next_button_color, -10 ) ) . ';';
		if ( $animation_effects ) {
			$css .= 'transform: translateY(-2px);';
			$css .= 'box-shadow: 0 12px 20px -5px rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $next_button_color ) ) . ', 0.4);';
		}
		$css .= '}';
		
		$css .= '.pwcp-modern-slider, .pwcp-number-input, .pwcp-text-input, .pwcp-select-input {';
		$css .= 'border-radius: ' . esc_attr( $border_radius ) . 'px;';
		$css .= 'color: ' . esc_attr( $text_color ) . ';';
		$css .= '}';
		
		$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-modern-slider::-webkit-slider-thumb {';
$css .= 'background: ' . esc_attr( $header_bg_color ) . ';';
$css .= 'background-color: ' . esc_attr( $header_bg_color ) . ';';
$css .= 'border-radius: 50%;';
$css .= '}';

$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-modern-slider::-moz-range-thumb {';
$css .= 'background: ' . esc_attr( $header_bg_color ) . ';';
$css .= 'background-color: ' . esc_attr( $header_bg_color ) . ';';
$css .= 'border-radius: 50%;';
$css .= '}';

$css .= '.pwcp-step-counter {';
$css .= 'color: ' . esc_attr( $header_bg_color ) . ';';
$css .= '}';

$css .= '.pwcp-select-option.selected {';
$css .= 'background: rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $header_bg_color ) ) . ', 0.5);';
$css .= 'color: #FFFFFF;';
$css .= '}';

$css .= '.pwcp-select-option:hover {';
$css .= 'background: rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $header_bg_color ) ) . ', 0.5);';
$css .= 'color: #FFFFFF;';
$css .= '}';


$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-prev-btn:disabled,';
$css .= '.pwcp-calculator-container.pwcp-modern-design button.pwcp-prev-btn:disabled,';
$css .= '.pwcp-calculator-container.pwcp-modern-design button[type="button"].pwcp-prev-btn:disabled {';
$css .= 'background: rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $previous_button_color ) ) . ', 0.4);'; 
$css .= 'background-color: rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $previous_button_color ) ) . ', 0.4);';
$css .= 'background-image: none;';
$css .= 'border-color: rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $previous_button_color ) ) . ', 0.3);';  
$css .= '}';


$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-next-btn:disabled,';
$css .= '.pwcp-calculator-container.pwcp-modern-design button.pwcp-next-btn:disabled,';
$css .= '.pwcp-calculator-container.pwcp-modern-design button[type="button"].pwcp-next-btn:disabled {';
$css .= 'background: rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $next_button_color ) ) . ', 0.4);'; 
$css .= 'background-color: rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $next_button_color ) ) . ', 0.4);';
$css .= '}';
		
		$css .= '.pwcp-price-tag {';
		$css .= 'background: ' . esc_attr( $price_badge_bg_color ) . ';';
		$css .= 'color: ' . esc_attr( $price_badge_text_color ) . ';';
		$css .= 'border-radius: ' . esc_attr( max( 6, $border_radius - 6 ) ) . 'px;';
		$css .= '}';

        $css .= '.pwcp-select-price {';
		$css .= 'background: ' . esc_attr( $price_badge_bg_color ) . ';';
		$css .= '}';
		
		$css .= '.pwcp-radio-circle {';
		$css .= 'border: 2px solid ' . esc_attr( $selection_indicator_color ) . ';';
		$css .= 'border-radius: 50%;';
		$css .= '}';
		
		$css .= '.pwcp-checkbox-square {';
		$css .= 'border: 2px solid ' . esc_attr( $selection_indicator_color ) . ';';
		$css .= 'border-radius: ' . esc_attr( max( 4, $border_radius - 8 ) ) . 'px;';
		$css .= '}';
		
		$css .= '.pwcp-radio-option input[type="radio"]:checked + label .pwcp-radio-circle::after {';
		$css .= 'background: ' . esc_attr( $selection_indicator_color ) . ';';
		$css .= '}';

		$css .= '.pwcp-checkbox-option input[type="checkbox"]:checked + label .pwcp-checkbox-square {';
		$css .= 'background: ' . esc_attr( $selection_indicator_color ) . ';';
		$css .= '}';
		
		$css .= '.pwcp-radio-option input[type="radio"]:checked + label, .pwcp-checkbox-option input[type="checkbox"]:checked + label {';
		$css .= 'background: ' . esc_attr( $selected_option_bg_color ) . ';';
		$css .= 'color: white;';
		$css .= 'border-radius: ' . esc_attr( $border_radius ) . 'px;';
		$css .= '}';

		// A selected option's row turns the brand colour, which made the (same-colour)
		// price chip blend in and stop looking like a chip. Flip it to a light pill so it
		// still stands out. (Inline mode keeps its own light chip styling via !important.)
		$css .= '.pwcp-radio-option input[type="radio"]:checked + label .pwcp-price-tag, .pwcp-checkbox-option input[type="checkbox"]:checked + label .pwcp-price-tag {';
		$css .= 'background: rgba(255, 255, 255, 0.25);';
		$css .= 'color: #ffffff;';
		$css .= 'box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.55);';
		$css .= 'text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);';
		$css .= '}';

		$css .= '.pwcp-slider-track {';
		$css .= 'background: ' . esc_attr( $header_bg_color ) . ';';
		$css .= '}';

		$css .= '.pwcp-slider-value-container {';
		$css .= 'background: ' . esc_attr( $header_bg_color ) . ';';
		$css .= '}';
		// Show the value and its unit on one line ("5 cm"), not stacked.
		$css .= '.pwcp-slider-container .pwcp-slider-value-container{flex-direction:row;gap:4px;}';
		$css .= '.pwcp-slider-value-container .pwcp-slider-unit{margin-top:0;}';
		
		$css .= '.pwcp-price-amount, #calculatedPrice {';
		$css .= 'color: ' . esc_attr( $next_button_color ) . ';';
		$css .= 'font-weight: 700;';
		$css .= '}';
		
		$css .= '.pwcp-validation-message.show {';
		$css .= 'background: ' . esc_attr( $validation_bg_color ) . ';';
		$css .= 'background: linear-gradient(135deg, ' . esc_attr( $validation_bg_color ) . ' 0%, ' . esc_attr( $this->pwcp_adjust_color_brightness( $validation_bg_color, -20 ) ) . ' 100%);';
		$css .= 'border-radius: ' . esc_attr( $border_radius ) . 'px;';
		$css .= 'color: ' . esc_attr( $validation_text_color ) . ';';
		$css .= 'text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);';
		$css .= 'border-left: 4px solid ' . esc_attr( $this->pwcp_adjust_color_brightness( $validation_bg_color, -40 ) ) . ';';
		$css .= 'padding: 12px 16px;';
		$css .= 'margin: 16px 0;';
		if ( $box_shadow ) {
			$css .= 'box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);';
		}
		$css .= '}';
		
		$css .= '.pwcp-validation-message .pwcp-validation-text {';
		$css .= 'display: flex;';
		$css .= 'align-items: center;';
		$css .= 'gap: 8px;';
		$css .= 'font-weight: 500;';
		$css .= 'font-size: 14px;';
		$css .= 'color: ' . esc_attr( $validation_text_color ) . ';';
		$css .= '}';
		
		$css .= '.pwcp-footer-section {';
		$css .= 'background: ' . esc_attr( $footer_bg_color ) . ';';
		$css .= 'border-radius: 0 0 ' . esc_attr( $border_radius ) . 'px ' . esc_attr( $border_radius ) . 'px;';
		$css .= 'padding: 20px;';
		$css .= 'margin-top: 0;';
		if ( $box_shadow ) {
			$css .= 'box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.1), 0 1px 3px rgba(0, 0, 0, 0.05);';
		}
		$css .= '}';
		
		$css .= '.pwcp-footer-section .pwcp-price-amount, .pwcp-footer-section #calculatedPrice {';
		$css .= 'color: ' . esc_attr( $footer_price_color ) . ';';
		$css .= 'font-weight: 700;';
		$css .= '}';
		// No price yet (a required box is still empty): quieter, and words in place of a number where there is no progress line.
		$css .= '#calculatedPrice.pwcp-price-pending{opacity:.6;}';
		$css .= '#calculatedPrice.pwcp-price-pending--text,.pwcp-display-inline #calculatedPrice.pwcp-price-pending--text{font-size:15px !important;font-weight:600 !important;letter-spacing:0 !important;}';
		
		$css .= '.pwcp-price-indicator {';
		$css .= 'color: ' . esc_attr( $price_label_color ) . ';';
		$css .= '}';
		
		$css .= '.pwcp-progress-fill {';
		$css .= 'background: ' . esc_attr( $progress_bar_color ) . ';';
		$css .= '}';
		
		$css .= '.pwcp-progress-text, .pwcp-progress-subtext, .pwcp-completed-fields, .pwcp-required-fields, .pwcp-remaining-fields {';
		$css .= 'color: ' . esc_attr( $footer_text_color ) . ';';
		$css .= '}';
		
		$css .= '.pwcp-progress-text strong {';
		$css .= 'color: ' . esc_attr( $footer_text_color ) . ';';
		$css .= '}';

		// The words on the footer follow its readable colours: the price label, the cost list under
		// the total (it had fixed dark greys) and its Total row. Inline keeps its own light box.
		$css .= '.pwcp-calculator-container:not(.pwcp-display-inline) .pwcp-footer-section .pwcp-price-label{color:' . esc_attr( $price_label_color ) . ';}';
		$css .= '.pwcp-calculator-container:not(.pwcp-display-inline) .pwcp-footer-section .pwcp-breakdown-row{color:' . esc_attr( $footer_text_color ) . ';}';
		$css .= '.pwcp-calculator-container:not(.pwcp-display-inline) .pwcp-footer-section .pwcp-breakdown-total{color:' . esc_attr( $footer_price_color ) . ';}';
		$css .= '.pwcp-calculator-container .pwcp-required-indicator{color:#c62828 !important;}';
		
		if ( $animation_effects ) {
			$css .= '.pwcp-field-step {';
			$css .= 'transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);';
			$css .= '}';
			
			$css .= '.pwcp-radio-option, .pwcp-checkbox-option {';
			$css .= 'transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);';
			$css .= '}';
			
			$css .= '.pwcp-radio-option:hover, .pwcp-checkbox-option:hover {';
			$css .= 'transform: translateY(-2px);';
			$css .= '}';
			
			$css .= '.pwcp-validation-message {';
			$css .= 'transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);';
			$css .= '}';
			
			$css .= '.pwcp-footer-section {';
			$css .= 'transition: background-color 0.3s ease;';
			$css .= '}';
		}
		
		$css .= '.pwcp-calculator-container, .pwcp-field-question, .pwcp-field-description {';
		$css .= 'color: ' . esc_attr( $text_color ) . ';';
		$css .= '}';
		
		$css .= '.pwcp-field-step {';
		$css .= 'background: ' . esc_attr( $background_color ) . ';';
		$css .= '}';
		
		$css .= '@media (max-width: 768px) {';
		$css .= '.pwcp-calculator-container {';
		$css .= 'width: 100%;';
		$css .= 'margin: 0;';
		$css .= '}';
		$css .= '.pwcp-footer-section {';
		$css .= 'border-radius: ' . esc_attr( max( 4, $border_radius - 4 ) ) . 'px;';
		$css .= 'padding: 16px;';
		$css .= '}';
		$css .= '.pwcp-validation-message.show {';
		$css .= 'border-radius: ' . esc_attr( max( 4, $border_radius - 4 ) ) . 'px;';
		$css .= 'padding: 10px 12px;';
		$css .= 'margin: 12px 0;';
		$css .= '}';
		$css .= '}';
		
		$css .= '@media (prefers-color-scheme: dark) {';
		$css .= '.pwcp-calculator-container {';
		if ( '#ffffff' === $background_color ) {
			$css .= 'background-color: #1f2937;';
		}
		$css .= '}';
		$css .= '.pwcp-footer-section {';
		if ( '#f8fafc' === $footer_bg_color ) {
			$css .= 'background: #374151;';
		}
		$css .= '}';
		$css .= '.pwcp-field-step {';
		if ( '#ffffff' === $background_color ) {
$css .= 'background: #ffffff;';
		}
		$css .= '}';
		$css .= '}';
		
		// ---- Inline display style: make the fields look native to the theme ----
		$css .= '.pwcp-calculator-container.pwcp-display-inline,.pwcp-display-inline *{box-sizing:border-box !important;}';
		$css .= '.pwcp-calculator-container.pwcp-display-inline{width:100% !important;max-width:100% !important;overflow:visible !important;}';
		$css .= '.pwcp-display-inline .pwcp-form-section,.pwcp-display-inline .pwcp-calculator-fields,.pwcp-display-inline form.pwcp-calculator-form{width:100% !important;max-width:100% !important;margin:0 !important;}';
		$css .= '.pwcp-display-inline .pwcp-number-input-container,.pwcp-display-inline .pwcp-text-input-container,.pwcp-display-inline .pwcp-select-container,.pwcp-display-inline .pwcp-slider-container,.pwcp-display-inline input,.pwcp-display-inline select,.pwcp-display-inline textarea{width:100% !important;max-width:100% !important;}';
		// Vertical spacing between fields (global setting): a preset, or a custom px override.
		$pwcp_fs_preset = $this->get_setting( 'design', 'field_spacing_preset', 'comfortable' );
		$pwcp_fs_custom = absint( $this->get_setting( 'design', 'field_spacing_custom', 0 ) );
		if ( $pwcp_fs_custom > 0 ) {
			$pwcp_gap_all    = $pwcp_fs_custom;
			$pwcp_pad_inline = max( 2, (int) round( $pwcp_fs_custom / 2 ) );
		} else {
			$pwcp_gap_map    = array( 'compact' => 10, 'comfortable' => 18, 'spacious' => 28 );
			$pwcp_pad_map    = array( 'compact' => 9, 'comfortable' => 16, 'spacious' => 26 );
			$pwcp_gap_all    = isset( $pwcp_gap_map[ $pwcp_fs_preset ] ) ? $pwcp_gap_map[ $pwcp_fs_preset ] : 18;
			$pwcp_pad_inline = isset( $pwcp_pad_map[ $pwcp_fs_preset ] ) ? $pwcp_pad_map[ $pwcp_fs_preset ] : 16;
		}
		$css .= '.pwcp-display-inline .pwcp-field-step{padding:' . (int) $pwcp_pad_inline . 'px 0 !important;border-bottom:1px solid #ececec !important;}';
		$css .= '.pwcp-display-inline .pwcp-field-step:last-of-type{border-bottom:0 !important;}';
		$css .= '.pwcp-display-inline .pwcp-field-question{text-align:left !important;font-size:14px !important;font-weight:600 !important;margin-bottom:8px !important;}';
		$css .= '.pwcp-display-inline .pwcp-field-description,.pwcp-display-inline .pwcp-text-center{text-align:left !important;margin-bottom:10px !important;}';
		$css .= '.pwcp-display-inline .pwcp-number-input-container,.pwcp-display-inline .pwcp-text-input-container{border:0 !important;background:transparent !important;box-shadow:none !important;padding:0 !important;}';
		$css .= '.pwcp-display-inline .pwcp-number-input,.pwcp-display-inline .pwcp-text-input,.pwcp-display-inline input[type=number],.pwcp-display-inline input[type=text],.pwcp-display-inline textarea{border:1px solid #e6e0ee !important;border-radius:8px !important;padding:12px 14px !important;font-size:15px !important;text-align:left !important;background:#fff !important;min-height:0 !important;}';
		// Measurement field in the inline layout: keep the compact Option-D boxes (so
		// Width x Length x Height stay on one row) and left-align the group (not centred).
		$css .= '.pwcp-display-inline .pwcp-measure-inputs .pwcp-measure-input{width:76px !important;max-width:76px !important;text-align:center !important;padding:10px 6px !important;}';
		$css .= '.pwcp-display-inline .pwcp-measure-container,.pwcp-display-inline .pwcp-measure-inputs{justify-content:flex-start !important;}';
		$css .= '.pwcp-display-inline .pwcp-select-container{border:1px solid #e6e0ee !important;border-radius:8px !important;background:#fff !important;}';
		$css .= '.pwcp-display-inline .pwcp-select-container:hover,.pwcp-display-inline .pwcp-select-container.active{background:#fff !important;border-color:' . esc_attr( $header_bg_color ) . ' !important;}';
		$css .= '.pwcp-display-inline .pwcp-select-trigger{min-height:0 !important;padding:12px 38px 12px 14px !important;font-size:15px !important;color:#222 !important;}';
		$css .= '.pwcp-display-inline .pwcp-select-arrow{color:' . esc_attr( $header_bg_color ) . ' !important;}';
		$css .= '.pwcp-display-inline .pwcp-select-dropdown{border:1px solid #e6e0ee !important;border-radius:8px !important;box-shadow:0 10px 28px rgba(0,0,0,.14) !important;}';
		$css .= '.pwcp-display-inline .pwcp-select-option{padding:12px 14px !important;}';
		$css .= '.pwcp-display-inline .pwcp-select-option.selected,.pwcp-display-inline .pwcp-select-option:hover{background:rgba(' . esc_attr( $this->pwcp_hex_to_rgb( $header_bg_color ) ) . ', 0.5) !important;color:#FFFFFF !important;}';
		$css .= '.pwcp-display-inline .pwcp-price-tag,.pwcp-display-inline .pwcp-select-price{background:#f3ecfa !important;color:' . esc_attr( $header_bg_color ) . ' !important;min-width:0 !important;border-radius:6px !important;padding:3px 9px !important;}';
		$css .= '.pwcp-display-inline .pwcp-radio-group,.pwcp-display-inline .pwcp-checkbox-group{gap:10px !important;}';
		$css .= '.pwcp-display-inline .pwcp-radio-label,.pwcp-display-inline .pwcp-checkbox-label{background:#fff !important;border:1px solid #e6e0ee !important;border-radius:8px !important;font-size:14px !important;}';
		$css .= '.pwcp-display-inline .pwcp-radio-option:hover .pwcp-radio-label,.pwcp-display-inline .pwcp-checkbox-option:hover .pwcp-checkbox-label{transform:none !important;border-color:' . esc_attr( $header_bg_color ) . ' !important;}';
		$css .= '.pwcp-display-inline .pwcp-radio-option input[type=radio]:checked + .pwcp-radio-label,.pwcp-display-inline .pwcp-checkbox-option input[type=checkbox]:checked + .pwcp-checkbox-label{background:#f6eefc !important;color:' . esc_attr( $header_bg_color ) . ' !important;border-color:' . esc_attr( $header_bg_color ) . ' !important;box-shadow:inset 0 0 0 1px ' . esc_attr( $header_bg_color ) . ' !important;}';
		// Inline mode gives the selected option a light background, so the option text
		// must not keep the white colour used on the dark carded background, or it turns
		// invisible. Keep it the same dark text as the unselected options; the light
		// background and coloured border already show that it is selected.
		$css .= '.pwcp-display-inline .pwcp-radio-option input[type=radio]:checked + .pwcp-radio-label .pwcp-option-text span,.pwcp-display-inline .pwcp-checkbox-option input[type=checkbox]:checked + .pwcp-checkbox-label .pwcp-option-text span{color:#272727 !important;}';
		// Price area (Option B): soft panel, "Total price" + big amount on top, a dashed
		// divider, then the quantity + full-width Add to cart row beneath.
		$css .= '.pwcp-display-inline .pwcp-footer-section{background:#faf6fe !important;box-shadow:none !important;border:1px solid #ece1f6 !important;border-radius:14px !important;padding:18px 20px !important;margin-top:20px !important;text-align:left !important;}';
		$css .= '.pwcp-display-inline .pwcp-price-indicator{display:flex !important;justify-content:space-between !important;align-items:baseline !important;gap:12px !important;color:#7a7387 !important;font-size:14px !important;font-weight:600 !important;margin-bottom:0 !important;}';
		$css .= '.pwcp-display-inline .pwcp-price-amount,.pwcp-display-inline #calculatedPrice{color:' . esc_attr( $header_bg_color ) . ' !important;font-size:28px !important;font-weight:800 !important;letter-spacing:-.01em !important;}';
		$css .= '.pwcp-display-inline .pwcp-cart-action{border-top:1px dashed #d8c7ec !important;padding-top:16px !important;}';
		$css .= '.pwcp-display-inline .pwcp-cart-action .pwcp-qty-num{width:42px !important;min-width:42px !important;border:0 !important;border-radius:0 !important;padding:0 !important;background:#fff !important;text-align:center !important;}';
		$css .= '.pwcp-display-inline .pwcp-progress-subtext{display:none !important;}';
		// Responsive grid: fields flow into rows by their chosen width.
		$css .= '.pwcp-display-all .pwcp-calculator-fields{display:flex !important;flex-wrap:wrap !important;gap:' . (int) $pwcp_gap_all . 'px 16px !important;align-items:flex-start !important;}';
		$css .= '.pwcp-display-all .pwcp-field-step{flex:1 1 100% !important;min-width:0 !important;padding:0 !important;border-bottom:0 !important;}';
		// Let option groups (checkbox/radio) shrink inside a narrow column instead of forcing the row wider.
		$css .= '.pwcp-display-all .pwcp-field-step .pwcp-checkbox-group,.pwcp-display-all .pwcp-field-step .pwcp-radio-group,.pwcp-display-all .pwcp-field-step .pwcp-checkbox-option,.pwcp-display-all .pwcp-field-step .pwcp-radio-option,.pwcp-display-all .pwcp-field-step .pwcp-checkbox-label,.pwcp-display-all .pwcp-field-step .pwcp-radio-label{min-width:0 !important;max-width:100% !important;}';
		$css .= '.pwcp-display-all .pwcp-field-step.pwcp-w-half{flex:1 1 calc(50% - 8px) !important;}';
		$css .= '.pwcp-display-all .pwcp-field-step.pwcp-w-third{flex:1 1 calc(33.333% - 11px) !important;}';
		$css .= '@media (max-width:600px){.pwcp-display-all .pwcp-field-step{flex:1 1 100% !important;}}';

		// WooCommerce "Add to cart" button relocated into the calculator footer —
		// restyled to match the calculator (purple) instead of the theme's button.
		$css .= '.pwcp-cart-action{display:flex;align-items:stretch;gap:10px;margin-top:16px;}';
		$css .= '.pwcp-cart-action:empty{display:none;margin:0;}';
		$css .= '.pwcp-cart-action .pwcp-qty{display:inline-flex;align-items:stretch;flex:0 0 auto;border:1px solid #d9c9e8;border-radius:9px;overflow:hidden;background:#fff;}';
		$css .= '.pwcp-cart-action .pwcp-qty-btn{width:34px;border:0;background:#f3ecfa;color:#844CA9;font-size:16px;font-weight:600;line-height:1;cursor:pointer;padding:0;}';
		$css .= '.pwcp-cart-action .pwcp-qty-btn:hover{background:#e7d8f5;}';
		$css .= '.pwcp-cart-action .pwcp-qty-num{width:42px;min-width:42px;height:auto;border:0;border-left:1px solid #ece1f6;border-right:1px solid #ece1f6;border-radius:0;text-align:center;font-size:14px;font-weight:600;color:#1c1b1f;background:#fff;-moz-appearance:textfield;box-shadow:none;padding:0;margin:0;}';
		$css .= '.pwcp-cart-action .pwcp-qty-num::-webkit-outer-spin-button,.pwcp-cart-action .pwcp-qty-num::-webkit-inner-spin-button{-webkit-appearance:none;margin:0;}';
		// High specificity + min-height:0 so the theme button cannot force a tall, off-colour button.
		$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-cart-action .single_add_to_cart_button,.pwcp-calculator-container .pwcp-cart-action button.single_add_to_cart_button{flex:1 1 0 !important;width:auto !important;min-width:0 !important;min-height:0 !important;height:auto !important;display:flex !important;align-items:center !important;justify-content:center !important;float:none !important;box-sizing:border-box !important;margin:0 !important;padding:10px 18px !important;background:#844CA9 !important;background-image:none !important;background-color:#844CA9 !important;color:#fff !important;border:0 !important;border-radius:9px !important;outline:0 !important;font-size:14px !important;font-weight:600 !important;line-height:1.2 !important;text-transform:none !important;text-shadow:none !important;letter-spacing:normal !important;box-shadow:0 2px 8px rgba(132,76,169,.22) !important;cursor:pointer !important;transform:none !important;transition:background .2s ease,box-shadow .2s ease !important;}';
		$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-cart-action .single_add_to_cart_button:hover,.pwcp-calculator-container.pwcp-modern-design .pwcp-cart-action .single_add_to_cart_button:focus{background:#6f3f8f !important;background-color:#6f3f8f !important;color:#fff !important;box-shadow:0 4px 14px rgba(132,76,169,.32) !important;transform:none !important;}';
		// Admin-set Add to Cart button colour (Settings > Design) overrides the default purple above.
		// Add to Cart / Buy Now button + quantity stepper colour, from the design setting. Its
		// label is white or near-black, whichever reads better on it, and the quantity plus and
		// minus are a light tint of the same colour, so any colour a shop picks stays readable.
		$pwcp_atc       = $this->get_setting( 'design', 'add_to_cart_button_color', '#844CA9' );
		$pwcp_atc_hover = $this->pwcp_adjust_color_brightness( $pwcp_atc, -12 );
		$pwcp_atc_label = $this->pwcp_readable_text_color( $pwcp_atc );
		$pwcp_atc_rgb   = str_replace( ' ', '', $this->pwcp_hex_to_rgb( $pwcp_atc ) );
		// The plus and minus are drawn in the button colour when it reads on its own tint (3:1 for
		// controls), else in the readable dark or white: a pale button colour stays usable.
		$pwcp_qty_ink   = ( $this->pwcp_contrast_ratio( $pwcp_atc, $this->pwcp_tint( $pwcp_atc, 0.90 ) ) >= 3 ) ? $pwcp_atc : $this->pwcp_readable_text_color( $this->pwcp_tint( $pwcp_atc, 0.90 ) );
		$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-cart-action .single_add_to_cart_button,.pwcp-calculator-container .pwcp-cart-action button.single_add_to_cart_button{background:' . esc_attr( $pwcp_atc ) . ' !important;background-color:' . esc_attr( $pwcp_atc ) . ' !important;color:' . esc_attr( $pwcp_atc_label ) . ' !important;box-shadow:0 2px 8px rgba(' . $pwcp_atc_rgb . ',.25) !important;}';
		$css .= '.pwcp-calculator-container.pwcp-modern-design .pwcp-cart-action .single_add_to_cart_button:hover,.pwcp-calculator-container.pwcp-modern-design .pwcp-cart-action .single_add_to_cart_button:focus{background:' . esc_attr( $pwcp_atc_hover ) . ' !important;background-color:' . esc_attr( $pwcp_atc_hover ) . ' !important;color:' . esc_attr( $pwcp_atc_label ) . ' !important;box-shadow:0 4px 14px rgba(' . $pwcp_atc_rgb . ',.32) !important;}';
		$css .= '.pwcp-cart-action .pwcp-qty{border-color:' . esc_attr( $this->pwcp_tint( $pwcp_atc, 0.75 ) ) . ' !important;}';
		$css .= '.pwcp-cart-action .pwcp-qty-btn{background:' . esc_attr( $this->pwcp_tint( $pwcp_atc, 0.90 ) ) . ' !important;color:' . esc_attr( $pwcp_qty_ink ) . ' !important;}';
		$css .= '.pwcp-cart-action .pwcp-qty-btn:hover{background:' . esc_attr( $this->pwcp_tint( $pwcp_atc, 0.82 ) ) . ' !important;}';
		$css .= '.pwcp-cart-action .pwcp-qty-num{border-left-color:' . esc_attr( $this->pwcp_tint( $pwcp_atc, 0.85 ) ) . ' !important;border-right-color:' . esc_attr( $this->pwcp_tint( $pwcp_atc, 0.85 ) ) . ' !important;}';
		// Hide the native button + quantity from first paint (no load flash) until the JS
		// relocates them into the card. Gated on a class a script sets immediately AND on the
		// simple-product wrapper, so it never touches variable products or add-to-cart is left
		// hidden when JavaScript is off. Once moved out of form.cart, the button shows again.
		$css .= 'html.pwcp-relocate-cart .product-type-simple form.cart .single_add_to_cart_button,html.pwcp-relocate-cart .product-type-simple form.cart .quantity{display:none !important;}';
		// Reserve the button row's height in the footer from first paint so the page does not
		// jump when the JS drops the button in; the spacer is removed once the real row is added.
		$css .= 'html.pwcp-relocate-cart .product-type-simple .pwcp-footer-section::after{content:"";display:block;height:38px;margin-top:16px;}';
		$css .= '.pwcp-footer-section.pwcp-cart-filled::after{display:none !important;}';
		// Gently fade/rise the row in instead of a hard pop.
		$css .= '.pwcp-cart-action{animation:pwcpCartIn .35s ease both;}';
		$css .= '@keyframes pwcpCartIn{from{opacity:0;transform:translateY(4px);}to{opacity:1;transform:none;}}';
		// Measurement field: dimension inputs side by side with a × between, plus the live size readout.
		// Measurement field - compact inline: [box] x [box] = result pill, on one line.
		// Per-box placeholders (Width / Length) replace the stacked labels.
		$css .= '.pwcp-measure-container{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:12px;}';
		$css .= '.pwcp-measure-inputs{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:8px;}';
		$css .= '.pwcp-measure-plabel{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;}';
		$css .= '.pwcp-measure-part{display:block;flex:0 0 auto;margin:0;}';
		$css .= '.pwcp-measure-input{width:76px !important;text-align:center !important;border:1.5px solid #dcd3e6 !important;border-radius:10px !important;padding:10px 6px !important;font-size:16px !important;font-weight:600 !important;color:#1c1b1f !important;background:#fff !important;min-height:0 !important;height:auto !important;box-shadow:none !important;}';
		$css .= '.pwcp-measure-input:focus{border-color:#844CA9 !important;outline:0 !important;box-shadow:0 0 0 3px rgba(132,76,169,.15) !important;}';
		// Placeholder = the dimension name (Width/Length/Height). Smaller + lighter so the
		// longer words fit inside the box instead of getting clipped to "Lengt".
		$css .= '.pwcp-measure-input::placeholder{font-size:12px;font-weight:500;color:#9a93a6;}';
		$css .= '.pwcp-measure-input::-webkit-input-placeholder{font-size:12px;font-weight:500;color:#9a93a6;}';
		$css .= '.pwcp-measure-x{align-self:center;color:#b3a7c4;font-weight:700;font-size:17px;padding:0;line-height:1;}';
		$css .= '.pwcp-measure-readout{margin:0;background:#f3ecfa;color:#844CA9;font-weight:700;padding:7px 13px;border-radius:9px;font-size:15px;line-height:1.1;}';
		$css .= '.pwcp-measure-readout:empty{display:none;}';
		// Add-ons: a list of tickable optional extras with a price hint pill.
		$css .= '.pwcp-addons-group{display:flex;flex-direction:column;gap:10px;}';
		$css .= '.pwcp-addon-option{position:relative;}';
		$css .= '.pwcp-addon-option input.pwcp-addon-input{position:absolute;opacity:0;width:0;height:0;}';
		$css .= '.pwcp-addon-label{display:flex;align-items:center;gap:12px;padding:13px 16px;border:1.5px solid #e6e0ee;border-radius:11px;cursor:pointer;background:#fff;transition:border-color .15s,background .15s,box-shadow .15s;}';
		$css .= '.pwcp-addon-label:hover{border-color:#c9b6df;}';
		$css .= '.pwcp-addon-check{flex:0 0 20px;width:20px;height:20px;border:2px solid #c4b4d6;border-radius:6px;position:relative;transition:background .15s,border-color .15s;}';
		$css .= '.pwcp-addon-input:checked + .pwcp-addon-label{border-color:#844CA9;background:#f7f2fb;box-shadow:0 1px 0 rgba(132,76,169,.06);}';
		$css .= '.pwcp-addon-input:checked + .pwcp-addon-label .pwcp-addon-check{background:#844CA9;border-color:#844CA9;}';
		$css .= '.pwcp-addon-input:checked + .pwcp-addon-label .pwcp-addon-check::after{content:"";position:absolute;left:4.5px;top:0.25px;width:5px;height:10px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg);}';
		$css .= '.pwcp-addon-input:focus-visible + .pwcp-addon-label{outline:2px solid #844CA9;outline-offset:2px;}';
		$css .= '.pwcp-addon-text{flex:1 1 auto;font-weight:600;color:#3a3340;font-size:14px;}';
		$css .= '.pwcp-addon-hint{flex:0 0 auto;font-weight:700;color:#844CA9;font-size:13px;background:#efe6f7;padding:3px 9px;border-radius:999px;white-space:nowrap;}';
		// "Add to Quote" button (shown only when the Quotly plugin is active). Styled as a secondary action under Add to Cart.
		$css .= '.pwcp-quote-action{margin-top:10px;}';
		$css .= '.pwcp-add-to-quote{display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:12px 18px;background:#fff;color:#844CA9;border:2px solid #844CA9;border-radius:10px;font-weight:700;font-size:15px;line-height:1.2;cursor:pointer;transition:background .15s,opacity .15s;}';
		$css .= '.pwcp-add-to-quote:hover{background:#f7f2fb;}';
		$css .= '.pwcp-add-to-quote:disabled,.pwcp-add-to-quote.pwcp-quote-loading{opacity:.6;cursor:default;}';
		$css .= '.pwcp-quote-confirm{display:none;margin-top:8px;font-size:13px;font-weight:600;color:#2e7d32;}';
		$css .= '.pwcp-quote-confirm.is-visible{display:block;}';
		$css .= '.pwcp-quote-confirm.pwcp-quote-error{color:#c0392b;}';
		$css .= '.pwcp-quote-confirm .pwcp-quote-link{color:#844CA9;font-weight:700;text-decoration:underline;margin-left:4px;}';
		// Colour / image swatches for radio + checkbox choice fields.
		// Swatches (colour / image): tiles in a responsive grid, name + price below, and a
		// ring + corner tick when selected. The tile (the colour itself) is the swatch -
		// no card around it - and the selected state must NOT use the generic full-purple
		// option fill, which buried the colour.
		$tick_svg = "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23844CA9' stroke-width='3.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='20 6 9 17 4 12'/%3E%3C/svg%3E\")";
		$css .= '.pwcp-swatch-group{display:grid !important;grid-template-columns:repeat(auto-fill,minmax(84px,1fr));gap:14px;}';
		$css .= '.pwcp-swatch-option{position:relative;margin:0;}';
		$css .= '.pwcp-swatch-option input{position:absolute;opacity:0;width:0;height:0;}';
		$css .= '.pwcp-swatch-label{display:flex;flex-direction:column;align-items:stretch;gap:7px;padding:0 !important;border:0 !important;background:transparent !important;box-shadow:none !important;cursor:pointer;}';
		$css .= '.pwcp-swatch-chip{display:block;position:relative;width:100%;border-radius:12px;transition:border-color .15s,box-shadow .15s;}';
		$css .= '.pwcp-swatch-color{height:62px;border:2px solid #e6e0ee;}';
		$css .= '.pwcp-swatch-img{height:62px;background-size:cover;background-position:center;border:2px solid #e6e0ee;}';
		$css .= '.pwcp-swatch-img.pwcp-swatch-empty{background:#f1ecf7;}';
		$css .= '.pwcp-swatch-name{font-size:12px;font-weight:600;color:#3a3340;text-align:center;line-height:1.2;}';
		$css .= '.pwcp-swatch-price{font-size:11px;font-weight:700;color:#844CA9;text-align:center;}';
		$css .= '.pwcp-swatch-label:hover .pwcp-swatch-chip{border-color:#c9b6df;}';
		$css .= '.pwcp-swatch-option input:focus-visible + .pwcp-swatch-label .pwcp-swatch-chip{outline:2px solid #844CA9;outline-offset:2px;}';
		$css .= '.pwcp-swatch-option input:checked + .pwcp-swatch-label{background:transparent !important;color:inherit !important;box-shadow:none !important;}';
		$css .= '.pwcp-swatch-option input:checked + .pwcp-swatch-label .pwcp-swatch-chip{border-color:#844CA9;box-shadow:0 0 0 3px rgba(132,76,169,.20);}';
		$css .= '.pwcp-swatch-option input:checked + .pwcp-swatch-label .pwcp-swatch-name{color:#844CA9;font-weight:700;}';
		$css .= '.pwcp-swatch-option input:checked + .pwcp-swatch-label .pwcp-swatch-chip::after{content:"";position:absolute;right:6px;top:6px;width:18px;height:18px;border-radius:50%;background:#fff ' . $tick_svg . ' center/64% no-repeat;box-shadow:0 1px 4px rgba(0,0,0,.3);}';
		// Price grid (size x quantity): two dropdowns + a live price readout.
		$css .= '.pwcp-matrix-selects{display:flex;flex-wrap:wrap;gap:12px;}';
		$css .= '.pwcp-matrix-part{display:flex;flex-direction:column;gap:4px;flex:1 1 140px;min-width:120px;margin:0;}';
		$css .= '.pwcp-matrix-plabel{font-size:12px;font-weight:600;color:#777;}';
		$css .= '.pwcp-matrix-part .pwcp-select-container{width:100%;margin:0;}';
		$css .= '.pwcp-matrix-readout{margin-top:8px;font-weight:700;color:#844CA9;font-size:15px;}';
		$css .= '.pwcp-matrix-readout:empty{display:none;}';
		// Itemised price breakdown shown under the price (only when there are extras).
		// Breakdown slides + fades in (instead of a display:none->block pop, which jerked
		// the footer down). Collapsed = 0 height + transparent; .is-visible expands it.
		$css .= '.pwcp-price-breakdown{display:none;margin-top:10px;padding-top:10px;border-top:1px dashed #e0d6ee;}';
		$css .= '.pwcp-breakdown-row{display:flex;justify-content:space-between;gap:12px;font-size:13px;color:#5a5560;padding:3px 0;}';
		$css .= '.pwcp-breakdown-row .pwcp-breakdown-amt{font-weight:600;white-space:nowrap;}';
		$css .= '.pwcp-breakdown-total{margin-top:4px;padding-top:7px;border-top:1px solid #e0d6ee;font-size:14px;font-weight:700;color:#3a3340;}';
		// Date / booking field: From + To side by side with a live nights/days readout.
		$css .= '.pwcp-date-inputs{display:flex;flex-wrap:wrap;align-items:flex-end;gap:12px;}';
		$css .= '.pwcp-date-part{display:flex;flex-direction:column;gap:4px;flex:1 1 150px;min-width:130px;margin:0;}';
		$css .= '.pwcp-date-plabel{font-size:12px;font-weight:600;color:#777;}';
		$css .= '.pwcp-date-readout{margin-top:8px;font-weight:700;color:#844CA9;font-size:15px;}';
		$css .= '.pwcp-date-readout:empty{display:none;}';

		wp_register_style( 'pwcp-dynamic-inline', false );
		wp_enqueue_style( 'pwcp-dynamic-inline' );
		wp_add_inline_style( 'pwcp-dynamic-inline', $css );
	}
	
	/**
	 * White or near-black, whichever has the higher contrast on a colour, for a label that
	 * stays readable on any button colour.
	 *
	 * @param string $hex_color Background hex colour.
	 * @return string '#FFFFFF' or '#1D1D1F'.
	 */
	private function pwcp_readable_text_color( $hex_color, $also = '' ) {
		$white = $this->pwcp_contrast_ratio( $hex_color, '#FFFFFF' );
		$dark  = $this->pwcp_contrast_ratio( $hex_color, '#1D1D1F' );
		if ( '' !== $also ) {
			// A second colour the label sits on (a button's hover): the one that reads on both.
			$white = min( $white, $this->pwcp_contrast_ratio( $also, '#FFFFFF' ) );
			$dark  = min( $dark, $this->pwcp_contrast_ratio( $also, '#1D1D1F' ) );
		}
		return ( $white >= $dark ) ? '#FFFFFF' : '#1D1D1F';
	}

	/**
	 * A colour for words on one or more backgrounds: the shop's colour where it reads (contrast
	 * at least $min on every background), else a shade of it made darker (on light backgrounds)
	 * or lighter (on dark ones) a tenth at a time until it does.
	 *
	 * @param string   $hex_color   The colour the shop picked for the words.
	 * @param string[] $backgrounds Hex colours the words sit on.
	 * @param float    $min         Contrast needed: 4.5 for words, 3 for big words.
	 * @return string Hex colour.
	 */
	private function pwcp_readable_on( $hex_color, $backgrounds, $min = 4.5 ) {
		$hex = ltrim( (string) $hex_color, '#' );
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) || empty( $backgrounds ) ) {
			return $hex_color;
		}
		$worst = function ( $c ) use ( $backgrounds ) {
			$m = 21.0;
			foreach ( $backgrounds as $bg ) {
				$m = min( $m, $this->pwcp_contrast_ratio( $c, $bg ) );
			}
			return $m;
		};
		$color = '#' . strtolower( $hex );
		if ( $worst( $color ) >= $min ) {
			return $hex_color;
		}
		$rgb0 = array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
		if ( max( $rgb0 ) - min( $rgb0 ) < 24 ) {
			$plain = $this->pwcp_readable_text_color( $backgrounds[0] );
			if ( $worst( $plain ) >= $min ) {
				return $plain;
			}
		}
		// Darker on light backgrounds, lighter on dark ones (judged by the first background).
		$darken = ( '#1D1D1F' === $this->pwcp_readable_text_color( $backgrounds[0] ) );
		$rgb    = array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
		for ( $i = 0; $i < 30; $i++ ) {
			foreach ( $rgb as $k => $v ) {
				$rgb[ $k ] = $darken ? (int) floor( $v * 0.9 ) : (int) min( 255, ceil( $v + ( 255 - $v ) * 0.1 ) );
			}
			$color = sprintf( '#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2] );
			if ( $worst( $color ) >= $min ) {
				return $color;
			}
		}
		return $this->pwcp_readable_text_color( $backgrounds[0] );
	}

	/**
	 * Contrast ratio between two hex colours (WCAG 2 formula), 1 to 21.
	 *
	 * @param string $hex_a First colour.
	 * @param string $hex_b Second colour.
	 * @return float
	 */
	private function pwcp_contrast_ratio( $hex_a, $hex_b ) {
		$lum = function ( $hex_color ) {
			$h = ltrim( (string) $hex_color, '#' );
			if ( 6 !== strlen( $h ) || ! ctype_xdigit( $h ) ) {
				return 0.0;
			}
			$l = 0.0;
			foreach ( array( 0 => 0.2126, 2 => 0.7152, 4 => 0.0722 ) as $i => $w ) {
				$c  = hexdec( substr( $h, $i, 2 ) ) / 255;
				$c  = ( $c <= 0.03928 ) ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
				$l += $w * $c;
			}
			return $l;
		};
		$a = $lum( $hex_a );
		$b = $lum( $hex_b );
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}

	/**
	 * A colour mixed with white: 0 keeps it, 0.9 is a pale tint. A plus or minus drawn in the
	 * button colour itself on a 0.9 tint of it stays readable for any colour a shop picks.
	 *
	 * @param string $hex_color Hex colour.
	 * @param float  $white     Share of white, 0 to 1.
	 * @return string Hex colour.
	 */
	private function pwcp_tint( $hex_color, $white ) {
		$hex = ltrim( (string) $hex_color, '#' );
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return '#' . $hex;
		}
		$white = max( 0.0, min( 1.0, (float) $white ) );
		$out   = '#';
		foreach ( array( 0, 2, 4 ) as $i ) {
			$c    = hexdec( substr( $hex, $i, 2 ) );
			$out .= sprintf( '%02x', (int) round( $c + ( 255 - $c ) * $white ) );
		}
		return $out;
	}

	/**
	 * Adjust color brightness
	 *
	 * @param string $hex_color Hex color.
	 * @param int    $percent Percentage.
	 * @return string
	 */
	private function pwcp_adjust_color_brightness( $hex_color, $percent ) {
		$hex_color = ltrim( $hex_color, '#' );
		
		if ( 6 !== strlen( $hex_color ) ) {
			return $hex_color;
		}
		
		$r = hexdec( substr( $hex_color, 0, 2 ) );
		$g = hexdec( substr( $hex_color, 2, 2 ) );
		$b = hexdec( substr( $hex_color, 4, 2 ) );
		
		$r = max( 0, min( 255, $r + ( $r * $percent / 100 ) ) );
		$g = max( 0, min( 255, $g + ( $g * $percent / 100 ) ) );
		$b = max( 0, min( 255, $b + ( $b * $percent / 100 ) ) );
		
		return '#' . sprintf( '%02x%02x%02x', $r, $g, $b );
	}
	
	/**
	 * Convert hex to RGB values
	 *
	 * @param string $hex_color Hex color.
	 * @return string
	 */
	private function pwcp_hex_to_rgb( $hex_color ) {
		$hex_color = ltrim( $hex_color, '#' );
		
		if ( 6 !== strlen( $hex_color ) ) {
			return '0, 0, 0';
		}
		
		$r = hexdec( substr( $hex_color, 0, 2 ) );
		$g = hexdec( substr( $hex_color, 2, 2 ) );
		$b = hexdec( substr( $hex_color, 4, 2 ) );
		
		return "$r, $g, $b";
	}
	
	/**
	 * AJAX handler for instant calculation
	 * 
	 * Called by PWCP_Ajax_Handler router
	 */
	public function pwcp_ajax_calculate_instant() {
		// Verify nonce using base class helper
		$this->verify_public_ajax_security( 'pwcp_calculator_action', 'pwcp_nonce' );
		
		try {
			$this->pwcp_load_admin_settings();
			$enable_live = $this->get_setting( 'calculation', 'enable_live_calculation', true );
			
			if ( ! $enable_live && ! isset( $_POST['explicit_calculation'] ) ) {
				PWCP_Response_Factory::calculation_success(
					0,
					array(),
					0,
					array(
						'formatted_price' => $this->pwcp_format_price_with_settings( 0 ),
						'live_disabled'   => true,
						'message'         => $this->get_setting( 'general', 'loading_message', __( 'Please click calculate to see pricing', 'pricewise-calculator-pro' ) ),
					)
				);
				wp_die();
			}
			
			$calculator_id = isset( $_POST['calculator_id'] ) ? absint( $_POST['calculator_id'] ) : 0;
			$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
			$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
			$quantity = isset( $_POST['quantity'] ) ? max( 1, absint( $_POST['quantity'] ) ) : 1;
			$field_values_raw = isset( $_POST['field_values'] ) && is_array( $_POST['field_values'] ) ? wp_unslash( $_POST['field_values'] ) : array();
			
			if ( ! $calculator_id ) {
				PWCP_Response_Factory::calculation_success(
					0,
					array(),
					0,
					array(
						'formatted_price' => $this->pwcp_format_price_with_settings( 0 ),
						'is_ready_state'  => true,
						'message'         => __( 'Ready to start - select your options above', 'pricewise-calculator-pro' ),
					)
				);
				wp_die();
			}
			
			$calculator = $this->pwcp_get_calculator( $calculator_id );
			if ( ! $calculator ) {
				PWCP_Response_Factory::calculation_success(
					0,
					array(),
					$calculator_id,
					array(
						'formatted_price' => $this->pwcp_format_price_with_settings( 0 ),
						'is_ready_state'  => true,
						'message'         => __( 'Calculator configuration issue', 'pricewise-calculator-pro' ),
					)
				);
				wp_die();
			}
			
			$fields = $this->pwcp_get_calculator_fields( $calculator_id );
			if ( empty( $fields ) ) {
				PWCP_Response_Factory::calculation_success(
					0,
					array(),
					$calculator_id,
					array(
						'formatted_price' => $this->pwcp_format_price_with_settings( 0 ),
						'is_ready_state'  => true,
						'message'         => __( 'Select your options to see pricing', 'pricewise-calculator-pro' ),
					)
				);
				wp_die();
			}
			
			$sanitized_values = PWCP_Input_Sanitizer::sanitize_calculation_values(
				wp_json_encode( $field_values_raw )
			);

			// No price until every required box is filled, the same rule the page uses.
			// An empty box counted as 1 in the formula, so with only the width typed the
			// card showed a part price that jumped once the length was typed. "Always
			// Enabled" shops keep their price: their customer can buy at it straight away.
			$pwcp_missing = $this->pwcp_live_missing_required( $sanitized_values, $fields );
			$pwcp_always  = ( 'disabled' === $this->get_setting( 'general', 'add_to_cart_requirement', 'all_required' ) );
			if ( ! empty( $pwcp_missing ) && ! $pwcp_always ) {
				PWCP_Response_Factory::calculation_success(
					0,
					array(),
					$calculator_id,
					array(
						'formatted_price' => '',
						'breakdown'       => null,
						'incomplete'      => true,
						'missing_fields'  => $pwcp_missing,
						'is_ready_state'  => true,
						'message'         => $this->pwcp_text( 'live_more' ),
					)
				);
				wp_die();
			}

			// The base price is the selected variation's price (or the product's own
			// price for a simple product). How it combines with the calculator is set
			// per calculator: replace / add on top / use as base_price in the formula.
			$base_price = 0;
			$priced     = null;
			if ( function_exists( 'wc_get_product' ) ) {
				$priced_id = $variation_id ? $variation_id : $product_id;
				$priced    = $priced_id ? wc_get_product( $priced_id ) : null;
				if ( $priced && is_a( $priced, 'WC_Product' ) ) {
					$base_price = pwcp_base_price( $priced );
				}
			}

			// Full pipeline in one place so the live price matches the cart price.
			$calculation_result = class_exists( 'PWCP_Formula_Engine' )
				? PWCP_Formula_Engine::compute_total( $calculator, $sanitized_values, $fields, $base_price )
				: $this->pwcp_calculate_formula_live( $calculator->formula, $sanitized_values, $fields );

			$final_price = max( 0, $calculation_result );
			$breakdown   = class_exists( 'PWCP_Formula_Engine' ) ? PWCP_Formula_Engine::breakdown( $calculator, $sanitized_values, $fields, $base_price ) : null;

			$this->pwcp_log_calculation( $calculator_id, $product_id, $sanitized_values, $final_price, $base_price );

			// A discount plugin (DiscountWise) takes its discount off the finished price in the
			// cart. Show the same here, as its own line, for the quantity chosen.
			if ( $final_price > 0 && $priced ) {
				$discounted = max( 0, round( (float) apply_filters( 'pwcp_price_after_discounts', $final_price, $priced, $quantity ), 2 ) );
				if ( $discounted < $final_price ) {
					if ( is_array( $breakdown ) && isset( $breakdown['lines'] ) ) {
						$breakdown['lines'][] = array(
							'label'  => $this->pwcp_text( 'breakdown_discount' ),
							'amount' => round( $discounted - $final_price, 2 ),
						);
						$breakdown['total'] = $discounted;
					}
					$final_price = $discounted;
				}
			}
			$formatted_price = $this->pwcp_format_price_with_settings( $final_price );

			$selection_count = count( array_filter( $sanitized_values ) );
			$message = $this->pwcp_get_live_calculation_message( $selection_count, $final_price );

			PWCP_Response_Factory::calculation_success(
				$final_price,
				$sanitized_values,
				$calculator_id,
				array(
					'formatted_price'        => $formatted_price,
					'base_price'             => $base_price,
					'selection_count'        => $selection_count,
					'is_live_calculation'    => true,
					'calculation_breakdown'  => $this->pwcp_get_calculation_breakdown( $calculator->formula, $sanitized_values ),
					'breakdown'              => $breakdown,
					// Ask again when the quantity changes: a quantity discount may apply.
					'follow_quantity'        => has_filter( 'pwcp_price_after_discounts' ),
					'message'                => $message,
					'incomplete'             => ! empty( $pwcp_missing ),
				)
			);
			
		} catch ( Exception $e ) {
			PWCP_Response_Factory::calculation_success(
				0,
				array(),
				0,
				array(
					'formatted_price' => $this->pwcp_format_price_with_settings( 0 ),
					'is_ready_state'  => true,
					'error_handled'   => true,
					'message'         => __( 'Keep selecting options to build your quote', 'pricewise-calculator-pro' ),
				)
			);
		}
		
		wp_die();
	}
	
	/**
	 * Required boxes still empty, for the live price only. A box counts as filled when
	 * it holds a number inside the field's own min and max, read the way the box is
	 * drawn (pwcp_render_modern_number_field), so the server and the page agree.
	 * Prices are not touched.
	 *
	 * @param array $values Sanitised answers.
	 * @param array $fields Field rows.
	 * @return string[] Field keys.
	 */
	private function pwcp_live_missing_required( $values, $fields ) {
		$missing = array();
		foreach ( (array) $fields as $field ) {
			if ( empty( $field->field_required ) ) {
				continue;
			}
			$key   = sanitize_key( $field->field_key ?? '' );
			$value = isset( $values[ $key ] ) ? $values[ $key ] : null;
			if ( is_array( $value ) ) {
				$filled = '' !== trim( implode( '', array_filter( $value, 'is_scalar' ) ) );
			} else {
				$text   = is_scalar( $value ) ? trim( (string) $value ) : '';
				$rules  = json_decode( (string) ( $field->field_validation ?? '' ), true );
				$rules  = is_array( $rules ) ? $rules : array();
				$filled = is_numeric( $text )
					&& ! ( isset( $rules['min'] ) && (float) $text < floatval( $rules['min'] ) )
					&& ! ( isset( $rules['max'] ) && (float) $text > floatval( $rules['max'] ) );
			}
			if ( ! $filled ) {
				$missing[] = $key;
			}
		}
		return $missing;
	}

	/**
	 * Format price using calculation settings
	 *
	 * @param float $price Price value.
	 * @return string
	 */
	private function pwcp_format_price_with_settings( $price ) {
		$currency_position = $this->get_setting( 'calculation', 'currency_position', 'left' );
		$decimal_places = absint( $this->get_setting( 'calculation', 'decimal_places', 2 ) );
		$thousand_separator = $this->get_setting( 'calculation', 'thousand_separator', ',' );
		$decimal_separator = $this->get_setting( 'calculation', 'decimal_separator', '.' );
		
		$currency_symbol = $this->get_setting( 'calculation', 'currency_symbol', '' );
		
		if ( empty( $currency_symbol ) ) {
			if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
				$currency_symbol = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
			} else {
				$currency_symbol = '$';
			}
		}
		
		$formatted_number = number_format( $price, $decimal_places, $decimal_separator, $thousand_separator );
		
		switch ( $currency_position ) {
			case 'right':
				return $formatted_number . $currency_symbol;
			case 'left_space':
				return $currency_symbol . ' ' . $formatted_number;
			case 'right_space':
				return $formatted_number . ' ' . $currency_symbol;
			case 'left':
			default:
				return $currency_symbol . $formatted_number;
		}
	}
	
	/**
	 * Get message for live calculation
	 *
	 * @param int   $selection_count Selection count.
	 * @param float $price Price.
	 * @return string
	 */
	private function pwcp_get_live_calculation_message( $selection_count, $price ) {
		$loading_message = $this->get_setting( 'general', 'loading_message', __( 'Calculating...', 'pricewise-calculator-pro' ) );
		
		if ( 0 === $selection_count ) {
			return $this->pwcp_text( 'live_ready' );
		} elseif ( 1 === $selection_count ) {
			return $this->pwcp_text( 'live_great' );
		} elseif ( 2 === $selection_count ) {
			return $loading_message;
		} elseif ( $price > 0 ) {
			return $this->pwcp_text( 'live_updates' );
		} else {
			return $this->pwcp_text( 'live_more' );
		}
	}
	
	/**
	 * Calculate price handler (legacy method name - calls instant calculation)
	 */
	public function pwcp_ajax_calculate_price() {
		$this->pwcp_ajax_calculate_instant();
	}
	
	/**
	 * Enqueue frontend assets
	 */
public function pwcp_enqueue_frontend_assets() {
    if (!class_exists('WooCommerce')) {
        return;
    }
    
    if (is_admin()) {
        return;
    }
    
    $this->pwcp_load_admin_settings();
    
    wp_enqueue_style(
        'pwcp-modern-calculator',
        PWCP_ASSETS_URL . 'css/all-frontend-css/frontend-slider.css',
        array(),
        PWCP_PLUGIN_VERSION,
        'all'
    );
    
    
    wp_enqueue_script( 'jquery' );
    
    wp_enqueue_script(
        'pwcp-modern-calculator',
        PWCP_ASSETS_URL . 'js/all-frontend-js/frontend-slider.js',
        array( 'jquery', 'wp-i18n' ),
        PWCP_PLUGIN_VERSION,
        true
    );
		
		// Check if translation function exists
		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations(
				'pwcp-modern-calculator',
				'pricewise-calculator-pro',
				plugin_dir_path( dirname( __FILE__ ) ) . 'languages'
			);
		}
		
		$currency_symbol = '$';
		if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$currency_symbol = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
		}
		
		wp_localize_script(
			'pwcp-modern-calculator',
			'pwcpFrontend',
			array(
				'ajax_url'                => esc_url( admin_url( 'admin-ajax.php' ) ),
				'nonce'                   => wp_create_nonce( 'pwcp_calculator_action' ),
				'currency_symbol'         => esc_js( $this->get_setting( 'calculation', 'currency_symbol', '$' ) ),
				'currency_position'       => esc_js( $this->get_setting( 'calculation', 'currency_position', 'left' ) ),
				'decimal_separator'       => esc_js( $this->get_setting( 'calculation', 'decimal_separator', '.' ) ),
				'thousand_separator'      => esc_js( $this->get_setting( 'calculation', 'thousand_separator', ',' ) ),
				'decimal_places'          => absint( $this->get_setting( 'calculation', 'decimal_places', 2 ) ),
				'live_calculation'        => (bool) $this->get_setting( 'calculation', 'enable_live_calculation', true ),
				'add_to_cart_requirement' => sanitize_text_field( $this->get_setting( 'general', 'add_to_cart_requirement', 'all_required' ) ),
				'labels'                  => $this->pwcp_all_text_labels(),
				'strings'                 => array(
					'calculating'                    => esc_js( $this->get_setting( 'general', 'loading_message', __( 'Calculating...', 'pricewise-calculator-pro' ) ) ),
					'calculate'                      => esc_html__( 'Calculate', 'pricewise-calculator-pro' ),
					'error'                          => esc_js( $this->get_setting( 'general', 'error_message', __( 'Calculation error occurred', 'pricewise-calculator-pro' ) ) ),
					'required_fields'                => esc_html__( 'Please fill in all required fields', 'pricewise-calculator-pro' ),
					'add_to_cart'                    => esc_js( $this->get_setting( 'general', 'add_to_cart_text', __( 'Add to Cart', 'pricewise-calculator-pro' ) ) ),
					'reset'                          => esc_html__( 'Reset', 'pricewise-calculator-pro' ),
					'prev'                           => esc_html__( '← PREV', 'pricewise-calculator-pro' ),
					'next'                           => esc_html__( 'NEXT →', 'pricewise-calculator-pro' ),
					'complete'                       => esc_html__( 'Complete', 'pricewise-calculator-pro' ),
					'validation_message'             => esc_html__( 'We need this to calculate your price', 'pricewise-calculator-pro' ),
					'required_field_indicator'       => esc_js( $this->get_setting( 'general', 'required_field_text', '*' ) ),
					'timeout'                        => esc_html__( 'Calculation timed out. Please try again.', 'pricewise-calculator-pro' ),
					'must_complete_required'         => esc_html__( 'Please complete the required fields before adding to cart.', 'pricewise-calculator-pro' ),
					'must_complete_calculator'       => esc_html__( 'Please complete the calculator to get your price before adding to cart.', 'pricewise-calculator-pro' ),
					'field_required'                 => esc_html__( 'This field is required', 'pricewise-calculator-pro' ),
					'tooltip_always_enabled'         => esc_html__( 'Add to Cart is always enabled', 'pricewise-calculator-pro' ),
					'tooltip_all_required_done'      => esc_html__( 'All required fields complete', 'pricewise-calculator-pro' ),
					'tooltip_complete_required_x'    => esc_html__( 'Complete all %d required fields to enable this', 'pricewise-calculator-pro' ),
					'tooltip_complete_required_1'    => esc_html__( 'Complete the required field to enable this', 'pricewise-calculator-pro' ),
					'tooltip_all_fields_done'        => esc_html__( 'All fields complete', 'pricewise-calculator-pro' ),
					'tooltip_complete_fields_x'      => esc_html__( 'Complete all %d fields to enable this', 'pricewise-calculator-pro' ),
					'tooltip_complete_field_1'       => esc_html__( 'Complete the field to enable this', 'pricewise-calculator-pro' ),
					'tooltip_complete_first_1'       => esc_html__( 'Complete the first field to enable this', 'pricewise-calculator-pro' ),
					'tooltip_complete_first_x'       => esc_html__( 'Complete first %d fields to enable this', 'pricewise-calculator-pro' ),
					'tooltip_first_x_done'           => esc_html__( 'First %d field complete', 'pricewise-calculator-pro' ),
					'tooltip_first_x_plural_done'    => esc_html__( 'First %d fields complete', 'pricewise-calculator-pro' ),
					'file_too_large'         => esc_html__( 'File size exceeds maximum allowed size', 'pricewise-calculator-pro' ),
'file_type_not_allowed'  => esc_html__( 'File type is not allowed', 'pricewise-calculator-pro' ),
'file_upload_error'      => esc_html__( 'Error uploading file', 'pricewise-calculator-pro' ),
					'file_uploading'         => esc_html__( 'Uploading…', 'pricewise-calculator-pro' ),
					'file_uploaded'          => esc_html__( 'Uploaded', 'pricewise-calculator-pro' ),
				),
			)
		);
	}
	
	/**
	 * Render calculator for display
	 *
	 * @param object      $calculator Calculator object.
	 * @param object|null $product Product object.
	 */
	public function pwcp_render_calculator( $calculator, $product = null ) {
		if ( ! $calculator ) {
			return;
		}
		
		$this->pwcp_load_admin_settings();
		
		$calculator_id = absint( $calculator->id );
		$product_id = $product ? $product->get_id() : 0;
		
		if ( ! class_exists( 'PWCP_Database' ) ) {
			return;
		}
		
		$fields = PWCP_Database::pwcp_get_calculator_fields( $calculator_id );
		
		if ( empty( $fields ) ) {
			echo '<div class="pwcp-calculator-notice">' . esc_html__( 'This calculator has no fields configured yet.', 'pricewise-calculator-pro' ) . '</div>';
			return;
		}
		
		$settings = array();
		if ( ! empty( $calculator->settings ) ) {
			$decoded_settings = json_decode( $calculator->settings, true );
			if ( is_array( $decoded_settings ) ) {
				$settings = $decoded_settings;
			}
		}
		
		// Decide the layout on the server so the correct look renders immediately
		// (no flash of the step-by-step card before JS runs).
		// Free version: the step-by-step wizard is premium, so anything that isn't an
		// explicit free layout (incl. older 1.0.0 calculators with no saved layout) renders all-in-one.
		$pwcp_display_style  = ( is_array( $settings ) && ! empty( $settings['display_style'] ) && in_array( $settings['display_style'], array( 'all', 'inline' ), true ) ) ? $settings['display_style'] : 'all';
		$pwcp_is_single      = ( count( $fields ) <= 1 );
		$pwcp_is_all_at_once = ( 'all' === $pwcp_display_style || 'inline' === $pwcp_display_style || $pwcp_is_single );
		$pwcp_container_classes = 'pwcp-calculator-container pwcp-modern-design';
		if ( $pwcp_is_all_at_once ) { $pwcp_container_classes .= ' pwcp-display-all'; }
		if ( 'inline' === $pwcp_display_style ) { $pwcp_container_classes .= ' pwcp-display-inline'; }
		if ( $pwcp_is_single ) { $pwcp_container_classes .= ' pwcp-single-field'; }
		if ( ! $pwcp_is_all_at_once ) { $pwcp_container_classes .= ' pwcp-steps-initializing'; }

		$enable_live = $this->get_setting( 'calculation', 'enable_live_calculation', true );
		$current_step = 1;
		$total_steps = count( $fields );
		
		$required_fields_count = 0;
		$total_fields_count = count( $fields );
		
		foreach ( $fields as $field ) {
			if ( ! empty( $field->field_required ) ) {
				++$required_fields_count;
			}
		}
		
		$required_indicator = $this->get_setting( 'general', 'required_field_text', '*' );
		
		$currency_symbol = $this->get_setting( 'calculation', 'currency_symbol', '' );
		
		if ( empty( $currency_symbol ) ) {
			if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
				$currency_symbol = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
			} else {
				$currency_symbol = '$';
			}
		}
		
		$initial_progress_width = ( 1 / $total_steps ) * 100;
		
		?>
		<div class="<?php echo esc_attr( $pwcp_container_classes ); ?>"
			 data-calculator-id="<?php echo esc_attr( $calculator_id ); ?>"
			 data-product-id="<?php echo esc_attr( $product_id ); ?>"
			 data-multi-step="true"
			 data-display-style="<?php echo esc_attr( $pwcp_display_style ); ?>"
			 data-live-calculation="<?php echo esc_attr( $enable_live ? 'true' : 'false' ); ?>">
			
			<div class="pwcp-calculator-header">
				<div class="pwcp-calculator-title"><?php echo esc_html( $calculator->name ); ?></div>
				<?php if ( ! empty( $calculator->description ) ) : ?>
					<div class="pwcp-calculator-description"><?php echo esc_html( $calculator->description ); ?></div>
				<?php endif; ?>
			</div>
			
			<div class="pwcp-step-progress-bar">
				<div class="pwcp-step-progress-fill" data-initial-width="<?php echo esc_attr( $initial_progress_width ); ?>"></div>
			</div>
			
			<div class="pwcp-nav-header">
				<button type="button" class="pwcp-prev-btn" disabled>
					<?php echo esc_html( $this->pwcp_text( 'prev' ) ); ?>
				</button>
				<div class="pwcp-step-counter">
					<span class="pwcp-current-step">1</span> <?php echo esc_html( $this->pwcp_text( 'step_of' ) ); ?> <span class="pwcp-total-steps"><?php echo esc_html( $total_steps ); ?></span>
				</div>
				<button type="button" class="pwcp-next-btn">
					<?php echo esc_html( $this->pwcp_text( 'next' ) ); ?>
				</button>
			</div>
			
			<div class="pwcp-form-section">
				<form class="pwcp-calculator-form pwcp-modern-form" data-calculator-id="<?php echo esc_attr( $calculator_id ); ?>">
					<?php wp_nonce_field( 'pwcp_calculator_action', 'pwcp_nonce' ); ?>
					<input type="hidden" name="calculator_id" value="<?php echo esc_attr( $calculator_id ); ?>">
					<input type="hidden" name="product_id" value="<?php echo esc_attr( $product_id ); ?>">
					<input type="hidden" id="pwcp-calculated-price-field" name="calculated_price" value="0">

					<div class="pwcp-calculator-fields">
						<?php foreach ( $fields as $index => $field ) : ?>
							<div class="pwcp-field-step <?php echo ( $index > 0 && ! $pwcp_is_all_at_once ) ? 'pwcp-hidden' : ''; if ( ! empty( $field->field_validation ) ) { $pwcp_wd = json_decode( $field->field_validation, true ); if ( is_array( $pwcp_wd ) && isset( $pwcp_wd['width'] ) && in_array( $pwcp_wd['width'], array( 'half', 'third' ), true ) ) { echo ' pwcp-w-' . esc_attr( $pwcp_wd['width'] ); } } ?>" 
								 data-step="<?php echo esc_attr( $index + 1 ); ?>" 
								 data-field-key="<?php echo esc_attr( $field->field_key ?? '' ); ?>">
								<?php $this->pwcp_render_field( $field, $required_indicator ); ?>
							</div>
						<?php endforeach; ?>
					</div>
					
					<div class="pwcp-calculator-error pwcp-hidden" role="alert" aria-live="polite">
						<p class="pwcp-error-message"></p>
					</div>
				</form>
			</div>
			
			<div class="pwcp-footer-section">
				<div class="pwcp-price-indicator">
					<span class="pwcp-price-label">
						<?php echo esc_html( $this->pwcp_text( 'price_label' ) ); ?>
					</span>
					<?php $pwcp_pending_text = ( 'inline' === $pwcp_display_style || $pwcp_is_single ); ?>
					<span class="pwcp-price-amount pwcp-price-pending<?php echo $pwcp_pending_text ? ' pwcp-price-pending--text' : ''; ?>" id="calculatedPrice">
						<?php echo esc_html( $pwcp_pending_text ? $this->pwcp_text( 'live_more' ) : "\u{2013}" ); ?>
					</span>
				</div>

				<div class="pwcp-price-breakdown" aria-live="polite"></div>

				<?php if ( $required_fields_count > 0 ) : ?>
					<div class="pwcp-progress-bar">
						<div class="pwcp-progress-fill pwcp-progress-fill--zero" data-initial-width="0"></div>
					</div>
					<div class="pwcp-progress-text">
						<strong>
							<span class="pwcp-completed-required">0</span> 
							<?php
							echo esc_html( sprintf( $this->pwcp_text( 'required_progress' ), $required_fields_count ) );
							?>
						</strong>
					</div>
				<?php endif; ?>
				
				<div class="pwcp-progress-subtext">
					<span class="pwcp-optional-status">
						<?php
						$optional_count = $total_fields_count - $required_fields_count;
						if ( $optional_count > 0 ) {
							$pwcp_optional_tpl = ( 1 === $optional_count ) ? $this->pwcp_text( 'optional_remaining_one' ) : $this->pwcp_text( 'optional_remaining' ); echo esc_html( sprintf( $pwcp_optional_tpl, $optional_count ) );
						}
						?>
					</span>
					<br>
					<?php
					if ( $enable_live ) {
						echo esc_html( $this->pwcp_text( 'live_hint' ) );
					} else {
						echo esc_html( $this->pwcp_text( 'manual_hint' ) );
					}
					?>
				</div>
			</div>
			
			<script>document.documentElement.classList.add('pwcp-relocate-cart');</script>
				<script type="application/json" id="pwcp-calculator-config-<?php echo esc_attr( $calculator_id ); ?>">
			<?php
			echo wp_json_encode(
				array(
					'calculator_id'          => $calculator_id,
					'product_id'             => $product_id,
					'formula'                => $calculator->formula,
					'base_price'             => $product ? floatval( $product->get_price() ) : 0,
					'currency_symbol'        => $currency_symbol,
					'currency_position'      => $this->get_setting( 'calculation', 'currency_position', 'left' ),
					'decimal_places'         => absint( $this->get_setting( 'calculation', 'decimal_places', 2 ) ),
					'decimal_separator'      => $this->get_setting( 'calculation', 'decimal_separator', '.' ),
					'thousand_separator'     => $this->get_setting( 'calculation', 'thousand_separator', ',' ),
					'show_result_immediately' => $enable_live,
					'live_calculation'       => $enable_live,
					'multi_step'             => true,
					'total_steps'            => count( $fields ),
					'ajax_url'               => admin_url( 'admin-ajax.php' ),
					'nonce'                  => wp_create_nonce( 'pwcp_calculator_action' ),
					'total_fields'           => $total_fields_count,
					'required_fields_count'  => $required_fields_count,
					'texts'                  => array(
						'loading_message'    => $this->get_setting( 'general', 'loading_message', __( 'Calculating...', 'pricewise-calculator-pro' ) ),
						'add_to_cart_text'   => $this->get_setting( 'general', 'add_to_cart_text', __( 'Add to Cart', 'pricewise-calculator-pro' ) ),
						'error_message'      => $this->get_setting( 'general', 'error_message', __( 'Please check your inputs and try again.', 'pricewise-calculator-pro' ) ),
						'required_field_text' => $required_indicator,
					),
				)
			);
			?>
			</script>
		</div>
		<?php
	}
	
	/**
	 * Render individual field
	 *
	 * @param object $field Field object.
	 * @param string $required_indicator Required indicator.
	 */
	private function pwcp_render_field( $field, $required_indicator = '*' ) {
		$field_key = sanitize_key( $field->field_key ?? '' );
		$field_label = sanitize_text_field( $field->field_label ?? '' );
		$field_type = sanitize_text_field( $field->field_type ?? 'text' );
		$field_required = (bool) ( $field->field_required ?? false );
		$field_default = sanitize_text_field( $field->field_default ?? '' );
		$field_options = $field->field_options ?? '';
		$field_description = sanitize_text_field( $field->field_description ?? '' );
		
		if ( empty( $field_key ) ) {
			return;
		}
		
		$display_label = $field_label;
		if ( $field_required && ! empty( $required_indicator ) ) {
			$display_label .= ' <span class="pwcp-required-indicator">' . esc_html( $required_indicator ) . '</span>';
		}
		
		// The required asterisk on the label, the footer progress count and the disabled
		// button already say "this is needed", so we don't also pop a red prompt under
		// every required field on load - it read as a false error. Kept in the markup
		// (hidden) for any future opt-in use.
		$show_validation = false;

		?>
		<div class="pwcp-field-question"><?php echo wp_kses( $display_label, array( 'span' => array( 'class' => array() ) ) ); ?></div>
		
		<?php if ( ! empty( $field_description ) ) : ?>
			<div class="pwcp-field-description pwcp-text-center">
				<?php echo esc_html( $field_description ); ?>
			</div>
		<?php endif; ?>
		
		<div class="pwcp-field-container">
			<?php
			switch ( $field_type ) {
				case 'number':
					$this->pwcp_render_modern_number_field( $field_key, $field_default, $field_required, $field );
					break;
				default:
					$this->pwcp_render_modern_number_field( $field_key, $field_default, $field_required, $field );
					break;
			}
			?>
			
			<div class="pwcp-validation-message <?php echo $show_validation ? 'show' : ''; ?>" role="alert" aria-live="polite">
				<div class="pwcp-validation-text">
					<span aria-hidden="true">📝 </span>
					<span><?php esc_html_e( 'We need this to calculate your price', 'pricewise-calculator-pro' ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}
	
/**
 * Parse field options
 *
 * @param string $options Options string.
 * @return array
 */
private function parse_options( $options ) {
    $pairs = $this->pwcp_parse_user_options( $options );
    $out = array();

    foreach ( $pairs as $p ) {
        $label = $p['label'];
        $value = $p['value'];

        // Build the little badge (e.g., +$1.05)
        $price_display = '';
        if ( is_numeric( $value ) ) {
            $price_display = $this->pwcp_format_option_price( $value );
        }

        $out[] = array(
            'label'         => $label,
            'value'         => $value,
            'price_display' => $price_display,
            'swatch'        => isset( $p['swatch'] ) ? $p['swatch'] : '',
        );
    }

    return $out;
}



/**
 * Parse "Label|Value" lines into safe pairs.
 * - Label kept as plain text (escaped on output)
 * - Value coerced to float (fallback 0.0)
 *
 * @param string $raw Multiline text from the field options textarea.
 * @return array<int, array{label:string, value:float}>
 */
private function pwcp_parse_user_options( $raw ) {
    $raw = (string) $raw;
    $raw = wp_check_invalid_utf8( $raw );

    $lines = preg_split( '/\r\n|\r|\n/', $raw );
    $out = array();

    foreach ( $lines as $line ) {
        $line = trim( $line );
        if ( $line === '' ) {
            continue;
        }

        // Split into Label | Value | Swatch. Swatch is optional (a hex colour or an
        // image URL) and only used by colour/image swatch fields.
        $parts = explode( '|', $line, 3 );
        $label_raw  = isset( $parts[0] ) ? $parts[0] : '';
        $value_raw  = isset( $parts[1] ) ? $parts[1] : '';
        $swatch_raw = isset( $parts[2] ) ? trim( $parts[2] ) : '';

        // Remove any tags but keep quotes and text
        $label = trim( wp_strip_all_tags( $label_raw, true ) );

        // Normalize decimal commas and coerce to float
        $value_raw = str_replace( ',', '.', trim( $value_raw ) );
        $value = is_numeric( $value_raw ) ? (float) $value_raw : 0.0;

        $out[] = array(
            'label'  => $label, // will be esc_html()'d when printed
            'value'  => $value, // numeric only
            'swatch' => $swatch_raw, // hex colour or image URL; sanitised on output
        );
    }

    return apply_filters( 'pwcp_parse_user_options', $out, $raw );
}

	/**
	 * Number field
	 *
	 * @param string $field_key Field key.
	 * @param string $default_value Default value.
	 * @param bool   $required Required flag.
	 * @param object $field Field object.
	 */
	private function pwcp_render_modern_number_field( $field_key, $default_value, $required, $field ) {
		$validation = array();
		if ( ! empty( $field->field_validation ) ) {
			$decoded = json_decode( $field->field_validation, true );
			if ( is_array( $decoded ) ) {
				$validation = $decoded;
			}
		}
		
		$min = isset( $validation['min'] ) ? floatval( $validation['min'] ) : '';
		$max = isset( $validation['max'] ) ? floatval( $validation['max'] ) : '';
		$step = isset( $validation['step'] ) ? floatval( $validation['step'] ) : 1;
		$field_id = 'pwcp_field_' . esc_attr( $field_key );
		
		?>
		<div class="pwcp-number-input-container">
			<input type="number" 
				   id="<?php echo esc_attr( $field_id ); ?>" 
				   name="field_<?php echo esc_attr( $field_key ); ?>" 
				   data-field-key="<?php echo esc_attr( $field_key ); ?>"
				   value="<?php echo esc_attr( $default_value ); ?>" 
				   class="pwcp-number-input"
				   placeholder="<?php esc_attr_e( 'Enter a number...', 'pricewise-calculator-pro' ); ?>"
				   <?php echo '' !== $min ? 'min="' . esc_attr( $min ) . '"' : ''; ?>
				   <?php echo '' !== $max ? 'max="' . esc_attr( $max ) . '"' : ''; ?>
				   step="<?php echo esc_attr( $step ); ?>"
				   <?php echo $required ? 'required aria-required="true"' : ''; ?>>
		</div>
		<?php
	}

/**
 * Format option price display
 *
 * @param mixed $value Price value.
 * @return string
 */
private function pwcp_format_option_price( $value ) {
    if ( ! is_numeric( $value ) ) {
        return sanitize_text_field( $value );
    }
    
    $price = floatval( $value );
    
    if ( $price > 0 ) {
        return sprintf( __( '+%s', 'pricewise-calculator-pro' ), $this->pwcp_format_price_with_settings( $price ) );
    } elseif ( $price < 0 ) {
        return sprintf( __( '-%s', 'pricewise-calculator-pro' ), $this->pwcp_format_price_with_settings( abs( $price ) ) );
    } else {
        return $this->pwcp_format_price_with_settings( 0 );
    }
}
	
	/**
	 * Calculator shortcode handler
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function pwcp_calculator_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'         => 0,
				'product_id' => 0,
				'design'     => 'modern',
			),
			$atts
		);
		
		$calculator_id = absint( $atts['id'] );
		
		if ( ! $calculator_id ) {
			return '<p>' . esc_html__( 'Calculator ID is required.', 'pricewise-calculator-pro' ) . '</p>';
		}
		
		if ( ! class_exists( 'PWCP_Database' ) ) {
			return '<p>' . esc_html__( 'Calculator database not available.', 'pricewise-calculator-pro' ) . '</p>';
		}
		
		$calculator = PWCP_Database::pwcp_get_calculator( $calculator_id );
		if ( ! $calculator ) {
			return '<p>' . esc_html__( 'Calculator not found.', 'pricewise-calculator-pro' ) . '</p>';
		}
		
		$product = null;
		$product_id = absint( $atts['product_id'] );
		if ( $product_id && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $product_id );
		}
		
		ob_start();
		$this->pwcp_render_calculator( $calculator, $product );
		return ob_get_clean();
	}
	
	/**
	 * Get calculator from database
	 *
	 * @param int $calculator_id Calculator ID.
	 * @return object|null
	 */
	private function pwcp_get_calculator( $calculator_id ) {
		if ( class_exists( 'PWCP_Database' ) && method_exists( 'PWCP_Database', 'pwcp_get_calculator' ) ) {
			return PWCP_Database::pwcp_get_calculator( $calculator_id );
		}
		
		global $wpdb;
		$table_name = $wpdb->prefix . 'pwcp_calculators';
		
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );
		
		if ( $table_exists !== $table_name ) {
			return null;
		}
		
		$result = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, name, description, formula, settings, created_at, updated_at 
				 FROM {$table_name} 
				 WHERE id = %d",
				$calculator_id
			)
		);
		
		return $result;
	}
	
	/**
	 * Get calculator fields from database
	 *
	 * @param int $calculator_id Calculator ID.
	 * @return array
	 */
	private function pwcp_get_calculator_fields( $calculator_id ) {
		if ( class_exists( 'PWCP_Database' ) && method_exists( 'PWCP_Database', 'pwcp_get_calculator_fields' ) ) {
			return PWCP_Database::pwcp_get_calculator_fields( $calculator_id );
		}
		
		global $wpdb;
		$table_name = $wpdb->prefix . 'pwcp_calculator_fields';
		
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );
		
		if ( $table_exists !== $table_name ) {
			return array();
		}
		
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, calculator_id, field_key, field_label, field_type, field_required, 
						field_default, field_options, field_description, field_validation, field_order 
				 FROM {$table_name} 
				 WHERE calculator_id = %d 
				 ORDER BY field_order ASC",
				$calculator_id
			)
		);
		
		return $results ? $results : array();
	}
	
	/**
	 * Calculate formula with live updates
	 *
	 * @param string $formula Formula.
	 * @param array  $values Field values.
	 * @param array  $fields Fields array.
	 * @return float
	 */
	private function pwcp_calculate_formula_live( $formula, $values, $fields ) {
		if ( empty( $formula ) ) {
			return $this->pwcp_calculate_sum_fallback( $values, $fields );
		}
		
		try {
			$processed_formula = $formula;
			
			foreach ( $values as $key => $value ) {
				if ( is_array( $value ) ) {
					$numeric_value = 0;
					foreach ( $value as $item ) {
						$item_numeric = $this->pwcp_get_field_numeric_value( $key, $item, $fields );
						$numeric_value += $item_numeric;
					}
				} elseif ( is_numeric( $value ) ) {
					$numeric_value = floatval( $value );
				} else {
					$numeric_value = $this->pwcp_get_field_numeric_value( $key, $value, $fields );
				}
				
				$processed_formula = preg_replace(
					'/\b' . preg_quote( $key, '/' ) . '\b/',
					$numeric_value,
					$processed_formula
				);
			}
			
			preg_match_all( '/\b[a-zA-Z_][a-zA-Z0-9_]*\b/', $processed_formula, $matches );
			$remaining_vars = array_unique( $matches[0] );
			
			if ( ! empty( $remaining_vars ) ) {
				foreach ( $remaining_vars as $var ) {
					$default_value = $this->get_smart_default_value( $var, $processed_formula );
					$processed_formula = preg_replace( '/\b' . preg_quote( $var, '/' ) . '\b/', $default_value, $processed_formula );
				}
			}
			
			// Only allow basic math operators
			if ( ! preg_match( '/^[0-9+\-*\/().\s]+$/', $processed_formula ) ) {
				return $this->pwcp_calculate_sum_fallback( $values, $fields );
			}
			
			$result = $this->pwcp_safe_math_eval( $processed_formula );
			
			if ( false === $result || ! is_numeric( $result ) ) {
				return $this->pwcp_calculate_sum_fallback( $values, $fields );
			}
			
			return floatval( $result );
			
		} catch ( Exception $e ) {
			return $this->pwcp_calculate_sum_fallback( $values, $fields );
		}
	}

	/**
	 * Get smart default value for variable
	 *
	 * @param string $var Variable name.
	 * @param string $formula Formula.
	 * @return string
	 */
	private function get_smart_default_value( $var, $formula ) {
		$pattern = '/([+\-*\/])\s*' . preg_quote( $var, '/' ) . '\b/';
		
		if ( preg_match( $pattern, $formula, $matches ) ) {
			$operator_before = $matches[1];
			
			if ( '*' === $operator_before || '/' === $operator_before ) {
				return '1';
			} else {
				return '0';
			}
		} else {
			return '0';
		}
	}
	
	/**
	 * Calculate sum fallback
	 *
	 * @param array $values Field values.
	 * @param array $fields Fields array.
	 * @return float
	 */
	private function pwcp_calculate_sum_fallback( $values, $fields ) {
		$sum = 0;
		
		foreach ( $values as $key => $value ) {
			if ( is_array( $value ) ) {
				foreach ( $value as $item ) {
					$sum += $this->pwcp_get_field_numeric_value( $key, $item, $fields );
				}
			} else {
				$sum += $this->pwcp_get_field_numeric_value( $key, $value, $fields );
			}
		}
		
		return $sum;
	}
	
	/**
	 * Get field numeric value
	 *
	 * @param string $field_key Field key.
	 * @param mixed  $value Value.
	 * @param array  $fields Fields array.
	 * @return float
	 */
	private function pwcp_get_field_numeric_value( $field_key, $value, $fields ) {
    // If the posted value is already numeric (our new behavior), just use it.
    if ( is_numeric( $value ) ) {
        return (float) $value;
    }
    // Legacy mapping (label -> numeric) continues below…
    foreach ( $fields as $field ) {
        if ( sanitize_key( $field->field_key ?? '' ) === $field_key ) {
            $field_type    = sanitize_text_field( $field->field_type ?? '' );
            $field_options = $field->field_options ?? '';
            if ( in_array( $field_type, array( 'dropdown', 'radio', 'checkbox' ), true ) && ! empty( $field_options ) ) {
                $options = explode( "\n", $field_options );
                foreach ( $options as $option ) {
                    $parts = explode( '|', trim( $option ) );
                    if ( 2 === count( $parts ) && trim( $parts[0] ) === $value ) {
                        return (float) trim( $parts[1] );
                    }
                }
            }
            break;
        }
    }
    return 0.0;
}

	
	/**
	 * Safe math evaluation
	 *
	 * @param string $expression Math expression.
	 * @return float|false
	 */
	private function pwcp_safe_math_eval( $expression ) {
		$expression = preg_replace( '/\s+/', '', $expression );
		
		if ( preg_match( '/\/0(?![0-9])/', $expression ) ) {
			return false;
		}
		
		if ( ! preg_match( '/^[0-9+\-*\/().\s]+$/', $expression ) ) {
			return false;
		}
		
		if ( substr_count( $expression, '(' ) !== substr_count( $expression, ')' ) ) {
			return false;
		}
		
		try {
			$result = $this->pwcp_parse_math_expression( $expression );
			return is_numeric( $result ) ? floatval( $result ) : false;
		} catch ( Exception $e ) {
			return false;
		}
	}
	
	/**
	 * Parse math expression
	 *
	 * @param string $expression Expression.
	 * @return float|false
	 */
	private function pwcp_parse_math_expression( $expression ) {
		$expression = str_replace( ' ', '', $expression );
		
		while ( false !== strpos( $expression, '(' ) ) {
			$start = strrpos( $expression, '(' );
			$end = strpos( $expression, ')', $start );
			
			if ( false === $end ) {
				throw new Exception( 'Unmatched parentheses' );
			}
			
			$inner = substr( $expression, $start + 1, $end - $start - 1 );
			$result = $this->pwcp_calculate_simple_expression( $inner );
			
			if ( false === $result ) {
				return false;
			}
			
			$expression = substr_replace( $expression, $result, $start, $end - $start + 1 );
		}
		
		return $this->pwcp_calculate_simple_expression( $expression );
	}
	
	/**
	 * Calculate simple expression
	 *
	 * @param string $expression Expression.
	 * @return float|false
	 */
	private function pwcp_calculate_simple_expression( $expression ) {
		while ( preg_match( '/(-?\d+(?:\.\d+)?)\s*([*\/])\s*(-?\d+(?:\.\d+)?)/', $expression, $matches ) ) {
			$left = floatval( $matches[1] );
			$operator = $matches[2];
			$right = floatval( $matches[3] );
			
			if ( '*' === $operator ) {
				$result = $left * $right;
			} else {
				if ( 0 === $right ) {
					return false;
				}
				$result = $left / $right;
			}
			
			$expression = str_replace( $matches[0], $result, $expression );
		}
		
		while ( preg_match( '/(-?\d+(?:\.\d+)?)\s*([+\-])\s*(-?\d+(?:\.\d+)?)/', $expression, $matches ) ) {
			$left = floatval( $matches[1] );
			$operator = $matches[2];
			$right = floatval( $matches[3] );
			
			if ( '+' === $operator ) {
				$result = $left + $right;
			} else {
				$result = $left - $right;
			}
			
			$expression = str_replace( $matches[0], $result, $expression );
		}
		
		if ( is_numeric( $expression ) ) {
			return floatval( $expression );
		}
		
		return false;
	}
	
	/**
	 * Log calculation
	 *
	 * @param int   $calculator_id Calculator ID.
	 * @param int   $product_id Product ID.
	 * @param array $values Field values.
	 * @param float $price Price.
	 * @param float $base_price Base price.
	 */
	private function pwcp_log_calculation( $calculator_id, $product_id, $values, $price, $base_price ) {
		if ( class_exists( 'PWCP_Database' ) ) {
			$token = function_exists( 'wp_get_session_token' ) && wp_get_session_token() 
				? wp_get_session_token() 
				: wp_generate_uuid4();
			
			PWCP_Database::pwcp_save_calculation_log(
				array(
					'calculator_id'   => $calculator_id,
					'product_id'      => $product_id,
					'field_values'    => $values,
					'calculated_price' => $price,
					'base_price'      => $base_price,
					'session_id'      => $token,
				)
			);
		}
	}
	
	/**
	 * Get calculation breakdown
	 *
	 * @param string $formula Formula.
	 * @param array  $values Field values.
	 * @return array
	 */
	private function pwcp_get_calculation_breakdown( $formula, $values ) {
		$breakdown = array(
			'original_formula'     => $formula,
			'field_values'         => $values,
			'substituted_formula'  => $formula,
		);
		
		foreach ( $values as $key => $value ) {
			if ( is_array( $value ) ) {
				$value_str = '[' . implode( ', ', $value ) . ']';
			} else {
				$value_str = $value;
			}
			$breakdown['substituted_formula'] = str_replace( $key, $value_str, $breakdown['substituted_formula'] );
		}
		
		return $breakdown;
	}
}

if ( ! is_admin() ) {
	new PWCP_Frontend_Calculator();
}