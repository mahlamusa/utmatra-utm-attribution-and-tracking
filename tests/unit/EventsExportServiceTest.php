<?php
/**
 * Unit tests for EventsExportService.
 *
 * $wpdb is the bootstrap stub: queries are recorded in the `queries` test
 * state and the read methods return the `db_rows` / `db_var` state.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Services\EventsExportService;
use Utmatra\Services\EventsService;

return array(
	'export caps the rows and leaves out landing visits by default' => static function () {
		EventsExportService::export( array(), 25 );

		utmatra_assert_true( false !== strpos( $GLOBALS['utmatra_test']['queries'][0], 'LIMIT 25' ) );
		utmatra_assert_true( false !== strpos( $GLOBALS['utmatra_test']['queries'][0], "AND link_id != 'visit'" ) );
	},

	'export never asks for fewer than one row'           => static function () {
		EventsExportService::export( array( 'include_visits' => true ), 0 );

		utmatra_assert_true( false !== strpos( $GLOBALS['utmatra_test']['queries'][0], 'LIMIT 1' ) );
		utmatra_assert_false( strpos( $GLOBALS['utmatra_test']['queries'][0], "link_id != 'visit'" ) );
	},

	'export strips the order key from destinations and referrers' => static function () {
		$GLOBALS['utmatra_test']['db_rows'] = array(
			array(
				'link_id'       => 'order',
				'is_conversion' => '1',
				'destination'   => 'https://example.test/checkout/order-received/5/?key=abc',
				'referrer'      => 'https://example.test/?key=wc_order_abc&a=1',
			),
		);

		$rows = EventsExportService::export( array(), 10 );

		utmatra_assert_same( 'https://example.test/checkout/order-received/5/', $rows[0]['destination'] );
		utmatra_assert_same( 'https://example.test/?a=1', $rows[0]['referrer'] );
	},

	'export writes a list custom value as json and blanks one holding an order key' => static function () {
		$GLOBALS['utmatra_test']['options']['utmatra_custom_params'] = array( 'promo' );
		$GLOBALS['utmatra_test']['db_rows']                          = array(
			array(
				'link_id' => 'spring',
				'custom'  => '{"promo":["a","wc_order_abc"]}',
			),
			array(
				'link_id' => 'spring',
				'custom'  => '{"promo":{"code":"SAVE10"}}',
			),
		);

		$rows = EventsExportService::export( array(), 10 );

		utmatra_assert_same( '', $rows[0]['promo'] );
		utmatra_assert_same( '{"code":"SAVE10"}', $rows[1]['promo'] );
	},

	'sample counts the matches only when full'           => static function () {
		$GLOBALS['utmatra_test']['db_rows'] = array( array( 'link_id' => 'a' ) );
		$GLOBALS['utmatra_test']['db_var']  = '4';

		utmatra_assert_same( 1, EventsExportService::sample( array(), 2 )['total_rows'] );
		utmatra_assert_same( 4, EventsExportService::sample( array(), 1 )['total_rows'] );
	},

	'events service delegates the export and the sample' => static function () {
		$GLOBALS['utmatra_test']['db_rows'] = array( array( 'link_id' => 'a' ) );

		utmatra_assert_same( EventsExportService::export( array(), 3 ), EventsService::export( array(), 3 ) );
		utmatra_assert_same( EventsExportService::sample( array(), 3 ), EventsService::export_sample( array(), 3 ) );
	},
);
