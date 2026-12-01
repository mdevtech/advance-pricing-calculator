<?php
/**
 * Plugin Name: PriceWise - Measurement Price Calculator & Price by Formula for WooCommerce
 * Plugin URI: https://devtonicstudios.com
 * Description: WooCommerce price calculator. Customers type a size or quantity and your formula sets the price live, re-checked on the server, into the cart. Premium adds measurement, more field types, and PDF quotes.
 * Version: 2.0.7
 * Author: Devtonic Studios
 * Author URI: https://devtonicstudios.com
 * Text Domain: pricewise-calculator-pro
 * Domain Path: /languages
 * Requires at least: 5.8
 * Tested up to: 7.1
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 11.2
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Network: false
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PWCP_PLUGIN_FILE', __FILE__);
define('PWCP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('PWCP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('PWCP_PLUGIN_VERSION', '2.0.7');
define('PWCP_TEXT_DOMAIN', 'pricewise-calculator-pro');
define('PWCP_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * The plugin admin page being viewed, or '' when this is not one of ours.
 *
 * Keyed on the page slug, not on the screen id. The screen id is built from the
 * top level menu title, so it changes whenever that title is renamed or
 * translated, which silently stops the admin stylesheets loading.
 *
 * @since 2.0.2
 * @return string
 */
function pwcp_current_admin_page() {
    if (!is_admin()) {
        return '';
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only, decides which stylesheet to load.
    $pwcp_page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

    return (strpos($pwcp_page, 'pwcp-') === 0) ? $pwcp_page : '';
}
define('PWCP_ASSETS_URL', PWCP_PLUGIN_URL . 'assets/');
define('PWCP_INCLUDES_DIR', PWCP_PLUGIN_DIR . 'includes/');
define('PWCP_ADMIN_DIR', PWCP_PLUGIN_DIR . 'admin/');
define('PWCP_PUBLIC_DIR', PWCP_PLUGIN_DIR . 'public/');
define('PWCP_TEMPLATES_DIR', PWCP_PLUGIN_DIR . 'templates/');

/**
 * Customer-facing text labels a shop owner can set in their own language
 * from Settings -> Text & Labels. This is the single source of truth used by
 * the admin settings screen, the save/sanitise routine, and the frontend
 * (both the PHP render and the strings handed to JavaScript).
 *
 * Each entry: key => array( 'default', 'label', 'group' ). Defaults stay
 * wrapped in __() so an empty box still falls back to the normal WordPress
 * translation files (or clean English).
 *
 * @return array
 */
function pwcp_customer_text_labels() {
    return array(
        // Button.
        'calculate' => array( 'default' => __( 'Calculate', 'pricewise-calculator-pro' ), 'label' => __( 'Calculate button', 'pricewise-calculator-pro' ),    'group' => 'nav' ),

        // Price area.
        'price_label'     => array( 'default' => __( 'Total price', 'pricewise-calculator-pro' ), 'label' => __( 'Price label', 'pricewise-calculator-pro' ),    'group' => 'price' ),
        'breakdown_total' => array( 'default' => __( 'Total', 'pricewise-calculator-pro' ),       'label' => __( 'Breakdown total label', 'pricewise-calculator-pro' ), 'group' => 'price' ),
        'breakdown_discount' => array( 'default' => __( 'Discount', 'pricewise-calculator-pro' ), 'label' => __( 'Breakdown discount line (a discount plugin such as DiscountWise)', 'pricewise-calculator-pro' ), 'group' => 'price' ),

        // Progress & status.
        'required_progress'      => array( 'default' => __( 'of %d required fields complete', 'pricewise-calculator-pro' ), 'label' => __( 'Required progress (keep %d for the number)', 'pricewise-calculator-pro' ), 'group' => 'status' ),
        'optional_remaining'     => array( 'default' => __( '%d optional fields remaining', 'pricewise-calculator-pro' ),   'label' => __( 'Optional remaining, many (keep %d)', 'pricewise-calculator-pro' ), 'group' => 'status' ),
        'optional_remaining_one' => array( 'default' => __( '1 optional field remaining', 'pricewise-calculator-pro' ),     'label' => __( 'Optional remaining, one', 'pricewise-calculator-pro' ), 'group' => 'status' ),
        'optional_all_filled'    => array( 'default' => __( 'All optional fields filled', 'pricewise-calculator-pro' ),     'label' => __( 'All optional fields filled', 'pricewise-calculator-pro' ), 'group' => 'status' ),
        'live_hint'              => array( 'default' => __( 'Updates as you select', 'pricewise-calculator-pro' ),          'label' => __( 'Hint when live pricing is on', 'pricewise-calculator-pro' ), 'group' => 'status' ),
        'manual_hint'            => array( 'default' => __( 'Click calculate when ready', 'pricewise-calculator-pro' ),     'label' => __( 'Hint when live pricing is off', 'pricewise-calculator-pro' ), 'group' => 'status' ),

        // Validation messages.
        'field_required'           => array( 'default' => __( 'This field is required', 'pricewise-calculator-pro' ),                                                  'label' => __( 'Field is required', 'pricewise-calculator-pro' ),    'group' => 'validation' ),
        'must_complete_required'   => array( 'default' => __( 'Please complete the required fields before adding to cart.', 'pricewise-calculator-pro' ),              'label' => __( 'Must complete required (before cart)', 'pricewise-calculator-pro' ), 'group' => 'validation' ),
        'must_complete_calculator' => array( 'default' => __( 'Please complete the calculator to get your price before adding to cart.', 'pricewise-calculator-pro' ), 'label' => __( 'Must complete calculator (before cart)', 'pricewise-calculator-pro' ), 'group' => 'validation' ),
        'timeout'                  => array( 'default' => __( 'Calculation timed out. Please try again.', 'pricewise-calculator-pro' ),                                'label' => __( 'Calculation timed out', 'pricewise-calculator-pro' ), 'group' => 'validation' ),

        // Live price messages.
        'live_ready'   => array( 'default' => __( 'Ready to start - select your options above', 'pricewise-calculator-pro' ), 'label' => __( 'Live: ready to start', 'pricewise-calculator-pro' ), 'group' => 'live' ),
        'live_great'   => array( 'default' => __( 'Great start! Keep adding options', 'pricewise-calculator-pro' ),           'label' => __( 'Live: great start', 'pricewise-calculator-pro' ),    'group' => 'live' ),
        'live_updates' => array( 'default' => __( 'Live price updates as you select', 'pricewise-calculator-pro' ),           'label' => __( 'Live: updating', 'pricewise-calculator-pro' ),    'group' => 'live' ),
        'live_more'    => array( 'default' => __( 'Add more options to see pricing', 'pricewise-calculator-pro' ),            'label' => __( 'Live: add more', 'pricewise-calculator-pro' ),    'group' => 'live' ),
    );
}

/**
 * Group display names for the Text & Labels settings screen.
 *
 * @return array
 */
function pwcp_customer_text_label_groups() {
    return array(
        'nav'        => __( 'Button', 'pricewise-calculator-pro' ),
        'price'      => __( 'Price area', 'pricewise-calculator-pro' ),
        'status'     => __( 'Progress & status', 'pricewise-calculator-pro' ),
        'validation' => __( 'Validation messages', 'pricewise-calculator-pro' ),
        'live'       => __( 'Live price messages', 'pricewise-calculator-pro' ),
    );
}

/**
 * The product price a calculator starts from (its base_price).
 *
 * A discount plugin that takes its discount off the finished calculated price instead
 * (DiscountWise does) hands back its undiscounted price here, so no discount counts twice.
 *
 * @param WC_Product $product Product or variation.
 * @return float
 */
function pwcp_base_price( $product ) {
    return (float) apply_filters( 'pwcp_base_price', (float) $product->get_price(), $product );
}

/**
 * Main plugin class
 */
final class PriceWise_Calculator_Pro {

    private static $instance = null;
    public $loader;
    public $admin;
    public $frontend_calculator;
    public $woocommerce_integration;
    private $woocommerce_loaded = false;

    public static function pwcp_get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->pwcp_define_constants();
        $this->pwcp_load_validators();
        $this->pwcp_includes();
        $this->pwcp_init_hooks();
    }

    private function pwcp_load_validators() {
        $vf = PWCP_INCLUDES_DIR . 'class-pwcp-field-validator.php';

        if (file_exists($vf)) {
            require_once $vf;
            $v = new PWCP_Field_Validator();
            if ($v->status()) {
                // Activate
            }
        }
    }

    private function pwcp_define_constants() {
        if (!defined('PWCP_MIN_PHP_VERSION')) {
            define('PWCP_MIN_PHP_VERSION', '7.4');
        }
        if (!defined('PWCP_MIN_WP_VERSION')) {
            define('PWCP_MIN_WP_VERSION', '5.8');
        }
        if (!defined('PWCP_MIN_WC_VERSION')) {
            define('PWCP_MIN_WC_VERSION', '5.0');
        }
        if (!defined('PWCP_DEBUG')) {
            define('PWCP_DEBUG', false);
        }
    }

    private function pwcp_includes() {
        if (!is_dir(PWCP_INCLUDES_DIR)) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error"><p>' .
                     esc_html__('PriceWise: Includes directory not found. Please reinstall the plugin.', 'pricewise-calculator-pro') .
                     '</p></div>';
            });
            return;
        }

        // Load uninstall prompt in admin
        if (is_admin()) {
            $uninstall_prompt_file = PWCP_ADMIN_DIR . 'class-pwcp-uninstall-prompt.php';
            if (file_exists($uninstall_prompt_file)) {
                require_once $uninstall_prompt_file;
            }
        }

        // Load core files
        $core_files = array(
            'class-pwcp-system-checker.php',
            'class-pwcp-loader.php',
            'class-pwcp-activator.php',
            'class-pwcp-deactivator.php',
            'class-pwcp-database.php'
        );

        foreach ($core_files as $file) {
            $file_path = PWCP_INCLUDES_DIR . $file;
            if (file_exists($file_path)) {
                require_once $file_path;
            } else {
                $this->pwcp_handle_missing_file($file);
                return;
            }
        }

        if (class_exists('PWCP_System_Checker') && !PWCP_System_Checker::pwcp_check_requirements()) {
            return;
        }

        // Shared server-side formula engine (used by live calc and cart recompute)
        $formula_engine_file = PWCP_INCLUDES_DIR . 'class-pwcp-formula-engine.php';
        if (file_exists($formula_engine_file)) {
            require_once $formula_engine_file;
        }

        // Free version: premium feature gate (single source of truth for what's free).
        $premium_helper_file = PWCP_INCLUDES_DIR . 'class-pwcp-premium-helper.php';
        if (file_exists($premium_helper_file)) {
            require_once $premium_helper_file;
        }

        $this->pwcp_load_frontend_files();
        $this->pwcp_load_woocommerce_files();

        // Load admin classes only in admin area
        if (is_admin() && is_dir(PWCP_ADMIN_DIR)) {
            $this->pwcp_load_admin_classes();
        }
    }

    /**
     * Hide all admin notices on plugin pages
     */
    public function pwcp_block_notices_on_our_pages() {
        if (!is_admin()) {
            return;
        }

        $pwcp_pages = array(
            'pwcp-dashboard',
            'pwcp-calculators',
            'pwcp-add-calculator',
            'pwcp-edit-calculator',
            'pwcp-settings',
            'pwcp-import-export',
            'pwcp-uninstall-settings',
        );

        $current_page = isset($_GET['page']) ? sanitize_key($_GET['page']) : '';
        if (!$current_page || !in_array($current_page, $pwcp_pages, true)) {
            return;
        }

        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');
        remove_all_actions('user_admin_notices');
        remove_all_actions('network_admin_notices');
        remove_all_actions('update_nag');
    }

    /**
     * Load frontend files
     */
    private function pwcp_load_frontend_files() {
        $frontend_file = PWCP_PUBLIC_DIR . 'class-pwcp-frontend-calculator.php';
        if (file_exists($frontend_file)) {
            if (!class_exists('PWCP_Frontend_Calculator')) {
                require_once $frontend_file;

                if (defined('PWCP_DEBUG') && PWCP_DEBUG) {
                    error_log('PWCP: Frontend calculator loaded from main plugin');
                }
            }
        } else {
            if (defined('PWCP_DEBUG') && PWCP_DEBUG) {
                error_log('PWCP Warning: Frontend calculator file missing');
            }

            add_action('admin_notices', function() {
                echo '<div class="notice notice-warning"><p>' .
                     esc_html__('PriceWise: Frontend calculator file is missing.', 'pricewise-calculator-pro') .
                     '</p></div>';
            });
        }

        $additional_files = array(
            'class-pwcp-shortcodes.php',
            'class-pwcp-frontend-assets.php'
        );

        foreach ($additional_files as $file) {
            $file_path = PWCP_PUBLIC_DIR . $file;
            if (file_exists($file_path)) {
                require_once $file_path;
            }
        }
    }

    /**
     * Load WooCommerce integration files
     */
    private function pwcp_load_woocommerce_files() {
        // Load field manager for admin and AJAX
        if (is_admin() || wp_doing_ajax()) {
            $field_manager_file = PWCP_ADMIN_DIR . 'class-pwcp-field-manager.php';
            if (file_exists($field_manager_file)) {
                require_once $field_manager_file;
            }
        }

        $woocommerce_files = array(
            'class-pwcp-ajax-handler.php',
            'class-pwcp-woocommerce-integration.php'
        );

        foreach ($woocommerce_files as $file) {
            $file_path = PWCP_INCLUDES_DIR . $file;
            if (file_exists($file_path)) {
                require_once $file_path;
            }
        }
    }

    /**
     * Load admin classes
     */
    private function pwcp_load_admin_classes() {
        $admin_files = array(
            'class-pwcp-admin.php',
            'class-pwcp-admin-menus.php',
            'class-pwcp-admin-dashboard.php',
            'class-pwcp-admin-calculator-manager.php',
            'class-pwcp-admin-calculator-form-editor.php',
            'class-pwcp-admin-calculator-list.php',
            'class-pwcp-admin-settings.php',
            'class-pwcp-admin-import-export.php',
            'class-pwcp-enhanced-color-picker.php',
            'class-pwcp-uninstall-notices.php',
        );

        foreach ($admin_files as $file) {
            $file_path = PWCP_ADMIN_DIR . $file;
            if (file_exists($file_path)) {
                require_once $file_path;
            }
        }
    }

    /**
     * Initialize plugin hooks
     */
    private function pwcp_init_hooks() {
        // Activation and deactivation hooks
        register_activation_hook(PWCP_PLUGIN_FILE, array('PWCP_Activator', 'pwcp_activate'));
        register_deactivation_hook(PWCP_PLUGIN_FILE, array('PWCP_Deactivator', 'pwcp_deactivate'));

        add_action('init', array($this, 'pwcp_init'));
        add_action('plugins_loaded', array($this, 'pwcp_load_textdomain'));
        add_action('plugins_loaded', array($this, 'pwcp_init_components'), 11);
        add_action('wp_loaded', array($this, 'pwcp_init_woocommerce'), 20);
        add_action('before_woocommerce_init', array($this, 'pwcp_declare_woocommerce_compatibility'));
        add_action('admin_notices', array($this, 'pwcp_check_woocommerce'));
        add_action('init', array($this, 'pwcp_init_admin_capabilities'));
        add_action('admin_init', array($this, 'pwcp_check_database_migration'));
        add_action('admin_enqueue_scripts', array($this, 'pwcp_enqueue_admin_styles'));
        add_action('admin_head', array($this, 'pwcp_block_notices_on_our_pages'), 0);
    }

    /**
     * Free version: the plugin is always active (no licensing).
     * Kept as a method so existing callers keep working.
     */
    public function pwcp_is_licensed() {
        return true;
    }

    /**
     * Enqueue admin styles
     */
    public function pwcp_enqueue_admin_styles($hook) {
        $screen = get_current_screen();

        if (!$screen) {
            return;
        }

        $is_calculator_page = (
            strpos($screen->id, 'pwcp-add-calculator') !== false ||
            strpos($screen->id, 'pwcp-edit-calculator') !== false ||
            strpos($screen->id, 'pwcp-calculators') !== false
        );

        if ($is_calculator_page) {
            $css_file = PWCP_ASSETS_URL . 'css/all-admin-css/admin-notices.css';

            if (file_exists(PWCP_PLUGIN_DIR . 'assets/css/all-admin-css/admin-notices.css')) {
                wp_enqueue_style(
                    'pwcp-admin-notices',
                    $css_file,
                    array(),
                    PWCP_PLUGIN_VERSION,
                    'all'
                );
            }
        }
    }

    /**
     * Initialize components
     */
    public function pwcp_init_components() {
        if (class_exists('PWCP_Loader')) {
            $this->loader = new PWCP_Loader();
        }

        if (is_admin()) {
            $this->pwcp_init_admin_classes();
        }

        if (!is_admin() || wp_doing_ajax()) {
            $this->frontend_calculator = $this->pwcp_get_frontend_calculator();
        }
    }

    /**
     * Initialize WooCommerce integration
     */
    public function pwcp_init_woocommerce() {
        if (class_exists('WooCommerce') && class_exists('PWCP_WooCommerce_Integration') && !$this->woocommerce_loaded) {
            $this->woocommerce_integration = new PWCP_WooCommerce_Integration();
            $this->woocommerce_loaded = true;

            if (defined('PWCP_DEBUG') && PWCP_DEBUG) {
                error_log('PWCP: WooCommerce integration initialized');
            }
        }
    }

    /**
     * Initialize plugin
     */
    public function pwcp_init() {
        if ($this->loader) {
            $this->loader->pwcp_run();
        }

        do_action('pwcp_init');
    }

    private function pwcp_init_admin_classes() {
        if (class_exists('PWCP_Admin')) {
            $this->admin = new PWCP_Admin($this->loader ?? null);
        }

        $admin_classes = array(
            'PWCP_Admin_Menus',
            'PWCP_Admin_Dashboard',
            'PWCP_Admin_Calculator_Manager',
            'PWCP_Admin_Calculator_List',
            'PWCP_Admin_Calculator_Form_Editor',
            'PWCP_Admin_Settings',
            'PWCP_Admin_Import_Export',
            'PWCP_Enhanced_Color_Picker',
        );

        foreach ($admin_classes as $class) {
            if (class_exists($class)) {
                new $class();
            }
        }
    }

    /**
     * Handle missing file error
     */
    private function pwcp_handle_missing_file($filename) {
        add_action('admin_notices', function() use ($filename) {
            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                sprintf(
                    esc_html__('PriceWise: Required file %s is missing. Please reinstall the plugin.', 'pricewise-calculator-pro'),
                    '<code>' . esc_html($filename) . '</code>'
                )
            );
        });
    }

    /**
     * Check and run database migration
     */
    public function pwcp_check_database_migration() {
        if (!is_admin()) {
            return;
        }

        if (!class_exists('PWCP_Database')) {
            return;
        }

        if (PWCP_Database::pwcp_needs_database_update()) {
            PWCP_Database::pwcp_maybe_update_database();
            $this->pwcp_run_column_migration();
        }
    }

    /**
     * Run column migration for database updates
     */
    private function pwcp_run_column_migration() {
        global $wpdb;

        $fields_table = $wpdb->prefix . 'pwcp_calculator_fields';
        $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $fields_table));

        if (!$table_exists) {
            return;
        }

        $migration_completed = get_option('pwcp_column_migration_completed');
        if ($migration_completed) {
            return;
        }

        $columns = $wpdb->get_results("SHOW COLUMNS FROM `{$fields_table}`");
        $column_names = wp_list_pluck($columns, 'Field');

        $migration_queries = array();

        if (in_array('is_required', $column_names, true) && !in_array('field_required', $column_names, true)) {
            $migration_queries[] = "ALTER TABLE `{$fields_table}` CHANGE `is_required` `field_required` tinyint(1) DEFAULT 0";
        }

        if (in_array('default_value', $column_names, true) && !in_array('field_default', $column_names, true)) {
            $migration_queries[] = "ALTER TABLE `{$fields_table}` CHANGE `default_value` `field_default` varchar(255)";
        }

        if (in_array('field_id', $column_names, true) && !in_array('field_key', $column_names, true)) {
            $migration_queries[] = "ALTER TABLE `{$fields_table}` CHANGE `field_id` `field_key` varchar(100) NOT NULL";
        }

        if (!empty($migration_queries)) {
            foreach ($migration_queries as $query) {
                $result = $wpdb->query($query);

                if ($result === false && defined('PWCP_DEBUG') && PWCP_DEBUG) {
                    error_log('PWCP Column Migration Error: ' . $wpdb->last_error . ' - Query: ' . $query);
                }
            }
            update_option('pwcp_column_migration_completed', current_time('mysql'));
        }
    }

    /**
     * Initialize admin capabilities
     */
    public function pwcp_init_admin_capabilities() {
        $capabilities = array(
            'manage_pwcp_calculators',
            'edit_pwcp_calculators',
            'delete_pwcp_calculators',
            'view_pwcp_analytics'
        );

        $admin_role = get_role('administrator');
        if ($admin_role) {
            foreach ($capabilities as $cap) {
                $admin_role->add_cap($cap);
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
     * Load plugin textdomain for translations
     */
    public function pwcp_load_textdomain() {
        load_plugin_textdomain(
            'pricewise-calculator-pro',
            false,
            dirname(PWCP_PLUGIN_BASENAME) . '/languages/'
        );
    }

    /**
     * Declare WooCommerce HPOS compatibility
     */
    public function pwcp_declare_woocommerce_compatibility() {
        if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'custom_order_tables',
                PWCP_PLUGIN_FILE,
                true
            );

            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'cart_checkout_blocks',
                PWCP_PLUGIN_FILE,
                true
            );
        }
    }

    /**
     * Check if WooCommerce is active and show notice if not
     */
    public function pwcp_check_woocommerce() {
        if (!class_exists('WooCommerce')) {
            $class = 'notice notice-warning';
            $message = sprintf(
                esc_html__('PriceWise requires %s to be installed and active for full functionality.', 'pricewise-calculator-pro'),
                '<strong>WooCommerce</strong>'
            );

            printf('<div class="%1$s"><p>%2$s</p></div>', esc_attr($class), wp_kses_post($message));
        }
    }

    /**
     * Get plugin version
     */
    public function pwcp_get_version() {
        return PWCP_PLUGIN_VERSION;
    }

    /**
     * Get admin instance
     */
    public function pwcp_get_admin() {
        return $this->admin;
    }

    /**
     * Get frontend calculator instance
     */
    public function pwcp_get_frontend_calculator() {
        if (!$this->frontend_calculator && class_exists('PWCP_Frontend_Calculator')) {
            static $frontend_instance = null;
            if ($frontend_instance === null) {
                $frontend_instance = new PWCP_Frontend_Calculator();
            }
            $this->frontend_calculator = $frontend_instance;
        }
        return $this->frontend_calculator;
    }

    /**
     * Get WooCommerce integration instance
     */
    public function pwcp_get_woocommerce_integration() {
        return $this->woocommerce_integration;
    }

    /**
     * Check if frontend is initialized
     */
    public function pwcp_is_frontend_initialized() {
        return class_exists('PWCP_Frontend_Calculator') && $this->pwcp_is_licensed();
    }

    /**
     * Get calculators assigned to a product
     */
    public function pwcp_get_product_calculators($product_id) {
        if (!class_exists('PWCP_Database')) {
            return array();
        }

        return PWCP_Database::pwcp_get_product_calculators($product_id);
    }

    /**
     * Prevent cloning
     */
    public function __clone() {
        _doing_it_wrong(__FUNCTION__, esc_html__('Cloning is forbidden.', 'pricewise-calculator-pro'), '1.0.0');
    }

    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        _doing_it_wrong(__FUNCTION__, esc_html__('Unserializing instances is forbidden.', 'pricewise-calculator-pro'), '1.0.0');
    }
}

/**
 * Initialize the plugin
 * @return PriceWise_Calculator_Pro
 */
function pwcp_init_plugin() {
    return PriceWise_Calculator_Pro::pwcp_get_instance();
}

/**
 * Get plugin instance
 * @return PriceWise_Calculator_Pro
 */
function pwcp() {
    return PriceWise_Calculator_Pro::pwcp_get_instance();
}

/**
 * Free version: always active (kept for backward compatibility with callers).
 * @return bool
 */
function pwcp_is_licensed() {
    return true;
}

/**
 * Check if product has calculators
 * @param int $product_id
 * @return bool
 */
function pwcp_product_has_calculators($product_id) {
    $plugin = pwcp();
    $calculators = $plugin->pwcp_get_product_calculators($product_id);
    return !empty($calculators);
}

/**
 * Get product calculators
 * @param int $product_id
 * @return array
 */
function pwcp_get_product_calculators($product_id) {
    $plugin = pwcp();
    return $plugin->pwcp_get_product_calculators($product_id);
}

pwcp_init_plugin();
