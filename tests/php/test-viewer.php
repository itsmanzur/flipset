<?php
/**
 * Flipset_Viewer tests.
 *
 * @package Flipset
 */

class Test_Flipset_Viewer extends Flipset_TestCase {

	public function test_empty_file_returns_admin_notice_for_editors() {
		$html = Flipset::instance()->viewer->render_shortcode( array() );
		$this->assertStringContainsString( 'flipset-admin-notice', $html );
		$this->assertStringContainsString( 'no file URL', $html );
	}

	public function test_empty_file_is_blank_for_anonymous_visitors() {
		wp_set_current_user( 0 );
		$html = Flipset::instance()->viewer->render_shortcode( array() );
		$this->assertSame( '', $html );
	}

	public function test_render_includes_viewer_chrome_and_file_url() {
		$url  = 'https://example.com/docs/manual.pdf';
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'  => $url,
				'title' => 'Annual report',
				'page'  => '3',
			)
		);
		$this->assertStringContainsString( 'class="flipset-viewer"', $html );
		$this->assertStringContainsString( 'data-file="' . esc_url( $url ) . '"', $html );
		$this->assertStringContainsString( 'data-page="3"', $html );
		$this->assertStringContainsString( 'flipset-caption', $html );
		$this->assertStringContainsString( 'Annual report', $html );
		$this->assertStringContainsString( 'flipset-rotate', $html );
		$this->assertStringContainsString( 'flipset-download', $html );
		$this->assertStringContainsString( 'data-view="page"', $html );
		$this->assertStringContainsString( 'data-resume="1"', $html );
		$this->assertStringContainsString( 'flipset-find-status', $html );
		$this->assertStringContainsString( 'flipset-view', $html );
		$this->assertStringContainsString( 'flipset-pan', $html );
		$this->assertStringContainsString( 'flipset-more', $html );
		$this->assertStringContainsString( 'flipset-present', $html );
	}

	public function test_text_view_item_is_a_checkbox_item_and_can_be_hidden() {
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		// XPath, not a regex: newer WordPress versions write the attributes in their own order.
		$this->assertElement( '//button[contains(@class,"flipset-textview") and @role="menuitemcheckbox" and @aria-checked="false" and @aria-keyshortcuts="T"]', $html );
		// Switches in the menu report their state with aria-checked, which must survive kses.
		$this->assertElement( '//button[contains(@class,"flipset-pan") and @role="menuitemcheckbox" and @aria-checked="false"]', $html );
		$this->assertStringNotContainsString( 'aria-pressed', $this->more_menu( $html ) );

		$hidden = Flipset::instance()->viewer->render_shortcode(
			array(
				'file' => 'https://example.com/a.pdf',
				'hide' => 'textview',
			)
		);
		$this->assertStringNotContainsString( 'flipset-textview', $hidden );
		$this->assertSame( 'textview,pan', Flipset_Viewer::sanitize_hide_list( 'textview, pan, nonsense' ) );
	}

	/**
	 * The More tools menu's markup, from its opening tag to the end of the toolbar.
	 *
	 * @param string $html Viewer HTML.
	 * @return string
	 */
	private function more_menu( $html ) {
		$start = strpos( $html, 'flipset-more-menu' );
		$this->assertNotFalse( $start );
		$end = strpos( $html, 'flipset-page-live', $start );
		return substr( $html, $start, false === $end ? null : $end - $start );
	}

	public function test_branding_credit_is_off_by_default() {
		delete_option( 'flipset_settings' );
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertStringNotContainsString( 'flipset-branding', $html );
		$this->assertStringNotContainsString( 'Powered by Flipset', $html );
	}

	public function test_branding_credit_shows_only_when_enabled_in_settings() {
		update_option( 'flipset_settings', array( 'show_branding' => true ) );
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertStringContainsString( 'flipset-branding', $html );

		update_option( 'flipset_settings', array( 'show_branding' => false ) );
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertStringNotContainsString( 'flipset-branding', $html );
		delete_option( 'flipset_settings' );
	}

	public function test_download_and_print_can_be_hidden() {
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'     => 'https://example.com/a.pdf',
				'download' => 'false',
				'print'    => 'false',
			)
		);
		$this->assertStringNotContainsString( 'flipset-download', $html );
		$this->assertStringNotContainsString( 'flipset-print', $html );
	}

	public function test_view_and_resume_attributes() {
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'   => 'https://example.com/a.pdf',
				'view'   => 'scroll',
				'resume' => 'false',
			)
		);
		$this->assertStringContainsString( 'data-view="scroll"', $html );
		$this->assertStringContainsString( 'data-resume="0"', $html );

		$invalid = Flipset::instance()->viewer->render_shortcode(
			array(
				'file' => 'https://example.com/a.pdf',
				'view' => 'flip3d',
			)
		);
		$this->assertStringContainsString( 'data-view="page"', $invalid );
	}

	public function test_signed_file_url_keeps_a_stable_resume_key() {
		$plain = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertStringNotContainsString( 'data-resume-key', $plain );

		$sign = function () {
			return 'https://example.com/signed/123/abc/a.pdf';
		};
		add_filter( 'flipset/viewer_file_url', $sign );
		$signed = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		remove_filter( 'flipset/viewer_file_url', $sign );

		$this->assertStringContainsString( 'data-file="https://example.com/signed/123/abc/a.pdf"', $signed );
		$this->assertStringContainsString( 'data-resume-key="https://example.com/a.pdf"', $signed );
	}

	public function test_phone_toolbar_goes_to_the_bottom_by_default() {
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertMatchesRegularExpression( '/class="flipset-shell [^"]*has-bottom-bar/', $html );
		$this->assertTrue( Flipset_Viewer::bottom_bar() );
	}

	public function test_mobile_toolbar_filter_keeps_the_toolbar_on_top() {
		$to_top = function () {
			return 'top';
		};
		add_filter( 'flipset/mobile_toolbar', $to_top );
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		remove_filter( 'flipset/mobile_toolbar', $to_top );
		$this->assertStringNotContainsString( 'has-bottom-bar', $html );
	}

	public function test_mobile_toolbar_filter_receives_the_viewer_attributes() {
		$seen = null;
		$spy  = function ( $position, $atts ) use ( &$seen ) {
			$seen = $atts;
			return $position;
		};
		add_filter( 'flipset/mobile_toolbar', $spy, 10, 2 );
		Flipset::instance()->viewer->render_shortcode(
			array(
				'file'  => 'https://example.com/a.pdf',
				'title' => 'Menu',
			)
		);
		remove_filter( 'flipset/mobile_toolbar', $spy, 10 );
		$this->assertIsArray( $seen );
		$this->assertSame( 'Menu', $seen['title'] );
	}

	public function test_page_scrubber_is_on_by_default_and_reaches_the_script_config() {
		$this->assertTrue( Flipset_Viewer::page_scrubber() );
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertNotSame( '', $html );
		$data = wp_scripts()->get_data( 'flipset-viewer', 'data' );
		$this->assertIsString( $data );
		$this->assertStringContainsString( '"scrubber":"1"', $data );
	}

	public function test_lightbox_kind_accepts_three_controls_and_one_alias() {
		$this->assertSame( '', Flipset_Viewer::lightbox_kind( array() ) );
		$this->assertSame( 'button', Flipset_Viewer::lightbox_kind( array( 'lightbox' => 'Button' ) ) );
		$this->assertSame( 'cover', Flipset_Viewer::lightbox_kind( array( 'lightbox' => 'thumbnail' ) ) );
		$this->assertSame( 'link', Flipset_Viewer::lightbox_kind( array( 'lightbox' => 'link' ) ) );
		$this->assertSame( '', Flipset_Viewer::lightbox_kind( array( 'lightbox' => 'popup' ) ) );
	}

	public function test_lightbox_prints_a_link_control_and_a_hidden_dialog() {
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'     => 'https://example.com/a.pdf',
				'lightbox' => 'button',
				'label'    => 'Read it',
			)
		);
		$this->assertElement( '//a[@class="flipset-lightbox-open flipset-lightbox-button" and @href="https://example.com/a.pdf" and @aria-haspopup="dialog" and starts-with(@aria-controls,"flipset-lightbox-") and text()="Read it"]', $html );
		$this->assertElement( '//div[starts-with(@id,"flipset-lightbox-") and @class="flipset-lightbox" and @hidden and @role="dialog" and @aria-modal="true"]', $html );
		$this->assertElement( '//*[@data-flipset-defer="1" and @data-flipset-lightbox="1"]', $html );
		$this->assertStringContainsString( 'flipset-lightbox-close', $html );
	}

	public function test_lightbox_without_a_setting_leaves_the_viewer_in_the_page() {
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertStringNotContainsString( 'flipset-lightbox', $html );
		$this->assertStringNotContainsString( 'data-flipset-defer', $html );
	}

	public function test_lightbox_link_uses_the_file_name_when_there_is_no_title_or_label() {
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'     => 'https://example.com/docs/guide.pdf',
				'lightbox' => 'link',
			)
		);
		$this->assertMatchesRegularExpression( '/flipset-lightbox-link"[^>]*>guide\.pdf<\/a>/', $html );
	}

	public function test_link_domains_are_reduced_to_plain_host_names() {
		$this->assertSame(
			array( 'docs.example.com', 'cdn.example.net', 'example.org', 'localhost' ),
			Flipset_Viewer::parse_link_domains( "HTTPS://Docs.Example.com/x, bad_domain\ncdn.example.net:8080/f;www.example.org *.example.org localhost" )
		);
		$this->assertSame( array(), Flipset_Viewer::parse_link_domains( 'javascript:alert(1)' ) );
		$this->assertSame( array( 'a.example.com' ), Flipset_Viewer::parse_link_domains( array( 'a.example.com', 'a.example.com' ) ) );
	}

	public function test_pdf_link_lightbox_is_off_unless_the_site_turns_it_on() {
		delete_option( 'flipset_settings' );
		$this->assertNull( Flipset_Viewer::link_lightbox_rules() );
		$this->assertNull( Flipset_Viewer::link_lightbox_config() );

		update_option(
			'flipset_settings',
			array(
				'pdf_link_lightbox' => true,
				'pdf_link_selector' => ' .entry-content a ',
				'pdf_link_domains'  => 'Files.Example.com, bad_domain',
			)
		);
		$this->assertSame(
			array(
				'selector' => '.entry-content a',
				'domains'  => array( 'files.example.com' ),
			),
			Flipset_Viewer::link_lightbox_rules()
		);
		$config = Flipset_Viewer::link_lightbox_config();
		$this->assertSame( '.entry-content a', $config['selector'] );
		$this->assertSame( 'Document: %s', $config['docLabel'] );

		delete_option( 'flipset_settings' );
	}

	public function test_pdf_link_lightbox_with_no_rules_matches_only_marked_links() {
		update_option( 'flipset_settings', array( 'pdf_link_lightbox' => true ) );
		$this->assertSame(
			array(
				'selector' => '',
				'domains'  => array(),
			),
			Flipset_Viewer::link_lightbox_rules()
		);
		delete_option( 'flipset_settings' );
	}

	public function test_pdf_link_lightbox_rules_can_be_set_by_a_filter() {
		$filter = static function () {
			return array(
				'selector' => 'a.brochure',
				'domains'  => 'cdn.example.com example.org',
			);
		};
		add_filter( 'flipset/link_lightbox_rules', $filter );
		$rules = Flipset_Viewer::link_lightbox_rules();
		remove_filter( 'flipset/link_lightbox_rules', $filter );

		$this->assertSame( 'a.brochure', $rules['selector'] );
		$this->assertSame( array( 'cdn.example.com', 'example.org' ), $rules['domains'] );
	}

	public function test_pdf_link_lightbox_prints_one_template_in_the_footer() {
		delete_option( 'flipset_settings' );
		ob_start();
		Flipset::instance()->viewer->print_link_lightbox();
		$this->assertSame( '', ob_get_clean() );

		update_option( 'flipset_settings', array( 'pdf_link_lightbox' => true ) );
		ob_start();
		Flipset::instance()->viewer->print_link_lightbox();
		$html = ob_get_clean();

		$this->assertStringStartsWith( '<template id="flipset-link-lightbox">', $html );
		$this->assertStringEndsWith( '</template>', $html );
		$this->assertSame( 1, substr_count( $html, 'class="flipset-lightbox"' ) );
		$this->assertStringContainsString( 'data-hash="0"', $html );
		delete_option( 'flipset_settings' );
	}

	public function test_autoflip_is_off_unless_a_number_is_given() {
		$this->assertSame( 0.0, Flipset_Viewer::autoflip_seconds( array() ) );
		$this->assertSame( 0.0, Flipset_Viewer::autoflip_seconds( array( 'autoflip' => 'fast' ) ) );
		$this->assertSame( 0.0, Flipset_Viewer::autoflip_seconds( array( 'autoflip' => '0' ) ) );
		$this->assertSame( 5.0, Flipset_Viewer::autoflip_seconds( array( 'autoflip' => '5' ) ) );
		$this->assertSame( 2.0, Flipset_Viewer::autoflip_seconds( array( 'autoflip' => '0.3' ) ) );
		$this->assertSame( 120.0, Flipset_Viewer::autoflip_seconds( array( 'autoflip' => '9999' ) ) );

		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertStringNotContainsString( 'data-autoflip', $html );
		$this->assertStringNotContainsString( 'flipset-autoflip', $html );
	}

	public function test_autoflip_prints_its_setting_and_a_menu_item() {
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'          => 'https://example.com/a.pdf',
				'autoflip'      => '4',
				'autoflip_loop' => 'true',
			)
		);
		$this->assertStringContainsString( 'data-autoflip="4"', $html );
		$this->assertStringContainsString( 'data-autoflip-loop="1"', $html );
		$this->assertStringContainsString( 'flipset-autoflip', $html );
	}

	public function test_autoflip_can_be_hidden_from_the_toolbar() {
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'     => 'https://example.com/a.pdf',
				'autoflip' => '4',
				'hide'     => 'autoflip',
			)
		);
		$this->assertStringNotContainsString( 'data-autoflip', $html );
		$this->assertStringNotContainsString( 'flipset-autoflip', $html );
	}

	public function test_direction_defaults_to_auto_and_leaves_the_shell_alone() {
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertStringContainsString( 'data-direction="auto"', $html );
		$this->assertStringNotContainsString( 'is-rtl', $html );
		$this->assertDoesNotMatchRegularExpression( '/class="flipset-shell[^>]*\sdir=/', $html );
	}

	public function test_rtl_direction_mirrors_the_shell_from_the_first_paint() {
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'      => 'https://example.com/a.pdf',
				'direction' => 'rtl',
			)
		);
		$this->assertStringContainsString( 'data-direction="rtl"', $html );
		$this->assertMatchesRegularExpression( '/class="flipset-shell [^"]*is-rtl[^>]*\sdir="rtl"/', $html );
	}

	public function test_invalid_direction_falls_back_to_auto() {
		$this->assertSame( 'auto', Flipset_Viewer::book_direction( array( 'direction' => 'sideways' ) ) );
		$this->assertSame( 'ltr', Flipset_Viewer::book_direction( array( 'direction' => 'LTR' ) ) );
	}

	public function test_book_direction_filter_can_make_every_book_rtl() {
		$all_rtl = function () {
			return 'rtl';
		};
		add_filter( 'flipset/book_direction', $all_rtl );
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		remove_filter( 'flipset/book_direction', $all_rtl );
		$this->assertStringContainsString( 'data-direction="rtl"', $html );

		$junk = function () {
			return 'upside-down';
		};
		add_filter( 'flipset/book_direction', $junk );
		$this->assertSame( 'auto', Flipset_Viewer::book_direction() );
		remove_filter( 'flipset/book_direction', $junk );
	}

	public function test_saved_embed_keeps_a_valid_direction_only() {
		$id = Flipset_Embeds::save(
			array(
				'file'      => 'https://example.com/a.pdf',
				'direction' => 'rtl',
			)
		);
		$this->assertNotWPError( $id );
		$this->assertSame( 'rtl', Flipset_Embeds::get( $id )['direction'] );
	}

	public function test_page_scrubber_filter_turns_the_slider_off() {
		add_filter( 'flipset/page_scrubber', '__return_false' );
		$off = Flipset_Viewer::page_scrubber();
		remove_filter( 'flipset/page_scrubber', '__return_false' );
		$this->assertFalse( $off );
	}

	public function test_shortcuts_guide_lists_grouped_keys_and_survives_kses() {
		$groups = Flipset_Viewer::shortcut_groups();
		$this->assertCount( 3, $groups );
		foreach ( $groups as $group ) {
			$this->assertNotSame( '', $group['title'] );
			$this->assertNotEmpty( $group['rows'] );
			foreach ( $group['rows'] as $row ) {
				$this->assertIsString( $row[0] );
				$this->assertNotEmpty( $row[1] );
			}
		}

		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertStringContainsString( '<h4 class="flipset-shortcuts-heading">Turn pages</h4>', $html );
		$this->assertStringContainsString( '<kbd>?</kbd>', $html );
		$this->assertMatchesRegularExpression( '/aria-labelledby="flipset-shortcuts-title-\d+"/', $html );
		$this->assertStringContainsString( 'aria-keyshortcuts="?"', $html );
	}

	public function test_script_config_carries_the_error_state_wording() {
		Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$data = (string) wp_scripts()->get_data( 'flipset-viewer', 'data' );
		foreach ( array( 'retry', 'errNotFoundTitle', 'errDamagedTitle', 'errDeniedTitle', 'errServerTitle', 'errNetworkTitle', 'errRenderTitle' ) as $key ) {
			$this->assertStringContainsString( '"' . $key . '"', $data, $key );
		}
	}

	public function test_mode_attribute_shows_no_upsell_and_add_ons_can_take_over() {
		$atts = array(
			'file' => 'https://example.com/book.epub',
			'mode' => 'epub',
		);
		$html = Flipset::instance()->viewer->render_shortcode( $atts );
		$this->assertStringNotContainsString( 'flipset-locked', $html );
		$this->assertStringNotContainsString( 'Upgrade', $html );

		add_filter(
			'flipset/pre_render_viewer',
			function ( $output, $filter_atts ) {
				return 'epub' === $filter_atts['mode'] ? '<div class="my-epub"></div>' : $output;
			},
			10,
			2
		);
		$html = Flipset::instance()->viewer->render_shortcode( $atts );
		remove_all_filters( 'flipset/pre_render_viewer' );
		$this->assertStringContainsString( 'my-epub', $html );
	}

	public function test_shortcode_is_registered() {
		$this->assertTrue( shortcode_exists( 'flipset' ) );
	}

	public function test_render_enqueues_pdfjs_and_viewer() {
		Flipset::instance()->viewer->render_shortcode(
			array( 'file' => 'https://example.com/a.pdf' )
		);
		$this->assertTrue( wp_script_is( 'flipset-pdfjs', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'flipset-viewer', 'enqueued' ) );
		$this->assertTrue( wp_style_is( 'flipset-viewer', 'enqueued' ) );
	}

	public function test_viewer_atts_filter_can_inject_file() {
		add_filter(
			'flipset/viewer_atts',
			static function ( $atts ) {
				$atts['file'] = 'https://example.com/from-filter.pdf';
				return $atts;
			}
		);
		$html = Flipset::instance()->viewer->render_shortcode( array() );
		$this->assertStringContainsString( 'from-filter.pdf', $html );
		remove_all_filters( 'flipset/viewer_atts' );
	}

	/**
	 * @dataProvider allowed_file_urls
	 *
	 * @param string $input    Raw address.
	 * @param string $expected Clean address.
	 */
	public function test_sanitize_file_url_keeps_http_https_and_relative( $input, $expected ) {
		$this->assertSame( $expected, Flipset_Viewer::sanitize_file_url( $input ) );
	}

	/**
	 * @return array
	 */
	public function allowed_file_urls() {
		return array(
			'https'    => array( 'https://example.com/a.pdf', 'https://example.com/a.pdf' ),
			'http'     => array( 'http://example.com/a.pdf', 'http://example.com/a.pdf' ),
			'relative' => array( '/wp-content/uploads/a.pdf', '/wp-content/uploads/a.pdf' ),
			'trimmed'  => array( "  https://example.com/a.pdf\n", 'https://example.com/a.pdf' ),
		);
	}

	/**
	 * @dataProvider refused_file_urls
	 *
	 * @param mixed $input Raw address.
	 */
	public function test_sanitize_file_url_refuses_other_schemes( $input ) {
		$this->assertSame( '', Flipset_Viewer::sanitize_file_url( $input ) );
	}

	/**
	 * @return array
	 */
	public function refused_file_urls() {
		return array(
			'javascript' => array( 'javascript:alert(1)' ),
			'mixed case' => array( 'JaVaScRiPt:alert(1)' ),
			'data'       => array( 'data:application/pdf;base64,AAAA' ),
			'file'       => array( 'file:///etc/passwd' ),
			'ftp'        => array( 'ftp://example.com/a.pdf' ),
			'blob'       => array( 'blob:https://example.com/1234' ),
			'array'      => array( array( 'https://example.com/a.pdf' ) ),
			'empty'      => array( '' ),
		);
	}

	public function test_render_refuses_a_javascript_file_address() {
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'javascript:alert(1)' ) );
		$this->assertStringNotContainsString( 'javascript:', $html );
		$this->assertStringNotContainsString( 'data-file=', $html );
	}

	public function test_render_refuses_a_file_address_set_by_a_filter() {
		add_filter(
			'flipset/viewer_atts',
			static function ( $atts ) {
				$atts['file'] = 'data:text/html;base64,PHNjcmlwdD4=';
				return $atts;
			}
		);
		$html = Flipset::instance()->viewer->render_shortcode( array() );
		$this->assertStringNotContainsString( 'data:text/html', $html );
		remove_all_filters( 'flipset/viewer_atts' );
	}

	public function test_every_getdocument_call_turns_eval_off() {
		$files = array( 'flipset-viewer.js', 'flipset-thumbnail-gen.js', 'flipset-block.js' );
		foreach ( $files as $file ) {
			$code = file_get_contents( FLIPSET_DIR . 'assets/js/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a bundled script in a test.
			$this->assertNotFalse( $code, $file );
			$this->assertSame(
				preg_match_all( '/\.getDocument\(/', $code ),
				substr_count( $code, 'isEvalSupported: false' ),
				$file . ': every getDocument() call must set isEvalSupported: false (PDF.js CVE-2024-4367).'
			);
			$this->assertSame(
				preg_match_all( '/\.getDocument\(/', $code ),
				substr_count( $code, 'pdfjsParams(' ),
				$file . ': every getDocument() call must pass through Flipset.pdfjsParams() so images get their decoders.'
			);
		}
	}

	public function test_pdfjs_loader_is_registered_with_its_settings() {
		$this->reset_viewer_assets();
		Flipset_Viewer::register_pdfjs();
		$script = wp_scripts()->registered['flipset-pdfjs'];
		$this->assertStringContainsString( 'assets/js/flipset-pdfjs-loader', $script->src );
		$before = implode( '', (array) wp_scripts()->get_data( 'flipset-pdfjs', 'before' ) );
		$this->assertStringContainsString( 'window.FlipsetPdfjs = ', $before );
		$this->assertStringContainsString( '"version":"' . Flipset_Viewer::PDFJS_VERSION . '"', $before );
		$this->assertEmpty( wp_scripts()->get_data( 'flipset-pdfjs', 'after' ) );
	}

	public function test_bundled_pdfjs_files_exist_and_match_the_version() {
		$config = Flipset_Viewer::pdfjs_config();
		foreach ( array( 'modern', 'legacy' ) as $build ) {
			foreach ( array( 'lib', 'worker', 'renderer' ) as $part ) {
				$path = strtok( str_replace( FLIPSET_URL, FLIPSET_DIR, $config[ $build ][ $part ] ), '?' );
				$this->assertFileExists( $path, $build . ' ' . $part );
			}
		}
		foreach ( array( 'openjpeg.wasm', 'openjpeg_nowasm_fallback.js', 'jbig2.wasm', 'jbig2_nowasm_fallback.js', 'qcms_bg.wasm' ) as $file ) {
			$this->assertFileExists( str_replace( FLIPSET_URL, FLIPSET_DIR, $config['wasmUrl'] ) . $file );
		}
		$this->assertFileExists( str_replace( FLIPSET_URL, FLIPSET_DIR, $config['iccUrl'] ) . 'CGATS001Compat-v2-micro.icc' );
		$manifest = json_decode( (string) file_get_contents( FLIPSET_DIR . 'bin/vendor-checksums.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a repo file in a test.
		$this->assertSame( $manifest['version'], Flipset_Viewer::PDFJS_VERSION, 'Flipset_Viewer::PDFJS_VERSION must match bin/vendor-checksums.json.' );
	}

	public function test_worker_rendering_is_on_by_default_and_can_be_turned_off() {
		$this->assertTrue( Flipset_Viewer::pdfjs_config()['workerRender'] );
		add_filter( 'flipset/worker_rendering', '__return_false' );
		$config = Flipset_Viewer::pdfjs_config();
		remove_filter( 'flipset/worker_rendering', '__return_false' );
		$this->assertFalse( $config['workerRender'] );
	}

	public function test_poster_script_depends_on_the_loader() {
		$this->reset_viewer_assets();
		Flipset::instance()->viewer->enqueue_poster_assets();
		$this->assertContains( 'flipset-pdfjs', wp_scripts()->registered['flipset-poster']->deps );
	}
	/**
	 * Forget which viewer assets were enqueued, so a test sees only its own render.
	 */
	private function reset_viewer_assets() {
		$GLOBALS['wp_scripts'] = null;
		$GLOBALS['wp_styles']  = null;
		$property              = new ReflectionProperty( 'Flipset_Viewer', 'assets_enqueued' );
		$property->setAccessible( true );
		$property->setValue( Flipset::instance()->viewer, false );
	}

	public function test_poster_is_off_by_default() {
		delete_option( 'flipset_settings' );
		$this->reset_viewer_assets();
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );

		$this->assertStringNotContainsString( 'flipset-poster', $html );
		$this->assertStringNotContainsString( 'data-flipset-defer', $html );
		$this->assertTrue( wp_script_is( 'flipset-viewer', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'flipset-pdfjs', 'enqueued' ) );
	}

	public function test_poster_prints_cover_link_and_defers_viewer() {
		delete_option( 'flipset_settings' );
		$this->reset_viewer_assets();
		$url  = 'https://example.com/docs/catalogue.pdf';
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'   => $url,
				'title'  => 'Spring Catalogue',
				'poster' => 'true',
			)
		);

		$this->assertStringContainsString( 'class="flipset-poster"', $html );
		$this->assertStringContainsString( 'has-poster', $html );
		$this->assertStringContainsString( 'data-flipset-defer="1"', $html );
		$this->assertStringContainsString( 'data-flipset-poster="1"', $html );
		$this->assertElement( '//a[@class="flipset-poster-open" and @href="' . $url . '"]', $html );
		// Named by its visible text (title, then Open document), so speech matches the screen.
		$this->assertElement( '//a[@class="flipset-poster-open" and not(@aria-label)]', $html );
		$this->assertStringContainsString( 'flipset-poster-btn">Open document<', $html );
		$this->assertStringContainsString( 'flipset-poster-title">Spring Catalogue<', $html );
		$this->assertStringContainsString( 'flipset-poster-icon', $html );

		// Only the small poster script and the PDF.js loader it depends on (which fetches
		// nothing by itself): PDF.js and the viewer load on click.
		$this->assertTrue( wp_script_is( 'flipset-poster', 'enqueued' ) );
		$this->assertNotContains( 'flipset-pdfjs', wp_scripts()->queue );
		$this->assertFalse( wp_script_is( 'flipset-viewer', 'enqueued' ) );
		$this->assertTrue( wp_style_is( 'flipset-viewer', 'enqueued' ) );
	}

	public function test_poster_title_falls_back_to_file_name() {
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'   => 'https://example.com/files/user-guide.pdf?x=1',
				'poster' => 'true',
			)
		);
		$this->assertStringContainsString( 'flipset-poster-title">user-guide.pdf<', $html );
	}

	public function test_poster_uses_media_library_title() {
		$id   = $this->create_pdf_attachment( 'Library Titled PDF' );
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'   => wp_get_attachment_url( $id ),
				'poster' => 'true',
			)
		);
		$this->assertStringContainsString( 'flipset-poster-title">Library Titled PDF<', $html );
	}

	public function test_poster_site_default_and_per_embed_override() {
		update_option( 'flipset_settings', array( 'poster_mode' => true ) );

		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertStringContainsString( 'flipset-poster', $html );

		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'   => 'https://example.com/a.pdf',
				'poster' => 'false',
			)
		);
		$this->assertStringNotContainsString( 'flipset-poster', $html );

		delete_option( 'flipset_settings' );
	}

	public function test_library_viewers_never_use_poster() {
		update_option( 'flipset_settings', array( 'poster_mode' => true ) );
		$this->create_pdf_attachment( 'Poster Off In Library' );

		$html = Flipset::instance()->library->render_shortcode( array( 'search' => 'false' ) );
		$this->assertStringContainsString( 'Poster Off In Library', $html );
		$this->assertStringNotContainsString( 'flipset-poster', $html );

		delete_option( 'flipset_settings' );
	}

	public function test_poster_image_filter_can_force_icon() {
		add_filter( 'flipset/poster_image_id', '__return_zero' );
		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'   => 'https://example.com/a.pdf',
				'poster' => 'true',
			)
		);
		remove_filter( 'flipset/poster_image_id', '__return_zero' );
		$this->assertStringContainsString( 'flipset-poster-icon', $html );
		$this->assertStringNotContainsString( 'flipset-poster-image', $html );
	}
	public function test_saved_embed_keeps_poster_choice() {
		delete_option( 'flipset_settings' );
		$on  = Flipset_Embeds::save(
			array(
				'file'   => 'https://example.com/a.pdf',
				'poster' => 'true',
			)
		);
		$off = Flipset_Embeds::save(
			array(
				'file'   => 'https://example.com/a.pdf',
				'poster' => 'maybe',
			)
		);
		$this->assertNotWPError( $on );
		$this->assertNotWPError( $off );
		$this->assertSame( 'true', Flipset_Embeds::get( $on )['poster'] );
		$this->assertSame( '', Flipset_Embeds::get( $off )['poster'] );

		$html = Flipset::instance()->viewer->render_shortcode( array( 'id' => (string) $on ) );
		$this->assertStringContainsString( 'flipset-poster', $html );

		$html = Flipset::instance()->viewer->render_shortcode( array( 'id' => (string) $off ) );
		$this->assertStringNotContainsString( 'flipset-poster', $html );
	}

	/**
	 * Run a callback as if the page was served over HTTPS.
	 *
	 * @param callable $callback Callback.
	 * @return mixed Its return value.
	 */
	private function on_https( $callback ) {
		$had   = array_key_exists( 'HTTPS', $_SERVER );
		$value = $had ? $_SERVER['HTTPS'] : null;
		$_SERVER['HTTPS'] = 'on';
		try {
			return $callback();
		} finally {
			if ( $had ) {
				$_SERVER['HTTPS'] = $value;
			} else {
				unset( $_SERVER['HTTPS'] );
			}
		}
	}

	public function test_same_site_http_pdf_is_loaded_over_https_on_https_pages() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$http = 'http://' . $host . '/wp-content/uploads/a.pdf';

		$this->assertSame(
			'https://' . $host . '/wp-content/uploads/a.pdf',
			$this->on_https(
				function () use ( $http ) {
					return Flipset_Viewer::match_page_scheme( $http );
				}
			)
		);

		$html = $this->on_https(
			function () use ( $http ) {
				return Flipset::instance()->viewer->render_shortcode( array( 'file' => $http ) );
			}
		);
		$this->assertStringContainsString( 'data-file="https://' . $host . '/wp-content/uploads/a.pdf"', $html );
		$this->assertStringNotContainsString( 'http://' . $host . '/wp-content/uploads/a.pdf', $html );
	}

	public function test_page_scheme_leaves_other_urls_alone() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$keep = array(
			'http://other.example/a.pdf',
			'http://' . $host . ':8080/a.pdf',
			'https://' . $host . '/a.pdf',
			'/wp-content/uploads/a.pdf',
			'',
		);
		foreach ( $keep as $url ) {
			$this->assertSame(
				$url,
				$this->on_https(
					function () use ( $url ) {
						return Flipset_Viewer::match_page_scheme( $url );
					}
				),
				$url
			);
		}

		// On a plain http page nothing changes, not even this site's own address.
		unset( $_SERVER['HTTPS'] );
		$this->assertSame( 'http://' . $host . '/a.pdf', Flipset_Viewer::match_page_scheme( 'http://' . $host . '/a.pdf' ) );
	}

	public function test_accent_palette_picks_readable_shades() {
		$deep = Flipset_Viewer::accent_palette( '#000066' );
		$this->assertSame(
			array(
				'accent'   => '#000066',
				'hover'    => '#000052',
				'contrast' => '#ffffff',
				'light'    => '#9999c2',
			),
			$deep
		);

		// A pale accent takes dark text and needs no lightening for the dark toolbar.
		$pale = Flipset_Viewer::accent_palette( '#FD0' );
		$this->assertSame( '#ffdd00', $pale['accent'] );
		$this->assertSame( '#ffe433', $pale['hover'] );
		$this->assertSame( '#1d2327', $pale['contrast'] );
		$this->assertSame( '#ffdd00', $pale['light'] );

		foreach ( array( '', 'red', '2271b1', '#12345', '#2271b1;}', null ) as $bad ) {
			$this->assertNull( Flipset_Viewer::accent_palette( $bad ) );
		}
	}

	public function test_accent_setting_becomes_css_variables_once() {
		delete_option( 'flipset_settings' );
		$this->assertSame( '', Flipset_Viewer::theme_css() );

		update_option( 'flipset_settings', array( 'accent_color' => '#000066' ) );
		$css = ':root{--flipset-accent:#000066;--flipset-accent-hover:#000052;--flipset-accent-contrast:#ffffff;--flipset-accent-light:#9999c2}';
		$this->assertSame( $css, Flipset_Viewer::theme_css() );

		wp_deregister_style( 'flipset-viewer' );
		wp_register_style( 'flipset-viewer', 'https://example.com/flipset-viewer.css', array(), '1' );
		Flipset::instance()->viewer->add_theme_vars();
		Flipset::instance()->viewer->add_theme_vars();
		$this->assertSame( array( $css ), array_values( array_filter( (array) wp_styles()->get_data( 'flipset-viewer', 'after' ) ) ) );
		wp_deregister_style( 'flipset-viewer' );
	}

	public function test_toolbar_style_comes_from_the_embed_then_the_setting() {
		delete_option( 'flipset_settings' );
		$this->assertSame( '', Flipset_Viewer::toolbar_class( array() ) );
		$this->assertSame( ' flipset-toolbar-glass', Flipset_Viewer::toolbar_class( array( 'toolbar' => 'GLASS' ) ) );

		update_option( 'flipset_settings', array( 'toolbar_style' => 'light' ) );
		$this->assertSame( ' flipset-toolbar-light', Flipset_Viewer::toolbar_class( array( 'toolbar' => '' ) ) );
		$this->assertSame( '', Flipset_Viewer::toolbar_class( array( 'toolbar' => 'dark' ) ) );
		$this->assertSame( '', Flipset_Viewer::toolbar_class( array( 'toolbar' => 'neon' ) ) );

		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'    => 'https://example.com/a.pdf',
				'toolbar' => 'glass',
			)
		);
		$this->assertStringContainsString( 'flipset-toolbar-glass', $html );
		$this->assertStringNotContainsString( 'flipset-toolbar-light', $html );
	}

	public function test_theme_settings_are_sanitized() {
		delete_option( 'flipset_settings' );
		$admin = Flipset::instance()->admin;
		$clean = $admin->sanitize_settings(
			array(
				'accent_color'  => 'B32D2E',
				'toolbar_style' => 'glass',
			)
		);
		$this->assertSame( '#b32d2e', $clean['accent_color'] );
		$this->assertSame( 'glass', $clean['toolbar_style'] );

		update_option( 'flipset_settings', $clean );
		$clean = $admin->sanitize_settings(
			array(
				'accent_color'  => 'url(x)',
				'toolbar_style' => 'neon',
			)
		);
		$this->assertSame( '#b32d2e', $clean['accent_color'] );
		$this->assertSame( 'dark', $clean['toolbar_style'] );
		$this->assertSame( '', $admin->sanitize_settings( array( 'accent_color' => '' ) )['accent_color'] );
	}

	public function test_ratio_and_alignment_are_sanitized() {
		$this->assertSame( '16 / 9', Flipset_Viewer::sanitize_ratio( '16:9' ) );
		$this->assertSame( '3 / 4', Flipset_Viewer::sanitize_ratio( ' 3 / 4 ' ) );
		$this->assertSame( '1 / 1.414', Flipset_Viewer::sanitize_ratio( '1:1.414' ) );
		foreach ( array( '', '16', '16x9', '0:1', '1:0', '6:1', '1:6', '16:9;color:red', 'calc(1):2', null ) as $bad ) {
			$this->assertSame( '', Flipset_Viewer::sanitize_ratio( $bad ) );
		}

		$this->assertSame( 'full', Flipset_Viewer::sanitize_align( ' FULL ' ) );
		$this->assertSame( '', Flipset_Viewer::sanitize_align( 'left' ) );
	}

	public function test_sizing_attributes_shape_the_viewer() {
		$base = array( 'file' => 'https://example.com/a.pdf' );

		$html = Flipset::instance()->viewer->render_shortcode( $base );
		$this->assertStringContainsString( 'height:600px', $html );
		$this->assertStringNotContainsString( 'has-ratio', $html );
		$this->assertStringNotContainsString( 'has-sticky-toolbar', $html );

		$html = Flipset::instance()->viewer->render_shortcode(
			$base + array(
				'ratio'      => '16:9',
				'max_height' => '80vh',
				'sticky'     => 'true',
			)
		);
		$this->assertStringContainsString( 'aspect-ratio:16 / 9', $html );
		$this->assertStringContainsString( 'max-height:80vh', $html );
		$this->assertStringNotContainsString( 'height:600px', $html );
		$this->assertStringContainsString( 'has-ratio', $html );
		$this->assertStringContainsString( 'has-sticky-toolbar', $html );

		$html = Flipset::instance()->viewer->render_shortcode( $base + array( 'max_height' => 'url(x)' ) );
		$this->assertStringNotContainsString( 'max-height', $html );
	}

	public function test_fit_to_the_book_keeps_the_height_until_the_script_measures() {
		$this->assertSame( 'auto', Flipset_Viewer::sanitize_ratio( ' Auto ' ) );

		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'  => 'https://example.com/a.pdf',
				'ratio' => 'auto',
			)
		);
		$this->assertStringContainsString( 'is-fit-book', $html );
		$this->assertStringContainsString( 'height:600px', $html );
		$this->assertStringNotContainsString( 'aspect-ratio', $html );
		$this->assertStringNotContainsString( 'has-ratio', $html );
	}

	public function test_the_no_script_link_does_not_use_a_noscript_element() {
		// wp_kses() drops everything after a <noscript> element, which broke pages with two viewers.
		$html = Flipset::instance()->viewer->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertStringNotContainsString( '<noscript', $html );
		$this->assertStringContainsString( 'flipset-noscript', $html );
		$this->assertStringContainsString( 'flipset-shortcuts-modal', $html );
		$this->assertSame( substr_count( $html, '<div' ), substr_count( $html, '</div>' ) );
	}

	public function test_aligned_viewer_leaves_its_width_to_the_theme() {
		$base = array( 'file' => 'https://example.com/a.pdf' );

		$html = Flipset::instance()->viewer->render_shortcode( $base + array( 'align' => 'wide' ) );
		$this->assertStringContainsString( 'flipset-wrap alignwide', $html );
		$this->assertStringNotContainsString( 'width:100%', $html );

		$html = Flipset::instance()->viewer->render_shortcode(
			$base + array(
				'align'    => 'full',
				'sticky'   => 'true',
				'lightbox' => 'button',
			)
		);
		$this->assertStringNotContainsString( 'alignfull', $html );
		$this->assertStringNotContainsString( 'has-sticky-toolbar', $html );

		// The block puts the class on its own wrapper only.
		$html = do_blocks( '<!-- wp:flipset/viewer {"file":"https://example.com/a.pdf","align":"full"} /-->' );
		$this->assertSame( 1, substr_count( $html, 'alignfull' ) );
	}

	public function test_reading_theme_falls_back_to_the_site_setting() {
		$this->assertSame( 'auto', Flipset_Viewer::reading_theme( ' AUTO ' ) );
		$this->assertSame( 'light', Flipset_Viewer::reading_theme( '' ) );
		$this->assertSame( 'sepia', Flipset_Viewer::reading_theme( '', array( 'default_theme' => 'sepia' ) ) );
		$this->assertSame( 'light', Flipset_Viewer::reading_theme( 'neon', array( 'default_theme' => 'sepia' ) ) );

		update_option( 'flipset_settings', array( 'default_theme' => 'auto' ) );
		// The block sends an empty theme when its control is left on "Site default".
		$html = do_blocks( '<!-- wp:flipset/viewer {"file":"https://example.com/a.pdf"} /-->' );
		$this->assertStringContainsString( 'flipset-theme-auto', $html );
		$this->assertStringContainsString( 'data-theme="auto"', $html );

		$html = do_blocks( '<!-- wp:flipset/viewer {"file":"https://example.com/a.pdf","theme":"dark"} /-->' );
		$this->assertStringContainsString( 'flipset-theme-dark', $html );

		$clean = Flipset::instance()->admin->sanitize_settings( array( 'default_theme' => 'auto' ) );
		$this->assertSame( 'auto', $clean['default_theme'] );
	}

	public function test_high_contrast_is_a_reading_theme() {
		delete_option( 'flipset_settings' );
		$this->assertSame( 'contrast', Flipset_Viewer::reading_theme( 'contrast' ) );

		$html = Flipset::instance()->viewer->render_shortcode(
			array(
				'file'  => 'https://example.com/a.pdf',
				'theme' => 'contrast',
			)
		);
		$this->assertStringContainsString( 'flipset-theme-contrast', $html );
		$this->assertStringContainsString( 'data-theme="contrast"', $html );

		$clean = Flipset::instance()->admin->sanitize_settings( array( 'default_theme' => 'contrast' ) );
		$this->assertSame( 'contrast', $clean['default_theme'] );
	}

	public function test_one_viewer_can_have_its_own_accent() {
		delete_option( 'flipset_settings' );
		$base = array( 'file' => 'https://example.com/a.pdf' );

		$html = Flipset::instance()->viewer->render_shortcode( $base );
		$this->assertStringNotContainsString( '--flipset-accent', $html );

		$html = Flipset::instance()->viewer->render_shortcode( $base + array( 'accent' => '000066' ) );
		$this->assertStringContainsString( '--flipset-accent:#000066', $html );
		$this->assertStringContainsString( '--flipset-accent-light:#9999c2', $html );

		$html = Flipset::instance()->viewer->render_shortcode(
			$base + array(
				'accent'   => '#000066',
				'lightbox' => 'button',
			)
		);
		// The button sits outside the viewer, so the lightbox wrapper carries the colour too.
		$this->assertMatchesRegularExpression( '/class="flipset-lightbox-wrap" style="--flipset-accent:#000066/', $html );

		$html = Flipset::instance()->viewer->render_shortcode( $base + array( 'accent' => 'red;color:blue' ) );
		$this->assertStringNotContainsString( '--flipset-accent', $html );
		$this->assertStringNotContainsString( 'color:blue', $html );
	}
}
