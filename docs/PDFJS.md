# Bundled PDF.js

Flipset renders PDFs with Mozilla PDF.js, shipped inside the plugin (no CDN).

| Item | Value |
|---|---|
| Version | 6.5.438 (`pdfjs-dist`, minified builds, `.mjs` saved as `.js`) |
| Modern build | `assets/vendor/pdfjs/modern/pdf.min.js`, `pdf.worker.min.js`, `pdf.renderer.min.js` (from `build/`) |
| Legacy build | `assets/vendor/pdfjs/legacy/pdf.min.js`, `pdf.worker.min.js`, `pdf.renderer.min.js` (from `legacy/build/`) |
| Image decoders | `assets/vendor/pdfjs/wasm/`: OpenJPEG (JPEG 2000), JBIG2 and qcms (colour) as WebAssembly, with plain-JS fallbacks for OpenJPEG and JBIG2 |
| Colour profile | `assets/vendor/pdfjs/iccs/CGATS001Compat-v2-micro.icc` (CMYK images) |
| Loader | `assets/js/flipset-pdfjs-loader.js` (handle `flipset-pdfjs`) |
| Licence | Apache-2.0 (see `assets/vendor/pdfjs/LICENSE-NOTICE.txt` and the licence files next to the decoders) |
| Listed in | `readme.txt` → FAQ, "Which third-party libraries does the plugin use?" |
| Checksums | `bin/vendor-checksums.json` (SHA-256 and upstream path of each file) |

Not bundled: the CMap files (`cmaps/`) and standard fonts (`standard_fonts/`). PDF.js 3.11.174 was shipped without them too; PDFs that need them render as they did before.

## How it loads

PDF.js is now an ES module, so it is not enqueued as a normal script. The loader is a small classic script that pages with a viewer get. When a viewer needs PDF.js it `import()`s the modern build if the browser has the newest built-ins that build expects (`Map.prototype.getOrInsertComputed`, `Math.sumPrecise`, `Uint8Array.fromBase64` and others), and the legacy build otherwise. If neither loads, the viewer shows "This browser cannot show the PDF here" with a link to open the file.

- Modern build: current Chrome, Edge, Firefox and Safari.
- Legacy build: Chrome 125+, Safari 18+, Firefox ESR.
- Anything older gets the "open the PDF" card instead of a broken viewer.

PDF.js's renderer worker (`pdf.renderer.min.js`) can draw pages on an `OffscreenCanvas` and copy each finished page onto the visible canvas, so drawing a heavy page does not hold up scrolling, page turns or typing. On a test page with 40,000 vector paths, the main thread did about 43% less work for the same four page renders. It is off by default: on screens with a device pixel ratio of 1 it leaves out thin letters such as "i" and "l" in small text (seen with PDF.js 6.5 in Chrome 156, headless and headed; a ratio of 2 is fine). The `flipset/worker_rendering` filter turns it on; retest that when PDF.js is updated. PDF.js uses it only where the browser has `OffscreenCanvas` and `document.fonts`, and draws on the main thread if the worker cannot load or start. One renderer worker runs per open document, next to the PDF.js worker that reads the file.

Pages with a viewer that loads straight away also get a `modulepreload` hint for the chosen build and a `prefetch` for its worker (and the renderer worker when it is on), added by a few lines of inline script (`flipset-pdfjs-hints`).

## Integrity check

`npm run build` first checks every script, decoder and colour profile under `assets/vendor` against `bin/vendor-checksums.json` and stops if a file differs, is missing, or is not listed. CI builds the plugin in the Plugin Check, Playwright and Lighthouse jobs, so a tampered or half-updated PDF.js fails the build. `.gitattributes` keeps Git from changing line endings in these files.

- `npm run verify:vendor` runs the check on its own.
- `npm run verify:vendor -- --upstream` also downloads the release from the npm registry and compares it byte for byte.

The current files were checked against `pdfjs-dist@6.5.438` on the npm registry on 2026-12-21 and match exactly.

## Upgrading

1. `node bin/update-pdfjs.js <version>` downloads the release, copies the files in, and rewrites `LICENSE-NOTICE.txt` and `bin/vendor-checksums.json`.
2. Set `Flipset_Viewer::PDFJS_VERSION` to the same version (a PHPUnit test checks they match).
3. Check the release notes for API changes in the calls Flipset makes (`getDocument`, `page.render`, `TextLayer`, `AnnotationLayer`, `getMarkInfo`, `getStructTree`, `GlobalWorkerOptions.rendererSrc`) and for new built-ins the modern build needs; add those to the check in `flipset-pdfjs-loader.js`.
4. With `flipset/worker_rendering` on, compare small text on a 1x screen with it off. If the thin letters are back, worker rendering can be turned on by default again.
5. Run `npm run verify:vendor -- --upstream`, the PHPUnit and Playwright suites, and test the viewer with the cache plugins listed in the readme.

## Known advisories and how Flipset handles them

| Advisory | Affects | Fixed upstream | Flipset mitigation |
|---|---|---|---|
| CVE-2024-4367 (a crafted PDF font could run script) | PDF.js before 4.2.67 | 4.2.67 | Fixed upstream in the bundled 6.5.438, which no longer has the option. Every `getDocument()` call still passes `isEvalSupported: false` (viewer, thumbnail generator, block editor preview) so a downgrade can never turn it back on; a PHPUnit test fails if a call is added without it. |

Confirm advisory details against upstream before quoting them: <https://github.com/mozilla/pdf.js/security/advisories>

## Monthly check

On the first working day of each month:

1. Read the PDF.js security advisories (link above) and the `pdfjs-dist` release notes.
2. If an advisory affects the bundled version, upgrade it (see Upgrading) and ship a patch release.
3. Update this file's table with the date checked.

Last checked: 2026-12-21.

## Rules for code in this repo

- Always pass `isEvalSupported: false` to `getDocument()`.
- Never enable `enableXfa` or load remote fonts for a PDF.
- Only http, https and site-relative PDF addresses may reach the page: use `Flipset_Viewer::sanitize_file_url()`.
