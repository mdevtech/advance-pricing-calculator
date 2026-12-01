<div class="pc-container">
	<?php
	global $post;
	$measurement_type = get_post_meta($post->ID, '_pc_measurement_type', true);
	$ext_input_type = get_post_meta($post->ID, '_ext_' . $measurement_type . '_input_type', true);
	$ext_input_values = get_post_meta($post->ID, '_ext_limited_fraction_values_' . $measurement_type, true);
	if ('incremental_length' === $measurement_type) {
		$min_measurement = filter_var(get_post_meta($post->ID, 'min_il_measurement_meta', true));
		$max_measurement = filter_var(get_post_meta($post->ID, 'max_il_measurement_meta', true));
		$measurement_unit = filter_var(get_post_meta($post->ID, '_ext_' . $measurement_type . '_unit_meta', true));
	} else {
		$min_measurement = filter_var(get_post_meta($post->ID, 'min_' . $measurement_type . '_measurement_meta', true));
		$max_measurement = filter_var(get_post_meta($post->ID, 'max_' . $measurement_type . '_measurement_meta', true));
		$measurement_unit = filter_var(get_post_meta($post->ID, '_ext_' . $measurement_type . '_unit_meta', true));
	}
	if (!empty($min_measurement) && !empty($max_measurement)) {
		/* translators: 1: Measurement type 2: Minimum measurement 3: Maximum measurement 4: Measurement unit */
		echo '<p class="min_max_error_message">' . sprintf(esc_html__('%1$s should be between %2$s to %3$s%4$s', 'advance-pricing-calculator'), esc_html(ucfirst($measurement_type)), esc_html($min_measurement), esc_html($max_measurement), esc_html($measurement_unit)) . '</p>';
	} else if (empty($min_measurement)) {
		/* translators: 1: Measurement type 2: Maximum measurement 3: Measurement unit */
		echo '<p class="min_max_error_message">' . sprintf(esc_html__('%1$s should be less than %2$s%3$s', 'advance-pricing-calculator'), esc_html(ucfirst($measurement_type)), esc_html($max_measurement), esc_html($measurement_unit)) . '</p>';
	} else if (empty($max_measurement)) {
		/* translators: 1: Measurement type 2: Minimum measurement 3: Measurement unit */
		echo '<p class="min_max_error_message">' . sprintf(esc_html__('%1$s should be greater than %2$s%3$s', 'advance-pricing-calculator'), esc_html(ucfirst($measurement_type)), esc_html($min_measurement), esc_html($measurement_unit)) . '</p>';
	}

	?>
	<table id="variable_product_table" style="display: none;" class="pc-table borderless">
		<tr>
			<td>
				<div class="pc-form-group">
					<label><?php echo wp_kses(get_post_meta($post->ID, '_ext_' . $measurement_type . '_field_meta', true), array( 'sup' => array() )); ?></label>
				</div>
			</td>
			<td class="price_calculation">
				<div class="pc-form-group">

					<?php
					if ('incremental_length' != $measurement_type) {
						if ('limited_options' !== $ext_input_type) {
							echo '<input type="hidden" id="min_measurement" name="min_measurement" value="' . filter_var(get_post_meta($post->ID, 'min_' . $measurement_type . '_measurement_meta', true)) . '">';
							echo '<input type="hidden" id="max_measurement" name="max_measurement" value="' . filter_var(get_post_meta($post->ID, 'max_' . $measurement_type . '_measurement_meta', true)) . '">';
						}
					} else {
						echo '<input type="hidden" id="min_measurement" name="min_measurement" value="' . filter_var(get_post_meta($post->ID, 'min_il_measurement_meta', true)) . '">';

						echo '<input type="hidden" id="max_measurement" name="max_measurement" value="' . filter_var(get_post_meta($post->ID, 'max_il_measurement_meta', true)) . '">';

					}
					$weight_m = filter_var(get_post_meta($post->ID, '_pc_measurement_type', true));
					if ('weight' === $weight_m) {

						?>
						<input type="hidden" id="measurement_type" name="measurement_type"
							value="<?php echo filter_var(get_post_meta($post->ID, '_pc_measurement_type', true)); ?>">
						<input type="hidden" id="weight_input_units" name="weight_input_units"
							value="<?php echo filter_var(get_post_meta($post->ID, '_ext_weight_unit_meta', true)); ?>">
						<input type="hidden" id="weight_output_units" name="weight_input_units"
							value="<?php echo filter_var(get_post_meta($post->ID, '_ext_weight_output_meta', true)); ?>">
						<?php
					} else if ('length' === $weight_m) {

						?>

							<input type="hidden" id="measurement_type" name="measurement_type"
								value="<?php echo filter_var(get_post_meta($post->ID, '_pc_measurement_type', true)); ?>">
							<input type="hidden" id="_ext_length_unit_meta" name="_ext_length_unit_meta"
								value="<?php echo filter_var(get_post_meta($post->ID, '_ext_length_unit_meta', true)); ?>">
							<input type="hidden" id="_ext_length_output_meta" name="_ext_length_output_meta"
								value="<?php echo filter_var(get_post_meta($post->ID, '_ext_length_output_meta', true)); ?>">
						<?php

					} else if ('area' === $weight_m) {

						?>
								<input type="hidden" id="measurement_type" name="measurement_type"
									value="<?php echo filter_var(get_post_meta($post->ID, '_pc_measurement_type', true)); ?>">
								<input type="hidden" id="area_input_units" name="area_input_units"
									value="<?php echo filter_var(get_post_meta($post->ID, '_ext_area_unit_meta', true)); ?>">
								<input type="hidden" id="area_output_units" name="area_output_units"
									value="<?php echo filter_var(get_post_meta($post->ID, '_ext_area_output_meta', true)); ?>">
						<?php
					} elseif ('volume' === $weight_m) {

						?>
								<input type="hidden" id="measurement_type" name="measurement_type"
									value="<?php echo filter_var(get_post_meta($post->ID, '_pc_measurement_type', true)); ?>">
								<input type="hidden" id="_ext_volume_unit_meta" name="_ext_volume_unit_meta"
									value="<?php echo filter_var(get_post_meta($post->ID, '_ext_volume_unit_meta', true)); ?>">
								<input type="hidden" id="_ext_volume_output_meta" name="_ext_volume_output_meta"
									value="<?php echo filter_var(get_post_meta($post->ID, '_ext_volume_output_meta', true)); ?>">
						<?php
					} else if ('incremental_length' === $weight_m) {

						?>
									<input type="hidden" id="il_variation_id">
									<input type="hidden" id="incremental_value" name="incremental_value"
										value="<?php echo filter_var(get_post_meta($post->ID, '_ext_incremental_length_value_meta', true)); ?>">

									<input type="hidden" id="measurement_type" name="measurement_type"
										value="<?php echo filter_var(get_post_meta($post->ID, '_pc_measurement_type', true)); ?>">
									<input type="hidden" id="_ext_incremental_length_unit" name="_ext_incremental_length_unit"
										value="<?php echo filter_var(get_post_meta($post->ID, '_ext_incremental_length_unit_meta', true)); ?>">
									<input type="hidden" id="_ext_incremental_length_output_unit"
										name="_ext_incremental_length_output_unit"
										value="<?php echo filter_var(get_post_meta($post->ID, '_ext_incremental_length_output_unit_meta', true)); ?>">
									<div style="display:flex;">
										<input type="button" value="-" class="pc-form-control  v_minus">
										<input class="pc-form-control pc_calculator_item_input incremental_length"
											placeholder="<?php echo filter_var(get_post_meta($post->ID, '_ext_incremental_length_unit_meta', true)); ?>"
											name="pcv_quantity_needed" id="input_qty" required type="text" min="0"
											oninput="getRequiredQty()">
										<input type="button" value="+" class="pc-form-control v_plus">
									</div>
						<?php
					}
					if ('incremental_length' != $weight_m) {
						?>
						<div class="price_fractional_div">
							<?php
							// Only show the select if "Limited Fractional Options" is selected
							$unit = get_post_meta($post->ID, '_ext_' . $measurement_type . '_unit_meta', true);
							if ('limited_options' === $ext_input_type && !empty($ext_input_values)) {
								$options = array_filter(array_map('trim', explode(',', $ext_input_values)), function ( $v ) {
									return '' !== $v;
								});
								echo '<select class="pc-form-control" name="pcv_quantity_needed" id="input_qty" onchange="getRequiredQty()">';
								printf('<option value="">%s</option>', esc_html($unit));

								foreach ($options as $val) {
									$parts = explode('/', $val);
									$numeric_value = ( ( strpos($val, '/') !== false ) && count($parts) === 2 && 0 !== (float) $parts[1] )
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
									'<input placeholder="%s" class="pc-form-control" name="pcv_quantity_needed" required oninput="getRequiredQty()" type="text" id="input_qty">',
									esc_attr($unit)
								);
							}
							if ('length' === $weight_m) {
								$fraction_check = get_post_meta($post->ID, '_ext_length_fractional_meta', true);
								$fraction_values = get_post_meta($post->ID, '_ext_length_fractional_values', true);
								if (empty($fraction_values)) {
									$fraction_values = get_post_meta($post->ID, '_pc_fractional_values', true);
								}
								if ('yes' == $fraction_check) {
									if (!empty($fraction_values)) {
										$fractions = array_map('trim', explode(',', $fraction_values));
										echo '<select class="pc-form-control pc_calculator_item_input" name="var_length_fractional_quantity" id="var_length_fractional_quantity" onchange="getRequiredQty()">';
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
							} elseif ('area' === $weight_m) {
								$fraction_check = get_post_meta($post->ID, '_ext_area_fractional_meta', true);
								$fraction_values = get_post_meta($post->ID, '_ext_area_fractional_values', true);
								if (empty($fraction_values)) {
									$fraction_values = get_post_meta($post->ID, '_pc_fractional_values', true);
								}
								if ('yes' == $fraction_check) {
									if (!empty($fraction_values)) {
										$fractions = array_map('trim', explode(',', $fraction_values));
										echo '<select class="pc-form-control pc_calculator_item_input" name="var_area_fractional_quantity" id="var_area_fractional_quantity" onchange="getRequiredQty()">';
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
							} elseif ('volume' === $weight_m) {
								$fraction_check = get_post_meta($post->ID, '_ext_volume_fractional_meta', true);
								$fraction_values = get_post_meta($post->ID, '_ext_volume_fractional_values', true);
								if (empty($fraction_values)) {
									$fraction_values = get_post_meta($post->ID, '_pc_fractional_values', true);
								}
								if ('yes' == $fraction_check) {
									if (!empty($fraction_values)) {
										$fractions = array_map('trim', explode(',', $fraction_values));
										echo '<select class="pc-form-control pc_calculator_item_input" name="var_volume_fractional_quantity" id="var_volume_fractional_quantity" onchange="getRequiredQty()">';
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
							}
							?>
						</div>
						<?php
					}
					?>
					<input type="hidden" value="pcv_<?php echo filter_var($measurement_type); ?>_type"
						name="pcv_product_type">
				</div>
			</td>
		</tr>
		<tr>
			<td>
				<label>
					<?php echo esc_html__('Output Unit', 'advance-pricing-calculator'); ?>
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
					<?php echo esc_html__('Total Price', 'advance-pricing-calculator'); ?>
				</label>
			</td>
			<td class="price_calculation">
				<span class="totalprice" id="totalprice"></span>
			</td>
			<input type="hidden" name="get_mm" id="set_mm" value="">
			<input type="hidden" name="get_price" id="set_price" value="">
		</tr>
	</table>
	<?php
	if ('incremental_length' === $weight_m) {
		?>
		<p>
			<?php
			esc_html_e('This product can be bought in lengths multiple of ', 'advance-pricing-calculator');
			echo esc_html(filter_var(get_post_meta($post->ID, '_ext_incremental_length_value_meta', true)));
			?>
			using the incremental length box.
		</p>
		<?php
	}

	?>
</div>