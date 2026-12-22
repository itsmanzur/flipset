/**
 * Viewer: Wires up the toolbar buttons, the More menu, dialogs and the find box.
 */
import { $, $$ } from '../utils.js';

/**
 * Wires up the toolbar buttons, the More menu, dialogs and the find box.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupControls( viewer ) {
	var container = viewer.container;
	var toolbar = viewer.toolbar;
	var autoflipBtn = viewer.autoflipBtn;
	var clearFind = viewer.clearFind;
	var closeModal = viewer.closeModal;
	var closePanel = viewer.closePanel;
	var copyShareLink = viewer.copyShareLink;
	var cycleFit = viewer.cycleFit;
	var cycleTheme = viewer.cycleTheme;
	var cycleView = viewer.cycleView;
	var dispatchEvent = viewer.dispatchEvent;
	var downloadBtn = viewer.downloadBtn;
	var fileUrl = viewer.fileUrl;
	var findInDocument = viewer.findInDocument;
	var findInput = viewer.findInput;
	var findNext = viewer.findNext;
	var findPrev = viewer.findPrev;
	var fitBtn = viewer.fitBtn;
	var fsBtn = viewer.fsBtn;
	var goTo = viewer.goTo;
	var moreBtn = viewer.moreBtn;
	var nextBtn = viewer.nextBtn;
	var nextPage = viewer.nextPage;
	var openModal = viewer.openModal;
	var pageFromInput = viewer.pageFromInput;
	var pageInput = viewer.pageInput;
	var panBtn = viewer.panBtn;
	var presentBtn = viewer.presentBtn;
	var prevBtn = viewer.prevBtn;
	var prevPage = viewer.prevPage;
	var printBtn = viewer.printBtn;
	var printCurrent = viewer.printCurrent;
	var rotateBtn = viewer.rotateBtn;
	var rotatePage = viewer.rotatePage;
	var setPresentation = viewer.setPresentation;
	var setTextView = viewer.setTextView;
	var setTool = viewer.setTool;
	var shareBtn = viewer.shareBtn;
	var shareCopyBtn = viewer.shareCopyBtn;
	var shareModal = viewer.shareModal;
	var sharePageCheck = viewer.sharePageCheck;
	var shell = viewer.shell;
	var shortcutsBtn = viewer.shortcutsBtn;
	var shortcutsModal = viewer.shortcutsModal;
	var sideClose = viewer.sideClose;
	var state = viewer.state;
	var textViewBtn = viewer.textViewBtn;
	var themeToggleBtn = viewer.themeToggleBtn;
	var thumbsBtn = viewer.thumbsBtn;
	var tocBtn = viewer.tocBtn;
	var toggleAutoflip = viewer.toggleAutoflip;
	var toggleFullscreen = viewer.toggleFullscreen;
	var togglePanel = viewer.togglePanel;
	var trapModalTab = viewer.trapModalTab;
	var updateShareModal = viewer.updateShareModal;
	var updateToolbar = viewer.updateToolbar;
	var viewBtn = viewer.viewBtn;
	var zoomBy = viewer.zoomBy;
	var zoomInBtn = viewer.zoomInBtn;
	var zoomOutBtn = viewer.zoomOutBtn;

	container.__flipsetGoToPage = function ( page ) {
		return goTo( page );
	};
	container.__flipsetGetPage = function () {
		return state.page;
	};
	container.__flipsetGetRotation = function () {
		return state.rotation;
	};

	if ( downloadBtn ) {
		downloadBtn.addEventListener( 'click', function () {
			dispatchEvent( 'flipset:download', { fileUrl: fileUrl } );
		} );
	}

	if ( tocBtn ) {
		tocBtn.addEventListener( 'click', function () {
			togglePanel( 'toc' );
		} );
	}
	if ( thumbsBtn ) {
		thumbsBtn.addEventListener( 'click', function () {
			togglePanel( 'thumbs' );
		} );
	}
	sideClose.addEventListener( 'click', closePanel );
	if ( themeToggleBtn ) {
		themeToggleBtn.addEventListener( 'click', cycleTheme );
	}
	if ( shortcutsBtn ) {
		shortcutsBtn.addEventListener( 'click', function () {
			openModal( shortcutsModal );
		} );
	}
	if ( shareBtn ) {
		shareBtn.addEventListener( 'click', function () {
			updateShareModal();
			openModal( shareModal );
		} );
	}
	if ( shareCopyBtn ) {
		shareCopyBtn.addEventListener( 'click', copyShareLink );
	}
	if ( sharePageCheck ) {
		sharePageCheck.addEventListener( 'change', updateShareModal );
	}

	trapModalTab( shortcutsModal );
	trapModalTab( shareModal );

	if ( shortcutsModal ) {
		var scClose = $( '.flipset-modal-close', shortcutsModal );
		var scBackdrop = $( '.flipset-modal-backdrop', shortcutsModal );
		if ( scClose ) {
			scClose.addEventListener( 'click', function () {
				closeModal( shortcutsModal );
			} );
		}
		if ( scBackdrop ) {
			scBackdrop.addEventListener( 'click', function () {
				closeModal( shortcutsModal );
			} );
		}
	}

	if ( shareModal ) {
		var shClose = $( '.flipset-modal-close', shareModal );
		var shBackdrop = $( '.flipset-modal-backdrop', shareModal );
		if ( shClose ) {
			shClose.addEventListener( 'click', function () {
				closeModal( shareModal );
			} );
		}
		if ( shBackdrop ) {
			shBackdrop.addEventListener( 'click', function () {
				closeModal( shareModal );
			} );
		}
	}

	if ( prevBtn ) {
		prevBtn.addEventListener( 'click', prevPage );
	}
	if ( nextBtn ) {
		nextBtn.addEventListener( 'click', nextPage );
	}
	if ( pageInput ) {
		pageInput.addEventListener( 'change', function () {
			goTo( pageFromInput( pageInput.value ) );
			updateToolbar(); // Puts the current page back when the text was not a page.
		} );
	}
	if ( zoomInBtn ) {
		zoomInBtn.addEventListener( 'click', function () {
			zoomBy( 0.15 );
		} );
	}
	if ( zoomOutBtn ) {
		zoomOutBtn.addEventListener( 'click', function () {
			zoomBy( -0.15 );
		} );
	}
	if ( fitBtn ) {
		fitBtn.addEventListener( 'click', cycleFit );
	}
	if ( rotateBtn ) {
		rotateBtn.addEventListener( 'click', rotatePage );
	}
	if ( viewBtn ) {
		viewBtn.addEventListener( 'click', cycleView );
	}
	if ( panBtn ) {
		panBtn.addEventListener( 'click', function () {
			setTool( state.tool === 'pan' ? 'select' : 'pan' );
		} );
	}
	if ( textViewBtn ) {
		textViewBtn.addEventListener( 'click', function () {
			setTextView( ! state.textView, true );
		} );
	}
	if ( printBtn ) {
		printBtn.addEventListener( 'click', printCurrent );
	}
	if ( presentBtn ) {
		presentBtn.addEventListener( 'click', function () {
			setPresentation( ! state.presentation );
		} );
	}
	if ( autoflipBtn ) {
		autoflipBtn.addEventListener( 'click', toggleAutoflip );
	}
	if ( fsBtn ) {
		fsBtn.addEventListener( 'click', toggleFullscreen );
	}
	var moreMenu = toolbar ? $( '.flipset-more-menu', toolbar ) : null;
	if ( moreBtn && moreMenu ) {
		var setMenu = function ( open ) {
			moreMenu.hidden = ! open;
			moreBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			moreBtn.classList.toggle( 'is-active', open );
		};
		var menuItems = function () {
			return $$( '.flipset-more-item', moreMenu ).filter( function ( item ) {
				return ! item.disabled && item.offsetParent !== null;
			} );
		};
		var focusItem = function ( index ) {
			var items = menuItems();
			if ( items.length ) {
				items[ ( index + items.length ) % items.length ].focus();
			}
		};
		moreBtn.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			var open = moreMenu.hidden;
			setMenu( open );
			if ( open && e.detail === 0 ) {
				focusItem( 0 ); // Opened from the keyboard.
			}
		} );
		// The keys of a menu: arrows, Home and End move in it, Esc closes it and nothing else.
		moreBtn.parentNode.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! moreMenu.hidden ) {
				e.preventDefault();
				e.stopPropagation();
				setMenu( false );
				moreBtn.focus();
				return;
			}
			var arrow = 'ArrowDown' === e.key || 'ArrowUp' === e.key;
			if ( ! arrow && 'Home' !== e.key && 'End' !== e.key ) {
				return;
			}
			if ( moreMenu.hidden ) {
				if ( ! arrow || e.target !== moreBtn ) {
					return;
				}
				setMenu( true );
			}
			e.preventDefault();
			e.stopPropagation();
			var at = menuItems().indexOf( document.activeElement );
			if ( 'Home' === e.key ) {
				focusItem( 0 );
			} else if ( 'End' === e.key ) {
				focusItem( -1 );
			} else if ( 'ArrowDown' === e.key ) {
				focusItem( at + 1 );
			} else {
				focusItem( at < 0 ? -1 : at - 1 );
			}
		} );
		// Tabbing out of the menu closes it.
		moreBtn.parentNode.addEventListener( 'focusout', function ( e ) {
			if ( ! moreMenu.hidden && e.relatedTarget && ! moreBtn.parentNode.contains( e.relatedTarget ) ) {
				setMenu( false );
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! moreMenu.hidden && ! e.target.closest( '.flipset-more-wrap' ) ) {
				setMenu( false );
			}
		} );
		$$( '.flipset-more-item', moreMenu ).forEach( function ( item ) {
			item.addEventListener( 'click', function ( e ) {
				// Picked with the keyboard: the item is about to be hidden, so its button takes over.
				if ( e.detail === 0 && moreMenu.contains( document.activeElement ) ) {
					moreBtn.focus();
				}
				setMenu( false );
			} );
		} );
	}
	var presentTap = null;
	if ( shell ) {
		shell.addEventListener( 'pointerdown', function ( e ) {
			if ( ! state.presentation ) {
				return;
			}
			presentTap = { x: e.clientX, y: e.clientY };
		} );
		shell.addEventListener( 'pointerup', function ( e ) {
			if ( ! state.presentation || ! presentTap ) {
				return;
			}
			var dx = Math.abs( e.clientX - presentTap.x );
			var dy = Math.abs( e.clientY - presentTap.y );
			presentTap = null;
			if ( dx > 12 || dy > 12 ) {
				return;
			}
			if ( e.target && e.target.closest && e.target.closest( '.flipset-chrome, .flipset-side' ) ) {
				return;
			}
			shell.classList.toggle( 'is-present-show' );
		} );
	}

	// Phone bottom bar: the toolbar sits at the bottom edge and slides away a few seconds
	// after the reader starts using the page, so the page gets the whole screen. A tap on
	// the page brings it back (and a second tap hides it); keyboard focus, an open menu,
	// panel or search keep it up. The bar stays put until the first interaction.
	if ( shell && shell.classList.contains( 'has-bottom-bar' ) && toolbar ) {
		( function () {
			var chrome = shell.querySelector( '.flipset-chrome' );
			var hideTimer = null;
			var armed = false;
			var tap = null;
			var phone = window.matchMedia ? window.matchMedia( '(max-width: 720px)' ) : null;

			function isPhone() {
				return !! ( phone && phone.matches );
			}

			// True while something in the bar is in use.
			function barBusy() {
				if ( ! chrome ) {
					return true;
				}
				if ( chrome.contains( document.activeElement ) && document.activeElement !== document.body ) {
					return true;
				}
				if ( toolbar.classList.contains( 'is-more-open' ) || ( moreMenu && ! moreMenu.hidden ) ) {
					return true;
				}
				return !! ( findInput && findInput.value ) || !! $( '.flipset-side:not([hidden])', shell ) || !! $( '[aria-expanded="true"]:not(.flipset-more)', chrome );
			}

			function hideBar() {
				if ( ! isPhone() || state.presentation ) {
					return;
				}
				if ( barBusy() ) {
					scheduleHide();
					return;
				}
				shell.classList.add( 'is-chrome-hidden' );
			}

			function scheduleHide() {
				window.clearTimeout( hideTimer );
				if ( armed && isPhone() ) {
					hideTimer = window.setTimeout( hideBar, 3500 );
				}
			}

			function showBar() {
				shell.classList.remove( 'is-chrome-hidden' );
				scheduleHide();
			}

			// Any use of the viewer starts the countdown; any use of the bar restarts it.
			shell.addEventListener( 'pointerdown', function ( e ) {
				if ( ! isPhone() ) {
					return;
				}
				armed = true;
				if ( e.target && e.target.closest && e.target.closest( '.flipset-chrome' ) ) {
					showBar();
					return;
				}
				tap = { x: e.clientX, y: e.clientY, id: e.pointerId };
				scheduleHide();
			} );
			shell.addEventListener( 'pointerup', function ( e ) {
				var t = tap;
				tap = null;
				if ( ! t || t.id !== e.pointerId || ! isPhone() || state.presentation ) {
					return;
				}
				if ( Math.abs( e.clientX - t.x ) > 12 || Math.abs( e.clientY - t.y ) > 12 ) {
					return; // A swipe or a drag, not a tap.
				}
				if ( e.target && e.target.closest && e.target.closest( '.flipset-chrome, .flipset-side, a, button, input, .flipset-annotation-layer' ) ) {
					return;
				}
				if ( shell.classList.contains( 'is-chrome-hidden' ) ) {
					showBar();
				} else {
					shell.classList.add( 'is-chrome-hidden' );
					window.clearTimeout( hideTimer );
				}
			} );
			shell.addEventListener( 'pointercancel', function () {
				tap = null;
			} );
			shell.addEventListener( 'focusin', function ( e ) {
				if ( e.target && e.target.closest && e.target.closest( '.flipset-chrome' ) ) {
					showBar();
				}
			} );
			shell.addEventListener( 'keydown', function ( e ) {
				if ( e.target && e.target.closest && e.target.closest( '.flipset-chrome' ) ) {
					showBar();
				}
			} );
			// Turning to a wider screen puts the bar back for good.
			var onWidth = function () {
				if ( ! isPhone() ) {
					window.clearTimeout( hideTimer );
					shell.classList.remove( 'is-chrome-hidden' );
				}
			};
			if ( phone && phone.addEventListener ) {
				phone.addEventListener( 'change', onWidth );
			} else if ( phone && phone.addListener ) {
				phone.addListener( onWidth );
			}
		}() );
	}

	if ( findInput ) {
		findInput.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				findInDocument( e.shiftKey ? -1 : 1 );
			} else if ( e.key === 'Escape' ) {
				e.preventDefault();
				if ( state.query ) {
					clearFind();
				} else {
					container.focus( { preventScroll: true } );
				}
			}
		} );
	}
	if ( findNext ) {
		findNext.addEventListener( 'click', function () {
			findInDocument( 1 );
		} );
	}
	if ( findPrev ) {
		findPrev.addEventListener( 'click', function () {
			findInDocument( -1 );
		} );
	}
}
