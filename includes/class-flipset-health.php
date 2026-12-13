<?php
/**
 * Checks on Tools → Site Health for the things a PDF viewer depends on.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PDF uploads, upload size, range requests and optimizer plugins.
 */
class Flipset_Health {

	/** Uploads smaller than this are worth a warning: ordinary catalogues are bigger. */
	const SMALL_UPLOAD = 10485760;

	/**
	 * Hook registrations.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'site_status_tests', array( $this, 'register_tests' ) );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Add Flipset's tests to Site Health.
	 *
	 * @param array $tests Tests by type.
	 * @return array
	 */
	public function register_tests( $tests ) {
		$tests['direct']['flipset_pdf_uploads']  = array(
			'label' => __( 'PDF uploads', 'flipset' ),
			'test'  => array( $this, 'test_pdf_uploads' ),
		);
		$tests['direct']['flipset_upload_size']  = array(
			'label' => __( 'PDF upload size', 'flipset' ),
			'test'  => array( $this, 'test_upload_size' ),
		);
		$tests['direct']['flipset_optimizers']   = array(
			'label' => __( 'PDF viewer and optimizer plugins', 'flipset' ),
			'test'  => array( $this, 'test_optimizers' ),
		);
		$tests['async']['flipset_range_requests'] = array(
			'label'             => __( 'PDF range requests', 'flipset' ),
			'test'              => rest_url( 'flipset/v1/health/range' ),
			'has_rest'          => true,
			'async_direct_test' => array( $this, 'test_range_requests' ),
		);
		return $tests;
	}

	/**
	 * The route Site Health calls for the one test that makes a request.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'flipset/v1',
			'/health/range',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'test_range_requests' ),
				'permission_callback' => static function () {
					return current_user_can( 'view_site_health_checks' );
				},
			)
		);
	}

	/**
	 * Whether WordPress lets PDF files be uploaded.
	 *
	 * @return array
	 */
	public function test_pdf_uploads() {
		if ( in_array( 'application/pdf', get_allowed_mime_types(), true ) ) {
			return $this->result( 'flipset_pdf_uploads', 'good', __( 'PDF files can be uploaded', 'flipset' ), __( 'You can add PDF files to the Media Library and show them with Flipset.', 'flipset' ) );
		}
		return $this->result( 'flipset_pdf_uploads', 'recommended', __( 'PDF files cannot be uploaded', 'flipset' ), __( 'Something on this site has removed PDF from the allowed file types, often a security plugin or custom code. Allow PDF again, or host your PDFs elsewhere and paste their address into Flipset.', 'flipset' ) );
	}

	/**
	 * Whether the upload limit is big enough for ordinary PDFs.
	 *
	 * @return array
	 */
	public function test_upload_size() {
		$limit = (int) wp_max_upload_size();
		/* translators: %s: a file size such as "64 MB". */
		$text = sprintf( __( 'The largest file you can upload is %s.', 'flipset' ), size_format( $limit ) );
		if ( $limit >= self::SMALL_UPLOAD ) {
			return $this->result( 'flipset_upload_size', 'good', __( 'The upload limit suits PDF files', 'flipset' ), $text );
		}
		return $this->result( 'flipset_upload_size', 'recommended', __( 'The upload limit is small for PDF files', 'flipset' ), $text . ' ' . __( 'Ask your host to raise upload_max_filesize and post_max_size, or make your PDFs smaller.', 'flipset' ) );
	}

	/**
	 * Which optimizer plugins are active, and whether Flipset can protect its scripts from them.
	 *
	 * @return array
	 */
	public function test_optimizers() {
		$found = $this->optimizers();
		if ( $found['manual'] ) {
			return $this->result(
				'flipset_optimizers',
				'recommended',
				__( 'An optimizer plugin may need a setting for the PDF viewer', 'flipset' ),
				sprintf(
					/* translators: 1: plugin names, 2: a folder path. */
					__( 'Flipset cannot set this for %1$s. If a viewer stays empty, exclude %2$s from JavaScript minify, combine and delay.', 'flipset' ),
					implode( ', ', $found['manual'] ),
					(string) wp_parse_url( FLIPSET_URL . 'assets/', PHP_URL_PATH )
				)
			);
		}
		$text = $found['handled']
			/* translators: %s: plugin names. */
			? sprintf( __( 'Flipset tells %s to leave the viewer scripts as they are.', 'flipset' ), implode( ', ', $found['handled'] ) )
			: __( 'No optimizer plugin that could change the viewer scripts was found.', 'flipset' );
		return $this->result( 'flipset_optimizers', 'good', __( 'The PDF viewer scripts are safe from optimizers', 'flipset' ), $text );
	}

	/**
	 * Active optimizer plugins: those Flipset excludes itself from, and the rest.
	 *
	 * @return array{handled: string[], manual: string[]}
	 */
	public function optimizers() {
		// Each entry: the constant or class that shows the plugin is running.
		$handled = array(
			'WP Rocket'           => defined( 'WP_ROCKET_VERSION' ),
			'W3 Total Cache'      => defined( 'W3TC' ),
			'Autoptimize'         => defined( 'AUTOPTIMIZE_PLUGIN_VERSION' ),
			'LiteSpeed Cache'     => defined( 'LSCWP_V' ),
			'SiteGround Optimizer' => defined( 'SiteGround_Optimizer\VERSION' ),
		);
		$manual  = array(
			'WP Fastest Cache' => class_exists( 'WpFastestCache', false ),
			'WP-Optimize'      => defined( 'WPO_VERSION' ),
			'Perfmatters'      => defined( 'PERFMATTERS_VERSION' ),
			'FlyingPress'      => defined( 'FLYING_PRESS_VERSION' ),
			'Hummingbird'      => defined( 'WPHB_VERSION' ),
		);
		/**
		 * Filter: flipset/health/optimizers
		 *
		 * @param array $found Names of the active plugins, under `handled` and `manual`.
		 */
		return apply_filters(
			'flipset/health/optimizers',
			array(
				'handled' => array_keys( array_filter( $handled ) ),
				'manual'  => array_keys( array_filter( $manual ) ),
			)
		);
	}

	/**
	 * Whether the server can send part of a PDF, so page 1 shows before the whole file arrives.
	 *
	 * Asks this site for the first kilobyte of one of its own PDFs.
	 *
	 * @return array
	 */
	public function test_range_requests() {
		$response = wp_remote_get(
			$this->probe_url(),
			array(
				'headers'             => array( 'Range' => 'bytes=0-1023' ),
				'timeout'             => 5,
				'limit_response_size' => 4096,
				/** This filter is documented in wp-includes/class-wp-http-streams.php */
				'sslverify'           => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
			)
		);
		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );

		if ( 206 === $code ) {
			return $this->result( 'flipset_range_requests', 'good', __( 'Your server can send PDFs in parts', 'flipset' ), __( 'Readers see the first page without waiting for the whole file.', 'flipset' ) );
		}
		if ( 200 === $code ) {
			return $this->result( 'flipset_range_requests', 'recommended', __( 'Your server sends the whole PDF at once', 'flipset' ), __( 'A request for part of a PDF returned the whole file, so large documents take longer to open. Ask your host to turn on HTTP range requests (Accept-Ranges: bytes) for PDF files.', 'flipset' ) );
		}
		return $this->result( 'flipset_range_requests', 'recommended', __( 'Range requests could not be checked', 'flipset' ), __( 'This site could not request one of its own PDF files. PDFs may still work; check that loopback requests are allowed and run this test again.', 'flipset' ) );
	}

	/**
	 * The newest Media Library PDF served by this site, or the bundled sample.
	 *
	 * @return string
	 */
	private function probe_url() {
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'application/pdf',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		$url = $ids ? (string) wp_get_attachment_url( $ids[0] ) : '';
		// A file offloaded to another host is not asked for: the check stays on this site.
		if ( '' !== $url && wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			return $url;
		}
		return FLIPSET_URL . 'assets/sample/flipset-sample.pdf';
	}

	/**
	 * A result in the shape Site Health expects.
	 *
	 * @param string $test        Test name.
	 * @param string $status      good or recommended.
	 * @param string $label       Heading.
	 * @param string $description Plain text.
	 * @return array
	 */
	private function result( $test, $status, $label, $description ) {
		return array(
			'label'       => $label,
			'status'      => $status,
			'badge'       => array(
				'label' => 'Flipset',
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html( $description ) . '</p>',
			'actions'     => '',
			'test'        => $test,
		);
	}
}
