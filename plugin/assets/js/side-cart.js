/**
 * HomeMart slide-out cart.
 * Uses WooCommerce's own events (added_to_cart / removed_from_cart) so cart fragments,
 * the header total and the mini-cart stay in sync with WooCommerce's scripts.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.homemartCart || {};
	var $body = $( document.body );
	var drawer = document.getElementById( 'hm-cart-drawer' );
	var overlay = document.querySelector( '.hm-drawer-overlay' );
	var lastFocus = null;

	if ( ! drawer ) {
		return;
	}

	function endpoint( name ) {
		return String( cfg.ajaxUrl ).replace( '%%endpoint%%', name );
	}

	function announce( text ) {
		var status = drawer.querySelector( '.hm-drawer__status' );
		if ( status ) {
			status.textContent = text;
		}
	}

	function focusables() {
		return Array.prototype.filter.call(
			drawer.querySelectorAll( 'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])' ),
			function ( el ) {
				return el.offsetParent !== null;
			}
		);
	}

	function open() {
		if ( ! drawer.hidden ) {
			return;
		}
		lastFocus = document.activeElement;
		drawer.hidden = false;
		overlay.hidden = false;
		document.documentElement.classList.add( 'hm-drawer-open' );
		// Next frame so the CSS transition runs.
		window.requestAnimationFrame( function () {
			drawer.classList.add( 'is-open' );
			overlay.classList.add( 'is-open' );
		} );
		drawer.querySelector( '.hm-drawer__close' ).focus();
		document.addEventListener( 'keydown', onKey );
	}

	function close() {
		drawer.classList.remove( 'is-open' );
		overlay.classList.remove( 'is-open' );
		document.documentElement.classList.remove( 'hm-drawer-open' );
		document.removeEventListener( 'keydown', onKey );
		window.setTimeout( function () {
			drawer.hidden = true;
			overlay.hidden = true;
		}, 250 );
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function onKey( e ) {
		if ( e.key === 'Escape' ) {
			close();
			return;
		}
		if ( e.key === 'Tab' ) {
			// Keep focus inside the dialog.
			var items = focusables();
			if ( ! items.length ) {
				return;
			}
			var first = items[ 0 ];
			var last = items[ items.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		}
	}

	function applyFragments( fragments ) {
		if ( ! fragments ) {
			return;
		}
		$.each( fragments, function ( selector, html ) {
			$( selector ).replaceWith( html );
		} );
	}

	// Close buttons and overlay.
	$( document ).on( 'click', '[data-hm-close]', function ( e ) {
		e.preventDefault();
		close();
	} );

	// Header cart link opens the drawer (Ctrl/Cmd-click still opens the cart page).
	$( document ).on( 'click', '.site-header-cart .cart-contents, .storefront-handheld-footer-bar .cart a', function ( e ) {
		if ( e.metaKey || e.ctrlKey || e.shiftKey ) {
			return;
		}
		e.preventDefault();
		open();
	} );

	// After any AJAX add-to-cart (product grids or product page).
	$body.on( 'added_to_cart', function () {
		open();
		announce( cfg.i18n.added );
	} );

	// − / + in the drawer.
	$( document ).on( 'click', '.hm-qty__btn', function () {
		var $btn = $( this );
		var $line = $btn.closest( '.hm-qty' );
		$line.addClass( 'is-busy' ).find( 'button' ).prop( 'disabled', true );

		$.post( endpoint( 'hm_update_qty' ), {
			key: $line.data( 'key' ),
			step: $btn.data( 'step' ),
			nonce: cfg.nonce
		} ).done( function ( res ) {
			if ( res && res.fragments ) {
				applyFragments( res.fragments );
				// Lets WooCommerce's cart-fragments script store the new cart in sessionStorage.
				$body.trigger( 'removed_from_cart', [ res.fragments, res.cart_hash, $btn ] );
				var num = drawer.querySelector( '.hm-qty[data-key="' + $line.data( 'key' ) + '"] .hm-qty__num' );
				announce( num ? num.textContent : '' );
				var again = drawer.querySelector( '.hm-qty[data-key="' + $line.data( 'key' ) + '"] [data-step="' + $btn.data( 'step' ) + '"]' );
				( again || drawer.querySelector( '.hm-drawer__close' ) ).focus();
			}
		} ).fail( function () {
			announce( cfg.i18n.error );
			$line.removeClass( 'is-busy' ).find( 'button' ).prop( 'disabled', false );
		} );
	} );

	// Product page: add simple products with AJAX instead of reloading the page.
	$( document ).on( 'submit', 'form.cart:not(.variations_form):not(.grouped_form)', function ( e ) {
		var form = this;
		var $button = $( form ).find( '[type="submit"][name="add-to-cart"], .single_add_to_cart_button' ).first();
		var productId = $button.val() || $( form ).find( '[name="add-to-cart"]' ).val();
		if ( ! productId || ! window.FormData ) {
			return; // Fall back to the normal form post.
		}
		e.preventDefault();
		$button.addClass( 'loading' ).prop( 'disabled', true );

		$.post( endpoint( 'add_to_cart' ), {
			product_id: productId,
			quantity: $( form ).find( 'input.qty' ).val() || 1
		} ).done( function ( res ) {
			if ( ! res || res.error ) {
				// WooCommerce sends back the product URL when it wants a notice shown there.
				if ( res && res.product_url ) {
					window.location = res.product_url;
				}
				return;
			}
			$body.trigger( 'added_to_cart', [ res.fragments, res.cart_hash, $button ] );
			applyFragments( res.fragments );
		} ).fail( function () {
			form.submit();
		} ).always( function () {
			$button.removeClass( 'loading' ).prop( 'disabled', false );
		} );
	} );
}( jQuery ) );
