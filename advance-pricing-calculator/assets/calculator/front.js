/**
 * Formula calculator: live price on the product page (FEAT-01).
 * The price shown here is only a preview; the server always recalculates it.
 */
(function ($, settings) {
	'use strict';

	if (!$ || !window.APCFormula) {
		return;
	}

	settings = settings || {};
	var cur = settings.currency || { symbol: '', format: '%1$s%2$s', decimals: 2, decimal: '.', thousand: ',' };
	var i18n = settings.i18n || {};

	function sprintf(text) {
		var args = Array.prototype.slice.call(arguments, 1), n = 0;
		return String(text || '').replace(/%(?:(\d)\$)?s/g, function (m, pos) {
			var v = pos ? args[parseInt(pos, 10) - 1] : args[n++];
			return v === undefined ? '' : v;
		});
	}

	function localNumber(value) {
		return String(value).replace('.', cur.decimal || '.');
	}

	function formatPrice(amount) {
		var decimals = parseInt(cur.decimals, 10) || 0;
		var fixed = (Math.round(Math.abs(amount) * Math.pow(10, decimals)) / Math.pow(10, decimals)).toFixed(decimals);
		var parts = fixed.split('.');
		parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, cur.thousand || '');
		var number = parts.join(cur.decimal || '.');
		if (cur.trimZeros && decimals > 0) {
			number = number.replace(new RegExp('\\' + (cur.decimal || '.') + '0+$'), '');
		}
		return (amount < 0 ? '-' : '') + sprintf(cur.format || '%1$s%2$s', cur.symbol || '', number);
	}

	function toNumber(raw) {
		raw = String(raw === undefined || raw === null ? '' : raw).trim().replace(',', '.');
		return raw === '' ? null : (/^[-+]?(\d+\.?\d*|\.\d+)([eE][-+]?\d+)?$/.test(raw) ? parseFloat(raw) : NaN);
	}

	function Calculator(el) {
		var self = this;
		this.$el = $(el);
		this.data = this.$el.data('apc') || {};
		this.$form = this.$el.closest('form');
		this.$button = this.$form.find('.single_add_to_cart_button');
		this.$price = this.$el.find('.apc-calculator__total-price');
		this.$error = this.$el.find('.apc-calculator__error');
		this.basePrice = this.data.variable ? null : parseFloat(this.data.price) || 0;
		this.touched = {};
		this.valid = false;

		this.$el.find('.apc-input--unit').each(function () {
			var unit = this.querySelector('.apc-input__unit');
			var input = this.querySelector('input');
			if (unit && input && unit.offsetWidth) {
				input.style.paddingInlineEnd = (unit.offsetWidth + 18) + 'px';
			}
		});

		// Dropdowns take the look of the theme's own text inputs, so the grid stays even.
		(function () {
			var ref = self.$el.find('.apc-number')[0], cs, props = ['backgroundColor', 'color', 'borderTopWidth', 'borderTopStyle', 'borderTopColor', 'boxShadow'];
			if (!ref || !window.getComputedStyle) {
				return;
			}
			cs = window.getComputedStyle(ref);
			self.$el.find('select').each(function () {
				var el = this;
				$.each(props, function (i, prop) { el.style[prop] = cs[prop]; });
				el.style.borderRightWidth = el.style.borderBottomWidth = el.style.borderLeftWidth = cs.borderTopWidth;
				el.style.borderRightStyle = el.style.borderBottomStyle = el.style.borderLeftStyle = cs.borderTopStyle;
				el.style.borderRightColor = el.style.borderBottomColor = el.style.borderLeftColor = cs.borderTopColor;
				el.style.minHeight = ref.offsetHeight + 'px';
			});
		}());

		// Slider: range and number box move together.
		this.$el.on('input change', '.apc-range', function () {
			var $box = $(this).closest('.apc-field').find('.apc-number');
			$box.val(this.value);
			self.touch($box.closest('.apc-field').data('apcField'));
			self.update();
		});
		this.$el.on('input change', '.apc-number', function () {
			var $range = $(this).closest('.apc-field').find('.apc-range');
			var n = toNumber(this.value);
			if ($range.length && n !== null && !isNaN(n)) {
				$range.val(n);
			}
		});
		// Radio / swatch: the checked radio is mirrored into the hidden apc_field input (and back,
		// when other code fills the hidden input by name, e.g. edit from cart).
		this.$el.on('change', '.apc-choice__input', function () {
			$(this).closest('.apc-choices').find('.apc-choice-value').val(this.value);
		});
		this.$el.on('change', '.apc-choice-value', function () {
			var value = String(this.value);
			$(this).closest('.apc-choices').find('.apc-choice__input').each(function () {
				this.checked = (this.value === value);
			});
		});
		this.$el.find('.apc-choice__input:checked').each(function () {
			$(this).closest('.apc-choices').find('.apc-choice-value').val(this.value);
		});
		this.$el.on('input change', 'input, select', function () {
			self.touch($(this).closest('.apc-field').data('apcField'));
			self.update();
		});

		if (this.data.variable) {
			this.$form.on('found_variation.apc', function (e, variation) {
				self.basePrice = variation && variation.display_price !== undefined ? parseFloat(variation.display_price) : null;
				window.setTimeout(function () { self.update(); }, 0);
			});
			this.$form.on('reset_data.apc hide_variation.apc', function () {
				self.basePrice = null;
				window.setTimeout(function () { self.update(); }, 0);
			});
			this.$form.on('show_variation.apc', function () {
				window.setTimeout(function () { self.update(); }, 0);
			});
			// A variation may already be chosen (default attributes) before this script ran.
			(function () {
				var id = parseInt(self.$form.find('input.variation_id').val(), 10), list = self.$form.data('product_variations');
				if (id && $.isArray(list)) {
					$.each(list, function (i, v) {
						if (v && parseInt(v.variation_id, 10) === id && v.display_price !== undefined) {
							self.basePrice = parseFloat(v.display_price);
						}
					});
				}
			}());
		}

		this.$form.on('submit.apc', function (e) {
			if (!self.valid) {
				e.preventDefault();
				e.stopImmediatePropagation();
				self.touchAll();
				self.update();
			}
		});
		this.$button.on('click.apc', function (e) {
			if (!self.valid) {
				e.preventDefault();
				e.stopImmediatePropagation();
				self.touchAll();
				self.update();
			}
		});

		this.update();
	}

	Calculator.prototype.touch = function (name) {
		if (name) {
			this.touched[name] = true;
		}
	};

	Calculator.prototype.touchAll = function () {
		var self = this;
		$.each(this.data.fields || [], function (i, f) { self.touched[f.name] = true; });
	};

	Calculator.prototype.read = function () {
		var self = this, values = {}, errors = [], cond = {};
		$.each(this.data.fields || [], function (i, f) {
			var $field = self.$el.find('.apc-field').filter(function () { return $(this).data('apcField') === f.name; });
			var $input, raw, n, error = '', shown = window.APCFormula.conditionsMet(f.conditions, cond);

			// Show/hide rules (GAP-09). A hidden field is not required and counts as its default or 0.
			// Its inputs are disabled so they are not posted; the server checks the rules again anyway.
			if (f.conditions) {
				$field.prop('hidden', !shown).find('input, select').prop('disabled', !shown);
			}
			cond[f.name] = null;
			if (!shown) {
				values[f.name] = parseFloat(f.hiddenValue) || 0;
				return;
			}
			if (f.type === 'hidden') {
				values[f.name] = parseFloat(f.value) || 0;
				cond[f.name] = values[f.name];
				return;
			}
			if (f.type === 'checkbox') {
				$input = $field.find('input[type=checkbox]');
				values[f.name] = $input.is(':checked') ? (f.value === '' || f.value === null ? 1 : parseFloat(f.value) || 0) : 0;
				cond[f.name] = $input.is(':checked') ? 1 : 0;
				return;
			}
			if (f.type === 'dropdown' || f.type === 'radio' || f.type === 'swatch') {
				$input = f.type === 'dropdown' ? $field.find('select') : $field.find('.apc-choice__input');
				raw = f.type === 'dropdown' ? $input.val() : $field.find('.apc-choice-value').val();
				if (raw === '' || raw === null || f.options[parseInt(raw, 10)] === undefined) {
					values[f.name] = 0;
					if (f.required) { error = sprintf(i18n.choose, f.label); }
				} else {
					values[f.name] = parseFloat(f.options[parseInt(raw, 10)]) || 0;
					cond[f.name] = parseInt(raw, 10);
				}
			} else {
				$input = $field.find('.apc-number');
				raw = $input.val();
				n = ($input[0] && $input[0].validity && $input[0].validity.badInput) ? NaN : toNumber(raw);
				if (n === null) {
					values[f.name] = 0;
					if (f.required) { error = sprintf(i18n.enter, f.label); }
				} else if (isNaN(n)) {
					values[f.name] = 0;
					error = sprintf(i18n.number, f.label);
				} else {
					values[f.name] = n;
					cond[f.name] = n;
					if (f.min !== '' && f.min !== null && n < parseFloat(f.min)) {
						error = sprintf(i18n.min, f.label, localNumber(f.min));
					} else if (f.max !== '' && f.max !== null && n > parseFloat(f.max)) {
						error = sprintf(i18n.max, f.label, localNumber(f.max));
					}
				}
			}
			$input.attr('aria-invalid', error && self.touched[f.name] ? 'true' : null);
			if (error) {
				errors.push({ name: f.name, message: error });
			}
		});
		return { values: values, errors: errors };
	};

	Calculator.prototype.setState = function (valid, priceText, message) {
		this.valid = valid;
		this.$price.text(priceText);
		this.$el.toggleClass('apc-calculator--invalid', !valid);
		if (message) {
			this.$error.text(message).prop('hidden', false);
		} else {
			this.$error.text('').prop('hidden', true);
		}
		this.$button.prop('disabled', !valid).attr('aria-disabled', valid ? null : 'true');
		this.$button.toggleClass('apc-disabled', !valid);
	};

	Calculator.prototype.update = function () {
		var self = this, state = this.read(), shown, price;

		if (this.data.variable && (this.basePrice === null || isNaN(this.basePrice))) {
			this.setState(false, '—', '');
			this.$price.attr('title', i18n.chooseFirst || '');
			return;
		}
		this.$price.removeAttr('title');

		if (state.errors.length) {
			shown = $.grep(state.errors, function (e) { return self.touched[e.name]; });
			this.setState(false, '—', shown.length ? shown[0].message : '');
			return;
		}

		state.values.price = this.basePrice || 0;
		try {
			price = window.APCFormula.price(this.data.formula, state.values, $.map(this.data.fields || [], function (f) { return f.percent ? f.name : null; }));
		} catch (err) {
			this.setState(false, '—', sprintf(i18n.formula, err && err.message ? err.message : ''));
			return;
		}
		if (!(price > 0)) {
			this.setState(false, formatPrice(0), $.isEmptyObject(this.touched) ? '' : i18n.zero);
			return;
		}
		this.setState(true, formatPrice(price), '');
	};

	function init(context) {
		$(context || document).find('.apc-calculator').each(function () {
			if (!$(this).data('apcReady')) {
				$(this).data('apcReady', true);
				$(this).data('apcCalculator', new Calculator(this));
			}
		});
	}

	$(function () { init(document); });
	// Variable products: WooCommerce may build the form late (quick view etc.).
	$(document.body).on('wc_variation_form', function (e) { init(e.target && e.target.nodeType ? e.target : document); });
}(window.jQuery, window.apcCalculatorFront));
