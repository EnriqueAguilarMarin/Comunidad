<?php
/**
 * Settings and options.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Settings {
	/**
	 * Settings schema version option.
	 */
	const OPTION_SCHEMA_VERSION = 'mha_forum_settings_schema_version';

	/**
	 * Settings schema version.
	 */
	const SCHEMA_VERSION = '1';

	/**
	 * Default settings.
	 *
	 * @var array<string, mixed>
	 */
	protected static $defaults = array(
		'enable_votes'          => 1,
		'enable_threaded'       => 1,
		'enable_editing'        => 1,
		'require_moderation'    => 0,
		'posts_per_page'        => 10,
		'discussion_slug'       => 'discussions',
		'community_slug'        => 'community',
		'login_url'             => '',
		'register_url'          => '',
		'author_edit_minutes'   => 15,
		'load_google_fonts'     => 0,
			'appearance_accent'     => '#F07830',
			'appearance_bg'         => '#0d1420',
			'appearance_text'       => '#eef4ff',
			'appearance_border'     => '#314155',
		'appearance_radius'     => 16,
		'appearance_layout_width' => 1536,
		'appearance_show_sidebar' => 1,
		'appearance_density'    => 'comfortable',
		'appearance_page_bg_image' => '',
		'appearance_page_bg_position' => 'center center',
		'appearance_page_bg_repeat' => 'no-repeat',
		'appearance_page_bg_size' => 'cover',
			'appearance_card_bg'    => '#121b29',
			'appearance_card_shadow' => 'subtle',
		'appearance_gap'        => 24,
		'appearance_banner_radius' => 26,
		'appearance_sidebar_width' => 320,
		'discussion_cooldown'   => 5 * MINUTE_IN_SECONDS,
		'discussion_per_hour'   => 5,
		'comment_cooldown'      => 15,
		'comment_per_hour'      => 40,
		'report_cooldown'       => 10,
		'report_per_hour'       => 12,
		'vote_cooldown'         => 1,
		'vote_per_hour'         => 240,
	);

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Upgrade settings schema and backfill defaults.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( (string) get_option( self::OPTION_SCHEMA_VERSION, '' ) === self::SCHEMA_VERSION ) {
			return;
		}

		update_option( 'mha_forum_settings', self::get_settings() );
		update_option( self::OPTION_SCHEMA_VERSION, self::SCHEMA_VERSION );
	}

	/**
	 * Register option.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			'mha_forum_settings_group',
			'mha_forum_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::$defaults,
			)
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array<string, mixed> $values Raw values.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $values ) {
		$values = wp_parse_args( is_array( $values ) ? $values : array(), self::$defaults );

		return array(
			'enable_votes'        => ! empty( $values['enable_votes'] ) ? 1 : 0,
			'enable_threaded'     => ! empty( $values['enable_threaded'] ) ? 1 : 0,
			'enable_editing'      => ! empty( $values['enable_editing'] ) ? 1 : 0,
			'require_moderation'  => ! empty( $values['require_moderation'] ) ? 1 : 0,
			'posts_per_page'      => max( 1, absint( $values['posts_per_page'] ) ),
			'discussion_slug'     => sanitize_title( $values['discussion_slug'] ),
			'community_slug'      => sanitize_title( $values['community_slug'] ),
			'login_url'           => esc_url_raw( $values['login_url'] ),
			'register_url'        => esc_url_raw( $values['register_url'] ),
			'author_edit_minutes' => max( 1, absint( $values['author_edit_minutes'] ) ),
			'load_google_fonts'   => ! empty( $values['load_google_fonts'] ) ? 1 : 0,
			'appearance_accent'   => self::sanitize_color( $values['appearance_accent'], self::$defaults['appearance_accent'] ),
			'appearance_bg'       => self::sanitize_color( $values['appearance_bg'], self::$defaults['appearance_bg'] ),
			'appearance_text'     => self::sanitize_color( $values['appearance_text'], self::$defaults['appearance_text'] ),
			'appearance_border'   => self::sanitize_color( $values['appearance_border'], self::$defaults['appearance_border'] ),
			'appearance_radius'   => min( 28, max( 6, absint( $values['appearance_radius'] ) ) ),
			'appearance_layout_width' => min( 1600, max( 760, absint( $values['appearance_layout_width'] ) ) ),
			'appearance_show_sidebar' => ! empty( $values['appearance_show_sidebar'] ) ? 1 : 0,
			'appearance_density'  => in_array( $values['appearance_density'], array( 'compact', 'comfortable', 'relaxed' ), true ) ? $values['appearance_density'] : self::$defaults['appearance_density'],
			'appearance_page_bg_image' => esc_url_raw( $values['appearance_page_bg_image'] ),
			'appearance_page_bg_position' => self::sanitize_choice( $values['appearance_page_bg_position'], array( 'center center', 'center top', 'top center', 'left top', 'right top' ), self::$defaults['appearance_page_bg_position'] ),
			'appearance_page_bg_repeat' => self::sanitize_choice( $values['appearance_page_bg_repeat'], array( 'no-repeat', 'repeat', 'repeat-x', 'repeat-y' ), self::$defaults['appearance_page_bg_repeat'] ),
			'appearance_page_bg_size' => self::sanitize_choice( $values['appearance_page_bg_size'], array( 'cover', 'contain', 'auto' ), self::$defaults['appearance_page_bg_size'] ),
			'appearance_card_bg'   => self::sanitize_color( $values['appearance_card_bg'], self::$defaults['appearance_card_bg'] ),
			'appearance_card_shadow' => self::sanitize_choice( $values['appearance_card_shadow'], array( 'none', 'subtle', 'soft' ), self::$defaults['appearance_card_shadow'] ),
			'appearance_gap'       => min( 48, max( 12, absint( $values['appearance_gap'] ) ) ),
			'appearance_banner_radius' => min( 40, max( 0, absint( $values['appearance_banner_radius'] ) ) ),
			'appearance_sidebar_width' => min( 420, max( 240, absint( $values['appearance_sidebar_width'] ) ) ),
			'discussion_cooldown' => max( 0, absint( $values['discussion_cooldown'] ) ),
			'discussion_per_hour' => max( 1, absint( $values['discussion_per_hour'] ) ),
			'comment_cooldown'    => max( 0, absint( $values['comment_cooldown'] ) ),
			'comment_per_hour'    => max( 1, absint( $values['comment_per_hour'] ) ),
			'report_cooldown'     => max( 0, absint( $values['report_cooldown'] ) ),
			'report_per_hour'     => max( 1, absint( $values['report_per_hour'] ) ),
			'vote_cooldown'       => max( 0, absint( $values['vote_cooldown'] ) ),
			'vote_per_hour'       => max( 1, absint( $values['vote_per_hour'] ) ),
		);
	}

	/**
	 * Get full option set.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		return wp_parse_args( get_option( 'mha_forum_settings', array() ), self::$defaults );
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key Setting key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public static function get_setting( $key, $fallback = null ) {
		$settings = self::get_settings();
		return $settings[ $key ] ?? $fallback;
	}

	/**
	 * Get density modifier class for public wrappers.
	 *
	 * @return string
	 */
	public static function get_density_class() {
		$density = (string) self::get_setting( 'appearance_density', 'comfortable' );
		return 'mha-forum--density-' . sanitize_html_class( $density ?: 'comfortable' );
	}

	/**
	 * Check whether sidebars are enabled for public views.
	 *
	 * @return bool
	 */
	public static function show_sidebar() {
		return ! empty( self::get_setting( 'appearance_show_sidebar', 1 ) );
	}

	/**
	 * Build the inline public CSS variable layer.
	 *
	 * @return string
	 */
	public static function get_public_theme_css() {
		$accent = (string) self::get_setting( 'appearance_accent', self::$defaults['appearance_accent'] );
		$bg     = (string) self::get_setting( 'appearance_bg', self::$defaults['appearance_bg'] );
		$text   = (string) self::get_setting( 'appearance_text', self::$defaults['appearance_text'] );
		$border = (string) self::get_setting( 'appearance_border', self::$defaults['appearance_border'] );
		$card_bg = (string) self::get_setting( 'appearance_card_bg', self::$defaults['appearance_card_bg'] );
		$radius = (int) self::get_setting( 'appearance_radius', self::$defaults['appearance_radius'] );
		$width  = (int) self::get_setting( 'appearance_layout_width', self::$defaults['appearance_layout_width'] );
		$gap    = (int) self::get_setting( 'appearance_gap', self::$defaults['appearance_gap'] );
		$banner_radius = (int) self::get_setting( 'appearance_banner_radius', self::$defaults['appearance_banner_radius'] );
		$sidebar_width = (int) self::get_setting( 'appearance_sidebar_width', self::$defaults['appearance_sidebar_width'] );
		$page_bg_image = (string) self::get_setting( 'appearance_page_bg_image', self::$defaults['appearance_page_bg_image'] );
		$page_bg_position = (string) self::get_setting( 'appearance_page_bg_position', self::$defaults['appearance_page_bg_position'] );
		$page_bg_repeat = (string) self::get_setting( 'appearance_page_bg_repeat', self::$defaults['appearance_page_bg_repeat'] );
		$page_bg_size = (string) self::get_setting( 'appearance_page_bg_size', self::$defaults['appearance_page_bg_size'] );
		$card_shadow_mode = (string) self::get_setting( 'appearance_card_shadow', self::$defaults['appearance_card_shadow'] );

		$is_dark = self::is_dark_color( $bg );
		$surface = $card_bg;
		$surface_alt = self::mix_colors( $card_bg, $bg, 12 );
		$surface_raised = $card_bg;
		$muted = $is_dark ? self::mix_colors( $text, $bg, 38 ) : self::mix_colors( $text, '#ffffff', 56 );
		$border_strong = $is_dark ? self::mix_colors( $border, '#ffffff', 18 ) : self::mix_colors( $border, '#000000', 12 );
		$accent_soft = self::mix_colors( $accent, $surface, $is_dark ? 18 : 82 );
		$shadow_sm = 'none';
		$shadow_md = 'none';

		if ( 'subtle' === $card_shadow_mode ) {
			$shadow_sm = $is_dark ? '0 10px 24px rgba(0, 0, 0, 0.12)' : '0 10px 20px rgba(15, 23, 42, 0.04)';
			$shadow_md = $is_dark ? '0 18px 40px rgba(0, 0, 0, 0.18)' : '0 18px 40px rgba(15, 23, 42, 0.07)';
		} elseif ( 'soft' === $card_shadow_mode ) {
			$shadow_sm = $is_dark ? '0 14px 32px rgba(0, 0, 0, 0.18)' : '0 12px 26px rgba(15, 23, 42, 0.06)';
			$shadow_md = $is_dark ? '0 24px 56px rgba(0, 0, 0, 0.24)' : '0 24px 56px rgba(15, 23, 42, 0.08)';
		}

			$page_bg_image_value = $page_bg_image ? 'url("' . esc_url_raw( $page_bg_image ) . '")' : 'none';
			$page_surface_hex    = self::is_dark_color( $card_bg ) ? $card_bg : self::mix_colors( '#121b29', $card_bg, 12 );
			$page_surface_soft   = self::mix_colors( '#0b1220', $page_surface_hex, 22 );
			$page_text           = '#eef4ff';
			$page_muted          = self::mix_colors( '#eef4ff', '#0b1220', 42 );
			$page_border         = self::mix_colors( '#314155', $border, self::is_dark_color( $border ) ? 24 : 10 );

		$shell_selectors = implode(
			',',
			array(
				'.mha-community-shell',
				'.mha-forum',
				'.mha-forum__single',
				'.mha-forum__create',
				'.mha-forum__profile',
				'.mha-forum__community-view',
				'.mha-forum__feed-shell.mha-forum__surface-shell',
			)
		);

		$page_selectors = implode(
			',',
			array(
				'body.mha-forum-page',
				'body.mha-forum-page--community',
				'body.mha-forum-page--discussion',
			)
		);

		$tokens = $page_selectors . '{'
			. '--mha-community-max-width:' . esc_attr( $width ) . 'px;'
			. '--mha-community-page-bg-image:' . $page_bg_image_value . ';'
			. '--mha-community-page-bg-position:' . esc_attr( $page_bg_position ) . ';'
			. '--mha-community-page-bg-repeat:' . esc_attr( $page_bg_repeat ) . ';'
			. '--mha-community-page-bg-size:' . esc_attr( $page_bg_size ) . ';'
				. '--mha-community-card-bg:' . esc_attr( self::hex_to_rgba( $page_surface_hex, 0.82 ) ) . ';'
				. '--mha-community-card-bg-strong:' . esc_attr( self::hex_to_rgba( $page_surface_hex, 0.9 ) ) . ';'
				. '--mha-community-card-bg-soft:' . esc_attr( self::hex_to_rgba( $page_surface_soft, 0.74 ) ) . ';'
				. '--mha-community-card-border:' . esc_attr( $page_border ) . ';'
			. '--mha-community-card-radius:' . esc_attr( $radius ) . 'px;'
			. '--mha-community-card-shadow:' . esc_attr( $shadow_sm ) . ';'
				. '--mha-community-primary:' . esc_attr( '#F07830' ) . ';'
				. '--mha-community-primary-hover:' . esc_attr( '#d96825' ) . ';'
				. '--mha-community-text:' . esc_attr( $page_text ) . ';'
				. '--mha-community-muted:' . esc_attr( $page_muted ) . ';'
			. '--mha-community-overlay:' . esc_attr( self::hex_to_rgba( '#08111b', 0.12 ) ) . ';'
			. '--mha-community-gap:' . esc_attr( $gap ) . 'px;'
			. '--mha-community-banner-radius:' . esc_attr( $banner_radius ) . 'px;'
			. '--mha-community-sidebar-width:' . esc_attr( $sidebar_width ) . 'px;'
			. '--mha-community-content-width:minmax(0, 1fr);'
			. '}';

		$tokens .= $shell_selectors . '{'
			. '--mha-forum-accent:' . esc_attr( $accent ) . ';'
			. '--mha-forum-bg:' . esc_attr( $bg ) . ';'
			. '--mha-forum-surface:' . esc_attr( $surface ) . ';'
			. '--mha-forum-surface-alt:' . esc_attr( $surface_alt ) . ';'
			. '--mha-forum-surface-raised:' . esc_attr( $surface_raised ) . ';'
			. '--mha-forum-text:' . esc_attr( $text ) . ';'
			. '--mha-forum-muted:' . esc_attr( $muted ) . ';'
			. '--mha-forum-border:' . esc_attr( $border ) . ';'
			. '--mha-forum-border-strong:' . esc_attr( $border_strong ) . ';'
			. '--mha-forum-accent-soft:' . esc_attr( $accent_soft ) . ';'
			. '--mha-forum-focus-ring:' . esc_attr( self::hex_to_rgba( $accent, 0.18 ) ) . ';'
			. '--mha-forum-focus-border:' . esc_attr( self::hex_to_rgba( $accent, 0.52 ) ) . ';'
			. '--mha-forum-shadow-sm:' . esc_attr( $shadow_sm ) . ';'
			. '--mha-forum-shadow-md:' . esc_attr( $shadow_md ) . ';'
			. '--mha-forum-radius:' . esc_attr( $radius ) . 'px;'
			. '--mha-forum-layout-max-width:' . esc_attr( $width ) . 'px;'
			. '}';

		return apply_filters( 'mha_forum_public_theme_css', $tokens );
	}

	/**
	 * Sanitize a hex color.
	 *
	 * @param mixed  $value Raw color.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	protected static function sanitize_color( $value, $fallback ) {
		$color = sanitize_hex_color( (string) $value );
		return $color ? $color : $fallback;
	}

	/**
	 * Sanitize a string from a small whitelist.
	 *
	 * @param mixed    $value Raw value.
	 * @param string[] $choices Allowed values.
	 * @param string   $fallback Fallback.
	 * @return string
	 */
	protected static function sanitize_choice( $value, $choices, $fallback ) {
		$value = sanitize_text_field( (string) $value );
		return in_array( $value, $choices, true ) ? $value : $fallback;
	}

	/**
	 * Determine whether a hex color is dark.
	 *
	 * @param string $hex Color value.
	 * @return bool
	 */
	protected static function is_dark_color( $hex ) {
		$rgb = self::hex_to_rgb( $hex );
		if ( ! $rgb ) {
			return false;
		}

		$luminance = ( ( $rgb['r'] * 299 ) + ( $rgb['g'] * 587 ) + ( $rgb['b'] * 114 ) ) / 1000;
		return $luminance < 140;
	}

	/**
	 * Mix two hex colors.
	 *
	 * @param string $base Base color.
	 * @param string $mix Mix color.
	 * @param int    $percentage Mix percentage.
	 * @return string
	 */
	protected static function mix_colors( $base, $mix, $percentage ) {
		$base_rgb = self::hex_to_rgb( $base );
		$mix_rgb  = self::hex_to_rgb( $mix );
		if ( ! $base_rgb || ! $mix_rgb ) {
			return $base;
		}

		$ratio = min( 100, max( 0, (int) $percentage ) ) / 100;
		$r = (int) round( $base_rgb['r'] + ( ( $mix_rgb['r'] - $base_rgb['r'] ) * $ratio ) );
		$g = (int) round( $base_rgb['g'] + ( ( $mix_rgb['g'] - $base_rgb['g'] ) * $ratio ) );
		$b = (int) round( $base_rgb['b'] + ( ( $mix_rgb['b'] - $base_rgb['b'] ) * $ratio ) );

		return sprintf( '#%02x%02x%02x', $r, $g, $b );
	}

	/**
	 * Convert a hex color to rgba().
	 *
	 * @param string $hex Color value.
	 * @param float  $alpha Alpha channel.
	 * @return string
	 */
	protected static function hex_to_rgba( $hex, $alpha ) {
		$rgb = self::hex_to_rgb( $hex );
		if ( ! $rgb ) {
			return 'rgba(19, 102, 214, ' . (float) $alpha . ')';
		}

		return sprintf( 'rgba(%d, %d, %d, %.2f)', $rgb['r'], $rgb['g'], $rgb['b'], (float) $alpha );
	}

	/**
	 * Convert hex to rgb array.
	 *
	 * @param string $hex Color value.
	 * @return array<string, int>|null
	 */
	protected static function hex_to_rgb( $hex ) {
		$hex = ltrim( (string) sanitize_hex_color( $hex ), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		if ( 6 !== strlen( $hex ) ) {
			return null;
		}

		return array(
			'r' => hexdec( substr( $hex, 0, 2 ) ),
			'g' => hexdec( substr( $hex, 2, 2 ) ),
			'b' => hexdec( substr( $hex, 4, 2 ) ),
		);
	}
}
