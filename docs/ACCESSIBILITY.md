# Accessibility statement

Flipset is a PDF viewer, flipbook and document gallery for WordPress. We want everyone who visits a site that uses it to be able to read its documents, whatever way they use the web, and everyone who runs the site to be able to manage them.

This statement covers Flipset 1.5.0 and was written on 16 December 2026.

## Standard and status

We aim for the Web Content Accessibility Guidelines (WCAG) 2.2 at level AA.

We do **not** yet claim conformance. Our own review checked Flipset against the level A and AA criteria and fixed what it found, but it was done by the developers, without a test by people who use a screen reader. The parts we know fall short are listed under [Known gaps](#known-gaps). The full record is in the [accessibility review](ACCESSIBILITY-AUDIT.md).

## What this covers

- **The viewer** on your site: every view (page, flipbook, scroll), the toolbar and More tools menu, the reading themes, search, thumbnails, outline, dialogs, the lightbox, the poster and the error messages.
- **The document gallery** made by the library shortcode or block.
- **The admin screens** Flipset adds: Dashboard, Embed a PDF, Document Gallery, My PDFs, Settings, Welcome and Switch to Flipset.

It does not cover your theme, other plugins, or the PDFs themselves: what is inside a PDF is up to whoever made it. See [What site owners can do](#what-site-owners-can-do).

## What works today

- **Keyboard.** Every control can be reached and used with the keyboard, with a visible focus indicator. Shortcuts work only while the viewer has focus, and `?` lists them. The full table is in the [keyboard guide](KEYBOARD.md).
- **Text View.** More tools → Text View, or `T`, shows the page as text that wraps, in reading order. In a tagged PDF it keeps the headings, lists, tables, image descriptions and language. It follows page turns and zoom, and uses the reading theme's colours.
- **Screen reader support.** Buttons, menus and dialogs have names, roles and states. Page changes, search results and "Copied!" are announced. Each page image is named "Page N of M".
- **Links inside a PDF** are named after the words they cover. Internal links say which page they go to, and links to other sites say they open a new tab. After a jump, a Back button or `Alt` + `←` returns to the earlier page.
- **Seeing the page.** Light, dark, sepia and high-contrast reading themes, Windows contrast themes (forced colours) respected, zoom in the viewer up to 300 percent, and no sideways scrolling at 320 CSS pixels wide (the same as 400 percent browser zoom on a 1280 pixel screen).
- **Motion.** If the visitor asks for reduced motion, page turns are not animated and the slideshow does not start by itself. The slideshow can always be paused with its button or `S`.
- **Without JavaScript** a plain link to the PDF is shown.
- **For editors.** Flipset → My PDFs marks PDFs that are not tagged for accessibility, so they can be fixed at the source.

## How we keep it working

- Every change to Flipset runs automated checks with axe-core on 25 states of the viewer, gallery and admin, plus scripted keyboard, focus and small-screen checks. The build fails on any serious or critical result.
- The review is repeated for releases that change the viewer, and the [accessibility review](ACCESSIBILITY-AUDIT.md) is updated with what it found.
- The automated tests run in Chrome. Other browsers are checked by hand from time to time, not on every change.

## Known gaps

- **Not tested with a screen reader.** Names, roles and states were checked in the browser's accessibility tree, not by listening with NVDA, JAWS, VoiceOver or TalkBack. Reports from people who use one are especially welcome.
- **Untagged and scanned PDFs.** A PDF without tags has no reading order: Text View shows the text in the order the file stores it and says so. A scanned PDF has no text to show at all.
- **Link names are approximate.** They come from the words under the link's area on the page, which can include a neighbouring word or miss part of a hyphenated one.
- **PDF forms cannot be filled in.** Form fields are shown, but the viewer does not let you type into them.
- **Colours inside the page** belong to the PDF. The dark and sepia themes invert or tint the page image, which can change how its colours look. Text View shows the words in the theme's own colours.
- **Admin screens** had automated checks and a keyboard check of the controls we changed, not a full manual review.

## What site owners can do

Flipset can only pass on what the PDF contains.

- Publish **tagged PDFs**. Word, Google Docs, InDesign and Acrobat can all export them. Give images alternative text and set the document's language and title.
- Avoid scanned pages. If a PDF must be a scan, run OCR on it first.
- Keep **Text View** and **Download** available. Some readers prefer to open the file in their own PDF reader or assistive software. (Both can be hidden with the `hide` attribute; we suggest leaving them on.)
- Give each viewer a **title** (the `title` attribute or the block's Title field), so it has a clear name on a page with more than one.
- Check Flipset → My PDFs for files marked untagged.

## Report a problem

If something in Flipset is hard or impossible to use, please tell us. Accessibility problems are treated as bugs.

- **GitHub:** open an issue at [github.com/itsmanzur/flipset/issues](https://github.com/itsmanzur/flipset/issues) and put "Accessibility" in the title.
- **WordPress.org:** post in the [support forum](https://wordpress.org/support/plugin/flipset/)

It helps to include:

- the address of the page, or a PDF we can test with (only one you are happy to share in public);
- your browser and device, and any assistive technology with its version;
- what you tried to do, what happened, and what you expected.

If the problem is a security issue, do not post it in public. Use the [private security report](https://github.com/itsmanzur/flipset/security/policy).

If you visit a site that uses Flipset and cannot read a document there, the site's owner can also help: they can send you the PDF or its content in another format.
