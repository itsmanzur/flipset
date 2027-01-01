/**
 * Viewer: Mouse and touch: drag to pan, swipe, pinch and double-tap to zoom.
 */
import { touchDistance } from '../utils.js';

/**
 * Mouse and touch: drag to pan, swipe, pinch and double-tap to zoom.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupGestures( viewer ) {
	var container = viewer.container;
	var DOUBLE_TAP_ZOOM = viewer.DOUBLE_TAP_ZOOM;
	var fitPage = viewer.fitPage;
	var isNarrow = viewer.isNarrow;
	var nextPage = viewer.nextPage;
	var pagesEl = viewer.pagesEl;
	var prevPage = viewer.prevPage;
	var reducedMotion = viewer.reducedMotion;
	var setZoom = viewer.setZoom;
	var state = viewer.state;
	var updateVisibleScrollPage = viewer.updateVisibleScrollPage;
	var viewMode = viewer.viewMode;
	viewer.stopGlide = stopGlide;

	var swipeStart = null;
	var didPinch = false;
	var pinchStartDist = 0;
	var pinchStartZoom = 1;
	var pinchRatio = 1;
	var pinchCenter = { x: 0, y: 0 };
	var pan = { active: false, id: -1, x: 0, y: 0, sl: 0, st: 0, moved: 0, samples: [] };
	var panGlide = 0;
	var lastTap = { t: 0, x: 0, y: 0 };
	var tapStart = null;

	// Can the page be dragged? Zoomed in past the pane, in any view but continuous scroll (which
	// scrolls on its own). The hand tool always can.
	function canDragPage() {
		if ( state.tool === 'pan' ) {
			return true;
		}
		if ( state.fitMode !== 'none' || viewMode() === 'scroll' ) {
			return false;
		}
		return pagesEl.scrollWidth > pagesEl.clientWidth + 1 || pagesEl.scrollHeight > pagesEl.clientHeight + 1;
	}

	function stopGlide() {
		if ( panGlide ) {
			window.cancelAnimationFrame( panGlide );
			panGlide = 0;
		}
	}

	// Keep gliding after the finger or mouse lets go, slowing down like something with weight.
	function startGlide( vx, vy ) {
		stopGlide();
		if ( reducedMotion() || Math.abs( vx ) + Math.abs( vy ) < 0.05 ) {
			return;
		}
		var last = 0;
		function step( now ) {
			var dt = last ? Math.min( 48, now - last ) : 16;
			last = now;
			var beforeL = pagesEl.scrollLeft;
			var beforeT = pagesEl.scrollTop;
			pagesEl.scrollLeft = beforeL - vx * dt;
			pagesEl.scrollTop = beforeT - vy * dt;
			if ( pagesEl.scrollLeft === beforeL ) {
				vx = 0; // Hit the edge: no more motion that way.
			}
			if ( pagesEl.scrollTop === beforeT ) {
				vy = 0;
			}
			var slow = Math.exp( -dt / 325 );
			vx *= slow;
			vy *= slow;
			if ( Math.abs( vx ) + Math.abs( vy ) < 0.02 ) {
				panGlide = 0;
				return;
			}
			panGlide = window.requestAnimationFrame( step );
		}
		panGlide = window.requestAnimationFrame( step );
	}

	pagesEl.addEventListener( 'pointerdown', function ( e ) {
		stopGlide();
		if ( pan.active ) {
			endPan( e, true ); // A second finger: a pinch is starting, not a drag.
			return;
		}
		var byHand = state.tool === 'pan' && e.button === 0;
		var byTouch = e.pointerType !== 'mouse' && e.isPrimary && canDragPage();
		if ( ! byHand && ! byTouch ) {
			return;
		}
		pan.active = true;
		pan.id = e.pointerId;
		pan.x = e.clientX;
		pan.y = e.clientY;
		pan.sl = pagesEl.scrollLeft;
		pan.st = pagesEl.scrollTop;
		pan.moved = 0;
		pan.samples = [ { t: e.timeStamp, x: e.clientX, y: e.clientY } ];
		container.classList.add( 'is-panning' );
		if ( pagesEl.setPointerCapture ) {
			pagesEl.setPointerCapture( e.pointerId );
		}
		if ( byHand ) {
			e.preventDefault();
		}
	} );
	pagesEl.addEventListener( 'pointermove', function ( e ) {
		if ( ! pan.active || e.pointerId !== pan.id ) {
			return;
		}
		pan.moved = Math.max( pan.moved, Math.abs( e.clientX - pan.x ) + Math.abs( e.clientY - pan.y ) );
		pagesEl.scrollLeft = pan.sl - ( e.clientX - pan.x );
		pagesEl.scrollTop = pan.st - ( e.clientY - pan.y );
		pan.samples.push( { t: e.timeStamp, x: e.clientX, y: e.clientY } );
		if ( pan.samples.length > 8 ) {
			pan.samples.shift();
		}
	} );
	function endPan( e, cancelled ) {
		if ( ! pan.active ) {
			return;
		}
		pan.active = false;
		container.classList.remove( 'is-panning' );
		var s = pan.samples;
		pan.samples = [];
		if ( cancelled || ! e || s.length < 2 ) {
			return;
		}
		// Speed over the last ~100 ms; a finger that rested before lifting does not glide.
		var end = s[ s.length - 1 ];
		if ( e.timeStamp - end.t > 80 ) {
			return;
		}
		var from = s[ 0 ];
		var i;
		for ( i = s.length - 1; i >= 0; i-- ) {
			if ( end.t - s[ i ].t > 100 ) {
				break;
			}
			from = s[ i ];
		}
		var dt = end.t - from.t;
		if ( dt > 0 ) {
			startGlide( ( end.x - from.x ) / dt, ( end.y - from.y ) / dt );
		}
	}
	pagesEl.addEventListener( 'pointerup', endPan );
	pagesEl.addEventListener( 'pointercancel', function ( e ) {
		endPan( e, true );
	} );
	pagesEl.addEventListener( 'wheel', stopGlide, { passive: true } );

	// A drag that ends on the page is not a click: it must not turn a page of the 3D book.
	pagesEl.addEventListener( 'click', function ( e ) {
		if ( pan.moved > 6 ) {
			pan.moved = 0;
			e.stopImmediatePropagation();
			e.preventDefault();
		}
	}, true );

	// The page under (or nearest to) a point.
	function slotAt( clientX, clientY ) {
		var best = null;
		var bestGap = Infinity;
		viewer.slots.forEach( function ( slot ) {
			var r = slot.wrap.getBoundingClientRect();
			var gap = Math.max( r.left - clientX, clientX - r.right, 0 ) + Math.max( r.top - clientY, clientY - r.bottom, 0 );
			if ( gap < bestGap ) {
				bestGap = gap;
				best = slot;
			}
		} );
		return best;
	}

	// Zoom to a level and keep the spot of the page under the pointer where it was.
	function zoomAround( next, clientX, clientY ) {
		var slot = slotAt( clientX, clientY );
		var before = slot ? slot.wrap.getBoundingClientRect() : null;
		var fx = before && before.width ? ( clientX - before.left ) / before.width : 0;
		var fy = before && before.height ? ( clientY - before.top ) / before.height : 0;
		var done = next === null ? fitPage() : setZoom( next );
		return Promise.resolve( done ).then( function () {
			if ( ! slot || slot.retired ) {
				return;
			}
			var after = slot.wrap.getBoundingClientRect();
			pagesEl.scrollLeft += after.left + fx * after.width - clientX;
			pagesEl.scrollTop += after.top + fy * after.height - clientY;
		} );
	}

	// Double-tap (or double-click with the hand tool): zoom in on the spot, or back to fit.
	function toggleZoomAt( clientX, clientY ) {
		stopGlide();
		return zoomAround( state.fitMode === 'none' ? null : DOUBLE_TAP_ZOOM, clientX, clientY );
	}

	pagesEl.addEventListener( 'dblclick', function ( e ) {
		if ( state.tool === 'pan' ) {
			e.preventDefault();
			toggleZoomAt( e.clientX, e.clientY );
		}
	} );

	pagesEl.addEventListener( 'touchstart', function ( e ) {
		if ( e.touches.length >= 2 ) {
			didPinch = true;
			swipeStart = null;
			pinchStartDist = touchDistance( e.touches[ 0 ], e.touches[ 1 ] );
			pinchStartZoom = state.fitMode === 'none' ? state.zoom : 1;
			pinchRatio = 1;
			var rect = pagesEl.getBoundingClientRect();
			pinchCenter = {
				x: ( ( e.touches[ 0 ].clientX + e.touches[ 1 ].clientX ) / 2 ) - rect.left,
				y: ( ( e.touches[ 0 ].clientY + e.touches[ 1 ].clientY ) / 2 ) - rect.top,
			};
			pagesEl.style.transformOrigin = pinchCenter.x + 'px ' + pinchCenter.y + 'px';
			pagesEl.style.willChange = 'transform';
		} else if ( e.touches.length === 1 && ! didPinch ) {
			tapStart = { x: e.touches[ 0 ].clientX, y: e.touches[ 0 ].clientY, t: Date.now() };
			if ( viewMode() !== 'scroll' && state.tool !== 'pan' && ! canDragPage() ) {
				swipeStart = { x: e.touches[ 0 ].clientX, y: e.touches[ 0 ].clientY };
			}
		}
	}, { passive: true } );

	pagesEl.addEventListener( 'touchmove', function ( e ) {
		if ( e.touches.length >= 2 && pinchStartDist > 0 ) {
			e.preventDefault();
			var dist = touchDistance( e.touches[ 0 ], e.touches[ 1 ] );
			pinchRatio = dist / pinchStartDist;
			if ( pinchRatio && isFinite( pinchRatio ) ) {
				// Phase 1: Hardware-accelerated GPU transform (smooth 60/120 fps, no canvas redraws)
				pagesEl.style.transform = 'scale(' + pinchRatio + ')';
			}
		}
	}, { passive: false } );

	pagesEl.addEventListener( 'touchend', function ( e ) {
		if ( e.touches.length > 0 ) {
			return;
		}
		if ( didPinch ) {
			// Phase 2: Clear GPU transform and perform a single high-resolution canvas redraw
			pagesEl.style.transform = '';
			pagesEl.style.transformOrigin = '';
			pagesEl.style.willChange = '';
			if ( pinchRatio && isFinite( pinchRatio ) && Math.abs( pinchRatio - 1 ) > 0.04 ) {
				var pane = pagesEl.getBoundingClientRect();
				zoomAround( pinchStartZoom * pinchRatio, pane.left + pinchCenter.x, pane.top + pinchCenter.y );
			}
			didPinch = false;
			pinchStartDist = 0;
			pinchRatio = 1;
			swipeStart = null;
			return;
		}
		var tapEnd = tapStart;
		tapStart = null;
		if ( tapEnd && e.changedTouches[ 0 ] ) {
			var tx = e.changedTouches[ 0 ].clientX;
			var ty = e.changedTouches[ 0 ].clientY;
			var now = Date.now();
			var isTap = now - tapEnd.t < 300 && Math.abs( tx - tapEnd.x ) + Math.abs( ty - tapEnd.y ) < 14;
			// In the 3D book a tap on the page turns it, so a double-tap would turn two pages.
			var tapTurns = viewMode() === 'flip' && ! isNarrow();
			var onControl = e.target && e.target.closest && e.target.closest( 'a, button' );
			if ( isTap && ! tapTurns && ! onControl ) {
				if ( now - lastTap.t < 320 && Math.abs( tx - lastTap.x ) + Math.abs( ty - lastTap.y ) < 40 ) {
					lastTap.t = 0;
					swipeStart = null;
					toggleZoomAt( tx, ty );
					return;
				}
				lastTap = { t: now, x: tx, y: ty };
			} else {
				lastTap.t = 0;
			}
		}
		if ( swipeStart && viewMode() !== 'scroll' && state.tool !== 'pan' && ! canDragPage() ) {
			var endX = ( e.changedTouches[ 0 ] && e.changedTouches[ 0 ].clientX ) || swipeStart.x;
			var endY = ( e.changedTouches[ 0 ] && e.changedTouches[ 0 ].clientY ) || swipeStart.y;
			var dx = endX - swipeStart.x;
			var dy = endY - swipeStart.y;
							// Natural horizontal dominant swipe detection (responsive on mobile & tablet)
			var absX = Math.abs( dx );
			var absY = Math.abs( dy );
			if ( absX >= 35 && absX > absY * 1.15 ) {
				// Swiping left turns forward in a book that reads left to right, right in one that reads right to left.
				if ( ( dx < 0 ) !== state.rtl ) {
					nextPage();
				} else {
					prevPage();
				}
			}
		}
		swipeStart = null;
		didPinch = false;
		pinchStartDist = 0;
		pinchRatio = 1;
	}, { passive: true } );

	pagesEl.addEventListener( 'scroll', function () {
		if ( viewMode() === 'scroll' ) {
			updateVisibleScrollPage();
		}
	}, { passive: true } );
}
