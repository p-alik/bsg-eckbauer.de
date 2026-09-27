( function () {
	var KEY = 'eb-theme';
	var ORDER = [ 'auto', 'light', 'dark' ];
	var LABELS = { auto: 'automatisch', light: 'hell', dark: 'dunkel' };
	var root = document.documentElement;
	var mql = window.matchMedia( '(prefers-color-scheme: dark)' );

	function read() {
		try {
			var v = localStorage.getItem( KEY );
			return ORDER.indexOf( v ) > -1 ? v : 'auto';
		} catch ( e ) {
			return 'auto';
		}
	}

	function write( mode ) {
		try {
			if ( mode === 'auto' ) {
				localStorage.removeItem( KEY );
			} else {
				localStorage.setItem( KEY, mode );
			}
		} catch ( e ) {}
	}

	function syncThemeColor( mode ) {
		var dark = mode === 'dark' || ( mode === 'auto' && mql.matches );
		document.querySelectorAll( 'meta[name="theme-color"]' ).forEach( function ( m ) {
			if ( mode === 'auto' ) {
				m.content = m.media.indexOf( 'dark' ) > -1 ? '#0c0c0b' : '#1e1e1e';
			} else {
				m.content = dark ? '#0c0c0b' : '#1e1e1e';
			}
		} );
	}

	function apply( mode ) {
		if ( mode === 'auto' ) {
			root.removeAttribute( 'data-theme' );
		} else {
			root.setAttribute( 'data-theme', mode );
		}
		document.querySelectorAll( '.eb-theme-toggle' ).forEach( function ( btn ) {
			btn.dataset.mode = mode;
			btn.setAttribute( 'aria-label', 'Farbschema: ' + LABELS[ mode ] + ' (umschalten)' );
			btn.title = 'Farbschema: ' + LABELS[ mode ];
		} );
		syncThemeColor( mode );
	}

	function init() {
		apply( read() );
		document.querySelectorAll( '.eb-theme-toggle' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var next = ORDER[ ( ORDER.indexOf( read() ) + 1 ) % ORDER.length ];
				write( next );
				apply( next );
			} );
		} );
		mql.addEventListener( 'change', function () {
			syncThemeColor( read() );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
