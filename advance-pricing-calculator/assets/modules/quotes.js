/**
 * Quotes (FEAT-06).
 * Front: "Request a quote" button, live threshold switch, request dialog.
 * Admin: dependent fields on the settings section, product and calculator screens.
 */
( function ( $ ) {
	'use strict';

	/* ------------------------------------------------------------------
	 * Admin.
	 * ------------------------------------------------------------------ */
	function initAdmin() {
		var $enabled = $( '#apc_quotes_enabled' );
		if ( $enabled.length ) {
			var $mode = $( '#apc_quotes_mode' );
			var rows = [ '#apc_quotes_mode', '#apc_quotes_recipient', '#apc_quotes_validity', '#apc_quotes_intro' ];
			var thresholdRows = [ '#apc_quotes_threshold_total', '#apc_quotes_threshold_qty' ];
			var syncSettings = function () {
				var on = $enabled.is( ':checked' );
				var threshold = on && 'threshold' === $mode.val();
				$.each( rows, function ( i, sel ) {
					$( sel ).closest( 'tr' ).toggle( on );
				} );
				$.each( thresholdRows, function ( i, sel ) {
					$( sel ).closest( 'tr' ).toggle( threshold );
				} );
			};
			$enabled.on( 'change', syncSettings );
			$mode.on( 'change', syncSettings );
			syncSettings();
		}

		// Product + calculator overrides: threshold fields only for "Threshold".
		$( '.apc-quote-mode' ).each( function () {
			var $select = $( this );
			var $box = $select.closest( '.apc-quote-product, .apc-quote-box' );
			var sync = function () {
				$box.find( '.apc-quote-dep' ).toggleClass( 'apc-quote-dep--off', 'threshold' !== $select.val() );
			};
			$select.on( 'change', sync );
			sync();
		} );

		$( '#apc_quote_pay_link' ).on( 'focus click', function () {
			this.select();
		} );
	}

	/* ------------------------------------------------------------------
	 * Front.
	 * ------------------------------------------------------------------ */
	function initFront( cfg ) {
		var $wrap = $( '.apc-quote' ).first();
		var dialog = document.getElementById( 'apc-quote-dialog' );
		if ( ! $wrap.length || ! dialog ) {
			return;
		}
		var $form = $wrap.closest( 'form.cart' );
		if ( ! $form.length ) {
			return;
		}
		var i18n = cfg.i18n || {};
		var $button = $wrap.find( '.apc-quote__button' );
		var $notice = $wrap.find( '.apc-quote__notice' );
		var $atc = $form.find( '.single_add_to_cart_button' ).first();
		var threshold = 'threshold' === cfg.mode;
		var isVariable = $form.find( 'input[name="variation_id"]' ).length > 0;
		var seq = 0;
		var timer = null;
		var opener = null;
		var wrapTimer = null;

		// Classic measurement template has no hook after the button: place the quote button next to Add to cart.
		if ( $atc.length && ! $atc.next().is( $wrap ) ) {
			$wrap.insertAfter( $atc );
		}

		// When the button does not fit next to Add to cart it wraps; then show it on its own line without the side margin.
		function syncWrap() {
			if ( ! $atc.length || $wrap.hasClass( 'apc-quote--active' ) ) {
				$wrap.removeClass( 'apc-quote--wrapped' );
				return;
			}
			$wrap.removeClass( 'apc-quote--wrapped' );
			if ( ! $button.is( ':visible' ) || ! $atc.is( ':visible' ) ) {
				return;
			}
			var atcBox = $atc.get( 0 ).getBoundingClientRect();
			var btnBox = $button.get( 0 ).getBoundingClientRect();
			$wrap.toggleClass( 'apc-quote--wrapped', btnBox.top >= atcBox.bottom - 1 );
		}
		syncWrap();
		$( window ).on( 'load resize orientationchange', function () {
			clearTimeout( wrapTimer );
			wrapTimer = setTimeout( syncWrap, 100 );
		} );

		function variationReady() {
			if ( ! isVariable ) {
				return true;
			}
			var id = parseInt( $form.find( 'input[name="variation_id"]' ).val(), 10 );
			return id > 0;
		}

		function syncButtonState() {
			var ready = variationReady();
			$button.prop( 'disabled', ! ready ).attr( 'aria-disabled', ready ? null : 'true' );
		}

		// Product form fields (same fields as Add to cart, never the add-to-cart trigger itself).
		function productData() {
			var data = $form.serializeArray().filter( function ( f ) {
				return 'add-to-cart' !== f.name;
			} );
			data.push( { name: 'apc_quote_product', value: cfg.productId } );
			return data;
		}

		function request( action, extra ) {
			var data = productData().concat( extra || [] );
			data.push( { name: 'action', value: action } );
			return $.ajax( { url: cfg.ajaxUrl, type: 'POST', data: $.param( data ), dataType: 'json' } );
		}

		/* Threshold switch ------------------------------------------------ */
		function setOver( over ) {
			$form.toggleClass( 'apc-quote-over', over );
			$wrap.toggleClass( 'apc-quote--active', over );
			$notice.prop( 'hidden', ! over );
			$button.prop( 'hidden', ! over );
			syncWrap();
		}

		function check() {
			var mine = ++seq;
			if ( ! variationReady() ) {
				setOver( false );
				return;
			}
			request( cfg.check ).done( function ( res ) {
				if ( mine !== seq || ! res || ! res.success ) {
					return;
				}
				setOver( !! res.data.over );
			} );
		}

		function scheduleCheck() {
			clearTimeout( timer );
			timer = setTimeout( check, 350 );
		}

		if ( threshold ) {
			$form.on( 'input change keyup', 'input, select, textarea', scheduleCheck );
			$form.on( 'found_variation reset_data hide_variation show_variation', function () {
				setTimeout( scheduleCheck, 0 );
			} );
			scheduleCheck();
		}
		if ( isVariable ) {
			$form.on( 'found_variation reset_data hide_variation show_variation woocommerce_variation_has_changed', function () {
				setTimeout( syncButtonState, 0 );
			} );
		}
		syncButtonState();

		/* Dialog ---------------------------------------------------------- */
		var $dialog = $( dialog );
		var $qform = $dialog.find( '.apc-quote-form' );
		var $submit = $qform.find( '.apc-quote-form__submit' );
		var $error = $qform.find( '.apc-quote-form__error' );
		var $status = $dialog.find( '.apc-quote-dialog__status' );
		var $lines = $dialog.find( '.apc-quote-dialog__lines' );
		var $total = $dialog.find( '.apc-quote-dialog__total' );
		var $done = $dialog.find( '.apc-quote-dialog__done' );
		var submitLabel = $submit.text();
		var priceOk = false;

		function focusables() {
			return $dialog.find( 'a[href], button:not([disabled]), input:not([type="hidden"]):not([tabindex="-1"]), select, textarea' ).filter( ':visible' );
		}

		function clearErrors() {
			$error.prop( 'hidden', true ).text( '' );
			$qform.find( '[aria-invalid]' ).removeAttr( 'aria-invalid' );
			$qform.find( '.apc-quote-form__field-error' ).prop( 'hidden', true ).text( '' );
		}

		function fieldError( name, message ) {
			var $input = $qform.find( '[name="' + name + '"]' );
			$input.attr( 'aria-invalid', 'true' );
			$( '#' + $input.attr( 'id' ) + '-error' ).text( message ).prop( 'hidden', false );
			return $input;
		}

		function setSummary( data ) {
			$lines.empty();
			if ( data && data.ok ) {
				$.each( data.lines || [], function ( i, line ) {
					$lines.append( $( '<div/>' ).append( $( '<dt/>' ).text( line[ 0 ] ), $( '<dd/>' ).text( line[ 1 ] ) ) );
				} );
				if ( data.quantity > 1 ) {
					$lines.append( $( '<div/>' ).append( $( '<dt/>' ).text( '×' ), $( '<dd/>' ).text( data.quantity ) ) );
				}
				$total.prop( 'hidden', false ).find( '.apc-quote-dialog__total-value' ).html( data.totalHtml );
				$status.text( '' ).removeClass( 'is-error' );
			} else {
				$total.prop( 'hidden', true );
				$status.text( ( data && data.message ) || i18n.incomplete ).addClass( 'is-error' );
			}
			priceOk = !! ( data && data.ok );
			$submit.prop( 'disabled', ! priceOk );
		}

		function open() {
			opener = document.activeElement;
			clearErrors();
			$qform.prop( 'hidden', false );
			$done.prop( 'hidden', true );
			$dialog.find( '.apc-quote-dialog__summary' ).prop( 'hidden', false );
			$lines.empty();
			$total.prop( 'hidden', true );
			$status.text( i18n.checking ).removeClass( 'is-error' );
			$submit.prop( 'disabled', true ).text( submitLabel );

			if ( 'function' === typeof dialog.showModal ) {
				dialog.showModal();
			} else {
				dialog.setAttribute( 'open', '' );
			}
			document.documentElement.classList.add( 'apc-quote-open' );

			var $first = $qform.find( 'input.input-text' ).filter( function () {
				return '' === this.value;
			} ).first();
			( $first.length ? $first : $qform.find( '#apc-quote-name' ) ).trigger( 'focus' );

			request( cfg.check ).done( function ( res ) {
				setSummary( res && res.success ? res.data : { ok: false, message: res && res.data && res.data.message } );
			} ).fail( function ( xhr ) {
				var msg = xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data.message : i18n.failed;
				setSummary( { ok: false, message: msg } );
			} );
		}

		function close() {
			if ( 'function' === typeof dialog.close && dialog.open ) {
				dialog.close();
			} else {
				dialog.removeAttribute( 'open' );
				afterClose();
			}
		}

		function afterClose() {
			document.documentElement.classList.remove( 'apc-quote-open' );
			if ( opener && opener.focus && document.contains( opener ) ) {
				opener.focus();
			} else {
				$button.trigger( 'focus' );
			}
		}

		$button.on( 'click', function ( e ) {
			e.preventDefault();
			if ( ! variationReady() ) {
				return;
			}
			open();
		} );
		$dialog.on( 'click', '[data-apc-quote-close]', function ( e ) {
			e.preventDefault();
			close();
		} );
		// Click on the backdrop closes.
		$dialog.on( 'click', function ( e ) {
			if ( e.target === dialog ) {
				close();
			}
		} );
		dialog.addEventListener( 'close', afterClose );
		// Esc (also for browsers without <dialog>) + focus trap.
		$dialog.on( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				e.preventDefault();
				close();
				return;
			}
			if ( 'Tab' !== e.key ) {
				return;
			}
			var $f = focusables();
			if ( ! $f.length ) {
				return;
			}
			var first = $f.get( 0 );
			var last = $f.get( $f.length - 1 );
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		} );

		$qform.on( 'submit', function ( e ) {
			e.preventDefault();
			clearErrors();
			if ( ! priceOk ) {
				return;
			}
			var $name = $qform.find( '[name="apc_quote_name"]' );
			var $email = $qform.find( '[name="apc_quote_email"]' );
			var $bad = $();
			if ( '' === $.trim( $name.val() ) ) {
				$bad = $bad.add( fieldError( 'apc_quote_name', i18n.required ) );
			}
			if ( ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( $.trim( $email.val() ) ) ) {
				$bad = $bad.add( fieldError( 'apc_quote_email', '' === $.trim( $email.val() ) ? i18n.required : i18n.email ) );
			}
			if ( $bad.length ) {
				$bad.first().trigger( 'focus' );
				return;
			}

			$submit.prop( 'disabled', true ).text( i18n.sending );
			request( cfg.submit, $qform.serializeArray() ).done( function ( res ) {
				if ( res && res.success ) {
					$qform.prop( 'hidden', true );
					$dialog.find( '.apc-quote-dialog__summary' ).prop( 'hidden', true );
					$done.prop( 'hidden', false ).find( '.apc-quote-dialog__done-message' ).text( res.data.message );
					var $view = $done.find( '.apc-quote-dialog__view' );
					if ( res.data.url ) {
						$view.attr( 'href', res.data.url ).prop( 'hidden', false ).trigger( 'focus' );
					} else {
						$view.prop( 'hidden', true );
						$done.find( '[data-apc-quote-close]' ).trigger( 'focus' );
					}
					$qform.find( '#apc-quote-note' ).val( '' );
				} else {
					$error.text( i18n.failed ).prop( 'hidden', false );
				}
			} ).fail( function ( xhr ) {
				var data = xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : {};
				var $first = $();
				$.each( data.fields || {}, function ( name, message ) {
					$first = $first.length ? $first : fieldError( name, message );
					if ( $first.attr( 'name' ) !== name ) {
						fieldError( name, message );
					}
				} );
				$error.text( data.message || i18n.failed ).prop( 'hidden', false );
				if ( $first.length ) {
					$first.trigger( 'focus' );
				}
			} ).always( function () {
				$submit.prop( 'disabled', ! priceOk ).text( submitLabel );
			} );
		} );
	}

	$( function () {
		if ( window.apcQuotesAdmin ) {
			initAdmin();
		}
		if ( window.apcQuotes ) {
			initFront( window.apcQuotes );
		}
	} );
}( jQuery ) );
