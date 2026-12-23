/**
 * Flipset's free block patterns, written as block trees.
 *
 * Not loaded by the plugin. bin/build-patterns.js runs this in a block editor page
 * (wp.blocks must exist), serializes every tree with wp.blocks.serialize() so the
 * markup is exactly what WordPress saves, and writes patterns/<slug>.php.
 *
 * t( 'Text' ) marks a translatable string. In the PHP file it becomes esc_html__()
 * in HTML, or a JSON-safe string inside a block's attributes.
 *
 * Returns { slug: markup } when evaluated.
 */
( function () {
	const B = window.wp.blocks.createBlock;
	const t = ( text ) => '\u27e6' + text + '\u27e7';
	const V = ( attrs ) => B( 'flipset/viewer', attrs || {} );

	const pad = ( top, side ) => ( { top, bottom: top, left: side || '0', right: side || '0' } );
	const kicker = ( text, color, align ) =>
		B( 'core/paragraph', {
			content: text,
			align,
			style: {
				typography: { fontSize: '0.8rem', fontWeight: '600', letterSpacing: '0.12em', textTransform: 'uppercase' },
				color: { text: color },
			},
		} );
	const heading = ( text, level, extra ) => B( 'core/heading', Object.assign( { content: text, level: level || 2 }, extra || {} ) );
	const para = ( text, extra ) => B( 'core/paragraph', Object.assign( { content: text }, extra || {} ) );
	const muted = ( text, color, align ) => para( text, { align, style: { color: { text: color || '#64748b' } } } );
	const pill = ( text, background, color, outline ) =>
		B( 'core/button', {
			text,
			className: outline ? 'is-style-outline' : undefined,
			style: {
				color: outline ? { text: color } : { background, text: color },
				border: { radius: '999px' },
			},
		} );
	const buttons = ( list, justify ) => B( 'core/buttons', justify ? { layout: { type: 'flex', justifyContent: justify } } : {}, list );
	const spacer = ( height ) => B( 'core/spacer', { height } );

	const patterns = {};

	// 1. A dark hero with a 3D book next to the text.
	patterns[ 'hero-flipbook' ] = B(
		'core/group',
		{
			align: 'full',
			style: {
				color: { gradient: 'linear-gradient(135deg,#1e1b4b 0%,#4c1d95 55%,#7c3aed 100%)', text: '#ffffff' },
				spacing: { padding: pad( '5rem', '1.5rem' ) },
			},
			layout: { type: 'constrained' },
		},
		[
			B( 'core/columns', { align: 'wide', verticalAlignment: 'center', style: { spacing: { blockGap: { left: '3rem' } } } }, [
				B( 'core/column', { width: '42%', verticalAlignment: 'center' }, [
					kicker( t( 'New edition' ), '#c4b5fd' ),
					heading( t( 'Read our catalogue like a real book' ), 2, { style: { typography: { fontSize: 'clamp(2rem, 4vw, 3.2rem)', lineHeight: '1.1' } } } ),
					muted( t( 'Turn the pages, zoom in and search inside. It works on every phone, tablet and screen.' ), '#e9d5ff' ),
					buttons( [ pill( t( 'Start reading' ), '#ffffff', '#4c1d95' ), pill( t( 'Download PDF' ), '', '#ffffff', true ) ] ),
				] ),
				B( 'core/column', { width: '58%', verticalAlignment: 'center' }, [
					V( { view: 'flip', ratio: 'auto', theme: 'dark', toolbar: 'glass', accent: '#a78bfa' } ),
				] ),
			] ),
		]
	);

	// 2. A centred brochure as a wide flip book.
	patterns.brochure = B( 'core/group', { align: 'wide', style: { spacing: { padding: pad( '4rem' ) } }, layout: { type: 'constrained' } }, [
		kicker( t( 'Brochure 2026' ), '#7c3aed', 'center' ),
		heading( t( 'Everything we offer, in one place' ), 2, { textAlign: 'center' } ),
		muted( t( 'Flip through our products and services, or download the brochure to read later.' ), '#64748b', 'center' ),
		spacer( '1.5rem' ),
		V( { align: 'wide', view: 'flip', ratio: 'auto', toolbar: 'light', accent: '#7c3aed' } ),
	] );

	// 3. A dark restaurant menu: two pages side by side, opening hours under it.
	const hours = ( label, value ) => para( '<strong>' + label + '</strong><br>' + value, { align: 'center', style: { color: { text: '#d6d3d1' } } } );
	patterns.menu = B(
		'core/group',
		{
			align: 'full',
			style: { color: { background: '#1c1917', text: '#fafaf9' }, spacing: { padding: pad( '5rem', '1.5rem' ) } },
			layout: { type: 'constrained' },
		},
		[
			kicker( t( 'Seasonal menu' ), '#d6b47a', 'center' ),
			heading( t( 'Today at our table' ), 2, { textAlign: 'center' } ),
			muted( t( 'Served every day from 12:00 to 22:00. Ask us about vegan and gluten-free dishes.' ), '#d6d3d1', 'center' ),
			spacer( '1rem' ),
			V( { align: 'wide', view: 'spread', ratio: 'auto', theme: 'dark', toolbar: 'dark', accent: '#d6b47a', download: false } ),
			spacer( '1.5rem' ),
			B( 'core/columns', {}, [
				B( 'core/column', {}, [ hours( t( 'Lunch' ), '12:00 – 15:00' ) ] ),
				B( 'core/column', {}, [ hours( t( 'Dinner' ), '18:00 – 22:00' ) ] ),
				B( 'core/column', {}, [ hours( t( 'Book a table' ), '+00 000 000 000' ) ] ),
			] ),
		]
	);

	// 4. A magazine issue: the cover opens the issue in a pop-up.
	const story = ( text ) => para( '— ' + text, { style: { spacing: { margin: { top: '0.4rem', bottom: '0.4rem' } } } } );
	patterns[ 'magazine-issue' ] = B( 'core/group', { align: 'wide', style: { spacing: { padding: pad( '4rem' ) } }, layout: { type: 'constrained' } }, [
		B( 'core/columns', { align: 'wide', verticalAlignment: 'center', style: { spacing: { blockGap: { left: '3rem' } } } }, [
			B( 'core/column', { width: '38%', verticalAlignment: 'center' }, [ V( { lightbox: 'cover', label: t( 'Read the issue' ), accent: '#e11d48' } ) ] ),
			B( 'core/column', { width: '62%', verticalAlignment: 'center' }, [
				kicker( t( 'Issue 12 · Spring 2026' ), '#e11d48' ),
				heading( t( 'The spring issue is here' ), 2, { style: { typography: { fontSize: 'clamp(1.8rem, 3.5vw, 2.6rem)', lineHeight: '1.15' } } } ),
				muted( t( 'Stories, interviews and ideas from our community. Tap the cover to read it full screen.' ) ),
				heading( t( 'In this issue' ), 3, { style: { typography: { fontSize: '1rem', fontWeight: '700' } } } ),
				story( t( 'A conversation with our founder' ) ),
				story( t( 'Ten places to visit this season' ) ),
				story( t( 'Recipes from our readers' ) ),
			] ),
		] ),
	] );

	// 5. A report on a soft panel: what is inside on the left, a cover on the right.
	const check = ( text ) => para( '✓ ' + text, { style: { spacing: { margin: { top: '0.3rem', bottom: '0.3rem' } } } } );
	patterns[ 'lead-magnet' ] = B(
		'core/group',
		{
			align: 'wide',
			style: {
				color: { background: '#f0fdfa', text: '#0f172a' },
				border: { radius: '24px' },
				spacing: { padding: pad( '3rem', '3rem' ) },
			},
			layout: { type: 'constrained' },
		},
		[
			B( 'core/columns', { align: 'wide', verticalAlignment: 'center', style: { spacing: { blockGap: { left: '3rem' } } } }, [
				B( 'core/column', { width: '45%', verticalAlignment: 'center' }, [
					kicker( t( 'Free report' ), '#0f766e' ),
					heading( t( 'The 2026 industry report' ), 2 ),
					muted( t( 'Key numbers, trends and what they mean for you, in 24 pages.' ), '#475569' ),
					check( t( '12 charts and tables' ) ),
					check( t( 'Interviews with 30 experts' ) ),
					check( t( 'A one-page summary to share' ) ),
					spacer( '0.5rem' ),
					buttons( [ pill( t( 'Download the report' ), '#0f766e', '#ffffff' ) ] ),
				] ),
				B( 'core/column', { width: '55%', verticalAlignment: 'center' }, [
					V( { poster: 'true', ratio: '210:297', max_height: '640px', toolbar: 'light', accent: '#0f766e' } ),
				] ),
			] ),
		]
	);

	// 6. A grid of three covers, each opening its own catalogue.
	const shelf = ( title, pages ) =>
		B( 'core/column', {}, [
			V( { lightbox: 'cover' } ),
			heading( title, 3, { textAlign: 'center', style: { typography: { fontSize: '1.05rem' } } } ),
			muted( pages, '#64748b', 'center' ),
		] );
	patterns[ 'catalog-grid' ] = B( 'core/group', { align: 'wide', style: { spacing: { padding: pad( '4rem' ) } }, layout: { type: 'constrained' } }, [
		heading( t( 'Browse our catalogues' ), 2, { textAlign: 'center' } ),
		muted( t( 'Click a cover to open it.' ), '#64748b', 'center' ),
		spacer( '1rem' ),
		B( 'core/columns', { align: 'wide', style: { spacing: { blockGap: { left: '2rem' } } } }, [
			shelf( t( 'Spring collection' ), t( '36 pages' ) ),
			shelf( t( 'Home and living' ), t( '48 pages' ) ),
			shelf( t( 'Price list' ), t( '12 pages' ) ),
		] ),
	] );

	// 7. An annual report: three key figures above the report.
	const figure = ( value, label ) =>
		B( 'core/column', {}, [
			B(
				'core/group',
				{ style: { color: { background: '#eff6ff' }, border: { radius: '16px' }, spacing: { padding: pad( '1.5rem', '1rem' ) } }, layout: { type: 'constrained' } },
				[
					para( value, { align: 'center', style: { typography: { fontSize: '2.4rem', fontWeight: '700', lineHeight: '1.1' }, color: { text: '#1d4ed8' } } } ),
					muted( label, '#475569', 'center' ),
				]
			),
		] );
	patterns[ 'annual-report' ] = B( 'core/group', { align: 'wide', style: { spacing: { padding: pad( '4rem' ) } }, layout: { type: 'constrained' } }, [
		kicker( t( 'Annual report 2026' ), '#2563eb', 'center' ),
		heading( t( 'A year of steady growth' ), 2, { textAlign: 'center' } ),
		spacer( '1rem' ),
		B( 'core/columns', { align: 'wide' }, [ figure( '+24%', t( 'Revenue' ) ), figure( '1.2M', t( 'Readers reached' ) ), figure( '38', t( 'Countries' ) ) ] ),
		spacer( '1.5rem' ),
		V( { align: 'wide', view: 'spread', ratio: 'auto', toolbar: 'light', accent: '#2563eb' } ),
	] );

	// 8. A research paper: title, authors, abstract, the paper and how to cite it.
	patterns[ 'research-paper' ] = B( 'core/group', { style: { spacing: { padding: pad( '4rem' ) } }, layout: { type: 'constrained' } }, [
		kicker( t( 'Research paper · 2026' ), '#6366f1' ),
		heading( t( 'The title of your paper' ), 1, { style: { typography: { fontSize: 'clamp(1.9rem, 4vw, 2.8rem)', lineHeight: '1.15' } } } ),
		muted( t( 'Author One, Author Two · Your institution' ) ),
		B(
			'core/group',
			{
				style: {
					color: { background: '#f8fafc' },
					border: { left: { color: '#6366f1', width: '4px', style: 'solid' } },
					spacing: { padding: { top: '1.25rem', bottom: '1.25rem', left: '1.5rem', right: '1.5rem' } },
				},
				layout: { type: 'constrained' },
			},
			[ para( '<strong>' + t( 'Abstract.' ) + '</strong> ' + t( 'A short summary of the question, the method and the main finding, in three or four sentences.' ) ) ]
		),
		spacer( '1rem' ),
		V( { view: 'scroll', height: '760px', toolbar: 'light', theme: 'light', accent: '#6366f1' } ),
		para( t( 'Cite as: Author, A. (2026). The title of your paper. Journal name, 12(3), 45–67.' ), {
			style: { typography: { fontSize: '0.85rem' }, color: { text: '#64748b' } },
		} ),
	] );

	// 9. An event: the programme opens in a pop-up, the days are listed beside it.
	const day = ( label, text ) =>
		para( '<strong>' + label + '</strong><br>' + text, { style: { color: { text: '#ccfbf1' }, spacing: { margin: { top: '0', bottom: '1rem' } } } } );
	patterns[ 'event-programme' ] = B(
		'core/group',
		{
			align: 'full',
			style: {
				color: { gradient: 'linear-gradient(160deg,#0f172a 0%,#134e4a 100%)', text: '#ffffff' },
				spacing: { padding: pad( '5rem', '1.5rem' ) },
			},
			layout: { type: 'constrained' },
		},
		[
			B( 'core/columns', { align: 'wide', verticalAlignment: 'center', style: { spacing: { blockGap: { left: '3rem' } } } }, [
				B( 'core/column', { width: '58%', verticalAlignment: 'center' }, [
					kicker( t( '12–14 June 2026 · City Hall' ), '#5eead4' ),
					heading( t( 'Three days of talks, workshops and music' ), 2, { style: { typography: { fontSize: 'clamp(1.9rem, 4vw, 3rem)', lineHeight: '1.1' } } } ),
					muted( t( 'The full programme with times, rooms and speakers. Open it on your phone during the event.' ), '#ccfbf1' ),
					V( { lightbox: 'button', label: t( 'See the programme' ), accent: '#14b8a6' } ),
				] ),
				B( 'core/column', { width: '42%', verticalAlignment: 'center' }, [
					B(
						'core/group',
						{
							style: {
								color: { background: 'rgba(255,255,255,0.07)' },
								border: { radius: '18px', width: '1px', color: 'rgba(255,255,255,0.15)', style: 'solid' },
								spacing: { padding: pad( '1.75rem', '1.75rem' ) },
							},
							layout: { type: 'constrained' },
						},
						[
							day( t( 'Day 1' ), t( 'Opening and keynotes' ) ),
							day( t( 'Day 2' ), t( 'Workshops in four rooms' ) ),
							day( t( 'Day 3' ), t( 'Panels and the closing concert' ) ),
						]
					),
				] ),
			] ),
		]
	);

	// 10. A newsletter archive: one row per issue, each opening in a pop-up.
	const issue = ( date, topic ) =>
		B(
			'core/group',
			{
				style: {
					border: { bottom: { color: '#e2e8f0', width: '1px', style: 'solid' } },
					spacing: { padding: { top: '0.9rem', bottom: '0.9rem' } },
				},
				layout: { type: 'flex', flexWrap: 'wrap', justifyContent: 'space-between' },
			},
			[ para( '<strong>' + date + '</strong> · ' + topic ), V( { lightbox: 'link', label: t( 'Read online' ) } ) ]
		);
	patterns[ 'newsletter-archive' ] = B( 'core/group', { style: { spacing: { padding: pad( '4rem' ) } }, layout: { type: 'constrained' } }, [
		heading( t( 'Newsletter archive' ), 2 ),
		muted( t( 'Every issue, ready to read online.' ) ),
		spacer( '0.5rem' ),
		issue( t( 'December 2026' ), t( 'The year in review' ) ),
		issue( t( 'November 2026' ), t( 'New products' ) ),
		issue( t( 'October 2026' ), t( 'Behind the scenes' ) ),
	] );

	const out = {};
	Object.keys( patterns ).forEach( ( slug ) => {
		out[ slug ] = window.wp.blocks.serialize( [ patterns[ slug ] ] );
	} );
	return out;
} )();
