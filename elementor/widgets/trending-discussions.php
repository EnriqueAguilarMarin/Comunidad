<?php
namespace MHAForum\Elementor\Widgets;

use MHAForum\Elementor\Widget_Base_MHA;
use MHAForum\Includes\Frontend;

defined( 'ABSPATH' ) || exit;

class Trending_Discussions extends Widget_Base_MHA {
	public function get_name() { return 'mha_trending_discussions'; }
	public function get_title() { return __( 'Trending Discussions', 'mha-forum' ); }
	public function get_icon() { return 'eicon-arrow-up'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenido', 'mha-forum' ) ) );
		$this->register_feed_controls();
		$this->end_controls_section();
		$this->register_style_controls_common();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		echo Frontend::render_feed(
			array(
				'posts_per_page' => absint( $settings['limit'] ),
				'mha_order'      => 'trending',
				'mha_page'       => 1,
			)
		); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
