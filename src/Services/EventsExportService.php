<?php
/**
 * EventsExportService — the raw event rows behind the CSV export and the export ability.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Services
 */

namespace Utmatra\Services;

use Utmatra\DB\Schema;
use Utmatra\Services\Support\DateRange;
use Utmatra\Services\Support\EventRow;
use Utmatra\Services\Support\OrderKeyStripper;
use Utmatra\Tracking\Tracker;
use Utmatra\Tracking\TrafficSource;

defined( 'ABSPATH' ) || exit;

/**
 * EventsExportService
 *
 * Holds the export query used by GET utmatra/v1/export and the
 * utmatra/export-events ability, reached through EventsService::export()
 * and EventsService::export_sample(). Rows never include `ip_hash` or
 * `user_agent`, and destinations and referrers lose their WooCommerce
 * order key.
 *
 * @since 1.1.0
 */
class EventsExportService {

	/**
	 * Raw event rows for the CSV export, newest first, capped at `$limit`.
	 *
	 * @see EventsService::export()
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, mixed> $args  Keys: period, campaign, since, until, include_visits.
	 * @param int                  $limit Maximum number of rows.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function export( array $args, int $limit ): array {
		return self::rows( self::where( $args ), $limit );
	}

	/**
	 * A capped export sample with the totals an agent needs to judge it.
	 *
	 * @see EventsService::export_sample()
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, mixed> $args  Same keys as export().
	 * @param int                  $limit Maximum number of rows.
	 *
	 * @return array{rows: array<int, array<string, mixed>>, returned: int, total_rows: int, truncated: bool}
	 */
	public static function sample( array $args, int $limit ): array {
		global $wpdb;
		$where    = self::where( $args );
		$rows     = self::rows( $where, $limit );
		$returned = count( $rows );
		$total    = $returned;

		if ( $returned >= $limit ) {
			$table = esc_sql( Schema::table() );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- real-time analytics table; $table/$where are built through esc_sql()/$wpdb->prepare()
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE {$where}" );
		}

		return array(
			'rows'       => $rows,
			'returned'   => $returned,
			'total_rows' => $total,
			'truncated'  => $total > $returned,
		);
	}

	/**
	 * Run the export query for a WHERE clause, spread the custom parameters
	 * and strip the WooCommerce order key from destinations and referrers.
	 * A custom parameter value holding an order key is exported empty, as
	 * event reads leave it out (see EventsService::format_event()).
	 *
	 * @since 1.1.0
	 *
	 * @param string $where Prepared SQL WHERE clause (without the WHERE keyword).
	 * @param int    $limit Maximum number of rows.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function rows( string $where, int $limit ): array {
		global $wpdb;
		$table        = esc_sql( Schema::table() );
		$channel_case = TrafficSource::sql_channel_expression();
		$limit        = max( 1, $limit );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
		$rows = $wpdb->get_results(
			"SELECT clicked_at, link_id, {$channel_case} AS channel, utm_source, utm_medium, utm_campaign, utm_id, utm_term, utm_content,
			        gclid, fbclid, msclkid, ttclid, li_fat_id, twclid, destination, referrer, is_conversion, order_total, visitor_id, custom
			 FROM {$table}
			 WHERE {$where}
			 ORDER BY clicked_at DESC
			 LIMIT {$limit}",
			ARRAY_A
		);
		// phpcs:enable

		// Spread the `custom` JSON object into one plain key per configured
		// custom parameter name (empty string when the row carries no value),
		// so the client-side CSV gains a column per custom parameter. Plain
		// names are safe as keys: every events-table column name is reserved.
		// A list value is written as its JSON, as event reads return it, and
		// a value whose text holds an order key is left blank.
		$custom_params = Tracker::custom_params();
		foreach ( (array) $rows as $index => $row ) {
			if ( isset( $row['destination'] ) ) {
				$rows[ $index ]['destination'] = EventRow::public_destination( $row );
			}
			if ( isset( $row['referrer'] ) ) {
				$rows[ $index ]['referrer'] = OrderKeyStripper::strip( (string) $row['referrer'] );
			}

			$decoded = json_decode( (string) ( $row['custom'] ?? '' ), true );
			unset( $rows[ $index ]['custom'] );
			foreach ( $custom_params as $name ) {
				$value                   = $decoded[ $name ] ?? '';
				$value                   = is_array( $value ) ? (string) wp_json_encode( $value ) : (string) $value;
				$rows[ $index ][ $name ] = OrderKeyStripper::contains_order_key( $value ) ? '' : $value;
			}
		}

		return array_values( (array) $rows );
	}

	/**
	 * The export WHERE clause: the date range, minus untagged landing visits
	 * unless `include_visits` is set.
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, mixed> $args Keys: period, campaign, since, until, include_visits.
	 *
	 * @return string Prepared SQL WHERE clause (without the WHERE keyword).
	 */
	private static function where( array $args ): string {
		$where = DateRange::where_from_args( $args );
		if ( empty( $args['include_visits'] ) ) {
			$where .= " AND link_id != 'visit'";
		}
		return $where;
	}
}
