<?php
/**
 * Central permission service for forum actions.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Permission_Service {
	/**
	 * User meta key for trust level.
	 */
	const TRUST_LEVEL_META = 'mha_forum_trust_level';

	/**
	 * User meta key for trust promotion timestamp.
	 */
	const TRUST_PROMOTED_AT_META = 'mha_forum_trust_promoted_at';

	/**
	 * User meta key for trust notes.
	 */
	const TRUST_NOTES_META = 'mha_forum_trust_notes';

	/**
	 * User meta key for temporary suspension.
	 */
	const SUSPENDED_UNTIL_META = 'mha_forum_suspended_until';

	/**
	 * User meta key for global bans.
	 */
	const GLOBAL_BAN_META = 'mha_forum_is_banned_global';

	/**
	 * User meta key for community bans.
	 */
	const COMMUNITY_BANS_META = 'mha_forum_banned_communities';

	/**
	 * Trust level for new members.
	 */
	const TRUST_NEW = 'new_member';

	/**
	 * Trust level for verified members.
	 */
	const TRUST_VERIFIED = 'verified_member';

	/**
	 * Trust level for trusted members.
	 */
	const TRUST_TRUSTED = 'trusted_member';

	/**
	 * Get allowed trust levels.
	 *
	 * @return array<int, string>
	 */
	public static function get_allowed_trust_levels() {
		return array(
			self::TRUST_NEW,
			self::TRUST_VERIFIED,
			self::TRUST_TRUSTED,
		);
	}

	/**
	 * Get the user's trust level.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function get_trust_level( $user_id ) {
		if ( $user_id <= 0 ) {
			return self::TRUST_NEW;
		}

		$level = (string) get_user_meta( $user_id, self::TRUST_LEVEL_META, true );
		if ( ! in_array( $level, self::get_allowed_trust_levels(), true ) ) {
			return self::TRUST_NEW;
		}

		return $level;
	}

	/**
	 * Update the user's trust level.
	 *
	 * @param int    $user_id User ID.
	 * @param string $level Trust level.
	 * @param string $notes Optional notes.
	 * @return bool
	 */
	public static function set_trust_level( $user_id, $level, $notes = '' ) {
		if ( $user_id <= 0 || ! in_array( $level, self::get_allowed_trust_levels(), true ) ) {
			return false;
		}

		update_user_meta( $user_id, self::TRUST_LEVEL_META, $level );
		update_user_meta( $user_id, self::TRUST_PROMOTED_AT_META, current_time( 'mysql', true ) );

		if ( '' !== $notes ) {
			update_user_meta( $user_id, self::TRUST_NOTES_META, sanitize_text_field( $notes ) );
		}

		return true;
	}

	/**
	 * Promote the user if simple initial criteria are met.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function promote_if_eligible( $user_id ) {
		if ( $user_id <= 0 || self::is_staff( $user_id ) ) {
			return false;
		}

		$current_level = self::get_trust_level( $user_id );
		if ( self::TRUST_NEW !== $current_level ) {
			return false;
		}

		$approved_posts = count_user_posts( $user_id, 'mha_discussion', true );
		$approved_comments = (int) get_comments(
			array(
				'user_id' => $user_id,
				'status'  => 'approve',
				'count'   => true,
			)
		);

		if ( $approved_posts >= 3 || $approved_comments >= 10 ) {
			return self::set_trust_level( $user_id, self::TRUST_VERIFIED, 'Auto-promoted by activity.' );
		}

		return false;
	}

	/**
	 * Degrade the user to a lower trust level.
	 *
	 * @param int    $user_id User ID.
	 * @param string $level Trust level.
	 * @param string $notes Optional notes.
	 * @return bool
	 */
	public static function degrade_trust_level( $user_id, $level, $notes = '' ) {
		return self::set_trust_level( $user_id, $level, $notes );
	}

	/**
	 * Check whether the user is staff.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_staff( $user_id ) {
		return self::is_site_admin( $user_id ) || self::is_moderator( $user_id ) || self::is_community_admin( $user_id );
	}

	/**
	 * Check whether the user is a moderator.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_moderator( $user_id ) {
		return user_can( $user_id, Permissions::CAP_MODERATE_DISCUSSIONS );
	}

	/**
	 * Check whether the user is a community admin.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_community_admin( $user_id ) {
		return user_can( $user_id, Permissions::CAP_MANAGE_COMMUNITIES );
	}

	/**
	 * Check whether the user is a site admin.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_site_admin( $user_id ) {
		return user_can( $user_id, 'manage_options' );
	}

	/**
	 * Check whether the user is globally banned.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_globally_banned( $user_id ) {
		return $user_id > 0 && (bool) get_user_meta( $user_id, self::GLOBAL_BAN_META, true );
	}

	/**
	 * Check whether the user is suspended.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_suspended( $user_id ) {
		if ( $user_id <= 0 ) {
			return false;
		}

		$until = get_user_meta( $user_id, self::SUSPENDED_UNTIL_META, true );
		if ( empty( $until ) ) {
			return false;
		}

		$until_ts = is_numeric( $until ) ? (int) $until : strtotime( (string) $until );
		return $until_ts > time();
	}

	/**
	 * Check whether the user is banned in a community.
	 *
	 * @param int $user_id User ID.
	 * @param int $community_id Term ID.
	 * @return bool
	 */
	public static function is_banned_in_community( $user_id, $community_id ) {
		if ( $user_id <= 0 || $community_id <= 0 ) {
			return false;
		}

		$bans = get_user_meta( $user_id, self::COMMUNITY_BANS_META, true );
		$bans = is_array( $bans ) ? array_map( 'absint', $bans ) : array();

		return in_array( (int) $community_id, $bans, true );
	}

	/**
	 * Check whether the user can create discussions.
	 *
	 * @param int $user_id User ID.
	 * @param int $community_id Optional community ID.
	 * @return bool
	 */
	public static function can_create_discussion( $user_id, $community_id = 0 ) {
		if ( $user_id <= 0 || ! user_can( $user_id, Permissions::CAP_CREATE_DISCUSSIONS ) ) {
			return false;
		}

		if ( self::is_globally_banned( $user_id ) || self::is_suspended( $user_id ) ) {
			return false;
		}

		if ( $community_id > 0 && self::is_banned_in_community( $user_id, $community_id ) ) {
			return false;
		}

		if ( $community_id > 0 && ! self::can_view_community( $user_id, $community_id ) ) {
			return false;
		}

		return in_array( self::get_trust_level( $user_id ), self::get_allowed_trust_levels(), true );
	}

	/**
	 * Check whether the user can view a community.
	 *
	 * @param int $user_id User ID.
	 * @param int $community_id Community term ID.
	 * @return bool
	 */
	public static function can_view_community( $user_id, $community_id ) {
		$term = get_term( $community_id, 'mha_community' );
		if ( ! $term || is_wp_error( $term ) ) {
			return false;
		}

		return LearnDash_Access_Service::user_can_view_community( (int) $user_id, $term );
	}

	/**
	 * Check whether the user can view a discussion.
	 *
	 * @param int               $user_id User ID.
	 * @param \WP_Post|int|null $post Discussion post.
	 * @return bool
	 */
	public static function can_view_discussion( $user_id, $post ) {
		$post = $post instanceof \WP_Post ? $post : get_post( $post );
		if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type ) {
			return false;
		}

		$community_ids = wp_get_post_terms( $post->ID, 'mha_community', array( 'fields' => 'ids' ) );
		if ( empty( $community_ids ) ) {
			return true;
		}

		foreach ( $community_ids as $community_id ) {
			if ( ! self::can_view_community( (int) $user_id, (int) $community_id ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Check whether the user can publish discussions directly.
	 *
	 * @param int                  $user_id User ID.
	 * @param \WP_Post|int|null    $post Optional post.
	 * @return bool
	 */
	public static function can_publish_discussion( $user_id, $post = null ) {
		if ( $user_id <= 0 || self::is_globally_banned( $user_id ) || self::is_suspended( $user_id ) ) {
			return false;
		}

		if ( self::is_staff( $user_id ) ) {
			return true;
		}

		if ( ! user_can( $user_id, Permissions::CAP_PUBLISH_OWN_DISCUSSIONS ) ) {
			return false;
		}

		if ( Settings::get_setting( 'require_moderation', 0 ) ) {
			return false;
		}

		return in_array(
			self::get_trust_level( $user_id ),
			array( self::TRUST_VERIFIED, self::TRUST_TRUSTED ),
			true
		);
	}

	/**
	 * Check whether the user can edit a discussion.
	 *
	 * @param int               $user_id User ID.
	 * @param \WP_Post|int|null $post Discussion post.
	 * @return bool
	 */
	public static function can_edit_discussion( $user_id, $post ) {
		$post = $post instanceof \WP_Post ? $post : get_post( $post );
		if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type ) {
			return false;
		}

		if ( self::can_moderate_discussion( $user_id, $post ) ) {
			return true;
		}

		if ( (int) $post->post_author !== (int) $user_id || ! user_can( $user_id, Permissions::CAP_EDIT_OWN_DISCUSSIONS ) ) {
			return false;
		}

		$minutes = (int) Settings::get_setting( 'author_edit_minutes', 15 );
		return self::within_edit_window( $post->post_date_gmt ?: $post->post_date, $minutes );
	}

	/**
	 * Check whether the user can delete a discussion.
	 *
	 * @param int               $user_id User ID.
	 * @param \WP_Post|int|null $post Discussion post.
	 * @return bool
	 */
	public static function can_delete_discussion( $user_id, $post ) {
		$post = $post instanceof \WP_Post ? $post : get_post( $post );
		if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type ) {
			return false;
		}

		if ( self::can_moderate_discussion( $user_id, $post ) ) {
			return true;
		}

		if ( (int) $post->post_author !== (int) $user_id || ! user_can( $user_id, Permissions::CAP_DELETE_OWN_DISCUSSIONS ) ) {
			return false;
		}

		$approved_comments = (int) get_comments(
			array(
				'post_id' => $post->ID,
				'status'  => 'approve',
				'count'   => true,
			)
		);

		return 0 === $approved_comments;
	}

	/**
	 * Check whether the user can comment on a discussion.
	 *
	 * @param int $user_id User ID.
	 * @param int $post_id Discussion ID.
	 * @param int $parent_id Parent comment ID.
	 * @return bool
	 */
	public static function can_comment( $user_id, $post_id, $parent_id = 0 ) {
		$post = get_post( $post_id );
		if ( $user_id <= 0 || ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type ) {
			return false;
		}

		if ( ! self::can_view_discussion( $user_id, $post ) ) {
			return false;
		}

		if ( self::is_globally_banned( $user_id ) || self::is_suspended( $user_id ) || ! user_can( $user_id, Permissions::CAP_COMMENT ) ) {
			return false;
		}

		if ( (bool) get_post_meta( $post_id, 'mha_locked', true ) || ! comments_open( $post_id ) ) {
			return false;
		}

		if ( Soft_Delete::is_discussion_soft_deleted( $post ) ) {
			return false;
		}

		if ( 'publish' !== $post->post_status && ! self::can_moderate_discussion( $user_id, $post ) ) {
			return false;
		}

		if ( $parent_id > 0 ) {
			if ( ! Settings::get_setting( 'enable_threaded', 1 ) ) {
				return false;
			}

			$parent = get_comment( $parent_id );
			if ( ! $parent instanceof \WP_Comment || (int) $parent->comment_post_ID !== (int) $post_id ) {
				return false;
			}

			if ( Soft_Delete::is_comment_soft_deleted( $parent ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Check whether the user can vote on a post/comment.
	 *
	 * @param int    $user_id User ID.
	 * @param string $object_type Object type.
	 * @param int    $object_id Object ID.
	 * @return bool
	 */
	public static function can_vote( $user_id, $object_type, $object_id ) {
		if ( $user_id <= 0 || self::is_globally_banned( $user_id ) || self::is_suspended( $user_id ) || ! user_can( $user_id, Permissions::CAP_VOTE ) ) {
			return false;
		}

		if ( 'post' === $object_type ) {
			$post = get_post( $object_id );
			if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type || 'publish' !== $post->post_status ) {
				return false;
			}

			if ( ! self::can_view_discussion( $user_id, $post ) ) {
				return false;
			}

			if ( Soft_Delete::is_discussion_soft_deleted( $post ) ) {
				return false;
			}

			return (int) $post->post_author !== (int) $user_id;
		}

		if ( 'comment' === $object_type ) {
			$comment = get_comment( $object_id );
			if ( ! $comment instanceof \WP_Comment || 'mha_discussion' !== get_post_type( $comment->comment_post_ID ) ) {
				return false;
			}

			if ( ! self::can_view_discussion( $user_id, (int) $comment->comment_post_ID ) ) {
				return false;
			}

			if ( '1' !== (string) $comment->comment_approved ) {
				return false;
			}

			if ( Soft_Delete::is_comment_soft_deleted( $comment ) ) {
				return false;
			}

			return (int) $comment->user_id !== (int) $user_id;
		}

		return false;
	}

	/**
	 * Check whether the user can report content.
	 *
	 * @param int    $user_id User ID.
	 * @param string $object_type Object type.
	 * @param int    $object_id Object ID.
	 * @return bool
	 */
	public static function can_report( $user_id, $object_type, $object_id ) {
		if ( $user_id <= 0 || self::is_suspended( $user_id ) || ! user_can( $user_id, Permissions::CAP_REPORT_CONTENT ) ) {
			return false;
		}

		if ( 'post' === $object_type ) {
			$post = get_post( $object_id );
			return $post instanceof \WP_Post
				&& 'mha_discussion' === $post->post_type
				&& self::can_view_discussion( $user_id, $post )
				&& ! Soft_Delete::is_discussion_soft_deleted( $post )
				&& (int) $post->post_author !== (int) $user_id;
		}

		if ( 'comment' === $object_type ) {
			$comment = get_comment( $object_id );
			return $comment instanceof \WP_Comment
				&& 'mha_discussion' === get_post_type( $comment->comment_post_ID )
				&& self::can_view_discussion( $user_id, (int) $comment->comment_post_ID )
				&& ! Soft_Delete::is_comment_soft_deleted( $comment )
				&& (int) $comment->user_id !== (int) $user_id;
		}

		return false;
	}

	/**
	 * Check whether the user can moderate a discussion.
	 *
	 * @param int               $user_id User ID.
	 * @param \WP_Post|int|null $post Discussion post.
	 * @return bool
	 */
	public static function can_moderate_discussion( $user_id, $post ) {
		$post = $post instanceof \WP_Post ? $post : get_post( $post );
		if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type ) {
			return false;
		}

		if ( ! user_can( $user_id, Permissions::CAP_MODERATE_DISCUSSIONS ) ) {
			return false;
		}

		$community_ids = wp_get_post_terms( $post->ID, 'mha_community', array( 'fields' => 'ids' ) );
		return self::can_moderate_communities( $user_id, $community_ids );
	}

	/**
	 * Check whether the user can lock a discussion.
	 *
	 * @param int               $user_id User ID.
	 * @param \WP_Post|int|null $post Discussion post.
	 * @return bool
	 */
	public static function can_lock_discussion( $user_id, $post ) {
		return self::can_moderate_discussion( $user_id, $post ) && user_can( $user_id, Permissions::CAP_LOCK_DISCUSSIONS );
	}

	/**
	 * Check whether the user can pin a discussion.
	 *
	 * @param int               $user_id User ID.
	 * @param \WP_Post|int|null $post Discussion post.
	 * @return bool
	 */
	public static function can_pin_discussion( $user_id, $post ) {
		return self::can_moderate_discussion( $user_id, $post ) && user_can( $user_id, Permissions::CAP_PIN_DISCUSSIONS );
	}

	/**
	 * Check whether the user can manage a community.
	 *
	 * @param int $user_id User ID.
	 * @param int $community_id Community term ID.
	 * @return bool
	 */
	public static function can_manage_community( $user_id, $community_id ) {
		$term = get_term( $community_id, 'mha_community' );
		if ( $user_id <= 0 || ! $term || is_wp_error( $term ) ) {
			return false;
		}

		if ( ! user_can( $user_id, Permissions::CAP_MANAGE_COMMUNITIES ) ) {
			return false;
		}

		if ( self::is_site_admin( $user_id ) ) {
			return true;
		}

		return self::is_community_admin( $user_id );
	}

	/**
	 * Check whether the user can edit a comment.
	 *
	 * @param int                  $user_id User ID.
	 * @param \WP_Comment|int|null $comment Comment object or ID.
	 * @return bool
	 */
	public static function can_edit_comment( $user_id, $comment ) {
		$comment = $comment instanceof \WP_Comment ? $comment : get_comment( $comment );
		if ( ! $comment instanceof \WP_Comment || 'mha_discussion' !== get_post_type( $comment->comment_post_ID ) ) {
			return false;
		}

		if ( Soft_Delete::is_comment_soft_deleted( $comment ) ) {
			return false;
		}

		if ( user_can( $user_id, Permissions::CAP_MODERATE_COMMENTS ) ) {
			return true;
		}

		if ( (int) $comment->user_id !== (int) $user_id || ! user_can( $user_id, Permissions::CAP_EDIT_OWN_COMMENTS ) ) {
			return false;
		}

		$minutes = (int) Settings::get_setting( 'author_edit_minutes', 15 );
		return self::within_edit_window( $comment->comment_date_gmt ?: $comment->comment_date, $minutes );
	}

	/**
	 * Check whether the user can delete a comment.
	 *
	 * @param int                  $user_id User ID.
	 * @param \WP_Comment|int|null $comment Comment object or ID.
	 * @return bool
	 */
	public static function can_delete_comment( $user_id, $comment ) {
		$comment = $comment instanceof \WP_Comment ? $comment : get_comment( $comment );
		if ( ! $comment instanceof \WP_Comment || 'mha_discussion' !== get_post_type( $comment->comment_post_ID ) ) {
			return false;
		}

		if ( Soft_Delete::is_comment_soft_deleted( $comment ) ) {
			return user_can( $user_id, Permissions::CAP_MODERATE_COMMENTS );
		}

		if ( user_can( $user_id, Permissions::CAP_MODERATE_COMMENTS ) ) {
			return true;
		}

		return (int) $comment->user_id === (int) $user_id && user_can( $user_id, Permissions::CAP_DELETE_OWN_COMMENTS );
	}

	/**
	 * Check whether the user can moderate all given communities.
	 *
	 * @param int              $user_id User ID.
	 * @param array<int, int>  $community_ids Community IDs.
	 * @return bool
	 */
	protected static function can_moderate_communities( $user_id, $community_ids ) {
		if ( self::is_site_admin( $user_id ) || self::is_moderator( $user_id ) || self::is_community_admin( $user_id ) ) {
			return true;
		}

		return empty( $community_ids );
	}

	/**
	 * Check whether a GMT/local date is still inside the edit window.
	 *
	 * @param string $date_string Date string.
	 * @param int    $minutes Window in minutes.
	 * @return bool
	 */
	protected static function within_edit_window( $date_string, $minutes ) {
		$timestamp = strtotime( (string) $date_string );
		if ( ! $timestamp ) {
			return false;
		}

		return ( time() - $timestamp ) <= max( 1, (int) $minutes ) * MINUTE_IN_SECONDS;
	}
}
