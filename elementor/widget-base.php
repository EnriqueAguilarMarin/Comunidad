<?php
/**
 * Shared Elementor widget helpers.
 *
 * @package MHAForum
 */

namespace MHAForum\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

abstract class Widget_Base_MHA extends Widget_Base {
	/**
	 * Get widget categories.
	 *
	 * @return array<int, string>
	 */
	public function get_categories() {
		return array( 'mha-forum' );
	}

	/**
	 * Register common feed controls.
	 *
	 * @return void
	 */
	protected function register_feed_controls() {
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Cantidad', 'mha-forum' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 10,
				'min'     => 1,
				'max'     => 50,
			)
		);

		$this->add_control(
			'order',
			array(
				'label'   => __( 'Orden', 'mha-forum' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'recent',
				'options' => array(
					'recent'    => __( 'Recientes', 'mha-forum' ),
					'popular'   => __( 'Populares', 'mha-forum' ),
					'commented' => __( 'Más comentados', 'mha-forum' ),
					'trending'  => __( 'Trending', 'mha-forum' ),
					'featured'  => __( 'Destacados', 'mha-forum' ),
				),
			)
		);

		$this->add_control(
			'community',
			array(
				'label'       => __( 'Comunidad', 'mha-forum' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Slug de la comunidad.', 'mha-forum' ),
			)
		);
	}

	/**
	 * Register shared style controls.
	 *
	 * @return void
	 */
	protected function register_style_controls_common() {
		$this->start_controls_section( 'style', array( 'label' => __( 'Estilo', 'mha-forum' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Color de texto', 'mha-forum' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}}' => '--mha-forum-text: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'accent_color',
			array(
				'label'     => __( 'Color de acento', 'mha-forum' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}}' => '--mha-forum-accent: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Fondo de tarjetas', 'mha-forum' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}}' => '--mha-forum-surface: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'border_color',
			array(
				'label'     => __( 'Color del borde', 'mha-forum' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}}' => '--mha-forum-border: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Padding interior', 'mha-forum' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .mha-forum__card, {{WRAPPER}} .mha-forum__single, {{WRAPPER}} .mha-forum__form, {{WRAPPER}} .mha-forum__comment, {{WRAPPER}} .mha-forum__community-card, {{WRAPPER}} .mha-forum__profile-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);
		$this->end_controls_section();
	}
}
