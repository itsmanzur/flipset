/**
 * Viewer: Keyboard shortcuts.
 */
/**
 * Keyboard shortcuts.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupKeyboard( viewer ) {
	var container = viewer.container;
	var autoSecs = viewer.autoSecs;
	var clearFind = viewer.clearFind;
	var closeModal = viewer.closeModal;
	var closePanel = viewer.closePanel;
	var cycleFit = viewer.cycleFit;
	var cycleTheme = viewer.cycleTheme;
	var exitFs = viewer.exitFs;
	var focusFind = viewer.focusFind;
	var goBackFromJump = viewer.goBackFromJump;
	var goTo = viewer.goTo;
	var isFs = viewer.isFs;
	var jumpBack = viewer.jumpBack;
	var nextPage = viewer.nextPage;
	var openModal = viewer.openModal;
	var prevPage = viewer.prevPage;
	var rotatePage = viewer.rotatePage;
	var scrollPageByKey = viewer.scrollPageByKey;
	var setPresentation = viewer.setPresentation;
	var setTextView = viewer.setTextView;
	var setTool = viewer.setTool;
	var shareModal = viewer.shareModal;
	var shortcutsModal = viewer.shortcutsModal;
	var side = viewer.side;
	var state = viewer.state;
	var textPanel = viewer.textPanel;
	var toggleAutoflip = viewer.toggleAutoflip;
	var toggleFullscreen = viewer.toggleFullscreen;
	var viewMode = viewer.viewMode;
	var zoomBy = viewer.zoomBy;

	container.addEventListener( 'keydown', function ( e ) {
		if ( ( e.key === 'f' || e.key === 'F' ) && ( e.ctrlKey || e.metaKey ) ) {
			e.preventDefault();
			focusFind();
			return;
		}
		var tag = ( e.target && e.target.tagName ) || '';
		if ( tag === 'INPUT' || tag === 'TEXTAREA' ) {
			return;
		}
		var mode = viewMode();
		if ( e.key === 'Escape' ) {
			if ( shortcutsModal && ! shortcutsModal.hidden ) {
				e.preventDefault();
				closeModal( shortcutsModal );
				return;
			}
			if ( shareModal && ! shareModal.hidden ) {
				e.preventDefault();
				closeModal( shareModal );
				return;
			}
			if ( state.query ) {
				e.preventDefault();
				clearFind();
				return;
			}
			if ( ! side.hidden ) {
				e.preventDefault();
				closePanel();
				return;
			}
			if ( state.presentation ) {
				e.preventDefault();
				setPresentation( false );
				return;
			}
			if ( isFs() ) {
				e.preventDefault();
				exitFs();
			}
			return;
		}
		if ( e.ctrlKey || e.metaKey ) {
			return; // The browser's own shortcuts: reload, bookmark, page zoom.
		}
		if ( state.textView && textPanel.contains( e.target ) && [ 'ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' ' ].indexOf( e.key ) !== -1 && ! e.altKey ) {
			return; // Let the browser scroll the text.
		}
		if ( ( e.key === 't' || e.key === 'T' ) && ! e.ctrlKey && ! e.metaKey && ! e.altKey ) {
			e.preventDefault();
			setTextView( ! state.textView, true );
			return;
		}
		if ( e.altKey && e.key === 'ArrowLeft' && jumpBack.length ) {
			e.preventDefault();
			goBackFromJump();
			return;
		}
		if ( e.altKey && 0 === e.key.indexOf( 'Arrow' ) ) {
			return; // The browser's Back and Forward.
		}
		if ( e.key === '?' ) {
			e.preventDefault();
			if ( shortcutsModal ) {
				if ( shortcutsModal.hidden ) {
					openModal( shortcutsModal );
				} else {
					closeModal( shortcutsModal );
				}
			}
			return;
		}
		if ( e.key === '/' && ! e.ctrlKey && ! e.metaKey ) {
			e.preventDefault();
			focusFind();
			return;
		}
		if ( e.key === 'd' || e.key === 'D' ) {
			e.preventDefault();
			cycleTheme();
			return;
		}
		if ( ( e.key === 'f' || e.key === 'F' ) && ! e.ctrlKey && ! e.metaKey ) {
			e.preventDefault();
			toggleFullscreen();
			return;
		}
		if ( ( e.key === 's' || e.key === 'S' ) && ! e.ctrlKey && ! e.metaKey && ! e.altKey && autoSecs > 0 ) {
			e.preventDefault();
			toggleAutoflip();
			return;
		}
		if ( ( e.key === 'p' || e.key === 'P' ) && ! e.ctrlKey && ! e.metaKey ) {
			e.preventDefault();
			setPresentation( ! state.presentation );
			return;
		}
		if ( state.presentation && e.key === ' ' ) {
			e.preventDefault();
			if ( e.shiftKey ) {
				prevPage();
			} else {
				nextPage();
			}
			return;
		}
		// A page bigger than the view (zoomed in, or fit to width): the arrows move around it
		// first, and turn the page once that edge is reached. The hand tool does this by drag.
		if ( mode !== 'scroll' && ! e.altKey && ! e.ctrlKey && ! e.metaKey && scrollPageByKey( e.key ) ) {
			e.preventDefault();
			return;
		}
		if ( e.key === 'PageDown' || e.key === 'j' || e.key === 'J' ) {
			e.preventDefault();
			nextPage();
		} else if ( e.key === 'PageUp' || e.key === 'k' || e.key === 'K' ) {
			e.preventDefault();
			prevPage();
		} else if ( e.key === ( state.rtl ? 'ArrowRight' : 'ArrowLeft' ) || ( mode !== 'scroll' && e.key === 'ArrowUp' ) ) {
			e.preventDefault();
			prevPage();
		} else if ( e.key === ( state.rtl ? 'ArrowLeft' : 'ArrowRight' ) || ( mode !== 'scroll' && e.key === 'ArrowDown' ) ) {
			e.preventDefault();
			nextPage();
		} else if ( e.key === '+' || e.key === '=' ) {
			e.preventDefault();
			zoomBy( 0.15 );
		} else if ( e.key === '-' ) {
			e.preventDefault();
			zoomBy( -0.15 );
		} else if ( e.key === '0' ) {
			e.preventDefault();
			cycleFit();
		} else if ( e.key === 'r' || e.key === 'R' ) {
			e.preventDefault();
			rotatePage();
		} else if ( ( e.key === 'h' || e.key === 'H' ) && ! e.ctrlKey && ! e.metaKey ) {
			e.preventDefault();
			setTool( state.tool === 'pan' ? 'select' : 'pan' );
		} else if ( e.key === 'Home' ) {
			e.preventDefault();
			goTo( 1 );
		} else if ( e.key === 'End' ) {
			e.preventDefault();
			goTo( state.numPages );
		}
	} );
}
