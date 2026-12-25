/**
 * Flipset Viewer block: editor side. The block is dynamic (PHP renders it from its
 * attributes), so there is no save output.
 *
 * Built into assets/js/flipset-block.js by npm run build (bin/build-assets.js).
 */
import { createElement, useState, useSelect, __, sprintf, registerBlockType, createBlock, blockEditor } from './wp';
import { viewerIcon, flipbookIcon, lightboxIcon } from './icons';
import { isPdfFile, captionFrom } from './utils';
import ViewerPreview from './preview';
import Inspector from './inspector';
import Toolbar from './toolbar';
import { useTemplatePicker } from './templates';
import { ImagesButton, useImagePages } from './images';
import './topbar';

const { useBlockProps, MediaPlaceholder, BlockIcon, PlainText } = blockEditor;

/**
 * What the inserter (and a template preview) shows for the block: a picture, no
 * PDF needed. One for each way the block shows a PDF, so the three inserter
 * items look different: a viewer with one page, an open book, or a button.
 *
 * @param {Object} props            Props.
 * @param {Object} props.attributes Block attributes.
 * @return {Object} Element.
 */
function PreviewPicture( { attributes } ) {
	if ( attributes.lightbox ) {
		return (
			<div className="flipset-inserter-picture is-lightbox" aria-hidden="true">
				<span className="flipset-inserter-picture__button">
					{ lightboxIcon.src || lightboxIcon }
					{ __( 'Read the PDF', 'flipset' ) }
				</span>
				<span className="flipset-inserter-picture__badge">PDF</span>
			</div>
		);
	}
	if ( 'flip' === attributes.view ) {
		return (
			<div className="flipset-inserter-picture" aria-hidden="true">
				<span className="flipset-inserter-picture__page" />
				<span className="flipset-inserter-picture__page is-tinted" />
				<span className="flipset-inserter-picture__badge">PDF</span>
			</div>
		);
	}
	return (
		<div className="flipset-inserter-picture is-viewer" aria-hidden="true">
			<span className="flipset-inserter-picture__frame">
				<span className="flipset-inserter-picture__bar">
					<i />
					<i />
					<i />
				</span>
				<span className="flipset-inserter-picture__stage">
					<span className="flipset-inserter-picture__page is-single" />
				</span>
			</span>
			<span className="flipset-inserter-picture__badge">PDF</span>
		</div>
	);
}

function notifyError( message ) {
	const notices = window.wp.data.dispatch( 'core/notices' );
	if ( notices && notices.createErrorNotice ) {
		notices.createErrorNotice( message, { type: 'snackbar' } );
	}
}

function placeholderTitle( attributes ) {
	if ( attributes.lightbox ) {
		return __( 'Flipset Lightbox Button', 'flipset' );
	}
	return 'flip' === attributes.view ? __( 'Flipset Flipbook', 'flipset' ) : __( 'Flipset Viewer', 'flipset' );
}

function placeholderIcon( attributes ) {
	if ( attributes.lightbox ) {
		return lightboxIcon;
	}
	return 'flip' === attributes.view ? flipbookIcon : viewerIcon;
}

function Edit( props ) {
	const { attributes, setAttributes, isSelected } = props;
	const blockProps = useBlockProps();
	const [ total, setTotal ] = useState( 0 );
	// The inserter hover preview renders the block in a preview mode; show a picture there.
	const previewMode = useSelect( ( select ) => {
		const settings = select( 'core/block-editor' ).getSettings();
		return !! ( settings && settings.__unstableIsPreviewMode );
	}, [] );
	const embedId = parseInt( attributes.id, 10 ) || 0;
	const templates = useTemplatePicker( { clientId: props.clientId, attributes } );
	const images = useImagePages( attributes.images );
	const hasImages = !! attributes.images;

	if ( props.isPreview || previewMode ) {
		return (
			<div { ...blockProps }>
				<PreviewPicture attributes={ attributes } />
			</div>
		);
	}

	const onPick = ( media ) => {
		if ( media && media.url ) {
			setAttributes( { file: media.url, page: 1 } );
		}
	};

	let canvas;
	if ( embedId > 0 && ! attributes.file && ! hasImages ) {
		canvas = (
			<div className="flipset-block-saved">
				<span className="dashicons dashicons-media-document" aria-hidden="true" />
				<p className="flipset-block-saved__title">{ sprintf( /* translators: %d: saved embed ID number. */ __( 'Saved embed #%d', 'flipset' ), embedId ) }</p>
				<p className="flipset-block-saved__text">{ __( 'Set up in Flipset → Embed a PDF. Visitors will see the full viewer.', 'flipset' ) }</p>
			</div>
		);
	} else if ( ! attributes.file && ! hasImages ) {
		canvas = (
			<MediaPlaceholder
				className="flipset-placeholder"
				icon={ <BlockIcon icon={ placeholderIcon( attributes ) } /> }
				labels={ {
					title: placeholderTitle( attributes ),
					instructions: __( 'Drop a PDF here, upload one, pick one from the Media Library, or paste its link.', 'flipset' ),
				} }
				accept="application/pdf"
				allowedTypes={ [ 'application/pdf' ] }
				onSelect={ onPick }
				onSelectURL={ ( url ) => setAttributes( { file: url, page: 1 } ) }
				onError={ notifyError }
			>
				<div className="flipset-placeholder__more">
					<p className="flipset-placeholder__or" aria-hidden="true">
						{ __( 'or', 'flipset' ) }
					</p>
					<div className="flipset-placeholder__options">
						<ImagesButton setAttributes={ setAttributes } />
						{ templates.button }
					</div>
				</div>
			</MediaPlaceholder>
		);
	} else {
		const showTitle = !! attributes.title || isSelected;
		const titleSlot = showTitle ? (
			<PlainText
				className="flipset-bp-title flipset-bp-editable"
				value={ attributes.title || '' }
				onChange={ ( value ) => setAttributes( { title: value } ) }
				placeholder={ __( 'Add a title (optional)', 'flipset' ) }
				aria-label={ __( 'Title above the PDF', 'flipset' ) }
				rows={ 1 }
			/>
		) : null;
		let labelSlot = null;
		if ( attributes.lightbox ) {
			labelSlot = (
				<span className={ 'link' === attributes.lightbox ? 'flipset-bp-link' : 'flipset-bp-button' }>
					<PlainText
						className="flipset-bp-editable"
						value={ attributes.label || '' }
						onChange={ ( value ) => setAttributes( { label: value } ) }
						placeholder={ 'link' === attributes.lightbox ? attributes.title || __( 'Link text', 'flipset' ) : __( 'Open document', 'flipset' ) }
						aria-label={ __( 'Button or link text', 'flipset' ) }
						rows={ 1 }
					/>
				</span>
			);
		}
		canvas = <ViewerPreview attributes={ attributes } images={ images } onLoad={ setTotal } titleSlot={ titleSlot } labelSlot={ labelSlot } />;
	}

	return (
		<div { ...blockProps }>
			<Inspector attributes={ attributes } setAttributes={ setAttributes } total={ total } />
			<Toolbar attributes={ attributes } setAttributes={ setAttributes } total={ total } />
			{ templates.toolbar }
			{ canvas }
			{ templates.modal }
		</div>
	);
}

registerBlockType( 'flipset/viewer', {
	icon: viewerIcon,
	edit: Edit,

	// One click from the core File block: the PDF it points at becomes a Flipset viewer.
	transforms: {
		from: [
			{
				type: 'block',
				blocks: [ 'core/file' ],
				isMatch: isPdfFile,
				transform: ( attributes ) =>
					createBlock( 'flipset/viewer', {
						file: attributes.href,
						title: captionFrom( attributes ),
						download: false !== attributes.showDownloadButton,
					} ),
			},
		],
	},

	// Three starting points in the inserter and the block switcher.
	// Their icons are plain elements: the sidebar of WordPress 6.0 passes a variation's
	// icon straight to a button, and an icon with colours ({ src, foreground }) breaks
	// the whole editor there. The drawings bring their own colours.
	variations: [
		{
			name: 'viewer',
			title: __( 'Flipset Viewer', 'flipset' ),
			description: __( 'A PDF in the page, one page at a time.', 'flipset' ),
			icon: viewerIcon.src,
			isDefault: true,
			attributes: {},
			example: { attributes: {}, viewportWidth: 600 },
			scope: [ 'inserter', 'block', 'transform' ],
			isActive: ( blockAttributes ) => ! blockAttributes.lightbox && 'flip' !== blockAttributes.view,
		},
		{
			name: 'flipbook',
			title: __( 'Flipset Flipbook', 'flipset' ),
			description: __( 'A PDF as a 3D book that turns its pages.', 'flipset' ),
			icon: flipbookIcon.src,
			keywords: [ 'book', '3d', 'flip' ],
			attributes: { view: 'flip' },
			example: { attributes: { view: 'flip' }, viewportWidth: 600 },
			scope: [ 'inserter', 'block', 'transform' ],
			isActive: ( blockAttributes ) => ! blockAttributes.lightbox && 'flip' === blockAttributes.view,
		},
		{
			name: 'lightbox-button',
			title: __( 'Flipset Lightbox Button', 'flipset' ),
			description: __( 'A button that opens the PDF in a pop-up.', 'flipset' ),
			icon: lightboxIcon.src,
			keywords: [ 'popup', 'modal', 'button' ],
			attributes: { lightbox: 'button' },
			example: { attributes: { lightbox: 'button' }, viewportWidth: 600 },
			scope: [ 'inserter', 'block', 'transform' ],
			isActive: ( blockAttributes ) => 'button' === blockAttributes.lightbox,
		},
	],

	save: () => null,
} );
