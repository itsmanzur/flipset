/**
 * Viewer: The share dialog: link to the document or the current page.
 */
import { $ } from '../utils.js';

/**
 * The share dialog: link to the document or the current page.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupShare( viewer ) {
	var i18n = viewer.i18n;
	var shareCopyBtn = viewer.shareCopyBtn;
	var shareCurrPage = viewer.shareCurrPage;
	var shareInput = viewer.shareInput;
	var shareModal = viewer.shareModal;
	var sharePageCheck = viewer.sharePageCheck;
	var state = viewer.state;
	viewer.copyShareLink = copyShareLink;
	viewer.updateShareModal = updateShareModal;

	function getShareUrl() {
		var base = window.location.origin + window.location.pathname + window.location.search;
		var incPage = sharePageCheck ? sharePageCheck.checked : true;
		return incPage ? base + '#page=' + state.page : base;
	}

	function updateShareModal() {
		if ( ! shareModal ) {
			return;
		}
		if ( shareCurrPage ) {
			shareCurrPage.textContent = String( state.page );
		}
		var url = getShareUrl();
		if ( shareInput ) {
			shareInput.value = url;
		}
		var encoded = encodeURIComponent( url );
		var docTitle = encodeURIComponent( document.title || 'PDF Document' );
		var xBtn = $( '.flipset-share-x', shareModal );
		var fbBtn = $( '.flipset-share-fb', shareModal );
		var liBtn = $( '.flipset-share-linkedin', shareModal );
		var waBtn = $( '.flipset-share-wa', shareModal );
		var emBtn = $( '.flipset-share-email', shareModal );
		if ( xBtn ) {
			xBtn.href = 'https://twitter.com/intent/tweet?url=' + encoded + '&text=' + docTitle;
		}
		if ( fbBtn ) {
			fbBtn.href = 'https://www.facebook.com/sharer/sharer.php?u=' + encoded;
		}
		if ( liBtn ) {
			liBtn.href = 'https://www.linkedin.com/sharing/share-offsite/?url=' + encoded;
		}
		if ( waBtn ) {
			waBtn.href = 'https://api.whatsapp.com/send?text=' + docTitle + '%20' + encoded;
		}
		if ( emBtn ) {
			emBtn.href = 'mailto:?subject=' + docTitle + '&body=' + encoded;
		}
	}

	function copyShareLink() {
		if ( ! shareInput ) {
			return;
		}
		var text = shareInput.value;
		var btnText = shareCopyBtn ? $( '.flipset-share-copy-text', shareCopyBtn ) : null;
		var oldText = btnText ? btnText.textContent : 'Copy';

		function showSuccess() {
			if ( btnText ) {
				btnText.textContent = i18n.copied || 'Copied!';
				window.setTimeout( function () {
					btnText.textContent = oldText;
				}, 2000 );
			}
		}

		if ( window.navigator && window.navigator.clipboard && window.isSecureContext ) {
			window.navigator.clipboard.writeText( text ).then( showSuccess ).catch( function () {
				fallbackCopy( text, showSuccess );
			} );
		} else {
			fallbackCopy( text, showSuccess );
		}
	}

	function fallbackCopy( text, cb ) {
		try {
			shareInput.focus();
			shareInput.select();
			var ok = document.execCommand( 'copy' );
			if ( ok && cb ) {
				cb();
			}
		} catch ( e ) {}
	}
}
