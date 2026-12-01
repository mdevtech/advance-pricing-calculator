/**
 * Edit from cart (product page).
 * - Classic measurement forms: send the typed values (by element ID) with add to cart, so the
 *   form can be filled again exactly when the item is edited from the cart.
 * - Edit mode: fill the form from the cart item (classic fields, fractions, formula calculator fields, quantity).
 */
( function ( $ ) {
	'use strict';

	var cfg = window.apcCartEdit || {};

	/* ---------- Capture typed values (classic forms) ---------- */

	var CAPTURE = '.pc_calculator_item_input, #input_qty';

	function capture( form ) {
		var $form = $( form );
		$form.find( 'input.apc-cart-edit-raw' ).remove();
		$form.find( CAPTURE ).each( function () {
			var el = this;
			if ( ! el.id || el.type === 'hidden' || el.type === 'button' || el.disabled ) {
				return;
			}
			var value = $( el ).val();
			if ( value === null || String( value ).trim() === '' ) {
				return;
			}
			$( '<input type="hidden" class="apc-cart-edit-raw" />' )
				.attr( 'name', cfg.rawKey + '[' + el.id + ']' )
				.val( String( value ).trim().slice( 0, 40 ) )
				.appendTo( $form );
		} );
	}

	if ( cfg.classic ) {
		$( document ).on( 'submit', 'form.cart', function () {
			capture( this );
		} );
	}

	/* ---------- Prefill in edit mode ---------- */

	var data = cfg.prefill;
	if ( ! data ) {
		return;
	}

	function num( v ) {
		var n = parseFloat( String( v ).replace( ',', '.' ) );
		return isNaN( n ) ? null : n;
	}

	function fire( el ) {
		var $el = $( el );
		$el.trigger( 'input' ).trigger( 'change' ).trigger( 'keyup' );
	}

	// Select the option whose (numeric) value matches.
	function selectValue( el, value ) {
		var want = num( value ), found = null;
		$( el ).find( 'option' ).each( function () {
			if ( this.value === String( value ) || ( want !== null && this.value !== '' && Math.abs( num( this.value ) - want ) < 0.0001 ) ) {
				found = this.value;
				return false;
			}
		} );
		if ( found !== null ) {
			$( el ).val( found );
			return true;
		}
		return false;
	}

	// Stored total = whole number + fraction (items added before typed values were kept): split it again.
	function splitFraction( el, value ) {
		var $sel = $( el ).closest( '.price_fractional_div, .pc-form-group, td' ).find( 'select[name$="fractional_quantity"]' ).first();
		var n = num( value );
		if ( ! $sel.length || n === null || data.byId[ $sel.attr( 'id' ) ] !== undefined ) {
			return false;
		}
		var whole = Math.floor( n + 1e-9 ), frac = n - whole;
		if ( frac < 0.0001 ) {
			return false;
		}
		if ( selectValue( $sel[ 0 ], frac ) ) {
			$( el ).val( String( whole ) );
			fire( el );
			fire( $sel[ 0 ] );
			return true;
		}
		return false;
	}

	function fillClassic() {
		var ids = Object.keys( data.byId || {} );
		// Main inputs first, fraction selects after.
		ids.sort( function ( a, b ) {
			return ( /fractional/.test( a ) ? 1 : 0 ) - ( /fractional/.test( b ) ? 1 : 0 );
		} );
		ids.forEach( function ( id ) {
			var el = document.getElementById( id );
			if ( ! el ) {
				return;
			}
			var value = data.byId[ id ];
			if ( el.tagName === 'SELECT' ) {
				if ( selectValue( el, value ) ) {
					fire( el );
				}
				return;
			}
			if ( splitFraction( el, value ) ) {
				return;
			}
			$( el ).val( value );
			fire( el );
		} );
	}

	function fillFormula() {
		$( '.apc-calculator' ).each( function () {
			var $calc = $( this );
			$.each( data.apc || {}, function ( name, value ) {
				var $el = $calc.find( '[name="apc_field[' + name + ']"]' );
				if ( ! $el.length ) {
					return;
				}
				if ( $el.is( ':checkbox' ) ) {
					$el.prop( 'checked', value === '1' );
				} else {
					$el.val( value );
				}
				fire( $el[ 0 ] );
			} );
		} );
	}

	function fillQuantity() {
		var $qty = $( 'form.cart' ).find( 'input.qty' ).first();
		if ( $qty.length && data.quantity ) {
			$qty.val( data.quantity ).trigger( 'change' );
		}
	}

	function fill() {
		fillQuantity();
		fillClassic();
		fillFormula();
	}

	var filledOnVariation = false;
	$( document ).on( 'show_variation', 'form.variations_form', function () {
		if ( filledOnVariation ) {
			return;
		}
		filledOnVariation = true;
		window.setTimeout( fill, 50 );
	} );

	$( function () {
		window.setTimeout( fill, 150 );
	} );
}( jQuery ) );
