<?php
/**
 * Image flipbooks: pictures from the Media Library as the pages.
 *
 * @package Flipset
 */

class Test_Flipset_Viewer_Images extends Flipset_TestCase {

	private function viewer() {
		return Flipset::instance()->viewer;
	}

	private function image( $alt = '' ) {
		$id = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		if ( '' !== $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		}
		return (int) $id;
	}

	/**
	 * The JSON the viewer reads from the data-images attribute.
	 *
	 * @param string $html Rendered markup.
	 * @return array|null
	 */
	private function images_of( $html ) {
		if ( ! preg_match( '/data-images="([^"]*)"/', $html, $match ) ) {
			return null;
		}
		return json_decode( html_entity_decode( $match[1], ENT_QUOTES ), true );
	}

	public function test_image_pages_keep_order_and_skip_what_is_not_an_image() {
		$first  = $this->image( 'First picture' );
		$second = $this->image();
		$pdf    = $this->create_pdf_attachment();

		$pages = Flipset_Viewer::image_pages( "$second, $pdf, 999999, $first, $second" );

		$this->assertCount( 2, $pages );
		$this->assertSame( wp_get_attachment_image_src( $second, 'full' )[0], $pages[0]['src'] );
		$this->assertSame( 'First picture', $pages[1]['alt'] );
		$this->assertGreaterThan( 0, $pages[0]['w'] );
		$this->assertGreaterThan( 0, $pages[0]['h'] );
		foreach ( $pages[0]['sizes'] as $size ) {
			$this->assertLessThan( $pages[0]['w'], $size['w'] );
		}
		$this->assertSame( $pages, Flipset_Viewer::image_pages( array( $second, $first ) ) );
	}

	public function test_images_attribute_prints_the_pages_and_no_pdf_tools() {
		$first  = $this->image();
		$second = $this->image();

		$html   = $this->viewer()->render_shortcode( array( 'images' => "$first,$second" ) );
		$images = $this->images_of( $html );

		$this->assertIsArray( $images );
		$this->assertCount( 2, $images );
		$this->assertElement( '//div[contains(@class,"flipset-viewer")][@data-file="' . $images[0]['src'] . '"]', $html );
		$this->assertStringNotContainsString( 'flipset-download', $html );
		$this->assertStringNotContainsString( 'flipset-find-input', $html );
		$this->assertStringNotContainsString( '(PDF)', $html );
	}

	public function test_without_images_it_stays_a_pdf_viewer() {
		$html = $this->viewer()->render_shortcode( array( 'file' => 'https://example.com/a.pdf' ) );
		$this->assertNull( $this->images_of( $html ) );

		$html = $this->viewer()->render_shortcode(
			array(
				'file'   => 'https://example.com/a.pdf',
				'images' => 'abc,0,-3',
			)
		);
		$this->assertNull( $this->images_of( $html ) );
		$this->assertElement( '//div[contains(@class,"flipset-viewer")][@data-file="https://example.com/a.pdf"]', $html );
	}

	public function test_alt_text_cannot_break_out_of_the_attribute() {
		$id   = $this->image( '"><script>alert(1)</script>' );
		$html = $this->viewer()->render_shortcode( array( 'images' => (string) $id ) );

		$this->assertStringNotContainsString( '<script>alert', $html );
		$images = $this->images_of( $html );
		$this->assertStringNotContainsString( '<script>', $images[0]['alt'] );
	}

	public function test_the_pop_up_cover_is_the_first_picture() {
		$first = $this->image();
		$html  = $this->viewer()->render_shortcode(
			array(
				'images'   => $first . ',' . $this->image(),
				'lightbox' => 'cover',
			)
		);

		$this->assertStringContainsString( 'flipset-poster-image is-picture', $html );
		$this->assertStringNotContainsString( 'flipset-poster-icon', $html );
	}
}
