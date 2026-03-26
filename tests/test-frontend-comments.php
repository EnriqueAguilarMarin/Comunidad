<?php
/**
 * Frontend threaded comments tests.
 *
 * @package MHAForumTests
 */

use MHAForum\Includes\Frontend;

require_once __DIR__ . '/base-test-case.php';

class Test_MHA_Forum_Frontend_Comments extends MHA_Forum_Base_Test_Case {
	public function test_get_comments_for_post_returns_threaded_dataset_without_template_side_queries() {
		$post_id   = $this->create_discussion();
		$author_id = $this->create_forum_user();

		$parent_a = $this->create_forum_comment(
			array(
				'comment_post_ID'  => $post_id,
				'user_id'          => $author_id,
				'comment_content'  => 'Parent A',
				'comment_date_gmt' => '2024-01-01 10:00:00',
			)
		);
		$parent_b = $this->create_forum_comment(
			array(
				'comment_post_ID'  => $post_id,
				'user_id'          => $author_id,
				'comment_content'  => 'Parent B',
				'comment_date_gmt' => '2024-01-01 12:00:00',
			)
		);
		$child_a1 = $this->create_forum_comment(
			array(
				'comment_post_ID'  => $post_id,
				'user_id'          => $author_id,
				'comment_parent'   => $parent_a,
				'comment_content'  => 'Child A1',
				'comment_date_gmt' => '2024-01-01 13:00:00',
			)
		);
		$child_a2 = $this->create_forum_comment(
			array(
				'comment_post_ID'  => $post_id,
				'user_id'          => $author_id,
				'comment_parent'   => $parent_a,
				'comment_content'  => 'Child A2',
				'comment_date_gmt' => '2024-01-01 14:00:00',
			)
		);
		$grandchild = $this->create_forum_comment(
			array(
				'comment_post_ID'  => $post_id,
				'user_id'          => $author_id,
				'comment_parent'   => $child_a1,
				'comment_content'  => 'Grandchild',
				'comment_date_gmt' => '2024-01-01 15:00:00',
			)
		);

		update_comment_meta( $parent_a, 'mha_score', 4 );
		update_comment_meta( $parent_b, 'mha_score', 5 );
		update_comment_meta( $child_a1, 'mha_score', 2 );
		update_comment_meta( $child_a2, 'mha_score', 1 );
		update_comment_meta( $grandchild, 'mha_score', 3 );

		$data = Frontend::get_comments_for_post( $post_id, 'best' );

		$this->assertSame( 5, $data['count'] );
		$this->assertCount( 2, $data['top_level'] );
		$this->assertSame( $parent_a, (int) $data['top_level'][0]->comment_ID );
		$this->assertSame( $parent_b, (int) $data['top_level'][1]->comment_ID );
		$this->assertArrayHasKey( $parent_a, $data['children_map'] );
		$this->assertCount( 2, $data['children_map'][ $parent_a ] );
		$this->assertSame( $child_a1, (int) $data['children_map'][ $parent_a ][0]->comment_ID );
		$this->assertArrayHasKey( $child_a1, $data['children_map'] );
		$this->assertSame( $grandchild, (int) $data['children_map'][ $child_a1 ][0]->comment_ID );
	}
}
