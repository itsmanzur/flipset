<?php
/**
 * Flipset_REST tests.
 *
 * @package Flipset
 */

class Test_Flipset_REST extends Flipset_TestCase {

	public function tear_down() {
		$GLOBALS['wp_rest_server'] = null;
		parent::tear_down();
	}

	/**
	 * Call the endpoint as an anonymous visitor.
	 *
	 * @param array $params Query parameters.
	 * @param bool  $enable Whether the site turned the endpoint on.
	 * @return WP_REST_Response
	 */
	private function request( $params = array(), $enable = true ) {
		if ( $enable ) {
			add_filter( 'flipset/rest_library', '__return_true' );
		}
		$GLOBALS['wp_rest_server'] = null;
		wp_set_current_user( 0 );

		$request = new WP_REST_Request( 'GET', '/flipset/v1/library' );
		$request->set_query_params( $params );
		return rest_do_request( $request );
	}

	/**
	 * @param WP_REST_Response $response Response.
	 * @return string[] Titles, in order.
	 */
	private function titles( $response ) {
		return wp_list_pluck( $response->get_data(), 'title' );
	}

	public function test_endpoint_is_off_by_default() {
		$this->create_pdf_attachment( 'One' );
		$this->assertSame( 404, $this->request( array(), false )->get_status() );
	}

	public function test_lists_pdfs_with_totals() {
		$id = $this->create_pdf_attachment( 'Alpha' );
		$this->create_pdf_attachment( 'Beta' );

		$response = $this->request(
			array(
				'per_page' => 1,
				'orderby'  => 'title',
				'order'    => 'asc',
			)
		);
		$data     = $response->get_data();

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array( 'Alpha' ), $this->titles( $response ) );
		$this->assertSame( $id, $data[0]['id'] );
		$this->assertStringEndsWith( '.pdf', $data[0]['url'] );
		$this->assertGreaterThan( 0, $data[0]['size'] );
		$headers = $response->get_headers();
		$this->assertSame( '2', $headers['X-WP-Total'] );
		$this->assertSame( '2', $headers['X-WP-TotalPages'] );
	}

	public function test_leaves_out_hidden_and_non_public_pdfs() {
		$hidden = $this->create_pdf_attachment( 'Hidden' );
		update_post_meta( $hidden, Flipset_Library::META_HIDDEN, '1' );

		$parents = array(
			'Private'  => array( 'post_status' => 'private' ),
			'Draft'    => array( 'post_status' => 'draft' ),
			'Password' => array( 'post_password' => 'secret' ),
			'Public'   => array(),
		);
		foreach ( $parents as $title => $args ) {
			$parent = self::factory()->post->create( $args );
			wp_update_post(
				array(
					'ID'          => $this->create_pdf_attachment( $title ),
					'post_parent' => $parent,
				)
			);
		}

		$response = $this->request();
		$this->assertSame( array( 'Public' ), $this->titles( $response ) );
		$headers = $response->get_headers();
		$this->assertSame( '1', $headers['X-WP-Total'] );
	}

	public function test_unknown_category_matches_nothing() {
		$this->create_pdf_attachment( 'One' );
		$this->assertSame( array(), $this->titles( $this->request( array( 'category' => 'nope' ) ) ) );
	}

	public function test_category_limits_the_list() {
		$id = $this->create_pdf_attachment( 'Filed' );
		$this->create_pdf_attachment( 'Loose' );
		wp_set_object_terms( $id, 'Reports', Flipset_Terms::CATEGORY );

		$response = $this->request( array( 'category' => 'reports' ) );
		$data     = $response->get_data();
		$this->assertSame( array( 'Filed' ), $this->titles( $response ) );
		$this->assertSame( 'Reports', $data[0]['categories'][0]['name'] );
	}

	public function test_cache_is_used_until_content_changes() {
		global $wpdb;
		$id = $this->create_pdf_attachment( 'Before' );
		$this->assertSame( array( 'Before' ), $this->titles( $this->request() ) );

		// Written straight to the database, so nothing hears about it.
		$wpdb->update( $wpdb->posts, array( 'post_title' => 'Unseen' ), array( 'ID' => $id ) );
		wp_cache_delete( $id, 'posts' );
		$this->assertSame( array( 'Before' ), $this->titles( $this->request() ) );

		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => 'After',
			)
		);
		$this->assertSame( array( 'After' ), $this->titles( $this->request() ) );
	}

	public function test_hiding_a_pdf_removes_it_at_once() {
		$id = $this->create_pdf_attachment( 'Secret' );
		$this->assertSame( array( 'Secret' ), $this->titles( $this->request() ) );

		update_post_meta( $id, Flipset_Library::META_HIDDEN, '1' );
		$this->assertSame( array(), $this->titles( $this->request() ) );
	}

	public function test_per_page_is_limited() {
		$this->assertSame( 400, $this->request( array( 'per_page' => 500 ) )->get_status() );
	}
}
