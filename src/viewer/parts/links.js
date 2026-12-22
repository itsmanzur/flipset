/**
 * Viewer: Links inside the PDF: jumps within the document, outside links, and the Back button.
 */
import { clamp } from '../utils.js';

/**
 * Links inside the PDF: jumps within the document, outside links, and the Back button.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupLinks( viewer ) {
	var container = viewer.container;
	var backBtn = viewer.backBtn;
	var i18n = viewer.i18n;
	var labelFor = viewer.labelFor;
	var pagesEl = viewer.pagesEl;
	var state = viewer.state;
	viewer.followLink = followLink;
	viewer.goBackFromJump = goBackFromJump;
	viewer.goToDest = goToDest;
	viewer.nameLinks = nameLinks;
	viewer.scrollToSpot = scrollToSpot;

	// A destination as { page, top }: top is how far down the page the target is (0 to 1),
	// or null when the destination names only the page.
	function resolveDest( dest ) {
		if ( ! dest || ! state.pdf ) {
			return Promise.resolve( null );
		}
		var ready = typeof dest === 'string' ? state.pdf.getDestination( dest ) : Promise.resolve( dest );
		return ready.then( function ( destArray ) {
			if ( ! Array.isArray( destArray ) || destArray[ 0 ] === undefined || destArray[ 0 ] === null ) {
				return null;
			}
			var first = destArray[ 0 ];
			// A page reference, or (in some files) a zero-based page number.
			var index = typeof first === 'number' ? Promise.resolve( first ) : state.pdf.getPageIndex( first );
			return index.then( function ( i ) {
				var page = clamp( i + 1, 1, state.numPages );
				var kind = destArray[ 1 ] && destArray[ 1 ].name;
				var y = null;
				if ( kind === 'XYZ' ) {
					y = destArray[ 3 ];
				} else if ( kind === 'FitH' || kind === 'FitBH' ) {
					y = destArray[ 2 ];
				} else if ( kind === 'FitR' ) {
					y = destArray[ 5 ];
				}
				if ( typeof y !== 'number' ) {
					return { page: page, top: null };
				}
				return state.pdf.getPage( page ).then( function ( pdfPage ) {
					var v = pdfPage.view || [ 0, 0, 0, 0 ];
					var h = v[ 3 ] - v[ 1 ];
					return { page: page, top: h > 0 ? clamp( ( v[ 3 ] - y ) / h, 0, 1 ) : null };
				} );
			} );
		} ).catch( function () {
			return null;
		} );
	}

	// The spot a link pointed at, kept until the reader moves on, so a later re-render (resize,
	// zoom, pages arriving in scroll view) shows that spot instead of the top of the page.
	viewer.linkSpot = null;
	[ 'wheel', 'touchstart', 'pointerdown' ].forEach( function ( type ) {
		pagesEl.addEventListener( type, function () {
			viewer.linkSpot = null;
		}, { passive: true } );
	} );

	// After a jump, bring the target spot to the top when the page is taller than the view.
	function scrollToSpot( pageNum, top ) {
		if ( top === null || top === undefined || state.rotation % 360 !== 0 ) {
			return false;
		}
		var slot = viewer.slots.filter( function ( s ) {
			return s.pageNum === pageNum;
		} )[ 0 ];
		if ( ! slot || pagesEl.scrollHeight <= pagesEl.clientHeight + 2 ) {
			return false;
		}
		var slotTop = slot.wrap.getBoundingClientRect().top - pagesEl.getBoundingClientRect().top + pagesEl.scrollTop;
		pagesEl.scrollTop = Math.max( 0, slotTop + top * slot.wrap.offsetHeight - 16 );
		return true;
	}

	function goToDest( dest ) {
		return resolveDest( dest ).then( function ( target ) {
			if ( ! target ) {
				return;
			}
			viewer.linkSpot = target.top === null ? null : target;
			return viewer.goTo( target.page ).then( function () {
				scrollToSpot( target.page, target.top );
			} );
		} );
	}

	// Pages left by following a link inside the PDF, newest last, for the Back control.
	var jumpBack = [];
	viewer.jumpBack = jumpBack;

	function updateBackButton() {
		var last = jumpBack[ jumpBack.length - 1 ];
		backBtn.hidden = ! last;
		if ( last ) {
			var arrow = document.createElement( 'span' );
			arrow.setAttribute( 'aria-hidden', 'true' );
			arrow.textContent = state.rtl ? '\u2192' : '\u2190';
			backBtn.replaceChildren( arrow, document.createTextNode( ' ' + ( i18n.backToPage || 'Back to page %s' ).replace( '%s', labelFor( last ) ) ) );
		}
	}

	// Following a link moves focus off the page that is going away, so keep it in the viewer.
	function keepFocusAfterJump() {
		var active = document.activeElement;
		if ( active && active !== container && container.contains( active ) && active.closest && active.closest( '.flipset-annotation-layer' ) ) {
			container.focus( { preventScroll: true } );
		}
	}

	function followLink( dest ) {
		var from = state.page;
		return resolveDest( dest ).then( function ( target ) {
			if ( ! target ) {
				return;
			}
			if ( target.page !== from ) {
				jumpBack.push( from );
				if ( jumpBack.length > 20 ) {
					jumpBack.shift();
				}
			}
			keepFocusAfterJump();
			viewer.linkSpot = target.top === null ? null : target;
			return viewer.goTo( target.page ).then( function () {
				scrollToSpot( target.page, target.top );
				updateBackButton();
			} );
		} );
	}

	function goBackFromJump() {
		var page = jumpBack.pop();
		updateBackButton();
		if ( page ) {
			if ( backBtn.hidden && document.activeElement === backBtn ) {
				container.focus( { preventScroll: true } );
			}
			viewer.goTo( page );
		}
	}

	// Name each link from the words it covers, so a screen reader says where it goes.
	function linkWords( annot, items ) {
		var r = annot.rect;
		if ( ! r || r.length < 4 ) {
			return '';
		}
		var x1 = Math.min( r[ 0 ], r[ 2 ] );
		var x2 = Math.max( r[ 0 ], r[ 2 ] );
		var y1 = Math.min( r[ 1 ], r[ 3 ] );
		var y2 = Math.max( r[ 1 ], r[ 3 ] );
		var words = [];
		( items || [] ).forEach( function ( it ) {
			if ( ! it || ! it.str || ! it.transform ) {
				return;
			}
			var x = it.transform[ 4 ];
			var y = it.transform[ 5 ] + ( it.height || 0 ) / 3;
			var w = it.width || 0;
			if ( y >= y1 - 1 && y <= y2 + 1 && x < x2 && x + w > x1 ) {
				words.push( it.str );
			}
		} );
		return words.join( ' ' ).replace( /\s+/g, ' ' ).trim();
	}

	function hostOf( url ) {
		try {
			return new URL( url, window.location.href ).host || url;
		} catch ( e ) {
			return url;
		}
	}

	function nameLinks( page, annotations, layerEl ) {
		var links = annotations.filter( function ( a ) {
			return a && a.subtype === 'Link' && ( a.url || a.dest );
		} );
		if ( ! links.length ) {
			return Promise.resolve();
		}
		return page.getTextContent().then( function ( content ) {
			var items = content && content.items;
			return Promise.all( links.map( function ( a ) {
				var id = String( a.id );
				var section = layerEl.querySelector( '[data-annotation-id="' + ( window.CSS && CSS.escape ? CSS.escape( id ) : id ) + '"]' );
				var link = section ? section.querySelector( 'a' ) : null;
				if ( ! link ) {
					return undefined;
				}
				var words = ( a.contentsObj && a.contentsObj.str ) || linkWords( a, items );
				if ( a.url ) {
					link.setAttribute( 'aria-label', ( words || hostOf( a.url ) ) + ' ' + ( i18n.newTab || '(opens in a new tab)' ) );
					link.setAttribute( 'title', a.url );
					return undefined;
				}
				return resolveDest( a.dest ).then( function ( target ) {
					if ( ! target ) {
						return;
					}
					var where = ( i18n.goToPage || 'Go to page %s' ).replace( '%s', labelFor( target.page ) );
					link.setAttribute( 'aria-label', words || where );
					link.setAttribute( 'title', where );
				} );
			} ) );
		} ).catch( function () {
			return undefined;
		} );
	}
}
