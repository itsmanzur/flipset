/**
 * A live picture of the viewer in the editor. It follows every setting that changes how
 * the block looks; the first page is drawn with PDF.js, the buttons are only drawn, not
 * working. The title and the pop-up button text are passed in as editable slots.
 */
import { createElement, useEffect, useRef, useState, __, config } from './wp';
import { heightToPx, parseLimit, cssWidth, textOn, fileName } from './utils';
import { createImageDocument } from '../../viewer/image-document.js';

const TOOLBAR_HEIGHT = 50;
const STAGE_PADDING = 16;
const COVER_HEIGHT = 240;
const defaults = config.defaults || {};

function Icon( { name } ) {
	return <span className={ 'dashicons dashicons-' + name } aria-hidden="true" />;
}

export default function ViewerPreview( { attributes, images, onLoad, titleSlot, labelSlot } ) {
	const file = attributes.file;
	// An image flipbook draws its pictures through the same page API as a PDF.
	const imageKey = images ? images.map( ( image ) => image.src ).join( '|' ) : '';
	const view = attributes.view || 'page';
	const mode = attributes.lightbox || '';
	const rootRef = useRef( null );
	const stageRef = useRef( null );
	const canvasRef = useRef( null );
	const secondRef = useRef( null );
	const [ pdf, setPdf ] = useState( null );
	const total = pdf ? pdf.numPages : 0;
	let first = Math.max( 1, parseInt( attributes.page, 10 ) || 1 );
	if ( total ) {
		first = Math.min( first, total );
	}

	useEffect( () => {
		if ( onLoad ) {
			onLoad( total );
		}
	}, [ total ] );

	useEffect( () => {
		const flipset = window.Flipset;
		setPdf( null );
		if ( images && images.length ) {
			const doc = createImageDocument( images );
			setPdf( doc );
			return () => doc.destroy();
		}
		if ( ! file || ! flipset || typeof flipset.loadPdfjs !== 'function' || ! rootRef.current ) {
			return undefined;
		}
		let cancelled = false;
		let loading = null;
		// The editor canvas is an iframe: fonts inside the PDF have to be loaded into that
		// document, or its text is drawn as empty boxes.
		const ownerDocument = rootRef.current.ownerDocument;
		flipset
			.loadPdfjs()
			.then( ( pdfjs ) => {
				if ( cancelled ) {
					return undefined;
				}
				loading = pdfjs.getDocument( flipset.pdfjsParams( { url: file, isEvalSupported: false, ownerDocument } ) );
				return loading.promise.then( ( doc ) => {
					if ( ! cancelled ) {
						setPdf( doc );
					}
				} );
			} )
			.catch( () => undefined );
		return () => {
			cancelled = true;
			if ( loading ) {
				loading.destroy();
			}
		};
	}, [ file, imageKey ] );

	useEffect( () => {
		const stage = stageRef.current;
		const canvas = canvasRef.current;
		const second = secondRef.current;
		if ( ! pdf || ! stage || ! canvas || ! second ) {
			return undefined;
		}

		let cancelled = false;
		let page = null;
		let nextPage = null;
		let tasks = [];
		let observer = null;
		let lastWidth = 0;
		// A flip book opens on a cover of its own, and a pop-up cover is a single page.
		const cover = 'cover' === mode;
		const across = ! cover && ( 'spread' === view || 'flip' === view ) ? 2 : 1;

		function paint( source, target, scale ) {
			const ratio = window.devicePixelRatio || 1;
			const viewport = source.getViewport( { scale: scale * ratio } );
			target.width = Math.floor( viewport.width );
			target.height = Math.floor( viewport.height );
			target.style.width = Math.floor( viewport.width / ratio ) + 'px';
			target.style.height = Math.floor( viewport.height / ratio ) + 'px';
			const task = source.render( { canvas: target, viewport } );
			task.promise.catch( () => undefined );
			tasks.push( task );
		}

		function stopPainting() {
			tasks.forEach( ( task ) => task.cancel() );
			tasks = [];
		}

		function draw() {
			const width = stage.clientWidth;
			if ( cancelled || ! page || ! width ) {
				return;
			}
			lastWidth = width;
			const base = page.getViewport( { scale: 1 } );
			const scrolling = ! cover && 'scroll' === view;
			const gap = 2 === across ? 16 : 0;
			const shape = String( attributes.ratio || '' ).match( /^\s*([\d.]+)\s*[:/]\s*([\d.]+)\s*$/ );
			let stageHeight;

			if ( cover ) {
				stageHeight = COVER_HEIGHT;
			} else if ( 'auto' === attributes.ratio ) {
				stageHeight = ( ( width - 2 * STAGE_PADDING - gap ) / across ) * ( base.height / base.width ) + 2 * STAGE_PADDING;
			} else if ( shape ) {
				stageHeight = ( width * parseFloat( shape[ 2 ] ) ) / parseFloat( shape[ 1 ] ) - TOOLBAR_HEIGHT;
			} else {
				stageHeight = heightToPx( attributes.height ) - TOOLBAR_HEIGHT;
			}
			const limit = cover ? 0 : parseLimit( attributes.max_height );
			if ( limit ) {
				stageHeight = Math.min( stageHeight, limit - TOOLBAR_HEIGHT );
			}
			stageHeight = Math.max( 160, Math.round( stageHeight ) );
			stage.style.height = stageHeight + 'px';
			stage.style.alignItems = scrolling ? 'flex-start' : 'center';

			const boxW = width - 2 * STAGE_PADDING;
			const boxH = stageHeight - 2 * STAGE_PADDING;
			const scale = scrolling ? boxW / base.width : Math.min( ( boxW - gap ) / across / base.width, boxH / base.height );
			stopPainting();
			paint( page, canvas, scale );
			second.style.display = nextPage ? 'block' : 'none';
			if ( nextPage ) {
				paint( nextPage, second, scale );
			}
		}

		const pair = 2 === across && first < pdf.numPages && ! ( 'flip' === view && 1 === first );
		Promise.all( [ pdf.getPage( first ), pair ? pdf.getPage( first + 1 ) : null ] )
			.then( ( pages ) => {
				page = pages[ 0 ];
				nextPage = pages[ 1 ];
				draw();
				if ( typeof window.ResizeObserver === 'function' ) {
					observer = new window.ResizeObserver( () => {
						if ( stage.clientWidth !== lastWidth ) {
							draw();
						}
					} );
					observer.observe( stage );
				}
			} )
			.catch( () => undefined );

		return () => {
			cancelled = true;
			if ( observer ) {
				observer.disconnect();
			}
			stopPainting();
		};
	}, [ pdf, first, view, mode, attributes.ratio, attributes.height, attributes.max_height ] );

	const theme = attributes.theme || defaults.theme || 'light';
	const bar = attributes.toolbar || defaults.toolbar || 'dark';
	const accent = 'contrast' === theme ? '#ffe500' : attributes.accent || defaults.accent || '#2271b1';
	const poster = 'true' === attributes.poster || ( 'false' !== attributes.poster && !! defaults.poster );
	const name = attributes.title || fileName( file );
	const button = labelSlot || <span className="flipset-bp-button">{ attributes.label || __( 'Open document', 'flipset' ) }</span>;
	const stage = (
		<div ref={ stageRef } className={ 'flipset-block-preview-stage' + ( 'rtl' === attributes.direction ? ' is-rtl' : '' ) } aria-hidden="true">
			<canvas ref={ canvasRef } className="flipset-block-preview-canvas" />
			<canvas ref={ secondRef } className="flipset-block-preview-canvas" style={ { display: 'none' } } />
		</div>
	);

	let body;
	if ( 'button' === mode ) {
		body = <div className="flipset-bp-popup">{ button }</div>;
	} else if ( 'link' === mode ) {
		body = <div className="flipset-bp-popup">{ labelSlot || <span className="flipset-bp-link">{ attributes.label || name }</span> }</div>;
	} else if ( 'cover' === mode ) {
		body = (
			<div className="flipset-bp-frame">
				{ stage }
				<div className="flipset-bp-covertext">
					<span>{ name }</span>
					{ button }
				</div>
			</div>
		);
	} else {
		body = (
			<div className="flipset-bp-frame">
				<div className="flipset-bp-bar" aria-hidden="true">
					<Icon name="arrow-left-alt2" />
					<span className="flipset-bp-count">{ total ? first + ' / ' + total : '…' }</span>
					<Icon name="arrow-right-alt2" />
					<Icon name="minus" />
					<Icon name="plus-alt2" />
					<span className="flipset-bp-space" />
					{ attributes.autoflip > 0 ? <Icon name="controls-play" /> : null }
					{ false !== attributes.print ? <Icon name="printer" /> : null }
					{ false !== attributes.download ? <Icon name="download" /> : null }
					<Icon name="fullscreen-alt" />
				</div>
				<div className="flipset-bp-track" aria-hidden="true">
					<i style={ { left: 'calc(12px + (100% - 24px) * ' + ( total > 1 ? ( first - 1 ) / ( total - 1 ) : 0 ) + ')' } } />
				</div>
				<div className="flipset-bp-view">
					{ stage }
					{ poster ? <div className="flipset-bp-poster">{ button }</div> : null }
				</div>
			</div>
		);
	}

	return (
		<div
			ref={ rootRef }
			className={ 'flipset-bp is-theme-' + theme + ' is-bar-' + bar }
			style={ { width: cssWidth( attributes.width ), '--flipset-bp-accent': accent, '--flipset-bp-on-accent': textOn( accent ) } }
		>
			{ 'link' !== mode && 'cover' !== mode ? titleSlot : null }
			{ body }
		</div>
	);
}
