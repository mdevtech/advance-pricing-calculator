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

						<input type="hidden" id="min_measurement" name="min_measurement"
							value="<?php echo filter_var(get_post_meta($post->ID, 'min_il_measurement_meta', true)); ?>">
						<input type="hidden" id="max_measurement" name="max_measurement"
							value="<?php echo filter_var(get_post_meta($post->ID, 'max_il_measurement_meta', true)); ?>">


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
							<input type="button" value="-" class="pc-form-control  minus">
							<input class="pc-form-control pc_calculator_item_input incremental_length"
								placeholder="<?php echo filter_var(get_post_meta($post->ID, '_ext_incremental_length_unit_meta', true)); ?>"
								name="pc_quantity_needed" id="pc_quantity_needed" required type="text" min="0">
							<input type="button" value="+" class="pc-form-control plus">
						</div>
						<input name="product_id" type="hidden" id="pc_against_postid"
							value="<?php echo filter_var($post->ID); ?>">
						<input name="pc_product_type" type="hidden"
							value="pc_<?php echo filter_var($measurement_type); ?>_product" />
					</div>
				</td>
			</tr>

			<?php
			$min_il = get_post_meta($post->ID, 'min_il_measurement_meta', true);
			$max_il = get_post_meta($post->ID, 'max_il_measurement_meta', true);
			if (!empty($min_il) && !empty($max_il)) {
				?>
				<p class="min_max_error_message"><?php ob_start(); ?>
					<?php esc_html_e('Incrementnal Length should be between ', 'advance-pricing-calculator'); ?>
					<?php echo filter_var(get_post_meta($post->ID, 'min_il_measurement_meta', true)); ?> to
					<?php
					echo filter_var(get_post_meta($post->ID, 'max_il_measurement_meta', true));
					echo filter_var(get_post_meta($post->ID, '_ext_incremental_length_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_between', array( 'min' => get_post_meta( $post->ID, 'min_il_measurement_meta', true ), 'max' => get_post_meta( $post->ID, 'max_il_measurement_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_incremental_length_unit_meta', true ) ) ) ); ?>
				</p>
				<?php

			} else if (empty($min_il)) {
				?>
					<p class="min_max_error_message"><?php ob_start(); ?>
					<?php esc_html_e('Incrementnal Length should be less than ', 'advance-pricing-calculator'); ?>
					<?php
					echo filter_var(get_post_meta($post->ID, 'max_il_measurement_meta', true));
					echo filter_var(get_post_meta($post->ID, '_ext_incremental_length_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_max', array( 'max' => get_post_meta( $post->ID, 'max_il_measurement_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_incremental_length_unit_meta', true ) ) ) ); ?>
					</p>
			<?php
			} else if (empty($max_il)) {
				?>
						<p class="min_max_error_message"><?php ob_start(); ?>
					<?php esc_html_e('Incrementnal Length should be greater than ', 'advance-pricing-calculator'); ?>
					<?php
					echo filter_var(get_post_meta($post->ID, 'min_il_measurement_meta', true));
					echo filter_var(get_post_meta($post->ID, '_ext_incremental_length_unit_meta', true));
					?>
					<?php echo wp_kses_post( apply_filters( 'apc_label', ob_get_clean(), 'range_min', array( 'min' => get_post_meta( $post->ID, 'min_il_measurement_meta', true ), 'unit' => get_post_meta( $post->ID, '_ext_incremental_length_unit_meta', true ) ) ) ); ?>
						</p>
			<?php
			}
			?>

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
						<?php echo esc_html( apply_filters( 'apc_label', __( 'Product Price', 'advance-pricing-calculator' ), 'price' ) ); ?>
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
	<p>
		<?php
		esc_html_e('This product can be bought in lengths multiple of ', 'advance-pricing-calculator');
		echo filter_var(get_post_meta($post->ID, '_ext_incremental_length_value_meta', true));
		?>
		using the incremental length box.
	</p>
</div>

<?php
/**
 * Action hook to display the short description.
 *
 * @since 1.0.0
 */
do_action('pc_show_short_description');
?>