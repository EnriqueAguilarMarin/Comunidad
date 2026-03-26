<?php
/**
 * Reporting service and admin helpers.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class Reporting {
	/**
	 * Table suffix.
	 */
	const TABLE_SUFFIX = 'mha_forum_reports';

	/**
	 * Open report status.
	 */
	const STATUS_OPEN = 'open';

	/**
	 * In-review report status.
	 */
	const STATUS_IN_REVIEW = 'in_review';

	/**
	 * Resolved report status.
	 */
	const STATUS_RESOLVED = 'resolved';

	/**
	 * Dismissed report status.
	 */
	const STATUS_DISMISSED = 'dismissed';

	/**
	 * Get allowed statuses.
	 *
	 * @return array<int, string>
	 */
	public static function get_allowed_statuses() {
		return array(
			self::STATUS_OPEN,
			self::STATUS_IN_REVIEW,
			self::STATUS_RESOLVED,
			self::STATUS_DISMISSED,
		);
	}

	/**
	 * Get table name.
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . self::TABLE_SUFFIX;
	}

	/**
	 * Submit a report.
	 *
	 * @param int    $user_id Reporter user id.
	 * @param string $object_type post|comment.
	 * @param int    $object_id Object id.
	 * @param string $reason Short reason.
	 * @param string $details Optional details.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function submit_report( $user_id, $object_type, $object_id, $reason = '', $details = '' ) {
		global $wpdb;

		$object_type = sanitize_key( $object_type );
		$object_id   = absint( $object_id );
		$reason      = sanitize_text_field( $reason );
		$details     = sanitize_textarea_field( $details );

		if ( ! in_array( $object_type, array( 'post', 'comment' ), true ) || $object_id <= 0 ) {
			return new \WP_Error( 'mha_invalid_report_target', __( 'No se pudo reportar este contenido.', 'mha-forum' ) );
		}

		if ( ! Permission_Service::can_report( $user_id, $object_type, $object_id ) ) {
			return new \WP_Error( 'mha_report_forbidden', __( 'No puedes reportar este contenido.', 'mha-forum' ) );
		}

		$existing = self::get_open_report_by_user( $user_id, $object_type, $object_id );
		if ( $existing ) {
			return new \WP_Error( 'mha_report_duplicate', __( 'Ya reportaste este contenido.', 'mha-forum' ) );
		}

		$rate_limit = Anti_Abuse::can_submit_report( $user_id, $object_type, $object_id );
		if ( is_wp_error( $rate_limit ) ) {
			return $rate_limit;
		}

		$inserted = $wpdb->insert(
			self::get_table_name(),
			array(
				'user_id'      => $user_id,
				'object_type'  => $object_type,
				'object_id'    => $object_id,
				'reason'       => $reason ? $reason : __( 'Revisión solicitada', 'mha-forum' ),
				'details'      => $details,
				'status'       => self::STATUS_OPEN,
				'created_at'   => current_time( 'mysql', true ),
				'updated_at'   => current_time( 'mysql', true ),
			),
			array(
				'%d',
				'%s',
				'%d',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
			)
		);

		if ( false === $inserted ) {
			return new \WP_Error( 'mha_report_insert_failed', __( 'No fue posible guardar el reporte.', 'mha-forum' ) );
		}

		$report = self::get_report( (int) $wpdb->insert_id );
		if ( $report ) {
			Anti_Abuse::record_action(
				Anti_Abuse::ACTION_REPORT,
				$user_id,
				array(
					'object_type' => $object_type,
					'object_id'   => $object_id,
				)
			);

			Moderation_Logs::log(
				'report_created',
				$user_id,
				$object_type,
				$object_id,
				Moderation_Logs::get_target_author_id( $object_type, $object_id ),
				array(
					'report_id' => (int) $report['id'],
					'reason'    => (string) $report['reason'],
					'status'    => (string) $report['status'],
				)
			);
		}

		return $report;
	}

	/**
	 * Get one report by id.
	 *
	 * @param int $report_id Report id.
	 * @return array<string, mixed>|null
	 */
	public static function get_report( $report_id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM " . self::get_table_name() . ' WHERE id = %d',
				absint( $report_id )
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Get open report previously submitted by same user for same object.
	 *
	 * @param int    $user_id User id.
	 * @param string $object_type Object type.
	 * @param int    $object_id Object id.
	 * @return array<string, mixed>|null
	 */
	public static function get_open_report_by_user( $user_id, $object_type, $object_id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM " . self::get_table_name() . ' WHERE user_id = %d AND object_type = %s AND object_id = %d AND status = %s LIMIT 1',
				absint( $user_id ),
				sanitize_key( $object_type ),
				absint( $object_id ),
				self::STATUS_OPEN
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Get reports for admin listing.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_reports( $args = array() ) {
		$result = self::query_reports( $args );
		return $result['items'];
	}

	/**
	 * Query reports with filtering and pagination.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array<string, mixed>
	 */
	public static function query_reports( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'      => '',
			'object_type' => '',
			'resolved_by' => 0,
			'community'   => '',
			'search'      => '',
			'page'        => 1,
			'per_page'    => 25,
		);
		$args     = wp_parse_args( $args, $defaults );
		$where    = '1=1';
		$params   = array();
		$page     = max( 1, absint( $args['page'] ) );
		$per_page = max( 1, absint( $args['per_page'] ) );
		$search   = sanitize_text_field( (string) $args['search'] );

		if ( ! empty( $args['status'] ) && in_array( $args['status'], self::get_allowed_statuses(), true ) ) {
			$where    .= ' AND status = %s';
			$params[] = $args['status'];
		}

		if ( ! empty( $args['object_type'] ) && in_array( $args['object_type'], array( 'post', 'comment' ), true ) ) {
			$where    .= ' AND object_type = %s';
			$params[] = $args['object_type'];
		}

		if ( ! empty( $args['resolved_by'] ) ) {
			$where    .= ' AND resolved_by = %d';
			$params[] = absint( $args['resolved_by'] );
		}

		$query = $wpdb->prepare(
			"SELECT * FROM " . self::get_table_name() . " WHERE {$where} ORDER BY CASE WHEN status = 'open' THEN 0 ELSE 1 END, created_at DESC",
			$params
		);

		$rows = $wpdb->get_results( $query, ARRAY_A );
		$rows = is_array( $rows ) ? $rows : array();

		if ( ! empty( $args['community'] ) ) {
			$community = sanitize_text_field( (string) $args['community'] );
			$rows      = array_values(
				array_filter(
					$rows,
					static function ( $row ) use ( $community ) {
						$target = self::get_target_context( $row );
						return ! empty( $target['community'] ) && $target['community'] === $community;
					}
				)
			);
		}

		if ( '' !== $search ) {
			$search = function_exists( 'mb_strtolower' ) ? mb_strtolower( $search ) : strtolower( $search );
			$rows   = array_values(
				array_filter(
					$rows,
					static function ( $row ) use ( $search ) {
						$target = self::get_target_context( $row );
						$haystack = array(
							(string) ( $row['reason'] ?? '' ),
							(string) ( $row['details'] ?? '' ),
							(string) ( $target['label'] ?? '' ),
							(string) ( $target['snippet'] ?? '' ),
							(string) ( $target['author_label'] ?? '' ),
							(string) ( $target['community'] ?? '' ),
						);
						$haystack = function_exists( 'mb_strtolower' )
							? mb_strtolower( implode( ' ', $haystack ) )
							: strtolower( implode( ' ', $haystack ) );

						return false !== strpos( $haystack, $search );
					}
				)
			);
		}

		$total       = count( $rows );
		$total_pages = max( 1, (int) ceil( $total / $per_page ) );
		$page        = min( $page, $total_pages );
		$offset      = ( $page - 1 ) * $per_page;

		return array(
			'items'       => array_slice( $rows, $offset, $per_page ),
			'total'       => $total,
			'total_pages' => $total_pages,
			'page'        => $page,
			'per_page'    => $per_page,
		);
	}

	/**
	 * Count reports grouped by object type.
	 *
	 * @return array<string, int>
	 */
	public static function get_type_counts() {
		global $wpdb;

		$counts = array(
			'post'    => 0,
			'comment' => 0,
		);

		$rows = $wpdb->get_results(
			"SELECT object_type, COUNT(*) AS total FROM " . self::get_table_name() . ' GROUP BY object_type',
			ARRAY_A
		);

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( isset( $counts[ $row['object_type'] ] ) ) {
					$counts[ $row['object_type'] ] = (int) $row['total'];
				}
			}
		}

		return $counts;
	}

	/**
	 * Get moderators who already resolved reports.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_resolvers() {
		global $wpdb;

		$rows = $wpdb->get_results(
			"SELECT DISTINCT resolved_by FROM " . self::get_table_name() . ' WHERE resolved_by IS NOT NULL AND resolved_by > 0 ORDER BY resolved_by ASC',
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$resolvers = array();
		foreach ( $rows as $row ) {
			$user_id = absint( $row['resolved_by'] ?? 0 );
			if ( $user_id <= 0 ) {
				continue;
			}

			$user = get_userdata( $user_id );
			if ( ! $user ) {
				continue;
			}

			$resolvers[] = array(
				'id'           => $user_id,
				'display_name' => $user->display_name,
			);
		}

		return $resolvers;
	}

	/**
	 * Get communities referenced by current reports.
	 *
	 * @return array<int, string>
	 */
	public static function get_report_communities() {
		global $wpdb;

		$rows = $wpdb->get_results(
			"SELECT object_type, object_id FROM " . self::get_table_name() . ' ORDER BY created_at DESC',
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$communities = array();
		foreach ( $rows as $row ) {
			$target = self::get_target_context( $row );
			if ( ! empty( $target['community'] ) ) {
				$communities[] = $target['community'];
			}
		}

		$communities = array_values( array_unique( $communities ) );
		sort( $communities, SORT_NATURAL | SORT_FLAG_CASE );

		return $communities;
	}

	/**
	 * Count reports grouped by status.
	 *
	 * @return array<string, int>
	 */
	public static function get_report_counts() {
		global $wpdb;

		$counts = array(
			self::STATUS_OPEN      => 0,
			self::STATUS_IN_REVIEW => 0,
			self::STATUS_RESOLVED  => 0,
			self::STATUS_DISMISSED => 0,
		);

		$rows = $wpdb->get_results(
			"SELECT status, COUNT(*) AS total FROM " . self::get_table_name() . ' GROUP BY status',
			ARRAY_A
		);

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( isset( $counts[ $row['status'] ] ) ) {
					$counts[ $row['status'] ] = (int) $row['total'];
				}
			}
		}

		return $counts;
	}

	/**
	 * Resolve or dismiss a report.
	 *
	 * @param int    $report_id Report id.
	 * @param string $status New status.
	 * @param int    $user_id Staff user id.
	 * @param string $note Optional note.
	 * @return bool
	 */
	public static function update_report_status( $report_id, $status, $user_id, $note = '' ) {
		global $wpdb;

		if ( ! in_array( $status, array( self::STATUS_IN_REVIEW, self::STATUS_RESOLVED, self::STATUS_DISMISSED ), true ) ) {
			return false;
		}

		$report = self::get_report( $report_id );
		if ( ! $report ) {
			return false;
		}

		$updated = false !== $wpdb->update(
			self::get_table_name(),
			array(
				'status'          => $status,
				'resolution_note' => sanitize_text_field( $note ),
				'resolved_by'     => absint( $user_id ),
				'resolved_at'     => current_time( 'mysql', true ),
				'updated_at'      => current_time( 'mysql', true ),
			),
			array(
				'id' => absint( $report_id ),
			),
			array(
				'%s',
				'%s',
				'%d',
				'%s',
				'%s',
			),
			array( '%d' )
		);

		if ( $updated ) {
			$action = 'report_in_review';
			if ( self::STATUS_RESOLVED === $status ) {
				$action = 'report_resolved';
			} elseif ( self::STATUS_DISMISSED === $status ) {
				$action = 'report_dismissed';
			}

			Moderation_Logs::log(
				$action,
				$user_id,
				(string) $report['object_type'],
				(int) $report['object_id'],
				Moderation_Logs::get_target_author_id( (string) $report['object_type'], (int) $report['object_id'] ),
				array(
					'report_id' => (int) $report['id'],
					'reason'    => (string) $report['reason'],
					'status'    => $status,
					'note'      => $note,
				)
			);
		}

		return $updated;
	}

	/**
	 * Bulk update report statuses.
	 *
	 * @param array<int, int> $report_ids Report IDs.
	 * @param string          $status Target status.
	 * @param int             $user_id Staff user ID.
	 * @param string          $note Internal note.
	 * @return int
	 */
	public static function bulk_update_report_status( $report_ids, $status, $user_id, $note = '' ) {
		$updated = 0;

		foreach ( array_unique( array_map( 'absint', (array) $report_ids ) ) as $report_id ) {
			if ( $report_id > 0 && self::update_report_status( $report_id, $status, $user_id, $note ) ) {
				$updated++;
			}
		}

		return $updated;
	}

	/**
	 * Get report target label/link data for admin.
	 *
	 * @param array<string, mixed> $report Report row.
	 * @return array<string, string>
	 */
	public static function get_target_context( $report ) {
		$context = array(
			'label'         => __( 'Contenido no disponible', 'mha-forum' ),
			'url'           => '',
			'type_label'    => 'post' === ( $report['object_type'] ?? '' ) ? __( 'Discusión', 'mha-forum' ) : __( 'Comentario', 'mha-forum' ),
			'snippet'       => '',
			'author_label'  => __( 'Autor desconocido', 'mha-forum' ),
			'community'     => '',
		);

		if ( 'post' === $report['object_type'] ) {
			$post = get_post( (int) $report['object_id'] );
			if ( $post instanceof \WP_Post ) {
				$context['label'] = $post->post_title ? $post->post_title : __( 'Discusión sin título', 'mha-forum' );
				$context['url']   = get_permalink( $post );
				$context['snippet'] = wp_trim_words( wp_strip_all_tags( (string) $post->post_content ), 18 );

				$author = get_userdata( (int) $post->post_author );
				if ( $author ) {
					$context['author_label'] = $author->display_name;
				}

				$communities = wp_get_post_terms( $post->ID, 'mha_community' );
				if ( ! is_wp_error( $communities ) && ! empty( $communities[0] ) ) {
					$context['community'] = $communities[0]->name;
				}
			}
		} elseif ( 'comment' === $report['object_type'] ) {
			$comment = get_comment( (int) $report['object_id'] );
			if ( $comment instanceof \WP_Comment ) {
				$context['label'] = wp_trim_words( wp_strip_all_tags( $comment->comment_content ), 12 );
				$context['url']   = get_comment_link( $comment );
				$context['snippet'] = wp_trim_words( wp_strip_all_tags( $comment->comment_content ), 18 );

				$author = $comment->user_id ? get_userdata( (int) $comment->user_id ) : null;
				if ( $author ) {
					$context['author_label'] = $author->display_name;
				} elseif ( ! empty( $comment->comment_author ) ) {
					$context['author_label'] = sanitize_text_field( $comment->comment_author );
				}

				$post = get_post( (int) $comment->comment_post_ID );
				if ( $post instanceof \WP_Post ) {
					$communities = wp_get_post_terms( $post->ID, 'mha_community' );
					if ( ! is_wp_error( $communities ) && ! empty( $communities[0] ) ) {
						$context['community'] = $communities[0]->name;
					}
				}
			}
		}

		return $context;
	}
}
