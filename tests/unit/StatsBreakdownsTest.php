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
);
