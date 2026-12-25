=== Flipset – PDF Viewer, PDF Embed, 3D Flipbook & Document Library ===
Contributors: itsmanzur
Tags: pdf, pdf viewer, pdf embed, flipbook, document library
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed PDFs with a fast PDF viewer, 3D flipbook and document library. Searchable PDF text, accessible, no CDN. Works with Gutenberg, Elementor, Divi.

== Description ==

Flipset embeds PDF documents in posts, pages and widgets with a PDF.js build that ships inside the plugin. Use a shortcode, a Gutenberg block, a page-builder widget, or paste a PDF link on its own line. There is no CDN and no API key: PDFs are drawn in the visitor's browser, from files on your own site.

https://youtu.be/RGBoQxO4mUM

👉 [Live demo](https://flipset.thereadscope.com) · [Documentation](https://flipset.thereadscope.com/flipset-docs/) · [Playground](https://flipset.thereadscope.com/#playground) · [Support](https://wordpress.org/support/plugin/flipset/) · [Roadmap](https://flipset.thereadscope.com/docs/roadmap.html)

**At a glance**

* **What it is:** a free WordPress PDF viewer, PDF embed plugin, 3D flipbook and PDF document library.
* **How to add a PDF:** shortcode `[flipset file="https://example.com/document.pdf"]`, the "Flipset Viewer" block, a page-builder widget, or a PDF link pasted on its own line.
* **View modes:** single page, continuous scroll, two-page spread, 3D flipbook (`view="page|scroll|spread|flip"`).
* **Image flipbooks:** turn pictures from the Media Library into the pages of a flipbook.
* **Page templates:** ten ready-made layouts for the block editor, such as a brochure, a menu and an annual report.
* **Video:** a Flipset Video block for YouTube, Vimeo and video files that loads the player only when a visitor presses Play.
* **Document library:** `[flipset_library]` – a grid or list of your Media Library PDFs with search, sort and pagination.
* **Works with:** Gutenberg, Elementor, Divi, Beaver Builder, WPML, Polylang, WP Rocket, W3 Total Cache, Autoptimize, LiteSpeed Cache, SiteGround Optimizer.
* **Privacy:** no CDN, no cookies, no tracking. PDF.js is bundled. Only the optional Flipset Video block contacts another site (YouTube or Vimeo); see "External services".
* **Security:** only `http` and `https` PDF addresses are accepted, PDF-embedded font code is not run, and there is a private way to report vulnerabilities.
* **SEO:** PDF text is searchable in WordPress search; Open Graph / Twitter cover image; Schema.org `DigitalDocument`; plain PDF link when JavaScript is off.
* **Accessibility:** a text view that shows the page as text in reading order, full keyboard control, screen reader page announcements, reduced-motion support, untagged-PDF check. Checked against WCAG 2.2 AA with axe-core on every change.
* **Requirements:** WordPress 6.0+, PHP 7.4+.

**Quick start**

1. Install and activate Flipset.
2. Embed one PDF: `[flipset file="https://example.com/document.pdf"]`
3. Open it as a 3D flipbook: `[flipset file="https://example.com/document.pdf" view="flip"]`
4. Show every PDF in your Media Library: `[flipset_library]`
5. Prefer clicks to code? Use the "Flipset Viewer" or "Flipset Gallery" block, or Flipset → Embed a PDF with its live preview.

**Common use cases**

* Brochures, catalogues and menus – a 3D flipbook that opens on the first page.
* Reports, white papers and e-books – a searchable PDF reader with a document outline and last-page resume.
* Manuals, forms and price lists – a PDF document library visitors can search and sort.
* Course material and handouts – an accessible PDF viewer with download and print switched on or off per embed.
* Magazines and newsletters – a flipbook in spread view with a share dialog.

= Features =

* **Viewer:** zoom, find, thumbnails, document outline, reading themes, deep links, poster mode, lightbox and a share dialog.
* **Block editor:** a Flipset Viewer block with picture choices, a live preview and titles you type in the page, and a template library you open from the editor's top bar.
* **Image flipbooks:** pick pictures, put them in order, and they open in any view, with no PDF needed.
* **Video block:** a cover with a Play button; the player loads on click.
* **Document library:** search, sort, categories and tags, a "Load more" button, card styles, and your choice of which PDFs to show.
* **Admin tools:** a live-preview builder with saved embeds, bulk actions, a setup wizard, settings export and Site Health checks.
* **Switch to Flipset:** convert PDFs added with DearFlip, PDF Embedder, EmbedPress, Real3D Flipbook or PDF.js Viewer, with preview and undo.
* **Developers:** filters, actions, DOM events, a JavaScript API, an optional REST endpoint, WP-CLI and multisite support.

The FAQ below describes each of these in detail.

**Flipbook and view modes**

* Single page, continuous scroll, two-page spread and 3D flipbook (`view="flip"`).
* Realistic page curl with a short page-turn sound generated in the browser, no audio files.
* Hard covers and page stacks that show how far you are through the book.
* Right-to-left books for Arabic, Hebrew, Persian and Urdu.
* Auto-flip slideshow with play and pause.
* Spread and flipbook fall back to a single page on narrow screens.
* Touch support: pinch or double-tap to zoom, drag to pan and swipe to turn pages.

**SEO and search**

* PDF text is extracted in your browser from Flipset → My PDFs and stored on your site, so posts and pages that embed a PDF match in WordPress search.
* Open Graph and Twitter image from the PDF's first page, unless an SEO plugin already provides one.
* Schema.org DigitalDocument structured data.
* A plain link to the PDF is shown when JavaScript is off.

**Accessibility**

* Labelled toolbar buttons, visible keyboard focus and full keyboard control.
* Page changes are announced to screen readers; reduced-motion preference is respected.
* Text View (More tools menu, or `T`) shows the page as HTML text in reading order, with the PDF's own headings, lists and tables when the file is tagged. The text wraps, so it can be zoomed and read on a phone.
* Links inside a PDF are named after the words they cover, and a Back button (or `Alt` + `←`) returns to where the reader was.
* Flipset → My PDFs marks PDFs that are not tagged for accessibility.
* Accessibility statement, with known gaps and how to report a problem: https://flipset.thereadscope.com/docs/accessibility.html

**Security**

* A PDF address must be `http`, `https` or a site-relative path; `javascript:`, `data:`, `file:` and other schemes are refused everywhere, including in filters and saved embeds.
* The bundled PDF.js runs with `isEvalSupported: false`, so a PDF cannot run code generated from its fonts.
* Admin actions check a nonce and the user's capability.
* Vulnerabilities can be reported privately: https://github.com/itsmanzur/flipset/security/policy

**Builders and integrations**

* Native Elementor, Divi and Beaver Builder widgets for the viewer and the library.
* WPML and Polylang: a translated Media Library PDF is swapped in for the current language.
* Script exclusions for WP Rocket, W3 Total Cache, Autoptimize, LiteSpeed Cache and SiteGround Optimizer, so PDF.js is not minified, combined or delayed.

= Shortcode reference =

Every `[flipset]` and `[flipset_library]` attribute is listed in the FAQ under "Which attributes do the shortcodes accept?" and at https://flipset.thereadscope.com/flipset-docs/shortcode/

= Extending Flipset =

Flipset exposes public WordPress filters and actions (see Developer Hooks below) so add-ons and themes can extend the viewer without modifying core code. No paid features are sold or locked in this plugin.

= External services =

Viewing PDFs and image flipbooks does not use any outside service. Flipset has no analytics, no licence check, no update ping and no remote scripts or fonts. An outside address is contacted only in these cases:

* **Flipset Video block, YouTube** – only on pages where you add the block with a YouTube link. When the visitor presses Play, their browser loads the player from `www.youtube-nocookie.com`, and YouTube (Google) receives their IP address, browser details, the address of your site and which video it is. If you turn on "Use YouTube's picture when there is no cover" (off by default), their browser loads the picture from `i.ytimg.com` when the page opens, before anyone presses Play, which gives Google their IP address and browser details. [Terms](https://www.youtube.com/t/terms), [Privacy](https://policies.google.com/privacy)
* **Flipset Video block, Vimeo** – only on pages where you add the block with a Vimeo link. When the visitor presses Play, their browser loads the player from `player.vimeo.com` with Vimeo's "do not track" option on, and Vimeo receives their IP address, browser details, the address of your site and which video it is. If you turn on "Use Vimeo's picture when there is no cover" (off by default), your server sends the video's address to Vimeo's oEmbed service to find the picture (the answer is kept for up to a week), and the visitor's browser loads the picture from `i.vimeocdn.com` when the page opens. [Terms](https://vimeo.com/terms), [Privacy](https://vimeo.com/privacy)

* **Share dialog (X, Facebook, LinkedIn, WhatsApp)** – the "Share" button in the viewer builds share links. Nothing is sent until the visitor clicks one; then the address of the current page (optionally with the page number) and, for X and WhatsApp, the document title are passed to that network in the link:
  * X (Twitter), `twitter.com/intent/tweet` – [Terms](https://twitter.com/en/tos), [Privacy](https://twitter.com/en/privacy)
  * Facebook, `facebook.com/sharer/sharer.php` – [Terms](https://www.facebook.com/terms.php), [Privacy](https://www.facebook.com/privacy/policy/)
  * LinkedIn, `linkedin.com/sharing/share-offsite` – [Terms](https://www.linkedin.com/legal/user-agreement), [Privacy](https://www.linkedin.com/legal/privacy-policy)
  * WhatsApp, `api.whatsapp.com/send` – [Terms](https://www.whatsapp.com/legal/terms-of-service), [Privacy](https://www.whatsapp.com/legal/privacy-policy)
* **Email share** uses a `mailto:` link and opens the visitor's own email program; no server is involved.
* **"Powered by Flipset" credit** – off by default. If an administrator turns it on under Flipset → Settings → Credit link, a normal link to https://flipset.thereadscope.com is shown under each viewer. The plugin sends nothing there; the visitor's browser makes an ordinary page request only if the link is clicked.
* **PDFs and video files hosted on another domain** – if you embed a PDF or a video file from another website, the visitor's browser downloads it directly from that host (a video file when they press Play), which receives the visitor's IP address. PDFs in your own Media Library are served by your own site.

= Third-party libraries =

* **PDF.js 6.5.438** by Mozilla – Apache License 2.0. Bundled in `assets/vendor/pdfjs/`: the official minified builds from the `pdfjs-dist` 6.5.438 release, renamed from `.mjs` to `.js` (`modern/` is `build/`, `legacy/` is `legacy/build/`; each has the main module, the worker that reads the PDF and the worker that draws its pages), the image decoders in `wasm/` (OpenJPEG, JBIG2 and qcms, each with its licence) and a colour profile in `iccs/`. Upstream project: https://github.com/mozilla/pdf.js – the human-readable source for this version is at https://github.com/mozilla/pdf.js/tree/v6.5.438. Licence text: https://www.apache.org/licenses/LICENSE-2.0
* **Inter** by The Inter Project Authors – SIL Open Font License 1.1. Bundled in `assets/fonts/inter/` (a Latin-subset, weight-axis-only variable `woff2` made from the official font with `subset-font`, plus `OFL.txt`) and used only on the Flipset screens in wp-admin. Upstream project: https://github.com/rsms/inter – licence text: https://openfontlicense.org
* No other third-party library or font is bundled. The plugin's own scripts and stylesheets are minified, and their readable source ships next to them (see "Source code and minified files").

== Installation ==

1. Upload the `flipset` folder to `/wp-content/plugins/`, or install the plugin from the Plugins screen.
2. Activate the plugin. The first time, you will land on the Flipset Welcome screen.
3. Upload a PDF in Media, or open Flipset → My PDFs.
4. Copy a shortcode, create a test page, or insert the "Flipset Viewer" block in the editor.

== Frequently Asked Questions ==

= How do I embed a PDF in WordPress? =

Add `[flipset file="https://example.com/document.pdf"]` to a post or page, insert the "Flipset Viewer" block and pick a PDF from the Media Library, or paste a direct `.pdf` link on its own line. Step-by-step guide: https://flipset.thereadscope.com/flipset-docs/quick-start/

= Which attributes do the shortcodes accept? =

**`[flipset]` – PDF viewer.** Only `file` (or `id`) is required.

* `file` – URL of the PDF. `id` – ID of an embed saved in Flipset → Embed a PDF.
* `images` – Media Library image IDs, separated by commas, to make a flipbook from pictures instead of a PDF, for example `images="12,34,56"`.
* `view` – `page` (default), `scroll`, `spread` or `flip` (3D flipbook).
* `page` – start page (default `1`). `title` – caption for the viewer, also used as its accessible name.
* `width`, `height` – a number with a CSS unit, for example `100%` or `700px` (defaults come from Flipset → Settings).
* `ratio` – a fixed shape such as `16:9`, `4:3` or `3:4` in place of `height`, or `auto` to make the viewer as tall as the open pages. `max_height` – the tallest the viewer may get, for example `80vh`. The viewer never gets shorter than 280px.
* `align` – `wide` or `full`, where your theme supports wide layouts. `sticky="true"` keeps the toolbar on screen while the page scrolls past a tall viewer.
* `theme` – `light`, `dark`, `sepia`, `contrast` (white on black with yellow highlights), or `auto`, which shows the dark theme to visitors whose device asks for dark. Leave out to use the site setting.
* `accent` – an accent colour for this viewer only, for example `accent="#b32d2e"`.
* `toolbar` – `dark`, `light` or `glass`: the look of the toolbar and its panels. Leave out to use Flipset → Settings → Toolbar style.
* `download`, `print`, `search`, `share`, `fullscreen`, `presentation`, `shortcuts`, `theme_btn` – `true` or `false`; leave out to use the site setting.
* `hide` – comma-separated controls to hide, for example `hide="share,fullscreen"`.
* `loading` – `lazy` or `eager`. `hash` – `true` or `false` for `#page=` deep links. `resume` – `true` or `false` to remember the last page read.
* `poster` – `true` shows the cover and an Open button and loads the viewer only on click; `false` turns it off. Leave out to use Flipset → Settings → Poster mode.
* `direction` – `rtl` for a book that reads right to left (first page on the right, pages turn the other way, toolbar mirrors); `ltr`; or `auto` (the default), which follows the PDF's own reading direction.
* `autoflip` – seconds between page turns of an auto-flip slideshow, 2 to 120. Off by default. Add `autoflip_loop="true"` to start over after the last page.
* `lightbox` – `button`, `cover` or `link`: show that control and open the book in a lightbox when it is clicked. `label="Read the catalogue"` sets its text.

Example: `[flipset file="https://example.com/catalogue.pdf" view="flip" theme="dark" height="700px" download="false"]`

**`[flipset_library]` – PDF document library.** No attributes are required.

* `columns` – number of grid columns (default `3`). `per_page` – documents per page (default `12`).
* `orderby` – `date` (default), `title` or `modified`. `order` – `DESC` (default) or `ASC`.
* `search` – `true` (default) or `false` for the search field.
* `sort_control` – `true` shows a Newest / Oldest / Title A–Z / Title Z–A menu (default `false`).
* `layout` – `grid` (default) or `list`. `layout_toggle` – `true` shows a grid / list switch (default `false`).
* `category`, `tag` – list only PDFs in these PDF categories or with these PDF tags, by slug, for example `category="reports"`. Separate several with commas. Add categories under Media → PDF Categories.
* `filter` – `true` shows category buttons above the gallery (default `false`).
* `pagination` – `numbers` (default) or `load_more`, a button that adds the next documents below.
* `snippets` – search results show the matching text from each PDF (default `true`).
* `card` – `boxed` (default), `minimal` (cover with the text below) or `overlay` (text over the cover, grid only).
* `description` – `true` shows each PDF's Description or Caption from the Media Library (default `false`).
* `ids` – list only these PDFs, by Media Library ID, for example `ids="12,34"`. Named PDFs are listed even when hidden. Leave empty to list every PDF that is not hidden.
* `exclude` – leave these PDFs out, for example `exclude="56"`.
* `view` – how a document opens: `page`, `spread`, `flip` (3D flip book) or `scroll`. `theme` – `light`, `dark`, `sepia`, `contrast` or `auto`. `height` – for example `650px`. Leave empty to follow the Flipset settings.

Example: `[flipset_library columns="4" per_page="8" sort_control="true" layout_toggle="true"]`

Full reference with every value: https://flipset.thereadscope.com/flipset-docs/shortcode/

= Is Flipset a free PDF viewer plugin? =

Yes. The viewer, the 3D flipbook, the document library, PDF text search and the page-builder widgets are all in this plugin. No paid features are sold or locked here.

= What can the viewer do? =

* Shortcode `[flipset file="https://example.com/document.pdf"]` and a "Flipset Viewer" Gutenberg block with a Media Library picker and first-page preview.
* Paste a direct `.pdf` link on its own line to embed it. PDF attachment pages can show the viewer too (a setting).
* Zoom, fit page or width, rotate, find with match count, page thumbnails, document outline, hand tool, fullscreen, presentation mode, print and download.
* Selectable text and working links inside the PDF; password-protected PDFs ask for the password.
* Light, dark, sepia and high contrast reading themes, or Auto to follow the visitor's device, and support for Windows contrast themes.
* Start page, `#page=4` deep links and last-page resume on the visitor's device.
* Poster mode: show the cover and an Open button; PDF.js (about 1.5 MB) and the PDF load only on click. Per embed (`poster="true"`) or as a site default.
* Show or hide download, print, search, share and other controls per embed or site-wide.
* Share dialog with X, Facebook, LinkedIn, WhatsApp, email and copy link.
* Page slider with preview, and the PDF's own page labels.
* Lightbox: open a document in a full-screen dialog from a button, a cover or a link, including PDF links you already have.
* Your own accent colour and a dark, light or glass toolbar. Shape and size each viewer with `ratio`, `max_height`, wide or full alignment and a sticky toolbar.
* On phones the toolbar sits within reach of a thumb and gets out of the way while you read.
* A progress bar while the PDF loads, and a plain explanation with a Try again button when it cannot be shown.
* Clear message with a direct link when a PDF on another domain blocks cross-origin access (CORS).

= What can the document library do? =

* `[flipset_library]` shortcode and "Flipset Gallery" block: a grid or list of your Media Library PDFs with first-page thumbnails, search, an optional sort menu and pagination; a document opens in place.
* Choose what the library shows: hide any PDF with "Hide from gallery" in Flipset → My PDFs, list only the PDFs you pick (`ids`, or "Only these PDFs" in the block), or leave some out (`exclude`).
* PDF categories and tags, with optional category buttons above the gallery (`filter`, `category`, `tag`).
* Page numbers or a "Load more" button, and search results that show the matching text from inside each PDF (`pagination`, `snippets`).
* Three card styles (`card`) and an optional description under each document (`description`).

Every attribute is listed under "Which attributes do the shortcodes accept?".

= What admin tools does Flipset include? =

* Flipset → My PDFs lists your PDFs with preview, search-index status and accessibility status, and copies shortcodes.
* Tick several PDFs in My PDFs to add or remove a category or tags, or to hide them from galleries or show them again, in one go.
* Saved embeds have private tags and a search box, and each one lists the pages, posts and widgets that use it before you delete it.
* Search the Settings screen, and export the settings to a file to import them on another site.
* The viewer block shows a live preview of your colors, buttons and size in the editor, with its settings in clear groups. Ready-made patterns include Brochure, Menu and Annual report.
* Switch to Flipset: find PDFs added with DearFlip, PDF Embedder, EmbedPress, Real3D Flipbook or PDF.js Viewer, preview each change, convert the pages you pick, and undo if you want. The other plugin is not touched.
* Site Health checks: PDF uploads allowed, upload limit, range requests and optimizer plugins that may need an exclusion.
* The Welcome screen walks you through your first PDF: pick one (or try the bundled sample), choose how it reads, and get a draft page.
* The Embed a PDF screen with live preview and one-click presets; save an embed once and reuse it as `[flipset id="1"]` or with the block.

= What does Flipset offer developers? =

* For developers: a small JavaScript API, such as `Flipset.get(el).goTo(5)`, and `flipset:*` events.
* Works on multisite: each site gets its own settings, and uninstall cleans every site.
* A REST API (`flipset/v1`) to list, create, change and delete saved embeds, and to list PDFs and set their gallery visibility, categories and tags. Every route checks the user's capability; see the [REST API guide](https://github.com/itsmanzur/flipset/blob/main/docs/REST-API.md).
* An optional read-only REST endpoint for the public PDF list, off until you turn it on with a filter.
* Public filters and actions, and DOM events such as `flipset:ready` and `flipset:pagechange`, documented in the [hooks reference](https://github.com/itsmanzur/flipset/blob/main/docs/HOOKS.md), with a written compatibility promise: what is public, what each kind of release may change, and how a hook is retired.
* Turn a core File block that points at a PDF into a Flipset from the block switcher.
* WP-CLI: `wp flipset status`, `wp flipset reindex`, `wp flipset clear_cache`.
* Clean uninstall: settings and Flipset data are removed, your media is kept.

= Where is the documentation? =

https://flipset.thereadscope.com/flipset-docs/ – with guides for the [shortcode](https://flipset.thereadscope.com/flipset-docs/shortcode/), the [Gutenberg block](https://flipset.thereadscope.com/flipset-docs/gutenberg-block/), the [document library](https://flipset.thereadscope.com/flipset-docs/document-library/), [view modes](https://flipset.thereadscope.com/flipset-docs/view-modes/), [deep links](https://flipset.thereadscope.com/flipset-docs/deep-links/), [accessibility](https://flipset.thereadscope.com/flipset-docs/accessibility/), [page builders](https://flipset.thereadscope.com/flipset-docs/page-builders/), [WP-CLI](https://flipset.thereadscope.com/flipset-docs/wp-cli/), [hooks](https://flipset.thereadscope.com/flipset-docs/hooks/) and [troubleshooting](https://flipset.thereadscope.com/flipset-docs/troubleshooting/).

= Does this send my documents to a third-party server? =

No. Rendering happens in the visitor's browser with the PDF.js library bundled in this plugin. See "External services" above for the share links and the optional Flipset Video block.

= Can I make a flipbook from images? =

Yes. Add the Flipset Viewer block, choose "Use images instead" and pick pictures from the Media Library; their order is the page order. In a shortcode, list the attachment IDs: `[flipset images="12,34,56" view="flip"]`. Up to 500 pictures. Download, search and Text View are off for image flipbooks, because there is no PDF behind them. Give each picture alternative text in the Media Library.

= Are there ready-made page layouts? =

Yes, ten: a hero with a flipbook, brochure, restaurant menu, magazine issue, report with download, catalogue grid, annual report, research paper, event programme and newsletter archive. Press "Flipset Templates" in the block editor's top bar, or "Start from a template" in an empty Flipset Viewer block. Everything in a template can be changed after you insert it.

= Does the video block load YouTube before the visitor presses Play? =

No. The Flipset Video block shows a cover and a Play button, and the YouTube or Vimeo player loads only on click. The one exception is a setting you turn on yourself: using YouTube's or Vimeo's own picture as the cover loads that picture when the page opens. Pick a cover from your Media Library to avoid that.

= How do I use the 3D flipbook? =

Use `[flipset file="https://example.com/document.pdf" view="flip"]`, choose "3D flip book" under "How should it open?" in the Flipset Viewer block, or switch the view from the More tools menu in the toolbar. On narrow screens (under 640 px) it shows a single page.

= Which keyboard shortcuts does the viewer have? =

Click the viewer (or Tab to it) and press `?` to see the list, or choose "Shortcuts Guide" in the More tools menu. In short: `→` `↓` `J` or Page Down for the next page and `←` `↑` `K` or Page Up for the previous one; `Home` and `End` for the first and last page; `+` and `-` zoom and `0` fits the page or the width; `R` rotates; `D` changes the reading theme; `F` is full screen; `P` is presentation mode (`Space` and `Shift+Space` turn pages there); `/` or `Ctrl+F` (`⌘F` on a Mac) finds text; `T` shows the page as text; `Alt+←` goes back after following a link inside the PDF; `H` is the hand tool; `Esc` closes a panel or clears the search. The full table is in the [keyboard guide](https://github.com/itsmanzur/flipset/blob/main/docs/KEYBOARD.md).

= Can I make a PDF flipbook in WordPress? =

Yes, in the free plugin. Add `view="flip"` to the shortcode, or choose "3D flip book" under "How should it open?" in the block. You get a page curl, a page-turn sound made in the browser and touch swipe. Narrow screens (under 640 px) show a single page.

= Does Flipset work with Elementor, Divi and Beaver Builder? =

Yes. Each has a Flipset Viewer widget and a Flipset Gallery widget that use the same renderer as the shortcode and block. See https://flipset.thereadscope.com/flipset-docs/page-builders/

= Shortcode or block - which should I use? =

They render the same viewer. Use the block in the editor if you want a file picker and first-page preview. Use `[flipset file="..."]` in the classic editor, widgets or PHP templates. Elementor, Divi and Beaver Builder have Flipset Viewer and Flipset Gallery widgets that use the same renderer.

= Can I save an embed and reuse it? =

Yes. Build it in Flipset → Embed a PDF, save it, and use `[flipset id="1"]` or the block's saved-embed ID. Edit the saved embed later and every page that uses it updates.

= Does it work with WPML or Polylang? =

Yes. Translate the PDF in the Media Library (WPML Media Translation or Polylang's media option). Flipset swaps the file URL to the current language's attachment. You can also put a different PDF on each language's page. `wpml-config.xml` ships with the plugin so the block's `file` and `title` attributes are translatable.

= The viewer is blank after enabling a cache plugin =

Flipset excludes its scripts from minify, combine and delay in WP Rocket, W3 Total Cache, Autoptimize, LiteSpeed Cache and SiteGround Optimizer, and marks those tags `data-no-optimize`. If another optimizer still concatenates them, add `flipset-viewer.js`, `flipset-pdfjs-loader.js` and the `assets/vendor/pdfjs/` folder to that plugin's exclude list.

= A PDF loads on my own site but fails from another domain =

The file URL must allow the page origin to fetch it. Cross-origin PDFs need CORS headers (`Access-Control-Allow-Origin`) on the file host. Files in your own Media Library work without extra setup.

= Large PDFs feel slow =

Flipset draws the visible page (or a two-page spread). Continuous scroll renders nearby pages only. The viewer downloads only the parts of the file a page needs, so page 1 shows before a large PDF has fully arrived; later pages are fetched as the reader gets to them. On pages with several PDFs, turn on poster mode (`poster="true"` or Flipset → Settings → Poster mode): each viewer then shows its cover and loads nothing until it is opened.

Partial downloads need the server to answer HTTP range requests. Apache, Nginx, LiteSpeed and most CDNs do this for files in `wp-content/uploads` out of the box. To check, run `curl -I -H "Range: bytes=0-1023" https://your-site.com/wp-content/uploads/file.pdf`: the answer should be `206 Partial Content`. If it is `200`, the whole file is downloaded first (the viewer still works). Common causes are a CDN or plugin that gzip-compresses PDFs, or PDFs served through a PHP script. For a PDF on another domain, the file host must also send `Access-Control-Allow-Headers: Range` and `Access-Control-Expose-Headers: Accept-Ranges, Content-Range, Content-Length`. If a server answers range requests wrongly (pages fail to load), turn partial downloads off with `add_filter( 'flipset/progressive_loading', '__return_false' );`.

= Can I keep a PDF out of the library? =

Yes. In Flipset → My PDFs, choose **Hide from gallery** under the file. It no longer appears in any library that lists every PDF, including its search. The file itself stays in your Media Library and can still be embedded on its own. To list only certain PDFs, use `[flipset_library ids="12,34"]` or "Only these PDFs" in the Flipset Gallery block; to leave a few out, use `exclude="56"`.

= How do I show a gallery of all my PDFs? =

Add `[flipset_library]` to a page, or insert the Flipset Gallery block. Visitors see a grid of Media Library PDFs and can open any document in the Flipset viewer without leaving the page. Optional attributes: `columns`, `per_page`, `orderby` (`date`, `title` or `modified`), `order` (`ASC` or `DESC`), `search` (`true` or `false`), `sort_control` (`true` shows a Newest / Oldest / Title A–Z / Title Z–A menu; default `false`), `layout` (`grid` or `list`; default `grid`) and `layout_toggle` (`true` shows a grid / list switch; default `false`).

= How do library thumbnails get generated? =

The first time you open Flipset → My PDFs, the plugin draws each PDF's first page in your browser (bundled PDF.js) and saves a PNG in the Media Library, parented to that PDF. After that the library reuses the stored image. Thumbnails are not regenerated on every page load.

= What does "Untagged" mean on the Documents list? =

The PDF has no accessibility tags (its MarkInfo dictionary is not marked). Screen readers may miss headings and reading order. Export a tagged PDF from Word, InDesign or Acrobat. Flipset does not rewrite the file. You can turn the check off under Flipset → Settings → Search and sharing.

= Does Flipset include translations? =

Flipset is translation-ready (text domain `flipset`). Translations are delivered through translate.wordpress.org and installed automatically by WordPress for your site language. Contributions are welcome at https://translate.wordpress.org/projects/wp-plugins/flipset/ .

= Does WordPress search find text inside PDFs? =

Yes. Opening Flipset → My PDFs extracts text from each PDF (the same visit that generates thumbnails) and stores it so posts and pages that embed those files match in the site search. The library search uses that text too. Password-protected PDFs are skipped, and scanned image-only PDFs have no text to find. Turn it off under Flipset → Settings → Search and sharing.

= Why does a shared page show a PDF cover image? =

If the page embeds a Flipset PDF and a first-page thumbnail exists, Flipset adds Open Graph and Twitter image tags using that cover. If Yoast SEO, Rank Math or a similar SEO plugin already sets an image, Flipset does not override it. You can disable this under Flipset → Settings.

= Can I use my own cover image for a PDF? =

Yes. Open Flipset → My PDFs, choose **Change cover** under a document and pick any image from the Media Library. That image is then used in the library grid, as the Open Graph and Twitter image, and in the structured data. **Reset cover** goes back to the generated first page. Your image is never deleted by Flipset.

= How do I hide download or print? =

Flipset → Settings has checkboxes for the site default. A single embed can override with `[flipset file="..." download="false" print="false"]`, or use the matching toggles on the block. The `hide` attribute hides other controls, for example `hide="share,fullscreen"`.

= Can I open the viewer on a specific page? =

Yes. Use `[flipset file="..." page="4"]`, set Start page on the block, or link to the page with `#page=4`.

= Can I read EPUB ebooks? =

EPUB files are not supported in this version. Flipset focuses on fast, accessible PDF rendering, 3D flipbooks and document libraries.

= Does Flipset show a "Powered by" link? =

No, not unless you ask for it. The credit link is off by default. If you would like to support the plugin, tick Flipset → Settings → Credit link and a small "Powered by Flipset" link appears under each viewer.

= Does the free plugin collect analytics? =

No. There is no tracking pixel, no remote API and no phone-home. See the Privacy section for what is stored.

= Why is my PDF link refused? =

Flipset accepts only `http` and `https` addresses and site-relative paths such as `/wp-content/uploads/file.pdf`. Addresses that start with `javascript:`, `data:`, `file:` or another scheme are ignored for safety. Use the full link to the PDF, or pick the file from the Media Library.

= Where do I get support or report a bug? =

Ask in the support forum: https://wordpress.org/support/plugin/flipset/ – every new topic gets a first answer within 2 working days. Bugs you can repeat can also go to GitHub: https://github.com/itsmanzur/flipset/issues. What to include, so the answer comes faster: https://flipset.thereadscope.com/docs/support.html

= Where can I suggest a feature or see what is planned? =

Post the idea, or vote for one, in GitHub Discussions: https://github.com/itsmanzur/flipset/discussions/categories/ideas. What is being built now is on the roadmap: https://flipset.thereadscope.com/docs/roadmap.html

= How do I report an accessibility problem? =

Open an issue on GitHub with "Accessibility" in the title (https://github.com/itsmanzur/flipset/issues) or post in the support forum. Say which page, browser and assistive technology you used and what happened. The accessibility statement lists what is covered and the known gaps: https://flipset.thereadscope.com/docs/accessibility.html

= How do I report a security problem? =

Please do not post it in the public forum. Use GitHub's private reporting: https://github.com/itsmanzur/flipset/security/policy

== Developer Hooks ==

Public filters and actions, with parameters and examples: https://flipset.thereadscope.com/flipset-docs/hooks/ (also `docs/HOOKS.md` on GitHub). DOM events: https://flipset.thereadscope.com/flipset-docs/dom-events-js/. CSS custom properties for restyling the viewer: the [theming guide](https://github.com/itsmanzur/flipset/blob/main/docs/THEMING.md).

= Source code and minified files =

Flipset loads minified scripts and stylesheets (`*.min.js`, `*.min.css`). The readable source of every one of them ships in the same folder (for example `assets/js/flipset-viewer.js` next to `assets/js/flipset-viewer.min.js`), with a source map, and is on GitHub: https://github.com/itsmanzur/flipset. The minified files are built with esbuild by `npm run build` (`bin/build-assets.js`). The viewer is written as ES modules in `src/viewer` and the Flipset Viewer block in `src/blocks`, which also ship in the plugin; `assets/js/flipset-viewer.js` and `assets/js/flipset-block.js` are those modules bundled into one readable script each. With `define( 'SCRIPT_DEBUG', true );` in `wp-config.php`, WordPress loads the readable files instead. The bundled PDF.js in `assets/vendor/pdfjs` is Mozilla's own release build.

== Screenshots ==

1. The viewer on a page: thumbnails, page number, zoom, find, download, full screen, the More tools menu and a page slider.
2. The 3D flipbook view.
3. The Flipset dashboard with the setup checklist.
4. Embed a PDF: one-click presets, the settings and a live preview.
5. My PDFs: every PDF in the Media Library with its cover, PDF category, search and accessibility status, and bulk actions.
6. Settings with a live preview.
7. The Flipset Viewer block in the editor, with the Media Library picker and reading direction.
8. The document gallery (`[flipset_library]`) with category buttons, sorting and a grid or list switch.
9. Text View: the page as text in reading order, with the headings, lists and tables from the PDF's tags.
10. Lightbox: a cover on the page opens the book in a full-screen dialog.
11. Switch to Flipset: PDFs added with other PDF plugins, and what each one becomes.

== Privacy ==

Flipset collects no visitor data, sets no cookies and has no analytics or tracking. Only the optional Flipset Video block contacts other sites: YouTube or Vimeo, when a visitor presses Play or when you choose to use their picture as the cover (see "External services"). Those sites may set their own cookies once the player loads. The plugin also runs the Site Health range-request test: the site asks for the first kilobyte of one of its own PDFs (a loopback request), when an administrator opens Site Health and in WordPress's weekly background check.

What the plugin stores on your site:

* **Settings** – one option, `flipset_settings`.
* **Saved embeds** – a private custom post type, `flipset_embed`, with the embed's configuration in post meta.
* **PDF data** – post meta on PDFs (extracted text, page count, indexed and accessibility flags, thumbnail ID) and a search index on posts and pages that embed a PDF.
* **Thumbnails** – first-page PNG images made in your browser and saved in the Media Library.
* **Library visibility** – a `_flipset_library_hidden` flag on each PDF you hide from the library.
* **Switch to Flipset** – a converted page keeps its original content as post meta, so you can undo.
* **Sample PDF** – added to the Media Library only if you try it on the Welcome screen.
* **PDF categories and tags** – taxonomy terms (`flipset_category`, `flipset_tag`), removed when you delete the plugin.
* **REST endpoint** – off unless turned on with the `flipset/rest_library` filter. It then lists public PDFs (title, address, cover, description, categories) at `/wp-json/flipset/v1/library`, leaving out hidden PDFs and those attached to private or password-protected posts.
* **Vimeo covers** – if you turn on Vimeo's own picture for a video, the picture's address is kept in a transient for up to a week.
* **Admin notice state** – user meta for each administrator who dismisses the welcome or library notice, a short-lived transient for the redirect after activation, and three options: `flipset_welcome_seen` (the Welcome screen was shown), `flipset_review` (when the review question was asked or turned down) and `flipset_fresh_install` (a new install, so upgrade notices are skipped).

In the visitor's browser, `localStorage` (not cookies) remembers the last page (`flipset:page:<file URL>`), zoom (`flipset:zoom:<file URL>`), reading theme (`flipset_theme_choice`) and gallery layout (`flipset-library-layout`); `sessionStorage` keeps how detailed a page turn the device can draw (`flipset-flip-tier`). These never leave the browser and can be cleared at any time.

Share buttons only build links; nothing is contacted until a visitor clicks one.

Deleting the plugin removes its settings, saved embeds, post and user meta, transient and generated thumbnails. Your PDFs and other media are kept.

== Credits ==

Flipset is developed and maintained by itsmanzur.

* Website and live demo: https://flipset.thereadscope.com
* Documentation: https://flipset.thereadscope.com/flipset-docs/
* Source code: https://github.com/itsmanzur/flipset
* Support forum: https://wordpress.org/support/plugin/flipset/ (first answer within 2 working days)
* Getting help: https://flipset.thereadscope.com/docs/support.html
* Changelog: https://flipset.thereadscope.com/docs/changelog.html
* Roadmap: https://flipset.thereadscope.com/docs/roadmap.html
* Ideas and discussions: https://github.com/itsmanzur/flipset/discussions
* Bug reports: https://github.com/itsmanzur/flipset/issues
* Security issues (private): https://github.com/itsmanzur/flipset/security/policy
* Help translate: https://translate.wordpress.org/projects/wp-plugins/flipset/
* PDF.js by Mozilla (Apache-2.0).

== Upgrading ==

Updates keep your settings, saved embeds, shortcodes, blocks and pages. Below is what works differently after recent updates, newest first. Versions not listed need nothing.

= To 2.1.0 =

* Pages with Flipset blocks keep working and need no change. In the editor the block's settings are in a new order; on WordPress 6.2 and newer they are split into a Settings and a Styles tab.
* The five old block patterns are replaced by ten new templates. Pages already made from the old ones stay as they are.
* The 3D page turn moves at an even pace and takes 0.9 seconds.
* If your privacy policy lists outside services, add YouTube or Vimeo when you start using the Flipset Video block.

= To 2.0.0 =

* Older browsers: the new PDF.js needs Chrome or Edge 125, Safari 18, or a current Firefox. Older ones see "This browser cannot show the PDF here" with a link to open the file.
* Drawing pages in a background worker is off by default: on most desktop screens it leaves out thin letters in small text. To try it: `add_filter( 'flipset/worker_rendering', '__return_true' );`
* Optimization plugins: WP Rocket, LiteSpeed Cache, Autoptimize, W3 Total Cache and SiteGround Optimizer are still kept away from Flipset's files. If you excluded Flipset's scripts by hand elsewhere, also exclude `flipset-pdfjs-loader.js` and everything under `assets/vendor/pdfjs/` (now in `modern/` and `legacy/` folders).
* PHP 7.4 and WordPress 6.0 are still the minimum.
* Developers: `Flipset.pdfjsLib` exists only after `Flipset.loadPdfjs()` has resolved, `FlipsetConfig.workerSrc` is gone, and direct PDF.js code must follow the PDF.js 6 API (docs/JS-API.md).
* Developers: the admin screens moved from `Flipset_Admin` to classes in `includes/admin/`. `Flipset_Admin` keeps its constants and `sanitize_settings()`, `enqueue_admin_assets()`, `faq_items()`, `render_faq_list()` and `feature_cards()`.
* Developers: the viewer's source is the ES modules in `src/viewer`, built into `assets/js/flipset-viewer.js` by `npm run build`; change the modules, not the built file.

= To 1.4.0 =

* Gallery search results show the matching text from inside each PDF. Add `snippets="false"` to a gallery to turn that off.

= To 1.3.1 =

* The admin menus are now called Embed a PDF, Document Gallery and My PDFs, and the Flipset Library block is called Flipset Gallery. Shortcodes, block names and page addresses did not change.

Older versions: https://github.com/itsmanzur/flipset/blob/main/docs/UPGRADING.md

== Changelog ==

= 2.1.0 =
* New: the Flipset Viewer block is rebuilt. Choose how the PDF opens and where it shows from pictures, pick reader colours from swatches, type the title and button text in the page, and replace the PDF or set the page it opens on from the block toolbar. Drop a PDF on the empty block, upload one, or paste its link.
* New: ten page templates for the block editor: hero with a flipbook, brochure, restaurant menu, magazine issue, report with download, catalogue grid, annual report, research paper, event programme and newsletter archive. Open them with "Flipset Templates" in the editor's top bar, with search, categories and a large preview. A PDF you already picked goes into the template.
* New: image flipbooks. Pick pictures from the Media Library in the block ("Use images instead"), or use `[flipset images="12,34,56" view="flip"]`. Every view, thumbnails, the pop-up cover and printing work.
* New: a Flipset Video block for YouTube, Vimeo and video files. It shows a cover with a Play button and loads the player only when the visitor presses Play. Using YouTube's or Vimeo's own picture as the cover is off by default.
* Improved: the 3D page turn is smoother. It no longer stops at the start or rushes through the middle, and the work for the next pages waits until the page has landed.
* Improved: the loading animation moves at an even speed.
* Fix: on WordPress 6.0, selecting a Flipset Viewer block no longer stops the editor with an error.
* Developers: the `flipset/video_embed_url` filter changes the address the video player loads. The block's source is in `src/blocks/viewer`, bundled into `assets/js/flipset-block.js` by `npm run build`.

= 2.0.0 =
* New engine: the bundled PDF.js is now 6.5.438, up from 3.11.174, with its WebAssembly decoders for JPEG 2000 and JBIG2 images and a colour profile for CMYK colours. Flipset loads the modern build where the browser can run it and the legacy build otherwise. Everything is still bundled; nothing is loaded from another site.
* Changed: the viewer needs Chrome or Edge 125, Safari 18 or a current Firefox. Older browsers get a card with a link to open the PDF instead of a viewer that cannot work.
* New, off by default: `add_filter( 'flipset/worker_rendering', '__return_true' );` draws pages in the PDF.js renderer worker, a background thread, so heavy pages do not hold up scrolling, page turns or typing. It stays off until PDF.js stops leaving out thin letters in small text on screens with a device pixel ratio of 1.
* Fix: Autoptimize is kept away from the PDF.js renderer worker as well.
* Developers: the viewer's source is ES modules in `src/viewer`, bundled into `assets/js/flipset-viewer.js` with esbuild (`npm run build`; CI checks the bundle matches). The admin screens are one class each in `includes/admin/`. `Flipset.loadPdfjs()` loads PDF.js; `FlipsetConfig.workerSrc` is gone. See the Upgrading section.
* Docs: an Upgrading section in this readme with everything that works differently after each update since 1.0; a public changelog, roadmap and support page on the docs site; GitHub Discussions for ideas; and a first answer to every new support topic within 2 working days.
* Docs: PHP 7.4 and WordPress 6.0 stay the minimum. SECURITY.md now says when that will change.

= 1.5.0 =
* New: Text View in the More tools menu (`T`): the page as HTML text in reading order, built from the PDF's tags (headings, lists, tables, image descriptions, language) when it has them. It follows the page, grows with zoom and takes the reading theme. Hide it with `hide="textview"`. Developers: `setTextView()`, `isTextView()` and the `flipset:textview` event.
* New: links inside a PDF go to the exact spot they point at, are named after the words they cover (links to other sites also say they open a new tab), and a Back button or `Alt` + `←` returns to the page you came from.
* New: REST API v1 for developers. `/wp-json/flipset/v1/embeds` creates, reads, changes and deletes saved embeds (administrators), and `/wp-json/flipset/v1/documents` lists the site's PDFs with Flipset's data and changes their gallery visibility, categories and tags (users who may edit them). Sign in with an application password or a REST nonce. See docs/REST-API.md.
* New: an accessibility statement (docs/ACCESSIBILITY.md, also on the docs site) says what is covered, lists the known gaps and explains how to report a problem.
* New: a compatibility promise for developers in docs/HOOKS.md: which hooks, events, routes and attributes are public, what patch, minor and major releases may change, and how something is deprecated before it is removed. Every hook now says in which version it was added, and a test fails when the code and the docs disagree.
* New for developers: a `flipset:rotate` event and `getRotation()` on `Flipset.get()`, so page scripts know when a reader turns the pages.
* New for developers: the `flipset/library_text_excluded_ids` filter keeps chosen PDFs' text out of gallery search, and `Flipset_SEO::reindex_pdf()` refreshes site search after an add-on changes who may read a PDF.
* Improved: selecting text across a page no longer jumps to the top of the page when the pointer crosses empty space, and copied text has plain letters instead of PDF ligatures and soft hyphens.
* Accessibility (WCAG 2.2 AA review): when a page is bigger than the view, the arrow keys move around it before they turn the page; switched-on items in the More tools menu show a check mark; Hand Tool keeps its name when it is on. The review and its results are in docs/ACCESSIBILITY-AUDIT.md.
* Accessibility: Hand Tool, Auto-flip and Presentation Mode in the More tools menu now say whether they are on (`menuitemcheckbox`), each page image is named after its own page from the moment it appears, the View Mode item's name starts with the words it shows, and the poster's Open link is named by its title and "Open document" as on screen.
* Accessibility: the page slider and the My PDFs row actions are at least 24 pixels high, the shortcode box on Embed a PDF has a label, the Settings tab counts have enough contrast, and the Recent PDFs on the dashboard are a labelled group.
* Fix: when a site or add-on serves the PDF from a signed address that changes over time, the viewer now still remembers the reader's last page and zoom.
* Fix: a viewer that is rebuilt (for example by `FlipsetViewer.rebind()`) now frees the previous PDF instead of keeping it in memory.
* Fix: on WordPress 6.0, the gallery ignored its `columns` setting.
* Security: the build checks the bundled PDF.js byte for byte against its recorded checksums and stops if a file was changed.
* Tests: CI now runs axe-core accessibility scans of the viewer, lightbox, gallery and admin screens; serious or critical issues fail the build.
* Tests: once a week CI also runs the PHP tests on every PHP from 7.4 to 8.5 and WordPress from 6.0 to the newest, reports code coverage, and compares screenshots of the viewer in every reading theme on a desktop and a phone.

= 1.4.0 =
* New: PDF categories and tags, under Media. The gallery can list only some of them (`category`, `tag`) and can show category buttons (`filter="true"`).
* New: a "Load more" button for the gallery (`pagination="load_more"`), as well as page numbers.
* New: gallery search results show the matching text from inside each PDF. Turn it off with `snippets="false"`.
* New: two more card styles (`card="minimal"` or `card="overlay"`) and a description under each document (`description="true"`).
* New: in My PDFs, tick several PDFs to add or remove categories and tags, or to hide or show them, in one go.
* New: saved embeds have private tags and tag search, and show which pages use them before you delete one.
* New: a setup wizard on the Welcome screen takes you from a PDF (a sample is included) to a draft page.
* New: Switch to Flipset finds PDFs added with DearFlip, PDF Embedder, EmbedPress, Real3D Flipbook and PDF.js Viewer, previews each change, converts the pages you pick and can undo it.
* New: the Flipset Viewer block shows a live preview of colors, buttons, size and pop-up modes, with its settings in clear groups. New Brochure and Menu patterns.
* New: search the Settings screen, and export the settings to a file to import them on another site.
* New: Site Health checks for PDF uploads, upload size, range requests and optimizer plugins.
* Improved: library covers are sharper on wide cards, and new covers are also saved as WebP where your server can.
* Improved: the gallery says how many documents a search or category found.
* Fixed: after paging, searching or filtering the gallery, Back and Forward changed the address but not the documents.
* Fixed: the lightbox button, cover or link could sit at the far left of the page instead of with the content.
* Fixed: on multisite, network activation now sets up every site and uninstall removes data from all of them.
* Developer: a JavaScript API (`Flipset.get(el).goTo(5)`), an optional read-only REST endpoint for the PDF list, and new filters.

= 1.3.1 =
* New: Document Gallery is its own screen, in three steps: choose which PDFs, choose how it looks, then check a live preview and make a page or copy the shortcode. In My PDFs you can also tick PDFs and make a gallery from them.
* New: choose how a gallery document opens (one page, two pages, 3D flip book or scroll), its reader colours and its height, with `view`, `theme` and `height` on `[flipset_library]`, in the block and in the Elementor, Divi and Beaver Builder widgets.
* New: the Elementor, Divi and Beaver Builder gallery widgets can list only the PDFs you pick, or leave some out.
* New: a "Fit to the book" shape (`ratio="auto"`) makes the viewer as tall as the open pages, so a wide PDF has no empty space above and below.
* New: the blocks have their own Flipset group and coloured icons in the editor, show a picture when you point at them in the block list, and support margin, padding and an HTML anchor.
* Improved: plainer wording on the admin screens and in the block settings. The menus are now Embed a PDF, Document Gallery and My PDFs, and the Flipset Library block is now called Flipset Gallery. Shortcodes, block names and page addresses are unchanged.
* Improved: the editor preview follows the Shape, Height and View you choose, and shows two pages for the flip book and two-page views.
* Fixed: with more than one viewer on a page, a later viewer could end up inside the first one, and the keyboard shortcuts and Share windows were missing.
* Fixed: in the editor preview, text in some PDFs (for example Bengali) showed as empty boxes.
* Fixed: on themes with a 640px content column, the flip book and two-page views showed a single page, even on a large screen.

= 1.3.0 =
* New: lightbox mode. `lightbox="button"`, `lightbox="cover"` or `lightbox="link"` (also in the block) opens the book in a full-screen dialog on click. The viewer's scripts load on the first click.
* New: open the PDF links you already have in a lightbox. Switch it on under Flipset → Settings and choose the links by CSS selector or domain, or mark them `class="flipset-pdf-link"`. Ctrl-click and visitors without JavaScript still get the PDF.
* New: right-to-left books for Arabic, Hebrew, Persian and Urdu with `direction="rtl"` or "Reading direction" in the block. The default, `auto`, follows the PDF's own reading direction.
* New: auto-flip slideshow. `autoflip="5"` turns a page every 5 seconds, with play and pause in the More menu and on the `S` key. It never starts by itself for visitors who ask for reduced motion.
* New: the 3D flipbook looks like a real book, with hard covers and page stacks that grow and shrink as you read.
* New: a page slider with a page preview for documents of three pages or more.
* New: page labels. When the PDF has its own numbering (roman numerals, "A-1"), the page box shows it and accepts it.
* New: touch zoom and pan. Double-tap to zoom and drag the zoomed page; the zoom is remembered per PDF on the visitor's device. In the 3D book a tap turns the page, so pinch to zoom there.
* New: your own accent colour, for the site or per viewer with `accent="#b32d2e"`, and a dark, light or glass toolbar.
* New: two reading themes: Auto, which follows the visitor's light or dark preference, and High contrast. The block gains a "Reading theme" control.
* New: sizing controls: `ratio="16:9"`, `max_height="80vh"`, `align="wide"` or `align="full"`, and `sticky="true"` to keep the toolbar in view.
* New: turn a core File block that points at a PDF into a Flipset in one click. The Flipset block adds Viewer, Flipbook and Lightbox Button variations.
* New: after at least two weeks, and once three published pages use Flipset, an administrator may be asked on Flipset's own admin screens for a WordPress.org review. It can be dismissed, comes back no sooner than 90 days later, and "Don't ask again" ends it. Visitors never see it and nothing is sent anywhere.
* Improved: on a phone the toolbar sits at the bottom of the viewer and slides away while you read; tap the page to bring it back. Prefer it on top? Use the `flipset/mobile_toolbar` filter.
* Improved: while a document loads, the viewer shows the outline of a page and a real progress bar.
* Improved: when a PDF cannot be shown, the viewer says why and offers a Try again button and a link to open the PDF directly.
* Improved: the keyboard shortcuts guide (press `?`) is grouped and lists every key, and the More menu works as a menu from the keyboard.
* Fixed: a viewer no longer saves its theme in the visitor's browser just by being shown, which let the first theme seen override every other viewer. A theme a visitor picked before this update has to be picked once more.
* Fixed: in Windows contrast themes (forced colours) the page's hidden text layer was painted over the page.
* Fixed: the page thumbnail panel opens on the current page, and opening it or turning a page no longer scrolls the whole web page.
* Fixed: keyboard use. The shortcuts guide can be scrolled, focus stays in the guide and the Share window and returns when they close, and closing the side panel or an empty search no longer loses your place.
* Fixed: on the Flipset dashboard and Shortcode Builder, admin notices appeared inside the page header.
* Developer: new filters `flipset/mobile_toolbar`, `flipset/page_scrubber`, `flipset/book_direction`, `flipset/link_lightbox_rules` and `flipset/review_notice`, and new events `flipset:autoflip`, `flipset:lightbox-open` and `flipset:lightbox-close`. `flipset:error` now carries `stage` and `kind`. See `docs/HOOKS.md`.
* Developer: viewer colours are CSS custom properties (`--flipset-accent`, `--flipset-toolbar-bg` and so on), listed in `docs/THEMING.md`. The document library no longer declares `--flipset-accent` on itself, so a value set on `:root` reaches it too.

= 1.2.0 =
* New: hide any PDF from the document library. Choose "Hide from library" under the file in Flipset → Docs & Features; it is left out of every library that lists all PDFs, including library search. Existing sites keep listing every PDF until a file is hidden.
* New: `ids` lists only the PDFs you name (`[flipset_library ids="12,34"]`), and `exclude` leaves some out. The Flipset Library block has a matching "Only these PDFs" picker.
* New: a Welcome screen under Flipset → Welcome, with four ways to embed a PDF, the main features, common questions, support links, the latest changes from this readme and the other free plugins by The Readscope (Install opens WordPress's own plugin window). It opens once after the first activation; bulk, network and WP-CLI activations and later reactivations do not redirect. Nothing on it is loaded from another site.
* New: a one-time notice on the Flipset screens explains that the library lists every Media Library PDF and how to change that.
* New: poster mode. A viewer can show the PDF's cover, its title and an Open button instead of loading straight away; PDF.js and the PDF download only when a visitor clicks. Turn it on per embed (`poster="true"`, the Shortcode Builder, the Flipset Viewer block, or the Elementor, Divi and Beaver Builder widgets) or for the whole site under Flipset → Settings. Without JavaScript the button opens the PDF directly.
* Improved: faster first page. On a post or page with a viewer that loads straight away, the browser starts fetching PDF.js from the page head instead of waiting for the footer, and fetches the PDF.js worker while idle. The first poster's cover image is fetched with high priority; later covers are lazy-loaded.
* Improved: page 1 of a large PDF shows sooner. The viewer now downloads only the parts of the file it needs (HTTP range requests) instead of streaming the whole file at the same time; on a slow connection a 1 MB PDF showed its first page in about half the time. Servers without range support still get a full download. The readme FAQ explains how to check your server.
* Improved: smaller downloads. Scripts and stylesheets now ship minified with source maps (built by esbuild), about 37% smaller in total; the viewer script goes from 94 KB to 46 KB. The readable files ship next to them and load when `SCRIPT_DEBUG` is on.
* Improved: the flipbook animation adapts to the device. It times each page turn; when frames drop it switches from the 16-strip bending page to 8 strips, then to a single page turned by the browser's own animation engine, which stays smooth on a busy phone. Phones with little memory start at 8 strips. The choice lasts for the browser session.
* Improved: lighter page turns. Pages the reader has already skipped past are no longer drawn: pressing Next quickly through seven pages now draws one page instead of seven.
* Improved: less memory on phones. Pages are drawn at no more than twice the screen's pixel density, with a size limit per page (smaller on phones and tablets), so zooming in on a large page no longer blanks it on iOS Safari or crashes the tab.
* Improved: the next page (or spread) is prepared while the browser is idle, so turning the page is quicker. Skipped on connections with Data Saver on or 2G.
* Improved: the library stylesheet now loads only on pages that show a library, not on every page.
* Fixed: on an HTTPS page, a PDF from your own site saved with an `http://` address (for example from before the site moved to HTTPS) showed a cross-origin error. Flipset now loads it over HTTPS.
* Fixed: Flipset widgets did not load or start in the Elementor editor preview.
* Fixed: on classic themes and Elementor pages the page jumped while a viewer or library loaded, because its stylesheet arrived in the page footer. It now loads in the page head. On a test page with five viewers the layout shift score fell from 0.44 to under 0.05.
* Fixed: library covers could fall short of their box when the theme sets `height: auto` on content images.
* Developer: new `flipset/poster_image_id`, `flipset/resource_hints`, `flipset/progressive_loading` and `flipset/head_styles` filters and `window.FlipsetPoster.init()`.
* Developer: new `flipset/welcome/sections`, `flipset/welcome/hero_actions` and `flipset/faq_items` filters and the `flipset/welcome/after_hero` action, so add-ons can add to the Welcome screen.

= 1.1.3 =
* Security: PDFs can no longer run generated code from their embedded fonts. Flipset now tells the bundled PDF.js not to use it (`isEvalSupported: false`) in the viewer, the thumbnail generator and the block editor preview.
* Security: a PDF address must be `http`, `https` or a site-relative path. `javascript:`, `data:`, `file:` and other schemes are refused in shortcodes, blocks, saved embeds and filters.
* Improved: PDF text sent from the browser for indexing is cut to the size limit before it is processed, and the stored page count is capped.
* Improved: Flipset → Docs & Features now documents the library's `order`, `sort_control`, `layout` and `layout_toggle` settings, the custom cover and sort and list features, and which PDF addresses are accepted.
* Improved: this readme has a Security section and answers for refused PDF links and for reporting a security problem.
* Added: a security policy (`SECURITY.md` on GitHub) with a private way to report vulnerabilities.
* Developer: new `Flipset_Viewer::sanitize_file_url()`; tests for the address rules and for `isEvalSupported`; a PHPStan job (report only) in CI; `docs/PDFJS.md` tracks the bundled PDF.js version and advisories.

= 1.1.2 =
* New: sort menu for the document library (`sort_control="true"`): Newest, Oldest, Title A–Z and Title Z–A. It re-sorts in place, keeps your search, goes back to page 1 and tells screen readers what changed.
* New: list layout for the library (`layout="list"`) and an optional grid / list switch for visitors (`layout_toggle="true"`). The visitor's choice is remembered in their own browser; nothing is stored on your site.
* New: library cards show the page count ("PDF · 12 pages · 198.9 KB") for PDFs whose text has been indexed in Flipset → Docs & Features. Nothing is shown when no page count is stored.
* New: the Flipset Library block has settings for the sort menu, the layout and the layout switch. Existing pages and blocks are unchanged unless you turn them on.
* Improved: code documentation and internal quality (every class and method is documented; the plugin passes its coding-standards check).
* Improved: this readme now has quick links, an at-a-glance summary, a quick start, a shortcode reference and more questions answered.
* Fixed: an unrecognised value in an on/off shortcode or block attribute (for example `search="maybe"`) fell back to "off" in 1.1.1; it now falls back to that attribute's default again.

= 1.1.1 =
* Improved: PDF library design. Cards have a consistent 3:4 cover, a two-line title and a muted "PDF · size" line; the grid follows the `columns` setting and drops to 2 columns on tablets and 1 on phones; clearer keyboard focus, hover that respects "reduce motion", RTL support, theme-friendly colours with AA contrast, a loading bar and a "No documents found" state.
* Improved: opening a document in the library moves focus into the viewer, and Esc closes it and returns focus to the card. After searching or changing page, focus stays on the library instead of jumping to the top of the page.
* Improved: the viewer says "Still loading…" if a very large file or a slow connection stalls for 20 seconds, instead of staying blank.
* Improved: toolbar buttons are 40px on touch tablets, not only on phones.
* Fixed: resizing or zooming while a PDF was still loading could stop a page from rendering ("Cannot use the same canvas…").
* Fixed: a library search with no results reloaded the whole page instead of updating in place, and a new search stayed on the old page number.
* Fixed: the Shortcode Builder made the page scroll sideways on phones, and its Copy / Create test page buttons ran off the card.
* Fixed: admin text in Bengali and other non-Latin languages now falls back to a system font that has those characters.

= 1.1.0 =
* New: choose your own cover image for any PDF. In Flipset → Docs & Features, use "Change cover" (and "Reset cover" to go back to the first page). The cover is used in the document library, the Open Graph and Twitter image, and the structured data.
* Improved: cleaner admin screens. One type scale, the Inter font bundled with the plugin (no request leaves your site), consistent weights and spacing, and better text contrast.
* Improved: Shortcode Builder tab labels no longer get cut off, and the cards on the Features screen line up.
* Fixed: tagged PDFs were reported as "Untagged" in the accessibility check.
* Added: an intro video on the plugin page.
* Developer: new `Flipset_Thumbnails::get_cover_id()` and `get_generated_id()`; `get_thumbnail_id()` now returns the custom cover when one is set.

= 1.0.0 =
* Initial release.
* PDF viewer with a bundled PDF.js build, shortcode, Gutenberg block and direct PDF URL embed.
* Page, continuous scroll, two-page spread and 3D flipbook views; light, dark and sepia themes.
* Document library shortcode and block, Shortcode Builder with saved embeds, and a Docs & Features screen.
* PDF text search in WordPress search, Open Graph image and structured data.
* Accessibility: keyboard control, screen reader announcements and tagged-PDF check.
* Elementor, Divi and Beaver Builder widgets; WPML and Polylang support; translation-ready.
* Public hooks and WP-CLI commands for developers.

== Upgrade Notice ==

= 2.1.0 =
A rebuilt block, ten page templates, image flipbooks, a click-to-load video block and a smoother 3D page turn. No settings change needed.

= 2.0.0 =
A new PDF engine (PDF.js 6.5). Browsers older than Chrome/Edge 125 or Safari 18 get a link to open the PDF. If you excluded Flipset's scripts from an optimisation plugin by hand, see Upgrading. No settings change needed.

= 1.5.0 =
Text View, PDF links that go to the exact spot, a REST API for developers and a WCAG 2.2 AA review. The last page is remembered again when a PDF is served from a signed address. No settings change needed.

= 1.4.0 =
PDF categories, bulk actions and switching from other PDF plugins. Gallery search results now show matching text from each PDF; snippets="false" turns that off.

= 1.3.1 =
Fixes pages with more than one viewer. Adds a Document Gallery screen, gallery view settings, a "Fit to the book" shape and plainer wording. No settings change needed.

= 1.3.0 =
Lightbox, right-to-left books, auto-flip, page slider, new themes and a bottom toolbar on phones. Visitors who picked a reading theme need to pick it once more.

= 1.2.0 =
Faster PDFs (page 1 first, smaller minified files, lighter page turns), poster mode, a Welcome screen and more library controls. No settings change needed.

= 1.1.3 =
Security hardening for PDF display and PDF addresses. Recommended for every site; no settings change.

= 1.1.2 =
Adds an optional sort menu and a grid / list layout to the document library (both off unless you turn them on). Library cards now also show a page count for PDFs that have one stored.

= 1.1.1 =
Redesigned document library cards (same shortcode and block settings) plus accessibility and mobile fixes. If your theme styles the `.flipset-library-*` classes, check the library page after updating.

= 1.1.0 =
Adds custom PDF cover images, cleaner admin typography and a fix for tagged PDFs being flagged as untagged. No settings change.

= 1.0.0 =
Initial release.
