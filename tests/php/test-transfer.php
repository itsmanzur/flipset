<?php
/**
 * Flipset_Transfer tests.
 *
 * @package Flipset
 */

class Test_Flipset_Transfer extends Flipset_TestCase {

	/**
	 * @param array $settings Settings to put in the file.
	 * @return string JSON.
	 */
	private function file( $settings ) {
		return wp_json_encode(
			array(
				'plugin'   => 'flipset',
				'type'     => 'settings',
				'version'  => FLIPSET_VERSION,
				'settings' => $settings,
			)
		);
	}

	public function test_export_holds_every_setting_with_defaults() {
		delete_option( 'flipset_settings' );
		$data = Flipset::instance()->transfer->export();

		$this->assertSame( 'flipset', $data['plugin'] );
		$this->assertSame( '600px', $data['settings']['default_height'] );
		$this->assertArrayHasKey( 'allow_download', $data['settings'] );
		$this->assertArrayNotHasKey( 'setup_copied_shortcode', $data['settings'] );
	}

	public function test_import_applies_what_the_file_says_and_keeps_the_rest() {
		update_option( 'flipset_settings', array( 'default_width' => '700px', 'allow_print' => true ) );

		$file = $this->file( array( 'default_theme' => 'dark', 'allow_print' => false ) );
		$this->assertTrue( Flipset::instance()->transfer->import( $file ) );

		$saved = get_option( 'flipset_settings' );
		$this->assertSame( 'dark', $saved['default_theme'] );
		$this->assertFalse( $saved['allow_print'] );
		$this->assertSame( '700px', $saved['default_width'] );
	}

	public function test_import_checks_the_values() {
		update_option( 'flipset_settings', array( 'default_width' => '700px' ) );

		Flipset::instance()->transfer->import(
			$this->file(
				array(
					'default_width'     => 'javascript:alert(1)',
					'default_theme'     => 'neon',
					'pdf_link_selector' => array( 'a' ),
					'unknown'           => 'x',
				)
			)
		);

		$saved = get_option( 'flipset_settings' );
		$this->assertSame( '700px', $saved['default_width'] );
		$this->assertSame( 'light', $saved['default_theme'] );
		$this->assertSame( '', $saved['pdf_link_selector'] );
		$this->assertArrayNotHasKey( 'unknown', $saved );
	}

	public function test_import_refuses_other_files() {
		update_option( 'flipset_settings', array( 'default_width' => '700px' ) );

		$other = '{"plugin":"other","type":"settings","settings":{"default_width":"1px"}}';
		foreach ( array( '', 'not json', '[]', $other ) as $json ) {
			$this->assertWPError( Flipset::instance()->transfer->import( $json ) );
		}
		$this->assertSame( '700px', get_option( 'flipset_settings' )['default_width'] );
	}
}
