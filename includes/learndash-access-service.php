<?php
/**
 * LearnDash visibility and access rules.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class LearnDash_Access_Service {
	/**
	 * Check whether a user has access to a LearnDash course.
	 *
	 * @param int $user_id User ID.
	 * @param int $course_id Course ID.
	 * @return bool
	 */
	public static function user_has_course_access( $user_id, $course_id ) {
		$course_id = absint( $course_id );
		if ( $course_id <= 0 || ! LearnDash_Integration::is_active() ) {
			return true;
		}

		$precomputed = apply_filters( 'mha_forum_learndash_user_has_course_access', null, (int) $user_id, $course_id );
		if ( null !== $precomputed ) {
			return (bool) $precomputed;
		}

		if ( Permission_Service::is_staff( $user_id ) ) {
			return true;
		}

		if ( $user_id <= 0 || ! function_exists( 'learndash_user_get_enrolled_courses' ) ) {
			return false;
		}

		$enrolled_courses = learndash_user_get_enrolled_courses( $user_id );
		$enrolled_courses = is_array( $enrolled_courses ) ? array_map( 'absint', $enrolled_courses ) : array();

		return in_array( $course_id, $enrolled_courses, true );
	}

	/**
	 * Check whether a user can view a community.
	 *
	 * @param int               $user_id User ID.
	 * @param \WP_Term|int|null $community Community.
	 * @return bool
	 */
	public static function user_can_view_community( $user_id, $community ) {
		$community = $community instanceof \WP_Term ? $community : get_term( (int) $community, 'mha_community' );
		if ( ! $community instanceof \WP_Term || is_wp_error( $community ) ) {
			return false;
		}

		if ( ! LearnDash_Context_Service::is_learndash_community( $community ) ) {
			return true;
		}

		$meta = LearnDash_Context_Service::get_community_meta( (int) $community->term_id );
		if ( 'open' === ( $meta['ld_visibility_mode'] ?? 'enrolled' ) ) {
			return true;
		}

		return self::user_has_course_access( $user_id, LearnDash_Context_Service::get_community_course_id( $community ) );
	}

	/**
	 * Filter visible communities for a user.
	 *
	 * @param array<int, \WP_Term> $terms Community terms.
	 * @param int                  $user_id User ID.
	 * @return array<int, \WP_Term>
	 */
	public static function filter_visible_communities( $terms, $user_id ) {
		if ( empty( $terms ) || ! is_array( $terms ) ) {
			return array();
		}

		return array_values(
			array_filter(
				$terms,
				static function ( $term ) use ( $user_id ) {
					return $term instanceof \WP_Term && self::user_can_view_community( $user_id, $term );
				}
			)
		);
	}

	/**
	 * Get hidden LearnDash communities for the current viewer.
	 *
	 * @param int $user_id User ID.
	 * @return array<int, int>
	 */
	public static function get_hidden_community_ids_for_user( $user_id ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'mha_community',
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}

		$hidden = array();
		foreach ( $terms as $term ) {
			if ( LearnDash_Context_Service::is_learndash_community( $term ) && ! self::user_can_view_community( $user_id, $term ) ) {
				$hidden[] = (int) $term->term_id;
			}
		}

		return $hidden;
	}
}
