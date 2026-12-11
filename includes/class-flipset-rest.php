<?php
/**
 * Read-only REST endpoint for the PDF library.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GET /wp-json/flipset/v1/library: the public part of the PDF gallery as JSON. Off unless the
 * flipset/rest_library filter returns true.
 */
class Flipset_REST {

	const ROUTE_NAMESPACE = 'flipset/v1';

	/** Option naming the current generation of the cache; deleting it drops every cached page. */
	const STAMP = 'flipset_rest_stamp';

	/**
	 * Hook registrations.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );

		// Anything that can change what the list shows starts a new cache generation.
		add_action( 'clean_post_cache', array( $this, 'flush' ) );
		add_action( 'clean_term_cache', array( $this, 'flush' ) );
		add_action( 'set_object_terms', array( $this, 'flush' ) );
		add_action( 'deleted_term_relationships', array( $this, 'flush' ) );
		add_action( 'added_post_meta', array( $this, 'flush_on_meta' ), 10, 3 );
		add_action( 'updated_post_meta', array( $this, 'flush_on_meta' ), 10, 3 );
		add_action( 'deleted_post_meta', array( $this, 'flush_on_meta' ), 10, 3 );
	}

	/**
	 * Register the route, if the site asked for it.
	 *
	 * @return void
	 */
	public function register_routes() {
		/**
		 * Filter: flipset/rest_library
		 *
		 * Return true to publish the read-only library endpoint.
		 *
		 * @param bool $enabled Default false.
		 */
		if ( ! apply_filters( 'flipset/rest_library', false ) ) {
			return;
		}

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/library',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_library' ),
				// Public on purpose: it only returns what an anonymous visitor may see.
				'permission_callback' => '__return_true',
				'args'                => array(
					'page'     => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
					'per_page' => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 48,
						'default' => 12,
					),
					'search'   => array(
						'type'      => 'string',
						'maxLength' => 100,
						'default'   => '',
					),
					'category' => array(
						'type'    => 'string',
						'default' => '',
					),
					'tag'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'orderby'  => array(
						'type'    => 'string',
						'enum'    => array( 'date', 'title', 'modified' ),
						'default' => 'date',
					),
					'order'    => array(
						'type'    => 'string',
						'enum'    => array( 'asc', 'desc' ),
						'default' => 'desc',
					),
				),
			)
		);
	}

	/**
	 * Answer one request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_library( $request ) {
		$args = array(
			'page'     => (int) $request['page'],
			'per_page' => (int) $request['per_page'],
			'search'   => sanitize_text_field( (string) $request['search'] ),
			'orderby'  => (string) $request['orderby'],
			'order'    => strtoupper( (string) $request['order'] ),
		);

		$empty = false;
		foreach ( array(
			'category' => Flipset_Terms::CATEGORY,
			'tag'      => Flipset_Terms::TAG,
		) as $name => $taxonomy ) {
			$asked         = Flipset_Terms::parse_slugs( (string) $request[ $name ] );
			$args[ $name ] = $this->existing_slugs( $asked, $taxonomy );
			// Asking only for terms that do not exist matches nothing, not everything.
			$empty = $empty || ( ! empty( $asked ) && empty( $args[ $name ] ) );
		}

		if ( $empty ) {
			return $this->respond( array(), 0, 0 );
		}

		// Only anonymous, unsearched pages are cached: a visitor cannot fill the database with
		// made-up searches, and nothing filtered for a signed-in user is ever handed to others.
		$key = '';
		if ( '' === $args['search'] && ! is_user_logged_in() ) {
			$key    = 'flipset_rest_' . md5( (string) wp_json_encode( array( $this->stamp(), determine_locale(), $args ) ) );
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				return $this->respond( $cached['items'], $cached['total'], $cached['pages'] );
			}
		}

		$result = Flipset::instance()->library->public_page( $args );
		if ( '' !== $key && ! empty( $result['items'] ) ) {
			set_transient( $key, $result, HOUR_IN_SECONDS );
		}

		return $this->respond( $result['items'], $result['total'], $result['pages'] );
	}

	/**
	 * Drop every cached page.
	 *
	 * @return void
	 */
	public function flush() {
		if ( false !== get_option( self::STAMP ) ) {
			delete_option( self::STAMP );
		}
	}

	/**
	 * Flush when the meta that changed is one the list is built from.
	 *
	 * @param int|int[] $meta_id  Meta row ID or IDs.
	 * @param int       $post_id  Post ID.
	 * @param string    $meta_key Meta key.
	 * @return void
	 */
	public function flush_on_meta( $meta_id, $post_id, $meta_key ) {
		unset( $meta_id, $post_id );
		if ( 0 === strpos( (string) $meta_key, '_flipset_' ) || in_array( $meta_key, array( '_wp_attached_file', '_wp_attachment_metadata' ), true ) ) {
			$this->flush();
		}
	}

	/**
	 * The current cache generation.
	 *
	 * @return string
	 */
	private function stamp() {
		$stamp = get_option( self::STAMP );
		if ( ! $stamp ) {
			$stamp = uniqid( '', true );
			update_option( self::STAMP, $stamp );
		}
		return (string) $stamp;
	}

	/**
	 * Of the slugs asked for, the ones that are real terms, in a stable order.
	 *
	 * @param string[] $slugs    Slugs.
	 * @param string   $taxonomy Taxonomy.
	 * @return string[]
	 */
	private function existing_slugs( $slugs, $taxonomy ) {
		if ( empty( $slugs ) ) {
			return array();
		}
		$found = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'slug'       => $slugs,
				'hide_empty' => false,
				'fields'     => 'id=>slug',
			)
		);
		if ( ! is_array( $found ) ) {
			return array();
		}
		$found = array_values( $found );
		sort( $found );
		return $found;
	}

	/**
	 * Wrap the items with the same total headers core's endpoints send.
	 *
	 * @param array $items Items.
	 * @param int   $total Matching PDFs.
	 * @param int   $pages Number of pages.
	 * @return WP_REST_Response
	 */
	private function respond( $items, $total, $pages ) {
		$response = new WP_REST_Response( $items );
		$response->header( 'X-WP-Total', (string) (int) $total );
		$response->header( 'X-WP-TotalPages', (string) (int) $pages );
		return $response;
	}
}
