/**
 * Calculator editor (post type apc_calculator): Fields, Formula and Test boxes.
 * The whole config is written as JSON into #apc-config-json; the server sanitizes it.
 */
(function ($) {
	'use strict';

	var D = window.apcCalcAdmin;
	var F = window.APCFormula;
	if (!D || !F || !document.getElementById('apc-fields-list')) {
		return;
	}

	var S = D.strings || {};
	var TYPES = D.types || {};
	var RESERVED = ['round', 'ceil', 'floor', 'min', 'max', 'abs', 'sqrt', 'pow', 'if', 'price', 'quantity'];
	var FUNCTIONS = [
		['round( )', 'round(', ')'],
		['ceil( )', 'ceil(', ')'],
		['floor( )', 'floor(', ')'],
		['min( )', 'min(', ')'],
		['max( )', 'max(', ')'],
		['if( , , )', 'if(', ', , )']
	];

	var $list = $('#apc-fields-list');
	var $json = $('#apc-config-json');
	var $formula = $('#apc-formula');
	var $resultLabel = $('#apc-result-label');
	var uidSeq = 0;
	var MAX_RULES = 3;
	var OPS = { is: S.opIs, not: S.opNot, gt: S.opGt, lt: S.opLt };
	var removed = null;

	var state = {
		fields: [],
		sample: {}, // uid => value.
		price: ''
	};

	/* ---------- helpers ---------- */

	function str(v) {
		return (v === null || v === undefined) ? '' : String(v);
	}

	function sprintf(text, value) {
		return str(text).replace('%s', value);
	}

	function num(v) {
		var n = parseFloat(str(v).replace(',', '.'));
		return isFinite(n) ? n : 0;
	}

	function formatPrice(n) {
		var dec = parseInt(D.decimals, 10);
		var neg = n < 0;
		var parts;
		dec = isNaN(dec) ? 2 : dec;
		parts = Math.abs(n).toFixed(dec).split('.');
		parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, D.thouSep || '');
		return (neg ? '-' : '') + parts.join(D.decSep || '.');
	}

	function plain(n) {
		var s = String(Math.round(n * 1e10) / 1e10);
		return n < 0 ? '(' + s + ')' : s;
	}

	function tip(text) {
		return $('<span class="woocommerce-help-tip" tabindex="0"></span>').attr({ 'aria-label': text, 'data-tip': text });
	}

	function initTips($ctx) {
		if ($.fn.tipTip) {
			$ctx.find('.woocommerce-help-tip').tipTip({ attribute: 'data-tip', fadeIn: 50, fadeOut: 50, delay: 200, keepAlive: true });
		}
	}

	function cell(id, labelText, tipText, $input, cls) {
		var $c = $('<div class="apc-cell"></div>').addClass(cls || '');
		var $l = $('<label></label>').attr('for', id).text(labelText);
		$input.attr('id', id);
		$c.append($('<div class="apc-cell__label"></div>').append($l, tipText ? tip(tipText) : null), $input);
		return $c;
	}

	function textInput(key, value, extra) {
		return $('<input type="text" class="apc-input" />').attr('data-key', key).val(str(value)).attr(extra || {});
	}

	function numberInput(key, value) {
		return $('<input type="number" step="any" class="apc-input" />').attr('data-key', key).val(str(value));
	}

	function byUid(uid) {
		var k;
		for (k = 0; k < state.fields.length; k++) {
			if (state.fields[k].uid === uid) {
				return state.fields[k];
			}
		}
		return null;
	}

	function isChoice(type) {
		return type === 'dropdown' || type === 'radio' || type === 'swatch';
	}

	/** Field adds a percentage of the total instead of being a formula variable. */
	function isPercent(f) {
		return f.price_mode === 'percent' && (isChoice(f.type) || f.type === 'checkbox');
	}

	function percentText(n) {
		return (n > 0 ? '+' : '') + plain(n).replace(/[()]/g, '') + '%';
	}

	function isReserved(name) {
		return RESERVED.indexOf(String(name).toLowerCase()) !== -1;
	}

	/** Problem with a field name, or ''. */
	function nameError(f) {
		var k;
		if (f.name === '') {
			return S.nameEmpty;
		}
		if (!/^[A-Za-z_][A-Za-z0-9_]{0,39}$/.test(f.name)) {
			return S.nameInvalid;
		}
		if (isReserved(f.name)) {
			return S.nameReserved;
		}
		for (k = 0; k < state.fields.length; k++) {
			if (state.fields[k] === f) {
				break; // Only later duplicates are marked, as on the server.
			}
			if (state.fields[k].name === f.name) {
				return S.nameDuplicate;
			}
		}
		return '';
	}

	function validFields() {
		return state.fields.filter(function (f) {
			return nameError(f) === '';
		});
	}

	/** Valid fields that are formula variables (not "percent of total"). */
	function formulaFields() {
		return validFields().filter(function (f) {
			return !isPercent(f);
		});
	}

	/** Name from a label: "Setup fee" -> "SetupFee". */
	function suggestName(label, self) {
		var base = str(label);
		var name, candidate, n, taken;
		if (base.normalize) {
			base = base.normalize('NFD').replace(/[̀-ͯ]/g, '');
		}
		name = base.split(/[^A-Za-z0-9]+/).filter(Boolean).map(function (w) {
			return w.charAt(0).toUpperCase() + w.slice(1);
		}).join('');
		if (name === '') {
			return '';
		}
		if (/^[0-9]/.test(name)) {
			name = 'Field' + name;
		}
		if (isReserved(name)) {
			name += 'Value';
		}
		name = name.slice(0, 36);
		taken = function (c) {
			return state.fields.some(function (f) {
				return f !== self && f.name === c;
			});
		};
		candidate = name;
		n = 2;
		while (taken(candidate)) {
			candidate = name + n;
			n++;
		}
		return candidate;
	}

	function newField(data) {
		data = data || {};
		uidSeq++;
		return {
			uid: 'f' + uidSeq,
			name: str(data.name),
			label: str(data.label),
			type: TYPES[data.type] ? data.type : 'number',
			unit: str(data.unit),
			min: str(data.min),
			max: str(data.max),
			step: str(data.step),
			'default': str(data['default']),
			required: data.required === undefined ? true : !!data.required,
			value: str(data.value),
			price_mode: data.price_mode === 'percent' ? 'percent' : 'value',
			options: $.isArray(data.options) ? data.options.map(function (o) {
				return { label: str(o.label), value: str(o.value), image: parseInt(o.image, 10) || 0 };
			}) : [],
			conditions: {
				match: data.conditions && data.conditions.match === 'any' ? 'any' : 'all',
				rules: (data.conditions && $.isArray(data.conditions.rules)) ? data.conditions.rules.slice(0, MAX_RULES).map(function (r) {
					return { field: str(r.field), op: OPS[r.op] ? r.op : 'is', value: str(r.value) };
				}) : []
			},
			nameEdited: str(data.name) !== ''
		};
	}

	/* ---------- field rows ---------- */

	function summary(f) {
		var $s = $('<span class="apc-field__summary"></span>');
		$s.append($('<span class="apc-field__title"></span>').text(f.label || S.noLabel));
		if (f.name) {
			$s.append(' ', $('<code class="apc-field__name"></code>').text(f.name));
		}
		$s.append(' ', $('<span class="apc-field__type"></span>').text(TYPES[f.type] || ''));
		return $s;
	}

	function optionsTable(f) {
		var base = 'apc-' + f.uid + '-opt-';
		var $wrap = $('<div class="apc-options"></div>');
		var $table = $('<table class="widefat striped apc-options__table"></table>');
		var $head = $('<thead><tr></tr></thead>');
		var $body = $('<tbody></tbody>');
		var swatch = f.type === 'swatch';
		var valueText = isPercent(f) ? S.optionPercent : S.optionValue;

		$head.find('tr').append(
			swatch ? $('<th scope="col" class="apc-options__image"></th>').text(S.optionImage) : null,
			$('<th scope="col"></th>').text(S.optionLabel),
			$('<th scope="col"></th>').append(document.createTextNode(valueText + ' '), tip(isPercent(f) ? S.optionPctTip : S.optionValueTip)),
			$('<th scope="col" class="apc-options__actions"><span class="screen-reader-text"></span></th>').find('span').text(S.removeOption).end()
		);

		if (!f.options.length) {
			$body.append($('<tr class="apc-options__empty"><td></td></tr>').find('td').attr('colspan', swatch ? 4 : 3).text(S.noOptions).end());
		}
		f.options.forEach(function (o, i) {
			var $tr = $('<tr></tr>').attr('data-index', i);
			var src = o.image && D.images ? D.images[o.image] : '';
			if (swatch) {
				$tr.append(
					$('<td class="apc-options__image"></td>').attr('data-colname', S.optionImage).append(
						src ? $('<img class="apc-swatch-thumb" alt="" width="40" height="40" />').attr('src', src) : $('<span class="apc-swatch-thumb apc-swatch-thumb--empty" aria-hidden="true"></span>'),
						$('<button type="button" class="button button-small apc-choose-image"></button>')
							.text(src ? S.changeImage : S.chooseImage)
							.attr('aria-label', (src ? S.changeImage : S.chooseImage) + ': ' + (o.label || (i + 1))),
						src ? $('<button type="button" class="button-link apc-icon-button apc-remove-image"></button>')
							.attr('aria-label', S.removeImage + ': ' + (o.label || (i + 1)))
							.append('<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>') : null
					)
				);
			}
			$tr.append(
				$('<td></td>').attr('data-colname', S.optionLabel).append(
					$('<label class="screen-reader-text"></label>').attr('for', base + i + '-label').text(S.optionLabel),
					$('<input type="text" class="apc-input" />').attr({ id: base + i + '-label', 'data-opt-key': 'label' }).val(o.label)
				),
				$('<td></td>').attr('data-colname', S.optionValue).append(
					$('<label class="screen-reader-text"></label>').attr('for', base + i + '-value').text(valueText),
					$('<input type="number" step="any" class="apc-input" />').attr({ id: base + i + '-value', 'data-opt-key': 'value' }).val(o.value)
				),
				$('<td class="apc-options__actions"></td>').append(
					$('<button type="button" class="button-link apc-icon-button apc-remove-option"></button>')
						.attr('aria-label', S.removeOption + ' ' + (i + 1))
						.append('<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>')
				)
			);
			$body.append($tr);
		});

		$table.append($head, $body);
		$wrap.append(
			$('<div class="apc-options__title"></div>').text(S.options),
			$table,
			$('<p class="apc-options__footer"></p>').append($('<button type="button" class="button apc-add-option"></button>').text(S.addOption))
		);
		return $wrap;
	}

	function typeSelect(f) {
		var $sel = $('<select class="apc-input"></select>').attr('data-key', 'type');
		$.each(TYPES, function (key, text) {
			$sel.append($('<option></option>').val(key).text(text));
		});
		return $sel.val(f.type);
	}

	function modeSelect(f) {
		return $('<select class="apc-input"></select>').attr('data-key', 'price_mode').append(
			$('<option value="value"></option>').text(S.modeValue),
			$('<option value="percent"></option>').text(S.modePercent)
		).val(f.price_mode);
	}

	/* ---------- show/hide conditions (GAP-09) ---------- */

	/** Fields a rule of f may use: the fields above it, except fixed values. */
	function conditionTargets(f) {
		var i = state.fields.indexOf(f);
		return state.fields.slice(0, i < 0 ? 0 : i).filter(function (g) {
			return g.type !== 'hidden';
		});
	}

	function fieldText(g) {
		return (g.label || S.noLabel) + (g.name ? ' (' + g.name + ')' : '');
	}

	function defaultRuleValue(target) {
		if (target && isChoice(target.type)) {
			return target.options.length ? '0' : '';
		}
		return (target && target.type === 'checkbox') ? '1' : '';
	}

	/** Comparisons offered for a target field: choices and checkboxes only is / is not. */
	function ruleOps(target) {
		return (target && (isChoice(target.type) || target.type === 'checkbox')) ? ['is', 'not'] : ['is', 'not', 'gt', 'lt'];
	}

	function ruleValueControl(target, r, id) {
		var $c;
		if (target && isChoice(target.type)) {
			$c = $('<select class="apc-input"></select>');
			target.options.forEach(function (o, i) {
				$c.append($('<option></option>').val(String(i)).text(o.label || o.value || String(i + 1)));
			});
		} else if (target && target.type === 'checkbox') {
			$c = $('<select class="apc-input"></select>').append(
				$('<option value="1"></option>').text(S.ticked),
				$('<option value="0"></option>').text(S.notTicked)
			);
		} else {
			$c = $('<input type="number" step="any" class="apc-input" />');
		}
		return $c.attr({ id: id, 'data-cond-key': 'value' }).val(r.value);
	}

	function conditionsBox(f) {
		var base = 'apc-' + f.uid + '-cond-';
		var rules = f.conditions.rules;
		var targets = conditionTargets(f);
		var $wrap = $('<div class="apc-options apc-conditions"></div>');
		var $table, $body, $intro, bad = false;

		if (rules.length) {
			$intro = $('<p class="apc-conditions__intro"></p>');
			if (rules.length > 1) {
				$intro.append(
					$('<label></label>').attr('for', base + 'match').text(S.condShowWhen + ' '),
					$('<select class="apc-input apc-conditions__match"></select>').attr({ id: base + 'match', 'data-cond-match': '1' }).append(
						$('<option value="all"></option>').text(S.condAll),
						$('<option value="any"></option>').text(S.condAny)
					).val(f.conditions.match)
				);
			} else {
				$intro.text(S.condShowOne);
			}

			$table = $('<table class="widefat striped apc-options__table apc-conditions__table"></table>');
			$table.append($('<thead><tr></tr></thead>').find('tr').append(
				$('<th scope="col"></th>').text(S.condField),
				$('<th scope="col"></th>').text(S.condOp),
				$('<th scope="col"></th>').text(S.condValue),
				$('<th scope="col" class="apc-options__actions"><span class="screen-reader-text"></span></th>').find('span').text(S.removeCondition).end()
			).end());
			$body = $('<tbody></tbody>');
			rules.forEach(function (r, i) {
				var target = null, $field = $('<select class="apc-input"></select>'), $op = $('<select class="apc-input"></select>');
				targets.forEach(function (g) {
					if (g.uid === r.field) {
						target = g;
					}
					$field.append($('<option></option>').val(g.uid).text(fieldText(g)));
				});
				if (!target) {
					bad = true;
					$field.prepend($('<option value=""></option>').text(S.choose));
				}
				$field.attr({ id: base + i + '-field', 'data-cond-key': 'field', 'aria-invalid': target ? 'false' : 'true' }).toggleClass('apc-invalid', !target).val(target ? r.field : '');
				ruleOps(target).forEach(function (op) {
					$op.append($('<option></option>').val(op).text(OPS[op]));
				});
				$op.attr({ id: base + i + '-op', 'data-cond-key': 'op' }).val(r.op);
				$body.append($('<tr></tr>').attr('data-index', i).append(
					$('<td></td>').attr('data-colname', S.condField).append($('<label class="screen-reader-text"></label>').attr('for', base + i + '-field').text(S.condField), $field),
					$('<td></td>').attr('data-colname', S.condOp).append($('<label class="screen-reader-text"></label>').attr('for', base + i + '-op').text(S.condOp), $op),
					$('<td></td>').attr('data-colname', S.condValue).append($('<label class="screen-reader-text"></label>').attr('for', base + i + '-value').text(S.condValue), ruleValueControl(target, r, base + i + '-value')),
					$('<td class="apc-options__actions"></td>').append(
						$('<button type="button" class="button-link apc-icon-button apc-remove-condition"></button>')
							.attr('aria-label', S.removeCondition + ' ' + (i + 1))
							.append('<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>')
					)
				));
			});
			$table.append($body);
			$wrap.append(
				$('<div class="apc-options__title"></div>').append(document.createTextNode(S.conditions + ' '), tip(S.conditionsTip)),
				$intro,
				$table,
				bad ? $('<p class="apc-field-error apc-conditions__error"></p>').text(S.condAbove) : null
			);
		}
		if (rules.length < MAX_RULES) {
			$wrap.append($('<p class="apc-options__footer"></p>').append(
				$('<button type="button" class="button apc-add-condition"></button>').text(S.addCondition).prop('disabled', !targets.length),
				!targets.length && !rules.length ? $('<span class="description apc-conditions__none"></span>').text(' ' + S.condNoFields) : null
			));
		}
		return $wrap;
	}

	/** Redraw the rows whose conditions use field f (its label, type or options changed). */
	function refreshDependents(f) {
		state.fields.forEach(function (g) {
			if (g !== f && g.conditions.rules.some(function (r) { return r.field === f.uid; })) {
				replaceRow(g);
			}
		});
	}

	function fieldRow(f, index) {
		var id = 'apc-' + f.uid + '-';
		var t = f.type;
		var isRange = (t === 'number' || t === 'slider');
		var $row = $('<div class="apc-field"></div>').attr('data-uid', f.uid);
		var $head = $('<div class="apc-field__head"></div>');
		var $tools = $('<span class="apc-field__tools"></span>');
		var $grid = $('<div class="apc-grid"></div>');
		var $settings = $('<div class="apc-grid apc-grid--settings"></div>');
		var err = nameError(f);
		var $name;

		$tools.append(
			$('<button type="button" class="button-link apc-icon-button apc-move" data-dir="-1"></button>')
				.attr('aria-label', S.moveUp).prop('disabled', index === 0)
				.append('<span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>'),
			$('<button type="button" class="button-link apc-icon-button apc-move" data-dir="1"></button>')
				.attr('aria-label', S.moveDown).prop('disabled', index === state.fields.length - 1)
				.append('<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>'),
			$('<button type="button" class="button-link button-link-delete apc-remove-field"></button>')
				.attr('aria-label', sprintf(S.removeField, f.label || f.name || S.noLabel))
				.text(S.remove)
		);
		$head.append(
			$('<span class="apc-field__handle dashicons dashicons-menu" aria-hidden="true"></span>').attr('title', S.drag),
			summary(f),
			$tools
		);

		$name = textInput('name', f.name, { spellcheck: 'false', autocomplete: 'off', maxlength: 40, 'aria-describedby': id + 'name-error' });
		$name.addClass('code');

		$grid.append(
			cell(id + 'label', S.label, S.labelTip, textInput('label', f.label)),
			cell(id + 'name', S.name, S.nameTip, $name, 'apc-cell--name').append(
				$('<span class="apc-field-error"></span>').attr('id', id + 'name-error')
			),
			cell(id + 'type', S.type, S.typeTip, typeSelect(f))
		);
		if (isRange) {
			$grid.append(cell(id + 'unit', S.unit, S.unitTip, textInput('unit', f.unit)));
		}

		if (isRange) {
			$settings.append(
				cell(id + 'min', S.min, '', numberInput('min', f.min)),
				cell(id + 'max', S.max, '', numberInput('max', f.max)),
				cell(id + 'step', S.step, S.stepTip, numberInput('step', f.step)),
				cell(id + 'default', S['default'], S.defaultTip, numberInput('default', f['default']))
			);
		}
		if (isChoice(t) || t === 'checkbox') {
			$settings.append(cell(id + 'price_mode', S.priceMode, S.priceModeTip, modeSelect(f)));
		}
		if (t === 'checkbox') {
			$settings.append(isPercent(f) ?
				cell(id + 'value', S.checkedPercent, S.checkedPctTip, numberInput('value', f.value)) :
				cell(id + 'value', S.checkedValue, S.checkedTip, numberInput('value', f.value)));
		}
		if (t === 'hidden') {
			$settings.append(cell(id + 'value', S.fixedValue, S.fixedTip, numberInput('value', f.value)));
		}
		if (isRange || isChoice(t)) {
			$settings.append(
				$('<div class="apc-cell apc-cell--check"></div>').append(
					$('<label class="apc-check"></label>').attr('for', id + 'required').append(
						$('<input type="checkbox" />').attr({ id: id + 'required', 'data-key': 'required' }).prop('checked', f.required),
						document.createTextNode(' ' + S.required)
					),
					tip(S.requiredTip)
				)
			);
		}

		$row.append($head, $('<div class="apc-field__body"></div>').append($grid, $settings.children().length ? $settings : null, isChoice(t) ? optionsTable(f) : null, conditionsBox(f)));
		showNameError($row, err);
		return $row;
	}

	function showNameError($row, err) {
		var $input = $row.find('[data-key="name"]');
		$input.attr('aria-invalid', err ? 'true' : 'false').toggleClass('apc-invalid', !!err);
		$row.find('.apc-field-error').text(err || '');
	}

	function renderFields() {
		$list.empty();
		state.fields.forEach(function (f, i) {
			$list.append(fieldRow(f, i));
		});
		$('#apc-fields-empty').prop('hidden', state.fields.length > 0);
		initTips($list);
		refreshSortable();
	}

	function replaceRow(f) {
		var index = state.fields.indexOf(f);
		var $old = $list.children('[data-uid="' + f.uid + '"]');
		var $new = fieldRow(f, index);
		$old.replaceWith($new);
		initTips($new);
		return $new;
	}

	function refreshSortable() {
		if (!$.fn.sortable) {
			return;
		}
		if ($list.data('ui-sortable')) {
			$list.sortable('refresh');
			return;
		}
		$list.sortable({
			items: '> .apc-field',
			handle: '.apc-field__head',
			cancel: 'button, input, select, textarea, a',
			axis: 'y',
			placeholder: 'apc-field-placeholder',
			forcePlaceholderSize: true,
			tolerance: 'pointer',
			update: function () {
				var order = $list.children('.apc-field').map(function () {
					return $(this).attr('data-uid');
				}).get();
				state.fields.sort(function (a, b) {
					return order.indexOf(a.uid) - order.indexOf(b.uid);
				});
				renderFields();
				refresh();
			}
		});
	}

	function updateRowHeaders() {
		state.fields.forEach(function (f) {
			var $row = $list.children('[data-uid="' + f.uid + '"]');
			$row.find('.apc-field__summary').replaceWith(summary(f));
			$row.find('.apc-remove-field').attr('aria-label', sprintf(S.removeField, f.label || f.name || S.noLabel));
			showNameError($row, nameError(f));
		});
	}

	/* ---------- formula ---------- */

	function insertAtCursor(before, after) {
		var el = $formula.get(0);
		var value = el.value;
		var start = typeof el.selectionStart === 'number' ? el.selectionStart : value.length;
		var end = typeof el.selectionEnd === 'number' ? el.selectionEnd : value.length;
		var selected = value.slice(start, end);
		var prev = value.slice(0, start);
		var next = value.slice(end);
		var caret;

		if (prev !== '' && !/[\s(]$/.test(prev)) {
			before = ' ' + before;
		}
		if (!after && !/^[\s),]/.test(next)) {
			before += ' ';
		}
		el.value = prev + before + selected + (after || '') + next;
		caret = prev.length + before.length + selected.length;
		el.focus();
		el.setSelectionRange(caret, caret);
		refresh();
	}

	function renderChips() {
		var $fields = $('#apc-chips-fields').empty();
		var $fn = $('#apc-chips-functions');
		var names = formulaFields().map(function (f) {
			return f.name;
		});

		if (!names.length) {
			$fields.append($('<span class="description apc-insert__empty"></span>').text(S.noFieldsChips));
		}
		names.forEach(function (name) {
			$fields.append($('<button type="button" class="button button-small apc-chip apc-chip--field"></button>').attr('data-insert', name).text(name));
		});
		$fields.append($('<button type="button" class="button button-small apc-chip apc-chip--field"></button>').attr('data-insert', 'price').text('price'));

		if (!$fn.children().length) {
			FUNCTIONS.forEach(function (fn) {
				$fn.append($('<button type="button" class="button button-small apc-chip apc-chip--func"></button>').attr({ 'data-before': fn[1], 'data-after': fn[2] }).text(fn[0]));
			});
		}
	}

	/** True, or an error message. */
	function formulaCheck() {
		var formula = $.trim($formula.val());
		var names = formulaFields().map(function (f) {
			return f.name;
		});
		var used, k, bad = '';
		if (formula === '') {
			return null;
		}
		try {
			used = F.variables(formula);
		} catch (e) {
			used = [];
		}
		validFields().forEach(function (f) {
			if (!bad && isPercent(f)) {
				for (k = 0; k < used.length; k++) {
					if (used[k] === f.name) {
						bad = sprintf(S.percentInFormula, f.name);
					}
				}
			}
		});
		return bad || F.validate(formula, names.concat(['price']));
	}

	function renderStatus(check) {
		var $s = $('#apc-formula-status').removeClass('is-valid is-error is-empty').empty();
		var hasBadNames = state.fields.some(function (f) {
			return nameError(f) !== '';
		});
		if (check === null) {
			$s.addClass('is-empty').text(S.enterFormula);
			return;
		}
		if (check === true) {
			$s.addClass('is-valid').append('<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>', $('<span></span>').text(S.valid));
		} else {
			$s.addClass('is-error').append('<span class="dashicons dashicons-warning" aria-hidden="true"></span>', $('<span></span>').text(check));
		}
		if (hasBadNames) {
			$s.removeClass('is-valid').addClass('is-error').append(' ', $('<span></span>').text(S.fieldNamesBad));
		}
	}

	/* ---------- test box ---------- */

	function defaultSample(f) {
		if (isChoice(f.type)) {
			return f.options.length ? '0' : '';
		}
		if (f.type === 'checkbox') {
			return '0';
		}
		if (f['default'] !== '') {
			return f['default'];
		}
		return f.min;
	}

	function renderTest() {
		var $box = $('#apc-test-inputs').empty();
		var focused = document.activeElement && $(document.activeElement).closest('#apc-test-inputs').length ? document.activeElement.id : '';

		if (!state.fields.length) {
			$box.append($('<p class="description"></p>').text(S.noTestFields));
		}
		state.fields.forEach(function (f) {
			var id = 'apc-test-' + f.uid;
			var label = (f.label || S.noLabel) + (f.name ? ' (' + f.name + ')' : '');
			var value = state.sample[f.uid];
			var $input;

			if (value === undefined) {
				value = defaultSample(f);
				state.sample[f.uid] = value;
			}
			if (isChoice(f.type)) {
				$input = $('<select class="apc-input"></select>');
				$input.append($('<option value=""></option>').text(S.choose));
				f.options.forEach(function (o, i) {
					var shown = isPercent(f) ? percentText(num(o.value)) : (o.value === '' ? '0' : o.value);
					$input.append($('<option></option>').val(String(i)).text((o.label || o.value) + ' (' + shown + ')'));
				});
				$input.val(str(value));
			} else if (f.type === 'checkbox') {
				$box.append(
					$('<div class="apc-cell apc-cell--check"></div>').append(
						$('<div class="apc-cell__label"></div>').text(label),
						$('<label class="apc-check"></label>').attr('for', id).append(
							$('<input type="checkbox" class="apc-test-input" />').attr({ id: id, 'data-uid': f.uid }).prop('checked', value === '1' || value === 1 || value === true),
							document.createTextNode(' ' + S.ticked)
						)
					)
				);
				return;
			} else if (f.type === 'hidden') {
				$input = $('<input type="text" class="apc-input" readonly />').val(f.value);
			} else {
				$input = $('<input type="number" step="any" class="apc-input" />').val(str(value)).attr({ min: f.min, max: f.max });
			}
			$input.addClass('apc-test-input').attr('data-uid', f.uid);
			$box.append(cell(id, label, '', $input));
		});

		$box.append(cell('apc-test-price', S.priceInput, S.priceTip, $('<input type="number" step="any" class="apc-input apc-test-input" data-uid="price" />').val(state.price)));
		initTips($box);
		if (focused && document.getElementById(focused)) {
			document.getElementById(focused).focus();
		}
	}

	/** Uids of the fields hidden by their conditions with the test values. */
	function testHidden() {
		var cond = {}, hidden = {};
		state.fields.forEach(function (f) {
			var v = state.sample[f.uid];
			cond[f.uid] = null;
			if (!F.conditionsMet(f.conditions, cond)) {
				hidden[f.uid] = true;
				return;
			}
			if (f.type === 'hidden') {
				cond[f.uid] = num(f.value);
			} else if (f.type === 'checkbox') {
				cond[f.uid] = (v === '1' || v === 1 || v === true) ? 1 : 0;
			} else if (isChoice(f.type)) {
				cond[f.uid] = f.options[parseInt(v, 10)] ? parseInt(v, 10) : null;
			} else if (str(v) !== '') {
				cond[f.uid] = num(v);
			}
		});
		return hidden;
	}

	function testVars() {
		var vars = { price: num(state.price) };
		var hidden = testHidden();
		validFields().forEach(function (f) {
			var v = state.sample[f.uid];
			var o;
			if (hidden[f.uid]) {
				vars[f.name] = ((f.type === 'number' || f.type === 'slider') && f['default'] !== '') ? num(f['default']) : 0;
				return;
			}
			switch (f.type) {
				case 'hidden':
					vars[f.name] = num(f.value);
					break;
				case 'checkbox':
					vars[f.name] = (v === '1' || v === 1 || v === true) ? (f.value === '' ? 1 : num(f.value)) : 0;
					break;
				case 'dropdown':
				case 'radio':
				case 'swatch':
					o = f.options[parseInt(v, 10)];
					vars[f.name] = o ? num(o.value) : 0;
					break;
				default:
					vars[f.name] = num(v);
			}
		});
		return vars;
	}

	/** Test inputs of hidden fields are disabled, like on the product page. */
	function showTestHidden() {
		var hidden = testHidden();
		$('#apc-test-inputs .apc-test-input').each(function () {
			var uid = $(this).attr('data-uid');
			if (uid !== 'price' && byUid(uid) && byUid(uid).type !== 'hidden') {
				$(this).prop('disabled', !!hidden[uid]);
			}
		});
	}

	function renderResult(check) {
		var $r = $('#apc-test-result').removeClass('is-error').empty();
		var formula = $.trim($formula.val());
		var vars, result, shown, percentNames, percent = 0;

		if (check !== true) {
			if (check !== null) {
				$r.addClass('is-error').text(S.fixFormula);
			}
			return;
		}
		vars = testVars();
		percentNames = validFields().filter(isPercent).map(function (f) {
			return f.name;
		});
		percentNames.forEach(function (name) {
			percent += vars[name] || 0;
		});
		try {
			result = F.price(formula, vars, percentNames);
		} catch (e) {
			$r.addClass('is-error').text(e.message || String(e));
			return;
		}
		shown = formula.replace(/\b([A-Za-z_][A-Za-z0-9_]*)\b(?!\s*\()/g, function (m) {
			return Object.prototype.hasOwnProperty.call(vars, m) ? plain(vars[m]) : m;
		}).replace(/\*/g, '×').replace(/\s+/g, ' ');
		if (percent !== 0) {
			shown = '(' + $.trim(shown) + ') ' + percentText(percent);
		}

		$r.append(
			$('<span class="apc-test-result__label"></span>').text(S.test),
			' ',
			$('<code class="apc-test-result__expr"></code>').text(shown + ' = '),
			$('<strong class="apc-test-result__value"></strong>').text(formatPrice(result))
		);
		if (result < 0) {
			$r.append($('<span class="apc-test-result__note"></span>').text(' ' + S.negative));
		}
	}

	/* ---------- serialize ---------- */

	function serialize() {
		var sample = {};
		var fields = state.fields.map(function (f) {
			var t = f.type;
			var isRange = (t === 'number' || t === 'slider');
			var out = {
				name: f.name,
				label: f.label,
				type: t,
				unit: isRange ? f.unit : '',
				min: isRange ? f.min : '',
				max: isRange ? f.max : '',
				step: isRange ? f.step : '',
				'default': isRange ? f['default'] : '',
				required: (isRange || isChoice(t)) ? f.required : false,
				value: (t === 'checkbox' || t === 'hidden') ? f.value : '',
				price_mode: isPercent(f) ? 'percent' : 'value',
				options: isChoice(t) ? f.options.map(function (o) {
					var out = { label: o.label, value: o.value };
					if (t === 'swatch') {
						out.image = o.image || 0;
					}
					return out;
				}) : []
			};
			if (f.conditions.rules.length) {
				out.conditions = {
					match: f.conditions.match,
					rules: f.conditions.rules.map(function (r) {
						var target = byUid(r.field);
						return { field: target ? target.name : '', op: r.op, value: r.value };
					})
				};
			}
			return out;
		});
		validFields().forEach(function (f) {
			var v = state.sample[f.uid];
			if (f.type === 'hidden' || v === undefined || v === '') {
				return;
			}
			sample[f.name] = (f.type === 'checkbox') ? ((v === '1' || v === 1 || v === true) ? 1 : 0) : v;
		});
		if (str(state.price) !== '') {
			sample.price = state.price;
		}
		return {
			version: 1,
			fields: fields,
			formula: $formula.val(),
			result_label: $resultLabel.val(),
			sample: sample
		};
	}

	function writeJSON() {
		$json.val(JSON.stringify(serialize()));
	}

	/** Update everything that depends on fields / formula. */
	function refresh(skipTest) {
		var check = formulaCheck();
		renderChips();
		if (!skipTest) {
			renderTest();
		}
		renderStatus(check);
		renderResult(check);
		showTestHidden();
		writeJSON();
	}

	/* ---------- events ---------- */

	$('#apc-add-field').on('click', function () {
		var f = newField({ type: 'number', required: true });
		f.nameEdited = false;
		state.fields.push(f);
		clearUndo();
		renderFields();
		refresh();
		$list.children('[data-uid="' + f.uid + '"]').find('[data-key="label"]').trigger('focus');
	});

	$list.on('input change', '[data-key]', function (e) {
		var $el = $(this);
		var f = byUid($el.closest('.apc-field').attr('data-uid'));
		var key = $el.attr('data-key');
		var $row;
		if (!f) {
			return;
		}
		if (key === 'required') {
			f.required = $el.prop('checked');
			writeJSON();
			return;
		}
		if (key === 'price_mode') {
			if (e.type !== 'change' || f.price_mode === $el.val()) {
				return;
			}
			f.price_mode = $el.val() === 'percent' ? 'percent' : 'value';
			$row = replaceRow(f);
			$row.find('[data-key="price_mode"]').trigger('focus');
			refresh();
			return;
		}
		if (key === 'type') {
			if (e.type !== 'change' || f.type === $el.val()) {
				return;
			}
			f.type = $el.val();
			if (isChoice(f.type) && !f.options.length) {
				f.options.push({ label: '', value: '' });
			}
			delete state.sample[f.uid];
			$row = replaceRow(f);
			$row.find('[data-key="type"]').trigger('focus');
			renderBelow(f);
			refresh();
			return;
		}

		f[key] = $el.val();
		if (key === 'label' && !f.nameEdited) {
			f.name = suggestName(f.label, f);
			$list.children('[data-uid="' + f.uid + '"]').find('[data-key="name"]').val(f.name);
		}
		if (key === 'name') {
			// Cleared name: fill it from the label again on the next label change.
			f.nameEdited = f.name !== '';
		}
		if (key === 'label' || key === 'name') {
			updateRowHeaders();
			refreshDependents(f);
			refresh();
			return;
		}
		if (key === 'min' || key === 'max' || key === 'default' || key === 'value') {
			if (key === 'default' || key === 'min') {
				// Keep a typed test value; only refresh untouched defaults.
				if (state.sample[f.uid] === undefined) {
					state.sample[f.uid] = defaultSample(f);
				}
			}
			refresh();
			return;
		}
		writeJSON();
	});

	$list.on('input change', '[data-opt-key]', function () {
		var $el = $(this);
		var f = byUid($el.closest('.apc-field').attr('data-uid'));
		var i = parseInt($el.closest('tr').attr('data-index'), 10);
		if (!f || !f.options[i]) {
			return;
		}
		f.options[i][$el.attr('data-opt-key')] = $el.val();
		refreshDependents(f);
		refresh();
	});

	$list.on('click', '.apc-add-option', function () {
		var f = byUid($(this).closest('.apc-field').attr('data-uid'));
		var $row;
		if (!f) {
			return;
		}
		f.options.push({ label: '', value: '', image: 0 });
		$row = replaceRow(f);
		$row.find('.apc-options__table tbody tr').last().find('input').first().trigger('focus');
		refreshDependents(f);
		refresh();
	});

	$list.on('click', '.apc-remove-option', function () {
		var f = byUid($(this).closest('.apc-field').attr('data-uid'));
		var i = parseInt($(this).closest('tr').attr('data-index'), 10);
		var $row, $rows;
		if (!f) {
			return;
		}
		f.options.splice(i, 1);
		if (parseInt(state.sample[f.uid], 10) >= f.options.length) {
			state.sample[f.uid] = f.options.length ? '0' : '';
		}
		$row = replaceRow(f);
		$rows = $row.find('.apc-options__table tbody tr[data-index]');
		if ($rows.length) {
			$rows.eq(Math.min(i, $rows.length - 1)).find('.apc-remove-option').trigger('focus');
		} else {
			$row.find('.apc-add-option').trigger('focus');
		}
		refreshDependents(f);
		refresh();
	});

	// Swatch images (WordPress media library).
	$list.on('click', '.apc-choose-image', function () {
		var f = byUid($(this).closest('.apc-field').attr('data-uid'));
		var i = parseInt($(this).closest('tr').attr('data-index'), 10);
		var frame;
		if (!f || !f.options[i] || !window.wp || !wp.media) {
			return;
		}
		frame = wp.media({
			title: S.mediaTitle,
			button: { text: S.mediaButton },
			library: { type: 'image' },
			multiple: false
		});
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var sizes = a.sizes || {};
			D.images = D.images || {};
			D.images[a.id] = (sizes.thumbnail || sizes.medium || sizes.full || {}).url || a.url;
			f.options[i].image = a.id;
			replaceRow(f).find('.apc-options__table tbody tr[data-index="' + i + '"] .apc-choose-image').trigger('focus');
			refresh();
		});
		frame.open();
	});

	$list.on('click', '.apc-remove-image', function () {
		var f = byUid($(this).closest('.apc-field').attr('data-uid'));
		var i = parseInt($(this).closest('tr').attr('data-index'), 10);
		if (!f || !f.options[i]) {
			return;
		}
		f.options[i].image = 0;
		replaceRow(f).find('.apc-options__table tbody tr[data-index="' + i + '"] .apc-choose-image').trigger('focus');
		refresh();
	});

	$list.on('click', '.apc-move', function () {
		var uid = $(this).closest('.apc-field').attr('data-uid');
		var dir = parseInt($(this).attr('data-dir'), 10);
		var f = byUid(uid);
		var i = state.fields.indexOf(f);
		var j = i + dir;
		var $btn;
		if (!f || j < 0 || j >= state.fields.length) {
			return;
		}
		state.fields.splice(i, 1);
		state.fields.splice(j, 0, f);
		renderFields();
		refresh();
		$btn = $list.children('[data-uid="' + uid + '"]').find('.apc-move[data-dir="' + dir + '"]');
		if ($btn.prop('disabled')) {
			$btn = $list.children('[data-uid="' + uid + '"]').find('.apc-move[data-dir="' + (-dir) + '"]');
		}
		$btn.trigger('focus');
	});

	/** Redraw the rows below f (a field's type change adds it to, or drops it from, their condition fields). */
	function renderBelow(f) {
		state.fields.slice(state.fields.indexOf(f) + 1).forEach(replaceRow);
	}

	$list.on('click', '.apc-add-condition', function () {
		var f = byUid($(this).closest('.apc-field').attr('data-uid'));
		var targets, target;
		if (!f || f.conditions.rules.length >= MAX_RULES) {
			return;
		}
		targets = conditionTargets(f);
		target = targets.length ? targets[targets.length - 1] : null;
		f.conditions.rules.push({ field: target ? target.uid : '', op: 'is', value: defaultRuleValue(target) });
		replaceRow(f).find('.apc-conditions__table tbody tr').last().find('select').first().trigger('focus');
		refresh();
	});

	$list.on('click', '.apc-remove-condition', function () {
		var f = byUid($(this).closest('.apc-field').attr('data-uid'));
		var i = parseInt($(this).closest('tr').attr('data-index'), 10);
		var $row, $rows;
		if (!f) {
			return;
		}
		f.conditions.rules.splice(i, 1);
		$row = replaceRow(f);
		$rows = $row.find('.apc-conditions__table tbody tr[data-index]');
		if ($rows.length) {
			$rows.eq(Math.min(i, $rows.length - 1)).find('.apc-remove-condition').trigger('focus');
		} else {
			$row.find('.apc-add-condition').trigger('focus');
		}
		refresh();
	});

	$list.on('change', '[data-cond-match]', function () {
		var f = byUid($(this).closest('.apc-field').attr('data-uid'));
		if (f) {
			f.conditions.match = $(this).val() === 'any' ? 'any' : 'all';
			refresh();
		}
	});

	$list.on('input change', '[data-cond-key]', function (e) {
		var $el = $(this);
		var f = byUid($el.closest('.apc-field').attr('data-uid'));
		var i = parseInt($el.closest('tr').attr('data-index'), 10);
		var key = $el.attr('data-cond-key');
		var r = f ? f.conditions.rules[i] : null;
		if (!r) {
			return;
		}
		if (key === 'field') {
			if (e.type !== 'change' || r.field === $el.val()) {
				return;
			}
			r.field = $el.val();
			r.op = 'is';
			r.value = defaultRuleValue(byUid(r.field));
			replaceRow(f).find('#' + $el.attr('id')).trigger('focus');
		} else {
			r[key] = $el.val();
		}
		refresh();
	});

	function clearUndo() {
		removed = null;
		$('#apc-fields-undo').empty();
	}

	$list.on('click', '.apc-remove-field', function () {
		var f = byUid($(this).closest('.apc-field').attr('data-uid'));
		var i = state.fields.indexOf(f);
		if (!f) {
			return;
		}
		removed = { field: f, index: i, sample: state.sample[f.uid] };
		state.fields.splice(i, 1);
		renderFields();
		refresh();
		$('#apc-fields-undo').empty().append(
			$('<div class="notice notice-info inline apc-undo__notice"></div>').append(
				$('<p></p>').append(
					$('<span></span>').text(sprintf(S.removed, f.label || f.name || S.noLabel)),
					' ',
					$('<button type="button" class="button-link apc-undo__button"></button>').text(S.undo)
				)
			)
		);
		$('#apc-fields-undo .apc-undo__button').trigger('focus');
	});

	$('#apc-fields-undo').on('click', '.apc-undo__button', function () {
		var r = removed;
		if (!r) {
			return;
		}
		state.fields.splice(Math.min(r.index, state.fields.length), 0, r.field);
		state.sample[r.field.uid] = r.sample;
		clearUndo();
		renderFields();
		refresh();
		$list.children('[data-uid="' + r.field.uid + '"]').find('[data-key="label"]').trigger('focus');
	});

	$formula.on('input', function () {
		refresh(true);
	});
	$resultLabel.on('input', writeJSON);

	$('#apc-calc-formula').on('click', '.apc-chip', function () {
		var $b = $(this);
		if ($b.attr('data-insert')) {
			insertAtCursor($b.attr('data-insert'), '');
		} else {
			insertAtCursor($b.attr('data-before'), $b.attr('data-after'));
		}
	});

	$('#apc-test-inputs').on('input change', '.apc-test-input', function () {
		var $el = $(this);
		var uid = $el.attr('data-uid');
		var v = $el.is(':checkbox') ? ($el.prop('checked') ? '1' : '0') : $el.val();
		var check;
		if (uid === 'price') {
			state.price = v;
		} else {
			state.sample[uid] = v;
		}
		check = formulaCheck();
		renderResult(check);
		showTestHidden();
		writeJSON();
	});

	// Make sure the latest state is posted.
	$('#post').on('submit', writeJSON);

	/* ---------- boot ---------- */

	(function boot() {
		var c = D.config || {};
		var sample = (c.sample && typeof c.sample === 'object') ? c.sample : {};
		(c.fields || []).forEach(function (raw) {
			var f = newField(raw);
			state.fields.push(f);
			if (Object.prototype.hasOwnProperty.call(sample, f.name) && f.type !== 'hidden') {
				state.sample[f.uid] = str(sample[f.name]);
			}
		});
		state.price = Object.prototype.hasOwnProperty.call(sample, 'price') ? str(sample.price) : '';
		state.fields.forEach(function (f) {
			f.conditions.rules.forEach(function (r) {
				var target = state.fields.filter(function (g) { return g.name !== '' && g.name === r.field; })[0];
				r.field = target ? target.uid : '';
			});
		});
		renderFields();
		refresh();
	}());
}(jQuery));
