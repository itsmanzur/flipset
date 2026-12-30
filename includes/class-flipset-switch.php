<?php
/**
 * Switch to Flipset: find PDF embeds made with other plugins and convert them.
 *
 * Only post_content is changed, only for the pages the user ticks, and the
 * original is kept so the change can be undone. Nothing that belongs to the
 * other plugin is edited or deleted.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scanner, converter and the Flipset → Settings → Switch screen.
 */
class Flipset_Switch {

	/** Admin page slug. */
	const SLUG = 'flipset-switch';

	/** Post meta holding the content as it was before the first conversion. */
	const BACKUP_META = '_flipset_switch_backup';

	/** Post meta holding a hash of the converted content, so Undo never overwrites later edits. */
	const HASH_META = '_flipset_switch_hash';

	/** Most pages listed in one scan. */
	const LIMIT = 200;

	/** Block name => source plugin. */
	const BLOCKS = array(
		'pdfemb/pdf-embedder-viewer' => 'pdf-embedder',
		'embedpress/embedpress-pdf'  => 'embedpress',
		'embedpress/embedpress'      => 'embedpress',
		'pdfjsblock/pdfjs-embed'     => 'pdfjs',
	);

	/** Shortcode tag => source plugin. */
	const SHORTCODES = array(
		'pdf-embedder'   => 'pdf-embedder',
		'dflip'          => 'dearflip',
		'real3dflipbook' => 'real3d',
		'pdfjs-viewer'   => 'pdfjs',
		'embedpress'     => 'embedpress',
		'embedpress_pdf' => 'embedpress',
	);

	/**
	 * Hook the screen and its form actions.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_page' ), 25 );
		add_action( 'admin_post_flipset_switch', array( $this, 'handle' ) );
	}

	/**
	 * Names of the plugins the scanner understands.
	 *
	 * @return string[]
	 */
	public static function sources() {
		return array(
			'dearflip'     => 'DearFlip',
			'pdf-embedder' => 'PDF Embedder',
			'embedpress'   => 'EmbedPress',
			'real3d'       => 'Real3D Flipbook',
			'pdfjs'        => 'PDF.js Viewer',
		);
	}

	/**
	 * The switching guide for a source plugin. The pages are built from docs/switch/.
	 *
	 * @param string $source Source key, see sources().
	 * @return string URL, or '' for an unknown source.
	 */
	public static function guide_url( $source ) {
		$pages = array(
			'dearflip'     => 'dearflip',
			'pdf-embedder' => 'pdf-embedder',
			'embedpress'   => 'embedpress',
			'real3d'       => 'real3d-flipbook',
			'pdfjs'        => 'pdfjs-viewer',
		);
		return isset( $pages[ $source ] ) ? 'https://flipset.thereadscope.com/docs/switch-from-' . $pages[ $source ] . '.html' : '';
	}

	/*
	 * ---------------------------------------------------------------------
	 * Finding.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Every embed from another plugin in a piece of content, in order.
	 *
	 * @param string $content Raw post content.
	 * @return array[] Each: source, offset, original, replacement ('' when it cannot be converted), note.
	 */
	public function find( $content ) {
		$content = (string) $content;
		$items   = array();
		$taken   = $this->code_ranges( $content );

		$names = implode(
			'|',
			array_map(
				static function ( $name ) {
					return preg_quote( $name, '#' );
				},
				array_keys( self::BLOCKS )
			)
		);
		$block = '#<!--\s+wp:(' . $names . ')(?:\s+(\{(?:(?!-->).)*?\}))?\s+(?:/-->|-->(?:.*?)<!--\s+/wp:\1\s+-->)#s';
		if ( preg_match_all( $block, $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $matches as $match ) {
				list( $original, $offset ) = $match[0];
				if ( $this->overlaps( $taken, $offset, strlen( $original ) ) ) {
					continue;
				}
				$attributes = isset( $match[2][0] ) && '' !== $match[2][0] ? json_decode( $match[2][0], true ) : array();
				$result     = $this->from_block( $match[1][0], is_array( $attributes ) ? $attributes : array() );
				// A block that is not a PDF (EmbedPress also embeds videos and maps) is left out entirely,
				// and so is any shortcode text saved inside it.
				$taken[] = array( $offset, $offset + strlen( $original ) );
				if ( null !== $result ) {
					$items[] = $this->item( self::BLOCKS[ $match[1][0] ], $offset, $original, $result, true );
				}
			}
		}

		$pattern = '/' . get_shortcode_regex( array_keys( self::SHORTCODES ) ) . '/';
		if ( preg_match_all( $pattern, $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $matches as $match ) {
				list( $original, $offset ) = $match[0];
				// [[tag]] is how WordPress writes a shortcode that must stay as text.
				$escaped = '[' === $match[1][0] && ']' === $match[6][0];
				if ( $escaped || $this->overlaps( $taken, $offset, strlen( $original ) ) ) {
					continue;
				}
				$tag        = $match[2][0];
				$attributes = shortcode_parse_atts( $match[3][0] );
				$inner      = isset( $match[5][0] ) ? trim( $match[5][0] ) : '';
				$result     = $this->from_shortcode( $tag, is_array( $attributes ) ? $attributes : array(), $inner );
				if ( null !== $result ) {
					$items[] = $this->item( self::SHORTCODES[ $tag ], $offset, $original, $result, false );
				}
			}
		}

		usort(
			$items,
			static function ( $a, $b ) {
				return $a['offset'] <=> $b['offset'];
			}
		);
		return $items;
	}

	/**
	 * Content with every convertible embed replaced.
	 *
	 * @param string $content Raw post content.
	 * @return string
	 */
	public function convert_content( $content ) {
		foreach ( array_reverse( $this->find( $content ) ) as $item ) {
			if ( '' !== $item['replacement'] ) {
				$content = substr_replace( $content, $item['replacement'], $item['offset'], strlen( $item['original'] ) );
			}
		}
		return $content;
	}

	/**
	 * Places where a shortcode is shown as an example rather than run.
	 *
	 * @param string $content Raw post content.
	 * @return array[] Start and end offsets.
	 */
	private function code_ranges( $content ) {
		$ranges = array();
		if ( preg_match_all( '#<(pre|code)\b[^>]*>.*?</\1>#is', $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $matches[0] as $match ) {
				$ranges[] = array( $match[1], $match[1] + strlen( $match[0] ) );
			}
		}
		return $ranges;
	}

	/**
	 * Whether a match touches a range already dealt with.
	 *
	 * @param array[] $ranges Start and end offsets.
	 * @param int     $offset Match start.
	 * @param int     $length Match length.
	 * @return bool
	 */
	private function overlaps( $ranges, $offset, $length ) {
		foreach ( $ranges as $range ) {
			if ( $offset < $range[1] && $offset + $length > $range[0] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Turn what was read from an embed into a result row.
	 *
	 * @param string $source   Source key.
	 * @param int    $offset   Where it starts.
	 * @param string $original Exact original text.
	 * @param array  $result   Either { atts } or { note }.
	 * @param bool   $block    Write a block rather than a shortcode.
	 * @return array
	 */
	private function item( $source, $offset, $original, $result, $block ) {
		$replacement = '';
		if ( ! empty( $result['atts'] ) ) {
			$replacement = $block ? get_comment_delimited_block_content( 'flipset/viewer', $result['atts'], '' ) : $this->shortcode( $result['atts'] );
		}
		return array(
			'source'      => $source,
			'offset'      => $offset,
			'original'    => $original,
			'replacement' => $replacement,
			'note'        => isset( $result['note'] ) ? $result['note'] : '',
		);
	}

	/**
	 * Write a [flipset] shortcode.
	 *
	 * @param array $atts Block-style attributes.
	 * @return string
	 */
	private function shortcode( $atts ) {
		$out = '[flipset';
		foreach ( $atts as $key => $value ) {
			if ( is_bool( $value ) ) {
				$value = $value ? 'true' : 'false';
			}
			$value = 'file' === $key
				? str_replace( array( '[', ']', '"' ), array( '%5B', '%5D', '%22' ), (string) $value )
				: str_replace( array( '[', ']', '"' ), '', (string) $value );
			$out  .= ' ' . $key . '="' . $value . '"';
		}
		return $out . ']';
	}

	/*
	 * ---------------------------------------------------------------------
	 * Reading each plugin's settings.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Read a block from another plugin.
	 *
	 * @param string $name Block name.
	 * @param array  $a    Saved block attributes.
	 * @return array|null Null when the block does not show a PDF.
	 */
	private function from_block( $name, $a ) {
		if ( 'pdfemb/pdf-embedder-viewer' === $name ) {
			return $this->pdf_embedder( $a );
		}
		if ( 'pdfjsblock/pdfjs-embed' === $name ) {
			$url = $this->text( $a, 'externalURL' );
			if ( '' === $url ) {
				$url = $this->text( $a, 'imageURL' );
			}
			if ( '' === $url && ! empty( $a['imgID'] ) ) {
				$url = (string) wp_get_attachment_url( (int) $a['imgID'] );
			}
			return $this->result(
				$url,
				array(
					'width'    => $this->size( $this->text( $a, 'viewerWidth' ) ),
					'height'   => $this->size( $this->text( $a, 'viewerHeight' ) ),
					'download' => isset( $a['showDownload'] ) && ! $a['showDownload'] ? false : null,
					'print'    => isset( $a['showPrint'] ) && ! $a['showPrint'] ? false : null,
				)
			);
		}

		// EmbedPress: the PDF block keeps the address in `href`, the general block in `url`.
		$url = $this->text( $a, 'href' );
		if ( '' === $url ) {
			$url = $this->text( $a, 'url' );
		}
		if ( 'embedpress/embedpress' === $name && ! $this->is_pdf( $url ) ) {
			return null;
		}
		if ( ! empty( $a['lockContent'] ) || ! empty( $a['scheduleEmbed'] ) ) {
			return $this->locked();
		}
		return $this->embedpress(
			$url,
			array(
				'width'    => $this->text( $a, 'width' ),
				'height'   => $this->text( $a, 'height' ),
				'style'    => $this->text( $a, 'viewerStyle' ),
				'mode'     => $this->text( $a, 'displayMode' ),
				'label'    => $this->text( $a, 'triggerText' ),
				'download' => isset( $a['download'] ) && ! $a['download'] ? 'false' : '',
			)
		);
	}

	/**
	 * EmbedPress settings, read the same way from its blocks and shortcodes.
	 *
	 * @param string $url PDF address.
	 * @param array  $s   Keys width, height, style, mode, label, download; all text.
	 * @return array
	 */
	private function embedpress( $url, $s ) {
		$modes = array(
			'lightbox' => 'cover',
			'button'   => 'button',
			'link'     => 'link',
			'text'     => 'link',
		);
		return $this->result(
			$url,
			array(
				'width'    => $this->size( $s['width'] ),
				'height'   => $this->size( $s['height'] ),
				'view'     => false !== strpos( $s['style'], 'flip' ) ? 'flip' : null,
				'download' => 'false' === $s['download'] ? false : null,
				'lightbox' => isset( $modes[ $s['mode'] ] ) ? $modes[ $s['mode'] ] : null,
				'label'    => isset( $modes[ $s['mode'] ] ) ? $s['label'] : '',
			)
		);
	}

	/**
	 * Result for a PDF the other plugin does not show to everyone.
	 *
	 * @return array
	 */
	private function locked() {
		return array( 'note' => __( 'This PDF is locked or scheduled in EmbedPress. Switching would show it to everyone, so replace it by hand.', 'flipset' ) );
	}

	/**
	 * Read a shortcode from another plugin.
	 *
	 * @param string $tag   Shortcode tag.
	 * @param array  $a     Its attributes.
	 * @param string $inner Text between the opening and closing tag.
	 * @return array|null Null when it does not show a PDF.
	 */
	private function from_shortcode( $tag, $a, $inner ) {
		switch ( $tag ) {
			case 'pdf-embedder':
				return $this->pdf_embedder( $a );

			case 'dflip':
				return $this->dearflip( $a, $inner );

			case 'real3dflipbook':
				return $this->real3d( $a );

			case 'pdfjs-viewer':
				$url = $this->text( $a, 'url' );
				if ( '' === $url && ! empty( $a['attachment_id'] ) ) {
					$url = (string) wp_get_attachment_url( (int) $a['attachment_id'] );
				}
				return $this->result(
					$url,
					array(
						'width'    => $this->size( $this->text( $a, 'viewer_width' ) ),
						'height'   => $this->size( $this->text( $a, 'viewer_height' ) ),
						'download' => 'false' === $this->text( $a, 'download' ) ? false : null,
						'print'    => 'false' === $this->text( $a, 'print' ) ? false : null,
					)
				);
		}

		// EmbedPress: the address is between the tags, or the first unnamed value.
		$url = '' !== $inner ? trim( wp_strip_all_tags( $inner ) ) : $this->text( $a, 'url' );
		if ( '' === $url && isset( $a[0] ) ) {
			$url = trim( (string) $a[0] );
		}
		if ( 'embedpress' === $tag && ! $this->is_pdf( $url ) ) {
			return null;
		}
		if ( in_array( strtolower( $this->text( $a, 'protection_content' ) ), array( 'true', 'yes', '1' ), true ) ) {
			return $this->locked();
		}
		return $this->embedpress(
			$url,
			array(
				'width'    => $this->text( $a, 'width' ),
				'height'   => $this->text( $a, 'height' ),
				'style'    => $this->text( $a, 'viewer_style' ),
				'mode'     => $this->text( $a, 'display_mode' ),
				'label'    => $this->text( $a, 'trigger_text' ),
				'download' => $this->text( $a, 'download' ),
			)
		);
	}

	/**
	 * PDF Embedder, block or shortcode. Its free viewer has no download or print button.
	 *
	 * @param array $a Attributes.
	 * @return array
	 */
	private function pdf_embedder( $a ) {
		$url = $this->text( $a, 'url' );
		if ( '' === $url && ! empty( $a['pdfID'] ) ) {
			$url = (string) wp_get_attachment_url( (int) $a['pdfID'] );
		}
		return $this->result(
			$url,
			array(
				'width'    => $this->size( $this->text( $a, 'width' ) ),
				'height'   => $this->size( $this->text( $a, 'height' ) ),
				'page'     => (int) $this->text( $a, 'page' ) > 1 ? (int) $this->text( $a, 'page' ) : null,
				'download' => false,
				'print'    => false,
			)
		);
	}

	/**
	 * DearFlip: [dflip source="…"] or [dflip id="…"], where the id is a saved book.
	 *
	 * @param array  $a     Attributes.
	 * @param string $inner Button text.
	 * @return array
	 */
	private function dearflip( $a, $inner ) {
		if ( '' !== $this->text( $a, 'books' ) ) {
			return array( 'note' => __( 'This shows several books at once. Replace it with a Flipset gallery by hand.', 'flipset' ) );
		}
		$id   = (int) $this->text( $a, 'id' );
		$post = $id ? get_post( $id ) : null;
		$post = $post && 'dflip' === $post->post_type ? $post : null;
		if ( 'hidden' === $this->text( $a, 'type' ) || ( $post && ( 'publish' !== $post->post_status || '' !== $post->post_password ) ) ) {
			return array( 'note' => __( 'DearFlip does not show this book to visitors (hidden, draft, private or password protected). Switching would make the PDF public, so replace it by hand.', 'flipset' ) );
		}
		$url  = $this->text( $a, 'source' );
		$book = $post ? get_post_meta( $id, '_dflip_data', true ) : array();
		$book = is_array( $book ) ? $book : array();
		if ( '' === $url ) {
			if ( 'image' === $this->text( $book, 'source_type' ) ) {
				return array( 'note' => __( 'This book is made of images, not a PDF file. Upload it as a PDF, then add it with Flipset.', 'flipset' ) );
			}
			$url = $this->text( $book, 'pdf_source' );
		}
		$type  = $this->text( $a, 'type' );
		$modes = array(
			'thumb'  => 'cover',
			'button' => 'button',
		);
		return $this->result(
			$url,
			array(
				'height'   => $this->size( $this->text( $a, 'height' ) ),
				'view'     => 'flip',
				'download' => 'false' === $this->text( $book, 'enable_download' ) ? false : null,
				'lightbox' => isset( $modes[ $type ] ) ? $modes[ $type ] : null,
				'label'    => isset( $modes[ $type ] ) ? trim( wp_strip_all_tags( $inner ) ) : '',
			)
		);
	}

	/**
	 * Real3D Flipbook: [real3dflipbook pdf="…"] or [real3dflipbook id="…"], saved in an option.
	 *
	 * @param array $a Attributes.
	 * @return array
	 */
	private function real3d( $a ) {
		if ( 'all' === $this->text( $a, 'id' ) || '' !== $this->text( $a, 'category' ) || '' !== $this->text( $a, 'author' ) ) {
			return array( 'note' => __( 'This shows several books at once. Replace it with a Flipset gallery by hand.', 'flipset' ) );
		}
		$id   = (int) $this->text( $a, 'id' );
		$book = $id > 0 ? get_option( 'real3dflipbook_' . $id ) : array();
		$book = is_array( $book ) ? $book : array();
		$url  = $this->text( $a, 'pdf' );
		if ( '' === $url ) {
			$url = $this->text( $book, 'pdfUrl' );
			if ( '' === $url && ! empty( $book['pages'] ) ) {
				return array( 'note' => __( 'This book is made of images, not a PDF file. Upload it as a PDF, then add it with Flipset.', 'flipset' ) );
			}
		}
		// A saved book can open in a lightbox without the shortcode saying so.
		$mode     = $this->text( $a, 'mode' );
		$lightbox = 'lightbox' === ( '' !== $mode ? $mode : $this->text( $book, 'mode' ) );
		$label    = $this->text( $a, 'lightboxtext' );
		$label    = '' !== $label ? $label : $this->text( $book, 'lightboxText' );
		return $this->result(
			$url,
			array(
				'view'     => 'flip',
				'page'     => (int) $this->text( $a, 'startpage' ) > 1 ? (int) $this->text( $a, 'startpage' ) : null,
				'lightbox' => $lightbox ? ( '' !== $label ? 'button' : 'cover' ) : null,
				'label'    => $lightbox ? $label : '',
			)
		);
	}

	/**
	 * Finish a result: an address is required, empty settings are dropped.
	 *
	 * @param string $url  PDF address.
	 * @param array  $atts Other attributes; null or '' means "leave Flipset's default".
	 * @return array
	 */
	private function result( $url, $atts ) {
		$url = esc_url_raw( trim( (string) $url ) );
		if ( '' === $url ) {
			return array( 'note' => __( 'No PDF file was found for this one. Replace it by hand.', 'flipset' ) );
		}
		$atts = array_filter(
			$atts,
			static function ( $value ) {
				return null !== $value && '' !== $value;
			}
		);
		return array( 'atts' => array( 'file' => $url ) + $atts );
	}

	/**
	 * One attribute as trimmed text.
	 *
	 * @param array  $a   Attributes.
	 * @param string $key Key.
	 * @return string
	 */
	private function text( $a, $key ) {
		return isset( $a[ $key ] ) && is_scalar( $a[ $key ] ) ? trim( (string) $a[ $key ] ) : '';
	}

	/**
	 * A width or height as CSS, or '' for "automatic" values.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private function size( $value ) {
		$value = strtolower( trim( (string) $value ) );
		if ( preg_match( '/^\d+(\.\d+)?$/', $value ) ) {
			return (float) $value > 0 ? $value . 'px' : '';
		}
		return preg_match( '/^\d+(\.\d+)?(px|%|em|rem|vh|vw)$/', $value ) ? $value : '';
	}

	/**
	 * Whether an address points at a PDF file.
	 *
	 * @param string $url Address.
	 * @return bool
	 */
	private function is_pdf( $url ) {
		return (bool) preg_match( '/\.pdf($|[?#])/i', (string) $url );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Scanning, converting and undoing.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Post types worth searching: everything edited in wp-admin, plus reusable blocks and templates.
	 *
	 * @return string[]
	 */
	private function post_types() {
		$types = array_values( get_post_types( array( 'show_ui' => true ) ) );
		return array_values( array_diff( $types, array( 'attachment', 'dflip', 'r3d', 'revision', 'nav_menu_item' ) ) );
	}

	/**
	 * Pages and posts that hold an embed from another plugin.
	 *
	 * @return array[] Each: post (WP_Post), items, builder (page builder name or '').
	 */
	public function scan() {
		global $wpdb;

		$likes = array();
		foreach ( array_keys( self::SHORTCODES ) as $tag ) {
			$likes[] = '%' . $wpdb->esc_like( '[' . $tag ) . '%';
		}
		foreach ( array_keys( self::BLOCKS ) as $name ) {
			$likes[] = '%' . $wpdb->esc_like( '<!-- wp:' . $name . ' ' ) . '%';
		}
		$types = $this->post_types();
		$where = implode( ' OR ', array_fill( 0, count( $likes ), 'post_content LIKE %s' ) );
		$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- placeholders only are interpolated; a one-off admin scan.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type IN ($in) AND post_status IN ('publish','draft','pending','future','private') AND ($where) ORDER BY ID DESC LIMIT %d",
				array_merge( $types, $likes, array( self::LIMIT ) )
			)
		);
		// phpcs:enable

		$found = array();
		foreach ( $ids as $id ) {
			$post  = get_post( (int) $id );
			$items = $post && current_user_can( 'edit_post', $post->ID ) ? $this->find( $post->post_content ) : array();
			if ( $items ) {
				$found[] = array(
					'post'    => $post,
					'items'   => $items,
					'builder' => $this->builder( $post->ID ),
				);
			}
		}
		return $found;
	}

	/**
	 * The page builder that draws a page from its own data, if any.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function builder( $post_id ) {
		if ( 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
			return 'Elementor';
		}
		return get_post_meta( $post_id, '_fl_builder_enabled', true ) ? 'Beaver Builder' : '';
	}

	/**
	 * Convert one page.
	 *
	 * @param int $post_id Post ID.
	 * @return true|WP_Error
	 */
	public function convert_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) || ! current_user_can( 'unfiltered_html' ) ) {
			return new WP_Error( 'flipset_switch', __( 'You are not allowed to change that page.', 'flipset' ) );
		}
		if ( '' !== $this->builder( $post->ID ) ) {
			return new WP_Error( 'flipset_switch', __( 'That page is built with a page builder. Change it in the builder.', 'flipset' ) );
		}
		$content = $this->convert_content( $post->post_content );
		if ( $content === $post->post_content ) {
			return new WP_Error( 'flipset_switch', __( 'Nothing on that page can be converted.', 'flipset' ) );
		}

		// The first original is kept, so Undo goes all the way back. If the page was edited since the
		// last switch, the edited text is kept instead, so Undo never drops those edits.
		$edited = md5( $post->post_content ) !== get_post_meta( $post->ID, self::HASH_META, true );
		if ( $edited || ! metadata_exists( 'post', $post->ID, self::BACKUP_META ) ) {
			update_post_meta( $post->ID, self::BACKUP_META, wp_slash( $post->post_content ) );
		}

		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => $content,
				)
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		update_post_meta( $post->ID, self::HASH_META, md5( (string) get_post( $post->ID )->post_content ) );
		return true;
	}

	/**
	 * Put a converted page back as it was.
	 *
	 * @param int $post_id Post ID.
	 * @return true|WP_Error
	 */
	public function undo_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) || ! current_user_can( 'unfiltered_html' ) ) {
			return new WP_Error( 'flipset_switch', __( 'You are not allowed to change that page.', 'flipset' ) );
		}
		if ( ! metadata_exists( 'post', $post->ID, self::BACKUP_META ) ) {
			return new WP_Error( 'flipset_switch', __( 'There is nothing to undo for that page.', 'flipset' ) );
		}
		if ( md5( $post->post_content ) !== get_post_meta( $post->ID, self::HASH_META, true ) ) {
			return new WP_Error( 'flipset_switch', __( 'That page was edited after the switch. Use its revisions instead, so your edits are not lost.', 'flipset' ) );
		}
		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => (string) get_post_meta( $post->ID, self::BACKUP_META, true ),
				)
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		delete_post_meta( $post->ID, self::BACKUP_META );
		delete_post_meta( $post->ID, self::HASH_META );
		return true;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Screen.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Register Flipset → Settings → Switch to Flipset.
	 *
	 * @return void
	 */
	public function add_page() {
		add_submenu_page(
			Flipset_Admin::PAGE_SLUG,
			__( 'Switch to Flipset', 'flipset' ),
			__( 'Switch to Flipset', 'flipset' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Convert or undo the pages sent by the screen.
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'flipset' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'flipset_switch' );

		$undo = isset( $_POST['undo'] ) ? absint( $_POST['undo'] ) : 0;
		$ids  = isset( $_POST['posts'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['posts'] ) ) ) : array();
		$done = 0;
		$fail = '';

		foreach ( $undo ? array( $undo ) : $ids as $id ) {
			$result = $undo ? $this->undo_post( $id ) : $this->convert_post( $id );
			if ( is_wp_error( $result ) ) {
				$fail = $result->get_error_message();
			} else {
				++$done;
			}
		}

		$args = array( 'page' => self::SLUG );
		if ( $done ) {
			$args[ $undo ? 'restored' : 'converted' ] = $done;
		}
		if ( '' !== $fail ) {
			$args['switch_error'] = rawurlencode( wp_strip_all_tags( $fail ) );
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Print the screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$found = $this->scan();
		?>
		<div class="wrap flipset-admin fa-dash">
			<hr class="wp-header-end" />
			<div class="fa-hero">
				<div class="fa-hero__top">
					<div class="fa-hero__copy">
						<div class="fa-hero__kicker">
							<span class="fa-mark dashicons dashicons-randomize" aria-hidden="true"></span>
							<h1 class="fa-hero__title"><?php esc_html_e( 'Switch to Flipset', 'flipset' ); ?></h1>
						</div>
						<p class="fa-hero__lede"><?php esc_html_e( 'Turn PDFs added with another plugin into Flipset viewers.', 'flipset' ); ?></p>
					</div>
				</div>
			</div>
			<?php Flipset_Admin::settings_nav( self::SLUG ); ?>
			<div class="fa-card"><div class="fa-card__body">
			<p><?php esc_html_e( 'Finds PDFs added with DearFlip, PDF Embedder, EmbedPress, Real3D Flipbook and PDF.js Viewer, and shows what each would become. Only the pages you tick are changed. The original is kept, so you can undo. The other plugin and its data are not touched.', 'flipset' ); ?></p>
			<p><?php esc_html_e( 'Not searched: widgets, theme files and page builder layouts.', 'flipset' ); ?></p>
			<?php
			$this->render_notices();
			if ( ! current_user_can( 'unfiltered_html' ) ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your account cannot save unfiltered HTML, so converting is turned off to protect your pages. Ask a network administrator.', 'flipset' ) . '</p></div>';
			}
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="flipset_switch" />
				<?php wp_nonce_field( 'flipset_switch' ); ?>
				<?php
				if ( $found ) {
					$this->render_found( $found );
				} else {
					echo '<p><strong>' . esc_html__( 'Nothing to switch: no embeds from those plugins were found.', 'flipset' ) . '</strong></p>';
				}
				$this->render_done();
				?>
			</form>
			</div></div>
		</div>
		<?php
	}

	/**
	 * Result messages after a conversion or an undo.
	 *
	 * @return void
	 */
	private function render_notices() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- messages only, escaped.
		$converted = isset( $_GET['converted'] ) ? absint( $_GET['converted'] ) : 0;
		$restored  = isset( $_GET['restored'] ) ? absint( $_GET['restored'] ) : 0;
		$error     = isset( $_GET['switch_error'] ) ? sanitize_text_field( wp_unslash( $_GET['switch_error'] ) ) : '';
		// phpcs:enable
		if ( $converted ) {
			/* translators: %d: number of pages. */
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( _n( '%d page switched to Flipset. Check it, then you can deactivate the other plugin.', '%d pages switched to Flipset. Check them, then you can deactivate the other plugin.', $converted, 'flipset' ), $converted ) ) . '</p></div>';
		}
		if ( $restored ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'The page is back as it was.', 'flipset' ) . '</p></div>';
		}
		if ( '' !== $error ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( $error ) . '</p></div>';
		}
	}

	/**
	 * The table of pages with something to switch.
	 *
	 * @param array[] $found From scan().
	 * @return void
	 */
	private function render_found( $found ) {
		$sources = self::sources();
		?>
		<p>
				<?php esc_html_e( 'Switching guides:', 'flipset' ); ?>
				<?php foreach ( $this->found_sources( $found ) as $source ) : ?>
					<a href="<?php echo esc_url( self::guide_url( $source ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $sources[ $source ] ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'flipset' ); ?></span></a>&ensp;
				<?php endforeach; ?>
		</p>
		<table class="widefat striped">
			<thead>
				<tr>
					<td class="check-column"><span class="screen-reader-text"><?php esc_html_e( 'Select', 'flipset' ); ?></span></td>
					<th scope="col"><?php esc_html_e( 'Page', 'flipset' ); ?></th>
					<th scope="col"><?php esc_html_e( 'What changes', 'flipset' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $found as $row ) : ?>
					<?php
					$post  = $row['post'];
					$title = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'flipset' );
					$ready = '' === $row['builder'] && array_filter( wp_list_pluck( $row['items'], 'replacement' ) );
					?>
					<tr>
						<th scope="row" class="check-column">
							<?php if ( $ready ) : ?>
								<input type="checkbox" name="posts[]" value="<?php echo esc_attr( (string) $post->ID ); ?>" aria-label="<?php echo esc_attr( $title ); ?>" />
							<?php endif; ?>
						</th>
						<td>
							<strong><a href="<?php echo esc_url( (string) get_edit_post_link( $post->ID ) ); ?>"><?php echo esc_html( $title ); ?></a></strong>
							<?php if ( '' !== $row['builder'] ) : ?>
								<?php /* translators: %s: page builder name. */ ?>
								<p><?php echo esc_html( sprintf( __( 'Built with %s: change this one in the builder.', 'flipset' ), $row['builder'] ) ); ?></p>
							<?php endif; ?>
						</td>
						<td>
							<?php foreach ( $row['items'] as $item ) : ?>
								<p>
									<strong><?php echo esc_html( $sources[ $item['source'] ] ); ?></strong><br />
									<code style="overflow-wrap:anywhere"><?php echo esc_html( $item['original'] ); ?></code><br />
									<?php if ( '' !== $item['replacement'] ) : ?>
										<span aria-hidden="true">&darr;</span> <span class="screen-reader-text"><?php esc_html_e( 'becomes', 'flipset' ); ?></span>
										<code style="overflow-wrap:anywhere"><?php echo esc_html( $item['replacement'] ); ?></code>
									<?php else : ?>
										<em><?php echo esc_html( $item['note'] ); ?></em>
									<?php endif; ?>
								</p>
							<?php endforeach; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( count( $found ) >= self::LIMIT ) : ?>
			<p><?php esc_html_e( 'Only the newest pages are listed. Switch these, then reload to see the rest.', 'flipset' ); ?></p>
		<?php endif; ?>
		<p>
			<button type="submit" class="button button-primary" <?php disabled( ! current_user_can( 'unfiltered_html' ) ); ?>><?php esc_html_e( 'Switch the ticked pages', 'flipset' ); ?></button>
		</p>
		<?php
	}

	/**
	 * The plugins that have at least one embed in the results.
	 *
	 * @param array[] $found From scan().
	 * @return string[] Source keys.
	 */
	private function found_sources( $found ) {
		$keys = array();
		foreach ( $found as $row ) {
			$keys = array_merge( $keys, wp_list_pluck( $row['items'], 'source' ) );
		}
		return array_values( array_unique( $keys ) );
	}

	/**
	 * Pages already switched, each with an Undo button.
	 *
	 * @return void
	 */
	private function render_done() {
		$posts = get_posts(
			array(
				'post_type'      => $this->post_types(),
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => self::LIMIT,
				'meta_key'       => self::BACKUP_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin screen only.
			)
		);
		if ( ! $posts ) {
			return;
		}
		?>
		<h2><?php esc_html_e( 'Already switched', 'flipset' ); ?></h2>
		<ul>
			<?php foreach ( $posts as $post ) : ?>
				<li>
					<a href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>"><?php echo esc_html( '' !== $post->post_title ? $post->post_title : __( '(no title)', 'flipset' ) ); ?></a>
					<button type="submit" class="button-link" name="undo" value="<?php echo esc_attr( (string) $post->ID ); ?>"><?php esc_html_e( 'Undo', 'flipset' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}
}
