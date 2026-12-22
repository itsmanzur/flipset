/**
 * Viewer: Opening, closing and focus trapping for the shortcuts and share dialogs.
 */
import { $, $$ } from '../utils.js';

/**
 * Opening, closing and focus trapping for the shortcuts and share dialogs.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupModals( viewer ) {
	var container = viewer.container;
	var moreBtn = viewer.moreBtn;
	var shareModal = viewer.shareModal;
	var shortcutsModal = viewer.shortcutsModal;
	viewer.closeModal = closeModal;
	viewer.openModal = openModal;
	viewer.trapModalTab = trapModalTab;

	var modalOpener = null;

	function openModal( modal ) {
		if ( ! modal ) {
			return;
		}
		modalOpener = document.activeElement;
		modal.hidden = false;
		var closeBtn = $( '.flipset-modal-close', modal );
		if ( closeBtn ) {
			closeBtn.focus();
		}
	}

	function closeModal( modal ) {
		if ( ! modal || modal.hidden ) {
			return;
		}
		var hadFocus = modal.contains( document.activeElement );
		modal.hidden = true;
		// Give focus back to where it came from, so keyboard users do not start over at the top.
		// The "More tools" menu closes when an item is picked, so its button stands in for the item.
		if ( ! hadFocus ) {
			return;
		}
		var back = modalOpener;
		if ( ! back || ! document.contains( back ) || back.offsetParent === null ) {
			back = moreBtn && moreBtn.offsetParent !== null ? moreBtn : container;
		}
		if ( back && typeof back.focus === 'function' ) {
			back.focus();
		}
		modalOpener = null;
	}

	// Keys inside an open dialog: Tab stays in it, Esc closes it. The dialog sits next to the
	// viewer rather than inside it, so the viewer's own key handler never sees these.
	function trapModalTab( modal ) {
		if ( ! modal ) {
			return;
		}
		modal.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' || ( e.key === '?' && modal === shortcutsModal && e.target.tagName !== 'INPUT' ) ) {
				e.preventDefault();
				e.stopPropagation();
				closeModal( modal );
				return;
			}
			if ( e.key !== 'Tab' ) {
				return;
			}
			var items = $$( 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])', modal ).filter( function ( el ) {
				return ! el.disabled && el.offsetParent !== null;
			} );
			if ( ! items.length ) {
				return;
			}
			var first = items[ 0 ];
			var last = items[ items.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			} else if ( ! modal.contains( document.activeElement ) ) {
				e.preventDefault();
				first.focus();
			}
		} );
	}

	function closeAllModals() {
		closeModal( shortcutsModal );
		closeModal( shareModal );
	}
}
