<?php
if (!defined('ABSPATH')) {
	exit;
}// Exit if accessed directly
// ADMIN END PRICE CALCULATOR CLASS
class EXTENDONS_PRICE_CALCULATOR_ADMIN extends EXTENDONS_PRICE_CALCULATOR_MAIN {

	// constructor admin class
	public function __construct() {

		add_action('plugins_loaded', array( $this, 'pc_register_product_type' ));

		add_filter('product_type_selector', array( $this, 'pc_add_product_type_selector' ));

		add_filter('woocommerce_product_data_tabs', array( $this, 'pc_add_tabs' ));

		add_action('woocommerce_product_data_panels', array( $this, 'pc_tabs_content' ));

		add_action('admin_footer', array( $this, 'pc_select_tabs_show' ));

		// saving post meta for simple, measurement and variable only
		add_action('woocommerce_process_product_meta_price_calculator', array( $this, 'save_measurement_option_field' ));
		add_action('woocommerce_process_product_meta_variable', array( $this, 'save_measurement_option_field' ));
		add_action('woocommerce_process_product_meta', array( $this, 'save_measurement_option_field' ));
		add_filter('admin_enqueue_scripts', array( $this, 'pc_enqueue_admin_scripts_styles' ));
		add_action('woocommerce_process_product_meta', array( $this, 'pc_save_decimal_in_stock' ), 1);
		add_action('woocommerce_order_status_changed', array( $this, 'pc_restore_custom_stock_on_order_status_change' ), 10, 4);
		add_filter('woocommerce_order_item_get_formatted_meta_data', array( $this, 'hide_pcv_quantity_needed_meta' ), 10, 2);
	}

	/**
	 * Allow the stock to save the decimal values
	 *
	 */
	public function pc_save_decimal_in_stock( $post_id ) {
		$product = wc_get_product($post_id);
		if (!$product) {
			return;
		}
		$type = $product->get_type();
		$measurement_type = get_post_meta($post_id, '_pc_measurement_type', true);
		// Fixed: Added missing semicolon and closing parenthesis
		$unit = $measurement_type ? get_post_meta($post_id, '_ext_' . $measurement_type . '_unit_meta', true) : '';
		$allow_decimal = (
			( 'price_calculator' === $type ||
				( 'variable' === $type && !empty($measurement_type) && 'none' !== $measurement_type ) ) && '' !== $unit
		);
		if (isset($_POST['_stock'], $_POST['woocommerce_meta_nonce']) && $allow_decimal && wp_verify_nonce(sanitize_key($_POST['woocommerce_meta_nonce']), 'woocommerce_save_data')) {
			$stock = floatval(wp_unslash($_POST['_stock']));
			update_post_meta($post_id, '_stock', '' . floatval($stock));
		}
	}

	/**
	 * Register price calculator product type
	 *
	 */
	public function pc_register_product_type() {
		require_once PC_PCALCULATOR_INVOICES_DIR . '/Include/pc-product-type.php';
	}

	/**
	 * Register price calculator tab
	 *
	 */
	public function pc_add_product_type_selector( $types ) {
		$types['price_calculator'] = __('Measurement', 'advance-pricing-calculator');
		return $types;
	}

	/**
	 * Setting up price calculator tab
	 *
	 */
	public function pc_add_tabs( $tabs ) {

		$tabs['price_calculatortabs'] = array(
			'label' => __('Measurement', 'advance-pricing-calculator'),
			'target' => 'price_calculator_option',
			'class' => array( 'show_if_price_calculator', 'show_if_variable' ),
		);

		$tabs['price_calculatorminmax'] = array(
			'label' => __('Min/Max Quantity & Value', 'advance-pricing-calculator'),
			'target' => 'price_calculator_min_max',
			'class' => array( 'show_if_price_calculator', 'show_if_variable' ),
		);
		$tabs['price_calculatorshortocode'] = array(
			'label' => __('Measurement Shortcode', 'advance-pricing-calculator'),
			'target' => 'price_calculator_short_code',
			'class' => array( 'show_if_price_calculator', 'show_if_variable' ),
		);
		return $tabs;
	}

	/**
	 * Callback tab for product data type
	 *
	 */
	public function pc_tabs_content() {
		global $post;
		wp_nonce_field('ext_mix_nonce_action', 'ext_mix_nonce_field');
		?>
		<!-- general tab in which we have all the things -->
		<div id='price_calculator_option' class='panel pc-panel woocommerce_options_panel extmeasurement_table'>
			<div class="pc-row">
				<div class="pc-container" style="width: 100%;">

					<ul class="pc-nav pc-nav-tabs">
						<li class="pc-active">
							<a data-pc-toggle="tab" href="#pc_admin_setting">
								<i class="fa fa-cogs fa-2x" aria-hidden="true"></i>
								<?php esc_html_e('Measurement Settings', 'advance-pricing-calculator'); ?>

							</a>
						</li>
						<li>
							<a data-pc-toggle="tab" href="#pc_admin_ptable">
								<i class="fa fa-table fa-2x" aria-hidden="true"></i>
								<?php
								esc_html_e('Pricing Table', 'advance-pricing-calculator');
								?>

							</a>
						</li>
					</ul>
					<!-- ended or pc measurement -->

					<div class="pc-tab-content">
						<div id="pc_admin_setting" class="pc-tab-pane pc-active">
														<div class="notice notice-warning is-dismissible inline">
								<p>
								<?php
									echo esc_html__('Facing a technical problem? Submit a', 'advance-pricing-calculator') . ' <a href="https://woocommerce.com/my-account/contact-support/?select=measurement-price-cost-calculator#contact-us" target="_blank">' . esc_html__('support ticket', 'advance-pricing-calculator') . '</a> ' . esc_html__('now — our developers are ready to help.', 'advance-pricing-calculator');
								?>
								</p>
							</div>
							<?php

							woocommerce_wp_select(array(
								'id' => '_select_measurement',
								'label' => __('Mesurements', 'advance-pricing-calculator'),
								'desc_tip' => 'true',
								'description' => __('Select the product measurement to calculate quantity by or define pricing within', 'advance-pricing-calculator'),
								'options' => array(
									'none' => __('None', 'advance-pricing-calculator'),
									'weight' => __('Weight', 'advance-pricing-calculator'),
									'area' => __('Area', 'advance-pricing-calculator'),
									'incremental_length' => __('Incremental Length', 'advance-pricing-calculator'),
									'length' => __('Length', 'advance-pricing-calculator'),
									'volume' => __('Volume', 'advance-pricing-calculator'),
									'boxtiles' => __('Box Tiles', 'advance-pricing-calculator'),
									'area_lw' => __('Area (LxW)', 'advance-pricing-calculator'),
									'wall' => __('Room Walls', 'advance-pricing-calculator'),
									'volumeadv' => __('Volume (LxWxH)', 'advance-pricing-calculator'),
								),
								'value' => get_post_meta($post->ID, '_pc_measurement_type', true),
							));

							?>

							<!-- weight measurement section -->
							<div id="weight_measurement" class="weight box">
								<?php
								require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/measurement/weight-fields.php';
								?>
							</div>
							<!--Area measurement section-->
							<div id="area_measurement" class="area box">
								<?php
								require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/measurement/area-fields.php';
								?>
							</div>
							<!--Area measurement section-->
							<div id="length_measurement" class="length box">
								<?php
								require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/measurement/length-fields.php';
								?>
							</div>
							<!-- //////////// Incremental Length/////////////// -->

							<div id="incremental_length" class="increment_length box">
								<?php
								require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/measurement/incremental_length.php';
								?>
							</div>

							<!-- ////////////////////////////////////////////////// -->
							<!--Volume measurement section-->
							<div id="volume_measurement" class="volume box">
								<?php
								require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/measurement/volume-fields.php';
								?>
							</div>
							<!-- Area by box titles -->
							<div id="boxtiles_measurement" class="boxtiles box">
								<?php
								require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/measurement/area-box-fields.php';
								?>
							</div>
							<!-- Area length width -->
							<div id="area_lw_measurement" class="area_lw box">
								<?php
								require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/measurement/area-fieldlw.php';
								?>
							</div>
							<!-- Wall length width -->
							<div id="wall_measurement" class="wall box">
								<?php
								require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/measurement/wall.php';
								?>
							</div>
							<!-- Wall length width -->
							<div id="volumeadv_measurement" class="volumeadv box">
								<?php
								require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/measurement/volumeadv.php';
								?>
							</div>
						</div>
						<!-- selection measurement admin -->
						<div id="pc_admin_ptable" class="pc-tab-pane">
							<div class="pc-row">
								<div class="pc-container" style="width:100%">
									<?php require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/pricingtable/pricing-table.php'; ?>
								</div>
							</div>
						</div>
						<!-- setting data for measurement tabs -->
					</div>
					<!-- tab content ended -->
				</div>
				<!-- main container -->
			</div>
			<!-- row ended -->
		</div>
		<!-- end of first parent tab -->

		<!-- min max and minimum value tab -->
		<div id='price_calculator_min_max' class='panel pc-panel woocommerce_options_panel extmeasurement_table'>
			<div class="pc-row">
				<div class="pc-container" style="width: 100%;">
					<?php
					require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/min-max-values.php';
					?>
				</div>
			</div>
		</div>

		<div id="price_calculator_short_code"
			class="panel pc_shortcode_wrapper pc-panel woocommerce_options_panel extmeasurement_table">
			<?php
			require_once PC_PCALCULATOR_INVOICES_DIR . 'templates/shortcode.php';
			?>

		</div>

		<!-- end of first parent tab -->

		<?php
	}

	/**
	 * Showing other data tabs if price calcualtor price is on
	 *

	*/
	public function pc_select_tabs_show() {

		if ('product' != get_post_type()) {
			return;
		}
		?>

		<script type='text/javascript'>
			jQuery(document).ready(function () {
				jQuery('.inventory_options').addClass('show_if_price_calculator').show();
				jQuery('#inventory_product_data ._manage_stock_field').addClass('show_if_price_calculator').show();
				jQuery('#inventory_product_data ._sold_individually_field').parent().addClass('show_if_price_calculator').show();
				jQuery('#inventory_product_data ._sold_individually_field').addClass('show_if_price_calculator').show();
				var product_type = jQuery('#product-type').val();
				if ("price_calculator" == product_type) {
					jQuery('.price_calculatorminmax_options').addClass('show_if_price_calculator').show();
				}
				else {
					jQuery('.price_calculatorminmax_options').removeClass('show_if_price_calculator');

				}

			});
		</script>

		<?php
	}

	/**
	 * Saving product data for single product
	 *
	 */
	public function save_measurement_option_field( $post_id ) {
		$allowed_tags = array(
			'sup' => array(),
		);

		if (isset($_POST['ext_mix_nonce_field']) && !empty($_POST['ext_mix_nonce_field'])) {

			$retrieved_nonce = sanitize_text_field(wp_unslash($_POST['ext_mix_nonce_field']));
		} else {
			$retrieved_nonce = 0;
		}

		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {

			wp_die('Failed security check');
		}

		if (!current_user_can('edit_products')) {
			wp_die('Permission denied');
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		// add measurement type
		if (isset($_POST['_select_measurement'])) {
			update_post_meta($post_id, '_pc_measurement_type', sanitize_text_field(wp_unslash($_POST['_select_measurement'])));
		}


		/*---------------------------------------------*/
		/*-------- PRICE CALCULATOR WEIGHT ------------*/
		/*---------------------------------------------*/
		$saleunit_display = isset($_POST['_ext_weight_price']) ? 'yes' : 'no';
		if (isset($saleunit_display) && !empty($saleunit_display)) {
			update_post_meta($post_id, '_ext_weight_price_meta', $saleunit_display);
		}
		if (isset($_POST['_ext_weight_label']) && !empty($_POST['_ext_weight_label'])) {
			$value = wp_kses(wp_unslash($_POST['_ext_weight_label']), $allowed_tags);
			update_post_meta($post_id, '_ext_weight_label_meta', $value);
		}


		if (isset($_POST['_ext_weight_field']) && !empty($_POST['_ext_weight_field'])) {
			update_post_meta($post_id, '_ext_weight_field_meta', wp_kses(wp_unslash($_POST['_ext_weight_field']), $allowed_tags));
		}


		if (isset($_POST['_ext_weight_unit']) && !empty($_POST['_ext_weight_unit'])) {
			update_post_meta($post_id, '_ext_weight_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_weight_unit'])));
		}


		if (isset($_POST['_ext_weight_output']) && !empty($_POST['_ext_weight_output'])) {
			update_post_meta($post_id, '_ext_weight_output_meta', sanitize_text_field(wp_unslash($_POST['_ext_weight_output'])));
		}

		if (isset($_POST['min_weight_measurement'])) {
			update_post_meta($post_id, 'min_weight_measurement_meta', sanitize_text_field(wp_unslash($_POST['min_weight_measurement'])));
		}

		if (isset($_POST['max_weight_measurement'])) {
			update_post_meta($post_id, 'max_weight_measurement_meta', sanitize_text_field(wp_unslash($_POST['max_weight_measurement'])));
		}
		if (isset($_POST['_ext_weight_input_type'])) {
			update_post_meta($post_id, '_ext_weight_input_type', sanitize_text_field(wp_unslash($_POST['_ext_weight_input_type'])));
		}
		if (isset($_POST['max_weight_measurement']) && isset($_POST['_ext_limited_fraction_values_weight'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_weight', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_weight'])));
		}

		$manage_stock_by_unit_weight = isset($_POST['_pc_manage_stock_by_unit_weight']) ? 'yes' : 'no';
		update_post_meta($post_id, '_pc_manage_stock_by_unit_weight_meta', $manage_stock_by_unit_weight);

		/*---------------------------------------------*/
		/*-------- PRICE CALCULATOR AREA --------------*/
		/*---------------------------------------------*/
		$saleunit_display = isset($_POST['_ext_area_price']) ? 'yes' : 'no';
		if (isset($saleunit_display) && !empty($saleunit_display)) {
			update_post_meta($post_id, '_ext_area_price_meta', $saleunit_display);
		}

		if (isset($_POST['_ext_area_label']) && !empty($_POST['_ext_area_label'])) {
			$value = wp_kses(wp_unslash($_POST['_ext_area_label']), $allowed_tags);
			update_post_meta($post_id, '_ext_area_label_meta', $value);
		}

		if (isset($_POST['_ext_area_field']) && !empty($_POST['_ext_area_field'])) {
			update_post_meta($post_id, '_ext_area_field_meta', wp_kses(wp_unslash($_POST['_ext_area_field']), $allowed_tags));
		}


		if (isset($_POST['_ext_area_unit']) && !empty($_POST['_ext_area_unit'])) {
			update_post_meta($post_id, '_ext_area_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_area_unit'])));
		}
		$area_fractional_value = isset($_POST['_ext_area_fractional_values']) ? 'yes' : 'no';
		update_post_meta($post_id, '_ext_area_fractional_meta', $area_fractional_value);

		if (isset($_POST['_ext_area_fractional_values_input'])) {
			update_post_meta($post_id, '_ext_area_fractional_values', sanitize_text_field(wp_unslash($_POST['_ext_area_fractional_values_input'])));
		}
		if (isset($_POST['_ext_area_output']) && !empty($_POST['_ext_area_output'])) {
			update_post_meta($post_id, '_ext_area_output_meta', sanitize_text_field(wp_unslash($_POST['_ext_area_output'])));
		}

		if (isset($_POST['min_area_measurement'])) {
			update_post_meta($post_id, 'min_area_measurement_meta', sanitize_text_field(wp_unslash($_POST['min_area_measurement'])));
		}

		if (isset($_POST['max_area_measurement'])) {
			update_post_meta($post_id, 'max_area_measurement_meta', sanitize_text_field(wp_unslash($_POST['max_area_measurement'])));
		}

		if (isset($_POST['_ext_area_input_type'])) {
			update_post_meta($post_id, '_ext_area_input_type', sanitize_text_field(wp_unslash($_POST['_ext_area_input_type'])));
		}
		if (isset($_POST['_ext_limited_fraction_values_area'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_area', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_area'])));
		}

		$manage_stock_by_unit_area = isset($_POST['_pc_manage_stock_by_unit_area']) ? 'yes' : 'no';
		update_post_meta($post_id, '_pc_manage_stock_by_unit_area_meta', $manage_stock_by_unit_area);

		/*----------------------------------------------*/
		/*-------- PRICE CALCULATOR LENGTH -------------*/
		/*----------------------------------------------*/
		$saleunit_display = isset($_POST['_ext_length_price']) ? 'yes' : 'no';
		if (isset($saleunit_display) && !empty($saleunit_display)) {
			update_post_meta($post_id, '_ext_length_price_meta', $saleunit_display);
		}
		if (isset($_POST['_ext_length_label']) && !empty($_POST['_ext_length_label'])) {
			$value = wp_kses(wp_unslash($_POST['_ext_length_label']), $allowed_tags);
			update_post_meta($post_id, '_ext_length_label_meta', $value);
		}


		if (isset($_POST['_ext_length_field']) && !empty($_POST['_ext_length_field'])) {
			update_post_meta($post_id, '_ext_length_field_meta', wp_kses(wp_unslash($_POST['_ext_length_field']), $allowed_tags));
		}


		if (isset($_POST['_ext_length_unit']) && !empty($_POST['_ext_length_unit'])) {
			update_post_meta($post_id, '_ext_length_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_length_unit'])));
		}

		$fractional_check = isset($_POST['_ext_length_fractional_values']) ? 'yes' : 'no';
		update_post_meta($post_id, '_ext_length_fractional_meta', $fractional_check);

		if (isset($_POST['_ext_length_fractional_values_input'])) {
			update_post_meta($post_id, '_ext_length_fractional_values', sanitize_text_field(wp_unslash($_POST['_ext_length_fractional_values_input'])));
		}

		if (isset($_POST['_ext_length_output_unit']) && !empty($_POST['_ext_length_output_unit'])) {
			update_post_meta($post_id, '_ext_length_output_meta', sanitize_text_field(wp_unslash($_POST['_ext_length_output_unit'])));
		}

		if (isset($_POST['min_length_measurement'])) {
			update_post_meta($post_id, 'min_length_measurement_meta', sanitize_text_field(wp_unslash($_POST['min_length_measurement'])));
		}

		if (isset($_POST['max_length_measurement'])) {
			update_post_meta($post_id, 'max_length_measurement_meta', sanitize_text_field(wp_unslash($_POST['max_length_measurement'])));
		}
		if (isset($_POST['_ext_length_input_type'])) {
			update_post_meta($post_id, '_ext_length_input_type', sanitize_text_field(wp_unslash($_POST['_ext_length_input_type'])));
		}
		if (isset($_POST['_ext_limited_fraction_values_length'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_length', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_length'])));
		}

		$manage_stock_by_unit_length = isset($_POST['_pc_manage_stock_by_unit_length']) ? 'yes' : 'no';
		update_post_meta($post_id, '_pc_manage_stock_by_unit_length_meta', $manage_stock_by_unit_length);


		/*----------------------------------------------*/
		/*-------- PRICE CALCULATOR Incremental LENGTH -------------*/
		/*----------------------------------------------*/
		$saleunit_display = isset($_POST['_ext_incremental_length_price']) ? 'yes' : 'no';
		if (isset($saleunit_display) && !empty($saleunit_display)) {
			update_post_meta($post_id, '_ext_incremental_length_price_meta', $saleunit_display);
		}
		if (isset($_POST['_ext_incremental_length_field']) && !empty($_POST['_ext_incremental_length_field'])) {
			update_post_meta($post_id, '_ext_incremental_length_field_meta', wp_kses(wp_unslash($_POST['_ext_incremental_length_field']), $allowed_tags));
		}




		if (isset($_POST['_ext_incremental_length_unit']) && !empty($_POST['_ext_incremental_length_unit'])) {
			update_post_meta($post_id, '_ext_incremental_length_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_incremental_length_unit'])));
		}

		if (isset($_POST['_ext_incremental_length_value']) && !empty($_POST['_ext_incremental_length_value'])) {
			update_post_meta($post_id, '_ext_incremental_length_value_meta', sanitize_text_field(wp_unslash($_POST['_ext_incremental_length_value'])));
		}

		if (isset($_POST['_ext_incremental_length_output_unit']) && !empty($_POST['_ext_incremental_length_output_unit'])) {
			update_post_meta($post_id, '_ext_incremental_length_output_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_incremental_length_output_unit'])));
		}

		if (isset($_POST['min_il_measurement'])) {
			update_post_meta($post_id, 'min_il_measurement_meta', sanitize_text_field(wp_unslash($_POST['min_il_measurement'])));
		}
		if (isset($_POST['max_il_measurement'])) {
			update_post_meta($post_id, 'max_il_measurement_meta', sanitize_text_field(wp_unslash($_POST['max_il_measurement'])));
		}

		$manage_stock_by_unit_incremental_length = isset($_POST['_pc_manage_stock_by_unit_incremental_length']) ? 'yes' : 'no';
		update_post_meta($post_id, '_pc_manage_stock_by_unit_incremental_length_meta', $manage_stock_by_unit_incremental_length);
		/*----------------------------------------------*/
		/*-------- PRICE CALCULATOR VOLUME -------------*/
		/*----------------------------------------------*/
		$saleunit_display = isset($_POST['_ext_volume_price']) ? 'yes' : 'no';
		if (isset($saleunit_display) && !empty($saleunit_display)) {
			update_post_meta($post_id, '_ext_volume_price_meta', $saleunit_display);
		}
		if (isset($_POST['_ext_volume_label']) && !empty($_POST['_ext_volume_label'])) {
			$value = wp_kses(wp_unslash($_POST['_ext_volume_label']), $allowed_tags);
			update_post_meta($post_id, '_ext_volume_label_meta', $value);
		}


		if (isset($_POST['_ext_volume_field']) && !empty($_POST['_ext_volume_field'])) {
			update_post_meta($post_id, '_ext_volume_field_meta', wp_kses(wp_unslash($_POST['_ext_volume_field']), $allowed_tags));
		}


		if (isset($_POST['_ext_volume_unit']) && !empty($_POST['_ext_volume_unit'])) {
			update_post_meta($post_id, '_ext_volume_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_volume_unit'])));
		}

		if (isset($_POST['_ext_volume_Output_unit']) && !empty($_POST['_ext_volume_Output_unit'])) {
			update_post_meta($post_id, '_ext_volume_output_meta', sanitize_text_field(wp_unslash($_POST['_ext_volume_Output_unit'])));
		}
		if (isset($_POST['min_volume_measurement'])) {
			update_post_meta($post_id, 'min_volume_measurement_meta', sanitize_text_field(wp_unslash($_POST['min_volume_measurement'])));
		}
		if (isset($_POST['max_volume_measurement'])) {
			update_post_meta($post_id, 'max_volume_measurement_meta', sanitize_text_field(wp_unslash($_POST['max_volume_measurement'])));
		}

		if (isset($_POST['_ext_volume_input_type'])) {
			update_post_meta($post_id, '_ext_volume_input_type', sanitize_text_field(wp_unslash($_POST['_ext_volume_input_type'])));
		}
		if (isset($_POST['_ext_limited_fraction_values_volume'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_volume', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_volume'])));
		}

		$manage_stock_by_unit_volume = isset($_POST['_pc_manage_stock_by_unit_volume']) ? 'yes' : 'no';
		update_post_meta($post_id, '_pc_manage_stock_by_unit_volume_meta', $manage_stock_by_unit_volume);

		$fractional_check_vol = isset($_POST['_ext_volume_fractional_values']) ? 'yes' : 'no';
		update_post_meta($post_id, '_ext_volume_fractional_meta', $fractional_check_vol);

		if (isset($_POST['_ext_volume_fractional_values_input'])) {
			update_post_meta($post_id, '_ext_volume_fractional_values', sanitize_text_field(wp_unslash($_POST['_ext_volume_fractional_values_input'])));
		}
		/*----------------------------------------------*/
		/*-------- PRICE CALCULATOR BOXTILES -------------*/
		/*----------------------------------------------*/
		$saleunit_display = isset($_POST['_ext_boxtiles_price']) ? 'yes' : 'no';
		if (isset($saleunit_display) && !empty($saleunit_display)) {
			update_post_meta($post_id, '_ext_boxtiles_price_meta', $saleunit_display);
		}
		if (isset($_POST['_ext_boxtiles_label']) && !empty($_POST['_ext_boxtiles_label'])) {
			update_post_meta($post_id, '_ext_boxtiles_label_meta', wp_kses(wp_unslash($_POST['_ext_boxtiles_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_boxtiles_field']) && !empty($_POST['_ext_boxtiles_field'])) {
			$value = wp_kses(wp_unslash($_POST['_ext_boxtiles_field']), $allowed_tags);
			update_post_meta($post_id, '_ext_boxtiles_field_meta', $value);
		}

		if (isset($_POST['_ext_boxtiles_unit']) && !empty($_POST['_ext_boxtiles_unit'])) {
			update_post_meta($post_id, '_ext_boxtiles_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_boxtiles_unit'])));
		}

		if (isset($_POST['_ext_boxtiles_length_label']) && !empty($_POST['_ext_boxtiles_length_label'])) {
			update_post_meta($post_id, '_ext_boxtiles_length_label_meta', wp_kses(wp_unslash($_POST['_ext_boxtiles_length_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_boxtiles_length_unit']) && !empty($_POST['_ext_boxtiles_length_unit'])) {
			update_post_meta($post_id, '_ext_boxtiles_length_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_boxtiles_length_unit'])));
		}

		if (isset($_POST['_ext_boxtiles_length_label']) && !empty($_POST['_ext_boxtiles_length_label'])) {
			update_post_meta($post_id, '_ext_boxtiles_length_label_meta', wp_kses(wp_unslash($_POST['_ext_boxtiles_length_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_boxtiles_width_label']) && !empty($_POST['_ext_boxtiles_width_label'])) {
			update_post_meta($post_id, '_ext_boxtiles_width_label_meta', wp_kses(wp_unslash($_POST['_ext_boxtiles_width_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_boxtiles_width_unit']) && !empty($_POST['_ext_boxtiles_width_unit'])) {
			update_post_meta($post_id, '_ext_boxtiles_width_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_boxtiles_width_unit'])));
		}

		if (isset($_POST['_ext_boxtiles_persqft']) && !empty($_POST['_ext_boxtiles_persqft'])) {
			update_post_meta($post_id, '_ext_boxtiles_persqft', sanitize_text_field(wp_unslash($_POST['_ext_boxtiles_persqft'])));
		}

		if (isset($_POST['_ext_boxtiles_totalarea_covered']) && !empty($_POST['_ext_boxtiles_totalarea_covered'])) {
			update_post_meta($post_id, '_ext_boxtiles_totalarea_covered', sanitize_text_field(wp_unslash($_POST['_ext_boxtiles_totalarea_covered'])));
		}

		$manage_stock_by_unit_boxtiles = isset($_POST['_pc_manage_stock_by_unit_boxtiles']) ? 'yes' : 'no';
		update_post_meta($post_id, '_pc_manage_stock_by_unit_boxtiles_meta', $manage_stock_by_unit_boxtiles);

		/*----------------------------------------------*/
		/*-------- PRICE CALCULATOR AREA LENGTH/WIDTH -------------*/
		/*----------------------------------------------*/
		$saleunit_display = isset($_POST['_ext_area_lw_price']) ? 'yes' : 'no';
		if (isset($saleunit_display) && !empty($saleunit_display)) {
			update_post_meta($post_id, '_ext_area_lw_price_meta', $saleunit_display);
		}
		if (isset($_POST['_ext_area_lw_field']) && !empty($_POST['_ext_area_lw_field'])) {
			$value = wp_kses(wp_unslash($_POST['_ext_area_lw_field']), $allowed_tags);
			update_post_meta($post_id, '_ext_area_lw_field_meta', $value);
		}
		if (isset($_POST['_ext_area_lw_label']) && !empty($_POST['_ext_area_lw_label'])) {
			update_post_meta($post_id, '_ext_area_lw_label_meta', wp_kses(wp_unslash($_POST['_ext_area_lw_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_area_lw_unit']) && !empty($_POST['_ext_area_lw_unit'])) {
			update_post_meta($post_id, '_ext_area_lw_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_area_lw_unit'])));
		}
		if (isset($_POST['_ext_area_lw_length_label']) && !empty($_POST['_ext_area_lw_length_label'])) {
			update_post_meta($post_id, '_ext_area_lw_length_label_meta', wp_kses(wp_unslash($_POST['_ext_area_lw_length_label']), $allowed_tags));
		}
		if (isset($_POST['_ext_area_lw_length_unit']) && !empty($_POST['_ext_area_lw_length_unit'])) {
			update_post_meta($post_id, '_ext_area_lw_length_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_area_lw_length_unit'])));
		}
		$ext_area_lw_length_fractional_values = isset($_POST['_ext_area_lw_length_fractional_values']) ? 'yes' : 'no';
		update_post_meta($post_id, '_ext_area_lw_length_fractional_values', $ext_area_lw_length_fractional_values);

		if (isset($_POST['_ext_area_lw_length_fractional_values_input'])) {
			update_post_meta($post_id, '_ext_area_lw_length_fractional_values_data', sanitize_text_field(wp_unslash($_POST['_ext_area_lw_length_fractional_values_input'])));
		}

		if (isset($_POST['_ext_area_lw_length_input_type'])) {
			update_post_meta($post_id, '_ext_area_lw_length_input_type', sanitize_text_field(wp_unslash($_POST['_ext_area_lw_length_input_type'])));
		}
		if (isset($_POST['_ext_limited_fraction_values_area_lw_length'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_area_lw_length', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_area_lw_length'])));
		}
		$ext_area_lw_width_fractional_values = isset($_POST['_ext_area_lw_width_fractional_values']) ? 'yes' : 'no';
		update_post_meta($post_id, '_ext_area_lw_width_fractional_values', $ext_area_lw_width_fractional_values);

		if (isset($_POST['_ext_area_lw_width_fractional_values_input'])) {
			update_post_meta($post_id, '_ext_area_lw_width_fractional_values_data', sanitize_text_field(wp_unslash($_POST['_ext_area_lw_width_fractional_values_input'])));
		}

		if (isset($_POST['_ext_area_lw_width_label']) && !empty($_POST['_ext_area_lw_width_label'])) {
			update_post_meta($post_id, '_ext_area_lw_width_label_meta', wp_kses(wp_unslash($_POST['_ext_area_lw_width_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_area_lw_width_unit']) && !empty($_POST['_ext_area_lw_width_unit'])) {
			update_post_meta($post_id, '_ext_area_lw_width_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_area_lw_width_unit'])));
		}
		if (isset($_POST['arealw_min_length_meta'])) {
			update_post_meta($post_id, 'min_area_length_measurement_meta', sanitize_text_field(wp_unslash($_POST['arealw_min_length_meta'])));
		}
		if (isset($_POST['arealw_max_length_meta'])) {
			update_post_meta($post_id, 'max_area_length_measurement_meta', sanitize_text_field(wp_unslash($_POST['arealw_max_length_meta'])));
		}
		if (isset($_POST['arealw_min_width_meta'])) {
			update_post_meta($post_id, 'min_area_width_measurement_meta', sanitize_text_field(wp_unslash($_POST['arealw_min_width_meta'])));
		}
		if (isset($_POST['arealw_max_width_meta'])) {
			update_post_meta($post_id, 'max_area_width_measurement_meta', sanitize_text_field(wp_unslash($_POST['arealw_max_width_meta'])));
		}

		if (isset($_POST['_ext_area_lw_width_input_type'])) {
			update_post_meta($post_id, '_ext_area_lw_width_input_type', sanitize_text_field(wp_unslash($_POST['_ext_area_lw_width_input_type'])));
		}
		if (isset($_POST['_ext_limited_fraction_values_area_lw_width'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_area_lw_width', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_area_lw_width'])));
		}

		$manage_stock_by_unit_area_lw = isset($_POST['_pc_manage_stock_by_unit_area_lw']) ? 'yes' : 'no';
		update_post_meta($post_id, '_pc_manage_stock_by_unit_area_lw_meta', $manage_stock_by_unit_area_lw);

		/*----------------------------------------------*/
		/*-------- PRICE CALCULATOR ROOM WALLS -------------*/
		/*----------------------------------------------*/
		$saleunit_display = isset($_POST['_ext_wall_price']) ? 'yes' : 'no';
		if (isset($saleunit_display) && !empty($saleunit_display)) {
			update_post_meta($post_id, '_ext_wall_price_meta', $saleunit_display);
		}
		if (isset($_POST['_ext_wall_field']) && !empty($_POST['_ext_wall_field'])) {
			$value = wp_kses(wp_unslash($_POST['_ext_wall_field']), $allowed_tags);
			update_post_meta($post_id, '_ext_wall_field_meta', $value);
		}

		if (isset($_POST['_ext_wall_label']) && !empty($_POST['_ext_wall_label'])) {
			update_post_meta($post_id, '_ext_wall_label_meta', wp_kses(wp_unslash($_POST['_ext_wall_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_wall_unit']) && !empty($_POST['_ext_wall_unit'])) {
			update_post_meta($post_id, '_ext_wall_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_wall_unit'])));
		}

		if (isset($_POST['_ext_wall_length_label']) && !empty($_POST['_ext_wall_length_label'])) {
			update_post_meta($post_id, '_ext_wall_length_label_meta', wp_kses(wp_unslash($_POST['_ext_wall_length_label']), $allowed_tags));
		}
		if (isset($_POST['_ext_wall_length_unit']) && !empty($_POST['_ext_wall_length_unit'])) {
			update_post_meta($post_id, '_ext_wall_length_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_wall_length_unit'])));
		}
		$fractional_check = isset($_POST['_ext_room_wall_length_fractional_values']) ? 'yes' : 'no';
		update_post_meta($post_id, '_ext_room_wall_length_fractional_values', $fractional_check);

		if (isset($_POST['_ext_room_wall_length_fractional_values_input'])) {
			update_post_meta($post_id, '_ext_room_wall_length_fractional_values_data', sanitize_text_field(wp_unslash($_POST['_ext_room_wall_length_fractional_values_input'])));
		}

		if (isset($_POST['_ext_wall_length_input_type'])) {
			update_post_meta($post_id, '_ext_wall_length_input_type', sanitize_text_field(wp_unslash($_POST['_ext_wall_length_input_type'])));
		}
		if (isset($_POST['_ext_limited_fraction_values_wall_length'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_wall_length', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_wall_length'])));
		}

		if (isset($_POST['_ext_wall_width_label']) && !empty($_POST['_ext_wall_width_label'])) {
			update_post_meta($post_id, '_ext_wall_width_label_meta', wp_kses(wp_unslash($_POST['_ext_wall_width_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_wall_width_unit']) && !empty($_POST['_ext_wall_width_unit'])) {
			update_post_meta($post_id, '_ext_wall_width_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_wall_width_unit'])));
		}

		$fractional_check = isset($_POST['_ext_room_wall_width_fractional_values']) ? 'yes' : 'no';
		update_post_meta($post_id, '_ext_room_wall_width_fractional_values', $fractional_check);

		if (isset($_POST['_ext_room_wall_width_fractional_values_input'])) {
			update_post_meta($post_id, '_ext_room_wall_width_fractional_values_data', sanitize_text_field(wp_unslash($_POST['_ext_room_wall_width_fractional_values_input'])));
		}

		if (isset($_POST['wall_min_length'])) {
			update_post_meta($post_id, 'wall_min_length_meta', sanitize_text_field(wp_unslash($_POST['wall_min_length'])));
		}
		if (isset($_POST['wall_max_length'])) {
			update_post_meta($post_id, 'wall_max_length_meta', sanitize_text_field(wp_unslash($_POST['wall_max_length'])));
		}

		if (isset($_POST['wall_min_width'])) {
			update_post_meta($post_id, 'wall_min_width_meta', sanitize_text_field(wp_unslash($_POST['wall_min_width'])));
		}
		if (isset($_POST['wall_max_width'])) {
			update_post_meta($post_id, 'wall_max_width_meta', sanitize_text_field(wp_unslash($_POST['wall_max_width'])));
		}
		if (isset($_POST['_ext_wall_width_input_type'])) {
			update_post_meta($post_id, '_ext_wall_width_input_type', sanitize_text_field(wp_unslash($_POST['_ext_wall_width_input_type'])));
		}
		if (isset($_POST['_ext_limited_fraction_values_wall_width'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_wall_width', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_wall_width'])));
		}

		$manage_stock_by_unit_wall = isset($_POST['_pc_manage_stock_by_unit_wall']) ? 'yes' : 'no';
		update_post_meta($post_id, '_pc_manage_stock_by_unit_wall_meta', $manage_stock_by_unit_wall);

		/*----------------------------------------------*/
		/*-------- PRICE CALCULATOR VOLUME MULCH -------------*/
		/*----------------------------------------------*/
		$saleunit_display = isset($_POST['_ext_volumeadv_price']) ? 'yes' : 'no';
		if (isset($saleunit_display) && !empty($saleunit_display)) {
			update_post_meta($post_id, '_ext_volumeadv_price_meta', $saleunit_display);
		}
		if (isset($_POST['_ext_volumeadv_label']) && !empty($_POST['_ext_volumeadv_label'])) {
			$value = wp_kses(wp_unslash($_POST['_ext_volumeadv_label']), $allowed_tags);
			update_post_meta($post_id, '_ext_volumeadv_label_meta', $value);
		}

		if (isset($_POST['_ext_volumeadv_field']) && !empty($_POST['_ext_volumeadv_field'])) {
			update_post_meta($post_id, '_ext_volumeadv_field_meta', wp_kses(wp_unslash($_POST['_ext_volumeadv_field']), $allowed_tags));
		}

		if (isset($_POST['_ext_volumeadv_unit']) && !empty($_POST['_ext_volumeadv_unit'])) {
			update_post_meta($post_id, '_ext_volumeadv_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_volumeadv_unit'])));
		}

		if (isset($_POST['_ext_volumeadv_length_label']) && !empty($_POST['_ext_volumeadv_length_label'])) {
			update_post_meta($post_id, '_ext_volumeadv_length_label_meta', wp_kses(wp_unslash($_POST['_ext_volumeadv_length_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_volumeadv_length_unit']) && !empty($_POST['_ext_volumeadv_length_unit'])) {
			update_post_meta($post_id, '_ext_volumeadv_length_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_volumeadv_length_unit'])));
		}

		if (isset($_POST['_ext_volumeadv_length_input_type'])) {
			update_post_meta($post_id, '_ext_volumeadv_length_input_type', sanitize_text_field(wp_unslash($_POST['_ext_volumeadv_length_input_type'])));
		}
		if (isset($_POST['_ext_limited_fraction_values_volumeadv_length'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_volumeadv_length', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_volumeadv_length'])));
		}

		if (isset($_POST['_ext_volumeadv_width_label']) && !empty($_POST['_ext_volumeadv_width_label'])) {
			update_post_meta($post_id, '_ext_volumeadv_width_label_meta', wp_kses(wp_unslash($_POST['_ext_volumeadv_width_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_volumeadv_width_unit']) && !empty($_POST['_ext_volumeadv_width_unit'])) {
			update_post_meta($post_id, '_ext_volumeadv_width_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_volumeadv_width_unit'])));
		}

		if (isset($_POST['_ext_volumeadv_width_input_type'])) {
			update_post_meta($post_id, '_ext_volumeadv_width_input_type', sanitize_text_field(wp_unslash($_POST['_ext_volumeadv_width_input_type'])));
		}
		if (isset($_POST['_ext_limited_fraction_values_volumeadv_width'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_volumeadv_width', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_volumeadv_width'])));
		}
		if (isset($_POST['_ext_volumeadv_height_label']) && !empty($_POST['_ext_volumeadv_height_label'])) {
			update_post_meta($post_id, '_ext_volumeadv_height_label_meta', wp_kses(wp_unslash($_POST['_ext_volumeadv_height_label']), $allowed_tags));
		}

		if (isset($_POST['_ext_volumeadv_height_unit']) && !empty($_POST['_ext_volumeadv_height_unit'])) {
			update_post_meta($post_id, '_ext_volumeadv_height_unit_meta', sanitize_text_field(wp_unslash($_POST['_ext_volumeadv_height_unit'])));
		}
		$volume_height_fraction = isset($_POST['_ext_vol_height_fractional_values']) ? 'yes' : 'no';
		update_post_meta($post_id, '_ext_vol_height_fractional_values', $volume_height_fraction);

		if (isset($_POST['_ext_vol_height_fractional_values_input'])) {
			update_post_meta($post_id, '_ext_vol_height_fractional_values_data', sanitize_text_field(wp_unslash($_POST['_ext_vol_height_fractional_values_input'])));
		}

		// min and max length
		if (isset($_POST['volumeadv_min_length'])) {
			update_post_meta($post_id, 'volumeadv_min_length_meta', sanitize_text_field(wp_unslash($_POST['volumeadv_min_length'])));
		}

		if (isset($_POST['volumeadv_max_length'])) {
			update_post_meta($post_id, 'volumeadv_max_length_meta', sanitize_text_field(wp_unslash($_POST['volumeadv_max_length'])));
		}

		// min and max width 
		if (isset($_POST['volumeadv_min_width'])) {
			update_post_meta($post_id, 'volumeadv_min_width_meta', sanitize_text_field(wp_unslash($_POST['volumeadv_min_width'])));
		}

		if (isset($_POST['volumeadv_max_width'])) {
			update_post_meta($post_id, 'volumeadv_max_width_meta', sanitize_text_field(wp_unslash($_POST['volumeadv_max_width'])));
		}

		// min and max height
		if (isset($_POST['volumeadv_min_height'])) {
			update_post_meta($post_id, 'volumeadv_min_height_meta', sanitize_text_field(wp_unslash($_POST['volumeadv_min_height'])));
		}

		if (isset($_POST['volumeadv_max_height'])) {
			update_post_meta($post_id, 'volumeadv_max_height_meta', sanitize_text_field(wp_unslash($_POST['volumeadv_max_height'])));
		}

		if (isset($_POST['_ext_volumeadv_height_input_type'])) {
			update_post_meta($post_id, '_ext_volumeadv_height_input_type', sanitize_text_field(wp_unslash($_POST['_ext_volumeadv_height_input_type'])));
		}
		if (isset($_POST['_ext_limited_fraction_values_volumeadv_height'])) {
			update_post_meta($post_id, '_ext_limited_fraction_values_volumeadv_height', sanitize_text_field(wp_unslash($_POST['_ext_limited_fraction_values_volumeadv_height'])));
		}

		$manage_stock_by_unit_volumeadv = isset($_POST['_pc_manage_stock_by_unit_volumeadv']) ? 'yes' : 'no';
		update_post_meta($post_id, '_pc_manage_stock_by_unit_volumeadv_meta', $manage_stock_by_unit_volumeadv);

		/*---------------------------------------------*/
		/*-------- minimum maximum and minimum value fields product --------*/
		/*---------------------------------------------*/
		// if ( isset( $_POST['_pc_minimum_price']) && !empty($_POST['_pc_minimum_price'])) {
		$minimum_price = ( isset($_POST['_pc_minimum_price']) && !empty($_POST['_pc_minimum_price']) )
			? sanitize_text_field(wp_unslash($_POST['_pc_minimum_price'])) : '1';
		update_post_meta($post_id, '_pc_minimum_price', $minimum_price);



		if (isset($_POST['_pc_minimum_quantity'])) {
			update_post_meta($post_id, '_pc_minimum_quantity', sanitize_text_field(wp_unslash($_POST['_pc_minimum_quantity'])));
		}


		if (isset($_POST['_pc_maximum_quantity'])) {
			update_post_meta($post_id, '_pc_maximum_quantity', sanitize_text_field(wp_unslash($_POST['_pc_maximum_quantity'])));
		}


		// Global meta key is no longer needed as we use measurement-specific keys

		// price ragnes saving function
		if (isset($_POST['price_table'])) {
			$mo_new_data = map_deep(wp_unslash($_POST['price_table']), 'sanitize_text_field');
			// $mo_new_data = $_POST['price_table'];
			$reindex = array_values($mo_new_data);
			update_post_meta($post_id, '_pc_product_price_ranges', $reindex);

		}
		$mpc_replace_price = isset($_POST['_mpc_replace_price']) ? 'yes' : 'no';
		update_post_meta($post_id, '_mpc_replace_price', sanitize_text_field($mpc_replace_price));

		// Global meta key is no longer needed as we use measurement-specific keys
	}

	/**
	 * Enqueue the admin style scripts and styles
	 *
	 */
	public function pc_enqueue_admin_scripts_styles( $hook ) {
		if (!in_array($hook, array( 'post.php', 'post-new.php' ))) {
			return;
		}
		global $post;
		if ('product' !== $post->post_type) {
			return;
		}
		$product = wc_get_product($post->ID);
		$product_type = $product ? $product->get_type() : '';
		$measurement_type = get_post_meta($post->ID, '_pc_measurement_type', true);
		$unit = $measurement_type ? get_post_meta($post->ID, '_ext_' . $measurement_type . '_unit_meta', true)
			: '';
		// Enqueue + localize
		wp_enqueue_script('pc-backend-js', plugins_url('Scripts/back-end.js', __FILE__), array( 'jquery', 'pc-bootstrap-js' ), PC_PCALCULATOR_VERSION, true);
		wp_localize_script('pc-backend-js', 'pc_backend_js', array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'woopb_nonce' => wp_create_nonce('ext_backend_action'),
			'curr_pos' => get_option('woocommerce_currency_pos'),
			'pc_decimal' => wc_get_price_decimals(),
			'pc_thou_sep' => wc_get_price_thousand_separator(),
			'pc_decimal_sep' => wc_get_price_decimal_separator(),
			'product_type' => $product_type,
			'unit' => $unit,
			'measurement_type' => $measurement_type,
			'manage_stock_by_unit' => get_post_meta($post->ID, '_pc_manage_stock_by_unit_' . $measurement_type . '_meta', true),
		));

		$allow_decimal = (
			( 'price_calculator' === $product_type ||
				( 'variable' === $product_type && !empty($measurement_type) && 'none' !== $measurement_type ) ) && '' !== $unit
		);
		if ($allow_decimal) {
			remove_filter('woocommerce_stock_amount', 'intval');
			add_filter('woocommerce_stock_amount', 'floatval');
		}
	}

	public function pc_restore_custom_stock_on_order_status_change( $order_id, $old_status, $new_status, $order ) {
		$restore_statuses = array( 'cancelled', 'refunded', 'failed' );
		if (!in_array($new_status, $restore_statuses)) {
			return;
		}
		if (!$order instanceof WC_Order) {
			$order = wc_get_order($order_id);
			if (!$order) {
				return;
			}
		}
		$logger = wc_get_logger();
		if ('yes' === $order->get_meta('_custom_stock_restored', true)) {
			return;
		}

		foreach ($order->get_items('line_item') as $item) {
			$product = $item->get_product();
			if (!$product) {
				continue;
			}
			$ordered_qty = $item->get_quantity();
			$product_id = $product->get_id();
			$product_name = $product->get_name();
			// Determine stock-managed product
			$stock_product = null;
			$stock_location = 'none';
			if ($product->is_type('variation')) {
				$parent = wc_get_product($product->get_parent_id());
				if ($parent && $parent->managing_stock()) {
					$stock_product = $parent;
					$stock_location = 'parent_shared';
				} elseif ($product->managing_stock()) {
					$stock_product = $product;
					$stock_location = 'variation';
				}
			} elseif ($product->managing_stock()) {
				$stock_product = $product;
				$stock_location = 'simple';
			}

			if (!$stock_product) {
				continue;
			}
			// Get multiplier from order item meta
			$key = $product->is_type('variation') ? 'pcv_quantity_needed' : 'pc_quantity_needed';
			$item_meta = $item->get_meta_data();
			foreach ($item_meta as $meta) {
				if ($meta->key === $key) { // nosemgrep
					$raw_value = $meta->value;
					break;
				}
			}
			$multiplier = $raw_value;
			$qty_to_restore = ( $ordered_qty * $multiplier ) - $ordered_qty;
			if ($qty_to_restore <= 0) {
				continue;
			}
			$before = (float) get_post_meta($stock_product->get_id(), '_stock', true);
			$before = '' !== $before ? $before : 0.0;
			$after = $before + $qty_to_restore;
			wc_update_product_stock($stock_product, $qty_to_restore, 'increase', 'set');
			$logger->info(sprintf(
				'RESTORED | Order %d → %s | +%.3f units | %s (ID:%d) | Qty:%d × %.3f | Stock %.3f → %.3f | %s',
				$order_id,
				$new_status,
				$qty_to_restore,
				$product_name,
				$product_id,
				$ordered_qty,
				$multiplier,
				$before,
				$after,
				$stock_location
			), array( 'source' => 'custom-stock-restore' ));
		}
		$order->update_meta_data('_custom_stock_restored', 'yes');
		$order->save();
	}
	public function hide_pcv_quantity_needed_meta( $formatted_meta, $item ) {
		$hidden_keys = array(
			'pc_quantity_needed',   // for simple products
			'pcv_quantity_needed',  // for variable products
		);
		foreach ($formatted_meta as $key => $meta) {
			if (in_array($meta->key, $hidden_keys)) {
				unset($formatted_meta[$key]);
			}
		}
		return $formatted_meta;
	}
}
new EXTENDONS_PRICE_CALCULATOR_ADMIN();
