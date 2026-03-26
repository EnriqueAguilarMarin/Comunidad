<?php defined( 'ABSPATH' ) || exit; ?>
<?php $meta = get_term_meta( $term->term_id, 'mha_community_meta', true ); $meta = is_array( $meta ) ? $meta : array(); ?>
<?php
$show_community_rail = \MHAForum\Includes\Settings::show_sidebar();
$community_icon      = ! empty( $meta['icon'] ) ? $meta['icon'] : '';
$community_rules     = ! empty( $meta['rules'] ) ? $meta['rules'] : '';
$community_link      = get_term_link( $term );
$create_url          = is_user_logged_in() && \MHAForum\Includes\Permission_Service::can_create_discussion( get_current_user_id(), $term->term_id )
	? admin_url( 'post-new.php?post_type=mha_discussion' )
	: \MHAForum\Includes\Settings::get_setting( 'login_url', wp_login_url( is_wp_error( $community_link ) ? home_url() : $community_link ) );
?>
<section class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_page_wrapper_classes( 'community' ) . ' mha-forum-view mha-forum-view--community' ); ?>">
	<div class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_page_inner_classes() ); ?>">
		<section class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_shell_classes( 'mha-forum__community-view' ) . ' mha-forum-shell--community' ); ?>">
	<header class="mha-forum__community-header">
		<?php if ( ! empty( $meta['banner'] ) ) : ?>
			<div class="mha-forum__community-banner"><img src="<?php echo esc_url( $meta['banner'] ); ?>" alt="<?php echo esc_attr( $term->name ); ?>"></div>
		<?php endif; ?>
		<div class="mha-forum__community-headline">
			<div class="mha-forum__community-identity">
				<?php if ( ! empty( $meta['icon'] ) ) : ?>
					<img class="mha-forum__community-icon mha-forum__community-icon--large" src="<?php echo esc_url( $meta['icon'] ); ?>" alt="<?php echo esc_attr( $term->name ); ?>">
				<?php endif; ?>
				<div class="mha-forum__community-copy">
					<p class="mha-forum__eyebrow"><?php esc_html_e( 'Comunidad', 'mha-forum' ); ?></p>
					<h2><?php echo esc_html( $term->name ); ?></h2>
					<?php if ( $term->description ) : ?>
						<p class="mha-forum__community-description"><?php echo esc_html( $term->description ); ?></p>
					<?php endif; ?>
				</div>
			</div>
			<div class="mha-forum__community-actions">
				<a class="mha-forum__button" href="<?php echo esc_url( $create_url ); ?>"><?php esc_html_e( 'Publicar', 'mha-forum' ); ?></a>
			</div>
		</div>
		<div class="mha-forum__community-meta">
			<?php if ( ! empty( $term->slug ) ) : ?>
				<span class="mha-forum__community-handle">r/<?php echo esc_html( $term->slug ); ?></span>
			<?php endif; ?>
			<span class="mha-forum__community-count"><?php echo esc_html( sprintf( _n( '%d discusión', '%d discusiones', (int) $term->count, 'mha-forum' ), (int) $term->count ) ); ?></span>
		</div>
	</header>
	<div class="mha-forum__product-layout <?php echo $show_community_rail ? '' : 'mha-forum__product-layout--single'; ?>">
		<div class="mha-forum__community-main">
			<?php echo $feed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php if ( $show_community_rail ) : ?>
			<aside class="mha-forum__rail mha-forum__community-sidebar">
				<div class="mha-forum__rail-card mha-forum__rail-card--community">
					<div class="mha-forum__rail-community-head">
						<?php if ( $community_icon ) : ?>
							<img class="mha-forum__community-icon" src="<?php echo esc_url( $community_icon ); ?>" alt="<?php echo esc_attr( $term->name ); ?>">
						<?php endif; ?>
						<div class="mha-forum__rail-community-copy">
							<strong><?php echo esc_html( $term->name ); ?></strong>
							<span>r/<?php echo esc_html( $term->slug ); ?></span>
						</div>
					</div>
					<div class="mha-forum__rail-stats">
						<div class="mha-forum__rail-stat">
							<strong><?php echo esc_html( number_format_i18n( (int) $term->count ) ); ?></strong>
							<span><?php esc_html_e( 'Discusiones', 'mha-forum' ); ?></span>
						</div>
						<div class="mha-forum__rail-stat">
							<strong><?php echo esc_html( ! empty( $community_rules ) ? '1' : '0' ); ?></strong>
							<span><?php esc_html_e( 'Guías', 'mha-forum' ); ?></span>
						</div>
					</div>
					<a class="mha-forum__button" href="<?php echo esc_url( $create_url ); ?>"><?php esc_html_e( 'Publicar en esta comunidad', 'mha-forum' ); ?></a>
				</div>
				<?php if ( $community_rules ) : ?>
					<div class="mha-forum__rail-card">
						<h3><?php esc_html_e( 'Reglas', 'mha-forum' ); ?></h3>
						<div class="mha-forum__community-rules"><?php echo esc_html( $community_rules ); ?></div>
					</div>
				<?php endif; ?>
			</aside>
		<?php endif; ?>
	</div>
		</section>
	</div>
</section>
