/**
 * The Flipset template library: a window that lists the block patterns in the Flipset
 * category (Flipset's own, and any an add-on registers there). It opens from the
 * empty Viewer block, the block toolbar and the editor's top bar (topbar.js).
 * A PDF already picked goes into the layout's viewers.
 */
import { createElement, useState, useMemo, useSelect, __, sprintf, blockEditor, components, parse, cloneBlock, createBlock } from './wp';

const { BlockPreview, BlockControls } = blockEditor;
const { Modal, Button, Spinner, ToolbarGroup, ToolbarButton } = components;

const CATEGORY = 'flipset';
const NONE = [];

// Filter chips. A template is in a group when one of its keywords is in the list;
// one with none of them (an add-on's, say) shows under "All" only.
const GROUPS = [
	{ key: 'business', label: __( 'Business', 'flipset' ), words: [ 'landing', 'products', 'services', 'catalogue', 'catalog', 'annual', 'figures', 'brochure', 'hero' ] },
	{ key: 'publishing', label: __( 'Publishing', 'flipset' ), words: [ 'magazine', 'newsletter', 'ebook', 'whitepaper', 'issues', 'issue' ] },
	{ key: 'food-events', label: __( 'Food & events', 'flipset' ), words: [ 'restaurant', 'menu', 'food', 'cafe', 'event', 'conference', 'programme' ] },
	{ key: 'education', label: __( 'Education', 'flipset' ), words: [ 'research', 'paper', 'academic', 'study' ] },
];

function inGroup( pattern, group ) {
	return ( pattern.keywords || [] ).some( ( word ) => group.words.indexOf( String( word ).toLowerCase() ) !== -1 );
}

function matches( pattern, query ) {
	if ( ! query ) {
		return true;
	}
	const text = [ pattern.title, pattern.description ].concat( pattern.keywords || [] ).join( ' ' ).toLowerCase();
	return query
		.toLowerCase()
		.split( /\s+/ )
		.filter( Boolean )
		.every( ( word ) => text.indexOf( word ) !== -1 );
}

/**
 * The patterns in the Flipset category. WordPress 6.4+ keeps them in core-data
 * (loaded over REST); older versions put them in the block editor settings.
 *
 * @return {Object} { list: the Flipset patterns, loading: still fetching them }.
 */
function useTemplates() {
	const found = useSelect( ( select ) => {
		const core = select( 'core' );
		let list = core && core.getBlockPatterns ? core.getBlockPatterns() : null;
		// Still on its way over REST: the window says so instead of "none found".
		const loading = !! ( core && core.getBlockPatterns && core.hasFinishedResolution && ! core.hasFinishedResolution( 'getBlockPatterns' ) );
		if ( ! list || ! list.length ) {
			const settings = select( 'core/block-editor' ).getSettings() || {};
			list = settings.__experimentalBlockPatterns || NONE;
		}
		// The store's own array, so the result stays equal until the patterns change.
		return { loading: loading && ! list.length, all: list };
	}, [] );
	const list = useMemo( () => found.all.filter( ( pattern ) => ( pattern.categories || [] ).indexOf( CATEGORY ) !== -1 ), [ found.all ] );
	return { loading: found.loading, list };
}

/**
 * Put the chosen PDF (or pictures) into every Flipset viewer in a list of blocks
 * that has none.
 *
 * @param {Object[]} blocks Parsed blocks.
 * @param {Object}   source { file, images }.
 * @return {Object[]} New blocks.
 */
export function withSource( blocks, source ) {
	return blocks.map( ( block ) => {
		const inner = withSource( block.innerBlocks || [], source );
		const empty = 'flipset/viewer' === block.name && ! block.attributes.file && ! block.attributes.images;
		return cloneBlock( block, empty ? source : {}, inner );
	} );
}

/**
 * Make blocks that this WordPress calls invalid again from their settings. The
 * templates hold the markup of a current WordPress; an older one (6.0) saves some
 * core blocks a little differently, and would show them as broken.
 *
 * @param {Object[]} blocks Parsed blocks.
 * @return {Object[]} Blocks the editor accepts.
 */
function repaired( blocks ) {
	return blocks.map( ( block ) => {
		const inner = repaired( block.innerBlocks || [] );
		if ( false === block.isValid && 'core/missing' !== block.name ) {
			return createBlock( block.name, block.attributes, inner );
		}
		return { ...block, innerBlocks: inner };
	} );
}

const parseTemplate = ( content ) => repaired( parse( content ) );

const layoutIcon = (
	<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true" focusable="false">
		<rect x="3" y="3" width="7" height="9" rx="1.5" />
		<rect x="14" y="3" width="7" height="5" rx="1.5" />
		<rect x="14" y="12" width="7" height="9" rx="1.5" />
		<rect x="3" y="16" width="7" height="5" rx="1.5" />
	</svg>
);

export { layoutIcon };

// Card colours: a light tint and an ink colour. Flipset's own templates have
// theirs; any other (an add-on's) gets one of these, picked by its name.
const TINTS = {
	'hero-flipbook': [ '#eef2ff', '#4f46e5' ],
	brochure: [ '#f5f3ff', '#7c3aed' ],
	menu: [ '#fff7ed', '#c2410c' ],
	'magazine-issue': [ '#fdf2f8', '#be185d' ],
	'lead-magnet': [ '#f0f9ff', '#0369a1' ],
	'catalog-grid': [ '#ecfdf5', '#047857' ],
	'annual-report': [ '#eef2ff', '#3730a3' ],
	'research-paper': [ '#f8fafc', '#334155' ],
	'event-programme': [ '#fefce8', '#a16207' ],
	'newsletter-archive': [ '#f5f3ff', '#6d28d9' ],
};
const SPARE_TINTS = [
	[ '#eef2ff', '#4f46e5' ],
	[ '#f5f3ff', '#7c3aed' ],
	[ '#f0f9ff', '#0369a1' ],
	[ '#ecfdf5', '#047857' ],
	[ '#fdf2f8', '#be185d' ],
	[ '#fff7ed', '#c2410c' ],
];

function tintOf( name ) {
	const slug = String( name ).split( '/' ).pop();
	if ( TINTS[ slug ] ) {
		return TINTS[ slug ];
	}
	let sum = 0;
	for ( let i = 0; i < slug.length; i++ ) {
		sum += slug.charCodeAt( i );
	}
	return SPARE_TINTS[ sum % SPARE_TINTS.length ];
}

/**
 * The card's picture: a sketch of a page with an open flip book in it. Light to
 * draw, so the library opens fast; Preview shows the real layout.
 *
 * @param {Object} props      Props.
 * @param {string} props.name Pattern name.
 * @return {Object} Element.
 */
function TemplateSketch( { name } ) {
	const [ tint, ink ] = tintOf( name );
	return (
		<div className="flipset-templates__preview" aria-hidden="true" style={ { background: tint, '--flipset-ink': ink } }>
			<span className="flipset-templates__line is-ink" style={ { width: '60%' } } />
			<span className="flipset-templates__line" style={ { width: '40%' } } />
			<span className="flipset-templates__book">
				<span className="flipset-templates__page" />
				<span className="flipset-templates__page is-ink" />
			</span>
			<span className="flipset-templates__line" style={ { width: '80%' } } />
		</div>
	);
}

function TemplateCard( { pattern, onChoose, onPreview } ) {
	const describedBy = 'flipset-tpl-' + pattern.name.replace( /\W/g, '-' );
	const isPro = ( pattern.keywords || [] ).indexOf( 'pro' ) !== -1;
	const group = GROUPS.find( ( item ) => inGroup( pattern, item ) );
	return (
		<li className="flipset-templates__item">
			<TemplateSketch name={ pattern.name } />
			<div className="flipset-templates__actions">
				<Button className="flipset-templates__insert" onClick={ () => onChoose( parseTemplate( pattern.content ) ) } aria-describedby={ describedBy }
					/* translators: %s: template name. */
					aria-label={ sprintf( __( 'Insert %s', 'flipset' ), pattern.title ) }
				>
					{ __( 'Insert', 'flipset' ) }
				</Button>
				<Button
					className="flipset-templates__peek"
					onClick={ () => onPreview( pattern ) }
					/* translators: %s: template name. */
					aria-label={ sprintf( __( 'Preview %s', 'flipset' ), pattern.title ) }
				>
					{ __( 'Preview', 'flipset' ) }
				</Button>
			</div>
			<div className="flipset-templates__meta">
				<span className="flipset-templates__title">
					{ pattern.title }
					{ isPro ? <span className="flipset-templates__badge">Pro</span> : null }
				</span>
				<span className="flipset-templates__text">{ group ? group.label : __( 'Flipset', 'flipset' ) }</span>
				{ pattern.description ? (
					<span className="screen-reader-text" id={ describedBy }>
						{ pattern.description }
					</span>
				) : null }
			</div>
		</li>
	);
}

function TemplatePreview( { pattern, onBack, onChoose } ) {
	const blocks = useMemo( () => parseTemplate( pattern.content ), [ pattern.content ] );
	return (
		<div className="flipset-templates__detail">
			<div className="flipset-templates__detail-bar">
				<Button className="flipset-templates__back" icon="arrow-left-alt2" onClick={ onBack }>
					{ __( 'All templates', 'flipset' ) }
				</Button>
				<strong className="flipset-templates__detail-title">{ pattern.title }</strong>
				<Button className="flipset-templates__insert is-inline" onClick={ () => onChoose( blocks ) }>
					{ __( 'Insert this template', 'flipset' ) }
				</Button>
			</div>
			<div className="flipset-templates__detail-view">
				<BlockPreview blocks={ blocks } viewportWidth={ pattern.viewportWidth || 1280 } />
			</div>
		</div>
	);
}

/**
 * The library window.
 *
 * @param {Object}   props          Props.
 * @param {Function} props.onClose  Close it.
 * @param {Function} props.onChoose Called with the parsed blocks of the chosen template.
 * @return {Object} Element.
 */
export function TemplateModal( { onClose, onChoose } ) {
	const { list: templates, loading } = useTemplates();
	const [ group, setGroup ] = useState( '' );
	const [ query, setQuery ] = useState( '' );
	const [ peek, setPeek ] = useState( null );

	const groups = GROUPS.map( ( item ) => ( { ...item, count: templates.filter( ( pattern ) => inGroup( pattern, item ) ).length } ) ).filter( ( item ) => item.count > 0 );
	const active = groups.find( ( item ) => item.key === group );
	const shown = templates.filter( ( pattern ) => ( ! active || inGroup( pattern, active ) ) && matches( pattern, query ) );

	const chip = ( key, label, count ) => (
		<button key={ key || 'all' } type="button" className={ 'flipset-templates__chip' + ( key === group ? ' is-active' : '' ) } aria-pressed={ key === group } onClick={ () => setGroup( key ) }>
			{ label }
			<span className="flipset-templates__count">{ count }</span>
		</button>
	);

	return (
		<Modal
			title={ __( 'Flipset template library', 'flipset' ) }
			contentLabel={ __( 'Flipset template library', 'flipset' ) }
			onRequestClose={ onClose }
			className="flipset-templates"
			overlayClassName="flipset-templates-overlay"
			__experimentalHideHeader
		>
			<div className="flipset-templates__head">
				<span className="flipset-templates__mark">{ layoutIcon }</span>
				<div className="flipset-templates__heading">
					<h2 className="flipset-templates__name">{ __( 'Flipset Library', 'flipset' ) }</h2>
					<p className="flipset-templates__lede">{ __( 'Ready-made pages with a flip book. Everything can be changed after you insert it.', 'flipset' ) }</p>
				</div>
				<span className="flipset-templates__total">
					{ sprintf( /* translators: %d: number of templates. */ __( '%d templates', 'flipset' ), templates.length ) }
				</span>
				<Button className="flipset-templates__close" icon="no-alt" label={ __( 'Close', 'flipset' ) } onClick={ onClose } />
			</div>

			{ peek ? (
				<TemplatePreview pattern={ peek } onBack={ () => setPeek( null ) } onChoose={ onChoose } />
			) : (
				<div className="flipset-templates__browse">
					<div className="flipset-templates__filters">
						<div className="flipset-templates__chips" role="group" aria-label={ __( 'Filter templates', 'flipset' ) }>
							{ chip( '', __( 'All', 'flipset' ), templates.length ) }
							{ groups.map( ( item ) => chip( item.key, item.label, item.count ) ) }
						</div>
						<label className="flipset-templates__search">
							<span className="screen-reader-text">{ __( 'Search templates', 'flipset' ) }</span>
							<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true" focusable="false">
								<circle cx="11" cy="11" r="7" />
								<path d="M20 20l-3.5-3.5" />
							</svg>
							<input type="search" value={ query } placeholder={ __( 'Search templates', 'flipset' ) } onChange={ ( event ) => setQuery( event.target.value ) } />
						</label>
					</div>
					<div className="flipset-templates__body">
						{ shown.length ? (
							<ul className="flipset-templates__grid">
								{ shown.map( ( pattern ) => (
									<TemplateCard key={ pattern.name } pattern={ pattern } onChoose={ onChoose } onPreview={ setPeek } />
								) ) }
							</ul>
						) : null }
						{ ! shown.length && loading ? (
							<p className="flipset-templates__empty">
								<Spinner />
								{ __( 'Loading templates…', 'flipset' ) }
							</p>
						) : null }
						{ ! shown.length && ! loading ? (
							<p className="flipset-templates__empty">{ templates.length ? __( 'No templates match.', 'flipset' ) : __( 'No templates found.', 'flipset' ) }</p>
						) : null }
					</div>
					<p className="flipset-templates__foot">
							<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true" focusable="false">
								<circle cx="12" cy="12" r="9" />
								<path d="M12 8v5M12 16h.01" />
							</svg>
							{ __( 'The PDF of the selected Viewer block goes into the template you insert.', 'flipset' ) }</p>
				</div>
			) }
		</Modal>
	);
}

/**
 * The window, a button to open it in the placeholder, and one in the block toolbar.
 *
 * @param {Object} props            Props.
 * @param {string} props.clientId   This block.
 * @param {Object} props.attributes Its attributes.
 * @return {Object} { button, toolbar, modal }
 */
export function useTemplatePicker( { clientId, attributes } ) {
	const [ open, setOpen ] = useState( false );
	const choose = ( blocks ) => {
		const ready = attributes.file || attributes.images ? withSource( blocks, { file: attributes.file || '', images: attributes.images || '' } ) : blocks;
		window.wp.data.dispatch( 'core/block-editor' ).replaceBlocks( clientId, ready );
		setOpen( false );
	};
	const label = __( 'Templates', 'flipset' );
	return {
		button: (
			<button type="button" className="flipset-placeholder__option flipset-templates__open" onClick={ () => setOpen( true ) }>
				<span className="flipset-placeholder__option-icon">{ layoutIcon }</span>
				<span className="flipset-placeholder__option-text">
					<span className="flipset-placeholder__option-title">{ __( 'Start from a template', 'flipset' ) }</span>
					<span className="flipset-placeholder__option-sub">{ __( 'Ready-made page layouts', 'flipset' ) }</span>
				</span>
			</button>
		),
		toolbar: (
			<BlockControls group="other">
				<ToolbarGroup>
					<ToolbarButton icon="layout" label={ label } onClick={ () => setOpen( true ) }>
						{ label }
					</ToolbarButton>
				</ToolbarGroup>
			</BlockControls>
		),
		modal: open ? <TemplateModal onClose={ () => setOpen( false ) } onChoose={ choose } /> : null,
	};
}
