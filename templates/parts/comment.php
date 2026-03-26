<?php
defined( 'ABSPATH' ) || exit;
$is_soft_deleted = \MHAForum\Includes\Soft_Delete::is_comment_soft_deleted( $comment );
$children_map    = isset( $children_map ) && is_array( $children_map ) ? $children_map : array();
$children        = $children_map[ (int) $comment->comment_ID ] ?? array();
$depth           = isset( $depth ) ? max( 0, absint( $depth ) ) : 0;
$current_user_id = get_current_user_id();
$can_reply       = \MHAForum\Includes\Permission_Service::can_comment( $current_user_id, (int) $comment->comment_post_ID, (int) $comment->comment_ID );
$can_edit        = \MHAForum\Includes\Frontend::can_edit_comment( $comment );
$can_delete      = \MHAForum\Includes\Permission_Service::can_delete_comment( $current_user_id, $comment );
$can_report      = \MHAForum\Includes\Permission_Service::can_report( $current_user_id, 'comment', (int) $comment->comment_ID );
$can_restore     = user_can( $current_user_id, \MHAForum\Includes\Permissions::CAP_MODERATE_COMMENTS );
$reply_count     = count( $children );
$menu_id         = 'mha-forum-comment-menu-' . (int) $comment->comment_ID;
$author_name     = '';

if ( $comment->user_id ) {
	$user = get_userdata( (int) $comment->user_id );
	if ( $user instanceof WP_User ) {
		$author_name = (string) $user->display_name;
		if ( '' === trim( $author_name ) || false !== strpos( $author_name, '@' ) ) {
			$author_name = (string) $user->nickname;
		}
		if ( '' === trim( $author_name ) ) {
			$author_name = (string) $user->user_login;
		}
	}
}

if ( '' === trim( $author_name ) ) {
	$author_name = trim( (string) $comment->comment_author );
}

if ( is_email( $author_name ) || false !== strpos( $author_name, '@' ) ) {
	$author_name = '@usuario';
}

if ( '' === $author_name ) {
	$author_name = __( 'Miembro', 'mha-forum' );
}

$author_initial        = function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $author_name, 0, 1 ) ) : strtoupper( substr( $author_name, 0, 1 ) );
$show_original_content = $is_soft_deleted && $can_restore;

if ( $is_soft_deleted ) {
	$can_reply  = false;
	$can_edit   = false;
	$can_delete = false;
	$can_report = false;
}
?>
<article class="mha-forum__comment mha-forum__comment--depth-<?php echo esc_attr( (string) min( 5, $depth ) ); ?>" id="comment-<?php echo esc_attr( $comment->comment_ID ); ?>">
	<div class="mha-forum__comment-shell">
		<div class="mha-forum__comment-votes">
			<?php echo \MHAForum\Includes\Frontend::render_vote_buttons( 'comment', $comment->comment_ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="mha-forum__comment-main">
			<header class="mha-forum__comment-meta">
				<div class="mha-forum__comment-author">
					<span class="mha-forum__identity-mark mha-forum__identity-mark--comment">
						<?php if ( $comment->user_id || $comment->comment_author_email ) : ?>
							<?php echo get_avatar( $comment->user_id ?: $comment->comment_author_email, 36 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php else : ?>
							<span class="mha-forum__identity-fallback"><?php echo esc_html( $author_initial ); ?></span>
						<?php endif; ?>
					</span>
					<div class="mha-forum__comment-author-meta">
						<strong><?php echo esc_html( $author_name ); ?></strong>
						<span><?php echo esc_html( sprintf( __( 'Hace %s', 'mha-forum' ), human_time_diff( strtotime( $comment->comment_date_gmt ?: $comment->comment_date ), current_time( 'timestamp', true ) ) ) ); ?></span>
					</div>
				</div>
				<div class="mha-forum__comment-meta-actions">
					<?php if ( is_user_logged_in() && ! $is_soft_deleted && ( $can_reply || $can_edit || $can_delete || $can_report ) ) : ?>
						<div class="mha-forum__card-actions">
							<button type="button" class="mha-forum__icon-button" data-mha-menu-toggle aria-expanded="false" aria-haspopup="menu" aria-controls="<?php echo esc_attr( $menu_id ); ?>" aria-label="<?php esc_attr_e( 'Más acciones', 'mha-forum' ); ?>">•••</button>
							<div class="mha-forum__context-menu" id="<?php echo esc_attr( $menu_id ); ?>" data-mha-menu role="menu" hidden>
								<?php if ( $can_reply ) : ?>
									<button type="button" class="mha-forum__context-action mha-forum__reply-toggle" role="menuitem" data-parent-id="<?php echo esc_attr( $comment->comment_ID ); ?>" data-post-id="<?php echo esc_attr( $comment->comment_post_ID ); ?>"><?php esc_html_e( 'Responder', 'mha-forum' ); ?></button>
								<?php endif; ?>
								<?php if ( $can_edit ) : ?>
									<button type="button" class="mha-forum__context-action mha-forum__comment-edit" role="menuitem" data-comment-id="<?php echo esc_attr( $comment->comment_ID ); ?>"><?php esc_html_e( 'Editar', 'mha-forum' ); ?></button>
								<?php endif; ?>
								<?php if ( $can_delete ) : ?>
									<button type="button" class="mha-forum__context-action mha-forum__comment-delete" role="menuitem" data-comment-id="<?php echo esc_attr( $comment->comment_ID ); ?>"><?php esc_html_e( 'Eliminar', 'mha-forum' ); ?></button>
								<?php endif; ?>
								<?php if ( $can_report ) : ?>
									<button type="button" class="mha-forum__context-action" role="menuitem" data-mha-report data-object-type="comment" data-object-id="<?php echo esc_attr( $comment->comment_ID ); ?>"><?php esc_html_e( 'Reportar', 'mha-forum' ); ?></button>
								<?php endif; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</header>
	<?php if ( '0' === (string) $comment->comment_approved ) : ?>
		<div class="mha-forum__comment-state">
			<span class="mha-forum__meta-flag"><?php esc_html_e( 'Pendiente de revisión', 'mha-forum' ); ?></span>
		</div>
	<?php endif; ?>
	<?php if ( $is_soft_deleted ) : ?>
		<div class="mha-forum__comment-state">
			<span class="mha-forum__meta-flag"><?php esc_html_e( 'Comentario retirado por moderación', 'mha-forum' ); ?></span>
		</div>
	<?php endif; ?>
	<div class="mha-forum__comment-content" data-comment-content>
		<?php if ( $show_original_content ) : ?>
			<div class="mha-forum__comment-moderation-copy"><?php esc_html_e( 'Contenido visible solo para revisión del staff.', 'mha-forum' ); ?></div>
			<?php echo wp_kses_post( wpautop( $comment->comment_content ) ); ?>
		<?php elseif ( $is_soft_deleted ) : ?>
			<p><?php esc_html_e( 'Este comentario ya no es visible para la comunidad.', 'mha-forum' ); ?></p>
		<?php else : ?>
			<?php echo wp_kses_post( wpautop( $comment->comment_content ) ); ?>
		<?php endif; ?>
	</div>
	<?php if ( $is_soft_deleted && $can_restore ) : ?>
		<div class="mha-forum__comment-actions">
			<button type="button" class="mha-forum__button mha-forum__button--ghost mha-forum__comment-restore" data-comment-id="<?php echo esc_attr( $comment->comment_ID ); ?>"><?php esc_html_e( 'Restaurar', 'mha-forum' ); ?></button>
		</div>
	<?php endif; ?>
	<?php if ( is_user_logged_in() && ! $is_soft_deleted && ( $can_reply || $can_edit || $can_delete || $can_report ) ) : ?>
		<div class="mha-forum__comment-actions">
			<?php if ( $can_reply ) : ?>
				<button type="button" class="mha-forum__text-button mha-forum__reply-toggle" data-parent-id="<?php echo esc_attr( $comment->comment_ID ); ?>" data-post-id="<?php echo esc_attr( $comment->comment_post_ID ); ?>"><?php esc_html_e( 'Responder', 'mha-forum' ); ?></button>
			<?php endif; ?>
			<?php if ( $reply_count > 0 ) : ?>
				<span class="mha-forum__comment-reply-count"><?php echo esc_html( sprintf( _n( '%d respuesta', '%d respuestas', $reply_count, 'mha-forum' ), $reply_count ) ); ?></span>
			<?php endif; ?>
		</div>
		<?php if ( $can_edit ) : ?>
			<div class="mha-forum__comment-editor" data-comment-editor hidden>
				<textarea rows="4"><?php echo esc_textarea( $comment->comment_content ); ?></textarea>
				<div class="mha-forum__comment-editor-actions">
					<button type="button" class="mha-forum__button mha-forum__comment-save" data-comment-id="<?php echo esc_attr( $comment->comment_ID ); ?>"><?php esc_html_e( 'Guardar', 'mha-forum' ); ?></button>
					<button type="button" class="mha-forum__button mha-forum__button--ghost mha-forum__comment-cancel"><?php esc_html_e( 'Cancelar', 'mha-forum' ); ?></button>
				</div>
			</div>
		<?php endif; ?>
		<?php if ( $can_reply ) : ?>
			<div class="mha-forum__reply-target" data-reply-target="<?php echo esc_attr( $comment->comment_ID ); ?>"></div>
		<?php endif; ?>
	<?php endif; ?>
			<?php if ( $children ) : ?>
				<div class="mha-forum__comment-children" data-comment-branch>
					<?php foreach ( $children as $child ) : ?>
						<?php echo \MHAForum\Includes\Templates::render( 'parts/comment.php', array( 'comment' => $child, 'children_map' => $children_map, 'depth' => $depth + 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</article>
