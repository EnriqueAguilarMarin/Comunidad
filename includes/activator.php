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
		Plugin_Upgrades::install();
		Post_Types::register();
		flush_rewrite_rules();
	}
}
