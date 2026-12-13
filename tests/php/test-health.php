<?php
/**
 * Flipset_Health tests.
 *
 * @package Flipset
 */

class Test_Flipset_Health extends Flipset_TestCase {

	private function health() {
		return Flipset::instance()->health;
	}

	public function test_tests_are_listed_on_site_health() {
		$tests = apply_filters(
			'site_status_tests',
			array(
				'direct' => array(),
				'async'  => array(),
			)
		);

		$this->assertArrayHasKey( 'flipset_pdf_uploads', $tests['direct'] );
		$this->assertArrayHasKey( 'flipset_upload_size', $tests['direct'] );
		$this->assertArrayHasKey( 'flipset_optimizers', $tests['direct'] );
		$this->assertArrayHasKey( 'flipset_range_requests', $tests['async'] );
	}

	public function test_pdf_uploads() {
		$this->assertSame( 'good', $this->health()->test_pdf_uploads()['status'] );

		add_filter(
			'upload_mimes',
			static function ( $mimes ) {
				unset( $mimes['pdf'] );
				return $mimes;
			}
		);
		$this->assertSame( 'recommended', $this->health()->test_pdf_uploads()['status'] );
	}

	public function test_a_small_upload_limit_is_reported() {
		$limit = static function () {
			return 2 * MB_IN_BYTES;
		};
		add_filter( 'upload_size_limit', $limit );
		$this->assertSame( 'recommended', $this->health()->test_upload_size()['status'] );

		remove_filter( 'upload_size_limit', $limit );
		add_filter(
			'upload_size_limit',
			static function () {
				return 64 * MB_IN_BYTES;
			}
		);
		$this->assertSame( 'good', $this->health()->test_upload_size()['status'] );
	}

	public function test_an_optimizer_flipset_cannot_set_up_is_named() {
		add_filter(
			'flipset/health/optimizers',
			static function () {
				return array(
					'handled' => array( 'WP Rocket' ),
					'manual'  => array( 'Perfmatters' ),
				);
			}
		);
		$result = $this->health()->test_optimizers();

		$this->assertSame( 'recommended', $result['status'] );
		$this->assertStringContainsString( 'Perfmatters', $result['description'] );
		$this->assertStringContainsString( 'assets/', $result['description'] );
	}

	public function test_range_requests_reads_the_servers_answer() {
		$asked = array();
		$code  = 206;
		add_filter(
			'pre_http_request',
			function ( $pre, $args, $url ) use ( &$asked, &$code ) {
				$asked = array( $args['headers']['Range'], $url );
				return array(
					'response' => array( 'code' => $code ),
					'headers'  => array(),
					'body'     => '',
				);
			},
			10,
			3
		);

		$this->assertSame( 'good', $this->health()->test_range_requests()['status'] );
		$this->assertSame( 'bytes=0-1023', $asked[0] );
		$this->assertStringContainsString( '.pdf', $asked[1] );

		$code = 200;
		$this->assertSame( 'recommended', $this->health()->test_range_requests()['status'] );
	}
}
