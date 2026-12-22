/**
 * Viewer: Turns pages on a timer when data-autoflip is set.
 */
import { clamp } from '../utils.js';

/**
 * Turns pages on a timer when data-autoflip is set.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupAutoflip( viewer ) {
	var container = viewer.container;
	var autoflipBtn = viewer.autoflipBtn;
	var dispatchEvent = viewer.dispatchEvent;
	var exitFs = viewer.exitFs;
	var goTo = viewer.goTo;
	var i18n = viewer.i18n;
	var isFs = viewer.isFs;
	var nextPage = viewer.nextPage;
	var pageLive = viewer.pageLive;
	var requestFs = viewer.requestFs;
	var shareModal = viewer.shareModal;
	var shell = viewer.shell;
	var shortcutsModal = viewer.shortcutsModal;
	var state = viewer.state;
	var viewMode = viewer.viewMode;
	var visibleNums = viewer.visibleNums;
	viewer.setAutoflip = setAutoflip;
	viewer.toggleAutoflip = toggleAutoflip;
	viewer.toggleFullscreen = toggleFullscreen;

	// ----- Auto-flip slideshow ---------------------------------------------
	// Turns the page every few seconds. It waits while the pointer is over the book, the
	// reader has zoomed in, a dialog is open, the book is off screen or the tab is hidden,
	// and a turn by hand restarts the wait. It never starts by itself for a visitor who asks
	// for reduced motion, who can still press play.
	var autoSecs = clamp( parseFloat( container.getAttribute( 'data-autoflip' ) ) || 0, 0, 120 );
	viewer.autoSecs = autoSecs;
	var autoLoop = container.getAttribute( 'data-autoflip-loop' ) === '1';
	var autoTimer = 0;
	viewer.autoLastTurn = 0;
	var autoHover = false;
	var autoSeen = typeof window.IntersectionObserver !== 'function';

	function autoBlocked() {
		if ( autoHover || ! autoSeen || document.hidden || viewer.flipBusy || state.textView ) {
			return true;
		}
		if ( state.fitMode === 'none' ) {
			return true; // Zoomed in by the reader.
		}
		return !! ( ( shortcutsModal && ! shortcutsModal.hidden ) || ( shareModal && ! shareModal.hidden ) );
	}

	function autoAtEnd() {
		return viewMode() === 'scroll' ? state.page >= state.numPages : visibleNums().indexOf( state.numPages ) !== -1;
	}

	function autoTick() {
		if ( ! state.autoflip || ! state.pdf ) {
			return;
		}
		var now = Date.now();
		if ( autoBlocked() ) {
			viewer.autoLastTurn = now; // Count the full wait again once the reader lets go.
			return;
		}
		if ( now - viewer.autoLastTurn < autoSecs * 1000 ) {
			return;
		}
		viewer.autoLastTurn = now;
		if ( autoAtEnd() ) {
			if ( autoLoop && state.numPages > 1 ) {
				goTo( 1 );
			} else {
				setAutoflip( false, i18n.autoflipDone || 'Slideshow finished' );
			}
			return;
		}
		nextPage();
	}

	function setAutoflip( on, message ) {
		on = !! on && autoSecs > 0;
		var changed = on !== state.autoflip;
		state.autoflip = on;
		window.clearInterval( autoTimer );
		autoTimer = 0;
		if ( on ) {
			viewer.autoLastTurn = Date.now();
			autoTimer = window.setInterval( autoTick, 250 );
		}
		if ( autoflipBtn ) {
			autoflipBtn.classList.toggle( 'is-active', on );
			autoflipBtn.setAttribute( 'aria-checked', on ? 'true' : 'false' );
		}
		if ( shell ) {
			shell.classList.toggle( 'is-autoflip', on );
		}
		if ( changed ) {
			if ( pageLive && message !== '' ) {
				pageLive.textContent = message || ( on ? ( i18n.autoflipOn || 'Slideshow playing' ) : ( i18n.autoflipPaused || 'Slideshow paused' ) );
			}
			dispatchEvent( 'flipset:autoflip', { playing: on, seconds: autoSecs } );
		}
	}

	function toggleAutoflip() {
		if ( autoSecs <= 0 ) {
			return;
		}
		if ( ! state.autoflip && autoAtEnd() && state.numPages > 1 ) {
			goTo( 1 ); // Play again from the start after it has finished.
		}
		setAutoflip( ! state.autoflip );
	}

	if ( autoSecs > 0 ) {
		var autoTarget = shell || container;
		autoTarget.addEventListener( 'pointerenter', function ( e ) {
			autoHover = e.pointerType === 'mouse';
		} );
		autoTarget.addEventListener( 'pointerleave', function () {
			autoHover = false;
		} );
		if ( typeof window.IntersectionObserver === 'function' ) {
			new window.IntersectionObserver( function ( entries ) {
				autoSeen = entries.some( function ( entry ) {
					return entry.isIntersecting;
				} );
			}, { threshold: 0.35 } ).observe( autoTarget );
		}
	}

	function toggleFullscreen() {
		var node = shell || container;
		if ( ! isFs() ) {
			requestFs( node );
		} else {
			exitFs();
		}
	}

	var MAX_PRINT_PAGES = 24;
	viewer.MAX_PRINT_PAGES = MAX_PRINT_PAGES;
	var PRINT_TARGET_WIDTH = 1654;
	viewer.PRINT_TARGET_WIDTH = PRINT_TARGET_WIDTH; // ~A4 at 200 dpi.
	var PRINT_MAX_PIXELS = 16000000;
	viewer.PRINT_MAX_PIXELS = PRINT_MAX_PIXELS;
}
