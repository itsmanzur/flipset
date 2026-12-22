/**
 * The optional page-turn sound.
 */
var flipAudioCtx = null;
export function playPageTurnSound() {
	try {
		var AC = window.AudioContext || window.webkitAudioContext;
		if ( ! AC ) {
			return;
		}
		if ( ! flipAudioCtx ) {
			flipAudioCtx = new AC();
		}
		if ( flipAudioCtx.state === 'suspended' ) {
			flipAudioCtx.resume();
		}
		var bufferSize = Math.floor( flipAudioCtx.sampleRate * 0.15 );
		var buffer = flipAudioCtx.createBuffer( 1, bufferSize, flipAudioCtx.sampleRate );
		var data = buffer.getChannelData( 0 );
		for ( var i = 0; i < bufferSize; i++ ) {
			data[ i ] = ( Math.random() * 2 - 1 ) * Math.exp( -i / ( bufferSize * 0.4 ) );
		}
		var noise = flipAudioCtx.createBufferSource();
		noise.buffer = buffer;

		var filter = flipAudioCtx.createBiquadFilter();
		filter.type = 'bandpass';
		filter.frequency.setValueAtTime( 1200, flipAudioCtx.currentTime );
		filter.frequency.exponentialRampToValueAtTime( 3200, flipAudioCtx.currentTime + 0.12 );
		filter.Q.value = 2.2;

		var gain = flipAudioCtx.createGain();
		gain.gain.setValueAtTime( 0.09, flipAudioCtx.currentTime );
		gain.gain.exponentialRampToValueAtTime( 0.001, flipAudioCtx.currentTime + 0.15 );

		noise.connect( filter );
		filter.connect( gain );
		gain.connect( flipAudioCtx.destination );

		noise.start();
		noise.stop( flipAudioCtx.currentTime + 0.15 );
	} catch ( e ) {
		// AudioContext fallback
	}
}
