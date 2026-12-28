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

	// On a phone the frame is most of a screen tall (flipset-viewer.css). A page that is wide for
	// its height would float in it, so the frame comes down to the page and its toolbar.
	var canShrink = !! ( shell && shell.classList && ! fitBook && ! shell.classList.contains( 'has-ratio' ) && ! ( shell.closest && shell.closest( '.flipset-lightbox' ) ) );
	var phone = canShrink && window.matchMedia ? window.matchMedia( '(max-width: 720px)' ) : null;
	viewer.wantsPhoneFit = function () {
		return !! ( phone && phone.matches );
	};

	function fitPhone() {
		if ( ! canShrink || ! viewer.firstPageSize || ! pagesEl ) {
			return;
		}
		var width = pagesEl.clientWidth;
		if ( ! viewer.wantsPhoneFit() || viewMode() !== 'page' || width <= 0 ) {
			shell.style.removeProperty( '--flipset-phone-height' );
			return;
		}
		var cs = window.getComputedStyle( pagesEl );
		var padX = ( parseFloat( cs.paddingLeft ) || 0 ) + ( parseFloat( cs.paddingRight ) || 0 );
		var padY = ( parseFloat( cs.paddingTop ) || 0 ) + ( parseFloat( cs.paddingBottom ) || 0 );
		var turned = ( ( state.rotation || 0 ) % 180 ) !== 0;
		var ratio = turned ? viewer.firstPageSize.w / viewer.firstPageSize.h : viewer.firstPageSize.h / viewer.firstPageSize.w;
		var bar = shell.querySelector( '.flipset-chrome' );
		// Menus and panels open inside the frame, so it never gets shorter than they need.
		var target = Math.max( 420, Math.ceil( ( width - padX ) * ratio + padY + ( bar ? bar.offsetHeight : 0 ) + 2 ) );
		shell.style.setProperty( '--flipset-phone-height', target + 'px' );
	}

	function fitShellToBook() {
		if ( ! fitBook ) {
			fitPhone();
			return;
		}
		if ( ! viewer.firstPageSize || ! pagesEl ) {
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
