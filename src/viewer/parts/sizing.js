/**
 * Viewer: How big a page can be drawn in the space the viewer has.
 */
/**
 * How big a page can be drawn in the space the viewer has.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupSizing( viewer ) {
	var container = viewer.container;
	var isNarrow = viewer.isNarrow;
	var pagesEl = viewer.pagesEl;
	var state = viewer.state;
	var viewMode = viewer.viewMode;
	viewer.rememberPageSize = rememberPageSize;
	viewer.scaleForPage = scaleForPage;
	viewer.scrollSlotSize = scrollSlotSize;

	function availableBox() {
		var cs = window.getComputedStyle( pagesEl );
		var padX = ( parseFloat( cs.paddingLeft ) || 0 ) + ( parseFloat( cs.paddingRight ) || 0 );
		var padY = ( parseFloat( cs.paddingTop ) || 0 ) + ( parseFloat( cs.paddingBottom ) || 0 );
		var baseW = ( pagesEl && pagesEl.clientWidth ) ? pagesEl.clientWidth : container.clientWidth;
		var baseH = ( pagesEl && pagesEl.clientHeight ) ? pagesEl.clientHeight : container.clientHeight;
		var w = Math.max( 40, baseW - padX );
		var h = Math.max( 40, baseH - padY );
		var currentMode = viewMode();
		if ( ( currentMode === 'spread' || currentMode === 'flip' ) && ! isNarrow() ) {
			w = Math.max( 40, ( w - 16 ) / 2 );
		}
		return { width: w, height: h };
	}

	// Page sizes met so far, unturned and at scale 1.
	var pageSizes = {};

	function rememberPageSize( pageNum, page ) {
		var size = page.getViewport( { scale: 1 } );
		pageSizes[ pageNum ] = { width: size.width, height: size.height };
	}

	// How big a page will be drawn in scroll view. A page not opened yet is taken to be like the
	// first one, so the scrollbar is right from the start without fetching every page.
	function scrollSlotSize( pageNum ) {
		var size = pageSizes[ pageNum ] || pageSizes[ 1 ];
		if ( ! size ) {
			return null;
		}
		if ( state.rotation % 180 !== 0 ) {
			size = { width: size.height, height: size.width };
		}
		var scale = scaleForSize( size );
		return { w: Math.floor( size.width * scale ), h: Math.floor( size.height * scale ) };
	}

	function scaleForPage( page ) {
		return scaleForSize( page.getViewport( { scale: 1, rotation: state.rotation } ) );
	}

	function scaleForSize( base ) {
		var box = availableBox();
		var scale;
		var mode = viewMode();
		if ( mode === 'scroll' ) {
			var fitW = box.width / base.width;
			scale = state.fitMode === 'none' ? fitW * state.zoom : fitW;
		} else if ( state.fitMode === 'width' ) {
			scale = box.width / base.width;
		} else if ( state.fitMode === 'page' ) {
			scale = Math.min( box.width / base.width, box.height / base.height );
		} else {
			var fitScale = Math.min( box.width / base.width, box.height / base.height );
			if ( ! fitScale || fitScale <= 0 ) {
				fitScale = 1;
			}
			scale = fitScale * state.zoom;
		}
		if ( ! scale || scale <= 0 ) {
			scale = 1;
		}
		return scale;
	}
}
