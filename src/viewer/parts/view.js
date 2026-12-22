/**
 * Viewer: Which layout to use (page, scroll, spread, flip) and fitting the frame to the book.
 */
/**
 * Which layout to use (page, scroll, spread, flip) and fitting the frame to the book.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupView( viewer ) {
	var container = viewer.container;
	var pagesEl = viewer.pagesEl;
	var shell = viewer.shell;
	var state = viewer.state;
	viewer.fitShellToBook = fitShellToBook;
	viewer.isNarrow = isNarrow;
	viewer.preferredView = preferredView;
	viewer.viewMode = viewMode;

	function preferredView() {
		return state.viewMode === 'scroll' || state.viewMode === 'spread' || state.viewMode === 'flip' ? state.viewMode : 'page';
	}

	function isNarrow() {
		// The viewer's own border does not count: in a 640px content column it is not a phone.
		var border = shell ? shell.offsetWidth - shell.clientWidth : 0;
		return container.clientWidth > 0 && container.clientWidth + border < 640;
	}

	// Shape "Fit to the book": once the first page is measured, the viewer is as tall as the
	// open pages need, so there is no empty band above or below them.
	var fitBook = !! ( shell && shell.classList && shell.classList.contains( 'is-fit-book' ) && ! ( shell.closest && shell.closest( '.flipset-lightbox' ) ) );
	viewer.fitBook = fitBook;
	var fitBookHeight = fitBook ? shell.style.height : '';
	viewer.firstPageSize = null;

	function fitShellToBook() {
		if ( ! fitBook || ! viewer.firstPageSize || ! pagesEl ) {
			return;
		}
		var mode = viewMode();
		if ( mode === 'scroll' ) {
			if ( shell.style.height !== fitBookHeight ) {
				shell.style.height = fitBookHeight;
			}
			return;
		}
		var cs = window.getComputedStyle( pagesEl );
		var padX = ( parseFloat( cs.paddingLeft ) || 0 ) + ( parseFloat( cs.paddingRight ) || 0 );
		var padY = ( parseFloat( cs.paddingTop ) || 0 ) + ( parseFloat( cs.paddingBottom ) || 0 );
		var across = mode === 'spread' || mode === 'flip' ? 2 : 1;
		var width = pagesEl.clientWidth - padX - ( across === 2 ? 16 : 0 );
		if ( width <= 0 ) {
			return;
		}
		var turned = ( ( state.rotation || 0 ) % 180 ) !== 0;
		var ratio = turned ? viewer.firstPageSize.w / viewer.firstPageSize.h : viewer.firstPageSize.h / viewer.firstPageSize.w;
		var chrome = shell.offsetHeight - container.offsetHeight;
		var target = Math.round( ( width / across ) * ratio + padY + chrome );
		if ( target > 0 && Math.abs( target - shell.offsetHeight ) > 1 ) {
			shell.style.height = target + 'px';
		}
	}

	function viewMode() {
		var mode = preferredView();
		if ( ( mode === 'spread' || mode === 'flip' ) && isNarrow() ) {
			return 'page';
		}
		return mode;
	}

	var DOUBLE_TAP_ZOOM = 2;
	viewer.DOUBLE_TAP_ZOOM = DOUBLE_TAP_ZOOM; // How far a double-tap zooms in, against the fitted page.
}
