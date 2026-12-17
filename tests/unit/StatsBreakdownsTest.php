<?php
/**
 * Unit tests for the landing page breakdown of StatsBreakdowns.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Services\StatsBreakdowns;

/**
 * Run StatsBreakdowns::by_landing() against the stubbed rows.
 *
 * @since 1.1.0
 *
 * @param array<int, array<string, string>> $rows Rows the stubbed query returns.
 *
 * @return array<int, array<string, string>>
 */
function utmatra_test_by_landing( array $rows ): array {
	$GLOBALS['utmatra_test']['db_rows'] = $rows;
	return ( static function () {
		return self::by_landing( 'wp_utmatra_clicks', '1=1', 10 );
	} )->bindTo( null, StatsBreakdowns::class )();
}

/**
 * Rows keyed `label` and `count`.
 *
 * @since 1.1.0
 *
 * @param array<string, int> $counts Counts by label, in query order.
 *
 * @return array<int, array<string, string>>
 */
function utmatra_test_count_rows( array $counts ): array {
	$rows = array();
	foreach ( $counts as $label => $count ) {
		$rows[] = array(
			'label' => (string) $label,
			'count' => (string) $count,
		);
	}
	return $rows;
}

/**
 * Serve `$rows` like the database: a LIMIT query gets its first rows only.
 *
 * @since 1.1.0
 *
 * @param array<int, array<string, string>> $rows Every row of the query, in order.
 *
 * @return void
 */
function utmatra_test_serve_rows( array $rows ): void {
	$GLOBALS['utmatra_test']['db_results'] = static function ( $query ) use ( $rows ) {
		return 1 === preg_match( '/LIMIT (\d+)$/', $query, $match ) ? array_slice( $rows, 0, (int) $match[1] ) : $rows;
	};
}

/**
 * Run StatsBreakdowns::top_labels() for counts of utm_campaign.
 *
 * @since 1.1.0
 *
 * @param int $limit Number of labels.
 *
 * @return array
 */
function utmatra_test_top_campaigns( int $limit ): array {
	return StatsBreakdowns::top_labels( 'wp_utmatra_clicks', 'utm_campaign', 'COUNT(*) AS count', '1=1', 'count', $limit );
}

return array(
	'landing pages without an order key are returned as queried' => static function () {
		$rows = array(
			array(
				'label' => 'https://example.test/a',
				'count' => '3',
			),
			array(
				'label' => 'https://example.test/#top',
				'count' => '1',
			),
		);
		utmatra_assert_same( $rows, utmatra_test_by_landing( $rows ) );
		utmatra_assert_same( 1, count( $GLOBALS['utmatra_test']['queries'] ) );
		utmatra_assert_true( false !== strpos( $GLOBALS['utmatra_test']['queries'][0], 'LIMIT 10' ) );
	},
	'landing pages lose order keys and merge equal labels' => static function () {
		$rows = array(
			array(
				'label' => 'https://example.test/a',
				'count' => '3',
			),
			array(
				'label' => 'https://example.test/b#key=wc_order_x',
				'count' => '2',
			),
			array(
				'label' => 'https://example.test/b',
				'count' => '2',
			),
			array(
				'label' => 'https://example.test/c/wc_order_y/',
				'count' => '1',
			),
		);
		utmatra_assert_same(
			array(
				array(
					'label' => 'https://example.test/b',
					'count' => '4',
				),
				array(
					'label' => 'https://example.test/a',
					'count' => '3',
				),
				array(
					'label' => 'https://example.test/c/',
					'count' => '1',
				),
			),
			utmatra_test_by_landing( $rows )
		);
		utmatra_assert_same( 2, count( $GLOBALS['utmatra_test']['queries'] ) );
		utmatra_assert_false( strpos( $GLOBALS['utmatra_test']['queries'][1], 'LIMIT' ) );
	},
	'UTM labels without a key are returned as queried with one query when the page is not full' => static function () {
		$rows = utmatra_test_count_rows( array( 'spring' => 3, 'summer' => 3, 'wcag' => 1 ) );
		utmatra_test_serve_rows( $rows );
		utmatra_assert_same( $rows, utmatra_test_top_campaigns( 10 ) );
		utmatra_assert_same( 1, count( $GLOBALS['utmatra_test']['queries'] ) );
		utmatra_assert_true( false !== strpos( $GLOBALS['utmatra_test']['queries'][0], 'LIMIT 10' ) );
	},
	'a full page without a key is returned as queried when no label may hold one' => static function () {
		$rows = utmatra_test_count_rows( array( 'spring' => 3, 'summer' => 2, 'autumn' => 1 ) );
		utmatra_test_serve_rows( $rows );
		utmatra_assert_same( array_slice( $rows, 0, 2 ), utmatra_test_top_campaigns( 2 ) );
		utmatra_assert_same( 2, count( $GLOBALS['utmatra_test']['queries'] ) );
		utmatra_assert_true( false !== strpos( $GLOBALS['utmatra_test']['queries'][1], "LOCATE( 'wc_', LOWER( utm_campaign ) )" ) );
	},
	'a full page is returned as queried when the probed labels hold no key' => static function () {
		$rows = utmatra_test_count_rows( array( 'spring' => 3, 'summer' => 2, 'wcag' => 2 ) );
		utmatra_test_serve_rows( $rows );
		$GLOBALS['utmatra_test']['db_var'] = '1';
		utmatra_assert_same( array_slice( $rows, 0, 2 ), utmatra_test_top_campaigns( 2 ) );
		utmatra_assert_same( 3, count( $GLOBALS['utmatra_test']['queries'] ) );
	},
	'a keyed label below the cut merges into its label and is ranked by the sum' => static function () {
		utmatra_test_serve_rows( utmatra_test_count_rows( array( 'spring' => 5, 'summer' => 4, 'Autumn' => 3, 'autumn/wc_order_x' => 3 ) ) );
		$GLOBALS['utmatra_test']['db_var'] = '1';
		utmatra_assert_same(
			utmatra_test_count_rows( array( 'Autumn' => 6, 'spring' => 5 ) ),
			utmatra_test_top_campaigns( 2 )
		);
		utmatra_assert_false( strpos( end( $GLOBALS['utmatra_test']['queries'] ), 'LIMIT' ) );
	},
	'keyed labels in the top lose the key, merge, keep ties in query order and drop when only a key' => static function () {
		utmatra_test_serve_rows(
			utmatra_test_count_rows(
				array(
					'wc_order_abc'             => 9,
					'spring?key=wc_order_x'    => 4,
					'summer'                   => 4,
					'spring'                   => 1,
					'promo%20wc%5Forder_y'     => 1,
				)
			)
		);
		$result = utmatra_test_top_campaigns( 10 );
		utmatra_assert_same( utmatra_test_count_rows( array( 'spring' => 5, 'summer' => 4 ) ), $result );
		utmatra_assert_same( 2, count( $GLOBALS['utmatra_test']['queries'] ) );
	},
	'source, campaign and medium breakdowns lose order keys' => static function () {
		$GLOBALS['utmatra_test']['db_results'] = static function ( $query ) {
			if ( 1 !== preg_match( '/SELECT (utm_\w+) AS label, COUNT\(\*\) AS count/', $query, $match ) ) {
				return array();
			}
			return utmatra_test_count_rows(
				array(
					$match[1] . '/wc_order_x' => 2,
					'other'                  => 2,
					$match[1]                => 1,
				)
			);
		};
		$stats = StatsBreakdowns::get( 'wp_utmatra_clicks', '1=1', '1=1' );
		foreach ( array( 'by_source' => 'utm_source', 'by_campaign' => 'utm_campaign', 'by_medium' => 'utm_medium' ) as $key => $column ) {
			utmatra_assert_same( utmatra_test_count_rows( array( $column => 3, 'other' => 2 ) ), $stats[ $key ], $key );
		}
	},
	'revenue by campaign loses order keys and adds up orders and revenue' => static function () {
		utmatra_test_serve_rows(
			array(
				array(
					'label'   => 'summer',
					'orders'  => '2',
					'revenue' => '60.00',
				),
				array(
					'label'   => 'spring',
					'orders'  => '2',
					'revenue' => '50.50',
				),
				array(
					'label'   => 'spring/wc_order_x',
					'orders'  => '1',
					'revenue' => '20.25',
				),
				array(
					'label'   => 'wc_order_y',
					'orders'  => '1',
					'revenue' => '10.00',
				),
			)
		);
		$result = ( static function () {
			return self::revenue_by_campaign( 'wp_utmatra_clicks', '1=1' );
		} )->bindTo( null, StatsBreakdowns::class )();
		utmatra_assert_same(
			array(
				array(
					'label'   => 'spring',
					'orders'  => 3,
					'revenue' => 70.75,
				),
				array(
					'label'   => 'summer',
					'orders'  => 2,
					'revenue' => 60.0,
				),
			),
			$result
		);
	},
);
