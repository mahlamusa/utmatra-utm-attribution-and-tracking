<?php
/**
 * Unit tests for EventRow.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Services\EventsService;
use Utmatra\Services\Support\EventRow;

return array(
	'event row kind derives lead order visit and click'                 => static function () {
		utmatra_assert_same( 'lead', EventRow::kind( array( 'link_id' => 'lead', 'is_conversion' => '1' ) ) );
		utmatra_assert_same( 'order', EventRow::kind( array( 'link_id' => 'order' ) ) );
		utmatra_assert_same( 'order', EventRow::kind( array( 'link_id' => 'spring', 'is_conversion' => '1' ) ) );
		utmatra_assert_same( 'visit', EventRow::kind( array( 'link_id' => 'visit' ) ) );
		utmatra_assert_same( 'click', EventRow::kind( array( 'link_id' => 'incoming' ) ) );
		utmatra_assert_same( 'click', EventRow::kind( array() ) );
	},

	'event row public destination drops any key on order rows only'     => static function () {
		$url = 'https://example.test/checkout/order-received/5/?key=abc&lang=en';

		utmatra_assert_same( 'https://example.test/checkout/order-received/5/?lang=en', EventRow::public_destination( array( 'link_id' => 'order', 'destination' => $url ) ) );
		utmatra_assert_same( $url, EventRow::public_destination( array( 'link_id' => 'visit', 'destination' => $url ) ) );
		utmatra_assert_same( '', EventRow::public_destination( array( 'link_id' => 'order' ) ) );
	},

	'events service kind and destination match event row'              => static function () {
		$rows = array(
			array( 'link_id' => 'order', 'destination' => 'https://example.test/?key=wc_order_abc' ),
			array( 'link_id' => 'visit', 'destination' => 'https://example.test/?key=wc_order_abc&a=b' ),
			array( 'link_id' => 'lead', 'is_conversion' => '1', 'destination' => 'https://example.test/?key=abc' ),
		);
		foreach ( $rows as $row ) {
			utmatra_assert_same( EventRow::kind( $row ), EventsService::event_kind( $row ) );
			utmatra_assert_same( EventRow::public_destination( $row ), EventsService::public_destination( $row ) );
		}
	},
);
