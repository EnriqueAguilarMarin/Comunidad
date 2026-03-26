<?php
/**
 * Database helpers.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Database {
	/**
	 * Schema version.
	 */
	const VERSION = '3';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'plugins_loaded', array( __CLASS__, 'maybe_upgrade' ) );
	}

	/**
	 * Create custom tables.
	 *
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$table_votes     = $wpdb->prefix . 'mha_forum_votes';
		$table_reports   = $wpdb->prefix . 'mha_forum_reports';
		$table_logs      = $wpdb->prefix . 'mha_forum_moderation_logs';

		$sql_votes = "CREATE TABLE {$table_votes} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			object_type VARCHAR(20) NOT NULL,
			object_id BIGINT UNSIGNED NOT NULL,
			vote_value TINYINT NOT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY user_object (user_id, object_type, object_id),
			KEY object_lookup (object_type, object_id),
			KEY user_lookup (user_id)
		) {$charset_collate};";

		$sql_reports = "CREATE TABLE {$table_reports} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			object_type VARCHAR(20) NOT NULL,
			object_id BIGINT UNSIGNED NOT NULL,
			reason VARCHAR(191) NOT NULL,
			details LONGTEXT NULL,
			status VARCHAR(20) NOT NULL,
			resolution_note VARCHAR(191) NULL,
			resolved_by BIGINT UNSIGNED NULL,
			resolved_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY object_lookup (object_type, object_id),
			KEY status_lookup (status),
			KEY reporter_lookup (user_id),
			KEY created_lookup (created_at)
		) {$charset_collate};";

		$sql_logs = "CREATE TABLE {$table_logs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			action VARCHAR(50) NOT NULL,
			actor_user_id BIGINT UNSIGNED NOT NULL,
			target_type VARCHAR(20) NOT NULL,
			target_id BIGINT UNSIGNED NOT NULL,
			target_author_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			context_json LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY action_lookup (action),
			KEY actor_lookup (actor_user_id),
			KEY target_lookup (target_type, target_id),
			KEY created_lookup (created_at)
		) {$charset_collate};";

		dbDelta( $sql_votes );
		dbDelta( $sql_reports );
		dbDelta( $sql_logs );
		update_option( 'mha_forum_db_version', self::VERSION );
	}

	/**
	 * Upgrade database if needed.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( (string) get_option( 'mha_forum_db_version' ) !== self::VERSION ) {
			self::create_tables();
		}
	}
}
