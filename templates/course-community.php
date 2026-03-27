<?php defined( 'ABSPATH' ) || exit; ?>
<?php
$community_meta        = get_term_meta( $community->term_id, 'mha_community_meta', true );
$community_meta        = is_array( $community_meta ) ? $community_meta : array();
$community_icon        = ! empty( $community_meta['icon'] ) ? $community_meta['icon'] : '';
$community_description = ! empty( $community->description ) ? $community->description : '';
$course_title          = $course instanceof \WP_Post ? $course->post_title : $community->name;
$course_summary        = $community_description
	? $community_description
	: sprintf( __( 'Espacio de conversación para alumnos de %s. Usa este bloque para abrir preguntas, compartir contexto y conectar el contenido del curso con conversaciones útiles.', 'mha-forum' ), $course_title );
?>
<section class="mha-forum-course-community mha-forum-view mha-forum-view--community mha-forum-view--course">
	<div class="mha-forum-course-community__inner">
		<div class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_shell_classes( 'mha-forum__community-view mha-forum-course-community__shell' ) ); ?>">
			<header class="mha-forum__community-header mha-forum__community-header--course">
				<div class="mha-forum__community-headline">
					<div class="mha-forum__community-identity">
						<?php if ( $community_icon ) : ?>
							<img class="mha-forum__community-icon mha-forum__community-icon--large" src="<?php echo esc_url( $community_icon ); ?>" alt="<?php echo esc_attr( $community->name ); ?>">
						<?php endif; ?>
						<div class="mha-forum__community-copy">
							<p class="mha-forum__eyebrow"><?php esc_html_e( 'Comunidad del curso', 'mha-forum' ); ?></p>
							<h2><?php echo esc_html( $course_title ); ?></h2>
							<p class="mha-forum__community-description"><?php echo esc_html( $course_summary ); ?></p>
						</div>
					</div>
					<div class="mha-forum__community-actions">
						<span class="mha-forum__community-badge"><?php echo esc_html( $community->name ); ?></span>
					</div>
				</div>
				<div class="mha-forum__community-meta">
					<span class="mha-forum__community-handle"><?php echo esc_html( sprintf( __( 'Publicarás en r/%s', 'mha-forum' ), $community->slug ) ); ?></span>
					<span class="mha-forum__community-count"><?php echo esc_html( sprintf( _n( '%d discusión visible', '%d discusiones visibles', (int) $community->count, 'mha-forum' ), (int) $community->count ) ); ?></span>
				</div>
			</header>
			<div class="mha-forum-course-community__body">
				<div class="mha-forum-course-community__composer">
					<?php echo $create; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="mha-forum-course-community__feed" data-mha-feed data-feed-community="<?php echo esc_attr( $community->slug ); ?>" data-feed-order="<?php echo esc_attr( $order ?? 'recent' ); ?>">
					<?php echo $feed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		</div>
	</div>
</section>
