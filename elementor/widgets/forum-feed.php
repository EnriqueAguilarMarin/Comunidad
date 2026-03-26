<?php
namespace MHAForum\Elementor\Widgets;

use Elementor\Controls_Manager;
use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Frontend;

defined( 'ABSPATH' ) || exit;

class Forum_Feed extends Widget_Base_MHA {
	public function get_name() { return 'mha_forum_feed'; }
	public function get_title() { return __( 'Forum Feed', 'mha-forum' ); }
	public function get_icon() { return 'eicon-post-list'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenido', 'mha-forum' ) ) );
		$this->register_feed_controls();
		$this->add_control(
			'empty_text',
			array(
				'label'   => __( 'Texto sin resultados', 'mha-forum' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'No hay discusiones todavía.', 'mha-forum' ),
			)
		);
		$this->end_controls_section();
		$this->register_style_controls_common();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$args     = array(
			'posts_per_page' => absint( $settings['limit'] ),
			'mha_order'      => sanitize_key( $settings['order'] ),
			'empty_text'     => sanitize_text_field( $settings['empty_text'] ),
			'mha_page'       => 1,
		);
		if ( ! empty( $settings['community'] ) ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'mha_community',
				'field'    => 'slug',
				'terms'    => sanitize_title( $settings['community'] ),
			);
		}
		echo Frontend::render_feed( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
