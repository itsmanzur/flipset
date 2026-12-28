<?php
/**
 * Flipset_Admin_Builder
 *
 * Flipset → Embed a PDF screen: the embed builder and the saved embeds list.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flipset → Embed a PDF screen: the embed builder and the saved embeds list.
 */
class Flipset_Admin_Builder {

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

		$settings    = get_option( Flipset_Admin::OPTION_NAME, array() );
		$recent_pdfs = Flipset_Admin_Data::get_recent_pdfs( 8 );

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
			$preview_url   = Flipset_Admin_Data::get_latest_pdf_url();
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
						<?php esc_html_e( 'Pick a PDF, choose how it looks, then save to get a short code.', 'flipset' ); ?>
					</p>
				</div>
				<div class="flipset-builder-presets">
					<span class="flipset-presets-label"><?php esc_html_e( 'Start from:', 'flipset' ); ?></span>
					<div class="flipset-presets-chips">
						<button type="button" class="flipset-preset-chip" data-preset="flipbook" title="<?php esc_attr_e( '3D realistic FlipBook with Web Audio page turn sound', 'flipset' ); ?>">
							<span class="dashicons dashicons-book-alt" aria-hidden="true"></span> <?php esc_html_e( '3D FlipBook', 'flipset' ); ?>
						</button>
						<button type="button" class="flipset-preset-chip" data-preset="ebook" title="<?php esc_attr_e( 'Sepia theme, continuous scroll, search enabled', 'flipset' ); ?>">
							<span class="dashicons dashicons-book" aria-hidden="true"></span> <?php esc_html_e( 'E-Book Reader', 'flipset' ); ?>
						</button>
						<button type="button" class="flipset-preset-chip" data-preset="corporate" title="<?php esc_attr_e( 'Clean white theme, presentation and download enabled', 'flipset' ); ?>">
							<span class="dashicons dashicons-portfolio" aria-hidden="true"></span> <?php esc_html_e( 'Corporate Report', 'flipset' ); ?>
						</button>
						<button type="button" class="flipset-preset-chip" data-preset="night" title="<?php esc_attr_e( 'Dark theme, fullscreen and zoom enabled', 'flipset' ); ?>">
							<span class="dashicons dashicons-star-filled" aria-hidden="true"></span> <?php esc_html_e( 'Night Reader', 'flipset' ); ?>
						</button>
						<button type="button" class="flipset-preset-chip" data-preset="viewonly" title="<?php esc_attr_e( 'Hides the download and print buttons. The file itself is not protected: people who know its address can still open it.', 'flipset' ); ?>">
							<span class="dashicons dashicons-hidden" aria-hidden="true"></span> <?php esc_html_e( 'Hide download and print', 'flipset' ); ?>
						</button>
						<button type="button" class="flipset-preset-chip" data-preset="minimal" title="<?php esc_attr_e( 'Lazy loaded, compact toolbar, faster initial load', 'flipset' ); ?>">
							<span class="dashicons dashicons-performance" aria-hidden="true"></span> <?php esc_html_e( 'Speed Optimized', 'flipset' ); ?>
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
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Flipset_Admin::BUILDER_SLUG ) ); ?>" class="button button-small flipset-btn-new-embed">
					<?php esc_html_e( '+ Create New Embed', 'flipset' ); ?>
				</a>
			</div>
			<?php endif; ?>

			<!-- VIEW 1: Builder Layout -->
			<div class="flipset-main-view-pane is-active" id="flipset-view-builder">
				<div class="flipset-builder-layout">
					<?php
					Flipset_Admin_Builder_Form::render(
						array(
							'settings'       => $settings,
							'default_hide'   => $default_hide,
							'default_theme'  => $default_theme,
							'default_view'   => $default_view,
							'recent_pdfs'    => $recent_pdfs,
							'default_pdf'    => $default_pdf,
							'editing_id'     => $editing_id,
							'default_width'  => $default_width,
							'default_title'  => $default_title,
							'default_tags'   => $default_tags,
							'default_resume' => $default_resume,
							'default_poster' => $default_poster,
							'default_page'   => $default_page,
							'default_name'   => $default_name,
							'default_lazy'   => $default_lazy,
							'default_height' => $default_height,
							'default_hash'   => $default_hash,
						)
					);
					?>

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

								<p class="description flipset-output-help"><?php esc_html_e( 'Save this embed to get a short code. When you change the embed later, every page that uses the short code changes too.', 'flipset' ); ?></p>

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
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Flipset_Admin::BUILDER_SLUG . '&embed_id=' . $emb['id'] ) ); ?>" class="row-title">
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
											<span class="dashicons dashicons-media-document" aria-hidden="true"></span> <?php echo esc_html( wp_basename( (string) $emb['file'] ) ); ?>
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
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Flipset_Admin::BUILDER_SLUG . '&embed_id=' . $emb['id'] ) ); ?>" class="button button-small">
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
}
