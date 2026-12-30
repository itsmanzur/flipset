/**
 * Viewer: Marks search matches in the text layer.
 */
import { findAll, foldQuery, foldText } from '../search-text.js';

/**
 * Marks search matches in the text layer.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupHighlight( viewer ) {
	var pagesEl = viewer.pagesEl;
	var state = viewer.state;
	viewer.highlightAll = highlightAll;
	viewer.highlightSlot = highlightSlot;
	viewer.pageText = pageText;

	// The match to bring into view once its page has its text: { page, index }, or null.
	viewer.findTarget = null;
	[ 'wheel', 'touchstart', 'pointerdown' ].forEach( function ( type ) {
		pagesEl.addEventListener( type, function () {
			viewer.findTarget = null; // The reader has moved on.
		}, { passive: true } );
	} );

	// A page's text, folded for comparing. PDF.js gives the spaces between words as items of
	// their own and says where a line ends, so pieces of one word join up again.
	function pageText( n ) {
		if ( state.textCache[ n ] !== undefined ) {
			return Promise.resolve( state.textCache[ n ] );
		}
		return state.pdf.getPage( n ).then( function ( page ) {
			return page.getTextContent().then( function ( tc ) {
				var text = foldText( ( tc.items || [] ).map( function ( item ) {
					return ( item.str || '' ) + ( item.hasEOL ? '\n' : '' );
				} ).join( '' ) ).text;
				state.textCache[ n ] = text;
				return text;
			} );
		} );
	}

	function clearMarks( layerEl ) {
		Array.prototype.forEach.call( layerEl.querySelectorAll( 'mark.flipset-hl' ), function ( mark ) {
			var parent = mark.parentNode;
			while ( mark.firstChild ) {
				parent.insertBefore( mark.firstChild, mark );
			}
			parent.removeChild( mark );
			parent.normalize();
		} );
	}

	// The layer's text nodes, with the same line breaks pageText() has.
	function layerText( layerEl ) {
		var nodes = [];
		var text = '';
		var walker = document.createTreeWalker( layerEl, window.NodeFilter.SHOW_TEXT | window.NodeFilter.SHOW_ELEMENT );
		var node;
		while ( ( node = walker.nextNode() ) ) {
			if ( node.nodeType === 3 ) {
				nodes.push( { node: node, start: text.length, end: text.length + node.data.length } );
				text += node.data;
			} else if ( node.nodeName === 'BR' ) {
				text += '\n';
			}
		}
		return { nodes: nodes, text: text };
	}

	function markRange( node, from, to, current ) {
		var range = document.createRange();
		range.setStart( node, from );
		range.setEnd( node, to );
		var mark = document.createElement( 'mark' );
		mark.className = 'flipset-hl' + ( current ? ' is-current' : '' );
		range.surroundContents( mark );
		return mark;
	}

	// Mark every match in one layer; the one numbered `current` stands out. Returns its first mark.
	function markLayer( layerEl, needle, current ) {
		clearMarks( layerEl );
		if ( ! needle ) {
			return null;
		}
		var layer = layerText( layerEl );
		var folded = foldText( layer.text );
		var first = null;
		var pieces = [];
		var n = 0;
		findAll( folded.text, needle ).forEach( function ( at, index ) {
			var start = folded.map[ at ];
			var end = folded.ends[ at + needle.length - 1 ];
			while ( n < layer.nodes.length && layer.nodes[ n ].end <= start ) {
				n++;
			}
			var i;
			for ( i = n; i < layer.nodes.length && layer.nodes[ i ].start < end; i++ ) {
				var item = layer.nodes[ i ];
				var from = Math.max( start, item.start ) - item.start;
				var to = Math.min( end, item.end ) - item.start;
				if ( to > from ) {
					pieces.push( { node: item.node, from: from, to: to, current: index === current } );
				}
			}
		} );
		// Last to first, so the places still to be marked in a text node stay where they are.
		pieces.reverse().forEach( function ( piece ) {
			var mark = markRange( piece.node, piece.from, piece.to, piece.current );
			if ( piece.current ) {
				first = mark;
			}
		} );
		return first;
	}

	// Centre a match in the page area when that scrolls, and bring it on screen.
	function showMark( mark ) {
		var box = pagesEl.getBoundingClientRect();
		var r = mark.getBoundingClientRect();
		if ( r.top < box.top + 8 || r.bottom > box.bottom - 8 ) {
			pagesEl.scrollTop += r.top + r.height / 2 - ( box.top + box.height / 2 );
		}
		if ( r.left < box.left + 8 || r.right > box.right - 8 ) {
			pagesEl.scrollLeft += r.left + r.width / 2 - ( box.left + box.width / 2 );
		}
		mark.scrollIntoView( { block: 'nearest', inline: 'nearest' } );
	}

	function highlightSlot( slot ) {
		if ( ! slot || ! slot.textLayer ) {
			return;
		}
		var hit = state.findHits[ state.findAt ];
		var mark = markLayer( slot.textLayer, foldQuery( state.query ), hit && hit.page === slot.pageNum ? hit.index : -1 );
		if ( mark && viewer.findTarget === hit ) {
			viewer.findTarget = null;
			showMark( mark );
		}
	}

	function highlightAll() {
		viewer.slots.forEach( highlightSlot );
	}
}
