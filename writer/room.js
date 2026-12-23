/**
 * Dialogs of the list of texts. Experimental.
 */
( function () {
	// Links that open a dialog about their text: "quevedo-review" or "quevedo-resume".
	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( '[data-quevedo-dialog]' );
		const dialog = link && document.getElementById( link.dataset.quevedoDialog );
		if ( dialog ) {
			event.preventDefault();
			dialog.querySelector( '[name="text"]' ).value = link.dataset.text;
			dialog.querySelector( '[name="_wpnonce"]' ).value = link.dataset.nonce;
			dialog.querySelector( '.quevedo-dialog__name' ).textContent = link.dataset.name;
			dialog.showModal();
		}
	} );

	document.querySelector( '.quevedo-room__help' )?.addEventListener( 'click', () => {
		document.getElementById( 'quevedo-welcome' ).showModal();
	} );

	// Links from other screens open the list with a dialog.
	document.querySelector( '.quevedo-room__asked' )?.click();
	document.getElementById( 'quevedo-locked' )?.showModal();
	// Reloading the list does not ask again.
	const url = new URL( window.location.href );
	[ 'review', 'resume', 'locked' ].forEach( ( name ) => url.searchParams.delete( name ) );
	window.history.replaceState( null, '', url );
} )();
