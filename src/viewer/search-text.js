/**
 * Comparing text the way a reader expects: case, accents, ligatures, curly quotes and line
 * breaks make no difference.
 */

// Accents on Latin, Greek and Cyrillic letters. Vowel signs of other scripts are left alone:
// there they are letters, not decoration.
var ACCENTS = /[\u0300-\u036f]/g;
var HANGUL = /[\u1100-\u11ff\uac00-\ud7af]/;

function foldChar( ch ) {
	if ( ch === '\u00ad' || ch === '\u200b' ) {
		return ''; // Soft hyphen and zero-width space.
	}
	if ( /\s/.test( ch ) ) {
		return ' ';
	}
	if ( ch === '\u2018' || ch === '\u2019' ) {
		return '\'';
	}
	if ( ch === '\u201c' || ch === '\u201d' ) {
		return '"';
	}
	// Taken apart, one Korean syllable would match the start of another.
	var plain = HANGUL.test( ch ) ? ch : ch.normalize( 'NFKD' ).replace( ACCENTS, '' );
	return plain.toLowerCase().replace( ACCENTS, '' ).replace( /\s+/g, ' ' );
}

/**
 * Text ready to compare, and where each of its characters came from.
 *
 * @param {string} text Any text.
 * @return {{text: string, map: number[], ends: number[]}} The folded text; map and ends give, for
 *         each folded character, where the original character starts and ends.
 */
export function foldText( text ) {
	var out = '';
	var map = [];
	var ends = [];
	var at = 0;
	Array.from( String( text || '' ) ).forEach( function ( ch ) {
		var folded = foldChar( ch );
		var i;
		if ( ! folded && ch !== '\u00ad' && ch !== '\u200b' && ends.length && ends[ ends.length - 1 ] === at ) {
			ends[ ends.length - 1 ] = at + ch.length; // A loose accent belongs to the letter before it.
		}
		for ( i = 0; i < folded.length; i++ ) {
			if ( folded[ i ] === ' ' && ( ! out || out[ out.length - 1 ] === ' ' ) ) {
				continue;
			}
			out += folded[ i ];
			map.push( at );
			ends.push( at + ch.length );
		}
		at += ch.length;
	} );
	return { text: out, map: map, ends: ends };
}

/**
 * What to look for, folded.
 *
 * @param {string} query What the reader typed.
 * @return {string} Folded query, or an empty string.
 */
export function foldQuery( query ) {
	return foldText( query ).text.trim();
}

/**
 * Where a folded query starts in folded text. Matches do not overlap.
 *
 * @param {string} text   Folded text.
 * @param {string} needle Folded query.
 * @return {number[]} Positions in the folded text.
 */
export function findAll( text, needle ) {
	var found = [];
	var at = needle ? text.indexOf( needle ) : -1;
	while ( at !== -1 ) {
		found.push( at );
		at = text.indexOf( needle, at + needle.length );
	}
	return found;
}
