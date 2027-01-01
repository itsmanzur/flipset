# Flipset JavaScript API

Since 1.4.0. For scripts on the front end that want to control a viewer or react to it.

The API is there once the viewer script has run. Load your script after it (give it `flipset-viewer` as a dependency), or wait for `DOMContentLoaded`. A page that shows only `[flipset display="button"]` or `display="cover"` loads the viewer script when the first one is opened, so `Flipset.get` does not exist there before that.

## `Flipset.get( target )`

`target` is an element, an element id or a CSS selector. It may be the `.flipset-viewer` itself, something inside it, or a wrapper around it (the first viewer inside is used).

Returns a handle, or `null` when there is no viewer there, or when the viewer belongs to a lightbox that has not been opened yet. A viewer that is still waiting to be scrolled into view is started by this call.

```js
var book = Flipset.get( '#my-block .flipset-viewer' );

book.goTo( 5 );
```

## The handle

| Member | What it does |
|--------|--------------|
| `goTo( page )` | Show a page. Numbers outside the document are brought inside it |
| `next()`, `prev()` | Turn forward or back. In two-page and flip views this moves a spread |
| `zoom( value )` | A number from `0.4` to `3`, or `'page'` or `'width'` to fit |
| `find( text )` | Search the document, mark the matches and show the first one, as if the reader had used the find box. Returns a promise of the number of matches (since 2.3.0) |
| `getPage()` | The current page number |
| `getNumPages()` | Pages in the document, `0` until it has loaded |
| `getRotation()` | How far the pages are turned with Rotate: `0`, `90`, `180` or `270` (since 1.5.0) |
| `setTextView( on )` | Show the page as text that wraps, in reading order (`true`), or as the page again (`false`). Returns a promise (since 1.5.0) |
| `isTextView()` | `true` while the text view is shown (since 1.5.0) |
| `ready()` | A promise that resolves when the document has loaded |
| `element` | The `.flipset-viewer` element |

`goTo`, `next`, `prev`, `zoom` and `find` return a promise. They can be called straight away: a call made while the file is still loading runs when it arrives. If the file never loads (not found, or a password nobody types), the promise stays pending; listen for `flipset:error` to handle that.

A handle belongs to the viewer as it was when you asked. If the viewer is rebuilt (`FlipsetViewer.rebind`), call `Flipset.get` again.

```html
<button type="button" id="to-prices">See the price list</button>
<script>
document.getElementById( 'to-prices' ).addEventListener( 'click', function () {
	var book = Flipset.get( '.flipset-viewer' );
	if ( book ) {
		book.goTo( 12 ).then( function () {
			book.element.scrollIntoView( { behavior: 'smooth' } );
		} );
	}
} );
</script>
```

## Events

The viewer dispatches bubbling `CustomEvent`s on the `.flipset-viewer` element. `event.detail` always includes `fileUrl` plus the fields below.

| Event | Extra `detail` fields |
|-------|----------------------|
| `flipset:ready` | `numPages`, `viewMode` |
| `flipset:pagechange` | `page`, `numPages` |
| `flipset:lightbox-open`, `flipset:lightbox-close` | Dispatched on `document` (not on the viewer, which is not bound until the first open); `detail.dialog` is the dialog element |
| `flipset:inserted` | Dispatched on the element that holds viewer markup added after the page loaded: an opened gallery card, or a gallery after paging, searching or "Load more" (since 2.2.0). It bubbles. No `detail` |
| `flipset:autoflip` | `playing` (boolean), `seconds` |
| `flipset:zoom` | `zoom`, `fitMode` (`page`, `width` or `none`) |
| `flipset:search` | `query`, `hitsCount`, `currentHit` (absent when there are no hits) |
| `flipset:print` | `page`, `pages` (the page numbers actually sent to the print window) |
| `flipset:download` | — |
| `flipset:rotate` | `rotation` (`0`, `90`, `180` or `270`), `page` (since 1.5.0) |
| `flipset:textview` | `on` (boolean): the text view was switched on or off (since 1.5.0) |
| `flipset:error` | `stage` (`load` or `render`), `kind`, `error`; for `load` also `isCors` (the file is on another site) and `url`. `kind` is `notfound`, `damaged`, `denied`, `server`, `network`, `cors` or `other` for `load`, and `render` for `render` |

```js
document.addEventListener( 'flipset:pagechange', function ( event ) {
	console.log( event.detail.page, 'of', event.detail.numPages );
} );
```

## Other globals

- `window.FlipsetViewer.bind( element )` binds a `.flipset-viewer` that was added to the page after load.
- `window.FlipsetPoster.init()` binds `.flipset-poster` elements added after load. On a page that has only posters, `window.FlipsetViewer` exists only after the first poster is opened.
- `window.Flipset.loadPdfjs()` returns a promise for Flipset's own bundled PDF.js (6.5.438), with its worker already set. It loads the modern build where the browser supports it and the legacy build otherwise, and only once per page. The promise is rejected with an error named `FlipsetUnsupportedBrowser` if neither build runs (the viewer then shows an "open the PDF" card). Script handle: `flipset-pdfjs`.
- `window.Flipset.pdfjsLib` is the same object once that promise has resolved. Flipset puts `window.pdfjsLib` back exactly as it found it (another plugin's copy, or unset) so it never collides with other PDF plugins; do not depend on the global.
- `window.Flipset.pdfjsParams( params )` adds the addresses of the bundled image decoders and colour profiles to the options you pass to `getDocument()`. Always pass `isEvalSupported: false` as well.
