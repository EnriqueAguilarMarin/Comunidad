<?php
/**
 * Frontend context and embedded shortcode coverage.
 *
 * @package MHAForumTests
 */

use MHAForum\Includes\Frontend_Context;
use MHAForum\Includes\Frontend_Assets;
use MHAForum\Includes\Frontend_Renderer;
use MHAForum\Includes\Shortcodes;

require_once __DIR__ . '/base-test-case.php';

class Test_MHA_Forum_Frontend_Context_And_Shortcodes extends MHA_Forum_Base_Test_Case {
	public function setUp(): void {
		parent::setUp();

		register_post_type(
			'sfwd-courses',
			array(
				'public' => true,
			)
		);

		register_post_type(
			'sfwd-lessons',
			array(
				'public' => true,
			)
		);

		register_post_type(
			'sfwd-topic',
			array(
				'public' => true,
			)
		);
	}

	public function tearDown(): void {
		remove_filter( 'mha_forum_learndash_is_active', '__return_true', 10 );
		parent::tearDown();
	}

	public function test_is_forum_page_is_true_on_learndash_course_singular() {
		add_filter( 'mha_forum_learndash_is_active', '__return_true' );

		$course_id = self::factory()->post->create(
			array(
				'post_type'   => 'sfwd-courses',
				'post_status' => 'publish',
				'post_title'  => 'Course',
			)
		);

		$this->go_to( get_permalink( $course_id ) );

		$this->assertTrue( Frontend_Context::is_forum_page() );
	}

	public function test_is_forum_page_detects_forum_shortcode_in_elementor_data() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Builder Page',
				'post_content' => '',
			)
		);

		update_post_meta( $post_id, '_elementor_data', '[{"widgetType":"shortcode","settings":{"shortcode":"[mha_forum_course_community]"}}]' );

		$this->go_to( get_permalink( $post_id ) );

		$this->assertTrue( Frontend_Context::is_forum_page() );
	}

	public function test_is_forum_page_is_true_on_learndash_topic_singular() {
		add_filter( 'mha_forum_learndash_is_active', '__return_true' );

		$topic_id = self::factory()->post->create(
			array(
				'post_type'   => 'sfwd-topic',
				'post_status' => 'publish',
				'post_title'  => 'Topic',
			)
		);

		$this->go_to( get_permalink( $topic_id ) );

		$this->assertTrue( Frontend_Context::is_forum_page() );
	}

	public function test_course_community_shortcode_uses_embedded_wrapper_and_feed_scope() {
		add_filter( 'mha_forum_learndash_is_active', '__return_true' );

		$course_id = self::factory()->post->create(
			array(
				'post_type'   => 'sfwd-courses',
				'post_status' => 'publish',
				'post_title'  => 'Embedded Course',
			)
		);

		$community_id = $this->create_community(
			array(
				'name' => 'Course Community',
				'slug' => 'course-community',
			)
		);

		update_term_meta(
			$community_id,
			'mha_community_meta',
			array(
				'ld_context_type'    => 'course',
				'ld_context_id'      => $course_id,
				'ld_course_id'       => $course_id,
				'ld_visibility_mode' => 'open',
			)
		);

		$this->go_to( get_permalink( $course_id ) );

		$html = ( new Shortcodes() )->course_community( array( 'course_id' => $course_id ) );

		$this->assertStringContainsString( 'mha-forum-course-community', $html );
		$this->assertStringContainsString( 'mha-forum-course-community__feed', $html );
		$this->assertStringContainsString( 'data-mha-feed', $html );
		$this->assertStringContainsString( 'data-feed-community="course-community"', $html );
	}

	public function test_forum_feed_markup_exposes_instance_wrapper_for_javascript() {
		$html = Frontend_Renderer::render_feed(
			array(
				'posts_per_page' => 5,
			)
		);

		$this->assertStringContainsString( 'class="mha-forum__feed"', $html );
		$this->assertStringContainsString( 'data-mha-feed-instance', $html );
		$this->assertStringContainsString( 'mha-forum__discussion-stream', $html );
	}

	public function test_assets_enqueue_on_learndash_singular_surface() {
		add_filter( 'mha_forum_learndash_is_active', '__return_true' );

		$course_id = self::factory()->post->create(
			array(
				'post_type'   => 'sfwd-courses',
				'post_status' => 'publish',
				'post_title'  => 'Course With Assets',
			)
		);

		$this->go_to( get_permalink( $course_id ) );

		wp_dequeue_style( 'mha-forum' );
		wp_dequeue_script( 'mha-forum' );

		$assets = new Frontend_Assets();
		$assets->enqueue_assets();

		$this->assertTrue( wp_style_is( 'mha-forum', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'mha-forum', 'enqueued' ) );
	}
}
