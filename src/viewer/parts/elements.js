/**
 * Viewer: The viewer's own elements (pages, side panel, text view), its state and the toolbar buttons.
 */
import { VIEW_MODES } from '../config.js';
import { $ } from '../utils.js';

/**
 * The viewer's own elements (pages, side panel, text view), its state and the toolbar buttons.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupElements( viewer ) {
	var container = viewer.container;
	var toolbar = viewer.toolbar;
	var i18n = viewer.i18n;

	viewer.passwordForm = null;
	viewer.passwordInput = null;
	viewer.passwordError = null;
	viewer.passwordUpdate = null;

	var pagesEl = document.createElement( 'div' );
	viewer.pagesEl = pagesEl;
	pagesEl.className = 'flipset-pages is-page';

	pagesEl.addEventListener( 'click', function ( e ) {
		if ( viewer.viewMode() !== 'flip' || viewer.isNarrow() || viewer.flipBusy ) {
			return;
		}
		if ( e.target && e.target.closest && ( e.target.closest( 'a' ) || e.target.closest( 'button' ) || e.target.closest( '.flipset-text-layer' ) ) ) {
			var sel = window.getSelection();
			if ( sel && sel.toString && sel.toString().trim().length > 0 ) {
				return;
			}
		}
		var rect = pagesEl.getBoundingClientRect();
		var clickX = e.clientX - rect.left;
		if ( clickX >= rect.width * 0.45 && clickX <= rect.width * 0.55 ) {
			return;
		}
		// A right-to-left book goes on to the left.
		var forward = ( clickX > rect.width / 2 ) !== state.rtl;
		if ( forward && state.page < state.numPages ) {
			viewer.nextPage();
		} else if ( ! forward && state.page > 1 ) {
			viewer.prevPage();
		}
	} );

	container.appendChild( pagesEl );

	// Back after following a link inside the PDF (see followLink).
	var backBtn = document.createElement( 'button' );
	viewer.backBtn = backBtn;
	backBtn.type = 'button';
	backBtn.className = 'flipset-jump-back';
	backBtn.hidden = true;
	backBtn.setAttribute( 'aria-keyshortcuts', 'Alt+ArrowLeft' );
	backBtn.addEventListener( 'click', function () {
		viewer.goBackFromJump();
	} );
	container.appendChild( backBtn );

	// Text view: the page's words as HTML in reading order (from the PDF's tags when it has them),
	// for screen readers, for zooming text that reflows, and for phones.
	var textViewBtn = toolbar ? $( '.flipset-textview', toolbar ) : null;
	viewer.textViewBtn = textViewBtn;
	var textPanel = document.createElement( 'div' );
	viewer.textPanel = textPanel;
	textPanel.className = 'flipset-textview-panel';
	textPanel.hidden = true;
	textPanel.tabIndex = 0;
	textPanel.setAttribute( 'role', 'region' );
	textPanel.setAttribute( 'aria-label', i18n.textViewRegion || 'Text view' );
	container.appendChild( textPanel );

	// While a selection is dragged, every page's end marker covers its page (see renderTextLayer).
	pagesEl.addEventListener( 'pointerdown', function ( e ) {
		if ( e.button === 0 && e.target && e.target.closest && e.target.closest( '.flipset-text-layer' ) ) {
			container.classList.add( 'is-selecting' );
		}
	} );
	var endSelecting = function () {
		container.classList.remove( 'is-selecting' );
	};
	document.addEventListener( 'pointerup', endSelecting );
	document.addEventListener( 'pointercancel', endSelecting );

	// Copy plain words: PDF ligatures (fi, fl), soft hyphens and stray NUL characters are fixed.
	var LIGATURES = { '\ufb00': 'ff', '\ufb01': 'fi', '\ufb02': 'fl', '\ufb03': 'ffi', '\ufb04': 'ffl', '\ufb05': 'st', '\ufb06': 'st' };
	container.addEventListener( 'copy', function ( e ) {
		var sel = window.getSelection ? window.getSelection() : null;
		if ( ! sel || sel.isCollapsed || ! e.clipboardData || ! pagesEl.contains( sel.anchorNode ) ) {
			return;
		}
		var text = sel.toString()
			.replace( /[\u0000\u00ad]/g, '' )
			.replace( /[\ufb00-\ufb06]/g, function ( ch ) {
				return LIGATURES[ ch ];
			} )
			.replace( /[ \t]+\n/g, '\n' )
			.replace( /\n{3,}/g, '\n\n' );
		if ( ! text ) {
			return;
		}
		e.clipboardData.setData( 'text/plain', text );
		e.preventDefault();
	} );

	var side = document.createElement( 'aside' );
	viewer.side = side;
	side.className = 'flipset-side';
	side.hidden = true;
	side.setAttribute( 'data-mode', '' );

	var sideHead = document.createElement( 'div' );
	sideHead.className = 'flipset-side-head';
	var sideTitle = document.createElement( 'span' );
	viewer.sideTitle = sideTitle;
	sideTitle.className = 'flipset-side-title';
	var sideClose = document.createElement( 'button' );
	viewer.sideClose = sideClose;
	sideClose.type = 'button';
	sideClose.className = 'flipset-side-close';
	sideClose.setAttribute( 'aria-label', i18n.closePanel || 'Close panel' );
	sideClose.textContent = '\u00d7';
	sideHead.appendChild( sideTitle );
	sideHead.appendChild( sideClose );

	var tocPanel = document.createElement( 'div' );
	viewer.tocPanel = tocPanel;
	tocPanel.className = 'flipset-toc-panel';
	tocPanel.setAttribute( 'role', 'navigation' );
	tocPanel.setAttribute( 'aria-label', i18n.outlineNav || 'Document outline' );
	tocPanel.hidden = true;

	var thumbsPanel = document.createElement( 'div' );
	viewer.thumbsPanel = thumbsPanel;
	thumbsPanel.className = 'flipset-thumbs-panel';
	thumbsPanel.setAttribute( 'role', 'navigation' );
	thumbsPanel.setAttribute( 'aria-label', i18n.thumbsNav || i18n.thumbs || 'Page thumbnails' );
	thumbsPanel.hidden = true;

	side.appendChild( sideHead );
	side.appendChild( tocPanel );
	side.appendChild( thumbsPanel );
	container.appendChild( side );

	var initialView = container.getAttribute( 'data-view' ) || 'page';
	if ( VIEW_MODES.indexOf( initialView ) === -1 ) {
		initialView = 'page';
	}

	var state = {
		pdf: null,
		page: 1,
		numPages: 1,
		zoom: 1,
		fitMode: 'page',
		rotation: 0,
		textCache: {},
		query: '',
		findHits: [],
		findAt: 0,
		findQuery: '',
		thumbCache: {},
		thumbPromise: {},
		labels: null, // The PDF's own page labels (i, ii, 1, A-1), or null when it has none worth showing.
		rtl: false, // A right-to-left book: first page on the right, turns go from left to right.
		viewMode: initialView,
		tool: 'select',
		presentation: false,
		autoflip: false, // The slideshow is playing.
		textView: false, // The page is shown as text (see setTextView).
		slotSize: null,
	};
	viewer.state = state;

	viewer.slots = [];
	viewer.flipBusy = false;
	viewer.flipStage = null;
	viewer.flipRaf = 0;
	viewer.flipTimers = [];
	viewer.pageObserver = null;
	viewer.thumbObserver = null;
	// True while the thumbnail list keeps the current page in view; a hand on the list ends it.
	viewer.thumbFollow = false;
	[ 'wheel', 'pointerdown', 'touchstart', 'keydown' ].forEach( function ( type ) {
		thumbsPanel.addEventListener( type, function () {
			viewer.thumbFollow = false;
		}, { passive: true } );
	} );
	viewer.persistTimer = null;

	var panelGroup = toolbar ? $( '.flipset-panel-group', toolbar ) : null;
	viewer.panelGroup = panelGroup;
	var tocBtn = toolbar ? $( '.flipset-toc', toolbar ) : null;
	viewer.tocBtn = tocBtn;
	var thumbsBtn = toolbar ? $( '.flipset-thumbs', toolbar ) : null;
	viewer.thumbsBtn = thumbsBtn;
	if ( container.id ) {
		tocPanel.id = container.id + '-toc';
		thumbsPanel.id = container.id + '-thumbs';
		if ( tocBtn ) {
			tocBtn.setAttribute( 'aria-controls', tocPanel.id );
		}
		if ( thumbsBtn ) {
			thumbsBtn.setAttribute( 'aria-controls', thumbsPanel.id );
		}
	}
	var themeToggleBtn = toolbar ? $( '.flipset-theme-toggle', toolbar ) : null;
	viewer.themeToggleBtn = themeToggleBtn;
	var shareBtn = toolbar ? $( '.flipset-share-btn', toolbar ) : null;
	viewer.shareBtn = shareBtn;
	var shortcutsBtn = toolbar ? $( '.flipset-shortcuts-btn', toolbar ) : null;
	viewer.shortcutsBtn = shortcutsBtn;
	var prevBtn = toolbar ? $( '.flipset-prev', toolbar ) : null;
	viewer.prevBtn = prevBtn;
	var nextBtn = toolbar ? $( '.flipset-next', toolbar ) : null;
	viewer.nextBtn = nextBtn;
	var pageInput = toolbar ? $( '.flipset-page-input', toolbar ) : null;
	viewer.pageInput = pageInput;
	var pageCount = toolbar ? $( '.flipset-page-count', toolbar ) : null;
	viewer.pageCount = pageCount;
	var zoomInBtn = toolbar ? $( '.flipset-zoom-in', toolbar ) : null;
	viewer.zoomInBtn = zoomInBtn;
	var zoomOutBtn = toolbar ? $( '.flipset-zoom-out', toolbar ) : null;
	viewer.zoomOutBtn = zoomOutBtn;
	var zoomLabel = toolbar ? $( '.flipset-zoom-label', toolbar ) : null;
	viewer.zoomLabel = zoomLabel;
	var fitBtn = toolbar ? $( '.flipset-fit', toolbar ) : null;
	viewer.fitBtn = fitBtn;
	var downloadBtn = toolbar ? $( '.flipset-download', toolbar ) : null;
	viewer.downloadBtn = downloadBtn;
	var rotateBtn = toolbar ? $( '.flipset-rotate', toolbar ) : null;
	viewer.rotateBtn = rotateBtn;
	var viewBtn = toolbar ? $( '.flipset-view', toolbar ) : null;
	viewer.viewBtn = viewBtn;
	var panBtn = toolbar ? $( '.flipset-pan', toolbar ) : null;
	viewer.panBtn = panBtn;
	var printBtn = toolbar ? $( '.flipset-print', toolbar ) : null;
	viewer.printBtn = printBtn;
	var presentBtn = toolbar ? $( '.flipset-present', toolbar ) : null;
	viewer.presentBtn = presentBtn;
	var autoflipBtn = toolbar ? $( '.flipset-autoflip', toolbar ) : null;
	viewer.autoflipBtn = autoflipBtn;
	var fsBtn = toolbar ? $( '.flipset-fs', toolbar ) : null;
	viewer.fsBtn = fsBtn;
	var moreBtn = toolbar ? $( '.flipset-more', toolbar ) : null;
	viewer.moreBtn = moreBtn;
	var findInput = toolbar ? $( '.flipset-find-input', toolbar ) : null;
	viewer.findInput = findInput;
	var findPrev = toolbar ? $( '.flipset-find-prev', toolbar ) : null;
	viewer.findPrev = findPrev;
	var findNext = toolbar ? $( '.flipset-find-next', toolbar ) : null;
	viewer.findNext = findNext;
	var findStatus = toolbar ? $( '.flipset-find-status', toolbar ) : null;
	viewer.findStatus = findStatus;
	var pageLive = toolbar ? $( '.flipset-page-live', toolbar ) : null;
	viewer.pageLive = pageLive;
	var shell = container.closest ? container.closest( '.flipset-shell' ) : container.parentNode;
	viewer.shell = shell;

	var shortcutsModal = shell ? $( '.flipset-shortcuts-modal', shell ) : null;
	viewer.shortcutsModal = shortcutsModal;
	var shareModal = shell ? $( '.flipset-share-modal', shell ) : null;
	viewer.shareModal = shareModal;
	var shareInput = shareModal ? $( '.flipset-share-input', shareModal ) : null;
	viewer.shareInput = shareInput;
	var shareCopyBtn = shareModal ? $( '.flipset-share-copy', shareModal ) : null;
	viewer.shareCopyBtn = shareCopyBtn;
	var sharePageCheck = shareModal ? $( '.flipset-share-page-check', shareModal ) : null;
	viewer.sharePageCheck = sharePageCheck;
	var shareCurrPage = shareModal ? $( '.flipset-share-curr-page', shareModal ) : null;
	viewer.shareCurrPage = shareCurrPage;
}
