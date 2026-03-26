<?php
/**
 * REST meta access tests.
 *
 * @package MHAForumTests
 */

use MHAForum\Includes\Permission_Service;

require_once __DIR__ . '/base-test-case.php';

class Test_MHA_Forum_REST_Meta_Access extends MHA_Forum_Base_Test_Case {
	public function test_rest_denies_sensitive_meta_updates_without_caps() {
		$user_id = $this->create_forum_user( array( 'trust_level' => Permission_Service::TRUST_VERIFIED ) );
		$post_id = $this->create_discussion( array( 'post_author' => $user_id ) );

		wp_set_current_user( $user_id );
		$request  = $this->build_post_update_request(
			$post_id,
			array(
				'meta' => array(
					'mha_pinned'   => true,
					'mha_locked'   => true,
					'mha_trending' => 99.9,
				),
			)
		);
		$response = rest_do_request( $request );

		$this->assertNotSame( 200, $response->get_status() );
		$this->assertNotEquals( 1, (int) get_post_meta( $post_id, 'mha_pinned', true ) );
		$this->assertNotEquals( 1, (int) get_post_meta( $post_id, 'mha_locked', true ) );
	}

	public function test_rest_allows_sensitive_meta_updates_with_correct_caps() {
		$moderator_id = $this->create_forum_user(
			array(
				'role'        => 'mha_moderator',
				'trust_level' => Permission_Service::TRUST_VERIFIED,
			)
		);
		$post_id = $this->create_discussion();

		$user = get_user_by( 'id', $moderator_id );
		$user->add_cap( \MHAForum\Includes\Permissions::CAP_MANAGE_FORUM_TOOLS );

		wp_set_current_user( $moderator_id );
		$request  = $this->build_post_update_request(
			$post_id,
			array(
				'meta' => array(
					'mha_pinned'   => true,
					'mha_locked'   => true,
					'mha_trending' => 42.5,
				),
			)
		);
		$response = rest_do_request( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 1, (int) get_post_meta( $post_id, 'mha_pinned', true ) );
		$this->assertSame( 1, (int) get_post_meta( $post_id, 'mha_locked', true ) );
		$this->assertSame( 42.5, (float) get_post_meta( $post_id, 'mha_trending', true ) );
	}
}
