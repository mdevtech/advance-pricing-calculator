<div class="pc-container">
	<?php
	$ext_volumeadv_length_input_type = get_post_meta($post->ID, '_ext_volumeadv_length_input_type', true);
	$ext_volumeadv_input_values_length = get_post_meta($post->ID, '_ext_limited_fraction_values_volumeadv_length', true);
	$ext_volumeadv_width_input_type = get_post_meta($post->ID, '_ext_volumeadv_width_input_type', true);
	$ext_volumeadv_input_values_width = get_post_meta($post->ID, '_ext_limited_fraction_values_volumeadv_width', true);
	$ext_volumeadv_height_input_type = get_post_meta($post->ID, '_ext_volumeadv_height_input_type', true);
	$ext_volumeadv_input_values_height = get_post_meta($post->ID, '_ext_limited_fraction_values_volumeadv_height', true);
	$min_volume_length = get_post_meta($post->ID, 'volumeadv_min_length_meta', true);
	$max_volume_length = get_post_meta($post->ID, 'volumeadv_max_length_meta', true);
	if (!empty($min_volume_length) && !empty($max_volume_length)) {
		?>
		<p class="min_max_error_message_length">
			<?php esc_html_e('Length should be between ', 'advance-pricing-calculator'); ?>
			<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_min_length_meta', true)); ?> to
			<?php
			echo filter_var(get_post_meta($post->ID, 'volumeadv_max_length_meta', true));
			echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_length_unit_meta', true));
			?>
		</p>
		<?php

	} else if (empty($min_volume_length)) {
		?>
			<p class="min_max_error_message_length">
			<?php esc_html_e('Length should be less than ', 'advance-pricing-calculator'); ?> 		<?php
						echo filter_var(get_post_meta($post->ID, 'volumeadv_max_length_meta', true));
						echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_length_unit_meta', true));
			?>
			</p>
		<?php
	} else if (empty($max_volume_length)) {
		?>
				<p class="min_max_error_message_length">
			<?php esc_html_e('Length should be greater than ', 'advance-pricing-calculator'); ?> 		<?php
						echo filter_var(get_post_meta($post->ID, 'volumeadv_min_length_meta', true));
						echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_length_unit_meta', true));
			?>
				</p>
		<?php
	}


	$min_volume_width = get_post_meta($post->ID, 'volumeadv_min_width_meta', true);
	$max_volume_width = get_post_meta($post->ID, 'volumeadv_max_width_meta', true);
	if (!empty($min_volume_width) && !empty($max_volume_width)) {
		?>
		<p class="min_max_error_message_width">
			<?php esc_html_e('Width should be between ', 'advance-pricing-calculator'); ?>
			<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_min_width_meta', true)); ?> to
			<?php
			echo filter_var(get_post_meta($post->ID, 'volumeadv_max_width_meta', true));
			echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_width_unit_meta', true));
			?>
		</p>
		<?php

	} else if (empty($min_volume_width)) {
		?>
			<p class="min_max_error_message_width">
			<?php esc_html_e('Width should be less than ', 'advance-pricing-calculator'); ?> 		<?php
						echo filter_var(get_post_meta($post->ID, 'volumeadv_max_width_meta', true));
						echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_width_unit_meta', true));
			?>
			</p>
		<?php
	} else if (empty($max_volume_width)) {
		?>
				<p class="min_max_error_message_width">
			<?php esc_html_e('Width should be greater than ', 'advance-pricing-calculator'); ?> 		<?php
						echo filter_var(get_post_meta($post->ID, 'volumeadv_min_width_meta', true));
						echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_width_unit_meta', true));
			?>
				</p>
		<?php
	}


	$min_volume_height = get_post_meta($post->ID, 'volumeadv_min_height_meta', true);
	$max_volume_height = get_post_meta($post->ID, 'volumeadv_max_height_meta', true);
	if (!empty($min_volume_height) && !empty($max_volume_height)) {
		?>
		<p class="min_max_error_message_height">
			<?php esc_html_e('Height should be between ', 'advance-pricing-calculator'); ?>
			<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_min_height_meta', true)); ?> to
			<?php
			echo filter_var(get_post_meta($post->ID, 'volumeadv_max_height_meta', true));
			echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_height_unit_meta', true));
			?>
		</p>
		<?php

	} else if (empty($min_volume_height)) {
		?>
			<p class="min_max_error_message_height">
			<?php esc_html_e('Height should be less than ', 'advance-pricing-calculator'); ?>
				<?php
				echo filter_var(get_post_meta($post->ID, 'volumeadv_max_height_meta', true));
				echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_height_unit_meta', true));
				?>
			</p>
		<?php
	} else if (empty($max_volume_height)) {
		?>
				<p class="min_max_error_message_height">
			<?php esc_html_e('Height should be greater than ', 'advance-pricing-calculator'); ?>
				<?php
				echo filter_var(get_post_meta($post->ID, 'volumeadv_min_height_meta', true));
				echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_height_unit_meta', true));
				?>
				</p>
		<?php
	}
	?>
	<table id="variable_product_table" style="display: none;" class="pc-table borderless">
		<tbody>
			<tr>
				<!-- //////////min_length////////// -->
				<?php
				if ('limited_options' !== $ext_volumeadv_length_input_type) {
					?>
					<input type="hidden"
						value="<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_min_length_meta', true)); ?>"
						id="volumeadv_min_length" />

					<!-- //////////max_length////////// -->
					<input type="hidden"
						value="<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_max_length_meta', true)); ?>"
						id="volumeadv_max_length" />
					<?php
				}
				if ('limited_options' !== $ext_volumeadv_width_input_type) {
					?>
					<!-- //////////min width////////// -->
					<input type="hidden"
						value="<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_min_width_meta', true)); ?>"
						id="volumeadv_min_width" />

					<!-- //////////max_width////////// -->
					<input type="hidden"
						value="<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_max_width_meta', true)); ?>"
						id="volumeadv_max_width" />
					<?php
				}
				if ('limited_options' !== $ext_volumeadv_height_input_type) {
					?>
					<!-- //////////min height////////// -->
					<input type="hidden"
						value="<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_min_height_meta', true)); ?>"
						id="volumeadv_min_height" />

					<!-- //////////max_height////////// -->
					<input type="hidden"
						value="<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_max_height_meta', true)); ?>"
						id="volumeadv_max_height" />
					<?php
				}
				?>
			</tr>
			<tr>
				<td>
					<div class="pc-form-group">
						<label><?php echo wp_kses_post($length_meta); ?></label>
					</div>
				</td>
				<td>
					<div class="pc-form-group">
						<?php
						$unit = get_post_meta($post->ID, '_ext_volumeadv_length_unit_meta', true);
						if ('limited_options' === $ext_volumeadv_length_input_type && !empty($ext_volumeadv_length_input_type)) {
							$options = array_filter(array_map('trim', explode(',', $ext_volumeadv_input_values_length)), static fn( $v ) => '' !== $v);
							echo '<select onchange="getRequiredQty()" name="vlength_qty_vol" class="pc-form-control pc_calculator_item_input" id="vlength_qty_vol">';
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
							printf('<input placeholder="%s" name="vlength_qty_vol" oninput="getRequiredQty()" class="pc-form-control pc_calculator_item_input" id="vlength_qty_vol" required type="text">', esc_attr($unit));
						}
						?>

					</div>
				</td>
			</tr>
			<tr>
				<td>
					<div class="pc-form-group">
						<label><?php echo wp_kses_post($width_meta); ?></label>
					</div>
				</td>
				<td>
					<div class="pc-form-group">
						<?php
						$unit = get_post_meta($post->ID, '_ext_volumeadv_width_unit_meta', true);
						if ('limited_options' === $ext_volumeadv_width_input_type && !empty($ext_volumeadv_width_input_type)) {
							$options = array_filter(array_map('trim', explode(',', $ext_volumeadv_input_values_width)), static fn( $v ) => '' !== $v);
							echo '<select onchange="getRequiredQty()" name="vwidth_qty_vol" class="pc-form-control pc_calculator_item_input" id="vwidth_qty_vol">';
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
							printf('<input placeholder="%s" name="vwidth_qty_vol" oninput="getRequiredQty()" class="pc-form-control pc_calculator_item_input" id="vwidth_qty_vol" required type="text">', esc_attr($unit));
						}
						?>
					</div>
				</td>
			</tr>
			<tr>
				<td>
					<div class="pc-form-group">
						<label><?php echo wp_kses_post($height_meta); ?></label>
					</div>
				</td>
				<td>
					<div class="pc-form-group price_fractional_div">
						<?php
						$unit = get_post_meta($post->ID, '_ext_volumeadv_height_unit_meta', true);
						if ('limited_options' === $ext_volumeadv_height_input_type && !empty($ext_volumeadv_height_input_type)) {
							$options = array_filter(array_map('trim', explode(',', $ext_volumeadv_input_values_height)), static fn( $v ) => '' !== $v);
							echo '<select onchange="getRequiredQty()" name="vheight_qty_vol" class="pc-form-control pc_calculator_item_input" id="vheight_qty_vol">';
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
							printf('<input placeholder="%s" name="vheight_qty_vol" oninput="getRequiredQty()" class="pc-form-control pc_calculator_item_input" id="vheight_qty_vol" required type="text">', esc_attr($unit));
						}
						$fraction_check = get_post_meta($post->ID, '_ext_vol_height_fractional_values', true);
						$fraction_values = get_post_meta($post->ID, '_ext_vol_height_fractional_values_data', true);

						if ('yes' == $fraction_check) {
							if (!empty($fraction_values)) {
								$fractions = array_map('trim', explode(',', $fraction_values));
								echo '<select class="pc-form-control pc_calculator_item_input" name="triple_height_fractional_quantity" id="triple_height_fractional_quantity" onchange="getRequiredQty()">';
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
						<?php echo wp_kses_post($volume_LXWXH_label); ?>
					</label>
				</td>
				<td class="price_calculation">
					<span id="result" class="ext_amount"></span>
				</td>
			</tr>
			<tr>
				<td>
					<label>
						<?php echo esc_html__('Product Price', 'advance-pricing-calculator'); ?>
					</label>
				</td>
				<td class="price_calculation">
					<span class="ext_amount">
						<span id="ext_amount">
						</span>
					</span>
					<input name="pcv_product_type" type="hidden"
						value="pcv_<?php echo filter_var($measurement_type); ?>_type" />
					<input type="hidden"
						value="<?php echo esc_attr(filter_var(get_post_meta($post->ID, '_ext_volumeadv_unit_meta', true))); ?>"
						id="pcv_triple_unit" />

					<input class="pc-form-control" name="pcv_quantity_needed" id="pcv_quantity_needed" type="hidden">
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