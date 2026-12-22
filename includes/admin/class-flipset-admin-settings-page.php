<?php
/**
 * Flipset_Admin_Settings_Page
 *
 * Flipset → Settings screen and its live preview.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flipset → Settings screen and its live preview.
 */
class Flipset_Admin_Settings_Page {

	/**
	 * Render the viewer settings screen.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$width       = (string) Flipset_Admin_Settings_Controls::setting_value( 'default_width' );
		$height      = (string) Flipset_Admin_Settings_Controls::setting_value( 'default_height' );
		$theme       = (string) Flipset_Admin_Settings_Controls::setting_value( 'default_theme' );
		$recent_pdfs = Flipset_Admin_Data::get_recent_pdfs( 12 );
		$preview     = '';
		$dash_url    = admin_url( 'admin.php?page=' . Flipset_Admin::PAGE_SLUG );
		$docs_url    = admin_url( 'admin.php?page=' . Flipset_Admin::DOCS_SLUG );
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
		$defaults = Flipset_Admin_Settings::settings_defaults();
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
					settings_fields( Flipset_Admin::OPTION_GROUP );
					printf(
						'<input type="hidden" name="%1$s[%2$s]" value="1" />',
						esc_attr( Flipset_Admin::OPTION_NAME ),
						esc_attr( Flipset_Admin::FORM_MARKER )
					);
					?>
					<div class="fa-card fa-settings__card">

						<section class="fa-panel" id="fa-panel-viewer" role="tabpanel" aria-labelledby="fa-tab-viewer" data-fa-panel="viewer">
							<div class="fa-panel__body">
								<div class="fa-subhead"><h3><?php esc_html_e( 'Size', 'flipset' ); ?></h3></div>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'default_width' ); ?>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'default_height' ); ?>

								<div class="fa-subhead"><h3><?php esc_html_e( 'Reader', 'flipset' ); ?></h3></div>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'default_theme' ); ?>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'toolbar_style' ); ?>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'accent_color' ); ?>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'lazy_loading' ); ?>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'poster_mode' ); ?>

								<div class="fa-subhead"><h3><?php esc_html_e( 'Links to PDFs', 'flipset' ); ?></h3></div>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'pdf_link_lightbox' ); ?>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'pdf_link_selector' ); ?>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'pdf_link_domains' ); ?>

								<div class="fa-subhead"><h3><?php esc_html_e( 'Toolbar actions', 'flipset' ); ?></h3></div>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'allow_download' ); ?>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'allow_print' ); ?>

								<div class="fa-credit">
									<span class="fa-credit__icon dashicons dashicons-heart" aria-hidden="true"></span>
									<div class="fa-credit__text">
										<label class="fa-field__label" for="flipset-show-branding" id="flipset-show-branding-label"><?php esc_html_e( 'Credit link', 'flipset' ); ?></label>
										<span class="fa-field__help" id="flipset-show-branding-help"><?php echo esc_html( Flipset_Admin_Settings_Controls::settings_schema()['show_branding']['help'] ); ?></span>
									</div>
									<?php Flipset_Admin_Settings_Controls::render_switch( 'show_branding', 'flipset-show-branding-label', 'flipset-show-branding-help' ); ?>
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
										Flipset_Admin_Settings_Controls::render_toolbar_tile( $key );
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
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'index_pdf_text', $index_status ); ?>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'check_pdf_a11y', $a11y_status ); ?>

								<div class="fa-subhead"><h3><?php esc_html_e( 'Sharing', 'flipset' ); ?></h3></div>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'social_preview' ); ?>

								<div class="fa-subhead"><h3><?php esc_html_e( 'Auto-embed', 'flipset' ); ?></h3></div>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'autoembed_url' ); ?>
								<?php Flipset_Admin_Settings_Controls::render_field_row( 'embed_attachment_pages' ); ?>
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
					Flipset_Admin_Settings::sanitize_css_dimension( $raw_width, '100%' ),
					Flipset_Admin_Settings::sanitize_css_dimension( $raw_height, '600px' ),
					$theme
				),
			)
		);
	}
}
