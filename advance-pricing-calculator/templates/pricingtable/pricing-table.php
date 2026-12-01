<div class="pc-alert pc-alert-success" id="pc_field_deleted">
	<strong><?php echo esc_html__('Success!', 'advance-pricing-calculator'); ?></strong> <?php echo esc_html__('One of your saved form field was deleted.', 'advance-pricing-calculator'); ?>
</div>
<table class="pc-table pc-table-striped ext_pricing_table_class" cellspacing="0" cellpadding="6" width="100%">
	<?php
		global $post;
		$product = wc_get_product( $post->ID );
		$is_variable = $product && $product->is_type( 'variable' );
		woocommerce_wp_checkbox( array(
			'id'          => '_mpc_replace_price',
			'label'       => __( 'Replace Variation Price?', 'advance-pricing-calculator' ),
			'description' => __( 'Check this if you want to replace the variation price with the range price.', 'advance-pricing-calculator' ),
			'value'       => get_post_meta( $post->ID, '_mpc_replace_price', true ) === 'yes' ? 'yes' : 'no',
			'wrapper_class' => $is_variable ? '_mpc_replace_price_field' : '',
		) );

		?>
	<thead class="ext_pricing_table_head">
		<tr>
			<td width="30%" class="pc-text-center">
				<p><?php echo esc_html__('Measurement Range', 'advance-pricing-calculator'); ?></p>
			</td>
			<td width="30%">
				<p><?php echo esc_html__('Price Per Unit', 'advance-pricing-calculator'); ?></p>
			</td>
			<td width="30%">
				<p><?php echo esc_html__('Sale Price Per Unit', 'advance-pricing-calculator'); ?></p>
			</td>
			<td width="10%">
				<p><?php echo esc_html__('Action', 'advance-pricing-calculator'); ?></p>
			</td>
		</tr>
	</thead>

	<tbody class="new_ext_row">

		<?php
		$pc_data_ranges = get_post_meta($post->ID, '_pc_product_price_ranges', true);

		if ('' != $pc_data_ranges) { 
			
			$i = 100000;
			
			foreach ($pc_data_ranges as $value) { 
				?>

		<tr class="savedvalues_<?php echo filter_var($i); ?>" id="<?php echo filter_var($i) . '_savedvalues'; ?>">
			<td width="30%">
				<div class="pc-form-group">
					<input type="number" required step="any" min="0.001" value="<?php echo filter_var($value['start_rang']); ?>" name="price_table[<?php echo filter_var($i); ?>][start_rang]" class="pc-form-control" id="start_range" placeholder="<?php echo esc_html__('Start Range', 'advance-pricing-calculator'); ?>">
					<input type="number" required="" step="any" min="0.001" value="<?php echo filter_var($value['end_rang']); ?>" name="price_table[<?php echo filter_var($i); ?>][end_rang]" class="pc-form-control" id="end_range" placeholder="<?php echo esc_html__('End Range', 'advance-pricing-calculator'); ?>">
				</div>
			</td>
			<td width="30%">
				<div class="pc-form-group">
					<input type="number" step="any" min="0.001" value="<?php echo filter_var($value['price_per_unit']); ?>" name="price_table[<?php echo filter_var($i); ?>][price_per_unit]" class="pc-form-control" id="regular_price" placeholder="<?php echo esc_html__('Regular Price', 'advance-pricing-calculator'); ?>">
				</div>
			</td>
			<td width="30%">
				<div class="pc-form-group">
					<input type="number" step="any" min="0.001" value="<?php echo filter_var($value['sale_price_per_unit']); ?>" name="price_table[<?php echo filter_var($i); ?>][sale_price_per_unit]" class="pc-form-control" id="sale_price" placeholder="<?php echo esc_html__('Sale Price', 'advance-pricing-calculator'); ?>">
				</div>
			</td>
			<td width="10%">
				<div class="pc-form-group">
					<button type="button" id="<?php echo filter_var($i) . '_savedvalues'; ?>" class="delete_range pc-btn pc-btn-danger pc-btn-block">
						<i class="fa fa-trash" aria-hidden="true"></i> <?php echo esc_html__('Delete', 'advance-pricing-calculator'); ?>
					</button>
					<input type="hidden" id="pc_c_product_id" value="<?php echo filter_var($post->ID); ?>">
				</div>
			</td>
		</tr>

		<?php $i++; } } ?>
	
	</tbody>
	<tfoot>
		<tr>
			<td colspan="2"></td>
			<td colspan="2">
				<button type="button" id="ext_add_new_rule_btn" class="pc-btn pc-btn-primary pc-btn-block">
					<i class="fa fa-plus-square" aria-hidden="true"></i> <?php echo esc_html__('Add New Row', 'advance-pricing-calculator'); ?>
				</button>
			</td>
		</tr>
	</tfoot>
</table>

<script type="text/javascript">
	 // remove the row before save
	function unsaved_delete_range_row(id) {
		jQuery('tr#'+id).remove();
	}
</script>
