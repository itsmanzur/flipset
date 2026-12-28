<?php
/**
 * Elementor widget: Flipset Gallery.
 *
 * @package Flipset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor widget for the Flipset library.
 */
class Flipset_Elementor_Library extends \Elementor\Widget_Base {

	/**
	 * Widget name used by Elementor.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'flipset-library';
	}

	/**
	 * Widget title shown in the Elementor panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Flipset Gallery', 'flipset' );
	}

	/**
	 * Widget icon class.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	/**
	 * Panel categories the widget appears in.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'flipset', 'general' );
	}

	/**
	 * Search keywords for the Elementor panel.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'pdf', 'library', 'gallery', 'flipset', 'documents' );
	}

	/**
	 * Register the widget controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_grid',
			array(
				'label' => __( 'Grid', 'flipset' ),
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'flipset' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '3',
				'options' => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
			)
		);

		$this->add_control(
			'per_page',
			array(
				'label'   => __( 'Per page', 'flipset' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 12,
				'min'     => 1,
				'max'     => 48,
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order by', 'flipset' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'date'     => __( 'Date', 'flipset' ),
					'title'    => __( 'Title', 'flipset' ),
					'modified' => __( 'Modified', 'flipset' ),
				),
			)
		);

		$this->add_control(
			'order',
			array(
				'label'   => __( 'Order', 'flipset' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'DESC',
				'options' => array(
					'DESC' => __( 'Newest first', 'flipset' ),
					'ASC'  => __( 'Oldest first', 'flipset' ),
				),
			)
		);

		$this->add_control(
			'search',
			array(
				'label'        => __( 'Search box', 'flipset' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'flipset' ),
				'label_off'    => __( 'Hide', 'flipset' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_selection',
			array(
				'label' => __( 'Which PDFs', 'flipset' ),
			)
		);

		$this->add_control(
			'ids',
			array(
				'label'       => __( 'Only these PDFs', 'flipset' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => '12, 34',
				'description' => __( 'Media Library IDs, separated by commas. Leave empty to list every PDF that is not hidden. The ID is shown under each file in Flipset → My PDFs.', 'flipset' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'exclude',
			array(
				'label'       => __( 'Leave these out', 'flipset' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => '56',
				'description' => __( 'Media Library IDs of PDFs to skip, separated by commas.', 'flipset' ),
				'label_block' => true,
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_open',
			array(
				'label' => __( 'When a document opens', 'flipset' ),
			)
		);

		$this->add_control(
			'view',
			array(
				'label'   => __( 'View', 'flipset' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					'' => __( 'Same as Flipset settings', 'flipset' ),
					'page' => __( 'One page at a time', 'flipset' ),
					'spread' => __( 'Two pages side by side', 'flipset' ),
					'flip' => __( '3D flip book', 'flipset' ),
					'scroll' => __( 'Scroll', 'flipset' ),
				),
			)
		);

		$this->add_control(
			'theme',
			array(
				'label'   => __( 'Reader colors', 'flipset' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					'' => __( 'Same as Flipset settings', 'flipset' ),
					'light' => __( 'Light', 'flipset' ),
					'dark' => __( 'Dark', 'flipset' ),
					'sepia' => __( 'Sepia', 'flipset' ),
					'contrast' => __( 'High contrast', 'flipset' ),
					'auto' => __( 'Follow the visitor', 'flipset' ),
				),
			)
		);

		$this->add_control(
			'height',
			array(
				'label'   => __( 'Reader height', 'flipset' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					'' => __( 'Same as Flipset settings', 'flipset' ),
					'500px' => __( 'Short (500px)', 'flipset' ),
					'650px' => __( 'Medium (650px)', 'flipset' ),
					'800px' => __( 'Tall (800px)', 'flipset' ),
					'85vh' => __( 'Almost the whole screen', 'flipset' ),
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render the widget through the shared library renderer.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$atts     = array(
			'columns'  => isset( $settings['columns'] ) ? sanitize_text_field( (string) $settings['columns'] ) : '3',
			'per_page' => isset( $settings['per_page'] ) ? absint( $settings['per_page'] ) : 12,
			'orderby'  => isset( $settings['orderby'] ) ? sanitize_key( $settings['orderby'] ) : 'date',
			'order'    => isset( $settings['order'] ) ? sanitize_key( $settings['order'] ) : 'DESC',
			'search'   => ( ! isset( $settings['search'] ) || 'yes' === $settings['search'] ) ? 'true' : 'false',
			'ids'      => isset( $settings['ids'] ) ? sanitize_text_field( (string) $settings['ids'] ) : '',
			'exclude'  => isset( $settings['exclude'] ) ? sanitize_text_field( (string) $settings['exclude'] ) : '',
			'view'     => isset( $settings['view'] ) ? sanitize_key( $settings['view'] ) : '',
			'theme'    => isset( $settings['theme'] ) ? sanitize_key( $settings['theme'] ) : '',
			'height'   => isset( $settings['height'] ) ? sanitize_text_field( (string) $settings['height'] ) : '',
		);

		echo Flipset::instance()->library->render_shortcode( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside; wp_kses() would drop its data element.
	}
}
