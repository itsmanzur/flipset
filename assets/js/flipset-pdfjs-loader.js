/**
 * Loads Flipset's bundled PDF.js when a viewer needs it.
 *
 * PDF.js ships as an ES module, so it is imported on demand instead of being
 * printed as a script tag. Two builds are bundled: "modern" for current
 * browsers and "legacy" (with polyfills) for the rest; the choice is made by
 * testing for the newest built-ins the modern build relies on. If the modern
 * build fails to load anyway, the legacy one is tried.
 *
 * Public, used by every Flipset script that renders PDFs:
 *   Flipset.loadPdfjs()             Promise for the PDF.js library.
 *   Flipset.pdfjsParams( params )   Adds the decoder addresses getDocument() needs.
 *
 * The module also sets window.pdfjsLib; it is put back the way it was, so other
 * plugins never find Flipset's copy, and Flipset never uses theirs.
 *
 * Config: window.FlipsetPdfjs = { version, modern: { lib, worker, renderer }, legacy: { lib, worker, renderer },
 * wasmUrl, iccUrl, workerRender }.
 *
 * workerRender: true (the flipset/worker_rendering filter, off by default) draws pages
 * in the PDF.js renderer worker (an OffscreenCanvas in a background thread) where the
 * browser supports it, so drawing a heavy page does not block scrolling, page turns or
 * typing. PDF.js falls back to drawing on the main thread by itself when the worker is
 * not available or fails to start. Anything but true draws on the main thread.
 */
( function ( w ) {
	'use strict';

	var flipset = ( w.Flipset = w.Flipset || {} );
	if ( flipset.loadPdfjs ) {
		return;
	}
	var pending = null;

	// Read when needed, not when this file runs: an optimizer may move the inline settings after it.
	function settings() {
		return w.FlipsetPdfjs || {};
	}

	/**
	 * Whether this browser has every built-in the modern build calls without a
	 * polyfill (checked against PDF.js 6.5).
	 *
	 * @return {boolean} True when the modern build can run.
	 */
	function modernSupported() {
		try {
			var u8 = w.Uint8Array;
			return (
				typeof Map.prototype.getOrInsertComputed === 'function' &&
				typeof Math.sumPrecise === 'function' &&
				typeof Promise.try === 'function' &&
				typeof Promise.withResolvers === 'function' &&
				typeof u8.fromBase64 === 'function' &&
				typeof u8.prototype.toBase64 === 'function' &&
				typeof u8.prototype.toHex === 'function' &&
				typeof w.URL.parse === 'function' &&
				typeof w.Float16Array === 'function' &&
				typeof w.AbortSignal.any === 'function' &&
				typeof Set.prototype.intersection === 'function' &&
				typeof Array.prototype.toSpliced === 'function' &&
				typeof ArrayBuffer.prototype.transferToFixedLength === 'function' &&
				typeof w.Blob.prototype.bytes === 'function' &&
				typeof w.Response.prototype.bytes === 'function' &&
				typeof w.Iterator === 'function' &&
				typeof w.Iterator.prototype.drop === 'function' &&
				typeof w.structuredClone === 'function'
			);
		} catch ( err ) {
			return false;
		}
	}

	function importBuild( build ) {
		if ( ! build || ! build.lib ) {
			return Promise.reject( new Error( 'Flipset: PDF.js build address missing' ) );
		}
		var hadGlobal = Object.prototype.hasOwnProperty.call( w, 'pdfjsLib' );
		var previous = w.pdfjsLib;
		var restore = function () {
			if ( hadGlobal ) {
				w.pdfjsLib = previous;
			} else {
				try {
					delete w.pdfjsLib;
				} catch ( err ) {
					w.pdfjsLib = undefined;
				}
			}
		};
		return import( build.lib ).then(
			function ( mod ) {
				restore();
				var lib = mod && mod.getDocument ? mod : mod && mod.default;
				if ( ! lib || typeof lib.getDocument !== 'function' ) {
					throw new Error( 'Flipset: PDF.js did not load' );
				}
				lib.GlobalWorkerOptions.workerSrc = build.worker;
				if ( build.renderer && settings().workerRender === true ) {
					lib.GlobalWorkerOptions.rendererSrc = build.renderer;
				}
				return lib;
			},
			function ( err ) {
				restore();
				throw err;
			}
		);
	}

	/**
	 * Load PDF.js once per page; every caller gets the same library.
	 *
	 * @return {Promise} Resolves with the library, rejects when this browser can run neither build.
	 */
	flipset.loadPdfjs = function () {
		if ( pending ) {
			return pending;
		}
		var first = modernSupported() ? importBuild( settings().modern ) : Promise.reject( null );
		pending = first
			.catch( function () {
				return importBuild( settings().legacy );
			} )
			.then(
				function ( lib ) {
					flipset.pdfjsLib = lib;
					return lib;
				},
				function ( err ) {
					var error = new Error( 'Flipset: this browser cannot run PDF.js' );
					error.name = 'FlipsetUnsupportedBrowser';
					error.cause = err;
					throw error;
				}
			);
		return pending;
	};

	/**
	 * Add the decoder locations to getDocument() parameters: images in JPEG 2000
	 * or JBIG2 and colour profiles need them.
	 *
	 * @param {Object} params getDocument() parameters.
	 * @return {Object} The same object.
	 */
	flipset.pdfjsParams = function ( params ) {
		var cfg = settings();
		params = params || {};
		if ( cfg.wasmUrl && ! params.wasmUrl ) {
			params.wasmUrl = cfg.wasmUrl;
		}
		if ( cfg.iccUrl && ! params.iccUrl ) {
			params.iccUrl = cfg.iccUrl;
		}
		if ( cfg.workerRender !== true && params.disableWorkerRendering === undefined ) {
			params.disableWorkerRendering = true;
		}
		return params;
	};
} )( window );
