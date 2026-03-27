<?php
/**
 * Capabilities and role registration.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Permissions {
	/**
	 * Option used to track permission schema upgrades.
	 */
	const OPTION_VERSION = 'mha_forum_permissions_version';

	/**
	 * Current permission schema version.
	 */
	const VERSION = '2';

	/**
	 * Moderator role slug.
	 */
	const ROLE_MODERATOR = 'mha_moderator';

	/**
	 * Community admin role slug.
	 */
	const ROLE_COMMUNITY_ADMIN = 'mha_community_admin';

	/**
	 * Participation caps.
	 */
	const CAP_CREATE_DISCUSSIONS = 'mha_create_discussions';
	const CAP_PUBLISH_OWN_DISCUSSIONS = 'mha_publish_own_discussions';
	const CAP_COMMENT = 'mha_comment';
	const CAP_VOTE = 'mha_vote';
	const CAP_REPORT_CONTENT = 'mha_report_content';
	const CAP_UPLOAD_DISCUSSION_MEDIA = 'mha_upload_discussion_media';

	/**
	 * Own-content caps.
	 */
	const CAP_EDIT_OWN_DISCUSSIONS = 'mha_edit_own_discussions';
	const CAP_DELETE_OWN_DISCUSSIONS = 'mha_delete_own_discussions';
	const CAP_EDIT_OWN_COMMENTS = 'mha_edit_own_comments';
	const CAP_DELETE_OWN_COMMENTS = 'mha_delete_own_comments';

	/**
	 * Moderation caps.
	 */
	const CAP_VIEW_REPORTS = 'mha_view_reports';
	const CAP_MODERATE_DISCUSSIONS = 'mha_moderate_discussions';
	const CAP_MODERATE_COMMENTS = 'mha_moderate_comments';
	const CAP_APPROVE_DISCUSSIONS = 'mha_approve_discussions';
	const CAP_REJECT_DISCUSSIONS = 'mha_reject_discussions';
	const CAP_PIN_DISCUSSIONS = 'mha_pin_discussions';
	const CAP_LOCK_DISCUSSIONS = 'mha_lock_discussions';
	const CAP_HIDE_CONTENT = 'mha_hide_content';
	const CAP_SUSPEND_USERS = 'mha_suspend_users';

	/**
	 * Community caps.
	 */
	const CAP_MANAGE_COMMUNITIES = 'mha_manage_communities';
	const CAP_EDIT_COMMUNITY_RULES = 'mha_edit_community_rules';
	const CAP_BAN_USERS_IN_COMMUNITY = 'mha_ban_users_in_community';
	const CAP_ASSIGN_COMMUNITY_MODERATORS = 'mha_assign_community_moderators';

	/**
	 * Global operation caps.
	 */
	const CAP_MANAGE_FORUM_SETTINGS = 'mha_manage_forum_settings';
	const CAP_MANAGE_FORUM_TOOLS = 'mha_manage_forum_tools';
	const CAP_VIEW_GLOBAL_REPORTS = 'mha_view_global_reports';
	const CAP_BAN_USERS_GLOBALLY = 'mha_ban_users_globally';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		// Upgrades are now orchestrated by Plugin_Upgrades.
	}

	/**
	 * Backward-compatible wrapper used during the refactor.
	 *
	 * @return void
	 */
	public static function add_caps() {
		self::register_roles_and_caps();
	}

	/**
	 * Register all roles and capabilities.
	 *
	 * @return void
	 */
	public static function register_roles_and_caps() {
		self::register_roles();
		self::assign_caps_to_roles();
		self::assign_caps_to_member_roles();
		self::assign_caps_to_site_admin_roles();
		update_option( self::OPTION_VERSION, self::VERSION );
	}

	/**
	 * Upgrade roles and capabilities when the schema changes.
	 *
	 * @return void
	 */
	public static function maybe_upgrade_roles() {
		if ( (string) get_option( self::OPTION_VERSION ) === self::VERSION ) {
			return;
		}

		self::register_roles_and_caps();
	}

	/**
	 * Register plugin roles.
	 *
	 * @return void
	 */
	protected static function register_roles() {
		add_role(
			self::ROLE_MODERATOR,
			__( 'Forum Moderator', 'mha-forum' ),
			array(
				'read' => true,
			)
		);

		add_role(
			self::ROLE_COMMUNITY_ADMIN,
			__( 'Community Admin', 'mha-forum' ),
			array(
				'read' => true,
			)
		);
	}

	/**
	 * Assign capabilities to custom roles.
	 *
	 * @return void
	 */
	protected static function assign_caps_to_roles() {
		$moderator = get_role( self::ROLE_MODERATOR );
		if ( $moderator ) {
			foreach ( self::get_moderator_caps() as $cap ) {
				$moderator->add_cap( $cap );
			}
		}

		$community_admin = get_role( self::ROLE_COMMUNITY_ADMIN );
		if ( $community_admin ) {
			foreach ( self::get_community_admin_caps() as $cap ) {
				$community_admin->add_cap( $cap );
			}
		}
	}

	/**
	 * Assign capabilities to default privileged roles.
	 *
	 * @return void
	 */
	protected static function assign_caps_to_site_admin_roles() {
		$roles = array( 'administrator' );

		foreach ( $roles as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}

			foreach ( self::get_all_caps() as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}

	/**
	 * Assign baseline forum participation caps to default member roles.
	 *
	 * @return void
	 */
	protected static function assign_caps_to_member_roles() {
		$roles = apply_filters(
			'mha_forum_member_roles',
			array( 'subscriber', 'contributor', 'author', 'editor' )
		);

		foreach ( $roles as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}

			foreach ( self::get_member_caps() as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}

	/**
	 * Get every custom capability.
	 *
	 * @return array<int, string>
	 */
	public static function get_all_caps() {
		return array_values(
			array_unique(
				array_merge(
					self::get_participation_caps(),
					self::get_own_content_caps(),
					self::get_moderation_caps(),
					self::get_community_caps(),
					self::get_global_caps(),
					self::get_discussion_post_type_caps()
				)
			)
		);
	}

	/**
	 * Get baseline forum caps for normal authenticated members.
	 *
	 * @return array<int, string>
	 */
	public static function get_member_caps() {
		return array_values(
			array_unique(
				array_merge(
					array( 'read' ),
					self::get_participation_caps(),
					self::get_own_content_caps(),
					array( 'read_mha_discussion' )
				)
			)
		);
	}

	/**
	 * Get participation caps.
	 *
	 * @return array<int, string>
	 */
	public static function get_participation_caps() {
		return array(
			self::CAP_CREATE_DISCUSSIONS,
			self::CAP_PUBLISH_OWN_DISCUSSIONS,
			self::CAP_COMMENT,
			self::CAP_VOTE,
			self::CAP_REPORT_CONTENT,
			self::CAP_UPLOAD_DISCUSSION_MEDIA,
		);
	}

	/**
	 * Get own-content caps.
	 *
	 * @return array<int, string>
	 */
	public static function get_own_content_caps() {
		return array(
			self::CAP_EDIT_OWN_DISCUSSIONS,
			self::CAP_DELETE_OWN_DISCUSSIONS,
			self::CAP_EDIT_OWN_COMMENTS,
			self::CAP_DELETE_OWN_COMMENTS,
		);
	}

	/**
	 * Get moderation caps.
	 *
	 * @return array<int, string>
	 */
	public static function get_moderation_caps() {
		return array(
			self::CAP_VIEW_REPORTS,
			self::CAP_MODERATE_DISCUSSIONS,
			self::CAP_MODERATE_COMMENTS,
			self::CAP_APPROVE_DISCUSSIONS,
			self::CAP_REJECT_DISCUSSIONS,
			self::CAP_PIN_DISCUSSIONS,
			self::CAP_LOCK_DISCUSSIONS,
			self::CAP_HIDE_CONTENT,
			self::CAP_SUSPEND_USERS,
		);
	}

	/**
	 * Get community caps.
	 *
	 * @return array<int, string>
	 */
	public static function get_community_caps() {
		return array(
			self::CAP_MANAGE_COMMUNITIES,
			self::CAP_EDIT_COMMUNITY_RULES,
			self::CAP_BAN_USERS_IN_COMMUNITY,
			self::CAP_ASSIGN_COMMUNITY_MODERATORS,
		);
	}

	/**
	 * Get global operation caps.
	 *
	 * @return array<int, string>
	 */
	public static function get_global_caps() {
		return array(
			self::CAP_MANAGE_FORUM_SETTINGS,
			self::CAP_MANAGE_FORUM_TOOLS,
			self::CAP_VIEW_GLOBAL_REPORTS,
			self::CAP_BAN_USERS_GLOBALLY,
		);
	}

	/**
	 * Get discussion CPT capabilities for role assignment.
	 *
	 * @return array<int, string>
	 */
	public static function get_discussion_post_type_caps() {
		return array(
			'read_mha_discussion',
			'read_private_mha_discussions',
			'edit_mha_discussion',
			'edit_mha_discussions',
			'edit_others_mha_discussions',
			'publish_mha_discussions',
			'delete_mha_discussion',
			'delete_mha_discussions',
			'delete_others_mha_discussions',
		);
	}

	/**
	 * Get moderator caps.
	 *
	 * @return array<int, string>
	 */
	public static function get_moderator_caps() {
		return array_values(
			array_unique(
				array_merge(
					array( 'read' ),
					self::get_participation_caps(),
					self::get_own_content_caps(),
					self::get_moderation_caps(),
					self::get_discussion_post_type_caps()
				)
			)
		);
	}

	/**
	 * Get community admin caps.
	 *
	 * @return array<int, string>
	 */
	public static function get_community_admin_caps() {
		return array_values(
			array_unique(
				array_merge(
					self::get_moderator_caps(),
					self::get_community_caps()
				)
			)
		);
	}
}
