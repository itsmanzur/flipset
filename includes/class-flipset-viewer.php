<?php
/**
 * Flipset_Viewer
 *
 * Registers the [flipset] shortcode and renders the front-end PDF viewer.
 * Rendering uses the PDF.js build bundled under assets/vendor/pdfjs —
 * never a CDN — so the plugin has no remote-code dependency (a WP.org
 * requirement) and keeps working on locked-down/offline sites.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the [flipset] viewer and enqueues its PDF.js assets.
 */
class Flipset_Viewer {

	use Flipset_Att_Flag;

	/**
	 * Track whether we've already enqueued assets for this request, so
	 * multiple shortcodes on one page don't double-load PDF.js.
	 *
	 * @var bool
	 */
	private $assets_enqueued = false;

	/**
	 * Posters rendered in this request. The first one's cover is fetched with high
	 * priority, the rest lazily.
	 *
	 * @var int
	 */
	private $posters_rendered = 0;

	/**
	 * Register the [flipset] shortcode.
	 */
	public function init() {
		add_shortcode( 'flipset', array( $this, 'render_shortcode' ) );
		add_filter( 'safe_style_css', array( __CLASS__, 'allow_shell_css' ) );
		add_action( 'wp_head', array( $this, 'print_resource_hints' ), 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_head_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_link_lightbox' ) );
		add_action( 'wp_footer', array( $this, 'print_link_lightbox' ), 5 );
	}

	/**
	 * Load the stylesheets in the page head when the post being viewed shows a viewer or a
	 * library. A shortcode or widget only enqueues its files while it renders, which in a
	 * classic theme is after the head, so the stylesheet would land in the footer: the page
	 * first paints without it and then jumps (layout shift). Scripts still load in the footer.
	 */
	public function enqueue_head_styles() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		/**
		 * Filter: flipset/head_styles
		 *
		 * Which Flipset stylesheets to load in the page head for the post being viewed.
		 *
		 * @param array   $found { @type bool $viewer, @type bool $library } What the post shows.
		 * @param WP_Post $post  The post being viewed.
		 */
		$found = (array) apply_filters( 'flipset/head_styles', self::post_shows( $post ), $post );

		// Registered either way: the library stylesheet depends on it.
		wp_register_style( 'flipset-viewer', Flipset::asset_url( 'assets/css/flipset-viewer.css' ), array(), FLIPSET_VERSION );
		$this->add_theme_vars();
		if ( ! empty( $found['viewer'] ) ) {
			wp_enqueue_style( 'flipset-viewer' );
		}
		if ( ! empty( $found['library'] ) ) {
			wp_enqueue_style( 'flipset-library', Flipset::asset_url( 'assets/css/flipset-library.css' ), array( 'flipset-viewer' ), FLIPSET_VERSION );
		}
	}

	/**
	 * Whether a post shows a Flipset viewer (shortcode, block or Elementor widget, poster or
	 * not) or a library, judged from its content and its Elementor data.
	 *
	 * @param WP_Post $post Post.
	 * @return array{viewer: bool, library: bool}
	 */
	public static function post_shows( $post ) {
		$content = (string) $post->post_content;
		$found   = array(
			'viewer'  => false,
			'library' => false,
		);

		if ( false !== strpos( $content, 'flipset' ) ) {
			$found['viewer']  = has_shortcode( $content, 'flipset' ) || ( function_exists( 'has_block' ) && has_block( 'flipset/viewer', $content ) );
			$found['library'] = has_shortcode( $content, 'flipset_library' ) || ( function_exists( 'has_block' ) && has_block( 'flipset/library', $content ) );
		}

		if ( 'builder' === get_post_meta( $post->ID, '_elementor_edit_mode', true ) ) {
			$data = get_post_meta( $post->ID, '_elementor_data', true );
			$data = is_string( $data ) ? $data : (string) wp_json_encode( $data );
			if ( false !== strpos( $data, 'flipset' ) ) {
				$found['viewer']  = $found['viewer'] || false !== strpos( $data, '"widgetType":"flipset-viewer"' ) || (bool) preg_match( '/\[flipset[\s\]]/', $data );
				$found['library'] = $found['library'] || false !== strpos( $data, '"widgetType":"flipset-library"' ) || false !== strpos( $data, '[flipset_library' );
			}
		}

		return $found;
	}

	/**
	 * Resource hints for the post being viewed. When its content shows a viewer that loads
	 * straight away (not a poster, not lazy), the browser is asked for PDF.js early (preload)
	 * and for the PDF.js worker when it is idle (prefetch), instead of discovering both only
	 * after the footer scripts run. Only the post content is looked at, not widgets or
	 * templates, so a viewer placed elsewhere simply gets no hint.
	 */
	public function print_resource_hints() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		/**
		 * Filter: flipset/resource_hints
		 *
		 * Whether to print the PDF.js preload and worker prefetch in the page head.
		 *
		 * @param bool    $print True when the post content shows a viewer that loads straight away.
		 * @param WP_Post $post  The post being viewed.
		 */
		if ( ! apply_filters( 'flipset/resource_hints', $this->content_has_eager_viewer( (string) $post->post_content ), $post ) ) {
			return;
		}

		// PDF.js comes in two builds and only the browser can tell which one it will run, so the
		// hints are added by a few lines of script: the newest built-ins the modern build needs
		// decide, the same way flipset-pdfjs-loader.js does (a wrong guess only costs bandwidth).
		// The renderer worker is prefetched too when pages are drawn in the background.
		$config = self::pdfjs_config();
		$hints  = array();
		foreach ( array( 'modern', 'legacy' ) as $build ) {
			$files = array( $config[ $build ]['lib'], $config[ $build ]['worker'] );
			if ( $config['workerRender'] ) {
				$files[] = $config[ $build ]['renderer'];
			}
			$hints[ $build ] = array_map( 'esc_url_raw', $files );
		}
		wp_print_inline_script_tag(
			'(function(d,c){var m=typeof Map.prototype.getOrInsertComputed==="function"&&typeof Math.sumPrecise==="function",b=m?c.modern:c.legacy;b.forEach(function(u,i){var l=d.createElement("link");l.rel=i?"prefetch":"modulepreload";l.href=u;d.head.appendChild(l);});})(document,' . wp_json_encode( $hints, JSON_UNESCAPED_SLASHES ) . ');',
			array( 'id' => 'flipset-pdfjs-hints' )
		);
	}

	/**
	 * Whether post content holds a [flipset] shortcode or Flipset Viewer block that loads
	 * PDF.js as soon as the page opens, that is, one that is neither a poster nor lazy.
	 *
	 * @param string $content Post content.
	 * @return bool
	 */
	public function content_has_eager_viewer( $content ) {
		$content = (string) $content;
		if ( '' === $content || false === strpos( $content, 'flipset' ) ) {
			return false;
		}

		$embeds = array();
		if ( has_shortcode( $content, 'flipset' ) && preg_match_all( '/' . get_shortcode_regex( array( 'flipset' ) ) . '/', $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				if ( '[' === $match[1] && ']' === $match[6] ) {
					continue; // [[flipset]] is printed as text, not rendered.
				}
				$atts     = shortcode_parse_atts( $match[3] );
				$embeds[] = is_array( $atts ) ? $atts : array();
			}
		}
		if ( function_exists( 'has_block' ) && has_block( 'flipset/viewer', $content ) ) {
			$embeds = array_merge( $embeds, $this->viewer_block_attrs( parse_blocks( $content ) ) );
		}

		$settings    = get_option( 'flipset_settings', array() );
		$site_poster = ! empty( $settings['poster_mode'] );
		$site_lazy   = ! empty( $settings['lazy_loading'] );

		foreach ( $embeds as $atts ) {
			if ( ! empty( $atts['id'] ) ) {
				$saved = Flipset_Embeds::get( absint( $atts['id'] ) );
				if ( is_array( $saved ) ) {
					$atts = array_merge( $saved, $atts );
				}
			}
			$poster = $this->att_flag( $atts['poster'] ?? '', $site_poster );
			$lazy   = ( isset( $atts['loading'] ) && '' !== $atts['loading'] )
				? 'lazy' === strtolower( (string) $atts['loading'] )
				: $site_lazy;
			if ( ! $poster && ! $lazy ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Attributes of every Flipset Viewer block, including nested ones.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return array[]
	 */
	private function viewer_block_attrs( $blocks ) {
		$found = array();
		foreach ( (array) $blocks as $block ) {
			if ( isset( $block['blockName'] ) && 'flipset/viewer' === $block['blockName'] ) {
				$found[] = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$found = array_merge( $found, $this->viewer_block_attrs( $block['innerBlocks'] ) );
			}
		}
		return $found;
	}

	/**
	 * Whether the viewer being rendered waits for a script to start it.
	 *
	 * @var bool
	 */
	private $deferred = false;

	/**
	 * A viewer that starts only when a script binds it, e.g. inside a closed gallery card.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_deferred( $atts ) {
		$this->deferred = true;
		try {
			return $this->render_shortcode( $atts );
		} finally {
			$this->deferred = false;
		}
	}

	/**
	 * [flipset file="https://example.com/file.pdf" width="100%" height="600px"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$settings = get_option( 'flipset_settings', array() );

		$raw_atts = is_array( $atts ) ? $atts : array();
		if ( ! empty( $raw_atts['id'] ) ) {
			$embed_id     = absint( $raw_atts['id'] );
			$saved_config = Flipset_Embeds::get( $embed_id );
			if ( ! empty( $saved_config ) && is_array( $saved_config ) ) {
				// Saved config supplies defaults; explicit shortcode attributes take precedence.
				$atts = array_merge( $saved_config, $raw_atts );
			} else {
				// translators: %d: embed ID number.
				return $this->admin_notice( sprintf( __( 'Flipset: Embed ID #%d not found.', 'flipset' ), $embed_id ) );
			}
		}

		$atts = shortcode_atts(
			array(
				'id'            => '',
				'file'          => '',
				'width'         => $settings['default_width'] ?? '100%',
				'height'        => $settings['default_height'] ?? '600px',
				'mode'          => 'pdf', // Reserved for add-ons: read it in flipset/pre_render_viewer.
				'page'          => '1',
				'title'         => '',
				'theme'         => $settings['default_theme'] ?? 'light',
				'download'      => '',
				'print'         => '',
				'search'        => '',
				'theme_btn'     => '',
				'share'         => '',
				'shortcuts'     => '',
				'presentation'  => '',
				'fullscreen'    => '',
				'loading'       => ! empty( $settings['lazy_loading'] ) ? 'lazy' : 'eager',
				'hide'          => '',
				'hash'          => 'true',
				'view'          => 'page',
				'resume'        => 'true',
				'poster'        => ! empty( $settings['poster_mode'] ) ? 'true' : 'false',
				'direction'     => 'auto',
				'autoflip'      => '',
				'lightbox'      => '',
				'label'         => '',
				'toolbar'       => '',
				'ratio'         => '',
				'max_height'    => '',
				'align'         => '',
				'sticky'        => 'false',
				'accent'        => '',
				'autoflip_loop' => 'false',
				'images'        => '',
			),
			$atts,
			'flipset'
		);

		/**
		 * Filter: flipset/viewer_atts
		 *
		 * Override resolved shortcode/block attributes (every key of the
		 * shortcode_atts() list: id, file, width, height, mode, page, title, theme,
		 * download, print, search, theme_btn, share, shortcuts, presentation,
		 * fullscreen, loading, hide, hash, view, resume, poster, direction, autoflip, autoflip_loop, lightbox, label, toolbar, ratio, max_height, align, sticky, accent, images) without replacing the
		 * entire viewer. Runs after defaults are applied and before the
		 * empty-file check. See docs/HOOKS.md for the value lists.
		 *
		 * @param array $atts Resolved attributes.
		 */
		$atts = apply_filters( 'flipset/viewer_atts', $atts );
		if ( ! is_array( $atts ) ) {
			$atts = array();
		}

		// width and height end up in an inline style attribute: allow only a
		// number with a CSS length unit, never free text.
		$atts['width']      = self::sanitize_dimension( $atts['width'] ?? '', self::sanitize_dimension( $settings['default_width'] ?? '', '100%' ) );
		$atts['height']     = self::sanitize_dimension( $atts['height'] ?? '', self::sanitize_dimension( $settings['default_height'] ?? '', '600px' ) );
		$atts['ratio']      = self::sanitize_ratio( $atts['ratio'] ?? '' );
		$atts['max_height'] = self::sanitize_dimension( $atts['max_height'] ?? '', '' );
		$atts['align']      = self::sanitize_align( $atts['align'] ?? '' );

		// A flipbook made of images from the Media Library: the pictures are the pages.
		// The first one stands in as the "file" for the cover, the poster and the link
		// shown without JavaScript. Pictures have no text, and no single file to download.
		$images = self::image_pages( $atts['images'] ?? '' );
		if ( $images ) {
			$atts['mode']     = 'images';
			$atts['file']     = '' !== (string) $atts['file'] ? $atts['file'] : $images[0]['src'];
			$atts['download'] = 'false';
			$atts['search']   = 'false';
			$atts['hide']     = trim( (string) ( $atts['hide'] ?? '' ) . ',textview', ',' );
		}

		// Only http(s) and site-relative addresses may reach the page, whatever
		// filter, builder or saved embed supplied them.
		$atts['file'] = self::match_page_scheme( self::sanitize_file_url( $atts['file'] ?? '' ) );

		if ( empty( $atts['file'] ) ) {
			return $this->admin_notice( __( 'Flipset: no file URL was provided. Use [flipset file="https://example.com/document.pdf"].', 'flipset' ) );
		}

		/**
		 * Filter: flipset/pre_render_viewer
		 *
		 * Lets an add-on take over rendering completely — e.g. an EPUB
		 * viewer, or the same PDF viewer wrapped in its bookmark / reader
		 * toolbar — without this free class needing to know add-on
		 * internals. Return any non-null value to short-circuit the
		 * default PDF.js output below.
		 *
		 * @param string|null $output Default null (let free plugin render).
		 * @param array       $atts   Resolved shortcode/block attributes.
		 */
		$pro_output = apply_filters( 'flipset/pre_render_viewer', null, $atts );
		if ( null !== $pro_output ) {
			return wp_kses( (string) apply_filters( 'flipset/viewer_html', $pro_output, $atts ), self::allowed_html() );
		}

		// Poster mode: print the cover and an Open link, and load PDF.js and the
		// viewer script only when the visitor clicks it (assets/js/flipset-poster.js).
		// A lightbox opens the viewer in a dialog on demand, so it loads like a poster: scripts only on click.
		$lightbox = self::lightbox_kind( $atts );
		$poster   = ! $lightbox && $this->att_flag( $atts['poster'] ?? '', ! empty( $settings['poster_mode'] ) );
		if ( $poster || $lightbox ) {
			$this->enqueue_poster_assets();
		} else {
			$this->enqueue_assets();
		}

		$instance_id = 'flipset-viewer-' . wp_unique_id();

		/**
		 * Action: flipset/before_viewer
		 *
		 * An add-on can hook here to inject a toolbar (bookmarks, reader
		 * fonts, etc.) above the base viewer without free plugin code
		 * needing to know the add-on exists beyond this hook.
		 */
		ob_start();
		do_action( 'flipset/before_viewer', $instance_id, $atts );
		$before = wp_kses( (string) ob_get_clean(), self::allowed_html() );

		$toolbar = $this->render_toolbar( $instance_id, $atts, $settings );

		$caption = '';
		$title   = isset( $atts['title'] ) ? sanitize_text_field( (string) $atts['title'] ) : '';
		if ( '' !== $title ) {
			$caption = sprintf( '<p class="flipset-caption">%s</p>', esc_html( $title ) );
		}

		$start_page = max( 1, absint( $atts['page'] ?? 1 ) );
		$sync_hash  = $this->att_flag( $atts['hash'] ?? 'true', true );
		$resume     = $this->att_flag( $atts['resume'] ?? 'true', true );
		$view       = strtolower( (string) ( $atts['view'] ?? 'page' ) );
		if ( ! in_array( $view, array( 'page', 'scroll', 'spread', 'flip' ), true ) ) {
			$view = 'page';
		}

		$initial_theme = self::reading_theme( $atts['theme'] ?? '', $settings );

		$is_lazy   = 'lazy' === strtolower( (string) ( $atts['loading'] ?? 'eager' ) );
		$direction = self::book_direction( $atts );
		$autoflip  = self::autoflip_seconds( $atts );
		$extra     = '';
		if ( $autoflip > 0 && ! in_array( 'autoflip', self::hide_tokens_of( $atts ), true ) ) {
			$extra = ' data-autoflip="' . esc_attr( (string) $autoflip ) . '"' . ( $this->att_flag( $atts['autoflip_loop'] ?? '', false ) ? ' data-autoflip-loop="1"' : '' );
		}

		$branding = '';
		// Off by default (WordPress.org guideline 10); an administrator opts in under Flipset → Settings.
		if ( apply_filters( 'flipset/show_branding', ! empty( $settings['show_branding'] ) ) ) {
			$branding = sprintf(
				'<p class="flipset-branding"><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
				esc_url( 'https://flipset.thereadscope.com' ),
				esc_html__( 'Powered by Flipset', 'flipset' )
			);
		}

		$file_src = self::match_page_scheme( (string) apply_filters( 'flipset/viewer_file_url', $atts['file'], $atts ) );
		// A filter may hand the viewer a signed address that changes every hour.
		// The last page and zoom are remembered under the document's own address.
		if ( $file_src !== $atts['file'] ) {
			$extra .= ' data-resume-key="' . esc_attr( $atts['file'] ) . '"';
		}
		if ( $images ) {
			$extra .= ' data-images="' . esc_attr( (string) wp_json_encode( $images, JSON_UNESCAPED_SLASHES ) ) . '"';
		}

		// A plain element, shown by the stylesheet only when scripting is off: a <noscript> element makes
		// wp_kses() drop everything after it, which broke pages with more than one viewer. A poster or a
		// lightbox already has its own link to the PDF.
		$noscript = ( $poster || $lightbox ) ? '' : sprintf(
			'<div class="flipset-noscript"><p><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></p></div>',
			esc_url( $file_src ),
			$images
				? sprintf(
					/* translators: %s: flipbook title or the first picture's file name */
					esc_html__( 'View the pictures: %s', 'flipset' ),
					esc_html( '' !== $title ? $title : wp_basename( (string) $file_src ) )
				)
				: sprintf(
					/* translators: %s: document title or fallback */
					esc_html__( 'Open document: %s (PDF)', 'flipset' ),
					esc_html( '' !== $title ? $title : wp_basename( (string) $file_src ) )
				)
		);

		$modals = $this->render_modals();

		$poster_html = $poster ? $this->render_poster( $file_src, $title, $atts ) : '';

		// A lightbox fills its dialog, so page alignment and a sticky toolbar do not apply there.
		$align  = $lightbox ? '' : $atts['align'];
		$sticky = ! $lightbox && $this->att_flag( $atts['sticky'] ?? '', false );

		$container = sprintf(
			'<div class="flipset-wrap%24$s"%1$s role="region" aria-label="%7$s">%9$s<div class="flipset-shell flipset-theme-%14$s%18$s" style="%2$s"%21$s>%19$s<div class="flipset-chrome" style="display:flex;flex-wrap:nowrap;align-items:center;">%3$s%4$s</div><div id="%5$s" class="flipset-viewer" data-file="%6$s" data-page="%10$s" data-hash="%11$s" data-view="%12$s" data-resume="%13$s" data-theme="%14$s" data-loading="%15$s" data-direction="%22$s"%20$s%23$s tabindex="0" role="document" aria-busy="true">%17$s</div>%16$s</div>%8$s</div>',
			self::wrap_style( $atts, $align ),
			esc_attr( self::shell_style( $atts ) ),
			$before,
			$toolbar,
			esc_attr( $instance_id ),
			esc_url( $file_src ),
			$images ? esc_attr__( 'Image flipbook', 'flipset' ) : esc_attr__( 'PDF viewer', 'flipset' ),
			$branding,
			$caption,
			esc_attr( (string) $start_page ),
			$sync_hash ? '1' : '0',
			esc_attr( $view ),
			$resume ? '1' : '0',
			esc_attr( $initial_theme ),
			$is_lazy ? 'lazy' : 'eager',
			$modals,
			$noscript,
			( $poster ? ' has-poster' : '' ) . ( self::bottom_bar( $atts ) ? ' has-bottom-bar' : '' ) . ( 'rtl' === $direction ? ' is-rtl' : '' ) . self::toolbar_class( $atts ) . self::size_classes( $atts ) . ( $sticky ? ' has-sticky-toolbar' : '' ),
			$poster_html,
			$poster ? ' data-flipset-defer="1" data-flipset-poster="1"' : ( $lightbox ? ' data-flipset-defer="1" data-flipset-lightbox="1"' : ( $this->deferred ? ' data-flipset-defer="1"' : '' ) ),
			'auto' === $direction ? '' : ' dir="' . $direction . '"',
			$direction,
			$extra,
			'' === $align ? '' : ' align' . $align
		);

		if ( $lightbox ) {
			$container = $this->wrap_lightbox( $container, $lightbox, $file_src, $title, $atts );
		}

		/**
		 * Filter: flipset/viewer_html
		 *
		 * Last chance to wrap or replace the finished viewer markup.
		 * Also applied to non-null `flipset/pre_render_viewer` output.
		 *
		 * @param string $html Rendered viewer HTML.
		 * @param array  $atts Resolved attributes.
		 */
		// Escape at the single point where the markup leaves the renderer, after
		// every filter has had its say.
		return wp_kses( (string) apply_filters( 'flipset/viewer_html', $container, $atts ), self::allowed_html() );
	}

	/**
	 * The cover picture and the name of a PDF, for a poster or a lightbox cover.
	 *
	 * @param string $file_src PDF address.
	 * @param string $title    Title from the shortcode, or an empty string.
	 * @param array  $atts     Resolved attributes.
	 * @return array{image: string, title: string}
	 */
	private function poster_cover( $file_src, $title, $atts ) {
		$attachment_id = function_exists( 'attachment_url_to_postid' ) ? (int) attachment_url_to_postid( (string) $file_src ) : 0;
		$first_image   = 0;
		if ( $attachment_id && 'application/pdf' !== get_post_mime_type( $attachment_id ) ) {
			// An image flipbook's cover is its first picture.
			$first_image   = 'images' === ( $atts['mode'] ?? '' ) && wp_attachment_is_image( $attachment_id ) ? $attachment_id : 0;
			$attachment_id = 0;
		}

		if ( '' === $title && $attachment_id ) {
			$title = get_the_title( $attachment_id );
		}
		if ( '' === $title ) {
			$title = wp_basename( (string) wp_parse_url( (string) $file_src, PHP_URL_PATH ) );
		}

		$image_id = $attachment_id ? Flipset_Thumbnails::get_thumbnail_id( $attachment_id ) : $first_image;

		/**
		 * Filter: flipset/poster_image_id
		 *
		 * Image attachment shown on the poster. Return 0 for the plain document icon.
		 *
		 * @param int   $image_id      Cover image ID (custom cover or generated first page), or 0.
		 * @param int   $attachment_id PDF attachment ID, or 0 when the file is not in the Media Library.
		 * @param array $atts          Resolved attributes.
		 */
		$image_id = absint( apply_filters( 'flipset/poster_image_id', $image_id, $attachment_id, $atts ) );
		$is_first = 0 === $this->posters_rendered;
		++$this->posters_rendered;

		$image = '';
		if ( $image_id ) {
			$image_attr = array(
				'class'    => 'flipset-poster-image',
				'decoding' => 'async',
				// Decorative: the title is printed next to it inside the same link.
				'alt'      => '',
			);
			if ( $is_first ) {
				// The first poster is likely the main thing on the page: fetch its cover early.
				$image_attr['fetchpriority'] = 'high';
				$image_attr['loading']       = false;
			} else {
				$image_attr['loading'] = 'lazy';
			}
			if ( $first_image && $image_id === $first_image ) {
				$image_attr['class'] .= ' is-picture'; // Sized like a PDF's generated cover.
			}
			$image = wp_get_attachment_image( $image_id, 'large', false, $image_attr );
		}
		if ( ! $image ) {
			$image = '<span class="flipset-poster-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" /><polyline points="14 2 14 8 20 8" /><line x1="8" y1="13" x2="16" y2="13" /><line x1="8" y1="17" x2="12" y2="17" /></svg></span>';
		}

		return array(
			'image' => $image,
			'title' => $title,
		);
	}

	/**
	 * Poster for poster mode: the PDF's cover (custom cover or generated first page, when the
	 * file is in the Media Library), its title and an Open control. It is a plain link to the
	 * PDF, so it still opens the document when JavaScript is off; flipset-poster.js turns it
	 * into an in-place Open button.
	 *
	 * @param string $file_src PDF URL as printed in the viewer.
	 * @param string $title    Title attribute, may be empty.
	 * @param array  $atts     Resolved attributes.
	 * @return string HTML.
	 */
	private function render_poster( $file_src, $title, $atts ) {
		$cover = $this->poster_cover( $file_src, $title, $atts );
		$image = $cover['image'];
		$title = $cover['title'];

		return sprintf(
			// The link is named by what it shows (title, then Open document), so speech matches the screen.
			'<div class="flipset-poster"><a class="flipset-poster-open" href="%1$s"><span class="flipset-poster-cover">%2$s</span><span class="flipset-poster-title">%3$s</span><span class="flipset-poster-btn">%4$s</span></a></div>',
			esc_url( $file_src ),
			$image,
			esc_html( $title ),
			esc_html__( 'Open document', 'flipset' )
		);
	}

	/**
	 * Chrome for the free PDF viewer. An add-on's toolbar is
	 * printed into the same .flipset-chrome row via flipset/before_viewer.
	 *
	 * @param string $instance_id Viewer element id.
	 * @param array  $atts        Resolved attributes.
	 * @param array  $settings    Plugin settings.
	 * @return string
	 */
	private function render_toolbar( $instance_id, $atts, $settings ) {
		$file_url = isset( $atts['file'] ) ? (string) $atts['file'] : '';

		$hide_list = array_filter( array_map( 'trim', explode( ',', strtolower( (string) ( $atts['hide'] ?? '' ) ) ) ) );

		$show_nav    = ! in_array( 'nav', $hide_list, true );
		$show_zoom   = ! in_array( 'zoom', $hide_list, true );
		$show_fit    = ! in_array( 'fit', $hide_list, true );
		$show_rotate = ! in_array( 'rotate', $hide_list, true );
		$show_view   = ! in_array( 'view', $hide_list, true );
		$show_pan    = ! in_array( 'pan', $hide_list, true );
		$show_text   = ! in_array( 'textview', $hide_list, true );
		$show_auto   = ! in_array( 'autoflip', $hide_list, true ) && self::autoflip_seconds( $atts ) > 0;

		$download   = ! in_array( 'download', $hide_list, true ) && $this->att_flag(
			$atts['download'] ?? '',
			! isset( $settings['allow_download'] ) || ! empty( $settings['allow_download'] )
		);
		$print      = ! in_array( 'print', $hide_list, true ) && $this->att_flag(
			$atts['print'] ?? '',
			! isset( $settings['allow_print'] ) || ! empty( $settings['allow_print'] )
		);
		$search     = ! in_array( 'search', $hide_list, true ) && $this->att_flag(
			$atts['search'] ?? '',
			! isset( $settings['allow_search'] ) || ! empty( $settings['allow_search'] )
		);
		$theme_btn  = ! in_array( 'theme', $hide_list, true ) && $this->att_flag(
			$atts['theme_btn'] ?? '',
			! isset( $settings['allow_theme'] ) || ! empty( $settings['allow_theme'] )
		);
		$share      = ! in_array( 'share', $hide_list, true ) && $this->att_flag(
			$atts['share'] ?? '',
			! isset( $settings['allow_share'] ) || ! empty( $settings['allow_share'] )
		);
		$shortcuts  = ! in_array( 'shortcuts', $hide_list, true ) && $this->att_flag(
			$atts['shortcuts'] ?? '',
			! isset( $settings['allow_shortcuts'] ) || ! empty( $settings['allow_shortcuts'] )
		);
		$present    = ! in_array( 'presentation', $hide_list, true ) && $this->att_flag(
			$atts['presentation'] ?? '',
			! isset( $settings['allow_presentation'] ) || ! empty( $settings['allow_presentation'] )
		);
		$fullscreen = ! in_array( 'fullscreen', $hide_list, true ) && $this->att_flag(
			$atts['fullscreen'] ?? '',
			! isset( $settings['allow_fullscreen'] ) || ! empty( $settings['allow_fullscreen'] )
		);

		$download_url = apply_filters( 'flipset/download_url', $file_url, $atts );
		ob_start();
		?>
		<div class="flipset-toolbar" role="toolbar" data-target="<?php echo esc_attr( $instance_id ); ?>" aria-controls="<?php echo esc_attr( $instance_id ); ?>" aria-label="<?php esc_attr_e( 'PDF viewer', 'flipset' ); ?>">
			<div class="flipset-tool-group flipset-panel-group" hidden>
				<button type="button" class="flipset-btn flipset-toc" hidden aria-expanded="false" title="<?php esc_attr_e( 'Table of contents', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Table of contents', 'flipset' ); ?>">
					<?php $this->the_icon( 'toc' ); ?>
				</button>
				<button type="button" class="flipset-btn flipset-thumbs" hidden aria-expanded="false" title="<?php esc_attr_e( 'Page thumbnails', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Page thumbnails', 'flipset' ); ?>">
					<?php $this->the_icon( 'thumbs' ); ?>
				</button>
			</div>
			<?php if ( $show_nav ) : ?>
			<div class="flipset-tool-group flipset-nav-group">
				<button type="button" class="flipset-btn flipset-prev" title="<?php esc_attr_e( 'Previous page (←)', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Previous page', 'flipset' ); ?>">
					<?php $this->the_icon( 'prev' ); ?>
				</button>
				<span class="flipset-page-indicator">
					<input type="number" class="flipset-page-input" min="1" value="1" aria-label="<?php esc_attr_e( 'Page', 'flipset' ); ?>" />
					<span class="flipset-page-slash" aria-hidden="true">/</span>
					<span class="flipset-page-count">1</span>
				</span>
				<button type="button" class="flipset-btn flipset-next" title="<?php esc_attr_e( 'Next page (→)', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Next page', 'flipset' ); ?>">
					<?php $this->the_icon( 'next' ); ?>
				</button>
			</div>
			<?php endif; ?>
			<div class="flipset-tool-group flipset-zoom-group">
				<?php if ( $show_zoom ) : ?>
				<button type="button" class="flipset-btn flipset-zoom-out" title="<?php esc_attr_e( 'Zoom out (-)', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Zoom out', 'flipset' ); ?>">
					<?php $this->the_icon( 'minus' ); ?>
				</button>
				<span class="flipset-zoom-label" aria-live="polite">100%</span>
				<button type="button" class="flipset-btn flipset-zoom-in" title="<?php esc_attr_e( 'Zoom in (+)', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Zoom in', 'flipset' ); ?>">
					<?php $this->the_icon( 'plus' ); ?>
				</button>
				<?php endif; ?>
				<?php if ( $show_fit ) : ?>
				<button type="button" class="flipset-btn flipset-fit" title="<?php esc_attr_e( 'Fit page (0)', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Fit page', 'flipset' ); ?>">
					<?php $this->the_icon( 'fit' ); ?>
				</button>
				<?php endif; ?>
			</div>
			<?php if ( $search ) : ?>
			<div class="flipset-tool-group flipset-find-group">
				<span class="flipset-find">
					<?php $this->the_icon( 'search' ); ?>
					<input type="search" class="flipset-find-input" placeholder="<?php esc_attr_e( 'Find', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Find in document', 'flipset' ); ?>" />
				</span>
				<span class="flipset-find-status" hidden aria-live="polite"></span>
				<button type="button" class="flipset-btn flipset-find-prev" title="<?php esc_attr_e( 'Previous match', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Previous match', 'flipset' ); ?>">
					<?php $this->the_icon( 'up' ); ?>
				</button>
				<button type="button" class="flipset-btn flipset-find-next" title="<?php esc_attr_e( 'Next match', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Next match', 'flipset' ); ?>">
					<?php $this->the_icon( 'down' ); ?>
				</button>
			</div>
			<?php endif; ?>
			<div class="flipset-tool-group flipset-tool-group-end">
				<?php if ( $download ) : ?>
				<a class="flipset-btn flipset-download" href="<?php echo esc_url( $download_url ); ?>" download title="<?php esc_attr_e( 'Download', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Download', 'flipset' ); ?>">
					<?php $this->the_icon( 'download' ); ?>
				</a>
				<?php endif; ?>
				<?php if ( $fullscreen ) : ?>
				<button type="button" class="flipset-btn flipset-fs" title="<?php esc_attr_e( 'Full screen (F)', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'Full screen', 'flipset' ); ?>">
					<?php $this->the_icon( 'fs' ); ?>
				</button>
				<?php endif; ?>
				<div class="flipset-more-wrap">
					<button type="button" class="flipset-btn flipset-more" aria-expanded="false" aria-haspopup="true" title="<?php esc_attr_e( 'More tools', 'flipset' ); ?>" aria-label="<?php esc_attr_e( 'More tools', 'flipset' ); ?>">
						<?php $this->the_icon( 'more' ); ?>
					</button>
					<div class="flipset-more-menu" hidden role="menu">
						<?php if ( $show_rotate ) : ?>
						<button type="button" class="flipset-more-item flipset-rotate" role="menuitem">
							<?php $this->the_icon( 'rotate' ); ?>
							<span><?php esc_html_e( 'Rotate', 'flipset' ); ?></span>
						</button>
						<?php endif; ?>
						<?php if ( $show_view ) : ?>
						<button type="button" class="flipset-more-item flipset-view" role="menuitem">
							<?php $this->the_icon( 'view' ); ?>
							<span><?php esc_html_e( 'View Mode', 'flipset' ); ?></span>
						</button>
						<?php endif; ?>
						<?php if ( $show_text ) : ?>
						<button type="button" class="flipset-more-item flipset-textview" role="menuitemcheckbox" aria-checked="false" aria-keyshortcuts="T">
							<?php $this->the_icon( 'textview' ); ?>
							<span><?php esc_html_e( 'Text View', 'flipset' ); ?></span>
						</button>
						<?php endif; ?>
						<?php if ( $show_pan ) : ?>
						<button type="button" class="flipset-more-item flipset-pan" role="menuitemcheckbox" aria-checked="false">
							<?php $this->the_icon( 'pan' ); ?>
							<span><?php esc_html_e( 'Hand Tool', 'flipset' ); ?></span>
						</button>
						<?php endif; ?>
						<?php if ( $theme_btn ) : ?>
						<button type="button" class="flipset-more-item flipset-theme-toggle" role="menuitem">
							<?php $this->the_icon( 'theme' ); ?>
							<span><?php esc_html_e( 'Switch Theme', 'flipset' ); ?></span>
						</button>
						<?php endif; ?>
						<?php if ( $share ) : ?>
						<button type="button" class="flipset-more-item flipset-share-btn" role="menuitem" aria-expanded="false">
							<?php $this->the_icon( 'share' ); ?>
							<span><?php esc_html_e( 'Share Document', 'flipset' ); ?></span>
						</button>
						<?php endif; ?>
						<?php if ( $shortcuts ) : ?>
						<button type="button" class="flipset-more-item flipset-shortcuts-btn" role="menuitem" aria-haspopup="dialog" aria-keyshortcuts="?">
							<?php $this->the_icon( 'shortcuts' ); ?>
							<span><?php esc_html_e( 'Shortcuts Guide', 'flipset' ); ?></span>
						</button>
						<?php endif; ?>
						<?php if ( $print ) : ?>
						<button type="button" class="flipset-more-item flipset-print" role="menuitem">
							<?php $this->the_icon( 'print' ); ?>
							<span><?php esc_html_e( 'Print Document', 'flipset' ); ?></span>
						</button>
						<?php endif; ?>
						<?php if ( $show_auto ) : ?>
						<button type="button" class="flipset-more-item flipset-autoflip" role="menuitemcheckbox" aria-checked="false" aria-keyshortcuts="S">
							<?php $this->the_icon( 'autoflip' ); ?>
							<span><?php esc_html_e( 'Auto-flip slideshow', 'flipset' ); ?></span>
						</button>
						<?php endif; ?>
						<?php if ( $present ) : ?>
						<button type="button" class="flipset-more-item flipset-present" role="menuitemcheckbox" aria-checked="false">
							<?php $this->the_icon( 'present' ); ?>
							<span><?php esc_html_e( 'Presentation Mode', 'flipset' ); ?></span>
						</button>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<span class="flipset-sr-only flipset-page-live" aria-live="polite"></span>
			<span class="flipset-sr-only"><?php esc_html_e( 'Keyboard: arrows or Page Up and Page Down change page, plus and minus zoom, R rotates, Home and End jump to first or last page, Ctrl or Command F finds text, D toggles reading theme, T shows the page as text, ? opens shortcuts guide.', 'flipset' ); ?></span>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * The rows of the keyboard shortcuts panel, in groups.
	 *
	 * Each row is a label and a list of alternatives; an alternative is the keys pressed together or in
	 * turn, shown one <kbd> per key. Keep this in step with the keydown handler in flipset-viewer.js and
	 * with the table in the readme.
	 *
	 * @return array<int, array{title: string, rows: array<int, array{0: string, 1: array<int, string[]>}>}>
	 */
	public static function shortcut_groups() {
		return array(
			array(
				'title' => __( 'Turn pages', 'flipset' ),
				'rows'  => array(
					array( __( 'Next page', 'flipset' ), array( array( '→' ), array( '↓' ), array( 'J' ), array( 'Page Down' ) ) ),
					array( __( 'Previous page', 'flipset' ), array( array( '←' ), array( '↑' ), array( 'K' ), array( 'Page Up' ) ) ),
					array( __( 'First / last page', 'flipset' ), array( array( 'Home', 'End' ) ) ),
					array( __( 'Next / previous in presentation', 'flipset' ), array( array( 'Space' ), array( 'Shift', 'Space' ) ) ),
				),
			),
			array(
				'title' => __( 'View', 'flipset' ),
				'rows'  => array(
					array( __( 'Zoom in / out', 'flipset' ), array( array( '+', '-' ) ) ),
					array( __( 'Fit page / fit width', 'flipset' ), array( array( '0' ) ) ),
					array( __( 'Rotate', 'flipset' ), array( array( 'R' ) ) ),
					array( __( 'Reading theme (light, dark, sepia, high contrast)', 'flipset' ), array( array( 'D' ) ) ),
					array( __( 'Full screen', 'flipset' ), array( array( 'F' ) ) ),
					array( __( 'Presentation mode', 'flipset' ), array( array( 'P' ) ) ),
				),
			),
			array(
				'title' => __( 'Tools', 'flipset' ),
				'rows'  => array(
					array( __( 'Find in document', 'flipset' ), array( array( '/' ), array( 'Ctrl', 'F' ) ) ),
					array( __( 'Back after following a link in the PDF', 'flipset' ), array( array( 'Alt', '←' ) ) ),
					array( __( 'Text view (the page as text that wraps)', 'flipset' ), array( array( 'T' ) ) ),
					array( __( 'Hand (drag to pan)', 'flipset' ), array( array( 'H' ) ) ),
					array( __( 'Play or pause the auto-flip slideshow', 'flipset' ), array( array( 'S' ) ) ),
					array( __( 'This guide', 'flipset' ), array( array( '?' ) ) ),
					array( __( 'Close a panel or clear the search', 'flipset' ), array( array( 'Esc' ) ) ),
				),
			),
		);
	}

	/**
	 * Modals for keyboard shortcuts and sharing.
	 *
	 * @return string
	 */
	private function render_modals() {
		static $count = 0;
		++$count;
		$shortcuts_title_id = 'flipset-shortcuts-title-' . $count;
		ob_start();
		?>
		<div class="flipset-modal flipset-shortcuts-modal" hidden role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $shortcuts_title_id ); ?>">
			<div class="flipset-modal-backdrop"></div>
			<div class="flipset-modal-card">
				<div class="flipset-modal-header">
					<h3 class="flipset-modal-title" id="<?php echo esc_attr( $shortcuts_title_id ); ?>"><?php esc_html_e( 'Keyboard Shortcuts', 'flipset' ); ?></h3>
					<button type="button" class="flipset-modal-close" aria-label="<?php esc_attr_e( 'Close', 'flipset' ); ?>">
						<?php $this->the_icon( 'close' ); ?>
					</button>
				</div>
				<div class="flipset-modal-body" tabindex="0" role="group" aria-labelledby="<?php echo esc_attr( $shortcuts_title_id ); ?>">
					<?php foreach ( self::shortcut_groups() as $group ) : ?>
					<h4 class="flipset-shortcuts-heading"><?php echo esc_html( $group['title'] ); ?></h4>
					<div class="flipset-shortcuts-grid">
						<?php foreach ( $group['rows'] as $row ) : ?>
						<div class="flipset-shortcut-row">
							<span class="flipset-shortcut-desc"><?php echo esc_html( $row[0] ); ?></span>
							<span class="flipset-shortcut-keys">
								<?php foreach ( $row[1] as $i => $alt ) : ?>
									<?php
									if ( $i ) {
										echo '<span class="flipset-shortcut-or">/</span>';
									}
									foreach ( $alt as $key ) {
										echo '<kbd>' . esc_html( $key ) . '</kbd>';
									}
									?>
								<?php endforeach; ?>
							</span>
						</div>
						<?php endforeach; ?>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<div class="flipset-modal flipset-share-modal" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Share document', 'flipset' ); ?>">
			<div class="flipset-modal-backdrop"></div>
			<div class="flipset-modal-card">
				<div class="flipset-modal-header">
					<h3 class="flipset-modal-title"><?php esc_html_e( 'Share Document', 'flipset' ); ?></h3>
					<button type="button" class="flipset-modal-close" aria-label="<?php esc_attr_e( 'Close', 'flipset' ); ?>">
						<?php $this->the_icon( 'close' ); ?>
					</button>
				</div>
				<div class="flipset-modal-body">
					<div class="flipset-share-link-group">
						<input type="text" class="flipset-share-input" readonly value="" />
						<button type="button" class="flipset-btn flipset-share-copy">
							<span class="flipset-share-copy-text" aria-live="polite"><?php esc_html_e( 'Copy', 'flipset' ); ?></span>
						</button>
					</div>
					<label class="flipset-share-page-option">
						<input type="checkbox" class="flipset-share-page-check" checked /> <?php esc_html_e( 'Link to current page (page ', 'flipset' ); ?><span class="flipset-share-curr-page">1</span>)
					</label>
					<div class="flipset-share-buttons">
						<a href="#" class="flipset-share-item flipset-share-x" target="_blank" rel="noopener noreferrer">X (Twitter)</a>
						<a href="#" class="flipset-share-item flipset-share-fb" target="_blank" rel="noopener noreferrer">Facebook</a>
						<a href="#" class="flipset-share-item flipset-share-linkedin" target="_blank" rel="noopener noreferrer">LinkedIn</a>
						<a href="#" class="flipset-share-item flipset-share-wa" target="_blank" rel="noopener noreferrer">WhatsApp</a>
						<a href="#" class="flipset-share-item flipset-share-email" target="_blank" rel="noopener noreferrer">Email</a>
					</div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Clean a PDF address: http, https or site-relative only.
	 *
	 * Rejects every other scheme (javascript:, data:, file:, ftp: and so on), so
	 * a crafted shortcode, block, saved embed or filter value cannot put one into
	 * the page.
	 *
	 * @param mixed $url Raw address.
	 * @return string Clean address, or an empty string when it is not allowed.
	 */
	public static function sanitize_file_url( $url ) {
		if ( ! is_string( $url ) ) {
			return '';
		}
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}
		// A scheme is a leading "letters:" token. Anything but http(s) is refused.
		if ( preg_match( '#^[a-z][a-z0-9+.\-]*:#i', $url ) && ! preg_match( '#^https?://#i', $url ) ) {
			return '';
		}
		return esc_url_raw( $url, array( 'http', 'https' ) );
	}

	/**
	 * On an HTTPS page, load a PDF from this site over HTTPS too.
	 *
	 * A shortcode, block or saved embed can still hold an http:// address for this site
	 * (written before the site moved to HTTPS, or while its address setting says http).
	 * The browser treats http and https as different origins, so PDF.js could not fetch
	 * the file and the viewer showed a cross-origin error. Only this site's own host is
	 * changed, and only from http to https; other hosts and relative paths are left as
	 * they are.
	 *
	 * @param string $url PDF URL.
	 * @return string
	 */
	public static function match_page_scheme( $url ) {
		$url = (string) $url;
		if ( '' === $url || ! is_ssl() || 0 !== stripos( $url, 'http://' ) ) {
			return $url;
		}
		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) || ! empty( $parts['port'] ) ) {
			return $url;
		}
		$host = strtolower( $parts['host'] );
		foreach ( array( home_url(), site_url() ) as $site ) {
			$site_parts = wp_parse_url( $site );
			if ( ! empty( $site_parts['host'] ) && strtolower( $site_parts['host'] ) === $host && empty( $site_parts['port'] ) ) {
				return 'https://' . substr( $url, strlen( 'http://' ) );
			}
		}
		return $url;
	}

	/**
	 * Validate a CSS length used for the viewer width or height.
	 *
	 * @param mixed  $value   Raw value.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	public static function sanitize_dimension( $value, $fallback ) {
		$value = trim( sanitize_text_field( (string) $value ) );
		if ( preg_match( '/^(0|\d+(\.\d+)?(px|%|em|rem|vh|vw|svh|dvh|lvh))$/', $value ) ) {
			return $value;
		}
		return (string) $fallback;
	}

	/**
	 * An aspect ratio such as "16:9" or "3/4", as CSS writes it, or "auto" to fit the shape of
	 * the book once the PDF is open. Anything else, and ratios more extreme than 5 to 1 either
	 * way, give an empty string.
	 *
	 * @param mixed $value Raw value.
	 * @return string For example "16 / 9", or "auto".
	 */
	public static function sanitize_ratio( $value ) {
		if ( 'auto' === strtolower( trim( (string) $value ) ) ) {
			return 'auto';
		}
		if ( ! preg_match( '#^\s*(\d{1,5}(?:\.\d{1,4})?)\s*[:/]\s*(\d{1,5}(?:\.\d{1,4})?)\s*$#', (string) $value, $m ) ) {
			return '';
		}
		$width  = (float) $m[1];
		$height = (float) $m[2];
		if ( $width <= 0 || $height <= 0 || $width / $height > 5 || $height / $width > 5 ) {
			return '';
		}
		return $m[1] . ' / ' . $m[2];
	}

	/**
	 * Page alignment: 'wide', 'full' or an empty string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_align( $value ) {
		$value = strtolower( trim( (string) $value ) );
		return in_array( $value, array( 'wide', 'full' ), true ) ? $value : '';
	}

	/**
	 * The inline style that sizes the viewer. A ratio takes the place of the height; "auto" keeps the height until the script has measured the PDF.
	 *
	 * @param array $atts Attributes with sanitized height, ratio and max_height.
	 * @return string
	 */
	public static function shell_style( $atts ) {
		$ratio = (string) ( $atts['ratio'] ?? '' );
		$style = ( '' !== $ratio && 'auto' !== $ratio ) ? 'aspect-ratio:' . $ratio . ';height:auto;' : 'height:' . ( $atts['height'] ?? '600px' ) . ';';
		if ( '' !== (string) ( $atts['max_height'] ?? '' ) ) {
			$style .= 'max-height:' . $atts['max_height'] . ';';
		}
		return $style;
	}

	/**
	 * Shell classes that go with the sizing attributes.
	 *
	 * @param array $atts Attributes with a sanitized ratio.
	 * @return string Empty, or classes with a leading space.
	 */
	public static function size_classes( $atts ) {
		$ratio = (string) ( $atts['ratio'] ?? '' );
		if ( 'auto' === $ratio ) {
			return ' is-fit-book'; // The script sizes the viewer to the first page.
		}
		return '' !== $ratio ? ' has-ratio' : '';
	}

	/**
	 * Let the inline styles of a viewer and the library grid through wp_kses(): aspect-ratio
	 * needs this before WordPress 6.2, custom properties before 6.1.
	 *
	 * @param string[] $properties Allowed CSS properties.
	 * @return string[]
	 */
	public static function allow_shell_css( $properties ) {
		$ours = array( 'aspect-ratio', '--flipset-accent', '--flipset-accent-hover', '--flipset-accent-contrast', '--flipset-accent-light', '--flipset-cols' );
		return array_values( array_unique( array_merge( $properties, $ours ) ) );
	}

	/**
	 * Keep only known control names in a comma separated "hide" list.
	 *
	 * @param mixed $value Raw list.
	 * @return string
	 */
	public static function sanitize_hide_list( $value ) {
		$known = array( 'nav', 'zoom', 'fit', 'rotate', 'view', 'textview', 'pan', 'download', 'print', 'search', 'theme', 'share', 'shortcuts', 'presentation', 'fullscreen', 'autoflip' );

		/**
		 * Filter: flipset/hide_tokens
		 *
		 * Control names accepted by the "hide" attribute. Add-ons that print
		 * extra controls add their own names here.
		 *
		 * @param string[] $known Allowed names.
		 */
		$filtered = apply_filters( 'flipset/hide_tokens', $known );
		$known    = is_array( $filtered ) ? array_map( 'strval', $filtered ) : $known;

		$tokens = array_map( 'trim', explode( ',', strtolower( sanitize_text_field( (string) $value ) ) ) );
		$tokens = array_values( array_unique( array_intersect( $tokens, $known ) ) );
		return implode( ',', $tokens );
	}

	/**
	 * Normalise a stored on/off shortcode attribute to true, false or empty (inherit).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_flag( $value ) {
		$v = strtolower( trim( (string) $value ) );
		if ( in_array( $v, array( '1', 'true', 'yes', 'on' ), true ) ) {
			return 'true';
		}
		if ( in_array( $v, array( '0', 'false', 'no', 'off' ), true ) ) {
			return 'false';
		}
		return '';
	}

	/**
	 * Tags and attributes the viewer and library markup needs, for wp_kses().
	 * Everything else is stripped, so output built from settings, post titles
	 * or filters can never carry script, iframes or event handlers.
	 *
	 * @return array<string,array<string,bool>>
	 */
	public static function allowed_html() {
		$g = array(
			'class'             => true,
			'id'                => true,
			'hidden'            => true,
			'role'              => true,
			'tabindex'          => true,
			'title'             => true,
			'style'             => true,
			'lang'              => true,
			'dir'               => true,
			'data-*'            => true,
			'aria-label'        => true,
			'aria-labelledby'   => true,
			'aria-describedby'  => true,
			'aria-hidden'       => true,
			'aria-live'         => true,
			'aria-busy'         => true,
			'aria-expanded'     => true,
			'aria-pressed'      => true,
			'aria-checked'      => true,
			'aria-controls'     => true,
			'aria-haspopup'     => true,
			'aria-keyshortcuts' => true,
			'aria-current'      => true,
			'aria-modal'        => true,
			'aria-valuemin'     => true,
			'aria-valuemax'     => true,
			'aria-valuenow'     => true,
		);

		$tags = array(
			'div'      => array(),
			'span'     => array(),
			'p'        => array(),
			'nav'      => array(),
			'ul'       => array(),
			'li'       => array(),
			'h2'       => array(),
			'h3'       => array(),
			'h4'       => array(),
			'strong'   => array(),
			'mark'     => array(),
			'kbd'      => array(),
			'noscript' => array(),
			'figure'   => array(),
			'a'        => array(
				'href'     => true,
				'target'   => true,
				'rel'      => true,
				'download' => true,
			),
			'button'   => array(
				'type'     => true,
				'disabled' => true,
				'name'     => true,
				'value'    => true,
			),
			'form'     => array(
				'method' => true,
				'action' => true,
			),
			'label'    => array(
				'for' => true,
			),
			'select'   => array(
				'name'     => true,
				'disabled' => true,
			),
			'option'   => array(
				'value'    => true,
				'selected' => true,
				'disabled' => true,
			),
			'input'    => array(
				'type'         => true,
				'name'         => true,
				'value'        => true,
				'placeholder'  => true,
				'min'          => true,
				'max'          => true,
				'checked'      => true,
				'readonly'     => true,
				'disabled'     => true,
				'autocomplete' => true,
			),
			'img'      => array(
				'src'           => true,
				'srcset'        => true,
				'sizes'         => true,
				'alt'           => true,
				'width'         => true,
				'height'        => true,
				'loading'       => true,
				'decoding'      => true,
				'fetchpriority' => true,
			),
		);

		$allowed = array();
		foreach ( $tags as $tag => $attrs ) {
			$allowed[ $tag ] = array_merge( $g, $attrs );
		}

		$allowed = array_merge( $allowed, self::svg_allowed_html() );

		/**
		 * Filter: flipset/allowed_html
		 *
		 * Add-ons that print extra markup inside the viewer or library output
		 * (through flipset/before_viewer or flipset/viewer_html) extend this list.
		 *
		 * @param array $allowed Tag => attributes map used with wp_kses().
		 */
		$filtered = apply_filters( 'flipset/allowed_html', $allowed );
		return is_array( $filtered ) ? $filtered : $allowed;
	}

	/**
	 * Tags and attributes of the static line icons (inline SVG).
	 *
	 * @return array<string,array<string,bool>>
	 */
	public static function svg_allowed_html() {
		$paint = array(
			'class'           => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
		);

		return array(
			'svg'      => array_merge(
				$paint,
				array(
					'xmlns'     => true,
					'width'     => true,
					'height'    => true,
					'viewbox'   => true,
					'focusable' => true,
				)
			),
			'path'     => array_merge( $paint, array( 'd' => true ) ),
			'polyline' => array_merge( $paint, array( 'points' => true ) ),
			'line'     => array_merge(
				$paint,
				array(
					'x1' => true,
					'y1' => true,
					'x2' => true,
					'y2' => true,
				)
			),
			'circle'   => array_merge(
				$paint,
				array(
					'cx' => true,
					'cy' => true,
					'r'  => true,
				)
			),
			'rect'     => array_merge(
				$paint,
				array(
					'x'      => true,
					'y'      => true,
					'width'  => true,
					'height' => true,
					'rx'     => true,
					'ry'     => true,
				)
			),
		);
	}

	/**
	 * Print one toolbar icon, escaped at output.
	 *
	 * @param string $name Icon key.
	 */
	private function the_icon( $name ) {
		echo wp_kses( $this->toolbar_icon( $name ), self::svg_allowed_html() );
	}

	/**
	 * Toolbar glyph markup for admin screens that show the same icons.
	 *
	 * @param string $name Icon key.
	 * @return string SVG markup.
	 */
	public function get_toolbar_icon( $name ) {
		return $this->toolbar_icon( $name );
	}

	/**
	 * Inline 16px stroke icons for the viewer chrome.
	 *
	 * @param string $name Icon key.
	 * @return string
	 */
	private function toolbar_icon( $name ) {
		$paths = array(
			'prev'      => '<polyline points="15 18 9 12 15 6" />',
			'next'      => '<polyline points="9 18 15 12 9 6" />',
			'minus'     => '<line x1="5" y1="12" x2="19" y2="12" />',
			'plus'      => '<line x1="12" y1="5" x2="12" y2="19" /><line x1="5" y1="12" x2="19" y2="12" />',
			'fit'       => '<path d="M8 3H5a2 2 0 0 0-2 2v3" /><path d="M16 3h3a2 2 0 0 1 2 2v3" /><path d="M8 21H5a2 2 0 0 1-2-2v-3" /><path d="M16 21h3a2 2 0 0 0 2-2v-3" />',
			'rotate'    => '<polyline points="23 4 23 10 17 10" /><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10" />',
			'search'    => '<circle cx="11" cy="11" r="7" /><line x1="21" y1="21" x2="16.65" y2="16.65" />',
			'up'        => '<polyline points="18 15 12 9 6 15" />',
			'down'      => '<polyline points="6 9 12 15 18 9" />',
			'download'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" y1="15" x2="12" y2="3" />',
			'print'     => '<polyline points="6 9 6 2 18 2 18 9" /><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><rect x="6" y="14" width="12" height="8" />',
			'fs'        => '<polyline points="15 3 21 3 21 9" /><polyline points="9 21 3 21 3 15" /><line x1="21" y1="3" x2="14" y2="10" /><line x1="3" y1="21" x2="10" y2="14" />',
			'toc'       => '<line x1="8" y1="6" x2="21" y2="6" /><line x1="8" y1="12" x2="21" y2="12" /><line x1="8" y1="18" x2="21" y2="18" /><line x1="3" y1="6" x2="3.01" y2="6" /><line x1="3" y1="12" x2="3.01" y2="12" /><line x1="3" y1="18" x2="3.01" y2="18" />',
			'thumbs'    => '<rect x="3" y="3" width="7" height="7" /><rect x="14" y="3" width="7" height="7" /><rect x="3" y="14" width="7" height="7" /><rect x="14" y="14" width="7" height="7" />',
			'view'      => '<rect x="3" y="3" width="7" height="18" /><rect x="14" y="3" width="7" height="18" />',
			'textview'  => '<line x1="21" y1="6" x2="3" y2="6" /><line x1="15" y1="12" x2="3" y2="12" /><line x1="17" y1="18" x2="3" y2="18" />',
			'pan'       => '<path d="M18 11V6a2 2 0 0 0-4 0v5" /><path d="M14 10V4a2 2 0 0 0-4 0v8" /><path d="M10 11V6a2 2 0 0 0-4 0v7" /><path d="M6 13v3a6 6 0 0 0 6 6h2a6 6 0 0 0 6-6v-5a2 2 0 0 0-4 0" />',
			'more'      => '<circle cx="12" cy="5" r="1.5" /><circle cx="12" cy="12" r="1.5" /><circle cx="12" cy="19" r="1.5" />',
			'present'   => '<rect x="2" y="3" width="20" height="14" rx="2" /><line x1="8" y1="21" x2="16" y2="21" /><line x1="12" y1="17" x2="12" y2="21" />',
			'autoflip'  => '<polygon points="6 4 20 12 6 20 6 4" />',
			'theme'     => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />',
			'share'     => '<circle cx="18" cy="5" r="3" /><circle cx="6" cy="12" r="3" /><circle cx="18" cy="19" r="3" /><line x1="8.59" y1="13.51" x2="15.42" y2="17.49" /><line x1="15.41" y1="6.51" x2="8.59" y2="10.49" />',
			'shortcuts' => '<circle cx="12" cy="12" r="10" /><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" /><line x1="12" y1="17" x2="12.01" y2="17" />',
			'close'     => '<line x1="18" y1="6" x2="6" y2="18" /><line x1="6" y1="6" x2="18" y2="18" />',
			'copy'      => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2" /><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />',
			'check'     => '<polyline points="20 6 9 17 4 12" />',
		);
		$body  = $paths[ $name ] ?? '';
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
	}

	/**
	 * Strings shared by the front-end viewer and the settings live preview.
	 *
	 * @return array
	 */
	public static function viewer_i18n() {
		return array(
			'loading'          => __( 'Loading document…', 'flipset' ),
			/* translators: %s: percent loaded. */
			'loadingPct'       => __( 'Loading %s…', 'flipset' ),
			/* translators: 1: amount downloaded, 2: file size, for example "1.2 MB of 3.4 MB". */
			'loadedOf'         => _x( '%1$s of %2$s', 'download progress', 'flipset' ),
			'slow'             => __( 'Still loading… this file is large or the connection is slow.', 'flipset' ),
			'error'            => __( 'This document could not be loaded.', 'flipset' ),
			/* translators: 1: current page number, 2: total pages. */
			'pageStatus'       => __( 'Page %1$s of %2$s', 'flipset' ),
			'pageSlider'       => __( 'Go to page', 'flipset' ),
			/* translators: %s: page number or label. */
			'goToPage'         => __( 'Go to page %s', 'flipset' ),
			/* translators: %s: page number or label. */
			'backToPage'       => __( 'Back to page %s', 'flipset' ),
			'newTab'           => __( '(opens in a new tab)', 'flipset' ),
			'passwordPrompt'   => __( 'This document is password-protected.', 'flipset' ),
			'passwordWrong'    => __( 'Incorrect password.', 'flipset' ),
			'passwordUnlock'   => __( 'Unlock', 'flipset' ),
			'passwordLabel'    => __( 'Password', 'flipset' ),
			'toc'              => __( 'Table of contents', 'flipset' ),
			'thumbs'           => __( 'Page thumbnails', 'flipset' ),
			'outlineNav'       => __( 'Document outline', 'flipset' ),
			'thumbsNav'        => __( 'Page thumbnails', 'flipset' ),
			'closePanel'       => __( 'Close panel', 'flipset' ),
			'fitPage'          => __( 'Fit page', 'flipset' ),
			'fitWidth'         => __( 'Fit width', 'flipset' ),
			/* translators: 1: current match, 2: total matches. */
			'findStatus'       => __( '%1$s of %2$s', 'flipset' ),
			'findNone'         => __( 'No matches', 'flipset' ),
			'viewPage'         => __( 'Single page', 'flipset' ),
			'viewScroll'       => __( 'Continuous scroll', 'flipset' ),
			'viewSpread'       => __( 'Two-page spread', 'flipset' ),
			'viewFlip'         => __( '3D FlipBook', 'flipset' ),
			'pan'              => __( 'Hand tool', 'flipset' ),
			'textViewRegion'   => __( 'Text view', 'flipset' ),
			/* translators: %s: page number or label. */
			'textViewPage'     => __( 'Page %s', 'flipset' ),
			/* translators: %s: the image's description, from the PDF. */
			'textViewImage'    => __( 'Image: %s', 'flipset' ),
			'textViewUntagged' => __( 'This PDF has no tags, so the text is shown in the order it is stored in the file.', 'flipset' ),
			'textViewEmpty'    => __( 'There is no text on this page. It may be a scanned image.', 'flipset' ),
			'textViewError'    => __( 'The text of this page could not be read.', 'flipset' ),
			'more'             => __( 'More tools', 'flipset' ),
			'present'          => __( 'Presentation', 'flipset' ),
			'autoflipOn'       => __( 'Slideshow playing', 'flipset' ),
			'autoflipPaused'   => __( 'Slideshow paused', 'flipset' ),
			'autoflipDone'     => __( 'Slideshow finished', 'flipset' ),
			'copied'           => __( 'Link copied!', 'flipset' ),
			'clickToLoad'      => __( 'Click to load document', 'flipset' ),
			'retry'            => __( 'Try again', 'flipset' ),
			'errNotFoundTitle' => __( 'This PDF was not found', 'flipset' ),
			'errNotFoundDesc'  => __( 'The file may have been moved or deleted. Try again, or let the site owner know.', 'flipset' ),
			'errDamagedTitle'  => __( 'This file is not a readable PDF', 'flipset' ),
			'errDamagedDesc'   => __( 'It may be damaged, or only part of it was uploaded.', 'flipset' ),
			'errDeniedTitle'   => __( 'You do not have access to this PDF', 'flipset' ),
			'errDeniedDesc'    => __( 'The server refused the request. You may need to sign in first.', 'flipset' ),
			'errServerTitle'   => __( 'The server had a problem', 'flipset' ),
			'errServerDesc'    => __( 'This is usually short-lived. Try again in a moment.', 'flipset' ),
			'errNetworkTitle'  => __( 'Could not reach the file', 'flipset' ),
			'errNetworkDesc'   => __( 'Check your connection and try again.', 'flipset' ),
			'errOtherDesc'     => __( 'Try again, or open the PDF directly.', 'flipset' ),
			'errBrowserTitle'  => __( 'This browser cannot show the PDF here', 'flipset' ),
			'errBrowserDesc'   => __( 'Open the PDF directly, or update your browser to read it on this page.', 'flipset' ),
			'errRenderTitle'   => __( 'This page could not be shown', 'flipset' ),
			'errRenderDesc'    => __( 'The page did not draw. Try again, or open the PDF directly.', 'flipset' ),
			'corsTitle'        => __( 'Unable to load document (Cross-Origin Restriction)', 'flipset' ),
			/* translators: %s: remote host name */
			'corsDesc'         => __( 'This PDF is hosted on an external domain (%s) which restricts cross-origin access (CORS).', 'flipset' ),
			'corsDownload'     => __( 'Open / Download PDF directly', 'flipset' ),
			'corsAdminHint'    => __( 'Site Admin: To enable direct embedding, configure Access-Control-Allow-Origin headers on the host server or upload the PDF to your WordPress Media Library.', 'flipset' ),
		);
	}

	/**
	 * Version of the bundled assets/vendor/pdfjs build (bin/update-pdfjs.js).
	 * Update it together with the vendor files.
	 */
	const PDFJS_VERSION = '6.5.438';

	/**
	 * Where the bundled PDF.js lives: a modern and a legacy build (each a main
	 * module and a worker), the image decoders and the colour profiles.
	 * Versioned addresses, so a PDF.js upgrade never meets a cached old file.
	 *
	 * @return array
	 */
	public static function pdfjs_config() {
		$base  = FLIPSET_URL . 'assets/vendor/pdfjs/';
		$ver   = rawurlencode( self::PDFJS_VERSION );
		$build = function ( $dir ) use ( $base, $ver ) {
			return array(
				'lib'      => $base . $dir . '/pdf.min.js?ver=' . $ver,
				'worker'   => $base . $dir . '/pdf.worker.min.js?ver=' . $ver,
				'renderer' => $base . $dir . '/pdf.renderer.min.js?ver=' . $ver,
			);
		};
		return array(
			'version'      => self::PDFJS_VERSION,
			'modern'       => $build( 'modern' ),
			'legacy'       => $build( 'legacy' ),
			'wasmUrl'      => $base . 'wasm/',
			'iccUrl'       => $base . 'iccs/',
			'workerRender' => self::worker_rendering(),
		);
	}

	/**
	 * Whether PDF pages are drawn in a background thread (a renderer worker with an
	 * OffscreenCanvas) where the browser supports it. Off by default: on screens with a
	 * device pixel ratio of 1 the PDF.js renderer worker leaves out thin letters such as
	 * "i" and "l" in small text. Browsers without the features it needs, and any case
	 * where the worker fails to start, draw on the main thread.
	 *
	 * @return bool
	 */
	public static function worker_rendering() {
		/**
		 * Filters whether PDF pages are drawn in a background thread.
		 *
		 * @param bool $enabled Default false.
		 */
		return (bool) apply_filters( 'flipset/worker_rendering', false );
	}

	/**
	 * Register the PDF.js loader once (handle "flipset-pdfjs"). PDF.js itself is an
	 * ES module that the loader imports when a viewer needs it, so registering or
	 * enqueueing this handle downloads only a small script. Safe to call from any
	 * enqueue path; later calls are no-ops.
	 */
	public static function register_pdfjs() {
		if ( wp_script_is( 'flipset-pdfjs', 'registered' ) ) {
			return;
		}
		wp_register_script(
			'flipset-pdfjs',
			Flipset::asset_url( 'assets/js/flipset-pdfjs-loader.js' ),
			array(),
			FLIPSET_VERSION,
			true
		);
		wp_add_inline_script( 'flipset-pdfjs', 'window.FlipsetPdfjs = ' . wp_json_encode( self::pdfjs_config(), JSON_UNESCAPED_SLASHES ) . ';', 'before' );
	}

	/**
	 * Enqueue the bundled PDF.js build + our thin wrapper script once per
	 * request.
	 */
	public function enqueue_assets() {
		if ( $this->assets_enqueued ) {
			return;
		}
		$this->assets_enqueued = true;

		wp_enqueue_style(
			'flipset-viewer',
			Flipset::asset_url( 'assets/css/flipset-viewer.css' ),
			array(),
			FLIPSET_VERSION
		);
		$this->add_theme_vars();

		self::register_pdfjs();
		wp_enqueue_script( 'flipset-pdfjs' );

		wp_enqueue_script(
			'flipset-viewer',
			Flipset::asset_url( 'assets/js/flipset-viewer.js' ),
			array( 'flipset-pdfjs' ),
			FLIPSET_VERSION,
			true
		);

		wp_localize_script(
			'flipset-viewer',
			'FlipsetConfig',
			array(
				'isPro'       => Flipset_Loader::is_pro_active(),
				'progressive' => self::progressive_loading() ? '1' : '0',
				'scrubber'    => self::page_scrubber() ? '1' : '0',
				'i18n'        => self::viewer_i18n(),
			)
		);
	}

	/**
	 * How a lightbox is opened: 'button', 'cover' (the first page as a picture) or 'link'; empty for an inline viewer.
	 *
	 * @param array $atts Resolved attributes.
	 * @return string
	 */
	public static function lightbox_kind( $atts = array() ) {
		$kind = strtolower( trim( (string) ( $atts['lightbox'] ?? '' ) ) );
		if ( 'thumbnail' === $kind ) {
			$kind = 'cover';
		}
		return in_array( $kind, array( 'button', 'cover', 'link' ), true ) ? $kind : '';
	}

	/**
	 * Put the viewer in a dialog and print the control that opens it.
	 *
	 * The dialog starts hidden and its viewer starts unbound; assets/js/flipset-poster.js opens it,
	 * loads the scripts on the first click and traps focus. Without JavaScript the control is a plain
	 * link to the PDF.
	 *
	 * @param string $container Viewer markup.
	 * @param string $kind      Control type from lightbox_kind().
	 * @param string $file_src  PDF address.
	 * @param string $title     Title from the shortcode.
	 * @param array  $atts      Resolved attributes.
	 * @return string
	 */
	private function wrap_lightbox( $container, $kind, $file_src, $title, $atts ) {
		static $count = 0;
		++$count;
		$dialog_id = 'flipset-lightbox-' . $count;
		$cover     = 'cover' === $kind ? $this->poster_cover( $file_src, $title, $atts ) : null;
		$name      = '' !== $title ? $title : ( $cover ? $cover['title'] : wp_basename( (string) wp_parse_url( (string) $file_src, PHP_URL_PATH ) ) );
		$label     = trim( sanitize_text_field( (string) ( $atts['label'] ?? '' ) ) );
		if ( '' === $label ) {
			$label = 'link' === $kind ? $name : __( 'Open document', 'flipset' );
		}
		$open = sprintf(
			'<a class="flipset-lightbox-open flipset-lightbox-%1$s" href="%2$s" aria-haspopup="dialog" aria-controls="%3$s">%4$s</a>',
			$kind,
			esc_url( $file_src ),
			esc_attr( $dialog_id ),
			$cover ? '<span class="flipset-poster-cover">' . $cover['image'] . '</span><span class="flipset-poster-title">' . esc_html( $name ) . '</span><span class="flipset-poster-btn">' . esc_html( $label ) . '</span>' : esc_html( $label )
		);
		return sprintf(
			'<div class="flipset-lightbox-wrap"%8$s>%1$s<div id="%2$s" class="flipset-lightbox" hidden role="dialog" aria-modal="true" aria-label="%3$s"><div class="flipset-lightbox-backdrop"></div><div class="flipset-lightbox-panel" data-loading="%4$s"><button type="button" class="flipset-lightbox-close" aria-label="%5$s">%6$s</button>%7$s</div></div></div>',
			$open,
			esc_attr( $dialog_id ),
			/* translators: %s: document title. */
			esc_attr( sprintf( __( 'Document: %s', 'flipset' ), $name ) ),
			esc_attr__( 'Loading document…', 'flipset' ),
			esc_attr__( 'Close', 'flipset' ),
			$this->toolbar_icon( 'close' ),
			$container,
			self::style_attribute( self::accent_style( $atts['accent'] ?? '' ) )
		);
	}

	/**
	 * Domains from a comma, space or line separated list: lower case, without a scheme, a path,
	 * a port or a leading "www.", each one a valid host name, no repeats.
	 *
	 * @param string|array $list Raw list.
	 * @return string[]
	 */
	public static function parse_link_domains( $list ) {
		if ( is_array( $list ) ) {
			$list = implode( ' ', array_map( 'strval', $list ) );
		}
		$found = array();
		foreach ( preg_split( '/[\s,;]+/', strtolower( (string) $list ), -1, PREG_SPLIT_NO_EMPTY ) as $item ) {
			$item = preg_replace( '#^[a-z][a-z0-9+.\-]*://#', '', $item );
			$item = preg_replace( '#[/?\#:].*$#', '', (string) $item );
			$item = preg_replace( '#^(\*\.|www\.)#', '', (string) $item );
			if ( 'localhost' === $item || preg_match( '/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', (string) $item ) ) {
				$found[ $item ] = $item;
			}
		}
		return array_values( $found );
	}

	/**
	 * The rules that turn links to PDFs into lightbox links, or null when the feature is off.
	 *
	 * Opt-in under Flipset → Settings. With the switch on and no selector or domain, only links
	 * marked class="flipset-pdf-link" (or data-flipset-lightbox) open in a lightbox.
	 *
	 * @return array{selector: string, domains: string[]}|null
	 */
	public static function link_lightbox_rules() {
		$settings = get_option( 'flipset_settings', array() );
		$rules    = null;
		if ( is_array( $settings ) && ! empty( $settings['pdf_link_lightbox'] ) ) {
			$rules = array(
				'selector' => trim( (string) ( $settings['pdf_link_selector'] ?? '' ) ),
				'domains'  => self::parse_link_domains( (string) ( $settings['pdf_link_domains'] ?? '' ) ),
			);
		}

		/**
		 * Filter: flipset/link_lightbox_rules
		 *
		 * Which links to PDFs open in a lightbox. Return null to turn the feature off, or an array
		 * with a CSS `selector` string and a `domains` list of host names (a listed domain also
		 * covers its subdomains). Links marked class="flipset-pdf-link" always open in a lightbox
		 * while the feature is on.
		 *
		 * @param array|null $rules Rules from Flipset → Settings, or null when the switch is off.
		 */
		$rules = apply_filters( 'flipset/link_lightbox_rules', $rules );
		if ( ! is_array( $rules ) ) {
			return null;
		}
		return array(
			'selector' => isset( $rules['selector'] ) && is_string( $rules['selector'] ) ? trim( $rules['selector'] ) : '',
			'domains'  => self::parse_link_domains( $rules['domains'] ?? array() ),
		);
	}

	/**
	 * What assets/js/flipset-poster.js needs to find the links, or null when the feature is off.
	 *
	 * @return array|null
	 */
	public static function link_lightbox_config() {
		$rules = self::link_lightbox_rules();
		if ( null === $rules ) {
			return null;
		}
		return array(
			'selector' => $rules['selector'],
			'domains'  => $rules['domains'],
			/* translators: %s: document title. */
			'docLabel' => __( 'Document: %s', 'flipset' ),
		);
	}

	/**
	 * Load the poster script and stylesheet on every page while PDF links open in a lightbox.
	 */
	public function enqueue_link_lightbox() {
		if ( null !== self::link_lightbox_rules() ) {
			$this->enqueue_poster_assets();
		}
	}

	/**
	 * Print the dialog that a link to a PDF opens, once, in the page footer.
	 *
	 * It sits in a <template>, so it costs nothing until a visitor clicks a matching link. The
	 * poster script copies it, puts the clicked PDF in the copy and opens it.
	 */
	public function print_link_lightbox() {
		if ( null === self::link_lightbox_rules() ) {
			return;
		}
		$html = $this->render_shortcode(
			array(
				'file'     => 'https://flipset.invalid/link.pdf',
				'lightbox' => 'button',
				'hash'     => 'false',
			)
		);
		if ( false === strpos( $html, 'flipset-lightbox' ) ) {
			return; // An add-on took over the viewer: links keep opening the PDF.
		}
		// Already escaped and filtered by wp_kses() inside render_shortcode().
		echo '<template id="flipset-link-lightbox">' . $html . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * A toolbar style: 'light', 'glass' or 'dark' (the default, also for anything else).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function toolbar_style( $value ) {
		$value = strtolower( trim( (string) $value ) );
		return in_array( $value, array( 'light', 'glass' ), true ) ? $value : 'dark';
	}

	/**
	 * The class a toolbar style puts on the viewer shell. An embed without a toolbar attribute
	 * follows the site setting.
	 *
	 * @param array $atts Resolved attributes.
	 * @return string Empty for the dark default, otherwise a class with a leading space.
	 */
	public static function toolbar_class( $atts = array() ) {
		$value = trim( (string) ( $atts['toolbar'] ?? '' ) );
		if ( '' === $value ) {
			$settings = get_option( 'flipset_settings', array() );
			$value    = (string) ( $settings['toolbar_style'] ?? '' );
		}
		$style = self::toolbar_style( $value );
		return 'dark' === $style ? '' : ' flipset-toolbar-' . $style;
	}

	/**
	 * The shades the viewer needs from one accent colour.
	 *
	 * @param string $hex Colour as #rgb or #rrggbb.
	 * @return array{accent: string, hover: string, contrast: string, light: string}|null Null for anything else.
	 */
	public static function accent_palette( $hex ) {
		$hex = strtolower( trim( (string) $hex ) );
		if ( ! preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $hex ) ) {
			return null;
		}
		if ( 4 === strlen( $hex ) ) {
			$hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
		}
		$rgb = array_map( 'hexdec', str_split( substr( $hex, 1 ), 2 ) );

		// Relative luminance (WCAG).
		$luminance = static function ( $color ) {
			$linear = array();
			foreach ( $color as $channel ) {
				$c        = $channel / 255;
				$linear[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
			}
			return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
		};
		$mix       = static function ( $color, $target, $amount ) {
			$out = array();
			foreach ( $color as $i => $channel ) {
				$out[ $i ] = (int) round( $channel + ( $target - $channel ) * $amount );
			}
			return $out;
		};
		$css       = static function ( $color ) {
			return sprintf( '#%02x%02x%02x', $color[0], $color[1], $color[2] );
		};

		$own = $luminance( $rgb );
		// Text on the accent: white or the dark ink, whichever reads better.
		$white_text = 1.05 / ( $own + 0.05 ) >= ( $own + 0.05 ) / ( $luminance( array( 29, 35, 39 ) ) + 0.05 );
		// Hover moves away from the text colour, so the label never gets harder to read.
		$hover = $white_text ? $mix( $rgb, 0, 0.2 ) : $mix( $rgb, 255, 0.2 );
		// On the dark toolbar a deep accent is lightened until focus rings and the slider stand out.
		$light = $rgb;
		for ( $step = 1; $step <= 10 && $luminance( $light ) < 0.25; $step++ ) {
			$light = $mix( $rgb, 255, $step / 10 );
		}

		return array(
			'accent'   => $hex,
			'hover'    => $css( $hover ),
			'contrast' => $white_text ? '#ffffff' : '#1d2327',
			'light'    => $css( $light ),
		);
	}

	/**
	 * The accent custom properties for one colour, ready for a style attribute or a rule.
	 *
	 * @param mixed $value Colour as #rgb or #rrggbb, with or without the "#".
	 * @return string Empty for anything else.
	 */
	public static function accent_style( $value ) {
		$value   = trim( (string) $value );
		$palette = '' === $value ? null : self::accent_palette( '#' . ltrim( $value, '#' ) );
		if ( null === $palette ) {
			return '';
		}
		return sprintf(
			'--flipset-accent:%1$s;--flipset-accent-hover:%2$s;--flipset-accent-contrast:%3$s;--flipset-accent-light:%4$s;',
			$palette['accent'],
			$palette['hover'],
			$palette['contrast'],
			$palette['light']
		);
	}

	/**
	 * A style attribute with a leading space, or nothing for an empty style.
	 *
	 * @param string $style CSS declarations.
	 * @return string
	 */
	private static function style_attribute( $style ) {
		return '' === $style ? '' : ' style="' . esc_attr( $style ) . '"';
	}

	/**
	 * The wrapper's style: its width, unless the theme aligns it, and an accent of its own.
	 *
	 * @param array  $atts  Attributes with a sanitized width.
	 * @param string $align 'wide', 'full' or an empty string.
	 * @return string A style attribute with a leading space, or an empty string.
	 */
	private static function wrap_style( $atts, $align ) {
		$width = '' === $align ? 'width:' . $atts['width'] . ';' : '';
		return self::style_attribute( $width . self::accent_style( $atts['accent'] ?? '' ) );
	}

	/**
	 * The reading theme: 'light', 'dark', 'sepia', 'contrast' or 'auto', which follows the visitor's
	 * light or dark preference. An empty value means the site setting.
	 *
	 * @param mixed $value    Value from the embed.
	 * @param array $settings Plugin settings.
	 * @return string
	 */
	public static function reading_theme( $value, $settings = array() ) {
		$value = strtolower( trim( (string) $value ) );
		if ( '' === $value ) {
			$value = strtolower( (string) ( $settings['default_theme'] ?? 'light' ) );
		}
		return in_array( $value, array( 'light', 'dark', 'sepia', 'contrast', 'auto' ), true ) ? $value : 'light';
	}

	/**
	 * The :root rule for the accent colour chosen under Flipset → Settings, or an empty string.
	 *
	 * @return string
	 */
	public static function theme_css() {
		$settings = get_option( 'flipset_settings', array() );
		$style    = self::accent_style( is_array( $settings ) ? ( $settings['accent_color'] ?? '' ) : '' );
		return '' === $style ? '' : ':root{' . rtrim( $style, ';' ) . '}';
	}

	/**
	 * Attach the accent colour to the viewer stylesheet, once.
	 */
	public function add_theme_vars() {
		$css = self::theme_css();
		if ( '' === $css ) {
			return;
		}
		$after = wp_styles()->get_data( 'flipset-viewer', 'after' );
		if ( is_array( $after ) && in_array( $css, $after, true ) ) {
			return;
		}
		wp_add_inline_style( 'flipset-viewer', $css );
	}

	/**
	 * Seconds between turns of the auto-flip slideshow, or 0 when it is off.
	 *
	 * Anything that is not a number is off; a number is held between 2 and 120 seconds.
	 *
	 * @param array $atts Resolved attributes.
	 * @return float
	 */
	public static function autoflip_seconds( $atts = array() ) {
		$raw = trim( (string) ( $atts['autoflip'] ?? '' ) );
		if ( '' === $raw || ! is_numeric( $raw ) || (float) $raw <= 0 ) {
			return 0.0;
		}
		return min( 120.0, max( 2.0, round( (float) $raw, 1 ) ) );
	}

	/**
	 * Pages of an image flipbook: the "images" attribute's attachment IDs (a comma
	 * separated list or an array), in order. Anything that is not an image in the Media
	 * Library is skipped.
	 *
	 * @param string|array $value Attachment IDs.
	 * @return array[] Each { src, w, h, alt, sizes: [ { src, w } ] }, at most 500.
	 */
	public static function image_pages( $value ) {
		$ids = is_array( $value ) ? $value : explode( ',', (string) $value );
		$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, 500 );

		$pages = array();
		foreach ( $ids as $id ) {
			if ( ! wp_attachment_is_image( $id ) ) {
				continue;
			}
			$full = wp_get_attachment_image_src( $id, 'full' );
			if ( ! $full || empty( $full[0] ) ) {
				continue;
			}
			$sizes = array();
			foreach ( array( 'medium_large', 'large', '1536x1536', '2048x2048' ) as $size ) {
				$copy = wp_get_attachment_image_src( $id, $size );
				// [3] is true only for a real smaller copy, not the original handed back.
				if ( $copy && ! empty( $copy[3] ) && (int) $copy[1] < (int) $full[1] ) {
					$sizes[ (int) $copy[1] ] = array(
						'src' => self::match_page_scheme( (string) $copy[0] ),
						'w'   => (int) $copy[1],
					);
				}
			}
			ksort( $sizes );
			$pages[] = array(
				'src'   => self::match_page_scheme( (string) $full[0] ),
				'w'     => (int) $full[1],
				'h'     => (int) $full[2],
				'alt'   => sanitize_text_field( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
				'sizes' => array_values( $sizes ),
			);
		}
		return $pages;
	}

	/**
	 * The names in an attribute set's comma separated "hide" list.
	 *
	 * @param array $atts Resolved attributes.
	 * @return string[]
	 */
	private static function hide_tokens_of( $atts ) {
		return array_values( array_filter( array_map( 'trim', explode( ',', strtolower( (string) ( $atts['hide'] ?? '' ) ) ) ) ) );
	}

	/**
	 * Which way the book reads: 'ltr', 'rtl', or 'auto' to follow the PDF's own reading
	 * direction (the "Direction" viewer preference, which Arabic, Hebrew and manga PDFs usually
	 * set) and fall back to left to right.
	 *
	 * @param array $atts Resolved viewer attributes.
	 * @return string 'auto', 'ltr' or 'rtl'.
	 */
	public static function book_direction( $atts = array() ) {
		$allowed   = array( 'auto', 'ltr', 'rtl' );
		$direction = strtolower( (string) ( $atts['direction'] ?? 'auto' ) );
		if ( ! in_array( $direction, $allowed, true ) ) {
			$direction = 'auto';
		}
		/**
		 * Filter: flipset/book_direction
		 *
		 * Which way a book reads. Page turns, the spread order, the arrow keys, swiping, the
		 * page slider and the toolbar all follow it.
		 *
		 * @param string $direction 'auto' (the PDF decides), 'ltr' or 'rtl'.
		 * @param array  $atts      Resolved viewer attributes.
		 */
		$direction = strtolower( (string) apply_filters( 'flipset/book_direction', $direction, $atts ) );
		return in_array( $direction, $allowed, true ) ? $direction : 'auto';
	}

	/**
	 * Whether the toolbar goes to the bottom of the viewer on phones (and slides away while
	 * the reader is busy with the page) instead of staying at the top.
	 *
	 * @param array $atts Resolved viewer attributes.
	 * @return bool
	 */
	public static function bottom_bar( $atts = array() ) {
		/**
		 * Filter: flipset/mobile_toolbar
		 *
		 * Where the viewer toolbar sits on a phone (a screen up to 720px wide).
		 *
		 * @param string $position 'bottom' (default) or 'top' for the toolbar above the page, always visible.
		 * @param array  $atts     Resolved viewer attributes.
		 */
		return 'top' !== apply_filters( 'flipset/mobile_toolbar', 'bottom', $atts );
	}

	/**
	 * Whether the viewer shows the page slider under the toolbar (documents of three pages or more).
	 *
	 * @return bool
	 */
	public static function page_scrubber() {
		/**
		 * Filter: flipset/page_scrubber
		 *
		 * Return false to hide the page slider with its page preview.
		 *
		 * @param bool $show Default true.
		 */
		return (bool) apply_filters( 'flipset/page_scrubber', true );
	}

	/**
	 * Whether the viewer fetches only the parts of a PDF it needs (HTTP range requests),
	 * so page 1 shows before the whole file has downloaded. PDF.js falls back to a
	 * full download by itself when the server does not support ranges.
	 *
	 * @return bool
	 */
	public static function progressive_loading() {
		/**
		 * Filter: flipset/progressive_loading
		 *
		 * Return false to download every PDF in full before showing it, for a server or
		 * CDN that answers range requests wrongly.
		 *
		 * @param bool $progressive Default true.
		 */
		return (bool) apply_filters( 'flipset/progressive_loading', true );
	}


	/**
	 * Poster mode assets: the viewer stylesheet and the small poster script. PDF.js and the
	 * viewer script are not enqueued; flipset-poster.js loads them on the first click.
	 */
	public function enqueue_poster_assets() {
		wp_enqueue_style(
			'flipset-viewer',
			Flipset::asset_url( 'assets/css/flipset-viewer.css' ),
			array(),
			FLIPSET_VERSION
		);
		$this->add_theme_vars();

		if ( wp_script_is( 'flipset-poster', 'enqueued' ) ) {
			return;
		}

		// The loader is small and fetches nothing by itself: PDF.js is imported on the first click.
		self::register_pdfjs();
		wp_enqueue_script(
			'flipset-poster',
			Flipset::asset_url( 'assets/js/flipset-poster.js' ),
			array( 'flipset-pdfjs' ),
			FLIPSET_VERSION,
			true
		);

		wp_localize_script(
			'flipset-poster',
			'FlipsetPosterConfig',
			array(
				'viewer'       => add_query_arg( 'ver', FLIPSET_VERSION, Flipset::asset_url( 'assets/js/flipset-viewer.js' ) ),
				'links'        => self::link_lightbox_config(),
				'viewerConfig' => array(
					'isPro'       => Flipset_Loader::is_pro_active(),
					'progressive' => self::progressive_loading() ? '1' : '0',
					'scrubber'    => self::page_scrubber() ? '1' : '0',
					'i18n'        => self::viewer_i18n(),
				),
				'i18n'         => array(
					'loading' => __( 'Loading document…', 'flipset' ),
				),
			)
		);
	}

	/**
	 * Notice shown to editors only; visitors get nothing.
	 *
	 * @param string $message Notice text.
	 * @return string HTML, or an empty string when the current user cannot edit posts.
	 */
	private function admin_notice( $message ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}
		return '<p class="flipset-admin-notice">' . esc_html( $message ) . '</p>';
	}
}
