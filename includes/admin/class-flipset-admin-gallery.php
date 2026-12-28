<?php
/**
 * Flipset_Admin_Gallery
 *
 * Flipset → Document Gallery screen.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flipset → Document Gallery screen.
 */
class Flipset_Admin_Gallery {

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
		$total  = Flipset_Admin_Data::count_pdfs();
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
												<?php if ( has_filter( 'flipset/document_access' ) ) : ?>
													<?php $access = Flipset_Admin_Data::document_access( $pdf_id ); ?>
													<?php if ( 'empty' !== $access['state'] ) : ?>
														<span class="fa-status is-<?php echo esc_attr( $access['state'] ); ?>" title="<?php echo esc_attr( $access['hint'] ); ?>"><?php echo esc_html( $access['label'] ); ?></span>
													<?php endif; ?>
												<?php endif; ?>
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
}
