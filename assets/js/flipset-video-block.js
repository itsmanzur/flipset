/**
 * Flipset Video block — editor registration (no build step).
 *
 * The cover is drawn by the server, so the editor shows what the page will show. Nothing
 * is loaded from YouTube or Vimeo here either, unless the block asks for their picture.
 */
( function ( blocks, element, blockEditor, components, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var InspectorControls = blockEditor.InspectorControls;
	var BlockControls = blockEditor.BlockControls;
	var MediaPlaceholder = blockEditor.MediaPlaceholder;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var SelectControl = components.SelectControl;
	var ToggleControl = components.ToggleControl;
	var Button = components.Button;
	var Disabled = components.Disabled;
	var ToolbarGroup = components.ToolbarGroup;
	var ToolbarButton = components.ToolbarButton;
	var ServerSideRender = serverSideRender;

	var CORAL = '#f43f5e';
	var icon = {
		foreground: '#6d28d9',
		src: el(
			'svg',
			{ viewBox: '0 0 24 24', width: 24, height: 24, xmlns: 'http://www.w3.org/2000/svg' },
			el( 'path', { d: 'M4 5h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zm0 2v10h16V7z' } ),
			el( 'path', { d: 'M10 9.2v5.6l4.8-2.8z', fill: CORAL } )
		),
	};

	function provider( url ) {
		if ( /(^|\/\/)(www\.|m\.|music\.)?(youtube\.com|youtube-nocookie\.com|youtu\.be)\//i.test( url ) ) {
			return 'youtube';
		}
		if ( /(^|\/\/)(www\.|player\.)?vimeo\.com\//i.test( url ) ) {
			return 'vimeo';
		}
		return 'file';
	}

	var RATIOS = [
		{ value: '16:9', label: __( 'Wide (16:9)', 'flipset' ) },
		{ value: '4:3', label: __( 'Classic (4:3)', 'flipset' ) },
		{ value: '1:1', label: __( 'Square (1:1)', 'flipset' ) },
		{ value: '9:16', label: __( 'Tall, for Shorts and Reels (9:16)', 'flipset' ) },
		{ value: '21:9', label: __( 'Cinema (21:9)', 'flipset' ) },
	];

	// The link field in the empty block: paste, then Embed (or press Enter).
	function UrlForm( props ) {
		var state = element.useState( '' );
		var value = state[ 0 ];
		var setValue = state[ 1 ];
		var id = 'flipset-video-url-' + props.clientId;
		return el(
			'form',
			{
				className: 'flipset-placeholder__url',
				onSubmit: function ( event ) {
					event.preventDefault();
					var url = String( value || '' ).trim();
					if ( url ) {
						props.onSubmit( url );
					}
				},
			},
			el( 'label', { className: 'screen-reader-text', htmlFor: id }, __( 'Video link', 'flipset' ) ),
			el( 'input', {
				id: id,
				type: 'url',
				className: 'flipset-placeholder__url-input',
				placeholder: __( 'Paste a YouTube or Vimeo link', 'flipset' ),
				value: value,
				onChange: function ( event ) {
					setValue( event.target.value );
				},
			} ),
			el( 'button', { type: 'submit', className: 'flipset-placeholder__url-button', disabled: ! String( value || '' ).trim() }, __( 'Embed', 'flipset' ) )
		);
	}

	function CoverControl( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		if ( ! MediaUpload ) {
			return null;
		}
		return el(
			'div',
			{ className: 'flipset-video-cover-control' },
			el( 'p', { className: 'components-base-control__label' }, __( 'Cover picture', 'flipset' ) ),
			el(
				MediaUploadCheck,
				null,
				el( MediaUpload, {
					title: __( 'Cover picture', 'flipset' ),
					allowedTypes: [ 'image' ],
					value: attributes.coverId || undefined,
					onSelect: function ( media ) {
						if ( media && media.id ) {
							setAttributes( { coverId: media.id } );
						}
					},
					render: function ( upload ) {
						return el(
							Button,
							{ variant: 'secondary', onClick: upload.open },
							attributes.coverId ? __( 'Replace picture', 'flipset' ) : __( 'Choose a picture', 'flipset' )
						);
					},
				} )
			),
			attributes.coverId
				? el(
						Button,
						{ variant: 'link', isDestructive: true, onClick: function () { setAttributes( { coverId: 0 } ); } },
						__( 'Remove', 'flipset' )
				  )
				: null
		);
	}

	blocks.registerBlockType( 'flipset/video', {
		icon: icon,
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var url = String( attributes.url || '' ).trim();
			var kind = url ? provider( url ) : '';

			if ( ! url ) {
				return el(
					'div',
					blockProps,
					el(
						MediaPlaceholder,
						{
							className: 'flipset-placeholder is-video',
							icon: icon.src,
							labels: {
								title: __( 'Flipset Video', 'flipset' ),
								instructions: __( 'Paste a YouTube or Vimeo link, or upload or pick a video file. Nothing loads from YouTube or Vimeo until the visitor presses Play.', 'flipset' ),
							},
							allowedTypes: [ 'video' ],
							accept: 'video/*',
							onSelect: function ( media ) {
								if ( media && media.url ) {
									setAttributes( { url: media.url, title: attributes.title || media.title || '' } );
								}
							},
						},
						el( UrlForm, {
							clientId: props.clientId,
							onSubmit: function ( url ) {
								setAttributes( { url: url } );
							},
						} )
					)
				);
			}

			var settings = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Video', 'flipset' ), initialOpen: true },
					el( TextControl, {
						label: __( 'Video address', 'flipset' ),
						help: __( 'A YouTube or Vimeo link, or the address of an MP4, WebM or OGG file.', 'flipset' ),
						value: attributes.url,
						type: 'url',
						onChange: function ( value ) {
							setAttributes( { url: value } );
						},
					} ),
					el( TextControl, {
						label: __( 'Title', 'flipset' ),
						help: __( 'Shown on the cover and read out by screen readers.', 'flipset' ),
						value: attributes.title,
						onChange: function ( value ) {
							setAttributes( { title: value } );
						},
					} ),
					el( TextControl, {
						label: __( 'Caption', 'flipset' ),
						value: attributes.caption,
						onChange: function ( value ) {
							setAttributes( { caption: value } );
						},
					} ),
					el( SelectControl, {
						label: __( 'Shape', 'flipset' ),
						value: attributes.ratio || '16:9',
						options: RATIOS,
						onChange: function ( value ) {
							setAttributes( { ratio: value } );
						},
					} )
				),
				el(
					PanelBody,
					{ title: __( 'Cover', 'flipset' ), initialOpen: true },
					el( CoverControl, { attributes: attributes, setAttributes: setAttributes } ),
					'file' !== kind
						? el( ToggleControl, {
								label: 'vimeo' === kind ? __( 'Use Vimeo’s picture when there is no cover', 'flipset' ) : __( 'Use YouTube’s picture when there is no cover', 'flipset' ),
								help: __( 'Visitors’ browsers then load that picture from the video’s site when the page opens, before anyone presses Play.', 'flipset' ),
								checked: !! attributes.providerCover,
								onChange: function ( value ) {
									setAttributes( { providerCover: value } );
								},
						  } )
						: null
				)
			);

			var toolbar = el(
				BlockControls,
				{ group: 'other' },
				el(
					ToolbarGroup,
					null,
					el( ToolbarButton, {
						icon: 'edit',
						label: __( 'Change video', 'flipset' ),
						onClick: function () {
							setAttributes( { url: '' } );
						},
					}, __( 'Change video', 'flipset' ) )
				)
			);

			return el(
				'div',
				blockProps,
				toolbar,
				settings,
				el(
					Disabled,
					null,
					el( ServerSideRender, {
						block: 'flipset/video',
						attributes: {
							url: attributes.url,
							title: attributes.title,
							caption: attributes.caption,
							ratio: attributes.ratio,
							coverId: attributes.coverId,
							providerCover: attributes.providerCover,
						},
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n, window.wp.serverSideRender );
