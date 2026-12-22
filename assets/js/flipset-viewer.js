/**
 * Flipset front-end viewer.
 *
 * Canvas + text layer + annotation layer, with page / scroll / spread
 * layouts. Kept dependency-free so visitors only download this plus the
 * bundled pdf.min.js.
 */
( function () {
	'use strict';

	// Flipset's own PDF.js. It is an ES module loaded on demand by
	// flipset-pdfjs-loader.js; set once the first document starts loading.
	var pdfjs = null;

	function loadPdfjs() {
		var flipset = window.Flipset;
		if ( ! flipset || typeof flipset.loadPdfjs !== 'function' ) {
			var error = new Error( 'Flipset: the PDF.js loader is missing' );
			error.name = 'FlipsetUnsupportedBrowser';
			return Promise.reject( error );
		}
		return flipset.loadPdfjs().then( function ( lib ) {
			pdfjs = lib;
			return lib;
		} );
	}

	var config = window.FlipsetConfig || {};
	var VIEW_MODES = [ 'page', 'scroll', 'spread', 'flip' ];

	function $( sel, root ) {
		return ( root || document ).querySelector( sel );
	}

	/**
	 * Phones and tablets, which have far less memory for canvases than a desktop.
	 * iPadOS reports itself as a Mac, so a Mac with a touch screen counts too.
	 *
	 * @return {boolean} Whether to use the smaller canvas budget.
	 */
	function isLowMemoryDevice() {
		var nav = window.navigator || {};
		var ua = nav.userAgent || '';
		return /Android|iPhone|iPad|iPod/i.test( ua ) || ( /Macintosh/.test( ua ) && nav.maxTouchPoints > 1 );
	}

	/*
	 * Flip animation quality, shared by every viewer on the page:
	 * 3 = 16 bending strips, 2 = 8 strips, 1 = one rigid leaf animated by the browser
	 * (Web Animations, no per-frame script). A phone with little memory starts at 2.
	 * After each flip the frame times are checked and a slow device steps down one
	 * level; the level is kept for the browser session.
	 */
	var FLIP_TIER_KEY = 'flipset-flip-tier';
	var flipTierValue = null;

	function flipTier() {
		if ( flipTierValue !== null ) {
			return flipTierValue;
		}
		var stored = NaN;
		try {
			stored = parseInt( window.sessionStorage.getItem( FLIP_TIER_KEY ), 10 );
		} catch ( err ) {
			// Storage blocked: measure again in this page.
		}
		if ( stored >= 1 && stored <= 3 ) {
			flipTierValue = stored;
		} else {
			var nav = window.navigator || {};
			var weak = ( nav.deviceMemory && nav.deviceMemory <= 2 ) ||
				( isLowMemoryDevice() && nav.hardwareConcurrency && nav.hardwareConcurrency <= 4 );
			flipTierValue = weak ? 2 : 3;
		}
		return flipTierValue;
	}

	/**
	 * Step the flip down one level when the last flip dropped frames.
	 *
	 * @param {number[]} frames Milliseconds between animation frames of one flip.
	 */
	function noteFlipFrames( frames ) {
		if ( flipTier() <= 1 ) {
			return;
		}
		// The first frames include building the strips, so they are left out.
		var steady = frames.slice( 2 ).sort( function ( a, b ) {
			return a - b;
		} );
		if ( steady.length < 4 ) {
			return; // Too few frames to judge.
		}
		// Frames hundreds of milliseconds apart mean the browser is throttling a tab or
		// window that is out of sight, not that the device is slow: ignore such a flip.
		if ( steady[ Math.floor( steady.length / 2 ) ] > 150 ) {
			return;
		}
		var p75 = steady[ Math.floor( steady.length * 0.75 ) ];
		if ( p75 <= 25 ) {
			return; // About 40 frames a second or better.
		}
		flipTierValue -= 1;
		try {
			window.sessionStorage.setItem( FLIP_TIER_KEY, String( flipTierValue ) );
		} catch ( err ) {
			// Storage blocked: keep the level for this page only.
		}
	}

	function $$( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	}

	function clamp( n, min, max ) {
		return Math.min( max, Math.max( min, n ) );
	}

	function passwordReasonIncorrect() {
		var responses = pdfjs.PasswordResponses;
		return ( responses && responses.INCORRECT_PASSWORD ) || 2;
	}

	function touchDistance( a, b ) {
		var dx = a.clientX - b.clientX;
		var dy = a.clientY - b.clientY;
		return Math.sqrt( dx * dx + dy * dy );
	}

	function countNeedle( text, needle ) {
		if ( ! needle ) {
			return 0;
		}
		var hay = ( text || '' ).toLowerCase();
		var n = needle.toLowerCase();
		var count = 0;
		var from = 0;
		var at;
		while ( ( at = hay.indexOf( n, from ) ) !== -1 ) {
			count += 1;
			from = at + n.length;
		}
		return count;
	}

	function clearChildren( el ) {
		if ( ! el ) {
			return;
		}
		if ( typeof el.replaceChildren === 'function' ) {
			el.replaceChildren();
		} else {
			while ( el.firstChild ) {
				el.removeChild( el.firstChild );
			}
		}
	}

	function setChildren( el, child ) {
		if ( ! el ) {
			return;
		}
		clearChildren( el );
		if ( child ) {
			el.appendChild( child );
		}
	}

	function renderTextLayer( page, viewport, layerEl ) {
		clearChildren( layerEl );
		layerEl.style.setProperty( '--scale-factor', String( viewport.scale ) );
		layerEl.style.width = viewport.width + 'px';
		layerEl.style.height = viewport.height + 'px';

		// PDF.js's own trick: an unselectable block after the text. While a selection is being
		// dragged it covers the whole layer, so the pointer over empty space ends the selection at
		// the end of this page's text instead of jumping back to its start.
		var addEnd = function () {
			var end = document.createElement( 'div' );
			end.className = 'endOfContent';
			layerEl.appendChild( end );
		};

		if ( typeof pdfjs.TextLayer === 'function' && page.streamTextContent ) {
			var layer = new pdfjs.TextLayer( {
				textContentSource: page.streamTextContent(),
				container: layerEl,
				viewport: viewport,
			} );
			return Promise.resolve( layer.render() ).then( addEnd ).catch( function () {
				return undefined;
			} );
		}

		if ( typeof pdfjs.renderTextLayer !== 'function' ) {
			return Promise.resolve();
		}

		return page.getTextContent().then( function ( textContent ) {
			var task = pdfjs.renderTextLayer( {
				textContent: textContent,
				textContentSource: textContent,
				container: layerEl,
				viewport: viewport,
			} );
			return Promise.resolve( task && task.promise ? task.promise : task ).then( addEnd );
		} ).catch( function () {
			return undefined;
		} );
	}

	
	var flipAudioCtx = null;
	function playPageTurnSound() {
		try {
			var AC = window.AudioContext || window.webkitAudioContext;
			if ( ! AC ) {
				return;
			}
			if ( ! flipAudioCtx ) {
				flipAudioCtx = new AC();
			}
			if ( flipAudioCtx.state === 'suspended' ) {
				flipAudioCtx.resume();
			}
			var bufferSize = Math.floor( flipAudioCtx.sampleRate * 0.15 );
			var buffer = flipAudioCtx.createBuffer( 1, bufferSize, flipAudioCtx.sampleRate );
			var data = buffer.getChannelData( 0 );
			for ( var i = 0; i < bufferSize; i++ ) {
				data[ i ] = ( Math.random() * 2 - 1 ) * Math.exp( -i / ( bufferSize * 0.4 ) );
			}
			var noise = flipAudioCtx.createBufferSource();
			noise.buffer = buffer;

			var filter = flipAudioCtx.createBiquadFilter();
			filter.type = 'bandpass';
			filter.frequency.setValueAtTime( 1200, flipAudioCtx.currentTime );
			filter.frequency.exponentialRampToValueAtTime( 3200, flipAudioCtx.currentTime + 0.12 );
			filter.Q.value = 2.2;

			var gain = flipAudioCtx.createGain();
			gain.gain.setValueAtTime( 0.09, flipAudioCtx.currentTime );
			gain.gain.exponentialRampToValueAtTime( 0.001, flipAudioCtx.currentTime + 0.15 );

			noise.connect( filter );
			filter.connect( gain );
			gain.connect( flipAudioCtx.destination );

			noise.start();
			noise.stop( flipAudioCtx.currentTime + 0.15 );
		} catch ( e ) {
			// AudioContext fallback
		}
	}

	function bindViewer( container, toolbar ) {
		if ( container.getAttribute( 'data-flipset-bound' ) === '1' ) {
			return;
		}

		var fileUrl = container.getAttribute( 'data-file' );
		if ( ! fileUrl ) {
			return;
		}
		var activeTask = null; // PDF.js loading task, so destroy() can free the document.
		container.setAttribute( 'data-flipset-bound', '1' );

		var i18n = config.i18n || {};
		var status = document.createElement( 'div' );
		status.className = 'flipset-status';
		status.setAttribute( 'role', 'status' );
		status.setAttribute( 'aria-live', 'polite' );
		status.textContent = i18n.loading || 'Loading document…';
		container.appendChild( status );

		// While the file arrives: the outline of a page and a progress bar. The status element above
		// stays the one thing a screen reader is told; the loader is what everyone else looks at.
		var loader = null;

		function buildLoader() {
			var wrap = document.createElement( 'div' );
			wrap.className = 'flipset-loader';
			var sheet = document.createElement( 'div' );
			sheet.className = 'flipset-skeleton';
			sheet.setAttribute( 'aria-hidden', 'true' );
			[ 'is-title', '', '', 'is-block', '', 'is-short' ].forEach( function ( kind ) {
				var line = document.createElement( 'span' );
				line.className = 'flipset-skeleton-line' + ( kind ? ' ' + kind : '' );
				sheet.appendChild( line );
			} );
			var bar = document.createElement( 'div' );
			bar.className = 'flipset-progress';
			bar.setAttribute( 'role', 'progressbar' );
			bar.setAttribute( 'aria-label', i18n.loading || 'Loading document…' );
			bar.setAttribute( 'aria-valuemin', '0' );
			bar.setAttribute( 'aria-valuemax', '100' );
			var fill = document.createElement( 'span' );
			fill.className = 'flipset-progress-fill';
			bar.appendChild( fill );
			var text = document.createElement( 'div' );
			text.className = 'flipset-progress-text';
			text.setAttribute( 'aria-hidden', 'true' );
			wrap.appendChild( sheet );
			wrap.appendChild( bar );
			wrap.appendChild( text );
			return { wrap: wrap, bar: bar, fill: fill, text: text, percent: 0 };
		}

		function showLoader() {
			if ( ! loader ) {
				loader = buildLoader();
			}
			loader.percent = 0;
			loader.bar.classList.add( 'is-indeterminate' );
			loader.bar.removeAttribute( 'aria-valuenow' );
			loader.fill.style.width = '';
			loader.text.textContent = i18n.loading || 'Loading document…';
			loader.wrap.hidden = false;
			container.appendChild( loader.wrap );
			status.classList.add( 'is-quiet' );
			status.hidden = false;
		}

		function hideLoader() {
			status.classList.remove( 'is-quiet' );
			if ( loader && loader.wrap.parentNode ) {
				loader.wrap.parentNode.removeChild( loader.wrap );
			}
		}

		function formatBytes( bytes ) {
			var mb = bytes >= 1048576;
			var value = bytes / ( mb ? 1048576 : 1024 );
			return value.toLocaleString( undefined, { maximumFractionDigits: mb ? 1 : 0 } ) + ( mb ? ' MB' : ' KB' );
		}

		// What PDF.js reports: bytes so far and, when the server says, the size of the file.
		function setProgress( loaded, total ) {
			if ( ! loader || ! loader.wrap.parentNode || ! ( loaded > 0 ) ) {
				return;
			}
			if ( ! ( total > 0 ) ) {
				loader.text.textContent = formatBytes( loaded );
				return;
			}
			// Range requests can report out of order: the bar never goes backwards.
			loader.percent = Math.max( loader.percent, Math.min( 99, Math.round( ( loaded / total ) * 100 ) ) );
			loader.bar.classList.remove( 'is-indeterminate' );
			loader.bar.setAttribute( 'aria-valuenow', String( loader.percent ) );
			loader.fill.style.width = loader.percent + '%';
			var label = ( i18n.loadingPct || 'Loading %s…' ).replace( '%s', loader.percent + '%' );
			var amounts = ( i18n.loadedOf || '%1$s of %2$s' ).replace( '%1$s', formatBytes( Math.min( loaded, total ) ) ).replace( '%2$s', formatBytes( total ) );
			loader.text.textContent = label + ' · ' + amounts;
		}

		var passwordForm = null;
		var passwordInput = null;
		var passwordError = null;
		var passwordUpdate = null;

		var pagesEl = document.createElement( 'div' );
		pagesEl.className = 'flipset-pages is-page';

		pagesEl.addEventListener( 'click', function ( e ) {
			if ( viewMode() !== 'flip' || isNarrow() || flipBusy ) {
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
			if ( clickX > rect.width * 0.55 ) {
				if ( state.page < state.numPages ) {
					nextPage();
				}
			} else if ( clickX < rect.width * 0.45 ) {
				if ( state.page > 1 ) {
					prevPage();
				}
			}
		} );

		container.appendChild( pagesEl );

		// Back after following a link inside the PDF (see followLink).
		var backBtn = document.createElement( 'button' );
		backBtn.type = 'button';
		backBtn.className = 'flipset-jump-back';
		backBtn.hidden = true;
		backBtn.setAttribute( 'aria-keyshortcuts', 'Alt+ArrowLeft' );
		backBtn.addEventListener( 'click', function () {
			goBackFromJump();
		} );
		container.appendChild( backBtn );

		// Text view: the page's words as HTML in reading order (from the PDF's tags when it has them),
		// for screen readers, for zooming text that reflows, and for phones.
		var textViewBtn = toolbar ? $( '.flipset-textview', toolbar ) : null;
		var textPanel = document.createElement( 'div' );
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
		side.className = 'flipset-side';
		side.hidden = true;
		side.setAttribute( 'data-mode', '' );

		var sideHead = document.createElement( 'div' );
		sideHead.className = 'flipset-side-head';
		var sideTitle = document.createElement( 'span' );
		sideTitle.className = 'flipset-side-title';
		var sideClose = document.createElement( 'button' );
		sideClose.type = 'button';
		sideClose.className = 'flipset-side-close';
		sideClose.setAttribute( 'aria-label', i18n.closePanel || 'Close panel' );
		sideClose.textContent = '\u00d7';
		sideHead.appendChild( sideTitle );
		sideHead.appendChild( sideClose );

		var tocPanel = document.createElement( 'div' );
		tocPanel.className = 'flipset-toc-panel';
		tocPanel.setAttribute( 'role', 'navigation' );
		tocPanel.setAttribute( 'aria-label', i18n.outlineNav || 'Document outline' );
		tocPanel.hidden = true;

		var thumbsPanel = document.createElement( 'div' );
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

		var slots = [];
		var flipBusy = false;
		var flipStage = null;
		var flipRaf = 0;
		var flipTimers = [];
		var pageObserver = null;
		var thumbObserver = null;
		// True while the thumbnail list keeps the current page in view; a hand on the list ends it.
		var thumbFollow = false;
		[ 'wheel', 'pointerdown', 'touchstart', 'keydown' ].forEach( function ( type ) {
			thumbsPanel.addEventListener( type, function () {
				thumbFollow = false;
			}, { passive: true } );
		} );
		var persistTimer = null;

		var panelGroup = toolbar ? $( '.flipset-panel-group', toolbar ) : null;
		var tocBtn = toolbar ? $( '.flipset-toc', toolbar ) : null;
		var thumbsBtn = toolbar ? $( '.flipset-thumbs', toolbar ) : null;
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
		var shareBtn = toolbar ? $( '.flipset-share-btn', toolbar ) : null;
		var shortcutsBtn = toolbar ? $( '.flipset-shortcuts-btn', toolbar ) : null;
		var prevBtn = toolbar ? $( '.flipset-prev', toolbar ) : null;
		var nextBtn = toolbar ? $( '.flipset-next', toolbar ) : null;
		var pageInput = toolbar ? $( '.flipset-page-input', toolbar ) : null;
		var pageCount = toolbar ? $( '.flipset-page-count', toolbar ) : null;
		var zoomInBtn = toolbar ? $( '.flipset-zoom-in', toolbar ) : null;
		var zoomOutBtn = toolbar ? $( '.flipset-zoom-out', toolbar ) : null;
		var zoomLabel = toolbar ? $( '.flipset-zoom-label', toolbar ) : null;
		var fitBtn = toolbar ? $( '.flipset-fit', toolbar ) : null;
		var downloadBtn = toolbar ? $( '.flipset-download', toolbar ) : null;
		var rotateBtn = toolbar ? $( '.flipset-rotate', toolbar ) : null;
		var viewBtn = toolbar ? $( '.flipset-view', toolbar ) : null;
		var panBtn = toolbar ? $( '.flipset-pan', toolbar ) : null;
		var printBtn = toolbar ? $( '.flipset-print', toolbar ) : null;
		var presentBtn = toolbar ? $( '.flipset-present', toolbar ) : null;
		var autoflipBtn = toolbar ? $( '.flipset-autoflip', toolbar ) : null;
		var fsBtn = toolbar ? $( '.flipset-fs', toolbar ) : null;
		var moreBtn = toolbar ? $( '.flipset-more', toolbar ) : null;
		var findInput = toolbar ? $( '.flipset-find-input', toolbar ) : null;
		var findPrev = toolbar ? $( '.flipset-find-prev', toolbar ) : null;
		var findNext = toolbar ? $( '.flipset-find-next', toolbar ) : null;
		var findStatus = toolbar ? $( '.flipset-find-status', toolbar ) : null;
		var pageLive = toolbar ? $( '.flipset-page-live', toolbar ) : null;
		var shell = container.closest ? container.closest( '.flipset-shell' ) : container.parentNode;

		var shortcutsModal = shell ? $( '.flipset-shortcuts-modal', shell ) : null;
		var shareModal = shell ? $( '.flipset-share-modal', shell ) : null;
		var shareInput = shareModal ? $( '.flipset-share-input', shareModal ) : null;
		var shareCopyBtn = shareModal ? $( '.flipset-share-copy', shareModal ) : null;
		var sharePageCheck = shareModal ? $( '.flipset-share-page-check', shareModal ) : null;
		var shareCurrPage = shareModal ? $( '.flipset-share-curr-page', shareModal ) : null;

		var THEMES = [ 'light', 'dark', 'sepia', 'contrast' ];
		// 'auto' is not a theme of its own: the stylesheet follows the visitor's light or dark preference.
		var SKINS = THEMES.concat( 'auto' );
		// Written only when the visitor picks a theme, so an embed's own theme holds until then.
		var THEME_KEY = 'flipset_theme_choice';
		var currentTheme = ( function () {
			try {
				var saved = window.localStorage.getItem( THEME_KEY );
				if ( saved && THEMES.indexOf( saved ) !== -1 ) {
					return saved;
				}
			} catch ( e ) {}
			return container.getAttribute( 'data-theme' ) || 'light';
		} )();

		function applyTheme( t ) {
			if ( ! shell || SKINS.indexOf( t ) === -1 ) {
				return;
			}
			SKINS.forEach( function ( name ) {
				shell.classList.remove( 'flipset-theme-' + name );
			} );
			shell.classList.add( 'flipset-theme-' + t );
			currentTheme = t;
		}
		applyTheme( currentTheme );

		function cycleTheme() {
			var shown = currentTheme;
			if ( 'auto' === shown ) {
				shown = window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light';
			}
			applyTheme( THEMES[ ( THEMES.indexOf( shown ) + 1 ) % THEMES.length ] );
			try {
				window.localStorage.setItem( THEME_KEY, currentTheme );
			} catch ( e ) {}
		}

		var modalOpener = null;

		function openModal( modal ) {
			if ( ! modal ) {
				return;
			}
			modalOpener = document.activeElement;
			modal.hidden = false;
			var closeBtn = $( '.flipset-modal-close', modal );
			if ( closeBtn ) {
				closeBtn.focus();
			}
		}

		function closeModal( modal ) {
			if ( ! modal || modal.hidden ) {
				return;
			}
			var hadFocus = modal.contains( document.activeElement );
			modal.hidden = true;
			// Give focus back to where it came from, so keyboard users do not start over at the top.
			// The "More tools" menu closes when an item is picked, so its button stands in for the item.
			if ( ! hadFocus ) {
				return;
			}
			var back = modalOpener;
			if ( ! back || ! document.contains( back ) || back.offsetParent === null ) {
				back = moreBtn && moreBtn.offsetParent !== null ? moreBtn : container;
			}
			if ( back && typeof back.focus === 'function' ) {
				back.focus();
			}
			modalOpener = null;
		}

		// Keys inside an open dialog: Tab stays in it, Esc closes it. The dialog sits next to the
		// viewer rather than inside it, so the viewer's own key handler never sees these.
		function trapModalTab( modal ) {
			if ( ! modal ) {
				return;
			}
			modal.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Escape' || ( e.key === '?' && modal === shortcutsModal && e.target.tagName !== 'INPUT' ) ) {
					e.preventDefault();
					e.stopPropagation();
					closeModal( modal );
					return;
				}
				if ( e.key !== 'Tab' ) {
					return;
				}
				var items = $$( 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])', modal ).filter( function ( el ) {
					return ! el.disabled && el.offsetParent !== null;
				} );
				if ( ! items.length ) {
					return;
				}
				var first = items[ 0 ];
				var last = items[ items.length - 1 ];
				if ( e.shiftKey && document.activeElement === first ) {
					e.preventDefault();
					last.focus();
				} else if ( ! e.shiftKey && document.activeElement === last ) {
					e.preventDefault();
					first.focus();
				} else if ( ! modal.contains( document.activeElement ) ) {
					e.preventDefault();
					first.focus();
				}
			} );
		}

		function closeAllModals() {
			closeModal( shortcutsModal );
			closeModal( shareModal );
		}

		function getShareUrl() {
			var base = window.location.origin + window.location.pathname + window.location.search;
			var incPage = sharePageCheck ? sharePageCheck.checked : true;
			return incPage ? base + '#page=' + state.page : base;
		}

		function updateShareModal() {
			if ( ! shareModal ) {
				return;
			}
			if ( shareCurrPage ) {
				shareCurrPage.textContent = String( state.page );
			}
			var url = getShareUrl();
			if ( shareInput ) {
				shareInput.value = url;
			}
			var encoded = encodeURIComponent( url );
			var docTitle = encodeURIComponent( document.title || 'PDF Document' );
			var xBtn = $( '.flipset-share-x', shareModal );
			var fbBtn = $( '.flipset-share-fb', shareModal );
			var liBtn = $( '.flipset-share-linkedin', shareModal );
			var waBtn = $( '.flipset-share-wa', shareModal );
			var emBtn = $( '.flipset-share-email', shareModal );
			if ( xBtn ) {
				xBtn.href = 'https://twitter.com/intent/tweet?url=' + encoded + '&text=' + docTitle;
			}
			if ( fbBtn ) {
				fbBtn.href = 'https://www.facebook.com/sharer/sharer.php?u=' + encoded;
			}
			if ( liBtn ) {
				liBtn.href = 'https://www.linkedin.com/sharing/share-offsite/?url=' + encoded;
			}
			if ( waBtn ) {
				waBtn.href = 'https://api.whatsapp.com/send?text=' + docTitle + '%20' + encoded;
			}
			if ( emBtn ) {
				emBtn.href = 'mailto:?subject=' + docTitle + '&body=' + encoded;
			}
		}

		function copyShareLink() {
			if ( ! shareInput ) {
				return;
			}
			var text = shareInput.value;
			var btnText = shareCopyBtn ? $( '.flipset-share-copy-text', shareCopyBtn ) : null;
			var oldText = btnText ? btnText.textContent : 'Copy';

			function showSuccess() {
				if ( btnText ) {
					btnText.textContent = i18n.copied || 'Copied!';
					window.setTimeout( function () {
						btnText.textContent = oldText;
					}, 2000 );
				}
			}

			if ( window.navigator && window.navigator.clipboard && window.isSecureContext ) {
				window.navigator.clipboard.writeText( text ).then( showSuccess ).catch( function () {
					fallbackCopy( text, showSuccess );
				} );
			} else {
				fallbackCopy( text, showSuccess );
			}
		}

		function fallbackCopy( text, cb ) {
			try {
				shareInput.focus();
				shareInput.select();
				var ok = document.execCommand( 'copy' );
				if ( ok && cb ) {
					cb();
				}
			} catch ( e ) {}
		}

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
		var fitBookHeight = fitBook ? shell.style.height : '';
		var firstPageSize = null;

		function fitShellToBook() {
			if ( ! fitBook || ! firstPageSize || ! pagesEl ) {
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
			var ratio = turned ? firstPageSize.w / firstPageSize.h : firstPageSize.h / firstPageSize.w;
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

		var DOUBLE_TAP_ZOOM = 2; // How far a double-tap zooms in, against the fitted page.

		// A signed file address changes over time, so the page remembers its
		// document by data-resume-key when the server gives one.
		var storeKey = container.getAttribute( 'data-resume-key' ) || fileUrl;

		function resumeKey() {
			return 'flipset:page:' + storeKey;
		}

		function zoomKey() {
			return 'flipset:zoom:' + storeKey;
		}

		// The zoom is kept on this device the way the last page is, and given back on the next visit.
		function persistZoom() {
			if ( container.getAttribute( 'data-resume' ) === '0' ) {
				return;
			}
			try {
				window.localStorage.setItem( zoomKey(), state.fitMode + '|' + String( Math.round( state.zoom * 100 ) / 100 ) );
			} catch ( err ) {
				// Private mode or blocked storage.
			}
		}

		function restoreZoom() {
			if ( container.getAttribute( 'data-resume' ) === '0' || autoSecs > 0 ) {
				return; // A slideshow waits while zoomed in, so it starts from the fitted page.
			}
			try {
				var parts = String( window.localStorage.getItem( zoomKey() ) || '' ).split( '|' );
				var zoom = parseFloat( parts[ 1 ] );
				if ( parts[ 0 ] === 'none' && isFinite( zoom ) && zoom >= 0.4 && zoom <= 3 ) {
					state.fitMode = 'none';
					state.zoom = zoom;
				} else if ( parts[ 0 ] === 'width' ) {
					state.fitMode = 'width';
				}
			} catch ( err ) {
				// Private mode or blocked storage.
			}
		}

		function pageFromHash() {
			var hash = window.location.hash || '';
			var match = hash.match( /^#(?:flipset-)?page=(\d+)/i );
			if ( match ) {
				return parseInt( match[ 1 ], 10 );
			}
			return 0;
		}

		function persistLocation() {
			window.clearTimeout( persistTimer );
			persistTimer = window.setTimeout( function () {
				if ( container.getAttribute( 'data-hash' ) !== '0' ) {
					var cur = window.location.hash || '';
					var allowed = ! cur || /^#(?:flipset-)?page=\d+/i.test( cur );
					if ( allowed && window.history && window.history.replaceState ) {
						var next = '#page=' + state.page;
						if ( cur !== next ) {
							window.history.replaceState( null, '', window.location.pathname + window.location.search + next );
						}
					}
				}
				if ( container.getAttribute( 'data-resume' ) !== '0' ) {
					try {
						window.localStorage.setItem( resumeKey(), String( state.page ) );
					} catch ( err ) {
						// Private mode or blocked storage.
					}
				}
			}, 80 );
		}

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
			thumbFollow = true;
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
			updateScrubber();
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
			slots.forEach( function ( slot ) {
				slot.canvas.setAttribute( 'aria-label', pageImageLabel( slot.pageNum ) );
			} );
			updateViewButton();
			updateFindStatus();
			highlightCurrentThumb();
			renderTextView();
		}

		function pageText( n ) {
			if ( state.textCache[ n ] ) {
				return Promise.resolve( state.textCache[ n ] );
			}
			return state.pdf.getPage( n ).then( function ( page ) {
				return page.getTextContent().then( function ( tc ) {
					var text = ( tc.items || [] )
						.map( function ( item ) {
							return item.str || '';
						} )
						.join( ' ' );
					state.textCache[ n ] = text;
					return text;
				} );
			} );
		}

		function highlightQuery( query, layerEl ) {
			if ( ! layerEl ) {
				return false;
			}
			var spans = layerEl.querySelectorAll( 'span' );
			var q = ( query || '' ).toLowerCase();
			var first = null;
			for ( var i = 0; i < spans.length; i++ ) {
				var hit = q && spans[ i ].textContent.toLowerCase().indexOf( q ) !== -1;
				spans[ i ].classList.toggle( 'flipset-hl', !! hit );
				if ( hit && ! first ) {
					first = spans[ i ];
				}
			}
			if ( first && first.scrollIntoView ) {
				first.scrollIntoView( { block: 'center', inline: 'nearest' } );
			}
			return !! first;
		}

		function highlightAll( query ) {
			var q = query == null ? state.query : query;
			var any = false;
			slots.forEach( function ( slot ) {
				if ( highlightQuery( q, slot.textLayer ) ) {
					any = true;
				}
			} );
			return any;
		}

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

		// A destination as { page, top }: top is how far down the page the target is (0 to 1),
		// or null when the destination names only the page.
		function resolveDest( dest ) {
			if ( ! dest || ! state.pdf ) {
				return Promise.resolve( null );
			}
			var ready = typeof dest === 'string' ? state.pdf.getDestination( dest ) : Promise.resolve( dest );
			return ready.then( function ( destArray ) {
				if ( ! Array.isArray( destArray ) || destArray[ 0 ] === undefined || destArray[ 0 ] === null ) {
					return null;
				}
				var first = destArray[ 0 ];
				// A page reference, or (in some files) a zero-based page number.
				var index = typeof first === 'number' ? Promise.resolve( first ) : state.pdf.getPageIndex( first );
				return index.then( function ( i ) {
					var page = clamp( i + 1, 1, state.numPages );
					var kind = destArray[ 1 ] && destArray[ 1 ].name;
					var y = null;
					if ( kind === 'XYZ' ) {
						y = destArray[ 3 ];
					} else if ( kind === 'FitH' || kind === 'FitBH' ) {
						y = destArray[ 2 ];
					} else if ( kind === 'FitR' ) {
						y = destArray[ 5 ];
					}
					if ( typeof y !== 'number' ) {
						return { page: page, top: null };
					}
					return state.pdf.getPage( page ).then( function ( pdfPage ) {
						var v = pdfPage.view || [ 0, 0, 0, 0 ];
						var h = v[ 3 ] - v[ 1 ];
						return { page: page, top: h > 0 ? clamp( ( v[ 3 ] - y ) / h, 0, 1 ) : null };
					} );
				} );
			} ).catch( function () {
				return null;
			} );
		}

		// The spot a link pointed at, kept until the reader moves on, so a later re-render (resize,
		// zoom, pages arriving in scroll view) shows that spot instead of the top of the page.
		var linkSpot = null;
		[ 'wheel', 'touchstart', 'pointerdown' ].forEach( function ( type ) {
			pagesEl.addEventListener( type, function () {
				linkSpot = null;
			}, { passive: true } );
		} );

		// After a jump, bring the target spot to the top when the page is taller than the view.
		function scrollToSpot( pageNum, top ) {
			if ( top === null || top === undefined || state.rotation % 360 !== 0 ) {
				return false;
			}
			var slot = slots.filter( function ( s ) {
				return s.pageNum === pageNum;
			} )[ 0 ];
			if ( ! slot || pagesEl.scrollHeight <= pagesEl.clientHeight + 2 ) {
				return false;
			}
			var slotTop = slot.wrap.getBoundingClientRect().top - pagesEl.getBoundingClientRect().top + pagesEl.scrollTop;
			pagesEl.scrollTop = Math.max( 0, slotTop + top * slot.wrap.offsetHeight - 16 );
			return true;
		}

		function goToDest( dest ) {
			return resolveDest( dest ).then( function ( target ) {
				if ( ! target ) {
					return;
				}
				linkSpot = target.top === null ? null : target;
				return goTo( target.page ).then( function () {
					scrollToSpot( target.page, target.top );
				} );
			} );
		}

		// Pages left by following a link inside the PDF, newest last, for the Back control.
		var jumpBack = [];

		function updateBackButton() {
			var last = jumpBack[ jumpBack.length - 1 ];
			backBtn.hidden = ! last;
			if ( last ) {
				var arrow = document.createElement( 'span' );
				arrow.setAttribute( 'aria-hidden', 'true' );
				arrow.textContent = state.rtl ? '\u2192' : '\u2190';
				backBtn.replaceChildren( arrow, document.createTextNode( ' ' + ( i18n.backToPage || 'Back to page %s' ).replace( '%s', labelFor( last ) ) ) );
			}
		}

		// Following a link moves focus off the page that is going away, so keep it in the viewer.
		function keepFocusAfterJump() {
			var active = document.activeElement;
			if ( active && active !== container && container.contains( active ) && active.closest && active.closest( '.flipset-annotation-layer' ) ) {
				container.focus( { preventScroll: true } );
			}
		}

		function followLink( dest ) {
			var from = state.page;
			return resolveDest( dest ).then( function ( target ) {
				if ( ! target ) {
					return;
				}
				if ( target.page !== from ) {
					jumpBack.push( from );
					if ( jumpBack.length > 20 ) {
						jumpBack.shift();
					}
				}
				keepFocusAfterJump();
				linkSpot = target.top === null ? null : target;
				return goTo( target.page ).then( function () {
					scrollToSpot( target.page, target.top );
					updateBackButton();
				} );
			} );
		}

		function goBackFromJump() {
			var page = jumpBack.pop();
			updateBackButton();
			if ( page ) {
				if ( backBtn.hidden && document.activeElement === backBtn ) {
					container.focus( { preventScroll: true } );
				}
				goTo( page );
			}
		}

		// Name each link from the words it covers, so a screen reader says where it goes.
		function linkWords( annot, items ) {
			var r = annot.rect;
			if ( ! r || r.length < 4 ) {
				return '';
			}
			var x1 = Math.min( r[ 0 ], r[ 2 ] );
			var x2 = Math.max( r[ 0 ], r[ 2 ] );
			var y1 = Math.min( r[ 1 ], r[ 3 ] );
			var y2 = Math.max( r[ 1 ], r[ 3 ] );
			var words = [];
			( items || [] ).forEach( function ( it ) {
				if ( ! it || ! it.str || ! it.transform ) {
					return;
				}
				var x = it.transform[ 4 ];
				var y = it.transform[ 5 ] + ( it.height || 0 ) / 3;
				var w = it.width || 0;
				if ( y >= y1 - 1 && y <= y2 + 1 && x < x2 && x + w > x1 ) {
					words.push( it.str );
				}
			} );
			return words.join( ' ' ).replace( /\s+/g, ' ' ).trim();
		}

		function hostOf( url ) {
			try {
				return new URL( url, window.location.href ).host || url;
			} catch ( e ) {
				return url;
			}
		}

		function nameLinks( page, annotations, layerEl ) {
			var links = annotations.filter( function ( a ) {
				return a && a.subtype === 'Link' && ( a.url || a.dest );
			} );
			if ( ! links.length ) {
				return Promise.resolve();
			}
			return page.getTextContent().then( function ( content ) {
				var items = content && content.items;
				return Promise.all( links.map( function ( a ) {
					var id = String( a.id );
					var section = layerEl.querySelector( '[data-annotation-id="' + ( window.CSS && CSS.escape ? CSS.escape( id ) : id ) + '"]' );
					var link = section ? section.querySelector( 'a' ) : null;
					if ( ! link ) {
						return undefined;
					}
					var words = ( a.contentsObj && a.contentsObj.str ) || linkWords( a, items );
					if ( a.url ) {
						link.setAttribute( 'aria-label', ( words || hostOf( a.url ) ) + ' ' + ( i18n.newTab || '(opens in a new tab)' ) );
						link.setAttribute( 'title', a.url );
						return undefined;
					}
					return resolveDest( a.dest ).then( function ( target ) {
						if ( ! target ) {
							return;
						}
						var where = ( i18n.goToPage || 'Go to page %s' ).replace( '%s', labelFor( target.page ) );
						link.setAttribute( 'aria-label', words || where );
						link.setAttribute( 'title', where );
					} );
				} ) );
			} ).catch( function () {
				return undefined;
			} );
		}

		// PDF structure types to HTML. Page names are h2, so the PDF's own headings start at h3.
		var TEXT_TAGS = {
			P: 'p',
			H: 'h3',
			H1: 'h3',
			H2: 'h4',
			H3: 'h5',
			H4: 'h6',
			H5: 'h6',
			H6: 'h6',
			L: 'ul',
			LI: 'li',
			TOC: 'ul',
			TOCI: 'li',
			Table: 'table',
			THead: 'thead',
			TBody: 'tbody',
			TFoot: 'tfoot',
			TR: 'tr',
			TH: 'th',
			TD: 'td',
			BlockQuote: 'blockquote',
			Quote: 'q',
			Code: 'code',
			Caption: 'p',
			Note: 'p',
			Em: 'em',
			Strong: 'strong',
			Span: 'span',
			Link: 'span',
			Lbl: 'span',
			LBody: 'span',
			Reference: 'span',
			Formula: 'span',
		};
		var textViewKey = '';
		var textViewSeq = 0;
		var docLang = null;

		// Text of each marked-content run, by the id the structure tree uses for it.
		function markedText( items ) {
			var byId = {};
			var open = [];
			( items || [] ).forEach( function ( it ) {
				if ( it.type === 'beginMarkedContentProps' || it.type === 'beginMarkedContent' ) {
					open.push( it.id || null );
					return;
				}
				if ( it.type === 'endMarkedContent' ) {
					open.pop();
					return;
				}
				if ( typeof it.str !== 'string' ) {
					return;
				}
				var id = null;
				for ( var i = open.length - 1; i >= 0; i-- ) {
					if ( open[ i ] ) {
						id = open[ i ];
						break;
					}
				}
				if ( id ) {
					byId[ id ] = ( byId[ id ] || '' ) + it.str + ( it.hasEOL ? ' ' : '' );
				}
			} );
			return byId;
		}

		function fromStructTree( tree, items ) {
			var byId = markedText( items );
			var out = document.createElement( 'div' );
			var walk = function ( node, parent ) {
				( node.children || [] ).forEach( function ( kid ) {
					if ( kid.type === 'content' ) {
						if ( byId[ kid.id ] ) {
							parent.appendChild( document.createTextNode( ' ' + byId[ kid.id ] ) );
						}
						return;
					}
					if ( kid.type ) {
						return; // A link or form field object: its words are in the content around it.
					}
					if ( kid.role === 'Figure' || kid.role === 'Artifact' ) {
						if ( kid.alt ) {
							var fig = document.createElement( 'p' );
							fig.className = 'flipset-textview-figure';
							fig.textContent = ( i18n.textViewImage || 'Image: %s' ).replace( '%s', kid.alt );
							parent.appendChild( fig );
						}
						return;
					}
					var el = document.createElement( TEXT_TAGS[ kid.role ] || 'div' );
					if ( kid.lang ) {
						el.lang = kid.lang;
					}
					walk( kid, el );
					if ( el.textContent.trim() ) {
						parent.appendChild( el );
					}
				} );
			};
			walk( tree, out );
			return out;
		}

		// No tags: lines in the order the file stores them, a wide gap starts a new paragraph.
		function fromTextItems( items ) {
			var out = document.createElement( 'div' );
			var para = [];
			var line = '';
			var lastY = null;
			var lastH = 0;
			var endLine = function () {
				if ( line.trim() ) {
					para.push( line.trim() );
				}
				line = '';
			};
			var endPara = function () {
				endLine();
				if ( para.length ) {
					var p = document.createElement( 'p' );
					p.textContent = para.join( ' ' );
					out.appendChild( p );
				}
				para = [];
			};
			( items || [] ).forEach( function ( it ) {
				if ( typeof it.str !== 'string' ) {
					return;
				}
				var y = it.transform ? it.transform[ 5 ] : null;
				var h = it.height || ( it.transform ? Math.abs( it.transform[ 3 ] ) : 0 );
				if ( it.str.trim() && y !== null && lastY !== null ) {
					var gap = Math.abs( lastY - y );
					var size = Math.max( h, lastH ) || 10;
					if ( gap > size * 1.8 ) {
						endPara();
					} else if ( gap > size * 0.5 ) {
						endLine();
					}
				}
				line += it.str;
				if ( it.hasEOL ) {
					endLine();
				}
				if ( it.str.trim() && y !== null ) {
					lastY = y;
					lastH = h;
				}
			} );
			endPara();
			return out;
		}

		function textViewNote( text, kind ) {
			var p = document.createElement( 'p' );
			p.className = 'flipset-textview-note' + ( kind ? ' is-' + kind : '' );
			p.textContent = text;
			return p;
		}

		function buildPageText( n ) {
			var section = document.createElement( 'section' );
			section.className = 'flipset-textview-page';
			var head = document.createElement( 'h2' );
			head.className = 'flipset-textview-label';
			head.id = ( container.id || 'flipset' ) + '-text-' + n;
			head.textContent = ( i18n.textViewPage || 'Page %s' ).replace( '%s', labelFor( n ) );
			section.setAttribute( 'aria-labelledby', head.id );
			section.appendChild( head );
			return state.pdf.getPage( n ).then( function ( page ) {
				var tree = page.getStructTree ? page.getStructTree().catch( function () {
					return null;
				} ) : null;
				return Promise.all( [ tree, page.getTextContent( { includeMarkedContent: true } ) ] );
			} ).then( function ( res ) {
				var items = res[ 1 ] && res[ 1 ].items;
				var body = res[ 0 ] && res[ 0 ].children && res[ 0 ].children.length ? fromStructTree( res[ 0 ], items ) : null;
				var tagged = !! ( body && body.textContent.trim() );
				if ( ! tagged ) {
					body = fromTextItems( items );
				}
				if ( body.textContent.trim() ) {
					while ( body.firstChild ) {
						section.appendChild( body.firstChild );
					}
				} else {
					section.appendChild( textViewNote( i18n.textViewEmpty || 'There is no text on this page. It may be a scanned image.' ) );
					tagged = true; // Nothing to put in order.
				}
				return { el: section, tagged: tagged };
			} ).catch( function () {
				section.appendChild( textViewNote( i18n.textViewError || 'The text of this page could not be read.', 'error' ) );
				return { el: section, tagged: true };
			} );
		}

		function textViewPages() {
			var mode = viewMode();
			if ( mode === 'spread' || mode === 'flip' ) {
				return spreadPages( state.page );
			}
			return [ state.page ];
		}

		function renderTextView() {
			if ( ! state.textView || ! state.pdf ) {
				return Promise.resolve();
			}
			// Zoom makes the words bigger here, and they wrap to fit.
			textPanel.style.fontSize = ( state.fitMode === 'none' ? Math.round( state.zoom * 100 ) : 100 ) + '%';
			var nums = textViewPages();
			var key = nums.join( ',' );
			if ( key === textViewKey ) {
				return Promise.resolve();
			}
			textViewKey = key;
			var seq = ++textViewSeq;
			textPanel.setAttribute( 'aria-busy', 'true' );
			var lang = docLang ? Promise.resolve( docLang ) : ( state.pdf.getMetadata ? state.pdf.getMetadata().then( function ( meta ) {
				docLang = ( meta && meta.info && meta.info.Language ) || '';
				return docLang;
			} ).catch( function () {
				return '';
			} ) : Promise.resolve( '' ) );
			return Promise.all( [ lang, Promise.all( nums.map( buildPageText ) ) ] ).then( function ( res ) {
				if ( seq !== textViewSeq ) {
					return;
				}
				if ( res[ 0 ] ) {
					textPanel.lang = res[ 0 ];
				}
				var parts = res[ 1 ].map( function ( r ) {
					return r.el;
				} );
				var untagged = res[ 1 ].some( function ( r ) {
					return ! r.tagged;
				} );
				if ( untagged ) {
					parts.unshift( textViewNote( i18n.textViewUntagged || 'This PDF has no tags, so the text is shown in the order it is stored in the file.' ) );
				}
				textPanel.replaceChildren.apply( textPanel, parts );
				textPanel.scrollTop = 0;
				textPanel.setAttribute( 'aria-busy', 'false' );
			} );
		}

		function setTextView( on, moveFocus ) {
			on = !! on;
			if ( on === state.textView ) {
				return Promise.resolve();
			}
			state.textView = on;
			endFlip();
			container.classList.toggle( 'is-textview', on );
			textPanel.hidden = ! on;
			if ( textViewBtn ) {
				textViewBtn.classList.toggle( 'is-active', on );
				textViewBtn.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			}
			dispatchEvent( 'flipset:textview', { on: on } );
			if ( on ) {
				textViewKey = '';
				return renderTextView().then( function () {
					if ( moveFocus ) {
						textPanel.focus( { preventScroll: true } );
					}
				} );
			}
			if ( textPanel.contains( document.activeElement ) ) {
				container.focus( { preventScroll: true } );
			}
			clearChildren( textPanel );
			textViewKey = '';
			return renderCurrent();
		}

		var linkService = {
			externalLinkTarget: 2,
			externalLinkRel: 'noopener noreferrer nofollow',
			externalLinkEnabled: true,
			isInPDF: true,
			addLinkAttributes: function ( link, url ) {
				if ( ! link || ! url ) {
					return;
				}
				link.href = url;
				link.target = '_blank';
				link.rel = 'noopener noreferrer nofollow';
			},
			getDestinationHash: function () {
				return '#';
			},
			getAnchorUrl: function ( hash ) {
				return hash || '#';
			},
			goToDestination: function ( dest ) {
				return followLink( dest );
			},
			goToPage: function ( pageNumber ) {
				// A link to a page number: PDF.js counts from 1 here.
				return followLink( [ Math.max( 0, ( parseInt( pageNumber, 10 ) || 1 ) - 1 ) ] );
			},
			executeNamedAction: function ( action ) {
				var a = String( action || '' ).toLowerCase();
				if ( a === 'nextpage' ) {
					nextPage();
				} else if ( a === 'prevpage' ) {
					prevPage();
				} else if ( a === 'firstpage' ) {
					goTo( 1 );
				} else if ( a === 'lastpage' ) {
					goTo( state.numPages );
				}
			},
			executeSetOCGState: function () {},
		};

		function renderAnnotations( page, viewport, layerEl ) {
			clearChildren( layerEl );
			layerEl.hidden = false;
			layerEl.style.setProperty( '--scale-factor', String( viewport.scale ) );
			layerEl.style.width = viewport.width + 'px';
			layerEl.style.height = viewport.height + 'px';
			var AL = pdfjs.AnnotationLayer;
			if ( typeof AL !== 'function' ) {
				return Promise.resolve();
			}
			return page.getAnnotations( { intent: 'display' } ).then( function ( annotations ) {
				if ( ! annotations || ! annotations.length ) {
					return;
				}
				var vp = viewport;
				if ( viewport.clone ) {
					try {
						vp = viewport.clone( { dontFlip: true } );
					} catch ( err ) {
						vp = viewport;
					}
				}
				var layer = new AL( {
					div: layerEl,
					page: page,
					viewport: vp,
					accessibilityManager: null,
					annotationCanvasMap: null,
					annotationEditorUIManager: null,
					structTreeLayer: null,
					commentManager: null,
					linkService: linkService,
					annotationStorage: state.pdf && state.pdf.annotationStorage,
				} );
				return Promise.resolve( layer.render( {
					annotations: annotations,
					viewport: vp,
					div: layerEl,
					page: page,
					linkService: linkService,
					annotationStorage: state.pdf && state.pdf.annotationStorage,
					downloadManager: null,
					renderForms: false,
					enableScripting: false,
				} ) ).then( function () {
					return nameLinks( page, annotations, layerEl );
				} );
			} ).catch( function () {
				return undefined;
			} );
		}

		function pageImageLabel( pageNum ) {
			var tpl = i18n.pageStatus || 'Page %1$s of %2$s';
			return tpl.replace( '%1$s', labelFor( pageNum ) ).replace( '%2$s', String( state.numPages || '' ) );
		}

		function makeSlot( pageNum ) {
			var wrap = document.createElement( 'div' );
			wrap.className = 'flipset-page-wrap';
			wrap.setAttribute( 'data-page', String( pageNum ) );
			var canvas = document.createElement( 'canvas' );
			canvas.className = 'flipset-page';
			canvas.setAttribute( 'role', 'img' );
			// Named from the start: an image role without a name is an error for screen readers.
			canvas.setAttribute( 'aria-label', pageImageLabel( pageNum ) );
			var textLayer = document.createElement( 'div' );
			textLayer.className = 'flipset-text-layer';
			var annotLayer = document.createElement( 'div' );
			annotLayer.className = 'annotationLayer flipset-annotation-layer';
			wrap.appendChild( canvas );
			wrap.appendChild( textLayer );
			wrap.appendChild( annotLayer );
			if ( state.slotSize ) {
				wrap.style.width = state.slotSize.w + 'px';
				wrap.style.height = state.slotSize.h + 'px';
			}
			return {
				wrap: wrap,
				canvas: canvas,
				textLayer: textLayer,
				annotLayer: annotLayer,
				pageNum: pageNum,
				rendered: false,
				task: null,
			};
		}

		function spreadPages( page ) {
			if ( page <= 1 ) {
				return [ 1 ];
			}
			var left = page % 2 === 0 ? page : page - 1;
			var pages = [ left ];
			if ( left + 1 <= state.numPages ) {
				pages.push( left + 1 );
			}
			return pages;
		}

		function visibleNums() {
			var mode = viewMode();
			if ( mode === 'scroll' ) {
				var nums = [];
				var i;
				for ( i = 1; i <= state.numPages; i++ ) {
					nums.push( i );
				}
				return nums;
			}
			if ( mode === 'spread' || mode === 'flip' ) {
				return spreadPages( state.page );
			}
			return [ state.page ];
		}

		function noop() {}

		// Canvas budget, as in the PDF.js viewer: phones get a smaller one, because a canvas
		// past the limit draws blank on iOS Safari or gets the tab killed for memory. Above a
		// pixel ratio of 2 the extra sharpness is hard to see but costs memory as its square.
		var MAX_OUTPUT_SCALE = 2;
		var MAX_CANVAS_PIXELS = isLowMemoryDevice() ? 5242880 : 16777216;

		function outputScaleFor( viewport ) {
			var scale = Math.min( window.devicePixelRatio || 1, MAX_OUTPUT_SCALE );
			var area = viewport.width * viewport.height;
			if ( area > 0 && area * scale * scale > MAX_CANVAS_PIXELS ) {
				scale = Math.sqrt( MAX_CANVAS_PIXELS / area );
			}
			return scale;
		}

		function renderSlot( slot ) {
			// A retired slot belongs to a page the reader has already left.
			if ( ! state.pdf || ! slot || slot.retired ) {
				return Promise.resolve();
			}
			var previous = slot.task;
			if ( previous && previous.cancel ) {
				try {
					previous.cancel();
				} catch ( err ) {
					// Stale task is replaced below.
				}
			}
			// Serialise renders per canvas: PDF.js refuses a second render() on a canvas
			// whose cancelled task has not finished cleaning up ("Cannot use the same
			// canvas during multiple render() operations"), which a resize or zoom during
			// loading used to trigger. Wait for the old task to settle, and let only the
			// newest request through if several queue up while the page is being fetched.
			slot.renderGen = ( slot.renderGen || 0 ) + 1;
			var gen = slot.renderGen;
			var settled = previous && previous.promise ? previous.promise.then( noop, noop ) : Promise.resolve();
			return settled.then( function () {
				return state.pdf.getPage( slot.pageNum );
			} ).then( function ( page ) {
				if ( gen !== slot.renderGen || slot.retired ) {
					return undefined;
				}
				var scale = scaleForPage( page );
				var viewport = page.getViewport( { scale: scale, rotation: state.rotation } );
				var outputScale = outputScaleFor( viewport );
				slot.canvas.width = Math.floor( viewport.width * outputScale );
				slot.canvas.height = Math.floor( viewport.height * outputScale );
				slot.canvas.style.width = Math.floor( viewport.width ) + 'px';
				slot.canvas.style.height = Math.floor( viewport.height ) + 'px';
				slot.wrap.style.width = Math.floor( viewport.width ) + 'px';
				slot.wrap.style.height = Math.floor( viewport.height ) + 'px';
				state.slotSize = {
					w: Math.floor( viewport.width ),
					h: Math.floor( viewport.height ),
				};
				var transform = outputScale !== 1 ? [ outputScale, 0, 0, outputScale, 0, 0 ] : null;
				slot.task = page.render( {
					canvas: slot.canvas,
					viewport: viewport,
					transform: transform,
				} );
				return slot.task.promise
					.then( function () {
						slot.rendered = true;
						Promise.resolve( renderTextLayer( page, viewport, slot.textLayer ) )
							.then( function () {
								return renderAnnotations( page, viewport, slot.annotLayer );
							} )
							.then( function () {
								if ( state.query ) {
									highlightQuery( state.query, slot.textLayer );
								}
							} )
							.catch( function () {
								return undefined;
							} );
					} )
					.catch( function ( err ) {
						if ( err && err.name === 'RenderingCancelledException' ) {
							return;
						}
						throw err;
					} );
			} );
		}

		function releaseSlotCanvas( slot ) {
			if ( ! slot ) {
				return;
			}
			var task = slot.task;
			if ( task && task.cancel ) {
				try {
					task.cancel();
				} catch ( err ) {
					// Ignore task cancellation error.
				}
			}
			var wasRendered = slot.rendered;
			slot.rendered = false;
			// Free the pixels once the cancelled task has let go of the canvas, also for a
			// page that was still drawing. slot.task is kept so a later renderSlot() waits
			// for the same task instead of drawing on a canvas PDF.js is still using.
			var shrink = function () {
				if ( slot.task !== task ) {
					return; // A newer render owns the canvas now.
				}
				slot.canvas.width = 1;
				slot.canvas.height = 1;
			};
			if ( task && task.promise ) {
				task.promise.then( shrink, shrink );
			} else if ( wasRendered ) {
				shrink();
			}
			if ( wasRendered ) {
				if ( slot.textLayer ) {
					slot.textLayer.replaceChildren();
				}
				if ( slot.annotLayer ) {
					slot.annotLayer.replaceChildren();
				}
			}
		}

		/**
		 * Stop every current slot for good: its renders are cancelled, and renderSlot()
		 * calls still queued for it (a fast reader pressing Next several times) do nothing.
		 */
		function retireSlots() {
			slots.forEach( function ( slot ) {
				slot.retired = true;
				slot.renderGen = ( slot.renderGen || 0 ) + 1;
				releaseSlotCanvas( slot );
			} );
			slots = [];
		}

		// Warm the next page while the browser is idle: PDF.js fetches its data and parses
		// it in the worker, so turning the page draws sooner. Not in scroll view, where the
		// observer already renders pages near the viewport, and not on a data-saving link.
		var prefetched = {};
		var prefetchHandle = 0;

		function cancelPrefetch() {
			if ( ! prefetchHandle ) {
				return;
			}
			if ( window.cancelIdleCallback ) {
				window.cancelIdleCallback( prefetchHandle );
			} else {
				window.clearTimeout( prefetchHandle );
			}
			prefetchHandle = 0;
		}

		function prefetchNext() {
			cancelPrefetch();
			var mode = viewMode();
			if ( ! state.pdf || mode === 'scroll' || ! slots.length ) {
				return;
			}
			var conn = window.navigator && window.navigator.connection;
			if ( conn && ( conn.saveData || /(^|-)2g$/.test( conn.effectiveType || '' ) ) ) {
				return;
			}
			var last = slots[ slots.length - 1 ].pageNum;
			var count = mode === 'spread' || mode === 'flip' ? 2 : 1;
			var nums = [];
			var n;
			for ( n = last + 1; n <= Math.min( state.numPages, last + count ); n++ ) {
				if ( ! prefetched[ n ] ) {
					nums.push( n );
				}
			}
			if ( ! nums.length ) {
				return;
			}
			var run = function () {
				prefetchHandle = 0;
				nums.forEach( function ( num ) {
					if ( prefetched[ num ] || ! state.pdf ) {
						return;
					}
					prefetched[ num ] = true;
					state.pdf.getPage( num ).then( function ( page ) {
						return page.getOperatorList ? page.getOperatorList() : undefined;
					} ).catch( function () {
						delete prefetched[ num ];
					} );
				} );
			};
			prefetchHandle = window.requestIdleCallback
				? window.requestIdleCallback( run, { timeout: 3000 } )
				: window.setTimeout( run, 500 );
		}

		function disconnectPageObserver() {
			if ( pageObserver && pageObserver.disconnect ) {
				pageObserver.disconnect();
			}
			pageObserver = null;
		}

		function unloadSlot( slot ) {
			if ( ! slot || ! slot.rendered ) {
				return;
			}
			if ( slot.task && slot.task.cancel ) {
				try {
					slot.task.cancel();
				} catch ( err ) {
					// Ignore cancel error.
				}
			}
			slot.task = null;
			slot.rendered = false;
			var ctx = slot.canvas.getContext( '2d' );
			if ( ctx && slot.canvas.width && slot.canvas.height ) {
				ctx.clearRect( 0, 0, slot.canvas.width, slot.canvas.height );
			}
			slot.canvas.width = 1;
			slot.canvas.height = 1;
			clearChildren( slot.textLayer );
			clearChildren( slot.annotLayer );
		}

		function reducedMotion() {
			return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
		}

		function slotRoles( list ) {
			var out = { left: null, right: null };
			// In a right-to-left book the lower page of a spread is on the right.
			var first = state.rtl ? 'right' : 'left';
			var second = state.rtl ? 'left' : 'right';
			if ( list.length >= 2 ) {
				out[ first ] = list[ 0 ];
				out[ second ] = list[ 1 ];
			} else if ( list.length === 1 ) {
				// The closed book shows its cover on the side away from the spine.
				if ( list[ 0 ].pageNum === 1 ) {
					out[ second ] = list[ 0 ];
				} else {
					out[ first ] = list[ 0 ];
				}
			}
			return out;
		}

		// Cover (page 1) sits on the right half and a lone last page on the
		// left half, like a real closed/ending book. A right-to-left book is the mirror image.
		function applyFlipOffsets() {
			slots.forEach( function ( s ) {
				s.wrap.style.marginLeft = '';
				s.wrap.style.marginRight = '';
			} );
			if ( viewMode() === 'flip' && slots.length === 1 && state.slotSize ) {
				var coverSide = slots[ 0 ].pageNum === 1 ? 'marginLeft' : 'marginRight';
				if ( state.rtl ) {
					coverSide = coverSide === 'marginLeft' ? 'marginRight' : 'marginLeft';
				}
				slots[ 0 ].wrap.style[ coverSide ] = state.slotSize.w + 'px';
			}
			decorateFlip();
		}

		// The look of a real book: which half each page is on, a hard cover on the first and last
		// page, and the edges of the page block beside the spread, thicker on the side that has
		// more pages behind it.
		var edgeEls = [];

		function clearEdges() {
			edgeEls.forEach( function ( el ) {
				if ( el.parentNode ) {
					el.parentNode.removeChild( el );
				}
			} );
			edgeEls = [];
		}

		function addEdge( slot, side, thickness ) {
			var el = document.createElement( 'div' );
			el.className = 'flipset-flip-edge is-' + side;
			el.setAttribute( 'aria-hidden', 'true' );
			var board = slot.wrap.classList.contains( 'is-hard-cover' ) ? 3 : 0; // The cover board sticks out a little.
			el.style.width = thickness + 'px';
			el.style.top = ( slot.wrap.offsetTop + 3 ) + 'px';
			el.style.height = Math.max( 0, slot.wrap.offsetHeight - 3 ) + 'px';
			el.style.left = ( side === 'left' ? slot.wrap.offsetLeft - thickness - board : slot.wrap.offsetLeft + slot.wrap.offsetWidth + board ) + 'px';
			pagesEl.appendChild( el );
			edgeEls.push( el );
		}

		function decorateFlip() {
			clearEdges();
			slots.forEach( function ( s ) {
				s.wrap.classList.remove( 'is-left-page', 'is-right-page', 'has-mate', 'is-hard-cover' );
			} );
			if ( viewMode() !== 'flip' || ! slots.length || ! state.slotSize ) {
				return;
			}
			var roles = slotRoles( slots );
			var n = state.numPages;
			slots.forEach( function ( s ) {
				s.wrap.classList.add( roles.left === s ? 'is-left-page' : 'is-right-page' );
				if ( slots.length === 2 ) {
					s.wrap.classList.add( 'has-mate' );
				}
				if ( s.pageNum === 1 || s.pageNum === n ) {
					s.wrap.classList.add( 'is-hard-cover' );
				}
			} );
			if ( n < 3 ) {
				return;
			}
			var nums = slots.map( function ( s ) {
				return s.pageNum;
			} );
			var before = Math.min.apply( null, nums ) - 1;
			var after = n - Math.max.apply( null, nums );
			var total = clamp( Math.round( n / 5 ) + 3, 4, 14 ); // The whole block, in pixels.
			var rest = Math.max( 1, n - nums.length );
			var behind = Math.round( ( total * before ) / rest );
			var ahead = Math.round( ( total * after ) / rest );
			var leftEdge = state.rtl ? ahead : behind;
			var rightEdge = state.rtl ? behind : ahead;
			if ( roles.left && leftEdge > 0 ) {
				addEdge( roles.left, 'left', leftEdge );
			}
			if ( roles.right && rightEdge > 0 ) {
				addEdge( roles.right, 'right', rightEdge );
			}
		}

		function snapCanvas( src ) {
			var c = document.createElement( 'canvas' );
			c.width = src.width;
			c.height = src.height;
			c.style.width = '100%';
			c.style.height = '100%';
			c.style.display = 'block';
			var ctx = c.getContext( '2d' );
			if ( ctx && src.width > 1 ) {
				ctx.drawImage( src, 0, 0 );
			}
			return c;
		}

		function canvasUrl( src ) {
			try {
				return src && src.width > 1 ? src.toDataURL( 'image/jpeg', 0.9 ) : '';
			} catch ( err ) {
				return '';
			}
		}

		function endFlip() {
			if ( flipRaf ) {
				window.cancelAnimationFrame( flipRaf );
				flipRaf = 0;
			}
			flipTimers.forEach( function ( id ) {
				window.clearTimeout( id );
			} );
			flipTimers = [];
			if ( flipStage && flipStage.parentNode ) {
				flipStage.parentNode.removeChild( flipStage );
			}
			flipStage = null;
			flipBusy = false;
			pagesEl.classList.remove( 'is-flip-busy' );
			slots.forEach( function ( s ) {
				s.wrap.classList.remove( 'is-flip-hidden' );
			} );
		}

		function beginFlip( dir ) {
			endFlip();
			if ( ! slots.length || ! state.slotSize ) {
				return null;
			}
			var roles = slotRoles( slots );
			var leafSlot = dir > 0 ? roles.right : roles.left;
			var coverSlot = dir > 0 ? roles.left : roles.right;
			if ( ! leafSlot || ! leafSlot.rendered ) {
				return null;
			}
			var tier = flipTier();
			// The cover board and the back cover do not bend. The leaf carries the page it lifts
			// and the one it lands on; if either is the first or last page, it is a board.
			var landing = slotRoles( visibleNums().map( function ( n ) {
				return { pageNum: n };
			} ) );
			var backSlot = dir > 0 ? landing.left : landing.right;
			var hardFront = leafSlot.pageNum === 1 || leafSlot.pageNum === state.numPages;
			var hardBack = !! backSlot && ( backSlot.pageNum === 1 || backSlot.pageNum === state.numPages );
			var rigid = hardFront || hardBack;
			// The one-leaf flip copies the canvas directly; strips need it as an image URL
			// so each strip can show its own slice.
			var simple = tier <= 1;
			var frontUrl = simple ? '' : canvasUrl( leafSlot.canvas );
			if ( ! simple && ! frontUrl ) {
				return null;
			}
			if ( window.getComputedStyle( pagesEl ).position === 'static' ) {
				pagesEl.style.position = 'relative';
			}
			var w = state.slotSize.w;
			var h = state.slotSize.h;
			var top = leafSlot.wrap.offsetTop;
			var spine = dir > 0 ? leafSlot.wrap.offsetLeft : leafSlot.wrap.offsetLeft + w;
			// 16 or 8 sub-strips bend the page; a single strip is a rigid leaf.
			var N = rigid ? 1 : ( tier >= 3 ? 16 : ( tier === 2 ? 8 : 1 ) );
			var sw = w / N;

			var stage = document.createElement( 'div' );
			stage.className = 'flipset-flip-stage';
			stage.style.perspective = Math.round( w * 7.5 ) + 'px';
			stage.style.perspectiveOrigin = spine + 'px ' + ( top + h / 2 ) + 'px';

			var landLeft = dir > 0 ? spine - w : spine;
			var cast = document.createElement( 'div' );
			cast.className = 'flipset-flip-cast';
			cast.style.left = landLeft + 'px';
			cast.style.top = top + 'px';
			cast.style.width = w + 'px';
			cast.style.height = h + 'px';
			cast.style.background = 'linear-gradient(to ' + ( dir > 0 ? 'left' : 'right' ) + ', rgba(0,0,0,0.55), rgba(0,0,0,0.02) 80%, rgba(0,0,0,0) 100%)';
			stage.appendChild( cast );

			var cover = null;
			if ( coverSlot && coverSlot.rendered ) {
				cover = document.createElement( 'div' );
				cover.className = 'flipset-flip-cover';
				cover.style.left = coverSlot.wrap.offsetLeft + 'px';
				cover.style.top = coverSlot.wrap.offsetTop + 'px';
				cover.style.width = w + 'px';
				cover.style.height = h + 'px';
				cover.appendChild( snapCanvas( coverSlot.canvas ) );
				stage.appendChild( cover );
			}

			var strips = [];
			var parent = null;
			var i;
			for ( i = 0; i < N; i++ ) {
				var el = document.createElement( 'div' );
				el.className = 'flipset-flip-strip';
				el.style.width = sw + 'px';
				el.style.height = h + 'px';
				el.style.transformOrigin = dir > 0 ? 'left center' : 'right center';

				var front = document.createElement( 'div' );
				front.className = 'flipset-flip-face';
				var back = document.createElement( 'div' );
				back.className = 'flipset-flip-face is-back';
				if ( hardFront ) {
					front.classList.add( 'is-hard' );
				}
				if ( hardBack ) {
					back.classList.add( 'is-hard' );
				}

				var fShade = document.createElement( 'div' );
				fShade.className = 'flipset-flip-shade';
				var bShade = document.createElement( 'div' );
				bShade.className = 'flipset-flip-shade';

				var fHighlight = document.createElement( 'div' );
				fHighlight.className = 'flipset-flip-highlight';
				var bHighlight = document.createElement( 'div' );
				bHighlight.className = 'flipset-flip-highlight';

				if ( simple ) {
					front.appendChild( snapCanvas( leafSlot.canvas ) );
				} else {
					front.style.backgroundSize = w + 'px ' + h + 'px';
					back.style.backgroundSize = w + 'px ' + h + 'px';
					var sliceF = dir > 0 ? i : N - 1 - i;
					var sliceB = dir > 0 ? N - 1 - i : i;
					front.style.backgroundImage = 'url(' + frontUrl + ')';
					front.style.backgroundPosition = ( -sliceF * sw ) + 'px 0';
					back.style.backgroundPosition = ( -sliceB * sw ) + 'px 0';
				}

				front.appendChild( fShade );
				front.appendChild( fHighlight );
				back.appendChild( bShade );
				back.appendChild( bHighlight );

				el.appendChild( front );
				el.appendChild( back );

				if ( parent ) {
					el.style.left = dir > 0 ? sw + 'px' : '';
					el.style.right = dir > 0 ? '' : sw + 'px';
					el.style.top = '0';
					parent.appendChild( el );
				} else {
					el.style.top = top + 'px';
					el.style.left = ( dir > 0 ? spine : spine - sw ) + 'px';
					stage.appendChild( el );
				}
				strips.push( { el: el, back: back, fShade: fShade, bShade: bShade, fHighlight: fHighlight, bHighlight: bHighlight } );
				parent = el;
			}

			pagesEl.appendChild( stage );
			pagesEl.classList.add( 'is-flip-busy' );
			flipStage = stage;
			flipBusy = true;
			var ctx = { dir: dir, stage: stage, strips: strips, cover: cover, cast: cast, N: N, simple: simple, rigid: rigid, land: null, swapped: false };
			applyLeaf( ctx, 0 );
			return ctx;
		}

		function applyLeaf( ctx, e ) {
			var sgn = ctx.dir > 0 ? -1 : 1;
			var ang = 180 * e;
			// Natural paper bend curve: dynamic arch reaching apex mid-flip
			var bendStrength = ctx.rigid ? 0 : 42 * Math.sin( Math.PI * e );
			var bend = bendStrength / ctx.N;
			var cum = 0;

			ctx.strips.forEach( function ( s, i ) {
				// Progressive peeling angle per strip segment
				var weight = Math.sin( ( ( i + 1 ) / ctx.N ) * Math.PI * 0.5 );
				var rel = i === 0 ? sgn * ( ang - bendStrength * 0.35 ) : -sgn * ( bend * ( 1 + weight * 0.5 ) );
				cum += rel;
				s.el.style.transform = 'rotateY(' + rel.toFixed( 3 ) + 'deg)';

				// Realistic dynamic shadow & lighting reflection
				var sinVal = Math.sin( ( cum * Math.PI ) / 180 );
				var shade = Math.max( 0, ( 0.45 * Math.abs( sinVal ) ) ).toFixed( 3 );
				var highlight = Math.max( 0, ( 0.38 * ( 1 - Math.abs( sinVal ) ) * Math.sin( Math.PI * e ) ) ).toFixed( 3 );

				s.fShade.style.opacity = shade;
				s.bShade.style.opacity = shade;
				s.fHighlight.style.opacity = highlight;
				s.bHighlight.style.opacity = highlight;
			} );
			ctx.cast.style.opacity = ( 0.65 * Math.sin( Math.PI * e ) ).toFixed( 3 );
		}

		function runFlip( ctx ) {
			if ( ! flipBusy || flipStage !== ctx.stage ) {
				return;
			}
			var nr = slotRoles( slots );
			var landSlot = ctx.dir > 0 ? nr.left : nr.right;
			var landReady = landSlot && landSlot.rendered;
			if ( ctx.simple ) {
				if ( landReady ) {
					ctx.strips[ 0 ].back.insertBefore( snapCanvas( landSlot.canvas ), ctx.strips[ 0 ].back.firstChild );
				}
			} else {
				var backUrl = landReady ? canvasUrl( landSlot.canvas ) : '';
				ctx.strips.forEach( function ( s ) {
					if ( backUrl ) {
						s.back.style.backgroundImage = 'url(' + backUrl + ')';
					}
				} );
			}
			ctx.land = landSlot;
			if ( landSlot ) {
				landSlot.wrap.classList.add( 'is-flip-hidden' );
			}
			pagesEl.classList.remove( 'is-flip-busy' );
			if ( ctx.simple ) {
				runSimpleFlip( ctx );
				return;
			}
			var duration = 920; // Silky responsive 920ms flip
			var start = null;
			var last = null;
			var frames = [];
			function step( now ) {
				if ( ! flipBusy || flipStage !== ctx.stage ) {
					return;
				}
				if ( start === null ) {
					start = now;
				}
				if ( last !== null ) {
					frames.push( now - last );
				}
				last = now;
				var t = Math.min( 1, ( now - start ) / duration );
				// Quintic easing for realistic paper inertia and smooth landing
				var e = t < 0.5 ? 16 * t * t * t * t * t : 1 - Math.pow( -2 * t + 2, 5 ) / 2;
				applyLeaf( ctx, e );
				if ( e >= 0.5 ) {
					swapFlipPages( ctx );
				}
				if ( t >= 1 ) {
					flipRaf = 0;
					// Only a flip that ran to the end says how fast this device is.
					if ( ! document.hidden ) {
						noteFlipFrames( frames );
					}
					endFlip();
					return;
				}
				flipRaf = window.requestAnimationFrame( step );
			}
			flipRaf = window.requestAnimationFrame( step );
		}

		// Halfway through, the leaf stands on edge: show the page underneath it.
		function swapFlipPages( ctx ) {
			if ( ctx.swapped ) {
				return;
			}
			ctx.swapped = true;
			if ( ctx.cover && ctx.cover.parentNode ) {
				ctx.cover.parentNode.removeChild( ctx.cover );
			}
			if ( ctx.land ) {
				ctx.land.wrap.classList.remove( 'is-flip-hidden' );
			}
		}

		/**
		 * The lightest flip: one rigid leaf turned by the browser's own animation engine,
		 * which runs off the main thread, so a busy phone still gets a smooth turn.
		 *
		 * @param {Object} ctx Flip context from beginFlip().
		 */
		function runSimpleFlip( ctx ) {
			var leaf = ctx.strips[ 0 ];
			var duration = 700;
			var sgn = ctx.dir > 0 ? -1 : 1;
			var done = false;
			function finish() {
				if ( done ) {
					return;
				}
				done = true;
				swapFlipPages( ctx );
				if ( flipBusy && flipStage === ctx.stage ) {
					endFlip();
				}
			}
			if ( ! leaf.el.animate ) {
				finish();
				return;
			}
			// Symmetric easing, so the leaf is on edge exactly at half time.
			var timing = { duration: duration, easing: 'cubic-bezier(0.45, 0.05, 0.55, 0.95)', fill: 'forwards' };
			var turn = leaf.el.animate(
				[ { transform: 'rotateY(0deg)' }, { transform: 'rotateY(' + ( sgn * 180 ) + 'deg)' } ],
				timing
			);
			var shade = [ { opacity: 0 }, { opacity: 0.35 }, { opacity: 0 } ];
			leaf.fShade.animate( shade, timing );
			leaf.bShade.animate( shade, timing );
			ctx.cast.animate( [ { opacity: 0 }, { opacity: 0.6 }, { opacity: 0 } ], timing );
			flipTimers.push( window.setTimeout( function () {
				swapFlipPages( ctx );
			}, duration / 2 ) );
			// finish() also runs from a timer, in case the animation never reports back
			// (a background tab, or an engine that drops finish events).
			turn.onfinish = finish;
			flipTimers.push( window.setTimeout( finish, duration + 250 ) );
		}

		function rebuildSlots() {
			disconnectPageObserver();
			retireSlots();
			clearChildren( pagesEl );
			if ( flipStage ) {
				pagesEl.appendChild( flipStage );
			}
			var mode = viewMode();
			pagesEl.classList.toggle( 'is-scroll', mode === 'scroll' );
			pagesEl.classList.toggle( 'is-spread', mode === 'spread' );
			pagesEl.classList.toggle( 'is-page', mode === 'page' );
			pagesEl.classList.toggle( 'is-flip', mode === 'flip' );
			visibleNums().forEach( function ( n ) {
				var slot = makeSlot( n );
				slots.push( slot );
				pagesEl.appendChild( slot.wrap );
			} );
			applyFlipOffsets();
			if ( mode === 'scroll' && typeof window.IntersectionObserver === 'function' ) {
				pageObserver = new window.IntersectionObserver(
					function ( entries ) {
						entries.forEach( function ( entry ) {
							var n = Number( entry.target.getAttribute( 'data-page' ) );
							var slot = slots.filter( function ( s ) {
								return s.pageNum === n;
							} )[ 0 ];
							if ( ! slot ) {
								return;
							}
							if ( entry.isIntersecting ) {
								if ( ! slot.rendered ) {
									renderSlot( slot );
								}
							} else {
								// Memory virtualization: release canvas memory if the page is far
								// from the user's active viewport (prevents iOS Safari memory crashes).
								if ( slot.rendered && Math.abs( slot.pageNum - state.page ) > 3 ) {
									releaseSlotCanvas( slot );
								}
							}
						} );
					},
					{ root: pagesEl, rootMargin: '300px 0px', threshold: 0.01 }
				);
				slots.forEach( function ( slot ) {
					pageObserver.observe( slot.wrap );
				} );
			}
		}

		function slotsMatch( expected ) {
			if ( slots.length !== expected.length ) {
				return false;
			}
			return slots.every( function ( slot, i ) {
				return slot.pageNum === expected[ i ];
			} );
		}

		function scrollSlotIntoView( pageNum ) {
			if ( linkSpot && linkSpot.page === pageNum && scrollToSpot( pageNum, linkSpot.top ) ) {
				return;
			}
			var slot = slots.filter( function ( s ) {
				return s.pageNum === pageNum;
			} )[ 0 ];
			if ( slot && slot.wrap.scrollIntoView ) {
				slot.wrap.scrollIntoView( { block: 'start', inline: 'nearest' } );
			}
		}

		function updateVisibleScrollPage() {
			if ( viewMode() !== 'scroll' || ! slots.length ) {
				return;
			}
			var box = pagesEl.getBoundingClientRect();
			var targetY = box.top + Math.min( box.height, 80 );
			var best = state.page;
			var bestDist = Infinity;
			slots.forEach( function ( slot ) {
				var r = slot.wrap.getBoundingClientRect();
				var d = Math.abs( r.top - targetY );
				if ( d < bestDist ) {
					bestDist = d;
					best = slot.pageNum;
				}
			} );
			if ( best !== state.page ) {
				state.page = best;
				updateToolbar();
				persistLocation();
				dispatchPage();
			}
		}

		function showRenderError( err ) {
			if ( err && err.name === 'RenderingCancelledException' ) {
				return;
			}
			if ( window.console && window.console.error ) {
				window.console.error( 'Flipset: page render failed', err );
			}
			hideLoader();
			if ( ! status.parentNode ) {
				container.appendChild( status );
			}
			status.hidden = false;
			status.classList.add( 'flipset-error' );
			status.setAttribute( 'role', 'alert' );
			status.textContent = '';
			status.appendChild( errorCard( {
				title: i18n.errRenderTitle || 'This page could not be shown',
				desc: i18n.errRenderDesc || 'The page did not draw. Try again, or open the PDF directly.',
				onRetry: retryRender,
				openUrl: fileUrl
			} ) );
			dispatchEvent( 'flipset:error', { stage: 'render', kind: 'render', error: err } );
		}

		function retryRender() {
			holdFocus( status );
			status.classList.remove( 'flipset-error' );
			status.setAttribute( 'role', 'status' );
			status.textContent = '';
			status.hidden = true;
			renderCurrent();
		}

		function renderCurrent() {
			if ( ! state.pdf ) {
				return Promise.resolve();
			}
			if ( state.textView ) {
				updateToolbar();
				return Promise.resolve();
			}
			container.classList.toggle( 'is-narrow', isNarrow() );
			fitShellToBook();
			var mode = viewMode();
			var expected = visibleNums();
			if ( ! slotsMatch( expected ) ) {
				rebuildSlots();
			}
			container.style.overflow = 'hidden';
			pagesEl.style.overflow = ( mode === 'scroll' || state.fitMode === 'none' || state.tool === 'pan' ) ? 'auto' : 'hidden';

			if ( mode === 'scroll' ) {
				slots.forEach( function ( slot ) {
					slot.rendered = false;
				} );
				var nearby = slots.filter( function ( slot ) {
					return Math.abs( slot.pageNum - state.page ) <= 1;
				} );
				var chain = Promise.resolve();
				nearby.forEach( function ( slot ) {
					chain = chain.then( function () {
						return renderSlot( slot );
					} );
				} );
				return chain.then( function () {
					scrollSlotIntoView( state.page );
					updateToolbar();
				} ).catch( showRenderError );
			}

			var all = Promise.resolve();
			slots.forEach( function ( slot ) {
				all = all.then( function () {
					return renderSlot( slot );
				} );
			} );
			return all.then( function () {
				applyFlipOffsets();
				updateToolbar();
				prefetchNext();
			} ).catch( showRenderError );
		}

		function goTo( page, opts ) {
			var silent = opts && opts.silent;
			page = clamp( parseInt( page, 10 ) || 1, 1, state.numPages );
			var changed = page !== state.page;
			var prevPage = state.page;
			if ( linkSpot && linkSpot.page !== page ) {
				linkSpot = null;
			}
			state.page = page;
			var mode = viewMode();
			var flipCtx = null;
			if ( mode === 'flip' && changed && ! silent && ! state.textView && state.fitMode !== 'none' && ! reducedMotion() && ! slotsMatch( visibleNums() ) ) {
				// beginFlip() thinks in screen terms: +1 turns the right-hand leaf over to the left.
				var turn = page > prevPage ? 1 : -1;
				flipCtx = beginFlip( state.rtl ? -turn : turn );
			}
			var after = function () {
				autoLastTurn = Date.now(); // A turn by hand restarts the slideshow's wait.
				persistLocation();
				if ( changed ) {
					showCurrentThumb();
				}
				if ( changed && ! silent ) {
					if ( mode === 'flip' ) {
						playPageTurnSound();
					}
					dispatchPage();
				}
			};
			if ( state.textView ) {
				updateToolbar();
				after();
				return Promise.resolve();
			}
			if ( mode === 'scroll' && slots.length === state.numPages ) {
				var slot = slots.filter( function ( s ) {
					return s.pageNum === page;
				} )[ 0 ];
				return ( slot ? renderSlot( slot ) : Promise.resolve() ).then( function () {
					scrollSlotIntoView( page );
					updateToolbar();
					after();
				} ).catch( showRenderError );
			}
			return renderCurrent().then( function () {
				if ( flipCtx ) {
					runFlip( flipCtx );
				}
				after();
			} );
		}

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
			stopGlide();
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

		// ----- Auto-flip slideshow ---------------------------------------------
		// Turns the page every few seconds. It waits while the pointer is over the book, the
		// reader has zoomed in, a dialog is open, the book is off screen or the tab is hidden,
		// and a turn by hand restarts the wait. It never starts by itself for a visitor who asks
		// for reduced motion, who can still press play.
		var autoSecs = clamp( parseFloat( container.getAttribute( 'data-autoflip' ) ) || 0, 0, 120 );
		var autoLoop = container.getAttribute( 'data-autoflip-loop' ) === '1';
		var autoTimer = 0;
		var autoLastTurn = 0;
		var autoHover = false;
		var autoSeen = typeof window.IntersectionObserver !== 'function';

		function autoBlocked() {
			if ( autoHover || ! autoSeen || document.hidden || flipBusy || state.textView ) {
				return true;
			}
			if ( state.fitMode === 'none' ) {
				return true; // Zoomed in by the reader.
			}
			return !! ( ( shortcutsModal && ! shortcutsModal.hidden ) || ( shareModal && ! shareModal.hidden ) );
		}

		function autoAtEnd() {
			return viewMode() === 'scroll' ? state.page >= state.numPages : visibleNums().indexOf( state.numPages ) !== -1;
		}

		function autoTick() {
			if ( ! state.autoflip || ! state.pdf ) {
				return;
			}
			var now = Date.now();
			if ( autoBlocked() ) {
				autoLastTurn = now; // Count the full wait again once the reader lets go.
				return;
			}
			if ( now - autoLastTurn < autoSecs * 1000 ) {
				return;
			}
			autoLastTurn = now;
			if ( autoAtEnd() ) {
				if ( autoLoop && state.numPages > 1 ) {
					goTo( 1 );
				} else {
					setAutoflip( false, i18n.autoflipDone || 'Slideshow finished' );
				}
				return;
			}
			nextPage();
		}

		function setAutoflip( on, message ) {
			on = !! on && autoSecs > 0;
			var changed = on !== state.autoflip;
			state.autoflip = on;
			window.clearInterval( autoTimer );
			autoTimer = 0;
			if ( on ) {
				autoLastTurn = Date.now();
				autoTimer = window.setInterval( autoTick, 250 );
			}
			if ( autoflipBtn ) {
				autoflipBtn.classList.toggle( 'is-active', on );
				autoflipBtn.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			}
			if ( shell ) {
				shell.classList.toggle( 'is-autoflip', on );
			}
			if ( changed ) {
				if ( pageLive && message !== '' ) {
					pageLive.textContent = message || ( on ? ( i18n.autoflipOn || 'Slideshow playing' ) : ( i18n.autoflipPaused || 'Slideshow paused' ) );
				}
				dispatchEvent( 'flipset:autoflip', { playing: on, seconds: autoSecs } );
			}
		}

		function toggleAutoflip() {
			if ( autoSecs <= 0 ) {
				return;
			}
			if ( ! state.autoflip && autoAtEnd() && state.numPages > 1 ) {
				goTo( 1 ); // Play again from the start after it has finished.
			}
			setAutoflip( ! state.autoflip );
		}

		if ( autoSecs > 0 ) {
			var autoTarget = shell || container;
			autoTarget.addEventListener( 'pointerenter', function ( e ) {
				autoHover = e.pointerType === 'mouse';
			} );
			autoTarget.addEventListener( 'pointerleave', function () {
				autoHover = false;
			} );
			if ( typeof window.IntersectionObserver === 'function' ) {
				new window.IntersectionObserver( function ( entries ) {
					autoSeen = entries.some( function ( entry ) {
						return entry.isIntersecting;
					} );
				}, { threshold: 0.35 } ).observe( autoTarget );
			}
		}

		function toggleFullscreen() {
			var node = shell || container;
			if ( ! isFs() ) {
				requestFs( node );
			} else {
				exitFs();
			}
		}

		var MAX_PRINT_PAGES = 24;
		var PRINT_TARGET_WIDTH = 1654; // ~A4 at 200 dpi.
		var PRINT_MAX_PIXELS = 16000000;

		/**
		 * Page numbers to print for the current view mode: both sides of a
		 * spread or flip view, the pages visible on screen in scroll view
		 * (capped), or just the current page.
		 */
		function printPageNums() {
			var mode = viewMode();
			if ( mode === 'spread' || mode === 'flip' ) {
				return spreadPages( state.page );
			}
			if ( mode === 'scroll' ) {
				// The pages the reader can actually see, not the ones merely kept loaded.
				var box = pagesEl.getBoundingClientRect();
				var visible = slots
					.filter( function ( s ) {
						var r = s.wrap.getBoundingClientRect();
						return r.bottom > box.top + 1 && r.top < box.bottom - 1;
					} )
					.map( function ( s ) {
						return s.pageNum;
					} )
					.slice( 0, MAX_PRINT_PAGES );
				return visible.length ? visible : [ state.page ];
			}
			return [ state.page ];
		}

		/**
		 * Render one page off-screen at a fixed print resolution, independent of
		 * the on-screen zoom and of canvas virtualization, and resolve a PNG Blob.
		 */
		function renderPageForPrint( pageNum ) {
			return state.pdf.getPage( pageNum ).then( function ( page ) {
				var base = page.getViewport( { scale: 1, rotation: state.rotation } );
				var scale = clamp( PRINT_TARGET_WIDTH / base.width, 0.5, 4 );
				var vp = page.getViewport( { scale: scale, rotation: state.rotation } );
				if ( vp.width * vp.height > PRINT_MAX_PIXELS ) {
					scale *= Math.sqrt( PRINT_MAX_PIXELS / ( vp.width * vp.height ) );
					vp = page.getViewport( { scale: scale, rotation: state.rotation } );
				}
				var canvas = document.createElement( 'canvas' );
				canvas.width = Math.max( 1, Math.floor( vp.width ) );
				canvas.height = Math.max( 1, Math.floor( vp.height ) );
				return page
					.render( { canvas: canvas, viewport: vp } )
					.promise.then( function () {
						return new Promise( function ( resolve, reject ) {
							canvas.toBlob( function ( blob ) {
								canvas.width = 1;
								canvas.height = 1;
								if ( blob ) {
									resolve( blob );
								} else {
									reject( new Error( 'toBlob failed' ) );
								}
							}, 'image/png' );
						} );
					} );
			} );
		}

		function printCurrent() {
			if ( ! state.pdf ) {
				return;
			}
			var nums = printPageNums();
			if ( ! nums.length ) {
				return;
			}

			// Open synchronously so popup blockers allow it; fill it once pages are ready.
			var frame = window.open( '', '_blank' );
			if ( ! frame ) {
				return;
			}
			var urls = [];
			var revoke = function () {
				urls.forEach( function ( u ) {
					window.URL.revokeObjectURL( u );
				} );
				urls = [];
			};
			try {
				frame.document.title = 'Print';
				frame.document.body.textContent = i18n.loading || 'Loading…';
			} catch ( err ) {
				// The new window is not scriptable; the file fallback below handles it.
			}

			dispatchEvent( 'flipset:print', { page: state.page, pages: nums } );

			var chain = Promise.resolve();
			nums.forEach( function ( n ) {
				chain = chain.then( function () {
					if ( frame.closed ) {
						throw new Error( 'print window closed' );
					}
					return renderPageForPrint( n ).then( function ( blob ) {
						urls.push( window.URL.createObjectURL( blob ) );
					} );
				} );
			} );

			chain
				.then( function () {
					var doc = frame.document;
					doc.body.textContent = '';
					var style = doc.createElement( 'style' );
					// break-before on every image except the first avoids a trailing blank sheet.
					style.textContent = 'html,body{margin:0;padding:0}img{display:block;max-width:100%;max-height:98vh;margin:0 auto}img+img{break-before:page;page-break-before:always}';
					doc.head.appendChild( style );
					var pending = urls.length;
					var done = function () {
						pending -= 1;
						if ( pending <= 0 && ! frame.closed ) {
							frame.focus();
							frame.print();
						}
					};
					frame.addEventListener( 'afterprint', revoke );
					urls.forEach( function ( u ) {
						var img = doc.createElement( 'img' );
						img.onload = done;
						img.onerror = done;
						img.src = u;
						doc.body.appendChild( img );
					} );
				} )
				.catch( function () {
					revoke();
					if ( ! frame.closed ) {
						// Let the browser's own PDF viewer print the file.
						frame.location.href = fileUrl;
					}
				} );
		}

		function collectHits( query ) {
			var needle = query.toLowerCase();
			var hits = [];
			var chain = Promise.resolve();
			var n;
			for ( n = 1; n <= state.numPages; n++ ) {
				( function ( pageNum ) {
					chain = chain.then( function () {
						return pageText( pageNum ).then( function ( text ) {
							var c = countNeedle( text, needle );
							var i;
							for ( i = 0; i < c; i++ ) {
								hits.push( pageNum );
							}
						} );
					} );
				} )( n );
			}
			return chain.then( function () {
				return hits;
			} );
		}

		function findInDocument( dir ) {
			var query = findInput ? findInput.value.trim() : '';
			state.query = query;
			if ( ! query || ! state.pdf ) {
				state.findHits = [];
				state.findAt = 0;
				state.findQuery = '';
				highlightAll( '' );
				updateFindStatus();
				return;
			}

			function jump() {
				if ( ! state.findHits.length ) {
					highlightAll( query );
					updateFindStatus();
					dispatchEvent( 'flipset:search', { query: query, hitsCount: 0 } );
					return Promise.resolve();
				}
				if ( dir ) {
					state.findAt = ( state.findAt + dir + state.findHits.length ) % state.findHits.length;
				}
				var page = state.findHits[ state.findAt ];
				return goTo( page ).then( function () {
					highlightAll( query );
					updateFindStatus();
					dispatchEvent( 'flipset:search', { query: query, hitsCount: state.findHits.length, currentHit: state.findAt + 1 } );
				} );
			}

			if ( state.findQuery !== query ) {
				state.findQuery = query;
				state.findAt = 0;
				return collectHits( query ).then( function ( hits ) {
					state.findHits = hits;
					var i = 0;
					for ( ; i < hits.length; i++ ) {
						if ( hits[ i ] >= state.page ) {
							break;
						}
					}
					state.findAt = i < hits.length ? i : 0;
					dir = 0;
					return jump();
				} );
			}
			return jump();
		}

		function clearFind() {
			if ( findInput ) {
				findInput.value = '';
			}
			state.query = '';
			state.findHits = [];
			state.findAt = 0;
			state.findQuery = '';
			highlightAll( '' );
			updateFindStatus();
		}

		function focusFind() {
			if ( toolbar && toolbar.classList.contains && window.matchMedia && window.matchMedia( '(max-width: 720px)' ).matches ) {
				toolbar.classList.add( 'is-more-open' );
				if ( moreBtn ) {
					moreBtn.setAttribute( 'aria-expanded', 'true' );
				}
			}
			if ( findInput ) {
				findInput.focus();
				if ( findInput.select ) {
					findInput.select();
				}
			}
		}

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

		// A small canvas of one page, drawn once and kept. Shared by the thumbnail panel and the
		// page slider's preview.
		function thumbCanvasFor( pageNum ) {
			if ( state.thumbCache[ pageNum ] ) {
				return Promise.resolve( state.thumbCache[ pageNum ] );
			}
			if ( state.thumbPromise[ pageNum ] ) {
				return state.thumbPromise[ pageNum ];
			}
			var promise = state.pdf.getPage( pageNum ).then( function ( page ) {
				var targetW = 96;
				var base = page.getViewport( { scale: 1 } );
				var scale = targetW / base.width;
				var viewport = page.getViewport( { scale: scale } );
				var thumbCanvas = document.createElement( 'canvas' );
				thumbCanvas.width = Math.floor( viewport.width );
				thumbCanvas.height = Math.floor( viewport.height );
				thumbCanvas.setAttribute( 'aria-hidden', 'true' );
				return page.render( {
					canvas: thumbCanvas,
					viewport: viewport,
				} ).promise.then( function () {
					state.thumbCache[ pageNum ] = thumbCanvas;
					return thumbCanvas;
				} );
			} );
			state.thumbPromise[ pageNum ] = promise;
			promise.catch( function () {
				delete state.thumbPromise[ pageNum ];
			} );
			return promise;
		}

		// Page slider under the toolbar: drag to scan the document; a small preview with the page
		// label follows the handle, and the page turns when the handle is let go.
		var scrub = null;

		function updateScrubber() {
			if ( ! scrub ) {
				return;
			}
			scrub.input.max = String( state.numPages );
			scrub.input.value = String( state.page );
			var text = ( i18n.pageStatus || 'Page %1$s of %2$s' )
				.replace( '%1$s', labelFor( state.page ) )
				.replace( '%2$s', String( state.numPages ) );
			scrub.input.setAttribute( 'aria-valuetext', text );
			scrub.input.style.setProperty( '--flipset-scrub-fill', ( state.numPages > 1 ? ( ( state.page - 1 ) / ( state.numPages - 1 ) ) * 100 : 0 ) + '%' );
		}

		function showScrubTip( n ) {
			var tip = scrub.tip;
			var ratio = state.numPages > 1 ? ( n - 1 ) / ( state.numPages - 1 ) : 0;
			if ( state.rtl ) {
				ratio = 1 - ratio; // The slider runs right to left.
			}
			var track = scrub.input.getBoundingClientRect();
			var wrapBox = scrub.wrap.getBoundingClientRect();
			tip.hidden = false;
			scrub.label.textContent = labelFor( n );
			// The handle is about 14px wide, so its centre runs from 7px to width - 7px.
			var x = track.left - wrapBox.left + 7 + ratio * Math.max( 0, track.width - 14 );
			var half = tip.offsetWidth / 2;
			x = Math.max( half, Math.min( wrapBox.width - half, x ) );
			tip.style.left = x + 'px';
			scrub.shown = n;
			if ( ! state.pdf ) {
				return;
			}
			thumbCanvasFor( n ).then( function ( source ) {
				if ( scrub.shown !== n || tip.hidden ) {
					return;
				}
				var ctx = scrub.thumb.getContext( '2d' );
				scrub.thumb.width = source.width;
				scrub.thumb.height = source.height;
				ctx.drawImage( source, 0, 0 );
				scrub.thumb.hidden = false;
				tip.style.left = Math.max( tip.offsetWidth / 2, Math.min( wrapBox.width - tip.offsetWidth / 2, x ) ) + 'px';
			} ).catch( function () {
				return undefined;
			} );
		}

		function hideScrubTip() {
			if ( scrub ) {
				scrub.tip.hidden = true;
				scrub.shown = 0;
			}
		}

		function buildScrubber() {
			var chrome = shell ? $( '.flipset-chrome', shell ) : null;
			if ( scrub || ! chrome || state.numPages < 3 || String( config.scrubber ) === '0' ) {
				return;
			}
			var wrap = document.createElement( 'div' );
			wrap.className = 'flipset-scrub';
			var input = document.createElement( 'input' );
			input.type = 'range';
			input.className = 'flipset-scrub-input';
			input.min = '1';
			input.step = '1';
			input.setAttribute( 'aria-label', i18n.pageSlider || 'Go to page' );
			var tip = document.createElement( 'div' );
			tip.className = 'flipset-scrub-tip';
			tip.hidden = true;
			tip.setAttribute( 'aria-hidden', 'true' );
			var thumb = document.createElement( 'canvas' );
			thumb.className = 'flipset-scrub-thumb';
			thumb.hidden = true;
			var label = document.createElement( 'span' );
			label.className = 'flipset-scrub-label';
			tip.appendChild( thumb );
			tip.appendChild( label );
			wrap.appendChild( input );
			wrap.appendChild( tip );
			chrome.appendChild( wrap );
			chrome.classList.add( 'has-scrub' );
			scrub = { wrap: wrap, input: input, tip: tip, thumb: thumb, label: label, shown: 0, dragging: false };

			input.addEventListener( 'pointerdown', function () {
				scrub.dragging = true;
			} );
			input.addEventListener( 'input', function () {
				var n = Number( input.value );
				if ( scrub.dragging ) {
					showScrubTip( n ); // Preview only; the page turns on release.
				} else {
					goTo( n ); // Arrow keys: turn right away.
				}
			} );
			input.addEventListener( 'change', function () {
				scrub.dragging = false;
				hideScrubTip();
				goTo( Number( input.value ) );
			} );
			[ 'pointerup', 'pointercancel', 'blur' ].forEach( function ( type ) {
				input.addEventListener( type, function () {
					scrub.dragging = false;
					hideScrubTip();
				} );
			} );
			updateScrubber();
		}

		function renderThumbCanvas( btn ) {
			var pageNum = Number( btn.getAttribute( 'data-page' ) );
			var slot = $( '.flipset-thumb-slot', btn );
			if ( ! pageNum || ! slot || ! state.pdf ) {
				return;
			}
			if ( state.thumbCache[ pageNum ] && slot.contains( state.thumbCache[ pageNum ] ) ) {
				return;
			}
			thumbCanvasFor( pageNum ).then( function ( thumbCanvas ) {
				setChildren( slot, thumbCanvas );
				slot.style.minHeight = '';
				// A page shaped unlike the first one still moves the list a little.
				if ( thumbFollow ) {
					showCurrentThumb();
				}
			} ).catch( function () {
				return undefined;
			} );
		}

		function buildThumbs() {
			clearChildren( thumbsPanel );
			if ( thumbObserver && thumbObserver.disconnect ) {
				thumbObserver.disconnect();
			}
			thumbObserver = null;
			if ( typeof window.IntersectionObserver === 'function' ) {
				thumbObserver = new window.IntersectionObserver(
					function ( entries ) {
						entries.forEach( function ( entry ) {
							if ( entry.isIntersecting ) {
								renderThumbCanvas( entry.target );
							}
						} );
					},
					{ root: thumbsPanel, rootMargin: '80px 0px', threshold: 0.01 }
				);
			}
			var n;
			for ( n = 1; n <= state.numPages; n++ ) {
				( function ( pageNum ) {
					var btn = document.createElement( 'button' );
					btn.type = 'button';
					btn.className = 'flipset-thumb';
					btn.setAttribute( 'data-page', String( pageNum ) );
					btn.setAttribute( 'aria-label', ( i18n.pageStatus || 'Page %1$s of %2$s' )
						.replace( '%1$s', String( pageNum ) )
						.replace( '%2$s', String( state.numPages ) ) );
					var slot = document.createElement( 'div' );
					slot.className = 'flipset-thumb-slot';
					var label = document.createElement( 'span' );
					label.className = 'flipset-thumb-label';
					label.textContent = String( pageNum );
					btn.appendChild( slot );
					btn.appendChild( label );
					btn.addEventListener( 'click', function () {
						goTo( pageNum );
					} );
					thumbsPanel.appendChild( btn );
					if ( thumbObserver ) {
						thumbObserver.observe( btn );
					} else {
						renderThumbCanvas( btn );
					}
				} )( n );
			}
			highlightCurrentThumb();
			reserveThumbSpace();
		}

		// Thumbnails are drawn as they scroll into view. Until then each holds the height of the
		// first page, so the list does not grow and push the current page out of sight.
		function reserveThumbSpace() {
			state.pdf.getPage( 1 ).then( function ( page ) {
				var base = page.getViewport( { scale: 1 } );
				var height = Math.floor( ( 96 * base.height ) / base.width ) + 'px';
				$$( '.flipset-thumb-slot', thumbsPanel ).forEach( function ( slot ) {
					if ( ! slot.firstChild ) {
						slot.style.minHeight = height;
					}
				} );
				if ( thumbFollow ) {
					showCurrentThumb();
				}
			} ).catch( function () {
				return undefined;
			} );
		}

		// Reading direction: the embed says 'rtl' or 'ltr', or 'auto' leaves it to the PDF, whose
		// "Direction" viewer preference is R2L for books that read right to left.
		function resolveDirection( pdf ) {
			var want = container.getAttribute( 'data-direction' ) || 'auto';
			if ( want === 'rtl' || want === 'ltr' ) {
				return Promise.resolve( want === 'rtl' );
			}
			if ( ! pdf || typeof pdf.getViewerPreferences !== 'function' ) {
				return Promise.resolve( false );
			}
			return pdf.getViewerPreferences().then( function ( prefs ) {
				return !! prefs && prefs.Direction === 'R2L';
			} ).catch( function () {
				return false;
			} );
		}

		function applyDirection( rtl ) {
			state.rtl = !! rtl;
			if ( ! shell ) {
				return;
			}
			shell.classList.toggle( 'is-rtl', state.rtl );
			if ( state.rtl ) {
				shell.setAttribute( 'dir', 'rtl' );
				// The buttons name their arrow key in the tooltip.
				[ prevBtn, nextBtn ].forEach( function ( btn ) {
					if ( btn && btn.title ) {
						btn.title = btn.title.replace( '←', '\u0000' ).replace( '→', '←' ).replace( '\u0000', '→' );
					}
				} );
				// The guide lists the arrow keys for a book that reads left to right.
				if ( shortcutsModal ) {
					$$( 'kbd', shortcutsModal ).forEach( function ( key ) {
						if ( key.textContent === '→' ) {
							key.textContent = '←';
						} else if ( key.textContent === '←' ) {
							key.textContent = '→';
						}
					} );
				}
			}
		}

		function afterDocumentReady( pdf ) {
			return resolveDirection( pdf ).then( function ( rtl ) {
				applyDirection( rtl );
				return documentReady( pdf );
			} );
		}

		function documentReady( pdf ) {
			state.pdf = pdf;
			state.numPages = pdf.numPages || 1;
			updateToolbar();
			if ( passwordForm ) {
				holdFocus( passwordForm );
				passwordForm.remove();
				passwordForm = null;
				passwordInput = null;
				passwordError = null;
				passwordUpdate = null;
			}
			status.classList.remove( 'is-quiet' );
			holdFocus( status );
			status.remove();
			pagesEl.hidden = false;
			container.setAttribute( 'aria-busy', 'false' );
			buildThumbs();
			buildScrubber();
			revealPanelButton( thumbsBtn );
			if ( pdf.getPageLabels ) {
				pdf.getPageLabels().then( setPageLabels ).catch( function () {
					return undefined;
				} );
			}
			if ( pdf.getOutline ) {
				pdf.getOutline().then( function ( outline ) {
					if ( outline && outline.length ) {
						fillOutline( outline );
						revealPanelButton( tocBtn );
					}
				} ).catch( function () {
					return undefined;
				} );
			}
			dispatchEvent( 'flipset:ready', {
				numPages: state.numPages,
				viewMode: viewMode(),
			} );
			restoreZoom();
			if ( fitBook ) {
				pdf.getPage( 1 ).then( function ( first ) {
					var size = first.getViewport( { scale: 1 } );
					firstPageSize = { w: size.width, h: size.height };
					fitShellToBook();
				} ).catch( function () {
					return undefined;
				} );
			}
			if ( loader ) {
				loader.fill.style.width = '100%';
				loader.bar.classList.remove( 'is-indeterminate' );
				loader.bar.setAttribute( 'aria-valuenow', '100' );
				loader.text.textContent = ( i18n.loadingPct || 'Loading %s…' ).replace( '%s', '100%' );
			}
			return goTo( initialPage(), { silent: true } ).then( function () {
				hideLoader();
				if ( autoSecs > 0 && state.numPages > 1 && ! reducedMotion() ) {
					setAutoflip( true, '' );
				}
			}, function ( err ) {
				hideLoader();
				throw err;
			} );
		}

		function initialPage() {
			var fromAttr = parseInt( container.getAttribute( 'data-page' ), 10 ) || 1;
			if ( container.getAttribute( 'data-hash' ) !== '0' ) {
				var fromHash = pageFromHash();
				if ( fromHash > 0 ) {
					return fromHash;
				}
			}
			if ( fromAttr > 1 ) {
				return fromAttr;
			}
			if ( container.getAttribute( 'data-resume' ) !== '0' ) {
				try {
					var saved = parseInt( window.localStorage.getItem( resumeKey() ), 10 );
					if ( saved > 0 ) {
						return saved;
					}
				} catch ( err ) {
					return fromAttr;
				}
			}
			return fromAttr;
		}

		function onHashChange() {
			if ( container.getAttribute( 'data-hash' ) === '0' || ! state.pdf ) {
				return;
			}
			var p = pageFromHash();
			if ( p > 0 && p !== state.page ) {
				goTo( p );
			}
		}
		window.addEventListener( 'hashchange', onHashChange );

		function showPasswordForm( updatePassword, reason ) {
			if ( loader ) {
				loader.wrap.hidden = true;
			}
			passwordUpdate = updatePassword;
			status.hidden = true;
			pagesEl.hidden = true;
			if ( ! passwordForm ) {
				passwordForm = document.createElement( 'form' );
				passwordForm.className = 'flipset-password';
				passwordForm.setAttribute( 'role', 'form' );

				var prompt = document.createElement( 'p' );
				prompt.className = 'flipset-password-prompt';
				prompt.textContent = i18n.passwordPrompt || 'This document is password-protected.';

				var fieldId = ( container.id || 'flipset' ) + '-password';
				var label = document.createElement( 'label' );
				label.className = 'flipset-sr-only';
				label.setAttribute( 'for', fieldId );
				label.textContent = i18n.passwordLabel || 'Password';

				passwordInput = document.createElement( 'input' );
				passwordInput.type = 'password';
				passwordInput.id = fieldId;
				passwordInput.className = 'flipset-password-input';
				passwordInput.setAttribute( 'autocomplete', 'off' );
				passwordInput.setAttribute( 'aria-required', 'true' );

				var submit = document.createElement( 'button' );
				submit.type = 'submit';
				submit.className = 'flipset-password-submit';
				submit.textContent = i18n.passwordUnlock || 'Unlock';

				passwordError = document.createElement( 'p' );
				passwordError.className = 'flipset-password-error';
				passwordError.setAttribute( 'role', 'alert' );
				passwordError.hidden = true;
				passwordError.textContent = i18n.passwordWrong || 'Incorrect password.';

				passwordForm.appendChild( prompt );
				passwordForm.appendChild( label );
				passwordForm.appendChild( passwordInput );
				passwordForm.appendChild( submit );
				passwordForm.appendChild( passwordError );
				container.appendChild( passwordForm );

				passwordForm.addEventListener( 'submit', function ( e ) {
					e.preventDefault();
					if ( ! passwordUpdate || ! passwordInput ) {
						return;
					}
					var value = passwordInput.value;
					if ( ! value ) {
						return;
					}
					passwordUpdate( value );
				} );
			}
			if ( passwordError ) {
				passwordError.hidden = reason !== passwordReasonIncorrect();
			}
			if ( passwordInput ) {
				passwordInput.value = '';
				passwordInput.focus();
			}
		}

		container.__flipsetGoToPage = function ( page ) {
			return goTo( page );
		};
		container.__flipsetGetPage = function () {
			return state.page;
		};
		container.__flipsetGetRotation = function () {
			return state.rotation;
		};

		if ( downloadBtn ) {
			downloadBtn.addEventListener( 'click', function () {
				dispatchEvent( 'flipset:download', { fileUrl: fileUrl } );
			} );
		}

		if ( tocBtn ) {
			tocBtn.addEventListener( 'click', function () {
				togglePanel( 'toc' );
			} );
		}
		if ( thumbsBtn ) {
			thumbsBtn.addEventListener( 'click', function () {
				togglePanel( 'thumbs' );
			} );
		}
		sideClose.addEventListener( 'click', closePanel );
		if ( themeToggleBtn ) {
			themeToggleBtn.addEventListener( 'click', cycleTheme );
		}
		if ( shortcutsBtn ) {
			shortcutsBtn.addEventListener( 'click', function () {
				openModal( shortcutsModal );
			} );
		}
		if ( shareBtn ) {
			shareBtn.addEventListener( 'click', function () {
				updateShareModal();
				openModal( shareModal );
			} );
		}
		if ( shareCopyBtn ) {
			shareCopyBtn.addEventListener( 'click', copyShareLink );
		}
		if ( sharePageCheck ) {
			sharePageCheck.addEventListener( 'change', updateShareModal );
		}

		trapModalTab( shortcutsModal );
		trapModalTab( shareModal );

		if ( shortcutsModal ) {
			var scClose = $( '.flipset-modal-close', shortcutsModal );
			var scBackdrop = $( '.flipset-modal-backdrop', shortcutsModal );
			if ( scClose ) {
				scClose.addEventListener( 'click', function () {
					closeModal( shortcutsModal );
				} );
			}
			if ( scBackdrop ) {
				scBackdrop.addEventListener( 'click', function () {
					closeModal( shortcutsModal );
				} );
			}
		}

		if ( shareModal ) {
			var shClose = $( '.flipset-modal-close', shareModal );
			var shBackdrop = $( '.flipset-modal-backdrop', shareModal );
			if ( shClose ) {
				shClose.addEventListener( 'click', function () {
					closeModal( shareModal );
				} );
			}
			if ( shBackdrop ) {
				shBackdrop.addEventListener( 'click', function () {
					closeModal( shareModal );
				} );
			}
		}

		if ( prevBtn ) {
			prevBtn.addEventListener( 'click', prevPage );
		}
		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', nextPage );
		}
		if ( pageInput ) {
			pageInput.addEventListener( 'change', function () {
				goTo( pageFromInput( pageInput.value ) );
				updateToolbar(); // Puts the current page back when the text was not a page.
			} );
		}
		if ( zoomInBtn ) {
			zoomInBtn.addEventListener( 'click', function () {
				zoomBy( 0.15 );
			} );
		}
		if ( zoomOutBtn ) {
			zoomOutBtn.addEventListener( 'click', function () {
				zoomBy( -0.15 );
			} );
		}
		if ( fitBtn ) {
			fitBtn.addEventListener( 'click', cycleFit );
		}
		if ( rotateBtn ) {
			rotateBtn.addEventListener( 'click', rotatePage );
		}
		if ( viewBtn ) {
			viewBtn.addEventListener( 'click', cycleView );
		}
		if ( panBtn ) {
			panBtn.addEventListener( 'click', function () {
				setTool( state.tool === 'pan' ? 'select' : 'pan' );
			} );
		}
		if ( textViewBtn ) {
			textViewBtn.addEventListener( 'click', function () {
				setTextView( ! state.textView, true );
			} );
		}
		if ( printBtn ) {
			printBtn.addEventListener( 'click', printCurrent );
		}
		if ( presentBtn ) {
			presentBtn.addEventListener( 'click', function () {
				setPresentation( ! state.presentation );
			} );
		}
		if ( autoflipBtn ) {
			autoflipBtn.addEventListener( 'click', toggleAutoflip );
		}
		if ( fsBtn ) {
			fsBtn.addEventListener( 'click', toggleFullscreen );
		}
		var moreMenu = toolbar ? $( '.flipset-more-menu', toolbar ) : null;
		if ( moreBtn && moreMenu ) {
			var setMenu = function ( open ) {
				moreMenu.hidden = ! open;
				moreBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				moreBtn.classList.toggle( 'is-active', open );
			};
			var menuItems = function () {
				return $$( '.flipset-more-item', moreMenu ).filter( function ( item ) {
					return ! item.disabled && item.offsetParent !== null;
				} );
			};
			var focusItem = function ( index ) {
				var items = menuItems();
				if ( items.length ) {
					items[ ( index + items.length ) % items.length ].focus();
				}
			};
			moreBtn.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
				var open = moreMenu.hidden;
				setMenu( open );
				if ( open && e.detail === 0 ) {
					focusItem( 0 ); // Opened from the keyboard.
				}
			} );
			// The keys of a menu: arrows, Home and End move in it, Esc closes it and nothing else.
			moreBtn.parentNode.addEventListener( 'keydown', function ( e ) {
				if ( 'Escape' === e.key && ! moreMenu.hidden ) {
					e.preventDefault();
					e.stopPropagation();
					setMenu( false );
					moreBtn.focus();
					return;
				}
				var arrow = 'ArrowDown' === e.key || 'ArrowUp' === e.key;
				if ( ! arrow && 'Home' !== e.key && 'End' !== e.key ) {
					return;
				}
				if ( moreMenu.hidden ) {
					if ( ! arrow || e.target !== moreBtn ) {
						return;
					}
					setMenu( true );
				}
				e.preventDefault();
				e.stopPropagation();
				var at = menuItems().indexOf( document.activeElement );
				if ( 'Home' === e.key ) {
					focusItem( 0 );
				} else if ( 'End' === e.key ) {
					focusItem( -1 );
				} else if ( 'ArrowDown' === e.key ) {
					focusItem( at + 1 );
				} else {
					focusItem( at < 0 ? -1 : at - 1 );
				}
			} );
			// Tabbing out of the menu closes it.
			moreBtn.parentNode.addEventListener( 'focusout', function ( e ) {
				if ( ! moreMenu.hidden && e.relatedTarget && ! moreBtn.parentNode.contains( e.relatedTarget ) ) {
					setMenu( false );
				}
			} );
			document.addEventListener( 'click', function ( e ) {
				if ( ! moreMenu.hidden && ! e.target.closest( '.flipset-more-wrap' ) ) {
					setMenu( false );
				}
			} );
			$$( '.flipset-more-item', moreMenu ).forEach( function ( item ) {
				item.addEventListener( 'click', function ( e ) {
					// Picked with the keyboard: the item is about to be hidden, so its button takes over.
					if ( e.detail === 0 && moreMenu.contains( document.activeElement ) ) {
						moreBtn.focus();
					}
					setMenu( false );
				} );
			} );
		}
		var presentTap = null;
		if ( shell ) {
			shell.addEventListener( 'pointerdown', function ( e ) {
				if ( ! state.presentation ) {
					return;
				}
				presentTap = { x: e.clientX, y: e.clientY };
			} );
			shell.addEventListener( 'pointerup', function ( e ) {
				if ( ! state.presentation || ! presentTap ) {
					return;
				}
				var dx = Math.abs( e.clientX - presentTap.x );
				var dy = Math.abs( e.clientY - presentTap.y );
				presentTap = null;
				if ( dx > 12 || dy > 12 ) {
					return;
				}
				if ( e.target && e.target.closest && e.target.closest( '.flipset-chrome, .flipset-side' ) ) {
					return;
				}
				shell.classList.toggle( 'is-present-show' );
			} );
		}

		// Phone bottom bar: the toolbar sits at the bottom edge and slides away a few seconds
		// after the reader starts using the page, so the page gets the whole screen. A tap on
		// the page brings it back (and a second tap hides it); keyboard focus, an open menu,
		// panel or search keep it up. The bar stays put until the first interaction.
		if ( shell && shell.classList.contains( 'has-bottom-bar' ) && toolbar ) {
			( function () {
				var chrome = shell.querySelector( '.flipset-chrome' );
				var hideTimer = null;
				var armed = false;
				var tap = null;
				var phone = window.matchMedia ? window.matchMedia( '(max-width: 720px)' ) : null;

				function isPhone() {
					return !! ( phone && phone.matches );
				}

				// True while something in the bar is in use.
				function barBusy() {
					if ( ! chrome ) {
						return true;
					}
					if ( chrome.contains( document.activeElement ) && document.activeElement !== document.body ) {
						return true;
					}
					if ( toolbar.classList.contains( 'is-more-open' ) || ( moreMenu && ! moreMenu.hidden ) ) {
						return true;
					}
					return !! ( findInput && findInput.value ) || !! $( '.flipset-side:not([hidden])', shell ) || !! $( '[aria-expanded="true"]:not(.flipset-more)', chrome );
				}

				function hideBar() {
					if ( ! isPhone() || state.presentation ) {
						return;
					}
					if ( barBusy() ) {
						scheduleHide();
						return;
					}
					shell.classList.add( 'is-chrome-hidden' );
				}

				function scheduleHide() {
					window.clearTimeout( hideTimer );
					if ( armed && isPhone() ) {
						hideTimer = window.setTimeout( hideBar, 3500 );
					}
				}

				function showBar() {
					shell.classList.remove( 'is-chrome-hidden' );
					scheduleHide();
				}

				// Any use of the viewer starts the countdown; any use of the bar restarts it.
				shell.addEventListener( 'pointerdown', function ( e ) {
					if ( ! isPhone() ) {
						return;
					}
					armed = true;
					if ( e.target && e.target.closest && e.target.closest( '.flipset-chrome' ) ) {
						showBar();
						return;
					}
					tap = { x: e.clientX, y: e.clientY, id: e.pointerId };
					scheduleHide();
				} );
				shell.addEventListener( 'pointerup', function ( e ) {
					var t = tap;
					tap = null;
					if ( ! t || t.id !== e.pointerId || ! isPhone() || state.presentation ) {
						return;
					}
					if ( Math.abs( e.clientX - t.x ) > 12 || Math.abs( e.clientY - t.y ) > 12 ) {
						return; // A swipe or a drag, not a tap.
					}
					if ( e.target && e.target.closest && e.target.closest( '.flipset-chrome, .flipset-side, a, button, input, .flipset-annotation-layer' ) ) {
						return;
					}
					if ( shell.classList.contains( 'is-chrome-hidden' ) ) {
						showBar();
					} else {
						shell.classList.add( 'is-chrome-hidden' );
						window.clearTimeout( hideTimer );
					}
				} );
				shell.addEventListener( 'pointercancel', function () {
					tap = null;
				} );
				shell.addEventListener( 'focusin', function ( e ) {
					if ( e.target && e.target.closest && e.target.closest( '.flipset-chrome' ) ) {
						showBar();
					}
				} );
				shell.addEventListener( 'keydown', function ( e ) {
					if ( e.target && e.target.closest && e.target.closest( '.flipset-chrome' ) ) {
						showBar();
					}
				} );
				// Turning to a wider screen puts the bar back for good.
				var onWidth = function () {
					if ( ! isPhone() ) {
						window.clearTimeout( hideTimer );
						shell.classList.remove( 'is-chrome-hidden' );
					}
				};
				if ( phone && phone.addEventListener ) {
					phone.addEventListener( 'change', onWidth );
				} else if ( phone && phone.addListener ) {
					phone.addListener( onWidth );
				}
			}() );
		}

		if ( findInput ) {
			findInput.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Enter' ) {
					e.preventDefault();
					findInDocument( e.shiftKey ? -1 : 1 );
				} else if ( e.key === 'Escape' ) {
					e.preventDefault();
					if ( state.query ) {
						clearFind();
					} else {
						container.focus( { preventScroll: true } );
					}
				}
			} );
		}
		if ( findNext ) {
			findNext.addEventListener( 'click', function () {
				findInDocument( 1 );
			} );
		}
		if ( findPrev ) {
			findPrev.addEventListener( 'click', function () {
				findInDocument( -1 );
			} );
		}

		var swipeStart = null;
		var didPinch = false;
		var pinchStartDist = 0;
		var pinchStartZoom = 1;
		var pinchRatio = 1;
		var pinchCenter = { x: 0, y: 0 };
		var pan = { active: false, id: -1, x: 0, y: 0, sl: 0, st: 0, moved: 0, samples: [] };
		var panGlide = 0;
		var lastTap = { t: 0, x: 0, y: 0 };
		var tapStart = null;

		// Can the page be dragged? Zoomed in past the pane, in any view but continuous scroll (which
		// scrolls on its own). The hand tool always can.
		function canDragPage() {
			if ( state.tool === 'pan' ) {
				return true;
			}
			if ( state.fitMode !== 'none' || viewMode() === 'scroll' ) {
				return false;
			}
			return pagesEl.scrollWidth > pagesEl.clientWidth + 1 || pagesEl.scrollHeight > pagesEl.clientHeight + 1;
		}

		function stopGlide() {
			if ( panGlide ) {
				window.cancelAnimationFrame( panGlide );
				panGlide = 0;
			}
		}

		// Keep gliding after the finger or mouse lets go, slowing down like something with weight.
		function startGlide( vx, vy ) {
			stopGlide();
			if ( reducedMotion() || Math.abs( vx ) + Math.abs( vy ) < 0.05 ) {
				return;
			}
			var last = 0;
			function step( now ) {
				var dt = last ? Math.min( 48, now - last ) : 16;
				last = now;
				var beforeL = pagesEl.scrollLeft;
				var beforeT = pagesEl.scrollTop;
				pagesEl.scrollLeft = beforeL - vx * dt;
				pagesEl.scrollTop = beforeT - vy * dt;
				if ( pagesEl.scrollLeft === beforeL ) {
					vx = 0; // Hit the edge: no more motion that way.
				}
				if ( pagesEl.scrollTop === beforeT ) {
					vy = 0;
				}
				var slow = Math.exp( -dt / 325 );
				vx *= slow;
				vy *= slow;
				if ( Math.abs( vx ) + Math.abs( vy ) < 0.02 ) {
					panGlide = 0;
					return;
				}
				panGlide = window.requestAnimationFrame( step );
			}
			panGlide = window.requestAnimationFrame( step );
		}

		pagesEl.addEventListener( 'pointerdown', function ( e ) {
			stopGlide();
			if ( pan.active ) {
				endPan( e, true ); // A second finger: a pinch is starting, not a drag.
				return;
			}
			var byHand = state.tool === 'pan' && e.button === 0;
			var byTouch = e.pointerType !== 'mouse' && e.isPrimary && canDragPage();
			if ( ! byHand && ! byTouch ) {
				return;
			}
			pan.active = true;
			pan.id = e.pointerId;
			pan.x = e.clientX;
			pan.y = e.clientY;
			pan.sl = pagesEl.scrollLeft;
			pan.st = pagesEl.scrollTop;
			pan.moved = 0;
			pan.samples = [ { t: e.timeStamp, x: e.clientX, y: e.clientY } ];
			container.classList.add( 'is-panning' );
			if ( pagesEl.setPointerCapture ) {
				pagesEl.setPointerCapture( e.pointerId );
			}
			if ( byHand ) {
				e.preventDefault();
			}
		} );
		pagesEl.addEventListener( 'pointermove', function ( e ) {
			if ( ! pan.active || e.pointerId !== pan.id ) {
				return;
			}
			pan.moved = Math.max( pan.moved, Math.abs( e.clientX - pan.x ) + Math.abs( e.clientY - pan.y ) );
			pagesEl.scrollLeft = pan.sl - ( e.clientX - pan.x );
			pagesEl.scrollTop = pan.st - ( e.clientY - pan.y );
			pan.samples.push( { t: e.timeStamp, x: e.clientX, y: e.clientY } );
			if ( pan.samples.length > 8 ) {
				pan.samples.shift();
			}
		} );
		function endPan( e, cancelled ) {
			if ( ! pan.active ) {
				return;
			}
			pan.active = false;
			container.classList.remove( 'is-panning' );
			var s = pan.samples;
			pan.samples = [];
			if ( cancelled || ! e || s.length < 2 ) {
				return;
			}
			// Speed over the last ~100 ms; a finger that rested before lifting does not glide.
			var end = s[ s.length - 1 ];
			if ( e.timeStamp - end.t > 80 ) {
				return;
			}
			var from = s[ 0 ];
			var i;
			for ( i = s.length - 1; i >= 0; i-- ) {
				if ( end.t - s[ i ].t > 100 ) {
					break;
				}
				from = s[ i ];
			}
			var dt = end.t - from.t;
			if ( dt > 0 ) {
				startGlide( ( end.x - from.x ) / dt, ( end.y - from.y ) / dt );
			}
		}
		pagesEl.addEventListener( 'pointerup', endPan );
		pagesEl.addEventListener( 'pointercancel', function ( e ) {
			endPan( e, true );
		} );
		pagesEl.addEventListener( 'wheel', stopGlide, { passive: true } );

		// A drag that ends on the page is not a click: it must not turn a page of the 3D book.
		pagesEl.addEventListener( 'click', function ( e ) {
			if ( pan.moved > 6 ) {
				pan.moved = 0;
				e.stopImmediatePropagation();
				e.preventDefault();
			}
		}, true );

		// Zoom to a level and keep the spot under the pointer where it was.
		function zoomAround( next, clientX, clientY ) {
			var rect = pagesEl.getBoundingClientRect();
			var px = clientX - rect.left;
			var py = clientY - rect.top;
			var fx = ( pagesEl.scrollLeft + px ) / Math.max( 1, pagesEl.scrollWidth );
			var fy = ( pagesEl.scrollTop + py ) / Math.max( 1, pagesEl.scrollHeight );
			var done = next === null ? fitPage() : setZoom( next );
			return Promise.resolve( done ).then( function () {
				pagesEl.scrollLeft = fx * pagesEl.scrollWidth - px;
				pagesEl.scrollTop = fy * pagesEl.scrollHeight - py;
			} );
		}

		// Double-tap (or double-click with the hand tool): zoom in on the spot, or back to fit.
		function toggleZoomAt( clientX, clientY ) {
			stopGlide();
			return zoomAround( state.fitMode === 'none' ? null : DOUBLE_TAP_ZOOM, clientX, clientY );
		}

		pagesEl.addEventListener( 'dblclick', function ( e ) {
			if ( state.tool === 'pan' ) {
				e.preventDefault();
				toggleZoomAt( e.clientX, e.clientY );
			}
		} );

		pagesEl.addEventListener( 'touchstart', function ( e ) {
			if ( e.touches.length >= 2 ) {
				didPinch = true;
				swipeStart = null;
				pinchStartDist = touchDistance( e.touches[ 0 ], e.touches[ 1 ] );
				pinchStartZoom = state.fitMode === 'none' ? state.zoom : 1;
				pinchRatio = 1;
				var rect = pagesEl.getBoundingClientRect();
				pinchCenter = {
					x: ( ( e.touches[ 0 ].clientX + e.touches[ 1 ].clientX ) / 2 ) - rect.left,
					y: ( ( e.touches[ 0 ].clientY + e.touches[ 1 ].clientY ) / 2 ) - rect.top,
				};
				pagesEl.style.transformOrigin = pinchCenter.x + 'px ' + pinchCenter.y + 'px';
				pagesEl.style.willChange = 'transform';
			} else if ( e.touches.length === 1 && ! didPinch ) {
				tapStart = { x: e.touches[ 0 ].clientX, y: e.touches[ 0 ].clientY, t: Date.now() };
				if ( viewMode() !== 'scroll' && state.tool !== 'pan' && ! canDragPage() ) {
					swipeStart = { x: e.touches[ 0 ].clientX, y: e.touches[ 0 ].clientY };
				}
			}
		}, { passive: true } );

		pagesEl.addEventListener( 'touchmove', function ( e ) {
			if ( e.touches.length >= 2 && pinchStartDist > 0 ) {
				e.preventDefault();
				var dist = touchDistance( e.touches[ 0 ], e.touches[ 1 ] );
				pinchRatio = dist / pinchStartDist;
				if ( pinchRatio && isFinite( pinchRatio ) ) {
					// Phase 1: Hardware-accelerated GPU transform (smooth 60/120 fps, no canvas redraws)
					pagesEl.style.transform = 'scale(' + pinchRatio + ')';
				}
			}
		}, { passive: false } );

		pagesEl.addEventListener( 'touchend', function ( e ) {
			if ( e.touches.length > 0 ) {
				return;
			}
			if ( didPinch ) {
				// Phase 2: Clear GPU transform and perform a single high-resolution canvas redraw
				pagesEl.style.transform = '';
				pagesEl.style.transformOrigin = '';
				pagesEl.style.willChange = '';
				if ( pinchRatio && isFinite( pinchRatio ) && Math.abs( pinchRatio - 1 ) > 0.04 ) {
					setZoom( pinchStartZoom * pinchRatio );
				}
				didPinch = false;
				pinchStartDist = 0;
				pinchRatio = 1;
				swipeStart = null;
				return;
			}
			var tapEnd = tapStart;
			tapStart = null;
			if ( tapEnd && e.changedTouches[ 0 ] ) {
				var tx = e.changedTouches[ 0 ].clientX;
				var ty = e.changedTouches[ 0 ].clientY;
				var now = Date.now();
				var isTap = now - tapEnd.t < 300 && Math.abs( tx - tapEnd.x ) + Math.abs( ty - tapEnd.y ) < 14;
				// In the 3D book a tap on the page turns it, so a double-tap would turn two pages.
				var tapTurns = viewMode() === 'flip' && ! isNarrow();
				var onControl = e.target && e.target.closest && e.target.closest( 'a, button' );
				if ( isTap && ! tapTurns && ! onControl ) {
					if ( now - lastTap.t < 320 && Math.abs( tx - lastTap.x ) + Math.abs( ty - lastTap.y ) < 40 ) {
						lastTap.t = 0;
						swipeStart = null;
						toggleZoomAt( tx, ty );
						return;
					}
					lastTap = { t: now, x: tx, y: ty };
				} else {
					lastTap.t = 0;
				}
			}
			if ( swipeStart && viewMode() !== 'scroll' && state.tool !== 'pan' && ! canDragPage() ) {
				var endX = ( e.changedTouches[ 0 ] && e.changedTouches[ 0 ].clientX ) || swipeStart.x;
				var endY = ( e.changedTouches[ 0 ] && e.changedTouches[ 0 ].clientY ) || swipeStart.y;
				var dx = endX - swipeStart.x;
				var dy = endY - swipeStart.y;
								// Natural horizontal dominant swipe detection (responsive on mobile & tablet)
				var absX = Math.abs( dx );
				var absY = Math.abs( dy );
				if ( absX >= 35 && absX > absY * 1.15 ) {
					// Swiping left turns forward in a book that reads left to right, right in one that reads right to left.
					if ( ( dx < 0 ) !== state.rtl ) {
						nextPage();
					} else {
						prevPage();
					}
				}
			}
			swipeStart = null;
			didPinch = false;
			pinchStartDist = 0;
			pinchRatio = 1;
		}, { passive: true } );

		pagesEl.addEventListener( 'scroll', function () {
			if ( viewMode() === 'scroll' ) {
				updateVisibleScrollPage();
			}
		}, { passive: true } );

		container.addEventListener( 'keydown', function ( e ) {
			if ( ( e.key === 'f' || e.key === 'F' ) && ( e.ctrlKey || e.metaKey ) ) {
				e.preventDefault();
				focusFind();
				return;
			}
			var tag = ( e.target && e.target.tagName ) || '';
			if ( tag === 'INPUT' || tag === 'TEXTAREA' ) {
				return;
			}
			var mode = viewMode();
			if ( e.key === 'Escape' ) {
				if ( shortcutsModal && ! shortcutsModal.hidden ) {
					e.preventDefault();
					closeModal( shortcutsModal );
					return;
				}
				if ( shareModal && ! shareModal.hidden ) {
					e.preventDefault();
					closeModal( shareModal );
					return;
				}
				if ( state.query ) {
					e.preventDefault();
					clearFind();
					return;
				}
				if ( ! side.hidden ) {
					e.preventDefault();
					closePanel();
					return;
				}
				if ( state.presentation ) {
					e.preventDefault();
					setPresentation( false );
					return;
				}
				if ( isFs() ) {
					e.preventDefault();
					exitFs();
				}
				return;
			}
			if ( state.textView && textPanel.contains( e.target ) && [ 'ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' ' ].indexOf( e.key ) !== -1 && ! e.altKey ) {
				return; // Let the browser scroll the text.
			}
			if ( ( e.key === 't' || e.key === 'T' ) && ! e.ctrlKey && ! e.metaKey && ! e.altKey ) {
				e.preventDefault();
				setTextView( ! state.textView, true );
				return;
			}
			if ( e.altKey && e.key === 'ArrowLeft' && jumpBack.length ) {
				e.preventDefault();
				goBackFromJump();
				return;
			}
			if ( e.key === '?' ) {
				e.preventDefault();
				if ( shortcutsModal ) {
					if ( shortcutsModal.hidden ) {
						openModal( shortcutsModal );
					} else {
						closeModal( shortcutsModal );
					}
				}
				return;
			}
			if ( e.key === '/' && ! e.ctrlKey && ! e.metaKey ) {
				e.preventDefault();
				focusFind();
				return;
			}
			if ( e.key === 'd' || e.key === 'D' ) {
				e.preventDefault();
				cycleTheme();
				return;
			}
			if ( ( e.key === 'f' || e.key === 'F' ) && ! e.ctrlKey && ! e.metaKey ) {
				e.preventDefault();
				toggleFullscreen();
				return;
			}
			if ( ( e.key === 's' || e.key === 'S' ) && ! e.ctrlKey && ! e.metaKey && ! e.altKey && autoSecs > 0 ) {
				e.preventDefault();
				toggleAutoflip();
				return;
			}
			if ( ( e.key === 'p' || e.key === 'P' ) && ! e.ctrlKey && ! e.metaKey ) {
				e.preventDefault();
				setPresentation( ! state.presentation );
				return;
			}
			if ( state.presentation && e.key === ' ' ) {
				e.preventDefault();
				if ( e.shiftKey ) {
					prevPage();
				} else {
					nextPage();
				}
				return;
			}
			// A page bigger than the view (zoomed in, or fit to width): the arrows move around it
			// first, and turn the page once that edge is reached. The hand tool does this by drag.
			if ( mode !== 'scroll' && ! e.altKey && ! e.ctrlKey && ! e.metaKey && scrollPageByKey( e.key ) ) {
				e.preventDefault();
				return;
			}
			if ( e.key === 'PageDown' || e.key === 'j' || e.key === 'J' ) {
				e.preventDefault();
				nextPage();
			} else if ( e.key === 'PageUp' || e.key === 'k' || e.key === 'K' ) {
				e.preventDefault();
				prevPage();
			} else if ( e.key === ( state.rtl ? 'ArrowRight' : 'ArrowLeft' ) || ( mode !== 'scroll' && e.key === 'ArrowUp' ) ) {
				e.preventDefault();
				prevPage();
			} else if ( e.key === ( state.rtl ? 'ArrowLeft' : 'ArrowRight' ) || ( mode !== 'scroll' && e.key === 'ArrowDown' ) ) {
				e.preventDefault();
				nextPage();
			} else if ( e.key === '+' || e.key === '=' ) {
				e.preventDefault();
				zoomBy( 0.15 );
			} else if ( e.key === '-' ) {
				e.preventDefault();
				zoomBy( -0.15 );
			} else if ( e.key === '0' ) {
				e.preventDefault();
				cycleFit();
			} else if ( e.key === 'r' || e.key === 'R' ) {
				e.preventDefault();
				rotatePage();
			} else if ( ( e.key === 'h' || e.key === 'H' ) && ! e.ctrlKey && ! e.metaKey ) {
				e.preventDefault();
				setTool( state.tool === 'pan' ? 'select' : 'pan' );
			} else if ( e.key === 'Home' ) {
				e.preventDefault();
				goTo( 1 );
			} else if ( e.key === 'End' ) {
				e.preventDefault();
				goTo( state.numPages );
			}
		} );

		if ( typeof window.ResizeObserver === 'function' ) {
			var resizeTimer = null;
			new window.ResizeObserver( function () {
				window.clearTimeout( resizeTimer );
				resizeTimer = window.setTimeout( function () {
					if ( state.pdf && ! flipBusy ) {
						renderCurrent();
					}
				}, 120 );
			} ).observe( container );
		}

		function onFsChange() {
			if ( ! isFs() && state.presentation ) {
				state.presentation = false;
				if ( shell ) {
					shell.classList.remove( 'is-present' );
					shell.classList.remove( 'is-present-show' );
				}
				if ( presentBtn ) {
					presentBtn.classList.remove( 'is-active' );
					presentBtn.setAttribute( 'aria-checked', 'false' );
				}
			}
			if ( state.pdf ) {
				renderCurrent();
			}
		}
		document.addEventListener( 'fullscreenchange', onFsChange );
		document.addEventListener( 'webkitfullscreenchange', onFsChange );

		function startLoadingDocument() {
			showLoader();
			loadPdfjs().then( openDocument, function ( err ) {
				showLoadError( err );
			} );
		}

		function openDocument() {
			// isEvalSupported:false was the fix for PDF.js CVE-2024-4367 (4.2.67). The bundled
			// PDF.js no longer generates code at all and ignores it; kept so a swapped-in older
			// build stays safe.
			var params = window.Flipset.pdfjsParams( { url: fileUrl, isEvalSupported: false } );
			if ( String( config.progressive ) !== '0' ) {
				// Fetch only the byte ranges a page needs, instead of streaming the whole file
				// first: on a server with range support page 1 shows after the file's index and
				// that page have arrived. Without range support PDF.js downloads it in full.
				params.disableStream = true;
				params.disableAutoFetch = true;
			}
			var loadingTask = pdfjs.getDocument( params );
			activeTask = loadingTask;

			// Stall watchdog: a huge file or a dead connection must never leave a
			// silent viewer. After 20 s without progress, say so (the download keeps
			// going and the message is replaced as soon as data arrives or it fails).
			var stallTimer = null;
			function armStallTimer() {
				window.clearTimeout( stallTimer );
				stallTimer = window.setTimeout( function () {
					if ( status && ! state.pdf && ! passwordForm ) {
						status.hidden = false;
						status.textContent = i18n.slow || 'Still loading… this file is large or the connection is slow.';
						if ( loader ) {
							loader.text.textContent = status.textContent;
						}
					}
				}, 20000 );
			}
			armStallTimer();
			loadingTask.promise.then(
				function () {
					window.clearTimeout( stallTimer );
				},
				function () {
					window.clearTimeout( stallTimer );
				}
			);

			// pdf.js only calls onPassword when it is set on the task; passing it in the
			// getDocument() params is ignored and password PDFs just fail to load.
			loadingTask.onPassword = function ( updatePassword, reason ) {
				window.clearTimeout( stallTimer );
				showPasswordForm( updatePassword, reason );
			};
			if ( loadingTask.onProgress !== undefined ) {
				loadingTask.onProgress = function ( ev ) {
					armStallTimer();
					if ( ev ) {
						setProgress( ev.loaded, ev.total );
					}
				};
			}
			loadingTask.promise.then( afterDocumentReady ).catch( function ( err ) {
				if ( passwordForm ) {
					passwordForm.remove();
					passwordForm = null;
				}
				try {
					loadingTask.destroy();
				} catch ( e ) {
					// Already gone.
				}
				showLoadError( err );
			} );
		}

		// Say what went wrong in plain words and offer a way forward.
		function classifyLoadError( err, crossOrigin ) {
			var name = ( err && err.name ) || '';
			var msg = ( err && err.message ) || '';
			var code = Number( err && err.status ) || 0;
			if ( name === 'InvalidPDFException' ) {
				return 'damaged';
			}
			if ( name === 'FlipsetUnsupportedBrowser' ) {
				return 'browser';
			}
			if ( name === 'MissingPDFException' || ( name === 'ResponseException' && err.missing ) ) {
				return 'notfound';
			}
			if ( name === 'UnexpectedResponseException' || name === 'ResponseException' ) {
				if ( code === 401 || code === 403 ) {
					return 'denied';
				}
				if ( code === 404 || code === 410 ) {
					return 'notfound';
				}
				if ( code >= 500 ) {
					return 'server';
				}
				return code === 0 && crossOrigin ? 'cors' : 'other';
			}
			var netLike = name === 'UnknownErrorException' || name === 'TypeError' || /network|cors|fetch|cross-origin|failed to fetch/i.test( msg );
			if ( netLike && crossOrigin && ! ( window.navigator && window.navigator.onLine === false ) ) {
				return 'cors';
			}
			if ( netLike || ( window.navigator && window.navigator.onLine === false ) ) {
				return 'network';
			}
			return 'other';
		}

		function errorCard( o ) {
			var card = document.createElement( 'div' );
			card.className = 'flipset-cors-card flipset-error-card';

			var icon = document.createElement( 'div' );
			icon.className = 'flipset-cors-icon';
			icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
			card.appendChild( icon );

			var title = document.createElement( 'h4' );
			title.className = 'flipset-cors-title';
			title.textContent = o.title;
			card.appendChild( title );

			var desc = document.createElement( 'p' );
			desc.className = 'flipset-cors-desc';
			desc.textContent = o.desc;
			card.appendChild( desc );

			var actions = document.createElement( 'div' );
			actions.className = 'flipset-error-actions';
			if ( o.onRetry ) {
				var retry = document.createElement( 'button' );
				retry.type = 'button';
				retry.className = 'flipset-cors-btn flipset-retry';
				retry.textContent = i18n.retry || 'Try again';
				retry.addEventListener( 'click', o.onRetry );
				actions.appendChild( retry );
			}
			if ( o.openUrl ) {
				var open = document.createElement( 'a' );
				open.className = 'flipset-cors-btn' + ( o.onRetry ? ' is-secondary' : '' );
				open.href = o.openUrl;
				open.target = '_blank';
				open.rel = 'noopener noreferrer';
				open.textContent = i18n.corsDownload || 'Open / Download PDF directly';
				actions.appendChild( open );
			}
			if ( actions.childNodes.length ) {
				card.appendChild( actions );
			}

			if ( o.hint ) {
				var hint = document.createElement( 'div' );
				hint.className = 'flipset-cors-admin-hint';
				hint.textContent = o.hint;
				card.appendChild( hint );
			}
			return card;
		}

		function showLoadError( err ) {
			hideLoader();
			status.hidden = false;
			pagesEl.hidden = false;

			var crossOrigin = false;
			var remoteDomain = '';
			try {
				var parsedUrl = new URL( fileUrl, window.location.href );
				crossOrigin = parsedUrl.origin !== window.location.origin;
				remoteDomain = parsedUrl.hostname;
			} catch ( e ) {
				crossOrigin = false;
			}

			var kind = classifyLoadError( err, crossOrigin );
			var words = {
				notfound: [ i18n.errNotFoundTitle || 'This PDF was not found', i18n.errNotFoundDesc || 'The file may have been moved or deleted. Try again, or let the site owner know.' ],
				damaged: [ i18n.errDamagedTitle || 'This file is not a readable PDF', i18n.errDamagedDesc || 'It may be damaged, or only part of it was uploaded.' ],
				denied: [ i18n.errDeniedTitle || 'You do not have access to this PDF', i18n.errDeniedDesc || 'The server refused the request. You may need to sign in first.' ],
				server: [ i18n.errServerTitle || 'The server had a problem', i18n.errServerDesc || 'This is usually short-lived. Try again in a moment.' ],
				network: [ i18n.errNetworkTitle || 'Could not reach the file', i18n.errNetworkDesc || 'Check your connection and try again.' ],
				other: [ i18n.error || 'This document could not be loaded.', i18n.errOtherDesc || 'Try again, or open the PDF directly.' ],
				browser: [ i18n.errBrowserTitle || 'This browser cannot show the PDF here', i18n.errBrowserDesc || 'Open the PDF directly, or update your browser to read it on this page.' ]
			};

			status.textContent = '';
			status.setAttribute( 'role', 'alert' );
			status.classList.add( 'flipset-error' );
			if ( kind === 'cors' ) {
				status.classList.add( 'flipset-cors-error' );
				status.appendChild( errorCard( {
					title: i18n.corsTitle || 'Unable to load document (Cross-Origin Restriction)',
					desc: ( i18n.corsDesc || 'This PDF is hosted on an external domain (%s) which restricts cross-origin access.' ).replace( '%s', remoteDomain || 'remote host' ),
					openUrl: fileUrl,
					hint: i18n.corsAdminHint || 'Site Admin: To enable direct embedding, configure Access-Control-Allow-Origin headers on the host server or upload the PDF to your WordPress Media Library.'
				} ) );
			} else {
				status.appendChild( errorCard( {
					title: words[ kind ][ 0 ],
					desc: words[ kind ][ 1 ],
					onRetry: kind === 'browser' ? null : retryLoad,
					openUrl: kind === 'damaged' ? '' : fileUrl
				} ) );
			}

			dispatchEvent( 'flipset:error', { stage: 'load', kind: kind, error: err, isCors: crossOrigin, url: fileUrl } );
			container.setAttribute( 'aria-busy', 'false' );
		}

		function retryLoad() {
			holdFocus( status );
			status.classList.remove( 'flipset-error', 'flipset-cors-error' );
			status.setAttribute( 'role', 'status' );
			status.textContent = i18n.loading || 'Loading document…';
			container.setAttribute( 'aria-busy', 'true' );
			startLoadingDocument();
		}

		var ready = new Promise( function ( resolve ) {
			if ( state.pdf ) {
				resolve();
				return;
			}
			container.addEventListener( 'flipset:ready', function onReady( event ) {
				if ( event.target === container ) {
					container.removeEventListener( 'flipset:ready', onReady );
					resolve();
				}
			} );
		} );

		function whenReady( action ) {
			return ready.then( action ).then( function () {} );
		}

		var isLazy = container.getAttribute( 'data-loading' ) === 'lazy';
		if ( isLazy && typeof window.IntersectionObserver === 'function' ) {
			var lazyPlaceholder = document.createElement( 'div' );
			lazyPlaceholder.className = 'flipset-lazy-placeholder';
			var lazyBtn = document.createElement( 'button' );
			lazyBtn.type = 'button';
			lazyBtn.className = 'flipset-lazy-btn';
			lazyBtn.textContent = i18n.clickToLoad || 'Click to load document';
			lazyPlaceholder.appendChild( lazyBtn );
			container.appendChild( lazyPlaceholder );
			status.hidden = true;

			var lazyObserver = new window.IntersectionObserver( function ( entries ) {
				if ( entries[ 0 ] && entries[ 0 ].isIntersecting ) {
					lazyObserver.disconnect();
					if ( lazyPlaceholder.parentNode ) {
						lazyPlaceholder.remove();
					}
					startLoadingDocument();
				}
			}, { rootMargin: '200px' } );

			lazyObserver.observe( container );

			lazyBtn.addEventListener( 'click', function () {
				lazyObserver.disconnect();
				holdFocus( lazyPlaceholder );
				if ( lazyPlaceholder.parentNode ) {
					lazyPlaceholder.remove();
				}
				startLoadingDocument();
			} );
		} else {
			startLoadingDocument();
		}

		container._flipsetInstance = {
			// Re-skin without remembering the choice (used by the Settings preview).
			setTheme: applyTheme,
			setViewMode: function ( nextMode ) {
				if ( VIEW_MODES.indexOf( nextMode ) !== -1 ) {
					state.viewMode = nextMode;
					container.setAttribute( 'data-view', nextMode );
					retireSlots();
					updateViewButton();
					renderCurrent();
				}
			},
			goTo: goTo,
			// The public API (see Flipset.get below).
			api: {
				goTo: function ( page ) {
					return whenReady( function () {
						return goTo( page );
					} );
				},
				next: function () {
					return whenReady( nextPage );
				},
				prev: function () {
					return whenReady( prevPage );
				},
				zoom: function ( value ) {
					return whenReady( function () {
						if ( value === 'page' ) {
							return fitPage();
						}
						if ( value === 'width' ) {
							return fitWidth();
						}
						var next = parseFloat( value );
						return isFinite( next ) ? setZoom( next ) : null;
					} );
				},
				getPage: function () {
					return state.page;
				},
				getNumPages: function () {
					return state.pdf ? state.numPages : 0;
				},
				getRotation: function () {
					return state.rotation;
				},
				setTextView: function ( on ) {
					return whenReady( function () {
						return setTextView( on, false );
					} );
				},
				isTextView: function () {
					return state.textView;
				},
				ready: function () {
					return ready;
				},
			},
			destroy: function () {
				disconnectPageObserver();
				cancelPrefetch();
				retireSlots();
				// Free the parsed document and its worker; otherwise every rebuild keeps one alive.
				if ( activeTask ) {
					try {
						activeTask.destroy();
					} catch ( e ) {
						// Already gone.
					}
					activeTask = null;
				}
				state.pdf = null;
				if ( scrub && scrub.wrap.parentNode ) {
					scrub.wrap.parentNode.removeChild( scrub.wrap );
				}
				scrub = null;
				clearChildren( container );
				container.removeAttribute( 'data-flipset-bound' );
				delete container._flipsetInstance;
			}
		};
	}

	var viewerObserver = null;

	function init() {
		var containers = Array.prototype.slice.call(
			document.querySelectorAll( '.flipset-viewer[data-file]:not([data-flipset-defer]):not([data-flipset-bound])' )
		);
		if ( ! containers.length ) {
			return;
		}

		if ( typeof window.IntersectionObserver === 'function' ) {
			if ( ! viewerObserver ) {
				viewerObserver = new window.IntersectionObserver(
					function ( entries ) {
						entries.forEach( function ( entry ) {
							if ( entry.isIntersecting ) {
								viewerObserver.unobserve( entry.target );
								var container = entry.target;
								var toolbar = container.id
									? document.querySelector( '.flipset-toolbar[data-target="' + container.id + '"]' )
									: null;
								bindViewer( container, toolbar );
							}
						} );
					},
					{ rootMargin: '300px 0px', threshold: 0.01 }
				);
			}
			containers.forEach( function ( container ) {
				viewerObserver.observe( container );
			} );
		} else {
			containers.forEach( function ( container ) {
				var toolbar = container.id
					? document.querySelector( '.flipset-toolbar[data-target="' + container.id + '"]' )
					: null;
				bindViewer( container, toolbar );
			} );
		}
	}

	window.FlipsetViewer = {
		bind: function ( container ) {
			if ( ! container ) {
				return;
			}
			if ( viewerObserver ) {
				try {
					viewerObserver.unobserve( container );
				} catch ( err ) {
					// Ignore observer error.
				}
			}
			var toolbar = container.id
				? document.querySelector( '.flipset-toolbar[data-target="' + container.id + '"]' )
				: null;
			bindViewer( container, toolbar );
		},
		setViewMode: function ( container, mode ) {
			if ( container && container._flipsetInstance && container._flipsetInstance.setViewMode ) {
				container._flipsetInstance.setViewMode( mode );
			} else if ( container ) {
				container.setAttribute( 'data-view', mode );
				this.rebind( container );
			}
		},
		rebind: function ( container ) {
			if ( container ) {
				if ( container._flipsetInstance && container._flipsetInstance.destroy ) {
					container._flipsetInstance.destroy();
				} else {
					container.removeAttribute( 'data-flipset-bound' );
					clearChildren( container );
				}
				this.bind( container );
			}
		}
	};

	/**
	 * The viewer at, inside or around an element.
	 *
	 * @param {Element|string} target Element, element id or CSS selector.
	 * @return {Element|null} The .flipset-viewer element.
	 */
	function findViewer( target ) {
		var el = target;
		if ( typeof target === 'string' ) {
			try {
				el = document.getElementById( target ) || document.querySelector( target );
			} catch ( err ) {
				return null;
			}
		}
		if ( ! el || ! el.querySelector ) {
			return null;
		}
		if ( el.classList.contains( 'flipset-viewer' ) ) {
			return el;
		}
		return el.querySelector( '.flipset-viewer[data-file]' ) || el.closest( '.flipset-viewer' );
	}

	window.Flipset = window.Flipset || {};

	/**
	 * A handle on one viewer: Flipset.get( el ).goTo( 5 ). A viewer that is still waiting to be
	 * scrolled into view is started. Documented in docs/JS-API.md.
	 *
	 * @param {Element|string} target Element, element id or CSS selector.
	 * @return {Object|null} The handle, or null when there is no Flipset viewer there.
	 */
	window.Flipset.get = function ( target ) {
		var container = findViewer( target );
		if ( ! container || ! container.getAttribute( 'data-file' ) ) {
			return null;
		}
		// A deferred viewer belongs to a lightbox that has not been opened; there is nothing to size it by yet.
		if ( ! container._flipsetInstance && ! container.hasAttribute( 'data-flipset-defer' ) ) {
			window.FlipsetViewer.bind( container );
		}
		if ( ! container._flipsetInstance ) {
			return null;
		}
		// loading="lazy" keeps the file back until the viewer is near the screen; asking for it loads it.
		var lazyButton = container.querySelector( '.flipset-lazy-btn' );
		if ( lazyButton ) {
			lazyButton.click();
		}
		var api =container._flipsetInstance.api;
		var handle = { element: container };
		Object.keys( api ).forEach( function ( name ) {
			handle[ name ] = api[ name ];
		} );
		return handle;
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
