<?php
/**
 * Discussion service tests.
 *
 * @package MHAForumTests
 */

use MHAForum\Includes\Discussion_Service;
use MHAForum\Includes\Permission_Service;
use MHAForum\Includes\Permissions;

require_once __DIR__ . '/base-test-case.php';

class Test_MHA_Forum_Discussion_Service extends MHA_Forum_Base_Test_Case {
	public function test_new_member_creates_discussion_and_gets_pending_status() {
		$user_id = $this->create_forum_user(
			array(
				'trust_level' => Permission_Service::TRUST_NEW,
			)
		);

		$result = Discussion_Service::create_discussion(
			$user_id,
			array(
				'title'   => 'Pending title',
				'content' => 'Pending content',
			)
		);

		$this->assertIsArray( $result );
		$this->assertSame( 'pending', $result['post_status'] );
		$this->assertSame( 'pending', get_post_status( $result['post_id'] ) );
	}

	public function test_verified_member_creates_discussion_and_gets_publish_status() {
		$user_id = $this->create_forum_user(
			array(
				'trust_level' => Permission_Service::TRUST_VERIFIED,
			)
		);

		$result = Discussion_Service::create_discussion(
			$user_id,
			array(
				'title'   => 'Published title',
				'content' => 'Published content',
			)
		);

		$this->assertIsArray( $result );
		$this->assertSame( 'publish', $result['post_status'] );
		$this->assertSame( 'publish', get_post_status( $result['post_id'] ) );
	}

	public function test_user_banned_from_community_cannot_create_in_that_community() {
		$user_id      = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$community_id = $this->create_community();
		$this->ban_user_from_community( $user_id, $community_id );

		$result = Discussion_Service::create_discussion(
			$user_id,
			array(
				'title'        => 'Blocked',
				'content'      => 'Blocked content',
				'community_id' => $community_id,
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( 'mha_create_discussion_forbidden', $result->get_error_code() );
	}

	public function test_invalid_community_fails() {
		$user_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );

		$result = Discussion_Service::create_discussion(
			$user_id,
			array(
				'title'        => 'Bad community',
				'content'      => 'Bad content',
				'community_id' => 999999,
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( 'mha_invalid_community', $result->get_error_code() );
	}

	public function test_tags_are_assigned_correctly() {
		$user_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );

		$result = Discussion_Service::create_discussion(
			$user_id,
			array(
				'title'   => 'Tagged discussion',
				'content' => 'Tagged content',
				'tags'    => 'php, wordpress, elementor',
			)
		);

		$terms = wp_get_post_terms( $result['post_id'], 'mha_tag', array( 'fields' => 'names' ) );
		sort( $terms );

		$this->assertSame( array( 'elementor', 'php', 'wordpress' ), $terms );
	}

	public function test_media_is_ignored_without_upload_cap() {
		$user_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$user    = get_user_by( 'id', $user_id );
		$user->remove_cap( Permissions::CAP_UPLOAD_DISCUSSION_MEDIA );

		$result = Discussion_Service::create_discussion(
			$user_id,
			array(
				'title'               => 'No media cap',
				'content'             => 'No media content',
				'featured_image_file' => $this->create_temp_image_upload(),
			)
		);

		$this->assertIsArray( $result );
		$this->assertSame( 0, (int) $result['attachment_id'] );
		$this->assertFalse( has_post_thumbnail( $result['post_id'] ) );
	}

	public function test_media_is_processed_when_user_has_cap_and_file_is_valid() {
		$user_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );

		$result = Discussion_Service::create_discussion(
			$user_id,
			array(
				'title'               => 'With media',
				'content'             => 'Media content',
				'featured_image_file' => $this->create_temp_image_upload(),
			)
		);

		$this->assertIsArray( $result );
		$this->assertGreaterThan( 0, (int) $result['attachment_id'] );
		$this->assertTrue( has_post_thumbnail( $result['post_id'] ) );
		$this->assertNull( $result['media_error'] );
	}
}
