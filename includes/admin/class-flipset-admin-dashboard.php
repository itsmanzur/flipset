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
		$recent       = Flipset_Admin_Data::get_recent_pdfs( 4 );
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
		$docs_url     = admin_url( 'admin.php?page=' . Flipset_Admin::DOCS_SLUG );
		$guide_url    = admin_url( 'admin.php?page=' . Flipset_Admin::DOCS_SLUG . '&tab=docs' );
		$settings_url = admin_url( 'admin.php?page=' . Flipset_Admin::SETTINGS_SLUG );
		$builder_url  = admin_url( 'admin.php?page=' . Flipset_Admin::BUILDER_SLUG );
		$gallery_url  = admin_url( 'admin.php?page=' . Flipset_Admin::GALLERY_SLUG );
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
}
