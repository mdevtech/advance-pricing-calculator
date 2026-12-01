<?php
woocommerce_wp_checkbox(array(
	'id' => '_ext_area_lw_price',
	'label' => __('Enable/Disable', 'advance-pricing-calculator'),
	'description' => __('Check this box to display per-unit pricing and enable calculated price fields', 'advance-pricing-calculator'),
	'value' => get_post_meta($post->ID, '_ext_area_lw_price_meta', true),
));

echo '<hr>';

woocommerce_wp_text_input(array(
	'id' => '_ext_area_lw_field',
	'label' => __('Pricing Label', 'advance-pricing-calculator'),
	'class' => 'ext-label-next-to-price',
	'desc_tip' => 'true',
	'description' => __('Label to display next to the product price (defaults to pricing unit)', 'advance-pricing-calculator'),
	'type' => 'text',
	'value' => get_post_meta($post->ID, '_ext_area_lw_field_meta', true),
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
	'id' => '_ext_area_lw_label',
	'label' => __('Label', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Area input field label to display on the frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'value' => get_post_meta($post->ID, '_ext_area_lw_label_meta', true),
));

woocommerce_wp_select(array(
	'id' => '_ext_area_lw_unit',
	'label' => __('Pricing Unit', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Unit to define pricing in', 'advance-pricing-calculator'),
	'options' => array(
		'' => __('None', 'advance-pricing-calculator'),
		'sq_mm' => __('sq mm', 'advance-pricing-calculator'),
		'sq_cm' => __('sq cm', 'advance-pricing-calculator'),
		'sq_m' => __('sq m', 'advance-pricing-calculator'),
		'ha' => __('ha', 'advance-pricing-calculator'),
		'sq_km' => __('sq km', 'advance-pricing-calculator'),
		'sq_in' => __('sq. in.', 'advance-pricing-calculator'),
		'sq_ft' => __('sq. ft.', 'advance-pricing-calculator'),
		'sq_yd' => __('sq. yd.', 'advance-pricing-calculator'),
		'acs' => __('acs', 'advance-pricing-calculator'),
		'sq_mi' => __('sq. mi.', 'advance-pricing-calculator'),
	),
	'value' => get_post_meta($post->ID, '_ext_area_lw_unit_meta', true),
));

$unit = get_post_meta($post->ID, '_ext_area_lw_unit_meta', true);
$stock_description = __('Manage product stock based on the unit in which it is being sold. If unchecked, stock will be managed by default WooCommerce quantity.', 'advance-pricing-calculator');
if (!empty($unit)) {
	$stock_description = sprintf( /* translators: %s: units */ __('Manage product stock based on the unit in which it is being sold. If unchecked, stock will be managed by default WooCommerce quantity.', 'advance-pricing-calculator'), $unit);
}

woocommerce_wp_checkbox(array(
	'id' => '_pc_manage_stock_by_unit_area_lw',
	'label' => __('Manage stock', 'advance-pricing-calculator'),
	'description' => $stock_description,
	'value' => get_post_meta($post->ID, '_pc_manage_stock_by_unit_area_lw_meta', true),
));

echo '<hr>';

woocommerce_wp_text_input(array(
	'id' => '_ext_area_lw_length_label',
	'label' => __('Length Label', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Wall length input field label to display on the frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'value' => get_post_meta($post->ID, '_ext_area_lw_length_label_meta', true),
));

woocommerce_wp_select(array(
	'id' => '_ext_area_lw_length_unit',
	'label' => __('Length Units', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('The frontend wall length input field unit', 'advance-pricing-calculator'),
	'options' => array(
		'' => __('None', 'advance-pricing-calculator'),
		'mm' => __('mm', 'advance-pricing-calculator'),
		'cm' => __('cm', 'advance-pricing-calculator'),
		'm' => __('m', 'advance-pricing-calculator'),
		'km' => __('km', 'advance-pricing-calculator'),
		'in' => __('in', 'advance-pricing-calculator'),
		'ft' => __('ft', 'advance-pricing-calculator'),
		'yd' => __('yd', 'advance-pricing-calculator'),
		'mi' => __('mi', 'advance-pricing-calculator'),
	),
	'value' => get_post_meta($post->ID, '_ext_area_lw_length_unit_meta', true),
));

$length_unit = get_post_meta($post->ID, '_ext_area_lw_length_unit', true);
// Only show the checkbox if the saved unit is "in"
woocommerce_wp_checkbox(array(
	'id' => '_ext_area_lw_length_fractional_values',
	'label' => __('Enable fractional values', 'advance-pricing-calculator'),
	'description' => __('Allow inch measurements with selectable fractions (e.g., 25 + 1/2).', 'advance-pricing-calculator'),
	'value' => get_post_meta($post->ID, '_ext_area_lw_length_fractional_values', true),
	'wrapper_class' => ( 'in' !== $length_unit ? 'form-field hidden-fraction' : 'form-field' ),
));

$length_fractional_enabled = get_post_meta($post->ID, '_ext_area_lw_length_fractional_values', true);
woocommerce_wp_text_input(array(
	'id' => '_ext_area_lw_length_fractional_values_input',
	'label' => esc_html__('Allowed Inches Values', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => esc_html__('Enter comma-separated fractional values (e.g., 1/2, 2/3, 3/4)', 'advance-pricing-calculator'),
	'placeholder' => '1/2, 2/3, 3/4',
	'value' => !empty(get_post_meta($post->ID, '_ext_area_lw_length_fractional_values_data', true)) ? get_post_meta($post->ID, '_ext_area_lw_length_fractional_values_data', true) : get_post_meta($post->ID, '_pc_fractional_values', true),
	'wrapper_class' => ( 'in' !== $length_unit || 'yes' !== $length_fractional_enabled ? 'form-field hidden-fraction' : 'form-field' ),
));

woocommerce_wp_select(array(
	'id' => '_ext_area_lw_length_input_type',
	'label' => __('Input Entry Type', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'class' => 'ext-input-entry-type-multiple length',
	'description' => __('Select the method customers use to enter their values, either free-form input or restricted options.', 'advance-pricing-calculator'),
	'options' => array(
		'free_form' => __('Free-form Fractional Input', 'advance-pricing-calculator'),
		'limited_options' => __('Limited Fractional Options', 'advance-pricing-calculator'),
	),
	'value' => get_post_meta($post->ID, '_ext_area_lw_length_input_type', true),
));
$ext_area_lw_length_input_type = get_post_meta($post->ID, '_ext_area_lw_length_input_type', true);
woocommerce_wp_text_input(array(
	'id' => '_ext_limited_fraction_values_area_lw_length',
	'label' => __('Allowed Values', 'advance-pricing-calculator'),
	'desc_tip' => true,
	'description' => __('Enter the Allowed Values (comma-separated). Example: 0.25, 0.5, 0.75, 1', 'advance-pricing-calculator'),
	'value' => get_post_meta($post->ID, '_ext_limited_fraction_values_area_lw_length', true),
	'wrapper_class' => ( 'limited_options' !== $ext_area_lw_length_input_type ? 'form-field hidden-fraction' : 'form-field' ),
));
echo '<div class="min_max_fields">';
woocommerce_wp_text_input(array(
	'id' => 'arealw_min_length_meta',
	'label' => __('Min Measurement', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('set minimum measurement to restrict the user on frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'wrapper_class' => ( 'limited_options' === $ext_area_lw_length_input_type ? 'form-field hidden-fraction' : 'form-field' ),
	'value' => get_post_meta($post->ID, 'min_area_length_measurement_meta', true),
));

woocommerce_wp_text_input(array(
	'id' => 'arealw_max_length_meta',
	'label' => __('Max Measurement', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('set maximum measurement to restrict the user on frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'wrapper_class' => ( 'limited_options' === $ext_area_lw_length_input_type ? 'form-field hidden-fraction' : 'form-field' ),
	'value' => get_post_meta($post->ID, 'max_area_length_measurement_meta', true),
));
echo '</div>';
echo '<hr>';



woocommerce_wp_text_input(array(
	'id' => '_ext_area_lw_width_label',
	'label' => __('Width Label', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Room wall Width input field label to display on the frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'value' => get_post_meta($post->ID, '_ext_area_lw_width_label_meta', true),
));

woocommerce_wp_select(array(
	'id' => '_ext_area_lw_width_unit',
	'label' => __('Width Units', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('Room wall Width input field label to display on the frontend', 'advance-pricing-calculator'),
	'options' => array(
		'' => __('None', 'advance-pricing-calculator'),
		'mm' => __('mm', 'advance-pricing-calculator'),
		'cm' => __('cm', 'advance-pricing-calculator'),
		'm' => __('m', 'advance-pricing-calculator'),
		'km' => __('km', 'advance-pricing-calculator'),
		'in' => __('in', 'advance-pricing-calculator'),
		'ft' => __('ft', 'advance-pricing-calculator'),
		'yd' => __('yd', 'advance-pricing-calculator'),
		'mi' => __('mi', 'advance-pricing-calculator'),
	),
	'value' => get_post_meta($post->ID, '_ext_area_lw_width_unit_meta', true),
));
$width_unit = get_post_meta($post->ID, '_ext_area_lw_width_unit_meta', true);
// Only show the checkbox if the saved unit is "in"
woocommerce_wp_checkbox(array(
	'id' => '_ext_area_lw_width_fractional_values',
	'label' => __('Enable fractional values', 'advance-pricing-calculator'),
	'description' => __('Allow inch measurements with selectable fractions (e.g., 25 + 1/2).', 'advance-pricing-calculator'),
	'value' => get_post_meta($post->ID, '_ext_area_lw_width_fractional_values', true),
	'wrapper_class' => ( 'in' !== $width_unit ? 'form-field hidden-fraction' : 'form-field' ),
));

$width_fractional_enabled = get_post_meta($post->ID, '_ext_area_lw_width_fractional_values', true);
woocommerce_wp_text_input(array(
	'id' => '_ext_area_lw_width_fractional_values_input',
	'label' => esc_html__('Allowed Inches Values', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => esc_html__('Enter comma-separated fractional values (e.g., 1/2, 2/3, 3/4)', 'advance-pricing-calculator'),
	'placeholder' => '1/2, 2/3, 3/4',
	'value' => !empty(get_post_meta($post->ID, '_ext_area_lw_width_fractional_values_data', true)) ? get_post_meta($post->ID, '_ext_area_lw_width_fractional_values_data', true) : get_post_meta($post->ID, '_pc_fractional_values', true),
	'wrapper_class' => ( 'in' !== $width_unit || 'yes' !== $width_fractional_enabled ? 'form-field hidden-fraction' : 'form-field' ),
));
woocommerce_wp_select(array(
	'id' => '_ext_area_lw_width_input_type',
	'label' => __('Input Entry Type', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'class' => 'ext-input-entry-type-multiple width',
	'description' => __('Select the method customers use to enter their values, either free-form input or restricted options.', 'advance-pricing-calculator'),
	'options' => array(
		'free_form' => __('Free-form Fractional Input', 'advance-pricing-calculator'),
		'limited_options' => __('Limited Fractional Options', 'advance-pricing-calculator'),
	),
	'value' => get_post_meta($post->ID, '_ext_area_lw_width_input_type', true),
));
$ext_area_lw_width_input_type = get_post_meta($post->ID, '_ext_area_lw_width_input_type', true);
woocommerce_wp_text_input(array(
	'id' => '_ext_limited_fraction_values_area_lw_width',
	'label' => __('Allowed Values', 'advance-pricing-calculator'),
	'desc_tip' => true,
	'description' => __('Enter the Allowed Values (comma-separated). Example: 0.25, 0.5, 0.75, 1', 'advance-pricing-calculator'),
	'value' => get_post_meta($post->ID, '_ext_limited_fraction_values_area_lw_width', true),
	'wrapper_class' => ( 'limited_options' !== $ext_area_lw_width_input_type ? 'form-field hidden-fraction' : 'form-field' ),
));
echo '<div class="min_max_fields">';
woocommerce_wp_text_input(array(
	'id' => 'arealw_min_width_meta',
	'label' => __('Min Measurement', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('set minimum measurement to restrict the user on frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'wrapper_class' => ( 'limited_options' === $ext_area_lw_width_input_type ? 'form-field hidden-fraction' : 'form-field' ),
	'value' => get_post_meta($post->ID, 'min_area_width_measurement_meta', true),
));

woocommerce_wp_text_input(array(
	'id' => 'arealw_max_width_meta',
	'label' => __('Max Measurement', 'advance-pricing-calculator'),
	'desc_tip' => 'true',
	'description' => __('set maximum measurement to restrict the user on frontend', 'advance-pricing-calculator'),
	'type' => 'text',
	'wrapper_class' => ( 'limited_options' === $ext_area_lw_width_input_type ? 'form-field hidden-fraction' : 'form-field' ),
	'value' => get_post_meta($post->ID, 'max_area_width_measurement_meta', true),
));
echo '</div>';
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