<?php
/**
 * Flipset_Admin_Data
 *
 * Counts and recent-PDF lists that several Flipset admin screens show.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts and recent-PDF lists that several Flipset admin screens show.
 */
class Flipset_Admin_Data {

	/**
	 * URL of the newest PDF in the Media Library.
	 *
	 * @return string URL, or an empty string when there is no PDF.
	 */
	public static function get_latest_pdf_url() {
		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'application/pdf',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( empty( $query->posts ) ) {
			return '';
		}
		$url = wp_get_attachment_url( (int) $query->posts[0] );
		return $url ? $url : '';
	}

	/**
	 * Most recently uploaded PDFs for the dashboard picker.
	 *
	 * @param int $limit Number of attachments.
	 * @return array<int,array{id:int,url:string,title:string,thumb:string}>
	 */
	public static function get_recent_pdfs( $limit = 4 ) {
		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'application/pdf',
				'posts_per_page' => max( 1, absint( $limit ) ),
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$items = array();
		foreach ( $query->posts as $id ) {
			$id  = (int) $id;
			$url = wp_get_attachment_url( $id );
			if ( ! $url ) {
				continue;
			}
			$title = get_the_title( $id );
			if ( '' === $title ) {
				$title = wp_basename( $url );
			}
			$items[] = array(
				'id'    => $id,
				'url'   => $url,
				'title' => $title,
				'thumb' => Flipset_Thumbnails::get_thumbnail_url( $id, 'thumbnail' ),
			);
		}

		return $items;
	}

	/**
	 * Who can open a PDF, for the lists in the admin area.
	 *
	 * @param int $id Attachment ID.
	 * @return array{label:string,state:string,hint:string,url:string}
	 */
	public static function document_access( $id ) {
		$access = array(
			'label' => __( 'Everyone', 'flipset' ),
			'state' => 'empty',
			'hint'  => __( 'Anyone who can see the page, or knows the address of the file.', 'flipset' ),
			'url'   => '',
		);

		/**
		 * Filter: flipset/document_access. Documented in docs/HOOKS.md.
		 *
		 * @param array $access { label, state, hint, url }.
		 * @param int   $id     Attachment ID.
		 */
		return array_merge( $access, (array) apply_filters( 'flipset/document_access', $access, (int) $id ) );
	}

	/**
	 * Number of PDFs in the Media Library.
	 *
	 * @return int
	 */
	public static function count_pdfs() {
		// wp_count_attachments() is keyed by MIME type (plus 'trash'), not by
		// post_status, so it can't be read with ->inherit. A direct query also
		// avoids a cached value going stale when a PDF is added or deleted.
		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'application/pdf',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		return (int) $query->found_posts;
	}

	/**
	 * Number of posts and pages that embed Flipset, cached for five minutes.
	 *
	 * @return int
	 */
	public static function count_embeds() {
		$cached = wp_cache_get( 'embed_count', 'flipset' );
		if ( false !== $cached ) {
			return (int) $cached;
		}

		global $wpdb;

		$like_shortcode = '%' . $wpdb->esc_like( '[flipset' ) . '%';
		$like_block     = '%' . $wpdb->esc_like( 'wp:flipset/' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- LIKE across post_content is not available via WP_Query; result is cached.
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private') AND post_type IN ('post','page') AND (post_content LIKE %s OR post_content LIKE %s)",
				$like_shortcode,
				$like_block
			)
		);

		wp_cache_set( 'embed_count', $count, 'flipset', 5 * MINUTE_IN_SECONDS );

		return $count;
	}
}
