<?php
/**
 * Frontend view-model builders.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Frontend_View_Models {
	/**
	 * Build feed template data.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return array<string, mixed>
	 */
	public static function build_feed( $args = array() ) {
		$query = Frontend_Queries::get_discussions( $args );

		return array(
			'query'        => $query,
			'args'         => $args,
			'current_page' => max( 1, (int) $query->get( 'paged' ) ),
			'max_pages'    => max( 1, (int) $query->max_num_pages ),
		);
	}

	/**
	 * Build create discussion template data.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return array<string, mixed>|null
	 */
	public static function build_create_form( $args = array() ) {
		$args          = is_array( $args ) ? $args : array();
		$selected_term = isset( $args['community_id'] ) ? absint( $args['community_id'] ) : 0;
		$current_user  = get_current_user_id();
		$is_locked     = ! empty( $args['lock_community'] ) && $selected_term > 0;

		if ( $is_locked && $current_user > 0 && ! Permission_Service::can_create_discussion( $current_user, $selected_term ) ) {
			return null;
		}

		return array(
			'args'              => $args,
			'community_options' => Frontend_Queries::get_create_form_communities( $current_user ),
			'selected_term_id'  => $selected_term,
			'community_locked'  => $is_locked,
		);
	}

	/**
	 * Build single discussion template data.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>|null
	 */
	public static function build_single_discussion( $post_id = 0 ) {
		$post_id = $post_id ?: get_the_ID();
		$post    = get_post( $post_id );

		if ( ! $post instanceof \WP_Post || 'mha_discussion' !== $post->post_type ) {
			return null;
		}

		return array(
			'post' => $post,
		);
	}

	/**
	 * Build community listing template data.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return array<string, mixed>
	 */
	public static function build_communities( $args = array() ) {
		return array(
			'terms' => Frontend_Queries::get_visible_communities( $args ),
			'args'  => $args,
		);
	}

	/**
	 * Build search template data.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return array<string, mixed>
	 */
	public static function build_search( $args = array() ) {
		return array( 'args' => $args );
	}

	/**
	 * Build filter template data.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return array<string, mixed>
	 */
	public static function build_filters( $args = array() ) {
		return array( 'args' => $args );
	}

	/**
	 * Build profile template data.
	 *
	 * @param mixed $user User param.
	 * @return array<string, mixed>|null
	 */
	public static function build_profile( $user = null ) {
		return Frontend_Queries::get_profile_data( $user );
	}

	/**
	 * Build vote template data.
	 *
	 * @param string $object_type post|comment.
	 * @param int    $object_id Object ID.
	 * @return array<string, mixed>
	 */
	public static function build_vote_buttons( $object_type, $object_id ) {
		return Frontend_Queries::get_vote_data( $object_type, $object_id );
	}
}
