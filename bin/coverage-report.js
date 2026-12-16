/**
 * Summarise a PHPUnit Clover coverage file as a Markdown table, core classes first.
 *
 *   node bin/coverage-report.js build/clover.xml
 *
 * Prints Markdown (CI appends it to the run summary). With COVERAGE_MIN set to a number, exits 1
 * when the statement coverage of the core classes together is below it.
 */
const fs = require( 'fs' );
const path = require( 'path' );

// The classes the viewer, the gallery, saved embeds, the REST API and PDF data are built from.
// Admin screens, page builders, WP-CLI and Site Health are reported too, but not counted here.
const CORE = [
	'flipset.php',
	'includes/class-flipset.php',
	'includes/class-flipset-loader.php',
	'includes/class-flipset-viewer.php',
	'includes/class-flipset-embeds.php',
	'includes/class-flipset-library.php',
	'includes/class-flipset-terms.php',
	'includes/class-flipset-rest.php',
	'includes/class-flipset-rest-admin.php',
	'includes/class-flipset-seo.php',
	'includes/class-flipset-a11y.php',
	'includes/class-flipset-thumbnails.php',
	'includes/class-flipset-block.php',
	'includes/class-flipset-bulk.php',
	'includes/class-flipset-autoembed.php',
	'includes/class-flipset-compat.php',
];

const file = process.argv[ 2 ];
if ( ! file || ! fs.existsSync( file ) ) {
	console.error( 'Usage: node bin/coverage-report.js <clover.xml>' );
	process.exit( 2 );
}

const xml = fs.readFileSync( file, 'utf8' );
const root = path.resolve( __dirname, '..' ).replace( /\\/g, '/' ) + '/';
const rows = [];
const fileRe = /<file name="([^"]+)"[^>]*>([\s\S]*?)<\/file>/g;
let match;
while ( ( match = fileRe.exec( xml ) ) ) {
	// Classes come first with their own metrics; the file's own totals are the last ones.
	const all = [ ...match[ 2 ].matchAll( /<metrics\b[^>]*\bstatements="(\d+)"[^>]*\bcoveredstatements="(\d+)"/g ) ];
	const metrics = all.length ? all[ all.length - 1 ] : null;
	if ( ! metrics ) {
		continue;
	}
	let name = match[ 1 ].replace( /\\/g, '/' );
	// Paths in the file are absolute on the machine that ran the tests.
	const at = name.lastIndexOf( '/includes/' );
	if ( name.startsWith( root ) ) {
		name = name.slice( root.length );
	} else if ( at !== -1 ) {
		name = name.slice( at + 1 );
	} else {
		name = path.basename( name );
	}
	rows.push( { name, total: Number( metrics[ 1 ] ), covered: Number( metrics[ 2 ] ) } );
}

if ( ! rows.length ) {
	console.error( 'No files with statement metrics in ' + file );
	process.exit( 2 );
}

const pct = ( covered, total ) => ( total ? ( 100 * covered ) / total : 100 );
const fmt = ( value ) => value.toFixed( 1 ) + '%';
const sum = ( list ) => list.reduce( ( acc, row ) => ( { total: acc.total + row.total, covered: acc.covered + row.covered } ), { total: 0, covered: 0 } );

const core = rows.filter( ( row ) => CORE.includes( row.name ) );
const coreSum = sum( core );
const allSum = sum( rows );
const corePct = pct( coreSum.covered, coreSum.total );
const missing = CORE.filter( ( name ) => ! rows.some( ( row ) => row.name === name ) );

const out = [];
out.push( '## PHPUnit coverage' );
out.push( '' );
out.push( `**Core classes: ${ fmt( corePct ) }** of ${ coreSum.total } statements. All files: ${ fmt( pct( allSum.covered, allSum.total ) ) } of ${ allSum.total }.` );
out.push( '' );
out.push( '| File | Core | Statements | Covered |' );
out.push( '|------|------|-----------:|--------:|' );
rows
	.sort( ( a, b ) => Number( CORE.includes( b.name ) ) - Number( CORE.includes( a.name ) ) || pct( a.covered, a.total ) - pct( b.covered, b.total ) )
	.forEach( ( row ) => {
		out.push( `| \`${ row.name }\` | ${ CORE.includes( row.name ) ? 'yes' : '' } | ${ row.total } | ${ fmt( pct( row.covered, row.total ) ) } |` );
	} );
if ( missing.length ) {
	out.push( '' );
	out.push( 'Core files with no coverage data: ' + missing.map( ( name ) => '`' + name + '`' ).join( ', ' ) );
}

const min = parseFloat( process.env.COVERAGE_MIN || '' );
if ( Number.isFinite( min ) ) {
	out.push( '' );
	out.push( corePct >= min ? `Above the minimum of ${ min }%.` : `**Below the minimum of ${ min }%.**` );
}

console.log( out.join( '\n' ) );
if ( Number.isFinite( min ) && corePct < min ) {
	process.exit( 1 );
}
