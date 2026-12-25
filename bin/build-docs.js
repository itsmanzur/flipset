/**
 * Turn the docs (markdown) into static pages for flipset.thereadscope.com/docs/.
 *
 *   node bin/build-docs.js
 *
 * Writes the pages into docs/site/; upload that folder as it is. The changelog page is made from
 * readme.txt, so it never disagrees with the plugin page; versions newer than its Stable tag are
 * left out until they are released. It understands the markdown the
 * sources use: headings, paragraphs, lists, tables, fenced code, rules, inline code, bold and links.
 */
const fs = require( 'fs' );
const path = require( 'path' );

const root = path.resolve( __dirname, '..' );
const out = path.join( root, 'docs', 'site' );
const REPO = 'https://github.com/itsmanzur/flipset/blob/main/docs/';

const PAGES = [
	{ source: 'HOOKS.md', file: 'hooks.html', description: 'Every filter and action of the Flipset PDF viewer for WordPress, with parameters and examples.' },
	{ source: 'REST-API.md', file: 'rest-api.html', description: 'The Flipset REST API: manage saved PDF embeds and documents from a script, an app or another site.' },
	{ source: 'JS-API.md', file: 'js-api.html', description: 'Control a Flipset PDF viewer from JavaScript: Flipset.get, page and zoom methods, and flipset:* events.' },
	{ source: 'switch/index.md', file: 'index.html', description: 'Documentation for the Flipset PDF viewer and flipbook plugin for WordPress.' },
	{ source: 'ACCESSIBILITY.md', file: 'accessibility.html', description: 'Accessibility statement for the Flipset PDF viewer: the WCAG 2.2 AA target, what works, known gaps and how to report a problem.' },
	{ source: 'ACCESSIBILITY-AUDIT.md', file: 'accessibility-review.html', description: 'The WCAG 2.2 AA review of the Flipset PDF viewer, gallery and admin: how it was checked, what was found and fixed.' },
	{ source: 'KEYBOARD.md', file: 'keyboard.html', description: 'Keyboard shortcuts of the Flipset PDF viewer for WordPress.' },
	{ source: 'WHATS-NEW-2-1.md', file: 'whats-new-2-1.html', description: 'Flipset 2.1: a rebuilt block, page templates, flipbooks from pictures and a click-to-load video block.' },
	{ source: 'WHATS-NEW-2-0.md', file: 'whats-new-2-0.html', description: 'Flipset 2.0: a new PDF engine, which browsers it needs, and what to check before you update.' },
	{ source: 'readme.txt#changelog', file: 'changelog.html', description: 'Every Flipset release: what changed, and what to know when you update from an earlier version.', make: changelog },
	{ source: 'ROADMAP.md', file: 'roadmap.html', description: 'What is being built for the free Flipset PDF viewer next, and what came out recently.' },
	{ source: '../SUPPORT.md', file: 'support.html', description: 'Where to get help with Flipset, how quickly you get an answer, and what to include.' },
];

for ( const [ key, name ] of [
	[ 'dearflip', 'DearFlip' ],
	[ 'pdf-embedder', 'PDF Embedder' ],
	[ 'embedpress', 'EmbedPress' ],
	[ 'real3d-flipbook', 'Real3D Flipbook' ],
	[ 'pdfjs-viewer', 'PDF.js Viewer' ],
] ) {
	PAGES.push( {
		source: 'switch/' + key + '.md',
		file: 'switch-from-' + key + '.html',
		description: 'How to move your ' + name + ' PDFs to Flipset: what is converted, what you do by hand, and how to undo.',
	} );
}

/**
 * Markdown for the changelog page, from readme.txt: the Upgrading and Changelog sections, without
 * versions newer than the Stable tag.
 *
 * @return {string} Markdown.
 */
function changelog() {
	const readme = fs.readFileSync( path.join( root, 'readme.txt' ), 'utf8' ).replace( /\r\n/g, '\n' );
	const stable = ( readme.match( /^Stable tag:\s*(\S+)/m ) || [] )[ 1 ] || '0';
	const newer = ( version ) => {
		const a = version.split( '.' ).map( Number );
		const b = stable.split( '.' ).map( Number );
		for ( let i = 0; i < 3; i++ ) {
			if ( ( a[ i ] || 0 ) !== ( b[ i ] || 0 ) ) {
				return ( a[ i ] || 0 ) > ( b[ i ] || 0 );
			}
		}
		return false;
	};
	const section = ( name ) => {
		const m = readme.match( new RegExp( '^== ' + name + ' ==\\n([\\s\\S]*?)(?=^== |$(?![\\s\\S]))', 'm' ) );
		if ( ! m ) {
			throw new Error( 'readme.txt has no "' + name + '" section' );
		}
		return m[ 1 ];
	};
	// "= 1.5.0 =" or "= To 1.5.0 =" starts a version; drop the ones not released yet.
	const versions = ( text, level ) => {
		const out = [];
		let keep = true;
		text.split( '\n' ).forEach( ( line ) => {
			const head = line.match( /^= (.+) =$/ );
			if ( head ) {
				const version = ( head[ 1 ].match( /\d+(\.\d+)+/ ) || [ '' ] )[ 0 ];
				keep = ! version || ! newer( version );
				if ( keep ) {
					out.push( level + ' ' + head[ 1 ] );
				}
			} else if ( keep ) {
				out.push( line.replace( /^\* /, '- ' ) );
			}
		} );
		return out.join( '\n' );
	};
	return [
		'# Flipset changelog',
		'',
		'What changed in each release of the free Flipset plugin, newest first. What is planned next is on the [roadmap](roadmap.html).',
		'',
		'## Upgrading',
		versions( section( 'Upgrading' ), '###' ),
		versions( section( 'Changelog' ), '##' ),
	].join( '\n' );
}

const escape = ( text ) => text.replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );

const slug = ( text ) => text.toLowerCase().replace( /`/g, '' ).replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' );

function link( href ) {
	const [ file, anchor ] = href.split( '#' );
	const page = PAGES.find( ( item ) => item.source === file );
	if ( page ) {
		return page.file + ( anchor ? '#' + anchor : '' );
	}
	return /^(https?:|#)|\.html(#|$)/.test( href ) ? href : REPO + href;
}

function inline( text ) {
	// Code spans are set aside first so nothing inside them is read as markup.
	const code = [];
	let html = text.replace( /`([^`]+)`/g, ( all, inner ) => {
		code.push( '<code>' + escape( inner.replace( /\\\|/g, '|' ) ) + '</code>' );
		return '\u0000' + ( code.length - 1 ) + '\u0000';
	} );
	html = escape( html )
		.replace( /\*\*([^*]+)\*\*/g, '<strong>$1</strong>' )
		.replace( /\[([^\]]+)\]\(([^)]+)\)/g, ( all, label, href ) => '<a href="' + link( href ) + '">' + label + '</a>' );
	return html.replace( /\u0000(\d+)\u0000/g, ( all, index ) => code[ Number( index ) ] );
}

const cells = ( row ) => row.trim().replace( /^\||\|$/g, '' ).split( /(?<!\\)\|/ ).map( ( cell ) => cell.trim() );

function convert( markdown ) {
	const lines = markdown.replace( /\r\n/g, '\n' ).split( '\n' );
	const html = [];
	const headings = [];
	let title = '';
	let i = 0;

	while ( i < lines.length ) {
		const line = lines[ i ];

		if ( line.startsWith( '```' ) ) {
			const block = [];
			for ( i++; i < lines.length && ! lines[ i ].startsWith( '```' ); i++ ) {
				block.push( lines[ i ] );
			}
			i++;
			html.push( '<pre><code>' + escape( block.join( '\n' ) ) + '</code></pre>' );
		} else if ( /^#{1,3} /.test( line ) ) {
			const level = line.indexOf( ' ' );
			const text = line.slice( level + 1 ).trim();
			if ( level === 1 ) {
				title = text;
				html.push( '<h1>' + inline( text ) + '</h1>' );
			} else {
				const id = slug( text );
				if ( level === 2 ) {
					headings.push( { id, text } );
				}
				html.push( '<h' + level + ' id="' + id + '">' + inline( text ) + '</h' + level + '>' );
			}
			i++;
		} else if ( line.startsWith( '|' ) ) {
			const head = cells( line );
			const rows = [];
			for ( i += 2; i < lines.length && lines[ i ].startsWith( '|' ); i++ ) {
				rows.push( cells( lines[ i ] ) );
			}
			html.push(
				'<div class="table"><table><thead><tr>' + head.map( ( c ) => '<th>' + inline( c ) + '</th>' ).join( '' ) + '</tr></thead><tbody>' +
				rows.map( ( row ) => '<tr>' + row.map( ( c ) => '<td>' + inline( c ) + '</td>' ).join( '' ) + '</tr>' ).join( '' ) +
				'</tbody></table></div>'
			);
		} else if ( line.startsWith( '- ' ) ) {
			const items = [];
			for ( ; i < lines.length && lines[ i ].startsWith( '- ' ); i++ ) {
				items.push( '<li>' + inline( lines[ i ].slice( 2 ) ) + '</li>' );
			}
			html.push( '<ul>' + items.join( '' ) + '</ul>' );
		} else if ( /^\d+\. /.test( line ) ) {
			const items = [];
			for ( ; i < lines.length && /^\d+\. /.test( lines[ i ] ); i++ ) {
				items.push( '<li>' + inline( lines[ i ].replace( /^\d+\. /, '' ) ) + '</li>' );
			}
			html.push( '<ol>' + items.join( '' ) + '</ol>' );
		} else if ( line.trim() === '---' ) {
			html.push( '<hr>' );
			i++;
		} else if ( line.trim() === '' ) {
			i++;
		} else {
			const text = [];
			for ( ; i < lines.length && lines[ i ].trim() !== '' && ! /^(```|#{1,3} |\||- |\d+\. )/.test( lines[ i ] ) && lines[ i ].trim() !== '---'; i++ ) {
				text.push( lines[ i ].trim() );
			}
			html.push( '<p>' + inline( text.join( ' ' ) ) + '</p>' );
		}
	}

	return { title, headings, body: html.join( '\n' ) };
}

function page( item, doc ) {
	const toc = doc.headings.map( ( h ) => '<li><a href="#' + h.id + '">' + inline( h.text ) + '</a></li>' ).join( '' );
	// The list goes after the introduction, before the first section.
	let body = doc.headings.length > 5 ? doc.body.replace( '<h2 ', '<nav class="toc" aria-label="On this page"><ul>' + toc + '</ul></nav>\n<h2 ' ) : doc.body;
	if ( item.file.startsWith( 'switch-from-' ) ) {
		body = body.replace( '<h2 ', '<p><a class="cta" href="https://wordpress.org/plugins/flipset/">Get Flipset, free on WordPress.org</a></p>\n<h2 ' );
	}
	return `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${ escape( doc.title ) } | Flipset docs</title>
<meta name="description" content="${ escape( item.description ) }">
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site"><a href="index.html">Flipset docs</a><a href="https://wordpress.org/plugins/flipset/">Get the plugin</a></header>
<main>
${ body }
</main>
</body>
</html>
`;
}

fs.mkdirSync( out, { recursive: true } );
for ( const item of PAGES ) {
	const doc = convert( item.make ? item.make() : fs.readFileSync( path.join( root, 'docs', item.source ), 'utf8' ) );
	fs.writeFileSync( path.join( out, item.file ), page( item, doc ) );
	console.log( 'docs/site/' + item.file + '  (' + doc.headings.length + ' sections)' );
}
