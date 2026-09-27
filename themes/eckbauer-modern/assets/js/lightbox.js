/**
 * Minimal image lightbox for classic-editor content, using native <dialog>
 * (Esc, backdrop and focus return come for free). Block images use core's lightbox.
 */
( function () {
	var IMG = /\.(jpe?g|png|gif|webp|avif)(\?.*)?$/i;
	var links = Array.prototype.filter.call(
		document.querySelectorAll( '.wp-block-post-content a[href]' ),
		function ( a ) {
			return IMG.test( a.getAttribute( 'href' ) ) && a.querySelector( 'img' ) && ! a.closest( '.wp-lightbox-container' );
		}
	);
	if ( ! links.length || typeof HTMLDialogElement !== 'function' ) {
		return;
	}

	var dialog = document.createElement( 'dialog' );
	dialog.className = 'eb-lightbox';
	dialog.setAttribute( 'aria-label', 'Bildansicht' );
	dialog.innerHTML =
		'<form method="dialog"><button class="eb-lightbox__close" aria-label="Schließen">×</button></form>' +
		'<figure><img alt=""><figcaption></figcaption></figure>';
	document.body.appendChild( dialog );
	var img = dialog.querySelector( 'img' );
	var cap = dialog.querySelector( 'figcaption' );

	dialog.addEventListener( 'click', function ( e ) {
		if ( e.target === dialog || e.target === img ) {
			dialog.close();
		}
	} );
	dialog.addEventListener( 'close', function () {
		img.removeAttribute( 'src' );
	} );

	links.forEach( function ( a ) {
		a.addEventListener( 'click', function ( e ) {
			if ( e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0 ) {
				return;
			}
			e.preventDefault();
			var thumb = a.querySelector( 'img' );
			var caption = a.closest( 'figure, .wp-caption' );
			caption = caption && caption.querySelector( 'figcaption, .wp-caption-text' );
			img.src = a.href;
			img.alt = thumb.alt || '';
			cap.textContent = caption ? caption.textContent : '';
			cap.hidden = ! cap.textContent;
			dialog.showModal();
		} );
	} );
} )();
