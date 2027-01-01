/**
 * Viewer: Searching the document's text.
 */
import { findAll, foldQuery } from '../search-text.js';

/**
 * Searching the document's text.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupFind( viewer ) {
	var toolbar = viewer.toolbar;
	var dispatchEvent = viewer.dispatchEvent;
	var findInput = viewer.findInput;
	var goTo = viewer.goTo;
	var highlightAll = viewer.highlightAll;
	var moreBtn = viewer.moreBtn;
	var pageText = viewer.pageText;
	var state = viewer.state;
	var updateFindStatus = viewer.updateFindStatus;
	viewer.clearFind = clearFind;
	viewer.findInDocument = findInDocument;
	viewer.findText = findText;
	viewer.focusFind = focusFind;

	// Every match in the document, in reading order: { page, index }, index counting on its page.
	function collectHits( query ) {
		var needle = foldQuery( query );
		var hits = [];
		var chain = Promise.resolve();
		var n;
		for ( n = 1; n <= state.numPages; n++ ) {
			( function ( pageNum ) {
				chain = chain.then( function () {
					return state.query === query ? pageText( pageNum ) : ''; // A newer search took over.
				} ).then( function ( text ) {
					findAll( text, needle ).forEach( function ( at, index ) {
						hits.push( { page: pageNum, index: index } );
					} );
				} );
			} )( n );
		}
		return chain.then( function () {
			return hits;
		} );
	}

	function findInDocument( dir ) {
		return search( findInput ? findInput.value.trim() : '', dir, state.page );
	}

	/**
	 * Find text and show the first match, as if the reader had typed it in the find box.
	 *
	 * @param {string} text What to look for.
	 * @return {Promise<number>} How many matches there are.
	 */
	function findText( text ) {
		var query = String( text || '' ).trim();
		if ( findInput ) {
			findInput.value = query;
		}
		state.findQuery = '';
		return search( query, 0, 1 ).then( function () {
			return state.query === query ? state.findHits.length : 0;
		} );
	}

	// Look for `query`; a new search starts at the first match on or after page `from`.
	function search( query, dir, from ) {
		state.query = query;
		if ( ! foldQuery( query ) || ! state.pdf ) {
			state.query = '';
			state.findHits = [];
			state.findAt = 0;
			state.findQuery = '';
			highlightAll();
			updateFindStatus();
			return Promise.resolve();
		}

		function jump() {
			if ( ! state.findHits.length ) {
				highlightAll();
				updateFindStatus();
				dispatchEvent( 'flipset:search', { query: query, hitsCount: 0 } );
				return Promise.resolve();
			}
			if ( dir ) {
				state.findAt = ( state.findAt + dir + state.findHits.length ) % state.findHits.length;
			}
			var hit = state.findHits[ state.findAt ];
			viewer.findTarget = hit;
			return goTo( hit.page ).then( function () {
				highlightAll();
				updateFindStatus();
				dispatchEvent( 'flipset:search', { query: query, hitsCount: state.findHits.length, currentHit: state.findAt + 1 } );
			} );
		}

		if ( state.findQuery !== query ) {
			return collectHits( query ).then( function ( hits ) {
				if ( state.query !== query ) {
					return undefined; // The reader is already looking for something else.
				}
				state.findQuery = query;
				state.findHits = hits;
				var i = 0;
				while ( i < hits.length && hits[ i ].page < from ) {
					i++;
				}
				state.findAt = i < hits.length ? i : 0;
				dir = 0;
				return jump();
			} );
		}
		return jump();
	}

	function clearFind() {
		if ( findInput ) {
			findInput.value = '';
		}
		state.query = '';
		state.findHits = [];
		state.findAt = 0;
		state.findQuery = '';
		viewer.findTarget = null;
		highlightAll();
		updateFindStatus();
	}

	function focusFind() {
		if ( toolbar && toolbar.classList.contains && window.matchMedia && window.matchMedia( '(max-width: 720px)' ).matches ) {
			toolbar.classList.add( 'is-more-open' );
			if ( moreBtn ) {
				moreBtn.setAttribute( 'aria-expanded', 'true' );
			}
		}
		if ( findInput ) {
			findInput.focus();
			if ( findInput.select ) {
				findInput.select();
			}
		}
	}
}
