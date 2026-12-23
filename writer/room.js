/**
 * Dialogs of the list of texts. Experimental.
 */
( function () {
	const review = document.getElementById( 'quevedo-review' );

	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( '[data-quevedo-review]' );
		if ( link && review ) {
			event.preventDefault();
			review.querySelector( '[name="text"]' ).value = link.dataset.quevedoReview;
			review.querySelector( '[name="_wpnonce"]' ).value = link.dataset.nonce;
			review.querySelector( '.quevedo-dialog__name' ).textContent = link.dataset.name;
			review.showModal();
		}
	} );

	const welcome = document.getElementById( 'quevedo-welcome' );
	document.querySelector( '.quevedo-room__help' ).addEventListener( 'click', () => welcome.showModal() );
	if ( 'open' in welcome.dataset ) {
		welcome.showModal();
	}

	// Links from other screens open the list with a dialog.
	const { review: reviewId, locked } = Object.fromEntries( new URLSearchParams( window.location.search ) );
	if ( reviewId ) {
		document.querySelector( `[data-quevedo-review="${ Number( reviewId ) }"]` )?.click();
	}
	document.getElementById( 'quevedo-locked' )?.showModal();
	if ( reviewId || locked ) {
		// Reloading the list does not ask again.
		const url = new URL( window.location.href );
		url.searchParams.delete( 'review' );
		url.searchParams.delete( 'locked' );
		window.history.replaceState( null, '', url );
	}
} )();
