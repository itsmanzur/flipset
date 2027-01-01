<?php
/**
 * Flipset_SEO
 *
 * Discovers PDF contents for WordPress search and social cards.
 * Text is extracted once in wp-admin (PDF.js, same visit as thumbnails),
 * stored on the PDF attachment, then copied onto posts/pages that embed
 * that file so core search can match phrases inside the document.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PDF text indexing for site search plus social-card meta and schema for PDFs.
 */
class Flipset_SEO {

	const META_TEXT    = '_flipset_extracted_text';
	const META_PAGES   = '_flipset_extracted_pages';
	const META_INDEXED = '_flipset_text_indexed';
	const META_SEARCH  = '_flipset_search_index';

	/** Set once the stored data of earlier versions has been put right. */
	const REPAIR_OPTION = 'flipset_data_repaired';
	const MAX_CHARS    = 300000;
	const MAX_INDEX    = 300000;

	/**
	 * Register the indexing, search, social-meta and AJAX hooks.
	 */
	public function init() {
		add_action( 'wp_ajax_flipset_save_extracted_text', array( $this, 'ajax_save_extracted_text' ) );
		add_action( 'save_post', array( $this, 'on_save_post' ), 20, 2 );
		add_action( 'added_post_meta', array( $this, 'on_embed_config' ), 10, 3 );
		add_action( 'updated_post_meta', array( $this, 'on_embed_config' ), 10, 3 );
		add_action( 'deleted_post', array( $this, 'on_embed_deleted' ), 10, 2 );
		add_action( 'admin_init', array( $this, 'maybe_repair_data' ) );
		add_filter( 'posts_join', array( $this, 'filter_posts_join' ), 10, 2 );
		add_filter( 'posts_search', array( $this, 'filter_posts_search' ), 10, 2 );
		add_filter( 'posts_distinct', array( $this, 'filter_posts_distinct' ), 10, 2 );
		add_action( 'wp_head', array( $this, 'output_social_meta' ), 5 );
		add_action( 'wp_head', array( $this, 'output_schema_jsonld' ), 10 );
		add_filter( 'wpseo_opengraph_image', array( $this, 'filter_seo_image' ) );
		add_filter( 'wpseo_twitter_image', array( $this, 'filter_seo_image' ) );
		add_filter( 'rank_math/opengraph/facebook/image', array( $this, 'filter_seo_image' ) );
		add_filter( 'rank_math/opengraph/twitter/image', array( $this, 'filter_seo_image' ) );
	}

	/**
	 * Whether the PDF's text has been extracted and stored.
	 *
	 * @param int $attachment_id PDF attachment ID.
	 * @return bool
	 */
	public static function is_indexed( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return false;
		}
		return '1' === (string) get_post_meta( $attachment_id, self::META_INDEXED, true );
	}

	/**
	 * The stored plain text of a PDF, or an empty string.
	 *
	 * @param int $attachment_id PDF attachment ID.
	 * @return string
	 */
	public static function get_extracted_text( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return '';
		}
		$text = get_post_meta( $attachment_id, self::META_TEXT, true );
		return is_string( $text ) ? $text : '';
	}

	/**
	 * AJAX: store the text and page count the browser extracted from a PDF.
	 *
	 * @return void
	 */
	public function ajax_save_extracted_text() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		if ( ! $this->indexing_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'PDF text indexing is turned off.', 'flipset' ) ) );
		}

		$pdf_id = isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0;
		$pdf    = $pdf_id ? get_post( $pdf_id ) : null;

		if ( ! $pdf || 'attachment' !== $pdf->post_type || 'application/pdf' !== $pdf->post_mime_type ) {
			wp_send_json_error( array( 'message' => __( 'That file is not a PDF attachment.', 'flipset' ) ) );
		}

		if ( ! current_user_can( 'edit_post', $pdf_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		$raw = isset( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
		if ( ! is_string( $raw ) ) {
			$raw = '';
		}

		// Cut oversized input before any parsing: UTF-8 uses at most 4 bytes a character.
		$raw   = substr( $raw, 0, self::max_chars() * 4 );
		$text  = $this->sanitize_extracted_text( $raw );
		$pages = isset( $_POST['pages'] ) ? min( 100000, absint( wp_unslash( $_POST['pages'] ) ) ) : 0;

		/**
		 * Filter: flipset/extracted_text
		 *
		 * Last chance to alter stored PDF text before it is saved on the
		 * attachment and copied onto embedding posts for site search.
		 *
		 * @param string $text  Sanitized plain text.
		 * @param int    $pdf_id Attachment ID.
		 */
		$filtered = apply_filters( 'flipset/extracted_text', $text, $pdf_id );
		if ( is_string( $filtered ) ) {
			$text = $this->clip( $filtered, self::max_chars() );
		}

		update_post_meta( $pdf_id, self::META_TEXT, $text );
		update_post_meta( $pdf_id, self::META_PAGES, $pages );
		update_post_meta( $pdf_id, self::META_INDEXED, '1' );

		$this->rebuild_posts_embedding( $pdf_id );

		wp_send_json_success(
			array(
				'indexed' => true,
				'chars'   => strlen( $text ),
				'empty'   => ( '' === $text ),
			)
		);
	}

	/**
	 * Rebuild the stored PDF search text of a post when it is saved.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function on_save_post( $post_id, $post ) {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! $post instanceof WP_Post || ! is_string( $post->post_content ) ) {
			return;
		}
		if ( in_array( $post->post_type, array( 'revision', 'nav_menu_item', 'attachment', 'custom_css', 'customize_changeset' ), true ) ) {
			return;
		}

		$this->rebuild_post_index( (int) $post_id, $post->post_content );
	}

	/**
	 * Reindex the posts that show a saved embed when its settings, and so maybe its PDF, change.
	 *
	 * @param int    $meta_id  Meta row ID (unused).
	 * @param int    $embed_id Post ID the meta belongs to.
	 * @param string $meta_key Meta key.
	 */
	public function on_embed_config( $meta_id, $embed_id, $meta_key ) {
		unset( $meta_id );
		if ( Flipset_Embeds::META_KEY === $meta_key ) {
			$this->rebuild_posts( $this->posts_showing_embeds( array( $embed_id ) ) );
		}
	}

	/**
	 * Reindex the posts that showed a saved embed after it is deleted.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Deleted post.
	 */
	public function on_embed_deleted( $post_id, $post ) {
		if ( $post instanceof WP_Post && Flipset_Embeds::POST_TYPE === $post->post_type ) {
			$this->rebuild_posts( $this->posts_showing_embeds( array( $post_id ) ) );
		}
	}

	/**
	 * Once per site: put right what versions up to 2.2.0 stored.
	 *
	 * Posts that show a saved embed were left out of the search index. Only the first 40 pages and
	 * 80,000 characters of a PDF were read, so longer PDFs are read again the next time My PDFs is
	 * open; the text stored so far stays searchable until then.
	 */
	public function maybe_repair_data() {
		if ( wp_doing_ajax() || (int) get_option( self::REPAIR_OPTION ) >= 1 || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		update_option( self::REPAIR_OPTION, 1 );

		global $wpdb;
		$cut = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- runs once per site.
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND CHAR_LENGTH(meta_value) >= %d",
				self::META_TEXT,
				79990 // Trimming can take a few characters off the old limit.
			)
		);

		$capped = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'any',
				'post_mime_type' => 'application/pdf',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- runs once per site.
					array(
						'key'     => self::META_PAGES,
						'value'   => 40,
						'compare' => '>=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		foreach ( array_unique( array_map( 'intval', array_merge( $capped, $cut ) ) ) as $pdf_id ) {
			delete_post_meta( $pdf_id, self::META_INDEXED );
		}

		$this->rebuild_posts( $this->posts_showing_embeds( array_keys( Flipset_Embeds::usage() ) ) );
	}

	/**
	 * Join the search-index meta onto search queries.
	 *
	 * @param string   $join  JOIN clause.
	 * @param WP_Query $query Query.
	 * @return string
	 */
	public function filter_posts_join( $join, $query ) {
		if ( ! $this->should_extend_search( $query ) ) {
			return $join;
		}

		global $wpdb;
		$key      = $this->search_meta_key( $query );
		$skip     = '';
		$excluded = array();
		if ( self::META_TEXT === $key ) {
			/**
			 * Filter: flipset/library_text_excluded_ids
			 *
			 * PDFs whose stored text the current reader's library search must not
			 * look at, for example documents they are not allowed to open. They
			 * can still be found by title.
			 *
			 * @since 1.5.0
			 *
			 * @param int[]    $ids   Attachment IDs. Default empty.
			 * @param WP_Query $query The library query.
			 */
			$excluded = array_values( array_filter( array_map( 'absint', (array) apply_filters( 'flipset/library_text_excluded_ids', array(), $query ) ) ) );
			if ( $excluded ) {
				$skip = ' AND flipset_search_idx.post_id NOT IN (' . implode( ', ', array_fill( 0, count( $excluded ), '%d' ) ) . ')';
			}
		}
		$join .= $wpdb->prepare(
			" LEFT JOIN {$wpdb->postmeta} AS flipset_search_idx ON ({$wpdb->posts}.ID = flipset_search_idx.post_id AND flipset_search_idx.meta_key = %s{$skip}) ", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- table names and a list of placeholders only.
			array_merge( array( $key ), $excluded )
		);
		return $join;
	}

	/**
	 * Rebuild the site-search text of every post that embeds a PDF, for an
	 * add-on that changed who may read it.
	 *
	 * @since 1.5.0
	 *
	 * @param int $attachment_id PDF attachment ID.
	 * @return void
	 */
	public static function reindex_pdf( $attachment_id ) {
		$seo = Flipset::instance()->seo ?? null;
		if ( $seo instanceof self ) {
			$seo->rebuild_posts_embedding( absint( $attachment_id ) );
		}
	}

	/**
	 * Also match the search term against the search-index meta.
	 *
	 * @param string   $search Search SQL.
	 * @param WP_Query $query  Query.
	 * @return string
	 */
	public function filter_posts_search( $search, $query ) {
		if ( '' === $search || ! $this->should_extend_search( $query ) ) {
			return $search;
		}

		global $wpdb;
		$pattern  = '/\(' . preg_quote( $wpdb->posts, '/' ) . '\.post_content LIKE (\'(?:[^\'\\\\]|\\\\.)*\')\)/';
		$replaced = preg_replace(
			$pattern,
			'($0 OR (flipset_search_idx.meta_value LIKE $1))',
			$search
		);

		return is_string( $replaced ) ? $replaced : $search;
	}

	/**
	 * Force DISTINCT on queries that join the search-index meta.
	 *
	 * @param string   $distinct DISTINCT clause.
	 * @param WP_Query $query    Query.
	 * @return string
	 */
	public function filter_posts_distinct( $distinct, $query ) {
		if ( $this->should_extend_search( $query ) ) {
			return 'DISTINCT';
		}
		return $distinct;
	}

	/**
	 * Print social-card meta tags for a singular post or attachment that has a PDF.
	 *
	 * @return void
	 */
	public function output_social_meta() {
		if ( is_admin() || ! $this->social_enabled() || $this->seo_plugin_handles_og() ) {
			return;
		}
		if ( ! is_singular() ) {
			return;
		}

		$url = $this->get_singular_pdf_image_url();
		if ( '' === $url ) {
			return;
		}

		$alt  = $this->get_singular_pdf_image_alt();
		$size = $this->get_singular_pdf_image_size();

		echo '<meta property="og:image" content="' . esc_url( $url ) . '" />' . "\n";
		if ( 0 === strpos( $url, 'https://' ) ) {
			echo '<meta property="og:image:secure_url" content="' . esc_url( $url ) . '" />' . "\n";
		}
		echo '<meta property="og:image:type" content="image/png" />' . "\n";
		if ( ! empty( $size['width'] ) ) {
			echo '<meta property="og:image:width" content="' . esc_attr( (string) $size['width'] ) . '" />' . "\n";
		}
		if ( ! empty( $size['height'] ) ) {
			echo '<meta property="og:image:height" content="' . esc_attr( (string) $size['height'] ) . '" />' . "\n";
		}
		if ( '' !== $alt ) {
			echo '<meta property="og:image:alt" content="' . esc_attr( $alt ) . '" />' . "\n";
		}
		echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
		echo '<meta name="twitter:image" content="' . esc_url( $url ) . '" />' . "\n";
		if ( '' !== $alt ) {
			echo '<meta name="twitter:image:alt" content="' . esc_attr( $alt ) . '" />' . "\n";
		}
	}

	/**
	 * Output Schema.org DigitalDocument JSON-LD structured data for Google Search.
	 */
	public function output_schema_jsonld() {
		if ( is_admin() || ! is_singular() ) {
			return;
		}

		$post = get_queried_object();
		// A password-protected page must not give its PDF away before the password is entered.
		if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
			return;
		}

		$pdf_ids = array();
		if ( 'attachment' === $post->post_type && 'application/pdf' === $post->post_mime_type ) {
			$pdf_ids[] = (int) $post->ID;
		} else {
			$pdf_ids = $this->find_pdf_ids_in_content( $post->post_content );
		}

		if ( empty( $pdf_ids ) ) {
			return;
		}

		$schemas = array();
		foreach ( $pdf_ids as $pdf_id ) {
			$url = wp_get_attachment_url( $pdf_id );
			if ( ! $url ) {
				continue;
			}
			$title = get_the_title( $pdf_id );
			if ( '' === $title ) {
				$title = wp_basename( $url );
			}
			$doc = array(
				'@context'       => 'https://schema.org',
				'@type'          => 'DigitalDocument',
				'name'           => $title,
				'url'            => $url,
				'encodingFormat' => 'application/pdf',
			);

			$pages = absint( get_post_meta( $pdf_id, self::META_PAGES, true ) );
			if ( $pages > 0 ) {
				$doc['numberOfPages'] = $pages;
			}

			$thumb_url = Flipset_Thumbnails::get_thumbnail_url( $pdf_id, 'large' );
			if ( $thumb_url ) {
				$doc['thumbnailUrl'] = $thumb_url;
			}

			$text = self::get_extracted_text( $pdf_id );
			if ( '' !== $text ) {
				$doc['description'] = wp_trim_words( $text, 35, '…' );
			}

			/**
			 * Filter: flipset/schema_digital_document
			 *
			 * Customize or extend the Schema.org DigitalDocument JSON-LD data.
			 *
			 * @param array $doc    Schema data array.
			 * @param int   $pdf_id PDF attachment post ID.
			 * @param int   $post_id Singular post ID embedding the PDF.
			 */
			$filtered = apply_filters( 'flipset/schema_digital_document', $doc, $pdf_id, (int) $post->ID );
			if ( is_array( $filtered ) ) {
				$schemas[] = $filtered;
			}
		}

		if ( empty( $schemas ) ) {
			return;
		}

		$json = count( $schemas ) === 1 ? $schemas[0] : $schemas;

		// The JSON sits inside a <script> element: JSON_HEX_* turns < > & ' "
		// into \uXXXX escapes so a stored title can never close the element.
		$encoded = wp_json_encode(
			$json,
			JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		);
		if ( ! is_string( $encoded ) || '' === $encoded ) {
			return;
		}

		printf(
			"<script type=\"application/ld+json\">\n%s\n</script>\n",
			$encoded // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON_HEX_* encoded for a script context.
		);
	}

	/**
	 * Yoast / Rank Math fallback when those plugins have no image yet.
	 *
	 * @param string $image Existing image URL.
	 * @return string
	 */
	public function filter_seo_image( $image ) {
		if ( ! empty( $image ) || ! $this->social_enabled() ) {
			return $image;
		}
		$url = $this->get_singular_pdf_image_url();
		return '' !== $url ? $url : $image;
	}

	/**
	 * Whether a query should also search the PDF text.
	 *
	 * @param WP_Query $query Query.
	 * @return bool
	 */
	private function should_extend_search( $query ) {
		if ( ! $query instanceof WP_Query ) {
			return false;
		}
		if ( $query->get( 'flipset_content_search' ) ) {
			return $this->indexing_enabled();
		}
		if ( is_admin() || ! $query->is_search() || ! $query->is_main_query() ) {
			return false;
		}
		return $this->indexing_enabled();
	}

	/**
	 * Site search indexes host posts via META_SEARCH. Library / Documents
	 * queries search the PDF attachment's extracted text instead.
	 *
	 * @param WP_Query $query Query.
	 * @return string
	 */
	private function search_meta_key( $query ) {
		if ( $query instanceof WP_Query && $query->get( 'flipset_content_search' ) ) {
			return self::META_TEXT;
		}
		return self::META_SEARCH;
	}

	/**
	 * Rebuild and store the combined PDF text for one post.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $content Post content.
	 */
	private function rebuild_post_index( $post_id, $content ) {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return;
		}

		if ( ! $this->indexing_enabled() ) {
			delete_post_meta( $post_id, self::META_SEARCH );
			return;
		}

		$ids  = $this->find_pdf_ids_for_post( $post_id, $content );
		$blob = '';
		foreach ( $ids as $pdf_id ) {
			$piece = self::get_extracted_text( $pdf_id );
			if ( '' !== $piece ) {
				$blob .= ' ' . $piece;
			}
		}
		$blob = trim( preg_replace( '/\s+/', ' ', $blob ) );
		$blob = $this->clip( $blob, self::MAX_INDEX );

		/**
		 * Filter: flipset/search_index
		 *
		 * Combined PDF text stored on a post/page for core search.
		 *
		 * @param string $blob    Combined plain text.
		 * @param int    $post_id Host post ID.
		 * @param int[]  $ids     Embedded PDF attachment IDs.
		 */
		$filtered = apply_filters( 'flipset/search_index', $blob, $post_id, $ids );
		if ( is_string( $filtered ) ) {
			$blob = $this->clip( $filtered, self::MAX_INDEX );
		}

		if ( '' === $blob ) {
			delete_post_meta( $post_id, self::META_SEARCH );
			return;
		}

		update_post_meta( $post_id, self::META_SEARCH, $blob );
	}

	/**
	 * Reindex every post that embeds the given PDF.
	 *
	 * @param int $attachment_id PDF attachment ID.
	 */
	private function rebuild_posts_embedding( $attachment_id ) {
		$url = wp_get_attachment_url( $attachment_id );
		if ( ! $url ) {
			return;
		}

		global $wpdb;
		$needles = array_unique(
			array_filter(
				array(
					$url,
					preg_replace( '#^https?:#i', '', $url ),
					wp_parse_url( $url, PHP_URL_PATH ),
				)
			)
		);

		// Page through matches instead of a flat LIMIT so a PDF embedded on more
		// than a handful of posts still gets every one reindexed. $max_rows is
		// a safety cap, not an expected ceiling, so a single stray PDF can't
		// run away on a very large site.
		$batch_size = 200;
		$max_rows   = 5000;

		$found = array();
		foreach ( $needles as $needle ) {
			$like      = '%' . $wpdb->esc_like( (string) $needle ) . '%';
			$cache_key = 'embed_posts_' . md5( $like );
			$rows      = wp_cache_get( $cache_key, 'flipset' );

			if ( false === $rows ) {
				$rows      = array();
				$offset    = 0;
				$row_total = 0;
				do {
					$page       = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off LIKE lookup of posts embedding this PDF; cached in the flipset group.
						$wpdb->prepare(
							"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','attachment','nav_menu_item') AND post_status IN ('publish','private','draft','pending') AND post_content LIKE %s LIMIT %d OFFSET %d",
							$like,
							$batch_size,
							$offset
						)
					);
					$page_total = is_array( $page ) ? count( $page ) : 0;
					if ( $page_total ) {
						$rows       = array_merge( $rows, $page );
						$row_total += $page_total;
					}
					$offset += $batch_size;
				} while ( $page_total === $batch_size && $row_total < $max_rows );

				wp_cache_set( $cache_key, $rows, 'flipset', HOUR_IN_SECONDS );
			}

			if ( is_array( $rows ) ) {
				$found = array_merge( $found, $rows );
			}
		}

		// Posts that show the PDF through a saved embed hold only the embed's ID.
		$embeds = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- LIKE across saved embed settings; runs when a PDF's text is stored.
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
				Flipset_Embeds::META_KEY,
				'%' . $wpdb->esc_like( (string) wp_parse_url( $url, PHP_URL_PATH ) ) . '%'
			)
		);

		$this->rebuild_posts( array_merge( $found, $this->posts_showing_embeds( $embeds ) ) );
	}

	/**
	 * Posts that show any of these saved embeds.
	 *
	 * @param int[] $embed_ids Saved embed IDs.
	 * @return int[]
	 */
	private function posts_showing_embeds( $embed_ids ) {
		if ( empty( $embed_ids ) ) {
			return array();
		}
		$usage = Flipset_Embeds::usage();
		$posts = array();
		foreach ( $embed_ids as $embed_id ) {
			$posts = array_merge( $posts, $usage[ (int) $embed_id ]['posts'] ?? array() );
		}
		return $posts;
	}

	/**
	 * Rebuild the search text of several posts.
	 *
	 * @param int[] $post_ids Post IDs.
	 */
	private function rebuild_posts( $post_ids ) {
		foreach ( array_unique( array_map( 'absint', $post_ids ) ) as $post_id ) {
			$post = get_post( $post_id );
			if ( $post instanceof WP_Post ) {
				$this->rebuild_post_index( $post_id, $post->post_content );
			}
		}
	}

	/**
	 * The PDF address a shortcode, block or widget shows: its own file, or that of its saved embed.
	 *
	 * @param mixed $atts Attributes.
	 * @return string Address, or an empty string.
	 */
	private function file_of( $atts ) {
		if ( ! is_array( $atts ) ) {
			return '';
		}
		// The file written in the page wins over the saved one, as in Flipset_Viewer::render_shortcode().
		if ( ! empty( $atts['file'] ) && is_string( $atts['file'] ) ) {
			return $atts['file'];
		}
		$saved = ! empty( $atts['id'] ) && is_scalar( $atts['id'] ) ? Flipset_Embeds::get( absint( $atts['id'] ) ) : null;
		return $saved && ! empty( $saved['file'] ) && is_string( $saved['file'] ) ? $saved['file'] : '';
	}

	/**
	 * Find PDF attachment IDs embedded in post content or page builder metadata.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $content Post content.
	 * @return int[]
	 */
	private function find_pdf_ids_for_post( $post_id, $content = '' ) {
		$urls = $this->extract_urls_from_content( $content );

		if ( $post_id ) {
			// Elementor builder support.
			$elementor_data = get_post_meta( $post_id, '_elementor_data', true );
			if ( is_string( $elementor_data ) && '' !== $elementor_data ) {
				$urls = array_merge( $urls, $this->extract_urls_from_elementor( $elementor_data ) );
				foreach ( Flipset_Embeds::ids_in( $elementor_data ) as $embed_id ) {
					$urls[] = $this->file_of( array( 'id' => $embed_id ) );
				}
			}

			// Beaver Builder support.
			$beaver_data = get_post_meta( $post_id, '_fl_builder_data', true );
			if ( is_array( $beaver_data ) || is_object( $beaver_data ) ) {
				$urls = array_merge( $urls, $this->extract_urls_from_beaver( $beaver_data ) );
			}
		}

		$ids = array();
		foreach ( $urls as $url ) {
			$id = $this->url_to_attachment_id( html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ) );
			if ( $id ) {
				$ids[] = $id;
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Attachment IDs of the PDFs embedded in some post content.
	 *
	 * @param string $content Post content.
	 * @return int[]
	 */
	private function find_pdf_ids_in_content( $content ) {
		return $this->find_pdf_ids_for_post( 0, $content );
	}

	/**
	 * Extract PDF URLs from post_content (shortcodes + Gutenberg blocks).
	 *
	 * @param string $content Post content.
	 * @return string[]
	 */
	private function extract_urls_from_content( $content ) {
		if ( ! is_string( $content ) || '' === $content ) {
			return array();
		}

		$urls = array();

		// Check shortcodes: [flipset] and [flipset_viewer].
		$shortcode_tags = array( 'flipset', 'flipset_viewer' );
		foreach ( $shortcode_tags as $tag ) {
			if ( function_exists( 'has_shortcode' ) && has_shortcode( $content, $tag ) ) {
				$pattern = get_shortcode_regex( array( $tag ) );
				if ( preg_match_all( '/' . $pattern . '/s', $content, $matches, PREG_SET_ORDER ) ) {
					foreach ( $matches as $shortcode ) {
						$urls[] = $this->file_of( shortcode_parse_atts( $shortcode[3] ) );
					}
				}
			}
		}

		// Check Gutenberg blocks with parse_blocks if available.
		if ( function_exists( 'parse_blocks' ) && has_block( 'flipset/viewer', $content ) ) {
			$blocks = parse_blocks( $content );
			$this->extract_block_urls( $blocks, $urls );
		} elseif ( preg_match_all( '/<!--\s+wp:flipset\/viewer\s+(\{.*?\})\s+\/?-->/s', $content, $blocks ) ) {
			// Fallback regex for block comments.
			foreach ( $blocks[1] as $json ) {
				$urls[] = $this->file_of( json_decode( $json, true ) );
			}
		}

		return array_values( array_filter( $urls ) );
	}

	/**
	 * Recursively extract file URLs from parsed Gutenberg blocks.
	 *
	 * @param array    $blocks Parsed blocks.
	 * @param string[] $urls   Collected URLs.
	 */
	private function extract_block_urls( $blocks, &$urls ) {
		if ( ! is_array( $blocks ) ) {
			return;
		}
		foreach ( $blocks as $block ) {
			if ( isset( $block['blockName'] ) && 'flipset/viewer' === $block['blockName'] ) {
				$urls[] = $this->file_of( $block['attrs'] ?? array() );
			}
			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$this->extract_block_urls( $block['innerBlocks'], $urls );
			}
		}
	}

	/**
	 * Extract PDF URLs from Elementor data JSON.
	 *
	 * @param string $elementor_json Elementor data as a JSON string.
	 * @return string[]
	 */
	private function extract_urls_from_elementor( $elementor_json ) {
		$data = json_decode( $elementor_json, true );
		if ( ! is_array( $data ) ) {
			return array();
		}
		$urls = array();
		$this->walk_elementor_elements( $data, $urls );
		return $urls;
	}

	/**
	 * Walk Elementor elements array.
	 *
	 * @param array    $elements Elementor elements.
	 * @param string[] $urls Collected URLs, passed by reference.
	 */
	private function walk_elementor_elements( $elements, &$urls ) {
		if ( ! is_array( $elements ) ) {
			return;
		}
		foreach ( $elements as $element ) {
			if ( isset( $element['widgetType'] ) && 'flipset-viewer' === $element['widgetType'] ) {
				if ( ! empty( $element['settings']['file']['url'] ) ) {
					$urls[] = (string) $element['settings']['file']['url'];
				}
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$this->walk_elementor_elements( $element['elements'], $urls );
			}
		}
	}

	/**
	 * Extract PDF URLs from Beaver Builder data.
	 *
	 * @param array|object $beaver_data Beaver Builder layout data.
	 * @return string[]
	 */
	private function extract_urls_from_beaver( $beaver_data ) {
		$urls  = array();
		$nodes = is_object( $beaver_data ) ? (array) $beaver_data : $beaver_data;
		if ( ! is_array( $nodes ) ) {
			return $urls;
		}
		foreach ( $nodes as $node ) {
			if ( is_object( $node ) && isset( $node->type ) && 'module' === $node->type && isset( $node->settings->file ) ) {
				if ( ! empty( $node->settings->file ) && is_string( $node->settings->file ) ) {
					$urls[] = $node->settings->file;
				}
			}
		}
		return $urls;
	}

	/**
	 * Resolve a file URL to a Media Library attachment ID.
	 *
	 * @param string $url File URL.
	 * @return int
	 */
	private function url_to_attachment_id( $url ) {
		// Delegate to the shared helper in Flipset_Compat so the URL-to-ID
		// resolution logic lives in exactly one place.
		return Flipset_Compat::attachment_id_from_url( $url );
	}

	/**
	 * Thumbnail URL for the PDF of the current singular view.
	 *
	 * @return string
	 */
	private function get_singular_pdf_image_url() {
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
			return '';
		}

		if ( 'attachment' === $post->post_type && 'application/pdf' === $post->post_mime_type ) {
			return (string) Flipset_Thumbnails::get_thumbnail_url( $post->ID, 'large' );
		}

		$ids = $this->find_pdf_ids_for_post( $post->ID, $post->post_content );
		if ( empty( $ids ) ) {
			return '';
		}

		$url = Flipset_Thumbnails::get_thumbnail_url( $ids[0], 'large' );

		/**
		 * Filter: flipset/og_image
		 *
		 * Social-card image URL for a singular post that embeds a PDF.
		 *
		 * @param string $url     Image URL or empty.
		 * @param int    $post_id Host post ID.
		 * @param int    $pdf_id  First embedded PDF attachment ID.
		 */
		$filtered = apply_filters( 'flipset/og_image', $url, (int) $post->ID, (int) $ids[0] );
		return is_string( $filtered ) ? $filtered : (string) $url;
	}

	/**
	 * Alt text for the social-card image: the PDF's title.
	 *
	 * @return string
	 */
	private function get_singular_pdf_image_alt() {
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return '';
		}
		$ids = $this->find_pdf_ids_for_post( $post->ID, $post->post_content );
		if ( empty( $ids ) && 'attachment' === $post->post_type ) {
			$ids = array( (int) $post->ID );
		}
		if ( empty( $ids ) ) {
			return '';
		}
		$title = get_the_title( $ids[0] );
		return is_string( $title ) ? $title : '';
	}

	/**
	 * Width and height of the PDF thumbnail used as the social-card image.
	 *
	 * @return array{width:int,height:int}
	 */
	private function get_singular_pdf_image_size() {
		$post = get_queried_object();
		$out  = array(
			'width'  => 0,
			'height' => 0,
		);
		if ( ! $post instanceof WP_Post ) {
			return $out;
		}
		$pdf_id = 0;
		if ( 'attachment' === $post->post_type ) {
			$pdf_id = (int) $post->ID;
		} else {
			$ids    = $this->find_pdf_ids_for_post( $post->ID, $post->post_content );
			$pdf_id = empty( $ids ) ? 0 : (int) $ids[0];
		}
		$thumb_id = Flipset_Thumbnails::get_thumbnail_id( $pdf_id );
		if ( ! $thumb_id ) {
			return $out;
		}
		$meta = wp_get_attachment_metadata( $thumb_id );
		if ( is_array( $meta ) ) {
			$out['width']  = isset( $meta['width'] ) ? absint( $meta['width'] ) : 0;
			$out['height'] = isset( $meta['height'] ) ? absint( $meta['height'] ) : 0;
		}
		return $out;
	}

	/**
	 * Strip markup and extra whitespace from extracted text and clip it.
	 *
	 * @param string $raw Incoming text.
	 * @return string
	 */
	private function sanitize_extracted_text( $raw ) {
		$raw = wp_check_invalid_utf8( $raw );
		$raw = wp_strip_all_tags( $raw );
		$raw = preg_replace( '/[ \t]+/', ' ', $raw );
		$raw = preg_replace( '/\n{3,}/', "\n\n", (string) $raw );
		$raw = trim( (string) $raw );
		return $this->clip( $raw, self::max_chars() );
	}

	/**
	 * Cut text to a maximum number of characters.
	 *
	 * @param string $text Text.
	 * @param int    $max  Max characters.
	 * @return string
	 */
	private function clip( $text, $max ) {
		$max = absint( $max );
		if ( $max < 1 ) {
			return '';
		}
		if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
			if ( mb_strlen( $text, 'UTF-8' ) > $max ) {
				return mb_substr( $text, 0, $max, 'UTF-8' );
			}
			return $text;
		}
		if ( strlen( $text ) > $max ) {
			return substr( $text, 0, $max );
		}
		return $text;
	}

	/**
	 * Maximum number of characters stored per PDF.
	 *
	 * @return int
	 */
	public static function max_chars() {
		$max = absint( apply_filters( 'flipset/extracted_text_max_chars', self::MAX_CHARS ) );
		return $max > 0 ? $max : self::MAX_CHARS;
	}

	/**
	 * Whether PDF text indexing is turned on in the settings.
	 *
	 * @return bool
	 */
	private function indexing_enabled() {
		$settings = get_option( 'flipset_settings', array() );
		return ! isset( $settings['index_pdf_text'] ) || ! empty( $settings['index_pdf_text'] );
	}

	/**
	 * Whether social-card meta output is turned on in the settings.
	 *
	 * @return bool
	 */
	private function social_enabled() {
		$settings = get_option( 'flipset_settings', array() );
		return ! isset( $settings['social_preview'] ) || ! empty( $settings['social_preview'] );
	}

	/**
	 * Whether an SEO plugin already prints social-card meta.
	 *
	 * @return bool
	 */
	private function seo_plugin_handles_og() {
		return defined( 'WPSEO_VERSION' )                       // Yoast SEO.
			|| defined( 'RANK_MATH_VERSION' )                   // Rank Math.
			|| defined( 'SEOPRESS_VERSION' )                    // SEOPress.
			|| defined( 'AIOSEO_VERSION' )                      // All in One SEO.
			|| defined( 'SLIM_SEO_VER' )                        // Slim SEO.
			|| defined( 'SCHEMA_PRO_VERSION' )                  // Schema Pro.
			|| class_exists( '\The_SEO_Framework\Load' )        // The SEO Framework.
			|| class_exists( 'BSF_AIOSRS_Pro' );                // Schema & Structured Data for WP.
	}
}
