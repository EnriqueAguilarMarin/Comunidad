<?php
/**
 * Post types and taxonomies.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Post_Types {
	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
		add_filter( 'map_meta_cap', array( __CLASS__, 'map_discussion_meta_caps' ), 10, 4 );
		add_action( 'mha_community_add_form_fields', array( $this, 'community_fields' ) );
		add_action( 'mha_community_edit_form_fields', array( $this, 'edit_community_fields' ), 10, 2 );
		add_action( 'created_mha_community', array( $this, 'save_community_fields' ) );
		add_action( 'edited_mha_community', array( $this, 'save_community_fields' ) );
	}

	/**
	 * Register post type and taxonomies.
	 *
	 * @return void
	 */
	public static function register() {
		register_post_type(
			'mha_discussion',
			array(
				'labels'             => array(
					'name'          => __( 'Discusiones', 'mha-forum' ),
					'singular_name' => __( 'Discusión', 'mha-forum' ),
				),
				'public'             => true,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_admin_bar'  => true,
				'show_in_rest'       => true,
				'has_archive'        => true,
				'rewrite'            => array( 'slug' => Settings::get_setting( 'discussion_slug', 'discussions' ) ),
				'menu_icon'          => 'dashicons-format-chat',
				'supports'           => array( 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'comments' ),
				'taxonomies'         => array( 'mha_community', 'mha_tag' ),
				'capability_type'    => array( 'mha_discussion', 'mha_discussions' ),
				'capabilities'       => array(
					'edit_post'           => 'edit_mha_discussion',
					'read_post'           => 'read_mha_discussion',
					'delete_post'         => 'delete_mha_discussion',
					'edit_posts'          => Permissions::CAP_EDIT_OWN_DISCUSSIONS,
					'edit_others_posts'   => Permissions::CAP_MODERATE_DISCUSSIONS,
					'publish_posts'       => Permissions::CAP_PUBLISH_OWN_DISCUSSIONS,
					'read_private_posts'  => Permissions::CAP_MODERATE_DISCUSSIONS,
					'delete_posts'        => Permissions::CAP_DELETE_OWN_DISCUSSIONS,
					'delete_private_posts'=> Permissions::CAP_MODERATE_DISCUSSIONS,
					'delete_published_posts' => Permissions::CAP_DELETE_OWN_DISCUSSIONS,
					'delete_others_posts' => Permissions::CAP_MODERATE_DISCUSSIONS,
					'edit_private_posts'  => Permissions::CAP_MODERATE_DISCUSSIONS,
					'edit_published_posts'=> Permissions::CAP_EDIT_OWN_DISCUSSIONS,
					'create_posts'        => Permissions::CAP_CREATE_DISCUSSIONS,
				),
				'map_meta_cap'       => true,
				'publicly_queryable' => true,
			)
		);

		register_taxonomy(
			'mha_community',
			array( 'mha_discussion' ),
			array(
				'labels'            => array(
					'name'          => __( 'Comunidades', 'mha-forum' ),
					'singular_name' => __( 'Comunidad', 'mha-forum' ),
				),
				'public'            => true,
				'show_in_rest'      => true,
				'hierarchical'      => true,
				'rewrite'           => array( 'slug' => Settings::get_setting( 'community_slug', 'community' ) ),
				'show_admin_column' => true,
			)
		);

		register_taxonomy(
			'mha_tag',
			array( 'mha_discussion' ),
			array(
				'labels'       => array(
					'name'          => __( 'Etiquetas del foro', 'mha-forum' ),
					'singular_name' => __( 'Etiqueta del foro', 'mha-forum' ),
				),
				'public'       => true,
				'show_ui'      => true,
				'show_in_rest' => true,
				'hierarchical' => false,
				'show_admin_column' => true,
				'meta_box_cb'  => 'post_tags_meta_box',
			)
		);
	}

	/**
	 * Map discussion meta capabilities to plugin permissions.
	 *
	 * @param array<int, string> $caps Primitive caps.
	 * @param string             $cap Requested cap.
	 * @param int                $user_id User ID.
	 * @param array<int, mixed>  $args Additional args.
	 * @return array<int, string>
	 */
	public static function map_discussion_meta_caps( $caps, $cap, $user_id, $args ) {
		if ( ! in_array( $cap, array( 'edit_post', 'delete_post', 'read_post' ), true ) || empty( $args[0] ) ) {
			return $caps;
		}

		$post = get_post( (int) $args[0] );
		if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type ) {
			return $caps;
		}

		if ( 'edit_post' === $cap ) {
			if ( Permission_Service::can_moderate_discussion( $user_id, $post ) ) {
				return array( Permissions::CAP_MODERATE_DISCUSSIONS );
			}

			if ( Permission_Service::can_edit_discussion( $user_id, $post ) ) {
				return array( Permissions::CAP_EDIT_OWN_DISCUSSIONS );
			}

			return array( 'do_not_allow' );
		}

		if ( 'delete_post' === $cap ) {
			if ( Permission_Service::can_moderate_discussion( $user_id, $post ) ) {
				return array( Permissions::CAP_MODERATE_DISCUSSIONS );
			}

			if ( Permission_Service::can_delete_discussion( $user_id, $post ) ) {
				return array( Permissions::CAP_DELETE_OWN_DISCUSSIONS );
			}

			return array( 'do_not_allow' );
		}

		if ( 'read_post' === $cap ) {
			if ( in_array( $post->post_status, array( 'publish', 'future' ), true ) && Permission_Service::can_view_discussion( $user_id, $post ) ) {
				return array( 'read' );
			}

			if ( Permission_Service::can_moderate_discussion( $user_id, $post ) || (int) $post->post_author === (int) $user_id ) {
				return array( 'read' );
			}

			return array( 'do_not_allow' );
		}

		return $caps;
	}

	/**
	 * Register meta.
	 *
	 * @return void
	 */
	public static function register_meta() {
		$public_post_meta = array(
			'mha_score'         => 'integer',
			'mha_upvotes'       => 'integer',
			'mha_downvotes'     => 'integer',
			'mha_comment_count' => 'integer',
		);

		foreach ( $public_post_meta as $key => $type ) {
			register_post_meta(
				'mha_discussion',
				$key,
				array(
					'single'            => true,
					'show_in_rest'      => true,
					'type'              => $type,
					'auth_callback'     => array( __CLASS__, 'allow_public_meta_access' ),
				)
			);
		}

		register_post_meta(
			'mha_discussion',
			'mha_trending',
			array(
				'single'        => true,
				'show_in_rest'  => true,
				'type'          => 'number',
				'auth_callback' => array( __CLASS__, 'can_manage_trending_meta' ),
			)
		);

		register_post_meta(
			'mha_discussion',
			'mha_pinned',
			array(
				'single'        => true,
				'show_in_rest'  => true,
				'type'          => 'boolean',
				'auth_callback' => array( __CLASS__, 'can_manage_pinned_meta' ),
			)
		);

		register_post_meta(
			'mha_discussion',
			'mha_locked',
			array(
				'single'        => true,
				'show_in_rest'  => true,
				'type'          => 'boolean',
				'auth_callback' => array( __CLASS__, 'can_manage_locked_meta' ),
			)
		);

		register_term_meta(
			'mha_community',
			'mha_community_meta',
			array(
				'single'        => true,
				'show_in_rest'  => true,
				'type'          => 'object',
				'auth_callback' => array( __CLASS__, 'can_manage_community_meta' ),
			)
		);
	}

	/**
	 * Allow safe public discussion meta through REST.
	 *
	 * @return bool
	 */
	public static function allow_public_meta_access() {
		return true;
	}

	/**
	 * Check if current user can manage trending meta.
	 *
	 * @param bool   $allowed Allowed.
	 * @param string $meta_key Meta key.
	 * @param int    $object_id Post ID.
	 * @param int    $user_id User ID.
	 * @return bool
	 */
	public static function can_manage_trending_meta( $allowed, $meta_key, $object_id, $user_id ) {
		unset( $allowed, $meta_key );
		return user_can( $user_id, Permissions::CAP_MANAGE_FORUM_TOOLS ) && Permission_Service::can_moderate_discussion( $user_id, $object_id );
	}

	/**
	 * Check if current user can manage pinned discussion meta.
	 *
	 * @param bool   $allowed Allowed.
	 * @param string $meta_key Meta key.
	 * @param int    $object_id Post ID.
	 * @param int    $user_id User ID.
	 * @return bool
	 */
	public static function can_manage_pinned_meta( $allowed, $meta_key, $object_id, $user_id ) {
		unset( $allowed, $meta_key );
		return Permission_Service::can_pin_discussion( $user_id, $object_id );
	}

	/**
	 * Check if current user can manage locked discussion meta.
	 *
	 * @param bool   $allowed Allowed.
	 * @param string $meta_key Meta key.
	 * @param int    $object_id Post ID.
	 * @param int    $user_id User ID.
	 * @return bool
	 */
	public static function can_manage_locked_meta( $allowed, $meta_key, $object_id, $user_id ) {
		unset( $allowed, $meta_key );
		return Permission_Service::can_lock_discussion( $user_id, $object_id );
	}

	/**
	 * Check if current user can manage community meta.
	 *
	 * @param bool   $allowed Allowed.
	 * @param string $meta_key Meta key.
	 * @param int    $object_id Term ID.
	 * @param int    $user_id User ID.
	 * @return bool
	 */
	public static function can_manage_community_meta( $allowed, $meta_key, $object_id, $user_id ) {
		unset( $allowed, $meta_key );
		return Permission_Service::can_manage_community( $user_id, $object_id );
	}

	/**
	 * Render community add fields.
	 *
	 * @return void
	 */
	public function community_fields() {
		$courses = LearnDash_Context_Service::get_available_courses();
		?>
		<div class="form-field">
			<label for="mha_community_icon"><?php esc_html_e( 'Icono / imagen URL', 'mha-forum' ); ?></label>
			<input type="url" name="mha_community_meta[icon]" id="mha_community_icon">
		</div>
		<div class="form-field">
			<label for="mha_community_banner"><?php esc_html_e( 'Banner URL', 'mha-forum' ); ?></label>
			<input type="url" name="mha_community_meta[banner]" id="mha_community_banner">
		</div>
		<div class="form-field">
			<label for="mha_community_rules"><?php esc_html_e( 'Reglas básicas', 'mha-forum' ); ?></label>
			<textarea name="mha_community_meta[rules]" id="mha_community_rules" rows="5"></textarea>
		</div>
		<?php if ( LearnDash_Integration::is_active() ) : ?>
			<div class="form-field">
				<label for="mha_community_ld_course"><?php esc_html_e( 'Curso LearnDash', 'mha-forum' ); ?></label>
				<select name="mha_community_meta[ld_course_id]" id="mha_community_ld_course">
					<option value=""><?php esc_html_e( 'Sin vincular', 'mha-forum' ); ?></option>
					<?php foreach ( $courses as $course ) : ?>
						<option value="<?php echo esc_attr( $course->ID ); ?>"><?php echo esc_html( get_the_title( $course ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'Usa una comunidad por curso. Lessons y topics resolverán este curso padre.', 'mha-forum' ); ?></p>
			</div>
			<div class="form-field">
				<label for="mha_community_ld_visibility_mode"><?php esc_html_e( 'Visibilidad LearnDash', 'mha-forum' ); ?></label>
				<select name="mha_community_meta[ld_visibility_mode]" id="mha_community_ld_visibility_mode">
					<option value="enrolled"><?php esc_html_e( 'Solo inscritos', 'mha-forum' ); ?></option>
					<option value="open"><?php esc_html_e( 'Abierta', 'mha-forum' ); ?></option>
				</select>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render community edit fields.
	 *
	 * @param \WP_Term $term Term.
	 * @return void
	 */
	public function edit_community_fields( $term ) {
		$meta    = get_term_meta( $term->term_id, 'mha_community_meta', true );
		$meta    = is_array( $meta ) ? $meta : array();
		$courses = LearnDash_Context_Service::get_available_courses();
		?>
		<tr class="form-field">
			<th scope="row"><label for="mha_community_icon"><?php esc_html_e( 'Icono / imagen URL', 'mha-forum' ); ?></label></th>
			<td><input type="url" name="mha_community_meta[icon]" id="mha_community_icon" value="<?php echo esc_attr( $meta['icon'] ?? '' ); ?>" class="regular-text"></td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="mha_community_banner"><?php esc_html_e( 'Banner URL', 'mha-forum' ); ?></label></th>
			<td><input type="url" name="mha_community_meta[banner]" id="mha_community_banner" value="<?php echo esc_attr( $meta['banner'] ?? '' ); ?>" class="regular-text"></td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="mha_community_rules"><?php esc_html_e( 'Reglas básicas', 'mha-forum' ); ?></label></th>
			<td><textarea name="mha_community_meta[rules]" id="mha_community_rules" rows="5" class="large-text"><?php echo esc_textarea( $meta['rules'] ?? '' ); ?></textarea></td>
		</tr>
		<?php if ( LearnDash_Integration::is_active() ) : ?>
			<tr class="form-field">
				<th scope="row"><label for="mha_community_ld_course"><?php esc_html_e( 'Curso LearnDash', 'mha-forum' ); ?></label></th>
				<td>
					<select name="mha_community_meta[ld_course_id]" id="mha_community_ld_course" class="regular-text">
						<option value=""><?php esc_html_e( 'Sin vincular', 'mha-forum' ); ?></option>
						<?php foreach ( $courses as $course ) : ?>
							<option value="<?php echo esc_attr( $course->ID ); ?>" <?php selected( absint( $meta['ld_course_id'] ?? 0 ), (int) $course->ID ); ?>><?php echo esc_html( get_the_title( $course ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr class="form-field">
				<th scope="row"><label for="mha_community_ld_visibility_mode"><?php esc_html_e( 'Visibilidad LearnDash', 'mha-forum' ); ?></label></th>
				<td>
					<select name="mha_community_meta[ld_visibility_mode]" id="mha_community_ld_visibility_mode" class="regular-text">
						<option value="enrolled" <?php selected( $meta['ld_visibility_mode'] ?? 'enrolled', 'enrolled' ); ?>><?php esc_html_e( 'Solo inscritos', 'mha-forum' ); ?></option>
						<option value="open" <?php selected( $meta['ld_visibility_mode'] ?? 'enrolled', 'open' ); ?>><?php esc_html_e( 'Abierta', 'mha-forum' ); ?></option>
					</select>
				</td>
			</tr>
		<?php endif; ?>
		<?php
	}

	/**
	 * Save community fields.
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	public function save_community_fields( $term_id ) {
		if ( ! isset( $_POST['mha_community_meta'] ) ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( ! current_user_can( Permissions::CAP_MANAGE_COMMUNITIES ) && ! Permission_Service::can_manage_community( $user_id, $term_id ) ) {
			return;
		}

		$meta          = wp_unslash( $_POST['mha_community_meta'] );
		$existing_meta = get_term_meta( $term_id, 'mha_community_meta', true );
		$existing_meta = is_array( $existing_meta ) ? $existing_meta : array();
		$updated_meta  = array(
			'icon'   => esc_url_raw( $meta['icon'] ?? '' ),
			'banner' => esc_url_raw( $meta['banner'] ?? '' ),
			'rules'  => sanitize_textarea_field( $meta['rules'] ?? '' ),
		);

		if ( array_key_exists( 'ld_course_id', $meta ) || array_key_exists( 'ld_visibility_mode', $meta ) ) {
			$ld_course_id                  = absint( $meta['ld_course_id'] ?? 0 );
			$updated_meta['ld_context_type']    = $ld_course_id > 0 ? 'course' : '';
			$updated_meta['ld_context_id']      = $ld_course_id;
			$updated_meta['ld_course_id']       = $ld_course_id;
			$updated_meta['ld_visibility_mode'] = 'open' === ( $meta['ld_visibility_mode'] ?? 'enrolled' ) ? 'open' : 'enrolled';
		}

		update_term_meta(
			$term_id,
			'mha_community_meta',
			array_merge( $existing_meta, $updated_meta )
		);
	}
}
