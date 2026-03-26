<?php
namespace MHAForum\Elementor\Widgets;

use Elementor\Controls_Manager;
use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Templates;

defined( 'ABSPATH' ) || exit;

class Comments_List extends Widget_Base_MHA {
	public function get_name() { return 'mha_comments_list'; }
	public function get_title() { return __( 'Comments List', 'mha-forum' ); }
	public function get_icon() { return 'eicon-comments'; }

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
		echo Templates::render( 'comments.php', array( 'post_id' => absint( $settings['post_id'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
