# Flipset 1.3.1 — manual release checklist

CI already runs PHPUnit (PHP 7.4 and 8.2), PHPCS, Plugin Check, Playwright and the Lighthouse budget. The items below need a person: a real device, assistive technology, another plugin or the WordPress.org account. Run them on a site with `WP_DEBUG` and `WP_DEBUG_LOG` on, and read `wp-content/debug.log` after each step. Mark each PASS / FAIL.

## Version

- [ ] `Version:` and `FLIPSET_VERSION` in `flipset.php` and `Stable tag` in `readme.txt` all say 1.3.1.
- [ ] `readme.txt` has a `= 1.3.1 =` changelog entry and upgrade notice.
- [ ] `languages/flipset.pot` was generated after the last string change.
- [ ] CI is green on the commit being released.

## Build the zip

- [ ] `npm run build:zip` writes `flipset.zip`.
- [ ] The zip has `*.min.js` / `*.min.css` next to the readable files, and no `tests/`, `docs/`, `bin/`, `.github`, `.claude`, `translations-src/`, `vendor/`, `node_modules/` or hidden files.

## Fresh install

- [ ] Upload `flipset.zip` via Plugins → Add New → Upload and activate. The Welcome screen opens once.
- [ ] One top-level **Flipset** menu: Dashboard, Embed a PDF, Document Gallery, My PDFs, Settings, Welcome.
- [ ] Upload a PDF, click **Embed**, paste the shortcode into a page. It renders on the front end.
- [ ] No "Powered by Flipset" link under any viewer unless Settings → Credit link is ticked.

## Upgrade from 1.3.0

- [ ] On a site with 1.3.0, saved embeds and settings, upload the 1.3.1 zip and choose **Replace current with uploaded**.
- [ ] Settings, saved embeds, hidden-from-library flags and pages look as before.
- [ ] No redirect to the Welcome screen and nothing new in `debug.log`.
- [ ] Pages with Flipset blocks open in the editor without a "block contains unexpected content" message.

## Embed flow (wp-admin)

- [ ] Embed a PDF: **Save this embed**, use `[flipset id="N"]`. Edit the embed; the front end updates. **Duplicate** and **Delete** work.
- [ ] Block editor: insert **Flipset Viewer**, pick a PDF, preview shows page 1. Insert it with a saved embed.
- [ ] A core File block with a PDF turns into Flipset Viewer from the block switcher. The Viewer, Flipbook and Lightbox Button variations insert.

## New in 1.3.1

- [ ] **Two or more viewers** on one page: each stands on its own; `?` opens the shortcuts and Share opens its window.
- [ ] **Fit to the book** with a wide and a tall PDF, in page, spread and flip views, on a computer and a phone.
- [ ] **Editor**: the blocks are under **Flipset** with coloured icons; the preview follows Shape, Height and View; a Bengali PDF shows its text.
- [ ] **Document Gallery**: pick PDFs, set how they open, make the draft page and check it on the front end. The same settings work in an Elementor, Divi or Beaver Builder widget.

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

- [ ] Site Language = **বাংলা**: note which new 1.3.1 strings are still English until translate.wordpress.org has them.

## Uninstall (disposable site)

- [ ] Delete the plugin. `flipset_settings`, `flipset_welcome_seen`, `flipset_review`, saved embeds, Flipset post meta and thumbnails are gone; **PDFs and other media stay**.

## Docs site

- [ ] `node bin/build-docs.js` leaves `docs/site/` unchanged (the pages are up to date).
- [ ] `docs/site/` is uploaded to `https://flipset.thereadscope.com/docs/` **before** the release: the Switch to Flipset screen links there.

## WordPress.org

- [ ] Plugin Check on the uploaded zip shows 0 errors.
- [ ] `readme.txt` passes the WordPress.org readme validator.
- [ ] SVN: `trunk/` matches the zip, `tags/1.3.1/` copied from it.
- [ ] SVN `assets/` matches `.wordpress-org/`, including `blueprints/blueprint.json`. Live Preview opens the demo.
- [ ] The plugin page shows 1.3.1 and an update appears on a 1.3.0 site.
- [ ] `git tag 1.3.1` on the released commit and push the tag.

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
