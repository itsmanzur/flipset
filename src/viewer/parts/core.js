/**
 * Viewer: Checks the container, then adds the status line screen readers hear.
 */
import { config } from '../config.js';

/**
 * Checks the container, then adds the status line screen readers hear.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 * @return {boolean|undefined} False when this container is not a viewer to start.
 */
export function setupCore( viewer ) {
	var container = viewer.container;

	if ( container.getAttribute( 'data-flipset-bound' ) === '1' ) {
		return false;
	}

	var fileUrl = container.getAttribute( 'data-file' );
	viewer.fileUrl = fileUrl;
	if ( ! fileUrl ) {
		return false;
	}
	viewer.activeTask = null; // PDF.js loading task, so destroy() can free the document.
	container.setAttribute( 'data-flipset-bound', '1' );

	var i18n = config.i18n || {};
	viewer.i18n = i18n;
	var status = document.createElement( 'div' );
	viewer.status = status;
	status.className = 'flipset-status';
	status.setAttribute( 'role', 'status' );
	status.setAttribute( 'aria-live', 'polite' );
	status.textContent = i18n.loading || 'Loading document…';
	container.appendChild( status );
}
