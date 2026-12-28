<?php
/**
 * Flipset_Block
 *
 * Registers a dynamic Gutenberg block that wraps the [flipset] shortcode,
 * so editors get a Media Library picker, height slider, and a first-page
 * PDF preview instead of typing shortcode attributes by hand.
 *
 * Rendering stays server-side via Flipset_Viewer so block and shortcode
 * output cannot drift apart.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Flipset viewer and library blocks and the block patterns.
 */
class Flipset_Block {

	/**
	 * Hook block registration into init.
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_block' ) );
		add_filter( 'block_categories_all', array( $this, 'add_block_category' ) );
	}

	/**
	 * Give the blocks their own "Flipset" group in the inserter, right after Media.
	 *
	 * @param array $categories Block categories.
	 * @return array
	 */
	public function add_block_category( $categories ) {
		$flipset  = array(
			'slug'  => 'flipset',
			'title' => 'Flipset',
		);
		$slugs    = wp_list_pluck( $categories, 'slug' );
		$media_at = array_search( 'media', $slugs, true );
		$position = false === $media_at ? count( $categories ) : $media_at + 1;

		array_splice( $categories, $position, 0, array( $flipset ) );
		return $categories;
	}

	/**
	 * Register the viewer, library and video blocks with their editor scripts and styles.
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		Flipset_Viewer::register_pdfjs();

		wp_register_script(
			'flipset-block-editor',
			Flipset::asset_url( 'assets/js/flipset-block.js' ),
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-data', 'wp-components', 'wp-i18n', 'flipset-pdfjs' ),
			FLIPSET_VERSION,
			true
		);

		wp_register_style(
			'flipset-block-editor',
			Flipset::asset_url( 'assets/css/flipset-block-editor.css' ),
			array( 'dashicons' ),
			FLIPSET_VERSION
		);

		// Editor strings come from WordPress.org language packs (no bundled JSON).
		wp_set_script_translations( 'flipset-block-editor', 'flipset' );

		wp_localize_script(
			'flipset-block-editor',
			'FlipsetBlock',
			array(
				'defaults'  => $this->preview_defaults(),
				// The block sidebar has a Styles tab from WordPress 6.2; before that every panel is in one list.
				'stylesTab' => version_compare( (string) get_bloginfo( 'version' ), '6.2', '>=' ),
			)
		);

		wp_register_style(
			'flipset-library',
			Flipset::asset_url( 'assets/css/flipset-library.css' ),
			array(),
			FLIPSET_VERSION
		);

		wp_register_script(
			'flipset-library-block-editor',
			Flipset::asset_url( 'assets/js/flipset-library-block.js' ),
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-data', 'wp-core-data', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			FLIPSET_VERSION,
			true
		);

		wp_set_script_translations( 'flipset-library-block-editor', 'flipset' );

		register_block_type(
			FLIPSET_DIR . 'blocks/viewer',
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);

		register_block_type(
			FLIPSET_DIR . 'blocks/library',
			array(
				'render_callback' => array( $this, 'render_library_block' ),
			)
		);

		Flipset_Video::register();

		$this->register_block_patterns();
	}

	/**
	 * The site settings the editor preview needs for a block left on "Site default".
	 *
	 * @return array{theme: string, toolbar: string, accent: string, poster: bool}
	 */
	public function preview_defaults() {
		$settings = get_option( 'flipset_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		$accent   = Flipset_Viewer::accent_palette( $settings['accent_color'] ?? '' );

		return array(
			'theme'   => Flipset_Viewer::reading_theme( '', $settings ),
			'toolbar' => Flipset_Viewer::toolbar_style( $settings['toolbar_style'] ?? '' ),
			'accent'  => $accent ? $accent['accent'] : '',
			'poster'  => ! empty( $settings['poster_mode'] ),
		);
	}

	/**
	 * The free block patterns: slug => title, description, keywords.
	 *
	 * Each pattern's markup is in patterns/<slug>.php, built by bin/build-patterns.js.
	 *
	 * @return array[]
	 */
	public static function patterns() {
		return array(
			'hero-flipbook'      => array(
				'title'       => __( 'Hero with a flip book', 'flipset' ),
				'description' => __( 'A bold heading, two buttons and a 3D book on a dark background.', 'flipset' ),
				'keywords'    => array( 'hero', 'catalogue', 'landing' ),
				'featured'    => true,
			),
			'brochure'           => array(
				'title'       => __( 'Brochure', 'flipset' ),
				'description' => __( 'A short heading over a wide flip book.', 'flipset' ),
				'keywords'    => array( 'brochure', 'products', 'services' ),
			),
			'menu'               => array(
				'title'       => __( 'Restaurant menu', 'flipset' ),
				'description' => __( 'A dark menu shown as two pages, with opening hours under it.', 'flipset' ),
				'keywords'    => array( 'restaurant', 'menu', 'cafe', 'food' ),
			),
			'magazine-issue'     => array(
				'title'       => __( 'Magazine issue', 'flipset' ),
				'description' => __( 'A cover that opens the issue in a pop-up, next to what is inside.', 'flipset' ),
				'keywords'    => array( 'magazine', 'issue', 'cover', 'popup' ),
			),
			'lead-magnet'        => array(
				'title'       => __( 'Report with download', 'flipset' ),
				'description' => __( 'What the report holds, a download button and a cover that opens it.', 'flipset' ),
				'keywords'    => array( 'report', 'whitepaper', 'ebook', 'download' ),
				'featured'    => true,
			),
			'catalog-grid'       => array(
				'title'       => __( 'Catalogue grid', 'flipset' ),
				'description' => __( 'Three covers side by side, each opening its own PDF.', 'flipset' ),
				'keywords'    => array( 'catalogue', 'catalog', 'grid', 'covers' ),
			),
			'annual-report'      => array(
				'title'       => __( 'Annual report with key figures', 'flipset' ),
				'description' => __( 'Three key figures above the report, shown as two pages.', 'flipset' ),
				'keywords'    => array( 'annual', 'report', 'figures', 'statistics' ),
			),
			'research-paper'     => array(
				'title'       => __( 'Research paper', 'flipset' ),
				'description' => __( 'Title, authors, an abstract, the paper and how to cite it.', 'flipset' ),
				'keywords'    => array( 'research', 'paper', 'academic', 'study' ),
			),
			'event-programme'    => array(
				'title'       => __( 'Event programme', 'flipset' ),
				'description' => __( 'The programme in a pop-up, with the days listed beside it.', 'flipset' ),
				'keywords'    => array( 'event', 'programme', 'program', 'conference' ),
			),
			'newsletter-archive' => array(
				'title'       => __( 'Newsletter archive', 'flipset' ),
				'description' => __( 'One row per issue, each opening in a pop-up.', 'flipset' ),
				'keywords'    => array( 'newsletter', 'archive', 'issues' ),
			),
		);
	}

	/**
	 * A string as it goes inside a block comment's JSON, without the quotes.
	 *
	 * Escapes the same characters the block editor does, so a translation with quotes,
	 * "<", "&" or "--" cannot end the comment or the JSON early.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function json_text( $text ) {
		$json = (string) wp_json_encode( (string) $text, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT );
		return str_replace( '--', '\u002d\u002d', substr( $json, 1, -1 ) );
	}

	/**
	 * Register the free block patterns in the "Flipset" category.
	 */
	public function register_block_patterns() {
		if ( ! function_exists( 'register_block_pattern_category' ) || ! function_exists( 'register_block_pattern' ) ) {
			return;
		}

		register_block_pattern_category(
			'flipset',
			array(
				'label'       => __( 'Flipset', 'flipset' ),
				'description' => __( 'Page layouts with a PDF viewer, a flip book or a pop-up.', 'flipset' ),
			)
		);

		foreach ( self::patterns() as $slug => $pattern ) {
			$file = FLIPSET_DIR . 'patterns/' . $slug . '.php';
			if ( ! is_readable( $file ) ) {
				continue;
			}
			ob_start();
			include $file;
			$content = self::pattern_content_for( (string) ob_get_clean(), get_bloginfo( 'version' ) );

			register_block_pattern(
				'flipset/' . $slug,
				array(
					'title'         => $pattern['title'],
					'description'   => $pattern['description'],
					'categories'    => empty( $pattern['featured'] ) ? array( 'flipset' ) : array( 'flipset', 'featured' ),
					'keywords'      => $pattern['keywords'],
					'viewportWidth' => 1280,
					'content'       => $content,
				)
			);
		}
	}

	/**
	 * Pattern markup this WordPress understands. The "constrained" layout came with
	 * WordPress 6.1; 6.0 calls the same thing "inherit", and its editor fails on a block
	 * with a layout it does not know.
	 *
	 * @param string $content    Block markup.
	 * @param string $wp_version WordPress version.
	 * @return string
	 */
	public static function pattern_content_for( $content, $wp_version ) {
		if ( version_compare( $wp_version, '6.1-alpha', '>=' ) ) {
			return $content;
		}
		return str_replace( '"layout":{"type":"constrained"}', '"layout":{"inherit":true}', $content );
	}

	/**
	 * Delegates to the same shortcode renderer used by [flipset].
	 *
	 * @param array    $attributes Block attributes.
	 * @param string   $content    Block inner content (unused).
	 * @param WP_Block $block      Block instance when available.
	 * @return string
	 */
	public function render_block( $attributes, $content = '', $block = null ) {
		unset( $content ); // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed

		// block.json gives every attribute a default, so $attributes always holds
		// file="", width="100%", etc. For a saved embed those defaults would
		// overwrite the stored config. Pass only what the author actually set.
		if ( ! empty( $attributes['id'] ) && $block instanceof WP_Block
			&& isset( $block->parsed_block['attrs'] ) && is_array( $block->parsed_block['attrs'] ) ) {
			$attributes = $block->parsed_block['attrs'];
		}

		// The block wrapper below already carries the wide or full alignment.
		unset( $attributes['align'] );

		$html = Flipset::instance()->viewer->render_shortcode( $attributes );
		if ( function_exists( 'get_block_wrapper_attributes' ) ) {
			$html = '<div ' . get_block_wrapper_attributes( array( 'class' => 'flipset-block' ) ) . '>' . $html . '</div>';
		}
		return wp_kses( $html, Flipset_Viewer::allowed_html() );
	}

	/**
	 * Delegates to the same shortcode renderer used by [flipset_library].
	 *
	 * @param array    $attributes Block attributes.
	 * @param string   $content    Block inner content (unused).
	 * @param WP_Block $block      Block instance when available.
	 * @return string
	 */
	public function render_library_block( $attributes, $content = '', $block = null ) {
		unset( $content, $block ); // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$html = Flipset::instance()->library->render_shortcode( $attributes );
		if ( function_exists( 'get_block_wrapper_attributes' ) ) {
			$html = '<div ' . get_block_wrapper_attributes( array( 'class' => 'flipset-library-block' ) ) . '>' . $html . '</div>';
		}
		return $html; // Escaped by render_shortcode(); wp_kses() would drop its data element.
	}
}
