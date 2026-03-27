<?php defined( 'ABSPATH' ) || exit; ?>
<?php
$view_args        = isset( $args ) && is_array( $args ) ? $args : array();
$selected_term_id = isset( $selected_term_id ) ? (int) $selected_term_id : 0;
$tag_terms        = array();
$community_locked = ! empty( $community_locked );
$embedded         = ! empty( $view_args['embedded'] );
$community_options = isset( $community_options ) && is_array( $community_options ) ? $community_options : get_terms( array( 'taxonomy' => 'mha_community', 'hide_empty' => false ) );
?>
<?php if ( $embedded ) : ?>
	<section class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_shell_classes( 'mha-forum__create mha-forum__create--embedded' ) . ' mha-forum__surface-shell' ); ?>">
<?php else : ?>
	<section class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_page_wrapper_classes( 'create' ) ); ?>">
		<div class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_page_inner_classes() ); ?>">
			<section class="<?php echo esc_attr( \MHAForum\Includes\Frontend::get_shell_classes( 'mha-forum__create' ) ); ?>">
<?php endif; ?>
	<div class="mha-forum__composer-intro">
		<p class="mha-forum__eyebrow"><?php echo esc_html( $view_args['eyebrow'] ?? __( 'Publicar', 'mha-forum' ) ); ?></p>
		<h2><?php echo esc_html( $view_args['title'] ?? __( 'Crear discusión', 'mha-forum' ) ); ?></h2>
		<p><?php echo esc_html( $view_args['description'] ?? __( 'Empieza con un título claro, añade contexto y publica en la comunidad correcta. Menos fricción, más conversación útil.', 'mha-forum' ) ); ?></p>
	</div>
	<?php
	$notice = isset( $_GET['mha_notice'] ) ? sanitize_key( wp_unslash( $_GET['mha_notice'] ) ) : '';
	$messages = array(
		'validation_error' => __( 'Revisa el título, el contenido y la comunidad antes de publicar.', 'mha-forum' ),
		'permission_error' => __( 'No puedes crear una discusión en este momento.', 'mha-forum' ),
		'rate_limited'     => __( 'Estás publicando demasiado rápido. Espera un poco antes de abrir otra discusión.', 'mha-forum' ),
		'save_error'       => __( 'No fue posible guardar la discusión. Inténtalo de nuevo.', 'mha-forum' ),
		'pending'          => __( 'Tu discusión quedó pendiente de revisión.', 'mha-forum' ),
	);
	?>
	<?php if ( isset( $messages[ $notice ] ) ) : ?>
		<div class="mha-forum__notice mha-forum__notice--soft">
			<?php echo esc_html( $messages[ $notice ] ); ?>
		</div>
	<?php endif; ?>
	<?php if ( is_user_logged_in() ) : ?>
		<form class="mha-forum__form mha-forum__composer" method="post" enctype="multipart/form-data">
			<?php wp_nonce_field( 'mha_create_discussion', 'mha_create_discussion_nonce' ); ?>
			<input type="hidden" name="mha_forum_action" value="create_discussion">
			<div class="mha-forum__composer-layout">
				<div class="mha-forum__composer-main">
					<p class="mha-forum__field-group">
						<label for="mha_title"><?php esc_html_e( 'Título', 'mha-forum' ); ?></label>
						<input type="text" id="mha_title" name="mha_title" required maxlength="140" value="" placeholder="<?php esc_attr_e( 'Resume tu tema en una sola línea clara', 'mha-forum' ); ?>">
						<small><?php esc_html_e( 'Haz que la idea principal se entienda antes de abrir la discusión.', 'mha-forum' ); ?></small>
					</p>
					<p class="mha-forum__field-group">
						<label for="mha_content"><?php esc_html_e( 'Contenido', 'mha-forum' ); ?></label>
						<textarea id="mha_content" name="mha_content" rows="8" required placeholder="<?php esc_attr_e( 'Da contexto, explica el problema o comparte tu punto de vista.', 'mha-forum' ); ?>"></textarea>
						<small><?php esc_html_e( 'Las buenas discusiones empiezan con suficiente contexto y una pregunta concreta.', 'mha-forum' ); ?></small>
					</p>
				</div>
				<aside class="mha-forum__composer-side">
					<p class="mha-forum__field-group">
						<label for="mha_community"><?php esc_html_e( 'Comunidad', 'mha-forum' ); ?></label>
						<?php if ( $community_locked && $selected_term_id > 0 ) : ?>
							<?php $selected_term = get_term( $selected_term_id, 'mha_community' ); ?>
							<input type="hidden" id="mha_community" name="mha_community" value="<?php echo esc_attr( $selected_term_id ); ?>">
							<input type="text" value="<?php echo esc_attr( $selected_term instanceof \WP_Term ? $selected_term->name : '' ); ?>" readonly>
						<?php else : ?>
							<select id="mha_community" name="mha_community">
								<option value=""><?php esc_html_e( 'Selecciona una comunidad', 'mha-forum' ); ?></option>
								<?php foreach ( $community_options as $community ) : ?>
									<?php if ( ! $community instanceof \WP_Term ) : ?>
										<?php continue; ?>
									<?php endif; ?>
									<option value="<?php echo esc_attr( $community->term_id ); ?>" <?php selected( $selected_term_id, (int) $community->term_id ); ?>><?php echo esc_html( $community->name ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php endif; ?>
					</p>
					<p class="mha-forum__field-group">
						<label for="mha_tags"><?php esc_html_e( 'Etiquetas', 'mha-forum' ); ?></label>
						<input type="text" id="mha_tags" name="mha_tags" value="<?php echo esc_attr( implode( ', ', $tag_terms ) ); ?>" placeholder="<?php esc_attr_e( 'php, wordpress, elementor', 'mha-forum' ); ?>">
					</p>
					<p class="mha-forum__field-group">
						<label for="mha_featured_image"><?php esc_html_e( 'Imagen destacada', 'mha-forum' ); ?></label>
						<input type="file" id="mha_featured_image" name="mha_featured_image" accept="image/*">
					</p>
					<div class="mha-forum__composer-note">
						<strong><?php esc_html_e( 'Antes de publicar', 'mha-forum' ); ?></strong>
						<p><?php esc_html_e( 'Revisa si el título es específico, si la comunidad es correcta y si el contenido invita a responder.', 'mha-forum' ); ?></p>
					</div>
				</aside>
			</div>
			<div class="mha-forum__composer-footer">
				<div class="mha-forum__composer-hint"><?php esc_html_e( 'Si tu cuenta requiere revisión, la discusión puede quedar pendiente antes de aparecer en el feed.', 'mha-forum' ); ?></div>
				<div class="mha-forum__composer-actions">
					<button type="submit" class="mha-forum__button"><?php esc_html_e( 'Publicar discusión', 'mha-forum' ); ?></button>
				</div>
			</div>
		</form>
	<?php else : ?>
		<div class="mha-forum__notice">
			<?php esc_html_e( 'Necesitas iniciar sesión para crear una discusión.', 'mha-forum' ); ?>
			<a href="<?php echo esc_url( \MHAForum\Includes\Settings::get_setting( 'login_url', wp_login_url( get_permalink() ) ) ); ?>"><?php esc_html_e( 'Iniciar sesión', 'mha-forum' ); ?></a>
		</div>
	<?php endif; ?>
<?php if ( $embedded ) : ?>
</section>
<?php else : ?>
			</section>
		</div>
	</section>
<?php endif; ?>
