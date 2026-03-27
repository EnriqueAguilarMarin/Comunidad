<?php
/**
 * Frontend data access helpers.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Frontend_Queries {
	/**
	 * Request-local cache for community term queries.
	 *
	 * @var array<string, array<int, \WP_Term>>
	 */
	protected static $community_terms_cache = array();

	/**
	 * Request-local cache for hidden LearnDash communities per user.
	 *
	 * @var array<int, array<int, int>>
	 */
	protected static $hidden_communities_cache = array();

	/**
	 * Request-local cache for profile payloads.
	 *
	 * @var array<int, array<string, mixed>|null>
	 */
	protected static $profile_data_cache = array();

	/**
	 * Request-local cache for vote payloads.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	protected static $vote_data_cache = array();

	/**
	 * Fetch community terms with a lightweight request-local cache.
	 *
	 * @param int $limit Optional term limit.
	 * @return array<int, \WP_Term>
	 */
	protected static function get_community_terms( $limit = 0 ) {
		$cache_key = (string) max( 0, (int) $limit );
		if ( isset( self::$community_terms_cache[ $cache_key ] ) ) {
			return self::$community_terms_cache[ $cache_key ];
		}

		$terms = get_terms(
			array(
				'taxonomy'               => 'mha_community',
				'hide_empty'             => false,
				'number'                 => $limit > 0 ? absint( $limit ) : 0,
				'update_term_meta_cache' => true,
			)
		);

		if ( is_wp_error( $terms ) ) {
			self::$community_terms_cache[ $cache_key ] = array();
			return self::$community_terms_cache[ $cache_key ];
		}

		self::$community_terms_cache[ $cache_key ] = array_values(
			array_filter(
				$terms,
				static function ( $term ) {
					return $term instanceof \WP_Term;
				}
			)
		);

		return self::$community_terms_cache[ $cache_key ];
	}

	/**
	 * Resolve hidden LearnDash communities for the current user once per request.
	 *
	 * @param int $user_id User ID.
	 * @return array<int, int>
	 */
	protected static function get_hidden_communities_for_user( $user_id ) {
		$user_id = absint( $user_id );
		if ( isset( self::$hidden_communities_cache[ $user_id ] ) ) {
			return self::$hidden_communities_cache[ $user_id ];
		}

		self::$hidden_communities_cache[ $user_id ] = array_map(
			'absint',
			LearnDash_Access_Service::get_hidden_community_ids_for_user( $user_id )
		);

		return self::$hidden_communities_cache[ $user_id ];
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
			'ignore_sticky_posts'   => true,
			'cache_results'         => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
			'lazy_load_term_meta'    => true,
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

		$hidden_communities = self::get_hidden_communities_for_user( get_current_user_id() );
		if ( ! empty( $hidden_communities ) ) {
			if ( empty( $args['tax_query'] ) || ! is_array( $args['tax_query'] ) ) {
				$args['tax_query'] = array();
			}

			$args['tax_query'][] = array(
				'taxonomy' => 'mha_community',
				'field'    => 'term_id',
				'terms'    => array_map( 'absint', $hidden_communities ),
				'operator' => 'NOT IN',
			);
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
				$args['orderby'] = array(
					'date' => 'DESC',
				);
				break;
			default:
				break;
		}

		return new \WP_Query( $args );
	}

	/**
	 * Get communities available in the create form for the current user.
	 *
	 * @param int $current_user Current user ID.
	 * @return array<int, \WP_Term>
	 */
	public static function get_create_form_communities( $current_user ) {
		$current_user = absint( $current_user );
		if ( $current_user <= 0 ) {
			return array();
		}

		return array_values(
			array_filter(
				self::get_community_terms(),
				static function ( $community ) use ( $current_user ) {
					return Permission_Service::can_create_discussion( $current_user, (int) $community->term_id );
				}
			)
		);
	}

	/**
	 * Get visible communities for the current user.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return array<int, \WP_Term>
	 */
	public static function get_visible_communities( $args = array() ) {
		$limit = ! empty( $args['limit'] ) ? absint( $args['limit'] ) : 12;
		return LearnDash_Access_Service::filter_visible_communities( self::get_community_terms( $limit ), get_current_user_id() );
	}

	/**
	 * Resolve public profile content.
	 *
	 * @param mixed $user User param.
	 * @return array<string, mixed>|null
	 */
	public static function get_profile_data( $user = null ) {
		$user = User_Profile::resolve( $user ?: get_query_var( 'author' ) );
		if ( ! $user ) {
			return null;
		}

		if ( isset( self::$profile_data_cache[ $user->ID ] ) ) {
			return self::$profile_data_cache[ $user->ID ];
		}

		$posts = get_posts(
			array(
				'post_type'      => 'mha_discussion',
				'author'         => $user->ID,
				'post_status'    => 'publish',
				'posts_per_page' => 8,
				'no_found_rows'  => true,
				'ignore_sticky_posts'   => true,
				'cache_results'         => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$comments = get_comments(
			array(
				'user_id'                   => $user->ID,
				'status'                    => 'approve',
				'number'                    => 8,
				'orderby'                   => 'comment_date_gmt',
				'order'                     => 'DESC',
				'update_comment_meta_cache' => false,
			)
		);

		self::$profile_data_cache[ $user->ID ] = array(
			'user'     => $user,
			'posts'    => $posts,
			'comments' => $comments,
		);

		return self::$profile_data_cache[ $user->ID ];
	}

	/**
	 * Resolve vote rendering data.
	 *
	 * @param string $object_type post|comment.
	 * @param int    $object_id Object ID.
	 * @return array<string, mixed>
	 */
	public static function get_vote_data( $object_type, $object_id ) {
		$object_type = sanitize_key( $object_type );
		$object_id   = absint( $object_id );
		$user_id     = get_current_user_id();
		$cache_key   = $user_id . ':' . $object_type . ':' . $object_id;

		if ( isset( self::$vote_data_cache[ $cache_key ] ) ) {
			return self::$vote_data_cache[ $cache_key ];
		}

		self::$vote_data_cache[ $cache_key ] = array(
			'object_type' => $object_type,
			'object_id'   => $object_id,
			'score'       => 'post' === $object_type ? (int) get_post_meta( $object_id, 'mha_score', true ) : (int) get_comment_meta( $object_id, 'mha_score', true ),
			'user_vote'   => Votes::get_user_vote( $user_id, $object_type, $object_id ),
		);

		return self::$vote_data_cache[ $cache_key ];
	}
}
