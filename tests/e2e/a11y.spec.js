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
	// Colours are only final once fades and slides have ended; a looping spinner never ends, so skip those.
	await page.evaluate( () =>
		Promise.all(
			document
				.getAnimations()
				.filter( ( a ) => a.playState === 'running' && a.effect && isFinite( a.effect.getComputedTiming().endTime ) )
				.map( ( a ) => a.finished.catch( () => undefined ) )
		)
	);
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

test.describe( 'Accessibility: reading themes, text view and links', () => {
	// D steps through the reading themes: light, dark, sepia, high contrast.
	[ [ 'dark', 1 ], [ 'sepia', 2 ], [ 'contrast', 3 ] ].forEach( ( [ theme, presses ] ) => {
		test( `viewer in the ${ theme } theme`, async ( { page } ) => {
			await page.goto( '/flipset-e2e-multipage/' );
			await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
			await page.locator( '.flipset-viewer' ).focus();
			for ( let i = 0; i < presses; i++ ) {
				await page.keyboard.press( 'd' );
			}
			await expect( page.locator( '.flipset-shell' ) ).toHaveClass( new RegExp( `flipset-theme-${ theme }` ) );
			await page.locator( '.flipset-more' ).click();
			await expectNoSeriousIssues( page, '.flipset-wrap' );
		} );
	} );

	test( 'links inside the PDF and the Back button', async ( { page } ) => {
		await page.goto( '/flipset-e2e-tagged/' );
		await expect( page.locator( '.flipset-annotation-layer a' ).first() ).toBeAttached();
		await expectNoSeriousIssues( page, '.flipset-wrap' );
		await page.locator( '.flipset-annotation-layer a' ).first().click();
		await expect( page.locator( '.flipset-jump-back' ) ).toBeVisible();
		await expectNoSeriousIssues( page, '.flipset-wrap' );
	} );

	[ [ 'light', 0 ], [ 'dark', 1 ], [ 'sepia', 2 ], [ 'contrast', 3 ] ].forEach( ( [ theme, presses ] ) => {
		test( `text view in the ${ theme } theme`, async ( { page } ) => {
			await page.goto( '/flipset-e2e-tagged/' );
			await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
			await page.locator( '.flipset-viewer' ).focus();
			for ( let i = 0; i < presses; i++ ) {
				await page.keyboard.press( 'd' );
			}
			await page.keyboard.press( 't' );
			await expect( page.locator( '.flipset-textview-panel h3' ) ).toBeVisible();
			await expectNoSeriousIssues( page, '.flipset-wrap' );
		} );
	} );

	test( 'phone width: 320 CSS pixels, nothing scrolls sideways (WCAG 1.4.10)', async ( { page } ) => {
		await page.setViewportSize( { width: 320, height: 640 } );
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		const overflow = await page.evaluate( () => {
			const wrap = document.querySelector( '.flipset-wrap' );
			return { wrap: wrap.scrollWidth - wrap.clientWidth, chrome: document.querySelector( '.flipset-chrome' ).scrollWidth - document.querySelector( '.flipset-chrome' ).clientWidth };
		} );
		expect( overflow.wrap ).toBeLessThanOrEqual( 1 );
		expect( overflow.chrome ).toBeLessThanOrEqual( 1 );
		await expectNoSeriousIssues( page, '.flipset-wrap' );
	} );
} );

test.describe( 'Accessibility: keyboard', () => {
	// WCAG 2.4.7: every control reached with Tab shows a focus indicator.
	test( 'every control in the viewer shows where focus is', async ( { page } ) => {
		await page.setViewportSize( { width: 1100, height: 800 } );
		await page.goto( '/flipset-e2e-tagged/' );
		await expect( page.locator( '.flipset-annotation-layer a' ).first() ).toBeAttached();
		await page.locator( '.flipset-wrap' ).evaluate( ( el ) => {
			const start = document.createElement( 'button' );
			start.id = 'a11y-start';
			start.textContent = 'start';
			el.parentNode.insertBefore( start, el );
		} );
		await page.locator( '#a11y-start' ).focus();
		const missing = [];
		const seen = new Set();
		for ( let i = 0; i < 40; i++ ) {
			await page.keyboard.press( 'Tab' );
			const info = await page.evaluate( () => {
				const el = document.activeElement;
				if ( ! el || ! el.closest( '.flipset-wrap' ) ) {
					return null;
				}
				const cs = getComputedStyle( el );
				const shown = ( cs.outlineStyle !== 'none' && parseFloat( cs.outlineWidth ) > 0 ) || ( cs.boxShadow && cs.boxShadow !== 'none' );
				const name = el.getAttribute( 'aria-label' ) || el.getAttribute( 'title' ) || el.textContent.trim().slice( 0, 30 ) || el.className;
				return { name: el.tagName.toLowerCase() + ': ' + name, shown };
			} );
			if ( ! info ) {
				break;
			}
			if ( seen.has( info.name ) ) {
				continue;
			}
			seen.add( info.name );
			if ( ! info.shown ) {
				missing.push( info.name );
			}
		}
		expect( seen.size ).toBeGreaterThan( 8 );
		expect( missing, 'Controls without a visible focus indicator' ).toEqual( [] );
	} );
} );

test.describe( 'Accessibility: keyboard alternatives', () => {
	// WCAG 2.1.1: a page bigger than the view can be moved without a mouse.
	test( 'the arrow keys move around a zoomed page before they turn it', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		const viewer = page.locator( '.flipset-viewer' );
		await viewer.focus();
		for ( let i = 0; i < 4; i++ ) {
			await page.keyboard.press( '+' );
		}
		await expect.poll( () => page.locator( '.flipset-pages' ).evaluate( ( el ) => el.scrollHeight - el.clientHeight ) ).toBeGreaterThan( 100 );
		await page.keyboard.press( 'ArrowDown' );
		await expect.poll( () => page.locator( '.flipset-pages' ).evaluate( ( el ) => el.scrollTop ) ).toBeGreaterThan( 0 );
		await expect( page.locator( '.flipset-page-input' ) ).toHaveValue( '1' );
	} );

	// WCAG 2.5.3 and 4.1.2: a switch keeps its visible name and reports its state.
	test( 'Hand Tool keeps its name and says when it is on', async ( { page } ) => {
		await page.goto( '/flipset-e2e-multipage/' );
		await expect( page.locator( '.flipset-viewer canvas' ).first() ).toBeVisible();
		await page.locator( '.flipset-more' ).click();
		await page.getByRole( 'menuitemcheckbox', { name: 'Hand Tool' } ).click();
		await page.locator( '.flipset-more' ).click();
		await expect( page.getByRole( 'menuitemcheckbox', { name: 'Hand Tool' } ) ).toHaveAttribute( 'aria-checked', 'true' );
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
