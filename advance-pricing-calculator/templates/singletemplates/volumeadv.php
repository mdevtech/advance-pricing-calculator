<?php
$ext_volumeadv_length_input_type = get_post_meta($post->ID, '_ext_volumeadv_length_input_type', true);
$ext_volumeadv_input_values_length = get_post_meta($post->ID, '_ext_limited_fraction_values_volumeadv_length', true);
$ext_volumeadv_width_input_type = get_post_meta($post->ID, '_ext_volumeadv_width_input_type', true);
$ext_volumeadv_input_values_width = get_post_meta($post->ID, '_ext_limited_fraction_values_volumeadv_width', true);
$ext_volumeadv_height_input_type = get_post_meta($post->ID, '_ext_volumeadv_height_input_type', true);
$ext_volumeadv_input_values_height = get_post_meta($post->ID, '_ext_limited_fraction_values_volumeadv_height', true);
?>
<div class="pc-container">
	<table id="pc_product_type_table" class="pc-table borderless">
		<tbody>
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
							$options = array_filter(array_map('trim', explode(',', $ext_volumeadv_input_values_length)), function ( $v ) {
								return '' !== $v;
							});
							echo '<select name="length_qty_vol" class="pc-form-control pc_calculator_item_input" id="length_qty_vol">';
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
							printf('<input placeholder="%s" name="length_qty_vol" class="pc-form-control pc_calculator_item_input" id="length_qty_vol" required type="text">', esc_attr($unit));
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
							$options = array_filter(array_map('trim', explode(',', $ext_volumeadv_input_values_width)), function ( $v ) {
								return '' !== $v;
							});
							$unit = get_post_meta($post->ID, '_ext_volumeadv_width_unit_meta', true);
							echo '<select name="width_qty_vol" class="pc-form-control pc_calculator_item_input" id="width_qty_vol">';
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
							printf('<input name="width_qty_vol" placeholder="" class="pc-form-control pc_calculator_item_input" id="width_qty_vol" required type="text">', esc_attr($unit));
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
							$options = array_filter(array_map('trim', explode(',', $ext_volumeadv_input_values_height)), function ( $v ) {
								return '' !== $v;
							});
							echo '<select name="height_qty_vol" class="pc-form-control pc_calculator_item_input" id="height_qty_vol">';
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
							printf('<input placeholder="%s" name="height_qty_vol" class="pc-form-control pc_calculator_item_input" id="height_qty_vol" required type="text">', esc_attr($unit));
						}
						$fraction_check = get_post_meta($post->ID, '_ext_vol_height_fractional_values', true);
						$fraction_values = get_post_meta($post->ID, '_ext_vol_height_fractional_values_data', true);
						if (empty($fraction_values)) {
							$fraction_values = get_post_meta($post->ID, '_pc_fractional_values', true);
						}

						if ('yes' === $fraction_check) {
							if (!empty($fraction_values)) {
								$fractions = array_map('trim', explode(',', $fraction_values));
								echo '<select class="pc-form-control pc_calculator_item_input" name="vol_height_fractional_quantity" id="vol_height_fractional_quantity">';
								printf('<option value="">%s</option>', esc_html__('Select fraction', 'advance-pricing-calculator'));
								foreach ($fractions as $fraction) {
									if ('' === $fraction) {
										continue;
									}
									if (strpos($fraction, '/') !== false) {
										$fraction_parts = explode(' ', trim($fraction), 2);
										if (2 === count($fraction_parts) && strpos($fraction_parts[1], '/') !== false) {
											$whole = (float) $fraction_parts[0];
											list($num, $den) = explode('/', $fraction_parts[1]);
										} else {
											$whole = 0;
											list($num, $den) = explode('/', $fraction);
										}
										$decimal = ( 0 != (float) $den ) ? $whole + ( (float) $num / (float) $den ) : $whole;
									} else {
										$decimal = (float) $fraction;
									}
									echo '<option value="' . esc_attr($decimal) . '">' . esc_html($fraction) . '</option>';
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
						<?php echo esc_html( apply_filters( 'apc_label', __( 'Price', 'advance-pricing-calculator' ), 'price' ) ); ?>
					</label>
				</td>
				<td class="price_calculation">
					<span class="ext_amount">
						<span id="ext_amount">
						</span>
					</span>
					<input name="product_id" type="hidden" id="pc_against_postid"
						value="<?php echo filter_var($post->ID); ?>">
					<input name="pc_product_type" type="hidden"
						value="pc_<?php echo filter_var($measurement_type); ?>_product" />
					<input class="pc-form-control" name="pc_quantity_needed" id="pc_quantity_needed" type="hidden">
					<input type="hidden"
						value="<?php echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_unit_meta', true)); ?>"
						id="_ext_volumeadv_unit_meta_front" />
					<input class="pc-form-control" name="total_amount" id="total_amount" type="hidden">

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
				</td>
			</tr>
			<?php
			$min_volume_length = get_post_meta($post->ID, 'volumeadv_min_length_meta', true);
			$max_volume_length = get_post_meta($post->ID, 'volumeadv_max_length_meta', true);
			if (!empty($min_volume_length) && !empty($max_volume_length)) {
				?>
				<p class="min_max_error_message_length"><?php ob_start(); ?>
					<?php esc_html_e('Length should be between ', 'advance-pricing-calculator'); ?>
					<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_min_length_meta', true)); ?> to
					<?php
					echo filter_var(get_post_meta($post->ID, 'volumeadv_max_length_meta', true));
					echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_length_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_between', array( 'min' => get_post_meta( $post->ID, 'volumeadv_min_length_meta', true ), 'max' => get_post_meta( $post->ID, 'volumeadv_max_length_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_volumeadv_length_unit_meta', true ) ) ) ); ?>
				</p>
				<?php

			} else if (empty($min_volume_length)) {
				?>
					<p class="min_max_error_message_length"><?php ob_start(); ?>
					<?php esc_html_e('Length should be less than ', 'advance-pricing-calculator'); ?> 		<?php
								echo filter_var(get_post_meta($post->ID, 'volumeadv_max_length_meta', true));
								echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_length_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_max', array( 'max' => get_post_meta( $post->ID, 'volumeadv_max_length_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_volumeadv_length_unit_meta', true ) ) ) ); ?>
					</p>
				<?php
			} else if (empty($max_volume_length)) {
				?>
						<p class="min_max_error_message_length"><?php ob_start(); ?>
					<?php esc_html_e('Length should be greater than ', 'advance-pricing-calculator'); ?> 		<?php
								echo filter_var(get_post_meta($post->ID, 'volumeadv_min_length_meta', true));
								echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_length_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_min', array( 'min' => get_post_meta( $post->ID, 'volumeadv_min_length_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_volumeadv_length_unit_meta', true ) ) ) ); ?>
						</p>
				<?php
			}


			$min_volume_width = get_post_meta($post->ID, 'volumeadv_min_width_meta', true);
			$max_volume_width = get_post_meta($post->ID, 'volumeadv_max_width_meta', true);
			if (!empty($min_volume_width) && !empty($max_volume_width)) {
				?>
				<p class="min_max_error_message_width"><?php ob_start(); ?>
					<?php esc_html_e('Width should be between ', 'advance-pricing-calculator'); ?>
					<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_min_width_meta', true)); ?> to
					<?php
					echo filter_var(get_post_meta($post->ID, 'volumeadv_max_width_meta', true));
					echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_width_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_between', array( 'min' => get_post_meta( $post->ID, 'volumeadv_min_width_meta', true ), 'max' => get_post_meta( $post->ID, 'volumeadv_max_width_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_volumeadv_width_unit_meta', true ) ) ) ); ?>
				</p>
				<?php

			} else if (empty($min_volume_width)) {
				?>
					<p class="min_max_error_message_width"><?php ob_start(); ?>
					<?php esc_html_e('Width should be less than ', 'advance-pricing-calculator'); ?> 		<?php
								echo filter_var(get_post_meta($post->ID, 'volumeadv_max_width_meta', true));
								echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_width_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_max', array( 'max' => get_post_meta( $post->ID, 'volumeadv_max_width_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_volumeadv_width_unit_meta', true ) ) ) ); ?>
					</p>
				<?php
			} else if (empty($max_volume_width)) {
				?>
						<p class="min_max_error_message_width"><?php ob_start(); ?>
					<?php esc_html_e('Width should be greater than ', 'advance-pricing-calculator'); ?> 		<?php
								echo filter_var(get_post_meta($post->ID, 'volumeadv_min_width_meta', true));
								echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_width_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_min', array( 'min' => get_post_meta( $post->ID, 'volumeadv_min_width_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_volumeadv_width_unit_meta', true ) ) ) ); ?>
						</p>
				<?php
			}


			$min_volume_height = get_post_meta($post->ID, 'volumeadv_min_height_meta', true);
			$max_volume_height = get_post_meta($post->ID, 'volumeadv_max_height_meta', true);
			if (!empty($min_volume_height) && !empty($max_volume_height)) {
				?>
				<p class="min_max_error_message_height"><?php ob_start(); ?>
					<?php esc_html_e('Height should be between ', 'advance-pricing-calculator'); ?>
					<?php echo filter_var(get_post_meta($post->ID, 'volumeadv_min_height_meta', true)); ?> to
					<?php
					echo filter_var(get_post_meta($post->ID, 'volumeadv_max_height_meta', true));
					echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_height_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_between', array( 'min' => get_post_meta( $post->ID, 'volumeadv_min_height_meta', true ), 'max' => get_post_meta( $post->ID, 'volumeadv_max_height_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_volumeadv_height_unit_meta', true ) ) ) ); ?>
				</p>
				<?php

			} else if (empty($min_volume_height)) {
				?>
					<p class="min_max_error_message_height"><?php ob_start(); ?>
					<?php esc_html_e('Height should be less than ', 'advance-pricing-calculator'); ?> 		<?php
								echo filter_var(get_post_meta($post->ID, 'volumeadv_max_height_meta', true));
								echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_height_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_max', array( 'max' => get_post_meta( $post->ID, 'volumeadv_max_height_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_volumeadv_height_unit_meta', true ) ) ) ); ?>
					</p>
				<?php
			} else if (empty($max_volume_height)) {
				?>
						<p class="min_max_error_message_height"><?php ob_start(); ?>
					<?php esc_html_e('Height should be greater than ', 'advance-pricing-calculator'); ?>
						<?php
						echo filter_var(get_post_meta($post->ID, 'volumeadv_min_height_meta', true));
						echo filter_var(get_post_meta($post->ID, '_ext_volumeadv_height_unit_meta', true));
						?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_min', array( 'min' => get_post_meta( $post->ID, 'volumeadv_min_height_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_volumeadv_height_unit_meta', true ) ) ) ); ?>
						</p>
				<?php
			}
			?>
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