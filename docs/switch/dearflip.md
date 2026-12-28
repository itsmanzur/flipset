# Switching from DearFlip to Flipset

Flipset can find the DearFlip books in your posts and pages and rewrite them as Flipset viewers that open in flip view.

## What is converted

| In DearFlip | In Flipset |
|-------------|------------|
| `[dflip source="…"]` | The same PDF, as a flipbook |
| `[dflip id="…"]`, a saved book with a PDF | The book's PDF, as a flipbook |
| `type="thumb"` | A cover that opens in a lightbox |
| `type="button"` | A button that opens in a lightbox, with the same text |
| `height` | The same height |
| Download turned off for a saved book | Download turned off |

## What you do by hand

- A shortcode that shows several books (`books="…"`): make a gallery with `[flipset_library]`.
- A book made of images rather than a PDF: upload it as a PDF first.
- A hidden, draft, private or password protected book: switching it would make the PDF public, so it is listed and left alone.

## How to switch from DearFlip to Flipset

1. Install and activate Flipset. Leave DearFlip active for now.
2. Open **Flipset → Settings → Switch to Flipset**. It lists the posts and pages with an embed, and shows what each one would become.
3. Tick the pages you want to change and press **Switch the ticked pages**.
4. Look at those pages. Each one has an **Undo** button on the same screen.
5. When nothing on your site needs DearFlip any more, deactivate it.

Only the pages you tick are changed, and only their content. The original is kept for Undo. DearFlip and its data are not touched. Undo is refused for a page you edited after switching, so your edits are not lost: use the page's revisions there.

## What the Switch to Flipset screen does not change

- Widgets, theme template files and page builder layouts are not searched.
- Pages built with Elementor or Beaver Builder are listed, but you change them in the builder.
- One scan lists up to 200 pages, newest first. Switch those and reload to see the rest.
- Your account needs permission to save unfiltered HTML. On a multisite network that usually means a network administrator.
- Colours, toolbar choices and other design settings of the old plugin are not copied. Set them once under **Flipset → Settings**.

---

Tested with DearFlip 2.4.37 (the free version). Its premium version was not tested. Flipset is not affiliated with the makers of DearFlip.
