<div class="pc-container">
	<table id="pc_product_type_table" pcmin="<?php echo esc_attr($min_qty); ?>"
		pcmax="<?php echo esc_attr($max_qty); ?>" class="pc-table borderless">
		<tbody>
			<tr>
				<td>
					<div class="pc-form-group">
						<label><?php echo wp_kses_post($length_meta); ?></label>
					</div>
				</td>
				<td>
					<div class="pc-form-group">
						<input class="pc-form-control pc_calculator_item_input" id="length_qty" required type="text">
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
						<input class="pc-form-control pc_calculator_item_input" id="width_qty" required type="text">
					</div>
				</td>
			</tr>
			<tr>
				<td>
					<label>
						<?php echo wp_kses_post($boxtiles_label); ?>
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
					<!-- <span class="ext_amount"> -->
					<span id="ext_amount">
						<!-- </span> -->
					</span>
					<input name="product_id" type="hidden" id="pc_against_postid"
						value="<?php echo filter_var($post->ID); ?>">
					<input name="pc_product_type" type="hidden"
						value="pc_<?php echo filter_var($measurement_type); ?>_product" />
					<input type="hidden" value="<?php echo filter_var($box_area); ?>" id="_ext_box_area" />
					<input type="hidden" value="<?php echo filter_var($unites); ?>" id="_per_unit" />
					<input type="hidden" value="<?php echo filter_var($length_unit_meta); ?>" id="length_meta" />
					<input type="hidden" value="<?php echo filter_var($width_unit_meta); ?>" id="width_meta" />
					<input class="pc-form-control" name="pc_quantity_needed" id="pc_quantity_needed" type="hidden">
					<input type="hidden"
						value="<?php echo filter_var(get_post_meta($post->ID, '_ext_boxtiles_unit_meta', true)); ?>"
						id="_ext_boxtiles_unit_meta_front" />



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