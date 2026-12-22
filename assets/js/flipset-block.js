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
	var useState = element.useState;
	var __ = i18n.__;
	var sprintf = i18n.sprintf || function ( fmt, arg ) { return fmt.replace( '%d', arg ); };
	var registerBlockType = blocks.registerBlockType;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var useSelect = window.wp.data.useSelect;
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

	// A page with a folded corner, an open book, a pop-up window.
	var viewerIcon = brandIcon( [
		[ 'M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm7 1.8V9h5.2z' ],
		[ 'M7 14h10v4H7z', CORAL ],
	] );
	var flipbookIcon = brandIcon( [
		[ 'M2 5c3.5-1.4 6.6-1.1 9 .8v14.4c-2.4-1.600-5.500-1.800-9-.600z' ],
		[ 'M22 5c-3.500-1.400-6.600-1.100-9 .800v14.400c2.400-1.600 5.500-1.800 9-.600z' ],
		[ 'M16 4.300h3v7.2l-1.500-1.300-1.500 1.300z', CORAL ],
	] );
	var lightboxIcon = brandIcon( [
		[ 'M4 4h8v2.500H5.500v12h12V12H20v8a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z' ],
		[ 'M14 3h7v7h-2.500V7.300l-6 6-1.800-1.800 6-6H14z', CORAL ],
	] );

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

	// A live picture of the viewer in the editor. It follows every setting that changes how the
	// block looks; the first page is drawn with PDF.js, the buttons are only drawn, not working.
	var TOOLBAR_HEIGHT = 50;
	var STAGE_PADDING = 16;
	var COVER_HEIGHT = 240;
	var defaults = config.defaults || {};

	function parseLimit( value ) {
		var text = String( value || '' ).trim();
		var n = parseFloat( text );
		if ( ! n || n <= 0 ) {
			return 0;
		}
		if ( /vh$/i.test( text ) ) {
			return ( window.innerHeight * n ) / 100;
		}
		return /px$|^[\d.]+$/i.test( text ) ? n : 0;
	}

	// Only a plain CSS length is applied to the preview; anything else keeps the full width.
	function cssWidth( value ) {
		var text = String( value || '' ).trim();
		if ( /^\d+(\.\d+)?$/.test( text ) ) {
			return text + 'px';
		}
		return /^\d+(\.\d+)?(px|%|em|rem|vw)$/i.test( text ) ? text : '100%';
	}

	// White or dark text, whichever reads better on the accent colour.
	function textOn( hex ) {
		var match = String( hex ).match( /^#([0-9a-f]{3}|[0-9a-f]{6})$/i );
		if ( ! match ) {
			return '#fff';
		}
		var digits = 3 === match[ 1 ].length ? match[ 1 ].replace( /./g, '$&$&' ) : match[ 1 ];
		var light = [ 0, 2, 4 ].reduce( function ( sum, at, index ) {
			return sum + ( parseInt( digits.substr( at, 2 ), 16 ) / 255 ) * [ 0.299, 0.587, 0.114 ][ index ];
		}, 0 );
		return light > 0.62 ? '#1d2327' : '#fff';
	}

	function icon( name ) {
		return el( 'span', { key: name, className: 'dashicons dashicons-' + name } );
	}

	function ViewerPreview( props ) {
		var attributes = props.attributes;
		var file = attributes.file;
		var view = attributes.view || 'page';
		var mode = attributes.lightbox || '';
		var rootRef = useRef( null );
		var stageRef = useRef( null );
		var canvasRef = useRef( null );
		var secondRef = useRef( null );
		var loaded = useState( null );
		var pdf = loaded[ 0 ];
		var setPdf = loaded[ 1 ];
		var total = pdf ? pdf.numPages : 0;
		var first = Math.max( 1, parseInt( attributes.page, 10 ) || 1 );
		if ( total ) {
			first = Math.min( first, total );
		}

		useEffect(
			function () {
				var flipset = window.Flipset;
				setPdf( null );
				if ( ! file || ! flipset || typeof flipset.loadPdfjs !== 'function' || ! rootRef.current ) {
					return undefined;
				}
				var cancelled = false;
				var loading = null;
				// The editor canvas is an iframe: fonts inside the PDF have to be loaded into that
				// document, or its text is drawn as empty boxes.
				var ownerDocument = rootRef.current.ownerDocument;
				flipset.loadPdfjs().then( function ( pdfjs ) {
					if ( cancelled ) {
						return undefined;
					}
					loading = pdfjs.getDocument( flipset.pdfjsParams( { url: file, isEvalSupported: false, ownerDocument: ownerDocument } ) );
					return loading.promise.then( function ( doc ) {
						if ( ! cancelled ) {
							setPdf( doc );
						}
					} );
				} ).catch( function () {
					return undefined;
				} );
				return function () {
					cancelled = true;
					if ( loading ) {
						loading.destroy();
					}
				};
			},
			[ file ]
		);

		useEffect(
			function () {
				var stage = stageRef.current;
				var canvas = canvasRef.current;
				var second = secondRef.current;
				if ( ! pdf || ! stage || ! canvas || ! second ) {
					return undefined;
				}

				var cancelled = false;
				var page = null;
				var nextPage = null;
				var tasks = [];
				var observer = null;
				var lastWidth = 0;
				// A flip book opens on a cover of its own, and a pop-up cover is a single page.
				var cover = 'cover' === mode;
				var across = ! cover && ( 'spread' === view || 'flip' === view ) ? 2 : 1;

				function paint( source, target, scale ) {
					var ratio = window.devicePixelRatio || 1;
					var viewport = source.getViewport( { scale: scale * ratio } );
					target.width = Math.floor( viewport.width );
					target.height = Math.floor( viewport.height );
					target.style.width = Math.floor( viewport.width / ratio ) + 'px';
					target.style.height = Math.floor( viewport.height / ratio ) + 'px';
					var task = source.render( { canvas: target, viewport: viewport } );
					task.promise.catch( function () {
						return undefined;
					} );
					tasks.push( task );
				}

				function stopPainting() {
					tasks.forEach( function ( task ) {
						task.cancel();
					} );
					tasks = [];
				}

				function draw() {
					var width = stage.clientWidth;
					if ( cancelled || ! page || ! width ) {
						return;
					}
					lastWidth = width;
					var base = page.getViewport( { scale: 1 } );
					var scrolling = ! cover && 'scroll' === view;
					var gap = 2 === across ? 16 : 0;
					var shape = String( attributes.ratio || '' ).match( /^\s*([\d.]+)\s*[:/]\s*([\d.]+)\s*$/ );
					var stageHeight;

					if ( cover ) {
						stageHeight = COVER_HEIGHT;
					} else if ( 'auto' === attributes.ratio ) {
						stageHeight = ( ( width - 2 * STAGE_PADDING - gap ) / across ) * ( base.height / base.width ) + 2 * STAGE_PADDING;
					} else if ( shape ) {
						stageHeight = ( width * parseFloat( shape[ 2 ] ) ) / parseFloat( shape[ 1 ] ) - TOOLBAR_HEIGHT;
					} else {
						stageHeight = heightToPx( attributes.height ) - TOOLBAR_HEIGHT;
					}
					var limit = cover ? 0 : parseLimit( attributes.max_height );
					if ( limit ) {
						stageHeight = Math.min( stageHeight, limit - TOOLBAR_HEIGHT );
					}
					stageHeight = Math.max( 160, Math.round( stageHeight ) );
					stage.style.height = stageHeight + 'px';
					stage.style.alignItems = scrolling ? 'flex-start' : 'center';

					var boxW = width - 2 * STAGE_PADDING;
					var boxH = stageHeight - 2 * STAGE_PADDING;
					var scale = scrolling
						? boxW / base.width
						: Math.min( ( boxW - gap ) / across / base.width, boxH / base.height );
					stopPainting();
					paint( page, canvas, scale );
					second.style.display = nextPage ? 'block' : 'none';
					if ( nextPage ) {
						paint( nextPage, second, scale );
					}
				}

				var pair = 2 === across && first < pdf.numPages && ! ( 'flip' === view && 1 === first );
				Promise.all( [ pdf.getPage( first ), pair ? pdf.getPage( first + 1 ) : null ] )
					.then( function ( pages ) {
						page = pages[ 0 ];
						nextPage = pages[ 1 ];
						draw();
						if ( typeof window.ResizeObserver === 'function' ) {
							observer = new window.ResizeObserver( function () {
								if ( stage.clientWidth !== lastWidth ) {
									draw();
								}
							} );
							observer.observe( stage );
						}
					} )
					.catch( function () {
						return undefined;
					} );

				return function () {
					cancelled = true;
					if ( observer ) {
						observer.disconnect();
					}
					stopPainting();
				};
			},
			[ pdf, first, view, mode, attributes.ratio, attributes.height, attributes.max_height ]
		);

		var theme = attributes.theme || defaults.theme || 'light';
		var bar = attributes.toolbar || defaults.toolbar || 'dark';
		var accent = 'contrast' === theme ? '#ffe500' : attributes.accent || defaults.accent || '#2271b1';
		var poster = 'true' === attributes.poster || ( 'false' !== attributes.poster && !! defaults.poster );
		var openLabel = attributes.label || __( 'Open document', 'flipset' );
		var name = attributes.title || decodeURIComponent( String( file ).split( /[?#]/ )[ 0 ].split( '/' ).pop() || '' );
		var button = el( 'span', { className: 'flipset-bp-button' }, openLabel );
		var stage = el(
			'div',
			{ ref: stageRef, className: 'flipset-block-preview-stage' + ( 'rtl' === attributes.direction ? ' is-rtl' : '' ) },
			el( 'canvas', { ref: canvasRef, className: 'flipset-block-preview-canvas' } ),
			el( 'canvas', { ref: secondRef, className: 'flipset-block-preview-canvas', style: { display: 'none' } } )
		);

		var body;
		if ( 'button' === mode ) {
			body = el( 'div', { key: 'button', className: 'flipset-bp-popup' }, button );
		} else if ( 'link' === mode ) {
			body = el( 'div', { key: 'link', className: 'flipset-bp-popup' }, el( 'span', { className: 'flipset-bp-link' }, attributes.label || name ) );
		} else if ( 'cover' === mode ) {
			body = el( 'div', { key: 'cover', className: 'flipset-bp-frame' }, stage, el( 'div', { className: 'flipset-bp-covertext' }, el( 'span', null, name ), button ) );
		} else {
			body = el(
				'div',
				{ key: 'viewer', className: 'flipset-bp-frame' },
				el(
					'div',
					{ className: 'flipset-bp-bar' },
					icon( 'arrow-left-alt2' ),
					el( 'span', { className: 'flipset-bp-count' }, total ? first + ' / ' + total : '…' ),
					icon( 'arrow-right-alt2' ),
					icon( 'minus' ),
					icon( 'plus-alt2' ),
					el( 'span', { className: 'flipset-bp-space' } ),
					attributes.autoflip > 0 ? icon( 'controls-play' ) : null,
					false !== attributes.print ? icon( 'printer' ) : null,
					false !== attributes.download ? icon( 'download' ) : null,
					icon( 'fullscreen-alt' )
				),
				el(
					'div',
					{ className: 'flipset-bp-track' },
					el( 'i', { style: { left: 'calc(12px + (100% - 24px) * ' + ( total > 1 ? ( first - 1 ) / ( total - 1 ) : 0 ) + ')' } } )
				),
				el( 'div', { className: 'flipset-bp-view' }, stage, poster ? el( 'div', { className: 'flipset-bp-poster' }, button ) : null )
			);
		}

		return el(
			'div',
			{
				ref: rootRef,
				className: 'flipset-bp is-theme-' + theme + ' is-bar-' + bar,
				style: { width: cssWidth( attributes.width ), '--flipset-bp-accent': accent, '--flipset-bp-on-accent': textOn( accent ) },
				'aria-hidden': 'true',
			},
			attributes.title && 'link' !== mode && 'cover' !== mode ? el( 'p', { className: 'flipset-bp-title' }, attributes.title ) : null,
			body
		);
	}

	// What the inserter shows when a block is hovered: a picture, no PDF needed.
	function previewPicture() {
		var page = { flex: '1', background: '#fff', borderRadius: '4px', boxShadow: '0 1px 3px rgba(0,0,0,.2)' };
		return el(
			'div',
			{ style: { position: 'relative', height: '190px', borderRadius: '10px', background: 'linear-gradient(135deg,#4f46e5,#7c3aed 55%,#a855f7)', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '4px', padding: '28px 40px 44px' } },
			el( 'div', { style: page } ),
			el( 'div', { style: Object.assign( {}, page, { background: '#ddd6fe' } ) } ),
			el( 'span', { style: { position: 'absolute', right: '22px', bottom: '16px', background: 'linear-gradient(#ff7a59,#f43f5e)', color: '#fff', fontWeight: '800', fontSize: '15px', padding: '4px 12px', borderRadius: '8px', border: '2px solid #fff', letterSpacing: '.5px' } }, 'PDF' )
		);
	}

	registerBlockType( 'flipset/viewer', {
		icon: viewerIcon,
		edit: function ( props ) {
			var blockProps = useBlockProps();
			// The inserter hover preview renders the block in a preview mode; show a picture there.
			var previewMode = useSelect( function ( select ) {
				var settings = select( 'core/block-editor' ).getSettings();
				return !! ( settings && settings.__unstableIsPreviewMode );
			}, [] );
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var heightPx = heightToPx( attributes.height );
			var embedId = parseInt( attributes.id, 10 ) || 0;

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
						{ title: __( 'Document', 'flipset' ), initialOpen: true },
						embedId > 0
							? el( 'p', { style: { fontStyle: 'italic', marginBottom: '12px' } }, sprintf( /* translators: %d: saved embed ID number. */ __( 'Using saved embed #%d. Anything you change below replaces that saved setting.', 'flipset' ), embedId ) )
							: null,
						el( TextControl, {
							label: __( 'Title', 'flipset' ),
							help: __( 'Shown above the PDF (optional).', 'flipset' ),
							value: attributes.title || '',
							onChange: function ( value ) {
								setAttributes( { title: value } );
							},
						} ),
						el( RangeControl, {
							label: __( 'Open on page', 'flipset' ),
							value: attributes.page || 1,
							min: 1,
							max: 999,
							onChange: function ( value ) {
								setAttributes( { page: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Reading direction', 'flipset' ),
							help: __( 'Right to left is for Arabic, Hebrew, Persian and Urdu books: the first page is on the right. Automatic follows the PDF.', 'flipset' ),
							value: 'rtl' === attributes.direction || 'ltr' === attributes.direction ? attributes.direction : 'auto',
							options: [
								{ label: __( 'Automatic (follow the PDF)', 'flipset' ), value: 'auto' },
								{ label: __( 'Left to right', 'flipset' ), value: 'ltr' },
								{ label: __( 'Right to left', 'flipset' ), value: 'rtl' },
							],
							onChange: function ( value ) {
								setAttributes( { direction: value } );
							},
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Reading', 'flipset' ), initialOpen: false },
						el( SelectControl, {
							label: __( 'How should it open?', 'flipset' ),
								value: attributes.view || 'page',
							options: [
								{ label: __( 'One page at a time', 'flipset' ), value: 'page' },
								{ label: __( 'Scroll down', 'flipset' ), value: 'scroll' },
								{ label: __( 'Two pages side by side', 'flipset' ), value: 'spread' },
								{ label: __( '3D flip book', 'flipset' ), value: 'flip' },
							],
							onChange: function ( value ) {
								setAttributes( { view: value } );
							},
						} ),
						el( RangeControl, {
							label: __( 'Turn pages by itself every (seconds)', 'flipset' ),
							help: __( '0 keeps it off. A visitor who asks their device for less motion has to press play.', 'flipset' ),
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
						el( ToggleControl, {
							label: __( 'Remember where the visitor stopped', 'flipset' ),
							checked: false !== attributes.resume,
							onChange: function ( value ) {
								setAttributes( { resume: value } );
							},
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Size', 'flipset' ), initialOpen: false },
						el( TextControl, {
							label: __( 'Width', 'flipset' ),
							help: __( 'For example 100% or 720px.', 'flipset' ),
							value: attributes.width,
							onChange: function ( value ) {
								setAttributes( { width: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Shape', 'flipset' ),
							help: __( 'A fixed shape keeps the PDF in proportion on every screen. "Fit to the book" makes the viewer exactly as tall as the open pages, with no empty space.', 'flipset' ),
							value: attributes.ratio || '',
							options: [
									{ label: __( 'Fixed height', 'flipset' ), value: '' },
									{ label: __( 'Fit to the book', 'flipset' ), value: 'auto' },
								{ label: __( 'Widescreen 16:9', 'flipset' ), value: '16:9' },
								{ label: __( 'Landscape 4:3', 'flipset' ), value: '4:3' },
								{ label: __( 'Square 1:1', 'flipset' ), value: '1:1' },
								{ label: __( 'Portrait 3:4', 'flipset' ), value: '3:4' },
								{ label: __( 'A4 page', 'flipset' ), value: '210:297' },
							].concat(
								attributes.ratio && [ 'auto', '16:9', '4:3', '1:1', '3:4', '210:297' ].indexOf( attributes.ratio ) < 0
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
								label: __( 'Height', 'flipset' ),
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
							help: __( 'Optional. For example 900px, or 80vh for 80% of the screen height.', 'flipset' ),
							value: attributes.max_height || '',
							onChange: function ( value ) {
								setAttributes( { max_height: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Keep the buttons in view', 'flipset' ),
							help: __( 'The buttons stay on screen while visitors scroll past a tall PDF.', 'flipset' ),
							checked: !! attributes.sticky,
							onChange: function ( value ) {
								setAttributes( { sticky: value } );
							},
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Colors', 'flipset' ), initialOpen: false },
						el( SelectControl, {
							label: __( 'Reader colors', 'flipset' ),
							help: __( 'Auto follows whether the visitor prefers light or dark.', 'flipset' ),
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
							{ label: __( 'Accent color', 'flipset' ), help: __( 'For this PDF only. Clear it to use the site color.', 'flipset' ), id: 'flipset-accent' },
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
							label: __( 'Button bar style', 'flipset' ),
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
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Pop-up, cover and buttons', 'flipset' ), initialOpen: false },
						el( SelectControl, {
							label: __( 'Where to show it', 'flipset' ),
								help: __( 'In the page, or in a pop-up that a visitor opens from a button, the cover or a text link.', 'flipset' ),
							value: attributes.lightbox || '',
							options: [
								{ label: __( 'In the page', 'flipset' ), value: '' },
								{ label: __( 'In a pop-up, from a button', 'flipset' ), value: 'button' },
								{ label: __( 'In a pop-up, from the cover', 'flipset' ), value: 'cover' },
								{ label: __( 'In a pop-up, from a text link', 'flipset' ), value: 'link' },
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
						el( SelectControl, {
							label: __( 'Show a cover first', 'flipset' ),
							help: __( 'Shows the cover with an Open button. The PDF loads only when a visitor clicks.', 'flipset' ),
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
							label: __( 'Show a download button', 'flipset' ),
							checked: false !== attributes.download,
							onChange: function ( value ) {
								setAttributes( { download: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show a print button', 'flipset' ),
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
								__( 'Set up in Flipset → Embed a PDF. Visitors will see the full viewer.', 'flipset' )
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
								? el( ViewerPreview, { attributes: attributes } )
								: el(
										'p',
										{ className: 'flipset-block-editor-placeholder' },
										__( 'Select a PDF to see its first page here. Visitors will see the full viewer.', 'flipset' )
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
				icon: viewerIcon,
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
				icon: flipbookIcon,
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
				description: __( 'A button that opens the PDF in a pop-up.', 'flipset' ),
				icon: lightboxIcon,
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
