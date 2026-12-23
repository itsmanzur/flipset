/**
 * Small helpers with no React in them.
 */

export function heightToPx( value ) {
	const n = parseInt( value, 10 );
	return isNaN( n ) ? 600 : n;
}

// The core File block holds the address as `href` and the link text as `fileName` (rich text).
export function isPdfFile( attributes ) {
	return !! attributes && /.pdf(?:$|[?#])/i.test( String( attributes.href || '' ) );
}

export function plainText( html ) {
	const holder = document.createElement( 'div' );
	holder.innerHTML = html || '';
	return ( holder.textContent || '' ).trim();
}

export function fileName( url ) {
	try {
		return decodeURIComponent( String( url || '' ).split( /[?#]/ )[ 0 ].split( '/' ).pop() || '' );
	} catch ( e ) {
		return String( url || '' ).split( /[?#]/ )[ 0 ].split( '/' ).pop() || '';
	}
}

// A File block's link text is usually just the file name: only keep it as a caption when it says more.
export function captionFrom( attributes ) {
	const text = plainText( attributes.fileName );
	const base = fileName( attributes.href ).replace( /.pdf$/i, '' );
	return text.replace( /.pdf$/i, '' ).toLowerCase() === base.toLowerCase() ? '' : text;
}

export function parseLimit( value ) {
	const text = String( value || '' ).trim();
	const n = parseFloat( text );
	if ( ! n || n <= 0 ) {
		return 0;
	}
	if ( /vh$/i.test( text ) ) {
		return ( window.innerHeight * n ) / 100;
	}
	return /px$|^[\d.]+$/i.test( text ) ? n : 0;
}

// Only a plain CSS length is applied to the preview; anything else keeps the full width.
export function cssWidth( value ) {
	const text = String( value || '' ).trim();
	if ( /^\d+(\.\d+)?$/.test( text ) ) {
		return text + 'px';
	}
	return /^\d+(\.\d+)?(px|%|em|rem|vw)$/i.test( text ) ? text : '100%';
}

// White or dark text, whichever reads better on the accent colour.
export function textOn( hex ) {
	const match = String( hex ).match( /^#([0-9a-f]{3}|[0-9a-f]{6})$/i );
	if ( ! match ) {
		return '#fff';
	}
	const digits = 3 === match[ 1 ].length ? match[ 1 ].replace( /./g, '$&$&' ) : match[ 1 ];
	const light = [ 0, 2, 4 ].reduce( ( sum, at, index ) => sum + ( parseInt( digits.substr( at, 2 ), 16 ) / 255 ) * [ 0.299, 0.587, 0.114 ][ index ], 0 );
	return light > 0.62 ? '#1d2327' : '#fff';
}
