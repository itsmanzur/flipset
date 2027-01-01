# Flipset 2.3.0 — manual release checklist

CI already runs PHPUnit (PHP 7.4 and 8.2 on every push; every PHP from 7.4 to 8.5 and WordPress from 6.0 to the newest, with multisite, once a week), PHPCS, Plugin Check, Playwright and the Lighthouse budget. The items below need a person: a real device, assistive technology, another plugin or the WordPress.org account. Run them on a site with `WP_DEBUG` and `WP_DEBUG_LOG` on, and read `wp-content/debug.log` after each step. Mark each PASS / FAIL.

## Version

- [ ] `Version:` and `FLIPSET_VERSION` in `flipset.php` and `Stable tag` in `readme.txt` all say 2.3.0.
- [ ] `readme.txt` has a `= 2.3.0 =` changelog entry, an upgrade notice and a `= To 2.3.0 =` entry under Upgrading.
- [ ] `languages/flipset.pot` was generated after the last string change.
- [ ] CI is green on the commit being released.
- [ ] Before a major release: the minimum PHP was checked against https://api.wordpress.org/stats/php/1.0/ (policy in `SECURITY.md`, "PHP and WordPress").
- [ ] The full matrix is green on that commit: Actions → CI → Run workflow on `main`, then check every PHPUnit job and the coverage summary. (PHP 8.5 may be red without blocking; read why.)
- [ ] The visual tests ran, not skipped, in the Playwright job. If the look changed on purpose, the baselines were updated (Run workflow with *Update the visual baselines*) and the new images were looked at.

## Build the zip

- [ ] `npm run build:zip` writes `flipset.zip`.
- [ ] The zip has `*.min.js` / `*.min.css` next to the readable files, and no `tests/`, `docs/`, `bin/`, `.github`, `.claude`, `translations-src/`, `vendor/`, `node_modules/` or hidden files.

## Fresh install

- [ ] Upload `flipset.zip` via Plugins → Add New → Upload and activate. The Welcome screen opens once.
- [ ] One top-level **Flipset** menu: Dashboard, Embed a PDF, Document Gallery, My PDFs, Settings. Welcome and Switch are tabs on the Settings screen.
- [ ] Upload a PDF, click **Embed**, paste the shortcode into a page. It renders on the front end.
- [ ] No "Powered by Flipset" link under any viewer unless Settings → Credit link is ticked.

## Upgrade from 2.2.0

- [ ] On a site with 2.2.0, saved embeds and settings, upload the 2.3.0 zip and choose **Replace current with uploaded**.
- [ ] Settings, saved embeds, hidden-from-library flags and pages look as before.
- [ ] No redirect to the Welcome screen and nothing new in `debug.log`.
- [ ] Pages with Flipset blocks open in the editor without a "block contains unexpected content" message.

## Embed flow (wp-admin)

- [ ] Embed a PDF: **Save this embed**, use `[flipset id="N"]`. Edit the embed; the front end updates. **Duplicate** and **Delete** work.
- [ ] Block editor: insert **Flipset Viewer**, pick a PDF, preview shows page 1. Insert it with a saved embed.
- [ ] A core File block with a PDF turns into Flipset Viewer from the block switcher. The Viewer, Flipbook and Lightbox Button variations insert.

## New in 2.3.0

- [ ] **Search in a PDF**: the marks sit exactly on the words in page, spread, flip and scroll view, also after zooming.
- [ ] **Scroll view** on a long PDF: scrolling up does not jump, and zoom keeps the place.
- [ ] **Pinch zoom** on a real iPhone and Android phone: the spot between the fingers stays put.
- [ ] **Gallery search**: open My PDFs until it finishes reading, then search for a word from late in a long PDF; the result opens at that word.
- [ ] **Password-protected page** with a PDF: before the password, the page source has no PDF link or text.

## From 2.1.0

- [ ] **Viewer block**: on the newest WordPress and on 6.0, add a PDF by drop, upload, Media Library and link; change every sidebar control; type the title in the page; save, reload and check the front end.
- [ ] **Templates**: "Flipset Templates" shows in the top bar next to the document tools (also with Elementor active). Search, filter, preview and insert; a selected Viewer block's PDF goes into the template.
- [ ] **Image flipbook**: pick pictures, reorder them, open as a 3D book and in scroll view; thumbnails, lightbox cover and Print work; Download, search and Text View are not offered.
- [ ] **Video block**: YouTube, Vimeo and an MP4. In the Network tab nothing loads from the video's site before Play. With the site's own picture as the cover, only that picture loads.
- [ ] **3D page turn** on a real phone and an older laptop: even, without a stop at the start; pressing Next quickly several times ends on the right page.

## From 2.0.0

- [ ] **New engine on real browsers**: Chrome, Edge, Firefox and Safari (desktop and phone) open a PDF in every view; zoom, search, Text View, thumbnails, Print and Download work. Small text looks right on a normal (1x) desktop screen.
- [ ] **Older browser** (Chrome or Edge older than 125, or Safari older than 18; BrowserStack is fine): the card "This browser cannot show the PDF here" shows, and its link opens the file.
- [ ] **PDF images**: a PDF with JPEG 2000 or JBIG2 images (scans) and one with CMYK colours show their pictures, not blank boxes.
- [ ] **Network tab**: nothing loads from another site; PDF.js comes from `assets/vendor/pdfjs/modern/` (or `legacy/`), and no `pdf.renderer` file loads unless `flipset/worker_rendering` is on.
- [ ] **Worker rendering** (optional): with `add_filter( 'flipset/worker_rendering', '__return_true' );` the viewer still works; note whether thin letters go missing at 1x.
- [ ] **Optimisation plugins**: WP Rocket, LiteSpeed Cache or Autoptimize with JS minify, combine and defer on: the viewer still opens on a cached page.
- [ ] **Every admin screen** opens without notices in `debug.log` (Dashboard, Embed a PDF, Document Gallery, My PDFs, Settings, Welcome, Switch to Flipset).
- [ ] **Docs**: the readme links to the changelog, roadmap, support and What's new pages open on the docs site.

## From 1.5.0

- [ ] **Text View**: More tools → Text View (or `T`) on a tagged PDF shows headings, lists and tables; on an untagged one a note says the order is the file's. It follows page changes, grows with zoom, takes each reading theme, and `hide="textview"` removes it.
- [ ] **Text View with a screen reader** (NVDA or VoiceOver): headings and lists are announced as such; the document language is used.
- [ ] **PDF links**: a link to another page lands on the exact spot; Back (or `Alt` + `←`) returns. A link to another site says it opens a new tab.
- [ ] **Text selection**: drag across a page with gaps; the selection does not jump to the top, and pasted text has no ligatures or soft hyphens.
- [ ] **Arrow keys** on a zoomed page move around the page before turning it. Switched-on items in More tools show a check mark.
- [ ] **REST API**: with an application password, `GET /wp-json/flipset/v1/embeds` and `/documents` answer; without one they answer 401. Create, change and delete a saved embed; hide a PDF from galleries and show it again.
- [ ] **Docs**: the readme's links to the accessibility statement and REST API pages open on the docs site.
- [ ] **WordPress 6.0** (if you keep such a site): `[flipset_library columns="2"]` shows two columns.

## From 1.4.1 (never released on its own)

- [ ] **Last page remembered with a signed file address**: with an add-on (or the `flipset/viewer_file_url` filter) that serves the PDF from an address that changes, read to page 5, reload a while later: the viewer opens on page 5 at the same zoom.
- [ ] **Rotate event**: in the browser console, `document.addEventListener('flipset:rotate', e => console.log(e.detail))`, press R in a viewer: the event shows the new angle, and `Flipset.get(viewer).getRotation()` returns it.
- [ ] **Gallery text exclusion**: a snippet that adds a PDF ID with `flipset/library_text_excluded_ids` stops that PDF matching words from inside it; its title still finds it.

## From 1.4.0

- [ ] **Categories and tags**: add them under Media, give some PDFs a category, then `[flipset_library filter="true"]`. Filtering, Back and Forward keep the right documents.
- [ ] **Load more** and **search snippets**: `pagination="load_more"`; a search shows matching text under results. `snippets="false"` hides it.
- [ ] **Card styles**: `card="minimal"` and `card="overlay"`, with `description="true"`, on a phone too.
- [ ] **My PDFs bulk actions**: add and remove a category and tags, hide from galleries and show again.
- [ ] **Saved embeds**: tags, tag search and "used in"; deleting one in use warns first.
- [ ] **Welcome wizard**: make a draft page with the sample PDF and with an uploaded one.
- [ ] **Switch to Flipset** (copy of a site with DearFlip, PDF Embedder, EmbedPress, Real3D or PDF.js Viewer): convert a page, check it, undo it. Hidden or password-protected books are left for you to replace.
- [ ] **Settings**: search, export to a file and import it on another site.
- [ ] **Block**: the live preview follows the settings; the Brochure and Menu patterns insert.
- [ ] **Tools → Site Health** shows the four Flipset checks without a critical error.
- [ ] **Multisite**: network-activate, add a site, then delete the plugin.
- [ ] **Keyboard only**: go through the new gallery controls, the bulk bar, the wizard and the Switch screen without a mouse.

## Viewer checks (from 1.3.0)

- [ ] **Real phone** (iOS Safari and Android Chrome): toolbar at the bottom, hides while reading, a tap brings it back; pinch, double-tap, drag and swipe; page slider with a finger.
- [ ] **Lightbox**: button, cover and link. Esc, close button and backdrop close it; the page behind does not scroll.
- [ ] **PDF links in a lightbox** (Settings): matching links open in it; Ctrl-click still opens the PDF.
- [ ] **Right-to-left** book with an Arabic or Urdu PDF in flip view.
- [ ] **Auto-flip**: pauses on hover and in a hidden tab; does not start with "reduce motion" on.
- [ ] **Themes**: auto follows the device; high contrast; a per-embed accent colour; dark, light and glass toolbars.
- [ ] **Windows contrast theme** (a real one, not browser emulation): toolbar, slider, thumbnails and page text are usable.
- [ ] **Screen reader** (NVDA or VoiceOver): page changes, loading, errors, the More menu and the lightbox are announced sensibly.
- [ ] **Password PDF**: the prompt works and focus stays in the viewer after unlocking.
- [ ] **Slow connection**: skeleton and progress bar, then page 1.
- [ ] A missing PDF shows the explanation and **Try again**.
- [ ] A PDF with roman-numeral page labels shows them and accepts them in the page box.
- [ ] Flip view: a short page-turn sound plays on each turn (there is no mute control).
- [ ] Fullscreen and Presentation (enable them in Settings first).

## Other plugins

- [ ] **Yoast SEO** or **Rank Math** active: Flipset outputs no Open Graph tags.
- [ ] **Elementor**, **Divi** and **Beaver Builder**: the widgets appear and render. Without them nothing fatals.
- [ ] A page-cache plugin (WP Rocket, LiteSpeed Cache, W3TC): the viewer works on a cached page, also with "minify/defer JS", including the lightbox's first click.
- [ ] A theme with a fixed header and a classic theme: sizing, sticky toolbar and wide/full alignment look right.

## Languages

- [ ] After a string change: update `translations-src/*.po`, then run `node bin/build-languages.js`. It writes the `.mo` and `.json` files in `languages/`, which ship in the zip.
- [ ] Site Language = **বাংলা** and one more: the admin and the block editor sidebar show no English strings.
- [ ] Upload `translations-src/*.po` to translate.wordpress.org for review (the `.po` files are not in the zip).

## Uninstall (disposable site)

- [ ] Delete the plugin. `flipset_settings`, `flipset_welcome_seen`, `flipset_review`, saved embeds, PDF categories and tags, Flipset post meta and thumbnails are gone; **PDFs and other media stay**.

## Docs site

- [ ] `node bin/build-docs.js` leaves `docs/site/` unchanged (the pages are up to date).
- [ ] `docs/site/` is uploaded to `https://flipset.thereadscope.com/docs/` **before** the release: the Switch to Flipset screen links there.

## WordPress.org

- [ ] Plugin Check on the uploaded zip shows 0 errors.
- [ ] `readme.txt` passes the WordPress.org readme validator.
- [ ] SVN: `trunk/` matches the zip, `tags/2.3.0/` copied from it.
- [ ] SVN `assets/` matches `.wordpress-org/`, including the new banner, `screenshot-1.png` to `screenshot-11.png` and `blueprints/blueprint.json`. Live Preview opens the demo.
- [ ] The plugin page shows 2.3.0 and an update appears on a 2.2.0 site.
- [ ] `git tag 2.3.0` on the released commit and push the tag.

## What Print should produce

Print renders the PDF pages again off-screen at a fixed print size (about A4 at 200 dpi, rotation kept), so the output does not depend on the on-screen zoom. A new tab opens, shows the loading text, then the browser print dialog opens by itself. One PDF page is one sheet, with no blank sheet at the end. The page numbers are also sent in the `flipset:print` event (`detail.pages`).

| View | Sheets in the print preview |
|------|-----------------------------|
| Page | The current page only. |
| Spread | The two pages shown side by side, as two sheets. Page 1 (the cover) prints alone. |
| Flip | Same as spread: the two visible pages (the cover or the last odd page prints alone). |
| Scroll | Every page that is at least partly visible in the scroll area, in order (usually 1 to 3 pages, at most 24). |
| Any view, container narrower than 640px | Spread and flip show a single page there, so the current page only. |

Also check:

- [ ] **Single-page PDF**: exactly one sheet in all four views.
- [ ] **Password PDF**: pressing Print before unlocking does nothing (no empty tab); after unlocking it prints normally.
- [ ] **Large PDF** (hundreds of pages): Print only renders the pages listed above and opens the dialog within a few seconds. Each sheet is capped at 16 megapixels.
- [ ] **Popup blocker on**: nothing prints and nothing breaks; allowing popups for the site fixes it.
- [ ] If page rendering ever fails, the new tab shows the PDF file itself so it can be printed from the browser's own viewer.
