/**
 * Selectable text over a rendered page.
 */
import { pdfjs } from './pdfjs.js';
import { clearChildren } from './utils.js';

export function renderTextLayer( page, viewport, layerEl ) {
	clearChildren( layerEl );
	layerEl.style.setProperty( '--scale-factor', String( viewport.scale ) );
	// PDF.js 6 sizes the words with this one (see .flipset-text-layer in flipset-viewer.css).
	layerEl.style.setProperty( '--total-scale-factor', String( viewport.scale ) );
	layerEl.style.width = viewport.width + 'px';
	layerEl.style.height = viewport.height + 'px';

	// PDF.js's own trick: an unselectable block after the text. While a selection is being
	// dragged it covers the whole layer, so the pointer over empty space ends the selection at
	// the end of this page's text instead of jumping back to its start.
	var addEnd = function () {
		var end = document.createElement( 'div' );
		end.className = 'endOfContent';
		layerEl.appendChild( end );
	};

	if ( ! pdfjs || page.flipsetImage ) {
		return Promise.resolve(); // Pictures have no text to select.
	}

	if ( typeof pdfjs.TextLayer === 'function' && page.streamTextContent ) {
		var layer = new pdfjs.TextLayer( {
			textContentSource: page.streamTextContent(),
			container: layerEl,
			viewport: viewport,
		} );
		return Promise.resolve( layer.render() ).then( addEnd ).catch( function () {
			return undefined;
		} );
	}

	if ( typeof pdfjs.renderTextLayer !== 'function' ) {
		return Promise.resolve();
	}

	return page.getTextContent().then( function ( textContent ) {
		var task = pdfjs.renderTextLayer( {
			textContent: textContent,
			textContentSource: textContent,
			container: layerEl,
			viewport: viewport,
		} );
		return Promise.resolve( task && task.promise ? task.promise : task ).then( addEnd );
	} ).catch( function () {
		return undefined;
	} );
}
