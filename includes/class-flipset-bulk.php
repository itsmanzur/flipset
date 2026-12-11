<?php
/**
 * Bulk actions on the My PDFs screen.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Change categories, tags or gallery visibility of several PDFs at once.
 */
class Flipset_Bulk {

	/** Most PDFs one request may change. */
	const MAX_ITEMS = 200;

	/**
	 * Hook registrations.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'wp_ajax_flipset_bulk_pdfs', array( $this, 'ajax_apply' ) );
	}

	/**
	 * AJAX: apply one bulk action.
	 *
	 * @return void
	 */
	public function ajax_apply() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		$ids    = isset( $_POST['ids'] ) ? Flipset_Library::parse_ids( sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) : array();
		$what   = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : '';
		$value  = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '';
		$result = $this->apply( $ids, $what, $value );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( $result );
	}

	/**
	 * Apply an action to the PDFs the current user may edit. Anything else in the list is skipped.
	 *
	 * @param int[]  $ids   Attachment IDs.
	 * @param string $what  category_add, category_new, category_remove, tag_add, tag_remove, hide or show.
	 * @param string $value Category ID, new category name, or comma-separated tag names.
	 * @return array|WP_Error { message: string, rows: array, category: array|null }
	 */
	public function apply( $ids, $what, $value = '' ) {
		$ids = array_slice( array_map( 'absint', (array) $ids ), 0, self::MAX_ITEMS );
		$ids = array_values( array_filter( $ids, array( $this, 'can_change' ) ) );
		if ( empty( $ids ) ) {
			return new WP_Error( 'flipset_bulk_none', __( 'None of the selected files can be changed.', 'flipset' ) );
		}

		$value    = trim( (string) $value );
		$taxonomy = '';
		$terms    = array();
		$created  = null;

		switch ( $what ) {
			case 'hide':
			case 'show':
				break;

			case 'category_new':
				$created = $this->new_category( $value );
				if ( is_wp_error( $created ) ) {
					return $created;
				}
				$taxonomy = Flipset_Terms::CATEGORY;
				$terms    = array( $created['id'] );
				break;

			case 'category_add':
			case 'category_remove':
				$term = get_term( absint( $value ), Flipset_Terms::CATEGORY );
				if ( ! $term || is_wp_error( $term ) ) {
					return new WP_Error( 'flipset_bulk_category', __( 'Choose a category.', 'flipset' ) );
				}
				$taxonomy = Flipset_Terms::CATEGORY;
				$terms    = array( (int) $term->term_id );
				break;

			case 'tag_add':
			case 'tag_remove':
				$taxonomy = Flipset_Terms::TAG;
				$terms    = array_values( array_filter( array_map( 'trim', explode( ',', $value ) ), 'strlen' ) );
				if ( empty( $terms ) ) {
					return new WP_Error( 'flipset_bulk_tag', __( 'Type at least one tag.', 'flipset' ) );
				}
				break;

			default:
				return new WP_Error( 'flipset_bulk_action', __( 'Choose an action.', 'flipset' ) );
		}

		$remove = in_array( $what, array( 'category_remove', 'tag_remove' ), true );
		if ( $remove && Flipset_Terms::TAG === $taxonomy ) {
			// wp_remove_object_terms() takes term IDs, or slugs it can find by name.
			$found = array();
			foreach ( $terms as $name ) {
				$term = get_term_by( 'name', $name, $taxonomy );
				if ( $term ) {
					$found[] = (int) $term->term_id;
				}
			}
			$terms = $found;
		}

		foreach ( $ids as $id ) {
			if ( 'hide' === $what || 'show' === $what ) {
				Flipset_Library::set_hidden( $id, 'hide' === $what );
			} elseif ( $remove ) {
				if ( ! empty( $terms ) ) {
					wp_remove_object_terms( $id, $terms, $taxonomy );
				}
			} else {
				wp_set_object_terms( $id, $terms, $taxonomy, true );
			}
		}

		$rows = array();
		foreach ( $ids as $id ) {
			$categories  = get_the_terms( $id, Flipset_Terms::CATEGORY );
			$rows[ $id ] = array(
				'categories' => is_array( $categories ) ? html_entity_decode( implode( ', ', wp_list_pluck( $categories, 'name' ) ), ENT_QUOTES, 'UTF-8' ) : '',
				'hidden'     => Flipset_Library::is_hidden( $id ),
			);
		}

		return array(
			/* translators: %s: number of PDFs. */
			'message'  => sprintf( _n( '%s PDF updated.', '%s PDFs updated.', count( $ids ), 'flipset' ), number_format_i18n( count( $ids ) ) ),
			'rows'     => $rows,
			'category' => $created,
		);
	}

	/**
	 * Whether the current user may change this attachment as a PDF.
	 *
	 * @param int $id Attachment ID.
	 * @return bool
	 */
	public function can_change( $id ) {
		return $id > 0
			&& 'attachment' === get_post_type( $id )
			&& 'application/pdf' === get_post_mime_type( $id )
			&& current_user_can( 'edit_post', $id );
	}

	/**
	 * Find or create a category by name.
	 *
	 * @param string $name Category name.
	 * @return array|WP_Error { id: int, name: string }
	 */
	private function new_category( $name ) {
		if ( '' === $name ) {
			return new WP_Error( 'flipset_bulk_category', __( 'Type a name for the new category.', 'flipset' ) );
		}
		$taxonomy = get_taxonomy( Flipset_Terms::CATEGORY );
		if ( ! $taxonomy || ! current_user_can( $taxonomy->cap->manage_terms ) ) {
			return new WP_Error( 'flipset_bulk_category', __( 'You are not allowed to create categories.', 'flipset' ) );
		}

		$existing = term_exists( $name, Flipset_Terms::CATEGORY, 0 );
		$term     = $existing ? $existing : wp_insert_term( $name, Flipset_Terms::CATEGORY );
		if ( is_wp_error( $term ) ) {
			return $term;
		}
		return array(
			'id'   => (int) $term['term_id'],
			'name' => $name,
		);
	}
}
