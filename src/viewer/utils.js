/**
 * Small DOM and maths helpers.
 */
import { pdfjs } from './pdfjs.js';

export function $( sel, root ) {
	return ( root || document ).querySelector( sel );
}

/**
 * Phones and tablets, which have far less memory for canvases than a desktop.
 * iPadOS reports itself as a Mac, so a Mac with a touch screen counts too.
 *
 * @return {boolean} Whether to use the smaller canvas budget.
 */
export function isLowMemoryDevice() {
	var nav = window.navigator || {};
	var ua = nav.userAgent || '';
	return /Android|iPhone|iPad|iPod/i.test( ua ) || ( /Macintosh/.test( ua ) && nav.maxTouchPoints > 1 );
}

export function $$( sel, root ) {
	return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
}

export function clamp( n, min, max ) {
	return Math.min( max, Math.max( min, n ) );
}

export function passwordReasonIncorrect() {
	var responses = pdfjs.PasswordResponses;
	return ( responses && responses.INCORRECT_PASSWORD ) || 2;
}

export function touchDistance( a, b ) {
	var dx = a.clientX - b.clientX;
	var dy = a.clientY - b.clientY;
	return Math.sqrt( dx * dx + dy * dy );
}

export function countNeedle( text, needle ) {
	if ( ! needle ) {
		return 0;
	}
	var hay = ( text || '' ).toLowerCase();
	var n = needle.toLowerCase();
	var count = 0;
	var from = 0;
	var at;
	while ( ( at = hay.indexOf( n, from ) ) !== -1 ) {
		count += 1;
		from = at + n.length;
	}
	return count;
}

export function clearChildren( el ) {
	if ( ! el ) {
		return;
	}
	if ( typeof el.replaceChildren === 'function' ) {
		el.replaceChildren();
	} else {
		while ( el.firstChild ) {
			el.removeChild( el.firstChild );
		}
	}
}

export function setChildren( el, child ) {
	if ( ! el ) {
		return;
	}
	clearChildren( el );
	if ( child ) {
		el.appendChild( child );
	}
}
