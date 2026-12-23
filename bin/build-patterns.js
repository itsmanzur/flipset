/**
 * Build patterns/<slug>.php from the block trees in bin/patterns/free-patterns.js.
 *
 * The trees are serialized by WordPress itself (wp.blocks.serialize() in a block editor
 * page), so the markup is exactly what the editor saves and never shows as "invalid".
 * Translatable strings, marked t( '…' ) in the trees, become esc_html__() in HTML and
 * Flipset_Block::json_text( __() ) inside a block's attributes.
 *
 * Usage: node bin/build-patterns.js [site URL]
 *   The site must run Flipset and have the default test administrator (admin / password),
 *   for example `npx wp-env start` (http://localhost:8888, the default) or a local Playground.
 */
const fs = require( 'fs' );
const path = require( 'path' );
const { chromium } = require( '@playwright/test' );

const root = path.resolve( __dirname, '..' );
const site = ( process.argv[ 2 ] || 'http://localhost:8888' ).replace( /\/$/, '' );
const source = path.join( __dirname, 'patterns', 'free-patterns.js' );
const outDir = path.join( root, 'patterns' );

const OPEN = '\u27e6';
const CLOSE = '\u27e7';
const TOKEN = new RegExp( OPEN + '([\\s\\S]*?)' + CLOSE, 'g' );

function phpString( text ) {
	return "'" + text.replace( /\\/g, '\\\\' ).replace( /'/g, "\\'" ) + "'";
}

/**
 * Turn the serialized markup into the body of a PHP pattern file.
 *
 * @param {string} markup Serialized blocks with t() tokens.
 * @return {string} PHP/HTML.
 */
function toPhp( markup ) {
	// Block comments hold JSON; everything between them is HTML.
	return markup
		.split( /(<!--[\s\S]*?-->)/ )
		.map( ( part ) => {
			if ( part.startsWith( '<!--' ) ) {
				return part.replace( TOKEN, ( all, escaped ) => {
					const text = JSON.parse( '"' + escaped + '"' );
					return "<?php echo Flipset_Block::json_text( __( " + phpString( text ) + ", 'flipset' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON in a block comment, escaped by json_text(). ?>";
				} );
			}
			return part.replace( TOKEN, ( all, text ) => "<?php echo esc_html__( " + phpString( text ) + ", 'flipset' ); ?>" );
		} )
		.join( '' );
}

async function logIn( page ) {
	await page.goto( site + '/wp-admin/' );
	if ( /wp-login\.php/.test( page.url() ) ) {
		await page.locator( '#user_login' ).fill( 'admin' );
		await page.locator( '#user_pass' ).fill( 'password' );
		await page.locator( '#wp-submit' ).click();
		await page.waitForURL( /wp-admin/ );
	}
}

( async () => {
	const browser = await chromium.launch( process.env.PW_CHANNEL ? { channel: process.env.PW_CHANNEL } : {} );
	try {
		const page = await browser.newPage();
		await logIn( page );
		await page.goto( site + '/wp-admin/post-new.php?post_type=page' );
		await page.waitForFunction( () => window.wp && window.wp.blocks && window.wp.blocks.getBlockType( 'flipset/viewer' ), null, { timeout: 60000 } );
		const result = await page.evaluate( fs.readFileSync( source, 'utf8' ) );
		const version = await page.evaluate( () => ( document.body.className.match( /branch-([\d-]+)/ ) || [ '', '?' ] )[ 1 ].replace( '-', '.' ) );

		fs.mkdirSync( outDir, { recursive: true } );
		Object.keys( result ).forEach( ( slug ) => {
			const file = path.join( outDir, slug + '.php' );
			const body =
				'<?php\n' +
				'/**\n' +
				' * Block pattern: ' + slug + '.\n' +
				' *\n' +
				' * Built by bin/build-patterns.js from bin/patterns/free-patterns.js (serialized by\n' +
				' * WordPress ' + version + '). Edit that file and build again, not this one.\n' +
				' *\n' +
				' * @package Flipset\n' +
				' */\n\n' +
				"defined( 'ABSPATH' ) || exit;\n" +
				'?>\n' +
				toPhp( result[ slug ] ) +
				'\n';
			fs.writeFileSync( file, body );
			console.log( path.relative( root, file ).replace( /\\/g, '/' ) );
		} );
	} finally {
		await browser.close();
	}
} )().catch( ( error ) => {
	console.error( error );
	process.exit( 1 );
} );
