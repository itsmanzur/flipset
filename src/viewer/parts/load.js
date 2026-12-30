/**
 * Viewer: Opening the file, load errors, lazy loading, resizing and the viewer's API.
 */
import { VIEW_MODES, config } from '../config.js';
import { loadPdfjs, pdfjs } from '../pdfjs.js';
import { clearChildren } from '../utils.js';
import { createImageDocument, readImages } from '../image-document.js';

/**
 * Opening the file, load errors, lazy loading, resizing and the viewer's API.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupLoad( viewer ) {
	var container = viewer.container;
	var afterDocumentReady = viewer.afterDocumentReady;
	var applyTheme = viewer.applyTheme;
	var cancelPrefetch = viewer.cancelPrefetch;
	var disconnectPageObserver = viewer.disconnectPageObserver;
	var dispatchEvent = viewer.dispatchEvent;
	var fileUrl = viewer.fileUrl;
	var fitPage = viewer.fitPage;
	var fitWidth = viewer.fitWidth;
	var goTo = viewer.goTo;
	var hideLoader = viewer.hideLoader;
	var holdFocus = viewer.holdFocus;
	var i18n = viewer.i18n;
	var isFs = viewer.isFs;
	var nextPage = viewer.nextPage;
	var pagesEl = viewer.pagesEl;
	var presentBtn = viewer.presentBtn;
	var prevPage = viewer.prevPage;
	var renderCurrent = viewer.renderCurrent;
	var retireSlots = viewer.retireSlots;
	var setProgress = viewer.setProgress;
	var setTextView = viewer.setTextView;
	var setZoom = viewer.setZoom;
	var shell = viewer.shell;
	var showLoader = viewer.showLoader;
	var showPasswordForm = viewer.showPasswordForm;
	var state = viewer.state;
	var status = viewer.status;
	var updateViewButton = viewer.updateViewButton;
	viewer.errorCard = errorCard;

	if ( typeof window.ResizeObserver === 'function' ) {
		var resizeTimer = null;
		new window.ResizeObserver( function () {
			window.clearTimeout( resizeTimer );
			resizeTimer = window.setTimeout( function () {
				if ( state.pdf && ! viewer.flipBusy ) {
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
		// A flipbook made of images: no PDF.js, the pages are the pictures.
		var images = readImages( container );
		if ( images ) {
			var doc = createImageDocument( images );
			viewer.activeTask = doc;
			Promise.resolve( doc ).then( afterDocumentReady ).catch( showLoadError );
			return;
		}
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
		viewer.activeTask = loadingTask;

		// Stall watchdog: a huge file or a dead connection must never leave a
		// silent viewer. After 20 s without progress, say so (the download keeps
		// going and the message is replaced as soon as data arrives or it fails).
		var stallTimer = null;
		function armStallTimer() {
			window.clearTimeout( stallTimer );
			stallTimer = window.setTimeout( function () {
				if ( status && ! state.pdf && ! viewer.passwordForm ) {
					status.hidden = false;
					status.textContent = i18n.slow || 'Still loading… this file is large or the connection is slow.';
					if ( viewer.loader ) {
						viewer.loader.text.textContent = status.textContent;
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
			if ( viewer.passwordForm ) {
				viewer.passwordForm.remove();
				viewer.passwordForm = null;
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
			find: function ( text ) {
				return ready.then( function () {
					return viewer.findText( text );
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
			if ( viewer.activeTask ) {
				try {
					viewer.activeTask.destroy();
				} catch ( e ) {
					// Already gone.
				}
				viewer.activeTask = null;
			}
			state.pdf = null;
			if ( viewer.scrub && viewer.scrub.wrap.parentNode ) {
				viewer.scrub.wrap.parentNode.removeChild( viewer.scrub.wrap );
			}
			viewer.scrub = null;
			clearChildren( container );
			container.removeAttribute( 'data-flipset-bound' );
			delete container._flipsetInstance;
		}
	};
}
