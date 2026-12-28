# Switching from EmbedPress to Flipset

Flipset replaces only the PDFs. Videos, maps and everything else you embed with EmbedPress stay as they are, so you can keep it for those.

## What is converted

| In EmbedPress | In Flipset |
|---------------|------------|
| EmbedPress PDF block, or the general block showing a PDF | Flipset block |
| `[embedpress]` with a PDF address, `[embedpress_pdf]` | `[flipset file="…"]` |
| `width`, `height` | The same size |
| Flipbook viewer style | Flip view |
| Lightbox, button or text link display | The same, with your button or link text |
| Download turned off | Download turned off |

## What you do by hand

- A locked or scheduled PDF, or one with content protection: switching would show it to everyone, so it is listed and left alone.
- A PDF whose address does not end in `.pdf` is not recognised in the general block or `[embedpress]`.

## How to switch from EmbedPress to Flipset

1. Install and activate Flipset. Leave EmbedPress active for now.
2. Open **Flipset → Settings → Switch to Flipset**. It lists the posts and pages with an embed, and shows what each one would become.
3. Tick the pages you want to change and press **Switch the ticked pages**.
4. Look at those pages. Each one has an **Undo** button on the same screen.
5. When nothing on your site needs EmbedPress any more, deactivate it.

Only the pages you tick are changed, and only their content. The original is kept for Undo. EmbedPress and its data are not touched. Undo is refused for a page you edited after switching, so your edits are not lost: use the page's revisions there.

## What the Switch to Flipset screen does not change

- Widgets, theme template files and page builder layouts are not searched.
- Pages built with Elementor or Beaver Builder are listed, but you change them in the builder.
- One scan lists up to 200 pages, newest first. Switch those and reload to see the rest.
- Your account needs permission to save unfiltered HTML. On a multisite network that usually means a network administrator.
- Colours, toolbar choices and other design settings of the old plugin are not copied. Set them once under **Flipset → Settings**.

---

Tested with EmbedPress 4.8.0 (the free version). EmbedPress Pro was not tested. Flipset is not affiliated with the makers of EmbedPress.
