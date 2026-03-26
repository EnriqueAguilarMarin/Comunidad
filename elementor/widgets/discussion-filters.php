<?php
namespace MHAForum\Elementor\Widgets;

use Elementor\Controls_Manager;
use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Frontend;

defined( 'ABSPATH' ) || exit;

class Discussion_Filters extends Widget_Base_MHA {
	public function get_name() { return 'mha_discussion_filters'; }
	public function get_title() { return __( 'Discussion Filters', 'mha-forum' ); }
	public function get_icon() { return 'eicon-filter'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenido', 'mha-forum' ) ) );
		$this->add_control(
			'show_communities',
			array(
				'label'        => __( 'Mostrar selector de comunidad', 'mha-forum' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();
		$this->register_style_controls_common();
	}

	protected function render() {
		echo Frontend::render_filters( $this->get_settings_for_display() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
