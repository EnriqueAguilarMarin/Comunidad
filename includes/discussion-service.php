<?php
/**
 * Discussion creation service.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Discussion_Service {
	/**
	 * Validate a discussion payload.
	 *
	 * @param array<string, mixed> $payload Raw payload.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function validate_discussion_payload( $payload ) {
		$payload = wp_parse_args(
			is_array( $payload ) ? $payload : array(),
			array(
				'title'               => '',
				'content'             => '',
				'community_id'        => 0,
				'tags'                => '',
				'featured_image_file' => null,
			)
		);

		$title       = sanitize_text_field( (string) $payload['title'] );
		$content     = wp_kses_post( (string) $payload['content'] );
		$community_id = absint( $payload['community_id'] );
		$tags_raw    = is_array( $payload['tags'] ) ? $payload['tags'] : explode( ',', (string) $payload['tags'] );
		$tags        = array_values(
			array_unique(
				array_filter(
					array_map(
						'trim',
						array_map( 'sanitize_text_field', $tags_raw )
					)
				)
			)
		);

		if ( '' === $title || '' === wp_strip_all_tags( $content ) ) {
			return new \WP_Error( 'mha_invalid_discussion_payload', __( 'Título y contenido son obligatorios.', 'mha-forum' ) );
		}

		$community = null;
		if ( $community_id > 0 ) {
			$community = get_term( $community_id, 'mha_community' );
			if ( ! $community || is_wp_error( $community ) || 'mha_community' !== $community->taxonomy ) {
				return new \WP_Error( 'mha_invalid_community', __( 'La comunidad seleccionada no es válida.', 'mha-forum' ) );
			}
		}

		return array(
			'title'               => $title,
			'content'             => $content,
			'community_id'        => $community_id,
			'tags'                => $tags,
			'featured_image_file' => is_array( $payload['featured_image_file'] ) ? $payload['featured_image_file'] : null,
		);
	}

	/**
	 * Create a discussion from a normalized payload.
	 *
	 * @param int                  $user_id User ID.
	 * @param array<string, mixed> $payload Payload data.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function create_discussion( $user_id, $payload ) {
		if ( $user_id <= 0 ) {
			return new \WP_Error( 'mha_invalid_user', __( 'Usuario inválido.', 'mha-forum' ) );
		}

		$validated = self::validate_discussion_payload( $payload );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$community_id = (int) $validated['community_id'];
		if ( ! Permission_Service::can_create_discussion( $user_id, $community_id ) ) {
			return new \WP_Error( 'mha_create_discussion_forbidden', __( 'No puedes crear una discusión.', 'mha-forum' ) );
		}

		$rate_limit = Anti_Abuse::can_create_discussion_now( $user_id );
		if ( is_wp_error( $rate_limit ) ) {
			return $rate_limit;
		}

		$post_status = Permission_Service::can_publish_discussion( $user_id ) ? 'publish' : 'pending';
		$post_id     = wp_insert_post(
			array(
				'post_type'    => 'mha_discussion',
				'post_title'   => $validated['title'],
				'post_content' => $validated['content'],
				'post_status'  => $post_status,
				'post_author'  => $user_id,
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$terms_result = self::sync_discussion_terms( $post_id, $community_id, $validated['tags'] );
		if ( is_wp_error( $terms_result ) ) {
			wp_delete_post( $post_id, true );
			return $terms_result;
		}

		Anti_Abuse::record_action(
			Anti_Abuse::ACTION_DISCUSSION,
			$user_id,
			array(
				'post_id'      => (int) $post_id,
				'community_id' => $community_id,
			)
		);

		$attachment_id = 0;
		$media_error   = null;
		if ( ! empty( $validated['featured_image_file'] ) && user_can( $user_id, Permissions::CAP_UPLOAD_DISCUSSION_MEDIA ) ) {
			$media_result = self::attach_featured_image( $validated['featured_image_file'], $post_id );
			if ( is_wp_error( $media_result ) ) {
				$media_error = $media_result->get_error_message();
			} else {
				$attachment_id = (int) $media_result;
			}
		}

		return array(
			'post_id'       => (int) $post_id,
			'post_status'   => $post_status,
			'attachment_id' => $attachment_id,
			'media_error'   => $media_error,
		);
	}

	/**
	 * Attach a featured image from a sideload-like file array.
	 *
	 * @param array<string, mixed> $file File array.
	 * @param int                  $post_id Post ID.
	 * @return int|\WP_Error
	 */
	protected static function attach_featured_image( $file, $post_id ) {
		if ( empty( $file['tmp_name'] ) || empty( $file['name'] ) ) {
			return new \WP_Error( 'mha_invalid_featured_image', __( 'Archivo de imagen inválido.', 'mha-forum' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_handle_sideload(
			$file,
			$post_id,
			null,
			array(
				'test_form' => false,
			)
		);

		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		set_post_thumbnail( $post_id, $attachment_id );
		return (int) $attachment_id;
	}

	/**
	 * Sync discussion taxonomies in one place.
	 *
	 * @param int                $post_id Discussion ID.
	 * @param int                $community_id Community term ID.
	 * @param array<int, string> $tags Tag names.
	 * @return true|\WP_Error
	 */
	protected static function sync_discussion_terms( $post_id, $community_id, $tags ) {
		$community_result = wp_set_post_terms( $post_id, $community_id > 0 ? array( $community_id ) : array(), 'mha_community', false );
		if ( is_wp_error( $community_result ) ) {
			return $community_result;
		}

		$tag_result = wp_set_post_terms( $post_id, ! empty( $tags ) ? $tags : array(), 'mha_tag', false );
		if ( is_wp_error( $tag_result ) ) {
			return $tag_result;
		}

		return true;
	}
}
