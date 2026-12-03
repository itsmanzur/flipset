/**
 * Flipset Viewer block — editor registration (no build step).
 *
 * Uses wp.blockEditor (not the deprecated wp.editor package) and draws
 * the first PDF page onto a canvas so editors see a real preview.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var useEffect = element.useEffect;
	var useRef = element.useRef;
	var __ = i18n.__;
	var sprintf = i18n.sprintf || function ( fmt, arg ) { return fmt.replace( '%d', arg ); };
	var registerBlockType = blocks.registerBlockType;
	var InspectorControls = blockEditor.InspectorControls;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var RangeControl = components.RangeControl;
	var ToggleControl = components.ToggleControl;
	var SelectControl = components.SelectControl;
	var BaseControl = components.BaseControl;
	var ColorPalette = components.ColorPalette;
	var Button = components.Button;
	var config = window.FlipsetBlock || {};

	function heightToPx( value ) {
		var n = parseInt( value, 10 );
		return isNaN( n ) ? 600 : n;
	}

	// The core File block holds the address as `href` and the link text as `fileName` (rich text).
	function isPdfFile( attributes ) {
		return !! attributes && /.pdf(?:$|[?#])/i.test( String( attributes.href || '' ) );
	}

	function plainText( html ) {
		var holder = document.createElement( 'div' );
		holder.innerHTML = html || '';
		return ( holder.textContent || '' ).trim();
	}

	// A File block's link text is usually just the file name: only keep it as a caption when it says more.
	function captionFrom( attributes ) {
		var text = plainText( attributes.fileName );
		var base = decodeURIComponent( String( attributes.href || '' ).split( /[?#]/ )[ 0 ].split( '/' ).pop() || '' ).replace( /.pdf$/i, '' );
		return text.replace( /.pdf$/i, '' ).toLowerCase() === base.toLowerCase() ? '' : text;
	}

	function PdfFirstPage( props ) {
		var canvasRef = useRef( null );

		useEffect(
			function () {
				var canvas = canvasRef.current;
				var pdfjs = ( window.Flipset && window.Flipset.pdfjsLib ) || window.pdfjsLib;
				if ( ! props.file || ! canvas || ! pdfjs ) {
					return undefined;
				}

				var cancelled = false;
				pdfjs.GlobalWorkerOptions.workerSrc = config.workerSrc;

				pdfjs
					.getDocument( { url: props.file, isEvalSupported: false } )
					.promise.then( function ( pdf ) {
						return pdf.getPage( 1 );
					} )
					.then( function ( page ) {
						if ( cancelled || ! canvasRef.current ) {
							return;
						}
						var target = canvasRef.current;
						var parentWidth = ( target.parentNode && target.parentNode.clientWidth ) || 640;
						var unscaled = page.getViewport( { scale: 1 } );
						var scale = parentWidth / unscaled.width;
						var viewport = page.getViewport( { scale: scale } );
						target.width = Math.floor( viewport.width );
						target.height = Math.floor( viewport.height );
						return page.render( {
							canvasContext: target.getContext( '2d' ),
							viewport: viewport,
						} ).promise;
					} )
					.catch( function () {
						return undefined;
					} );

				return function () {
					cancelled = true;
				};
			},
			[ props.file ]
		);

		return el( 'canvas', {
			ref: canvasRef,
			className: 'flipset-block-preview-canvas',
			'aria-hidden': 'true',
		} );
	}

	registerBlockType( 'flipset/viewer', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var heightPx = heightToPx( attributes.height );
			var embedId = parseInt( attributes.id, 10 ) || 0;

			return el(
				element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Viewer Settings', 'flipset' ), initialOpen: true },
						embedId > 0
							? el( 'p', { style: { fontStyle: 'italic', marginBottom: '12px' } }, sprintf( /* translators: %d: saved embed ID number. */ __( 'Using saved embed #%d. Attributes below override saved defaults.', 'flipset' ), embedId ) )
							: null,
						el( TextControl, {
							label: __( 'Width', 'flipset' ),
							help: __( 'CSS width, for example 100% or 720px.', 'flipset' ),
							value: attributes.width,
							onChange: function ( value ) {
								setAttributes( { width: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Shape', 'flipset' ),
							help: __( 'A fixed shape keeps the viewer in proportion on every screen. It never gets shorter than 280px.', 'flipset' ),
							value: attributes.ratio || '',
							options: [
								{ label: __( 'Fixed height', 'flipset' ), value: '' },
								{ label: __( 'Widescreen 16:9', 'flipset' ), value: '16:9' },
								{ label: __( 'Landscape 4:3', 'flipset' ), value: '4:3' },
								{ label: __( 'Square 1:1', 'flipset' ), value: '1:1' },
								{ label: __( 'Portrait 3:4', 'flipset' ), value: '3:4' },
								{ label: __( 'A4 page', 'flipset' ), value: '210:297' },
							].concat(
								attributes.ratio && [ '16:9', '4:3', '1:1', '3:4', '210:297' ].indexOf( attributes.ratio ) < 0
									? [ { label: attributes.ratio, value: attributes.ratio } ]
									: []
							),
							onChange: function ( value ) {
								setAttributes( { ratio: value } );
							},
						} ),
						attributes.ratio
							? null
							: el( RangeControl, {
								label: __( 'Height (px)', 'flipset' ),
								value: heightPx,
								min: 280,
								max: 1200,
								step: 20,
								onChange: function ( value ) {
									setAttributes( { height: String( value ) + 'px' } );
								},
							} ),
						el( TextControl, {
							label: __( 'Maximum height', 'flipset' ),
							help: __( 'Optional, for example 80vh or 900px.', 'flipset' ),
							value: attributes.max_height || '',
							onChange: function ( value ) {
								setAttributes( { max_height: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Sticky toolbar', 'flipset' ),
							help: __( 'Keeps the toolbar on screen while the page scrolls past a tall viewer.', 'flipset' ),
							checked: !! attributes.sticky,
							onChange: function ( value ) {
								setAttributes( { sticky: value } );
							},
						} ),
						el( TextControl, {
							label: __( 'Title', 'flipset' ),
							help: __( 'Optional caption above the viewer.', 'flipset' ),
							value: attributes.title || '',
							onChange: function ( value ) {
								setAttributes( { title: value } );
							},
						} ),
						el( RangeControl, {
							label: __( 'Start page', 'flipset' ),
							value: attributes.page || 1,
							min: 1,
							max: 999,
							onChange: function ( value ) {
								setAttributes( { page: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'View', 'flipset' ),
							value: attributes.view || 'page',
							options: [
								{ label: __( 'Single page', 'flipset' ), value: 'page' },
								{ label: __( 'Continuous scroll', 'flipset' ), value: 'scroll' },
								{ label: __( 'Two-page spread', 'flipset' ), value: 'spread' },
								{ label: __( '3D FlipBook', 'flipset' ), value: 'flip' },
							],
							onChange: function ( value ) {
								setAttributes( { view: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Reading direction', 'flipset' ),
							help: __( 'Right to left puts the first page on the right and turns pages the other way, for Arabic, Hebrew, Persian and Urdu books. Automatic follows the PDF.', 'flipset' ),
							value: 'rtl' === attributes.direction || 'ltr' === attributes.direction ? attributes.direction : 'auto',
							options: [
								{ label: __( 'Automatic (follow the PDF)', 'flipset' ), value: 'auto' },
								{ label: __( 'Left to right', 'flipset' ), value: 'ltr' },
								{ label: __( 'Right to left', 'flipset' ), value: 'rtl' },
							],
							onChange: function ( value ) {
								setAttributes( { direction: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Reading theme', 'flipset' ),
							help: __( 'Auto follows the light or dark preference of the visitor.', 'flipset' ),
							value: attributes.theme || '',
							options: [
								{ label: __( 'Site default', 'flipset' ), value: '' },
								{ label: __( 'Light', 'flipset' ), value: 'light' },
								{ label: __( 'Dark', 'flipset' ), value: 'dark' },
								{ label: __( 'Sepia', 'flipset' ), value: 'sepia' },
								{ label: __( 'High contrast', 'flipset' ), value: 'contrast' },
								{ label: __( 'Auto', 'flipset' ), value: 'auto' },
							],
							onChange: function ( value ) {
								setAttributes( { theme: value } );
							},
						} ),
						el(
							BaseControl,
							{ label: __( 'Accent colour', 'flipset' ), help: __( 'For this viewer only. Clear it to use the site colour.', 'flipset' ), id: 'flipset-accent' },
							el( ColorPalette, {
								colors: [
									{ name: __( 'Blue', 'flipset' ), color: '#2271b1' },
									{ name: __( 'Green', 'flipset' ), color: '#0a7d5c' },
									{ name: __( 'Red', 'flipset' ), color: '#b32d2e' },
									{ name: __( 'Purple', 'flipset' ), color: '#6d28d9' },
								],
								value: attributes.accent || undefined,
								onChange: function ( value ) {
									setAttributes( { accent: value || '' } );
								},
							} )
						),
						el( SelectControl, {
							label: __( 'Toolbar style', 'flipset' ),
							value: attributes.toolbar || '',
							options: [
								{ label: __( 'Site default', 'flipset' ), value: '' },
								{ label: __( 'Dark', 'flipset' ), value: 'dark' },
								{ label: __( 'Light', 'flipset' ), value: 'light' },
								{ label: __( 'Glass', 'flipset' ), value: 'glass' },
							],
							onChange: function ( value ) {
								setAttributes( { toolbar: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Show the book', 'flipset' ),
							help: __( 'In the page, or in a lightbox that a visitor opens from a button, the cover or a text link.', 'flipset' ),
							value: attributes.lightbox || '',
							options: [
								{ label: __( 'In the page', 'flipset' ), value: '' },
								{ label: __( 'In a lightbox, from a button', 'flipset' ), value: 'button' },
								{ label: __( 'In a lightbox, from the cover', 'flipset' ), value: 'cover' },
								{ label: __( 'In a lightbox, from a text link', 'flipset' ), value: 'link' },
							],
							onChange: function ( value ) {
								setAttributes( { lightbox: value } );
							},
						} ),
						attributes.lightbox
							? el( TextControl, {
								label: __( 'Button or link text', 'flipset' ),
								help: __( 'Leave empty for "Open document", or the title for a text link.', 'flipset' ),
								value: attributes.label || '',
								onChange: function ( value ) {
									setAttributes( { label: value } );
								},
							} )
							: null,
						el( RangeControl, {
							label: __( 'Auto-flip every (seconds)', 'flipset' ),
							help: __( '0 keeps the slideshow off. A visitor who asks for reduced motion has to press play.', 'flipset' ),
							value: attributes.autoflip || 0,
							min: 0,
							max: 60,
							onChange: function ( value ) {
								setAttributes( { autoflip: value || 0 } );
							},
						} ),
						attributes.autoflip > 0
							? el( ToggleControl, {
								label: __( 'Start over after the last page', 'flipset' ),
								checked: !! attributes.autoflip_loop,
								onChange: function ( value ) {
									setAttributes( { autoflip_loop: value } );
								},
							} )
							: null,
						el( SelectControl, {
							label: __( 'Poster mode', 'flipset' ),
							help: __( 'Show the cover and an Open button; the viewer loads only when a visitor clicks.', 'flipset' ),
							value: 'true' === attributes.poster || 'false' === attributes.poster ? attributes.poster : '',
							options: [
								{ label: __( 'Site default', 'flipset' ), value: '' },
								{ label: __( 'On', 'flipset' ), value: 'true' },
								{ label: __( 'Off', 'flipset' ), value: 'false' },
							],
							onChange: function ( value ) {
								setAttributes( { poster: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Remember last page on this device', 'flipset' ),
							checked: false !== attributes.resume,
							onChange: function ( value ) {
								setAttributes( { resume: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show download', 'flipset' ),
							checked: false !== attributes.download,
							onChange: function ( value ) {
								setAttributes( { download: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show print', 'flipset' ),
							checked: false !== attributes.print,
							onChange: function ( value ) {
								setAttributes( { print: value } );
							},
						} )
					)
				),
				embedId > 0 && ! attributes.file
					? el(
							'div',
							{
								className: 'flipset-block-editor-preview is-saved-embed',
								style: {
									textAlign: 'center',
									padding: '36px 20px',
									background: '#f6f7f7',
									border: '1px dashed #c3c4c7',
									borderRadius: '4px',
								},
							},
							el( 'span', {
								className: 'dashicons dashicons-media-document',
								style: {
									fontSize: '36px',
									width: '36px',
									height: '36px',
									color: '#2271b1',
									margin: '0 auto 8px',
									display: 'block',
								},
							} ),
							el(
								'p',
								{
									style: {
										fontWeight: '600',
										margin: '0 0 6px',
										fontSize: '14px',
										color: '#1d2327',
									},
								},
								sprintf( /* translators: %d: saved embed ID number. */ __( 'Saved embed #%d', 'flipset' ), embedId )
							),
							el(
								'p',
								{
									className: 'description',
									style: { margin: 0, color: '#646970' },
								},
								__( 'Configured in Flipset → Embed Builder. The front end will display the full interactive viewer.', 'flipset' )
							)
					  )
					: el(
							'div',
							{
								className: 'flipset-block-editor-preview' + ( attributes.file ? ' is-selected-file' : '' ),
							},
							el(
								MediaUploadCheck,
								null,
								el( MediaUpload, {
									onSelect: function ( media ) {
										if ( media && media.url ) {
											setAttributes( { file: media.url } );
										}
									},
									allowedTypes: [ 'application/pdf' ],
									value: attributes.file,
									render: function ( obj ) {
										return el(
											'div',
											{ className: 'flipset-block-editor-bar' },
											el(
												Button,
												{
													onClick: obj.open,
													variant: 'secondary',
												},
												attributes.file
													? __( 'Replace PDF', 'flipset' )
													: __( 'Select PDF', 'flipset' )
											),
											attributes.file
												? el(
														'p',
														{ className: 'flipset-block-editor-filename' },
														attributes.file
												  )
												: null
										);
									},
								} )
							),
							attributes.file
								? el( PdfFirstPage, { file: attributes.file } )
								: el(
										'p',
										{ className: 'flipset-block-editor-placeholder' },
										__( 'Select a PDF to preview the first page here. Visitors will see the full Flipset viewer.', 'flipset' )
								  )
					  )
			);
		},

		// One click from the core File block: the PDF it points at becomes a Flipset viewer.
		transforms: {
			from: [
				{
					type: 'block',
					blocks: [ 'core/file' ],
					isMatch: isPdfFile,
					transform: function ( attributes ) {
						return blocks.createBlock( 'flipset/viewer', {
							file: attributes.href,
							title: captionFrom( attributes ),
							download: false !== attributes.showDownloadButton,
						} );
					},
				},
			],
		},

		// Three starting points in the inserter and the block switcher.
		variations: [
			{
				name: 'viewer',
				title: __( 'Flipset Viewer', 'flipset' ),
				description: __( 'A PDF in the page, one page at a time.', 'flipset' ),
				icon: 'media-document',
				isDefault: true,
				attributes: {},
				scope: [ 'inserter', 'block', 'transform' ],
				isActive: function ( blockAttributes ) {
					return ! blockAttributes.lightbox && 'flip' !== blockAttributes.view;
				},
			},
			{
				name: 'flipbook',
				title: __( 'Flipset Flipbook', 'flipset' ),
				description: __( 'A PDF as a 3D book that turns its pages.', 'flipset' ),
				icon: 'book-alt',
				keywords: [ 'book', '3d', 'flip' ],
				attributes: { view: 'flip' },
				scope: [ 'inserter', 'block', 'transform' ],
				isActive: function ( blockAttributes ) {
					return ! blockAttributes.lightbox && 'flip' === blockAttributes.view;
				},
			},
			{
				name: 'lightbox-button',
				title: __( 'Flipset Lightbox Button', 'flipset' ),
				description: __( 'A button that opens the PDF in a lightbox.', 'flipset' ),
				icon: 'external',
				keywords: [ 'popup', 'modal', 'button' ],
				attributes: { lightbox: 'button' },
				scope: [ 'inserter', 'block', 'transform' ],
				isActive: function ( blockAttributes ) {
					return 'button' === blockAttributes.lightbox;
				},
			},
		],

		save: function () {
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);
