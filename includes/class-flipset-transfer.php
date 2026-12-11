<?php
/**
 * Export and import of the plugin settings.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Move the settings from one site to another as a small JSON file.
 */
class Flipset_Transfer {

	/** Largest settings file that is read. */
	const MAX_BYTES = 102400;

	/**
	 * Hook registrations.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_flipset_export_settings', array( $this, 'handle_export' ) );
		add_action( 'admin_post_flipset_import_settings', array( $this, 'handle_import' ) );
	}

	/**
	 * The settings as they apply now, defaults included.
	 *
	 * @return array
	 */
	public function export() {
		$settings = Flipset::instance()->admin->sanitize_settings( array() );
		unset( $settings['setup_copied_shortcode'] );

		return array(
			'plugin'   => 'flipset',
			'type'     => 'settings',
			'version'  => FLIPSET_VERSION,
			'settings' => $settings,
		);
	}

	/**
	 * Apply a settings file. Values are checked the same way as the Settings
	 * screen's; unknown ones are ignored and missing ones stay as they are.
	 *
	 * @param string $json File contents.
	 * @return true|WP_Error
	 */
	public function import( $json ) {
		$data = json_decode( (string) $json, true );
		if ( ! is_array( $data )
			|| 'flipset' !== ( $data['plugin'] ?? '' )
			|| 'settings' !== ( $data['type'] ?? '' )
			|| empty( $data['settings'] )
			|| ! is_array( $data['settings'] )
		) {
			return new WP_Error( 'flipset_import', __( 'That is not a Flipset settings file.', 'flipset' ) );
		}

		$settings = array_filter( $data['settings'], 'is_scalar' );
		unset( $settings['setup_copied_shortcode'], $settings[ Flipset_Admin::FORM_MARKER ] );

		$clean = Flipset::instance()->admin->sanitize_settings( $settings );
		update_option( Flipset_Admin::OPTION_NAME, $clean );

		return true;
	}

	/**
	 * Send the settings file.
	 *
	 * @return void
	 */
	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'flipset' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'flipset_export_settings' );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="flipset-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $this->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Read an uploaded settings file and go back to Settings.
	 *
	 * @return void
	 */
	public function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'flipset' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'flipset_import_settings' );

		$result = 'failed';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a server-made temporary path, checked by is_uploaded_file(); WordPress does not slash $_FILES.
		$path = isset( $_FILES['flipset_settings_file']['tmp_name'] ) ? (string) $_FILES['flipset_settings_file']['tmp_name'] : '';

		if ( '' !== $path && is_uploaded_file( $path ) && filesize( $path ) <= self::MAX_BYTES ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local upload, not a URL.
			if ( true === $this->import( file_get_contents( $path ) ) ) {
				$result = 'done';
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'           => Flipset_Admin::SETTINGS_SLUG,
					'flipset_import' => $result,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Message after an import, shown at the top of Settings.
	 *
	 * @return void
	 */
	public function render_notice() {
		$result = isset( $_GET['flipset_import'] ) ? sanitize_key( wp_unslash( $_GET['flipset_import'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a message.
		if ( 'done' === $result ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings imported.', 'flipset' ) . '</p></div>';
		} elseif ( 'failed' === $result ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Nothing was imported. Choose a settings file exported by Flipset.', 'flipset' ) . '</p></div>';
		}
	}

	/**
	 * The export and import card at the bottom of Settings.
	 *
	 * @return void
	 */
	public function render_card() {
		$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=flipset_export_settings' ), 'flipset_export_settings' );
		?>
		<section class="fa-card fa-transfer" aria-labelledby="fa-transfer-title">
			<div class="fa-card__head">
				<span class="fa-card__icon dashicons dashicons-migrate" aria-hidden="true"></span>
				<div class="fa-card__titles">
					<h2 class="fa-card__title" id="fa-transfer-title"><?php esc_html_e( 'Move settings to another site', 'flipset' ); ?></h2>
				</div>
			</div>
			<div class="fa-transfer__body">
				<p><?php esc_html_e( 'Download these settings as a file, or load a file saved on another site. PDFs and saved embeds are not included.', 'flipset' ); ?></p>
				<div class="fa-transfer__row">
					<a class="fa-btn fa-btn--secondary fa-btn--sm" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Export settings', 'flipset' ); ?></a>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="fa-transfer__import" id="fa-import-form">
						<input type="hidden" name="action" value="flipset_import_settings" />
						<?php wp_nonce_field( 'flipset_import_settings' ); ?>
						<label class="screen-reader-text" for="flipset-settings-file"><?php esc_html_e( 'Settings file', 'flipset' ); ?></label>
						<input type="file" id="flipset-settings-file" name="flipset_settings_file" accept=".json,application/json" required />
						<button type="submit" class="fa-btn fa-btn--secondary fa-btn--sm"><?php esc_html_e( 'Import settings', 'flipset' ); ?></button>
					</form>
				</div>
			</div>
		</section>
		<?php
	}
}
