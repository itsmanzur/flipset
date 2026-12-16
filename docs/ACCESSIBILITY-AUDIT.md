# Accessibility review: WCAG 2.2 AA

**Date:** 16 December 2026
**Version:** 1.5.0 in development (after commit 3ce9875)
**Scope:** the front-end viewer (every view, reading theme and toolbar style, the More tools menu, dialogs, lightbox, poster, error states, text view, links inside a PDF), the document gallery, and seven admin screens (Dashboard, Embed a PDF, Document Gallery, My PDFs, Settings, Welcome, Switch to Flipset).

This is a review by the developers, not a third-party audit or a conformance claim. What it did not cover is listed at the end.

## How it was checked

1. **Automated rules.** axe-core 4.14 through `@axe-core/playwright`, WCAG 2.0, 2.1 and 2.2 A and AA rules, on 25 states (`tests/e2e/a11y.spec.js`). Only Flipset's own markup is scanned. CI fails on any serious or critical result.
2. **Scripted checks** in the same spec: a Tab walk through the viewer that fails if a control has no focus indicator, a 320 CSS pixel viewport that fails on sideways scrolling, the arrow keys on a zoomed page, and the Hand Tool's name and state.
3. **Measured by hand** in Chrome: contrast of toolbar icons, labels and focus outlines in every reading theme and toolbar style, and the WCAG text-spacing overrides (line height 1.5, letter spacing 0.12em, word spacing 0.16em, paragraph spacing 2em).
4. **Behaviour tests** for the new reading features (`tests/e2e/reading.spec.js`), with a tagged three-page PDF made by `bin/make-tagged-pdf.js`.

## What was found and fixed

| WCAG | Problem | Fix |
|------|---------|-----|
| 1.1.1, 4.1.2 | Page images (`role="img"`) had no name until the first page change | Each page image is named "Page N of M" from the moment it is drawn |
| 1.3.1, 1.3.2 | The page was only an image plus an invisible text layer; headings, lists and tables in a tagged PDF were lost | New Text View: the page as HTML in reading order, built from the PDF's structure tree, with its language (`lang`) and image descriptions |
| 1.4.1 | Switched-on items in the More tools menu differed from the others by a tint only | A check mark is drawn on every item that is on |
| 1.4.3 | Settings tab counts were 4:1 on the accent colour | Darker pill behind the count (now above 4.5:1) |
| 2.1.1 | A page bigger than the view (zoomed in, fit to width) could be moved only by dragging | The arrow keys scroll it first and turn the page once that edge is reached |
| 2.4.3 | Following a link inside the PDF left focus on a link that had gone | Focus stays in the viewer; a Back button and `Alt` + `←` return to the earlier page |
| 2.4.4, 4.1.2 | Links inside a PDF had no accessible name | Named after the words they cover; internal links say which page they go to, links to other sites say they open a new tab |
| 2.5.3 | View Mode and the poster's Open link were named differently from what they show; Hand Tool renamed itself "Text select" when switched on | Each name starts with, or is, its visible text; Hand Tool keeps its name and reports its state with `aria-checked` |
| 2.5.8 | The page slider and the My PDFs row actions were below 24 by 24 pixels | Both are at least 24 pixels high |
| 3.3.2, 4.1.2 | The code box on Embed a PDF had no label | Labelled "Code to copy" |
| 4.1.2 | Hand Tool, Auto-flip and Presentation Mode used `aria-pressed` on menu items, which is not allowed there | `role="menuitemcheckbox"` with `aria-checked` |
| 4.1.2 | The dashboard's recent PDFs were buttons with `role="listitem"` | A labelled group of buttons |

## Criteria checked without a finding

| WCAG | Result |
|------|--------|
| 1.4.4, 1.4.10 | At 320 CSS pixels nothing scrolls sideways; the toolbar wraps. Text View text reflows and follows zoom |
| 1.4.11 | Toolbar icons and focus outlines are at least 7:1 against the toolbar in every reading theme and toolbar style (dark, light, and glass over its darkest-to-lightest gradient) |
| 1.4.12 | With the text-spacing overrides no text is cut off; menu items wrap |
| 1.4.13 | No hover content of our own besides the page slider preview, which shows only while the slider is dragged |
| 2.1.2 | Only the lightbox keeps focus inside, by design, and `Esc` closes it |
| 2.1.4 | Single-key shortcuts work only while the viewer has focus |
| 2.2.2 | The auto-flip slideshow has a pause control and `S`, holds while a pointer rests on the book, a dialog is open or the text view is shown, and does not start by itself for visitors who ask for reduced motion |
| 2.4.7 | Every control reached with `Tab` in the viewer shows a focus indicator |
| 2.4.11 | Nothing of ours covers a focused control completely; the Back button sits in a corner of the page area |
| 2.5.1, 2.5.7 | Swipe, pinch, drag-to-turn and the hand tool all have buttons or keys that do the same |
| 3.1.2 | Text View sets `lang` from the PDF, and from the structure element when it has its own |
| 3.3.8 | The password field for a protected PDF is a plain password field that allows paste |
| 4.1.3 | Page changes and search results are announced through live regions. "Copied!" in the Share window was not: its text is now a live region too |

## Not covered, and known gaps

- **No screen reader was used.** Names, roles and states were checked from the accessibility tree and axe, not by listening with NVDA, JAWS, VoiceOver or TalkBack. That should be done before any conformance claim.
- **Admin screens** had axe scans and a keyboard check of the controls named above, not a full manual review.
- **The PDF is the author's.** A PDF without tags has no reading order to follow: Text View then shows the text in the order the file stores it and says so. Scanned PDFs have no text at all. Flipset → My PDFs marks untagged files.
- **Link names are approximate.** They come from the words under the link's area on the page, which can include a neighbouring word or miss a hyphenated one.
- **PDF form fields and JavaScript are not supported**, so fillable forms in a PDF are shown but cannot be filled in the viewer.
- **Colour inside the page** (a PDF's own text and charts) is the author's. The dark and sepia reading themes invert or tint the page image, which can change how its colours look; the high-contrast theme leaves pages as they are, and Text View shows the words in the theme's own colours.

## Keeping it true

`tests/e2e/a11y.spec.js` runs on every push. A new control, view or theme should get a scan there, and this file should be updated when a review is repeated.
