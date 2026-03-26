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
	 * Run plugin modules.
	 *
	 * @return void
	 */
	public function run() {
		( new Database() )->hooks();
		( new Permissions() )->hooks();
		( new Post_Types() )->hooks();
		( new Settings() )->hooks();
		( new Templates() )->hooks();
		( new Votes() )->hooks();
		( new User_Profile() )->hooks();
		( new Frontend() )->hooks();
		( new Ajax() )->hooks();
		( new Shortcodes() )->hooks();
		( new \MHAForum\Admin\Admin() )->hooks();
		( new \MHAForum\Elementor\Elementor() )->hooks();
	}
}
