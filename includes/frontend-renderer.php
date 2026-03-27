<?php
/**
 * Frontend rendering and public view helpers.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Frontend_Renderer {
	public static function get_shell_classes( $base ) {
		return Frontend_Context::get_shell_classes( $base );
	}

	public static function get_page_wrapper_classes( $modifier = '' ) {
		return Frontend_Context::get_page_wrapper_classes( $modifier );
	}

	public static function get_page_inner_classes() {
		return Frontend_Context::get_page_inner_classes();
	}

	public static function is_discussion_view() {
		return Frontend_Context::is_discussion_view();
	}

	public static function is_community_view() {
		return Frontend_Context::is_community_view();
	}

	public static function is_forum_page() {
		return Frontend_Context::is_forum_page();
	}

	public static function can_moderate_discussion( $post_id ) {
		return Frontend_Context::can_moderate_discussion( $post_id );
	}

	public static function get_discussions( $args = array() ) {
		return Frontend_Queries::get_discussions( $args );
	}

	/**
	 * Forum feed renderer.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return string
	 */
	public static function render_feed( $args = array() ) {
		return Templates::render( 'forum-feed.php', Frontend_View_Models::build_feed( $args ) );
	}

	/**
	 * Render create form.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return string
	 */
	public static function render_create_form( $args = array() ) {
		$data = Frontend_View_Models::build_create_form( $args );
		if ( null === $data ) {
			return '<div class="mha-forum__notice mha-forum__notice--soft">' . esc_html__( 'No puedes crear una discusión en esta comunidad.', 'mha-forum' ) . '</div>';
		}

		return Templates::render( 'forms/create-discussion.php', $data );
	}

	/**
	 * Render single discussion.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function render_single_discussion( $post_id = 0 ) {
		$data = Frontend_View_Models::build_single_discussion( $post_id );
		if ( null === $data ) {
			return '';
		}

		$post = $data['post'];

		if ( ! Permission_Service::can_view_discussion( get_current_user_id(), $post ) ) {
			$login_url = Settings::get_setting( 'login_url', wp_login_url( get_permalink( $post ) ) );
			if ( is_user_logged_in() ) {
				return '<div class="mha-forum__notice mha-forum__notice--soft">' . esc_html__( 'No tienes acceso a esta discusión porque pertenece a una comunidad restringida por curso.', 'mha-forum' ) . '</div>';
			}

			return '<div class="mha-forum__notice mha-forum__notice--soft">' . sprintf( wp_kses_post( __( 'Inicia sesión para verificar tu acceso al curso. <a href="%s">Entrar</a>', 'mha-forum' ) ), esc_url( $login_url ) ) . '</div>';
		}

		return Templates::render( 'single-discussion-content.php', $data );
	}

	/**
	 * Render community grid.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public static function render_communities( $args = array() ) {
		return Templates::render( 'communities.php', Frontend_View_Models::build_communities( $args ) );
	}

	/**
	 * Render search form.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public static function render_search( $args = array() ) {
		return Templates::render( 'search-form.php', Frontend_View_Models::build_search( $args ) );
	}

	/**
	 * Render filter tabs.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public static function render_filters( $args = array() ) {
		return Templates::render( 'filter-tabs.php', Frontend_View_Models::build_filters( $args ) );
	}

	/**
	 * Render user profile.
	 *
	 * @param mixed $user User param.
	 * @return string
	 */
	public static function render_profile( $user = null ) {
		$data = Frontend_View_Models::build_profile( $user );
		if ( null === $data ) {
			return '';
		}

		return Templates::render( 'user-profile.php', $data );
	}

	/**
	 * Render vote UI.
	 *
	 * @param string $object_type post|comment.
	 * @param int    $object_id Object ID.
	 * @return string
	 */
	public static function render_vote_buttons( $object_type, $object_id ) {
		return Templates::render( 'parts/vote-buttons.php', Frontend_View_Models::build_vote_buttons( $object_type, $object_id ) );
	}
}
