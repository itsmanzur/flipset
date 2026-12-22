/**
 * Viewer: Searching the document's text.
 */
import { countNeedle } from '../utils.js';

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
	viewer.focusFind = focusFind;

	function collectHits( query ) {
		var needle = query.toLowerCase();
		var hits = [];
		var chain = Promise.resolve();
		var n;
		for ( n = 1; n <= state.numPages; n++ ) {
			( function ( pageNum ) {
				chain = chain.then( function () {
					return pageText( pageNum ).then( function ( text ) {
						var c = countNeedle( text, needle );
						var i;
						for ( i = 0; i < c; i++ ) {
							hits.push( pageNum );
						}
					} );
				} );
			} )( n );
		}
		return chain.then( function () {
			return hits;
		} );
	}

	function findInDocument( dir ) {
		var query = findInput ? findInput.value.trim() : '';
		state.query = query;
		if ( ! query || ! state.pdf ) {
			state.findHits = [];
			state.findAt = 0;
			state.findQuery = '';
			highlightAll( '' );
			updateFindStatus();
			return;
		}

		function jump() {
			if ( ! state.findHits.length ) {
				highlightAll( query );
				updateFindStatus();
				dispatchEvent( 'flipset:search', { query: query, hitsCount: 0 } );
				return Promise.resolve();
			}
			if ( dir ) {
				state.findAt = ( state.findAt + dir + state.findHits.length ) % state.findHits.length;
			}
			var page = state.findHits[ state.findAt ];
			return goTo( page ).then( function () {
				highlightAll( query );
				updateFindStatus();
				dispatchEvent( 'flipset:search', { query: query, hitsCount: state.findHits.length, currentHit: state.findAt + 1 } );
			} );
		}

		if ( state.findQuery !== query ) {
			state.findQuery = query;
			state.findAt = 0;
			return collectHits( query ).then( function ( hits ) {
				state.findHits = hits;
				var i = 0;
				for ( ; i < hits.length; i++ ) {
					if ( hits[ i ] >= state.page ) {
						break;
					}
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
		highlightAll( '' );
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
