<h3 class="pc_shortcode_title">
	<?php echo esc_html__( '📌 Use this shortcode to display the Pricing Table', 'advance-pricing-calculator' ); ?>
</h3>

<p class="pc_shortcode_description">
	<?php 
	echo esc_html__( 
		'If your single WooCommerce product page is created using a page builder (Elementor, WPBakery, Divi, etc.), you’ll need to manually insert our shortcode into the product template to display the WooCommerce pricing calculator.', 
		'advance-pricing-calculator' 
	); 
	?>
</p>

<div class="pc_shortcode_input_wrapper">
	<input type="text" id="pricing_shortcode" class="pc_shortcode_input" value="[pricing_calculator]" readonly>
	<input id="copy_shortcode" type="button" value="<?php echo esc_attr__( 'Copy', 'advance-pricing-calculator' ); ?>" class="pc_shortcode_button">
</div>
