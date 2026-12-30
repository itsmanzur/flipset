<?php
/**
 * Flipset_Embeds tags and usage tests.
 *
 * @package Flipset
 */

class Test_Flipset_Embeds extends Flipset_TestCase {

	/**
	 * @param array $data Extra embed data.
	 * @return int Embed ID.
	 */
	private function embed( $data = array() ) {
		return Flipset_Embeds::save( array_merge( array( 'name' => 'Report', 'file' => 'https://example.org/a.pdf' ), $data ) );
	}

	public function test_tags_are_cleaned_kept_and_copied() {
		$id = $this->embed( array( 'tags' => ' Reports, 2026 ,reports,, ' ) );
		$this->assertSame( array( 'reports', '2026' ), Flipset_Embeds::get( $id )['tags'] );

		Flipset_Embeds::save( array( 'name' => 'Renamed', 'file' => 'https://example.org/a.pdf', 'tags' => null ), $id );
		$this->assertSame( array( 'reports', '2026' ), Flipset_Embeds::get( $id )['tags'] );

		$copy = Flipset_Embeds::duplicate( $id );
		$this->assertSame( array( 'reports', '2026' ), Flipset_Embeds::get( $copy )['tags'] );

		Flipset_Embeds::save( array( 'name' => 'Renamed', 'file' => 'https://example.org/a.pdf', 'tags' => '' ), $id );
		$this->assertSame( array(), Flipset_Embeds::get( $id )['tags'] );
	}

	public function test_a_save_without_them_keeps_the_settings_the_builder_does_not_show() {
		$set = array(
			'direction'     => 'rtl',
			'autoflip'      => '5',
			'autoflip_loop' => 'true',
			'lightbox'      => 'button',
			'label'         => 'Read it',
		);
		$id  = $this->embed( $set );
		$this->embed_again( $id, array( 'name' => 'Renamed' ) );
		$this->assertEquals( $set, array_intersect_key( Flipset_Embeds::get( $id ), $set ) );

		$this->embed_again( $id, array( 'direction' => 'auto', 'label' => '' ) );
		$this->assertSame( 'auto', Flipset_Embeds::get( $id )['direction'] );
		$this->assertSame( '', Flipset_Embeds::get( $id )['label'] );
	}

	/**
	 * @param int   $id   Embed ID.
	 * @param array $data What is sent.
	 */
	private function embed_again( $id, $data ) {
		Flipset_Embeds::save( array_merge( array( 'file' => 'https://example.org/a.pdf' ), $data ), $id );
	}

	public function test_reads_ids_from_shortcodes_blocks_and_builder_data() {
		$content = '[flipset id="4"] [flipset title="x" id=5] <!-- wp:flipset/viewer {"id":6,"height":"400px"} /-->'
			. ' {"shortcode":"[flipset id=\\"7\\"]"}'
			. ' [flipset file="a.pdf" data-id="8"] [flipset_library ids="9"]';
		$this->assertSame( array( 4, 5, 7, 6 ), Flipset_Embeds::ids_in( $content ) );
	}

	public function test_usage_lists_posts_and_widgets_and_follows_edits() {
		$id = $this->embed();
		$this->assertArrayNotHasKey( $id, Flipset_Embeds::usage() );

		$post = self::factory()->post->create( array( 'post_content' => '[flipset id="' . $id . '"] and [flipset id="' . $id . '"]' ) );
		$page = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => '<!-- wp:flipset/viewer {"id":' . $id . '} /-->',
			)
		);
		update_option(
			'widget_text',
			array(
				2              => array( 'text' => '[flipset id="' . $id . '"]' ),
				'_multiwidget' => 1,
			)
		);
		Flipset_Embeds::flush_usage();

		$used = Flipset_Embeds::usage()[ $id ];
		$this->assertEqualSets( array( $post, $page ), $used['posts'] );
		$this->assertSame( 1, $used['widgets'] );

		wp_trash_post( $post );
		$this->assertSame( array( $page ), Flipset_Embeds::usage()[ $id ]['posts'] );
	}
}
