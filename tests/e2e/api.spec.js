const { test, expect } = require( '@playwright/test' );

test.describe( 'Flipset JavaScript API', () => {
	test( 'turns pages and zooms, including calls made before the file has loaded', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await page.waitForFunction( () => window.Flipset && window.Flipset.get );

		const result = await page.evaluate( async () => {
			const book = window.Flipset.get( '.flipset-viewer' );
			await book.goTo( 5 );
			const afterGoTo = book.getPage();
			await book.next();
			const afterNext = book.getPage();
			await book.prev();
			await book.goTo( 999 );
			const zoomed = new Promise( ( resolve ) => {
				document.addEventListener( 'flipset:zoom', ( event ) => resolve( event.detail.zoom ), { once: true } );
			} );
			await book.zoom( 1.5 );
			return {
				afterGoTo,
				afterNext,
				last: book.getPage(),
				pages: book.getNumPages(),
				zoom: await zoomed,
				missing: window.Flipset.get( '#no-such-element' ),
			};
		} );

		expect( result ).toEqual( { afterGoTo: 5, afterNext: 6, last: 8, pages: 8, zoom: 1.5, missing: null } );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '8' );
	} );
} );
