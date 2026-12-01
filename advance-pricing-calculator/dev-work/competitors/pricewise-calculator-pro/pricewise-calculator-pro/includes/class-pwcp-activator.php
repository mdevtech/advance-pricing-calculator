<?php
/**
 * Plugin Activation Handler
 * 
 * Handles all activation procedures for PriceWise Calculator Pro
 * File: includes/class-pwcp-activator.php
 * 
 * @package PriceWise_Calculator_Pro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * PWCP Activator Class
 * 
 * @since 1.0.0
 */
class PWCP_Activator {
    
    /**
     * Activate the plugin
     * 
     * @since 1.0.0
     */
    public static function pwcp_activate() {
        if (!self::pwcp_check_activation_requirements()) {
            return;
        }
        
        ob_start();
        
        try {
            self::pwcp_create_tables();
            self::pwcp_set_default_options();
            self::pwcp_initialize_system_state();
            self::pwcp_create_default_calculator();
            
            update_option('pwcp_activation_time', current_time('timestamp'));
            update_option('pwcp_plugin_version', PWCP_PLUGIN_VERSION);
            
            wp_cache_flush();
            
            do_action('pwcp_activated');
            
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('PriceWise Calculator Pro activation error: ' . $e->getMessage());
            }
        }
        
        ob_end_clean();
    }
    
    /**
     * Check activation requirements
     * 
     * @return bool
     * @since 1.0.0
     */
    private static function pwcp_check_activation_requirements() {
        if (!file_exists(PWCP_INCLUDES_DIR . 'class-pwcp-database.php')) {
            return false;
        }
        
        require_once PWCP_INCLUDES_DIR . 'class-pwcp-database.php';
        
        return true;
    }
    
    /**
     * Create database tables
     * 
     * @since 1.0.0
     */
    private static function pwcp_create_tables() {
        if (class_exists('PWCP_Database')) {
            ob_start();
            PWCP_Database::pwcp_create_tables();
            ob_end_clean();
        }
    }
    
    /**
     * CRITICAL: Initialize system state on first activation
     * 
     * @since 1.0.0
     */
    private static function pwcp_initialize_system_state() {
        $existing_state = get_option('pwcp_sys_state', false);
        
        if ($existing_state === false) {
            $initial_state = array(
                's' => 'i',
                'lc' => time(),
            );
            
            add_option('pwcp_sys_state', $initial_state);
            
            if (defined('PWCP_DEBUG') && PWCP_DEBUG) {
                error_log('PWCP: Initial system state created on activation');
            }
        }
    }
    
    /**
     * Set default plugin options
     * 
     * @since 1.0.0
     */
    private static function pwcp_set_default_options() {
        $default_options = array(
            'pwcp_settings' => array(
                'enable_glassmorphism' => 'yes',
                'primary_color' => '#007cba',
                'secondary_color' => '#50c878',
                'background_opacity' => '0.1',
                'border_radius' => '12',
                'animation_speed' => '300',
                'enable_live_calculation' => 'yes',
                'enable_progress_bar' => 'yes',
                'enable_quantity_selector' => 'yes',
                'currency_position' => 'left',
                'decimal_places' => '2',
                'thousand_separator' => ',',
                'decimal_separator' => '.',
                'enable_debug_mode' => 'no',
                'cache_calculations' => 'yes',
                'ajax_timeout' => '10',
                'enable_calculator_on_shop' => 'no',
                'enable_calculator_on_archive' => 'no'
            ),
            'pwcp_texts' => array(
                'calculator_title' => esc_html__('Price Calculator', 'pricewise-calculator-pro'),
                'calculate_button_text' => esc_html__('Calculate Price', 'pricewise-calculator-pro'),
                'add_to_cart_text' => esc_html__('Add to Cart', 'pricewise-calculator-pro'),
                'total_price_label' => esc_html__('Total Price:', 'pricewise-calculator-pro'),
                'required_field_message' => esc_html__('This field is required', 'pricewise-calculator-pro'),
                'calculation_error_message' => esc_html__('Error calculating price. Please try again.', 'pricewise-calculator-pro'),
                'loading_message' => esc_html__('Calculating...', 'pricewise-calculator-pro'),
                'step_progress_text' => esc_html__('Step %current% of %total%', 'pricewise-calculator-pro')
            ),
            'pwcp_advanced' => array(
                'enable_field_optimization' => 'yes',
                'auto_fix_requirements' => 'no',
                'enable_formula_validation' => 'yes',
                'enable_calculation_breakdown' => 'yes',
                'enable_export_import' => 'yes',
                'enable_calculator_analytics' => 'no',
                'min_calculation_amount' => '0',
                'max_calculation_amount' => '999999'
            )
        );
        
        foreach ($default_options as $option_name => $option_value) {
            if (!get_option($option_name)) {
                add_option($option_name, $option_value);
            }
        }
        
        self::pwcp_set_capabilities();
    }
    
    /**
     * Set user capabilities
     * 
     * @since 1.0.0
     */
    private static function pwcp_set_capabilities() {
        $capabilities = array(
            'manage_pwcp_calculators',
            'edit_pwcp_calculators',
            'delete_pwcp_calculators',
            'view_pwcp_analytics'
        );
        
        $admin_role = get_role('administrator');
        if ($admin_role) {
            foreach ($capabilities as $capability) {
                $admin_role->add_cap($capability);
            }
        }
        
        if (class_exists('WooCommerce')) {
            $shop_manager_role = get_role('shop_manager');
            if ($shop_manager_role) {
                $shop_manager_role->add_cap('manage_pwcp_calculators');
                $shop_manager_role->add_cap('edit_pwcp_calculators');
            }
        }
    }
    
/**
 * Create a default calculator
 * 
 * @since 1.0.0
 */
private static function pwcp_create_default_calculator() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'pwcp_calculators';
    
    $existing_calculators = $wpdb->get_var("SELECT COUNT(*) FROM `{$table_name}`");
    
    if ($existing_calculators > 0) {
        return;
    }
    
    $default_calculator = array(
        'name' => esc_html__('Example: price by area', 'pricewise-calculator-pro'),
        'description' => esc_html__('A working example that charges 12 per square unit. Edit it or delete it.', 'pricewise-calculator-pro'),
        'formula' => 'length * width * 12',
        'settings' => wp_json_encode(array(
            'enable_multistep' => false,
            'show_progress' => true,
            'enable_validation' => true,
            'show_breakdown' => true
        )),
        'status' => 'active',
        'assignment_type' => 'global',
        'assignment_ids' => '',
        'priority' => 1,
        'hide_quantity_selector' => 0,
        'created_at' => current_time('mysql'),
        'updated_at' => current_time('mysql')
    );
    
    $wpdb->insert(
        $table_name,
        $default_calculator,
        array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s')
    );
    
    $calculator_id = $wpdb->insert_id;
    
    if ($calculator_id) {
        $fields_table = $wpdb->prefix . 'pwcp_calculator_fields';
        
        $default_fields = array(
            array(
                'calculator_id' => $calculator_id,
                'field_key' => 'length',
                'field_label' => esc_html__('Length', 'pricewise-calculator-pro'),
                'field_type' => 'number',
                'field_options' => '',
                'field_validation' => wp_json_encode(array(
                    'min' => 0.1,
                    'max' => 100,
                    'step' => 0.1
                )),
                'field_default' => '1',
                'field_required' => 1,
                'field_order' => 0,
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            ),
            array(
                'calculator_id' => $calculator_id,
                'field_key' => 'width',
                'field_label' => esc_html__('Width', 'pricewise-calculator-pro'),
                'field_type' => 'number',
                'field_options' => '',
                'field_validation' => wp_json_encode(array(
                    'min' => 0.1,
                    'max' => 100,
                    'step' => 0.1
                )),
                'field_default' => '1',
                'field_required' => 1,
                'field_order' => 1,
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            )
        );
        
        foreach ($default_fields as $field) {
            $wpdb->insert(
                $fields_table,
                $field,
                array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s')
            );
        }
    }
}
    
    /**
     * Schedule cron events
     * 
     * @since 1.0.0
     */
    private static function pwcp_schedule_events() {
        if (!wp_next_scheduled('pwcp_daily_cleanup')) {
            wp_schedule_event(time(), 'daily', 'pwcp_daily_cleanup');
        }
        
        if (!wp_next_scheduled('pwcp_weekly_analytics_cleanup')) {
            wp_schedule_event(time(), 'weekly', 'pwcp_weekly_analytics_cleanup');
        }
    }
    
    /**
     * Set up rewrite rules
     * 
     * @since 1.0.0
     */
    private static function pwcp_setup_rewrite_rules() {
        flush_rewrite_rules();
    }
}