# Flipset roadmap

What is being built for the free Flipset plugin, and what came out recently. Plans can change; this page is updated with every release. Every change, version by version, is in the [changelog](changelog.html).

## Latest: 2.1.0, a better block editor (December 2026)

Building pages with Flipset in the block editor is easier, and a flipbook no longer has to start from a PDF. Existing pages keep working. What is in it, with how-tos in [What's new in 2.1](whats-new-2-1.html):

| Item | Status |
| --- | --- |
| The Flipset Viewer block rebuilt: picture choices, typing in the page, a clearer sidebar | Done |
| Ten page templates, opened from the editor's top bar | Done |
| Flipbooks made from pictures in the Media Library | Done |
| A video block for YouTube, Vimeo and video files that loads on click | Done |
| A smoother 3D page turn | Done |

## Next: 2.2.0, lighter and simpler

| Item | Status |
| --- | --- |
| Galleries that send a fraction of the HTML | Done, waiting for release |
| A simpler admin menu, and a Dashboard that shows what needs attention | Done, waiting for release |
| A reader that fits the page on phones | Done, waiting for release |

## Recently released

- **2.1.1** (December 2026): a new order of words in the plugin's name on WordPress.org, and a rewritten plugin page. Nothing changes in the viewer.
- **2.0.0** (December 2026): a new PDF engine (PDF.js 6.5) with a separate build for older browsers, the code split into modules, upgrade notes for every version, and a public roadmap, changelog and support page. Drawing pages in a background worker is ready but off by default, until PDF.js draws small text correctly with it on ordinary desktop screens; developers can try it with the `flipset/worker_rendering` filter.
- **1.5.0** (December 2026): Text View, links inside a PDF that go to the exact spot, a REST API for developers, and a WCAG 2.2 AA review.
- **1.4.0** (December 2026): PDF categories and tags, Load more and search snippets in galleries, bulk actions in My PDFs, saved-embed tags, and Switch to Flipset for moving from other PDF plugins.
- **1.3.0 and 1.3.1** (December 2026): lightbox mode, PDF links that open in a lightbox, right-to-left books, auto-flip, a page slider, and the Document Gallery screen.

## After 2.1

Nothing is promised yet. The next version is chosen from what people ask for: the ideas with the most votes in [GitHub Discussions](https://github.com/itsmanzur/flipset/discussions/categories/ideas), and the questions that come up most in the [support forum](https://wordpress.org/support/plugin/flipset/).

## Suggest something

- **An idea or a feature you miss:** post it in [Ideas](https://github.com/itsmanzur/flipset/discussions/categories/ideas), or vote for one that is already there.
- **A bug you can repeat:** open an [issue on GitHub](https://github.com/itsmanzur/flipset/issues/new/choose).
- **A question about your site:** ask in the [support forum](https://wordpress.org/support/plugin/flipset/). See [Getting help](support.html) for how quickly you can expect an answer.
