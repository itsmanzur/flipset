# Flipset roadmap

What is being built for the free Flipset plugin, and what came out recently. Plans can change; this page is updated with every release. Every change, version by version, is in the [changelog](changelog.html).

## Now: 2.0.0, a new engine

A faster, more modern core. There are no new settings to learn, and existing pages keep working. Status on 22 December 2026:

| Item | Status |
| --- | --- |
| PDF.js 6.5, with a separate build for older browsers | Done |
| Pages drawn in a background worker, so scrolling and page turns stay smooth | Ready, off by default |
| The admin code split into one part per screen | Done |
| The viewer code split into modules | Done |
| PHP 7.4 stays the minimum, with a written policy for when that changes | Done |
| Upgrade notes for every version since 1.0 | Done |
| This roadmap, a public changelog, a support page and GitHub Discussions | Done |
| A new WordPress.org banner and screenshots, and a 2.0 announcement | In progress |

Drawing pages in a background worker stays off until PDF.js draws small text correctly with it on ordinary desktop screens. Developers can try it with the `flipset/worker_rendering` filter.

## Recently released

- **1.5.0** (December 2026): Text View, links inside a PDF that go to the exact spot, a REST API for developers, and a WCAG 2.2 AA review.
- **1.4.0** (December 2026): PDF categories and tags, Load more and search snippets in galleries, bulk actions in My PDFs, saved-embed tags, and Switch to Flipset for moving from other PDF plugins.
- **1.3.0 and 1.3.1** (December 2026): lightbox mode, PDF links that open in a lightbox, right-to-left books, auto-flip, a page slider, and the Document Gallery screen.

## After 2.0

Nothing is promised yet. The next version is chosen from what people ask for: the ideas with the most votes in [GitHub Discussions](https://github.com/itsmanzur/flipset/discussions/categories/ideas), and the questions that come up most in the [support forum](https://wordpress.org/support/plugin/flipset/).

## Suggest something

- **An idea or a feature you miss:** post it in [Ideas](https://github.com/itsmanzur/flipset/discussions/categories/ideas), or vote for one that is already there.
- **A bug you can repeat:** open an [issue on GitHub](https://github.com/itsmanzur/flipset/issues/new/choose).
- **A question about your site:** ask in the [support forum](https://wordpress.org/support/plugin/flipset/). See [Getting help](support.html) for how quickly you can expect an answer.
