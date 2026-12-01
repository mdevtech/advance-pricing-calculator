/**
 * Calculator templates screen (filter, search, preview dialog) and the extra
 * title buttons on the Calculators list.
 *
 * @package advance-pricing-calculator
 */
(function () {
	'use strict';

	var data = window.apcTemplates || {};
	var i18n = (window.wp && window.wp.i18n) ? window.wp.i18n : null;

	function countText(n) {
		if (i18n) {
			return i18n.sprintf(i18n._n('%s template', '%s templates', n, 'advance-pricing-calculator'), n);
		}
		return String(n);
	}

	/* Calculators list: "Start from template" and "Import" next to "Add new calculator". */
	function titleActions() {
		var actions = data.titleActions || [];
		var anchor = document.querySelector('.wrap > .page-title-action');
		if (!actions.length || !anchor) {
			return;
		}
		var after = anchor;
		actions.forEach(function (a) {
			var link = document.createElement('a');
			link.className = 'page-title-action';
			link.href = a.url;
			link.textContent = a.label;
			after.parentNode.insertBefore(link, after.nextSibling);
			after.parentNode.insertBefore(document.createTextNode(' '), link);
			after = link;
		});
	}

	/* Templates screen. */
	function library() {
		var root = document.querySelector('.apc-tpl');
		if (!root) {
			return;
		}
		var cards = Array.prototype.slice.call(root.querySelectorAll('.apc-tpl-card'));
		var filters = Array.prototype.slice.call(root.querySelectorAll('.apc-tpl__filter'));
		var search = root.querySelector('#apc-tpl-search');
		var count = root.querySelector('#apc-tpl-count');
		var empty = root.querySelector('.apc-tpl__empty');
		var state = { category: '', query: '' };

		function apply() {
			var shown = 0;
			var words = state.query.split(/\s+/).filter(Boolean);
			cards.forEach(function (card) {
				var text = card.getAttribute('data-search') || '';
				var ok = (!state.category || card.getAttribute('data-category') === state.category) &&
					words.every(function (w) { return text.indexOf(w) !== -1; });
				card.hidden = !ok;
				if (ok) {
					shown++;
				}
			});
			if (count) {
				count.textContent = countText(shown);
			}
			if (empty) {
				empty.hidden = shown !== 0;
			}
		}

		filters.forEach(function (btn) {
			btn.addEventListener('click', function () {
				state.category = btn.getAttribute('data-category') || '';
				filters.forEach(function (b) {
					var on = b === btn;
					b.classList.toggle('button-primary', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				apply();
			});
		});

		if (search) {
			search.addEventListener('input', function () {
				state.query = search.value.trim().toLowerCase();
				apply();
			});
			// Enter must not submit anything.
			search.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
				}
			});
		}

		preview(root);
	}

	/* Live preview inside the dialog: same maths as the product page (APCFormula). */
	function money(n) {
		var m = (window.apcTemplates && window.apcTemplates.money) || { symbol: '$', format: '%1$s%2$s', decimals: 2, dec: '.', thou: ',' };
		var parts = Math.abs(n).toFixed(m.decimals).split('.');
		parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, m.thou);
		var num = (n < 0 ? '-' : '') + parts.join(m.dec);
		return m.format.replace('%1$s', m.symbol).replace('%2$s', num).replace(/&nbsp;/g, '\u00a0');
	}

	function live(box) {
		var cfg, priceEl, errEl;
		if (!box || !window.APCFormula) {
			return;
		}
		try {
			cfg = JSON.parse(box.getAttribute('data-config'));
		} catch (e) {
			return;
		}
		priceEl = box.querySelector('.apc-tpl-live__price');
		errEl = box.querySelector('.apc-tpl-live__error');

		function control(name) {
			return box.querySelector('[data-name="' + name + '"]');
		}

		function run() {
			var values = {}, cond = {}, percent = [], missing = '', total;
			cfg.fields.forEach(function (f) {
				var el = control(f.name), wrap = box.querySelector('[data-field="' + f.name + '"]'), raw, n;
				var shown = window.APCFormula.conditionsMet(f.conditions, cond);
				if (wrap) {
					wrap.hidden = !shown;
				}
				if (f.percent) {
					percent.push(f.name);
				}
				if (!shown) {
					values[f.name] = f.hidden;
					cond[f.name] = null;
					return;
				}
				if (f.type === 'hidden') {
					values[f.name] = parseFloat(f.value) || 0;
					cond[f.name] = values[f.name];
				} else if (f.type === 'checkbox') {
					values[f.name] = el && el.checked ? (f.value === '' ? 1 : parseFloat(f.value) || 0) : 0;
					cond[f.name] = el && el.checked ? 1 : 0;
				} else if (f.type === 'dropdown' || f.type === 'radio' || f.type === 'swatch') {
					raw = el ? el.value : '';
					n = raw === '' ? -1 : parseInt(raw, 10);
					values[f.name] = n >= 0 && n < f.options.length ? f.options[n] : 0;
					cond[f.name] = n >= 0 ? n : null;
					if (n < 0 && f.required && !missing) {
						missing = f.name;
					}
				} else {
					raw = el ? String(el.value).replace(',', '.') : '';
					n = parseFloat(raw);
					values[f.name] = isNaN(n) ? 0 : n;
					cond[f.name] = isNaN(n) ? null : n;
					if (raw === '' && f.required && !missing) {
						missing = f.name;
					}
				}
			});
			var priceInput = control('price');
			values.price = priceInput ? (parseFloat(priceInput.value) || 0) : 0;
			if (missing) {
				priceEl.textContent = '\u2014';
				errEl.textContent = i18n ? i18n.__('Fill in all required fields to see the price.', 'advance-pricing-calculator') : 'Fill in all required fields to see the price.';
				return;
			}
			try {
				total = window.APCFormula.price(cfg.formula, values, percent);
			} catch (e) {
				priceEl.textContent = '\u2014';
				errEl.textContent = e && e.message ? e.message : '';
				return;
			}
			errEl.textContent = '';
			priceEl.textContent = money(total);
			priceEl.classList.remove('is-updated');
			void priceEl.offsetWidth; // Restart the short highlight animation.
			priceEl.classList.add('is-updated');
		}

		box.addEventListener('input', run);
		box.addEventListener('change', run);
		run();
	}

	function preview(root) {
		var dialog = root.querySelector('#apc-tpl-modal');
		if (!dialog || typeof dialog.showModal !== 'function') {
			Array.prototype.forEach.call(root.querySelectorAll('.apc-tpl-card__preview'), function (b) {
				b.hidden = true;
			});
			return;
		}
		var body = dialog.querySelector('.apc-tpl-modal__body');
		var title = dialog.querySelector('.apc-tpl-modal__title');
		var input = dialog.querySelector('.apc-tpl-modal__use input[name="template"]');
		var useBtn = dialog.querySelector('.apc-tpl-modal__use button');
		var closeBtn = dialog.querySelector('.apc-tpl-modal__close');
		var opener = null;

		function open(btn) {
			var id = btn.getAttribute('data-template');
			var tpl = document.getElementById('apc-tpl-preview-' + id);
			if (!tpl) {
				return;
			}
			opener = btn;
			title.textContent = btn.getAttribute('data-name') || '';
			while (body.firstChild) {
				body.removeChild(body.firstChild);
			}
			body.appendChild(document.importNode(tpl.content, true));
			live(body.querySelector('.apc-tpl-live'));
			body.scrollTop = 0;
			input.value = id;
			useBtn.removeAttribute('aria-label');
			dialog.showModal();
			closeBtn.focus();
		}

		root.addEventListener('click', function (e) {
			var btn = e.target.closest ? e.target.closest('.apc-tpl-card__preview') : null;
			if (btn) {
				open(btn);
			}
		});

		dialog.addEventListener('click', function (e) {
			// Close buttons, or a click on the backdrop (outside the dialog box).
			if (e.target.closest('[data-apc-close]')) {
				dialog.close();
				return;
			}
			if (e.target === dialog) {
				var r = dialog.getBoundingClientRect();
				if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) {
					dialog.close();
				}
			}
		});

		dialog.addEventListener('close', function () {
			if (opener && document.body.contains(opener)) {
				opener.focus();
			}
			opener = null;
		});
	}

	function init() {
		titleActions();
		library();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}());
