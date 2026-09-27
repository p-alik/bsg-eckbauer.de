/**
 * Wrap each TablePress table in a scrollable div so wide tables scroll
 * horizontally instead of overflowing the content column.
 * (Same approach as the Eckbauer child theme.)
 */
( function () {
	document.querySelectorAll( '.tablepress' ).forEach( function ( table ) {
		if ( table.parentNode.classList.contains( 'tablepress-scroll-wrapper' ) ) {
			return;
		}
		var div = document.createElement( 'div' );
		div.className = 'tablepress-scroll-wrapper';
		div.tabIndex = 0; // scrollable region must be keyboard-focusable
		div.setAttribute( 'role', 'region' );
		div.setAttribute( 'aria-label', table.querySelector( 'caption' ) ? table.querySelector( 'caption' ).textContent : 'Tabelle' );
		table.parentNode.insertBefore( div, table );
		div.appendChild( table );
	} );
} )();
