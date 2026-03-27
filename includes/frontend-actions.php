<?php
/**
 * Frontend form request handlers.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Frontend_Actions {
	/**
	 * Create discussion from frontend form.
	 *
	 * @return void
	 */
	public function handle_create_discussion() {
		if ( empty( $_POST['mha_forum_action'] ) || 'create_discussion' !== $_POST['mha_forum_action'] ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			return;
		}

		check_admin_referer( 'mha_create_discussion', 'mha_create_discussion_nonce' );

		$result = Discussion_Service::create_discussion(
			get_current_user_id(),
			array(
				'title'               => isset( $_POST['mha_title'] ) ? wp_unslash( $_POST['mha_title'] ) : '',
				'content'             => isset( $_POST['mha_content'] ) ? wp_unslash( $_POST['mha_content'] ) : '',
				'community_id'        => isset( $_POST['mha_community'] ) ? absint( $_POST['mha_community'] ) : 0,
				'tags'                => isset( $_POST['mha_tags'] ) ? wp_unslash( $_POST['mha_tags'] ) : '',
				'featured_image_file' => ! empty( $_FILES['mha_featured_image']['name'] ) ? $_FILES['mha_featured_image'] : null,
			)
		);

		if ( is_wp_error( $result ) ) {
			$notice = in_array(
				$result->get_error_code(),
				array( 'mha_invalid_discussion_payload', 'mha_invalid_community' ),
				true
			) ? 'validation_error' : 'save_error';

			if ( 'mha_create_discussion_forbidden' === $result->get_error_code() ) {
				$notice = 'permission_error';
			} elseif ( 0 === strpos( (string) $result->get_error_code(), 'mha_discussion_' ) ) {
				$notice = 'rate_limited';
			}

			wp_safe_redirect( add_query_arg( 'mha_notice', $notice, wp_get_referer() ?: home_url() ) );
			exit;
		}

		wp_safe_redirect(
			'publish' === $result['post_status']
				? get_permalink( $result['post_id'] )
				: add_query_arg( 'mha_notice', 'pending', wp_get_referer() ?: home_url() )
		);
		exit;
	}

	/**
	 * Limited inline comment editing.
	 *
	 * @return void
	 */
	public function handle_comment_edit() {
		if ( empty( $_POST['mha_forum_action'] ) || 'edit_comment' !== $_POST['mha_forum_action'] ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			return;
		}

		if ( ! Settings::get_setting( 'enable_editing', 1 ) ) {
			return;
		}

		check_admin_referer( 'mha_edit_comment', 'mha_edit_comment_nonce' );

		$comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
		$content    = isset( $_POST['comment_content'] ) ? wp_kses_post( wp_unslash( $_POST['comment_content'] ) ) : '';
		$comment    = get_comment( $comment_id );

		if ( ! $comment || ! Permission_Service::can_edit_comment( get_current_user_id(), $comment ) ) {
			return;
		}

		wp_update_comment(
			array(
				'comment_ID'      => $comment_id,
				'comment_content' => $content,
			)
		);
	}
}
