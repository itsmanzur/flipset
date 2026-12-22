/**
 * Viewer: Text view: the document as plain, reflowing text with its headings and lists.
 */
import { clearChildren } from '../utils.js';

/**
 * Text view: the document as plain, reflowing text with its headings and lists.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupTextview( viewer ) {
	var container = viewer.container;
	var dispatchEvent = viewer.dispatchEvent;
	var followLink = viewer.followLink;
	var i18n = viewer.i18n;
	var labelFor = viewer.labelFor;
	var state = viewer.state;
	var textPanel = viewer.textPanel;
	var textViewBtn = viewer.textViewBtn;
	var viewMode = viewer.viewMode;
	viewer.renderTextView = renderTextView;
	viewer.setTextView = setTextView;

	// PDF structure types to HTML. Page names are h2, so the PDF's own headings start at h3.
	var TEXT_TAGS = {
		P: 'p',
		H: 'h3',
		H1: 'h3',
		H2: 'h4',
		H3: 'h5',
		H4: 'h6',
		H5: 'h6',
		H6: 'h6',
		L: 'ul',
		LI: 'li',
		TOC: 'ul',
		TOCI: 'li',
		Table: 'table',
		THead: 'thead',
		TBody: 'tbody',
		TFoot: 'tfoot',
		TR: 'tr',
		TH: 'th',
		TD: 'td',
		BlockQuote: 'blockquote',
		Quote: 'q',
		Code: 'code',
		Caption: 'p',
		Note: 'p',
		Em: 'em',
		Strong: 'strong',
		Span: 'span',
		Link: 'span',
		Lbl: 'span',
		LBody: 'span',
		Reference: 'span',
		Formula: 'span',
	};
	var textViewKey = '';
	var textViewSeq = 0;
	var docLang = null;

	// Text of each marked-content run, by the id the structure tree uses for it.
	function markedText( items ) {
		var byId = {};
		var open = [];
		( items || [] ).forEach( function ( it ) {
			if ( it.type === 'beginMarkedContentProps' || it.type === 'beginMarkedContent' ) {
				open.push( it.id || null );
				return;
			}
			if ( it.type === 'endMarkedContent' ) {
				open.pop();
				return;
			}
			if ( typeof it.str !== 'string' ) {
				return;
			}
			var id = null;
			for ( var i = open.length - 1; i >= 0; i-- ) {
				if ( open[ i ] ) {
					id = open[ i ];
					break;
				}
			}
			if ( id ) {
				byId[ id ] = ( byId[ id ] || '' ) + it.str + ( it.hasEOL ? ' ' : '' );
			}
		} );
		return byId;
	}

	function fromStructTree( tree, items ) {
		var byId = markedText( items );
		var out = document.createElement( 'div' );
		var walk = function ( node, parent ) {
			( node.children || [] ).forEach( function ( kid ) {
				if ( kid.type === 'content' ) {
					if ( byId[ kid.id ] ) {
						parent.appendChild( document.createTextNode( ' ' + byId[ kid.id ] ) );
					}
					return;
				}
				if ( kid.type ) {
					return; // A link or form field object: its words are in the content around it.
				}
				if ( kid.role === 'Figure' || kid.role === 'Artifact' ) {
					if ( kid.alt ) {
						var fig = document.createElement( 'p' );
						fig.className = 'flipset-textview-figure';
						fig.textContent = ( i18n.textViewImage || 'Image: %s' ).replace( '%s', kid.alt );
						parent.appendChild( fig );
					}
					return;
				}
				var el = document.createElement( TEXT_TAGS[ kid.role ] || 'div' );
				if ( kid.lang ) {
					el.lang = kid.lang;
				}
				walk( kid, el );
				if ( el.textContent.trim() ) {
					parent.appendChild( el );
				}
			} );
		};
		walk( tree, out );
		return out;
	}

	// No tags: lines in the order the file stores them, a wide gap starts a new paragraph.
	function fromTextItems( items ) {
		var out = document.createElement( 'div' );
		var para = [];
		var line = '';
		var lastY = null;
		var lastH = 0;
		var endLine = function () {
			if ( line.trim() ) {
				para.push( line.trim() );
			}
			line = '';
		};
		var endPara = function () {
			endLine();
			if ( para.length ) {
				var p = document.createElement( 'p' );
				p.textContent = para.join( ' ' );
				out.appendChild( p );
			}
			para = [];
		};
		( items || [] ).forEach( function ( it ) {
			if ( typeof it.str !== 'string' ) {
				return;
			}
			var y = it.transform ? it.transform[ 5 ] : null;
			var h = it.height || ( it.transform ? Math.abs( it.transform[ 3 ] ) : 0 );
			if ( it.str.trim() && y !== null && lastY !== null ) {
				var gap = Math.abs( lastY - y );
				var size = Math.max( h, lastH ) || 10;
				if ( gap > size * 1.8 ) {
					endPara();
				} else if ( gap > size * 0.5 ) {
					endLine();
				}
			}
			line += it.str;
			if ( it.hasEOL ) {
				endLine();
			}
			if ( it.str.trim() && y !== null ) {
				lastY = y;
				lastH = h;
			}
		} );
		endPara();
		return out;
	}

	function textViewNote( text, kind ) {
		var p = document.createElement( 'p' );
		p.className = 'flipset-textview-note' + ( kind ? ' is-' + kind : '' );
		p.textContent = text;
		return p;
	}

	function buildPageText( n ) {
		var section = document.createElement( 'section' );
		section.className = 'flipset-textview-page';
		var head = document.createElement( 'h2' );
		head.className = 'flipset-textview-label';
		head.id = ( container.id || 'flipset' ) + '-text-' + n;
		head.textContent = ( i18n.textViewPage || 'Page %s' ).replace( '%s', labelFor( n ) );
		section.setAttribute( 'aria-labelledby', head.id );
		section.appendChild( head );
		return state.pdf.getPage( n ).then( function ( page ) {
			var tree = page.getStructTree ? page.getStructTree().catch( function () {
				return null;
			} ) : null;
			return Promise.all( [ tree, page.getTextContent( { includeMarkedContent: true } ) ] );
		} ).then( function ( res ) {
			var items = res[ 1 ] && res[ 1 ].items;
			var body = res[ 0 ] && res[ 0 ].children && res[ 0 ].children.length ? fromStructTree( res[ 0 ], items ) : null;
			var tagged = !! ( body && body.textContent.trim() );
			if ( ! tagged ) {
				body = fromTextItems( items );
			}
			if ( body.textContent.trim() ) {
				while ( body.firstChild ) {
					section.appendChild( body.firstChild );
				}
			} else {
				section.appendChild( textViewNote( i18n.textViewEmpty || 'There is no text on this page. It may be a scanned image.' ) );
				tagged = true; // Nothing to put in order.
			}
			return { el: section, tagged: tagged };
		} ).catch( function () {
			section.appendChild( textViewNote( i18n.textViewError || 'The text of this page could not be read.', 'error' ) );
			return { el: section, tagged: true };
		} );
	}

	function textViewPages() {
		var mode = viewMode();
		if ( mode === 'spread' || mode === 'flip' ) {
			return viewer.spreadPages( state.page );
		}
		return [ state.page ];
	}

	function renderTextView() {
		if ( ! state.textView || ! state.pdf ) {
			return Promise.resolve();
		}
		// Zoom makes the words bigger here, and they wrap to fit.
		textPanel.style.fontSize = ( state.fitMode === 'none' ? Math.round( state.zoom * 100 ) : 100 ) + '%';
		var nums = textViewPages();
		var key = nums.join( ',' );
		if ( key === textViewKey ) {
			return Promise.resolve();
		}
		textViewKey = key;
		var seq = ++textViewSeq;
		textPanel.setAttribute( 'aria-busy', 'true' );
		var lang = docLang ? Promise.resolve( docLang ) : ( state.pdf.getMetadata ? state.pdf.getMetadata().then( function ( meta ) {
			docLang = ( meta && meta.info && meta.info.Language ) || '';
			return docLang;
		} ).catch( function () {
			return '';
		} ) : Promise.resolve( '' ) );
		return Promise.all( [ lang, Promise.all( nums.map( buildPageText ) ) ] ).then( function ( res ) {
			if ( seq !== textViewSeq ) {
				return;
			}
			if ( res[ 0 ] ) {
				textPanel.lang = res[ 0 ];
			}
			var parts = res[ 1 ].map( function ( r ) {
				return r.el;
			} );
			var untagged = res[ 1 ].some( function ( r ) {
				return ! r.tagged;
			} );
			if ( untagged ) {
				parts.unshift( textViewNote( i18n.textViewUntagged || 'This PDF has no tags, so the text is shown in the order it is stored in the file.' ) );
			}
			textPanel.replaceChildren.apply( textPanel, parts );
			textPanel.scrollTop = 0;
			textPanel.setAttribute( 'aria-busy', 'false' );
		} );
	}

	function setTextView( on, moveFocus ) {
		on = !! on;
		if ( on === state.textView ) {
			return Promise.resolve();
		}
		state.textView = on;
		viewer.endFlip();
		container.classList.toggle( 'is-textview', on );
		textPanel.hidden = ! on;
		if ( textViewBtn ) {
			textViewBtn.classList.toggle( 'is-active', on );
			textViewBtn.setAttribute( 'aria-checked', on ? 'true' : 'false' );
		}
		dispatchEvent( 'flipset:textview', { on: on } );
		if ( on ) {
			textViewKey = '';
			return renderTextView().then( function () {
				if ( moveFocus ) {
					textPanel.focus( { preventScroll: true } );
				}
			} );
		}
		if ( textPanel.contains( document.activeElement ) ) {
			container.focus( { preventScroll: true } );
		}
		clearChildren( textPanel );
		textViewKey = '';
		return viewer.renderCurrent();
	}

	var linkService = {
		externalLinkTarget: 2,
		externalLinkRel: 'noopener noreferrer nofollow',
		externalLinkEnabled: true,
		isInPDF: true,
		addLinkAttributes: function ( link, url ) {
			if ( ! link || ! url ) {
				return;
			}
			link.href = url;
			link.target = '_blank';
			link.rel = 'noopener noreferrer nofollow';
		},
		getDestinationHash: function () {
			return '#';
		},
		getAnchorUrl: function ( hash ) {
			return hash || '#';
		},
		goToDestination: function ( dest ) {
			return followLink( dest );
		},
		goToPage: function ( pageNumber ) {
			// A link to a page number: PDF.js counts from 1 here.
			return followLink( [ Math.max( 0, ( parseInt( pageNumber, 10 ) || 1 ) - 1 ) ] );
		},
		executeNamedAction: function ( action ) {
			var a = String( action || '' ).toLowerCase();
			if ( a === 'nextpage' ) {
				viewer.nextPage();
			} else if ( a === 'prevpage' ) {
				viewer.prevPage();
			} else if ( a === 'firstpage' ) {
				viewer.goTo( 1 );
			} else if ( a === 'lastpage' ) {
				viewer.goTo( state.numPages );
			}
		},
		executeSetOCGState: function () {},
	};
	viewer.linkService = linkService;
}
