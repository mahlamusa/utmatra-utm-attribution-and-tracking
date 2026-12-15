<?php
/**
 * Unit tests for OrderKeyStripper.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Services\Support\OrderKeyStripper;

return array(
	'removes every argument holding a woocommerce order key' => static function () {
		utmatra_assert_same( 'https://example.test/checkout/order-received/5/?a=1', OrderKeyStripper::strip( 'https://example.test/checkout/order-received/5/?key=wc_order_abc&a=1' ) );
		utmatra_assert_same( 'https://example.test/?a=1', OrderKeyStripper::strip( 'https://example.test/?k%65y=WC_ORDER_ABC&a=1' ) );
		utmatra_assert_same( 'https://example.test/wp-login.php?a=1', OrderKeyStripper::strip( 'https://example.test/wp-login.php?redirect_to=https%3A%2F%2Fexample.test%2F%3Fkey%3Dwc_order_abc&a=1' ) );
		utmatra_assert_same( 'https://example.test/', OrderKeyStripper::strip( 'https://example.test/?key=wc_order_abc' ) );
	},

	'keeps a non woocommerce key unless any key is asked for' => static function () {
		$url = 'https://example.test/?key=abc&a=1';

		utmatra_assert_same( $url, OrderKeyStripper::strip( $url ) );
		utmatra_assert_same( 'https://example.test/?a=1', OrderKeyStripper::strip( $url, true ) );
		utmatra_assert_same( 'https://example.test/?a=1', OrderKeyStripper::strip( 'https://example.test/?key[]=b&a=1', true ) );
	},

	'keeps the fragment and the other pairs exactly as stored' => static function () {
		utmatra_assert_same( 'https://example.test/?q=a+b&c%20d=1#a?b&key=wc_order_x', OrderKeyStripper::strip( 'https://example.test/?q=a+b&key=wc_order_abc&c%20d=1#a?b&key=wc_order_x' ) );
		utmatra_assert_same( 'https://example.test/path/#top', OrderKeyStripper::strip( 'https://example.test/path/?key=wc_order_abc#top', true ) );
	},

	'returns a url without a query unchanged' => static function () {
		foreach ( array( '', 'https://example.test/', 'https://example.test/#key=wc_order_abc', 'not a url' ) as $url ) {
			utmatra_assert_same( $url, OrderKeyStripper::strip( $url, true ) );
		}
	},
);
