/**
 * Build patterns/<slug>.php from the block trees in bin/patterns/free-patterns.js.
 *
 * The trees are serialized by WordPress itself (wp.blocks.serialize() in a block editor
 * page), so the markup is exactly what the editor saves and never shows as "invalid".
 * Translatable strings, marked t( '…' ) in the trees, become esc_html__() in HTML and
 * Flipset_Block::json_text( __() ) inside a block's attributes.
 *
 * Usage: node bin/build-patterns.js [site URL] [--source file] [--out folder] [--domain text-domain] [--package name]
 *   The site must run Flipset and have the default test administrator (admin / password),
 *   for example `npx wp-env start` (http://localhost:8888, the default) or a local Playground.
 *   The options let an add-on build its own templates with this script, e.g. Flipset Pro:
 *   --source ../flipset-pro/bin/patterns/pro-patterns.js --out ../flipset-pro/patterns
 *   --domain flipset-pro --package Flipset_Pro
 */
const fs = require( 'fs' );
const path = require( 'path' );
const { chromium } = require( '@playwright/test' );

const root = path.resolve( __dirname, '..' );
const args = process.argv.slice( 2 );
function option( name, fallback ) {
	const at = args.indexOf( '--' + name );
	return at !== -1 && args[ at + 1 ] ? args[ at + 1 ] : fallback;
}
const site = ( args.find( ( arg, i ) => ! arg.startsWith( '--' ) && ( 0 === i || ! args[ i - 1 ].startsWith( '--' ) ) ) || 'http://localhost:8888' ).replace( /\/$/, '' );
const source = path.resolve( option( 'source', path.join( __dirname, 'patterns', 'free-patterns.js' ) ) );
const outDir = path.resolve( option( 'out', path.join( root, 'patterns' ) ) );
const domain = option( 'domain', 'flipset' );
const pkg = option( 'package', 'Flipset' );
const sourceBase = path.dirname( path.dirname( path.dirname( source ) ) );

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
					return "<?php echo Flipset_Block::json_text( __( " + phpString( text ) + ", '" + domain + "' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON in a block comment, escaped by json_text(). ?>";
				} );
			}
			return part.replace( TOKEN, ( all, text ) => "<?php echo esc_html__( " + phpString( text ) + ", '" + domain + "' ); ?>" );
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
				' * Built by Flipset\'s bin/build-patterns.js from ' + path.relative( sourceBase, source ).replace( /\\/g, '/' ) + '\n' +
				' * (serialized by WordPress ' + version + '). Edit that file and build again, not this one.\n' +
				' *\n' +
				' * @package ' + pkg + '\n' +
				' */\n\n' +
				"defined( 'ABSPATH' ) || exit;\n" +
				'?>\n' +
				toPhp( result[ slug ] ) +
				'\n';
			fs.writeFileSync( file, body );
			console.log( path.relative( process.cwd(), file ).replace( /\\/g, '/' ) );
		} );
	} finally {
		await browser.close();
	}
} )().catch( ( error ) => {
	console.error( error );
	process.exit( 1 );
} );
