<?php
namespace MHAForum\Elementor\Widgets;

use Elementor\Controls_Manager;
use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Frontend;

defined( 'ABSPATH' ) || exit;

class Create_Discussion_Form extends Widget_Base_MHA {
	public function get_name() { return 'mha_create_discussion_form'; }
	public function get_title() { return __( 'Create Discussion Form', 'mha-forum' ); }
	public function get_icon() { return 'eicon-form-horizontal'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenido', 'mha-forum' ) ) );
		$this->add_control(
			'title',
			array(
				'label'   => __( 'Título del bloque', 'mha-forum' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Crear discusión', 'mha-forum' ),
			)
		);
		$this->end_controls_section();
		$this->register_style_controls_common();
	}

	protected function render() {
		echo Frontend::render_create_form( $this->get_settings_for_display() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
