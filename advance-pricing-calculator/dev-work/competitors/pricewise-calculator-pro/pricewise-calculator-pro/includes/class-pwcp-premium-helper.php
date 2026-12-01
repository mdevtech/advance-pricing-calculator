<?php
/**
 * Premium Feature Helper
 *
 * Single source of truth for what is available in the FREE version. Used both by
 * the server-side save routines (real enforcement) and by the admin UI (lock
 * badges / upgrade prompts). Mirrors the approach used in the approved 1.0.0
 * free release.
 *
 * @package PriceWise_Calculator_Pro
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class PWCP_Premium_Helper {

    const UPGRADE_URL = 'https://devtonicstudios.com/pricewise-pro/';

    /**
     * Field types available in the free version. Everything else is premium.
     *
     * @param string $field_type
     * @return bool
     */
    public static function is_field_type_available($field_type) {
        return in_array($field_type, array('number'), true);
    }

    /**
     * Premium field types — used to render locked options in the builder.
     *
     * @return array
     */
    public static function get_premium_field_types() {
        return array('text', 'dropdown', 'radio', 'checkbox', 'slider', 'file', 'measurement', 'price_table', 'price_matrix', 'date', 'addons');
    }

    /**
     * Assignment strategies available in the free version.
     *
     * @param string $assignment_type
     * @return bool
     */
    public static function is_assignment_type_available($assignment_type) {
        return in_array($assignment_type, array('global'), true);
    }

    /**
     * Frontend layouts available in the free version. The step-by-step wizard
     * ("steps") is premium.
     *
     * @param string $layout
     * @return bool
     */
    public static function is_layout_available($layout) {
        return in_array($layout, array('all', 'inline'), true);
    }

    /**
     * Generic feature availability check. Anything NOT in this list is premium.
     *
     * @param string $feature
     * @return bool
     */
    public static function is_feature_available($feature) {
        $free_features = array(
            'number_field',
            'global_assignment',
            'basic_formula',
            'formula_functions',
            'import_export',
            'layout_all',
            'layout_inline',
            'currency_format',
            'text_labels',
            'colors',
            'live_pricing',
        );
        return in_array($feature, $free_features, true);
    }

    /**
     * Get upgrade message HTML.
     *
     * @param string $feature
     * @return string
     */
    public static function get_upgrade_message($feature = '') {
        return sprintf(
            /* translators: %s: URL to the premium version page */
            __('This is a premium feature. <a href="%s" target="_blank" rel="noopener noreferrer" class="pwcp-upgrade-link">Upgrade to Premium</a> to unlock it.', 'pricewise-calculator-pro'),
            esc_url(self::UPGRADE_URL)
        );
    }

    /**
     * Get upgrade button HTML.
     *
     * @return string
     */
    public static function get_upgrade_button() {
        return sprintf(
            '<a href="%s" target="_blank" rel="noopener noreferrer" class="button button-primary pwcp-upgrade-btn">%s</a>',
            esc_url(self::UPGRADE_URL),
            esc_html__('Upgrade to Premium', 'pricewise-calculator-pro')
        );
    }

    /**
     * Render a small "Premium" badge.
     *
     * @return string
     */
    public static function render_premium_badge() {
        return sprintf(
            '<a href="%s" target="_blank" rel="noopener noreferrer" class="pwcp-premium-badge" title="%s">%s</a>',
            esc_url(self::UPGRADE_URL),
            esc_attr__('Upgrade to Premium to unlock', 'pricewise-calculator-pro'),
            esc_html__('Premium', 'pricewise-calculator-pro')
        );
    }

    /**
     * Render a locked overlay for premium features.
     *
     * @param string $feature
     * @return string
     */
    public static function render_locked_overlay($feature = '') {
        $message = self::get_upgrade_message($feature);
        $button  = self::get_upgrade_button();

        return sprintf(
            '<div class="pwcp-locked-overlay">
                <div class="pwcp-locked-content">
                    <svg class="pwcp-lock-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <h3>%s</h3>
                    <p>%s</p>
                    %s
                </div>
            </div>',
            esc_html__('Premium Feature', 'pricewise-calculator-pro'),
            wp_kses_post($message),
            $button
        );
    }
}
