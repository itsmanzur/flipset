<?php
/**
 * Flipset_Admin_Help
 *
 * FAQ and feature cards shared by the My PDFs screen and the welcome screen.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * FAQ and feature cards shared by the My PDFs screen and the welcome screen.
 */
class Flipset_Admin_Help {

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
				'a'       => __( 'No. Rendering happens in the visitor\'s browser with the PDF.js library bundled in this plugin. Share links open outside sites only when a visitor clicks them. The Flipset Video block loads YouTube or Vimeo only when a visitor presses Play, unless you choose to use their picture as the cover.', 'flipset' ),
				'welcome' => true,
			),
			array(
				'q'       => __( 'How do I resolve CORS (Cross-Origin) errors when loading remote PDFs?', 'flipset' ),
				'a'       => __( 'Browsers block scripts from reading PDFs hosted on other domains unless that remote server allows CORS. The easiest fix is uploading the PDF directly to your WordPress Media Library. If you must use a remote host, configure the header Access-Control-Allow-Origin: * on that remote server.', 'flipset' ),
				'welcome' => false,
			),
			array(
				'q'       => __( 'Why are PDF.js scripts excluded from cache plugins?', 'flipset' ),
				'a'       => __( 'PDF.js loads its own files (pdf.min.js and pdf.worker.min.js under assets/vendor/pdfjs) as JavaScript modules. Combining, deferring, or minifying them with other theme JS breaks them. Flipset automatically sets data-no-optimize rules for WP Rocket, LiteSpeed Cache, Autoptimize, and W3 Total Cache.', 'flipset' ),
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
	public static function render_features_tab() {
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
}
