<?php
/**
 * Frontend asset and page shell helpers.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Frontend_Assets {
	/**
	 * Whether the feedback shell was printed.
	 *
	 * @var bool
	 */
	protected static $feedback_shell_rendered = false;

	/**
	 * Decide whether public assets should be loaded on the current request.
	 *
	 * @return bool
	 */
	protected function should_enqueue_assets() {
		return Frontend_Renderer::is_forum_page();
	}

	/**
	 * Add body classes for public forum views so theme wrappers can be normalized.
	 *
	 * @param string[] $classes Existing classes.
	 * @return string[]
	 */
	public function body_classes( $classes ) {
		if ( Frontend_Renderer::is_forum_page() ) {
			$classes[] = 'mha-forum-page';
		}

		if ( Frontend_Renderer::is_discussion_view() ) {
			$classes[] = 'mha-forum-page--discussion';
		}

		if ( Frontend_Renderer::is_community_view() ) {
			$classes[] = 'mha-forum-page--community';
		}

		return array_values( array_unique( array_filter( $classes ) ) );
	}

	/**
	 * Enqueue public assets.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_enqueue_assets() ) {
			return;
		}

		$style_path  = MHA_FORUM_PATH . 'assets/css/mha-forum.css';
		$style_ver   = file_exists( $style_path ) ? (string) filemtime( $style_path ) : MHA_FORUM_VERSION;
		$script_path = MHA_FORUM_PATH . 'assets/js/mha-forum.js';
		$script_ver  = file_exists( $script_path ) ? (string) filemtime( $script_path ) : MHA_FORUM_VERSION;
		$style_deps  = array();

		if ( Settings::get_setting( 'load_google_fonts', 0 ) ) {
			wp_enqueue_style( 'mha-forum-fonts', 'https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&display=swap', array(), null );
			$style_deps[] = 'mha-forum-fonts';
		}

		wp_enqueue_style( 'mha-forum', MHA_FORUM_URL . 'assets/css/mha-forum.css', $style_deps, $style_ver );
		wp_add_inline_style( 'mha-forum', Settings::get_public_theme_css() );
		wp_enqueue_script( 'mha-forum', MHA_FORUM_URL . 'assets/js/mha-forum.js', array( 'jquery' ), $script_ver, true );
		wp_localize_script(
			'mha-forum',
			'MHAForum',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'mha_forum_nonce' ),
				'isLoggedIn'  => is_user_logged_in(),
				'loginUrl'    => Settings::get_setting( 'login_url', wp_login_url( get_permalink() ) ),
				'registerUrl' => Settings::get_setting( 'register_url', wp_registration_url() ),
				'strings'     => array(
					'loginRequired'       => __( 'Necesitas iniciar sesión para continuar.', 'mha-forum' ),
					'voteError'           => __( 'No fue posible registrar tu voto.', 'mha-forum' ),
					'commentError'        => __( 'No fue posible completar la acción sobre el comentario.', 'mha-forum' ),
					'deleteConfirm'       => __( '¿Quieres borrar este comentario?', 'mha-forum' ),
					'reportPrompt'        => __( 'Cuéntanos brevemente por qué quieres reportar este contenido.', 'mha-forum' ),
					'reportPlaceholder'   => __( 'Resume el problema en pocas palabras', 'mha-forum' ),
					'reportDetailsLabel'  => __( 'Detalle opcional', 'mha-forum' ),
					'reportDetailsPlaceholder' => __( 'Añade contexto útil para moderación', 'mha-forum' ),
					'reportSubmit'        => __( 'Enviar reporte', 'mha-forum' ),
					'cancel'              => __( 'Cancelar', 'mha-forum' ),
					'confirm'             => __( 'Confirmar', 'mha-forum' ),
					'close'               => __( 'Cerrar', 'mha-forum' ),
					'moreActions'         => __( 'Más acciones', 'mha-forum' ),
					'loading'             => __( 'Cargando…', 'mha-forum' ),
					'reportError'         => __( 'No fue posible enviar el reporte.', 'mha-forum' ),
					'reportSent'          => __( 'Reporte enviado. Gracias por avisar.', 'mha-forum' ),
					'reportLabel'         => __( 'Reportado', 'mha-forum' ),
					'feedError'           => __( 'No fue posible actualizar el feed.', 'mha-forum' ),
					'moderationError'     => __( 'No fue posible completar la acción de moderación.', 'mha-forum' ),
					'replyError'          => __( 'No fue posible cargar la respuesta.', 'mha-forum' ),
					'commentUpdated'      => __( 'Comentario actualizado.', 'mha-forum' ),
					'commentDeleted'      => __( 'Comentario eliminado.', 'mha-forum' ),
					'commentRestored'     => __( 'Comentario restaurado.', 'mha-forum' ),
					'stateUpdated'        => __( 'Estado actualizado.', 'mha-forum' ),
				),
			)
		);
	}

	/**
	 * Force the forum background image on the body after theme styles.
	 *
	 * @return void
	 */
	public function render_body_background_override() {
		if ( ! $this->should_enqueue_assets() ) {
			return;
		}

		$page_bg_image    = (string) Settings::get_setting( 'appearance_page_bg_image', '' );
		$page_bg_position = (string) Settings::get_setting( 'appearance_page_bg_position', 'center center' );
		$page_bg_repeat   = (string) Settings::get_setting( 'appearance_page_bg_repeat', 'no-repeat' );
		$page_bg_size     = (string) Settings::get_setting( 'appearance_page_bg_size', 'cover' );
		$page_bg_color    = (string) Settings::get_setting( 'appearance_bg', 'transparent' );
		$page_bg_image    = $page_bg_image ? 'url("' . esc_url( $page_bg_image ) . '")' : 'none';
		?>
		<style id="mha-forum-body-background-override">
			body.mha-forum-page,
			body.mha-forum-page--community,
			body.mha-forum-page--discussion,
			html body.mha-forum-page,
			html body.mha-forum-page--community,
			html body.mha-forum-page--discussion {
				background: <?php echo esc_html( $page_bg_color ); ?> <?php echo esc_html( $page_bg_image ); ?> <?php echo esc_html( $page_bg_position ); ?> / <?php echo esc_html( $page_bg_size ); ?> <?php echo esc_html( $page_bg_repeat ); ?> fixed !important;
			}
		</style>
		<script id="mha-forum-body-background-override-script">
			document.addEventListener('DOMContentLoaded', function () {
				var body = document.body;
				if (!body) {
					return;
				}

				if (
					!body.classList.contains('mha-forum-page') &&
					!body.classList.contains('mha-forum-page--community') &&
					!body.classList.contains('mha-forum-page--discussion')
				) {
					return;
				}

				body.style.setProperty('background-image', <?php echo wp_json_encode( $page_bg_image ); ?>, 'important');
				body.style.setProperty('background-position', <?php echo wp_json_encode( $page_bg_position ); ?>, 'important');
				body.style.setProperty('background-repeat', <?php echo wp_json_encode( $page_bg_repeat ); ?>, 'important');
				body.style.setProperty('background-size', <?php echo wp_json_encode( $page_bg_size ); ?>, 'important');
				body.style.setProperty('background-attachment', 'fixed', 'important');
				body.style.setProperty('background-color', <?php echo wp_json_encode( $page_bg_color ); ?>, 'important');
			});
		</script>
		<?php
	}

	/**
	 * Render shared feedback UI once per page.
	 *
	 * @return void
	 */
	public function render_feedback_shell() {
		if ( self::$feedback_shell_rendered ) {
			return;
		}

		if ( ! wp_script_is( 'mha-forum', 'enqueued' ) ) {
			return;
		}

		self::$feedback_shell_rendered = true;
		?>
		<div class="mha-forum__feedback-shell" data-mha-feedback-shell>
			<div class="mha-forum__toast-stack" data-mha-toast-stack aria-live="polite" aria-atomic="true"></div>
			<div class="mha-forum__dialog-layer" data-mha-dialog-layer hidden>
				<div class="mha-forum__dialog-backdrop" data-mha-dialog-close></div>
				<div class="mha-forum__dialog" role="dialog" aria-modal="true" aria-labelledby="mha-forum-dialog-title">
					<button type="button" class="mha-forum__dialog-close" data-mha-dialog-close aria-label="<?php esc_attr_e( 'Cerrar', 'mha-forum' ); ?>">×</button>
					<div class="mha-forum__dialog-body" data-mha-dialog-body></div>
				</div>
			</div>
		</div>
		<?php
	}
}
