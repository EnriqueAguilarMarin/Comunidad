<?php
namespace MHAForum\Elementor\Widgets;

use Elementor\Controls_Manager;
use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Frontend;

defined( 'ABSPATH' ) || exit;

class Communities extends Widget_Base_MHA {
	public function get_name() { return 'mha_communities'; }
	public function get_title() { return __( 'Communities', 'mha-forum' ); }
	public function get_icon() { return 'eicon-gallery-grid'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenido', 'mha-forum' ) ) );
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Cantidad', 'mha-forum' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 8,
			)
		);
		$this->end_controls_section();
		$this->register_style_controls_common();
	}

	protected function render() {
		echo Frontend::render_communities( $this->get_settings_for_display() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
