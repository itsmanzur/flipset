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
	viewer.scaleForPage = scaleForPage;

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

	function scaleForPage( page ) {
		var box = availableBox();
		var base = page.getViewport( { scale: 1, rotation: state.rotation } );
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
