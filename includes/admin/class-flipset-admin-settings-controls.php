<?php
/**
 * Flipset_Admin_Settings_Controls
 *
 * Settings screen controls: the schema of every setting and the switches, fields and tiles drawn from it.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings screen controls: the schema of every setting and the switches, fields and tiles drawn from it.
 */
class Flipset_Admin_Settings_Controls {

	/**
	 * Presentation data for the Settings screen: control type, label, help
	 * text, per-embed override hint and toolbar icon for each field. Labels
	 * match the add_settings_field() titles.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function settings_schema() {
		return array(
			'default_width'          => array(
				'type'    => 'dimension',
				'label'   => __( 'Default width', 'flipset' ),
				'help'    => __( 'Width of every viewer. Use a number with a unit, for example 100% or 800px.', 'flipset' ),
				'presets' => array( '100%', '800px', '960px' ),
			),
			'default_height'         => array(
				'type'    => 'dimension',
				'label'   => __( 'Default height', 'flipset' ),
				'help'    => __( 'Height of the reading area, for example 600px or 80vh.', 'flipset' ),
				'presets' => array( '420px', '600px', '80vh' ),
			),
			'default_theme'          => array(
				'type'  => 'theme',
				'label' => __( 'Default theme', 'flipset' ),
				'help'  => __( 'Default reader color scheme for visitors. Auto follows their light or dark preference.', 'flipset' ),
			),
			'accent_color'           => array(
				'type'    => 'color',
				'label'   => __( 'Accent colour', 'flipset' ),
				'help'    => __( 'Colour of buttons, the progress bar, the page slider and focus outlines. Leave it empty for the default blue.', 'flipset' ),
				'presets' => array( '#2271b1', '#0a7d5c', '#b32d2e', '#6d28d9' ),
			),
			'toolbar_style'          => array(
				'type'    => 'choice',
				'label'   => __( 'Toolbar style', 'flipset' ),
				'help'    => __( 'Look of the toolbar and its panels.', 'flipset' ),
				'hint'    => 'toolbar="glass"',
				'choices' => array(
					'dark'  => __( 'Dark', 'flipset' ),
					'light' => __( 'Light', 'flipset' ),
					'glass' => __( 'Glass', 'flipset' ),
				),
			),
			'lazy_loading'           => array(
				'type'  => 'switch',
				'label' => __( 'Load PDFs as visitors scroll', 'flipset' ),
				'help'  => __( 'A PDF loads only when the visitor scrolls to it, so the page opens faster.', 'flipset' ),
			),
			'poster_mode'            => array(
				'type'  => 'switch',
				'label' => __( 'Show a cover first', 'flipset' ),
				'help'  => __( 'Shows the cover with an Open button. The PDF loads only when a visitor clicks, so the page stays light.', 'flipset' ),
				'hint'  => 'poster="true"',
			),
			'pdf_link_lightbox'      => array(
				'type'  => 'switch',
				'label' => __( 'Open PDF links in a pop-up', 'flipset' ),
				'help'  => __( 'Links to PDFs that are already in your pages open the PDF in a pop-up on the same page. Nothing changes until a rule below matches, or a link has the class flipset-pdf-link.', 'flipset' ),
			),
			'pdf_link_selector'      => array(
				'type'        => 'text',
				'label'       => __( 'Only links inside this part of the page (advanced)', 'flipset' ),
				'help'        => __( 'Leave empty unless you know CSS. For example .entry-content a. A link must also point at a .pdf file.', 'flipset' ),
				'placeholder' => '.entry-content a',
			),
			'pdf_link_domains'       => array(
				'type'        => 'text',
				'label'       => __( 'Links to these domains', 'flipset' ),
				'help'        => __( 'Separate with commas, for example files.example.com. Subdomains are included. A PDF on another website only opens if that website allows it.', 'flipset' ),
				'placeholder' => 'files.example.com, example.org',
			),
			'allow_download'         => array(
				'type'  => 'switch',
				'label' => __( 'Download button', 'flipset' ),
				'help'  => __( 'Show the download button on the viewer toolbar.', 'flipset' ),
				'hint'  => 'download="false"',
			),
			'allow_print'            => array(
				'type'  => 'switch',
				'label' => __( 'Print button', 'flipset' ),
				'help'  => __( 'Show the print button on the viewer toolbar.', 'flipset' ),
				'hint'  => 'print="false"',
			),
			'show_branding'          => array(
				'type'  => 'switch',
				'label' => __( 'Credit link', 'flipset' ),
				'help'  => __( 'Show a small “Powered by Flipset” link under each viewer. Off by default. Turn it on to support the plugin.', 'flipset' ),
			),
			'allow_search'           => array(
				'type'  => 'switch',
				'label' => __( 'Search in document', 'flipset' ),
				'help'  => __( 'Show the search/find input on the toolbar.', 'flipset' ),
				'hint'  => 'hide="search"',
				'icon'  => 'search',
			),
			'allow_theme'            => array(
				'type'  => 'switch',
				'label' => __( 'Theme switcher', 'flipset' ),
				'help'  => __( 'Show the Dark / Light / Sepia theme toggle button.', 'flipset' ),
				'hint'  => 'hide="theme"',
				'icon'  => 'theme',
			),
			'allow_share'            => array(
				'type'  => 'switch',
				'label' => __( 'Share button', 'flipset' ),
				'help'  => __( 'Show the share and copy page link button.', 'flipset' ),
				'hint'  => 'hide="share"',
				'icon'  => 'share',
			),
			'allow_shortcuts'        => array(
				'type'  => 'switch',
				'label' => __( 'Keyboard shortcuts guide', 'flipset' ),
				'help'  => __( 'Show the keyboard shortcuts guide button (?) and enable keyboard navigation.', 'flipset' ),
				'hint'  => 'hide="shortcuts"',
				'icon'  => 'shortcuts',
			),
			'allow_fullscreen'       => array(
				'type'  => 'switch',
				'label' => __( 'Full screen button', 'flipset' ),
				'help'  => __( 'Show the full screen toggle button.', 'flipset' ),
				'hint'  => 'hide="fullscreen"',
				'icon'  => 'fs',
			),
			'allow_presentation'     => array(
				'type'  => 'switch',
				'label' => __( 'Presentation button', 'flipset' ),
				'help'  => __( 'Show the distraction-free presentation mode button.', 'flipset' ),
				'hint'  => 'hide="presentation"',
				'icon'  => 'present',
			),
			'index_pdf_text'         => array(
				'type'  => 'switch',
				'label' => __( 'Make PDF text searchable', 'flipset' ),
				'help'  => __( 'Lets the search on your site find words inside your PDFs, and powers the gallery search. Open My PDFs once so Flipset can read each PDF.', 'flipset' ),
			),
			'check_pdf_a11y'         => array(
				'type'  => 'switch',
				'label' => __( 'Check PDFs for screen readers', 'flipset' ),
				'help'  => __( 'In My PDFs, mark a PDF "Can improve" when blind visitors may find it hard to follow.', 'flipset' ),
			),
			'social_preview'         => array(
				'type'  => 'switch',
				'label' => __( 'Social preview', 'flipset' ),
				'help'  => __( 'When someone shares a page that shows a Flipset PDF, use the first page of the PDF as the picture, unless an SEO plugin already set one.', 'flipset' ),
			),
			'autoembed_url'          => array(
				'type'  => 'switch',
				'label' => __( 'Show pasted PDF links as a viewer', 'flipset' ),
				'help'  => __( 'A link to a PDF, pasted on a line of its own in a post or page, turns into a Flipset viewer.', 'flipset' ),
			),
			'embed_attachment_pages' => array(
				'type'  => 'switch',
				'label' => __( 'PDF attachment pages', 'flipset' ),
				'help'  => __( 'Show the Flipset viewer on the page WordPress makes for each PDF.', 'flipset' ),
			),
		);
	}

	/**
	 * Current value of a setting (stored value, or its default).
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function setting_value( $key ) {
		$settings = get_option( Flipset_Admin::OPTION_NAME, array() );
		$defaults = Flipset_Admin_Settings::settings_defaults();
		if ( is_array( $settings ) && array_key_exists( $key, $settings ) ) {
			return $settings[ $key ];
		}
		return $defaults[ $key ] ?? '';
	}

	/**
	 * One on/off switch. The real checkbox stays in the accessibility tree
	 * (role="switch"); only its look is replaced.
	 *
	 * @param string $key         Setting key.
	 * @param string $labelled_by Element id that names the switch.
	 * @param string $described   Element id of the help text.
	 */
	public static function render_switch( $key, $labelled_by = '', $described = '' ) {
		printf(
			'<span class="fa-switch"><input type="checkbox" role="switch" id="flipset-%1$s" name="%2$s[%3$s]" value="1"%4$s%5$s%6$s /><span class="fa-switch__track" aria-hidden="true"><span class="fa-switch__knob"></span></span></span>',
			esc_attr( str_replace( '_', '-', $key ) ),
			esc_attr( Flipset_Admin::OPTION_NAME ),
			esc_attr( $key ),
			checked( ! empty( self::setting_value( $key ) ), true, false ),
			'' !== $labelled_by ? ' aria-labelledby="' . esc_attr( $labelled_by ) . '"' : '',
			'' !== $described ? ' aria-describedby="' . esc_attr( $described ) . '"' : ''
		);
	}

	/**
	 * Control markup for one field, shared by the registered field callbacks
	 * and the Settings screen renderer.
	 *
	 * @param string $key       Setting key.
	 * @param string $described Element id of the help text.
	 */
	public static function render_control( $key, $described = '' ) {
		$schema = self::settings_schema();
		if ( ! isset( $schema[ $key ] ) ) {
			return;
		}
		$field = $schema[ $key ];
		$value = self::setting_value( $key );
		$id    = 'flipset-' . str_replace( '_', '-', $key );

		if ( 'color' === $field['type'] ) {
			?>
			<div class="fa-dimension fa-color-field">
				<span class="fa-color-row">
					<input type="color" class="fa-color" data-fa-color="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ? (string) $value : '#2271b1' ); ?>" aria-label="<?php esc_attr_e( 'Pick a colour', 'flipset' ); ?>" />
					<input type="text" class="fa-input" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( Flipset_Admin::OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" placeholder="#2271b1" maxlength="7" autocomplete="off" spellcheck="false" aria-describedby="<?php echo esc_attr( $described ); ?>" />
				</span>
				<div class="fa-presets" role="group" aria-label="<?php esc_attr_e( 'Quick values', 'flipset' ); ?>">
					<?php foreach ( $field['presets'] as $preset ) : ?>
						<button type="button" class="fa-chip fa-chip--light" data-fa-preset="<?php echo esc_attr( $preset ); ?>" data-target="<?php echo esc_attr( $id ); ?>"><span class="fa-color-dot" style="background:<?php echo esc_attr( $preset ); ?>" aria-hidden="true"></span><?php echo esc_html( $preset ); ?></button>
					<?php endforeach; ?>
					<button type="button" class="fa-chip fa-chip--light" data-fa-preset="" data-target="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Default', 'flipset' ); ?></button>
				</div>
			</div>
			<?php
			return;
		}

		if ( 'choice' === $field['type'] ) {
			?>
			<div class="flipset-theme-pills fa-theme-pills" role="radiogroup" aria-labelledby="<?php echo esc_attr( $id . '-label' ); ?>" aria-describedby="<?php echo esc_attr( $described ); ?>">
				<?php foreach ( $field['choices'] as $slug => $name ) : ?>
					<label class="flipset-theme-pill flipset-theme-pill-<?php echo esc_attr( $slug ); ?>">
						<input type="radio" name="<?php echo esc_attr( Flipset_Admin::OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $slug ); ?>" <?php checked( Flipset_Viewer::toolbar_style( $value ), $slug ); ?> />
						<span class="flipset-pill-box">
							<span class="fa-swatch fa-swatch--<?php echo esc_attr( $slug ); ?>" aria-hidden="true"><i></i><i></i><i></i></span>
							<span class="flipset-pill-label"><?php echo esc_html( $name ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
			<?php
			return;
		}

		if ( 'text' === $field['type'] ) {
			printf(
				'<input type="text" class="fa-input" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s" autocomplete="off" spellcheck="false"%5$s />',
				esc_attr( $id ),
				esc_attr( Flipset_Admin::OPTION_NAME . '[' . $key . ']' ),
				esc_attr( (string) $value ),
				esc_attr( (string) ( $field['placeholder'] ?? '' ) ),
				'' !== $described ? ' aria-describedby="' . esc_attr( $described ) . '"' : ''
			);
			return;
		}

		if ( 'dimension' === $field['type'] ) {
			?>
			<div class="fa-dimension">
				<input type="text" class="fa-input" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( Flipset_Admin::OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" inputmode="decimal" autocomplete="off" spellcheck="false" data-fa-dimension aria-describedby="<?php echo esc_attr( trim( $described . ' ' . $id . '-error' ) ); ?>" />
				<div class="fa-presets" role="group" aria-label="<?php esc_attr_e( 'Quick values', 'flipset' ); ?>">
					<?php foreach ( $field['presets'] as $preset ) : ?>
						<button type="button" class="fa-chip fa-chip--light" data-fa-preset="<?php echo esc_attr( $preset ); ?>" data-target="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $preset ); ?></button>
					<?php endforeach; ?>
				</div>
				<p class="fa-field__error" id="<?php echo esc_attr( $id . '-error' ); ?>" role="alert" hidden><?php esc_html_e( 'Use a number with a unit, e.g. 600px', 'flipset' ); ?></p>
			</div>
			<?php
			return;
		}

		if ( 'theme' === $field['type'] ) {
			$themes = array(
				'light'    => array( __( 'Light', 'flipset' ), '☀️' ),
				'dark'     => array( __( 'Dark Mode', 'flipset' ), '🌙' ),
				'sepia'    => array( __( 'Sepia (Warm)', 'flipset' ), '☕' ),
				'contrast' => array( __( 'High contrast', 'flipset' ), '◐' ),
				'auto'     => array( __( 'Auto', 'flipset' ), '🌓' ),
			);
			?>
			<div class="flipset-theme-pills fa-theme-pills" role="radiogroup" aria-labelledby="<?php echo esc_attr( $id . '-label' ); ?>"<?php echo '' !== $described ? ' aria-describedby="' . esc_attr( $described ) . '"' : ''; ?>>
				<?php foreach ( $themes as $slug => $theme ) : ?>
					<label class="flipset-theme-pill flipset-theme-pill-<?php echo esc_attr( $slug ); ?>">
						<input type="radio" name="<?php echo esc_attr( Flipset_Admin::OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $value, $slug ); ?> />
						<span class="flipset-pill-box">
							<span class="fa-swatch fa-swatch--<?php echo esc_attr( $slug ); ?>" aria-hidden="true"><i></i><i></i><i></i></span>
							<span class="flipset-pill-icon" aria-hidden="true"><?php echo esc_html( $theme[1] ); ?></span>
							<span class="flipset-pill-label"><?php echo esc_html( $theme[0] ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
			<?php
			return;
		}

		self::render_switch( $key, $id . '-label', $described );
	}

	/**
	 * Inline code chip for an attribute override.
	 *
	 * @param string $code Attribute text such as hide="search".
	 */
	private static function render_hint( $code ) {
		printf(
			'<code class="fa-code">%s</code>',
			esc_html( $code )
		);
	}

	/**
	 * A standard label + help + control row.
	 *
	 * @param string $key    Setting key.
	 * @param string $status Optional HTML for a status line (already escaped).
	 */
	public static function render_field_row( $key, $status = '' ) {
		$schema = self::settings_schema();
		if ( ! isset( $schema[ $key ] ) ) {
			return;
		}
		$field   = $schema[ $key ];
		$id      = 'flipset-' . str_replace( '_', '-', $key );
		$is_flag = 'switch' === $field['type'];
		$tag     = $is_flag ? 'label' : 'div';
		?>
		<div class="fa-field fa-field--<?php echo esc_attr( $field['type'] ); ?>">
			<<?php echo esc_html( $tag ); ?> class="fa-field__text"<?php echo $is_flag ? ' for="' . esc_attr( $id ) . '"' : ''; ?>>
				<<?php echo $is_flag ? 'span' : 'label'; ?> class="fa-field__label" id="<?php echo esc_attr( $id . '-label' ); ?>"<?php echo $is_flag ? '' : ' for="' . esc_attr( $id ) . '"'; ?>><?php echo esc_html( $field['label'] ); ?></<?php echo $is_flag ? 'span' : 'label'; ?>>
				<span class="fa-field__help" id="<?php echo esc_attr( $id . '-help' ); ?>">
					<?php echo esc_html( $field['help'] ); ?>
					<?php if ( ! empty( $field['hint'] ) ) : ?>
						<span class="fa-field__hint"><?php esc_html_e( 'Shortcode option for a single embed:', 'flipset' ); ?> <?php self::render_hint( $field['hint'] ); ?></span>
					<?php endif; ?>
				</span>
				<?php
				if ( '' !== $status ) {
					echo wp_kses(
						$status,
						array(
							'span' => array( 'class' => true ),
							'a'    => array(
								'class' => true,
								'href'  => true,
							),
						)
					);
				}
				?>
			</<?php echo esc_html( $tag ); ?>>
			<div class="fa-field__control">
				<?php self::render_control( $key, $id . '-help' ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * A toolbar toggle tile: icon, label, help, override hint and switch.
	 *
	 * @param string $key Setting key.
	 */
	public static function render_toolbar_tile( $key ) {
		$schema = self::settings_schema();
		if ( ! isset( $schema[ $key ] ) ) {
			return;
		}
		$field = $schema[ $key ];
		$id    = 'flipset-' . str_replace( '_', '-', $key );
		$on    = ! empty( self::setting_value( $key ) );
		?>
		<label class="fa-toggle-tile<?php echo $on ? ' is-on' : ''; ?>" for="<?php echo esc_attr( $id ); ?>">
			<span class="fa-toggle-tile__icon" aria-hidden="true">
				<?php echo wp_kses( Flipset::instance()->viewer->get_toolbar_icon( $field['icon'] ), Flipset_Viewer::svg_allowed_html() ); ?>
			</span>
			<span class="fa-toggle-tile__text">
				<span class="fa-field__label" id="<?php echo esc_attr( $id . '-label' ); ?>"><?php echo esc_html( $field['label'] ); ?></span>
				<span class="fa-field__help" id="<?php echo esc_attr( $id . '-help' ); ?>"><?php echo esc_html( $field['help'] ); ?></span>
				<span class="fa-field__hint"><?php self::render_hint( $field['hint'] ); ?></span>
			</span>
			<?php self::render_switch( $key, $id . '-label', $id . '-help' ); ?>
		</label>
		<?php
	}
}
