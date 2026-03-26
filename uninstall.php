<?php
/**
 * Uninstall handler.
 *
 * @package MHAForum
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'mha_forum_settings' );
