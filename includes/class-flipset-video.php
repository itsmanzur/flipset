<?php
/**
 * Flipset Video block: a YouTube, Vimeo or video-file player that loads nothing from the
 * video's host until the visitor presses Play.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server side of the Flipset Video block.
 */
class Flipset_Video {

	/** Shapes the player may take. */
	const RATIOS = array( '16:9', '4:3', '1:1', '9:16', '21:9' );

	/** Video file types a browser plays by itself. */
	const FILE_TYPES = array( 'mp4', 'm4v', 'webm', 'ogv', 'mov' );

	/**
	 * Register the block, its editor script and the small script and stylesheet the page
	 * needs. WordPress loads the script only on pages that hold the block. The stylesheet is
	 * not the block's "style": on many classic-theme sites WordPress loads that on every
	 * page, so enqueue_head_style() and render_block() load it instead.
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'flipset-video',
			Flipset::asset_url( 'assets/js/flipset-video.js' ),
			array(),
			FLIPSET_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_style(
			'flipset-video',
			Flipset::asset_url( 'assets/css/flipset-video.css' ),
			array(),
			FLIPSET_VERSION
		);
		wp_register_script(
			'flipset-video-block-editor',
			Flipset::asset_url( 'assets/js/flipset-video-block.js' ),
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			FLIPSET_VERSION,
			true
		);
		wp_set_script_translations( 'flipset-video-block-editor', 'flipset', FLIPSET_DIR . 'languages' );

		register_block_type(
			FLIPSET_DIR . 'blocks/video',
			array(
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_head_style' ) );
	}

	/**
	 * Load the stylesheet in the head when the post being viewed holds the block, so the
	 * cover does not first paint unstyled. A block elsewhere (a widget, a template) gets it
	 * from render_block(), in the footer.
	 */
	public static function enqueue_head_style() {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && function_exists( 'has_block' ) && has_block( 'flipset/video', $post ) ) {
			wp_enqueue_style( 'flipset-video' );
		}
	}

	/**
	 * What a video address points to.
	 *
	 * @param string $url YouTube or Vimeo page or embed address, or a video file address.
	 * @return array|null { provider: youtube|vimeo|file, id, embed, link, start } or null when
	 *                    the address is not one of those.
	 */
	public static function parse( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return null;
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) ) {
			return null;
		}
		$scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
		$host   = strtolower( (string) ( $parts['host'] ?? '' ) );
		$path   = (string) ( $parts['path'] ?? '' );
		$query  = array();
		wp_parse_str( (string) ( $parts['query'] ?? '' ), $query );
		$host = preg_replace( '/^(www\.|m\.|music\.)/', '', $host );

		if ( '' !== $scheme && ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return null;
		}

		// YouTube.
		$youtube = '';
		if ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com' ), true ) ) {
			if ( '/watch' === untrailingslashit( $path ) && ! empty( $query['v'] ) ) {
				$youtube = (string) $query['v'];
			} elseif ( preg_match( '#^/(?:embed|shorts|live|v)/([^/?]+)#', $path, $match ) ) {
				$youtube = $match[1];
			}
		} elseif ( 'youtu.be' === $host && preg_match( '#^/([^/?]+)#', $path, $match ) ) {
			$youtube = $match[1];
		}
		if ( '' !== $youtube ) {
			if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $youtube ) ) {
				return null;
			}
			$start = self::seconds( (string) ( $query['t'] ?? $query['start'] ?? '' ) );
			$args  = array(
				'autoplay' => 1,
				'rel'      => 0,
			);
			if ( $start ) {
				$args['start'] = $start;
			}
			return array(
				'provider' => 'youtube',
				'id'       => $youtube,
				'embed'    => add_query_arg( $args, 'https://www.youtube-nocookie.com/embed/' . $youtube ),
				'link'     => 'https://www.youtube.com/watch?v=' . $youtube . ( $start ? '&t=' . $start . 's' : '' ),
				'start'    => $start,
			);
		}

		// Vimeo.
		$vimeo = '';
		$hash  = (string) ( $query['h'] ?? '' );
		if ( 'player.vimeo.com' === $host && preg_match( '#^/video/(\d+)#', $path, $match ) ) {
			$vimeo = $match[1];
		} elseif ( 'vimeo.com' === $host && preg_match( '#^/(?:(?:channels/[^/]+|groups/[^/]+/videos|video)/)?(\d+)(?:/([0-9a-f]+))?#', $path, $match ) ) {
			$vimeo = $match[1];
			$hash  = '' !== $hash ? $hash : (string) ( $match[2] ?? '' );
		}
		if ( '' !== $vimeo ) {
			$hash  = preg_match( '/^[0-9a-f]{1,32}$/', $hash ) ? $hash : '';
			$start = self::seconds( (string) ( $query['t'] ?? '' ) );
			if ( ! $start && isset( $parts['fragment'] ) && preg_match( '/^t=(.+)$/', (string) $parts['fragment'], $match ) ) {
				$start = self::seconds( $match[1] );
			}
			$args = array(
				'autoplay' => 1,
				'dnt'      => 1,
			);
			if ( '' !== $hash ) {
				$args['h'] = $hash;
			}
			return array(
				'provider' => 'vimeo',
				'id'       => $vimeo,
				'embed'    => add_query_arg( $args, 'https://player.vimeo.com/video/' . $vimeo ) . ( $start ? '#t=' . $start . 's' : '' ),
				'link'     => 'https://vimeo.com/' . $vimeo . ( '' !== $hash ? '/' . $hash : '' ),
				'start'    => $start,
			);
		}

		// A video file: an http(s) or site-relative address ending in a type browsers play.
		$type = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		if ( in_array( $type, self::FILE_TYPES, true ) && ( '' !== $scheme || 0 === strpos( $url, '/' ) ) && 0 !== strpos( $url, '//' ) ) {
			$file = Flipset_Viewer::match_page_scheme( $url );
			return array(
				'provider' => 'file',
				'id'       => '',
				'embed'    => $file,
				'link'     => $file,
				'start'    => 0,
			);
		}

		return null;
	}

	/**
	 * Seconds in a start time such as "90", "90s" or "1h2m3s".
	 *
	 * @param string $value Time.
	 * @return int
	 */
	private static function seconds( $value ) {
		$value = strtolower( trim( $value ) );
		if ( preg_match( '/^\d+$/', $value ) ) {
			return (int) $value;
		}
		if ( '' === $value || ! preg_match( '/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/', $value, $match ) ) {
			return 0;
		}
		return 3600 * (int) ( $match[1] ?? 0 ) + 60 * (int) ( $match[2] ?? 0 ) + (int) ( $match[3] ?? 0 );
	}

	/**
	 * The video host's own picture for the video, used when the block asks for it and has no
	 * cover of its own. Vimeo's is looked up once through its oEmbed service and remembered.
	 *
	 * @param array $video From parse().
	 * @return string Image address, or ''.
	 */
	private static function provider_cover( $video ) {
		if ( 'youtube' === $video['provider'] ) {
			return 'https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg';
		}
		if ( 'vimeo' !== $video['provider'] ) {
			return '';
		}

		$key   = 'flipset_vimeo_cover_' . md5( $video['link'] );
		$cover = get_transient( $key );
		if ( false === $cover ) {
			$cover = '';
			if ( function_exists( '_wp_oembed_get_object' ) ) {
				$data  = _wp_oembed_get_object()->get_data( $video['link'] );
				$image = is_object( $data ) && ! empty( $data->thumbnail_url ) ? (string) $data->thumbnail_url : '';
				// Only Vimeo's own image server, over https.
				if ( preg_match( '#^https://i\.vimeocdn\.com/#', $image ) ) {
					// oEmbed hands out a small 295px picture; ask Vimeo for a wide one.
					$cover = preg_replace( '/_\d+x\d+(?=\?|$)/', '_1280', $image );
				}
			}
			set_transient( $key, $cover, $cover ? WEEK_IN_SECONDS : DAY_IN_SECONDS );
		}
		return (string) $cover;
	}

	/**
	 * Markup of the block: a cover with a Play link. Without JavaScript the link opens the
	 * video on its own site (or the file); assets/js/flipset-video.js swaps in the player.
	 *
	 * @param array|mixed $attributes Block attributes (anything else is treated as none).
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$video      = self::parse( $attributes['url'] ?? '' );
		if ( ! $video ) {
			if ( current_user_can( 'edit_posts' ) && '' !== trim( (string) ( $attributes['url'] ?? '' ) ) ) {
				return '<p class="flipset-video-notice">' . esc_html__( 'Flipset Video: this address is not a YouTube or Vimeo video, or an MP4, WebM or OGG file.', 'flipset' ) . '</p>';
			}
			return '';
		}

		/**
		 * Filter: flipset/video_embed_url
		 *
		 * Address the player loads when the visitor presses Play.
		 *
		 * @param string $embed      Player address (youtube-nocookie.com, player.vimeo.com or the file).
		 * @param array  $video      Parsed video: provider, id, embed, link, start.
		 * @param array  $attributes Block attributes.
		 */
		$embed = (string) apply_filters( 'flipset/video_embed_url', $video['embed'], $video, $attributes );

		$title   = sanitize_text_field( (string) ( $attributes['title'] ?? '' ) );
		$caption = sanitize_text_field( (string) ( $attributes['caption'] ?? '' ) );
		$ratio   = in_array( $attributes['ratio'] ?? '', self::RATIOS, true ) ? $attributes['ratio'] : '16:9';
		$names   = array(
			'youtube' => 'YouTube',
			'vimeo'   => 'Vimeo',
			'file'    => '',
		);
		$source  = $names[ $video['provider'] ];

		$cover_id = absint( $attributes['coverId'] ?? 0 );
		$cover    = '';
		if ( $cover_id && wp_attachment_is_image( $cover_id ) ) {
			$cover = wp_get_attachment_image(
				$cover_id,
				'large',
				false,
				array(
					'class'    => 'flipset-video-cover',
					'alt'      => '',
					'loading'  => 'lazy',
					'decoding' => 'async',
				)
			);
		}
		if ( '' === $cover && ! empty( $attributes['providerCover'] ) ) {
			$image = self::provider_cover( $video );
			if ( '' !== $image ) {
				$cover = sprintf( '<img class="flipset-video-cover" src="%s" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" />', esc_url( $image ) );
			}
		}

		$label = '' !== $title
			/* translators: %s: video title */
			? sprintf( __( 'Play video: %s', 'flipset' ), $title )
			: __( 'Play video', 'flipset' );
		if ( '' !== $source ) {
			/* translators: 1: "Play video" text, 2: YouTube or Vimeo */
			$label = sprintf( __( '%1$s (loads from %2$s)', 'flipset' ), $label, $source );
		}

		$icon = '<span class="flipset-video-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" focusable="false"><path d="M8 5.5v13l11-6.5z" fill="currentColor"/></svg></span>';

		$frame = sprintf(
			'<div class="flipset-video-frame%1$s" style="aspect-ratio:%2$s" data-provider="%3$s" data-embed="%4$s" data-title="%5$s">%6$s<a class="flipset-video-play" href="%7$s" target="_blank" rel="noopener" aria-label="%8$s">%9$s%10$s%11$s</a></div>',
			( '' !== $cover ? ' has-cover' : '' ) . ( '9:16' === $ratio ? ' is-tall' : '' ),
			esc_attr( str_replace( ':', ' / ', $ratio ) ),
			esc_attr( $video['provider'] ),
			esc_attr( 'file' === $video['provider'] ? esc_url_raw( $embed ) : esc_url_raw( $embed, array( 'https' ) ) ),
			esc_attr( '' !== $title ? $title : __( 'Video', 'flipset' ) ),
			$cover,
			esc_url( $video['link'] ),
			esc_attr( $label ),
			$icon,
			'' !== $title ? '<span class="flipset-video-title">' . esc_html( $title ) . '</span>' : '',
			'' !== $source ? '<span class="flipset-video-source">' . esc_html( $source ) . '</span>' : ''
		);

		wp_enqueue_style( 'flipset-video' );

		// Only while WordPress renders a block: called on its own there are no block supports.
		$wrapper = function_exists( 'get_block_wrapper_attributes' ) && class_exists( 'WP_Block_Supports' ) && ! empty( WP_Block_Supports::$block_to_render )
			? get_block_wrapper_attributes( array( 'class' => 'flipset-video' ) )
			: 'class="wp-block-flipset-video flipset-video"';

		return sprintf(
			'<figure %1$s>%2$s%3$s</figure>',
			$wrapper,
			$frame,
			'' !== $caption ? '<figcaption class="flipset-video-caption">' . esc_html( $caption ) . '</figcaption>' : ''
		);
	}
}
