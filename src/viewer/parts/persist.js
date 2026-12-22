/**
 * Viewer: Remembers the page and zoom for the next visit, and reads #page= links.
 */
/**
 * Remembers the page and zoom for the next visit, and reads #page= links.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupPersist( viewer ) {
	var container = viewer.container;
	var fileUrl = viewer.fileUrl;
	var state = viewer.state;
	viewer.pageFromHash = pageFromHash;
	viewer.persistLocation = persistLocation;
	viewer.persistZoom = persistZoom;
	viewer.restoreZoom = restoreZoom;
	viewer.resumeKey = resumeKey;

	// A signed file address changes over time, so the page remembers its
	// document by data-resume-key when the server gives one.
	var storeKey = container.getAttribute( 'data-resume-key' ) || fileUrl;

	function resumeKey() {
		return 'flipset:page:' + storeKey;
	}

	function zoomKey() {
		return 'flipset:zoom:' + storeKey;
	}

	// The zoom is kept on this device the way the last page is, and given back on the next visit.
	function persistZoom() {
		if ( container.getAttribute( 'data-resume' ) === '0' ) {
			return;
		}
		try {
			window.localStorage.setItem( zoomKey(), state.fitMode + '|' + String( Math.round( state.zoom * 100 ) / 100 ) );
		} catch ( err ) {
			// Private mode or blocked storage.
		}
	}

	function restoreZoom() {
		if ( container.getAttribute( 'data-resume' ) === '0' || viewer.autoSecs > 0 ) {
			return; // A slideshow waits while zoomed in, so it starts from the fitted page.
		}
		try {
			var parts = String( window.localStorage.getItem( zoomKey() ) || '' ).split( '|' );
			var zoom = parseFloat( parts[ 1 ] );
			if ( parts[ 0 ] === 'none' && isFinite( zoom ) && zoom >= 0.4 && zoom <= 3 ) {
				state.fitMode = 'none';
				state.zoom = zoom;
			} else if ( parts[ 0 ] === 'width' ) {
				state.fitMode = 'width';
			}
		} catch ( err ) {
			// Private mode or blocked storage.
		}
	}

	function pageFromHash() {
		var hash = window.location.hash || '';
		var match = hash.match( /^#(?:flipset-)?page=(\d+)/i );
		if ( match ) {
			return parseInt( match[ 1 ], 10 );
		}
		return 0;
	}

	function persistLocation() {
		window.clearTimeout( viewer.persistTimer );
		viewer.persistTimer = window.setTimeout( function () {
			if ( container.getAttribute( 'data-hash' ) !== '0' ) {
				var cur = window.location.hash || '';
				var allowed = ! cur || /^#(?:flipset-)?page=\d+/i.test( cur );
				if ( allowed && window.history && window.history.replaceState ) {
					var next = '#page=' + state.page;
					if ( cur !== next ) {
						window.history.replaceState( null, '', window.location.pathname + window.location.search + next );
					}
				}
			}
			if ( container.getAttribute( 'data-resume' ) !== '0' ) {
				try {
					window.localStorage.setItem( resumeKey(), String( state.page ) );
				} catch ( err ) {
					// Private mode or blocked storage.
				}
			}
		}, 80 );
	}
}
