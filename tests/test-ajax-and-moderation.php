<?php
/**
 * AJAX and moderation flow tests.
 *
 * @package MHAForumTests
 */

use MHAForum\Includes\Permission_Service;

require_once __DIR__ . '/base-test-case.php';

class Test_MHA_Forum_Ajax_And_Moderation extends MHA_Forum_Base_Test_Case {
	/**
	 * Capture wp_die JSON output from AJAX-style handlers.
	 *
	 * @param callable $callback Handler.
	 * @return array<string, mixed>
	 */
	protected function capture_json_response( $callback ) {
		add_filter(
			'wp_die_handler',
			static function () {
				return static function ( $message ) {
					throw new Exception( (string) $message );
				};
			}
		);

		try {
			$callback();
		} catch ( Exception $exception ) {
			$payload = json_decode( $exception->getMessage(), true );
			return is_array( $payload ) ? $payload : array( 'raw' => $exception->getMessage() );
		}

		return array();
	}

	public function test_only_authorized_users_can_execute_discussion_moderate_actions() {
		$normal_user_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$moderator_id   = $this->create_forum_user(
			array(
				'role'        => 'mha_moderator',
				'trust_level' => Permission_Service::TRUST_VERIFIED,
			)
		);
		$post_id = $this->create_discussion(
			array(
				'post_status' => 'pending',
				'post_author' => $normal_user_id,
			)
		);

		wp_set_current_user( $normal_user_id );
		$_POST = array(
			'nonce'             => wp_create_nonce( 'mha_forum_nonce' ),
			'post_id'           => $post_id,
			'moderation_action' => 'approve',
		);
		$denied = $this->capture_json_response(
			static function () {
				( new \MHAForum\Includes\Ajax() )->discussion_moderate();
			}
		);

		$this->assertFalse( $denied['success'] );

		wp_set_current_user( $moderator_id );
		$_POST = array(
			'nonce'             => wp_create_nonce( 'mha_forum_nonce' ),
			'post_id'           => $post_id,
			'moderation_action' => 'approve',
		);
		$approved = $this->capture_json_response(
			static function () {
				( new \MHAForum\Includes\Ajax() )->discussion_moderate();
			}
		);

		$this->assertTrue( $approved['success'] );
		$this->assertSame( 'publish', get_post_status( $post_id ) );

		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'pending',
			)
		);

		$_POST['moderation_action'] = 'reject';
		$rejected = $this->capture_json_response(
			static function () {
				( new \MHAForum\Includes\Ajax() )->discussion_moderate();
			}
		);

		$this->assertTrue( $rejected['success'] );
		$this->assertSame( 'draft', get_post_status( $post_id ) );
	}

	public function test_comment_form_endpoint_denies_replies_on_locked_discussion() {
		$user_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id = $this->create_discussion();
		update_post_meta( $post_id, 'mha_locked', 1 );

		wp_set_current_user( $user_id );
		$_POST = array(
			'nonce'     => wp_create_nonce( 'mha_forum_nonce' ),
			'post_id'   => $post_id,
			'parent_id' => 0,
		);

		$response = $this->capture_json_response(
			static function () {
				( new \MHAForum\Includes\Ajax() )->comment_form();
			}
		);

		$this->assertFalse( $response['success'] );
	}

	public function test_comment_update_flow_allows_author_and_denies_other_user() {
		$author_id  = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$other_id   = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id    = $this->create_discussion();
		$comment_id = $this->create_forum_comment(
			array(
				'comment_post_ID' => $post_id,
				'user_id'         => $author_id,
			)
		);

		wp_set_current_user( $other_id );
		$_POST = array(
			'nonce'      => wp_create_nonce( 'mha_forum_nonce' ),
			'comment_id' => $comment_id,
			'content'    => 'Edited by intruder',
		);
		$denied = $this->capture_json_response(
			static function () {
				( new \MHAForum\Includes\Ajax() )->comment_update();
			}
		);
		$this->assertFalse( $denied['success'] );

		wp_set_current_user( $author_id );
		$_POST['content'] = 'Edited by author';
		$allowed = $this->capture_json_response(
			static function () {
				( new \MHAForum\Includes\Ajax() )->comment_update();
			}
		);

		$this->assertTrue( $allowed['success'] );
		$this->assertStringContainsString( 'Edited by author', $allowed['data']['html'] );
	}
}
