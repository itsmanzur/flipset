/**
 * "Start from a template": a window that lists the block patterns in the Flipset
 * category (Flipset's own, and any an add-on registers there) and swaps the block
 * for the chosen layout. A PDF already picked goes into the layout's viewers.
 */
import { createElement, useState, useMemo, useSelect, __, blockEditor, components, parse, cloneBlock } from './wp';

const { BlockPreview, BlockControls } = blockEditor;
const { Modal, Button, ToolbarGroup, ToolbarButton } = components;

const CATEGORY = 'flipset';

/**
 * The patterns in the Flipset category. WordPress 6.4+ keeps them in core-data
 * (loaded over REST); older versions put them in the block editor settings.
 *
 * @return {Object[]} Patterns.
 */
function useTemplates() {
	return useSelect( ( select ) => {
		const core = select( 'core' );
		let list = core && core.getBlockPatterns ? core.getBlockPatterns() : null;
		if ( ! list || ! list.length ) {
			const settings = select( 'core/block-editor' ).getSettings() || {};
			list = settings.__experimentalBlockPatterns || [];
		}
		return list.filter( ( pattern ) => ( pattern.categories || [] ).indexOf( CATEGORY ) !== -1 );
	}, [] );
}

/**
 * Put the chosen PDF (or pictures) into every Flipset viewer in a list of blocks
 * that has none.
 *
 * @param {Object[]} blocks Parsed blocks.
 * @param {Object}   source { file, images }.
 * @return {Object[]} New blocks.
 */
function withSource( blocks, source ) {
	return blocks.map( ( block ) => {
		const inner = withSource( block.innerBlocks || [], source );
		const empty = 'flipset/viewer' === block.name && ! block.attributes.file && ! block.attributes.images;
		return cloneBlock( block, empty ? source : {}, inner );
	} );
}

function TemplateCard( { pattern, onChoose } ) {
	const blocks = useMemo( () => parse( pattern.content ), [ pattern.content ] );
	return (
		<li className="flipset-templates__item">
			<button type="button" className="flipset-templates__card" onClick={ () => onChoose( blocks ) } aria-describedby={ 'flipset-tpl-' + pattern.name.replace( /\W/g, '-' ) }>
				<span className="flipset-templates__preview" aria-hidden="true">
					<BlockPreview blocks={ blocks } viewportWidth={ pattern.viewportWidth || 1280 } />
				</span>
				<span className="flipset-templates__title">
					{ pattern.title }
					{ ( pattern.keywords || [] ).indexOf( 'pro' ) !== -1 ? <span className="flipset-templates__badge">Pro</span> : null }
				</span>
			</button>
			{ pattern.description ? (
				<span className="flipset-templates__text" id={ 'flipset-tpl-' + pattern.name.replace( /\W/g, '-' ) }>
					{ pattern.description }
				</span>
			) : null }
		</li>
	);
}

export function TemplateModal( { onClose, onChoose } ) {
	const templates = useTemplates();
	return (
		<Modal title={ __( 'Start from a template', 'flipset' ) } onRequestClose={ onClose } className="flipset-templates">
			<p className="flipset-templates__intro">{ __( 'Pick a layout. Everything in it can be changed after, and the PDF you chose goes into it.', 'flipset' ) }</p>
			{ templates.length ? (
				<ul className="flipset-templates__grid">
					{ templates.map( ( pattern ) => (
						<TemplateCard key={ pattern.name } pattern={ pattern } onChoose={ onChoose } />
					) ) }
				</ul>
			) : (
				<p>{ __( 'No templates found.', 'flipset' ) }</p>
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
			<Button variant="secondary" className="flipset-templates__open" icon="layout" onClick={ () => setOpen( true ) }>
				{ __( 'Start from a template', 'flipset' ) }
			</Button>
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

