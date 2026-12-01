<?php
/**
 * Database Management
 */

if (!defined('ABSPATH')) {
	exit;
}

class PWCP_Database {
	
	const PWCP_DB_VERSION = '2.0.0';
	
	private static function verify_system_integrity() {
		// Free version: no licensing. Always report healthy.
		return true;
	}
	
	/**
	 * Validate allowed tables for security
	 */
	private static function pwcp_is_allowed_table($table) {
		global $wpdb;
		$allowed = array(
			$wpdb->prefix . 'pwcp_calculators',
			$wpdb->prefix . 'pwcp_calculator_fields',
			$wpdb->prefix . 'pwcp_calculation_logs',
			$wpdb->prefix . 'pwcp_calculator_assignments',
		);
		return in_array($table, $allowed, true);
	}
	
	/**
	 * Create plugin tables
	 */
	public static function pwcp_create_tables() {
		global $wpdb;
		
		$charset_collate = $wpdb->get_charset_collate();
		
		self::pwcp_create_calculators_table($charset_collate);
		self::pwcp_create_calculator_fields_table($charset_collate);
		self::pwcp_create_calculation_logs_table($charset_collate);
		self::pwcp_create_calculator_assignments_table($charset_collate);
		
		update_option('pwcp_db_version', self::PWCP_DB_VERSION);
		do_action('pwcp_tables_created');
	}
	
	private static function pwcp_create_calculators_table($charset_collate) {
		global $wpdb;
		
		$table_name = $wpdb->prefix . 'pwcp_calculators';
		
		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			name varchar(255) NOT NULL,
			description text,
			formula text NOT NULL,
			settings text,
			status varchar(20) DEFAULT 'active',
			assignment_type varchar(20) DEFAULT 'global',
			assignment_ids text,
			priority int(11) DEFAULT 1,
			hide_quantity_selector tinyint(1) DEFAULT 0,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY status (status),
			KEY assignment_type (assignment_type),
			KEY priority (priority)
		) {$charset_collate};";
		
		if (!function_exists('dbDelta')) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		
		dbDelta($sql);
		
		if (defined('WP_DEBUG') && WP_DEBUG && !empty($wpdb->last_error)) {
			error_log('PWCP: calculators table error - ' . $wpdb->last_error);
		}
	}
	
	private static function pwcp_create_calculator_fields_table($charset_collate) {
		global $wpdb;
		
		$table_name = $wpdb->prefix . 'pwcp_calculator_fields';
		
		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			calculator_id bigint(20) UNSIGNED NOT NULL,
			field_key varchar(100) NOT NULL,
			field_label varchar(255) NOT NULL,
			field_type varchar(50) NOT NULL,
			field_options text,
			field_validation text,
			field_default varchar(255),
			field_required tinyint(1) DEFAULT 0,
			field_order int(11) DEFAULT 0,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY calculator_id (calculator_id),
			KEY field_type (field_type),
			KEY field_order (field_order),
			KEY field_required (field_required),
			UNIQUE KEY unique_calculator_field (calculator_id, field_key)
		) {$charset_collate};";
		
		if (!function_exists('dbDelta')) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		
		dbDelta($sql);
		
		if (defined('WP_DEBUG') && WP_DEBUG && !empty($wpdb->last_error)) {
			error_log('PWCP: fields table error - ' . $wpdb->last_error);
		}
	}
	
	private static function pwcp_create_calculation_logs_table($charset_collate) {
		global $wpdb;
		
		$table_name = $wpdb->prefix . 'pwcp_calculation_logs';
		
		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			calculator_id bigint(20) UNSIGNED NOT NULL,
			product_id bigint(20) UNSIGNED,
			user_id bigint(20) UNSIGNED,
			session_id varchar(100),
			field_values text NOT NULL,
			calculated_price decimal(10,2) NOT NULL,
			base_price decimal(10,2),
			user_ip varchar(45),
			user_agent text,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY calculator_id (calculator_id),
			KEY product_id (product_id),
			KEY user_id (user_id),
			KEY session_id (session_id),
			KEY created_at (created_at)
		) {$charset_collate};";
		
		if (!function_exists('dbDelta')) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		
		dbDelta($sql);
		
		if (defined('WP_DEBUG') && WP_DEBUG && !empty($wpdb->last_error)) {
			error_log('PWCP: logs table error - ' . $wpdb->last_error);
		}
	}
	
	private static function pwcp_create_calculator_assignments_table($charset_collate) {
		global $wpdb;
		
		$table_name = $wpdb->prefix . 'pwcp_calculator_assignments';
		
		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			calculator_id bigint(20) UNSIGNED NOT NULL,
			assignment_type varchar(20) NOT NULL,
			assignment_id bigint(20) UNSIGNED NOT NULL,
			priority int(11) DEFAULT 1,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY calculator_id (calculator_id),
			KEY assignment_type (assignment_type),
			KEY assignment_id (assignment_id),
			KEY priority (priority),
			UNIQUE KEY unique_assignment (calculator_id, assignment_type, assignment_id)
		) {$charset_collate};";
		
		if (!function_exists('dbDelta')) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		
		dbDelta($sql);
		
		if (defined('WP_DEBUG') && WP_DEBUG && !empty($wpdb->last_error)) {
			error_log('PWCP: assignments table error - ' . $wpdb->last_error);
		}
	}
	
	/**
	 * Get calculator by ID
	 */
	public static function pwcp_get_calculator($calculator_id) {
		global $wpdb;
		
		if (!self::verify_system_integrity()) {
			return null;
		}
		
		$calculator_id = absint($calculator_id);
		if (!$calculator_id) {
			return null;
		}
		
		$table_name = $wpdb->prefix . 'pwcp_calculators';
		
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, name, description, formula, settings, status, assignment_type, assignment_ids, priority, hide_quantity_selector, created_at, updated_at 
				 FROM {$table_name} 
				 WHERE id = %d AND status = %s",
				$calculator_id,
				'active'
			)
		);
	}
	
	/**
	 * Get calculator fields
	 */
	public static function pwcp_get_calculator_fields($calculator_id) {
		global $wpdb;
		
		if (!self::verify_system_integrity()) {
			return array();
		}
		
		$calculator_id = absint($calculator_id);
		if (!$calculator_id) {
			return array();
		}
		
		$table_name = $wpdb->prefix . 'pwcp_calculator_fields';
		
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, calculator_id, field_key, field_label, field_type, field_options, field_validation, field_default, field_required, field_order, created_at, updated_at 
				 FROM {$table_name} 
				 WHERE calculator_id = %d 
				 ORDER BY field_order ASC",
				$calculator_id
			)
		);
	}
	
	/**
	 * Get calculators for a product
	 */
	public static function pwcp_get_product_calculators($product_id) {
		global $wpdb;
		
		if (!self::verify_system_integrity()) {
			return array();
		}
		
		$product_id = absint($product_id);
		if (!$product_id) {
			return array();
		}
		
		$calculators_table = $wpdb->prefix . 'pwcp_calculators';
		$assignments_table = $wpdb->prefix . 'pwcp_calculator_assignments';
		
		$assignments_table_exists = $wpdb->get_var(
			$wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($assignments_table))
		);
		
		if ($assignments_table_exists) {
			$has_assignments = $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$assignments_table} LIMIT 1"));
			if ($has_assignments > 0) {
				return self::pwcp_get_product_calculators_new_system($product_id);
			}
		}
		
		return self::pwcp_get_product_calculators_legacy_system($product_id);
	}
	
	private static function pwcp_get_product_calculators_new_system($product_id) {
		global $wpdb;
		
		$calculators_table = $wpdb->prefix . 'pwcp_calculators';
		$assignments_table = $wpdb->prefix . 'pwcp_calculator_assignments';
		
		// Check for product-specific calculators
		$product_calculators = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT c.id, c.name, c.description, c.formula, c.settings, c.status, c.assignment_type, c.assignment_ids, c.priority, c.hide_quantity_selector, c.created_at, c.updated_at 
				 FROM {$calculators_table} c 
				 INNER JOIN {$assignments_table} a ON c.id = a.calculator_id 
				 WHERE a.assignment_type = %s 
				 AND a.assignment_id = %d 
				 AND c.status = %s 
				 ORDER BY a.priority ASC, c.id ASC",
				'product',
				$product_id,
				'active'
			)
		);
		
		if (!empty($product_calculators)) {
			return $product_calculators;
		}
		
		// Check for category-based calculators
		$product_categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'ids'));
		
		if (!empty($product_categories) && !is_wp_error($product_categories)) {
			$category_ids = array_map('absint', $product_categories);
			$placeholders = implode(',', array_fill(0, count($category_ids), '%d'));
			
			$prepare_values = array_merge(
				array('category'),
				$category_ids,
				array('active')
			);
			
			$category_calculators = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT c.id, c.name, c.description, c.formula, c.settings, c.status, c.assignment_type, c.assignment_ids, c.priority, c.hide_quantity_selector, c.created_at, c.updated_at 
					 FROM {$calculators_table} c 
					 INNER JOIN {$assignments_table} a ON c.id = a.calculator_id 
					 WHERE a.assignment_type = %s 
					 AND a.assignment_id IN ({$placeholders}) 
					 AND c.status = %s 
					 ORDER BY a.priority ASC, c.id ASC",
					...$prepare_values
				)
			);
			
			if (!empty($category_calculators)) {
				return $category_calculators;
			}
		}
		
		// Fall back to global calculators
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT c.id, c.name, c.description, c.formula, c.settings, c.status, c.assignment_type, c.assignment_ids, c.priority, c.hide_quantity_selector, c.created_at, c.updated_at 
				 FROM {$calculators_table} c 
				 INNER JOIN {$assignments_table} a ON c.id = a.calculator_id 
				 WHERE a.assignment_type = %s 
				 AND c.status = %s 
				 ORDER BY a.priority ASC, c.id ASC",
				'global',
				'active'
			)
		);
	}
	
	private static function pwcp_get_product_calculators_legacy_system($product_id) {
		global $wpdb;
		
		$calculators_table = $wpdb->prefix . 'pwcp_calculators';
		
		$all_calculators = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, name, description, formula, settings, status, assignment_type, assignment_ids, priority, hide_quantity_selector, created_at, updated_at 
				 FROM {$calculators_table} 
				 WHERE status = %s 
				 ORDER BY priority DESC, id ASC",
				'active'
			)
		);
		
		if (empty($all_calculators)) {
			return array();
		}
		
		$product_calculators = array();
		$category_calculators = array();
		$global_calculators = array();
		
		$product_categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'ids'));
		$product_category_ids = (!is_wp_error($product_categories) && !empty($product_categories)) ? array_map('absint', $product_categories) : array();
		
		foreach ($all_calculators as $calculator) {
			switch ($calculator->assignment_type) {
				case 'product':
					$assignment_ids = array();
					if (!empty($calculator->assignment_ids)) {
						$decoded = json_decode($calculator->assignment_ids, true);
						if (is_array($decoded)) {
							$assignment_ids = $decoded;
						} else {
							$assignment_ids = explode(',', $calculator->assignment_ids);
						}
					}
					
					if (in_array($product_id, array_map('absint', $assignment_ids), true)) {
						$product_calculators[] = $calculator;
					}
					break;
					
				case 'category':
					$assignment_ids = array();
					if (!empty($calculator->assignment_ids)) {
						$decoded = json_decode($calculator->assignment_ids, true);
						if (is_array($decoded)) {
							$assignment_ids = $decoded;
						} else {
							$assignment_ids = explode(',', $calculator->assignment_ids);
						}
					}
					
					if (!empty($product_category_ids) && !empty($assignment_ids)) {
						$assignment_category_ids = array_map('absint', $assignment_ids);
						if (array_intersect($product_category_ids, $assignment_category_ids)) {
							$category_calculators[] = $calculator;
						}
					}
					break;
					
				case 'global':
				default:
					$global_calculators[] = $calculator;
					break;
			}
		}
		
		// Return based on priority: product > category > global
		if (!empty($product_calculators)) {
			return $product_calculators;
		} elseif (!empty($category_calculators)) {
			return $category_calculators;
		} else {
			return $global_calculators;
		}
	}
	
	/**
	 * Save calculation log
	 */
	public static function pwcp_save_calculation_log($log_data) {
		global $wpdb;
		
		if (!is_array($log_data) || empty($log_data['calculator_id'])) {
			return false;
		}
		
		$enable_logging = get_option('pwcp_enable_calculation_logging', '0');
		if ($enable_logging !== '1') {
			return true;
		}
		
		$table_name = $wpdb->prefix . 'pwcp_calculation_logs';
		
		$result = $wpdb->insert(
			$table_name,
			array(
				'calculator_id' => absint($log_data['calculator_id']),
				'product_id' => isset($log_data['product_id']) ? absint($log_data['product_id']) : null,
				'user_id' => get_current_user_id() ?: null,
				'session_id' => isset($log_data['session_id']) ? sanitize_text_field($log_data['session_id']) : '',
				'field_values' => wp_json_encode($log_data['field_values'] ?? array()),
				'calculated_price' => floatval($log_data['calculated_price'] ?? 0),
				'base_price' => isset($log_data['base_price']) ? floatval($log_data['base_price']) : 0,
				'user_ip' => self::pwcp_get_user_ip(),
				'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
				'created_at' => current_time('mysql')
			),
			array('%d', '%d', '%d', '%s', '%s', '%f', '%f', '%s', '%s', '%s')
		);
		
		return $result ? $wpdb->insert_id : false;
	}
	
	private static function pwcp_get_user_ip() {
		$ip = '';
		
		if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
			$ip = wp_unslash($_SERVER['HTTP_CLIENT_IP']);
		} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
			$parts = explode(',', wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR']));
			$ip = trim($parts[0]);
		} elseif (!empty($_SERVER['REMOTE_ADDR'])) {
			$ip = wp_unslash($_SERVER['REMOTE_ADDR']);
		}
		
		$ip = trim($ip);
		
		return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
	}
	
	/**
	 * Clean up old calculation logs
	 */
	public static function pwcp_cleanup_old_logs($days_old = 30) {
		global $wpdb;
		
		$days_old = absint($days_old);
		if ($days_old < 1) {
			$days_old = 30;
		}
		
		$table_name = $wpdb->prefix . 'pwcp_calculation_logs';
		
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table_name} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
				$days_old
			)
		);
	}
	
	/**
	 * Drop all plugin tables
	 */
	public static function pwcp_drop_tables() {
		global $wpdb;
		
		$tables = array(
			$wpdb->prefix . 'pwcp_calculation_logs',
			$wpdb->prefix . 'pwcp_calculator_assignments',
			$wpdb->prefix . 'pwcp_calculator_fields',
			$wpdb->prefix . 'pwcp_calculators'
		);
		
		foreach ($tables as $table) {
			if (!self::pwcp_is_allowed_table($table)) {
				continue;
			}
			
			$safe_table = esc_sql($table);
			$wpdb->query("DROP TABLE IF EXISTS `{$safe_table}`");
		}
		
		delete_option('pwcp_db_version');
		delete_option('pwcp_enable_calculation_logging');
	}
	
	/**
	 * Check if database needs update
	 */
	public static function pwcp_needs_database_update() {
		$current_version = get_option('pwcp_db_version', '0.0.0');
		return version_compare($current_version, self::PWCP_DB_VERSION, '<');
	}
	
	/**
	 * Update database if needed
	 */
	public static function pwcp_maybe_update_database() {
		if (self::pwcp_needs_database_update()) {
			self::pwcp_create_tables();
			self::pwcp_migrate_database();
		}
	}
	
	/**
	 * Handle database migrations
	 */
	public static function pwcp_migrate_database() {
		global $wpdb;
		
		$fields_table = $wpdb->prefix . 'pwcp_calculator_fields';
		$calculators_table = $wpdb->prefix . 'pwcp_calculators';
		
		if (!self::pwcp_is_allowed_table($fields_table) || !self::pwcp_is_allowed_table($calculators_table)) {
			return;
		}
		
		$table_exists = $wpdb->get_var(
			$wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($fields_table))
		);
		
		if ($table_exists) {
			if (!function_exists('dbDelta')) {
				require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			}
			
			$charset_collate = $wpdb->get_charset_collate();
			
			$sql = "CREATE TABLE {$fields_table} (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				calculator_id bigint(20) UNSIGNED NOT NULL,
				field_key varchar(100) NOT NULL,
				field_label varchar(255) NOT NULL,
				field_type varchar(50) NOT NULL,
				field_options text,
				field_validation text,
				field_default varchar(255),
				field_required tinyint(1) DEFAULT 0,
				field_order int(11) DEFAULT 0,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY calculator_id (calculator_id),
				KEY field_type (field_type),
				KEY field_order (field_order),
				KEY field_required (field_required),
				UNIQUE KEY unique_calculator_field (calculator_id, field_key)
			) {$charset_collate};";
			
			dbDelta($sql);
		}
		
		self::pwcp_migrate_add_quantity_selector_option();
		
		update_option('pwcp_db_version', self::PWCP_DB_VERSION);
	}
	
	public static function pwcp_migrate_add_quantity_selector_option() {
		global $wpdb;
		
		$calculators_table = $wpdb->prefix . 'pwcp_calculators';
		
		if (!self::pwcp_is_allowed_table($calculators_table)) {
			return;
		}
		
		$table_exists = $wpdb->get_var(
			$wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($calculators_table))
		);
		
		if (!$table_exists) {
			return;
		}
		
		if (!function_exists('dbDelta')) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		
		$charset_collate = $wpdb->get_charset_collate();
		
		$sql = "CREATE TABLE {$calculators_table} (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			name varchar(255) NOT NULL,
			description text,
			formula text NOT NULL,
			settings text,
			status varchar(20) DEFAULT 'active',
			assignment_type varchar(20) DEFAULT 'global',
			assignment_ids text,
			priority int(11) DEFAULT 1,
			hide_quantity_selector tinyint(1) DEFAULT 0,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY status (status),
			KEY assignment_type (assignment_type),
			KEY priority (priority)
		) {$charset_collate};";
		
		dbDelta($sql);
	}
	
	/**
	 * Get all calculators
	 */
	public static function pwcp_get_all_calculators($args = array()) {
		global $wpdb;
		
		$defaults = array(
			'status' => 'active',
			'orderby' => 'priority',
			'order' => 'ASC',
			'limit' => 0,
			'offset' => 0
		);
		
		$args = wp_parse_args($args, $defaults);
		
		$table_name = $wpdb->prefix . 'pwcp_calculators';
		
		$where_conditions = array();
		$prepare_values = array();
		
		if (!empty($args['status'])) {
			$where_conditions[] = 'status = %s';
			$prepare_values[] = $args['status'];
		}
		
		$where_clause = '';
		if (!empty($where_conditions)) {
			$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
		}
		
		$allowed_orderby = array('id', 'name', 'priority', 'created_at', 'updated_at');
		$orderby = in_array($args['orderby'], $allowed_orderby, true) ? $args['orderby'] : 'priority';
		$order = strtoupper($args['order']) === 'DESC' ? 'DESC' : 'ASC';
		$order_clause = "ORDER BY {$orderby} {$order}";
		
		$limit_clause = '';
		if ($args['limit'] > 0) {
			$limit_clause = $wpdb->prepare('LIMIT %d', $args['limit']);
			if ($args['offset'] > 0) {
				$limit_clause = $wpdb->prepare('LIMIT %d, %d', $args['offset'], $args['limit']);
			}
		}
		
		$query = "SELECT id, name, description, formula, settings, status, assignment_type, assignment_ids, priority, hide_quantity_selector, created_at, updated_at 
				  FROM {$table_name} 
				  {$where_clause} 
				  {$order_clause} 
				  {$limit_clause}";
		
		if (!empty($prepare_values)) {
			return $wpdb->get_results($wpdb->prepare($query, ...$prepare_values));
		}
		
		return $wpdb->get_results($query);
	}
	
	/**
	 * Get calculator count
	 */
	public static function pwcp_get_calculator_count($status = 'active') {
		global $wpdb;
		
		$table_name = $wpdb->prefix . 'pwcp_calculators';
		
		if ($status) {
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(id) FROM {$table_name} WHERE status = %s",
					$status
				)
			);
		}
		
		return (int) $wpdb->get_var("SELECT COUNT(id) FROM {$table_name}");
	}
	
	/**
	 * Delete calculator and related data
	 */
	public static function pwcp_delete_calculator($calculator_id) {
		global $wpdb;
		
		$calculator_id = absint($calculator_id);
		if (!$calculator_id) {
			return false;
		}
		
		$wpdb->query('START TRANSACTION');
		
		try {
			$calculators_table = $wpdb->prefix . 'pwcp_calculators';
			$fields_table = $wpdb->prefix . 'pwcp_calculator_fields';
			$assignments_table = $wpdb->prefix . 'pwcp_calculator_assignments';
			$logs_table = $wpdb->prefix . 'pwcp_calculation_logs';
			
			$field_delete = $wpdb->delete($fields_table, array('calculator_id' => $calculator_id), array('%d'));
			$assignment_delete = $wpdb->delete($assignments_table, array('calculator_id' => $calculator_id), array('%d'));
			$log_delete = $wpdb->delete($logs_table, array('calculator_id' => $calculator_id), array('%d'));
			$calculator_delete = $wpdb->delete($calculators_table, array('id' => $calculator_id), array('%d'));
			
			if ($field_delete !== false && $assignment_delete !== false && 
			    $log_delete !== false && $calculator_delete !== false && 
			    empty($wpdb->last_error)) {
				$wpdb->query('COMMIT');
				return true;
			}
			
			$wpdb->query('ROLLBACK');
			return false;
			
		} catch (Exception $e) {
			$wpdb->query('ROLLBACK');
			error_log('PWCP Delete Error: ' . $e->getMessage());
			return false;
		}
	}
	
	/**
	 * Create calculator assignment
	 */
	public static function pwcp_create_calculator_assignment($calculator_id, $assignment_type, $assignment_id, $priority = 1) {
		global $wpdb;
		
		$calculator_id = absint($calculator_id);
		$assignment_id = absint($assignment_id);
		$priority = absint($priority);
		
		if (!$calculator_id || !in_array($assignment_type, array('product', 'category', 'global'), true)) {
			return false;
		}
		
		$assignments_table = $wpdb->prefix . 'pwcp_calculator_assignments';
		
		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$assignments_table} WHERE calculator_id = %d AND assignment_type = %s AND assignment_id = %d",
				$calculator_id,
				$assignment_type,
				$assignment_id
			)
		);
		
		if ($existing) {
			return $wpdb->update(
				$assignments_table,
				array('priority' => $priority),
				array(
					'calculator_id' => $calculator_id,
					'assignment_type' => $assignment_type,
					'assignment_id' => $assignment_id
				),
				array('%d'),
				array('%d', '%s', '%d')
			) !== false;
		}
		
		return $wpdb->insert(
			$assignments_table,
			array(
				'calculator_id' => $calculator_id,
				'assignment_type' => $assignment_type,
				'assignment_id' => $assignment_id,
				'priority' => $priority,
				'created_at' => current_time('mysql')
			),
			array('%d', '%s', '%d', '%d', '%s')
		) !== false;
	}
	
	/**
	 * Remove calculator assignment
	 */
	public static function pwcp_remove_calculator_assignment($calculator_id, $assignment_type, $assignment_id) {
		global $wpdb;
		
		$calculator_id = absint($calculator_id);
		$assignment_id = absint($assignment_id);
		
		if (!$calculator_id || !in_array($assignment_type, array('product', 'category', 'global'), true)) {
			return false;
		}
		
		$assignments_table = $wpdb->prefix . 'pwcp_calculator_assignments';
		
		return $wpdb->delete(
			$assignments_table,
			array(
				'calculator_id' => $calculator_id,
				'assignment_type' => $assignment_type,
				'assignment_id' => $assignment_id
			),
			array('%d', '%s', '%d')
		) !== false;
	}
	
	/**
	 * Get calculator assignments
	 */
	public static function pwcp_get_calculator_assignments($calculator_id) {
		global $wpdb;
		
		$calculator_id = absint($calculator_id);
		if (!$calculator_id) {
			return array();
		}
		
		$assignments_table = $wpdb->prefix . 'pwcp_calculator_assignments';
		
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, calculator_id, assignment_type, assignment_id, priority, created_at 
				 FROM {$assignments_table} 
				 WHERE calculator_id = %d 
				 ORDER BY assignment_type, priority ASC",
				$calculator_id
			)
		);
	}
}