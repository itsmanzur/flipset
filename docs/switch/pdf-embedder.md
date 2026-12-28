# Switching from PDF Embedder to Flipset

Flipset can find PDF Embedder blocks and shortcodes and rewrite them as Flipset viewers. Blocks stay blocks, shortcodes stay shortcodes.

## What is converted

| In PDF Embedder | In Flipset |
|-----------------|------------|
| PDF Embedder block | Flipset block |
| `[pdf-embedder url="…"]` | `[flipset file="…"]` |
| `width`, `height` | The same size |
| `page` | The same starting page |
| No download or print button in its free viewer | Download and print turned off, so visitors get nothing new |

If you want download or print buttons after switching, turn them on in the block or remove `download="false"` and `print="false"` from the shortcode.

## What you do by hand

- An embed with no PDF address saved in it is listed with a note.

## How to switch from PDF Embedder to Flipset

1. Install and activate Flipset. Leave PDF Embedder active for now.
2. Open **Flipset → Settings → Switch to Flipset**. It lists the posts and pages with an embed, and shows what each one would become.
3. Tick the pages you want to change and press **Switch the ticked pages**.
4. Look at those pages. Each one has an **Undo** button on the same screen.
5. When nothing on your site needs PDF Embedder any more, deactivate it.

Only the pages you tick are changed, and only their content. The original is kept for Undo. PDF Embedder and its data are not touched. Undo is refused for a page you edited after switching, so your edits are not lost: use the page's revisions there.

## What the Switch to Flipset screen does not change

- Widgets, theme template files and page builder layouts are not searched.
- Pages built with Elementor or Beaver Builder are listed, but you change them in the builder.
- One scan lists up to 200 pages, newest first. Switch those and reload to see the rest.
- Your account needs permission to save unfiltered HTML. On a multisite network that usually means a network administrator.
- Colours, toolbar choices and other design settings of the old plugin are not copied. Set them once under **Flipset → Settings**.

---

Tested with PDF Embedder 5.0.2 (the free version). Its premium versions were not tested. Flipset is not affiliated with the makers of PDF Embedder.
