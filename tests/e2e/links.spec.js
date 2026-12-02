const { test, expect } = require( '@playwright/test' );
const { wp, shQuote } = require( './seed' );

// The rule is a site setting, so it is switched on only for these tests and put back afterwards.
// The suite runs one test at a time (workers: 1), so no other page sees it.
test.describe( 'Flipset PDF links in a lightbox', () => {
	test.use( { viewport: { width: 1100, height: 800 } } );

	let original = null;

	test.beforeAll( () => {
		let raw = '';
		try {
			raw = wp( 'option get flipset_settings --format=json' );
		} catch ( e ) {
			raw = ''; // The option has not been saved yet.
		}
		original = raw.startsWith( '{' ) ? JSON.parse( raw ) : {};
		const next = { ...original, pdf_link_lightbox: true, pdf_link_selector: '.in-content a', pdf_link_domains: '' };
		wp( `option update flipset_settings ${ shQuote( JSON.stringify( next ) ) } --format=json` );
	} );

	test.afterAll( () => {
		wp( `option update flipset_settings ${ shQuote( JSON.stringify( original || {} ) ) } --format=json` );
	} );

	test( 'a link that matches the selector opens the viewer in a dialog and Esc gives focus back', async ( { page } ) => {
		await page.goto( '/flipset-e2e-links/' );
		const link = page.getByRole( 'link', { name: 'Read the report' } );
		await expect( link ).toHaveAttribute( 'aria-haspopup', 'dialog' );
		const dialog = page.getByRole( 'dialog' );
		await expect( dialog ).toBeHidden();

		await link.click();
		await expect( dialog ).toBeVisible();
		await expect( dialog ).toHaveAccessibleName( 'Document: Read the report' );
		await expect( dialog.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expect( page ).toHaveURL( /\/flipset-e2e-links\/$/ );

		await page.keyboard.press( 'Escape' );
		await expect( dialog ).toBeHidden();
		await expect( link ).toBeFocused();
	} );

	test( 'a link to a PDF that matches no rule keeps working as a plain link', async ( { page } ) => {
		await page.goto( '/flipset-e2e-links/' );
		await expect( page.getByRole( 'link', { name: 'Read the report' } ) ).toHaveAttribute( 'aria-haspopup', 'dialog' );
		const plain = page.locator( '#plain-link' );
		await expect( plain ).not.toHaveAttribute( 'aria-haspopup', /.+/ );

		// A click nobody cancels would leave the page for the PDF, so cancel it after Flipset has had its say.
		const prevented = await page.evaluate( () => {
			let seen = null;
			document.addEventListener( 'click', ( e ) => {
				seen = e.defaultPrevented;
				e.preventDefault();
			} );
			document.getElementById( 'plain-link' ).click();
			return seen;
		} );
		expect( prevented ).toBe( false );
		await expect( page.getByRole( 'dialog' ) ).toHaveCount( 0 );
	} );
} );
