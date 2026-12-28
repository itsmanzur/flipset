<?php
/**
 * Prints many near-identical viewers once.
 *
 * A gallery of 24 PDFs holds 24 closed viewers whose toolbars, menus and dialogs differ only in
 * ids and addresses. This keeps the markup of the first one, and for each other one only the
 * pieces that differ. The page's script puts a viewer together when its card is opened
 * (assets/js/flipset-library.js).
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Packs finished viewer markup into a template and differences.
 */
class Flipset_Compact {

	/**
	 * Templates: lists of markup pieces.
	 *
	 * @var array[]
	 */
	private $templates = array();

	/**
	 * Key => array( template number, viewer number, array( piece number => markup ) ).
	 *
	 * @var array[]
	 */
	private $items = array();

	/**
	 * Add one viewer.
	 *
	 * @param string $key  Id of the element the viewer goes into.
	 * @param string $html Finished, escaped viewer markup.
	 */
	public function add( $key, $html ) {
		// Every id inside a viewer starts with the viewer's own id.
		$number = preg_match( '/ id="flipset-viewer-(\d+)"/', $html, $match ) ? (int) $match[1] : 0;
		if ( $number ) {
			$html = (string) preg_replace( '/flipset-viewer-' . $number . '(?!\d)/', 'flipset-viewer-{n}', $html );
		}
		$pieces = preg_split( '/("[^"]*"|<[a-z]+|<\/[a-z]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );

		foreach ( $this->templates as $index => $template ) {
			if ( count( $template ) !== count( $pieces ) ) {
				continue;
			}
			$changed = array_diff_assoc( $pieces, $template );
			if ( count( $changed ) <= count( $pieces ) / 4 ) {
				$this->items[ $key ] = array( $index, $number, (object) $changed );
				return;
			}
		}
		$this->templates[]   = $pieces;
		$this->items[ $key ] = array( count( $this->templates ) - 1, $number, (object) array() );
	}

	/**
	 * The packed viewers as a data element. "<", ">" and "&" are encoded, so the markup inside
	 * cannot end the element and content filters do not take it for tags. Only a <script> element is read back: people without the
	 * unfiltered_html capability cannot put one in a post.
	 *
	 * @return string
	 */
	public function data_element() {
		if ( ! $this->items ) {
			return '';
		}
		$data = wp_json_encode(
			array(
				'templates' => $this->templates,
				'items'     => $this->items,
			),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
		return $data ? '<script type="application/json" class="flipset-compact">' . $data . '</script>' : '';
	}

	/**
	 * Whether galleries may print viewers this way.
	 *
	 * @return bool
	 */
	public static function allowed() {
		// An add-on that wraps the viewer may look for its markup when the page loads.
		$plain = ! has_filter( 'flipset/viewer_html' ) && ! has_action( 'flipset/before_viewer' );

		/**
		 * Filter whether a gallery prints the shared parts of its closed viewers only once.
		 *
		 * With true, a viewer's markup is put into the page when its card is opened, and
		 * `flipset:inserted` is dispatched on the element that holds it.
		 *
		 * @param bool $compact True, or false when something hooks flipset/viewer_html or
		 *                      flipset/before_viewer.
		 */
		return (bool) apply_filters( 'flipset/compact_library', $plain );
	}
}
