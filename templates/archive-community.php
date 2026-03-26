<?php
defined( 'ABSPATH' ) || exit;
get_header();
$term = get_queried_object();
echo do_shortcode( '[mha_forum_community slug="' . esc_attr( $term->slug ) . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
get_footer();
