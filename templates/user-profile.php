<?php defined( 'ABSPATH' ) || exit; ?>
<section class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_page_wrapper_classes( 'profile' ) ); ?>">
	<div class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_page_inner_classes() ); ?>">
		<section class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_shell_classes( 'mha-forum__profile' ) ); ?>">
	<div class="mha-forum__profile-card">
		<?php echo get_avatar( $user->ID, 88 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<h3><?php echo esc_html( $user->display_name ); ?></h3>
		<p><?php echo esc_html( (string) get_user_meta( $user->ID, 'mha_forum_bio', true ) ); ?></p>
		<div class="mha-forum__profile-stats">
			<span><?php echo esc_html( sprintf( __( 'Karma: %d', 'mha-forum' ), (int) get_user_meta( $user->ID, 'mha_forum_karma', true ) ) ); ?></span>
			<span><?php echo esc_html( sprintf( __( 'Discusiones: %d', 'mha-forum' ), count( $posts ) ) ); ?></span>
			<span><?php echo esc_html( sprintf( __( 'Comentarios: %d', 'mha-forum' ), count( $comments ) ) ); ?></span>
		</div>
	</div>
	<div class="mha-forum__profile-content">
		<div>
			<h4><?php esc_html_e( 'Últimas discusiones', 'mha-forum' ); ?></h4>
			<?php foreach ( $posts as $post ) : ?>
				<div class="mha-forum__profile-entry"><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></div>
			<?php endforeach; ?>
		</div>
		<div>
			<h4><?php esc_html_e( 'Últimos comentarios', 'mha-forum' ); ?></h4>
			<?php foreach ( $comments as $comment ) : ?>
				<div class="mha-forum__profile-entry"><a href="<?php echo esc_url( get_comment_link( $comment ) ); ?>"><?php echo esc_html( wp_trim_words( $comment->comment_content, 12 ) ); ?></a></div>
			<?php endforeach; ?>
		</div>
	</div>
		</section>
	</div>
</section>
