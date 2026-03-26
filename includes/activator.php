<?php
/**
 * Activation routines.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Activator {
	/**
	 * Activate plugin.
	 *
	 * @return void
	 */
	public static function activate() {
		Database::create_tables();
		Permissions::add_caps();
		Post_Types::register();
		flush_rewrite_rules();
	}
}
