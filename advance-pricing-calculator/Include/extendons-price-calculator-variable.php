<?php
// Variable Product Support
if (!defined('ABSPATH')) {
	exit;
}// Exit if accessed directly
// MAIN CLASS PRICE CALCULATOR
class EXTENDONS_PRICE_CALCULATOR_VARIABLE_SUPPORT {



	// constructor main class
	public function __construct() {

		add_action('wp', array( $this, 'variable_scripts_sytles_enqueue' ));
		// woocomemrce ready starts from here
		//add_filter( 'woocommerce_add_cart_item_data', array($this,'pcv_addProductToCart' ), 10, 2 );
		add_filter('woocommerce_add_cart_item', array( $this, 'pcv_add_cart_item' ), 20, 1);
		add_filter('woocommerce_get_cart_item_from_session', array( $this, 'pcv_get_cart_item_from_session' ), 10, 2);
		add_filter('woocommerce_get_item_data', array( $this, 'pcv_getting_car_item_data' ), 10, 2);
		add_filter('woocommerce_cart_item_price', array( $this, 'pcv_filter_woocommerce_cart_item_price' ), 10, 3);
		add_filter('woocommerce_add_to_cart_validation', array( $this, 'pcv_add_to_cart_quantity_validation' ), 10, 5);
		add_action('woocommerce_update_cart_validation', array( $this, 'pcv_validate_cart_quantity_on_update' ), 10, 4);
		add_action('woocommerce_new_order_item', array( $this, 'pcv_add_order_item_meta' ), 10, 3);
		// showing input fields on variabel with price calculator
		add_action('woocommerce_before_add_to_cart_button', array( $this, 'pc_extendons_vairable_support_callback' ));
		// hide tab of pricing table tab if its variable product selected
		add_action('admin_footer', array( $this, 'pcv_select_tabs_show' ));
		add_filter('woocommerce_available_variation', array( $this, 'show_variation_stock' ), 10, 3);
		add_action('woocommerce_checkout_process', array( $this, 'pcv_validate_custom_stock_before_checkout' ));
		add_action('woocommerce_check_cart_items', array( $this, 'pcv_validate_zero_calculated_price_in_cart' ));
		add_action('woocommerce_checkout_process', array( $this, 'pcv_validate_zero_calculated_price_in_cart' ));
		add_action('woocommerce_before_calculate_totals', array( $this, 'pcv_before_calculate_totals' ), 10, 1);
		add_action('woocommerce_payment_complete', array( $this, 'pcv_reduce_custom_stock_on_payment_complete' ));
		add_action('woocommerce_order_status_completed', array( $this, 'pcv_reduce_custom_stock_on_payment_complete' ));
		add_action('woocommerce_order_status_processing', array( $this, 'pcv_reduce_custom_stock_on_payment_complete' ));
	}

	/**
	 * Resolve submitted calculated price for variable measurement products.
	 *
	 * @param int $product_id Parent product ID.
	 * @return float|null Null when not applicable.
	 */
	protected function pcv_resolve_submitted_calculated_price( $product_id ) {
		$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);
		if (empty($measurement_type) || 'none' === $measurement_type) {
			return null;
		}

		$price_meta = get_post_meta($product_id, '_ext_' . $measurement_type . '_price_meta', true);
		if ('yes' !== $price_meta) {
			return null;
		}

		//phpcs:disable WordPress.Security.NonceVerification.Recommended
		if (
			!isset($_REQUEST['pcv_quantity_needed'])
			&& !isset($_REQUEST['pcv_product_type'])
			&& !isset($_REQUEST['get_price'])
		) {
			return null;
		}

		$get_price_types = array( 'weight', 'area', 'length', 'volume', 'incremental_length' );
		if (in_array($measurement_type, $get_price_types, true)) {
			if (!isset($_REQUEST['get_price'])) {
				return 0.0;
			}
			$raw_price = wc_clean(wp_unslash($_REQUEST['get_price']));
			if ('' === $raw_price) {
				return 0.0;
			}
			return (float) $raw_price;
		}

		$total_qty = isset($_REQUEST['pcv_quantity_needed'])
			? (float) wc_clean(wp_unslash($_REQUEST['pcv_quantity_needed']))
			: 0.0;
		if ($total_qty <= 0) {
			return 0.0;
		}

		$variation_price = isset($_REQUEST['new_variation_price'])
			? (float) wc_clean(wp_unslash($_REQUEST['new_variation_price']))
			: 0.0;
		if ($variation_price > 0) {
			return $variation_price * $total_qty;
		}

		$variation_id = isset($_REQUEST['variation_id']) ? absint($_REQUEST['variation_id']) : 0;
		if ($variation_id <= 0) {
			return null;
		}

		$variation = wc_get_product($variation_id);
		if (!$variation || !$variation->is_type('variation')) {
			return null;
		}

		$sales_price = $variation->get_sale_price();
		$unit_price = ( '' !== $sales_price && null !== $sales_price )
			? (float) $sales_price
			: (float) $variation->get_regular_price();

		return $unit_price * $total_qty;
		//phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Block cart/checkout for variable calculator items priced at zero.
	 *
	 * @return void
	 */
	public function pcv_validate_zero_calculated_price_in_cart() {
		if (!function_exists('WC') || !WC()->cart) {
			return;
		}

		foreach (WC()->cart->get_cart() as $cart_item) {
			if (!isset($cart_item['pcv_quantity_needed'])) {
				continue;
			}

			$product_id = isset($cart_item['product_id']) ? absint($cart_item['product_id']) : 0;
			if ($product_id <= 0) {
				continue;
			}

			$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);
			if (empty($measurement_type) || 'none' === $measurement_type) {
				continue;
			}

			$price_meta = get_post_meta($product_id, '_ext_' . $measurement_type . '_price_meta', true);
			if ('yes' !== $price_meta) {
				continue;
			}

			$line_product = isset($cart_item['data']) ? $cart_item['data'] : null;
			if (!$line_product || !is_object($line_product)) {
				continue;
			}

			$line_price = (float) $line_product->get_price();

			/**
			 * Filter whether to reject empty/zero calculated prices.
			 *
			 * @since 1.0.0
			 * @param bool  $reject      Whether to reject.
			 * @param int   $product_id  Product ID.
			 * @param float $line_price  Cart line price.
			 * @param array $cart_item   Cart item.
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
	public function pcv_before_calculate_totals( $cart ) {
		if (is_admin() && !defined('DOING_AJAX')) {
			return;
		}

		foreach ($cart->get_cart() as $cart_item) {
			if ($cart_item['data']->is_type('variation') && isset($cart_item['pcv_quantity_needed'])) {
				$total_price = $this->pcv_server_total_price($cart_item);

				$cart_item['data']->set_price($total_price);
				$cart_item['data']->set_regular_price($total_price);
				$cart_item['data']->set_sale_price('');
			}
		}
	}

	public function pcv_addProductToCart( $cart_item_data, $product_id ) {

		$_product = wc_get_product($product_id);
		//phpcs:disable  WordPress.Security.NonceVerification.Recommended
		if ($_product->is_type('variable')) {

			$mearurement_type = get_post_meta($product_id, '_pc_measurement_type', true);

			if (isset($mearurement_type) && '' != $mearurement_type || isset($_REQUEST['pcv_quantity_needed']) || isset($_REQUEST['pcv_product_type'])) {

				// simple products
				$cart_item_data['pcv_product_type'] = filter_var(wp_unslash($_REQUEST['pcv_product_type']));
				$cart_item_data['pcv_quantity_needed'] = filter_var(wp_unslash($_REQUEST['pcv_quantity_needed']));

				// area length into width
				if (isset($_REQUEST['vlength_qty_area']) && '' != $_REQUEST['vlength_qty_area']) {
					$cart_item_data['vlength_measurement'] = filter_var(wp_unslash($_REQUEST['vlength_qty_area']));
				}
				if (isset($_REQUEST['vwidth_qty_area']) && '' != $_REQUEST['vwidth_qty_area']) {
					$cart_item_data['vwidth_measurement'] = filter_var(wp_unslash($_REQUEST['vwidth_qty_area']));
				}

				// for volume advanced
				if (isset($_REQUEST['vlength_qty_vol']) && '' != $_REQUEST['vlength_qty_vol']) {
					$cart_item_data['vvlength_measurement'] = filter_var(wp_unslash($_REQUEST['vlength_qty_vol']));
				}
				if (isset($_REQUEST['vwidth_qty_vol']) && '' != $_REQUEST['vwidth_qty_vol']) {
					$cart_item_data['vvwidth_measurement'] = filter_var(wp_unslash($_REQUEST['vwidth_qty_vol']));
				}
				if (isset($_REQUEST['vheight_qty_vol']) && '' != $_REQUEST['vheight_qty_vol']) {
					$cart_item_data['vvheight_measurement'] = filter_var(wp_unslash($_REQUEST['vheight_qty_vol']));
				}

				return $cart_item_data;
			}

			return $cart_item_data;
		}

		return $cart_item_data;
	}

	// setting product price
	/**
	 * Line price of a variable measurement cart item, calculated on the server.
	 * Also refreshes the stored unit price / total so cart, order and stock use the same numbers.
	 *
	 * @param array $cart_item Cart item (passed by reference).
	 * @return float
	 */
	protected function pcv_server_total_price( &$cart_item ) {
		$product_id = $cart_item['product_id'];
		$type = get_post_meta($product_id, '_pc_measurement_type', true);
		$quantity = APC_Price_Engine::variable_quantity($product_id, $type, $cart_item);

		if (null === $quantity) {
			$cart_item['new_variation_price'] = 0;
			$cart_item['get_price'] = 0;
			return 0.0;
		}

		$unit_price = APC_Price_Engine::variation_unit_price($product_id, $cart_item['variation_id'], $quantity);
		$total_price = $quantity * $unit_price;

		$cart_item['new_variation_price'] = $unit_price;
		$cart_item['get_price'] = $total_price;
		if (APC_Price_Engine::is_single_value_type($type)) {
			$cart_item['pc_converted_value'] = $quantity;
		} else {
			$cart_item['pcv_quantity_needed'] = $quantity;
		}

		return $total_price;
	}

	public function pcv_add_cart_item( $cart_items ) {

		$product_id = $cart_items['product_id'];

		$_product = wc_get_product($product_id);

		if ($_product->is_type('variable')) {

			$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);

			if (( !empty($measurement_type) && 'none' !== $measurement_type && isset($_REQUEST['pcv_quantity_needed']) )) {
				$total_qty = floatval($cart_items['pcv_quantity_needed']);

				if (!empty($total_qty)) {

					// Price is rebuilt on the server from the entered measurements; the browser value is never trusted.
					$total_price = $this->pcv_server_total_price($cart_items);
					$cart_items['data']->set_price($total_price);
					return $cart_items;
				}
			}
		}
		return $cart_items;
	}

	public function pcv_get_cart_item_from_session( $cart_items, $values ) {

		$cart_items = $this->pcv_add_cart_item($cart_items);

		return $cart_items;
	}


	public function pcv_getting_car_item_data( $cart_data, $carti = null ) {
		$var_custom_items = array();

		if (!empty($cart_data)) {
			$var_custom_items = $cart_data;
		}
		// weight variable base measurement
		if (isset($carti['pcv_product_type']) && 'pcv_weight_type' == $carti['pcv_product_type']) {
			// getting weight unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_weight_unit_meta', true);
			// adding weight unit meta

			$var_custom_items[] = array(
				// Translators: %s is the weight unit (e.g kg , g)
				'name' => sprintf(__('Required Weight in', 'advance-pricing-calculator')),
				'value' => $carti['pcv_quantity_needed'] . ' ' . $asked_unit,
			);
		}
		// area variable base measurement
		if (isset($carti['pcv_product_type']) && 'pcv_area_type' == $carti['pcv_product_type']) {
			// getting area unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_area_unit_meta', true);
			// adding area unit meta

			$var_custom_items[] = array(
				// Translators: %s is the area unit (e.g meter)
				'name' => sprintf(__('Required Area in', 'advance-pricing-calculator')),
				'value' => $carti['pcv_quantity_needed'] . ' ' . $asked_unit,
			);
		}
		// length variable base measurement
		if (isset($carti['pcv_product_type']) && 'pcv_length_type' == $carti['pcv_product_type']) {
			// getting length unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_length_unit_meta', true);
			// adding length unit meta

			$var_custom_items[] = array(
				// Translators: %s is the length unit (e.g meter ,cm)
				'name' => sprintf(__('Required Length in', 'advance-pricing-calculator')),
				'value' => $carti['pcv_quantity_needed'] . ' ' . $asked_unit,
			);
		}
		// incremental length base measurement
		if (isset($carti['pcv_product_type']) && 'pcv_incremental_length_type' == $carti['pcv_product_type']) {
			// getting length unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_incremental_length_unit_meta', true);
			// adding length unit meta

			$var_custom_items[] = array(
				// Translators: %s is the Incremental length unit (e.g meter , cm)
				'name' => sprintf(__('Required Incremental Length in ', 'advance-pricing-calculator')),
				'value' => $carti['pcv_quantity_needed'] . ' ' . $asked_unit,
			);
		}
		// volume variable base measurement
		if (isset($carti['pcv_product_type']) && 'pcv_volume_type' == $carti['pcv_product_type']) {
			// getting volume unit
			$asked_unit = get_post_meta($carti['product_id'], '_ext_volume_unit_meta', true);
			// adding volume unit meta


			$var_custom_items[] = array(
				// Translators: %s is the volume unit (e.g. cubic meters, liters)
				'name' => sprintf(__('Required Volume in', 'advance-pricing-calculator')),
				'value' => $carti['pcv_quantity_needed'] . ' ' . $asked_unit,
			);
		}
		// variable area length/width measurment
		if (isset($carti['pcv_product_type']) && 'pcv_area_lw_type' == $carti['pcv_product_type']) {
			// getting weight unit   _ext_area_lw_unit_meta
			$asked_unit = get_post_meta($carti['product_id'], '_ext_area_lw_unit_meta', true);
			$area_length = get_post_meta($carti['product_id'], '_ext_area_lw_length_unit_meta', true);
			$area_width = get_post_meta($carti['product_id'], '_ext_area_lw_width_unit_meta', true);

			// Area Length Required
			$var_custom_items[] = array(
				'name' => __('Area Length', 'advance-pricing-calculator'),
				'value' => $carti['vlength_measurement'] . ' ' . $area_length,
			);
			// Area Width Required
			$var_custom_items[] = array(
				'name' => __('Area Width', 'advance-pricing-calculator'),
				'value' => $carti['vwidth_measurement'] . ' ' . $area_width,
			);

			// Total area of boxtiles
			$var_custom_items[] = array(
				'name' => __('Total Area', 'advance-pricing-calculator'),
				'value' => $carti['pcv_quantity_needed'] . ' ' . $asked_unit,
			);

		}
		// room walls measurment
		if (isset($carti['pcv_product_type']) && 'pcv_wall_type' == $carti['pcv_product_type']) {
			// getting weight unit   _ext_area_lw_unit_meta
			$asked_unit = get_post_meta($carti['product_id'], '_ext_wall_unit_meta', true);
			$warea_length = get_post_meta($carti['product_id'], '_ext_wall_length_unit_meta', true);
			$warea_width = get_post_meta($carti['product_id'], '_ext_wall_width_unit_meta', true);

			// Area Length Required
			$var_custom_items[] = array(
				'name' => __('Area Length', 'advance-pricing-calculator'),
				'value' => $carti['vlength_measurement'] . ' ' . $warea_length,
			);
			// Area Width Required
			$var_custom_items[] = array(
				'name' => __('Area Width', 'advance-pricing-calculator'),
				'value' => $carti['vwidth_measurement'] . ' ' . $warea_width,
			);

			// Total area of boxtiles
			$var_custom_items[] = array(
				'name' => __('Total Wall Area', 'advance-pricing-calculator'),
				'value' => $carti['pcv_quantity_needed'] . ' ' . $asked_unit,
			);

		}
		// room walls measurment
		if (isset($carti['pcv_product_type']) && 'pcv_volumeadv_type' == $carti['pcv_product_type']) {

			$asked_unit = get_post_meta($carti['product_id'], '_ext_volumeadv_unit_meta', true);
			$varea_length = get_post_meta($carti['product_id'], '_ext_volumeadv_length_unit_meta', true);
			$varea_width = get_post_meta($carti['product_id'], '_ext_volumeadv_width_unit_meta', true);
			$varea_height = get_post_meta($carti['product_id'], '_ext_volumeadv_height_unit_meta', true);

			// Area Length Required
			$var_custom_items[] = array(
				'name' => __('Volume Length', 'advance-pricing-calculator'),
				'value' => $carti['vvlength_measurement'] . ' ' . $varea_length,
			);
			// Area Width Required
			$var_custom_items[] = array(
				'name' => __('Volume Width', 'advance-pricing-calculator'),
				'value' => $carti['vvwidth_measurement'] . ' ' . $varea_width,
			);
			// Area height Required
			$var_custom_items[] = array(
				'name' => __('Volume height', 'advance-pricing-calculator'),
				'value' => $carti['vvheight_measurement'] . ' ' . $varea_height,
			);

			// Total area of boxtiles
			$var_custom_items[] = array(
				'name' => __('Total Area', 'advance-pricing-calculator'),
				'value' => $carti['pcv_quantity_needed'] . ' ' . $asked_unit,
			);

		}

		return $var_custom_items;
	}

	public function pcv_filter_woocommerce_cart_item_price( $sale_item_price, $cart_item, $cart_item_key ) {

		$product_id = $cart_item['product_id'];
		$_product = wc_get_product($product_id);

		if ('variable' == $_product->get_type()) {

			$measurement_type = get_post_meta($product_id, '_pc_measurement_type', true);

			if (isset($measurement_type) && 'none' != $measurement_type && isset($cart_item['pcv_quantity_needed'])) {

				// we can also pass specific variation qty if needed
				$required_qty = $cart_item['pcv_quantity_needed'];
				$variation_price = isset($cart_item['new_variation_price']) ? floatval($cart_item['new_variation_price']) : 0;

				if (!empty($required_qty)) {

					// $cart_item['line_total'];

					// $cart_item['quantity'];
					// $item_sale_price_own = $cart_item['line_total'] / $required_qty;

					// $sale_item_price  = wc_price($item_sale_price_own / $cart_item['quantity']);
					$sale_item_price = wc_price($variation_price);

					return $sale_item_price;
				}
			}
		}

		return $sale_item_price;
	}

	public function pcv_add_to_cart_quantity_validation( $passed, $product_id, $quantity ) {
		$_product = wc_get_product($product_id);

		// Only for variable products.
		if (!$_product || 'variable' !== $_product->get_type()) {
			return $passed;
		}

		//phpcs:disable WordPress.Security.NonceVerification.Recommended
		$has_calculator_request = (
			isset($_REQUEST['pcv_quantity_needed'])
			|| isset($_REQUEST['pcv_product_type'])
			|| isset($_REQUEST['get_price'])
		);
		//phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ($has_calculator_request) {
			$calculated_price = $this->pcv_resolve_submitted_calculated_price($product_id);
			if (null !== $calculated_price) {
				/**
				 * Filter whether to reject empty/zero calculated prices.
				 *
				 * @since 1.0.0
				 * @param bool  $reject            Whether to reject.
				 * @param int   $product_id        Product ID.
				 * @param float $calculated_price  Resolved calculated price.
				 */
				$reject_zero = apply_filters('pc_reject_zero_calculated_price', true, $product_id, $calculated_price);
				if (true === $reject_zero && $calculated_price <= 0) {
					wc_add_notice(
						__('Please complete the pricing before adding to cart.', 'advance-pricing-calculator'),
						'error'
					);
					return false;
				}
			}
		}

		// Stock checks below still require a measurement quantity.
		if (empty($_REQUEST['pcv_quantity_needed'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $passed;
		}

		$entered_qty = floatval(sanitize_text_field(wp_unslash($_REQUEST['pcv_quantity_needed'])));
		$variation_id = isset($_REQUEST['variation_id']) ? absint($_REQUEST['variation_id']) : 0;
		$qty_to_add = $quantity * $entered_qty;
		//phpcs:enable  WordPress.Security.NonceVerification.Recommended

		if ($variation_id <= 0) {
			return $passed;
		}

		$variation = wc_get_product($variation_id);
		if (!$variation || !$variation->is_type('variation')) {
			return $passed;
		}

		// ——— Get correct stock quantity (variation or parent) ———
		$stock_quantity = null;
		$manage_stock = false;
		if ('yes' == get_post_meta($variation_id, '_manage_stock', true)) {
			$stock_quantity = (float) get_post_meta($variation_id, '_stock', true);
			$manage_stock = true;
		} elseif ('yes' == get_post_meta($product_id, '_manage_stock', true)) {
			$stock_quantity = (float) get_post_meta($product_id, '_stock', true);
			$manage_stock = true;
		}

		// ——— Check how much of this variation is already in cart ———
		$already_in_cart = 0.0;
		foreach (WC()->cart->get_cart() as $cart_item) {
			if (
				$cart_item['product_id'] === $product_id &&
				isset($cart_item['variation_id']) &&
				$cart_item['variation_id'] == $variation_id &&
				isset($cart_item['pcv_quantity_needed'])
			) {
				$already_in_cart += floatval($cart_item['pcv_quantity_needed']) * $cart_item['quantity'];
			}
		}

		$total_needed = $qty_to_add + $already_in_cart;


		// ——— Stock validation (cart-aware first) ———
		if ($manage_stock && $already_in_cart > 0 && $total_needed > $stock_quantity) {
			$qty_to_add = number_format_i18n(max(0, (float) ( $qty_to_add ?? 0 )), 2);
			$stock_quantity = number_format_i18n(max(0, (float) ( $stock_quantity ?? 0 )), 2);
			$already_in_cart = number_format_i18n(max(0, (float) ( $already_in_cart ?? 0 )), 2);
			wc_add_notice(
				sprintf(
					/* translators: 1: quantity trying to add, 2: available stock, 3: already in cart */
					esc_html__('You cannot add %1$s more units. Only %2$s units in stock and you already have %3$s in your cart.', 'advance-pricing-calculator'),
					$qty_to_add,
					$stock_quantity,
					$already_in_cart
				),
				'error'
			);
			return false;
		}
		if (0 == $already_in_cart && $qty_to_add > $stock_quantity && $manage_stock) {
			wc_add_notice(
				sprintf(
					/* translators: %s = available stock quantity (e.g. 12.50) */
					esc_html__('Stock not available. Please enter quantity less than %s', 'advance-pricing-calculator'),
					number_format_i18n(max(0, (float) ( $stock_quantity ?? 0 )), 2)
				),
				'error'
			);
			return false;
		}

		// ——— Min/Max quantity validation (per variation) ———
		$min_value = get_post_meta($variation_id, '_pcv_minimum_value', true);
		$max_value = get_post_meta($variation_id, '_pcv_maximum_value', true);

		if (!empty($min_value) && $quantity < $min_value) {
			wc_add_notice(sprintf(
				/* Translators: %s is the minimum quantity required */
				esc_html__('You should buy minimum %s quantity!', 'advance-pricing-calculator'),
				$min_value
			), 'error');
			return false;
		}

		if (!empty($max_value) && $quantity > $max_value) {
			wc_add_notice(sprintf(
				/* Translators: %s is the maximum quantity allowed */
				esc_html__('Maximum quantity should not be greater than %s', 'advance-pricing-calculator'),
				$max_value
			), 'error');
			return false;
		}

		return $passed;
	}

	public function pcv_validate_cart_quantity_on_update( $passed, $cart_item_key, $cart_item, $new_quantity ) {
		if (!isset($cart_item['pcv_quantity_needed'])) {
			return $passed;
		}

		$variation_id = $cart_item['variation_id'] ?? 0;
		$product_id = $cart_item['product_id'] ?? 0;
		$required_per_item = floatval($cart_item['pcv_quantity_needed']); // e.g. 4 kg per variation
		$qty_trying_to_set = max(1, (int) $new_quantity);
		$total_units_needed = $required_per_item * $qty_trying_to_set;

		if ($variation_id <= 0) {
			return $passed;
		}

		$variation = wc_get_product($variation_id);
		if (!$variation) {
			return $passed;
		}

		// ——— Get correct stock (variation → parent fallback) ———
		$stock_quantity = 0.0;
		$manage_stock = false;
		$parent_id = $variation->get_parent_id();
		if ('yes' === get_post_meta($variation_id, '_manage_stock', true)) {
			$stock_quantity = (float) get_post_meta($variation_id, '_stock', true);
			$manage_stock = true;
		} elseif ('yes' === get_post_meta($parent_id, '_manage_stock', true)) {
			$stock_quantity = (float) get_post_meta($parent_id, '_stock', true);
			$manage_stock = true;
		}
		$previous_quantity = $cart_item['quantity'];
		$additional_qty = $qty_trying_to_set - $previous_quantity;

		if ($additional_qty <= 0 || !$manage_stock) {
			return $passed;
		}
		$current_total_usage = 0.0;
		foreach (WC()->cart->get_cart() as $key => $item) {
			if (
				isset($item['variation_id'], $item['pcv_quantity_needed']) &&
				$item['variation_id'] == $variation_id
			) {
				$qty_to_use = ( $key === $cart_item_key ) ? $previous_quantity : $item['quantity'];
				$current_total_usage += floatval($item['pcv_quantity_needed']) * $qty_to_use;
			}
		}
		$remaining_stock = $stock_quantity - $current_total_usage;
		$additional_units_needed = $additional_qty * $required_per_item;
		if ($additional_units_needed > $remaining_stock) {
			$max_additional_qty = floor($remaining_stock / $required_per_item);
			$max_additional_qty = max(0, $max_additional_qty);
			$unit = $this->pcv_get_product_unit_label($product_id, $cart_item);
			if (0 == $max_additional_qty) {
				if (0 >= $remaining_stock) {
					wc_add_notice(
						sprintf(
							/* translators: %s: product name */
							__('Not enough stock. No more items can be added to the cart — all of stock are already in use.', 'advance-pricing-calculator'),
							number_format_i18n($stock_quantity, 2),
							$unit
						),
						'error'
					);
					return false;
				} else {
					wc_add_notice(
						sprintf(
							/* translators: 1: remaining stock, 2: unit, 3: required units, 4: unit */
							__('Not enough stock to increase this line. Only %1$s %2$s remaining (requires %3$s %4$s for one more item).', 'advance-pricing-calculator'),
							number_format_i18n($remaining_stock, 2),
							$unit,
							number_format_i18n($required_per_item, 2),
							$unit
						) . ' ' .
						sprintf(
							__('You may be able to add to another line in the cart.', 'advance-pricing-calculator')
						),
						'error'
					);
					return false;
				}
			} else {
				wc_add_notice(
					sprintf(
						/* translators: %d: max additional qty */
						_n(
							'Not enough stock. You can only add %d more item to this line',
							'Not enough stock. You can only add %d more items to this line',
							$max_additional_qty,
							'advance-pricing-calculator'
						),
						$max_additional_qty
					) . ' — ' .
					sprintf(
						/* translators: 1: needed units, 2: unit, 3: available stock, 4: unit, 5: total stock, 6: unit */
						__('(%1$s %2$s needed, only %3$s %4$s remaining out of %5$s %6$s total stock).', 'advance-pricing-calculator'),
						number_format_i18n($max_additional_qty * $required_per_item, 2),
						$unit,
						number_format_i18n($remaining_stock, 2),
						$unit,
						number_format_i18n($stock_quantity, 2),
						$unit
					),
					'error'
				);
				return false;

			}
		}

		// ——— Optional: Min/Max quantity per variation ———
		$min_value = get_post_meta($variation_id, '_pcv_minimum_value', true);
		$max_value = get_post_meta($variation_id, '_pcv_maximum_value', true);

		if (!empty($min_value) && $qty_trying_to_set < $min_value) {
			wc_add_notice(sprintf(
				/* translators: %s = minimum required quantity or measurement (e.g. 5, 10.5 m², 2 boxes) */
				esc_html__('Minimum quantity for this variation is %s.', 'advance-pricing-calculator'),
				$min_value
			), 'error');
			return false;
		}

		if (!empty($max_value) && $qty_trying_to_set > $max_value) {
			wc_add_notice(sprintf(
				/* translators: %s = Maximum required quantity or measurement (e.g. 5, 10.5 m², 2 boxes) */
				esc_html__('Maximum quantity for this variation is %s.', 'advance-pricing-calculator'),
				$max_value
			), 'error');
			return false;
		}

		return $passed;
	}
	public function pcv_add_order_item_meta( $item_id, $item, $order_id ) {
		$cart_item = isset($item->legacy_values) ? $item->legacy_values : (array) $item;
		$quantity = $item->get_quantity() ? $item->get_quantity() : 0;
		$variation_manage_stock = 'no';
		$product_stock = null;
		$stock_location = 'none';
		$variation_id = !empty($cart_item['variation_id']) ? (int) $cart_item['variation_id'] : 0;
		$product_id = !empty($cart_item['product_id']) ? (int) $cart_item['product_id'] : 0;
		if ($variation_id > 0) {
			$value = get_post_meta($variation_id, '_manage_stock', true);
			if ('yes' === $value) {
				$variation_manage_stock = 'yes';
			} else {
				$variation_manage_stock = 'no';
			}
			if ('yes' === $variation_manage_stock) {
				$raw = get_post_meta($variation_id, '_stock', true);
				$product_stock = ( '' !== $raw ) ? $raw : null;
				$stock_location = 'variation';
			}
		}
		if ('variation' !== $stock_location && $product_id > 0) {
			$parent_value = get_post_meta($product_id, '_manage_stock', true);
			if ('yes' === $parent_value) {
				$raw = get_post_meta($product_id, '_stock', true);
				$product_stock = ( '' !== $raw ) ? $raw : null;
				$stock_location = 'parent';
			}
		}

		$_product = null;
		// Product ID
		if (isset($cart_item['product_id']) && !empty($cart_item['product_id'])) {
			$_product = wc_get_product($cart_item['product_id']);
		}

		if ($_product && is_object($_product) && 'variable' === $_product->get_type()) {
			if (isset($cart_item['pcv_quantity_needed'])) {
				// For weight
				if (isset($cart_item['pcv_product_type']) && 'pcv_weight_type' === $cart_item['pcv_product_type']) {
					$unites = get_post_meta($cart_item['product_id'], '_ext_weight_unit_meta', true);
					$required_weight = $cart_item['pcv_quantity_needed'];
					wc_add_order_item_meta($item_id, esc_html__('Required Weight', 'advance-pricing-calculator'), $required_weight . ' ' . $unites);
					wc_add_order_item_meta($item_id, 'pcv_quantity_needed', $required_weight);
				}

				// For area
				if (isset($cart_item['pcv_product_type']) && 'pcv_area_type' === $cart_item['pcv_product_type']) {
					$unites = get_post_meta($cart_item['product_id'], '_ext_area_unit_meta', true);
					$required_area = $cart_item['pcv_quantity_needed'];
					wc_add_order_item_meta($item_id, esc_html__('Required Area', 'advance-pricing-calculator'), $required_area . ' ' . $unites);
					wc_add_order_item_meta($item_id, 'pcv_quantity_needed', $required_area);
				}

				// For length
				if (isset($cart_item['pcv_product_type']) && 'pcv_length_type' === $cart_item['pcv_product_type']) {
					$unites = get_post_meta($cart_item['product_id'], '_ext_length_unit_meta', true);
					$required_length = $cart_item['pcv_quantity_needed'];
					wc_add_order_item_meta($item_id, esc_html__('Required Length', 'advance-pricing-calculator'), $required_length . ' ' . $unites);
					wc_add_order_item_meta($item_id, 'pcv_quantity_needed', $required_length);
				}

				// For incremental length
				if (isset($cart_item['pcv_product_type']) && 'pcv_incremental_length_type' === $cart_item['pcv_product_type']) {
					$unites = get_post_meta($cart_item['product_id'], '_ext_incremental_length_unit_meta', true);
					$required_length = $cart_item['pcv_quantity_needed'];
					wc_add_order_item_meta($item_id, esc_html__('Required Incremental Length', 'advance-pricing-calculator'), $required_length . ' ' . $unites);
					wc_add_order_item_meta($item_id, 'pcv_quantity_needed', $required_length);
				}

				// For volume
				if (isset($cart_item['pcv_product_type']) && 'pcv_volume_type' === $cart_item['pcv_product_type']) {
					$unites = get_post_meta($cart_item['product_id'], '_ext_volume_unit_meta', true);
					$required_volume = $cart_item['pcv_quantity_needed'];
					wc_add_order_item_meta($item_id, esc_html__('Required Volume', 'advance-pricing-calculator'), $required_volume . ' ' . $unites);
					wc_add_order_item_meta($item_id, 'pcv_quantity_needed', $required_volume);
				}

				// For area lw
				if (isset($cart_item['pcv_product_type']) && 'pcv_area_lw_type' === $cart_item['pcv_product_type']) {
					$unites = get_post_meta($cart_item['product_id'], '_ext_area_lw_unit_meta', true);
					$area_length = get_post_meta($cart_item['product_id'], '_ext_area_lw_length_unit_meta', true);
					$area_width = get_post_meta($cart_item['product_id'], '_ext_area_lw_width_unit_meta', true);
					$required_area = $cart_item['pcv_quantity_needed'];
					wc_add_order_item_meta($item_id, esc_html__('Total Area', 'advance-pricing-calculator'), $required_area . ' ' . $unites);
					wc_add_order_item_meta($item_id, esc_html__('Required Length', 'advance-pricing-calculator'), $cart_item['vlength_measurement'] . ' ' . $area_length);
					wc_add_order_item_meta($item_id, esc_html__('Required Width', 'advance-pricing-calculator'), $cart_item['vwidth_measurement'] . ' ' . $area_width);
					wc_add_order_item_meta($item_id, 'pcv_quantity_needed', $required_area);
				}

				// For room walls
				if (isset($cart_item['pcv_product_type']) && 'pcv_wall_type' === $cart_item['pcv_product_type']) {
					$unites = get_post_meta($cart_item['product_id'], '_ext_wall_unit_meta', true);
					$warea_length = get_post_meta($cart_item['product_id'], '_ext_wall_length_unit_meta', true);
					$warea_width = get_post_meta($cart_item['product_id'], '_ext_wall_width_unit_meta', true);
					$required_area = $cart_item['pcv_quantity_needed'];
					wc_add_order_item_meta($item_id, esc_html__('Total Wall Area', 'advance-pricing-calculator'), $required_area . ' ' . $unites);
					wc_add_order_item_meta($item_id, esc_html__('Required Length', 'advance-pricing-calculator'), $cart_item['vlength_measurement'] . ' ' . $warea_length);
					wc_add_order_item_meta($item_id, esc_html__('Required Width', 'advance-pricing-calculator'), $cart_item['vwidth_measurement'] . ' ' . $warea_width);
					wc_add_order_item_meta($item_id, 'pcv_quantity_needed', $required_area);
				}

				// For volume advanced
				if (isset($cart_item['pcv_product_type']) && 'pcv_volumeadv_type' === $cart_item['pcv_product_type']) {
					$unites = get_post_meta($cart_item['product_id'], '_ext_volumeadv_unit_meta', true);
					$varea_length = get_post_meta($cart_item['product_id'], '_ext_volumeadv_length_unit_meta', true);
					$varea_width = get_post_meta($cart_item['product_id'], '_ext_volumeadv_width_unit_meta', true);
					$varea_height = get_post_meta($cart_item['product_id'], '_ext_volumeadv_height_unit_meta', true);
					$required_volume = $cart_item['pcv_quantity_needed'];
					wc_add_order_item_meta($item_id, esc_html__('Total Required Volume', 'advance-pricing-calculator'), $required_volume . ' ' . $unites);
					wc_add_order_item_meta($item_id, esc_html__('Required Length', 'advance-pricing-calculator'), $cart_item['vvlength_measurement'] . ' ' . $varea_length);
					wc_add_order_item_meta($item_id, esc_html__('Required Width', 'advance-pricing-calculator'), $cart_item['vvwidth_measurement'] . ' ' . $varea_width);
					wc_add_order_item_meta($item_id, esc_html__('Required Height', 'advance-pricing-calculator'), $cart_item['vvheight_measurement'] . ' ' . $varea_height);
					wc_add_order_item_meta($item_id, 'pcv_quantity_needed', $required_volume);
				}
			}
		}
	}

	public function pc_extendons_vairable_support_callback() {

		global $post, $product;

		// GET PRIE CALCULATOR PRODUCT METAS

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
		$volume_LXWXH_label = get_post_meta($post->ID, '_ext_volumeadv_field_meta', true);

		/*---------------------------------------------*/
		/*-------- Getting product information --------*/
		/*---------------------------------------------*/

		// checking if tis variable product
		if ($product->is_type('variable') && 'yes' == $price_meta) {
			echo '<input type="hidden" name="new_variation_price" id="new_variation_price"/>';
			switch ($measurement_type) {

				// for weight
				case 'weight':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/variable/pcv_single.php';
					break;
				// for area
				case 'area':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/variable/pcv_single.php';
					break;
				// for length
				case 'length':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/variable/pcv_single.php';
					break;
				// for volume
				case 'volume':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/variable/pcv_single.php';
					break;
				case 'incremental_length':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/variable/pcv_single.php';
					break;
				// for area lw
				case 'area_lw':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/variable/pcv_double.php';
					break;
				// for room wall
				case 'wall':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/variable/pcv_double.php';
					break;

				case 'volumeadv':
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/variable/pcv_triple.php';
					break;

				default:
					echo 'Please Fill all data to display your Price Calculator Product';
					break;
			}

		}
	}

	public function pcv_select_tabs_show() {

		if ('product' != get_post_type()) {
			return;

		}
		?>

		<script type='text/javascript'>
			//hidding the ranges if its variable product
			jQuery(document).ready(function () {
				// first apply on load if its variable hide ranges
				if ('variable' == jQuery("#product-type").val()) {
					jQuery('.price_calculatorminmax_options').css('display', 'none');
					jQuery("#_select_measurement option[value='boxtiles']").remove();
				}

				// then in the other hand hide with onchage if its variable
				jQuery(document).on("change", "#product-type", function () {
					if ('variable' == jQuery(this).val()) {
						// jQuery("#price_calculator_option ul li:nth-child(2) a").css('display','none');
						jQuery("#_select_measurement option[value='boxtiles']").remove();
						jQuery('.price_calculatorminmax_options').css('display', 'none');
						jQuery("._mpc_replace_price_field ").show();
					}
					else if ('price_calculator' == jQuery(this).val()) {
						jQuery("._mpc_replace_price_field ").hide();
						jQuery("#price_calculator_option ul li:nth-child(2)").show();
						jQuery('.price_calculatorminmax_options').css('display', 'block');
						var $select = jQuery("#_select_measurement");
						if ($select.find('option[value="boxtiles"]').length === 0) {
							$select.append('<option value="boxtiles">Box Tiles</option>');
						}
					}
				});
			});
		</script>

		<?php
	}

	public function variable_scripts_sytles_enqueue() {

		global $post;

		$currency = get_woocommerce_currency();
		$post_id = isset($post) && is_object($post) ? $post->ID : get_the_ID();
		$measurement_type = get_post_meta($post_id, '_pc_measurement_type', true);
		// $measurement_type = get_post_meta($post->ID, '_pc_measurement_type', true);
		$price_meta = get_post_meta($post_id, '_ext_' . $measurement_type . '_price_meta', true);
		wp_enqueue_script('jquery');
		if ('none' != $measurement_type && 'no' !== $price_meta) {
			wp_enqueue_script('pc-var-frontend-js', plugins_url('../Scripts/front-var.js', __FILE__), false, PC_PCALCULATOR_VERSION);
		}
		wp_localize_script(
			'pc-var-frontend-js',
			'pcv_var_arguments',
			array(
				'woopb_nonce' => wp_create_nonce('ext_mix_nonce_action'),
				'vajax_url' => admin_url('admin-ajax.php'),
				'vcurr_pos' => get_option('woocommerce_currency_pos'),
				'vcurr_string' => get_woocommerce_currency_symbol($currency),
				'pcv_decimal' => wc_get_price_decimals(),
				'pcv_thou_sep' => wc_get_price_thousand_separator(),
				'pcv_decimal_sep' => wc_get_price_decimal_separator(),
				'pcv_type' => $measurement_type,
			)
		);
	}
	public function show_variation_stock( $data, $product, $variation ) {
		if (is_admin() || !$product->is_type('variable')) {
			return $data;
		}
		$parent_id = $product->get_id();
		$variation_id = $variation->get_id();
		$measurement_type = get_post_meta($parent_id, '_pc_measurement_type', true);
		$unit = get_post_meta($parent_id, '_ext_' . $measurement_type . '_unit_meta', true);
		$unit = $unit ? $unit : '';
		$stock_quantity = null;
		$variation_manage_stock = get_post_meta($variation_id, '_manage_stock', true);
		if ('yes' === $variation_manage_stock) {
			$variation_stock = get_post_meta($variation->get_id(), '_stock', true);
			if (is_numeric($variation_stock)) {
				$stock_quantity = $variation_stock;
			}
		} else {
			$parent_stock = get_post_meta($parent_id, '_stock', true);
			if ('yes' === get_post_meta($parent_id, '_manage_stock', true) && is_numeric($parent_stock)) {
				$stock_quantity = $parent_stock;
			}
		}
		if (null !== $stock_quantity && $stock_quantity >= 0) {
			$stock_message = sprintf(
				'%1$s %2$s left in stock',
				$stock_quantity,
				$unit
			);
			$data['availability_html'] = '<p class="pc-stock-message stock in-stock">' . esc_html($stock_message) . '</p>';
		}
		return $data;
	}
	public function pcv_validate_custom_stock_before_checkout() {
		// Group needed units by the stock-managing product ID
		$needed_by_product = array();

		foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
			if (empty($cart_item['pcv_quantity_needed'])) {
				continue;
			}

			$product = $cart_item['data'];
			$pcv_quantity_needed = floatval($cart_item['pcv_quantity_needed']);
			$quantity = $cart_item['quantity'];

			if ($pcv_quantity_needed <= 0 || $quantity <= 0) {
				continue;
			}

			$total_needed_for_item = $quantity * $pcv_quantity_needed;

			// === Determine which product manages the stock ===
			$stock_managing_product = null;

			if ($product->is_type('variation')) {
				if ($product->managing_stock()) {
					$stock_managing_product = $product;
					$parent = wc_get_product($product->get_parent_id());
					if ($parent) {
						if ($parent->managing_stock()) {
							$stock_managing_product = $parent;
						}
					}
				}
			} elseif ($product->managing_stock()) {
				$stock_managing_product = $product;
			}

			if (!$stock_managing_product || !$stock_managing_product->managing_stock() || $stock_managing_product->backorders_allowed()) {
				continue; // No strict stock check needed
			}

			$managing_id = $stock_managing_product->get_id();

			if (!isset($needed_by_product[$managing_id])) {
				$needed_by_product[$managing_id] = array(
					'product' => $stock_managing_product,
					'total_needed' => 0.0,
					'items' => array(), // Optional: collect item names for better message
				);
			}

			$needed_by_product[$managing_id]['total_needed'] += $total_needed_for_item;

			// Collect one representative cart item for unit label and name
			$needed_by_product[$managing_id]['sample_item'] = $cart_item;
		}

		// === Now validate each stock-managed product ===
		foreach ($needed_by_product as $data) {
			$managing_product = $data['product'];
			$total_needed = $data['total_needed'];
			$sample_item = $data['sample_item'];

			$current_stock = $managing_product->get_stock_quantity();
			if (!$current_stock) {
				$current_stock = 0;
			}


			// Optional: subtract held stock
			$held_stock = 0;
			if (get_option('woocommerce_hold_stock_minutes') > 0) {
				$held_stock = wc_get_held_stock_quantity($managing_product);
			}
			$available_stock = max(0, $current_stock - $held_stock);

			if ($available_stock < $total_needed) {
				$unit = $this->pcv_get_product_unit_label($managing_product->get_id(), $sample_item);
				$product_name = $managing_product->get_name(); // Parent or variation name
				$max_possible = floor($available_stock / 1); // Not per-item, just total available units
				$max_possible_units = number_format_i18n($max_possible, 2);

				wc_add_notice(
					sprintf(
						/* translators: 1: product name, 2: total needed, 3: unit, 4: available stock, 5: unit */
						__('Not enough stock for "%1$s". Total required across all items: %2$s%3$s (only %4$s%5$s available). Please reduce quantity in your cart.', 'advance-pricing-calculator'),
						$product_name,
						number_format_i18n($total_needed, 2),
						$unit,
						number_format_i18n($available_stock, 2),
						$unit
					),
					'error'
				);
			}
		}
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
	public function pcv_get_product_unit_label( $product_id, $cart_item = array(), $fallback = 'units' ) {
		$product_type = $cart_item['pcv_product_type'] ?? '';

		switch ($product_type) {
			case 'pcv_weight_product':
				$unit = get_post_meta($product_id, '_ext_weight_unit_meta', true);
				break;

			case 'pcv_wall_product':
				$unit = get_post_meta($product_id, '_ext_wall_unit_meta', true);
				break;

			case 'pcv_area_product':
				$unit = get_post_meta($product_id, '_ext_area_unit_meta', true);
				break;

			case 'pcv_area_lw_product':
				$unit = get_post_meta($product_id, '_ext_area_lw_unit_meta', true);
				break;
			case 'pcv_incremental_length_type':
				$unit = get_post_meta($product_id, '_ext_incremental_length_unit_meta', true);
				break;
			case 'pcv_length_product':
				$unit = get_post_meta($product_id, '_ext_length_unit_meta', true);
				break;

			case 'pcv_volume_product':
				$unit = get_post_meta($product_id, '_ext_volume_unit_meta', true);
				break;

			case 'pcv_volumeadv_product':
				$unit = get_post_meta($product_id, '_ext_volumeadv_unit_meta', true);
				if (!$unit) {
					$unit = get_post_meta($product_id, '_ext_volume_unit_meta', true);
				}
				break;

			case 'pcv_boxtiles_product':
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
	public function pcv_reduce_custom_stock_on_payment_complete( $order_id ) {
		$order = wc_get_order($order_id);
		if (!$order) {
			return;
		}
		foreach ($order->get_items() as $item) {
			$pcv_needed_per_item = $item->get_meta('pcv_quantity_needed');
			if (!$pcv_needed_per_item || $pcv_needed_per_item <= 0) {
				continue;
			}
			$quantity_ordered = $item->get_quantity();
			$product = $item->get_product();
			if (!$product) {
				continue;
			}
			$stock_product = $product; // default: the variation or simple product
			if ($product->is_type('variation')) {
				$parent = wc_get_product($product->get_parent_id());
				if ($parent && $parent->managing_stock() && !$product->managing_stock()) {
					$stock_product = $parent;
				}
			}
			if (!$stock_product->managing_stock()) {
				continue;
			}
			$total_custom_to_reduce = $quantity_ordered * floatval($pcv_needed_per_item);
			$total_custom_to_reduce = $total_custom_to_reduce - $quantity_ordered;
			wc_update_product_stock($stock_product, $total_custom_to_reduce, 'decrease');
		}
	}
}
new EXTENDONS_PRICE_CALCULATOR_VARIABLE_SUPPORT();
