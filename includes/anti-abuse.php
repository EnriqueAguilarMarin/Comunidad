<?php
/**
 * Central anti-abuse limits.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Anti_Abuse {
	/**
	 * Action keys.
	 */
	const ACTION_REPORT = 'report';
	const ACTION_DISCUSSION = 'discussion';
	const ACTION_COMMENT = 'comment';
	const ACTION_VOTE = 'vote';

	/**
	 * Check whether the user can submit a report right now.
	 *
	 * @param int    $user_id User ID.
	 * @param string $object_type Target type.
	 * @param int    $object_id Target ID.
	 * @return true|\WP_Error
	 */
	public static function can_submit_report( $user_id, $object_type, $object_id ) {
		if ( self::is_exempt( $user_id ) ) {
			return true;
		}

		$policy = self::get_policy( self::ACTION_REPORT, $user_id );

		if ( self::was_recent_action( self::ACTION_REPORT, $user_id, 'global', $policy['cooldown'] ) ) {
			return new \WP_Error( 'mha_report_cooldown', __( 'Espera unos segundos antes de enviar otro reporte.', 'mha-forum' ) );
		}

		if ( self::is_rate_limited( self::ACTION_REPORT, $user_id, 'global', $policy['per_hour'], HOUR_IN_SECONDS ) ) {
			return new \WP_Error( 'mha_report_hour_limit', __( 'Alcanzaste el límite temporal de reportes. Inténtalo más tarde.', 'mha-forum' ) );
		}

		if ( self::is_rate_limited( self::ACTION_REPORT, $user_id, 'global', $policy['per_day'], DAY_IN_SECONDS ) ) {
			return new \WP_Error( 'mha_report_day_limit', __( 'Ya enviaste demasiados reportes hoy. Inténtalo más tarde.', 'mha-forum' ) );
		}

		return true;
	}

	/**
	 * Check whether the user can create a discussion now.
	 *
	 * @param int $user_id User ID.
	 * @return true|\WP_Error
	 */
	public static function can_create_discussion_now( $user_id ) {
		if ( self::is_exempt( $user_id ) ) {
			return true;
		}

		$policy = self::get_policy( self::ACTION_DISCUSSION, $user_id );

		if ( self::was_recent_action( self::ACTION_DISCUSSION, $user_id, 'global', $policy['cooldown'] ) ) {
			return new \WP_Error( 'mha_discussion_cooldown', __( 'Espera un poco antes de publicar otra discusión.', 'mha-forum' ) );
		}

		if ( self::is_rate_limited( self::ACTION_DISCUSSION, $user_id, 'global', $policy['per_hour'], HOUR_IN_SECONDS ) ) {
			return new \WP_Error( 'mha_discussion_hour_limit', __( 'Ya publicaste varias discusiones en poco tiempo. Inténtalo más tarde.', 'mha-forum' ) );
		}

		return true;
	}

	/**
	 * Check whether the user can comment right now.
	 *
	 * @param int $user_id User ID.
	 * @param int $post_id Discussion ID.
	 * @return true|\WP_Error
	 */
	public static function can_comment_now( $user_id, $post_id ) {
		if ( self::is_exempt( $user_id ) ) {
			return true;
		}

		$policy = self::get_policy( self::ACTION_COMMENT, $user_id );

		if ( self::was_recent_action( self::ACTION_COMMENT, $user_id, 'global', $policy['cooldown'] ) ) {
			return new \WP_Error( 'mha_comment_cooldown', __( 'Espera unos segundos antes de comentar de nuevo.', 'mha-forum' ) );
		}

		if ( self::is_rate_limited( self::ACTION_COMMENT, $user_id, 'global', $policy['per_hour'], HOUR_IN_SECONDS ) ) {
			return new \WP_Error( 'mha_comment_hour_limit', __( 'Ya comentaste demasiado en poco tiempo. Inténtalo más tarde.', 'mha-forum' ) );
		}

		if ( self::is_rate_limited( self::ACTION_COMMENT, $user_id, 'post_' . absint( $post_id ), $policy['per_thread_window'], 5 * MINUTE_IN_SECONDS ) ) {
			return new \WP_Error( 'mha_comment_thread_limit', __( 'Estás respondiendo demasiado rápido en este hilo. Espera un poco.', 'mha-forum' ) );
		}

		return true;
	}

	/**
	 * Check whether the user can vote right now.
	 *
	 * @param int    $user_id User ID.
	 * @param string $object_type Target type.
	 * @param int    $object_id Target ID.
	 * @return true|\WP_Error
	 */
	public static function can_vote_now( $user_id, $object_type = '', $object_id = 0 ) {
		if ( self::is_exempt( $user_id ) ) {
			return true;
		}

		$policy = self::get_policy( self::ACTION_VOTE, $user_id );

		if ( self::was_recent_action( self::ACTION_VOTE, $user_id, 'global', $policy['cooldown'] ) ) {
			return new \WP_Error( 'mha_vote_cooldown', __( 'Estás votando demasiado rápido. Espera un momento.', 'mha-forum' ) );
		}

		if ( self::is_rate_limited( self::ACTION_VOTE, $user_id, 'global', $policy['per_hour'], HOUR_IN_SECONDS ) ) {
			return new \WP_Error( 'mha_vote_hour_limit', __( 'Ya votaste demasiado en poco tiempo. Inténtalo más tarde.', 'mha-forum' ) );
		}

		return true;
	}

	/**
	 * Record an action for future rate-limit checks.
	 *
	 * @param string               $action Action key.
	 * @param int                  $user_id User ID.
	 * @param array<string, mixed> $context Optional context.
	 * @return void
	 */
	public static function record_action( $action, $user_id, $context = array() ) {
		if ( $user_id <= 0 || self::is_exempt( $user_id ) ) {
			return;
		}

		self::push_timestamp( $action, $user_id, 'global', DAY_IN_SECONDS );

		if ( self::ACTION_COMMENT === $action && ! empty( $context['post_id'] ) ) {
			self::push_timestamp( $action, $user_id, 'post_' . absint( $context['post_id'] ), 5 * MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Check whether a bucket is rate-limited.
	 *
	 * @param string $action Action key.
	 * @param int    $user_id User ID.
	 * @param string $scope Scope.
	 * @param int    $limit Allowed actions.
	 * @param int    $window Window in seconds.
	 * @return bool
	 */
	public static function is_rate_limited( $action, $user_id, $scope, $limit, $window ) {
		if ( $limit <= 0 ) {
			return false;
		}

		return count( self::get_recent_timestamps( $action, $user_id, $scope, $window ) ) >= $limit;
	}

	/**
	 * Get action policy by trust level.
	 *
	 * @param string $action Action key.
	 * @param int    $user_id User ID.
	 * @return array<string, int>
	 */
	protected static function get_policy( $action, $user_id ) {
		$trust = Permission_Service::get_trust_level( $user_id );
		$base  = self::get_base_policy( $action );

		$cooldown_multipliers = array(
			Permission_Service::TRUST_NEW      => array(
				self::ACTION_REPORT     => 2.0,
				self::ACTION_DISCUSSION => 3.0,
				self::ACTION_COMMENT    => 2.0,
				self::ACTION_VOTE       => 2.0,
			),
			Permission_Service::TRUST_VERIFIED => array(
				self::ACTION_REPORT     => 1.0,
				self::ACTION_DISCUSSION => 1.0,
				self::ACTION_COMMENT    => 1.0,
				self::ACTION_VOTE       => 1.0,
			),
			Permission_Service::TRUST_TRUSTED  => array(
				self::ACTION_REPORT     => 0.5,
				self::ACTION_DISCUSSION => 0.4,
				self::ACTION_COMMENT    => 0.53,
				self::ACTION_VOTE       => 1.0,
			),
		);
		$per_hour_multipliers = array(
			Permission_Service::TRUST_NEW      => array(
				self::ACTION_REPORT     => 0.5,
				self::ACTION_DISCUSSION => 0.4,
				self::ACTION_COMMENT    => 0.5,
				self::ACTION_VOTE       => 0.5,
			),
			Permission_Service::TRUST_VERIFIED => array(
				self::ACTION_REPORT     => 1.0,
				self::ACTION_DISCUSSION => 1.0,
				self::ACTION_COMMENT    => 1.0,
				self::ACTION_VOTE       => 1.0,
			),
			Permission_Service::TRUST_TRUSTED  => array(
				self::ACTION_REPORT     => 1.67,
				self::ACTION_DISCUSSION => 1.6,
				self::ACTION_COMMENT    => 1.5,
				self::ACTION_VOTE       => 1.5,
			),
		);

		$cooldown_multiplier = $cooldown_multipliers[ $trust ][ $action ] ?? 1.0;
		$per_hour_multiplier = $per_hour_multipliers[ $trust ][ $action ] ?? 1.0;

		$policy = array(
			'cooldown' => max( 0, (int) round( $base['cooldown'] * $cooldown_multiplier ) ),
			'per_hour' => max( 1, (int) round( $base['per_hour'] * $per_hour_multiplier ) ),
		);

		if ( self::ACTION_REPORT === $action ) {
			$policy['per_day'] = max(
				1,
				(int) round(
					$base['per_day']
					* ( $per_hour_multiplier > 0 ? $per_hour_multiplier : 1 )
				)
			);
		}

		if ( self::ACTION_COMMENT === $action ) {
			$thread_limits = array(
				Permission_Service::TRUST_NEW      => 5,
				Permission_Service::TRUST_VERIFIED => 8,
				Permission_Service::TRUST_TRUSTED  => 12,
			);
			$policy['per_thread_window'] = $thread_limits[ $trust ] ?? 5;
		}

		return $policy;
	}

	/**
	 * Get base policy from settings.
	 *
	 * @param string $action Action key.
	 * @return array<string, int>
	 */
	protected static function get_base_policy( $action ) {
		$defaults = array(
			self::ACTION_REPORT => array(
				'cooldown' => 10,
				'per_hour' => 12,
				'per_day'  => 40,
			),
			self::ACTION_DISCUSSION => array(
				'cooldown' => 5 * MINUTE_IN_SECONDS,
				'per_hour' => 5,
			),
			self::ACTION_COMMENT => array(
				'cooldown' => 15,
				'per_hour' => 40,
			),
			self::ACTION_VOTE => array(
				'cooldown' => 1,
				'per_hour' => 240,
			),
		);

		$settings_map = array(
			self::ACTION_REPORT => array(
				'cooldown' => 'report_cooldown',
				'per_hour' => 'report_per_hour',
			),
			self::ACTION_DISCUSSION => array(
				'cooldown' => 'discussion_cooldown',
				'per_hour' => 'discussion_per_hour',
			),
			self::ACTION_COMMENT => array(
				'cooldown' => 'comment_cooldown',
				'per_hour' => 'comment_per_hour',
			),
			self::ACTION_VOTE => array(
				'cooldown' => 'vote_cooldown',
				'per_hour' => 'vote_per_hour',
			),
		);

		$base = $defaults[ $action ] ?? array();
		if ( empty( $base ) || empty( $settings_map[ $action ] ) ) {
			return $base;
		}

		foreach ( $settings_map[ $action ] as $policy_key => $setting_key ) {
			$base[ $policy_key ] = max( 0, (int) Settings::get_setting( $setting_key, $base[ $policy_key ] ) );
		}

		return $base;
	}

	/**
	 * Check whether the user is exempt from anti-abuse limits.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	protected static function is_exempt( $user_id ) {
		return $user_id > 0 && Permission_Service::is_staff( $user_id );
	}

	/**
	 * Whether the user acted in the last N seconds.
	 *
	 * @param string $action Action key.
	 * @param int    $user_id User ID.
	 * @param string $scope Scope.
	 * @param int    $seconds Cooldown seconds.
	 * @return bool
	 */
	protected static function was_recent_action( $action, $user_id, $scope, $seconds ) {
		if ( $seconds <= 0 ) {
			return false;
		}

		$timestamps = self::get_recent_timestamps( $action, $user_id, $scope, max( $seconds, 1 ) );
		if ( empty( $timestamps ) ) {
			return false;
		}

		$last = max( $timestamps );
		return ( time() - $last ) < $seconds;
	}

	/**
	 * Store a timestamp in a bucket.
	 *
	 * @param string $action Action key.
	 * @param int    $user_id User ID.
	 * @param string $scope Scope.
	 * @param int    $ttl TTL in seconds.
	 * @return void
	 */
	protected static function push_timestamp( $action, $user_id, $scope, $ttl ) {
		$key        = self::build_bucket_key( $action, $user_id, $scope );
		$timestamps = get_transient( $key );
		$timestamps = is_array( $timestamps ) ? array_map( 'intval', $timestamps ) : array();
		$timestamps[] = time();

		set_transient( $key, $timestamps, max( MINUTE_IN_SECONDS, (int) $ttl ) );
	}

	/**
	 * Get recent timestamps from a bucket.
	 *
	 * @param string $action Action key.
	 * @param int    $user_id User ID.
	 * @param string $scope Scope.
	 * @param int    $window Window in seconds.
	 * @return array<int, int>
	 */
	protected static function get_recent_timestamps( $action, $user_id, $scope, $window ) {
		$key        = self::build_bucket_key( $action, $user_id, $scope );
		$timestamps = get_transient( $key );
		$timestamps = is_array( $timestamps ) ? array_map( 'intval', $timestamps ) : array();
		$cutoff     = time() - max( 1, (int) $window );

		$timestamps = array_values(
			array_filter(
				$timestamps,
				static function ( $timestamp ) use ( $cutoff ) {
					return $timestamp >= $cutoff;
				}
			)
		);

		set_transient( $key, $timestamps, max( MINUTE_IN_SECONDS, (int) $window ) );

		return $timestamps;
	}

	/**
	 * Build a transient-safe bucket key.
	 *
	 * @param string $action Action key.
	 * @param int    $user_id User ID.
	 * @param string $scope Scope.
	 * @return string
	 */
	protected static function build_bucket_key( $action, $user_id, $scope ) {
		return 'mha_abuse_' . sanitize_key( $action ) . '_' . absint( $user_id ) . '_' . md5( (string) $scope );
	}
}
