/**
 * REST Posts Embedder settings page.
 *
 * Shows the custom cache hours row only while "Custom" is selected.
 */
( function () {
	'use strict';

	var select = document.getElementById( 'rest_posts_embedder_cache_expiration' );
	var customRow = document.getElementById( 'custom_cache_hours_row' );

	if ( ! select || ! customRow ) {
		return;
	}

	select.addEventListener( 'change', function () {
		customRow.style.display = ( 'custom' === select.value ) ? 'table-row' : 'none';
	} );
}() );
