<?php
/**
 * Flipset_Terms
 *
 * Categories and tags for the PDFs in the Media Library. The gallery can list
 * and filter by them; nothing else on the site changes.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the PDF category and tag taxonomies and reads their slugs.
 */
class Flipset_Terms {

	const CATEGORY = 'flipset_category';

	const TAG = 'flipset_tag';

	/**
	 * Most slugs read from a category or tag attribute.
	 */
	const MAX_SLUGS = 50;

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_action( 'init', array( $this, 'register' ), 5 );
		add_filter( 'attachment_fields_to_edit', array( $this, 'limit_fields' ), 10, 2 );
		add_action( 'add_meta_boxes_attachment', array( $this, 'limit_meta_boxes' ) );
	}

	/**
	 * Register both taxonomies on attachments. They have no front-end archives.
	 */
	public function register() {
		register_taxonomy(
			self::CATEGORY,
			'attachment',
			array_merge(
				$this->shared_args(),
				array(
					'hierarchical' => true,
					'labels'       => array(
						'name'          => __( 'PDF Categories', 'flipset' ),
						'singular_name' => __( 'PDF Category', 'flipset' ),
						'menu_name'     => __( 'PDF Categories', 'flipset' ),
						'all_items'     => __( 'All PDF Categories', 'flipset' ),
						'edit_item'     => __( 'Edit PDF Category', 'flipset' ),
						'add_new_item'  => __( 'Add New PDF Category', 'flipset' ),
						'search_items'  => __( 'Search PDF Categories', 'flipset' ),
						'not_found'     => __( 'No PDF categories found.', 'flipset' ),
					),
				)
			)
		);

		register_taxonomy(
			self::TAG,
			'attachment',
			array_merge(
				$this->shared_args(),
				array(
					'hierarchical' => false,
					'labels'       => array(
						'name'          => __( 'PDF Tags', 'flipset' ),
						'singular_name' => __( 'PDF Tag', 'flipset' ),
						'menu_name'     => __( 'PDF Tags', 'flipset' ),
						'all_items'     => __( 'All PDF Tags', 'flipset' ),
						'edit_item'     => __( 'Edit PDF Tag', 'flipset' ),
						'add_new_item'  => __( 'Add New PDF Tag', 'flipset' ),
						'search_items'  => __( 'Search PDF Tags', 'flipset' ),
						'not_found'     => __( 'No PDF tags found.', 'flipset' ),
					),
				)
			)
		);
	}

	/**
	 * Arguments both taxonomies share.
	 *
	 * @return array
	 */
	private function shared_args() {
		return array(
			'public'                => false,
			'show_ui'               => true,
			'show_in_nav_menus'     => false,
			'show_tagcloud'         => false,
			'show_in_rest'          => true,
			'show_admin_column'     => true,
			'query_var'             => false,
			'rewrite'               => false,
			// Attachments have the status "inherit", which the default count callback skips.
			'update_count_callback' => '_update_generic_term_count',
			'capabilities'          => array(
				'manage_terms' => 'manage_categories',
				'edit_terms'   => 'manage_categories',
				'delete_terms' => 'manage_categories',
				'assign_terms' => 'upload_files',
			),
		);
	}

	/**
	 * Keep the two fields off images and other files in the media window.
	 *
	 * @param array   $fields Form fields.
	 * @param WP_Post $post   Attachment.
	 * @return array
	 */
	public function limit_fields( $fields, $post ) {
		if ( ! $post || 'application/pdf' !== $post->post_mime_type ) {
			unset( $fields[ self::CATEGORY ], $fields[ self::TAG ] );
		}
		return $fields;
	}

	/**
	 * Keep the two boxes off the edit screen of images and other files.
	 *
	 * @param WP_Post $post Attachment.
	 */
	public function limit_meta_boxes( $post ) {
		if ( ! $post || 'application/pdf' !== $post->post_mime_type ) {
			remove_meta_box( self::CATEGORY . 'div', 'attachment', 'side' );
			remove_meta_box( 'tagsdiv-' . self::TAG, 'attachment', 'side' );
		}
	}

	/**
	 * Read term slugs from an attribute: "reports, annual-2025" or an array.
	 *
	 * @param mixed $value Raw attribute value.
	 * @return string[] Unique slugs, at most MAX_SLUGS.
	 */
	public static function parse_slugs( $value ) {
		if ( is_array( $value ) ) {
			$parts = $value;
		} elseif ( is_scalar( $value ) ) {
			$parts = explode( ',', (string) $value );
		} else {
			$parts = array();
		}

		$slugs = array();
		foreach ( $parts as $part ) {
			if ( ! is_scalar( $part ) ) {
				continue;
			}
			$slug = sanitize_title( trim( (string) $part ) );
			if ( '' !== $slug && ! in_array( $slug, $slugs, true ) ) {
				$slugs[] = $slug;
			}
			if ( count( $slugs ) >= self::MAX_SLUGS ) {
				break;
			}
		}
		return $slugs;
	}
}
