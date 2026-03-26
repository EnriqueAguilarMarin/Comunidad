<?php
/**
 * Permission service coverage tests.
 *
 * @package MHAForumTests
 */

use MHAForum\Includes\Permission_Service;

require_once __DIR__ . '/base-test-case.php';

class Test_MHA_Forum_Permission_Service extends MHA_Forum_Base_Test_Case {
	public function test_new_member_can_create_discussion_but_not_publish_directly() {
		$user_id = $this->create_forum_user(
			array(
				'trust_level' => Permission_Service::TRUST_NEW,
			)
		);

		$this->assertTrue( Permission_Service::can_create_discussion( $user_id ) );
		$this->assertFalse( Permission_Service::can_publish_discussion( $user_id ) );
	}

	public function test_verified_member_can_create_discussion_and_publish_directly() {
		$user_id = $this->create_forum_user(
			array(
				'trust_level' => Permission_Service::TRUST_VERIFIED,
			)
		);

		$this->assertTrue( Permission_Service::can_create_discussion( $user_id ) );
		$this->assertTrue( Permission_Service::can_publish_discussion( $user_id ) );
	}

	public function test_author_cannot_pin_or_lock_own_discussion_without_moderation_caps() {
		$user_id = $this->create_forum_user(
			array(
				'trust_level' => Permission_Service::TRUST_VERIFIED,
			)
		);
		$post_id = $this->create_discussion(
			array(
				'post_author' => $user_id,
			)
		);

		$this->assertFalse( Permission_Service::can_pin_discussion( $user_id, $post_id ) );
		$this->assertFalse( Permission_Service::can_lock_discussion( $user_id, $post_id ) );
	}

	public function test_moderator_can_pin_and_lock_but_normal_user_cannot() {
		$moderator_id = $this->create_forum_user(
			array(
				'role'        => 'mha_moderator',
				'trust_level' => Permission_Service::TRUST_VERIFIED,
			)
		);
		$normal_user_id = $this->create_forum_user(
			array(
				'trust_level' => Permission_Service::TRUST_VERIFIED,
			)
		);
		$post_id = $this->create_discussion();

		$this->assertTrue( Permission_Service::can_pin_discussion( $moderator_id, $post_id ) );
		$this->assertTrue( Permission_Service::can_lock_discussion( $moderator_id, $post_id ) );
		$this->assertFalse( Permission_Service::can_pin_discussion( $normal_user_id, $post_id ) );
		$this->assertFalse( Permission_Service::can_lock_discussion( $normal_user_id, $post_id ) );
	}

	public function test_user_cannot_vote_own_post_or_own_comment() {
		$user_id    = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id    = $this->create_discussion( array( 'post_author' => $user_id ) );
		$comment_id = $this->create_forum_comment(
			array(
				'comment_post_ID' => $post_id,
				'user_id'         => $user_id,
			)
		);

		$this->assertFalse( Permission_Service::can_vote( $user_id, 'post', $post_id ) );
		$this->assertFalse( Permission_Service::can_vote( $user_id, 'comment', $comment_id ) );
	}

	public function test_user_cannot_vote_non_forum_post_or_comment_outside_forum() {
		$user_id        = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$regular_post   = $this->create_regular_post();
		$regular_comment = self::factory()->comment->create(
			array(
				'comment_post_ID' => $regular_post,
				'user_id'         => self::factory()->user->create(),
				'comment_approved' => 1,
			)
		);

		$this->assertFalse( Permission_Service::can_vote( $user_id, 'post', $regular_post ) );
		$this->assertFalse( Permission_Service::can_vote( $user_id, 'comment', $regular_comment ) );
	}

	public function test_logged_in_user_cannot_reply_on_locked_discussion() {
		$user_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id = $this->create_discussion();
		update_post_meta( $post_id, 'mha_locked', 1 );

		$this->assertFalse( Permission_Service::can_comment( $user_id, $post_id ) );
	}

	public function test_only_author_with_permission_can_edit_comment_backend() {
		$author_id  = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$other_id   = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id    = $this->create_discussion();
		$comment_id = $this->create_forum_comment(
			array(
				'comment_post_ID' => $post_id,
				'user_id'         => $author_id,
			)
		);

		$this->assertTrue( Permission_Service::can_edit_comment( $author_id, $comment_id ) );
		$this->assertFalse( Permission_Service::can_edit_comment( $other_id, $comment_id ) );
	}
}
