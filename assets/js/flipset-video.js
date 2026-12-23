/**
 * Flipset Video block: swap the cover for the player when the visitor presses Play.
 *
 * Nothing is loaded from YouTube or Vimeo before that click. Without JavaScript the
 * Play link opens the video on its own site.
 */
( function () {
	'use strict';

	function play( frame ) {
		var src = frame.getAttribute( 'data-embed' );
		if ( ! src ) {
			return false;
		}
		var title = frame.getAttribute( 'data-title' ) || '';
		var player;

		if ( 'file' === frame.getAttribute( 'data-provider' ) ) {
			player = document.createElement( 'video' );
			player.controls = true;
			player.autoplay = true;
			player.setAttribute( 'playsinline', '' );
			player.preload = 'auto';
			var cover = frame.querySelector( '.flipset-video-cover' );
			if ( cover && ( cover.currentSrc || cover.src ) ) {
				player.poster = cover.currentSrc || cover.src;
			}
			player.src = src;
		} else {
			player = document.createElement( 'iframe' );
			player.src = src;
			player.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
			player.setAttribute( 'allowfullscreen', '' );
			player.referrerPolicy = 'strict-origin-when-cross-origin';
		}
		player.className = 'flipset-video-player';
		player.title = title;

		frame.textContent = '';
		frame.appendChild( player );
		frame.classList.add( 'is-playing' );
		player.focus();
		if ( player.play ) {
			var started = player.play();
			if ( started && started.catch ) {
				started.catch( function () {} );
			}
		}
		return true;
	}

	document.addEventListener( 'click', function ( event ) {
		var link = event.target && event.target.closest ? event.target.closest( '.flipset-video-play' ) : null;
		if ( ! link || event.button > 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
			return;
		}
		var frame = link.closest( '.flipset-video-frame' );
		if ( frame && ! frame.classList.contains( 'is-playing' ) && play( frame ) ) {
			event.preventDefault();
		}
	} );
} )();
