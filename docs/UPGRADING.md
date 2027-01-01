# Upgrading from older versions

Updates keep your settings, saved embeds, shortcodes, blocks and pages. This page lists what works differently after updating to 2.0.0 or an older version, newest first. Versions not listed need nothing. Newer versions are in the Upgrading section of the [readme](../readme.txt) and on the [changelog page](https://flipset.thereadscope.com/docs/changelog.html#upgrading).

## To 2.0.0

* Older browsers: the new PDF.js needs Chrome or Edge 125, Safari 18, or a current Firefox. Older ones see "This browser cannot show the PDF here" with a link to open the file.
* Drawing pages in a background worker is off by default: on most desktop screens it leaves out thin letters in small text. To try it: `add_filter( 'flipset/worker_rendering', '__return_true' );`
* Optimization plugins: WP Rocket, LiteSpeed Cache, Autoptimize, W3 Total Cache and SiteGround Optimizer are still kept away from Flipset's files. If you excluded Flipset's scripts by hand elsewhere, also exclude `flipset-pdfjs-loader.js` and everything under `assets/vendor/pdfjs/` (now in `modern/` and `legacy/` folders).
* PHP 7.4 and WordPress 6.0 are still the minimum.
* Developers: `Flipset.pdfjsLib` exists only after `Flipset.loadPdfjs()` has resolved, `FlipsetConfig.workerSrc` is gone, and direct PDF.js code must follow the PDF.js 6 API (docs/JS-API.md).
* Developers: the admin screens moved from `Flipset_Admin` to classes in `includes/admin/`. `Flipset_Admin` keeps its constants and `sanitize_settings()`, `enqueue_admin_assets()`, `faq_items()`, `render_faq_list()` and `feature_cards()`.
* Developers: the viewer's source is the ES modules in `src/viewer`, built into `assets/js/flipset-viewer.js` by `npm run build`; change the modules, not the built file.

## To 1.4.0

* Gallery search results show the matching text from inside each PDF. Add `snippets="false"` to a gallery to turn that off.

## To 1.3.1

* The admin menus are now called Embed a PDF, Document Gallery and My PDFs, and the Flipset Library block is called Flipset Gallery. Shortcodes, block names and page addresses did not change.

## To 1.3.0

* A reading theme a visitor had picked before this version has to be picked once more.
* Developers: `flipset:error` carries `stage` and `kind`, and the gallery no longer sets `--flipset-accent` on itself, so a value set on `:root` reaches it.

## To 1.2.0

* A gallery that lists every PDF keeps doing so. To leave a PDF out, use "Hide from library" in My PDFs, or list the PDFs you want with `ids`.
* PDFs are downloaded in parts (HTTP range requests) so page 1 shows sooner. Servers without range support still get the whole file.
* Scripts and stylesheets load minified. Set `SCRIPT_DEBUG` to `true` in `wp-config.php` to load the readable files.

## To 1.1.2

* An unrecognised value in an on/off attribute (for example `search="maybe"`) uses that attribute's default again, as before 1.1.1.

## To 1.1.0

* Developers: `Flipset_Thumbnails::get_thumbnail_id()` returns the custom cover when a PDF has one.
