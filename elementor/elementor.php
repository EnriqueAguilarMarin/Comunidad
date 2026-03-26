<?php
/**
 * Elementor integration.
 *
 * @package MHAForum
 */

namespace MHAForum\Elementor;

defined( 'ABSPATH' ) || exit;

class Elementor {
	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'elementor/loaded', array( $this, 'bootstrap' ) );
	}

	/**
	 * Bootstrap Elementor integration after Elementor finishes loading.
	 *
	 * @return void
	 */
	public function bootstrap() {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		require_once MHA_FORUM_PATH . 'elementor/widget-base.php';
		add_action( 'elementor/elements/categories_registered', array( $this, 'category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'widgets' ) );
		add_action( 'elementor/widgets/widgets_registered', array( $this, 'widgets_legacy' ) );
	}

	/**
	 * Register Elementor category.
	 *
	 * @param \Elementor\Elements_Manager $manager Manager.
	 * @return void
	 */
	public function category( $manager ) {
		$manager->add_category(
			'mha-forum',
			array(
				'title' => __( 'MHA Forum', 'mha-forum' ),
				'icon'  => 'fa fa-comments',
			)
		);
	}

	/**
	 * Register widgets when Elementor is active.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Manager.
	 * @return void
	 */
	public function widgets( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		$widgets = array(
			'\MHAForum\Elementor\Widgets\Forum_Feed',
			'\MHAForum\Elementor\Widgets\Community_Feed',
			'\MHAForum\Elementor\Widgets\Single_Discussion',
			'\MHAForum\Elementor\Widgets\Create_Discussion_Form',
			'\MHAForum\Elementor\Widgets\Trending_Discussions',
			'\MHAForum\Elementor\Widgets\User_Profile_Card',
			'\MHAForum\Elementor\Widgets\Discussion_Search',
			'\MHAForum\Elementor\Widgets\Discussion_Filters',
			'\MHAForum\Elementor\Widgets\Comments_List',
			'\MHAForum\Elementor\Widgets\Vote_Buttons',
			'\MHAForum\Elementor\Widgets\Communities',
		);

		foreach ( $widgets as $widget_class ) {
			if ( class_exists( $widget_class ) ) {
				if ( method_exists( $widgets_manager, 'register' ) ) {
					$widgets_manager->register( new $widget_class() );
				} elseif ( method_exists( $widgets_manager, 'register_widget_type' ) ) {
					$widgets_manager->register_widget_type( new $widget_class() );
				}
			}
		}
	}

	/**
	 * Backward-compatible widgets registration for older Elementor versions.
	 *
	 * @return void
	 */
	public function widgets_legacy() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}

		$plugin = \Elementor\Plugin::instance();
		if ( ! isset( $plugin->widgets_manager ) ) {
			return;
		}

		$this->widgets( $plugin->widgets_manager );
	}
}
