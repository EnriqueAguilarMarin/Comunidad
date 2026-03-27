<?php
/**
 * Plugin upgrade runner tests.
 *
 * @package MHAForumTests
 */

use MHAForum\Includes\Database;
use MHAForum\Includes\LearnDash_Integration;
use MHAForum\Includes\Permissions;
use MHAForum\Includes\Plugin_Upgrades;
use MHAForum\Includes\Settings;

require_once __DIR__ . '/base-test-case.php';

class Test_MHA_Forum_Plugin_Upgrades extends MHA_Forum_Base_Test_Case {
	public function test_install_persists_all_current_versions() {
		delete_option( Plugin_Upgrades::OPTION_PLUGIN_VERSION );
		delete_option( 'mha_forum_db_version' );
		delete_option( Permissions::OPTION_VERSION );
		delete_option( Settings::OPTION_SCHEMA_VERSION );
		delete_option( LearnDash_Integration::OPTION_VERSION );

		Plugin_Upgrades::install();

		$this->assertSame( MHA_FORUM_VERSION, (string) get_option( Plugin_Upgrades::OPTION_PLUGIN_VERSION ) );
		$this->assertSame( Database::VERSION, (string) get_option( 'mha_forum_db_version' ) );
		$this->assertSame( Permissions::VERSION, (string) get_option( Permissions::OPTION_VERSION ) );
		$this->assertSame( Settings::SCHEMA_VERSION, (string) get_option( Settings::OPTION_SCHEMA_VERSION ) );
		$this->assertSame( LearnDash_Integration::VERSION, (string) get_option( LearnDash_Integration::OPTION_VERSION ) );
	}

	public function test_maybe_upgrade_reconciles_outdated_versions_without_reactivation() {
		update_option( Plugin_Upgrades::OPTION_PLUGIN_VERSION, '0.0.1' );
		update_option( 'mha_forum_db_version', '0' );
		update_option( Permissions::OPTION_VERSION, '0' );
		update_option( Settings::OPTION_SCHEMA_VERSION, '0' );
		update_option( LearnDash_Integration::OPTION_VERSION, '0' );

		( new Plugin_Upgrades() )->hooks();

		$this->assertSame( MHA_FORUM_VERSION, (string) get_option( Plugin_Upgrades::OPTION_PLUGIN_VERSION ) );
		$this->assertSame( Database::VERSION, (string) get_option( 'mha_forum_db_version' ) );
		$this->assertSame( Permissions::VERSION, (string) get_option( Permissions::OPTION_VERSION ) );
		$this->assertSame( Settings::SCHEMA_VERSION, (string) get_option( Settings::OPTION_SCHEMA_VERSION ) );
		$this->assertSame( LearnDash_Integration::VERSION, (string) get_option( LearnDash_Integration::OPTION_VERSION ) );
	}
}
