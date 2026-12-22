/**
 * Viewer: Page outline and progress bar shown while the file arrives.
 */
/**
 * Page outline and progress bar shown while the file arrives.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupLoader( viewer ) {
	var container = viewer.container;
	var i18n = viewer.i18n;
	var status = viewer.status;
	viewer.hideLoader = hideLoader;
	viewer.setProgress = setProgress;
	viewer.showLoader = showLoader;

	// While the file arrives: the outline of a page and a progress bar. The status element above
	// stays the one thing a screen reader is told; the loader is what everyone else looks at.
	viewer.loader = null;

	function buildLoader() {
		var wrap = document.createElement( 'div' );
		wrap.className = 'flipset-loader';
		var sheet = document.createElement( 'div' );
		sheet.className = 'flipset-skeleton';
		sheet.setAttribute( 'aria-hidden', 'true' );
		[ 'is-title', '', '', 'is-block', '', 'is-short' ].forEach( function ( kind ) {
			var line = document.createElement( 'span' );
			line.className = 'flipset-skeleton-line' + ( kind ? ' ' + kind : '' );
			sheet.appendChild( line );
		} );
		var bar = document.createElement( 'div' );
		bar.className = 'flipset-progress';
		bar.setAttribute( 'role', 'progressbar' );
		bar.setAttribute( 'aria-label', i18n.loading || 'Loading document…' );
		bar.setAttribute( 'aria-valuemin', '0' );
		bar.setAttribute( 'aria-valuemax', '100' );
		var fill = document.createElement( 'span' );
		fill.className = 'flipset-progress-fill';
		bar.appendChild( fill );
		var text = document.createElement( 'div' );
		text.className = 'flipset-progress-text';
		text.setAttribute( 'aria-hidden', 'true' );
		wrap.appendChild( sheet );
		wrap.appendChild( bar );
		wrap.appendChild( text );
		return { wrap: wrap, bar: bar, fill: fill, text: text, percent: 0 };
	}

	function showLoader() {
		if ( ! viewer.loader ) {
			viewer.loader = buildLoader();
		}
		viewer.loader.percent = 0;
		viewer.loader.bar.classList.add( 'is-indeterminate' );
		viewer.loader.bar.removeAttribute( 'aria-valuenow' );
		viewer.loader.fill.style.width = '';
		viewer.loader.text.textContent = i18n.loading || 'Loading document…';
		viewer.loader.wrap.hidden = false;
		container.appendChild( viewer.loader.wrap );
		status.classList.add( 'is-quiet' );
		status.hidden = false;
	}

	function hideLoader() {
		status.classList.remove( 'is-quiet' );
		if ( viewer.loader && viewer.loader.wrap.parentNode ) {
			viewer.loader.wrap.parentNode.removeChild( viewer.loader.wrap );
		}
	}

	function formatBytes( bytes ) {
		var mb = bytes >= 1048576;
		var value = bytes / ( mb ? 1048576 : 1024 );
		return value.toLocaleString( undefined, { maximumFractionDigits: mb ? 1 : 0 } ) + ( mb ? ' MB' : ' KB' );
	}

	// What PDF.js reports: bytes so far and, when the server says, the size of the file.
	function setProgress( loaded, total ) {
		if ( ! viewer.loader || ! viewer.loader.wrap.parentNode || ! ( loaded > 0 ) ) {
			return;
		}
		if ( ! ( total > 0 ) ) {
			viewer.loader.text.textContent = formatBytes( loaded );
			return;
		}
		// Range requests can report out of order: the bar never goes backwards.
		viewer.loader.percent = Math.max( viewer.loader.percent, Math.min( 99, Math.round( ( loaded / total ) * 100 ) ) );
		viewer.loader.bar.classList.remove( 'is-indeterminate' );
		viewer.loader.bar.setAttribute( 'aria-valuenow', String( viewer.loader.percent ) );
		viewer.loader.fill.style.width = viewer.loader.percent + '%';
		var label = ( i18n.loadingPct || 'Loading %s…' ).replace( '%s', viewer.loader.percent + '%' );
		var amounts = ( i18n.loadedOf || '%1$s of %2$s' ).replace( '%1$s', formatBytes( Math.min( loaded, total ) ) ).replace( '%2$s', formatBytes( total ) );
		viewer.loader.text.textContent = label + ' · ' + amounts;
	}
}
