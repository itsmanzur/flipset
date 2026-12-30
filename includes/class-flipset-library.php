<?php
/**
 * Flipset_Library
 *
 * Front-end PDF gallery: [flipset_library] shortcode. Grid of Media
 * Library PDFs with stored thumbnails; clicking a card expands the
 * existing Flipset viewer in place.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end PDF library: the [flipset_library] shortcode, shared with the block and page-builder widgets.
 */
class Flipset_Library {

	use Flipset_Att_Flag;

	/**
	 * Post meta on a PDF attachment: '1' keeps it out of every library that lists all PDFs.
	 * Only '1' is ever stored; showing the file again deletes the meta.
	 */
	const META_HIDDEN = '_flipset_library_hidden';

	/**
	 * Most IDs read from an ids or exclude attribute.
	 */
	const MAX_IDS = 200;

	/**
	 * Whether the library assets were already enqueued in this request.
	 *
	 * @var bool
	 */
	private $assets_enqueued = false;

	/**
	 * Per-request counter so pagination query vars stay stable when
	 * nested viewer unique IDs increment inside each grid item.
	 *
	 * @var int
	 */
	private static $instance_n = 0;

	/**
	 * Register the [flipset_library] shortcode.
	 */
	public function init() {
		add_shortcode( 'flipset_library', array( $this, 'render_shortcode' ) );
		add_filter( 'posts_where', array( $this, 'where_parent_is_public' ), 10, 2 );
		add_action( 'wp_ajax_flipset_set_library_hidden', array( $this, 'ajax_set_hidden' ) );
		add_action( 'wp_ajax_flipset_library_preview', array( $this, 'ajax_preview' ) );
	}

	/**
	 * AJAX: the library as the shortcode would print it, for the live preview on the Document Gallery screen.
	 */
	public function ajax_preview() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		$atts = array();
		foreach ( array( 'ids', 'exclude', 'columns', 'per_page', 'orderby', 'order', 'search', 'sort_control', 'layout', 'layout_toggle', 'view', 'theme', 'height', 'category', 'tag', 'filter', 'pagination', 'snippets', 'card', 'description' ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$value = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized on the next line.
				// sanitize_text_field() would strip the %xx of a non-Latin term slug.
				$atts[ $key ] = in_array( $key, array( 'category', 'tag' ), true ) ? implode( ',', Flipset_Terms::parse_slugs( $value ) ) : sanitize_text_field( $value );
			}
		}

		wp_send_json_success( array( 'html' => $this->render_shortcode( $atts ) ) );
	}

	/**
	 * Whether a PDF is hidden from libraries that list every PDF.
	 *
	 * @param int $attachment_id PDF attachment ID.
	 * @return bool
	 */
	public static function is_hidden( $attachment_id ) {
		return '1' === (string) get_post_meta( absint( $attachment_id ), self::META_HIDDEN, true );
	}

	/**
	 * Hide a PDF from libraries that list every PDF, or show it again.
	 *
	 * @param int  $attachment_id PDF attachment ID.
	 * @param bool $hidden        True to hide, false to show.
	 */
	public static function set_hidden( $attachment_id, $hidden ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return;
		}
		if ( $hidden ) {
			update_post_meta( $attachment_id, self::META_HIDDEN, '1' );
		} else {
			delete_post_meta( $attachment_id, self::META_HIDDEN );
		}
	}

	/**
	 * AJAX: hide a PDF from the library or show it again (My PDFs).
	 */
	public function ajax_set_hidden() {
		check_ajax_referer( 'flipset_admin', 'nonce' );

		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		$pdf_id = isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0;
		$pdf    = $pdf_id ? get_post( $pdf_id ) : null;

		if ( ! $pdf || 'attachment' !== $pdf->post_type || 'application/pdf' !== $pdf->post_mime_type ) {
			wp_send_json_error( array( 'message' => __( 'That file is not a PDF attachment.', 'flipset' ) ) );
		}

		if ( ! current_user_can( 'edit_post', $pdf_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'flipset' ) ), 403 );
		}

		$hidden = isset( $_POST['hidden'] ) && '1' === sanitize_key( wp_unslash( $_POST['hidden'] ) );
		self::set_hidden( $pdf_id, $hidden );

		wp_send_json_success( array( 'hidden' => self::is_hidden( $pdf_id ) ) );
	}

	/**
	 * Read a list of attachment IDs from an attribute: "12, 34 56" or an array.
	 *
	 * @param mixed $value Raw attribute value.
	 * @return int[] Unique positive IDs, in the order given, at most MAX_IDS.
	 */
	public static function parse_ids( $value ) {
		if ( is_array( $value ) ) {
			$parts = $value;
		} elseif ( is_scalar( $value ) ) {
			$parts = preg_split( '/[\s,]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY );
		} else {
			$parts = array();
		}

		$ids = array();
		foreach ( (array) $parts as $part ) {
			if ( ! is_scalar( $part ) || ! preg_match( '/^\d+$/', trim( (string) $part ) ) ) {
				continue;
			}
			$id = absint( $part );
			if ( $id && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
			if ( count( $ids ) >= self::MAX_IDS ) {
				break;
			}
		}
		return $ids;
	}

	/**
	 * Which PDFs the library query may return.
	 *
	 * With ids, exactly those PDFs are listed (minus any in exclude), whether or not they are
	 * hidden: naming a file is an explicit choice. Without ids, every PDF is listed except the
	 * ones in exclude, the ones hidden in My PDFs, and the ones attached to a post the visitor
	 * cannot open.
	 *
	 * @param int[]  $ids     IDs from the ids attribute.
	 * @param int[]  $exclude IDs from the exclude attribute.
	 * @param string $context 'gallery' for [flipset_library], 'rest' for the REST library.
	 * @return array WP_Query arguments.
	 */
	private function selection_args( $ids, $exclude, $context = 'gallery' ) {
		/**
		 * Filter PDFs a library leaves out for the current visitor.
		 *
		 * @param int[]  $excluded Attachment IDs, empty by default.
		 * @param string $context  'gallery' or 'rest'.
		 * @param int[]  $ids      PDFs the page named in the ids attribute; empty when it lists all.
		 */
		$excluded = apply_filters( 'flipset/library_excluded_ids', array(), $context, $ids );
		$exclude  = array_values( array_unique( array_merge( $exclude, array_filter( array_map( 'absint', (array) $excluded ) ) ) ) );

		if ( ! empty( $ids ) ) {
			$ids = array_values( array_diff( $ids, $exclude ) );
			// post__in with an empty array lists everything, so ask for a post that cannot exist.
			return array( 'post__in' => empty( $ids ) ? array( 0 ) : $ids );
		}

		$args = array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one NOT EXISTS join on a short meta key.
			'meta_query' => array(
				array(
					'key'     => self::META_HIDDEN,
					'compare' => 'NOT EXISTS',
				),
			),
		);
		if ( 'gallery' === $context && ! current_user_can( 'read_private_posts' ) ) {
			$host                        = (int) get_the_ID();
			$args['flipset_open_parent'] = $host ? $host : -1; // The page itself may be the parent.
		}
		if ( ! empty( $exclude ) ) {
			$args['post__not_in'] = $exclude; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- a short list the site owner typed.
		}
		return $args;
	}

	/**
	 * Query arguments that limit the list to categories and tags. A PDF must be in one of the
	 * categories and carry one of the tags; the visitor's chosen category narrows that further.
	 * A slug that does not exist matches nothing.
	 *
	 * @param string[] $categories Category slugs from the shortcode.
	 * @param string[] $tags       Tag slugs from the shortcode.
	 * @param string   $chosen     Category slug picked in the filter, or ''.
	 * @return array WP_Query arguments.
	 */
	private function term_args( $categories, $tags, $chosen = '' ) {
		$clauses = array();
		foreach ( array(
			array( Flipset_Terms::CATEGORY, $categories ),
			array( Flipset_Terms::TAG, $tags ),
			array( Flipset_Terms::CATEGORY, '' === $chosen ? array() : array( $chosen ) ),
		) as $pair ) {
			if ( ! empty( $pair[1] ) ) {
				$clauses[] = array(
					'taxonomy' => $pair[0],
					'field'    => 'slug',
					'terms'    => $pair[1],
				);
			}
		}
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- only when the page asks for categories or tags.
		return $clauses ? array( 'tax_query' => $clauses ) : array();
	}

	/**
	 * Categories the filter offers: those carried by at least one PDF this library lists, so no
	 * button leads to an empty page. With a category attribute, only those and their children.
	 *
	 * @param array    $selection  Query arguments from selection_args().
	 * @param string[] $categories Category slugs from the shortcode.
	 * @param string[] $tags       Tag slugs from the shortcode.
	 * @return WP_Term[]
	 */
	private function filter_terms( $selection, $categories, $tags ) {
		// Listing every PDF is slow on a big site, so keep the answer until a post or term changes.
		$key    = 'terms_' . md5( (string) wp_json_encode( array( $selection, $categories, $tags, wp_cache_get_last_changed( 'posts' ), wp_cache_get_last_changed( 'terms' ) ) ) );
		$cached = wp_cache_get( $key, 'flipset_library' );
		if ( is_array( $cached ) ) {
			return array_values( array_filter( array_map( 'get_term', $cached ), array( $this, 'is_term' ) ) );
		}
		$terms = $this->find_filter_terms( $selection, $categories, $tags );
		wp_cache_set( $key, wp_list_pluck( $terms, 'term_id' ), 'flipset_library', HOUR_IN_SECONDS );
		return $terms;
	}

	/**
	 * Whether get_term() found one.
	 *
	 * @param mixed $term Term, error or null.
	 * @return bool
	 */
	private function is_term( $term ) {
		return $term instanceof WP_Term;
	}

	/**
	 * The uncached part of filter_terms().
	 *
	 * @param array    $selection  Query arguments from selection_args().
	 * @param string[] $categories Category slugs from the shortcode.
	 * @param string[] $tags       Tag slugs from the shortcode.
	 * @return WP_Term[]
	 */
	private function find_filter_terms( $selection, $categories, $tags ) {
		$pdfs = new WP_Query(
			array_merge(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'inherit',
					'post_mime_type' => 'application/pdf',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				),
				$selection,
				$this->term_args( $categories, $tags )
			)
		);
		if ( empty( $pdfs->posts ) ) {
			return array();
		}

		$args = array( 'orderby' => 'name' );
		if ( ! empty( $categories ) ) {
			$allowed = array();
			foreach ( $categories as $slug ) {
				$term = get_term_by( 'slug', $slug, Flipset_Terms::CATEGORY );
				if ( $term ) {
					$allowed[] = $term->term_id;
					$allowed   = array_merge( $allowed, (array) get_term_children( $term->term_id, Flipset_Terms::CATEGORY ) );
				}
			}
			$args['include'] = $allowed ? $allowed : array( 0 );
		}

		$terms = wp_get_object_terms( $pdfs->posts, Flipset_Terms::CATEGORY, $args );
		return is_wp_error( $terms ) ? array() : $terms;
	}

	/**
	 * The category filter: plain links, so it also works without JavaScript.
	 *
	 * @param WP_Term[] $terms      Categories to offer.
	 * @param string    $chosen     Selected slug, or '' for all.
	 * @param string    $filter_var Query var holding the category.
	 * @param string    $query_var  Query var holding the page number.
	 * @return string HTML, or an empty string when there is nothing to filter by.
	 */
	private function render_filters( $terms, $chosen, $filter_var, $query_var ) {
		if ( empty( $terms ) ) {
			return '';
		}

		// A new filter starts on page 1.
		$base  = remove_query_arg( array( $filter_var, $query_var ) );
		$items = array( '' => __( 'All', 'flipset' ) );
		foreach ( $terms as $term ) {
			$items[ $term->slug ] = $term->name;
		}

		$html = '<nav class="flipset-library-filters" aria-label="' . esc_attr__( 'Filter by category', 'flipset' ) . '"><ul>';
		foreach ( $items as $slug => $name ) {
			$slug  = (string) $slug;
			$url   = '' === $slug ? $base : add_query_arg( $filter_var, $slug, $base );
			$html .= '<li><a class="flipset-library-chip" href="' . esc_url( $url ) . '"' . ( $slug === $chosen ? ' aria-current="true"' : '' ) . '>' . esc_html( $name ) . '</a></li>';
		}
		return $html . '</ul></nav>';
	}

	/**
	 * [flipset_library columns="3" per_page="12" orderby="date" order="DESC" search="true"
	 * sort_control="false" layout="grid" layout_toggle="false" ids="" exclude="" category="" tag=""
	 * filter="false" pagination="numbers" snippets="true" card="boxed" description="false" view="" theme="" height=""]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'columns'       => '3',
				'per_page'      => '12',
				'orderby'       => 'date',
				'order'         => 'DESC',
				'search'        => 'true',
				'sort_control'  => 'false',
				'layout'        => 'grid',
				'layout_toggle' => 'false',
				'ids'           => '',
				'exclude'       => '',
				'category'      => '',
				'tag'           => '',
				'filter'        => 'false',
				'pagination'    => 'numbers',
				'snippets'      => 'true',
				'card'          => 'boxed',
				'description'   => 'false',
				'view'          => '',
				'theme'         => '',
				'height'        => '',
			),
			$atts,
			'flipset_library'
		);

		$columns   = $this->clamp_int( $atts['columns'], 1, 6, 3 );
		$per_page  = $this->clamp_int( $atts['per_page'], 1, 48, 12 );
		$orderby   = $this->sanitize_orderby( $atts['orderby'] );
		$order     = ( 'ASC' === strtoupper( $atts['order'] ) ) ? 'ASC' : 'DESC';
		$search_on = $this->att_flag( $atts['search'] ?? 'true', true );
		$sort_on   = $this->att_flag( $atts['sort_control'] ?? 'false', false );
		$layout    = $this->sanitize_layout( $atts['layout'] ?? 'grid' );
		$toggle_on = $this->att_flag( $atts['layout_toggle'] ?? 'false', false );
		$open_atts = $this->open_atts( $atts );
		$load_more = is_scalar( $atts['pagination'] ) && 'load_more' === strtolower( trim( (string) $atts['pagination'] ) );

		$uid         = ++self::$instance_n;
		$instance_id = 'flipset-library-' . $uid;
		$query_var   = 'flipset_page_' . $uid;
		$search_var  = 'flipset_q_' . $uid;
		$sort_var    = 'flipset_sort_' . $uid;
		$filter_var  = 'flipset_cat_' . $uid;
		$wrap_class  = 'flipset-library' . ( 'list' === $layout ? ' is-layout-list' : '' );
		$card_style  = is_scalar( $atts['card'] ) ? strtolower( trim( (string) $atts['card'] ) ) : '';
		if ( in_array( $card_style, array( 'minimal', 'overlay' ), true ) ) {
			$wrap_class .= ' is-card-' . $card_style;
		}
		$described = $this->att_flag( $atts['description'] ?? 'false', false );
		$cover_sizes = $this->cover_sizes( $columns, $layout, $toggle_on );
		$paged       = 1;
		if ( isset( $_GET[ $query_var ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public pagination query var.
			$paged = max( 1, absint( wp_unslash( $_GET[ $query_var ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public pagination query var.
		}
		$search = '';
		if ( $search_on && isset( $_GET[ $search_var ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public search query var.
			$search = sanitize_text_field( wp_unslash( $_GET[ $search_var ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public search query var.
		}

		// The sort menu only does anything when the page asked for it; otherwise the query var is ignored.
		$sort     = null;
		$sort_key = '';
		if ( $sort_on ) {
			$requested = '';
			if ( isset( $_GET[ $sort_var ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public sort query var.
				$requested = sanitize_key( wp_unslash( $_GET[ $sort_var ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public sort query var.
			}
			list( $orderby, $order, $sort_key ) = $this->resolve_sort( $orderby, $order, $requested );
			$sort                               = array(
				'var'      => $sort_var,
				'selected' => $sort_key,
				'options'  => $this->sort_options( $sort_key ),
			);
		}

		$categories = Flipset_Terms::parse_slugs( $atts['category'] );
		$tags       = Flipset_Terms::parse_slugs( $atts['tag'] );
		$selection  = $this->selection_args( self::parse_ids( $atts['ids'] ), self::parse_ids( $atts['exclude'] ) );

		// Visitor's category filter. Only a category the filter actually offers is applied.
		$filter_terms = $this->att_flag( $atts['filter'] ?? 'false', false ) ? $this->filter_terms( $selection, $categories, $tags ) : array();
		$chosen       = '';
		if ( ! empty( $filter_terms ) && isset( $_GET[ $filter_var ] ) && is_scalar( $_GET[ $filter_var ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public filter query var.
			$requested = sanitize_title( wp_unslash( (string) $_GET[ $filter_var ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_title() sanitizes.
			foreach ( $filter_terms as $term ) {
				if ( $term->slug === $requested ) {
					$chosen = $term->slug;
				}
			}
		}

		// Words to show in context under each result, when the visitor searched.
		$terms    = $this->search_terms( $search );
		$snippets = $this->att_flag( $atts['snippets'] ?? 'true', true );

		$query = new WP_Query(
			array_merge(
				array(
					'post_type'              => 'attachment',
					'post_status'            => 'inherit',
					'post_mime_type'         => 'application/pdf',
					'posts_per_page'         => $per_page,
					'paged'                  => $paged,
					'orderby'                => $orderby,
					'order'                  => $order,
					's'                      => $search,
					'no_found_rows'          => false,
					'flipset_content_search' => ( '' !== $search ),
				),
				$selection,
				$this->term_args( $categories, $tags, $chosen )
			)
		);

		// Anything that changes the list without a reload has to be able to say what changed.
		$pages = (int) $query->max_num_pages;
		$head  = ( $search_on || $sort_on || $filter_terms || $pages > 1 )
			? $this->render_status( (int) $query->found_posts, $sort_key, $load_more ? 0 : $pages, $paged )
			: '';
		$head .= $this->render_controls( $search_on, $search, $search_var, $query_var, $sort, $toggle_on, $layout );
		$head .= $this->render_filters( $filter_terms, $chosen, $filter_var, $query_var );
		if ( $query->have_posts() && ( '' !== $search || '' !== $chosen ) ) {
			/* translators: %s: number of documents. */
			$count = sprintf( _n( '%s document found.', '%s documents found.', (int) $query->found_posts, 'flipset' ), number_format_i18n( (int) $query->found_posts ) );
			$head .= '<p class="flipset-library-count">' . esc_html( $count ) . '</p>';
		}

		if ( ! $query->have_posts() ) {
			wp_enqueue_style(
				'flipset-library',
				Flipset::asset_url( 'assets/css/flipset-library.css' ),
				array(),
				FLIPSET_VERSION
			);
			if ( ( $sort_on && '' !== $search ) || $filter_terms ) {
				// A shared "no results" link: keep the sort menu and the filter working in place.
				$this->enqueue_assets();
			}
			wp_reset_postdata();
			// Same id/data attributes as the populated wrapper, so the in-place search and
			// pagination (which look the container up by id) also work when the result is empty.
			$html  = '<div id="' . esc_attr( $instance_id ) . '" class="' . esc_attr( $wrap_class ) . '" data-columns="' . esc_attr( (string) $columns ) . '">';
			$html .= $head;
			$html .= $this->render_empty( $search );
			$html .= '</div>';
			return wp_kses( $html, Flipset_Viewer::allowed_html() );
		}

		$this->enqueue_assets();
		$compact = Flipset_Compact::allowed() ? new Flipset_Compact() : null;

		ob_start();
		?>
		<div id="<?php echo esc_attr( $instance_id ); ?>" class="<?php echo esc_attr( $wrap_class ); ?>" data-columns="<?php echo esc_attr( (string) $columns ); ?>">
			<?php echo wp_kses( $head, Flipset_Viewer::allowed_html() ); ?>
			<ul class="flipset-library-grid" role="list" style="--flipset-cols: <?php echo esc_attr( (string) $columns ); ?>;">
				<?php foreach ( $query->posts as $attachment ) : ?>
					<?php echo wp_kses( $this->render_item( $attachment, $open_atts, $terms, $described, $cover_sizes, $compact, $snippets ), Flipset_Viewer::allowed_html() ); ?>
				<?php endforeach; ?>
			</ul>
				<?php
				$pager = $load_more
					? $this->render_load_more( $query, $paged, $query_var, $search_var, $search )
					: $this->render_pagination( $query, $paged, $query_var, $search_var, $search );
				echo wp_kses( $pager, Flipset_Viewer::allowed_html() );
				?>
		</div>
		<?php
		wp_reset_postdata();
		$html = trim( wp_kses( (string) ob_get_clean(), Flipset_Viewer::allowed_html() ) );
		if ( $compact ) {
			// Inside the wrapper, so that searching and paging in place replace it too.
			$html = substr( $html, 0, -strlen( '</div>' ) ) . $compact->data_element() . '</div>';
		}
		return $html;
	}

	/**
	 * Markup for one library card and its hidden in-place viewer.
	 *
	 * @param WP_Post              $attachment PDF attachment.
	 * @param array                $open_atts  How the viewer opens: any of view, theme and height (see open_atts()).
	 * @param array                $terms      Searched words, or an empty array.
	 * @param bool                 $described  Whether to show the PDF's own description.
	 * @param string               $cover_sizes The cover's sizes attribute, from cover_sizes().
	 * @param Flipset_Compact|null $compact Collects the viewer instead of printing it, see Flipset_Compact.
	 * @param bool                 $snippets   Whether to show the searched words in context.
	 * @return string HTML, or an empty string when the file has no URL.
	 */
	private function render_item( $attachment, $open_atts = array(), $terms = array(), $described = false, $cover_sizes = '', $compact = null, $snippets = true ) {
		$id  = (int) $attachment->ID;
		$url = wp_get_attachment_url( $id );
		if ( ! $url ) {
			return '';
		}

		$title = get_the_title( $attachment );
		if ( '' === $title ) {
			$title = wp_basename( $url );
		}

		$embed_id = 'flipset-library-embed-' . wp_unique_id();
		$thumb_id = Flipset_Thumbnails::get_thumbnail_id( $id );
		$image    = '';
		if ( $thumb_id ) {
			$image = wp_get_attachment_image(
				$thumb_id,
				'medium',
				false,
				array(
					'class'    => 'flipset-library-image',
					'loading'  => 'lazy',
					'decoding' => 'async',
					// Decorative: the title is printed right next to it inside the same button.
					'alt'      => '',
					// How wide the cover is drawn, so the browser picks a sharp enough copy.
					'sizes'    => $cover_sizes,
				)
			);
		}
		if ( ! $image ) {
			$image = '<span class="flipset-library-placeholder" aria-hidden="true">' . $this->placeholder_icon() . '</span>';
		}

		$meta    = $this->item_meta( $id );
		$snippet = $this->search_snippet( $id, $terms );
		// The longest words marked in the snippet are what the opened document goes to. No snippet,
		// for example because an add-on holds it back, means no jump either.
		$find = '';
		if ( preg_match_all( '#<mark>(.*?)</mark>#s', $snippet, $marked ) ) {
			foreach ( $marked[1] as $words ) {
				if ( strlen( $words ) > strlen( $find ) ) {
					$find = $words;
				}
			}
			$find = html_entity_decode( $find, ENT_QUOTES, 'UTF-8' );
		}
		if ( ! $snippets ) {
			$snippet = '';
		}
		// A search result shows where the words were found instead of the general description.
		$description = ( $described && '' === $snippet ) ? $this->item_description( $attachment ) : '';

		$viewer = Flipset::instance()->viewer->render_deferred(
			array_merge(
				array(
					'file'   => $url,
					'width'  => '100%',
					'hash'   => 'false',
					// The card already is the poster; the viewer opens as soon as it is clicked.
					'poster' => 'false',
				),
				$open_atts
			)
		);

		// Until the card is opened, a compact gallery holds only the link for browsers without scripts.
		if ( $compact ) {
			$compact->add( $embed_id, $viewer );
			$viewer = preg_match( '#<div class="flipset-noscript">.*?</div>#s', $viewer, $link ) ? $link[0] : '';
		}

		ob_start();
		?>
		<li class="flipset-library-item">
			<button type="button" class="flipset-library-card" aria-expanded="false" aria-controls="<?php echo esc_attr( $embed_id ); ?>"<?php echo '' !== $find ? ' data-find="' . esc_attr( $find ) . '"' : ''; ?>>
				<span class="flipset-library-thumb"><?php echo wp_kses( $image, Flipset_Viewer::allowed_html() ); ?></span>
				<span class="flipset-library-body">
					<span class="flipset-library-title"><?php echo esc_html( $title ); ?></span>
					<?php if ( '' !== $meta ) : ?>
						<span class="flipset-library-meta"><?php echo esc_html( $meta ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $description ) : ?>
						<span class="flipset-library-description"><?php echo esc_html( $description ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $snippet ) : ?>
						<span class="flipset-library-snippet"><?php echo wp_kses( $snippet, array( 'mark' => array() ) ); ?></span>
					<?php endif; ?>
				</span>
			</button>
			<div id="<?php echo esc_attr( $embed_id ); ?>" class="flipset-library-embed" hidden>
				<?php echo wp_kses( $viewer, Flipset_Viewer::allowed_html() ); ?>
			</div>
		</li>
		<?php
		return ob_get_clean();
	}

	/**
	 * Size of the PDF file in bytes, or 0 when it cannot be told.
	 *
	 * @param int $id PDF attachment ID.
	 * @return int
	 */
	private function file_size( $id ) {
		$bytes = 0;
		$data  = wp_get_attachment_metadata( $id );
		if ( is_array( $data ) && ! empty( $data['filesize'] ) ) {
			$bytes = absint( $data['filesize'] );
		}
		if ( ! $bytes ) {
			$path = get_attached_file( $id );
			if ( $path && file_exists( $path ) ) {
				$bytes = absint( filesize( $path ) );
			}
		}
		return $bytes;
	}

	/**
	 * One page of PDFs for the REST endpoint: only what an anonymous visitor may see.
	 * PDFs hidden in My PDFs, or attached to a private, unpublished or password-protected
	 * post, are left out.
	 *
	 * @param array $args page, per_page, search, category (slugs), tag (slugs), orderby, order.
	 * @return array { items: array, total: int, pages: int }
	 */
	public function public_page( $args ) {
		$query = new WP_Query(
			array_merge(
				array(
					'post_type'              => 'attachment',
					'post_status'            => 'inherit',
					'post_mime_type'         => 'application/pdf',
					'posts_per_page'         => $args['per_page'],
					'paged'                  => $args['page'],
					'orderby'                => $args['orderby'],
					'order'                  => $args['order'],
					's'                      => $args['search'],
					'no_found_rows'          => false,
					'flipset_content_search' => ( '' !== $args['search'] ),
					'flipset_public_only'    => true,
				),
				$this->selection_args( array(), array(), 'rest' ),
				$this->term_args( $args['category'], $args['tag'] )
			)
		);

		$items = array();
		foreach ( $query->posts as $attachment ) {
			$item = $this->public_item( $attachment );
			if ( $item ) {
				$items[] = $item;
			}
		}

		return array(
			'items' => $items,
			'total' => (int) $query->found_posts,
			'pages' => (int) $query->max_num_pages,
		);
	}

	/**
	 * Keep only PDFs that are unattached or attached to a public post without a password
	 * (or to the page a gallery stands on). Runs for library queries only.
	 *
	 * @param string   $where SQL WHERE clause.
	 * @param WP_Query $query Query.
	 * @return string
	 */
	public function where_parent_is_public( $where, $query ) {
		global $wpdb;
		$host = (int) $query->get( 'flipset_open_parent' );
		if ( ! $host && ! $query->get( 'flipset_public_only' ) ) {
			return $where;
		}
		$statuses = array_values( get_post_stati( array( 'public' => true ) ) );
		$marks    = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- table names and a list of placeholders only.
		return $where . $wpdb->prepare( " AND ( {$wpdb->posts}.post_parent IN ( 0, %d ) OR EXISTS ( SELECT 1 FROM {$wpdb->posts} AS flipset_parent WHERE flipset_parent.ID = {$wpdb->posts}.post_parent AND flipset_parent.post_password = '' AND flipset_parent.post_status IN ( $marks ) ) )", array_merge( array( $host ), $statuses ) );
	}

	/**
	 * One PDF as the REST endpoint describes it.
	 *
	 * @param WP_Post $attachment PDF attachment.
	 * @return array|null Null when the file has no address.
	 */
	private function public_item( $attachment ) {
		$id  = (int) $attachment->ID;
		$url = wp_get_attachment_url( $id );
		if ( ! $url ) {
			return null;
		}
		$plain = function ( $text ) {
			return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
		};

		$item = array(
			'id'          => $id,
			'title'       => $plain( get_the_title( $attachment ) ),
			'url'         => $url,
			'thumbnail'   => Flipset_Thumbnails::get_thumbnail_url( $id, 'medium' ),
			'pages'       => absint( get_post_meta( $id, Flipset_SEO::META_PAGES, true ) ),
			'size'        => $this->file_size( $id ),
			'description' => $plain( $this->item_description( $attachment ) ),
			'date'        => get_post_time( DATE_ATOM, true, $attachment ),
			'modified'    => get_post_modified_time( DATE_ATOM, true, $attachment ),
		);
		foreach ( array(
			'categories' => Flipset_Terms::CATEGORY,
			'tags'       => Flipset_Terms::TAG,
		) as $field => $taxonomy ) {
			$terms          = get_the_terms( $id, $taxonomy );
			$item[ $field ] = array();
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$item[ $field ][] = array(
					'slug' => $term->slug,
					'name' => $plain( $term->name ),
				);
			}
		}

		/**
		 * Filter: flipset/rest_library_item
		 *
		 * One PDF in the REST response. Whatever is added here is public.
		 *
		 * @param array $item Item.
		 * @param int   $id   PDF attachment ID.
		 */
		return (array) apply_filters( 'flipset/rest_library_item', $item, $id );
	}

	/**
	 * The cover's sizes attribute. WordPress's own default assumes the 212px "medium" copy,
	 * which looks soft on a wider card.
	 *
	 * @param int    $columns   Grid columns.
	 * @param string $layout    Starting layout, grid or list.
	 * @param bool   $toggle_on Whether the visitor can switch layouts.
	 * @return string
	 */
	private function cover_sizes( $columns, $layout, $toggle_on ) {
		if ( 'list' === $layout && ! $toggle_on ) {
			return '72px';
		}
		$columns = max( 1, (int) $columns );
		$phone   = 1 === $columns ? 100 : 50;
		return sprintf( '(max-width: 480px) 100vw, (max-width: 768px) %1$dvw, %2$dpx', $phone, (int) ceil( 1000 / $columns ) );
	}

	/**
	 * The PDF's description from the Media Library, or its caption, as one short plain line.
	 *
	 * @param WP_Post $attachment PDF attachment.
	 * @return string
	 */
	private function item_description( $attachment ) {
		foreach ( array( $attachment->post_content, $attachment->post_excerpt ) as $text ) {
			$text = trim( wp_strip_all_tags( strip_shortcodes( (string) $text ) ) );
			if ( '' !== $text ) {
				return wp_trim_words( $text, 20, '…' );
			}
		}
		return '';
	}

	/**
	 * The words of a search, longest first so that a longer match wins when they overlap.
	 * Excluded words (-word) are left out.
	 *
	 * @param string $search Search text.
	 * @return string[]
	 */
	private function search_terms( $search ) {
		$words = preg_split( '/[\s"+,]+/u', $search, -1, PREG_SPLIT_NO_EMPTY );
		if ( ! $words ) {
			return array();
		}
		$words = array_filter(
			$words,
			function ( $word ) {
				return '-' !== $word[0] && strlen( $word ) <= 100;
			}
		);
		$words = array_slice( array_unique( $words ), 0, 10 );
		if ( count( $words ) > 1 ) {
			$words[] = trim( $search, " \t\n\r\"" );
		}
		usort(
			$words,
			function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		return $words;
	}

	/**
	 * A short piece of the PDF's text around the first searched word, with the words marked.
	 * Empty when the words are only in the title, or the PDF's text was never read.
	 *
	 * @param int      $id    PDF attachment ID.
	 * @param string[] $terms Words from search_terms().
	 * @return string Escaped HTML containing only <mark> tags.
	 */
	private function search_snippet( $id, $terms ) {
		if ( empty( $terms ) ) {
			return '';
		}
		$text = Flipset_SEO::get_extracted_text( $id );
		if ( '' === $text ) {
			return '';
		}

		$pattern = '/(' . implode(
			'|',
			array_map(
				function ( $term ) {
					return preg_quote( $term, '/' );
				},
				$terms
			)
		) . ')/iu';
		// The searched words side by side are a better place to show than the first of them alone.
		$phrase = '/' . preg_quote( $terms[0], '/' ) . '/iu';
		if ( ! preg_match( $phrase, $text, $found, PREG_OFFSET_CAPTURE ) && ! preg_match( $pattern, $text, $found, PREG_OFFSET_CAPTURE ) ) {
			return '';
		}
		$word  = $found[0][0];
		$start = (int) $found[0][1];

		// Byte offsets: take generous slices, drop any half character, then count characters.
		$from   = max( 0, $start - 400 );
		$before = (string) preg_replace( '/^[\x80-\xBF]+/', '', substr( $text, $from, $start - $from ) );
		$rest   = substr( $text, $start + strlen( $word ), 600 );
		$rest   = (string) preg_replace( '/[\xC0-\xFF][\x80-\xBF]*$/', '', $rest );
		$before = (string) preg_replace( '/\s+/u', ' ', $before );
		$rest   = (string) preg_replace( '/\s+/u', ' ', $rest );

		$lead = $before;
		if ( preg_match( '/.{60}$/u', $before, $cut ) && strlen( $cut[0] ) < strlen( $before ) ) {
			$lead = '… ' . preg_replace( '/^\S*\s/u', '', $cut[0] );
		}
		$tail = $rest;
		if ( preg_match( '/^.{90}/u', $rest, $cut ) && strlen( $cut[0] ) < strlen( $rest ) ) {
			$tail = preg_replace( '/\s\S*$/u', '', $cut[0] ) . ' …';
		}

		$parts = preg_split( $pattern, trim( $lead . $word . $tail ), -1, PREG_SPLIT_DELIM_CAPTURE );
		$html  = '';
		foreach ( (array) $parts as $index => $part ) {
			// Odd parts are the captured search words.
			$html .= ( $index % 2 ) ? '<mark>' . esc_html( $part ) . '</mark>' : esc_html( $part );
		}

		/**
		 * Filter: flipset/library_snippet
		 *
		 * The text shown under a gallery search result. Return an empty string to show none.
		 * Only <mark> tags are kept.
		 *
		 * @param string $html  Escaped snippet with the searched words in <mark>.
		 * @param int    $id    PDF attachment ID.
		 * @param array  $terms Searched words.
		 */
		return (string) apply_filters( 'flipset/library_snippet', $html, $id, $terms );
	}

	/**
	 * Muted one-line description under the title: "PDF · 12 pages · 1.2 MB". The size
	 * comes from the attachment metadata WordPress already stores; the file is only
	 * stat-ed when that is missing. The page count is shown only when it was stored
	 * for the PDF (see Flipset_SEO::META_PAGES); it is never worked out here.
	 *
	 * @param int $id PDF attachment ID.
	 * @return string
	 */
	private function item_meta( $id ) {
		$parts = array( __( 'PDF', 'flipset' ) );

		$pages = $this->page_count_label( absint( get_post_meta( $id, Flipset_SEO::META_PAGES, true ) ) );
		if ( '' !== $pages ) {
			$parts[] = $pages;
		}

		$bytes = $this->file_size( $id );
		if ( $bytes ) {
			$parts[] = size_format( $bytes, 1 );
		}

		return implode( ' · ', $parts );
	}

	/**
	 * Controls row: the search/sort form, plus the grid/list switch when it is turned on.
	 * Without the switch this is just the form, so the markup of a library that uses
	 * none of the extra controls is the same as before they existed.
	 *
	 * @param bool       $search_on  Whether the search box is turned on.
	 * @param string     $search     Current search term.
	 * @param string     $search_var Query var holding the search term.
	 * @param string     $query_var  Query var holding the page number.
	 * @param array|null $sort       Sort menu data (var, selected, options), or null when it is off.
	 * @param bool       $toggle_on  Whether the grid/list switch is turned on.
	 * @param string     $layout     Current layout, grid or list.
	 * @return string HTML.
	 */
	private function render_controls( $search_on, $search, $search_var, $query_var, $sort, $toggle_on, $layout ) {
		$form = $this->render_search_form( $search_on, $search, $search_var, $query_var, $sort );
		if ( ! $toggle_on ) {
			return $form;
		}
		return '<div class="flipset-library-controls">' . $form . $this->render_layout_toggle( $layout ) . '</div>';
	}

	/**
	 * Search form (and sort menu) that keeps the other query args as hidden fields.
	 *
	 * @param bool       $enabled    Whether the search box is turned on.
	 * @param string     $search     Current search term.
	 * @param string     $search_var Query var holding the search term.
	 * @param string     $query_var  Query var holding the page number.
	 * @param array|null $sort       Sort menu data (var, selected, options), or null when it is off.
	 * @return string HTML, or an empty string when both search and sort are off.
	 */
	private function render_search_form( $enabled, $search, $search_var, $query_var, $sort = null ) {
		if ( ! $enabled && null === $sort ) {
			return '';
		}

		// Existing query args are carried over as hidden fields. Read each one
		// through sanitize_key() / sanitize_text_field() into $args first and print
		// only from that sanitised copy.
		$args = array();
		if ( isset( $_GET ) && is_array( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preserve public query args.
			foreach ( array_keys( $_GET ) as $raw_key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preserve public query args.
				$key = sanitize_key( (string) $raw_key );
				if ( '' === $key || $key === $search_var || $key === $query_var || ( null !== $sort && $key === $sort['var'] ) ) {
					continue;
				}
				if ( ! isset( $_GET[ $raw_key ] ) || ! is_scalar( $_GET[ $raw_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preserve public query args.
					continue;
				}
				$args[ $key ] = sanitize_text_field( wp_unslash( (string) $_GET[ $raw_key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preserve public query args.
			}
		}

		$classes = $enabled ? 'flipset-library-search' : 'flipset-library-sort';
		if ( $enabled && null !== $sort ) {
			$classes .= ' has-sort';
		}

		ob_start();
		?>
		<form class="<?php echo esc_attr( $classes ); ?>" method="get"<?php echo $enabled ? ' role="search"' : ''; ?>>
			<?php foreach ( $args as $arg_key => $arg_value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $arg_key ); ?>" value="<?php echo esc_attr( $arg_value ); ?>" />
			<?php endforeach; ?>
			<?php if ( $enabled ) : ?>
				<label class="screen-reader-text" for="<?php echo esc_attr( $search_var ); ?>"><?php esc_html_e( 'Search documents', 'flipset' ); ?></label>
				<input
					type="search"
					id="<?php echo esc_attr( $search_var ); ?>"
					name="<?php echo esc_attr( $search_var ); ?>"
					value="<?php echo esc_attr( $search ); ?>"
					placeholder="<?php esc_attr_e( 'Search documents…', 'flipset' ); ?>"
				/>
				<button type="submit" class="flipset-library-search-submit"><?php esc_html_e( 'Search', 'flipset' ); ?></button>
			<?php endif; ?>
			<?php if ( null !== $sort ) : ?>
				<span class="flipset-library-sort-field">
					<label class="screen-reader-text" for="<?php echo esc_attr( $sort['var'] ); ?>"><?php esc_html_e( 'Sort documents', 'flipset' ); ?></label>
					<select id="<?php echo esc_attr( $sort['var'] ); ?>" name="<?php echo esc_attr( $sort['var'] ); ?>" class="flipset-library-sort-select">
						<?php foreach ( $sort['options'] as $value => $label ) : ?>
							<option value="<?php echo esc_attr( (string) $value ); ?>"<?php echo ( (string) $value === (string) $sort['selected'] ) ? ' selected="selected"' : ''; ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</span>
			<?php endif; ?>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * The grid/list switch: two real buttons, state in aria-pressed. The choice is kept in the
	 * visitor's browser by flipset-library.js; nothing is stored on the server.
	 *
	 * @param string $layout Layout the page starts with, grid or list.
	 * @return string HTML.
	 */
	private function render_layout_toggle( $layout ) {
		$buttons = array(
			'grid' => array(
				'label' => __( 'Grid view', 'flipset' ),
				'icon'  => '<rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" />',
			),
			'list' => array(
				'label' => __( 'List view', 'flipset' ),
				'icon'  => '<line x1="9" y1="6" x2="21" y2="6" /><line x1="9" y1="12" x2="21" y2="12" /><line x1="9" y1="18" x2="21" y2="18" /><line x1="3" y1="6" x2="4" y2="6" /><line x1="3" y1="12" x2="4" y2="12" /><line x1="3" y1="18" x2="4" y2="18" />',
			),
		);

		$html = '<div class="flipset-library-layout" role="group" aria-label="' . esc_attr__( 'Layout', 'flipset' ) . '">';
		foreach ( $buttons as $key => $button ) {
			$html .= '<button type="button" class="flipset-library-layout-btn" data-layout="' . esc_attr( $key ) . '" aria-pressed="' . ( $key === $layout ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $button['label'] ) . '" title="' . esc_attr( $button['label'] ) . '">'
				. '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $button['icon'] . '</svg>'
				. '</button>';
		}
		$html .= '</div>';

		return $html;
	}

	/**
	 * Screen-reader message for the live region that flipset-library.js updates after an in-place
	 * sort, search or page change. The message sits in data-status so nothing is read on page load.
	 *
	 * @param int    $found    Number of documents matching the query.
	 * @param string $sort_key Selected sort key, or an empty string for the default order.
	 * @param int    $pages    Number of pages, or 0 when pages are not numbered.
	 * @param int    $paged    Current page number.
	 * @return string HTML.
	 */
	private function render_status( $found, $sort_key, $pages = 0, $paged = 1 ) {
		/* translators: %s: number of documents. */
		$message = sprintf( _n( '%s document found.', '%s documents found.', $found, 'flipset' ), number_format_i18n( $found ) );

		$choices = $this->sort_choices();
		if ( isset( $choices[ $sort_key ] ) ) {
			/* translators: %s: name of the selected sort order, for example "Newest". */
			$message .= ' ' . sprintf( __( 'Sorted by %s.', 'flipset' ), $choices[ $sort_key ]['label'] );
		}

		if ( $pages > 1 ) {
			/* translators: 1: current page number, 2: number of pages. */
			$message .= ' ' . sprintf( __( 'Page %1$s of %2$s.', 'flipset' ), number_format_i18n( $paged ), number_format_i18n( $pages ) );
		}

		return '<p class="flipset-library-status screen-reader-text" role="status" aria-live="polite" data-status="' . esc_attr( $message ) . '"></p>';
	}

	/**
	 * Pagination links for the library.
	 *
	 * @param WP_Query $query      The library query.
	 * @param int      $paged      Current page number.
	 * @param string   $query_var  Query var holding the page number.
	 * @param string   $search_var Query var holding the search term.
	 * @param string   $search     Current search term.
	 * @return string HTML, or an empty string when there is a single page.
	 */
	private function render_pagination( $query, $paged, $query_var, $search_var = '', $search = '' ) {
		if ( (int) $query->max_num_pages < 2 ) {
			return '';
		}

		$add_args = array();
		if ( '' !== $search_var && '' !== $search ) {
			$add_args[ $search_var ] = $search;
		}

		$links = paginate_links(
			array(
				'base'      => add_query_arg( $query_var, '%#%' ),
				'format'    => '',
				'total'     => (int) $query->max_num_pages,
				'current'   => $paged,
				'type'      => 'list',
				'add_args'  => $add_args,
				'prev_text' => __( 'Previous', 'flipset' ),
				'next_text' => __( 'Next', 'flipset' ),
			)
		);

		if ( ! $links ) {
			return '';
		}

		return '<nav class="flipset-library-pager" aria-label="' . esc_attr__( 'Document library pages', 'flipset' ) . '">' . wp_kses_post( $links ) . '</nav>';
	}

	/**
	 * The "Load more" button, an alternative to page numbers. It is a plain link to the next page,
	 * so it works without JavaScript; flipset-library.js adds that page's documents below instead.
	 * On the last page only the wrapper is printed, so the script can read its message.
	 *
	 * @param WP_Query $query      The library query.
	 * @param int      $paged      Current page number.
	 * @param string   $query_var  Query var holding the page number.
	 * @param string   $search_var Query var holding the search term.
	 * @param string   $search     Current search term.
	 * @return string HTML, or an empty string when there is a single page.
	 */
	private function render_load_more( $query, $paged, $query_var, $search_var, $search ) {
		if ( (int) $query->max_num_pages < 2 ) {
			return '';
		}

		/* translators: %s: number of documents just added to the list. */
		$message = sprintf( _n( '%s more document loaded.', '%s more documents loaded.', (int) $query->post_count, 'flipset' ), number_format_i18n( (int) $query->post_count ) );
		$html    = '<div class="flipset-library-more" data-loaded="' . esc_attr( $message ) . '">';
		if ( $paged < (int) $query->max_num_pages ) {
			$args = array( $query_var => $paged + 1 );
			if ( '' !== $search ) {
				$args[ $search_var ] = rawurlencode( $search );
			}
			$html .= '<a class="flipset-library-more-btn" href="' . esc_url( add_query_arg( $args ) ) . '">' . esc_html__( 'Load more', 'flipset' ) . '</a>';
		}
		return $html . '</div>';
	}

	/**
	 * Empty-state message, with an upload link for users who can upload files.
	 *
	 * @param string $search Current search term; changes the message when set.
	 * @return string HTML.
	 */
	private function render_empty( $search = '' ) {
		$message = '' !== $search
			? __( 'No documents matched that search.', 'flipset' )
			: __( 'No documents found.', 'flipset' );
		$html    = '<div class="flipset-library-empty" role="status"><p>' . esc_html( $message ) . '</p>';
		if ( current_user_can( 'upload_files' ) ) {
			$html .= '<p><a href="' . esc_url( admin_url( 'media-new.php' ) ) . '">' . esc_html__( 'Upload a PDF', 'flipset' ) . '</a></p>';
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * Enqueue the viewer, library stylesheet and library script once per request.
	 */
	public function enqueue_assets() {
		if ( $this->assets_enqueued ) {
			return;
		}
		$this->assets_enqueued = true;

		Flipset::instance()->viewer->enqueue_assets();

		wp_enqueue_style(
			'flipset-library',
			Flipset::asset_url( 'assets/css/flipset-library.css' ),
			array( 'flipset-viewer' ),
			FLIPSET_VERSION
		);

		wp_enqueue_script(
			'flipset-library',
			Flipset::asset_url( 'assets/js/flipset-library.js' ),
			array( 'flipset-viewer' ),
			FLIPSET_VERSION,
			true
		);
	}

	/**
	 * SVG document icon used when a PDF has no thumbnail.
	 *
	 * @return string SVG markup.
	 */
	private function placeholder_icon() {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" /><polyline points="14 2 14 8 20 8" /><line x1="8" y1="13" x2="16" y2="13" /><line x1="8" y1="17" x2="12" y2="17" /></svg>';
	}


	/**
	 * Cast a value to a positive integer, or use the fallback when it is out of range.
	 *
	 * @param mixed $value    Raw value.
	 * @param int   $min      Smallest allowed value.
	 * @param int   $max      Largest allowed value.
	 * @param int   $fallback Value to use when out of range.
	 * @return int
	 */
	private function clamp_int( $value, $min, $max, $fallback ) {
		$n = absint( $value );
		if ( $n < $min || $n > $max ) {
			return $fallback;
		}
		return $n;
	}

	/**
	 * Limit orderby to the supported values.
	 *
	 * @param string $value Raw orderby value.
	 * @return string One of date, title or modified.
	 */
	private function sanitize_orderby( $value ) {
		$value   = sanitize_key( $value );
		$allowed = array( 'date', 'title', 'modified' );
		return in_array( $value, $allowed, true ) ? $value : 'date';
	}

	/**
	 * How a document opens from a card: the view (page, spread, 3D flip book or scroll), the reading theme
	 * and the height. Only values that were given and are valid are passed on; the rest follow the
	 * viewer settings, as a single [flipset] does.
	 *
	 * @param array $atts Library attributes.
	 * @return array view, theme and height, each present only when set and valid.
	 */
	private function open_atts( $atts ) {
		$open  = array();
		$view  = isset( $atts['view'] ) && is_scalar( $atts['view'] ) ? strtolower( trim( (string) $atts['view'] ) ) : '';
		$theme = isset( $atts['theme'] ) && is_scalar( $atts['theme'] ) ? strtolower( trim( (string) $atts['theme'] ) ) : '';
		if ( in_array( $view, array( 'page', 'spread', 'flip', 'scroll' ), true ) ) {
			$open['view'] = $view;
		}
		if ( in_array( $theme, array( 'light', 'dark', 'sepia', 'contrast', 'auto' ), true ) ) {
			$open['theme'] = $theme;
		}
		$height = isset( $atts['height'] ) && is_scalar( $atts['height'] ) ? Flipset_Viewer::sanitize_dimension( (string) $atts['height'], '' ) : '';
		if ( '' !== $height ) {
			$open['height'] = $height;
		}
		return $open;
	}

	/**
	 * Limit the layout attribute to the supported values.
	 *
	 * @param mixed $value Raw layout value.
	 * @return string grid or list; anything else falls back to grid.
	 */
	private function sanitize_layout( $value ) {
		$value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
		return 'list' === $value ? 'list' : 'grid';
	}

	/**
	 * Singular or plural page count for the card meta line.
	 *
	 * @param int $pages Stored number of pages.
	 * @return string "1 page" / "12 pages", or an empty string when there is no page count.
	 */
	private function page_count_label( $pages ) {
		$pages = absint( $pages );
		if ( $pages < 1 ) {
			return '';
		}
		/* translators: %s: number of pages in the PDF. */
		return sprintf( _n( '%s page', '%s pages', $pages, 'flipset' ), number_format_i18n( $pages ) );
	}

	/**
	 * The choices of the sort menu. The key is what goes in the URL; orderby and order are
	 * the same values the shortcode attributes accept.
	 *
	 * @return array<string,array{label:string,orderby:string,order:string}>
	 */
	private function sort_choices() {
		return array(
			'newest'     => array(
				'label'   => __( 'Newest', 'flipset' ),
				'orderby' => 'date',
				'order'   => 'DESC',
			),
			'oldest'     => array(
				'label'   => __( 'Oldest', 'flipset' ),
				'orderby' => 'date',
				'order'   => 'ASC',
			),
			'title-asc'  => array(
				'label'   => __( 'Title A–Z', 'flipset' ),
				'orderby' => 'title',
				'order'   => 'ASC',
			),
			'title-desc' => array(
				'label'   => __( 'Title Z–A', 'flipset' ),
				'orderby' => 'title',
				'order'   => 'DESC',
			),
		);
	}

	/**
	 * Option labels for the sort menu, keyed by value. When the shortcode's own orderby/order
	 * is not one of the four choices (for example orderby="modified"), a first "Default order"
	 * option stands for it so the menu never shows a choice the page is not using.
	 *
	 * @param string $selected Selected sort key, or an empty string for the shortcode's own order.
	 * @return array<string,string>
	 */
	private function sort_options( $selected ) {
		$options = array();
		if ( '' === $selected ) {
			$options[''] = __( 'Default order', 'flipset' );
		}
		foreach ( $this->sort_choices() as $key => $choice ) {
			$options[ $key ] = $choice['label'];
		}
		return $options;
	}

	/**
	 * Work out which orderby/order to query with, and which menu entry is selected.
	 *
	 * @param string $orderby   Sanitized orderby from the shortcode attributes.
	 * @param string $order     Sanitized order from the shortcode attributes (ASC or DESC).
	 * @param string $requested Sort key from the URL; unknown keys are ignored.
	 * @return array{0:string,1:string,2:string} orderby, order and the selected key ('' when the
	 *                                           shortcode's own order matches none of the choices).
	 */
	private function resolve_sort( $orderby, $order, $requested ) {
		$choices = $this->sort_choices();
		if ( isset( $choices[ $requested ] ) ) {
			return array( $choices[ $requested ]['orderby'], $choices[ $requested ]['order'], $requested );
		}
		foreach ( $choices as $key => $choice ) {
			if ( $choice['orderby'] === $orderby && $choice['order'] === $order ) {
				return array( $orderby, $order, $key );
			}
		}
		return array( $orderby, $order, '' );
	}
}
