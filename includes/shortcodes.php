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
		return Frontend::render_create_form( $atts );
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
