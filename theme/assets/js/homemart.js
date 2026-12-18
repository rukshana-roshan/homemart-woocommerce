/**
 * HomeMart: small progressive enhancements (the site works without this file).
 * - Adds a "scrolled" class to the header for a subtle shadow.
 */
( function () {
	'use strict';
	var header = document.getElementById( 'masthead' );
	if ( ! header ) {
		return;
	}
	var onScroll = function () {
		header.classList.toggle( 'is-scrolled', window.scrollY > 8 );
	};
	window.addEventListener( 'scroll', onScroll, { passive: true } );
	onScroll();
}() );
