<?php
/**
 * Flipset_Admin_Documents
 *
 * Flipset → My PDFs screen and its tabs.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flipset → My PDFs screen and its tabs.
 */
class Flipset_Admin_Documents {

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
		$settings     = get_option( Flipset_Admin::OPTION_NAME, array() );
		$index_on     = ! isset( $settings['index_pdf_text'] ) || ! empty( $settings['index_pdf_text'] );
		$a11y_on      = Flipset_A11y::checking_enabled();

		$docs_url    = admin_url( 'admin.php?page=' . Flipset_Admin::DOCS_SLUG );
		$guide_url   = add_query_arg( 'tab', 'docs', $docs_url );
		$feat_url    = add_query_arg( 'tab', 'features', $docs_url );
		$builder_url = admin_url( 'admin.php?page=' . Flipset_Admin::BUILDER_SLUG );
		$gallery_url = admin_url( 'admin.php?page=' . Flipset_Admin::GALLERY_SLUG );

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
			$lib_total = Flipset_Admin_Data::count_pdfs();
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

		// PDFs that still need a cover, text or a check but are not among the rows shown.
		$waiting = array();
		if ( $query && current_user_can( 'upload_files' ) ) {
			$shown = wp_list_pluck( $query->posts, 'ID' );
			foreach ( array_diff( array_keys( $by_status ), $shown ) as $doc_id ) {
				$job = $this->waiting_job( $doc_id, $index_on, $a11y_on );
				if ( $job ) {
					$waiting[] = $job;
				}
				if ( count( $waiting ) >= 300 ) {
					break; // The rest follow on the next visit.
				}
			}
		}

		// Without an add-on that limits who reads a PDF, the answer is the same for every row.
		$show_access = has_filter( 'flipset/document_access' );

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
					<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
					<span><?php esc_html_e( 'PDF list', 'flipset' ); ?></span>
					<span class="fa-pill"><?php echo esc_html( (string) Flipset_Admin_Data::count_pdfs() ); ?></span>
				</a>
				<a class="fa-segmented__btn<?php echo 'docs' === $current_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( $guide_url ); ?>"<?php echo 'docs' === $current_tab ? ' aria-current="page"' : ''; ?>>
					<span class="dashicons dashicons-book-alt" aria-hidden="true"></span>
					<span><?php esc_html_e( 'User Guide', 'flipset' ); ?></span>
				</a>
				<a class="fa-segmented__btn<?php echo 'features' === $current_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( $feat_url ); ?>"<?php echo 'features' === $current_tab ? ' aria-current="page"' : ''; ?>>
					<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
					<span><?php esc_html_e( 'All Features', 'flipset' ); ?></span>
				</a>
			</nav>

			<?php if ( 'features' === $current_tab ) : ?>
				<?php Flipset_Admin_Help::render_features_tab(); ?>
			<?php elseif ( 'docs' === $current_tab ) : ?>
				<?php Flipset_Admin_Guide::render(); ?>
			<?php else : ?>

			<section class="fa-card fa-howto" id="fa-howto" aria-labelledby="fa-howto-title">
				<div class="fa-card__head">
					<span class="fa-card__icon dashicons dashicons-lightbulb" aria-hidden="true"></span>
					<div class="fa-card__titles">
						<h2 class="fa-card__title" id="fa-howto-title"><?php esc_html_e( '4 ways to embed your documents', 'flipset' ); ?></h2>
					</div>
					<button type="button" class="fa-btn fa-btn--secondary fa-btn--sm fa-card__action" id="fa-howto-toggle" aria-expanded="false" aria-controls="fa-howto-body" data-show="<?php esc_attr_e( 'Show', 'flipset' ); ?>" data-hide="<?php esc_attr_e( 'Hide', 'flipset' ); ?>">
						<?php esc_html_e( 'Show', 'flipset' ); ?>
					</button>
				</div>
				<div class="fa-howto__body" id="fa-howto-body" hidden>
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

			<p class="flipset-thumb-status" hidden><?php esc_html_e( 'Getting your PDFs ready: covers, search and screen-reader checks. Please keep this page open.', 'flipset' ); ?> <span class="flipset-thumb-progress"></span></p>
				<?php if ( $waiting ) : ?>
					<script type="application/json" id="flipset-waiting-docs"><?php echo wp_json_encode( $waiting, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ); ?></script>
				<?php endif; ?>

			<section class="fa-card fa-docs-card" aria-label="<?php esc_attr_e( 'Documents', 'flipset' ); ?>">
				<div class="fa-docs-toolbar">
					<form method="get" class="fa-search flipset-docs-search" role="search">
						<input type="hidden" name="page" value="<?php echo esc_attr( Flipset_Admin::DOCS_SLUG ); ?>" />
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
									<span class="fa-chip__count" data-fa-status-count="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( (string) $counts[ $key ] ); ?></span>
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
							<?php if ( $show_access ) : ?>
								<th scope="col"><?php esc_html_e( 'Who can open it', 'flipset' ); ?></th>
							<?php endif; ?>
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
							$locked      = Flipset_A11y::is_locked( $attachment->ID );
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
								data-needs-thumb="<?php echo ( $thumb_id || $locked ) ? '0' : '1'; ?>"
								data-has-cover="<?php echo $has_cover ? '1' : '0'; ?>"
								data-status="<?php echo esc_attr( $this->doc_status( $attachment->ID, $index_on, $a11y_on ) ); ?>"
								data-needs-index="<?php echo ( $index_on && ! $indexed && ! $locked ) ? '1' : '0'; ?>"
								data-needs-a11y="<?php echo ( $a11y_on && ! $a11y_done && ! $locked ) ? '1' : '0'; ?>"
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
											class="flipset-thumb-placeholder<?php echo $locked ? ' is-locked' : ''; ?>"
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
								<?php if ( $show_access ) : ?>
									<?php $access = Flipset_Admin_Data::document_access( $attachment->ID ); ?>
									<td class="fa-col-access">
										<span class="fa-status is-<?php echo esc_attr( $access['state'] ); ?>" title="<?php echo esc_attr( $access['hint'] ); ?>"><?php echo esc_html( $access['label'] ); ?></span>
										<?php if ( $access['url'] ) : ?>
											<a class="fa-link fa-doc__access" href="<?php echo esc_url( $access['url'] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: PDF title. */ __( 'Change who can open %s', 'flipset' ), $title ) ); ?>"><?php esc_html_e( 'Change', 'flipset' ); ?></a>
										<?php endif; ?>
									</td>
								<?php endif; ?>
								<td class="fa-col-search">
									<?php if ( $locked ) : ?>
										<span class="fa-status flipset-index-status is-empty" title="<?php esc_attr_e( 'This document is password-protected.', 'flipset' ); ?>"><?php esc_html_e( 'Password', 'flipset' ); ?></span>
									<?php elseif ( $indexed && $has_text ) : ?>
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
									<?php if ( $locked ) : ?>
										<span class="fa-status flipset-a11y-status is-empty" title="<?php esc_attr_e( 'This document is password-protected.', 'flipset' ); ?>"><?php esc_html_e( 'Password', 'flipset' ); ?></span>
									<?php elseif ( $a11y_done && $a11y_tagged ) : ?>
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
									<?php if ( $a11y_on && ! $locked ) : ?>
										<details class="fa-fix"<?php echo ( $a11y_done && ! $a11y_tagged ) ? '' : ' hidden'; ?>>
											<summary><?php esc_html_e( 'How to fix', 'flipset' ); ?></summary>
											<p><?php esc_html_e( 'Save the PDF again from Word, InDesign or Acrobat with the "tagged PDF" option on, then upload the new file.', 'flipset' ); ?></p>
										</details>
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
		if ( Flipset_A11y::is_locked( $id ) ) {
			return 'ready'; // Nothing more can be read from it.
		}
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
	 * What is still to be read from a PDF that is not in a row of the table, or null when nothing
	 * is or the user may not change it.
	 *
	 * @param int  $id       PDF attachment ID.
	 * @param bool $index_on Whether PDF text is stored for search.
	 * @param bool $a11y_on  Whether PDFs are checked for tags.
	 * @return array|null
	 */
	private function waiting_job( $id, $index_on, $a11y_on ) {
		if ( Flipset_A11y::is_locked( $id ) ) {
			return null;
		}
		$job = array(
			'id'    => $id,
			'thumb' => ! Flipset_Thumbnails::get_thumbnail_id( $id ),
			'index' => $index_on && ! Flipset_SEO::is_indexed( $id ),
			'a11y'  => $a11y_on && ! Flipset_A11y::is_checked( $id ),
		);
		if ( ( ! $job['thumb'] && ! $job['index'] && ! $job['a11y'] ) || ! current_user_can( 'edit_post', $id ) ) {
			return null;
		}
		$job['url']    = (string) wp_get_attachment_url( $id );
		$job['status'] = $this->doc_status( $id, $index_on, $a11y_on );
		return $job['url'] ? $job : null;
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
}
