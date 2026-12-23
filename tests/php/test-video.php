<?php
/**
 * Flipset Video block.
 *
 * @package Flipset
 */

class Test_Flipset_Video extends Flipset_TestCase {

	/**
	 * @return array[]
	 */
	public function addresses() {
		return array(
			'watch'           => array( 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'youtube', 'aqz-KE-bpKQ', 0 ),
			'short link'      => array( 'https://youtu.be/aqz-KE-bpKQ?t=1m5s', 'youtube', 'aqz-KE-bpKQ', 65 ),
			'shorts'          => array( 'https://youtube.com/shorts/aqz-KE-bpKQ', 'youtube', 'aqz-KE-bpKQ', 0 ),
			'embed'           => array( 'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?start=30', 'youtube', 'aqz-KE-bpKQ', 30 ),
			'mobile'          => array( 'https://m.youtube.com/watch?v=aqz-KE-bpKQ&t=90', 'youtube', 'aqz-KE-bpKQ', 90 ),
			'vimeo'           => array( 'https://vimeo.com/76979871', 'vimeo', '76979871', 0 ),
			'vimeo player'    => array( 'https://player.vimeo.com/video/76979871?h=abc123', 'vimeo', '76979871', 0 ),
			'vimeo channel'   => array( 'https://vimeo.com/channels/staffpicks/76979871#t=20s', 'vimeo', '76979871', 20 ),
			'mp4'             => array( 'https://example.com/media/clip.mp4', 'file', '', 0 ),
			'relative webm'   => array( '/wp-content/uploads/clip.webm', 'file', '', 0 ),
		);
	}

	/**
	 * @dataProvider addresses
	 */
	public function test_addresses_are_recognised( $url, $provider, $id, $start ) {
		$video = Flipset_Video::parse( $url );
		$this->assertIsArray( $video, $url );
		$this->assertSame( $provider, $video['provider'] );
		$this->assertSame( $id, $video['id'] );
		$this->assertSame( $start, $video['start'] );
	}

	public function test_players_are_the_private_ones() {
		$youtube = Flipset_Video::parse( 'https://youtu.be/aqz-KE-bpKQ?t=65' );
		$this->assertStringStartsWith( 'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?', $youtube['embed'] );
		$this->assertStringContainsString( 'start=65', $youtube['embed'] );

		$vimeo = Flipset_Video::parse( 'https://vimeo.com/76979871/abc123' );
		$this->assertStringStartsWith( 'https://player.vimeo.com/video/76979871?', $vimeo['embed'] );
		$this->assertStringContainsString( 'dnt=1', $vimeo['embed'] );
		$this->assertStringContainsString( 'h=abc123', $vimeo['embed'] );
	}

	/**
	 * @return array[]
	 */
	public function not_videos() {
		return array(
			array( '' ),
			array( 'javascript:alert(1)//x.mp4' ),
			array( 'data:video/mp4;base64,AAAA' ),
			array( '//example.com/clip.mp4' ),
			array( 'https://example.com/page' ),
			array( 'https://www.youtube.com/watch?v=short' ),
			array( 'https://youtube.com.evil.example/watch?v=aqz-KE-bpKQ' ),
			array( 'https://vimeo.com/about' ),
		);
	}

	/**
	 * @dataProvider not_videos
	 */
	public function test_other_addresses_are_refused( $url ) {
		$this->assertNull( Flipset_Video::parse( $url ) );
	}

	public function test_nothing_loads_from_youtube_before_play() {
		$html = Flipset_Video::render_block(
			array(
				'url'   => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
				'title' => 'Big <b>Buck</b> Bunny',
				'ratio' => '4:3',
			)
		);

		$this->assertElement( '//figure[contains(@class,"flipset-video")]//div[@data-provider="youtube"][starts-with(@data-embed,"https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ")]', $html );
		$this->assertElement( '//a[@class="flipset-video-play"][@href="https://www.youtube.com/watch?v=aqz-KE-bpKQ"]', $html );
		$this->assertStringContainsString( 'aspect-ratio:4 / 3', $html );
		$this->assertStringNotContainsString( '<iframe', $html );
		$this->assertStringNotContainsString( 'ytimg.com', $html );
		$this->assertStringNotContainsString( '<b>', $html );
	}

	public function test_youtube_picture_only_when_asked_and_own_cover_wins() {
		$url  = 'https://www.youtube.com/watch?v=aqz-KE-bpKQ';
		$html = Flipset_Video::render_block(
			array(
				'url'           => $url,
				'providerCover' => true,
			)
		);
		$this->assertStringContainsString( 'https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg', $html );

		$cover = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$html  = Flipset_Video::render_block(
			array(
				'url'           => $url,
				'providerCover' => true,
				'coverId'       => $cover,
			)
		);
		$this->assertStringNotContainsString( 'ytimg.com', $html );
		$this->assertStringContainsString( 'flipset-video-cover', $html );
	}

	public function test_unknown_ratio_falls_back_and_tall_is_marked() {
		$url = 'https://youtu.be/aqz-KE-bpKQ';
		$this->assertStringContainsString( 'aspect-ratio:16 / 9', Flipset_Video::render_block( array( 'url' => $url, 'ratio' => '1:0;color:red' ) ) );
		$this->assertStringContainsString( 'is-tall', Flipset_Video::render_block( array( 'url' => $url, 'ratio' => '9:16' ) ) );
	}

	public function test_a_wrong_address_shows_a_note_only_to_editors() {
		$atts = array( 'url' => 'https://example.com/page' );
		$this->assertStringContainsString( 'flipset-video-notice', Flipset_Video::render_block( $atts ) );

		wp_set_current_user( 0 );
		$this->assertSame( '', Flipset_Video::render_block( $atts ) );
	}

	public function test_embed_filter_can_change_the_player() {
		$change = function ( $embed ) {
			return add_query_arg( 'cc_load_policy', 1, $embed );
		};
		add_filter( 'flipset/video_embed_url', $change );
		$html = Flipset_Video::render_block( array( 'url' => 'https://youtu.be/aqz-KE-bpKQ' ) );
		remove_filter( 'flipset/video_embed_url', $change );

		$this->assertStringContainsString( 'cc_load_policy=1', html_entity_decode( $html ) );
	}

	public function test_the_stylesheet_loads_only_where_the_block_is() {
		$with = self::factory()->post->create( array( 'post_content' => '<!-- wp:flipset/video {"url":"https://youtu.be/aqz-KE-bpKQ"} /-->' ) );
		$this->go_to( get_permalink( $with ) );
		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_style_is( 'flipset-video', 'enqueued' ) );

		wp_dequeue_style( 'flipset-video' );
		$without = self::factory()->post->create( array( 'post_content' => '<p>No video.</p>' ) );
		$this->go_to( get_permalink( $without ) );
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_style_is( 'flipset-video', 'enqueued' ) );
	}

	public function test_the_block_is_registered() {
		$this->assertTrue( WP_Block_Type_Registry::get_instance()->is_registered( 'flipset/video' ) );
	}
}
