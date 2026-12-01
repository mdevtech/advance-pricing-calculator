<?php
/**
 * Plugin Uninstall Handler - ENVATO COMPLIANT (FILE DELETION FIXED)
 * 
 * @package PriceWise_Calculator_Pro
 * @since 1.0.0
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$delete_data = get_option('pwcp_uninstall_delete_data', 'no');

if ($delete_data === 'yes') {
    pwcp_delete_all_data();
} else {
    pwcp_preserve_data_cleanup();
}

/**
 * Delete all plugin data
 */
function pwcp_delete_all_data() {
    global $wpdb;
    
    // Remove database tables
    $tables = array(
        $wpdb->prefix . 'pwcp_calculators',
        $wpdb->prefix . 'pwcp_calculator_fields',
        $wpdb->prefix . 'pwcp_calculation_logs',
        $wpdb->prefix . 'pwcp_calculator_assignments'
    );
    
    foreach ($tables as $table) {
        $wpdb->query("DROP TABLE IF EXISTS `{$table}`");
    }
    
    // Remove options
    $wpdb->query(
        "DELETE FROM {$wpdb->options} 
         WHERE option_name LIKE 'pwcp_%' 
         OR option_name LIKE '_pwcp_%'"
    );
    
    // Remove post meta
    $wpdb->query(
        "DELETE FROM {$wpdb->postmeta} 
         WHERE meta_key LIKE 'pwcp_%' 
         OR meta_key LIKE '_pwcp_%'"
    );
    
    // Remove user meta
    $wpdb->query(
        "DELETE FROM {$wpdb->usermeta} 
         WHERE meta_key LIKE 'pwcp_%'"
    );
    
    // Remove term meta
    if ($wpdb->get_var("SHOW TABLES LIKE '{$wpdb->termmeta}'") === $wpdb->termmeta) {
        $wpdb->query(
            "DELETE FROM {$wpdb->termmeta} 
             WHERE meta_key LIKE 'pwcp_%'"
        );
    }
    
    // Remove transients
    $wpdb->query(
        "DELETE FROM {$wpdb->options} 
         WHERE option_name LIKE '_transient_pwcp_%' 
         OR option_name LIKE '_transient_timeout_pwcp_%'"
    );
    
    // Remove capabilities
    pwcp_remove_all_capabilities();
    
    // Remove upload directory - IMPROVED
    $upload_dir = wp_upload_dir();
    $plugin_dirs = array(
        $upload_dir['basedir'] . '/pricewise-calculator-pro/',
        WP_CONTENT_DIR . '/cache/pwcp/',
    );
    
    foreach ($plugin_dirs as $dir) {
        if (is_dir($dir)) {
            pwcp_force_remove_directory($dir);
        }
    }
    
    // Remove export files from uploads root
    $export_files = glob($upload_dir['basedir'] . '/pwcp-*.json');
    if (is_array($export_files)) {
        foreach ($export_files as $file) {
            @unlink($file);
        }
    }
    
    wp_cache_flush();
}

/**
 * Preserve data cleanup
 */
function pwcp_preserve_data_cleanup() {
    delete_option('pwcp_uninstall_delete_data');
    delete_option('pwcp_uninstall_settings_exported');
    delete_option('pwcp_uninstall_notice_dismissed');
    update_option('pwcp_data_preserved_on', current_time('timestamp'));
    wp_cache_flush();
}

/**
 * Remove capabilities
 */
function pwcp_remove_all_capabilities() {
    $capabilities = array(
        'manage_pwcp_calculators',
        'edit_pwcp_calculators',
        'delete_pwcp_calculators',
        'view_pwcp_analytics',
        'pwcp_temp_access',
        'pwcp_beta_features'
    );
    
    global $wp_roles;
    
    if (!class_exists('WP_Roles')) {
        return;
    }
    
    if (!isset($wp_roles)) {
        $wp_roles = new WP_Roles();
    }
    
    foreach ($wp_roles->roles as $role_name => $role_info) {
        $role = get_role($role_name);
        if ($role) {
            foreach ($capabilities as $cap) {
                if ($role->has_cap($cap)) {
                    $role->remove_cap($cap);
                }
            }
        }
    }
}

/**
 * Force remove directory - MORE AGGRESSIVE
 */
function pwcp_force_remove_directory($dir) {
    if (!file_exists($dir)) {
        return true;
    }
    
    if (!is_dir($dir)) {
        return @unlink($dir);
    }
    
    // Use WordPress filesystem if available
    if (!function_exists('WP_Filesystem')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    
    WP_Filesystem();
    global $wp_filesystem;
    
    if ($wp_filesystem) {
        return $wp_filesystem->rmdir($dir, true);
    }
    
    // Fallback to manual deletion
    $files = @scandir($dir);
    
    if ($files === false) {
        return false;
    }
    
    $files = array_diff($files, array('.', '..'));
    
    foreach ($files as $file) {
        $path = $dir . DIRECTORY_SEPARATOR . $file;
        
        if (is_dir($path)) {
            pwcp_force_remove_directory($path);
        } else {
            @chmod($path, 0666); // Try to fix permissions
            @unlink($path);
        }
    }
    
    @chmod($dir, 0777); // Try to fix directory permissions
    return @rmdir($dir);
}