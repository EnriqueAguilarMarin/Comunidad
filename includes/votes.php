<?php
/**
 * Voting system.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Votes {
	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_insert_comment', array( __CLASS__, 'update_comment_references' ), 10, 2 );
		add_action( 'wp_set_comment_status', array( __CLASS__, 'refresh_post_comment_count' ), 10, 2 );
		add_action( 'deleted_comment', array( __CLASS__, 'refresh_comment_count_from_comment' ) );
	}

	/**
	 * Update comment counts on insert.
	 *
	 * @param int               $comment_id Comment ID.
	 * @param \WP_Comment|array $comment Comment data.
	 * @return void
	 */
	public static function update_comment_references( $comment_id, $comment ) {
		self::refresh_post_comment_count( 'approve', $comment );
	}

	/**
	 * Refresh counts after status change.
	 *
	 * @param string            $new_status Status.
	 * @param \WP_Comment|int   $comment Comment or ID.
	 * @return void
	 */
	public static function refresh_post_comment_count( $new_status, $comment ) {
		$comment = is_object( $comment ) ? $comment : get_comment( $comment );
		if ( ! $comment || 'mha_discussion' !== get_post_type( $comment->comment_post_ID ) ) {
			return;
		}

		$count = get_comments(
			array(
				'post_id' => $comment->comment_post_ID,
				'count'   => true,
				'status'  => 'approve',
			)
		);
		update_post_meta( $comment->comment_post_ID, 'mha_comment_count', absint( $count ) );
		self::update_trending_score( $comment->comment_post_ID );
	}

	/**
	 * Refresh after delete.
	 *
	 * @param int $comment_id Comment ID.
	 * @return void
	 */
	public static function refresh_comment_count_from_comment( $comment_id ) {
		$comment = get_comment( $comment_id );
		if ( $comment ) {
			self::refresh_post_comment_count( 'delete', $comment );
		}
	}

	/**
	 * Save a vote.
	 *
	 * @param int    $user_id User ID.
	 * @param string $object_type post|comment.
	 * @param int    $object_id Object ID.
	 * @param int    $vote_value 1 or -1.
	 * @return array<string, int|string>
	 */
	public static function save_vote( $user_id, $object_type, $object_id, $vote_value ) {
		global $wpdb;

		$validation = self::validate_vote_request( $user_id, $object_type, $object_id, $vote_value );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$table = $wpdb->prefix . 'mha_forum_votes';
		$now   = current_time( 'mysql' );
		$vote  = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT vote_value FROM {$table} WHERE user_id = %d AND object_type = %s AND object_id = %d",
				$user_id,
				$object_type,
				$object_id
			)
		);

		$current_vote = $vote_value;
		if ( $vote === $vote_value ) {
			$wpdb->delete(
				$table,
				array(
					'user_id'     => $user_id,
					'object_type' => $object_type,
					'object_id'   => $object_id,
				),
				array( '%d', '%s', '%d' )
			);
			$current_vote = 0;
		} elseif ( 0 === $vote ) {
			$inserted = $wpdb->insert(
				$table,
				array(
					'user_id'     => $user_id,
					'object_type' => $object_type,
					'object_id'   => $object_id,
					'vote_value'  => $vote_value,
					'created_at'  => $now,
					'updated_at'  => $now,
				),
				array( '%d', '%s', '%d', '%d', '%s', '%s' )
			);

			if ( false === $inserted ) {
				$existing_vote = (int) self::get_user_vote( $user_id, $object_type, $object_id );
				if ( $existing_vote !== $vote_value ) {
					$wpdb->update(
						$table,
						array(
							'vote_value' => $vote_value,
							'updated_at' => $now,
						),
						array(
							'user_id'     => $user_id,
							'object_type' => $object_type,
							'object_id'   => $object_id,
						),
						array( '%d', '%s' ),
						array( '%d', '%s', '%d' )
					);
				}
			}
		} else {
			$wpdb->update(
				$table,
				array(
					'vote_value' => $vote_value,
					'updated_at' => $now,
				),
				array(
					'user_id'     => $user_id,
					'object_type' => $object_type,
					'object_id'   => $object_id,
				),
				array( '%d', '%s' ),
				array( '%d', '%s', '%d' )
			);
		}

		$result                 = self::recalculate_object_score( $object_type, $object_id );
		$result['current_vote'] = $current_vote;
		Anti_Abuse::record_action(
			Anti_Abuse::ACTION_VOTE,
			$user_id,
			array(
				'object_type' => $object_type,
				'object_id'   => $object_id,
			)
		);
		return $result;
	}

	/**
	 * Validate a vote request before writing.
	 *
	 * @param int    $user_id User ID.
	 * @param string $object_type post|comment.
	 * @param int    $object_id Object ID.
	 * @param int    $vote_value Vote value.
	 * @return true|\WP_Error
	 */
	protected static function validate_vote_request( $user_id, $object_type, $object_id, $vote_value ) {
		if ( $user_id <= 0 || ! in_array( $object_type, array( 'post', 'comment' ), true ) || ! in_array( (int) $vote_value, array( -1, 1 ), true ) ) {
			return new \WP_Error( 'mha_invalid_vote', __( 'Solicitud de voto inválida.', 'mha-forum' ) );
		}

		if ( ! Permission_Service::can_vote( $user_id, $object_type, $object_id ) ) {
			return new \WP_Error( 'mha_vote_forbidden', __( 'No puedes votar este contenido.', 'mha-forum' ) );
		}

		$rate_limit = Anti_Abuse::can_vote_now( $user_id, $object_type, $object_id );
		if ( is_wp_error( $rate_limit ) ) {
			return $rate_limit;
		}

		return true;
	}

	/**
	 * Recalculate vote totals.
	 *
	 * @param string $object_type post|comment.
	 * @param int    $object_id Object ID.
	 * @return array<string, int|string>
	 */
	public static function recalculate_object_score( $object_type, $object_id ) {
		global $wpdb;

		if ( ! self::is_valid_vote_target( $object_type, $object_id ) ) {
			return array(
				'upvotes'   => 0,
				'downvotes' => 0,
				'score'     => 0,
			);
		}

		$table = $wpdb->prefix . 'mha_forum_votes';
		$rows  = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					COALESCE(SUM(CASE WHEN vote_value = 1 THEN 1 ELSE 0 END), 0) AS upvotes,
					COALESCE(SUM(CASE WHEN vote_value = -1 THEN 1 ELSE 0 END), 0) AS downvotes,
					COALESCE(SUM(vote_value), 0) AS score
				FROM {$table}
				WHERE object_type = %s AND object_id = %d",
				$object_type,
				$object_id
			),
			ARRAY_A
		);

		$upvotes   = absint( $rows['upvotes'] ?? 0 );
		$downvotes = absint( $rows['downvotes'] ?? 0 );
		$score     = intval( $rows['score'] ?? 0 );

		if ( 'post' === $object_type ) {
			update_post_meta( $object_id, 'mha_upvotes', $upvotes );
			update_post_meta( $object_id, 'mha_downvotes', $downvotes );
			update_post_meta( $object_id, 'mha_score', $score );
			self::update_trending_score( $object_id );

			$post = get_post( $object_id );
			if ( $post instanceof \WP_Post ) {
				self::recalculate_user_karma( (int) $post->post_author );
			}
		} else {
			update_comment_meta( $object_id, 'mha_upvotes', $upvotes );
			update_comment_meta( $object_id, 'mha_downvotes', $downvotes );
			update_comment_meta( $object_id, 'mha_score', $score );

			$comment = get_comment( $object_id );
			if ( $comment instanceof \WP_Comment ) {
				self::recalculate_user_karma( (int) $comment->user_id );
			}
		}

		return array(
			'upvotes'   => $upvotes,
			'downvotes' => $downvotes,
			'score'     => $score,
		);
	}

	/**
	 * Update trending score.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function update_trending_score( $post_id ) {
		$post         = get_post( $post_id );
		$score        = (int) get_post_meta( $post_id, 'mha_score', true );
		$comment_count = (int) get_post_meta( $post_id, 'mha_comment_count', true );
		if ( ! $post ) {
			return;
		}

		$age_hours = max( 1, ( time() - strtotime( $post->post_date_gmt ? $post->post_date_gmt . ' GMT' : $post->post_date ) ) / HOUR_IN_SECONDS );
		$trending  = round( ( $score * 4 + $comment_count * 2 ) / pow( $age_hours + 2, 1.15 ), 4 );
		update_post_meta( $post_id, 'mha_trending', $trending );
	}

	/**
	 * Recalculate user karma.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public static function recalculate_user_karma( $user_id ) {
		if ( ! $user_id ) {
			return;
		}

		$posts = get_posts(
			array(
				'post_type'      => 'mha_discussion',
				'author'         => $user_id,
				'post_status'    => array( 'publish', 'pending' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		$karma = 0;
		foreach ( $posts as $post_id ) {
			$karma += (int) get_post_meta( $post_id, 'mha_score', true );
		}

		$comments = get_comments(
			array(
				'user_id' => $user_id,
				'status'  => 'approve',
			)
		);

		foreach ( $comments as $comment ) {
			$karma += (int) get_comment_meta( $comment->comment_ID, 'mha_score', true );
		}

		update_user_meta( $user_id, 'mha_forum_karma', $karma );
	}

	/**
	 * Get current vote of user.
	 *
	 * @param int    $user_id User ID.
	 * @param string $object_type Object type.
	 * @param int    $object_id Object ID.
	 * @return int
	 */
	public static function get_user_vote( $user_id, $object_type, $object_id ) {
		global $wpdb;

		if ( ! $user_id || ! self::is_valid_vote_target( $object_type, $object_id ) ) {
			return 0;
		}

		$table = $wpdb->prefix . 'mha_forum_votes';
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT vote_value FROM {$table} WHERE user_id = %d AND object_type = %s AND object_id = %d",
				$user_id,
				$object_type,
				$object_id
				)
			);
	}

	/**
	 * Validate the target of a vote.
	 *
	 * @param string $object_type Object type.
	 * @param int    $object_id Object ID.
	 * @return bool
	 */
	protected static function is_valid_vote_target( $object_type, $object_id ) {
		if ( 'post' === $object_type ) {
			$post = get_post( $object_id );
			return $post instanceof \WP_Post && 'mha_discussion' === $post->post_type;
		}

		if ( 'comment' === $object_type ) {
			$comment = get_comment( $object_id );
			return $comment instanceof \WP_Comment && 'mha_discussion' === get_post_type( $comment->comment_post_ID );
		}

		return false;
	}
}
