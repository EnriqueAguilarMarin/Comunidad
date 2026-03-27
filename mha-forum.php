<?php
/**
 * Plugin Name: MHA Forum
 * Plugin URI: https://example.com/mha-forum
 * Description: Foro moderno tipo Reddit para WordPress con integración nativa con Elementor.
 * Version: 0.1.1
 * Author: MHA
 * Text Domain: mha-forum
 * Domain Path: /languages
 * Requires at least: 6.3
 * Requires PHP: 7.4
 *
 * @package MHAForum
 */

defined( 'ABSPATH' ) || exit;

$mha_forum_plugin_data = function_exists( 'get_file_data' )
	? get_file_data(
		__FILE__,
		array(
			'Version' => 'Version',
		),
		'plugin'
	)
	: array();

define( 'MHA_FORUM_VERSION', ! empty( $mha_forum_plugin_data['Version'] ) ? (string) $mha_forum_plugin_data['Version'] : '0.1.1' );
define( 'MHA_FORUM_FILE', __FILE__ );
define( 'MHA_FORUM_PATH', plugin_dir_path( __FILE__ ) );
define( 'MHA_FORUM_URL', plugin_dir_url( __FILE__ ) );

require_once MHA_FORUM_PATH . 'includes/activator.php';
require_once MHA_FORUM_PATH . 'includes/deactivator.php';

spl_autoload_register(
	static function ( $class ) {
		$prefix = 'MHAForum\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$relative = str_replace( '_', '-', $relative );
		$parts    = explode( '\\', $relative );
		$root     = strtolower( array_shift( $parts ) );
		$parts    = array_map( 'strtolower', $parts );
		$parts    = array_map(
			static function ( $part ) {
				return str_replace( '_', '-', $part );
			},
			$parts
		);

		if ( empty( $parts ) ) {
			return;
		}

		$path = MHA_FORUM_PATH . $root . '/' . implode( '/', $parts ) . '.php';
		if ( file_exists( $path ) ) {
			require_once $path;
			return;
		}

		if ( 'elementor' === $root && 'widgets' === $parts[0] ) {
			$widget_path = MHA_FORUM_PATH . 'elementor/widgets/' . implode( '/', array_slice( $parts, 1 ) ) . '.php';
			if ( file_exists( $widget_path ) ) {
				require_once $widget_path;
			}
		}
	}
);

register_activation_hook( __FILE__, array( 'MHAForum\\Includes\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MHAForum\\Includes\\Deactivator', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'mha-forum', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		$app = new MHAForum\Includes\Plugin();
		$app->run();
	}
);
