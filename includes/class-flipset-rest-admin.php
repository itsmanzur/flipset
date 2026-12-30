<?php
/**
 * REST routes for people who manage the site: saved embeds and PDF documents.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Routes under /wp-json/flipset/v1/ that need a signed-in user with the right capability:
 *
 * - /embeds and /embeds/{id}: list, read, create, change and delete saved embeds (manage_options,
 *   the same as the Saved Embeds screen).
 * - /documents and /documents/{id}: list and read the site's PDFs with Flipset's data, and change
 *   their gallery visibility, categories and tags (upload_files, and edit_post for one PDF).
 *
 * Every route checks permission in its permission_callback, before anything is read. Requests sign
 * in the way the rest of the WordPress REST API does: a cookie with a REST nonce, or an
 * application password.
 */
class Flipset_REST_Admin {

	/** Settings of a saved embed, as the REST API names them. */
	const EMBED_FIELDS = array( 'file', 'title', 'width', 'height', 'theme', 'page', 'view', 'hide', 'loading', 'hash', 'resume', 'poster', 'direction', 'autoflip', 'lightbox', 'label', 'autoflip_loop', 'download', 'print', 'search', 'theme_btn', 'share', 'shortcuts', 'presentation', 'fullscreen', 'toolbar', 'ratio', 'max_height', 'align', 'sticky', 'accent', 'images' );

	/** Embed settings that are on, off or inherited from Settings. */
	const EMBED_FLAGS = array( 'poster', 'autoflip_loop', 'download', 'print', 'search', 'theme_btn', 'share', 'shortcuts', 'presentation', 'fullscreen', 'sticky' );

	/**
	 * Hook registrations.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$ns = Flipset_REST::ROUTE_NAMESPACE;

		register_rest_route(
			$ns,
			'/embeds',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_embeds' ),
					'permission_callback' => array( $this, 'can_manage_embeds' ),
					'args'                => $this->list_args( array( 'date', 'title', 'modified' ) ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_embed' ),
					'permission_callback' => array( $this, 'can_manage_embeds' ),
					'args'                => $this->embed_args( true ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/embeds/(?P<id>\d+)',
			array(
				'args' => array(
					'id' => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_embed' ),
					'permission_callback' => array( $this, 'can_manage_embeds' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_embed' ),
					'permission_callback' => array( $this, 'can_manage_embeds' ),
					'args'                => $this->embed_args( false ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_embed' ),
					'permission_callback' => array( $this, 'can_manage_embeds' ),
				),
			)
		);

		$document_filters = array(
			'hidden'   => array(
				'type'        => 'boolean',
				'description' => __( 'Only PDFs hidden from the gallery (true) or shown in it (false).', 'flipset' ),
			),
			'category' => array(
				'type'    => 'integer',
				'minimum' => 1,
			),
			'tag'      => array(
				'type'    => 'integer',
				'minimum' => 1,
			),
		);

		register_rest_route(
			$ns,
			'/documents',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_documents' ),
				'permission_callback' => array( $this, 'can_list_documents' ),
				'args'                => array_merge( $this->list_args( array( 'date', 'title', 'modified' ) ), $document_filters ),
			)
		);

		register_rest_route(
			$ns,
			'/documents/(?P<id>\d+)',
			array(
				'args' => array(
					'id' => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_document' ),
					'permission_callback' => array( $this, 'can_edit_document' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_document' ),
					'permission_callback' => array( $this, 'can_edit_document' ),
					'args'                => array(
						'hidden'     => array(
							'type'        => 'boolean',
							'description' => __( 'Hide the PDF from galleries that list every PDF, or show it again.', 'flipset' ),
						),
						'categories' => array(
							'type'        => 'array',
							'items'       => array(
								'type'    => 'integer',
								'minimum' => 1,
							),
							'maxItems'    => 50,
							'description' => __( 'PDF category IDs. Replaces the current list.', 'flipset' ),
						),
						'tags'       => array(
							'type'        => 'array',
							'items'       => array(
								'type'    => 'integer',
								'minimum' => 1,
							),
							'maxItems'    => 50,
							'description' => __( 'PDF tag IDs. Replaces the current list.', 'flipset' ),
						),
					),
				),
			)
		);
	}

	/*
	 * Permissions.
	 */

	/**
	 * Saved embeds are managed by the same people as on the Saved Embeds screen.
	 *
	 * @return true|WP_Error
	 */
	public function can_manage_embeds() {
		return current_user_can( 'manage_options' ) ? true : $this->forbidden();
	}

	/**
	 * The PDF list is for people who can upload files, as the Media Library is.
	 *
	 * @return true|WP_Error
	 */
	public function can_list_documents() {
		return current_user_can( 'upload_files' ) ? true : $this->forbidden();
	}

	/**
	 * One PDF can be read and changed by someone who may edit that attachment.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function can_edit_document( $request ) {
		$id = (int) $request['id'];
		if ( ! $this->is_pdf( $id ) ) {
			// The same answer whether or not the ID exists, for anyone who may not list PDFs.
			return current_user_can( 'upload_files' ) ? $this->not_found( __( 'No PDF with that ID.', 'flipset' ) ) : $this->forbidden();
		}
		return current_user_can( 'edit_post', $id ) ? true : $this->forbidden();
	}

	/*
	 * Embeds.
	 */

	/**
	 * GET /embeds
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function list_embeds( $request ) {
		$query = new WP_Query(
			array(
				'post_type'      => Flipset_Embeds::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => (int) $request['per_page'],
				'paged'          => (int) $request['page'],
				'orderby'        => (string) $request['orderby'],
				'order'          => strtoupper( (string) $request['order'] ),
				's'              => sanitize_text_field( (string) $request['search'] ),
			)
		);

		$usage = Flipset_Embeds::usage();
		$items = array();
		foreach ( $query->posts as $post ) {
			$items[] = $this->embed_data( $post, $usage );
		}
		return $this->collection( $items, (int) $query->found_posts, (int) $query->max_num_pages );
	}

	/**
	 * GET /embeds/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_embed( $request ) {
		$post = $this->embed_post( (int) $request['id'] );
		if ( ! $post ) {
			return $this->not_found( __( 'No saved embed with that ID.', 'flipset' ) );
		}
		return rest_ensure_response( $this->embed_data( $post, Flipset_Embeds::usage() ) );
	}

	/**
	 * POST /embeds
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_embed( $request ) {
		$data = $this->embed_input( $request, array() );
		if ( '' === Flipset_Viewer::sanitize_file_url( (string) ( $data['file'] ?? '' ) ) ) {
			return $this->bad_file();
		}

		$id = Flipset_Embeds::save( $data, 0 );
		if ( is_wp_error( $id ) ) {
			return $this->failed( $id );
		}

		$response = rest_ensure_response( $this->embed_data( get_post( $id ), Flipset_Embeds::usage() ) );
		$response->set_status( 201 );
		$response->header( 'Location', rest_url( Flipset_REST::ROUTE_NAMESPACE . '/embeds/' . $id ) );
		return $response;
	}

	/**
	 * PUT or PATCH /embeds/{id}. Fields that are not sent keep their value.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_embed( $request ) {
		$id      = (int) $request['id'];
		$current = Flipset_Embeds::get( $id );
		if ( ! $current ) {
			return $this->not_found( __( 'No saved embed with that ID.', 'flipset' ) );
		}

		$data = $this->embed_input( $request, $current );
		if ( $request->has_param( 'file' ) && '' === Flipset_Viewer::sanitize_file_url( (string) $data['file'] ) ) {
			return $this->bad_file();
		}

		$saved = Flipset_Embeds::save( $data, $id );
		if ( is_wp_error( $saved ) ) {
			return $this->failed( $saved );
		}
		return rest_ensure_response( $this->embed_data( get_post( $id ), Flipset_Embeds::usage() ) );
	}

	/**
	 * DELETE /embeds/{id}. Saved embeds have no trash, so this deletes for good.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_embed( $request ) {
		$post = $this->embed_post( (int) $request['id'] );
		if ( ! $post ) {
			return $this->not_found( __( 'No saved embed with that ID.', 'flipset' ) );
		}

		$previous = $this->embed_data( $post, Flipset_Embeds::usage() );
		if ( ! Flipset_Embeds::delete( $post->ID ) ) {
			return new WP_Error( 'flipset_rest_cannot_delete', __( 'The embed could not be deleted.', 'flipset' ), array( 'status' => 500 ) );
		}
		Flipset_Embeds::flush_usage();

		return rest_ensure_response(
			array(
				'deleted'  => true,
				'previous' => $previous,
			)
		);
	}

	/**
	 * The saved embed post, or null.
	 *
	 * @param int $id Post ID.
	 * @return WP_Post|null
	 */
	private function embed_post( $id ) {
		$post = $id > 0 ? get_post( $id ) : null;
		return ( $post && Flipset_Embeds::POST_TYPE === $post->post_type && 'publish' === $post->post_status ) ? $post : null;
	}

	/**
	 * What the request asks to save, on top of the current values.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param array           $current Current embed, from Flipset_Embeds::get(), or empty.
	 * @return array Data for Flipset_Embeds::save().
	 */
	private function embed_input( $request, $current ) {
		$data = array();
		foreach ( self::EMBED_FIELDS as $field ) {
			if ( isset( $current[ $field ] ) ) {
				$data[ $field ] = $current[ $field ];
			}
		}
		$data['name'] = $current['name'] ?? '';

		foreach ( array_merge( self::EMBED_FIELDS, array( 'name', 'tags' ) ) as $field ) {
			if ( ! $request->has_param( $field ) ) {
				continue;
			}
			$value = $request[ $field ];
			if ( is_bool( $value ) ) {
				// JSON true and false mean on and off; an empty string means "as in Settings".
				$value = $value ? 'true' : 'false';
			}
			$data[ $field ] = $value;
		}

		return $data;
	}

	/**
	 * One saved embed as the API returns it.
	 *
	 * @param WP_Post $post  Embed post.
	 * @param array   $usage From Flipset_Embeds::usage().
	 * @return array
	 */
	private function embed_data( $post, $usage ) {
		$id     = (int) $post->ID;
		$stored = Flipset_Embeds::get( $id );
		$config = array();
		foreach ( self::EMBED_FIELDS as $field ) {
			$config[ $field ] = $stored[ $field ] ?? '';
		}
		$config['page'] = max( 1, (int) $config['page'] );

		return array(
			'id'        => $id,
			'name'      => html_entity_decode( (string) $post->post_title, ENT_QUOTES, 'UTF-8' ),
			'tags'      => $stored['tags'] ?? array(),
			'settings'  => $config,
			'shortcode' => sprintf( '[flipset id="%d"]', $id ),
			'block'     => sprintf( '<!-- wp:flipset/viewer {"id":%d} /-->', $id ),
			'used_in'   => array(
				'posts'   => array_map( 'intval', $usage[ $id ]['posts'] ?? array() ),
				'widgets' => (int) ( $usage[ $id ]['widgets'] ?? 0 ),
			),
			'date'      => get_post_time( DATE_ATOM, true, $post ),
			'modified'  => get_post_modified_time( DATE_ATOM, true, $post ),
		);
	}

	/**
	 * Arguments for creating (all optional except the file) or changing an embed.
	 *
	 * @param bool $create Whether this is for POST /embeds.
	 * @return array
	 */
	private function embed_args( $create ) {
		$text = array( 'type' => 'string' );
		$flag = array(
			'type'        => array( 'boolean', 'string' ),
			'description' => __( 'true, false, or an empty string to use the site setting.', 'flipset' ),
		);

		$args = array(
			'name'          => array_merge( $text, array( 'maxLength' => 200 ) ),
			'tags'          => array(
				'type'  => array( 'array', 'string' ),
				'items' => array( 'type' => 'string' ),
			),
			'file'          => array(
				'type'        => 'string',
				'description' => __( 'Address of the PDF: http, https or a path on this site.', 'flipset' ),
				'required'    => $create,
			),
			'title'         => $text,
			'width'         => $text,
			'height'        => $text,
			'theme'         => array(
				'type' => 'string',
				'enum' => array( 'light', 'dark', 'sepia', 'contrast', 'auto' ),
			),
			'page'          => array(
				'type'    => 'integer',
				'minimum' => 1,
			),
			'view'          => array(
				'type' => 'string',
				'enum' => array( 'page', 'scroll', 'spread', 'flip' ),
			),
			'hide'          => $text,
			'loading'       => array(
				'type' => 'string',
				'enum' => array( 'eager', 'lazy' ),
			),
			'hash'          => array( 'type' => array( 'boolean', 'string' ) ),
			'resume'        => array( 'type' => array( 'boolean', 'string' ) ),
			'direction'     => array(
				'type' => 'string',
				'enum' => array( 'auto', 'ltr', 'rtl' ),
			),
			'autoflip'      => array(
				'type'        => array( 'number', 'string' ),
				'description' => __( 'Seconds per page for the slideshow, 2 to 120; empty for none.', 'flipset' ),
			),
			'lightbox'      => array(
				'type' => 'string',
				'enum' => array( '', 'button', 'cover', 'link' ),
			),
			'label'         => $text,
			'toolbar'       => array(
				'type' => 'string',
				'enum' => array( '', 'dark', 'light', 'glass' ),
			),
			'ratio'         => $text,
			'max_height'    => $text,
			'align'         => array(
				'type' => 'string',
				'enum' => array( '', 'wide', 'full' ),
			),
			'accent'        => array(
				'type'        => 'string',
				'description' => __( 'Color of buttons and links in the viewer, such as #1a73e8.', 'flipset' ),
			),
			'images'        => array(
				'type'        => array( 'array', 'string' ),
				'items'       => array( 'type' => 'integer' ),
				'description' => __( 'Media Library pictures that make an image flipbook, as IDs.', 'flipset' ),
			),
		);
		foreach ( self::EMBED_FLAGS as $name ) {
			$args[ $name ] = $flag;
		}
		return $args;
	}

	/*
	 * Documents.
	 */

	/**
	 * GET /documents
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function list_documents( $request ) {
		$args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'application/pdf',
			'posts_per_page' => (int) $request['per_page'],
			'paged'          => (int) $request['page'],
			'orderby'        => (string) $request['orderby'],
			'order'          => strtoupper( (string) $request['order'] ),
			's'              => sanitize_text_field( (string) $request['search'] ),
		);

		if ( null !== $request['hidden'] ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- an optional filter on one flag.
				$request['hidden']
					? array(
						'key'   => Flipset_Library::META_HIDDEN,
						'value' => '1',
					)
					: array(
						'key'     => Flipset_Library::META_HIDDEN,
						'compare' => 'NOT EXISTS',
					),
			);
		}

		$terms = array();
		foreach ( array(
			'category' => Flipset_Terms::CATEGORY,
			'tag'      => Flipset_Terms::TAG,
		) as $param => $taxonomy ) {
			if ( ! empty( $request[ $param ] ) ) {
				$terms[] = array(
					'taxonomy' => $taxonomy,
					'field'    => 'term_id',
					'terms'    => array( (int) $request[ $param ] ),
				);
			}
		}
		if ( $terms ) {
			$args['tax_query'] = array_merge( array( 'relation' => 'AND' ), $terms ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- optional filters.
		}

		$query = new WP_Query( $args );
		$items = array();
		foreach ( $query->posts as $attachment ) {
			$items[] = $this->document_data( $attachment );
		}
		return $this->collection( $items, (int) $query->found_posts, (int) $query->max_num_pages );
	}

	/**
	 * GET /documents/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_document( $request ) {
		return rest_ensure_response( $this->document_data( get_post( (int) $request['id'] ) ) );
	}

	/**
	 * PUT or PATCH /documents/{id}: gallery visibility, categories and tags.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_document( $request ) {
		$id = (int) $request['id'];

		$terms = array();
		foreach ( array(
			'categories' => Flipset_Terms::CATEGORY,
			'tags'       => Flipset_Terms::TAG,
		) as $param => $taxonomy ) {
			if ( ! $request->has_param( $param ) ) {
				continue;
			}
			if ( ! current_user_can( get_taxonomy( $taxonomy )->cap->assign_terms ) ) {
				return $this->forbidden();
			}
			$ids = array_values( array_unique( array_map( 'intval', (array) $request[ $param ] ) ) );
			foreach ( $ids as $term_id ) {
				if ( ! term_exists( $term_id, $taxonomy ) ) {
					return new WP_Error(
						'flipset_rest_invalid_term',
						/* translators: %d: a term ID. */
						sprintf( __( 'There is no PDF category or tag with the ID %d.', 'flipset' ), $term_id ),
						array( 'status' => 400 )
					);
				}
			}
			$terms[ $taxonomy ] = $ids;
		}

		// Checked first and written after, so a bad term ID changes nothing.
		foreach ( $terms as $taxonomy => $ids ) {
			$set = wp_set_object_terms( $id, $ids, $taxonomy );
			if ( is_wp_error( $set ) ) {
				return $this->failed( $set );
			}
		}
		if ( $request->has_param( 'hidden' ) ) {
			Flipset_Library::set_hidden( $id, (bool) $request['hidden'] );
		}

		clean_post_cache( $id );
		return rest_ensure_response( $this->document_data( get_post( $id ) ) );
	}

	/**
	 * One PDF as the API returns it.
	 *
	 * @param WP_Post $attachment PDF attachment.
	 * @return array
	 */
	private function document_data( $attachment ) {
		$id   = (int) $attachment->ID;
		$path = get_attached_file( $id );
		$meta = wp_get_attachment_metadata( $id );

		$size = is_array( $meta ) && ! empty( $meta['filesize'] ) ? absint( $meta['filesize'] ) : 0;
		if ( ! $size && $path && file_exists( $path ) ) {
			$size = absint( filesize( $path ) );
		}

		$url  = (string) wp_get_attachment_url( $id );
		$item = array(
			'id'          => $id,
			'title'       => html_entity_decode( get_the_title( $attachment ), ENT_QUOTES, 'UTF-8' ),
			'url'         => $url,
			'filename'    => $path ? wp_basename( $path ) : '',
			'size'        => $size,
			'pages'       => absint( get_post_meta( $id, Flipset_SEO::META_PAGES, true ) ),
			'parent'      => (int) $attachment->post_parent,
			'hidden'      => Flipset_Library::is_hidden( $id ),
			// Null until the file has been checked.
			'tagged'      => Flipset_A11y::is_checked( $id ) && ! Flipset_A11y::is_locked( $id ) ? Flipset_A11y::is_tagged( $id ) : null,
			'indexed'     => Flipset_SEO::is_indexed( $id ),
			'thumbnail'   => (string) Flipset_Thumbnails::get_thumbnail_url( $id, 'medium' ),
			'cover_id'    => Flipset_Thumbnails::get_cover_id( $id ),
			'categories'  => array(),
			'tags'        => array(),
			'shortcode'   => $url ? sprintf( '[flipset file="%s"]', esc_url_raw( $url ) ) : '',
			'date'        => get_post_time( DATE_ATOM, true, $attachment ),
			'modified'    => get_post_modified_time( DATE_ATOM, true, $attachment ),
		);

		foreach ( array(
			'categories' => Flipset_Terms::CATEGORY,
			'tags'       => Flipset_Terms::TAG,
		) as $field => $taxonomy ) {
			$terms = get_the_terms( $id, $taxonomy );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$item[ $field ][] = array(
					'id'   => (int) $term->term_id,
					'slug' => $term->slug,
					'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
				);
			}
		}

		return $item;
	}

	/**
	 * Whether an ID is a PDF attachment.
	 *
	 * @param int $id Post ID.
	 * @return bool
	 */
	private function is_pdf( $id ) {
		return $id > 0 && 'attachment' === get_post_type( $id ) && 'application/pdf' === get_post_mime_type( $id );
	}

	/*
	 * Shared.
	 */

	/**
	 * Paging, search and order arguments for a list route.
	 *
	 * @param string[] $orderby Allowed orderby values.
	 * @return array
	 */
	private function list_args( $orderby ) {
		return array(
			'page'     => array(
				'type'    => 'integer',
				'minimum' => 1,
				'default' => 1,
			),
			'per_page' => array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 100,
				'default' => 20,
			),
			'search'   => array(
				'type'      => 'string',
				'maxLength' => 100,
				'default'   => '',
			),
			'orderby'  => array(
				'type'    => 'string',
				'enum'    => $orderby,
				'default' => 'date',
			),
			'order'    => array(
				'type'    => 'string',
				'enum'    => array( 'asc', 'desc' ),
				'default' => 'desc',
			),
		);
	}

	/**
	 * A list with the total headers core's endpoints send.
	 *
	 * @param array $items Items.
	 * @param int   $total Matching items.
	 * @param int   $pages Number of pages.
	 * @return WP_REST_Response
	 */
	private function collection( $items, $total, $pages ) {
		$response = new WP_REST_Response( $items );
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) $pages );
		return $response;
	}

	/**
	 * 401 for visitors who are not signed in, 403 for users without the capability.
	 *
	 * @return WP_Error
	 */
	private function forbidden() {
		return new WP_Error(
			'flipset_rest_forbidden',
			__( 'Sorry, you are not allowed to do that.', 'flipset' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * 404.
	 *
	 * @param string $message Message.
	 * @return WP_Error
	 */
	private function not_found( $message ) {
		return new WP_Error( 'flipset_rest_not_found', $message, array( 'status' => 404 ) );
	}

	/**
	 * 400 for a missing or refused PDF address.
	 *
	 * @return WP_Error
	 */
	private function bad_file() {
		return new WP_Error( 'flipset_rest_invalid_file', __( 'The file must be an http or https address, or a path on this site, of a PDF.', 'flipset' ), array( 'status' => 400 ) );
	}

	/**
	 * 500 carrying the message of what went wrong while saving.
	 *
	 * @param WP_Error $error Error.
	 * @return WP_Error
	 */
	private function failed( $error ) {
		return new WP_Error( 'flipset_rest_save_failed', $error->get_error_message(), array( 'status' => 500 ) );
	}
}
