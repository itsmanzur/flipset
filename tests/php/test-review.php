<?php
/**
 * The admin review notice.
 *
 * @package Flipset
 */

class Test_Review extends Flipset_TestCase {

	/** @var Flipset_Review */
	private $review;

	public function set_up() {
		parent::set_up();
		$this->review = new Flipset_Review();
		delete_option( Flipset_Review::OPTION );
		update_user_meta( get_current_user_id(), 'flipset_library_notice_dismissed', 1 );
		$_GET['page'] = Flipset_Admin::PAGE_SLUG;
	}

	public function tear_down() {
		unset( $_GET['page'] );
		parent::tear_down();
	}

	private function seed( $days_ago = 15 ) {
		update_option(
			Flipset_Review::OPTION,
			array( 'first_seen' => time() - $days_ago * DAY_IN_SECONDS )
		);
	}

	private function publish_pages( $count ) {
		for ( $i = 0; $i < $count; $i++ ) {
			self::factory()->post->create(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_content' => '[flipset file="/wp-content/uploads/sample.pdf"]',
				)
			);
		}
	}

	private function notice() {
		ob_start();
		$this->review->render_notice();
		return ob_get_clean();
	}

	public function test_clock_starts_once() {
		$this->review->start_clock();
		$first = $this->review->state()['first_seen'];
		$this->assertGreaterThan( 0, $first );

		$this->seed( 40 );
		$this->review->start_clock();
		$this->assertLessThan( $first, $this->review->state()['first_seen'] );
	}

	public function test_nothing_is_asked_in_the_first_two_weeks() {
		$this->publish_pages( 3 );
		$this->seed( 13 );
		$this->assertSame( '', $this->notice() );
	}

	public function test_asked_after_real_use() {
		$this->publish_pages( 3 );
		$this->seed();
		$html = $this->notice();
		$this->assertStringContainsString( 'flipset-review-notice', $html );
		$this->assertStringContainsString( 'is-dismissible', $html );
		$this->assertStringContainsString( 'answer=never', $html );
	}

	public function test_two_pages_are_not_enough_and_it_looks_again_later() {
		$this->publish_pages( 2 );
		self::factory()->post->create(
			array(
				'post_status'  => 'draft',
				'post_content' => '[flipset file="/wp-content/uploads/sample.pdf"]',
			)
		);
		$this->seed();
		$this->assertSame( '', $this->notice() );

		$next = $this->review->state()['next_ask'];
		$this->assertGreaterThan( time(), $next );
		$this->assertLessThanOrEqual( time() + DAY_IN_SECONDS, $next );
	}

	public function test_block_embeds_count_as_use() {
		for ( $i = 0; $i < 3; $i++ ) {
			self::factory()->post->create( array( 'post_content' => '<!-- wp:flipset/viewer {"url":"/a.pdf"} /-->' ) );
		}
		$this->assertTrue( $this->review->has_real_use() );
	}

	public function test_asked_at_most_once_every_ninety_days() {
		$this->publish_pages( 3 );
		$this->seed();
		$this->assertNotSame( '', $this->notice() );
		$this->assertSame( '', $this->notice() );
		$this->assertFalse( $this->review->is_time( time() + 89 * DAY_IN_SECONDS ) );
		$this->assertTrue( $this->review->is_time( time() + 91 * DAY_IN_SECONDS ) );
	}

	public function test_later_postpones_the_question() {
		$this->seed();
		$this->review->record_answer( 'later' );
		$this->assertFalse( $this->review->is_time( time() ) );
		$this->assertTrue( $this->review->is_time( time() + 91 * DAY_IN_SECONDS ) );
	}

	/**
	 * @dataProvider final_answers
	 */
	public function test_a_final_answer_ends_it( $answer ) {
		$this->seed();
		$this->review->record_answer( $answer );
		$this->assertFalse( $this->review->is_time( time() + 1000 * DAY_IN_SECONDS ) );
	}

	public function final_answers() {
		return array( array( 'review' ), array( 'never' ) );
	}

	public function test_only_administrators_on_flipset_screens() {
		$this->publish_pages( 3 );
		$this->seed();

		unset( $_GET['page'] );
		$this->assertSame( '', $this->notice() );

		$_GET['page'] = Flipset_Admin::PAGE_SLUG;
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( '', $this->notice() );
	}

	public function test_waits_for_the_library_notice() {
		$this->publish_pages( 3 );
		$this->seed();
		delete_user_meta( get_current_user_id(), 'flipset_library_notice_dismissed' );
		$this->assertSame( '', $this->notice() );
		$this->assertSame( 0, $this->review->state()['next_ask'] );
	}

	public function test_a_new_install_has_no_library_notice_to_wait_for() {
		$this->publish_pages( 3 );
		$this->seed();
		delete_user_meta( get_current_user_id(), 'flipset_library_notice_dismissed' );
		add_option( 'flipset_fresh_install', time(), '', false );
		$this->assertNotSame( '', $this->notice() );
		delete_option( 'flipset_fresh_install' );
	}

	public function test_filter_turns_it_off() {
		$this->publish_pages( 3 );
		$this->seed();
		add_filter( 'flipset/review_notice', '__return_false' );
		$this->assertSame( '', $this->notice() );
	}
}
