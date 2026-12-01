<?php
/**
 * Admin Area Management
 *
 * Handles all admin-side functionality and integrations
 *
 * @package PriceWise_Calculator_Pro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Load dependencies
require_once plugin_dir_path(__FILE__) . '../includes/class-pwcp-base-ajax-handler.php';
require_once plugin_dir_path(__FILE__) . '../includes/traits/trait-pwcp-security-validation.php';
require_once plugin_dir_path(__FILE__) . '../includes/class-pwcp-input-sanitizer.php';
require_once plugin_dir_path(__FILE__) . '../includes/class-pwcp-response-factory.php';

/**
 * Admin Class
 *
 * @since 1.0.0
 */
class PWCP_Admin extends PWCP_Base_Ajax_Handler {

    use PWCP_Security_Validation_Trait;

    private $pwcp_loader;

    /**
     * Constructor
     */
    public function __construct($loader = null) {
        if ($loader) {
            $this->pwcp_loader = $loader;
        }
        $this->init_core_admin_hooks();
    }

    /**
     * Initialize core admin hooks
     */
    private function init_core_admin_hooks() {
        if (!is_admin()) {
            return;
        }

        add_action('admin_init', array($this, 'pwcp_admin_init'));
        add_action('admin_enqueue_scripts', array($this, 'pwcp_enqueue_admin_scripts'));
        add_action('admin_notices', array($this, 'pwcp_admin_notices'));

        $this->register_ajax_handlers();
        $this->register_woocommerce_hooks();
    }

    /**
     * Register AJAX handlers
     */
    private function register_ajax_handlers() {
        $ajax_handlers = array(
            'pwcp_save_calculator'      => 'pwcp_ajax_save_calculator',
            'pwcp_delete_calculator'    => 'pwcp_ajax_delete_calculator',
            'pwcp_duplicate_calculator' => 'pwcp_ajax_duplicate_calculator',
        );

        foreach ($ajax_handlers as $action => $method) {
            add_action('wp_ajax_' . $action, array($this, $method));
        }
    }

    /**
     * Register WooCommerce integration hooks
     */
    private function register_woocommerce_hooks() {
        add_action('save_post', array($this, 'pwcp_save_product_meta'));
    }

    /**
     * Admin initialization
     */
    public function pwcp_admin_init() {
        if (class_exists('PWCP_Database')) {
            PWCP_Database::pwcp_maybe_update_database();
        }
        $this->handle_admin_actions();
    }

    /**
     * Handle admin actions
     */
    private function handle_admin_actions() {
        if (!isset($_POST['pwcp_nonce']) || !$this->verify_calculator_nonce()) {
            return;
        }

        $action = $this->get_post_data('action', 'text');

        $action_handlers = array(
            'save_calculator'      => 'handle_save_calculator',
            'delete_calculator'    => 'handle_delete_calculator',
            'duplicate_calculator' => 'handle_duplicate_calculator',
        );

        if (isset($action_handlers[$action]) && method_exists($this, $action_handlers[$action])) {
            $this->{$action_handlers[$action]}();
        }
    }

    /**
     * Enqueue admin scripts
     */
    public function pwcp_enqueue_admin_scripts($hook) {
        if (strpos($hook, 'pwcp-') === false && $hook !== 'post.php' && $hook !== 'post-new.php') {
            return;
        }

        $this->enqueue_admin_assets();
        $this->localize_admin_scripts();
    }

    /**
     * Enqueue admin assets
     */
    private function enqueue_admin_assets() {
        // Admin CSS/JS are enqueued per-screen by their own classes (calculator
        // list, settings, form editor, dashboard, menus, category assignment).
        // The old consolidated assets/css/admin.css and assets/js/admin.js were
        // removed when assets were split into all-admin-css/ and all-admin-js/,
        // so there is nothing global to load here. Enqueuing them caused 404s.
    }

    /**
     * Localize admin scripts
     */
    private function localize_admin_scripts() {
        // The previous pwcp_admin object was attached to the removed
        // pwcp-admin-scripts handle and is not referenced by any script — each
        // screen localizes its own data (pwcpCalculatorForm, pwcpCategoryAssignment,
        // etc.). Nothing to localize globally.
    }

    /**
     * Display admin notices
     */
    public function pwcp_admin_notices() {
        if (isset($_GET['pwcp_message'])) {
            $message_type = sanitize_text_field($_GET['pwcp_message']);
            $this->display_admin_notice($message_type);
        }

        if (!class_exists('WooCommerce')) {
            $this->display_woocommerce_notice();
        }
    }

    /**
     * Display specific admin notice
     */
    private function display_admin_notice($message_type) {
        $messages = array(
            'calculator_saved'      => array('type' => 'success', 'text' => 'Calculator saved successfully!'),
            'calculator_deleted'    => array('type' => 'success', 'text' => 'Calculator deleted successfully!'),
            'calculator_duplicated' => array('type' => 'success', 'text' => 'Calculator duplicated successfully!'),
            'settings_saved'        => array('type' => 'success', 'text' => 'Settings saved successfully!'),
            'error'                 => array('type' => 'error',   'text' => 'An error occurred. Please try again.'),
            'permission_error'      => array('type' => 'error',   'text' => 'You do not have permission to perform this action.'),
        );

        if (isset($messages[$message_type])) {
            $message = $messages[$message_type];
            printf(
                '<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
                esc_attr($message['type']),
                esc_html__($message['text'], 'pricewise-calculator-pro')
            );
        }
    }

    /**
     * Display WooCommerce requirement notice
     */
    private function display_woocommerce_notice() {
        $current_screen = get_current_screen();

        if (!$current_screen || strpos($current_screen->id, 'pwcp-') === false) {
            return;
        }

        printf(
            '<div class="notice notice-warning"><p>%s</p></div>',
            wp_kses_post(
                sprintf(
                    __('PriceWise requires %s to be installed and active for full functionality.', 'pricewise-calculator-pro'),
                    '<strong>WooCommerce</strong>'
                )
            )
        );
    }

    /**
     * Get active calculators
     */
    private function get_active_calculators() {
        global $wpdb;

        $table = $wpdb->prefix . 'pwcp_calculators';
        $sql   = "SELECT id, name FROM {$table} WHERE status = %s ORDER BY name ASC";

        return $wpdb->get_results( $wpdb->prepare($sql, 'active') );
    }

    /**
     * Save product meta data
     */
    public function pwcp_save_product_meta($post_id) {
        if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
            return;
        }

        if (!$this->verify_form_security('pwcp_product_meta_nonce', 'pwcp_product_meta')) {
            return;
        }

        if (!current_user_can('edit_post', $post_id) || !current_user_can('edit_pwcp_calculators')) {
            return;
        }

        if (get_post_type($post_id) !== 'product') {
            return;
        }

        $assigned_calculators = isset($_POST['pwcp_assigned_calculators']) && is_array($_POST['pwcp_assigned_calculators'])
            ? array_map('absint', $_POST['pwcp_assigned_calculators'])
            : array();

        update_post_meta($post_id, '_pwcp_assigned_calculators', $assigned_calculators);
        $this->update_calculator_assignments($post_id, $assigned_calculators);
    }

    /**
     * Update calculator assignments in database
     */
    private function update_calculator_assignments($product_id, $calculator_ids) {
        global $wpdb;
        $assignments_table = $wpdb->prefix . 'pwcp_calculator_assignments';

        $wpdb->delete(
            $assignments_table,
            array(
                'assignment_type' => 'product',
                'assignment_id'   => $product_id,
            ),
            array('%s', '%d')
        );

        foreach ($calculator_ids as $calculator_id) {
            $wpdb->insert(
                $assignments_table,
                array(
                    'calculator_id'   => $calculator_id,
                    'assignment_type' => 'product',
                    'assignment_id'   => $product_id,
                    'priority'        => 1,
                    'created_at'      => current_time('mysql'),
                ),
                array('%d', '%s', '%d', '%d', '%s')
            );
        }
    }

    /**
     * Handle save calculator AJAX request
     */
    public function pwcp_ajax_save_calculator() {
        $this->verify_admin_ajax_security('edit_pwcp_calculators', 'pwcp_admin_nonce', 'nonce');

        $calculator_data = PWCP_Input_Sanitizer::sanitize_calculator_data($_POST['calculator'] ?? array());

        if (empty($calculator_data['name'])) {
            PWCP_Response_Factory::validation_error(__('Calculator name is required.', 'pricewise-calculator-pro'));
        }

        $allowed_status = array('active', 'inactive');
        if (!in_array($calculator_data['status'], $allowed_status, true)) {
            $calculator_data['status'] = 'active';
        }

        PWCP_Response_Factory::calculator_success('save', $calculator_data['id'], array(
            'calculator' => $calculator_data,
        ));
    }

    /**
     * Handle delete calculator AJAX request
     */
    public function pwcp_ajax_delete_calculator() {
        $this->verify_admin_ajax_security('delete_pwcp_calculators', 'pwcp_admin_nonce', 'nonce');

        $calculator_id = $this->get_calculator_id();

        PWCP_Response_Factory::calculator_success('delete', $calculator_id);
    }

    /**
     * Handle duplicate calculator AJAX request
     */
    public function pwcp_ajax_duplicate_calculator() {
        $this->verify_admin_ajax_security('edit_pwcp_calculators', 'pwcp_admin_nonce', 'nonce');

        $calculator_id = $this->get_calculator_id();

        PWCP_Response_Factory::calculator_success('duplicate', $calculator_id);
    }

    /**
     * Handle save calculator action
     */
    private function handle_save_calculator() {
        if (class_exists('PWCP_Admin_Calculator_Manager')) {
            $manager = new PWCP_Admin_Calculator_Manager();
        }
    }

    /**
     * Handle delete calculator action
     */
    private function handle_delete_calculator() {
        if (class_exists('PWCP_Admin_Calculator_Manager')) {
            $manager = new PWCP_Admin_Calculator_Manager();
        }
    }

    /**
     * Handle duplicate calculator action
     */
    private function handle_duplicate_calculator() {
        if (class_exists('PWCP_Admin_Calculator_Manager')) {
            $manager = new PWCP_Admin_Calculator_Manager();
        }
    }

    /**
     * Get admin instance
     */
    public static function pwcp_get_instance() {
        static $instance = null;

        if (null === $instance) {
            $instance = new self();
        }

        return $instance;
    }
}