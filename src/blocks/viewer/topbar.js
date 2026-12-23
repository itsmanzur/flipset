/**
 * Editor-wide parts of the Flipset blocks:
 *
 * - A "Flipset Templates" button in the editor's top bar that opens the template
 *   library from anywhere. WordPress has no slot there, so the button is mounted
 *   into the header's toolbar and put back if the header is drawn again.
 * - A `flipset-block-selected` class on <body> while a Flipset block is selected,
 *   so the sidebar takes the Flipset colours for Flipset blocks only.
 */
import { createElement, useState, __ } from './wp';
import { TemplateModal, withSource, layoutIcon } from './templates';

const wp = window.wp;
const BODY_CLASS = 'flipset-block-selected';
const MOUNT_CLASS = 'flipset-topbar';

// The header toolbar: WordPress 6.6+ first, then the older post editor names.
const TOOLBARS = [ '.editor-header__toolbar', '.edit-post-header-toolbar', '.edit-post-header__toolbar' ];

/**
 * Put the chosen template where it fits best:
 * - a Flipset viewer is selected: the template replaces it, with its PDF;
 * - the page is empty: the template becomes the page;
 * - otherwise: after the selected top-level block, or at the end.
 *
 * @param {Object[]} blocks Parsed template blocks.
 */
export function placeTemplate( blocks ) {
	const select = wp.data.select( 'core/block-editor' );
	const dispatch = wp.data.dispatch( 'core/block-editor' );
	const selected = select.getSelectedBlock();

	if ( selected && 'flipset/viewer' === selected.name ) {
		const { file, images } = selected.attributes;
		dispatch.replaceBlocks( selected.clientId, file || images ? withSource( blocks, { file: file || '', images: images || '' } ) : blocks );
		return;
	}

	const all = select.getBlocks();
	const empty = ! all.length || ( 1 === all.length && wp.blocks.isUnmodifiedDefaultBlock && wp.blocks.isUnmodifiedDefaultBlock( all[ 0 ] ) );
	if ( empty ) {
		if ( all.length ) {
			dispatch.replaceBlocks( all[ 0 ].clientId, blocks );
		} else {
			dispatch.insertBlocks( blocks );
		}
		return;
	}

	let index;
	if ( selected ) {
		const top = select.getBlockHierarchyRootClientId ? select.getBlockHierarchyRootClientId( selected.clientId ) : selected.clientId;
		index = select.getBlockIndex( top ) + 1;
	}
	dispatch.insertBlocks( blocks, index );
}

function TopbarButton() {
	const [ open, setOpen ] = useState( false );
	return (
		<span className="flipset-topbar__wrap">
			<button type="button" className="flipset-topbar__button" onClick={ () => setOpen( true ) } aria-haspopup="dialog">
				<span className="flipset-topbar__icon">{ layoutIcon }</span>
				<span className="flipset-topbar__label">{ __( 'Flipset Templates', 'flipset' ) }</span>
			</button>
			{ open ? (
				<TemplateModal
					onClose={ () => setOpen( false ) }
					onChoose={ ( blocks ) => {
						placeTemplate( blocks );
						setOpen( false );
					} }
				/>
			) : null }
		</span>
	);
}

function findToolbar() {
	for ( let i = 0; i < TOOLBARS.length; i++ ) {
		const found = document.querySelector( TOOLBARS[ i ] );
		if ( found ) {
			return found;
		}
	}
	return null;
}

let host = null;

function mount() {
	const toolbar = findToolbar();
	if ( ! toolbar || ( host && toolbar.contains( host ) ) ) {
		return;
	}
	if ( host ) {
		host.remove();
	}
	host = document.createElement( 'div' );
	host.className = MOUNT_CLASS;
	toolbar.appendChild( host );
	const element = <TopbarButton />;
	if ( wp.element.createRoot ) {
		wp.element.createRoot( host ).render( element );
	} else {
		wp.element.render( element, host );
	}
}

function watchSelection() {
	let last = null;
	wp.data.subscribe( () => {
		const editor = wp.data.select( 'core/block-editor' );
		const id = editor.getSelectedBlockClientId();
		const name = id ? editor.getBlockName( id ) : '';
		const ours = !! name && 0 === name.indexOf( 'flipset/' );
		if ( ours !== last ) {
			last = ours;
			document.body.classList.toggle( BODY_CLASS, ours );
		}
	} );
}

function start() {
	if ( ! wp || ! wp.data || ! wp.data.select( 'core/block-editor' ) ) {
		return;
	}
	watchSelection();

	// Only the post and site editors have the header; the widget screens do not.
	if ( ! wp.data.select( 'core/editor' ) ) {
		return;
	}
	let queued = false;
	const check = () => {
		queued = false;
		mount();
	};
	new window.MutationObserver( () => {
		if ( ! queued ) {
			queued = true;
			window.requestAnimationFrame( check );
		}
	} ).observe( document.body, { childList: true, subtree: true } );
	mount();
}

if ( 'loading' === document.readyState ) {
	document.addEventListener( 'DOMContentLoaded', start );
} else {
	start();
}
