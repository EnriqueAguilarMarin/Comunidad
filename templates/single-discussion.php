<?php
defined( 'ABSPATH' ) || exit;
get_header();
echo do_shortcode( '[mha_forum_post id="' . get_the_ID() . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
get_footer();
