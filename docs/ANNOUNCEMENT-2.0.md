<!--
Draft for GitHub Discussions → Announcements, to post on the day 2.0.0 is on WordPress.org.
Title: Flipset 2.0 is out: a new PDF engine
Not shipped in the plugin.
-->

Flipset 2.0 is on WordPress.org. It puts a new engine under the viewer you already use. Your settings, saved embeds, shortcodes, blocks and pages keep working.

**What changes**

- **PDF.js 6.5**, up from 3.11: better images (JPEG 2000, JBIG2), CMYK colours and several years of fixes. Flipset picks the modern or the legacy build for each browser, and everything is still bundled with the plugin.
- **Browsers:** Chrome or Edge 125, Safari 18 or a current Firefox. Older browsers get a link to open the PDF instead of a broken viewer.
- **Background drawing, opt-in:** `add_filter( 'flipset/worker_rendering', '__return_true' );` draws pages in a background thread. It is off by default because on ordinary desktop screens it still leaves out thin letters in small text.
- **For developers:** the viewer is now ES modules in `src/viewer`, the admin is one class per screen in `includes/admin/`, and PDF.js code must follow the PDF.js 6 API.

**Before you update:** if you excluded Flipset's scripts from an optimisation plugin by hand, add `flipset-pdfjs-loader.js` and `assets/vendor/pdfjs/` to that list.

What's new in 2.0: https://flipset.thereadscope.com/docs/whats-new-2-0.html
Changelog and upgrade notes: https://flipset.thereadscope.com/docs/changelog.html
Roadmap: https://flipset.thereadscope.com/docs/roadmap.html

Something broken? Ask in the [support forum](https://wordpress.org/support/plugin/flipset/) or open an [issue](https://github.com/itsmanzur/flipset/issues/new/choose). Every new topic gets a first answer within 2 working days. Ideas for 2.1 go to [Ideas](https://github.com/itsmanzur/flipset/discussions/categories/ideas).
