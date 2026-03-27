<?php
/**
 * LearnDash context resolution helpers.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class LearnDash_Context_Service {
	/**
	 * Supported LearnDash step post types for phase 1.
	 *
	 * @return array<int, string>
	 */
	public static function get_supported_post_types() {
		return array( 'sfwd-courses', 'sfwd-lessons', 'sfwd-topic' );
	}

	/**
	 * Whether a post type belongs to the supported LearnDash context set.
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public static function is_supported_post_type( $post_type ) {
		return in_array( (string) $post_type, self::get_supported_post_types(), true );
	}

	/**
	 * Resolve the LearnDash course for a post or post ID.
	 *
	 * @param int|\WP_Post|null $post Post object or ID.
	 * @return int
	 */
	public static function resolve_course_id( $post = null ) {
		if ( ! LearnDash_Integration::is_active() ) {
			return 0;
		}

		$post = $post instanceof \WP_Post ? $post : get_post( $post ?: get_the_ID() );
		if ( ! $post instanceof \WP_Post ) {
			return 0;
		}

		if ( 'sfwd-courses' === $post->post_type ) {
			return (int) $post->ID;
		}

		if (
			in_array( $post->post_type, array( 'sfwd-lessons', 'sfwd-topic' ), true )
			&& function_exists( 'learndash_get_course_id' )
		) {
			return absint( learndash_get_course_id( $post->ID ) );
		}

		return 0;
	}

	/**
	 * Resolve current request context.
	 *
	 * @return array<string, int|string>
	 */
	public static function resolve_current_context() {
		$post = get_post( get_the_ID() );
		if ( ! $post instanceof \WP_Post || ! self::is_supported_post_type( $post->post_type ) ) {
			return array(
				'context_type' => '',
				'context_id'   => 0,
				'course_id'    => 0,
			);
		}

		$course_id = self::resolve_course_id( $post );

		return array(
			'context_type' => 'sfwd-courses' === $post->post_type ? 'course' : 'step',
			'context_id'   => (int) $post->ID,
			'course_id'    => (int) $course_id,
		);
	}

	/**
	 * Get community meta in a normalized way.
	 *
	 * @param int $community_id Community ID.
	 * @return array<string, mixed>
	 */
	public static function get_community_meta( $community_id ) {
		$meta = get_term_meta( $community_id, 'mha_community_meta', true );
		return is_array( $meta ) ? $meta : array();
	}

	/**
	 * Determine if a community is mapped to LearnDash.
	 *
	 * @param int|\WP_Term $community Community.
	 * @return bool
	 */
	public static function is_learndash_community( $community ) {
		$community = $community instanceof \WP_Term ? $community : get_term( (int) $community, 'mha_community' );
		if ( ! $community instanceof \WP_Term || is_wp_error( $community ) ) {
			return false;
		}

		$meta = self::get_community_meta( (int) $community->term_id );
		return 'course' === ( $meta['ld_context_type'] ?? '' ) && ! empty( $meta['ld_course_id'] );
	}

	/**
	 * Get the mapped course for a community.
	 *
	 * @param int|\WP_Term $community Community.
	 * @return int
	 */
	public static function get_community_course_id( $community ) {
		$community = $community instanceof \WP_Term ? $community : get_term( (int) $community, 'mha_community' );
		if ( ! $community instanceof \WP_Term || is_wp_error( $community ) ) {
			return 0;
		}

		$meta      = self::get_community_meta( (int) $community->term_id );
		$course_id = absint( $meta['ld_course_id'] ?? $meta['ld_context_id'] ?? 0 );

		return $course_id;
	}

	/**
	 * Get the mapped community for a course.
	 *
	 * @param int $course_id Course ID.
	 * @return \WP_Term|null
	 */
	public static function get_community_for_course( $course_id ) {
		$course_id = absint( $course_id );
		if ( $course_id <= 0 ) {
			return null;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'mha_community',
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return null;
		}

		foreach ( $terms as $term ) {
			if ( $course_id === self::get_community_course_id( $term ) ) {
				return $term;
			}
		}

		return null;
	}

	/**
	 * Get available LearnDash courses for admin mapping.
	 *
	 * @return array<int, \WP_Post>
	 */
	public static function get_available_courses() {
		if ( ! LearnDash_Integration::is_active() || ! post_type_exists( 'sfwd-courses' ) ) {
			return array();
		}

		$courses = get_posts(
			array(
				'post_type'      => 'sfwd-courses',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		return is_array( $courses ) ? $courses : array();
	}
}
