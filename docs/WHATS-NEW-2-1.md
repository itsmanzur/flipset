# What's new in Flipset 2.1

Flipset 2.1 is about the block editor: a rebuilt Flipset Viewer block, ready-made page templates, flipbooks made from pictures, and a video block that waits for a click. The 3D page turn is smoother too. Existing pages keep working and need no change.

## A new Flipset Viewer block

- **Add a PDF your way.** Drop it on the empty block, upload it, pick it from the Media Library, or paste its link.
- **Choose from pictures.** How the PDF opens (one page, two pages, 3D book, scroll) and where it shows (in the page, or behind a pop-up button, cover or link) are picture cards.
- **Type in the page.** The title and the button or link text are edited where they show.
- **Block toolbar.** Change how it opens, set the page it opens on, or replace the PDF.
- **Settings and Styles.** On WordPress 6.2 and newer the sidebar has a Settings tab (document, reading, where it shows) and a Styles tab (size, reader look). Older versions show one list.

## Page templates

Ten layouts: a hero with a flipbook, brochure, restaurant menu, magazine issue, report with download, catalogue grid, annual report, research paper, event programme and newsletter archive.

1. In the block editor, press **Flipset Templates** in the top bar. In an empty Flipset Viewer block you can also press **Start from a template**.
2. Search, or filter by category. **Preview** shows a template in full.
3. Press **Insert**, then change the texts, colours and PDF as you like.

If a Flipset Viewer block with a PDF is selected, the template takes its place and gets that PDF.

## A flipbook from pictures

1. Add the Flipset Viewer block and choose **Use images instead**.
2. Pick pictures from the Media Library. Their order is the page order; **Edit images** changes it later.
3. Choose how it opens, for example as a 3D book.

In a shortcode, list the attachment IDs: `[flipset images="12,34,56" view="flip"]`. A flipbook can have up to 500 pictures.

Download, search and Text View are off, because there is no PDF behind the pages. Give each picture alternative text in the Media Library, so that people who use a screen reader know what is on it.

## The Flipset Video block

Paste a YouTube or Vimeo link, or use a video file (MP4, WebM or OGG). Visitors see a cover with a Play button. The player loads only when they press Play: YouTube from its no-cookie address, Vimeo with its "do not track" option on.

- **Cover.** Pick a picture from your Media Library. Using YouTube's or Vimeo's own picture is possible, but off by default: visitors' browsers then load that picture when the page opens, before anyone presses Play.
- **Shape.** Wide, classic, square, tall (for Shorts and Reels) or cinema.
- **Without JavaScript** the Play link opens the video on its own site.

If your privacy policy lists outside services, add YouTube or Vimeo when you start using this block.

## A smoother page turn

The page in the 3D book used to stop at the start of a turn and rush through the middle. It now lifts and lands evenly, and the work for the next pages waits until the page has landed.

## For developers

- `flipset/video_embed_url` changes the address the video player loads. See [Hooks](hooks.html).
- `flipset/viewer_atts` also receives `images`.
- The Flipset Viewer block is written as ES modules in `src/blocks/viewer`, bundled into `assets/js/flipset-block.js` by `npm run build`. Change the modules, not the built file.

## Before you update

Most sites need to do nothing. The five old block patterns are replaced by the ten templates; pages made from the old ones stay as they are. The full list is under [Upgrading](changelog.html#upgrading) in the changelog.
