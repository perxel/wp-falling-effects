/*
 * Settings screen behaviour. Loaded only on Settings -> Falling Effects (see
 * Admin::assets). The unsaved-changes guard, colour pickers and media picker
 * come from the kit; this only filters the "chosen pages" list as you type.
 */
( function () {
	'use strict';

	document.querySelectorAll( '.pxfe-pages' ).forEach( function ( wrap ) {
		var input = wrap.querySelector( '.pxfe-pages__filter' );
		var select = wrap.querySelector( 'select' );
		if ( ! input || ! select ) {
			return;
		}
		input.addEventListener( 'input', function () {
			var q = input.value.trim().toLowerCase();
			Array.prototype.forEach.call( select.options, function ( o ) {
				o.hidden = q !== '' && ! o.selected && o.text.toLowerCase().indexOf( q ) === -1;
			} );
		} );
	} );
} )();
