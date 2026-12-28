<?php
/**
 * Flipset_Admin
 *
 * Top-level Flipset menu: Dashboard (home), Embed a PDF, Document Gallery, My PDFs
 * and Settings. This class owns the menu, the shared constants and the hooks; each
 * screen lives in its own class under includes/admin/. Settings still owns Viewer
 * Defaults via the Settings API (PAGE_SLUG), so add-ons can keep adding fields there.
 *
 * PAGE_SLUG stays `flipset-settings` because add-on settings
 * sections parent off it.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu and hooks. The screens are Flipset_Admin_Dashboard, Flipset_Admin_Builder,
 * Flipset_Admin_Gallery, Flipset_Admin_Documents and Flipset_Admin_Settings_Page.
 */
class Flipset_Admin {

	/**
	 * Settings API option group for this screen. Add-ons
	 * must register_setting() against this same group so the single
	 * settings_fields() call in render_settings_page() covers every
	 * option on the page. Store add-on data under a *different* option
	 * name — this class's sanitize_settings() only ever writes
	 * OPTION_NAME and must not see or clobber add-on options.
	 */
	const OPTION_GROUP  = 'flipset_settings_group';
	const OPTION_NAME   = 'flipset_settings';
	const PAGE_SLUG     = 'flipset-settings';
	const BUILDER_SLUG  = 'flipset-shortcode-builder';
	const SETTINGS_SLUG = 'flipset-viewer-settings';
	const DOCS_SLUG     = 'flipset-documents';
	const GALLERY_SLUG  = 'flipset-gallery';

	/**
	 * Hidden field that only the Settings screen form posts. Checkboxes are
	 * absent from a POST when unticked, so the sanitizer needs an explicit
	 * signal to tell "user unticked it" from "this update didn't mention it".
	 */
	const FORM_MARKER = '_flipset_form';

	/**
	 * Admin styles and scripts.
	 *
	 * @var Flipset_Admin_Assets
	 */
	public $assets;

	/**
	 * The flipset_settings option.
	 *
	 * @var Flipset_Admin_Settings
	 */
	public $settings;

	/**
	 * Flipset → Dashboard.
	 *
	 * @var Flipset_Admin_Dashboard
	 */
	public $dashboard;

	/**
	 * Flipset → Embed a PDF.
	 *
	 * @var Flipset_Admin_Builder
	 */
	public $builder;

	/**
	 * Flipset → Document Gallery.
	 *
	 * @var Flipset_Admin_Gallery
	 */
	public $gallery;

	/**
	 * Flipset → My PDFs.
	 *
	 * @var Flipset_Admin_Documents
	 */
	public $documents;

	/**
	 * Flipset → Settings.
	 *
	 * @var Flipset_Admin_Settings_Page
	 */
	public $settings_page;

	/**
	 * Create the screens. Nothing is hooked until init().
	 */
	public function __construct() {
		$this->assets        = new Flipset_Admin_Assets();
		$this->settings      = new Flipset_Admin_Settings();
		$this->dashboard     = new Flipset_Admin_Dashboard();
		$this->builder       = new Flipset_Admin_Builder();
		$this->gallery       = new Flipset_Admin_Gallery();
		$this->documents     = new Flipset_Admin_Documents();
		$this->settings_page = new Flipset_Admin_Settings_Page();
	}

	/**
	 * Register the admin menu, settings, assets and AJAX hooks.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_menu', array( $this, 'move_settings_last' ), 90 );
		// The menu is printed after admin_head, and access to a page is checked before it.
		add_action( 'admin_head', array( $this, 'hide_settings_pages' ) );
		add_filter( 'submenu_file', array( $this, 'highlight_settings' ) );
		add_action( 'admin_init', array( $this->settings, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this->assets, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_flipset_mark_setup_copied', array( $this->dashboard, 'ajax_mark_setup_copied' ) );
		add_action( 'wp_ajax_flipset_create_test_page', array( $this->dashboard, 'ajax_create_test_page' ) );
		add_action( 'wp_ajax_flipset_create_gallery_page', array( $this->gallery, 'ajax_create_gallery_page' ) );
		add_action( 'wp_ajax_flipset_settings_preview', array( $this->settings_page, 'ajax_settings_preview' ) );
		add_action( 'wp_ajax_flipset_dismiss_library_notice', array( $this, 'ajax_dismiss_library_notice' ) );
		add_action( 'admin_notices', array( $this, 'render_library_notice' ) );
		// Invalidate the embed-count cache whenever a post is saved, trashed,
		// restored, or deleted so the Dashboard metric stays accurate without
		// waiting for the 5-minute TTL. count_embeds() only counts
		// publish/draft/private posts, so trash/untrash need their own hooks —
		// save_post does not reliably fire for those status transitions.
		add_action( 'save_post', array( $this, 'flush_embed_count_cache' ) );
		add_action( 'delete_post', array( $this, 'flush_embed_count_cache' ) );
		add_action( 'trashed_post', array( $this, 'flush_embed_count_cache' ) );
		add_action( 'untrashed_post', array( $this, 'flush_embed_count_cache' ) );
	}

	/**
	 * Screens reached from Flipset → Settings, by menu slug.
	 *
	 * @return string[] Slug => label. Settings itself comes first.
	 */
	public static function settings_pages() {
		$pages = array(
			self::SETTINGS_SLUG   => __( 'Viewer', 'flipset' ),
			Flipset_Switch::SLUG  => __( 'Switch from another plugin', 'flipset' ),
			Flipset_Welcome::SLUG => __( 'Welcome & what\'s new', 'flipset' ),
		);

		/**
		 * Filter: flipset/settings_pages. Documented in docs/HOOKS.md.
		 *
		 * @param string[] $pages Menu slug => label.
		 */
		return array_filter( array_map( 'strval', (array) apply_filters( 'flipset/settings_pages', $pages ) ) );
	}

	/**
	 * Print the row of links between the Settings screens.
	 *
	 * @param string $current Slug of the screen being shown.
	 */
	public static function settings_nav( $current ) {
		?>
		<nav class="fa-subnav" aria-label="<?php esc_attr_e( 'Settings screens', 'flipset' ); ?>">
			<?php foreach ( self::settings_pages() as $slug => $label ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"<?php echo $slug === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * Put Settings after the screens that people use every day.
	 */
	public function move_settings_last() {
		$item = remove_submenu_page( self::PAGE_SLUG, self::SETTINGS_SLUG );
		if ( $item ) {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- orders this plugin's own submenu.
			$GLOBALS['submenu'][ self::PAGE_SLUG ][] = $item;
		}
	}

	/**
	 * Keep the screens that Settings links to out of the menu. Their addresses keep working.
	 */
	public function hide_settings_pages() {
		foreach ( array_keys( self::settings_pages() ) as $slug ) {
			if ( self::SETTINGS_SLUG !== $slug ) {
				remove_submenu_page( self::PAGE_SLUG, $slug );
			}
		}
	}

	/**
	 * Mark Settings as the current menu item on the screens it links to.
	 *
	 * @param string|null $submenu_file Current submenu item.
	 * @return string|null
	 */
	public function highlight_settings( $submenu_file ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen is open.
		return '' !== $page && array_key_exists( $page, self::settings_pages() ) ? self::SETTINGS_SLUG : $submenu_file;
	}

	/**
	 * Delete the cached embed count so the Dashboard stat is recalculated on
	 * the next page load. Called on save_post and delete_post.
	 */
	public function flush_embed_count_cache() {
		wp_cache_delete( 'embed_count', 'flipset' );
	}

	/**
	 * Add the Flipset menu and its subpages.
	 */
	public function add_settings_page() {
		add_menu_page(
			__( 'Flipset', 'flipset' ),
			__( 'Flipset', 'flipset' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this->dashboard, 'render_dashboard' ),
			'dashicons-media-document',
			58
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Flipset Dashboard', 'flipset' ),
			__( 'Dashboard', 'flipset' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this->dashboard, 'render_dashboard' )
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Embed a PDF', 'flipset' ),
			__( 'Embed a PDF', 'flipset' ),
			'manage_options',
			self::BUILDER_SLUG,
			array( $this->builder, 'render_builder_page' )
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Document Gallery', 'flipset' ),
			__( 'Document Gallery', 'flipset' ),
			'manage_options',
			self::GALLERY_SLUG,
			array( $this->gallery, 'render_gallery_page' )
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'My PDFs', 'flipset' ),
			__( 'My PDFs', 'flipset' ),
			'manage_options',
			self::DOCS_SLUG,
			array( $this->documents, 'render_documents_page' )
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Flipset Settings', 'flipset' ),
			__( 'Settings', 'flipset' ),
			'manage_options',
			self::SETTINGS_SLUG,
			array( $this->settings_page, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue the admin styles and scripts on the Flipset screens.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public function enqueue_admin_assets( $hook ) {
		$this->assets->enqueue_admin_assets( $hook );
	}

	/**
	 * Clean a submitted flipset_settings array (see Flipset_Admin_Settings).
	 *
	 * @param array $input Submitted settings.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		return $this->settings->sanitize_settings( $input );
	}

	/**
	 * Questions and answers shown on the My PDFs and welcome screens.
	 *
	 * @return array
	 */
	public static function faq_items() {
		return Flipset_Admin_Help::faq_items();
	}

	/**
	 * Print a FAQ list.
	 *
	 * @param array $items      Items from faq_items().
	 * @param bool  $open_first Open the first answer.
	 */
	public static function render_faq_list( $items, $open_first = false ) {
		Flipset_Admin_Help::render_faq_list( $items, $open_first );
	}

	/**
	 * Feature cards shown on the My PDFs and welcome screens.
	 *
	 * @return array
	 */
	public static function feature_cards() {
		return Flipset_Admin_Help::feature_cards();
	}

	/**
	 * One-time notice for sites that already used an earlier version: a gallery lists every Media
	 * Library PDF unless the PDFs are chosen. Not shown on a new install. Shown on the Dashboard,
	 * Document Gallery and My PDFs until the administrator dismisses it.
	 *
	 * @return void
	 */
	public function render_library_notice() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin screen routing.
		if ( ! in_array( $page, array( self::PAGE_SLUG, self::GALLERY_SLUG, self::DOCS_SLUG ), true ) ) {
			return;
		}
		// A brand-new site never knew the older behaviour, so there is nothing to tell it.
		if ( get_option( 'flipset_fresh_install' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) || get_user_meta( get_current_user_id(), 'flipset_library_notice_dismissed', true ) ) {
			return;
		}

		$gallery_url = admin_url( 'admin.php?page=' . self::GALLERY_SLUG );
		?>
		<div class="notice notice-info is-dismissible flipset-library-notice">
			<p>
				<?php esc_html_e( 'Good to know: a Flipset gallery shows every PDF in your Media Library, unless you choose which ones.', 'flipset' ); ?>
			</p>
			<p>
				<?php if ( self::GALLERY_SLUG !== $page ) : ?>
					<a class="button button-secondary" href="<?php echo esc_url( $gallery_url ); ?>"><?php esc_html_e( 'Choose which PDFs', 'flipset' ); ?></a>
				<?php endif; ?>
				<button type="button" class="button-link flipset-library-notice-dismiss"><?php esc_html_e( 'Got it', 'flipset' ); ?></button>
			</p>
		</div>
		<?php
	}

	/**
	 * AJAX: dismiss the library notice for the current user.
	 *
	 * @return void
	 */
	public function ajax_dismiss_library_notice() {
		check_ajax_referer( 'flipset_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		update_user_meta( get_current_user_id(), 'flipset_library_notice_dismissed', 1 );
		wp_send_json_success();
	}
}
