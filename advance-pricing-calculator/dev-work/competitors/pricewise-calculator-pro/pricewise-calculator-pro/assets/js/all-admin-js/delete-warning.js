/**
 * Delete Warning Script
 * Confirms deletion intent before uninstalling plugin
 * 
 * @package PriceWise_Calculator_Pro
 * @since 1.0.0
 */

'use strict';

(function($) {
    $(document).ready(function() {
        // Find the delete link for our plugin
        var deleteLink = $('tr[data-plugin="' + pwcpDeleteWarning.pluginBasename + '"] .delete a');
        
        if (deleteLink.length) {
            deleteLink.on('click', function(e) {
                var confirmed = window.confirm(pwcpDeleteWarning.message);
                if (!confirmed) {
                    e.preventDefault();
                    return false;
                }
            });
        }
    });
})(jQuery);