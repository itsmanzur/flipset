<?php
/**
 * Asks an administrator for a WordPress.org review, once the plugin has been put to real use.
 *
 * The question appears only on Flipset's own admin screens, never on the front end. It waits
 * 14 days and until at least three published posts or pages use Flipset, shows at most once
 * every 90 days, and stops for good on "Write a review" or "Don't ask again". Nothing is
 * sent anywhere: the answer is stored in one option on this site.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The review notice and its answers.
 */
class Flipset_Review {

	const OPTION = 'flipset_review';
	const ACTION = 'flipset_review';

	/** Days between the first admin visit with Flipset and the first question. */
	const WAIT_DAYS = 14;

	/** Days before the question may come back. */
	const REPEAT_DAYS = 90;

	/** Published posts and pages using Flipset that count as real use. */
	const MIN_PAGES = 3;

	/**
	 * Register the admin hooks.
	 */
	public function init() {
		add_action( 'admin_init', array( $this, 'start_clock' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_answer' ) );
	}

	/**
	 * Remember when Flipset was first seen here. Sites that update start counting from the update.
	 *
	 * @return void
	 */
	public function start_clock() {
		$state = $this->state();
		if ( ! $state['first_seen'] ) {
			$state['first_seen'] = time();
			$this->save( $state );
		}
	}

	/**
	 * What is stored about the question.
	 *
	 * @return array{first_seen: int, next_ask: int, done: bool}
	 */
	public function state() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		return array(
			'first_seen' => absint( $stored['first_seen'] ?? 0 ),
			'next_ask'   => absint( $stored['next_ask'] ?? 0 ),
			'done'       => ! empty( $stored['done'] ),
		);
	}

	/**
	 * Store the state. Read on Flipset's admin screens only, so it is not autoloaded.
	 *
	 * @param array $state State as returned by state().
	 * @return void
	 */
	private function save( $state ) {
		update_option( self::OPTION, $state, false );
	}

	/**
	 * Whether enough time has passed to ask. Says nothing about how much the plugin is used.
	 *
	 * @param int $now Unix time.
	 * @return bool
	 */
	public function is_time( $now ) {
		$state = $this->state();
		if ( $state['done'] || ! $state['first_seen'] ) {
			return false;
		}
		return $now >= $state['first_seen'] + self::WAIT_DAYS * DAY_IN_SECONDS && $now >= $state['next_ask'];
	}

	/**
	 * Whether enough published posts and pages use Flipset.
	 *
	 * @return bool
	 */
	public function has_real_use() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- LIKE across post_content is not available via WP_Query; runs at most once a day.
		$found = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type NOT IN ('revision', 'flipset_embed') AND (post_content LIKE %s OR post_content LIKE %s) LIMIT %d",
				'%' . $wpdb->esc_like( '[flipset' ) . '%',
				'%' . $wpdb->esc_like( 'wp:flipset/' ) . '%',
				self::MIN_PAGES
			)
		);
		return count( $found ) >= self::MIN_PAGES;
	}

	/**
	 * Print the question on a Flipset screen when it is due.
	 *
	 * @return void
	 */
	public function render_notice() {
		$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin screen routing.
		$screens = array( Flipset_Admin::PAGE_SLUG, Flipset_Admin::BUILDER_SLUG, Flipset_Admin::GALLERY_SLUG, Flipset_Admin::SETTINGS_SLUG, Flipset_Admin::DOCS_SLUG );
		if ( ! in_array( $page, $screens, true ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// One notice at a time: the library notice comes first.
		if ( ! get_option( 'flipset_fresh_install' ) && ! get_user_meta( get_current_user_id(), 'flipset_library_notice_dismissed', true ) ) {
			return;
		}
		$now = time();
		if ( ! $this->is_time( $now ) ) {
			return;
		}

		/**
		 * Filter: flipset/review_notice
		 *
		 * Whether Flipset may ask an administrator for a review. Return false to never ask.
		 *
		 * @param bool $ask True by default.
		 */
		if ( ! apply_filters( 'flipset/review_notice', true ) ) {
			return;
		}

		$state = $this->state();
		if ( ! $this->has_real_use() ) {
			$state['next_ask'] = $now + DAY_IN_SECONDS; // Look again tomorrow.
			$this->save( $state );
			return;
		}
		// Asked now. Whether it is answered or ignored, it does not come back for a long while.
		$state['next_ask'] = $now + self::REPEAT_DAYS * DAY_IN_SECONDS;
		$this->save( $state );
		?>
		<div class="notice notice-info is-dismissible flipset-review-notice">
			<p>
				<strong><?php esc_html_e( 'Is Flipset working well for you?', 'flipset' ); ?></strong>
				<?php esc_html_e( 'It is on several of your published pages now. If you have a minute, an honest review on WordPress.org helps other people decide.', 'flipset' ); ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $this->answer_url( 'review' ) ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Write a review', 'flipset' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'flipset' ); ?></span>
				</a>
				<a class="button button-secondary" href="<?php echo esc_url( $this->answer_url( 'later' ) ); ?>"><?php esc_html_e( 'Maybe later', 'flipset' ); ?></a>
				<a class="button-link" style="display:inline-block" href="<?php echo esc_url( $this->answer_url( 'never' ) ); ?>"><?php esc_html_e( 'Don\'t ask again', 'flipset' ); ?></a>
			</p>
			<p>
				<a href="<?php echo esc_url( Flipset_Welcome::link( 'support' ) ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Something not working? Ask in the support forum.', 'flipset' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'flipset' ); ?></span>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Address that records an answer.
	 *
	 * @param string $answer 'review', 'later' or 'never'.
	 * @return string
	 */
	private function answer_url( $answer ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . '&answer=' . $answer ), self::ACTION );
	}

	/**
	 * Store an answer: a review or "never" ends the question, anything else postpones it.
	 *
	 * @param string $answer 'review', 'later' or 'never'.
	 * @return void
	 */
	public function record_answer( $answer ) {
		$state = $this->state();
		if ( 'review' === $answer || 'never' === $answer ) {
			$state['done'] = true;
		} else {
			$state['next_ask'] = time() + self::REPEAT_DAYS * DAY_IN_SECONDS;
		}
		$this->save( $state );
	}

	/**
	 * Admin-post handler for the notice's links.
	 *
	 * @return void
	 */
	public function handle_answer() {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'flipset' ), '', array( 'response' => 403 ) );
		}

		$answer = isset( $_GET['answer'] ) ? sanitize_key( wp_unslash( $_GET['answer'] ) ) : 'later';
		$this->record_answer( $answer );

		if ( 'review' === $answer ) {
			wp_redirect( Flipset_Welcome::link( 'review' ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- a fixed WordPress.org address.
			exit;
		}
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'admin.php?page=' . Flipset_Admin::PAGE_SLUG ) );
		exit;
	}
}
