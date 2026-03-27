<?php
/**
 * Shortcodes.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Shortcodes {
	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_shortcode( 'mha_forum_home', array( $this, 'home' ) );
		add_shortcode( 'mha_forum_discussions', array( $this, 'discussions' ) );
		add_shortcode( 'mha_forum_create', array( $this, 'create' ) );
		add_shortcode( 'mha_forum_community', array( $this, 'community' ) );
		add_shortcode( 'mha_forum_post', array( $this, 'post' ) );
		add_shortcode( 'mha_forum_profile', array( $this, 'profile' ) );
		add_shortcode( 'mha_forum_trending', array( $this, 'trending' ) );
		add_shortcode( 'mha_forum_comments', array( $this, 'comments' ) );
		add_shortcode( 'mha_forum_vote_buttons', array( $this, 'vote_buttons' ) );
		add_shortcode( 'mha_forum_search', array( $this, 'search' ) );
		add_shortcode( 'mha_forum_filters', array( $this, 'filters' ) );
		add_shortcode( 'mha_forum_course_community', array( $this, 'course_community' ) );
	}

	/**
	 * Forum home.
	 *
	 * @param array<string, mixed> $atts Shortcode atts.
	 * @return string
	 */
	public function home( $atts ) {
		$atts = shortcode_atts(
			array(
				'order' => isset( $_GET['mha_order'] ) ? sanitize_key( wp_unslash( $_GET['mha_order'] ) ) : 'recent',
				'limit' => Settings::get_setting( 'posts_per_page', 10 ),
				'page'  => isset( $_GET['mha_page'] ) ? absint( wp_unslash( $_GET['mha_page'] ) ) : 1,
			),
			$atts,
			'mha_forum_home'
		);

		return Templates::render(
			'forum-home.php',
			array(
				'feed'    => Frontend::render_feed(
					array(
						'mha_order'      => $atts['order'],
						'posts_per_page' => absint( $atts['limit'] ),
						'mha_page'       => absint( $atts['page'] ),
					)
				),
				'filters' => Frontend::render_filters(),
				'search'  => Frontend::render_search(),
			)
		);
	}

	/**
	 * Discussions shortcode.
	 *
	 * @param array<string, mixed> $atts Attribs.
	 * @return string
	 */
	public function discussions( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'     => Settings::get_setting( 'posts_per_page', 10 ),
				'order'     => 'recent',
				'community' => '',
				'tag'       => '',
				'page'      => isset( $_GET['mha_page'] ) ? absint( wp_unslash( $_GET['mha_page'] ) ) : 1,
			),
			$atts,
			'mha_forum_discussions'
		);

		$args = array(
			'posts_per_page' => absint( $atts['limit'] ),
			'mha_order'      => sanitize_key( $atts['order'] ),
			'mha_page'       => absint( $atts['page'] ),
		);

		if ( $atts['community'] ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'mha_community',
				'field'    => 'slug',
				'terms'    => sanitize_title( $atts['community'] ),
			);
		}

		if ( $atts['tag'] ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'mha_tag',
				'field'    => 'slug',
				'terms'    => sanitize_title( $atts['tag'] ),
			);
		}

		return Frontend::render_feed( $args );
	}

	/**
	 * Create form.
	 *
	 * @param array<string, mixed> $atts Attribs.
	 * @return string
	 */
	public function create( $atts ) {
		$atts = shortcode_atts(
			array(
				'community_id'   => 0,
				'lock_community' => false,
			),
			$atts,
			'mha_forum_create'
		);

		return Frontend::render_create_form(
			array(
				'community_id'   => absint( $atts['community_id'] ),
				'lock_community' => filter_var( $atts['lock_community'], FILTER_VALIDATE_BOOLEAN ),
			)
		);
	}

	/**
	 * Community page.
	 *
	 * @param array<string, mixed> $atts Attribs.
	 * @return string
	 */
	public function community( $atts ) {
		$atts = shortcode_atts(
			array(
				'slug'  => '',
				'limit' => Settings::get_setting( 'posts_per_page', 10 ),
				'page'  => isset( $_GET['mha_page'] ) ? absint( wp_unslash( $_GET['mha_page'] ) ) : 1,
			),
			$atts,
			'mha_forum_community'
		);

		$term = get_term_by( 'slug', sanitize_title( $atts['slug'] ), 'mha_community' );
		if ( ! $term ) {
			return '';
		}

		if ( ! Permission_Service::can_view_community( get_current_user_id(), (int) $term->term_id ) ) {
			$login_url = Settings::get_setting( 'login_url', wp_login_url( get_permalink() ) );
			return is_user_logged_in()
				? '<div class="mha-forum__notice mha-forum__notice--soft">' . esc_html__( 'No tienes acceso a esta comunidad.', 'mha-forum' ) . '</div>'
				: '<div class="mha-forum__notice mha-forum__notice--soft">' . sprintf( wp_kses_post( __( 'Inicia sesión para verificar tu acceso. <a href="%s">Entrar</a>', 'mha-forum' ) ), esc_url( $login_url ) ) . '</div>';
		}

		return Templates::render(
			'community-view.php',
			array(
				'term' => $term,
				'feed' => Frontend::render_feed(
					array(
						'posts_per_page' => absint( $atts['limit'] ),
						'mha_page'       => absint( $atts['page'] ),
						'tax_query'      => array(
							array(
								'taxonomy' => 'mha_community',
								'field'    => 'term_id',
								'terms'    => $term->term_id,
							),
						),
					)
				),
			)
		);
	}

	/**
	 * Render the community mapped to the current LearnDash course context.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public function course_community( $atts ) {
		if ( ! LearnDash_Integration::is_active() ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'course_id' => 0,
				'order'     => isset( $_GET['mha_order'] ) ? sanitize_key( wp_unslash( $_GET['mha_order'] ) ) : 'recent',
				'limit'     => Settings::get_setting( 'posts_per_page', 10 ),
				'page'      => isset( $_GET['mha_page'] ) ? absint( wp_unslash( $_GET['mha_page'] ) ) : 1,
			),
			$atts,
			'mha_forum_course_community'
		);

		$course_id = absint( $atts['course_id'] );
		if ( $course_id <= 0 ) {
			$context   = LearnDash_Context_Service::resolve_current_context();
			$course_id = absint( $context['course_id'] ?? 0 );
		}

		if ( $course_id <= 0 ) {
			return '';
		}

		$community = LearnDash_Context_Service::get_community_for_course( $course_id );
		if ( ! $community instanceof \WP_Term ) {
			return '<div class="mha-forum__notice mha-forum__notice--soft">' . esc_html__( 'Este curso todavía no tiene una comunidad vinculada.', 'mha-forum' ) . '</div>';
		}

		$course = get_post( $course_id );

		if ( ! Permission_Service::can_view_community( get_current_user_id(), (int) $community->term_id ) ) {
			$login_url = Settings::get_setting( 'login_url', wp_login_url( get_permalink() ) );
			return is_user_logged_in()
				? '<div class="mha-forum__notice mha-forum__notice--soft">' . esc_html__( 'No tienes acceso a la comunidad de este curso.', 'mha-forum' ) . '</div>'
				: '<div class="mha-forum__notice mha-forum__notice--soft">' . sprintf( wp_kses_post( __( 'Inicia sesión para verificar tu acceso al curso. <a href="%s">Entrar</a>', 'mha-forum' ) ), esc_url( $login_url ) ) . '</div>';
		}

		$create = Frontend::render_create_form(
			array(
				'community_id'   => (int) $community->term_id,
				'lock_community' => true,
				'embedded'       => true,
				'eyebrow'        => __( 'Nueva discusión del curso', 'mha-forum' ),
				'title'          => $course instanceof \WP_Post
					? sprintf( __( 'Abre una discusión sobre %s', 'mha-forum' ), $course->post_title )
					: sprintf( __( 'Crear discusión en %s', 'mha-forum' ), $community->name ),
				'description'    => $course instanceof \WP_Post
					? sprintf( __( 'Tu publicación se agregará a %1$s y debe estar relacionada con este curso. Úsala para preguntas, bloqueos, ideas o conversaciones útiles para otros alumnos.', 'mha-forum' ), $community->name )
					: sprintf( __( 'Tu publicación se agregará a %s. Comparte contexto suficiente para que la comunidad pueda ayudarte.', 'mha-forum' ), $community->name ),
			)
		);

		$feed = Frontend::render_feed(
			array(
				'posts_per_page' => absint( $atts['limit'] ),
				'mha_order'      => sanitize_key( $atts['order'] ),
				'mha_page'       => absint( $atts['page'] ),
				'empty_text'     => $course instanceof \WP_Post
					? sprintf( __( 'Todavía no hay discusiones para %s. Publica la primera pregunta, reflexión o bloqueo del curso.', 'mha-forum' ), $course->post_title )
					: __( 'Todavía no hay discusiones en esta comunidad del curso.', 'mha-forum' ),
				'tax_query'      => array(
					array(
						'taxonomy' => 'mha_community',
						'field'    => 'term_id',
						'terms'    => (int) $community->term_id,
					),
				),
			)
		);

		return Templates::render(
			'course-community.php',
			array(
				'community' => $community,
				'course'    => $course instanceof \WP_Post ? $course : null,
				'create'    => $create,
				'feed'      => $feed,
				'order'     => sanitize_key( $atts['order'] ),
			)
		);
	}

	/**
	 * Single post shortcode.
	 *
	 * @param array<string, mixed> $atts Attribs.
	 * @return string
	 */
	public function post( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => get_the_ID(),
			),
			$atts,
			'mha_forum_post'
		);

		return Frontend::render_single_discussion( absint( $atts['id'] ) );
	}

	/**
	 * Profile shortcode.
	 *
	 * @param array<string, mixed> $atts Attribs.
	 * @return string
	 */
	public function profile( $atts ) {
		$atts = shortcode_atts(
			array(
				'user' => get_current_user_id(),
			),
			$atts,
			'mha_forum_profile'
		);

		return Frontend::render_profile( $atts['user'] );
	}

	/**
	 * Trending shortcode.
	 *
	 * @param array<string, mixed> $atts Attribs.
	 * @return string
	 */
	public function trending( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit' => 5,
				'page'  => isset( $_GET['mha_page'] ) ? absint( wp_unslash( $_GET['mha_page'] ) ) : 1,
			),
			$atts,
			'mha_forum_trending'
		);

		return Frontend::render_feed(
			array(
				'posts_per_page' => absint( $atts['limit'] ),
				'mha_order'      => 'trending',
				'mha_page'       => absint( $atts['page'] ),
			)
		);
	}

	/**
	 * Comments shortcode.
	 *
	 * @param array<string, mixed> $atts Attribs.
	 * @return string
	 */
	public function comments( $atts ) {
		$atts = shortcode_atts(
			array(
				'post_id' => get_the_ID(),
			),
			$atts,
			'mha_forum_comments'
		);

		return Templates::render( 'comments.php', array( 'post_id' => absint( $atts['post_id'] ) ) );
	}

	/**
	 * Vote buttons shortcode.
	 *
	 * @param array<string, mixed> $atts Attribs.
	 * @return string
	 */
	public function vote_buttons( $atts ) {
		$atts = shortcode_atts(
			array(
				'type' => 'post',
				'id'   => get_the_ID(),
			),
			$atts,
			'mha_forum_vote_buttons'
		);

		return Frontend::render_vote_buttons( sanitize_key( $atts['type'] ), absint( $atts['id'] ) );
	}

	/**
	 * Search shortcode.
	 *
	 * @param array<string, mixed> $atts Attribs.
	 * @return string
	 */
	public function search( $atts ) {
		return Frontend::render_search( $atts );
	}

	/**
	 * Filters shortcode.
	 *
	 * @param array<string, mixed> $atts Attribs.
	 * @return string
	 */
	public function filters( $atts ) {
		return Frontend::render_filters( $atts );
	}
}
