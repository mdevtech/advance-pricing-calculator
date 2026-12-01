jQuery(document).ready(function ($) {
    var product_type = pc_backend_js.product_type;
    if (product_type != 'price_calculator') {
        setTimeout(() => {
            jQuery('.supertags').hide();
        }, 2000);
        jQuery('.ext-label-next-to-price').parent().hide();
        jQuery("._mpc_replace_price_field ").show();
    }

    jQuery('#_ext_weight_unit').on('change', function () {
        jQuery('option').prop('disabled', false); //reset all the disabled options on every change event
    }).change(); //trihgger change handler initially!


    jQuery('#_ext_area_unit').on('change', function () {
        jQuery('option').prop('disabled', false); //reset all the disabled options on every change event
    }).change(); //trihgger change handler initially!


    jQuery('#_ext_length_unit').on('change', function () {
        jQuery('option').prop('disabled', false); //reset all the disabled options on every change event
    }).change(); //trihgger change handler initially!

    function toggleFraction(unitSelector, fieldSelector, expectedUnit = 'in') {
        const checkboxId = fieldSelector.replace(/^\./, '').replace('_field', '');
        const $checkbox = $('#' + checkboxId);
        const $inputSelector = fieldSelector.replace('_field', '_input_field');

        function updateVisibility() {
            const isCorrectUnit = $(unitSelector).val() === expectedUnit;
            const isChecked = $checkbox.is(':checked');

            // Toggle visibility for checkbox wrapper
            $(fieldSelector).toggleClass('hidden-fraction', !isCorrectUnit);

            // Toggle visibility for input field wrapper (only if correct unit AND checked)
            $($inputSelector).toggleClass('hidden-fraction', !(isCorrectUnit && isChecked));
        }

        $(unitSelector).on('change', function () {
            if (this.value !== expectedUnit) {
                $checkbox.prop('checked', false);
                $('#' + checkboxId + '_input').val('');
            }
            updateVisibility();
        });

        $checkbox.on('change', updateVisibility);

        // Initial call
        updateVisibility();
    }
    // single measurement type fractional/free-form value toggle
    jQuery('.ext-input-entry-type').on('change', function () {
        var currenttype = jQuery('#_select_measurement').val();
        const isLimited = this.value === 'limited_options';
        const $field = jQuery('._ext_limited_fraction_values_' + currenttype + '_field');
        const $minfield = jQuery('.min_' + currenttype + '_measurement_field');
        const $maxfield = jQuery('.max_' + currenttype + '_measurement_field');
        // Toggle visibility class
        $field.toggleClass('hidden-fraction', !isLimited);
        $minfield.toggleClass('hidden-fraction', isLimited);
        $maxfield.toggleClass('hidden-fraction', isLimited);
    });
    // multiple measurement type fractional/free-form value toggle
    jQuery('.ext-input-entry-type-multiple').on('change', function () {
        var currenttype = jQuery('#_select_measurement').val();
        if (currenttype == 'area_lw') {
            mixmaxlimits = 'arealw';
            const isLimited = this.value === 'limited_options';
            const $lengthfield = jQuery('._ext_limited_fraction_values_' + currenttype + '_length_field');
            const $widthfield = jQuery('._ext_limited_fraction_values_' + currenttype + '_width_field');
            const $minwidthfield = jQuery('.' + mixmaxlimits + '_min_width_meta_field');
            const $maxwidthfield = jQuery('.' + mixmaxlimits + '_max_width_meta_field');
            const $maxlengthfield = jQuery('.' + mixmaxlimits + '_max_length_meta_field');
            const $minlengthfield = jQuery('.' + mixmaxlimits + '_min_length_meta_field');
            // Toggle visibility class
            if ($(this).hasClass('length')) {
                $lengthfield.toggleClass('hidden-fraction', !isLimited);
                $maxlengthfield.toggleClass('hidden-fraction', isLimited);
                $minlengthfield.toggleClass('hidden-fraction', isLimited);
            }
            else {
                $widthfield.toggleClass('hidden-fraction', !isLimited);
                $minwidthfield.toggleClass('hidden-fraction', isLimited);
                $maxwidthfield.toggleClass('hidden-fraction', isLimited);
            }
        }
        else {
            const isLimited = this.value === 'limited_options';
            const $lengthfield = jQuery('._ext_limited_fraction_values_' + currenttype + '_length_field');
            const $maxlengthfield = jQuery('.' + currenttype + '_max_length_field');
            const $minlengthfield = jQuery('.' + currenttype + '_min_length_field');
            const $widthfield = jQuery('._ext_limited_fraction_values_' + currenttype + '_width_field');
            const $minwidthfield = jQuery('.' + currenttype + '_min_width_field');
            const $maxwidthfield = jQuery('.' + currenttype + '_max_width_field');
            const $heightfield = jQuery('._ext_limited_fraction_values_' + currenttype + '_height_field');
            const $minheightfield = jQuery('.' + currenttype + '_min_height_field');
            const $maxheightfield = jQuery('.' + currenttype + '_max_height_field');

            // Toggle visibility class
            if ($(this).hasClass('length')) {
                $lengthfield.toggleClass('hidden-fraction', !isLimited);
                $maxlengthfield.toggleClass('hidden-fraction', isLimited);
                $minlengthfield.toggleClass('hidden-fraction', isLimited);
            }
            else if ($(this).hasClass('width')) {
                $widthfield.toggleClass('hidden-fraction', !isLimited);
                $minwidthfield.toggleClass('hidden-fraction', isLimited);
                $maxwidthfield.toggleClass('hidden-fraction', isLimited);
            }
            else {
                $heightfield.toggleClass('hidden-fraction', !isLimited);
                $minheightfield.toggleClass('hidden-fraction', isLimited);
                $maxheightfield.toggleClass('hidden-fraction', isLimited);
            }
        }
    });
    // Simplified: toggleFraction already handles visibility correctly
    toggleFraction('#_ext_area_lw_length_unit', '._ext_area_lw_length_fractional_values_field');
    toggleFraction('#_ext_area_lw_width_unit', '._ext_area_lw_width_fractional_values_field');
    toggleFraction('#_ext_wall_width_unit', '._ext_room_wall_width_fractional_values_field');
    toggleFraction('#_ext_wall_length_unit', '._ext_room_wall_length_fractional_values_field');
    toggleFraction('#_ext_volumeadv_height_unit', '._ext_vol_height_fractional_values_field');
    toggleFraction('#_ext_length_unit', '._ext_length_fractional_values_field');
    toggleFraction('#_ext_volume_unit', '._ext_volume_fractional_values_field', 'cu_in');
    toggleFraction('#_ext_area_unit', '._ext_area_fractional_values_field', 'sq_in');


    jQuery('#_ext_volume_unit').on('change', function () {
        jQuery('option').prop('disabled', false); //reset all the disabled options on every change event
    }).change(); //trihgger change handler initially!

    // selection of specific measurement unit
    jQuery(document).ready(function () {
        jQuery("#_select_measurement").change(function () {
            jQuery(this).find("option:selected").each(function () {
                if (jQuery(this).attr("value") == "weight") {
                    jQuery(".box").not(".weight").hide();
                    jQuery(".weight").show();
                    jQuery("#price_calculator_option ul li:nth-child(2) a").css('display', '');
                    jQuery("p._pc_minimum_price_field").show();
                }
                else if (jQuery(this).attr("value") == "area") {
                    jQuery(".box").not(".area").hide();
                    jQuery(".area").show();
                    jQuery("#price_calculator_option ul li:nth-child(2) a").css('display', '');
                    jQuery("p._pc_minimum_price_field").show();
                }
                else if (jQuery(this).attr("value") == "length") {
                    jQuery(".box").not(".v").hide();
                    jQuery(".length").show();
                    jQuery("#price_calculator_option ul li:nth-child(2) a").css('display', '');
                    jQuery("p._pc_minimum_price_field").show();
                }
                else if (jQuery(this).attr("value") == "incremental_length") {
                    jQuery(".box").not(".v").hide();
                    jQuery(".increment_length").show();
                    jQuery("#price_calculator_option ul li:nth-child(2) a").css('display', '');
                    jQuery("p._pc_minimum_price_field").show();
                }
                else if (jQuery(this).attr("value") == "volume") {
                    jQuery(".box").not(".volume").hide();
                    jQuery(".volume").show();
                    jQuery("#price_calculator_option ul li:nth-child(2) a").css('display', '');
                    jQuery("p._pc_minimum_price_field").show();
                }
                else if (jQuery(this).attr("value") == "volumeadv") {
                    jQuery(".box").not(".volumeadv").hide();
                    jQuery(".volumeadv").show();
                    jQuery("#price_calculator_option ul li:nth-child(2) a").css('display', '');
                    jQuery("p._pc_minimum_price_field").show();
                }
                else if (jQuery(this).attr("value") == "area_lw") {
                    jQuery(".box").not(".area_lw").hide();
                    jQuery(".area_lw").show();
                    jQuery("#price_calculator_option ul li:nth-child(2) a").css('display', '');
                    jQuery("p._pc_minimum_price_field").show();
                }
                else if (jQuery(this).attr("value") == "boxtiles") {
                    jQuery(".box").not(".boxtiles").hide();
                    jQuery(".boxtiles").show();
                    jQuery("#price_calculator_option ul li:nth-child(2) a").css('display', 'none');
                    jQuery("p._pc_minimum_price_field").hide();
                }
                else if (jQuery(this).attr("value") == "wall") {
                    jQuery(".box").not(".wall").hide();
                    jQuery(".wall").show();
                    jQuery("#price_calculator_option ul li:nth-child(2) a").css('display', '');
                    jQuery("p._pc_minimum_price_field").show();
                }
                else {
                    jQuery(".box").hide();
                }
            });
        }).change();
    });

    // adding row entries
    var ext_rang_count = 0;
    jQuery("#ext_add_new_rule_btn").click(function () {
        ext_rang_count++;
        var newrow = "<tr id='pc_pricing_range_" + ext_rang_count + "'><td width='30%'><div class='pc-form-group'><input step='any' min='0.001' name='price_table[" + ext_rang_count + "][start_rang]' type='number' class='pc-form-control' id='start_range' placeholder='Start Range' required><input step='any' min='0.001' name='price_table[" + ext_rang_count + "][end_rang]'type='number' class='pc-form-control' id='end_range' placeholder='End Range' required></div></td><td width='30%'><div class='pc-form-group'><input name='price_table[" + ext_rang_count + "][price_per_unit]' step='any' min='0.001' type='number' class='pc-form-control' id='regular_price' placeholder='Regular Price'></div></td><td width='30%'><div class='pc-form-group'><input name='price_table[" + ext_rang_count + "][sale_price_per_unit]' step='any' min='0.001' type='number' class='pc-form-control' id='sale_price' placeholder='Sale Price'></div></td><td width='10%'><div class='pc-form-group'><button type='button' id='pc_pricing_range_" + ext_rang_count + "' onclick='unsaved_delete_range_row(this.id);' class='pc-btn pc-btn-danger pc-btn-block'><i class='fa fa-trash' aria-hidden='true'></i> Delete</button></div></td></tr>";
        jQuery("table tbody.new_ext_row").append(newrow);
    });

    // tooltip
    jQuery(function () {
        if (window.pcInitTooltips) {
            window.pcInitTooltips();
        }
    });

    //reset the product
    jQuery('.resetProducToSimple').click(function () {
        var productID = jQuery(this).data('id');
        var producType = jQuery(this).data('type');
        var condition = 'resetProductNormal';
        var confirmDelete;
        confirmDelete = confirm('Are you sure you want to reset all the changes?');
        if (!confirmDelete) {
            return; // Exit if the user cancels the confirmation
        }
        jQuery.ajax({
            url: ajaxurl,
            type: 'post',
            data: {
                action: 'resetProductNormalCallback',
                condition: condition,
                productID: productID,
                producType: producType,
                nonce: pc_backend_js.woopb_nonce
            },
            success: function (response) {
                location.reload();
            }
        });
    });
    jQuery('.delete_range').on('click', function () {
        var $row = jQuery(this).closest('tr');
        var id = jQuery(this).attr('id');
        var condition = 'pc_delete_saved_row';
        var p_id = jQuery('#pc_c_product_id').val();
        // recompute the row's current position among saved rows at click time,
        // since the server re-indexes the array after every delete
        var array_key = $row.closest('tbody').find('tr[id$="_savedvalues"]').index($row);

        jQuery.ajax({
            url: ajaxurl,
            type: 'post',
            data: {
                action: 'pc_deleting_saved_field',
                condition: condition,
                id: id,
                array_key: array_key,
                nonce: pc_backend_js.woopb_nonce,
                p_id: p_id,
            },
            success: function (response) {
                jQuery('#pc_field_deleted').show().delay(3000).fadeOut();
                $row.remove();
            }
        });
    });
    $('#copy_shortcode').on('click', function () {

        var shortcode = $('#pricing_shortcode');
        shortcode.select();
        document.execCommand('copy');
        // Optional feedback
        $(this).val('Copied!');
        setTimeout(() => {
            $('#copy_shortcode').val('Copy');
        }, 2000);
    });

    function updateStockLabel() {
        const productType = $('#product-type').val();
        const $label = $('label[for="_stock"]');
        const $variationLabels = $('label[for^="variable_stock"]').filter(function () {
            return /^variable_stock\d+$/.test($(this).attr('for'));
        });

        var measurement_type = $('#_select_measurement').val() || pc_backend_js.measurement_type || '';
        // Target specifically the current measurement checkbox
        var checkboxId = '_pc_manage_stock_by_unit_' + measurement_type;
        var $checkboxes = $('input[name="' + checkboxId + '"]');
        var manage_stock_by_unit = $checkboxes.is(':checked') ? 'yes' : 'no';

        // Try to get unit from the active measurement selector
        var unit = '';
        if (measurement_type && measurement_type !== 'none') {
            var unitSelector = $('#_ext_' + measurement_type + '_unit');
            if (unitSelector.length) {
                unit = unitSelector.val() || ''; // Trust the selector if it exists
            } else {
                unit = pc_backend_js.unit || ''; // Fallback only if selector is missing
            }
        }

        var defaultDesc = 'Manage product stock based on the unit in which it is being sold. If unchecked, stock will be managed by default WooCommerce quantity.';

        if (unit === '' || manage_stock_by_unit !== 'yes' || measurement_type === 'none') {
            if ($label.length) {
                $label.html('Quantity');
            }
            $variationLabels.html('Quantity');
            // Reset checkbox description
            $('.description[for="' + checkboxId + '"]').text(defaultDesc);
            $checkboxes.parent().find('.description').text(defaultDesc);
            return;
        }

        var customLabel = 'Available Stock (' + unit + ')';
        var stockDesc = 'Manage product stock based on the unit (' + unit + ') in which it is being sold. If unchecked, stock will be managed by default WooCommerce quantity.';
        if (productType === 'price_calculator' || (productType === 'variable' && measurement_type && measurement_type !== 'none')) {
            if ($label.length) {
                $label.html(customLabel);
            }
            $variationLabels.html(customLabel);
            // Update checkbox description
            $('.description[for="' + checkboxId + '"]').text(stockDesc);
            $checkboxes.parent().find('.description').text(stockDesc);
        } else {
            if ($label.length) {
                $label.html('Quantity');
            }
            $variationLabels.html('Quantity');
            // Reset checkbox description
            $('.description[for="' + checkboxId + '"]').text(defaultDesc);
            $checkboxes.parent().find('.description').text(defaultDesc);
        }
    }
    updateStockLabel();
    $(document).on('change', 'input[name^="_pc_manage_stock_by_unit_"]', function () {
        updateStockLabel();
    });
    $(document).on('change', '#_select_measurement, select[id$="_unit"]', updateStockLabel);
    $('#product-type').on('change', function () {
        setTimeout(updateStockLabel, 100);
        if ($(this).val() === 'price_calculator') {
            jQuery('.ext-label-next-to-price').parent().show();
            jQuery('.supertags').show();
            jQuery("._mpc_replace_price_field ").hide();

        } else {
            jQuery("._mpc_replace_price_field ").show();
            jQuery('.supertags').hide();
            jQuery('.ext-label-next-to-price').parent().hide();
        }
    });
    $(document).on('woocommerce_variations_loaded', updateStockLabel);
    $(document).on('woocommerce_variations_added', updateStockLabel);
    $(document).on('click', '.save-variation-changes, .link_all_variations', function () {
        setTimeout(updateStockLabel, 200);
    });
    $(document).on('click', '.woocommerce_variation', updateStockLabel);


    $(document).on('click', '.apc_super_values', function (e) {
        e.preventDefault();
        var $link = $(this);
        var tag = $link.data('tag');                    // e.g. "<sup>2</sup>"
        var $input = $link.closest('.form-field').prev().find('input[type="text"]').first();

        if ($input.length) {
            var currentValue = $input.val();
            var newValue = currentValue + tag;
            $input.val(newValue).trigger('change').focus();
        }
    });
});