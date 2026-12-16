# Flipset tests

Dev-only. Excluded from the WordPress.org zip via `.distignore`.

## PHPUnit

```bash
composer install
bash bin/install-wp-tests.sh wordpress_test root root 127.0.0.1 latest
composer phpunit
```

Covers `Flipset_Loader`, `Flipset_Viewer`, `Flipset_Thumbnails`, and `Flipset_Library`. Needs bash, Subversion, and a MySQL client (GitHub Actions provides these; Local on Windows typically does not).

## Playwright

Needs Docker (wp-env). Default admin is `admin` / `password`.

```bash
npm install
npx wp-env start
npx playwright install chromium
npm run test:e2e
```

### Visual regression

`tests/e2e/visual.spec.js` takes screenshots of the viewer in every reading theme (light, dark, sepia, high contrast), both toolbar styles, the text view and the More tools menu, at desktop (1280 × 800) and phone (390 × 844) size, and compares them with the images in `tests/e2e/visual.spec.js-snapshots/`.

Fonts and anti-aliasing differ from one system to another, so the committed baselines are made on Linux in CI and the tests run only on Linux. A test with no baseline yet is skipped, not failed.

- **A change that is meant to look different:** Actions → CI → Run workflow, tick *Update the visual baselines*. The `Update visual baselines` job takes new screenshots and commits them to the branch. Look at the images in that commit before you release.
- **A failure you did not expect:** the `playwright-report` artifact of the failed run has the expected, actual and diff images.
- **On Windows or macOS:** `FLIPSET_VISUAL=1 FLIPSET_VISUAL_UPDATE=1 npx playwright test tests/e2e/visual.spec.js --update-snapshots=all` makes baselines for your system (ignored by git), then `FLIPSET_VISUAL=1 npx playwright test tests/e2e/visual.spec.js` compares with them. Handy to check a CSS change before you push.

## GitHub Actions

Push or pull request runs PHPCS, PHPStan (report only), Plugin Check, PHPUnit (PHP 7.4 / WP 6.7.2, PHP 8.2 / latest, and multisite), Playwright (including the visual tests) and the Lighthouse budget.

Every Monday, and when run by hand (Actions → CI → Run workflow), PHPUnit runs on the full matrix (PHP 7.4 to 8.5, WordPress 6.0 to latest) and a coverage report is added to the run summary.
