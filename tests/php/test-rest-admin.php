<?php
/**
 * Flipset_REST_Admin tests: saved embeds and documents over REST.
 *
 * @package Flipset
 */

class Test_Flipset_REST_Admin extends Flipset_TestCase {

	public function set_up() {
		parent::set_up();
		$GLOBALS['wp_rest_server'] = null;
		rest_get_server();
	}

	public function tear_down() {
		$GLOBALS['wp_rest_server'] = null;
		parent::tear_down();
	}

	/**
	 * Send a request as a user.
	 *
	 * @param string $method HTTP method.
	 * @param string $route  Route after /flipset/v1.
	 * @param array  $params Body or query parameters.
	 * @param int    $user   User ID, 0 for a visitor.
	 * @return WP_REST_Response
	 */
	private function call( $method, $route, $params = array(), $user = 0 ) {
		wp_set_current_user( $user );
		$request = new WP_REST_Request( $method, '/flipset/v1' . $route );
		if ( 'GET' === $method ) {
			$request->set_query_params( $params );
		} else {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( (string) wp_json_encode( $params ) );
		}
		return rest_do_request( $request );
	}

	private function admin() {
		return self::factory()->user->create( array( 'role' => 'administrator' ) );
	}

	private function user( $role ) {
		return self::factory()->user->create( array( 'role' => $role ) );
	}

	public function test_routes_are_registered() {
		$routes = rest_get_server()->get_routes( 'flipset/v1' );
		foreach ( array( '/flipset/v1/embeds', '/flipset/v1/embeds/(?P<id>\d+)', '/flipset/v1/documents', '/flipset/v1/documents/(?P<id>\d+)' ) as $route ) {
			$this->assertArrayHasKey( $route, $routes, $route );
		}
	}

	public function test_every_route_has_a_real_permission_callback() {
		foreach ( rest_get_server()->get_routes( 'flipset/v1' ) as $route => $handlers ) {
			if ( '/flipset/v1' === $route || 0 === strpos( $route, '/flipset/v1/library' ) ) {
				continue;
			}
			foreach ( $handlers as $handler ) {
				$this->assertIsCallable( $handler['permission_callback'], $route );
				$this->assertNotSame( '__return_true', $handler['permission_callback'], $route );
			}
		}
	}

	public function test_embeds_need_manage_options() {
		$id = Flipset_Embeds::save( array( 'file' => 'https://example.com/a.pdf' ) );

		$this->assertSame( 401, $this->call( 'GET', '/embeds' )->get_status() );
		$this->assertSame( 401, $this->call( 'GET', '/embeds/' . $id )->get_status() );
		$this->assertSame( 401, $this->call( 'POST', '/embeds', array( 'file' => 'https://example.com/b.pdf' ) )->get_status() );

		$editor = $this->user( 'editor' );
		$this->assertSame( 403, $this->call( 'GET', '/embeds', array(), $editor )->get_status() );
		$this->assertSame( 403, $this->call( 'DELETE', '/embeds/' . $id, array(), $editor )->get_status() );
		$this->assertNotNull( get_post( $id ) );
	}

	public function test_create_read_update_delete_an_embed() {
		$admin = $this->admin();

		$created = $this->call(
			'POST',
			'/embeds',
			array(
				'name'     => 'Annual report',
				'file'     => 'https://example.com/report.pdf',
				'view'     => 'flip',
				'download' => false,
				'autoflip' => 5,
				'tags'     => array( 'Reports', '2026' ),
			),
			$admin
		);
		$this->assertSame( 201, $created->get_status() );
		$data = $created->get_data();
		$id   = $data['id'];
		$this->assertSame( 'Annual report', $data['name'] );
		$this->assertSame( 'flip', $data['settings']['view'] );
		$this->assertSame( 'false', $data['settings']['download'] );
		$this->assertSame( '5', $data['settings']['autoflip'] );
		$this->assertSame( array( 'Reports', '2026' ), $data['tags'] );
		$this->assertSame( '[flipset id="' . $id . '"]', $data['shortcode'] );
		$this->assertStringEndsWith( '/flipset/v1/embeds/' . $id, $created->get_headers()['Location'] );

		// PATCH keeps what is not sent.
		$patched = $this->call( 'PATCH', '/embeds/' . $id, array( 'theme' => 'dark' ), $admin )->get_data();
		$this->assertSame( 'dark', $patched['settings']['theme'] );
		$this->assertSame( 'flip', $patched['settings']['view'] );
		$this->assertSame( 'https://example.com/report.pdf', $patched['settings']['file'] );
		$this->assertSame( 'Annual report', $patched['name'] );
		$this->assertSame( array( 'Reports', '2026' ), $patched['tags'] );

		$read = $this->call( 'GET', '/embeds/' . $id, array(), $admin );
		$this->assertSame( 200, $read->get_status() );
		$this->assertSame( 'dark', $read->get_data()['settings']['theme'] );

		$list = $this->call( 'GET', '/embeds', array( 'search' => 'Annual' ), $admin );
		$this->assertSame( array( $id ), wp_list_pluck( $list->get_data(), 'id' ) );
		$this->assertSame( '1', $list->get_headers()['X-WP-Total'] );

		$deleted = $this->call( 'DELETE', '/embeds/' . $id, array(), $admin );
		$this->assertSame( 200, $deleted->get_status() );
		$this->assertTrue( $deleted->get_data()['deleted'] );
		$this->assertNull( get_post( $id ) );
		$this->assertSame( 404, $this->call( 'GET', '/embeds/' . $id, array(), $admin )->get_status() );
	}

	public function test_layout_settings_are_stored_and_survive_a_builder_save() {
		$admin = $this->admin();
		$sent  = array(
			'toolbar'    => 'light',
			'ratio'      => '16 / 9',
			'max_height' => '700px',
			'align'      => 'wide',
			'accent'     => '#1a73e8',
		);
		$data  = $this->call( 'POST', '/embeds', $sent + array( 'file' => 'https://example.com/a.pdf', 'sticky' => true ), $admin )->get_data();
		foreach ( $sent + array( 'sticky' => 'true', 'images' => '' ) as $name => $value ) {
			$this->assertSame( $value, $data['settings'][ $name ], $name );
		}
		$html = do_shortcode( $data['shortcode'] );
		$this->assertStringContainsString( 'alignwide', $html );
		$this->assertStringContainsString( 'has-sticky-toolbar', $html );
		$this->assertStringContainsString( '#1a73e8', $html );

		// The Builder sends only the settings it shows.
		Flipset_Embeds::save( array( 'file' => 'https://example.com/b.pdf', 'name' => 'B' ), $data['id'] );
		$this->assertSame( 'light', Flipset_Embeds::get( $data['id'] )['toolbar'] );

		$bad = $this->call( 'PATCH', '/embeds/' . $data['id'], array( 'accent' => 'red;}', 'ratio' => 'x' ), $admin )->get_data();
		$this->assertSame( '', $bad['settings']['accent'] );
		$this->assertSame( '', $bad['settings']['ratio'] );
	}

	public function test_embed_file_must_be_a_safe_address() {
		$admin = $this->admin();
		foreach ( array( 'javascript:alert(1)', 'data:application/pdf;base64,AAAA', '' ) as $file ) {
			$response = $this->call( 'POST', '/embeds', array( 'file' => $file ), $admin );
			$this->assertSame( 400, $response->get_status(), $file );
		}
		$this->assertSame( 400, $this->call( 'POST', '/embeds', array( 'name' => 'No file' ), $admin )->get_status() );

		$id = Flipset_Embeds::save( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertSame( 400, $this->call( 'PATCH', '/embeds/' . $id, array( 'file' => 'javascript:alert(1)' ), $admin )->get_status() );
		$this->assertSame( 'https://example.com/a.pdf', Flipset_Embeds::get( $id )['file'] );
	}

	public function test_embed_routes_ignore_other_post_types() {
		$post = self::factory()->post->create();
		$this->assertSame( 404, $this->call( 'GET', '/embeds/' . $post, array(), $this->admin() )->get_status() );
		$this->assertSame( 404, $this->call( 'DELETE', '/embeds/' . $post, array(), $this->admin() )->get_status() );
		$this->assertNotNull( get_post( $post ) );
	}

	public function test_documents_need_upload_files() {
		$pdf = $this->create_pdf_attachment( 'Private memo' );

		$this->assertSame( 401, $this->call( 'GET', '/documents' )->get_status() );
		$this->assertSame( 401, $this->call( 'GET', '/documents/' . $pdf )->get_status() );

		$subscriber = $this->user( 'subscriber' );
		$this->assertSame( 403, $this->call( 'GET', '/documents', array(), $subscriber )->get_status() );
		$this->assertSame( 403, $this->call( 'GET', '/documents/' . $pdf, array(), $subscriber )->get_status() );
		$this->assertSame( 403, $this->call( 'PATCH', '/documents/' . $pdf, array( 'hidden' => true ), $subscriber )->get_status() );
		$this->assertFalse( Flipset_Library::is_hidden( $pdf ) );
	}

	public function test_an_author_cannot_change_someone_elses_pdf() {
		$owner = $this->admin();
		$pdf   = $this->create_pdf_attachment( 'Owned' );
		wp_update_post(
			array(
				'ID'          => $pdf,
				'post_author' => $owner,
			)
		);
		$author = $this->user( 'author' );

		$this->assertSame( 200, $this->call( 'GET', '/documents', array(), $author )->get_status() );
		$this->assertSame( 403, $this->call( 'PATCH', '/documents/' . $pdf, array( 'hidden' => true ), $author )->get_status() );
		$this->assertFalse( Flipset_Library::is_hidden( $pdf ) );
	}

	public function test_lists_and_reads_documents() {
		$admin = $this->admin();
		$pdf   = $this->create_pdf_attachment( 'Handbook' );
		$this->create_pdf_attachment( 'Brochure' );
		Flipset_Library::set_hidden( $pdf, true );

		$all = $this->call( 'GET', '/documents', array( 'orderby' => 'title', 'order' => 'asc' ), $admin );
		$this->assertSame( 200, $all->get_status() );
		$this->assertSame( array( 'Brochure', 'Handbook' ), wp_list_pluck( $all->get_data(), 'title' ) );
		$this->assertSame( '2', $all->get_headers()['X-WP-Total'] );

		$hidden = $this->call( 'GET', '/documents', array( 'hidden' => true ), $admin )->get_data();
		$this->assertSame( array( 'Handbook' ), wp_list_pluck( $hidden, 'title' ) );
		$shown = $this->call( 'GET', '/documents', array( 'hidden' => false ), $admin )->get_data();
		$this->assertSame( array( 'Brochure' ), wp_list_pluck( $shown, 'title' ) );

		$one = $this->call( 'GET', '/documents/' . $pdf, array(), $admin )->get_data();
		$this->assertSame( $pdf, $one['id'] );
		$this->assertTrue( $one['hidden'] );
		$this->assertStringEndsWith( '.pdf', $one['url'] );
		$this->assertStringEndsWith( '.pdf', $one['filename'] );
		$this->assertGreaterThan( 0, $one['size'] );
		$this->assertNull( $one['tagged'] );
		$this->assertStringStartsWith( '[flipset file="', $one['shortcode'] );
	}

	public function test_document_routes_answer_404_for_other_attachments() {
		$admin = $this->admin();
		$post  = self::factory()->post->create();
		$this->assertSame( 404, $this->call( 'GET', '/documents/' . $post, array(), $admin )->get_status() );
		$this->assertSame( 404, $this->call( 'GET', '/documents/999999', array(), $admin )->get_status() );
		// A visitor is refused before learning whether the ID exists.
		$this->assertSame( 401, $this->call( 'GET', '/documents/999999' )->get_status() );
	}

	public function test_patch_changes_visibility_and_terms() {
		$admin    = $this->admin();
		$pdf      = $this->create_pdf_attachment( 'Report' );
		$category = self::factory()->term->create(
			array(
				'taxonomy' => Flipset_Terms::CATEGORY,
				'name'     => 'Reports',
			)
		);
		$tag      = self::factory()->term->create(
			array(
				'taxonomy' => Flipset_Terms::TAG,
				'name'     => '2026',
			)
		);

		$response = $this->call(
			'PATCH',
			'/documents/' . $pdf,
			array(
				'hidden'     => true,
				'categories' => array( $category ),
				'tags'       => array( $tag ),
			),
			$admin
		);
		$this->assertSame( 200, $response->get_status() );
		$data = $response->get_data();
		$this->assertTrue( $data['hidden'] );
		$this->assertSame( 'Reports', $data['categories'][0]['name'] );
		$this->assertSame( $tag, $data['tags'][0]['id'] );
		$this->assertTrue( Flipset_Library::is_hidden( $pdf ) );

		// Only what is sent changes; an empty list clears.
		$data = $this->call( 'PATCH', '/documents/' . $pdf, array( 'tags' => array() ), $admin )->get_data();
		$this->assertSame( array(), $data['tags'] );
		$this->assertSame( 'Reports', $data['categories'][0]['name'] );
		$this->assertTrue( $data['hidden'] );

		$this->assertFalse( $this->call( 'PATCH', '/documents/' . $pdf, array( 'hidden' => false ), $admin )->get_data()['hidden'] );
	}

	public function test_patch_refuses_unknown_terms_and_changes_nothing() {
		$admin = $this->admin();
		$pdf   = $this->create_pdf_attachment( 'Report' );
		$other = self::factory()->term->create( array( 'taxonomy' => 'category' ) );

		$response = $this->call(
			'PATCH',
			'/documents/' . $pdf,
			array(
				'hidden'     => true,
				'categories' => array( $other ),
			),
			$admin
		);
		$this->assertSame( 400, $response->get_status() );
		$this->assertFalse( Flipset_Library::is_hidden( $pdf ) );
		$this->assertFalse( get_the_terms( $pdf, Flipset_Terms::CATEGORY ) );
	}

	public function test_library_route_is_still_off_by_default() {
		$this->assertArrayNotHasKey( '/flipset/v1/library', rest_get_server()->get_routes( 'flipset/v1' ) );
	}
}
