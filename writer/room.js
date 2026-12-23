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
	const { review, resume, locked } = Object.fromEntries( new URLSearchParams( window.location.search ) );
	const openDialog = ( dialog, id ) => {
		const link = document.querySelector( `[data-quevedo-dialog="${ dialog }"][data-text="${ Number( id ) }"]` );
		link?.click();
		return !! link;
	};
	// Whoever cannot move a text that is ready can only go on writing it.
	if ( ( review && ! openDialog( 'quevedo-review', review ) ) || resume ) {
		openDialog( 'quevedo-resume', review || resume );
	}
	document.getElementById( 'quevedo-locked' )?.showModal();
	if ( review || resume || locked ) {
		// Reloading the list does not ask again.
		const url = new URL( window.location.href );
		url.searchParams.delete( 'review' );
		url.searchParams.delete( 'resume' );
		url.searchParams.delete( 'locked' );
		window.history.replaceState( null, '', url );
	}
} )();
