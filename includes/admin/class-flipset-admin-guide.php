<?php
/**
 * Flipset_Admin_Guide
 *
 * The User guide tab on the My PDFs screen.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The User guide tab on the My PDFs screen.
 */
class Flipset_Admin_Guide {

	/**
	 * Render comprehensive user guide and shortcodes cheatsheet.
	 */
	public static function render() {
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

			<?php
			Flipset_Admin_Guide_Reference::render_shortcodes();
			Flipset_Admin_Guide_Reference::render_library();
			?>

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
				<?php Flipset_Admin_Help::render_faq_list( Flipset_Admin_Help::faq_items(), true ); ?>
			</section>
		</div>
		<?php
	}
}
