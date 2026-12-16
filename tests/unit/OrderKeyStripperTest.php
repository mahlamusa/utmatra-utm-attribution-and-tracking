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
		utmatra_assert_same( 'https://example.test/?q=a+b&c%20d=1#a?b', OrderKeyStripper::strip( 'https://example.test/?q=a+b&key=wc_order_abc&c%20d=1#a?b&key=wc_order_x' ) );
		utmatra_assert_same( 'https://example.test/path/#top', OrderKeyStripper::strip( 'https://example.test/path/?key=wc_order_abc#top', true ) );
	},

	'returns a url without a query unchanged' => static function () {
		foreach ( array( '', 'https://example.test/', 'not a url' ) as $url ) {
			utmatra_assert_same( $url, OrderKeyStripper::strip( $url, true ) );
		}
	},

	'returns a url without an order key unchanged' => static function () {
		$urls = array(
			'https://example.test/?',
			'https://example.test/?&&',
			'https://example.test/?q=a+b&c%20d=1&e=&f#top',
			'https://example.test/#a?b&c=1',
			'https://example.test/?a=1#k=v&key=abc',
			'https://example.test/?next=https%253A%252F%252Fexample.test%252F%253Fkey%253Dabc',
			'https://example.test/?q=100%25+off#%2F%3Fa%3D1',
			'https://example.test/#',
		);
		foreach ( $urls as $url ) {
			utmatra_assert_same( $url, OrderKeyStripper::strip( $url ) );
		}
	},

	'removes an order key from the fragment' => static function () {
		utmatra_assert_same( 'https://example.test/', OrderKeyStripper::strip( 'https://example.test/#key=wc_order_abc' ) );
		utmatra_assert_same( 'https://example.test/#a=1', OrderKeyStripper::strip( 'https://example.test/#a=1&key=wc_order_abc' ) );
		utmatra_assert_same( 'https://example.test/?a=1#/order?b=2', OrderKeyStripper::strip( 'https://example.test/?a=1#/order?key=wc_order_abc&b=2' ) );
		utmatra_assert_same( 'https://example.test/#/order', OrderKeyStripper::strip( 'https://example.test/#/order?key=wc_order_abc' ) );
		utmatra_assert_same( 'https://example.test/?a=1', OrderKeyStripper::strip( 'https://example.test/?a=1#wc_order_abc' ) );
		utmatra_assert_same( 'https://example.test/', OrderKeyStripper::strip( 'https://example.test/#/wc_order_abc?a=1' ) );
		utmatra_assert_same( 'https://example.test/', OrderKeyStripper::strip( 'https://example.test/#key%3Dwc%255Forder_abc' ) );
	},

	'removes a double encoded order key' => static function () {
		utmatra_assert_same( 'https://example.test/?a=1', OrderKeyStripper::strip( 'https://example.test/?next=https%253A%252F%252Fexample.test%252F%253Fx%253D1%2526key%253Dwc_order_abc&a=1' ) );
		utmatra_assert_same( 'https://example.test/?a=1', OrderKeyStripper::strip( 'https://example.test/?next=%252F%253Fkey%253Dwc%255Forder%255Fabc&a=1' ) );
		utmatra_assert_same( 'https://example.test/?a=1', OrderKeyStripper::strip( 'https://example.test/?next=%25252Fwc%25255Forder_abc&a=1' ) );
	},

	'detects an order key at any encoding depth' => static function () {
		utmatra_assert_true( OrderKeyStripper::contains_order_key( 'WC_ORDER_abc' ) );
		utmatra_assert_true( OrderKeyStripper::contains_order_key( 'wc%5Forder%5Fabc' ) );
		utmatra_assert_true( OrderKeyStripper::contains_order_key( 'wc%255Forder%255Fabc' ) );
		utmatra_assert_false( OrderKeyStripper::contains_order_key( 'wc-order-abc' ) );
		utmatra_assert_false( OrderKeyStripper::contains_order_key( '100%25 off' ) );
	},
	'treats a nest deeper than the pass limit as holding a key, quickly' => static function () {
		$started = microtime( true );
		utmatra_assert_true( OrderKeyStripper::contains_order_key( '%' . str_repeat( '25', 100000 ) . '41' ) );
		utmatra_assert_true( microtime( true ) - $started < 0.5 );
		utmatra_assert_false( OrderKeyStripper::contains_order_key( '%' . str_repeat( '25', 5 ) . '41' ) );
		utmatra_assert_true( OrderKeyStripper::contains_order_key( 'wc%' . str_repeat( '25', 5 ) . '5Forder_abc' ) );
	},
	'removes path segments holding an order key, plain or encoded' => static function () {
		utmatra_assert_same( 'https://example.test/go/next/?a=1', OrderKeyStripper::strip( 'https://example.test/go/wc_order_abc/next/?a=1' ) );
		utmatra_assert_same( 'https://example.test/go/', OrderKeyStripper::strip( 'https://example.test/go/https%3A%2F%2Fexample.test%2F%3Fkey%3Dwc%255Forder_abc/' ) );
		utmatra_assert_same( 'https://example.test/#top', OrderKeyStripper::strip( 'https://example.test/wc_order_abc#top' ) );
		utmatra_assert_same( '', OrderKeyStripper::strip( 'https://wc_order_abc@example.test/' ) );
		utmatra_assert_same( '', OrderKeyStripper::strip( 'https://wc_order_abc@example.test/p?a=1#b' ) );
		utmatra_assert_same( 'https://example.test/?', OrderKeyStripper::strip( 'https://example.test/?' ) );
		utmatra_assert_same( 'https://example.test/a/b?x=1#c', OrderKeyStripper::strip( 'https://example.test/a/b?x=1#c' ) );
	},
	'never returns a url that still holds an order key' => static function () {
		$urls = array(
			'https://example.test/wc_order_abc/?key=wc_order_abc#key=wc_order_abc',
			'https://example.test/a%2Fwc_order_abc%2Fb/c',
			'/relative/wc_order_abc?x=wc_order_abc',
			'wc_order_abc',
			'https://example.test/#/wc_order_abc?a=1',
		);
		foreach ( $urls as $url ) {
			utmatra_assert_false( OrderKeyStripper::contains_order_key( OrderKeyStripper::strip( $url ) ) );
		}
	},
	'matches the order key prefix of a site that filters it' => static function () {
		$reset = static function () {
			( static function () {
				self::$prefixes = null;
			} )->bindTo( null, OrderKeyStripper::class )();
		};
		$reset();
		add_filter(
			'woocommerce_generate_order_key',
			static function ( $key ) {
				return 'shop_' . substr( $key, 6 );
			}
		);
		utmatra_assert_true( OrderKeyStripper::contains_order_key( 'WC_SHOP_abc' ) );
		utmatra_assert_true( OrderKeyStripper::contains_order_key( 'wc_order_abc' ) );
		utmatra_assert_same( 'https://example.test/?a=1', OrderKeyStripper::strip( 'https://example.test/?key=wc_shop_abc&a=1' ) );
		$reset();
	},
	'never applies the order key filter when no callback is hooked' => static function () {
		( static function () {
			self::$prefixes = null;
		} )->bindTo( null, OrderKeyStripper::class )();
		utmatra_assert_true( OrderKeyStripper::contains_order_key( 'wc_order_abc' ) );
		utmatra_assert_false( OrderKeyStripper::contains_order_key( 'wc_shop_abc' ) );
		utmatra_assert_false( in_array( 'woocommerce_generate_order_key', $GLOBALS['utmatra_test']['applied'], true ) );
		( static function () {
			self::$prefixes = null;
		} )->bindTo( null, OrderKeyStripper::class )();
	},
	'never matches a bare wc_ prefix or a key the filter replaces whole' => static function () {
		$reset = static function () {
			( static function () {
				self::$prefixes = null;
			} )->bindTo( null, OrderKeyStripper::class )();
		};
		foreach ( array( 'substr', 'md5' ) as $mode ) {
			$reset();
			$GLOBALS['utmatra_test']['filters'] = array();
			add_filter(
				'woocommerce_generate_order_key',
				static function ( $key ) use ( $mode ) {
					return 'md5' === $mode ? md5( $key ) : substr( $key, 6 );
				}
			);
			utmatra_assert_false( OrderKeyStripper::contains_order_key( 'wc_shipping wc_x' ) );
			utmatra_assert_true( OrderKeyStripper::contains_order_key( 'wc_order_abc' ) );
		}
		$reset();
	},
);
