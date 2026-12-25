# Upgrading from older versions

Updates keep your settings, saved embeds, shortcodes, blocks and pages. This page lists what works differently after updating to 1.3.1 or an older version, newest first. Versions not listed need nothing. Newer versions are in the Upgrading section of the [readme](../readme.txt) and on the [changelog page](https://flipset.thereadscope.com/docs/changelog.html#upgrading).

## To 1.3.1

* The admin menus are now called Embed a PDF, Document Gallery and My PDFs, and the Flipset Library block is called Flipset Gallery. Shortcodes, block names and page addresses did not change.

## To 1.3.0

* A reading theme a visitor had picked before this version has to be picked once more.
* Developers: `flipset:error` carries `stage` and `kind`, and the gallery no longer sets `--flipset-accent` on itself, so a value set on `:root` reaches it.

## To 1.2.0

* A gallery that lists every PDF keeps doing so. To leave a PDF out, use "Hide from library" in My PDFs, or list the PDFs you want with `ids`.
* PDFs are downloaded in parts (HTTP range requests) so page 1 shows sooner. Servers without range support still get the whole file.
* Scripts and stylesheets load minified. Set `SCRIPT_DEBUG` to `true` in `wp-config.php` to load the readable files.

## To 1.1.2

* An unrecognised value in an on/off attribute (for example `search="maybe"`) uses that attribute's default again, as before 1.1.1.

## To 1.1.0

* Developers: `Flipset_Thumbnails::get_thumbnail_id()` returns the custom cover when a PDF has one.
