/**
 * Flipset front-end viewer.
 *
 * Canvas + text layer + annotation layer, with page / scroll / spread
 * layouts. Kept dependency-free so visitors only download this plus the
 * bundled pdf.min.js.
 *
 * Built into assets/js/flipset-viewer.js by npm run build (bin/build-assets.js).
 */
import { clearChildren } from './utils.js';
import { bindViewer } from './bind-viewer.js';

var viewerObserver = null;

function init() {
	var containers = Array.prototype.slice.call(
		document.querySelectorAll( '.flipset-viewer[data-file]:not([data-flipset-defer]):not([data-flipset-bound])' )
	);
	if ( ! containers.length ) {
		return;
	}

	if ( typeof window.IntersectionObserver === 'function' ) {
		if ( ! viewerObserver ) {
			viewerObserver = new window.IntersectionObserver(
				function ( entries ) {
					entries.forEach( function ( entry ) {
						if ( entry.isIntersecting ) {
							viewerObserver.unobserve( entry.target );
							var container = entry.target;
							var toolbar = container.id
								? document.querySelector( '.flipset-toolbar[data-target="' + container.id + '"]' )
								: null;
							bindViewer( container, toolbar );
						}
					} );
				},
				{ rootMargin: '300px 0px', threshold: 0.01 }
			);
		}
		containers.forEach( function ( container ) {
			viewerObserver.observe( container );
		} );
	} else {
		containers.forEach( function ( container ) {
			var toolbar = container.id
				? document.querySelector( '.flipset-toolbar[data-target="' + container.id + '"]' )
				: null;
			bindViewer( container, toolbar );
		} );
	}
}

window.FlipsetViewer = {
	bind: function ( container ) {
		if ( ! container ) {
			return;
		}
		if ( viewerObserver ) {
			try {
				viewerObserver.unobserve( container );
			} catch ( err ) {
				// Ignore observer error.
			}
		}
		var toolbar = container.id
			? document.querySelector( '.flipset-toolbar[data-target="' + container.id + '"]' )
			: null;
		bindViewer( container, toolbar );
	},
	setViewMode: function ( container, mode ) {
		if ( container && container._flipsetInstance && container._flipsetInstance.setViewMode ) {
			container._flipsetInstance.setViewMode( mode );
		} else if ( container ) {
			container.setAttribute( 'data-view', mode );
			this.rebind( container );
		}
	},
	rebind: function ( container ) {
		if ( container ) {
			if ( container._flipsetInstance && container._flipsetInstance.destroy ) {
				container._flipsetInstance.destroy();
			} else {
				container.removeAttribute( 'data-flipset-bound' );
				clearChildren( container );
			}
			this.bind( container );
		}
	}
};

/**
 * The viewer at, inside or around an element.
 *
 * @param {Element|string} target Element, element id or CSS selector.
 * @return {Element|null} The .flipset-viewer element.
 */
function findViewer( target ) {
	var el = target;
	if ( typeof target === 'string' ) {
		try {
			el = document.getElementById( target ) || document.querySelector( target );
		} catch ( err ) {
			return null;
		}
	}
	if ( ! el || ! el.querySelector ) {
		return null;
	}
	if ( el.classList.contains( 'flipset-viewer' ) ) {
		return el;
	}
	return el.querySelector( '.flipset-viewer[data-file]' ) || el.closest( '.flipset-viewer' );
}

window.Flipset = window.Flipset || {};

/**
 * A handle on one viewer: Flipset.get( el ).goTo( 5 ). A viewer that is still waiting to be
 * scrolled into view is started. Documented in docs/JS-API.md.
 *
 * @param {Element|string} target Element, element id or CSS selector.
 * @return {Object|null} The handle, or null when there is no Flipset viewer there.
 */
window.Flipset.get = function ( target ) {
	var container = findViewer( target );
	if ( ! container || ! container.getAttribute( 'data-file' ) ) {
		return null;
	}
	// A deferred viewer belongs to a lightbox that has not been opened; there is nothing to size it by yet.
	if ( ! container._flipsetInstance && ! container.hasAttribute( 'data-flipset-defer' ) ) {
		window.FlipsetViewer.bind( container );
	}
	if ( ! container._flipsetInstance ) {
		return null;
	}
	// loading="lazy" keeps the file back until the viewer is near the screen; asking for it loads it.
	var lazyButton = container.querySelector( '.flipset-lazy-btn' );
	if ( lazyButton ) {
		lazyButton.click();
	}
	var api =container._flipsetInstance.api;
	var handle = { element: container };
	Object.keys( api ).forEach( function ( name ) {
		handle[ name ] = api[ name ];
	} );
	return handle;
};

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', init );
} else {
	init();
}
