/**
 * Viewer: The page-turn animation.
 */
import { flipTier, noteFlipFrames } from '../flip-tier.js';
import { clamp } from '../utils.js';

/**
 * The page-turn animation.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupFlip( viewer ) {
	var pagesEl = viewer.pagesEl;
	var state = viewer.state;
	var viewMode = viewer.viewMode;
	var visibleNums = viewer.visibleNums;
	viewer.applyFlipOffsets = applyFlipOffsets;
	viewer.beginFlip = beginFlip;
	viewer.endFlip = endFlip;
	viewer.reducedMotion = reducedMotion;
	viewer.runFlip = runFlip;
	viewer.whenFlipDone = whenFlipDone;
	viewer.afterFlip = [];

	function reducedMotion() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	function slotRoles( list ) {
		var out = { left: null, right: null };
		// In a right-to-left book the lower page of a spread is on the right.
		var first = state.rtl ? 'right' : 'left';
		var second = state.rtl ? 'left' : 'right';
		if ( list.length >= 2 ) {
			out[ first ] = list[ 0 ];
			out[ second ] = list[ 1 ];
		} else if ( list.length === 1 ) {
			// The closed book shows its cover on the side away from the spine.
			if ( list[ 0 ].pageNum === 1 ) {
				out[ second ] = list[ 0 ];
			} else {
				out[ first ] = list[ 0 ];
			}
		}
		return out;
	}

	// Cover (page 1) sits on the right half and a lone last page on the
	// left half, like a real closed/ending book. A right-to-left book is the mirror image.
	function applyFlipOffsets() {
		viewer.slots.forEach( function ( s ) {
			s.wrap.style.marginLeft = '';
			s.wrap.style.marginRight = '';
		} );
		if ( viewMode() === 'flip' && viewer.slots.length === 1 && state.slotSize ) {
			var coverSide = viewer.slots[ 0 ].pageNum === 1 ? 'marginLeft' : 'marginRight';
			if ( state.rtl ) {
				coverSide = coverSide === 'marginLeft' ? 'marginRight' : 'marginLeft';
			}
			viewer.slots[ 0 ].wrap.style[ coverSide ] = state.slotSize.w + 'px';
		}
		decorateFlip();
	}

	// The look of a real book: which half each page is on, a hard cover on the first and last
	// page, and the edges of the page block beside the spread, thicker on the side that has
	// more pages behind it.
	var edgeEls = [];

	function clearEdges() {
		edgeEls.forEach( function ( el ) {
			if ( el.parentNode ) {
				el.parentNode.removeChild( el );
			}
		} );
		edgeEls = [];
	}

	function addEdge( slot, side, thickness ) {
		var el = document.createElement( 'div' );
		el.className = 'flipset-flip-edge is-' + side;
		el.setAttribute( 'aria-hidden', 'true' );
		var board = slot.wrap.classList.contains( 'is-hard-cover' ) ? 3 : 0; // The cover board sticks out a little.
		el.style.width = thickness + 'px';
		el.style.top = ( slot.wrap.offsetTop + 3 ) + 'px';
		el.style.height = Math.max( 0, slot.wrap.offsetHeight - 3 ) + 'px';
		el.style.left = ( side === 'left' ? slot.wrap.offsetLeft - thickness - board : slot.wrap.offsetLeft + slot.wrap.offsetWidth + board ) + 'px';
		pagesEl.appendChild( el );
		edgeEls.push( el );
	}

	function decorateFlip() {
		clearEdges();
		viewer.slots.forEach( function ( s ) {
			s.wrap.classList.remove( 'is-left-page', 'is-right-page', 'has-mate', 'is-hard-cover' );
		} );
		if ( viewMode() !== 'flip' || ! viewer.slots.length || ! state.slotSize ) {
			return;
		}
		var roles = slotRoles( viewer.slots );
		var n = state.numPages;
		viewer.slots.forEach( function ( s ) {
			s.wrap.classList.add( roles.left === s ? 'is-left-page' : 'is-right-page' );
			if ( viewer.slots.length === 2 ) {
				s.wrap.classList.add( 'has-mate' );
			}
			if ( s.pageNum === 1 || s.pageNum === n ) {
				s.wrap.classList.add( 'is-hard-cover' );
			}
		} );
		if ( n < 3 ) {
			return;
		}
		var nums = viewer.slots.map( function ( s ) {
			return s.pageNum;
		} );
		var before = Math.min.apply( null, nums ) - 1;
		var after = n - Math.max.apply( null, nums );
		var total = clamp( Math.round( n / 5 ) + 3, 4, 14 ); // The whole block, in pixels.
		var rest = Math.max( 1, n - nums.length );
		var behind = Math.round( ( total * before ) / rest );
		var ahead = Math.round( ( total * after ) / rest );
		var leftEdge = state.rtl ? ahead : behind;
		var rightEdge = state.rtl ? behind : ahead;
		if ( roles.left && leftEdge > 0 ) {
			addEdge( roles.left, 'left', leftEdge );
		}
		if ( roles.right && rightEdge > 0 ) {
			addEdge( roles.right, 'right', rightEdge );
		}
	}

	function snapCanvas( src ) {
		var c = document.createElement( 'canvas' );
		c.width = src.width;
		c.height = src.height;
		c.style.width = '100%';
		c.style.height = '100%';
		c.style.display = 'block';
		var ctx = c.getContext( '2d' );
		if ( ctx && src.width > 1 ) {
			ctx.drawImage( src, 0, 0 );
		}
		return c;
	}

	/**
	 * One vertical slice of a page, as its own small canvas. Copying pixels from
	 * canvas to canvas is quick; the old way, turning the page into a JPEG data URL
	 * and having the browser decode it again, held up the first frames of a turn.
	 *
	 * @param {HTMLCanvasElement} src   The page.
	 * @param {number}            index Slice number, from the left.
	 * @param {number}            count Number of slices.
	 * @return {HTMLCanvasElement} The slice, sized to fill its face.
	 */
	function sliceCanvas( src, index, count ) {
		if ( count <= 1 ) {
			return snapCanvas( src );
		}
		var x0 = Math.floor( ( src.width * index ) / count );
		var x1 = Math.min( src.width, Math.ceil( ( src.width * ( index + 1 ) ) / count ) + 1 );
		var c = document.createElement( 'canvas' );
		c.width = Math.max( 1, x1 - x0 );
		c.height = src.height;
		c.style.width = '100%';
		c.style.height = '100%';
		c.style.display = 'block';
		var ctx = c.getContext( '2d' );
		if ( ctx && src.width > 1 ) {
			ctx.drawImage( src, x0, 0, c.width, src.height, 0, 0, c.width, src.height );
		}
		return c;
	}

	/**
	 * Run something once the page has finished turning: drawing the text layer of
	 * the new pages and warming the next ones is main-thread work that made the
	 * leaf stutter when it ran during the turn.
	 *
	 * @param {Function} fn Callback.
	 */
	function whenFlipDone( fn ) {
		if ( viewer.flipBusy ) {
			viewer.afterFlip.push( fn );
		} else {
			fn();
		}
	}

	function flushAfterFlip() {
		var queue = viewer.afterFlip;
		viewer.afterFlip = [];
		if ( ! queue.length ) {
			return;
		}
		// Let the last frame of the turn reach the screen first. A reader who has
		// already started the next turn gets the work after that one instead.
		window.setTimeout( function () {
			queue.forEach( function ( fn ) {
				whenFlipDone( function () {
					try {
						fn();
					} catch ( err ) {
						// One failed layer does not stop the others.
					}
				} );
			} );
		}, 30 );
	}

	function endFlip() {
		if ( viewer.flipRaf ) {
			window.cancelAnimationFrame( viewer.flipRaf );
			viewer.flipRaf = 0;
		}
		viewer.flipTimers.forEach( function ( id ) {
			window.clearTimeout( id );
		} );
		viewer.flipTimers = [];
		if ( viewer.flipStage && viewer.flipStage.parentNode ) {
			viewer.flipStage.parentNode.removeChild( viewer.flipStage );
		}
		viewer.flipStage = null;
		viewer.flipBusy = false;
		pagesEl.classList.remove( 'is-flip-busy' );
		viewer.slots.forEach( function ( s ) {
			s.wrap.classList.remove( 'is-flip-hidden' );
		} );
		flushAfterFlip();
	}

	function beginFlip( dir ) {
		endFlip();
		if ( ! viewer.slots.length || ! state.slotSize ) {
			return null;
		}
		var roles = slotRoles( viewer.slots );
		var leafSlot = dir > 0 ? roles.right : roles.left;
		var coverSlot = dir > 0 ? roles.left : roles.right;
		if ( ! leafSlot || ! leafSlot.rendered ) {
			return null;
		}
		var tier = flipTier();
		// The cover board and the back cover do not bend. The leaf carries the page it lifts
		// and the one it lands on; if either is the first or last page, it is a board.
		var landing = slotRoles( visibleNums().map( function ( n ) {
			return { pageNum: n };
		} ) );
		var backSlot = dir > 0 ? landing.left : landing.right;
		var hardFront = leafSlot.pageNum === 1 || leafSlot.pageNum === state.numPages;
		var hardBack = !! backSlot && ( backSlot.pageNum === 1 || backSlot.pageNum === state.numPages );
		var rigid = hardFront || hardBack;
		var simple = tier <= 1;
		if ( ! leafSlot.canvas || leafSlot.canvas.width <= 1 ) {
			return null;
		}
		if ( window.getComputedStyle( pagesEl ).position === 'static' ) {
			pagesEl.style.position = 'relative';
		}
		var w = state.slotSize.w;
		var h = state.slotSize.h;
		var top = leafSlot.wrap.offsetTop;
		var spine = dir > 0 ? leafSlot.wrap.offsetLeft : leafSlot.wrap.offsetLeft + w;
		// 16 or 8 sub-strips bend the page; a single strip is a rigid leaf.
		var N = rigid ? 1 : ( tier >= 3 ? 16 : ( tier === 2 ? 8 : 1 ) );
		var sw = w / N;

		var stage = document.createElement( 'div' );
		stage.className = 'flipset-flip-stage';
		stage.style.perspective = Math.round( w * 7.5 ) + 'px';
		stage.style.perspectiveOrigin = spine + 'px ' + ( top + h / 2 ) + 'px';

		var landLeft = dir > 0 ? spine - w : spine;
		var cast = document.createElement( 'div' );
		cast.className = 'flipset-flip-cast';
		cast.style.left = landLeft + 'px';
		cast.style.top = top + 'px';
		cast.style.width = w + 'px';
		cast.style.height = h + 'px';
		cast.style.background = 'linear-gradient(to ' + ( dir > 0 ? 'left' : 'right' ) + ', rgba(0,0,0,0.55), rgba(0,0,0,0.02) 80%, rgba(0,0,0,0) 100%)';
		stage.appendChild( cast );

		var cover = null;
		if ( coverSlot && coverSlot.rendered ) {
			cover = document.createElement( 'div' );
			cover.className = 'flipset-flip-cover';
			cover.style.left = coverSlot.wrap.offsetLeft + 'px';
			cover.style.top = coverSlot.wrap.offsetTop + 'px';
			cover.style.width = w + 'px';
			cover.style.height = h + 'px';
			cover.appendChild( snapCanvas( coverSlot.canvas ) );
			stage.appendChild( cover );
		}

		var strips = [];
		var parent = null;
		var i;
		for ( i = 0; i < N; i++ ) {
			var el = document.createElement( 'div' );
			el.className = 'flipset-flip-strip';
			el.style.width = sw + 'px';
			el.style.height = h + 'px';
			el.style.transformOrigin = dir > 0 ? 'left center' : 'right center';

			var front = document.createElement( 'div' );
			front.className = 'flipset-flip-face';
			var back = document.createElement( 'div' );
			back.className = 'flipset-flip-face is-back';
			if ( hardFront ) {
				front.classList.add( 'is-hard' );
			}
			if ( hardBack ) {
				back.classList.add( 'is-hard' );
			}

			var fShade = document.createElement( 'div' );
			fShade.className = 'flipset-flip-shade';
			var bShade = document.createElement( 'div' );
			bShade.className = 'flipset-flip-shade';

			// Which slice of the page each face shows: the strips run from the spine.
			var sliceF = dir > 0 ? i : N - 1 - i;
			var sliceB = dir > 0 ? N - 1 - i : i;
			front.appendChild( sliceCanvas( leafSlot.canvas, sliceF, N ) );
			front.appendChild( fShade );
			back.appendChild( bShade );

			el.appendChild( front );
			el.appendChild( back );

			if ( parent ) {
				el.style.left = dir > 0 ? sw + 'px' : '';
				el.style.right = dir > 0 ? '' : sw + 'px';
				el.style.top = '0';
				parent.appendChild( el );
			} else {
				el.style.top = top + 'px';
				el.style.left = ( dir > 0 ? spine : spine - sw ) + 'px';
				stage.appendChild( el );
			}
			strips.push( { el: el, back: back, fShade: fShade, bShade: bShade, sliceB: sliceB, shade: -1 } );
			parent = el;
		}

		pagesEl.appendChild( stage );
		pagesEl.classList.add( 'is-flip-busy' );
		viewer.flipStage = stage;
		viewer.flipBusy = true;
		var ctx = { dir: dir, stage: stage, strips: strips, cover: cover, cast: cast, N: N, simple: simple, rigid: rigid, land: null, swapped: false };
		applyLeaf( ctx, 0 );
		return ctx;
	}

	function applyLeaf( ctx, e ) {
		var sgn = ctx.dir > 0 ? -1 : 1;
		var ang = 180 * e;
		// Natural paper bend curve: dynamic arch reaching apex mid-flip
		var bendStrength = ctx.rigid ? 0 : 42 * Math.sin( Math.PI * e );
		var bend = bendStrength / ctx.N;
		var cum = 0;

		ctx.strips.forEach( function ( s, i ) {
			// Progressive peeling angle per strip segment
			var weight = Math.sin( ( ( i + 1 ) / ctx.N ) * Math.PI * 0.5 );
			var rel = i === 0 ? sgn * ( ang - bendStrength * 0.35 ) : -sgn * ( bend * ( 1 + weight * 0.5 ) );
			cum += rel;
			s.el.style.transform = 'rotateY(' + rel.toFixed( 3 ) + 'deg)';

			// The more a strip faces away from the light, the darker it is. Written only
			// when it changes, to keep the work per frame small.
			var shade = Math.round( 45 * Math.abs( Math.sin( ( cum * Math.PI ) / 180 ) ) ) / 100;
			if ( shade !== s.shade ) {
				s.shade = shade;
				s.fShade.style.opacity = shade;
				s.bShade.style.opacity = shade;
			}
		} );
		ctx.cast.style.opacity = ( 0.65 * Math.sin( Math.PI * e ) ).toFixed( 3 );
	}

	function runFlip( ctx ) {
		if ( ! viewer.flipBusy || viewer.flipStage !== ctx.stage ) {
			return;
		}
		var nr = slotRoles( viewer.slots );
		var landSlot = ctx.dir > 0 ? nr.left : nr.right;
		var landReady = landSlot && landSlot.rendered;
		if ( landReady && landSlot.canvas.width > 1 ) {
			ctx.strips.forEach( function ( s ) {
				s.back.insertBefore( sliceCanvas( landSlot.canvas, s.sliceB, ctx.N ), s.back.firstChild );
			} );
		}
		ctx.land = landSlot;
		if ( landSlot ) {
			landSlot.wrap.classList.add( 'is-flip-hidden' );
		}
		pagesEl.classList.remove( 'is-flip-busy' );
		if ( ctx.simple ) {
			runSimpleFlip( ctx );
			return;
		}
		var duration = 900;
		var start = null;
		var last = null;
		var frames = [];
		function step( now ) {
			if ( ! viewer.flipBusy || viewer.flipStage !== ctx.stage ) {
				return;
			}
			if ( start === null ) {
				start = now;
			}
			if ( last !== null ) {
				frames.push( now - last );
			}
			last = now;
			var t = Math.min( 1, ( now - start ) / duration );
			// Sine ease-in-out: the leaf lifts and lands softly without stalling at the
			// ends and whipping through the middle, as the steeper quintic curve did.
			var e = 0.5 - Math.cos( Math.PI * t ) / 2;
			applyLeaf( ctx, e );
			if ( e >= 0.5 ) {
				swapFlipPages( ctx );
			}
			if ( t >= 1 ) {
				viewer.flipRaf = 0;
				// Only a flip that ran to the end says how fast this device is.
				if ( ! document.hidden ) {
					noteFlipFrames( frames );
				}
				endFlip();
				return;
			}
			viewer.flipRaf = window.requestAnimationFrame( step );
		}
		viewer.flipRaf = window.requestAnimationFrame( step );
	}

	// Halfway through, the leaf stands on edge: show the page underneath it.
	function swapFlipPages( ctx ) {
		if ( ctx.swapped ) {
			return;
		}
		ctx.swapped = true;
		if ( ctx.cover && ctx.cover.parentNode ) {
			ctx.cover.parentNode.removeChild( ctx.cover );
		}
		if ( ctx.land ) {
			ctx.land.wrap.classList.remove( 'is-flip-hidden' );
		}
	}

	/**
	 * The lightest flip: one rigid leaf turned by the browser's own animation engine,
	 * which runs off the main thread, so a busy phone still gets a smooth turn.
	 *
	 * @param {Object} ctx Flip context from beginFlip().
	 */
	function runSimpleFlip( ctx ) {
		var leaf = ctx.strips[ 0 ];
		var duration = 700;
		var sgn = ctx.dir > 0 ? -1 : 1;
		var done = false;
		function finish() {
			if ( done ) {
				return;
			}
			done = true;
			swapFlipPages( ctx );
			if ( viewer.flipBusy && viewer.flipStage === ctx.stage ) {
				endFlip();
			}
		}
		if ( ! leaf.el.animate ) {
			finish();
			return;
		}
		// Symmetric easing, so the leaf is on edge exactly at half time.
		var timing = { duration: duration, easing: 'cubic-bezier(0.45, 0.05, 0.55, 0.95)', fill: 'forwards' };
		var turn = leaf.el.animate(
			[ { transform: 'rotateY(0deg)' }, { transform: 'rotateY(' + ( sgn * 180 ) + 'deg)' } ],
			timing
		);
		var shade = [ { opacity: 0 }, { opacity: 0.35 }, { opacity: 0 } ];
		leaf.fShade.animate( shade, timing );
		leaf.bShade.animate( shade, timing );
		ctx.cast.animate( [ { opacity: 0 }, { opacity: 0.6 }, { opacity: 0 } ], timing );
		viewer.flipTimers.push( window.setTimeout( function () {
			swapFlipPages( ctx );
		}, duration / 2 ) );
		// finish() also runs from a timer, in case the animation never reports back
		// (a background tab, or an engine that drops finish events).
		turn.onfinish = finish;
		viewer.flipTimers.push( window.setTimeout( finish, duration + 250 ) );
	}
}
