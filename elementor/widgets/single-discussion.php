<?php
namespace MHAForum\Elementor\Widgets;

use Elementor\Controls_Manager;
use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Frontend;

defined( 'ABSPATH' ) || exit;

class Single_Discussion extends Widget_Base_MHA {
	public function get_name() { return 'mha_single_discussion'; }
	public function get_title() { return __( 'Single Discussion', 'mha-forum' ); }
	public function get_icon() { return 'eicon-single-post'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenido', 'mha-forum' ) ) );
		$this->add_control(
			'post_id',
			array(
				'label'   => __( 'ID de discusión', 'mha-forum' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 0,
			)
		);
		$this->end_controls_section();
		$this->register_style_controls_common();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		echo Frontend::render_single_discussion( absint( $settings['post_id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
