/**
 * Generate persistent first-page PNG thumbnails and extract searchable
 * PDF text on the Documents admin screen: first the PDFs in the table, then
 * the others still waiting. One PDF at a time: load once,
 * then save a thumbnail (flipset_save_thumbnail), text
 * (flipset_save_extracted_text), and/or tagged-PDF flag
 * (flipset_save_a11y).
 */
( function () {
	'use strict';

	var config = window.FlipsetThumbGen || {};
	var statusEl = document.querySelector( '.flipset-thumb-status' );
	var jobs = [];
	var rows = document.querySelectorAll( '.flipset-docs-table tbody tr[data-pdf-id]' );
	var i;

	var flipset = window.Flipset;

	// PDF.js itself is loaded on demand by flipset-pdfjs-loader.js.
	if ( ! flipset || typeof flipset.loadPdfjs !== 'function' ) {
		return;
	}

	for ( i = 0; i < rows.length; i++ ) {
		var row = rows[ i ];
		var needsThumb = row.getAttribute( 'data-needs-thumb' ) === '1';
		var needsIndex = row.getAttribute( 'data-needs-index' ) === '1';
		var needsA11y = row.getAttribute( 'data-needs-a11y' ) === '1';
		if ( ! needsThumb && ! needsIndex && ! needsA11y ) {
			continue;
		}
		jobs.push( {
			row: row,
			id: row.getAttribute( 'data-pdf-id' ),
			url: row.getAttribute( 'data-pdf-url' ),
			title: row.getAttribute( 'data-pdf-title' ) || '',
			needsThumb: needsThumb,
			needsIndex: needsIndex,
			needsA11y: needsA11y,
			placeholder: row.querySelector( '.flipset-thumb-placeholder' ),
			statusEl: row.querySelector( '.flipset-index-status' ),
			a11yEl: row.querySelector( '.flipset-a11y-status' ),
		} );
	}

	// PDFs on other pages of the list. They have no row here, only their data.
	var waiting = document.getElementById( 'flipset-waiting-docs' );
	( waiting ? parseJson( '{"docs":' + waiting.textContent + '}' ).docs : [] ).forEach( function ( doc ) {
		jobs.push( {
			row: null,
			id: String( doc.id ),
			url: doc.url,
			title: '',
			status: doc.status,
			needsThumb: doc.thumb,
			needsIndex: doc.index,
			needsA11y: doc.a11y,
		} );
	} );

	if ( ! jobs.length ) {
		return;
	}

	var total = jobs.length;
	var progressEl = document.querySelector( '.flipset-thumb-progress' );

	if ( statusEl ) {
		statusEl.hidden = false;
	}

	function parseJson( text ) {
		var clean = String( text || '' ).replace( /^\uFEFF+/g, '' ).trim();
		var brace = clean.indexOf( '{' );
		if ( brace > 0 ) {
			clean = clean.slice( brace );
		}
		return JSON.parse( clean );
	}

	function isPasswordError( err ) {
		var name = err && err.name ? String( err.name ) : '';
		var msg = err && err.message ? String( err.message ) : '';
		return name === 'PasswordException' || /password/i.test( msg );
	}

	function loadPdf( url ) {
		return flipset.loadPdfjs().then( function ( pdfjs ) {
			// isEvalSupported:false was the fix for PDF.js CVE-2024-4367; the bundled PDF.js
			// no longer generates code and ignores it.
			var task = pdfjs.getDocument( flipset.pdfjsParams( { url: url, isEvalSupported: false } ) );
			// A password-protected PDF is skipped, not asked about.
			task.onPassword = function () {
				task.destroy();
			};
			return task.promise;
		} );
	}

	function renderFirstPage( page ) {
		var targetW = 600;
		var base = page.getViewport( { scale: 1 } );
		var scale = targetW / base.width;
		var viewport = page.getViewport( { scale: scale } );
		var canvas = document.createElement( 'canvas' );
		canvas.width = Math.floor( viewport.width );
		canvas.height = Math.floor( viewport.height );
		return page
			.render( {
				canvas: canvas,
				viewport: viewport,
			} )
			.promise.then( function () {
				return canvas.toDataURL( 'image/png' );
			} );
	}

	function extractText( pdf ) {
		var maxChars = parseInt( config.maxChars, 10 ) || 300000;
		var parts = [];
		var length = 0;
		var chain = Promise.resolve();
		var pageNum;

		for ( pageNum = 1; pageNum <= pdf.numPages; pageNum++ ) {
			chain = chain.then(
				( function ( n ) {
					return function () {
						if ( length >= maxChars ) {
							return undefined; // Enough: the rest of a very long PDF is not stored.
						}
						return pdf.getPage( n ).then( function ( page ) {
							return page.getTextContent().then( function ( content ) {
								var items = content && content.items ? content.items : [];
								var text = items
									.map( function ( item ) {
										// PDF.js gives the spaces between words as items of their own.
										return ( item.str || '' ) + ( item.hasEOL ? '\n' : '' );
									} )
									.join( '' )
									.replace( /\s+/g, ' ' );
								parts.push( text );
								length += text.length;
								page.cleanup();
							} );
						} );
					};
				} )( pageNum )
			);
		}

		return chain.then( function () {
			var all = parts.join( '\n' ).replace( /\s+/g, ' ' ).trim();
			if ( all.length > maxChars ) {
				all = all.slice( 0, maxChars );
			}
			return { text: all, pages: pdf.numPages };
		} );
	}

	function postForm( fields ) {
		var body = new window.FormData();
		var key;
		body.append( 'nonce', config.nonce || '' );
		for ( key in fields ) {
			if ( Object.prototype.hasOwnProperty.call( fields, key ) ) {
				body.append( key, fields[ key ] );
			}
		}
		return fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body,
		} )
			.then( function ( response ) {
				return response.text();
			} )
			.then( parseJson );
	}

	function saveThumbnail( pdfId, dataUrl ) {
		return postForm( {
			action: 'flipset_save_thumbnail',
			attachment_id: String( pdfId ),
			thumbnail_data: dataUrl,
		} );
	}

	function saveIndex( pdfId, text, pages ) {
		return postForm( {
			action: 'flipset_save_extracted_text',
			attachment_id: String( pdfId ),
			text: text,
			pages: String( pages ),
		} );
	}

	function saveA11y( pdfId, tagged ) {
		return postForm( {
			action: 'flipset_save_a11y',
			attachment_id: String( pdfId ),
			tagged: tagged ? '1' : '0',
		} );
	}

	function checkTagged( pdf ) {
		if ( ! pdf || typeof pdf.getMarkInfo !== 'function' ) {
			return Promise.resolve( false );
		}
		return pdf.getMarkInfo().then( function ( info ) {
			// /MarkInfo << /Marked true >>. PDF.js 6 returns a Map, older releases a plain object
			// with the keys as written in the PDF.
			if ( info && typeof info.get === 'function' ) {
				return info.get( 'Marked' ) === true;
			}
			return !!( info && ( info.Marked || info.marked ) );
		} ).catch( function () {
			return false;
		} );
	}

	/** Move a finished PDF from "Getting ready" to its new filter, so the counts match the rows. */
	function settle( job ) {
		if ( ! job.row ) {
			if ( job.done ) {
				moveCount( job.status, job.tagged === false || 'attention' === job.status ? 'attention' : 'ready' );
			}
			return;
		}
		var left = job.row.querySelector( '.flipset-thumb-placeholder:not( .is-locked ), .flipset-index-status.is-pending, .flipset-a11y-status.is-pending' );
		var next = job.row.querySelector( '.flipset-a11y-status.is-warn' ) ? 'attention' : 'ready';
		var was = job.row.getAttribute( 'data-status' );
		if ( ( left && next === 'ready' ) || was === next ) {
			return;
		}
		job.row.setAttribute( 'data-status', next );
		moveCount( was, next );
	}

	function moveCount( was, next ) {
		if ( was === next ) {
			return;
		}
		[ [ was, -1 ], [ next, 1 ] ].forEach( function ( change ) {
			var count = document.querySelector( '[data-fa-status-count="' + change[ 0 ] + '"]' );
			if ( count ) {
				count.textContent = String( Math.max( 0, ( parseInt( count.textContent, 10 ) || 0 ) + change[ 1 ] ) );
			}
		} );
	}

	function markA11y( job, tagged ) {
		if ( ! job.a11yEl ) {
			return;
		}
		var fix = job.row.querySelector( '.fa-fix' );
		if ( fix ) {
			fix.hidden = tagged;
		}
		job.a11yEl.classList.remove( 'is-pending', 'is-ready', 'is-warn' );
		if ( tagged ) {
			job.a11yEl.classList.add( 'is-ready' );
			job.a11yEl.textContent = config.i18n && config.i18n.tagged
				? config.i18n.tagged
				: 'Good';
			job.a11yEl.setAttribute(
				'title',
				config.i18n && config.i18n.taggedHint
					? config.i18n.taggedHint
					: 'Good. Screen readers can follow this PDF.'
			);
			return;
		}
		job.a11yEl.classList.add( 'is-warn' );
		job.a11yEl.textContent = config.i18n && config.i18n.untagged
			? config.i18n.untagged
			: 'Can improve';
		job.a11yEl.setAttribute(
			'title',
			config.i18n && config.i18n.untaggedHint
				? config.i18n.untaggedHint
				: 'This PDF has no accessibility tags. Export it from Word, InDesign, or Acrobat as a tagged PDF so screen readers can follow headings and reading order.'
		);
	}

	function swapInImage( placeholder, url, alt ) {
		if ( ! placeholder ) {
			return;
		}
		var img = document.createElement( 'img' );
		img.src = url;
		img.alt = alt || '';
		img.className = 'flipset-docs-thumb-img';
		img.loading = 'lazy';
		if ( typeof placeholder.replaceWith === 'function' ) {
			placeholder.replaceWith( img );
		} else if ( placeholder.parentNode ) {
			placeholder.parentNode.replaceChild( img, placeholder );
		}
	}

	function markIndexed( job, empty ) {
		if ( ! job.statusEl ) {
			return;
		}
		job.statusEl.classList.remove( 'is-pending' );
		if ( empty ) {
			job.statusEl.classList.add( 'is-empty' );
			job.statusEl.setAttribute(
				'title',
				config.i18n && config.i18n.noTextHint
					? config.i18n.noTextHint
					: 'No selectable text was found (a scanned image PDF), so it cannot be searched.'
			);
			job.statusEl.textContent = config.i18n && config.i18n.noText
				? config.i18n.noText
				: 'Image only';
			return;
		}
		job.statusEl.classList.add( 'is-ready' );
		job.statusEl.setAttribute(
			'title',
			config.i18n && config.i18n.indexedHint
				? config.i18n.indexedHint
				: 'Text extracted. WordPress search can find words in this PDF.'
		);
		job.statusEl.textContent = config.i18n && config.i18n.indexed
			? config.i18n.indexed
			: 'Searchable';
	}

	/** The PDF asks for a password: nothing can be read from it, so stop trying. */
	function markLocked( job ) {
		return postForm( {
			action: 'flipset_mark_locked',
			attachment_id: String( job.id ),
		} ).then( function ( json ) {
			if ( ! json || ! json.success ) {
				return;
			}
			if ( job.placeholder ) {
				job.placeholder.classList.add( 'is-locked' );
			}
			[ job.statusEl, job.a11yEl ].forEach( function ( el ) {
				if ( ! el ) {
					return;
				}
				el.classList.remove( 'is-pending', 'is-ready', 'is-warn' );
				el.classList.add( 'is-empty' );
				el.textContent = config.i18n && config.i18n.locked ? config.i18n.locked : 'Password';
				el.setAttribute( 'title', config.i18n && config.i18n.lockedHint ? config.i18n.lockedHint : 'This document is password-protected.' );
			} );
		} );
	}

	function processNext() {
		if ( progressEl && total > 1 && jobs.length ) {
			progressEl.textContent = ( total - jobs.length + 1 ) + ' / ' + total;
		}
		var job = jobs.shift();
		if ( ! job ) {
			if ( statusEl ) {
				statusEl.hidden = true;
			}
			return;
		}

		if ( ! job.id || ! job.url ) {
			processNext();
			return;
		}

		loadPdf( job.url )
			.then( function ( pdf ) {
				var chain = Promise.resolve();

				if ( job.needsThumb ) {
					chain = chain.then( function () {
						return pdf.getPage( 1 ).then( renderFirstPage ).then( function ( dataUrl ) {
							return saveThumbnail( job.id, dataUrl ).then( function ( json ) {
								if ( json && json.success && json.data && json.data.url ) {
									swapInImage( job.placeholder, json.data.url, job.title );
								}
							} );
						} );
					} );
				}

				if ( job.needsIndex ) {
					chain = chain.then( function () {
						return extractText( pdf ).then( function ( result ) {
							return saveIndex( job.id, result.text, result.pages ).then( function ( json ) {
								if ( json && json.success ) {
									markIndexed( job, !!( json.data && json.data.empty ) );
								}
							} );
						} );
					} );
				}

				if ( job.needsA11y ) {
					chain = chain.then( function () {
						return checkTagged( pdf ).then( function ( tagged ) {
							return saveA11y( job.id, tagged ).then( function ( json ) {
								if ( json && json.success ) {
									job.tagged = !!( json.data && json.data.tagged );
									markA11y( job, job.tagged );
								}
							} );
						} );
					} );
				}

				return chain.then( function () {
					job.done = true;
				} ).finally( function () {
					return pdf.loadingTask ? pdf.loadingTask.destroy() : undefined; // Free it before the next one.
				} );
			} )
			.catch( function ( err ) {
				if ( isPasswordError( err ) ) {
					return markLocked( job );
				}
				return undefined;
			} )
			.catch( function () {
				return undefined; // Could not be stored: tried again on the next visit.
			} )
			.then( function () {
				settle( job );
				processNext();
			} );
	}

	processNext();
} )();
