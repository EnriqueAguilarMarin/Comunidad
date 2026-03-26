<?php
/**
 * Moderation log service.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Moderation_Logs {
	/**
	 * Table suffix.
	 */
	const TABLE_SUFFIX = 'mha_forum_moderation_logs';

	/**
	 * Get table name.
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . self::TABLE_SUFFIX;
	}

	/**
	 * Write a moderation log entry.
	 *
	 * @param string               $action Action key.
	 * @param int                  $actor_user_id Actor user ID.
	 * @param string               $target_type Target type.
	 * @param int                  $target_id Target ID.
	 * @param int                  $target_author_id Target author ID.
	 * @param array<string, mixed> $context Additional context.
	 * @return bool
	 */
	public static function log( $action, $actor_user_id, $target_type, $target_id, $target_author_id = 0, $context = array() ) {
		global $wpdb;

		$action           = sanitize_key( $action );
		$actor_user_id    = absint( $actor_user_id );
		$target_type      = sanitize_key( $target_type );
		$target_id        = absint( $target_id );
		$target_author_id = absint( $target_author_id );

		if ( '' === $action || $actor_user_id <= 0 || '' === $target_type || $target_id <= 0 ) {
			return false;
		}

		$context_json = wp_json_encode( self::sanitize_context( $context ) );
		if ( false === $context_json ) {
			$context_json = '{}';
		}

		return false !== $wpdb->insert(
			self::get_table_name(),
			array(
				'action'           => $action,
				'actor_user_id'    => $actor_user_id,
				'target_type'      => $target_type,
				'target_id'        => $target_id,
				'target_author_id' => $target_author_id,
				'context_json'     => $context_json,
				'created_at'       => current_time( 'mysql', true ),
			),
			array(
				'%s',
				'%d',
				'%s',
				'%d',
				'%d',
				'%s',
				'%s',
			)
		);
	}

	/**
	 * Get recent logs.
	 *
	 * @param int $limit Row limit.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_recent_logs( $limit = 30 ) {
		global $wpdb;

		$limit = max( 1, absint( $limit ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM " . self::get_table_name() . ' ORDER BY created_at DESC LIMIT %d',
				$limit
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Get target author for post/comment/reportable object.
	 *
	 * @param string $target_type Target type.
	 * @param int    $target_id Target ID.
	 * @return int
	 */
	public static function get_target_author_id( $target_type, $target_id ) {
		$target_type = sanitize_key( $target_type );
		$target_id   = absint( $target_id );

		if ( 'post' === $target_type ) {
			$post = get_post( $target_id );
			return $post instanceof \WP_Post ? (int) $post->post_author : 0;
		}

		if ( 'comment' === $target_type ) {
			$comment = get_comment( $target_id );
			return $comment instanceof \WP_Comment ? (int) $comment->user_id : 0;
		}

		return 0;
	}

	/**
	 * Prepare context values.
	 *
	 * @param array<string, mixed> $context Raw context.
	 * @return array<string, mixed>
	 */
	protected static function sanitize_context( $context ) {
		$sanitized = array();

		foreach ( (array) $context as $key => $value ) {
			$key = sanitize_key( (string) $key );
			if ( is_scalar( $value ) || null === $value ) {
				$sanitized[ $key ] = is_string( $value ) ? sanitize_text_field( $value ) : $value;
				continue;
			}

			if ( is_array( $value ) ) {
				$sanitized[ $key ] = array_map(
					static function ( $item ) {
						if ( is_scalar( $item ) || null === $item ) {
							return is_string( $item ) ? sanitize_text_field( $item ) : $item;
						}

						return '';
					},
					$value
				);
			}
		}

		return $sanitized;
	}
}
