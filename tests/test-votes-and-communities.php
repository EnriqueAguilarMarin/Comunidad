<?php
/**
 * Vote system and community permission tests.
 *
 * @package MHAForumTests
 */

use MHAForum\Includes\Permission_Service;
use MHAForum\Includes\Votes;

require_once __DIR__ . '/base-test-case.php';

class Test_MHA_Forum_Votes_And_Communities extends MHA_Forum_Base_Test_Case {
	public function test_save_vote_accepts_valid_discussion_vote() {
		$voter_id  = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$author_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id   = $this->create_discussion( array( 'post_author' => $author_id ) );

		$result = Votes::save_vote( $voter_id, 'post', $post_id, 1 );

		$this->assertIsArray( $result );
		$this->assertSame( 1, $result['score'] );
		$this->assertSame( 1, (int) get_post_meta( $post_id, 'mha_score', true ) );
		$this->assertSame( 1, Votes::get_user_vote( $voter_id, 'post', $post_id ) );
	}

	public function test_save_vote_accepts_valid_forum_comment_vote() {
		$voter_id    = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$commenter_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id     = $this->create_discussion();
		$comment_id  = $this->create_forum_comment(
			array(
				'comment_post_ID' => $post_id,
				'user_id'         => $commenter_id,
			)
		);

		$result = Votes::save_vote( $voter_id, 'comment', $comment_id, 1 );

		$this->assertIsArray( $result );
		$this->assertSame( 1, $result['score'] );
		$this->assertSame( 1, (int) get_comment_meta( $comment_id, 'mha_score', true ) );
		$this->assertSame( 1, Votes::get_user_vote( $voter_id, 'comment', $comment_id ) );
	}

	public function test_save_vote_rejects_self_vote() {
		$user_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id = $this->create_discussion( array( 'post_author' => $user_id ) );

		$result = Votes::save_vote( $user_id, 'post', $post_id, 1 );

		$this->assertWPError( $result );
		$this->assertSame( 'mha_vote_forbidden', $result->get_error_code() );
	}

	public function test_save_vote_rejects_object_outside_forum_domain() {
		$user_id      = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$regular_post = $this->create_regular_post();

		$result = Votes::save_vote( $user_id, 'post', $regular_post, 1 );

		$this->assertWPError( $result );
		$this->assertSame( 'mha_vote_forbidden', $result->get_error_code() );
	}

	public function test_save_vote_rejects_invalid_vote_value() {
		$voter_id  = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$author_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id   = $this->create_discussion( array( 'post_author' => $author_id ) );

		$result = Votes::save_vote( $voter_id, 'post', $post_id, 2 );

		$this->assertWPError( $result );
		$this->assertSame( 'mha_invalid_vote', $result->get_error_code() );
	}

	public function test_save_vote_updates_existing_vote_consistently() {
		$voter_id  = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$author_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id   = $this->create_discussion( array( 'post_author' => $author_id ) );

		$first = Votes::save_vote( $voter_id, 'post', $post_id, 1 );
		$this->assertIsArray( $first );
		$this->assertSame( 1, $first['score'] );

		$this->clear_vote_rate_limit( $voter_id );
		$second = Votes::save_vote( $voter_id, 'post', $post_id, -1 );
		$this->assertIsArray( $second );
		$this->assertSame( -1, $second['score'] );
		$this->assertSame( -1, Votes::get_user_vote( $voter_id, 'post', $post_id ) );

		$this->clear_vote_rate_limit( $voter_id );
		$third = Votes::save_vote( $voter_id, 'post', $post_id, -1 );
		$this->assertIsArray( $third );
		$this->assertSame( 0, $third['score'] );
		$this->assertSame( 0, Votes::get_user_vote( $voter_id, 'post', $post_id ) );
	}

	public function test_save_vote_applies_basic_rate_limit() {
		$voter_id  = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$author_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id   = $this->create_discussion( array( 'post_author' => $author_id ) );

		$first = Votes::save_vote( $voter_id, 'post', $post_id, 1 );
		$this->assertIsArray( $first );

		$second = Votes::save_vote( $voter_id, 'post', $post_id, -1 );
		$this->assertWPError( $second );
		$this->assertSame( 'mha_vote_rate_limited', $second->get_error_code() );
	}

	public function test_normal_user_cannot_manage_community() {
		$user_id      = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$community_id = $this->create_community();

		$this->assertFalse( Permission_Service::can_manage_community( $user_id, $community_id ) );
	}

	public function test_community_admin_can_manage_community() {
		$user_id      = $this->create_forum_user(
			array(
				'role'        => 'mha_community_admin',
				'trust_level' => Permission_Service::TRUST_VERIFIED,
			)
		);
		$community_id = $this->create_community();

		$this->assertTrue( Permission_Service::can_manage_community( $user_id, $community_id ) );
	}

	public function test_site_admin_can_manage_community() {
		$admin_id     = $this->create_site_admin_user();
		$community_id = $this->create_community();

		$this->assertTrue( Permission_Service::can_manage_community( $admin_id, $community_id ) );
	}

	public function test_can_manage_community_fails_for_missing_term() {
		$user_id = $this->create_forum_user(
			array(
				'role'        => 'mha_community_admin',
				'trust_level' => Permission_Service::TRUST_VERIFIED,
			)
		);

		$this->assertFalse( Permission_Service::can_manage_community( $user_id, 999999 ) );
	}

	public function test_community_ban_blocks_creation_but_not_current_manage_logic() {
		$user_id      = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$community_id = $this->create_community();
		$this->ban_user_from_community( $user_id, $community_id );

		$this->assertFalse( Permission_Service::can_create_discussion( $user_id, $community_id ) );
		$this->assertFalse( Permission_Service::can_manage_community( $user_id, $community_id ) );
	}
}
