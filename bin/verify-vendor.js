/**
 * Check that the bundled PDF.js is exactly the upstream release.
 *
 * Every script, .wasm and .icc file under assets/vendor must be listed in bin/vendor-checksums.json
 * with its SHA-256, and must match it. A changed byte, a missing file or an
 * unlisted script fails the check, so a tampered or half-updated library never
 * reaches a build. npm run build runs this first; CI builds in every job that
 * ships or tests the plugin.
 *
 * Usage: npm run verify:vendor               Compare with the stored checksums.
 *        npm run verify:vendor -- --upstream  Also download the release from the
 *                                             npm registry and compare byte for byte
 *                                             (use when upgrading PDF.js).
 */
const crypto = require( 'crypto' );
const fs = require( 'fs' );
const https = require( 'https' );
const path = require( 'path' );
const zlib = require( 'zlib' );

const root = path.resolve( __dirname, '..' );
const manifestPath = path.join( __dirname, 'vendor-checksums.json' );
const vendorDir = path.join( root, 'assets', 'vendor' );

function sha256( buffer ) {
	return crypto.createHash( 'sha256' ).update( buffer ).digest( 'hex' );
}

function rel( file ) {
	return path.relative( root, file ).replace( /\\/g, '/' );
}

/** Every script, WebAssembly module and colour profile under assets/vendor. */
function vendorScripts( dir ) {
	const out = [];
	fs.readdirSync( dir, { withFileTypes: true } ).forEach( ( entry ) => {
		const full = path.join( dir, entry.name );
		if ( entry.isDirectory() ) {
			out.push( ...vendorScripts( full ) );
		} else if ( /\.(m?js|wasm|icc)$/.test( entry.name ) ) {
			out.push( rel( full ) );
		}
	} );
	return out;
}

/**
 * @return {string[]} Problems found; empty when everything matches.
 */
function verify( manifest ) {
	const problems = [];
	const listed = Object.keys( manifest.files );

	listed.forEach( ( file ) => {
		const full = path.join( root, file );
		if ( ! fs.existsSync( full ) ) {
			problems.push( `${ file }: missing` );
			return;
		}
		const actual = sha256( fs.readFileSync( full ) );
		if ( actual !== manifest.files[ file ].sha256 ) {
			problems.push( `${ file }: SHA-256 is ${ actual }, expected ${ manifest.files[ file ].sha256 }` );
		}
	} );

	vendorScripts( vendorDir )
		.filter( ( file ) => ! listed.includes( file ) )
		.forEach( ( file ) => problems.push( `${ file }: not listed in bin/vendor-checksums.json` ) );

	return problems;
}

function download( url ) {
	return new Promise( ( resolve, reject ) => {
		https
			.get( url, ( res ) => {
				if ( res.statusCode >= 300 && res.statusCode < 400 && res.headers.location ) {
					res.resume();
					resolve( download( res.headers.location ) );
					return;
				}
				if ( res.statusCode !== 200 ) {
					res.resume();
					reject( new Error( `${ url }: HTTP ${ res.statusCode }` ) );
					return;
				}
				const chunks = [];
				res.on( 'data', ( chunk ) => chunks.push( chunk ) );
				res.on( 'end', () => resolve( Buffer.concat( chunks ) ) );
			} )
			.on( 'error', reject );
	} );
}

/** Files of a plain (ustar) tar archive, keyed by path. */
function untar( buffer ) {
	const files = {};
	let offset = 0;
	while ( offset + 512 <= buffer.length ) {
		const header = buffer.subarray( offset, offset + 512 );
		const name = header.toString( 'utf8', 0, 100 ).replace( /\0.*$/s, '' );
		if ( ! name ) {
			break;
		}
		const prefix = header.toString( 'utf8', 345, 500 ).replace( /\0.*$/s, '' );
		const size = parseInt( header.toString( 'utf8', 124, 136 ).replace( /\0.*$/s, '' ).trim() || '0', 8 );
		const type = header.toString( 'utf8', 156, 157 );
		offset += 512;
		if ( type === '0' || type === '\0' || type === '' ) {
			files[ prefix ? `${ prefix }/${ name }` : name ] = buffer.subarray( offset, offset + size );
		}
		offset += Math.ceil( size / 512 ) * 512;
	}
	return files;
}

async function verifyUpstream( manifest ) {
	const url = `https://registry.npmjs.org/${ manifest.package }/-/${ manifest.package }-${ manifest.version }.tgz`;
	console.log( `Downloading ${ url }` );
	const files = untar( zlib.gunzipSync( await download( url ) ) );
	const problems = [];
	Object.keys( manifest.files ).forEach( ( file ) => {
		const upstream = files[ `package/${ manifest.files[ file ].upstream }` ];
		if ( ! upstream ) {
			problems.push( `${ file }: ${ manifest.files[ file ].upstream } not found in the npm package` );
			return;
		}
		const expected = sha256( upstream );
		if ( expected !== manifest.files[ file ].sha256 ) {
			problems.push( `${ file }: upstream SHA-256 is ${ expected }, bin/vendor-checksums.json says ${ manifest.files[ file ].sha256 }` );
		}
	} );
	return problems;
}

async function main() {
	const manifest = JSON.parse( fs.readFileSync( manifestPath, 'utf8' ) );
	const problems = verify( manifest );
	if ( process.argv.includes( '--upstream' ) ) {
		problems.push( ...( await verifyUpstream( manifest ) ) );
	}
	if ( problems.length ) {
		console.error( 'Bundled library check failed:' );
		problems.forEach( ( p ) => console.error( `  - ${ p }` ) );
		process.exit( 1 );
	}
	console.log( `Bundled ${ manifest.package } ${ manifest.version }: ${ Object.keys( manifest.files ).length } files match their checksums.` );
}

module.exports = { verify, untar, download };

if ( require.main === module ) {
	main().catch( ( err ) => {
		console.error( err.message );
		process.exit( 1 );
	} );
}
