# Bundled PDF.js

Flipset renders PDFs with Mozilla PDF.js, shipped inside the plugin (no CDN).

| Item | Value |
|---|---|
| Version | 3.11.174 (`pdfjs-dist`, minified legacy build: `legacy/build/`) |
| Files | `assets/vendor/pdfjs/pdf.min.js`, `assets/vendor/pdfjs/pdf.worker.min.js` |
| Licence | Apache-2.0 (see `assets/vendor/pdfjs/LICENSE-NOTICE.txt`) |
| Listed in | `readme.txt` → Third-party libraries |
| Checksums | `bin/vendor-checksums.json` (SHA-256 of each file) |

## Integrity check

`npm run build` first checks every script under `assets/vendor` against `bin/vendor-checksums.json` and stops if a file differs, is missing, or is not listed. CI builds the plugin in the Plugin Check, Playwright and Lighthouse jobs, so a tampered or half-updated PDF.js fails the build. `.gitattributes` keeps Git from changing line endings in these files.

- `npm run verify:vendor` runs the check on its own.
- `npm run verify:vendor -- --upstream` also downloads the release from the npm registry and compares it byte for byte. Use it when upgrading: copy the new files in, update the version and hashes in `bin/vendor-checksums.json`, then run it.

The current files were checked against `pdfjs-dist@3.11.174` on the npm registry on 2026-12-16 and match exactly.

## Why 3.11.174

It is the last PDF.js release that ships a classic (non-module) build, which works with every caching and minifying plugin Flipset supports. Moving to a current release needs a module worker and a compatibility pass; that is scheduled for Flipset 2.0.

## Known advisories and how Flipset handles them

| Advisory | Affects | Fixed upstream | Flipset mitigation |
|---|---|---|---|
| CVE-2024-4367 (a crafted PDF font could run script) | PDF.js before 4.2.67 | 4.2.67 | Every `getDocument()` call passes `isEvalSupported: false` (viewer, thumbnail generator, block editor preview). A PHPUnit test fails if a call is added without it. Shipped in 1.1.3. |

Confirm advisory details against upstream before quoting them: <https://github.com/mozilla/pdf.js/security/advisories>

## Monthly check

On the first working day of each month:

1. Read the PDF.js security advisories (link above) and the `pdfjs-dist` release notes.
2. If an advisory affects 3.11.174 and `isEvalSupported: false` is not enough of a mitigation, ship a patch release with a backported fix or bring the 2.0 engine upgrade forward.
3. Update this file's table with the date checked.

Last checked: 2026-11-19.

## Rules for code in this repo

- Always pass `isEvalSupported: false` to `getDocument()`.
- Never enable `enableXfa` or load remote fonts for a PDF.
- Only http, https and site-relative PDF addresses may reach the page: use `Flipset_Viewer::sanitize_file_url()`.
