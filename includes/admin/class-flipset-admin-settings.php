<?php
/**
 * Flipset_Admin_Settings
 *
 * The flipset_settings option: Settings API registration, defaults and sanitizing.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The flipset_settings option: Settings API registration, defaults and sanitizing.
 */
class Flipset_Admin_Settings {

	/**
	 * Register the settings option with its sections and fields.
	 */
	public function register_settings() {
		register_setting( Flipset_Admin::OPTION_GROUP, Flipset_Admin::OPTION_NAME, array( $this, 'sanitize_settings' ) );

		add_settings_section(
			'flipset_general',
			__( 'Viewer Defaults', 'flipset' ),
			'__return_false',
			Flipset_Admin::PAGE_SLUG
		);

		add_settings_field(
			'default_width',
			__( 'Default width', 'flipset' ),
			array( $this, 'field_default_width' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'default_height',
			__( 'Default height', 'flipset' ),
			array( $this, 'field_default_height' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'allow_download',
			__( 'Download button', 'flipset' ),
			array( $this, 'field_allow_download' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'allow_print',
			__( 'Print button', 'flipset' ),
			array( $this, 'field_allow_print' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'default_theme',
			__( 'Default theme', 'flipset' ),
			array( $this, 'field_default_theme' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'lazy_loading',
			__( 'Lazy loading', 'flipset' ),
			array( $this, 'field_lazy_loading' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'poster_mode',
			__( 'Poster mode', 'flipset' ),
			array( $this, 'field_poster_mode' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_field(
			'show_branding',
			__( 'Credit link', 'flipset' ),
			array( $this, 'field_show_branding' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_general'
		);

		add_settings_section(
			'flipset_toolbar',
			__( 'Toolbar Controls', 'flipset' ),
			array( $this, 'section_toolbar' ),
			Flipset_Admin::PAGE_SLUG
		);

		add_settings_field(
			'allow_search',
			__( 'Search in document', 'flipset' ),
			array( $this, 'field_allow_search' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_field(
			'allow_theme',
			__( 'Theme switcher', 'flipset' ),
			array( $this, 'field_allow_theme' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_field(
			'allow_share',
			__( 'Share button', 'flipset' ),
			array( $this, 'field_allow_share' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_field(
			'allow_shortcuts',
			__( 'Keyboard shortcuts guide', 'flipset' ),
			array( $this, 'field_allow_shortcuts' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_field(
			'allow_fullscreen',
			__( 'Full screen button', 'flipset' ),
			array( $this, 'field_allow_fullscreen' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_field(
			'allow_presentation',
			__( 'Presentation button', 'flipset' ),
			array( $this, 'field_allow_presentation' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_toolbar'
		);

		add_settings_section(
			'flipset_discover',
			__( 'Search and sharing', 'flipset' ),
			array( $this, 'section_discover' ),
			Flipset_Admin::PAGE_SLUG
		);

		add_settings_field(
			'index_pdf_text',
			__( 'Site search', 'flipset' ),
			array( $this, 'field_index_pdf_text' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_discover'
		);

		add_settings_field(
			'social_preview',
			__( 'Social preview', 'flipset' ),
			array( $this, 'field_social_preview' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_discover'
		);

		add_settings_field(
			'check_pdf_a11y',
			__( 'Accessibility tags', 'flipset' ),
			array( $this, 'field_check_pdf_a11y' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_discover'
		);

		add_settings_field(
			'autoembed_url',
			__( 'Direct PDF auto-embed', 'flipset' ),
			array( $this, 'field_autoembed_url' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_discover'
		);

		add_settings_field(
			'embed_attachment_pages',
			__( 'Attachment pages', 'flipset' ),
			array( $this, 'field_embed_attachment_pages' ),
			Flipset_Admin::PAGE_SLUG,
			'flipset_discover'
		);
	}

	/**
	 * Bound only to OPTION_NAME (`flipset_settings`). Returning a fresh
	 * array of free-plugin keys means extra POST keys cannot persist
	 * here, and a separately registered option such as
	 * `flipset_pro_settings` is never read or written.
	 *
	 * @param mixed $input Raw submitted option value.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$existing = get_option( Flipset_Admin::OPTION_NAME, array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		// Only the Settings screen posts the marker. Every other write
		// (activation, AJAX, add-ons, the add_option() re-run of this
		// callback) is programmatic: keys it omits keep their current value,
		// or their default when never stored, instead of turning off.
		$is_form = ! empty( $input[ Flipset_Admin::FORM_MARKER ] );

		$flag_defaults = self::flag_defaults();

		$valid_themes = array( 'light', 'dark', 'sepia', 'contrast', 'auto' );
		$theme        = isset( $input['default_theme'] ) && in_array( $input['default_theme'], $valid_themes, true )
			? $input['default_theme']
			: ( $existing['default_theme'] ?? 'light' );

		$clean = array(
			'default_width'     => isset( $input['default_width'] ) ? self::sanitize_css_dimension( $input['default_width'], $existing['default_width'] ?? '100%' ) : ( $existing['default_width'] ?? '100%' ),
			'default_height'    => isset( $input['default_height'] ) ? self::sanitize_css_dimension( $input['default_height'], $existing['default_height'] ?? '600px' ) : ( $existing['default_height'] ?? '600px' ),
			'default_theme'     => $theme,
			'accent_color'      => isset( $input['accent_color'] ) ? self::sanitize_accent( $input['accent_color'], $existing['accent_color'] ?? '' ) : ( $existing['accent_color'] ?? '' ),
			'toolbar_style'     => Flipset_Viewer::toolbar_style( $input['toolbar_style'] ?? ( $existing['toolbar_style'] ?? 'dark' ) ),
			'pdf_link_selector' => isset( $input['pdf_link_selector'] ) ? self::sanitize_link_selector( $input['pdf_link_selector'] ) : ( $existing['pdf_link_selector'] ?? '' ),
			'pdf_link_domains'  => isset( $input['pdf_link_domains'] ) ? implode( ', ', Flipset_Viewer::parse_link_domains( (string) $input['pdf_link_domains'] ) ) : ( $existing['pdf_link_domains'] ?? '' ),
		);

		foreach ( $flag_defaults as $key => $default ) {
			// 'setup_copied_shortcode' is never a form field.
			if ( $is_form && 'setup_copied_shortcode' !== $key ) {
				$clean[ $key ] = ! empty( $input[ $key ] );
			} elseif ( array_key_exists( $key, $input ) ) {
				$clean[ $key ] = ! empty( $input[ $key ] );
			} elseif ( array_key_exists( $key, $existing ) ) {
				$clean[ $key ] = ! empty( $existing[ $key ] );
			} else {
				$clean[ $key ] = $default;
			}
		}

		return $clean;
	}

	/**
	 * A CSS selector typed in Settings. It is only ever handed to Element.matches() in the browser,
	 * so this keeps it to one short line of plain text.
	 *
	 * @param mixed $value Raw value from the settings form.
	 * @return string
	 */
	private static function sanitize_link_selector( $value ) {
		return substr( trim( sanitize_text_field( (string) $value ) ), 0, 300 );
	}

	/**
	 * The accent colour from Settings. Empty means the built-in blue.
	 *
	 * @param mixed  $value    Raw value, with or without a leading "#".
	 * @param string $fallback Kept when the value is not a colour.
	 * @return string
	 */
	private static function sanitize_accent( $value, $fallback ) {
		$value = strtolower( trim( sanitize_text_field( (string) $value ) ) );
		if ( '' === $value ) {
			return '';
		}
		$palette = Flipset_Viewer::accent_palette( '#' . ltrim( $value, '#' ) );
		return $palette ? $palette['accent'] : (string) $fallback;
	}

	/**
	 * Validate a user-supplied CSS dimension value. Accepts common units:
	 * px, %, em, rem, vh, vw, svh, dvh, lvh. Returns $fallback on failure.
	 *
	 * @param string $value   Raw value from the settings form.
	 * @param string $fallback Fallback if the value is not a valid CSS dimension.
	 * @return string
	 */
	public static function sanitize_css_dimension( $value, $fallback ) {
		$value = trim( sanitize_text_field( (string) $value ) );
		// Allow a positive number followed by a recognised CSS length unit.
		if ( preg_match( '/^\d+(\.\d+)?(px|%|em|rem|vh|vw|svh|dvh|lvh)$/', $value ) ) {
			return $value;
		}
		// Also allow bare "0" (no unit required for zero).
		if ( '0' === $value ) {
			return $value;
		}
		return $fallback;
	}

	/**
	 * Intro text of the toolbar settings section.
	 */
	public function section_toolbar() {
		echo '<p class="description">' . esc_html__( 'Enable or disable specific buttons across all embedded PDF viewers. Individual embeds can also customize controls via the "hide" attribute.', 'flipset' ) . '</p>';
	}

	/**
	 * Settings field: default theme.
	 */
	public function field_default_theme() {
		Flipset_Admin_Settings_Controls::render_control( 'default_theme' );
	}

	/**
	 * Settings field: show branding.
	 */
	public function field_show_branding() {
		Flipset_Admin_Settings_Controls::render_control( 'show_branding' );
	}

	/**
	 * Settings field: lazy loading.
	 */
	public function field_lazy_loading() {
		Flipset_Admin_Settings_Controls::render_control( 'lazy_loading' );
	}

	/**
	 * Settings field: poster mode.
	 */
	public function field_poster_mode() {
		Flipset_Admin_Settings_Controls::render_control( 'poster_mode' );
	}

	/**
	 * Settings field: allow search.
	 */
	public function field_allow_search() {
		Flipset_Admin_Settings_Controls::render_control( 'allow_search' );
	}

	/**
	 * Settings field: allow theme switching.
	 */
	public function field_allow_theme() {
		Flipset_Admin_Settings_Controls::render_control( 'allow_theme' );
	}

	/**
	 * Settings field: allow share.
	 */
	public function field_allow_share() {
		Flipset_Admin_Settings_Controls::render_control( 'allow_share' );
	}

	/**
	 * Settings field: allow keyboard shortcuts.
	 */
	public function field_allow_shortcuts() {
		Flipset_Admin_Settings_Controls::render_control( 'allow_shortcuts' );
	}

	/**
	 * Settings field: allow fullscreen.
	 */
	public function field_allow_fullscreen() {
		Flipset_Admin_Settings_Controls::render_control( 'allow_fullscreen' );
	}

	/**
	 * Settings field: allow presentation mode.
	 */
	public function field_allow_presentation() {
		Flipset_Admin_Settings_Controls::render_control( 'allow_presentation' );
	}

	/**
	 * Settings field: default width.
	 */
	public function field_default_width() {
		Flipset_Admin_Settings_Controls::render_control( 'default_width' );
	}

	/**
	 * Settings field: default height.
	 */
	public function field_default_height() {
		Flipset_Admin_Settings_Controls::render_control( 'default_height' );
	}

	/**
	 * Settings field: allow download.
	 */
	public function field_allow_download() {
		Flipset_Admin_Settings_Controls::render_control( 'allow_download' );
	}

	/**
	 * Settings field: allow print.
	 */
	public function field_allow_print() {
		Flipset_Admin_Settings_Controls::render_control( 'allow_print' );
	}

	/**
	 * Settings field: index PDF text for search.
	 */
	public function field_index_pdf_text() {
		Flipset_Admin_Settings_Controls::render_control( 'index_pdf_text' );
	}

	/**
	 * Settings field: social preview.
	 */
	public function field_social_preview() {
		Flipset_Admin_Settings_Controls::render_control( 'social_preview' );
	}

	/**
	 * Settings field: PDF accessibility check.
	 */
	public function field_check_pdf_a11y() {
		Flipset_Admin_Settings_Controls::render_control( 'check_pdf_a11y' );
	}

	/**
	 * Settings field: auto-embed PDF URLs.
	 */
	public function field_autoembed_url() {
		Flipset_Admin_Settings_Controls::render_control( 'autoembed_url' );
	}

	/**
	 * Settings field: embed PDFs on attachment pages.
	 */
	public function field_embed_attachment_pages() {
		Flipset_Admin_Settings_Controls::render_control( 'embed_attachment_pages' );
	}

	/**
	 * Intro text of the search and sharing settings section.
	 */
	public function section_discover() {
		echo '<p class="description">' . esc_html__( 'Make embedded PDFs findable in WordPress search and nicer when a page is shared.', 'flipset' ) . '</p>';
	}

	/**
	 * Default values of every on/off setting. Shared by the sanitize
	 * callback and the Settings screen's "Reset to defaults".
	 *
	 * @return array<string,bool>
	 */
	private static function flag_defaults() {
		return array(
			'lazy_loading'           => false,
			'poster_mode'            => false,
			'pdf_link_lightbox'      => false,
			'show_branding'          => false,
			'allow_download'         => true,
			'allow_print'            => true,
			'allow_search'           => true,
			'allow_theme'            => true,
			'allow_share'            => true,
			'allow_shortcuts'        => true,
			'allow_fullscreen'       => true,
			'allow_presentation'     => true,
			'index_pdf_text'         => true,
			'social_preview'         => true,
			'check_pdf_a11y'         => true,
			'autoembed_url'          => true,
			'embed_attachment_pages' => true,
			'setup_copied_shortcode' => false,
		);
	}

	/**
	 * Every field the Settings form posts, with its default value.
	 *
	 * @return array<string,mixed>
	 */
	public static function settings_defaults() {
		$flags = self::flag_defaults();
		unset( $flags['setup_copied_shortcode'] );
		return array_merge(
			array(
				'default_width'     => '100%',
				'default_height'    => '600px',
				'default_theme'     => 'light',
				'accent_color'      => '',
				'toolbar_style'     => 'dark',
				'pdf_link_selector' => '',
				'pdf_link_domains'  => '',
			),
			$flags
		);
	}
}
