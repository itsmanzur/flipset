/**
 * Viewer: Drawing pages: page slots, canvases, links, and fetching the next page early.
 */
import { pdfjs } from '../pdfjs.js';
import { renderTextLayer } from '../text-layer.js';
import { clearChildren, isLowMemoryDevice } from '../utils.js';

/**
 * Drawing pages: page slots, canvases, links, and fetching the next page early.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupRender( viewer ) {
	var highlightSlot = viewer.highlightSlot;
	var i18n = viewer.i18n;
	var labelFor = viewer.labelFor;
	var linkService = viewer.linkService;
	var nameLinks = viewer.nameLinks;
	var pagesEl = viewer.pagesEl;
	var rememberPageSize = viewer.rememberPageSize;
	var scaleForPage = viewer.scaleForPage;
	var scrollSlotSize = viewer.scrollSlotSize;
	var state = viewer.state;
	var viewMode = viewer.viewMode;
	viewer.cancelPrefetch = cancelPrefetch;
	viewer.disconnectPageObserver = disconnectPageObserver;
	viewer.makeSlot = makeSlot;
	viewer.pageImageLabel = pageImageLabel;
	viewer.prefetchNext = prefetchNext;
	viewer.releaseSlotCanvas = releaseSlotCanvas;
	viewer.renderSlot = renderSlot;
	viewer.sizeSlot = sizeSlot;
	viewer.retireSlots = retireSlots;
	viewer.spreadPages = spreadPages;
	viewer.visibleNums = visibleNums;

	function renderAnnotations( page, viewport, layerEl ) {
		clearChildren( layerEl );
		layerEl.hidden = false;
		layerEl.style.setProperty( '--scale-factor', String( viewport.scale ) );
		layerEl.style.width = viewport.width + 'px';
		layerEl.style.height = viewport.height + 'px';
		var AL = pdfjs && ! page.flipsetImage ? pdfjs.AnnotationLayer : null;
		if ( typeof AL !== 'function' ) {
			return Promise.resolve();
		}
		return page.getAnnotations( { intent: 'display' } ).then( function ( annotations ) {
			if ( ! annotations || ! annotations.length ) {
				return;
			}
			var vp = viewport;
			if ( viewport.clone ) {
				try {
					vp = viewport.clone( { dontFlip: true } );
				} catch ( err ) {
					vp = viewport;
				}
			}
			var layer = new AL( {
				div: layerEl,
				page: page,
				viewport: vp,
				accessibilityManager: null,
				annotationCanvasMap: null,
				annotationEditorUIManager: null,
				structTreeLayer: null,
				commentManager: null,
				linkService: linkService,
				annotationStorage: state.pdf && state.pdf.annotationStorage,
			} );
			return Promise.resolve( layer.render( {
				annotations: annotations,
				viewport: vp,
				div: layerEl,
				page: page,
				linkService: linkService,
				annotationStorage: state.pdf && state.pdf.annotationStorage,
				downloadManager: null,
				renderForms: false,
				enableScripting: false,
			} ) ).then( function () {
				return nameLinks( page, annotations, layerEl );
			} );
		} ).catch( function () {
			return undefined;
		} );
	}

	function pageImageLabel( pageNum ) {
		var tpl = i18n.pageStatus || 'Page %1$s of %2$s';
		return tpl.replace( '%1$s', labelFor( pageNum ) ).replace( '%2$s', String( state.numPages || '' ) );
	}

	function makeSlot( pageNum ) {
		var wrap = document.createElement( 'div' );
		wrap.className = 'flipset-page-wrap';
		wrap.setAttribute( 'data-page', String( pageNum ) );
		var canvas = document.createElement( 'canvas' );
		canvas.className = 'flipset-page';
		canvas.setAttribute( 'role', 'img' );
		// Named from the start: an image role without a name is an error for screen readers.
		canvas.setAttribute( 'aria-label', pageImageLabel( pageNum ) );
		var textLayer = document.createElement( 'div' );
		textLayer.className = 'flipset-text-layer';
		var annotLayer = document.createElement( 'div' );
		annotLayer.className = 'annotationLayer flipset-annotation-layer';
		wrap.appendChild( canvas );
		wrap.appendChild( textLayer );
		wrap.appendChild( annotLayer );
		var size = viewMode() === 'scroll' ? scrollSlotSize( pageNum ) : null;
		if ( size ) {
			wrap.style.width = size.w + 'px';
			wrap.style.height = size.h + 'px';
		} else if ( state.slotSize ) {
			wrap.style.width = state.slotSize.w + 'px';
			wrap.style.height = state.slotSize.h + 'px';
		}
		return {
			wrap: wrap,
			canvas: canvas,
			textLayer: textLayer,
			annotLayer: annotLayer,
			pageNum: pageNum,
			rendered: false,
			task: null,
		};
	}

	function spreadPages( page ) {
		if ( page <= 1 ) {
			return [ 1 ];
		}
		var left = page % 2 === 0 ? page : page - 1;
		var pages = [ left ];
		if ( left + 1 <= state.numPages ) {
			pages.push( left + 1 );
		}
		return pages;
	}

	function visibleNums() {
		var mode = viewMode();
		if ( mode === 'scroll' ) {
			var nums = [];
			var i;
			for ( i = 1; i <= state.numPages; i++ ) {
				nums.push( i );
			}
			return nums;
		}
		if ( mode === 'spread' || mode === 'flip' ) {
			return spreadPages( state.page );
		}
		return [ state.page ];
	}

	// Give a slot its size. In scroll view a page that turns out taller or shorter than expected
	// must not move the text the reader is looking at, so when it lies above, scroll along.
	function sizeSlot( slot, width, height ) {
		var before = slot.wrap.offsetHeight;
		var above = viewMode() === 'scroll' && ! slot.rendered && before > 0 && before !== height
			&& slot.wrap.getBoundingClientRect().top < pagesEl.getBoundingClientRect().top;
		slot.wrap.style.width = width + 'px';
		slot.wrap.style.height = height + 'px';
		if ( above ) {
			pagesEl.scrollTop += height - before;
		}
	}

	function noop() {}

	// Canvas budget, as in the PDF.js viewer: phones get a smaller one, because a canvas
	// past the limit draws blank on iOS Safari or gets the tab killed for memory. Above a
	// pixel ratio of 2 the extra sharpness is hard to see but costs memory as its square.
	var MAX_OUTPUT_SCALE = 2;
	var MAX_CANVAS_PIXELS = isLowMemoryDevice() ? 5242880 : 16777216;

	function outputScaleFor( viewport ) {
		var scale = Math.min( window.devicePixelRatio || 1, MAX_OUTPUT_SCALE );
		var area = viewport.width * viewport.height;
		if ( area > 0 && area * scale * scale > MAX_CANVAS_PIXELS ) {
			scale = Math.sqrt( MAX_CANVAS_PIXELS / area );
		}
		return scale;
	}

	function renderSlot( slot ) {
		// A retired slot belongs to a page the reader has already left.
		if ( ! state.pdf || ! slot || slot.retired ) {
			return Promise.resolve();
		}
		var previous = slot.task;
		if ( previous && previous.cancel ) {
			try {
				previous.cancel();
			} catch ( err ) {
				// Stale task is replaced below.
			}
		}
		// Serialise renders per canvas: PDF.js refuses a second render() on a canvas
		// whose cancelled task has not finished cleaning up ("Cannot use the same
		// canvas during multiple render() operations"), which a resize or zoom during
		// loading used to trigger. Wait for the old task to settle, and let only the
		// newest request through if several queue up while the page is being fetched.
		slot.renderGen = ( slot.renderGen || 0 ) + 1;
		var gen = slot.renderGen;
		var settled = previous && previous.promise ? previous.promise.then( noop, noop ) : Promise.resolve();
		return settled.then( function () {
			return state.pdf.getPage( slot.pageNum );
		} ).then( function ( page ) {
			if ( gen !== slot.renderGen || slot.retired ) {
				return undefined;
			}
			rememberPageSize( slot.pageNum, page );
			var scale = scaleForPage( page );
			var viewport = page.getViewport( { scale: scale, rotation: state.rotation } );
			var outputScale = outputScaleFor( viewport );
			slot.canvas.width = Math.floor( viewport.width * outputScale );
			slot.canvas.height = Math.floor( viewport.height * outputScale );
			slot.canvas.style.width = Math.floor( viewport.width ) + 'px';
			slot.canvas.style.height = Math.floor( viewport.height ) + 'px';
			sizeSlot( slot, Math.floor( viewport.width ), Math.floor( viewport.height ) );
			state.slotSize = {
				w: Math.floor( viewport.width ),
				h: Math.floor( viewport.height ),
			};
			var transform = outputScale !== 1 ? [ outputScale, 0, 0, outputScale, 0, 0 ] : null;
			slot.task = page.render( {
				canvas: slot.canvas,
				viewport: viewport,
				transform: transform,
			} );
			return slot.task.promise
				.then( function () {
					slot.rendered = true;
					var layers = function () {
						if ( slot.retired || gen !== slot.renderGen ) {
							return; // The reader has moved on; this page is gone.
						}
						Promise.resolve( renderTextLayer( page, viewport, slot.textLayer ) )
							.then( function () {
								return renderAnnotations( page, viewport, slot.annotLayer );
							} )
							.then( function () {
								if ( state.query ) {
									highlightSlot( slot );
								}
							} )
							.catch( function () {
								return undefined;
							} );
					};
					// The text layer is heavy main-thread work: while a page is turning
					// it waits, so the turn runs smoothly.
					if ( viewer.whenFlipDone ) {
						viewer.whenFlipDone( layers );
					} else {
						layers();
					}
				} )
				.catch( function ( err ) {
					if ( err && err.name === 'RenderingCancelledException' ) {
						return;
					}
					throw err;
				} );
		} );
	}

	function releaseSlotCanvas( slot ) {
		if ( ! slot ) {
			return;
		}
		var task = slot.task;
		if ( task && task.cancel ) {
			try {
				task.cancel();
			} catch ( err ) {
				// Ignore task cancellation error.
			}
		}
		var wasRendered = slot.rendered;
		slot.rendered = false;
		// Free the pixels once the cancelled task has let go of the canvas, also for a
		// page that was still drawing. slot.task is kept so a later renderSlot() waits
		// for the same task instead of drawing on a canvas PDF.js is still using.
		var shrink = function () {
			if ( slot.task !== task ) {
				return; // A newer render owns the canvas now.
			}
			slot.canvas.width = 1;
			slot.canvas.height = 1;
		};
		if ( task && task.promise ) {
			task.promise.then( shrink, shrink );
		} else if ( wasRendered ) {
			shrink();
		}
		if ( wasRendered ) {
			if ( slot.textLayer ) {
				slot.textLayer.replaceChildren();
			}
			if ( slot.annotLayer ) {
				slot.annotLayer.replaceChildren();
			}
		}
	}

	/**
	 * Stop every current slot for good: its renders are cancelled, and renderSlot()
	 * calls still queued for it (a fast reader pressing Next several times) do nothing.
	 */
	function retireSlots() {
		viewer.slots.forEach( function ( slot ) {
			slot.retired = true;
			slot.renderGen = ( slot.renderGen || 0 ) + 1;
			releaseSlotCanvas( slot );
		} );
		viewer.slots = [];
	}

	// Warm the next page while the browser is idle: PDF.js fetches its data and parses
	// it in the worker, so turning the page draws sooner. Not in scroll view, where the
	// observer already renders pages near the viewport, and not on a data-saving link.
	var prefetched = {};
	var prefetchHandle = 0;

	function cancelPrefetch() {
		if ( ! prefetchHandle ) {
			return;
		}
		if ( window.cancelIdleCallback ) {
			window.cancelIdleCallback( prefetchHandle );
		} else {
			window.clearTimeout( prefetchHandle );
		}
		prefetchHandle = 0;
	}

	function prefetchNext() {
		cancelPrefetch();
		var mode = viewMode();
		if ( ! state.pdf || mode === 'scroll' || ! viewer.slots.length ) {
			return;
		}
		var conn = window.navigator && window.navigator.connection;
		if ( conn && ( conn.saveData || /(^|-)2g$/.test( conn.effectiveType || '' ) ) ) {
			return;
		}
		var last = viewer.slots[ viewer.slots.length - 1 ].pageNum;
		var count = mode === 'spread' || mode === 'flip' ? 2 : 1;
		var nums = [];
		var n;
		for ( n = last + 1; n <= Math.min( state.numPages, last + count ); n++ ) {
			if ( ! prefetched[ n ] ) {
				nums.push( n );
			}
		}
		if ( ! nums.length ) {
			return;
		}
		var run = function () {
			prefetchHandle = 0;
			if ( viewer.flipBusy && viewer.whenFlipDone ) {
				viewer.whenFlipDone( run ); // Not while a page is turning.
				return;
			}
			nums.forEach( function ( num ) {
				if ( prefetched[ num ] || ! state.pdf ) {
					return;
				}
				prefetched[ num ] = true;
				state.pdf.getPage( num ).then( function ( page ) {
					return page.getOperatorList ? page.getOperatorList() : undefined;
				} ).catch( function () {
					delete prefetched[ num ];
				} );
			} );
		};
		prefetchHandle = window.requestIdleCallback
			? window.requestIdleCallback( run, { timeout: 3000 } )
			: window.setTimeout( run, 500 );
	}

	function disconnectPageObserver() {
		if ( viewer.pageObserver && viewer.pageObserver.disconnect ) {
			viewer.pageObserver.disconnect();
		}
		viewer.pageObserver = null;
	}

	function unloadSlot( slot ) {
		if ( ! slot || ! slot.rendered ) {
			return;
		}
		if ( slot.task && slot.task.cancel ) {
			try {
				slot.task.cancel();
			} catch ( err ) {
				// Ignore cancel error.
			}
		}
		slot.task = null;
		slot.rendered = false;
		var ctx = slot.canvas.getContext( '2d' );
		if ( ctx && slot.canvas.width && slot.canvas.height ) {
			ctx.clearRect( 0, 0, slot.canvas.width, slot.canvas.height );
		}
		slot.canvas.width = 1;
		slot.canvas.height = 1;
		clearChildren( slot.textLayer );
		clearChildren( slot.annotLayer );
	}
}
