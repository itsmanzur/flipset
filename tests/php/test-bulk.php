<?php
/**
 * Flipset_Bulk tests.
 *
 * @package Flipset
 */

class Test_Flipset_Bulk extends Flipset_TestCase {

	/**
	 * @param int    $id       PDF ID.
	 * @param string $taxonomy Taxonomy.
	 * @return string[] Term names.
	 */
	private function names( $id, $taxonomy ) {
		return wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'names' ) );
	}

	public function test_adds_and_removes_a_category_on_several_pdfs() {
		$one  = $this->create_pdf_attachment( 'One' );
		$two  = $this->create_pdf_attachment( 'Two' );
		$term = wp_insert_term( 'Reports', Flipset_Terms::CATEGORY );
		wp_set_object_terms( $one, 'Menus', Flipset_Terms::CATEGORY );
		$bulk = Flipset::instance()->bulk;

		$result = $bulk->apply( array( $one, $two ), 'category_add', $term['term_id'] );
		$this->assertSame( '2 PDFs updated.', $result['message'] );
		$this->assertSame( array( 'Menus', 'Reports' ), $this->names( $one, Flipset_Terms::CATEGORY ) );
		$this->assertSame( 'Reports', $result['rows'][ $two ]['categories'] );

		$bulk->apply( array( $one, $two ), 'category_remove', $term['term_id'] );
		$this->assertSame( array( 'Menus' ), $this->names( $one, Flipset_Terms::CATEGORY ) );
		$this->assertSame( array(), $this->names( $two, Flipset_Terms::CATEGORY ) );
	}

	public function test_creates_a_category_once() {
		$id   = $this->create_pdf_attachment( 'One' );
		$bulk = Flipset::instance()->bulk;

		$first  = $bulk->apply( array( $id ), 'category_new', 'Brochures' );
		$second = $bulk->apply( array( $id ), 'category_new', 'Brochures' );
		$this->assertSame( $first['category']['id'], $second['category']['id'] );
		$this->assertSame( array( 'Brochures' ), $this->names( $id, Flipset_Terms::CATEGORY ) );
	}

	public function test_adds_and_removes_tags() {
		$id   = $this->create_pdf_attachment( 'One' );
		$bulk = Flipset::instance()->bulk;

		$bulk->apply( array( $id ), 'tag_add', 'new, 2026 ,' );
		$this->assertSame( array( '2026', 'new' ), $this->names( $id, Flipset_Terms::TAG ) );

		$bulk->apply( array( $id ), 'tag_remove', 'new, never-used' );
		$this->assertSame( array( '2026' ), $this->names( $id, Flipset_Terms::TAG ) );
	}

	public function test_hides_and_shows() {
		$id   = $this->create_pdf_attachment( 'One' );
		$bulk = Flipset::instance()->bulk;

		$result = $bulk->apply( array( $id ), 'hide' );
		$this->assertTrue( $result['rows'][ $id ]['hidden'] );
		$this->assertTrue( Flipset_Library::is_hidden( $id ) );

		$bulk->apply( array( $id ), 'show' );
		$this->assertFalse( Flipset_Library::is_hidden( $id ) );
	}

	public function test_skips_what_is_not_a_pdf() {
		$post   = self::factory()->post->create();
		$result = Flipset::instance()->bulk->apply( array( $post ), 'hide' );
		$this->assertWPError( $result );
		$this->assertFalse( Flipset_Library::is_hidden( $post ) );
	}

	public function test_skips_pdfs_the_user_may_not_edit() {
		$id = $this->create_pdf_attachment( 'Theirs' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );

		$this->assertWPError( Flipset::instance()->bulk->apply( array( $id ), 'hide' ) );
		$this->assertFalse( Flipset_Library::is_hidden( $id ) );
	}

	public function test_authors_cannot_create_categories() {
		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		$id     = $this->create_pdf_attachment( 'Mine' );
		wp_update_post(
			array(
				'ID'          => $id,
				'post_author' => $author,
			)
		);
		wp_set_current_user( $author );

		$this->assertWPError( Flipset::instance()->bulk->apply( array( $id ), 'category_new', 'Sneaky' ) );
		$this->assertNull( term_exists( 'Sneaky', Flipset_Terms::CATEGORY ) );
	}

	public function test_unknown_action_and_empty_values_are_errors() {
		$id   = $this->create_pdf_attachment( 'One' );
		$bulk = Flipset::instance()->bulk;

		$this->assertWPError( $bulk->apply( array( $id ), 'delete' ) );
		$this->assertWPError( $bulk->apply( array( $id ), 'category_add', '999999' ) );
		$this->assertWPError( $bulk->apply( array( $id ), 'tag_add', ' , ' ) );
	}
}
