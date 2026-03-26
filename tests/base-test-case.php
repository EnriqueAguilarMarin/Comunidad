<?php
/**
 * Shared test helpers for MHA Forum.
 *
 * @package MHAForumTests
 */

use MHAForum\Includes\Activator;
use MHAForum\Includes\Permission_Service;
use MHAForum\Includes\Permissions;

abstract class MHA_Forum_Base_Test_Case extends WP_UnitTestCase {
	/**
	 * Run plugin setup before each test.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		Activator::activate();
		Permissions::register_roles_and_caps();
		wp_set_current_user( 0 );
		update_option(
			'mha_forum_settings',
			array(
				'enable_votes'        => 1,
				'enable_threaded'     => 1,
				'require_moderation'  => 0,
				'posts_per_page'      => 10,
				'discussion_slug'     => 'discussions',
				'community_slug'      => 'community',
				'login_url'           => '',
				'register_url'        => '',
				'author_edit_minutes' => 15,
			)
		);
	}

	/**
	 * Create a forum user with optional role and trust level.
	 *
	 * @param array<string, mixed> $args User args.
	 * @return int
	 */
	protected function create_forum_user( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'role'        => 'subscriber',
				'trust_level' => Permission_Service::TRUST_NEW,
			)
		);

		$user_id = self::factory()->user->create(
			array(
				'role'       => $args['role'],
				'user_login' => 'user_' . wp_generate_password( 8, false ),
				'user_email' => 'user_' . wp_generate_password( 8, false ) . '@example.org',
			)
		);

		$this->grant_participation_caps( $user_id );
		Permission_Service::set_trust_level( $user_id, $args['trust_level'] );

		return $user_id;
	}

	/**
	 * Create a site admin user.
	 *
	 * @return int
	 */
	protected function create_site_admin_user() {
		return self::factory()->user->create(
			array(
				'role'       => 'administrator',
				'user_login' => 'admin_' . wp_generate_password( 8, false ),
				'user_email' => 'admin_' . wp_generate_password( 8, false ) . '@example.org',
			)
		);
	}

	/**
	 * Grant baseline participation caps to a user.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	protected function grant_participation_caps( $user_id ) {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			return;
		}

		foreach (
			array(
				Permissions::CAP_CREATE_DISCUSSIONS,
				Permissions::CAP_PUBLISH_OWN_DISCUSSIONS,
				Permissions::CAP_COMMENT,
				Permissions::CAP_VOTE,
				Permissions::CAP_REPORT_CONTENT,
				Permissions::CAP_EDIT_OWN_DISCUSSIONS,
				Permissions::CAP_DELETE_OWN_DISCUSSIONS,
				Permissions::CAP_EDIT_OWN_COMMENTS,
				Permissions::CAP_DELETE_OWN_COMMENTS,
				Permissions::CAP_UPLOAD_DISCUSSION_MEDIA,
			) as $cap
		) {
			$user->add_cap( $cap );
		}
	}

	/**
	 * Create a discussion post.
	 *
	 * @param array<string, mixed> $args Discussion args.
	 * @return int
	 */
	protected function create_discussion( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'post_author'  => self::factory()->user->create(),
				'post_status'  => 'publish',
				'post_title'   => 'Discussion',
				'post_content' => 'Body',
			)
		);

		return self::factory()->post->create(
			array(
				'post_type'    => 'mha_discussion',
				'post_author'  => $args['post_author'],
				'post_status'  => $args['post_status'],
				'post_title'   => $args['post_title'],
				'post_content' => $args['post_content'],
			)
		);
	}

	/**
	 * Create a standard blog post.
	 *
	 * @param array<string, mixed> $args Post args.
	 * @return int
	 */
	protected function create_regular_post( $args = array() ) {
		return self::factory()->post->create(
			wp_parse_args(
				$args,
				array(
					'post_type'   => 'post',
					'post_status' => 'publish',
				)
			)
		);
	}

	/**
	 * Create a comment.
	 *
	 * @param array<string, mixed> $args Comment args.
	 * @return int
	 */
	protected function create_forum_comment( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'comment_post_ID'      => $this->create_discussion(),
				'user_id'              => 0,
				'comment_content'      => 'Test comment',
				'comment_approved'     => 1,
				'comment_author'       => 'Tester',
				'comment_author_email' => 'tester@example.org',
			)
		);

		return self::factory()->comment->create( $args );
	}

	/**
	 * Create a community term.
	 *
	 * @param array<string, mixed> $args Term args.
	 * @return int
	 */
	protected function create_community( $args = array() ) {
		$args   = wp_parse_args(
			$args,
			array(
				'name' => 'General',
				'slug' => 'general-' . wp_generate_password( 6, false ),
			)
		);
		$term   = wp_insert_term( $args['name'], 'mha_community', array( 'slug' => $args['slug'] ) );
		return (int) $term['term_id'];
	}

	/**
	 * Ban a user from a community according to current meta model.
	 *
	 * @param int $user_id User ID.
	 * @param int $community_id Community ID.
	 * @return void
	 */
	protected function ban_user_from_community( $user_id, $community_id ) {
		update_user_meta( $user_id, \MHAForum\Includes\Permission_Service::COMMUNITY_BANS_META, array( (int) $community_id ) );
	}

	/**
	 * Clear the basic vote rate limiter for a user.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	protected function clear_vote_rate_limit( $user_id ) {
		delete_transient( 'mha_forum_vote_rl_' . (int) $user_id );
	}

	/**
	 * Create a temporary PNG file suitable for sideload tests.
	 *
	 * @return array<string, mixed>
	 */
	protected function create_temp_image_upload() {
		$tmp_file = wp_tempnam( 'mha-forum-test-image.png' );
		$image    = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9sXn/0sAAAAASUVORK5CYII=' );
		file_put_contents( $tmp_file, $image );

		return array(
			'name'     => 'test-image.png',
			'type'     => 'image/png',
			'tmp_name' => $tmp_file,
			'error'    => 0,
			'size'     => filesize( $tmp_file ),
		);
	}

	/**
	 * Build a REST request for a post update.
	 *
	 * @param int                  $post_id Post ID.
	 * @param array<string, mixed> $params Params.
	 * @return WP_REST_Request
	 */
	protected function build_post_update_request( $post_id, $params ) {
		$request = new WP_REST_Request( 'POST', '/wp/v2/mha_discussion/' . $post_id );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}

		return $request;
	}
}
