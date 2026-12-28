<?php
/**
 * Plugin Name:       PDF Viewer, PDF Embed, 3D Flipbook & Document Library – Flipset
 * Plugin URI:        https://flipset.thereadscope.com
 * Description:       Embed PDFs with a fast PDF viewer, 3D flipbook and document library. Searchable PDF text, accessible, no CDN. Works with Gutenberg, Elementor, Divi.
 * Version:           2.1.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            The Readscope
 * Author URI:        https://thereadscope.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       flipset
 * Domain Path:       /languages
 *
 * @package Flipset
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * ---------------------------------------------------------------------
 * Core constants
 * ---------------------------------------------------------------------
 * Every other file in the plugin should reference these rather than
 * hard-coding paths/URLs, so any future folder
 * reshuffle stays painless.
 */
define( 'FLIPSET_VERSION', '2.1.1' );
define( 'FLIPSET_FILE', __FILE__ );
define( 'FLIPSET_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLIPSET_URL', plugin_dir_url( __FILE__ ) );
define( 'FLIPSET_BASENAME', plugin_basename( __FILE__ ) );

/*
 * ---------------------------------------------------------------------
 * Dependencies
 * ---------------------------------------------------------------------
 */
require_once FLIPSET_DIR . 'includes/trait-flipset-att-flag.php';
require_once FLIPSET_DIR . 'includes/class-flipset-loader.php';
require_once FLIPSET_DIR . 'includes/class-flipset-viewer.php';
require_once FLIPSET_DIR . 'includes/class-flipset-thumbnails.php';
require_once FLIPSET_DIR . 'includes/class-flipset-seo.php';
require_once FLIPSET_DIR . 'includes/class-flipset-a11y.php';
require_once FLIPSET_DIR . 'includes/class-flipset-compat.php';
require_once FLIPSET_DIR . 'includes/class-flipset-builders.php';
require_once FLIPSET_DIR . 'includes/class-flipset-terms.php';
require_once FLIPSET_DIR . 'includes/class-flipset-compact.php';
require_once FLIPSET_DIR . 'includes/class-flipset-library.php';
require_once FLIPSET_DIR . 'includes/class-flipset-rest.php';
require_once FLIPSET_DIR . 'includes/class-flipset-rest-admin.php';
require_once FLIPSET_DIR . 'includes/class-flipset-bulk.php';
require_once FLIPSET_DIR . 'includes/class-flipset-transfer.php';
require_once FLIPSET_DIR . 'includes/class-flipset-setup.php';
require_once FLIPSET_DIR . 'includes/class-flipset-switch.php';
require_once FLIPSET_DIR . 'includes/class-flipset-health.php';
require_once FLIPSET_DIR . 'includes/class-flipset-block.php';
require_once FLIPSET_DIR . 'includes/class-flipset-video.php';
require_once FLIPSET_DIR . 'includes/class-flipset-embeds.php';
require_once FLIPSET_DIR . 'includes/class-flipset-autoembed.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-data.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-assets.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-settings.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-settings-controls.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-settings-page.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-dashboard.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-builder.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-builder-form.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-gallery.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-documents.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-guide.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-guide-reference.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-help.php';
require_once FLIPSET_DIR . 'includes/class-flipset-admin.php';
require_once FLIPSET_DIR . 'includes/class-flipset-readme.php';
require_once FLIPSET_DIR . 'includes/class-flipset-welcome.php';
require_once FLIPSET_DIR . 'includes/admin/class-flipset-admin-pro.php';
require_once FLIPSET_DIR . 'includes/class-flipset-readscope-plugins.php';
require_once FLIPSET_DIR . 'includes/class-flipset-review.php';
require_once FLIPSET_DIR . 'includes/class-flipset.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once FLIPSET_DIR . 'includes/class-flipset-cli.php';
}

/**
 * Activation hook: create default options and, for a normal one-plugin
 * activation by a person in wp-admin, ask for the Welcome screen once.
 *
 * @param bool $network_wide True when network-activated on multisite.
 */
function flipset_activate( $network_wide = false ) {
	// On a network every existing site gets the same start. Very large networks are left to
	// the built-in defaults rather than walked site by site during one request.
	if ( $network_wide && is_multisite() && ! wp_is_large_network() ) {
		$flipset_sites = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		foreach ( $flipset_sites as $site_id ) {
			switch_to_blog( $site_id );
			flipset_add_default_options();
			restore_current_blog();
		}
	} else {
		flipset_add_default_options();
	}
	// No redirect for WP-CLI, network activation, bulk activation, or once the Welcome screen has been seen.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- core verifies the bulk action; values are only compared.
	$bulk = ( isset( $_REQUEST['action'] ) && 'activate-selected' === $_REQUEST['action'] )
		|| ( isset( $_REQUEST['action2'] ) && 'activate-selected' === $_REQUEST['action2'] );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( $network_wide || $bulk || ( defined( 'WP_CLI' ) && WP_CLI ) || get_option( 'flipset_welcome_seen' ) ) {
		return;
	}
	// The value is the user who activated, so only that person is redirected.
	set_transient( 'flipset_activation_redirect', get_current_user_id(), 60 );
}
register_activation_hook( FLIPSET_FILE, 'flipset_activate' );

/**
 * Settings for a site that has none yet, and a note that it is new to Flipset.
 *
 * @return void
 */
function flipset_add_default_options() {
	if ( false !== get_option( 'flipset_settings' ) ) {
		return;
	}
	// A brand-new site has nothing to be told about earlier versions (see Flipset_Admin::render_library_notice()).
	add_option( 'flipset_fresh_install', time(), '', false );
	add_option(
		'flipset_settings',
		array(
			'default_width'          => '100%',
			'default_height'         => '600px',
			'autoembed_url'          => true,
			'embed_attachment_pages' => true,
			// New sites start with the lighter choices. Sites that already have settings keep theirs.
			'lazy_loading'           => true,
			'toolbar_style'          => 'light',
		)
	);
}

/**
 * A site added to a network where Flipset is network active starts like a fresh install.
 *
 * @param WP_Site $site The new site.
 * @return void
 */
function flipset_initialize_site( $site ) {
	if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( ! is_plugin_active_for_network( plugin_basename( FLIPSET_FILE ) ) ) {
		return;
	}
	switch_to_blog( $site->blog_id );
	flipset_add_default_options();
	restore_current_blog();
}
// After core has created the new site's tables (priority 10).
add_action( 'wp_initialize_site', 'flipset_initialize_site', 100 );

/**
 * One-time redirect to the Welcome screen after the first activation.
 *
 * Runs at most once per site: the transient is deleted on the first admin
 * request after activation, and the Welcome screen sets `flipset_welcome_seen`
 * so a later reactivation never redirects again.
 */
function flipset_maybe_activation_redirect() {
	$user_id = (int) get_transient( 'flipset_activation_redirect' );
	if ( ! $user_id || get_current_user_id() !== $user_id ) {
		return;
	}
	delete_transient( 'flipset_activation_redirect' );

	if ( wp_doing_ajax() || wp_doing_cron() || is_network_admin() || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- core bulk-activation flag; value is not read.
		return;
	}
	if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) || headers_sent() ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) || get_option( 'flipset_welcome_seen' ) ) {
		return;
	}

	wp_safe_redirect( admin_url( 'admin.php?page=flipset-welcome' ) );
	exit;
}
add_action( 'admin_init', 'flipset_maybe_activation_redirect' );

/**
 * Deactivation hook: intentionally left free of destructive cleanup.
 * Data removal belongs in uninstall.php, gated behind an explicit user
 * confirmation, never in deactivation.
 */
function flipset_deactivate() {
	// Nothing to do yet.
}
register_deactivation_hook( FLIPSET_FILE, 'flipset_deactivate' );

/**
 * Boot the plugin once all plugins are loaded, so any add-on extension (if active)
 * has had a chance to register itself before we check for it.
 */
function flipset_run() {
	Flipset::instance()->run();
}
add_action( 'plugins_loaded', 'flipset_run', 20 );
