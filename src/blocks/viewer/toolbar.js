/**
 * The block toolbar: replace the PDF, change how it opens, and step the first page.
 */
import { createElement, __, blockEditor, components } from './wp';
import { art } from './icons';
import { VIEW_OPTIONS } from './inspector';
import { ImagesToolbar } from './images';

const { BlockControls, MediaReplaceFlow } = blockEditor;
const { ToolbarGroup, ToolbarButton, ToolbarDropdownMenu } = components;

export default function Toolbar( { attributes, setAttributes, total } ) {
	const view = attributes.view || 'page';
	const page = Math.max( 1, parseInt( attributes.page, 10 ) || 1 );
	const inPage = ! attributes.lightbox && !! ( attributes.file || attributes.images );
	const current = VIEW_OPTIONS.find( ( option ) => option.value === view ) || VIEW_OPTIONS[ 0 ];

	return (
		<BlockControls group="block">
			{ ToolbarDropdownMenu ? (
				<ToolbarDropdownMenu
					icon={ art( view ) }
					label={ __( 'How it opens', 'flipset' ) + ': ' + current.label }
					controls={ VIEW_OPTIONS.map( ( option ) => ( {
						title: option.label,
						icon: art( option.value ),
						isActive: option.value === view,
						onClick: () => setAttributes( { view: option.value } ),
					} ) ) }
				/>
			) : null }
			{ inPage && ToolbarButton ? (
				<ToolbarGroup>
					<ToolbarButton
						icon="arrow-left-alt2"
						label={ __( 'Open on the page before', 'flipset' ) }
						disabled={ page <= 1 }
						onClick={ () => setAttributes( { page: page - 1 } ) }
					/>
					<ToolbarButton
						icon="arrow-right-alt2"
						label={ __( 'Open on the next page', 'flipset' ) }
						disabled={ !! total && page >= total }
						onClick={ () => setAttributes( { page: page + 1 } ) }
					/>
				</ToolbarGroup>
			) : null }
			{ attributes.file && MediaReplaceFlow ? (
				<MediaReplaceFlow
					mediaURL={ attributes.file }
					allowedTypes={ [ 'application/pdf' ] }
					accept="application/pdf"
					name={ __( 'Replace PDF', 'flipset' ) }
					onSelect={ ( media ) => media && media.url && setAttributes( { file: media.url, page: 1 } ) }
					onSelectURL={ ( url ) => setAttributes( { file: url, page: 1 } ) }
				/>
			) : null }
			<ImagesToolbar attributes={ attributes } setAttributes={ setAttributes } />
		</BlockControls>
	);
}
