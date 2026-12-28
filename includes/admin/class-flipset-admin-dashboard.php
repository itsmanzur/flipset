<?php
/**
 * Flipset_Admin_Dashboard
 *
 * Flipset → Dashboard screen: setup checklist, stats and quick actions.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flipset → Dashboard screen: setup checklist, stats and quick actions.
 */
class Flipset_Admin_Dashboard {

	/**
	 * Render the Flipset dashboard screen.
	 */
	public function render_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$pretty       = (bool) get_option( 'permalink_structure' );
		$pdf_count    = Flipset_Admin_Data::count_pdfs();
		$page_count   = Flipset_Admin_Data::count_embeds();
		$saved_embeds = Flipset_Embeds::get_all();
		$saved_count  = count( $saved_embeds );
		$recent_saved = array_slice( $saved_embeds, 0, 5 );
		$settings     = get_option( Flipset_Admin::OPTION_NAME, array() );
		$copied       = ! empty( $settings['setup_copied_shortcode'] );
		$recent       = Flipset_Admin_Data::get_recent_pdfs( 8 );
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
		$settings_url = admin_url( 'admin.php?page=' . Flipset_Admin::SETTINGS_SLUG );
		$builder_url  = admin_url( 'admin.php?page=' . Flipset_Admin::BUILDER_SLUG );
		$gallery_url  = admin_url( 'admin.php?page=' . Flipset_Admin::GALLERY_SLUG );
		$embeds_url   = add_query_arg( 'view', 'embeds', $builder_url );
		$open_url     = ( $prefill && ! empty( $prefill['id'] ) ) ? add_query_arg( 'pdf_id', (int) $prefill['id'], $builder_url ) : $builder_url;
		$title_attr   = $prefill ? $prefill['title'] : '';
		$attention    = $this->attention_items( $pretty );
		$metrics      = $this->metrics( $pdf_count, $saved_count, $page_count );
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
						<p class="fa-hero__lede"><?php esc_html_e( 'Show your PDFs on your website. Nothing to sign up for, and nothing leaves your site.', 'flipset' ); ?></p>
					</div>
					<div class="fa-hero__side">
						<div class="fa-hero__actions">
							<a class="fa-btn fa-btn--ghost-dark" href="<?php echo esc_url( $gallery_url ); ?>">
								<span class="dashicons dashicons-grid-view" aria-hidden="true"></span>
								<?php esc_html_e( 'Make a gallery', 'flipset' ); ?>
							</a>
							<a class="fa-btn fa-btn--primary" href="<?php echo esc_url( $builder_url ); ?>">
								<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
								<?php esc_html_e( 'Embed a PDF', 'flipset' ); ?>
							</a>
						</div>
					</div>
				</div>
			</div>

			<?php if ( $attention ) : ?>
				<section class="fa-card fa-attention" aria-labelledby="fa-attention-heading">
					<h2 class="fa-attention__title" id="fa-attention-heading"><span class="dashicons dashicons-warning" aria-hidden="true"></span><?php esc_html_e( 'Needs attention', 'flipset' ); ?></h2>
					<ul class="fa-attention__list">
						<?php foreach ( $attention as $item ) : ?>
							<li>
								<span><?php echo esc_html( $item['text'] ); ?></span>
								<?php if ( ! empty( $item['url'] ) && ! empty( $item['action'] ) ) : ?>
									<a class="fa-link" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['action'] ); ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<ul class="fa-metrics">
				<?php foreach ( $metrics as $key => $metric ) : ?>
					<?php $tag = empty( $metric['url'] ) ? 'div' : 'a'; ?>
					<li>
						<<?php echo esc_html( $tag ); ?> class="fa-card fa-metric<?php echo 'a' === $tag ? ' fa-card--lift' : ''; ?>" id="flipset-metric-<?php echo esc_attr( $key ); ?>"<?php echo 'a' === $tag ? ' href="' . esc_url( $metric['url'] ) . '"' : ''; ?>>
							<span class="fa-metric__icon is-<?php echo esc_attr( $metric['tone'] ?? 'indigo' ); ?>"><span class="dashicons dashicons-<?php echo esc_attr( $metric['icon'] ?? 'chart-bar' ); ?>" aria-hidden="true"></span></span>
							<span class="fa-metric__body">
								<span class="fa-metric__value"><?php echo esc_html( (string) $metric['value'] ); ?></span>
								<span class="fa-metric__label"><?php echo esc_html( $metric['label'] ); ?></span>
							</span>
						</<?php echo esc_html( $tag ); ?>>
					</li>
				<?php endforeach; ?>
			</ul>

			<div class="fa-workspace<?php echo $setup_done ? ' is-single' : ''; ?>">
				<?php if ( ! $setup_done ) : ?>
				<section class="fa-card fa-setup" id="flipset-setup-panel" aria-labelledby="flipset-setup-heading">
					<div class="fa-card__head">
						<span class="fa-card__icon dashicons dashicons-flag" aria-hidden="true"></span>
						<div class="fa-card__titles">
							<h2 class="fa-card__title" id="flipset-setup-heading"><?php esc_html_e( 'Get started', 'flipset' ); ?></h2>
							<p class="fa-card__sub" id="flipset-setup-status">
								<?php
								/* translators: 1: completed steps, 2: total steps. */
								echo esc_html( sprintf( __( '%1$s of %2$s steps complete', 'flipset' ), (string) $done, (string) $total_steps ) );
								?>
							</p>
						</div>
					</div>
					<div class="fa-card__body">
						<div class="fa-progress" role="progressbar" aria-label="<?php esc_attr_e( 'Setup progress', 'flipset' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $percent ); ?>">
							<span style="width: <?php echo esc_attr( (string) $percent ); ?>%;"></span>
						</div>

						<ol class="fa-steps" id="flipset-setup-steps">
							<li class="<?php echo $steps['uploaded'] ? 'is-done' : ''; ?>" data-setup-step="uploaded">
								<span class="fa-steps__marker" aria-hidden="true"><span class="fa-steps__num">1</span><span class="fa-steps__check dashicons dashicons-yes"></span></span>
								<div class="fa-steps__copy">
									<span class="fa-steps__title"><?php esc_html_e( 'Upload a PDF', 'flipset' ); ?></span>
									<span class="fa-steps__help"><?php esc_html_e( 'Choose a file, or drop one on the box beside this list.', 'flipset' ); ?></span>
								</div>
								<button type="button" class="fa-btn fa-btn--secondary fa-btn--sm" data-fa-upload>
									<span class="dashicons dashicons-upload" aria-hidden="true"></span><?php esc_html_e( 'Upload', 'flipset' ); ?>
								</button>
							</li>
							<li class="<?php echo $steps['copied'] ? 'is-done' : ''; ?>" data-setup-step="copied">
								<span class="fa-steps__marker" aria-hidden="true"><span class="fa-steps__num">2</span><span class="fa-steps__check dashicons dashicons-yes"></span></span>
								<div class="fa-steps__copy">
									<span class="fa-steps__title"><?php esc_html_e( 'Copy a shortcode', 'flipset' ); ?></span>
									<span class="fa-steps__help"><?php esc_html_e( 'Click the code to copy it.', 'flipset' ); ?></span>
								</div>
								<button type="button" class="fa-btn fa-btn--secondary fa-btn--sm" data-flipset-focus="embed">
									<span class="dashicons dashicons-clipboard" aria-hidden="true"></span><?php esc_html_e( 'Show me', 'flipset' ); ?>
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
				<?php endif; ?>

				<section class="fa-card fa-embed" id="flipset-embed-panel" aria-labelledby="flipset-embed-heading">
					<div class="fa-card__head">
						<span class="fa-card__icon dashicons dashicons-media-document" aria-hidden="true"></span>
						<div class="fa-card__titles">
							<h2 class="fa-card__title" id="flipset-embed-heading"><?php esc_html_e( 'Quick embed', 'flipset' ); ?></h2>
							<p class="fa-card__sub"><?php esc_html_e( 'Drop a PDF here or pick one, then copy its code.', 'flipset' ); ?></p>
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
									<button type="button" class="fa-link" data-fa-upload><?php esc_html_e( 'Upload PDF', 'flipset' ); ?></button>
									<input type="file" id="fa-upload-input" accept="application/pdf,.pdf" aria-label="<?php esc_attr_e( 'Upload PDF', 'flipset' ); ?>" hidden />
									<button type="button" class="fa-link" id="flipset-pick-pdf"><?php esc_html_e( 'Browse Media Library', 'flipset' ); ?></button>
								</div>
							</div>
							<div class="fa-drop" id="flipset-drop" hidden>
								<span class="dashicons dashicons-upload" aria-hidden="true"></span>
								<span><?php esc_html_e( 'Drop a PDF to embed it', 'flipset' ); ?></span>
							</div>
						</div>

						<?php if ( $recent ) : ?>
							<div class="fa-subhead"><h3 id="flipset-recent-title"><?php esc_html_e( 'Recent PDFs', 'flipset' ); ?></h3></div>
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
	 * The numbers across the top.
	 *
	 * @param int $pdfs   PDFs in the Media Library.
	 * @param int $embeds Saved embeds.
	 * @param int $pages  Pages with a viewer.
	 * @return array[] key => { value, label, icon, tone, url }.
	 */
	private function metrics( $pdfs, $embeds, $pages ) {
		$metrics = array(
			'pdfs'   => array(
				'value' => $pdfs,
				'label' => __( 'PDFs', 'flipset' ),
				'icon'  => 'media-document',
				'tone'  => 'indigo',
				'url'   => admin_url( 'admin.php?page=' . Flipset_Admin::DOCS_SLUG ),
			),
			'embeds' => array(
				'value' => $embeds,
				'label' => __( 'Saved Embeds', 'flipset' ),
				'icon'  => 'portfolio',
				'tone'  => 'violet',
				'url'   => admin_url( 'admin.php?page=' . Flipset_Admin::BUILDER_SLUG . '&view=embeds' ),
			),
			'pages'  => array(
				'value' => $pages,
				'label' => __( 'Pages using Flipset', 'flipset' ),
				'icon'  => 'admin-page',
				'tone'  => 'sky',
			),
		);

		/**
		 * Filter: flipset/dashboard_metrics. Documented in docs/HOOKS.md.
		 *
		 * @param array[] $metrics key => { value, label, icon, tone, url }.
		 */
		return array_filter(
			(array) apply_filters( 'flipset/dashboard_metrics', $metrics ),
			static function ( $metric ) {
				return is_array( $metric ) && isset( $metric['value'], $metric['label'] );
			}
		);
	}

	/**
	 * Things on this site that the owner should look at.
	 *
	 * @param bool $pretty Whether pretty permalinks are on.
	 * @return array[] Each { text, url, action }.
	 */
	private function attention_items( $pretty ) {
		$items = array();
		if ( ! $pretty ) {
			$items[] = array(
				'text'   => __( 'Your site uses plain permalinks. Share links need the "Post name" structure.', 'flipset' ),
				'url'    => admin_url( 'options-permalink.php' ),
				'action' => __( 'Change permalinks', 'flipset' ),
			);
		}

		/**
		 * Filter: flipset/dashboard_attention. Documented in docs/HOOKS.md.
		 *
		 * @param array[] $items Each { text, url, action }.
		 */
		return array_filter(
			(array) apply_filters( 'flipset/dashboard_attention', $items ),
			static function ( $item ) {
				return is_array( $item ) && ! empty( $item['text'] );
			}
		);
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

		$settings = get_option( Flipset_Admin::OPTION_NAME, array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		$settings['setup_copied_shortcode'] = true;
		update_option( Flipset_Admin::OPTION_NAME, $settings );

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
}
