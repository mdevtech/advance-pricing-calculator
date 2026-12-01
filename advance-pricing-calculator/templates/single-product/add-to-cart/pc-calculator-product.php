<?php
/**
 * Simple custom product
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $product;

/**
 * Action hook to add content before the add to cart form
 *
 * @since 1.0.0
 */
do_action( 'pc_before_add_to_cart_form' );

/**
 * Action hook to display the product title
 *
 * @since 1.0.0
 */
do_action('pc_show_title');

/**
 * Action hook to display the price after the title
 *
 * @since 1.0.0
 */
do_action('pc_showing_price_after_title'); 

/**
 * Action hook to display the product description
 *
 * @since 1.0.0
 */
do_action('pc_show_desc');

/**
 * Action hook to display the minimum price
 *
 * @since 1.0.0
 */
do_action('pc_showing_min_price');

/**
 * Removes the default WooCommerce single product excerpt.
 * This action removal prevents the default product short description
 * from being displayed in the single product summary.
 *
 * @since 1.0.0
 */
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 2);

/**
 * Filters the action URL for the add to cart form.
 *
 * @since 1.0.0
 * @param string $url The default form action URL (product permalink).
 */
$action_url = apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() );
?>
<form class="cart pc_add_to_cart_form" action="<?php echo esc_url($action_url); ?>" method="post" enctype='multipart/form-data'>
	<?php
	/**
	 * Action hook fired before the add to cart button in the price calculator form
	 *
	 * @since 1.0.0
	 */
	do_action( 'pc_before_add_to_cart_button' ); 
	
	/**
	 * Filters the minimum quantity for the product.
	 *
	 *  @since 1.0.0
	 * @param int  $min_value Minimum quantity.
	 * @param WC_Product $product   Product object.
	 */
	$min_value = apply_filters( 'woocommerce_quantity_input_min', 1, $product );

	/**
	* Filters the maximum quantity for the product.
	 *
	* @since 1.0.0
	* @param int|string $max_value Maximum quantity. Empty string if backorders allowed.
	* @param WC_Product $product   Product object.
	*/
	$max_value = apply_filters( 'woocommerce_quantity_input_max', $product->backorders_allowed() ? '' : $product->get_stock_quantity(), $product );

	if ( !$product->is_sold_individually() ) {
		woocommerce_quantity_input( array(
			'min_value' => $min_value,
			'max_value' => $max_value,
		)); 
	}

	?>
	<input name="ext_pc_in_stock" type="hidden" id="ext_pc_in_stock" value="<?php echo esc_attr( $product->get_stock_quantity() ); ?>">
	<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>" class="single_add_to_cart_button button alt wp-element-button"><?php echo esc_html( $product->single_add_to_cart_text() ); ?></button>

</form>
