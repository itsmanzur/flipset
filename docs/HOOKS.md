# Flipset developer hooks

Flipset (free) is a complete PDF viewer with nothing locked or limited, and no paid features bundled. It exposes WordPress filters and actions so a separate add-on or theme can replace rendering, inject a toolbar, change the credit link, or extend functionality without modifying this plugin.

You can build your own companion extension with this public contract. You do not need undocumented internals.

The front-end JavaScript API (`Flipset.get()`) and the `flipset:*` browser events are at the end of this file. Every entry says in which version it was added. What Flipset promises about these hooks, and how one is retired, is in [Compatibility promise](#compatibility-promise).

Hook names use a slash namespace (`flipset/did_thing`) by design. All live PHP hooks follow that style.

**Viewer pipeline (in order):** saved-embed merge (`id`) → `shortcode_atts()` → `flipset/viewer_atts` → empty-file check → `flipset/pre_render_viewer` → `flipset/before_viewer` → toolbar (`flipset/download_url`) → `flipset/show_branding` → `flipset/viewer_file_url` → `flipset/viewer_html`.

---

## Compatibility promise

Since 1.5.0. Flipset's version numbers follow [semantic versioning](https://semver.org/): MAJOR.MINOR.PATCH.

### What is public

These are the public contract. Code that uses only them keeps working across minor and patch releases:

- Every filter and action in this file: its name, its parameters (order, type and meaning), what it returns, and when it runs where this file says so.
- The JavaScript API and the `flipset:*` events in [JS-API.md](JS-API.md), with the `detail` fields listed there.
- The REST routes under `flipset/v1` in [REST-API.md](REST-API.md).
- The shortcode attributes, the block attributes, the `hide` names and the CSS custom properties in [THEMING.md](THEMING.md).

### What is not

These may change in any release, without notice:

- PHP classes, their methods and properties, even when they are `public` in PHP. Use a hook instead; if none fits, ask for one.
- The viewer's HTML and CSS class names, apart from `.flipset-viewer`, the element the JavaScript API and events use.
- AJAX actions, nonces, option names, post meta keys and the database.
- Anything in the JavaScript that `Flipset.get()` does not return, and the bundled PDF.js (use `window.Flipset.pdfjsLib` as JS-API.md explains).
- Admin screens, their markup and their wording.

### What each kind of release may do

| Release | May | May not |
|---------|-----|---------|
| Patch (1.5.1) | Fix bugs and security problems | Add, change or remove anything public |
| Minor (1.6.0) | Add hooks, events, routes, attributes and fields. Add a parameter at the end of a hook, which existing callbacks can ignore. Deprecate something | Remove or rename anything public, change its parameters or what it returns |
| Major (2.0.0) | Remove what was deprecated. Change a hook when there is no other way, said in the upgrade notice | Remove something that was never deprecated, without a note in the upgrade notice |

A security fix may break this promise when there is no safe alternative. The changelog then says so.

### How a hook is retired

1. In a minor release it is marked **Deprecated since X.Y.0**, with what to use instead, here and in the changelog.
2. It keeps working. Flipset calls it through `apply_filters_deprecated()` or `do_action_deprecated()`, so with `WP_DEBUG` on WordPress logs a notice, but only on sites that actually use it.
3. It is removed no earlier than the next major release, and at least six months after it was deprecated.

The same steps apply to JavaScript API members, events and their fields, REST fields and routes (a new namespace, `flipset/v2`, replaces `flipset/v1` instead of changing it), shortcode attributes and CSS custom properties.

No hook is deprecated today.

### Kept honest by tests

`tests/php/test-hooks-contract.php` fails the build when a `flipset/` hook in the code is missing from this file, when this file lists a hook the code does not have, when an entry has no **Since**, or when an event the viewer dispatches is missing from [JS-API.md](JS-API.md).

---

## `flipset/loaded`

**Type:** action
**Since:** 1.1.0
**Fired from:** `Flipset::run()` in `includes/class-flipset.php`

Runs once after every free-plugin component (saved embeds, viewer, thumbnails, SEO, accessibility, compat, builders, library, block, auto-embed and, on admin screens, the admin classes) has run its `init()`.

**Parameters**

None.

Use this when your add-on needs Flipset’s classes to already exist, instead of racing `plugins_loaded`.

```php
add_action( 'flipset/loaded', function () {
	if ( class_exists( 'Flipset_Viewer' ) ) {
		// Safe to call Flipset APIs or enqueue companion assets.
	}
} );
```

---

## `flipset/pro_loaded`

**Type:** action (fired by the add-on, **consumed** by free)
**Since:** 1.1.0
**Consumed in:** `Flipset_Loader::is_pro_active()` via `did_action( 'flipset/pro_loaded' )`

The free plugin does **not** fire this. An add-on must fire it on `plugins_loaded` **before** Flipset boots (Flipset free runs at priority `20`). Also define `FLIPSET_PRO_VERSION`. Both are required for `Flipset_Loader::is_pro_active()` to return true (unless overridden by `flipset/is_pro_active`).

```php
add_action( 'plugins_loaded', function () {
	if ( ! defined( 'FLIPSET_PRO_VERSION' ) ) {
		define( 'FLIPSET_PRO_VERSION', '1.0.0' );
	}
	do_action( 'flipset/pro_loaded' );
}, 5 );
```

---

## `flipset/is_pro_active`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Loader::is_pro_active()` in `includes/class-flipset-loader.php`

Overrides add-on active detection. The default is `defined( 'FLIPSET_PRO_VERSION' ) && did_action( 'flipset/pro_loaded' )`.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$pro_confirmed` | `bool` | Built-in detection result |

The result is **cached** on the first call for the rest of the request. Hook this filter before anything that calls `Flipset_Loader::is_pro_active()` (for example on `plugins_loaded` priority `15`, before Flipset’s `20`).

```php
add_filter( 'flipset/is_pro_active', function ( $pro_confirmed ) {
	// Force add-on detection on a staging site without the companion add-on installed.
	if ( defined( 'WP_ENVIRONMENT_TYPE' ) && 'local' === WP_ENVIRONMENT_TYPE ) {
		return true;
	}
	return $pro_confirmed;
} );
```

---

## `flipset/feature_enabled`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Loader::is_feature_enabled()` in `includes/class-flipset-loader.php`

Per-feature extension gate. Flipset free has no bundled paid features. If an add-on is not active, this filter never runs — the method returns `false`. If an add-on **is** active, the default passed in is `true` for **every** key; return `false` for any feature the add-on does not enable.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$enabled` | `bool` | Default `true` when an add-on is active |
| `$feature_key` | `string` | The feature key your add-on asks about. Free defines none and locks nothing |

```php
add_filter( 'flipset/feature_enabled', function ( $enabled, $feature_key ) {
	$licensed = array( 'bookmarks' );
	return in_array( $feature_key, $licensed, true );
}, 10, 2 );
```

---

## `flipset/viewer_atts`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Viewer::render_shortcode()` in `includes/class-flipset-viewer.php`

Runs immediately after `shortcode_atts()`, which fills defaults from Flipset → Settings (width, height, theme, lazy loading) and, when `id` is set, after the saved embed's configuration has been merged (explicit attributes win). Swap `file`, `width`, `height`, `mode`, `view` and so on without replacing the whole viewer. The empty-file check runs **after** this filter, so you can inject a missing file URL.

Used by `[flipset]` and by anything that calls `render_shortcode()` (the viewer block, the library’s in-place embeds).

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$atts` | `array` | See the attribute table below |

**Attributes** (every key is always present; booleans arrive as strings such as `'true'` / `'false'`, or `''` for "use the Settings default"):

| Key | Values / default |
|-----|------------------|
| `id` | Saved embed ID (`flipset_embed` post) or `''` |
| `file` | PDF URL (required, unless `images` is set) |
| `images` | Since 2.1.0. Comma list of image attachment IDs: the pictures become the pages, in that order, and `mode` becomes `images`. When `file` is empty it is set to the first picture. Download, search and the text view are switched off. Anything that is not an image in the Media Library is skipped |
| `width`, `height` | CSS size; defaults from Settings (`100%` / `600px`) |
| `ratio` | Shape of the viewer as `W:H` or `W/H`, from 1:5 to 5:1; replaces `height`. Empty by default. Passed on as CSS `aspect-ratio` (`16 / 9`) |
| `max_height` | CSS size the viewer may not exceed. It never gets shorter than 280px |
| `align` | `wide`, `full` or `''`. Adds the theme's `alignwide` / `alignfull` class and drops `width`. Ignored for a lightbox; the block aligns its own wrapper |
| `sticky` | `true` keeps the toolbar on screen while the page scrolls past the viewer. Phones with the bottom toolbar and lightboxes are not affected |
| `mode` | `pdf` (default), or `images` for a flipbook made of pictures (set from `images` after this filter). Other values are reserved for add-ons: read it in `flipset/pre_render_viewer` to render something other than a PDF |
| `page` | Start page, default `1` |
| `title` | Optional caption |
| `theme` | `light`, `dark`, `sepia`, `contrast` or `auto` (dark for visitors whose device asks for dark); `''` or left out uses Settings → Default theme. A theme the visitor picks with the toggle wins over it |
| `accent` | Accent colour for this viewer, `#rgb` or `#rrggbb`, with or without `#`; `''` (default) uses the site colour |
| `toolbar` | `dark`, `light` or `glass`; `''` (default) uses Settings → Toolbar style. The colours behind each style are CSS custom properties, see [THEMING.md](THEMING.md) |
| `view` | `page` (default), `scroll`, `spread`, `flip` (3D flipbook). Anything else falls back to `page`; `spread` and `flip` fall back to `page` in containers narrower than 640px |
| `download`, `print`, `search`, `share`, `shortcuts`, `presentation`, `fullscreen`, `autoflip` | `true` / `false` / `''` (Settings default) |
| `theme_btn` | `true` / `false` / `''` — the reading theme toggle button |
| `hide` | Comma list of controls to hide: `nav`, `zoom`, `fit`, `rotate`, `view`, `textview`, `pan`, `download`, `print`, `search`, `theme`, `share`, `shortcuts`, `presentation`, `fullscreen` |
| `loading` | `eager` (default) or `lazy` |
| `hash` | `true` (default) — sync `#page=N` in the URL |
| `resume` | `true` (default) — remember the last page in `localStorage` |
| `poster` | `true` / `false`; default from Settings → Poster mode. `true` prints the cover and an Open link and loads PDF.js only on click |
| `direction` | `auto` (default), `ltr` or `rtl`. `rtl` makes a right-to-left book: first page on the right, page turns, arrow keys, swipes, the page slider, the toolbar and the side panel all mirror. `auto` follows the PDF's own reading direction (its "Direction" viewer preference, `R2L` for most Arabic, Hebrew and manga PDFs) and falls back to left to right |
| `autoflip` | Seconds between page turns of the auto-flip slideshow, from 2 to 120. Empty or `0` (the default) leaves the slideshow off and hides its menu item. It starts by itself when the book is on screen, unless the visitor asks for reduced motion; they can press play in the More menu or press `S` |
| `autoflip_loop` | `true` starts again from page 1 after the last page. By default the slideshow stops there |
| `lightbox` | `button`, `cover` (alias `thumbnail`) or `link`: print that control instead of the viewer and open the viewer in a dialog on click. Empty (the default) keeps the viewer in the page. The scripts load on the first click, like poster mode, and without JavaScript the control is a link to the PDF. A lightbox ignores `poster` |
| `label` | Text of the lightbox button, cover button or link. Default: `Open document` (the title for `link`) |

Return an array. Non-array values are discarded and treated as empty attributes.

```php
add_filter( 'flipset/viewer_atts', function ( $atts ) {
	if ( function_exists( 'pll_current_language' ) && 'fr' === pll_current_language() ) {
		$atts['file'] = 'https://example.com/docs/guide-fr.pdf';
	}
	return $atts;
} );
```

The free plugin already swaps Media Library attachments to the current WPML / Polylang translation (priority `5` on this same filter). Hook at `10` or later to override that.

---

## `flipset/translate_attachment_id`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Compat::translate_attachment_id()` in `includes/class-flipset-compat.php`

Last chance to pick a different PDF attachment for the current language.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$attachment_id` | `int` | ID after WPML / Polylang |
| `$original` | `int` | ID parsed from the file URL |

---

## `flipset/pre_render_viewer`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Viewer::render_shortcode()` in `includes/class-flipset-viewer.php`

Return any non-`null` value to **replace** the default PDF.js markup entirely (EPUB viewer, a custom canvas, etc.). Returning `null` (the default) lets the free plugin render.

If you only need to change the file URL or wrap the HTML, use `flipset/viewer_atts` or `flipset/viewer_html` instead.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$output` | `string\|null` | Default `null` (free plugin renders) |
| `$atts` | `array` | Attributes after `flipset/viewer_atts` |

Non-null output still passes through `flipset/viewer_html` before it is returned.

```php
add_filter( 'flipset/pre_render_viewer', function ( $output, $atts ) {
	if ( isset( $atts['mode'] ) && 'epub' === $atts['mode'] ) {
		return '<div class="my-epub-viewer" data-file="' . esc_url( $atts['file'] ) . '"></div>';
	}
	return $output;
}, 10, 2 );
```

---

## `flipset/before_viewer`

**Type:** action
**Since:** 1.1.0
**Fired from:** `Flipset_Viewer::render_shortcode()` in `includes/class-flipset-viewer.php`

Fires only on the free PDF path (skipped when `pre_render_viewer` short-circuits). Echo markup; it is captured and inserted into `.flipset-chrome` **before** the free toolbar. Free already ships its own reading theme button (`theme_btn`); do not add a second one.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$instance_id` | `string` | Unique viewer element id (`flipset-viewer-{n}`) |
| `$atts` | `array` | Resolved attributes |

```php
add_action( 'flipset/before_viewer', function ( $instance_id, $atts ) {
	echo '<div class="my-reader-bar" data-for="' . esc_attr( $instance_id ) . '">';
	echo '<button type="button">' . esc_html__( 'Bookmark', 'my-flipset-addon' ) . '</button>';
	echo '</div>';
}, 10, 2 );
```

---

## `flipset/show_branding`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Viewer::render_shortcode()` in `includes/class-flipset-viewer.php`

Whether to print the “Powered by Flipset” credit under the viewer. The default is the **Credit link** checkbox under Flipset → Settings, which is **off** until an administrator turns it on. Return `true` or `false` to override the setting for a site, a page or a single viewer.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$show` | `bool` | Default: the saved `show_branding` setting (`false` unless enabled) |

```php
add_filter( 'flipset/show_branding', function ( $show ) {
	// Always show the credit on the marketing site.
	return is_page( 'about' ) ? true : $show;
} );
```

---

## `flipset/viewer_html`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Viewer::render_shortcode()` in `includes/class-flipset-viewer.php`

Last chance to wrap or post-process the finished viewer HTML. Applied to the free plugin’s container **and** to any non-`null` `flipset/pre_render_viewer` return. Not applied to the editor-only notices (no file URL, unknown saved-embed ID).

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$html` | `string` | Rendered markup |
| `$atts` | `array` | Resolved attributes |

Escape anything you concatenate. Return valid HTML.

```php
add_filter( 'flipset/viewer_html', function ( $html, $atts ) {
	$label = isset( $atts['file'] ) ? basename( wp_parse_url( $atts['file'], PHP_URL_PATH ) ) : '';
	return '<figure class="my-doc"><figcaption>' . esc_html( $label ) . '</figcaption>' . $html . '</figure>';
}, 10, 2 );
```

---

## `flipset/viewer_file_url`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Viewer::render_shortcode()` in `includes/class-flipset-viewer.php`

The URL the front-end viewer loads (`data-file`) and the no-JavaScript fallback link uses. Use it for signed or proxied URLs. It runs only on the free PDF path. Since 1.5.0, when the filter changes the address, the viewer gets `data-resume-key` with the original one, so the last page and zoom a reader saw are remembered even when the signed address changes.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$file_url` | `string` | `$atts['file']` |
| `$atts` | `array` | Resolved attributes |

---

## `flipset/poster_image_id`

**Type:** filter
**Since:** 1.2.0
**Fired from:** `Flipset_Viewer::render_poster()` in `includes/class-flipset-viewer.php`

Image attachment shown on the poster in poster mode. By default it is the PDF's custom cover or its generated first page, when the file is in the Media Library. Return `0` to show the plain document icon.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$image_id` | `int` | Cover image attachment ID, or `0` |
| `$attachment_id` | `int` | PDF attachment ID, or `0` when the file is not in the Media Library |
| `$atts` | `array` | Resolved attributes |

The first poster on a page gets its cover with `fetchpriority="high"`; the rest are lazy-loaded.

---

## `flipset/link_lightbox_rules`

**Type:** filter
**Since:** 1.3.0
**Fired from:** `Flipset_Viewer::link_lightbox_rules()` in `includes/class-flipset-viewer.php`

Which links to PDFs already in the page open the viewer in a lightbox. The feature is opt-in: it is on only when "Open PDF links in a lightbox" is switched on under Flipset → Settings → Viewer defaults → Links to PDFs, or when this filter returns rules. Nothing else on the page changes.

A link opens in the lightbox when it points at an `http` or `https` address ending in `.pdf`, has no `download` attribute, is not part of a Flipset viewer, and either carries `class="flipset-pdf-link"` (or `data-flipset-lightbox`), matches the CSS `selector`, or points at a listed domain. Modified clicks (new tab, new window) and visitors without JavaScript get the PDF as before.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$rules` | `array\|null` | `selector` (string, a CSS selector) and `domains` (list or text of host names; a domain also covers its subdomains), or `null` when the setting is off |

Return `null` to turn the feature off. With the setting on and both lists empty, only links marked `flipset-pdf-link` open in a lightbox.

```php
add_filter( 'flipset/link_lightbox_rules', function ( $rules ) {
	return array(
		'selector' => '.entry-content a',
		'domains'  => array( 'files.example.com' ),
	);
} );
```

The viewer loads on the first click, so a page of PDF links stays light. A PDF on another domain still has to allow cross-origin requests, or the viewer shows its load error.

---

## `flipset/progressive_loading`

**Type:** filter
**Since:** 1.2.0
**Fired from:** `Flipset_Viewer::progressive_loading()` in `includes/class-flipset-viewer.php`

Whether the viewer downloads only the parts of a PDF it needs (PDF.js `disableStream` and `disableAutoFetch`, using HTTP range requests), so page 1 shows before the whole file has arrived. Defaults to `true`. PDF.js already falls back to a full download when the server does not support ranges; return `false` only for a server or CDN that answers range requests wrongly.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$progressive` | `bool` | Default `true` |

```php
add_filter( 'flipset/progressive_loading', '__return_false' );
```

---

## `flipset/resource_hints`

**Type:** filter
**Since:** 1.2.0
**Fired from:** `Flipset_Viewer::print_resource_hints()` in `includes/class-flipset-viewer.php` (on `wp_head`)

Whether to add `<link rel="modulepreload">` for the bundled PDF.js and `<link rel="prefetch">` for its worker (and its renderer worker when `flipset/worker_rendering` is on) to the page head. A few lines of inline script add them, because only the browser can tell whether it will run the modern or the legacy build. Defaults to `true` on a single post or page whose content holds a `[flipset]` shortcode or Flipset Viewer block that loads straight away (not a poster, not `loading="lazy"`). Viewers in widgets or templates are not detected; return `true` to add the hints there, or `false` to turn them off.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$print` | `bool` | Whether the post content shows a viewer that loads straight away |
| `$post` | `WP_Post` | The post being viewed |

---

## `flipset/worker_rendering`

**Type:** filter
**Since:** 2.0.0
**Fired from:** `Flipset_Viewer::worker_rendering()` in `includes/class-flipset-viewer.php` (when the PDF.js settings are printed)

Whether PDF pages are drawn in a background thread: the PDF.js renderer worker, which draws on an `OffscreenCanvas` and hands each finished page to the visible canvas. This keeps page turns, scrolling and typing smooth while a heavy page draws. Defaults to `false`: on screens with a device pixel ratio of 1, most desktop monitors, the renderer worker in PDF.js 6.5 leaves out thin letters such as "i" and "l" in small text. Turn it on if your visitors mostly use high-density screens and your PDFs are heavy, and check your own documents first. Browsers without the features it needs, and any case where the worker cannot start, draw on the main thread.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$enabled` | `bool` | Whether to draw in a background thread |

```php
add_filter( 'flipset/worker_rendering', '__return_true' );
```

---

## `flipset/head_styles`

**Type:** filter
**Since:** 1.2.0
**Fired from:** `Flipset_Viewer::enqueue_head_styles()` in `includes/class-flipset-viewer.php` (on `wp_enqueue_scripts`)

Which Flipset stylesheets to load in the page head. A shortcode or widget enqueues its files while it renders, which in a classic theme is after the head, so without this the stylesheet would print in the footer and the page would jump once it arrives. By default, on a single post or page, the viewer stylesheet is loaded when the content (or the page's Elementor data) holds a `[flipset]` shortcode, a Flipset Viewer block or widget, poster or not, and the library stylesheet when it holds a library. Viewers in widgets or templates are not detected; set a key to `true` to load the stylesheet there.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$found` | `array` | `viewer` and `library`, each `bool`: what the post shows |
| `$post` | `WP_Post` | The post being viewed |

```php
add_filter( 'flipset/head_styles', function ( $found, $post ) {
	if ( 'manual' === $post->post_name ) {
		$found['viewer'] = true; // A viewer placed by the theme template.
	}
	return $found;
}, 10, 2 );
```

---

## `flipset/mobile_toolbar`

**Type:** filter
**Since:** 1.3.0
**Fired from:** `Flipset_Viewer::bottom_bar()` in `includes/class-flipset-viewer.php`

Where the viewer toolbar sits on a phone (a screen up to 720px wide). The default, `'bottom'`, puts the toolbar over the bottom edge of the viewer, within reach of a thumb. It slides away a few seconds after the reader starts using the page; a tap on the page brings it back, and keyboard focus, an open menu, the search box or an open side panel keep it up. Return `'top'` for the toolbar above the page, always visible, as before. Wider screens are not affected.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$position` | `string` | `'bottom'` (default) or `'top'` |
| `$atts` | `array` | Resolved viewer attributes |

```php
// Keep the toolbar on top for one document.
add_filter( 'flipset/mobile_toolbar', function ( $position, $atts ) {
	return 'Price list' === $atts['title'] ? 'top' : $position;
}, 10, 2 );
```

---

## `flipset/book_direction`

**Type:** filter
**Since:** 1.3.0
**Fired from:** `Flipset_Viewer::book_direction()` in `includes/class-flipset-viewer.php`

Which way a book reads, after the `direction` attribute is read. `'rtl'` puts the first page on the right, turns pages from left to right, swaps the left and right arrow keys and swipes, runs the page slider right to left and mirrors the toolbar and side panel. `'auto'` (the default) lets the PDF decide through its "Direction" viewer preference and otherwise reads left to right. Anything other than `auto`, `ltr` or `rtl` is treated as `auto`.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$direction` | `string` | `'auto'`, `'ltr'` or `'rtl'` |
| `$atts` | `array` | Resolved viewer attributes |

```php
// Every book on an Arabic site reads right to left, unless the embed says otherwise.
add_filter( 'flipset/book_direction', function ( $direction, $atts ) {
	return 'auto' === $direction ? 'rtl' : $direction;
}, 10, 2 );
```

---

## `flipset/page_scrubber`

**Type:** filter
**Since:** 1.3.0
**Fired from:** `Flipset_Viewer::page_scrubber()` in `includes/class-flipset-viewer.php`

Whether the viewer shows the page slider under the toolbar. Dragging the handle shows a small preview of the page with its label; the page turns when the handle is let go, and the arrow keys turn pages at once. It appears for documents of three pages or more. Return `false` to hide it on the whole site.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$show` | `bool` | `true` (default) to show the slider |

```php
add_filter( 'flipset/page_scrubber', '__return_false' );
```

---

## `flipset/download_url`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Viewer::render_toolbar()` in `includes/class-flipset-viewer.php`

The `href` of the toolbar Download button. Defaults to the file URL; change it to send downloads through a tracked or protected endpoint without changing what the viewer renders.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$download_url` | `string` | The PDF URL |
| `$atts` | `array` | Resolved attributes |

---

## `flipset/schema_digital_document`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_SEO::output_schema_jsonld()` in `includes/class-flipset-seo.php`

The Schema.org `DigitalDocument` array printed as JSON-LD for each PDF embedded on a singular post or shown on a PDF attachment page. Return an array to print it; any other value drops that document.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$doc` | `array` | `@context`, `@type`, `name`, `url`, `encodingFormat`, and when known `numberOfPages`, `thumbnailUrl`, `description` |
| `$pdf_id` | `int` | PDF attachment ID |
| `$post_id` | `int` | Singular post ID that embeds the PDF |

---

## `flipset/extracted_text`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_SEO::ajax_save_extracted_text()` in `includes/class-flipset-seo.php`

Alters plain text extracted from a PDF before it is stored on the attachment. Runs after sanitizing and clipping to `flipset/extracted_text_max_chars` (default 300,000; 80,000 before 2.3.0).

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$text` | `string` | Sanitized PDF text |
| `$pdf_id` | `int` | Attachment ID |

```php
add_filter( 'flipset/extracted_text', function ( $text, $pdf_id ) {
	return str_replace( 'CONFIDENTIAL', '', $text );
}, 10, 2 );
```

---

## `flipset/search_index`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_SEO` when rebuilding `_flipset_search_index` on a post/page

Combined text copied onto a host post so core search can match PDF contents.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$blob` | `string` | Combined extracted text |
| `$post_id` | `int` | Host post ID |
| `$ids` | `int[]` | Embedded PDF attachment IDs |

---

## `flipset/og_image`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_SEO` when resolving a social-card image

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$url` | `string` | First-page thumbnail URL, or empty |
| `$post_id` | `int` | Host post ID |
| `$pdf_id` | `int` | First embedded PDF attachment ID |

---

## `flipset/extracted_text_max_chars`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_SEO` when clipping extracted text

Default `300000` (`80000` before 2.3.0). Return a positive integer. A new value counts for PDFs read after the change.

---

## `flipset/library_snippet`

**Type:** filter
**Since:** 1.4.0
**Fired from:** `Flipset_Library::search_snippet()` in `includes/class-flipset-library.php`

The matching text shown under a `[flipset_library]` search result. It runs only when the PDF's own text contains a searched word, so a title-only match or a PDF whose text was never read has no snippet and the filter is not called. Switch snippets off for one gallery with `snippets="false"`. When a gallery shows descriptions (`description="true"`), the description takes the snippet's place if the snippet is empty.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$html` | `string` | Escaped snippet, searched words wrapped in `<mark>` |
| `$id` | `int` | PDF attachment ID |
| `$terms` | `string[]` | Searched words, longest first |

**Returns** `string`. Return `''` to show no snippet. The output is passed through `wp_kses()` that keeps only `<mark>`, so any other tag is dropped. Escape what you add.

```php
// Never show a snippet for PDFs in the "Contracts" category.
add_filter( 'flipset/library_snippet', function ( $html, $id, $terms ) {
	return has_term( 'contracts', 'flipset_category', $id ) ? '' : $html;
}, 10, 3 );
```

---

## `flipset/compact_library`

**Type:** filter
**Since:** 2.2.0
**Fired from:** `Flipset_Compact::allowed()` in `includes/class-flipset-compact.php`

Whether a gallery prints the parts its closed viewers share only once. A viewer's markup then enters the page when its card is opened, and `flipset:inserted` is dispatched (see [JS-API.md](JS-API.md)). It is off when something hooks `flipset/viewer_html` or `flipset/before_viewer`, because such code may look for the markup when the page loads. If yours listens to `flipset:inserted`, return `true`.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$compact` | `bool` | `true`, or `false` when one of those two hooks is used |

**Returns:** `bool`

---

## `flipset/library_excluded_ids`

**Type:** filter
**Since:** 2.2.0
**Fired from:** `Flipset_Library::selection_args()` in `includes/class-flipset-library.php`

PDFs a library leaves out for the current visitor: from the list, the count, the search and the category filter. Use it for documents a visitor should not know about. To keep a document in the list but its text out of the search, use `flipset/library_text_excluded_ids`.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$excluded` | `int[]` | Attachment IDs, empty by default |
| `$context` | `string` | `gallery` for `[flipset_library]`, `rest` for the REST library |
| `$ids` | `int[]` | PDFs the page named in the `ids` attribute; empty when it lists all |

**Returns:** `int[]`

---

## `flipset/library_text_excluded_ids`

**Type:** filter
**Since:** 1.5.0
**Fired from:** `Flipset_SEO::filter_posts_join()` in `includes/class-flipset-seo.php`

PDFs whose stored text a library search must not look at for the current reader. Use it for documents the reader may not open: otherwise a search for a word would reveal that the word is in the document. Those PDFs can still be found by their title. It runs for `[flipset_library]`, the REST library and the admin Documents search, never for core site search (use `flipset/search_index` for that).

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$ids` | `int[]` | Attachment IDs, empty by default |
| `$query` | `WP_Query` | The library query |

**Returns** `int[]`.

After an add-on changes who may read a PDF, `Flipset_SEO::reindex_pdf( $attachment_id )` (since 1.5.0) rebuilds the `flipset/search_index` text of every post that embeds it.

---

## `flipset/cover_webp`

**Type:** filter
**Since:** 1.4.0
**Fired from:** `Flipset_Thumbnails::generate_metadata()` in `includes/class-flipset-thumbnails.php`

Runs when the first-page cover of a PDF is generated and saved. Where the server can write WebP, the smaller copies of the cover (used by the library cards) are saved as WebP. The PNG original is always kept and is used for social cards. Covers that already exist are not changed.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$webp` | `bool` | Default `true` |
| `$attach_id` | `int` | Cover attachment ID |

**Returns** `bool`. `false` keeps the copies as PNG. `true` writes WebP only if the server's image library supports it; the filter cannot force WebP on a server that cannot write it.

```php
// Some hosts serve WebP badly; keep covers as PNG.
add_filter( 'flipset/cover_webp', '__return_false' );
```

---

## `flipset/rest_library`

**Type:** filter
**Since:** 1.4.0
**Fired from:** `Flipset_REST::register_routes()` in `includes/class-flipset-rest.php`, on `rest_api_init`

Return `true` to publish `GET /wp-json/flipset/v1/library`, a read-only JSON list of the site's PDFs. (The other `flipset/v1` routes, for saved embeds and documents, are always there and need a signed-in user; see [REST-API.md](REST-API.md).) Off by default: without this filter the route does not exist. Add your filter before `rest_api_init` runs (in a plugin, or in `functions.php`).

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$enabled` | `bool` | Default `false` |

**Returns** `bool`.

```php
add_filter( 'flipset/rest_library', '__return_true' );
```

| Query parameter | Default | Meaning |
|-----------------|---------|---------|
| `page` | `1` | Page number |
| `per_page` | `12` | 1 to 48 |
| `search` | empty | Title and PDF text, up to 100 characters |
| `category`, `tag` | empty | Slugs, several separated by commas |
| `orderby` | `date` | `date`, `title` or `modified` |
| `order` | `desc` | `asc` or `desc` |

Each item has `id`, `title`, `url`, `thumbnail`, `pages`, `size`, `description`, `date`, `modified`, `categories` and `tags`. Totals are in the `X-WP-Total` and `X-WP-TotalPages` headers. PDFs hidden in My PDFs, or attached to a private, unpublished or password-protected post, are not listed. Anonymous, unsearched pages are cached for up to an hour and refreshed when content changes.

---

## `flipset/rest_library_item`

**Type:** filter
**Since:** 1.4.0
**Fired from:** `Flipset_Library::public_item()` in `includes/class-flipset-library.php`

One PDF in the REST response, after Flipset has built it. Runs for every listed PDF, only when the route is on (see `flipset/rest_library`). **Anything you add is public**, because the route needs no login.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$item` | `array` | `id`, `title`, `url`, `thumbnail`, `pages`, `size`, `description`, `date`, `modified`, `categories`, `tags` |
| `$id` | `int` | PDF attachment ID |

**Returns** `array`. A value that is not an array is cast to one.

```php
// Add the PDF's file name and take out the size.
add_filter( 'flipset/rest_library_item', function ( $item, $id ) {
	$item['filename'] = wp_basename( get_attached_file( $id ) );
	unset( $item['size'] );
	return $item;
}, 10, 2 );
```

---

## Naming

Every **live** `apply_filters()` / `do_action()` in this plugin uses slash-style names (`flipset/…`). There is no live underscore-style `flipset_*` hook.

A commented-out Freemius stub in `flipset.php` contains `do_action( 'flipset_fs_loaded' )`. That line is not executed.

The library shortcode (`[flipset_library]`) still goes through the viewer hooks above when it renders an embed. Thumbnail and text-index AJAX have no additional PHP filters beyond `flipset/extracted_text` and `flipset/extracted_text_max_chars`. Tagged-PDF detection is stored via `flipset_save_a11y` and can be overridden with `flipset/pdf_tagged`.

---

## `flipset/pdf_tagged`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_A11y::is_tagged()` in `includes/class-flipset-a11y.php`

Overrides whether an attachment is treated as a tagged (accessible) PDF. The default is the MarkInfo `/Marked` flag stored when the Flipset → Docs & Features → Documents tab is opened.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$tagged` | `bool` | Stored MarkInfo result |
| `$attachment_id` | `int` | PDF attachment ID |

```php
add_filter( 'flipset/pdf_tagged', function ( $tagged, $attachment_id ) {
	if ( 123 === (int) $attachment_id ) {
		return true;
	}
	return $tagged;
}, 10, 2 );
```

---

## `flipset/allowed_html`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Viewer::allowed_html()` in `includes/class-flipset-viewer.php`

Viewer and library markup is passed through `wp_kses()` with this tag/attribute list: the output of `[flipset]`, `[flipset_library]` and both blocks is escaped at the point it is returned (after `flipset/viewer_html`), the output of `flipset/before_viewer` is escaped before it is added, and page-builder widgets, the library grid and the admin previews escape it again when they print it. If an add-on prints extra markup through `flipset/before_viewer` or `flipset/viewer_html`, extend the list so it is kept.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$allowed` | `array` | `wp_kses()` allowed-HTML array |

```php
add_filter( 'flipset/allowed_html', function ( $allowed ) {
	$allowed['section'] = array( 'class' => true, 'data-*' => true );
	return $allowed;
} );
```

---

## `flipset/video_embed_url`

**Type:** filter
**Since:** 2.1.0
**Fired from:** `Flipset_Video::render_block()` in `includes/class-flipset-video.php`

The address the Flipset Video block's player loads when the visitor presses Play. Nothing is loaded from it before that click. YouTube videos play from `youtube-nocookie.com` and Vimeo videos with `dnt=1`; a video file plays in the browser's own `<video>` player. YouTube and Vimeo addresses must stay `https`.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$embed` | `string` | Player address |
| `$video` | `array` | `provider` (`youtube`, `vimeo` or `file`), `id`, `embed`, `link` (the video's own page, used without JavaScript) and `start` (seconds) |
| `$attributes` | `array` | Block attributes: `url`, `title`, `caption`, `ratio`, `coverId`, `providerCover` |

```php
add_filter( 'flipset/video_embed_url', function ( $embed, $video ) {
	// Show YouTube's closed captions by default.
	return 'youtube' === $video['provider'] ? add_query_arg( 'cc_load_policy', 1, $embed ) : $embed;
}, 10, 2 );
```

---

## `flipset/hide_tokens`

**Type:** filter
**Since:** 1.1.0
**Fired from:** `Flipset_Viewer::sanitize_hide_list()` in `includes/class-flipset-viewer.php`

Control names accepted in the `hide="..."` list of a saved embed. Unknown names are dropped when an embed is saved. Add-ons that print their own controls add their names here.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$known` | `string[]` | Allowed names (`nav`, `zoom`, `fit`, `rotate`, `view`, `textview`, `pan`, `download`, `print`, `search`, `theme`, `share`, `shortcuts`, `presentation`, `fullscreen`) |

---

## `flipset/review_notice`

**Type:** filter
**Since:** 1.3.0
**Fired from:** `Flipset_Review::render_notice()` in `includes/class-flipset-review.php`

Whether Flipset may ask an administrator for a WordPress.org review. The question appears only on Flipset's own admin screens, no sooner than 14 days after Flipset was first seen, only once three published posts or pages use it, and at most once every 90 days.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$ask` | `bool` | `true` by default |

```php
add_filter( 'flipset/review_notice', '__return_false' );
```

---

## `flipset/welcome/sections`

**Type:** filter
**Since:** 1.2.0
**Fired from:** `Flipset_Welcome::sections()` in `includes/class-flipset-welcome.php`

Sections of the Welcome screen (Flipset → Settings → Welcome), below the hero. Add, reorder or remove them. Flipset prints each section's `h2` from `title`; the callback prints the body. Sections whose callback is not callable are skipped.

**Parameters**

| Name | Type | Meaning |
|------|------|---------|
| `$sections` | `array` | `id => [ 'kicker', 'title', 'sub', 'priority', 'callback' ]`. Built-in ids and priorities: `start` 10, `features` 20, `changelog` 30, `faq` 40, `help` 50, `get-pro` 55 (only while Flipset Pro is not active), `family` 60. `kicker` is the short name in the page menu |

```php
add_filter( 'flipset/welcome/sections', function ( $sections ) {
	$sections['my-addon'] = array(
		'kicker'   => 'My add-on',
		'title'    => 'Getting started with My add-on',
		'priority' => 15,
		'callback' => function () {
			echo '<p>…</p>';
		},
	);
	return $sections;
} );
```

---

## `flipset/welcome/hero_actions`

**Type:** filter
**Since:** 1.2.0
**Fired from:** `Flipset_Welcome::render()`

The button and links in the Welcome screen hero. `primary` and `ghost-dark` items are buttons; `link` items are shown as a row of text links.

| Name | Type | Meaning |
|------|------|---------|
| `$actions` | `array[]` | Each: `label`, `url`, `style` (`primary`, `ghost-dark` or `link`), `icon` (dashicon name without `dashicons-`), `external` (bool, opens in a new tab) |

---

## `flipset/welcome/after_hero`

**Type:** action
**Since:** 1.2.0
**Fired from:** `Flipset_Welcome::render()`

Print content right under the Welcome screen hero. No parameters.

---

## `flipset/faq_items`

**Type:** filter
**Since:** 1.2.0
**Fired from:** `Flipset_Admin_Help::faq_items()` in `includes/admin/class-flipset-admin-help.php` (also reached through `Flipset_Admin::faq_items()`)

Questions shown on Docs & Features → Docs (all items) and on the Welcome screen (items with `welcome` set). Text between backticks in an answer is shown as code; everything else is escaped.

| Name | Type | Meaning |
|------|------|---------|
| `$items` | `array[]` | Each: `q` (question), `a` (answer), `welcome` (bool) |

---

## `flipset/welcome/readscope_plugins`

**Type:** filter
**Since:** 1.3.0
**Fired from:** `Flipset_Readscope_Plugins::plugins()` in `includes/class-flipset-readscope-plugins.php`

The "More from The Readscope" list at the end of the Welcome screen. The list ships with the plugin; install state is read from `get_plugins()`. Flipset itself is always left out.

| Name | Type | Meaning |
|------|------|---------|
| `$plugins` | `array[]` | Each: `slug` (WordPress.org slug), `file` (main plugin file name), `name`, `text`, `icon` (dashicon name without `dashicons-`) |

---

## `flipset/pro_pricing_url`

**Type:** filter
**Since:** 2.0.1
**Fired from:** `Flipset_Admin_Pro::pricing_url()` in `includes/admin/class-flipset-admin-pro.php`

The address the "See plans and prices" and "Plans and prices" links open on Flipset → Get Pro and on the Welcome screen card. Both are shown only while Flipset Pro is not active.

| Name | Type | Meaning |
|------|------|---------|
| `$url` | `string` | Default `https://flipset.thereadscope.com/#pricing` |

---

## `flipset/pro_feature_groups`

**Type:** filter
**Since:** 2.0.1
**Fired from:** `Flipset_Admin_Pro::feature_groups()` in `includes/admin/class-flipset-admin-pro.php`

The groups of features listed on Flipset → Get Pro and, as one line each, on the Welcome screen card. Shown only while Flipset Pro is not active.

| Name | Type | Meaning |
|------|------|---------|
| `$groups` | `array[]` | Each: `icon` (dashicon class), `tint` (`is-violet`, `is-sky`, `is-green` or empty), `title`, `items` (array of `[ name, description ]`) |

---

## `flipset/settings_pages`

**Type:** filter
**Since:** 2.2.0
**Fired from:** `Flipset_Admin::settings_pages()` in `includes/class-flipset-admin.php`

Screens linked from a row under Flipset → Settings. A screen in this list is left out of the admin menu, and Settings is marked as current while it is open. Register the screen with `add_submenu_page()` as usual; its address stays the same.

| Name | Type | Meaning |
|------|------|---------|
| `$pages` | `string[]` | Menu slug => link text |

```php
add_filter( 'flipset/settings_pages', function ( $pages ) {
	$pages['my-addon-settings'] = __( 'My add-on', 'my-addon' );
	return $pages;
} );
```

---

## `flipset/dashboard_metrics`

**Type:** filter
**Since:** 2.2.0
**Fired from:** `Flipset_Admin_Dashboard::metrics()` in `includes/admin/class-flipset-admin-dashboard.php`

The numbers across the top of the Dashboard.

| Name | Type | Meaning |
|------|------|---------|
| `$metrics` | `array[]` | Key => `value` and `label` (required), `icon` (a Dashicon without `dashicons-`), `tone` (`indigo`, `violet`, `sky` or `green`) and `url` |

---

## `flipset/dashboard_attention`

**Type:** filter
**Since:** 2.2.0
**Fired from:** `Flipset_Admin_Dashboard::attention_items()` in `includes/admin/class-flipset-admin-dashboard.php`

Things the site owner should look at, shown at the top of the Dashboard. With none, the panel is not printed. Use it for real problems with something to do about them, not for tips or offers.

| Name | Type | Meaning |
|------|------|---------|
| `$items` | `array[]` | Each has `text` (required), `url` and `action`, the text of the link |

---

## `flipset/document_access`

**Type:** filter
**Since:** 2.2.0
**Fired from:** `Flipset_Admin_Data::document_access()` in `includes/admin/class-flipset-admin-data.php`

Says who can open a PDF, for My PDFs and the Document Gallery screen. This only changes what the screens say. My PDFs shows the column when something uses this filter.

| Name | Type | Meaning |
|------|------|---------|
| `$access` | `array` | `label`, `state` (`empty` for no limit, `ready` for limited, `warn` for a problem), `hint` (the tooltip) and `url`, where to change it |
| `$id` | `int` | Attachment ID |

---

## `flipset/health/optimizers`

**Type:** filter
**Since:** 1.4.0
**Fired from:** `Flipset_Health::optimizers()` in `includes/class-flipset-health.php`

The optimizer plugins named by the Site Health check. `handled` lists the ones Flipset protects its scripts from itself; `manual` lists the ones where the site owner has to add an exclusion, which turns the check to "recommended".

| Name | Type | Meaning |
|------|------|---------|
| `$found` | `array` | `[ 'handled' => string[], 'manual' => string[] ]` of plugin names that are active |

```php
add_filter( 'flipset/health/optimizers', function ( $found ) {
	$found['manual'][] = 'My optimizer';
	return $found;
} );
```

---

## JavaScript API and DOM events

**Since:** 1.4.0
**Defined in:** `src/viewer/index.js` (`window.Flipset`, bundled into `assets/js/flipset-viewer.js`) and `assets/js/flipset-poster.js` (the lightbox events)

These are **not** WordPress hooks: they run in the visitor's browser. A longer guide with a button example is in [JS-API.md](JS-API.md).

### `Flipset.get( target )`

`target` is an element, an element id or a CSS selector: the `.flipset-viewer` itself, something inside it, or a wrapper around it (the first viewer inside is used). It returns a handle, or `null` when there is no viewer there or the viewer belongs to a lightbox that has not been opened yet. A viewer still waiting to be scrolled into view is started by the call.

| Member | Returns | What it does |
|--------|---------|--------------|
| `goTo( page )` | `Promise` | Show a page. A number outside the document is brought inside it |
| `next()`, `prev()` | `Promise` | Turn forward or back. In two-page and flip views this moves a spread |
| `zoom( value )` | `Promise` | A number from `0.4` to `3`, or `'page'` or `'width'` to fit |
| `getPage()` | `number` | The current page |
| `getNumPages()` | `number` | Pages in the document, `0` until it has loaded |
| `getRotation()` | `number` | How far the reader turned the pages with Rotate: `0`, `90`, `180` or `270` degrees clockwise (since 1.5.0) |
| `setTextView( on )` | `Promise` | Show the page as text in reading order (`true`) or as the page again (`false`). Since 1.5.0 |
| `isTextView()` | `boolean` | Whether the text view is shown. Since 1.5.0 |
| `ready()` | `Promise` | Resolves when the document has loaded |
| `element` | `Element` | The `.flipset-viewer` element |

The promises resolve with no value. `goTo`, `next`, `prev` and `zoom` can be called straight away: a call made while the file is loading runs when it arrives. If the file never loads, the promise stays pending; listen for `flipset:error`. These are the only public members of the handle. `goToPage` and `goToDestination` exist inside the script only as part of the link service handed to PDF.js, so links inside a PDF work; do not use them.

```js
document.addEventListener( 'DOMContentLoaded', function () {
	var book = Flipset.get( '#catalogue .flipset-viewer' );
	if ( book ) {
		book.goTo( 5 );
	}
} );
```

**Other globals:** `window.FlipsetViewer.bind( element )` binds a `.flipset-viewer` added to the page after load; `window.FlipsetViewer.rebind( element )` rebuilds one after you change its `data-*` attributes (call `Flipset.get` again afterwards); `window.FlipsetPoster.init()` binds `.flipset-poster` elements added after load.

### DOM events

The viewer dispatches bubbling `CustomEvent`s on the `.flipset-viewer` element. `event.detail` always has `fileUrl` (string) plus the fields below.

| Event | Extra `detail` fields |
|-------|----------------------|
| `flipset:ready` | `numPages` (number), `viewMode` (`page`, `scroll`, `spread` or `flip`) |
| `flipset:pagechange` | `page`, `numPages` |
| `flipset:zoom` | `zoom` (number), `fitMode` (`page`, `width` or `none`) |
| `flipset:search` | `query`, `hitsCount`, `currentHit` (1-based; absent when there are no hits) |
| `flipset:autoflip` | `playing` (boolean), `seconds` |
| `flipset:print` | `page`, `pages` (the page numbers sent to the print window) |
| `flipset:download` | none beyond `fileUrl` |
| `flipset:rotate` | `rotation` (`0`, `90`, `180` or `270`), `page`. Since 1.5.0 |
| `flipset:textview` | `on` (boolean). Since 1.5.0 |
| `flipset:error` | `stage` (`load` or `render`), `kind`, `error`. For `load` also `isCors` (the file is on another site) and `url`. `kind` is `notfound`, `damaged`, `denied`, `server`, `network`, `cors` or `other` for `load`, and `render` for `render` |
| `flipset:lightbox-open`, `flipset:lightbox-close` | Dispatched on `document`, not on a viewer. `detail.dialog` is the dialog element; there is no `fileUrl` |

```js
document.addEventListener( 'flipset:pagechange', function ( event ) {
	console.log( event.detail.page, 'of', event.detail.numPages );
} );
```
