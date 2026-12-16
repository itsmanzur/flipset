<?php
/**
 * Flipset_Admin
 *
 * Top-level Flipset menu: Dashboard (home) + Settings. Dashboard is
 * the interactive shell — setup checklist and embed builder. Settings still owns Viewer Defaults via the Settings
 * API (PAGE_SLUG), so add-ons can keep adding fields there.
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
 * Admin screens: dashboard, shortcode builder, documents, viewer settings and their AJAX handlers.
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
	 * Register the admin menu, settings, assets and AJAX hooks.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_flipset_mark_setup_copied', array( $this, 'ajax_mark_setup_copied' ) );
		add_action( 'wp_ajax_flipset_create_test_page', array( $this, 'ajax_create_test_page' ) );
		add_action( 'wp_ajax_flipset_create_gallery_page', array( $this, 'ajax_create_gallery_page' ) );
		add_action( 'wp_ajax_flipset_settings_preview', array( $this, 'ajax_settings_preview' ) );
		add_action( 'wp_ajax_flipset_dismiss_welcome', array( $this, 'ajax_dismiss_welcome' ) );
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
			array( $this, 'render_dashboard' ),
			'dashicons-media-document',
			58
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Flipset Dashboard', 'flipset' ),
			__( 'Dashboard', 'flipset' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Embed a PDF', 'flipset' ),
			__( 'Embed a PDF', 'flipset' ),
			'manage_options',
			self::BUILDER_SLUG,
			array( $this, 'render_builder_page' )
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Document Gallery', 'flipset' ),
			__( 'Document Gallery', 'flipset' ),
			'manage_options',
			self::GALLERY_SLUG,
			array( $this, 'render_gallery_page' )
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'My PDFs', 'flipset' ),
			__( 'My PDFs', 'flipset' ),
			'manage_options',
			self::DOCS_SLUG,
			array( $this, 'render_documents_page' )
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Flipset Settings', 'flipset' ),
			__( 'Settings', 'flipset' ),
			'manage_options',
			self::SETTINGS_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue the admin styles and scripts on the Flipset screens.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public function enqueue_admin_assets( $hook ) {
		$page         = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin screen routing.
		$is_dashboard = ( self::PAGE_SLUG === $page || 'toplevel_page_' . self::PAGE_SLUG === $hook );
		$is_builder   = ( self::BUILDER_SLUG === $page || self::PAGE_SLUG . '_page_' . self::BUILDER_SLUG === $hook || 'flipset_page_' . self::BUILDER_SLUG === $hook );
		$is_settings  = ( self::SETTINGS_SLUG === $page || self::PAGE_SLUG . '_page_' . self::SETTINGS_SLUG === $hook );
		$is_docs      = ( self::DOCS_SLUG === $page || self::PAGE_SLUG . '_page_' . self::DOCS_SLUG === $hook || 'flipset_page_' . self::DOCS_SLUG === $hook );
		$is_gallery   = ( self::GALLERY_SLUG === $page || self::PAGE_SLUG . '_page_' . self::GALLERY_SLUG === $hook || 'flipset_page_' . self::GALLERY_SLUG === $hook );

		if ( ! $is_dashboard && ! $is_builder && ! $is_settings && ! $is_docs && ! $is_gallery ) {
			return;
		}

		// Shared admin design system: tokens + fa-* components, used by every Flipset screen.
		wp_enqueue_style(
			'flipset-admin-ui',
			Flipset::asset_url( 'assets/css/flipset-admin-ui.css' ),
			array(),
			$this->asset_ver( 'assets/css/flipset-admin-ui.css' )
		);

		wp_enqueue_style(
			'flipset-admin',
			Flipset::asset_url( 'assets/css/flipset-admin.css' ),
			array( 'flipset-admin-ui' ),
			$this->asset_ver( 'assets/css/flipset-admin.css' )
		);

		if ( $is_dashboard ) {
			wp_enqueue_style(
				'flipset-dashboard',
				Flipset::asset_url( 'assets/css/flipset-dashboard.css' ),
				array( 'flipset-admin-ui' ),
				$this->asset_ver( 'assets/css/flipset-dashboard.css' )
			);
		}

		if ( $is_settings ) {
			wp_enqueue_style(
				'flipset-settings',
				Flipset::asset_url( 'assets/css/flipset-settings.css' ),
				array( 'flipset-admin-ui' ),
				$this->asset_ver( 'assets/css/flipset-settings.css' )
			);
		}

		if ( $is_docs ) {
			wp_enqueue_style(
				'flipset-docs',
				Flipset::asset_url( 'assets/css/flipset-docs.css' ),
				array( 'flipset-admin-ui' ),
				$this->asset_ver( 'assets/css/flipset-docs.css' )
			);
		}

		if ( $is_settings || $is_builder || $is_gallery ) {
			wp_enqueue_style(
				'flipset-viewer',
				Flipset::asset_url( 'assets/css/flipset-viewer.css' ),
				array(),
				$this->asset_ver( 'assets/css/flipset-viewer.css' )
			);
			Flipset_Viewer::register_pdfjs();
			wp_enqueue_script( 'flipset-pdfjs' );
			wp_enqueue_script(
				'flipset-viewer',
				Flipset::asset_url( 'assets/js/flipset-viewer.js' ),
				array( 'flipset-pdfjs' ),
				$this->asset_ver( 'assets/js/flipset-viewer.js' ),
				true
			);
			wp_localize_script(
				'flipset-viewer',
				'FlipsetConfig',
				array(
					'workerSrc' => FLIPSET_URL . 'assets/vendor/pdfjs/pdf.worker.min.js',
					'isPro'     => Flipset_Loader::is_pro_active(),
					'i18n'      => Flipset_Viewer::viewer_i18n(),
				)
			);
		}

		if ( $is_gallery ) {
			// The Document Gallery preview prints the real library markup, so it needs the library styles and script.
			wp_enqueue_style(
				'flipset-library',
				Flipset::asset_url( 'assets/css/flipset-library.css' ),
				array( 'flipset-viewer' ),
				$this->asset_ver( 'assets/css/flipset-library.css' )
			);
			wp_enqueue_script(
				'flipset-library',
				Flipset::asset_url( 'assets/js/flipset-library.js' ),
				array( 'flipset-viewer' ),
				$this->asset_ver( 'assets/js/flipset-library.js' ),
				true
			);
		}

		if ( $is_docs && current_user_can( 'upload_files' ) ) {
			Flipset_Viewer::register_pdfjs();
			wp_enqueue_script( 'flipset-pdfjs' );
			wp_enqueue_script(
				'flipset-thumbnail-gen',
				Flipset::asset_url( 'assets/js/flipset-thumbnail-gen.js' ),
				array( 'flipset-pdfjs' ),
				$this->asset_ver( 'assets/js/flipset-thumbnail-gen.js' ),
				true
			);
			wp_localize_script(
				'flipset-thumbnail-gen',
				'FlipsetThumbGen',
				array(
					'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
					'nonce'     => wp_create_nonce( 'flipset_admin' ),
					'workerSrc' => FLIPSET_URL . 'assets/vendor/pdfjs/pdf.worker.min.js',
					'maxPages'  => 40,
					'maxChars'  => 80000,
					'i18n'      => array(
						'indexed'      => __( 'Searchable', 'flipset' ),
						'noText'       => __( 'Image only', 'flipset' ),
						'tagged'       => __( 'Good', 'flipset' ),
						'untagged'     => __( 'Can improve', 'flipset' ),
						'untaggedHint' => __( 'Blind visitors may find this PDF hard to follow. To improve it, save the PDF again from Word, InDesign or Acrobat with the "tagged PDF" option on.', 'flipset' ),
						'taggedHint'   => __( 'Good. Screen readers can follow this PDF.', 'flipset' ),
						'indexedHint'  => __( 'Done. The search on your site can find words inside this PDF.', 'flipset' ),
						'noTextHint'   => __( 'This PDF is a picture of pages, with no text to search.', 'flipset' ),
					),
				)
			);
		}

		if ( $is_dashboard || $is_docs || $is_builder ) {
			wp_enqueue_media();
		}

		wp_enqueue_script(
			'flipset-admin',
			Flipset::asset_url( 'assets/js/flipset-admin.js' ),
			array(),
			$this->asset_ver( 'assets/js/flipset-admin.js' ),
			true
		);

		wp_localize_script(
			'flipset-admin',
			'FlipsetAdmin',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'flipset_admin' ),
				'i18n'        => array(
					'selectPdf'       => __( 'Select PDF', 'flipset' ),
					'usePdf'          => __( 'Use this PDF', 'flipset' ),
					'copied'          => __( 'Copied!', 'flipset' ),
					'copiedToast'     => __( 'Shortcode copied', 'flipset' ),
					'codeCopied'      => __( 'Code snippet copied to clipboard', 'flipset' ),
					'dismissed'       => __( 'Dismissed', 'flipset' ),
					/* translators: 1: completed steps, 2: total steps. */
					'stepsComplete'   => __( '%1$s of %2$s steps complete', 'flipset' ),
					'setupDone'       => __( 'You are set. New PDFs go in My PDFs or the Media Library.', 'flipset' ),
					'dropHint'        => __( 'Drop a PDF to embed it', 'flipset' ),
					'uploading'       => __( 'Uploading…', 'flipset' ),
					'creating'        => __( 'Creating page…', 'flipset' ),
					'testPageReady'   => __( 'Test page ready', 'flipset' ),
					'createFail'      => __( 'Could not create the test page.', 'flipset' ),
					'copyShortcode'   => __( 'Copy shortcode', 'flipset' ),
					'notPdf'          => __( 'Please drop a PDF file.', 'flipset' ),
					'uploadFail'      => __( 'Upload failed. Try the Media Library.', 'flipset' ),
					'presetApplied'   => __( 'Preset applied', 'flipset' ),
					'selectPdfFirst'  => __( 'Please select a PDF file.', 'flipset' ),
					'previewEmpty'    => __( 'Select or upload a PDF above to see live interactive preview.', 'flipset' ),
					'saving'          => __( 'Saving…', 'flipset' ),
					'updateEmbed'     => __( 'Update this embed', 'flipset' ),
					'savedCopiedBtn'  => __( '✓ Saved! Copied', 'flipset' ),
					/* translators: %s: shortcode that was copied. */
					'toastSaved'      => __( 'Saved! %s copied to clipboard.', 'flipset' ),
					'saveFailed'      => __( 'Could not save embed.', 'flipset' ),
					'testPageFailed'  => __( 'Could not create test page.', 'flipset' ),
					/* translators: %s: text that was copied. */
					'copiedItem'      => __( 'Copied: %s', 'flipset' ),
					'embedDuplicated' => __( 'Embed duplicated successfully.', 'flipset' ),
					'duplicateFailed' => __( 'Could not duplicate embed.', 'flipset' ),
					/* translators: %s: embed ID. */
					'confirmDelete'   => __( 'Are you sure you want to delete this embed? Any shortcode using id="%s" will no longer work.', 'flipset' ),
					/* translators: 1: embed ID, 2: number of places that show it. */
					'confirmDeleteUsed' => __( 'Embed %1$s is used in %2$s places. They will stop showing the PDF. Delete it anyway?', 'flipset' ),
					'embedDeleted'    => __( 'Embed deleted.', 'flipset' ),
					'deleteFailed'    => __( 'Could not delete embed.', 'flipset' ),
					'selectCover'     => __( 'Choose a cover image', 'flipset' ),
					'useCover'        => __( 'Use as cover', 'flipset' ),
					'coverSaved'      => __( 'Cover updated', 'flipset' ),
					'coverReset'      => __( 'Cover reset to the first page', 'flipset' ),
					'coverFailed'     => __( 'Could not change the cover.', 'flipset' ),
					'bulkWorking'     => __( 'Applying…', 'flipset' ),
					'bulkFailed'      => __( 'Could not apply the change.', 'flipset' ),
					'hideLibrary'     => __( 'Hide from gallery', 'flipset' ),
					'showLibrary'     => __( 'Show in gallery', 'flipset' ),
					'libraryHidden'   => __( 'Hidden from the library', 'flipset' ),
					'libraryShown'    => __( 'Shown in the library again', 'flipset' ),
					'libraryFailed'   => __( 'Could not change the library setting.', 'flipset' ),
					'previewFailed'   => __( 'Could not load the preview.', 'flipset' ),
					'galleryPickOne'  => __( 'Tick at least one PDF to see the gallery.', 'flipset' ),
					/* translators: %s: number of PDFs ticked. */
					'galleryCount'    => __( '%s selected', 'flipset' ),
					'pageCreated'     => __( 'A draft page was created.', 'flipset' ),
					'editPage'        => __( 'Edit the page', 'flipset' ),
					'previewPage'     => __( 'Preview it', 'flipset' ),
					'pageFailed'      => __( 'Could not create the page.', 'flipset' ),
					/* translators: %s: number of PDFs ticked. */
					'docsPicked'      => __( '%s selected', 'flipset' ),
				),
				'uploadNonce' => wp_create_nonce( 'media-form' ),
				'canUpload'   => current_user_can( 'upload_files' ),
			)
		);

		if ( $is_settings ) {
			wp_enqueue_script(
				'flipset-settings',
				Flipset::asset_url( 'assets/js/flipset-settings.js' ),
				array( 'flipset-viewer' ),
				$this->asset_ver( 'assets/js/flipset-settings.js' ),
				true
			);
			wp_localize_script(
				'flipset-settings',
				'FlipsetSettings',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'flipset_admin' ),
					'i18n'    => array(
						/* translators: 1: number of switches turned on, 2: number of switches in the section. */
						'countOn'      => __( '%1$s/%2$s on', 'flipset' ),
						'saved'        => __( 'Settings saved', 'flipset' ),
						'confirmReset' => __( 'Reset this section to the default values? Nothing is saved until you click Save changes.', 'flipset' ),
						'confirmImport' => __( 'Replace the current settings with the ones in this file?', 'flipset' ),
						'previewFail'  => __( 'Could not load the preview.', 'flipset' ),
						/* translators: %s: configured viewer height, for example 600px. */
						'heightChip'   => __( 'Height %s · scaled to fit', 'flipset' ),
						'loading'      => __( 'Loading preview…', 'flipset' ),
					),
				)
			);
		}
	}

	/**
	 * Asset version query. With WP_DEBUG on, the file's modification time is
	 * added so edited admin assets are never served from the browser cache.
	 *
	 * @param string $relative Path inside the plugin, e.g. assets/css/flipset-docs.css.
	 * @return string
	 */
	private function asset_ver( $relative ) {
		$file = FLIPSET_DIR . ltrim( $relative, '/' );
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && file_exists( $file ) ) {
			return FLIPSET_VERSION . '.' . filemtime( $file );
		}
		return FLIPSET_VERSION;
	}

	/**
	 * Register the settings option with its sections and fields.
	 */
	public function register_settings() {
		register_setting( self::OPTION_GROUP, self::OPTION_NAME, array( $this, 'sanitize_settings' ) );

		add_settings_section(
			'flipset_general',
			__( 'Viewer Defaults', 'flipset' ),
			'__return_false',
			self::PAGE_SLUG
		);

		add_settings_field(
			'default_width',
			__( 'Default width', 'flipset' ),
			array( $this, 'field_default_width' ),
			self::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'default_height',
			__( 'Default height', 'flipset' ),
			array( $this, 'field_default_height' ),
			self::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'allow_download',
			__( 'Download button', 'flipset' ),
			array( $this, 'field_allow_download' ),
			self::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'allow_print',
			__( 'Print button', 'flipset' ),
			array( $this, 'field_allow_print' ),
			self::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'default_theme',
			__( 'Default theme', 'flipset' ),
			array( $this, 'field_default_theme' ),
			self::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'lazy_loading',
			__( 'Lazy loading', 'flipset' ),
			array( $this, 'field_lazy_loading' ),
			self::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'poster_mode',
			__( 'Poster mode', 'flipset' ),
			array( $this, 'field_poster_mode' ),
			self::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'show_branding',
			__( 'Credit link', 'flipset' ),
			array( $this, 'field_show_branding' ),
			self::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_section(
			'flipset_toolbar',
			__( 'Toolbar Controls', 'flipset' ),
			array( $this, 'section_toolbar' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'allow_search',
			__( 'Search in document', 'flipset' ),
			array( $this, 'field_allow_search' ),
			self::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_field(
			'allow_theme',
			__( 'Theme switcher', 'flipset' ),
			array( $this, 'field_allow_theme' ),
			self::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_field(
			'allow_share',
			__( 'Share button', 'flipset' ),
			array( $this, 'field_allow_share' ),
			self::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_field(
			'allow_shortcuts',
			__( 'Keyboard shortcuts guide', 'flipset' ),
			array( $this, 'field_allow_shortcuts' ),
			self::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_field(
			'allow_fullscreen',
			__( 'Full screen button', 'flipset' ),
			array( $this, 'field_allow_fullscreen' ),
			self::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_field(
			'allow_presentation',
			__( 'Presentation button', 'flipset' ),
			array( $this, 'field_allow_presentation' ),
			self::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_section(
			'flipset_discover',
			__( 'Search and sharing', 'flipset' ),
			array( $this, 'section_discover' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'index_pdf_text',
			__( 'Site search', 'flipset' ),
			array( $this, 'field_index_pdf_text' ),
			self::PAGE_SLUG,
			'flipset_discover'
		);

		add_settings_field(
			'social_preview',
			__( 'Social preview', 'flipset' ),
			array( $this, 'field_social_preview' ),
			self::PAGE_SLUG,
			'flipset_discover'
		);

		add_settings_field(
			'check_pdf_a11y',
			__( 'Accessibility tags', 'flipset' ),
			array( $this, 'field_check_pdf_a11y' ),
			self::PAGE_SLUG,
			'flipset_discover'
		);

		add_settings_field(
			'autoembed_url',
			__( 'Direct PDF auto-embed', 'flipset' ),
			array( $this, 'field_autoembed_url' ),
			self::PAGE_SLUG,
			'flipset_discover'
		);

		add_settings_field(
			'embed_attachment_pages',
			__( 'Attachment pages', 'flipset' ),
			array( $this, 'field_embed_attachment_pages' ),
			self::PAGE_SLUG,
			'flipset_discover'
		);
	}

	/**
	 * Bound only to OPTION_NAME (`flipset_settings`). Returning a fresh
	 * array of free-plugin keys means extra POST keys cannot persist
	 * here, and a separately registered option such as
	 * `flipset_pro_settings` is never read or written.
	 *
	 * @param mixed $input Raw submitted option value.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$existing = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		// Only the Settings screen posts the marker. Every other write
		// (activation, AJAX, add-ons, the add_option() re-run of this
		// callback) is programmatic: keys it omits keep their current value,
		// or their default when never stored, instead of turning off.
		$is_form = ! empty( $input[ self::FORM_MARKER ] );

		$flag_defaults = $this->flag_defaults();

		$valid_themes = array( 'light', 'dark', 'sepia', 'contrast', 'auto' );
		$theme        = isset( $input['default_theme'] ) && in_array( $input['default_theme'], $valid_themes, true )
			? $input['default_theme']
			: ( $existing['default_theme'] ?? 'light' );

		$clean = array(
			'default_width'     => isset( $input['default_width'] ) ? $this->sanitize_css_dimension( $input['default_width'], $existing['default_width'] ?? '100%' ) : ( $existing['default_width'] ?? '100%' ),
			'default_height'    => isset( $input['default_height'] ) ? $this->sanitize_css_dimension( $input['default_height'], $existing['default_height'] ?? '600px' ) : ( $existing['default_height'] ?? '600px' ),
			'default_theme'     => $theme,
			'accent_color'      => isset( $input['accent_color'] ) ? $this->sanitize_accent( $input['accent_color'], $existing['accent_color'] ?? '' ) : ( $existing['accent_color'] ?? '' ),
			'toolbar_style'     => Flipset_Viewer::toolbar_style( $input['toolbar_style'] ?? ( $existing['toolbar_style'] ?? 'dark' ) ),
			'pdf_link_selector' => isset( $input['pdf_link_selector'] ) ? $this->sanitize_link_selector( $input['pdf_link_selector'] ) : ( $existing['pdf_link_selector'] ?? '' ),
			'pdf_link_domains'  => isset( $input['pdf_link_domains'] ) ? implode( ', ', Flipset_Viewer::parse_link_domains( (string) $input['pdf_link_domains'] ) ) : ( $existing['pdf_link_domains'] ?? '' ),
		);

		foreach ( $flag_defaults as $key => $default ) {
			// 'setup_copied_shortcode' is never a form field.
			if ( $is_form && 'setup_copied_shortcode' !== $key ) {
				$clean[ $key ] = ! empty( $input[ $key ] );
			} elseif ( array_key_exists( $key, $input ) ) {
				$clean[ $key ] = ! empty( $input[ $key ] );
			} elseif ( array_key_exists( $key, $existing ) ) {
				$clean[ $key ] = ! empty( $existing[ $key ] );
			} else {
				$clean[ $key ] = $default;
			}
		}

		return $clean;
	}

	/**
	 * A CSS selector typed in Settings. It is only ever handed to Element.matches() in the browser,
	 * so this keeps it to one short line of plain text.
	 *
	 * @param mixed $value Raw value from the settings form.
	 * @return string
	 */
	private function sanitize_link_selector( $value ) {
		return substr( trim( sanitize_text_field( (string) $value ) ), 0, 300 );
	}

	/**
	 * The accent colour from Settings. Empty means the built-in blue.
	 *
	 * @param mixed  $value    Raw value, with or without a leading "#".
	 * @param string $fallback Kept when the value is not a colour.
	 * @return string
	 */
	private function sanitize_accent( $value, $fallback ) {
		$value = strtolower( trim( sanitize_text_field( (string) $value ) ) );
		if ( '' === $value ) {
			return '';
		}
		$palette = Flipset_Viewer::accent_palette( '#' . ltrim( $value, '#' ) );
		return $palette ? $palette['accent'] : (string) $fallback;
	}

	/**
	 * Validate a user-supplied CSS dimension value. Accepts common units:
	 * px, %, em, rem, vh, vw, svh, dvh, lvh. Returns $fallback on failure.
	 *
	 * @param string $value   Raw value from the settings form.
	 * @param string $fallback Fallback if the value is not a valid CSS dimension.
	 * @return string
	 */
	private function sanitize_css_dimension( $value, $fallback ) {
		$value = trim( sanitize_text_field( (string) $value ) );
		// Allow a positive number followed by a recognised CSS length unit.
		if ( preg_match( '/^\d+(\.\d+)?(px|%|em|rem|vh|vw|svh|dvh|lvh)$/', $value ) ) {
			return $value;
		}
		// Also allow bare "0" (no unit required for zero).
		if ( '0' === $value ) {
			return $value;
		}
		return $fallback;
	}

	/**
	 * Intro text of the toolbar settings section.
	 */
	public function section_toolbar() {
		echo '<p class="description">' . esc_html__( 'Enable or disable specific buttons across all embedded PDF viewers. Individual embeds can also customize controls via the "hide" attribute.', 'flipset' ) . '</p>';
	}

	/**
	 * Settings field: default theme.
	 */
	public function field_default_theme() {
		$this->render_control( 'default_theme' );
	}

	/**
	 * Settings field: show branding.
	 */
	public function field_show_branding() {
		$this->render_control( 'show_branding' );
	}

	/**
	 * Settings field: lazy loading.
	 */
	public function field_lazy_loading() {
		$this->render_control( 'lazy_loading' );
	}

	/**
	 * Settings field: poster mode.
	 */
	public function field_poster_mode() {
		$this->render_control( 'poster_mode' );
	}

	/**
	 * Settings field: allow search.
	 */
	public function field_allow_search() {
		$this->render_control( 'allow_search' );
	}

	/**
	 * Settings field: allow theme switching.
	 */
	public function field_allow_theme() {
		$this->render_control( 'allow_theme' );
	}

	/**
	 * Settings field: allow share.
	 */
	public function field_allow_share() {
		$this->render_control( 'allow_share' );
	}

	/**
	 * Settings field: allow keyboard shortcuts.
	 */
	public function field_allow_shortcuts() {
		$this->render_control( 'allow_shortcuts' );
	}

	/**
	 * Settings field: allow fullscreen.
	 */
	public function field_allow_fullscreen() {
		$this->render_control( 'allow_fullscreen' );
	}

	/**
	 * Settings field: allow presentation mode.
	 */
	public function field_allow_presentation() {
		$this->render_control( 'allow_presentation' );
	}

	/**
	 * Settings field: default width.
	 */
	public function field_default_width() {
		$this->render_control( 'default_width' );
	}

	/**
	 * Settings field: default height.
	 */
	public function field_default_height() {
		$this->render_control( 'default_height' );
	}

	/**
	 * Settings field: allow download.
	 */
	public function field_allow_download() {
		$this->render_control( 'allow_download' );
	}

	/**
	 * Settings field: allow print.
	 */
	public function field_allow_print() {
		$this->render_control( 'allow_print' );
	}

	/**
	 * Settings field: index PDF text for search.
	 */
	public function field_index_pdf_text() {
		$this->render_control( 'index_pdf_text' );
	}

	/**
	 * Settings field: social preview.
	 */
	public function field_social_preview() {
		$this->render_control( 'social_preview' );
	}

	/**
	 * Settings field: PDF accessibility check.
	 */
	public function field_check_pdf_a11y() {
		$this->render_control( 'check_pdf_a11y' );
	}

	/**
	 * Settings field: auto-embed PDF URLs.
	 */
	public function field_autoembed_url() {
		$this->render_control( 'autoembed_url' );
	}

	/**
	 * Settings field: embed PDFs on attachment pages.
	 */
	public function field_embed_attachment_pages() {
		$this->render_control( 'embed_attachment_pages' );
	}

	/**
	 * Intro text of the search and sharing settings section.
	 */
	public function section_discover() {
		echo '<p class="description">' . esc_html__( 'Make embedded PDFs findable in WordPress search and nicer when a page is shared.', 'flipset' ) . '</p>';
	}

	/**
	 * Render the Flipset dashboard screen.
	 */
	public function render_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$pretty       = (bool) get_option( 'permalink_structure' );
		$pdf_count    = $this->count_pdfs();
		$page_count   = $this->count_embeds();
		$saved_embeds = Flipset_Embeds::get_all();
		$saved_count  = count( $saved_embeds );
		$recent_saved = array_slice( $saved_embeds, 0, 5 );
		$settings     = get_option( self::OPTION_NAME, array() );
		$copied       = ! empty( $settings['setup_copied_shortcode'] );
		$recent       = $this->get_recent_pdfs( 4 );
		$prefill      = ! empty( $recent[0] ) ? $recent[0] : null;
		$prefill_url  = $prefill ? $prefill['url'] : '';
		$prefill_code = $prefill_url ? sprintf( '[flipset file="%s"]', esc_url_raw( $prefill_url ) ) : '';

		$steps        = array(
			'uploaded' => $pdf_count > 0,
			'copied'   => $copied,
			'embedded' => $page_count > 0,
		);
		$done         = count( array_filter( $steps ) );
		$total_steps  = count( $steps );
		$percent      = (int) round( ( $done / $total_steps ) * 100 );
		$setup_done   = $done === $total_steps;
		$docs_url     = admin_url( 'admin.php?page=' . self::DOCS_SLUG );
		$guide_url    = admin_url( 'admin.php?page=' . self::DOCS_SLUG . '&tab=docs' );
		$settings_url = admin_url( 'admin.php?page=' . self::SETTINGS_SLUG );
		$builder_url  = admin_url( 'admin.php?page=' . self::BUILDER_SLUG );
		$gallery_url  = admin_url( 'admin.php?page=' . self::GALLERY_SLUG );
		$embeds_url   = add_query_arg( 'view', 'embeds', $builder_url );
		$open_url     = ( $prefill && ! empty( $prefill['id'] ) ) ? add_query_arg( 'pdf_id', (int) $prefill['id'], $builder_url ) : $builder_url;
		$show_welcome = ! $setup_done && ! get_user_meta( get_current_user_id(), 'flipset_welcome_dismissed', true );
		$title_attr   = $prefill ? $prefill['title'] : '';
		?>
		<div class="wrap flipset-admin fa-dash">
			<hr class="wp-header-end" />

			<div class="fa-hero">
				<div class="fa-hero__top">
					<div class="fa-hero__copy">
						<div class="fa-hero__kicker">
							<span class="fa-mark dashicons dashicons-book-alt" aria-hidden="true"></span>
							<h1 class="fa-hero__title"><?php esc_html_e( 'Flipset', 'flipset' ); ?></h1>
						</div>
						<p class="fa-hero__lede">
							<?php esc_html_e( 'Show your PDFs on your website. Nothing to sign up for, and nothing leaves your site.', 'flipset' ); ?>
						</p>
						<?php if ( ! $pretty ) : ?>
							<span class="fa-chip fa-chip--warn"><?php esc_html_e( 'Plain permalinks — share links need Post name', 'flipset' ); ?></span>
						<?php endif; ?>
					</div>
					<div class="fa-hero__side">
						<div class="fa-ring<?php echo $setup_done ? ' is-complete' : ''; ?>" id="flipset-ring-wrap">
							<svg class="fa-ring__svg" viewBox="0 0 36 36" aria-hidden="true" focusable="false">
								<defs>
									<linearGradient id="fa-ring-grad" x1="0" y1="0" x2="1" y2="1">
										<stop offset="0" style="stop-color:var(--fb-accent)" />
										<stop offset="1" style="stop-color:var(--fb-accent-2)" />
									</linearGradient>
								</defs>
								<circle class="fa-ring__track" cx="18" cy="18" r="15.5" pathLength="100" />
								<circle class="fa-ring__fill" id="flipset-ring-fg" cx="18" cy="18" r="15.5" pathLength="100" stroke-dasharray="<?php echo esc_attr( (string) $percent ); ?> 100" />
							</svg>
							<span class="fa-ring__label" id="flipset-ring-label"><?php echo esc_html( $done . '/' . $total_steps ); ?></span>
						</div>
						<div class="fa-hero__actions">
							<a class="fa-btn fa-btn--primary" href="<?php echo esc_url( $builder_url ); ?>">
								<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
								<?php esc_html_e( 'New Embed', 'flipset' ); ?>
							</a>
							<a class="fa-btn fa-btn--ghost-dark" href="<?php echo esc_url( $docs_url ); ?>">
								<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
								<?php esc_html_e( 'My PDFs', 'flipset' ); ?>
							</a>
						</div>
					</div>
				</div>
				<div class="fa-hero__divider" role="presentation"></div>
				<div class="fa-hero__quick">
					<span class="fa-hero__label"><?php esc_html_e( 'Quick actions:', 'flipset' ); ?></span>
					<div class="fa-hero__chips">
						<button type="button" class="fa-chip" id="fa-upload-trigger">
							<span aria-hidden="true">📤</span> <?php esc_html_e( 'Upload PDF', 'flipset' ); ?>
						</button>
						<input type="file" id="fa-upload-input" accept="application/pdf,.pdf" hidden />
						<a class="fa-chip" href="<?php echo esc_url( $builder_url ); ?>"><span aria-hidden="true">🧩</span> <?php esc_html_e( 'Embed a PDF', 'flipset' ); ?></a>
						<a class="fa-chip" href="<?php echo esc_url( $gallery_url ); ?>"><span aria-hidden="true">🖼️</span> <?php esc_html_e( 'Document Gallery', 'flipset' ); ?></a>
						<a class="fa-chip" href="<?php echo esc_url( $embeds_url ); ?>"><span aria-hidden="true">📁</span> <?php esc_html_e( 'Saved Embeds', 'flipset' ); ?></a>
						<a class="fa-chip" href="<?php echo esc_url( $settings_url ); ?>"><span aria-hidden="true">⚙️</span> <?php esc_html_e( 'Viewer Settings', 'flipset' ); ?></a>
						<a class="fa-chip" href="<?php echo esc_url( $guide_url ); ?>"><span aria-hidden="true">📘</span> <?php esc_html_e( 'My PDFs', 'flipset' ); ?></a>
					</div>
				</div>
			</div>

			<div class="fa-choose" role="list">
				<a class="fa-card fa-card--lift fa-choose__card" role="listitem" href="<?php echo esc_url( $builder_url ); ?>">
					<span class="fa-choose__icon dashicons dashicons-media-document" aria-hidden="true"></span>
					<span class="fa-choose__text">
						<strong><?php esc_html_e( 'Show one PDF', 'flipset' ); ?></strong>
						<span><?php esc_html_e( 'Pick a PDF, choose how it looks, then put it on a page.', 'flipset' ); ?></span>
					</span>
				</a>
				<a class="fa-card fa-card--lift fa-choose__card" role="listitem" href="<?php echo esc_url( $gallery_url ); ?>">
					<span class="fa-choose__icon dashicons dashicons-grid-view" aria-hidden="true"></span>
					<span class="fa-choose__text">
						<strong><?php esc_html_e( 'Show many PDFs', 'flipset' ); ?></strong>
						<span><?php esc_html_e( 'A searchable grid of covers. You choose which PDFs go in.', 'flipset' ); ?></span>
					</span>
				</a>
			</div>

			<?php if ( $show_welcome ) : ?>
				<div class="fa-banner" id="flipset-welcome" role="status">
					<p>
						<?php esc_html_e( 'New here? Click "Show one PDF" and follow the steps. It takes about a minute.', 'flipset' ); ?>
					</p>
					<button type="button" class="fa-banner__dismiss" id="flipset-welcome-dismiss">
						<span class="screen-reader-text"><?php esc_html_e( 'Dismiss this notice.', 'flipset' ); ?></span>
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
			<?php endif; ?>

			<div class="fa-metrics" role="list">
				<a class="fa-card fa-card--lift fa-metric" role="listitem" id="flipset-metric-pdfs" href="<?php echo esc_url( $docs_url ); ?>">
					<span class="fa-metric__icon is-indigo"><span class="dashicons dashicons-media-document" aria-hidden="true"></span></span>
					<span class="fa-metric__body">
						<span class="fa-metric__value" data-count="<?php echo esc_attr( (string) $pdf_count ); ?>"><?php echo esc_html( (string) $pdf_count ); ?></span>
						<span class="fa-metric__label"><?php esc_html_e( 'PDFs', 'flipset' ); ?></span>
					</span>
					<span class="fa-metric__link" aria-hidden="true"><?php esc_html_e( 'View', 'flipset' ); ?> &rarr;</span>
				</a>
				<a class="fa-card fa-card--lift fa-metric" role="listitem" id="flipset-metric-embeds" href="<?php echo esc_url( $embeds_url ); ?>">
					<span class="fa-metric__icon is-violet"><span class="dashicons dashicons-portfolio" aria-hidden="true"></span></span>
					<span class="fa-metric__body">
						<span class="fa-metric__value" data-count="<?php echo esc_attr( (string) $saved_count ); ?>"><?php echo esc_html( (string) $saved_count ); ?></span>
						<span class="fa-metric__label"><?php esc_html_e( 'Saved Embeds', 'flipset' ); ?></span>
					</span>
					<span class="fa-metric__link" aria-hidden="true"><?php esc_html_e( 'View', 'flipset' ); ?> &rarr;</span>
				</a>
				<div class="fa-card fa-card--lift fa-metric" role="listitem" id="flipset-metric-pages">
					<span class="fa-metric__icon is-sky"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span></span>
					<span class="fa-metric__body">
						<span class="fa-metric__value" data-count="<?php echo esc_attr( (string) $page_count ); ?>"><?php echo esc_html( (string) $page_count ); ?></span>
						<span class="fa-metric__label"><?php esc_html_e( 'Pages using Flipset', 'flipset' ); ?></span>
					</span>
				</div>
				<div class="fa-card fa-card--lift fa-metric<?php echo $setup_done ? ' is-complete' : ''; ?>" role="listitem" id="flipset-metric-setup" data-total="<?php echo esc_attr( (string) $total_steps ); ?>">
					<span class="fa-metric__icon is-green"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span></span>
					<span class="fa-metric__body">
						<span class="fa-metric__value"><?php echo esc_html( $done . '/' . $total_steps ); ?></span>
						<span class="fa-metric__label"><?php esc_html_e( 'Setup', 'flipset' ); ?></span>
					</span>
				</div>
			</div>

			<div class="fa-workspace">
				<section class="fa-card fa-setup<?php echo $setup_done ? ' is-complete' : ''; ?>" id="flipset-setup-panel" aria-labelledby="flipset-setup-heading">
					<div class="fa-card__head">
						<span class="fa-card__icon dashicons dashicons-flag" aria-hidden="true"></span>
						<div class="fa-card__titles">
							<h2 class="fa-card__title" id="flipset-setup-heading"><?php esc_html_e( 'Get started', 'flipset' ); ?></h2>
							<p class="fa-card__sub" id="flipset-setup-status">
								<?php
								if ( $setup_done ) {
									esc_html_e( 'You are set. New PDFs go in My PDFs or the Media Library.', 'flipset' );
								} else {
									/* translators: 1: completed steps, 2: total steps. */
									echo esc_html( sprintf( __( '%1$s of %2$s steps complete', 'flipset' ), (string) $done, (string) $total_steps ) );
								}
								?>
							</p>
						</div>
					</div>
					<div class="fa-card__body">
						<div class="fa-progress" role="progressbar" aria-label="<?php esc_attr_e( 'Setup progress', 'flipset' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $percent ); ?>">
							<span style="width: <?php echo esc_attr( (string) $percent ); ?>%;"></span>
						</div>

						<div class="fa-setup__done">
							<span class="fa-setup__done-text"><span aria-hidden="true">✓</span> <?php esc_html_e( "You're all set", 'flipset' ); ?></span>
							<button type="button" class="fa-btn fa-btn--secondary fa-btn--sm" id="flipset-setup-toggle" aria-expanded="false" aria-controls="flipset-setup-steps" data-show="<?php esc_attr_e( 'Show steps', 'flipset' ); ?>" data-hide="<?php esc_attr_e( 'Hide steps', 'flipset' ); ?>">
								<?php esc_html_e( 'Show steps', 'flipset' ); ?>
							</button>
						</div>

						<ol class="fa-steps" id="flipset-setup-steps">
							<li class="<?php echo $steps['uploaded'] ? 'is-done' : ''; ?>" data-setup-step="uploaded">
								<span class="fa-steps__marker" aria-hidden="true"><span class="fa-steps__num">1</span><span class="fa-steps__check dashicons dashicons-yes"></span></span>
								<div class="fa-steps__copy">
									<span class="fa-steps__title"><?php esc_html_e( 'Upload a PDF', 'flipset' ); ?></span>
									<span class="fa-steps__help"><?php esc_html_e( 'Add a file, or drop one on the stage.', 'flipset' ); ?></span>
								</div>
								<a class="fa-btn fa-btn--secondary fa-btn--sm" href="<?php echo esc_url( admin_url( 'media-new.php' ) ); ?>">
									<span class="dashicons dashicons-upload" aria-hidden="true"></span><?php esc_html_e( 'Upload', 'flipset' ); ?>
								</a>
							</li>
							<li class="<?php echo $steps['copied'] ? 'is-done' : ''; ?>" data-setup-step="copied">
								<span class="fa-steps__marker" aria-hidden="true"><span class="fa-steps__num">2</span><span class="fa-steps__check dashicons dashicons-yes"></span></span>
								<div class="fa-steps__copy">
									<span class="fa-steps__title"><?php esc_html_e( 'Copy a shortcode', 'flipset' ); ?></span>
									<span class="fa-steps__help"><?php esc_html_e( 'Click the code on the stage to copy.', 'flipset' ); ?></span>
								</div>
								<button type="button" class="fa-btn fa-btn--secondary fa-btn--sm" data-flipset-focus="embed">
									<span class="dashicons dashicons-clipboard" aria-hidden="true"></span><?php esc_html_e( 'Show stage', 'flipset' ); ?>
								</button>
							</li>
							<li class="<?php echo $steps['embedded'] ? 'is-done' : ''; ?>" data-setup-step="embedded">
								<span class="fa-steps__marker" aria-hidden="true"><span class="fa-steps__num">3</span><span class="fa-steps__check dashicons dashicons-yes"></span></span>
								<div class="fa-steps__copy">
									<span class="fa-steps__title"><?php esc_html_e( 'Put it on a page', 'flipset' ); ?></span>
									<span class="fa-steps__help"><?php esc_html_e( 'Publish a test page, or use the viewer block.', 'flipset' ); ?></span>
								</div>
								<button type="button" class="fa-btn fa-btn--secondary fa-btn--sm" data-flipset-focus="embed-create">
									<span class="dashicons dashicons-admin-page" aria-hidden="true"></span><?php esc_html_e( 'Create page', 'flipset' ); ?>
								</button>
							</li>
						</ol>
					</div>
				</section>

				<section class="fa-card fa-embed" id="flipset-embed-panel" aria-labelledby="flipset-embed-heading">
					<div class="fa-card__head">
						<span class="fa-card__icon dashicons dashicons-media-document" aria-hidden="true"></span>
						<div class="fa-card__titles">
							<h2 class="fa-card__title" id="flipset-embed-heading"><?php esc_html_e( 'Embed a document', 'flipset' ); ?></h2>
							<p class="fa-card__sub"><?php esc_html_e( 'Drop a PDF, pick a cover, or browse the library.', 'flipset' ); ?></p>
						</div>
						<a class="fa-btn fa-btn--secondary fa-btn--sm fa-card__action" id="fa-open-builder" href="<?php echo esc_url( $open_url ); ?>" data-base="<?php echo esc_url( $builder_url ); ?>">
							<span class="dashicons dashicons-admin-customizer" aria-hidden="true"></span><?php esc_html_e( 'Customize', 'flipset' ); ?>
						</a>
					</div>

					<div class="fa-card__body">
						<div class="fa-stage<?php echo $prefill ? '' : ' is-empty'; ?>" id="flipset-stage">
							<div class="fa-stage__cover" aria-hidden="true">
								<img id="flipset-stage-thumb" alt=""
								<?php
								if ( $prefill && ! empty( $prefill['thumb'] ) ) {
									echo ' src="' . esc_url( $prefill['thumb'] ) . '"';
								} else {
									echo ' hidden';
								}
								?>
								/>
								<span class="fa-stage__fallback dashicons dashicons-media-document" id="flipset-stage-fallback"<?php echo ( $prefill && ! empty( $prefill['thumb'] ) ) ? ' hidden' : ''; ?>></span>
							</div>
							<div class="fa-stage__meta">
								<p class="fa-stage__title" id="flipset-selected-file" title="<?php echo esc_attr( $title_attr ); ?>"><?php echo $prefill ? esc_html( $prefill['title'] ) : esc_html__( 'No document selected', 'flipset' ); ?></p>
								<label class="screen-reader-text" for="flipset-shortcode-output"><?php esc_html_e( 'Shortcode', 'flipset' ); ?></label>
								<div class="fa-code" id="flipset-code" title="<?php esc_attr_e( 'Click to copy', 'flipset' ); ?>">
									<input
										type="text"
										id="flipset-shortcode-output"
										readonly
										value="<?php echo esc_attr( $prefill_code ); ?>"
										placeholder='[flipset file="https://example.com/document.pdf"]'
									/>
									<button type="button" class="fa-btn fa-btn--primary fa-btn--sm" id="flipset-copy-shortcode" <?php disabled( ! $prefill_code ); ?>>
										<?php esc_html_e( 'Copy', 'flipset' ); ?>
									</button>
								</div>
								<div class="fa-stage__actions">
									<button type="button" class="fa-btn fa-btn--ghost-dark fa-btn--sm" id="flipset-create-test-page" <?php disabled( ! $prefill_code ); ?>>
										<?php esc_html_e( 'Show on a page', 'flipset' ); ?>
									</button>
									<button type="button" class="fa-link" id="flipset-pick-pdf"><?php esc_html_e( 'Browse Media Library', 'flipset' ); ?></button>
								</div>
							</div>
							<div class="fa-drop" id="flipset-drop" hidden>
								<span class="dashicons dashicons-upload" aria-hidden="true"></span>
								<span><?php esc_html_e( 'Drop a PDF to embed it', 'flipset' ); ?></span>
							</div>
						</div>

						<?php if ( $recent ) : ?>
							<div class="fa-subhead"><h3 id="flipset-recent-title"><?php esc_html_e( 'Recent', 'flipset' ); ?></h3></div>
							<div class="fa-covers" role="group" aria-labelledby="flipset-recent-title">
								<?php foreach ( $recent as $index => $item ) : ?>
									<button
										type="button"
										class="fa-cover flipset-recent-item<?php echo ( 0 === $index ) ? ' is-selected' : ''; ?>"
										data-id="<?php echo esc_attr( (string) $item['id'] ); ?>"
										data-url="<?php echo esc_url( $item['url'] ); ?>"
										data-title="<?php echo esc_attr( $item['title'] ); ?>"
										data-thumb="<?php echo esc_url( $item['thumb'] ); ?>"
										title="<?php echo esc_attr( $item['title'] ); ?>"
										aria-pressed="<?php echo 0 === $index ? 'true' : 'false'; ?>"
									>
										<span class="fa-cover__thumb">
											<?php if ( $item['thumb'] ) : ?>
												<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" />
											<?php else : ?>
												<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
											<?php endif; ?>
										</span>
										<span class="fa-cover__name"><?php echo esc_html( $item['title'] ); ?></span>
									</button>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<p class="fa-card__foot">
							<a class="fa-link" href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Viewer defaults', 'flipset' ); ?> &rarr;</a>
						</p>
					</div>
				</section>
			</div>

			<section class="fa-card fa-saved" aria-labelledby="fa-saved-heading">
				<div class="fa-card__head">
					<span class="fa-card__icon dashicons dashicons-portfolio" aria-hidden="true"></span>
					<div class="fa-card__titles">
						<h2 class="fa-card__title" id="fa-saved-heading"><?php esc_html_e( 'Recent saved embeds', 'flipset' ); ?></h2>
					</div>
					<?php if ( $recent_saved ) : ?>
						<a class="fa-btn fa-btn--secondary fa-btn--sm fa-card__action" href="<?php echo esc_url( $embeds_url ); ?>"><?php esc_html_e( 'View all', 'flipset' ); ?></a>
					<?php endif; ?>
				</div>
				<?php if ( $recent_saved ) : ?>
					<ul class="fa-saved__list">
						<?php foreach ( $recent_saved as $embed ) : ?>
							<li class="fa-saved__row">
								<span class="fa-saved__name" title="<?php echo esc_attr( $embed['name'] ); ?>"><?php echo esc_html( '' !== $embed['name'] ? $embed['name'] : __( 'Untitled embed', 'flipset' ) ); ?></span>
								<span class="fa-saved__code">
									<code><?php echo esc_html( $embed['shortcode'] ); ?></code>
									<button type="button" class="fa-icon-btn" data-fa-copy="<?php echo esc_attr( $embed['shortcode'] ); ?>" aria-label="<?php esc_attr_e( 'Copy shortcode', 'flipset' ); ?>" title="<?php esc_attr_e( 'Copy shortcode', 'flipset' ); ?>">
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</button>
								</span>
								<span class="fa-saved__date"><?php echo esc_html( $embed['date'] ); ?></span>
								<a class="fa-btn fa-btn--secondary fa-btn--sm" href="<?php echo esc_url( add_query_arg( 'embed_id', (int) $embed['id'], $builder_url ) ); ?>">
									<span class="dashicons dashicons-edit" aria-hidden="true"></span><?php esc_html_e( 'Edit', 'flipset' ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<div class="fa-empty">
						<span class="fa-empty__icon dashicons dashicons-portfolio" aria-hidden="true"></span>
						<p class="fa-empty__title"><?php esc_html_e( 'No saved embeds yet', 'flipset' ); ?></p>
						<a class="fa-btn fa-btn--primary" href="<?php echo esc_url( $builder_url ); ?>"><?php esc_html_e( 'Create your first embed', 'flipset' ); ?></a>
					</div>
				<?php endif; ?>
			</section>

			<div class="flipset-toast" id="flipset-toast" hidden role="status"></div>
		</div>
		<?php
	}

	/**
	 * Default values of every on/off setting. Shared by the sanitize
	 * callback and the Settings screen's "Reset to defaults".
	 *
	 * @return array<string,bool>
	 */
	private function flag_defaults() {
		return array(
			'lazy_loading'           => false,
			'poster_mode'            => false,
			'pdf_link_lightbox'      => false,
			'show_branding'          => false,
			'allow_download'         => true,
			'allow_print'            => true,
			'allow_search'           => true,
			'allow_theme'            => true,
			'allow_share'            => true,
			'allow_shortcuts'        => true,
			'allow_fullscreen'       => true,
			'allow_presentation'     => true,
			'index_pdf_text'         => true,
			'social_preview'         => true,
			'check_pdf_a11y'         => true,
			'autoembed_url'          => true,
			'embed_attachment_pages' => true,
			'setup_copied_shortcode' => false,
		);
	}

	/**
	 * Every field the Settings form posts, with its default value.
	 *
	 * @return array<string,mixed>
	 */
	private function settings_defaults() {
		$flags = $this->flag_defaults();
		unset( $flags['setup_copied_shortcode'] );
		return array_merge(
			array(
				'default_width'     => '100%',
				'default_height'    => '600px',
				'default_theme'     => 'light',
				'accent_color'      => '',
				'toolbar_style'     => 'dark',
				'pdf_link_selector' => '',
				'pdf_link_domains'  => '',
			),
			$flags
		);
	}

	/**
	 * Presentation data for the Settings screen: control type, label, help
	 * text, per-embed override hint and toolbar icon for each field. Labels
	 * match the add_settings_field() titles.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private function settings_schema() {
		return array(
			'default_width'          => array(
				'type'    => 'dimension',
				'label'   => __( 'Default width', 'flipset' ),
				'help'    => __( 'Width of every viewer. Use a number with a unit, for example 100% or 800px.', 'flipset' ),
				'presets' => array( '100%', '800px', '960px' ),
			),
			'default_height'         => array(
				'type'    => 'dimension',
				'label'   => __( 'Default height', 'flipset' ),
				'help'    => __( 'Height of the reading area, for example 600px or 80vh.', 'flipset' ),
				'presets' => array( '420px', '600px', '80vh' ),
			),
			'default_theme'          => array(
				'type'  => 'theme',
				'label' => __( 'Default theme', 'flipset' ),
				'help'  => __( 'Default reader color scheme for visitors. Auto follows their light or dark preference.', 'flipset' ),
			),
			'accent_color'           => array(
				'type'    => 'color',
				'label'   => __( 'Accent colour', 'flipset' ),
				'help'    => __( 'Colour of buttons, the progress bar, the page slider and focus outlines. Leave it empty for the default blue.', 'flipset' ),
				'presets' => array( '#2271b1', '#0a7d5c', '#b32d2e', '#6d28d9' ),
			),
			'toolbar_style'          => array(
				'type'    => 'choice',
				'label'   => __( 'Toolbar style', 'flipset' ),
				'help'    => __( 'Look of the toolbar and its panels.', 'flipset' ),
				'hint'    => 'toolbar="glass"',
				'choices' => array(
					'dark'  => __( 'Dark', 'flipset' ),
					'light' => __( 'Light', 'flipset' ),
					'glass' => __( 'Glass', 'flipset' ),
				),
			),
			'lazy_loading'           => array(
				'type'  => 'switch',
				'label' => __( 'Load PDFs as visitors scroll', 'flipset' ),
				'help'  => __( 'A PDF loads only when the visitor scrolls to it, so the page opens faster.', 'flipset' ),
			),
			'poster_mode'            => array(
				'type'  => 'switch',
				'label' => __( 'Show a cover first', 'flipset' ),
				'help'  => __( 'Shows the cover with an Open button. The PDF loads only when a visitor clicks, so the page stays light.', 'flipset' ),
				'hint'  => 'poster="true"',
			),
			'pdf_link_lightbox'      => array(
				'type'  => 'switch',
				'label' => __( 'Open PDF links in a pop-up', 'flipset' ),
				'help'  => __( 'Links to PDFs that are already in your pages open the PDF in a pop-up on the same page. Nothing changes until a rule below matches, or a link has the class flipset-pdf-link.', 'flipset' ),
			),
			'pdf_link_selector'      => array(
				'type'        => 'text',
				'label'       => __( 'Only links inside this part of the page (advanced)', 'flipset' ),
				'help'        => __( 'Leave empty unless you know CSS. For example .entry-content a. A link must also point at a .pdf file.', 'flipset' ),
				'placeholder' => '.entry-content a',
			),
			'pdf_link_domains'       => array(
				'type'        => 'text',
				'label'       => __( 'Links to these domains', 'flipset' ),
				'help'        => __( 'Separate with commas, for example files.example.com. Subdomains are included. A PDF on another website only opens if that website allows it.', 'flipset' ),
				'placeholder' => 'files.example.com, example.org',
			),
			'allow_download'         => array(
				'type'  => 'switch',
				'label' => __( 'Download button', 'flipset' ),
				'help'  => __( 'Show the download button on the viewer toolbar.', 'flipset' ),
				'hint'  => 'download="false"',
			),
			'allow_print'            => array(
				'type'  => 'switch',
				'label' => __( 'Print button', 'flipset' ),
				'help'  => __( 'Show the print button on the viewer toolbar.', 'flipset' ),
				'hint'  => 'print="false"',
			),
			'show_branding'          => array(
				'type'  => 'switch',
				'label' => __( 'Credit link', 'flipset' ),
				'help'  => __( 'Show a small “Powered by Flipset” link under each viewer. Off by default. Turn it on to support the plugin.', 'flipset' ),
			),
			'allow_search'           => array(
				'type'  => 'switch',
				'label' => __( 'Search in document', 'flipset' ),
				'help'  => __( 'Show the search/find input on the toolbar.', 'flipset' ),
				'hint'  => 'hide="search"',
				'icon'  => 'search',
			),
			'allow_theme'            => array(
				'type'  => 'switch',
				'label' => __( 'Theme switcher', 'flipset' ),
				'help'  => __( 'Show the Dark / Light / Sepia theme toggle button.', 'flipset' ),
				'hint'  => 'hide="theme"',
				'icon'  => 'theme',
			),
			'allow_share'            => array(
				'type'  => 'switch',
				'label' => __( 'Share button', 'flipset' ),
				'help'  => __( 'Show the share and copy page link button.', 'flipset' ),
				'hint'  => 'hide="share"',
				'icon'  => 'share',
			),
			'allow_shortcuts'        => array(
				'type'  => 'switch',
				'label' => __( 'Keyboard shortcuts guide', 'flipset' ),
				'help'  => __( 'Show the keyboard shortcuts guide button (?) and enable keyboard navigation.', 'flipset' ),
				'hint'  => 'hide="shortcuts"',
				'icon'  => 'shortcuts',
			),
			'allow_fullscreen'       => array(
				'type'  => 'switch',
				'label' => __( 'Full screen button', 'flipset' ),
				'help'  => __( 'Show the full screen toggle button.', 'flipset' ),
				'hint'  => 'hide="fullscreen"',
				'icon'  => 'fs',
			),
			'allow_presentation'     => array(
				'type'  => 'switch',
				'label' => __( 'Presentation button', 'flipset' ),
				'help'  => __( 'Show the distraction-free presentation mode button.', 'flipset' ),
				'hint'  => 'hide="presentation"',
				'icon'  => 'present',
			),
			'index_pdf_text'         => array(
				'type'  => 'switch',
				'label' => __( 'Make PDF text searchable', 'flipset' ),
				'help'  => __( 'Lets the search on your site find words inside your PDFs, and powers the gallery search. Open My PDFs once so Flipset can read each PDF.', 'flipset' ),
			),
			'check_pdf_a11y'         => array(
				'type'  => 'switch',
				'label' => __( 'Check PDFs for screen readers', 'flipset' ),
				'help'  => __( 'In My PDFs, mark a PDF "Can improve" when blind visitors may find it hard to follow.', 'flipset' ),
			),
			'social_preview'         => array(
				'type'  => 'switch',
				'label' => __( 'Social preview', 'flipset' ),
				'help'  => __( 'When someone shares a page that shows a Flipset PDF, use the first page of the PDF as the picture, unless an SEO plugin already set one.', 'flipset' ),
			),
			'autoembed_url'          => array(
				'type'  => 'switch',
				'label' => __( 'Show pasted PDF links as a viewer', 'flipset' ),
				'help'  => __( 'A link to a PDF, pasted on a line of its own in a post or page, turns into a Flipset viewer.', 'flipset' ),
			),
			'embed_attachment_pages' => array(
				'type'  => 'switch',
				'label' => __( 'PDF attachment pages', 'flipset' ),
				'help'  => __( 'Show the Flipset viewer on the page WordPress makes for each PDF.', 'flipset' ),
			),
		);
	}

	/**
	 * Current value of a setting (stored value, or its default).
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	private function setting_value( $key ) {
		$settings = get_option( self::OPTION_NAME, array() );
		$defaults = $this->settings_defaults();
		if ( is_array( $settings ) && array_key_exists( $key, $settings ) ) {
			return $settings[ $key ];
		}
		return $defaults[ $key ] ?? '';
	}

	/**
	 * One on/off switch. The real checkbox stays in the accessibility tree
	 * (role="switch"); only its look is replaced.
	 *
	 * @param string $key         Setting key.
	 * @param string $labelled_by Element id that names the switch.
	 * @param string $described   Element id of the help text.
	 */
	private function render_switch( $key, $labelled_by = '', $described = '' ) {
		printf(
			'<span class="fa-switch"><input type="checkbox" role="switch" id="flipset-%1$s" name="%2$s[%3$s]" value="1"%4$s%5$s%6$s /><span class="fa-switch__track" aria-hidden="true"><span class="fa-switch__knob"></span></span></span>',
			esc_attr( str_replace( '_', '-', $key ) ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( $key ),
			checked( ! empty( $this->setting_value( $key ) ), true, false ),
			'' !== $labelled_by ? ' aria-labelledby="' . esc_attr( $labelled_by ) . '"' : '',
			'' !== $described ? ' aria-describedby="' . esc_attr( $described ) . '"' : ''
		);
	}

	/**
	 * Control markup for one field, shared by the registered field callbacks
	 * and the Settings screen renderer.
	 *
	 * @param string $key       Setting key.
	 * @param string $described Element id of the help text.
	 */
	private function render_control( $key, $described = '' ) {
		$schema = $this->settings_schema();
		if ( ! isset( $schema[ $key ] ) ) {
			return;
		}
		$field = $schema[ $key ];
		$value = $this->setting_value( $key );
		$id    = 'flipset-' . str_replace( '_', '-', $key );

		if ( 'color' === $field['type'] ) {
			?>
			<div class="fa-dimension fa-color-field">
				<span class="fa-color-row">
					<input type="color" class="fa-color" data-fa-color="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ? (string) $value : '#2271b1' ); ?>" aria-label="<?php esc_attr_e( 'Pick a colour', 'flipset' ); ?>" />
					<input type="text" class="fa-input" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" placeholder="#2271b1" maxlength="7" autocomplete="off" spellcheck="false" aria-describedby="<?php echo esc_attr( $described ); ?>" />
				</span>
				<div class="fa-presets" role="group" aria-label="<?php esc_attr_e( 'Quick values', 'flipset' ); ?>">
					<?php foreach ( $field['presets'] as $preset ) : ?>
						<button type="button" class="fa-chip fa-chip--light" data-fa-preset="<?php echo esc_attr( $preset ); ?>" data-target="<?php echo esc_attr( $id ); ?>"><span class="fa-color-dot" style="background:<?php echo esc_attr( $preset ); ?>" aria-hidden="true"></span><?php echo esc_html( $preset ); ?></button>
					<?php endforeach; ?>
					<button type="button" class="fa-chip fa-chip--light" data-fa-preset="" data-target="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Default', 'flipset' ); ?></button>
				</div>
			</div>
			<?php
			return;
		}

		if ( 'choice' === $field['type'] ) {
			?>
			<div class="flipset-theme-pills fa-theme-pills" role="radiogroup" aria-labelledby="<?php echo esc_attr( $id . '-label' ); ?>" aria-describedby="<?php echo esc_attr( $described ); ?>">
				<?php foreach ( $field['choices'] as $slug => $name ) : ?>
					<label class="flipset-theme-pill flipset-theme-pill-<?php echo esc_attr( $slug ); ?>">
						<input type="radio" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $slug ); ?>" <?php checked( Flipset_Viewer::toolbar_style( $value ), $slug ); ?> />
						<span class="flipset-pill-box">
							<span class="fa-swatch fa-swatch--<?php echo esc_attr( $slug ); ?>" aria-hidden="true"><i></i><i></i><i></i></span>
							<span class="flipset-pill-label"><?php echo esc_html( $name ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
			<?php
			return;
		}

		if ( 'text' === $field['type'] ) {
			printf(
				'<input type="text" class="fa-input" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s" autocomplete="off" spellcheck="false"%5$s />',
				esc_attr( $id ),
				esc_attr( self::OPTION_NAME . '[' . $key . ']' ),
				esc_attr( (string) $value ),
				esc_attr( (string) ( $field['placeholder'] ?? '' ) ),
				'' !== $described ? ' aria-describedby="' . esc_attr( $described ) . '"' : ''
			);
			return;
		}

		if ( 'dimension' === $field['type'] ) {
			?>
			<div class="fa-dimension">
				<input type="text" class="fa-input" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" inputmode="decimal" autocomplete="off" spellcheck="false" data-fa-dimension aria-describedby="<?php echo esc_attr( trim( $described . ' ' . $id . '-error' ) ); ?>" />
				<div class="fa-presets" role="group" aria-label="<?php esc_attr_e( 'Quick values', 'flipset' ); ?>">
					<?php foreach ( $field['presets'] as $preset ) : ?>
						<button type="button" class="fa-chip fa-chip--light" data-fa-preset="<?php echo esc_attr( $preset ); ?>" data-target="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $preset ); ?></button>
					<?php endforeach; ?>
				</div>
				<p class="fa-field__error" id="<?php echo esc_attr( $id . '-error' ); ?>" role="alert" hidden><?php esc_html_e( 'Use a number with a unit, e.g. 600px', 'flipset' ); ?></p>
			</div>
			<?php
			return;
		}

		if ( 'theme' === $field['type'] ) {
			$themes = array(
				'light'    => array( __( 'Light', 'flipset' ), '☀️' ),
				'dark'     => array( __( 'Dark Mode', 'flipset' ), '🌙' ),
				'sepia'    => array( __( 'Sepia (Warm)', 'flipset' ), '☕' ),
				'contrast' => array( __( 'High contrast', 'flipset' ), '◐' ),
				'auto'     => array( __( 'Auto', 'flipset' ), '🌓' ),
			);
			?>
			<div class="flipset-theme-pills fa-theme-pills" role="radiogroup" aria-labelledby="<?php echo esc_attr( $id . '-label' ); ?>"<?php echo '' !== $described ? ' aria-describedby="' . esc_attr( $described ) . '"' : ''; ?>>
				<?php foreach ( $themes as $slug => $theme ) : ?>
					<label class="flipset-theme-pill flipset-theme-pill-<?php echo esc_attr( $slug ); ?>">
						<input type="radio" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $value, $slug ); ?> />
						<span class="flipset-pill-box">
							<span class="fa-swatch fa-swatch--<?php echo esc_attr( $slug ); ?>" aria-hidden="true"><i></i><i></i><i></i></span>
							<span class="flipset-pill-icon" aria-hidden="true"><?php echo esc_html( $theme[1] ); ?></span>
							<span class="flipset-pill-label"><?php echo esc_html( $theme[0] ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
			<?php
			return;
		}

		$this->render_switch( $key, $id . '-label', $described );
	}

	/**
	 * Inline code chip for an attribute override.
	 *
	 * @param string $code Attribute text such as hide="search".
	 */
	private function render_hint( $code ) {
		printf(
			'<code class="fa-code">%s</code>',
			esc_html( $code )
		);
	}

	/**
	 * A standard label + help + control row.
	 *
	 * @param string $key    Setting key.
	 * @param string $status Optional HTML for a status line (already escaped).
	 */
	private function render_field_row( $key, $status = '' ) {
		$schema = $this->settings_schema();
		if ( ! isset( $schema[ $key ] ) ) {
			return;
		}
		$field   = $schema[ $key ];
		$id      = 'flipset-' . str_replace( '_', '-', $key );
		$is_flag = 'switch' === $field['type'];
		$tag     = $is_flag ? 'label' : 'div';
		?>
		<div class="fa-field fa-field--<?php echo esc_attr( $field['type'] ); ?>">
			<<?php echo esc_html( $tag ); ?> class="fa-field__text"<?php echo $is_flag ? ' for="' . esc_attr( $id ) . '"' : ''; ?>>
				<<?php echo $is_flag ? 'span' : 'label'; ?> class="fa-field__label" id="<?php echo esc_attr( $id . '-label' ); ?>"<?php echo $is_flag ? '' : ' for="' . esc_attr( $id ) . '"'; ?>><?php echo esc_html( $field['label'] ); ?></<?php echo $is_flag ? 'span' : 'label'; ?>>
				<span class="fa-field__help" id="<?php echo esc_attr( $id . '-help' ); ?>">
					<?php echo esc_html( $field['help'] ); ?>
					<?php if ( ! empty( $field['hint'] ) ) : ?>
						<span class="fa-field__hint"><?php esc_html_e( 'Shortcode option for a single embed:', 'flipset' ); ?> <?php $this->render_hint( $field['hint'] ); ?></span>
					<?php endif; ?>
				</span>
				<?php
				if ( '' !== $status ) {
					echo wp_kses(
						$status,
						array(
							'span' => array( 'class' => true ),
							'a'    => array(
								'class' => true,
								'href'  => true,
							),
						)
					);
				}
				?>
			</<?php echo esc_html( $tag ); ?>>
			<div class="fa-field__control">
				<?php $this->render_control( $key, $id . '-help' ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * A toolbar toggle tile: icon, label, help, override hint and switch.
	 *
	 * @param string $key Setting key.
	 */
	private function render_toolbar_tile( $key ) {
		$schema = $this->settings_schema();
		if ( ! isset( $schema[ $key ] ) ) {
			return;
		}
		$field = $schema[ $key ];
		$id    = 'flipset-' . str_replace( '_', '-', $key );
		$on    = ! empty( $this->setting_value( $key ) );
		?>
		<label class="fa-toggle-tile<?php echo $on ? ' is-on' : ''; ?>" for="<?php echo esc_attr( $id ); ?>">
			<span class="fa-toggle-tile__icon" aria-hidden="true">
				<?php echo wp_kses( Flipset::instance()->viewer->get_toolbar_icon( $field['icon'] ), Flipset_Viewer::svg_allowed_html() ); ?>
			</span>
			<span class="fa-toggle-tile__text">
				<span class="fa-field__label" id="<?php echo esc_attr( $id . '-label' ); ?>"><?php echo esc_html( $field['label'] ); ?></span>
				<span class="fa-field__help" id="<?php echo esc_attr( $id . '-help' ); ?>"><?php echo esc_html( $field['help'] ); ?></span>
				<span class="fa-field__hint"><?php $this->render_hint( $field['hint'] ); ?></span>
			</span>
			<?php $this->render_switch( $key, $id . '-label', $id . '-help' ); ?>
		</label>
		<?php
	}

	/**
	 * Cheap PDF counts for the status lines under the search settings.
	 *
	 * @return array{total:int,indexed:int,checked:int,tagged:int}
	 */
	private function settings_pdf_stats() {
		$count = static function ( $meta_query = array() ) {
			$args = array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'application/pdf',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			);
			if ( $meta_query ) {
				$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one bounded count on an admin screen.
			}
			$query = new WP_Query( $args );
			return (int) $query->found_posts;
		};

		return array(
			'total'   => $count(),
			'indexed' => $count(
				array(
					array(
						'key'   => Flipset_SEO::META_INDEXED,
						'value' => '1',
					),
				)
			),
			'checked' => $count(
				array(
					array(
						'key'     => Flipset_A11y::META_CHECKED,
						'compare' => 'EXISTS',
					),
				)
			),
			'tagged'  => $count(
				array(
					array(
						'key'   => Flipset_A11y::META_TAGGED,
						'value' => '1',
					),
				)
			),
		);
	}

	/**
	 * Preview viewer markup. Every toolbar button is rendered so the screen
	 * can show or hide it live; the saved settings decide the initial state.
	 *
	 * @param string $file   PDF URL.
	 * @param string $width  CSS width.
	 * @param string $height CSS height.
	 * @param string $theme  light|dark|sepia|contrast|auto.
	 * @return string
	 */
	private function render_settings_preview_viewer( $file, $width, $height, $theme ) {
		return Flipset::instance()->viewer->render_shortcode(
			array(
				'file'         => $file,
				'width'        => $width,
				'height'       => $height,
				'theme'        => $theme,
				'loading'      => 'eager',
				'poster'       => 'false',
				'download'     => 'true',
				'print'        => 'true',
				'search'       => 'true',
				'theme_btn'    => 'true',
				'share'        => 'true',
				'shortcuts'    => 'true',
				'presentation' => 'true',
				'fullscreen'   => 'true',
			)
		);
	}

	/**
	 * AJAX: viewer markup for another preview PDF (Settings live preview).
	 */
	public function ajax_settings_preview() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'flipset' ) ), 403 );
		}

		$pdf_id = isset( $_POST['pdf_id'] ) ? absint( wp_unslash( $_POST['pdf_id'] ) ) : 0;
		if ( ! $pdf_id || 'application/pdf' !== get_post_mime_type( $pdf_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Please select a PDF file.', 'flipset' ) ), 400 );
		}

		$url = wp_get_attachment_url( $pdf_id );
		if ( ! $url ) {
			wp_send_json_error( array( 'message' => __( 'Please select a PDF file.', 'flipset' ) ), 400 );
		}

		$raw_width  = isset( $_POST['width'] ) ? sanitize_text_field( wp_unslash( $_POST['width'] ) ) : '';
		$raw_height = isset( $_POST['height'] ) ? sanitize_text_field( wp_unslash( $_POST['height'] ) ) : '';
		$raw_theme  = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : 'light';
		$theme      = Flipset_Viewer::reading_theme( $raw_theme );

		wp_send_json_success(
			array(
				'html' => $this->render_settings_preview_viewer(
					$url,
					$this->sanitize_css_dimension( $raw_width, '100%' ),
					$this->sanitize_css_dimension( $raw_height, '600px' ),
					$theme
				),
			)
		);
	}

	/**
	 * Render the viewer settings screen.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$width       = (string) $this->setting_value( 'default_width' );
		$height      = (string) $this->setting_value( 'default_height' );
		$theme       = (string) $this->setting_value( 'default_theme' );
		$recent_pdfs = $this->get_recent_pdfs( 12 );
		$preview     = '';
		$dash_url    = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		$docs_url    = admin_url( 'admin.php?page=' . self::DOCS_SLUG );
		$stats       = $this->settings_pdf_stats();

		if ( $recent_pdfs ) {
			$preview = $this->render_settings_preview_viewer( $recent_pdfs[0]['url'], $width, $height, $theme );
		}

		$toolbar_keys = array( 'allow_search', 'allow_theme', 'allow_share', 'allow_shortcuts', 'allow_fullscreen', 'allow_presentation' );
		$tabs         = array(
			'viewer'  => array(
				'label' => __( 'Viewer defaults', 'flipset' ),
				'emoji' => '🖥',
				'keys'  => array( 'allow_download', 'allow_print', 'lazy_loading', 'poster_mode', 'pdf_link_lightbox', 'pdf_link_selector', 'pdf_link_domains', 'show_branding', 'default_theme', 'toolbar_style', 'accent_color' ),
			),
			'toolbar' => array(
				'label' => __( 'Toolbar', 'flipset' ),
				'emoji' => '🧰',
				'keys'  => $toolbar_keys,
			),
			'sharing' => array(
				'label' => __( 'Search & sharing', 'flipset' ),
				'emoji' => '🔎',
				'keys'  => array( 'index_pdf_text', 'check_pdf_a11y', 'social_preview', 'autoembed_url', 'embed_attachment_pages' ),
			),
		);

		// Status lines under the search settings, built from escaped parts.
		$index_status = sprintf(
			'<span class="fa-field__status">%1$s <a class="fa-link" href="%2$s">%3$s</a></span>',
			esc_html(
				sprintf(
					/* translators: 1: number of indexed PDFs, 2: total PDFs. */
					__( '%1$s of %2$s PDFs are searchable', 'flipset' ),
					number_format_i18n( $stats['indexed'] ),
					number_format_i18n( $stats['total'] )
				)
			),
			esc_url( $docs_url ),
			esc_html__( 'Open My PDFs →', 'flipset' )
		);
		$a11y_status = sprintf(
			'<span class="fa-field__status">%1$s <a class="fa-link" href="%2$s">%3$s</a></span>',
			esc_html(
				sprintf(
					/* translators: 1: number of tagged PDFs, 2: number of checked PDFs. */
					__( '%1$s of %2$s checked PDFs are good for screen readers', 'flipset' ),
					number_format_i18n( $stats['tagged'] ),
					number_format_i18n( $stats['checked'] )
				)
			),
			esc_url( add_query_arg( 'status', 'attention', $docs_url ) ),
			esc_html__( 'Open My PDFs →', 'flipset' )
		);

		$form_id  = 'flipset-settings-form';
		$defaults = $this->settings_defaults();
		?>
		<div class="wrap flipset-admin flipset-settings-wrap">
			<hr class="wp-header-end" />
			<?php settings_errors(); ?>
			<?php Flipset::instance()->transfer->render_notice(); ?>

			<div class="fa-hero">
				<div class="fa-hero__top">
					<div class="fa-hero__copy">
						<div class="fa-hero__kicker">
							<span class="fa-mark dashicons dashicons-admin-generic" aria-hidden="true"></span>
							<nav class="fa-chip fa-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'flipset' ); ?>">
								<a href="<?php echo esc_url( $dash_url ); ?>"><?php esc_html_e( 'Flipset', 'flipset' ); ?></a>
								<span aria-hidden="true">/</span>
								<span aria-current="page"><?php esc_html_e( 'Settings', 'flipset' ); ?></span>
							</nav>
						</div>
						<h1 class="fa-hero__title"><?php esc_html_e( 'Settings', 'flipset' ); ?></h1>
						<p class="fa-hero__lede"><?php esc_html_e( 'Site-wide defaults for every Flipset viewer. Individual embeds and saved shortcodes can still override them.', 'flipset' ); ?></p>
					</div>
					<div class="fa-hero__side">
						<span class="fa-chip fa-chip--warn" id="fa-dirty-pill" hidden><?php esc_html_e( 'Unsaved changes', 'flipset' ); ?></span>
						<button type="submit" form="<?php echo esc_attr( $form_id ); ?>" class="fa-btn fa-btn--primary" data-fa-save>
							<span class="dashicons dashicons-saved" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Save changes', 'flipset' ); ?></span>
						</button>
					</div>
				</div>
			</div>

			<div class="fa-settings-find" hidden>
				<label class="screen-reader-text" for="fa-settings-search"><?php esc_html_e( 'Search settings', 'flipset' ); ?></label>
				<input type="search" id="fa-settings-search" placeholder="<?php esc_attr_e( 'Search settings…', 'flipset' ); ?>" autocomplete="off" />
				<p class="fa-settings-find__none" role="status" hidden><?php esc_html_e( 'No settings match your search.', 'flipset' ); ?></p>
			</div>

			<div class="fa-segmented fa-settings-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'flipset' ); ?>" hidden>
				<?php foreach ( $tabs as $slug => $tab ) : ?>
					<button type="button" class="fa-segmented__btn<?php echo 'viewer' === $slug ? ' is-active' : ''; ?>" role="tab" id="fa-tab-<?php echo esc_attr( $slug ); ?>" aria-controls="fa-panel-<?php echo esc_attr( $slug ); ?>" aria-selected="<?php echo 'viewer' === $slug ? 'true' : 'false'; ?>" tabindex="<?php echo 'viewer' === $slug ? '0' : '-1'; ?>" data-fa-tab="<?php echo esc_attr( $slug ); ?>">
						<span aria-hidden="true"><?php echo esc_html( $tab['emoji'] ); ?></span>
						<span><?php echo esc_html( $tab['label'] ); ?></span>
						<span class="fa-pill" data-fa-count="<?php echo esc_attr( $slug ); ?>"></span>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="fa-settings">
				<form method="post" action="options.php" id="<?php echo esc_attr( $form_id ); ?>" class="fa-settings__form" data-defaults="<?php echo esc_attr( wp_json_encode( $defaults ) ); ?>" autocomplete="off" novalidate>
					<?php
					settings_fields( self::OPTION_GROUP );
					printf(
						'<input type="hidden" name="%1$s[%2$s]" value="1" />',
						esc_attr( self::OPTION_NAME ),
						esc_attr( self::FORM_MARKER )
					);
					?>
					<div class="fa-card fa-settings__card">

						<section class="fa-panel" id="fa-panel-viewer" role="tabpanel" aria-labelledby="fa-tab-viewer" data-fa-panel="viewer">
							<div class="fa-panel__body">
								<div class="fa-subhead"><h3><?php esc_html_e( 'Size', 'flipset' ); ?></h3></div>
								<?php $this->render_field_row( 'default_width' ); ?>
								<?php $this->render_field_row( 'default_height' ); ?>

								<div class="fa-subhead"><h3><?php esc_html_e( 'Reader', 'flipset' ); ?></h3></div>
								<?php $this->render_field_row( 'default_theme' ); ?>
								<?php $this->render_field_row( 'toolbar_style' ); ?>
								<?php $this->render_field_row( 'accent_color' ); ?>
								<?php $this->render_field_row( 'lazy_loading' ); ?>
								<?php $this->render_field_row( 'poster_mode' ); ?>

								<div class="fa-subhead"><h3><?php esc_html_e( 'Links to PDFs', 'flipset' ); ?></h3></div>
								<?php $this->render_field_row( 'pdf_link_lightbox' ); ?>
								<?php $this->render_field_row( 'pdf_link_selector' ); ?>
								<?php $this->render_field_row( 'pdf_link_domains' ); ?>

								<div class="fa-subhead"><h3><?php esc_html_e( 'Toolbar actions', 'flipset' ); ?></h3></div>
								<?php $this->render_field_row( 'allow_download' ); ?>
								<?php $this->render_field_row( 'allow_print' ); ?>

								<div class="fa-credit">
									<span class="fa-credit__icon dashicons dashicons-heart" aria-hidden="true"></span>
									<div class="fa-credit__text">
										<label class="fa-field__label" for="flipset-show-branding" id="flipset-show-branding-label"><?php esc_html_e( 'Credit link', 'flipset' ); ?></label>
										<span class="fa-field__help" id="flipset-show-branding-help"><?php echo esc_html( $this->settings_schema()['show_branding']['help'] ); ?></span>
									</div>
									<?php $this->render_switch( 'show_branding', 'flipset-show-branding-label', 'flipset-show-branding-help' ); ?>
								</div>
							</div>
							<div class="fa-panel__foot">
								<button type="button" class="fa-link" data-fa-reset="viewer"><?php esc_html_e( 'Reset to defaults', 'flipset' ); ?></button>
							</div>
						</section>

						<section class="fa-panel" id="fa-panel-toolbar" role="tabpanel" aria-labelledby="fa-tab-toolbar" data-fa-panel="toolbar">
							<div class="fa-panel__body">
								<div class="fa-panel__intro">
									<p><?php esc_html_e( 'Enable or disable specific buttons across all embedded PDF viewers. Individual embeds can also customize controls via the "hide" attribute.', 'flipset' ); ?></p>
									<div class="fa-panel__bulk">
										<button type="button" class="fa-link" data-fa-bulk="on"><?php esc_html_e( 'Enable all', 'flipset' ); ?></button>
										<button type="button" class="fa-link" data-fa-bulk="off"><?php esc_html_e( 'Disable all', 'flipset' ); ?></button>
									</div>
								</div>
								<div class="fa-toggle-grid">
									<?php
									foreach ( $toolbar_keys as $key ) {
										$this->render_toolbar_tile( $key );
									}
									?>
								</div>
							</div>
							<div class="fa-panel__foot">
								<button type="button" class="fa-link" data-fa-reset="toolbar"><?php esc_html_e( 'Reset to defaults', 'flipset' ); ?></button>
							</div>
						</section>

						<section class="fa-panel" id="fa-panel-sharing" role="tabpanel" aria-labelledby="fa-tab-sharing" data-fa-panel="sharing">
							<div class="fa-panel__body">
								<div class="fa-panel__intro">
									<p><?php esc_html_e( 'Make embedded PDFs findable in WordPress search and nicer when a page is shared.', 'flipset' ); ?></p>
								</div>
								<div class="fa-subhead"><h3><?php esc_html_e( 'Search', 'flipset' ); ?></h3></div>
								<?php $this->render_field_row( 'index_pdf_text', $index_status ); ?>
								<?php $this->render_field_row( 'check_pdf_a11y', $a11y_status ); ?>

								<div class="fa-subhead"><h3><?php esc_html_e( 'Sharing', 'flipset' ); ?></h3></div>
								<?php $this->render_field_row( 'social_preview' ); ?>

								<div class="fa-subhead"><h3><?php esc_html_e( 'Auto-embed', 'flipset' ); ?></h3></div>
								<?php $this->render_field_row( 'autoembed_url' ); ?>
								<?php $this->render_field_row( 'embed_attachment_pages' ); ?>
							</div>
							<div class="fa-panel__foot">
								<button type="button" class="fa-link" data-fa-reset="sharing"><?php esc_html_e( 'Reset to defaults', 'flipset' ); ?></button>
							</div>
						</section>

					</div>
				</form>

				<aside class="fa-card fa-preview" id="fa-preview" aria-labelledby="fa-preview-title">
					<div class="fa-card__head">
						<span class="fa-card__icon dashicons dashicons-visibility" aria-hidden="true"></span>
						<div class="fa-card__titles">
							<h2 class="fa-card__title" id="fa-preview-title"><?php esc_html_e( 'Live preview', 'flipset' ); ?></h2>
						</div>
						<?php if ( $preview ) : ?>
							<span class="fa-chip fa-chip--light fa-preview__size" id="fa-preview-size">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: configured viewer height, for example 600px. */
										__( 'Height %s · scaled to fit', 'flipset' ),
										$height
									)
								);
								?>
							</span>
							<div class="flipset-device-switcher" id="fa-device-switcher" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'flipset' ); ?>">
								<button type="button" class="flipset-device-btn is-active" data-device="desktop" aria-pressed="true" title="<?php esc_attr_e( 'Desktop View (100%)', 'flipset' ); ?>">
									<span class="dashicons dashicons-desktop" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Desktop View (100%)', 'flipset' ); ?></span>
								</button>
								<button type="button" class="flipset-device-btn" data-device="tablet" aria-pressed="false" title="<?php esc_attr_e( 'Tablet View (768px)', 'flipset' ); ?>">
									<span class="dashicons dashicons-tablet" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Tablet View (768px)', 'flipset' ); ?></span>
								</button>
								<button type="button" class="flipset-device-btn" data-device="mobile" aria-pressed="false" title="<?php esc_attr_e( 'Mobile View (375px)', 'flipset' ); ?>">
									<span class="dashicons dashicons-smartphone" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Mobile View (375px)', 'flipset' ); ?></span>
								</button>
							</div>
						<?php endif; ?>
						<button type="button" class="fa-btn fa-btn--secondary fa-btn--sm fa-preview__toggle" id="fa-preview-toggle" aria-expanded="true" aria-controls="fa-preview-body" data-show="<?php esc_attr_e( 'Show preview', 'flipset' ); ?>" data-hide="<?php esc_attr_e( 'Hide preview', 'flipset' ); ?>" hidden><?php esc_html_e( 'Hide preview', 'flipset' ); ?></button>
					</div>
					<div class="fa-preview__body" id="fa-preview-body">
						<?php if ( $preview ) : ?>
							<div class="fa-preview__bar">
								<label for="fa-preview-pdf"><?php esc_html_e( 'Preview PDF', 'flipset' ); ?></label>
								<select id="fa-preview-pdf" class="fa-select">
									<?php foreach ( $recent_pdfs as $pdf ) : ?>
										<option value="<?php echo esc_attr( (string) $pdf['id'] ); ?>"><?php echo esc_html( $pdf['title'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="fa-preview__stage" id="fa-preview-stage" aria-live="polite">
								<div class="fa-preview__device" id="fa-preview-device">
									<?php echo wp_kses( $preview, Flipset_Viewer::allowed_html() ); ?>
								</div>
							</div>
							<p class="fa-preview__foot"><?php esc_html_e( 'Unsaved changes are previewed here only.', 'flipset' ); ?></p>
						<?php else : ?>
							<div class="fa-empty">
								<span class="fa-empty__tile dashicons dashicons-media-document" aria-hidden="true"></span>
								<p class="fa-empty__title"><?php esc_html_e( 'Upload a PDF to preview', 'flipset' ); ?></p>
								<a class="fa-btn fa-btn--primary" href="<?php echo esc_url( admin_url( 'media-new.php' ) ); ?>"><?php esc_html_e( 'Upload PDF', 'flipset' ); ?></a>
							</div>
						<?php endif; ?>
					</div>
				</aside>
			</div>

			<?php Flipset::instance()->transfer->render_card(); ?>

			<div class="fa-savebar" id="fa-savebar" hidden>
				<span class="fa-savebar__text"><span class="dashicons dashicons-warning" aria-hidden="true"></span><?php esc_html_e( 'You have unsaved changes', 'flipset' ); ?></span>
				<span class="fa-savebar__actions">
					<button type="button" class="fa-link" id="fa-discard"><?php esc_html_e( 'Discard', 'flipset' ); ?></button>
					<button type="submit" form="<?php echo esc_attr( $form_id ); ?>" class="fa-btn fa-btn--primary fa-btn--sm" data-fa-save>
						<span><?php esc_html_e( 'Save changes', 'flipset' ); ?></span>
					</button>
				</span>
			</div>

			<div class="flipset-toast" id="flipset-toast" hidden role="status"></div>
		</div>
		<?php
	}

	/**
	 * Render the Embed a PDF screen.
	 */
	public function render_builder_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$editing_id    = isset( $_GET['embed_id'] ) ? absint( wp_unslash( $_GET['embed_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$editing_embed = $editing_id ? Flipset_Embeds::get( $editing_id ) : null;
		$saved_embeds  = Flipset_Embeds::get_all( array( 'posts_per_page' => 500 ) );
		$embed_usage   = empty( $saved_embeds ) ? array() : Flipset_Embeds::usage();

		$settings    = get_option( self::OPTION_NAME, array() );
		$recent_pdfs = $this->get_recent_pdfs( 8 );

		if ( $editing_embed ) {
			$default_pdf    = $editing_embed['file'] ?? '';
			$default_title  = $editing_embed['title'] ?? '';
			$default_name   = $editing_embed['name'] ?? '';
			$default_tags   = implode( ', ', $editing_embed['tags'] ?? array() );
			$default_width  = $editing_embed['width'] ?? '100%';
			$default_height = $editing_embed['height'] ?? '520px';
			$default_theme  = $editing_embed['theme'] ?? 'light';
			$default_page   = $editing_embed['page'] ?? 1;
			$default_view   = $editing_embed['view'] ?? 'page';
			$default_hide   = array_filter( array_map( 'trim', explode( ',', strtolower( $editing_embed['hide'] ?? '' ) ) ) );
			$default_lazy   = 'lazy' === ( $editing_embed['loading'] ?? '' );
			$default_hash   = 'false' !== ( $editing_embed['hash'] ?? 'true' );
			$default_resume = 'false' !== ( $editing_embed['resume'] ?? 'true' );
			$embed_poster   = Flipset_Viewer::sanitize_flag( $editing_embed['poster'] ?? '' );
			$default_poster = '' === $embed_poster ? ! empty( $settings['poster_mode'] ) : 'true' === $embed_poster;
		} else {
			$preview_url   = $this->get_latest_pdf_url();
			$default_pdf   = $preview_url ? $preview_url : '';
			$default_title = ! empty( $recent_pdfs[0]['title'] ) ? $recent_pdfs[0]['title'] : '';

			// Read-only prefill from the dashboard's "Customize" link.
			$pdf_param = isset( $_GET['pdf_id'] ) ? absint( wp_unslash( $_GET['pdf_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only prefill, validated below.
			if ( $pdf_param && 'application/pdf' === get_post_mime_type( $pdf_param ) ) {
				$pdf_param_url = wp_get_attachment_url( $pdf_param );
				if ( $pdf_param_url ) {
					$default_pdf   = $pdf_param_url;
					$default_title = get_the_title( $pdf_param );
				}
			}
			$default_name   = '';
			$default_tags   = '';
			$default_width  = '100%';
			$default_height = '520px';
			$default_theme  = $settings['default_theme'] ?? 'light';
			$default_page   = 1;
			$default_view   = 'page';
			$default_hide   = array();
			$default_lazy   = ! empty( $settings['lazy_loading'] );
			$default_hash   = true;
			$default_resume = true;
			$default_poster = ! empty( $settings['poster_mode'] );
		}

		$initial_preview = '';
		if ( $default_pdf ) {
			$initial_preview = Flipset::instance()->viewer->render_shortcode(
				array(
					'file'         => $default_pdf,
					'width'        => $default_width,
					'height'       => $default_height,
					'theme'        => $default_theme,
					'view'         => $default_view,
					'page'         => $default_page,
					'download'     => 'true',
					'print'        => 'true',
					'search'       => 'true',
					'theme_btn'    => 'true',
					'share'        => 'true',
					'shortcuts'    => 'true',
					'presentation' => 'true',
					'fullscreen'   => 'true',
					'poster'       => 'false',
				)
			);
		}
		?>
		<div class="wrap flipset-admin flipset-builder-wrap">
			<hr class="wp-header-end" />

			<div class="flipset-builder-header">
				<div class="flipset-builder-header-copy">
					<div class="flipset-builder-kicker">
						<span class="flipset-mark dashicons dashicons-admin-customizer" aria-hidden="true"></span>
						<h1><?php esc_html_e( 'Embed a PDF', 'flipset' ); ?></h1>
					</div>
					<p class="flipset-builder-lede">
						<?php esc_html_e( 'Pick a PDF, choose how it looks and watch the live preview, then save to get a short shortcode like [flipset id="1"]. To show many PDFs at once, use Document Gallery.', 'flipset' ); ?>
					</p>
				</div>
				<div class="flipset-builder-presets">
					<span class="flipset-presets-label"><?php esc_html_e( '1-Click Presets:', 'flipset' ); ?></span>
					<div class="flipset-presets-chips">
						<button type="button" class="flipset-preset-chip" data-preset="flipbook" title="<?php esc_attr_e( '3D realistic FlipBook with Web Audio page turn sound', 'flipset' ); ?>">
							<span class="flipset-preset-icon">✨</span> <?php esc_html_e( '3D FlipBook', 'flipset' ); ?>
						</button>
						<button type="button" class="flipset-preset-chip" data-preset="ebook" title="<?php esc_attr_e( 'Sepia theme, continuous scroll, search enabled', 'flipset' ); ?>">
							<span class="flipset-preset-icon">📖</span> <?php esc_html_e( 'E-Book Reader', 'flipset' ); ?>
						</button>
						<button type="button" class="flipset-preset-chip" data-preset="corporate" title="<?php esc_attr_e( 'Clean white theme, presentation and download enabled', 'flipset' ); ?>">
							<span class="flipset-preset-icon">💼</span> <?php esc_html_e( 'Corporate Report', 'flipset' ); ?>
						</button>
						<button type="button" class="flipset-preset-chip" data-preset="night" title="<?php esc_attr_e( 'Dark theme, fullscreen and zoom enabled', 'flipset' ); ?>">
							<span class="flipset-preset-icon">🌙</span> <?php esc_html_e( 'Night Reader', 'flipset' ); ?>
						</button>
						<button type="button" class="flipset-preset-chip" data-preset="viewonly" title="<?php esc_attr_e( 'Download and print hidden, pan and zoom allowed', 'flipset' ); ?>">
							<span class="flipset-preset-icon">🔒</span> <?php esc_html_e( 'View Only (Protected)', 'flipset' ); ?>
						</button>
						<button type="button" class="flipset-preset-chip" data-preset="minimal" title="<?php esc_attr_e( 'Lazy loaded, compact toolbar, faster initial load', 'flipset' ); ?>">
							<span class="flipset-preset-icon">⚡</span> <?php esc_html_e( 'Speed Optimized', 'flipset' ); ?>
						</button>
					</div>
				</div>
			</div>

			<!-- Builder / Saved Embeds View Switcher Tabs -->
			<div class="flipset-builder-view-nav">
				<button type="button" class="flipset-view-tab-btn is-active" data-view="builder">
					<span class="dashicons dashicons-admin-customizer" aria-hidden="true"></span>
					<span><?php esc_html_e( 'New embed', 'flipset' ); ?></span>
				</button>
				<button type="button" class="flipset-view-tab-btn" data-view="embeds">
					<span class="dashicons dashicons-portfolio" aria-hidden="true"></span>
					<span><?php esc_html_e( 'My Saved Embeds', 'flipset' ); ?></span>
					<span class="flipset-count-pill" id="flipset-embeds-count-badge"><?php echo esc_html( (string) count( $saved_embeds ) ); ?></span>
				</button>
			</div>

			<?php if ( $editing_embed ) : ?>
			<div class="flipset-builder-edit-banner">
				<div class="flipset-edit-banner-left">
					<span class="dashicons dashicons-edit" aria-hidden="true"></span>
					<span>
						<?php
						printf(
							/* translators: 1: Embed name, 2: Embed ID */
							esc_html__( 'Editing Saved Embed: %1$s (ID: #%2$d)', 'flipset' ),
							'<strong>' . esc_html( $editing_embed['name'] ) . '</strong>',
							absint( $editing_id )
						);
						?>
					</span>
				</div>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::BUILDER_SLUG ) ); ?>" class="button button-small flipset-btn-new-embed">
					<?php esc_html_e( '+ Create New Embed', 'flipset' ); ?>
				</a>
			</div>
			<?php endif; ?>

			<!-- VIEW 1: Builder Layout -->
			<div class="flipset-main-view-pane is-active" id="flipset-view-builder">
				<div class="flipset-builder-layout">
					<!-- Left Column: 3 Streamlined Tabs -->
					<div class="flipset-builder-controls">
						<div class="flipset-card flipset-builder-tabs-card">
							<!-- Left Tabs Navigation Bar (3 Compact Tabs) -->
							<div class="flipset-builder-tabs-header">
								<nav class="flipset-ctrl-tabs-nav" role="tablist">
									<button type="button" class="flipset-ctrl-tab is-active" data-tab="doc" role="tab" aria-selected="true">
										<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
										<span><?php esc_html_e( '1. Document & Style', 'flipset' ); ?></span>
									</button>
									<button type="button" class="flipset-ctrl-tab" data-tab="layout" role="tab" aria-selected="false">
										<span class="dashicons dashicons-layout" aria-hidden="true"></span>
										<span><?php esc_html_e( '2. Size & Layout', 'flipset' ); ?></span>
									</button>
									<button type="button" class="flipset-ctrl-tab" data-tab="controls" role="tab" aria-selected="false">
										<span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
										<span><?php esc_html_e( '3. Toolbar & Advanced', 'flipset' ); ?></span>
									</button>
								</nav>
							</div>

							<!-- Tab 1: Document & Style Pane -->
							<div class="flipset-ctrl-pane is-active" id="flipset-pane-doc" role="tabpanel">
								<div class="flipset-pane-body">
									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'Choose the PDF', 'flipset' ); ?></h3>
									</div>
									<div class="flipset-file-actions">
										<button type="button" class="button button-primary" id="flipset-builder-pick-pdf">
											<span class="dashicons dashicons-admin-media" aria-hidden="true"></span> <?php esc_html_e( 'Choose from Media Library', 'flipset' ); ?>
										</button>
										<button type="button" class="button" id="flipset-builder-upload-pdf">
											<span class="dashicons dashicons-upload" aria-hidden="true"></span> <?php esc_html_e( 'Upload New PDF', 'flipset' ); ?>
										</button>
									</div>

									<div class="flipset-form-row">
										<label for="flipset-builder-file" class="flipset-label"><?php esc_html_e( 'Or paste a PDF web address:', 'flipset' ); ?></label>
										<input type="url" id="flipset-builder-file" class="regular-text code" value="<?php echo esc_url( $default_pdf ); ?>" placeholder="https://example.com/document.pdf" />
									</div>

									<?php if ( ! empty( $recent_pdfs ) ) : ?>
									<div class="flipset-recent-picker">
										<span class="flipset-sublabel"><?php esc_html_e( 'Or select a recent PDF:', 'flipset' ); ?></span>
										<div class="flipset-recent-list">
											<?php foreach ( $recent_pdfs as $pdf_item ) : ?>
											<button type="button" class="flipset-recent-btn<?php echo ( $default_pdf === $pdf_item['url'] ) ? ' is-active' : ''; ?>" data-url="<?php echo esc_url( $pdf_item['url'] ); ?>" data-title="<?php echo esc_attr( $pdf_item['title'] ); ?>">
												<span class="dashicons dashicons-pdf" aria-hidden="true"></span>
												<span class="flipset-recent-title"><?php echo esc_html( $pdf_item['title'] ); ?></span>
											</button>
											<?php endforeach; ?>
										</div>
									</div>
									<?php endif; ?>

									<hr class="flipset-pane-divider" />

									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'Colors and title', 'flipset' ); ?></h3>
									</div>

									<div class="flipset-form-row">
										<label class="flipset-label"><?php esc_html_e( 'Reader colors:', 'flipset' ); ?></label>
										<div class="flipset-theme-pills">
											<label class="flipset-theme-pill flipset-theme-pill-light">
												<input type="radio" name="flipset_b_theme" value="light" <?php checked( $default_theme, 'light' ); ?> />
												<span class="flipset-pill-box">
													<span class="flipset-pill-icon">☀️</span>
													<span class="flipset-pill-label"><?php esc_html_e( 'Light', 'flipset' ); ?></span>
												</span>
											</label>
											<label class="flipset-theme-pill flipset-theme-pill-dark">
												<input type="radio" name="flipset_b_theme" value="dark" <?php checked( $default_theme, 'dark' ); ?> />
												<span class="flipset-pill-box">
													<span class="flipset-pill-icon">🌙</span>
													<span class="flipset-pill-label"><?php esc_html_e( 'Dark Mode', 'flipset' ); ?></span>
												</span>
											</label>
											<label class="flipset-theme-pill flipset-theme-pill-sepia">
												<input type="radio" name="flipset_b_theme" value="sepia" <?php checked( $default_theme, 'sepia' ); ?> />
												<span class="flipset-pill-box">
													<span class="flipset-pill-icon">☕</span>
													<span class="flipset-pill-label"><?php esc_html_e( 'Sepia (Warm)', 'flipset' ); ?></span>
												</span>
											</label>
											<label class="flipset-theme-pill flipset-theme-pill-contrast">
												<input type="radio" name="flipset_b_theme" value="contrast" <?php checked( $default_theme, 'contrast' ); ?> />
												<span class="flipset-pill-box">
													<span class="flipset-pill-icon">◐</span>
													<span class="flipset-pill-label"><?php esc_html_e( 'High contrast', 'flipset' ); ?></span>
												</span>
											</label>
											<label class="flipset-theme-pill flipset-theme-pill-auto">
												<input type="radio" name="flipset_b_theme" value="auto" <?php checked( $default_theme, 'auto' ); ?> />
												<span class="flipset-pill-box">
													<span class="flipset-pill-icon">🌓</span>
													<span class="flipset-pill-label"><?php esc_html_e( 'Auto', 'flipset' ); ?></span>
												</span>
											</label>
										</div>
									</div>

									<div class="flipset-form-row">
										<label for="flipset-builder-title" class="flipset-label"><?php esc_html_e( 'Title shown above the PDF (optional):', 'flipset' ); ?></label>
										<input type="text" id="flipset-builder-title" class="regular-text" value="<?php echo esc_attr( $default_title ); ?>" placeholder="<?php esc_attr_e( 'e.g. Official Edition', 'flipset' ); ?>" />
									</div>

									<div class="flipset-form-row">
										<label for="flipset-builder-name" class="flipset-label"><?php esc_html_e( 'Name for this embed (optional):', 'flipset' ); ?></label>
										<input type="text" id="flipset-builder-name" class="regular-text" value="<?php echo esc_attr( $default_name ); ?>" placeholder="<?php esc_attr_e( 'e.g. Annual report 2026', 'flipset' ); ?>" />
										<input type="hidden" id="flipset-builder-id" value="<?php echo esc_attr( (string) $editing_id ); ?>" />
										<p class="description"><?php esc_html_e( 'Only you see this name. It fills in by itself when you pick a PDF, so you can find the embed later in My Saved Embeds.', 'flipset' ); ?></p>
									</div>

									<div class="flipset-form-row">
										<label for="flipset-builder-tags" class="flipset-label"><?php esc_html_e( 'Tags (optional):', 'flipset' ); ?></label>
										<input type="text" id="flipset-builder-tags" class="regular-text" value="<?php echo esc_attr( $default_tags ); ?>" placeholder="<?php esc_attr_e( 'e.g. reports, 2026', 'flipset' ); ?>" />
										<p class="description"><?php esc_html_e( 'Only you see tags. Separate them with commas, and use them to find embeds in My Saved Embeds.', 'flipset' ); ?></p>
									</div>
								</div>
								<div class="flipset-pane-footer">
									<span></span>
									<button type="button" class="button flipset-tab-step" data-step-to="layout">
										<?php esc_html_e( 'Next: Size & Layout →', 'flipset' ); ?>
									</button>
								</div>
							</div>

							<!-- Tab 2: Size & Layout Pane -->
							<div class="flipset-ctrl-pane" id="flipset-pane-layout" role="tabpanel" style="display: none;">
								<div class="flipset-pane-body">
									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'Size', 'flipset' ); ?></h3>
									</div>

									<div class="flipset-grid-2">
										<div class="flipset-form-row">
											<label for="flipset-builder-width" class="flipset-label"><?php esc_html_e( 'Width:', 'flipset' ); ?></label>
											<input type="text" id="flipset-builder-width" class="regular-text" value="<?php echo esc_attr( $default_width ); ?>" placeholder="100%" />
											<div class="flipset-quick-chips">
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-width" data-val="100%">100%</button>
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-width" data-val="800px">800px</button>
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-width" data-val="640px">640px</button>
											</div>
										</div>
										<div class="flipset-form-row">
											<label for="flipset-builder-height" class="flipset-label"><?php esc_html_e( 'Height:', 'flipset' ); ?></label>
											<input type="text" id="flipset-builder-height" class="regular-text" value="<?php echo esc_attr( $default_height ); ?>" placeholder="520px" />
											<div class="flipset-quick-chips">
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-height" data-val="520px">520px</button>
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-height" data-val="650px">650px</button>
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-height" data-val="80vh">80vh</button>
											</div>
										</div>
									</div>

									<hr class="flipset-pane-divider" />

									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'First page and view', 'flipset' ); ?></h3>
									</div>

									<div class="flipset-grid-2">
										<div class="flipset-form-row">
											<label for="flipset-builder-page" class="flipset-label"><?php esc_html_e( 'Open on page:', 'flipset' ); ?></label>
											<input type="number" id="flipset-builder-page" class="small-text" min="1" value="<?php echo esc_attr( (string) $default_page ); ?>" />
										</div>
										<div class="flipset-form-row">
											<label class="flipset-label"><?php esc_html_e( 'How should it open?', 'flipset' ); ?></label>
											<div class="flipset-view-pills">
												<label class="flipset-view-pill">
													<input type="radio" name="flipset_b_view" value="page" <?php checked( $default_view, 'page' ); ?> />
													<span><?php esc_html_e( 'One page at a time', 'flipset' ); ?></span>
												</label>
												<label class="flipset-view-pill">
													<input type="radio" name="flipset_b_view" value="scroll" <?php checked( $default_view, 'scroll' ); ?> />
													<span><?php esc_html_e( 'Scroll down', 'flipset' ); ?></span>
												</label>
												<label class="flipset-view-pill">
													<input type="radio" name="flipset_b_view" value="spread" <?php checked( $default_view, 'spread' ); ?> />
													<span><?php esc_html_e( 'Two pages side by side', 'flipset' ); ?></span>
												</label>
												<label class="flipset-view-pill flipset-view-pill-flip">
													<input type="radio" name="flipset_b_view" value="flip" <?php checked( $default_view, 'flip' ); ?> />
													<span>✨ <?php esc_html_e( '3D flip book', 'flipset' ); ?></span>
												</label>
											</div>
										</div>
									</div>
								</div>
								<div class="flipset-pane-footer">
									<button type="button" class="button flipset-tab-step" data-step-to="doc">
										<?php esc_html_e( '← Back', 'flipset' ); ?>
									</button>
									<button type="button" class="button flipset-tab-step" data-step-to="controls">
										<?php esc_html_e( 'Next: Toolbar & Advanced →', 'flipset' ); ?>
									</button>
								</div>
							</div>

							<!-- Tab 3: Toolbar & Advanced Pane -->
							<div class="flipset-ctrl-pane" id="flipset-pane-controls" role="tabpanel" style="display: none;">
								<div class="flipset-pane-body">
									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'Buttons visitors see', 'flipset' ); ?></h3>
										<p class="description"><?php esc_html_e( 'Uncheck any button you want to hide from the viewer toolbar:', 'flipset' ); ?></p>
									</div>

									<div class="flipset-tool-switches-grid">
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="download" data-attr="download" data-global="<?php echo ( ! isset( $settings['allow_download'] ) || ! empty( $settings['allow_download'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'download', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">📥 <?php esc_html_e( 'Download', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-bar"><?php esc_html_e( 'Toolbar', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="print" data-attr="print" data-global="<?php echo ( ! isset( $settings['allow_print'] ) || ! empty( $settings['allow_print'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'print', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">🖨️ <?php esc_html_e( 'Print', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="search" data-attr="search" data-global="<?php echo ( ! isset( $settings['allow_search'] ) || ! empty( $settings['allow_search'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'search', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">🔍 <?php esc_html_e( 'Text Search (Ctrl+F)', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-bar"><?php esc_html_e( 'Toolbar', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="theme" data-attr="theme_btn" data-global="<?php echo ( ! isset( $settings['allow_theme'] ) || ! empty( $settings['allow_theme'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'theme', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">🎨 <?php esc_html_e( 'Theme Switcher', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="share" data-attr="share" data-global="<?php echo ( ! isset( $settings['allow_share'] ) || ! empty( $settings['allow_share'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'share', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">🔗 <?php esc_html_e( 'Share & Page Link', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="shortcuts" data-attr="shortcuts" data-global="<?php echo ( ! isset( $settings['allow_shortcuts'] ) || ! empty( $settings['allow_shortcuts'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'shortcuts', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">⌨️ <?php esc_html_e( 'Keyboard shortcuts (?)', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="fullscreen" data-attr="fullscreen" data-global="<?php echo ( ! isset( $settings['allow_fullscreen'] ) || ! empty( $settings['allow_fullscreen'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'fullscreen', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">⛶ <?php esc_html_e( 'Full Screen', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-bar"><?php esc_html_e( 'Toolbar', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="presentation" data-attr="presentation" data-global="<?php echo ( ! isset( $settings['allow_presentation'] ) || ! empty( $settings['allow_presentation'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'presentation', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">📽️ <?php esc_html_e( 'Presentation Mode', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="zoom" <?php checked( ! in_array( 'zoom', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">🔍 <?php esc_html_e( 'Zoom In / Out', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-bar"><?php esc_html_e( 'Toolbar', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="rotate" <?php checked( ! in_array( 'rotate', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">🔄 <?php esc_html_e( 'Rotate Document', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="textview" <?php checked( ! in_array( 'textview', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">📝 <?php esc_html_e( 'Text View', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="pan" <?php checked( ! in_array( 'pan', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label">✋ <?php esc_html_e( 'Hand / Pan Tool', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
									</div>

									<hr class="flipset-pane-divider" />

									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'Speed and extras', 'flipset' ); ?></h3>
									</div>

									<div class="flipset-checkbox-group">
										<label class="flipset-check-label">
											<input type="checkbox" id="flipset-builder-lazy" <?php checked( $default_lazy ); ?> />
											<span><strong><?php esc_html_e( 'Load the PDF only when it is seen', 'flipset' ); ?></strong> — <?php esc_html_e( 'The page opens faster.', 'flipset' ); ?></span>
										</label>
										<label class="flipset-check-label">
											<input type="checkbox" id="flipset-builder-hash" <?php checked( $default_hash ); ?> />
											<span><strong><?php esc_html_e( 'Link to the page being read', 'flipset' ); ?></strong> — <?php esc_html_e( 'The web address changes as pages turn, so a visitor can bookmark or share one page.', 'flipset' ); ?></span>
										</label>
										<label class="flipset-check-label">
											<input type="checkbox" id="flipset-builder-resume" <?php checked( $default_resume ); ?> />
											<span><strong><?php esc_html_e( 'Remember where the visitor stopped', 'flipset' ); ?></strong> — <?php esc_html_e( 'The PDF opens on the page they were last reading.', 'flipset' ); ?></span>
										</label>
										<label class="flipset-check-label">
											<input type="checkbox" id="flipset-builder-poster" data-site="<?php echo empty( $settings['poster_mode'] ) ? '0' : '1'; ?>" <?php checked( $default_poster ); ?> />
											<span><strong><?php esc_html_e( 'Show a cover first', 'flipset' ); ?></strong> — <?php esc_html_e( 'Shows the cover with an Open button. The PDF loads only on click. This preview always shows the PDF.', 'flipset' ); ?></span>
										</label>
									</div>
								</div>
								<div class="flipset-pane-footer">
									<button type="button" class="button flipset-tab-step" data-step-to="layout">
										<?php esc_html_e( '← Back', 'flipset' ); ?>
									</button>
									<span></span>
								</div>
							</div>
						</div>
					</div>

					<!-- Right Column: Sticky Live Preview & Output -->
					<div class="flipset-builder-sidebar">
						<div class="flipset-builder-sticky">
							<!-- Live Preview Card -->
							<div class="flipset-card flipset-builder-preview-card">
								<div class="flipset-preview-header">
									<div class="flipset-preview-title">
										<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
										<h3><?php esc_html_e( 'Real-Time Live Preview', 'flipset' ); ?></h3>
									</div>
									<div class="flipset-device-switcher" id="flipset-device-switcher">
										<button type="button" class="flipset-device-btn is-active" data-device="desktop" title="<?php esc_attr_e( 'Desktop View (100%)', 'flipset' ); ?>">
											<span class="dashicons dashicons-desktop" aria-hidden="true"></span>
										</button>
										<button type="button" class="flipset-device-btn" data-device="tablet" title="<?php esc_attr_e( 'Tablet View (768px)', 'flipset' ); ?>">
											<span class="dashicons dashicons-tablet" aria-hidden="true"></span>
										</button>
										<button type="button" class="flipset-device-btn" data-device="mobile" title="<?php esc_attr_e( 'Mobile View (375px)', 'flipset' ); ?>">
											<span class="dashicons dashicons-smartphone" aria-hidden="true"></span>
										</button>
									</div>
								</div>

								<!-- Live Preview Frame -->
								<div class="flipset-builder-frame-wrap">
									<div class="flipset-builder-frame" id="flipset-builder-frame">
										<div class="flipset-builder-preview-stage" id="flipset-builder-stage">
											<?php if ( $initial_preview ) : ?>
												<?php echo wp_kses( $initial_preview, Flipset_Viewer::allowed_html() ); ?>
											<?php else : ?>
												<div class="flipset-builder-empty-state">
													<span class="dashicons dashicons-pdf" aria-hidden="true"></span>
													<p><?php esc_html_e( 'Select or upload a PDF above to see live interactive preview.', 'flipset' ); ?></p>
												</div>
											<?php endif; ?>
										</div>
									</div>
								</div>
							</div>

							<!-- Generated Output Card -->
							<div class="flipset-card flipset-builder-output-card">
								<div class="flipset-output-tabs">
									<button type="button" class="flipset-tab-btn is-active" data-format="shortcode"><?php esc_html_e( 'Shortcode', 'flipset' ); ?></button>
									<button type="button" class="flipset-tab-btn" data-format="php"><?php esc_html_e( 'For theme developers', 'flipset' ); ?></button>
									<button type="button" class="flipset-tab-btn" data-format="block"><?php esc_html_e( 'For the block editor', 'flipset' ); ?></button>
								</div>

								<div class="flipset-output-box">
									<label class="screen-reader-text" for="flipset-builder-output"><?php esc_html_e( 'Code to copy', 'flipset' ); ?></label>
									<textarea id="flipset-builder-output" class="flipset-builder-textarea" readonly rows="3"><?php echo $editing_id ? esc_textarea( sprintf( '[flipset id="%d"]', $editing_id ) ) : ''; ?></textarea>
								</div>

								<div class="flipset-output-actions">
									<button type="button" class="button button-primary button-hero" id="flipset-builder-save">
										<span class="dashicons dashicons-saved" aria-hidden="true"></span>
										<span id="flipset-save-btn-text"><?php echo $editing_id ? esc_html__( 'Update this embed', 'flipset' ) : esc_html__( 'Save this embed', 'flipset' ); ?></span>
									</button>
									<button type="button" class="button button-secondary" id="flipset-builder-copy" title="<?php esc_attr_e( 'Copy code to clipboard', 'flipset' ); ?>">
										<span class="dashicons dashicons-clipboard" aria-hidden="true"></span> <?php esc_html_e( 'Copy', 'flipset' ); ?>
									</button>
									<button type="button" class="button button-secondary" id="flipset-builder-create-page">
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span> <?php esc_html_e( 'Show it on a new page', 'flipset' ); ?>
									</button>
								</div>

								<p class="description flipset-output-help"><?php esc_html_e( 'Easiest: click "Show it on a new page" to see it live. To use it on your own page, click Copy and paste it into the page editor.', 'flipset' ); ?></p>

								<div class="flipset-code-mode-row">
									<label class="flipset-code-mode-toggle">
										<input type="checkbox" id="flipset-toggle-raw-shortcode" />
										<span><?php esc_html_e( 'Show the long version of the shortcode (for developers)', 'flipset' ); ?></span>
									</label>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- VIEW 2: My Saved Embeds Manager -->
			<div class="flipset-main-view-pane" id="flipset-view-embeds" style="display: none;">
				<div class="flipset-card flipset-embeds-manager-card">
					<div class="flipset-manager-header">
						<div class="flipset-manager-title">
							<span class="dashicons dashicons-portfolio" aria-hidden="true"></span>
							<h2><?php esc_html_e( 'My Saved Embeds', 'flipset' ); ?></h2>
						</div>
						<div class="flipset-manager-actions">
							<input type="search" id="flipset-embeds-search" class="regular-text" placeholder="<?php esc_attr_e( 'Search embeds…', 'flipset' ); ?>" />
							<button type="button" class="button button-primary flipset-switch-to-builder">
								<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'Create New Embed', 'flipset' ); ?>
							</button>
						</div>
					</div>

					<div class="flipset-embeds-table-wrap">
						<?php if ( ! empty( $saved_embeds ) ) : ?>
						<table class="wp-list-table widefat fixed striped flipset-embeds-table">
							<thead>
								<tr>
									<th scope="col" class="column-id" style="width: 65px;"><?php esc_html_e( 'ID', 'flipset' ); ?></th>
									<th scope="col" class="column-name"><?php esc_html_e( 'Embed Name / Title', 'flipset' ); ?></th>
									<th scope="col" class="column-file"><?php esc_html_e( 'Choose the PDF', 'flipset' ); ?></th>
									<th scope="col" class="column-layout" style="width: 130px;"><?php esc_html_e( 'Layout & Theme', 'flipset' ); ?></th>
									<th scope="col" class="column-shortcode" style="width: 190px;"><?php esc_html_e( 'Shortcode', 'flipset' ); ?></th>
									<th scope="col" class="column-date" style="width: 110px;"><?php esc_html_e( 'Date', 'flipset' ); ?></th>
									<th scope="col" class="column-actions" style="width: 180px; text-align: right;"><?php esc_html_e( 'Actions', 'flipset' ); ?></th>
								</tr>
							</thead>
							<tbody id="flipset-embeds-tbody">
								<?php foreach ( $saved_embeds as $emb ) : ?>
								<tr data-embed-id="<?php echo esc_attr( (string) $emb['id'] ); ?>" data-search-text="<?php echo esc_attr( strtolower( $emb['name'] . ' ' . $emb['title'] . ' ' . wp_basename( $emb['file'] ) . ' ' . implode( ' ', $emb['tags'] ) ) ); ?>">
									<?php
									$used       = $embed_usage[ $emb['id'] ] ?? array(
										'posts'   => array(),
										'widgets' => 0,
									);
									$used_count = count( $used['posts'] ) + $used['widgets'];
									?>
									<td class="column-id"><strong>#<?php echo esc_html( (string) $emb['id'] ); ?></strong></td>
									<td class="column-name">
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::BUILDER_SLUG . '&embed_id=' . $emb['id'] ) ); ?>" class="row-title">
											<?php echo esc_html( $emb['name'] ); ?>
										</a>
										<?php if ( ! empty( $emb['title'] ) && $emb['title'] !== $emb['name'] ) : ?>
											<span class="flipset-sub-title">(<?php echo esc_html( $emb['title'] ); ?>)</span>
										<?php endif; ?>
										<?php if ( $emb['tags'] ) : ?>
											<span class="flipset-embed-tags">
												<?php foreach ( $emb['tags'] as $emb_tag ) : ?>
													<button type="button" class="flipset-embed-tag" data-tag="<?php echo esc_attr( $emb_tag ); ?>"><?php echo esc_html( $emb_tag ); ?></button>
												<?php endforeach; ?>
											</span>
										<?php endif; ?>
										<span class="flipset-embed-places">
										<?php if ( $used_count ) : ?>
											<details class="flipset-embed-used">
												<summary>
													<?php
													/* translators: %s: number of places that show this embed. */
													echo esc_html( sprintf( _n( 'Used in %s place', 'Used in %s places', $used_count, 'flipset' ), number_format_i18n( $used_count ) ) );
													?>
												</summary>
												<ul>
													<?php foreach ( $used['posts'] as $used_id ) : ?>
														<?php
														$used_title = get_the_title( $used_id );
														$used_title = '' === $used_title ? '#' . $used_id : $used_title;
														$used_link  = get_edit_post_link( $used_id );
														?>
														<li>
															<?php if ( $used_link ) : ?>
																<a href="<?php echo esc_url( $used_link ); ?>"><?php echo esc_html( $used_title ); ?></a>
															<?php else : ?>
																<?php echo esc_html( $used_title ); ?>
															<?php endif; ?>
														</li>
													<?php endforeach; ?>
													<?php if ( $used['widgets'] ) : ?>
														<li><a href="<?php echo esc_url( admin_url( 'widgets.php' ) ); ?>"><?php esc_html_e( 'Widgets', 'flipset' ); ?></a></li>
													<?php endif; ?>
												</ul>
											</details>
										<?php else : ?>
											<span class="flipset-embed-unused" title="<?php esc_attr_e( 'Looked in posts, pages, templates, widgets, Elementor and Beaver Builder. Theme PHP files are not checked.', 'flipset' ); ?>"><?php esc_html_e( 'No use found', 'flipset' ); ?></span>
										<?php endif; ?>
										</span>
									</td>
									<td class="column-file">
										<span class="flipset-file-name" title="<?php echo esc_attr( $emb['file'] ); ?>">
											📄 <?php echo esc_html( wp_basename( (string) $emb['file'] ) ); ?>
										</span>
									</td>
									<td class="column-layout">
										<span class="flipset-tag-pill is-view"><?php echo esc_html( ucfirst( $emb['view'] ) ); ?></span>
										<span class="flipset-tag-pill is-theme"><?php echo esc_html( ucfirst( $emb['theme'] ) ); ?></span>
									</td>
									<td class="column-shortcode">
										<code class="flipset-shortcode-chip" data-copy="<?php echo esc_attr( $emb['shortcode'] ); ?>" title="<?php esc_attr_e( 'Click to copy shortcode', 'flipset' ); ?>">
											<?php echo esc_html( $emb['shortcode'] ); ?>
											<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
										</code>
									</td>
									<td class="column-date"><?php echo esc_html( $emb['date'] ); ?></td>
									<td class="column-actions" style="text-align: right;">
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::BUILDER_SLUG . '&embed_id=' . $emb['id'] ) ); ?>" class="button button-small">
											<?php esc_html_e( 'Edit', 'flipset' ); ?>
										</a>
										<button type="button" class="button button-small flipset-embed-duplicate-btn" data-id="<?php echo esc_attr( (string) $emb['id'] ); ?>" title="<?php esc_attr_e( 'Duplicate this embed', 'flipset' ); ?>">
											<?php esc_html_e( 'Duplicate', 'flipset' ); ?>
										</button>
										<button type="button" class="button button-small flipset-embed-delete-btn" data-id="<?php echo esc_attr( (string) $emb['id'] ); ?>" data-used="<?php echo esc_attr( (string) $used_count ); ?>" title="<?php esc_attr_e( 'Delete this embed', 'flipset' ); ?>" style="color:#b32d2e;">
											<?php esc_html_e( 'Delete', 'flipset' ); ?>
										</button>
									</td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						<?php else : ?>
						<div class="flipset-embeds-empty-state">
							<span class="dashicons dashicons-portfolio" aria-hidden="true"></span>
							<h3><?php esc_html_e( 'No saved embeds yet', 'flipset' ); ?></h3>
							<p><?php esc_html_e( 'Pick a PDF on the Embed a PDF screen and click "Save this embed". You get a short shortcode like [flipset id="1"].', 'flipset' ); ?></p>
							<button type="button" class="button button-primary flipset-switch-to-builder">
								<?php esc_html_e( 'Embed a PDF', 'flipset' ); ?>
							</button>
						</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Document Gallery screen: pick which PDFs a [flipset_library] lists and how it looks, see it, copy it.
	 *
	 * @return void
	 */
	public function render_gallery_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$limit  = 200;
		$pdfs   = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'application/pdf',
				'posts_per_page' => $limit, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- a bounded checklist.
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		$total  = $this->count_pdfs();
		$picked = array();
		if ( isset( $_GET['ids'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preselection from the My PDFs screen.
			$picked = Flipset_Library::parse_ids( sanitize_text_field( wp_unslash( $_GET['ids'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		$choose = ! empty( $picked );
		?>
		<div class="wrap flipset-admin fa-gallery" id="flipset-gallery-page">
			<hr class="wp-header-end" />

			<div class="fa-hero">
				<div class="fa-hero__top">
					<div class="fa-hero__copy">
						<div class="fa-hero__kicker">
							<span class="fa-mark dashicons dashicons-grid-view" aria-hidden="true"></span>
							<h1 class="fa-hero__title"><?php esc_html_e( 'Document Gallery', 'flipset' ); ?></h1>
						</div>
						<p class="fa-hero__lede"><?php esc_html_e( 'Show many PDFs on one page, as a grid visitors can search and open.', 'flipset' ); ?></p>
					</div>
				</div>
			</div>

			<?php if ( empty( $pdfs ) ) : ?>
				<section class="fa-card">
					<div class="fa-card__body fa-gallery__empty">
						<h2 class="fa-card__title"><?php esc_html_e( 'Upload a PDF first', 'flipset' ); ?></h2>
						<p><?php esc_html_e( 'A gallery lists the PDFs in your Media Library. Add at least one to build a gallery.', 'flipset' ); ?></p>
						<a class="fa-btn fa-btn--primary" href="<?php echo esc_url( admin_url( 'media-new.php' ) ); ?>"><?php esc_html_e( 'Upload PDF', 'flipset' ); ?></a>
					</div>
				</section>
			<?php else : ?>
			<div class="fa-gallery__layout">
				<div class="fa-gallery__steps">
					<section class="fa-card" aria-labelledby="fa-gallery-step1">
						<div class="fa-card__head">
							<span class="fa-num" aria-hidden="true">1</span>
							<div class="fa-card__titles">
								<h2 class="fa-card__title" id="fa-gallery-step1"><?php esc_html_e( 'Which PDFs?', 'flipset' ); ?></h2>
							</div>
						</div>
						<div class="fa-card__body">
							<fieldset class="fa-gallery__modes">
								<legend class="screen-reader-text"><?php esc_html_e( 'Which PDFs?', 'flipset' ); ?></legend>
								<label class="fa-gallery__mode">
									<input type="radio" name="flipset_gallery_mode" value="all"<?php checked( ! $choose ); ?> />
									<span>
										<strong><?php esc_html_e( 'All my PDFs', 'flipset' ); ?></strong>
										<small>
											<?php
											printf(
												/* translators: %s: number of PDFs in the Media Library. */
												esc_html( _n( '%s PDF now. New uploads show up by themselves. PDFs hidden in My PDFs stay out.', '%s PDFs now. New uploads show up by themselves. PDFs hidden in My PDFs stay out.', $total, 'flipset' ) ),
												esc_html( number_format_i18n( $total ) )
											);
											?>
										</small>
									</span>
								</label>
								<label class="fa-gallery__mode">
									<input type="radio" name="flipset_gallery_mode" value="choose"<?php checked( $choose ); ?> />
									<span>
										<strong><?php esc_html_e( 'Only the PDFs I pick', 'flipset' ); ?></strong>
										<small><?php esc_html_e( 'Tick the ones to show. Nothing else will be listed.', 'flipset' ); ?></small>
									</span>
								</label>
							</fieldset>

							<div class="fa-gallery__picker" id="flipset-gallery-picker"<?php echo $choose ? '' : ' hidden'; ?>>
								<div class="fa-gallery__picker-bar">
									<label class="screen-reader-text" for="flipset-gallery-filter"><?php esc_html_e( 'Find a PDF', 'flipset' ); ?></label>
									<input type="search" id="flipset-gallery-filter" class="fa-gallery__filter" placeholder="<?php esc_attr_e( 'Find a PDF…', 'flipset' ); ?>" />
									<button type="button" class="button-link" id="flipset-gallery-all"><?php esc_html_e( 'Tick all', 'flipset' ); ?></button>
									<button type="button" class="button-link" id="flipset-gallery-none"><?php esc_html_e( 'Untick all', 'flipset' ); ?></button>
								</div>
								<ul class="fa-gallery__list" id="flipset-gallery-list">
									<?php foreach ( $pdfs as $pdf ) : ?>
										<?php
										$pdf_id   = (int) $pdf->ID;
										$thumb_id = Flipset_Thumbnails::get_thumbnail_id( $pdf_id );
										$title    = get_the_title( $pdf );
										if ( '' === $title ) {
											$title = wp_basename( (string) wp_get_attachment_url( $pdf_id ) );
										}
										?>
										<li data-title="<?php echo esc_attr( function_exists( 'mb_strtolower' ) ? mb_strtolower( $title ) : strtolower( $title ) ); ?>">
											<label>
												<input type="checkbox" name="flipset_gallery_id" value="<?php echo esc_attr( (string) $pdf_id ); ?>"<?php checked( in_array( $pdf_id, $picked, true ) ); ?> />
												<span class="fa-gallery__thumb" aria-hidden="true">
													<?php
													if ( $thumb_id ) {
														echo wp_get_attachment_image(
															$thumb_id,
															'thumbnail',
															false,
															array(
																'loading' => 'lazy',
																'alt'     => '',
															)
														);
													} else {
														echo '<span class="dashicons dashicons-media-document"></span>';
													}
													?>
												</span>
												<span class="fa-gallery__name"><?php echo esc_html( $title ); ?></span>
												<?php if ( Flipset_Library::is_hidden( $pdf_id ) ) : ?>
													<span class="fa-status is-empty" title="<?php esc_attr_e( 'Hidden from galleries that list every PDF. It shows here because you picked it.', 'flipset' ); ?>"><?php esc_html_e( 'Hidden', 'flipset' ); ?></span>
												<?php endif; ?>
											</label>
										</li>
									<?php endforeach; ?>
								</ul>
								<p class="description" id="flipset-gallery-count" aria-live="polite"></p>
								<?php if ( $total > $limit ) : ?>
									<p class="description">
										<?php
										printf(
											/* translators: %d: number of PDFs listed. */
											esc_html__( 'Showing the newest %d PDFs.', 'flipset' ),
											(int) $limit
										);
										?>
									</p>
								<?php endif; ?>
							</div>
						</div>
					</section>

					<section class="fa-card" aria-labelledby="fa-gallery-step2">
						<div class="fa-card__head">
							<span class="fa-num" aria-hidden="true">2</span>
							<div class="fa-card__titles">
								<h2 class="fa-card__title" id="fa-gallery-step2"><?php esc_html_e( 'How should it look?', 'flipset' ); ?></h2>
							</div>
						</div>
						<div class="fa-card__body">
							<div class="fa-gallery__row">
								<span class="fa-gallery__label" id="fa-gallery-layout-label"><?php esc_html_e( 'Layout', 'flipset' ); ?></span>
								<div class="fa-gallery__choices" role="radiogroup" aria-labelledby="fa-gallery-layout-label">
									<label><input type="radio" name="flipset_gallery_layout" value="grid" data-gallery-att="layout" data-default="grid" checked /> <span><?php esc_html_e( 'Grid of covers', 'flipset' ); ?></span></label>
									<label><input type="radio" name="flipset_gallery_layout" value="list" data-gallery-att="layout" data-default="grid" /> <span><?php esc_html_e( 'List', 'flipset' ); ?></span></label>
								</div>
							</div>
							<div class="fa-gallery__row">
								<label class="fa-gallery__label" for="flipset-gallery-card"><?php esc_html_e( 'Card style', 'flipset' ); ?></label>
								<select id="flipset-gallery-card" data-gallery-att="card" data-default="boxed">
									<option value="boxed"><?php esc_html_e( 'Boxed', 'flipset' ); ?></option>
									<option value="minimal"><?php esc_html_e( 'Cover only, text below', 'flipset' ); ?></option>
									<option value="overlay"><?php esc_html_e( 'Text over the cover', 'flipset' ); ?></option>
								</select>
							</div>
							<div class="fa-gallery__row">
								<span class="fa-gallery__label"><?php esc_html_e( 'Description', 'flipset' ); ?></span>
								<label class="fa-gallery__check"><input type="checkbox" id="flipset-gallery-description" data-gallery-att="description" data-default="false" /> <?php esc_html_e( 'Show each PDF\'s description', 'flipset' ); ?></label>
							</div>
							<div class="fa-gallery__row">
								<label class="fa-gallery__label" for="flipset-gallery-columns"><?php esc_html_e( 'Columns', 'flipset' ); ?></label>
								<select id="flipset-gallery-columns" data-gallery-att="columns" data-default="3">
									<?php for ( $flipset_c = 1; $flipset_c <= 6; $flipset_c++ ) : ?>
										<option value="<?php echo esc_attr( (string) $flipset_c ); ?>"<?php selected( 3, $flipset_c ); ?>><?php echo esc_html( (string) $flipset_c ); ?></option>
									<?php endfor; ?>
								</select>
							</div>
							<div class="fa-gallery__row">
								<span class="fa-gallery__label"><?php esc_html_e( 'Search', 'flipset' ); ?></span>
								<label class="fa-gallery__check"><input type="checkbox" id="flipset-gallery-search" data-gallery-att="search" data-default="true" checked /> <?php esc_html_e( 'Show a search box', 'flipset' ); ?></label>
								<label class="fa-gallery__check"><input type="checkbox" id="flipset-gallery-snippets" data-gallery-att="snippets" data-default="true" checked /> <?php esc_html_e( 'Show matching text in results', 'flipset' ); ?></label>
							</div>
							<div class="fa-gallery__row">
								<label class="fa-gallery__label" for="flipset-gallery-view"><?php esc_html_e( 'When a PDF opens', 'flipset' ); ?></label>
								<select id="flipset-gallery-view" data-gallery-att="view" data-default="">
									<option value=""><?php esc_html_e( 'Same as Flipset settings', 'flipset' ); ?></option>
									<option value="page"><?php esc_html_e( 'One page at a time', 'flipset' ); ?></option>
									<option value="spread"><?php esc_html_e( 'Two pages side by side', 'flipset' ); ?></option>
									<option value="flip"><?php esc_html_e( '3D flip book', 'flipset' ); ?></option>
									<option value="scroll"><?php esc_html_e( 'Scroll', 'flipset' ); ?></option>
								</select>
							</div>
							<div class="fa-gallery__row">
								<label class="fa-gallery__label" for="flipset-gallery-theme"><?php esc_html_e( 'Reader colors', 'flipset' ); ?></label>
								<select id="flipset-gallery-theme" data-gallery-att="theme" data-default="">
									<option value=""><?php esc_html_e( 'Same as Flipset settings', 'flipset' ); ?></option>
									<option value="light"><?php esc_html_e( 'Light', 'flipset' ); ?></option>
									<option value="dark"><?php esc_html_e( 'Dark', 'flipset' ); ?></option>
									<option value="sepia"><?php esc_html_e( 'Sepia', 'flipset' ); ?></option>
									<option value="contrast"><?php esc_html_e( 'High contrast', 'flipset' ); ?></option>
									<option value="auto"><?php esc_html_e( 'Follow the visitor', 'flipset' ); ?></option>
								</select>
							</div>

							<?php
							$flipset_terms = get_terms(
								array(
									'taxonomy'   => Flipset_Terms::CATEGORY,
									'hide_empty' => false,
								)
							);
							?>
							<?php if ( ! is_wp_error( $flipset_terms ) && ! empty( $flipset_terms ) ) : ?>
								<div class="fa-gallery__row">
									<label class="fa-gallery__label" for="flipset-gallery-category"><?php esc_html_e( 'Category', 'flipset' ); ?></label>
									<select id="flipset-gallery-category" data-gallery-att="category" data-default="">
										<option value=""><?php esc_html_e( 'All categories', 'flipset' ); ?></option>
										<?php foreach ( $flipset_terms as $flipset_term ) : ?>
											<option value="<?php echo esc_attr( $flipset_term->slug ); ?>"><?php echo esc_html( $flipset_term->name ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="fa-gallery__row">
									<span class="fa-gallery__label"><?php esc_html_e( 'Filter', 'flipset' ); ?></span>
									<div class="fa-gallery__choices">
										<label><input type="checkbox" id="flipset-gallery-catfilter" data-gallery-att="filter" data-default="false" /> <span><?php esc_html_e( 'Show category buttons to visitors', 'flipset' ); ?></span></label>
									</div>
								</div>
							<?php endif; ?>

							<details class="fa-gallery__more">
								<summary><?php esc_html_e( 'More options', 'flipset' ); ?></summary>
								<div class="fa-gallery__row">
									<label class="fa-gallery__label" for="flipset-gallery-per-page"><?php esc_html_e( 'PDFs per page', 'flipset' ); ?></label>
									<input type="number" id="flipset-gallery-per-page" min="1" max="48" value="12" data-gallery-att="per_page" data-default="12" />
								</div>
								<div class="fa-gallery__row">
									<label class="fa-gallery__label" for="flipset-gallery-pagination"><?php esc_html_e( 'More PDFs', 'flipset' ); ?></label>
									<select id="flipset-gallery-pagination" data-gallery-att="pagination" data-default="numbers">
										<option value="numbers"><?php esc_html_e( 'Page numbers', 'flipset' ); ?></option>
										<option value="load_more"><?php esc_html_e( '"Load more" button', 'flipset' ); ?></option>
									</select>
								</div>
								<div class="fa-gallery__row">
									<label class="fa-gallery__label" for="flipset-gallery-orderby"><?php esc_html_e( 'Sort by', 'flipset' ); ?></label>
									<select id="flipset-gallery-orderby" data-gallery-att="orderby" data-default="date">
										<option value="date"><?php esc_html_e( 'Date added', 'flipset' ); ?></option>
										<option value="title"><?php esc_html_e( 'Title', 'flipset' ); ?></option>
										<option value="modified"><?php esc_html_e( 'Last changed', 'flipset' ); ?></option>
									</select>
								</div>
								<div class="fa-gallery__row">
									<label class="fa-gallery__label" for="flipset-gallery-order"><?php esc_html_e( 'Order', 'flipset' ); ?></label>
									<select id="flipset-gallery-order" data-gallery-att="order" data-default="DESC">
										<option value="DESC"><?php esc_html_e( 'Newest or Z–A first', 'flipset' ); ?></option>
										<option value="ASC"><?php esc_html_e( 'Oldest or A–Z first', 'flipset' ); ?></option>
									</select>
								</div>
								<div class="fa-gallery__row">
									<label class="fa-gallery__label" for="flipset-gallery-height"><?php esc_html_e( 'Reader height', 'flipset' ); ?></label>
									<select id="flipset-gallery-height" data-gallery-att="height" data-default="">
										<option value=""><?php esc_html_e( 'Same as Flipset settings', 'flipset' ); ?></option>
										<option value="500px"><?php esc_html_e( 'Short (500px)', 'flipset' ); ?></option>
										<option value="650px"><?php esc_html_e( 'Medium (650px)', 'flipset' ); ?></option>
										<option value="800px"><?php esc_html_e( 'Tall (800px)', 'flipset' ); ?></option>
										<option value="85vh"><?php esc_html_e( 'Almost the whole screen', 'flipset' ); ?></option>
									</select>
								</div>
								<div class="fa-gallery__row">
									<span class="fa-gallery__label"><?php esc_html_e( 'Visitors can', 'flipset' ); ?></span>
									<div class="fa-gallery__choices fa-gallery__choices--stack">
										<label><input type="checkbox" id="flipset-gallery-sort" data-gallery-att="sort_control" data-default="false" /> <span><?php esc_html_e( 'Change the sort order', 'flipset' ); ?></span></label>
										<label><input type="checkbox" id="flipset-gallery-toggle" data-gallery-att="layout_toggle" data-default="false" /> <span><?php esc_html_e( 'Switch between grid and list', 'flipset' ); ?></span></label>
									</div>
								</div>
							</details>
						</div>
					</section>
				</div>

				<section class="fa-card fa-gallery__result" aria-labelledby="fa-gallery-step3">
					<div class="fa-card__head">
						<span class="fa-num" aria-hidden="true">3</span>
						<div class="fa-card__titles">
							<h2 class="fa-card__title" id="fa-gallery-step3"><?php esc_html_e( 'Preview and use it', 'flipset' ); ?></h2>
							<p class="fa-card__sub"><?php esc_html_e( 'Opening a document works here. Search, sorting and page links work on the page itself.', 'flipset' ); ?></p>
						</div>
					</div>
					<div class="fa-card__body">
						<div class="flipset-gallery-preview" id="flipset-gallery-preview" aria-live="polite"></div>

						<div class="fa-gallery__use">
							<div class="fa-gallery__use-actions">
								<button type="button" class="fa-btn fa-btn--primary" id="flipset-gallery-create"><?php esc_html_e( 'Create a page with this gallery', 'flipset' ); ?></button>
								<button type="button" class="fa-btn fa-btn--secondary" id="flipset-gallery-copy"><?php esc_html_e( 'Copy shortcode', 'flipset' ); ?></button>
							</div>
							<p class="fa-gallery__created" id="flipset-gallery-created" role="status" hidden></p>
							<label class="fa-gallery__label" for="flipset-gallery-output"><?php esc_html_e( 'Shortcode, to paste into any page', 'flipset' ); ?></label>
							<textarea id="flipset-gallery-output" class="flipset-gallery-output" rows="2" readonly></textarea>
						</div>
					</div>
				</section>
			</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * AJAX: make a draft page that holds a [flipset_library] shortcode from the Document Gallery screen.
	 *
	 * @return void
	 */
	public function ajax_create_gallery_page() {
		check_ajax_referer( 'flipset_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_pages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		$shortcode = isset( $_POST['shortcode'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['shortcode'] ) ) ) : '';
		// Only a library shortcode with plain key="value" attributes can be turned into a page here.
		if ( ! preg_match( '/^\[flipset_library( [a-z_]+="[^"\[\]]*")*\]$/', $shortcode ) ) {
			wp_send_json_error( array( 'message' => __( 'That is not a gallery shortcode.', 'flipset' ) ) );
		}

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => __( 'Document gallery', 'flipset' ),
				'post_content' => '<!-- wp:shortcode -->' . "\n" . $shortcode . "\n" . '<!-- /wp:shortcode -->',
			),
			true
		);
		if ( is_wp_error( $page_id ) || ! $page_id ) {
			wp_send_json_error( array( 'message' => is_wp_error( $page_id ) ? $page_id->get_error_message() : __( 'Could not create the page.', 'flipset' ) ) );
		}

		wp_send_json_success(
			array(
				'id'      => $page_id,
				'editUrl' => get_edit_post_link( $page_id, 'raw' ),
				'viewUrl' => get_preview_post_link( $page_id ),
			)
		);
	}

	/**
	 * Aggregate processing state of one PDF for the Documents list.
	 *
	 * 'attention' = checked and not tagged; 'pending' = a thumbnail, text
	 * extraction or accessibility check is still outstanding; otherwise 'ready'.
	 *
	 * @param int  $id       Attachment ID.
	 * @param bool $index_on Whether PDF text indexing is enabled.
	 * @param bool $a11y_on  Whether accessibility checks are enabled.
	 * @return string One of 'ready', 'pending', 'attention'.
	 */
	private function doc_status( $id, $index_on, $a11y_on ) {
		$a11y_done = Flipset_A11y::is_checked( $id );
		if ( $a11y_on && $a11y_done && ! Flipset_A11y::is_tagged( $id ) ) {
			return 'attention';
		}
		if ( ! Flipset_Thumbnails::get_thumbnail_id( $id )
			|| ( $index_on && ! Flipset_SEO::is_indexed( $id ) )
			|| ( $a11y_on && ! $a11y_done ) ) {
			return 'pending';
		}
		return 'ready';
	}

	/**
	 * Bulk action controls shown on My PDFs while PDFs are ticked.
	 *
	 * @return void
	 */
	private function render_bulk_controls() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		$taxonomy   = get_taxonomy( Flipset_Terms::CATEGORY );
		$can_create = $taxonomy && current_user_can( $taxonomy->cap->manage_terms );
		$categories = get_terms(
			array(
				'taxonomy'   => Flipset_Terms::CATEGORY,
				'hide_empty' => false,
			)
		);
		?>
		<span class="fa-bulk" id="flipset-bulk">
			<label class="screen-reader-text" for="flipset-bulk-action"><?php esc_html_e( 'Bulk action', 'flipset' ); ?></label>
			<select id="flipset-bulk-action">
				<option value=""><?php esc_html_e( 'Bulk actions', 'flipset' ); ?></option>
				<option value="category_add"><?php esc_html_e( 'Add to category', 'flipset' ); ?></option>
				<option value="category_remove"><?php esc_html_e( 'Remove from category', 'flipset' ); ?></option>
				<option value="tag_add"><?php esc_html_e( 'Add tags', 'flipset' ); ?></option>
				<option value="tag_remove"><?php esc_html_e( 'Remove tags', 'flipset' ); ?></option>
				<option value="hide"><?php esc_html_e( 'Hide from galleries', 'flipset' ); ?></option>
				<option value="show"><?php esc_html_e( 'Show in galleries', 'flipset' ); ?></option>
			</select>
			<select id="flipset-bulk-category" aria-label="<?php esc_attr_e( 'Category', 'flipset' ); ?>" hidden>
				<option value=""><?php esc_html_e( 'Choose a category', 'flipset' ); ?></option>
				<?php foreach ( is_array( $categories ) ? $categories : array() as $category ) : ?>
					<option value="<?php echo esc_attr( (string) $category->term_id ); ?>"><?php echo esc_html( str_repeat( '— ', count( get_ancestors( $category->term_id, Flipset_Terms::CATEGORY, 'taxonomy' ) ) ) . $category->name ); ?></option>
				<?php endforeach; ?>
				<?php if ( $can_create ) : ?>
					<option value="new"><?php esc_html_e( 'New category…', 'flipset' ); ?></option>
				<?php endif; ?>
			</select>
			<input type="text" id="flipset-bulk-name" data-new-label="<?php esc_attr_e( 'New category name', 'flipset' ); ?>" data-tag-label="<?php esc_attr_e( 'Tags, separated by commas', 'flipset' ); ?>" hidden />
			<button type="button" class="fa-btn fa-btn--secondary fa-btn--sm" id="flipset-bulk-apply" disabled><?php esc_html_e( 'Apply', 'flipset' ); ?></button>
		</span>
		<?php
	}

	/**
	 * Render the My PDFs screen.
	 */
	public function render_documents_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab_param    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'documents'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_tab  = in_array( $tab_param, array( 'documents', 'docs', 'features' ), true ) ? $tab_param : 'documents';
		$paged        = max( 1, absint( wp_unslash( $_GET['paged'] ?? 1 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search       = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status_param = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status       = in_array( $status_param, array( 'all', 'ready', 'pending', 'attention' ), true ) ? $status_param : 'all';
		$settings     = get_option( self::OPTION_NAME, array() );
		$index_on     = ! isset( $settings['index_pdf_text'] ) || ! empty( $settings['index_pdf_text'] );
		$a11y_on      = Flipset_A11y::checking_enabled();

		$docs_url    = admin_url( 'admin.php?page=' . self::DOCS_SLUG );
		$guide_url   = add_query_arg( 'tab', 'docs', $docs_url );
		$feat_url    = add_query_arg( 'tab', 'features', $docs_url );
		$builder_url = admin_url( 'admin.php?page=' . self::BUILDER_SLUG );
		$gallery_url = admin_url( 'admin.php?page=' . self::GALLERY_SLUG );

		$query     = null;
		$total     = 0;
		$max_pages = 1;
		$counts    = array(
			'all'       => 0,
			'ready'     => 0,
			'pending'   => 0,
			'attention' => 0,
		);
		$counts_ok = true;
		$lib_total = 0;

		if ( 'documents' === $current_tab ) {
			$lib_total = $this->count_pdfs();
			$base_args = array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => 'application/pdf',
				's'                      => $search,
				'flipset_content_search' => ( '' !== $search ),
			);

			// One light pass over the matching IDs powers the status chips and filter.
			$id_query  = new WP_Query(
				array_merge(
					$base_args,
					array(
						'fields'         => 'ids',
						'posts_per_page' => 1000, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs only, bounded.
						'no_found_rows'  => true,
						'orderby'        => 'date',
						'order'          => 'DESC',
					)
				)
			);
			$ids       = array_map( 'intval', $id_query->posts );
			$counts_ok = count( $ids ) < 1000;
			update_meta_cache( 'post', $ids );

			$by_status = array();
			foreach ( $ids as $doc_id ) {
				$st                   = $this->doc_status( $doc_id, $index_on, $a11y_on );
				$by_status[ $doc_id ] = $st;
				++$counts[ $st ];
			}
			$counts['all'] = count( $ids );

			if ( 'all' === $status ) {
				$query     = new WP_Query(
					array_merge(
						$base_args,
						array(
							'posts_per_page' => 20,
							'paged'          => $paged,
							'orderby'        => 'date',
							'order'          => 'DESC',
						)
					)
				);
				$total     = (int) $query->found_posts;
				$max_pages = (int) $query->max_num_pages;

				// A page number past the end falls back to the last page.
				if ( $paged > 1 && ! $query->have_posts() ) {
					$paged     = $counts_ok ? max( 1, (int) ceil( $counts['all'] / 20 ) ) : 1;
					$query     = new WP_Query(
						array_merge(
							$base_args,
							array(
								'posts_per_page' => 20,
								'paged'          => $paged,
								'orderby'        => 'date',
								'order'          => 'DESC',
							)
						)
					);
					$total     = (int) $query->found_posts;
					$max_pages = max( 1, (int) $query->max_num_pages );
				}
			} else {
				$filtered  = array_keys( array_filter( $by_status, fn( $st ) => $st === $status ) );
				$total     = count( $filtered );
				$max_pages = max( 1, (int) ceil( $total / 20 ) );
				$paged     = min( $paged, $max_pages );
				$slice     = array_slice( $filtered, ( $paged - 1 ) * 20, 20 );
				$query     = new WP_Query(
					array(
						'post_type'      => 'attachment',
						'post_status'    => 'inherit',
						'post_mime_type' => 'application/pdf',
						'post__in'       => $slice ? $slice : array( 0 ),
						'orderby'        => 'post__in',
						'posts_per_page' => 20,
						'no_found_rows'  => true,
					)
				);
			}
		}

		$untagged_n = 0;
		if ( $a11y_on && $query && $query->have_posts() ) {
			foreach ( $query->posts as $attachment ) {
				if ( Flipset_A11y::is_checked( $attachment->ID ) && ! Flipset_A11y::is_tagged( $attachment->ID ) ) {
					++$untagged_n;
				}
			}
		}

		$ledes = array(
			'documents' => __( 'Every PDF in your Media Library, ready to embed. No duplicate storage.', 'flipset' ),
			'docs'      => __( 'Shortcodes, blocks, deep links and page builders, all in one reference.', 'flipset' ),
			'features'  => __( 'Everything Flipset can do. Fast, local and accessible.', 'flipset' ),
		);
		?>
		<div class="wrap flipset-admin flipset-docs">
			<hr class="wp-header-end" />

			<div class="fa-hero fa-docs-hero">
				<div class="fa-hero__top">
					<div class="fa-hero__copy">
						<div class="fa-hero__kicker">
							<span class="fa-mark dashicons dashicons-book-alt" aria-hidden="true"></span>
							<h1 class="fa-hero__title"><?php esc_html_e( 'My PDFs', 'flipset' ); ?></h1>
						</div>
						<p class="fa-hero__lede"><?php echo esc_html( $ledes[ $current_tab ] ); ?></p>
					</div>
					<div class="fa-hero__side">
						<div class="fa-hero__actions">
							<a class="fa-btn fa-btn--primary" href="<?php echo esc_url( admin_url( 'media-new.php' ) ); ?>">
								<span class="dashicons dashicons-upload" aria-hidden="true"></span>
								<?php esc_html_e( 'Upload PDF', 'flipset' ); ?>
							</a>
							<a class="fa-btn fa-btn--ghost-dark" href="<?php echo esc_url( $builder_url ); ?>">
								<span class="dashicons dashicons-admin-customizer" aria-hidden="true"></span>
								<?php esc_html_e( 'Embed a PDF', 'flipset' ); ?>
							</a>
						</div>
					</div>
				</div>
			</div>

			<nav class="fa-segmented fa-docs-nav" aria-label="<?php esc_attr_e( 'My PDFs sections', 'flipset' ); ?>">
				<a class="fa-segmented__btn<?php echo 'documents' === $current_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( $docs_url ); ?>"<?php echo 'documents' === $current_tab ? ' aria-current="page"' : ''; ?>>
					<span aria-hidden="true">📄</span>
					<span><?php esc_html_e( 'PDF list', 'flipset' ); ?></span>
					<span class="fa-pill"><?php echo esc_html( (string) $this->count_pdfs() ); ?></span>
				</a>
				<a class="fa-segmented__btn<?php echo 'docs' === $current_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( $guide_url ); ?>"<?php echo 'docs' === $current_tab ? ' aria-current="page"' : ''; ?>>
					<span aria-hidden="true">📘</span>
					<span><?php esc_html_e( 'User Guide', 'flipset' ); ?></span>
				</a>
				<a class="fa-segmented__btn<?php echo 'features' === $current_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( $feat_url ); ?>"<?php echo 'features' === $current_tab ? ' aria-current="page"' : ''; ?>>
					<span aria-hidden="true">⭐</span>
					<span><?php esc_html_e( 'All Features', 'flipset' ); ?></span>
				</a>
			</nav>

			<?php if ( 'features' === $current_tab ) : ?>
				<?php $this->render_features_tab(); ?>
			<?php elseif ( 'docs' === $current_tab ) : ?>
				<?php $this->render_user_guide_tab(); ?>
			<?php else : ?>

			<section class="fa-card fa-howto" id="fa-howto" aria-labelledby="fa-howto-title">
				<div class="fa-card__head">
					<span class="fa-card__icon dashicons dashicons-lightbulb" aria-hidden="true"></span>
					<div class="fa-card__titles">
						<h2 class="fa-card__title" id="fa-howto-title"><?php esc_html_e( '4 ways to embed your documents', 'flipset' ); ?></h2>
					</div>
					<button type="button" class="fa-btn fa-btn--secondary fa-btn--sm fa-card__action" id="fa-howto-toggle" aria-expanded="true" aria-controls="fa-howto-body" data-show="<?php esc_attr_e( 'Show', 'flipset' ); ?>" data-hide="<?php esc_attr_e( 'Hide', 'flipset' ); ?>">
						<?php esc_html_e( 'Hide', 'flipset' ); ?>
					</button>
				</div>
				<div class="fa-howto__body" id="fa-howto-body">
					<div class="fa-card__body">
						<div class="fa-tiles fa-tiles--4">
							<div class="fa-tile">
								<span class="fa-num" aria-hidden="true">1</span>
								<div class="fa-tile__copy">
									<span class="fa-tile__title"><?php esc_html_e( 'Embed a PDF', 'flipset' ); ?></span>
									<p><?php esc_html_e( 'Open Embed a PDF to choose the look (3D flip book, colors, buttons), then copy the short code it gives you.', 'flipset' ); ?></p>
								</div>
							</div>
							<div class="fa-tile">
								<span class="fa-num" aria-hidden="true">2</span>
								<div class="fa-tile__copy">
									<span class="fa-tile__title"><?php esc_html_e( 'Copy and paste', 'flipset' ); ?></span>
									<p><?php esc_html_e( 'Click the copy button on any PDF below, then paste it into a page, a post or a widget.', 'flipset' ); ?></p>
								</div>
							</div>
							<div class="fa-tile">
								<span class="fa-num" aria-hidden="true">3</span>
								<div class="fa-tile__copy">
									<span class="fa-tile__title"><?php esc_html_e( 'See it live', 'flipset' ); ?></span>
									<p><?php esc_html_e( 'Under any PDF below, click "Show on a page" to see it live in a new tab.', 'flipset' ); ?></p>
								</div>
							</div>
							<div class="fa-tile">
								<span class="fa-num" aria-hidden="true">4</span>
								<div class="fa-tile__copy">
									<span class="fa-tile__title"><?php esc_html_e( 'Block or pasted link', 'flipset' ); ?></span>
									<p><?php esc_html_e( 'In the page editor, add the "Flipset Viewer" block, or paste a link to a PDF on a line of its own.', 'flipset' ); ?></p>
								</div>
							</div>
						</div>
					</div>
					<div class="fa-infobar">
						<span class="fa-infobar__text">
							<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
							<?php esc_html_e( 'When you open this screen, Flipset makes a cover picture for each PDF, makes its text searchable on your site, and checks it for screen readers. This can take a moment.', 'flipset' ); ?>
						</span>
						<a class="fa-link" href="<?php echo esc_url( $guide_url ); ?>"><?php esc_html_e( 'Open the User Guide', 'flipset' ); ?> &rarr;</a>
					</div>
				</div>
			</section>

			<p class="flipset-thumb-status" hidden><?php esc_html_e( 'Getting your PDFs ready: covers, search and screen-reader checks. Please keep this page open.', 'flipset' ); ?></p>

				<?php if ( $untagged_n ) : ?>
				<div class="notice notice-warning inline flipset-a11y-notice">
					<p>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: number of untagged PDFs on this page. */
								_n(
									'%s PDF on this page is not tagged. Screen readers may not follow the intended reading order. Export tagged PDFs from Word, InDesign, or Acrobat.',
									'%s PDFs on this page are not tagged. Screen readers may not follow the intended reading order. Export tagged PDFs from Word, InDesign, or Acrobat.',
									$untagged_n,
									'flipset'
								),
								number_format_i18n( $untagged_n )
							)
						);
						?>
					</p>
				</div>
				<?php endif; ?>

			<section class="fa-card fa-docs-card" aria-label="<?php esc_attr_e( 'Documents', 'flipset' ); ?>">
				<div class="fa-docs-toolbar">
					<form method="get" class="fa-search flipset-docs-search" role="search">
						<input type="hidden" name="page" value="<?php echo esc_attr( self::DOCS_SLUG ); ?>" />
						<?php if ( 'all' !== $status ) : ?>
							<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>" />
						<?php endif; ?>
						<label class="screen-reader-text" for="flipset-docs-search"><?php esc_html_e( 'Search documents', 'flipset' ); ?></label>
						<span class="fa-search__icon dashicons dashicons-search" aria-hidden="true"></span>
						<input type="search" class="fa-search__input" id="flipset-docs-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search documents…', 'flipset' ); ?>" />
						<button type="submit" class="fa-btn fa-btn--secondary fa-btn--sm" id="search-submit"><?php esc_html_e( 'Search', 'flipset' ); ?></button>
					</form>

					<div class="fa-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by status', 'flipset' ); ?>">
						<?php
						$filters = array(
							'all'       => __( 'All', 'flipset' ),
							'ready'     => __( 'Ready', 'flipset' ),
							'pending'   => __( 'Getting ready', 'flipset' ),
							'attention' => __( 'Can improve', 'flipset' ),
						);
						foreach ( $filters as $key => $label ) :
							$link = add_query_arg(
								array_filter(
									array(
										'status' => 'all' === $key ? '' : $key,
										's'      => $search,
									),
									'strlen'
								),
								$docs_url
							);
							?>
							<a class="fa-chip fa-chip--light<?php echo $status === $key ? ' is-active' : ''; ?>" href="<?php echo esc_url( $link ); ?>"<?php echo $status === $key ? ' aria-current="true"' : ''; ?>>
								<?php echo esc_html( $label ); ?>
								<?php if ( $counts_ok ) : ?>
									<span class="fa-chip__count"><?php echo esc_html( (string) $counts[ $key ] ); ?></span>
								<?php endif; ?>
							</a>
						<?php endforeach; ?>
					</div>

					<span class="fa-docs-count">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: number of PDFs */
								_n( '%s document', '%s documents', $total, 'flipset' ),
								number_format_i18n( $total )
							)
						);
						?>
					</span>
				</div>

				<?php if ( $query && $query->have_posts() ) : ?>
				<div class="fa-docs-pickbar" id="flipset-docs-pickbar" data-gallery-url="<?php echo esc_url( $gallery_url ); ?>" hidden>
					<span id="flipset-docs-pickcount" aria-live="polite"></span>
					<?php $this->render_bulk_controls(); ?>
					<a class="fa-btn fa-btn--primary fa-btn--sm" id="flipset-docs-pickgo" href="<?php echo esc_url( $gallery_url ); ?>"><?php esc_html_e( 'Make a gallery from these', 'flipset' ); ?></a>
				</div>
				<div class="fa-table-wrap">
				<table class="flipset-docs-table fa-table">
					<thead>
						<tr>
							<th scope="col" class="fa-col-pick"><input type="checkbox" id="flipset-doc-pick-all" aria-label="<?php esc_attr_e( 'Select all PDFs on this page', 'flipset' ); ?>" /></th>
							<th scope="col" class="flipset-docs-thumb-col"><?php esc_html_e( 'Preview', 'flipset' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Document', 'flipset' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Site search', 'flipset' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Accessibility', 'flipset' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Shortcode', 'flipset' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $query->posts as $attachment ) : ?>
							<?php
							$url   = wp_get_attachment_url( $attachment->ID );
							$path  = get_attached_file( $attachment->ID );
							$bytes = ( $path && file_exists( $path ) ) ? filesize( $path ) : 0;
							$size  = $bytes ? size_format( $bytes ) : '—';
							$code  = sprintf( '[flipset file="%s"]', esc_url_raw( $url ) );
							$edit  = admin_url( 'upload.php?item=' . (int) $attachment->ID );
							$title = get_the_title( $attachment );
							if ( '' === $title ) {
								$title = wp_basename( $url );
							}
							$thumb_id    = Flipset_Thumbnails::get_thumbnail_id( $attachment->ID );
							$has_cover   = (bool) Flipset_Thumbnails::get_cover_id( $attachment->ID );
							$indexed     = Flipset_SEO::is_indexed( $attachment->ID );
							$has_text    = $indexed && '' !== Flipset_SEO::get_extracted_text( $attachment->ID );
							$a11y_done   = Flipset_A11y::is_checked( $attachment->ID );
							$a11y_tagged = $a11y_done && Flipset_A11y::is_tagged( $attachment->ID );
							$open_url    = add_query_arg( 'pdf_id', (int) $attachment->ID, $builder_url );
							$lib_hidden  = Flipset_Library::is_hidden( $attachment->ID );
							?>
							<tr
								data-pdf-id="<?php echo esc_attr( (string) $attachment->ID ); ?>"
								data-library-hidden="<?php echo $lib_hidden ? '1' : '0'; ?>"
								data-pdf-url="<?php echo esc_url( $url ); ?>"
								data-pdf-title="<?php echo esc_attr( $title ); ?>"
								data-needs-thumb="<?php echo $thumb_id ? '0' : '1'; ?>"
								data-has-cover="<?php echo $has_cover ? '1' : '0'; ?>"
								data-needs-index="<?php echo ( $index_on && ! $indexed ) ? '1' : '0'; ?>"
								data-needs-a11y="<?php echo ( $a11y_on && ! $a11y_done ) ? '1' : '0'; ?>"
							>
								<td class="fa-col-pick">
									<input type="checkbox" class="flipset-doc-pick" value="<?php echo esc_attr( (string) $attachment->ID ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: PDF title. */ __( 'Select %s', 'flipset' ), $title ) ); ?>" />
								</td>
								<td class="flipset-docs-thumb-col fa-col-thumb">
									<?php if ( $thumb_id ) : ?>
										<?php
										echo wp_get_attachment_image(
											$thumb_id,
											'thumbnail',
											false,
											array(
												'class' => 'flipset-docs-thumb-img',
												'alt'   => $title,
											)
										);
										?>
									<?php else : ?>
										<span
											class="flipset-thumb-placeholder"
											data-pdf-id="<?php echo esc_attr( (string) $attachment->ID ); ?>"
											data-pdf-url="<?php echo esc_url( $url ); ?>"
											data-pdf-title="<?php echo esc_attr( $title ); ?>"
										></span>
									<?php endif; ?>
								</td>
								<td class="fa-col-doc">
									<a class="fa-doc__title" href="<?php echo esc_url( $edit ); ?>" title="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $title ); ?></a>
									<span class="fa-doc__meta">
										<?php
										echo esc_html( $size . ' · ' . get_the_date( '', $attachment ) . ' · ' );
										printf(
											/* translators: %s: Media Library ID of the PDF, as used in ids="12,34". */
											esc_html__( 'ID %s', 'flipset' ),
											'<code class="fa-doc__id" title="' . esc_attr__( 'Media Library ID. Use it in ids="…" or exclude="…" of [flipset_library].', 'flipset' ) . '">' . esc_html( (string) $attachment->ID ) . '</code>'
										);
										?>
									</span>
									<?php
									$doc_terms = get_the_terms( $attachment->ID, Flipset_Terms::CATEGORY );
									if ( is_array( $doc_terms ) ) :
										?>
										<span class="fa-doc__meta fa-doc__terms"><?php echo esc_html( implode( ', ', wp_list_pluck( $doc_terms, 'name' ) ) ); ?></span>
									<?php endif; ?>
									<span class="fa-status is-empty flipset-doc-hidden-badge" title="<?php esc_attr_e( 'Left out of galleries that show every PDF. You can still embed it on its own, or pick it by name in the Document Gallery.', 'flipset' ); ?>"<?php echo $lib_hidden ? '' : ' hidden'; ?>><?php esc_html_e( 'Hidden from galleries', 'flipset' ); ?></span>
									<div class="fa-row-actions">
										<button type="button" class="fa-link flipset-doc-create-test-btn" data-pdf-url="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Show on a page', 'flipset' ); ?></button>
										<a class="fa-link" href="<?php echo esc_url( $open_url ); ?>"><?php esc_html_e( 'Customize', 'flipset' ); ?></a>
										<?php if ( current_user_can( 'upload_files' ) ) : ?>
											<a class="fa-link" href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Categories', 'flipset' ); ?></a>
											<button type="button" class="fa-link flipset-doc-cover-btn"><?php esc_html_e( 'Change cover', 'flipset' ); ?></button>
											<button type="button" class="fa-link flipset-doc-cover-reset"<?php echo $has_cover ? '' : ' hidden'; ?>><?php esc_html_e( 'Reset cover', 'flipset' ); ?></button>
											<button type="button" class="fa-link flipset-doc-library-toggle" aria-pressed="<?php echo $lib_hidden ? 'true' : 'false'; ?>"><?php echo $lib_hidden ? esc_html__( 'Show in gallery', 'flipset' ) : esc_html__( 'Hide from gallery', 'flipset' ); ?></button>
										<?php endif; ?>
										<a class="fa-link" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open file', 'flipset' ); ?></a>
									</div>
								</td>
								<td class="fa-col-search">
									<?php if ( $indexed && $has_text ) : ?>
										<span class="fa-status flipset-index-status is-ready" title="<?php esc_attr_e( 'Done. The search on your site can find words inside this PDF.', 'flipset' ); ?>"><?php esc_html_e( 'Searchable', 'flipset' ); ?></span>
									<?php elseif ( $indexed ) : ?>
										<span class="fa-status flipset-index-status is-empty" title="<?php esc_attr_e( 'This PDF is a picture of pages, with no text to search.', 'flipset' ); ?>"><?php esc_html_e( 'Image only', 'flipset' ); ?></span>
									<?php elseif ( ! $index_on ) : ?>
										<span class="fa-status is-empty" title="<?php esc_attr_e( 'PDF text indexing is turned off in Settings.', 'flipset' ); ?>"><?php esc_html_e( 'Off', 'flipset' ); ?></span>
									<?php else : ?>
										<span class="fa-status flipset-index-status is-pending" title="<?php esc_attr_e( 'Getting this PDF ready for search. Please keep this page open.', 'flipset' ); ?>"><?php esc_html_e( 'Checking…', 'flipset' ); ?></span>
									<?php endif; ?>
								</td>
								<td class="fa-col-a11y">
									<?php if ( $a11y_done && $a11y_tagged ) : ?>
										<span class="fa-status flipset-a11y-status is-ready" title="<?php esc_attr_e( 'Good. Screen readers can follow this PDF.', 'flipset' ); ?>"><?php esc_html_e( 'Good', 'flipset' ); ?></span>
									<?php elseif ( $a11y_done ) : ?>
										<span
											class="fa-status flipset-a11y-status is-warn"
											title="<?php esc_attr_e( 'Blind visitors may find this PDF hard to follow. To improve it, save the PDF again from Word, InDesign or Acrobat with the "tagged PDF" option on.', 'flipset' ); ?>"
										><?php esc_html_e( 'Can improve', 'flipset' ); ?></span>
									<?php elseif ( ! $a11y_on ) : ?>
										<span class="fa-status is-empty" title="<?php esc_attr_e( 'Accessibility checks are turned off in Settings.', 'flipset' ); ?>"><?php esc_html_e( 'Off', 'flipset' ); ?></span>
									<?php else : ?>
										<span class="fa-status flipset-a11y-status is-pending" title="<?php esc_attr_e( 'Checking this PDF for screen readers. Please keep this page open.', 'flipset' ); ?>"><?php esc_html_e( 'Checking…', 'flipset' ); ?></span>
									<?php endif; ?>
								</td>
								<td class="fa-col-code">
									<div class="fa-code-chip">
										<code class="flipset-docs-shortcode" title="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $code ); ?></code>
										<button type="button" class="fa-icon-btn flipset-copy-btn" data-flipset-copy="<?php echo esc_attr( $code ); ?>" aria-label="<?php esc_attr_e( 'Copy shortcode', 'flipset' ); ?>" title="<?php esc_attr_e( 'Copy shortcode', 'flipset' ); ?>">
											<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
											<span class="dashicons dashicons-yes fa-icon-btn__done" aria-hidden="true"></span>
										</button>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				</div>

					<?php if ( $max_pages > 1 ) : ?>
					<div class="fa-pager">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%' ),
									'format'    => '',
									'total'     => $max_pages,
									'current'   => $paged,
									'prev_text' => '&laquo;',
									'next_text' => '&raquo;',
								)
							)
						);
						?>
					</div>
					<?php endif; ?>
				<?php else : ?>
					<div class="fa-empty flipset-docs-empty">
						<span class="fa-empty__tile dashicons dashicons-media-document" aria-hidden="true"></span>
						<?php if ( '' !== $search ) : ?>
							<p class="fa-empty__title">
								<?php
								/* translators: %s: the search term. */
								echo esc_html( sprintf( __( 'No documents match "%s"', 'flipset' ), $search ) );
								?>
							</p>
							<a class="fa-btn fa-btn--primary" href="<?php echo esc_url( $docs_url ); ?>"><?php esc_html_e( 'Clear search', 'flipset' ); ?></a>
						<?php elseif ( 'all' !== $status ) : ?>
							<p class="fa-empty__title"><?php esc_html_e( 'No documents in this status.', 'flipset' ); ?></p>
							<a class="fa-btn fa-btn--secondary" href="<?php echo esc_url( $docs_url ); ?>"><?php esc_html_e( 'Show all documents', 'flipset' ); ?></a>
						<?php else : ?>
							<p class="fa-empty__title"><?php esc_html_e( 'No PDFs yet', 'flipset' ); ?></p>
							<a class="fa-btn fa-btn--primary" href="<?php echo esc_url( admin_url( 'media-new.php' ) ); ?>"><?php esc_html_e( 'Upload PDF', 'flipset' ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</section>
			<?php endif; ?>
			<div class="flipset-toast" id="flipset-toast" hidden role="status"></div>
		</div>
		<?php
		// Custom WP_Query does not change $wp_query, so wp_reset_postdata() is
		// not needed here. Explicitly unset to release the object from memory.
		unset( $query );
	}

	/**
	 * Render comprehensive user guide and shortcodes cheatsheet.
	 */
	public function render_user_guide_tab() {
		?>
		<div class="flipset-guide-wrap">
			<section class="fa-card fa-guide-intro">
				<div class="fa-card__head">
					<span class="fa-card__icon dashicons dashicons-book-alt" aria-hidden="true"></span>
					<div class="fa-card__titles">
						<h2 class="fa-card__title"><?php esc_html_e( 'Flipset User Guide & Complete Reference', 'flipset' ); ?></h2>
						<p class="fa-card__sub"><?php esc_html_e( 'Learn how to easily embed PDFs, customize 3D FlipBook view modes, use shortcodes, integrate with page builders, and optimize for SEO and speed.', 'flipset' ); ?></p>
					</div>
				</div>
			</section>

			<nav class="fa-subnav" id="fa-guide-nav" aria-label="<?php esc_attr_e( 'Guide sections', 'flipset' ); ?>">
				<a href="#guide-quickstart" class="fa-chip fa-chip--light"><span class="dashicons dashicons-controls-play" aria-hidden="true"></span> <?php esc_html_e( 'Quick Start', 'flipset' ); ?></a>
				<a href="#guide-shortcodes" class="fa-chip fa-chip--light"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span> <?php esc_html_e( '[flipset] API', 'flipset' ); ?></a>
				<a href="#guide-library" class="fa-chip fa-chip--light"><span class="dashicons dashicons-grid-view" aria-hidden="true"></span> <?php esc_html_e( '[flipset_library]', 'flipset' ); ?></a>
				<a href="#guide-deeplink" class="fa-chip fa-chip--light"><span class="dashicons dashicons-admin-links" aria-hidden="true"></span> <?php esc_html_e( 'Deep Linking', 'flipset' ); ?></a>
				<a href="#guide-builders" class="fa-chip fa-chip--light"><span class="dashicons dashicons-layout" aria-hidden="true"></span> <?php esc_html_e( 'Page Builders', 'flipset' ); ?></a>
				<a href="#guide-faq" class="fa-chip fa-chip--light"><span class="dashicons dashicons-sos" aria-hidden="true"></span> <?php esc_html_e( 'FAQs & Tips', 'flipset' ); ?></a>
			</nav>

			<!-- 1. Quick Start -->
			<section id="guide-quickstart" class="flipset-guide-section">
				<div class="flipset-guide-section-head">
					<div class="flipset-guide-sec-icon-wrap">
						<span class="dashicons dashicons-controls-play flipset-guide-icon-sec" aria-hidden="true"></span>
					</div>
					<div>
						<h3><?php esc_html_e( '1. Quick Start: 3 Easy Ways to Embed', 'flipset' ); ?></h3>
						<p class="flipset-guide-subtitle"><?php esc_html_e( 'Choose whichever workflow fits your editing style.', 'flipset' ); ?></p>
					</div>
				</div>
				<div class="fa-tiles fa-tiles--3">
					<div class="fa-tile">
						<div class="fa-num" aria-hidden="true">A</div>
						<div class="fa-tile__copy">
							<h4><?php esc_html_e( 'Shortcode (Anywhere)', 'flipset' ); ?></h4>
							<p><?php esc_html_e( 'Copy [flipset file="..."] from My PDFs and paste it into any post, page, widget, or template.', 'flipset' ); ?></p>
							<div class="flipset-mini-code-box">
								<code>[flipset file="https://site.com/doc.pdf"]</code>
								<button type="button" class="flipset-copy-snippet-btn" data-flipset-copy='[flipset file="https://site.com/doc.pdf"]' title="<?php esc_attr_e( 'Copy shortcode', 'flipset' ); ?>">
									<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
								</button>
							</div>
						</div>
					</div>
					<div class="fa-tile">
						<div class="fa-num" aria-hidden="true">B</div>
						<div class="fa-tile__copy">
							<h4><?php esc_html_e( 'Gutenberg Native Block', 'flipset' ); ?></h4>
							<p><?php esc_html_e( 'In the Block Editor, insert the "Flipset Viewer" block. Pick any PDF from your Media Library with instant live rendering.', 'flipset' ); ?></p>
							<div class="flipset-step-chip is-blue">
								<span class="dashicons dashicons-block-default" aria-hidden="true"></span>
								<span><?php esc_html_e( 'Visual Editor Block', 'flipset' ); ?></span>
							</div>
						</div>
					</div>
					<div class="fa-tile">
						<div class="fa-num" aria-hidden="true">C</div>
						<div class="fa-tile__copy">
							<h4><?php esc_html_e( 'Auto oEmbed (Paste URL)', 'flipset' ); ?></h4>
							<p><?php esc_html_e( 'Simply paste a direct .pdf link on a new line in your editor. WordPress automatically transforms it into an interactive reader.', 'flipset' ); ?></p>
							<div class="flipset-step-chip is-green">
								<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
								<span><?php esc_html_e( 'Zero Shortcode Required', 'flipset' ); ?></span>
							</div>
						</div>
					</div>
				</div>
			</section>

			<!-- 2. [flipset] Shortcode Cheatsheet -->
			<section id="guide-shortcodes" class="flipset-guide-section">
				<div class="flipset-guide-section-head">
					<div class="flipset-guide-sec-icon-wrap">
						<span class="dashicons dashicons-editor-code flipset-guide-icon-sec" aria-hidden="true"></span>
					</div>
					<div>
						<h3><?php esc_html_e( '2. [flipset] Shortcode Parameters & Attributes', 'flipset' ); ?></h3>
						<p class="flipset-guide-subtitle"><?php esc_html_e( 'Customize every aspect of your PDF viewer with these parameters:', 'flipset' ); ?></p>
					</div>
				</div>

				<div class="flipset-api-table-card">
					<table class="flipset-api-table">
						<thead>
							<tr>
								<th scope="col" style="width: 15%;"><?php esc_html_e( 'Attribute', 'flipset' ); ?></th>
								<th scope="col" style="width: 18%;"><?php esc_html_e( 'Type & Default', 'flipset' ); ?></th>
								<th scope="col" style="width: 42%;"><?php esc_html_e( 'Description & Options', 'flipset' ); ?></th>
								<th scope="col" style="width: 25%;"><?php esc_html_e( 'Example', 'flipset' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<tr style="background: rgba(79, 70, 229, 0.04);">
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code" style="color: #4f46e5; border-color: #c7d2fe;">id</code>
										<span class="flipset-pill-req" style="background: #e0e7ff; color: #3730a3; border-color: #c7d2fe;"><?php esc_html_e( 'Recommended', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Integer</span>
									<span class="flipset-default-pill"><?php esc_html_e( 'Saved Embed ID', 'flipset' ); ?></span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><strong><?php esc_html_e( 'Clean Saved Embed Shortcode:', 'flipset' ); ?></strong> <?php esc_html_e( 'Encapsulates all PDF settings, dimensions, themes, 3D flipbook mode, and toolbar options made on the Embed a PDF screen into a clean, short code.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='[flipset id="1"]'>
										<code>[flipset id="1"]</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">file</code>
										<span class="flipset-pill-req"><?php esc_html_e( 'Required unless id is set', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">URL string</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Direct http or https URL to your PDF (local Media Library or CORS-enabled remote host). Other address types such as javascript: or data: are refused.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='file="https://example.com/doc.pdf"'>
										<code>file="https://example.com/doc.pdf"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">view</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Enum</span>
									<span class="flipset-default-pill">default: "page"</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><strong><?php esc_html_e( 'Reading Layout Mode:', 'flipset' ); ?></strong></p>
									<ul class="flipset-option-list">
										<li><code class="flipset-val-code">flip</code> &mdash; <?php esc_html_e( '3D realistic FlipBook with Web Audio page turn sound.', 'flipset' ); ?></li>
										<li><code class="flipset-val-code">scroll</code> &mdash; <?php esc_html_e( 'Continuous vertical scrolling feed.', 'flipset' ); ?></li>
										<li><code class="flipset-val-code">spread</code> &mdash; <?php esc_html_e( 'Two-page magazine book spread.', 'flipset' ); ?></li>
										<li><code class="flipset-val-code">page</code> &mdash; <?php esc_html_e( 'Standard single page reader.', 'flipset' ); ?></li>
									</ul>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='view="flip"'>
										<code>view="flip"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">width</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">CSS Unit</span>
									<span class="flipset-default-pill">default: "100%"</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Viewer container width. Supports percentage (%), pixels (px), or viewport width (vw).', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='width="850px"'>
										<code>width="850px"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">height</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">CSS Unit</span>
									<span class="flipset-default-pill">default: "420px"</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Viewer container height. Supports pixels (px), viewport height (vh), or em/rem.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='height="650px"'>
										<code>height="650px"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">page</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Integer</span>
									<span class="flipset-default-pill">default: 1</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Initial starting page number when the document opens.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='page="5"'>
										<code>page="5"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">download</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: true</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Show or hide the direct PDF download button in the toolbar.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='download="false"'>
										<code>download="false"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">print</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: true</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Show or hide the print button in the toolbar.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='print="false"'>
										<code>print="false"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">search</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: true</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Enable or disable the in-document text search (Find) toolbar tool.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='search="false"'>
										<code>search="false"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">title</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">String</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Optional caption heading displayed directly above the viewer frame.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='title="Annual Report 2026"'>
										<code>title="Annual Report 2026"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">hide</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">CSV List</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Hide specific toolbar buttons (comma-separated):', 'flipset' ); ?></p>
									<p class="flipset-csv-pills">
										<span>nav</span> <span>zoom</span> <span>fit</span> <span>rotate</span> <span>view</span> <span>pan</span> <span>download</span> <span>print</span> <span>search</span> <span>theme</span> <span>share</span> <span>fullscreen</span>
									</p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='hide="download,print,share"'>
										<code>hide="download,print,share"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">poster</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Show the cover and an Open button instead of the viewer. The viewer scripts and the PDF load only when a visitor clicks. Leave it out to use the Settings default.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='poster="true"'>
										<code>poster="true"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- Ready-to-Use Shortcode Presets -->
				<div class="flipset-presets-shelf">
					<div class="flipset-presets-head">
						<span class="dashicons dashicons-superhero flipset-presets-icon" aria-hidden="true"></span>
						<div>
							<h4><?php esc_html_e( 'Ready-to-Use Copy Presets', 'flipset' ); ?></h4>
							<p><?php esc_html_e( 'Click the copy button on any preset to copy the full shortcode:', 'flipset' ); ?></p>
						</div>
					</div>
					<div class="flipset-presets-grid">
						<div class="flipset-preset-card">
							<div class="flipset-preset-card-top">
								<span class="flipset-preset-tag is-purple"><?php esc_html_e( '3D FlipBook Mode', 'flipset' ); ?></span>
								<span class="flipset-preset-hint"><?php esc_html_e( 'Realistic Sound & Perspective', 'flipset' ); ?></span>
							</div>
							<div class="flipset-preset-code-row">
								<code>[flipset file="https://site.com/catalog.pdf" view="flip" height="600px"]</code>
								<button type="button" class="flipset-copy-preset-btn" data-flipset-copy='[flipset file="https://site.com/catalog.pdf" view="flip" height="600px"]'>
									<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									<span><?php esc_html_e( 'Copy', 'flipset' ); ?></span>
								</button>
							</div>
						</div>

						<div class="flipset-preset-card">
							<div class="flipset-preset-card-top">
								<span class="flipset-preset-tag is-blue"><?php esc_html_e( 'Vertical Continuous Scroll', 'flipset' ); ?></span>
								<span class="flipset-preset-hint"><?php esc_html_e( 'Ideal for Long Reports & Ebooks', 'flipset' ); ?></span>
							</div>
							<div class="flipset-preset-code-row">
								<code>[flipset file="https://site.com/ebook.pdf" view="scroll" height="700px"]</code>
								<button type="button" class="flipset-copy-preset-btn" data-flipset-copy='[flipset file="https://site.com/ebook.pdf" view="scroll" height="700px"]'>
									<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									<span><?php esc_html_e( 'Copy', 'flipset' ); ?></span>
								</button>
							</div>
						</div>

						<div class="flipset-preset-card">
							<div class="flipset-preset-card-top">
								<span class="flipset-preset-tag is-slate"><?php esc_html_e( 'Read-Only Presentation', 'flipset' ); ?></span>
								<span class="flipset-preset-hint"><?php esc_html_e( 'No Direct Download or Printing', 'flipset' ); ?></span>
							</div>
							<div class="flipset-preset-code-row">
								<code>[flipset file="https://site.com/slides.pdf" download="false" print="false" view="spread"]</code>
								<button type="button" class="flipset-copy-preset-btn" data-flipset-copy='[flipset file="https://site.com/slides.pdf" download="false" print="false" view="spread"]'>
									<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									<span><?php esc_html_e( 'Copy', 'flipset' ); ?></span>
								</button>
							</div>
						</div>
					</div>
				</div>
			</section>

			<!-- 3. [flipset_library] Grid Gallery Reference -->
			<section id="guide-library" class="flipset-guide-section">
				<div class="flipset-guide-section-head">
					<div class="flipset-guide-sec-icon-wrap">
						<span class="dashicons dashicons-grid-view flipset-guide-icon-sec" aria-hidden="true"></span>
					</div>
					<div>
						<h3><?php esc_html_e( '3. [flipset_library] Document Gallery Shortcode', 'flipset' ); ?></h3>
						<p class="flipset-guide-subtitle"><?php esc_html_e( 'Display all your Media Library PDFs in a responsive, searchable grid gallery with lightbox reading modal:', 'flipset' ); ?></p>
					</div>
				</div>
				
				<div class="flipset-api-table-card">
					<table class="flipset-api-table">
						<thead>
							<tr>
								<th scope="col" style="width: 15%;"><?php esc_html_e( 'Attribute', 'flipset' ); ?></th>
								<th scope="col" style="width: 20%;"><?php esc_html_e( 'Values / Default', 'flipset' ); ?></th>
								<th scope="col" style="width: 65%;"><?php esc_html_e( 'Description & Behavior', 'flipset' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td><code class="flipset-param-code">columns</code></td>
								<td>
									<span class="flipset-type-pill">2 | 3 | 4</span>
									<span class="flipset-default-pill">default: 3</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Number of document grid columns on desktop viewports (automatically reflows on mobile).', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">per_page</code></td>
								<td>
									<span class="flipset-type-pill">Integer</span>
									<span class="flipset-default-pill">default: 12</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'How many PDF cards to display per page before showing pagination controls.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">orderby</code></td>
								<td>
									<span class="flipset-type-pill">date | title | modified</span>
									<span class="flipset-default-pill">default: "date"</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Sorting order for the gallery catalog items.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">search</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: true</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Show real-time instant search input box above the document gallery.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">order</code></td>
								<td>
									<span class="flipset-type-pill">DESC | ASC</span>
									<span class="flipset-default-pill">default: "DESC"</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Direction of the sort set by orderby: newest first (DESC) or oldest first (ASC).', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">sort_control</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: false</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Show a sort menu (Newest, Oldest, Title A to Z, Title Z to A) that re-sorts the gallery in place and keeps the current search.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">card</code></td>
								<td>
									<span class="flipset-type-pill">boxed | minimal | overlay</span>
									<span class="flipset-default-pill">default: "boxed"</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'How each card looks: boxed, cover with the text below it, or text over the cover.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">description</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: false</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Show each PDF\'s Description or Caption from the Media Library on its card.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">snippets</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: true</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'In search results, show the matching text from each PDF under its title.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">pagination</code></td>
								<td>
									<span class="flipset-type-pill">numbers | load_more</span>
									<span class="flipset-default-pill">default: "numbers"</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'How visitors reach more documents: page numbers, or a "Load more" button that adds them below.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">category</code></td>
								<td>
									<span class="flipset-type-pill">Slugs</span>
									<span class="flipset-default-pill">default: ""</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'List only PDFs in these PDF categories (and their subcategories). Separate several slugs with commas.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">tag</code></td>
								<td>
									<span class="flipset-type-pill">Slugs</span>
									<span class="flipset-default-pill">default: ""</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'List only PDFs with one of these PDF tags. Separate several slugs with commas.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">filter</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: false</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Show category buttons above the gallery so visitors can narrow it.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">layout</code></td>
								<td>
									<span class="flipset-type-pill">grid | list</span>
									<span class="flipset-default-pill">default: "grid"</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Show documents as a card grid or as a compact list.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">layout_toggle</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: false</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Let visitors switch between grid and list. Their choice is remembered in their own browser only.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">ids</code></td>
								<td>
									<span class="flipset-type-pill">IDs</span>
									<span class="flipset-default-pill">default: ""</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'List only these PDFs, by Media Library ID, for example ids="12,34". Hidden PDFs are listed when you name them here. Empty lists every PDF that is not hidden.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">exclude</code></td>
								<td>
									<span class="flipset-type-pill">IDs</span>
									<span class="flipset-default-pill">default: ""</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Leave these PDFs out, by Media Library ID, for example exclude="56". To hide a PDF from every gallery, use "Hide from gallery" under it in My PDFs.', 'flipset' ); ?></p></td>
							</tr>
								<tr>
									<td><code class="flipset-param-code">view</code></td>
									<td>
										<span class="flipset-type-pill">Enum</span>
										<span class="flipset-default-pill">default: ""</span>
									</td>
									<td><p class="flipset-tbl-desc"><?php esc_html_e( 'How a document opens: page (one page), spread (two pages), flip (3D flip book) or scroll. Empty follows your Flipset settings.', 'flipset' ); ?></p></td>
								</tr>
								<tr>
									<td><code class="flipset-param-code">theme</code></td>
									<td>
										<span class="flipset-type-pill">Enum</span>
										<span class="flipset-default-pill">default: ""</span>
									</td>
									<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Reader colors of an opened document: light, dark, sepia, contrast or auto. Empty follows your Flipset settings.', 'flipset' ); ?></p></td>
								</tr>
								<tr>
									<td><code class="flipset-param-code">height</code></td>
									<td>
										<span class="flipset-type-pill">Size</span>
										<span class="flipset-default-pill">default: ""</span>
									</td>
									<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Height of an opened document, for example 650px or 85vh. Empty follows your Flipset settings.', 'flipset' ); ?></p></td>
								</tr>
						</tbody>
					</table>
				</div>

				<div class="flipset-preset-card flipset-preset-single">
					<div class="flipset-preset-card-top">
						<span class="flipset-preset-tag is-teal"><?php esc_html_e( 'Interactive Gallery Preset', 'flipset' ); ?></span>
						<span class="flipset-preset-hint"><?php esc_html_e( 'Searchable 4-column document directory', 'flipset' ); ?></span>
					</div>
					<div class="flipset-preset-code-row">
						<code>[flipset_library columns="4" per_page="16" orderby="title" search="true"]</code>
						<button type="button" class="flipset-copy-preset-btn" data-flipset-copy='[flipset_library columns="4" per_page="16" orderby="title" search="true"]'>
							<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Copy', 'flipset' ); ?></span>
						</button>
					</div>
				</div>
			</section>

			<!-- 4. Deep Linking & Page Anchors -->
			<section id="guide-deeplink" class="flipset-guide-section">
				<div class="flipset-guide-section-head">
					<div class="flipset-guide-sec-icon-wrap">
						<span class="dashicons dashicons-admin-links flipset-guide-icon-sec" aria-hidden="true"></span>
					</div>
					<div>
						<h3><?php esc_html_e( '4. Deep Linking & URL Hashes (#page=X)', 'flipset' ); ?></h3>
						<p class="flipset-guide-subtitle"><?php esc_html_e( 'Send visitors directly to any specific page inside an embedded document by appending hash anchors:', 'flipset' ); ?></p>
					</div>
				</div>
				<div class="flipset-deeplink-grid">
					<div class="flipset-deeplink-box">
						<div class="flipset-deeplink-code">
							<code>https://yourdomain.com/handbook/<strong>#page=14</strong></code>
						</div>
						<p><?php esc_html_e( 'Loads the handbook page and automatically jumps directly to page 14 with smooth animation.', 'flipset' ); ?></p>
					</div>
					<div class="flipset-deeplink-box">
						<div class="flipset-deeplink-code">
							<code>https://yourdomain.com/handbook/<strong>#flipset-page=5</strong></code>
						</div>
						<p><?php esc_html_e( 'Alternative namespaced syntax to avoid conflicting with other on-page anchors or sliders.', 'flipset' ); ?></p>
					</div>
				</div>
			</section>

			<!-- 5. Page Builders Integration -->
			<section id="guide-builders" class="flipset-guide-section">
				<div class="flipset-guide-section-head">
					<div class="flipset-guide-sec-icon-wrap">
						<span class="dashicons dashicons-layout flipset-guide-icon-sec" aria-hidden="true"></span>
					</div>
					<div>
						<h3><?php esc_html_e( '5. Page Builders & Compatibility', 'flipset' ); ?></h3>
						<p class="flipset-guide-subtitle"><?php esc_html_e( 'Native visual blocks and widgets bundled for your favorite WordPress builders:', 'flipset' ); ?></p>
					</div>
				</div>
				<div class="fa-tiles fa-tiles--2">
					<div class="fa-tile fa-tile--col">
						<div class="fa-tile__head">
							<div class="fa-tile-icon is-indigo"><span class="dashicons dashicons-block-default"></span></div>
							<h4><?php esc_html_e( 'Gutenberg Block Editor', 'flipset' ); ?></h4>
						</div>
						<p><?php esc_html_e( 'Search for "Flipset Viewer" or "Flipset Gallery" in the block inserter. Customize dimensions, starting page, view mode (including 3D FlipBook), and download toggles directly in the block sidebar.', 'flipset' ); ?></p>
					</div>
					<div class="fa-tile fa-tile--col">
						<div class="fa-tile__head">
							<div class="fa-tile-icon is-violet"><span class="dashicons dashicons-art"></span></div>
							<h4><?php esc_html_e( 'Elementor Page Builder', 'flipset' ); ?></h4>
						</div>
						<p><?php esc_html_e( 'Find "Flipset PDF Viewer" and "Flipset PDF Library" widgets in the Elementor panel. Full visual styling controls with zero extra setup.', 'flipset' ); ?></p>
					</div>
					<div class="fa-tile fa-tile--col">
						<div class="fa-tile__head">
							<div class="fa-tile-icon is-sky"><span class="dashicons dashicons-welcome-widgets-menus"></span></div>
							<h4><?php esc_html_e( 'Divi & Beaver Builder', 'flipset' ); ?></h4>
						</div>
						<p><?php esc_html_e( 'Native Divi modules and Beaver Builder modules are bundled right in Flipset. Select your PDF directly inside their builder interfaces.', 'flipset' ); ?></p>
					</div>
					<div class="fa-tile fa-tile--col">
						<div class="fa-tile__head">
							<div class="fa-tile-icon is-green"><span class="dashicons dashicons-translation"></span></div>
							<h4><?php esc_html_e( 'WPML & Polylang Multi-Language', 'flipset' ); ?></h4>
						</div>
						<p><?php esc_html_e( 'When you translate Media Library PDFs, Flipset automatically swaps the document URL for the active visitor language on that page.', 'flipset' ); ?></p>
					</div>
				</div>
			</section>

			<!-- 6. Troubleshooting & FAQs -->
			<section id="guide-faq" class="flipset-guide-section">
				<div class="flipset-guide-section-head">
					<div class="flipset-guide-sec-icon-wrap">
						<span class="dashicons dashicons-sos flipset-guide-icon-sec" aria-hidden="true"></span>
					</div>
					<div>
						<h3><?php esc_html_e( '6. Troubleshooting & Best Practices', 'flipset' ); ?></h3>
						<p class="flipset-guide-subtitle"><?php esc_html_e( 'Answers to frequent configuration questions and hosting best practices:', 'flipset' ); ?></p>
					</div>
				</div>
				<?php self::render_faq_list( self::faq_items(), true ); ?>
			</section>
		</div>
		<?php
	}

	/**
	 * Questions and answers shared by My PDFs → User Guide and the Welcome screen.
	 *
	 * Answers follow the readme.txt FAQ. Text between backticks is shown as code.
	 * `welcome` marks the short list the Welcome screen shows.
	 *
	 * @return array[] Each: q, a, welcome (bool).
	 */
	public static function faq_items() {
		$items = array(
			array(
				'q'       => __( 'How do I embed a PDF in WordPress?', 'flipset' ),
				'a'       => __( 'Add `[flipset file="https://example.com/document.pdf"]` to a post or page, insert the "Flipset Viewer" block and pick a PDF from the Media Library, or paste a direct `.pdf` link on its own line.', 'flipset' ),
				'welcome' => true,
			),
			array(
				'q'       => __( 'Shortcode or block - which should I use?', 'flipset' ),
				'a'       => __( 'They render the same viewer. Use the block in the editor if you want a file picker and first-page preview. Use `[flipset file="..."]` in the classic editor, widgets or PHP templates. Elementor, Divi and Beaver Builder have Flipset Viewer and Flipset Gallery widgets that use the same renderer.', 'flipset' ),
				'welcome' => true,
			),
			array(
				'q'       => __( 'Can I save an embed and reuse it?', 'flipset' ),
				'a'       => __( 'Yes. Build it in Flipset → Embed a PDF, save it, and use `[flipset id="1"]` or the block\'s saved-embed ID. Edit the saved embed later and every page that uses it updates.', 'flipset' ),
				'welcome' => true,
			),
			array(
				'q'       => __( 'How do I show a gallery of all my PDFs?', 'flipset' ),
				'a'       => __( 'Add `[flipset_library]` to a page, or insert the Flipset Gallery block. Visitors see a grid of Media Library PDFs and can open any document in the Flipset viewer without leaving the page.', 'flipset' ),
				'welcome' => true,
			),
			array(
				'q'       => __( 'Does this send my documents to a third-party server?', 'flipset' ),
				'a'       => __( 'No. Rendering happens in the visitor\'s browser with the PDF.js library bundled in this plugin. Share links open outside sites only when a visitor clicks them.', 'flipset' ),
				'welcome' => true,
			),
			array(
				'q'       => __( 'How do I resolve CORS (Cross-Origin) errors when loading remote PDFs?', 'flipset' ),
				'a'       => __( 'Browsers block scripts from reading PDFs hosted on other domains unless that remote server allows CORS. The easiest fix is uploading the PDF directly to your WordPress Media Library. If you must use a remote host, configure the header Access-Control-Allow-Origin: * on that remote server.', 'flipset' ),
				'welcome' => false,
			),
			array(
				'q'       => __( 'Why are PDF.js scripts excluded from cache plugins?', 'flipset' ),
				'a'       => __( 'PDF.js requires its worker script (pdf.worker.min.js) to load in an isolated worker thread. Combining, deferring, or minifying it with other theme JS breaks web worker loading. Flipset automatically sets data-no-optimize rules for WP Rocket, LiteSpeed Cache, Autoptimize, and W3 Total Cache.', 'flipset' ),
				'welcome' => false,
			),
			array(
				'q'       => __( 'How do thumbnail generation and search indexing work?', 'flipset' ),
				'a'       => __( 'The first time an admin opens My PDFs, the browser renders page 1 of each PDF and saves a high-quality cover thumbnail in your Media Library, while simultaneously extracting text so visitors can search for PDF contents using WordPress site search.', 'flipset' ),
				'welcome' => false,
			),
		);

		/**
		 * Filter: flipset/faq_items
		 *
		 * Add or change the questions on My PDFs → User Guide and the Welcome screen.
		 *
		 * @param array[] $items Each: q, a, welcome (bool).
		 */
		return (array) apply_filters( 'flipset/faq_items', $items );
	}

	/**
	 * Print FAQ items as native <details> disclosures (keyboard and screen reader friendly without JS).
	 *
	 * @param array[] $items      Items from faq_items().
	 * @param bool    $open_first Open the first answer.
	 */
	public static function render_faq_list( $items, $open_first = false ) {
		if ( empty( $items ) ) {
			return;
		}
		echo '<div class="flipset-faq-list">';
		foreach ( array_values( $items ) as $i => $item ) {
			if ( empty( $item['q'] ) || empty( $item['a'] ) ) {
				continue;
			}
			printf(
				'<details class="flipset-faq-item"%1$s><summary><span class="flipset-faq-q">%2$s</span><span class="dashicons dashicons-arrow-down-alt2 flipset-faq-arrow" aria-hidden="true"></span></summary><div class="flipset-faq-answer"><p>%3$s</p></div></details>',
				( $open_first && 0 === $i ) ? ' open' : '',
				esc_html( $item['q'] ),
				Flipset_Readme::inline_html( $item['a'] ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside inline_html().
			);
		}
		echo '</div>';
	}

	/**
	 * Feature cards shown on the Features tab and, in short form, on the Welcome screen.
	 *
	 * @return array[] Each: icon, tint, title, items (array of [label, text]).
	 */
	public static function feature_cards() {
		return array(
			array(
				'icon'  => 'dashicons-book-alt',
				'tint'  => 'is-indigo',
				'title' => __( 'Ways to read a PDF', 'flipset' ),
				'items' => array(
					array( __( '3D flip book:', 'flipset' ), __( 'Pages turn like a real book, with a cover and a stack of pages that grows and shrinks as you read.', 'flipset' ) ),
					array( __( 'Page-turn sound:', 'flipset' ), __( 'A soft paper sound when a page turns. It is made on the fly, so nothing extra is downloaded.', 'flipset' ) ),
					array( __( 'Four ways to read:', 'flipset' ), __( 'One page at a time, two pages side by side, scrolling down, or the 3D flip book.', 'flipset' ) ),
					array( __( 'Page thumbnails:', 'flipset' ), __( 'A strip of small pages. Click one to jump straight to it.', 'flipset' ) ),
					array( __( 'Works on phones:', 'flipset' ), __( 'Swipe to turn a page and pinch to zoom.', 'flipset' ) ),
					array( __( 'Reading colors:', 'flipset' ), __( 'Light, dark, sepia and high contrast, easy on the eyes.', 'flipset' ) ),
				),
			),
			array(
				'icon'  => 'dashicons-admin-customizer',
				'tint'  => 'is-violet',
				'title' => __( 'Embed a PDF and save it', 'flipset' ),
				'items' => array(
					array( __( 'Short shortcodes:', 'flipset' ), __( 'Save your choices once and use a short code like [flipset id="1"] anywhere.', 'flipset' ) ),
					array( __( 'Saved embeds:', 'flipset' ), __( 'Find, copy, duplicate and change your saved embeds in one place.', 'flipset' ) ),
					array( __( 'Live preview:', 'flipset' ), __( 'See the PDF on desktop, tablet and phone while you change the settings.', 'flipset' ) ),
					array( __( 'One-click styles:', 'flipset' ), __( 'Start from a ready-made look: 3D flip book, e-book, report, night reader or fast loading.', 'flipset' ) ),
					array( __( 'For developers:', 'flipset' ), __( 'Switch the code box to a long shortcode, a PHP snippet or block code.', 'flipset' ) ),
				),
			),
			array(
				'icon'  => 'dashicons-layout',
				'tint'  => 'is-sky',
				'title' => __( 'Pages and galleries', 'flipset' ),
				'items' => array(
					array( __( 'Block editor:', 'flipset' ), __( 'The Flipset Viewer block lets you pick a PDF and shows its first page right in the editor.', 'flipset' ) ),
					array( __( 'Paste a link:', 'flipset' ), __( 'Paste a link to a PDF on a line of its own and it turns into a viewer.', 'flipset' ) ),
					array( __( 'Elementor, Divi and Beaver Builder:', 'flipset' ), __( 'Ready-made widgets. The shortcode works everywhere else.', 'flipset' ) ),
					array( __( 'Document Gallery:', 'flipset' ), __( 'A searchable grid of your PDFs. You choose which ones go in and how they open.', 'flipset' ) ),
					array( __( 'Sort and list view:', 'flipset' ), __( 'Visitors can sort the gallery and switch between a grid and a list.', 'flipset' ) ),
					array( __( 'Your own covers:', 'flipset' ), __( 'Choose any picture as the cover of a PDF. It is also used when the page is shared.', 'flipset' ) ),
					array( __( 'Choose what is shown:', 'flipset' ), __( 'Hide a PDF from galleries, show only the PDFs you pick, or leave a few out.', 'flipset' ) ),
					array( __( 'PDF attachment pages:', 'flipset' ), __( 'WordPress shows the viewer on the page it makes for each PDF.', 'flipset' ) ),
				),
			),
			array(
				'icon'  => 'dashicons-search',
				'tint'  => 'is-green',
				'title' => __( 'Search, sharing and accessibility', 'flipset' ),
				'items' => array(
					array( __( 'Search inside PDFs:', 'flipset' ), __( 'Your site search finds words inside your PDFs.', 'flipset' ) ),
					array( __( 'Better Google results:', 'flipset' ), __( 'Search engines can understand that the page holds a document.', 'flipset' ) ),
					array( __( 'Nice share previews:', 'flipset' ), __( 'When a page is shared, the first page of the PDF is the picture.', 'flipset' ) ),
					array( __( 'Accessibility check:', 'flipset' ), __( 'Shows which PDFs blind visitors may find hard to follow, and how to fix them.', 'flipset' ) ),
					array( __( 'Private by design:', 'flipset' ), __( 'Everything runs from your own website. Nothing is sent to other companies.', 'flipset' ) ),
					array( __( 'Safe PDF handling:', 'flipset' ), __( 'PDF files cannot run code on your site, and only normal web addresses are accepted.', 'flipset' ) ),
				),
			),
		);
	}

	/**
	 * Render the Features Showcase tab on the My PDFs page.
	 */
	public function render_features_tab() {
		$cards = self::feature_cards();
		?>
		<div class="flipset-features-showcase">
			<section class="fa-card fa-features-intro">
				<div class="fa-card__head">
					<span class="fa-card__icon dashicons dashicons-star-filled" aria-hidden="true"></span>
					<div class="fa-card__titles">
						<h2 class="fa-card__title"><?php esc_html_e( 'Everything Flipset Can Do', 'flipset' ); ?></h2>
						<p class="fa-card__sub"><?php esc_html_e( 'A fast, accessible and locally rendered PDF reading experience with no external dependencies, plus builder widgets and SEO integration.', 'flipset' ); ?></p>
					</div>
				</div>
				<div class="fa-card__body fa-stats">
					<span class="fa-stat"><strong>4</strong> <?php esc_html_e( 'reading modes', 'flipset' ); ?></span>
					<span class="fa-stat"><strong>Gutenberg · Elementor · Divi · Beaver</strong></span>
					<span class="fa-stat"><strong>0</strong> <?php esc_html_e( 'external requests', 'flipset' ); ?></span>
				</div>
			</section>

			<div class="fa-feature-grid">
				<?php foreach ( $cards as $card ) : ?>
					<section class="fa-card fa-feature">
						<div class="fa-card__head">
							<span class="fa-tile-icon <?php echo esc_attr( $card['tint'] ); ?>"><span class="dashicons <?php echo esc_attr( $card['icon'] ); ?>" aria-hidden="true"></span></span>
							<div class="fa-card__titles">
								<h3 class="fa-card__title"><?php echo esc_html( $card['title'] ); ?></h3>
							</div>
							<span class="fa-tag fa-tag--free"><?php esc_html_e( 'Free', 'flipset' ); ?></span>
						</div>
						<ul class="fa-feature__list">
							<?php foreach ( $card['items'] as $item ) : ?>
								<li>
									<span class="fa-feature__check dashicons dashicons-yes" aria-hidden="true"></span>
									<span><strong><?php echo esc_html( $item[0] ); ?></strong> <?php echo esc_html( $item[1] ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX: remember that the setup shortcode was copied.
	 *
	 * @return void
	 */
	public function ajax_mark_setup_copied() {
		check_ajax_referer( 'flipset_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		$settings = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		$settings['setup_copied_shortcode'] = true;
		update_option( self::OPTION_NAME, $settings );

		wp_send_json_success();
	}

	/**
	 * AJAX: create or update the Flipset test page for a Media Library PDF.
	 *
	 * @return void
	 */
	public function ajax_create_test_page() {
		check_ajax_referer( 'flipset_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		$file = isset( $_POST['file'] ) ? esc_url_raw( wp_unslash( $_POST['file'] ) ) : '';
		if ( '' === $file ) {
			wp_send_json_error( array( 'message' => __( 'Select a PDF first.', 'flipset' ) ) );
		}

		// Ensure the URL resolves to a PDF attachment in this site's Media Library
		// so an arbitrary external URL cannot be published via this AJAX endpoint.
		$attachment_id = Flipset_Compat::attachment_id_from_url( $file );
		if ( ! $attachment_id ) {
			wp_send_json_error( array( 'message' => __( 'Only PDFs from the Media Library can be used here.', 'flipset' ) ) );
		}
		$mime = get_post_mime_type( $attachment_id );
		if ( 'application/pdf' !== $mime ) {
			wp_send_json_error( array( 'message' => __( 'That file is not a PDF.', 'flipset' ) ) );
		}

		$shortcode = isset( $_POST['shortcode'] ) ? sanitize_text_field( wp_unslash( $_POST['shortcode'] ) ) : '';
		$content   = ( '' !== $shortcode ) ? $shortcode : '[flipset file="' . $file . '"]';
		$existing  = get_page_by_path( 'flipset-test' );

		if ( $existing ) {
			$result = wp_update_post(
				array(
					'ID'           => $existing->ID,
					'post_content' => $content,
					'post_status'  => 'publish',
				),
				true
			);
			if ( is_wp_error( $result ) || ! $result ) {
				wp_send_json_error( array( 'message' => is_wp_error( $result ) ? $result->get_error_message() : __( 'Could not update the test page.', 'flipset' ) ) );
			}
			$page_id = $existing->ID;
		} else {
			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Flipset Test', 'flipset' ),
					'post_name'    => 'flipset-test',
					'post_content' => $content,
				),
				true
			);
			if ( is_wp_error( $page_id ) ) {
				wp_send_json_error( array( 'message' => $page_id->get_error_message() ) );
			}
		}

		wp_send_json_success(
			array(
				'id'  => $page_id,
				'url' => get_permalink( $page_id ),
			)
		);
	}

	/**
	 * AJAX: dismiss the welcome notice for the current user.
	 *
	 * @return void
	 */
	public function ajax_dismiss_welcome() {
		check_ajax_referer( 'flipset_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		update_user_meta( get_current_user_id(), 'flipset_welcome_dismissed', 1 );
		wp_send_json_success();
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

	/**
	 * URL of the newest PDF in the Media Library.
	 *
	 * @return string URL, or an empty string when there is no PDF.
	 */
	private function get_latest_pdf_url() {
		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'application/pdf',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( empty( $query->posts ) ) {
			return '';
		}
		$url = wp_get_attachment_url( (int) $query->posts[0] );
		return $url ? $url : '';
	}

	/**
	 * Most recently uploaded PDFs for the dashboard picker.
	 *
	 * @param int $limit Number of attachments.
	 * @return array<int,array{id:int,url:string,title:string,thumb:string}>
	 */
	private function get_recent_pdfs( $limit = 4 ) {
		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'application/pdf',
				'posts_per_page' => max( 1, absint( $limit ) ),
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$items = array();
		foreach ( $query->posts as $id ) {
			$id  = (int) $id;
			$url = wp_get_attachment_url( $id );
			if ( ! $url ) {
				continue;
			}
			$title = get_the_title( $id );
			if ( '' === $title ) {
				$title = wp_basename( $url );
			}
			$items[] = array(
				'id'    => $id,
				'url'   => $url,
				'title' => $title,
				'thumb' => Flipset_Thumbnails::get_thumbnail_url( $id, 'thumbnail' ),
			);
		}

		return $items;
	}

	/**
	 * Number of PDFs in the Media Library.
	 *
	 * @return int
	 */
	private function count_pdfs() {
		// wp_count_attachments() is keyed by MIME type (plus 'trash'), not by
		// post_status, so it can't be read with ->inherit. A direct query also
		// avoids a cached value going stale when a PDF is added or deleted.
		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'application/pdf',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		return (int) $query->found_posts;
	}

	/**
	 * Number of posts and pages that embed Flipset, cached for five minutes.
	 *
	 * @return int
	 */
	private function count_embeds() {
		$cached = wp_cache_get( 'embed_count', 'flipset' );
		if ( false !== $cached ) {
			return (int) $cached;
		}

		global $wpdb;

		$like_shortcode = '%' . $wpdb->esc_like( '[flipset' ) . '%';
		$like_block     = '%' . $wpdb->esc_like( 'wp:flipset/' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- LIKE across post_content is not available via WP_Query; result is cached.
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private') AND post_type IN ('post','page') AND (post_content LIKE %s OR post_content LIKE %s)",
				$like_shortcode,
				$like_block
			)
		);

		wp_cache_set( 'embed_count', $count, 'flipset', 5 * MINUTE_IN_SECONDS );

		return $count;
	}
}
