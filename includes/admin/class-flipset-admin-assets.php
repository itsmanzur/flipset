<?php
/**
 * Flipset_Admin_Assets
 *
 * Styles and scripts for the Flipset admin screens.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Styles and scripts for the Flipset admin screens.
 */
class Flipset_Admin_Assets {

	/**
	 * Enqueue the admin styles and scripts on the Flipset screens.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public function enqueue_admin_assets( $hook ) {
		$page         = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin screen routing.
		$is_dashboard = ( Flipset_Admin::PAGE_SLUG === $page || 'toplevel_page_' . Flipset_Admin::PAGE_SLUG === $hook );
		$is_builder   = ( Flipset_Admin::BUILDER_SLUG === $page || Flipset_Admin::PAGE_SLUG . '_page_' . Flipset_Admin::BUILDER_SLUG === $hook || 'flipset_page_' . Flipset_Admin::BUILDER_SLUG === $hook );
		$is_settings  = ( Flipset_Admin::SETTINGS_SLUG === $page || Flipset_Admin::PAGE_SLUG . '_page_' . Flipset_Admin::SETTINGS_SLUG === $hook );
		$is_docs      = ( Flipset_Admin::DOCS_SLUG === $page || Flipset_Admin::PAGE_SLUG . '_page_' . Flipset_Admin::DOCS_SLUG === $hook || 'flipset_page_' . Flipset_Admin::DOCS_SLUG === $hook );
		$is_gallery   = ( Flipset_Admin::GALLERY_SLUG === $page || Flipset_Admin::PAGE_SLUG . '_page_' . Flipset_Admin::GALLERY_SLUG === $hook || 'flipset_page_' . Flipset_Admin::GALLERY_SLUG === $hook );

		$is_switch    = Flipset_Switch::SLUG === $page;

		if ( ! $is_dashboard && ! $is_builder && ! $is_settings && ! $is_docs && ! $is_gallery && ! $is_switch ) {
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

		if ( $is_dashboard || $is_switch ) {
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
					'isPro' => Flipset_Loader::is_pro_active(),
					'i18n'  => Flipset_Viewer::viewer_i18n(),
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
					'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'flipset_admin' ),
					'maxPages' => 40,
					'maxChars' => 80000,
					'i18n'     => array(
						'indexed'      => __( 'Searchable', 'flipset' ),
						'noText'       => __( 'Image only', 'flipset' ),
						'tagged'       => __( 'Good', 'flipset' ),
						'untagged'     => __( 'Can improve', 'flipset' ),
						'untaggedHint' => __( 'Blind visitors may find this PDF hard to follow. To improve it, save the PDF again from Word, InDesign or Acrobat with the "tagged PDF" option on.', 'flipset' ),
						'taggedHint'   => __( 'Good. Screen readers can follow this PDF.', 'flipset' ),
						'indexedHint'  => __( 'Done. The search on your site can find words inside this PDF.', 'flipset' ),
						'locked'       => __( 'Password', 'flipset' ),
						'lockedHint'   => __( 'This document is password-protected.', 'flipset' ),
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
}
