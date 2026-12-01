<?php
woocommerce_wp_checkbox(array(
	'id' => '_ext_volume_price',
	'label' => __('Enable/Disable', 'advance-pricing-calculator'),
	'description' => __('Check this box to display per-unit pricing and enable calculated price fields', 'advance-pricing-calculator'),
	'value' => get_post_meta($post->ID, '_ext_volume_price_meta', true),
));

echo '<hr>';

woocommerce_wp_text_input(array(
	'id' => '_ext_volume_label',
	'label' => __('Volume Pricing Label', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'class' => 'ext-label-next-to-price',
	'description' => __('Label to display next to the product price (defaults to pricing unit)', 'advance-pricing-calculator'),
	'type' => 'text',
	'value' => get_post_meta($post->ID, '_ext_volume_label_meta', true),
));
echo '<p class="form-field supertags">';
printf(
	/* translators: %1$s = clickable [square], %2$s = clickable [cube] – do NOT translate the tags themselves */
	esc_html__('Insert: %1$s or %2$s for values like (m³,m²)', 'advance-pricing-calculator'),
	wp_kses(
		'<a href="#" class="apc_super_values" data-tag="&lt;sup&gt;2&lt;/sup&gt;">[square]</a>',
		array( 'a' => array( 'href' => array(), 'class' => array(), 'data-tag' => array() ) )
	),
	wp_kses(
		'<a href="#" class="apc_super_values" data-tag="&lt;sup&gt;3&lt;/sup&gt;">[cube]</a>',
		array( 'a' => array( 'href' => array(), 'class' => array(), 'data-tag' => array() ) )
	)
);
echo '</p>';
woocommerce_wp_text_input(array(
	'id' => '_ext_volume_field',
	'label' => __('Volume Label', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Volume input field label to display on the frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'value' => get_post_meta($post->ID, '_ext_volume_field_meta', true),
));
woocommerce_wp_select(array(
	'id' => '_ext_volume_input_type',
	'label' => __('Input Entry Type', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'class' => 'ext-input-entry-type',
	'description' => __('Select the method customers use to enter their values, either free-form input or restricted options.', 'advance-pricing-calculator'),
	'options' => array(
		'free_form' => __('Free-form Fractional Input', 'advance-pricing-calculator'),
		'limited_options' => __('Limited Fractional Options', 'advance-pricing-calculator'),
	),
	'value' => get_post_meta($post->ID, '_ext_volume_input_type', true),
));
$ext_volume_input_type = get_post_meta($post->ID, '_ext_volume_input_type', true);
woocommerce_wp_text_input(array(
	'id' => '_ext_limited_fraction_values_volume',
	'label' => __('Allowed Values', 'advance-pricing-calculator'),
	'desc_tip' => true,
	'description' => __('Enter the Allowed Values (comma-separated). Example: 0.25, 0.5, 0.75, 1', 'advance-pricing-calculator'),
	'value' => get_post_meta($post->ID, '_ext_limited_fraction_values_volume', true),
	'wrapper_class' => ( 'limited_options' !== $ext_volume_input_type ? 'form-field hidden-fraction' : 'form-field' ),
));

echo '<div class="min_max_fields">';
woocommerce_wp_text_input(array(
	'id' => 'min_volume_measurement',
	'label' => __('Min Measurement', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('set minimum measurement to restrict the user on frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'wrapper_class' => ( 'limited_options' === $ext_volume_input_type ? 'form-field hidden-fraction' : 'form-field' ),
	'value' => get_post_meta($post->ID, 'min_volume_measurement_meta', true),
));

woocommerce_wp_text_input(array(
	'id' => 'max_volume_measurement',
	'label' => __('Max Measurement', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('set maximum measurement to restrict the user on frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'wrapper_class' => ( 'limited_options' === $ext_volume_input_type ? 'form-field hidden-fraction' : 'form-field' ),
	'value' => get_post_meta($post->ID, 'max_volume_measurement_meta', true),
));
echo '</div>';

woocommerce_wp_select(array(
	'id' => '_ext_volume_unit',
	'label' => __('Volume Input Unit', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Unit to define Input pricing in', 'advance-pricing-calculator'),
	'options' => array(
		'' => __('None', 'advance-pricing-calculator'),
		'ml' => __('ml', 'advance-pricing-calculator'),
		'l' => __('l', 'advance-pricing-calculator'),
		'cu_m' => __('cu m', 'advance-pricing-calculator'),
		'cup' => __('cup', 'advance-pricing-calculator'),
		'pt' => __('pt', 'advance-pricing-calculator'),
		'qt' => __('qt', 'advance-pricing-calculator'),
		'gal' => __('gal', 'advance-pricing-calculator'),
		'fl_oz' => __('fl. oz.', 'advance-pricing-calculator'),
		'cu_in' => __('cu. in.', 'advance-pricing-calculator'),
		'cu_ft' => __('cu. ft.', 'advance-pricing-calculator'),
		'cu_yd' => __('cu. yd.', 'advance-pricing-calculator'),
	),
	'value' => get_post_meta($post->ID, '_ext_volume_unit_meta', true),
));

$volume_unit = get_post_meta($post->ID, '_ext_volume_unit_meta', true);
woocommerce_wp_checkbox(array(
	'id' => '_ext_volume_fractional_values',
	'label' => __('Enable fractional values', 'advance-pricing-calculator'),
	'description' => __('Allow cubic inch measurements with selectable fractions (e.g., 25 + 1/2).', 'advance-pricing-calculator'),
	'value' => get_post_meta($post->ID, '_ext_volume_fractional_meta', true),
	'wrapper_class' => ( 'cu_in' !== $volume_unit ? 'form-field hidden-fraction' : 'form-field' ),
));

$volume_fractional_enabled = get_post_meta($post->ID, '_ext_volume_fractional_meta', true);
woocommerce_wp_text_input(array(
	'id' => '_ext_volume_fractional_values_input',
	'label' => esc_html__('Allowed Inches Values', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => esc_html__('Enter comma-separated fractional values (e.g., 1/2, 2/3, 3/4)', 'advance-pricing-calculator'),
	'placeholder' => '1/2, 2/3, 3/4',
	'value' => !empty(get_post_meta($post->ID, '_ext_volume_fractional_values', true)) ? get_post_meta($post->ID, '_ext_volume_fractional_values', true) : get_post_meta($post->ID, '_pc_fractional_values', true),
	'wrapper_class' => ( 'cu_in' !== $volume_unit || 'yes' !== $volume_fractional_enabled ? 'form-field hidden-fraction' : 'form-field' ),
));

$unit = get_post_meta($post->ID, '_ext_volume_unit_meta', true);
$stock_description = __('Manage product stock based on the unit in which it is being sold. If unchecked, stock will be managed by default WooCommerce quantity.', 'advance-pricing-calculator');
if (!empty($unit)) {
	$stock_description = sprintf( /* translators: %s: units */ __('Manage product stock based on the unit in which it is being sold. If unchecked, stock will be managed by default WooCommerce quantity.', 'advance-pricing-calculator'), $unit);
}

woocommerce_wp_checkbox(array(
	'id' => '_pc_manage_stock_by_unit_volume',
	'label' => __('Manage stock', 'advance-pricing-calculator'),
	'description' => $stock_description,
	'value' => get_post_meta($post->ID, '_pc_manage_stock_by_unit_volume_meta', true),
));

?>
<p class="rest-pc-product">
	<button class="resetProducToSimple pc-btn" data-id="<?php echo filter_var($post->ID); ?>"
		data-type="<?php echo filter_var(get_post_meta($post->ID, '_pc_measurement_type', true)); ?>" type="button"
		data-pc-toggle="tooltip" data-pc-placement="top"
		title="<?php echo esc_html__('By Clicking this you can rest this product to normal..!', 'advance-pricing-calculator'); ?>">
		<i class="fa fa-refresh"></i>
		<?php echo esc_html__(' Reset to Normal', 'advance-pricing-calculator'); ?>
	</button>
</p>