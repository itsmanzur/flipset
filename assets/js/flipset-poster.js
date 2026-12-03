/**
 * Flipset poster mode.
 *
 * A poster is the PDF's cover, its title and an Open link. Nothing heavy is
 * downloaded until a visitor clicks it: then this script loads the bundled
 * PDF.js and the viewer script (once per page), removes the poster and starts
 * the viewer in place. Without JavaScript the link simply opens the PDF.
 *
 * The same loader opens a lightbox: a dialog that holds a viewer, opened from a button, a cover or a
 * link (lightbox="button|cover|link"). The dialog traps focus, closes on Esc, the backdrop or its
 * close button, locks page scroll, hides the page behind it and gives focus back to what opened it.
 *
 * Links to PDFs that already sit in the page can open the same dialog (opt-in, by class, CSS selector or
 * domain; see FlipsetPosterConfig.links). Nothing is changed unless a rule matches.
 */
( function () {
	'use strict';

	var cfg = window.FlipsetPosterConfig || {};
	var PDFJS_KEY = 'pdfjs-dist/build/pdf';
	var loading = null;

	function loadScript( src ) {
		return new Promise( function ( resolve, reject ) {
			var script = document.createElement( 'script' );
			script.src = src;
			script.async = false;
			script.onload = resolve;
			script.onerror = reject;
			( document.body || document.head ).appendChild( script );
		} );
	}

	/**
	 * Load PDF.js, keeping a private reference to it and putting back any other
	 * copy the page already had (same job as Flipset_Viewer::PDFJS_BEFORE/AFTER).
	 *
	 * @return {Promise} Resolves once Flipset's PDF.js is available.
	 */
	function loadPdfjs() {
		var w = window;
		var flipset = ( w.Flipset = w.Flipset || {} );
		if ( flipset.pdfjsLib ) {
			return Promise.resolve();
		}
		var prev = { g: w.pdfjsLib, u: w[ PDFJS_KEY ] };

		return loadScript( cfg.pdfjs ).then( function () {
			var lib = w.pdfjsLib;
			if ( flipset.pdfjsLib || ! lib || lib === prev.g || lib.version !== cfg.pdfjsVersion ) {
				return;
			}
			flipset.pdfjsLib = lib;
			if ( prev.g ) {
				w.pdfjsLib = prev.g;
			} else {
				try {
					delete w.pdfjsLib;
				} catch ( e ) {
					w.pdfjsLib = undefined;
				}
			}
			if ( prev.u ) {
				w[ PDFJS_KEY ] = prev.u;
			} else {
				try {
					delete w[ PDFJS_KEY ];
				} catch ( e ) {
					w[ PDFJS_KEY ] = undefined;
				}
			}
		} );
	}

	/**
	 * Make sure window.FlipsetViewer exists, loading the scripts the first time.
	 *
	 * @return {Promise} Resolves when the viewer can be bound.
	 */
	function ensureViewer() {
		if ( window.FlipsetViewer ) {
			return Promise.resolve();
		}
		if ( loading ) {
			return loading;
		}
		if ( ! window.FlipsetConfig ) {
			window.FlipsetConfig = cfg.viewerConfig || {};
		}
		loading = loadPdfjs()
			.then( function () {
				return loadScript( cfg.viewer );
			} )
			.then( function () {
				if ( ! window.FlipsetViewer ) {
					throw new Error( 'Flipset viewer did not start' );
				}
			} );
		loading.catch( function () {
			loading = null;
		} );
		return loading;
	}

	function open( poster, link ) {
		if ( poster.classList.contains( 'is-loading' ) ) {
			return;
		}
		var shell = poster.closest( '.flipset-shell' );
		var viewer = shell ? shell.querySelector( '.flipset-viewer[data-flipset-poster]' ) : null;
		if ( ! viewer ) {
			window.location.href = link.href;
			return;
		}

		poster.classList.add( 'is-loading' );
		link.setAttribute( 'aria-busy', 'true' );
		var label = poster.querySelector( '.flipset-poster-btn' );
		var original = label ? label.textContent : '';
		if ( label && cfg.i18n && cfg.i18n.loading ) {
			label.textContent = cfg.i18n.loading;
		}

		ensureViewer().then(
			function () {
				var hadFocus = document.activeElement === link;
				poster.remove();
				shell.classList.remove( 'has-poster' );
				viewer.removeAttribute( 'data-flipset-defer' );
				viewer.removeAttribute( 'data-flipset-poster' );
				// The click was the visitor's request: no second "click to load" step.
				viewer.setAttribute( 'data-loading', 'eager' );
				window.FlipsetViewer.bind( viewer );
				if ( hadFocus ) {
					try {
						viewer.focus( { preventScroll: true } );
					} catch ( e ) {
						viewer.focus();
					}
				}
			},
			function () {
				// The scripts could not load: open the PDF itself instead.
				poster.classList.remove( 'is-loading' );
				link.removeAttribute( 'aria-busy' );
				if ( label ) {
					label.textContent = original;
				}
				window.location.href = link.href;
			}
		);
	}

	function bind( poster ) {
		if ( poster.getAttribute( 'data-flipset-poster-bound' ) ) {
			return;
		}
		poster.setAttribute( 'data-flipset-poster-bound', '1' );
		var link = poster.querySelector( '.flipset-poster-open' );
		if ( ! link ) {
			return;
		}
		link.setAttribute( 'role', 'button' );
		link.addEventListener( 'click', function ( e ) {
			if ( e.defaultPrevented || e.button > 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
				return; // Let "open in new tab" and similar keep working.
			}
			e.preventDefault();
			open( poster, link );
		} );
		link.addEventListener( 'keydown', function ( e ) {
			if ( ' ' === e.key || 'Spacebar' === e.key ) {
				e.preventDefault();
				open( poster, link );
			}
		} );
	}

	// ----- Lightbox ----------------------------------------------------------
	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
	var active = null; // { dialog, opener, hidden: [elements this made inert], pad }

	function visible( el ) {
		return !! ( el.offsetWidth || el.offsetHeight || el.getClientRects().length );
	}

	function focusables( dialog ) {
		return Array.prototype.filter.call( dialog.querySelectorAll( FOCUSABLE ), function ( el ) {
			return visible( el ) && ! el.closest( '[hidden], [inert]' );
		} );
	}

	function bindViewer( dialog ) {
		var viewer = dialog.querySelector( '.flipset-viewer[data-flipset-lightbox]' );
		if ( ! viewer ) {
			return Promise.resolve( null );
		}
		if ( ! viewer.hasAttribute( 'data-flipset-defer' ) ) {
			return Promise.resolve( viewer ); // Bound on an earlier open.
		}
		dialog.classList.add( 'is-loading' );
		return ensureViewer().then(
			function () {
				viewer.removeAttribute( 'data-flipset-defer' );
				viewer.setAttribute( 'data-loading', 'eager' );
				window.FlipsetViewer.bind( viewer );
				dialog.classList.remove( 'is-loading' );
				return viewer;
			},
			function () {
				// The scripts could not load: fall back to the PDF itself.
				dialog.classList.remove( 'is-loading' );
				var opener = active && active.opener;
				closeLightbox( true );
				if ( opener && opener.href ) {
					window.location.href = opener.href;
				}
				return null;
			}
		);
	}

	function openLightbox( dialog, opener ) {
		if ( active ) {
			return;
		}
		// Straight under <body>, so the rest of the page can be set aside as a whole.
		document.body.appendChild( dialog );
		var hidden = [];
		Array.prototype.forEach.call( document.body.children, function ( el ) {
			if ( el !== dialog && ! el.hasAttribute( 'inert' ) && ! /^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test( el.tagName ) ) {
				el.setAttribute( 'inert', '' );
				hidden.push( el );
			}
		} );
		var root = document.documentElement;
		var pad = document.body.style.paddingRight;
		var bar = window.innerWidth - root.clientWidth;
		if ( bar > 0 ) {
			document.body.style.paddingRight = bar + 'px'; // Keep the page from jumping when the scrollbar goes.
		}
		root.classList.add( 'flipset-lightbox-open' );
		dialog.hidden = false;
		active = { dialog: dialog, opener: opener, hidden: hidden, pad: pad };

		var close = dialog.querySelector( '.flipset-lightbox-close' );
		if ( close ) {
			close.focus();
		}
		bindViewer( dialog ).then( function ( viewer ) {
			if ( viewer && active && active.dialog === dialog && ( ! document.activeElement || document.activeElement === close ) ) {
				try {
					viewer.focus( { preventScroll: true } );
				} catch ( e ) {
					viewer.focus();
				}
			}
		} );
		document.dispatchEvent( new CustomEvent( 'flipset:lightbox-open', { detail: { dialog: dialog } } ) );
	}

	function closeLightbox( quiet ) {
		if ( ! active ) {
			return;
		}
		var a = active;
		active = null;
		var fs = document.fullscreenElement || document.webkitFullscreenElement;
		if ( fs && a.dialog.contains( fs ) ) {
			var exit = document.exitFullscreen || document.webkitExitFullscreen;
			if ( exit ) {
				exit.call( document );
			}
		}
		a.dialog.hidden = true;
		a.hidden.forEach( function ( el ) {
			el.removeAttribute( 'inert' );
		} );
		document.body.style.paddingRight = a.pad;
		document.documentElement.classList.remove( 'flipset-lightbox-open' );
		if ( a.opener && document.contains( a.opener ) ) {
			try {
				a.opener.focus( { preventScroll: true } );
			} catch ( e ) {
				a.opener.focus();
			}
		}
		if ( ! quiet ) {
			document.dispatchEvent( new CustomEvent( 'flipset:lightbox-close', { detail: { dialog: a.dialog } } ) );
		}
	}

	function bindLightbox( opener ) {
		if ( opener.getAttribute( 'data-flipset-lightbox-bound' ) ) {
			return;
		}
		opener.setAttribute( 'data-flipset-lightbox-bound', '1' );
		var wrap = opener.closest( '.flipset-lightbox-wrap' );
		var dialog = wrap ? wrap.querySelector( '.flipset-lightbox' ) : null;
		if ( ! dialog ) {
			return;
		}
		opener.setAttribute( 'role', 'button' );
		opener.addEventListener( 'click', function ( e ) {
			if ( e.defaultPrevented || e.button > 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
				return; // Let "open in new tab" and similar keep working.
			}
			e.preventDefault();
			openLightbox( dialog, opener );
		} );
		opener.addEventListener( 'keydown', function ( e ) {
			if ( ' ' === e.key || 'Spacebar' === e.key ) {
				e.preventDefault();
				openLightbox( dialog, opener );
			}
		} );

		bindDialog( dialog );
	}

	function bindDialog( dialog ) {
		if ( dialog.getAttribute( 'data-flipset-dialog-bound' ) ) {
			return;
		}
		dialog.setAttribute( 'data-flipset-dialog-bound', '1' );
		// A click on an empty part of the dialog keeps keyboard focus inside it.
		var panel = dialog.querySelector( '.flipset-lightbox-panel' );
		if ( panel ) {
			panel.setAttribute( 'tabindex', '-1' );
		}
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog || e.target.classList.contains( 'flipset-lightbox-backdrop' ) || e.target.closest( '.flipset-lightbox-close' ) ) {
				closeLightbox();
			}
		} );
	}

	// Listens on the document: when the focused control disappears, focus drops to <body>, and
	// Esc and Tab still have to belong to the open dialog.
	function onLightboxKey( e ) {
		// The viewer takes keys first for its own menu, panels, dialogs and presentation mode.
		if ( ! active || e.defaultPrevented || ( 'Escape' !== e.key && 'Tab' !== e.key ) ) {
			return;
		}
		var dialog = active.dialog;
		if ( ! dialog.contains( e.target ) && e.target !== document.body && e.target !== document.documentElement ) {
			return; // Something else was put on top of the page; its keys are its own.
		}
		if ( 'Escape' === e.key ) {
			e.preventDefault();
			closeLightbox();
			return;
		}
		var list = focusables( dialog );
		if ( ! list.length ) {
			e.preventDefault();
			return;
		}
		var first = list[ 0 ];
		var last = list[ list.length - 1 ];
		var el = document.activeElement;
		var lost = ! dialog.contains( el ) || el.classList.contains( 'flipset-lightbox-panel' );
		if ( e.shiftKey && ( el === first || lost ) ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && ( el === last || ! dialog.contains( el ) ) ) {
			e.preventDefault();
			first.focus();
		}
	}
	document.addEventListener( 'keydown', onLightboxKey );

	// ----- Links to PDFs -----------------------------------------------------
	// Opt-in. A link to a PDF opens in the lightbox when it carries class="flipset-pdf-link" or
	// data-flipset-lightbox, matches the CSS selector, or points at a listed domain. The dialog is
	// built from the <template> that Flipset_Viewer::print_link_lightbox() prints in the footer.
	var linkRules = cfg.links || null;
	var linkDialog = null; // { file, dialog }: the one dialog built for the link opened last.

	function pdfUrl( link ) {
		var url;
		try {
			url = new URL( link.getAttribute( 'href' ) || '', window.location.href );
		} catch ( e ) {
			return null;
		}
		return /^https?:$/.test( url.protocol ) && /\.pdf$/i.test( url.pathname ) ? url : null;
	}

	function domainListed( host, list ) {
		host = String( host ).toLowerCase().replace( /^www\./, '' );
		return list.some( function ( domain ) {
			return host === domain || host.slice( -( domain.length + 1 ) ) === '.' + domain;
		} );
	}

	function linkMatches( link, url ) {
		// Flipset's own links, and links that ask for a download, are left alone.
		if ( link.hasAttribute( 'download' ) || link.closest( '.flipset-wrap, .flipset-lightbox, .flipset-lightbox-wrap, .flipset-poster' ) ) {
			return false;
		}
		if ( link.matches( '.flipset-pdf-link, a[data-flipset-lightbox]' ) ) {
			return true;
		}
		if ( linkRules.selector ) {
			try {
				if ( link.matches( linkRules.selector ) ) {
					return true;
				}
			} catch ( e ) {
				// A selector the browser cannot parse matches nothing.
			}
		}
		return !! ( linkRules.domains && linkRules.domains.length && domainListed( url.hostname, linkRules.domains ) );
	}

	function linkName( link, url ) {
		var text = ( link.textContent || '' ).replace( /\s+/g, ' ' ).trim();
		if ( text ) {
			return text;
		}
		var base = url.pathname.split( '/' ).pop();
		try {
			return decodeURIComponent( base );
		} catch ( e ) {
			return base;
		}
	}

	function buildLinkDialog( link, url ) {
		var tpl = document.getElementById( 'flipset-link-lightbox' );
		var source = tpl && tpl.content ? tpl.content.querySelector( '.flipset-lightbox' ) : null;
		if ( ! source || ! source.querySelector( '.flipset-viewer' ) ) {
			return null;
		}
		var dialog = document.importNode( source, true );
		dialog.querySelector( '.flipset-viewer' ).setAttribute( 'data-file', url.href );
		// The no-script fallback names the template's stand-in file, not this one.
		Array.prototype.forEach.call( dialog.querySelectorAll( 'noscript' ), function ( el ) {
			el.remove();
		} );
		dialog.setAttribute( 'aria-label', ( linkRules.docLabel || '%s' ).replace( '%s', linkName( link, url ) ) );
		bindDialog( dialog );
		return dialog;
	}

	function dropDialog( dialog ) {
		var viewer = dialog.querySelector( '.flipset-viewer' );
		if ( viewer && viewer._flipsetInstance && viewer._flipsetInstance.destroy ) {
			viewer._flipsetInstance.destroy();
		}
		dialog.remove();
	}

	function onLinkClick( e ) {
		if ( e.defaultPrevented || e.button > 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || active ) {
			return; // Let "open in new tab" and similar keep working.
		}
		var link = e.target && e.target.closest ? e.target.closest( 'a[href]' ) : null;
		var url = link ? pdfUrl( link ) : null;
		if ( ! url || ! linkMatches( link, url ) ) {
			return;
		}
		var dialog = linkDialog && linkDialog.file === url.href ? linkDialog.dialog : null;
		if ( ! dialog ) {
			dialog = buildLinkDialog( link, url );
			if ( ! dialog ) {
				return; // No dialog to open: the link works as it always did.
			}
			if ( linkDialog ) {
				dropDialog( linkDialog.dialog );
			}
			linkDialog = { file: url.href, dialog: dialog };
		}
		e.preventDefault();
		openLightbox( dialog, link );
	}

	function initLinks() {
		if ( ! linkRules || initLinks.done ) {
			return;
		}
		initLinks.done = true;
		document.addEventListener( 'click', onLinkClick );
		// Tell assistive technology that these links open a dialog.
		Array.prototype.forEach.call( document.querySelectorAll( 'a[href]' ), function ( link ) {
			var url = pdfUrl( link );
			if ( url && linkMatches( link, url ) ) {
				link.setAttribute( 'aria-haspopup', 'dialog' );
			}
		} );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.flipset-poster' ), bind );
		Array.prototype.forEach.call( document.querySelectorAll( '.flipset-lightbox-open' ), bindLightbox );
		initLinks();
	}

	window.FlipsetPoster = { init: init, closeLightbox: closeLightbox };

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
