# Switching from Real3D Flipbook to Flipset

Flipset can find Real3D Flipbook shortcodes and rewrite them as Flipset viewers that open in flip view.

## What is converted

| In Real3D Flipbook | In Flipset |
|--------------------|------------|
| `[real3dflipbook pdf="…"]` | The same PDF, as a flipbook |
| `[real3dflipbook id="…"]`, a saved book with a PDF | The book's PDF, as a flipbook |
| Start page | The same starting page |
| Lightbox mode | A lightbox, opened by a button with your text, or by the cover |

## What you do by hand

- A shortcode that shows several books (by category, author or `id="all"`): make a gallery with `[flipset_library]`.
- A book made of page images rather than a PDF: upload it as a PDF first.

## How to switch from Real3D Flipbook to Flipset

1. Install and activate Flipset. Leave Real3D Flipbook active for now.
2. Open **Flipset → Settings → Switch to Flipset**. It lists the posts and pages with an embed, and shows what each one would become.
3. Tick the pages you want to change and press **Switch the ticked pages**.
4. Look at those pages. Each one has an **Undo** button on the same screen.
5. When nothing on your site needs Real3D Flipbook any more, deactivate it.

Only the pages you tick are changed, and only their content. The original is kept for Undo. Real3D Flipbook and its data are not touched. Undo is refused for a page you edited after switching, so your edits are not lost: use the page's revisions there.

## What the Switch to Flipset screen does not change

- Widgets, theme template files and page builder layouts are not searched.
- Pages built with Elementor or Beaver Builder are listed, but you change them in the builder.
- One scan lists up to 200 pages, newest first. Switch those and reload to see the rest.
- Your account needs permission to save unfiltered HTML. On a multisite network that usually means a network administrator.
- Colours, toolbar choices and other design settings of the old plugin are not copied. Set them once under **Flipset → Settings**.

---

Tested with Real3D Flipbook Lite 5.9. The premium version was not tested. Flipset is not affiliated with the makers of Real3D Flipbook.
