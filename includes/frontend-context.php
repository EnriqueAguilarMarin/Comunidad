<?php
/**
 * Frontend context and view resolution helpers.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Frontend_Context {
	/**
	 * Known public shortcodes that require forum assets.
	 *
	 * @return array<int, string>
	 */
	protected static function get_public_shortcodes() {
		return array(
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
			'mha_forum_course_community',
		);
	}

	/**
	 * Whether the queried singular content includes any forum shortcode.
	 *
	 * Supports plain post_content plus Elementor-stored content where possible.
	 *
	 * @param \WP_Post $post Queried post.
	 * @return bool
	 */
	protected static function has_forum_shortcode( $post ) {
		$contents = array();

		if ( ! empty( $post->post_content ) ) {
			$contents[] = (string) $post->post_content;
		}

		$elementor_data = get_post_meta( $post->ID, '_elementor_data', true );
		if ( is_string( $elementor_data ) && '' !== $elementor_data ) {
			$contents[] = $elementor_data;
		}

		foreach ( self::get_public_shortcodes() as $shortcode ) {
			foreach ( $contents as $content ) {
				if ( has_shortcode( $content, $shortcode ) || false !== strpos( $content, '[' . $shortcode ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Whether the current request is a LearnDash singular surface where forum UI can be embedded.
	 *
	 * @return bool
	 */
	protected static function is_learndash_surface() {
		if ( ! LearnDash_Integration::is_active() ) {
			return false;
		}

		// Pragmatic default: when forum UI can be embedded anywhere in LearnDash singulars,
		// load assets for the whole surface instead of relying on builder-specific detection.
		return is_singular( LearnDash_Context_Service::get_supported_post_types() );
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

		if ( self::is_learndash_surface() ) {
			return true;
		}

		if ( ! is_singular() ) {
			return (bool) apply_filters( 'mha_forum_force_public_assets', false, null );
		}

		$post = get_queried_object();
		if ( ! ( $post instanceof \WP_Post ) ) {
			return (bool) apply_filters( 'mha_forum_force_public_assets', false, $post );
		}

		if ( self::has_forum_shortcode( $post ) ) {
			return true;
		}

		return (bool) apply_filters( 'mha_forum_force_public_assets', false, $post );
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
}
