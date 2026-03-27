<?php
/**
 * Frontend comment permissions and datasets.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Frontend_Comments {
	/**
	 * Check if current user can edit comment.
	 *
	 * @param \WP_Comment $comment Comment.
	 * @return bool
	 */
	public static function can_edit_comment( $comment ) {
		if ( ! Settings::get_setting( 'enable_editing', 1 ) ) {
			return false;
		}

		return Permission_Service::can_edit_comment( get_current_user_id(), $comment );
	}

	/**
	 * Check if current user can delete comment.
	 *
	 * @param \WP_Comment $comment Comment object.
	 * @return bool
	 */
	public static function can_delete_comment( $comment ) {
		return Permission_Service::can_delete_comment( get_current_user_id(), $comment );
	}

	/**
	 * Build a threaded comment dataset with one query.
	 *
	 * @param int    $post_id Discussion ID.
	 * @param string $order Sorting key.
	 * @return array<string, mixed>
	 */
	public static function get_comments_for_post( $post_id, $order = 'best' ) {
		static $comment_dataset_cache = array();

		$cache_key = (int) $post_id . ':' . sanitize_key( $order );
		if ( isset( $comment_dataset_cache[ $cache_key ] ) ) {
			return $comment_dataset_cache[ $cache_key ];
		}

		$comments = get_comments(
			array(
				'post_id'                   => $post_id,
				'status'                    => 'approve',
				'orderby'                   => 'comment_date_gmt',
				'order'                     => 'ASC',
				'hierarchical'              => false,
				'update_comment_meta_cache' => false,
			)
		);

		if ( empty( $comments ) ) {
			$comment_dataset_cache[ $cache_key ] = array(
				'top_level'    => array(),
				'children_map' => array(),
				'count'        => 0,
			);
			return $comment_dataset_cache[ $cache_key ];
		}

		$comment_ids = array_map(
			static function ( $comment ) {
				return (int) $comment->comment_ID;
			},
			$comments
		);

		update_meta_cache( 'comment', $comment_ids );

		$children_map = array();
		$score_map    = array();
		$date_map     = array();

		foreach ( $comments as $comment ) {
			$comment_id = (int) $comment->comment_ID;
			$parent_id  = (int) $comment->comment_parent;

			if ( ! isset( $children_map[ $parent_id ] ) ) {
				$children_map[ $parent_id ] = array();
			}

			$children_map[ $parent_id ][] = $comment;
			$score_map[ $comment_id ]     = (int) get_comment_meta( $comment_id, 'mha_score', true );
			$date_map[ $comment_id ]      = strtotime( $comment->comment_date_gmt ?: $comment->comment_date );
		}

		$reply_count_map = array();
		foreach ( $comments as $comment ) {
			$reply_count_map[ (int) $comment->comment_ID ] = isset( $children_map[ (int) $comment->comment_ID ] )
				? count( $children_map[ (int) $comment->comment_ID ] )
				: 0;
		}

		$sort_branch = static function ( $parent_id ) use ( &$sort_branch, &$children_map, $order, $score_map, $date_map, $reply_count_map ) {
			if ( empty( $children_map[ $parent_id ] ) ) {
				return;
			}

			usort(
				$children_map[ $parent_id ],
				static function ( $left, $right ) use ( $order, $score_map, $date_map, $reply_count_map ) {
					$left_id    = (int) $left->comment_ID;
					$right_id   = (int) $right->comment_ID;
					$left_date  = $date_map[ $left_id ] ?? 0;
					$right_date = $date_map[ $right_id ] ?? 0;

					if ( 'oldest' === $order ) {
						return $left_date <=> $right_date;
					}

					if ( 'newest' === $order ) {
						return $right_date <=> $left_date;
					}

					$left_score  = $score_map[ $left_id ] ?? 0;
					$right_score = $score_map[ $right_id ] ?? 0;

					if ( 'best' === $order ) {
						$left_score  += (int) ( $reply_count_map[ $left_id ] ?? 0 );
						$right_score += (int) ( $reply_count_map[ $right_id ] ?? 0 );
					}

					if ( $left_score === $right_score ) {
						return $right_date <=> $left_date;
					}

					return $right_score <=> $left_score;
				}
			);

			foreach ( $children_map[ $parent_id ] as $child_comment ) {
				$sort_branch( (int) $child_comment->comment_ID );
			}
		};

		$sort_branch( 0 );

		$comment_dataset_cache[ $cache_key ] = array(
			'top_level'    => $children_map[0] ?? array(),
			'children_map' => $children_map,
			'count'        => count( $comments ),
		);

		return $comment_dataset_cache[ $cache_key ];
	}

	/**
	 * Get a children map for rendering a threaded comment subtree.
	 *
	 * @param int    $post_id Discussion ID.
	 * @param string $order Sorting key.
	 * @return array<int, array<int, \WP_Comment>>
	 */
	public static function get_comment_children_map( $post_id, $order = 'best' ) {
		$data = self::get_comments_for_post( $post_id, $order );
		return is_array( $data['children_map'] ?? null ) ? $data['children_map'] : array();
	}

	/**
	 * Comment form defaults.
	 *
	 * @param array<string, mixed> $defaults Defaults.
	 * @return array<string, mixed>
	 */
	public function comment_form_defaults( $defaults ) {
		if ( 'mha_discussion' !== get_post_type() ) {
			return $defaults;
		}

		$defaults['class_form']           = trim( ( $defaults['class_form'] ?? '' ) . ' mha-forum__comment-form' );
		$defaults['title_reply']          = __( 'Únete a la discusión', 'mha-forum' );
		$defaults['label_submit']         = __( 'Publicar comentario', 'mha-forum' );
		$defaults['class_submit']         = 'mha-forum__button';
		$defaults['comment_notes_before'] = '';
		$defaults['comment_notes_after']  = '';
		$defaults['logged_in_as']         = '';
		$defaults['submit_field']         = '<div class="mha-forum__comment-submit">%1$s %2$s</div>';
		$defaults['comment_field']        = '<p class="comment-form-comment"><label for="comment" class="screen-reader-text">' . esc_html__( 'Comentario', 'mha-forum' ) . '</label><textarea id="comment" name="comment" cols="45" rows="6" required="required" placeholder="' . esc_attr__( 'Comparte tu opinión, contexto o respuesta…', 'mha-forum' ) . '"></textarea></p>';
		return $defaults;
	}

	/**
	 * Moderate guest comments when discussions require moderation.
	 *
	 * @param int|string $approved Approval value.
	 * @param array      $commentdata Comment data.
	 * @return int|string
	 */
	public function maybe_gate_comment_approval( $approved, $commentdata ) {
		if ( empty( $commentdata['comment_post_ID'] ) || 'mha_discussion' !== get_post_type( (int) $commentdata['comment_post_ID'] ) ) {
			return $approved;
		}

		$user_id = get_current_user_id();
		if ( user_can( $user_id, Permissions::CAP_MODERATE_COMMENTS ) ) {
			return $approved;
		}

		if ( Settings::get_setting( 'require_moderation', 0 ) ) {
			return 0;
		}

		if ( Permission_Service::TRUST_NEW === Permission_Service::get_trust_level( $user_id ) ) {
			return 0;
		}

		return $approved;
	}

	/**
	 * Enforce anti-abuse checks before comment submission.
	 *
	 * @param array<string, mixed> $commentdata Raw comment data.
	 * @return array<string, mixed>
	 */
	public function preprocess_comment_submission( $commentdata ) {
		if ( empty( $commentdata['comment_post_ID'] ) || 'mha_discussion' !== get_post_type( (int) $commentdata['comment_post_ID'] ) ) {
			return $commentdata;
		}

		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return $commentdata;
		}

		if ( ! Permission_Service::can_comment( $user_id, (int) $commentdata['comment_post_ID'], (int) ( $commentdata['comment_parent'] ?? 0 ) ) ) {
			wp_die(
				esc_html__( 'No puedes comentar en esta discusión.', 'mha-forum' ),
				esc_html__( 'Acceso restringido', 'mha-forum' ),
				array( 'response' => 403 )
			);
		}

		$rate_limit = Anti_Abuse::can_comment_now( $user_id, (int) $commentdata['comment_post_ID'] );
		if ( is_wp_error( $rate_limit ) ) {
			wp_die(
				esc_html( $rate_limit->get_error_message() ),
				esc_html__( 'Límite temporal alcanzado', 'mha-forum' ),
				array( 'response' => 429 )
			);
		}

		return $commentdata;
	}

	/**
	 * Record a comment submission after insertion.
	 *
	 * @param int                  $comment_id Comment ID.
	 * @param int|string           $approved Approval flag.
	 * @param array<string, mixed> $commentdata Comment data.
	 * @return void
	 */
	public function record_comment_submission( $comment_id, $approved, $commentdata ) {
		unset( $comment_id, $approved );

		if ( empty( $commentdata['comment_post_ID'] ) || 'mha_discussion' !== get_post_type( (int) $commentdata['comment_post_ID'] ) ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return;
		}

		Anti_Abuse::record_action(
			Anti_Abuse::ACTION_COMMENT,
			$user_id,
			array(
				'post_id' => (int) $commentdata['comment_post_ID'],
			)
		);
	}
}
