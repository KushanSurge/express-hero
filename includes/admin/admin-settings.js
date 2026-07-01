( function ( $ ) {
	'use strict';

	function initSelect2( $select ) {
		$select.select2( {
			width: '320px',
			placeholder: exphero_admin_data.i18n_placeholder || 'Search for a movie...',
			minimumInputLength: 2,
			ajax: {
				url: exphero_admin_data.ajax_url,
				dataType: 'json',
				delay: 300,
				data: function ( params ) {
					return {
						action: exphero_admin_data.action,
						nonce: exphero_admin_data.nonce,
						q: params.term
					};
				},
				processResults: function ( response ) {
					if ( ! response.success ) {
						return { results: [] };
					}
					return { results: response.data };
				}
			}
		} );
	}

	$( function () {
		$( '.exphero-movie-select' ).each( function () {
			initSelect2( $( this ) );
		} );

		$( '#exphero-add-movie' ).on( 'click', function () {
			var template = document.getElementById( 'exphero-movie-row-template' );
			var clone = document.importNode( template.content, true );

			$( '.exphero-movie-rows' ).append( clone );

			var $newSelect = $( '.exphero-movie-rows .exphero-movie-row:last .exphero-movie-select' );
			initSelect2( $newSelect );
		} );

		$( document ).on( 'click', '.exphero-remove-movie', function () {
			$( this ).closest( '.exphero-movie-row' ).remove();
		} );
	} );

} )( jQuery );
