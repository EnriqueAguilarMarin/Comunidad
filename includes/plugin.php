<?php
/**
 * Main plugin bootstrap.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Plugin {
	/**
	 * Check if current request is a WordPress AJAX request.
	 *
	 * @return bool
	 */
	protected function is_ajax_request() {
		return function_exists( 'wp_doing_ajax' ) ? wp_doing_ajax() : ( defined( 'DOING_AJAX' ) && DOING_AJAX );
	}

	/**
	 * Check if current request is a cron request.
	 *
	 * @return bool
	 */
	protected function is_cron_request() {
		return function_exists( 'wp_doing_cron' ) ? wp_doing_cron() : ( defined( 'DOING_CRON' ) && DOING_CRON );
	}

	/**
	 * Check if current request should behave as a full admin page load.
	 *
	 * @return bool
	 */
	protected function is_admin_request() {
		return is_admin() && ! $this->is_ajax_request() && ! $this->is_cron_request();
	}

	/**
	 * Check if current request is a public non-AJAX request.
	 *
	 * @return bool
	 */
	protected function is_public_request() {
		return ! is_admin() && ! $this->is_ajax_request() && ! $this->is_cron_request();
	}

	/**
	 * Run plugin modules.
	 *
	 * @return void
	 */
	public function run() {
		( new Plugin_Upgrades() )->hooks();
		( new Post_Types() )->hooks();
		( new Votes() )->hooks();

		if ( LearnDash_Integration::is_active() ) {
			( new LearnDash_Integration() )->hooks();
		}

		if ( $this->is_ajax_request() ) {
			( new Ajax() )->hooks();
			return;
		}

		if ( $this->is_admin_request() ) {
			( new Settings() )->hooks();
			( new User_Profile() )->hooks();
			( new \MHAForum\Admin\Admin() )->hooks();

			if ( defined( 'ELEMENTOR_VERSION' ) || class_exists( '\Elementor\Plugin', false ) ) {
				( new \MHAForum\Elementor\Elementor() )->hooks();
			}

			return;
		}

		if ( $this->is_public_request() ) {
			( new Templates() )->hooks();
			( new Frontend() )->hooks();
			( new Shortcodes() )->hooks();

			if ( defined( 'ELEMENTOR_VERSION' ) || class_exists( '\Elementor\Plugin', false ) ) {
				( new \MHAForum\Elementor\Elementor() )->hooks();
			}
		}
	}
}
