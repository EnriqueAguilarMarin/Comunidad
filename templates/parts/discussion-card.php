<?php
defined( 'ABSPATH' ) || exit;
$post      = get_post( $post_id );
$community = wp_get_post_terms( $post_id, 'mha_community' );
$community = ! empty( $community ) ? $community[0] : null;
$tags      = wp_get_post_terms( $post_id, 'mha_tag' );
$author_id = (int) $post->post_author;
$author    = get_userdata( $author_id );
$name      = '';

if ( $author instanceof WP_User ) {
	$name = (string) $author->display_name;
	if ( '' === trim( $name ) || false !== strpos( $name, '@' ) ) {
		$name = (string) $author->nickname;
	}
	if ( '' === trim( $name ) ) {
		$name = (string) $author->user_login;
	}
}

if ( '' === trim( $name ) ) {
	$name = '@usuario';
}

$comment_count = (int) get_post_meta( $post_id, 'mha_comment_count', true );
$can_report    = \MHAForum\Includes\Permission_Service::can_report( get_current_user_id(), 'post', $post_id );
$is_removed    = \MHAForum\Includes\Soft_Delete::is_discussion_soft_deleted( $post );
$is_pinned     = (bool) get_post_meta( $post_id, 'mha_pinned', true );
$is_locked     = (bool) get_post_meta( $post_id, 'mha_locked', true );
$menu_id       = 'mha-forum-post-menu-' . (int) $post_id;
$meta_bits     = array();

if ( $community ) {
	$meta_bits[] = sprintf( 'r/%s', $community->slug );
}

$meta_bits[] = sprintf(
	/* translators: %s is a human-readable relative time. */
	__( 'Hace %s', 'mha-forum' ),
	human_time_diff( get_the_time( 'U', $post ), current_time( 'timestamp' ) )
);

if ( $comment_count > 0 ) {
	$meta_bits[] = sprintf( _n( '%d respuesta', '%d respuestas', $comment_count, 'mha-forum' ), $comment_count );
}
?>
<article class="mha-forum__card mha-forum__card--discussion <?php echo $is_removed ? 'mha-forum__card--removed' : ''; ?>">
	<div class="mha-forum__card-votes">
		<?php echo \MHAForum\Includes\Frontend::render_vote_buttons( 'post', $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
	<div class="mha-forum__card-body">
		<div class="mha-forum__card-topline">
			<div class="mha-forum__card-meta">
				<?php if ( $community ) : ?>
					<a class="mha-forum__community-badge" href="<?php echo esc_url( get_term_link( $community ) ); ?>"><?php echo esc_html( $community->name ); ?></a>
				<?php endif; ?>
				<?php if ( $is_pinned ) : ?>
					<span class="mha-forum__meta-flag"><?php esc_html_e( 'Fijado', 'mha-forum' ); ?></span>
				<?php endif; ?>
				<?php if ( $is_locked ) : ?>
					<span class="mha-forum__meta-flag"><?php esc_html_e( 'Cerrado', 'mha-forum' ); ?></span>
				<?php endif; ?>
				<?php if ( 'pending' === $post->post_status ) : ?>
					<span class="mha-forum__meta-flag"><?php esc_html_e( 'Pendiente', 'mha-forum' ); ?></span>
				<?php endif; ?>
				<?php if ( $is_removed ) : ?>
					<span class="mha-forum__meta-flag"><?php esc_html_e( 'Retirada', 'mha-forum' ); ?></span>
				<?php endif; ?>
			</div>
			<div class="mha-forum__card-actions">
				<button type="button" class="mha-forum__icon-button" data-mha-menu-toggle aria-expanded="false" aria-haspopup="menu" aria-controls="<?php echo esc_attr( $menu_id ); ?>" aria-label="<?php esc_attr_e( 'Más acciones', 'mha-forum' ); ?>">•••</button>
				<div class="mha-forum__context-menu" id="<?php echo esc_attr( $menu_id ); ?>" data-mha-menu role="menu" hidden>
					<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>" role="menuitem"><?php esc_html_e( 'Abrir discusión', 'mha-forum' ); ?></a>
					<?php if ( $can_report ) : ?>
						<button type="button" class="mha-forum__context-action" role="menuitem" data-mha-report data-object-type="post" data-object-id="<?php echo esc_attr( $post_id ); ?>"><?php esc_html_e( 'Reportar', 'mha-forum' ); ?></button>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="mha-forum__card-byline">
			<div class="mha-forum__identity">
				<span class="mha-forum__identity-mark">
					<?php echo get_avatar( $author_id, 34 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
				<span class="mha-forum__identity-copy">
					<strong><?php echo esc_html( $name ); ?></strong>
					<span><?php echo esc_html( implode( ' · ', $meta_bits ) ); ?></span>
				</span>
			</div>
		</div>
		<h3 class="mha-forum__card-title"><a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a></h3>
		<div class="mha-forum__card-excerpt"><?php echo esc_html( $is_removed ? __( 'Esta discusión fue retirada por moderación y ya no aparece en el feed público.', 'mha-forum' ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 32 ) ); ?></div>
		<?php if ( ! empty( $tags ) ) : ?>
			<div class="mha-forum__tag-list" aria-label="<?php esc_attr_e( 'Etiquetas', 'mha-forum' ); ?>">
				<?php foreach ( array_slice( $tags, 0, 3 ) as $tag ) : ?>
					<span class="mha-forum__tag"><?php echo esc_html( $tag->name ); ?></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<div class="mha-forum__card-footer">
			<div class="mha-forum__card-stats">
				<a class="mha-forum__stat-link" href="<?php echo esc_url( get_permalink( $post_id ) . '#comments' ); ?>">
					<?php echo esc_html( 0 === $comment_count ? __( 'Sin respuestas todavía', 'mha-forum' ) : sprintf( _n( '%d comentario', '%d comentarios', $comment_count, 'mha-forum' ), $comment_count ) ); ?>
				</a>
			</div>
			<div class="mha-forum__card-cta">
				<a class="mha-forum__text-link" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php esc_html_e( 'Leer discusión', 'mha-forum' ); ?></a>
			</div>
		</div>
	</div>
</article>
