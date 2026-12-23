/**
 * Build minified copies of Flipset's scripts and stylesheets.
 *
 * The viewer is written as ES modules in src/viewer, and the Flipset Viewer block's editor
 * side as ES modules with JSX in src/blocks/viewer. Each is bundled into one classic script
 * under the name it always had (assets/js/flipset-viewer.js, assets/js/flipset-block.js), so
 * cache and optimisation plugins see the same files. The bundles are kept in git (a checkout
 * runs without a build); `npm run build -- --check` fails when one is out of date.
 *
 * For every readable file in assets/js and assets/css, writes NAME.min.js (or .min.css)
 * and a source map NAME.min.js.map next to it. The readable files stay the source of
 * truth and ship in the release zip too, so the code on WordPress.org stays readable.
 * PHP picks the .min file when it exists (Flipset::asset_url()), or the readable one
 * when SCRIPT_DEBUG is on. The bundled PDF.js in assets/vendor is left alone, but its
 * checksums are verified first (bin/verify-vendor.js) and a mismatch stops the build.
 *
 * Usage: npm run build              Build every file.
 *        npm run build -- --check   Only check that the bundles in assets/js match src/.
 *        npm run build -- --clean   Remove the built files instead.
 */
const fs = require( 'fs' );
const path = require( 'path' );
const esbuild = require( 'esbuild' );

const root = path.resolve( __dirname, '..' );
const dirs = [
	{ dir: path.join( root, 'assets', 'js' ), ext: '.js' },
	{ dir: path.join( root, 'assets', 'css' ), ext: '.css' },
];

// Browsers WordPress supports; esbuild never adds newer syntax than this.
const target = [ 'es2017', 'chrome80', 'firefox78', 'safari13', 'edge80' ];

// Scripts bundled from ES modules: entry point -> output in assets/js.
// `mangle`: the minified file may shorten the viewer object's property names (viewerProps()).
// `jsx`: the modules use JSX, written as wp.element.createElement (imported as createElement).
const bundles = [
	{
		entry: path.join( root, 'src', 'viewer', 'index.js' ),
		out: path.join( root, 'assets', 'js', 'flipset-viewer.js' ),
		name: 'Flipset front-end viewer',
		mangle: true,
	},
	{
		entry: path.join( root, 'src', 'blocks', 'viewer', 'index.js' ),
		out: path.join( root, 'assets', 'js', 'flipset-block.js' ),
		name: 'Flipset Viewer block, editor side',
		jsx: true,
	},
];

function bundleBanner( b ) {
	const from = path.relative( root, path.dirname( b.entry ) ).replace( /\\/g, '/' );
	return (
		'/**\n' +
		' * ' + b.name + '.\n' +
		' *\n' +
		' * Built from the ES modules in ' + from + ' by npm run build (bin/build-assets.js).\n' +
		' * Edit those files, not this one.\n' +
		' */'
	);
}

function bundleOptions( b ) {
	const options = {
		entryPoints: [ b.entry ],
		bundle: true,
		format: 'iife',
		platform: 'browser',
		charset: 'utf8',
		legalComments: 'none',
		target,
		logLevel: 'warning',
	};
	if ( b.jsx ) {
		options.loader = { '.js': 'jsx' };
		options.jsx = 'transform';
		options.jsxFactory = 'createElement';
		options.jsxFragment = 'Fragment';
	}
	return options;
}

/**
 * The readable bundle. ES modules are always strict; a classic script is not, so the
 * bundle gets 'use strict' inside its wrapper (never at the top of the file, where it
 * would reach other scripts that an optimisation plugin joins to it).
 *
 * @param {Object} b Bundle from the list above.
 * @return {string} The script.
 */
function readableBundle( b ) {
	const result = esbuild.buildSync( Object.assign( bundleOptions( b ), { write: false } ) );
	const js = result.outputFiles[ 0 ].text;
	const opener = '(() => {\n';
	if ( ! js.startsWith( opener ) ) {
		throw new Error( 'Unexpected bundle wrapper in ' + b.entry );
	}
	return bundleBanner( b ) + '\n' + opener + '  "use strict";\n' + js.slice( opener.length );
}

function checkBundles() {
	const stale = bundles.filter( ( b ) => ! fs.existsSync( b.out ) || fs.readFileSync( b.out, 'utf8' ) !== readableBundle( b ) );
	stale.forEach( ( b ) => console.error( `${ path.relative( root, b.out ).replace( /\\/g, '/' ) } is out of date: run npm run build.` ) );
	return ! stale.length;
}

function buildBundles() {
	bundles.forEach( ( b ) => {
		fs.writeFileSync( b.out, readableBundle( b ) );
		console.log( `${ path.relative( root, b.out ).replace( /\\/g, '/' ) }  bundled from ${ path.relative( root, path.dirname( b.entry ) ).replace( /\\/g, '/' ) }` );
	} );
}

function bundleFor( src ) {
	return bundles.find( ( b ) => path.resolve( b.out ) === path.resolve( src ) );
}

/**
 * Properties of the viewer's shared object (see src/viewer/bind-viewer.js) that the
 * minified file may shorten. Minifiers keep property names, and the parts reach each
 * other through hundreds of viewer.someLongName lookups. A name is only shortened when
 * the bundle never uses it for anything else: as a property of another object (the DOM,
 * PDF.js, the public API), an object key, or a string. Renaming it then cannot change
 * what the code does.
 *
 * @param {string} js The readable bundle.
 * @return {RegExp|undefined} Names to shorten, for esbuild's mangleProps.
 */
function viewerProps( js ) {
	const viaViewer = new Set();
	const elsewhere = new Set();
	for ( const m of js.matchAll( /([\w$-]*)\.([A-Za-z_$][\w$]*)/g ) ) {
		( m[ 1 ] === 'viewer' ? viaViewer : elsewhere ).add( m[ 2 ] );
	}
	for ( const m of js.matchAll( /([A-Za-z_$][\w$]*)\s*:/g ) ) {
		elsewhere.add( m[ 1 ] );
	}
	// Shorthand keys: esbuild prints { page: page } as { page }. This also catches list
	// items and arguments, which only keeps a few more names long.
	for ( const m of js.matchAll( /[{,]\s*([A-Za-z_$][\w$]*)\s*(?=[,}])/g ) ) {
		elsewhere.add( m[ 1 ] );
	}
	for ( const m of js.matchAll( /["'`]([A-Za-z_$][\w$]*)["'`]/g ) ) {
		elsewhere.add( m[ 1 ] );
	}
	const safe = Array.from( viaViewer ).filter( ( name ) => ! elsewhere.has( name ) );
	if ( ! safe.length ) {
		return undefined;
	}
	return new RegExp( '^(' + safe.map( ( name ) => name.replace( /\$/g, '\\$' ) ).join( '|' ) + ')$' );
}

function isBuilt( name ) {
	return /\.min\.(js|css)(\.map)?$/.test( name );
}

function sources() {
	const list = [];
	dirs.forEach( ( { dir, ext } ) => {
		fs.readdirSync( dir )
			.filter( ( name ) => name.endsWith( ext ) && ! isBuilt( name ) )
			.sort()
			.forEach( ( name ) => list.push( path.join( dir, name ) ) );
	} );
	return list;
}

function clean() {
	let removed = 0;
	dirs.forEach( ( { dir } ) => {
		fs.readdirSync( dir )
			.filter( isBuilt )
			.forEach( ( name ) => {
				fs.rmSync( path.join( dir, name ) );
				removed++;
			} );
	} );
	console.log( `Removed ${ removed } built files.` );
}

function build() {
	let before = 0;
	let after = 0;
	sources().forEach( ( src ) => {
		const ext = path.extname( src );
		const out = src.slice( 0, -ext.length ) + '.min' + ext;
		const bundle = bundleFor( src );
		esbuild.buildSync(
			Object.assign(
				bundle
					? Object.assign( bundleOptions( bundle ), bundle.mangle ? { mangleProps: viewerProps( fs.readFileSync( src, 'utf8' ) ) } : {} )
					: {
						entryPoints: [ src ],
						bundle: false,
						legalComments: 'none',
						charset: 'utf8',
						target,
						logLevel: 'warning',
					},
				{
					outfile: out,
					minify: true,
					sourcemap: 'linked',
					// The readable files ship too (src/ for a bundle), so the map only points at them.
					sourcesContent: false,
				}
			)
		);
		const a = fs.statSync( src ).size;
		const b = fs.statSync( out ).size;
		before += a;
		after += b;
		console.log(
			`${ path.relative( root, out ).replace( /\\/g, '/' ) }  ${ ( a / 1024 ).toFixed( 1 ) } KB -> ${ ( b / 1024 ).toFixed( 1 ) } KB`
		);
	} );
	console.log( `Total ${ ( before / 1024 ).toFixed( 1 ) } KB -> ${ ( after / 1024 ).toFixed( 1 ) } KB` );
}

if ( process.argv.includes( '--clean' ) ) {
	clean();
} else if ( process.argv.includes( '--check' ) ) {
	if ( ! checkBundles() ) {
		process.exit( 1 );
	}
	console.log( 'Bundles are up to date.' );
} else {
	const problems = require( './verify-vendor' ).verify( require( './vendor-checksums.json' ) );
	if ( problems.length ) {
		console.error( 'Bundled library check failed (see bin/verify-vendor.js):' );
		problems.forEach( ( p ) => console.error( `  - ${ p }` ) );
		process.exit( 1 );
	}
	buildBundles();
	build();
}
