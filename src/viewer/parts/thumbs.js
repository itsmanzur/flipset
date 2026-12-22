/**
 * Viewer: Page thumbnails and the page scrubber.
 */
import { config } from '../config.js';
import { $, $$, clearChildren, setChildren } from '../utils.js';

/**
 * Page thumbnails and the page scrubber.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupThumbs( viewer ) {
	var goTo = viewer.goTo;
	var highlightCurrentThumb = viewer.highlightCurrentThumb;
	var i18n = viewer.i18n;
	var labelFor = viewer.labelFor;
	var shell = viewer.shell;
	var showCurrentThumb = viewer.showCurrentThumb;
	var state = viewer.state;
	var thumbsPanel = viewer.thumbsPanel;
	viewer.buildScrubber = buildScrubber;
	viewer.buildThumbs = buildThumbs;
	viewer.updateScrubber = updateScrubber;

	// A small canvas of one page, drawn once and kept. Shared by the thumbnail panel and the
	// page slider's preview.
	function thumbCanvasFor( pageNum ) {
		if ( state.thumbCache[ pageNum ] ) {
			return Promise.resolve( state.thumbCache[ pageNum ] );
		}
		if ( state.thumbPromise[ pageNum ] ) {
			return state.thumbPromise[ pageNum ];
		}
		var promise = state.pdf.getPage( pageNum ).then( function ( page ) {
			var targetW = 96;
			var base = page.getViewport( { scale: 1 } );
			var scale = targetW / base.width;
			var viewport = page.getViewport( { scale: scale } );
			var thumbCanvas = document.createElement( 'canvas' );
			thumbCanvas.width = Math.floor( viewport.width );
			thumbCanvas.height = Math.floor( viewport.height );
			thumbCanvas.setAttribute( 'aria-hidden', 'true' );
			return page.render( {
				canvas: thumbCanvas,
				viewport: viewport,
			} ).promise.then( function () {
				state.thumbCache[ pageNum ] = thumbCanvas;
				return thumbCanvas;
			} );
		} );
		state.thumbPromise[ pageNum ] = promise;
		promise.catch( function () {
			delete state.thumbPromise[ pageNum ];
		} );
		return promise;
	}

	// Page slider under the toolbar: drag to scan the document; a small preview with the page
	// label follows the handle, and the page turns when the handle is let go.
	viewer.scrub = null;

	function updateScrubber() {
		if ( ! viewer.scrub ) {
			return;
		}
		viewer.scrub.input.max = String( state.numPages );
		viewer.scrub.input.value = String( state.page );
		var text = ( i18n.pageStatus || 'Page %1$s of %2$s' )
			.replace( '%1$s', labelFor( state.page ) )
			.replace( '%2$s', String( state.numPages ) );
		viewer.scrub.input.setAttribute( 'aria-valuetext', text );
		viewer.scrub.input.style.setProperty( '--flipset-scrub-fill', ( state.numPages > 1 ? ( ( state.page - 1 ) / ( state.numPages - 1 ) ) * 100 : 0 ) + '%' );
	}

	function showScrubTip( n ) {
		var tip = viewer.scrub.tip;
		var ratio = state.numPages > 1 ? ( n - 1 ) / ( state.numPages - 1 ) : 0;
		if ( state.rtl ) {
			ratio = 1 - ratio; // The slider runs right to left.
		}
		var track = viewer.scrub.input.getBoundingClientRect();
		var wrapBox = viewer.scrub.wrap.getBoundingClientRect();
		tip.hidden = false;
		viewer.scrub.label.textContent = labelFor( n );
		// The handle is about 14px wide, so its centre runs from 7px to width - 7px.
		var x = track.left - wrapBox.left + 7 + ratio * Math.max( 0, track.width - 14 );
		var half = tip.offsetWidth / 2;
		x = Math.max( half, Math.min( wrapBox.width - half, x ) );
		tip.style.left = x + 'px';
		viewer.scrub.shown = n;
		if ( ! state.pdf ) {
			return;
		}
		thumbCanvasFor( n ).then( function ( source ) {
			if ( viewer.scrub.shown !== n || tip.hidden ) {
				return;
			}
			var ctx = viewer.scrub.thumb.getContext( '2d' );
			viewer.scrub.thumb.width = source.width;
			viewer.scrub.thumb.height = source.height;
			ctx.drawImage( source, 0, 0 );
			viewer.scrub.thumb.hidden = false;
			tip.style.left = Math.max( tip.offsetWidth / 2, Math.min( wrapBox.width - tip.offsetWidth / 2, x ) ) + 'px';
		} ).catch( function () {
			return undefined;
		} );
	}

	function hideScrubTip() {
		if ( viewer.scrub ) {
			viewer.scrub.tip.hidden = true;
			viewer.scrub.shown = 0;
		}
	}

	function buildScrubber() {
		var chrome = shell ? $( '.flipset-chrome', shell ) : null;
		if ( viewer.scrub || ! chrome || state.numPages < 3 || String( config.scrubber ) === '0' ) {
			return;
		}
		var wrap = document.createElement( 'div' );
		wrap.className = 'flipset-scrub';
		var input = document.createElement( 'input' );
		input.type = 'range';
		input.className = 'flipset-scrub-input';
		input.min = '1';
		input.step = '1';
		input.setAttribute( 'aria-label', i18n.pageSlider || 'Go to page' );
		var tip = document.createElement( 'div' );
		tip.className = 'flipset-scrub-tip';
		tip.hidden = true;
		tip.setAttribute( 'aria-hidden', 'true' );
		var thumb = document.createElement( 'canvas' );
		thumb.className = 'flipset-scrub-thumb';
		thumb.hidden = true;
		var label = document.createElement( 'span' );
		label.className = 'flipset-scrub-label';
		tip.appendChild( thumb );
		tip.appendChild( label );
		wrap.appendChild( input );
		wrap.appendChild( tip );
		chrome.appendChild( wrap );
		chrome.classList.add( 'has-scrub' );
		viewer.scrub = { wrap: wrap, input: input, tip: tip, thumb: thumb, label: label, shown: 0, dragging: false };

		input.addEventListener( 'pointerdown', function () {
			viewer.scrub.dragging = true;
		} );
		input.addEventListener( 'input', function () {
			var n = Number( input.value );
			if ( viewer.scrub.dragging ) {
				showScrubTip( n ); // Preview only; the page turns on release.
			} else {
				goTo( n ); // Arrow keys: turn right away.
			}
		} );
		input.addEventListener( 'change', function () {
			viewer.scrub.dragging = false;
			hideScrubTip();
			goTo( Number( input.value ) );
		} );
		[ 'pointerup', 'pointercancel', 'blur' ].forEach( function ( type ) {
			input.addEventListener( type, function () {
				viewer.scrub.dragging = false;
				hideScrubTip();
			} );
		} );
		updateScrubber();
	}

	function renderThumbCanvas( btn ) {
		var pageNum = Number( btn.getAttribute( 'data-page' ) );
		var slot = $( '.flipset-thumb-slot', btn );
		if ( ! pageNum || ! slot || ! state.pdf ) {
			return;
		}
		if ( state.thumbCache[ pageNum ] && slot.contains( state.thumbCache[ pageNum ] ) ) {
			return;
		}
		thumbCanvasFor( pageNum ).then( function ( thumbCanvas ) {
			setChildren( slot, thumbCanvas );
			slot.style.minHeight = '';
			// A page shaped unlike the first one still moves the list a little.
			if ( viewer.thumbFollow ) {
				showCurrentThumb();
			}
		} ).catch( function () {
			return undefined;
		} );
	}

	function buildThumbs() {
		clearChildren( thumbsPanel );
		if ( viewer.thumbObserver && viewer.thumbObserver.disconnect ) {
			viewer.thumbObserver.disconnect();
		}
		viewer.thumbObserver = null;
		if ( typeof window.IntersectionObserver === 'function' ) {
			viewer.thumbObserver = new window.IntersectionObserver(
				function ( entries ) {
					entries.forEach( function ( entry ) {
						if ( entry.isIntersecting ) {
							renderThumbCanvas( entry.target );
						}
					} );
				},
				{ root: thumbsPanel, rootMargin: '80px 0px', threshold: 0.01 }
			);
		}
		var n;
		for ( n = 1; n <= state.numPages; n++ ) {
			( function ( pageNum ) {
				var btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'flipset-thumb';
				btn.setAttribute( 'data-page', String( pageNum ) );
				btn.setAttribute( 'aria-label', ( i18n.pageStatus || 'Page %1$s of %2$s' )
					.replace( '%1$s', String( pageNum ) )
					.replace( '%2$s', String( state.numPages ) ) );
				var slot = document.createElement( 'div' );
				slot.className = 'flipset-thumb-slot';
				var label = document.createElement( 'span' );
				label.className = 'flipset-thumb-label';
				label.textContent = String( pageNum );
				btn.appendChild( slot );
				btn.appendChild( label );
				btn.addEventListener( 'click', function () {
					goTo( pageNum );
				} );
				thumbsPanel.appendChild( btn );
				if ( viewer.thumbObserver ) {
					viewer.thumbObserver.observe( btn );
				} else {
					renderThumbCanvas( btn );
				}
			} )( n );
		}
		highlightCurrentThumb();
		reserveThumbSpace();
	}

	// Thumbnails are drawn as they scroll into view. Until then each holds the height of the
	// first page, so the list does not grow and push the current page out of sight.
	function reserveThumbSpace() {
		state.pdf.getPage( 1 ).then( function ( page ) {
			var base = page.getViewport( { scale: 1 } );
			var height = Math.floor( ( 96 * base.height ) / base.width ) + 'px';
			$$( '.flipset-thumb-slot', thumbsPanel ).forEach( function ( slot ) {
				if ( ! slot.firstChild ) {
					slot.style.minHeight = height;
				}
			} );
			if ( viewer.thumbFollow ) {
				showCurrentThumb();
			}
		} ).catch( function () {
			return undefined;
		} );
	}
}
