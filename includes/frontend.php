<?php
/**
 * Frontend rendering and posting.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Frontend {
	/**
	 * Whether the feedback shell was printed.
	 *
	 * @var bool
	 */
	protected static $feedback_shell_rendered = false;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_head', array( $this, 'render_body_background_override' ), 999 );
		add_action( 'wp_footer', array( $this, 'render_feedback_shell' ) );
		add_action( 'init', array( $this, 'handle_create_discussion' ) );
		add_action( 'init', array( $this, 'handle_comment_edit' ) );
		add_filter( 'body_class', array( $this, 'body_classes' ) );
		add_filter( 'preprocess_comment', array( $this, 'preprocess_comment_submission' ) );
		add_filter( 'comment_form_defaults', array( $this, 'comment_form_defaults' ) );
		add_filter( 'pre_comment_approved', array( $this, 'maybe_gate_comment_approval' ), 10, 2 );
		add_action( 'comment_post', array( $this, 'record_comment_submission' ), 10, 3 );
	}

	/**
	 * Add body classes for public forum views so theme wrappers can be normalized.
	 *
	 * @param string[] $classes Existing classes.
	 * @return string[]
	 */
	public function body_classes( $classes ) {
		if ( self::is_forum_page() ) {
			$classes[] = 'mha-forum-page';
		}

		if ( self::is_discussion_view() ) {
			$classes[] = 'mha-forum-page--discussion';
		}

		if ( self::is_community_view() ) {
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
		if ( ! self::is_forum_page() ) {
			return;
		}

		$style_path   = MHA_FORUM_PATH . 'assets/css/mha-forum.css';
		$style_ver    = file_exists( $style_path ) ? (string) filemtime( $style_path ) : MHA_FORUM_VERSION;
		$script_path  = MHA_FORUM_PATH . 'assets/js/mha-forum.js';
		$script_ver   = file_exists( $script_path ) ? (string) filemtime( $script_path ) : MHA_FORUM_VERSION;
		$style_deps   = array();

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
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'mha_forum_nonce' ),
				'isLoggedIn'   => is_user_logged_in(),
				'loginUrl'     => Settings::get_setting( 'login_url', wp_login_url( get_permalink() ) ),
				'registerUrl'  => Settings::get_setting( 'register_url', wp_registration_url() ),
				'strings'      => array(
					'loginRequired' => __( 'Necesitas iniciar sesión para continuar.', 'mha-forum' ),
					'voteError'     => __( 'No fue posible registrar tu voto.', 'mha-forum' ),
					'commentError'  => __( 'No fue posible completar la acción sobre el comentario.', 'mha-forum' ),
					'deleteConfirm' => __( '¿Quieres borrar este comentario?', 'mha-forum' ),
					'reportPrompt'  => __( 'Cuéntanos brevemente por qué quieres reportar este contenido.', 'mha-forum' ),
					'reportPlaceholder' => __( 'Resume el problema en pocas palabras', 'mha-forum' ),
					'reportDetailsLabel' => __( 'Detalle opcional', 'mha-forum' ),
					'reportDetailsPlaceholder' => __( 'Añade contexto útil para moderación', 'mha-forum' ),
					'reportSubmit'  => __( 'Enviar reporte', 'mha-forum' ),
					'cancel'        => __( 'Cancelar', 'mha-forum' ),
					'confirm'       => __( 'Confirmar', 'mha-forum' ),
					'close'         => __( 'Cerrar', 'mha-forum' ),
					'moreActions'   => __( 'Más acciones', 'mha-forum' ),
					'loading'       => __( 'Cargando…', 'mha-forum' ),
					'reportError'   => __( 'No fue posible enviar el reporte.', 'mha-forum' ),
					'reportSent'    => __( 'Reporte enviado. Gracias por avisar.', 'mha-forum' ),
					'reportLabel'   => __( 'Reportado', 'mha-forum' ),
					'feedError'     => __( 'No fue posible actualizar el feed.', 'mha-forum' ),
					'moderationError' => __( 'No fue posible completar la acción de moderación.', 'mha-forum' ),
					'replyError'    => __( 'No fue posible cargar la respuesta.', 'mha-forum' ),
					'commentUpdated' => __( 'Comentario actualizado.', 'mha-forum' ),
					'commentDeleted' => __( 'Comentario eliminado.', 'mha-forum' ),
					'commentRestored' => __( 'Comentario restaurado.', 'mha-forum' ),
					'stateUpdated'  => __( 'Estado actualizado.', 'mha-forum' ),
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
		if ( ! self::is_forum_page() ) {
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

	/**
	 * Create discussion from frontend form.
	 *
	 * @return void
	 */
	public function handle_create_discussion() {
		if ( empty( $_POST['mha_forum_action'] ) || 'create_discussion' !== $_POST['mha_forum_action'] ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			return;
		}

		check_admin_referer( 'mha_create_discussion', 'mha_create_discussion_nonce' );

		$result = Discussion_Service::create_discussion(
			get_current_user_id(),
			array(
				'title'               => isset( $_POST['mha_title'] ) ? wp_unslash( $_POST['mha_title'] ) : '',
				'content'             => isset( $_POST['mha_content'] ) ? wp_unslash( $_POST['mha_content'] ) : '',
				'community_id'        => isset( $_POST['mha_community'] ) ? absint( $_POST['mha_community'] ) : 0,
				'tags'                => isset( $_POST['mha_tags'] ) ? wp_unslash( $_POST['mha_tags'] ) : '',
				'featured_image_file' => ! empty( $_FILES['mha_featured_image']['name'] ) ? $_FILES['mha_featured_image'] : null,
			)
		);

		if ( is_wp_error( $result ) ) {
			$notice = in_array(
				$result->get_error_code(),
				array( 'mha_invalid_discussion_payload', 'mha_invalid_community' ),
				true
			) ? 'validation_error' : 'save_error';

			if ( 'mha_create_discussion_forbidden' === $result->get_error_code() ) {
				$notice = 'permission_error';
			} elseif ( 0 === strpos( (string) $result->get_error_code(), 'mha_discussion_' ) ) {
				$notice = 'rate_limited';
			}

			wp_safe_redirect( add_query_arg( 'mha_notice', $notice, wp_get_referer() ?: home_url() ) );
			exit;
		}

		wp_safe_redirect(
			'publish' === $result['post_status']
				? get_permalink( $result['post_id'] )
				: add_query_arg( 'mha_notice', 'pending', wp_get_referer() ?: home_url() )
		);
		exit;
	}

	/**
	 * Limited inline comment editing.
	 *
	 * @return void
	 */
	public function handle_comment_edit() {
		if ( empty( $_POST['mha_forum_action'] ) || 'edit_comment' !== $_POST['mha_forum_action'] ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			return;
		}

		if ( ! Settings::get_setting( 'enable_editing', 1 ) ) {
			return;
		}

		check_admin_referer( 'mha_edit_comment', 'mha_edit_comment_nonce' );

		$comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
		$content    = isset( $_POST['comment_content'] ) ? wp_kses_post( wp_unslash( $_POST['comment_content'] ) ) : '';
		$comment    = get_comment( $comment_id );

		if ( ! $comment || ! Permission_Service::can_edit_comment( get_current_user_id(), $comment ) ) {
			return;
		}

		wp_update_comment(
			array(
				'comment_ID'      => $comment_id,
				'comment_content' => $content,
			)
		);
	}

	/**
	 * Check if current user can edit comment.
	 *
	 * @param \WP_Comment $comment Comment.
	 * @return bool
	 */
	public static function can_edit_comment( $comment ) {
		if ( ! Settings::get_setting( 'enable_editing', 1 ) ) {
			return false;
		}

		return Permission_Service::can_edit_comment( get_current_user_id(), $comment );
	}

	/**
	 * Build public wrapper classes.
	 *
	 * @param string $base Base class.
	 * @return string
	 */
	public static function get_shell_classes( $base ) {
		$classes = array( $base, 'mha-community-shell', Settings::get_density_class() );
		if ( ! Settings::show_sidebar() ) {
			$classes[] = 'mha-forum--sidebar-off';
		}

		return implode(
			' ',
			array_map( 'sanitize_html_class', array_filter( $classes ) )
		);
	}

	/**
	 * Build page wrapper classes aligned with the active theme container.
	 *
	 * @param string $modifier View modifier.
	 * @return string
	 */
	public static function get_page_wrapper_classes( $modifier = '' ) {
		$classes = array( 'mha-community-page' );

		if ( $modifier ) {
			$classes[] = 'mha-community-page--' . sanitize_html_class( $modifier );
		}

		$classes = apply_filters( 'mha_forum_page_wrapper_classes', $classes, $modifier );

		return implode(
			' ',
			array_map( 'sanitize_html_class', array_filter( $classes ) )
		);
	}

	/**
	 * Build the inner theme-compatible container classes.
	 *
	 * @return string
	 */
	public static function get_page_inner_classes() {
		$classes = apply_filters(
			'mha_forum_page_inner_classes',
			array(
				'contenedor_principal',
				'mha-community-page__inner',
			)
		);

		return implode(
			' ',
			array_map( 'sanitize_html_class', array_filter( $classes ) )
		);
	}

	/**
	 * Whether current request is a public discussion page.
	 *
	 * @return bool
	 */
	public static function is_discussion_view() {
		return is_singular( 'mha_discussion' );
	}

	/**
	 * Whether current request is a public community page.
	 *
	 * @return bool
	 */
	public static function is_community_view() {
		return is_tax( 'mha_community' );
	}

	/**
	 * Whether current request is a public forum page, including shortcode-based views.
	 *
	 * @return bool
	 */
	public static function is_forum_page() {
		if ( self::is_discussion_view() || self::is_community_view() ) {
			return true;
		}

		if ( ! is_singular() ) {
			return false;
		}

		$post = get_queried_object();
		if ( ! ( $post instanceof \WP_Post ) || empty( $post->post_content ) ) {
			return false;
		}

		$shortcodes = array(
			'mha_forum_home',
			'mha_forum_discussions',
			'mha_forum_create',
			'mha_forum_community',
			'mha_forum_post',
			'mha_forum_profile',
			'mha_forum_trending',
			'mha_forum_comments',
			'mha_forum_vote_buttons',
			'mha_forum_search',
			'mha_forum_filters',
		);

		foreach ( $shortcodes as $shortcode ) {
			if ( has_shortcode( $post->post_content, $shortcode ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if current user can delete comment.
	 *
	 * @param \WP_Comment $comment Comment object.
	 * @return bool
	 */
	public static function can_delete_comment( $comment ) {
		return Permission_Service::can_delete_comment( get_current_user_id(), $comment );
	}

	/**
	 * Check if current user can moderate a discussion.
	 *
	 * @param int $post_id Discussion ID.
	 * @return bool
	 */
	public static function can_moderate_discussion( $post_id ) {
		return Permission_Service::can_moderate_discussion( get_current_user_id(), $post_id );
	}

	/**
	 * Build a threaded comment dataset with one query.
	 *
	 * @param int    $post_id Discussion ID.
	 * @param string $order Sorting key.
	 * @return array<string, mixed>
	 */
	public static function get_comments_for_post( $post_id, $order = 'best' ) {
		static $comment_dataset_cache = array();

		$cache_key = (int) $post_id . ':' . sanitize_key( $order );
		if ( isset( $comment_dataset_cache[ $cache_key ] ) ) {
			return $comment_dataset_cache[ $cache_key ];
		}

		$comments = get_comments(
			array(
				'post_id'                 => $post_id,
				'status'                  => 'approve',
				'orderby'                 => 'comment_date_gmt',
				'order'                   => 'ASC',
				'hierarchical'            => false,
				'update_comment_meta_cache' => false,
			)
		);

		if ( empty( $comments ) ) {
			$comment_dataset_cache[ $cache_key ] = array(
				'top_level'    => array(),
				'children_map' => array(),
				'count'        => 0,
			);
			return $comment_dataset_cache[ $cache_key ];
		}

		$comment_ids = array_map(
			static function ( $comment ) {
				return (int) $comment->comment_ID;
			},
			$comments
		);

		update_meta_cache( 'comment', $comment_ids );

		$children_map = array();
		$score_map    = array();
		$date_map     = array();

		foreach ( $comments as $comment ) {
			$comment_id = (int) $comment->comment_ID;
			$parent_id  = (int) $comment->comment_parent;

			if ( ! isset( $children_map[ $parent_id ] ) ) {
				$children_map[ $parent_id ] = array();
			}

			$children_map[ $parent_id ][] = $comment;
			$score_map[ $comment_id ]     = (int) get_comment_meta( $comment_id, 'mha_score', true );
			$date_map[ $comment_id ]      = strtotime( $comment->comment_date_gmt ?: $comment->comment_date );
		}

		$reply_count_map = array();
		foreach ( $comments as $comment ) {
			$reply_count_map[ (int) $comment->comment_ID ] = isset( $children_map[ (int) $comment->comment_ID ] )
				? count( $children_map[ (int) $comment->comment_ID ] )
				: 0;
		}

		$sort_branch = static function ( $parent_id ) use ( &$sort_branch, &$children_map, $order, $score_map, $date_map, $reply_count_map ) {
			if ( empty( $children_map[ $parent_id ] ) ) {
				return;
			}

			usort(
				$children_map[ $parent_id ],
				static function ( $left, $right ) use ( $order, $score_map, $date_map, $reply_count_map ) {
					$left_id    = (int) $left->comment_ID;
					$right_id   = (int) $right->comment_ID;
					$left_date  = $date_map[ $left_id ] ?? 0;
					$right_date = $date_map[ $right_id ] ?? 0;

					if ( 'oldest' === $order ) {
						return $left_date <=> $right_date;
					}

					if ( 'newest' === $order ) {
						return $right_date <=> $left_date;
					}

					$left_score  = $score_map[ $left_id ] ?? 0;
					$right_score = $score_map[ $right_id ] ?? 0;

					if ( 'best' === $order ) {
						$left_score  += (int) ( $reply_count_map[ $left_id ] ?? 0 );
						$right_score += (int) ( $reply_count_map[ $right_id ] ?? 0 );
					}

					if ( $left_score === $right_score ) {
						return $right_date <=> $left_date;
					}

					return $right_score <=> $left_score;
				}
			);

			foreach ( $children_map[ $parent_id ] as $child_comment ) {
				$sort_branch( (int) $child_comment->comment_ID );
			}
		};

		$sort_branch( 0 );

		$comment_dataset_cache[ $cache_key ] = array(
			'top_level'    => $children_map[0] ?? array(),
			'children_map' => $children_map,
			'count'        => count( $comments ),
		);

		return $comment_dataset_cache[ $cache_key ];
	}

	/**
	 * Get a children map for rendering a threaded comment subtree.
	 *
	 * @param int    $post_id Discussion ID.
	 * @param string $order Sorting key.
	 * @return array<int, array<int, \WP_Comment>>
	 */
	public static function get_comment_children_map( $post_id, $order = 'best' ) {
		$data = self::get_comments_for_post( $post_id, $order );
		return is_array( $data['children_map'] ?? null ) ? $data['children_map'] : array();
	}

	/**
	 * Query discussions.
	 *
	 * @param array<string, mixed> $args Query overrides.
	 * @return \WP_Query
	 */
	public static function get_discussions( $args = array() ) {
		$page = 1;
		if ( isset( $args['mha_page'] ) ) {
			$page = max( 1, absint( $args['mha_page'] ) );
			unset( $args['mha_page'] );
		} elseif ( isset( $_GET['mha_page'] ) ) {
			$page = max( 1, absint( wp_unslash( $_GET['mha_page'] ) ) );
		}

		$defaults = array(
			'post_type'      => 'mha_discussion',
			'post_status'    => 'publish',
			'posts_per_page' => (int) Settings::get_setting( 'posts_per_page', 10 ),
			'paged'          => $page,
			'orderby'        => array(
				'date' => 'DESC',
			),
		);

		$args  = wp_parse_args( $args, $defaults );
		$order = $args['mha_order'] ?? 'recent';

		unset( $args['mha_order'] );

		if ( empty( $args['meta_query'] ) || ! is_array( $args['meta_query'] ) ) {
			$args['meta_query'] = array();
		}

		$args['meta_query'][] = array(
			'relation' => 'OR',
			array(
				'key'     => Soft_Delete::DISCUSSION_FLAG,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => Soft_Delete::DISCUSSION_FLAG,
				'value'   => '1',
				'compare' => '!=',
			),
		);

		switch ( $order ) {
			case 'popular':
				$args['meta_key'] = 'mha_score';
				$args['orderby']  = array(
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				);
				break;
			case 'commented':
				$args['meta_key'] = 'mha_comment_count';
				$args['orderby']  = array(
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				);
				break;
			case 'trending':
				$args['meta_key'] = 'mha_trending';
				$args['orderby']  = array(
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				);
				break;
			case 'featured':
				$args['meta_query'][] = array(
					'key'   => 'mha_pinned',
					'value' => '1',
				);
				$args['orderby']    = array(
					'date' => 'DESC',
				);
				break;
			default:
				break;
		}

		return new \WP_Query( $args );
	}

	/**
	 * Forum feed renderer.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return string
	 */
	public static function render_feed( $args = array() ) {
		$query = self::get_discussions( $args );

		return Templates::render(
			'forum-feed.php',
			array(
				'query'        => $query,
				'args'         => $args,
				'current_page' => max( 1, (int) $query->get( 'paged' ) ),
				'max_pages'    => max( 1, (int) $query->max_num_pages ),
			)
		);
	}

	/**
	 * Render create form.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return string
	 */
	public static function render_create_form( $args = array() ) {
		return Templates::render( 'forms/create-discussion.php', array( 'args' => $args ) );
	}

	/**
	 * Render single discussion.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function render_single_discussion( $post_id = 0 ) {
		$post_id = $post_id ?: get_the_ID();
		$post    = get_post( $post_id );

		if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type ) {
			return '';
		}

		return Templates::render(
			'single-discussion-content.php',
			array(
				'post' => $post,
			)
		);
	}

	/**
	 * Render community grid.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public static function render_communities( $args = array() ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'mha_community',
				'hide_empty' => false,
				'number'     => ! empty( $args['limit'] ) ? absint( $args['limit'] ) : 12,
			)
		);

		return Templates::render(
			'communities.php',
			array(
				'terms' => $terms,
				'args'  => $args,
			)
		);
	}

	/**
	 * Render search form.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public static function render_search( $args = array() ) {
		return Templates::render( 'search-form.php', array( 'args' => $args ) );
	}

	/**
	 * Render filter tabs.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public static function render_filters( $args = array() ) {
		return Templates::render( 'filter-tabs.php', array( 'args' => $args ) );
	}

	/**
	 * Render user profile.
	 *
	 * @param mixed $user User param.
	 * @return string
	 */
	public static function render_profile( $user = null ) {
		$user = User_Profile::resolve( $user ?: get_query_var( 'author' ) );
		if ( ! $user ) {
			return '';
		}

		$posts = get_posts(
			array(
				'post_type'      => 'mha_discussion',
				'author'         => $user->ID,
				'post_status'    => 'publish',
				'posts_per_page' => 8,
			)
		);

		$comments = get_comments(
			array(
				'user_id' => $user->ID,
				'status'  => 'approve',
				'number'  => 8,
			)
		);

		return Templates::render(
			'user-profile.php',
			array(
				'user'     => $user,
				'posts'    => $posts,
				'comments' => $comments,
			)
		);
	}

	/**
	 * Comment form defaults.
	 *
	 * @param array<string, mixed> $defaults Defaults.
	 * @return array<string, mixed>
	 */
	public function comment_form_defaults( $defaults ) {
		if ( 'mha_discussion' !== get_post_type() ) {
			return $defaults;
		}

		$defaults['class_form']           = trim( ( $defaults['class_form'] ?? '' ) . ' mha-forum__comment-form' );
		$defaults['title_reply']          = __( 'Únete a la discusión', 'mha-forum' );
		$defaults['label_submit']         = __( 'Publicar comentario', 'mha-forum' );
		$defaults['class_submit']         = 'mha-forum__button';
		$defaults['comment_notes_before'] = '';
		$defaults['comment_notes_after']  = '';
		$defaults['logged_in_as']         = '';
		$defaults['submit_field']         = '<div class="mha-forum__comment-submit">%1$s %2$s</div>';
		$defaults['comment_field']        = '<p class="comment-form-comment"><label for="comment" class="screen-reader-text">' . esc_html__( 'Comentario', 'mha-forum' ) . '</label><textarea id="comment" name="comment" cols="45" rows="6" required="required" placeholder="' . esc_attr__( 'Comparte tu opinión, contexto o respuesta…', 'mha-forum' ) . '"></textarea></p>';
		return $defaults;
	}

	/**
	 * Moderate guest comments when discussions require moderation.
	 *
	 * @param int|string $approved Approval value.
	 * @param array      $commentdata Comment data.
	 * @return int|string
	 */
	public function maybe_gate_comment_approval( $approved, $commentdata ) {
		if ( empty( $commentdata['comment_post_ID'] ) || 'mha_discussion' !== get_post_type( (int) $commentdata['comment_post_ID'] ) ) {
			return $approved;
		}

		$user_id = get_current_user_id();
		if ( user_can( $user_id, Permissions::CAP_MODERATE_COMMENTS ) ) {
			return $approved;
		}

		if ( Settings::get_setting( 'require_moderation', 0 ) ) {
			return 0;
		}

		if ( Permission_Service::TRUST_NEW === Permission_Service::get_trust_level( $user_id ) ) {
			return 0;
		}

		return $approved;
	}

	/**
	 * Enforce anti-abuse checks before comment submission.
	 *
	 * @param array<string, mixed> $commentdata Raw comment data.
	 * @return array<string, mixed>
	 */
	public function preprocess_comment_submission( $commentdata ) {
		if ( empty( $commentdata['comment_post_ID'] ) || 'mha_discussion' !== get_post_type( (int) $commentdata['comment_post_ID'] ) ) {
			return $commentdata;
		}

		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return $commentdata;
		}

		$rate_limit = Anti_Abuse::can_comment_now( $user_id, (int) $commentdata['comment_post_ID'] );
		if ( is_wp_error( $rate_limit ) ) {
			wp_die(
				esc_html( $rate_limit->get_error_message() ),
				esc_html__( 'Límite temporal alcanzado', 'mha-forum' ),
				array( 'response' => 429 )
			);
		}

		return $commentdata;
	}

	/**
	 * Record a comment submission after insertion.
	 *
	 * @param int                  $comment_id Comment ID.
	 * @param int|string           $approved Approval flag.
	 * @param array<string, mixed> $commentdata Comment data.
	 * @return void
	 */
	public function record_comment_submission( $comment_id, $approved, $commentdata ) {
		unset( $comment_id, $approved );

		if ( empty( $commentdata['comment_post_ID'] ) || 'mha_discussion' !== get_post_type( (int) $commentdata['comment_post_ID'] ) ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return;
		}

		Anti_Abuse::record_action(
			Anti_Abuse::ACTION_COMMENT,
			$user_id,
			array(
				'post_id' => (int) $commentdata['comment_post_ID'],
			)
		);
	}

	/**
	 * Render vote UI.
	 *
	 * @param string $object_type post|comment.
	 * @param int    $object_id Object ID.
	 * @return string
	 */
	public static function render_vote_buttons( $object_type, $object_id ) {
		$data = array(
			'object_type' => $object_type,
			'object_id'   => $object_id,
			'score'       => 'post' === $object_type ? (int) get_post_meta( $object_id, 'mha_score', true ) : (int) get_comment_meta( $object_id, 'mha_score', true ),
			'user_vote'   => Votes::get_user_vote( get_current_user_id(), $object_type, $object_id ),
		);

		return Templates::render( 'parts/vote-buttons.php', $data );
	}
}
