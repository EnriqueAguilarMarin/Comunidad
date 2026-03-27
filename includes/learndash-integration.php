<?php
/**
 * Optional LearnDash integration bootstrap.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class LearnDash_Integration {
	/**
	 * LearnDash integration schema option.
	 */
	const OPTION_VERSION = 'mha_forum_learndash_version';

	/**
	 * LearnDash integration schema version.
	 */
	const VERSION = '1';

	/**
	 * Check whether LearnDash integration can be used.
	 *
	 * @return bool
	 */
	public static function is_active() {
		$is_active = defined( 'LEARNDASH_VERSION' ) || function_exists( 'learndash_get_course_id' ) || post_type_exists( 'sfwd-courses' );
		return (bool) apply_filters( 'mha_forum_learndash_is_active', $is_active );
	}

	/**
	 * Register optional hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		if ( ! self::is_active() ) {
			return;
		}
	}

	/**
	 * Upgrade LearnDash integration metadata/state.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( (string) get_option( self::OPTION_VERSION, '' ) === self::VERSION ) {
			return;
		}

		update_option( self::OPTION_VERSION, self::VERSION );
	}
}
