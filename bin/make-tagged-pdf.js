/**
 * Write tests/fixtures/tagged.pdf: a three-page tagged PDF (structure tree,
 * marked content, language) with an internal link, an external link, a list,
 * a table and a figure with alternative text. The end-to-end tests use it for
 * jump links and the text view; it is small and every byte is made here.
 *
 * Usage: node bin/make-tagged-pdf.js
 */
const fs = require( 'fs' );
const path = require( 'path' );

const OUT = path.resolve( __dirname, '../tests/fixtures/tagged.pdf' );
const W = 595;
const H = 842;

const objects = [];
const add = ( body ) => objects.push( body ) && objects.length;
const ref = ( n ) => `${ n } 0 R`;
const pdfString = ( s ) => '(' + String( s ).replace( /[\\()]/g, ( ch ) => '\\' + ch ) + ')';

const catalog = add( null );
const pagesObj = add( null );
const root = add( null );
const docElem = add( null );
const f1 = add( '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>' );
const f2 = add( '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>' );

/** Three pages; each collects marked-content drawing and its structure elements. */
const pages = [ 0, 1, 2 ].map( ( i ) => ( {
	index: i,
	obj: add( null ),
	ops: [],
	mcids: [], // MCID -> structure element object number.
	annots: [],
} ) );

const docKids = [];

/** A structure element; kids are MCIDs, object refs or other elements. */
function elem( type, parent, page, extra ) {
	const n = add( null );
	const e = { n, type, parent, page, kids: [], extra: extra || '' };
	elems.push( e );
	return e;
}
const elems = [];

/** Text drawn inside one marked-content sequence that belongs to element e. */
function text( page, e, x, y, str, size, bold ) {
	const mcid = page.mcids.length;
	page.mcids.push( e.n );
	e.kids.push( mcid );
	page.ops.push(
		`/${ e.type } << /MCID ${ mcid } >> BDC BT /${ bold ? 'F2' : 'F1' } ${ size } Tf 0.1 0.12 0.15 rg ${ x } ${ y } Td ${ pdfString( str ) } Tj ET EMC`
	);
}

function block( type, page, parent ) {
	const e = elem( type, parent ? parent.n : docElem, page );
	( parent ? parent.kids : docKids ).push( e );
	return e;
}

let nextStructParent = pages.length;
function link( page, parent, x, y, str, action ) {
	const e = block( 'Link', page, parent );
	text( page, e, x, y, str, 12 );
	const width = str.length * 6.2;
	const sp = nextStructParent++;
	const annot = add(
		`<< /Type /Annot /Subtype /Link /Rect [${ x - 2 } ${ y - 4 } ${ x + width } ${ y + 13 }] /Border [0 0 0] /StructParent ${ sp } ${ action } >>`
	);
	page.annots.push( annot );
	e.kids.push( `<< /Type /OBJR /Obj ${ ref( annot ) } /Pg ${ ref( page.obj ) } >>` );
	page.extraParents = page.extraParents || [];
	page.extraParents.push( [ sp, e.n ] );
	return e;
}

const [ p1, p2, p3 ] = pages;

// Page 1: heading, paragraph, internal link, list.
text( p1, block( 'H1', p1 ), 56, 760, 'Tagged sample', 28, true );
text( p1, block( 'P', p1 ), 56, 720, 'This file has tags, so a reader can follow its structure.', 12 );
const para = block( 'P', p1 );
text( p1, para, 56, 690, 'The table is near the bottom of the last page.', 12 );
link( p1, null, 56, 660, 'Jump to the table on page 3', `/Dest [${ ref( p3.obj ) } /XYZ 0 330 null]` );
const list = block( 'L', p1 );
[ 'First point', 'Second point' ].forEach( ( item, i ) => {
	const li = block( 'LI', p1, list );
	text( p1, block( 'LBody', p1, li ), 72, 610 - i * 22, '- ' + item, 12 );
} );

// Page 2: heading, paragraph, external link.
text( p2, block( 'H2', p2 ), 56, 760, 'Second page', 22, true );
text( p2, block( 'P', p2 ), 56, 720, 'A page in the middle, with a link that leaves the document.', 12 );
link( p2, null, 56, 690, 'Visit example.org', '/A << /S /URI /URI (https://example.org/) >>' );

// Page 3: filler at the top, a figure, the table lower down.
text( p3, block( 'P', p3 ), 56, 760, 'The last page starts here. The table is further down.', 12 );
const fig = block( 'Figure', p3 );
fig.extra = '/Alt (A teal circle)';
{
	const mcid = p3.mcids.length;
	p3.mcids.push( fig.n );
	fig.kids.push( mcid );
	p3.ops.push( `/Figure << /MCID ${ mcid } >> BDC 0.05 0.37 0.4 rg 300 560 m 300 615 255 660 200 660 c 145 660 100 615 100 560 c 100 505 145 460 200 460 c 255 460 300 505 300 560 c f EMC` );
}
text( p3, block( 'H2', p3 ), 56, 320, 'Table', 22, true );
const table = block( 'Table', p3 );
[ [ 'TH', 'Name', 'Pages' ], [ 'TD', 'Report', '12' ] ].forEach( ( [ cell, a, b ], r ) => {
	const tr = block( 'TR', p3, table );
	const y = 280 - r * 24;
	text( p3, block( cell, p3, tr ), 56, y, a, 12, 'TH' === cell );
	text( p3, block( cell, p3, tr ), 220, y, b, 12, 'TH' === cell );
} );

// Structure element bodies.
elems.forEach( ( e ) => {
	const kids = e.kids.map( ( k ) => ( typeof k === 'number' ? String( k ) : typeof k === 'string' ? k : ref( k.n ) ) );
	objects[ e.n - 1 ] = `<< /Type /StructElem /S /${ e.type } /P ${ ref( e.parent ) } /Pg ${ ref( e.page.obj ) } /K [${ kids.join( ' ' ) }] ${ e.extra } >>`;
} );
objects[ docElem - 1 ] = `<< /Type /StructElem /S /Document /P ${ ref( root ) } /K [${ docKids.map( ( e ) => ref( e.n ) ).join( ' ' ) }] >>`;

const nums = [];
pages.forEach( ( p ) => nums.push( `${ p.index } [${ p.mcids.map( ref ).join( ' ' ) }]` ) );
pages.forEach( ( p ) => ( p.extraParents || [] ).forEach( ( [ sp, n ] ) => nums.push( `${ sp } ${ ref( n ) }` ) ) );
objects[ root - 1 ] = `<< /Type /StructTreeRoot /K [${ ref( docElem ) }] /ParentTree << /Nums [${ nums.join( ' ' ) }] >> /ParentTreeNextKey ${ nextStructParent } >>`;

pages.forEach( ( p ) => {
	const stream = p.ops.join( '\n' );
	const content = add( `<< /Length ${ Buffer.byteLength( stream, 'latin1' ) } >>\nstream\n${ stream }\nendstream` );
	objects[ p.obj - 1 ] =
		`<< /Type /Page /Parent ${ ref( pagesObj ) } /MediaBox [0 0 ${ W } ${ H }] /Contents ${ ref( content ) }` +
		` /Resources << /Font << /F1 ${ ref( f1 ) } /F2 ${ ref( f2 ) } >> >> /StructParents ${ p.index } /Tabs /S` +
		( p.annots.length ? ` /Annots [${ p.annots.map( ref ).join( ' ' ) }]` : '' ) +
		' >>';
} );

objects[ pagesObj - 1 ] = `<< /Type /Pages /Kids [${ pages.map( ( p ) => ref( p.obj ) ).join( ' ' ) }] /Count ${ pages.length } >>`;
objects[ catalog - 1 ] = `<< /Type /Catalog /Pages ${ ref( pagesObj ) } /StructTreeRoot ${ ref( root ) } /MarkInfo << /Marked true >> /Lang (en-US) >>`;
const info = add( '<< /Title (Tagged sample) /Producer (bin/make-tagged-pdf.js) >>' );

let out = '%PDF-1.7\n%\xe2\xe3\xcf\xd3\n';
const offsets = [];
objects.forEach( ( body, i ) => {
	offsets.push( Buffer.byteLength( out, 'latin1' ) );
	out += `${ i + 1 } 0 obj\n${ body }\nendobj\n`;
} );
const xref = Buffer.byteLength( out, 'latin1' );
out += `xref\n0 ${ objects.length + 1 }\n0000000000 65535 f \n`;
out += offsets.map( ( o ) => `${ String( o ).padStart( 10, '0' ) } 00000 n \n` ).join( '' );
out += `trailer\n<< /Size ${ objects.length + 1 } /Root ${ ref( catalog ) } /Info ${ ref( info ) } >>\nstartxref\n${ xref }\n%%EOF\n`;

fs.writeFileSync( OUT, Buffer.from( out, 'latin1' ) );
console.log( `Wrote ${ path.relative( process.cwd(), OUT ) } (${ pages.length } pages, ${ Buffer.byteLength( out, 'latin1' ) } bytes)` );
