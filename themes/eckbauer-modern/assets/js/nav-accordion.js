/**
 * Mobile overlay menu: collapse submenus into accordions.
 * Core's overlay shows every submenu expanded — with 35 menu items that is
 * a very long list on a phone. Desktop dropdowns are left to core.
 */
( function () {
	document.querySelectorAll( '.eb-site-header .wp-block-navigation-item.has-child' ).forEach( function ( li, i ) {
		var sub = li.querySelector( ':scope > .wp-block-navigation__submenu-container' );
		var link = li.querySelector( ':scope > .wp-block-navigation-item__content' );
		if ( ! sub || ! link ) {
			return;
		}
		sub.id = sub.id || 'eb-submenu-' + i;
		li.classList.add( 'eb-collapsed' );

		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'eb-submenu-toggle';
		btn.setAttribute( 'aria-controls', sub.id );
		btn.setAttribute( 'aria-expanded', 'false' );
		btn.setAttribute( 'aria-label', 'Untermenü ' + link.textContent.trim() );

		btn.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			var open = li.classList.toggle( 'eb-collapsed' ) === false;
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );
		sub.insertAdjacentElement( 'beforebegin', btn );
	} );
} )();
