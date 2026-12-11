<?php
/**
 * Setup wizard: pick a PDF, choose how it reads, get a page.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A three-step form at the top of the Welcome screen. It works without
 * JavaScript and always creates a draft, so nothing is published unasked.
 */
class Flipset_Setup {

	/** Marks the attachment made from the bundled sample. */
	const SAMPLE_META = '_flipset_sample';

	/** The bundled sample, relative to the plugin folder. */
	const SAMPLE_FILE = 'assets/sample/flipset-sample.pdf';

	/**
	 * Hook registrations.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_flipset_setup', array( $this, 'handle' ) );
		add_action( 'flipset/welcome/after_hero', array( $this, 'render' ), 5 );
	}

	/**
	 * Whether the current user can finish the wizard.
	 *
	 * @return bool
	 */
	private function allowed() {
		return current_user_can( 'manage_options' ) && current_user_can( 'edit_pages' );
	}

	/**
	 * Reading views offered, in order.
	 *
	 * @return array<string,string[]> View => { name, description }.
	 */
	private function views() {
		return array(
			'page'   => array( __( 'One page', 'flipset' ), __( 'One page at a time. Good for most documents.', 'flipset' ) ),
			'scroll' => array( __( 'Scroll', 'flipset' ), __( 'All pages in one column, like a web page.', 'flipset' ) ),
			'spread' => array( __( 'Two pages', 'flipset' ), __( 'Side by side, like an open magazine.', 'flipset' ) ),
			'flip'   => array( __( '3D flip book', 'flipset' ), __( 'Pages that turn. Good for brochures and catalogues.', 'flipset' ) ),
		);
	}

	/**
	 * The attachment made from the bundled sample, adding it on first use.
	 *
	 * @return int|WP_Error Attachment ID.
	 */
	public function sample_attachment() {
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::SAMPLE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one row, on a button press.
			)
		);
		if ( $existing && file_exists( (string) get_attached_file( $existing[0] ) ) ) {
			return (int) $existing[0];
		}

		$source = FLIPSET_DIR . self::SAMPLE_FILE;
		if ( ! is_readable( $source ) ) {
			return new WP_Error( 'flipset_setup', __( 'The sample PDF is missing from the plugin folder.', 'flipset' ) );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file shipped with the plugin.
		$upload = wp_upload_bits( 'flipset-sample.pdf', null, file_get_contents( $source ) );
		if ( ! empty( $upload['error'] ) ) {
			return new WP_Error( 'flipset_setup', $upload['error'] );
		}

		$id = wp_insert_attachment(
			array(
				'post_mime_type' => 'application/pdf',
				'post_title'     => __( 'Flipset sample', 'flipset' ),
				'post_status'    => 'inherit',
			),
			$upload['file'],
			0,
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		update_post_meta( $id, self::SAMPLE_META, '1' );
		// A practice file must not turn up in the site's public galleries.
		Flipset_Library::set_hidden( $id, true );

		return (int) $id;
	}

	/**
	 * Create a draft page that shows one PDF.
	 *
	 * @param int    $attachment_id PDF attachment.
	 * @param string $view          page, scroll, spread or flip.
	 * @return int|WP_Error Page ID.
	 */
	public function create_page( $attachment_id, $view ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id || 'application/pdf' !== get_post_mime_type( $attachment_id ) ) {
			return new WP_Error( 'flipset_setup', __( 'Choose a PDF.', 'flipset' ) );
		}
		$view  = array_key_exists( $view, $this->views() ) ? $view : 'page';
		$title = get_the_title( $attachment_id );

		$attributes = array( 'file' => wp_get_attachment_url( $attachment_id ) );
		if ( 'page' !== $view ) {
			$attributes['view'] = $view;
		}

		return wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => '' !== $title ? $title : __( 'My PDF', 'flipset' ),
					'post_content' => get_comment_delimited_block_content( 'flipset/viewer', $attributes, '' ),
				)
			),
			true
		);
	}

	/**
	 * Take the uploaded file into the Media Library. PDF only.
	 *
	 * @return int|WP_Error Attachment ID.
	 */
	private function take_upload() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'flipset_setup', __( 'You are not allowed to upload files.', 'flipset' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		return media_handle_upload(
			'flipset_setup_file',
			0,
			array(),
			array(
				'test_form' => false,
				'mimes'     => array( 'pdf' => 'application/pdf' ),
			)
		);
	}

	/**
	 * Handle the submitted form.
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! $this->allowed() ) {
			wp_die( esc_html__( 'Forbidden.', 'flipset' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'flipset_setup' );

		$source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : 'sample';
		$view   = isset( $_POST['view'] ) ? sanitize_key( wp_unslash( $_POST['view'] ) ) : 'page';

		// A chosen file wins over the radio buttons: picking one says what is wanted.
		if ( ! empty( $_FILES['flipset_setup_file']['name'] ) ) {
			$pdf = $this->take_upload();
		} elseif ( 'library' === $source ) {
			$pdf = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
		} elseif ( 'upload' === $source ) {
			$pdf = new WP_Error( 'flipset_setup', __( 'Choose a PDF file to upload.', 'flipset' ) );
		} else {
			$pdf = $this->sample_attachment();
		}

		$page = is_wp_error( $pdf ) ? $pdf : $this->create_page( $pdf, $view );
		$args = array( 'page' => Flipset_Welcome::SLUG );
		if ( is_wp_error( $page ) ) {
			$args['flipset_setup_error'] = rawurlencode( wp_strip_all_tags( $page->get_error_message() ) );
		} else {
			$args['flipset_setup'] = $page;
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) . '#fw-setup' );
		exit;
	}

	/**
	 * Print the wizard on the Welcome screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! $this->allowed() ) {
			return;
		}
		$pdfs  = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'application/pdf',
				'posts_per_page' => 100,
			)
		);
		$can   = current_user_can( 'upload_files' );
		$error = isset( $_GET['flipset_setup_error'] ) ? sanitize_text_field( wp_unslash( $_GET['flipset_setup_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shown, escaped.
		?>
		<section class="fa-card fw-setup" id="fw-setup" aria-labelledby="fw-setup-title">
			<h2 class="fw-setup__title" id="fw-setup-title"><?php esc_html_e( 'Put your first PDF on a page', 'flipset' ); ?></h2>

			<?php $this->render_result(); ?>
			<?php if ( '' !== $error ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $error ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="flipset_setup" />
				<?php wp_nonce_field( 'flipset_setup' ); ?>

				<fieldset class="fw-setup__step">
					<legend><?php esc_html_e( '1. Pick a PDF', 'flipset' ); ?></legend>
					<label class="fw-setup__choice">
						<input type="radio" name="source" value="sample" <?php checked( empty( $pdfs ) ); ?> />
						<span><?php esc_html_e( 'Try it with our four-page sample', 'flipset' ); ?></span>
					</label>
					<?php if ( $pdfs ) : ?>
						<label class="fw-setup__choice">
							<input type="radio" name="source" value="library" checked />
							<span><?php esc_html_e( 'One from your Media Library', 'flipset' ); ?></span>
						</label>
						<select name="attachment_id" class="fw-setup__input" aria-label="<?php esc_attr_e( 'PDF from your Media Library', 'flipset' ); ?>">
							<?php foreach ( $pdfs as $pdf ) : ?>
								<option value="<?php echo esc_attr( (string) $pdf->ID ); ?>"><?php echo esc_html( '' !== $pdf->post_title ? $pdf->post_title : wp_basename( (string) get_attached_file( $pdf->ID ) ) ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
					<?php if ( $can ) : ?>
						<label class="fw-setup__choice">
							<input type="radio" name="source" value="upload" />
							<span><?php esc_html_e( 'Upload one now', 'flipset' ); ?></span>
						</label>
						<input type="file" name="flipset_setup_file" class="fw-setup__input" accept=".pdf,application/pdf" aria-label="<?php esc_attr_e( 'PDF file to upload', 'flipset' ); ?>" />
					<?php endif; ?>
				</fieldset>

				<fieldset class="fw-setup__step">
					<legend><?php esc_html_e( '2. Choose how it reads', 'flipset' ); ?></legend>
					<?php foreach ( $this->views() as $view => $text ) : ?>
						<label class="fw-setup__choice">
							<input type="radio" name="view" value="<?php echo esc_attr( $view ); ?>" <?php checked( 'page', $view ); ?> />
							<span><strong><?php echo esc_html( $text[0] ); ?></strong> <?php echo esc_html( $text[1] ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>

				<div class="fw-setup__step">
					<p class="fw-setup__legend"><?php esc_html_e( '3. Get your page', 'flipset' ); ?></p>
					<p><?php esc_html_e( 'A draft page is created. Nothing is public until you publish it.', 'flipset' ); ?></p>
					<button type="submit" class="fa-btn fa-btn--primary"><?php esc_html_e( 'Create the page', 'flipset' ); ?></button>
				</div>
			</form>
		</section>
		<?php
	}

	/**
	 * The "your page is ready" box after a successful run.
	 *
	 * @return void
	 */
	private function render_result() {
		$page_id = isset( $_GET['flipset_setup'] ) ? absint( $_GET['flipset_setup'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the link targets are checked for access below.
		if ( ! $page_id || 'page' !== get_post_type( $page_id ) || ! current_user_can( 'edit_post', $page_id ) ) {
			return;
		}
		?>
		<div class="notice notice-success inline">
			<p><strong><?php esc_html_e( 'Your page is ready as a draft.', 'flipset' ); ?></strong></p>
			<p>
				<a class="fa-btn fa-btn--primary fa-btn--sm" href="<?php echo esc_url( (string) get_preview_post_link( $page_id ) ); ?>"><?php esc_html_e( 'Preview it', 'flipset' ); ?></a>
				<a class="fa-btn fa-btn--secondary fa-btn--sm" href="<?php echo esc_url( (string) get_edit_post_link( $page_id ) ); ?>"><?php esc_html_e( 'Edit and publish', 'flipset' ); ?></a>
			</p>
		</div>
		<?php
	}
}
