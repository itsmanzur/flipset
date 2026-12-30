<?php
/**
 * Flipset_A11y
 *
 * Detects whether a Media Library PDF is a tagged (accessible) file.
 * PDF.js reads the MarkInfo dictionary on Flipset → My PDFs; the
 * result is stored on the attachment so editors see a warning when
 * screen-reader structure is missing.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Per-PDF accessibility flags: whether a PDF was checked and whether it is a tagged PDF.
 */
class Flipset_A11y {

	const META_TAGGED  = '_flipset_pdf_tagged';
	const META_CHECKED = '_flipset_a11y_checked';
	const META_LOCKED  = '_flipset_pdf_locked';

	/**
	 * Register the AJAX handler that stores the check result.
	 */
	public function init() {
		add_action( 'wp_ajax_flipset_save_a11y', array( $this, 'ajax_save_a11y' ) );
		add_action( 'wp_ajax_flipset_mark_locked', array( $this, 'ajax_mark_locked' ) );
	}

	/**
	 * Whether the PDF asks for a password, so its cover, text and tags cannot be read.
	 *
	 * @param int $attachment_id PDF attachment ID.
	 * @return bool
	 */
	public static function is_locked( $attachment_id ) {
		return $attachment_id && '1' === (string) get_post_meta( absint( $attachment_id ), self::META_LOCKED, true );
	}

	/**
	 * AJAX: remember that a PDF asks for a password, so My PDFs stops trying to read it.
	 *
	 * @return void
	 */
	public function ajax_mark_locked() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		$pdf_id = isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0;
		if ( ! current_user_can( 'upload_files' ) || ! $pdf_id || ! current_user_can( 'edit_post', $pdf_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}
		if ( 'application/pdf' !== get_post_mime_type( $pdf_id ) ) {
			wp_send_json_error( array( 'message' => __( 'That file is not a PDF attachment.', 'flipset' ) ) );
		}

		update_post_meta( $pdf_id, self::META_LOCKED, '1' );
		update_post_meta( $pdf_id, self::META_CHECKED, '1' );
		update_post_meta( $pdf_id, Flipset_SEO::META_INDEXED, '1' );
		wp_send_json_success();
	}

	/**
	 * Whether the PDF has been checked for tagged structure.
	 *
	 * @param int $attachment_id PDF attachment ID.
	 * @return bool
	 */
	public static function is_checked( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return false;
		}
		return '1' === (string) get_post_meta( $attachment_id, self::META_CHECKED, true );
	}

	/**
	 * Whether the PDF is flagged as a tagged PDF.
	 *
	 * @param int $attachment_id PDF attachment ID.
	 * @return bool
	 */
	public static function is_tagged( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return false;
		}
		$tagged = ( '1' === (string) get_post_meta( $attachment_id, self::META_TAGGED, true ) );

		/**
		 * Filter: flipset/pdf_tagged
		 *
		 * Override the stored tagged-PDF flag for an attachment.
		 *
		 * @param bool $tagged         Whether MarkInfo /Marked is true.
		 * @param int  $attachment_id  PDF attachment ID.
		 */
		return (bool) apply_filters( 'flipset/pdf_tagged', $tagged, $attachment_id );
	}

	/**
	 * Whether the PDF accessibility check is enabled in the plugin settings.
	 *
	 * @return bool
	 */
	public static function checking_enabled() {
		$settings = get_option( 'flipset_settings', array() );
		return ! isset( $settings['check_pdf_a11y'] ) || ! empty( $settings['check_pdf_a11y'] );
	}

	/**
	 * AJAX: store the tagged-PDF flag the browser read from a PDF attachment.
	 *
	 * @return void
	 */
	public function ajax_save_a11y() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		if ( ! self::checking_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'PDF accessibility checks are turned off.', 'flipset' ) ) );
		}

		$pdf_id = isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0;
		$pdf    = $pdf_id ? get_post( $pdf_id ) : null;

		if ( ! $pdf || 'attachment' !== $pdf->post_type || 'application/pdf' !== $pdf->post_mime_type ) {
			wp_send_json_error( array( 'message' => __( 'That file is not a PDF attachment.', 'flipset' ) ) );
		}

		if ( ! current_user_can( 'edit_post', $pdf_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		$tagged = isset( $_POST['tagged'] ) && '1' === (string) wp_unslash( $_POST['tagged'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared to literal '1'.

		update_post_meta( $pdf_id, self::META_CHECKED, '1' );
		update_post_meta( $pdf_id, self::META_TAGGED, $tagged ? '1' : '0' );

		wp_send_json_success(
			array(
				'tagged' => $tagged,
			)
		);
	}
}
