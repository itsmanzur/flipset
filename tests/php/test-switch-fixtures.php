<?php
/**
 * The scanner against content saved by the real plugins.
 *
 * The samples in tests/fixtures/switch were made with DearFlip 2.4.37, PDF
 * Embedder 5.0.2, EmbedPress 4.8.0, Real3D Flipbook Lite 5.9 and PDF.js Viewer
 * 3.2.0, using each plugin's own editor or screens. Only the file address was
 * changed. When one of them changes its format, replace its sample.
 *
 * @package Flipset
 */

class Test_Flipset_Switch_Fixtures extends Flipset_TestCase {

	const PDF = 'https://example.com/uploads/sample.pdf';

	private function fixture( $name ) {
		return file_get_contents( __DIR__ . '/../fixtures/switch/' . $name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	private function items( $name ) {
		return Flipset::instance()->switcher->find( $this->fixture( $name ) );
	}

	/**
	 * The attributes of one result, whether it is a block or a shortcode.
	 */
	private function atts( $item ) {
		$this->assertNotSame( '', $item['replacement'], $item['original'] );
		if ( 0 === strpos( $item['replacement'], '<!--' ) ) {
			$blocks = parse_blocks( $item['replacement'] );
			$this->assertSame( 'flipset/viewer', $blocks[0]['blockName'] );
			return $blocks[0]['attrs'];
		}
		$this->assertStringStartsWith( '[flipset ', $item['replacement'] );
		return shortcode_parse_atts( trim( substr( $item['replacement'], 8, -1 ) ) );
	}

	private function saved_books() {
		// DearFlip's book keeps the id its shortcode names.
		$book = wp_insert_post(
			array(
				'import_id'   => 12,
				'post_type'   => 'dflip',
				'post_status' => 'publish',
				'post_title'  => 'Brochure book',
			)
		);
		$this->assertSame( 12, $book );
		update_post_meta( $book, '_dflip_data', json_decode( $this->fixture( 'dearflip-book.json' ), true ) );
		update_option( 'real3dflipbook_1', json_decode( $this->fixture( 'real3d-book.json' ), true ) );
	}

	public function samples() {
		$off = array(
			'download' => false,
			'print'    => false,
		);
		return array(
			'pdf-embedder block'     => array( 'pdf-embedder-block.html', 'pdf-embedder', array( $off ) ),
			'pdf-embedder shortcode' => array(
				'pdf-embedder-shortcode.html',
				'pdf-embedder',
				array(
					array(
						'download' => 'false',
						'print'    => 'false',
					),
				),
			),
			'pdf.js block'           => array( 'pdfjs-block.html', 'pdfjs', array( array( 'download' => false ) ) ),
			'pdf.js shortcode'       => array(
				'pdfjs-shortcode.html',
				'pdfjs',
				array(
					array(
						'width'    => '100%',
						'height'   => '700px',
						'download' => 'false',
					),
				),
			),
			'embedpress block'       => array(
				'embedpress-block.html',
				'embedpress',
				array(
					array(
						'lightbox' => 'button',
						'label'    => 'Read it',
					),
				),
			),
			'embedpress shortcodes'  => array( 'embedpress-shortcodes.html', 'embedpress', array( array(), array() ) ),
		);
	}

	/**
	 * @dataProvider samples
	 */
	public function test_each_sample_is_converted( $file, $source, $expected ) {
		$items = $this->items( $file );

		$this->assertCount( count( $expected ), $items );
		foreach ( $items as $i => $item ) {
			$this->assertSame( $source, $item['source'] );
			$atts = $this->atts( $item );
			$this->assertSame( self::PDF, $atts['file'] );
			unset( $atts['file'] );
			$this->assertEquals( $expected[ $i ], $atts );
		}
	}

	public function test_dearflip_samples() {
		$this->saved_books();
		$items = $this->items( 'dearflip-shortcodes.html' );

		$this->assertCount( 3, $items );
		$this->assertSame( self::PDF, $this->atts( $items[0] )['file'] );
		$this->assertSame( 'flip', $this->atts( $items[0] )['view'] );
		$this->assertSame( 'false', $this->atts( $items[0] )['download'] );
		$this->assertSame( 'button', $this->atts( $items[1] )['lightbox'] );
		$this->assertSame( 'Open the book', $this->atts( $items[1] )['label'] );
		// A whole category of books cannot become one viewer.
		$this->assertSame( '', $items[2]['replacement'] );
		$this->assertNotSame( '', $items[2]['note'] );
	}

	public function test_real3d_samples() {
		$this->saved_books();
		$items = $this->items( 'real3d-shortcodes.html' );

		$this->assertCount( 2, $items );
		foreach ( $items as $item ) {
			$atts = $this->atts( $item );
			$this->assertSame( self::PDF, $atts['file'] );
			$this->assertSame( 'cover', $atts['lightbox'] );
		}
	}

	public function test_nothing_of_the_other_plugin_is_left() {
		$this->saved_books();
		foreach ( glob( __DIR__ . '/../fixtures/switch/*.html' ) as $path ) {
			$name    = basename( $path );
			$content = Flipset::instance()->switcher->convert_content( $this->fixture( $name ) );
			// The one manual case, DearFlip's category gallery, stays as it was.
			$content = str_replace( '[dflip books="brochures" limit="-1"][/dflip]', '', $content );
			$this->assertDoesNotMatchRegularExpression( '/\[(pdf-embedder|dflip|real3dflipbook|pdfjs-viewer|embedpress)|wp:(pdfemb|pdfjsblock|embedpress)/', $content, $name );
		}
	}
}
