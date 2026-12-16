const { test, expect } = require( '@playwright/test' );

// tests/fixtures/tagged.pdf (made by bin/make-tagged-pdf.js): three tagged pages. Page 1 has a
// heading, a list and a link to the table near the bottom of page 3; page 2 links to example.org.

async function openTagged( page, slug ) {
	await page.goto( `/${ slug || 'flipset-e2e-tagged' }/` );
	await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
	await expect( page.locator( '.flipset-page-count' ) ).toHaveText( '3' );
}

test.describe( 'Links inside the PDF', () => {
	test( 'an internal link is named, goes to its page, and Back returns', async ( { page } ) => {
		await openTagged( page );
		const link = page.getByRole( 'link', { name: 'Jump to the table on page 3' } );
		await expect( link ).toHaveAttribute( 'title', 'Go to page 3' );

		await link.click();
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '3' );
		const back = page.getByRole( 'button', { name: 'Back to page 1' } );
		await expect( back ).toBeVisible();

		await back.click();
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '1' );
		await expect( back ).toBeHidden();
	} );

	test( 'from the keyboard: Enter follows a link, focus stays in the viewer, Alt+Left goes back', async ( { page } ) => {
		await openTagged( page );
		const link = page.getByRole( 'link', { name: 'Jump to the table on page 3' } );
		await link.focus();
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '3' );
		expect( await page.evaluate( () => !! document.activeElement.closest( '.flipset-viewer' ) ) ).toBe( true );

		await page.keyboard.press( 'Alt+ArrowLeft' );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '1' );
	} );

	test( 'a link to another site says so and opens in a new tab', async ( { page } ) => {
		await openTagged( page );
		await page.locator( '.flipset-next' ).click();
		const link = page.getByRole( 'link', { name: 'Visit example.org (opens in a new tab)' } );
		await expect( link ).toHaveAttribute( 'target', '_blank' );
		await expect( link ).toHaveAttribute( 'rel', /noopener/ );
	} );

	test( 'in scroll view the link brings the spot it points at into view', async ( { page } ) => {
		await openTagged( page, 'flipset-e2e-tagged-scroll' );
		await page.getByRole( 'link', { name: 'Jump to the table on page 3' } ).click();
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '3' );
		// The table is about 60% of the way down page 3, so the top of that page is above the view.
		await expect.poll( () =>
			page.evaluate( () => {
				const pages = document.querySelector( '.flipset-pages' ).getBoundingClientRect();
				const third = document.querySelector( '.flipset-page-wrap[data-page="3"]' ).getBoundingClientRect();
				return Math.round( pages.top - third.top );
			} )
		).toBeGreaterThan( 100 );
	} );

	test( 'every text layer ends with the marker that keeps a dragged selection in order', async ( { page } ) => {
		await openTagged( page );
		await expect( page.locator( '.flipset-text-layer .endOfContent' ) ).toHaveCount( 1 );
	} );
} );

test.describe( 'Text view', () => {
	test( 'shows a tagged page as headings, lists and tables, and follows the page', async ( { page } ) => {
		await openTagged( page );
		await page.locator( '.flipset-more' ).click();
		await page.getByRole( 'menuitemcheckbox', { name: 'Text View' } ).click();
		// The menu closes after a choice, so look the item up without the role (hidden items have none).
		const item = page.locator( '.flipset-textview' );
		await expect( item ).toHaveAttribute( 'aria-checked', 'true' );

		const region = page.getByRole( 'region', { name: 'Text view' } );
		await expect( region ).toBeVisible();
		await expect( region ).toBeFocused();
		await expect( page.locator( '.flipset-pages' ) ).toBeHidden();
		await expect( region.getByRole( 'heading', { level: 2, name: 'Page 1' } ) ).toBeVisible();
		await expect( region.getByRole( 'heading', { level: 3, name: 'Tagged sample' } ) ).toBeVisible();
		await expect( region.getByRole( 'listitem' ) ).toHaveCount( 2 );
		await expect( region ).toContainText( 'Jump to the table on page 3' );
		await expect( region.locator( 'p' ).filter( { hasText: 'This PDF has no tags' } ) ).toHaveCount( 0 );

		await page.keyboard.press( 'ArrowRight' );
		await expect( region.getByRole( 'heading', { level: 4, name: 'Second page' } ) ).toBeVisible();

		await page.locator( '.flipset-page-input' ).fill( '3' );
		await page.locator( '.flipset-page-input' ).press( 'Enter' );
		await expect( region.getByRole( 'table' ) ).toBeVisible();
		await expect( region.getByRole( 'columnheader', { name: 'Name' } ) ).toBeVisible();
		await expect( region ).toContainText( 'Image: A teal circle' );

		await region.focus();
		await page.keyboard.press( 't' );
		await expect( region ).toBeHidden();
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expect( item ).toHaveAttribute( 'aria-checked', 'false' );
	} );

	test( 'says when a PDF has no tags and still shows its words', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await page.locator( '.flipset-viewer' ).focus();
		await page.keyboard.press( 't' );
		const region = page.getByRole( 'region', { name: 'Text view' } );
		await expect( region ).toContainText( 'This PDF has no tags' );
		await expect( region ).toContainText( 'Turn any PDF into a flipbook' );
	} );

	test( 'can be switched from the JavaScript API, with an event', async ( { page } ) => {
		await openTagged( page );
		const result = await page.evaluate( async () => {
			const book = window.Flipset.get( '.flipset-viewer' );
			const seen = new Promise( ( resolve ) => {
				document.addEventListener( 'flipset:textview', ( event ) => resolve( event.detail.on ), { once: true } );
			} );
			await book.setTextView( true );
			return { on: book.isTextView(), event: await seen };
		} );
		expect( result ).toEqual( { on: true, event: true } );
		await expect( page.getByRole( 'region', { name: 'Text view' } ) ).toContainText( 'Tagged sample' );
	} );
} );
