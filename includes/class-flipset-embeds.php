<?php
/**
 * Flipset_Embeds
 *
 * Manages saved PDF embeds via the `flipset_embed` Custom Post Type.
 * Stores embed configurations in post meta, enabling clean, short shortcodes
 * like `[flipset id="1"]`.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saved embeds: a private custom post type plus its admin AJAX handlers.
 */
class Flipset_Embeds {

	const POST_TYPE = 'flipset_embed';
	const META_KEY  = '_flipset_embed_config';
	const TAGS_KEY  = '_flipset_embed_tags';

	/** Cached list of the places each embed is used. */
	const USAGE_TRANSIENT = 'flipset_embed_usage';

	/** Widget settings that can hold a shortcode or a block. */
	const WIDGET_OPTIONS = array( 'widget_block', 'widget_text', 'widget_custom_html' );

	/**
	 * Register the post type and, in the admin, the AJAX handlers.
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'clean_post_cache', array( __CLASS__, 'flush_usage' ) );
		foreach ( self::WIDGET_OPTIONS as $option ) {
			add_action( 'update_option_' . $option, array( __CLASS__, 'flush_usage' ) );
		}

		if ( is_admin() ) {
			add_action( 'wp_ajax_flipset_save_embed', array( $this, 'ajax_save_embed' ) );
			add_action( 'wp_ajax_flipset_delete_embed', array( $this, 'ajax_delete_embed' ) );
			add_action( 'wp_ajax_flipset_duplicate_embed', array( $this, 'ajax_duplicate_embed' ) );
			add_action( 'wp_ajax_flipset_get_embeds', array( $this, 'ajax_get_embeds' ) );
		}
	}

	/**
	 * Register the private Custom Post Type for storing embed settings.
	 */
	public function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Flipset Embeds', 'flipset' ),
					'singular_name' => __( 'Flipset Embed', 'flipset' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'exclude_from_search' => true,
				'has_archive'         => false,
				'hierarchical'        => false,
				'supports'            => array( 'title' ),
				'can_export'          => true,
				'capability_type'     => 'post',
			)
		);
	}

	/**
	 * Get configuration for a specific embed ID.
	 *
	 * @param int $id Embed Post ID.
	 * @return array|null Configuration array or null if not found.
	 */
	public static function get( $id ) {
		$id = absint( $id );
		if ( ! $id ) {
			return null;
		}

		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}

		$config = get_post_meta( $id, self::META_KEY, true );
		if ( ! is_array( $config ) ) {
			$config = array();
		}

		$config['id']   = $id;
		$config['name'] = $post->post_title;
		$config['tags'] = self::sanitize_tags( get_post_meta( $id, self::TAGS_KEY, true ) );

		return $config;
	}

	/**
	 * Get all saved embeds.
	 *
	 * @param array $args Query arguments.
	 * @return array Array of embed data.
	 */
	public static function get_all( $args = array() ) {
		$defaults   = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		$query_args = wp_parse_args( $args, $defaults );
		$posts      = get_posts( $query_args );

		$embeds = array();
		foreach ( $posts as $p ) {
			$config = get_post_meta( $p->ID, self::META_KEY, true );
			if ( ! is_array( $config ) ) {
				$config = array();
			}
			$embeds[] = array(
				'id'        => $p->ID,
				'name'      => $p->post_title,
				'file'      => $config['file'] ?? '',
				'title'     => $config['title'] ?? '',
				'view'      => $config['view'] ?? 'page',
				'theme'     => $config['theme'] ?? 'light',
				'width'     => $config['width'] ?? '100%',
				'height'    => $config['height'] ?? '520px',
				'shortcode' => '[flipset id="' . $p->ID . '"]',
				'date'      => get_the_date( 'M j, Y', $p ),
				'date_raw'  => $p->post_date,
				'tags'      => self::sanitize_tags( get_post_meta( $p->ID, self::TAGS_KEY, true ) ),
			);
		}

		return $embeds;
	}

	/**
	 * Save or update an embed configuration.
	 *
	 * @param array $data Embed configuration data.
	 * @param int   $id   Existing post ID to update, or 0 for new.
	 * @return int|WP_Error Post ID or error.
	 */
	public static function save( $data, $id = 0 ) {
		$id   = absint( $id );
		$name = ! empty( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';

		if ( empty( $name ) ) {
			if ( ! empty( $data['title'] ) ) {
				$name = sanitize_text_field( $data['title'] );
			} elseif ( ! empty( $data['file'] ) ) {
				$name = wp_basename( (string) $data['file'] );
			} else {
				$name = __( 'PDF Embed', 'flipset' );
			}
		}

		$post_data = array(
			'post_title'  => $name,
			'post_type'   => self::POST_TYPE,
			'post_status' => 'publish',
		);

		if ( $id > 0 ) {
			$existing = get_post( $id );
			if ( ! $existing || self::POST_TYPE !== $existing->post_type ) {
				return new WP_Error( 'invalid_id', __( 'Invalid embed ID.', 'flipset' ) );
			}
			$post_data['ID'] = $id;
			$post_id         = wp_update_post( $post_data );
		} else {
			$post_id = wp_insert_post( $post_data );
		}

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return is_wp_error( $post_id ) ? $post_id : new WP_Error( 'save_failed', __( 'Could not save embed.', 'flipset' ) );
		}

		// The Builder has no controls for these, so a save from there must not reset them.
		$stored = $id ? get_post_meta( $id, self::META_KEY, true ) : array();
		$stored = is_array( $stored ) ? $stored : array();
		$data  += array_intersect_key( $stored, array_flip( array( 'direction', 'autoflip', 'autoflip_loop', 'lightbox', 'label' ) ) );

		// Sanitize config fields.
		$config = array(
			'file'         => ! empty( $data['file'] ) ? Flipset_Viewer::sanitize_file_url( $data['file'] ) : '',
			'title'        => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '',
			'width'        => Flipset_Viewer::sanitize_dimension( $data['width'] ?? '', '100%' ),
			'height'       => Flipset_Viewer::sanitize_dimension( $data['height'] ?? '', '520px' ),
			'theme'        => in_array( $data['theme'] ?? '', array( 'light', 'dark', 'sepia', 'contrast', 'auto' ), true ) ? $data['theme'] : 'light',
			'page'         => max( 1, absint( $data['page'] ?? 1 ) ),
			'view'         => in_array( $data['view'] ?? '', array( 'page', 'scroll', 'spread', 'flip' ), true ) ? $data['view'] : 'page',
			'hide'         => Flipset_Viewer::sanitize_hide_list( $data['hide'] ?? '' ),
			'loading'      => ( isset( $data['loading'] ) && 'lazy' === $data['loading'] ) ? 'lazy' : 'eager',
			'hash'         => ( isset( $data['hash'] ) && 'false' === (string) $data['hash'] ) ? 'false' : 'true',
			'resume'       => ( isset( $data['resume'] ) && 'false' === (string) $data['resume'] ) ? 'false' : 'true',
			'poster'       => Flipset_Viewer::sanitize_flag( $data['poster'] ?? '' ),
			'direction'    => in_array( $data['direction'] ?? '', array( 'ltr', 'rtl' ), true ) ? $data['direction'] : 'auto',
			'autoflip'     => Flipset_Viewer::autoflip_seconds( $data ) > 0 ? (string) Flipset_Viewer::autoflip_seconds( $data ) : '',
			'lightbox'     => Flipset_Viewer::lightbox_kind( $data ),
			'label'        => sanitize_text_field( (string) ( $data['label'] ?? '' ) ),
			'autoflip_loop' => Flipset_Viewer::sanitize_flag( $data['autoflip_loop'] ?? '' ),
			'download'     => Flipset_Viewer::sanitize_flag( $data['download'] ?? '' ),
			'print'        => Flipset_Viewer::sanitize_flag( $data['print'] ?? '' ),
			'search'       => Flipset_Viewer::sanitize_flag( $data['search'] ?? '' ),
			'theme_btn'    => Flipset_Viewer::sanitize_flag( $data['theme_btn'] ?? '' ),
			'share'        => Flipset_Viewer::sanitize_flag( $data['share'] ?? '' ),
			'shortcuts'    => Flipset_Viewer::sanitize_flag( $data['shortcuts'] ?? '' ),
			'presentation' => Flipset_Viewer::sanitize_flag( $data['presentation'] ?? '' ),
			'fullscreen'   => Flipset_Viewer::sanitize_flag( $data['fullscreen'] ?? '' ),
		);

		// Nor for the layout settings.
		$config = array_merge( $config, self::sanitize_layout( array_merge( $stored, $data ) ) );

		update_post_meta( $post_id, self::META_KEY, $config );

		// Left alone when the caller does not send tags.
		if ( isset( $data['tags'] ) ) {
			update_post_meta( $post_id, self::TAGS_KEY, self::sanitize_tags( $data['tags'] ) );
		}

		return $post_id;
	}

	/**
	 * Settings about how the embed sits on the page and looks. An empty value means the default.
	 *
	 * @param array $data Raw settings.
	 * @return array
	 */
	private static function sanitize_layout( $data ) {
		$toolbar = (string) ( $data['toolbar'] ?? '' );
		$images  = $data['images'] ?? '';
		$images  = array_filter( array_map( 'absint', is_array( $images ) ? $images : explode( ',', (string) $images ) ) );
		return array(
			'toolbar'    => '' === $toolbar ? '' : Flipset_Viewer::toolbar_style( $toolbar ),
			'ratio'      => Flipset_Viewer::sanitize_ratio( $data['ratio'] ?? '' ),
			'max_height' => Flipset_Viewer::sanitize_dimension( $data['max_height'] ?? '', '' ),
			'align'      => Flipset_Viewer::sanitize_align( $data['align'] ?? '' ),
			'sticky'     => Flipset_Viewer::sanitize_flag( $data['sticky'] ?? '' ),
			'accent'     => (string) sanitize_hex_color( (string) ( $data['accent'] ?? '' ) ),
			'images'     => implode( ',', array_slice( array_unique( $images ), 0, 500 ) ),
		);
	}

	/**
	 * Delete an embed.
	 *
	 * @param int $id Embed post ID.
	 * @return bool True on success.
	 */
	public static function delete( $id ) {
		$id = absint( $id );
		if ( ! $id ) {
			return false;
		}

		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return false;
		}

		return (bool) wp_delete_post( $id, true );
	}

	/**
	 * Duplicate an embed.
	 *
	 * @param int $id Embed post ID.
	 * @return int|WP_Error New post ID or error.
	 */
	public static function duplicate( $id ) {
		$config = self::get( $id );
		if ( ! $config ) {
			return new WP_Error( 'not_found', __( 'Embed not found.', 'flipset' ) );
		}

		$data = $config;
		// translators: %s: original embed title/name.
		$data['name'] = sprintf( __( '%s (Copy)', 'flipset' ), $config['name'] );

		return self::save( $data, 0 );
	}

	/**
	 * Clean a list of tags: an array, or text separated by commas.
	 *
	 * @param mixed $value Raw tags.
	 * @return string[] At most ten tags, without empty or repeated ones.
	 */
	public static function sanitize_tags( $value ) {
		$parts = is_array( $value ) ? $value : explode( ',', is_scalar( $value ) ? (string) $value : '' );
		$tags  = array();
		foreach ( $parts as $part ) {
			$tag = is_scalar( $part ) ? trim( sanitize_text_field( (string) $part ) ) : '';
			if ( '' !== $tag ) {
				$tags[ strtolower( $tag ) ] = $tag;
			}
		}
		return array_slice( array_values( $tags ), 0, 10 );
	}

	/**
	 * Saved embed IDs that a piece of content shows, by shortcode or by block.
	 *
	 * @param string $content Post content, builder data or widget text.
	 * @return int[] Unique IDs.
	 */
	public static function ids_in( $content ) {
		$content = (string) $content;
		$ids     = array();

		// Builder data is JSON, so the quotes around the number may be escaped.
		if ( preg_match_all( '/\[flipset\s[^\]]*?(?<![\w-])id\s*=\s*[\\\\"\']*(\d+)/', $content, $found ) ) {
			$ids = $found[1];
		}
		if ( preg_match_all( '/<!--\s+wp:flipset\/viewer\s+(\{.*?\})\s*\/?-->/s', $content, $blocks ) ) {
			foreach ( $blocks[1] as $json ) {
				$attributes = json_decode( $json, true );
				if ( ! empty( $attributes['id'] ) ) {
					$ids[] = $attributes['id'];
				}
			}
		}

		return array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
	}

	/**
	 * Where saved embeds are used: posts, pages, templates, page builder data and widgets.
	 * PHP template files are not read.
	 *
	 * @return array Embed ID => { posts: int[], widgets: int }.
	 */
	public static function usage() {
		$cached = get_transient( self::USAGE_TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		$shortcode = '%' . $wpdb->esc_like( '[flipset ' ) . '%';
		$block     = '%' . $wpdb->esc_like( 'wp:flipset/viewer' ) . '%';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- LIKE across content is not available via WP_Query; the result is cached below.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_content AS content FROM {$wpdb->posts} WHERE post_status IN ('publish','future','draft','pending','private') AND post_type NOT IN ('revision','flipset_embed') AND (post_content LIKE %s OR post_content LIKE %s) ORDER BY ID DESC LIMIT 1000",
				$shortcode,
				$block
			)
		);
		$meta = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, m.meta_value AS content FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ('_elementor_data','_fl_builder_data') AND p.post_type <> 'revision' AND p.post_status IN ('publish','future','draft','pending','private') AND m.meta_value LIKE %s ORDER BY p.ID DESC LIMIT 500",
				$shortcode
			)
		);
		// phpcs:enable

		$usage = array();
		foreach ( array_merge( (array) $rows, (array) $meta ) as $row ) {
			foreach ( self::ids_in( $row->content ) as $id ) {
				if ( ! isset( $usage[ $id ] ) ) {
					$usage[ $id ] = array(
						'posts'   => array(),
						'widgets' => 0,
					);
				}
				if ( ! in_array( (int) $row->ID, $usage[ $id ]['posts'], true ) ) {
					$usage[ $id ]['posts'][] = (int) $row->ID;
				}
			}
		}

		foreach ( self::WIDGET_OPTIONS as $option ) {
			foreach ( (array) get_option( $option, array() ) as $widget ) {
				if ( ! is_array( $widget ) ) {
					continue;
				}
				foreach ( self::ids_in( implode( "\n", array_filter( $widget, 'is_string' ) ) ) as $id ) {
					if ( ! isset( $usage[ $id ] ) ) {
						$usage[ $id ] = array(
							'posts'   => array(),
							'widgets' => 0,
						);
					}
					++$usage[ $id ]['widgets'];
				}
			}
		}

		set_transient( self::USAGE_TRANSIENT, $usage, 5 * MINUTE_IN_SECONDS );

		return $usage;
	}

	/**
	 * Forget the cached usage list.
	 *
	 * @return void
	 */
	public static function flush_usage() {
		delete_transient( self::USAGE_TRANSIENT );
	}

	/**
	 * AJAX handler: Save embed.
	 */
	public function ajax_save_embed() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'flipset' ) ) );
		}

		$embed_id = isset( $_POST['embed_id'] ) ? absint( $_POST['embed_id'] ) : 0;
		$file     = isset( $_POST['file'] ) ? Flipset_Viewer::sanitize_file_url( sanitize_text_field( wp_unslash( $_POST['file'] ) ) ) : '';

		if ( empty( $file ) ) {
			wp_send_json_error( array( 'message' => __( 'Please select a PDF file.', 'flipset' ) ) );
		}

		$data = array(
			'name'         => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'tags'         => isset( $_POST['tags'] ) ? sanitize_text_field( wp_unslash( $_POST['tags'] ) ) : null,
			'file'         => $file,
			'title'        => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
			'width'        => isset( $_POST['width'] ) ? sanitize_text_field( wp_unslash( $_POST['width'] ) ) : '100%',
			'height'       => isset( $_POST['height'] ) ? sanitize_text_field( wp_unslash( $_POST['height'] ) ) : '520px',
			'theme'        => isset( $_POST['theme'] ) ? sanitize_text_field( wp_unslash( $_POST['theme'] ) ) : 'light',
			'page'         => isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1,
			'view'         => isset( $_POST['view'] ) ? sanitize_text_field( wp_unslash( $_POST['view'] ) ) : 'page',
			'hide'         => isset( $_POST['hide'] ) ? sanitize_text_field( wp_unslash( $_POST['hide'] ) ) : '',
			'loading'      => isset( $_POST['loading'] ) ? sanitize_text_field( wp_unslash( $_POST['loading'] ) ) : 'eager',
			'hash'         => isset( $_POST['hash'] ) ? sanitize_text_field( wp_unslash( $_POST['hash'] ) ) : 'true',
			'resume'       => isset( $_POST['resume'] ) ? sanitize_text_field( wp_unslash( $_POST['resume'] ) ) : 'true',
			'poster'       => isset( $_POST['poster'] ) ? sanitize_text_field( wp_unslash( $_POST['poster'] ) ) : '',
			'download'     => isset( $_POST['download'] ) ? sanitize_text_field( wp_unslash( $_POST['download'] ) ) : '',
			'print'        => isset( $_POST['print'] ) ? sanitize_text_field( wp_unslash( $_POST['print'] ) ) : '',
			'search'       => isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '',
			'theme_btn'    => isset( $_POST['theme_btn'] ) ? sanitize_text_field( wp_unslash( $_POST['theme_btn'] ) ) : '',
			'share'        => isset( $_POST['share'] ) ? sanitize_text_field( wp_unslash( $_POST['share'] ) ) : '',
			'shortcuts'    => isset( $_POST['shortcuts'] ) ? sanitize_text_field( wp_unslash( $_POST['shortcuts'] ) ) : '',
			'presentation' => isset( $_POST['presentation'] ) ? sanitize_text_field( wp_unslash( $_POST['presentation'] ) ) : '',
			'fullscreen'   => isset( $_POST['fullscreen'] ) ? sanitize_text_field( wp_unslash( $_POST['fullscreen'] ) ) : '',
		);

		$saved_id = self::save( $data, $embed_id );
		if ( is_wp_error( $saved_id ) ) {
			wp_send_json_error( array( 'message' => $saved_id->get_error_message() ) );
		}

		$shortcode   = sprintf( '[flipset id="%d"]', $saved_id );
		$php_snippet = sprintf( '<?php echo do_shortcode( \'[flipset id="%d"]\' ); ?>', $saved_id );
		$block_code  = sprintf( '<!-- wp:flipset/viewer {"id":%d} /-->', $saved_id );

		wp_send_json_success(
			array(
				'embed_id'    => $saved_id,
				'name'        => $data['name'],
				'shortcode'   => $shortcode,
				'php_snippet' => $php_snippet,
				'block_code'  => $block_code,
				'message'     => $embed_id > 0 ? __( 'Embed updated successfully!', 'flipset' ) : __( 'Embed saved successfully!', 'flipset' ),
			)
		);
	}

	/**
	 * AJAX handler: Delete embed.
	 */
	public function ajax_delete_embed() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'flipset' ) ) );
		}

		$id = isset( $_POST['embed_id'] ) ? absint( $_POST['embed_id'] ) : ( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		if ( ! $id || ! self::delete( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not delete embed.', 'flipset' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Embed deleted.', 'flipset' ) ) );
	}

	/**
	 * AJAX handler: Duplicate embed.
	 */
	public function ajax_duplicate_embed() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'flipset' ) ) );
		}

		$id     = isset( $_POST['embed_id'] ) ? absint( $_POST['embed_id'] ) : ( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		$new_id = self::duplicate( $id );
		if ( is_wp_error( $new_id ) ) {
			wp_send_json_error( array( 'message' => $new_id->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'new_id'  => $new_id,
				'message' => __( 'Embed duplicated successfully.', 'flipset' ),
			)
		);
	}

	/**
	 * AJAX handler: Get all embeds.
	 */
	public function ajax_get_embeds() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'flipset' ) ) );
		}

		$embeds = self::get_all();
		wp_send_json_success( array( 'embeds' => $embeds ) );
	}
}
