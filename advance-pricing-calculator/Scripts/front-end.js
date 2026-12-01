jQuery(document).ready(function () {
    // if(!(!!(pc_var_arguments.is_product))) {
    //     jQuery('span.onsale').hide();
    // }
        var inputField=jQuery('#pc_quantity_needed');
        var incremental_value= parseFloat(jQuery('#incremental_value').val());

        var min_measurement= parseFloat(jQuery('#min_measurement').val());
        var max_measurement= parseFloat(jQuery('#max_measurement').val());
    let debounceTimerincremental;

    jQuery('.plus').click(function(){

         var currentValue = parseFloat(inputField.val()) || 0;
            var newValue = currentValue + incremental_value;
            if(newValue <=0){
                newValue=0;
            }
            inputField.val(newValue);
             if((newValue< min_measurement)  || (newValue > max_measurement)){
            jQuery('.single_add_to_cart_button').prop('disabled', true);
            jQuery('.min_max_error_message').css('display','block');
             }
            else {
            jQuery('.single_add_to_cart_button').prop('disabled', false);
            jQuery('.min_max_error_message').css('display','none');
            }
         // debounce AJAX call
        clearTimeout(debounceTimerincremental);
        debounceTimerincremental = setTimeout(function() {
            simple_measurement_calculation_callback(newValue);
        }, 500);


        
    });
     jQuery('.minus').click(function(){ 
         var currentValue = parseFloat(inputField.val()) || 0;
            var newValue = currentValue - incremental_value;
            if(newValue <=0){
                newValue=0;
            }
            inputField.val(newValue);
            if((newValue< min_measurement)  || (newValue > max_measurement)){
            jQuery('.single_add_to_cart_button').prop('disabled', true);
            jQuery('.min_max_error_message').css('display','block');
             }
            else {
            jQuery('.single_add_to_cart_button').prop('disabled', false);
            jQuery('.min_max_error_message').css('display','none');
            }
        clearTimeout(debounceTimerincremental);
        debounceTimerincremental = setTimeout(function() {
            simple_measurement_calculation_callback(newValue);
        }, 500);
            
    });

    // Text can be changed under WooCommerce > Settings > Price Calculator > Text & labels.
    var pcRangeText = ( window.apcLabels && window.apcLabels.out_of_range ) ? window.apcLabels.out_of_range : ' *Quantity is not in range* ';
    jQuery("<p hidden='true' style='color:#dc3737' class='pc_qty_err'></p>").text(pcRangeText).insertAfter(".single_add_to_cart_button");
    let debounceTimer;
    
    jQuery("#pc_quantity_needed, #length_fractional_quantity, #area_fractional_quantity").on('input',function (event) {
        var inputfieldvalue = jQuery('#pc_quantity_needed').val();
        jQuery('.single_add_to_cart_button').prop('disabled', true);
        
          // Remove any non-numeric characters using a regular expression
            // inputfieldvalue = inputfieldvalue.replace(/\D/g, '');
            inputfieldvalue = inputfieldvalue.replace(/[^\d.]/g, '');
            // inputfieldvalue = inputfieldvalue.replace(/[^\d,.]/g, '');


        // Update the input field value with the sanitized value
        jQuery('#pc_quantity_needed').val(inputfieldvalue);
            
        let incremental_measurement_type = jQuery('#measurement_type').val();
        if((inputfieldvalue< min_measurement)  || (inputfieldvalue > max_measurement)){
            // jQuery('.single_add_to_cart_button').prop('disabled', true);
            jQuery('.min_max_error_message').css('display','block');
        }
        else {
            // jQuery('.single_add_to_cart_button').prop('disabled', false);
            jQuery('.min_max_error_message').css('display','none');
        }
  


        // if first enter period prevent and empty the textbox
        if(jQuery(this).val() == '.'){
           jQuery(this).val('');  
        }

        // only allow one period at a time
        if(jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
            event.preventDefault();

        // only allow to enter numbers and period
        if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110 ) {
        } else {
            event.preventDefault();
        }

        // Ensure non-negative if incremental_length type
        var value = parseFloat(jQuery('#pc_quantity_needed').val()) || 0;
        if (incremental_measurement_type == "incremental_length" && value <= 0) {
            jQuery('#pc_quantity_needed').val(0);
            value = 0;
        }

        // Add fractional length if present
        if (jQuery('#length_fractional_quantity').length) {
            var fractionalValue = parseFloat(jQuery('#length_fractional_quantity').val()) || 0;
            value = value + fractionalValue;
        }
        if (jQuery('#area_fractional_quantity').length) {
            var fractionalValue = parseFloat(jQuery('#area_fractional_quantity').val()) || 0;
            value = value + fractionalValue;
        }
        
        var ext_pc_in_stock = jQuery('#ext_pc_in_stock').val();

        // jQuery('input[name="quantity"]').val(value)
        // call the calculation function
        // debounce AJAX call
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(function() {
        simple_measurement_calculation_callback(value);
    }, 500);
        
    });
    
});


// ajax call for calculation
function simple_measurement_calculation_callback(quantity) { 
    var weight_product_id = jQuery("#pc_against_postid").val();
    var measurement_type = jQuery('#measurement_type').val();

    var minimum_price_val = jQuery('#minimum_price_val').val();


    
    var weight_input_unit = jQuery('#weight_input_units').val();
    var weight_output_unit = jQuery('#weight_output_units').val();

    var area_input_unit = jQuery('#area_input_units').val();
    var area_output_unit = jQuery('#area_output_units').val();


    var _ext_length_input_meta = jQuery('#_ext_length_unit_meta').val();
    var _ext_length_output_meta = jQuery('#_ext_length_output_meta').val();

    var _ext_incremental_length_unit = jQuery('#_ext_incremental_length_unit').val();
    var _ext_incremental_length_output_unit = jQuery('#_ext_incremental_length_output_unit').val();

    var _ext_volume_input_meta = jQuery('#_ext_volume_unit_meta').val();
    var  _ext_volume_output_meta = jQuery('#_ext_volume_output_meta').val();

    // var inputval = jQuery('#pc_quantity_needed').val();
    var inputval = quantity;
    var endrang = jQuery('#end_rang').val();

    var op_price = "";

    if(measurement_type=='weight') {
                if(weight_input_unit=='g'  && weight_output_unit=='kg'){
                    var final_price = parseFloat(inputval) / 1000;
                    op_price = final_price;
                }
                else if(weight_input_unit == weight_output_unit){
                    var final_price = parseFloat(inputval);
                    op_price = final_price; 
                } 
                else if(weight_input_unit=='g'  && weight_output_unit=='mg'){
                    var final_price = parseFloat(inputval) * 1000;
                    op_price = final_price;
                }

                else if(weight_input_unit=='g'  && weight_output_unit=='oz'){
                    var final_price = parseFloat(inputval) /  28.34;
                    op_price = final_price.toFixed(2);
                }

                else if(weight_input_unit=='g'  && weight_output_unit=='lb'){
                    var final_price = parseFloat(inputval) * 0.00220462;
                    op_price = final_price.toFixed(6);
                }

                else if(weight_input_unit=='g'  && weight_output_unit=='t'){
                    var final_price = parseFloat(inputval) * 0.0000010000
                    op_price = final_price.toFixed(10);
                }

                else if(weight_input_unit=='kg'  && weight_output_unit=='g'){
                    var final_price = parseFloat(inputval) * 1000;
                    op_price = final_price;
                }
                else if(weight_input_unit=='kg'  && weight_output_unit=='mg'){
                    var final_price = parseFloat(inputval) * 1000000;
                    op_price = final_price;
                }
                else if(weight_input_unit=='kg'  && weight_output_unit=='oz'){
                    var final_price = parseFloat(inputval) * 35.274;
                    op_price = final_price;
                }
                else if(weight_input_unit=='kg'  && weight_output_unit=='lb'){
                    var final_price = parseFloat(inputval) * 2.205;
                    op_price = final_price;
                }
                else if(weight_input_unit=='kg'  && weight_output_unit=='t'){
                    var final_price = parseFloat(inputval) / 1000;
                    op_price = final_price;
                }

                else if(weight_input_unit=='mg'  && weight_output_unit=='g'){
                    var final_price = parseFloat(inputval) / 1000;
                    op_price = final_price;
                }

                else if(weight_input_unit=='mg'  && weight_output_unit=='kg'){
                    var final_price = parseFloat(inputval) / 1000000;
                    op_price = final_price;
                }

                else if(weight_input_unit=='mg'  && weight_output_unit=='oz'){
                    var final_price = parseFloat(inputval) * 0.000035274;
                    op_price = final_price;
                }

                else if(weight_input_unit=='mg'  && weight_output_unit=='lb'){
                    var final_price = parseFloat(inputval) / 453592;
                    op_price = final_price.toFixed(12);
                }

                else if(weight_input_unit=='mg'  && weight_output_unit=='t'){
                    var final_price = parseFloat(inputval) / 1000000000;
                    op_price = final_price;
                }

                else if(weight_input_unit=='oz'  && weight_output_unit=='g'){
                    var final_price = parseFloat(inputval) * 28.34;
                    op_price = final_price;
                }

                else if(weight_input_unit=='oz'  && weight_output_unit=='kg'){
                    var final_price = parseFloat(inputval) / 35.274;
                    op_price = final_price.toFixed(7);
                }

                else if(weight_input_unit=='oz'  && weight_output_unit=='mg'){
                    var final_price = parseFloat(inputval) / 0.000035274;
                    op_price = final_price.toFixed(2);
                }

                else if(weight_input_unit=='oz'  && weight_output_unit=='lb'){
                    var final_price = parseFloat(inputval) / 16;
                    op_price = final_price;
                }

                else if(weight_input_unit=='oz'  && weight_output_unit=='t'){
                    var final_price = parseFloat(inputval) / 35274;
                    op_price = final_price.toFixed(13);
                }

                else if(weight_input_unit=='lb'  && weight_output_unit=='g'){
                    var final_price = parseFloat(inputval) / 0.00220462;
                    op_price = final_price.toFixed(2);
                }

                else if(weight_input_unit=='lb'  && weight_output_unit=='kg'){
                    var final_price = parseFloat(inputval) / 2.205;
                    op_price = final_price.toFixed(6);
                }
                else if(weight_input_unit=='lb'  && weight_output_unit=='mg'){
                    var final_price = parseFloat(inputval) * 453592;
                    op_price = final_price;
                }

                else if(weight_input_unit=='lb'  && weight_output_unit=='oz'){
                    var final_price = parseFloat(inputval) * 16;
                    op_price = final_price;
                }

                else if(weight_input_unit=='lb'  && weight_output_unit=='t'){
                    var final_price = parseFloat(inputval) * 0.00045359237;
                    op_price = final_price;
                }

                else if(weight_input_unit=='t'  && weight_output_unit=='g'){
                    var final_price = parseFloat(inputval) / 0.0000010000
                    op_price = final_price;
                }

                else if(weight_input_unit=='t'  && weight_output_unit=='kg'){
                    var final_price = parseFloat(inputval) * 1000;
                    op_price = final_price;
                }

                else if(weight_input_unit=='t'  && weight_output_unit=='mg'){
                    var final_price = parseFloat(inputval) * 1000000000;
                    op_price = final_price;
                }

                else if(weight_input_unit=='t'  && weight_output_unit=='oz'){
                    var final_price = parseFloat(inputval) * 35274;
                    op_price = final_price;
                }

                else if(weight_input_unit=='t'  && weight_output_unit=='lb'){
                    var final_price = parseFloat(inputval) / 0.00045359237;
                    op_price = final_price.toFixed(2);
                }
            }
            else if(measurement_type=='area'){


                if(area_input_unit=='sq_mm' && area_output_unit=='sq_cm'){

                    var final_price = parseFloat(inputval) / 100;
                    op_price = final_price.toFixed(2);
                }
                else if(area_input_unit== area_output_unit){

                    var final_price = parseFloat(inputval);
                    op_price = final_price;
                }
                else if(area_input_unit=='sq_mm' && area_output_unit=='sq_m'){

                    var final_price = parseFloat(inputval) / 1000000;
                    op_price = final_price;
                }

                else if(area_input_unit=='sq_mm' && area_output_unit=='sq_km'){

                    var final_price = parseFloat(inputval) / 1000000000000;
                    op_price = final_price;
                }

                else if(area_input_unit=='sq_mm' && area_output_unit=='sq_in'){

                    var final_price = parseFloat(inputval) / 645;
                    op_price = final_price.toFixed(5);
                }

                else if(area_input_unit=='sq_mm' && area_output_unit=='sq_ft'){

                    var final_price = parseFloat(inputval) * 0.000010764;
                    op_price = final_price;
                }
                else if(area_input_unit=='sq_mm' && area_output_unit=='sq_yd'){

                    var final_price = parseFloat(inputval) * 0.000001196;
                    op_price = final_price;
                }

                else if(area_input_unit=='sq_mm' && area_output_unit=='sq_mi'){

                    var final_price = parseFloat(inputval) / 2589988110000 ;
                    op_price = final_price;
                }

                else if(area_input_unit=='sq_cm' && area_output_unit=='sq_mm'){

                    var final_price = parseFloat(inputval) * 100 ;
                    op_price = final_price;
                }
                else if(area_input_unit=='sq_cm' && area_output_unit=='sq_m'){

                    var final_price = parseFloat(inputval) / 10000 ;
                    op_price = final_price;
                }

                else if (area_input_unit == 'sq_cm' && area_output_unit == 'sq_km') {
                    var final_price = parseFloat(inputval) / 10000000000;
                    op_price = final_price.toFixed(12);
                }

                else if(area_input_unit=='sq_cm' && area_output_unit=='sq_in'){

                     var final_price = inputval /  6.452;
                     op_price = final_price.toFixed(3); 
                }

                else if(area_input_unit=='sq_cm' && area_output_unit=='sq_ft'){

                     var final_price = inputval * 0.001076;
                     op_price = final_price.toFixed(5); 
                }

                else if(area_input_unit=='sq_cm' && area_output_unit=='sq_yd'){

                     var final_price = inputval * 0.00012;
                     op_price = final_price.toFixed(5); 
                }

                else if(area_input_unit=='sq_cm' && area_output_unit=='sq_mi'){

                     var final_price = inputval / 25899881100;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_m' && area_output_unit=='sq_mm'){

                     var final_price = inputval * 1000000;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_m' && area_output_unit=='sq_cm'){

                     var final_price = inputval * 10000;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_m' && area_output_unit=='sq_km'){

                     var final_price = inputval / 1000000;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_m' && area_output_unit=='sq_in'){

                     var final_price = inputval * 1550.0031;
                     op_price = final_price.toFixed(2);
                }

                else if(area_input_unit=='sq_m' && area_output_unit=='sq_ft'){

                     var final_price = inputval * 10.76391;
                     op_price = final_price.toFixed(2);
                }

                else if(area_input_unit=='sq_m' && area_output_unit=='sq_yd'){

                     var final_price = inputval * 1.19599;
                     op_price = final_price.toFixed(3);
                }

                else if(area_input_unit=='sq_m' && area_output_unit=='sq_mi'){

                     var final_price = parseFloat(inputval) * 0.00000038610;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_km' && area_output_unit=='sq_mm'){

                     var final_price = parseFloat(inputval) * 1000000000000;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_km' && area_output_unit=='sq_cm'){

                     var final_price = parseFloat(inputval) * 10000000000;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_km' && area_output_unit=='sq_in'){

                     var final_price = parseFloat(inputval) * 1550003100.0062;
                     op_price = final_price.toFixed(2);
                }

                else if(area_input_unit=='sq_km' && area_output_unit=='sq_ft'){

                     var final_price = parseFloat(inputval) * 10763910.41671;
                     op_price = final_price.toFixed(4);
                }

                else if(area_input_unit=='sq_km' && area_output_unit=='sq_yd'){

                     var final_price = parseFloat(inputval) * 1195990.046301;
                     op_price = final_price.toFixed(4);
                }

                else if(area_input_unit=='sq_km' && area_output_unit=='sq_mi'){

                     var final_price = parseFloat(inputval) * 0.386102;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_in' && area_output_unit=='sq_mm'){

                     var final_price = parseFloat(inputval) * 645.16;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_in' && area_output_unit=='sq_cm'){

                     var final_price = parseFloat(inputval) * 6.4516;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_in' && area_output_unit=='sq_m'){

                     var final_price = parseFloat(inputval) * 0.000645;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_in' && area_output_unit=='sq_km'){

                     var final_price = parseFloat(inputval) *  0.00000000064516;
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_in' && area_output_unit=='sq_ft'){

                     var final_price = parseFloat(inputval) / 144;
                     op_price = final_price.toFixed(6);
                }

                else if(area_input_unit=='sq_in' && area_output_unit=='sq_yd'){

                     var final_price = parseFloat(inputval) / 1296;
                     op_price = final_price.toFixed(6);
                }

                else if(area_input_unit=='sq_in' && area_output_unit=='sq_mi'){

                     var final_price = parseFloat(inputval) / parseFloat(4014489599.4792);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_ft' && area_output_unit=='sq_mm'){

                     var final_price = parseFloat(inputval) * parseFloat(92903.04);
                     op_price = final_price;
                }
                else if(area_input_unit=='sq_ft' && area_output_unit=='sq_cm'){

                     var final_price = parseFloat(inputval) * parseFloat(929.0304);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_ft' && area_output_unit=='sq_m'){

                     var final_price = parseFloat(inputval) * parseFloat(0.092903);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_ft' && area_output_unit=='sq_km'){

                     var final_price = parseFloat(inputval) * parseFloat(0.00000009290304);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_ft' && area_output_unit=='sq_in'){

                     var final_price = parseFloat(inputval) * parseFloat(144);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_ft' && area_output_unit=='sq_yd'){

                     var final_price = parseFloat(inputval) / parseFloat(9);
                     op_price = final_price.toFixed(6);
                }

                else if(area_input_unit=='sq_ft' && area_output_unit=='sq_mi'){

                     var final_price = parseFloat(inputval) / parseFloat(27878399.996383);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_yd' && area_output_unit=='sq_mm'){

                     var final_price = parseFloat(inputval) * parseFloat(836127.36);
                     op_price = final_price.toFixed(6);
                }

                else if(area_input_unit=='sq_yd' && area_output_unit=='sq_cm'){

                     var final_price = parseFloat(inputval) * parseFloat(8361.2736);
                     op_price = final_price.toFixed(6);
                }

                else if(area_input_unit=='sq_yd' && area_output_unit=='sq_m'){

                     var final_price = parseFloat(inputval) * parseFloat(0.836127);
                     op_price = final_price.toFixed(6);
                }

                else if(area_input_unit=='sq_yd' && area_output_unit=='sq_km'){

                     var final_price = parseFloat(inputval) * parseFloat(0.00000083612736);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_yd' && area_output_unit=='sq_in'){

                     var final_price = parseFloat(inputval) * parseFloat(1296);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_yd' && area_output_unit=='sq_ft'){

                     var final_price = parseFloat(inputval) * parseFloat(9);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_yd' && area_output_unit=='sq_mi'){

                     var final_price = parseFloat(inputval) / parseFloat(3097600);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_mi' && area_output_unit=='sq_mm'){

                     var final_price = parseFloat(inputval) * parseFloat(2589988110000);
                     op_price = final_price;
                }
                else if(area_input_unit=='sq_mi' && area_output_unit=='sq_cm'){

                     var final_price = parseFloat(inputval) * parseFloat(25899881100);
                     op_price = final_price;
                }
                else if(area_input_unit=='sq_mi' && area_output_unit=='sq_m'){

                     var final_price = parseFloat(inputval) * parseFloat(2589988.11);
                     op_price = final_price;
                }

                else if(area_input_unit=='sq_mi' && area_output_unit=='sq_km'){

                     var final_price = parseFloat(inputval) * parseFloat(2.589988);
                     op_price = final_price.toFixed(2);
                }

                else if(area_input_unit=='sq_mi' && area_output_unit=='sq_in'){

                     var final_price = parseFloat(inputval) * parseFloat(4014489599.4792);
                     op_price = final_price.toFixed(4);
                }
                else if(area_input_unit=='sq_mi' && area_output_unit=='sq_ft'){

                     var final_price = parseFloat(inputval) * parseFloat(27878399.996383);
                     op_price = final_price.toFixed(4);
                }
                else if(area_input_unit=='sq_mi' && area_output_unit=='sq_yd'){

                     var final_price = parseFloat(inputval) * parseFloat(3097599.999598);
                     op_price = final_price.toFixed(5);
                }

            }

            else if(measurement_type=='length'){

                if(_ext_length_input_meta=='mm' && _ext_length_output_meta=='cm'){

                    var final_price = parseFloat(inputval) / parseFloat(10);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta == _ext_length_output_meta){

                    var final_price = parseFloat(inputval);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='mm' && _ext_length_output_meta=='m'){

                    var final_price = parseFloat(inputval) / parseFloat(1000);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='mm' && _ext_length_output_meta=='km'){

                    var final_price = parseFloat(inputval) / parseFloat(1000000);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='mm' && _ext_length_output_meta=='in'){

                    var final_price = parseFloat(inputval) * parseFloat(0.039370);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='mm' && _ext_length_output_meta=='ft'){

                    var final_price = parseFloat(inputval) / parseFloat(304.8);
                    op_price = final_price.toFixed(8);

                }
                else if(_ext_length_input_meta=='mm' && _ext_length_output_meta=='yd'){

                    var final_price = parseFloat(inputval) * parseFloat(0.001094);
                    op_price = final_price.toFixed(6);

                }
                else if(_ext_length_input_meta=='mm' && _ext_length_output_meta=='yd'){

                    var final_price = parseFloat(inputval) / parseFloat(914);
                    op_price = final_price.toFixed(6);

                }
                else if(_ext_length_input_meta=='mm' && _ext_length_output_meta=='mi'){

                    var final_price = parseFloat(inputval) / parseFloat(1609344);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='cm' && _ext_length_output_meta=='mm'){

                    var final_price = parseFloat(inputval) * parseFloat(10);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='cm' && _ext_length_output_meta=='m'){

                    var final_price = parseFloat(inputval) / parseFloat(100);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='cm' && _ext_length_output_meta=='km'){

                    var final_price = parseFloat(inputval) / parseFloat(100000);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='cm' && _ext_length_output_meta=='in'){

                    var final_price = parseFloat(inputval) * parseFloat(0.39370);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='cm' && _ext_length_output_meta=='ft'){

                    var final_price = parseFloat(inputval) / parseFloat(30.48);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='cm' && _ext_length_output_meta=='yd'){

                    var final_price = parseFloat(inputval) * parseFloat(0.010936132983);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='cm' && _ext_length_output_meta=='mi'){

                    var final_price = parseFloat(inputval) / parseFloat(160934.4);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='m' && _ext_length_output_meta=='mm'){

                    var final_price = parseFloat(inputval) * parseFloat(1000);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='m' && _ext_length_output_meta=='cm'){

                    var final_price = parseFloat(inputval) * parseFloat(100);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='m' && _ext_length_output_meta=='km'){

                    var final_price = parseFloat(inputval) / parseFloat(1000);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='m' && _ext_length_output_meta=='in'){

                    var final_price = parseFloat(inputval) / parseFloat(0.0254);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='m' && _ext_length_output_meta=='ft'){

                    var final_price = parseFloat(inputval) / parseFloat(0.3048);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='m' && _ext_length_output_meta=='yd'){

                    var final_price = parseFloat(inputval) * parseFloat(1.0936);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='m' && _ext_length_output_meta=='mi'){

                    var final_price = parseFloat(inputval) * parseFloat(0.000621371);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='km' && _ext_length_output_meta=='mm'){

                    var final_price = parseFloat(inputval) * parseFloat(1000000);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='km' && _ext_length_output_meta=='cm'){

                    var final_price = parseFloat(inputval) * parseFloat(100000);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='km' && _ext_length_output_meta=='m'){

                    var final_price = parseFloat(inputval) * parseFloat(1000);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='km' && _ext_length_output_meta=='in'){

                    var final_price = parseFloat(inputval) * parseFloat(39370);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='km' && _ext_length_output_meta=='ft'){

                    var final_price = parseFloat(inputval) * parseFloat(3280.839895);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='km' && _ext_length_output_meta=='yd'){

                    var final_price = parseFloat(inputval) * parseFloat(1093.613298);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='km' && _ext_length_output_meta=='mi'){

                    var final_price = parseFloat(inputval) * parseFloat(0.621371);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='in' && _ext_length_output_meta=='mm'){

                    var final_price = parseFloat(inputval) * parseFloat(25.4);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='in' && _ext_length_output_meta=='cm'){

                    var final_price = parseFloat(inputval) * parseFloat(2.54);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='in' && _ext_length_output_meta=='m'){

                    var final_price = parseFloat(inputval) * parseFloat(0.0254);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='in' && _ext_length_output_meta=='km'){

                    var final_price = parseFloat(inputval) / parseFloat(39370);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='in' && _ext_length_output_meta=='ft'){

                    var final_price = parseFloat(inputval) / parseFloat(12);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='in' && _ext_length_output_meta=='yd'){

                    var final_price = parseFloat(inputval) / parseFloat(36);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='in' && _ext_length_output_meta=='mi'){

                    var final_price = parseFloat(inputval) / parseFloat(63360);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='ft' && _ext_length_output_meta=='mm'){

                    var final_price = parseFloat(inputval) * parseFloat(304.8);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='ft' && _ext_length_output_meta=='cm'){

                    var final_price = parseFloat(inputval) * parseFloat(30.48);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='ft' && _ext_length_output_meta=='m'){

                    var final_price = parseFloat(inputval) * parseFloat(0.3048);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='ft' && _ext_length_output_meta=='km'){

                    var final_price = parseFloat(inputval) * parseFloat(0.000305);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='ft' && _ext_length_output_meta=='in'){

                    var final_price = parseFloat(inputval) * parseFloat(12);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='ft' && _ext_length_output_meta=='yd'){

                    var final_price = parseFloat(inputval) / parseFloat(3);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='ft' && _ext_length_output_meta=='mi'){

                    var final_price = parseFloat(inputval) / parseFloat(5280);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='yd' && _ext_length_output_meta=='mm'){

                    var final_price = parseFloat(inputval) * parseFloat(914.4);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='yd' && _ext_length_output_meta=='cm'){

                    var final_price = parseFloat(inputval) * parseFloat(91.44);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='yd' && _ext_length_output_meta=='m'){

                    var final_price = parseFloat(inputval) * parseFloat(0.9144);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='yd' && _ext_length_output_meta=='km'){

                    var final_price = parseFloat(inputval) * parseFloat(0.000914);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='yd' && _ext_length_output_meta=='in'){

                    var final_price = parseFloat(inputval) * parseFloat(36);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='yd' && _ext_length_output_meta=='ft'){

                    var final_price = parseFloat(inputval) * parseFloat(3);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='yd' && _ext_length_output_meta=='mi'){

                    var final_price = parseFloat(inputval) / parseFloat(1760);
                    op_price = final_price;

                }

                else if(_ext_length_input_meta=='mi' && _ext_length_output_meta=='mm'){

                    var final_price = parseFloat(inputval) * parseFloat(1609344);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='mi' && _ext_length_output_meta=='cm'){

                    var final_price = parseFloat(inputval) * parseFloat(160934.4);
                    op_price = final_price;

                }
                 else if(_ext_length_input_meta=='mi' && _ext_length_output_meta=='m'){

                    var final_price = parseFloat(inputval) * parseFloat(1609.344);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='mi' && _ext_length_output_meta=='km'){

                    var final_price = parseFloat(inputval) * parseFloat(1.609344);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='mi' && _ext_length_output_meta=='in'){

                    var final_price = parseFloat(inputval) * parseFloat(63360);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='mi' && _ext_length_output_meta=='ft'){

                    var final_price = parseFloat(inputval) * parseFloat(5280);
                    op_price = final_price;

                }
                else if(_ext_length_input_meta=='mi' && _ext_length_output_meta=='yd'){

                    var final_price = parseFloat(inputval) * parseFloat(1760);
                    op_price = final_price;

                }

            }

            else if(measurement_type=='incremental_length'){

                if(_ext_incremental_length_unit=='m' && _ext_incremental_length_output_unit=='ft'){

                    var final_price = parseFloat(inputval) / parseFloat(0.3048);
                    op_price = final_price;

                }
                else if(_ext_incremental_length_unit=='m' && _ext_incremental_length_output_unit=='yd'){

                    var final_price = parseFloat(inputval) * parseFloat(1.0936);
                    op_price = final_price;

                }
                else if(_ext_incremental_length_unit=='ft' && _ext_incremental_length_output_unit=='m'){

                    var final_price = parseFloat(inputval) * parseFloat(0.3048);
                    op_price = final_price;
                }

                else if(_ext_incremental_length_unit=='ft' && _ext_incremental_length_output_unit=='yd'){

                    var final_price = parseFloat(inputval) / parseFloat(3);
                    op_price = final_price;
                }

                else if(_ext_incremental_length_unit=='yd' && _ext_incremental_length_output_unit=='m'){
                    var final_price = parseFloat(inputval) * parseFloat(0.9144);
                    op_price = final_price;
                }

                else if(_ext_incremental_length_unit=='yd' && _ext_incremental_length_output_unit=='ft'){

                    var final_price = parseFloat(inputval) * parseFloat(3);
                    op_price = final_price;
                }
                else{
                    var final_price = parseFloat(inputval);
                    op_price = final_price;

                }       

                     
        }
            else if(measurement_type=='volume'){

                if(_ext_volume_input_meta=='ml' && _ext_volume_output_meta=='l') {

                    var final_price = parseFloat(inputval) / parseFloat(1000);
                    op_price = final_price;

                }

                else if(_ext_volume_input_meta == _ext_volume_output_meta) {

                    var final_price = parseFloat(inputval);
                    op_price = final_price;

                }

                else if(_ext_volume_input_meta=='ml' && _ext_volume_output_meta=='cu_m') {

                    var final_price = parseFloat(inputval) / parseFloat(1000000);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='ml' && _ext_volume_output_meta=='cup') {

                    var final_price = parseFloat(inputval) * parseFloat(0.004227);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='ml' && _ext_volume_output_meta=='pt') {

                    var final_price = parseFloat(inputval) * parseFloat(0.002113);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='ml' && _ext_volume_output_meta=='qt') {

                    var final_price = parseFloat(inputval) * parseFloat(0.001057);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='ml' && _ext_volume_output_meta=='gal') {

                    var final_price = parseFloat(inputval) * parseFloat(0.000264);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='ml' && _ext_volume_output_meta=='fl_oz') {

                    var final_price = parseFloat(inputval) * parseFloat(0.033814);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='ml' && _ext_volume_output_meta=='cu_in') {

                    var final_price = parseFloat(inputval) * parseFloat(0.061024);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='ml' && _ext_volume_output_meta=='cu_ft') {

                    var final_price = parseFloat(inputval) * parseFloat(0.000035315);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='ml' && _ext_volume_output_meta=='cu_yd') {

                    var final_price = parseFloat(inputval) / parseFloat(764554.85798);
                    op_price = final_price.toFixed(15);

                }
                else if(_ext_volume_input_meta=='l' && _ext_volume_output_meta=='ml') {

                    var final_price = parseFloat(inputval) * parseFloat(1000);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='l' && _ext_volume_output_meta=='cu_m') {

                    var final_price = parseFloat(inputval) / parseFloat(1000);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='l' && _ext_volume_output_meta=='cup') {

                    var final_price = parseFloat(inputval) * parseFloat(4.226753);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='l' && _ext_volume_output_meta=='pt') {

                    var final_price = parseFloat(inputval) * parseFloat(2.113376);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='l' && _ext_volume_output_meta=='qt') {

                    var final_price = parseFloat(inputval) * parseFloat(1.056688);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='l' && _ext_volume_output_meta=='gal') {

                    var final_price = parseFloat(inputval) * parseFloat(0.264172);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='l' && _ext_volume_output_meta=='fl_oz') {

                    var final_price = parseFloat(inputval) * parseFloat(33.814023);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='l' && _ext_volume_output_meta=='cu_in') {

                    var final_price = parseFloat(inputval) * parseFloat(61.023744);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='l' && _ext_volume_output_meta=='cu_ft') {

                    var final_price = parseFloat(inputval) * parseFloat(0.035315);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='l' && _ext_volume_output_meta=='cu_yd') {

                    var final_price = parseFloat(inputval) * parseFloat(0.001308);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_m' && _ext_volume_output_meta=='ml') {

                    var final_price = parseFloat(inputval) * parseFloat(1000000);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_m' && _ext_volume_output_meta=='l') {

                    var final_price = parseFloat(inputval) * parseFloat(1000);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_m' && _ext_volume_output_meta=='cup') {

                    var final_price = parseFloat(inputval) * parseFloat(4226.752838);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_m' && _ext_volume_output_meta=='pt') {

                    var final_price = parseFloat(inputval) * parseFloat(2113.376419);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_m' && _ext_volume_output_meta=='qt') {

                    var final_price = parseFloat(inputval) * parseFloat(1056.688209);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_m' && _ext_volume_output_meta=='gal') {

                    var final_price = parseFloat(inputval) * parseFloat(264.172052);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_m' && _ext_volume_output_meta=='fl_oz') {

                    var final_price = parseFloat(inputval) * parseFloat(33814.022702);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_m' && _ext_volume_output_meta=='cu_in') {

                    var final_price = parseFloat(inputval) * parseFloat(61023.744095);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_m' && _ext_volume_output_meta=='cu_ft') {

                    var final_price = parseFloat(inputval) * parseFloat(35.314667);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_m' && _ext_volume_output_meta=='cu_yd') {

                    var final_price = parseFloat(inputval) * parseFloat(1.307951);
                    op_price = final_price;

                }

                else if(_ext_volume_input_meta=='cup' && _ext_volume_output_meta=='ml') {

                    var final_price = parseFloat(inputval) * parseFloat(236.588236);
                    op_price = final_price;

                }
                 else if(_ext_volume_input_meta=='cup' && _ext_volume_output_meta=='l') {

                    var final_price = parseFloat(inputval) * parseFloat(0.236588);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cup' && _ext_volume_output_meta=='cu_m') {

                    var final_price = parseFloat(inputval) * parseFloat(0.000237);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cup' && _ext_volume_output_meta=='pt') {

                    var final_price = parseFloat(inputval) / parseFloat(2);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cup' && _ext_volume_output_meta=='qt') {

                    var final_price = parseFloat(inputval) / parseFloat(4);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cup' && _ext_volume_output_meta=='gal') {

                    var final_price = parseFloat(inputval) / parseFloat(16);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cup' && _ext_volume_output_meta=='fl_oz') {

                    var final_price = parseFloat(inputval) * parseFloat(8);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cup' && _ext_volume_output_meta=='cu_in') {

                    var final_price = parseFloat(inputval) * parseFloat(14.4375);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cup' && _ext_volume_output_meta=='cu_ft') {

                    var final_price = parseFloat(inputval) * parseFloat(0.008355);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cup' && _ext_volume_output_meta=='cu_yd') {

                    var final_price = parseFloat(inputval) * parseFloat(0.000309);
                    op_price = final_price;

                }


                else if(_ext_volume_input_meta=='pt' && _ext_volume_output_meta=='ml') {

                    var final_price = parseFloat(inputval) * parseFloat(473.176473);
                    op_price = final_price;

                }
                 else if(_ext_volume_input_meta=='pt' && _ext_volume_output_meta=='l') {

                    var final_price = parseFloat(inputval) * parseFloat(0.473176);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='pt' && _ext_volume_output_meta=='cu_m') {

                    var final_price = parseFloat(inputval) * parseFloat(0.000473);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='pt' && _ext_volume_output_meta=='cup') {

                    var final_price = parseFloat(inputval) * parseFloat(2);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='pt' && _ext_volume_output_meta=='qt') {

                    var final_price = parseFloat(inputval) / parseFloat(2);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='pt' && _ext_volume_output_meta=='gal') {

                    var final_price = parseFloat(inputval) / parseFloat(8);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='pt' && _ext_volume_output_meta=='fl_oz') {

                    var final_price = parseFloat(inputval) * parseFloat(16);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='pt' && _ext_volume_output_meta=='cu_in') {

                    var final_price = parseFloat(inputval) * parseFloat(28.875);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='pt' && _ext_volume_output_meta=='cu_ft') {

                    var final_price = parseFloat(inputval) * parseFloat(0.01671);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='pt' && _ext_volume_output_meta=='cu_yd') {

                    var final_price = parseFloat(inputval) * parseFloat(0.000619);
                    op_price = final_price;

                }


                else if(_ext_volume_input_meta=='qt' && _ext_volume_output_meta=='ml') {

                    var final_price = parseFloat(inputval) * parseFloat(946.352946);
                    op_price = final_price;

                }
                 else if(_ext_volume_input_meta=='qt' && _ext_volume_output_meta=='l') {

                    var final_price = parseFloat(inputval) * parseFloat(0.946353);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='qt' && _ext_volume_output_meta=='cu_m') {

                    var final_price = parseFloat(inputval) * parseFloat(0.000946);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='qt' && _ext_volume_output_meta=='cup') {

                    var final_price = parseFloat(inputval) * parseFloat(4);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='qt' && _ext_volume_output_meta=='pt') {

                    var final_price = parseFloat(inputval) * parseFloat(2);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='qt' && _ext_volume_output_meta=='gal') {

                    var final_price = parseFloat(inputval) / parseFloat(4);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='qt' && _ext_volume_output_meta=='fl_oz') {

                    var final_price = parseFloat(inputval) * parseFloat(32);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='qt' && _ext_volume_output_meta=='cu_in') {

                    var final_price = parseFloat(inputval) * parseFloat(57.75);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='qt' && _ext_volume_output_meta=='cu_ft') {

                    var final_price = parseFloat(inputval) * parseFloat(0.03342);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='qt' && _ext_volume_output_meta=='cu_yd') {

                    var final_price = parseFloat(inputval) * parseFloat(0.001238);
                    op_price = final_price;

                }


                else if(_ext_volume_input_meta=='gal' && _ext_volume_output_meta=='ml') {

                    var final_price = parseFloat(inputval) * parseFloat(3785.411784);
                    op_price = final_price;

                }
                 else if(_ext_volume_input_meta=='gal' && _ext_volume_output_meta=='l') {

                    var final_price = parseFloat(inputval) * parseFloat(3.785412);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='gal' && _ext_volume_output_meta=='cu_m') {

                    var final_price = parseFloat(inputval) * parseFloat(0.003785);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='gal' && _ext_volume_output_meta=='cup') {

                    var final_price = parseFloat(inputval) * parseFloat(16);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='gal' && _ext_volume_output_meta=='pt') {

                    var final_price = parseFloat(inputval) * parseFloat(8);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='gal' && _ext_volume_output_meta=='qt') {

                    var final_price = parseFloat(inputval) * parseFloat(4);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='gal' && _ext_volume_output_meta=='fl_oz') {

                    var final_price = parseFloat(inputval) * parseFloat(128);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='gal' && _ext_volume_output_meta=='cu_in') {

                    var final_price = parseFloat(inputval) * parseFloat(231);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='gal' && _ext_volume_output_meta=='cu_ft') {

                    var final_price = parseFloat(inputval) * parseFloat(0.133681);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='gal' && _ext_volume_output_meta=='cu_yd') {

                    var final_price = parseFloat(inputval) * parseFloat(0.004951);
                    op_price = final_price;

                }



                else if(_ext_volume_input_meta=='fl_oz' && _ext_volume_output_meta=='ml') {

                    var final_price = parseFloat(inputval) * parseFloat(29.57353);
                    op_price = final_price;

                }
                 else if(_ext_volume_input_meta=='fl_oz' && _ext_volume_output_meta=='l') {

                    var final_price = parseFloat(inputval) * parseFloat(0.029574);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='fl_oz' && _ext_volume_output_meta=='cu_m') {

                    var final_price = parseFloat(inputval) / parseFloat(33814);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='fl_oz' && _ext_volume_output_meta=='cup') {

                    var final_price = parseFloat(inputval) / parseFloat(8);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='fl_oz' && _ext_volume_output_meta=='pt') {

                    var final_price = parseFloat(inputval) / parseFloat(16);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='fl_oz' && _ext_volume_output_meta=='qt') {

                    var final_price = parseFloat(inputval) / parseFloat(32);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='fl_oz' && _ext_volume_output_meta=='gal') {

                    var final_price = parseFloat(inputval) / parseFloat(128);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='fl_oz' && _ext_volume_output_meta=='cu_in') {

                    var final_price = parseFloat(inputval) * parseFloat(1.804688);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='fl_oz' && _ext_volume_output_meta=='cu_ft') {

                    var final_price = parseFloat(inputval) * parseFloat(0.001044);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='fl_oz' && _ext_volume_output_meta=='cu_yd') {

                    var final_price = parseFloat(inputval) * parseFloat(0.0000386807163);
                    op_price = final_price;

                }


                else if(_ext_volume_input_meta=='cu_in' && _ext_volume_output_meta=='ml') {

                    var final_price = parseFloat(inputval) * parseFloat(16.387064);
                    op_price = final_price;

                }
                 else if(_ext_volume_input_meta=='cu_in' && _ext_volume_output_meta=='l') {

                    var final_price = parseFloat(inputval) * parseFloat(0.016387);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_in' && _ext_volume_output_meta=='cu_m') {

                    var final_price = parseFloat(inputval) / parseFloat(61024);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_in' && _ext_volume_output_meta=='cup') {

                    var final_price = parseFloat(inputval) * parseFloat(0.069264);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_in' && _ext_volume_output_meta=='pt') {

                    var final_price = parseFloat(inputval) * parseFloat(0.034632);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_in' && _ext_volume_output_meta=='qt') {

                    var final_price = parseFloat(inputval) * parseFloat(0.017316);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_in' && _ext_volume_output_meta=='gal') {

                    var final_price = parseFloat(inputval) / parseFloat(231);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_in' && _ext_volume_output_meta=='fl_oz') {

                    var final_price = parseFloat(inputval) * parseFloat(0.554113);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_in' && _ext_volume_output_meta=='cu_ft') {

                    var final_price = parseFloat(inputval) * parseFloat(0.000579);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_in' && _ext_volume_output_meta=='cu_yd') {

                    var final_price = parseFloat(inputval) / parseFloat(46656);
                    op_price = final_price;

                }


                else if(_ext_volume_input_meta=='cu_ft' && _ext_volume_output_meta=='ml') {

                    var final_price = parseFloat(inputval) * parseFloat(28316.846);
                    op_price = final_price;

                }
                 else if(_ext_volume_input_meta=='cu_ft' && _ext_volume_output_meta=='l') {

                    var final_price = parseFloat(inputval) * parseFloat(28.316846);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_ft' && _ext_volume_output_meta=='cu_m') {

                    var final_price = parseFloat(inputval) * parseFloat(0.028317);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_ft' && _ext_volume_output_meta=='cup') {

                    var final_price = parseFloat(inputval) * parseFloat(119.688309);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_ft' && _ext_volume_output_meta=='pt') {

                    var final_price = parseFloat(inputval) * parseFloat(59.844155);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_ft' && _ext_volume_output_meta=='qt') {

                    var final_price = parseFloat(inputval) * parseFloat(29.922077);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_ft' && _ext_volume_output_meta=='gal') {

                    var final_price = parseFloat(inputval) * parseFloat(7.480519);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_ft' && _ext_volume_output_meta=='fl_oz') {

                    var final_price = parseFloat(inputval) * parseFloat(957.506473);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_ft' && _ext_volume_output_meta=='cu_in') {

                    var final_price = parseFloat(inputval) * parseFloat(1727.999964);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_ft' && _ext_volume_output_meta=='cu_yd') {

                    var final_price = parseFloat(inputval) * parseFloat(0.037037);
                    op_price = final_price;

                }




                else if(_ext_volume_input_meta=='cu_yd' && _ext_volume_output_meta=='ml') {

                    var final_price = parseFloat(inputval) * parseFloat(764554.87);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_yd' && _ext_volume_output_meta=='l') {

                    var final_price = parseFloat(inputval) * parseFloat(764.55487);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_yd' && _ext_volume_output_meta=='cu_m') {

                    var final_price = parseFloat(inputval) * parseFloat(0.764555);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_yd' && _ext_volume_output_meta=='cup') {

                    var final_price = parseFloat(inputval) * parseFloat(3231.584467);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_yd' && _ext_volume_output_meta=='pt') {

                    var final_price = parseFloat(inputval) * parseFloat(1615.792208);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_yd' && _ext_volume_output_meta=='qt') {

                    var final_price = parseFloat(inputval) * parseFloat(807.896117);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_yd' && _ext_volume_output_meta=='gal') {

                    var final_price = parseFloat(inputval) * parseFloat(201.974029);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_yd' && _ext_volume_output_meta=='fl_oz') {

                    var final_price = parseFloat(inputval) * parseFloat(25852.675731);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_yd' && _ext_volume_output_meta=='cu_in') {

                    var final_price = parseFloat(inputval) * parseFloat(46656.000733);
                    op_price = final_price;

                }
                else if(_ext_volume_input_meta=='cu_yd' && _ext_volume_output_meta=='cu_ft') {

                    var final_price = parseFloat(inputval) * parseFloat(27.000001);
                    op_price = final_price;

                }

            }

    var decimals=pc_var_arguments.pc_decimal;
    quantity = op_price;
   
    jQuery('#ext_amounts').html('<i class="fa fa-spinner fa-spin"></i>');

    var condition = 'weight_base_condition'; 
    jQuery.ajax({
        url:  pc_var_arguments.ajax_url, 
        type : 'post',
        // dataType: 'json',
        data : {
            action : 'weight_action_ajax',
            condition :condition,
            quantity : quantity,
            weight_product_id : weight_product_id,
            measurement_type:measurement_type,
            ext_mix_nonce_field:pc_var_arguments.woopb_nonce

        },
        success : function(response) {
            var response = JSON.parse(response);
            var price_label = response.price_label;
            response = response.pc_price;
            var currecny =jQuery('#get_currecny').val();
            jQuery('.entry-summary .price').html(currecny+response+' '+price_label);
            var inputval= parseFloat(jQuery('#pc_quantity_needed').val());
            var min_measurement= parseFloat(jQuery('#min_measurement').val() ||0);
            var max_measurement= parseFloat(jQuery('#max_measurement').val() ||Infinity);
            if((inputval >= min_measurement)  &&  (inputval <= max_measurement)){
             jQuery('.single_add_to_cart_button').prop('disabled', false);
             }
            var price_form = pc_var_arguments.curr_pos;
            // if(price_form == 'left') {
                if(measurement_type=='weight'){
                    jQuery('#ext_amount').html(op_price + ' ' + weight_output_unit);
                    var p_price =  parseFloat(op_price) * response;
                    p_price = p_price.toFixed(decimals);
                    jQuery('#ext_amounts').html(pc_var_arguments.curr_string + p_price);
                    jQuery('#set_price').val(op_price * response);
                    jQuery('#set_mm').val(op_price);

                    if(jQuery('#pc_quantity_needed').val()==''){
                        jQuery('#ext_amount').html('');
                        jQuery('#ext_amounts').html('');

                    }

                    if(jQuery('#set_price').val()=='0'){
                        jQuery('#ext_amount').html('');
                        jQuery('#ext_amounts').html('');
        
                    }
                
               
            } else if (measurement_type=='area'){
                // attached with id
                jQuery('#ext_amount').html(op_price + ' ' + area_output_unit);
                var p_price =  op_price * response
                p_price = p_price.toFixed(decimals);
                jQuery('#ext_amounts').html(pc_var_arguments.curr_string + p_price);
                jQuery('#set_price').val(op_price * response);
                jQuery('#set_mm').val(op_price);
                
                if(jQuery('#pc_quantity_needed').val()==''){

                    jQuery('#ext_amount').html('');
                    jQuery('#ext_amounts').html('');

                }
                 if(jQuery('#set_price').val()=='0'){

                        jQuery('#ext_amount').html('');
                        jQuery('#ext_amounts').html('');
                        
                    }
            }
            else if (measurement_type=='length'){
                // attached with id
                jQuery('#ext_amount').html(op_price + ' ' + _ext_length_output_meta);
                var p_price =  op_price * response
                p_price = p_price.toFixed(decimals);
                jQuery('#ext_amounts').html(pc_var_arguments.curr_string + p_price);
                jQuery('#set_price').val(op_price * response);
                jQuery('#set_mm').val(op_price);
                
                if(jQuery('#pc_quantity_needed').val()==''){

                    jQuery('#ext_amount').html('');
                    jQuery('#ext_amounts').html('');

                }
                 if(jQuery('#set_price').val()=='0'){

                        jQuery('#ext_amount').html('');
                        jQuery('#ext_amounts').html('');
                        
                    }
              
            }

            else if (measurement_type=='incremental_length'){
                // attached with id
                jQuery('#ext_amount').html(op_price + ' ' + _ext_incremental_length_output_unit);
                var p_price =  op_price * response
                p_price = p_price.toFixed(decimals);
                jQuery('#ext_amounts').html(pc_var_arguments.curr_string + p_price);
                jQuery('#set_price').val(op_price * response);
                jQuery('#set_mm').val(op_price);
                
                if(jQuery('#pc_quantity_needed').val()==''){

                    jQuery('#ext_amount').html('');
                    jQuery('#ext_amounts').html('');

                }
                 if(jQuery('#set_price').val()=='0'){

                        jQuery('#ext_amount').html('');
                        jQuery('#ext_amounts').html('');
                        
                    }
              
            }

            else if (measurement_type=='volume'){
                // attached with id
                jQuery('#ext_amount').html(op_price + ' ' + _ext_volume_output_meta);
                var p_price =  op_price * response
                p_price = p_price.toFixed(decimals);
                jQuery('#ext_amounts').html(pc_var_arguments.curr_string + p_price);
                jQuery('#set_price').val(op_price * response);
                jQuery('#set_mm').val(op_price);
                
                 if(jQuery('#pc_quantity_needed').val()==''){

                    jQuery('#ext_amount').html('');
                    jQuery('#ext_amounts').html('');

                }
                
                 if(jQuery('#set_price').val()=='0'){

                        jQuery('#ext_amount').html('');
                        jQuery('#ext_amounts').html('');
                       
                }
            }
              

             
            
            // } else
             if(price_form == 'left_space') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%s %v" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99

            } else if(price_form == 'right') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%v%s" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99

            } else if(price_form == 'right_space') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%v %s" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99
            
            }            
        }
    }); 
};


// ---------------------------------------
// --------------- - - - Area box by tiles  checkpoint
// ---------------------------------------
jQuery(function () {
    var product_id = jQuery("#pc_against_postid").val();
    var returncheck = false;
    // Box tiles: bind straight away when the box tiles form is on the page, so typing
    // right after page load is not lost while the check request is still running.
    var pcSetupBoxTiles = function(response) {
            if(response == 'boxtiles' && !window.pcBoxTilesReady){
                window.pcBoxTilesReady = true;
          
                jQuery(".qty").attr('disabled','true');
                //haseeb changed
                pcmin=jQuery('#pc_product_type_table').attr("pcmin");
                pcmax=jQuery('#pc_product_type_table').attr("pcmax");
                jQuery(".qty").attr("min",pcmin);
                jQuery(".qty").attr("max",pcmax);

                let debounceTimer;


                jQuery("#length_qty, #width_qty").on('input keydown change keypress keyup',function (event) {
        // Skip events that do not change the value (e.g. "change" fired on blur when the
        // customer clicks Add to cart), otherwise the button is disabled under the click.
        if ((event.type === 'change' || event.type === 'keyup') && jQuery(this).data('pcLastValue') === jQuery(this).val()) {
            return;
        }
        jQuery(this).data('pcLastValue', jQuery(this).val());

                    

                    if (jQuery('#length_qty').val()=="" && jQuery('#width_qty').val()=="" ){
                        // jQuery(".qty").removeAttr('disabled');
                        jQuery('.pc_qty_err').attr("hidden","true");
                        jQuery('.single_add_to_cart_button').removeAttr("disabled");    
                    } else {
                        jQuery(".qty").attr('disabled','true');
                    }

                    // disabled the input if its boxtype product
            

                    //haseeb edit
                    jQuery(".single_add_to_cart_button").prop('disabled',true);

                    // getting the area with length and width
                    var area_length = document.getElementById('length_qty').value;    
                    var area_width = document.getElementById('width_qty').value;
              
                    // if first enter period prevent and empty the textbox
                    if(jQuery(this).val() == '.'){
                        jQuery(this).val('');  
                    }

                    // only allow one period at a time
                    if(jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
                        event.preventDefault();

                    // only allow to enter numbers and period
                    if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110 ) {
                    } else {
                        event.preventDefault();
                    }

                    // total required area
                    var box_required_are = area_length * area_width;

                       //unit
                    var price_unit=jQuery('#_per_unit').val();
                    //lenght and width meta
                    var length_meta=jQuery('#length_meta').val();
                    var width_meta=jQuery('#width_meta').val();
                    //////////////////////////////////////////
                    if(length_meta == "m" && width_meta == "m" && price_unit == "sq_ft"){
                        box_required_are = box_required_are * 10.7639
                    }
                   if(length_meta == "ft" && width_meta == "ft" && price_unit == "sq_m"){
                        box_required_are = box_required_are * 0.09290304
                    }


                    // total box area
                    var total_area = document.getElementById('_ext_box_area').value;
                    // calcualting the number of box required
                    if( box_required_are < total_area ) {
                        box_required_are = total_area;
                    } else if (box_required_are > total_area) {
                        var reminder = box_required_are/total_area;
                        rminde = reminder.toString().split(".")[0]; 
                        var once = total_area * rminde;

                        box_required_are = +once + +total_area;
                        box_required_are = box_required_are.toFixed(2);
                        
                    }

                    // get the totla box numbers
                    var qtytoi = Math.round(box_required_are/total_area);
                    jQuery(".qty").add(qtytoi);
                    jQuery(".qty").val(qtytoi);
                      var length_Val=jQuery('#length_qty').val();
                      var width_val=jQuery('#width_qty').val();
                      var pricing_unit=jQuery('#_ext_boxtiles_unit_meta_front').val();
                     if(length_Val == "" && width_val == "" ){
                        jQuery('#result').html('');
                     }
                     else{
                    jQuery('#result').html(box_required_are +pricing_unit);
                    }
                    jQuery('#pc_quantity_needed').attr('value',qtytoi);
                    // debounce AJAX call
                if(qtytoi!="NaN"){
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() {
                    get_item_quantity_box(qtytoi); // run only after user stops typing
                }, 500);
             }
                    // get_item_quantity_box(qtytoi);
                });

            }
    };
    if (jQuery('#_ext_box_area').length) {
        pcSetupBoxTiles('boxtiles');
        return;
    }
    jQuery.ajax({
        url:  pc_var_arguments.ajax_url, 
        type : 'post',
        data : {
            action : 'get_box_tiles_check',
            product_id,
            ext_mix_nonce_field:pc_var_arguments.woopb_nonce,
        },
        success : pcSetupBoxTiles
    });
});

function get_item_quantity_box(quantity) {
    jQuery('#ext_amount').html('<i class="fa fa-spinner fa-spin"></i>');
    var product_id = jQuery("#pc_against_postid").val();
    var ajaxurl = "<?php echo admin_url( 'admin-ajax.php'); ?>";
    var condition = 'adv_boxtiles_product_condition';
    jQuery.ajax({
        url : pc_var_arguments.ajax_url,
        type : 'post',
        data : {
            action : 'boxtiles_action_ajax',
            condition :condition,
            quantity : quantity,
            product_id : product_id,
            ext_mix_nonce_field:pc_var_arguments.woopb_nonce
        },
        success : function( response ) {

            var box_tile_length=parseFloat(jQuery('#length_qty').val());
            var min_box_tile_length=parseFloat(jQuery('#box_tile_min_length_meta').val());
            var max_box_tile_length=parseFloat(jQuery('#box_tile_max_length_meta').val());
            var box_tile_width=parseFloat(jQuery('#width_qty').val());
            var min_box_tile_width=parseFloat(jQuery('#box_tile_min_width_meta').val());
            var max_box_tile_width=parseFloat(jQuery('#box_tile_max_width_meta').val());
            var status=false;
            var status_array = [false, false];

            if (response=='true'){

               jQuery('.pc_qty_err').removeAttr("hidden");  
                jQuery('.single_add_to_cart_button').attr("disabled",true);
                jQuery('.single_add_to_cart_button').unbind('click');
                   if(box_tile_length < min_box_tile_length || box_tile_length > max_box_tile_length){
                    jQuery('.min_max_error_message_length').show();
                   }
                   else{
                    jQuery('.min_max_error_message_length').hide();
                   }
                  
                   if((box_tile_width < min_box_tile_width || box_tile_width > max_box_tile_width)){
                    jQuery('.min_max_error_message_width').show();
                   }
                   else{
                    jQuery('.min_max_error_message_width').hide();
                   }
                return;
            }
            else {
                jQuery('.pc_qty_err').attr("hidden","true");
                // jQuery('.single_add_to_cart_button').removeAttr("disabled");
                if(box_tile_length){
                   if(box_tile_length < min_box_tile_length || box_tile_length > max_box_tile_length){
                    status_array.push(true);
                    jQuery('.min_max_error_message_length').show();
                   }
                   else{
                    status_array.push(false);
                    jQuery('.min_max_error_message_length').hide();
                   }
               }
               if(box_tile_width){
                   if((box_tile_width < min_box_tile_width || box_tile_width > max_box_tile_width)){
                    status_array.push(true);
                    jQuery('.min_max_error_message_width').show();
                   }
                   else{
                    status_array.push(false);
                    jQuery('.min_max_error_message_width').hide();
                   }
               }
                   status = status_array.includes(true);

                jQuery('.single_add_to_cart_button').prop('disabled',status);


            }
            var price_form = pc_var_arguments.curr_pos;
            var op_price = "";
            if(price_form == 'left') {
                
                op_price = accounting.formatMoney(response, { 
                    symbol: pc_var_arguments.curr_string,
                    format: "%s%v" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99
            
            } else if(price_form == 'left_space') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%s %v" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99

            } else if(price_form == 'right') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%v%s" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99

            } else if(price_form == 'right_space') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%v %s" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99
            
            }

            // // attached with id
        //To empty the product price and total Area when lenght and width values are empty//
            var length_Val=jQuery('#length_qty').val();
            var width_val=jQuery('#width_qty').val();
            if(length_Val == "" && width_val == "" ){
            jQuery('#ext_amount').html('');
             }
            else{
            jQuery('#ext_amount').html(op_price);
            }
        }
    
    }); 

    
}



// ---------------------------------------
// --------------- - - - Area length*width,,,
// ---------------------------------------
jQuery(function () {
    let debounceTimer;

    jQuery("#length_qty_area, #width_qty_area, #lw_length_fractional_quantity, #lw_width_fractional_quantity").on('input keydown change keypress',function (event) {
        // Skip events that do not change the value (e.g. "change" fired on blur when the
        // customer clicks Add to cart), otherwise the button is disabled under the click.
        if ((event.type === 'change' || event.type === 'keyup') && jQuery(this).data('pcLastValue') === jQuery(this).val()) {
            return;
        }
        jQuery(this).data('pcLastValue', jQuery(this).val());

          jQuery('.single_add_to_cart_button').prop('disabled',true);
        var arealw_width=parseFloat(jQuery('#width_qty_area').val());
        var width_fractional_quantity = 0;
        if (jQuery('#lw_width_fractional_quantity').length) {
            width_fractional_quantity = parseFloat(jQuery('#lw_width_fractional_quantity').val()) || 0;
            arealw_width=arealw_width+width_fractional_quantity;
        }
        var min_arealw_width=parseFloat(jQuery('#arealw_min_width_meta').val());
        var max_arealw_width=parseFloat(jQuery('#arealw_max_width_meta').val());
        var status=false;
        var status_array= [];
        if(arealw_width < min_arealw_width || arealw_width > max_arealw_width){
            status_array.push(true);
            jQuery('.min_max_error_message_width').show();
        }
        else
        {
            jQuery('.min_max_error_message_width').hide();
        }
        var arealw_length=parseFloat(jQuery('#length_qty_area').val());
        var length_fractional_quantity = 0;
        if (jQuery('#lw_length_fractional_quantity').length) {
            length_fractional_quantity = parseFloat(jQuery('#lw_length_fractional_quantity').val()) || 0;
            arealw_length=arealw_length+length_fractional_quantity;
        }
        var min_arealw_length=parseFloat(jQuery('#arealw_min_length_meta').val());
        var max_arealw_length=parseFloat(jQuery('#arealw_max_length_meta').val());
        if(arealw_length < min_arealw_length || arealw_length > max_arealw_length){
            jQuery('.min_max_error_message_length').show();
            status_array.push(true);
        }
        else{
            jQuery('.min_max_error_message_length').hide();
            }
            if(status_array.length){
            for (var i = 0; i < status_array.length; i++) {
                if(status_array[i] == true){
                    status = true;
                break;

                }
            }
        }
        // jQuery('.single_add_to_cart_button').prop('disabled',status);

        // getting the area with length and width
        // var area_length = document.getElementById('length_qty_area').value;    
        // var area_width = document.getElementById('width_qty_area').value;

       // if first enter period prevent and empty the textbox
        if(jQuery(this).val() == '.'){
           jQuery(this).val('');  
        }

        // // only allow one period at a time
        if (jQuery(this).val().indexOf('.') !== -1 &&(event.which == 190 || event.which == 110))
            event.preventDefault();

        // // only allow to enter numbers and period
        if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110 ) {
        } else {
            event.preventDefault();
        }

        var total_area = arealw_length * arealw_width;
        var pricing_unit=jQuery('#_ext_area_lw_unit_meta_front').val();
        jQuery('#result').html(total_area+''+ pricing_unit);
        jQuery('#pc_quantity_needed').attr('value',total_area);
        var quantity = jQuery("#pc_quantity_needed").val();
        if(quantity !="NaN"){
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function() {
            get_item_quantity_area(quantity,status);
        }, 500);
        }
    });
});

function get_item_quantity_area(quantity,status) {
    jQuery('#ext_amount').html('<i class="fa fa-spinner fa-spin"></i>');
    var product_id = jQuery("#pc_against_postid").val();
    var ajaxurl = "<?php echo admin_url( 'admin-ajax.php'); ?>";
    var condition = 'area_lw_product_condition';
    jQuery.ajax({
        url : pc_var_arguments.ajax_url,
        type : 'post',
        data : {
            action : 'arealw_action_ajax',
            condition :condition,
            quantity : quantity,
            product_id : product_id,
            ext_mix_nonce_field:pc_var_arguments.woopb_nonce
        },
        success : function( response ) {
           
            var response = JSON.parse(response);
            var product_price=response.product_price;
            var price_label = response.price_label;
            response = response.pc_price;
            var currecny =jQuery('#get_currecny').val();
            jQuery('#total_amount').val(response);
            jQuery('.entry-summary .price').html(currecny+product_price+' '+ price_label);
            var price_form = pc_var_arguments.curr_pos;
            var op_price = "";
            if(price_form == 'left') {
                
                op_price = accounting.formatMoney(response, { 
                    symbol: pc_var_arguments.curr_string,
                    format: "%s%v" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99
            
            } else if(price_form == 'left_space') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%s %v" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99

            } else if(price_form == 'right') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%v%s" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99

            } else if(price_form == 'right_space') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%v %s" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99
            
            }
            // attached with id
            jQuery('#ext_amount').html(op_price);
            jQuery('.single_add_to_cart_button').prop('disabled',status);

        }
    });  
    
}


// ---------------------------------------
// --------------- - - - Room Walls length*width,,,
// ---------------------------------------
jQuery(function () {
    let debounceTimer;

    jQuery("#length_qty_wall, #width_qty_wall, #wall_length_fractional_quantity, #wall_width_fractional_quantity").on('input keydown change keypress',function (event) {
        // Skip events that do not change the value (e.g. "change" fired on blur when the
        // customer clicks Add to cart), otherwise the button is disabled under the click.
        if ((event.type === 'change' || event.type === 'keyup') && jQuery(this).data('pcLastValue') === jQuery(this).val()) {
            return;
        }
        jQuery(this).data('pcLastValue', jQuery(this).val());

        jQuery('.single_add_to_cart_button').prop('disabled',true);
        var wall_width=parseFloat(jQuery('#width_qty_wall').val());
        var width_fractional_quantity = 0;
        if (jQuery('#wall_width_fractional_quantity').length) {
            width_fractional_quantity = parseFloat(jQuery('#wall_width_fractional_quantity').val()) || 0;
            wall_width=wall_width+width_fractional_quantity;
        }
        var min_arealw_width=parseFloat(jQuery('#wall_min_width').val());
        var max_arealw_width=parseFloat(jQuery('#wall_max_width').val());
        var status_array=[];
        if(wall_width < min_arealw_width || wall_width > max_arealw_width){
            status_array.push(true);
            jQuery('.min_max_error_message_width').show();
        }
        else
        {
            jQuery('.min_max_error_message_width').hide();
        }
        var wall_length=parseFloat(jQuery('#length_qty_wall').val());
        var length_fractional_quantity = 0;
        if (jQuery('#wall_length_fractional_quantity').length) {
            length_fractional_quantity = parseFloat(jQuery('#wall_length_fractional_quantity').val()) || 0;
            wall_length=wall_length+length_fractional_quantity;
        }
        var min_wall_length=parseFloat(jQuery('#wall_min_length').val());
        var max_wall_length=parseFloat(jQuery('#wall_max_length').val());
        if(wall_length < min_wall_length || wall_length > max_wall_length){
            status_array.push(true);
            jQuery('.min_max_error_message_length').show();
        }
        else{
            jQuery('.min_max_error_message_length').hide();
            }
            var status =false;
            if(status_array.length){
            for (var i = 0; i < status_array.length; i++) {
                if(status_array[i] == true){
                    status = true;
                break;

                }
            }
        }
            // jQuery('.single_add_to_cart_button').prop('disabled',status);

        // getting the area with length and width
        // var wall_length = document.getElementById('length_qty_wall').value;    
        // var wall_width = document.getElementById('width_qty_wall').value;

        // if first enter period prevent and empty the textbox
        if(jQuery(this).val() == '.'){
           jQuery(this).val('');  
        }

        // only allow one period at a time
        if(jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
            event.preventDefault();

        // only allow to enter numbers and period
        if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 ||event.which == 110 ) {
        } else {
            event.preventDefault();
        }

        var total_area = wall_length * wall_width;
        var pricing_unit=jQuery('#_ext_wall_unit_meta_front').val();
        jQuery('#result').html(total_area + pricing_unit);
        jQuery('#pc_quantity_needed').attr('value',total_area);
        var quantity = jQuery("#pc_quantity_needed").val();
        //haseeb changed wall
        jQuery('#set_mm').val(total_area);
        if(quantity!="NaN"){
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function() {
        get_item_quantity_roomwall(quantity,status);
        }, 500);
        }
    });
});

function get_item_quantity_roomwall(quantity,status) {
    jQuery('#ext_amount').html('<i class="fa fa-spinner fa-spin"></i>');
    var product_id = jQuery("#pc_against_postid").val();
    var ajaxurl = "<?php echo admin_url( 'admin-ajax.php'); ?>";
    var condition = 'roomwall_product_condition';
    jQuery.ajax({
        url : pc_var_arguments.ajax_url,
        type : 'post',
        data : {
            action : 'roomwall_action_ajax',
            condition :condition,
            quantity : quantity,
            product_id : product_id,
            ext_mix_nonce_field:pc_var_arguments.woopb_nonce
        },
        success : function( response ) {
        
            var response = JSON.parse(response);
            var product_price=response.product_price;
            var price_label = response.price_label;
            response = response.pc_price;
            var currecny =jQuery('#get_currecny').val();
            jQuery('.entry-summary .price').html(currecny+product_price+' '+ price_label);
            jQuery('#total_amount').val(response);

            var price_form = pc_var_arguments.curr_pos;
            var op_price = "";
            if(price_form == 'left') {
                
                op_price = accounting.formatMoney(response, { 
                    symbol: pc_var_arguments.curr_string,
                    format: "%s%v" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99
            
            } else if(price_form == 'left_space') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%s %v" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99

            } else if(price_form == 'right') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%v%s" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99

            } else if(price_form == 'right_space') {
                
                op_price = accounting.formatMoney(response, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%v %s" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99
            
            }
            // attached with id
            jQuery('#ext_amount').html(op_price);
           if(status == false){
            jQuery('.single_add_to_cart_button').prop('disabled',false);
            }

        }
    });  
    
}

// ---------------------------------------
// --------------- - - - volume advanced mulch product,,,
// ---------------------------------------
jQuery(function () {
    let debounceTimer;
    jQuery("#length_qty_vol, #width_qty_vol, #height_qty_vol, #vol_height_fractional_quantity").on('input keydown change keypress',function (event) {
        // Skip events that do not change the value (e.g. "change" fired on blur when the
        // customer clicks Add to cart), otherwise the button is disabled under the click.
        if ((event.type === 'change' || event.type === 'keyup') && jQuery(this).data('pcLastValue') === jQuery(this).val()) {
            return;
        }
        jQuery(this).data('pcLastValue', jQuery(this).val());

        // getting the area with length and width
        jQuery('.single_add_to_cart_button').prop('disabled',true);
        var length_voladv = document.getElementById('length_qty_vol').value;    
        var width_voladv = document.getElementById('width_qty_vol').value;
        var height_voladv = document.getElementById('height_qty_vol').value;
         var height_fractional_quantity = 0;
        if (jQuery('#vol_height_fractional_quantity').length) {
            height_fractional_quantity = parseFloat(jQuery('#vol_height_fractional_quantity').val()) || 0;
            height_voladv=parseFloat(height_voladv)+height_fractional_quantity;
        }
        var status_array_volume=[false,false];
        var status_volume=false;
        var min_volume_width=parseFloat(jQuery('#volumeadv_min_width').val());
        var max_volume_width=parseFloat(jQuery('#volumeadv_max_width').val());
        if(width_voladv){
        if(width_voladv < min_volume_width || width_voladv > max_volume_width){
            jQuery('.min_max_error_message_width').show();
            status_array_volume.push(true);
        }
        else
        {
            jQuery('.min_max_error_message_width').hide();
        }
    }
        var min_volume_length=parseFloat(jQuery('#volumeadv_min_length').val());
        var max_volume_length=parseFloat(jQuery('#volumeadv_max_length').val());
        if(length_voladv){
        if(length_voladv < min_volume_length || length_voladv > max_volume_length){
            jQuery('.min_max_error_message_length').show();
            status_array_volume.push(true);

        }
        else{
            jQuery('.min_max_error_message_length').hide();
            }
        }

        var min_volume_height=parseFloat(jQuery('#volumeadv_min_height').val());
        var max_volume_height=parseFloat(jQuery('#volumeadv_max_height').val());
        if(height_voladv){
        if(height_voladv < min_volume_height || height_voladv > max_volume_height){
            jQuery('.min_max_error_message_height').show();
            status_array_volume.push(true);
        }
        else{
            jQuery('.min_max_error_message_height').hide();
            }
        }
        status_volume  = status_array_volume.includes(true);
        // jQuery('.single_add_to_cart_button').prop('disabled',status_volume);


        // if first enter period prevent and empty the textbox
        if(jQuery(this).val() == '.'){
           jQuery(this).val('');  
        }

        // only allow one period at a time
        if(jQuery(this).val().indexOf('.') !== -1 && (event.which == 190 || event.which == 110))
            event.preventDefault();

        // only allow to enter numbers and period
        if ((event.which >= 48 && event.which <= 57) || (event.which >= 96 && event.which <= 105) || event.which == 8 || event.which == 9 || event.which == 37 || event.which == 39 || event.which == 46 || event.which == 190 || event.which == 110 ) {
        } else {
            event.preventDefault();
        }


        var inch_to_feet  = height_voladv / 12;

        var total_to_three = inch_to_feet * width_voladv * length_voladv ;
        var totay_cu_yad = total_to_three / 27;
        var net_cubeyard = totay_cu_yad.toFixed(3);
        var pricing_unit=jQuery('#_ext_volumeadv_unit_meta_front').val();
        jQuery('#result').html(net_cubeyard +pricing_unit);
        jQuery('#pc_quantity_needed').attr('value',net_cubeyard);
        var quantity = jQuery("#pc_quantity_needed").val();
        if(net_cubeyard!='NaN'){
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function() {
            get_item_quantity(quantity,status_volume);
        }, 500);
        }
    });
});

function get_item_quantity(quantity,status_volume) {
    jQuery('#ext_amount').html('<i class="fa fa-spinner fa-spin"></i>');

    var product_id = jQuery("#pc_against_postid").val();
    var ajaxurl = "<?php echo admin_url( 'admin-ajax.php'); ?>";
    var condition = 'volumed_product_condition';
    jQuery.ajax({
        url : pc_var_arguments.ajax_url,
        type : 'post',
        data : {
            action : 'volumed_action_ajax',
            condition :condition,
            quantity : quantity,
            product_id : product_id,
            ext_mix_nonce_field:pc_var_arguments.woopb_nonce
        },
        success : function( response ) {
      
            var responseData = JSON.parse(response);
            var total_price=responseData.total_price;
            var product_price=responseData.product_price;
            var price_label=responseData.price_label;
            var currecny =jQuery('#get_currecny').val();
            jQuery('.entry-summary .price').html(currecny+product_price+' '+ price_label);
            jQuery('#total_amount').val(total_price);

            var price_form = pc_var_arguments.curr_pos;
            var op_price = "";
            if(price_form == 'left') {
                
                op_price = accounting.formatMoney(total_price, { 
                    symbol: pc_var_arguments.curr_string,
                    format: "%s%v" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99
            
            } else if(price_form == 'left_space') {
                
                op_price = accounting.formatMoney(total_price, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%s %v" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99

            } else if(price_form == 'right') {
                
                op_price = accounting.formatMoney(total_price, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%v%s" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99

            } else if(price_form == 'right_space') {
                
                op_price = accounting.formatMoney(total_price, {
                    symbol: pc_var_arguments.curr_string,
                    format: "%v %s" }, 
                        pc_var_arguments.pc_decimal,
                        pc_var_arguments.pc_thou_sep,
                        pc_var_arguments.pc_decimal_sep
                ); // €4.999,99
            
            }
            // attached with id
            jQuery('#ext_amount').html(op_price);
            if(status_volume == false){
            jQuery('.single_add_to_cart_button').prop('disabled',false);
            }
        }
    });  

   
}

jQuery(function($) {
    'use strict';
    // This function runs your PHP stock validation via AJAX
   function pcCheckCustomStock() {
    return $.ajax({
        url: pc_var_arguments.ajax_url,
        type: 'POST',
        data: {
            action: 'pc_check_custom_stock_ajax',
            nonce: pc_var_arguments.woopb_nonce
        },
        dataType: 'json'
    });
}

// Store original button text once
let originalText = '';

const observer = new MutationObserver(function() {
    const $button = $('.wc-block-components-checkout-place-order-button');

    if ($button.length && !$button.data('pc-stock-listener-attached')) {
        // Store original text the first time
        originalText = $button.text().trim() || 'Place Order';

        // Mark as attached to prevent multiple bindings
        $button.data('pc-stock-listener-attached', true);

        $button.on('click', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            // Clean previous errors
            $('.pc-custom-stock-error').remove();

            const $btn = $(this);
            $btn.prop('disabled', true).text('Checking stock...');

            pcCheckCustomStock()
                .done(function(response) {
                    if (response.success) {
                        $btn.prop('disabled', false).text(originalText);
                        // All good — trigger real checkout
                        $btn.off('click').trigger('click'); // Bypass our listener and submit
                    } else {
                        // Extract error message properly
                        let errorHtml = 'Not enough stock. Please adjust quantities.';

                        if (response.data) {
                            if (typeof response.data === 'object' && response.data.messages) {
                                errorHtml = response.data.messages;
                            } else if (typeof response.data === 'string') {
                                errorHtml = response.data;
                            }
                        }

                        // Insert error below button
                        $btn.parent().after(
                            '<div class="pc-custom-stock-error woocommerce-error">' +
                            errorHtml +
                            '</div>'
                        );

                        // Restore button
                        $btn.prop('disabled', false).text(originalText);

                        // Scroll to error (optional, nice UX)
                        $('html, body').animate({
                            scrollTop: $('.pc-custom-stock-error').offset().top - 100
                        }, 500);
                    }
                })
                .fail(function(jqXHR, textStatus) {
                    let msg = 'Connection error. Please try again.';
                    if (jqXHR.responseJSON && jqXHR.responseJSON.data) {
                        msg = jqXHR.responseJSON.data;
                    }

                    $btn.parent().after(
                        '<div class="pc-custom-stock-error woocommerce-error" style="margin: 15px 0; text-align: center; padding: 12px; background: #fbeaea; border: 1px solid #e24d4d; border-radius: 4px; color: #d94f4d;">' +
                        msg +
                        '</div>'
                    );

                    $btn.prop('disabled', false).text(originalText);
                });
        });
    }
});

// Start observing
observer.observe(document.body, {
    childList: true,
    subtree: true
});

    // Start observing
    const container = document.querySelector('.wc-block-checkout') || document.body;
    observer.observe(container, { childList: true, subtree: true });

    
});