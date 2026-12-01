<?php
if (!defined('ABSPATH')) {
    exit;
}

require_once PWCP_PLUGIN_DIR . 'includes/class-pwcp-base-ajax-handler.php';
require_once PWCP_PLUGIN_DIR . 'includes/traits/trait-pwcp-security-validation.php';
require_once PWCP_PLUGIN_DIR . 'includes/class-pwcp-input-sanitizer.php';

class PWCP_Admin_Calculator_Form_Editor extends PWCP_Base_Ajax_Handler {

    use PWCP_Security_Validation_Trait;

    private $manager;
    private $field_manager;
    private $templates;
    private static $hooks_registered = false;

    public function __construct() {
        if (!$this->pwcp_init_dependencies()) {
            return;
        }
        
        if (!self::$hooks_registered) {
            add_action('admin_enqueue_scripts', array($this, 'pwcp_enqueue_admin_assets'));
            self::$hooks_registered = true;
        }
    }

    private function pwcp_init_dependencies() {
        if (!class_exists('PWCP_Admin_Calculator_Manager')) {
            add_action('admin_notices', array($this, 'pwcp_show_manager_error'));
            return false;
        }
        
        $this->manager = new PWCP_Admin_Calculator_Manager();
        
        if (!class_exists('PWCP_Field_Manager')) {
            add_action('admin_notices', array($this, 'pwcp_show_field_manager_error'));
            return false;
        }
        
        $this->field_manager = new PWCP_Field_Manager();
        
        $template_file = plugin_dir_path(__FILE__) . 'class-pwcp-calculator-form-templates.php';
        if (file_exists($template_file)) {
            require_once $template_file;
            if (class_exists('PWCP_Calculator_Form_Templates')) {
                $this->templates = new PWCP_Calculator_Form_Templates();
            }
        }
    
        return true;
    }

    public function pwcp_show_manager_error() {
        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html__('Calculator Form Editor requires Calculator Manager class. Please check your plugin files.', 'pricewise-calculator-pro')
        );
    }

    public function pwcp_show_field_manager_error() {
        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html__('Calculator Form Editor requires Field Manager class. Please check your plugin files.', 'pricewise-calculator-pro')
        );
    }

    /**
     * AJAX: Save calculator
     */
    public function ajax_save_calculator() {
        ob_start();
        
        $this->verify_ajax_security('manage_options', 'pwcp_calculator_action');

        $calculator_id = $this->get_post_data('calculator_id', 'int', 0);
        $name = $this->get_post_data('calculator_name', 'text', '');
        $description = $this->get_post_data('calculator_description', 'textarea', '');
        // Read the formula raw; the manager sanitizes it with the formula-safe
        // sanitizer so operators like < are not mangled into entities.
        $formula = isset($_POST['calculator_formula']) ? (string) wp_unslash($_POST['calculator_formula']) : '';
        $status = $this->get_post_data('calculator_status', 'text', 'active');
        $assignment_type = $this->get_post_data('assignment_type', 'text', 'global');
        $priority = $this->get_post_data('calculator_priority', 'int', 1);
        $hide_quantity_selector = $this->get_post_data('hide_quantity_selector', 'int', 0);
        $display_style = $this->get_post_data('calculator_display_style', 'text', 'steps');
        $display_style = in_array($display_style, array('steps', 'all', 'inline'), true) ? $display_style : 'steps';
        $min_charge = max(0, (float) $this->get_post_data('calculator_min_charge', 'float', 0));
        $setup_fee  = max(0, (float) $this->get_post_data('calculator_setup_fee', 'float', 0));
        $variation_price_mode = $this->get_post_data('calculator_variation_price_mode', 'text', 'replace');
        $variation_price_mode = in_array($variation_price_mode, array('replace', 'add', 'formula'), true) ? $variation_price_mode : 'replace';
        $buy_button_mode = $this->get_post_data('calculator_buy_button_mode', 'text', 'add_to_cart');
        $buy_button_mode = in_array($buy_button_mode, array('add_to_cart', 'buy_now'), true) ? $buy_button_mode : 'add_to_cart';
        $shipping_weight_formula_raw = isset($_POST['calculator_shipping_weight_formula']) ? (string) wp_unslash($_POST['calculator_shipping_weight_formula']) : '';
        $shipping_weight_formula = class_exists('PWCP_Formula_Engine')
            ? PWCP_Formula_Engine::sanitize_formula($shipping_weight_formula_raw)
            : sanitize_text_field($shipping_weight_formula_raw);
        $shipping_dims_field = sanitize_key((string) $this->get_post_data('calculator_shipping_dims_field', 'text', ''));
        $is_auto_save = (bool) $this->get_post_data('auto_save', 'int', 0);

        // Free version: enforce the free feature set server-side so premium options
        // can't be set through a crafted request (UI locks are layered on top of this).
        if (class_exists('PWCP_Premium_Helper')) {
            if (!PWCP_Premium_Helper::is_assignment_type_available($assignment_type)) {
                $assignment_type = 'global';
            }
            if (!PWCP_Premium_Helper::is_layout_available($display_style)) {
                $display_style = 'all';
            }
            if (!PWCP_Premium_Helper::is_feature_available('min_charge')) {
                $min_charge = 0;
            }
            if (!PWCP_Premium_Helper::is_feature_available('setup_fee')) {
                $setup_fee = 0;
            }
            if (!PWCP_Premium_Helper::is_feature_available('shipping_calc')) {
                $shipping_weight_formula = '';
                $shipping_dims_field     = '';
            }
        }

        if ('' === trim($name)) {
            ob_end_clean();
            $this->send_error_response(__('Calculator name is required.', 'pricewise-calculator-pro'));
        }

        $calculator_data = array(
            'name' => $name,
            'description' => $description,
            'formula' => $formula,
            'status' => $status,
            'assignment_type' => $assignment_type,
            'assignment_ids' => wp_json_encode(array()),
            'priority' => $priority,
            'hide_quantity_selector' => $hide_quantity_selector,
            'settings' => wp_json_encode(array('display_style' => $display_style, 'min_charge' => $min_charge, 'setup_fee' => $setup_fee, 'variation_price_mode' => $variation_price_mode, 'buy_button_mode' => $buy_button_mode, 'shipping_weight_formula' => $shipping_weight_formula, 'shipping_dims_field' => $shipping_dims_field)),
        );

        $result = $this->manager->pwcp_save_calculator($calculator_data, $calculator_id);

        if ($calculator_id > 0) {
            if ($is_auto_save) {
                $message = esc_html__('Calculator auto-saved successfully!', 'pricewise-calculator-pro');
            } else {
                $message = esc_html__('Calculator updated successfully!', 'pricewise-calculator-pro');
            }
            $action = 'updated';
        } else {
            $calculator_id = $result;
            $message = esc_html__('Calculator created successfully!', 'pricewise-calculator-pro');
            $action = 'created';
        }
        
        if (false === $result || !$calculator_id) {
            ob_end_clean();
            $this->send_error_response(__('Database error occurred.', 'pricewise-calculator-pro'));
        }

        $field_id_mappings = array();
        if ($calculator_id && isset($_POST['fields']) && is_array($_POST['fields'])) {
            $fields_raw = (array) wp_unslash($_POST['fields']);
            
            $fields_raw = array_map(static function($f) {
                if (!is_array($f)) {
                    return array();
                }
                return array(
                    'id'       => isset($f['id']) ? (int) $f['id'] : 0,
                    'label'    => isset($f['label']) ? sanitize_text_field($f['label']) : '',
                    'key'      => isset($f['key']) ? sanitize_key($f['key']) : '',
                    'type'     => isset($f['type']) ? sanitize_text_field($f['type']) : '',
                    'required' => !empty($f['required']) ? 1 : 0,
                    // The JS payload sends the default under 'default'; the sanitizer reads
                    // 'default_value', so map it across or the value is silently dropped.
                    'default_value' => isset($f['default']) ? sanitize_text_field($f['default']) : '',
                    'order'    => isset($f['order']) ? (int) $f['order'] : 0,
                    'min'  => ( isset( $f['min'] )  && $f['min']  !== '' && is_numeric( $f['min'] )  ) ? 0 + $f['min']  : '',
                    'max'  => ( isset( $f['max'] )  && $f['max']  !== '' && is_numeric( $f['max'] )  ) ? 0 + $f['max']  : '',
                    'step' => ( isset( $f['step'] ) && $f['step'] !== '' && is_numeric( $f['step'] ) ) ? 0 + $f['step'] : '',
                    'options'  => isset($f['options']) ? sanitize_textarea_field($f['options']) : '',
                    'show_if'  => isset($f['show_if']) ? sanitize_text_field($f['show_if']) : '',
                    'width'    => isset($f['width']) ? sanitize_text_field($f['width']) : 'full',
                    // File-field settings — carried through so a main Save does not wipe them.
                    'allowed_types' => isset($f['allowed_types']) ? sanitize_text_field($f['allowed_types']) : '',
                    'max_size'      => isset($f['max_size']) ? sanitize_text_field($f['max_size']) : '',
                    // Measurement-field settings.
                    'measure_mode'  => isset($f['measure_mode']) ? sanitize_text_field($f['measure_mode']) : '',
                    'unit_label'    => isset($f['unit_label']) ? sanitize_text_field($f['unit_label']) : '',
                    'measure_waste' => isset($f['measure_waste']) ? sanitize_text_field($f['measure_waste']) : '',
                    'measure_round' => isset($f['measure_round']) ? sanitize_text_field($f['measure_round']) : '',
                    // Price-table mode (band / quantity).
                    'table_mode'    => isset($f['table_mode']) ? sanitize_text_field($f['table_mode']) : '',
                    // Choice-field swatch style (text / color / image).
                    'swatch_mode'   => isset($f['swatch_mode']) ? sanitize_text_field($f['swatch_mode']) : '',
                    // Price-grid dropdown labels.
                    'matrix_row_label' => isset($f['matrix_row_label']) ? sanitize_text_field($f['matrix_row_label']) : '',
                    'matrix_col_label' => isset($f['matrix_col_label']) ? sanitize_text_field($f['matrix_col_label']) : '',
                    // No-formula "price per unit" rate.
                    'price_per_unit'   => isset($f['price_per_unit']) ? sanitize_text_field($f['price_per_unit']) : '',
                    // Date / booking field settings.
                    'date_mode'        => isset($f['date_mode']) ? sanitize_text_field($f['date_mode']) : '',
                    'date_unit'        => isset($f['date_unit']) ? sanitize_text_field($f['date_unit']) : '',
                );
            }, $fields_raw);

            if (!empty($fields_raw)) {
                $field_id_mappings = $this->field_manager->bulk_save_fields($calculator_id, $fields_raw);
            }
        }

        ob_end_clean();

        $edit_url = admin_url('admin.php?page=pwcp-add-calculator&action=edit&calculator_id=' . $calculator_id);

        if ($is_auto_save) {
            $this->send_success_response(
                esc_html__('Auto-saved', 'pricewise-calculator-pro'),
                array(
                    'calculator_id' => $calculator_id,
                    'action' => $action,
                    'field_id_mappings' => $field_id_mappings,
                    'is_auto_save' => true
                )
            );
        }

        $this->send_success_response(
            $message,
            array(
                'calculator_id' => $calculator_id,
                'action' => $action,
                'field_id_mappings' => $field_id_mappings,
                'edit_url' => $edit_url,
                'is_new' => ($action === 'created'),
                'stay_on_page' => true,
            )
        );
    }

    /**
     * AJAX: Validate formula
     */
    public function ajax_validate_formula() {
        $this->verify_ajax_security('manage_options', 'pwcp_calculator_action');

        $formula = $this->get_post_data('formula', 'textarea', '');

        if (empty($formula)) {
            $this->send_success_response(
                __('Formula is empty (optional)', 'pricewise-calculator-pro'),
                array('valid' => true)
            );
        }

        if (class_exists('PWCP_Formula_Engine')) {
            $result = PWCP_Formula_Engine::validate($formula);

            if (empty($result['valid'])) {
                $this->send_error_response(
                    isset($result['error']) ? esc_html($result['error']) : esc_html__('Formula has errors', 'pricewise-calculator-pro'),
                    array('valid' => false)
                );
            }

            $this->send_success_response(
                __('Formula is valid', 'pricewise-calculator-pro'),
                array(
                    'valid' => true,
                    'variables' => array_values($result['variables']),
                )
            );
        }

        // Fallback when the engine is unavailable: only check parentheses.
        $errors = array();
        if (substr_count($formula, '(') !== substr_count($formula, ')')) {
            $errors[] = esc_html__('Unbalanced parentheses', 'pricewise-calculator-pro');
        }

        if (!empty($errors)) {
            $this->send_error_response(
                implode(', ', $errors),
                array('valid' => false, 'errors' => $errors)
            );
        }

        $this->send_success_response(
            __('Formula is valid', 'pricewise-calculator-pro'),
            array('valid' => true)
        );
    }

    /**
     * AJAX: Auto-save calculator
     */
    public function ajax_auto_save_calculator() {
        $this->verify_ajax_security('manage_options', 'pwcp_calculator_action');

        $calculator_id = $this->get_post_data('calculator_id', 'int', 0);
        
        if (!$calculator_id) {
            $this->send_error_response(__('Calculator ID is required for auto-save.', 'pricewise-calculator-pro'));
        }

        $data = isset($_POST['data']) ? (array) wp_unslash($_POST['data']) : array();

        $auto_save_data = array();
        if (isset($data['name'])) {
            $auto_save_data['name'] = sanitize_text_field($data['name']);
        }
        if (isset($data['description'])) {
            $auto_save_data['description'] = sanitize_textarea_field($data['description']);
        }
        if (isset($data['formula'])) {
            // Keep raw; the manager sanitizes the formula (preserves < operator).
            $auto_save_data['formula'] = (string) $data['formula'];
        }

        if (empty($auto_save_data)) {
            $this->send_error_response(__('No data to save.', 'pricewise-calculator-pro'));
        }

        $result = $this->manager->pwcp_save_calculator($auto_save_data, $calculator_id);

        if (false === $result) {
            $this->send_error_response(__('Auto-save failed.', 'pricewise-calculator-pro'));
        }

        $this->send_success_response(
            __('Auto-saved successfully.', 'pricewise-calculator-pro'),
            array(
                'timestamp' => current_time('timestamp'),
                'calculator_id' => $calculator_id
            )
        );
    }

    /**
     * Enqueue admin assets
     */
    public function pwcp_enqueue_admin_assets($hook) {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen) {
            return;
        }

        $allowed_screens = array(
            'pwcp-add-calculator',
            'pwcp-edit-calculator',
        );

        if (!in_array(pwcp_current_admin_page(), $allowed_screens, true)) {
            return;
        }

        wp_enqueue_style(
            'pwcp-modern-calculator-form',
            PWCP_ASSETS_URL . 'css/all-admin-css/admin-calculator-form.css',
            array(),
            PWCP_PLUGIN_VERSION
        );

        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-sortable');

        // WordPress media library, for the image-swatch "Choose images" picker.
        wp_enqueue_media();

        wp_enqueue_script(
            'pwcp-calculator-form-core',
            PWCP_ASSETS_URL . 'js/all-admin-js/admin-calculator-form-core.js',
            array('jquery', 'wp-i18n'),
            PWCP_PLUGIN_VERSION,
            true
        );

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations(
                'pwcp-calculator-form-core',
                'pricewise-calculator-pro',
                plugin_dir_path(dirname(__FILE__)) . 'languages'
            );
        }

        wp_enqueue_script(
            'pwcp-calculator-field-formula',
            PWCP_ASSETS_URL . 'js/all-admin-js/admin-calculator-field-formula.js',
            array('jquery', 'jquery-ui-sortable', 'pwcp-calculator-form-core', 'wp-i18n'), 
            PWCP_PLUGIN_VERSION,
            true
        );

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations(
                'pwcp-calculator-field-formula',
                'pricewise-calculator-pro',
                plugin_dir_path(dirname(__FILE__)) . 'languages'
            );
        }

        $calculator_id = 0;
        if (isset($_GET['calculator_id'])) {
            $calculator_id = absint($_GET['calculator_id']);
        } elseif (isset($_POST['calculator_id'])) {
            $calculator_id = absint($_POST['calculator_id']);
        }

        wp_localize_script(
            'pwcp-calculator-field-formula',
            'pwcpCalculatorForm',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('pwcp_calculator_action'),
                'calculator_id' => $calculator_id,
                'is_edit_mode' => $calculator_id > 0,
                'strings'  => array(
                    'confirm_delete'    => esc_html__('Are you sure you want to delete this field?', 'pricewise-calculator-pro'),
                    'saving'            => esc_html__('Saving...', 'pricewise-calculator-pro'),
                    'saved'             => esc_html__('Saved!', 'pricewise-calculator-pro'),
                    'auto_saved'        => esc_html__('Auto-saved', 'pricewise-calculator-pro'),
                    'error'             => esc_html__('Error occurred', 'pricewise-calculator-pro'),
                    'formula_required'  => esc_html__('Formula is required', 'pricewise-calculator-pro'),
                    'name_required'     => esc_html__('Calculator name is required', 'pricewise-calculator-pro'),
                    'save_first'        => esc_html__('Please save the calculator first', 'pricewise-calculator-pro'),
                    'network_error'     => esc_html__('Network error. Please check your connection.', 'pricewise-calculator-pro'),
                    'timeout_error'     => esc_html__('Request timed out. Please try again.', 'pricewise-calculator-pro'),
                    'success'           => esc_html__('Operation completed successfully', 'pricewise-calculator-pro'),
                    'field_generated'   => esc_html__('Field generated automatically', 'pricewise-calculator-pro'),
                    'formula_valid'     => esc_html__('Formula is valid', 'pricewise-calculator-pro'),
                    'formula_invalid'   => esc_html__('Formula has errors', 'pricewise-calculator-pro'),
                ),
            )
        );
    }

    public function pwcp_render_add_page() {
        if ($this->templates && method_exists($this->templates, 'pwcp_render_calculator_form')) {
            $this->templates->pwcp_render_calculator_form();
        }
    }

    public function pwcp_render_edit_page($calculator_id) {
        $calculator = $this->manager->pwcp_get_calculator($calculator_id);
        
        if (!$calculator) {
            wp_die(esc_html__('Calculator not found.', 'pricewise-calculator-pro'));
        }
        
        if ($this->templates && method_exists($this->templates, 'pwcp_render_calculator_form')) {
            $this->templates->pwcp_render_calculator_form($calculator);
        }
    }
}

if (is_admin() && class_exists('PWCP_Admin_Calculator_Form_Editor')) {
    global $pwcp_calculator_form_editor;
    if (!isset($pwcp_calculator_form_editor)) {
        $pwcp_calculator_form_editor = new PWCP_Admin_Calculator_Form_Editor();
    }
}