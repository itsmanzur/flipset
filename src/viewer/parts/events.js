/**
 * Viewer: flipset:* events sent from the viewer element.
 */
/**
 * flipset:* events sent from the viewer element.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupEvents( viewer ) {
	var container = viewer.container;
	var fileUrl = viewer.fileUrl;
	var state = viewer.state;
	viewer.dispatchEvent = dispatchEvent;
	viewer.dispatchPage = dispatchPage;

	function dispatchEvent( name, detail ) {
		var evDetail = { fileUrl: fileUrl };
		if ( detail && typeof detail === 'object' ) {
			for ( var k in detail ) {
				if ( Object.prototype.hasOwnProperty.call( detail, k ) ) {
					evDetail[ k ] = detail[ k ];
				}
			}
		}
		container.dispatchEvent(
			new CustomEvent( name, {
				bubbles: true,
				detail: evDetail,
			} )
		);
	}

	function dispatchPage() {
		dispatchEvent( 'flipset:pagechange', { page: state.page, numPages: state.numPages } );
	}
}
