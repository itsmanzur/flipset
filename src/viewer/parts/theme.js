/**
 * Viewer: Light, dark, sepia and high-contrast themes, and the visitor's choice.
 */
/**
 * Light, dark, sepia and high-contrast themes, and the visitor's choice.
 *
 * @param {Object} viewer Shared viewer state (see bind-viewer.js).
 */
export function setupTheme( viewer ) {
	var container = viewer.container;
	var shell = viewer.shell;
	viewer.applyTheme = applyTheme;
	viewer.cycleTheme = cycleTheme;

	var THEMES = [ 'light', 'dark', 'sepia', 'contrast' ];
	// 'auto' is not a theme of its own: the stylesheet follows the visitor's light or dark preference.
	var SKINS = THEMES.concat( 'auto' );
	// Written only when the visitor picks a theme, so an embed's own theme holds until then.
	var THEME_KEY = 'flipset_theme_choice';
	var currentTheme = ( function () {
		try {
			var saved = window.localStorage.getItem( THEME_KEY );
			if ( saved && THEMES.indexOf( saved ) !== -1 ) {
				return saved;
			}
		} catch ( e ) {}
		return container.getAttribute( 'data-theme' ) || 'light';
	} )();

	function applyTheme( t ) {
		if ( ! shell || SKINS.indexOf( t ) === -1 ) {
			return;
		}
		SKINS.forEach( function ( name ) {
			shell.classList.remove( 'flipset-theme-' + name );
		} );
		shell.classList.add( 'flipset-theme-' + t );
		currentTheme = t;
	}
	applyTheme( currentTheme );

	function cycleTheme() {
		var shown = currentTheme;
		if ( 'auto' === shown ) {
			shown = window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light';
		}
		applyTheme( THEMES[ ( THEMES.indexOf( shown ) + 1 ) % THEMES.length ] );
		try {
			window.localStorage.setItem( THEME_KEY, currentTheme );
		} catch ( e ) {}
	}
}
