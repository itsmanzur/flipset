<?php
/**
 * Fires only when the user clicks "Delete" on the Plugins screen —
 * never on simple deactivation. Removes the options this plugin created, on
 * every site of a network.
 *
 * @package Flipset
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove what Flipset stored on the current site.
 *
 * @return void
 */
function flipset_uninstall_site() {
	global $wpdb;

	delete_option( 'flipset_settings' );
	delete_option( 'flipset_welcome_seen' );
	delete_option( 'flipset_review' );
	delete_option( 'flipset_rest_stamp' );
	delete_option( 'flipset_data_repaired' );
	delete_transient( 'flipset_embed_usage' );
	delete_option( 'flipset_fresh_install' );
	delete_transient( 'flipset_activation_redirect' );

	// Remembered Vimeo cover addresses (Flipset Video block): one transient per video.
	$flipset_cover_rows = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_transient_flipset_vimeo_cover_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off uninstall cleanup.
	foreach ( $flipset_cover_rows as $flipset_cover_row ) {
		delete_transient( substr( $flipset_cover_row, strlen( '_transient_' ) ) );
	}

	// Thumbnails are real image attachments parented to the PDF; the meta key
	// holding their IDs is about to be wiped, so delete the attachments first.
	$flipset_thumbnail_ids = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_flipset_thumbnail_id'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off uninstall cleanup.
	if ( ! empty( $flipset_thumbnail_ids ) ) {
		foreach ( $flipset_thumbnail_ids as $flipset_thumbnail_id ) {
			$flipset_thumbnail_id = absint( $flipset_thumbnail_id );
			if ( $flipset_thumbnail_id ) {
				wp_delete_attachment( $flipset_thumbnail_id, true );
			}
		}
	}

	// Delete flipset_embed posts and their meta.
	$flipset_embed_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'flipset_embed'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off uninstall cleanup.
	if ( ! empty( $flipset_embed_ids ) ) {
		foreach ( $flipset_embed_ids as $flipset_embed_id ) {
			wp_delete_post( absint( $flipset_embed_id ), true );
		}
	}

	// PDF categories and tags. The plugin is not loaded here, so register the taxonomies to delete their terms.
	foreach ( array( 'flipset_category', 'flipset_tag' ) as $flipset_taxonomy ) {
		register_taxonomy( $flipset_taxonomy, 'attachment' );
		$flipset_term_ids = get_terms(
			array(
				'taxonomy'   => $flipset_taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		if ( is_array( $flipset_term_ids ) ) {
			foreach ( $flipset_term_ids as $flipset_term_id ) {
				wp_delete_term( $flipset_term_id, $flipset_taxonomy );
			}
		}
	}
	delete_option( 'flipset_category_children' );

	delete_post_meta_by_key( '_flipset_extracted_text' );
	delete_post_meta_by_key( '_flipset_extracted_pages' );
	delete_post_meta_by_key( '_flipset_text_indexed' );
	delete_post_meta_by_key( '_flipset_search_index' );
	delete_post_meta_by_key( '_flipset_pdf_tagged' );
	delete_post_meta_by_key( '_flipset_a11y_checked' );
	delete_post_meta_by_key( '_flipset_pdf_locked' );
	delete_post_meta_by_key( '_flipset_thumbnail_id' );
	delete_post_meta_by_key( '_flipset_cover_id' ); // The images stay in the Media Library; only the link is removed.
	delete_post_meta_by_key( '_flipset_embed_config' );
	delete_post_meta_by_key( '_flipset_sample' );
	delete_post_meta_by_key( '_flipset_switch_backup' );
	delete_post_meta_by_key( '_flipset_switch_hash' );
	delete_post_meta_by_key( '_flipset_library_hidden' );
}

if ( is_multisite() ) {
	$flipset_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $flipset_sites as $flipset_site_id ) {
		switch_to_blog( $flipset_site_id );
		flipset_uninstall_site();
		restore_current_blog();
	}
} else {
	flipset_uninstall_site();
}

// User meta is shared by the whole network, so once is enough.
delete_metadata( 'user', 0, 'flipset_welcome_dismissed', '', true );
delete_metadata( 'user', 0, 'flipset_library_notice_dismissed', '', true );
