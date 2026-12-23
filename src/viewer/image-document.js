/**
 * A list of images that behaves like the part of a PDF.js document the viewer uses,
 * so pictures open in every view (one page, scroll, two pages, 3D book) with zoom,
 * thumbnails and printing, and PDF.js is never loaded.
 *
 * Each image comes from the page as { src, w, h, alt, sizes: [ { src, w } ] }:
 * sizes are smaller copies (WordPress's image sizes); the smallest one that is still
 * sharp at the size a page is drawn is used.
 */

function cancelled() {
	var error = new Error( 'Rendering cancelled' );
	error.name = 'RenderingCancelledException';
	return error;
}

function viewportFor( width, height, scale, rotation ) {
	var turn = ( ( ( rotation || 0 ) % 360 ) + 360 ) % 360;
	var sideways = turn === 90 || turn === 270;
	var vp = {
		width: ( sideways ? height : width ) * scale,
		height: ( sideways ? width : height ) * scale,
		scale: scale,
		rotation: turn,
		transform: [ scale, 0, 0, scale, 0, 0 ],
		viewBox: [ 0, 0, width, height ],
		offsetX: 0,
		offsetY: 0,
	};
	vp.clone = function ( options ) {
		var o = options || {};
		return viewportFor( width, height, o.scale || scale, 'rotation' in o ? o.rotation : turn );
	};
	return vp;
}

/**
 * @param {Object} image One entry of the list.
 * @param {number} pixels Width in device pixels the page is drawn at.
 * @return {string} Address of the copy to draw.
 */
function pickSource( image, pixels ) {
	var best = image.src;
	var bestWidth = image.w;
	( image.sizes || [] ).forEach( function ( size ) {
		if ( size && size.src && size.w >= pixels && size.w < bestWidth ) {
			best = size.src;
			bestWidth = size.w;
		}
	} );
	return best;
}

function createPage( image, number, loaded ) {
	var width = Math.max( 1, Number( image.w ) || 1000 );
	var height = Math.max( 1, Number( image.h ) || 1400 );

	function load( src ) {
		if ( ! loaded[ src ] ) {
			loaded[ src ] = new Promise( function ( resolve, reject ) {
				var img = new window.Image();
				img.decoding = 'async';
				img.onload = function () {
					resolve( img );
				};
				img.onerror = function () {
					delete loaded[ src ];
					var error = new Error( 'Could not load the image ' + src );
					error.name = 'FlipsetImageError';
					reject( error );
				};
				img.src = src;
			} );
		}
		return loaded[ src ];
	}

	return {
		pageNumber: number,
		flipsetImage: true,
		alt: image.alt || '',
		getViewport: function ( options ) {
			var o = options || {};
			return viewportFor( width, height, o.scale || 1, o.rotation || 0 );
		},
		render: function ( params ) {
			var stopped = false;
			var canvas = params.canvas || ( params.canvasContext && params.canvasContext.canvas );
			var vp = params.viewport;
			var t = params.transform || [ 1, 0, 0, 1, 0, 0 ];
			var pixels = ( vp.rotation === 90 || vp.rotation === 270 ? vp.height : vp.width ) * ( t[ 0 ] || 1 );
			var promise = load( pickSource( image, pixels ) ).then( function ( img ) {
				if ( stopped ) {
					throw cancelled();
				}
				var ctx = canvas.getContext( '2d' );
				ctx.save();
				ctx.setTransform( t[ 0 ], t[ 1 ], t[ 2 ], t[ 3 ], t[ 4 ], t[ 5 ] );
				var w = width * vp.scale;
				var h = height * vp.scale;
				if ( vp.rotation === 90 ) {
					ctx.translate( h, 0 );
				} else if ( vp.rotation === 180 ) {
					ctx.translate( w, h );
				} else if ( vp.rotation === 270 ) {
					ctx.translate( 0, w );
				}
				ctx.rotate( ( vp.rotation * Math.PI ) / 180 );
				ctx.fillStyle = '#ffffff'; // Transparent PNGs sit on a white page, like a PDF.
				ctx.fillRect( 0, 0, w, h );
				ctx.imageSmoothingQuality = 'high';
				ctx.drawImage( img, 0, 0, w, h );
				ctx.restore();
			} );
			return {
				promise: promise,
				cancel: function () {
					stopped = true;
				},
			};
		},
		getTextContent: function () {
			return Promise.resolve( { items: [], styles: {} } );
		},
		getAnnotations: function () {
			return Promise.resolve( [] );
		},
		cleanup: function () {},
	};
}

/**
 * @param {Object[]} images Images in page order.
 * @return {Object} Document with numPages, getPage() and destroy().
 */
export function createImageDocument( images ) {
	var loaded = {};
	var pages = images.map( function ( image, i ) {
		return createPage( image, i + 1, loaded );
	} );
	return {
		flipsetImages: true,
		numPages: pages.length,
		getPage: function ( n ) {
			var page = pages[ n - 1 ];
			return page ? Promise.resolve( page ) : Promise.reject( new Error( 'Invalid page ' + n ) );
		},
		destroy: function () {
			loaded = {};
		},
	};
}

/**
 * The image list printed on the viewer element, or null for a PDF.
 *
 * @param {Element} container Viewer element.
 * @return {Object[]|null}
 */
export function readImages( container ) {
	var raw = container.getAttribute( 'data-images' );
	if ( ! raw ) {
		return null;
	}
	try {
		var list = JSON.parse( raw );
		// Only web addresses and site-relative paths, never data: or javascript: URLs.
		list = Array.isArray( list ) ? list.filter( function ( item ) {
			return !! item && typeof item.src === 'string' && /^(https?:\/\/|\/)/i.test( item.src );
		} ) : [];
		return list.length ? list : null;
	} catch ( err ) {
		return null;
	}
}
