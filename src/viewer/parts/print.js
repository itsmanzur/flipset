/**
 * Viewer: Printing the document or the current pages.
 */
import { clamp } from '../utils.js';

/**
 * Printing the document or the current pages.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupPrint( viewer ) {
	var dispatchEvent = viewer.dispatchEvent;
	var fileUrl = viewer.fileUrl;
	var i18n = viewer.i18n;
	var MAX_PRINT_PAGES = viewer.MAX_PRINT_PAGES;
	var pagesEl = viewer.pagesEl;
	var PRINT_MAX_PIXELS = viewer.PRINT_MAX_PIXELS;
	var PRINT_TARGET_WIDTH = viewer.PRINT_TARGET_WIDTH;
	var spreadPages = viewer.spreadPages;
	var state = viewer.state;
	var viewMode = viewer.viewMode;
	viewer.printCurrent = printCurrent;

	/**
	 * Page numbers to print for the current view mode: both sides of a
	 * spread or flip view, the pages visible on screen in scroll view
	 * (capped), or just the current page.
	 */
	function printPageNums() {
		var mode = viewMode();
		if ( mode === 'spread' || mode === 'flip' ) {
			return spreadPages( state.page );
		}
		if ( mode === 'scroll' ) {
			// The pages the reader can actually see, not the ones merely kept loaded.
			var box = pagesEl.getBoundingClientRect();
			var visible = viewer.slots
				.filter( function ( s ) {
					var r = s.wrap.getBoundingClientRect();
					return r.bottom > box.top + 1 && r.top < box.bottom - 1;
				} )
				.map( function ( s ) {
					return s.pageNum;
				} )
				.slice( 0, MAX_PRINT_PAGES );
			return visible.length ? visible : [ state.page ];
		}
		return [ state.page ];
	}

	/**
	 * Render one page off-screen at a fixed print resolution, independent of
	 * the on-screen zoom and of canvas virtualization, and resolve a PNG Blob.
	 */
	function renderPageForPrint( pageNum ) {
		return state.pdf.getPage( pageNum ).then( function ( page ) {
			var base = page.getViewport( { scale: 1, rotation: state.rotation } );
			var scale = clamp( PRINT_TARGET_WIDTH / base.width, 0.5, 4 );
			var vp = page.getViewport( { scale: scale, rotation: state.rotation } );
			if ( vp.width * vp.height > PRINT_MAX_PIXELS ) {
				scale *= Math.sqrt( PRINT_MAX_PIXELS / ( vp.width * vp.height ) );
				vp = page.getViewport( { scale: scale, rotation: state.rotation } );
			}
			var canvas = document.createElement( 'canvas' );
			canvas.width = Math.max( 1, Math.floor( vp.width ) );
			canvas.height = Math.max( 1, Math.floor( vp.height ) );
			return page
				.render( { canvas: canvas, viewport: vp } )
				.promise.then( function () {
					return new Promise( function ( resolve, reject ) {
						canvas.toBlob( function ( blob ) {
							canvas.width = 1;
							canvas.height = 1;
							if ( blob ) {
								resolve( blob );
							} else {
								reject( new Error( 'toBlob failed' ) );
							}
						}, 'image/png' );
					} );
				} );
		} );
	}

	function printCurrent() {
		if ( ! state.pdf ) {
			return;
		}
		var nums = printPageNums();
		if ( ! nums.length ) {
			return;
		}

		// Open synchronously so popup blockers allow it; fill it once pages are ready.
		var frame = window.open( '', '_blank' );
		if ( ! frame ) {
			return;
		}
		var urls = [];
		var revoke = function () {
			urls.forEach( function ( u ) {
				window.URL.revokeObjectURL( u );
			} );
			urls = [];
		};
		try {
			frame.document.title = 'Print';
			frame.document.body.textContent = i18n.loading || 'Loading…';
		} catch ( err ) {
			// The new window is not scriptable; the file fallback below handles it.
		}

		dispatchEvent( 'flipset:print', { page: state.page, pages: nums } );

		var chain = Promise.resolve();
		nums.forEach( function ( n ) {
			chain = chain.then( function () {
				if ( frame.closed ) {
					throw new Error( 'print window closed' );
				}
				return renderPageForPrint( n ).then( function ( blob ) {
					urls.push( window.URL.createObjectURL( blob ) );
				} );
			} );
		} );

		chain
			.then( function () {
				var doc = frame.document;
				doc.body.textContent = '';
				var style = doc.createElement( 'style' );
				// break-before on every image except the first avoids a trailing blank sheet.
				style.textContent = 'html,body{margin:0;padding:0}img{display:block;max-width:100%;max-height:98vh;margin:0 auto}img+img{break-before:page;page-break-before:always}';
				doc.head.appendChild( style );
				var pending = urls.length;
				var done = function () {
					pending -= 1;
					if ( pending <= 0 && ! frame.closed ) {
						frame.focus();
						frame.print();
					}
				};
				frame.addEventListener( 'afterprint', revoke );
				urls.forEach( function ( u ) {
					var img = doc.createElement( 'img' );
					img.onload = done;
					img.onerror = done;
					img.src = u;
					doc.body.appendChild( img );
				} );
			} )
			.catch( function () {
				revoke();
				if ( ! frame.closed ) {
					// Let the browser's own PDF viewer print the file.
					frame.location.href = fileUrl;
				}
			} );
	}
}
