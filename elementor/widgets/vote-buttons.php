<?php
namespace MHAForum\Elementor\Widgets;

use Elementor\Controls_Manager;
use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Frontend;

defined( 'ABSPATH' ) || exit;

class Vote_Buttons extends Widget_Base_MHA {
	public function get_name() { return 'mha_vote_buttons'; }
	public function get_title() { return __( 'Vote Buttons', 'mha-forum' ); }
	public function get_icon() { return 'eicon-chevron-up'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenido', 'mha-forum' ) ) );
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Tipo de objeto', 'mha-forum' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post',
				'options' => array(
					'post'    => __( 'Discusión', 'mha-forum' ),
					'comment' => __( 'Comentario', 'mha-forum' ),
				),
			)
		);
		$this->add_control(
			'object_id',
			array(
				'label'   => __( 'Object ID', 'mha-forum' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 0,
			)
		);
		$this->end_controls_section();
		$this->register_style_controls_common();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		echo Frontend::render_vote_buttons( sanitize_key( $settings['type'] ), absint( $settings['object_id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
