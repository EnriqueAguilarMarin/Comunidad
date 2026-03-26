<?php
/**
 * AJAX endpoints.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Ajax {
	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_ajax_mha_forum_vote', array( $this, 'vote' ) );
		add_action( 'wp_ajax_nopriv_mha_forum_vote', array( $this, 'vote_denied' ) );
		add_action( 'wp_ajax_mha_forum_filter', array( $this, 'filter' ) );
		add_action( 'wp_ajax_nopriv_mha_forum_filter', array( $this, 'filter' ) );
		add_action( 'wp_ajax_mha_forum_comment_form', array( $this, 'comment_form' ) );
		add_action( 'wp_ajax_mha_forum_comment_update', array( $this, 'comment_update' ) );
		add_action( 'wp_ajax_mha_forum_comment_delete', array( $this, 'comment_delete' ) );
		add_action( 'wp_ajax_mha_forum_comment_restore', array( $this, 'comment_restore' ) );
		add_action( 'wp_ajax_mha_forum_report', array( $this, 'report' ) );
		add_action( 'wp_ajax_mha_forum_discussion_flag', array( $this, 'discussion_flag' ) );
		add_action( 'wp_ajax_mha_forum_discussion_moderate', array( $this, 'discussion_moderate' ) );
	}

	/**
	 * Handle votes.
	 *
	 * @return void
	 */
	public function vote() {
		check_ajax_referer( 'mha_forum_nonce', 'nonce' );

		if ( ! is_user_logged_in() || ! Settings::get_setting( 'enable_votes', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'Acción no permitida.', 'mha-forum' ) ), 403 );
		}

		$object_type = isset( $_POST['object_type'] ) ? sanitize_key( wp_unslash( $_POST['object_type'] ) ) : '';
		$object_id   = isset( $_POST['object_id'] ) ? absint( $_POST['object_id'] ) : 0;
		$vote_value  = isset( $_POST['vote_value'] ) ? (int) $_POST['vote_value'] : 0;

		if ( ! in_array( $object_type, array( 'post', 'comment' ), true ) || ! in_array( $vote_value, array( -1, 1 ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Solicitud inválida.', 'mha-forum' ) ), 400 );
		}

		if ( ! Permission_Service::can_vote( get_current_user_id(), $object_type, $object_id ) ) {
			wp_send_json_error( array( 'message' => __( 'No puedes votar este contenido.', 'mha-forum' ) ), 403 );
		}

		$result = Votes::save_vote( get_current_user_id(), $object_type, $object_id, $vote_value );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 403 );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Deny guest vote.
	 *
	 * @return void
	 */
	public function vote_denied() {
		wp_send_json_error( array( 'message' => __( 'Necesitas iniciar sesión para votar.', 'mha-forum' ) ), 403 );
	}

	/**
	 * Filter feed by AJAX.
	 *
	 * @return void
	 */
	public function filter() {
		check_ajax_referer( 'mha_forum_nonce', 'nonce' );

		$args = array(
			'mha_order' => isset( $_POST['order'] ) ? sanitize_key( wp_unslash( $_POST['order'] ) ) : 'recent',
			'mha_page'  => isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1,
		);

		if ( ! empty( $_POST['community'] ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'mha_community',
					'field'    => 'slug',
					'terms'    => sanitize_title( wp_unslash( $_POST['community'] ) ),
				),
			);
		}

		if ( ! empty( $_POST['search'] ) ) {
			$args['s'] = sanitize_text_field( wp_unslash( $_POST['search'] ) );
		}

		$html = Frontend::render_feed( $args );
		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * Return a reply form.
	 *
	 * @return void
	 */
	public function comment_form() {
		check_ajax_referer( 'mha_forum_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Necesitas iniciar sesión para responder.', 'mha-forum' ) ), 403 );
		}

		$post_id    = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$parent_id  = isset( $_POST['parent_id'] ) ? absint( $_POST['parent_id'] ) : 0;

		if ( ! Permission_Service::can_comment( get_current_user_id(), $post_id, $parent_id ) ) {
			wp_send_json_error( array( 'message' => __( 'No puedes responder en esta discusión.', 'mha-forum' ) ), 403 );
		}

		ob_start();
		comment_form(
			array(
				'title_reply'          => __( 'Responder comentario', 'mha-forum' ),
				'label_submit'         => __( 'Responder', 'mha-forum' ),
				'comment_notes_before' => '',
				'comment_notes_after'  => '',
			),
			$post_id
		);
		$html = ob_get_clean();

		wp_send_json_success(
			array(
				'html'      => $html,
				'parent_id' => $parent_id,
			)
		);
	}

	/**
	 * Update a comment by AJAX.
	 *
	 * @return void
	 */
	public function comment_update() {
		check_ajax_referer( 'mha_forum_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Necesitas iniciar sesión.', 'mha-forum' ) ), 403 );
		}

		if ( ! Settings::get_setting( 'enable_editing', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'La edición frontend está deshabilitada.', 'mha-forum' ) ), 403 );
		}

		$comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
		$content    = isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '';
		$comment    = get_comment( $comment_id );

		if ( ! $comment || ! Permission_Service::can_edit_comment( get_current_user_id(), $comment ) ) {
			wp_send_json_error( array( 'message' => __( 'No puedes editar este comentario.', 'mha-forum' ) ), 403 );
		}

		wp_update_comment(
			array(
				'comment_ID'      => $comment_id,
				'comment_content' => $content,
			)
		);

		$comment = get_comment( $comment_id );
		wp_send_json_success(
			array(
				'html' => wpautop( wp_kses_post( $comment->comment_content ) ),
			)
		);
	}

	/**
	 * Delete a comment by AJAX.
	 *
	 * @return void
	 */
	public function comment_delete() {
		check_ajax_referer( 'mha_forum_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Necesitas iniciar sesión.', 'mha-forum' ) ), 403 );
		}

		$comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
		$comment    = get_comment( $comment_id );

		if ( ! $comment || ! Permission_Service::can_delete_comment( get_current_user_id(), $comment ) ) {
			wp_send_json_error( array( 'message' => __( 'No puedes borrar este comentario.', 'mha-forum' ) ), 403 );
		}

		$actor_user_id = get_current_user_id();
		$is_moderation = user_can( $actor_user_id, Permissions::CAP_MODERATE_COMMENTS ) || (int) $comment->user_id !== $actor_user_id;

		if ( $is_moderation ) {
			if ( ! Soft_Delete::soft_delete_comment( $comment_id, $actor_user_id, array( 'source' => 'ajax' ) ) ) {
				wp_send_json_error( array( 'message' => __( 'No fue posible retirar este comentario.', 'mha-forum' ) ), 400 );
			}

			$updated_comment = get_comment( $comment_id );

			wp_send_json_success(
				array(
					'comment_id'   => $comment_id,
					'soft_deleted' => true,
					'html'         => Templates::render(
						'parts/comment.php',
						array(
							'comment'      => $updated_comment,
							'children_map' => Frontend::get_comment_children_map( (int) $updated_comment->comment_post_ID ),
						)
					),
				)
			);
		}

		wp_delete_comment( $comment_id, true );
		Soft_Delete::recount_discussion_comments( (int) $comment->comment_post_ID );

		wp_send_json_success(
			array(
				'comment_id'   => $comment_id,
				'soft_deleted' => false,
			)
		);
	}

	/**
	 * Restore a soft-deleted comment by AJAX.
	 *
	 * @return void
	 */
	public function comment_restore() {
		check_ajax_referer( 'mha_forum_nonce', 'nonce' );

		if ( ! is_user_logged_in() || ! user_can( get_current_user_id(), Permissions::CAP_MODERATE_COMMENTS ) ) {
			wp_send_json_error( array( 'message' => __( 'Acción no permitida.', 'mha-forum' ) ), 403 );
		}

		$comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
		$comment    = get_comment( $comment_id );

		if ( ! $comment || ! Soft_Delete::is_comment_soft_deleted( $comment ) ) {
			wp_send_json_error( array( 'message' => __( 'Comentario inválido.', 'mha-forum' ) ), 400 );
		}

		if ( ! Soft_Delete::restore_comment( $comment_id, get_current_user_id(), array( 'source' => 'ajax' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'No fue posible restaurar el comentario.', 'mha-forum' ) ), 400 );
		}

		$restored_comment = get_comment( $comment_id );
		wp_send_json_success(
			array(
				'comment_id' => $comment_id,
				'html'       => Templates::render(
					'parts/comment.php',
					array(
						'comment'      => $restored_comment,
						'children_map' => Frontend::get_comment_children_map( (int) $restored_comment->comment_post_ID ),
					)
				),
			)
		);
	}

	/**
	 * Report content by AJAX.
	 *
	 * @return void
	 */
	public function report() {
		check_ajax_referer( 'mha_forum_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Necesitas iniciar sesión para reportar.', 'mha-forum' ) ), 403 );
		}

		$object_type = isset( $_POST['object_type'] ) ? sanitize_key( wp_unslash( $_POST['object_type'] ) ) : '';
		$object_id   = isset( $_POST['object_id'] ) ? absint( $_POST['object_id'] ) : 0;
		$reason      = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
		$details     = isset( $_POST['details'] ) ? sanitize_textarea_field( wp_unslash( $_POST['details'] ) ) : '';

		$result = Reporting::submit_report( get_current_user_id(), $object_type, $object_id, $reason, $details );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'report_id' => (int) $result['id'],
				'status'    => (string) $result['status'],
				'message'   => __( 'Reporte enviado.', 'mha-forum' ),
			)
		);
	}

	/**
	 * Toggle pinned/locked discussion flags.
	 *
	 * @return void
	 */
	public function discussion_flag() {
		check_ajax_referer( 'mha_forum_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$flag    = isset( $_POST['flag'] ) ? sanitize_key( wp_unslash( $_POST['flag'] ) ) : '';

		if ( ! in_array( $flag, array( 'mha_pinned', 'mha_locked' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Acción no permitida.', 'mha-forum' ) ), 403 );
		}

		$allowed = 'mha_pinned' === $flag
			? Permission_Service::can_pin_discussion( get_current_user_id(), $post_id )
			: Permission_Service::can_lock_discussion( get_current_user_id(), $post_id );

		if ( ! $allowed ) {
			wp_send_json_error( array( 'message' => __( 'Acción no permitida.', 'mha-forum' ) ), 403 );
		}

		$current = (int) get_post_meta( $post_id, $flag, true );
		$updated = $current ? 0 : 1;
		update_post_meta( $post_id, $flag, $updated );

		$action = 'mha_pinned' === $flag
			? ( $updated ? 'discussion_pinned' : 'discussion_unpinned' )
			: ( $updated ? 'discussion_locked' : 'discussion_unlocked' );

		Moderation_Logs::log(
			$action,
			get_current_user_id(),
			'post',
			$post_id,
			Moderation_Logs::get_target_author_id( 'post', $post_id ),
			array(
				'flag'  => $flag,
				'value' => $updated,
			)
		);

		wp_send_json_success(
			array(
				'flag'  => $flag,
				'value' => $updated,
			)
		);
	}

	/**
	 * Moderate discussion status.
	 *
	 * @return void
	 */
	public function discussion_moderate() {
		check_ajax_referer( 'mha_forum_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$action  = isset( $_POST['moderation_action'] ) ? sanitize_key( wp_unslash( $_POST['moderation_action'] ) ) : '';

		if ( ! Permission_Service::can_moderate_discussion( get_current_user_id(), $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Acción no permitida.', 'mha-forum' ) ), 403 );
		}

		if ( 'approve' === $action ) {
			if ( ! user_can( get_current_user_id(), Permissions::CAP_APPROVE_DISCUSSIONS ) ) {
				wp_send_json_error( array( 'message' => __( 'No puedes aprobar discusiones.', 'mha-forum' ) ), 403 );
			}

			wp_update_post(
				array(
					'ID'          => $post_id,
					'post_status' => 'publish',
				)
			);

			Moderation_Logs::log(
				'discussion_approved',
				get_current_user_id(),
				'post',
				$post_id,
				Moderation_Logs::get_target_author_id( 'post', $post_id ),
				array(
					'new_status' => 'publish',
				)
			);
		} elseif ( 'reject' === $action ) {
			if ( ! user_can( get_current_user_id(), Permissions::CAP_REJECT_DISCUSSIONS ) ) {
				wp_send_json_error( array( 'message' => __( 'No puedes rechazar discusiones.', 'mha-forum' ) ), 403 );
			}

			wp_update_post(
				array(
					'ID'          => $post_id,
					'post_status' => 'draft',
				)
			);

			Moderation_Logs::log(
				'discussion_rejected',
				get_current_user_id(),
				'post',
				$post_id,
				Moderation_Logs::get_target_author_id( 'post', $post_id ),
				array(
					'new_status' => 'draft',
				)
			);
		} elseif ( 'remove' === $action ) {
			if ( ! user_can( get_current_user_id(), Permissions::CAP_HIDE_CONTENT ) ) {
				wp_send_json_error( array( 'message' => __( 'No puedes retirar discusiones.', 'mha-forum' ) ), 403 );
			}

			if ( ! Soft_Delete::soft_delete_discussion( $post_id, get_current_user_id(), array( 'source' => 'ajax' ) ) ) {
				wp_send_json_error( array( 'message' => __( 'No fue posible retirar la discusión.', 'mha-forum' ) ), 400 );
			}
		} elseif ( 'restore' === $action ) {
			if ( ! user_can( get_current_user_id(), Permissions::CAP_HIDE_CONTENT ) ) {
				wp_send_json_error( array( 'message' => __( 'No puedes restaurar discusiones.', 'mha-forum' ) ), 403 );
			}

			if ( ! Soft_Delete::restore_discussion( $post_id, get_current_user_id(), array( 'source' => 'ajax' ) ) ) {
				wp_send_json_error( array( 'message' => __( 'No fue posible restaurar la discusión.', 'mha-forum' ) ), 400 );
			}
		} else {
			wp_send_json_error( array( 'message' => __( 'Acción inválida.', 'mha-forum' ) ), 400 );
		}

		wp_send_json_success(
			array(
				'status'       => get_post_status( $post_id ),
				'soft_deleted' => Soft_Delete::is_discussion_soft_deleted( $post_id ),
				'action'       => $action,
			)
		);
	}
}
