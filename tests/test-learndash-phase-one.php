<?php
/**
 * LearnDash phase one permission and upgrade tests.
 *
 * @package MHAForumTests
 */

use MHAForum\Includes\Permission_Service;
use MHAForum\Includes\Permissions;

require_once __DIR__ . '/base-test-case.php';

class Test_MHA_Forum_LearnDash_Phase_One extends MHA_Forum_Base_Test_Case {
	protected $ld_access_filter = null;

	public function tearDown(): void {
		if ( null !== $this->ld_access_filter ) {
			remove_filter( 'mha_forum_learndash_user_has_course_access', $this->ld_access_filter, 10 );
			$this->ld_access_filter = null;
		}

		remove_filter( 'mha_forum_learndash_is_active', '__return_true', 10 );
		parent::tearDown();
	}

	public function test_existing_installation_reapplies_member_caps_when_permission_version_changes() {
		update_option( Permissions::OPTION_VERSION, '1' );

		Permissions::maybe_upgrade_roles();

		$subscriber = get_role( 'subscriber' );
		$this->assertNotNull( $subscriber );
		$this->assertTrue( $subscriber->has_cap( Permissions::CAP_CREATE_DISCUSSIONS ) );
		$this->assertTrue( $subscriber->has_cap( Permissions::CAP_COMMENT ) );
		$this->assertSame( Permissions::VERSION, (string) get_option( Permissions::OPTION_VERSION ) );
	}

	public function test_subscriber_enrolled_in_course_can_create_discussion_in_learndash_community() {
		add_filter( 'mha_forum_learndash_is_active', '__return_true' );
		$user_id      = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$community_id = $this->create_community();

		update_term_meta(
			$community_id,
			'mha_community_meta',
			array(
				'ld_context_type'    => 'course',
				'ld_context_id'      => 123,
				'ld_course_id'       => 123,
				'ld_visibility_mode' => 'enrolled',
			)
		);

		$this->ld_access_filter = static function ( $allowed, $checked_user_id, $course_id ) use ( $user_id ) {
			unset( $allowed );
			return (int) $checked_user_id === (int) $user_id && 123 === (int) $course_id;
		};
		add_filter( 'mha_forum_learndash_user_has_course_access', $this->ld_access_filter, 10, 3 );

		$this->assertTrue( user_can( $user_id, Permissions::CAP_CREATE_DISCUSSIONS ) );
		$this->assertTrue( Permission_Service::can_view_community( $user_id, $community_id ) );
		$this->assertTrue( Permission_Service::can_create_discussion( $user_id, $community_id ) );
	}

	public function test_subscriber_not_enrolled_in_course_cannot_create_discussion_in_learndash_community() {
		add_filter( 'mha_forum_learndash_is_active', '__return_true' );
		$user_id      = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$community_id = $this->create_community();

		update_term_meta(
			$community_id,
			'mha_community_meta',
			array(
				'ld_context_type'    => 'course',
				'ld_context_id'      => 456,
				'ld_course_id'       => 456,
				'ld_visibility_mode' => 'enrolled',
			)
		);

		$this->ld_access_filter = static function () {
			return false;
		};
		add_filter( 'mha_forum_learndash_user_has_course_access', $this->ld_access_filter, 10, 3 );

		$this->assertTrue( user_can( $user_id, Permissions::CAP_CREATE_DISCUSSIONS ) );
		$this->assertFalse( Permission_Service::can_view_community( $user_id, $community_id ) );
		$this->assertFalse( Permission_Service::can_create_discussion( $user_id, $community_id ) );
	}
}
