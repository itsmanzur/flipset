<?php
/**
 * Behaviour on a multisite network. Skipped on a single site; CI runs these in the multisite job.
 *
 * @package Flipset
 */

class Test_Flipset_Multisite extends Flipset_TestCase {

	public function set_up() {
		parent::set_up();
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Needs a multisite network.' );
		}
	}

	private function network_activate() {
		update_site_option( 'active_sitewide_plugins', array( plugin_basename( FLIPSET_FILE ) => time() ) );
	}

	public function test_a_new_site_on_a_network_starts_as_a_fresh_install() {
		$this->network_activate();
		$site = self::factory()->blog->create();

		switch_to_blog( $site );
		$settings = get_option( 'flipset_settings' );
		$fresh    = get_option( 'flipset_fresh_install' );
		restore_current_blog();

		$this->assertSame( '600px', $settings['default_height'] );
		$this->assertNotEmpty( $fresh );
	}

	public function test_network_activation_sets_up_every_site() {
		$site = self::factory()->blog->create();
		switch_to_blog( $site );
		delete_option( 'flipset_settings' );
		restore_current_blog();

		flipset_activate( true );

		switch_to_blog( $site );
		$settings = get_option( 'flipset_settings' );
		restore_current_blog();
		$this->assertIsArray( $settings );
	}

	public function test_settings_stay_with_their_own_site() {
		$site = self::factory()->blog->create();
		update_option( 'flipset_settings', array( 'default_height' => '111px' ) );

		switch_to_blog( $site );
		update_option( 'flipset_settings', array( 'default_height' => '222px' ) );
		restore_current_blog();

		$this->assertSame( '111px', get_option( 'flipset_settings' )['default_height'] );
	}

	public function test_uninstall_cleans_every_site() {
		$site = self::factory()->blog->create();
		switch_to_blog( $site );
		update_option( 'flipset_settings', array( 'default_height' => '222px' ) );
		$post = self::factory()->post->create();
		update_post_meta( $post, '_flipset_switch_hash', 'x' );
		restore_current_blog();

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', plugin_basename( FLIPSET_FILE ) );
		}
		require FLIPSET_DIR . 'uninstall.php';
		// Uninstall registers bare taxonomies to delete their terms; put the real ones back.
		Flipset::instance()->terms->register();

		switch_to_blog( $site );
		$settings = get_option( 'flipset_settings' );
		$meta     = get_post_meta( $post, '_flipset_switch_hash', true );
		restore_current_blog();
		$this->assertFalse( $settings );
		$this->assertSame( '', $meta );
	}
}
