/**
 * Viewer: Marks search matches in the text layer.
 */
/**
 * Marks search matches in the text layer.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupHighlight( viewer ) {
	var state = viewer.state;
	viewer.highlightAll = highlightAll;
	viewer.highlightQuery = highlightQuery;
	viewer.pageText = pageText;

	function pageText( n ) {
		if ( state.textCache[ n ] ) {
			return Promise.resolve( state.textCache[ n ] );
		}
		return state.pdf.getPage( n ).then( function ( page ) {
			return page.getTextContent().then( function ( tc ) {
				var text = ( tc.items || [] )
					.map( function ( item ) {
						return item.str || '';
					} )
					.join( ' ' );
				state.textCache[ n ] = text;
				return text;
			} );
		} );
	}

	function highlightQuery( query, layerEl ) {
		if ( ! layerEl ) {
			return false;
		}
		var spans = layerEl.querySelectorAll( 'span' );
		var q = ( query || '' ).toLowerCase();
		var first = null;
		for ( var i = 0; i < spans.length; i++ ) {
			var hit = q && spans[ i ].textContent.toLowerCase().indexOf( q ) !== -1;
			spans[ i ].classList.toggle( 'flipset-hl', !! hit );
			if ( hit && ! first ) {
				first = spans[ i ];
			}
		}
		if ( first && first.scrollIntoView ) {
			first.scrollIntoView( { block: 'center', inline: 'nearest' } );
		}
		return !! first;
	}

	function highlightAll( query ) {
		var q = query == null ? state.query : query;
		var any = false;
		viewer.slots.forEach( function ( slot ) {
			if ( highlightQuery( q, slot.textLayer ) ) {
				any = true;
			}
		} );
		return any;
	}
}
