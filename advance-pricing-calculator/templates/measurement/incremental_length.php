<?php
woocommerce_wp_checkbox(array(
	'id' => '_ext_incremental_length_price',
	'label' => __('Enable/Disable', 'advance-pricing-calculator'),
	'description' => __('Check this box to display per-unit pricing and enable calculated price fields', 'advance-pricing-calculator'),
	'value' => get_post_meta($post->ID, '_ext_incremental_length_price_meta', true),
));

echo '<hr>';


woocommerce_wp_text_input(array(
	'id' => '_ext_incremental_length_field',
	'label' => __('Incremental Length Label', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Incremental length input field label to display on the frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'value' => get_post_meta($post->ID, '_ext_incremental_length_field_meta', true),
));

//////////////////////////// incremental value///////////////////////////

woocommerce_wp_text_input(array(
	'id' => '_ext_incremental_length_value',
	'label' => __('Incremental Value', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Set the Incremental value to the number of times you need to increment the input unit on the frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'value' => get_post_meta($post->ID, '_ext_incremental_length_value_meta', true),
));


echo '<div class="min_max_fields">';
woocommerce_wp_text_input(array(
	'id' => 'min_il_measurement',
	'label' => __('Min Measurement', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('set minimum measurement to restrict the user on frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'value' => get_post_meta($post->ID, 'min_il_measurement_meta', true),
));

woocommerce_wp_text_input(array(
	'id' => 'max_il_measurement',
	'label' => __('Max Measurement', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('set maximum measurement to restrict the user on frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'value' => get_post_meta($post->ID, 'max_il_measurement_meta', true),
));
echo '</div>';

woocommerce_wp_select(array(
	'id' => '_ext_incremental_length_unit',
	'label' => __('Incremental Length Input Unit', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Unit to define Input pricing in', 'advance-pricing-calculator'),
	'options' => array(
		'' => __('None', 'advance-pricing-calculator'),
		'm' => __('m', 'advance-pricing-calculator'),
		'ft' => __('ft', 'advance-pricing-calculator'),
		'yd' => __('yd', 'advance-pricing-calculator'),
	),
	'value' => get_post_meta($post->ID, '_ext_incremental_length_unit_meta', true),
));

$unit = get_post_meta($post->ID, '_ext_incremental_length_unit_meta', true);
$stock_description = __('Manage product stock based on the unit in which it is being sold. If unchecked, stock will be managed by default WooCommerce quantity.', 'advance-pricing-calculator');
if (!empty($unit)) {
	$stock_description = sprintf(/* translators: %s: units */ __('Manage product stock based on the unit in which it is being sold. If unchecked, stock will be managed by default WooCommerce quantity.', 'advance-pricing-calculator'), $unit);
}

woocommerce_wp_checkbox(array(
	'id' => '_pc_manage_stock_by_unit_incremental_length',
	'label' => __('Manage stock', 'advance-pricing-calculator'),
	'description' => $stock_description,
	'value' => get_post_meta($post->ID, '_pc_manage_stock_by_unit_incremental_length_meta', true),
));

woocommerce_wp_select(array(
	'id' => '_ext_incremental_length_output_unit',
	'label' => __('Incremental Length Output Unit', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Unit to define OutPut pricing in', 'advance-pricing-calculator'),
	'options' => array(
		'' => __('None', 'advance-pricing-calculator'),
		'm' => __('m', 'advance-pricing-calculator'),
		'ft' => __('ft', 'advance-pricing-calculator'),
		'yd' => __('yd', 'advance-pricing-calculator'),
	),
	'value' => get_post_meta($post->ID, '_ext_incremental_length_output_unit_meta', true),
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