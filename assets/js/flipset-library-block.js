/**
 * Flipset Gallery block — editor registration (no build step).
 *
 * Grid is server-rendered so the editor matches the front-end shortcode.
 */
( function ( blocks, element, blockEditor, components, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var registerBlockType = blocks.registerBlockType;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var useSelect = window.wp.data.useSelect;
	var PanelBody = components.PanelBody;
	var RangeControl = components.RangeControl;
	var SelectControl = components.SelectControl;
	var ToggleControl = components.ToggleControl;
	var Button = components.Button;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;
	var ServerSideRender = serverSideRender;

	// Flipset's own block icons: violet with a coral accent, so they stand apart from core blocks.
	function brandIcon( paths ) {
		var children = paths.map( function ( path, index ) {
			return el( 'path', { key: index, d: path[ 0 ], fill: path[ 1 ] } );
		} );
		return {
			foreground: '#6d28d9',
			src: el( 'svg', { viewBox: '0 0 24 24', width: 24, height: 24, xmlns: 'http://www.w3.org/2000/svg' }, children ),
		};
	}
	var CORAL = '#f43f5e';

	var galleryIcon = brandIcon( [
		[ 'M3 4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z' ],
		[ 'M13 4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-6a1 1 0 0 1-1-1z', CORAL ],
		[ 'M3 14a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z' ],
		[ 'M13 14a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-6a1 1 0 0 1-1-1z' ],
	] );

	/**
	 * "Only these PDFs": pick PDFs from the Media Library. An empty list means every PDF
	 * that is not hidden in My PDFs.
	 *
	 * @param {Object}   attributes    Block attributes.
	 * @param {Function} setAttributes Attribute setter.
	 * @return {Object} Element.
	 */
	function selectionPanel( attributes, setAttributes ) {
		var ids = Array.isArray( attributes.ids ) ? attributes.ids : [];
		var count = ids.length;

		return el(
			PanelBody,
			{ title: __( 'Which PDFs', 'flipset' ), initialOpen: count > 0 },
			el(
				'p',
				{ className: 'components-base-control__help' },
				count
					? i18n.sprintf(
							/* translators: %d: number of PDFs picked for the library. */
							i18n._n( 'Only %d PDF is listed.', 'Only %d PDFs are listed.', count, 'flipset' ),
							count
					  )
					: __( 'Every PDF in the Media Library is listed, except the ones hidden in Flipset → My PDFs.', 'flipset' )
			),
			el(
				MediaUploadCheck,
				null,
				el( MediaUpload, {
					title: __( 'Only these PDFs', 'flipset' ),
					allowedTypes: [ 'application/pdf' ],
					multiple: true,
					gallery: false,
					value: ids,
					onSelect: function ( media ) {
						var picked = ( Array.isArray( media ) ? media : [ media ] )
							.map( function ( item ) {
								return parseInt( item && item.id, 10 );
							} )
							.filter( function ( id ) {
								return id > 0;
							} );
						setAttributes( { ids: picked } );
					},
					render: function ( obj ) {
						return el(
							Button,
							{ variant: 'secondary', onClick: obj.open },
							count ? __( 'Change PDFs', 'flipset' ) : __( 'Only these PDFs…', 'flipset' )
						);
					},
				} )
			),
			count
				? el(
						Button,
						{
							variant: 'link',
							isDestructive: true,
							style: { marginLeft: '8px' },
							onClick: function () {
								setAttributes( { ids: [] } );
							},
						},
						__( 'List every PDF', 'flipset' )
				  )
				: null
		);
	}

	/**
	 * "Categories": list one PDF category, and let visitors filter by category.
	 *
	 * @param {Object}     attributes    Block attributes.
	 * @param {Function}   setAttributes Attribute setter.
	 * @param {Array|null} terms         PDF categories, or null while they load.
	 * @return {Object} Element.
	 */
	function categoryPanel( attributes, setAttributes, terms ) {
		var current = attributes.category || '';
		var options = [ { label: __( 'All categories', 'flipset' ), value: '' } ];
		( terms || [] ).forEach( function ( term ) {
			options.push( { label: term.name, value: term.slug } );
		} );
		// A hand-written value (several slugs) must still show as the current choice.
		if ( current && ! options.some( function ( option ) {
			return option.value === current;
		} ) ) {
			options.push( { label: current, value: current } );
		}

		return el(
			PanelBody,
			{ title: __( 'Categories', 'flipset' ), initialOpen: !! ( current || attributes.filter ) },
			terms && ! terms.length
				? el(
						'p',
						{ className: 'components-base-control__help' },
						__( 'No PDF categories yet. Add them under Media → PDF Categories, then give your PDFs a category.', 'flipset' )
				  )
				: null,
			el( SelectControl, {
				label: __( 'List only this category', 'flipset' ),
				value: current,
				options: options,
				onChange: function ( value ) {
					setAttributes( { category: value } );
				},
			} ),
			el( ToggleControl, {
				label: __( 'Show category filter', 'flipset' ),
				help: __( 'Visitors can narrow the gallery to one category.', 'flipset' ),
				checked: true === attributes.filter,
				onChange: function ( value ) {
					setAttributes( { filter: value } );
				},
			} )
		);
	}

	/**
	 * "When a document opens": the view, theme and height of the viewer a card opens.
	 * Empty values follow the Flipset viewer settings.
	 *
	 * @param {Object}   attributes    Block attributes.
	 * @param {Function} setAttributes Attribute setter.
	 * @return {Object} Element.
	 */
	function openPanel( attributes, setAttributes ) {
		return el(
			PanelBody,
			{ title: __( 'When a document opens', 'flipset' ), initialOpen: false },
			el( SelectControl, {
				label: __( 'View', 'flipset' ),
				value: attributes.view || '',
				options: [
					{ label: __( 'Same as Flipset settings', 'flipset' ), value: '' },
					{ label: __( 'One page at a time', 'flipset' ), value: 'page' },
					{ label: __( 'Two pages side by side', 'flipset' ), value: 'spread' },
					{ label: __( '3D flip book', 'flipset' ), value: 'flip' },
					{ label: __( 'Scroll', 'flipset' ), value: 'scroll' },
				],
				onChange: function ( value ) {
					setAttributes( { view: value } );
				},
			} ),
			el( SelectControl, {
				label: __( 'Theme', 'flipset' ),
				value: attributes.theme || '',
				options: [
					{ label: __( 'Same as Flipset settings', 'flipset' ), value: '' },
					{ label: __( 'Light', 'flipset' ), value: 'light' },
					{ label: __( 'Dark', 'flipset' ), value: 'dark' },
					{ label: __( 'Sepia', 'flipset' ), value: 'sepia' },
					{ label: __( 'High contrast', 'flipset' ), value: 'contrast' },
					{ label: __( 'Follow the visitor', 'flipset' ), value: 'auto' },
				],
				onChange: function ( value ) {
					setAttributes( { theme: value } );
				},
			} ),
			el( SelectControl, {
				label: __( 'Height', 'flipset' ),
				value: attributes.height || '',
				options: [
					{ label: __( 'Same as Flipset settings', 'flipset' ), value: '' },
					{ label: __( 'Short (500px)', 'flipset' ), value: '500px' },
					{ label: __( 'Medium (650px)', 'flipset' ), value: '650px' },
					{ label: __( 'Tall (800px)', 'flipset' ), value: '800px' },
					{ label: __( 'Almost the whole screen', 'flipset' ), value: '85vh' },
				],
				onChange: function ( value ) {
					setAttributes( { height: value } );
				},
			} )
		);
	}

	// What the inserter shows when the block is hovered: a picture of three cards.
	function previewPicture() {
		var bar = function ( width ) {
			return el( 'div', { style: { height: '7px', width: width, background: '#d5d8dc', borderRadius: '4px', marginTop: '7px' } } );
		};
		var card = function ( key ) {
			return el(
				'div',
				{ key: key, style: { flex: '1', background: '#fff', border: '1px solid #e0e0e0', borderRadius: '8px', padding: '8px' } },
				el( 'div', { style: { height: '78px', borderRadius: '5px', background: 'linear-gradient(135deg,#6366f1,#a855f7)' } } ),
				bar( '80%' ),
				bar( '50%' )
			);
		};
		return el(
			'div',
			{ style: { padding: '16px', background: '#f6f7f7', borderRadius: '10px' } },
			el( 'div', { style: { height: '22px', width: '45%', background: '#fff', border: '1px solid #e0e0e0', borderRadius: '11px', marginBottom: '12px' } } ),
			el( 'div', { style: { display: 'flex', gap: '10px' } }, [ 'a', 'b', 'c' ].map( card ) )
		);
	}

	registerBlockType( 'flipset/library', {
		icon: galleryIcon,
		edit: function ( props ) {
			var blockProps = useBlockProps();
			// The inserter hover preview renders the block in a preview mode; show a picture there.
			var previewMode = useSelect( function ( select ) {
				var settings = select( 'core/block-editor' ).getSettings();
				return !! ( settings && settings.__unstableIsPreviewMode );
			}, [] );
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var terms = useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'taxonomy', 'flipset_category', { per_page: 100 } );
			}, [] );

			if ( props.isPreview || previewMode ) {
				return el( 'div', blockProps, previewPicture() );
			}

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Gallery settings', 'flipset' ), initialOpen: true },
						el( RangeControl, {
							label: __( 'Columns', 'flipset' ),
							value: attributes.columns,
							min: 1,
							max: 6,
							onChange: function ( value ) {
								setAttributes( { columns: value } );
							},
						} ),
						el( RangeControl, {
							label: __( 'Documents per page', 'flipset' ),
							value: attributes.per_page,
							min: 1,
							max: 48,
							onChange: function ( value ) {
								setAttributes( { per_page: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Order by', 'flipset' ),
							value: attributes.orderby,
							options: [
								{ label: __( 'Date', 'flipset' ), value: 'date' },
								{ label: __( 'Title', 'flipset' ), value: 'title' },
								{ label: __( 'Last modified', 'flipset' ), value: 'modified' },
							],
							onChange: function ( value ) {
								setAttributes( { orderby: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Order', 'flipset' ),
							value: attributes.order,
							options: [
								{ label: __( 'Newest first', 'flipset' ), value: 'DESC' },
								{ label: __( 'Oldest first', 'flipset' ), value: 'ASC' },
							],
							onChange: function ( value ) {
								setAttributes( { order: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'More documents', 'flipset' ),
							value: 'load_more' === attributes.pagination ? 'load_more' : 'numbers',
							options: [
								{ label: __( 'Page numbers', 'flipset' ), value: 'numbers' },
								{ label: __( '"Load more" button', 'flipset' ), value: 'load_more' },
							],
							onChange: function ( value ) {
								setAttributes( { pagination: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show search', 'flipset' ),
							checked: false !== attributes.search,
							onChange: function ( value ) {
								setAttributes( { search: value } );
							},
						} ),
						false !== attributes.search
							? el( ToggleControl, {
									label: __( 'Show matching text in results', 'flipset' ),
									checked: false !== attributes.snippets,
									onChange: function ( value ) {
										setAttributes( { snippets: value } );
									},
							  } )
							: null,
						el( ToggleControl, {
							label: __( 'Show sort menu', 'flipset' ),
							checked: true === attributes.sort_control,
							onChange: function ( value ) {
								setAttributes( { sort_control: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Layout', 'flipset' ),
							value: 'list' === attributes.layout ? 'list' : 'grid',
							options: [
								{ label: __( 'Grid', 'flipset' ), value: 'grid' },
								{ label: __( 'List', 'flipset' ), value: 'list' },
							],
							onChange: function ( value ) {
								setAttributes( { layout: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Card style', 'flipset' ),
							value: attributes.card || 'boxed',
							options: [
								{ label: __( 'Boxed', 'flipset' ), value: 'boxed' },
								{ label: __( 'Cover only, text below', 'flipset' ), value: 'minimal' },
								{ label: __( 'Text over the cover', 'flipset' ), value: 'overlay' },
							],
							onChange: function ( value ) {
								setAttributes( { card: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show each PDF\'s description', 'flipset' ),
							help: __( 'Taken from the Description or Caption in the Media Library.', 'flipset' ),
							checked: true === attributes.description,
							onChange: function ( value ) {
								setAttributes( { description: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show grid / list switch', 'flipset' ),
							checked: true === attributes.layout_toggle,
							onChange: function ( value ) {
								setAttributes( { layout_toggle: value } );
							},
						} )
					),
					selectionPanel( attributes, setAttributes ),
					categoryPanel( attributes, setAttributes, terms ),
					openPanel( attributes, setAttributes )
				),
				el( ServerSideRender, {
					block: 'flipset/library',
					attributes: attributes,
				} )
			);
		},

		save: function () {
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n,
	window.wp.serverSideRender
);
