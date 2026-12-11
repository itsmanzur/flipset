/**
 * Writes assets/sample/flipset-sample.pdf, the small tagged PDF the setup
 * wizard offers to a site with no PDF yet. Run: node bin/make-sample-pdf.js
 */
const fs = require( 'fs' );
const path = require( 'path' );

const WIDTH = 595;
const HEIGHT = 842;

const PAGES = [
	{
		color: '0.31 0.28 0.90',
		title: 'Your PDF, as a book',
		lines: [ 'This is the Flipset sample document.', 'Turn the page to see what a visitor can do.' ],
	},
	{
		color: '0.05 0.49 0.36',
		title: 'Reading',
		lines: [
			'Use the arrows or swipe to turn pages.',
			'Zoom in, go full screen, or jump to any page.',
			'The keyboard works too: try the arrow keys.',
		],
	},
	{
		color: '0.70 0.18 0.18',
		title: 'Finding',
		lines: [
			'Type a word in the Find box to search this file.',
			'Your site search can find words inside PDFs as well.',
		],
	},
	{
		color: '0.43 0.16 0.85',
		title: 'Next',
		lines: [
			'Upload your own PDF in Media, then choose it',
			'in Flipset. You can delete this sample at any time.',
		],
	},
];

const escape = ( text ) => text.replace( /[\\()]/g, '\\$&' );

// Object numbers: 1 catalog, 2 pages, 3 and 4 fonts, 5 structure root, 6 parent tree,
// 7 document element, then per page: page, content, heading element, paragraph element.
const PAGE_BASE = 8;
const objects = {};
const documentKids = [];
const parentNums = [];

PAGES.forEach( ( page, index ) => {
	const pageNo = PAGE_BASE + index * 4;
	const contentNo = pageNo + 1;
	const headingNo = pageNo + 2;
	const paragraphNo = pageNo + 3;

	let stream = `/Artifact BMC\n${ page.color } rg\n0 ${ HEIGHT - 260 } ${ WIDTH } 260 re f\nEMC\n`;
	stream += `/H1 <</MCID 0>> BDC\nBT /F2 34 Tf 1 1 1 rg 56 ${ HEIGHT - 190 } Td (${ escape( page.title ) }) Tj ET\nEMC\n`;
	stream += '/P <</MCID 1>> BDC\nBT /F1 16 Tf 0.15 0.17 0.2 rg\n';
	page.lines.forEach( ( line, i ) => {
		stream += `1 0 0 1 56 ${ HEIGHT - 340 - i * 30 } Tm (${ escape( line ) }) Tj\n`;
	} );
	stream += 'ET\nEMC\n';
	stream += `/Artifact BMC\nBT /F1 11 Tf 0.45 0.47 0.5 rg 56 48 Td (Flipset sample - page ${ index + 1 } of ${ PAGES.length }) Tj ET\nEMC\n`;

	objects[ pageNo ] = `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${ WIDTH } ${ HEIGHT }] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ${ contentNo } 0 R /StructParents ${ index } /Tabs /S >>`;
	objects[ contentNo ] = `<< /Length ${ Buffer.byteLength( stream ) } >>\nstream\n${ stream }endstream`;
	objects[ headingNo ] = `<< /Type /StructElem /S /H1 /P 7 0 R /Pg ${ pageNo } 0 R /K 0 >>`;
	objects[ paragraphNo ] = `<< /Type /StructElem /S /P /P 7 0 R /Pg ${ pageNo } 0 R /K 1 >>`;
	documentKids.push( `${ headingNo } 0 R`, `${ paragraphNo } 0 R` );
	parentNums.push( `${ index } [${ headingNo } 0 R ${ paragraphNo } 0 R]` );
} );

const infoNo = PAGE_BASE + PAGES.length * 4;

objects[ 1 ] = '<< /Type /Catalog /Pages 2 0 R /Lang (en-US) /MarkInfo << /Marked true >> /StructTreeRoot 5 0 R /ViewerPreferences << /DisplayDocTitle true >> >>';
objects[ 2 ] = `<< /Type /Pages /Count ${ PAGES.length } /Kids [${ PAGES.map( ( p, i ) => `${ PAGE_BASE + i * 4 } 0 R` ).join( ' ' ) }] >>`;
objects[ 3 ] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
objects[ 4 ] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
objects[ 5 ] = `<< /Type /StructTreeRoot /K 7 0 R /ParentTree 6 0 R /ParentTreeNextKey ${ PAGES.length } >>`;
objects[ 6 ] = `<< /Nums [${ parentNums.join( ' ' ) }] >>`;
objects[ 7 ] = `<< /Type /StructElem /S /Document /P 5 0 R /K [${ documentKids.join( ' ' ) }] >>`;
objects[ infoNo ] = '<< /Title (Flipset sample) >>';

let pdf = '%PDF-1.7\n';
const offsets = [];
for ( let no = 1; no <= infoNo; no++ ) {
	offsets[ no ] = Buffer.byteLength( pdf );
	pdf += `${ no } 0 obj\n${ objects[ no ] }\nendobj\n`;
}
const xref = Buffer.byteLength( pdf );
pdf += `xref\n0 ${ infoNo + 1 }\n0000000000 65535 f \n`;
for ( let no = 1; no <= infoNo; no++ ) {
	pdf += `${ String( offsets[ no ] ).padStart( 10, '0' ) } 00000 n \n`;
}
pdf += `trailer\n<< /Size ${ infoNo + 1 } /Root 1 0 R /Info ${ infoNo } 0 R >>\nstartxref\n${ xref }\n%%EOF\n`;

const target = path.join( __dirname, '..', 'assets', 'sample', 'flipset-sample.pdf' );
fs.mkdirSync( path.dirname( target ), { recursive: true } );
fs.writeFileSync( target, pdf );
console.log( `${ target } ${ Buffer.byteLength( pdf ) } bytes` );
