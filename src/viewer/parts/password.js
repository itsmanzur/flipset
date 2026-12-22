/**
 * Viewer: The form for password-protected PDFs.
 */
import { passwordReasonIncorrect } from '../utils.js';

/**
 * The form for password-protected PDFs.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupPassword( viewer ) {
	var container = viewer.container;
	var i18n = viewer.i18n;
	var pagesEl = viewer.pagesEl;
	var status = viewer.status;
	viewer.showPasswordForm = showPasswordForm;

	function showPasswordForm( updatePassword, reason ) {
		if ( viewer.loader ) {
			viewer.loader.wrap.hidden = true;
		}
		viewer.passwordUpdate = updatePassword;
		status.hidden = true;
		pagesEl.hidden = true;
		if ( ! viewer.passwordForm ) {
			viewer.passwordForm = document.createElement( 'form' );
			viewer.passwordForm.className = 'flipset-password';
			viewer.passwordForm.setAttribute( 'role', 'form' );

			var prompt = document.createElement( 'p' );
			prompt.className = 'flipset-password-prompt';
			prompt.textContent = i18n.passwordPrompt || 'This document is password-protected.';

			var fieldId = ( container.id || 'flipset' ) + '-password';
			var label = document.createElement( 'label' );
			label.className = 'flipset-sr-only';
			label.setAttribute( 'for', fieldId );
			label.textContent = i18n.passwordLabel || 'Password';

			viewer.passwordInput = document.createElement( 'input' );
			viewer.passwordInput.type = 'password';
			viewer.passwordInput.id = fieldId;
			viewer.passwordInput.className = 'flipset-password-input';
			viewer.passwordInput.setAttribute( 'autocomplete', 'off' );
			viewer.passwordInput.setAttribute( 'aria-required', 'true' );

			var submit = document.createElement( 'button' );
			submit.type = 'submit';
			submit.className = 'flipset-password-submit';
			submit.textContent = i18n.passwordUnlock || 'Unlock';

			viewer.passwordError = document.createElement( 'p' );
			viewer.passwordError.className = 'flipset-password-error';
			viewer.passwordError.setAttribute( 'role', 'alert' );
			viewer.passwordError.hidden = true;
			viewer.passwordError.textContent = i18n.passwordWrong || 'Incorrect password.';

			viewer.passwordForm.appendChild( prompt );
			viewer.passwordForm.appendChild( label );
			viewer.passwordForm.appendChild( viewer.passwordInput );
			viewer.passwordForm.appendChild( submit );
			viewer.passwordForm.appendChild( viewer.passwordError );
			container.appendChild( viewer.passwordForm );

			viewer.passwordForm.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				if ( ! viewer.passwordUpdate || ! viewer.passwordInput ) {
					return;
				}
				var value = viewer.passwordInput.value;
				if ( ! value ) {
					return;
				}
				viewer.passwordUpdate( value );
			} );
		}
		if ( viewer.passwordError ) {
			viewer.passwordError.hidden = reason !== passwordReasonIncorrect();
		}
		if ( viewer.passwordInput ) {
			viewer.passwordInput.value = '';
			viewer.passwordInput.focus();
		}
	}
}
