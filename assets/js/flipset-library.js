/**
 * Flipset document library: expand a grid card in place and lazy-bind
 * the existing Flipset viewer (window.FlipsetViewer.bind).
 *
 * Keyboard / screen reader behaviour:
 * - Opening a card moves focus into the viewer; closing it (the card again, or Esc inside the
 *   viewer) puts focus back on the card that opened it.
 * - After an in-place search or page change the focus lands on something that still exists
 *   (the search field / the first card) instead of falling back to <body>. After a sort change it
 *   stays on the sort menu, which is re-created together with the rest of the controls.
 * - A library with a sort menu also has a polite live region. Every in-place update puts the
 *   summary the server wrote ("12 documents found. Sorted by Newest.") into it.
 *
 * Grid / list switch: the visitor's choice is kept in localStorage (inside try/catch, so the
 * library works the same without it) and shown by the wrapper class `is-layout-list`.
 */
( function () {
	'use strict';

	var LAYOUT_KEY = 'flipset-library-layout';

	function $( sel, root ) {
		return ( root || document ).querySelector( sel );
	}

	function readLayout() {
		try {
			var value = window.localStorage.getItem( LAYOUT_KEY );
			return 'list' === value || 'grid' === value ? value : '';
		} catch ( e ) {
			return '';
		}
	}

	function writeLayout( value ) {
		try {
			window.localStorage.setItem( LAYOUT_KEY, value );
		} catch ( e ) {
			// Storage is blocked: the choice is simply not remembered.
		}
	}

	// Mirror the wrapper's layout class onto the switch buttons (they are re-created on every in-place update).
	function syncLayoutButtons( library ) {
		var layout = library.classList.contains( 'is-layout-list' ) ? 'list' : 'grid';
		Array.prototype.forEach.call( library.querySelectorAll( '.flipset-library-layout-btn' ), function ( button ) {
			button.setAttribute( 'aria-pressed', button.getAttribute( 'data-layout' ) === layout ? 'true' : 'false' );
		} );
	}

	function applyLayout( library, layout ) {
		library.classList.toggle( 'is-layout-list', 'list' === layout );
		syncLayoutButtons( library );
	}

	// Libraries that show the switch start from the visitor's saved choice, if there is one.
	function applyStoredLayout( library ) {
		var stored = $( '.flipset-library-layout', library ) ? readLayout() : '';
		if ( stored ) {
			applyLayout( library, stored );
		}
	}

	function closeItem( item, restoreFocus ) {
		var card = $( '.flipset-library-card', item );
		var embed = $( '.flipset-library-embed', item );
		item.classList.remove( 'is-open' );
		if ( card ) {
			card.setAttribute( 'aria-expanded', 'false' );
		}
		if ( embed ) {
			embed.hidden = true;
		}
		if ( restoreFocus && card ) {
			card.focus();
		}
	}

	/**
	 * Put a closed viewer's markup into the page. A gallery prints the parts its viewers share
	 * once, in a data element; see includes/class-flipset-compact.php.
	 */
	function unpack( embed, source ) {
		var data = embed && ! embed._flipsetUnpacked && $( 'script.flipset-compact', source );
		if ( ! data ) {
			return;
		}
		if ( ! data._flipsetData ) {
			data._flipsetData = JSON.parse( data.textContent );
		}
		var entry = data._flipsetData.items[ embed._flipsetKey || embed.id ];
		if ( ! entry ) {
			return;
		}
		embed._flipsetUnpacked = true;
		embed.innerHTML = data._flipsetData.templates[ entry[ 0 ] ]
			.map( function ( piece, index ) {
				return entry[ 2 ][ index ] === undefined ? piece : entry[ 2 ][ index ];
			} )
			.join( '' )
			.split( 'flipset-viewer-{n}' )
			.join( 'flipset-viewer-' + entry[ 1 ] );
		if ( embed._flipsetSuffix ) {
			renameIds( embed, embed._flipsetSuffix );
		}
		announce( embed );
	}

	// Tell other scripts that viewer markup arrived after the page loaded.
	function announce( element ) {
		element.dispatchEvent( new window.CustomEvent( 'flipset:inserted', { bubbles: true } ) );
	}

	// Opened from a search: go to the first place the searched words are in the document. Only the
	// first time, so a reader who comes back finds the page they left.
	function showSearched( card, viewer ) {
		var words = card ? card.getAttribute( 'data-find' ) : '';
		var book = words && window.Flipset && window.Flipset.get ? window.Flipset.get( viewer ) : null;
		if ( ! book || ! book.find ) {
			return;
		}
		card.removeAttribute( 'data-find' );
		book.find( words );
	}

	function openItem( item ) {
		unpack( $( '.flipset-library-embed', item ), item._flipsetSource || item.closest( '.flipset-library' ) );
		var card = $( '.flipset-library-card', item );
		var embed = $( '.flipset-library-embed', item );
		var viewer = embed ? $( '.flipset-viewer', embed ) : null;

		item.classList.add( 'is-open' );
		if ( card ) {
			card.setAttribute( 'aria-expanded', 'true' );
		}
		if ( embed ) {
			embed.hidden = false;
		}

		if ( viewer && window.FlipsetViewer && typeof window.FlipsetViewer.bind === 'function' ) {
			viewer.removeAttribute( 'data-flipset-defer' );
			window.FlipsetViewer.bind( viewer );
			showSearched( card, viewer );
		}

		// The viewer root is focusable (tabindex 0): it takes the arrow/PageUp/Esc keys.
		if ( viewer ) {
			try {
				viewer.focus( { preventScroll: true } );
			} catch ( e ) {
				viewer.focus();
			}
		}
		if ( embed && typeof embed.scrollIntoView === 'function' ) {
			var rect = embed.getBoundingClientRect();
			if ( rect.top < 0 || rect.bottom > ( window.innerHeight || document.documentElement.clientHeight ) ) {
				embed.scrollIntoView( { block: 'nearest' } );
			}
		}
	}

	function onCardClick( event ) {
		var card = event.currentTarget;
		var item = card.closest( '.flipset-library-item' );
		var library = card.closest( '.flipset-library' );
		if ( ! item || ! library ) {
			return;
		}

		var willOpen = ! item.classList.contains( 'is-open' );
		Array.prototype.forEach.call( library.querySelectorAll( '.flipset-library-item.is-open' ), function ( open ) {
			if ( open !== item ) {
				closeItem( open, false );
			}
		} );

		if ( willOpen ) {
			openItem( item );
		} else {
			closeItem( item, false );
		}
	}

	// Esc anywhere inside an open viewer closes it, unless the viewer used the key itself
	// (closing its find box, a dialog or presentation mode calls preventDefault()).
	function onKeydown( event ) {
		if ( event.key !== 'Escape' || event.defaultPrevented ) {
			return;
		}
		if ( document.fullscreenElement || document.webkitFullscreenElement ) {
			return;
		}
		var item = event.target && event.target.closest ? event.target.closest( '.flipset-library-item.is-open' ) : null;
		if ( ! item || ! $( '.flipset-library-embed', item ) || ! $( '.flipset-library-embed', item ).contains( event.target ) ) {
			return;
		}
		if ( $( '.flipset-wrap .is-present-show', item ) || $( '.flipset-shell.is-present-show', item ) ) {
			return;
		}
		event.preventDefault();
		closeItem( item, true );
	}

	// focus: 'search' (a search was submitted), 'sort' (the sort menu was used), 'filter' (a
	// category was picked) or false (paging).
	function focusAfterLoad( library, focus ) {
		var target = null;
		if ( 'filter' === focus ) {
			target = $( '.flipset-library-chip[aria-current]', library );
		} else if ( 'sort' === focus ) {
			target = $( '.flipset-library-sort-select', library );
		} else if ( focus ) {
			target = $( '.flipset-library-search input[type="search"]', library );
		}
		if ( target ) {
			target.focus();
			if ( 'search' === target.type && typeof target.setSelectionRange === 'function' && target.value ) {
				var end = target.value.length;
				target.setSelectionRange( end, end );
			}
			return;
		}
		target = $( '.flipset-library-card', library ) || $( '.flipset-library-empty', library );
		if ( target ) {
			if ( ! target.matches( 'button, a' ) ) {
				target.setAttribute( 'tabindex', '-1' );
			}
			target.focus();
		}
		var rect = library.getBoundingClientRect();
		if ( rect.top < 0 && typeof library.scrollIntoView === 'function' ) {
			library.scrollIntoView( { block: 'start' } );
		}
	}

	// Swap in the freshly fetched markup. Screen readers only announce a live region that already
	// existed, so that one element is kept and only its text is replaced.
	function replaceContent( library, fresh ) {
		var status = null;
		Array.prototype.forEach.call( library.children, function ( child ) {
			if ( child.classList.contains( 'flipset-library-status' ) ) {
				status = child;
			}
		} );

		if ( ! status ) {
			library.innerHTML = fresh.innerHTML;
			return;
		}

		var message = '';
		var nodes = document.createDocumentFragment();
		Array.prototype.forEach.call( fresh.children, function ( child ) {
			if ( child.classList.contains( 'flipset-library-status' ) ) {
				message = child.getAttribute( 'data-status' ) || '';
			} else {
				nodes.appendChild( document.importNode( child, true ) );
			}
		} );

		Array.prototype.slice.call( library.children ).forEach( function ( child ) {
			if ( child !== status ) {
				library.removeChild( child );
			}
		} );
		library.appendChild( nodes );

		status.textContent = '';
		window.setTimeout( function () {
			status.textContent = message;
		}, 60 );
	}

	// Where the page is now, ignoring the #hash, so that going back can be told from a hash change.
	function currentAddress() {
		return window.location.pathname + window.location.search;
	}
	var address = currentAddress();
	var pushed = false;

	function fetchDocument( url ) {
		return window
			.fetch( url, {
				headers: { 'X-Requested-With': 'XMLHttpRequest' },
			} )
			.then( function ( res ) {
				return res.text();
			} )
			.then( function ( html ) {
				return new window.DOMParser().parseFromString( html, 'text/html' );
			} );
	}

	// Documents of another page are numbered from 1 again, so their ids would repeat ours.
	function renameIds( node, suffix ) {
		var renamed = {};
		Array.prototype.forEach.call( node.querySelectorAll( '[id]' ), function ( el ) {
			renamed[ el.id ] = el.id + suffix;
			el.id = renamed[ el.id ];
		} );
		[ 'aria-controls', 'aria-labelledby', 'aria-describedby', 'aria-owns', 'for', 'href', 'data-target' ].forEach( function ( name ) {
			Array.prototype.forEach.call( node.querySelectorAll( '[' + name + ']' ), function ( el ) {
				var value = el.getAttribute( name );
				if ( 'href' === name ) {
					if ( '#' === value.charAt( 0 ) && renamed[ value.slice( 1 ) ] ) {
						el.setAttribute( name, '#' + renamed[ value.slice( 1 ) ] );
					}
					return;
				}
				el.setAttribute( name, value.split( ' ' ).map( function ( id ) {
					return renamed[ id ] || id;
				} ).join( ' ' ) );
			} );
		} );
	}

	var batch = 0;

	// "Load more": add the next page's documents below the ones already there. The address stays,
	// so Back leaves the page as it did before the button was pressed.
	function loadMore( library, link ) {
		if ( link.getAttribute( 'aria-disabled' ) ) {
			return;
		}
		link.setAttribute( 'aria-disabled', 'true' );
		library.setAttribute( 'aria-busy', 'true' );
		fetchDocument( link.href )
			.then( function ( doc ) {
				var fresh = doc.getElementById( library.id );
				var grid = $( '.flipset-library-grid', library );
				var items = fresh ? fresh.querySelectorAll( '.flipset-library-item' ) : [];
				var oldMore = $( '.flipset-library-more', library );
				if ( ! grid || ! items.length || ! oldMore ) {
					window.location.href = link.href;
					return;
				}

				var first = null;
				batch += 1;
				Array.prototype.forEach.call( items, function ( item ) {
					var node = document.importNode( item, true );
					var embed = $( '.flipset-library-embed', node );
					if ( embed ) {
						embed._flipsetKey = embed.id;
						embed._flipsetSuffix = '-more' + batch;
						node._flipsetSource = fresh;
					}
					renameIds( node, '-more' + batch );
					grid.appendChild( node );
					announce( node );
					var card = $( '.flipset-library-card', node );
					if ( card ) {
						card.addEventListener( 'click', onCardClick );
						first = first || card;
					}
				} );

				var message = '';
				var freshMore = $( '.flipset-library-more', fresh );
				if ( freshMore ) {
					message = freshMore.getAttribute( 'data-loaded' ) || '';
					var more = document.importNode( freshMore, true );
					oldMore.parentNode.replaceChild( more, oldMore );
					bindMore( library );
				} else {
					oldMore.parentNode.removeChild( oldMore );
				}

				// Keyboard and screen reader users carry on from the first new document.
				if ( first ) {
					first.focus();
				}
				var status = $( '.flipset-library-status', library );
				if ( status ) {
					status.textContent = message;
				}
				library.removeAttribute( 'aria-busy' );
			} )
			.catch( function () {
				window.location.href = link.href;
			} );
	}

	function bindMore( library ) {
		var link = $( '.flipset-library-more-btn', library );
		if ( ! link ) {
			return;
		}
		link.addEventListener( 'click', function ( e ) {
			if ( e.ctrlKey || e.metaKey || e.shiftKey ) {
				return;
			}
			e.preventDefault();
			loadMore( library, link );
		} );
	}

	// restoring: the visitor went back or forward, so the address is right already and focus stays.
	function fetchLibrary( library, targetUrl, focus, restoring ) {
		library.classList.add( 'is-loading' );
		library.setAttribute( 'aria-busy', 'true' );
		fetchDocument( targetUrl )
			.then( function ( doc ) {
				var id = library.id;
				var newLibrary = id ? doc.getElementById( id ) : doc.querySelector( '.flipset-library' );
				if ( newLibrary ) {
					replaceContent( library, newLibrary );
					bindLibrary( library );
					announce( library );
					if ( ! restoring ) {
						focusAfterLoad( library, focus );
						if ( window.history && window.history.pushState ) {
							window.history.pushState( null, '', targetUrl );
							address = currentAddress();
							pushed = true;
						}
					}
				} else {
					window.location.href = targetUrl;
				}
			} )
			.catch( function () {
				window.location.href = targetUrl;
			} )
			.finally( function () {
				library.classList.remove( 'is-loading' );
				library.removeAttribute( 'aria-busy' );
			} );
	}

	// Load the result of the search / sort form in place. A new search or sort order starts on page 1.
	function submitForm( library, form, focus ) {
		var formData = new window.FormData( form );
		var url = new URL( window.location.href );
		if ( /^flipset-library-\d+$/.test( library.id ) ) {
			url.searchParams.delete( 'flipset_page_' + library.id.replace( 'flipset-library-', '' ) );
		}
		formData.forEach( function ( val, key ) {
			if ( val ) {
				url.searchParams.set( key, val );
			} else {
				url.searchParams.delete( key );
			}
		} );
		fetchLibrary( library, url.toString(), focus );
	}

	function bindLibrary( library ) {
		if ( ! library ) {
			return;
		}

		if ( ! library._flipsetKeys ) {
			library._flipsetKeys = true;
			library.addEventListener( 'keydown', onKeydown );
		}

		Array.prototype.forEach.call( library.querySelectorAll( '.flipset-library-card' ), function ( card ) {
			card.removeEventListener( 'click', onCardClick );
			card.addEventListener( 'click', onCardClick );
		} );

		Array.prototype.forEach.call( library.querySelectorAll( '.flipset-library-pager a' ), function ( link ) {
			link.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				fetchLibrary( library, link.href, false );
			} );
		} );

		Array.prototype.forEach.call( library.querySelectorAll( '.flipset-library-chip' ), function ( chip ) {
			chip.addEventListener( 'click', function ( e ) {
				// Let a modified click open the filtered page in a new tab.
				if ( e.ctrlKey || e.metaKey || e.shiftKey ) {
					return;
				}
				e.preventDefault();
				fetchLibrary( library, chip.href, 'filter' );
			} );
		} );

		bindMore( library );

		// Search form (search on) or the sort-only form (search off): both submit the same way.
		var form = library.querySelector( '.flipset-library-search, .flipset-library-sort' );
		if ( form ) {
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				submitForm( library, form, 'search' );
			} );
		}

		// Sort menu: changing it re-sorts in place, keeping the search term and starting on page 1.
		var sort = library.querySelector( '.flipset-library-sort-select' );
		if ( sort && sort.form ) {
			sort.addEventListener( 'change', function () {
				submitForm( library, sort.form, 'sort' );
			} );
		}

		// Grid / list switch.
		Array.prototype.forEach.call( library.querySelectorAll( '.flipset-library-layout-btn' ), function ( button ) {
			button.addEventListener( 'click', function () {
				var layout = 'list' === button.getAttribute( 'data-layout' ) ? 'list' : 'grid';
				applyLayout( library, layout );
				writeLayout( layout );
			} );
		} );
		syncLayoutButtons( library );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.flipset-library' ), bindLibrary );
	}

	// Paging, searching and filtering change the address without reloading, so Back and Forward
	// have to bring the matching documents with them.
	window.addEventListener( 'popstate', function () {
		if ( ! pushed || currentAddress() === address ) {
			return;
		}
		address = currentAddress();
		Array.prototype.forEach.call( document.querySelectorAll( '.flipset-library' ), function ( library ) {
			fetchLibrary( library, window.location.href, false, true );
		} );
	} );

	window.FlipsetLibrary = { init: init, bind: bindLibrary };

	// The script is printed after the markup, so the saved layout can be applied right away,
	// before first paint, instead of waiting for DOMContentLoaded (no visible jump to list view).
	Array.prototype.forEach.call( document.querySelectorAll( '.flipset-library' ), applyStoredLayout );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
