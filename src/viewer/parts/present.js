/**
 * Viewer: Full screen and presentation mode.
 */
/**
 * Full screen and presentation mode.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupPresent( viewer ) {
	var container = viewer.container;
	var presentBtn = viewer.presentBtn;
	var shell = viewer.shell;
	var state = viewer.state;
	viewer.exitFs = exitFs;
	viewer.isFs = isFs;
	viewer.requestFs = requestFs;
	viewer.setPresentation = setPresentation;

	function isCoarsePointer() {
		return !!( window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches );
	}

	function isFs() {
		return !!( document.fullscreenElement || document.webkitFullscreenElement );
	}

	function requestFs( node ) {
		var fn = node.requestFullscreen || node.webkitRequestFullscreen || node.msRequestFullscreen;
		if ( ! fn ) {
			return;
		}
		var req = fn.call( node );
		if ( req && req.catch ) {
			req.catch( function () {
				return undefined;
			} );
		}
	}

	function exitFs() {
		var fn = document.exitFullscreen || document.webkitExitFullscreen || document.msExitFullscreen;
		if ( fn ) {
			fn.call( document );
		}
	}

	function setPresentation( on ) {
		state.presentation = !! on;
		if ( shell ) {
			shell.classList.toggle( 'is-present', state.presentation );
			if ( ! state.presentation ) {
				shell.classList.remove( 'is-present-show' );
			} else if ( isCoarsePointer() ) {
				shell.classList.add( 'is-present-show' );
			}
		}
		if ( presentBtn ) {
			presentBtn.classList.toggle( 'is-active', state.presentation );
			presentBtn.setAttribute( 'aria-checked', state.presentation ? 'true' : 'false' );
		}
		var node = shell || container;
		if ( state.presentation ) {
			if ( ! isFs() ) {
				requestFs( node );
			}
		} else if ( isFs() ) {
			exitFs();
		}
	}
}
