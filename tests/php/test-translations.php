<?php
/**
 * Bundled translations: they load, and fill in what an older language pack lacks.
 *
 * @package Flipset
 */
class Test_Flipset_Translations extends Flipset_TestCase {

	public function tear_down() {
		unload_textdomain( 'flipset', true );
		parent::tear_down();
	}

	public function test_every_language_ships_php_and_editor_strings() {
		$languages = array_map(
			static function ( $file ) {
				return substr( basename( $file, '.po' ), strlen( 'flipset-' ) );
			},
			preg_grep( '/readme/', glob( FLIPSET_DIR . 'translations-src/flipset-*.po' ), PREG_GREP_INVERT )
		);
		$this->assertCount( 11, $languages );
		foreach ( $languages as $locale ) {
			$this->assertFileExists( FLIPSET_DIR . "languages/flipset-$locale.mo" );
			foreach ( array( 'block', 'library-block', 'video-block' ) as $script ) {
				$json = json_decode( (string) file_get_contents( FLIPSET_DIR . "languages/flipset-$locale-flipset-$script-editor.json" ), true );
				$this->assertGreaterThan( 10, count( $json['locale_data']['messages'] ), "$locale $script" );
			}
		}
	}

	public function test_bundled_strings_load_for_the_current_locale() {
		$german = static function () {
			return 'de_DE';
		};
		add_filter( 'locale', $german );
		Flipset::instance()->load_translations();
		$translated = __( 'Settings', 'flipset' );
		remove_filter( 'locale', $german );
		$this->assertSame( 'Einstellungen', $translated );
	}
}
