/**
 * Viewer: Laying out page slots for the view and moving to a page.
 */
import { playPageTurnSound } from '../sound.js';
import { clamp, clearChildren } from '../utils.js';

/**
 * Laying out page slots for the view and moving to a page.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupNavigate( viewer ) {
	var container = viewer.container;
	var applyFlipOffsets = viewer.applyFlipOffsets;
	var beginFlip = viewer.beginFlip;
	var disconnectPageObserver = viewer.disconnectPageObserver;
	var dispatchEvent = viewer.dispatchEvent;
	var dispatchPage = viewer.dispatchPage;
	var fileUrl = viewer.fileUrl;
	var fitShellToBook = viewer.fitShellToBook;
	var hideLoader = viewer.hideLoader;
	var holdFocus = viewer.holdFocus;
	var i18n = viewer.i18n;
	var isNarrow = viewer.isNarrow;
	var makeSlot = viewer.makeSlot;
	var pagesEl = viewer.pagesEl;
	var persistLocation = viewer.persistLocation;
	var prefetchNext = viewer.prefetchNext;
	var reducedMotion = viewer.reducedMotion;
	var releaseSlotCanvas = viewer.releaseSlotCanvas;
	var renderSlot = viewer.renderSlot;
	var retireSlots = viewer.retireSlots;
	var runFlip = viewer.runFlip;
	var scrollSlotSize = viewer.scrollSlotSize;
	var scrollToSpot = viewer.scrollToSpot;
	var showCurrentThumb = viewer.showCurrentThumb;
	var state = viewer.state;
	var status = viewer.status;
	var updateToolbar = viewer.updateToolbar;
	var viewMode = viewer.viewMode;
	var visibleNums = viewer.visibleNums;
	viewer.goTo = goTo;
	viewer.renderCurrent = renderCurrent;
	viewer.updateVisibleScrollPage = updateVisibleScrollPage;

	function rebuildSlots() {
		disconnectPageObserver();
		retireSlots();
		clearChildren( pagesEl );
		if ( viewer.flipStage ) {
			pagesEl.appendChild( viewer.flipStage );
		}
		var mode = viewMode();
		pagesEl.classList.toggle( 'is-scroll', mode === 'scroll' );
		pagesEl.classList.toggle( 'is-spread', mode === 'spread' );
		pagesEl.classList.toggle( 'is-page', mode === 'page' );
		pagesEl.classList.toggle( 'is-flip', mode === 'flip' );
		visibleNums().forEach( function ( n ) {
			var slot = makeSlot( n );
			viewer.slots.push( slot );
			pagesEl.appendChild( slot.wrap );
		} );
		applyFlipOffsets();
		if ( mode === 'scroll' && typeof window.IntersectionObserver === 'function' ) {
			viewer.pageObserver = new window.IntersectionObserver(
				function ( entries ) {
					entries.forEach( function ( entry ) {
						var n = Number( entry.target.getAttribute( 'data-page' ) );
						var slot = viewer.slots.filter( function ( s ) {
							return s.pageNum === n;
						} )[ 0 ];
						if ( ! slot ) {
							return;
						}
						if ( entry.isIntersecting ) {
							if ( ! slot.rendered ) {
								renderSlot( slot );
							}
						} else {
							// Memory virtualization: release canvas memory if the page is far
							// from the user's active viewport (prevents iOS Safari memory crashes).
							if ( slot.rendered && Math.abs( slot.pageNum - state.page ) > 3 ) {
								releaseSlotCanvas( slot );
							}
						}
					} );
				},
				{ root: pagesEl, rootMargin: '300px 0px', threshold: 0.01 }
			);
			viewer.slots.forEach( function ( slot ) {
				viewer.pageObserver.observe( slot.wrap );
			} );
		}
	}

	function slotsMatch( expected ) {
		if ( viewer.slots.length !== expected.length ) {
			return false;
		}
		return viewer.slots.every( function ( slot, i ) {
			return slot.pageNum === expected[ i ];
		} );
	}

	function scrollSlotIntoView( pageNum ) {
		if ( viewer.linkSpot && viewer.linkSpot.page === pageNum && scrollToSpot( pageNum, viewer.linkSpot.top ) ) {
			return;
		}
		var slot = viewer.slots.filter( function ( s ) {
			return s.pageNum === pageNum;
		} )[ 0 ];
		if ( slot && slot.wrap.scrollIntoView ) {
			slot.wrap.scrollIntoView( { block: 'start', inline: 'nearest' } );
		}
	}

	// Where the reader is in scroll view: how far down the current page the top of the view lies,
	// as a share of the page's height. Null when that page is not on screen.
	function scrollAnchor() {
		var slot = slotOf( state.page );
		var box = pagesEl.getBoundingClientRect();
		var r = slot ? slot.wrap.getBoundingClientRect() : null;
		if ( ! r || ! r.height || r.bottom <= box.top || r.top >= box.bottom ) {
			return null;
		}
		return ( box.top - r.top ) / r.height;
	}

	function restoreScrollAnchor( share ) {
		var slot = slotOf( state.page );
		var box = pagesEl.getBoundingClientRect();
		var r = slot.wrap.getBoundingClientRect();
		pagesEl.scrollTop += r.top + share * r.height - box.top;
	}

	function slotOf( pageNum ) {
		return viewer.slots.filter( function ( s ) {
			return s.pageNum === pageNum;
		} )[ 0 ];
	}

	// The view or the zoom changed: every page takes its new size at once, and pages out of sight
	// give their pixels back. The observer then draws the ones in view.
	function resizeScrollSlots() {
		viewer.slots.forEach( function ( slot ) {
			var size = scrollSlotSize( slot.pageNum );
			if ( size ) {
				slot.wrap.style.width = size.w + 'px';
				slot.wrap.style.height = size.h + 'px';
			}
		} );
	}

	function redrawScrollSlots() {
		var box = pagesEl.getBoundingClientRect();
		viewer.slots.forEach( function ( slot ) {
			if ( slot.rendered ) {
				var r = slot.wrap.getBoundingClientRect();
				if ( r.bottom < box.top - 300 || r.top > box.bottom + 300 ) {
					releaseSlotCanvas( slot );
				}
				slot.rendered = false;
			}
			if ( viewer.pageObserver ) {
				// Observing again makes it report, so pages already in view are drawn anew.
				viewer.pageObserver.unobserve( slot.wrap );
				viewer.pageObserver.observe( slot.wrap );
			}
		} );
	}

	function updateVisibleScrollPage() {
		if ( viewMode() !== 'scroll' || ! viewer.slots.length ) {
			return;
		}
		var box = pagesEl.getBoundingClientRect();
		var targetY = box.top + Math.min( box.height, 80 );
		var best = state.page;
		var bestDist = Infinity;
		viewer.slots.forEach( function ( slot ) {
			var r = slot.wrap.getBoundingClientRect();
			var d = Math.abs( r.top - targetY );
			if ( d < bestDist ) {
				bestDist = d;
				best = slot.pageNum;
			}
		} );
		if ( best !== state.page ) {
			state.page = best;
			updateToolbar();
			persistLocation();
			dispatchPage();
		}
	}

	function showRenderError( err ) {
		if ( err && err.name === 'RenderingCancelledException' ) {
			return;
		}
		if ( window.console && window.console.error ) {
			window.console.error( 'Flipset: page render failed', err );
		}
		hideLoader();
		if ( ! status.parentNode ) {
			container.appendChild( status );
		}
		status.hidden = false;
		status.classList.add( 'flipset-error' );
		status.setAttribute( 'role', 'alert' );
		status.textContent = '';
		status.appendChild( viewer.errorCard( {
			title: i18n.errRenderTitle || 'This page could not be shown',
			desc: i18n.errRenderDesc || 'The page did not draw. Try again, or open the PDF directly.',
			onRetry: retryRender,
			openUrl: fileUrl
		} ) );
		dispatchEvent( 'flipset:error', { stage: 'render', kind: 'render', error: err } );
	}

	function retryRender() {
		holdFocus( status );
		status.classList.remove( 'flipset-error' );
		status.setAttribute( 'role', 'status' );
		status.textContent = '';
		status.hidden = true;
		renderCurrent();
	}

	function renderCurrent() {
		if ( ! state.pdf ) {
			return Promise.resolve();
		}
		if ( state.textView ) {
			updateToolbar();
			return Promise.resolve();
		}
		container.classList.toggle( 'is-narrow', isNarrow() );
		fitShellToBook();
		var mode = viewMode();
		var expected = visibleNums();
		var share = null;
		if ( ! slotsMatch( expected ) ) {
			rebuildSlots();
		} else if ( mode === 'scroll' && ! viewer.linkSpot ) {
			share = scrollAnchor();
		}
		container.style.overflow = 'hidden';
		pagesEl.style.overflow = ( mode === 'scroll' || state.fitMode === 'none' || state.tool === 'pan' ) ? 'auto' : 'hidden';

		if ( mode === 'scroll' ) {
			resizeScrollSlots();
			if ( share !== null ) {
				restoreScrollAnchor( share );
			} else {
				scrollSlotIntoView( state.page );
			}
			redrawScrollSlots();
			var nearby = viewer.slots.filter( function ( slot ) {
				return Math.abs( slot.pageNum - state.page ) <= 1;
			} );
			var chain = Promise.resolve();
			nearby.forEach( function ( slot ) {
				chain = chain.then( function () {
					return renderSlot( slot );
				} );
			} );
			var target = state.page;
			return chain.then( function () {
				if ( share === null && target === state.page ) {
					scrollSlotIntoView( target );
				}
				updateToolbar();
			} ).catch( showRenderError );
		}

		var all = Promise.resolve();
		viewer.slots.forEach( function ( slot ) {
			all = all.then( function () {
				return renderSlot( slot );
			} );
		} );
		return all.then( function () {
			applyFlipOffsets();
			updateToolbar();
			prefetchNext();
		} ).catch( showRenderError );
	}

	function goTo( page, opts ) {
		var silent = opts && opts.silent;
		page = clamp( parseInt( page, 10 ) || 1, 1, state.numPages );
		var changed = page !== state.page;
		var prevPage = state.page;
		if ( viewer.linkSpot && viewer.linkSpot.page !== page ) {
			viewer.linkSpot = null;
		}
		state.page = page;
		var mode = viewMode();
		var flipCtx = null;
		if ( mode === 'flip' && changed && ! silent && ! state.textView && state.fitMode !== 'none' && ! reducedMotion() && ! slotsMatch( visibleNums() ) ) {
			// beginFlip() thinks in screen terms: +1 turns the right-hand leaf over to the left.
			var turn = page > prevPage ? 1 : -1;
			flipCtx = beginFlip( state.rtl ? -turn : turn );
		}
		var after = function () {
			viewer.autoLastTurn = Date.now(); // A turn by hand restarts the slideshow's wait.
			persistLocation();
			if ( changed ) {
				showCurrentThumb();
			}
			if ( changed && ! silent ) {
				if ( mode === 'flip' ) {
					playPageTurnSound();
				}
				dispatchPage();
			}
		};
		if ( state.textView ) {
			updateToolbar();
			after();
			return Promise.resolve();
		}
		if ( mode === 'scroll' && viewer.slots.length === state.numPages ) {
			var slot = viewer.slots.filter( function ( s ) {
				return s.pageNum === page;
			} )[ 0 ];
			return ( slot ? renderSlot( slot ) : Promise.resolve() ).then( function () {
				scrollSlotIntoView( page );
				updateToolbar();
				after();
			} ).catch( showRenderError );
		}
		return renderCurrent().then( function () {
			if ( flipCtx ) {
				runFlip( flipCtx );
			}
			after();
		} );
	}
}
