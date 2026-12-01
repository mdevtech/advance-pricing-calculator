/**
 * Calculator design (FEAT-07), tier display (FEAT-08), slider (FEAT-10) and stepper (FEAT-11).
 * Front: the controls only drive the existing inputs and fire the same events the product page
 * scripts listen to; the cart price is always recalculated on the server.
 * Admin: dependent fields of the Design settings section and the product "Calculator display" tab.
 */
(function ($) {
	'use strict';

	if (!$) {
		return;
	}

	/* ------------------------------------------------------------------
	 * Admin.
	 * ------------------------------------------------------------------ */
	var admin = window.apcDesignAdmin;
	if (admin) {
		$(function () {
			if (admin.screen === 'settings') {
				var $scheme = $('#apc_design_scheme');
				var syncScheme = function () {
					$('#apc_design_custom_primary').closest('tr').toggle($scheme.val() === 'custom');
				};
				$scheme.on('change', syncScheme);
				syncScheme();
				return;
			}

			var $panel = $('#apc_design_product_data');
			if (!$panel.length) {
				return;
			}
			// Measurement tab fields that hold the maximum of each input.
			var maxFields = {
				area_lw: ['arealw_max_length_meta', 'arealw_max_width_meta'],
				wall: ['wall_max_length', 'wall_max_width'],
				volumeadv: ['volumeadv_max_length', 'volumeadv_max_width', 'volumeadv_max_height'],
				boxtiles: []
			};
			var syncProduct = function () {
				var productType = $('#product-type').val();
				var measure = $('#_select_measurement').val() || '';
				var classic = productType === 'price_calculator' || (productType === 'variable' && measure !== '' && measure !== 'none');
				var single = $.inArray(measure, admin.single) !== -1;
				var known = single || maxFields.hasOwnProperty(measure);
				var style = $('#_apc_input_style').val() || 'box';
				var names = single ? ['max_' + (measure === 'incremental_length' ? 'il' : measure) + '_measurement'] : (maxFields[measure] || []);
				var found = false, hasMax = false;
				$.each(names, function (i, name) {
					var $max = $('[name="' + name + '"]');
					if ($max.length) {
						found = true;
						hasMax = hasMax || $.trim($max.val()) !== '';
					}
				});
				if (!found && names.length) {
					hasMax = !!$panel.find('.apc-design-nomax').data('hasMax');
				}

				$panel.find('.apc-design-classic').toggle(classic);
				$panel.find('._apc_input_style_field').toggle(classic && known);
				$panel.find('._apc_input_step_field').toggle(classic && known && style !== 'box');
				$panel.find('.apc-design-nomax').toggle(classic && known && (style === 'slider' || style === 'both') && !hasMax);
			};
			$(document.body).on('woocommerce-product-type-change', syncProduct);
			$(document).on('change', '#product-type, #_select_measurement, #_apc_input_style', syncProduct);
			$(document).on('input change', '[name*="_max_"], [name^="max_"]', syncProduct);
			syncProduct();
		});
	}

	/* ------------------------------------------------------------------
	 * Front.
	 * ------------------------------------------------------------------ */
	var cfg = window.apcDesign;
	if (!cfg) {
		return;
	}
	var i18n = cfg.i18n || {};
	var cur = cfg.currency || { symbol: '', format: '%1$s%2$s', decimals: 2, decimal: '.', thousand: ',' };
	var schemeClass = cfg.layout === 'theme' ? ' apc-scheme-' + cfg.scheme : '';

	function sprintf(text) {
		var args = Array.prototype.slice.call(arguments, 1), n = 0;
		return String(text || '').replace(/%(?:(\d)\$)?s/g, function (m, pos) {
			var v = pos ? args[parseInt(pos, 10) - 1] : args[n++];
			return v === undefined ? '' : v;
		});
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

	function decimalsOf(n) {
		var s = String(n);
		return s.indexOf('.') === -1 ? 0 : s.length - s.indexOf('.') - 1;
	}

	function round(n, d) {
		var f = Math.pow(10, d);
		return Math.round(n * f) / f;
	}

	function val(selector) {
		var $el = $(selector);
		return $el.length ? (parseFloat($el.val()) || 0) : 0;
	}

	// The legacy scripts listen to jQuery and inline "input" handlers; native events reach both.
	function fire(el) {
		var ev;
		$.each(['input', 'change'], function (i, name) {
			if (typeof window.Event === 'function') {
				ev = new window.Event(name, { bubbles: true });
			} else {
				ev = document.createEvent('Event');
				ev.initEvent(name, true, true);
			}
			el.dispatchEvent(ev);
		});
	}

	function labelFor(input) {
		var $row = $(input).closest('tr');
		var text = $row.find('label').first().text() || $(input).closest('.apc-field').find('.apc-field__label').first().text();
		return $.trim(String(text).replace(/\*\s*$/, ''));
	}

	/* ---------- Stepper ---------- */

	function Stepper(input, opts) {
		var self = this;
		this.input = input;
		this.min = opts.min === '' || opts.min === null || isNaN(parseFloat(opts.min)) ? null : parseFloat(opts.min);
		this.max = opts.max === '' || opts.max === null || isNaN(parseFloat(opts.max)) ? null : parseFloat(opts.max);
		this.step = parseFloat(opts.step) > 0 ? parseFloat(opts.step) : 1;
		this.places = Math.max(decimalsOf(this.step), this.min === null ? 0 : decimalsOf(this.min));

		var $target = $(opts.wrap || input);
		var $box = $('<div class="apc-stepper' + schemeClass + '"></div>');
		$target.before($box);
		this.$dec = $('<button type="button" class="apc-stepper__btn apc-stepper__btn--dec"><span aria-hidden="true">&minus;</span></button>').attr('aria-label', i18n.decrease || 'Decrease');
		this.$inc = $('<button type="button" class="apc-stepper__btn apc-stepper__btn--inc"><span aria-hidden="true">+</span></button>').attr('aria-label', i18n.increase || 'Increase');
		$box.append(this.$dec, $target, this.$inc);

		var label = labelFor(input);
		if (label) {
			this.$dec.attr('aria-label', (i18n.decrease || 'Decrease') + ' ' + label);
			this.$inc.attr('aria-label', (i18n.increase || 'Increase') + ' ' + label);
		}

		this.$dec.on('click', function () { self.move(-1); });
		this.$inc.on('click', function () { self.move(1); });
		$(input).on('input change', function () { self.sync(); });
		this.sync();
	}

	Stepper.prototype.current = function () {
		var n = parseFloat(String(this.input.value).replace(',', '.'));
		return isNaN(n) ? null : n;
	};

	Stepper.prototype.move = function (dir) {
		var n = this.current(), next;
		if (n === null) {
			next = dir > 0 ? (this.min !== null && this.min > 0 ? this.min : this.step) : (this.min !== null ? this.min : 0);
		} else {
			next = n + dir * this.step;
		}
		if (this.min !== null && next < this.min) {
			next = this.min;
		}
		if (this.min === null && next < 0) {
			next = 0;
		}
		if (this.max !== null && next > this.max) {
			next = this.max;
		}
		next = round(next, this.places);
		this.input.value = String(next);
		fire(this.input);
		this.sync();
	};

	Stepper.prototype.sync = function () {
		var n = this.current();
		var low = this.min !== null ? this.min : 0;
		this.$dec.prop('disabled', n !== null && n <= low);
		this.$inc.prop('disabled', n !== null && this.max !== null && n >= this.max);
	};

	/* ---------- Slider ---------- */

	function Slider(input, opts) {
		var self = this;
		var only = opts.only;
		var min = parseFloat(opts.min) || 0;
		var max = parseFloat(opts.max);
		var step = parseFloat(opts.step) > 0 ? parseFloat(opts.step) : 1;
		var unit = opts.unit ? ' ' + opts.unit : '';
		var label = labelFor(input);
		var start = parseFloat(input.value);

		if (isNaN(start)) {
			start = only ? (min > 0 ? min : Math.min(step, max)) : min;
		}

		var $wrap = $('<div class="apc-slider' + schemeClass + '"></div>');
		var $range = $('<input type="range" class="apc-slider__range" />').attr({ min: min, max: max, step: step, value: start });
		var $ends = $('<div class="apc-slider__ends" aria-hidden="true"></div>')
			.append($('<span></span>').text(min + unit))
			.append($('<span class="apc-slider__value"></span>'))
			.append($('<span></span>').text(max + unit));
		$wrap.append($range, $ends);
		$(opts.after).after($wrap);

		this.$range = $range;
		this.$value = $ends.find('.apc-slider__value');
		this.unit = unit;

		if (only) {
			$(opts.hide).addClass('apc-slider-box-hidden').attr('aria-hidden', 'true');
			$(input).attr('tabindex', '-1');
			$range.attr('aria-label', label ? sprintf(i18n.slider, label) : sprintf(i18n.slider, ''));
		} else {
			$range.attr({ 'aria-hidden': 'true', tabindex: '-1' });
		}

		$range.on('input change', function () {
			input.value = this.value;
			self.show(this.value);
			fire(input);
		});
		$(input).on('input change', function () {
			var n = parseFloat(this.value);
			if (!isNaN(n)) {
				$range.val(n);
			}
			self.show(this.value);
		});

		if (only) {
			input.value = String(start);
			fire(input);
		}
		this.show(input.value);
	}

	Slider.prototype.show = function (value) {
		var text = value === '' || value === undefined ? '' : value + this.unit;
		this.$value.text(text);
		this.$range.attr('aria-valuetext', text);
	};

	/* ---------- Classic Measurement inputs ---------- */

	function classicInputs() {
		var input = cfg.input || {};
		var style = cfg.style;
		var type = cfg.type;

		// Incremental length already has its own − / + buttons: same look, labels and limits.
		var $legacy = $('#pc_quantity_needed.incremental_length').parent();
		if ($legacy.find('.minus, .plus').length && (cfg.layout !== 'theme' || style === 'stepper')) {
			$legacy.addClass('apc-legacy-stepper' + schemeClass);
			$legacy.find('.minus').attr('aria-label', i18n.decrease || 'Decrease');
			$legacy.find('.plus').attr('aria-label', i18n.increase || 'Increase');
		}

		if (style === 'box' || !cfg.input) {
			return;
		}

		$.each(input.fields || [], function (i, f) {
			var el = $(f.sel).filter('input[type="text"], input[type="number"]')[0];
			if (!el) {
				return; // Dropdown (limited options) or missing field: keep it as it is.
			}
			var unit = f.unit || $.trim(el.getAttribute('placeholder') || '');

			if (style === 'stepper') {
				if (type === 'incremental_length' && $legacy.find('.minus, .plus').length) {
					// Keep the legacy buttons (they run the price update) and only add the limits.
					var syncLegacy = function () {
						var n = parseFloat(el.value);
						var min = parseFloat(f.min) || 0;
						var max = f.max === '' ? null : parseFloat(f.max);
						$legacy.find('.minus').prop('disabled', !isNaN(n) && n <= min);
						$legacy.find('.plus').prop('disabled', !isNaN(n) && max !== null && n >= max);
					};
					$legacy.on('click', '.minus, .plus', function () { window.setTimeout(syncLegacy, 0); });
					$(el).on('input change', syncLegacy);
					syncLegacy();
					return;
				}
				new Stepper(el, { min: f.min, max: f.max, step: input.step });
				return;
			}

			// Slider / Box + slider: only fields with a maximum; the others keep the box.
			if (!f.slider) {
				return;
			}
			// The box may sit in a row with a fraction dropdown or the incremental - / + buttons.
			var $parent = $(el).parent();
			var inRow = $parent.is('.price_fractional_div') || $parent.find('.minus, .plus').length > 0;
			new Slider(el, {
				only: style === 'slider',
				min: f.min,
				max: f.max,
				step: input.step,
				unit: unit,
				after: inRow ? $parent[0] : el,
				hide: $parent.find('.minus, .plus').length ? $parent[0] : el
			});
		});
	}

	/* ---------- Formula calculator steppers ---------- */

	function formulaSteppers() {
		$('.apc-calculator--steppers .apc-field--number .apc-number').each(function () {
			// Empty step ("any") moves by 1; decimal steps (0.1) keep the plain box.
			var raw = this.getAttribute('step');
			var step = (!raw || raw === 'any') ? 1 : parseFloat(raw);
			if (!(step >= 1) || $(this).closest('.apc-stepper').length) {
				return;
			}
			new Stepper(this, {
				min: this.getAttribute('min'),
				max: this.getAttribute('max'),
				step: step,
				wrap: $(this).closest('.apc-input')[0]
			});
		});
	}

	/* ---------- Tier display ---------- */

	function measured() {
		var type = cfg.type, q;
		if ($.inArray(type, ['weight', 'area', 'length', 'volume', 'incremental_length']) !== -1) {
			if (cfg.variable) {
				q = val('#input_qty') + val('#var_length_fractional_quantity') + val('#var_area_fractional_quantity');
			} else {
				q = val('#pc_quantity_needed') + val('#length_fractional_quantity') + val('#area_fractional_quantity');
			}
			var c = cfg.tiers.conversion;
			if (c && q) {
				q = c[0] === '/' ? q / c[1] : q * c[1];
				if (c[2] !== null && c[2] !== undefined) {
					q = round(q, parseInt(c[2], 10));
				}
			}
			return q;
		}
		if (cfg.variable) {
			if ($('#vlength_qty_area').length) {
				return (val('#vlength_qty_area') + val('#double_length_fractional_quantity')) * (val('#vwidth_qty_area') + val('#double_width_fractional_quantity'));
			}
			if ($('#vlength_qty_vol').length) {
				return round((val('#vheight_qty_vol') + val('#triple_height_fractional_quantity')) / 12 * val('#vlength_qty_vol') * val('#vwidth_qty_vol') / 27, 3);
			}
			return 0;
		}
		if (type === 'area_lw') {
			return (val('#length_qty_area') + val('#lw_length_fractional_quantity')) * (val('#width_qty_area') + val('#lw_width_fractional_quantity'));
		}
		if (type === 'wall') {
			return (val('#length_qty_wall') + val('#wall_length_fractional_quantity')) * (val('#width_qty_wall') + val('#wall_width_fractional_quantity'));
		}
		if (type === 'volumeadv') {
			return round((val('#height_qty_vol') + val('#vol_height_fractional_quantity')) / 12 * val('#width_qty_vol') * val('#length_qty_vol') / 27, 3);
		}
		return 0;
	}

	function tiers() {
		var $box = $('.apc-tiers');
		if (!$box.length || !cfg.tiers) {
			return;
		}
		var ranges = cfg.tiers.ranges || [];
		var last = null;
		var $save = $box.find('.apc-tiers__save');
		var $amount = $box.find('.apc-tiers__save-amount');
		var $status = $box.find('.apc-tiers__status');

		var update = function () {
			var q = measured(), active = -1;
			if (q > 0) {
				$.each(ranges, function (i, r) {
					if (q >= r.start && q <= r.end) {
						active = i; // Last match wins, like the server.
					}
				});
			}
			$box.find('.apc-tier').each(function () {
				var on = parseInt($(this).attr('data-apc-tier'), 10) === active;
				$(this).toggleClass('is-active', on).attr('aria-current', on ? 'true' : null);
			});

			var r = active >= 0 ? ranges[active] : null;
			var saved = r && r.sale !== null && r.regular !== null && r.regular > r.sale ? (r.regular - r.sale) * q : 0;
			if (saved > 0) {
				$amount.text(formatPrice(saved));
				$save.prop('hidden', false);
			} else {
				$amount.text('');
				$save.prop('hidden', true);
			}
			if (active !== last) {
				last = active;
				$status.text(active >= 0 ? sprintf(i18n.active, $.trim($box.find('.apc-tier[data-apc-tier="' + active + '"]').find('.apc-tier__range, th').first().text())) : '');
			}
		};

		var timer = null;
		var schedule = function () {
			window.clearTimeout(timer);
			timer = window.setTimeout(update, 30);
		};
		$(document).on('input change keyup', 'form.cart input, form.cart select', schedule);
		$(document).on('click', 'form.cart .plus, form.cart .minus, form.cart .apc-stepper__btn', schedule);
		$(document).on('found_variation reset_data show_variation', 'form.variations_form', schedule);
		update();
	}

	/*
	 * Slider and stepper change the value quickly. The legacy price requests have no ordering, so an
	 * older answer could arrive last and overwrite the price: keep only the newest request per action.
	 */
	function latestPriceOnly() {
		var pending = {};
		$.ajaxPrefilter(function (options, original, jqXHR) {
			var data = original && original.data;
			var action = data && typeof data === 'object' ? String(data.action || '') : '';
			if (!/_action_ajax$|^variable_[a-z0-9]+_product_action$/.test(action)) {
				return;
			}
			if (pending[action]) {
				pending[action].abort();
			}
			pending[action] = jqXHR;
			jqXHR.always(function () {
				if (pending[action] === jqXHR) {
					delete pending[action];
				}
			});
		});
	}

	if (cfg.kind === 'classic' && cfg.style !== 'box') {
		latestPriceOnly();
	}

	$(function () {
		if (cfg.kind === 'classic') {
			classicInputs();
			tiers();
		} else if (cfg.steppers) {
			formulaSteppers();
		}
	});
}(window.jQuery));
