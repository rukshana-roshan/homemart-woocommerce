/**
 * HomeMart live search: turns each product search box into an ARIA combobox.
 * Debounced (250 ms), cancels stale requests, arrow keys + Enter + Escape, works without a mouse.
 */
( function () {
	'use strict';

	var cfg = window.homemartSearch;
	if ( ! cfg || ! window.fetch ) {
		return;
	}

	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function setup( input, index ) {
		var form = input.form;
		var listId = 'hm-search-list-' + index;
		var list = el( 'ul', 'hm-suggest' );
		var status = el( 'p', 'screen-reader-text' );
		var timer = null;
		var controller = null;
		var active = -1;

		list.id = listId;
		list.setAttribute( 'role', 'listbox' );
		list.hidden = true;
		status.setAttribute( 'role', 'status' );
		status.setAttribute( 'aria-live', 'polite' );
		form.classList.add( 'hm-search-form' );
		form.appendChild( list );
		form.appendChild( status );

		input.setAttribute( 'role', 'combobox' );
		input.setAttribute( 'aria-autocomplete', 'list' );
		input.setAttribute( 'aria-expanded', 'false' );
		input.setAttribute( 'aria-controls', listId );
		input.setAttribute( 'autocomplete', 'off' );

		function options() {
			return list.querySelectorAll( '[role="option"]' );
		}

		function hide() {
			list.hidden = true;
			input.setAttribute( 'aria-expanded', 'false' );
			input.removeAttribute( 'aria-activedescendant' );
			active = -1;
		}

		function highlight( i ) {
			var opts = options();
			if ( ! opts.length ) {
				return;
			}
			active = ( i + opts.length ) % opts.length;
			Array.prototype.forEach.call( opts, function ( o, n ) {
				o.setAttribute( 'aria-selected', n === active ? 'true' : 'false' );
			} );
			input.setAttribute( 'aria-activedescendant', opts[ active ].id );
			opts[ active ].scrollIntoView( { block: 'nearest' } );
		}

		function render( data ) {
			list.textContent = '';
			if ( ! data.items.length ) {
				list.appendChild( el( 'li', 'hm-suggest__empty', cfg.i18n.none ) );
				status.textContent = cfg.i18n.none;
			} else {
				data.items.forEach( function ( item, n ) {
					var li = el( 'li', 'hm-suggest__item' );
					var a = el( 'a' );
					li.id = listId + '-opt-' + n;
					li.setAttribute( 'role', 'option' );
					li.setAttribute( 'aria-selected', 'false' );
					a.href = item.url;
					a.tabIndex = -1;
					if ( item.image ) {
						var img = el( 'img' );
						img.src = item.image;
						img.alt = '';
						img.width = 48;
						img.height = 48;
						a.appendChild( img );
					}
					var text = el( 'span', 'hm-suggest__text' );
					text.appendChild( el( 'span', 'hm-suggest__name', item.name ) );
					var price = el( 'span', 'hm-suggest__price', item.price );
					if ( item.regular ) {
						price.appendChild( el( 'del', '', item.regular ) );
					}
					if ( ! item.in_stock ) {
						price.appendChild( el( 'em', '', cfg.i18n.outStock ) );
					}
					text.appendChild( price );
					a.appendChild( text );
					li.appendChild( a );
					list.appendChild( li );
				} );
				var all = el( 'li', 'hm-suggest__all' );
				var link = el( 'a', '', cfg.i18n.viewAll + ' →' );
				link.href = data.all_url;
				link.tabIndex = -1;
				all.appendChild( link );
				list.appendChild( all );
				status.textContent = cfg.i18n.results.replace( '%d', data.items.length );
			}
			list.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
			active = -1;
		}

		function search() {
			var q = input.value.trim();
			if ( q.length < 2 ) {
				hide();
				return;
			}
			if ( controller ) {
				controller.abort();
			}
			controller = window.AbortController ? new AbortController() : null;
			form.classList.add( 'is-loading' );
			fetch( cfg.endpoint + ( cfg.endpoint.indexOf( '?' ) > -1 ? '&' : '?' ) + 'q=' + encodeURIComponent( q ), { signal: controller ? controller.signal : undefined } )
				.then( function ( r ) {
					return r.ok ? r.json() : { items: [] };
				} )
				.then( function ( data ) {
					if ( input.value.trim() === q ) {
						render( data );
					}
				} )
				.catch( function () {} )
				.finally( function () {
					form.classList.remove( 'is-loading' );
				} );
		}

		input.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			timer = window.setTimeout( search, 250 );
		} );

		input.addEventListener( 'keydown', function ( e ) {
			if ( list.hidden ) {
				return;
			}
			if ( e.key === 'ArrowDown' ) {
				e.preventDefault();
				highlight( active + 1 );
			} else if ( e.key === 'ArrowUp' ) {
				e.preventDefault();
				highlight( active - 1 );
			} else if ( e.key === 'Escape' ) {
				hide();
			} else if ( e.key === 'Enter' && active > -1 ) {
				e.preventDefault();
				window.location = options()[ active ].querySelector( 'a' ).href;
			}
		} );

		document.addEventListener( 'click', function ( e ) {
			if ( ! form.contains( e.target ) ) {
				hide();
			}
		} );
	}

	Array.prototype.forEach.call(
		document.querySelectorAll( 'form.woocommerce-product-search input[type="search"]' ),
		setup
	);
}() );
