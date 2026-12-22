/**
 * Flip animation quality: steps down on slow devices and remembers it for the visit.
 */
import { isLowMemoryDevice } from './utils.js';

/*
 * Flip animation quality, shared by every viewer on the page:
 * 3 = 16 bending strips, 2 = 8 strips, 1 = one rigid leaf animated by the browser
 * (Web Animations, no per-frame script). A phone with little memory starts at 2.
 * After each flip the frame times are checked and a slow device steps down one
 * level; the level is kept for the browser session.
 */
var FLIP_TIER_KEY = 'flipset-flip-tier';
var flipTierValue = null;

export function flipTier() {
	if ( flipTierValue !== null ) {
		return flipTierValue;
	}
	var stored = NaN;
	try {
		stored = parseInt( window.sessionStorage.getItem( FLIP_TIER_KEY ), 10 );
	} catch ( err ) {
		// Storage blocked: measure again in this page.
	}
	if ( stored >= 1 && stored <= 3 ) {
		flipTierValue = stored;
	} else {
		var nav = window.navigator || {};
		var weak = ( nav.deviceMemory && nav.deviceMemory <= 2 ) ||
			( isLowMemoryDevice() && nav.hardwareConcurrency && nav.hardwareConcurrency <= 4 );
		flipTierValue = weak ? 2 : 3;
	}
	return flipTierValue;
}

/**
 * Step the flip down one level when the last flip dropped frames.
 *
 * @param {number[]} frames Milliseconds between animation frames of one flip.
 */
export function noteFlipFrames( frames ) {
	if ( flipTier() <= 1 ) {
		return;
	}
	// The first frames include building the strips, so they are left out.
	var steady = frames.slice( 2 ).sort( function ( a, b ) {
		return a - b;
	} );
	if ( steady.length < 4 ) {
		return; // Too few frames to judge.
	}
	// Frames hundreds of milliseconds apart mean the browser is throttling a tab or
	// window that is out of sight, not that the device is slow: ignore such a flip.
	if ( steady[ Math.floor( steady.length / 2 ) ] > 150 ) {
		return;
	}
	var p75 = steady[ Math.floor( steady.length * 0.75 ) ];
	if ( p75 <= 25 ) {
		return; // About 40 frames a second or better.
	}
	flipTierValue -= 1;
	try {
		window.sessionStorage.setItem( FLIP_TIER_KEY, String( flipTierValue ) );
	} catch ( err ) {
		// Storage blocked: keep the level for this page only.
	}
}
