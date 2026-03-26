<?php
/**
 * Template loader.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Templates {
	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'template_include', array( $this, 'maybe_use_single_template' ) );
		add_filter( 'template_include', array( $this, 'maybe_use_taxonomy_template' ) );
	}

	/**
	 * Locate a plugin template, allowing theme overrides.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function locate( $template ) {
		$theme_template = locate_template( 'mha-forum/' . $template );
		if ( $theme_template ) {
			return $theme_template;
		}

		return MHA_FORUM_PATH . 'templates/' . $template;
	}

	/**
	 * Load template.
	 *
	 * @param string               $template Template relative path.
	 * @param array<string, mixed> $args Data.
	 * @return string
	 */
	public static function render( $template, $args = array() ) {
		ob_start();
		extract( $args, EXTR_SKIP );
		include self::locate( $template );
		return (string) ob_get_clean();
	}

	/**
	 * Replace single template.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public function maybe_use_single_template( $template ) {
		if ( is_singular( 'mha_discussion' ) ) {
			return self::locate( 'single-discussion.php' );
		}

		return $template;
	}

	/**
	 * Replace taxonomy template.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public function maybe_use_taxonomy_template( $template ) {
		if ( is_tax( 'mha_community' ) ) {
			return self::locate( 'archive-community.php' );
		}

		return $template;
	}
}
