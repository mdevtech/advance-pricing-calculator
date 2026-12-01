<?php
if (!defined('ABSPATH')) {
	exit;
}// Exit if accessed directly

// FRONT END PRICE CALCULATOR CLASS
class EXTENDONS_PRICE_CALCULATOR_FRONT extends EXTENDONS_PRICE_CALCULATOR_MAIN {

	// constructor front class
	public function __construct() {

		add_action('wp', array( $this, 'front_scripts_sytles_enqueue' ));
		add_action('woocommerce_single_product_summary', array( $this, 'pc_calling_single_template' ));
		add_action('woocommerce_single_product_summary', array( $this, 'customizing_single_product_summary_hooks' ), 2);
		add_shortcode('pricing_calculator', array( $this, 'pc_calling_single_template' ));
		add_action('pc_before_add_to_cart_button', array( $this, 'pc_calculator_fields_before_add_to_cart' ));

		add_filter('woocommerce_product_tabs', array( $this, 'price_calculater_new_tab' ), 98);

		add_filter('pc_showing_price_after_title', array( $this, 'pc_displaty_product_price' ));

		add_filter('woocommerce_add_cart_item', array( $this, 'add_cart_item' ), 20, 1);

		add_filter('woocommerce_add_cart_item_data', array( $this, 'addProductToCart' ), 10, 2);

		add_filter('woocommerce_get_cart_item_from_session', array( $this, 'get_cart_item_from_session' ), 10, 2);

		add_filter('woocommerce_get_item_data', array( $this, 'getting_car_item_data' ), 10, 2);

		add_filter('woocommerce_cart_item_price', array( $this, 'filter_woocommerce_cart_item_price' ), 10, 3);

		add_action('pc_show_short_description', array( $this, 'pc_showing_product_stock' ), 10);

		add_action('pc_showing_min_price', array( $this, 'pc_showing_min_price_callback' ));

		//add_filter( 'woocommerce_get_price_html', array($this, 'pc_change_product_price_display_shop') );

		add_filter('woocommerce_add_to_cart_validation', array( $this, 'pc_add_to_cart_quantity_validation' ), 10, 5);
		add_action('woocommerce_update_cart_validation', array( $this, 'pc_validate_cart_quantity_on_update' ), 10, 4);
		//  add_filter( 'woocommerce_loop_add_to_cart_link', array($this,'pc_shop_page_add_tocart_text' ));
		add_action('woocommerce_shop_loop_item_title', array( $this, 'pc_show_sale_percentage_loop' ), 25);

		// add_action( 'woocommerce_add_order_item_meta', array( $this, 'pc_add_order_item_meta' ) , 10, 2 );
		add_action('woocommerce_new_order_item', array( $this, 'pc_add_order_item_meta' ), 10, 3);
		add_action('woocommerce_checkout_process', array( $this, 'pc_validate_custom_stock_before_checkout' ));
		add_action('woocommerce_check_cart_items', array( $this, 'pc_validate_zero_calculated_price_in_cart' ));
		add_action('woocommerce_checkout_process', array( $this, 'pc_validate_zero_calculated_price_in_cart' ));
		// for block
		add_action('wp_ajax_pc_check_custom_stock_ajax', array( $this, 'pc_check_custom_stock_ajax' ));
		add_action('wp_ajax_nopriv_pc_check_custom_stock_ajax', array( $this, 'pc_check_custom_stock_ajax' ));

		add_filter('woocommerce_cart_item_quantity', array( $this, 'pc_woocommerce_cart_item_quantity' ), 10, 2);
		add_action('pc_show_desc', array( $this, 'pc_show_desc' ), 10, 2);
		add_action('pc_show_title', array( $this, 'pc_show_title' ), 10);
		add_action('woocommerce_payment_complete', array( $this, 'pc_reduce_custom_stock_on_payment_complete' ));
		add_action('woocommerce_order_status_completed', array( $this, 'pc_reduce_custom_stock_on_payment_complete' ));
		add_action('woocommerce_order_status_processing', array( $this, 'pc_reduce_custom_stock_on_payment_complete' ));
		add_action('woocommerce_order_status_on-hold', array( $this, 'pc_reduce_custom_stock_on_payment_complete' ));
		add_action('woocommerce_order_status_pending', array( $this, 'pc_reduce_custom_stock_on_payment_complete' ));
		add_filter('woocommerce_get_price_html', array( $this, 'pc_hide_default_price_html_for_measurement' ), 100, 2);
		add_filter('woocommerce_sale_flash', array( $this, 'pc_hide_sale_flash_for_measurement' ), 100, 2);
		add_filter('woocommerce_format_sale_price', array( $this, 'pc_hide_format_sale_price_for_measurement' ), 100, 3);
	}

	//////////Removing default price from single productg page
	public function customizing_single_product_summary_hooks() {
		global $product;

		if ('price_calculator' == $product->get_type()) {
			?>
			<style type="text/css">
				.woocommerce-product-details__short-description {
					display: none !important;
				}

				.product_title {
					display: none !important
				}

				.wp-block-post-title {
					display: none !important;
				}

				.wp-block-woocommerce-product-price {
					display: none !important;
				}
			</style>
			<?php
			remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10);
			remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20);
			remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
		}
	}

	/**
	 * Showing stock quantity in frontend
	 *
	 */

	public function pc_show_title() {
		global $product;
		echo '<h1 class="product-title">' . esc_html($product->get_name()) . '</h1>';
	}

	public function pc_show_desc() {
		global $product;
		if ($product->get_short_description()) {
			/**
			 * Filters the short description of the product.
			 *
			 * @since 1.0.0
			 * @param string $short_description The product short description.
			 */
			echo '<div class="product-short-description">' . wp_kses_post(apply_filters('woocommerce_short_description', $product->get_short_description())) . '</div>';

			// echo '<div class="product-short-description">' . apply_filters( 'woocommerce_short_description', $product->get_short_description() ) . '</div>';


		}
	}
	public function pc_showing_product_stock() {
		global $product;
		if (!$product) {
			return;
		}
		if ($product->is_type('variable')) {
			return;
		}
		$stock_quantity = get_post_meta($product->get_id(), '_stock', true);
		if ('' === $stock_quantity) {
			return;
		}

		$measurement_type = get_post_meta($product->get_id(), '_pc_measurement_type', true);
		$manage_stock_by_unit = get_post_meta($product->get_id(), '_pc_manage_stock_by_unit_' . $measurement_type . '_meta', true);

		if ('yes' === $manage_stock_by_unit) {
			$measurement_type = get_post_meta($product->get_id(), '_pc_measurement_type', true);
			$unit = get_post_meta($product->get_id(), '_ext_' . $measurement_type . '_unit_meta', true);
			$stock_message = sprintf(
				/* translators: %1$s: stock quantity, %2$s: unit */
				esc_html__('%1$s %2$s left in stock', 'advance-pricing-calculator'),
				esc_html($stock_quantity),
				esc_html($unit)
			);
		} else {
			$stock_message = sprintf(
				/* translators: %s: stock quantity */
				esc_html__('%s left in stock', 'advance-pricing-calculator'),
				esc_html($stock_quantity)
			);
		}

		echo '<p class="pc-stock-message stock in-stock">' . wp_kses_post($stock_message) . '</p>';
	}
	/**
	 * Adding product to cart
	 *
	 */
	public function add_cart_item( $cart_items ) {
		$prduct_id = $cart_items['product_id'];

		$_product = wc_get_product($prduct_id);
		$measurement_type = get_post_meta($prduct_id, '_pc_measurement_type', true);
		$price_meta = get_post_meta($prduct_id, '_ext_' . $measurement_type . '_price_meta', true);
		if ('price_calculator' == $_product->get_type() && 'none' != $measurement_type && !empty($measurement_type) && 'yes' == $price_meta) {

			// -----------------------------------------------------//
			// --------------If its boxtiles product----------------//
			// -----------------------------------------------------//
			if (isset($cart_items['pc_product_type']) && 'pc_boxtiles_product' == $cart_items['pc_product_type']) {

				// getting the product information if its box tile  
				$box_area = get_post_meta($prduct_id, '_ext_boxtiles_totalarea_covered', true);
				$per_sqft = get_post_meta($prduct_id, '_ext_boxtiles_persqft', true);
				// calculating the box price
				$totalBoxPrice = $box_area * $per_sqft;

				// returning the price
				$cart_items['data']->set_price($totalBoxPrice * $cart_items['pc_quantity_needed']);

				return $cart_items;
			}

			// Price is rebuilt on the server from the entered measurements; the browser value is never trusted.
			$server_quantity = APC_Price_Engine::simple_quantity($prduct_id, $measurement_type, $cart_items);
			if ('weight' == $measurement_type || 'area' == $measurement_type || 'length' == $measurement_type || 'volume' == $measurement_type || 'incremental_length' == $measurement_type) {
				$cart_items['pc_converted_value'] = $server_quantity;
				$product_quantity_required = ( null === $server_quantity ) ? 0 : $server_quantity * APC_Price_Engine::simple_unit_price($prduct_id, $server_quantity);
				$cart_items['get_price'] = $product_quantity_required;
			} else {

				$product_quantity_required = $server_quantity;
				$cart_items['pc_quantity_needed'] = $server_quantity;
			}
			$product_quantity_required = floatval($product_quantity_required);

			$ranges_table = get_post_meta($prduct_id, '_pc_product_price_ranges', true);
			$minimum_price = get_post_meta($prduct_id, '_pc_minimum_price', true);
			$minimum_price = floatval($minimum_price);

			$flag = 0;

			if ('weight' == $measurement_type || 'area' == $measurement_type || 'length' == $measurement_type || 'volume' == $measurement_type || 'incremental_length' == $measurement_type) {

				if ($ranges_table) {

					foreach ($ranges_table as $ranges) {

						if ($product_quantity_required >= $ranges['start_rang'] && $product_quantity_required <= $ranges['end_rang']) {

							if ('' != $ranges['sale_price_per_unit']) {

								$pc_price = $product_quantity_required;

								$flag = 1;

							} else {

								$pc_price = $product_quantity_required;

								$flag = 1;
							}
						}
					}
				}

			} elseif ($ranges_table) {


				foreach ($ranges_table as $ranges) {

					if ($product_quantity_required >= $ranges['start_rang'] && $product_quantity_required <= $ranges['end_rang']) {

						if ('' != $ranges['sale_price_per_unit']) {

							$pc_price = $product_quantity_required * floatval($ranges['sale_price_per_unit']);

							$flag = 1;

						} else {

							$pc_price = $product_quantity_required * floatval($ranges['price_per_unit']);

							$flag = 1;
						}
					}
				}
			}
			if (1 == $flag) {

				$cart_items['data']->set_price($pc_price);

			} elseif ('weight' == $measurement_type || 'area' == $measurement_type || 'length' == $measurement_type || 'volume' == $measurement_type || 'incremental_length' == $measurement_type) {

				// if(isset($minimum_price) && !empty($minimum_price)){
				$cart_items['data']->set_price($product_quantity_required);
				// }
				// else{

				// $cart_items['data']->set_price($product_quantity_required); 
				// }


			} elseif (isset($minimum_price) && !empty($minimum_price)) {
				$cart_items['data']->set_price($product_quantity_required * $minimum_price);

			} else {

				$cart_items['data']->set_price($product_quantity_required);


			}

			// Ensure regular price matches the calculated price to prevent unwanted "sale" display in Block Cart
			$cart_items['data']->set_regular_price($cart_items['data']->get_price());
			$cart_items['data']->set_sale_price('');

			return $cart_items;
		}

		return $cart_items;
	}
	/**
	 * Sending request variables to cart
	 *
	 */
	public function addProductToCart( $cart_item_data, $product_id ) {

		$_product = wc_get_product($product_id);


		if ($_product->is_type('variable')) {
			$mearurement_type = get_post_meta($product_id, '_pc_measurement_type', true);
			//phpcs:disable  WordPress.Security.NonceVerification.Recommended
			if (( !empty($measurement_type) && 'none' !== $measurement_type && isset($_REQUEST['pcv_quantity_needed']) ) || isset($_REQUEST['pcv_product_type'])) {
				// simple products
				$cart_item_data['pcv_product_type'] = filter_var(wp_unslash($_REQUEST['pcv_product_type'] ?? ''));
				if (isset($_REQUEST['get_mm'])) {
					$cart_item_data['pc_converted_value'] = filter_var(wp_unslash($_REQUEST['get_mm'] ?? ''));
				}
				$cart_item_data['pcv_quantity_needed'] = filter_var(wp_unslash($_REQUEST['pcv_quantity_needed']));
				$cart_item_data['new_variation_price'] = filter_var(wp_unslash($_REQUEST['new_variation_price'] ?? ''));

				$price = floatval(filter_var(wp_unslash($_REQUEST['pcv_quantity_needed'])));
				if (isset($_REQUEST['var_length_fractional_quantity']) && '' !== $_REQUEST['var_length_fractional_quantity']) {
					$price += floatval($_REQUEST['var_length_fractional_quantity']);
					$cart_item_data['pcv_quantity_needed'] = $price;
				}
				if (isset($_REQUEST['var_area_fractional_quantity']) && '' !== $_REQUEST['var_area_fractional_quantity']) {
					$price += floatval($_REQUEST['var_area_fractional_quantity']);
					$cart_item_data['pcv_quantity_needed'] = $price;
				}
				// $cart_item_data[ 'pcv_quantity_needed' ] = filter_var(wp_unslash($_REQUEST['pcv_quantity_needed']??''));

				if (isset($_REQUEST['get_price'])) {
					$cart_item_data['get_price'] = filter_var(wp_unslash($_REQUEST['get_price']));
				}
				// area length into width
				if (isset($_REQUEST['vlength_qty_area']) && '' != $_REQUEST['vlength_qty_area']) {
					$length_val = floatval($_REQUEST['vlength_qty_area']);
					if (isset($_REQUEST['double_length_fractional_quantity']) && '' !== $_REQUEST['double_length_fractional_quantity']) {
						$length_val += floatval($_REQUEST['double_length_fractional_quantity']);
					}
					$cart_item_data['vlength_measurement'] = $length_val;
				}
				if (isset($_REQUEST['vwidth_qty_area']) && '' != $_REQUEST['vwidth_qty_area']) {
					$width_val = floatval($_REQUEST['vwidth_qty_area']);
					if (isset($_REQUEST['double_width_fractional_quantity']) && '' !== $_REQUEST['double_width_fractional_quantity']) {
						$width_val += floatval($_REQUEST['double_width_fractional_quantity']);
					}
					$cart_item_data['vwidth_measurement'] = $width_val;
				}

				// for volume advanced
				if (isset($_REQUEST['vlength_qty_vol']) && '' != $_REQUEST['vlength_qty_vol']) {
					$cart_item_data['vvlength_measurement'] = filter_var(wp_unslash($_REQUEST['vlength_qty_vol']));
				}
				if (isset($_REQUEST['vwidth_qty_vol']) && '' != $_REQUEST['vwidth_qty_vol']) {
					$cart_item_data['vvwidth_measurement'] = filter_var(wp_unslash($_REQUEST['vwidth_qty_vol']));
				}
				if (isset($_REQUEST['vheight_qty_vol']) && '' != $_REQUEST['vheight_qty_vol']) {
					$height_val = floatval($_REQUEST['vheight_qty_vol']);
					if (isset($_REQUEST['triple_height_fractional_quantity']) && '' !== $_REQUEST['triple_height_fractional_quantity']) {
						$height_val += floatval($_REQUEST['triple_height_fractional_quantity']);
					}
					$cart_item_data['vvheight_measurement'] = $height_val;
				}
				return $cart_item_data;
			}

		} elseif ('price_calculator' == $_product->get_type() && isset($_REQUEST['get_price']) || isset($_REQUEST['pc_quantity_needed']) || isset($_REQUEST['pc_product_type'])) {


			$get_price = '';
			$pc_quantity_needed = '';
			if (isset($_REQUEST['get_price'])) {
				$get_price = filter_var(wp_unslash($_REQUEST['get_price']));
			}

			// if (isset($_REQUEST['pc_quantity_needed'])) {
			//  $pc_quantity_needed = filter_var(wp_unslash($_REQUEST['pc_quantity_needed']));
			// }
			if (isset($_REQUEST['pc_quantity_needed'])) {
				$pc_quantity_needed = floatval($_REQUEST['pc_quantity_needed']);
				if (isset($_REQUEST['get_mm'])) {
					$pc_converted_value = floatval($_REQUEST['get_mm']);
				} else {
					$pc_converted_value = '';
				}
				if (isset($_REQUEST['length_fractional_quantity']) && '' !== $_REQUEST['length_fractional_quantity']) {
					$pc_quantity_needed += floatval($_REQUEST['length_fractional_quantity']);
				}
				if (isset($_REQUEST['area_fractional_quantity']) && '' !== $_REQUEST['area_fractional_quantity']) {
					$pc_quantity_needed += floatval($_REQUEST['area_fractional_quantity']);
				}
			}

			$cart_item_data['pc_product_type'] = isset($_REQUEST['pc_product_type']) ? sanitize_text_field(wp_unslash($_REQUEST['pc_product_type'])) : '';

			$cart_item_data['pc_quantity_needed'] = $pc_quantity_needed;
			$cart_item_data['pc_converted_value'] = $pc_converted_value;
			$cart_item_data['get_price'] = $get_price;

			// for area length into width
			if (isset($_REQUEST['length_qty_area']) && '' != $_REQUEST['length_qty_area']) {
				$length_val = floatval($_REQUEST['length_qty_area']);
				if (isset($_REQUEST['lw_length_fractional_quantity']) && '' !== $_REQUEST['lw_length_fractional_quantity']) {
					$length_val += floatval($_REQUEST['lw_length_fractional_quantity']);
				}
				$cart_item_data['length_measurement'] = $length_val;
			}
			if (isset($_REQUEST['width_qty_area']) && '' != $_REQUEST['width_qty_area']) {
				$width_val = floatval($_REQUEST['width_qty_area']);
				if (isset($_REQUEST['lw_width_fractional_quantity']) && '' !== $_REQUEST['lw_width_fractional_quantity']) {
					$width_val += floatval($_REQUEST['lw_width_fractional_quantity']);
				}
				$cart_item_data['width_measurement'] = $width_val;
			}

			// for roomwalls
			if (isset($_REQUEST['length_qty_wall']) && '' != $_REQUEST['length_qty_wall']) {
				$length_val = floatval($_REQUEST['length_qty_wall']);
				if (isset($_REQUEST['wall_length_fractional_quantity']) && '' !== $_REQUEST['wall_length_fractional_quantity']) {
					$length_val += floatval($_REQUEST['wall_length_fractional_quantity']);
				}
				$cart_item_data['wlength_measurement'] = $length_val;
			}
			if (isset($_REQUEST['width_qty_wall']) && '' != $_REQUEST['width_qty_wall']) {
				$width_val = floatval($_REQUEST['width_qty_wall']);
				if (isset($_REQUEST['wall_width_fractional_quantity']) && '' !== $_REQUEST['wall_width_fractional_quantity']) {
					$width_val += floatval($_REQUEST['wall_width_fractional_quantity']);
				}
				$cart_item_data['wwidth_measurement'] = $width_val;
			}

			// for volume advanced
			if (isset($_REQUEST['length_qty_vol']) && '' != $_REQUEST['length_qty_vol']) {
				$cart_item_data['vlength_measurement'] = filter_var(wp_unslash($_REQUEST['length_qty_vol']));
			}
			if (isset($_REQUEST['width_qty_vol']) && '' != $_REQUEST['width_qty_vol']) {
				$cart_item_data['vwidth_measurement'] = filter_var(wp_unslash($_REQUEST['width_qty_vol']));
			}
			if (isset($_REQUEST['height_qty_vol']) && '' != $_REQUEST['height_qty_vol']) {
				$height_val = floatval($_REQUEST['height_qty_vol']);
				if (isset($_REQUEST['vol_height_fractional_quantity']) && '' !== $_REQUEST['vol_height_fractional_quantity']) {
					$height_val += floatval($_REQUEST['vol_height_fractional_quantity']);
				}
				$cart_item_data['vheight_measurement'] = $height_val;
			}

			$cart_item_data['unique_key'] = md5(microtime() . wp_rand());

			return $cart_item_data;

		}
		return $cart_item_data;
	}

	/**
	 * Displaying and holding the product in session
	 *
	 */
	public function get_cart_item_from_session( $cart_items, $values ) {

		$cart_items = $this->add_cart_item($cart_items);

		return $cart_items;
	}

	/**
	 * Getting cart item data for price calculator
	 *
	 */
	public function getting_car_item_data( $cart_data, $carti = null ) {


		$custom_items = array();

		if (!empty($cart_data)) {

			$custom_items = $cart_data;
		}
		// weight base measurement
		if (isset($carti['pc_product_type']) && 'pc_weight_product' == $carti['pc_product_type']) {
			// getting weight unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_weight_unit_meta', true);
			// adding weight unit meta

			$custom_items[] = array(
				// Translators: %s is the weight unit (e.g kg, g)
				'name' => sprintf(__('Required Weight in %s', 'advance-pricing-calculator'), $asked_unit),
				'value' => $carti['pc_quantity_needed'] . ' ' . $asked_unit,
			);
		}
		// area base measurement
		if (isset($carti['pc_product_type']) && 'pc_area_product' == $carti['pc_product_type']) {
			// getting area unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_area_unit_meta', true);
			// adding area unit meta

			$custom_items[] = array(
				// Translators: %s is the area unit (e.g cm , m)
				'name' => sprintf(__('Required Area in %s', 'advance-pricing-calculator'), $asked_unit),
				'value' => $carti['pc_quantity_needed'] . ' ' . $asked_unit,
			);
		}
		// length base measurement
		if (isset($carti['pc_product_type']) && 'pc_length_product' == $carti['pc_product_type']) {
			// getting length unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_length_unit_meta', true);
			// adding length unit meta

			$custom_items[] = array(
				// Translators: %s is the length unit (e.g meter, square meter)
				'name' => sprintf(__('Required Length in %s', 'advance-pricing-calculator'), $asked_unit),
				'value' => $carti['pc_quantity_needed'] . ' ' . $asked_unit,
			);
		}

		// incremental length base measurement
		if (isset($carti['pc_product_type']) && 'pc_incremental_length_product' == $carti['pc_product_type']) {
			// getting length unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_incremental_length_unit_meta', true);
			// adding length unit meta

			$custom_items[] = array(
				// Translators: %s is the Incremental length unit (e.g meter , square meter)
				'name' => sprintf(__('Required Incremental Length in %s', 'advance-pricing-calculator'), $asked_unit),
				'value' => $carti['pc_quantity_needed'] . ' ' . $asked_unit,
			);
		}

		// volume base measurement
		if (isset($carti['pc_product_type']) && 'pc_volume_product' == $carti['pc_product_type']) {
			// getting volume unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_volume_unit_meta', true);
			// adding volume unit meta

			$custom_items[] = array(
				// Translators: %s is the volume unit (e.g. cubic meters, liters)
				'name' => sprintf(__('Required Volume in %s', 'advance-pricing-calculator'), $asked_unit),
				'value' => $carti['pc_quantity_needed'] . ' ' . $asked_unit,
			);
		}
		// boxtiles measurment
		if (isset($carti['pc_product_type']) && 'pc_boxtiles_product' == $carti['pc_product_type']) {
			// getting weight unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_boxtiles_unit_meta', true);
			// adding weight unit meta

			$custom_items[] = array(
				'name' => __('Total Box', 'advance-pricing-calculator'),
				'value' => $carti['pc_quantity_needed'],
			);
		}
		// area length/width measurment
		if (isset($carti['pc_product_type']) && 'pc_area_lw_product' == $carti['pc_product_type']) {
			// getting weight unit   _ext_area_lw_unit_meta
			$asked_unit = get_post_meta($carti['product_id'], '_ext_area_lw_unit_meta', true);
			$area_length = get_post_meta($carti['product_id'], '_ext_area_lw_length_unit_meta', true);
			$area_width = get_post_meta($carti['product_id'], '_ext_area_lw_width_unit_meta', true);

			// Area Length Required
			$custom_items[] = array(
				'name' => __('Area Length', 'advance-pricing-calculator'),
				'value' => $carti['length_measurement'] . ' ' . $area_length,
			);
			// Area Width Required
			$custom_items[] = array(
				'name' => __('Area Width', 'advance-pricing-calculator'),
				'value' => $carti['width_measurement'] . ' ' . $area_width,
			);

			// Total area of boxtiles
			$custom_items[] = array(
				'name' => __('Total Area', 'advance-pricing-calculator'),
				'value' => $carti['pc_quantity_needed'] . ' ' . $asked_unit,
			);

		}
		// room walls measurment
		if (isset($carti['pc_product_type']) && 'pc_wall_product' == $carti['pc_product_type']) {
			// getting weight unit   _ext_area_lw_unit_meta
			$asked_unit = get_post_meta($carti['product_id'], '_ext_wall_unit_meta', true);
			$warea_length = get_post_meta($carti['product_id'], '_ext_wall_length_unit_meta', true);
			$warea_width = get_post_meta($carti['product_id'], '_ext_wall_width_unit_meta', true);

			// Area Length Required
			$custom_items[] = array(
				'name' => __('Area Length', 'advance-pricing-calculator'),
				'value' => $carti['wlength_measurement'] . ' ' . $warea_length,
			);
			// Area Width Required
			$custom_items[] = array(
				'name' => __('Area Width', 'advance-pricing-calculator'),
				'value' => $carti['wwidth_measurement'] . ' ' . $warea_width,
			);

			// Total area of boxtiles
			$custom_items[] = array(
				'name' => __('Total Area', 'advance-pricing-calculator'),
				'value' => $carti['pc_quantity_needed'] . ' ' . $asked_unit,
			);

		}
		// volume advanced measurment
		if (isset($carti['pc_product_type']) && 'pc_volumeadv_product' == $carti['pc_product_type']) {
			// getting weight unit   _ext_area_lw_unit_meta
			$asked_unit = get_post_meta($carti['product_id'], '_ext_volumeadv_unit_meta', true);
			$varea_length = get_post_meta($carti['product_id'], '_ext_volumeadv_length_unit_meta', true);
			$varea_width = get_post_meta($carti['product_id'], '_ext_volumeadv_width_unit_meta', true);
			$varea_height = get_post_meta($carti['product_id'], '_ext_volumeadv_height_unit_meta', true);

			// Area Length Required
			$custom_items[] = array(
				'name' => __('Volume Length', 'advance-pricing-calculator'),
				'value' => $carti['vlength_measurement'] . ' ' . $varea_length,
			);
			// Area Width Required
			$custom_items[] = array(
				'name' => __('Volume Width', 'advance-pricing-calculator'),
				'value' => $carti['vwidth_measurement'] . ' ' . $varea_width,
			);
			// Area height Required
			$custom_items[] = array(
				'name' => __('Volume height', 'advance-pricing-calculator'),
				'value' => $carti['vheight_measurement'] . ' ' . $varea_height,
			);

			// Total area of boxtiles
			$custom_items[] = array(
				'name' => __('Total Area', 'advance-pricing-calculator'),
				'value' => $carti['pc_quantity_needed'] . ' ' . $asked_unit,
			);

		}

		return $custom_items;
	}


	/**
	 * Setting price in price calculator in cart
	 *
	 */
	public function filter_woocommerce_cart_item_price( $sale_item_price, $cart_item, $cart_item_key ) {

		$product_id = $cart_item['product_id'];

		$_product = wc_get_product($product_id);

		$ranges_table = get_post_meta($product_id, '_pc_product_price_ranges', true);
		$minimum_price = get_post_meta($product_id, '_pc_minimum_price', true);
		$minimum_price = floatval($minimum_price);
		$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);
		$price_meta = get_post_meta($product_id, '_ext_' . $measurement_type . '_price_meta', true);
		if ('price_calculator' == $_product->get_type() && 'none' != $measurement_type && !empty($measurement_type) && 'yes' == $price_meta) {

			// -----------------------------------------------------//
			// --------------If its boxtiles product----------------//
			// -----------------------------------------------------//
			if (isset($cart_item['pc_product_type']) && 'pc_boxtiles_product' == $cart_item['pc_product_type']) {

				// getting the product information if its box tile  
				$box_area = get_post_meta($product_id, '_ext_boxtiles_totalarea_covered', true);
				$per_sqft = get_post_meta($product_id, '_ext_boxtiles_persqft', true);
				$sale_item_price = wc_price(apply_filters('apc_convert_price', (float) $box_area * (float) $per_sqft)); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- See Include/modules/class-apc-compat.php.

				return $sale_item_price;
			}

			// rest of all product goes as it is
			// $weight_needed = $cart_item['pc_quantity_needed'];
			$weight_needed = $cart_item['pc_converted_value'];


			$flag = 0;

			$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);

			if (
				'weight' == $measurement_type || 'area' == $measurement_type || 'length' == $measurement_type || 'volume' == $measurement_type || 'area_lw' == $measurement_type
				|| 'incremental_length' == $measurement_type
			) {

				if ($ranges_table) {
					foreach ($ranges_table as $ranges) {
						if ($weight_needed >= $ranges['start_rang'] && $weight_needed <= $ranges['end_rang']) {

							if ('' != $ranges['sale_price_per_unit']) {

								$sale_item_price = $ranges['sale_price_per_unit'];

								$flag = 1;

							} else {

								$sale_item_price = $ranges['price_per_unit'];

								$flag = 1;
							}
						}
					}
				}

			} elseif ($ranges_table) {

				foreach ($ranges_table as $ranges) {
					if ($weight_needed >= $ranges['start_rang'] && $weight_needed <= $ranges['end_rang']) {

						if ('' != $ranges['sale_price_per_unit']) {

							if (isset($minimum_price) && !empty($minimum_price)) {


								$sale_item_price = floatval($ranges['sale_price_per_unit']) * $minimum_price;
							} else {
								$sale_item_price = floatval($ranges['sale_price_per_unit']);

							}

							$flag = 1;

						} else {
							if (isset($minimum_price) && !empty($minimum_price)) {


								$sale_item_price = floatval($ranges['price_per_unit']) * $minimum_price;
							} else {
								$sale_item_price = floatval($ranges['price_per_unit']);

							}

							$flag = 1;
						}
					}
				}

			}


			if (1 == $flag) {

				$sale_item_price;

			} else {

				$sale_item_price = $minimum_price;

			}
			return get_woocommerce_currency_symbol() . ' ' . $sale_item_price;

		}
		return $sale_item_price;
	}

	/**
	 * Adding tab for pc product ranges
	 *
	 */
	public function price_calculater_new_tab( $tabs ) {

		global $post, $product;
		$measurement_type = get_post_meta($product->get_id(), '_pc_measurement_type', true);
		$price_meta = get_post_meta($post->ID, '_ext_' . $measurement_type . '_price_meta', true);
		if (( $product->is_type('price_calculator') || $product->is_type('variable') ) && 'yes' == $price_meta) {

			$price_ranges = get_post_meta($post->ID, '_pc_product_price_ranges', true);
			if (empty($price_ranges)) {
				return $tabs;
			}
			if (isset($measurement_type) && 'boxtiles' == $measurement_type) {

				return $tabs;

			} else {

				$tabs['product_question'] = array(
					'title' => __('Pricing Table', 'advance-pricing-calculator'),
					'priority' => 50,
					'callback' => array( $this, 'pc_ragnes_tab_callback' ),
				);
			}


		}

		return $tabs;
	}

	/**
	 * Displaying data in single tab ranges
	 *
	 */
	public function pc_ragnes_tab_callback() {

		global $post;
		// pricing table ranges
		$price_ranges = get_post_meta($post->ID, '_pc_product_price_ranges', true);
		// get measurement type
		$measurement_type = get_post_meta($post->ID, '_pc_measurement_type', true);
		// get measurment unit
		$measurement_unit = get_post_meta($post->ID, '_ext_' . $measurement_type . '_unit_meta', true);
		?>

		<div id="pc_ranges_table">
			<h2>
				<?php echo esc_html__('Product Pricing Table', 'advance-pricing-calculator'); ?>
			</h2>
			<table class="pc-table pc-table-hover">
				<thead>
					<tr>
						<th>
							<?php echo esc_html__('Pricing Range', 'advance-pricing-calculator'); ?>
						</th>
						<th>
							<?php echo esc_html__('Regular Price', 'advance-pricing-calculator'); ?>
						</th>
						<th>
							<?php echo esc_html__('Sale Price', 'advance-pricing-calculator'); ?>
						</th>
					</tr>
				</thead>
				<tbody>
					<?php
					if ($price_ranges) {
						foreach ($price_ranges as $key => $range) {
							?>
							<tr>
								<td>
									<span class="pc-from-torange">
										<?php esc_html__('From', 'advance-pricing-calculator'); ?>
									</span>
									<?php echo filter_var($range['start_rang']) . '-' . filter_var($measurement_unit); ?>

									<?php echo filter_var($range['end_rang']) . '' . filter_var($measurement_unit); ?>
								</td>
								<td>
									<?php if (!empty($range['sale_price_per_unit'])) { ?>
										<del><?php echo filter_var(wc_price(apply_filters('apc_convert_price', $range['price_per_unit']))); ?></del>
									<?php } else { ?>
										<?php echo filter_var(wc_price(apply_filters('apc_convert_price', $range['price_per_unit']))); ?>
									<?php } ?>
								</td>
								<td>
									<?php echo filter_var(wc_price(apply_filters('apc_convert_price', $range['sale_price_per_unit']))); ?>
								</td>
							</tr>
							<?php
						}
					}
					?>
				</tbody>
			</table>
		</div>

		<?php
	}

	/**
	 * Displaying the measurement table for each measurement
	 *
	 */
	public function pc_calculator_fields_before_add_to_cart() {

		global $post, $product;

		// pricing table ranges
		$price_ranges = get_post_meta($post->ID, '_pc_product_price_ranges', true);
		// get measurement type
		$measurement_type = get_post_meta($post->ID, '_pc_measurement_type', true);
		// get measurment unit
		$measurement_unit = get_post_meta($post->ID, '_ext_' . $measurement_type . '_unit_meta', true);

		/*---------------------------------------------*/
		/*-------- Getting product information --------*/
		/*---------------------------------------------*/
		$price_meta = get_post_meta($post->ID, '_ext_' . $measurement_type . '_price_meta', true);
		$label_meta = get_post_meta($post->ID, '_ext_' . $measurement_type . '_label_meta', true);
		$field_meta = get_post_meta($post->ID, '_ext_' . $measurement_type . '_field_meta', true);
		// box by tile lables info
		$length_meta = get_post_meta($post->ID, '_ext_' . $measurement_type . '_length_label_meta', true);
		$width_meta = get_post_meta($post->ID, '_ext_' . $measurement_type . '_width_label_meta', true);
		$height_meta = get_post_meta($post->ID, '_ext_' . $measurement_type . '_height_label_meta', true);

		$box_area = get_post_meta($post->ID, '_ext_boxtiles_totalarea_covered', true);
		$unites = get_post_meta($post->ID, '_ext_boxtiles_unit_meta', true);
		$per_sqft = get_post_meta($post->ID, '_ext_boxtiles_persqft', true);
		$length_unit_meta = get_post_meta($post->ID, '_ext_boxtiles_length_unit_meta', true);
		$width_unit_meta = get_post_meta($post->ID, '_ext_boxtiles_width_unit_meta', true);
		//haseeb changed
		$min_qty = get_post_meta($post->ID, '_pc_minimum_quantity', true);
		$max_qty = get_post_meta($post->ID, '_pc_maximum_quantity', true);

		//// label(area(lXW))
		$area_LXW_label = get_post_meta($post->ID, '_ext_area_lw_label_meta', true);
		$area_lxw_pricing_label = get_post_meta($post->ID, '_ext_area_lw_field_meta', true);
		///////// label (volume(LxHxW))
		$volume_LXWXH_label = get_post_meta($post->ID, '_ext_volumeadv_field_meta', true);
		$volume_LXWXH_pricing_label = get_post_meta($post->ID, '_ext_volumeadv_label_meta', true);
		/////////// label(boxtiles)
		$boxtiles_label = get_post_meta($post->ID, '_ext_boxtiles_label_meta', true);
		$boxtiles_pricing_label = get_post_meta($post->ID, '_ext_boxtiles_field_meta', true);
		/////////// label(Walls)    
		$roomwall_label = get_post_meta($post->ID, '_ext_wall_label_meta', true);
		$roomwall_pricing_label = get_post_meta($post->ID, '_ext_wall_field_meta', true);
		/////////label(weight)
		$weight_pricing_label = get_post_meta($post->ID, '_ext_weight_label_meta', true);
		/////////label(area)
		$area_pricing_label = get_post_meta($post->ID, '_ext_area_label_meta', true);
		/////////label(Length)
		$length_pricing_label = get_post_meta($post->ID, '_ext_length_label_meta', true);
		/////////label(volume)
		$volume_pricing_label = get_post_meta($post->ID, '_ext_volume_label_meta', true);

		/*---------------------------------------------*/
		/*-------- Getting product information --------*/
		/*---------------------------------------------*/

		if ('price_calculator' == $product->get_type() && 'yes' == $price_meta) {
			echo '<input type="hidden" value="' . esc_attr(get_woocommerce_currency_symbol()) . '" id="get_currecny">';

			switch ($measurement_type) {
				case 'weight':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/singletemplates/weight.php';
					break;

				case 'area':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/singletemplates/area.php';
					break;

				case 'length':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/singletemplates/length.php';
					break;

				case 'incremental_length':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/singletemplates/incr-length.php';
					break;

				case 'volume':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/singletemplates/volume.php';
					break;

				case 'boxtiles':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/singletemplates/boxtiles.php';
					break;

				case 'area_lw':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/singletemplates/area-lw.php';
					break;

				case 'wall':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/singletemplates/wall.php';
					break;

				case 'volumeadv':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/singletemplates/volumeadv.php';
					break;
				default:
					echo 'Please Fill all data to display your Price Calculator Product';
					break;

			}
		}
	}

	/**
	 * Showing price in single product page
	 *
	 */
	public function pc_displaty_product_price( $price ) {

		global $product;
		$min_price = get_post_meta($product->get_id(), '_pc_minimum_price', true);
		$price_ranges = get_post_meta($product->get_id(), '_pc_product_price_ranges', true);
		$measurement_type = get_post_meta($product->get_id(), '_pc_measurement_type', true);
		$price_meta = get_post_meta($product->get_id(), '_ext_' . $measurement_type . '_price_meta', true);
		if ('yes' != $price_meta) {
			return $price;
		}
		$pricing_label = get_post_meta($product->get_id(), '_ext_' . $measurement_type . '_label_meta', true);
		if ('area_lw' === $measurement_type || 'wall' === $measurement_type) {
			$pricing_label = get_post_meta($product->get_id(), '_ext_' . $measurement_type . '_field_meta', true);
		}
		if (isset($measurement_type) && 'boxtiles' == $measurement_type) {
			$pricing_label = get_post_meta($product->get_id(), '_ext_' . $measurement_type . '_field_meta', true);
			$persqft = get_post_meta($product->get_id(), '_ext_boxtiles_persqft', true);
			$total_area_cov = get_post_meta($product->get_id(), '_ext_boxtiles_totalarea_covered', true);

			$total_box_price = $persqft * $total_area_cov;

			$price = '<p class="price">
			<ins>' . filter_var(wc_price(apply_filters('apc_convert_price', $total_box_price))) . ' ' . wp_kses_post($pricing_label) . '</ins>
			</p>';
			echo filter_var($price);

		} elseif (!empty($price_ranges)) {

			$i = 0;
			$length = count($price_ranges);
			// echo($linkength);
			$first_val = '';
			$last_val = '';
			// print_r($price_ranges[0]);
			if (!$price_ranges[0]['sale_price_per_unit']) {
				foreach ($price_ranges as $key => $value) {

					if (0 == $i) {
						if (!empty($value['price_per_unit'])) {
							$first_val = $value['price_per_unit'];
						} else {
							$first_val = $value['sale_price_per_unit'];
						}
					} else if ($i == $length - 1) {
						if (empty($value['price_per_unit'])) {
							$last_val = $value['price_per_unit'];
						} else {
							$last_val = $value['sale_price_per_unit'];
						}
					}

					$i++;

					$array[$key] = explode(' , ', trim($value['sale_price_per_unit'], ' , '));
					$array1[$key] = explode(' , ', trim($value['price_per_unit'], ', '));
				}

				$string = array_merge($array, $array1);
				$string = wp_json_encode($string);
				$string = str_replace(array( '[[', ']]' ), '', $string);
				$string = str_ireplace('"', '', $string);
				$string = str_replace(array( '[', ']' ), '', $string);
				$res = explode(',', trim($string, ','));
				$res = array_filter($res);
				$min = min($res);
				$price = '<p class="price">
					<ins>' . filter_var(wc_price(apply_filters('apc_convert_price', $min))) . ' ' . wp_kses_post($pricing_label) . '
					</p>';
				echo filter_var($price);
			} else {
				foreach ($price_ranges as $key => $value) {

					$array[$key] = explode(',', trim($value['sale_price_per_unit'], ','));
					$array1[$key] = explode(',', trim($value['price_per_unit'], ','));
					if (0 == $i) {
						if (!empty($value['price_per_unit'])) {
							$first_val = $array;

						} else {
							$first_val = $array;
						}
					}
					if ($i == $length - 1) {
						if (!empty($value['price_per_unit'])) {
							$last_val = $array1;


						} else {
							$last_val = $array1;
						}
					}
					$i++;


				}

				$string = array_merge($array, $array1);
				$string = wp_json_encode($string);
				$string = str_replace(array( '[[', ']]' ), '', $string);
				$string = str_ireplace('"', '', $string);
				$string = str_replace(array( '[', ']' ), '', $string);
				$res = explode(',', trim($string, ','));
				$res = array_filter($res);
				$max = max($res);
				$min = min($res);
				// $price = '<p class="price">';
				// if ($max!=$min) {

				//  // If both min and max are set, display both with regular price crossed out
				//  $price .= '<del>' . filter_var(wc_price($max)) . '</del> <ins>' . filter_var(wc_price($min)) . '   ' . wp_kses_post($pricing_label) . '</ins>';
				// } elseif ($max) {
				//  // If only max is set, display only the regular price
				//  $price .= '<ins>' . filter_var(wc_price($max)) . '   ' . wp_kses_post($pricing_label) . '</ins>';
				// } elseif ($min) {
				//  // If only min is set, display only the sale price
				//  $price .= '<ins>' . filter_var(wc_price($min)) . '   ' . wp_kses_post($pricing_label) . '</ins>';
				// } else {
				//  // If neither min nor max is set, display nothing
				//  $price .= '';
				// }
				// $price .= '</p>';
				// echo filter_var($price); 

				$price = '<p class="price">
					<ins>' . filter_var(wc_price(apply_filters('apc_convert_price', $min_price))) . ' ' . wp_kses_post($pricing_label) . '</ins>
					</p>';
				echo filter_var($price);
			}
		} else if (!empty($min_price)) {
			$min_price = $min_price;
			$price = '<p class="price">
					<ins>' . filter_var(wc_price(apply_filters('apc_convert_price', $min_price))) . ' ' . wp_kses_post($pricing_label) . '</ins>
					</p>';
			echo filter_var($price);
		}
	}

	/**
	 * Displaying minimum price in single template
	 *
	 */
	public function pc_showing_min_price_callback() {
		// Removed to hide minimum price correctly.
	}

	/**
	 * Setting single page tempalte for pc
	 *
	 */
	public function pc_calling_single_template() {

		global $product;
		if (is_admin() || wp_doing_ajax() || ( defined('REST_REQUEST') && REST_REQUEST ) || !is_product()) {
			return '';
		}
		if ('price_calculator' == $product->get_type()) {

			wc_get_template('single-product/add-to-cart/pc-calculator-product.php', array(), '', PC_PCALCULATOR_TEMPLATE_PATH . '/');
		}
	}

	/**
	 * Displaying price on archive page
	 *
	 */
	public function pc_change_product_price_display_shop( $price ) {

		global $product;
		$price = '';
		$_product = wc_get_product($product->get_id());

		if ('price_calculator' == $product->get_type()) {

			if (is_shop()) {

				// if product type is box tiles
				$measurement_type = get_post_meta($product->get_id(), '_pc_measurement_type', true);

				if (isset($measurement_type) && 'boxtiles' == $measurement_type) {

					$box_area = get_post_meta($product->get_id(), '_ext_boxtiles_totalarea_covered', true);
					$per_sqft = get_post_meta($product->get_id(), '_ext_boxtiles_persqft', true);
					$pricing_label = get_post_meta($product->get_id(), '_ext_' . $measurement_type . '_field_meta', true);

					$price = wc_price(apply_filters('apc_convert_price', (float) $box_area * (float) $per_sqft)) . ' ' . $pricing_label;

					return $price;

				} else {

					$price_ranges = get_post_meta($product->get_id(), '_pc_product_price_ranges', true);

					if (!empty($price_ranges)) {

						$i = 0;

						$length = count($price_ranges);


						$first_val = '';
						$last_val = '';

						foreach ($price_ranges as $key => $value) {

							if (0 == $i) {
								if (!empty($value['price_per_unit'] && !empty($value['sale_price_per_unit']))) {

									$first_val = $value['price_per_unit'];
									$last_val = $value['sale_price_per_unit'];
								} elseif (empty($value['price_per_unit'])) {

									$first_val = $value['price_per_unit'];

								} else {
									$first_val = $value['sale_price_per_unit'];
								}

							} else if ($i == $length - 1) {
								if (!empty($value['price_per_unit'] && !empty($value['sale_price_per_unit']))) {

									$first_val = $value['price_per_unit'];
									$last_val = $value['sale_price_per_unit'];
								} elseif (empty($value['price_per_unit'])) {

									$last_val = $value['price_per_unit'];
								} else {
									$last_val = $value['sale_price_per_unit'];

								}

							}

							$i++;
						}

						$price .= wc_price(apply_filters('apc_convert_price', $first_val)) . ' - ' . wc_price(apply_filters('apc_convert_price', $last_val));
						return $price;

					} else {

						$price = wc_price(apply_filters('apc_convert_price', get_post_meta($product->get_id(), '_pc_minimum_price', true)));

						return $price;

					}

				}

			}
		}

		return $price;
	}

	/**
	 * Enqueue the front style scripts and styles
	 *
	 */
	public function front_scripts_sytles_enqueue() {
		if (is_product()) {
			$is_product = true;
		} else {
			$is_product = false;
		}
		$currency = get_woocommerce_currency();

		wp_enqueue_script('jquery');

		wp_enqueue_style('pc_frontend-css', plugins_url('Styles/frontend.css', __FILE__), false, PC_PCALCULATOR_VERSION);

		wp_enqueue_script('pc-frontend-js', plugins_url('Scripts/front-end.js', __FILE__), false, PC_PCALCULATOR_VERSION);

		wp_localize_script(
			'pc-frontend-js',
			'pc_var_arguments',
			array(
				'woopb_nonce' => wp_create_nonce('ext_mix_nonce_action'),
				'ajax_url' => admin_url('admin-ajax.php'),
				'curr_pos' => get_option('woocommerce_currency_pos'),
				'curr_string' => get_woocommerce_currency_symbol($currency),
				'pc_decimal' => wc_get_price_decimals(),
				'pc_thou_sep' => wc_get_price_thousand_separator(),
				'pc_decimal_sep' => wc_get_price_decimal_separator(),
				'is_product' => $is_product,
			)
		);
	}

	/**
	 * Whether measurement pricing is active for a product.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	protected function pc_is_measurement_pricing_enabled( $product_id ) {
		$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);
		if (empty($measurement_type) || 'none' === $measurement_type) {
			return false;
		}

		$price_meta = get_post_meta($product_id, '_ext_' . $measurement_type . '_price_meta', true);
		return ( 'yes' === $price_meta );
	}

	/**
	 * Resolve submitted calculated price for Measurement products.
	 * Returns null when this request should not be price-gated (keeps old flows intact).
	 *
	 * @param int $product_id Product ID.
	 * @return float|null
	 */
	protected function pc_resolve_submitted_calculated_price( $product_id ) {
		if (!$this->pc_is_measurement_pricing_enabled($product_id)) {
			return null;
		}

		//phpcs:disable WordPress.Security.NonceVerification.Recommended
		$has_calculator_request = (
			isset($_REQUEST['get_price'])
			|| isset($_REQUEST['total_amount'])
			|| isset($_REQUEST['pc_quantity_needed'])
			|| isset($_REQUEST['pc_product_type'])
		);
		//phpcs:enable WordPress.Security.NonceVerification.Recommended

		if (!$has_calculator_request) {
			return null;
		}

		$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);
		$get_price_types = array( 'weight', 'area', 'length', 'volume', 'incremental_length' );

		if (in_array($measurement_type, $get_price_types, true)) {
			if (!isset($_REQUEST['get_price'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return 0.0;
			}
			$raw_price = wc_clean(wp_unslash($_REQUEST['get_price'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ('' === $raw_price) {
				return 0.0;
			}
			return (float) $raw_price;
		}

		if ('boxtiles' === $measurement_type) {
			$qty = 0.0;
			if (isset($_REQUEST['pc_quantity_needed'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$qty = (float) wc_clean(wp_unslash($_REQUEST['pc_quantity_needed'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
			if ($qty <= 0) {
				return 0.0;
			}
			$box_area = (float) get_post_meta($product_id, '_ext_boxtiles_totalarea_covered', true);
			$per_sqft = (float) get_post_meta($product_id, '_ext_boxtiles_persqft', true);
			return $box_area * $per_sqft * $qty;
		}

		// area_lw / wall / volumeadv and similar: require calculated amount when field is present.
		if (isset($_REQUEST['total_amount'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$raw_total = wc_clean(wp_unslash($_REQUEST['total_amount'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ('' === $raw_total) {
				return 0.0;
			}
			return (float) $raw_total;
		}

		if (isset($_REQUEST['pc_quantity_needed'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$qty = (float) wc_clean(wp_unslash($_REQUEST['pc_quantity_needed'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ($qty <= 0) {
				return 0.0;
			}
		}

		return null;
	}

	/**
	 * Reject add-to-cart when calculated price is empty or zero.
	 * Scoped to Measurement products only so simple/variable non-calculator stays unchanged.
	 *
	 * @param int $product_id Product ID.
	 * @return bool True when allowed.
	 */
	protected function pc_validate_calculated_price_for_add_to_cart( $product_id ) {
		$calculated_price = $this->pc_resolve_submitted_calculated_price($product_id);
		if (null === $calculated_price) {
			return true;
		}

		/**
		 * Filter whether to reject empty/zero calculated prices.
		 *
		 * @since 1.0.0
		 * @param bool  $reject            Whether to reject.
		 * @param int   $product_id        Product ID.
		 * @param float $calculated_price  Resolved calculated price.
		 */
		$reject_zero = apply_filters('pc_reject_zero_calculated_price', true, $product_id, $calculated_price);
		if (true !== $reject_zero) {
			return true;
		}

		if ($calculated_price <= 0) {
			wc_add_notice(
				__('Please complete the pricing before adding to cart.', 'advance-pricing-calculator'),
				'error'
			);
			return false;
		}

		return true;
	}

	/**
	 * Block cart/checkout when a Measurement line item has a zero/empty calculated price.
	 *
	 * @return void
	 */
	public function pc_validate_zero_calculated_price_in_cart() {
		if (!function_exists('WC') || !WC()->cart) {
			return;
		}

		foreach (WC()->cart->get_cart() as $cart_item) {
			$is_calculator_item = (
				isset($cart_item['pc_quantity_needed'])
				|| isset($cart_item['pc_product_type'])
				|| isset($cart_item['get_price'])
			);
			if (!$is_calculator_item) {
				continue;
			}

			$product_id = isset($cart_item['product_id']) ? absint($cart_item['product_id']) : 0;
			if ($product_id <= 0 || !$this->pc_is_measurement_pricing_enabled($product_id)) {
				continue;
			}

			$line_product = isset($cart_item['data']) ? $cart_item['data'] : null;
			if (!$line_product || !is_object($line_product)) {
				continue;
			}

			$line_price = (float) $line_product->get_price();

			/**
			 * Filter whether to reject empty/zero calculated prices in cart/checkout.
			 *
			 * @since 1.0.0
			 * @param bool       $reject      Whether to reject.
			 * @param int        $product_id  Product ID.
			 * @param float      $line_price  Cart line price.
			 * @param array      $cart_item   Cart item.
			 */
			$reject_zero = apply_filters('pc_reject_zero_calculated_price', true, $product_id, $line_price, $cart_item);
			if (true !== $reject_zero) {
				continue;
			}

			if ($line_price <= 0) {
				wc_add_notice(
					sprintf(
						/* translators: %s: product name */
						__('"%s" has an invalid calculated price. Please re-add the product after completing the pricing.', 'advance-pricing-calculator'),
						$line_product->get_name()
					),
					'error'
				);
			}
		}
	}

	public function pc_add_to_cart_quantity_validation( $passed, $product_id, $quantity ) {
		$product = wc_get_product($product_id);
		if ($product && 'price_calculator' === $product->get_type()) {
			if (!$this->pc_validate_calculated_price_for_add_to_cart($product_id)) {
				return false;
			}
		}
		$_product = wc_get_product($product_id);
		$checkkkk = get_post_meta($_product->get_id(), '_pc_measurement_type', true);

		if (true) {
			// Only run for Price Calculator products
			if ('price_calculator' === $_product->get_type() && isset($_REQUEST['pc_quantity_needed'])) {

				$measurement_type = get_post_meta($_product->get_id(), '_pc_measurement_type', true);
				$manage_stock_by_unit = get_post_meta($_product->get_id(), '_pc_manage_stock_by_unit_' . $measurement_type . '_meta', true);
				if ('yes' !== $manage_stock_by_unit) {
					return $passed;
				}

				$entered_qty = floatval(sanitize_text_field(wp_unslash($_REQUEST['pc_quantity_needed'])));
				$qty_to_add = $quantity * $entered_qty;           // Quantity user is trying to add now
				$product_id = $_product->get_id();
				$current_stock = (float) get_post_meta($product_id, '_stock', true);
				$manage_stock = get_post_meta($product_id, '_manage_stock', true);

				// ————————————————————————————————————————————————
				// STEP 1: Check if this product is ALREADY in cart
				// ————————————————————————————————————————————————
				$already_in_cart_qty = 0.0;

				foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
					// Same product AND has pc_quantity_needed (means it's from the calculator)
					if (
						$cart_item['product_id'] === $product_id &&
						isset($cart_item['pc_quantity_needed'])
					) {
						$already_in_cart_qty += floatval($cart_item['pc_quantity_needed']) * $cart_item['quantity'];
					}
				}

				// Total needed after adding this item
				$total_needed = $qty_to_add + $already_in_cart_qty;

				// ————————————————————————————————————————————————
				// MAIN STOCK CHECK (with cart awareness) – PRIORITY #1
				// ————————————————————————————————————————————————

				if ($already_in_cart_qty > 0 && $total_needed > $current_stock && 'yes' == $manage_stock) {

					wc_add_notice(sprintf(
						/* translators: %1$s: quantity to add , %2$s: current stock ,%3$s: quantity in cart */
						esc_html__('You cannot add %1$s more units. Only %2$s units are in stock and you already have %3$s in your cart.', 'advance-pricing-calculator'),
						( $qty_to_add ),
						( $current_stock ),
						( $already_in_cart_qty )
					), 'error');

					return false;
				}


				if (0 == $already_in_cart_qty && $qty_to_add > $current_stock && 'yes' == $manage_stock) {
					wc_add_notice(sprintf(
						/* translators: %1$s: available units, %2$s: requested units */
						esc_html__('Sorry, only %1$s units are in stock. You requested %2$s units.', 'advance-pricing-calculator'),
						( $current_stock ),
						( $qty_to_add )
					), 'error');

					return false;
				}
			}
		}
		//quantity

		if ('price_calculator' == $_product->get_type() && isset($_REQUEST['get_mm'])) {
			$min_value = get_post_meta($product_id, '_pc_minimum_quantity', true);
			$max_value = get_post_meta($product_id, '_pc_maximum_quantity', true);

			if (empty($min_value)) {
				$min_value = 0;
			}
			if (empty($max_value)) {
				$max_value = INF;
			}
			if (!empty($min_value) && !empty($max_value)) {


				//if ( isset($_REQUEST['get_mm']) && ($_REQUEST['get_mm'] < $min_value || $_REQUEST['get_mm'] > $max_value) ) {
				if (isset($_REQUEST['get_mm']) && ( $quantity < $min_value || $quantity > $max_value )) {

					// wc_add_notice( __( 'Allowed quatity must be between ' . $min_value . ' and ' . $max_value, 'advance-pricing-calculator' ), 'error' );

					/* translators: %1$s: minimum value, %2$s: maximum value */
					wc_add_notice(sprintf(esc_html__('Allowed quantity must be between %1$s and %2$s', 'advance-pricing-calculator'), $min_value, $max_value), 'error');

					$passed = false;

					return $passed;
				}

			} else if (isset($min_value) && !empty($min_value) || isset($_REQUEST['get_mm'])) {

				if ($quantity < $min_value) {

					// wc_add_notice( __( 'You should buy minimum ' . $min_value . ' quantity!', 'advance-pricing-calculator' ), 'error' );
					/* translators: %s: minimum quantity value */

					wc_add_notice(sprintf(esc_html__('You should buy minimum %s quantity!', 'advance-pricing-calculator'), $min_value), 'error');


					$passed = false;

					return $passed;
				}

			} else if (isset($max_value) && !empty($max_value) || isset($_REQUEST['get_mm'])) {
				//phpcs:enable   WordPress.Security.NonceVerification.Recommended  
				if ($quantity > $max_value) {

					// wc_add_notice( __( 'Maximum quantity should not be greater then ' . $max_value, 'advance-pricing-calculator' ), 'error' );

					/* translators: %s: maximum quantity value */
					wc_add_notice(sprintf(esc_html__('Maximum quantity should not be greater than %s', 'advance-pricing-calculator'), $max_value), 'error');

					$passed = false;

					return $passed;
				}

			} else {


				wc_add_notice(__('Price Calculator Product Successfully added in your cart', 'advance-pricing-calculator'), 'success');

				$passed = true;

				return $passed;
			}

			return $passed;
		}


		return $passed;
	}


	/**
	 * Prevent updating cart if total required units exceed stock
	 * Example: Stock = 8 kg, Required Weight = 4 kg → Max allowed quantity = 2
	 */
	public function pc_validate_cart_quantity_on_update( $passed, $cart_item_key, $cart_item, $new_quantity ) {

		$product = $cart_item['data'] ?? null;
		if (!$product) {
			return $passed;
		}

		// Only validate if this item was added via the price calculator
		if (!isset($cart_item['pc_quantity_needed'])) {
			return $passed;
		}

		$measurement_type = get_post_meta($product->get_id(), '_pc_measurement_type', true);
		$manage_stock_by_unit = get_post_meta($product->get_id(), '_pc_manage_stock_by_unit_' . $measurement_type . '_meta', true);
		if ('yes' !== $manage_stock_by_unit) {
			return $passed;
		}

		$required_per_item = floatval($cart_item['pc_quantity_needed']);
		if ($required_per_item <= 0) {
			return $passed;
		}

		$previous_quantity = $cart_item['quantity'];                    // Current qty in cart
		$qty_trying_to_set = max(1, (float) $new_quantity);           // New qty user wants
		$additional_qty = $qty_trying_to_set - $previous_quantity;

		// If not increasing quantity → allow (decrease or same)
		if ($additional_qty <= 0) {
			return $passed;
		}

		// Determine the product that actually manages stock (variation → parent fallback)
		$stock_product = $product;
		if ($product->is_type('variation')) {
			if (!$product->managing_stock()) {
				$parent = wc_get_product($product->get_parent_id());
				if ($parent && $parent->managing_stock()) {
					$stock_product = $parent;
				}
			}
		}

		// Skip if no stock management or backorders allowed
		if (!$stock_product->managing_stock() || $stock_product->backorders_allowed()) {
			return $passed;
		}

		$stock_quantity = (float) $stock_product->get_stock_quantity();

		// Optional: subtract held stock (for pending payments)
		$held_stock = 0;
		if (get_option('woocommerce_hold_stock_minutes') > 0) {
			$held_stock = wc_get_held_stock_quantity($stock_product);
		}
		$available_stock = max(0, $stock_quantity - $held_stock);

		// Get the ID of the stock-managing product (for comparison)
		$managing_id = $stock_product->get_id();

		// === Calculate total CURRENT usage of this stock (including current item's old qty) ===
		$current_total_usage = 0.0;

		foreach (WC()->cart->get_cart() as $key => $item) {
			if (!isset($item['pc_quantity_needed'])) {
				continue;
			}

			$item_product = $item['data'];
			$item_needed = floatval($item['pc_quantity_needed']);

			// Determine if this item uses the same stock source
			$item_stock_product = $item_product;
			if ($item_product->is_type('variation') && !$item_product->managing_stock()) {
				$parent = wc_get_product($item_product->get_parent_id());
				if ($parent && $parent->managing_stock()) {
					$item_stock_product = $parent;
				}
			}

			if ($item_stock_product->get_id() !== $managing_id) {
				continue;
			}

			// Use old qty for the item being updated
			$qty_to_use = ( $key === $cart_item_key ) ? $previous_quantity : $item['quantity'];

			$current_total_usage += $item_needed * $qty_to_use;
		}

		// === Remaining stock after current usage ===
		$remaining_stock = max(0, $available_stock - $current_total_usage);

		// === Additional units needed for this increase ===
		$additional_units_needed = $additional_qty * $required_per_item;

		if ($additional_units_needed > $remaining_stock) {

			$max_additional_qty = floor($remaining_stock / $required_per_item);
			$max_additional_qty = max(0, $max_additional_qty);

			$unit = $this->pc_get_product_unit_label($product->get_id(), $cart_item);
			$product_name = $product->get_name();

			if (0 == $max_additional_qty) {
				if (0 >= $remaining_stock) {
					wc_add_notice(
						sprintf(
							/* translators: %s: product name */
							__('Not enough stock for "%s". No more items can be added — all stock is already allocated.', 'advance-pricing-calculator'),
							$product_name
						),
						'error'
					);
				} else {
					wc_add_notice(
						sprintf(
							/* translators: 1: product name, 2: remaining stock, 3: unit, 4: required per item, 5: unit */
							__('Not enough stock to add more to "%1$s". Only %2$s%3$s remaining — not enough for one additional item (%4$s%5$s needed).', 'advance-pricing-calculator'),
							$product_name,
							number_format_i18n($remaining_stock, 2),
							$unit,
							number_format_i18n($required_per_item, 2),
							$unit
						),
						'error'
					);
				}
			} else {
				wc_add_notice(
					sprintf(
						/* translators: 1: product name, 2: max additional qty */
						_n(
							'Not enough stock for "%1$s". You can only add %2$d more item to this line',
							'Not enough stock for "%1$s". You can only add %2$d more items to this line',
							$max_additional_qty,
							'advance-pricing-calculator'
						),
						$product_name,
						$max_additional_qty
					) . ' — ' .
					sprintf(
						/* translators: 1: needed units, 2: unit, 3: available stock, 4: unit, 5: total stock, 6: unit */
						__('(%1$s%2$s needed, only %3$s%4$s remaining out of %5$s%6$s total stock).', 'advance-pricing-calculator'),
						number_format_i18n($max_additional_qty * $required_per_item, 2),
						$unit,
						number_format_i18n($remaining_stock, 2),
						$unit,
						number_format_i18n($stock_quantity, 2),
						$unit
					),
					'error'
				);
			}

			return false;
		}

		return $passed;
	}


	/**
	 * Display self add to cart button on woocommerce shop page
	 *
	 */
	public function pc_shop_page_add_tocart_text( $link ) {

		global $product;

		$product_id = $product->get_id();


		$_product = wc_get_product($product_id);
		$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);


		if ('price_calculator' == $_product->get_type() && 'none' != $measurement_type && !empty($measurement_type)) {

			$link = '<a href="' . get_permalink() . '"class="button add_to_cart_button pc_calculator_producty">' . esc_html__('Calculate & Buy', 'advance-pricing-calculator') . '</a>';

			return $link;

		} else {

			return $link;
		}
	}

	/**
	 * Showing sale badge if its in sale
	 *
	 */
	// public function pc_show_sale_percentage_loop() {

	//  global $product;
	//  if ($product !== null) {
	//      $prduct_id = $product->get_id();
	//  } else {
	//      $prduct_id = 0; 
	//  }
	//  // $prduct_id = $product->get_id();

	//  $_product = wc_get_product( $prduct_id );

	//  if ('price_calculator' == $_product->get_type()) {

	//      $measurement_type = get_post_meta($product->get_id(), '_pc_measurement_type', true);

	//      if (isset($measurement_type) && 'boxtiles' == $measurement_type) {

	//          $box_area = get_post_meta($prduct_id, '_ext_boxtiles_totalarea_covered', true);
	//          $per_sqft = get_post_meta($prduct_id, '_ext_boxtiles_persqft', true);

	//          $sale_item_price = wc_price($box_area * $per_sqft);

	//          return $sale_item_price;

	//      } else {

	//          $price_ranges = get_post_meta($prduct_id, '_pc_product_price_ranges', true);

	//          $something = 0;
	//          if ($price_ranges) {
	//              foreach ($price_ranges as $key => $value) {

	//                  if (!empty($value['sale_price_per_unit'])) {
	//                      $something = 1;
	//                  } else {
	//                      $something = 0;
	//                  }

	//              } 
	//          }
	//          if (1 == $something ) {

	//              echo'<span class="onsale"> ' . esc_html__( 'Sale!', 'advance-pricing-calculator' ) . '</span>'; 

	//          }
	//      }
	//  }
	// }
	public function pc_show_sale_percentage_loop() {
		global $product;

		if (!$product || !is_object($product)) {
			return;
		}

		$prduct_id = $product->get_id();
		if (!$prduct_id) {
			return;
		}

		$_product = wc_get_product($prduct_id);
		if (!$_product || !is_object($_product)) {
			return;
		}

		if ('price_calculator' !== $_product->get_type()) {
			return;
		}

		$measurement_type = get_post_meta($prduct_id, '_pc_measurement_type', true);

		if ('boxtiles' === $measurement_type) {
			$box_area = get_post_meta($prduct_id, '_ext_boxtiles_totalarea_covered', true);
			$per_sqft = get_post_meta($prduct_id, '_ext_boxtiles_persqft', true);

			if (!empty($box_area) && !empty($per_sqft)) {
				$sale_item_price = wc_price(apply_filters('apc_convert_price', (float) $box_area * (float) $per_sqft)); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- See Include/modules/class-apc-compat.php.
				return $sale_item_price;
			}
		} else {
			$price_ranges = get_post_meta($prduct_id, '_pc_product_price_ranges', true);

			if (!empty($price_ranges) && is_array($price_ranges)) {
				$has_sale_price = false;
				foreach ($price_ranges as $value) {
					if (!empty($value['sale_price_per_unit'])) {
						$has_sale_price = true;
						break;
					}
				}

				// if ($has_sale_price) {
				// echo '<span class="onsale">' . esc_html__('Sale!', 'advance-pricing-calculator') . '</span>';
				// }
			}
		}
	}

	public function pc_validate_custom_stock_before_checkout() {
		foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
			$product = $cart_item['data'];
			$quantity = $cart_item['quantity'];

			// Skip if no custom quantity needed
			if (!isset($cart_item['pc_quantity_needed']) || empty($cart_item['pc_quantity_needed'])) {
				continue;
			}

			$measurement_type = get_post_meta($product->get_id(), '_pc_measurement_type', true);
			$manage_stock_by_unit = get_post_meta($product->get_id(), '_pc_manage_stock_by_unit_' . $measurement_type . '_meta', true);
			if ('yes' !== $manage_stock_by_unit) {
				continue;
			}

			$pc_quantity_needed = floatval($cart_item['pc_quantity_needed']);
			$total_needed = $quantity * $pc_quantity_needed;
			if ($product->managing_stock()) {
				$current_stock = $product->get_stock_quantity();
				if ($current_stock < $total_needed) {
					$product_name = $product->get_name();
					$unit = $this->pc_get_product_unit_label($product->get_id(), $cart_item);
					wc_add_notice(
						sprintf(
							/* translators: %1$s = product name, %2$s = required amount (e.g. 25.00), %3$s = unit (e.g. " kg", " m²", " boxes"), %4$s = available stock (e.g. 18.50) */
							__('Sorry, we don\'t have enough stock for "%1$s". Required: %2$s%3$s, Available: %4$s%5$s.', 'advance-pricing-calculator'),
							$product_name,
							$total_needed,
							$unit,
							$current_stock,
							$unit
						),
						'error'
					);
				}
			}
		}
	}

	/**
	 * Showing stock quantity in frontend
	 *
	 */
	public function pc_add_order_item_meta( $item_id, $item, $order_id ) {
		// Access cart item data from $item->legacy_values (or adjust based on actual structure)
		$cart_item = isset($item->legacy_values) ? $item->legacy_values : (array) $item;

		$quantity = $item->get_quantity();
		if (isset($cart_item['pc_quantity_needed'])) {
			$required_weight = $cart_item['pc_quantity_needed'];

			// For weight
			if (isset($cart_item['pc_product_type']) && 'pc_weight_product' === $cart_item['pc_product_type']) {
				$unites = get_post_meta($cart_item['product_id'], '_ext_weight_unit_meta', true);
				/* translators: %s: units of measurement */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Weight %s', 'advance-pricing-calculator'), $unites), $required_weight . $unites);
				wc_add_order_item_meta($item_id, 'pc_quantity_needed', $required_weight);
			}

			// For area
			if (isset($cart_item['pc_product_type']) && 'pc_area_product' === $cart_item['pc_product_type']) {
				$unites = get_post_meta($cart_item['product_id'], '_ext_area_unit_meta', true);
				/* translators: %s: units of measurement */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Area %s', 'advance-pricing-calculator'), $unites), $required_weight);
				wc_add_order_item_meta($item_id, 'pc_quantity_needed', $required_weight);
			}

			// For length
			if (isset($cart_item['pc_product_type']) && 'pc_length_product' === $cart_item['pc_product_type']) {
				$unites = get_post_meta($cart_item['product_id'], '_ext_length_unit_meta', true);
				wc_add_order_item_meta($item_id, 'pc_quantity_needed', $required_weight);
				/* translators: %s: units of measurement */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Length %s', 'advance-pricing-calculator'), $unites), $required_weight);
			}

			// For volume
			if (isset($cart_item['pc_product_type']) && 'pc_volume_product' === $cart_item['pc_product_type']) {
				$unites = get_post_meta($cart_item['product_id'], '_ext_volume_unit_meta', true);
				/* translators: %s: units of measurement */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Volume %s', 'advance-pricing-calculator'), $unites), $required_weight);
				wc_add_order_item_meta($item_id, 'pc_quantity_needed', $required_weight);
			}

			// For boxtiles
			if (isset($cart_item['pc_product_type']) && 'pc_boxtiles_product' === $cart_item['pc_product_type']) {
				$unites = get_post_meta($cart_item['product_id'], '_ext_boxtiles_unit_meta', true);
				wc_add_order_item_meta($item_id, __('Required Box', 'advance-pricing-calculator'), $required_weight);
				wc_add_order_item_meta($item_id, 'pc_quantity_needed', $required_weight);
			}

			// For area lw (with empty pc_product_type)
			if (isset($cart_item['pc_product_type']) && '' === $cart_item['pc_product_type']) {
				$unites = get_post_meta($cart_item['product_id'], '_ext_area_lw_unit_meta', true);
				$area_length = get_post_meta($cart_item['product_id'], '_ext_area_lw_length_unit_meta', true);
				$area_width = get_post_meta($cart_item['product_id'], '_ext_area_lw_width_unit_meta', true);
				/* translators: %s: units of measurement */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Total Required Area %s', 'advance-pricing-calculator'), $unites), $required_weight);
				wc_add_order_item_meta($item_id, 'pc_quantity_needed', $required_weight);
				/* translators: %s: length unit */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Length %s', 'advance-pricing-calculator'), $area_length), $cart_item['length_measurement']);
				/* translators: %s: width unit */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Width %s', 'advance-pricing-calculator'), $area_width), $cart_item['width_measurement']);
			}

			// For area lw product
			if (isset($cart_item['pc_product_type']) && 'pc_area_lw_product' === $cart_item['pc_product_type']) {
				$unites = get_post_meta($cart_item['product_id'], '_ext_area_lw_unit_meta', true);
				$area_length = get_post_meta($cart_item['product_id'], '_ext_area_lw_length_unit_meta', true);
				$area_width = get_post_meta($cart_item['product_id'], '_ext_area_lw_width_unit_meta', true);
				/* translators: %s: units of measurement */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Total Required Area %s', 'advance-pricing-calculator'), $unites), $required_weight);
				wc_add_order_item_meta($item_id, 'pc_quantity_needed', $required_weight);
				/* translators: %s: length unit */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Length %s', 'advance-pricing-calculator'), $area_length), $cart_item['length_measurement']);
				/* translators: %s: width unit */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Width %s', 'advance-pricing-calculator'), $area_width), $cart_item['width_measurement']);
			}

			// For room walls
			if (isset($cart_item['pc_product_type']) && 'pc_wall_product' === $cart_item['pc_product_type']) {
				$unites = get_post_meta($cart_item['product_id'], '_ext_wall_unit_meta', true);
				$warea_length = get_post_meta($cart_item['product_id'], '_ext_wall_length_unit_meta', true);
				$warea_width = get_post_meta($cart_item['product_id'], '_ext_wall_width_unit_meta', true);
				/* translators: %s: units of measurement */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Total Required Area %s', 'advance-pricing-calculator'), $unites), $required_weight);
				/* translators: %s: length unit */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Length %s', 'advance-pricing-calculator'), $warea_length), $cart_item['wlength_measurement']);
				/* translators: %s: width unit */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Width %s', 'advance-pricing-calculator'), $warea_width), $cart_item['wwidth_measurement']);
				wc_add_order_item_meta($item_id, 'pc_quantity_needed', $required_weight);
			}

			// For volume advanced
			if (isset($cart_item['pc_product_type']) && 'pc_volumeadv_product' === $cart_item['pc_product_type']) {
				$unites = get_post_meta($cart_item['product_id'], '_ext_volumeadv_unit_meta', true);
				$varea_length = get_post_meta($cart_item['product_id'], '_ext_volumeadv_length_unit_meta', true);
				$varea_width = get_post_meta($cart_item['product_id'], '_ext_volumeadv_width_unit_meta', true);
				$varea_height = get_post_meta($cart_item['product_id'], '_ext_volumeadv_height_unit_meta', true);
				/* translators: %s: units of measurement */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Total Required Area %s', 'advance-pricing-calculator'), $unites), $required_weight);
				/* translators: %s: length unit */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Length %s', 'advance-pricing-calculator'), $varea_length), $cart_item['vlength_measurement']);
				/* translators: %s: width unit */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Width %s', 'advance-pricing-calculator'), $varea_width), $cart_item['vwidth_measurement']);
				/* translators: %s: height unit */
				wc_add_order_item_meta($item_id, sprintf(esc_html__('Required Height %s', 'advance-pricing-calculator'), $varea_height), $cart_item['vheight_measurement']);
				wc_add_order_item_meta($item_id, 'pc_quantity_needed', $required_weight);
			}
		}
	}
	public function pc_reduce_custom_stock_on_payment_complete( $order_id ) {
		if (get_post_meta($order_id, 'price_calculator_custom_stock_reduction_done', true) === 'yes') {
			return;
		}
		$order = wc_get_order($order_id);
		foreach ($order->get_items() as $item) {
			$pc_needed = $item->get_meta('pc_quantity_needed');
			if (!$pc_needed) {
				continue;
			}
			$product = $item->get_product();
			if (!$product || !$product->managing_stock()) {
				continue;
			}

			$measurement_type = get_post_meta($product->get_id(), '_pc_measurement_type', true);
			$manage_stock_by_unit = get_post_meta($product->get_id(), '_pc_manage_stock_by_unit_' . $measurement_type . '_meta', true);
			if ('yes' !== $manage_stock_by_unit) {
				continue;
			}

			$total_to_reduce = $item->get_quantity() * floatval($pc_needed);
			$total_to_reduce = $total_to_reduce - $item->get_quantity();
			wc_update_product_stock($product, $total_to_reduce, 'decrease');
		}
		update_post_meta($order_id, 'price_calculator_custom_stock_reduction_done', 'yes');
	}

	/**
	 * If its boxtiles remove cart quantity input
	 *
	 */
	public function pc_woocommerce_cart_item_quantity( $quantity, $cart_item_key ) {

		if (isset(WC()->cart->cart_contents[$cart_item_key]['pc_product_type']) && 'pc_boxtiles_product' == WC()->cart->cart_contents[$cart_item_key]['pc_product_type']) {
			return WC()->cart->cart_contents[$cart_item_key]['pc_quantity_needed'] . __(' Box', 'advance-pricing-calculator');
		}

		return $quantity;
	}

	/**
	 * Get the correct unit label for a custom pricing calculator product
	 *
	 * @param int   $product_id   The product ID
	 * @param array $cart_item    Optional: the cart item array (needed for pc_product_type)
	 * @param string $fallback    Optional: fallback unit if none found (default: 'units')
	 *
	 * @return string             e.g. " kg", " m²", " boxes", or " units"
	 */
	public function pc_get_product_unit_label( $product_id, $cart_item = array(), $fallback = 'units' ) {
		$product_type = $cart_item['pc_product_type'] ?? '';

		switch ($product_type) {
			case 'pc_weight_product':
				$unit = get_post_meta($product_id, '_ext_weight_unit_meta', true);
				break;

			case 'pc_wall_product':
				$unit = get_post_meta($product_id, '_ext_wall_unit_meta', true);
				break;

			case 'pc_area_product':
				$unit = get_post_meta($product_id, '_ext_area_unit_meta', true);
				break;

			case 'pc_area_lw_product':
				$unit = get_post_meta($product_id, '_ext_area_lw_unit_meta', true);
				break;

			case 'pcv_incremental_length_type':
				$unit = get_post_meta($product_id, '_ext_incremental_length_unit_meta', true);
				break;
			case 'pc_length_product':
				$unit = get_post_meta($product_id, '_ext_length_unit_meta', true);
				break;

			case 'pc_volume_product':
				$unit = get_post_meta($product_id, '_ext_volume_unit_meta', true);
				break;

			case 'pc_volumeadv_product':
				$unit = get_post_meta($product_id, '_ext_volumeadv_unit_meta', true);
				if (!$unit) {
					$unit = get_post_meta($product_id, '_ext_volume_unit_meta', true);
				}
				break;

			case 'pc_boxtiles_product':
				$unit = get_post_meta($product_id, '_ext_boxtiles_unit_meta', true);
				if (!$unit) {
					$unit = 'boxes';
				}
				break;

			default:
				$unit = '';
		}

		// Return with leading space if we have a unit, otherwise fallback
		return $unit ? " {$unit}" : " {$fallback}";
	}
	public function pc_check_custom_stock_ajax() {
		if (isset($_REQUEST['nonce']) && !empty($_REQUEST['nonce'])) {
			$retrieved_nonce = sanitize_text_field(wp_unslash($_REQUEST['nonce']));
		} else {
			$retrieved_nonce = 0;
		}

		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {
			wp_die('Failed security check');
		}

		$needed_by_product = array();

		foreach (WC()->cart->get_cart() as $cart_item) {
			// Get needed value (supports both keys for compatibility)
			if (!empty($cart_item['pcv_quantity_needed'])) {
				$needed = floatval($cart_item['pcv_quantity_needed']);
			} elseif (!empty($cart_item['pc_quantity_needed'])) {
				$needed = floatval($cart_item['pc_quantity_needed']);
			} else {
				continue;
			}

			if ($needed <= 0 || $cart_item['quantity'] <= 0) {
				continue;
			}

			$product = $cart_item['data'];

			$measurement_type = get_post_meta($product->get_id(), '_pc_measurement_type', true);
			$manage_stock_by_unit = get_post_meta($product->get_id(), '_pc_manage_stock_by_unit_' . $measurement_type . '_meta', true);
			if ('yes' !== $manage_stock_by_unit) {
				continue;
			}

			$quantity = $cart_item['quantity'];
			$total_needed_for_item = $quantity * $needed;

			// Determine which product actually manages the stock
			$stock_product = $product;
			if ($product->is_type('variation')) {
				if (!$product->managing_stock()) {
					$parent = wc_get_product($product->get_parent_id());
					if ($parent && $parent->managing_stock()) {
						$stock_product = $parent;
					}
				}
			}

			// Skip if no stock management or backorders allowed
			if (!$stock_product->managing_stock() || $stock_product->backorders_allowed()) {
				continue;
			}

			$managing_id = $stock_product->get_id();

			if (!isset($needed_by_product[$managing_id])) {
				$needed_by_product[$managing_id] = array(
					'product' => $stock_product,
					'total_needed' => 0.0,
					'unit' => 'units',
					'sample_item' => $cart_item, // for name and unit
				);
			}

			$needed_by_product[$managing_id]['total_needed'] += $total_needed_for_item;
		}

		// Validate each stock-managed product
		$errors = array();

		foreach ($needed_by_product as $data) {
			$stock_product = $data['product'];
			$total_needed = $data['total_needed'];
			$unit = $data['unit'];
			$sample_item = $data['sample_item'];
			$product_name = $stock_product->get_name(); // Uses variation attributes if applicable

			$current_stock = $stock_product->get_stock_quantity();
			if (!$current_stock) {
				$current_stock = 0;
			}

			// Subtract held stock (for pending orders)
			$held_stock = 0;
			if (get_option('woocommerce_hold_stock_minutes') > 0) {
				$held_stock = wc_get_held_stock_quantity($stock_product);
			}
			$available_stock = max(0, $current_stock - $held_stock);

			if ($available_stock < $total_needed) {
				$errors[] = sprintf(
					/* translators: 1: product name, 2: total needed, 3: unit, 4: available stock, 5: unit */
					__('Not enough stock for "%1$s". Total required across all items in cart: %2$s%3$s (only %4$s%5$s available). Please reduce quantity before proceeding.', 'advance-pricing-calculator'),
					$product_name,
					number_format_i18n($total_needed, 2),
					$unit,
					number_format_i18n($available_stock, 2),
					$unit
				);
			}
		}

		// Send response
		if (!empty($errors)) {
			wp_send_json_error(array( 'messages' => implode('<br><br>', $errors) ));
		} else {
			wp_send_json_success();
		}
	}
	/**
	 * Hides the default WooCommerce price HTML for measurement products.
	 *
	 * @param string $price Existing price HTML.
	 * @param WC_Product|WP_Post $product Product object or post object.
	 * @return string Filtered price HTML.
	 */
	public function pc_hide_default_price_html_for_measurement( $price, $product ) {
		if ($product && is_object($product)) {
			$product_id = ( $product instanceof WC_Product ) ? $product->get_id() : ( $product->ID ?? 0 );
			if ($product_id) {
				$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);
				if (!empty($measurement_type) && 'none' !== $measurement_type) {
					return '';
				}
			}
		}
		return $price;
	}

	/**
	 * Hides the sale badge (e.g. "Sale!" or "Save $X") for measurement products.
	 *
	 * @param string $html The sale badge HTML.
	 * @param WC_Product|WP_Post $product The product or post object.
	 * @return string Filtered sale badge HTML.
	 */
	public function pc_hide_sale_flash_for_measurement( $html, $product ) {
		if ($product && is_object($product)) {
			$product_id = ( $product instanceof WC_Product ) ? $product->get_id() : ( $product->ID ?? 0 );
			if ($product_id) {
				$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);
				if (!empty($measurement_type) && 'none' !== $measurement_type) {
					return '';
				}
			}
		}
		return $html;
	}

	/**
	 * Hides the formatted sale price for measurement products to prevent "Strike-through" display in blocks.
	 *
	 * @param string $price Formatted price.
	 * @param string $regular_price Regular price.
	 * @param string $sale_price Sale price.
	 * @return string Filtered price.
	 */
	public function pc_hide_format_sale_price_for_measurement( $price, $regular_price, $sale_price ) {
		global $product;
		if ($product && is_object($product)) {
			$measurement_id = ( $product instanceof WC_Product ) ? $product->get_id() : ( $product->ID ?? 0 );
			if ($measurement_id) {
				$measurement_type = get_post_meta($measurement_id, '_pc_measurement_type', true);
				if (!empty($measurement_type) && 'none' !== $measurement_type) {
					// Return only the current price without the struck-through regular price
					return wc_price($sale_price);
				}
			}
		}
		return $price;
	}
}

new EXTENDONS_PRICE_CALCULATOR_FRONT();

