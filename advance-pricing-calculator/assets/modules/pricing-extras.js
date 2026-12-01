/**
 * Waste / whole packs, minimum charge and setup fee lines under the calculator total (product page).
 * Display only: the cart price is always calculated on the server (waste uses a server preview).
 */
( function ( $ ) {
	'use strict';

	var cfg = window.apcPricingExtras || {};
	var cur = cfg.currency || {};
	var i18n = cfg.i18n || {};

	function money( amount ) {
		var decimals = parseInt( cur.decimals, 10 ) || 0;
		var parts = Math.abs( amount ).toFixed( decimals ).split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, cur.thousand || '' );
		var number = parts.join( cur.decimal || '.' );
		var text = ( cur.format || '%1$s%2$s' ).replace( '%1$s', cur.symbol || '' ).replace( '%2$s', number );
		return ( amount < 0 ? '-' : '' ) + text;
	}

	// Number from a price text in the store format ("$1,234.50").
	function parseStore( text ) {
		var t = String( text || '' );
		if ( cur.thousand ) {
			t = t.split( cur.thousand ).join( '' );
		}
		if ( cur.decimal && cur.decimal !== '.' ) {
			t = t.split( cur.decimal ).join( '.' );
		}
		t = t.replace( /[^0-9.\-]/g, '' );
		var n = parseFloat( t );
		return isNaN( n ) ? 0 : n;
	}

	// Classic templates print totals with toFixed() ("$ 60.00").
	function parsePlain( text ) {
		var n = parseFloat( String( text || '' ).replace( /[^0-9.]/g, '' ) );
		return isNaN( n ) ? 0 : n;
	}

	function inputNumber( $form, selector ) {
		var $el = $form.find( selector );
		if ( ! $el.length ) {
			return null;
		}
		var n = parseFloat( $el.val() );
		return isNaN( n ) ? 0 : n;
	}

	// The total of one item as shown by the calculator.
	function currentTotal( $box, $form, source ) {
		if ( source === 'formula' ) {
			return parseStore( $box.closest( '.apc-calculator' ).find( '.apc-calculator__total-price' ).text() );
		}
		var n = inputNumber( $form, '#set_price' );
		if ( n === null ) {
			n = inputNumber( $form, '#total_amount' );
		}
		if ( n !== null ) {
			return n;
		}
		var $total = $form.find( '#totalprice' );
		if ( $total.length ) {
			return parsePlain( $total.text() );
		}
		var text = $form.find( '#ext_amount' ).text();
		return cur.symbol && text.indexOf( cur.symbol ) !== -1 ? parsePlain( text ) : 0;
	}

	function render( $box, waste ) {
		var data = $box.data( 'apcExtras' ) || {};
		var $form = $box.closest( 'form' );
		var shown = currentTotal( $box, $form, data.source );
		var hasWaste = !! ( waste && waste.line && waste.total > 0 && shown > 0 );
		var total = hasWaste ? waste.total : shown;
		var min = parseFloat( data.min ) || 0;
		var fee = parseFloat( data.fee ) || 0;
		var qty = parseFloat( $form.find( 'input.qty' ).val() ) || 1;

		$box.find( '.apc-extras__waste' ).text( hasWaste ? waste.line : '' ).prop( 'hidden', ! hasWaste );
		if ( ! ( total > 0 ) || ( ! min && ! fee && ! hasWaste ) ) {
			$box.find( '.apc-extras__line' ).prop( 'hidden', true );
			$box.prop( 'hidden', true );
			return;
		}
		var unit = min && total < min ? min : total;
		var label = ( min && total < min ) || fee ? i18n.total : i18n.wasteTotal;
		$box.find( '.apc-extras__min' ).text( i18n.min.replace( '%s', money( min ) ) ).prop( 'hidden', ! ( min && total < min ) );
		$box.find( '.apc-extras__fee' ).text( i18n.fee.replace( '%s', money( fee ) ) ).prop( 'hidden', ! fee );
		$box.find( '.apc-extras__total' ).text( label.replace( '%s', money( unit * qty + fee ) ) ).prop( 'hidden', unit === shown && ! fee );
		$box.prop( 'hidden', $box.find( '.apc-extras__line:not([hidden])' ).length === 0 );
	}

	// Box tiles: the template does not post length / width; the server needs them to add waste.
	function copyBoxSize( $form ) {
		$form.find( 'input[name="apc_box_length"]' ).val( $form.find( '#length_qty' ).val() || '' );
		$form.find( 'input[name="apc_box_width"]' ).val( $form.find( '#width_qty' ).val() || '' );
	}

	function update( $box ) {
		var data = $box.data( 'apcExtras' ) || {};
		var $form = $box.closest( 'form' );
		if ( ! data.waste || ! cfg.ajax ) {
			render( $box, null );
			return;
		}
		copyBoxSize( $form );
		// Never send add-to-cart: WooCommerce would add the product on any request carrying it.
		var fields = $.grep( $form.serializeArray(), function ( f ) {
			return f.name !== 'add-to-cart' && f.name !== 'action';
		} );
		fields.push( { name: 'action', value: cfg.action }, { name: 'apc_extras_product', value: data.waste } );
		var seq = ( $box.data( 'apcSeq' ) || 0 ) + 1;
		$box.data( 'apcSeq', seq );
		$.post( cfg.ajax, $.param( fields ) ).done( function ( res ) {
			if ( $box.data( 'apcSeq' ) === seq ) {
				render( $box, res && res.success ? res.data : null );
			}
		} ).fail( function () {
			if ( $box.data( 'apcSeq' ) === seq ) {
				render( $box, null );
			}
		} );
	}

	$( function () {
		$( '.apc-extras' ).each( function () {
			var $box = $( this );
			var $form = $box.closest( 'form' );
			var timer = null;
			var schedule = function () {
				window.clearTimeout( timer );
				timer = window.setTimeout( function () {
					update( $box );
				}, ( $box.data( 'apcExtras' ) || {} ).waste ? 350 : 120 );
			};
			$form.on( 'input change keyup show_variation hide_variation reset_data', schedule );
			$form.on( 'submit', function () {
				copyBoxSize( $form );
			} );
			if ( window.MutationObserver ) {
				var observer = new MutationObserver( schedule );
				$form.find( '#ext_amount, #ext_amounts, #totalprice, #result, .apc-calculator__total-price' ).each( function () {
					observer.observe( this, { childList: true, characterData: true, subtree: true } );
				} );
			}
			schedule();
		} );
	} );
}( jQuery ) );
