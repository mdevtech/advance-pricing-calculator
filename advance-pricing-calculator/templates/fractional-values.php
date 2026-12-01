<?php 
woocommerce_wp_text_input( array(
	'id'            => '_pc_fractional_values',
	'label'         => esc_html__( 'Allowed Values', 'advance-pricing-calculator' ),
	'desc_tip'      => 'true',
	'description'   => esc_html__( 'Enter comma-separated fractional values (e.g., 1/2, 2/3, 3/4)', 'advance-pricing-calculator' ),
	'placeholder'   => '1/2, 2/3, 3/4',
	'value'         => get_post_meta( $post->ID, '_pc_fractional_values', true ),
) );
