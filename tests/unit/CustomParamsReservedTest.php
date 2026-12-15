<?php
/**
 * Unit tests for the WooCommerce order key names reserved from custom parameters.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Reports\WeeklyEmail;
use Utmatra\Services\SettingsService;
use Utmatra\Tracking\Tracker;

// The real weekly email needs WordPress the unit bootstrap does not stub.
if ( ! class_exists( WeeklyEmail::class ) ) {
	require_once __DIR__ . '/fixtures/WeeklyEmailStub.php';
}

return array(
	'key and order are not valid custom parameter names' => static function () {
		foreach ( array( 'key', 'order' ) as $name ) {
			utmatra_assert_false( Tracker::is_valid_custom_param( $name ) );
			utmatra_assert_false( Tracker::is_valid_custom_param( $name, true ) );
			utmatra_assert_true( in_array( $name, Tracker::reserved_param_names( false ), true ) );
		}
		utmatra_assert_true( Tracker::is_valid_custom_param( 'coupon' ) );
	},

	'saving key or order as a custom parameter is a 400' => static function () {
		foreach ( array( 'coupon, key', 'order coupon' ) as $value ) {
			$GLOBALS['utmatra_test']['options']['utmatra_custom_params'] = array( 'promo' );
			$result = SettingsService::save( array( 'custom_params' => $value ) );
			utmatra_assert_true( $result->is_error() );
			utmatra_assert_same( 400, $result->status() );
			utmatra_assert_same( 'utmatra_invalid_custom_param', $result->code() );
			utmatra_assert_same( array( 'promo' ), $GLOBALS['utmatra_test']['options']['utmatra_custom_params'] );
		}
	},

	'a stored key or order is no longer read or captured' => static function () {
		$GLOBALS['utmatra_test']['options']['utmatra_custom_params'] = array( 'coupon', 'key', 'order' );
		utmatra_assert_same( array( 'coupon' ), Tracker::custom_params() );
		utmatra_assert_false( in_array( 'key', Tracker::param_whitelist(), true ) );
		utmatra_assert_false( in_array( 'order', Tracker::param_whitelist(), true ) );
		utmatra_assert_same( array( 'coupon' ), SettingsService::read()['custom_params'] );
	},
);
