/**
 * HomeMart shop filters: swap the product results in place when a filter changes.
 * The form is a normal GET form, so without JavaScript (or if a request fails) it simply
 * submits and the page reloads with the same result.
 */
( function () {
	'use strict';

	var form = document.querySelector( 'form.hm-filters' );
	var main = document.getElementById( 'main' );
	if ( ! form || ! main || ! window.fetch || ! window.DOMParser || ! window.history.pushState ) {
		return;
	}

	form.classList.add( 'hm-filters--js' );
	var status = form.querySelector( '.hm-filters__status' );
	var cfg = window.homemartFilters || {};
	var timer = null;
	var controller = null;

	function urlFromForm() {
		var url = new URL( form.action, window.location.href );
		new FormData( form ).forEach( function ( value, key ) {
			if ( String( value ).trim() !== '' ) {
				url.searchParams.append( key, value );
			}
		} );
		return url.toString();
	}

	// Replace everything in #main after the filter form with the same part of the new page.
	function swap( doc ) {
		var newMain = doc.getElementById( 'main' );
		var newForm = newMain && newMain.querySelector( 'form.hm-filters' );
		if ( ! newMain || ! newForm ) {
			return false;
		}
		while ( form.nextSibling ) {
			main.removeChild( form.nextSibling );
		}
		var node = newForm.nextSibling;
		while ( node ) {
			var next = node.nextSibling;
			main.appendChild( document.importNode( node, true ) );
			node = next;
		}
		// Keep the filter count and "Clear all" link in sync.
		var oldActions = form.querySelector( '.hm-filters__actions' );
		var newActions = newForm.querySelector( '.hm-filters__actions' );
		if ( oldActions && newActions ) {
			oldActions.innerHTML = newActions.innerHTML;
		}
		var oldCount = form.querySelector( '.hm-filters__count' );
		var newCount = newForm.querySelector( '.hm-filters__count' );
		var summary = form.querySelector( '.hm-filters__toggle' );
		if ( oldCount ) {
			oldCount.remove();
		}
		if ( newCount && summary ) {
			summary.appendChild( document.importNode( newCount, true ) );
		}
		var count = main.querySelector( '.woocommerce-result-count' );
		var none = main.querySelector( '.woocommerce-info' );
		status.textContent = count ? count.textContent.trim() : ( none ? none.textContent.trim() : '' );
		return true;
	}

	function load( url, push ) {
		if ( controller ) {
			controller.abort();
		}
		controller = window.AbortController ? new AbortController() : null;
		main.classList.add( 'hm-is-loading' );
		main.setAttribute( 'aria-busy', 'true' );
		status.textContent = cfg.loading || '';

		fetch( url, { credentials: 'same-origin', signal: controller ? controller.signal : undefined } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( r.status );
				}
				return r.text();
			} )
			.then( function ( html ) {
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				if ( ! swap( doc ) ) {
					window.location = url;
					return;
				}
				if ( push ) {
					window.history.pushState( { hmFilters: true }, '', url );
				}
				document.title = doc.title;
			} )
			.catch( function ( err ) {
				if ( err && err.name === 'AbortError' ) {
					return;
				}
				window.location = url;
			} )
			.finally( function () {
				main.classList.remove( 'hm-is-loading' );
				main.removeAttribute( 'aria-busy' );
			} );
	}

	form.addEventListener( 'change', function ( e ) {
		window.clearTimeout( timer );
		// Price boxes wait a moment so typing "2500" doesn't fire four requests.
		var delay = e.target.type === 'number' ? 600 : 0;
		timer = window.setTimeout( function () {
			load( urlFromForm(), true );
		}, delay );
	} );

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		load( urlFromForm(), true );
	} );

	form.addEventListener( 'click', function ( e ) {
		var clear = e.target.closest( '.hm-filters__clear' );
		if ( ! clear ) {
			return;
		}
		e.preventDefault();
		Array.prototype.forEach.call( form.querySelectorAll( 'input' ), function ( input ) {
			if ( input.type === 'checkbox' ) {
				input.checked = false;
			} else if ( input.type === 'number' ) {
				input.value = '';
			}
		} );
		load( clear.href, true );
	} );

	// Pagination and sorting links inside the results also load in place.
	main.addEventListener( 'click', function ( e ) {
		var link = e.target.closest( '.woocommerce-pagination a' );
		if ( link && ! e.metaKey && ! e.ctrlKey ) {
			e.preventDefault();
			load( link.href, true );
			form.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		}
	} );

	// Back / forward: put the form back the way the URL says, then load those results.
	window.addEventListener( 'popstate', function () {
		var params = new URL( window.location.href ).searchParams;
		Array.prototype.forEach.call( form.querySelectorAll( 'input' ), function ( input ) {
			if ( input.type === 'checkbox' ) {
				input.checked = params.getAll( input.name ).indexOf( input.value ) > -1;
			} else if ( input.type === 'number' ) {
				input.value = params.get( input.name ) || '';
			}
		} );
		load( window.location.href, false );
	} );
}() );
