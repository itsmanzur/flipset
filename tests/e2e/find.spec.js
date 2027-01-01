const { test, expect } = require( '@playwright/test' );

// docs/playground/flipset-demo.pdf: eight pages. "lighthouse" is on pages 4 and 5.

async function open( page, slug, pages = '8' ) {
	await page.goto( `/${ slug }/` );
	await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
	await expect( page.locator( '.flipset-page-count' ) ).toHaveText( pages );
}

test.describe( 'Find in the PDF', () => {
	test( 'marks only the words, shows which match is current, and steps through them', async ( { page } ) => {
		await open( page, 'flipset-e2e-multipage' );
		const count = await page.evaluate( () => window.Flipset.get( '.flipset-viewer' ).find( 'LIGHTHOUSE' ) );
		expect( count ).toBeGreaterThan( 1 );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '4' );

		const current = page.locator( 'mark.flipset-hl.is-current' );
		await expect( current ).toHaveCount( 1 );
		await expect( current ).toHaveText( 'lighthouse' );
		await expect( page.locator( '.flipset-find-status' ) ).toHaveText( `1 of ${ count }` );

		await page.locator( '.flipset-find-next' ).click();
		await expect( page.locator( '.flipset-find-status' ) ).toHaveText( `2 of ${ count }` );
		await expect( current ).toHaveCount( 1 );
	} );

	test( 'finds words that run over the end of a line', async ( { page } ) => {
		await open( page, 'flipset-e2e-multipage' );
		expect( await page.evaluate( () => window.Flipset.get( '.flipset-viewer' ).find( 'search it and copy from it' ) ) ).toBe( 1 );
		await expect( page.locator( 'mark.flipset-hl.is-current' ) ).toHaveCount( 2 );
	} );

	test( 'the text layer lies over the words on the page', async ( { page } ) => {
		await page.goto( '/flipset-e2e-tagged/' );
		await expect( page.locator( '.flipset-text-layer span[style*="--font-height"]' ).first() ).toBeAttached();
		const size = await page.evaluate( () => {
			const span = document.querySelector( '.flipset-text-layer span[style*="--font-height"]' );
			const layer = span.closest( '.flipset-text-layer' );
			const scale = parseFloat( layer.style.getPropertyValue( '--total-scale-factor' ) );
			return parseFloat( getComputedStyle( span ).fontSize ) / ( scale * parseFloat( span.style.getPropertyValue( '--font-height' ) ) );
		} );
		expect( size ).toBeCloseTo( 1, 1 );
	} );
} );

test.describe( 'Scroll view', () => {
	const read = () => {
		const pages = document.querySelector( '.flipset-pages' );
		const top = pages.getBoundingClientRect().top;
		const number = window.Flipset.get( '.flipset-viewer' ).getPage();
		const box = document.querySelector( `.flipset-page-wrap[data-page="${ number }"]` ).getBoundingClientRect();
		return { number, share: ( top - box.top ) / box.height };
	};

	test( 'pages not drawn yet hold their place, so the scrollbar is right', async ( { page } ) => {
		await open( page, 'flipset-e2e-tagged-scroll', '3' );
		// Page 3 is out of sight and has not been drawn.
		const heights = await page.evaluate( () => Array.from( document.querySelectorAll( '.flipset-page-wrap' ), ( el ) => el.offsetHeight ) );
		expect( heights ).toHaveLength( 3 );
		expect( new Set( heights ).size ).toBe( 1 );
	} );

	test( 'zooming keeps the reader at the same spot of the page', async ( { page } ) => {
		await open( page, 'flipset-e2e-tagged-scroll', '3' );
		await page.evaluate( () => window.Flipset.get( '.flipset-viewer' ).goTo( 2 ) );
		await page.evaluate( () => {
			document.querySelector( '.flipset-pages' ).scrollTop += 200;
		} );
		await page.waitForTimeout( 300 );
		const before = await page.evaluate( read );
		await page.evaluate( () => window.Flipset.get( '.flipset-viewer' ).zoom( 1.5 ) );
		const after = await page.evaluate( read );
		expect( after.number ).toBe( before.number );
		expect( after.share ).toBeCloseTo( before.share, 1 );
	} );
} );
