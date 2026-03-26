<?php
namespace MHAForum\Elementor\Widgets;

use Elementor\Controls_Manager;
use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Frontend;

defined( 'ABSPATH' ) || exit;

class User_Profile_Card extends Widget_Base_MHA {
	public function get_name() { return 'mha_user_profile_card'; }
	public function get_title() { return __( 'User Profile Card', 'mha-forum' ); }
	public function get_icon() { return 'eicon-person'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenido', 'mha-forum' ) ) );
		$this->add_control(
			'user',
			array(
				'label'       => __( 'Usuario', 'mha-forum' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'ID o username. Vacío usa el usuario actual o contexto.', 'mha-forum' ),
			)
		);
		$this->end_controls_section();
		$this->register_style_controls_common();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		echo Frontend::render_profile( $settings['user'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
