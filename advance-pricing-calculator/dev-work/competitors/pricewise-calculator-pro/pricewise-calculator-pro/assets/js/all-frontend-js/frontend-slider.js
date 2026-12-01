/**
 * PriceWise Calculator Pro - Material Design JavaScript
 * Version 1.0.0
 * 
 * @package PriceWise_Calculator_Pro
 */

(function($) {
    'use strict';

    const { __, _n, sprintf } = wp.i18n;

    // Customer-facing label: the shop owner's saved value (Settings -> Text & Labels)
    // if set, otherwise the translatable default passed in as the fallback.
    function pwcpLabel(key, fallback) {
        if (typeof pwcpFrontend !== 'undefined' && pwcpFrontend.labels &&
            typeof pwcpFrontend.labels[key] === 'string' && pwcpFrontend.labels[key] !== '') {
            return pwcpFrontend.labels[key];
        }
        return fallback;
    }

    const DEBOUNCE_DELAY = 150;
    const AJAX_TIMEOUT = 10000;
    const TRANSITION_FAST = 150;
    const TRANSITION_NORMAL = 200;
    const TRANSITION_SLOW = 280;
    const ANIMATION_QUICK = 220;
    const UPDATE_DELAY_IMMEDIATE = 10;
    const UPDATE_DELAY_SHORT = 50;
    const UPDATE_DELAY_NORMAL = 100;
    const INITIAL_CALC_DELAY = 500;

    /**
     * PWCP Material Calculator Constructor
     * 
     * @param {jQuery} $container Calculator container element
     */
    function PWCPMaterialCalculator($container) {
        this.$container = $container;
        this.calculatorId = parseInt($container.data('calculator-id'), 10);
        this.productId = parseInt($container.data('product-id'), 10);
        this.isLiveCalculation = $container.data('live-calculation') === true || $container.data('live-calculation') === 'true';
        
        this.initializeDOMCache();
        this.initializeState();
        this.init();
    }

    /**
     * Initialize DOM cache
     */
    PWCPMaterialCalculator.prototype.initializeDOMCache = function() {
        this.$form = this.$container.find('.pwcp-calculator-form');
        this.$priceDisplay = this.$container.find('#calculatedPrice');
        this.$priceBreakdown = this.$container.find('.pwcp-price-breakdown');
        this.$errorDisplay = this.$container.find('.pwcp-calculator-error');
        this.$progressFill = this.$container.find('.pwcp-progress-fill');
        this.$stepProgressFill = this.$container.find('.pwcp-step-progress-fill');
        this.$prevBtn = this.$container.find('.pwcp-prev-btn');
        this.$nextBtn = this.$container.find('.pwcp-next-btn');
        this.$fieldSteps = this.$container.find('.pwcp-field-step');
        this.$currentStepSpan = this.$container.find('.pwcp-current-step');
        this.$totalStepsSpan = this.$container.find('.pwcp-total-steps');
        this.$completedRequiredSpan = this.$container.find('.pwcp-completed-required');
        this.$optionalStatusSpan = this.$container.find('.pwcp-optional-status');
        this.$progressTextContainer = this.$container.find('.pwcp-progress-text');
        this.$wooCommerceForm = $('form.cart');
        this.$wooCommerceAddToCartBtn = this.findAddToCartButton();
    };

    /**
     * Initialize state variables
     */
    PWCPMaterialCalculator.prototype.initializeState = function() {
        this.config = this.getCalculatorConfig();
        this.isCalculating = false;
        this.isTransitioning = false;
        this.lastCalculation = null;
        this.calculateTimeout = null;
        this.currentStep = 1;
        this.totalSteps = this.$fieldSteps.length;
        var pwcpDs = this.$container.data('display-style');
        this.displayStyle = (pwcpDs === 'all' || pwcpDs === 'inline') ? pwcpDs : 'steps';
        this.fieldValues = {};
        this.validationErrors = {};
        this.completedFields = 0;
        this.userInteractedFields = new Set();
        this.requiredFields = this.getRequiredFields();
        this.totalRequiredFields = this.requiredFields.length;
        this.allFields = this.getAllFieldKeys();
        this.totalFields = this.allFields.length;
        this.completedAllFields = 0;
        this.addToCartEnabled = false;
        this.sliderRAF = null;
        this.currentCalculationXHR = null;
        
        this.addToCartRequirement = (typeof pwcpFrontend !== 'undefined' && pwcpFrontend.add_to_cart_requirement) ? 
            pwcpFrontend.add_to_cart_requirement : 'all_required';
    };

    /**
     * Find WooCommerce Add to Cart button
     */
    PWCPMaterialCalculator.prototype.findAddToCartButton = function() {
        var selectors = [
            'button[name="add-to-cart"]',
            'input[name="add-to-cart"]', 
            'button.single_add_to_cart_button',
            '.single_add_to_cart_button',
            'form.cart button[type="submit"]',
            'form.cart input[type="submit"]',
            '.woocommerce-variation-add-to-cart button'
        ];
        return $(selectors.join(', ')).first();
    };

    /**
     * Read the currently selected variation id from the WooCommerce form.
     * Returns 0 for simple products or when no variation is chosen yet.
     */
    PWCPMaterialCalculator.prototype.getSelectedVariationId = function() {
        var $form = (this.$wooCommerceForm && this.$wooCommerceForm.length) ? this.$wooCommerceForm : $('form.cart');
        var $vid = $form.find('input[name="variation_id"]');
        var v = $vid.length ? parseInt($vid.val(), 10) : 0;
        return (isNaN(v) || v < 0) ? 0 : v;
    };

    /**
     * The quantity the customer chose. The box may have been moved into the calculator
     * footer (still joined to the cart form), so it is looked up there first.
     */
    PWCPMaterialCalculator.prototype.getQuantity = function() {
        var $qty = $('input.qty.pwcp-qty-num').first();
        if (!$qty.length) {
            $qty = $('form.cart').find('input.qty').first();
        }
        var q = parseInt($qty.val(), 10);
        return (isNaN(q) || q < 1) ? 1 : q;
    };

    /**
     * Get all field keys
     */
    PWCPMaterialCalculator.prototype.getAllFieldKeys = function() {
        var allFields = [];
        this.$form.find('input[data-field-key], select[data-field-key]').each(function(index, element) {
            var fieldKey = $(element).data('field-key');
            if (fieldKey && allFields.indexOf(fieldKey) === -1) {
                allFields.push(fieldKey);
            }
        });
        return allFields;
    };

    /**
     * Get required fields
     */
    PWCPMaterialCalculator.prototype.getRequiredFields = function() {
        var requiredFields = [];
        this.$form.find('input[required], select[required]').each(function(index, element) {
            // Measurement inputs carry data-measure-key (no data-field-key); count them too.
            var fieldKey = $(element).data('field-key') || $(element).data('measure-key') || $(element).data('matrix-key') || $(element).data('date-key');
            if (fieldKey && requiredFields.indexOf(fieldKey) === -1) {
                requiredFields.push(fieldKey);
            }
        });
        return requiredFields;
    };

    /**
     * Initialize calculator
     */
    PWCPMaterialCalculator.prototype.init = function() {
        this.bindEvents();
        this.initializeSliders();
        this.initializeCustomDropdowns();
        this.initializeMultiStep();
        this.initializeWooCommerceIntegration();
        this.initializeFileUploads();
        this.setupQuoteButton();
        
        if (this.isLiveCalculation) {
            this.enableLiveCalculation();
        }
        
        this.setDefaultValues();

        // Edit mode: pre-fill the shopper's saved answers from the cart line.
        this.isEditMode = false;
        var editValues = this.getEditValues();
        if (editValues) {
            this.isEditMode = true;
            this.prefillFromSavedValues(editValues);
        }

        this.evaluateConditions();
        this.applyDisplayMode();
        this.validateDefaultRequiredFields();
        this.initializeProgressTracking();
        this.updateNavigationState();
        // Counter now holds the correct visible count - reveal it (it was hidden by
        // CSS until here so a default-hidden step never flashes "7" before "6").
        this.$container.removeClass('pwcp-steps-initializing');

        if (this.isLiveCalculation) {
            this.performInitialCalculation();
        } else if (this.isEditMode) {
            // Not live, but we have pre-filled answers: show the price right away
            // instead of making the shopper click Calculate again.
            var selfEdit = this;
            setTimeout(function() {
                selfEdit.performInstantCalculation(false);
            }, INITIAL_CALC_DELAY);
        } else {
            this.showReadyState();
        }

        // In edit mode the shopper may land on a later step; jump to the first one
        // so all their pre-filled answers are visible in order.
        if (this.isEditMode) {
            this.currentStep = 1;
        }
        
        if (!window.pwcp) {
            window.pwcp = {};
        }
        if (!window.pwcp.calculators) {
            window.pwcp.calculators = new Map();
        }
        window.pwcp.calculators.set(this.calculatorId, this);
        
        $(document).trigger('pwcp_calculator_initialized', [this]);

        this.$stepProgressFill.each(function() {
            var initialWidth = $(this).data('initial-width');
            if (initialWidth !== null && initialWidth !== undefined) {
                $(this).css('width', initialWidth + '%');
            }
        });

        this.$progressFill.each(function() {
            var initialWidth = $(this).data('initial-width');
            if (initialWidth !== null && initialWidth !== undefined) {
                $(this).css('width', initialWidth + '%');
            }
        });
    };

 /**
 * Set default values for fields
 */
PWCPMaterialCalculator.prototype.setDefaultValues = function() {
    var self = this;
    
    this.$form.find('input[data-field-key], select[data-field-key]').each(function(index, field) {
        var $field = $(field);
        var fieldKey = $field.data('field-key');
        var fieldType = $field.attr('type');
        var defaultValue = $field.data('default');
        var currentValue = $field.val();
        var isRequired = $field.prop('required') || $field.attr('required') === 'required';
        
        if (defaultValue && !currentValue) {
            $field.val(defaultValue);
            currentValue = defaultValue;
        }
        
        if (fieldType === 'radio') {
            var radioName = $field.attr('name');
            var $checkedRadio = self.$form.find('input[name="' + radioName + '"]:checked');
            
            if ($checkedRadio.length > 0) {
                var radioFieldKey = $checkedRadio.data('field-key');
                self.fieldValues[radioFieldKey] = $checkedRadio.val();
                self.userInteractedFields.add(radioFieldKey);
            }
        } 
        else if (fieldType === 'checkbox') {
            var checkboxName = $field.attr('name');
            var $checkedBoxes = self.$form.find('input[name="' + checkboxName + '"]:checked');
            
            if ($checkedBoxes.length > 0) {
                var checkboxFieldKey = $checkedBoxes.first().data('field-key');
                self.fieldValues[checkboxFieldKey] = [];
                $checkedBoxes.each(function() {
                    self.fieldValues[checkboxFieldKey].push($(this).val());
                });
                self.userInteractedFields.add(checkboxFieldKey);
            }
      } else if (fieldType === 'range' || $field.hasClass('pwcp-modern-slider')) {
    if (currentValue !== undefined && currentValue !== null && currentValue !== '') {
        self.fieldValues[fieldKey] = currentValue;
    }
} else if (fieldType === 'file') {  
    // File inputs don't have default values - skip
    return;
} else if ($field.hasClass('pwcp-select-hidden-input')) {
            if (currentValue && currentValue !== '') {
                self.fieldValues[fieldKey] = currentValue;
                self.userInteractedFields.add(fieldKey);
            }
        }
        else if (currentValue && currentValue !== '') {
            self.fieldValues[fieldKey] = currentValue;
            
            if (isRequired) {
                self.userInteractedFields.add(fieldKey);
            }
        }
    });
    
    this.updateCompletedFieldsCount();
};

    /**
     * Read the saved answers passed in when editing a cart line.
     * The server prints them in a <script type="application/json"> tag keyed by
     * calculator id. Returns the parsed object, or null when not in edit mode.
     */
    PWCPMaterialCalculator.prototype.getEditValues = function() {
        var el = document.getElementById('pwcp-edit-values-' + this.calculatorId);
        if (!el) {
            return null;
        }
        try {
            var parsed = JSON.parse((el.textContent || '').trim());
            if (parsed && typeof parsed === 'object') {
                return parsed;
            }
        } catch (e) {}
        return null;
    };

    /**
     * Pre-fill every field from the saved answers of a cart line being edited.
     * Handles numbers, sliders, native selects, custom dropdowns, radios,
     * checkboxes, measurement groups and (best effort) file fields. After this
     * the normal validation + calculation flow runs as if the shopper typed it.
     *
     * @param {Object} saved key -> saved value (value may be a string, array, or
     *                        a { w, l, h } object for measurement fields).
     */
    /**
     * Does a choice input (radio/checkbox) correspond to one of the saved values?
     * A cart line can hold the option's token (opt_N), its price (data-price) OR its
     * label, depending on the field, so we match against all of them rather than one
     * format - otherwise an edited line comes back with the option un-ticked.
     *
     * @param {jQuery} $input    The radio/checkbox input.
     * @param {Array}  savedList Saved values for the field, as strings.
     * @return {boolean}
     */
    PWCPMaterialCalculator.prototype.choiceInputMatchesSaved = function($input, savedList) {
        if (!savedList || !savedList.length) { return false; }
        var candidates = [];
        var val = $input.val();
        if (val !== undefined && val !== null) { candidates.push(String(val)); }
        var price = $input.data('price');
        if (price !== undefined && price !== null) { candidates.push(String(price)); }
        var $label = $input.next('label');
        if ($label.length) {
            var title = $label.attr('title');
            if (title) { candidates.push(String(title)); }
            var spanText = $label.find('.pwcp-option-text span, .pwcp-swatch-name').first().text();
            if (spanText && $.trim(spanText) !== '') { candidates.push($.trim(spanText)); }
        }
        for (var i = 0; i < savedList.length; i++) {
            if (candidates.indexOf(String(savedList[i])) !== -1) { return true; }
        }
        return false;
    };

    /**
     * Normalise a saved field value (scalar or array) to an array of strings.
     */
    PWCPMaterialCalculator.prototype.savedValueList = function(value) {
        if (value === undefined || value === null) { return []; }
        return (Array.isArray(value) ? value : [value]).map(String);
    };

    PWCPMaterialCalculator.prototype.prefillFromSavedValues = function(saved) {
        var self = this;
        if (!saved || typeof saved !== 'object') {
            return;
        }

        Object.keys(saved).forEach(function(key) {
            var value = saved[key];

            // Date / booking field: a single date (string) or a { from, to } range.
            var $dc = self.$form.find('.pwcp-date-container[data-date-key="' + key + '"]').first();
            if ($dc.length) {
                if (value && typeof value === 'object') {
                    if (value.from !== undefined) { $dc.find('.pwcp-date-input[data-date-part="from"]').val(value.from); }
                    if (value.to !== undefined) { $dc.find('.pwcp-date-input[data-date-part="to"]').val(value.to); }
                } else {
                    $dc.find('.pwcp-date-input[data-date-part="single"]').val(value);
                }
                self.userInteractedFields.add(key);
                self.updateDateValue(key);
                return;
            }

            // Measurement field: value is an object like { w: 3, l: 2, h: 0 }.
            if (value && typeof value === 'object' && !Array.isArray(value)) {
                var $mc = self.$form.find('.pwcp-measure-container[data-measure-key="' + key + '"]').first();
                if ($mc.length) {
                    $mc.find('.pwcp-measure-input').each(function() {
                        var part = $(this).attr('data-measure-part');
                        if (part && value[part] !== undefined && value[part] !== null && value[part] !== '' && parseFloat(value[part]) > 0) {
                            $(this).val(value[part]);
                        }
                    });
                    self.userInteractedFields.add(key);
                    self.updateMeasurementValue(key);
                    return;
                }

                // Price grid: value is { row: 'A4', col: '500' }.
                var $mx = self.$form.find('.pwcp-matrix-container[data-matrix-key="' + key + '"]').first();
                if ($mx.length) {
                    ['row', 'col'].forEach(function(part) {
                        var pv = value[part];
                        if (pv === undefined || pv === null || pv === '') { return; }
                        var $hidden = $mx.find('.pwcp-matrix-input[data-matrix-part="' + part + '"]');
                        var $cont = $hidden.closest('.pwcp-select-container');
                        $hidden.val(String(pv));
                        var $opt = $cont.find('.pwcp-select-option[data-value="' + pv + '"]');
                        $cont.find('.pwcp-select-option').removeClass('selected');
                        $opt.addClass('selected');
                        var lbl = $opt.find('.pwcp-option-label').text() || String(pv);
                        $cont.find('.pwcp-select-trigger').removeClass('placeholder').find('.pwcp-select-text').text(lbl);
                    });
                    self.userInteractedFields.add(key);
                    self.updateMatrixValue(key);
                    return;
                }

                return;
            }

            // Custom dropdown (styled select).
            var $dropdown = self.$container.find('.pwcp-select-container[data-field-key="' + key + '"]').first();
            if ($dropdown.length) {
                self.selectDropdownOption($dropdown, value, key);
                return;
            }

            // Everything else is reachable by data-field-key.
            // Only the actual form controls - NOT the field-step wrapper <div>, which
            // also carries data-field-key. Including the div made $fields.first() a div
            // (no type), so radios/files fell to the generic branch and got their value
            // attribute overwritten (radios) or threw (file inputs).
            var $fields = self.$form.find('input[data-field-key="' + key + '"], select[data-field-key="' + key + '"], textarea[data-field-key="' + key + '"]');
            if (!$fields.length) {
                // Unknown field (e.g. a stored file URL with no visible input):
                // keep the value so the recomputed price still matches.
                self.fieldValues[key] = value;
                return;
            }

            // A file field can expose more than one element with the same key (the
            // file input plus a hidden URL holder), and the file input may not be
            // first - so detect it explicitly. Setting .val() on a file input throws.
            var $fileInput = $fields.filter('input[type="file"]');
            var type = $fileInput.length ? 'file' : $fields.first().attr('type');

            if (type === 'radio') {
                var wantedR = self.savedValueList(value);
                $fields.each(function() {
                    if (self.choiceInputMatchesSaved($(this), wantedR)) {
                        $(this).prop('checked', true).trigger('change');
                    }
                });
                self.fieldValues[key] = value;
                self.userInteractedFields.add(key);
            } else if (type === 'checkbox') {
                var wantedC = self.savedValueList(value);
                $fields.each(function() {
                    var $cb = $(this);
                    if (self.choiceInputMatchesSaved($cb, wantedC)) {
                        $cb.prop('checked', true);
                    }
                });
                // Re-derive the stored array exactly the way a manual change would.
                self.saveCurrentFieldValue($fields.first());
                self.userInteractedFields.add(key);
            } else if (type === 'range' || $fields.first().hasClass('pwcp-modern-slider')) {
                var $slider = $fields.first();
                $slider.val(value);
                var $track = $slider.siblings('.pwcp-slider-track');
                var $valueDisplay = $slider.closest('.pwcp-slider-container').find('.pwcp-slider-value');
                self.updateSliderTrack($slider, $track);
                self.updateSliderValue($slider, $valueDisplay, $slider.data('unit') || '');
                self.fieldValues[key] = value;
                self.userInteractedFields.add(key);
            } else if (type === 'file') {
                // The browser will not let us re-populate a file input. Keep the saved
                // URL so the price holds, and show the saved file name in the preview.
                self.fieldValues[key] = value;
                self.userInteractedFields.add(key);
                var $fc = ($fileInput.length ? $fileInput : $fields.first()).closest('.pwcp-file-input-container');
                if ($fc.length) {
                    var name = String(value).split('/').pop();
                    $fc.find('.pwcp-file-upload-area').hide();
                    var $pv = $fc.find('.pwcp-file-preview');
                    $pv.find('.pwcp-file-preview-name').text(name);
                    $pv.find('.pwcp-file-preview-size').text('');
                    $pv.show();
                }
            } else {
                // Number, text, native select, hidden, etc. Never .val() a file input
                // (the browser throws), which would abort the whole prefill.
                $fields.not('input[type="file"]').val(value);
                self.fieldValues[key] = value;
                self.userInteractedFields.add(key);
            }
        });

        this.updateCompletedFieldsCount();
    };

    /**
     * Initialize custom dropdowns
     */
    PWCPMaterialCalculator.prototype.initializeCustomDropdowns = function() {
        var self = this;
        
        this.$container.find('.pwcp-select-container').each(function(index, element) {
            var $dropdown = $(element);
            var $trigger = $dropdown.find('.pwcp-select-trigger');
            var $menu = $dropdown.find('.pwcp-select-dropdown');
            var $hiddenInput = $dropdown.find('.pwcp-select-hidden-input');
            var fieldKey = $dropdown.data('field-key');
            
            $trigger.off('click.pwcp-dropdown keydown.pwcp-dropdown');
            $trigger.on('click.pwcp-dropdown', function(e) {
                e.preventDefault();
                e.stopPropagation();
                self.toggleDropdown($dropdown);
            });
            
            $trigger.on('keydown.pwcp-dropdown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    self.toggleDropdown($dropdown);
                } else if (e.key === 'Escape') {
                    self.closeDropdown($dropdown);
                }
            });
            
            $menu.find('.pwcp-select-option').off('click.pwcp-dropdown keydown.pwcp-dropdown');
            $menu.find('.pwcp-select-option').on('click.pwcp-dropdown', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var selectedValue = $(this).data('value');
                self.selectDropdownOption($dropdown, selectedValue, fieldKey);
            });
            
            $menu.find('.pwcp-select-option').on('keydown.pwcp-dropdown', function(e) {
                if (e.key === 'Home') {
                    e.preventDefault();
                    $menu.find('.pwcp-select-option').first().focus();
                    return;
                }
                if (e.key === 'End') {
                    e.preventDefault();
                    $menu.find('.pwcp-select-option').last().focus();
                    return;
                }
                
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    var selectedValue = $(this).data('value');
                    self.selectDropdownOption($dropdown, selectedValue, fieldKey);
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    $(this).next('.pwcp-select-option').focus();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    $(this).prev('.pwcp-select-option').focus();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    self.closeDropdown($dropdown);
                    $trigger.focus();
                }
            });
        });
        
        $(document).off('click.pwcp-dropdown-outside');
        $(document).on('click.pwcp-dropdown-outside', function(e) {
            if (!$(e.target).closest('.pwcp-select-container').length) {
                self.$container.find('.pwcp-select-container.active').each(function() {
                    self.closeDropdown($(this));
                });
            }
        });
    };

    /**
 * Initialize file uploads
 */
PWCPMaterialCalculator.prototype.initializeFileUploads = function() {
    var self = this;
    
    this.$container.find('.pwcp-file-input-container').each(function() {
        var $container = $(this);
        var $fileInput = $container.find('.pwcp-file-input');
        var $uploadArea = $container.find('.pwcp-file-upload-area');
        var $preview = $container.find('.pwcp-file-preview');
        var $errorDiv = $container.find('.pwcp-file-error');
        var $removeBtn = $container.find('.pwcp-file-remove-btn');
        
        if ($fileInput.length === 0) {
            return;
        }
        
        var maxSize = parseInt($fileInput.data('max-size'), 10) || 5;
        var maxSizeBytes = maxSize * 1024 * 1024;
        var fieldKey = $fileInput.data('field-key');
        
        // Click to upload
        $uploadArea.off('click.pwcp-file').on('click.pwcp-file', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $fileInput.trigger('click');
        });
        
        // File input change
        $fileInput.off('change.pwcp-file').on('change.pwcp-file', function() {
            handleFiles(this.files);
        });
        
        // Drag and drop
        $uploadArea.off('dragover.pwcp-file dragleave.pwcp-file drop.pwcp-file');
        
        $uploadArea.on('dragover.pwcp-file', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('pwcp-drag-over');
        });
        
        $uploadArea.on('dragleave.pwcp-file', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('pwcp-drag-over');
        });
        
        $uploadArea.on('drop.pwcp-file', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('pwcp-drag-over');
            
            var files = e.originalEvent.dataTransfer.files;
            if (files.length > 0) {
                $fileInput[0].files = files;
                handleFiles(files);
            }
        });
        
        // Remove file
        $removeBtn.off('click.pwcp-file').on('click.pwcp-file', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            $fileInput.val('');
            $uploadArea.show();
            $preview.hide();
            $errorDiv.hide();
            
            // Mark as interacted and update validation
            if (fieldKey) {
                self.userInteractedFields.add(fieldKey);
                delete self.fieldValues[fieldKey];
            }
            
            self.updateFieldValidation($fileInput);
            
            if (fieldKey && self.requiredFields.indexOf(fieldKey) !== -1) {
                self.updateNavigationState();
                setTimeout(function() {
                    self.updateAddToCartStatus();
                }, 50);
            }
        });
        
        function handleFiles(files) {
            $errorDiv.hide();
            
            if (files.length === 0) {
                $uploadArea.show();
                $preview.hide();
                
                if (fieldKey) {
                    delete self.fieldValues[fieldKey];
                }
                
                self.updateFieldValidation($fileInput);
                return;
            }
            
            var file = files[0];
            
            // Validate file size
            if (file.size > maxSizeBytes) {
                var errorMsg = (typeof pwcpFrontend !== 'undefined' && pwcpFrontend.labels.file_too_large) 
                    ? pwcpFrontend.labels.file_too_large 
                    : 'File size exceeds maximum allowed size of ' + maxSize + ' MB';
                showError(errorMsg);
                $fileInput.val('');
                return;
            }
            
            // Show preview
            $uploadArea.hide();
            $preview.show();
            $preview.find('.pwcp-file-preview-name').text(file.name);
            $preview.find('.pwcp-file-preview-size').text(formatFileSize(file.size));
            
            // Don't record a value yet. The field only becomes "complete" once the
            // upload finishes and returns the stored URL (see uploadFile's success
            // handler below). Recording file.name here let a quick "Add to cart"
            // capture the filename instead of the file's URL, leaving the merchant
            // with a name they could not open.
            if (fieldKey) {
                delete self.fieldValues[fieldKey];
            }
            $preview.removeClass('pwcp-file-uploaded').addClass('pwcp-file-uploading');
            $preview.find('.pwcp-file-preview-status').text(
                (typeof pwcpFrontend !== 'undefined' && pwcpFrontend.strings && pwcpFrontend.labels.file_uploading)
                    ? pwcpFrontend.labels.file_uploading : 'Uploading…'
            );
            self.updateFieldValidation($fileInput);
            self.updateNavigationState();
            self.updateAddToCartStatus();

            uploadFile(file);

            function uploadFile(uploadTarget) {
                if (typeof pwcpFrontend === 'undefined' || !pwcpFrontend.ajax_url) {
                    return;
                }

                var formData = new FormData();
                formData.append('action', 'pwcp_upload_file');
                formData.append('nonce', pwcpFrontend.nonce);
                formData.append('file', uploadTarget);

                $.ajax({
                    url: pwcpFrontend.ajax_url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response && response.success && response.data && response.data.url) {
                            $preview.removeClass('pwcp-file-uploading').addClass('pwcp-file-uploaded');
                            $preview.find('.pwcp-file-preview-status').text(
                                (typeof pwcpFrontend !== 'undefined' && pwcpFrontend.strings && pwcpFrontend.labels.file_uploaded)
                                    ? pwcpFrontend.labels.file_uploaded : 'Uploaded'
                            );
                            if (fieldKey) {
                                self.fieldValues[fieldKey] = response.data.url;
                                self.userInteractedFields.add(fieldKey);
                                self.updateFieldValidation($fileInput);
                                self.updateNavigationState();
                                self.updateAddToCartStatus();
                            }
                        } else {
                            var msg = (response && response.data && response.data.message)
                                ? response.data.message
                                : ((pwcpFrontend.strings && pwcpFrontend.labels.file_upload_error) ? pwcpFrontend.labels.file_upload_error : 'Error uploading file');
                            showError(msg);
                            $fileInput.val('');
                            $uploadArea.show();
                            $preview.hide();
                            if (fieldKey) {
                                delete self.fieldValues[fieldKey];
                            }
                            self.updateFieldValidation($fileInput);
                        }
                    },
                    error: function() {
                        var msg = (pwcpFrontend.strings && pwcpFrontend.labels.file_upload_error) ? pwcpFrontend.labels.file_upload_error : 'Error uploading file';
                        showError(msg);
                        $fileInput.val('');
                        $uploadArea.show();
                        $preview.hide();
                        if (fieldKey) {
                            delete self.fieldValues[fieldKey];
                        }
                        self.updateFieldValidation($fileInput);
                    }
                });
            }
            
            self.updateFieldValidation($fileInput);
            
            if (fieldKey && self.requiredFields.indexOf(fieldKey) !== -1) {
                self.updateNavigationState();
                setTimeout(function() {
                    self.updateAddToCartStatus();
                }, 50);
            }
        }
        
        function showError(message) {
            $errorDiv.find('.pwcp-file-error-text').text(message);
            $errorDiv.show();
            $uploadArea.show();
            $preview.hide();
        }
        
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            
            var k = 1024;
            var sizes = ['Bytes', 'KB', 'MB', 'GB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));
            
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }
    });
};

    /**
     * Toggle dropdown open/close
     */
    PWCPMaterialCalculator.prototype.toggleDropdown = function($dropdown) {
        var isActive = $dropdown.hasClass('active');
        
        this.$container.find('.pwcp-select-container.active').each(function() {
            if (this !== $dropdown[0]) {
                $(this).removeClass('active');
                $(this).find('.pwcp-select-dropdown').removeClass('active');
                $(this).find('.pwcp-select-trigger').attr('aria-expanded', 'false');
            }
        });
        
        if (isActive) {
            this.closeDropdown($dropdown);
        } else {
            this.openDropdown($dropdown);
        }
    };

    /**
     * Open dropdown
     */
    PWCPMaterialCalculator.prototype.openDropdown = function($dropdown) {
        $dropdown.addClass('active');
        $dropdown.find('.pwcp-select-dropdown').addClass('active');
        $dropdown.find('.pwcp-select-trigger').attr('aria-expanded', 'true');
    };

    /**
     * Close dropdown
     */
    PWCPMaterialCalculator.prototype.closeDropdown = function($dropdown) {
        $dropdown.removeClass('active');
        $dropdown.find('.pwcp-select-dropdown').removeClass('active');
        $dropdown.find('.pwcp-select-trigger').attr('aria-expanded', 'false');
    };

    /**
     * Select dropdown option
     */
   PWCPMaterialCalculator.prototype.selectDropdownOption = function($dropdown, value, fieldKey) {
    var $trigger       = $dropdown.find('.pwcp-select-trigger');
    var $hiddenInput   = $dropdown.find('.pwcp-select-hidden-input');
    var $menu          = $dropdown.find('.pwcp-select-dropdown');
    var $selectedOption= $menu.find('.pwcp-select-option[data-value="' + value + '"]');
    var $textSpan      = $trigger.find('.pwcp-select-text');
    var $display       = $trigger.find('.pwcp-select-display');

    // 1) Mark selected
    $dropdown.find('.pwcp-select-option').removeClass('selected');
    $selectedOption.addClass('selected');

    // 2) Get label text from DOM (preserves quotes like 3.5" x 2")
    var labelText = $selectedOption.find('.pwcp-option-label').text();
    $textSpan.text(labelText);         // <-- human label
    $trigger.removeClass('placeholder');

    // 3) Handle price badge
    var $existingPrice = $display.find('.pwcp-select-price');
    var $optionPrice   = $selectedOption.find('.pwcp-price-tag');

    if ($optionPrice.length > 0) {
        var priceText = $optionPrice.text();
        if ($existingPrice.length > 0) {
            $existingPrice.text(priceText).show();
        } else {
            var $newPrice = $('<span class="pwcp-select-price">' + priceText + '</span>');
            $display.append($newPrice);
        }
    } else if ($existingPrice.length > 0) {
        $existingPrice.hide();
    }

    // 4) Save numeric value (safe for math)
    $hiddenInput.val(value);

    // Price-grid sub-dropdown: row + col are combined by the matrix change
    // handler, so fire its change event and skip the single-field flow below.
    if ($hiddenInput.hasClass('pwcp-matrix-input')) {
        $hiddenInput.trigger('change');
        this.closeDropdown($dropdown);
        $trigger.focus();
        return;
    }

    if (fieldKey) {
        this.userInteractedFields.add(fieldKey);
    }

    // 5) Persist to state & validate
    this.saveDropdownFieldValue(fieldKey, value);
    this.updateFieldValidation($hiddenInput);

    // 6) Close & focus
    this.closeDropdown($dropdown);
    $trigger.focus();

    // 7) UI updates
    if (fieldKey && this.requiredFields.indexOf(fieldKey) !== -1) {
        this.updateNavigationState();
        setTimeout(() => { this.updateAddToCartStatus(); }, 50);
    }
    if (this.isLiveCalculation) {
        this.debouncedCalculate();
    }
};
    /**
     * Save dropdown field value
     */
    PWCPMaterialCalculator.prototype.saveDropdownFieldValue = function(fieldKey, value) {
        if (!fieldKey) {
            return;
        }
        
        this.fieldValues[fieldKey] = value;
        this.updateCompletedFieldsCount();
    };

    /**
     * Enable live calculation mode
     */
    PWCPMaterialCalculator.prototype.enableLiveCalculation = function() {
        var self = this;
        
        this.$form.off('input.pwcp-live change.pwcp-live');
        
        this.$form.on('input.pwcp-live change.pwcp-live', 'input, select', function(e) {
            var $field = $(e.target);
            var fieldKey = $field.data('field-key');
            
            if (fieldKey) {
                self.userInteractedFields.add(fieldKey);
            }
            
            self.handleFieldChange($field);
            self.debouncedCalculate();
        });
    };

    /**
     * Perform initial calculation
     */
    PWCPMaterialCalculator.prototype.performInitialCalculation = function() {
        var self = this;
        var hasDefaults = this.$form.find('input[value!=""], select option[selected]').length > 0;
        
        if (hasDefaults) {
            setTimeout(function() {
                self.performInstantCalculation();
            }, INITIAL_CALC_DELAY);
        } else {
            this.showReadyState();
        }
    };

    /**
     * Show ready state
     */
    PWCPMaterialCalculator.prototype.showReadyState = function() {
        this.showPriceNotReady();
    };

    /**
     * No price yet: a dash, or the "Add more options" words where the required-progress
     * line is hidden (inline, one-box calculators). Never $0.00, which reads as free.
     */
    PWCPMaterialCalculator.prototype.showPriceNotReady = function() {
        if (!this.$priceDisplay || !this.$priceDisplay.length) {
            return;
        }
        var asText = !!this.progressHidden;
        this.$priceDisplay
            .text(asText ? pwcpLabel('live_more', __('Add more options to see pricing', 'pricewise-calculator-pro')) : '\u2013')
            .addClass('pwcp-price-pending')
            .toggleClass('pwcp-price-pending--text', asText);
        this.renderBreakdown(null);
    };

    /**
     * Initialize progress tracking
     */
    PWCPMaterialCalculator.prototype.initializeProgressTracking = function() {
        this.$totalStepsSpan.text(this.totalSteps);
        
        if (this.totalRequiredFields === 0) {
            this.$progressFill.closest('.pwcp-progress-bar').hide();
            this.$progressTextContainer.hide();
        }
        
        this.updateProgress();
    };

    /**
     * Initialize WooCommerce integration
     */
    PWCPMaterialCalculator.prototype.initializeWooCommerceIntegration = function() {
        var self = this;
        
        if (this.$wooCommerceAddToCartBtn.length === 0) {
            this.$wooCommerceAddToCartBtn = this.findAddToCartButton();
        }
        
        this.$wooCommerceAddToCartBtn.off('click.pwcp');

        // Variable products: re-price when the customer changes the variation, so the
        // live total reflects the selected variation's price (used by add/base modes).
        if (this.$wooCommerceForm && this.$wooCommerceForm.length) {
            this.$wooCommerceForm.off('found_variation.pwcp reset_data.pwcp');
            this.$wooCommerceForm.on('found_variation.pwcp reset_data.pwcp', function() {
                if (self.isLiveCalculation) {
                    self.debouncedCalculate();
                }
            });
        }

        // A quantity discount (DiscountWise) changes the price per item, so ask again when
        // the quantity changes, once the server has said a discount plugin is listening.
        var qtyEvents = 'change.pwcpqty' + this.calculatorId + ' input.pwcpqty' + this.calculatorId;
        $(document).off(qtyEvents).on(qtyEvents, 'form.cart input.qty, input.qty.pwcp-qty-num', function() {
            if (self.followQuantity && self.isLiveCalculation) {
                self.debouncedCalculate();
            }
        });

        if (this.$wooCommerceAddToCartBtn.length) {
            this.$wooCommerceAddToCartBtn.on('click.pwcp', function(e) {
                if (!self.areAllRequiredFieldsCompleted()) {
                    e.preventDefault();
                    self.showError(pwcpLabel('must_complete_required', __('Please complete the required fields before adding to cart.', 'pricewise-calculator-pro')));
                    return false;
                }
                
                if (!self.lastCalculation || self.lastCalculation.price <= 0) {
                    e.preventDefault();
                    self.showError(pwcpLabel('must_complete_calculator', __('Please complete the calculator to get your price before adding to cart.', 'pricewise-calculator-pro')));
                    return false;
                }
                
                self.updateWooCommerceForm();
                return true;
            });
        }
        
        this.updateAddToCartStatus();
    };

    /**
     * Add an "Add to Quote" button to the calculator footer when the Quotly
     * plugin is active. It sends the configured product (with the server-checked
     * price) into Quotly's quote basket, separately from the WooCommerce cart.
     */
    PWCPMaterialCalculator.prototype.setupQuoteButton = function() {
        var self = this;

        if (typeof pwcpFrontend === 'undefined' || !pwcpFrontend.quotly_enabled) {
            return;
        }

        var $footer = this.$container.find('.pwcp-footer-section').first();
        if (!$footer.length || $footer.find('.pwcp-add-to-quote').length) {
            return;
        }

        var label = pwcpFrontend.add_to_quote_text || __('Add to Quote', 'pricewise-calculator-pro');
        var $row = $('<div class="pwcp-quote-action"></div>');
        var $btn = $('<button type="button" class="pwcp-add-to-quote"></button>').text(label);
        var $confirm = $('<div class="pwcp-quote-confirm" aria-live="polite"></div>');

        $row.append($btn).append($confirm);
        $footer.append($row);

        $btn.on('click.pwcp-quote', function(e) {
            e.preventDefault();
            self.addToQuote($btn, $confirm);
        });
    };

    /**
     * Send the current configuration to the Quotly basket via AJAX.
     */
    PWCPMaterialCalculator.prototype.addToQuote = function($btn, $confirm) {
        var self = this;

        if (!this.areAllRequiredFieldsCompleted()) {
            this.showError(__('Please complete the required fields before adding to a quote.', 'pricewise-calculator-pro'));
            return;
        }
        if (!this.lastCalculation || this.lastCalculation.price <= 0) {
            this.showError(__('Please complete the calculator to get your price first.', 'pricewise-calculator-pro'));
            return;
        }

        var qty = this.getQuantity();

        var originalText = $btn.text();
        $btn.prop('disabled', true).addClass('pwcp-quote-loading');
        $confirm.removeClass('pwcp-quote-error is-visible').empty();

        $.ajax({
            url: this.config.ajax_url,
            type: 'POST',
            data: {
                action: 'pwcp_add_to_quote',
                calculator_id: this.calculatorId,
                product_id: this.productId,
                variation_id: this.getSelectedVariationId(),
                quantity: qty,
                pwcp_field_values: JSON.stringify(this.fieldValues),
                pwcp_nonce: this.config.nonce
            },
            timeout: AJAX_TIMEOUT,
            success: function(response) {
                if (response && response.success && response.data) {
                    var msg = response.data.message || __('Added to your quote.', 'pricewise-calculator-pro');
                    $confirm.empty().append($('<span></span>').text(msg));
                    if (response.data.basket_url) {
                        var $link = $('<a class="pwcp-quote-link"></a>')
                            .attr('href', response.data.basket_url)
                            .text(__('View quote', 'pricewise-calculator-pro'));
                        $confirm.append(document.createTextNode(' ')).append($link);
                    }
                    $confirm.addClass('is-visible');
                } else {
                    var emsg = (response && response.data && response.data.message)
                        ? response.data.message
                        : __('Could not add this to your quote.', 'pricewise-calculator-pro');
                    $confirm.text(emsg).addClass('pwcp-quote-error is-visible');
                }
            },
            error: function() {
                $confirm.text(__('Could not add this to your quote. Please try again.', 'pricewise-calculator-pro'))
                    .addClass('pwcp-quote-error is-visible');
            },
            complete: function() {
                $btn.prop('disabled', false).removeClass('pwcp-quote-loading').text(originalText);
            }
        });
    };

    /**
     * Update WooCommerce form with calculation data
     */
    PWCPMaterialCalculator.prototype.updateWooCommerceForm = function() {
        if (!this.lastCalculation) {
            return;
        }
        
        this.updateOrCreateHiddenField('pwcp_calculated_price', this.lastCalculation.price);
        this.updateOrCreateHiddenField('pwcp_calculator_id', this.calculatorId);
        this.updateOrCreateHiddenField('pwcp_field_values', JSON.stringify(this.fieldValues));
        this.updateOrCreateHiddenField('pwcp_nonce', this.config.nonce);
    };

    /**
     * Update or create hidden form field
     */
    PWCPMaterialCalculator.prototype.updateOrCreateHiddenField = function(name, value) {
        var $field = this.$wooCommerceForm.find('input[name="' + name + '"]');
        
        if ($field.length === 0) {
            $field = $('#' + name + '_input');
        }
        
        if ($field.length === 0) {
            $field = $('<input type="hidden" name="' + name + '" />');
            this.$wooCommerceForm.append($field);
        }
        
        $field.val(value);
    };

    /**
     * Check if all required fields are completed
     */
    PWCPMaterialCalculator.prototype.areAllRequiredFieldsCompleted = function() {
        var self = this;
        
        if (this.addToCartRequirement === 'disabled') {
            return true;
        }
        
        if (this.addToCartRequirement === 'all_required') {
            var completedRequiredCount = 0;
            
            this.requiredFields.forEach(function(fieldKey) {
                var value = self.fieldValues[fieldKey];
                var hasInteracted = self.userInteractedFields.has(fieldKey);
                var isCompleted = false;
                
                var $field = self.$form.find('[data-field-key="' + fieldKey + '"]').first();
                var fieldType = $field.attr('type');
                
          if (fieldType === 'range' || $field.hasClass('pwcp-modern-slider')) {
    isCompleted = hasInteracted && value !== undefined;
} else if (fieldType === 'file') { 
    isCompleted = hasInteracted && value !== undefined && value !== '';
} else if (fieldType === 'radio') {
    var radioName = $field.attr('name');
    isCompleted = self.$form.find('input[name="' + radioName + '"]:checked').length > 0;
} else if (fieldType === 'checkbox') {
                    var checkboxName = $field.attr('name');
                    isCompleted = self.$form.find('input[name="' + checkboxName + '"]:checked').length > 0;
                } else if ($field.hasClass('pwcp-select-hidden-input')) {
                    isCompleted = hasInteracted && value !== undefined && value !== '' && value !== null;
                } else {
                    isCompleted = hasInteracted && value !== undefined && value !== '' && value !== null;
                    
                    if (Array.isArray(value)) {
                        isCompleted = hasInteracted && value.length > 0;
                    }
                    if (isCompleted && !self.numberInRange($field, value)) {
                        isCompleted = false;
                    }
                }
                
                if (isCompleted) {
                    completedRequiredCount++;
                }
            });
            
            return completedRequiredCount === this.totalRequiredFields;
        }
        
        if (this.addToCartRequirement === 'all_fields') {
            var completedAllCount = 0;
            
            this.allFields.forEach(function(fieldKey) {
                var value = self.fieldValues[fieldKey];
                var hasInteracted = self.userInteractedFields.has(fieldKey);
                
                if (hasInteracted && value !== undefined && value !== '' && value !== null) {
                    if (Array.isArray(value)) {
                        if (value.length > 0) { completedAllCount++; }
                    } else {
                        completedAllCount++;
                    }
                }
            });
            
            return completedAllCount === this.totalFields;
        }
        
        if (this.addToCartRequirement.indexOf('at_least_') === 0) {
            var requiredN = parseInt(this.addToCartRequirement.split('_').pop(), 10);
            var actualRequired = Math.min(requiredN, this.totalFields);
            var completedFirstN = 0;
            
            var orderedFields = [];
            this.$fieldSteps.each(function() {
                $(this).find('[data-field-key]').each(function() {
                    var key = $(this).data('field-key');
                    if (key && orderedFields.indexOf(key) === -1) {
                        orderedFields.push(key);
                    }
                });
            });
            
            for (var i = 0; i < Math.min(actualRequired, orderedFields.length); i++) {
                var fieldKey = orderedFields[i];
                var value = self.fieldValues[fieldKey];
                var hasInteracted = self.userInteractedFields.has(fieldKey);
                
                if (hasInteracted && value !== undefined && value !== '' && value !== null) {
                    if (Array.isArray(value)) {
                        if (value.length > 0) { completedFirstN++; }
                    } else {
                        completedFirstN++;
                    }
                }
            }
            
            return completedFirstN >= actualRequired;
        }
        
        return false;
    };

    /**
     * Update Add to Cart button status
     */
    PWCPMaterialCalculator.prototype.updateAddToCartStatus = function() {
        if (this.addToCartRequirement === 'disabled') {
            this.enableWooCommerceAddToCart();
            this.addToCartEnabled = true;
            return;
        }
        
        if (this.addToCartRequirement === 'all_required' && this.totalRequiredFields === 0) {
            this.enableWooCommerceAddToCart();
            this.addToCartEnabled = true;
            return;
        }
        
        if (!this.lastCalculation || this.lastCalculation.price <= 0) {
            this.disableWooCommerceAddToCart();
            this.addToCartEnabled = false;
            return;
        }
        
        var shouldEnable = this.areAllRequiredFieldsCompleted();
        
        if (shouldEnable !== this.addToCartEnabled) {
            if (shouldEnable) {
                this.enableWooCommerceAddToCart();
                this.addToCartEnabled = true;
            } else {
                this.disableWooCommerceAddToCart();
                this.addToCartEnabled = false;
            }
        }
    };

    /**
     * One required box filled? It needs a number inside the box's own min and max.
     * The live price, the "x of y required fields complete" line and the price gate
     * all use this one rule.
     */
    PWCPMaterialCalculator.prototype.isRequiredFieldFilled = function(fieldKey) {
        var value = this.fieldValues[fieldKey];
        if (!this.userInteractedFields.has(fieldKey) || value === undefined || value === null) {
            return false;
        }
        if (Array.isArray(value)) {
            return value.length > 0;
        }
        if (typeof value === 'string' && $.trim(value) === '') {
            return false;
        }
        return this.numberInRange(this.$form.find('input.pwcp-number-input[data-field-key="' + fieldKey + '"]').first(), value);
    };

    /**
     * Check if required fields are complete
     */
    PWCPMaterialCalculator.prototype.areRequiredFieldsComplete = function() {
        var self = this;
        return this.requiredFields.every(function(fieldKey) {
            return self.isRequiredFieldFilled(fieldKey);
        });
    };

    /**
     * Enable WooCommerce Add to Cart button
     */
PWCPMaterialCalculator.prototype.enableWooCommerceAddToCart = function() {
    if (this.$wooCommerceAddToCartBtn.length === 0) {
        return;
    }
    
    this.$wooCommerceAddToCartBtn.prop('disabled', false).removeClass('pwcp-disabled');
    
    // Remove both types of tooltips
    this.$wooCommerceAddToCartBtn.removeAttr('title');
    this.removeCustomTooltip();
};

    /**
     * Remove custom tooltip
     */
    PWCPMaterialCalculator.prototype.removeCustomTooltip = function() {
        this.$wooCommerceAddToCartBtn.find('.pwcp-custom-tooltip').remove();
        $('.pwcp-custom-tooltip').remove();
        this.$wooCommerceAddToCartBtn.off('mouseenter.pwcp-tooltip mouseleave.pwcp-tooltip');
    };

    /**
     * Disable WooCommerce Add to Cart button
     */
PWCPMaterialCalculator.prototype.disableWooCommerceAddToCart = function() {
    if (this.$wooCommerceAddToCartBtn.length === 0) {
        return;
    }
    
    this.$wooCommerceAddToCartBtn.prop('disabled', true).addClass('pwcp-disabled');
    
    // Check if we're in a quick view modal
    var isQuickView = this.$wooCommerceAddToCartBtn.closest('.mfp-wrap, .pp_woocommerce, [class*="quick-view"], .yith-quick-view, .elementor-popup-modal').length > 0;
    
    if (isQuickView) {
        // In quick view: use simple title attribute (works perfectly)
        var tooltipMessage = this.getTooltipMessage();
        this.$wooCommerceAddToCartBtn.attr('title', tooltipMessage);
    } else {
        // Native title only. The big custom bubble overlapped the footer text and just
        // repeated what the footer already shows ("X of N required fields complete"), so
        // we don't pop it - the greyed-out button already signals it's not ready.
        this.$wooCommerceAddToCartBtn.attr('title', this.getTooltipMessage());
    }
};

    /**
     * Create custom tooltip for disabled button
     */
    PWCPMaterialCalculator.prototype.createCustomTooltip = function() {
        var self = this;
        
        $('.pwcp-custom-tooltip').remove();
        
        var tooltipMessage = this.getTooltipMessage();
        
        var $tooltip = $('<div class="pwcp-custom-tooltip" role="tooltip"></div>').text(tooltipMessage);
        var $arrow = $('<div class="pwcp-tooltip-arrow" aria-hidden="true"></div>');
        
        $tooltip.append($arrow);
        this.$wooCommerceAddToCartBtn.append($tooltip);
        
        this.$wooCommerceAddToCartBtn.off('mouseenter.pwcp-tooltip mouseleave.pwcp-tooltip');
        
        this.$wooCommerceAddToCartBtn.on('mouseenter.pwcp-tooltip', function() {
            if ($(this).prop('disabled')) {
                $tooltip.addClass('is-visible');
            }
        });
        
        this.$wooCommerceAddToCartBtn.on('mouseleave.pwcp-tooltip', function() {
            $tooltip.removeClass('is-visible');
        });
    };

    /**
     * Get tooltip message based on completion status
     */
    PWCPMaterialCalculator.prototype.getTooltipMessage = function() {
        var requirement = this.addToCartRequirement;
        var completedRequired = 0;
        var completedAll = 0;
        var self = this;
        
        this.requiredFields.forEach(function(fieldKey) {
            var value = self.fieldValues[fieldKey];
            var hasInteracted = self.userInteractedFields.has(fieldKey);
            
            if (hasInteracted && value !== undefined && value !== '' && value !== null) {
                if (Array.isArray(value)) {
                    if (value.length > 0) { completedRequired++; }
                } else {
                    completedRequired++;
                }
            }
        });
        
        this.allFields.forEach(function(fieldKey) {
            var value = self.fieldValues[fieldKey];
            var hasInteracted = self.userInteractedFields.has(fieldKey);
            
            if (hasInteracted && value !== undefined && value !== '' && value !== null) {
                if (Array.isArray(value)) {
                    if (value.length > 0) { completedAll++; }
                } else {
                    completedAll++;
                }
            }
        });
        
        switch (requirement) {
            case 'disabled':
                return __('Add to Cart is always enabled', 'pricewise-calculator-pro');
                
            case 'all_required':
                if (completedRequired === this.totalRequiredFields) {
                    return __('All required fields complete', 'pricewise-calculator-pro');
                } else if (this.totalRequiredFields === 1) {
                    return __('Complete the required field to enable this', 'pricewise-calculator-pro');
                } else {
                    return sprintf(__('Complete all %d required fields to enable this', 'pricewise-calculator-pro'), this.totalRequiredFields);
                }
                
            case 'all_fields':
                if (completedAll === this.totalFields) {
                    return __('All fields complete', 'pricewise-calculator-pro');
                } else if (this.totalFields === 1) {
                    return __('Complete the field to enable this', 'pricewise-calculator-pro');
                } else {
                    return sprintf(__('Complete all %d fields to enable this', 'pricewise-calculator-pro'), this.totalFields);
                }
                
            case 'at_least_1':
            case 'at_least_2':
            case 'at_least_3':
            case 'at_least_4':
                var requiredN = parseInt(requirement.split('_').pop(), 10);
                var actualRequired = Math.min(requiredN, this.totalFields);
                
                var orderedFields = [];
                this.$fieldSteps.each(function() {
                    $(this).find('[data-field-key]').each(function() {
                        var key = $(this).data('field-key');
                        if (key && orderedFields.indexOf(key) === -1) {
                            orderedFields.push(key);
                        }
                    });
                });
                
                var completedFirstN = 0;
                for (var i = 0; i < Math.min(actualRequired, orderedFields.length); i++) {
                    var fieldKey = orderedFields[i];
                    var value = self.fieldValues[fieldKey];
                    var hasInteracted = self.userInteractedFields.has(fieldKey);
                    
                    if (hasInteracted && value !== undefined && value !== '' && value !== null) {
                        if (Array.isArray(value)) {
                            if (value.length > 0) { completedFirstN++; }
                        } else {
                            completedFirstN++;
                        }
                    }
                }
                
                if (completedFirstN >= actualRequired) {
                    return actualRequired === 1 ? 
                        sprintf(_n('First %d field complete', 'First %d fields complete', actualRequired, 'pricewise-calculator-pro'), actualRequired) : 
                        sprintf(_n('First %d field complete', 'First %d fields complete', actualRequired, 'pricewise-calculator-pro'), actualRequired);
                } else if (actualRequired === 1) {
                    return __('Complete the first field to enable this', 'pricewise-calculator-pro');
                } else {
                    return sprintf(__('Complete first %d fields to enable this', 'pricewise-calculator-pro'), actualRequired);
                }
                
            default:
                return __('Please complete the required fields before adding to cart.', 'pricewise-calculator-pro');
        }
    };

    /**
     * Get calculator configuration
     */
    PWCPMaterialCalculator.prototype.getCalculatorConfig = function() {
        var configScript = document.getElementById('pwcp-calculator-config-' + this.calculatorId);
        if (configScript) {
            try {
                return JSON.parse(configScript.textContent.trim());
            } catch (e) {
                return this.getDefaultConfig();
            }
        }
        
        return this.getDefaultConfig();
    };

    /**
     * Get default configuration
     */
    PWCPMaterialCalculator.prototype.getDefaultConfig = function() {
        return {
            calculator_id: this.calculatorId,
            product_id: this.productId,
            formula: '',
            base_price: 0,
            currency_symbol: '$',
            currency_position: 'left',
            decimal_separator: '.',
            thousand_separator: ',',
            decimal_places: 2,
            show_result_immediately: this.isLiveCalculation,
            multi_step: true,
            total_steps: this.totalSteps,
            ajax_url: (typeof pwcpFrontend !== 'undefined') ? pwcpFrontend.ajax_url : '/wp-admin/admin-ajax.php',
            nonce: (typeof pwcpFrontend !== 'undefined') ? pwcpFrontend.nonce : ''
        };
    };

    /**
     * Bind events
     */
    /**
     * Show a live readout value with a smooth slide on first appearance, and a
     * slide-up when it's cleared. Updating an already-visible readout just swaps
     * the text, so live edits don't re-animate. An empty string hides it.
     */
    PWCPMaterialCalculator.prototype.setLiveReadout = function($readout, text) {
        if (!$readout || !$readout.length) { return; }
        if (text) {
            var wasEmpty = ($readout.text() === '');
            $readout.text(text);
            if (wasEmpty) { $readout.stop(true, true).hide().slideDown(200); }
        } else if ($readout.text() !== '') {
            $readout.stop(true, true).slideUp(160, function() { jQuery(this).text(''); });
        }
    };

    /**
     * Gather a measurement field's sub-inputs (Width/Length/Height) into one
     * { w, l, h } value under its key, and refresh the live "= 6.0 m²" readout.
     * Only the raw numbers are stored; the server does the area/volume math.
     */
    PWCPMaterialCalculator.prototype.updateMeasurementValue = function(key) {
        var $container = this.$form.find('.pwcp-measure-container[data-measure-key="' + key + '"]').first();
        if (!$container.length) {
            return;
        }
        var mode = $container.attr('data-measure-mode') || 'area';
        var unit = $container.attr('data-measure-unit') || '';
        var dims = {};
        var anyFilled = false;
        $container.find('.pwcp-measure-input').each(function() {
            var part = $(this).attr('data-measure-part');
            var raw = parseFloat($(this).val());
            var v = (isNaN(raw) || raw < 0) ? 0 : raw;
            if (part) { dims[part] = v; }
            if ($(this).val() !== '' && !isNaN(raw)) { anyFilled = true; }
        });

        if (anyFilled) {
            this.fieldValues[key] = dims;
        } else {
            delete this.fieldValues[key];
        }

        var w = dims.w || 0, l = dims.l || 0, h = dims.h || 0, qty = 0;
        if (mode === 'linear') { qty = l; }
        else if (mode === 'volume') { qty = w * l * h; }
        else if (mode === 'weight') { qty = w; }
        else { qty = w * l; }

        // Mirror the server's billed size: add waste %, then round up to whole units.
        if (qty > 0) {
            var waste = parseFloat($container.attr('data-measure-waste')) || 0;
            var roundTo = parseFloat($container.attr('data-measure-round')) || 0;
            if (waste > 0) { qty = qty * (1 + (waste / 100)); }
            if (roundTo > 0) { qty = Math.ceil(qty / roundTo) * roundTo; }
        }

        var $readout = $container.find('[data-measure-readout="' + key + '"]').first();
        this.setLiveReadout($readout, qty > 0 ? ('= ' + (Math.round(qty * 100) / 100) + (unit ? ' ' + unit : '')) : '');
    };

    /**
     * Post-change housekeeping for the "complex" field types (measurement,
     * price-grid, date) whose value lives in sub-inputs instead of one
     * [data-field-key] control. Normal fields get this through handleFieldChange();
     * these three handlers bypass it. Without this, a *required* field of these
     * types never counts as complete: the progress meter sticks at "0 of N" and
     * the Add to cart button stays disabled even after the shopper fills it in.
     * (Pricing still works because getAllFieldValues reads the DOM directly, which
     * is what hid this bug.)
     *
     * @param {string} key    The field key.
     * @param {jQuery} $input The sub-input that changed.
     */
    PWCPMaterialCalculator.prototype.markComplexFieldChanged = function(key, $input) {
        this.updateCompletedFieldsCount();

        var hasValue = this.fieldValues[key] !== undefined &&
                       this.fieldValues[key] !== null &&
                       this.fieldValues[key] !== '';
        var $container = $input.closest('.pwcp-field-container');
        var $validationMessage = $container.find('.pwcp-validation-message');
        if (hasValue) {
            $container.removeClass('pwcp-error');
            delete this.validationErrors[key];
        } else {
            $container.addClass('pwcp-error');
            this.validationErrors[key] = pwcpFrontend.labels.field_required;
        }
        $validationMessage.removeClass('show');

        if (this.requiredFields.indexOf(key) !== -1) {
            this.updateNavigationState();
            var self = this;
            setTimeout(function() { self.updateAddToCartStatus(); }, UPDATE_DELAY_SHORT);
        }
    };

    /**
     * Gather a price-grid field's two dropdowns (row + column) into one { row, col }
     * value and show the matched cell price as a live readout. The authoritative price
     * is still recomputed by the server; this readout is only a hint.
     */
    PWCPMaterialCalculator.prototype.updateMatrixValue = function(key) {
        var $container = this.$form.find('.pwcp-matrix-container[data-matrix-key="' + key + '"]').first();
        if (!$container.length) {
            return;
        }
        var row = $container.find('.pwcp-matrix-row').val() || '';
        var col = $container.find('.pwcp-matrix-col').val() || '';

        if (row !== '' && col !== '') {
            this.fieldValues[key] = { row: row, col: col };
        } else {
            delete this.fieldValues[key];
        }

        var $readout = $container.find('[data-matrix-readout="' + key + '"]').first();
        var price = null;
        if (row !== '' && col !== '') {
            try {
                var map = JSON.parse($container.attr('data-matrix-prices') || '{}');
                if (map && map[row] && map[row][col] !== undefined) {
                    price = parseFloat(map[row][col]);
                }
            } catch (e) {}
        }
        this.setLiveReadout($readout, (price !== null && !isNaN(price) && price > 0) ? ('= ' + this.formatPriceAmount(price)) : '');
    };

    /**
     * Gather a date / booking field's value. Single date -> the date string; a date
     * range -> { from, to } plus a live "= 3 night(s)" readout. The server works out
     * the real night/day count and price.
     */
    PWCPMaterialCalculator.prototype.updateDateValue = function(key) {
        var $c = this.$form.find('.pwcp-date-container[data-date-key="' + key + '"]').first();
        if (!$c.length) {
            return;
        }
        var mode = $c.attr('data-date-mode') || 'single';

        if (mode === 'range') {
            var from = $c.find('.pwcp-date-input[data-date-part="from"]').val() || '';
            var to = $c.find('.pwcp-date-input[data-date-part="to"]').val() || '';

            if (from && to) {
                this.fieldValues[key] = { from: from, to: to };
            } else {
                delete this.fieldValues[key];
            }

            var $readout = $c.find('[data-date-readout="' + key + '"]').first();
            var nights = 0;
            if (from && to) {
                var d1 = new Date(from), d2 = new Date(to);
                nights = Math.round((d2 - d1) / 86400000);
            }
            var dtext = '';
            if (nights > 0) {
                var unit = $c.attr('data-date-unit') || 'nights';
                var count = (unit === 'days') ? nights + 1 : nights;
                var label = (unit === 'days') ? __('day(s)', 'pricewise-calculator-pro') : __('night(s)', 'pricewise-calculator-pro');
                dtext = '= ' + count + ' ' + label;
            }
            this.setLiveReadout($readout, dtext);
        } else {
            var v = $c.find('.pwcp-date-input[data-date-part="single"]').val() || '';
            if (v) {
                this.fieldValues[key] = v;
            } else {
                delete this.fieldValues[key];
            }
        }
    };

    PWCPMaterialCalculator.prototype.bindEvents = function() {
        var self = this;
        
        this.$form.off('submit.pwcp input.pwcp change.pwcp keydown.pwcp blur.pwcp');
        this.$nextBtn.off('click.pwcp');
        this.$prevBtn.off('click.pwcp');
        
        this.$form.on('submit.pwcp', function(e) {
            e.preventDefault();
            self.handleFormSubmission();
        });
        
        this.$nextBtn.on('click.pwcp', function(e) {
            e.preventDefault();
            self.nextStep();
        });
        
        this.$prevBtn.on('click.pwcp', function(e) {
            e.preventDefault();
            self.prevStep();
        });
        
        this.$form.on('input.pwcp', 'input[type="number"]', function(e) {
            var $input = $(this);
            var max = parseFloat($input.attr('max'));
            var value = parseFloat($input.val());
            
            // Not the minimum here: it is still being typed, and pulling a 5 up to a
            // minimum of 10 turned 50 into 100. The blur handler below applies it.
            if (!isNaN(max) && value > max) {
                $input.val(max);
            }
        });
        
        this.$form.on('blur.pwcp', 'input[type="number"]', function(e) {
            var $input = $(this);
            var min = parseFloat($input.attr('min'));
            var max = parseFloat($input.attr('max'));
            var value = parseFloat($input.val());
            
            if (!isNaN(value)) {
                if (!isNaN(min) && value < min) {
                    $input.val(min);
                }
                if (!isNaN(max) && value > max) {
                    $input.val(max);
                }
            } else if (!isNaN(min)) {
                $input.val(min);
            }
        });
        
        this.$form.on('input.pwcp change.pwcp', 'input, select', function(e) {
            var $field = $(e.target);
            var fieldKey = $field.data('field-key');
            
            if (fieldKey) {
                self.userInteractedFields.add(fieldKey);
            }
            
            self.handleFieldChange($field);
            
            if (fieldKey && self.requiredFields.indexOf(fieldKey) !== -1) {
                self.updateNavigationState();
            }
            
            if (self.isLiveCalculation) {
                self.debouncedCalculate();
            }
        });

        // Measurement fields: sub-inputs carry data-measure-key, so roll them into
        // one { w, l, h } value, refresh the readout, then recalc.
        this.$form.on('input.pwcp change.pwcp', '.pwcp-measure-input', function(e) {
            var key = $(e.target).attr('data-measure-key');
            if (!key) { return; }
            self.userInteractedFields.add(key);
            self.updateMeasurementValue(key);
            self.markComplexFieldChanged(key, $(e.target));
            if (self.isLiveCalculation) {
                self.debouncedCalculate();
            }
        });

        // Price-grid fields: the two dropdowns carry data-matrix-key; roll them into
        // one { row, col } value, refresh the readout, then recalc.
        this.$form.on('input.pwcp change.pwcp', '.pwcp-matrix-input', function(e) {
            var key = $(e.target).attr('data-matrix-key');
            if (!key) { return; }
            self.userInteractedFields.add(key);
            self.updateMatrixValue(key);
            self.markComplexFieldChanged(key, $(e.target));
            if (self.isLiveCalculation) {
                self.debouncedCalculate();
            }
        });

        // Date / booking fields: inputs carry data-date-key; gather into the single
        // date or { from, to } range, refresh the readout, then recalc.
        this.$form.on('input.pwcp change.pwcp', '.pwcp-date-input', function(e) {
            var key = $(e.target).attr('data-date-key');
            if (!key) { return; }
            self.userInteractedFields.add(key);
            self.updateDateValue(key);
            self.markComplexFieldChanged(key, $(e.target));
            if (self.isLiveCalculation) {
                self.debouncedCalculate();
            }
        });

        this.$form.on('keydown.pwcp', function(e) {
            // Enter in a text box writes a new line, it does not move the calculator on.
            if (e.target && e.target.tagName === 'TEXTAREA') {
                return;
            }
            // With every field on screen (all in one card, or inline) there is no next step.
            // Stepping used to hide the field the shopper had just filled, and the slide
            // swallowed the price for the last digit typed. Enter works the price out now.
            if (self.displayStyle === 'all' || self.displayStyle === 'inline') {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    clearTimeout(self.calculateTimeout);
                    self.performInstantCalculation(self.isLiveCalculation);
                }
                return;
            }
            if (self.config && self.config.multi_step === true) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    self.nextStep();
                } else if (e.key === 'Escape') {
                    self.prevStep();
                }
            }
        });
    };

   /**
 * Initialize sliders
 */
PWCPMaterialCalculator.prototype.initializeSliders = function() {
    var self = this;
    
    this.$container.find('.pwcp-modern-slider').each(function(index, slider) {
        var $slider = $(slider);
        var $track = $slider.siblings('.pwcp-slider-track');
        var $valueDisplay = $slider.closest('.pwcp-slider-container').find('.pwcp-slider-value');
        var unit = $slider.data('unit') || '';
        var fieldKey = $slider.data('field-key');
        var isRequired = $slider.prop('required') || $slider.attr('required') === 'required';
        
        self.updateSliderTrack($slider, $track);
        self.updateSliderValue($slider, $valueDisplay, unit);
        self.saveCurrentFieldValue($slider);
        
        $slider.off('input.pwcp change.pwcp touchstart.pwcp touchmove.pwcp touchend.pwcp mousedown.pwcp');
        
        $slider.on('mousedown.pwcp touchstart.pwcp', function() {
            if (fieldKey) {
                self.userInteractedFields.add(fieldKey);
            }
        });
        
        $slider.on('input.pwcp', function() {
            if (fieldKey) {
                self.userInteractedFields.add(fieldKey);
            }
            
            self.updateSliderTrack($slider, $track);
            self.updateSliderValue($slider, $valueDisplay, unit);
            self.saveCurrentFieldValue($slider);
            self.updateFieldValidation($slider);
            
            if (fieldKey && self.requiredFields.indexOf(fieldKey) !== -1) {
                setTimeout(function() {
                    self.updateAddToCartStatus();
                }, UPDATE_DELAY_IMMEDIATE);
            }
            
            if (self.isLiveCalculation) {
                self.debouncedCalculate();
            }
        });
        
        $slider.on('change.pwcp', function() {
            if (fieldKey) {
                self.userInteractedFields.add(fieldKey);
            }
            
            self.updateFieldValidation($slider);
            self.saveCurrentFieldValue($slider);
            
            if (fieldKey && self.requiredFields.indexOf(fieldKey) !== -1) {
                self.updateNavigationState();
                setTimeout(function() {
                    self.updateAddToCartStatus();
                }, UPDATE_DELAY_IMMEDIATE);
            }
            
            if (self.isLiveCalculation) {
                self.debouncedCalculate();
            }
        });
    });
};

/**
 * Validate and mark required fields with default values as complete
 */
PWCPMaterialCalculator.prototype.validateDefaultRequiredFields = function() {
    var self = this;
    
    this.requiredFields.forEach(function(fieldKey) {
        var $field = self.$form.find('[data-field-key="' + fieldKey + '"]').first();
        
        if ($field.length === 0) {
            return;
        }
        
        var fieldType = $field.attr('type');
        var currentValue = null;
        
        if (fieldType === 'range' || $field.hasClass('pwcp-modern-slider')) {
            return;
        }
        
        if (fieldType === 'radio') {
            var radioName = $field.attr('name');
            currentValue = self.$form.find('input[name="' + radioName + '"]:checked').val();
        } else if (fieldType === 'checkbox') {
            var checkboxName = $field.attr('name');
            var $checked = self.$form.find('input[name="' + checkboxName + '"]:checked');
            currentValue = $checked.length > 0 ? 'checked' : null;
        } else {
            currentValue = $field.val();
        }
        
        if (currentValue && currentValue !== '' && currentValue !== null) {
            self.userInteractedFields.add(fieldKey);
            
            if (fieldType === 'checkbox') {
                self.fieldValues[fieldKey] = [];
                self.$form.find('input[name="' + $field.attr('name') + '"]:checked').each(function() {
                    self.fieldValues[fieldKey].push($(this).val());
                });
            } else {
                self.fieldValues[fieldKey] = currentValue;
            }
        }
    });
    
    this.updateCompletedFieldsCount();
    this.updateAddToCartStatus();
};


/**
 * Update field validation
 */
PWCPMaterialCalculator.prototype.updateFieldValidation = function($field) {
    var $container = $field.closest('.pwcp-field-container');
    var $validationMessage = $container.find('.pwcp-validation-message');
    var fieldKey = $field.data('field-key');
    var isRequired = $field.prop('required');
    
    if (!isRequired) {
        $container.removeClass('pwcp-error');
        $validationMessage.removeClass('show');
        delete this.validationErrors[fieldKey];
        return;
    }
    
    // Check if field has value
    var hasValue = false;

    if ($field.attr('type') === 'radio') {
        var $radioGroup = this.$form.find('input[name="' + $field.attr('name') + '"]');
        hasValue = $radioGroup.is(':checked');
    } else if ($field.attr('type') === 'checkbox') {
        var $checkboxGroup = this.$form.find('input[name="' + $field.attr('name') + '"]');
        hasValue = $checkboxGroup.is(':checked');
    } else if ($field.attr('type') === 'file') {
        hasValue = $field[0].files && $field[0].files.length > 0;
    } else if ($field.attr('type') === 'range') {
        hasValue = this.userInteractedFields.has(fieldKey);
    } else if ($field.hasClass('pwcp-select-hidden-input')) {
        hasValue = this.userInteractedFields.has(fieldKey) && $field.val() && $field.val().trim() !== '';
    } else {
        hasValue = $field.val() && $field.val().trim() !== '';
    }
    if (hasValue && !this.numberInRange($field, $field.val())) {
        hasValue = false;
    }
    
    // We don't pop the "we need this" prompt - the required asterisk, the footer
    // progress count and the disabled button already say it, and a red box next to an
    // untouched field reads as a false error. We only track the error state (used to
    // gate add-to-cart) and keep the message hidden.
    if (hasValue) {
        $container.removeClass('pwcp-error');
        delete this.validationErrors[fieldKey];
    } else {
        $container.addClass('pwcp-error');
        this.validationErrors[fieldKey] = pwcpFrontend.labels.field_required;
    }
    $validationMessage.removeClass('show');
};

    /**
     * Update slider track
     */
    PWCPMaterialCalculator.prototype.updateSliderTrack = function($slider, $track) {
        if (!$track.length) {
            return;
        }
        
        var min = parseFloat($slider.attr('min'));
        var max = parseFloat($slider.attr('max'));
        var val = parseFloat($slider.val());
        var percentage = ((val - min) / (max - min)) * 100;
        
        $track.css('width', percentage + '%');
    };

    /**
     * Update slider value display
     */
    PWCPMaterialCalculator.prototype.updateSliderValue = function($slider, $valueDisplay, unit) {
        if (!$valueDisplay.length) {
            return;
        }
        
        var value = parseInt($slider.val(), 10);
        var formattedValue = value.toLocaleString();
        
        $valueDisplay.text(formattedValue);
    };

    /**
     * Initialize multi-step
     */
    PWCPMaterialCalculator.prototype.initializeMultiStep = function() {
        // In all-in-one / inline / single-field, every field is shown from the
        // server, so don't hide them here (that caused a flash on load).
        var allAtOnce = (this.displayStyle === 'all' || this.displayStyle === 'inline' || this.totalSteps <= 1);

        if (!allAtOnce) {
            this.$fieldSteps.hide();
            if (this.$fieldSteps.length > 0) {
                this.$fieldSteps.first().show();
            }
        }

        this.updateNavigationState();
        this.updateProgress();
    };

    /**
     * Apply the chosen display style.
     * - "all" (all-in-one) shows every field at once and removes the PREV/NEXT chrome.
     * - A single-field calculator always drops the step chrome, whatever the style.
     * Fields hidden by a show/hide rule stay hidden (via the .pwcp-cond-hidden class).
     */
    PWCPMaterialCalculator.prototype.applyDisplayMode = function() {
        var allInOne = (this.displayStyle === 'all');
        var inline = (this.displayStyle === 'inline');
        var singleField = (this.totalSteps <= 1);

        if (allInOne || inline || singleField) {
            // Show every step (conditional ones stay hidden by CSS), drop the step nav.
            this.$fieldSteps.removeClass('pwcp-hidden').show();
            this.$container.find('.pwcp-nav-header').hide();
            this.$container.find('.pwcp-step-progress-bar').hide();
            // Don't blast every required field's red prompt at once.
            this.$container.find('.pwcp-validation-message').removeClass('show');
            this.$container.addClass('pwcp-display-all');
        }

        if (inline) {
            // Inline: strip the card so the fields sit plainly on the product page.
            this.$container.addClass('pwcp-display-inline');
        }

        this.progressHidden = !!(inline || singleField);
        if (inline || singleField) {
            // Keep just the price line; drop the step/required progress.
            this.$container.find('.pwcp-progress-bar, .pwcp-progress-text').hide();
        }
    };

    /**
     * Go to next step
     */
    PWCPMaterialCalculator.prototype.nextStep = function() {
        if (this.isTransitioning) { return; } // ignore rapid clicks mid-slide
        this.saveCurrentStepValues();
        this.hideError();

        var nextVisible = this.findNextVisibleStep(this.currentStep);

        if (nextVisible === -1) {
            if (this.isLiveCalculation) {
                this.$container.trigger('pwcp_calculator_completed', [this.lastCalculation]);
                return;
            } else {
                this.performInstantCalculation(false);
                return;
            }
        }

        this.goToStep(nextVisible);
    };

    /**
     * Go to previous step
     */
    PWCPMaterialCalculator.prototype.prevStep = function() {
        if (this.isTransitioning) { return; } // ignore rapid clicks mid-slide
        var prevVisible = this.findPrevVisibleStep(this.currentStep);
        if (prevVisible !== -1) {
            this.goToStep(prevVisible);
        }
    };

 /**
 * Go to specific step
 */
PWCPMaterialCalculator.prototype.goToStep = function(stepNumber) {
    if (stepNumber < 1 || stepNumber > this.totalSteps) {
        return;
    }
    
    var self = this;
    var $currentStep = this.$fieldSteps.eq(this.currentStep - 1);
    var $targetStep = this.$fieldSteps.eq(stepNumber - 1);
    
    this.isTransitioning = true;
    // Safety net: never leave the stepper locked if an animation callback misfires.
    clearTimeout(this._pwcpTransTimer);
    this._pwcpTransTimer = setTimeout(function () { self.isTransitioning = false; }, 1500);

    // Get the actual width of the form to ensure proper text wrapping
    var formWidth = this.$form.width();
    
    // Clone and measure with proper width constraints
    var $clone = $targetStep.clone()
        .addClass('pwcp-height-measure')
        .css({
            'width': formWidth + 'px',
            'position': 'absolute',
            'visibility': 'hidden',
            'display': 'block',
            'left': '-9999px',
            'top': '0'
        })
        .appendTo(this.$form);
    
    // Small delay to ensure rendering is complete
    setTimeout(function() {
        var targetHeight = $clone.outerHeight();
        $clone.remove();
        
        // Lock the current height, fully fade the outgoing field out, THEN tween the
        // height on an (empty) card, THEN reveal the next field. Changing the height
        // while the old field was still visible is what clipped ("cut") it before.
        self.$form.css('height', self.$form.height() + 'px');

        $currentStep.stop(true, true).fadeOut(TRANSITION_FAST, function() {
            self.$form.stop(true, false).animate({
                height: targetHeight + 'px'
            }, {
                duration: TRANSITION_NORMAL,
                easing: 'swing',
                complete: function() {
                    $targetStep.find('input[type="radio"]').each(function() {
                        var $radio = $(this);
                        var savedList = self.savedValueList(self.fieldValues[$radio.data('field-key')]);
                        if (self.choiceInputMatchesSaved($radio, savedList)) {
                            $radio.prop('checked', true);
                        }
                    });

                    $targetStep.find('input[type="checkbox"]').each(function() {
                        var $checkbox = $(this);
                        var savedList = self.savedValueList(self.fieldValues[$checkbox.data('field-key')]);
                        if (self.choiceInputMatchesSaved($checkbox, savedList)) {
                            $checkbox.prop('checked', true);
                        }
                    });

                    $targetStep.fadeIn(TRANSITION_FAST, function() {
                        self.$form.css('height', 'auto');
                        self.isTransitioning = false;
                    });
                }
            });
        });
        
    }, 10);
    
    this.currentStep = stepNumber;
    this.updateNavigationState();
    this.updateProgress();
};

    /**
     * Update navigation state
     */
    PWCPMaterialCalculator.prototype.updateNavigationState = function() {
        // A show/hide rule can hide some steps. Number the counter by the current
        // step's position among the VISIBLE steps, and total only the visible ones,
        // so hiding step 3 reads "3 of 6" instead of jumping to "4 of 7".
        var visibleCount = 0;
        var currentVisibleNumber = 0;
        for (var vi = 1; vi <= this.totalSteps; vi++) {
            if (this.$fieldSteps.eq(vi - 1).hasClass('pwcp-cond-hidden')) {
                continue;
            }
            visibleCount++;
            if (vi === this.currentStep) {
                currentVisibleNumber = visibleCount;
            }
        }
        if (currentVisibleNumber === 0) {
            currentVisibleNumber = visibleCount;
        }

        this.$currentStepSpan.text(currentVisibleNumber);
        this.$totalStepsSpan.text(visibleCount);
        
        var stepProgressPercentage = visibleCount > 0 ? (currentVisibleNumber / visibleCount) * 100 : 0;
        this.$stepProgressFill.css('width', stepProgressPercentage + '%');
        
        this.$prevBtn.prop('disabled', this.findPrevVisibleStep(this.currentStep) === -1);
        
        if (this.findNextVisibleStep(this.currentStep) !== -1) {
            this.$nextBtn.text(pwcpLabel('next', __('NEXT →', 'pricewise-calculator-pro')));
            this.$nextBtn.prop('disabled', false);
        } else {
            if (this.isLiveCalculation) {
                this.$nextBtn.text(pwcpLabel('complete', __('Complete', 'pricewise-calculator-pro')));
                this.$nextBtn.prop('disabled', true);
            } else {
                this.$nextBtn.text(pwcpLabel('calculate', __('Calculate', 'pricewise-calculator-pro')));
                this.$nextBtn.prop('disabled', !this.areRequiredFieldsComplete());
            }
        }
    };

    /**
     * Update progress bar
     */
    PWCPMaterialCalculator.prototype.updateProgress = function() {
        var optionalFieldsCount = this.totalFields - this.totalRequiredFields;
        var completedOptional = this.completedAllFields - this.completedFields;
        var remainingOptional = optionalFieldsCount - completedOptional;
        
        if (this.totalRequiredFields > 0) {
            var progressPercentage = (this.completedFields / this.totalRequiredFields) * 100;
            this.$progressFill.css('width', progressPercentage + '%');
            this.$completedRequiredSpan.text(this.completedFields);
            
            if (this.completedFields === this.totalRequiredFields) {
                this.$progressTextContainer.html(
                    '<strong class="pwcp-success-message">' + 
                    __('All required fields filled', 'pricewise-calculator-pro') + 
                    '</strong>'
                );
            } else {
                var requiredText = this.totalRequiredFields === 1 ? 
                    __('of 1 required field complete', 'pricewise-calculator-pro') :
                    sprintf(__('of %d required fields complete', 'pricewise-calculator-pro'), this.totalRequiredFields);
                
                this.$progressTextContainer.html(
                    '<strong><span class="pwcp-completed-required">' + 
                    this.completedFields + 
                    '</span> ' + requiredText + '</strong>'
                );
            }
        }
        
        if (optionalFieldsCount > 0) {
            if (remainingOptional === 0) {
                this.$optionalStatusSpan.html(
                    '<span class="pwcp-success-message">' + 
                    pwcpLabel('optional_all_filled', __('All optional fields filled', 'pricewise-calculator-pro')) +
                    '</span>'
                );
            } else if (remainingOptional === 1) {
                this.$optionalStatusSpan.text(pwcpLabel('optional_remaining_one', __('1 optional field remaining', 'pricewise-calculator-pro')));
            } else {
                this.$optionalStatusSpan.text(
                    sprintf(pwcpLabel('optional_remaining', __('%d optional fields remaining', 'pricewise-calculator-pro')), remainingOptional)
                );
            }
        } else {
            if (this.completedFields === this.totalRequiredFields && this.totalRequiredFields > 0) {
                this.$optionalStatusSpan.html(
                    '<span class="pwcp-success-message">' + 
                    __('All fields complete', 'pricewise-calculator-pro') + 
                    '</span>'
                );
            } else {
this.$optionalStatusSpan.hide();            }
        }
    };

    /**
     * Handle field change
     */
    PWCPMaterialCalculator.prototype.handleFieldChange = function($field) {
        var fieldKey = $field.data('field-key');
        var self = this;
        
        this.saveCurrentFieldValue($field);
        this.updateFieldValidation($field);
        
        if (this.findNextVisibleStep(this.currentStep) === -1 && this.requiredFields.indexOf(fieldKey) !== -1) {
            this.updateNavigationState();
        }
        
        if (this.requiredFields.indexOf(fieldKey) !== -1) {
            setTimeout(function() {
                self.updateAddToCartStatus();
            }, UPDATE_DELAY_SHORT);
        }
        
        if (this.isLiveCalculation) {
            this.debouncedCalculate();
        }
    };

/**
 * Save current field value
 */
PWCPMaterialCalculator.prototype.saveCurrentFieldValue = function($field) {
    var fieldKey = $field.data('field-key');
    if (!fieldKey) {
        return;
    }
    
    var fieldValue = $field.val();
    
    if ($field.attr('type') === 'checkbox') {
        var checkboxName = $field.attr('name');
        var self = this;
        
        this.fieldValues[fieldKey] = [];
        
        this.$form.find('input[type="checkbox"]').filter(function() {
            return $(this).attr('name') === checkboxName;
        }).filter(':checked').each(function() {
            var $cb = $(this);

            // Add-ons submit their option token (opt_N). The server looks up each
            // add-on's amount and type, so percent / per-size extras price correctly.
            if ($cb.hasClass('pwcp-addon-input')) {
                self.fieldValues[fieldKey].push(String($cb.val()));
                return;
            }

            var priceValue = $cb.data('price');

            if (priceValue !== undefined && priceValue !== null) {
                self.fieldValues[fieldKey].push(String(priceValue));
            }
        });
        
    } else if ($field.attr('type') === 'radio') {
        if ($field.is(':checked')) {
            this.fieldValues[fieldKey] = fieldValue;
        }
    } else if ($field.attr('type') === 'file') {  // ADD THIS SECTION
        // For file inputs, store the filename
        if ($field[0].files && $field[0].files.length > 0) {
            this.fieldValues[fieldKey] = $field[0].files[0].name;
        } else {
            delete this.fieldValues[fieldKey];
        }
    } else {
        this.fieldValues[fieldKey] = fieldValue;
    }
    
    this.updateCompletedFieldsCount();
};

    /**
     * Save current step values
     */
    PWCPMaterialCalculator.prototype.saveCurrentStepValues = function() {
        var self = this;
        var $currentStep = this.$fieldSteps.eq(this.currentStep - 1);
        var $fields = $currentStep.find('input[data-field-key], select[data-field-key]');

        $fields.each(function(index, field) {
            self.saveCurrentFieldValue($(field));
        });

        this.evaluateConditions();
    };

    /**
     * Conditional logic: show/hide steps based on a rule like "other_field > 0".
     * Steps with no rule are always visible, so calculators that do not use this
     * feature behave exactly as before.
     */
    PWCPMaterialCalculator.prototype.evaluateConditions = function() {
        var self = this;
        var changed = false;

        this.$fieldSteps.each(function() {
            var $step = $(this);
            var cond = $step.attr('data-show-if');
            if (!cond) {
                return;
            }
            var show = self.checkCondition(cond);
            if (show) {
                if ($step.hasClass('pwcp-cond-hidden')) {
                    $step.removeClass('pwcp-cond-hidden');
                    changed = true;
                }
            } else {
                if (!$step.hasClass('pwcp-cond-hidden')) {
                    $step.addClass('pwcp-cond-hidden');
                    changed = true;
                }
                var fk = $step.data('field-key');
                if (fk && self.fieldValues.hasOwnProperty(fk)) {
                    delete self.fieldValues[fk];
                }
            }
        });

        if (changed) {
            this.recomputeFieldSets();
        }
    };

    /**
     * Evaluate a show/hide rule that may combine several conditions with && (AND)
     * and || (OR), e.g. "material == mesh && size > 10" or "type == flyer || type == brochure".
     * AND binds tighter than OR (standard). An empty/blank rule means "always show".
     */
    PWCPMaterialCalculator.prototype.checkCondition = function(cond) {
        cond = String(cond == null ? '' : cond).trim();
        if (cond === '') {
            return true;
        }

        // OR groups (lowest precedence): the rule passes if ANY group passes.
        var orGroups = cond.split('||');
        for (var i = 0; i < orGroups.length; i++) {
            var andParts = orGroups[i].split('&&');
            var allTrue = true;
            for (var j = 0; j < andParts.length; j++) {
                if (!this.checkSingleCondition(andParts[j])) {
                    allTrue = false;
                    break;
                }
            }
            if (allTrue) {
                return true;
            }
        }
        return false;
    };

    /**
     * Evaluate one "key op value" rule against the current answers.
     */
    PWCPMaterialCalculator.prototype.checkSingleCondition = function(cond) {
        var m = String(cond).match(/^\s*([a-zA-Z0-9_]+)\s*(>=|<=|==|!=|>|<)\s*(.+?)\s*$/);
        if (!m) {
            return true;
        }
        var op = m[2];
        var target = m[3].trim();
        var raw = this.fieldValues[m[1]];
        var rawVal;
        if (Array.isArray(raw)) {
            rawVal = raw.length;
        } else if (raw === undefined || raw === null) {
            rawVal = '';
        } else {
            rawVal = raw;
        }
        var numA = parseFloat(rawVal);
        var numB = parseFloat(target);
        var bothNum = !isNaN(numA) && !isNaN(numB);
        switch (op) {
            case '>':  return bothNum && numA > numB;
            case '<':  return bothNum && numA < numB;
            case '>=': return bothNum && numA >= numB;
            case '<=': return bothNum && numA <= numB;
            case '==': return bothNum ? (numA === numB) : (String(rawVal) === target);
            case '!=': return bothNum ? (numA !== numB) : (String(rawVal) !== target);
        }
        return true;
    };

    /**
     * Recompute which fields count as required/all, ignoring hidden steps.
     */
    PWCPMaterialCalculator.prototype.recomputeFieldSets = function() {
        var req = [];
        var all = [];
        this.$fieldSteps.each(function() {
            var $step = $(this);
            if ($step.hasClass('pwcp-cond-hidden')) {
                return;
            }
            $step.find('input[data-field-key], select[data-field-key]').each(function() {
                var fk = $(this).data('field-key');
                if (!fk) {
                    return;
                }
                if (all.indexOf(fk) === -1) {
                    all.push(fk);
                }
                if ($(this).is('[required]') && req.indexOf(fk) === -1) {
                    req.push(fk);
                }
            });
        });
        this.requiredFields = req;
        this.totalRequiredFields = req.length;
        this.allFields = all;
        this.totalFields = all.length;
        this.updateNavigationState();
    };

    /**
     * Find the next visible (not conditionally hidden) step number, or -1.
     */
    PWCPMaterialCalculator.prototype.findNextVisibleStep = function(from) {
        for (var i = from + 1; i <= this.totalSteps; i++) {
            if (!this.$fieldSteps.eq(i - 1).hasClass('pwcp-cond-hidden')) {
                return i;
            }
        }
        return -1;
    };

    /**
     * Find the previous visible step number, or -1.
     */
    PWCPMaterialCalculator.prototype.findPrevVisibleStep = function(from) {
        for (var i = from - 1; i >= 1; i--) {
            if (!this.$fieldSteps.eq(i - 1).hasClass('pwcp-cond-hidden')) {
                return i;
            }
        }
        return -1;
    };

    /**
     * Update completed fields count
     */
    /**
     * Whether a number box holds a value inside its own min and max. A box left on a
     * default below the minimum (a 0 when the minimum is 1) used to count as filled.
     * Anything that is not a plain number box counts as in range.
     */
    PWCPMaterialCalculator.prototype.numberInRange = function($input, value) {
        // Callers may pass the field's step box (it carries the same data-field-key).
        if ($input && $input.length && !$input.is('input')) {
            $input = $input.find('input.pwcp-number-input').first();
        }
        if (!$input || !$input.length || $input.attr('type') !== 'number' || $input.hasClass('pwcp-measure-input')) {
            return true;
        }
        var v = parseFloat(value);
        if (isNaN(v)) {
            return false;
        }
        var min = parseFloat($input.attr('min'));
        var max = parseFloat($input.attr('max'));
        return !((!isNaN(min) && v < min) || (!isNaN(max) && v > max));
    };

    PWCPMaterialCalculator.prototype.updateCompletedFieldsCount = function() {
        var completedRequiredCount = 0;
        var completedAllFieldsCount = 0;
        var self = this;
        
        this.requiredFields.forEach(function(fieldKey) {
            if (self.isRequiredFieldFilled(fieldKey)) {
                completedRequiredCount++;
            }
        });
        
        this.allFields.forEach(function(fieldKey) {
            var value = self.fieldValues[fieldKey];
            var hasInteracted = self.userInteractedFields.has(fieldKey);
            
            if (hasInteracted && value !== undefined && value !== '' && value !== null &&
                self.numberInRange(self.$form.find('input.pwcp-number-input[data-field-key="' + fieldKey + '"]').first(), value)) {
                if (Array.isArray(value) && value.length > 0) {
                    completedAllFieldsCount++;
                } else if (!Array.isArray(value)) {
                    completedAllFieldsCount++;
                }
            }
        });
        
        this.completedFields = completedRequiredCount;
        this.completedAllFields = completedAllFieldsCount;
        this.updateProgress();
    };

    /**
     * Debounced calculate function
     */
    PWCPMaterialCalculator.prototype.debouncedCalculate = function() {
        if (!this.isLiveCalculation) {
            return;
        }
        
        if (this.isTransitioning) {
            return;
        }
        
        var self = this;
        this.evaluateConditions();
        clearTimeout(this.calculateTimeout);
        this.calculateTimeout = setTimeout(function() {
            self.performInstantCalculation(true);
        }, DEBOUNCE_DELAY);
    };

    /**
     * Handle form submission
     */
    PWCPMaterialCalculator.prototype.handleFormSubmission = function() {
        if (this.findNextVisibleStep(this.currentStep) !== -1) {
            this.nextStep();
        } else {
            if (this.isLiveCalculation) {
                this.$container.trigger('pwcp_calculator_completed', [this.lastCalculation]);
            } else {
                this.performInstantCalculation(false);
            }
        }
    };

    /**
     * Perform instant calculation
     */
    PWCPMaterialCalculator.prototype.performInstantCalculation = function(isInstant) {
        if (typeof isInstant === 'undefined') {
            isInstant = this.isLiveCalculation;
        }

        // No request and no price until every required box is filled. An empty box
        // counted as 1 in the formula, so with only the width typed the card showed
        // a part price that jumped once the length was typed. "Always enabled" shops
        // still ask and show the price: their customer can buy at it straight away.
        if (this.addToCartRequirement !== 'disabled' && !this.areRequiredFieldsComplete()) {
            this.calculationPending = false;
            if (this.currentCalculationXHR && this.currentCalculationXHR.readyState !== 4) {
                this.currentCalculationXHR.abort();
            }
            this.showPriceNotReady();
            this.lastCalculation = null;
            this.$form.find('#pwcp-calculated-price-field').val(0);
            this.disableWooCommerceAddToCart();
            this.addToCartEnabled = false;
            if (!isInstant) {
                this.showError(pwcpLabel('must_complete_required', __('Please complete the required fields before adding to cart.', 'pricewise-calculator-pro')));
            }
            return;
        }

        if (this.isCalculating) {
            // Ask again once this answer is back. Dropping it left the price for what
            // was on screen a moment ago, e.g. before a Backspace.
            this.calculationPending = true;
            return;
        }
        
        this.isCalculating = true;
        this.setCalculatingState(true);
        
        var fieldValues = this.getAllFieldValues();
        var action = 'pwcp_calculate_instant';
        var self = this;
        
        var requestData = {
            action: action,
            calculator_id: this.calculatorId,
            product_id: this.productId,
            variation_id: this.getSelectedVariationId(),
            quantity: this.getQuantity(),
            field_values: fieldValues,
            pwcp_nonce: this.config.nonce
        };
        
        if (!isInstant) {
            requestData.explicit_calculation = true;
        }
        
        if (this.currentCalculationXHR && this.currentCalculationXHR.readyState !== 4) {
            this.currentCalculationXHR.abort();
        }
        
        this.currentCalculationXHR = $.ajax({
            url: this.config.ajax_url,
            type: 'POST',
            data: requestData,
            timeout: AJAX_TIMEOUT,
            success: function(response) {
                self.handleCalculationResponse(response, isInstant);
            },
            error: function(xhr, status, error) {
                if (status === 'abort') {
                    return;
                }
                
                if (!isInstant || status === 'timeout') {
                    self.handleCalculationError(xhr, status, error);
                }
            },
            complete: function() {
                self.isCalculating = false;
                self.setCalculatingState(false);
                self.currentCalculationXHR = null;
                if (self.calculationPending) {
                    self.calculationPending = false;
                    self.performInstantCalculation(isInstant);
                }
            }
        });
    };

    /**
     * Get all field values
     */
    PWCPMaterialCalculator.prototype.getAllFieldValues = function() {
        return this.fieldValues;
    };

    /**
     * Handle calculation response
     */
    PWCPMaterialCalculator.prototype.handleCalculationResponse = function(response, isInstant) {
        if (response.success && response.data) {
            var data = response.data;
            this.followQuantity = !!data.follow_quantity;

            var price = parseFloat(data.calculated_price) || 0;
            // "Always enabled" lets the customer buy before every required box is filled, at
            // this price, so it shows, as in 2.0.6. Otherwise ask the page too: the answer can
            // come back after a box was emptied again.
            var ready = price > 0 && (this.addToCartRequirement === 'disabled' ||
                (!data.incomplete && this.areRequiredFieldsComplete()));

            if (ready) {
                this.updatePriceDisplay(price, data.formatted_price);
                this.renderBreakdown(data.breakdown);
            } else {
                this.showPriceNotReady();
            }

            this.lastCalculation = ready ? {
                price: price,
                formatted_price: data.formatted_price,
                field_values: data.field_values
            } : null;

            this.$form.find('#pwcp-calculated-price-field').val(ready ? price : 0);
            
            if (isInstant) {
                var progressPercent = this.completedFields === this.totalRequiredFields ? 100 : 
                    (this.completedFields / this.totalRequiredFields) * 100;
                this.$progressFill.css('width', progressPercent + '%');
            }
            
            setTimeout(() => {
                this.updateAddToCartStatus();
            }, UPDATE_DELAY_NORMAL);
            
            this.hideError();
            if (ready) {
                this.$container.trigger('pwcp_calculation_complete', [data]);
            }
            
        } else {
            if (!isInstant) {
                var message = response.data && response.data.message ? 
                    response.data.message : __('Calculation error occurred', 'pricewise-calculator-pro');
                
                this.showError(message);
            }
            
            // No price for what is on screen now: do not leave the last one showing.
            this.showPriceNotReady();
            this.$form.find('#pwcp-calculated-price-field').val(0);
            this.lastCalculation = null;
            this.disableWooCommerceAddToCart();
            this.addToCartEnabled = false;
        }
    };

    /**
     * Render the itemised price breakdown under the price. Shows only when there is
     * more than one line (a base price plus extras); otherwise it stays hidden.
     */
    PWCPMaterialCalculator.prototype.renderBreakdown = function(breakdown) {
        if (!this.$priceBreakdown || !this.$priceBreakdown.length) {
            return;
        }
        if (!breakdown || !breakdown.lines || breakdown.lines.length < 2) {
            var self2 = this;
            if (this.$priceBreakdown.hasClass('is-visible')) {
                this.$priceBreakdown.removeClass('is-visible').stop(true, true).slideUp(180, function() {
                    self2.$priceBreakdown.empty();
                });
            } else {
                this.$priceBreakdown.empty();
            }
            return;
        }

        var self = this;
        var wasVisible = this.$priceBreakdown.hasClass('is-visible');
        this.$priceBreakdown.empty();

        breakdown.lines.forEach(function(line) {
            var $row = $('<div class="pwcp-breakdown-row"></div>');
            $('<span class="pwcp-breakdown-label"></span>').text(line.label).appendTo($row);
            $('<span class="pwcp-breakdown-amt"></span>').text(self.formatPriceAmount(line.amount)).appendTo($row);
            self.$priceBreakdown.append($row);
        });

        var $total = $('<div class="pwcp-breakdown-row pwcp-breakdown-total"></div>');
        $('<span class="pwcp-breakdown-label"></span>').text(pwcpLabel('breakdown_total', __('Total', 'pricewise-calculator-pro'))).appendTo($total);
        $('<span class="pwcp-breakdown-amt"></span>').text(self.formatPriceAmount(breakdown.total)).appendTo($total);
        this.$priceBreakdown.append($total);

        this.$priceBreakdown.addClass('is-visible');
        if (!wasVisible) {
            this.$priceBreakdown.stop(true, true).slideDown(240);
        }
    };

    /**
     * Handle calculation error
     */
    PWCPMaterialCalculator.prototype.handleCalculationError = function(xhr, status, error) {
        var errorMessage = __('Calculation error occurred', 'pricewise-calculator-pro');
        
        if (status === 'timeout') {
            errorMessage = pwcpLabel('timeout', __('Calculation timed out. Please try again.', 'pricewise-calculator-pro'));
        } else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
            errorMessage = xhr.responseJSON.data.message;
        }
        
        this.showError(errorMessage);
    };

    /**
     * Update price display
     */
    PWCPMaterialCalculator.prototype.updatePriceDisplay = function(price, formattedPrice) {
        var self = this;
        var priceAmount = formattedPrice || this.formatPriceAmount(price);
        
        // Show the new price immediately; the fade class is only a brief flourish.
        this.$priceDisplay.text(priceAmount).removeClass('pwcp-price-pending pwcp-price-pending--text').addClass('pwcp-updating');

        setTimeout(function() {
            self.$priceDisplay.removeClass('pwcp-updating');
        }, TRANSITION_FAST);
    };

    /**
     * Format price amount
     */
    PWCPMaterialCalculator.prototype.formatPriceAmount = function(price) {
        var decimals = parseInt(this.config.decimal_places, 10);
        if (isNaN(decimals) || decimals < 0) {
            decimals = 2;
        }

        // Use the store's chosen separators (same settings the PHP formatter uses).
        var decimalSep = (typeof this.config.decimal_separator === 'string' && this.config.decimal_separator !== '')
            ? this.config.decimal_separator
            : '.';
        var thousandSep = (typeof this.config.thousand_separator === 'string')
            ? this.config.thousand_separator
            : ',';

        var num = parseFloat(price);
        if (isNaN(num)) {
            num = 0;
        }

        // Mirror PHP number_format(): round, group thousands, apply the decimal separator.
        // A minus goes in front of the whole price, as WooCommerce writes it: -$74.00.
        var sign = (num < 0 && Math.abs(num).toFixed(decimals) !== (0).toFixed(decimals)) ? '-' : '';
        var fixedParts = Math.abs(num).toFixed(decimals).split('.');
        var formattedPrice = fixedParts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousandSep);
        if (decimals > 0) {
            formattedPrice += decimalSep + fixedParts[1];
        }

        var currencySymbol = this.config.currency_symbol || '$';
        
        if (currencySymbol.indexOf('&#8360;') !== -1) {
            currencySymbol = '₨';
        } else if (currencySymbol.indexOf('&#8377;') !== -1) {
            currencySymbol = '₹';
        } else if (currencySymbol.indexOf('&#8364;') !== -1) {
            currencySymbol = '€';
        } else if (currencySymbol.indexOf('&#163;') !== -1) {
            currencySymbol = '£';
        } else if (currencySymbol.indexOf('&#') !== -1) {
            var temp = document.createElement('div');
            temp.innerHTML = currencySymbol;
            currencySymbol = temp.textContent || temp.innerText || '$';
        }
        
        // Apply the symbol position, matching the PHP formatter exactly.
        var position = this.config.currency_position || 'left';
        switch (position) {
            case 'right':
                return sign + formattedPrice + currencySymbol;
            case 'left_space':
                return sign + currencySymbol + ' ' + formattedPrice;
            case 'right_space':
                return sign + formattedPrice + ' ' + currencySymbol;
            case 'left':
            default:
                return sign + currencySymbol + formattedPrice;
        }
    };

    /**
     * Set calculating state
     */
    PWCPMaterialCalculator.prototype.setCalculatingState = function(isCalculating) {
        if (isCalculating) {
            this.$priceDisplay.addClass('pwcp-calculating');
        } else {
            this.$priceDisplay.removeClass('pwcp-calculating');
            this.updateNavigationState();
        }
    };

    /**
     * Show error message
     */
    PWCPMaterialCalculator.prototype.showError = function(message) {
        this.$errorDisplay.find('.pwcp-error-message').text(message);
        this.$errorDisplay.slideDown(DEBOUNCE_DELAY);
    };

    /**
     * Hide error message
     */
    PWCPMaterialCalculator.prototype.hideError = function() {
        this.$errorDisplay.slideUp(DEBOUNCE_DELAY);
    };

    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        $('.pwcp-calculator-container.pwcp-modern-design').each(function() {
            if (!$(this).data('pwcp-initialized')) {
                new PWCPMaterialCalculator($(this));
                $(this).data('pwcp-initialized', true);
            }
        });
        
        $(document).on('pwcp_calculator_loaded', '.pwcp-calculator-container.pwcp-modern-design', function() {
            if (!$(this).data('pwcp-initialized')) {
                new PWCPMaterialCalculator($(this));
                $(this).data('pwcp-initialized', true);
            }
        });

        pwcpRelocateAddToCartButton();
    });

    /**
     * Move WooCommerce's real "Add to cart" button into the calculator footer so it
     * lives inside the calculator card. The button stays linked to the cart form via
     * the HTML5 "form" attribute, so add-to-cart and checkout work exactly as before.
     * Skipped for variable/grouped products, whose scripts toggle the button inside
     * the form.
     */
    function pwcpRelocateAddToCartButton() {
        var $footer = $('.pwcp-calculator-container .pwcp-footer-section').first();
        if (!$footer.length || $footer.find('.single_add_to_cart_button').length) {
            return;
        }
        var $form = $('form.cart').first();
        if (!$form.length || $form.hasClass('variations_form') || $form.hasClass('grouped_form')) {
            return;
        }
        var $btn = $form.find('.single_add_to_cart_button').first();
        if (!$btn.length) {
            return;
        }
        var formId = $form.attr('id');
        if (!formId) {
            formId = 'pwcp-cart-form';
            $form.attr('id', formId);
        }
        // HTML5 form attribute keeps fields submitting the cart form from outside it.
        $btn.attr('form', formId);

        var $row = $('<div class="pwcp-cart-action" data-pwcp-cart-slot></div>').appendTo($footer);

        // Reuse WooCommerce's real quantity input inside a styled stepper. Skipped
        // when the quantity is hidden via the setting (which leaves a hidden input).
        var $qty = $form.find('input.qty').first();
        if ($qty.length && $qty.attr('type') !== 'hidden') {
            $qty.attr('form', formId).addClass('pwcp-qty-num');
            var step = parseFloat($qty.attr('step')) || 1;
            var min = ($qty.attr('min') !== undefined && $qty.attr('min') !== '') ? parseFloat($qty.attr('min')) : 1;
            var max = ($qty.attr('max') !== undefined && $qty.attr('max') !== '') ? parseFloat($qty.attr('max')) : Infinity;
            var clamp = function (v) { if (isNaN(v)) { v = min; } if (v < min) { v = min; } if (v > max) { v = max; } return v; };

            var $stepper = $('<div class="pwcp-qty"></div>');
            var $minus = $('<button type="button" class="pwcp-qty-btn pwcp-qty-minus" aria-label="Decrease quantity">−</button>');
            var $plus = $('<button type="button" class="pwcp-qty-btn pwcp-qty-plus" aria-label="Increase quantity">+</button>');
            $minus.on('click', function () { $qty.val(clamp((parseFloat($qty.val()) || 0) - step)).trigger('change'); });
            $plus.on('click', function () { $qty.val(clamp((parseFloat($qty.val()) || 0) + step)).trigger('change'); });

            $stepper.append($minus).append($qty).append($plus);
            $row.append($stepper);

            // Hide the now-empty native quantity wrapper (and any theme +/- buttons).
            $form.find('.quantity').hide();
        }

        $row.append($btn);

        // The footer reserved this row's height with a CSS spacer to avoid a layout jump;
        // now that the real row is in, drop the spacer.
        $footer.addClass('pwcp-cart-filled');
    }

/**
 * Re-initialize calculators in quick view popups
 */
function pwcpInitQuickViewCalculators() {
    $('.pwcp-calculator-container.pwcp-modern-design').each(function() {
        if (!$(this).data('pwcp-initialized')) {
            new PWCPMaterialCalculator($(this));
            $(this).data('pwcp-initialized', true);
        }
    });
}

// Hook into common quick view plugins
$(document).on('qv_loader_stop', pwcpInitQuickViewCalculators); // Quick View for WooCommerce
$(document).on('quick-view-displayed', pwcpInitQuickViewCalculators); // YITH Quick View
$(document).on('elementor/popup/show', pwcpInitQuickViewCalculators); // Elementor
$(document).on('wc_quick_view_loaded', pwcpInitQuickViewCalculators); // WooCommerce Quick View
$(document).on('jet-popup/show-event/after-show', pwcpInitQuickViewCalculators); // JetPopup

// Generic fallback for any AJAX content
$(document).ajaxComplete(function(event, xhr, settings) {
    // Only reinit if the AJAX response contains calculator HTML
    if (settings.url && settings.url.indexOf('product') !== -1) {
        setTimeout(pwcpInitQuickViewCalculators, 100);
    }
});

// MutationObserver fallback for any dynamic content
if (window.MutationObserver) {
    var observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.addedNodes.length) {
                $(mutation.addedNodes).find('.pwcp-calculator-container.pwcp-modern-design').each(function() {
                    if (!$(this).data('pwcp-initialized')) {
                        new PWCPMaterialCalculator($(this));
                        $(this).data('pwcp-initialized', true);
                    }
                });
            }
        });
    });
    
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
}

})(jQuery);