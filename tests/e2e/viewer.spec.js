const fs = require( 'fs' );
const path = require( 'path' );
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

test.describe( 'Flipset right-to-left book', () => {
	test.use( { viewport: { width: 1100, height: 800 } } );

	test( 'mirrors the toolbar, seats the first page at the left and turns with the left arrow', async ( { page } ) => {
		await page.goto( '/flipset-e2e-rtl/' );
		const shell = page.locator( '.flipset-shell' );
		await expect( shell ).toHaveAttribute( 'dir', 'rtl' );
		await expect( shell ).toHaveClass( /is-rtl/ );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();

		// The cover is moved to its side once every page of the spread has drawn, so wait for it.
		await expect.poll( () =>
			page.evaluate( () => {
				const x = ( sel ) => document.querySelector( sel ).getBoundingClientRect().left;
				const v = document.querySelector( '.flipset-viewer' ).getBoundingClientRect();
				const cover = document.querySelector( '.flipset-page-wrap' ).getBoundingClientRect();
				return {
					prevIsRightOfNext: x( '.flipset-prev' ) > x( '.flipset-next' ),
					coverInLeftHalf: cover.left + cover.width / 2 < v.left + v.width / 2,
				};
			} )
		).toEqual( { prevIsRightOfNext: true, coverInLeftHalf: true } );

		await page.locator( '.flipset-viewer' ).focus();
		await page.keyboard.press( 'ArrowRight' );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '1' ); // Right goes back: nothing before page 1.
		await page.keyboard.press( 'ArrowLeft' );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '2' );

		// In the spread, page 2 is the right-hand page.
		await expect( page.locator( '.flipset-flip-stage' ) ).toHaveCount( 0 );
		const order = await page.evaluate( () =>
			[ ...document.querySelectorAll( '.flipset-page-wrap' ) ]
				.sort( ( a, b ) => a.getBoundingClientRect().left - b.getBoundingClientRect().left )
				.map( ( el ) => el.getAttribute( 'data-page' ) )
		);
		expect( order ).toEqual( [ '3', '2' ] );
	} );

	test( 'a click on the left half goes on, on the right half goes back', async ( { page } ) => {
		await page.goto( '/flipset-e2e-rtl/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		const input = page.locator( '.flipset-page-input' );
		const pages = page.locator( '.flipset-pages' );
		const box = await pages.boundingBox();
		await pages.click( { position: { x: box.width * 0.1, y: box.height * 0.95 } } ); // Scrolls the book into view first.
		await expect( input ).toHaveValue( '2' );
		await expect( page.locator( '.flipset-flip-stage' ) ).toHaveCount( 0 );
		await pages.click( { position: { x: box.width * 0.9, y: box.height * 0.95 } } );
		await expect( input ).toHaveValue( '1' );
	} );

	test( 'leaves the browser its own Ctrl and Alt shortcuts', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		const taken = await page.evaluate( () => {
			const viewer = document.querySelector( '.flipset-viewer' );
			const press = ( init ) => ! viewer.dispatchEvent( new KeyboardEvent( 'keydown', { bubbles: true, cancelable: true, ...init } ) );
			return {
				ctrl: [ 'r', 'd', 'j', 'k', '=', '-', '0' ].filter( ( key ) => press( { key, ctrlKey: true } ) || press( { key, metaKey: true } ) ),
				back: press( { key: 'ArrowLeft', altKey: true } ),
				find: press( { key: 'f', ctrlKey: true } ),
			};
		} );
		expect( taken ).toEqual( { ctrl: [], back: false, find: true } );
	} );

	test( 'a left-to-right book is unchanged', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expect( page.locator( '.flipset-shell' ) ).not.toHaveClass( /is-rtl/ );
		await expect( page.locator( '.flipset-shell' ) ).not.toHaveAttribute( 'dir', /.*/ );
	} );
} );

test.describe( 'Flipset book look', () => {
	test.use( { viewport: { width: 1100, height: 800 } } );

	test( 'the cover is a hard board with page edges, and a spread has a left and a right page', async ( { page } ) => {
		await page.goto( '/flipset-e2e-rtl/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();

		// Right-to-left book: page 1 is the cover, seated at the left.
		const cover = page.locator( '.flipset-page-wrap' );
		await expect( cover ).toHaveClass( /is-hard-cover/ );
		await expect( cover ).toHaveClass( /is-left-page/ );
		await expect( page.locator( '.flipset-flip-edge' ) ).toHaveCount( 1 );
		await expect( page.locator( '.flipset-flip-edge.is-right' ) ).toHaveCount( 0 );

		await page.locator( '.flipset-viewer' ).focus();
		await page.keyboard.press( 'ArrowLeft' );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '2' );
		await expect( page.locator( '.flipset-page-wrap.is-hard-cover' ) ).toHaveCount( 0 );
		await expect( page.locator( '.flipset-page-wrap.is-left-page.has-mate' ) ).toHaveCount( 1 );
		await expect( page.locator( '.flipset-page-wrap.is-right-page.has-mate' ) ).toHaveCount( 1 );
		await expect( page.locator( '.flipset-flip-edge' ) ).toHaveCount( 2 );
	} );
} );

test.describe( 'Flipset auto-flip slideshow', () => {
	test( 'turns pages by itself, pauses on S and plays again', async ( { page } ) => {
		await page.goto( '/flipset-e2e-autoflip/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		const input = page.locator( '.flipset-page-input' );
		await page.locator( '.flipset-shell' ).scrollIntoViewIfNeeded();
		await expect( page.locator( '.flipset-shell' ) ).toHaveClass( /is-autoflip/ );
		await expect( input ).not.toHaveValue( '1', { timeout: 8000 } );

		// The pointer is parked away from the book, so it never counts as hovering.
		await page.locator( '.flipset-viewer' ).focus();
		await page.keyboard.press( 's' );
		await expect( page.locator( '.flipset-shell' ) ).not.toHaveClass( /is-autoflip/ );
		const held = await input.inputValue();
		await page.waitForTimeout( 3000 );
		await expect( input ).toHaveValue( held );
		await expect( page.locator( '.flipset-page-live' ) ).toHaveText( 'Slideshow paused' );

		await page.keyboard.press( 's' );
		await expect( page.locator( '.flipset-shell' ) ).toHaveClass( /is-autoflip/ );
		await expect( input ).not.toHaveValue( held, { timeout: 8000 } );
	} );

	test( 'does not start on its own when the visitor asks for reduced motion, but can be played', async ( { page } ) => {
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await page.goto( '/flipset-e2e-autoflip/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await page.locator( '.flipset-shell' ).scrollIntoViewIfNeeded();
		await page.waitForTimeout( 3500 );
		await expect( page.locator( '.flipset-shell' ) ).not.toHaveClass( /is-autoflip/ );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '1' );

		await page.locator( '.flipset-more' ).click();
		await page.locator( '.flipset-autoflip' ).click();
		await page.mouse.move( 0, 0 ); // A pointer resting on the book holds the slideshow.
		await expect( page.locator( '.flipset-autoflip' ) ).toHaveAttribute( 'aria-checked', 'true' );
		await expect( page.locator( '.flipset-page-input' ) ).not.toHaveValue( '1', { timeout: 8000 } );
	} );
} );

test.describe( 'Flipset lightbox', () => {
	test.use( { viewport: { width: 1100, height: 800 } } );

	test( 'opens from a button, traps focus, hides the page, and Esc gives focus back', async ( { page } ) => {
		await page.goto( '/flipset-e2e-lightbox/' );
		const opener = page.getByRole( 'button', { name: 'Open the booklet' } );
		await expect( opener ).toBeVisible();
		const dialog = page.getByRole( 'dialog' );
		await expect( dialog ).toBeHidden();

		await opener.click();
		await expect( dialog ).toBeVisible();
		await expect( dialog.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expect( page.locator( 'html' ) ).toHaveClass( /flipset-lightbox-open/ );
		// PDF.js adds hidden helpers to <body> while it renders (a filter SVG, a measuring
		// canvas). Nobody can see, reach or hear them, so only rendered elements count.
		const setAside = await page.evaluate( () =>
			[ ...document.body.children ]
				.filter( ( el ) => ! el.matches( '.flipset-lightbox, script, style, link, template' ) )
				.filter( ( el ) => {
					const style = getComputedStyle( el );
					return style.display !== 'none' && style.visibility !== 'hidden';
				} )
				.every( ( el ) => el.hasAttribute( 'inert' ) )
		);
		expect( setAside ).toBe( true );

		// Tab goes round inside the dialog: from the last control back to the first.
		const focusable = dialog.locator( 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])' );
		await focusable.last().focus();
		await page.keyboard.press( 'Tab' );
		await expect( dialog.locator( '.flipset-lightbox-close' ) ).toBeFocused();

		await page.keyboard.press( 'Escape' );
		await expect( dialog ).toBeHidden();
		await expect( page.locator( 'html' ) ).not.toHaveClass( /flipset-lightbox-open/ );
		await expect( opener ).toBeFocused();
		await expect( page.locator( '[inert]' ) ).toHaveCount( 0 );
	} );

	test( 'Esc closes the More menu first, and keys still work after a click on the toolbar', async ( { page } ) => {
		await page.goto( '/flipset-e2e-lightbox/' );
		const opener = page.getByRole( 'button', { name: 'Open the booklet' } );
		const dialog = page.getByRole( 'dialog' );
		await opener.click();
		await expect( dialog.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();

		const more = dialog.locator( '.flipset-more' );
		const menu = dialog.locator( '.flipset-more-menu' );
		await more.focus();
		await page.keyboard.press( 'Enter' );
		await expect( menu.locator( '.flipset-more-item' ).first() ).toBeFocused();
		await page.keyboard.press( 'ArrowDown' );
		await expect( menu.locator( '.flipset-more-item' ).nth( 1 ) ).toBeFocused();
		await page.keyboard.press( 'Escape' );
		await expect( menu ).toBeHidden();
		await expect( dialog ).toBeVisible();
		await expect( more ).toBeFocused();

		// An empty part of the toolbar.
		const bar = await dialog.locator( '.flipset-chrome' ).boundingBox();
		await page.mouse.click( bar.x + 6, bar.y + bar.height - 4 );
		await page.keyboard.press( 'Escape' );
		await expect( dialog ).toBeHidden();
		await expect( opener ).toBeFocused();
	} );

	test( 'the close button and the backdrop close it, and it opens again', async ( { page } ) => {
		await page.goto( '/flipset-e2e-lightbox/' );
		const opener = page.getByRole( 'button', { name: 'Open the booklet' } );
		const dialog = page.getByRole( 'dialog' );

		await opener.click();
		await expect( dialog ).toBeVisible();
		await dialog.getByRole( 'button', { name: 'Close' } ).click();
		await expect( dialog ).toBeHidden();

		await opener.click();
		await expect( dialog ).toBeVisible();
		await expect( dialog.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await page.mouse.click( 8, 400 ); // The dark backdrop, outside the panel.
		await expect( dialog ).toBeHidden();
	} );
} );

test.describe( 'Flipset loader', () => {
	test( 'shows a page outline and a progress bar until the first page is drawn', async ( { page } ) => {
		let release;
		const held = new Promise( ( resolve ) => {
			release = resolve;
		} );
		await page.route( /\.pdf(\?.*)?$/, async ( route ) => {
			await held;
			await route.continue();
		} );

		await page.goto( '/flipset-e2e-viewer/', { waitUntil: 'domcontentloaded' } );
		const loader = page.locator( '.flipset-loader' );
		await expect( loader.locator( '.flipset-skeleton' ) ).toBeVisible();
		await expect( page.getByRole( 'progressbar', { name: 'Loading document…' } ) ).toBeVisible();
		await expect( page.locator( '.flipset-status' ) ).toHaveText( 'Loading document…' );

		release();
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expect( loader ).toHaveCount( 0 );
	} );
} );

test.describe( 'Flipset load errors', () => {
	test( 'a missing file says so, and Try again loads it once it is there', async ( { page } ) => {
		const pdf = fs.readFileSync( path.join( __dirname, '../fixtures/sample.pdf' ) );
		let hits = 0;
		let fixed = false;
		await page.route( '**/flipset-e2e-no-such-file.pdf', ( route ) => {
			hits++;
			if ( fixed ) {
				return route.fulfill( { status: 200, contentType: 'application/pdf', body: pdf } );
			}
			return route.fulfill( { status: 404, contentType: 'text/plain', body: 'Not found' } );
		} );

		await page.goto( '/flipset-e2e-missing/' );
		const status = page.locator( '.flipset-status' );
		await expect( status ).toContainText( 'This PDF was not found' );
		await expect( status ).toHaveAttribute( 'role', 'alert' );
		await expect( status.locator( 'a' ) ).toHaveAttribute( 'href', /flipset-e2e-no-such-file\.pdf$/ );

		fixed = true;
		await status.getByRole( 'button', { name: 'Try again' } ).click();
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expect( status ).toBeHidden();
		expect( hits ).toBeGreaterThan( 1 );
	} );

	test( 'a response that is not a PDF is called a damaged file', async ( { page } ) => {
		await page.route( '**/flipset-e2e-no-such-file.pdf', ( route ) =>
			route.fulfill( { status: 200, contentType: 'application/pdf', body: 'this is not a pdf at all' } )
		);
		await page.goto( '/flipset-e2e-missing/' );
		await expect( page.locator( '.flipset-status' ) ).toContainText( 'not a readable PDF' );
		await expect( page.getByRole( 'button', { name: 'Try again' } ) ).toBeVisible();
	} );
} );

test.describe( 'Flipset shortcuts guide', () => {
	test( '? opens it, Esc closes it and focus goes back to the viewer', async ( { page } ) => {
		await page.goto( '/flipset-e2e-viewer/' );
		const viewer = page.locator( '.flipset-viewer' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await viewer.focus();

		const guide = page.locator( '.flipset-shortcuts-modal' );
		await page.keyboard.press( '?' );
		await expect( guide ).toBeVisible();
		await expect( guide.locator( '.flipset-shortcuts-heading' ) ).toHaveText( [ 'Turn pages', 'View', 'Tools' ] );
		await expect( page.locator( '.flipset-modal-close' ).first() ).toBeFocused();

		// Tab goes between the close button and the list, which scrolls, and stays in the guide.
		await page.keyboard.press( 'Tab' );
		await expect( guide.locator( '.flipset-modal-body' ) ).toBeFocused();
		await page.keyboard.press( 'Tab' );
		await expect( page.locator( '.flipset-modal-close' ).first() ).toBeFocused();

		await page.keyboard.press( 'Escape' );
		await expect( guide ).toBeHidden();
		await expect( viewer ).toBeFocused();
	} );

	test( 'the More tools item opens it and focus returns to the menu button', async ( { page } ) => {
		await page.goto( '/flipset-e2e-viewer/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await page.locator( '.flipset-more' ).click();
		await page.locator( '.flipset-shortcuts-btn' ).click();
		const guide = page.locator( '.flipset-shortcuts-modal' );
		await expect( guide ).toBeVisible();
		await page.keyboard.press( '?' );
		await expect( guide ).toBeHidden();
		await expect( page.locator( '.flipset-more' ) ).toBeFocused();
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

test.describe( 'Flipset zoom on a touch screen', () => {
	test.use( { viewport: { width: 700, height: 800 }, hasTouch: true } );

	test( 'a double-tap zooms in and another zooms back to fit; the zoom is remembered', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		const label = page.locator( '.flipset-zoom-label' );
		await expect( label ).toHaveText( 'Fit page' );

		const box = await page.locator( '.flipset-viewer canvas' ).first().boundingBox();
		const x = box.x + box.width / 2;
		const y = box.y + box.height / 2;
		await page.touchscreen.tap( x, y );
		await page.touchscreen.tap( x, y );
		await expect( label ).toHaveText( '200%' );

		await page.reload();
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await expect( page.locator( '.flipset-zoom-label' ) ).toHaveText( '200%' );

		// Zoomed in, the page is bigger than the pane: tap the middle of the pane, which is always on the page.
		const pane = await page.locator( '.flipset-pages' ).boundingBox();
		await page.touchscreen.tap( pane.x + pane.width / 2, pane.y + pane.height / 2 );
		await page.touchscreen.tap( pane.x + pane.width / 2, pane.y + pane.height / 2 );
		await expect( page.locator( '.flipset-zoom-label' ) ).toHaveText( 'Fit page' );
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
