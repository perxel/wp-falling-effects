/*
 * Settings screen behaviour. Loaded only on Settings -> Falling Effects (see
 * Admin::assets). The unsaved-changes guard, colour pickers and media picker
 * come from the kit; this only filters the "chosen pages" list as you type.
 */
( function () {
	'use strict';

	// Rows that only matter for one choice: Tết days, the page list.
	var rowOf = function ( marker ) {
		return marker.closest( '.pxui-row' );
	};
	var showWhen = function ( selectName, cls, test ) {
		var select = document.querySelector( 'select[name="' + selectName + '"]' );
		if ( ! select ) {
			return;
		}
		var apply = function () {
			document.querySelectorAll( '.' + cls ).forEach( function ( m ) {
				var row = rowOf( m );
				if ( row ) {
					row.hidden = ! test( select.value );
				}
			} );
		};
		select.addEventListener( 'change', apply );
		apply();
	};
	showWhen( 'pxfe[repeat]', 'pxfe-when-tet', function ( v ) {
		return v === 'tet';
	} );
	showWhen( 'pxfe[where]', 'pxfe-when-pages', function ( v ) {
		return v !== 'all';
	} );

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
