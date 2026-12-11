<?php
/**
 * Flipset_Setup tests.
 *
 * @package Flipset
 */

class Test_Flipset_Setup extends Flipset_TestCase {

	public function test_the_sample_is_added_once() {
		$setup = Flipset::instance()->setup;
		$first = $setup->sample_attachment();

		$this->assertSame( 'application/pdf', get_post_mime_type( $first ) );
		$this->assertFileExists( get_attached_file( $first ) );
		$this->assertTrue( Flipset_Library::is_hidden( $first ) );
		$this->assertSame( $first, $setup->sample_attachment() );
	}

	public function test_creates_a_draft_page_with_the_viewer_block() {
		$pdf  = $this->create_pdf_attachment( 'Menu "2026"' );
		$page = get_post( Flipset::instance()->setup->create_page( $pdf, 'flip' ) );

		$this->assertSame( 'draft', $page->post_status );
		$this->assertSame( 'page', $page->post_type );
		$blocks = parse_blocks( $page->post_content );
		$this->assertSame( 'flipset/viewer', $blocks[0]['blockName'] );
		$this->assertSame( 'flip', $blocks[0]['attrs']['view'] );
		$this->assertSame( wp_get_attachment_url( $pdf ), $blocks[0]['attrs']['file'] );
	}

	public function test_unknown_view_falls_back_and_non_pdfs_are_refused() {
		$setup = Flipset::instance()->setup;
		$pdf   = $this->create_pdf_attachment( 'Guide' );

		$page = get_post( $setup->create_page( $pdf, 'sideways' ) );
		$this->assertArrayNotHasKey( 'view', parse_blocks( $page->post_content )[0]['attrs'] );

		$this->assertWPError( $setup->create_page( self::factory()->post->create(), 'page' ) );
		$this->assertWPError( $setup->create_page( 0, 'page' ) );
	}
}
