/**
 * Replace the bundled PDF.js with a release from the npm registry.
 *
 * Downloads pdfjs-dist, copies the files Flipset ships into assets/vendor/pdfjs
 * and rewrites bin/vendor-checksums.json, so `npm run verify:vendor` and the
 * build keep guarding them.
 *
 * Usage: node bin/update-pdfjs.js 6.5.438
 *
 * What ships, and why:
 * - modern/ and legacy/: the main library and its worker. The modern build only
 *   runs in current browsers; the loader (assets/js/flipset-pdfjs-loader.js)
 *   picks legacy everywhere else.
 * - wasm/: JPEG 2000, JBIG2 and colour-profile decoders, with their plain
 *   JavaScript fallbacks. QuickJS (form scripting) is left out: Flipset never
 *   runs scripts inside a PDF.
 * - iccs/: the CMYK profile used for colour conversion.
 * PDF.js publishes ES modules as .mjs. They are saved as .js, because many web
 * servers do not send a JavaScript type for .mjs and browsers refuse to run a
 * module served with any other type.
 */
const fs = require( 'fs' );
const path = require( 'path' );
const zlib = require( 'zlib' );
const crypto = require( 'crypto' );
const { untar, download } = require( './verify-vendor' );

const root = path.resolve( __dirname, '..' );
const target = path.join( root, 'assets', 'vendor', 'pdfjs' );

/** Shipped file (relative to assets/vendor/pdfjs) => path inside the npm package. */
const FILES = {
	'modern/pdf.min.js': 'build/pdf.min.mjs',
	'modern/pdf.worker.min.js': 'build/pdf.worker.min.mjs',
	'modern/pdf.renderer.min.js': 'build/pdf.renderer.min.mjs',
	'legacy/pdf.min.js': 'legacy/build/pdf.min.mjs',
	'legacy/pdf.worker.min.js': 'legacy/build/pdf.worker.min.mjs',
	'legacy/pdf.renderer.min.js': 'legacy/build/pdf.renderer.min.mjs',
	'wasm/openjpeg.wasm': 'wasm/openjpeg.wasm',
	'wasm/openjpeg_nowasm_fallback.js': 'wasm/openjpeg_nowasm_fallback.js',
	'wasm/jbig2.wasm': 'wasm/jbig2.wasm',
	'wasm/jbig2_nowasm_fallback.js': 'wasm/jbig2_nowasm_fallback.js',
	'wasm/qcms_bg.wasm': 'wasm/qcms_bg.wasm',
	'wasm/LICENSE_OPENJPEG': 'wasm/LICENSE_OPENJPEG',
	'wasm/LICENSE_PDFJS_OPENJPEG': 'wasm/LICENSE_PDFJS_OPENJPEG',
	'wasm/LICENSE_JBIG2': 'wasm/LICENSE_JBIG2',
	'wasm/LICENSE_PDFJS_JBIG2': 'wasm/LICENSE_PDFJS_JBIG2',
	'wasm/LICENSE_QCMS': 'wasm/LICENSE_QCMS',
	'wasm/LICENSE_PDFJS_QCMS': 'wasm/LICENSE_PDFJS_QCMS',
	'iccs/CGATS001Compat-v2-micro.icc': 'iccs/CGATS001Compat-v2-micro.icc',
	'iccs/LICENSE': 'iccs/LICENSE',
	'LICENSE': 'LICENSE',
};

const INDEX_PHP = "<?php\n/**\n * Prevent directory listing.\n *\n * @package Flipset\n */\n\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n";

async function main() {
	const version = process.argv[ 2 ];
	if ( ! /^\d+\.\d+\.\d+$/.test( version || '' ) ) {
		console.error( 'Usage: node bin/update-pdfjs.js <version>, for example 6.5.438' );
		process.exit( 1 );
	}
	const url = `https://registry.npmjs.org/pdfjs-dist/-/pdfjs-dist-${ version }.tgz`;
	console.log( `Downloading ${ url }` );
	const pkg = untar( zlib.gunzipSync( await download( url ) ) );

	const missing = Object.values( FILES ).filter( ( file ) => ! pkg[ `package/${ file }` ] );
	if ( missing.length ) {
		console.error( `Not in pdfjs-dist ${ version }: ${ missing.join( ', ' ) }` );
		process.exit( 1 );
	}

	// Start clean so files from an older release never linger.
	fs.rmSync( target, { recursive: true, force: true } );
	const manifest = { package: 'pdfjs-dist', version, files: {} };
	Object.keys( FILES ).forEach( ( file ) => {
		const data = pkg[ `package/${ FILES[ file ] }` ];
		const out = path.join( target, file );
		fs.mkdirSync( path.dirname( out ), { recursive: true } );
		fs.writeFileSync( out, data );
		const key = `assets/vendor/pdfjs/${ file }`;
		if ( /\.(js|wasm|icc)$/.test( file ) ) {
			manifest.files[ key ] = {
				upstream: FILES[ file ],
				sha256: crypto.createHash( 'sha256' ).update( data ).digest( 'hex' ),
			};
		}
	} );
	[ '', 'modern', 'legacy', 'wasm', 'iccs' ].forEach( ( dir ) => fs.writeFileSync( path.join( target, dir, 'index.php' ), INDEX_PHP ) );
	fs.writeFileSync(
		path.join( target, 'LICENSE-NOTICE.txt' ),
		`This directory bundles PDF.js by Mozilla, version ${ version }, distributed\n` +
			'under the Apache License 2.0 (see LICENSE). wasm/ holds the OpenJPEG, JBIG2\n' +
			'and qcms decoders PDF.js uses, each with its own license file.\n\n' +
			'Source: https://github.com/mozilla/pdf.js\n' +
			'License: https://www.apache.org/licenses/LICENSE-2.0\n\n' +
			'The files are byte for byte the pdfjs-dist release on npm, renamed from .mjs\n' +
			'to .js; bin/vendor-checksums.json lists each one. Bundled locally per\n' +
			'WordPress.org plugin guidelines, which require plugins not to load\n' +
			'executable code from third-party/remote servers.\n'
	);
	fs.writeFileSync( path.join( __dirname, 'vendor-checksums.json' ), JSON.stringify( manifest, null, '\t' ) + '\n' );
	console.log( `Bundled pdfjs-dist ${ version }: ${ Object.keys( manifest.files ).length } checked files. Update Flipset_Viewer::PDFJS_VERSION too.` );
}

main().catch( ( err ) => {
	console.error( err.message );
	process.exit( 1 );
} );
