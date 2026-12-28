# Flipset REST API

Since 1.5.0. Version 1 of the REST API lets a script, an app or another site manage saved embeds and the site's PDFs. Everything is under the `flipset/v1` namespace:

```
https://example.com/wp-json/flipset/v1/
```

On a site without pretty permalinks the address is `https://example.com/?rest_route=/flipset/v1/`.

## Signing in

The routes for embeds and documents need a signed-in user, the same as the rest of the WordPress REST API:

- **From another program or site:** use an [application password](https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/#application-passwords) (Users → Profile → Application Passwords) with HTTP Basic authentication over HTTPS.
- **From JavaScript on the same site:** send the cookie and a REST nonce in the `X-WP-Nonce` header. In the admin, `wp.apiFetch` does this for you.

Without signing in these routes answer `401`. Signed in without the capability they answer `403`.

| Route | Who may use it |
|-------|----------------|
| `/embeds`, `/embeds/{id}` | Users who can `manage_options` (administrators), the same people who use the Saved Embeds screen |
| `GET /documents` | Users who can `upload_files` (authors, editors, administrators), the same people who can open the Media Library |
| `/documents/{id}` | Users who can edit that attachment (`edit_post`). Changing categories or tags also needs the taxonomy's assign capability, which is `upload_files` |
| `GET /library` | Anyone, but only when the site turns it on. See [`flipset/rest_library`](HOOKS.md) |

## Lists

`GET /embeds` and `GET /documents` take the same paging parameters as core's endpoints and send the same headers:

| Parameter | Default | Meaning |
|-----------|---------|---------|
| `page` | `1` | Page number |
| `per_page` | `20` | 1 to 100 |
| `search` | empty | Words in the title, up to 100 characters |
| `orderby` | `date` | `date`, `title` or `modified` |
| `order` | `desc` | `asc` or `desc` |

The number of matching items is in the `X-WP-Total` header and the number of pages in `X-WP-TotalPages`. Dates are ISO 8601 in UTC.

## Saved embeds

A saved embed is a set of viewer settings with a name, shown with `[flipset id="…"]` or the block.

### `GET /embeds`

A list of saved embeds, each as below.

### `GET /embeds/{id}`

```json
{
  "id": 12,
  "name": "Annual report",
  "tags": [ "Reports", "2026" ],
  "settings": {
    "file": "https://example.com/wp-content/uploads/report.pdf",
    "title": "",
    "width": "100%",
    "height": "520px",
    "theme": "light",
    "page": 1,
    "view": "flip",
    "hide": "",
    "loading": "eager",
    "hash": "true",
    "resume": "true",
    "poster": "",
    "direction": "auto",
    "autoflip": "",
    "lightbox": "",
    "label": "",
    "autoflip_loop": "",
    "download": "false",
    "print": "",
    "search": "",
    "theme_btn": "",
    "share": "",
    "shortcuts": "",
    "presentation": "",
    "fullscreen": "",
    "toolbar": "",
    "ratio": "",
    "max_height": "",
    "align": "",
    "sticky": "",
    "accent": "",
    "images": ""
  },
  "shortcode": "[flipset id=\"12\"]",
  "block": "<!-- wp:flipset/viewer {\"id\":12} /-->",
  "used_in": { "posts": [ 45, 51 ], "widgets": 0 },
  "date": "2026-12-16T09:30:00+00:00",
  "modified": "2026-12-16T09:42:10+00:00"
}
```

`used_in` lists the posts, pages and templates that show the embed, and how many widgets do. It is worked out from content and cached for up to five minutes.

The settings mean the same as the [shortcode attributes](https://wordpress.org/plugins/flipset/#description). On/off settings (`poster`, `autoflip_loop`, `download`, `print`, `search`, `theme_btn`, `share`, `shortcuts`, `presentation`, `fullscreen`, `sticky`) are `"true"`, `"false"`, or `""` to follow Flipset → Settings. `toolbar`, `ratio`, `max_height`, `align`, `sticky`, `accent` and `images` were added in 2.2.0; `images` is a list of picture IDs, separated by commas.

### `POST /embeds`

Creates an embed and answers `201` with it, and its address in the `Location` header. Send JSON with `file` and any of the settings above, plus `name` and `tags` (an array, or text separated by commas; up to ten). For on/off settings you may send `true` and `false` as JSON booleans.

```bash
curl -u "editor:abcd efgh ijkl mnop qrst uvwx" \
  -H "Content-Type: application/json" \
  -d '{ "name": "Menu", "file": "https://example.com/menu.pdf", "view": "flip", "download": false }' \
  https://example.com/wp-json/flipset/v1/embeds
```

`file` must be an `http` or `https` address, or a path on the site. Anything else, such as `javascript:` or `data:`, is refused with `400`.

### `PUT` or `PATCH /embeds/{id}`

Changes the settings you send and keeps the rest. Answers `200` with the embed.

```js
wp.apiFetch( { path: '/flipset/v1/embeds/12', method: 'PATCH', data: { theme: 'dark' } } );
```

### `DELETE /embeds/{id}`

Deletes the embed for good (saved embeds have no trash). Answers `{ "deleted": true, "previous": { … } }`. Pages that still show `[flipset id="12"]` then show nothing to visitors (and an "Embed ID not found" note to editors), so check `used_in` first.

## Documents

Documents are the PDFs in the Media Library, with what Flipset knows about them.

### `GET /documents`

The list parameters above, plus:

| Parameter | Meaning |
|-----------|---------|
| `hidden` | `true` for PDFs hidden from the gallery, `false` for the ones shown in it |
| `category` | A PDF category ID |
| `tag` | A PDF tag ID |

### `GET /documents/{id}`

```json
{
  "id": 87,
  "title": "Handbook",
  "url": "https://example.com/wp-content/uploads/handbook.pdf",
  "filename": "handbook.pdf",
  "size": 482113,
  "pages": 24,
  "parent": 0,
  "hidden": false,
  "tagged": true,
  "indexed": true,
  "thumbnail": "https://example.com/wp-content/uploads/handbook-pdf-300x424.png",
  "cover_id": 0,
  "categories": [ { "id": 7, "slug": "guides", "name": "Guides" } ],
  "tags": [],
  "shortcode": "[flipset file=\"https://example.com/wp-content/uploads/handbook.pdf\"]",
  "date": "2026-12-01T08:00:00+00:00",
  "modified": "2026-12-01T08:00:00+00:00"
}
```

| Field | Meaning |
|-------|---------|
| `pages` | Page count, `0` until the text has been read |
| `hidden` | Hidden from galleries that list every PDF |
| `tagged` | Whether the PDF has accessibility tags; `null` until it has been checked |
| `indexed` | Whether its text is in the site search |
| `thumbnail` | The cover image address, or empty |
| `cover_id` | A cover image chosen by hand, or `0` |

An ID that is not a PDF answers `404`.

### `PUT` or `PATCH /documents/{id}`

Changes only what you send:

| Field | Type | Meaning |
|-------|------|---------|
| `hidden` | boolean | Hide the PDF from galleries that list every PDF, or show it again |
| `categories` | array of IDs | PDF categories. Replaces the current list; `[]` removes them all |
| `tags` | array of IDs | PDF tags. Replaces the current list |

An ID that is not a PDF category or tag is refused with `400`, and then nothing is changed. Create categories and tags with core's routes: `/wp/v2/flipset_category` and `/wp/v2/flipset_tag`.

```js
wp.apiFetch( {
	path: '/flipset/v1/documents/87',
	method: 'PATCH',
	data: { hidden: true, categories: [ 7 ] },
} );
```

Uploading, renaming and deleting PDFs is done with core's `/wp/v2/media` route.

## Errors

Errors are JSON with a `code`, a `message` and the HTTP status in `data.status`:

| Code | Status | When |
|------|--------|------|
| `flipset_rest_forbidden` | 401 or 403 | Not signed in, or without the capability |
| `flipset_rest_not_found` | 404 | No saved embed or PDF with that ID |
| `flipset_rest_invalid_file` | 400 | The embed's `file` is missing or not allowed |
| `flipset_rest_invalid_term` | 400 | A category or tag ID that does not exist |
| `rest_invalid_param`, `rest_missing_callback_param` | 400 | A parameter of the wrong type or value, or `file` missing on create |

## Versions

Routes under `flipset/v1` keep their fields and meaning. New fields may be added. Anything that would break a caller goes into a new namespace (`flipset/v2`), and `v1` stays for at least one major release after that, following the [compatibility promise](HOOKS.md#compatibility-promise).
