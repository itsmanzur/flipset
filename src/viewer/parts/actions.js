/**
 * Viewer: Toolbar actions: next and previous, zoom, fit, rotate, view and pan tool.
 */
import { VIEW_MODES } from '../config.js';
import { clamp } from '../utils.js';

/**
 * Toolbar actions: next and previous, zoom, fit, rotate, view and pan tool.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupActions( viewer ) {
	var container = viewer.container;
	var dispatchEvent = viewer.dispatchEvent;
	var endFlip = viewer.endFlip;
	var goTo = viewer.goTo;
	var pagesEl = viewer.pagesEl;
	var panBtn = viewer.panBtn;
	var persistZoom = viewer.persistZoom;
	var preferredView = viewer.preferredView;
	var renderCurrent = viewer.renderCurrent;
	var retireSlots = viewer.retireSlots;
	var state = viewer.state;
	var updateViewButton = viewer.updateViewButton;
	var viewMode = viewer.viewMode;
	viewer.cycleFit = cycleFit;
	viewer.cycleView = cycleView;
	viewer.fitPage = fitPage;
	viewer.fitWidth = fitWidth;
	viewer.nextPage = nextPage;
	viewer.prevPage = prevPage;
	viewer.rotatePage = rotatePage;
	viewer.scrollPageByKey = scrollPageByKey;
	viewer.setTool = setTool;
	viewer.setZoom = setZoom;
	viewer.zoomBy = zoomBy;

	function nextPage() {
		if ( viewMode() === 'spread' || viewMode() === 'flip' ) {
			if ( state.page <= 1 ) {
				return goTo( 2 );
			}
			var left = state.page % 2 === 0 ? state.page : state.page - 1;
			return goTo( left + 2 );
		}
		return goTo( state.page + 1 );
	}

	function prevPage() {
		if ( viewMode() === 'spread' || viewMode() === 'flip' ) {
			if ( state.page <= 2 ) {
				return goTo( 1 );
			}
			var left = state.page % 2 === 0 ? state.page : state.page - 1;
			return goTo( Math.max( 1, left - 2 ) );
		}
		return goTo( state.page - 1 );
	}

	function setZoom( next ) {
		state.fitMode = 'none';
		state.zoom = clamp( next, 0.4, 3 );
		viewer.stopGlide();
		var done = renderCurrent();
		dispatchEvent( 'flipset:zoom', { zoom: state.zoom, fitMode: 'none' } );
		persistZoom();
		return done;
	}

	function zoomBy( delta ) {
		setZoom( ( state.fitMode === 'none' ? state.zoom : 1 ) + delta );
	}

	function fitPage() {
		state.fitMode = 'page';
		state.zoom = 1;
		var done = renderCurrent();
		dispatchEvent( 'flipset:zoom', { zoom: 1, fitMode: 'page' } );
		persistZoom();
		return done;
	}

	function fitWidth() {
		state.fitMode = 'width';
		state.zoom = 1;
		var done = renderCurrent();
		dispatchEvent( 'flipset:zoom', { zoom: 1, fitMode: 'width' } );
		persistZoom();
		return done;
	}

	function cycleFit() {
		if ( state.fitMode === 'page' ) {
			fitWidth();
		} else {
			fitPage();
		}
	}

	function rotatePage() {
		state.rotation = ( state.rotation + 90 ) % 360;
		renderCurrent();
		dispatchEvent( 'flipset:rotate', { rotation: state.rotation, page: state.page } );
	}

	function scrollPageByKey( key ) {
		var step = 60;
		var dx = key === 'ArrowRight' ? step : ( key === 'ArrowLeft' ? -step : 0 );
		var dy = key === 'ArrowDown' ? step : ( key === 'ArrowUp' ? -step : 0 );
		if ( ! dx && ! dy ) {
			return false;
		}
		var before = dx ? pagesEl.scrollLeft : pagesEl.scrollTop;
		if ( dx ) {
			pagesEl.scrollLeft += dx;
			return pagesEl.scrollLeft !== before;
		}
		pagesEl.scrollTop += dy;
		return pagesEl.scrollTop !== before;
	}

	function cycleView() {
		endFlip();
		var i = VIEW_MODES.indexOf( preferredView() );
		var next = VIEW_MODES[ ( i + 1 ) % VIEW_MODES.length ];
		state.viewMode = next;
		container.setAttribute( 'data-view', next );
		retireSlots();
		updateViewButton();
		renderCurrent();
	}

	function setTool( tool ) {
		state.tool = tool === 'pan' ? 'pan' : 'select';
		container.classList.toggle( 'is-pan', state.tool === 'pan' );
		if ( panBtn ) {
			panBtn.classList.toggle( 'is-active', state.tool === 'pan' );
			// The item keeps the name it shows (Hand Tool); aria-checked says whether it is on.
			panBtn.setAttribute( 'aria-checked', state.tool === 'pan' ? 'true' : 'false' );
		}
		pagesEl.style.overflow = ( viewMode() === 'scroll' || state.fitMode === 'none' || state.tool === 'pan' ) ? 'auto' : 'hidden';
	}
}
