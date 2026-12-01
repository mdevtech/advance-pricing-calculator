var nonce = pcv_var_arguments.woopb_nonce
var currnecy = pcv_var_arguments.vcurr_string;

if (pcv_var_arguments.pcv_type == 'weight') {

    //-------------------------------
    // Variable for single dimenssion
    //-------------------------------
    jQuery(document).ready(function ($) {
        jQuery('form.variations_form').on('show_variation', function (event, variation) {
            var variation_id = variation.variation_id;
            if (variation_id) {
                getRequiredQty(variation_id);
                jQuery('#variable_product_table').css("display", "flex");
            }
        });
        // On unselected (or not selected) variation event
        jQuery('form.variations_form').on('hide_variation', function (event, variation) {
            jQuery('#variable_product_table').css("display", "none");
        });
    });
    jQuery(function () {
        jQuery("#input_qty").on('input', function (event) {
            // if first enter period prevent and empty the textbox
            if (jQuery(this).val() == '.') {
                jQuery(this).val('');
            }

            // only allow one period at a time
            if (jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
                event.preventDefault();

            // only allow to enter numbers and period
            if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110) {
            } else {
                event.preventDefault();
            }
        });
    });
    let debounceTimer;

    function getRequiredQty(variation_id) {
        var min_measurement = parseFloat(jQuery('#min_measurement').val());
        var max_measurement = parseFloat(jQuery('#max_measurement').val());
        var qtyRequired = document.getElementById('input_qty').value;
        jQuery('.single_add_to_cart_button').prop('disabled', true);
        // Remove any non-numeric characters using a regular expression
        // inputfieldvalue = inputfieldvalue.replace(/\D/g, '');
        qtyRequired = qtyRequired.replace(/[^\d.]/g, '');
        // inputfieldvalue = inputfieldvalue.replace(/[^\d,.]/g, '');


        // Update the input field value with the sanitized value
        jQuery(this).val(qtyRequired);
        if (qtyRequired) {
            if ((qtyRequired < min_measurement) || (qtyRequired > max_measurement)) {
                // jQuery('.single_add_to_cart_button').prop('disabled', true);
                jQuery('.min_max_error_message').show();
            }
            else {
                // jQuery('.single_add_to_cart_button').prop('disabled', false);
                jQuery('.min_max_error_message').hide();
            }
        }
        if (variation_id) {
            var var_id = variation_id;
        } else {
            var var_id = jQuery('input.variation_id').val();
        }
        if (qtyRequired) {
            // debounce AJAX call
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                final_ajax_callback(var_id, qtyRequired);
            }, 500);
        }
    }
    function final_ajax_callback(variable_id, total_value) {
        jQuery('#totalprice').html('<i class="fa fa-spinner fa-spin"></i>');
        var measurement_type = jQuery('#measurement_type').val();
        var weight_input_unit = jQuery('#weight_input_units').val();
        var weight_output_unit = jQuery('#weight_output_units').val();
        inputval = total_value;
        if (weight_input_unit == 'g' && weight_output_unit == 'kg') {
            var final_price = parseFloat(inputval) / 1000;
            op_price = final_price;
        }
        else if (weight_input_unit == weight_output_unit) {

            var final_price = parseFloat(inputval);
            op_price = final_price;

        }
        else if (weight_input_unit == 'g' && weight_output_unit == 'mg') {
            var final_price = parseFloat(inputval) * 1000;
            op_price = final_price;
        }

        else if (weight_input_unit == 'g' && weight_output_unit == 'oz') {
            var final_price = parseFloat(inputval) / 28.34;
            op_price = final_price.toFixed(2);
        }

        else if (weight_input_unit == 'g' && weight_output_unit == 'lb') {
            var final_price = parseFloat(inputval) * 0.00220462;
            op_price = final_price.toFixed(6);
        }

        else if (weight_input_unit == 'g' && weight_output_unit == 't') {
            var final_price = parseFloat(inputval) * 0.0000010000
            op_price = final_price.toFixed(10);
        }

        else if (weight_input_unit == 'kg' && weight_output_unit == 'g') {
            var final_price = parseFloat(inputval) * 1000;
            op_price = final_price;
        }
        else if (weight_input_unit == 'kg' && weight_output_unit == 'mg') {
            var final_price = parseFloat(inputval) * 1000000;
            op_price = final_price;
        }
        else if (weight_input_unit == 'kg' && weight_output_unit == 'oz') {
            var final_price = parseFloat(inputval) * 35.274;
            op_price = final_price;
        }
        else if (weight_input_unit == 'kg' && weight_output_unit == 'lb') {
            var final_price = parseFloat(inputval) * 2.205;
            op_price = final_price;
        }
        else if (weight_input_unit == 'kg' && weight_output_unit == 't') {
            var final_price = parseFloat(inputval) / 1000;
            op_price = final_price;
        }

        else if (weight_input_unit == 'mg' && weight_output_unit == 'g') {
            var final_price = parseFloat(inputval) / 1000;
            op_price = final_price;
        }

        else if (weight_input_unit == 'mg' && weight_output_unit == 'kg') {
            var final_price = parseFloat(inputval) / 1000000;
            op_price = final_price;
        }

        else if (weight_input_unit == 'mg' && weight_output_unit == 'oz') {
            var final_price = parseFloat(inputval) * 0.000035274;
            op_price = final_price;
        }

        else if (weight_input_unit == 'mg' && weight_output_unit == 'lb') {
            var final_price = parseFloat(inputval) / 453592;
            op_price = final_price.toFixed(12);
        }

        else if (weight_input_unit == 'mg' && weight_output_unit == 't') {
            var final_price = parseFloat(inputval) / 1000000000;
            op_price = final_price;
        }

        else if (weight_input_unit == 'oz' && weight_output_unit == 'g') {
            var final_price = parseFloat(inputval) * 28.34;
            op_price = final_price;
        }

        else if (weight_input_unit == 'oz' && weight_output_unit == 'kg') {
            var final_price = parseFloat(inputval) / 35.274;
            op_price = final_price.toFixed(7);
        }

        else if (weight_input_unit == 'oz' && weight_output_unit == 'mg') {
            var final_price = parseFloat(inputval) / 0.000035274;
            op_price = final_price.toFixed(2);
        }

        else if (weight_input_unit == 'oz' && weight_output_unit == 'lb') {
            var final_price = parseFloat(inputval) / 16;
            op_price = final_price;
        }

        else if (weight_input_unit == 'oz' && weight_output_unit == 't') {
            var final_price = parseFloat(inputval) / 35274;
            op_price = final_price.toFixed(13);
        }

        else if (weight_input_unit == 'lb' && weight_output_unit == 'g') {
            var final_price = parseFloat(inputval) / 0.00220462;
            op_price = final_price.toFixed(2);
        }

        else if (weight_input_unit == 'lb' && weight_output_unit == 'kg') {
            var final_price = parseFloat(inputval) / 2.205;
            op_price = final_price.toFixed(6);
        }
        else if (weight_input_unit == 'lb' && weight_output_unit == 'mg') {
            var final_price = parseFloat(inputval) * 453592;
            op_price = final_price;
        }

        else if (weight_input_unit == 'lb' && weight_output_unit == 'oz') {
            var final_price = parseFloat(inputval) * 16;
            op_price = final_price;
        }

        else if (weight_input_unit == 'lb' && weight_output_unit == 't') {
            var final_price = parseFloat(inputval) * 0.00045359237;
            op_price = final_price;
        }

        else if (weight_input_unit == 't' && weight_output_unit == 'g') {
            var final_price = parseFloat(inputval) / 0.0000010000
            op_price = final_price;
        }

        else if (weight_input_unit == 't' && weight_output_unit == 'kg') {
            var final_price = parseFloat(inputval) * 1000;
            op_price = final_price;
        }

        else if (weight_input_unit == 't' && weight_output_unit == 'mg') {
            var final_price = parseFloat(inputval) * 1000000000;
            op_price = final_price;
        }

        else if (weight_input_unit == 't' && weight_output_unit == 'oz') {
            var final_price = parseFloat(inputval) * 35274;
            op_price = final_price;
        }

        else if (weight_input_unit == 't' && weight_output_unit == 'lb') {
            var final_price = parseFloat(inputval) / 0.00045359237;
            op_price = final_price.toFixed(2);
        }
        var condition = 'variabe_simple_products_condition';
        jQuery.ajax({
            url: pcv_var_arguments.vajax_url,
            type: 'post',
            data: {
                action: 'variable_simple_product_action',
                condition: condition,
                variable_id: variable_id,
                total_value: total_value,
                output_price: op_price,
                ext_mix_nonce_field: nonce
            },
            success: function (response) {
                var min_measurement = parseFloat(jQuery('#min_measurement').val() || 0);
                var max_measurement = parseFloat(jQuery('#max_measurement').val() || Infinity);
                var qtyRequired = document.getElementById('input_qty').value;
                if ((qtyRequired >= min_measurement) && (qtyRequired <= max_measurement)) {
                    jQuery('.single_add_to_cart_button').prop('disabled', false);
                }
                var price_form = pcv_var_arguments.vcurr_pos;
                if (measurement_type == 'weight') {
                    // attached with id
                    // jQuery('.entry-summary .price .woocommerce-Price-amount bdi').html(currnecy + response); 
                    // jQuery('.entry-summary .price del .woocommerce-Price-amount bdi').html('');
                    jQuery('#new_variation_price').val(response);
                    jQuery('#ext_amount').html(op_price + ' ' + weight_output_unit);
                    var p_price = parseFloat(op_price) * response;
                    p_price = p_price;
                    jQuery('#set_price').val(op_price * response);
                    jQuery('#set_mm').val(op_price);
                    //jQuery('.single_add_to_cart_button').removeAttr("disabled");
                    // jQuery('#RangeError').hide();
                    if (jQuery('#input_qty').val() == '') {

                        jQuery('#ext_amount').html('');
                        jQuery('#totalprice').html('');
                    }

                    if (jQuery('#set_price').val() == '0') {

                        jQuery('#ext_amount').html('');
                        jQuery('#totalprice').html('');
                        // jQuery('#RangeError').show().delay(3000).hide('slow');
                        // jQuery('.single_add_to_cart_button').attr("disabled", "disabled");
                    }
                    var final_price;
                    if (price_form == 'left') {
                        final_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%s%v"
                        },
                            pc_var_arguments.pc_decimal,
                            pc_var_arguments.pc_thou_sep,
                            pc_var_arguments.pc_decimal_sep
                        );
                    } else if (price_form == 'left_space') {
                        final_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%s %v"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    } else if (price_form == 'right') {
                        final_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%v%s"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    } else if (price_form == 'right_space') {

                        final_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%v %s"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    }
                    jQuery('#totalprice').html(final_price);

                }
                // // attached with id
                //jQuery('#totalprice').html(op_price);
            }
        });
    }

} else if (pcv_var_arguments.pcv_type == 'area') {


    //-------------------------------
    // Variable for single dimenssion
    //-------------------------------
    jQuery(document).ready(function ($) {
        jQuery('form.variations_form').on('show_variation', function (event, variation) {
            var variation_id = variation.variation_id;
            if (variation_id) {
                getRequiredQty(variation_id);
                jQuery('#variable_product_table').css("display", "flex");
            }
        });
        // On unselected (or not selected) variation event
        jQuery('form.variations_form').on('hide_variation', function (event, variation) {
            jQuery('#variable_product_table').css("display", "none");
        });
    });
    jQuery(function () {
        jQuery("#input_qty").on('input keydown change keypress ', function (event) {
            // if first enter period prevent and empty the textbox
            if (jQuery(this).val() == '.') {
                jQuery(this).val('');
            }

            // only allow one period at a time
            if (jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
                event.preventDefault();

            // only allow to enter numbers and period
            if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110) {
            } else {
                event.preventDefault();
            }
        });
    });
    let debounceTimer;

    function getRequiredQty(variation_id) {
        var min_measurement = parseFloat(jQuery('#min_measurement').val());
        var max_measurement = parseFloat(jQuery('#max_measurement').val());
        var qtyRequired = document.getElementById('input_qty').value;
        jQuery('.single_add_to_cart_button').prop('disabled', true);
        // Remove any non-numeric characters using a regular expression
        // inputfieldvalue = inputfieldvalue.replace(/\D/g, '');
        qtyRequired = qtyRequired.replace(/[^\d.]/g, '');
        // inputfieldvalue = inputfieldvalue.replace(/[^\d,.]/g, '');


        // Update the input field value with the sanitized value
        if (jQuery('#var_area_fractional_quantity').length) {
            var fractionalValue = parseFloat(jQuery('#var_area_fractional_quantity').val()) || 0;
            qtyRequired = parseFloat(qtyRequired) + fractionalValue;
        }
        jQuery(this).val(qtyRequired);
        if (qtyRequired) {
            if ((qtyRequired < min_measurement) || (qtyRequired > max_measurement)) {

                // jQuery('.single_add_to_cart_button').prop('disabled', true);
                jQuery('.min_max_error_message').show();
            }
            else {
                // jQuery('.single_add_to_cart_button').prop('disabled', false);
                jQuery('.min_max_error_message').hide();
            }
        }
        if (variation_id) {
            var var_id = variation_id;
        } else {
            var var_id = jQuery('input.variation_id').val();
        }
        if (qtyRequired) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                final_ajax_callback(var_id, qtyRequired);
                get_item_quantity_box(qtytoi); // run only after user stops typing
            }, 500);
        }
    }
    function final_ajax_callback(variable_id, total_value) {
        jQuery('#totalprice').html('<i class="fa fa-spinner fa-spin"></i>');
        var measurement_type = jQuery('#measurement_type').val();
        var area_input_unit = jQuery('#area_input_units').val();
        var area_output_unit = jQuery('#area_output_units').val();

        inputval = total_value;
        if (area_input_unit == 'sq_mm' && area_output_unit == 'sq_cm') {

            var final_price = parseFloat(inputval) / 100;
            op_price = final_price.toFixed(2);
        }

        else if (area_input_unit == area_output_unit) {

            var final_price = parseFloat(inputval);
            op_price = final_price;
        }
        else if (area_input_unit == 'sq_mm' && area_output_unit == 'sq_m') {

            var final_price = parseFloat(inputval) / 1000000;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_mm' && area_output_unit == 'sq_km') {

            var final_price = parseFloat(inputval) / 1000000000000;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_mm' && area_output_unit == 'sq_in') {

            var final_price = parseFloat(inputval) / 645;
            op_price = final_price.toFixed(5);
        }

        else if (area_input_unit == 'sq_mm' && area_output_unit == 'sq_ft') {

            var final_price = parseFloat(inputval) * 0.000010764;
            op_price = final_price;
        }
        else if (area_input_unit == 'sq_mm' && area_output_unit == 'sq_yd') {

            var final_price = parseFloat(inputval) * 0.000001196;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_mm' && area_output_unit == 'sq_mi') {

            var final_price = parseFloat(inputval) / 2589988110000;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_cm' && area_output_unit == 'sq_mm') {

            var final_price = parseFloat(inputval) * 100;
            op_price = final_price;
        }
        else if (area_input_unit == 'sq_cm' && area_output_unit == 'sq_m') {

            var final_price = parseFloat(inputval) / 10000;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_cm' && area_output_unit == 'sq_km') {

            var final_price = inputval / 10000000000;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_cm' && area_output_unit == 'sq_in') {

            var final_price = inputval / 6.452;
            op_price = final_price.toFixed(3);
        }

        else if (area_input_unit == 'sq_cm' && area_output_unit == 'sq_ft') {

            var final_price = inputval * 0.001076;
            op_price = final_price.toFixed(5);
        }

        else if (area_input_unit == 'sq_cm' && area_output_unit == 'sq_yd') {

            var final_price = inputval * 0.00012;
            op_price = final_price.toFixed(5);
        }

        else if (area_input_unit == 'sq_cm' && area_output_unit == 'sq_mi') {

            var final_price = inputval / 25899881100;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_m' && area_output_unit == 'sq_mm') {

            var final_price = inputval * 1000000;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_m' && area_output_unit == 'sq_cm') {

            var final_price = inputval * 10000;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_m' && area_output_unit == 'sq_km') {

            var final_price = inputval / 1000000;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_m' && area_output_unit == 'sq_in') {

            var final_price = inputval * 1550.0031;
            op_price = final_price.toFixed(2);
        }

        else if (area_input_unit == 'sq_m' && area_output_unit == 'sq_ft') {

            var final_price = inputval * 10.76391;
            op_price = final_price.toFixed(2);
        }

        else if (area_input_unit == 'sq_m' && area_output_unit == 'sq_yd') {

            var final_price = inputval * 1.19599;
            op_price = final_price.toFixed(3);
        }

        else if (area_input_unit == 'sq_m' && area_output_unit == 'sq_mi') {

            var final_price = parseFloat(inputval) * 0.00000038610;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_km' && area_output_unit == 'sq_mm') {

            var final_price = parseFloat(inputval) * 1000000000000;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_km' && area_output_unit == 'sq_cm') {

            var final_price = parseFloat(inputval) * 10000000000;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_km' && area_output_unit == 'sq_in') {

            var final_price = parseFloat(inputval) * 1550003100.0062;
            op_price = final_price.toFixed(2);
        }

        else if (area_input_unit == 'sq_km' && area_output_unit == 'sq_ft') {

            var final_price = parseFloat(inputval) * 10763910.41671;
            op_price = final_price.toFixed(4);
        }

        else if (area_input_unit == 'sq_km' && area_output_unit == 'sq_yd') {

            var final_price = parseFloat(inputval) * 1195990.046301;
            op_price = final_price.toFixed(4);
        }

        else if (area_input_unit == 'sq_km' && area_output_unit == 'sq_mi') {

            var final_price = parseFloat(inputval) * 0.386102;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_in' && area_output_unit == 'sq_mm') {

            var final_price = parseFloat(inputval) * 645.16;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_in' && area_output_unit == 'sq_cm') {

            var final_price = parseFloat(inputval) * 6.4516;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_in' && area_output_unit == 'sq_m') {

            var final_price = parseFloat(inputval) * 0.000645;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_in' && area_output_unit == 'sq_km') {

            var final_price = parseFloat(inputval) * 0.00000000064516;
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_in' && area_output_unit == 'sq_ft') {

            var final_price = parseFloat(inputval) / 144;
            op_price = final_price.toFixed(6);
        }

        else if (area_input_unit == 'sq_in' && area_output_unit == 'sq_yd') {

            var final_price = parseFloat(inputval) / 1296;
            op_price = final_price.toFixed(6);
        }

        else if (area_input_unit == 'sq_in' && area_output_unit == 'sq_mi') {

            var final_price = parseFloat(inputval) / parseFloat(4014489599.4792);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_ft' && area_output_unit == 'sq_mm') {

            var final_price = parseFloat(inputval) * parseFloat(92903.04);
            op_price = final_price;
        }
        else if (area_input_unit == 'sq_ft' && area_output_unit == 'sq_cm') {

            var final_price = parseFloat(inputval) * parseFloat(929.0304);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_ft' && area_output_unit == 'sq_m') {

            var final_price = parseFloat(inputval) * parseFloat(0.092903);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_ft' && area_output_unit == 'sq_km') {

            var final_price = parseFloat(inputval) * parseFloat(0.00000009290304);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_ft' && area_output_unit == 'sq_in') {

            var final_price = parseFloat(inputval) * parseFloat(144);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_ft' && area_output_unit == 'sq_yd') {

            var final_price = parseFloat(inputval) / parseFloat(9);
            op_price = final_price.toFixed(6);
        }

        else if (area_input_unit == 'sq_ft' && area_output_unit == 'sq_mi') {

            var final_price = parseFloat(inputval) / parseFloat(27878399.996383);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_yd' && area_output_unit == 'sq_mm') {

            var final_price = parseFloat(inputval) * parseFloat(836127.36);
            op_price = final_price.toFixed(6);
        }

        else if (area_input_unit == 'sq_yd' && area_output_unit == 'sq_cm') {

            var final_price = parseFloat(inputval) * parseFloat(8361.2736);
            op_price = final_price.toFixed(6);
        }

        else if (area_input_unit == 'sq_yd' && area_output_unit == 'sq_m') {

            var final_price = parseFloat(inputval) * parseFloat(0.836127);
            op_price = final_price.toFixed(6);
        }

        else if (area_input_unit == 'sq_yd' && area_output_unit == 'sq_km') {

            var final_price = parseFloat(inputval) * parseFloat(0.00000083612736);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_yd' && area_output_unit == 'sq_in') {

            var final_price = parseFloat(inputval) * parseFloat(1296);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_yd' && area_output_unit == 'sq_ft') {

            var final_price = parseFloat(inputval) * parseFloat(9);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_yd' && area_output_unit == 'sq_mi') {

            var final_price = parseFloat(inputval) / parseFloat(3097600);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_mi' && area_output_unit == 'sq_mm') {

            var final_price = parseFloat(inputval) * parseFloat(2589988110000);
            op_price = final_price;
        }
        else if (area_input_unit == 'sq_mi' && area_output_unit == 'sq_cm') {

            var final_price = parseFloat(inputval) * parseFloat(25899881100);
            op_price = final_price;
        }
        else if (area_input_unit == 'sq_mi' && area_output_unit == 'sq_m') {

            var final_price = parseFloat(inputval) * parseFloat(2589988.11);
            op_price = final_price;
        }

        else if (area_input_unit == 'sq_mi' && area_output_unit == 'sq_km') {

            var final_price = parseFloat(inputval) * parseFloat(2.589988);
            op_price = final_price.toFixed(2);
        }

        else if (area_input_unit == 'sq_mi' && area_output_unit == 'sq_in') {

            var final_price = parseFloat(inputval) * parseFloat(4014489599.4792);
            op_price = final_price.toFixed(4);
        }
        else if (area_input_unit == 'sq_mi' && area_output_unit == 'sq_ft') {

            var final_price = parseFloat(inputval) * parseFloat(27878399.996383);
            op_price = final_price.toFixed(4);
        }
        else if (area_input_unit == 'sq_mi' && area_output_unit == 'sq_yd') {

            var final_price = parseFloat(inputval) * parseFloat(3097599.999598);
            op_price = final_price.toFixed(5);
        }
        var condition = 'variabe_simple_products_condition';
        jQuery.ajax({
            url: pcv_var_arguments.vajax_url,
            type: 'post',
            data: {
                action: 'variable_simple_product_action',
                condition: condition,
                variable_id: variable_id,
                total_value: total_value,
                output_price: op_price,
                ext_mix_nonce_field: nonce

            },
            success: function (response) {
                var min_measurement = parseFloat(jQuery('#min_measurement').val() || 0);
                var max_measurement = parseFloat(jQuery('#max_measurement').val() || Infinity);
                var qtyRequired = document.getElementById('input_qty').value;
                if ((qtyRequired >= min_measurement) && (qtyRequired <= max_measurement)) {
                    jQuery('.single_add_to_cart_button').prop('disabled', false);
                }
                var price_form = pcv_var_arguments.vcurr_pos;

                // // attached with id

                if (measurement_type == 'area') {

                    // attached with id
                    // jQuery('.entry-summary .price .woocommerce-Price-amount bdi').html(currnecy + response);
                    // jQuery('.entry-summary .price del .woocommerce-Price-amount bdi').html('');

                    jQuery('#new_variation_price').val(response);
                    jQuery('#ext_amount').html(op_price + ' ' + area_output_unit);
                    var p_price = op_price * response
                    p_price = p_price.toFixed(4);
                    jQuery('#set_price').val(op_price * response);
                    jQuery('#set_mm').val(op_price);
                    // jQuery('.single_add_to_cart_button').removeAttr("disabled");
                    // jQuery('#RangeError').hide();
                    if (jQuery('#input_qty').val() == '') {

                        jQuery('#ext_amount').html('');
                        jQuery('#totalprice').html('');

                    }
                    if (jQuery('#set_price').val() == '0') {

                        jQuery('#ext_amount').html('');
                        jQuery('#totalprice').html('');
                        // jQuery('#RangeError').show().delay(3000).hide('slow');
                        // jQuery('.single_add_to_cart_button').attr("disabled", "disabled");
                    }
                    if (price_form == 'left') {
                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%s%v"
                        },
                            pc_var_arguments.pc_decimal,
                            pc_var_arguments.pc_thou_sep,
                            pc_var_arguments.pc_decimal_sep
                        );
                    } else if (price_form == 'left_space') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%s %v"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    } else if (price_form == 'right') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%v%s"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    } else if (price_form == 'right_space') {
                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%v %s"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    }
                    jQuery('#totalprice').html(op_price);

                }
            }
        });
    }


}
else if (pcv_var_arguments.pcv_type == 'incremental_length') {

    //-------------------------------
    // Variable for single dimenssion
    //-------------------------------
    jQuery(document).ready(function ($) {
        jQuery('form.variations_form').on('show_variation', function (event, variation) {
            var variation_id = variation.variation_id;
            if (variation_id) {
                jQuery('#il_variation_id').val(variation_id);
                getRequiredQty(variation_id);
                jQuery('#variable_product_table').css("display", "flex");
            }
        });
        // On unselected (or not selected) variation event
        jQuery('form.variations_form').on('hide_variation', function (event, variation) {
            jQuery('#variable_product_table').css("display", "none");
        });
        var inputField = jQuery('#input_qty');
        var incremental_value = parseFloat(jQuery('#incremental_value').val());
        var min_measurement = parseFloat(jQuery('#min_measurement').val());
        var max_measurement = parseFloat(jQuery('#max_measurement').val());

        jQuery('.v_plus').click(function () {
            var variation_id = jQuery('#il_variation_id').val();
            var currentValue = parseFloat(inputField.val()) || 0;
            var newValue = currentValue + incremental_value;
            if (newValue <= 0) {
                newValue = 0;
            }
            inputField.val(newValue);
            if ((newValue < min_measurement) || (newValue > max_measurement)) {
                jQuery('.single_add_to_cart_button').prop('disabled', true);
                jQuery('.min_max_error_message').css('display', 'block');
            }
            else {
                jQuery('.single_add_to_cart_button').prop('disabled', false);
                jQuery('.min_max_error_message').css('display', 'none');
            }
            getRequiredQty(variation_id);

        });
        jQuery('.v_minus').click(function () {
            var variation_id = jQuery('#il_variation_id').val();
            var currentValue = parseFloat(inputField.val()) || 0;
            var newValue = currentValue - incremental_value;
            if (newValue <= 0) {
                newValue = 0;
            }
            inputField.val(newValue);
            if ((newValue < min_measurement) || (newValue > max_measurement)) {
                jQuery('.single_add_to_cart_button').prop('disabled', true);
                jQuery('.min_max_error_message').css('display', 'block');
            }
            else {
                jQuery('.single_add_to_cart_button').prop('disabled', false);
                jQuery('.min_max_error_message').css('display', 'none');
            }

            getRequiredQty(variation_id);

        });
    });
    jQuery(function () {
        jQuery("#input_qty").on('input keydown change keypress ', function (event) {
            // if first enter period prevent and empty the textbox
            if (jQuery(this).val() == '.') {
                jQuery(this).val('');
            }

            // only allow one period at a time
            if (jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
                event.preventDefault();

            // only allow to enter numbers and period
            if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110) {
            } else {
                event.preventDefault();
            }
        });
    });
    let debounceTimer;

    function getRequiredQty(variation_id) {
        var min_measurement = parseFloat(jQuery('#min_measurement').val());
        var max_measurement = parseFloat(jQuery('#max_measurement').val());
        var qtyRequired = document.getElementById('input_qty').value;
        jQuery('.single_add_to_cart_button').prop('disabled', true);
        qtyRequired = qtyRequired.replace(/[^\d.]/g, '');
        // inputfieldvalue = inputfieldvalue.replace(/[^\d,.]/g, '');
        // Update the input field value with the sanitized value
        jQuery(this).val(qtyRequired);
        if (qtyRequired) {
            if ((qtyRequired < min_measurement) || (qtyRequired > max_measurement)) {

                jQuery('.single_add_to_cart_button').prop('disabled', true);
                jQuery('.min_max_error_message').show();
            }
            else {
                // jQuery('.single_add_to_cart_button').prop('disabled', false);
                jQuery('.min_max_error_message').hide();
            }
        }
        if (variation_id) {
            var var_id = variation_id;
        } else {
            var var_id = jQuery('input.variation_id').val();
        }
        if (qtyRequired) {
            // debounce AJAX call
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                final_ajax_callback(var_id, qtyRequired);
            }, 500);
        }
    }
    function final_ajax_callback(variable_id, total_value) {
        jQuery('#totalprice').html('<i class="fa fa-spinner fa-spin"></i>');
        var measurement_type = jQuery('#measurement_type').val();
        var il_input_unit = jQuery('#_ext_incremental_length_unit').val();
        var il_output_unit = jQuery('#_ext_incremental_length_output_unit').val();

        inputval = total_value;
        if (il_input_unit == 'm' && il_output_unit == 'ft') {

            var final_price = parseFloat(inputval) / parseFloat(0.3048);
            op_price = final_price;

        }
        else if (il_input_unit == 'm' && il_output_unit == 'yd') {

            var final_price = parseFloat(inputval) * parseFloat(1.0936);
            op_price = final_price;

        }
        else if (il_input_unit == 'ft' && il_output_unit == 'm') {

            var final_price = parseFloat(inputval) * parseFloat(0.3048);
            op_price = final_price;
        }

        else if (il_input_unit == 'ft' && il_output_unit == 'yd') {

            var final_price = parseFloat(inputval) / parseFloat(3);
            op_price = final_price;
        }

        else if (il_input_unit == 'yd' && il_output_unit == 'm') {
            var final_price = parseFloat(inputval) * parseFloat(0.9144);
            op_price = final_price;
        }

        else if (il_input_unit == 'yd' && il_output_unit == 'ft') {

            var final_price = parseFloat(inputval) * parseFloat(3);
            op_price = final_price;
        }
        else {
            var final_price = parseFloat(inputval);
            op_price = final_price;

        }
        var condition = 'variabe_simple_products_condition';
        jQuery.ajax({
            url: pcv_var_arguments.vajax_url,
            type: 'post',
            data: {
                action: 'variable_simple_product_action',
                condition: condition,
                variable_id: variable_id,
                total_value: total_value,
                output_price: op_price,
                ext_mix_nonce_field: nonce

            },
            success: function (response) {
                var min_measurement = parseFloat(jQuery('#min_measurement').val() || 0);
                var max_measurement = parseFloat(jQuery('#max_measurement').val() || Infinity);
                var qtyRequired = document.getElementById('input_qty').value;
                if ((qtyRequired >= min_measurement) && (qtyRequired <= max_measurement)) {
                    jQuery('.single_add_to_cart_button').prop('disabled', false);
                }
                var price_form = pcv_var_arguments.vcurr_pos;
                if (measurement_type == 'incremental_length') {
                    // attached with id
                    // jQuery('.entry-summary .price .woocommerce-Price-amount bdi').html(currnecy + response);
                    // jQuery('.entry-summary .price del .woocommerce-Price-amount bdi').html('');

                    jQuery('#new_variation_price').val(response);
                    jQuery('#ext_amount').html(op_price + ' ' + il_output_unit);
                    var p_price = op_price * response
                    p_price = p_price.toFixed(4);
                    jQuery('#set_price').val(op_price * response);
                    jQuery('#set_mm').val(op_price);
                    // jQuery('.single_add_to_cart_button').removeAttr("disabled");
                    // jQuery('#RangeError').hide();
                    if (jQuery('#input_qty').val() == '') {

                        jQuery('#ext_amount').html('');
                        jQuery('#totalprice').html('');

                    }
                    if (jQuery('#set_price').val() == '0') {

                        jQuery('#ext_amount').html('');
                        jQuery('#totalprice').html('');
                        // jQuery('#RangeError').show().delay(3000).hide('slow');
                        // jQuery('.single_add_to_cart_button').attr("disabled", "disabled");

                    }
                    if (price_form == 'left') {
                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%s%v"
                        },
                            pc_var_arguments.pc_decimal,
                            pc_var_arguments.pc_thou_sep,
                            pc_var_arguments.pc_decimal_sep
                        );

                    }
                    else if (price_form == 'left_space') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%s %v"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    } else if (price_form == 'right') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%v%s"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    } else if (price_form == 'right_space') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%v %s"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    }
                    jQuery('#totalprice').html(op_price);
                }

            }
        });
    }


}
else if (pcv_var_arguments.pcv_type == 'volume') {


    //-------------------------------
    // Variable for single dimenssion
    //-------------------------------
    jQuery(document).ready(function ($) {
        jQuery('form.variations_form').on('show_variation', function (event, variation) {
            var variation_id = variation.variation_id;
            var id = jQuery('input[name="product_id"]').val();
            if (variation_id) {
                getRequiredQty(variation_id);
                jQuery('#variable_product_table').css("display", "flex");
                setTimeout(function () {
                    var max = jQuery('input[name="field_meta_max_' + id + '"]').val();
                    var min = jQuery('input[name="field_meta_min_' + id + '"]').val();
                    if (max != '') {
                        jQuery('input.qty').attr('max', max);
                    }
                    if (min != '') {
                        jQuery('input.qty').attr('min', min);
                    }
                }, 500);
            }
        });
        // On unselected (or not selected) variation event
        jQuery('form.variations_form').on('hide_variation', function (event, variation) {
            jQuery('#variable_product_table').css("display", "none");
        });
    });
    jQuery(function () {
        jQuery("#input_qty").on('input keydown change keypress ', function (event) {
            // if first enter period prevent and empty the textbox
            if (jQuery(this).val() == '.') {
                jQuery(this).val('');
            }

            // only allow one period at a time
            if (jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
                event.preventDefault();

            // only allow to enter numbers and period
            if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110) {
            } else {
                event.preventDefault();
            }
        });
    });
    let debounceTimer;
    function getRequiredQty(variation_id) {
        var min_measurement = parseFloat(jQuery('#min_measurement').val());
        var max_measurement = parseFloat(jQuery('#max_measurement').val());
        var qtyRequired = document.getElementById('input_qty').value;
        jQuery('.single_add_to_cart_button').prop('disabled', true);

        // Remove any non-numeric characters using a regular expression
        // inputfieldvalue = inputfieldvalue.replace(/\D/g, '');
        qtyRequired = qtyRequired.replace(/[^\d.]/g, '');
        // inputfieldvalue = inputfieldvalue.replace(/[^\d,.]/g, '');


        // Update the input field value with the sanitized value
        jQuery(this).val(qtyRequired);
        if (qtyRequired) {
            if ((qtyRequired < min_measurement) || (qtyRequired > max_measurement)) {

                // jQuery('.single_add_to_cart_button').prop('disabled', true);
                jQuery('.min_max_error_message').show();
            }
            else {
                // jQuery('.single_add_to_cart_button').prop('disabled', false);
                jQuery('.min_max_error_message').hide();
            }
        }
        if (variation_id) {
            var var_id = variation_id;
        } else {
            var var_id = jQuery('input.variation_id').val();
        }
        if (qtyRequired) {
            // debounce AJAX call
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                final_ajax_callback(var_id, qtyRequired);
            }, 500);
        }
    }
    function final_ajax_callback(variable_id, total_value) {
        jQuery('#totalprice').html('<i class="fa fa-spinner fa-spin"></i>');
        var measurement_type = jQuery('#measurement_type').val();
        var _ext_volume_input_meta = jQuery('#_ext_volume_unit_meta').val();
        var _ext_volume_output_meta = jQuery('#_ext_volume_output_meta').val();

        inputval = total_value;
        if (_ext_volume_input_meta == 'ml' && _ext_volume_output_meta == 'l') {

            var final_price = parseFloat(inputval) / parseFloat(1000);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == _ext_volume_output_meta) {

            var final_price = parseFloat(inputval);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'ml' && _ext_volume_output_meta == 'cu_m') {

            var final_price = parseFloat(inputval) / parseFloat(1000000);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'ml' && _ext_volume_output_meta == 'cup') {

            var final_price = parseFloat(inputval) * parseFloat(0.004227);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'ml' && _ext_volume_output_meta == 'pt') {

            var final_price = parseFloat(inputval) * parseFloat(0.002113);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'ml' && _ext_volume_output_meta == 'qt') {

            var final_price = parseFloat(inputval) * parseFloat(0.001057);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'ml' && _ext_volume_output_meta == 'gal') {

            var final_price = parseFloat(inputval) * parseFloat(0.000264);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'ml' && _ext_volume_output_meta == 'fl_oz') {

            var final_price = parseFloat(inputval) * parseFloat(0.033814);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'ml' && _ext_volume_output_meta == 'cu_in') {

            var final_price = parseFloat(inputval) * parseFloat(0.061024);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'ml' && _ext_volume_output_meta == 'cu_ft') {

            var final_price = parseFloat(inputval) * parseFloat(0.000035315);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'ml' && _ext_volume_output_meta == 'cu_yd') {

            var final_price = parseFloat(inputval) / parseFloat(764554.85798);
            op_price = final_price.toFixed(15);

        }
        else if (_ext_volume_input_meta == 'l' && _ext_volume_output_meta == 'ml') {

            var final_price = parseFloat(inputval) * parseFloat(1000);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'l' && _ext_volume_output_meta == 'cu_m') {

            var final_price = parseFloat(inputval) / parseFloat(1000);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'l' && _ext_volume_output_meta == 'cup') {

            var final_price = parseFloat(inputval) * parseFloat(4.226753);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'l' && _ext_volume_output_meta == 'pt') {

            var final_price = parseFloat(inputval) * parseFloat(2.113376);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'l' && _ext_volume_output_meta == 'qt') {

            var final_price = parseFloat(inputval) * parseFloat(1.056688);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'l' && _ext_volume_output_meta == 'gal') {

            var final_price = parseFloat(inputval) * parseFloat(0.264172);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'l' && _ext_volume_output_meta == 'fl_oz') {

            var final_price = parseFloat(inputval) * parseFloat(33.814023);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'l' && _ext_volume_output_meta == 'cu_in') {

            var final_price = parseFloat(inputval) * parseFloat(61.023744);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'l' && _ext_volume_output_meta == 'cu_ft') {

            var final_price = parseFloat(inputval) * parseFloat(0.035315);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'l' && _ext_volume_output_meta == 'cu_yd') {

            var final_price = parseFloat(inputval) * parseFloat(0.001308);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_m' && _ext_volume_output_meta == 'ml') {

            var final_price = parseFloat(inputval) * parseFloat(1000000);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_m' && _ext_volume_output_meta == 'l') {

            var final_price = parseFloat(inputval) * parseFloat(1000);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_m' && _ext_volume_output_meta == 'cup') {

            var final_price = parseFloat(inputval) * parseFloat(4226.752838);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_m' && _ext_volume_output_meta == 'pt') {

            var final_price = parseFloat(inputval) * parseFloat(2113.376419);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_m' && _ext_volume_output_meta == 'qt') {

            var final_price = parseFloat(inputval) * parseFloat(1056.688209);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_m' && _ext_volume_output_meta == 'gal') {

            var final_price = parseFloat(inputval) * parseFloat(264.172052);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_m' && _ext_volume_output_meta == 'fl_oz') {

            var final_price = parseFloat(inputval) * parseFloat(33814.022702);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_m' && _ext_volume_output_meta == 'cu_in') {

            var final_price = parseFloat(inputval) * parseFloat(61023.744095);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_m' && _ext_volume_output_meta == 'cu_ft') {

            var final_price = parseFloat(inputval) * parseFloat(35.314667);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_m' && _ext_volume_output_meta == 'cu_yd') {

            var final_price = parseFloat(inputval) * parseFloat(1.307951);
            op_price = final_price;

        }

        else if (_ext_volume_input_meta == 'cup' && _ext_volume_output_meta == 'ml') {

            var final_price = parseFloat(inputval) * parseFloat(236.588236);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cup' && _ext_volume_output_meta == 'l') {

            var final_price = parseFloat(inputval) * parseFloat(0.236588);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cup' && _ext_volume_output_meta == 'cu_m') {

            var final_price = parseFloat(inputval) * parseFloat(0.000237);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cup' && _ext_volume_output_meta == 'pt') {

            var final_price = parseFloat(inputval) / parseFloat(2);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cup' && _ext_volume_output_meta == 'qt') {

            var final_price = parseFloat(inputval) / parseFloat(4);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cup' && _ext_volume_output_meta == 'gal') {

            var final_price = parseFloat(inputval) / parseFloat(16);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cup' && _ext_volume_output_meta == 'fl_oz') {

            var final_price = parseFloat(inputval) * parseFloat(8);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cup' && _ext_volume_output_meta == 'cu_in') {

            var final_price = parseFloat(inputval) * parseFloat(14.4375);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cup' && _ext_volume_output_meta == 'cu_ft') {

            var final_price = parseFloat(inputval) * parseFloat(0.008355);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cup' && _ext_volume_output_meta == 'cu_yd') {

            var final_price = parseFloat(inputval) * parseFloat(0.000309);
            op_price = final_price;

        }


        else if (_ext_volume_input_meta == 'pt' && _ext_volume_output_meta == 'ml') {

            var final_price = parseFloat(inputval) * parseFloat(473.176473);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'pt' && _ext_volume_output_meta == 'l') {

            var final_price = parseFloat(inputval) * parseFloat(0.473176);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'pt' && _ext_volume_output_meta == 'cu_m') {

            var final_price = parseFloat(inputval) * parseFloat(0.000473);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'pt' && _ext_volume_output_meta == 'cup') {

            var final_price = parseFloat(inputval) * parseFloat(2);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'pt' && _ext_volume_output_meta == 'qt') {

            var final_price = parseFloat(inputval) / parseFloat(2);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'pt' && _ext_volume_output_meta == 'gal') {

            var final_price = parseFloat(inputval) / parseFloat(8);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'pt' && _ext_volume_output_meta == 'fl_oz') {

            var final_price = parseFloat(inputval) * parseFloat(16);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'pt' && _ext_volume_output_meta == 'cu_in') {

            var final_price = parseFloat(inputval) * parseFloat(28.875);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'pt' && _ext_volume_output_meta == 'cu_ft') {

            var final_price = parseFloat(inputval) * parseFloat(0.01671);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'pt' && _ext_volume_output_meta == 'cu_yd') {

            var final_price = parseFloat(inputval) * parseFloat(0.000619);
            op_price = final_price;

        }


        else if (_ext_volume_input_meta == 'qt' && _ext_volume_output_meta == 'ml') {

            var final_price = parseFloat(inputval) * parseFloat(946.352946);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'qt' && _ext_volume_output_meta == 'l') {

            var final_price = parseFloat(inputval) * parseFloat(0.946353);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'qt' && _ext_volume_output_meta == 'cu_m') {

            var final_price = parseFloat(inputval) * parseFloat(0.000946);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'qt' && _ext_volume_output_meta == 'cup') {

            var final_price = parseFloat(inputval) * parseFloat(4);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'qt' && _ext_volume_output_meta == 'pt') {

            var final_price = parseFloat(inputval) * parseFloat(2);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'qt' && _ext_volume_output_meta == 'gal') {

            var final_price = parseFloat(inputval) / parseFloat(4);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'qt' && _ext_volume_output_meta == 'fl_oz') {

            var final_price = parseFloat(inputval) * parseFloat(32);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'qt' && _ext_volume_output_meta == 'cu_in') {

            var final_price = parseFloat(inputval) * parseFloat(57.75);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'qt' && _ext_volume_output_meta == 'cu_ft') {

            var final_price = parseFloat(inputval) * parseFloat(0.03342);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'qt' && _ext_volume_output_meta == 'cu_yd') {

            var final_price = parseFloat(inputval) * parseFloat(0.001238);
            op_price = final_price;

        }


        else if (_ext_volume_input_meta == 'gal' && _ext_volume_output_meta == 'ml') {

            var final_price = parseFloat(inputval) * parseFloat(3785.411784);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'gal' && _ext_volume_output_meta == 'l') {

            var final_price = parseFloat(inputval) * parseFloat(3.785412);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'gal' && _ext_volume_output_meta == 'cu_m') {

            var final_price = parseFloat(inputval) * parseFloat(0.003785);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'gal' && _ext_volume_output_meta == 'cup') {

            var final_price = parseFloat(inputval) * parseFloat(16);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'gal' && _ext_volume_output_meta == 'pt') {

            var final_price = parseFloat(inputval) * parseFloat(8);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'gal' && _ext_volume_output_meta == 'qt') {

            var final_price = parseFloat(inputval) * parseFloat(4);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'gal' && _ext_volume_output_meta == 'fl_oz') {

            var final_price = parseFloat(inputval) * parseFloat(128);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'gal' && _ext_volume_output_meta == 'cu_in') {

            var final_price = parseFloat(inputval) * parseFloat(231);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'gal' && _ext_volume_output_meta == 'cu_ft') {

            var final_price = parseFloat(inputval) * parseFloat(0.133681);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'gal' && _ext_volume_output_meta == 'cu_yd') {

            var final_price = parseFloat(inputval) * parseFloat(0.004951);
            op_price = final_price;

        }



        else if (_ext_volume_input_meta == 'fl_oz' && _ext_volume_output_meta == 'ml') {

            var final_price = parseFloat(inputval) * parseFloat(29.57353);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'fl_oz' && _ext_volume_output_meta == 'l') {

            var final_price = parseFloat(inputval) * parseFloat(0.029574);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'fl_oz' && _ext_volume_output_meta == 'cu_m') {

            var final_price = parseFloat(inputval) / parseFloat(33814);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'fl_oz' && _ext_volume_output_meta == 'cup') {

            var final_price = parseFloat(inputval) / parseFloat(8);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'fl_oz' && _ext_volume_output_meta == 'pt') {

            var final_price = parseFloat(inputval) / parseFloat(16);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'fl_oz' && _ext_volume_output_meta == 'qt') {

            var final_price = parseFloat(inputval) / parseFloat(32);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'fl_oz' && _ext_volume_output_meta == 'gal') {

            var final_price = parseFloat(inputval) / parseFloat(128);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'fl_oz' && _ext_volume_output_meta == 'cu_in') {

            var final_price = parseFloat(inputval) * parseFloat(1.804688);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'fl_oz' && _ext_volume_output_meta == 'cu_ft') {

            var final_price = parseFloat(inputval) * parseFloat(0.001044);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'fl_oz' && _ext_volume_output_meta == 'cu_yd') {

            var final_price = parseFloat(inputval) * parseFloat(0.0000386807163);
            op_price = final_price;

        }


        else if (_ext_volume_input_meta == 'cu_in' && _ext_volume_output_meta == 'ml') {

            var final_price = parseFloat(inputval) * parseFloat(16.387064);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_in' && _ext_volume_output_meta == 'l') {

            var final_price = parseFloat(inputval) * parseFloat(0.016387);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_in' && _ext_volume_output_meta == 'cu_m') {

            var final_price = parseFloat(inputval) / parseFloat(61024);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_in' && _ext_volume_output_meta == 'cup') {

            var final_price = parseFloat(inputval) * parseFloat(0.069264);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_in' && _ext_volume_output_meta == 'pt') {

            var final_price = parseFloat(inputval) * parseFloat(0.034632);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_in' && _ext_volume_output_meta == 'qt') {

            var final_price = parseFloat(inputval) * parseFloat(0.017316);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_in' && _ext_volume_output_meta == 'gal') {

            var final_price = parseFloat(inputval) / parseFloat(231);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_in' && _ext_volume_output_meta == 'fl_oz') {

            var final_price = parseFloat(inputval) * parseFloat(0.554113);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_in' && _ext_volume_output_meta == 'cu_ft') {

            var final_price = parseFloat(inputval) * parseFloat(0.000579);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_in' && _ext_volume_output_meta == 'cu_yd') {

            var final_price = parseFloat(inputval) / parseFloat(46656);
            op_price = final_price;

        }


        else if (_ext_volume_input_meta == 'cu_ft' && _ext_volume_output_meta == 'ml') {

            var final_price = parseFloat(inputval) * parseFloat(28316.846);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_ft' && _ext_volume_output_meta == 'l') {

            var final_price = parseFloat(inputval) * parseFloat(28.316846);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_ft' && _ext_volume_output_meta == 'cu_m') {

            var final_price = parseFloat(inputval) * parseFloat(0.028317);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_ft' && _ext_volume_output_meta == 'cup') {

            var final_price = parseFloat(inputval) * parseFloat(119.688309);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_ft' && _ext_volume_output_meta == 'pt') {

            var final_price = parseFloat(inputval) * parseFloat(59.844155);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_ft' && _ext_volume_output_meta == 'qt') {

            var final_price = parseFloat(inputval) * parseFloat(29.922077);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_ft' && _ext_volume_output_meta == 'gal') {

            var final_price = parseFloat(inputval) * parseFloat(7.480519);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_ft' && _ext_volume_output_meta == 'fl_oz') {

            var final_price = parseFloat(inputval) * parseFloat(957.506473);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_ft' && _ext_volume_output_meta == 'cu_in') {

            var final_price = parseFloat(inputval) * parseFloat(1727.999964);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_ft' && _ext_volume_output_meta == 'cu_yd') {

            var final_price = parseFloat(inputval) * parseFloat(0.037037);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_yd' && _ext_volume_output_meta == 'ml') {

            var final_price = parseFloat(inputval) * parseFloat(764554.87);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_yd' && _ext_volume_output_meta == 'l') {

            var final_price = parseFloat(inputval) * parseFloat(764.55487);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_yd' && _ext_volume_output_meta == 'cu_m') {

            var final_price = parseFloat(inputval) * parseFloat(0.764555);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_yd' && _ext_volume_output_meta == 'cup') {

            var final_price = parseFloat(inputval) * parseFloat(3231.584467);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_yd' && _ext_volume_output_meta == 'pt') {

            var final_price = parseFloat(inputval) * parseFloat(1615.792208);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_yd' && _ext_volume_output_meta == 'qt') {

            var final_price = parseFloat(inputval) * parseFloat(807.896117);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_yd' && _ext_volume_output_meta == 'gal') {

            var final_price = parseFloat(inputval) * parseFloat(201.974029);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_yd' && _ext_volume_output_meta == 'fl_oz') {

            var final_price = parseFloat(inputval) * parseFloat(25852.675731);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_yd' && _ext_volume_output_meta == 'cu_in') {

            var final_price = parseFloat(inputval) * parseFloat(46656.000733);
            op_price = final_price;

        }
        else if (_ext_volume_input_meta == 'cu_yd' && _ext_volume_output_meta == 'cu_ft') {

            var final_price = parseFloat(inputval) * parseFloat(27.000001);
            op_price = final_price;

        }

        var condition = 'variabe_simple_products_condition';
        jQuery.ajax({
            url: pcv_var_arguments.vajax_url,
            type: 'post',
            data: {
                action: 'variable_simple_product_action',
                condition: condition,
                variable_id: variable_id,
                total_value: total_value,
                output_price: op_price,
                ext_mix_nonce_field: nonce

            },
            success: function (response) {
                var min_measurement = parseFloat(jQuery('#min_measurement').val() || 0);
                var max_measurement = parseFloat(jQuery('#max_measurement').val() || Infinity);
                var qtyRequired = document.getElementById('input_qty').value;
                if ((qtyRequired >= min_measurement) && (qtyRequired <= max_measurement)) {
                    jQuery('.single_add_to_cart_button').prop('disabled', false);
                }
                var price_form = pcv_var_arguments.vcurr_pos;
                // // attached with id
                if (measurement_type == 'volume') {

                    // attached with id
                    // jQuery('.entry-summary .price .woocommerce-Price-amount bdi').html(currnecy + response);
                    // jQuery('.entry-summary .price del .woocommerce-Price-amount bdi').html('');

                    jQuery('#new_variation_price').val(response);
                    jQuery('#ext_amount').html(op_price + ' ' + _ext_volume_output_meta);
                    var p_price = op_price * response
                    p_price = p_price.toFixed(4);
                    jQuery('#set_price').val(op_price * response);
                    jQuery('#set_mm').val(op_price);
                    // jQuery('.single_add_to_cart_button').removeAttr("disabled");
                    // jQuery('#RangeError').hide();
                    if (jQuery('#input_qty').val() == '') {

                        jQuery('#ext_amount').html('');
                        jQuery('#totalprice').html('');

                    }

                    if (jQuery('#set_price').val() == '0') {

                        jQuery('#ext_amount').html('');
                        jQuery('#totalprice').html('');
                        // jQuery('#RangeError').show().delay(3000).hide('slow');
                        // jQuery('.single_add_to_cart_button').attr("disabled", "disabled");
                    }
                    if (price_form == 'left') {
                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%s%v"
                        },
                            pc_var_arguments.pc_decimal,
                            pc_var_arguments.pc_thou_sep,
                            pc_var_arguments.pc_decimal_sep
                        );
                    } else if (price_form == 'left_space') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%s %v"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    } else if (price_form == 'right') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%v%s"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    } else if (price_form == 'right_space') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%v %s"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    }
                    jQuery('#totalprice').html(op_price);
                }
            }
        });
    }


} else if (pcv_var_arguments.pcv_type == 'length') {


    //-------------------------------
    // Variable for single dimenssion
    //-------------------------------
    jQuery(document).ready(function ($) {
        jQuery('form.variations_form').on('show_variation', function (event, variation) {
            var variation_id = variation.variation_id;
            if (variation_id) {
                getRequiredQty(variation_id);
                jQuery('#variable_product_table').css("display", "flex");
            }
        });
        // On unselected (or not selected) variation event
        jQuery('form.variations_form').on('hide_variation', function (event, variation) {
            jQuery('#variable_product_table').css("display", "none");
        });
    });
    jQuery(function () {
        jQuery("#input_qty").on('input keydown change keypress ', function (event) {
            // if first enter period prevent and empty the textbox
            if (jQuery(this).val() == '.') {
                jQuery(this).val('');
            }

            // only allow one period at a time
            if (jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
                event.preventDefault();

            // only allow to enter numbers and period
            if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110) {
            } else {
                event.preventDefault();
            }
        });
    });
    let debounceTimer;
    function getRequiredQty(variation_id) {
        var min_measurement = parseFloat(jQuery('#min_measurement').val());
        var max_measurement = parseFloat(jQuery('#max_measurement').val());
        var qtyRequired = document.getElementById('input_qty').value;
        jQuery('.single_add_to_cart_button').prop('disabled', true);
        // Remove any non-numeric characters using a regular expression
        // inputfieldvalue = inputfieldvalue.replace(/\D/g, '');
        qtyRequired = qtyRequired.replace(/[^\d.]/g, '');
        // inputfieldvalue = inputfieldvalue.replace(/[^\d,.]/g, '');


        // Update the input field value with the sanitized value
        jQuery(this).val(qtyRequired);
        if (jQuery('#var_length_fractional_quantity').length) {
            var fractionalValue = parseFloat(jQuery('#var_length_fractional_quantity').val()) || 0;
            qtyRequired = parseFloat(qtyRequired) + fractionalValue;
        }
        if (qtyRequired) {
            if ((qtyRequired < min_measurement) || (qtyRequired > max_measurement)) {

                // jQuery('.single_add_to_cart_button').prop('disabled', true);
                jQuery('.min_max_error_message').show();
            }
            else {
                // jQuery('.single_add_to_cart_button').prop('disabled', false);
                jQuery('.min_max_error_message').hide();
            }
        }
        if (variation_id) {
            var var_id = variation_id;
        } else {
            var var_id = jQuery('input.variation_id').val();
        }
        if (qtyRequired) {
            // debounce AJAX call
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                final_ajax_callback(var_id, qtyRequired);
            }, 500);
        }
    }
    function final_ajax_callback(variable_id, total_value) {
        jQuery('#totalprice').html('<i class="fa fa-spinner fa-spin"></i>');
        var measurement_type = jQuery('#measurement_type').val();
        var _ext_length_input_meta = jQuery('#_ext_length_unit_meta').val();
        var _ext_length_output_meta = jQuery('#_ext_length_output_meta').val();

        inputval = total_value;
        if (_ext_length_input_meta == 'mm' && _ext_length_output_meta == 'cm') {

            var final_price = parseFloat(inputval) / parseFloat(10);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == _ext_length_output_meta) {

            var final_price = parseFloat(inputval);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'mm' && _ext_length_output_meta == 'm') {

            var final_price = parseFloat(inputval) / parseFloat(1000);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'mm' && _ext_length_output_meta == 'km') {

            var final_price = parseFloat(inputval) / parseFloat(1000000);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'mm' && _ext_length_output_meta == 'in') {

            var final_price = parseFloat(inputval) * parseFloat(0.039370);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'mm' && _ext_length_output_meta == 'ft') {

            var final_price = parseFloat(inputval) / parseFloat(304.8);
            op_price = final_price.toFixed(8);

        }
        else if (_ext_length_input_meta == 'mm' && _ext_length_output_meta == 'yd') {

            var final_price = parseFloat(inputval) * parseFloat(0.001094);
            op_price = final_price.toFixed(6);

        }
        else if (_ext_length_input_meta == 'mm' && _ext_length_output_meta == 'yd') {

            var final_price = parseFloat(inputval) / parseFloat(914);
            op_price = final_price.toFixed(6);

        }
        else if (_ext_length_input_meta == 'mm' && _ext_length_output_meta == 'mi') {

            var final_price = parseFloat(inputval) / parseFloat(1609344);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'cm' && _ext_length_output_meta == 'mm') {

            var final_price = parseFloat(inputval) * parseFloat(10);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'cm' && _ext_length_output_meta == 'm') {

            var final_price = parseFloat(inputval) / parseFloat(100);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'cm' && _ext_length_output_meta == 'km') {

            var final_price = parseFloat(inputval) / parseFloat(100000);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'cm' && _ext_length_output_meta == 'in') {

            var final_price = parseFloat(inputval) * parseFloat(0.39370);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'cm' && _ext_length_output_meta == 'ft') {

            var final_price = parseFloat(inputval) / parseFloat(30.48);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'cm' && _ext_length_output_meta == 'yd') {

            var final_price = parseFloat(inputval) * parseFloat(0.010936132983);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'cm' && _ext_length_output_meta == 'mi') {

            var final_price = parseFloat(inputval) / parseFloat(160934.4);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'm' && _ext_length_output_meta == 'mm') {

            var final_price = parseFloat(inputval) * parseFloat(1000);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'm' && _ext_length_output_meta == 'cm') {

            var final_price = parseFloat(inputval) * parseFloat(100);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'm' && _ext_length_output_meta == 'km') {

            var final_price = parseFloat(inputval) / parseFloat(1000);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'm' && _ext_length_output_meta == 'in') {

            var final_price = parseFloat(inputval) / parseFloat(0.0254);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'm' && _ext_length_output_meta == 'ft') {

            var final_price = parseFloat(inputval) / parseFloat(0.3048);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'm' && _ext_length_output_meta == 'yd') {

            var final_price = parseFloat(inputval) * parseFloat(1.0936);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'm' && _ext_length_output_meta == 'mi') {

            var final_price = parseFloat(inputval) * parseFloat(0.000621371);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'km' && _ext_length_output_meta == 'mm') {

            var final_price = parseFloat(inputval) * parseFloat(1000000);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'km' && _ext_length_output_meta == 'cm') {

            var final_price = parseFloat(inputval) * parseFloat(100000);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'km' && _ext_length_output_meta == 'm') {

            var final_price = parseFloat(inputval) * parseFloat(1000);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'km' && _ext_length_output_meta == 'in') {

            var final_price = parseFloat(inputval) * parseFloat(39370);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'km' && _ext_length_output_meta == 'ft') {

            var final_price = parseFloat(inputval) * parseFloat(3280.839895);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'km' && _ext_length_output_meta == 'yd') {

            var final_price = parseFloat(inputval) * parseFloat(1093.613298);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'km' && _ext_length_output_meta == 'mi') {

            var final_price = parseFloat(inputval) * parseFloat(0.621371);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'in' && _ext_length_output_meta == 'mm') {

            var final_price = parseFloat(inputval) * parseFloat(25.4);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'in' && _ext_length_output_meta == 'cm') {

            var final_price = parseFloat(inputval) * parseFloat(2.54);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'in' && _ext_length_output_meta == 'm') {

            var final_price = parseFloat(inputval) * parseFloat(0.0254);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'in' && _ext_length_output_meta == 'km') {

            var final_price = parseFloat(inputval) / parseFloat(39370);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'in' && _ext_length_output_meta == 'ft') {

            var final_price = parseFloat(inputval) / parseFloat(12);
            op_price = final_price.toFixed(3);

        }
        else if (_ext_length_input_meta == 'in' && _ext_length_output_meta == 'yd') {

            var final_price = parseFloat(inputval) / parseFloat(36);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'in' && _ext_length_output_meta == 'mi') {

            var final_price = parseFloat(inputval) / parseFloat(63360);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'ft' && _ext_length_output_meta == 'mm') {

            var final_price = parseFloat(inputval) * parseFloat(304.8);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'ft' && _ext_length_output_meta == 'cm') {

            var final_price = parseFloat(inputval) * parseFloat(30.48);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'ft' && _ext_length_output_meta == 'm') {

            var final_price = parseFloat(inputval) * parseFloat(0.3048);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'ft' && _ext_length_output_meta == 'km') {

            var final_price = parseFloat(inputval) * parseFloat(0.000305);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'ft' && _ext_length_output_meta == 'in') {

            var final_price = parseFloat(inputval) * parseFloat(12);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'ft' && _ext_length_output_meta == 'yd') {

            var final_price = parseFloat(inputval) / parseFloat(3);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'ft' && _ext_length_output_meta == 'mi') {

            var final_price = parseFloat(inputval) / parseFloat(5280);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'yd' && _ext_length_output_meta == 'mm') {

            var final_price = parseFloat(inputval) * parseFloat(914.4);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'yd' && _ext_length_output_meta == 'cm') {

            var final_price = parseFloat(inputval) * parseFloat(91.44);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'yd' && _ext_length_output_meta == 'm') {

            var final_price = parseFloat(inputval) * parseFloat(0.9144);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'yd' && _ext_length_output_meta == 'km') {

            var final_price = parseFloat(inputval) * parseFloat(0.000914);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'yd' && _ext_length_output_meta == 'in') {

            var final_price = parseFloat(inputval) * parseFloat(36);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'yd' && _ext_length_output_meta == 'ft') {

            var final_price = parseFloat(inputval) * parseFloat(3);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'yd' && _ext_length_output_meta == 'mi') {

            var final_price = parseFloat(inputval) / parseFloat(1760);
            op_price = final_price;

        }

        else if (_ext_length_input_meta == 'mi' && _ext_length_output_meta == 'mm') {

            var final_price = parseFloat(inputval) * parseFloat(1609344);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'mi' && _ext_length_output_meta == 'cm') {

            var final_price = parseFloat(inputval) * parseFloat(160934.4);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'mi' && _ext_length_output_meta == 'm') {

            var final_price = parseFloat(inputval) * parseFloat(1609.344);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'mi' && _ext_length_output_meta == 'km') {

            var final_price = parseFloat(inputval) * parseFloat(1.609344);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'mi' && _ext_length_output_meta == 'in') {

            var final_price = parseFloat(inputval) * parseFloat(63360);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'mi' && _ext_length_output_meta == 'ft') {

            var final_price = parseFloat(inputval) * parseFloat(5280);
            op_price = final_price;

        }
        else if (_ext_length_input_meta == 'mi' && _ext_length_output_meta == 'yd') {

            var final_price = parseFloat(inputval) * parseFloat(1760);
            op_price = final_price;

        }

        var condition = 'variabe_simple_products_condition';
        jQuery.ajax({
            url: pcv_var_arguments.vajax_url,
            type: 'post',
            data: {
                action: 'variable_simple_product_action',
                condition: condition,
                variable_id: variable_id,
                total_value: total_value,
                output_price: op_price,
                ext_mix_nonce_field: nonce

            },
            success: function (response) {
                var min_measurement = parseFloat(jQuery('#min_measurement').val() || 0);
                var max_measurement = parseFloat(jQuery('#max_measurement').val() || Infinity);
                var qtyRequired = document.getElementById('input_qty').value;
                if ((qtyRequired >= min_measurement) && (qtyRequired <= max_measurement)) {
                    jQuery('.single_add_to_cart_button').prop('disabled', false);
                }
                var price_form = pcv_var_arguments.vcurr_pos;

                if (measurement_type == 'length') {

                    // attached with id
                    // jQuery('.entry-summary .price .woocommerce-Price-amount bdi').html(currnecy + response); 
                    // jQuery('.entry-summary .price del .woocommerce-Price-amount bdi').html('');

                    jQuery('#new_variation_price').val(response);
                    jQuery('#ext_amount').html(op_price + ' ' + _ext_length_output_meta);
                    var p_price = op_price * response
                    p_price = p_price.toFixed(3);
                    jQuery('#totalprice').html(currnecy + p_price);
                    jQuery('#set_price').val(op_price * response);
                    jQuery('#set_mm').val(op_price);
                    // jQuery('.single_add_to_cart_button').removeAttr("disabled");
                    // jQuery('#RangeError').hide();
                    if (jQuery('#input_qty').val() == '') {

                        jQuery('#ext_amount').html('');
                        jQuery('#totalprice').html('');

                    }
                    if (jQuery('#set_price').val() == '0') {

                        jQuery('#ext_amount').html('');
                        jQuery('#totalprice').html('');
                        // jQuery('#RangeError').show().delay(3000).hide('slow');
                        // jQuery('.single_add_to_cart_button').attr("disabled", "disabled");
                    }
                    if (price_form == 'left') {
                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%s%v"
                        },
                            pc_var_arguments.pc_decimal,
                            pc_var_arguments.pc_thou_sep,
                            pc_var_arguments.pc_decimal_sep
                        );

                    } else if (price_form == 'left_space') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%s %v"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    } else if (price_form == 'right') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%v%s"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    } else if (price_form == 'right_space') {

                        op_price = accounting.formatMoney(p_price, {
                            symbol: currnecy,
                            format: "%v %s"
                        },
                            pcv_var_arguments.pcv_decimal,
                            pcv_var_arguments.pcv_thou_sep,
                            pcv_var_arguments.pcv_decimal_sep
                        ); // €4.999,99

                    }
                    jQuery('#totalprice').html(op_price);
                }
            }
        });
    }


} else if (pcv_var_arguments.pcv_type == 'area_lw') {


    //-------------------------------
    // Variable for double dimenssion
    //-------------------------------
    jQuery(document).ready(function ($) {
        jQuery('form.variations_form').on('show_variation', function (event, variation) {
            var variation_id = variation.variation_id;
            if (variation_id) {
                getRequiredQty(variation_id);
                jQuery('#variable_product_table').css("display", "flex");
            }
        });
        // On unselected (or not selected) variation event
        jQuery('form.variations_form').on('hide_variation', function (event, variation) {
            jQuery('#variable_product_table').css("display", "none");
        });
    });
    jQuery(function () {
        jQuery("#vlength_qty_area, #vwidth_qty_area").on('input keydown change keypress ', function (event) {

            // if first enter period prevent and empty the textbox
            if (jQuery(this).val() == '.') {
                jQuery(this).val('');
            }

            // only allow one period at a time
            if (jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
                event.preventDefault();

            // only allow to enter numbers and period
            if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110) {
            } else {
                event.preventDefault();
            }
        });
    });
    let debounceTimer;
    function getRequiredQty(variation_id) {
        var length = document.getElementById('vlength_qty_area').value;
        var width = document.getElementById('vwidth_qty_area').value;
        var arealw_width = parseFloat(jQuery('#width_qty_area').val());
        jQuery('.single_add_to_cart_button').prop('disabled', true);
        var status = false;
        var status_array = [];
        var width_fractional_quantity = 0;
        if (jQuery('#double_width_fractional_quantity').length) {
            width_fractional_quantity = parseFloat(jQuery('#double_width_fractional_quantity').val()) || 0;
            width = parseFloat(width) + width_fractional_quantity;
        }
        var min_arealw_width = parseFloat(jQuery('#arealw_min_width_meta').val());
        var max_arealw_width = parseFloat(jQuery('#arealw_max_width_meta').val());
        if (width) {
            if (width < min_arealw_width || width > max_arealw_width) {
                status_array.push(true);
                jQuery('.min_max_error_message_width').show();
            }
            else {
                jQuery('.min_max_error_message_width').hide();
            }
        }
        var min_arealw_length = parseFloat(jQuery('#arealw_min_length_meta').val());
        var max_arealw_length = parseFloat(jQuery('#arealw_max_length_meta').val());
        var length_fractional_quantity = 0;
        if (jQuery('#double_length_fractional_quantity').length) {
            length_fractional_quantity = parseFloat(jQuery('#double_length_fractional_quantity').val()) || 0;
            length = parseFloat(length) + length_fractional_quantity;
        }
        if (length) {
            if (length < min_arealw_length || length > max_arealw_length) {
                status_array.push(true);
                jQuery('.min_max_error_message_length').show();
            }
            else {
                jQuery('.min_max_error_message_length').hide();
            }
        }
        if (status_array.length) {
            for (var i = 0; i < status_array.length; i++) {
                if (status_array[i] == true) {
                    status = true;
                    break;

                }
            }
        }
        // jQuery('.single_add_to_cart_button').prop('disabled',status);

        var total_value = length * width;
        var pricing_unit = jQuery('#pcv_double_unit').val();

        jQuery('#result').html(total_value + pricing_unit);
        jQuery('#pcv_quantity_needed').val(total_value);
        if (variation_id) {
            var var_id = variation_id;
        } else {
            var var_id = jQuery('input.variation_id').val();
        }
        if (total_value) {
            // debounce AJAX call
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                final_ajax_callback_double(var_id, total_value, status);
            }, 500);
        }
    }
    function final_ajax_callback_double(variable_id, total_value, status) {
        jQuery('#ext_amount').html('<i class="fa fa-spinner fa-spin"></i>');
        var condition = 'variabe_double_products_condition';
        jQuery.ajax({
            url: pcv_var_arguments.vajax_url,
            type: 'post',
            data: {
                action: 'variable_double_product_action',
                condition: condition,
                variable_id: variable_id,
                total_value: total_value,
                ext_mix_nonce_field: nonce

            },
            success: function (response) {
                var result = JSON.parse(response);
                response = result.price;
                var variation_price = result.variation_price;
                var price_form = pcv_var_arguments.vcurr_pos;
                var op_price = "";
                if (price_form == 'left') {

                    op_price = accounting.formatMoney(response, {
                        symbol: pcv_var_arguments.vvcurr_string,
                        format: "%s%v"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                } else if (price_form == 'left_space') {

                    op_price = accounting.formatMoney(response, {
                        symbol: currnecy,
                        format: "%s %v"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                } else if (price_form == 'right') {

                    op_price = accounting.formatMoney(response, {
                        symbol: currnecy,
                        format: "%v%s"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                } else if (price_form == 'right_space') {

                    op_price = accounting.formatMoney(response, {
                        symbol: currnecy,
                        format: "%v %s"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                }

                // attached with id
                // jQuery('.entry-summary .price .woocommerce-Price-amount bdi').html(currnecy + variation_price);
                // jQuery('.entry-summary .price del .woocommerce-Price-amount bdi').html('');

                jQuery('#new_variation_price').val(variation_price);
                jQuery('#ext_amount').html(op_price);
                jQuery('.single_add_to_cart_button').prop('disabled', status);
            }
        });
    }


} else if (pcv_var_arguments.pcv_type == 'wall') {

    //-------------------------------
    // Variable for double dimenssion
    //-------------------------------
    jQuery(document).ready(function ($) {
        jQuery('form.variations_form').on('show_variation', function (event, variation) {
            var variation_id = variation.variation_id;
            if (variation_id) {
                getRequiredQty(variation_id);
                jQuery('#variable_product_table').css("display", "flex");
            }
        });
        // On unselected (or not selected) variation event
        jQuery('form.variations_form').on('hide_variation', function (event, variation) {
            jQuery('#variable_product_table').css("display", "none");
        });
    });
    jQuery(function () {

        jQuery("#vlength_qty_area, #vwidth_qty_area").on('input keydown change keypress ', function (event) {
            // if first enter period prevent and empty the textbox
            if (jQuery(this).val() == '.') {
                jQuery(this).val('');
            }

            // only allow one period at a time
            if (jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
                event.preventDefault();

            // only allow to enter numbers and period
            if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110) {
            } else {
                event.preventDefault();
            }
        });
    });
    let debounceTimer;

    function getRequiredQty(variation_id) {
        if (document.getElementById('vwidth_qty_area') !== null && document.getElementById('vlength_qty_area') !== null) {
            var length = document.getElementById('vlength_qty_area').value;
            var width = document.getElementById('vwidth_qty_area').value;
            var min_arealw_width = parseFloat(jQuery('#arealw_min_width_meta').val());
            var max_arealw_width = parseFloat(jQuery('#arealw_max_width_meta').val());
            jQuery('.single_add_to_cart_button').prop('disabled', true);
            var width_fractional_quantity = 0;
            var status = false;
            var status_array = [];
            if (jQuery('#double_width_fractional_quantity').length) {
                width_fractional_quantity = parseFloat(jQuery('#double_width_fractional_quantity').val()) || 0;
                width = parseFloat(width) + width_fractional_quantity;
            }
            if (width) {
                if ((width < min_arealw_width || width > max_arealw_width)) {
                    status_array.push(true);
                    jQuery('.min_max_error_message_width').show();
                }
                else {
                    jQuery('.min_max_error_message_width').hide();
                }
            }
            var length_fractional_quantity = 0;
            if (jQuery('#double_length_fractional_quantity').length) {
                length_fractional_quantity = parseFloat(jQuery('#double_length_fractional_quantity').val()) || 0;
                length = parseFloat(length) + length_fractional_quantity;
            }
            if (length) {
                var min_arealw_length = parseFloat(jQuery('#arealw_min_length_meta').val());
                var max_arealw_length = parseFloat(jQuery('#arealw_max_length_meta').val());
                if (length < min_arealw_length || length > max_arealw_length) {
                    status_array.push(true);
                    jQuery('.min_max_error_message_length').show();
                }
                else {
                    jQuery('.min_max_error_message_length').hide();
                }
            }
            if (status_array.length) {
                for (var i = 0; i < status_array.length; i++) {
                    if (status_array[i] == true) {
                        status = true;
                        break;

                    }
                }
            }
            // jQuery('.single_add_to_cart_button').prop('disabled',status);
            var total_value = length * width;
            var pricing_unit = jQuery('#pcv_double_unit').val();
            jQuery('#result').html(total_value + pricing_unit);
            jQuery('#pcv_quantity_needed').val(total_value);
            if (variation_id) {
                var var_id = variation_id;
            } else {
                var var_id = jQuery('input.variation_id').val();
            }
            if (total_value) {
                // debounce AJAX call
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    final_ajax_callback_double(var_id, total_value, status);
                }, 500);
            }
        }
    }
    function final_ajax_callback_double(variable_id, total_value, status) {
        jQuery('#ext_amount').html('<i class="fa fa-spinner fa-spin"></i>');
        var condition = 'variabe_double_products_condition';
        jQuery.ajax({
            url: pcv_var_arguments.vajax_url,
            type: 'post',
            data: {
                action: 'variable_double_product_action',
                condition: condition,
                variable_id: variable_id,
                total_value: total_value,
                ext_mix_nonce_field: nonce

            },
            success: function (response) {
                var result = JSON.parse(response);
                response = result.price;
                var variation_price = result.variation_price;
                var price_form = pcv_var_arguments.vcurr_pos;
                var op_price = "";
                if (price_form == 'left') {

                    op_price = accounting.formatMoney(response, {
                        symbol: pcv_var_arguments.vvcurr_string,
                        format: "%s%v"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                } else if (price_form == 'left_space') {

                    op_price = accounting.formatMoney(response, {
                        symbol: currnecy,
                        format: "%s %v"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                } else if (price_form == 'right') {

                    op_price = accounting.formatMoney(response, {
                        symbol: currnecy,
                        format: "%v%s"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                } else if (price_form == 'right_space') {

                    op_price = accounting.formatMoney(response, {
                        symbol: currnecy,
                        format: "%v %s"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                }

                // attached with id
                // jQuery('.entry-summary .price .woocommerce-Price-amount bdi').html(currnecy + variation_price);      
                // jQuery('.entry-summary .price del .woocommerce-Price-amount bdi').html('');
                jQuery('#new_variation_price').val(variation_price);
                jQuery('#ext_amount').html(op_price);
                jQuery('.single_add_to_cart_button').prop('disabled', status);
            }
        });
    }


} else if (pcv_var_arguments.pcv_type === 'volumeadv') {

    //-------------------------------
    // Variable for volumen triple garden mulch dimenssion
    //-------------------------------
    jQuery(document).ready(function ($) {
        jQuery('form.variations_form').on('show_variation', function (event, variation) {
            var variation_id = variation.variation_id;
            if (variation_id) {
                getRequiredQty(variation_id);
                jQuery('#variable_product_table').css("display", "flex");
            }
        });
        // On unselected (or not selected) variation event
        jQuery('form.variations_form').on('hide_variation', function (event, variation) {
            jQuery('#variable_product_table').css("display", "none");
        });
    });
    jQuery(function () {
        jQuery("#vlength_qty_vol, #vwidth_qty_vol, #vheight_qty_vol").on('input keydown change keypress ', function (event) {
            // if first enter period prevent and empty the textbox
            if (jQuery(this).val() == '.') {
                jQuery(this).val('');
            }
            // only allow one period at a time
            if (jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
                event.preventDefault();

            // only allow to enter numbers and period
            if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110) {
            } else {
                event.preventDefault();
            }
        });
    });
    let debounceTimer;

    function getRequiredQty(variation_id) {
        var length = document.getElementById('vlength_qty_vol').value;
        var width = document.getElementById('vwidth_qty_vol').value;
        var height = document.getElementById('vheight_qty_vol').value;
        jQuery('.single_add_to_cart_button').prop('disabled', true);
        var status_array_volume = [false, false];
        var status_volume = false;
        var min_volume_width = parseFloat(jQuery('#volumeadv_min_width').val());
        var max_volume_width = parseFloat(jQuery('#volumeadv_max_width').val());
        if (width) {
            if (width < min_volume_width || width > max_volume_width) {
                jQuery('.min_max_error_message_width').show();
                status_array_volume.push(true);
            }
            else {
                jQuery('.min_max_error_message_width').hide();
            }
        }
        var min_volume_length = parseFloat(jQuery('#volumeadv_min_length').val());
        var max_volume_length = parseFloat(jQuery('#volumeadv_max_length').val());
        if (length) {
            if (length < min_volume_length || length > max_volume_length) {
                jQuery('.min_max_error_message_length').show();
                status_array_volume.push(true);

            }
            else {
                jQuery('.min_max_error_message_length').hide();
            }
        }

        var min_volume_height = parseFloat(jQuery('#volumeadv_min_height').val());
        var max_volume_height = parseFloat(jQuery('#volumeadv_max_height').val());
        var height_fractional_quantity = 0;
        if (jQuery('#triple_height_fractional_quantity').length) {
            height_fractional_quantity = parseFloat(jQuery('#triple_height_fractional_quantity').val()) || 0;
            height = parseFloat(height) + height_fractional_quantity;
        }
        if (height) {
            if (height < min_volume_height || height > max_volume_height) {
                jQuery('.min_max_error_message_height').show();
                status_array_volume.push(true);
            }
            else {
                jQuery('.min_max_error_message_height').hide();
            }
        }
        status_volume = status_array_volume.includes(true);
        // jQuery('.single_add_to_cart_button').prop('disabled',status_volume);

        var inch_to_feet = height / 12;
        var total_to_three = inch_to_feet * length * width;
        var totay_cu_yad = total_to_three / 27;
        var net_cubeyard = totay_cu_yad.toFixed(3);
        var pricing_unit = jQuery('#pcv_triple_unit').val();
        jQuery('#result').html(net_cubeyard + pricing_unit);
        jQuery('#pcv_quantity_needed').attr('value', net_cubeyard);
        if (variation_id) {
            var var_id = variation_id;
        } else {
            var var_id = jQuery('input.variation_id').val();
        }
        if (net_cubeyard != 'NaN') {
            // debounce AJAX call
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                final_ajax_callback_triple(var_id, net_cubeyard, status_volume);
            }, 500);
        }
    }
    function final_ajax_callback_triple(variable_id, total_value, status_volume) {
        jQuery('#ext_amount').html('<i class="fa fa-spinner fa-spin"></i>');

        var condition = 'variabe_vol3d_products_condition';
        jQuery.ajax({
            url: pcv_var_arguments.vajax_url,
            type: 'post',
            data: {
                action: 'variable_vol3d_product_action',
                condition: condition,
                variable_id: variable_id,
                total_value: total_value,
                ext_mix_nonce_field: nonce

            },
            success: function (response) {
                var result = JSON.parse(response);
                response = result.price;
                var variation_price = result.variation_price;
                var price_form = pcv_var_arguments.vcurr_pos;
                var op_price = "";
                if (price_form == 'left') {

                    op_price = accounting.formatMoney(response, {
                        symbol: pcv_var_arguments.vvcurr_string,
                        format: "%s%v"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                } else if (price_form == 'left_space') {

                    op_price = accounting.formatMoney(response, {
                        symbol: currnecy,
                        format: "%s %v"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                } else if (price_form == 'right') {

                    op_price = accounting.formatMoney(response, {
                        symbol: currnecy,
                        format: "%v%s"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                } else if (price_form == 'right_space') {

                    op_price = accounting.formatMoney(response, {
                        symbol: currnecy,
                        format: "%v %s"
                    },
                        pcv_var_arguments.pcv_decimal,
                        pcv_var_arguments.pcv_thou_sep,
                        pcv_var_arguments.pcv_decimal_sep
                    ); // €4.999,99

                }

                // attached with id
                // jQuery('.entry-summary .price .woocommerce-Price-amount bdi').html(currnecy + variation_price);      
                // jQuery('.entry-summary .price del .woocommerce-Price-amount bdi').html('');
                jQuery('#new_variation_price').val(variation_price);
                jQuery('#ext_amount').html(op_price);
                jQuery('.single_add_to_cart_button').prop('disabled', status_volume);
            }
        });
    }


} //end of last else