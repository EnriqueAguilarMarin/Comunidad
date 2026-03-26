<?php
defined( 'ABSPATH' ) || exit;
$current_order = isset( $_GET['mha_comments'] ) ? sanitize_key( wp_unslash( $_GET['mha_comments'] ) ) : 'best';
$comment_data  = \MHAForum\Includes\Frontend::get_comments_for_post( $post_id, $current_order );
$comments      = $comment_data['top_level'] ?? array();
$children_map  = $comment_data['children_map'] ?? array();
$can_comment   = is_user_logged_in() && \MHAForum\Includes\Permission_Service::can_comment( get_current_user_id(), $post_id );
$current_user  = wp_get_current_user();
$post_removed  = \MHAForum\Includes\Soft_Delete::is_discussion_soft_deleted( $post_id );
$comment_total = (int) get_post_meta( $post_id, 'mha_comment_count', true );
?>
<section class="mha-forum__comments mha-forum__comments--discussion" id="comments">
	<div class="mha-forum__comments-head">
		<div class="mha-forum__comments-title">
			<h3><?php esc_html_e( 'Comentarios', 'mha-forum' ); ?></h3>
			<span class="mha-forum__comments-count <?php echo 0 === $comment_total ? 'mha-forum__comments-count--empty' : ''; ?>"><?php echo esc_html( 0 === $comment_total ? __( 'Sin respuestas todavía', 'mha-forum' ) : sprintf( _n( '%d respuesta', '%d respuestas', $comment_total, 'mha-forum' ), $comment_total ) ); ?></span>
		</div>
		<form method="get" class="mha-forum__comment-sort">
			<label for="mha_comments_sort" class="screen-reader-text"><?php esc_html_e( 'Ordenar comentarios', 'mha-forum' ); ?></label>
			<select id="mha_comments_sort" name="mha_comments" onchange="this.form.submit()">
				<option value="best" <?php selected( $current_order, 'best' ); ?>><?php esc_html_e( 'Mejores', 'mha-forum' ); ?></option>
				<option value="newest" <?php selected( $current_order, 'newest' ); ?>><?php esc_html_e( 'Nuevos', 'mha-forum' ); ?></option>
				<option value="top" <?php selected( $current_order, 'top' ); ?>><?php esc_html_e( 'Más votados', 'mha-forum' ); ?></option>
				<option value="oldest" <?php selected( $current_order, 'oldest' ); ?>><?php esc_html_e( 'Más antiguos', 'mha-forum' ); ?></option>
			</select>
		</form>
	</div>
	<?php if ( $post_removed ) : ?>
		<div class="mha-forum__notice mha-forum__notice--soft"><?php esc_html_e( 'Las respuestas de este hilo quedaron ocultas mientras la moderación revisa la discusión.', 'mha-forum' ); ?></div>
	<?php elseif ( get_post_meta( $post_id, 'mha_locked', true ) ) : ?>
		<div class="mha-forum__notice mha-forum__notice--soft"><?php esc_html_e( 'La discusión está cerrada.', 'mha-forum' ); ?></div>
	<?php endif; ?>

	<div class="mha-forum__thread-shell">
		<div class="mha-forum__comment-list">
			<?php if ( $comments ) : ?>
				<?php foreach ( $comments as $comment ) : ?>
					<?php echo \MHAForum\Includes\Templates::render( 'parts/comment.php', array( 'comment' => $comment, 'children_map' => $children_map, 'depth' => 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			<?php else : ?>
				<div class="mha-forum__empty mha-forum__empty--compact">
					<h3><?php esc_html_e( 'Todavía no hay respuestas', 'mha-forum' ); ?></h3>
					<p><?php esc_html_e( 'Cuando llegue la primera respuesta aparecerá aquí.', 'mha-forum' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! $post_removed && comments_open( $post_id ) && ! get_post_meta( $post_id, 'mha_locked', true ) ) : ?>
		<?php if ( $can_comment ) : ?>
			<div class="mha-forum__comment-composer">
				<div class="mha-forum__comment-composer-head">
					<div class="mha-forum__composer-user">
						<span class="mha-forum__identity-mark mha-forum__identity-mark--composer">
							<?php echo get_avatar( $current_user->ID, 42 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<div class="mha-forum__identity-copy">
							<strong><?php echo esc_html( $current_user->display_name ?: __( 'Tu cuenta', 'mha-forum' ) ); ?></strong>
							<span><?php esc_html_e( 'Añade una respuesta útil y específica.', 'mha-forum' ); ?></span>
						</div>
					</div>
					<div class="mha-forum__composer-prompts">
						<span class="mha-forum__meta-flag"><?php esc_html_e( 'Sé claro', 'mha-forum' ); ?></span>
						<span class="mha-forum__meta-flag"><?php esc_html_e( 'Aporta contexto', 'mha-forum' ); ?></span>
					</div>
				</div>
				<?php comment_form( array( 'title_reply' => '' ), $post_id ); ?>
			</div>
		<?php elseif ( ! is_user_logged_in() ) : ?>
			<div class="mha-forum__notice mha-forum__notice--soft"><?php esc_html_e( 'Inicia sesión para responder.', 'mha-forum' ); ?></div>
		<?php else : ?>
			<div class="mha-forum__notice mha-forum__notice--soft"><?php esc_html_e( 'No puedes responder en esta discusión.', 'mha-forum' ); ?></div>
		<?php endif; ?>
	<?php endif; ?>
</section>
