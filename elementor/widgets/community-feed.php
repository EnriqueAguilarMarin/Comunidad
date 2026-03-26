<?php
namespace MHAForum\Elementor\Widgets;

use Elementor\Controls_Manager;
use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Frontend;

defined( 'ABSPATH' ) || exit;

class Community_Feed extends Widget_Base_MHA {
	public function get_name() { return 'mha_community_feed'; }
	public function get_title() { return __( 'Community Feed', 'mha-forum' ); }
	public function get_icon() { return 'eicon-archive'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenido', 'mha-forum' ) ) );
		$this->register_feed_controls();
		$this->add_control(
			'heading',
			array(
				'label'   => __( 'Título', 'mha-forum' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Comunidad', 'mha-forum' ),
			)
		);
		$this->end_controls_section();
		$this->register_style_controls_common();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		echo '<div class="mha-forum__widget-heading">' . esc_html( $settings['heading'] ) . '</div>';
		echo Frontend::render_feed(
			array(
				'posts_per_page' => absint( $settings['limit'] ),
				'mha_order'      => sanitize_key( $settings['order'] ),
				'tax_query'      => array(
					array(
						'taxonomy' => 'mha_community',
						'field'    => 'slug',
						'terms'    => sanitize_title( $settings['community'] ),
					),
				),
			)
		); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
