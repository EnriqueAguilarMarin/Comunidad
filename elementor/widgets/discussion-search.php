<?php
namespace MHAForum\Elementor\Widgets;

use Elementor\Controls_Manager;
use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Frontend;

defined( 'ABSPATH' ) || exit;

class Discussion_Search extends Widget_Base_MHA {
	public function get_name() { return 'mha_discussion_search'; }
	public function get_title() { return __( 'Discussion Search', 'mha-forum' ); }
	public function get_icon() { return 'eicon-search'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenido', 'mha-forum' ) ) );
		$this->add_control(
			'placeholder',
			array(
				'label'   => __( 'Placeholder', 'mha-forum' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Buscar discusiones', 'mha-forum' ),
			)
		);
		$this->end_controls_section();
		$this->register_style_controls_common();
	}

	protected function render() {
		echo Frontend::render_search( $this->get_settings_for_display() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
