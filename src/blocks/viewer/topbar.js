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

// The box around the document tools: WordPress 6.5+ first, then the older post
// editor's name. Never `.edit-post-header-toolbar`: in the older editor that is the
// React toolbar itself, and a foreign button inside it turns off its arrow-key
// navigation.
const TOOLBARS = [ '.editor-header__toolbar', '.edit-post-header__toolbar' ];

// The document tools group (inserter, undo, list view, and buttons other plugins
// such as Elementor add to it). Ours goes right after it. Not inside it: the
// group is a React toolbar that draws itself again when a foreign button lands
// in it, and when it does, React puts the new group after our button.
const TOOLS = '.editor-document-tools, .edit-post-header-toolbar';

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

/**
 * The document tools group directly in the toolbar, if there is one.
 *
 * @param {Element} toolbar Toolbar element.
 * @return {Element|null} The group.
 */
function toolsIn( toolbar ) {
	for ( let i = 0; i < toolbar.children.length; i++ ) {
		const child = toolbar.children[ i ];
		if ( child !== host && child.matches( TOOLS ) ) {
			return child;
		}
	}
	return null;
}

/**
 * Whether the button is in the toolbar and after the document tools.
 *
 * @param {Element} toolbar Toolbar element.
 * @return {boolean} True when nothing needs to move.
 */
function inPlace( toolbar ) {
	if ( ! host || host.parentNode !== toolbar ) {
		return false;
	}
	const tools = toolsIn( toolbar );
	// eslint-disable-next-line no-bitwise
	return ! tools || !! ( tools.compareDocumentPosition( host ) & window.Node.DOCUMENT_POSITION_FOLLOWING );
}

/**
 * Put the host in the toolbar: right after the document tools, or at the end.
 *
 * @param {Element} toolbar Toolbar element.
 */
function place( toolbar ) {
	const tools = toolsIn( toolbar );
	if ( tools ) {
		tools.after( host );
	} else {
		toolbar.appendChild( host );
	}
}

function mount() {
	const toolbar = findToolbar();
	if ( ! toolbar || inPlace( toolbar ) ) {
		return;
	}
	// Moving the same host keeps the open library and its state.
	if ( host && host.isConnected && host.firstChild ) {
		place( toolbar );
		return;
	}
	if ( host ) {
		host.remove();
	}
	host = document.createElement( 'div' );
	host.className = MOUNT_CLASS;
	place( toolbar );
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
