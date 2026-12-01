<div class="pc-container">
	<?php
	$measurement_type = wp_kses_post(get_post_meta($post->ID, '_pc_measurement_type', true));
	$ext_length_input_type = get_post_meta($post->ID, '_ext_' . $measurement_type . '_length_input_type', true);
	$ext_input_values_length = get_post_meta($post->ID, '_ext_limited_fraction_values_' . $measurement_type . '_length', true);
	$ext_width_input_type = get_post_meta($post->ID, '_ext_' . $measurement_type . '_width_input_type', true);
	$ext_input_values_width = get_post_meta($post->ID, '_ext_limited_fraction_values_' . $measurement_type . '_width', true);
	$fraction_check_length = get_post_meta($post->ID, '_ext_' . $measurement_type . '_length_fractional_values', true);
	$fraction_check_width = get_post_meta($post->ID, '_ext_' . $measurement_type . '_width_fractional_values', true);
	if ('wall' === $measurement_type) {
		$min_length = get_post_meta($post->ID, $measurement_type . '_min_length_meta', true);
		$max_length = get_post_meta($post->ID, $measurement_type . '_max_length_meta', true);
		$min_width = get_post_meta($post->ID, $measurement_type . '_min_width_meta', true);
		$max_width = get_post_meta($post->ID, $measurement_type . '_max_width_meta', true);
		$length_label = get_post_meta($post->ID, '_ext_' . $measurement_type . '_length_label_meta', true);
		$width_label = get_post_meta($post->ID, '_ext_' . $measurement_type . '_width_label_meta', true);
		$output_label = get_post_meta($post->ID, '_ext_' . $measurement_type . '_label_meta', true);
	} else {
		$measurement_type = 'area';
		$min_length = get_post_meta($post->ID, 'min_' . $measurement_type . '_length_measurement_meta', true);
		$max_length = get_post_meta($post->ID, 'max_' . $measurement_type . '_length_measurement_meta', true);
		$min_width = get_post_meta($post->ID, 'min_' . $measurement_type . '_width_measurement_meta', true);
		$max_width = get_post_meta($post->ID, 'max_' . $measurement_type . '_width_measurement_meta', true);
		$length_label = get_post_meta($post->ID, '_ext_area_lw_length_label_meta', true);
		$width_label = get_post_meta($post->ID, '_ext_area_lw_width_label_meta', true);
		$output_label = get_post_meta($post->ID, '_ext_area_lw_label_meta', true);
	}
	if (!empty($min_length) && !empty($max_length)) {
		?>
		<p class="min_max_error_message_length">
			<?php esc_html_e('Length should be between ', 'advance-pricing-calculator'); ?>
			<?php echo esc_html($min_length); ?> to
			<?php
			echo esc_html($max_length);
			echo esc_html(filter_var(get_post_meta($post->ID, '_ext_' . $measurement_type . '_length_unit_meta', true)));
			?>
		</p>
		<?php

	} else if (empty($min_length)) {
		?>
			<p class="min_max_error_message_length">
			<?php esc_html_e('Length should be less than ', 'advance-pricing-calculator'); ?>
			<?php echo esc_html($max_length); ?>
			<?php echo esc_html(filter_var(get_post_meta($post->ID, '_ext_' . $measurement_type . '_length_unit_meta', true))); ?>
			</p>
		<?php
	} else if (empty($max_length)) {
		?>
				<p class="min_max_error_message_length">
			<?php esc_html_e('Length should be greater than ', 'advance-pricing-calculator'); ?> 		<?php
						echo esc_html($min_length);
						echo esc_html(filter_var(get_post_meta($post->ID, '_ext_' . $measurement_type . '_length_unit_meta', true)));
			?>
				</p>
		<?php
	}


	if (!empty($min_width) && !empty($max_width)) {
		?>
		<p class="min_max_error_message_width">
			<?php esc_html_e('Width should be between ', 'advance-pricing-calculator'); ?>
			<?php echo esc_html($min_width); ?> to
			<?php
			echo esc_html($max_width);
			echo esc_html(filter_var(get_post_meta($post->ID, '_ext_' . $measurement_type . '_width_unit_meta', true)));
			?>
		</p>
		<?php

	} else if (empty($min_width)) {
		?>
			<p class="min_max_error_message_width">
			<?php esc_html_e('Width should be less than ', 'advance-pricing-calculator'); ?>
				<?php
				echo esc_html($max_width);
				echo esc_html(filter_var(get_post_meta($post->ID, '_ext_' . $measurement_type . '_width_unit_meta', true)));
				?>
			</p>
		<?php
	} else if (empty($max_width)) {
		?>
				<p class="min_max_error_message_width">
			<?php esc_html_e('Width should be greater than ', 'advance-pricing-calculator'); ?>
			<?php echo esc_html($min_width); ?>
			<?php echo esc_html(filter_var(get_post_meta($post->ID, '_ext_' . $measurement_type . '_width_unit_meta', true))); ?>
				</p>
		<?php
	}
	?>

	<table id="variable_product_table" style="display: none;" class="pc-table borderless">
		<tbody>
			<tr>
				<td>
					<?php
					$fields = array( 'length', 'width' );
					$measurement_type = filter_var(get_post_meta($post->ID, '_pc_measurement_type', true));
					foreach ($fields as $dimension) {
						// Set the meta key based on the measurement type and dimension
						if ('wall' === $measurement_type) {
							$min_meta_key = $measurement_type . '_min_' . $dimension . '_meta';
							$max_meta_key = $measurement_type . '_max_' . $dimension . '_meta';
							$pricing_unit_key = '_ext_' . $measurement_type . '_unit_meta';
							$fraction_check = get_post_meta($post->ID, '_ext_room_wall_' . $dimension . '_fractional_values', true);
						} else {
							$measurement_type_min_max = 'area';
							$min_meta_key = 'min_' . $measurement_type_min_max . '_' . $dimension . '_measurement_meta';
							$max_meta_key = 'max_' . $measurement_type_min_max . '_' . $dimension . '_measurement_meta';
							$pricing_unit_key = '_ext_area_lw_unit_meta';
							$fraction_check = get_post_meta($post->ID, '_ext_area_lw_' . $dimension . '_fractional_values', true);
						}
						$ext_input_type = get_post_meta($post->ID, '_ext_' . $measurement_type . '_' . $dimension . '_input_type', true);

						// Render the hidden fields for min and max dimensions
						if ('limited_options' !== $ext_input_type) {
							?>
							<input type="hidden"
								value="<?php echo esc_attr(filter_var(get_post_meta($post->ID, $min_meta_key, true))); ?>"
								id="arealw_min_<?php echo esc_attr($dimension); ?>_meta" />
							<input type="hidden"
								value="<?php echo esc_attr(filter_var(get_post_meta($post->ID, $max_meta_key, true))); ?>"
								id="arealw_max_<?php echo esc_attr($dimension); ?>_meta" />
							<?php
						}
						?>
						<input type="hidden"
							value="<?php echo esc_attr(filter_var(get_post_meta($post->ID, $pricing_unit_key, true))); ?>"
							id="pcv_double_unit" />

						<?php
					}
					?>
				</td>

			</tr>
			<tr>

				<td>
					<div class="pc-form-group">
						<label><?php echo wp_kses_post($length_label); ?></label>
					</div>
				</td>
				<td class="price_calculation">
					<div class="pc-form-group price_fractional_div">
						<?php
						$unit = get_post_meta($post->ID, '_ext_' . $measurement_type . '_length_unit_meta', true);
						if ('limited_options' === $ext_length_input_type && !empty($ext_length_input_type)) {
							$options = array_filter(array_map('trim', explode(',', $ext_input_values_length)), static fn( $v ) => '' !== $v);
							echo '<select name="vlength_qty_area" class="pc-form-control pc_calculator_item_input" id="vlength_qty_area" onchange="getRequiredQty()">';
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
							printf('<input placeholder="%s" name="vlength_qty_area" oninput="getRequiredQty()" class="pc-form-control pc_calculator_item_input" id="vlength_qty_area" required type="text">', esc_attr($unit));
						}
						if ('wall' === $measurement_type) {
							$fraction_values = get_post_meta($post->ID, '_ext_room_wall_length_fractional_values_data', true);
						} else {
							$fraction_values = get_post_meta($post->ID, '_ext_area_lw_length_fractional_values_data', true);
						}

						if ('yes' === $fraction_check_length) {
							if (!empty($fraction_values)) {
								$fractions = array_map('trim', explode(',', $fraction_values));
								echo '<select class="pc-form-control pc_calculator_item_input" name="double_length_fractional_quantity" id="double_length_fractional_quantity" onchange="getRequiredQty()">';
								foreach ($fractions as $fraction) {
									if (0 == $fraction) {
										echo '<option value="' . esc_attr($fraction) . '">' . esc_html($fraction) . '</option>';
									} else if (strpos($fraction, '/') !== false) {
										list($num, $den) = explode('/', $fraction);
										if (0 != $den) {
											$decimal = floatval($num) / floatval($den);
											echo '<option value="' . esc_attr($decimal) . '">' . esc_html($fraction) . '</option>';
										}
									}
								}
								echo '</select>';
							}
						}
						?>
					</div>
				</td>
			</tr>
			<tr>
				<td>
					<div class="pc-form-group">
						<label><?php echo wp_kses_post($width_label); ?></label>
					</div>
				</td>
				<td class="price_calculation">
					<div class="pc-form-group price_fractional_div">
						<?php
						$unit = get_post_meta($post->ID, '_ext_' . $measurement_type . '_width_unit_meta', true);
						if ('limited_options' === $ext_width_input_type && !empty($ext_width_input_type)) {
							$options = array_filter(array_map('trim', explode(',', $ext_input_values_width)), static fn( $v ) => '' !== $v);
							echo '<select name="vwidth_qty_area" class="pc-form-control pc_calculator_item_input" id="vwidth_qty_area" onchange="getRequiredQty()">';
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
							printf('<input placeholder="%s" name="vwidth_qty_area" oninput="getRequiredQty()" class="pc-form-control pc_calculator_item_input" id="vwidth_qty_area" required type="text">', esc_attr($unit));
						}
						if ('wall' === $measurement_type) {
							$fraction_values = get_post_meta($post->ID, '_ext_room_wall_width_fractional_values_data', true);
						} else {
							$fraction_values = get_post_meta($post->ID, '_ext_area_lw_width_fractional_values_data', true);
						}

						if ('yes' === $fraction_check_width) {
							if (!empty($fraction_values)) {
								$fractions = array_map('trim', explode(',', $fraction_values));
								echo '<select class="pc-form-control pc_calculator_item_input" name="double_width_fractional_quantity" id="double_width_fractional_quantity" onchange="getRequiredQty()">';
								foreach ($fractions as $fraction) {
									if (0 == $fraction) {
										echo '<option value="' . esc_attr($fraction) . '">' . esc_html($fraction) . '</option>';
									} else if (strpos($fraction, '/') !== false) {
										list($num, $den) = explode('/', $fraction);
										if (0 != $den) {
											$decimal = floatval($num) / floatval($den);
											echo '<option value="' . esc_attr($decimal) . '">' . esc_html($fraction) . '</option>';
										}
									}
								}
								echo '</select>';
							}
						}
						?>
					</div>
				</td>
			</tr>
			<tr>
				<td>
					<label>
						<label><?php echo wp_kses_post($output_label); ?></label>
					</label>
				</td>
				<td class="price_calculation">
					<span id="result" class="ext_amount"></span>
				</td>
			</tr>
			<tr>
				<td>
					<label>
						<?php esc_html_e('Product Price', 'advance-pricing-calculator'); ?>
					</label>
				</td>
				<td class="price_calculation">
					<span class="ext_amount">
						<span id="ext_amount">
						</span>
					</span>
					<input name="pcv_product_type" type="hidden"
						value="pcv_<?php echo esc_attr(filter_var($measurement_type)); ?>_type" />
					<input name="pcv_quantity_needed" type="hidden" id="pcv_quantity_needed" />
				</td>
			</tr>
		</tbody>
	</table>
</div>

<?php
/**
 * Action hook to display short description
 *
 * @since 1.0.0
 */
do_action('pc_show_short_description');
?>