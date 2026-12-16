/**
 * Visual regression: screenshots of the viewer in every reading theme and toolbar style, on a
 * desktop and a phone, compared with the baselines in visual.spec.js-snapshots/.
 *
 * Fonts and anti-aliasing differ between systems, so the baselines are made on Linux in CI and
 * the tests run only there. To make or refresh them, run CI by hand (Actions -> CI -> Run
 * workflow) with "Update the visual baselines" ticked; that job commits the new images.
 *
 * Elsewhere: FLIPSET_VISUAL=1 runs the tests, and FLIPSET_VISUAL_UPDATE=1 with
 * --update-snapshots writes baselines for that system (not committed).
 */
const fs = require( 'fs' );
const { test, expect } = require( '@playwright/test' );

const UPDATE = !! process.env.FLIPSET_VISUAL_UPDATE;

test.skip( process.platform !== 'linux' && ! process.env.FLIPSET_VISUAL, 'Visual baselines are made on Linux. Set FLIPSET_VISUAL=1 to run them here.' );

const THEMES = [ 'light', 'dark', 'sepia', 'contrast' ];

/**
 * Open a visual page and wait until the first page is drawn.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @param {string}                          slug Part after flipset-e2e-visual-.
 * @return {Promise<import('@playwright/test').Locator>} The whole embed.
 */
async function openViewer( page, slug ) {
	await page.goto( `/flipset-e2e-visual-${ slug }/` );
	const viewer = page.locator( '.flipset-viewer' );
	await expect( viewer ).toHaveAttribute( 'aria-busy', 'false' );
	await expect( page.locator( '.flipset-page-wrap canvas' ).first() ).toBeVisible();
	await expect( page.locator( '.flipset-loader' ) ).toBeHidden();
	await page.evaluate( () => document.fonts.ready );
	// The theme's sticky header or footer and the admin bar would sit on top of the embed in the
	// screenshot; they are not Flipset's, so they are hidden.
	await page.evaluate( () => {
		document.querySelectorAll( 'body *' ).forEach( ( el ) => {
			const position = getComputedStyle( el ).position;
			if ( ( 'sticky' === position || 'fixed' === position ) && ! el.closest( '.flipset-wrap' ) ) {
				el.style.setProperty( 'visibility', 'hidden', 'important' );
			}
		} );
	} );
	// Nothing in the embed should have focus: a focus ring is not what is being compared.
	await page.evaluate( () => document.activeElement && document.activeElement.blur && document.activeElement.blur() );
	return page.locator( '.flipset-wrap' ).first();
}

/**
 * Compare with the baseline. Without one (and outside an update run) the test is skipped, so
 * CI stays green until the first baselines are committed.
 *
 * @param {import('@playwright/test').Locator} target Element to capture.
 * @param {string}                             name   Image name.
 */
async function matches( target, name ) {
	const info = test.info();
	if ( ! UPDATE && ! fs.existsSync( info.snapshotPath( name, { kind: 'screenshot' } ) ) ) {
		test.skip( true, `No baseline for ${ name } yet` );
	}
	await expect( target ).toHaveScreenshot( name, {
		animations: 'disabled',
		caret: 'hide',
		// Room for a few pixels of anti-aliasing, not for a real change.
		maxDiffPixelRatio: 0.002,
	} );
}

const DEVICES = {
	desktop: { viewport: { width: 1280, height: 800 } },
	phone: { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 1 },
};

for ( const [ device, options ] of Object.entries( DEVICES ) ) {
	test.describe( `Viewer on a ${ device }`, () => {
		test.use( options );

		for ( const theme of THEMES ) {
			test( `${ theme } theme`, async ( { page } ) => {
				const embed = await openViewer( page, theme );
				await matches( embed, `${ device }-${ theme }.png` );
			} );
		}

		test( 'text view in the light theme', async ( { page } ) => {
			const embed = await openViewer( page, 'light' );
			await page.evaluate( () => window.Flipset.get( '.flipset-viewer' ).setTextView( true ) );
			await expect( page.locator( '.flipset-textview-panel' ) ).toBeVisible();
			await matches( embed, `${ device }-textview-light.png` );
		} );
	} );
}

test.describe( 'Viewer on a desktop: toolbars and states', () => {
	test.use( DEVICES.desktop );

	for ( const toolbar of [ 'light', 'glass' ] ) {
		test( `${ toolbar } toolbar`, async ( { page } ) => {
			const embed = await openViewer( page, `toolbar-${ toolbar }` );
			await matches( embed, `desktop-toolbar-${ toolbar }.png` );
		} );
	}

	for ( const theme of [ 'dark', 'sepia', 'contrast' ] ) {
		test( `text view in the ${ theme } theme`, async ( { page } ) => {
			const embed = await openViewer( page, theme );
			await page.evaluate( () => window.Flipset.get( '.flipset-viewer' ).setTextView( true ) );
			await expect( page.locator( '.flipset-textview-panel' ) ).toBeVisible();
			await matches( embed, `desktop-textview-${ theme }.png` );
		} );
	}

	test( 'More tools menu open', async ( { page } ) => {
		const embed = await openViewer( page, 'light' );
		// Scroll first and park the mouse outside the embed afterwards: the screenshot would
		// otherwise scroll the page under the pointer and catch a menu item in its hover state.
		await embed.scrollIntoViewIfNeeded();
		await page.locator( '.flipset-more' ).click();
		await expect( page.locator( '.flipset-more-menu' ) ).toBeVisible();
		await page.mouse.move( 0, 0 );
		await matches( embed, 'desktop-more-menu.png' );
	} );
} );
