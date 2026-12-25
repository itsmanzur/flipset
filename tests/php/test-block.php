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

	public function test_patterns_use_the_old_layout_name_before_wordpress_6_1() {
		$markup = '<!-- wp:group {"align":"full","layout":{"type":"constrained"}} -->';

		$this->assertSame( $markup, Flipset_Block::pattern_content_for( $markup, '6.1' ) );
		$this->assertSame( $markup, Flipset_Block::pattern_content_for( $markup, '7.2' ) );
		$this->assertSame(
			'<!-- wp:group {"align":"full","layout":{"inherit":true}} -->',
			Flipset_Block::pattern_content_for( $markup, '6.0.9' )
		);

		// No other form of the layout is left for WordPress 6.0 to trip over.
		foreach ( glob( FLIPSET_DIR . 'patterns/*.php' ) as $file ) {
			$old = Flipset_Block::pattern_content_for( (string) file_get_contents( $file ), '6.0' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local test file.
			$this->assertStringNotContainsString( 'constrained', $old, basename( $file ) );
		}
	}

	public function test_every_pattern_is_registered_and_holds_a_viewer() {
		$registry = WP_Block_Patterns_Registry::get_instance();
		$this->assertCount( 10, Flipset_Block::patterns() );

		foreach ( array_keys( Flipset_Block::patterns() ) as $slug ) {
			$this->assertFileExists( FLIPSET_DIR . 'patterns/' . $slug . '.php', $slug );
			$this->assertTrue( $registry->is_registered( 'flipset/' . $slug ), $slug );
			$pattern = $registry->get_registered( 'flipset/' . $slug );
			$this->assertContains( 'flipset', $pattern['categories'], $slug );
			$this->assertStringContainsString( '<!-- wp:flipset/viewer', $pattern['content'], $slug );
			$this->assertStringNotContainsString( '<?php', $pattern['content'], $slug );
		}
	}

	public function test_a_translated_label_cannot_break_the_block_comment() {
		$tricky = static function ( $translation, $text ) {
			return 'Read online' === $text ? 'Say "hi" -- <b>&</b> \\ done' : $translation;
		};
		add_filter( 'gettext', $tricky, 10, 2 );
		ob_start();
		include FLIPSET_DIR . 'patterns/newsletter-archive.php';
		$content = (string) ob_get_clean();
		remove_filter( 'gettext', $tricky, 10 );

		$labels = array();
		$walk   = static function ( $blocks ) use ( &$walk, &$labels ) {
			foreach ( $blocks as $block ) {
				if ( 'flipset/viewer' === $block['blockName'] ) {
					$labels[] = $block['attrs']['label'];
				}
				$walk( $block['innerBlocks'] );
			}
		};
		$walk( parse_blocks( $content ) );

		$this->assertSame( array_fill( 0, 3, 'Say "hi" -- <b>&</b> \\ done' ), $labels );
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
