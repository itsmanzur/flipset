/**
 * Image flipbooks: pictures from the Media Library as the pages. The block keeps
 * their attachment IDs in the `images` attribute ("12,13,14"); the editor looks up
 * their addresses and sizes to draw the preview.
 */
import { createElement, useMemo, useSelect, __, blockEditor, components } from './wp';

const { MediaUpload, MediaUploadCheck } = blockEditor;
const { ToolbarGroup, ToolbarButton } = components;

export function imageIds( value ) {
	return String( value || '' )
		.split( ',' )
		.map( ( id ) => parseInt( id, 10 ) )
		.filter( ( id ) => id > 0 );
}

/**
 * The pages as the viewer reads them, or null while the Media Library is still loading.
 *
 * @param {string} value The `images` attribute.
 * @return {Object[]|null} Pages.
 */
export function useImagePages( value ) {
	const ids = imageIds( value );
	// Kept as text, so the editor re-renders only when an address or size changes.
	const json = useSelect(
		( select ) => {
			if ( ! ids.length ) {
				return '';
			}
			const core = select( 'core' );
			// The attachment post type record (getMedia() is deprecated since WordPress 6.9).
			const read = ( id ) => core.getEntityRecord( 'postType', 'attachment', id, { context: 'view' } );
			const pages = [];
			for ( const id of ids ) {
				const media = read( id );
				if ( undefined === media ) {
					return ''; // Still loading.
				}
				if ( ! media || ! media.source_url ) {
					continue; // Deleted, or not an image.
				}
				const details = media.media_details || {};
				const sizes = Object.keys( details.sizes || {} )
					.map( ( key ) => details.sizes[ key ] )
					.filter( ( size ) => size && size.source_url && size.width < ( details.width || Infinity ) )
					.map( ( size ) => ( { src: size.source_url, w: size.width } ) )
					.sort( ( a, b ) => a.w - b.w );
				pages.push( { src: media.source_url, w: details.width || 1000, h: details.height || 1400, alt: media.alt_text || '', sizes } );
			}
			return JSON.stringify( pages );
		},
		[ value ]
	);
	return useMemo( () => ( json ? JSON.parse( json ) : null ), [ json ] );
}

function pick( setAttributes ) {
	return ( media ) => {
		const list = Array.isArray( media ) ? media : [ media ];
		const ids = list.map( ( item ) => item && item.id ).filter( Boolean );
		if ( ids.length ) {
			setAttributes( { images: ids.join( ',' ), file: '', page: 1 } );
		}
	};
}

/**
 * "Use images" in the placeholder.
 *
 * @param {Object} props Block props.
 * @return {Object} Element.
 */
export function ImagesButton( { setAttributes } ) {
	if ( ! MediaUpload ) {
		return null;
	}
	return (
		<MediaUploadCheck>
			<MediaUpload
				title={ __( 'Pictures for the flipbook', 'flipset' ) }
				allowedTypes={ [ 'image' ] }
				multiple
				gallery
				onSelect={ pick( setAttributes ) }
				render={ ( { open } ) => (
					<button type="button" className="flipset-placeholder__option is-violet flipset-images__open" onClick={ open }>
						<span className="flipset-placeholder__option-icon">
							<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true" focusable="false">
								<rect x="3" y="3" width="18" height="18" rx="2" />
								<circle cx="9" cy="9" r="2" />
								<path d="M21 15l-5-5L5 21" />
							</svg>
						</span>
						<span className="flipset-placeholder__option-text">
							<span className="flipset-placeholder__option-title">{ __( 'Use images instead', 'flipset' ) }</span>
							<span className="flipset-placeholder__option-sub">{ __( 'Turn pictures into a flip book', 'flipset' ) }</span>
						</span>
					</button>
				) }
			/>
		</MediaUploadCheck>
	);
}

/**
 * "Edit images" in the block toolbar, for an image flipbook.
 *
 * @param {Object} props Block props.
 * @return {Object} Element.
 */
export function ImagesToolbar( { attributes, setAttributes } ) {
	if ( ! MediaUpload || ! attributes.images ) {
		return null;
	}
	return (
		<MediaUploadCheck>
			<ToolbarGroup>
				<MediaUpload
					title={ __( 'Pictures for the flipbook', 'flipset' ) }
					allowedTypes={ [ 'image' ] }
					multiple
					gallery
					value={ imageIds( attributes.images ) }
					onSelect={ pick( setAttributes ) }
					render={ ( { open } ) => (
						<ToolbarButton icon="format-gallery" label={ __( 'Edit images', 'flipset' ) } onClick={ open }>
							{ __( 'Edit images', 'flipset' ) }
						</ToolbarButton>
					) }
				/>
			</ToolbarGroup>
		</MediaUploadCheck>
	);
}
