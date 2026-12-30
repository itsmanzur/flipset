<?php
/**
 * Flipset_Switch tests.
 *
 * @package Flipset
 */

class Test_Flipset_Switch extends Flipset_TestCase {

	private function switcher() {
		return Flipset::instance()->switcher;
	}

	private function only( $content ) {
		$items = $this->switcher()->find( $content );
		$this->assertCount( 1, $items, $content );
		return $items[0];
	}

	private function admin() {
		$id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $id );
		}
		wp_set_current_user( $id );
	}

	public function test_reads_each_plugins_shortcode() {
		$cases = array(
			'pdf-embedder' => '[pdf-embedder url="https://example.com/a.pdf" width="500"]',
			'dearflip'     => '[dflip source="https://example.com/a.pdf"][/dflip]',
			'real3d'       => '[real3dflipbook pdf="https://example.com/a.pdf"]',
			'pdfjs'        => '[pdfjs-viewer url="https://example.com/a.pdf" viewer_height="900px"]',
			'embedpress'   => '[embedpress]https://example.com/a.pdf[/embedpress]',
		);
		foreach ( $cases as $source => $content ) {
			$item = $this->only( 'Before ' . $content . ' after' );
			$this->assertSame( $source, $item['source'] );
			$this->assertStringStartsWith( '[flipset file="https://example.com/a.pdf"', $item['replacement'], $source );
		}
		$this->assertStringContainsString( 'width="500px"', $this->only( $cases['pdf-embedder'] )['replacement'] );
		$this->assertStringContainsString( 'download="false"', $this->only( $cases['pdf-embedder'] )['replacement'] );
		$this->assertStringContainsString( 'view="flip"', $this->only( $cases['dearflip'] )['replacement'] );
		$this->assertStringContainsString( 'height="900px"', $this->only( $cases['pdfjs'] )['replacement'] );
	}

	public function test_reads_saved_books_and_reports_image_books() {
		$pdf = self::factory()->post->create( array( 'post_type' => 'dflip' ) );
		update_post_meta( $pdf, '_dflip_data', array( 'source_type' => 'pdf', 'pdf_source' => 'https://example.com/book.pdf' ) );
		$images = self::factory()->post->create( array( 'post_type' => 'dflip' ) );
		update_post_meta( $images, '_dflip_data', array( 'source_type' => 'image' ) );
		update_option( 'real3dflipbook_7', array( 'pdfUrl' => 'https://example.com/real.pdf' ) );

		$this->assertStringContainsString( 'book.pdf', $this->only( '[dflip id="' . $pdf . '"]' )['replacement'] );
		$this->assertStringContainsString( 'real.pdf', $this->only( '[real3dflipbook id="7"]' )['replacement'] );

		$manual = $this->only( '[dflip id="' . $images . '"]' );
		$this->assertSame( '', $manual['replacement'] );
		$this->assertNotSame( '', $manual['note'] );
	}

	public function test_a_dearflip_button_stays_a_button() {
		$item = $this->only( '[dflip source="https://example.com/a.pdf" type="button"]Read it[/dflip]' );

		$this->assertStringContainsString( 'lightbox="button"', $item['replacement'] );
		$this->assertStringContainsString( 'label="Read it"', $item['replacement'] );
	}

	public function test_books_hidden_from_visitors_are_not_made_public() {
		$cases = array(
			array( 'post_status' => 'draft' ),
			array( 'post_status' => 'private' ),
			array( 'post_password' => 'secret' ),
		);
		foreach ( $cases as $case ) {
			$book = self::factory()->post->create( array( 'post_type' => 'dflip' ) + $case );
			update_post_meta( $book, '_dflip_data', array( 'source_type' => 'pdf', 'pdf_source' => 'https://example.com/a.pdf' ) );

			$this->assertSame( '', $this->only( '[dflip id="' . $book . '"]' )['replacement'] );
		}
		$this->assertSame( '', $this->only( '[dflip source="https://example.com/a.pdf" type="hidden"]' )['replacement'] );
	}

	public function test_locked_embedpress_pdfs_are_not_made_public() {
		$cases = array(
			'<!-- wp:embedpress/embedpress-pdf {"href":"https://example.com/a.pdf","lockContent":true} /-->',
			'<!-- wp:embedpress/embedpress-pdf {"href":"https://example.com/a.pdf","scheduleEmbed":true} /-->',
			'[embedpress_pdf protection_content="true" protection_password="x"]https://example.com/a.pdf[/embedpress_pdf]',
		);
		foreach ( $cases as $content ) {
			$item = $this->only( $content );
			$this->assertSame( '', $item['replacement'], $content );
			$this->assertNotSame( '', $item['note'], $content );
		}
	}

	public function test_keeps_how_the_viewer_opens() {
		update_option( 'real3dflipbook_8', array( 'pdfUrl' => 'https://example.com/a.pdf', 'mode' => 'lightbox' ) );

		$this->assertStringContainsString( 'lightbox="cover"', $this->only( '[real3dflipbook id="8"]' )['replacement'] );
		$this->assertStringNotContainsString( 'lightbox', $this->only( '[real3dflipbook id="8" mode="normal"]' )['replacement'] );
		$this->assertSame( '', $this->only( '[real3dflipbook id="all"]' )['replacement'] );

		$item = $this->only( '[embedpress_pdf display_mode="button" trigger_text="Open" download="false"]https://example.com/a.pdf[/embedpress_pdf]' );
		$this->assertStringContainsString( 'lightbox="button"', $item['replacement'] );
		$this->assertStringContainsString( 'label="Open"', $item['replacement'] );
		$this->assertStringContainsString( 'download="false"', $item['replacement'] );
	}

	public function test_blocks_become_flipset_blocks() {
		$content = '<!-- wp:paragraph --><p>Hi</p><!-- /wp:paragraph -->'
			. '<!-- wp:pdfemb/pdf-embedder-viewer {"url":"https://example.com/a.pdf"} -->'
			. '<p class="wp-block-pdfemb-pdf-embedder-viewer">[pdf-embedder url="https://example.com/a.pdf"]</p>'
			. '<!-- /wp:pdfemb/pdf-embedder-viewer -->'
			. '<!-- wp:embedpress/embedpress-pdf {"href":"https://example.com/b.pdf","download":false} /-->'
			. '<!-- wp:pdfjsblock/pdfjs-embed {"imageURL":"https://example.com/c.pdf","viewerHeight":700} /-->';

		$this->assertCount( 3, $this->switcher()->find( $content ) );
		$blocks = parse_blocks( $this->switcher()->convert_content( $content ) );

		$this->assertSame( array( 'core/paragraph', 'flipset/viewer', 'flipset/viewer', 'flipset/viewer' ), wp_list_pluck( $blocks, 'blockName' ) );
		$this->assertSame( 'https://example.com/a.pdf', $blocks[1]['attrs']['file'] );
		$this->assertFalse( $blocks[2]['attrs']['download'] );
		$this->assertSame( '700px', $blocks[3]['attrs']['height'] );
	}

	public function test_leaves_examples_videos_and_other_text_alone() {
		$content = '[[dflip id="1"]] <code>[pdf-embedder url="a.pdf"]</code> <pre>[pdfjs-viewer url="a.pdf"]</pre>'
			. ' [embedpress]https://youtube.com/watch?v=1[/embedpress]'
			. ' <!-- wp:embedpress/embedpress {"url":"https://youtube.com/watch?v=1"} /-->';

		$this->assertSame( array(), $this->switcher()->find( $content ) );
		$this->assertSame( $content, $this->switcher()->convert_content( $content ) );
	}

	public function test_convert_keeps_the_original_and_undo_restores_it() {
		$this->admin();
		$original = 'Text with a \\ backslash [pdf-embedder url="https://example.com/a.pdf"]';
		$id       = wp_insert_post( wp_slash( array( 'post_status' => 'publish', 'post_content' => $original ) ) );

		$this->assertCount( 1, $this->switcher()->scan() );
		$this->assertTrue( $this->switcher()->convert_post( $id ) );
		$this->assertStringContainsString( '[flipset file=', get_post( $id )->post_content );
		$this->assertSame( array(), $this->switcher()->scan() );

		$this->assertTrue( $this->switcher()->undo_post( $id ) );
		$this->assertSame( $original, get_post( $id )->post_content );
	}

	public function test_undo_refuses_after_a_later_edit() {
		$this->admin();
		$id = self::factory()->post->create( array( 'post_content' => '[dflip source="https://example.com/a.pdf"]' ) );
		$this->switcher()->convert_post( $id );
		wp_update_post( array( 'ID' => $id, 'post_content' => 'My new text' ) );

		$this->assertWPError( $this->switcher()->undo_post( $id ) );
		$this->assertSame( 'My new text', get_post( $id )->post_content );
	}

	public function test_undo_after_a_second_switch_keeps_the_edits_in_between() {
		$this->admin();
		$id = self::factory()->post->create( array( 'post_content' => 'Old [dflip source="https://example.com/a.pdf"]' ) );
		$this->switcher()->convert_post( $id );
		$edited = get_post( $id )->post_content . ' My edit [dflip source="https://example.com/b.pdf"]';
		wp_update_post( array( 'ID' => $id, 'post_content' => $edited ) );

		$this->assertTrue( $this->switcher()->convert_post( $id ) );
		$this->assertTrue( $this->switcher()->undo_post( $id ) );
		$this->assertSame( $edited, get_post( $id )->post_content );
	}

	public function test_every_source_has_a_built_switching_guide() {
		foreach ( array_keys( Flipset_Switch::sources() ) as $source ) {
			$url = Flipset_Switch::guide_url( $source );
			$this->assertNotEmpty( $url, $source );
			$this->assertFileExists( FLIPSET_DIR . 'docs/site/' . basename( $url ) );
		}
		$this->assertSame( '', Flipset_Switch::guide_url( 'unknown' ) );
	}

	public function test_page_builder_pages_and_visitors_are_refused() {
		wp_set_current_user( 0 );
		$content = '[dflip source="https://example.com/a.pdf"]';
		$id      = self::factory()->post->create( array( 'post_content' => $content ) );

		$this->assertWPError( $this->switcher()->convert_post( $id ) );

		$this->admin();
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		$this->assertWPError( $this->switcher()->convert_post( $id ) );
		$this->assertSame( $content, get_post( $id )->post_content );
	}
}
