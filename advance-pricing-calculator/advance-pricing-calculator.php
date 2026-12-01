<?php
/**
 * Plugin Name: Measurement Price & Cost Calculator for WooCommerce
 * Description: For the purpose of calculating price based on customer measurements.
 * Author: Extendons
 * Author URI: https://woocommerce.com/vendor/extendons/
 * Version: 1.1.1
 * Text Domain: advance-pricing-calculator
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * WC requires at least: 4.0.0
 * WC tested up to: 11.3.1
 * Requires PHP: 7.4.0
 * Requires at least: 5.0
 * Tested up to: 7.1.5
*/

if (!defined('ABSPATH')) {
	exit;
}  // Exit if accessed directly


if (!function_exists('is_plugin_active')) {
	include_once ABSPATH . 'wp-admin/includes/plugin.php';
}


/**
 * Main class for Extendons Price Calculator
 *
 * @since 1.0.0
 */
class EXTENDONS_PRICE_CALCULATOR_MAIN {


	/**
	 * Constructor for the main class
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		if (!is_plugin_active('woocommerce/woocommerce.php')) {
			add_action('admin_notices', array( $this, 'pc_check_if_woocommerce_not_active' ));
		}
		$this->module_constant();

		if (is_admin()) {
			register_activation_hook(__FILE__, array( $this, 'fme_pc_activate' ));
		}
		// deleting save ragnes
		add_action('wp_ajax_pc_deleting_saved_field', array( $this, 'pc_save_delete_price_row' ));

		// reset product to normal
		add_action('wp_ajax_resetProductNormalCallback', array( $this, 'productResetCallback' ));

		// including the classes
		if (is_plugin_active('woocommerce/woocommerce.php')) {
			ob_start();

			require_once PC_PCALCULATOR_INVOICES_DIR . 'Include/class-apc-price-engine.php';
			require_once PC_PCALCULATOR_INVOICES_DIR . 'Include/calculator/class-apc-formula.php';
			require_once PC_PCALCULATOR_INVOICES_DIR . 'Include/calculator/class-apc-calculator.php';
			require_once PC_PCALCULATOR_INVOICES_DIR . 'Include/calculator/class-apc-assignment.php';
			require_once PC_PCALCULATOR_INVOICES_DIR . 'Include/calculator/class-apc-calculator-admin.php';
			require_once PC_PCALCULATOR_INVOICES_DIR . 'Include/calculator/class-apc-calculator-front.php';
			require_once PC_PCALCULATOR_INVOICES_DIR . 'Include/class-apc-settings.php';
			// 1.2.0 feature modules (each self-contained; loaded if present).
			foreach ( array( 'templates', 'cart-edit', 'pricing-extras', 'quotes', 'design', 'labels', 'catalog-price', 'compat' ) as $apc_module ) {
				if ( file_exists( PC_PCALCULATOR_INVOICES_DIR . 'Include/modules/class-apc-' . $apc_module . '.php' ) ) {
					require_once PC_PCALCULATOR_INVOICES_DIR . 'Include/modules/class-apc-' . $apc_module . '.php';
				}
			}
			require_once PC_PCALCULATOR_INVOICES_DIR . 'extendons-price-calculator-admin.php';
			require_once PC_PCALCULATOR_INVOICES_DIR . 'Include/extendons-price-calculator-variable.php';
			require_once PC_PCALCULATOR_INVOICES_DIR . 'Include/extendons-price-calculator-variable-callback.php';
			require_once PC_PCALCULATOR_INVOICES_DIR . 'extendons-price-calculator-front.php';

			ob_get_clean();
		}
		add_action('wp_loaded', array( $this, 'main_scripts_sytles_enqueue' ));

		add_filter('woocommerce_is_purchasable', array( $this, 'is_product_purchasable_measurement' ), 10, 2);

		// all single, simple products populated from this ajax call
		add_action('wp_ajax_weight_action_ajax', array( $this, 'weight_ajax_function' ));
		add_action('wp_ajax_nopriv_weight_action_ajax', array( $this, 'weight_ajax_function' ));

		// box by tile product type
		add_action('wp_ajax_boxtiles_action_ajax', array( $this, 'boxtiles_ajax_function' ));
		add_action('wp_ajax_nopriv_boxtiles_action_ajax', array( $this, 'boxtiles_ajax_function' ));

		// area length into width
		add_action('wp_ajax_arealw_action_ajax', array( $this, 'area_lw_ajax_function' ));
		add_action('wp_ajax_nopriv_arealw_action_ajax', array( $this, 'area_lw_ajax_function' ));

		// room walls
		add_action('wp_ajax_roomwall_action_ajax', array( $this, 'roomwalls_ajax_function' ));
		add_action('wp_ajax_nopriv_roomwall_action_ajax', array( $this, 'roomwalls_ajax_function' ));

		// room walls
		add_action('wp_ajax_volumed_action_ajax', array( $this, 'volumeadv_ajax_function' ));
		add_action('wp_ajax_nopriv_volumed_action_ajax', array( $this, 'volumeadv_ajax_function' ));

		//box check
		add_action('wp_ajax_get_box_tiles_check', array( $this, 'get_box_tiles_check' ));
		add_action('wp_ajax_nopriv_get_box_tiles_check', array( $this, 'get_box_tiles_check' ));
		add_action('before_woocommerce_init', array( $this, 'pc_hpos_compatibility' ));

		// Add Support link on the plugins page
		add_filter('plugin_action_links_' . plugin_basename(__FILE__), array( $this, 'pc_add_support_link' ));
	}
	/**
	 * Adds a Support link to the plugin action links on the plugins page.
	 *
	 * @since 1.0.0
	 * @param array $links Existing plugin action links.
	 * @return array Modified plugin action links.
	 */
	public function pc_add_support_link( $links ) {
		$support_link = '<a href="https://woocommerce.com/my-account/contact-support/?select=measurement-price-cost-calculator#contact-us" target="_blank">' . esc_html__('Support', 'advance-pricing-calculator') . '</a>';
		$links[]      = $support_link;
		return $links;
	}
	/**
	 * Declares HPOS compatibility
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function pc_hpos_compatibility() {
		if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
		}
	}
	/**
	 * Activation function for multisite support
	 * This method is called when the plugin is activated. It handles
	 * the activation process for multisite installations when the plugin
	 * is network activated.
	 *
	 * @since 2.3.0
	 * @param bool $network_wide True if the plugin is being network activated, false otherwise
	 */

	public function fme_pc_activate( $network_wide ) {
		if (is_multisite() && $network_wide) {
			$sites = get_sites(array( 'fields' => 'ids' ));
			foreach ($sites as $blog_id) {
				switch_to_blog($blog_id);
				restore_current_blog();
			}
		}
	}

	/**
	 * Display admin notice if WooCommerce is not active
	 *
	 * @since 1.0.0
	 */
	public function pc_check_if_woocommerce_not_active() {
		deactivate_plugins(__FILE__);
		$allowed_tags = array(
			'a' => array(
				'class' => array(),
				'href' => array(),
				'rel' => array(),
				'title' => array(),
			),
			'abbr' => array(
				'title' => array(),
			),
			'b' => array(),
			'blockquote' => array(
				'cite' => array(),
			),
			'cite' => array(
				'title' => array(),
			),
			'code' => array(),
			'del' => array(
				'datetime' => array(),
				'title' => array(),
			),
			'dd' => array(),
			'div' => array(
				'class' => array(),
				'title' => array(),
				'style' => array(),
			),
			'dl' => array(),
			'dt' => array(),
			'em' => array(),
			'h1' => array(),
			'h2' => array(),
			'h3' => array(),
			'h4' => array(),
			'h5' => array(),
			'h6' => array(),
			'i' => array(),
			'img' => array(
				'alt' => array(),
				'class' => array(),
				'height' => array(),
				'src' => array(),
				'width' => array(),
			),
			'li' => array(
				'class' => array(),
			),
			'ol' => array(
				'class' => array(),
			),
			'p' => array(
				'class' => array(),
			),
			'q' => array(
				'cite' => array(),
				'title' => array(),
			),
			'span' => array(
				'class' => array(),
				'title' => array(),
				'style' => array(),
			),
			'strike' => array(),
			'strong' => array(),
			'ul' => array(
				'class' => array(),
			),
		);

		$wooextmm_message = '<div id="message" class="error">
				<p><strong> Price Calculator is inactive.</strong> The <a href="http://wordpress.org/extend/plugins/woocommerce/">WooCommerce plugin</a> must be active for this plugin to work. Please install &amp; activate WooCommerce »</p></div>';

		/* translators: %s: formatted error message */
		echo wp_kses(sprintf(__('&nbsp;%s', 'advance-pricing-calculator'), $wooextmm_message), $allowed_tags);
	}


	/**
	 * Ajax callback for single and simple products
	 *
	 */

	public function get_box_tiles_check() {
		if (isset($_REQUEST['ext_mix_nonce_field']) && !empty($_REQUEST['ext_mix_nonce_field'])) {
			$retrieved_nonce = sanitize_text_field(wp_unslash($_REQUEST['ext_mix_nonce_field']));
		} else {
			$retrieved_nonce = 0;
		}

		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {
			wp_die('Failed security check');
		}

		$product_id = ( isset($_REQUEST['product_id']) ) ? filter_var(wp_unslash($_REQUEST['product_id'])) : '';
		$checkkkk = get_post_meta($product_id, '_pc_measurement_type', true);
		echo filter_var($checkkkk);
		wp_die();
	}

	/**
	 * Ajax callback for weight
	 *
	 * @since 1.0.0
	 */
	public function weight_ajax_function() {

		global $wpdb;

		if (isset($_POST['ext_mix_nonce_field']) && !empty($_POST['ext_mix_nonce_field'])) {

			$retrieved_nonce = sanitize_text_field(wp_unslash($_POST['ext_mix_nonce_field']));
		} else {
			$retrieved_nonce = 0;
		}

		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {

			wp_die('Failed security check');
		}

		if (isset($_POST['condition']) || 'weight_base_condition' == $_POST['condition'] || isset($_POST['quantity']) || isset($_POST['weight_product_id'])) {

			$quantiti_weight = filter_var(wp_unslash($_POST['quantity']));
			// var_dump($quantiti_weight);
			$product_id = filter_var(wp_unslash($_POST['weight_product_id']));
			$measurement_type = filter_var(wp_unslash(isset($_POST['measurement_type']) ? $_POST['measurement_type'] : ''));

			$ranges_table = get_post_meta($product_id, '_pc_product_price_ranges', true);
			$ranges_table = is_array($ranges_table) ? $ranges_table : array();

			$minimum_price = get_post_meta($product_id, '_pc_minimum_price', true);

			$flag = 0;

			foreach ($ranges_table as $ranges) {

				if ($quantiti_weight >= $ranges['start_rang'] && $quantiti_weight <= $ranges['end_rang']) {

					if ('' == $ranges['sale_price_per_unit'] && '' == $ranges['price_per_unit']) {

						$pc_price = $minimum_price;

						$flag = 1;

					} elseif ('' != $ranges['sale_price_per_unit']) {


						$pc_price = $ranges['sale_price_per_unit'];

						$flag = 1;

					} else {

						$pc_price = $ranges['price_per_unit'];

						$flag = 1;

					}
				}
			}
			$price_label = get_post_meta($product_id, '_ext_' . $measurement_type . '_label_meta', true);
			$result = array();
			if (1 == $flag) {
				$result['pc_price'] = apply_filters( 'apc_convert_price', $pc_price );
				$result['price_label'] = $price_label;
				echo wp_json_encode($result);
				// echo filter_var($pc_price);
				die();

			} else {
				$pc_price = $minimum_price;
				$result['pc_price'] = apply_filters( 'apc_convert_price', $pc_price );
				$result['price_label'] = $price_label;
				echo wp_json_encode($result);
				// echo filter_var($pc_price);
				die();
			}

		}
		wp_die();
	}

	/**
	 * Ajax callback for single and simple products
	 *
	 * @since 1.0.0
	 */
	public function boxtiles_ajax_function() {

		global $wpdb;

		if (isset($_POST['ext_mix_nonce_field']) && !empty($_POST['ext_mix_nonce_field'])) {
			$retrieved_nonce = sanitize_text_field(wp_unslash($_POST['ext_mix_nonce_field']));
		} else {
			$retrieved_nonce = 0;
		}

		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {

			wp_die('Failed security check');
		}

		if (isset($_POST['condition']) && 'adv_boxtiles_product_condition' == $_POST['condition'] || isset($_POST['quantity']) || isset($_POST['product_id'])) {

			$quantiti_weight = filter_var(wp_unslash($_POST['quantity']));

			$product_id = filter_var(wp_unslash($_POST['product_id']));

			$per_sq_ft = get_post_meta($product_id, '_ext_boxtiles_persqft', true);

			$area_covered = get_post_meta($product_id, '_ext_boxtiles_totalarea_covered', true);

			$total = $per_sq_ft * $area_covered;

			$total_box_price = $total * $quantiti_weight;

			$min_qty = get_post_meta($product_id, '_pc_minimum_quantity', true);
			$max_qty = get_post_meta($product_id, '_pc_maximum_quantity', true);

			if (empty($min_qty)) {
				$min_qty = 0;
			}
			if (empty($max_qty)) {
				$max_qty = INF;
			}

			$qty_exceed = 'false';

			if ($quantiti_weight < $min_qty || $quantiti_weight > $max_qty) {

				$qty_exceed = 'true';

				echo esc_html($qty_exceed);

				wp_die();
			}

			echo number_format((float) $total_box_price, 2, '.', '');


		}
		wp_die();
	}

	/**
	 * Ajax callback for area length * width
	 *
	 */
	public function area_lw_ajax_function() {

		global $wpdb;

		if (isset($_POST['ext_mix_nonce_field']) && !empty($_POST['ext_mix_nonce_field'])) {

			$retrieved_nonce = sanitize_text_field(wp_unslash($_POST['ext_mix_nonce_field']));
		} else {
			$retrieved_nonce = 0;
		}

		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {

			wp_die('Failed security check');
		}

		if (isset($_POST['condition']) && 'area_lw_product_condition' == $_POST['condition'] || isset($_POST['quantity']) || isset($_POST['product_id'])) {

			$quantiti_weight = filter_var(wp_unslash($_POST['quantity']));

			$product_id = filter_var(wp_unslash($_POST['product_id']));

			$ranges_table = get_post_meta($product_id, '_pc_product_price_ranges', true);
			$ranges_table = is_array($ranges_table) ? $ranges_table : array();

			$minimum_price = get_post_meta($product_id, '_pc_minimum_price', true);

			$flag = 0;

			foreach ($ranges_table as $ranges) {

				if ($quantiti_weight >= $ranges['start_rang'] && $quantiti_weight <= $ranges['end_rang']) {

					if ('' != $ranges['sale_price_per_unit']) {

						$pc_price = $quantiti_weight * $ranges['sale_price_per_unit'];
						$range_price = $ranges['sale_price_per_unit'];

						$flag = 1;

					} else {

						$pc_price = $quantiti_weight * $ranges['price_per_unit'];
						$range_price = $ranges['price_per_unit'];


						$flag = 1;
					}
				}
			}
			$price_label = get_post_meta($product_id, '_ext_area_lw_field_meta', true);
			if (1 == $flag) {
				$result['pc_price'] = apply_filters( 'apc_convert_price', $pc_price );
				$result['price_label'] = $price_label;
				$result['product_price'] = $range_price;
				echo wp_json_encode($result);
				// echo filter_var($pc_price);

			} else {

				$pc_price = $quantiti_weight * $minimum_price;
				$result['pc_price'] = apply_filters( 'apc_convert_price', $pc_price );
				$result['price_label'] = $price_label;
				$result['product_price'] = $minimum_price;
				echo wp_json_encode($result);
				// echo filter_var($pc_price);

			}

		}
		wp_die();
	}

	/**
	 * Ajax callback for room walls
	 *
	 */
	public function roomwalls_ajax_function() {

		global $wpdb;

		if (isset($_POST['ext_mix_nonce_field']) && !empty($_POST['ext_mix_nonce_field'])) {

			$retrieved_nonce = sanitize_text_field(wp_unslash($_POST['ext_mix_nonce_field']));
		} else {
			$retrieved_nonce = 0;
		}

		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {

			wp_die('Failed security check');
		}

		if (isset($_POST['condition']) && 'roomwall_product_condition' == $_POST['condition'] || isset($_POST['quantity']) || isset($_POST['product_id'])) {

			$quantiti_weight = filter_var(wp_unslash($_POST['quantity']));

			$product_id = filter_var(wp_unslash($_POST['product_id']));

			$ranges_table = get_post_meta($product_id, '_pc_product_price_ranges', true);
			$ranges_table = is_array($ranges_table) ? $ranges_table : array();

			$minimum_price = get_post_meta($product_id, '_pc_minimum_price', true);

			$flag = 0;

			foreach ($ranges_table as $ranges) {

				if ($quantiti_weight >= $ranges['start_rang'] && $quantiti_weight <= $ranges['end_rang']) {

					if ('' != $ranges['sale_price_per_unit']) {

						$pc_price = $quantiti_weight * $ranges['sale_price_per_unit'];
						$range_price = $ranges['sale_price_per_unit'];

						$flag = 1;

					} else {

						$pc_price = $quantiti_weight * $ranges['price_per_unit'];
						$range_price = $ranges['price_per_unit'];

						$flag = 1;
					}
				}
			}
			$price_label = get_post_meta($product_id, '_ext_wall_field_meta', true);
			if (1 == $flag) {
				$result['pc_price'] = apply_filters( 'apc_convert_price', $pc_price );
				$result['price_label'] = $price_label;
				$result['product_price'] = $range_price;
				echo wp_json_encode($result);
				// echo filter_var($pc_price);

			} else {

				$pc_price = $quantiti_weight * $minimum_price;
				$result['pc_price'] = apply_filters( 'apc_convert_price', $pc_price );
				$result['price_label'] = $price_label;
				$result['product_price'] = $minimum_price;
				echo wp_json_encode($result);
				// echo filter_var($pc_price);

			}

		}
		wp_die();
	}


	/**
	 * Ajax callback for volume advanced
	 *
	 */
	public function volumeadv_ajax_function() {

		global $wpdb;

		if (isset($_POST['ext_mix_nonce_field']) && !empty($_POST['ext_mix_nonce_field'])) {

			$retrieved_nonce = sanitize_text_field(wp_unslash($_POST['ext_mix_nonce_field']));
		} else {
			$retrieved_nonce = 0;
		}

		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {

			wp_die('Failed security check');
		}

		if (isset($_POST['condition']) && 'volumed_product_condition' == $_POST['condition'] || isset($_POST['quantity']) || isset($_POST['product_id'])) {

			$quantiti_weight = filter_var(wp_unslash($_POST['quantity']));

			$product_id = filter_var(wp_unslash($_POST['product_id']));

			$ranges_table = get_post_meta($product_id, '_pc_product_price_ranges', true);
			$ranges_table = is_array($ranges_table) ? $ranges_table : array();

			$minimum_price = get_post_meta($product_id, '_pc_minimum_price', true);

			$flag = 0;

			foreach ($ranges_table as $ranges) {

				if ($quantiti_weight >= $ranges['start_rang'] && $quantiti_weight <= $ranges['end_rang']) {

					if ('' != $ranges['sale_price_per_unit']) {

						$pc_price = $quantiti_weight * $ranges['sale_price_per_unit'];
						$range_price = $ranges['sale_price_per_unit'];
						$flag = 1;

					} else {

						$pc_price = $quantiti_weight * $ranges['price_per_unit'];
						$range_price = $ranges['price_per_unit'];

						$flag = 1;
					}
				}
			}
			$price_label = get_post_meta($product_id, '_ext_volumeadv_label_meta', true);

			if (1 == $flag) {
				$result = array(
					'total_price' => apply_filters( 'apc_convert_price', $pc_price ),
					'product_price' => $range_price,
					'price_label' => $price_label,
				);
				echo wp_json_encode($result);
			} else {
				$pc_price = $quantiti_weight * $minimum_price;
				$result = array(
					'total_price' => apply_filters( 'apc_convert_price', $pc_price ),
					'product_price' => $minimum_price,
					'price_label' => $price_label,
				);
				echo wp_json_encode($result);

			}

		}
		wp_die();
	}


	/**
	 * Allow the price calculator product to be purchasable
	 *
	 * @since 1.0.0
	 * @param bool $purchasable Whether the product is purchasable
	 * @param WC_Product $product The product object
	 * @return bool Modified purchasable status
	 */

	public function is_product_purchasable_measurement( $purchasable, $product ) {

		if ($product->get_type() == 'price_calculator') {

			$purchasable = true;
		}

		return $purchasable;
	}

	/**
	 * Remove the save price ranges
	 *
	 */
	public function pc_save_delete_price_row() {

		if (isset($_POST['nonce']) && !empty($_POST['nonce'])) {
			$retrieved_nonce = sanitize_text_field(wp_unslash($_POST['nonce']));
		} else {
			$retrieved_nonce = 0;
		}

		if (!wp_verify_nonce($retrieved_nonce, 'ext_backend_action')) {

			wp_die('Failed security check');
		}

		if (!current_user_can('edit_products')) {
			wp_die('Permission denied');
		}

		if (isset($_POST['condition']) && 'pc_delete_saved_row' == $_POST['condition'] || isset($_POST['p_id']) || isset($_POST['id'])) {

			// array_key reflects the row's current position among saved rows (sent fresh on every
			// click), matching the server's reindexed array key rather than a stale DOM id.
			$array_key = isset($_POST['array_key']) ? absint($_POST['array_key']) : 0;
			$p_id = filter_var(wp_unslash($_POST['p_id']));
			$saved_ranges = get_post_meta($p_id, '_pc_product_price_ranges', true);
			unset($saved_ranges[$array_key]);
			$reindex = array_values($saved_ranges);
			update_post_meta($p_id, '_pc_product_price_ranges', $reindex);
		}

		wp_die();
	}

	/**
	 * Reset product to normal callback
	 *
	 * @since 1.0.0
	 */
	public function productResetCallback() {

		if (isset($_POST['nonce']) && !empty($_POST['nonce'])) {

			$retrieved_nonce = sanitize_text_field(wp_unslash($_POST['nonce']));
		} else {
			$retrieved_nonce = 0;
		}

		if (!wp_verify_nonce($retrieved_nonce, 'ext_backend_action')) {

			wp_die('Failed security check');
		}

		if (!current_user_can('edit_products')) {
			wp_die('Permission denied');
		}

		if (isset($_POST['condition']) && 'resetProductNormal' == $_POST['condition'] || isset($_POST['productID']) || isset($_POST['producType'])) {

			global $wpdb;

			$product_id = filter_var(wp_unslash($_POST['productID']));
			$product_type = filter_var(wp_unslash($_POST['producType']));
			if (isset($product_type) && 'weight' == $product_type || 'area' == $product_type || 'length' == $product_type || 'volume' == $product_type) {

				// deleting the post meta
				delete_post_meta($product_id, '_ext_' . $product_type . '_price_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . 't_field_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_unit_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_output_meta');
				delete_post_meta($product_id, 'min_' . $product_type . '_measurement_meta');
				delete_post_meta($product_id, 'max_' . $product_type . '_measurement_meta');

				delete_post_meta($product_id, '_pc_minimum_quantity');
				delete_post_meta($product_id, '_pc_maximum_quantity');
				delete_post_meta($product_id, '_pc_minimum_price');
				delete_post_meta($product_id, '_pc_product_price_ranges');
				delete_post_meta($product_id, '_pc_measurement_type');
				// set product to normal
				// wp_set_object_terms( $product_id, null, 'product_type' );

			} else if ('incremental_length' == $product_type) {
				delete_post_meta($product_id, '_pc_minimum_quantity');
				delete_post_meta($product_id, '_pc_maximum_quantity');
				delete_post_meta($product_id, '_pc_minimum_price');
				delete_post_meta($product_id, '_pc_product_price_ranges');
				delete_post_meta($product_id, '_pc_measurement_type');
				delete_post_meta($product_id, 'min_il_measurement_meta');
				delete_post_meta($product_id, 'max_il_measurement_meta');
				delete_post_meta($product_id, '_ext_incremental_length_field_meta');
				delete_post_meta($product_id, '_ext_incremental_length_value_meta');
				delete_post_meta($product_id, '_ext_incremental_length_output_unit_meta');
				delete_post_meta($product_id, '_ext_incremental_length_price_meta');


			} else if (isset($product_type) && 'area_lw' == $product_type || 'wall' == $product_type) {

				// deleting the post meta
				delete_post_meta($product_id, '_ext_' . $product_type . '_price_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_field_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_unit_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_length_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_length_unit_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_width_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_width_unit_meta');
				if ('area_lw' == $product_type) {
					delete_post_meta($product_id, 'min_area_length_measurement_meta');
					delete_post_meta($product_id, 'max_area_length_measurement_meta');
					delete_post_meta($product_id, 'min_area_width_measurement_meta');
					delete_post_meta($product_id, 'max_area_width_measurement_meta');
				} else {
					delete_post_meta($product_id, 'wall_min_length_meta');
					delete_post_meta($product_id, 'wall_max_length_meta');
					delete_post_meta($product_id, 'wall_min_width_meta');
					delete_post_meta($product_id, 'wall_max_width_meta');
				}
				delete_post_meta($product_id, '_pc_minimum_quantity');
				delete_post_meta($product_id, '_pc_maximum_quantity');
				delete_post_meta($product_id, '_pc_minimum_price');
				delete_post_meta($product_id, '_pc_product_price_ranges');
				delete_post_meta($product_id, '_pc_measurement_type');
				// set product to normal
				// wp_set_object_terms( $product_id, null, 'product_type' );

			} else if (isset($product_type) && 'boxtiles' == $product_type) {

				// deleting the post meta
				delete_post_meta($product_id, '_ext_' . $product_type . '_price_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_field_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_unit_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_length_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_length_unit_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_width_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_width_unit_meta');
				delete_post_meta($product_id, '_ext_boxtiles_persqft');
				delete_post_meta($product_id, '_ext_' . $product_type . '_totalarea_covered');
				delete_post_meta($product_id, '_pc_minimum_quantity');
				delete_post_meta($product_id, '_pc_maximum_quantity');
				delete_post_meta($product_id, '_pc_minimum_price');
				delete_post_meta($product_id, '_pc_product_price_ranges');
				delete_post_meta($product_id, '_pc_measurement_type');
				// set product to normal
				// wp_set_object_terms( $product_id, null, 'product_type' );

			} else if (isset($product_type) && 'volumeadv' == $product_type) {

				// deleting the post meta
				delete_post_meta($product_id, '_ext_' . $product_type . '_price_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_field_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_unit_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_length_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_length_unit_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_width_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_width_unit_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_height_label_meta');
				delete_post_meta($product_id, '_ext_' . $product_type . '_height_unit_meta');
				delete_post_meta($product_id, 'volumeadv_min_length_meta');
				delete_post_meta($product_id, 'volumeadv_max_length_meta');
				delete_post_meta($product_id, 'volumeadv_min_width_meta');
				delete_post_meta($product_id, 'volumeadv_max_width_meta');
				delete_post_meta($product_id, 'volumeadv_min_height_meta');
				delete_post_meta($product_id, 'volumeadv_max_height_meta');
				delete_post_meta($product_id, '_pc_minimum_quantity');
				delete_post_meta($product_id, '_pc_maximum_quantity');
				delete_post_meta($product_id, '_pc_minimum_price');
				delete_post_meta($product_id, '_pc_product_price_ranges');
				delete_post_meta($product_id, '_pc_measurement_type');
				// set product to normal
				// wp_set_object_terms( $product_id, null, 'product_type' );
			}

		}
		wp_die();
	}

	/**
	 * Module constant for price calculator
	 *
	 */
	public function module_constant() {

		if (!defined('PC_PCALCULATOR_INVOICES_URL')) {
			define('PC_PCALCULATOR_INVOICES_URL', plugin_dir_url(__FILE__));
		}

		if (!defined('PC_PCALCULATOR_INVOICES_BASENAME')) {
			define('PC_PCALCULATOR_INVOICES_BASENAME', plugin_basename(__FILE__));
		}

		if (!defined('PC_PCALCULATOR_INVOICES_DIR')) {
			define('PC_PCALCULATOR_INVOICES_DIR', plugin_dir_path(__FILE__));
		}
		if (!defined('PC_PCALCULATOR_TEMPLATE_PATH')) {
			define('PC_PCALCULATOR_TEMPLATE_PATH', PC_PCALCULATOR_INVOICES_DIR . 'templates');
		}

		if (!defined('PC_PCALCULATOR_VERSION')) {
			$pc_plugin_data = get_file_data(
				__FILE__,
				array(
					'Version' => 'Version',
				),
				false
			);
			define('PC_PCALCULATOR_VERSION', $pc_plugin_data['Version']);
		}
	}

	/**
	 * Enqueue the styles for plugin
	 *
	 */
	public function main_scripts_sytles_enqueue() {

		wp_enqueue_script('jquery');

		wp_enqueue_script('pc_accounting-js', plugins_url('Scripts/accounting.min.js', __FILE__), false, PC_PCALCULATOR_VERSION);

		wp_enqueue_style('pc_backend-css', plugins_url('/Styles/backend.css', __FILE__), false, PC_PCALCULATOR_VERSION);

		wp_enqueue_style('pc-bootstrap-admin-css', plugins_url('/Styles/pc-bootstrap-replacement.css', __FILE__), false, PC_PCALCULATOR_VERSION);

		wp_enqueue_script('pc-bootstrap-js', plugins_url('Scripts/pc-bootstrap-replacement.js', __FILE__), array( 'jquery' ), PC_PCALCULATOR_VERSION, true);

		wp_enqueue_style('pc-font-awesome-css', plugins_url('/Styles/font-awesome.min.css', __FILE__), false, PC_PCALCULATOR_VERSION);

		// if ( function_exists('load_plugin_textdomain') ) {
		//  load_plugin_textdomain( 'advance-pricing-calculator', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
		// }
	}
}
new EXTENDONS_PRICE_CALCULATOR_MAIN();
