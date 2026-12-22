/**
 * Viewer: Keeps the toolbar, page labels and thumbnails in step with the current page.
 */
import { $, $$ } from '../utils.js';

/**
 * Keeps the toolbar, page labels and thumbnails in step with the current page.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupToolbar( viewer ) {
	var container = viewer.container;
	var findStatus = viewer.findStatus;
	var fitBtn = viewer.fitBtn;
	var i18n = viewer.i18n;
	var nextBtn = viewer.nextBtn;
	var pageCount = viewer.pageCount;
	var pageInput = viewer.pageInput;
	var pageLive = viewer.pageLive;
	var preferredView = viewer.preferredView;
	var prevBtn = viewer.prevBtn;
	var state = viewer.state;
	var thumbsPanel = viewer.thumbsPanel;
	var viewBtn = viewer.viewBtn;
	var zoomLabel = viewer.zoomLabel;
	viewer.highlightCurrentThumb = highlightCurrentThumb;
	viewer.holdFocus = holdFocus;
	viewer.labelFor = labelFor;
	viewer.pageFromInput = pageFromInput;
	viewer.setPageLabels = setPageLabels;
	viewer.showCurrentThumb = showCurrentThumb;
	viewer.updateFindStatus = updateFindStatus;
	viewer.updateToolbar = updateToolbar;
	viewer.updateViewButton = updateViewButton;

	function highlightCurrentThumb() {
		$$( '.flipset-thumb', thumbsPanel ).forEach( function ( el ) {
			var current = Number( el.getAttribute( 'data-page' ) ) === state.page;
			el.classList.toggle( 'is-current', current );
			if ( current ) {
				el.setAttribute( 'aria-current', 'page' );
			} else {
				el.removeAttribute( 'aria-current' );
			}
		} );
	}

	// Called before something is taken off the screen: focus moves to the viewer instead of
	// dropping to the top of the page.
	function holdFocus( leaving ) {
		if ( leaving && leaving.contains( document.activeElement ) ) {
			container.focus( { preventScroll: true } );
		}
	}

	// Scrolls the thumbnail list only: scrollIntoView() would move the visitor's page too.
	function showCurrentThumb() {
		var current = $( '.flipset-thumb.is-current', thumbsPanel );
		if ( ! current || thumbsPanel.hidden ) {
			return;
		}
		viewer.thumbFollow = true;
		var box = thumbsPanel.getBoundingClientRect();
		var item = current.getBoundingClientRect();
		if ( item.top < box.top ) {
			thumbsPanel.scrollTop -= box.top - item.top + 8;
		} else if ( item.bottom > box.bottom ) {
			// A thumbnail taller than the list is shown from its top.
			thumbsPanel.scrollTop += Math.min( item.bottom - box.bottom + 8, item.top - box.top );
		}
	}

	function viewLabel() {
		var mode = preferredView();
		if ( mode === 'scroll' ) {
			return i18n.viewScroll || 'Continuous scroll';
		}
		if ( mode === 'spread' ) {
			return i18n.viewSpread || 'Two-page spread';
		}
		if ( mode === 'flip' ) {
			return i18n.viewFlip || '3D FlipBook';
		}
		return i18n.viewPage || 'Single page';
	}

	function updateViewButton() {
		if ( ! viewBtn ) {
			return;
		}
		var label = viewLabel();
		viewBtn.setAttribute( 'title', label );
		// Start with the words on the button (View Mode), so speech and voice control match the screen.
		var shown = viewBtn.querySelector( 'span' );
		viewBtn.setAttribute( 'aria-label', shown && shown.textContent.trim() ? shown.textContent.trim() + ': ' + label : label );
		viewBtn.classList.toggle( 'is-active', preferredView() !== 'page' );
	}

	function updateFindStatus() {
		if ( ! findStatus ) {
			return;
		}
		if ( ! state.query ) {
			findStatus.hidden = true;
			findStatus.textContent = '';
			return;
		}
		findStatus.hidden = false;
		if ( ! state.findHits.length ) {
			findStatus.textContent = i18n.findNone || 'No matches';
			return;
		}
		var tpl = i18n.findStatus || '%1$s of %2$s';
		findStatus.textContent = tpl
			.replace( '%1$s', String( state.findAt + 1 ) )
			.replace( '%2$s', String( state.findHits.length ) );
	}

	// The label printed on a page (iv, 12, A-3), or its number when the PDF has no labels.
	function labelFor( n ) {
		return state.labels && state.labels[ n - 1 ] ? state.labels[ n - 1 ] : String( n );
	}

	// What a reader typed into the page box: a printed label wins over a page number.
	function pageFromInput( text ) {
		var t = String( text ).trim();
		var i;
		if ( ! t ) {
			return state.page;
		}
		if ( state.labels ) {
			for ( i = 0; i < state.labels.length; i++ ) {
				if ( String( state.labels[ i ] ).toLowerCase() === t.toLowerCase() ) {
					return i + 1;
				}
			}
		}
		var n = parseInt( t, 10 );
		return isNaN( n ) ? state.page : n;
	}

	// Keep the PDF's own page labels when they say more than the page numbers do.
	function setPageLabels( raw ) {
		var useful = false;
		if ( Array.isArray( raw ) && raw.length === state.numPages ) {
			useful = raw.some( function ( l, i ) {
				return l && String( l ) !== String( i + 1 );
			} );
		}
		state.labels = useful ? raw.map( function ( l, i ) {
			return l ? String( l ) : String( i + 1 );
		} ) : null;
		if ( ! state.labels ) {
			return;
		}
		if ( pageInput ) {
			pageInput.type = 'text';
			pageInput.removeAttribute( 'min' );
			pageInput.removeAttribute( 'max' );
			pageInput.setAttribute( 'autocomplete', 'off' );
			pageInput.setAttribute( 'spellcheck', 'false' );
		}
		$$( '.flipset-thumb', thumbsPanel ).forEach( function ( btn ) {
			var n = Number( btn.getAttribute( 'data-page' ) );
			var text = $( '.flipset-thumb-label', btn );
			if ( text ) {
				text.textContent = labelFor( n );
			}
		} );
		updateToolbar();
	}

	function updateToolbar() {
		if ( pageInput ) {
			pageInput.value = labelFor( state.page );
			if ( ! state.labels ) {
				pageInput.max = String( state.numPages );
			}
		}
		viewer.updateScrubber();
		if ( pageCount ) {
			pageCount.textContent = String( state.numPages );
		}
		if ( prevBtn ) {
			prevBtn.disabled = state.page <= 1;
		}
		if ( nextBtn ) {
			nextBtn.disabled = state.page >= state.numPages;
		}
		if ( zoomLabel ) {
			if ( state.fitMode === 'page' ) {
				zoomLabel.textContent = i18n.fitPage || 'Fit';
			} else if ( state.fitMode === 'width' ) {
				zoomLabel.textContent = i18n.fitWidth || 'Width';
			} else {
				zoomLabel.textContent = Math.round( state.zoom * 100 ) + '%';
			}
		}
		if ( fitBtn ) {
			var widthMode = state.fitMode === 'width';
			// Label describes what clicking will switch TO, matching cycleFit():
			// from 'page' it goes to width, from anything else (including a
			// manual zoom left in fitMode 'none') it goes to page.
			var nextIsWidth = state.fitMode === 'page';
			fitBtn.classList.toggle( 'is-width', widthMode );
			fitBtn.setAttribute( 'title', nextIsWidth ? ( i18n.fitWidth || 'Fit width' ) : ( i18n.fitPage || 'Fit page' ) );
			fitBtn.setAttribute( 'aria-label', fitBtn.getAttribute( 'title' ) );
		}
		if ( pageLive ) {
			var tpl = i18n.pageStatus || 'Page %1$s of %2$s';
			var label = tpl.replace( '%1$s', labelFor( state.page ) ).replace( '%2$s', String( state.numPages ) );
			pageLive.textContent = label;
			container.setAttribute( 'aria-label', label );
		}
		// Each page image is named after its own page (a spread shows two).
		viewer.slots.forEach( function ( slot ) {
			slot.canvas.setAttribute( 'aria-label', viewer.pageImageLabel( slot.pageNum ) );
		} );
		updateViewButton();
		updateFindStatus();
		highlightCurrentThumb();
		viewer.renderTextView();
	}
}
