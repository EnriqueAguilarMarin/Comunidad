<?php
/**
 * Soft delete helpers for discussions and comments.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Soft_Delete {
	/**
	 * Discussion meta flag.
	 */
	const DISCUSSION_FLAG = 'mha_soft_deleted';

	/**
	 * Comment meta flag.
	 */
	const COMMENT_FLAG = 'mha_soft_deleted';

	/**
	 * Check if discussion is soft deleted.
	 *
	 * @param \WP_Post|int|null $post Post object or id.
	 * @return bool
	 */
	public static function is_discussion_soft_deleted( $post ) {
		$post = $post instanceof \WP_Post ? $post : get_post( $post );

		return $post instanceof \WP_Post && 'mha_discussion' === $post->post_type && (bool) get_post_meta( $post->ID, self::DISCUSSION_FLAG, true );
	}

	/**
	 * Soft delete discussion.
	 *
	 * @param int                  $post_id Post id.
	 * @param int                  $actor_user_id Actor user id.
	 * @param array<string, mixed> $context Context.
	 * @return bool
	 */
	public static function soft_delete_discussion( $post_id, $actor_user_id, $context = array() ) {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type || self::is_discussion_soft_deleted( $post ) ) {
			return false;
		}

		update_post_meta( $post_id, self::DISCUSSION_FLAG, 1 );
		update_post_meta( $post_id, 'mha_soft_deleted_by', absint( $actor_user_id ) );
		update_post_meta( $post_id, 'mha_soft_deleted_at', current_time( 'mysql', true ) );

		Moderation_Logs::log(
			'discussion_soft_deleted',
			$actor_user_id,
			'post',
			$post_id,
			(int) $post->post_author,
			$context
		);

		return true;
	}

	/**
	 * Restore discussion from soft delete.
	 *
	 * @param int                  $post_id Post id.
	 * @param int                  $actor_user_id Actor user id.
	 * @param array<string, mixed> $context Context.
	 * @return bool
	 */
	public static function restore_discussion( $post_id, $actor_user_id, $context = array() ) {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type || ! self::is_discussion_soft_deleted( $post ) ) {
			return false;
		}

		delete_post_meta( $post_id, self::DISCUSSION_FLAG );
		delete_post_meta( $post_id, 'mha_soft_deleted_by' );
		delete_post_meta( $post_id, 'mha_soft_deleted_at' );

		Moderation_Logs::log(
			'discussion_restored',
			$actor_user_id,
			'post',
			$post_id,
			(int) $post->post_author,
			$context
		);

		return true;
	}

	/**
	 * Check if comment is soft deleted.
	 *
	 * @param \WP_Comment|int|null $comment Comment object or id.
	 * @return bool
	 */
	public static function is_comment_soft_deleted( $comment ) {
		$comment = $comment instanceof \WP_Comment ? $comment : get_comment( $comment );

		return $comment instanceof \WP_Comment && (bool) get_comment_meta( $comment->comment_ID, self::COMMENT_FLAG, true );
	}

	/**
	 * Soft delete comment.
	 *
	 * @param int                  $comment_id Comment id.
	 * @param int                  $actor_user_id Actor id.
	 * @param array<string, mixed> $context Context.
	 * @return bool
	 */
	public static function soft_delete_comment( $comment_id, $actor_user_id, $context = array() ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment instanceof \WP_Comment || self::is_comment_soft_deleted( $comment ) ) {
			return false;
		}

		update_comment_meta( $comment_id, self::COMMENT_FLAG, 1 );
		update_comment_meta( $comment_id, 'mha_soft_deleted_by', absint( $actor_user_id ) );
		update_comment_meta( $comment_id, 'mha_soft_deleted_at', current_time( 'mysql', true ) );
		self::recount_discussion_comments( (int) $comment->comment_post_ID );

		Moderation_Logs::log(
			'comment_soft_deleted',
			$actor_user_id,
			'comment',
			$comment_id,
			(int) $comment->user_id,
			array_merge(
				array(
					'post_id' => (int) $comment->comment_post_ID,
				),
				$context
			)
		);

		return true;
	}

	/**
	 * Restore comment.
	 *
	 * @param int                  $comment_id Comment id.
	 * @param int                  $actor_user_id Actor id.
	 * @param array<string, mixed> $context Context.
	 * @return bool
	 */
	public static function restore_comment( $comment_id, $actor_user_id, $context = array() ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment instanceof \WP_Comment || ! self::is_comment_soft_deleted( $comment ) ) {
			return false;
		}

		delete_comment_meta( $comment_id, self::COMMENT_FLAG );
		delete_comment_meta( $comment_id, 'mha_soft_deleted_by' );
		delete_comment_meta( $comment_id, 'mha_soft_deleted_at' );
		self::recount_discussion_comments( (int) $comment->comment_post_ID );

		Moderation_Logs::log(
			'comment_restored',
			$actor_user_id,
			'comment',
			$comment_id,
			(int) $comment->user_id,
			array_merge(
				array(
					'post_id' => (int) $comment->comment_post_ID,
				),
				$context
			)
		);

		return true;
	}

	/**
	 * Recount visible comments for a discussion.
	 *
	 * @param int $post_id Discussion id.
	 * @return void
	 */
	public static function recount_discussion_comments( $post_id ) {
		$post_id = absint( $post_id );
		if ( $post_id <= 0 ) {
			return;
		}

		$total = (int) get_comments(
			array(
				'post_id' => $post_id,
				'status'  => 'approve',
				'count'   => true,
			)
		);

		$removed = (int) get_comments(
			array(
				'post_id'    => $post_id,
				'status'     => 'approve',
				'count'      => true,
				'meta_key'   => self::COMMENT_FLAG,
				'meta_value' => 1,
			)
		);

		update_post_meta( $post_id, 'mha_comment_count', max( 0, $total - $removed ) );
	}
}
