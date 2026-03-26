<?php defined( 'ABSPATH' ) || exit; ?>
<?php
$current_user_id  = get_current_user_id();
$is_soft_deleted  = \MHAForum\Includes\Soft_Delete::is_discussion_soft_deleted( $post );
$can_moderate     = \MHAForum\Includes\Permission_Service::can_moderate_discussion( $current_user_id, $post );
$can_pin          = \MHAForum\Includes\Permission_Service::can_pin_discussion( $current_user_id, $post );
$can_lock         = \MHAForum\Includes\Permission_Service::can_lock_discussion( $current_user_id, $post );
$can_hide         = $can_moderate && user_can( $current_user_id, \MHAForum\Includes\Permissions::CAP_HIDE_CONTENT );
$can_approve      = $can_moderate && user_can( $current_user_id, \MHAForum\Includes\Permissions::CAP_APPROVE_DISCUSSIONS );
$can_reject       = $can_moderate && user_can( $current_user_id, \MHAForum\Includes\Permissions::CAP_REJECT_DISCUSSIONS );
$show_public_body = ! $is_soft_deleted || $can_moderate;
$communities      = wp_get_post_terms( $post->ID, 'mha_community' );
$community        = ! empty( $communities ) ? $communities[0] : null;
$community_meta   = $community ? get_term_meta( $community->term_id, 'mha_community_meta', true ) : array();
$community_meta   = is_array( $community_meta ) ? $community_meta : array();
$tags             = wp_get_post_terms( $post->ID, 'mha_tag' );
$comment_total    = (int) get_post_meta( $post->ID, 'mha_comment_count', true );
$score            = (int) get_post_meta( $post->ID, 'mha_score', true );
$show_sidebar     = \MHAForum\Includes\Settings::show_sidebar() && $community;
$can_report       = \MHAForum\Includes\Permission_Service::can_report( $current_user_id, 'post', $post->ID );
$menu_id          = 'mha-forum-single-post-menu-' . (int) $post->ID;
$author           = get_userdata( (int) $post->post_author );
$author_name      = $author instanceof WP_User ? ( $author->display_name ?: $author->nickname ?: $author->user_login ) : __( 'Miembro', 'mha-forum' );
$notice           = isset( $_GET['mha_notice'] ) ? sanitize_key( wp_unslash( $_GET['mha_notice'] ) ) : '';
?>
<section class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_page_wrapper_classes( 'single' ) . ' mha-forum-view mha-forum-view--discussion' ); ?>">
	<div class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_page_inner_classes() ); ?>">
		<article class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_shell_classes( 'mha-forum__single' ) . ' mha-forum-shell--discussion' ); ?>">
	<?php if ( $is_soft_deleted ) : ?>
		<div class="mha-forum__notice mha-forum__notice--soft">
			<?php if ( $can_moderate ) : ?>
				<?php esc_html_e( 'Esta discusión fue retirada por moderación. Sigue visible aquí para revisión del staff y puede restaurarse.', 'mha-forum' ); ?>
			<?php else : ?>
				<?php esc_html_e( 'Esta discusión fue retirada por moderación.', 'mha-forum' ); ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<header class="mha-forum__discussion-header">
		<div class="mha-forum__discussion-votes">
			<?php echo \MHAForum\Includes\Frontend::render_vote_buttons( 'post', $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="mha-forum__discussion-main">
			<div class="mha-forum__discussion-topline">
				<div class="mha-forum__discussion-meta">
					<?php if ( $community ) : ?>
						<a class="mha-forum__community-badge" href="<?php echo esc_url( get_term_link( $community ) ); ?>"><?php echo esc_html( $community->name ); ?></a>
					<?php endif; ?>
					<?php if ( get_post_meta( $post->ID, 'mha_pinned', true ) ) : ?>
						<span class="mha-forum__meta-flag"><?php esc_html_e( 'Fijado', 'mha-forum' ); ?></span>
					<?php endif; ?>
					<?php if ( get_post_meta( $post->ID, 'mha_locked', true ) ) : ?>
						<span class="mha-forum__meta-flag"><?php esc_html_e( 'Cerrado', 'mha-forum' ); ?></span>
					<?php endif; ?>
					<?php if ( 'pending' === $post->post_status ) : ?>
						<span class="mha-forum__meta-flag"><?php esc_html_e( 'Pendiente', 'mha-forum' ); ?></span>
					<?php endif; ?>
				</div>
				<div class="mha-forum__card-actions">
					<button type="button" class="mha-forum__icon-button" data-mha-menu-toggle aria-expanded="false" aria-haspopup="menu" aria-controls="<?php echo esc_attr( $menu_id ); ?>" aria-label="<?php esc_attr_e( 'Más acciones', 'mha-forum' ); ?>">•••</button>
					<div class="mha-forum__context-menu" id="<?php echo esc_attr( $menu_id ); ?>" data-mha-menu role="menu" hidden>
						<a href="<?php echo esc_url( get_permalink( $post->ID ) . '#comments' ); ?>" role="menuitem"><?php esc_html_e( 'Ir a comentarios', 'mha-forum' ); ?></a>
						<?php if ( $can_report ) : ?>
							<button type="button" class="mha-forum__context-action" role="menuitem" data-mha-report data-object-type="post" data-object-id="<?php echo esc_attr( $post->ID ); ?>"><?php esc_html_e( 'Reportar', 'mha-forum' ); ?></button>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<h1 class="mha-forum__discussion-title"><?php echo esc_html( get_the_title( $post ) ); ?></h1>
			<div class="mha-forum__discussion-subline">
				<div class="mha-forum__identity">
					<span class="mha-forum__identity-mark">
						<?php echo get_avatar( (int) $post->post_author, 36 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<span class="mha-forum__identity-copy">
						<strong><?php echo esc_html( $author_name ); ?></strong>
						<span><?php echo esc_html( sprintf( __( 'Publicado hace %s', 'mha-forum' ), human_time_diff( get_the_time( 'U', $post ), current_time( 'timestamp' ) ) ) ); ?></span>
					</span>
				</div>
				<div class="mha-forum__discussion-stats">
					<span><?php echo esc_html( sprintf( _n( '%d comentario', '%d comentarios', $comment_total, 'mha-forum' ), $comment_total ) ); ?></span>
					<span><?php echo esc_html( sprintf( _n( '%d punto', '%d puntos', max( 0, $score ), 'mha-forum' ), max( 0, $score ) ) ); ?></span>
				</div>
			</div>
			<?php if ( ! empty( $tags ) ) : ?>
				<div class="mha-forum__tag-list" aria-label="<?php esc_attr_e( 'Etiquetas', 'mha-forum' ); ?>">
					<?php foreach ( $tags as $tag ) : ?>
						<span class="mha-forum__tag"><?php echo esc_html( $tag->name ); ?></span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</header>
	<?php if ( $can_pin || $can_lock || $can_hide || ( 'pending' === $post->post_status && ( $can_approve || $can_reject ) ) ) : ?>
		<div class="mha-forum__moderation-bar" data-mha-moderation data-post-id="<?php echo esc_attr( $post->ID ); ?>">
			<div class="mha-forum__moderation-label">
				<strong><?php esc_html_e( 'Herramientas de staff', 'mha-forum' ); ?></strong>
			</div>
			<?php if ( $can_pin ) : ?>
				<button type="button" class="mha-forum__button mha-forum__button--ghost mha-forum__button--moderation" data-flag="mha_pinned"><?php echo get_post_meta( $post->ID, 'mha_pinned', true ) ? esc_html__( 'Desfijar', 'mha-forum' ) : esc_html__( 'Fijar', 'mha-forum' ); ?></button>
			<?php endif; ?>
			<?php if ( $can_lock ) : ?>
				<button type="button" class="mha-forum__button mha-forum__button--ghost mha-forum__button--moderation" data-flag="mha_locked"><?php echo get_post_meta( $post->ID, 'mha_locked', true ) ? esc_html__( 'Abrir', 'mha-forum' ) : esc_html__( 'Cerrar', 'mha-forum' ); ?></button>
			<?php endif; ?>
			<?php if ( $can_hide ) : ?>
				<button type="button" class="mha-forum__button mha-forum__button--ghost mha-forum__button--moderation" data-moderation-action="<?php echo $is_soft_deleted ? 'restore' : 'remove'; ?>"><?php echo $is_soft_deleted ? esc_html__( 'Restaurar', 'mha-forum' ) : esc_html__( 'Retirar', 'mha-forum' ); ?></button>
			<?php endif; ?>
			<?php if ( 'pending' === $post->post_status ) : ?>
				<?php if ( $can_approve ) : ?>
					<button type="button" class="mha-forum__button mha-forum__button--ghost mha-forum__button--moderation" data-moderation-action="approve"><?php esc_html_e( 'Aprobar', 'mha-forum' ); ?></button>
				<?php endif; ?>
				<?php if ( $can_reject ) : ?>
					<button type="button" class="mha-forum__button mha-forum__button--ghost mha-forum__button--moderation" data-moderation-action="reject"><?php esc_html_e( 'Rechazar', 'mha-forum' ); ?></button>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<div class="mha-forum__single-layout">
		<div class="mha-forum__single-main">
			<?php if ( $show_public_body ) : ?>
				<div class="mha-forum__single-content">
					<?php echo wp_kses_post( wpautop( $post->post_content ) ); ?>
				</div>
				<?php echo \MHAForum\Includes\Templates::render( 'comments.php', array( 'post_id' => $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
		</div>
		<?php if ( $show_sidebar ) : ?>
			<aside class="mha-forum__rail mha-forum__single-sidebar">
				<div class="mha-forum__rail-card mha-forum__rail-card--community">
					<div class="mha-forum__rail-community-head">
						<?php if ( ! empty( $community_meta['icon'] ) ) : ?>
							<img class="mha-forum__community-icon" src="<?php echo esc_url( $community_meta['icon'] ); ?>" alt="<?php echo esc_attr( $community->name ); ?>">
						<?php endif; ?>
						<div class="mha-forum__rail-community-copy">
							<strong><?php echo esc_html( $community->name ); ?></strong>
							<span>r/<?php echo esc_html( $community->slug ); ?></span>
						</div>
					</div>
					<?php if ( ! empty( $community->description ) ) : ?>
						<p><?php echo esc_html( $community->description ); ?></p>
					<?php endif; ?>
					<div class="mha-forum__rail-stats">
						<div class="mha-forum__rail-stat">
							<strong><?php echo esc_html( number_format_i18n( (int) $community->count ) ); ?></strong>
							<span><?php esc_html_e( 'Hilos', 'mha-forum' ); ?></span>
						</div>
						<div class="mha-forum__rail-stat">
							<strong><?php echo esc_html( number_format_i18n( $comment_total ) ); ?></strong>
							<span><?php esc_html_e( 'Comentarios', 'mha-forum' ); ?></span>
						</div>
					</div>
					<a class="mha-forum__button mha-forum__button--ghost" href="<?php echo esc_url( get_term_link( $community ) ); ?>"><?php esc_html_e( 'Ver comunidad', 'mha-forum' ); ?></a>
				</div>
				<?php if ( ! empty( $community_meta['rules'] ) ) : ?>
					<div class="mha-forum__rail-card">
						<h3><?php esc_html_e( 'Reglas', 'mha-forum' ); ?></h3>
						<div class="mha-forum__community-rules"><?php echo esc_html( $community_meta['rules'] ); ?></div>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $tags ) ) : ?>
					<div class="mha-forum__rail-card">
						<h3><?php esc_html_e( 'Etiquetas', 'mha-forum' ); ?></h3>
						<div class="mha-forum__tag-list">
							<?php foreach ( $tags as $tag ) : ?>
								<span class="mha-forum__tag"><?php echo esc_html( $tag->name ); ?></span>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</aside>
		<?php endif; ?>
	</div>
		</article>
	</div>
</section>
