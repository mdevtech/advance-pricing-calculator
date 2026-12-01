/**
 * Safe formula evaluator for the live price (same grammar as Include/calculator/class-apc-formula.php).
 * No eval(). Exposes window.APCFormula = { evaluate, validate, variables, isValidName, price, conditionsMet }.
 */
(function (root) {
	'use strict';

	var FUNCTIONS = { round: [1, 2], ceil: [1, 1], floor: [1, 1], min: [1, 20], max: [1, 20], abs: [1, 1], sqrt: [1, 1], pow: [2, 2], 'if': [3, 3] };
	var RESERVED = ['round', 'ceil', 'floor', 'min', 'max', 'abs', 'sqrt', 'pow', 'if', 'price', 'quantity'];
	var i18n = (root.apcFormulaI18n || {});

	function msg(key, fallback, value) {
		var text = i18n[key] || fallback;
		return value === undefined ? text : text.replace('%s', value);
	}

	function FormulaError(message) {
		this.message = message;
	}

	function tokenize(formula) {
		var tokens = [], s = String(formula || ''), i = 0, m, c, two;
		while (i < s.length) {
			c = s.charAt(i);
			if (/\s/.test(c)) { i++; continue; }
			if (/[0-9]/.test(c) || (c === '.' && /[0-9]/.test(s.charAt(i + 1)))) {
				m = /^(\d*\.?\d+(?:[eE][+-]?\d+)?|\d+\.?)/.exec(s.slice(i));
				tokens.push(['num', m[0]]); i += m[0].length; continue;
			}
			if (/[A-Za-z_]/.test(c)) {
				m = /^[A-Za-z_][A-Za-z0-9_]*/.exec(s.slice(i));
				tokens.push(['name', m[0]]); i += m[0].length; continue;
			}
			two = s.substr(i, 2);
			if (two === '<=' || two === '>=' || two === '==' || two === '!=') { tokens.push(['op', two]); i += 2; continue; }
			if ('+-*/%^(),<>'.indexOf(c) !== -1) { tokens.push(['op', c]); i++; continue; }
			throw new FormulaError(msg('badChar', 'Character "%s" is not allowed in the formula.', c));
		}
		return tokens;
	}

	function Parser(tokens, vars) {
		this.t = tokens; this.p = 0; this.v = vars;
	}
	Parser.prototype.peek = function (op) { var k = this.t[this.p]; return !!k && k[0] === 'op' && k[1] === op; };
	Parser.prototype.expect = function (op) {
		if (!this.peek(op)) { throw new FormulaError(msg('missing', 'Missing "%s" in the formula.', op)); }
		this.p++;
	};
	Parser.prototype.comparison = function () {
		var left = this.additive(), ops = ['<=', '>=', '==', '!=', '<', '>'], k, op, right;
		for (k = 0; k < ops.length; k++) {
			op = ops[k];
			if (this.peek(op)) {
				this.p++; right = this.additive();
				switch (op) {
					case '<=': return left <= right ? 1 : 0;
					case '>=': return left >= right ? 1 : 0;
					case '==': return Math.abs(left - right) < 1e-9 ? 1 : 0;
					case '!=': return Math.abs(left - right) >= 1e-9 ? 1 : 0;
					case '<': return left < right ? 1 : 0;
					default: return left > right ? 1 : 0;
				}
			}
		}
		return left;
	};
	Parser.prototype.additive = function () {
		var v = this.term(), op;
		while (this.peek('+') || this.peek('-')) { op = this.t[this.p][1]; this.p++; v = op === '+' ? v + this.term() : v - this.term(); }
		return v;
	};
	Parser.prototype.term = function () {
		var v = this.unary(), op, r;
		while (this.peek('*') || this.peek('/') || this.peek('%')) {
			op = this.t[this.p][1]; this.p++; r = this.unary();
			if (op === '*') { v = v * r; continue; }
			if (r === 0) { throw new FormulaError(msg('divZero', 'Division by zero.')); }
			v = op === '/' ? v / r : v % r;
		}
		return v;
	};
	Parser.prototype.unary = function () {
		if (this.peek('-')) { this.p++; return -this.unary(); }
		if (this.peek('+')) { this.p++; return this.unary(); }
		return this.power();
	};
	Parser.prototype.power = function () {
		var b = this.primary();
		if (this.peek('^')) { this.p++; return Math.pow(b, this.unary()); }
		return b;
	};
	Parser.prototype.primary = function () {
		var k = this.t[this.p], v;
		if (!k) { throw new FormulaError(msg('early', 'The formula ends too early.')); }
		if (k[0] === 'num') { this.p++; return parseFloat(k[1]); }
		if (k[0] === 'op' && k[1] === '(') { this.p++; v = this.comparison(); this.expect(')'); return v; }
		if (k[0] === 'name') {
			this.p++;
			if (this.peek('(')) { return this.call(k[1]); }
			if (!Object.prototype.hasOwnProperty.call(this.v, k[1])) { throw new FormulaError(msg('unknownField', 'Unknown field "%s".', k[1])); }
			return parseFloat(this.v[k[1]]) || 0;
		}
		throw new FormulaError(msg('unexpected', 'Unexpected "%s" in the formula.', k[1]));
	};
	Parser.prototype.call = function (name) {
		var key = name.toLowerCase(), args = [], lim;
		if (!FUNCTIONS[key]) { throw new FormulaError(msg('unknownFunc', 'Unknown function "%s".', name)); }
		this.expect('(');
		if (!this.peek(')')) {
			args.push(this.comparison());
			while (this.peek(',')) { this.p++; args.push(this.comparison()); }
		}
		this.expect(')');
		lim = FUNCTIONS[key];
		if (args.length < lim[0] || args.length > lim[1]) { throw new FormulaError(msg('argCount', 'Wrong number of values in %s().', key)); }
		switch (key) {
			case 'round': var f = Math.pow(10, args.length > 1 ? parseInt(args[1], 10) : 0); return roundHalfUp(args[0] * f) / f;
			case 'ceil': return Math.ceil(args[0]);
			case 'floor': return Math.floor(args[0]);
			case 'min': return Math.min.apply(null, args);
			case 'max': return Math.max.apply(null, args);
			case 'abs': return Math.abs(args[0]);
			case 'sqrt': if (args[0] < 0) { throw new FormulaError(msg('sqrtNeg', 'Square root of a negative number.')); } return Math.sqrt(args[0]);
			case 'pow': return Math.pow(args[0], args[1]);
			default: return args[0] !== 0 ? args[1] : args[2];
		}
	};

	// PHP round() rounds half away from zero.
	function roundHalfUp(x) { return x < 0 ? -Math.round(-x) : Math.round(x); }

	function evaluate(formula, vars) {
		var tokens = tokenize(formula), p, v;
		if (!tokens.length) { throw new FormulaError(msg('empty', 'The formula is empty.')); }
		p = new Parser(tokens, vars || {});
		v = p.comparison();
		if (p.p < tokens.length) { throw new FormulaError(msg('unexpected', 'Unexpected "%s" in the formula.', tokens[p.p][1])); }
		if (!isFinite(v)) { throw new FormulaError(msg('nan', 'The formula result is not a number.')); }
		return v;
	}

	function variables(formula) {
		var tokens = tokenize(formula), out = [], k;
		for (k = 0; k < tokens.length; k++) {
			if (tokens[k][0] === 'name' && !(tokens[k + 1] && tokens[k + 1][0] === 'op' && tokens[k + 1][1] === '(') && out.indexOf(tokens[k][1]) === -1) {
				out.push(tokens[k][1]);
			}
		}
		return out;
	}

	function validate(formula, names) {
		try {
			var used = variables(formula), vars = {}, k;
			for (k = 0; k < used.length; k++) {
				if (names.indexOf(used[k]) === -1) { return msg('unknownFieldList', 'Unknown field "%s". Use one of the field names listed.', used[k]); }
			}
			for (k = 0; k < names.length; k++) { vars[names[k]] = 1; }
			evaluate(formula, vars);
		} catch (e) {
			return e.message || String(e);
		}
		return true;
	}

	function isValidName(name) {
		return /^[A-Za-z_][A-Za-z0-9_]{0,39}$/.test(name) && RESERVED.indexOf(String(name).toLowerCase()) === -1;
	}

	/**
	 * Total price, same as APC_Calculator::price(): fields in `percentNames` are not formula variables;
	 * their values are percentages added to the (non-negative) formula result.
	 */
	function price(formula, vars, percentNames) {
		var values = {}, percent = 0, total, k;
		for (k in vars) {
			if (Object.prototype.hasOwnProperty.call(vars, k)) { values[k] = vars[k]; }
		}
		for (k = 0; k < (percentNames || []).length; k++) {
			percent += parseFloat(values[percentNames[k]]) || 0;
			delete values[percentNames[k]];
		}
		total = Math.max(0, evaluate(formula, values));
		return percent !== 0 ? Math.max(0, total * (1 + percent / 100)) : total;
	}

	/**
	 * Show/hide rules of a field (same logic as APC_Calculator::conditions_met()).
	 * values: name => condition value of the fields above (null = empty or hidden).
	 */
	function conditionsMet(conditions, values) {
		var rules = conditions && conditions.rules, any, k, r, v, t, ok;
		if (!rules || !rules.length) {
			return true;
		}
		any = conditions.match === 'any';
		for (k = 0; k < rules.length; k++) {
			r = rules[k];
			v = Object.prototype.hasOwnProperty.call(values, r.field) ? values[r.field] : null;
			t = (r.value === '' || r.value === null || r.value === undefined) ? NaN : parseFloat(r.value);
			if (v === null || v === undefined || isNaN(v) || isNaN(t)) {
				ok = r.op === 'not';
			} else if (r.op === 'not') {
				ok = Math.abs(v - t) >= 1e-9;
			} else if (r.op === 'gt') {
				ok = v > t;
			} else if (r.op === 'lt') {
				ok = v < t;
			} else {
				ok = Math.abs(v - t) < 1e-9;
			}
			if (any && ok) {
				return true;
			}
			if (!any && !ok) {
				return false;
			}
		}
		return !any;
	}

	root.APCFormula = { evaluate: evaluate, validate: validate, variables: variables, isValidName: isValidName, price: price, conditionsMet: conditionsMet, FormulaError: FormulaError };
}(window));
