/**
 * Viewer: Reading direction, what happens once the document is open, and #page= changes.
 */
import { $$ } from '../utils.js';

/**
 * Reading direction, what happens once the document is open, and #page= changes.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupDocument( viewer ) {
	var container = viewer.container;
	var autoSecs = viewer.autoSecs;
	var buildScrubber = viewer.buildScrubber;
	var buildThumbs = viewer.buildThumbs;
	var dispatchEvent = viewer.dispatchEvent;
	var fillOutline = viewer.fillOutline;
	var fitBook = viewer.fitBook;
	var fitShellToBook = viewer.fitShellToBook;
	var goTo = viewer.goTo;
	var hideLoader = viewer.hideLoader;
	var holdFocus = viewer.holdFocus;
	var i18n = viewer.i18n;
	var nextBtn = viewer.nextBtn;
	var pageFromHash = viewer.pageFromHash;
	var pagesEl = viewer.pagesEl;
	var prevBtn = viewer.prevBtn;
	var reducedMotion = viewer.reducedMotion;
	var rememberPageSize = viewer.rememberPageSize;
	var restoreZoom = viewer.restoreZoom;
	var resumeKey = viewer.resumeKey;
	var revealPanelButton = viewer.revealPanelButton;
	var setAutoflip = viewer.setAutoflip;
	var setPageLabels = viewer.setPageLabels;
	var shell = viewer.shell;
	var shortcutsModal = viewer.shortcutsModal;
	var state = viewer.state;
	var status = viewer.status;
	var thumbsBtn = viewer.thumbsBtn;
	var tocBtn = viewer.tocBtn;
	var updateToolbar = viewer.updateToolbar;
	var viewMode = viewer.viewMode;
	viewer.afterDocumentReady = afterDocumentReady;

	// Reading direction: the embed says 'rtl' or 'ltr', or 'auto' leaves it to the PDF, whose
	// "Direction" viewer preference is R2L for books that read right to left.
	function resolveDirection( pdf ) {
		var want = container.getAttribute( 'data-direction' ) || 'auto';
		if ( want === 'rtl' || want === 'ltr' ) {
			return Promise.resolve( want === 'rtl' );
		}
		if ( ! pdf || typeof pdf.getViewerPreferences !== 'function' ) {
			return Promise.resolve( false );
		}
		return pdf.getViewerPreferences().then( function ( prefs ) {
			return !! prefs && prefs.Direction === 'R2L';
		} ).catch( function () {
			return false;
		} );
	}

	function applyDirection( rtl ) {
		state.rtl = !! rtl;
		if ( ! shell ) {
			return;
		}
		shell.classList.toggle( 'is-rtl', state.rtl );
		if ( state.rtl ) {
			shell.setAttribute( 'dir', 'rtl' );
			// The buttons name their arrow key in the tooltip.
			[ prevBtn, nextBtn ].forEach( function ( btn ) {
				if ( btn && btn.title ) {
					btn.title = btn.title.replace( '←', '\u0000' ).replace( '→', '←' ).replace( '\u0000', '→' );
				}
			} );
			// The guide lists the arrow keys for a book that reads left to right.
			if ( shortcutsModal ) {
				$$( 'kbd', shortcutsModal ).forEach( function ( key ) {
					if ( key.textContent === '→' ) {
						key.textContent = '←';
					} else if ( key.textContent === '←' ) {
						key.textContent = '→';
					}
				} );
			}
		}
	}

	function afterDocumentReady( pdf ) {
		return resolveDirection( pdf ).then( function ( rtl ) {
			applyDirection( rtl );
			return measureFirstPage( pdf );
		} ).then( function () {
			return documentReady( pdf );
		} );
	}

	// Before anything is laid out: scroll view shows every page at once, so it needs to know how
	// big a page is, and "Fit to the book" and phones give the frame the shape of the first one.
	function measureFirstPage( pdf ) {
		return pdf.getPage( 1 ).then( function ( first ) {
			var size = first.getViewport( { scale: 1 } );
			viewer.firstPageSize = { w: size.width, h: size.height };
			rememberPageSize( 1, first );
		} ).catch( function () {
			return undefined;
		} );
	}

	function documentReady( pdf ) {
		state.pdf = pdf;
		state.numPages = pdf.numPages || 1;
		updateToolbar();
		if ( viewer.passwordForm ) {
			holdFocus( viewer.passwordForm );
			viewer.passwordForm.remove();
			viewer.passwordForm = null;
			viewer.passwordInput = null;
			viewer.passwordError = null;
			viewer.passwordUpdate = null;
		}
		status.classList.remove( 'is-quiet' );
		holdFocus( status );
		status.remove();
		pagesEl.hidden = false;
		container.setAttribute( 'aria-busy', 'false' );
		buildThumbs();
		buildScrubber();
		revealPanelButton( thumbsBtn );
		if ( pdf.getPageLabels ) {
			pdf.getPageLabels().then( setPageLabels ).catch( function () {
				return undefined;
			} );
		}
		if ( pdf.getOutline ) {
			pdf.getOutline().then( function ( outline ) {
				if ( outline && outline.length ) {
					fillOutline( outline );
					revealPanelButton( tocBtn );
				}
			} ).catch( function () {
				return undefined;
			} );
		}
		dispatchEvent( 'flipset:ready', {
			numPages: state.numPages,
			viewMode: viewMode(),
		} );
		restoreZoom();
		if ( fitBook || viewer.wantsPhoneFit() ) {
			fitShellToBook();
		}
		if ( viewer.loader ) {
			viewer.loader.fill.style.width = '100%';
			viewer.loader.bar.classList.remove( 'is-indeterminate' );
			viewer.loader.bar.setAttribute( 'aria-valuenow', '100' );
			viewer.loader.text.textContent = ( i18n.loadingPct || 'Loading %s…' ).replace( '%s', '100%' );
		}
		return goTo( initialPage(), { silent: true } ).then( function () {
			hideLoader();
			if ( autoSecs > 0 && state.numPages > 1 && ! reducedMotion() ) {
				setAutoflip( true, '' );
			}
		}, function ( err ) {
			hideLoader();
			throw err;
		} );
	}

	function initialPage() {
		var fromAttr = parseInt( container.getAttribute( 'data-page' ), 10 ) || 1;
		if ( container.getAttribute( 'data-hash' ) !== '0' ) {
			var fromHash = pageFromHash();
			if ( fromHash > 0 ) {
				return fromHash;
			}
		}
		if ( fromAttr > 1 ) {
			return fromAttr;
		}
		if ( container.getAttribute( 'data-resume' ) !== '0' ) {
			try {
				var saved = parseInt( window.localStorage.getItem( resumeKey() ), 10 );
				if ( saved > 0 ) {
					return saved;
				}
			} catch ( err ) {
				return fromAttr;
			}
		}
		return fromAttr;
	}

	function onHashChange() {
		if ( container.getAttribute( 'data-hash' ) === '0' || ! state.pdf ) {
			return;
		}
		var p = pageFromHash();
		if ( p > 0 && p !== state.page ) {
			goTo( p );
		}
	}
	window.addEventListener( 'hashchange', onHashChange );
}
