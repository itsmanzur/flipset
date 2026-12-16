/**
 * Accessibility scans with axe-core.
 *
 * Each test scans only Flipset's own markup (the theme and WordPress core are
 * not ours to fix) against WCAG 2.0, 2.1 and 2.2 A and AA rules. A serious or
 * critical violation fails the test; moderate and minor ones are attached to
 * the report as an annotation so they stay visible without blocking a build.
 */
const { test, expect } = require( '@playwright/test' );
const { default: AxeBuilder } = require( '@axe-core/playwright' );

const TAGS = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const BLOCKING = [ 'serious', 'critical' ];

function describe( violations ) {
	return violations
		.map( ( v ) => {
			const nodes = v.nodes
				.slice( 0, 5 )
				.map( ( n ) => `    ${ n.target.join( ' ' ) }` )
				.join( '\n' );
			return `[${ v.impact }] ${ v.id }: ${ v.help } (${ v.nodes.length } element${ v.nodes.length === 1 ? '' : 's' })\n${ nodes }\n    ${ v.helpUrl }`;
		} )
		.join( '\n' );
}

/**
 * @param {import('@playwright/test').Page} page
 * @param {string}   include  CSS selector of the area to scan.
 * @param {string[]} [exclude] Selectors to leave out.
 */
async function expectNoSeriousIssues( page, include, exclude = [] ) {
	let builder = new AxeBuilder( { page } ).withTags( TAGS ).include( include );
	exclude.forEach( ( sel ) => {
		builder = builder.exclude( sel );
	} );
	const { violations } = await builder.analyze();
	const blocking = violations.filter( ( v ) => BLOCKING.includes( v.impact ) );
	const other = violations.filter( ( v ) => ! BLOCKING.includes( v.impact ) );
	if ( other.length ) {
		test.info().annotations.push( { type: 'axe (moderate/minor)', description: describe( other ) } );
	}
	expect( blocking, describe( blocking ) ).toEqual( [] );
}

// wp-env's default administrator (see tests/e2e/thumbnails.spec.js). A site
// that already has a session goes straight to wp-admin.
async function logIn( page ) {
	await page.goto( '/wp-admin/' );
	if ( /wp-login\.php/.test( page.url() ) ) {
		await page.locator( '#user_login' ).fill( 'admin' );
		await page.locator( '#user_pass' ).fill( 'password' );
		await page.locator( '#wp-submit' ).click();
		await page.waitForURL( /wp-admin/ );
	}
}

test.describe( 'Accessibility: viewer', () => {
	test( 'viewer with a loaded page', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expectNoSeriousIssues( page, '.flipset-wrap' );
	} );

	test( 'viewer with the More tools menu open', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await page.locator( '.flipset-more' ).click();
		await expect( page.locator( '.flipset-more-menu' ) ).toBeVisible();
		await expectNoSeriousIssues( page, '.flipset-wrap' );
	} );

	test( 'keyboard shortcuts dialog', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await page.locator( '.flipset-viewer' ).focus();
		await page.keyboard.press( '?' );
		await expect( page.locator( '.flipset-shortcuts-modal' ) ).toBeVisible();
		await expectNoSeriousIssues( page, '.flipset-wrap' );
	} );

	test( 'right-to-left flipbook', async ( { page } ) => {
		await page.goto( '/flipset-e2e-rtl/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expectNoSeriousIssues( page, '.flipset-wrap' );
	} );

	test( 'error state for a missing file', async ( { page } ) => {
		await page.goto( '/flipset-e2e-missing/' );
		await expect( page.locator( '.flipset-status.flipset-error' ) ).toBeVisible();
		await expectNoSeriousIssues( page, '.flipset-wrap' );
	} );

	test( 'poster before it is opened', async ( { page } ) => {
		await page.goto( '/flipset-e2e-poster/' );
		await expect( page.locator( '.flipset-poster' ).first() ).toBeVisible();
		await expectNoSeriousIssues( page, '.flipset-poster' );
	} );

	test( 'open lightbox', async ( { page } ) => {
		await page.setViewportSize( { width: 1100, height: 800 } );
		await page.goto( '/flipset-e2e-lightbox/' );
		await page.getByRole( 'button', { name: 'Open the booklet' } ).click();
		const dialog = page.getByRole( 'dialog' );
		await expect( dialog.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expectNoSeriousIssues( page, '.flipset-lightbox' );
	} );
} );

test.describe( 'Accessibility: library', () => {
	test( 'document gallery', async ( { page } ) => {
		await page.goto( '/flipset-e2e-library/' );
		await expect( page.locator( '.flipset-library' ).first() ).toBeVisible();
		await expectNoSeriousIssues( page, '.flipset-library' );
	} );
} );

test.describe( 'Accessibility: admin screens', () => {
	const screens = [
		[ 'Dashboard', 'flipset-settings' ],
		[ 'Embed a PDF', 'flipset-shortcode-builder' ],
		[ 'Document Gallery', 'flipset-gallery' ],
		[ 'My PDFs', 'flipset-documents' ],
		[ 'Settings', 'flipset-viewer-settings' ],
		[ 'Welcome', 'flipset-welcome' ],
		[ 'Switch to Flipset', 'flipset-switch' ],
	];

	screens.forEach( ( [ name, slug ] ) => {
		test( name, async ( { page } ) => {
			await logIn( page );
			await page.goto( `/wp-admin/admin.php?page=${ slug }` );
			await expect( page.locator( '#wpbody-content .wrap' ).first() ).toBeVisible();
			// Notices from WordPress or other plugins are not Flipset's markup.
			await expectNoSeriousIssues( page, '#wpbody-content .wrap', [ '.notice:not([class*="flipset"])', '.update-nag' ] );
		} );
	} );
} );
