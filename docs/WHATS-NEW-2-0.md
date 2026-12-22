# What's new in Flipset 2.0

Flipset 2.0 puts a new engine under the viewer you already use. Your settings, saved embeds, shortcodes, blocks and pages keep working, and there are no new settings to learn.

## A new PDF engine

Flipset now draws PDFs with PDF.js 6.5, up from 3.11. That brings several years of PDF.js fixes, among them:

- images in JPEG 2000 and JBIG2, decoded with WebAssembly,
- CMYK colours shown with a colour profile, closer to print,
- the current text, link and annotation layers.

PDF.js comes in two builds. Flipset picks the one the browser can run: the modern build for current browsers, the legacy build for somewhat older ones. It is all still bundled with the plugin. Nothing is loaded from another site.

## Which browsers

The viewer needs Chrome or Edge 125, Safari 18 or a current Firefox. An older browser sees "This browser cannot show the PDF here" and a link to open the file, instead of a viewer that does not work.

## Smoother pages for heavy PDFs, when you want it

PDF.js 6 can draw pages in a background thread, so scrolling, page turns and typing stay smooth while a heavy page draws. On a test page with 40,000 vector paths, the main thread did about 43% less work.

It is off by default for now. On most desktop screens it leaves out thin letters such as "i" and "l" in small text. If your visitors mostly use high-density screens and your PDFs are heavy, you can try it:

```php
add_filter( 'flipset/worker_rendering', '__return_true' );
```

Check your own documents on an ordinary monitor first. It will be turned on by default once PDF.js draws small text correctly with it.

## For developers

- The viewer's source is now ES modules in `src/viewer`, bundled into the same `assets/js/flipset-viewer.js` by `npm run build`. Change the modules, not the built file.
- The admin screens moved from `Flipset_Admin` into one class per screen in `includes/admin/`. `Flipset_Admin` keeps its constants and its public helpers.
- `Flipset.pdfjsLib` exists after `Flipset.loadPdfjs()` has resolved. `FlipsetConfig.workerSrc` is gone, and code that calls PDF.js directly must follow the PDF.js 6 API. See the [JavaScript API](js-api.html).
- PHP 7.4 and WordPress 6.0 stay the minimum. The project's security policy now says when that will change: when fewer than 5% of sites run the oldest PHP, or WordPress drops it, announced one release ahead.

## Help and ideas, in the open

- The [changelog](changelog.html) lists every release, with notes on what to check when you update.
- The [roadmap](roadmap.html) shows what is being built.
- [Getting help](support.html) says where to ask. Every new forum topic, GitHub issue and discussion gets a first answer within 2 working days.
- Ideas go to [GitHub Discussions](https://github.com/itsmanzur/flipset/discussions/categories/ideas), where you can also vote for the ones already there.

## Before you update

Most sites need to do nothing. Two cases need a look:

- If you excluded Flipset's scripts from an optimisation plugin by hand, also exclude `flipset-pdfjs-loader.js` and everything under `assets/vendor/pdfjs/`. Flipset still keeps WP Rocket, LiteSpeed Cache, Autoptimize, W3 Total Cache and SiteGround Optimizer away from its files by itself.
- If your own code uses PDF.js through Flipset, read the developer notes above.

The full list is under [Upgrading](changelog.html#upgrading) in the changelog.
