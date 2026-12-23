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
		const dialog = page.getByRole( 'dialog', { name: 'Flipset template library' } );
		await expect( dialog.getByRole( 'button', { name: 'Insert Restaurant menu' } ) ).toBeAttached();
		await dialog.getByRole( 'button', { name: 'Insert Restaurant menu' } ).click();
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

	test( 'the top bar button adds a template after the selected block', async ( { page } ) => {
		await newPageWithBlock( page, { file: '/wp-content/plugins/flipset/tests/fixtures/sample.pdf' } );
		const before = await page.evaluate( () => {
			const editor = window.wp.data.select( 'core/block-editor' );
			const paragraph = window.wp.blocks.createBlock( 'core/paragraph', { content: 'Intro' } );
			window.wp.data.dispatch( 'core/block-editor' ).insertBlocks( [ paragraph ], 0 );
			window.wp.data.dispatch( 'core/block-editor' ).selectBlock( paragraph.clientId );
			return editor.getBlocks().length;
		} );
		await expect( page.locator( 'body.flipset-block-selected' ) ).toHaveCount( 0 );

		await page.getByRole( 'button', { name: 'Flipset Templates' } ).click();
		const dialog = page.getByRole( 'dialog', { name: 'Flipset template library' } );
		await dialog.getByRole( 'button', { name: /^Publishing/ } ).click();
		await expect( dialog.getByRole( 'button', { name: 'Insert Restaurant menu' } ) ).toHaveCount( 0 );
		await dialog.getByRole( 'button', { name: 'Insert Magazine issue' } ).click();
		await expect( dialog ).toBeHidden();

		const names = await page.evaluate( () => window.wp.data.select( 'core/block-editor' ).getBlocks().map( ( block ) => block.name ) );
		expect( names.length ).toBeGreaterThan( before );
		// Right after the selected paragraph, and the viewer that was there stays last.
		expect( names[ 0 ] ).toBe( 'core/paragraph' );
		expect( names[ 1 ] ).toBe( 'core/group' );
		expect( names[ names.length - 1 ] ).toBe( 'flipset/viewer' );
	} );
	test( 'pictures make a flipbook', async ( { page } ) => {
		await newPageWithBlock( page, {} );
		// Two pictures, made in the page and uploaded to the Media Library.
		const ids = await page.evaluate( async () => {
			const made = [];
			for ( const color of [ '#7c3aed', '#0f766e' ] ) {
				const picture = document.createElement( 'canvas' );
				picture.width = 600;
				picture.height = 800;
				const context = picture.getContext( '2d' );
				context.fillStyle = color;
				context.fillRect( 0, 0, 600, 800 );
				const blob = await new Promise( ( resolve ) => picture.toBlob( resolve, 'image/png' ) );
				const body = new window.FormData();
				body.append( 'file', new window.File( [ blob ], 'flipset-e2e.png', { type: 'image/png' } ) );
				const media = await window.wp.apiFetch( { path: '/wp/v2/media', method: 'POST', body } );
				made.push( media.id );
			}
			return made.join( ',' );
		} );
		await page.evaluate( ( images ) => {
			const editor = window.wp.data.select( 'core/block-editor' );
			window.wp.data.dispatch( 'core/block-editor' ).updateBlockAttributes( editor.getSelectedBlockClientId(), { images } );
		}, ids );

		const frame = await canvas( page );
		await expect( frame.locator( '.flipset-bp-count' ) ).toHaveText( /1\s*\/\s*2/ );
		await expect( page.getByRole( 'toolbar', { name: 'Block tools' } ).getByRole( 'button', { name: 'Edit images' } ) ).toBeVisible();

		const html = await page.evaluate( async () => {
			const content = window.wp.blocks.serialize( window.wp.data.select( 'core/block-editor' ).getBlocks() );
			const post = await window.wp.apiFetch( { path: '/wp/v2/pages', method: 'POST', data: { title: 'Pictures', status: 'publish', content } } );
			return ( await window.fetch( post.link ) ).text();
		} );
		const match = html.match( /data-images="([^"]*)"/ );
		expect( match ).not.toBeNull();
		const pages = JSON.parse( match[ 1 ].replace( /&quot;/g, '"' ).replace( /&amp;/g, '&' ) );
		expect( pages ).toHaveLength( 2 );
		expect( html ).not.toContain( 'flipset-download' );
	} );
} );

test.describe( 'Flipset Video block in the editor', () => {
	test.beforeEach( async ( { page } ) => {
		await page.addLocatorHandler( page.getByRole( 'dialog', { name: 'Choose a pattern' } ), async () => {
			await page.keyboard.press( 'Escape' );
		} );
		await logIn( page );
	} );

	test( 'a video link shows a cover that loads nothing from YouTube', async ( { page } ) => {
		await page.goto( '/wp-admin/post-new.php?post_type=page' );
		await page.waitForFunction( () => window.wp && window.wp.blocks && window.wp.blocks.getBlockType( 'flipset/video' ) );
		await page.evaluate( () => {
			const prefs = window.wp.data.dispatch( 'core/preferences' );
			if ( prefs && prefs.set ) {
				prefs.set( 'core/edit-post', 'welcomeGuide', false );
				prefs.set( 'core', 'enableChoosePatternModal', false );
			}
			const block = window.wp.blocks.createBlock( 'flipset/video', {} );
			window.wp.data.dispatch( 'core/block-editor' ).insertBlocks( [ block ] );
		} );
		const frame = await canvas( page );
		await expect( frame.getByText( /Paste a YouTube or Vimeo link/ ) ).toBeVisible();

		await page.evaluate( () => {
			const editor = window.wp.data.select( 'core/block-editor' );
			const video = editor.getBlocks().find( ( block ) => 'flipset/video' === block.name );
			window.wp.data.dispatch( 'core/block-editor' ).updateBlockAttributes( video.clientId, { url: 'https://youtu.be/aqz-KE-bpKQ', title: 'Big Buck Bunny' } );
		} );
		await expect( frame.locator( '.flipset-video-play' ) ).toHaveAttribute( 'aria-label', /Big Buck Bunny/ );
		await expect( frame.locator( '.flipset-video-frame' ) ).toHaveAttribute( 'data-embed', /youtube-nocookie\.com\/embed\/aqz-KE-bpKQ/ );

		const html = await page.evaluate( async () => {
			const content = window.wp.blocks.serialize( window.wp.data.select( 'core/block-editor' ).getBlocks() );
			const post = await window.wp.apiFetch( { path: '/wp/v2/pages', method: 'POST', data: { title: 'Video', status: 'publish', content } } );
			return ( await window.fetch( post.link ) ).text();
		} );
		expect( html ).toContain( 'flipset-video-play' );
		expect( html ).not.toContain( '<iframe' );
		expect( html ).not.toContain( 'ytimg.com' );
	} );
} );
