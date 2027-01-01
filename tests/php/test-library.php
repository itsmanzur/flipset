<?php
/**
 * Flipset_Library tests.
 *
 * @package Flipset
 */

class Test_Flipset_Library extends Flipset_TestCase {

	public function test_shortcode_is_registered() {
		$this->assertTrue( shortcode_exists( 'flipset_library' ) );
	}

	public function test_empty_library_shows_empty_state() {
		$html = Flipset::instance()->library->render_shortcode( array() );
		$this->assertStringContainsString( 'flipset-library', $html );
		$this->assertStringContainsString( 'No documents found', $html );
		$this->assertStringContainsString( 'flipset-library-search', $html );
	}

	public function test_search_can_be_disabled() {
		$html = Flipset::instance()->library->render_shortcode( array( 'search' => 'false' ) );
		$this->assertStringNotContainsString( 'flipset-library-search', $html );
	}

	public function test_library_lists_pdf_attachment() {
		$this->create_pdf_attachment( 'Quarterly Report' );
		$html = Flipset::instance()->library->render_shortcode(
			array(
				'columns'  => '2',
				'search'   => 'false',
				'per_page' => '12',
			)
		);
		$this->assertStringContainsString( 'flipset-library-item', $html );
		$this->assertStringContainsString( 'Quarterly Report', $html );
		$this->assertStringContainsString( '--flipset-cols: 2', $html );
		$this->assertStringContainsString( 'flipset-viewer', $html );
	}

	public function test_invalid_columns_fall_back_to_default() {
		$this->create_pdf_attachment( 'Fallback PDF' );
		$html = Flipset::instance()->library->render_shortcode(
			array(
				'columns' => '99',
				'search'  => 'false',
			)
		);
		$this->assertStringContainsString( '--flipset-cols: 3', $html );
	}

	public function test_search_no_match_message() {
		$this->create_pdf_attachment( 'Something else' );
		$property = new ReflectionProperty( 'Flipset_Library', 'instance_n' );
		$property->setAccessible( true );
		$next = (int) $property->getValue() + 1;
		$_GET[ 'flipset_q_' . $next ] = 'zzzz-no-such-pdf';
		$html = Flipset::instance()->library->render_shortcode( array( 'search' => 'true' ) );
		unset( $_GET[ 'flipset_q_' . $next ] );
		$this->assertStringContainsString( 'No documents matched that search', $html );
	}

	/**
	 * Call a private Flipset_Library method.
	 *
	 * @param string $method Method name.
	 * @param mixed  ...$args Arguments.
	 * @return mixed
	 */
	private function call_private( $method, ...$args ) {
		$reflection = new ReflectionMethod( 'Flipset_Library', $method );
		$reflection->setAccessible( true );
		return $reflection->invoke( Flipset::instance()->library, ...$args );
	}

	/**
	 * Instance number the next rendered library will get (names its query vars).
	 *
	 * @return int
	 */
	private function next_library_uid() {
		$property = new ReflectionProperty( 'Flipset_Library', 'instance_n' );
		$property->setAccessible( true );
		return (int) $property->getValue() + 1;
	}

	/**
	 * Three PDFs whose date, title ascending and title descending orders all differ.
	 * Newest first: Bravo, Alpha, Charlie.
	 */
	private function create_ordered_pdfs() {
		$dates = array(
			'Bravo'   => '-1 day',
			'Alpha'   => '-2 days',
			'Charlie' => '-3 days',
		);
		foreach ( $dates as $title => $offset ) {
			$id   = $this->create_pdf_attachment( $title );
			$time = strtotime( $offset );
			wp_update_post(
				array(
					'ID'            => $id,
					'post_date'     => gmdate( 'Y-m-d H:i:s', $time ),
					'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $time ),
				)
			);
		}
	}

	/**
	 * Titles of the rendered cards, in order.
	 *
	 * @param string $html Library HTML.
	 * @return string[]
	 */
	private function card_order( $html ) {
		preg_match_all( '/flipset-library-title">([^<]+)</', $html, $matches );
		return $matches[1];
	}

	public function test_new_attributes_default_to_the_previous_markup() {
		$this->create_pdf_attachment( 'Plain' );
		$html = Flipset::instance()->library->render_shortcode( array() );
		$this->assertStringContainsString( 'flipset-library-search', $html );
		$this->assertStringNotContainsString( '<select', $html );
		$this->assertStringNotContainsString( 'flipset-library-sort', $html );
		$this->assertStringNotContainsString( 'flipset-library-layout', $html );
		// Always there with a search box, so an in-place search can be announced.
		$this->assertStringContainsString( 'flipset-library-status', $html );
		$this->assertStringNotContainsString( 'flipset-library-count', $html );
		$this->assertStringNotContainsString( 'is-layout-list', $html );
	}

	public function test_invalid_new_attribute_values_fall_back_to_defaults() {
		$this->create_pdf_attachment( 'Plain' );
		$html = Flipset::instance()->library->render_shortcode(
			array(
				'sort_control'  => 'maybe',
				'layout'        => 'banana',
				'layout_toggle' => 'x',
			)
		);
		$this->assertStringNotContainsString( '<select', $html );
		$this->assertStringNotContainsString( 'flipset-library-layout', $html );
		$this->assertStringNotContainsString( 'is-layout-list', $html );
	}

	public function test_sort_control_renders_a_labelled_select_with_four_choices() {
		$this->create_pdf_attachment( 'Plain' );
		$html = Flipset::instance()->library->render_shortcode( array( 'sort_control' => 'true' ) );
		$this->assertMatchesRegularExpression( '/<label[^>]*for="flipset_sort_\d+"[^>]*>Sort documents<\/label>/', $html );
		$this->assertElement( '//select[starts-with(@id,"flipset_sort_") and starts-with(@name,"flipset_sort_")]', $html );
		foreach ( array( 'Newest', 'Oldest', 'Title A–Z', 'Title Z–A' ) as $label ) {
			$this->assertStringContainsString( '>' . $label . '</option>', $html );
		}
		$this->assertStringNotContainsString( 'Default order', $html );
		$this->assertStringContainsString( 'role="status"', $html );
	}

	public function test_sort_control_accepts_a_real_boolean_from_the_block() {
		$this->create_pdf_attachment( 'Plain' );
		$html = Flipset::instance()->library->render_shortcode( array( 'sort_control' => true ) );
		$this->assertStringContainsString( '<select', $html );
	}

	public function test_sort_menu_works_without_the_search_box() {
		$this->create_pdf_attachment( 'Plain' );
		$html = Flipset::instance()->library->render_shortcode(
			array(
				'search'       => 'false',
				'sort_control' => 'true',
			)
		);
		$this->assertStringContainsString( '<select', $html );
		$this->assertStringContainsString( 'class="flipset-library-sort"', $html );
		$this->assertStringNotContainsString( 'flipset-library-search', $html );
	}

	public function test_orderby_without_a_menu_entry_gets_a_default_order_option() {
		$this->create_pdf_attachment( 'Plain' );
		$html = Flipset::instance()->library->render_shortcode(
			array(
				'orderby'      => 'modified',
				'sort_control' => 'true',
			)
		);
		$this->assertStringContainsString( '>Default order</option>', $html );
	}

	public function test_sort_query_var_orders_the_grid() {
		$this->create_ordered_pdfs();
		$expected = array(
			'newest'     => array( 'Bravo', 'Alpha', 'Charlie' ),
			'oldest'     => array( 'Charlie', 'Alpha', 'Bravo' ),
			'title-asc'  => array( 'Alpha', 'Bravo', 'Charlie' ),
			'title-desc' => array( 'Charlie', 'Bravo', 'Alpha' ),
		);
		foreach ( $expected as $sort => $order ) {
			$var          = 'flipset_sort_' . $this->next_library_uid();
			$_GET[ $var ] = $sort;
			$html         = Flipset::instance()->library->render_shortcode(
				array(
					'search'       => 'false',
					'sort_control' => 'true',
				)
			);
			unset( $_GET[ $var ] );
			$this->assertSame( $order, $this->card_order( $html ), $sort );
			$this->assertElement( '//option[@value="' . $sort . '" and @selected]', $html );
		}
	}

	public function test_sort_query_var_is_ignored_when_the_control_is_off() {
		$this->create_ordered_pdfs();
		$var          = 'flipset_sort_' . $this->next_library_uid();
		$_GET[ $var ] = 'title-desc';
		$html         = Flipset::instance()->library->render_shortcode( array( 'search' => 'false' ) );
		unset( $_GET[ $var ] );
		$this->assertSame( array( 'Bravo', 'Alpha', 'Charlie' ), $this->card_order( $html ) );
	}

	public function test_unknown_sort_value_keeps_the_shortcode_order() {
		$this->create_ordered_pdfs();
		$var          = 'flipset_sort_' . $this->next_library_uid();
		$_GET[ $var ] = 'title-desc; DROP TABLE';
		$html         = Flipset::instance()->library->render_shortcode(
			array(
				'search'       => 'false',
				'sort_control' => 'true',
			)
		);
		unset( $_GET[ $var ] );
		$this->assertSame( array( 'Bravo', 'Alpha', 'Charlie' ), $this->card_order( $html ) );
	}

	public function test_resolve_sort_maps_choices_onto_orderby_and_order() {
		$this->assertSame( array( 'date', 'DESC', 'newest' ), $this->call_private( 'resolve_sort', 'date', 'DESC', '' ) );
		$this->assertSame( array( 'date', 'ASC', 'oldest' ), $this->call_private( 'resolve_sort', 'date', 'ASC', '' ) );
		$this->assertSame( array( 'title', 'ASC', 'title-asc' ), $this->call_private( 'resolve_sort', 'title', 'ASC', '' ) );
		$this->assertSame( array( 'title', 'DESC', 'title-desc' ), $this->call_private( 'resolve_sort', 'title', 'DESC', '' ) );
		// No menu entry for it: the shortcode's own order stays, nothing is selected.
		$this->assertSame( array( 'modified', 'DESC', '' ), $this->call_private( 'resolve_sort', 'modified', 'DESC', '' ) );
		// A requested key wins over the shortcode attributes.
		$this->assertSame( array( 'date', 'ASC', 'oldest' ), $this->call_private( 'resolve_sort', 'title', 'ASC', 'oldest' ) );
		// Unknown keys are ignored.
		$this->assertSame( array( 'title', 'ASC', 'title-asc' ), $this->call_private( 'resolve_sort', 'title', 'ASC', 'bogus' ) );
	}

	public function test_layout_attribute_is_whitelisted() {
		$this->assertSame( 'list', $this->call_private( 'sanitize_layout', 'list' ) );
		$this->assertSame( 'list', $this->call_private( 'sanitize_layout', ' LIST ' ) );
		$this->assertSame( 'grid', $this->call_private( 'sanitize_layout', 'grid' ) );
		$this->assertSame( 'grid', $this->call_private( 'sanitize_layout', 'banana' ) );
		$this->assertSame( 'grid', $this->call_private( 'sanitize_layout', '' ) );
		$this->assertSame( 'grid', $this->call_private( 'sanitize_layout', null ) );
		$this->assertSame( 'grid', $this->call_private( 'sanitize_layout', array( 'list' ) ) );
	}

	public function test_list_layout_and_switch_markup() {
		$this->create_pdf_attachment( 'Plain' );
		$html = Flipset::instance()->library->render_shortcode(
			array(
				'layout'        => 'list',
				'layout_toggle' => 'true',
			)
		);
		$this->assertStringContainsString( 'flipset-library is-layout-list', $html );
		$this->assertElement( '//*[@data-layout="list" and @aria-pressed="true"]', $html );
		$this->assertElement( '//*[@data-layout="grid" and @aria-pressed="false"]', $html );
		$this->assertStringContainsString( 'aria-label="Layout"', $html );

		$grid = Flipset::instance()->library->render_shortcode( array( 'layout_toggle' => 'true' ) );
		$this->assertStringNotContainsString( 'is-layout-list', $grid );
		$this->assertElement( '//*[@data-layout="grid" and @aria-pressed="true"]', $grid );
	}

	public function test_page_count_label_is_singular_plural_or_missing() {
		$this->assertSame( '', $this->call_private( 'page_count_label', 0 ) );
		$this->assertSame( '', $this->call_private( 'page_count_label', '' ) );
		$this->assertSame( '1 page', $this->call_private( 'page_count_label', 1 ) );
		$this->assertSame( '12 pages', $this->call_private( 'page_count_label', '12' ) );
		$this->assertSame( '1,234 pages', $this->call_private( 'page_count_label', 1234 ) );
	}

	public function test_card_shows_the_page_count_only_when_it_is_stored() {
		$id = $this->create_pdf_attachment( 'Counted' );

		$html = Flipset::instance()->library->render_shortcode( array( 'search' => 'false' ) );
		$this->assertMatchesRegularExpression( '/flipset-library-meta">PDF · [\d.,]+ [A-Za-z]+</', $html );
		$this->assertDoesNotMatchRegularExpression( '/flipset-library-meta">[^<]*\bpages?\b/', $html );

		update_post_meta( $id, Flipset_SEO::META_PAGES, 12 );
		$html = Flipset::instance()->library->render_shortcode( array( 'search' => 'false' ) );
		$this->assertMatchesRegularExpression( '/flipset-library-meta">PDF · 12 pages · /', $html );

		update_post_meta( $id, Flipset_SEO::META_PAGES, 1 );
		$html = Flipset::instance()->library->render_shortcode( array( 'search' => 'false' ) );
		$this->assertMatchesRegularExpression( '/flipset-library-meta">PDF · 1 page · /', $html );

		update_post_meta( $id, Flipset_SEO::META_PAGES, 0 );
		$html = Flipset::instance()->library->render_shortcode( array( 'search' => 'false' ) );
		$this->assertDoesNotMatchRegularExpression( '/flipset-library-meta">[^<]*\bpages?\b/', $html );
	}

	public function test_allowed_html_keeps_select_and_option() {
		$html = wp_kses( '<select name="x"><option value="a" selected="selected">A</option></select>', Flipset_Viewer::allowed_html() );
		$this->assertStringContainsString( '<select name="x">', $html );
		$this->assertElement( '//select[@name="x"]/option[@value="a" and @selected and text()="A"]', $html );
	}

	public function test_hidden_pdf_is_left_out_of_full_library() {
		$this->create_pdf_attachment( 'Public Brochure' );
		$secret = $this->create_pdf_attachment( 'Private Payroll' );

		Flipset_Library::set_hidden( $secret, true );
		$this->assertTrue( Flipset_Library::is_hidden( $secret ) );

		$html = Flipset::instance()->library->render_shortcode( array( 'search' => 'false' ) );
		$this->assertStringContainsString( 'Public Brochure', $html );
		$this->assertStringNotContainsString( 'Private Payroll', $html );

		Flipset_Library::set_hidden( $secret, false );
		$this->assertFalse( Flipset_Library::is_hidden( $secret ) );
		$this->assertSame( '', get_post_meta( $secret, Flipset_Library::META_HIDDEN, true ) );

		$html = Flipset::instance()->library->render_shortcode( array( 'search' => 'false' ) );
		$this->assertStringContainsString( 'Private Payroll', $html );
	}

	public function test_hidden_pdf_is_left_out_of_library_search() {
		$secret = $this->create_pdf_attachment( 'Hidden Findable' );
		Flipset_Library::set_hidden( $secret, true );

		$next                         = $this->next_library_uid();
		$_GET[ 'flipset_q_' . $next ] = 'Findable';
		$html                         = Flipset::instance()->library->render_shortcode( array( 'search' => 'true' ) );
		unset( $_GET[ 'flipset_q_' . $next ] );

		$this->assertStringNotContainsString( 'Hidden Findable', $html );
		$this->assertStringContainsString( 'No documents matched that search', $html );
	}

	public function test_ids_lists_only_those_pdfs_in_any_hidden_state() {
		$a = $this->create_pdf_attachment( 'Alpha Doc' );
		$this->create_pdf_attachment( 'Beta Doc' );
		$c = $this->create_pdf_attachment( 'Gamma Doc' );
		Flipset_Library::set_hidden( $c, true );

		$html = Flipset::instance()->library->render_shortcode(
			array(
				'search' => 'false',
				'ids'    => $a . ', ' . $c,
			)
		);
		$this->assertStringContainsString( 'Alpha Doc', $html );
		$this->assertStringContainsString( 'Gamma Doc', $html );
		$this->assertStringNotContainsString( 'Beta Doc', $html );
	}

	public function test_ids_from_block_array_and_non_pdf_ids_are_ignored() {
		$a    = $this->create_pdf_attachment( 'Block Picked' );
		$post = self::factory()->post->create( array( 'post_title' => 'Plain Post Not PDF' ) );

		$html = Flipset::instance()->library->render_shortcode(
			array(
				'search' => 'false',
				'ids'    => array( $a, $post ),
			)
		);
		$this->assertStringContainsString( 'Block Picked', $html );
		$this->assertStringNotContainsString( 'Plain Post Not PDF', $html );
	}

	public function test_exclude_removes_pdfs_with_and_without_ids() {
		$a = $this->create_pdf_attachment( 'Keep Me' );
		$b = $this->create_pdf_attachment( 'Drop Me' );

		$html = Flipset::instance()->library->render_shortcode(
			array(
				'search'  => 'false',
				'exclude' => (string) $b,
			)
		);
		$this->assertStringContainsString( 'Keep Me', $html );
		$this->assertStringNotContainsString( 'Drop Me', $html );

		$html = Flipset::instance()->library->render_shortcode(
			array(
				'search'  => 'false',
				'ids'     => $a . ',' . $b,
				'exclude' => (string) $b,
			)
		);
		$this->assertStringContainsString( 'Keep Me', $html );
		$this->assertStringNotContainsString( 'Drop Me', $html );
	}

	public function test_ids_that_are_all_excluded_show_nothing() {
		$this->create_pdf_attachment( 'Other Doc' );
		$b = $this->create_pdf_attachment( 'Only Doc' );

		$html = Flipset::instance()->library->render_shortcode(
			array(
				'search'  => 'false',
				'ids'     => (string) $b,
				'exclude' => (string) $b,
			)
		);
		$this->assertStringNotContainsString( 'Only Doc', $html );
		$this->assertStringNotContainsString( 'Other Doc', $html );
		$this->assertStringContainsString( 'No documents found', $html );
	}

	public function test_parse_ids() {
		$this->assertSame( array( 12, 34, 56 ), Flipset_Library::parse_ids( '12, 34 56' ) );
		$this->assertSame( array( 12, 34 ), Flipset_Library::parse_ids( '12,12,34' ) );
		$this->assertSame( array( 7 ), Flipset_Library::parse_ids( array( 7, '7', 'x', -3, 0 ) ) );
		$this->assertSame( array(), Flipset_Library::parse_ids( '' ) );
		$this->assertSame( array(), Flipset_Library::parse_ids( 'abc, 1.5, -2' ) );
		$this->assertSame( array(), Flipset_Library::parse_ids( null ) );
		$this->assertCount( Flipset_Library::MAX_IDS, Flipset_Library::parse_ids( implode( ',', range( 1, Flipset_Library::MAX_IDS + 50 ) ) ) );
	}

	public function test_set_hidden_ignores_zero_id() {
		Flipset_Library::set_hidden( 0, true );
		$this->assertFalse( Flipset_Library::is_hidden( 0 ) );
	}

	public function test_att_flag_falls_back_for_unrecognised_values() {
		$this->assertTrue( $this->call_private( 'att_flag', 'maybe', true ) );
		$this->assertFalse( $this->call_private( 'att_flag', 'maybe', false ) );
		$this->assertTrue( $this->call_private( 'att_flag', '', true ) );
		$this->assertFalse( $this->call_private( 'att_flag', 'off', true ) );
		$this->assertTrue( $this->call_private( 'att_flag', true, false ) );
	}

	/**
	 * Put a new PDF in a category.
	 *
	 * @param string $title    Document title.
	 * @param string $category Category name.
	 * @param string $tag      Tag name, or an empty string.
	 * @return int Attachment ID.
	 */
	private function create_categorised_pdf( $title, $category, $tag = '' ) {
		$id   = $this->create_pdf_attachment( $title );
		$term = term_exists( $category, Flipset_Terms::CATEGORY );
		if ( ! $term ) {
			$term = wp_insert_term( $category, Flipset_Terms::CATEGORY );
		}
		wp_set_object_terms( $id, array( (int) $term['term_id'] ), Flipset_Terms::CATEGORY );
		if ( '' !== $tag ) {
			wp_set_object_terms( $id, $tag, Flipset_Terms::TAG );
		}
		return $id;
	}

	public function test_category_attribute_limits_the_list() {
		$this->create_categorised_pdf( 'Annual figures', 'Reports' );
		$this->create_categorised_pdf( 'Lunch card', 'Menus' );
		$this->create_pdf_attachment( 'Loose leaf' );

		$html = Flipset::instance()->library->render_shortcode( array( 'category' => 'reports' ) );
		$this->assertStringContainsString( 'Annual figures', $html );
		$this->assertStringNotContainsString( 'Lunch card', $html );
		$this->assertStringNotContainsString( 'Loose leaf', $html );

		$html = Flipset::instance()->library->render_shortcode( array( 'category' => 'reports, menus' ) );
		$this->assertStringContainsString( 'Annual figures', $html );
		$this->assertStringContainsString( 'Lunch card', $html );
		$this->assertStringNotContainsString( 'Loose leaf', $html );
	}

	public function test_unknown_category_lists_nothing() {
		$this->create_categorised_pdf( 'Annual figures', 'Reports' );
		$html = Flipset::instance()->library->render_shortcode( array( 'category' => 'no-such-category' ) );
		$this->assertStringNotContainsString( 'Annual figures', $html );
		$this->assertStringContainsString( 'No documents found', $html );
	}

	public function test_tag_attribute_limits_the_list() {
		$this->create_categorised_pdf( 'Signed copy', 'Reports', 'signed' );
		$this->create_categorised_pdf( 'Draft copy', 'Reports' );
		$html = Flipset::instance()->library->render_shortcode( array( 'tag' => 'signed' ) );
		$this->assertStringContainsString( 'Signed copy', $html );
		$this->assertStringNotContainsString( 'Draft copy', $html );
	}

	public function test_filter_is_off_by_default() {
		$this->create_categorised_pdf( 'Annual figures', 'Reports' );
		$html = Flipset::instance()->library->render_shortcode( array() );
		$this->assertStringNotContainsString( 'flipset-library-filters', $html );
	}

	public function test_filter_offers_only_categories_with_a_listed_pdf() {
		$this->create_categorised_pdf( 'Annual figures', 'Reports' );
		$hidden = $this->create_categorised_pdf( 'Secret card', 'Menus' );
		Flipset_Library::set_hidden( $hidden, true );
		wp_insert_term( 'Empty shelf', Flipset_Terms::CATEGORY );

		$html = Flipset::instance()->library->render_shortcode( array( 'filter' => 'true' ) );
		$this->assertElement( '//nav[contains(@class,"flipset-library-filters")]//a[@aria-current="true" and text()="All"]', $html );
		$this->assertElement( '//a[@class="flipset-library-chip" and text()="Reports"]', $html );
		$this->assertStringNotContainsString( 'Menus', $html );
		$this->assertStringNotContainsString( 'Empty shelf', $html );
	}

	public function test_filter_query_var_narrows_the_list() {
		$this->create_categorised_pdf( 'Annual figures', 'Reports' );
		$this->create_categorised_pdf( 'Lunch card', 'Menus' );
		$next = $this->next_library_uid();

		$_GET[ 'flipset_cat_' . $next ] = 'menus';
		$html = Flipset::instance()->library->render_shortcode( array( 'filter' => 'true' ) );
		unset( $_GET[ 'flipset_cat_' . $next ] );

		$this->assertStringContainsString( 'Lunch card', $html );
		$this->assertStringNotContainsString( 'Annual figures', $html );
		$this->assertElement( '//a[@aria-current="true" and text()="Menus"]', $html );
	}

	public function test_filter_cannot_widen_the_category_attribute() {
		$this->create_categorised_pdf( 'Annual figures', 'Reports' );
		$this->create_categorised_pdf( 'Lunch card', 'Menus' );
		$next = $this->next_library_uid();

		$_GET[ 'flipset_cat_' . $next ] = 'menus';
		$html = Flipset::instance()->library->render_shortcode(
			array(
				'filter'   => 'true',
				'category' => 'reports',
			)
		);
		unset( $_GET[ 'flipset_cat_' . $next ] );

		$this->assertStringContainsString( 'Annual figures', $html );
		$this->assertStringNotContainsString( 'Lunch card', $html );
	}

	public function test_parse_slugs() {
		$this->assertSame( array( 'reports', 'annual-reports' ), Flipset_Terms::parse_slugs( ' reports , Annual Reports,,reports' ) );
		$this->assertSame( array(), Flipset_Terms::parse_slugs( null ) );
	}

	public function test_page_numbers_are_the_default() {
		$this->create_pdf_attachment( 'One' );
		$this->create_pdf_attachment( 'Two' );
		$html = Flipset::instance()->library->render_shortcode( array( 'per_page' => '1' ) );
		$this->assertStringContainsString( 'flipset-library-pager', $html );
		$this->assertStringNotContainsString( 'flipset-library-more', $html );
	}

	public function test_load_more_links_to_the_next_page() {
		$this->create_pdf_attachment( 'One' );
		$this->create_pdf_attachment( 'Two' );
		$next = $this->next_library_uid();
		$html = Flipset::instance()->library->render_shortcode(
			array(
				'per_page'   => '1',
				'pagination' => 'load_more',
			)
		);
		$this->assertStringNotContainsString( 'flipset-library-pager', $html );
		$this->assertElement( '//a[@class="flipset-library-more-btn" and contains(@href,"flipset_page_' . $next . '=2")]', $html );
		$this->assertStringContainsString( 'flipset-library-status', $html );
	}

	public function test_load_more_button_is_gone_on_the_last_page() {
		$this->create_pdf_attachment( 'One' );
		$this->create_pdf_attachment( 'Two' );
		$next = $this->next_library_uid();

		$_GET[ 'flipset_page_' . $next ] = '2';
		$html = Flipset::instance()->library->render_shortcode(
			array(
				'per_page'   => '1',
				'pagination' => 'load_more',
			)
		);
		unset( $_GET[ 'flipset_page_' . $next ] );

		$this->assertElement( '//div[@class="flipset-library-more" and @data-loaded="1 more document loaded."]', $html );
		$this->assertStringNotContainsString( 'flipset-library-more-btn', $html );
	}

	/**
	 * Render the library as if the visitor had searched.
	 *
	 * @param string $search Search text.
	 * @param array  $atts   Shortcode attributes.
	 * @return string
	 */
	private function render_search( $search, $atts = array() ) {
		$next = $this->next_library_uid();

		$_GET[ 'flipset_q_' . $next ] = $search;
		$html = Flipset::instance()->library->render_shortcode( $atts );
		unset( $_GET[ 'flipset_q_' . $next ] );
		return $html;
	}

	public function test_search_result_shows_the_matching_text() {
		$id = $this->create_pdf_attachment( 'Handbook' );
		update_post_meta( $id, Flipset_SEO::META_TEXT, str_repeat( 'Opening words about the office. ', 10 ) . 'The Warranty lasts two years <b>only</b>. ' . str_repeat( 'Closing words. ', 20 ) );

		$html = $this->render_search( 'warranty' );
		$this->assertElement( '//span[@class="flipset-library-snippet"]/mark[text()="Warranty"]', $html );
		$this->assertStringContainsString( '… ', $html );
		$this->assertStringNotContainsString( '<b>', $html );
	}

	public function test_snippet_handles_non_latin_text() {
		$id = $this->create_pdf_attachment( 'Bangla' );
		update_post_meta( $id, Flipset_SEO::META_TEXT, str_repeat( 'আমাদের অফিসের কথা। ', 30 ) . 'ওয়ারেন্টি দুই বছর। ' . str_repeat( 'শেষের কথা। ', 30 ) );

		$html = $this->render_search( 'ওয়ারেন্টি' );
		$this->assertElement( '//span[@class="flipset-library-snippet"]/mark[text()="ওয়ারেন্টি"]', $html );
	}

	public function test_snippets_can_be_turned_off() {
		$id = $this->create_pdf_attachment( 'Handbook' );
		update_post_meta( $id, Flipset_SEO::META_TEXT, 'The warranty lasts two years.' );

		$html = $this->render_search( 'warranty', array( 'snippets' => 'false' ) );
		$this->assertStringContainsString( 'Handbook', $html );
		$this->assertStringNotContainsString( 'flipset-library-snippet', $html );
	}

	public function test_search_result_opens_at_the_words_found() {
		$id = $this->create_pdf_attachment( 'Handbook' );
		update_post_meta( $id, Flipset_SEO::META_TEXT, 'The annual fee. ' . str_repeat( 'Filler text. ', 40 ) . 'The Annual Report is out.' );

		// The words side by side win over the first of them alone.
		$html = $this->render_search( 'annual report' );
		$this->assertElement( '//button[@data-find="Annual Report"]', $html );

		$html = $this->render_search( 'annual report', array( 'snippets' => 'false' ) );
		$this->assertElement( '//button[@data-find="Annual Report"]', $html );

		$this->assertStringNotContainsString( 'data-find', $this->render_search( 'handbook' ) );

		// An add-on that holds back the snippet holds back the jump too.
		add_filter( 'flipset/library_snippet', '__return_empty_string' );
		$html = $this->render_search( 'annual report' );
		remove_filter( 'flipset/library_snippet', '__return_empty_string' );
		$this->assertStringNotContainsString( 'data-find', $html );
	}

	public function test_title_only_match_has_no_snippet() {
		$id = $this->create_pdf_attachment( 'Warranty card' );
		update_post_meta( $id, Flipset_SEO::META_TEXT, 'Nothing to see.' );

		$html = $this->render_search( 'warranty' );
		$this->assertStringContainsString( 'Warranty card', $html );
		$this->assertStringNotContainsString( 'flipset-library-snippet', $html );
	}

	public function test_excluded_pdf_text_is_not_searched_but_its_title_is() {
		$locked = $this->create_pdf_attachment( 'Board minutes' );
		update_post_meta( $locked, Flipset_SEO::META_TEXT, 'The merger closes in March.' );
		$open = $this->create_pdf_attachment( 'Newsletter' );
		update_post_meta( $open, Flipset_SEO::META_TEXT, 'The merger was in the news.' );

		$exclude = function () use ( $locked ) {
			return array( $locked );
		};
		add_filter( 'flipset/library_text_excluded_ids', $exclude );
		$by_text  = $this->render_search( 'merger' );
		$by_title = $this->render_search( 'minutes' );
		remove_filter( 'flipset/library_text_excluded_ids', $exclude );

		$this->assertStringContainsString( 'Newsletter', $by_text );
		$this->assertStringNotContainsString( 'Board minutes', $by_text );
		$this->assertStringNotContainsString( 'closes in March', $by_text );
		$this->assertStringContainsString( 'Board minutes', $by_title );
		$this->assertStringContainsString( 'Board minutes', $this->render_search( 'merger' ) );
	}

	public function test_card_style_adds_a_class_only_for_known_styles() {
		$this->create_pdf_attachment( 'One' );
		$library = Flipset::instance()->library;

		$this->assertStringContainsString( 'flipset-library is-card-overlay', $library->render_shortcode( array( 'card' => 'overlay' ) ) );
		$this->assertStringContainsString( 'flipset-library is-card-minimal', $library->render_shortcode( array( 'card' => 'Minimal' ) ) );
		$this->assertStringNotContainsString( 'is-card-', $library->render_shortcode( array() ) );
		$this->assertStringNotContainsString( 'is-card-', $library->render_shortcode( array( 'card' => '"><script>' ) ) );
	}

	public function test_description_is_off_by_default() {
		$id = $this->create_pdf_attachment( 'Handbook' );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => 'Everything new staff need.',
			)
		);
		$html = Flipset::instance()->library->render_shortcode( array() );
		$this->assertStringNotContainsString( 'flipset-library-description', $html );
	}

	public function test_description_is_short_plain_text() {
		$id = $this->create_pdf_attachment( 'Handbook' );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => '<strong>Everything</strong> new staff need. ' . str_repeat( 'More words here. ', 20 ),
			)
		);
		$html = Flipset::instance()->library->render_shortcode( array( 'description' => 'true' ) );
		$this->assertElement( '//span[@class="flipset-library-description" and starts-with(.,"Everything new staff need.")]', $html );
		$this->assertStringContainsString( '…', $html );
		$this->assertStringNotContainsString( '<strong>', $html );
	}

	public function test_description_falls_back_to_the_caption() {
		$id = $this->create_pdf_attachment( 'Handbook' );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_excerpt' => 'The short caption.',
			)
		);
		$html = Flipset::instance()->library->render_shortcode( array( 'description' => 'true' ) );
		$this->assertElement( '//span[@class="flipset-library-description" and text()="The short caption."]', $html );
	}

	public function test_search_snippet_replaces_the_description() {
		$id = $this->create_pdf_attachment( 'Handbook' );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => 'General description.',
			)
		);
		update_post_meta( $id, Flipset_SEO::META_TEXT, 'The warranty lasts two years.' );

		$html = $this->render_search( 'warranty', array( 'description' => 'true' ) );
		$this->assertStringContainsString( 'flipset-library-snippet', $html );
		$this->assertStringNotContainsString( 'General description.', $html );
	}

	public function test_search_shows_how_many_documents_were_found() {
		$this->create_pdf_attachment( 'Warranty one' );
		$this->create_pdf_attachment( 'Warranty two' );

		$html = $this->render_search( 'warranty' );
		$this->assertElement( '//p[@class="flipset-library-count" and text()="2 documents found."]', $html );
	}

	public function test_status_names_the_page() {
		$this->create_pdf_attachment( 'One' );
		$this->create_pdf_attachment( 'Two' );
		$html = Flipset::instance()->library->render_shortcode( array( 'per_page' => '1' ) );
		$this->assertElement( '//p[@data-status="2 documents found. Page 1 of 2."]', $html );
	}

	public function test_cover_sizes_follow_the_columns() {
		$pdf_id = $this->create_pdf_attachment( 'One' );
		$file   = wp_upload_dir()['path'] . '/flipset-unit-cover.png';
		$canvas = imagecreatetruecolor( 600, 800 );
		imagepng( $canvas, $file );
		$cover = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/png',
				'post_title'     => 'Cover',
				'post_status'    => 'inherit',
			),
			$file,
			$pdf_id
		);
		wp_update_attachment_metadata( $cover, Flipset_Thumbnails::generate_metadata( $cover, $file ) );
		update_post_meta( $pdf_id, Flipset_Thumbnails::META_KEY, $cover );

		$meta = wp_get_attachment_metadata( $cover );
		$this->assertSame( 400, $meta['sizes']['flipset-card']['width'] );
		if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$this->assertSame( 'image/webp', $meta['sizes']['flipset-card']['mime-type'] );
		}
		$this->assertFalse( has_filter( 'image_editor_output_format' ) );

		$html = Flipset::instance()->library->render_shortcode( array( 'columns' => '2' ) );
		$this->assertStringContainsString( '(max-width: 480px) 100vw, (max-width: 768px) 50vw, 500px', $html );
		$this->assertStringContainsString( ' 400w', $html );
		// Social cards get the PNG.
		$this->assertStringEndsWith( '.png', Flipset_Thumbnails::get_thumbnail_url( $pdf_id, 'large' ) );
	}

	public function test_pdf_of_a_draft_is_listed_only_for_people_who_may_read_it() {
		$draft  = self::factory()->post->create( array( 'post_status' => 'draft' ) );
		$public = self::factory()->post->create();
		$secret = $this->create_pdf_attachment( 'Draft appendix' );
		$open   = $this->create_pdf_attachment( 'Open appendix' );
		wp_update_post( array( 'ID' => $secret, 'post_parent' => $draft ) );
		wp_update_post( array( 'ID' => $open, 'post_parent' => $public ) );

		$this->assertStringContainsString( 'Draft appendix', do_shortcode( '[flipset_library]' ) );

		wp_set_current_user( 0 );
		$html = do_shortcode( '[flipset_library]' );
		$this->assertStringNotContainsString( 'Draft appendix', $html );
		$this->assertStringContainsString( 'Open appendix', $html );
		$this->assertStringContainsString( 'Draft appendix', do_shortcode( '[flipset_library ids="' . $secret . '"]' ), 'Naming a file is an explicit choice.' );

		// The page a gallery stands on may be the parent, e.g. a private page its reader can open.
		$GLOBALS['post'] = get_post( $draft );
		$this->assertStringContainsString( 'Draft appendix', do_shortcode( '[flipset_library]' ) );
		unset( $GLOBALS['post'] );
	}

	public function test_excluded_ids_filter_covers_list_ids_and_category_filter() {
		$keep = $this->create_pdf_attachment( 'Keep me' );
		$drop = $this->create_pdf_attachment( 'Drop me' );
		$term = self::factory()->term->create( array( 'taxonomy' => Flipset_Terms::CATEGORY, 'name' => 'Onlydropped' ) );
		wp_set_object_terms( $drop, array( $term ), Flipset_Terms::CATEGORY );
		$calls  = array();
		$filter = function ( $ids, $context, $chosen ) use ( $drop, &$calls ) {
			$calls[] = array( $context, $chosen );
			return array_merge( $ids, array( $drop ) );
		};
		add_filter( 'flipset/library_excluded_ids', $filter, 10, 3 );
		$all    = do_shortcode( '[flipset_library filter="true"]' );
		$chosen = do_shortcode( '[flipset_library ids="' . $keep . ',' . $drop . '"]' );
		remove_filter( 'flipset/library_excluded_ids', $filter, 10 );

		foreach ( array( $all, $chosen ) as $html ) {
			$this->assertStringContainsString( 'Keep me', $html );
			$this->assertStringNotContainsString( 'Drop me', $html );
			$this->assertStringNotContainsString( 'Onlydropped', $html );
		}
		$this->assertSame( array( 'gallery', array() ), $calls[0] );
		$this->assertSame( array( 'gallery', array( $keep, $drop ) ), $calls[1] );
	}

	public function test_category_filter_is_fresh_after_a_change() {
		$pdf  = $this->create_pdf_attachment( 'Moving' );
		$term = self::factory()->term->create( array( 'taxonomy' => Flipset_Terms::CATEGORY, 'name' => 'Newshelf' ) );
		$this->assertStringNotContainsString( 'Newshelf', do_shortcode( '[flipset_library filter="true"]' ) );
		wp_set_object_terms( $pdf, array( $term ), Flipset_Terms::CATEGORY );
		$this->assertStringContainsString( 'Newshelf', do_shortcode( '[flipset_library filter="true"]' ) );
	}

	/** Undo Flipset_Compact the way flipset-library.js does. */
	private function unpack( $html ) {
		$this->assertSame( 1, preg_match( '#<script type="application/json" class="flipset-compact">(.*?)</script></div>$#s', $html, $m ) );
		$data = json_decode( $m[1], true );
		$out  = array();
		foreach ( $data['items'] as $key => $item ) {
			$out[ $key ] = str_replace( 'flipset-viewer-{n}', 'flipset-viewer-' . $item[1], implode( '', array_replace( $data['templates'][ $item[0] ], $item[2] ) ) );
		}
		return $out;
	}

	public function test_gallery_prints_shared_viewer_markup_once() {
		$ids = array();
		for ( $i = 0; $i < 24; $i++ ) {
			$ids[] = $this->create_pdf_attachment( 'Book ' . $i . ( $i % 2 ? ' & "co" <i>' : '' ) );
		}
		$small = do_shortcode( '[flipset_library per_page="24"]' );
		add_filter( 'flipset/compact_library', '__return_false' );
		$large = do_shortcode( '[flipset_library per_page="24"]' );
		remove_filter( 'flipset/compact_library', '__return_false' );

		$this->assertLessThan( 80 * 1024, strlen( $small ) );
		$this->assertStringNotContainsString( '<script', $large );
		$viewers = $this->unpack( $small );
		$this->assertCount( 24, $viewers );

		// Put back together, each viewer is what a full gallery prints, apart from the running number.
		$plain = function ( $html ) {
			return preg_replace( '/(flipset-viewer|flipset-shortcuts-title)-\d+/', '$1-N', $html );
		};
		foreach ( $viewers as $key => $viewer ) {
			$this->assertStringContainsString( 'id="' . $key . '"', $small );
			$this->assertStringContainsString( $plain( $viewer ), $plain( $large ) );
			$this->assertStringContainsString( 'data-flipset-defer="1"', $viewer );
		}
		foreach ( $ids as $id ) {
			$this->assertStringContainsString( esc_url( wp_get_attachment_url( $id ) ), $small, 'A plain link stays for browsers without scripts.' );
		}
	}

	public function test_gallery_is_not_compact_when_an_add_on_wraps_the_viewer() {
		$this->create_pdf_attachment( 'Wrapped' );
		add_filter( 'flipset/viewer_html', 'strval' );
		$html = do_shortcode( '[flipset_library]' );
		remove_filter( 'flipset/viewer_html', 'strval' );
		$this->assertStringContainsString( 'class="flipset-viewer"', $html );
		$this->assertStringNotContainsString( 'flipset-compact', $html );
	}
}
