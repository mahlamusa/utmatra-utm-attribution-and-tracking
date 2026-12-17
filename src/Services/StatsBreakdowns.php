<?php
/**
 * StatsBreakdowns — the ranked GROUP BY breakdowns of the stats payload.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Services
 */

namespace Utmatra\Services;

use Utmatra\Services\Support\OrderKeyStripper;
use Utmatra\Tracking\TrafficSource;

defined( 'ABSPATH' ) || exit;

/**
 * StatsBreakdowns
 *
 * One query per breakdown (source, campaign, medium, device, channel,
 * landing page, platform, referrer, revenue by campaign), moved from
 * RestController::get_stats() with the SQL unchanged. Landing pages lose
 * WooCommerce order keys (see by_landing()). Used by StatsService.
 *
 * @since 1.1.0
 */
class StatsBreakdowns {

	/**
	 * Top landing pages, without WooCommerce order keys.
	 *
	 * Passive incoming visits only (redirect-link rows store the outbound
	 * destination, not a landing page). The query string is stripped so UTM
	 * variants of one URL group into a single row. A label can still hold an
	 * order key in a fragment or path segment; when one of the top labels
	 * does, every label is fetched, stripped (see OrderKeyStripper::strip())
	 * and labels made equal by it are merged before ranking, so the extra
	 * work is only done when a key is shown.
	 *
	 * @since 1.1.0
	 *
	 * @param string $table       Escaped events table name.
	 * @param string $click_where Prepared period WHERE clause limited to clicks.
	 * @param int    $limit       Number of landing pages returned.
	 *
	 * @return array<int, array{label: string, count: string}>
	 */
	private static function by_landing( string $table, string $click_where, int $limit ): array {
		global $wpdb;

		$sql = "SELECT SUBSTRING_INDEX( destination, '?', 1 ) AS label, COUNT(*) AS count
			 FROM {$table}
			 WHERE {$click_where} AND link_id = 'incoming' AND destination != ''
			 GROUP BY SUBSTRING_INDEX( destination, '?', 1 )
			 ORDER BY count DESC";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $table/$click_where are built through esc_sql()/$wpdb->prepare(), $limit is an int
		$rows = (array) $wpdb->get_results( $sql . ' LIMIT ' . $limit, ARRAY_A );

		if ( ! self::has_order_key( $rows ) ) {
			return $rows;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- same query as above, without the limit
		return self::merged( (array) $wpdb->get_results( $sql, ARRAY_A ), 'count', $limit );
	}

	/**
	 * The top labels of one column, without WooCommerce order keys.
	 *
	 * Runs `SELECT {$column} AS label, {$aggregates}` grouped by the column,
	 * highest `$rank` first, as the plain LIMIT query, and returns its rows
	 * unchanged unless a label in the period holds an order key (a UTM value
	 * copied from an order link, say). Then every label is fetched, stripped
	 * (see OrderKeyStripper::strip_values()) and labels made equal by it are
	 * merged before ranking, so a keyed label below the cut that merges into
	 * another is ranked by its merged numbers. Labels left empty are dropped.
	 * A probe for `wc_` or `%` in the column (every order key prefix starts
	 * with `wc_`, and an encoded one holds `%`) is only run when the LIMIT
	 * query returned a full page without a key, so data without keys gets
	 * the same rows as before for one extra cheap query at most.
	 *
	 * @since 1.1.0
	 *
	 * @param string $table      Escaped events table name.
	 * @param string $column     Column to group by, a trusted column name.
	 * @param string $aggregates Trusted SELECT expressions after the label, such as `COUNT(*) AS count`.
	 * @param string $where      Prepared WHERE clause.
	 * @param string $rank       Alias of the aggregate to rank by, highest first.
	 * @param int    $limit      Number of labels returned.
	 *
	 * @return array<int, array<string, string>> Rows keyed `label` plus the aggregate aliases.
	 */
	public static function top_labels( string $table, string $column, string $aggregates, string $where, string $rank, int $limit ): array {
		global $wpdb;

		$sql = "SELECT {$column} AS label, {$aggregates}
			 FROM {$table}
			 WHERE {$where} AND {$column} != ''
			 GROUP BY {$column}
			 ORDER BY {$rank} DESC";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $table/$where are built through esc_sql()/$wpdb->prepare(), $column/$aggregates/$rank are trusted literals, $limit is an int
		$rows = (array) $wpdb->get_results( $sql . ' LIMIT ' . $limit, ARRAY_A );

		if ( ! self::has_order_key( $rows ) ) {
			if ( count( $rows ) < $limit ) {
				return $rows;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- same trusted parts as above
			$probe = $wpdb->get_var( "SELECT 1 FROM {$table} WHERE {$where} AND ( LOCATE( 'wc_', LOWER( {$column} ) ) > 0 OR LOCATE( '%', {$column} ) > 0 ) LIMIT 1" );
			if ( '1' !== (string) $probe ) {
				return $rows;
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- same query as above, without the limit
		$all = (array) $wpdb->get_results( $sql, ARRAY_A );

		return self::has_order_key( $all ) ? self::merged( $all, $rank, $limit ) : $rows;
	}

	/**
	 * Whether any row's label holds a WooCommerce order key.
	 *
	 * @since 1.1.0
	 *
	 * @param array<int, array<string, string>> $rows Rows keyed `label`.
	 *
	 * @return bool
	 */
	private static function has_order_key( array $rows ): bool {
		foreach ( $rows as $row ) {
			if ( OrderKeyStripper::contains_order_key( (string) $row['label'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Rows with their labels stripped of order keys, merged and ranked.
	 *
	 * Labels equal after stripping (ignoring ASCII case, as the database
	 * groups them) are merged: the first one's text is kept and the other
	 * fields are added up. Labels left empty are dropped. A stable sort keeps
	 * the query's order for equal values.
	 *
	 * @since 1.1.0
	 *
	 * @param array<int, array<string, string>> $rows  Every row of the query, keyed `label` plus numeric fields.
	 * @param string                            $rank  Field to rank by, highest first.
	 * @param int                               $limit Number of rows returned.
	 *
	 * @return array<int, array<string, string>>
	 */
	private static function merged( array $rows, string $rank, int $limit ): array {
		$merged = array();
		foreach ( $rows as $row ) {
			$label = (string) OrderKeyStripper::strip_values( array( (string) $row['label'] ) )[0];
			if ( '' === $label ) {
				continue;
			}
			$id = strtolower( $label );
			if ( ! isset( $merged[ $id ] ) ) {
				$row['label']  = $label;
				$merged[ $id ] = $row;
				continue;
			}
			foreach ( $row as $field => $value ) {
				if ( 'label' !== $field ) {
					$merged[ $id ][ $field ] = (string) ( (float) $merged[ $id ][ $field ] + (float) $value );
				}
			}
		}
		usort(
			$merged,
			static function ( $a, $b ) use ( $rank ) {
				return (float) $b[ $rank ] <=> (float) $a[ $rank ];
			}
		);

		return array_slice( $merged, 0, $limit );
	}

	/**
	 * Run every breakdown for a period.
	 *
	 * @since 1.1.0
	 *
	 * @param string $table       Escaped events table name.
	 * @param string $where       Prepared period WHERE clause.
	 * @param string $click_where Prepared period WHERE clause limited to clicks.
	 *
	 * @return array<string, array> Keyed `by_source`, `by_campaign`, `by_medium`, `by_device`,
	 *                              `by_channel`, `by_landing`, `by_platform`, `by_referrer`
	 *                              and `revenue_by_campaign`, in that order.
	 */
	public static function get( string $table, string $where, string $click_where ): array {
		global $wpdb;

		$by_source = self::top_labels( $table, 'utm_source', 'COUNT(*) AS count', $click_where, 'count', 10 );

		$by_campaign = self::top_labels( $table, 'utm_campaign', 'COUNT(*) AS count', $click_where, 'count', 10 );

		$by_medium = self::top_labels( $table, 'utm_medium', 'COUNT(*) AS count', $click_where, 'count', 10 );

		// By device type — computed once at insert time (Tracker::device_type),
		// so this is a plain GROUP BY like every other breakdown.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
		$by_device = $wpdb->get_results(
			"SELECT device AS label, COUNT(*) AS count
			 FROM {$table}
			 WHERE {$click_where} AND device != ''
			 GROUP BY device
			 ORDER BY count DESC",
			ARRAY_A
		);
		// phpcs:enable

		// By channel — the stored write-time channel, with rows written before
		// the column existed mapped through the legacy rule set. This is the
		// one breakdown that includes untagged landing visits, so it uses the
		// plain period WHERE rather than $click_where.
		$channel_case = TrafficSource::sql_channel_expression();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- CASE expression built only from class constants passed through esc_sql()
		$by_channel = $wpdb->get_results(
			"SELECT {$channel_case} AS label, COUNT(*) AS count
			 FROM {$table}
			 WHERE {$where} AND is_conversion = 0
			 GROUP BY label
			 ORDER BY count DESC",
			ARRAY_A
		);
		// phpcs:enable

		$by_landing = self::by_landing( $table, $click_where, 10 );

		// Top referrers — grouped by the referrer's host so every path on a
		// referring site collapses into one row; self-referrals (internal
		// navigation) are excluded.
		$site_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
		$by_referrer = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT SUBSTRING_INDEX( SUBSTRING_INDEX( referrer, '/', 3 ), '//', -1 ) AS label, COUNT(*) AS count
				 FROM {$table}
				 WHERE {$click_where} AND referrer != ''
				   AND SUBSTRING_INDEX( SUBSTRING_INDEX( referrer, '/', 3 ), '//', -1 ) != %s
				 GROUP BY label
				 ORDER BY count DESC
				 LIMIT 10",
				$site_host
			),
			ARRAY_A
		);
		// phpcs:enable

		// Ad-platform breakdown — derived from which ad click ID a click
		// carried. Rows without any click ID (organic/UTM-only traffic) are
		// excluded; the dashboard maps the keys to display names.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
		$by_platform = $wpdb->get_results(
			"SELECT CASE
				WHEN gclid != '' THEN 'google'
				WHEN fbclid != '' THEN 'facebook'
				WHEN msclkid != '' THEN 'microsoft'
				WHEN ttclid != '' THEN 'tiktok'
				WHEN li_fat_id != '' THEN 'linkedin'
				WHEN twclid != '' THEN 'twitter'
			 END AS label, COUNT(*) AS count
			 FROM {$table}
			 WHERE {$click_where} AND ( gclid != '' OR fbclid != '' OR msclkid != '' OR ttclid != '' OR li_fat_id != '' OR twclid != '' )
			 GROUP BY label
			 ORDER BY count DESC",
			ARRAY_A
		);
		// phpcs:enable

		return array(
			'by_source'           => array_values( (array) $by_source ),
			'by_campaign'         => array_values( (array) $by_campaign ),
			'by_medium'           => array_values( (array) $by_medium ),
			'by_device'           => array_values( (array) $by_device ),
			'by_channel'          => array_values( (array) $by_channel ),
			'by_landing'          => array_values( (array) $by_landing ),
			'by_platform'         => array_values( (array) $by_platform ),
			'by_referrer'         => array_values( (array) $by_referrer ),
			'revenue_by_campaign' => self::revenue_by_campaign( $table, $where ),
		);
	}

	/**
	 * Orders and revenue per campaign, highest revenue first.
	 *
	 * Order conversion rows only (WooCommerce). Lead conversions carry no
	 * order total and must not inflate the order counts; legacy conversion
	 * rows seeded with other link ids keep counting, matching the Journeys
	 * tab's kind derivation. Campaigns lose WooCommerce order keys (see
	 * top_labels()).
	 *
	 * @since 1.1.0
	 *
	 * @param string $table Escaped events table name.
	 * @param string $where Prepared period WHERE clause.
	 *
	 * @return array<int, array{label: string, orders: int, revenue: float}>
	 */
	private static function revenue_by_campaign( string $table, string $where ): array {
		$revenue_raw = self::top_labels( $table, 'utm_campaign', 'COUNT(*) AS orders, SUM(order_total) AS revenue', "{$where} AND is_conversion = 1 AND link_id != 'lead'", 'revenue', 10 );

		$revenue_by_campaign = array();
		foreach ( (array) $revenue_raw as $row ) {
			$revenue_by_campaign[] = array(
				'label'   => (string) $row['label'],
				'orders'  => (int) $row['orders'],
				'revenue' => round( (float) $row['revenue'], 2 ),
			);
		}

		return $revenue_by_campaign;
	}
}
