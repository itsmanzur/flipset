<?php
/**
 * Flipset_SEO: search index, page head and stored-data repair.
 *
 * @package Flipset
 */

class Test_Flipset_SEO extends Flipset_TestCase {

	/**
	 * A PDF whose text has been read.
	 *
	 * @param string $text Text of the PDF.
	 * @return array{0:int,1:string} Attachment ID and address.
	 */
	private function indexed_pdf( $text = 'zebraquux confidential' ) {
		$id = $this->create_pdf_attachment( 'Salaries' );
		update_post_meta( $id, Flipset_SEO::META_TEXT, $text );
		update_post_meta( $id, Flipset_SEO::META_INDEXED, '1' );
		return array( $id, wp_get_attachment_url( $id ) );
	}

	/**
	 * What wp_head prints from Flipset on a post, for a visitor.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function head( $post_id ) {
		$this->go_to( get_permalink( $post_id ) );
		$seo = Flipset::instance()->seo;
		ob_start();
		$seo->output_social_meta();
		$seo->output_schema_jsonld();
		return ob_get_clean();
	}

	/**
	 * @param string $word Search word.
	 * @return int[] IDs a site search finds.
	 */
	private function search( $word ) {
		$this->go_to( home_url( '/?s=' . $word ) );
		return wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' );
	}

	public function test_a_password_protected_page_does_not_give_its_pdf_away() {
		list( $pdf, $url ) = $this->indexed_pdf();
		$image             = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		update_post_meta( $pdf, '_flipset_thumbnail_id', $image );
		$content = '[flipset file="' . $url . '"]';

		$open = $this->head( self::factory()->post->create( array( 'post_content' => $content ) ) );
		$this->assertStringContainsString( $url, $open );
		$this->assertStringContainsString( 'og:image', $open );

		$locked = self::factory()->post->create(
			array(
				'post_content'  => $content,
				'post_password' => 'secret',
			)
		);
		$this->assertSame( '', $this->head( $locked ) );
		$this->assertSame( '', Flipset::instance()->seo->filter_seo_image( '' ) );
	}

	public function test_saved_embeds_are_searchable_and_described() {
		list( , $url ) = $this->indexed_pdf();
		$embed         = Flipset_Embeds::save( array( 'file' => $url ) );

		foreach ( array( '[flipset id="' . $embed . '"]', '<!-- wp:flipset/viewer {"id":' . $embed . '} /-->' ) as $content ) {
			$post = self::factory()->post->create( array( 'post_content' => $content ) );
			$this->assertContains( $post, $this->search( 'zebraquux' ), $content );
			$this->assertStringContainsString( 'DigitalDocument', $this->head( $post ), $content );
		}
	}

	public function test_posts_follow_changes_to_a_saved_embed() {
		list( , $first )  = $this->indexed_pdf( 'zebraquux' );
		list( , $second ) = $this->indexed_pdf( 'walrusfoo' );
		$embed            = Flipset_Embeds::save( array( 'file' => $first ) );
		$post             = self::factory()->post->create( array( 'post_content' => '[flipset id="' . $embed . '"]' ) );

		Flipset_Embeds::save( array( 'file' => $second ), $embed );
		$this->assertNotContains( $post, $this->search( 'zebraquux' ) );
		$this->assertContains( $post, $this->search( 'walrusfoo' ) );

		Flipset_Embeds::delete( $embed );
		$this->assertNotContains( $post, $this->search( 'walrusfoo' ) );
	}

	public function test_reading_a_pdf_updates_posts_with_its_saved_embed() {
		$pdf   = $this->create_pdf_attachment();
		$embed = Flipset_Embeds::save( array( 'file' => wp_get_attachment_url( $pdf ) ) );
		$post  = self::factory()->post->create( array( 'post_content' => '[flipset id="' . $embed . '"]' ) );
		$this->assertNotContains( $post, $this->search( 'zebraquux' ) );

		update_post_meta( $pdf, Flipset_SEO::META_TEXT, 'zebraquux' );
		$rebuild = new ReflectionMethod( 'Flipset_SEO', 'rebuild_posts_embedding' );
		$rebuild->setAccessible( true );
		$rebuild->invoke( Flipset::instance()->seo, $pdf );
		$this->assertContains( $post, $this->search( 'zebraquux' ) );
	}

	public function test_data_of_earlier_versions_is_repaired_once() {
		list( $pdf, $url ) = $this->indexed_pdf();
		update_post_meta( $pdf, Flipset_SEO::META_PAGES, 40 );
		$embed = Flipset_Embeds::save( array( 'file' => $url ) );
		$post  = self::factory()->post->create( array( 'post_content' => '[flipset id="' . $embed . '"]' ) );
		delete_post_meta( $post, Flipset_SEO::META_SEARCH );
		delete_option( Flipset_SEO::REPAIR_OPTION );

		Flipset::instance()->seo->maybe_repair_data();
		$this->assertFalse( Flipset_SEO::is_indexed( $pdf ) );
		$this->assertContains( $post, $this->search( 'zebraquux' ) );

		// A PDF that really has 40 pages is not read again and again.
		update_post_meta( $pdf, Flipset_SEO::META_INDEXED, '1' );
		Flipset::instance()->seo->maybe_repair_data();
		$this->assertTrue( Flipset_SEO::is_indexed( $pdf ) );
	}

	public function test_only_pdfs_read_in_part_are_read_again() {
		list( $short ) = $this->indexed_pdf();
		update_post_meta( $short, Flipset_SEO::META_PAGES, 12 );
		list( $long ) = $this->indexed_pdf();
		update_post_meta( $long, Flipset_SEO::META_PAGES, 120 );
		list( $dense ) = $this->indexed_pdf( str_repeat( 'a', 80000 ) );
		update_post_meta( $dense, Flipset_SEO::META_PAGES, 30 );
		delete_option( Flipset_SEO::REPAIR_OPTION );

		Flipset::instance()->seo->maybe_repair_data();
		$this->assertTrue( Flipset_SEO::is_indexed( $short ) );
		$this->assertFalse( Flipset_SEO::is_indexed( $long ) );
		$this->assertFalse( Flipset_SEO::is_indexed( $dense ) );
	}
}
