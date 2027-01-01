<?php
/**
 * Flipset
 *
 * Thin singleton that boots the free plugin's pieces. Deliberately does
 * almost nothing itself — it exists so `flipset_run()` has one obvious
 * place to call, and so add-ons (or a future admin dashboard widget,
 * WP-CLI command, etc.) have a stable `Flipset::instance()` to hook into.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin bootstrap: a singleton that owns one instance of each Flipset component.
 */
class Flipset {

	/**
	 * The singleton instance.
	 *
	 * @var Flipset|null
	 */
	private static $instance = null;

	/**
	 * Viewer renderer.
	 *
	 * @var Flipset_Viewer
	 */
	public $viewer;

	/**
	 * Thumbnail and cover storage.
	 *
	 * @var Flipset_Thumbnails
	 */
	public $thumbnails;

	/**
	 * PDF text indexing and search.
	 *
	 * @var Flipset_SEO
	 */
	public $seo;

	/**
	 * PDF accessibility flags.
	 *
	 * @var Flipset_A11y
	 */
	public $a11y;

	/**
	 * Translation and optimizer compatibility.
	 *
	 * @var Flipset_Compat
	 */
	public $compat;

	/**
	 * Page builder integrations.
	 *
	 * @var Flipset_Builders
	 */
	public $builders;

	/**
	 * Front-end PDF library.
	 *
	 * @var Flipset_Library
	 */
	public $library;

	/**
	 * PDF categories and tags.
	 *
	 * @var Flipset_Terms
	 */
	public $terms;

	/**
	 * Read-only REST endpoint for the library.
	 *
	 * @var Flipset_REST
	 */
	public $rest;

	/**
	 * REST routes for saved embeds and PDF documents.
	 *
	 * @var Flipset_REST_Admin
	 */
	public $rest_admin;

	/**
	 * Bulk actions on My PDFs.
	 *
	 * @var Flipset_Bulk
	 */
	public $bulk;

	/**
	 * Settings export and import.
	 *
	 * @var Flipset_Transfer
	 */
	public $transfer;

	/**
	 * Setup wizard on the Welcome screen.
	 *
	 * @var Flipset_Setup
	 */
	public $setup;

	/**
	 * Switch from other PDF plugins.
	 *
	 * @var Flipset_Switch
	 */
	public $switcher;

	/**
	 * Site Health checks.
	 *
	 * @var Flipset_Health
	 */
	public $health;

	/**
	 * Saved embeds.
	 *
	 * @var Flipset_Embeds
	 */
	public $embeds;

	/**
	 * Block registration.
	 *
	 * @var Flipset_Block
	 */
	public $block;

	/**
	 * PDF URL auto-embeds.
	 *
	 * @var Flipset_Autoembed
	 */
	public $autoembed;

	/**
	 * Admin screens.
	 *
	 * @var Flipset_Admin
	 */
	public $admin;

	/**
	 * Welcome screen.
	 *
	 * @var Flipset_Welcome
	 */
	public $welcome;

	/**
	 * Flipset Pro screen and Welcome card, while Pro is not active.
	 *
	 * @var Flipset_Admin_Pro
	 */
	public $pro_info;

	/**
	 * The admin review notice.
	 *
	 * @var Flipset_Review
	 */
	public $review;

	/**
	 * The shared plugin instance, created on first use.
	 *
	 * @return Flipset
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * URL of a plugin script or stylesheet, minified when a build is present.
	 *
	 * `npm run build` writes flipset-viewer.min.js (and .min.css) with a source map next
	 * to each readable file. The release zip always has them; a git checkout has them
	 * only after a build. The readable file is used when no minified one exists, and
	 * whenever SCRIPT_DEBUG is on.
	 *
	 * @param string $relative Path from the plugin folder, e.g. 'assets/js/flipset-viewer.js'.
	 * @return string
	 */
	public static function asset_url( $relative ) {
		$relative = ltrim( (string) $relative, '/' );
		$debug    = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG;
		if ( ! $debug && preg_match( '/^(assets\/(?:js|css)\/[a-z0-9-]+)\.(js|css)$/', $relative, $m ) ) {
			$min = $m[1] . '.min.' . $m[2];
			if ( file_exists( FLIPSET_DIR . $min ) ) {
				return FLIPSET_URL . $min;
			}
		}
		return FLIPSET_URL . $relative;
	}

	/**
	 * Create the components; use Flipset::instance() instead.
	 */
	private function __construct() {
		$this->viewer     = new Flipset_Viewer();
		$this->thumbnails = new Flipset_Thumbnails();
		$this->seo        = new Flipset_SEO();
		$this->a11y       = new Flipset_A11y();
		$this->compat     = new Flipset_Compat();
		$this->builders   = new Flipset_Builders();
		$this->library    = new Flipset_Library();
		$this->terms      = new Flipset_Terms();
		$this->rest       = new Flipset_REST();
		$this->rest_admin = new Flipset_REST_Admin();
		$this->bulk       = new Flipset_Bulk();
		$this->transfer   = new Flipset_Transfer();
		$this->setup      = new Flipset_Setup();
		$this->switcher   = new Flipset_Switch();
		$this->health     = new Flipset_Health();
		$this->embeds     = new Flipset_Embeds();
		$this->block      = new Flipset_Block();
		$this->autoembed  = new Flipset_Autoembed();
		$this->admin      = new Flipset_Admin();
		$this->welcome    = new Flipset_Welcome();
		$this->pro_info   = new Flipset_Admin_Pro();
		$this->review     = new Flipset_Review();
	}

	/**
	 * Wire everything up. Runs on `plugins_loaded` (see flipset.php) so
	 * that by this point any add-on — if installed — has already fired
	 * `flipset/pro_loaded` and Flipset_Loader::is_pro_active() is
	 * reliable everywhere below.
	 */
	public function run() {
		add_action( 'init', array( $this, 'load_translations' ), 0 );
		add_action( 'change_locale', array( $this, 'load_translations' ) );

		$this->embeds->init();
		$this->viewer->init();
		$this->thumbnails->init();
		$this->seo->init();
		$this->a11y->init();
		$this->compat->init();
		$this->builders->init();
		$this->terms->init();
		$this->library->init();
		$this->rest->init();
		$this->rest_admin->init();
		$this->bulk->init();
		$this->transfer->init();
		$this->setup->init();
		$this->switcher->init();
		$this->health->init();
		$this->block->init();
		$this->autoembed->init();

		if ( is_admin() ) {
			$this->admin->init();
			$this->welcome->init();
			$this->pro_info->init();
			$this->review->init();
		}

		/**
		 * Action: flipset/loaded
		 *
		 * Fires once the free plugin has fully booted. Add-ons can
		 * use this instead of their own plugins_loaded if they need
		 * Flipset's classes to already exist.
		 */
		do_action( 'flipset/loaded' );
	}

	/**
	 * Load the bundled translations next to the WordPress.org language pack.
	 *
	 * WordPress reads only one of the two, so an older pack would leave the
	 * newest strings in English. The file loaded first wins: the pack, which
	 * the community reviews, and ours fills in what it lacks.
	 */
	public function load_translations() {
		$locale = determine_locale();
		foreach ( array( WP_LANG_DIR . '/plugins/', FLIPSET_DIR . 'languages/' ) as $dir ) {
			$file = $dir . 'flipset-' . $locale . '.mo';
			if ( is_readable( $file ) ) {
				load_textdomain( 'flipset', $file, $locale );
			}
		}
	}
}
