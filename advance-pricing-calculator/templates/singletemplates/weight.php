<?php
$ext_weight_input_type = get_post_meta($post->ID, '_ext_weight_input_type', true);
$ext_weight_input_values = get_post_meta($post->ID, '_ext_limited_fraction_values_weight', true);
?>
<div class="pc-container">
	<table id="pc_product_type_table" class="pc-table borderless">
		<tbody>
			<tr>
				<td>
					<div class="pc-form-group">
						<label for="pc_quantity_needed"><?php echo wp_kses_post( '' !== (string) $field_meta ? $field_meta : apply_filters( 'apc_label', '', 'measurement', array( 'unit' => $measurement_unit ) ) ); ?></label>
					</div>
				</td>
				<td>
					<div class="pc-form-group">
						<!-- ////////////////////////min and max measurement fields///////////////// -->
						<?php
						if ('limited_options' !== $ext_weight_input_type) {
							?>
							<input type="hidden" id="min_measurement" name="min_measurement"
								value="<?php echo filter_var(get_post_meta($post->ID, 'min_weight_measurement_meta', true)); ?>">
							<input type="hidden" id="max_measurement" name="max_measurement"
								value="<?php echo filter_var(get_post_meta($post->ID, 'max_weight_measurement_meta', true)); ?>">
							<?php
						}
						?>

						<!-- //////////////////////////////////////////////////////////////////////////////// -->

						<input type="hidden" id="minimum_price_val" name="minimum_price"
							value="<?php echo filter_var(get_post_meta($post->ID, '_pc_minimum_price', true)); ?>">
						<input type="hidden" id="measurement_type" name="measurement_type"
							value="<?php echo filter_var(get_post_meta($post->ID, '_pc_measurement_type', true)); ?>">
						<input type="hidden" id="weight_input_units" name="weight_input_units"
							value="<?php echo filter_var(get_post_meta($post->ID, '_ext_weight_unit_meta', true)); ?>">
						<input type="hidden" id="weight_output_units" name="weight_input_units"
							value="<?php echo filter_var(get_post_meta($post->ID, '_ext_weight_output_meta', true)); ?>">
						<?php
						// Only show the select if "Limited Fractional Options" is selected
						if ('limited_options' === $ext_weight_input_type && !empty($ext_weight_input_values)) {
							$options = array_filter(array_map('trim', explode(',', $ext_weight_input_values)), function ( $v ) {
								return '' !== $v;
							});
							$unit = get_post_meta($post->ID, '_ext_weight_unit_meta', true);
							echo '<select class="pc-form-control pc_calculator_item_input" name="pc_quantity_needed" id="pc_quantity_needed">';
							printf('<option value="">%s</option>', esc_html($unit));

							foreach ($options as $val) {
								$parts = explode('/', $val);
								$numeric_value = ( str_contains($val, '/') && count($parts) === 2 && 0 !== (float) $parts[1] )
									? (float) $parts[0] / (float) $parts[1]
									: (float) $val;
								printf(
									'<option value="%1$s">%2$s</option>',
									esc_attr($numeric_value),
									esc_html($val)
								);
							}
							echo '</select>';
						} else {
							printf(
								'<input class="pc-form-control pc_calculator_item_input" placeholder="%s" name="pc_quantity_needed" id="pc_quantity_needed" required type="text">',
								esc_attr(get_post_meta($post->ID, '_ext_weight_unit_meta', true))
							);
						}
						?>
						<input name="product_id" type="hidden" id="pc_against_postid"
							value="<?php echo filter_var($post->ID); ?>">
						<input name="pc_product_type" type="hidden"
							value="pc_<?php echo filter_var($measurement_type); ?>_product" />
					</div>
				</td>
			</tr>
			<?php
			$min_weight = get_post_meta($post->ID, 'min_weight_measurement_meta', true);
			$max_weight = get_post_meta($post->ID, 'max_weight_measurement_meta', true);
			if (!empty($min_weight) && !empty($max_weight)) {
				?>
				<p class="min_max_error_message"><?php ob_start(); ?>
					<?php esc_html_e('weight should be between ', 'advance-pricing-calculator'); ?>
					<?php echo filter_var(get_post_meta($post->ID, 'min_weight_measurement_meta', true)); ?> to
					<?php
					echo filter_var(get_post_meta($post->ID, 'max_weight_measurement_meta', true));
					echo filter_var(get_post_meta($post->ID, '_ext_weight_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_between', array( 'min' => get_post_meta( $post->ID, 'min_weight_measurement_meta', true ), 'max' => get_post_meta( $post->ID, 'max_weight_measurement_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_weight_unit_meta', true ) ) ) ); ?>
				</p>
				<?php

			} else if (empty($min_weight)) {
				?>
					<p class="min_max_error_message"><?php ob_start(); ?>
					<?php esc_html_e('weight should be less than ', 'advance-pricing-calculator'); ?> 		<?php
								echo filter_var(get_post_meta($post->ID, 'max_weight_measurement_meta', true));
								echo filter_var(get_post_meta($post->ID, '_ext_weight_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_max', array( 'max' => get_post_meta( $post->ID, 'max_weight_measurement_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_weight_unit_meta', true ) ) ) ); ?>
					</p>
				<?php
			} else if (empty($max_weight)) {
				?>
						<p class="min_max_error_message"><?php ob_start(); ?>
					<?php esc_html_e('weight should be greater than ', 'advance-pricing-calculator'); ?> 		<?php
								echo filter_var(get_post_meta($post->ID, 'min_weight_measurement_meta', true));
								echo filter_var(get_post_meta($post->ID, '_ext_weight_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_min', array( 'min' => get_post_meta( $post->ID, 'min_weight_measurement_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_weight_unit_meta', true ) ) ) ); ?>
						</p>
				<?php
			}
			?>

			<tr>
				<td>
					<label>
						<?php echo esc_html_e('Output Unit', 'advance-pricing-calculator'); ?>
					</label>
				</td>
				<td class="price_calculation">
					<span class="ext_amount">
						<span id="ext_amount">
						</span>
					</span>
				</td>
			</tr>
			<tr>
				<td>
					<label>
						<?php echo esc_html( apply_filters( 'apc_label', __( 'Price', 'advance-pricing-calculator' ), 'price' ) ); ?>
					</label>
				</td>
				<td class="price_calculation">
					<span class="ext_amount">
						<span id="ext_amounts">
						</span>
						<input type="hidden" name="get_mm" id="set_mm" value="">
						<input type="hidden" name="get_price" id="set_price" value="">
					</span>
				</td>
			</tr>
		</tbody>
	</table>
</div>

<?php
/**
 * Action hook to display the short description.
 *
 * @since 1.0.0
 */
do_action('pc_show_short_description');
?>