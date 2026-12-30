# Keyboard shortcuts

Click the viewer (or Tab to it) so it has focus, then press `?` to open the guide inside the viewer. The same list is under **More tools → Shortcuts Guide**. Press `?` or `Esc` again to close it. Keys are ignored while you type in the page box or the search box. Apart from `Ctrl` + `F`, keys pressed with `Ctrl` or `⌘` are left to the browser, so reload, bookmark and page zoom work as usual.

| Action | Keys |
|--------|------|
| Next page | `→`, `↓`, `J`, `Page Down` |
| Previous page | `←`, `↑`, `K`, `Page Up` |
| First / last page | `Home`, `End` |
| Next / previous page in presentation mode | `Space`, `Shift` + `Space` |
| Zoom in / out | `+` (or `=`), `-` |
| Fit page / fit width | `0` |
| Rotate | `R` |
| Reading theme (light, dark, sepia, high contrast) | `D` |
| Full screen | `F` |
| Presentation mode | `P` |
| Find in document | `/`, `Ctrl` + `F` (`⌘` + `F` on a Mac) |
| Back to the page you were on after following a link inside the PDF | `Alt` + `←` |
| Text view: the page as text that wraps, in reading order | `T` |
| Hand tool (drag to pan) | `H` |
| Play or pause the auto-flip slideshow (when the embed has one) | `S` |
| Shortcuts guide | `?` |
| Close a panel, the guide or presentation mode; clear the search | `Esc` |

In scroll view `↑` and `↓` scroll the page as usual; the arrows turn pages in the other views.

On the page slider (the bar under the toolbar), `←` and `→` turn pages one at a time.

In the page box you can type a page number, or the page's own label when the PDF has one (`iv`, `A-3`), and press `Enter`.

## More tools menu

Open it with `Enter`, `Space`, `↓` or `↑` on its button. `↑`, `↓`, `Home` and `End` move between the items, `Esc` returns to the button, and tabbing past the menu closes it.

## Lightbox

Focus moves into the dialog and `Tab` stays inside it. `Esc` closes whatever is open on top first (the More tools menu, the guide, the Share window, a side panel, a search, presentation mode) and the lightbox when nothing is. Focus then goes back to what opened it.

## Hiding the menu item

The **Keyboard shortcuts guide** switch under Flipset → Settings, or `shortcuts="false"` on one embed, removes the *Shortcuts Guide* item from the More tools menu. The keys, including `?`, keep working.

## For developers

The rows of the guide come from `Flipset_Viewer::shortcut_groups()`. The keys are handled in the `keydown` listener in `src/viewer/parts/keyboard.js` (bundled into `assets/js/flipset-viewer.js` by `npm run build`). Change them together.
