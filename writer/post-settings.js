/**
 * Opens the settings of the post in the block editor, only when a text arrives
 * from Quevedo: categories, excerpt and featured image are there.
 */
wp.domReady( () => {
	// Reloading the page does not open them again.
	const url = new URL( window.location.href );
	url.searchParams.delete( 'quevedo-moved' );
	window.history.replaceState( window.history.state, '', url );

	// On small screens they would cover the text.
	const isSmall = ! window.matchMedia( '(min-width: 782px)' ).matches;
	if ( isSmall || wp.data.select( 'core/preferences' ).get( 'core', 'distractionFree' ) ) {
		return;
	}
	wp.data.dispatch( 'core/interface' ).enableComplementaryArea( 'core', 'edit-post/document' );
} );
