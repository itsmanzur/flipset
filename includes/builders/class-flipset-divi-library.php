<?php
/**
 * Divi module: Flipset Library.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module for the Flipset library.
 */
class Flipset_Divi_Library extends ET_Builder_Module {

	/**
	 * Divi module slug.
	 *
	 * @var string
	 */
	public $slug = 'flipset_library';
	/**
	 * Visual Builder support level.
	 *
	 * @var string
	 */
	public $vb_support = 'partial';

	/**
	 * Module credits shown in the Divi builder.
	 *
	 * @var array
	 */
	protected $module_credits = array(
		'module_uri' => 'https://flipset.thereadscope.com',
		'author'     => 'itsmanzur',
		'author_uri' => 'https://thereadscope.com',
	);

	/**
	 * Set the module name and settings toggles.
	 */
	public function init() {
		$this->name                   = __( 'Flipset Library', 'flipset' );
		$this->settings_modal_toggles = array(
			'general' => array(
				'toggles' => array(
					'main_content' => __( 'Grid', 'flipset' ),
				),
			),
		);
	}

	/**
	 * Fields shown in the module settings.
	 *
	 * @return array
	 */
	public function get_fields() {
		return array(
			'columns'  => array(
				'label'           => __( 'Columns', 'flipset' ),
				'type'            => 'select',
				'options'         => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'default'         => '3',
				'option_category' => 'layout',
				'toggle_slug'     => 'main_content',
			),
			'per_page' => array(
				'label'           => __( 'Per page', 'flipset' ),
				'type'            => 'text',
				'default'         => '12',
				'option_category' => 'layout',
				'toggle_slug'     => 'main_content',
			),
			'orderby'  => array(
				'label'           => __( 'Order by', 'flipset' ),
				'type'            => 'select',
				'options'         => array(
					'date'     => __( 'Date', 'flipset' ),
					'title'    => __( 'Title', 'flipset' ),
					'modified' => __( 'Modified', 'flipset' ),
				),
				'default'         => 'date',
				'option_category' => 'layout',
				'toggle_slug'     => 'main_content',
			),
			'order'    => array(
				'label'           => __( 'Order', 'flipset' ),
				'type'            => 'select',
				'options'         => array(
					'DESC' => __( 'Newest first', 'flipset' ),
					'ASC'  => __( 'Oldest first', 'flipset' ),
				),
				'default'         => 'DESC',
				'option_category' => 'layout',
				'toggle_slug'     => 'main_content',
			),
			'search'   => array(
				'label'           => __( 'Search box', 'flipset' ),
				'type'            => 'yes_no_button',
				'options'         => array(
					'on'  => __( 'Show', 'flipset' ),
					'off' => __( 'Hide', 'flipset' ),
				),
				'default'         => 'on',
				'option_category' => 'layout',
				'toggle_slug'     => 'main_content',
			),
			'ids'      => array(
				'label'           => __( 'Only these PDFs', 'flipset' ),
				'type'            => 'text',
				'default'         => '',
				'description'     => __( 'Media Library IDs, separated by commas, for example 12, 34. Leave empty to list every PDF that is not hidden. The ID is shown under each file in Flipset → Docs & Features.', 'flipset' ),
				'option_category' => 'basic_option',
				'toggle_slug'     => 'main_content',
			),
			'exclude'  => array(
				'label'           => __( 'Leave these out', 'flipset' ),
				'type'            => 'text',
				'default'         => '',
				'description'     => __( 'Media Library IDs of PDFs to skip, separated by commas.', 'flipset' ),
				'option_category' => 'basic_option',
				'toggle_slug'     => 'main_content',
			),
			'view' => array(
				'label'           => __( 'View', 'flipset' ),
				'type'            => 'select',
				'options'         => array(
					'' => __( 'Same as Flipset settings', 'flipset' ),
					'page' => __( 'One page at a time', 'flipset' ),
					'spread' => __( 'Two pages side by side', 'flipset' ),
					'flip' => __( '3D flip book', 'flipset' ),
					'scroll' => __( 'Scroll', 'flipset' ),
				),
				'default'         => '',
				'option_category' => 'basic_option',
				'toggle_slug'     => 'main_content',
			),
			'theme' => array(
				'label'           => __( 'Reader colors', 'flipset' ),
				'type'            => 'select',
				'options'         => array(
					'' => __( 'Same as Flipset settings', 'flipset' ),
					'light' => __( 'Light', 'flipset' ),
					'dark' => __( 'Dark', 'flipset' ),
					'sepia' => __( 'Sepia', 'flipset' ),
					'contrast' => __( 'High contrast', 'flipset' ),
					'auto' => __( 'Follow the visitor', 'flipset' ),
				),
				'default'         => '',
				'option_category' => 'basic_option',
				'toggle_slug'     => 'main_content',
			),
			'height' => array(
				'label'           => __( 'Reader height', 'flipset' ),
				'type'            => 'select',
				'options'         => array(
					'' => __( 'Same as Flipset settings', 'flipset' ),
					'500px' => __( 'Short (500px)', 'flipset' ),
					'650px' => __( 'Medium (650px)', 'flipset' ),
					'800px' => __( 'Tall (800px)', 'flipset' ),
					'85vh' => __( 'Almost the whole screen', 'flipset' ),
				),
				'default'         => '',
				'option_category' => 'basic_option',
				'toggle_slug'     => 'main_content',
			),
		);
	}

	/**
	 * Render the module through the shared library renderer.
	 *
	 * @param array  $attrs       Module attributes (unused; values are read from the module props).
	 * @param string $content     Inner content (unused).
	 * @param string $render_slug Module slug (unused).
	 * @return string HTML.
	 */
	public function render( $attrs, $content, $render_slug ) {
		unset( $attrs, $content, $render_slug );

		return Flipset::instance()->library->render_shortcode(
			array(
				'columns'  => isset( $this->props['columns'] ) ? $this->props['columns'] : '3',
				'per_page' => isset( $this->props['per_page'] ) ? $this->props['per_page'] : '12',
				'orderby'  => isset( $this->props['orderby'] ) ? $this->props['orderby'] : 'date',
				'order'    => isset( $this->props['order'] ) ? $this->props['order'] : 'DESC',
				'search'   => ( isset( $this->props['search'] ) && 'off' === $this->props['search'] ) ? 'false' : 'true',
				'ids'      => isset( $this->props['ids'] ) ? sanitize_text_field( (string) $this->props['ids'] ) : '',
				'exclude'  => isset( $this->props['exclude'] ) ? sanitize_text_field( (string) $this->props['exclude'] ) : '',
				'view'     => isset( $this->props['view'] ) ? sanitize_key( $this->props['view'] ) : '',
				'theme'    => isset( $this->props['theme'] ) ? sanitize_key( $this->props['theme'] ) : '',
				'height'   => isset( $this->props['height'] ) ? sanitize_text_field( (string) $this->props['height'] ) : '',
			)
		);
	}
}
