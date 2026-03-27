<?php
/**
 * Central plugin upgrade runner.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Plugin_Upgrades {
	/**
	 * Persisted plugin version option.
	 */
	const OPTION_PLUGIN_VERSION = 'mha_forum_plugin_version';

	/**
	 * Run upgrade checks.
	 *
	 * @return void
	 */
	public function hooks() {
		self::maybe_upgrade();
	}

	/**
	 * Install baseline versions and schemas.
	 *
	 * @return void
	 */
	public static function install() {
		self::run_upgrades();
	}

	/**
	 * Upgrade the plugin when needed.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		$installed_plugin_version = (string) get_option( self::OPTION_PLUGIN_VERSION, '' );

		if (
			$installed_plugin_version === (string) MHA_FORUM_VERSION
			&& (string) get_option( 'mha_forum_db_version', '' ) === (string) Database::VERSION
			&& (string) get_option( Permissions::OPTION_VERSION, '' ) === (string) Permissions::VERSION
			&& (string) get_option( Settings::OPTION_SCHEMA_VERSION, '' ) === (string) Settings::SCHEMA_VERSION
			&& (string) get_option( LearnDash_Integration::OPTION_VERSION, '' ) === (string) LearnDash_Integration::VERSION
		) {
			return;
		}

		self::run_upgrades();
	}

	/**
	 * Execute all subsystem upgrades in a stable order.
	 *
	 * @return void
	 */
	protected static function run_upgrades() {
		Database::maybe_upgrade();
		Permissions::maybe_upgrade_roles();
		Settings::maybe_upgrade();
		LearnDash_Integration::maybe_upgrade();

		update_option( self::OPTION_PLUGIN_VERSION, (string) MHA_FORUM_VERSION );
	}
}
