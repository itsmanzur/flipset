/**
 * Viewer: The side panel and the document outline.
 */
import { clearChildren } from '../utils.js';

/**
 * The side panel and the document outline.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupPanels( viewer ) {
	var container = viewer.container;
	var goToDest = viewer.goToDest;
	var i18n = viewer.i18n;
	var panelGroup = viewer.panelGroup;
	var renderCurrent = viewer.renderCurrent;
	var showCurrentThumb = viewer.showCurrentThumb;
	var side = viewer.side;
	var sideTitle = viewer.sideTitle;
	var state = viewer.state;
	var thumbsBtn = viewer.thumbsBtn;
	var thumbsPanel = viewer.thumbsPanel;
	var tocBtn = viewer.tocBtn;
	var tocPanel = viewer.tocPanel;
	viewer.closePanel = closePanel;
	viewer.fillOutline = fillOutline;
	viewer.revealPanelButton = revealPanelButton;
	viewer.togglePanel = togglePanel;

	function revealPanelButton( btn ) {
		if ( ! btn ) {
			return;
		}
		btn.hidden = false;
		if ( panelGroup ) {
			panelGroup.hidden = false;
		}
	}

	function closePanel() {
		if ( side.contains( document.activeElement ) ) {
			var toggle = side.getAttribute( 'data-mode' ) === 'toc' ? tocBtn : thumbsBtn;
			( toggle && toggle.offsetParent !== null ? toggle : container ).focus( { preventScroll: true } );
		}
		side.hidden = true;
		side.setAttribute( 'data-mode', '' );
		container.classList.remove( 'has-side' );
		tocPanel.hidden = true;
		thumbsPanel.hidden = true;
		if ( tocBtn ) {
			tocBtn.setAttribute( 'aria-expanded', 'false' );
		}
		if ( thumbsBtn ) {
			thumbsBtn.setAttribute( 'aria-expanded', 'false' );
		}
		if ( state.pdf ) {
			renderCurrent();
		}
	}

	function openPanel( mode ) {
		side.hidden = false;
		side.setAttribute( 'data-mode', mode );
		container.classList.add( 'has-side' );
		tocPanel.hidden = mode !== 'toc';
		thumbsPanel.hidden = mode !== 'thumbs';
		sideTitle.textContent = mode === 'toc'
			? ( i18n.toc || 'Table of contents' )
			: ( i18n.thumbs || 'Page thumbnails' );
		if ( tocBtn ) {
			tocBtn.setAttribute( 'aria-expanded', mode === 'toc' ? 'true' : 'false' );
		}
		if ( thumbsBtn ) {
			thumbsBtn.setAttribute( 'aria-expanded', mode === 'thumbs' ? 'true' : 'false' );
		}
		if ( mode === 'thumbs' ) {
			showCurrentThumb();
		}
		if ( state.pdf ) {
			renderCurrent();
		}
	}

	function togglePanel( mode ) {
		if ( ! side.hidden && side.getAttribute( 'data-mode' ) === mode ) {
			closePanel();
		} else {
			openPanel( mode );
		}
	}

	function addOutlineItem( item, depth ) {
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'flipset-toc-item';
		btn.setAttribute( 'data-depth', String( depth ) );
		btn.textContent = item.title || '';
		btn.addEventListener( 'click', function () {
			goToDest( item.dest );
		} );
		tocPanel.appendChild( btn );
	}

	function fillOutline( items ) {
		clearChildren( tocPanel );
		( items || [] ).forEach( function ( item ) {
			addOutlineItem( item, 0 );
			if ( item.items && item.items.length ) {
				item.items.forEach( function ( child ) {
					addOutlineItem( child, 1 );
				} );
			}
		} );
	}
}
