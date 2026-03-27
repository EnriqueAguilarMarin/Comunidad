<?php
/**
 * Frontend facade kept for backward compatibility.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Frontend {
	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		$assets   = new Frontend_Assets();
		$actions  = new Frontend_Actions();
		$comments = new Frontend_Comments();

		add_action( 'wp_enqueue_scripts', array( $assets, 'enqueue_assets' ) );
		add_action( 'wp_head', array( $assets, 'render_body_background_override' ), 999 );
		add_action( 'wp_footer', array( $assets, 'render_feedback_shell' ) );
		add_action( 'init', array( $actions, 'handle_create_discussion' ) );
		add_action( 'init', array( $actions, 'handle_comment_edit' ) );
		add_filter( 'body_class', array( $assets, 'body_classes' ) );
		add_filter( 'preprocess_comment', array( $comments, 'preprocess_comment_submission' ) );
		add_filter( 'comment_form_defaults', array( $comments, 'comment_form_defaults' ) );
		add_filter( 'pre_comment_approved', array( $comments, 'maybe_gate_comment_approval' ), 10, 2 );
		add_action( 'comment_post', array( $comments, 'record_comment_submission' ), 10, 3 );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param \WP_Comment $comment Comment.
	 * @return bool
	 */
	public static function can_edit_comment( $comment ) {
		return Frontend_Comments::can_edit_comment( $comment );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param \WP_Comment $comment Comment object.
	 * @return bool
	 */
	public static function can_delete_comment( $comment ) {
		return Frontend_Comments::can_delete_comment( $comment );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param int $post_id Discussion ID.
	 * @return bool
	 */
	public static function can_moderate_discussion( $post_id ) {
		return Frontend_Renderer::can_moderate_discussion( $post_id );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param string $base Base class.
	 * @return string
	 */
	public static function get_shell_classes( $base ) {
		return Frontend_Renderer::get_shell_classes( $base );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param string $modifier View modifier.
	 * @return string
	 */
	public static function get_page_wrapper_classes( $modifier = '' ) {
		return Frontend_Renderer::get_page_wrapper_classes( $modifier );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @return string
	 */
	public static function get_page_inner_classes() {
		return Frontend_Renderer::get_page_inner_classes();
	}

	/**
	 * Proxy wrapper.
	 *
	 * @return bool
	 */
	public static function is_discussion_view() {
		return Frontend_Renderer::is_discussion_view();
	}

	/**
	 * Proxy wrapper.
	 *
	 * @return bool
	 */
	public static function is_community_view() {
		return Frontend_Renderer::is_community_view();
	}

	/**
	 * Proxy wrapper.
	 *
	 * @return bool
	 */
	public static function is_forum_page() {
		return Frontend_Renderer::is_forum_page();
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param int    $post_id Discussion ID.
	 * @param string $order Sorting key.
	 * @return array<string, mixed>
	 */
	public static function get_comments_for_post( $post_id, $order = 'best' ) {
		return Frontend_Comments::get_comments_for_post( $post_id, $order );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param int    $post_id Discussion ID.
	 * @param string $order Sorting key.
	 * @return array<int, array<int, \WP_Comment>>
	 */
	public static function get_comment_children_map( $post_id, $order = 'best' ) {
		return Frontend_Comments::get_comment_children_map( $post_id, $order );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param array<string, mixed> $args Query overrides.
	 * @return \WP_Query
	 */
	public static function get_discussions( $args = array() ) {
		return Frontend_Renderer::get_discussions( $args );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return string
	 */
	public static function render_feed( $args = array() ) {
		return Frontend_Renderer::render_feed( $args );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return string
	 */
	public static function render_create_form( $args = array() ) {
		return Frontend_Renderer::render_create_form( $args );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function render_single_discussion( $post_id = 0 ) {
		return Frontend_Renderer::render_single_discussion( $post_id );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public static function render_communities( $args = array() ) {
		return Frontend_Renderer::render_communities( $args );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public static function render_search( $args = array() ) {
		return Frontend_Renderer::render_search( $args );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public static function render_filters( $args = array() ) {
		return Frontend_Renderer::render_filters( $args );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param mixed $user User param.
	 * @return string
	 */
	public static function render_profile( $user = null ) {
		return Frontend_Renderer::render_profile( $user );
	}

	/**
	 * Proxy wrapper.
	 *
	 * @param string $object_type post|comment.
	 * @param int    $object_id Object ID.
	 * @return string
	 */
	public static function render_vote_buttons( $object_type, $object_id ) {
		return Frontend_Renderer::render_vote_buttons( $object_type, $object_id );
	}
}
