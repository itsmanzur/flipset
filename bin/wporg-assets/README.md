# WordPress.org assets

Source and build scripts for everything in `.wordpress-org/` (deployed to the SVN `/assets` folder, never shipped in the plugin zip; see `.distignore` and `bin/build-zip.js`).

| Asset | Built by |
| --- | --- |
| `icon.svg`, `icon-animated.svg` | `node bin/wporg-assets/make-icon-svgs.js` (the artwork lives in that script) |
| `icon-128x128.png`, `icon-256x256.png`, `icon.svg` | `node bin/wporg-assets/build-icons.js` (source: `icon.svg`, after `make-icon-svgs.js`) |
| `icon-128x128.gif`, `icon-256x256.gif` | `FFMPEG=/path/to/ffmpeg node bin/wporg-assets/build-animated-icon.js` (source: `icon-animated.svg`; WordPress.org shows the GIF in place of the PNG) |
| `banner-1544x500.png`, `banner-772x250.png` and `-rtl` variants | `node bin/wporg-assets/build-banners.js` (source: `banner.html`) |
| `screenshot-1.png` … `screenshot-11.png` | `node bin/wporg-assets/screenshots.js [step ...]` |

Screenshot numbers match the captions under `== Screenshots ==` in `readme.txt`.

The scripts drive headless Edge or Chrome through `cdp.js` (no npm dependencies, Node 22+).

## Retaking the screenshots

The screenshots are real UI, taken from a throw-away WordPress site with fictional content.

1. Generate the sample PDFs: `node bin/wporg-assets/sample-pdfs.js` (writes `out/pdf/`).
2. Set up a scratch WordPress site with only this plugin active (no Pro), import the PDFs into the Media Library with a PDF category and tags each, give the catalogue the custom cover `out/pdf/cover.png`, and create these pages:
   - `view`: `[flipset]` with the catalogue, single-page view;
   - `flip`: the catalogue with `view="flip" page="2" align="wide"`;
   - `lib`: `[flipset_library columns="4" per_page="8" filter="true" sort_control="true" layout_toggle="true"]` in a wide group about 1040 px across;
   - `text`: the annual report (a tagged PDF) on page 2, for Text View;
   - `lbox`: the catalogue with `view="flip" lightbox="cover"`;
   - and two posts and a page that embed the other sample PDFs with `[pdf-embedder]`, `[dflip]` and `[pdfjs-viewer]`, so Switch to Flipset has something to show.
3. Save the admin login cookies as `out/cookies.json` (CDP `Network.setCookie` objects) and the page ids plus the catalogue PDF URL as `out/pages.json`: `{"view":13,"flip":14,"lib":15,"text":16,"lbox":17,"catUrl":"…"}`.
4. Run `node bin/wporg-assets/screenshots.js prep` once so thumbnails, text indexing and the tagged-PDF flag are generated, then run the numbered steps. Set `SITE` if the site is not on `http://127.0.0.1:8100`.

`out/` is git-ignored. Delete `out/cookies.json` and destroy the admin session when you are done.
