const { test, expect } = require( '@playwright/test' );

// The Flipset Viewer block in the editor: placeholder, live preview, text typed in the
// page, and the sidebar's Settings and Styles tabs.

// wp-env's default administrator (see tests/e2e/thumbnails.spec.js).
async function logIn( page ) {
	await page.goto( '/wp-admin/' );
	if ( /wp-login\.php/.test( page.url() ) ) {
		await page.locator( '#user_login' ).fill( 'admin' );
		await page.locator( '#user_pass' ).fill( 'password' );
		await page.locator( '#wp-submit' ).click();
		await page.waitForURL( /wp-admin/ );
	}
}

async function newPageWithBlock( page, attributes ) {
	await page.goto( '/wp-admin/post-new.php?post_type=page' );
	await page.waitForFunction( () => window.wp && window.wp.blocks && window.wp.blocks.getBlockType( 'flipset/viewer' ) );
	return page.evaluate( ( attrs ) => {
		const { dispatch, select } = window.wp.data;
		// No welcome guide or starter patterns over the editor.
		const prefs = dispatch( 'core/preferences' );
		if ( prefs && prefs.set ) {
			prefs.set( 'core/edit-post', 'welcomeGuide', false );
			prefs.set( 'core', 'enableChoosePatternModal', false );
		}
		const block = window.wp.blocks.createBlock( 'flipset/viewer', attrs );
		dispatch( 'core/block-editor' ).insertBlocks( [ block ] );
		dispatch( 'core/block-editor' ).selectBlock( block.clientId );
		const sidebar = dispatch( 'core/edit-post' ) || {};
		if ( sidebar.openGeneralSidebar ) {
			sidebar.openGeneralSidebar( 'edit-post/block' );
		}
		return select( 'core/block-editor' ).getSelectedBlockClientId();
	}, attributes );
}

function attributesOf( page, clientId ) {
	return page.evaluate( ( id ) => window.wp.data.select( 'core/block-editor' ).getBlockAttributes( id ), clientId );
}

// The editor canvas is an iframe on current WordPress; older versions draw it in the page.
function canvas( page ) {
	return page.locator( 'iframe[name="editor-canvas"]' ).count().then( ( n ) => ( n ? page.frameLocator( 'iframe[name="editor-canvas"]' ) : page ) );
}

test.describe( 'Flipset Viewer block in the editor', () => {
	test.beforeEach( async ( { page } ) => {
		// A new page may open WordPress's own starter pattern window, sometimes late:
		// close it whenever it shows up.
		await page.addLocatorHandler( page.getByRole( 'dialog', { name: 'Choose a pattern' } ), async () => {
			await page.keyboard.press( 'Escape' );
		} );
		await logIn( page );
	} );

	test( 'a new block asks for a PDF', async ( { page } ) => {
		await newPageWithBlock( page, {} );
		const frame = await canvas( page );
		await expect( frame.getByText( 'Drop a PDF here, upload one, pick one from the Media Library, or paste its link.' ) ).toBeVisible();
		await expect( frame.getByRole( 'button', { name: 'Media Library' } ) ).toBeVisible();
	} );

	test( 'the sidebar and the page change the block', async ( { page } ) => {
		const id = await newPageWithBlock( page, { file: '/wp-content/plugins/flipset/tests/fixtures/sample.pdf' } );
		const frame = await canvas( page );
		const sidebar = page.locator( '.block-editor-block-inspector' );

		// The first page is drawn in the preview.
		await expect( frame.locator( '.flipset-bp .flipset-block-preview-canvas' ).first() ).toBeVisible( { timeout: 20000 } );

		// The title is typed above the PDF.
		await frame.getByRole( 'textbox', { name: 'Title above the PDF' } ).fill( 'Annual report' );
		expect( ( await attributesOf( page, id ) ).title ).toBe( 'Annual report' );

		// "How it opens" is a row of picture cards.
		await expect( sidebar.getByRole( 'button', { name: 'One page' } ) ).toHaveAttribute( 'aria-pressed', 'true' );
		await sidebar.getByRole( 'button', { name: '3D book' } ).click();
		expect( ( await attributesOf( page, id ) ).view ).toBe( 'flip' );

		// Colours are on the Styles tab.
		await sidebar.getByRole( 'tab', { name: 'Styles' } ).click();
		await sidebar.getByRole( 'button', { name: 'Dark', exact: true } ).first().click();
		expect( ( await attributesOf( page, id ) ).theme ).toBe( 'dark' );
		await expect( frame.locator( '.flipset-bp.is-theme-dark' ) ).toBeVisible();
	} );

	test( 'the pop-up button text is typed in the page', async ( { page } ) => {
		const id = await newPageWithBlock( page, { file: '/wp-content/plugins/flipset/tests/fixtures/sample.pdf', lightbox: 'button' } );
		const frame = await canvas( page );
		await frame.getByRole( 'textbox', { name: 'Button or link text' } ).fill( 'Read the report' );
		expect( ( await attributesOf( page, id ) ).label ).toBe( 'Read the report' );
	} );
	test( 'a template replaces the block and keeps its PDF', async ( { page } ) => {
		const id = await newPageWithBlock( page, { file: '/wp-content/plugins/flipset/tests/fixtures/sample.pdf' } );
		await page.getByRole( 'toolbar', { name: 'Block tools' } ).getByRole( 'button', { name: 'Templates' } ).click();
		const dialog = page.getByRole( 'dialog', { name: 'Start from a template' } );
		await expect( dialog.getByRole( 'button', { name: 'Restaurant menu' } ) ).toBeVisible();
		await dialog.getByRole( 'button', { name: 'Restaurant menu' } ).click();
		await expect( dialog ).toBeHidden();

		const viewers = await page.evaluate( ( oldId ) => {
			const editor = window.wp.data.select( 'core/block-editor' );
			const found = [];
			const walk = ( blocks ) => blocks.forEach( ( block ) => {
				if ( 'flipset/viewer' === block.name ) {
					found.push( { id: block.clientId, file: block.attributes.file, view: block.attributes.view, valid: block.isValid } );
				}
				walk( block.innerBlocks );
			} );
			walk( editor.getBlocks() );
			return { found, oldGone: ! editor.getBlock( oldId ) };
		}, id );
		expect( viewers.oldGone ).toBe( true );
		expect( viewers.found ).toHaveLength( 1 );
		expect( viewers.found[ 0 ].file ).toContain( 'sample.pdf' );
		expect( viewers.found[ 0 ].view ).toBe( 'spread' );
		expect( viewers.found[ 0 ].valid ).toBe( true );
	} );
} );
