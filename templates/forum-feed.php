<?php defined( 'ABSPATH' ) || exit; ?>
<div class="mha-forum__feed" data-mha-feed-instance data-current-page="<?php echo esc_attr( (string) $current_page ); ?>" data-max-pages="<?php echo esc_attr( (string) $max_pages ); ?>">
	<div class="mha-forum__feed-shell mha-forum__surface-shell <?php echo esc_attr( \MHAForum\Includes\Settings::get_density_class() ); ?>">
		<?php if ( $query->found_posts ) : ?>
			<div class="mha-forum__feed-header">
				<div class="mha-forum__feed-heading">
					<h2><?php esc_html_e( 'Feed', 'mha-forum' ); ?></h2>
					<p><?php echo esc_html( sprintf( _n( '%d discusión visible', '%d discusiones visibles', (int) $query->found_posts, 'mha-forum' ), (int) $query->found_posts ) ); ?></p>
				</div>
				<div class="mha-forum__feed-summary">
					<span><?php esc_html_e( 'Conversaciones con contexto, actividad y señales claras de comunidad.', 'mha-forum' ); ?></span>
				</div>
			</div>
		<?php endif; ?>
		<div class="mha-forum__discussion-stream">
		<?php if ( $query->have_posts() ) : ?>
			<?php while ( $query->have_posts() ) : $query->the_post(); ?>
				<?php echo \MHAForum\Includes\Templates::render( 'parts/discussion-card.php', array( 'post_id' => get_the_ID() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endwhile; ?>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<div class="mha-forum__empty">
				<h3><?php esc_html_e( 'Todavía no hay nada aquí', 'mha-forum' ); ?></h3>
				<p><?php echo esc_html( $args['empty_text'] ?? __( 'No se encontraron discusiones.', 'mha-forum' ) ); ?></p>
			</div>
		<?php endif; ?>
		</div>
	</div>
	<?php if ( $max_pages > $current_page ) : ?>
		<div class="mha-forum__feed-more">
			<button type="button" class="mha-forum__button" data-mha-load-more data-next-page="<?php echo esc_attr( (string) ( $current_page + 1 ) ); ?>"><?php esc_html_e( 'Cargar más', 'mha-forum' ); ?></button>
		</div>
	<?php endif; ?>
</div>
