<?php
/**
 * Flipset_Admin_Builder_Form
 *
 * The settings column of the Embed a PDF screen: file, layout, look and features.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings column of the Embed a PDF screen: file, layout, look and features.
 */
class Flipset_Admin_Builder_Form {

	/**
	 * Print the builder's settings column. The builder screen works out the values.
	 *
	 * @param array $state Values from Flipset_Admin_Builder::render_builder_page(): the saved
	 *                     settings, the recent PDFs and each default_* field value.
	 */
	public static function render( $state ) {
		$settings       = $state['settings'];
		$default_hide   = $state['default_hide'];
		$default_theme  = $state['default_theme'];
		$default_view   = $state['default_view'];
		$recent_pdfs    = $state['recent_pdfs'];
		$default_pdf    = $state['default_pdf'];
		$editing_id     = $state['editing_id'];
		$default_width  = $state['default_width'];
		$default_title  = $state['default_title'];
		$default_tags   = $state['default_tags'];
		$default_resume = $state['default_resume'];
		$default_poster = $state['default_poster'];
		$default_page   = $state['default_page'];
		$default_name   = $state['default_name'];
		$default_lazy   = $state['default_lazy'];
		$default_height = $state['default_height'];
		$default_hash   = $state['default_hash'];
		?>
					<!-- Left Column: 3 Streamlined Tabs -->
					<div class="flipset-builder-controls">
						<div class="flipset-card flipset-builder-tabs-card">
							<!-- Left Tabs Navigation Bar (3 Compact Tabs) -->
							<div class="flipset-builder-tabs-header">
								<nav class="flipset-ctrl-tabs-nav" role="tablist">
									<button type="button" class="flipset-ctrl-tab is-active" data-tab="doc" role="tab" aria-selected="true">
										<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
										<span><?php esc_html_e( '1. Document & Style', 'flipset' ); ?></span>
									</button>
									<button type="button" class="flipset-ctrl-tab" data-tab="layout" role="tab" aria-selected="false">
										<span class="dashicons dashicons-layout" aria-hidden="true"></span>
										<span><?php esc_html_e( '2. Size & Layout', 'flipset' ); ?></span>
									</button>
									<button type="button" class="flipset-ctrl-tab" data-tab="controls" role="tab" aria-selected="false">
										<span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
										<span><?php esc_html_e( '3. Toolbar & Advanced', 'flipset' ); ?></span>
									</button>
								</nav>
							</div>

							<!-- Tab 1: Document & Style Pane -->
							<div class="flipset-ctrl-pane is-active" id="flipset-pane-doc" role="tabpanel">
								<div class="flipset-pane-body">
									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'Choose the PDF', 'flipset' ); ?></h3>
									</div>
									<div class="flipset-file-actions">
										<button type="button" class="button button-primary" id="flipset-builder-pick-pdf">
											<span class="dashicons dashicons-admin-media" aria-hidden="true"></span> <?php esc_html_e( 'Choose from Media Library', 'flipset' ); ?>
										</button>
										<button type="button" class="button" id="flipset-builder-upload-pdf">
											<span class="dashicons dashicons-upload" aria-hidden="true"></span> <?php esc_html_e( 'Upload New PDF', 'flipset' ); ?>
										</button>
									</div>

									<div class="flipset-form-row">
										<label for="flipset-builder-file" class="flipset-label"><?php esc_html_e( 'Or paste a PDF web address:', 'flipset' ); ?></label>
										<input type="url" id="flipset-builder-file" class="regular-text code" value="<?php echo esc_url( $default_pdf ); ?>" placeholder="https://example.com/document.pdf" />
									</div>

									<?php if ( ! empty( $recent_pdfs ) ) : ?>
									<div class="flipset-recent-picker">
										<span class="flipset-sublabel"><?php esc_html_e( 'Or select a recent PDF:', 'flipset' ); ?></span>
										<div class="flipset-recent-list">
											<?php foreach ( $recent_pdfs as $pdf_item ) : ?>
											<button type="button" class="flipset-recent-btn<?php echo ( $default_pdf === $pdf_item['url'] ) ? ' is-active' : ''; ?>" data-url="<?php echo esc_url( $pdf_item['url'] ); ?>" data-title="<?php echo esc_attr( $pdf_item['title'] ); ?>">
												<span class="dashicons dashicons-pdf" aria-hidden="true"></span>
												<span class="flipset-recent-title"><?php echo esc_html( $pdf_item['title'] ); ?></span>
											</button>
											<?php endforeach; ?>
										</div>
									</div>
									<?php endif; ?>

									<hr class="flipset-pane-divider" />

									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'Colors and title', 'flipset' ); ?></h3>
									</div>

									<div class="flipset-form-row">
										<label class="flipset-label"><?php esc_html_e( 'Reader colors:', 'flipset' ); ?></label>
										<div class="flipset-theme-pills">
											<label class="flipset-theme-pill flipset-theme-pill-light">
												<input type="radio" name="flipset_b_theme" value="light" <?php checked( $default_theme, 'light' ); ?> />
												<span class="flipset-pill-box">
													<span class="fa-swatch fa-swatch--light" aria-hidden="true"><i></i><i></i><i></i></span>
													<span class="flipset-pill-label"><?php esc_html_e( 'Light', 'flipset' ); ?></span>
												</span>
											</label>
											<label class="flipset-theme-pill flipset-theme-pill-dark">
												<input type="radio" name="flipset_b_theme" value="dark" <?php checked( $default_theme, 'dark' ); ?> />
												<span class="flipset-pill-box">
													<span class="fa-swatch fa-swatch--dark" aria-hidden="true"><i></i><i></i><i></i></span>
													<span class="flipset-pill-label"><?php esc_html_e( 'Dark Mode', 'flipset' ); ?></span>
												</span>
											</label>
											<label class="flipset-theme-pill flipset-theme-pill-sepia">
												<input type="radio" name="flipset_b_theme" value="sepia" <?php checked( $default_theme, 'sepia' ); ?> />
												<span class="flipset-pill-box">
													<span class="fa-swatch fa-swatch--sepia" aria-hidden="true"><i></i><i></i><i></i></span>
													<span class="flipset-pill-label"><?php esc_html_e( 'Sepia (Warm)', 'flipset' ); ?></span>
												</span>
											</label>
											<label class="flipset-theme-pill flipset-theme-pill-contrast">
												<input type="radio" name="flipset_b_theme" value="contrast" <?php checked( $default_theme, 'contrast' ); ?> />
												<span class="flipset-pill-box">
													<span class="fa-swatch fa-swatch--contrast" aria-hidden="true"><i></i><i></i><i></i></span>
													<span class="flipset-pill-label"><?php esc_html_e( 'High contrast', 'flipset' ); ?></span>
												</span>
											</label>
											<label class="flipset-theme-pill flipset-theme-pill-auto">
												<input type="radio" name="flipset_b_theme" value="auto" <?php checked( $default_theme, 'auto' ); ?> />
												<span class="flipset-pill-box">
													<span class="fa-swatch fa-swatch--auto" aria-hidden="true"><i></i><i></i><i></i></span>
													<span class="flipset-pill-label"><?php esc_html_e( 'Auto', 'flipset' ); ?></span>
												</span>
											</label>
										</div>
									</div>

									<div class="flipset-form-row">
										<label for="flipset-builder-title" class="flipset-label"><?php esc_html_e( 'Title shown above the PDF (optional):', 'flipset' ); ?></label>
										<input type="text" id="flipset-builder-title" class="regular-text" value="<?php echo esc_attr( $default_title ); ?>" placeholder="<?php esc_attr_e( 'e.g. Official Edition', 'flipset' ); ?>" />
									</div>

									<div class="flipset-form-row">
										<label for="flipset-builder-name" class="flipset-label"><?php esc_html_e( 'Name for this embed (optional):', 'flipset' ); ?></label>
										<input type="text" id="flipset-builder-name" class="regular-text" value="<?php echo esc_attr( $default_name ); ?>" placeholder="<?php esc_attr_e( 'e.g. Annual report 2026', 'flipset' ); ?>" />
										<input type="hidden" id="flipset-builder-id" value="<?php echo esc_attr( (string) $editing_id ); ?>" />
										<p class="description"><?php esc_html_e( 'Only you see this name. It fills in by itself when you pick a PDF, so you can find the embed later in My Saved Embeds.', 'flipset' ); ?></p>
									</div>

									<div class="flipset-form-row">
										<label for="flipset-builder-tags" class="flipset-label"><?php esc_html_e( 'Tags (optional):', 'flipset' ); ?></label>
										<input type="text" id="flipset-builder-tags" class="regular-text" value="<?php echo esc_attr( $default_tags ); ?>" placeholder="<?php esc_attr_e( 'e.g. reports, 2026', 'flipset' ); ?>" />
										<p class="description"><?php esc_html_e( 'Only you see tags. Separate them with commas, and use them to find embeds in My Saved Embeds.', 'flipset' ); ?></p>
									</div>
								</div>
								<div class="flipset-pane-footer">
									<span></span>
									<button type="button" class="button flipset-tab-step" data-step-to="layout">
										<?php esc_html_e( 'Next: Size & Layout →', 'flipset' ); ?>
									</button>
								</div>
							</div>

							<!-- Tab 2: Size & Layout Pane -->
							<div class="flipset-ctrl-pane" id="flipset-pane-layout" role="tabpanel" style="display: none;">
								<div class="flipset-pane-body">
									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'Size', 'flipset' ); ?></h3>
									</div>

									<div class="flipset-grid-2">
										<div class="flipset-form-row">
											<label for="flipset-builder-width" class="flipset-label"><?php esc_html_e( 'Width:', 'flipset' ); ?></label>
											<input type="text" id="flipset-builder-width" class="regular-text" value="<?php echo esc_attr( $default_width ); ?>" placeholder="100%" />
											<div class="flipset-quick-chips">
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-width" data-val="100%">100%</button>
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-width" data-val="800px">800px</button>
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-width" data-val="640px">640px</button>
											</div>
										</div>
										<div class="flipset-form-row">
											<label for="flipset-builder-height" class="flipset-label"><?php esc_html_e( 'Height:', 'flipset' ); ?></label>
											<input type="text" id="flipset-builder-height" class="regular-text" value="<?php echo esc_attr( $default_height ); ?>" placeholder="520px" />
											<div class="flipset-quick-chips">
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-height" data-val="520px">520px</button>
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-height" data-val="650px">650px</button>
												<button type="button" class="flipset-quick-chip" data-target="#flipset-builder-height" data-val="80vh">80vh</button>
											</div>
										</div>
									</div>

									<hr class="flipset-pane-divider" />

									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'First page and view', 'flipset' ); ?></h3>
									</div>

									<div class="flipset-grid-2">
										<div class="flipset-form-row">
											<label for="flipset-builder-page" class="flipset-label"><?php esc_html_e( 'Open on page:', 'flipset' ); ?></label>
											<input type="number" id="flipset-builder-page" class="small-text" min="1" value="<?php echo esc_attr( (string) $default_page ); ?>" />
										</div>
										<div class="flipset-form-row">
											<label class="flipset-label"><?php esc_html_e( 'How should it open?', 'flipset' ); ?></label>
											<div class="flipset-view-pills">
												<label class="flipset-view-pill">
													<input type="radio" name="flipset_b_view" value="page" <?php checked( $default_view, 'page' ); ?> />
													<span><?php esc_html_e( 'One page at a time', 'flipset' ); ?></span>
												</label>
												<label class="flipset-view-pill">
													<input type="radio" name="flipset_b_view" value="scroll" <?php checked( $default_view, 'scroll' ); ?> />
													<span><?php esc_html_e( 'Scroll down', 'flipset' ); ?></span>
												</label>
												<label class="flipset-view-pill">
													<input type="radio" name="flipset_b_view" value="spread" <?php checked( $default_view, 'spread' ); ?> />
													<span><?php esc_html_e( 'Two pages side by side', 'flipset' ); ?></span>
												</label>
												<label class="flipset-view-pill flipset-view-pill-flip">
													<input type="radio" name="flipset_b_view" value="flip" <?php checked( $default_view, 'flip' ); ?> />
													<span><span class="dashicons dashicons-book-alt" aria-hidden="true"></span> <?php esc_html_e( '3D flip book', 'flipset' ); ?></span>
												</label>
											</div>
										</div>
									</div>
								</div>
								<div class="flipset-pane-footer">
									<button type="button" class="button flipset-tab-step" data-step-to="doc">
										<?php esc_html_e( '← Back', 'flipset' ); ?>
									</button>
									<button type="button" class="button flipset-tab-step" data-step-to="controls">
										<?php esc_html_e( 'Next: Toolbar & Advanced →', 'flipset' ); ?>
									</button>
								</div>
							</div>

							<!-- Tab 3: Toolbar & Advanced Pane -->
							<div class="flipset-ctrl-pane" id="flipset-pane-controls" role="tabpanel" style="display: none;">
								<div class="flipset-pane-body">
									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'Buttons visitors see', 'flipset' ); ?></h3>
										<p class="description"><?php esc_html_e( 'Uncheck any button you want to hide from the viewer toolbar:', 'flipset' ); ?></p>
									</div>

									<div class="flipset-tool-switches-grid">
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="download" data-attr="download" data-global="<?php echo ( ! isset( $settings['allow_download'] ) || ! empty( $settings['allow_download'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'download', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-download" aria-hidden="true"></span> <?php esc_html_e( 'Download', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-bar"><?php esc_html_e( 'Toolbar', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="print" data-attr="print" data-global="<?php echo ( ! isset( $settings['allow_print'] ) || ! empty( $settings['allow_print'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'print', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-printer" aria-hidden="true"></span> <?php esc_html_e( 'Print', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="search" data-attr="search" data-global="<?php echo ( ! isset( $settings['allow_search'] ) || ! empty( $settings['allow_search'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'search', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-search" aria-hidden="true"></span> <?php esc_html_e( 'Text Search (Ctrl+F)', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-bar"><?php esc_html_e( 'Toolbar', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="theme" data-attr="theme_btn" data-global="<?php echo ( ! isset( $settings['allow_theme'] ) || ! empty( $settings['allow_theme'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'theme', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-art" aria-hidden="true"></span> <?php esc_html_e( 'Theme Switcher', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="share" data-attr="share" data-global="<?php echo ( ! isset( $settings['allow_share'] ) || ! empty( $settings['allow_share'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'share', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-share" aria-hidden="true"></span> <?php esc_html_e( 'Share & Page Link', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="shortcuts" data-attr="shortcuts" data-global="<?php echo ( ! isset( $settings['allow_shortcuts'] ) || ! empty( $settings['allow_shortcuts'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'shortcuts', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-editor-help" aria-hidden="true"></span> <?php esc_html_e( 'Keyboard shortcuts (?)', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="fullscreen" data-attr="fullscreen" data-global="<?php echo ( ! isset( $settings['allow_fullscreen'] ) || ! empty( $settings['allow_fullscreen'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'fullscreen', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-fullscreen-alt" aria-hidden="true"></span> <?php esc_html_e( 'Full Screen', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-bar"><?php esc_html_e( 'Toolbar', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="presentation" data-attr="presentation" data-global="<?php echo ( ! isset( $settings['allow_presentation'] ) || ! empty( $settings['allow_presentation'] ) ) ? '1' : '0'; ?>" <?php checked( ! in_array( 'presentation', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-slides" aria-hidden="true"></span> <?php esc_html_e( 'Presentation Mode', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="zoom" <?php checked( ! in_array( 'zoom', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-plus-alt" aria-hidden="true"></span> <?php esc_html_e( 'Zoom In / Out', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-bar"><?php esc_html_e( 'Toolbar', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="rotate" <?php checked( ! in_array( 'rotate', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span> <?php esc_html_e( 'Rotate Document', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="textview" <?php checked( ! in_array( 'textview', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-editor-alignleft" aria-hidden="true"></span> <?php esc_html_e( 'Text View', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
										<label class="flipset-tool-switch">
											<input type="checkbox" class="flipset-tool-toggle" data-tool="pan" <?php checked( ! in_array( 'pan', $default_hide, true ) ); ?> />
											<span class="flipset-switch-label"><span class="dashicons dashicons-move" aria-hidden="true"></span> <?php esc_html_e( 'Hand / Pan Tool', 'flipset' ); ?></span>
											<span class="flipset-loc-badge is-menu"><?php esc_html_e( '⋮ Menu', 'flipset' ); ?></span>
										</label>
									</div>

									<hr class="flipset-pane-divider" />

									<div class="flipset-section-subhead">
										<h3><?php esc_html_e( 'Speed and extras', 'flipset' ); ?></h3>
									</div>

									<div class="flipset-checkbox-group">
										<label class="flipset-check-label">
											<input type="checkbox" id="flipset-builder-lazy" <?php checked( $default_lazy ); ?> />
											<span><strong><?php esc_html_e( 'Load the PDF only when it is seen', 'flipset' ); ?></strong> — <?php esc_html_e( 'The page opens faster.', 'flipset' ); ?></span>
										</label>
										<label class="flipset-check-label">
											<input type="checkbox" id="flipset-builder-hash" <?php checked( $default_hash ); ?> />
											<span><strong><?php esc_html_e( 'Link to the page being read', 'flipset' ); ?></strong> — <?php esc_html_e( 'The web address changes as pages turn, so a visitor can bookmark or share one page.', 'flipset' ); ?></span>
										</label>
										<label class="flipset-check-label">
											<input type="checkbox" id="flipset-builder-resume" <?php checked( $default_resume ); ?> />
											<span><strong><?php esc_html_e( 'Remember where the visitor stopped', 'flipset' ); ?></strong> — <?php esc_html_e( 'The PDF opens on the page they were last reading.', 'flipset' ); ?></span>
										</label>
										<label class="flipset-check-label">
											<input type="checkbox" id="flipset-builder-poster" data-site="<?php echo empty( $settings['poster_mode'] ) ? '0' : '1'; ?>" <?php checked( $default_poster ); ?> />
											<span><strong><?php esc_html_e( 'Show a cover first', 'flipset' ); ?></strong> — <?php esc_html_e( 'Shows the cover with an Open button. The PDF loads only on click. This preview always shows the PDF.', 'flipset' ); ?></span>
										</label>
									</div>
								</div>
								<div class="flipset-pane-footer">
									<button type="button" class="button flipset-tab-step" data-step-to="layout">
										<?php esc_html_e( '← Back', 'flipset' ); ?>
									</button>
									<span></span>
								</div>
							</div>
						</div>
					</div>
		<?php
	}
}
