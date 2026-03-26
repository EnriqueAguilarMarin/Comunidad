<?php defined( 'ABSPATH' ) || exit; ?>
<?php
$home_communities = get_terms(
	array(
		'taxonomy'   => 'mha_community',
		'hide_empty' => false,
		'number'     => 5,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);
$show_home_rail = \MHAForum\Includes\Settings::show_sidebar() && ! is_wp_error( $home_communities ) && ! empty( $home_communities );
?>
<section class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_page_wrapper_classes( 'home' ) ); ?>">
	<div class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_page_inner_classes() ); ?>">
		<section class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_shell_classes( 'mha-forum' ) ); ?>">
			<header class="mha-forum__hero">
		<div class="mha-forum__hero-copy">
			<p class="mha-forum__eyebrow"><?php esc_html_e( 'Comunidad', 'mha-forum' ); ?></p>
			<h1 class="mha-forum__hero-title"><?php esc_html_e( 'Conversaciones que vale la pena seguir', 'mha-forum' ); ?></h1>
			<p class="mha-forum__hero-summary"><?php esc_html_e( 'Explora discusiones activas, encuentra contexto rápido y participa sin perderte entre ruido visual.', 'mha-forum' ); ?></p>
		</div>
		<div class="mha-forum__hero-actions">
			<a class="mha-forum__button" href="<?php echo esc_url( add_query_arg( 'focus', 'composer', get_permalink() ) ); ?>"><?php esc_html_e( 'Crear discusión', 'mha-forum' ); ?></a>
		</div>
	</header>
	<div class="mha-forum__toolbar">
		<?php echo $search; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php echo $filters; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
	<div class="mha-forum__product-layout <?php echo $show_home_rail ? '' : 'mha-forum__product-layout--single'; ?>">
		<div class="mha-forum__home-feed" data-mha-feed>
			<?php echo $feed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php if ( $show_home_rail ) : ?>
			<aside class="mha-forum__rail">
				<div class="mha-forum__rail-card mha-forum__rail-card--accent">
					<p class="mha-forum__eyebrow"><?php esc_html_e( 'Publicar', 'mha-forum' ); ?></p>
					<h3><?php esc_html_e( 'Empieza una nueva conversación', 'mha-forum' ); ?></h3>
					<p><?php esc_html_e( 'Abre un hilo claro, con suficiente contexto y en la comunidad correcta.', 'mha-forum' ); ?></p>
					<a class="mha-forum__button" href="<?php echo esc_url( add_query_arg( 'focus', 'composer', get_permalink() ) ); ?>"><?php esc_html_e( 'Crear discusión', 'mha-forum' ); ?></a>
				</div>
				<div class="mha-forum__rail-card">
					<h3><?php esc_html_e( 'Comunidades activas', 'mha-forum' ); ?></h3>
					<div class="mha-forum__rail-list">
						<?php foreach ( $home_communities as $community ) : ?>
							<a class="mha-forum__rail-community" href="<?php echo esc_url( get_term_link( $community ) ); ?>">
								<span class="mha-forum__rail-community-copy">
									<strong><?php echo esc_html( $community->name ); ?></strong>
									<span>r/<?php echo esc_html( $community->slug ); ?></span>
								</span>
								<span class="mha-forum__rail-community-count"><?php echo esc_html( sprintf( _n( '%d hilo', '%d hilos', (int) $community->count, 'mha-forum' ), (int) $community->count ) ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			</aside>
		<?php endif; ?>
	</div>
		</section>
	</div>
</section>
