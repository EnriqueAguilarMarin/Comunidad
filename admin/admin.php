<?php
/**
 * Admin UI.
 *
 * @package MHAForum
 */

namespace MHAForum\Admin;

use MHAForum\Includes\Permission_Service;
use MHAForum\Includes\Moderation_Logs;
use MHAForum\Includes\Permissions;
use MHAForum\Includes\Reporting;
use MHAForum\Includes\Settings;
use MHAForum\Includes\Soft_Delete;

defined( 'ABSPATH' ) || exit;

class Admin {
	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_mha_forum_toggle_flag', array( $this, 'toggle_flag' ) );
		add_action( 'admin_post_mha_forum_update_report', array( $this, 'update_report' ) );
		add_action( 'add_meta_boxes', array( $this, 'meta_boxes' ) );
		add_action( 'save_post_mha_discussion', array( $this, 'save_discussion_meta' ) );
		add_filter( 'manage_mha_discussion_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_mha_discussion_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
	}

	/**
	 * Register admin pages.
	 *
	 * @return void
	 */
	public function menu() {
		add_menu_page(
			__( 'MHA Forum', 'mha-forum' ),
			__( 'MHA Forum', 'mha-forum' ),
			Permissions::CAP_VIEW_REPORTS,
			'mha-forum',
			array( $this, 'dashboard_page' ),
			'dashicons-format-chat',
			56
		);

		add_submenu_page(
			'mha-forum',
			__( 'Ajustes', 'mha-forum' ),
			__( 'Ajustes', 'mha-forum' ),
			Permissions::CAP_MANAGE_FORUM_SETTINGS,
			'mha-forum-settings',
			array( $this, 'settings_page' )
		);

		add_submenu_page(
			'mha-forum',
			__( 'Reportes', 'mha-forum' ),
			__( 'Reportes', 'mha-forum' ),
			Permissions::CAP_VIEW_REPORTS,
			'mha-forum-reports',
			array( $this, 'reports_page' )
		);
	}

	/**
	 * Route the top-level page to the best available screen.
	 *
	 * @return void
	 */
	public function dashboard_page() {
		if ( current_user_can( Permissions::CAP_MANAGE_FORUM_SETTINGS ) ) {
			$this->settings_page();
			return;
		}

		if ( current_user_can( Permissions::CAP_VIEW_GLOBAL_REPORTS ) || current_user_can( Permissions::CAP_VIEW_REPORTS ) ) {
			$this->reports_page();
			return;
		}

		wp_die( esc_html__( 'No autorizado.', 'mha-forum' ) );
	}

	/**
	 * Settings page.
	 *
	 * @return void
	 */
	public function settings_page() {
		if ( ! current_user_can( Permissions::CAP_MANAGE_FORUM_SETTINGS ) ) {
			wp_die( esc_html__( 'No autorizado.', 'mha-forum' ) );
		}

		$settings = Settings::get_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'MHA Forum', 'mha-forum' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'mha_forum_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Activar votos', 'mha-forum' ); ?></th>
						<td><label><input type="checkbox" name="mha_forum_settings[enable_votes]" value="1" <?php checked( $settings['enable_votes'], 1 ); ?>> <?php esc_html_e( 'Permitir upvotes y downvotes', 'mha-forum' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Comentarios anidados', 'mha-forum' ); ?></th>
						<td><label><input type="checkbox" name="mha_forum_settings[enable_threaded]" value="1" <?php checked( $settings['enable_threaded'], 1 ); ?>> <?php esc_html_e( 'Permitir respuestas anidadas', 'mha-forum' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Edición de contenido', 'mha-forum' ); ?></th>
						<td>
							<label><input type="checkbox" name="mha_forum_settings[enable_editing]" value="1" <?php checked( $settings['enable_editing'], 1 ); ?>> <?php esc_html_e( 'Permitir editar discusiones y comentarios', 'mha-forum' ); ?></label>
							<p class="description"><?php esc_html_e( 'Si se desactiva, desaparecen los flujos de edición en frontend incluso para staff.', 'mha-forum' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Moderación previa', 'mha-forum' ); ?></th>
						<td><label><input type="checkbox" name="mha_forum_settings[require_moderation]" value="1" <?php checked( $settings['require_moderation'], 1 ); ?>> <?php esc_html_e( 'Las nuevas discusiones quedan pendientes', 'mha-forum' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="posts_per_page"><?php esc_html_e( 'Posts por página', 'mha-forum' ); ?></label></th>
						<td><input type="number" min="1" name="mha_forum_settings[posts_per_page]" id="posts_per_page" value="<?php echo esc_attr( $settings['posts_per_page'] ); ?>" class="small-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="discussion_slug"><?php esc_html_e( 'Slug de discusiones', 'mha-forum' ); ?></label></th>
						<td><input type="text" name="mha_forum_settings[discussion_slug]" id="discussion_slug" value="<?php echo esc_attr( $settings['discussion_slug'] ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="community_slug"><?php esc_html_e( 'Slug de comunidades', 'mha-forum' ); ?></label></th>
						<td><input type="text" name="mha_forum_settings[community_slug]" id="community_slug" value="<?php echo esc_attr( $settings['community_slug'] ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="login_url"><?php esc_html_e( 'URL de login', 'mha-forum' ); ?></label></th>
						<td><input type="url" name="mha_forum_settings[login_url]" id="login_url" value="<?php echo esc_attr( $settings['login_url'] ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="register_url"><?php esc_html_e( 'URL de registro', 'mha-forum' ); ?></label></th>
						<td><input type="url" name="mha_forum_settings[register_url]" id="register_url" value="<?php echo esc_attr( $settings['register_url'] ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Fuentes externas', 'mha-forum' ); ?></th>
						<td>
							<label><input type="checkbox" name="mha_forum_settings[load_google_fonts]" value="1" <?php checked( $settings['load_google_fonts'], 1 ); ?>> <?php esc_html_e( 'Cargar Google Fonts en las vistas del foro', 'mha-forum' ); ?></label>
							<p class="description"><?php esc_html_e( 'Desactivado por defecto para reducir dependencias externas y mejorar privacidad.', 'mha-forum' ); ?></p>
						</td>
					</tr>
					<tr>
						<th colspan="2"><h2 style="margin:16px 0 0;"><?php esc_html_e( 'Apariencia', 'mha-forum' ); ?></h2></th>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_accent"><?php esc_html_e( 'Color de acento', 'mha-forum' ); ?></label></th>
						<td><input type="color" name="mha_forum_settings[appearance_accent]" id="appearance_accent" value="<?php echo esc_attr( $settings['appearance_accent'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_bg"><?php esc_html_e( 'Fondo del foro', 'mha-forum' ); ?></label></th>
						<td><input type="color" name="mha_forum_settings[appearance_bg]" id="appearance_bg" value="<?php echo esc_attr( $settings['appearance_bg'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_text"><?php esc_html_e( 'Color de texto', 'mha-forum' ); ?></label></th>
						<td><input type="color" name="mha_forum_settings[appearance_text]" id="appearance_text" value="<?php echo esc_attr( $settings['appearance_text'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_border"><?php esc_html_e( 'Color de borde', 'mha-forum' ); ?></label></th>
						<td><input type="color" name="mha_forum_settings[appearance_border]" id="appearance_border" value="<?php echo esc_attr( $settings['appearance_border'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_radius"><?php esc_html_e( 'Radio de bordes', 'mha-forum' ); ?></label></th>
						<td><input type="number" min="6" max="28" name="mha_forum_settings[appearance_radius]" id="appearance_radius" value="<?php echo esc_attr( $settings['appearance_radius'] ); ?>" class="small-text"> px</td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_layout_width"><?php esc_html_e( 'Ancho máximo del layout', 'mha-forum' ); ?></label></th>
						<td><input type="number" min="760" max="1600" name="mha_forum_settings[appearance_layout_width]" id="appearance_layout_width" value="<?php echo esc_attr( $settings['appearance_layout_width'] ); ?>" class="small-text"> px</td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_page_bg_image"><?php esc_html_e( 'Imagen de fondo de la comunidad', 'mha-forum' ); ?></label></th>
						<td>
							<input type="url" name="mha_forum_settings[appearance_page_bg_image]" id="appearance_page_bg_image" value="<?php echo esc_attr( $settings['appearance_page_bg_image'] ); ?>" class="regular-text">
							<p class="description"><?php esc_html_e( 'Se aplica solo a las vistas públicas del plugin. Úsalo para igualar el fondo del sitio o preparar una personalización futura.', 'mha-forum' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_page_bg_position"><?php esc_html_e( 'Posición del fondo', 'mha-forum' ); ?></label></th>
						<td>
							<select name="mha_forum_settings[appearance_page_bg_position]" id="appearance_page_bg_position">
								<option value="center center" <?php selected( $settings['appearance_page_bg_position'], 'center center' ); ?>><?php esc_html_e( 'Centro', 'mha-forum' ); ?></option>
								<option value="center top" <?php selected( $settings['appearance_page_bg_position'], 'center top' ); ?>><?php esc_html_e( 'Centro superior', 'mha-forum' ); ?></option>
								<option value="top center" <?php selected( $settings['appearance_page_bg_position'], 'top center' ); ?>><?php esc_html_e( 'Superior centrado', 'mha-forum' ); ?></option>
								<option value="left top" <?php selected( $settings['appearance_page_bg_position'], 'left top' ); ?>><?php esc_html_e( 'Superior izquierda', 'mha-forum' ); ?></option>
								<option value="right top" <?php selected( $settings['appearance_page_bg_position'], 'right top' ); ?>><?php esc_html_e( 'Superior derecha', 'mha-forum' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_page_bg_repeat"><?php esc_html_e( 'Repetición del fondo', 'mha-forum' ); ?></label></th>
						<td>
							<select name="mha_forum_settings[appearance_page_bg_repeat]" id="appearance_page_bg_repeat">
								<option value="no-repeat" <?php selected( $settings['appearance_page_bg_repeat'], 'no-repeat' ); ?>><?php esc_html_e( 'No repetir', 'mha-forum' ); ?></option>
								<option value="repeat" <?php selected( $settings['appearance_page_bg_repeat'], 'repeat' ); ?>><?php esc_html_e( 'Repetir', 'mha-forum' ); ?></option>
								<option value="repeat-x" <?php selected( $settings['appearance_page_bg_repeat'], 'repeat-x' ); ?>><?php esc_html_e( 'Repetir horizontal', 'mha-forum' ); ?></option>
								<option value="repeat-y" <?php selected( $settings['appearance_page_bg_repeat'], 'repeat-y' ); ?>><?php esc_html_e( 'Repetir vertical', 'mha-forum' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_page_bg_size"><?php esc_html_e( 'Tamaño del fondo', 'mha-forum' ); ?></label></th>
						<td>
							<select name="mha_forum_settings[appearance_page_bg_size]" id="appearance_page_bg_size">
								<option value="cover" <?php selected( $settings['appearance_page_bg_size'], 'cover' ); ?>><?php esc_html_e( 'Cubrir', 'mha-forum' ); ?></option>
								<option value="contain" <?php selected( $settings['appearance_page_bg_size'], 'contain' ); ?>><?php esc_html_e( 'Contener', 'mha-forum' ); ?></option>
								<option value="auto" <?php selected( $settings['appearance_page_bg_size'], 'auto' ); ?>><?php esc_html_e( 'Auto', 'mha-forum' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_card_bg"><?php esc_html_e( 'Fondo de tarjetas', 'mha-forum' ); ?></label></th>
						<td><input type="color" name="mha_forum_settings[appearance_card_bg]" id="appearance_card_bg" value="<?php echo esc_attr( $settings['appearance_card_bg'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_card_shadow"><?php esc_html_e( 'Sombra de tarjetas', 'mha-forum' ); ?></label></th>
						<td>
							<select name="mha_forum_settings[appearance_card_shadow]" id="appearance_card_shadow">
								<option value="none" <?php selected( $settings['appearance_card_shadow'], 'none' ); ?>><?php esc_html_e( 'Sin sombra', 'mha-forum' ); ?></option>
								<option value="subtle" <?php selected( $settings['appearance_card_shadow'], 'subtle' ); ?>><?php esc_html_e( 'Sutil', 'mha-forum' ); ?></option>
								<option value="soft" <?php selected( $settings['appearance_card_shadow'], 'soft' ); ?>><?php esc_html_e( 'Suave', 'mha-forum' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_gap"><?php esc_html_e( 'Separación entre bloques', 'mha-forum' ); ?></label></th>
						<td><input type="number" min="12" max="48" name="mha_forum_settings[appearance_gap]" id="appearance_gap" value="<?php echo esc_attr( $settings['appearance_gap'] ); ?>" class="small-text"> px</td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_banner_radius"><?php esc_html_e( 'Radio del banner', 'mha-forum' ); ?></label></th>
						<td><input type="number" min="0" max="40" name="mha_forum_settings[appearance_banner_radius]" id="appearance_banner_radius" value="<?php echo esc_attr( $settings['appearance_banner_radius'] ); ?>" class="small-text"> px</td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_sidebar_width"><?php esc_html_e( 'Ancho del sidebar', 'mha-forum' ); ?></label></th>
						<td><input type="number" min="240" max="420" name="mha_forum_settings[appearance_sidebar_width]" id="appearance_sidebar_width" value="<?php echo esc_attr( $settings['appearance_sidebar_width'] ); ?>" class="small-text"> px</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Mostrar sidebar', 'mha-forum' ); ?></th>
						<td><label><input type="checkbox" name="mha_forum_settings[appearance_show_sidebar]" value="1" <?php checked( $settings['appearance_show_sidebar'], 1 ); ?>> <?php esc_html_e( 'Usar sidebar en detalle y comunidad cuando exista contenido lateral', 'mha-forum' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="appearance_density"><?php esc_html_e( 'Densidad visual', 'mha-forum' ); ?></label></th>
						<td>
							<select name="mha_forum_settings[appearance_density]" id="appearance_density">
								<option value="compact" <?php selected( $settings['appearance_density'], 'compact' ); ?>><?php esc_html_e( 'Compacta', 'mha-forum' ); ?></option>
								<option value="comfortable" <?php selected( $settings['appearance_density'], 'comfortable' ); ?>><?php esc_html_e( 'Media', 'mha-forum' ); ?></option>
								<option value="relaxed" <?php selected( $settings['appearance_density'], 'relaxed' ); ?>><?php esc_html_e( 'Aireada', 'mha-forum' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th colspan="2"><h2 style="margin:16px 0 0;"><?php esc_html_e( 'Límites anti-abuso', 'mha-forum' ); ?></h2></th>
					</tr>
					<tr>
						<th scope="row"><label for="discussion_cooldown"><?php esc_html_e( 'Cooldown de discusiones', 'mha-forum' ); ?></label></th>
						<td>
							<input type="number" min="0" name="mha_forum_settings[discussion_cooldown]" id="discussion_cooldown" value="<?php echo esc_attr( $settings['discussion_cooldown'] ); ?>" class="small-text"> <?php esc_html_e( 'segundos', 'mha-forum' ); ?>
							<p class="description"><?php esc_html_e( 'Base para miembros verificados. Usuarios nuevos tendrán un cooldown más estricto y staff queda exento.', 'mha-forum' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="discussion_per_hour"><?php esc_html_e( 'Discusiones por hora', 'mha-forum' ); ?></label></th>
						<td>
							<input type="number" min="1" name="mha_forum_settings[discussion_per_hour]" id="discussion_per_hour" value="<?php echo esc_attr( $settings['discussion_per_hour'] ); ?>" class="small-text">
							<p class="description"><?php esc_html_e( 'Límite base por hora para miembros verificados.', 'mha-forum' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="comment_cooldown"><?php esc_html_e( 'Cooldown de comentarios', 'mha-forum' ); ?></label></th>
						<td>
							<input type="number" min="0" name="mha_forum_settings[comment_cooldown]" id="comment_cooldown" value="<?php echo esc_attr( $settings['comment_cooldown'] ); ?>" class="small-text"> <?php esc_html_e( 'segundos', 'mha-forum' ); ?>
							<p class="description"><?php esc_html_e( 'Tiempo mínimo entre comentarios para miembros verificados.', 'mha-forum' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="comment_per_hour"><?php esc_html_e( 'Comentarios por hora', 'mha-forum' ); ?></label></th>
						<td>
							<input type="number" min="1" name="mha_forum_settings[comment_per_hour]" id="comment_per_hour" value="<?php echo esc_attr( $settings['comment_per_hour'] ); ?>" class="small-text">
							<p class="description"><?php esc_html_e( 'Límite base por hora para miembros verificados.', 'mha-forum' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="report_cooldown"><?php esc_html_e( 'Cooldown de reportes', 'mha-forum' ); ?></label></th>
						<td>
							<input type="number" min="0" name="mha_forum_settings[report_cooldown]" id="report_cooldown" value="<?php echo esc_attr( $settings['report_cooldown'] ); ?>" class="small-text"> <?php esc_html_e( 'segundos', 'mha-forum' ); ?>
							<p class="description"><?php esc_html_e( 'Evita flood de reportes. Staff queda exento.', 'mha-forum' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="report_per_hour"><?php esc_html_e( 'Reportes por hora', 'mha-forum' ); ?></label></th>
						<td>
							<input type="number" min="1" name="mha_forum_settings[report_per_hour]" id="report_per_hour" value="<?php echo esc_attr( $settings['report_per_hour'] ); ?>" class="small-text">
							<p class="description"><?php esc_html_e( 'Límite base por hora para miembros verificados.', 'mha-forum' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="vote_cooldown"><?php esc_html_e( 'Cooldown de votos', 'mha-forum' ); ?></label></th>
						<td>
							<input type="number" min="0" name="mha_forum_settings[vote_cooldown]" id="vote_cooldown" value="<?php echo esc_attr( $settings['vote_cooldown'] ); ?>" class="small-text"> <?php esc_html_e( 'segundos', 'mha-forum' ); ?>
							<p class="description"><?php esc_html_e( 'Déjalo bajo para no entorpecer la interacción normal.', 'mha-forum' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="vote_per_hour"><?php esc_html_e( 'Votos por hora', 'mha-forum' ); ?></label></th>
						<td>
							<input type="number" min="1" name="mha_forum_settings[vote_per_hour]" id="vote_per_hour" value="<?php echo esc_attr( $settings['vote_per_hour'] ); ?>" class="small-text">
							<p class="description"><?php esc_html_e( 'Límite base por hora para miembros verificados.', 'mha-forum' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Reports page.
	 *
	 * @return void
	 */
	public function reports_page() {
		if ( ! current_user_can( Permissions::CAP_VIEW_GLOBAL_REPORTS ) && ! current_user_can( Permissions::CAP_VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'No autorizado.', 'mha-forum' ) );
		}

		$current_status = isset( $_GET['report_status'] ) ? sanitize_key( wp_unslash( $_GET['report_status'] ) ) : '';
		$current_type   = isset( $_GET['report_type'] ) ? sanitize_key( wp_unslash( $_GET['report_type'] ) ) : '';
		$current_search = isset( $_GET['report_search'] ) ? sanitize_text_field( wp_unslash( $_GET['report_search'] ) ) : '';
		$current_resolver = isset( $_GET['report_resolver'] ) ? absint( $_GET['report_resolver'] ) : 0;
		$current_community = isset( $_GET['report_community'] ) ? sanitize_text_field( wp_unslash( $_GET['report_community'] ) ) : '';
		$current_page   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$notice         = isset( $_GET['mha_report_notice'] ) ? sanitize_key( wp_unslash( $_GET['mha_report_notice'] ) ) : '';
		$notice_action  = isset( $_GET['mha_report_action'] ) ? sanitize_key( wp_unslash( $_GET['mha_report_action'] ) ) : '';
		$updated_count  = isset( $_GET['mha_updated'] ) ? absint( $_GET['mha_updated'] ) : 0;

		$community_count = wp_count_terms(
			'mha_community',
			array(
				'hide_empty' => false,
			)
		);

		$stats = array(
			'posts'       => wp_count_posts( 'mha_discussion' ),
			'communities' => is_wp_error( $community_count ) ? 0 : (int) $community_count,
			'users'       => count_users(),
		);
		$report_counts = Reporting::get_report_counts();
		$type_counts   = Reporting::get_type_counts();
		$resolvers     = Reporting::get_resolvers();
		$communities   = Reporting::get_report_communities();
		$report_query  = Reporting::query_reports(
			array(
				'page'        => $current_page,
				'per_page'    => 20,
				'status'      => $current_status,
				'object_type' => $current_type,
				'resolved_by' => $current_resolver,
				'community'   => $current_community,
				'search'      => $current_search,
			)
		);
		$reports       = $report_query['items'];
		$logs          = Moderation_Logs::get_recent_logs( 20 );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Reportes de MHA Forum', 'mha-forum' ); ?></h1>
			<?php $notice_data = $this->get_report_admin_notice( $notice, $notice_action, $updated_count ); ?>
			<?php if ( $notice_data ) : ?>
				<div class="notice <?php echo esc_attr( $notice_data['class'] ); ?> is-dismissible"><p><?php echo esc_html( $notice_data['message'] ); ?></p></div>
			<?php endif; ?>
			<ul>
				<li><?php echo esc_html( sprintf( __( 'Discusiones publicadas: %d', 'mha-forum' ), (int) ( $stats['posts']->publish ?? 0 ) ) ); ?></li>
				<li><?php echo esc_html( sprintf( __( 'Discusiones pendientes: %d', 'mha-forum' ), (int) ( $stats['posts']->pending ?? 0 ) ) ); ?></li>
				<li><?php echo esc_html( sprintf( __( 'Comunidades: %d', 'mha-forum' ), (int) $stats['communities'] ) ); ?></li>
				<li><?php echo esc_html( sprintf( __( 'Usuarios registrados: %d', 'mha-forum' ), (int) ( $stats['users']['total_users'] ?? 0 ) ) ); ?></li>
				<li><?php echo esc_html( sprintf( __( 'Reportes abiertos: %d', 'mha-forum' ), (int) $report_counts[ Reporting::STATUS_OPEN ] ) ); ?></li>
			</ul>
			<form method="get" style="margin:16px 0;">
				<input type="hidden" name="page" value="mha-forum-reports">
				<input type="search" name="report_search" value="<?php echo esc_attr( $current_search ); ?>" placeholder="<?php esc_attr_e( 'Buscar por motivo, contenido, autor o comunidad', 'mha-forum' ); ?>" class="regular-text">
				<select name="report_status">
					<option value=""><?php esc_html_e( 'Todos los estados', 'mha-forum' ); ?></option>
					<option value="<?php echo esc_attr( Reporting::STATUS_OPEN ); ?>" <?php selected( $current_status, Reporting::STATUS_OPEN ); ?>><?php echo esc_html( sprintf( __( 'Abiertos (%d)', 'mha-forum' ), (int) $report_counts[ Reporting::STATUS_OPEN ] ) ); ?></option>
					<option value="<?php echo esc_attr( Reporting::STATUS_IN_REVIEW ); ?>" <?php selected( $current_status, Reporting::STATUS_IN_REVIEW ); ?>><?php echo esc_html( sprintf( __( 'En revisión (%d)', 'mha-forum' ), (int) $report_counts[ Reporting::STATUS_IN_REVIEW ] ) ); ?></option>
					<option value="<?php echo esc_attr( Reporting::STATUS_RESOLVED ); ?>" <?php selected( $current_status, Reporting::STATUS_RESOLVED ); ?>><?php echo esc_html( sprintf( __( 'Resueltos (%d)', 'mha-forum' ), (int) $report_counts[ Reporting::STATUS_RESOLVED ] ) ); ?></option>
					<option value="<?php echo esc_attr( Reporting::STATUS_DISMISSED ); ?>" <?php selected( $current_status, Reporting::STATUS_DISMISSED ); ?>><?php echo esc_html( sprintf( __( 'Descartados (%d)', 'mha-forum' ), (int) $report_counts[ Reporting::STATUS_DISMISSED ] ) ); ?></option>
				</select>
				<select name="report_type">
					<option value=""><?php esc_html_e( 'Todos los tipos', 'mha-forum' ); ?></option>
					<option value="post" <?php selected( $current_type, 'post' ); ?>><?php echo esc_html( sprintf( __( 'Discusiones (%d)', 'mha-forum' ), (int) $type_counts['post'] ) ); ?></option>
					<option value="comment" <?php selected( $current_type, 'comment' ); ?>><?php echo esc_html( sprintf( __( 'Comentarios (%d)', 'mha-forum' ), (int) $type_counts['comment'] ) ); ?></option>
				</select>
				<select name="report_resolver">
					<option value="0"><?php esc_html_e( 'Cualquier moderador', 'mha-forum' ); ?></option>
					<?php foreach ( $resolvers as $resolver_option ) : ?>
						<option value="<?php echo esc_attr( $resolver_option['id'] ); ?>" <?php selected( $current_resolver, (int) $resolver_option['id'] ); ?>><?php echo esc_html( $resolver_option['display_name'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="report_community">
					<option value=""><?php esc_html_e( 'Cualquier comunidad', 'mha-forum' ); ?></option>
					<?php foreach ( $communities as $community_option ) : ?>
						<option value="<?php echo esc_attr( $community_option ); ?>" <?php selected( $current_community, $community_option ); ?>><?php echo esc_html( $community_option ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php submit_button( __( 'Filtrar', 'mha-forum' ), 'secondary', '', false ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=mha-forum-reports' ) ); ?>" class="button"><?php esc_html_e( 'Limpiar', 'mha-forum' ); ?></a>
			</form>
			<h2><?php esc_html_e( 'Cola de reportes', 'mha-forum' ); ?></h2>
			<?php if ( ! $reports ) : ?>
				<p><?php esc_html_e( 'Todavía no hay reportes registrados.', 'mha-forum' ); ?></p>
			<?php else : ?>
				<form id="mha-forum-report-bulk-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0 0 12px;">
					<input type="hidden" name="action" value="mha_forum_update_report">
					<input type="hidden" name="page" value="mha-forum-reports">
					<input type="hidden" name="report_status" value="<?php echo esc_attr( $current_status ); ?>">
					<input type="hidden" name="report_type" value="<?php echo esc_attr( $current_type ); ?>">
					<input type="hidden" name="report_search" value="<?php echo esc_attr( $current_search ); ?>">
					<input type="hidden" name="report_resolver" value="<?php echo esc_attr( $current_resolver ); ?>">
					<input type="hidden" name="report_community" value="<?php echo esc_attr( $current_community ); ?>">
					<input type="hidden" name="paged" value="<?php echo esc_attr( $report_query['page'] ); ?>">
					<?php wp_nonce_field( 'mha_forum_update_report_bulk', 'mha_forum_update_report_bulk_nonce' ); ?>
					<div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin:0 0 12px;">
						<select name="bulk_status">
							<option value=""><?php esc_html_e( 'Acción masiva', 'mha-forum' ); ?></option>
							<option value="<?php echo esc_attr( Reporting::STATUS_IN_REVIEW ); ?>"><?php esc_html_e( 'Marcar en revisión', 'mha-forum' ); ?></option>
							<option value="<?php echo esc_attr( Reporting::STATUS_RESOLVED ); ?>"><?php esc_html_e( 'Resolver seleccionados', 'mha-forum' ); ?></option>
							<option value="<?php echo esc_attr( Reporting::STATUS_DISMISSED ); ?>"><?php esc_html_e( 'Descartar seleccionados', 'mha-forum' ); ?></option>
						</select>
						<input type="text" name="resolution_note" class="regular-text" placeholder="<?php esc_attr_e( 'Nota interna opcional', 'mha-forum' ); ?>">
						<?php submit_button( __( 'Aplicar', 'mha-forum' ), 'secondary', '', false ); ?>
					</div>
				</form>
					<table class="widefat striped">
						<thead>
							<tr>
								<th style="width:32px;"><input type="checkbox" data-mha-select-all-reports></th>
								<th><?php esc_html_e( 'Estado', 'mha-forum' ); ?></th>
								<th><?php esc_html_e( 'Tipo', 'mha-forum' ); ?></th>
								<th><?php esc_html_e( 'Contenido', 'mha-forum' ); ?></th>
								<th><?php esc_html_e( 'Motivo', 'mha-forum' ); ?></th>
								<th><?php esc_html_e( 'Reportado por', 'mha-forum' ); ?></th>
								<th><?php esc_html_e( 'Resolución', 'mha-forum' ); ?></th>
								<th><?php esc_html_e( 'Fecha', 'mha-forum' ); ?></th>
								<th><?php esc_html_e( 'Acciones', 'mha-forum' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $reports as $report ) : ?>
								<?php
								$target    = Reporting::get_target_context( $report );
								$reporter  = get_userdata( (int) $report['user_id'] );
								$resolver  = ! empty( $report['resolved_by'] ) ? get_userdata( (int) $report['resolved_by'] ) : null;
								$resolve_url = wp_nonce_url(
									add_query_arg(
										array(
											'action'        => 'mha_forum_update_report',
											'report_id'     => absint( $report['id'] ),
											'status'        => Reporting::STATUS_RESOLVED,
											'page'          => 'mha-forum-reports',
											'report_status' => $current_status,
											'report_type'   => $current_type,
											'report_search' => $current_search,
											'report_resolver' => $current_resolver,
											'report_community' => $current_community,
											'paged'         => $report_query['page'],
										),
										admin_url( 'admin-post.php' )
									),
									'mha_forum_update_report_' . absint( $report['id'] )
								);
								$dismiss_url = wp_nonce_url(
									add_query_arg(
										array(
											'action'        => 'mha_forum_update_report',
											'report_id'     => absint( $report['id'] ),
											'status'        => Reporting::STATUS_DISMISSED,
											'page'          => 'mha-forum-reports',
											'report_status' => $current_status,
											'report_type'   => $current_type,
											'report_search' => $current_search,
											'report_resolver' => $current_resolver,
											'report_community' => $current_community,
											'paged'         => $report_query['page'],
										),
										admin_url( 'admin-post.php' )
									),
									'mha_forum_update_report_' . absint( $report['id'] )
								);
								$review_url = wp_nonce_url(
									add_query_arg(
										array(
											'action'        => 'mha_forum_update_report',
											'report_id'     => absint( $report['id'] ),
											'status'        => Reporting::STATUS_IN_REVIEW,
											'page'          => 'mha-forum-reports',
											'report_status' => $current_status,
											'report_type'   => $current_type,
											'report_search' => $current_search,
											'report_resolver' => $current_resolver,
											'report_community' => $current_community,
											'paged'         => $report_query['page'],
										),
										admin_url( 'admin-post.php' )
									),
									'mha_forum_update_report_' . absint( $report['id'] )
								);
								$quick_action = $this->get_report_quick_content_action( $report );
								$can_inline_update = in_array( $report['status'], array( Reporting::STATUS_OPEN, Reporting::STATUS_IN_REVIEW ), true );
								$show_inline_form  = $can_inline_update || $quick_action;
								?>
								<tr>
									<td><input type="checkbox" name="report_ids[]" value="<?php echo esc_attr( $report['id'] ); ?>" form="mha-forum-report-bulk-form"></td>
									<td><?php echo esc_html( ucfirst( (string) $report['status'] ) ); ?></td>
									<td><?php echo esc_html( $target['type_label'] ); ?></td>
									<td>
										<?php if ( $target['url'] ) : ?>
											<strong><a href="<?php echo esc_url( $target['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $target['label'] ); ?></a></strong>
										<?php else : ?>
											<strong><?php echo esc_html( $target['label'] ); ?></strong>
										<?php endif; ?>
										<div><?php echo esc_html( $target['snippet'] ?: __( 'Sin extracto disponible.', 'mha-forum' ) ); ?></div>
										<div>
											<small>
												<?php echo esc_html( sprintf( __( 'Autor: %s', 'mha-forum' ), $target['author_label'] ) ); ?>
												<?php if ( ! empty( $target['community'] ) ) : ?>
													<?php echo esc_html( ' · ' . sprintf( __( 'Comunidad: %s', 'mha-forum' ), $target['community'] ) ); ?>
												<?php endif; ?>
											</small>
										</div>
									</td>
									<td>
										<strong><?php echo esc_html( $report['reason'] ); ?></strong>
										<?php if ( ! empty( $report['details'] ) ) : ?>
											<p><?php echo esc_html( $report['details'] ); ?></p>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( $reporter ? $reporter->display_name : __( 'Usuario desconocido', 'mha-forum' ) ); ?></td>
									<td>
										<?php if ( Reporting::STATUS_OPEN === $report['status'] ) : ?>
											<span><?php esc_html_e( 'Pendiente', 'mha-forum' ); ?></span>
										<?php elseif ( Reporting::STATUS_IN_REVIEW === $report['status'] ) : ?>
											<div><strong><?php echo esc_html( $resolver ? $resolver->display_name : __( 'Staff', 'mha-forum' ) ); ?></strong></div>
											<div><small><?php esc_html_e( 'En revisión', 'mha-forum' ); ?></small></div>
											<?php if ( ! empty( $report['resolution_note'] ) ) : ?>
												<div><em><?php echo esc_html( $report['resolution_note'] ); ?></em></div>
											<?php endif; ?>
										<?php else : ?>
											<div><strong><?php echo esc_html( $resolver ? $resolver->display_name : __( 'Staff', 'mha-forum' ) ); ?></strong></div>
											<div><small><?php echo esc_html( get_date_from_gmt( (string) $report['resolved_at'], 'Y-m-d H:i' ) ); ?></small></div>
											<?php if ( ! empty( $report['resolution_note'] ) ) : ?>
												<div><em><?php echo esc_html( $report['resolution_note'] ); ?></em></div>
											<?php endif; ?>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( get_date_from_gmt( $report['created_at'], 'Y-m-d H:i' ) ); ?></td>
									<td>
										<?php if ( Reporting::STATUS_OPEN === $report['status'] ) : ?>
											<a href="<?php echo esc_url( $review_url ); ?>"><?php esc_html_e( 'En revisión', 'mha-forum' ); ?></a>
											|
											<a href="<?php echo esc_url( $resolve_url ); ?>"><?php esc_html_e( 'Resolver', 'mha-forum' ); ?></a>
											|
											<a href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Descartar', 'mha-forum' ); ?></a>
										<?php elseif ( Reporting::STATUS_IN_REVIEW === $report['status'] ) : ?>
											<a href="<?php echo esc_url( $resolve_url ); ?>"><?php esc_html_e( 'Resolver', 'mha-forum' ); ?></a>
											|
											<a href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Descartar', 'mha-forum' ); ?></a>
										<?php else : ?>
											<span><?php esc_html_e( 'Cerrado', 'mha-forum' ); ?></span>
										<?php endif; ?>
										<?php if ( $show_inline_form ) : ?>
											<div style="margin-top:10px;">
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:grid;gap:8px;min-width:240px;">
													<input type="hidden" name="action" value="mha_forum_update_report">
													<input type="hidden" name="page" value="mha-forum-reports">
													<input type="hidden" name="report_id" value="<?php echo esc_attr( $report['id'] ); ?>">
													<input type="hidden" name="report_status" value="<?php echo esc_attr( $current_status ); ?>">
													<input type="hidden" name="report_type" value="<?php echo esc_attr( $current_type ); ?>">
													<input type="hidden" name="report_search" value="<?php echo esc_attr( $current_search ); ?>">
													<input type="hidden" name="report_resolver" value="<?php echo esc_attr( $current_resolver ); ?>">
													<input type="hidden" name="report_community" value="<?php echo esc_attr( $current_community ); ?>">
													<input type="hidden" name="paged" value="<?php echo esc_attr( $report_query['page'] ); ?>">
													<?php wp_nonce_field( 'mha_forum_update_report_single_' . absint( $report['id'] ), 'mha_forum_update_report_single_nonce' ); ?>
													<input type="text" name="resolution_note_single" value="" placeholder="<?php esc_attr_e( 'Nota breve para esta acción', 'mha-forum' ); ?>" class="regular-text" style="width:100%;">
													<div style="display:flex;flex-wrap:wrap;gap:6px;">
														<?php if ( Reporting::STATUS_OPEN === $report['status'] ) : ?>
															<button type="submit" class="button button-secondary" name="single_status" value="<?php echo esc_attr( Reporting::STATUS_IN_REVIEW ); ?>"><?php esc_html_e( 'En revisión', 'mha-forum' ); ?></button>
														<?php endif; ?>
														<?php if ( $can_inline_update ) : ?>
															<button type="submit" class="button button-primary" name="single_status" value="<?php echo esc_attr( Reporting::STATUS_RESOLVED ); ?>"><?php esc_html_e( 'Resolver', 'mha-forum' ); ?></button>
															<button type="submit" class="button button-secondary" name="single_status" value="<?php echo esc_attr( Reporting::STATUS_DISMISSED ); ?>"><?php esc_html_e( 'Descartar', 'mha-forum' ); ?></button>
														<?php endif; ?>
														<?php if ( $quick_action ) : ?>
															<button type="submit" class="button" name="moderation_action" value="<?php echo esc_attr( $quick_action['action'] ); ?>"><?php echo esc_html( $quick_action['label'] ); ?></button>
														<?php endif; ?>
													</div>
												</form>
											</div>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php if ( $report_query['total_pages'] > 1 ) : ?>
					<div class="tablenav" style="margin-top:12px;">
						<div class="tablenav-pages">
							<span class="displaying-num"><?php echo esc_html( sprintf( __( '%d reportes', 'mha-forum' ), (int) $report_query['total'] ) ); ?></span>
							<?php
							echo wp_kses_post(
								paginate_links(
									array(
										'base'      => add_query_arg(
											array(
												'page'            => 'mha-forum-reports',
												'report_status'   => $current_status,
												'report_type'     => $current_type,
												'report_search'   => $current_search,
												'report_resolver' => $current_resolver,
												'report_community' => $current_community,
												'paged'           => '%#%',
											),
											admin_url( 'admin.php' )
										),
										'format'    => '',
										'current'   => (int) $report_query['page'],
										'total'     => (int) $report_query['total_pages'],
										'prev_text' => __( '&laquo;', 'mha-forum' ),
										'next_text' => __( '&raquo;', 'mha-forum' ),
									)
								)
							);
							?>
						</div>
					</div>
				<?php endif; ?>
				<script>
					document.addEventListener('DOMContentLoaded', function () {
						var master = document.querySelector('[data-mha-select-all-reports]');
						if (!master) {
							return;
						}
						master.addEventListener('change', function () {
							document.querySelectorAll('input[name="report_ids[]"]').forEach(function (checkbox) {
								checkbox.checked = master.checked;
							});
						});
					});
				</script>
			<?php endif; ?>
			<h2><?php esc_html_e( 'Actividad reciente de moderación', 'mha-forum' ); ?></h2>
			<?php if ( ! $logs ) : ?>
				<p><?php esc_html_e( 'Todavía no hay acciones de moderación registradas.', 'mha-forum' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Acción', 'mha-forum' ); ?></th>
							<th><?php esc_html_e( 'Actor', 'mha-forum' ); ?></th>
							<th><?php esc_html_e( 'Objetivo', 'mha-forum' ); ?></th>
							<th><?php esc_html_e( 'Autor objetivo', 'mha-forum' ); ?></th>
							<th><?php esc_html_e( 'Fecha', 'mha-forum' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $logs as $log ) : ?>
							<?php
							$actor         = get_userdata( (int) $log['actor_user_id'] );
							$target_author = get_userdata( (int) $log['target_author_id'] );
							?>
							<tr>
								<td><?php echo esc_html( (string) $log['action'] ); ?></td>
								<td><?php echo esc_html( $actor ? $actor->display_name : __( 'Usuario desconocido', 'mha-forum' ) ); ?></td>
								<td><?php echo esc_html( sprintf( '%s #%d', (string) $log['target_type'], (int) $log['target_id'] ) ); ?></td>
								<td><?php echo esc_html( $target_author ? $target_author->display_name : '—' ); ?></td>
								<td><?php echo esc_html( get_date_from_gmt( $log['created_at'], 'Y-m-d H:i' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Update a report status from admin actions.
	 *
	 * @return void
	 */
	public function update_report() {
		if ( ! current_user_can( Permissions::CAP_VIEW_REPORTS ) && ! current_user_can( Permissions::CAP_VIEW_GLOBAL_REPORTS ) ) {
			wp_die( esc_html__( 'No autorizado.', 'mha-forum' ) );
		}

		$current_status = isset( $_REQUEST['report_status'] ) ? sanitize_key( wp_unslash( $_REQUEST['report_status'] ) ) : '';
		$current_type   = isset( $_REQUEST['report_type'] ) ? sanitize_key( wp_unslash( $_REQUEST['report_type'] ) ) : '';
		$current_search = isset( $_REQUEST['report_search'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['report_search'] ) ) : '';
		$current_resolver = isset( $_REQUEST['report_resolver'] ) ? absint( $_REQUEST['report_resolver'] ) : 0;
		$current_community = isset( $_REQUEST['report_community'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['report_community'] ) ) : '';
		$current_page   = isset( $_REQUEST['paged'] ) ? max( 1, absint( $_REQUEST['paged'] ) ) : 1;
		$redirect_url   = add_query_arg(
			array_filter(
				array(
					'page'          => 'mha-forum-reports',
					'report_status' => $current_status,
					'report_type'   => $current_type,
					'report_search' => $current_search,
					'report_resolver' => $current_resolver,
					'report_community' => $current_community,
					'paged'         => $current_page,
				)
			),
			admin_url( 'admin.php' )
		);

		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			if ( ! empty( $_POST['report_ids'] ) ) {
				check_admin_referer( 'mha_forum_update_report_bulk', 'mha_forum_update_report_bulk_nonce' );

				$report_ids = array_map( 'absint', (array) wp_unslash( $_POST['report_ids'] ) );
				$status     = isset( $_POST['bulk_status'] ) ? sanitize_key( wp_unslash( $_POST['bulk_status'] ) ) : '';
				$note       = isset( $_POST['resolution_note'] ) ? sanitize_text_field( wp_unslash( $_POST['resolution_note'] ) ) : '';

				if ( $report_ids && in_array( $status, array( Reporting::STATUS_IN_REVIEW, Reporting::STATUS_RESOLVED, Reporting::STATUS_DISMISSED ), true ) ) {
					$updated = Reporting::bulk_update_report_status( $report_ids, $status, get_current_user_id(), $note );
					if ( $updated > 0 ) {
						$redirect_url = $this->add_report_notice_args( $redirect_url, 'updated', 'bulk_' . $status, $updated );
					} else {
						$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', 'update_failed' );
					}
				} else {
					$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', 'invalid_action' );
				}
			} else {
				$report_id = isset( $_POST['report_id'] ) ? absint( $_POST['report_id'] ) : 0;
				check_admin_referer( 'mha_forum_update_report_single_' . $report_id, 'mha_forum_update_report_single_nonce' );

				$note              = isset( $_POST['resolution_note_single'] ) ? sanitize_text_field( wp_unslash( $_POST['resolution_note_single'] ) ) : '';
				$single_status     = isset( $_POST['single_status'] ) ? sanitize_key( wp_unslash( $_POST['single_status'] ) ) : '';
				$moderation_action = isset( $_POST['moderation_action'] ) ? sanitize_key( wp_unslash( $_POST['moderation_action'] ) ) : '';
				$report            = $report_id > 0 ? Reporting::get_report( $report_id ) : null;

				if ( ! $report ) {
					$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', 'target_missing' );
				} elseif ( in_array( $single_status, array( Reporting::STATUS_IN_REVIEW, Reporting::STATUS_RESOLVED, Reporting::STATUS_DISMISSED ), true ) ) {
					if ( $report['status'] === $single_status ) {
						$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', 'invalid_transition' );
					} elseif ( Reporting::update_report_status( $report_id, $single_status, get_current_user_id(), $note ) ) {
						$redirect_url = $this->add_report_notice_args( $redirect_url, 'updated', $single_status, 1 );
					} else {
						$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', 'update_failed' );
					}
				} elseif ( $report_id > 0 && in_array( $moderation_action, array( 'soft_delete', 'restore' ), true ) ) {
					$result = $this->handle_report_target_moderation_action( $report_id, $moderation_action );
					if ( is_wp_error( $result ) ) {
						$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', $result->get_error_code() );
					} else {
						$object_prefix = 'post' === $report['object_type'] ? 'discussion' : 'comment';
						$redirect_url  = $this->add_report_notice_args( $redirect_url, 'updated', $object_prefix . '_' . ( 'soft_delete' === $moderation_action ? 'soft_deleted' : 'restored' ), 1 );
					}
				} else {
					$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', 'invalid_action' );
				}
			}

			wp_safe_redirect( $redirect_url );
			exit;
		}

		$report_id = isset( $_GET['report_id'] ) ? absint( $_GET['report_id'] ) : 0;
		$status    = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';

		check_admin_referer( 'mha_forum_update_report_' . $report_id );

		if ( $report_id > 0 && in_array( $status, array( Reporting::STATUS_IN_REVIEW, Reporting::STATUS_RESOLVED, Reporting::STATUS_DISMISSED ), true ) ) {
			$report = Reporting::get_report( $report_id );
			if ( ! $report ) {
				$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', 'target_missing' );
			} elseif ( $report['status'] === $status ) {
				$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', 'invalid_transition' );
			} elseif ( Reporting::update_report_status( $report_id, $status, get_current_user_id() ) ) {
				$redirect_url = $this->add_report_notice_args( $redirect_url, 'updated', $status, 1 );
			} else {
				$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', 'update_failed' );
			}
		} else {
			$redirect_url = $this->add_report_notice_args( $redirect_url, 'error', 'invalid_action' );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Get quick moderation action for a report target.
	 *
	 * @param array<string, mixed> $report Report row.
	 * @return array<string, string>|null
	 */
	protected function get_report_quick_content_action( $report ) {
		$user_id = get_current_user_id();

		if ( 'post' === ( $report['object_type'] ?? '' ) ) {
			$post = get_post( (int) $report['object_id'] );
			if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type ) {
				return null;
			}

			if ( ! current_user_can( Permissions::CAP_HIDE_CONTENT ) || ! Permission_Service::can_moderate_discussion( $user_id, $post ) ) {
				return null;
			}

			return Soft_Delete::is_discussion_soft_deleted( $post )
				? array(
					'action' => 'restore',
					'label'  => __( 'Restaurar discusión', 'mha-forum' ),
				)
				: array(
					'action' => 'soft_delete',
					'label'  => __( 'Retirar discusión', 'mha-forum' ),
				);
		}

		if ( 'comment' === ( $report['object_type'] ?? '' ) ) {
			$comment = get_comment( (int) $report['object_id'] );
			if ( ! $comment instanceof \WP_Comment || 'mha_discussion' !== get_post_type( $comment->comment_post_ID ) || ! current_user_can( Permissions::CAP_MODERATE_COMMENTS ) ) {
				return null;
			}

			return Soft_Delete::is_comment_soft_deleted( $comment )
				? array(
					'action' => 'restore',
					'label'  => __( 'Restaurar comentario', 'mha-forum' ),
				)
				: array(
					'action' => 'soft_delete',
					'label'  => __( 'Retirar comentario', 'mha-forum' ),
				);
		}

		return null;
	}

	/**
	 * Apply a soft delete/restore action to the target of a report.
	 *
	 * @param int    $report_id Report ID.
	 * @param string $action Action key.
	 * @return bool
	 */
	protected function handle_report_target_moderation_action( $report_id, $action ) {
		$report   = Reporting::get_report( $report_id );
		$user_id  = get_current_user_id();

		if ( ! $report || ! in_array( $action, array( 'soft_delete', 'restore' ), true ) ) {
			return new \WP_Error( 'invalid_action', __( 'No se pudo completar la acción.', 'mha-forum' ) );
		}

		$context = array(
			'source'    => 'admin_report_queue',
			'report_id' => absint( $report_id ),
		);

		if ( 'post' === $report['object_type'] ) {
			$post = get_post( (int) $report['object_id'] );
			if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type ) {
				return new \WP_Error( 'target_missing', __( 'El contenido ya no está disponible.', 'mha-forum' ) );
			}

			if ( ! current_user_can( Permissions::CAP_HIDE_CONTENT ) || ! Permission_Service::can_moderate_discussion( $user_id, $post ) ) {
				return new \WP_Error( 'permission_denied', __( 'No tienes permiso para realizar esta acción.', 'mha-forum' ) );
			}

			if ( 'soft_delete' === $action && Soft_Delete::is_discussion_soft_deleted( $post ) ) {
				return new \WP_Error( 'invalid_transition', __( 'La acción ya no aplica al estado actual.', 'mha-forum' ) );
			}

			if ( 'restore' === $action && ! Soft_Delete::is_discussion_soft_deleted( $post ) ) {
				return new \WP_Error( 'invalid_transition', __( 'La acción ya no aplica al estado actual.', 'mha-forum' ) );
			}

			$result = 'soft_delete' === $action
				? Soft_Delete::soft_delete_discussion( $post->ID, $user_id, $context )
				: Soft_Delete::restore_discussion( $post->ID, $user_id, $context );

			return $result ? true : new \WP_Error( 'update_failed', __( 'No se pudo completar la acción.', 'mha-forum' ) );
		}

		if ( 'comment' === $report['object_type'] ) {
			$comment = get_comment( (int) $report['object_id'] );
			if ( ! $comment instanceof \WP_Comment || 'mha_discussion' !== get_post_type( $comment->comment_post_ID ) || ! current_user_can( Permissions::CAP_MODERATE_COMMENTS ) ) {
				if ( ! $comment instanceof \WP_Comment || 'mha_discussion' !== get_post_type( $comment->comment_post_ID ) ) {
					return new \WP_Error( 'target_missing', __( 'El contenido ya no está disponible.', 'mha-forum' ) );
				}

				return new \WP_Error( 'permission_denied', __( 'No tienes permiso para realizar esta acción.', 'mha-forum' ) );
			}

			if ( 'soft_delete' === $action && Soft_Delete::is_comment_soft_deleted( $comment ) ) {
				return new \WP_Error( 'invalid_transition', __( 'La acción ya no aplica al estado actual.', 'mha-forum' ) );
			}

			if ( 'restore' === $action && ! Soft_Delete::is_comment_soft_deleted( $comment ) ) {
				return new \WP_Error( 'invalid_transition', __( 'La acción ya no aplica al estado actual.', 'mha-forum' ) );
			}

			$result = 'soft_delete' === $action
				? Soft_Delete::soft_delete_comment( $comment->comment_ID, $user_id, $context )
				: Soft_Delete::restore_comment( $comment->comment_ID, $user_id, $context );

			return $result ? true : new \WP_Error( 'update_failed', __( 'No se pudo completar la acción.', 'mha-forum' ) );
		}

		return new \WP_Error( 'invalid_action', __( 'No se pudo completar la acción.', 'mha-forum' ) );
	}

	/**
	 * Attach notice query args to a redirect URL.
	 *
	 * @param string $url Redirect URL.
	 * @param string $notice Notice kind.
	 * @param string $action Notice action.
	 * @param int    $count Updated count.
	 * @return string
	 */
	protected function add_report_notice_args( $url, $notice, $action, $count = 0 ) {
		return add_query_arg(
			array(
				'mha_report_notice' => sanitize_key( $notice ),
				'mha_report_action' => sanitize_key( $action ),
				'mha_updated'       => max( 0, (int) $count ),
			),
			$url
		);
	}

	/**
	 * Build admin notice config for reports screen.
	 *
	 * @param string $notice Notice kind.
	 * @param string $action Action key.
	 * @param int    $count Affected items.
	 * @return array<string, string>|null
	 */
	protected function get_report_admin_notice( $notice, $action, $count ) {
		$messages = array(
			'in_review'                => __( 'Reporte marcado en revisión.', 'mha-forum' ),
			'resolved'                 => __( 'Reporte resuelto correctamente.', 'mha-forum' ),
			'dismissed'                => __( 'Reporte descartado.', 'mha-forum' ),
			'discussion_soft_deleted'  => __( 'Discusión retirada.', 'mha-forum' ),
			'discussion_restored'      => __( 'Discusión restaurada.', 'mha-forum' ),
			'comment_soft_deleted'     => __( 'Comentario retirado.', 'mha-forum' ),
			'comment_restored'         => __( 'Comentario restaurado.', 'mha-forum' ),
			'bulk_in_review'           => sprintf( __( 'Se marcaron %d reporte(s) en revisión.', 'mha-forum' ), $count ),
			'bulk_resolved'            => sprintf( __( 'Se resolvieron %d reporte(s).', 'mha-forum' ), $count ),
			'bulk_dismissed'           => sprintf( __( 'Se descartaron %d reporte(s).', 'mha-forum' ), $count ),
			'permission_denied'        => __( 'No tienes permiso para realizar esta acción.', 'mha-forum' ),
			'target_missing'           => __( 'El contenido ya no está disponible.', 'mha-forum' ),
			'invalid_transition'       => __( 'La acción ya no aplica al estado actual.', 'mha-forum' ),
			'update_failed'            => __( 'No se pudo completar la acción.', 'mha-forum' ),
			'invalid_action'           => __( 'No se pudo completar la acción.', 'mha-forum' ),
		);

		if ( 'updated' === $notice && isset( $messages[ $action ] ) ) {
			return array(
				'class'   => 'notice-success',
				'message' => $messages[ $action ],
			);
		}

		if ( 'error' === $notice && isset( $messages[ $action ] ) ) {
			return array(
				'class'   => 'notice-error',
				'message' => $messages[ $action ],
			);
		}

		return null;
	}

	/**
	 * Toggle pinned/locked flags.
	 *
	 * @return void
	 */
	public function toggle_flag() {
		check_admin_referer( 'mha_forum_toggle_flag' );

		$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
		$flag    = isset( $_GET['flag'] ) ? sanitize_key( wp_unslash( $_GET['flag'] ) ) : '';
		if ( ! in_array( $flag, array( 'mha_pinned', 'mha_locked' ), true ) ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=mha_discussion' ) );
			exit;
		}

		$user_id = get_current_user_id();
		$allowed = 'mha_pinned' === $flag
			? Permission_Service::can_pin_discussion( $user_id, $post_id )
			: Permission_Service::can_lock_discussion( $user_id, $post_id );

		if ( ! $allowed ) {
			wp_die( esc_html__( 'No autorizado.', 'mha-forum' ) );
		}

		$current = (int) get_post_meta( $post_id, $flag, true );
		$updated = $current ? 0 : 1;
		update_post_meta( $post_id, $flag, $updated );

		$action = 'mha_pinned' === $flag
			? ( $updated ? 'discussion_pinned' : 'discussion_unpinned' )
			: ( $updated ? 'discussion_locked' : 'discussion_unlocked' );

		Moderation_Logs::log(
			$action,
			$user_id,
			'post',
			$post_id,
			Moderation_Logs::get_target_author_id( 'post', $post_id ),
			array(
				'source' => 'admin_post',
				'flag'   => $flag,
				'value'  => $updated,
			)
		);

		wp_safe_redirect( admin_url( 'edit.php?post_type=mha_discussion' ) );
		exit;
	}

	/**
	 * Register moderation metabox.
	 *
	 * @return void
	 */
	public function meta_boxes() {
		$user_id = get_current_user_id();
		if (
			! current_user_can( Permissions::CAP_PIN_DISCUSSIONS )
			&& ! current_user_can( Permissions::CAP_LOCK_DISCUSSIONS )
			&& ! current_user_can( Permissions::CAP_MANAGE_FORUM_TOOLS )
		) {
			return;
		}

		add_meta_box(
			'mha_forum_moderation',
			__( 'Moderación del foro', 'mha-forum' ),
			array( $this, 'render_moderation_box' ),
			'mha_discussion',
			'side',
			'high'
		);
	}

	/**
	 * Render moderation box.
	 *
	 * @param \WP_Post $post Post object.
	 * @return void
	 */
	public function render_moderation_box( $post ) {
		wp_nonce_field( 'mha_forum_moderation_meta', 'mha_forum_moderation_meta_nonce' );
		?>
		<?php if ( Permission_Service::can_pin_discussion( get_current_user_id(), $post ) ) : ?>
			<p><label><input type="checkbox" name="mha_pinned" value="1" <?php checked( (int) get_post_meta( $post->ID, 'mha_pinned', true ), 1 ); ?>> <?php esc_html_e( 'Fijar discusión', 'mha-forum' ); ?></label></p>
		<?php endif; ?>
		<?php if ( Permission_Service::can_lock_discussion( get_current_user_id(), $post ) ) : ?>
			<p><label><input type="checkbox" name="mha_locked" value="1" <?php checked( (int) get_post_meta( $post->ID, 'mha_locked', true ), 1 ); ?>> <?php esc_html_e( 'Cerrar comentarios', 'mha-forum' ); ?></label></p>
		<?php endif; ?>
		<?php if ( current_user_can( Permissions::CAP_MANAGE_FORUM_TOOLS ) && Permission_Service::can_moderate_discussion( get_current_user_id(), $post ) ) : ?>
			<p><label for="mha_featured_score"><?php esc_html_e( 'Score trending manual', 'mha-forum' ); ?></label></p>
			<input type="number" step="0.01" name="mha_trending" id="mha_featured_score" value="<?php echo esc_attr( get_post_meta( $post->ID, 'mha_trending', true ) ); ?>" class="widefat">
		<?php endif; ?>
		<?php
	}

	/**
	 * Save discussion moderation fields.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function save_discussion_meta( $post_id ) {
		if ( ! isset( $_POST['mha_forum_moderation_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mha_forum_moderation_meta_nonce'] ) ), 'mha_forum_moderation_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( 'mha_discussion' !== get_post_type( $post_id ) ) {
			return;
		}

		$user_id = get_current_user_id();

		if ( Permission_Service::can_pin_discussion( $user_id, $post_id ) ) {
			$current_pinned = (int) get_post_meta( $post_id, 'mha_pinned', true );
			$new_pinned     = ! empty( $_POST['mha_pinned'] ) ? 1 : 0;
			update_post_meta( $post_id, 'mha_pinned', $new_pinned );
			if ( $current_pinned !== $new_pinned ) {
				Moderation_Logs::log(
					$new_pinned ? 'discussion_pinned' : 'discussion_unpinned',
					$user_id,
					'post',
					$post_id,
					Moderation_Logs::get_target_author_id( 'post', $post_id ),
					array(
						'source' => 'metabox',
					)
				);
			}
		}

		if ( Permission_Service::can_lock_discussion( $user_id, $post_id ) ) {
			$current_locked = (int) get_post_meta( $post_id, 'mha_locked', true );
			$new_locked     = ! empty( $_POST['mha_locked'] ) ? 1 : 0;
			update_post_meta( $post_id, 'mha_locked', $new_locked );
			if ( $current_locked !== $new_locked ) {
				Moderation_Logs::log(
					$new_locked ? 'discussion_locked' : 'discussion_unlocked',
					$user_id,
					'post',
					$post_id,
					Moderation_Logs::get_target_author_id( 'post', $post_id ),
					array(
						'source' => 'metabox',
					)
				);
			}
		}

		if ( current_user_can( Permissions::CAP_MANAGE_FORUM_TOOLS ) && Permission_Service::can_moderate_discussion( $user_id, $post_id ) && isset( $_POST['mha_trending'] ) ) {
			update_post_meta( $post_id, 'mha_trending', (float) wp_unslash( $_POST['mha_trending'] ) );
		}
	}

	/**
	 * Add admin columns.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function columns( $columns ) {
		$columns['mha_status_flags'] = __( 'Flags', 'mha-forum' );
		$columns['mha_score']        = __( 'Score', 'mha-forum' );
		$columns['mha_comments']     = __( 'Comentarios', 'mha-forum' );
		return $columns;
	}

	/**
	 * Render custom column content.
	 *
	 * @param string $column Column key.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function column_content( $column, $post_id ) {
		if ( 'mha_status_flags' === $column ) {
			$flags = array();
			if ( get_post_meta( $post_id, 'mha_pinned', true ) ) {
				$flags[] = __( 'Fijado', 'mha-forum' );
			}
			if ( get_post_meta( $post_id, 'mha_locked', true ) ) {
				$flags[] = __( 'Cerrado', 'mha-forum' );
			}
			echo esc_html( $flags ? implode( ' / ', $flags ) : __( 'Normal', 'mha-forum' ) );
		}

		if ( 'mha_score' === $column ) {
			echo esc_html( (string) (int) get_post_meta( $post_id, 'mha_score', true ) );
		}

		if ( 'mha_comments' === $column ) {
			echo esc_html( (string) (int) get_post_meta( $post_id, 'mha_comment_count', true ) );
		}
	}
}
