<?php
/**
 * Block patterns and editor preview data.
 *
 * @package Flipset
 */

class Test_Flipset_Block extends Flipset_TestCase {

	public function test_brochure_menu_and_annual_report_patterns_hold_a_viewer() {
		$registry = WP_Block_Patterns_Registry::get_instance();

		foreach ( array( 'brochure', 'menu', 'annual-report' ) as $slug ) {
			$this->assertTrue( $registry->is_registered( 'flipset/' . $slug ), $slug );
			$content = $registry->get_registered( 'flipset/' . $slug )['content'];
			$this->assertStringContainsString( '<!-- wp:flipset/viewer {', $content, $slug );
		}
	}

	public function test_preview_follows_the_site_settings() {
		update_option(
			'flipset_settings',
			array(
				'default_theme' => 'sepia',
				'toolbar_style' => 'glass',
				'accent_color'  => '#0A7D5C',
				'poster_mode'   => true,
			)
		);
		$block = new Flipset_Block();

		$this->assertSame(
			array(
				'theme'   => 'sepia',
				'toolbar' => 'glass',
				'accent'  => '#0a7d5c',
				'poster'  => true,
			),
			$block->preview_defaults()
		);
	}
}
