<?php
/**
 * Dashboard, menu and My PDFs.
 *
 * @package Flipset
 */

/**
 * Tests for the admin screens.
 */
class Test_Flipset_Admin_Screens extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * HTML of the Dashboard.
	 *
	 * @return string
	 */
	private function dashboard() {
		ob_start();
		( new Flipset_Admin_Dashboard() )->render_dashboard();
		return ob_get_clean();
	}

	public function test_settings_screens_leave_the_menu_and_settings_comes_last() {
		global $submenu;
		$before  = $submenu;
		$submenu = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
		$admin   = Flipset::instance()->admin;
		$admin->add_settings_page();
		( new Flipset_Switch() )->add_page();
		( new Flipset_Welcome() )->add_page();
		add_submenu_page( Flipset_Admin::PAGE_SLUG, 'Add-on', 'Add-on', 'manage_options', 'my-addon', '__return_null' );
		$admin->move_settings_last();
		$slugs = wp_list_pluck( $submenu[ Flipset_Admin::PAGE_SLUG ], 2 );
		$this->assertSame( Flipset_Admin::SETTINGS_SLUG, end( $slugs ) );
		// They stay registered until the menu is printed: WordPress checks access against this list.
		$this->assertContains( Flipset_Switch::SLUG, $slugs );

		$admin->hide_settings_pages();
		$slugs = wp_list_pluck( $submenu[ Flipset_Admin::PAGE_SLUG ], 2 );
		$this->assertNotContains( Flipset_Switch::SLUG, $slugs );
		$this->assertNotContains( Flipset_Welcome::SLUG, $slugs );
		$this->assertContains( 'my-addon', $slugs );
		$submenu = $before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- as it was.

		$_GET['page'] = Flipset_Welcome::SLUG;
		$this->assertSame( Flipset_Admin::SETTINGS_SLUG, $admin->highlight_settings( 'x' ) );
		$_GET['page'] = 'my-addon';
		$this->assertSame( 'x', $admin->highlight_settings( 'x' ) );
		unset( $_GET['page'] );
	}

	public function test_dashboard_shows_numbers_and_problems_from_add_ons() {
		update_option( 'permalink_structure', '/%postname%/' );
		$this->assertStringNotContainsString( 'fa-attention', $this->dashboard() );

		add_filter(
			'flipset/dashboard_attention',
			static function ( $items ) {
				$items[] = array( 'text' => 'Look <b>here</b>' );
				$items[] = 'not an item';
				return $items;
			}
		);
		add_filter(
			'flipset/dashboard_metrics',
			static function ( $metrics ) {
				$metrics['reads'] = array(
					'value' => '1,234',
					'label' => 'Reads',
				);
				return $metrics;
			}
		);
		$html = $this->dashboard();
		$this->assertStringContainsString( 'Look &lt;b&gt;here&lt;/b&gt;', $html );
		$this->assertStringContainsString( '1,234', $html );
	}

	public function test_setup_steps_go_away_when_done() {
		$this->assertStringContainsString( 'flipset-setup-panel', $this->dashboard() );

		self::factory()->attachment->create_object(
			array(
				'file'           => 'a.pdf',
				'post_mime_type' => 'application/pdf',
			)
		);
		update_option( 'flipset_settings', array( 'setup_copied_shortcode' => true ) );
		self::factory()->post->create( array( 'post_content' => '[flipset file="https://example.com/a.pdf"]' ) );
		wp_cache_delete( 'embed_count', 'flipset' );
		$this->assertStringNotContainsString( 'flipset-setup-panel', $this->dashboard() );
	}

	public function test_access_column_shows_only_when_an_add_on_answers() {
		self::factory()->attachment->create_object(
			array(
				'file'           => 'a.pdf',
				'post_mime_type' => 'application/pdf',
			)
		);
		$render = static function () {
			ob_start();
			( new Flipset_Admin_Documents() )->render_documents_page();
			return ob_get_clean();
		};
		$this->assertStringNotContainsString( 'fa-col-access', $render() );
		add_filter(
			'flipset/document_access',
			static function ( $access ) {
				$access['label'] = 'Members only';
				return $access;
			}
		);
		$this->assertStringContainsString( 'Members only', $render() );
	}
}
