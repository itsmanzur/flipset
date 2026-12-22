<?php
/**
 * Flipset_Admin_Guide_Reference
 *
 * Reference sections of the User guide tab: every [flipset] and [flipset_library] attribute, with ready-made presets.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reference sections of the User guide tab: every [flipset] and [flipset_library] attribute, with ready-made presets.
 */
class Flipset_Admin_Guide_Reference {

	/**
	 * Print the [flipset] shortcode reference and the preset shelf.
	 */
	public static function render_shortcodes() {
		?>
			<!-- 2. [flipset] Shortcode Cheatsheet -->
			<section id="guide-shortcodes" class="flipset-guide-section">
				<div class="flipset-guide-section-head">
					<div class="flipset-guide-sec-icon-wrap">
						<span class="dashicons dashicons-editor-code flipset-guide-icon-sec" aria-hidden="true"></span>
					</div>
					<div>
						<h3><?php esc_html_e( '2. [flipset] Shortcode Parameters & Attributes', 'flipset' ); ?></h3>
						<p class="flipset-guide-subtitle"><?php esc_html_e( 'Customize every aspect of your PDF viewer with these parameters:', 'flipset' ); ?></p>
					</div>
				</div>

				<div class="flipset-api-table-card">
					<table class="flipset-api-table">
						<thead>
							<tr>
								<th scope="col" style="width: 15%;"><?php esc_html_e( 'Attribute', 'flipset' ); ?></th>
								<th scope="col" style="width: 18%;"><?php esc_html_e( 'Type & Default', 'flipset' ); ?></th>
								<th scope="col" style="width: 42%;"><?php esc_html_e( 'Description & Options', 'flipset' ); ?></th>
								<th scope="col" style="width: 25%;"><?php esc_html_e( 'Example', 'flipset' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<tr style="background: rgba(79, 70, 229, 0.04);">
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code" style="color: #4f46e5; border-color: #c7d2fe;">id</code>
										<span class="flipset-pill-req" style="background: #e0e7ff; color: #3730a3; border-color: #c7d2fe;"><?php esc_html_e( 'Recommended', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Integer</span>
									<span class="flipset-default-pill"><?php esc_html_e( 'Saved Embed ID', 'flipset' ); ?></span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><strong><?php esc_html_e( 'Clean Saved Embed Shortcode:', 'flipset' ); ?></strong> <?php esc_html_e( 'Encapsulates all PDF settings, dimensions, themes, 3D flipbook mode, and toolbar options made on the Embed a PDF screen into a clean, short code.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='[flipset id="1"]'>
										<code>[flipset id="1"]</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">file</code>
										<span class="flipset-pill-req"><?php esc_html_e( 'Required unless id is set', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">URL string</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Direct http or https URL to your PDF (local Media Library or CORS-enabled remote host). Other address types such as javascript: or data: are refused.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='file="https://example.com/doc.pdf"'>
										<code>file="https://example.com/doc.pdf"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">view</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Enum</span>
									<span class="flipset-default-pill">default: "page"</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><strong><?php esc_html_e( 'Reading Layout Mode:', 'flipset' ); ?></strong></p>
									<ul class="flipset-option-list">
										<li><code class="flipset-val-code">flip</code> &mdash; <?php esc_html_e( '3D realistic FlipBook with Web Audio page turn sound.', 'flipset' ); ?></li>
										<li><code class="flipset-val-code">scroll</code> &mdash; <?php esc_html_e( 'Continuous vertical scrolling feed.', 'flipset' ); ?></li>
										<li><code class="flipset-val-code">spread</code> &mdash; <?php esc_html_e( 'Two-page magazine book spread.', 'flipset' ); ?></li>
										<li><code class="flipset-val-code">page</code> &mdash; <?php esc_html_e( 'Standard single page reader.', 'flipset' ); ?></li>
									</ul>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='view="flip"'>
										<code>view="flip"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">width</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">CSS Unit</span>
									<span class="flipset-default-pill">default: "100%"</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Viewer container width. Supports percentage (%), pixels (px), or viewport width (vw).', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='width="850px"'>
										<code>width="850px"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">height</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">CSS Unit</span>
									<span class="flipset-default-pill">default: "420px"</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Viewer container height. Supports pixels (px), viewport height (vh), or em/rem.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='height="650px"'>
										<code>height="650px"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">page</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Integer</span>
									<span class="flipset-default-pill">default: 1</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Initial starting page number when the document opens.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='page="5"'>
										<code>page="5"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">download</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: true</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Show or hide the direct PDF download button in the toolbar.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='download="false"'>
										<code>download="false"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">print</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: true</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Show or hide the print button in the toolbar.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='print="false"'>
										<code>print="false"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">search</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: true</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Enable or disable the in-document text search (Find) toolbar tool.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='search="false"'>
										<code>search="false"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">title</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">String</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Optional caption heading displayed directly above the viewer frame.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='title="Annual Report 2026"'>
										<code>title="Annual Report 2026"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">hide</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">CSV List</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Hide specific toolbar buttons (comma-separated):', 'flipset' ); ?></p>
									<p class="flipset-csv-pills">
										<span>nav</span> <span>zoom</span> <span>fit</span> <span>rotate</span> <span>view</span> <span>pan</span> <span>download</span> <span>print</span> <span>search</span> <span>theme</span> <span>share</span> <span>fullscreen</span>
									</p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='hide="download,print,share"'>
										<code>hide="download,print,share"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
							<tr>
								<td>
									<div class="flipset-attr-cell">
										<code class="flipset-param-code">poster</code>
										<span class="flipset-pill-opt"><?php esc_html_e( 'Optional', 'flipset' ); ?></span>
									</div>
								</td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
								</td>
								<td>
									<p class="flipset-tbl-desc"><?php esc_html_e( 'Show the cover and an Open button instead of the viewer. The viewer scripts and the PDF load only when a visitor clicks. Leave it out to use the Settings default.', 'flipset' ); ?></p>
								</td>
								<td>
									<div class="flipset-code-chip-copy" data-flipset-copy='poster="true"'>
										<code>poster="true"</code>
										<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									</div>
								</td>
							</tr>
						</tbody>
					</table>
				</div>

				<!-- Ready-to-Use Shortcode Presets -->
				<div class="flipset-presets-shelf">
					<div class="flipset-presets-head">
						<span class="dashicons dashicons-superhero flipset-presets-icon" aria-hidden="true"></span>
						<div>
							<h4><?php esc_html_e( 'Ready-to-Use Copy Presets', 'flipset' ); ?></h4>
							<p><?php esc_html_e( 'Click the copy button on any preset to copy the full shortcode:', 'flipset' ); ?></p>
						</div>
					</div>
					<div class="flipset-presets-grid">
						<div class="flipset-preset-card">
							<div class="flipset-preset-card-top">
								<span class="flipset-preset-tag is-purple"><?php esc_html_e( '3D FlipBook Mode', 'flipset' ); ?></span>
								<span class="flipset-preset-hint"><?php esc_html_e( 'Realistic Sound & Perspective', 'flipset' ); ?></span>
							</div>
							<div class="flipset-preset-code-row">
								<code>[flipset file="https://site.com/catalog.pdf" view="flip" height="600px"]</code>
								<button type="button" class="flipset-copy-preset-btn" data-flipset-copy='[flipset file="https://site.com/catalog.pdf" view="flip" height="600px"]'>
									<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									<span><?php esc_html_e( 'Copy', 'flipset' ); ?></span>
								</button>
							</div>
						</div>

						<div class="flipset-preset-card">
							<div class="flipset-preset-card-top">
								<span class="flipset-preset-tag is-blue"><?php esc_html_e( 'Vertical Continuous Scroll', 'flipset' ); ?></span>
								<span class="flipset-preset-hint"><?php esc_html_e( 'Ideal for Long Reports & Ebooks', 'flipset' ); ?></span>
							</div>
							<div class="flipset-preset-code-row">
								<code>[flipset file="https://site.com/ebook.pdf" view="scroll" height="700px"]</code>
								<button type="button" class="flipset-copy-preset-btn" data-flipset-copy='[flipset file="https://site.com/ebook.pdf" view="scroll" height="700px"]'>
									<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									<span><?php esc_html_e( 'Copy', 'flipset' ); ?></span>
								</button>
							</div>
						</div>

						<div class="flipset-preset-card">
							<div class="flipset-preset-card-top">
								<span class="flipset-preset-tag is-slate"><?php esc_html_e( 'Read-Only Presentation', 'flipset' ); ?></span>
								<span class="flipset-preset-hint"><?php esc_html_e( 'No Direct Download or Printing', 'flipset' ); ?></span>
							</div>
							<div class="flipset-preset-code-row">
								<code>[flipset file="https://site.com/slides.pdf" download="false" print="false" view="spread"]</code>
								<button type="button" class="flipset-copy-preset-btn" data-flipset-copy='[flipset file="https://site.com/slides.pdf" download="false" print="false" view="spread"]'>
									<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									<span><?php esc_html_e( 'Copy', 'flipset' ); ?></span>
								</button>
							</div>
						</div>
					</div>
				</div>
			</section>
		<?php
	}

	/**
	 * Print the [flipset_library] gallery reference.
	 */
	public static function render_library() {
		?>
			<!-- 3. [flipset_library] Grid Gallery Reference -->
			<section id="guide-library" class="flipset-guide-section">
				<div class="flipset-guide-section-head">
					<div class="flipset-guide-sec-icon-wrap">
						<span class="dashicons dashicons-grid-view flipset-guide-icon-sec" aria-hidden="true"></span>
					</div>
					<div>
						<h3><?php esc_html_e( '3. [flipset_library] Document Gallery Shortcode', 'flipset' ); ?></h3>
						<p class="flipset-guide-subtitle"><?php esc_html_e( 'Display all your Media Library PDFs in a responsive, searchable grid gallery with lightbox reading modal:', 'flipset' ); ?></p>
					</div>
				</div>
				
				<div class="flipset-api-table-card">
					<table class="flipset-api-table">
						<thead>
							<tr>
								<th scope="col" style="width: 15%;"><?php esc_html_e( 'Attribute', 'flipset' ); ?></th>
								<th scope="col" style="width: 20%;"><?php esc_html_e( 'Values / Default', 'flipset' ); ?></th>
								<th scope="col" style="width: 65%;"><?php esc_html_e( 'Description & Behavior', 'flipset' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td><code class="flipset-param-code">columns</code></td>
								<td>
									<span class="flipset-type-pill">2 | 3 | 4</span>
									<span class="flipset-default-pill">default: 3</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Number of document grid columns on desktop viewports (automatically reflows on mobile).', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">per_page</code></td>
								<td>
									<span class="flipset-type-pill">Integer</span>
									<span class="flipset-default-pill">default: 12</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'How many PDF cards to display per page before showing pagination controls.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">orderby</code></td>
								<td>
									<span class="flipset-type-pill">date | title | modified</span>
									<span class="flipset-default-pill">default: "date"</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Sorting order for the gallery catalog items.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">search</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: true</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Show real-time instant search input box above the document gallery.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">order</code></td>
								<td>
									<span class="flipset-type-pill">DESC | ASC</span>
									<span class="flipset-default-pill">default: "DESC"</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Direction of the sort set by orderby: newest first (DESC) or oldest first (ASC).', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">sort_control</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: false</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Show a sort menu (Newest, Oldest, Title A to Z, Title Z to A) that re-sorts the gallery in place and keeps the current search.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">card</code></td>
								<td>
									<span class="flipset-type-pill">boxed | minimal | overlay</span>
									<span class="flipset-default-pill">default: "boxed"</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'How each card looks: boxed, cover with the text below it, or text over the cover.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">description</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: false</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Show each PDF\'s Description or Caption from the Media Library on its card.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">snippets</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: true</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'In search results, show the matching text from each PDF under its title.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">pagination</code></td>
								<td>
									<span class="flipset-type-pill">numbers | load_more</span>
									<span class="flipset-default-pill">default: "numbers"</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'How visitors reach more documents: page numbers, or a "Load more" button that adds them below.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">category</code></td>
								<td>
									<span class="flipset-type-pill">Slugs</span>
									<span class="flipset-default-pill">default: ""</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'List only PDFs in these PDF categories (and their subcategories). Separate several slugs with commas.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">tag</code></td>
								<td>
									<span class="flipset-type-pill">Slugs</span>
									<span class="flipset-default-pill">default: ""</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'List only PDFs with one of these PDF tags. Separate several slugs with commas.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">filter</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: false</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Show category buttons above the gallery so visitors can narrow it.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">layout</code></td>
								<td>
									<span class="flipset-type-pill">grid | list</span>
									<span class="flipset-default-pill">default: "grid"</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Show documents as a card grid or as a compact list.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">layout_toggle</code></td>
								<td>
									<span class="flipset-type-pill">Boolean</span>
									<span class="flipset-default-pill">default: false</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Let visitors switch between grid and list. Their choice is remembered in their own browser only.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">ids</code></td>
								<td>
									<span class="flipset-type-pill">IDs</span>
									<span class="flipset-default-pill">default: ""</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'List only these PDFs, by Media Library ID, for example ids="12,34". Hidden PDFs are listed when you name them here. Empty lists every PDF that is not hidden.', 'flipset' ); ?></p></td>
							</tr>
							<tr>
								<td><code class="flipset-param-code">exclude</code></td>
								<td>
									<span class="flipset-type-pill">IDs</span>
									<span class="flipset-default-pill">default: ""</span>
								</td>
								<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Leave these PDFs out, by Media Library ID, for example exclude="56". To hide a PDF from every gallery, use "Hide from gallery" under it in My PDFs.', 'flipset' ); ?></p></td>
							</tr>
								<tr>
									<td><code class="flipset-param-code">view</code></td>
									<td>
										<span class="flipset-type-pill">Enum</span>
										<span class="flipset-default-pill">default: ""</span>
									</td>
									<td><p class="flipset-tbl-desc"><?php esc_html_e( 'How a document opens: page (one page), spread (two pages), flip (3D flip book) or scroll. Empty follows your Flipset settings.', 'flipset' ); ?></p></td>
								</tr>
								<tr>
									<td><code class="flipset-param-code">theme</code></td>
									<td>
										<span class="flipset-type-pill">Enum</span>
										<span class="flipset-default-pill">default: ""</span>
									</td>
									<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Reader colors of an opened document: light, dark, sepia, contrast or auto. Empty follows your Flipset settings.', 'flipset' ); ?></p></td>
								</tr>
								<tr>
									<td><code class="flipset-param-code">height</code></td>
									<td>
										<span class="flipset-type-pill">Size</span>
										<span class="flipset-default-pill">default: ""</span>
									</td>
									<td><p class="flipset-tbl-desc"><?php esc_html_e( 'Height of an opened document, for example 650px or 85vh. Empty follows your Flipset settings.', 'flipset' ); ?></p></td>
								</tr>
						</tbody>
					</table>
				</div>

				<div class="flipset-preset-card flipset-preset-single">
					<div class="flipset-preset-card-top">
						<span class="flipset-preset-tag is-teal"><?php esc_html_e( 'Interactive Gallery Preset', 'flipset' ); ?></span>
						<span class="flipset-preset-hint"><?php esc_html_e( 'Searchable 4-column document directory', 'flipset' ); ?></span>
					</div>
					<div class="flipset-preset-code-row">
						<code>[flipset_library columns="4" per_page="16" orderby="title" search="true"]</code>
						<button type="button" class="flipset-copy-preset-btn" data-flipset-copy='[flipset_library columns="4" per_page="16" orderby="title" search="true"]'>
							<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Copy', 'flipset' ); ?></span>
						</button>
					</div>
				</div>
			</section>
		<?php
	}
}
