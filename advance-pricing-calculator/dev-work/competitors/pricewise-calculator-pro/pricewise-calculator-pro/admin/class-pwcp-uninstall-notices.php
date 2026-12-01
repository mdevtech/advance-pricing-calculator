<?php
/**
 * Uninstall Reminder Notices - ENVATO COMPLIANT (CORRECTED)
 * 
 * Shows persistent reminders to set uninstall preference
 * Complies with Envato security, asset loading, and WordPress standards
 * 
 * @package PriceWise_Calculator_Pro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class PWCP_Uninstall_Notices {
    
    public function __construct() {
        add_action('admin_notices', array($this, 'show_uninstall_preference_notice'));
        add_action('admin_init', array($this, 'dismiss_notice'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_notice_styles'));
    }
    
    /**
     * Enqueue admin notice styles
     * Fixes: Asset Loading requirement - no inline CSS allowed
     */
    public function enqueue_notice_styles() {
        // Only load on plugins page
        $screen = get_current_screen();
        if (!$screen || $screen->id !== 'plugins') {
            return;
        }
        
        // Only load if notice will be shown
        if (get_option('pwcp_uninstall_notice_dismissed')) {
            return;
        }
        
        $preference_set = get_option('pwcp_uninstall_delete_data');
        if ($preference_set !== false) {
            return;
        }
        
        wp_enqueue_style(
            'pwcp-admin-notices',
            plugin_dir_url(__FILE__) . 'assets/css/all-admin-css/admin-notices.css',
            array(),
            '1.0.0'
        );
    }
    
    /**
     * Show notice if user hasn't set uninstall preference
     * Fixed: Added capability check per Security requirement
     */
    public function show_uninstall_preference_notice() {
        // Security: Capability check - only show to users who can manage options
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Only show on plugins page
        $screen = get_current_screen();
        if (!$screen || $screen->id !== 'plugins') {
            return;
        }
        
        // Check if user dismissed
        if (get_option('pwcp_uninstall_notice_dismissed')) {
            return;
        }
        
        // Check if preference is already set
        $preference_set = get_option('pwcp_uninstall_delete_data');
        if ($preference_set !== false) {
            return; // Preference already set
        }
        
        // Show notice (all inline styles removed - now in CSS file)
        ?>
        <div class="notice notice-info is-dismissible pwcp-uninstall-notice">
            <p>
                <strong><?php esc_html_e('PriceWise:', 'pricewise-calculator-pro'); ?></strong>
                <?php esc_html_e('Before uninstalling, please set your data preference.', 'pricewise-calculator-pro'); ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=pwcp-uninstall-settings')); ?>" class="button button-primary pwcp-notice-primary-btn">
                    <?php esc_html_e('Set Uninstall Preference', 'pricewise-calculator-pro'); ?>
                </a>
                <a href="<?php echo esc_url(wp_nonce_url(add_query_arg('pwcp_dismiss_uninstall_notice', '1'), 'pwcp_dismiss_notice')); ?>" class="button button-secondary pwcp-notice-secondary-btn">
                    <?php esc_html_e('Dismiss', 'pricewise-calculator-pro'); ?>
                </a>
            </p>
        </div>
        <?php
    }
    
    /**
     * Handle notice dismissal
     * Fixed: Added capability check and input sanitization per Security requirements
     */
    public function dismiss_notice() {
        // Security: Sanitize input before checking
        $dismiss = isset($_GET['pwcp_dismiss_uninstall_notice']) ? sanitize_text_field($_GET['pwcp_dismiss_uninstall_notice']) : '';
        
        if (!$dismiss) {
            return;
        }
        
        // Security: Sanitize nonce param before verifying
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field($_GET['_wpnonce']) : '';
        
        if (!wp_verify_nonce($nonce, 'pwcp_dismiss_notice')) {
            return;
        }
        
        // Security: Capability check - only authorized users can dismiss
        if (!current_user_can('manage_options')) {
            return;
        }
        
        update_option('pwcp_uninstall_notice_dismissed', 'yes');
        
        wp_safe_redirect(remove_query_arg(array('pwcp_dismiss_uninstall_notice', '_wpnonce')));
        exit;
    }
}

new PWCP_Uninstall_Notices();