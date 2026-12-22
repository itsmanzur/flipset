<?php
/**
 * "Flipset Pro" screen and Welcome card: what the separate Flipset Pro add-on adds.
 *
 * Shown only while Flipset Pro is not active (Flipset_Loader::is_pro_active()).
 * Nothing in this plugin is locked or limited: the page only describes the
 * add-on and links to its plans on the plugin's website. No remote request
 * is made; the list ships with the plugin.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Flipset → Get Pro screen and the Welcome screen card.
 */
class Flipset_Admin_Pro {

	/**
	 * Admin page slug.
	 */
	const SLUG = 'flipset-get-pro';

	/**
	 * Plans and prices on the plugin's website.
	 */
	const PRICING_URL = 'https://flipset.thereadscope.com/#pricing';

	/**
	 * Hook the screen and the card in, unless Flipset Pro is active.
	 */
	public function init() {
		if ( Flipset_Loader::is_pro_active() ) {
			return;
		}
		// Priority 25: after Flipset's own pages (10), before Welcome (30).
		add_action( 'admin_menu', array( $this, 'add_page' ), 25 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'flipset/welcome/sections', array( $this, 'welcome_section' ) );
	}

	/**
	 * URL of the Get Pro screen.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * Address of the plans and prices.
	 *
	 * @return string
	 */
	public static function pricing_url() {
		/**
		 * Filter: flipset/pro_pricing_url
		 *
		 * @param string $url Address the "See plans and prices" buttons open.
		 */
		return (string) apply_filters( 'flipset/pro_pricing_url', self::PRICING_URL );
	}

	/**
	 * Register Flipset → Get Pro.
	 */
	public function add_page() {
		add_submenu_page(
			Flipset_Admin::PAGE_SLUG,
			__( 'Flipset Pro', 'flipset' ),
			__( 'Get Pro', 'flipset' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Styles for the Get Pro screen: the Welcome screen's, which it shares.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}
		$ver = static function ( $relative ) {
			return ( defined( 'WP_DEBUG' ) && WP_DEBUG && file_exists( FLIPSET_DIR . $relative ) ) ? FLIPSET_VERSION . '.' . filemtime( FLIPSET_DIR . $relative ) : FLIPSET_VERSION;
		};
		wp_enqueue_style( 'flipset-admin-ui', Flipset::asset_url( 'assets/css/flipset-admin-ui.css' ), array(), $ver( 'assets/css/flipset-admin-ui.css' ) );
		wp_enqueue_style( 'flipset-docs', Flipset::asset_url( 'assets/css/flipset-docs.css' ), array( 'flipset-admin-ui' ), $ver( 'assets/css/flipset-docs.css' ) );
		wp_enqueue_style( 'flipset-welcome', Flipset::asset_url( 'assets/css/flipset-welcome.css' ), array( 'flipset-admin-ui', 'flipset-docs' ), $ver( 'assets/css/flipset-welcome.css' ) );
	}

	/**
	 * What Flipset Pro adds, in groups.
	 *
	 * @return array[] Each: icon, tint, title, items (array of [ name, description ]).
	 */
	public static function feature_groups() {
		$groups = array(
			array(
				'icon'  => 'dashicons-lock',
				'tint'  => 'is-violet',
				'title' => __( 'Protect your PDFs', 'flipset' ),
				'items' => array(
					array( __( 'Secure Mode:', 'flipset' ), __( 'The file moves to a protected folder and its public address stops working. Readers get short-lived signed links.', 'flipset' ) ),
					array( __( 'Who can read:', 'flipset' ), __( 'Per document: logged-in users, chosen roles, buyers of a WooCommerce product, or members of MemberPress, Paid Memberships Pro or WooCommerce Memberships.', 'flipset' ) ),
					array( __( 'Real previews:', 'flipset' ), __( 'Everyone else reads only the first pages you choose, with a button to get access.', 'flipset' ) ),
					array( __( 'Viewer locks:', 'flipset' ), __( 'Hide download and print, and block right-click, selection and copy.', 'flipset' ) ),
					array( __( 'Watermark:', 'flipset' ), __( 'The reader\'s name, email, date or site tiled over every page.', 'flipset' ) ),
					array( __( 'Protected links:', 'flipset' ), __( 'Share links with a password, an end date or a limit on views.', 'flipset' ) ),
				),
			),
			array(
				'icon'  => 'dashicons-cart',
				'tint'  => 'is-green',
				'title' => __( 'Sell and collect leads', 'flipset' ),
				'items' => array(
					array( __( 'WooCommerce:', 'flipset' ), __( 'Attach a document to a product, show a preview tab, list bought documents in My Account and add "Read online" to order emails.', 'flipset' ) ),
					array( __( 'Subscriptions:', 'flipset' ), __( 'With WooCommerce Subscriptions, reading needs an active subscription.', 'flipset' ) ),
					array( __( 'Lead capture:', 'flipset' ), __( 'An email form over the viewer when a reader reaches a chosen page. Email, webhook and CSV.', 'flipset' ) ),
				),
			),
			array(
				'icon'  => 'dashicons-chart-bar',
				'tint'  => 'is-sky',
				'title' => __( 'Know your readers', 'flipset' ),
				'items' => array(
					array( __( 'Reading analytics:', 'flipset' ), __( 'Reads, readers, reading time, completion, time per page, searches and downloads, with CSV export.', 'flipset' ) ),
					array( __( 'Link clicks:', 'flipset' ), __( 'Which links inside your PDFs readers click.', 'flipset' ) ),
					array( __( 'Private:', 'flipset' ), __( 'No cookies, Do Not Track is respected, and old data is deleted after the days you choose.', 'flipset' ) ),
				),
			),
			array(
				'icon'  => 'dashicons-format-gallery',
				'tint'  => '',
				'title' => __( 'More ways to show', 'flipset' ),
				'items' => array(
					array( __( 'Lightbox:', 'flipset' ), __( 'A button, link or cover that opens the book in a pop-up. Nothing loads until it opens.', 'flipset' ) ),
					array( __( 'Bookshelf:', 'flipset' ), __( 'Your PDFs and EPUBs on a shelf, by category, with search and filters.', 'flipset' ) ),
					array( __( 'Hotspots:', 'flipset' ), __( 'Clickable areas on pages: a link, a page, a video, audio or a note.', 'flipset' ) ),
					array( __( 'Embed on other websites:', 'flipset' ), __( 'Ready iframe code, with the sites allowed to show it.', 'flipset' ) ),
				),
			),
			array(
				'icon'  => 'dashicons-book',
				'tint'  => 'is-violet',
				'title' => __( 'For your readers', 'flipset' ),
				'items' => array(
					array( __( 'EPUB reader:', 'flipset' ), __( 'Contents, search, text size, font, spacing and light, sepia or dark pages.', 'flipset' ) ),
					array( __( 'Bookmarks with notes:', 'flipset' ), __( 'Logged-in readers bookmark pages, write notes and find them on any device.', 'flipset' ) ),
					array( __( 'My Library:', 'flipset' ), __( 'Each reader\'s own shelf with progress and "Continue from page N".', 'flipset' ) ),
				),
			),
			array(
				'icon'  => 'dashicons-admin-appearance',
				'tint'  => 'is-sky',
				'title' => __( 'Your brand', 'flipset' ),
				'items' => array(
					array( __( 'White label:', 'flipset' ), __( 'Your logo in the toolbar and your own name for the menu and the plugin.', 'flipset' ) ),
					array( __( 'Toolbar layout:', 'flipset' ), __( 'Toolbar at the top or bottom, button order, and which buttons show.', 'flipset' ) ),
					array( __( 'Reader look:', 'flipset' ), __( 'Toolbar and accent colours and corner radius.', 'flipset' ) ),
					array( __( 'No credit line:', 'flipset' ), __( 'Remove the "Powered by Flipset" credit.', 'flipset' ) ),
				),
			),
		);

		/**
		 * Filter: flipset/pro_feature_groups
		 *
		 * @param array[] $groups Each: icon, tint, title, items (array of [ name, description ]).
		 */
		return (array) apply_filters( 'flipset/pro_feature_groups', $groups );
	}

	/**
	 * Add the "Flipset Pro" card to the Welcome screen, before "More from The Readscope".
	 *
	 * @param array[] $sections Welcome sections.
	 * @return array[]
	 */
	public function welcome_section( $sections ) {
		$sections = (array) $sections;

		$sections['get-pro'] = array(
			'kicker'   => __( 'Pro', 'flipset' ),
			'title'    => __( 'Need more? Flipset Pro', 'flipset' ),
			'sub'      => __( 'A separate add-on. Everything above stays free.', 'flipset' ),
			'priority' => 55,
			'callback' => array( $this, 'section_welcome' ),
		);
		return $sections;
	}

	/**
	 * Body of the Welcome card: one line per group and the two links.
	 */
	public function section_welcome() {
		?>
		<div class="fa-card fw-pro">
			<ul class="fw-pro__list">
				<?php foreach ( self::feature_groups() as $group ) : ?>
					<?php
					if ( empty( $group['title'] ) || empty( $group['items'] ) ) {
						continue;
					}
					$names = array();
					foreach ( array_slice( (array) $group['items'], 0, 3 ) as $item ) {
						$names[] = rtrim( (string) $item[0], ':' );
					}
					?>
					<li class="fw-pro__item">
						<span class="fa-tile-icon <?php echo esc_attr( (string) $group['tint'] ); ?>"><span class="dashicons <?php echo esc_attr( (string) $group['icon'] ); ?>" aria-hidden="true"></span></span>
						<span>
							<strong><?php echo esc_html( $group['title'] ); ?></strong>
							<span class="fw-pro__names"><?php echo esc_html( implode( ', ', $names ) ); ?></span>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="fw-pro__actions">
				<a class="fa-btn fa-btn--primary" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'See what Pro adds', 'flipset' ); ?></a>
				<?php Flipset_Welcome::external_link( self::pricing_url(), __( 'Plans and prices', 'flipset' ) ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Render Flipset → Get Pro.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap flipset-admin fw-welcome fw-pro-page">
			<hr class="wp-header-end">
			<div class="fa-hero fw-hero">
				<div class="fa-hero__kicker">
					<span class="fa-mark dashicons dashicons-star-filled" aria-hidden="true"></span>
					<h1 class="fa-hero__title"><?php esc_html_e( 'Flipset Pro', 'flipset' ); ?></h1>
				</div>
				<p class="fa-hero__lede fw-hero__lede"><?php esc_html_e( 'Protect, sell and measure your documents. Flipset Pro is a separate add-on that works on top of this plugin: everything you use in Flipset now stays free and keeps working.', 'flipset' ); ?></p>
				<div class="fw-hero__actions">
					<?php Flipset_Welcome::external_link( self::pricing_url(), __( 'See plans and prices', 'flipset' ), 'fa-btn fa-btn--primary' ); ?>
					<span class="fw-hero__links">
						<?php Flipset_Welcome::external_link( Flipset_Welcome::link( 'site' ), __( 'Live demo', 'flipset' ), 'fw-hero__link' ); ?>
					</span>
				</div>
			</div>

			<div class="fa-feature-grid fw-pro-grid">
				<?php foreach ( self::feature_groups() as $group ) : ?>
					<?php
					if ( empty( $group['title'] ) || empty( $group['items'] ) ) {
						continue;
					}
					?>
					<section class="fa-card fa-feature">
						<div class="fa-card__head">
							<span class="fa-tile-icon <?php echo esc_attr( (string) $group['tint'] ); ?>"><span class="dashicons <?php echo esc_attr( (string) $group['icon'] ); ?>" aria-hidden="true"></span></span>
							<div class="fa-card__titles">
								<h2 class="fa-card__title"><?php echo esc_html( $group['title'] ); ?></h2>
							</div>
							<span class="fa-tag fa-tag--pro"><?php esc_html_e( 'Pro', 'flipset' ); ?></span>
						</div>
						<ul class="fa-feature__list">
							<?php foreach ( (array) $group['items'] as $item ) : ?>
								<li>
									<span class="fa-feature__check dashicons dashicons-plus-alt2" aria-hidden="true"></span>
									<span><strong><?php echo esc_html( (string) $item[0] ); ?></strong> <?php echo esc_html( (string) $item[1] ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endforeach; ?>
			</div>

			<div class="fa-card fw-pro-foot">
				<p>
					<strong><?php esc_html_e( 'Already bought Flipset Pro?', 'flipset' ); ?></strong>
					<?php esc_html_e( 'Upload the zip from your purchase email under Plugins → Add New → Upload Plugin and activate it. This page then goes away.', 'flipset' ); ?>
				</p>
				<p class="fw-pro__actions">
					<?php Flipset_Welcome::external_link( self::pricing_url(), __( 'See plans and prices', 'flipset' ), 'fa-btn fa-btn--primary' ); ?>
					<?php if ( current_user_can( 'install_plugins' ) ) : ?>
						<a class="fa-btn fa-btn--secondary" href="<?php echo esc_url( admin_url( 'plugin-install.php?tab=upload' ) ); ?>"><?php esc_html_e( 'Upload Flipset Pro', 'flipset' ); ?></a>
					<?php endif; ?>
				</p>
			</div>
		</div>
		<?php
	}
}
