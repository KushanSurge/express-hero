/**
** Express Hero — Common JS
** Provides: namespace, AJAX helper, module auto-init.
**/
( function ( $, exphero ) {
	'use strict';

	exphero.data    = window.exphero_data || {};
	exphero.modules = exphero.modules     || {};

	/**
	** AJAX Helper — wraps $.post with automatic action and nonce injection.
	** Usage: exphero.ajax( 'exphero_my_action', { key: val }, callback );
	**/
	exphero.ajax = function ( action, data, callback ) {
		var payload = $.extend( {}, data, {
			action : action,
			nonce  : exphero.data.nonce
		} );

		$.post( exphero.data.ajax_url, payload, function ( response ) {
			if ( typeof callback === 'function' ) {
				callback( response );
			}
		} );
	};

	/**
	** Module Auto-Initialization — finds every [data-exphero-module] element and
	** calls the matching function registered in exphero.modules.
	**/
	exphero.init = function () {
		$( '[data-exphero-module]' ).each( function () {
			var key = $( this ).data( 'exphero-module' );

			if ( typeof exphero.modules[ key ] === 'function' ) {
				exphero.modules[ key ]( this );
			}
		} );
	};

	$( document ).ready( function () {
		exphero.init();
	} );

} )( jQuery, window.exphero = window.exphero || {} );
