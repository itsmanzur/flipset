/**
 * Seed the wp-env site with a sample PDF and E2E pages.
 * Runs on the host (wp-env afterStart / Playwright globalSetup).
 */
const { execSync } = require( 'child_process' );
const path = require( 'path' );

const ROOT = path.resolve( __dirname, '../..' );

function shQuote( value ) {
	return `'${ String( value ).replace( /'/g, `'\\''` ) }'`;
}

function wp( args ) {
	const result = execSync( `npx wp-env run cli wp ${ args }`, {
		cwd: ROOT,
		encoding: 'utf8',
		stdio: [ 'pipe', 'pipe', 'pipe' ],
	} );
	const lines = String( result )
		.split( /\r?\n/ )
		.map( ( line ) => line.trim() )
		.filter( Boolean );
	return lines[ lines.length - 1 ] || '';
}

function seed() {
	const pdf = '/var/www/html/wp-content/plugins/flipset/tests/fixtures/sample.pdf';
	const attachmentId = wp( `media import ${ pdf } --porcelain` );
	if ( ! /^\d+$/.test( attachmentId ) ) {
		throw new Error( `Could not import sample PDF (got: ${ attachmentId })` );
	}
	const url = wp( `post get ${ attachmentId } --field=guid` );

	// The sample above has one page; the page slider needs a longer document.
	const multiPdf = '/var/www/html/wp-content/plugins/flipset/docs/playground/flipset-demo.pdf';
	const multiId = wp( `media import ${ multiPdf } --porcelain` );
	if ( ! /^\d+$/.test( multiId ) ) {
		throw new Error( `Could not import multi-page PDF (got: ${ multiId })` );
	}
	const multiUrl = wp( `post get ${ multiId } --field=guid` );

	// Tags, an internal link, a list and a table: for jump links and the text view.
	const taggedPdf = '/var/www/html/wp-content/plugins/flipset/tests/fixtures/tagged.pdf';
	const taggedId = wp( `media import ${ taggedPdf } --porcelain` );
	if ( ! /^\d+$/.test( taggedId ) ) {
		throw new Error( `Could not import tagged PDF (got: ${ taggedId })` );
	}
	const taggedUrl = wp( `post get ${ taggedId } --field=guid` );

	function upsertPage( slug, title, content ) {
		const existing = wp( `post list --post_type=page --name=${ slug } --field=ID --format=ids` );
		const id = ( existing.match( /\d+/ ) || [] )[ 0 ];
		if ( id ) {
			wp( `post update ${ id } --post_content=${ shQuote( content ) } --post_status=publish` );
			return;
		}
		wp(
			`post create --post_type=page --post_status=publish --post_name=${ slug } --post_title=${ shQuote( title ) } --post_content=${ shQuote( content ) }`
		);
	}

	upsertPage( 'flipset-e2e-viewer', 'Flipset E2E Viewer', `[flipset file="${ url }"]` );
	upsertPage( 'flipset-e2e-multipage', 'Flipset E2E Multipage', `[flipset file="${ multiUrl }" view="page"]` );
	upsertPage( 'flipset-e2e-scroll', 'Flipset E2E Scroll', `[flipset file="${ multiUrl }" view="scroll" resume="false" hash="false"]` );
	upsertPage( 'flipset-e2e-rtl', 'Flipset E2E RTL', `[flipset file="${ multiUrl }" view="flip" direction="rtl" resume="false"]` );
	upsertPage( 'flipset-e2e-autoflip', 'Flipset E2E Autoflip', `[flipset file="${ multiUrl }" view="page" autoflip="2" resume="false"]` );
	upsertPage( 'flipset-e2e-lightbox', 'Flipset E2E Lightbox', `<p>Before.</p>[flipset file="${ multiUrl }" lightbox="button" label="Open the booklet" resume="false"]<p>After.</p>` );
	upsertPage(
		'flipset-e2e-links',
		'Flipset E2E Links',
		`<div class="in-content"><p><a href="${ multiUrl }">Read the report</a></p></div><p><a id="plain-link" href="${ multiUrl }?plain=1">Plain link</a></p>`
	);
	upsertPage( 'flipset-e2e-missing', 'Flipset E2E Missing', `[flipset file="${ url.replace( /[^/]+$/, 'flipset-e2e-no-such-file.pdf' ) }"]` );
	upsertPage( 'flipset-e2e-tagged', 'Flipset E2E Tagged', `[flipset file="${ taggedUrl }" view="page" resume="false"]` );
	upsertPage( 'flipset-e2e-tagged-scroll', 'Flipset E2E Tagged Scroll', `[flipset file="${ taggedUrl }" view="scroll" resume="false"]` );
	upsertPage( 'flipset-e2e-library', 'Flipset E2E Library', '[flipset_library]' );

	// One page per reading theme and toolbar style, for the screenshots in visual.spec.js.
	const visual = ( atts ) => `[flipset file="${ taggedUrl }" view="page" resume="false" hash="false" ${ atts }]`;
	for ( const theme of [ 'light', 'dark', 'sepia', 'contrast' ] ) {
		upsertPage( `flipset-e2e-visual-${ theme }`, `Flipset E2E Visual ${ theme }`, visual( `theme="${ theme }" toolbar="dark"` ) );
	}
	for ( const toolbar of [ 'light', 'glass' ] ) {
		upsertPage( `flipset-e2e-visual-toolbar-${ toolbar }`, `Flipset E2E Visual toolbar ${ toolbar }`, visual( `theme="light" toolbar="${ toolbar }"` ) );
	}
	upsertPage( 'flipset-e2e-plain', 'Flipset E2E Plain', '<!-- wp:paragraph --><p>A page with no PDF.</p><!-- /wp:paragraph -->' );
	upsertPage( 'flipset-e2e-poster', 'Flipset E2E Poster', `[flipset file="${ url }" poster="true" title="Poster sample"]` );
	wp( 'rewrite structure "/%postname%/" --hard' );
}

if ( require.main === module ) {
	seed();
}

module.exports = { seed, wp, shQuote };
