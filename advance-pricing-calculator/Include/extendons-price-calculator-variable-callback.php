<?php 
// Variable Product Support
if ( ! defined( 'ABSPATH' ) ) {
	exit; 
}// Exit if accessed directly
		
// MAIN CLASS PRICE CALCULATOR
class EXTENDONS_PRICE_CALCULATOR_VARIABLE_CALLBACK extends EXTENDONS_PRICE_CALCULATOR_VARIABLE_SUPPORT {
	
	// constructor main class
	public function __construct() {

		// min max fields for variable products and saving
		add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'pcv_add_minmax_to_variations' ), 10, 3 ); 
		add_action( 'woocommerce_save_product_variation', array( $this, 'pcv_save_minmax_variations' ), 10, 2 );

		add_action( 'wp_ajax_variable_simple_product_action', array( $this, 'variable_simple_callback' ));
		add_action( 'wp_ajax_nopriv_variable_simple_product_action', array( $this, 'variable_simple_callback' ));

		add_action( 'wp_ajax_variable_double_product_action', array( $this, 'variable_double_callback' ));
		add_action( 'wp_ajax_nopriv_variable_double_product_action', array( $this, 'variable_double_callback' ));
		
		add_action( 'wp_ajax_variable_vol3d_product_action', array( $this, 'variable_vol3d_callback' ));
		add_action( 'wp_ajax_nopriv_variable_vol3d_product_action', array( $this, 'variable_vol3d_callback' ));
	}

	public function pcv_add_minmax_to_variations( $loop, $variation_data, $variation ) {
		
		// Min value of variation if calculator
		woocommerce_wp_text_input( array( 
			'id' => '_pcv_minimum_value[' . $variation->ID . ']', 
			'desc_tip'    => 'true',
			'placeholder' => __( 'Enter Minimum Quantity', 'advance-pricing-calculator' ),
			'description' => __('Minimum Value Allowed to buy for this variation', 'advance-pricing-calculator'),
			'label' => __( 'Minimum Value', 'advance-pricing-calculator' ),
			'value' => get_post_meta( $variation->ID, '_pcv_minimum_value', true ),
		));  
		
		// Max value of variation if calculator
		woocommerce_wp_text_input( array( 
			'id' => '_pcv_maximum_value[' . $variation->ID . ']', 
			'desc_tip'    => 'true',
			'placeholder' => __( 'Enter Maximum Quantity', 'advance-pricing-calculator' ),
			'description' => __('Maximum Value Allowed to buy for this variation', 'advance-pricing-calculator'),
			'label' => __( 'Maximum Value', 'advance-pricing-calculator' ),
			'value' => get_post_meta( $variation->ID, '_pcv_maximum_value', true ),
		));   
	}

	public function pcv_save_minmax_variations( $post_id ) {

		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		// Nonce verification: WooCommerce uses its own nonces for variation saving.
		// If we're on a product edit page, woocommerce_meta_nonce should be set.
		if ( ! isset( $_POST['woocommerce_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
			return;
		}

		//phpcs:disable WordPress.Security.NonceVerification.Recommended
		if (isset($_REQUEST['_pcv_minimum_value'][ $post_id ])) {      
			$minimum_value = filter_var(wp_unslash($_REQUEST['_pcv_minimum_value'][ $post_id ]));
			update_post_meta( $post_id, '_pcv_minimum_value', esc_attr( $minimum_value ) );
		}
		
		if (isset($_REQUEST['_pcv_maximum_value'][ $post_id ])) {
			$maximum_value = filter_var(wp_unslash($_REQUEST['_pcv_maximum_value'][ $post_id ]));
			update_post_meta( $post_id, '_pcv_maximum_value', esc_attr( $maximum_value ) );
		}
		//phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	// for single variable
	public function variable_simple_callback() {

		if (!empty($_REQUEST['ext_mix_nonce_field'])) {

			$retrieved_nonce = sanitize_text_field(wp_unslash($_REQUEST['ext_mix_nonce_field']));
		} else {
			$retrieved_nonce = 0;
		}
		
		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {

			die('Failed security check');
		}

		if (isset($_POST['condition']) &&'variabe_simple_products_condition' == $_POST['condition'] || isset($_POST['variable_id']) || isset($_POST['total_value'] )) {

			// $total_quantity = filter_var(wp_unslash($_POST['total_value']));
			$total_quantity = isset($_POST['output_price']) ? filter_var(wp_unslash($_POST['output_price'])) : 0;
			$variable_product = new WC_Product_Variation(filter_var(wp_unslash($_POST['variable_id'])));
			$regular_price = $variable_product->get_regular_price();
			$sales_price = $variable_product->get_sale_price();
			$product_id = wp_get_post_parent_id(filter_var(wp_unslash($_POST['variable_id']), FILTER_SANITIZE_NUMBER_INT));
			$replace_price = get_post_meta($product_id, '_mpc_replace_price', true);
			if (empty($sales_price)) {
				 $price = $regular_price;
			} else {
				$price = $sales_price;
			}   
			$ranges_table = get_post_meta($product_id, '_pc_product_price_ranges', true);
			$ranges_table = is_array( $ranges_table ) ? $ranges_table : array();
			foreach ($ranges_table as $ranges) {
				if ($total_quantity >= $ranges['start_rang'] && $total_quantity <= $ranges['end_rang'] ) { 
					if (''== $ranges['sale_price_per_unit'] && '' ==  $ranges['price_per_unit']) {
						$pc_price = $price;
					} elseif ('' != $ranges['sale_price_per_unit'] ) {
						$pc_price = $ranges['sale_price_per_unit'];
					} else {
						$pc_price = $ranges['price_per_unit'];
					}   
				} 
			}
			if (!empty($pc_price)) {
				if ('yes' === $replace_price) {
					$price = $pc_price;
				} else {
					$price = $pc_price + $price;
				}
				 echo filter_var($price);
			} else {
				echo filter_var($price);
			}

		}
		 die();
	}

	// for double variable
	public function variable_double_callback() {

		if (!empty($_REQUEST['ext_mix_nonce_field'])) {

			$retrieved_nonce = sanitize_text_field(wp_unslash($_REQUEST['ext_mix_nonce_field']));
		} else {
			$retrieved_nonce = 0;
		}
		
		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {

			die('Failed security check');
		}

		if (isset($_POST['condition']) && 'variabe_double_products_condition' == $_POST['condition'] || isset($_POST['variable_id']) || isset($_POST['total_value'] )) {

			$total_quantity = filter_var(wp_unslash($_POST['total_value']));

			$variable_product = new WC_Product_Variation(filter_var(wp_unslash($_POST['variable_id'])));
			$product_id = wp_get_post_parent_id(filter_var(wp_unslash($_POST['variable_id']), FILTER_SANITIZE_NUMBER_INT));
			$regular_price = $variable_product->get_regular_price();
			$sales_price = $variable_product->get_sale_price();
			$replace_price = get_post_meta($product_id, '_mpc_replace_price', true);
			if (empty($sales_price)) {
				 $price = $regular_price;
			} else {
				$price = $sales_price;
			}   
			$ranges_table = get_post_meta($product_id, '_pc_product_price_ranges', true);
			$ranges_table = is_array( $ranges_table ) ? $ranges_table : array();
			foreach ($ranges_table as $ranges) {

				if ($total_quantity >= $ranges['start_rang'] && $total_quantity <= $ranges['end_rang'] ) { 
					if (''== $ranges['sale_price_per_unit'] && '' ==  $ranges['price_per_unit']) {
						$pc_price = $price;
					} elseif ('' != $ranges['sale_price_per_unit'] ) {
						$pc_price = $ranges['sale_price_per_unit'];
					} else {
						$pc_price = $ranges['price_per_unit'];
					}   
				} 
			}
			if (!empty($pc_price)) {
				if ('yes' === $replace_price) {
					$variation_price = $pc_price;
					$price = $total_quantity*$variation_price; // Apply quantity
				} else {
				$variation_price = $pc_price + $price; // Sum of pc_price and price
				$price = $total_quantity*$variation_price; // Apply quantity
				}
				echo json_encode(array( 'price' => filter_var($price), 'variation_price' => filter_var($variation_price) ));
			} else {
				$variation_price = $price; // Sum of pc_price and price
				$price = $price * $total_quantity; // Apply quantity to base price
				echo json_encode(array( 'price' => filter_var($price), 'variation_price' => filter_var($variation_price) ));
			}  

		}
		 die();
	}

	// for vol3d variable
	public function variable_vol3d_callback() {

		if (!empty($_REQUEST['ext_mix_nonce_field'])) {

			$retrieved_nonce = sanitize_text_field(wp_unslash($_REQUEST['ext_mix_nonce_field']));
		} else {
			$retrieved_nonce = 0;
		}
		
		if (!wp_verify_nonce($retrieved_nonce, 'ext_mix_nonce_action')) {

			die('Failed security check');
		}

		if (isset($_POST['condition']) &&'variabe_vol3d_products_condition' == $_POST['condition']|| isset($_POST['variable_id']) || isset($_POST['total_value'])) {

			$total_quantity = filter_var(wp_unslash($_POST['total_value']));

			$variable_product = new WC_Product_Variation(filter_var(wp_unslash($_POST['variable_id'])));
			$regular_price = $variable_product->get_regular_price();
			$sales_price = $variable_product->get_sale_price();
			$product_id = wp_get_post_parent_id(filter_var(wp_unslash($_POST['variable_id']), FILTER_SANITIZE_NUMBER_INT));
			$replace_price = get_post_meta($product_id, '_mpc_replace_price', true);
			if (empty($sales_price)) {
				 $price = $regular_price;
			} else {
				$price = $sales_price;
			}   
			$ranges_table = get_post_meta($product_id, '_pc_product_price_ranges', true);
			$ranges_table = is_array( $ranges_table ) ? $ranges_table : array();
			foreach ($ranges_table as $ranges) {

				if ($total_quantity >= $ranges['start_rang'] && $total_quantity <= $ranges['end_rang'] ) { 
					if (''== $ranges['sale_price_per_unit'] && '' ==  $ranges['price_per_unit']) {
						$pc_price = $price;
					} elseif ('' != $ranges['sale_price_per_unit'] ) {
						$pc_price = $ranges['sale_price_per_unit'];
					} else {
						$pc_price = $ranges['price_per_unit'];
					}   
				} 
			}
			if (!empty($pc_price)) {
				if ('yes' === $replace_price) {
					$variation_price = $pc_price;
					$price = $total_quantity*$variation_price; // Apply quantity
				} else {
				$variation_price = $pc_price + $price; // Sum of pc_price and price
				$price = $total_quantity*$variation_price; // Apply quantity
				}
				echo json_encode(array( 'price' => filter_var($price), 'variation_price' => filter_var($variation_price) ));
			} else {
				$variation_price = $price; // Sum of pc_price and price
				$price = $price * $total_quantity; // Apply quantity to base price
				echo json_encode(array( 'price' => filter_var($price), 'variation_price' => filter_var($variation_price) ));
			}  

		} 
		die();
	}

	public function main_scripts_sytles_enqueue() { 

		wp_enqueue_script('jquery');
	}
}
new EXTENDONS_PRICE_CALCULATOR_VARIABLE_CALLBACK();
