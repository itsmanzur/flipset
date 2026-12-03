# Theming Flipset

Most sites need only the two options under **Flipset → Settings**:

- **Accent colour** – buttons, the loading bar, the page slider, focus outlines and the document library. Hover and text colours are worked out from it.
- **Toolbar style** – `dark` (default), `light` or `glass`. One viewer can differ: `[flipset file="…" toolbar="light"]`, or "Toolbar style" in the block.

Everything else is a CSS custom property. Put your rules in the theme's stylesheet or in **Appearance → Customize → Additional CSS**.

```css
.flipset-shell {
	--flipset-viewer-radius: 0;
	--flipset-toolbar-bg: #0b3d2e;
	--flipset-viewer-bg: #12261f;
}
```

One viewer can have its own colour: `[flipset file="…" accent="#b32d2e"]`, or "Accent colour" in the block. It sets the four accent variables below on that viewer's wrapper, so rules of your own on `.flipset-shell` still win.

## Auto theme

`theme="auto"` (or **Default theme → Auto**) shows the light reading theme, and the dark one when the visitor's device asks for dark (`prefers-color-scheme`). It changes live, needs no script, and turns a light toolbar dark too; a glass toolbar stays glass. A theme the visitor picks with the toolbar button wins from then on.

It follows the device, not a dark-mode switch that a WordPress theme adds on its own. For such a switch, set the viewer variables under the class your theme uses:

```css
body.is-dark .flipset-shell {
	--flipset-shell-bg: #14171a;
	--flipset-toolbar-bg: #0d0f11;
}
```

## High contrast

`theme="contrast"` (or **Default theme → High contrast**) is white on black, with yellow for hover, focus and switched-on buttons. The pages of the document are not recoloured. It sets the viewer variables and the accent itself, so it wins over the toolbar style and over an accent colour. To change it, use the same selector:

```css
.flipset-wrap .flipset-shell.flipset-theme-contrast {
	--flipset-accent: #00e5ff;
	--flipset-accent-light: #00e5ff;
	--flipset-toolbar-hover-bg: #00e5ff;
	--flipset-toolbar-active-bg: #00e5ff;
	--flipset-menu-hover-bg: #00e5ff;
}
```

## Windows contrast themes

When the visitor uses a Windows contrast theme (`forced-colors: active`), the browser replaces every colour with theirs, whatever theme or accent you picked, and Flipset adds the edges and highlights that colour alone used to show. Rules of your own should use system colours (`CanvasText`, `Highlight`) inside `@media (forced-colors: active)`.

## Which selector to use

| You want | Selector |
|----------|----------|
| Every viewer | `.flipset-shell` |
| Light or glass toolbars | `.flipset-shell.flipset-toolbar-light`, `.flipset-shell.flipset-toolbar-glass` |
| The dark or sepia reading theme | `.flipset-shell.flipset-theme-dark`, `.flipset-shell.flipset-theme-sepia` |
| The high contrast theme | `.flipset-wrap .flipset-shell.flipset-theme-contrast` |
| The auto theme | `.flipset-shell.flipset-theme-auto`, inside `@media (prefers-color-scheme: dark)` for its dark side |
| The document library | `.flipset-library` |

- A value on `.flipset-shell` applies to all three reading themes.
- The light and glass toolbar styles set their own variables on the shell, so repeat the style's class (the second row) to change them. A value on `:root` does not override them.
- Defaults are not declared anywhere: each rule reads `var(--flipset-name, default)`. The dark and sepia reading themes have their own defaults until you set the variable.

## Accent

| Variable | Default | Used for |
|----------|---------|----------|
| `--flipset-accent` | `#2271b1` | Filled buttons, selected items, the library |
| `--flipset-accent-hover` | the accent, else `#135e96` | Hovered filled buttons |
| `--flipset-accent-contrast` | `#fff` | Text on the accent |
| `--flipset-accent-light` | the accent, else `#72aee6` | Focus outlines, the loading bar and the page slider on dark surfaces |

The accent colour from Settings sets all four on `:root`. When you override it for one place in CSS, set all four on a container around it, so poster and lightbox buttons and the library follow too:

```css
.landing-page {
	--flipset-accent: #6d28d9;
	--flipset-accent-hover: #571fad;
	--flipset-accent-contrast: #fff;
	--flipset-accent-light: #b794ec;
}
```

## Viewer

Defaults are those of the dark toolbar with the light reading theme.

| Variable | Default | Used for |
|----------|---------|----------|
| `--flipset-shell-bg` | `#2c3338` | Background of the whole viewer |
| `--flipset-shell-border` | `#1d2327` | Its border |
| `--flipset-viewer-radius` | `8px` | Corner radius |
| `--flipset-viewer-bg` | `#3c434a` | Area around the pages |
| `--flipset-viewer-color` | `#dcdcde` | Loading and status text |
| `--flipset-viewer-error` | `#f18383` | Error message |

## Toolbar

| Variable | Default | Used for |
|----------|---------|----------|
| `--flipset-toolbar-bg` | `#1d2327` | Toolbar, including the bar at the bottom on phones |
| `--flipset-toolbar-color` | `#dcdcde` | Icons and text |
| `--flipset-toolbar-muted` | `#c3c4c7` | Page total, zoom level and other secondary text |
| `--flipset-toolbar-border` | `#0a0a0a` | Line under (or above) the toolbar |
| `--flipset-toolbar-divider` | `rgba(255, 255, 255, 0.14)` | Separators between button groups |
| `--flipset-toolbar-hover-bg` | `rgba(255, 255, 255, 0.1)` | Hovered button |
| `--flipset-toolbar-hover-color` | `#fff` | Its icon or text |
| `--flipset-toolbar-active-bg` | `rgba(114, 174, 230, 0.28)` | Pressed toggle button |
| `--flipset-toolbar-field-bg` | `#0a0a0a` | Page and search fields |
| `--flipset-toolbar-field-color` | `#f0f0f1` | Text in the fields |
| `--flipset-toolbar-field-border` | `rgba(255, 255, 255, 0.16)` | Field borders |

With `sticky="true"` the toolbar stops at the top of the window, or under the WordPress admin bar. A theme with its own fixed header sets the distance:

```css
.flipset-shell {
	--flipset-sticky-top: 80px;
}
```

This replaces the allowance for the admin bar too. `--flipset-stick` is worked out by the stylesheet; do not override it.

## More tools menu

| Variable | Default | Used for |
|----------|---------|----------|
| `--flipset-menu-bg` | `#1d2327` | Menu and page slider preview |
| `--flipset-menu-color` | `#dcdcde` | Text |
| `--flipset-menu-border` | `rgba(255, 255, 255, 0.16)` | Border |
| `--flipset-menu-hover-bg` | `rgba(255, 255, 255, 0.1)` | Hovered item |
| `--flipset-menu-hover-color` | `#fff` | Its text |

## Side panel (thumbnails, contents)

| Variable | Default | Used for |
|----------|---------|----------|
| `--flipset-panel-bg` | `#1d2327` | Panel background |
| `--flipset-panel-color` | `#dcdcde` | Text |
| `--flipset-panel-border` | `#0a0a0a` | Borders |
| `--flipset-panel-hover-bg` | `rgba(255, 255, 255, 0.1)` | Hovered or current entry |
| `--flipset-panel-hover-color` | `#fff` | Its text |

## Page slider and loading bar

| Variable | Default | Used for |
|----------|---------|----------|
| `--flipset-scrub-track` | `rgba(255, 255, 255, 0.22)` | Unfilled track |
| `--flipset-scrub-thumb` | `#fff` | Slider handle |

`--flipset-scrub-fill` is set by the viewer's script. Do not override it.

## Document library

The library takes its text colour from your theme. Set these on `.flipset-library`; only the accent variables are also read from `:root`.

| Variable | Default | Used for |
|----------|---------|----------|
| `--flipset-accent` | `#2271b1` | Search button, current page, focus outlines |
| `--flipset-text` | `currentColor` | Titles and text |
| `--flipset-muted` | 72% of the text colour | File type and size |
| `--flipset-surface` | 4% of the text colour | Card background |
| `--flipset-surface-alt` | 7% of the text colour | Thumbnail placeholder |
| `--flipset-border` | 18% of the text colour | Card borders |
| `--flipset-field-border` | 55% of the text colour | Search and sort fields |
| `--flipset-space-1`, `-2`, `-3` | `8px`, `16px`, `24px` | Spacing |
| `--flipset-radius` | `10px` | Card corners |
| `--flipset-shadow` | soft shadow | Cards |
| `--flipset-shadow-lift` | deeper shadow | Hovered card |
| `--flipset-target` | `40px` | Minimum height of buttons and fields |
| `--flipset-list-thumb` | `72px` (`56px` on phones) | Thumbnail width in the list layout |

In browsers without `color-mix()` the library uses fixed greys instead of the percentages.

## Check your contrast

Flipset chooses readable text for the accent colour from Settings. Colours you set in CSS are used as written, so check that text keeps a contrast of at least 4.5:1 and icons and outlines at least 3:1.
