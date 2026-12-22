/**
 * Flipset's own copy of PDF.js, loaded on demand by flipset-pdfjs-loader.js.
 */
// Flipset's own PDF.js. It is an ES module loaded on demand by
// flipset-pdfjs-loader.js; set once the first document starts loading.
export var pdfjs = null;

export function loadPdfjs() {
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
