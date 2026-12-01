<?php 

woocommerce_wp_text_input(array(
	'id'            => '_pc_minimum_price',
	'label'         => esc_html__( 'Price', 'advance-pricing-calculator' ),
	'desc_tip'      => 'true',
	'description'   => esc_html__( 'If your quantity not exist in ranges then this price will apply', 'advance-pricing-calculator' ),
	'type'          => 'text',
	'value'         => get_post_meta( $post->ID, '_pc_minimum_price', true ),
));

echo '<hr>';

woocommerce_wp_text_input(array(
	'id'            => '_pc_minimum_quantity',
	'label'         => esc_html__('Minimum quantity', 'advance-pricing-calculator' ),
	'desc_tip'      => 'true',
	'description'   => esc_html__( 'Set Minimum Quanity if you need for this product', 'advance-pricing-calculator' ),
	'value'         => get_post_meta( $post->ID, '_pc_minimum_quantity', true ),

));

woocommerce_wp_text_input(array(
	'id'            => '_pc_maximum_quantity',
	'label'         => esc_html__( 'Maximum quantity', 'advance-pricing-calculator' ),
	'desc_tip'      => 'true',
	'description'   => esc_html__( 'Set Maximum Quanity if you need for this product', 'advance-pricing-calculator' ),
	'value'         => get_post_meta( $post->ID, '_pc_maximum_quantity', true ),
));
