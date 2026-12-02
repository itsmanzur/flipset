const { test, expect } = require( '@playwright/test' );

test.describe( 'Flipset viewer', () => {
	test( 'renders toolbar controls for an embedded PDF', async ( { page } ) => {
		await page.goto( '/flipset-e2e-viewer/' );
		await expect( page.locator( '.flipset-viewer' ) ).toBeVisible();
		await expect( page.locator( '.flipset-toolbar' ) ).toBeVisible();
		await expect( page.locator( '.flipset-fit' ) ).toBeVisible();
		await expect( page.locator( '.flipset-page-input' ) ).toBeVisible();

		// Rotate lives in the "More tools" menu, which starts closed.
		await expect( page.locator( '.flipset-rotate' ) ).toBeHidden();
		await page.locator( '.flipset-more' ).click();
		await expect( page.locator( '.flipset-rotate' ) ).toBeVisible();
	} );
} );

test.describe( 'Flipset page slider', () => {
	test( 'shows a preview while dragging and turns the page on release', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		const slider = page.locator( '.flipset-scrub-input' );
		await expect( slider ).toBeVisible();
		await expect( slider ).toHaveAttribute( 'max', '8' );

		const box = await slider.boundingBox();
		await page.mouse.move( box.x + 10, box.y + box.height / 2 );
		await page.mouse.down();
		await page.mouse.move( box.x + box.width - 10, box.y + box.height / 2, { steps: 8 } );
		await expect( page.locator( '.flipset-scrub-tip' ) ).toBeVisible();
		await expect( page.locator( '.flipset-scrub-label' ) ).toHaveText( '8' );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '1' ); // Not turned yet.
		await page.mouse.up();

		await expect( page.locator( '.flipset-scrub-tip' ) ).toBeHidden();
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '8' );
	} );

	test( 'arrow keys on the slider turn pages at once', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		const slider = page.locator( '.flipset-scrub-input' );
		await expect( slider ).toBeVisible();
		await slider.focus();
		await page.keyboard.press( 'ArrowRight' );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '2' );
	} );

	test( 'a one-page document has no slider', async ( { page } ) => {
		await page.goto( '/flipset-e2e-viewer/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expect( page.locator( '.flipset-scrub' ) ).toHaveCount( 0 );
	} );
} );

test.describe( 'Flipset viewer on a phone', () => {
	test.use( { viewport: { width: 375, height: 812 }, hasTouch: true, isMobile: true } );

	test( 'the toolbar sits at the bottom and a tap on the page hides and shows it', async ( { page } ) => {
		await page.goto( '/flipset-e2e-viewer/' );
		const shell = page.locator( '.flipset-shell' );
		await expect( shell ).toHaveClass( /has-bottom-bar/ );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();

		const chrome = page.locator( '.flipset-chrome' );
		const gap = await page.evaluate( () => {
			const s = document.querySelector( '.flipset-shell' ).getBoundingClientRect();
			const c = document.querySelector( '.flipset-chrome' ).getBoundingClientRect();
			return Math.round( s.bottom - c.bottom );
		} );
		expect( Math.abs( gap ) ).toBeLessThanOrEqual( 2 );

		await page.locator( '.flipset-pages' ).tap();
		await expect( shell ).toHaveClass( /is-chrome-hidden/ );
		await expect( chrome ).toHaveCSS( 'opacity', '0' );

		await page.locator( '.flipset-pages' ).tap();
		await expect( shell ).not.toHaveClass( /is-chrome-hidden/ );
		await expect( chrome ).toHaveCSS( 'opacity', '1' );
	} );
} );

test.describe( 'Flipset viewer on a desktop screen', () => {
	test( 'the toolbar stays on top and never hides', async ( { page } ) => {
		await page.goto( '/flipset-e2e-viewer/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await page.locator( '.flipset-pages' ).click();
		await expect( page.locator( '.flipset-shell' ) ).not.toHaveClass( /is-chrome-hidden/ );
		const top = await page.evaluate( () => {
			const s = document.querySelector( '.flipset-shell' ).getBoundingClientRect();
			const c = document.querySelector( '.flipset-chrome' ).getBoundingClientRect();
			return Math.round( c.top - s.top );
		} );
		expect( top ).toBeLessThanOrEqual( 2 );
	} );
} );
