<?php
/**
 * Unit tests for SettingsController: the agent opt-in and the webhook URL are saved, and the full webhook URL returned, only from the dashboard.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Abilities\OptIn;
use Utmatra\Reports\ConversionWebhook;
use Utmatra\Reports\WeeklyEmail;
use Utmatra\Rest\Controllers\SettingsController;

// The real weekly email needs WordPress the unit bootstrap does not stub.
if ( ! class_exists( WeeklyEmail::class ) ) {
	require_once __DIR__ . '/fixtures/WeeklyEmailStub.php';
}

/**
 * A settings request turning the agent opt-in on, with an optional X-WP-Nonce header.
 *
 * @since 1.1.0
 *
 * @param string|null $nonce Nonce header value, or null to send none.
 *
 * @return WP_REST_Request
 */
function utmatra_test_opt_in_request( $nonce ): WP_REST_Request {
	$request = new WP_REST_Request();
	$request->set_param( 'retention_days', 90 );
	$request->set_param( 'allow_agent_settings', true );
	if ( null !== $nonce ) {
		$request->set_header( 'X-WP-Nonce', $nonce );
	}
	return $request;
}

return array(
	'the opt-in is saved with a valid dashboard nonce'       => static function () {
		$response = SettingsController::save_settings( utmatra_test_opt_in_request( 'valid-nonce' ) );
		utmatra_assert_same( 200, $response->get_status() );
		utmatra_assert_same( 1, $GLOBALS['utmatra_test']['options'][ OptIn::OPTION ] ?? null );
		utmatra_assert_false( array_key_exists( 'allow_agent_settings', $response->get_data() ) );
		utmatra_assert_same( 90, $GLOBALS['utmatra_test']['options']['utmatra_retention_days'] );
	},

	'the opt-in is ignored without a nonce'                  => static function () {
		$response = SettingsController::save_settings( utmatra_test_opt_in_request( null ) );
		utmatra_assert_same( 200, $response->get_status() );
		utmatra_assert_false( array_key_exists( OptIn::OPTION, $GLOBALS['utmatra_test']['options'] ) );
		utmatra_assert_same( 90, $GLOBALS['utmatra_test']['options']['utmatra_retention_days'] );
	},

	'the opt-in is ignored with an invalid nonce'            => static function () {
		$response = SettingsController::save_settings( utmatra_test_opt_in_request( 'forged-nonce' ) );
		utmatra_assert_same( 200, $response->get_status() );
		utmatra_assert_false( array_key_exists( OptIn::OPTION, $GLOBALS['utmatra_test']['options'] ) );
		utmatra_assert_same( 90, $GLOBALS['utmatra_test']['options']['utmatra_retention_days'] );
	},

	'the webhook url is saved with a valid dashboard nonce'  => static function () {
		$request = new WP_REST_Request();
		$request->set_param( 'webhook_url', 'https://hooks.example.test/new' );
		$request->set_header( 'X-WP-Nonce', 'valid-nonce' );
		$response = SettingsController::save_settings( $request );
		utmatra_assert_same( 200, $response->get_status() );
		utmatra_assert_same( 'https://hooks.example.test/new', $GLOBALS['utmatra_test']['options'][ ConversionWebhook::OPTION_URL ] );
	},

	'the webhook url is ignored without a valid nonce'       => static function () {
		foreach ( array( null, 'forged-nonce' ) as $nonce ) {
			$GLOBALS['utmatra_test']['options'] = array( ConversionWebhook::OPTION_URL => 'https://hooks.example.test/saved' );
			$request                            = new WP_REST_Request();
			$request->set_param( 'retention_days', 90 );
			$request->set_param( 'webhook_url', 'https://attacker.example.test/' );
			if ( null !== $nonce ) {
				$request->set_header( 'X-WP-Nonce', $nonce );
			}
			$response = SettingsController::save_settings( $request );
			utmatra_assert_same( 200, $response->get_status() );
			utmatra_assert_same( 'https://hooks.example.test/saved', $GLOBALS['utmatra_test']['options'][ ConversionWebhook::OPTION_URL ] );
			utmatra_assert_same( 90, $GLOBALS['utmatra_test']['options']['utmatra_retention_days'] );
		}
	},

	'the dashboard save response returns the full webhook url' => static function () {
		$GLOBALS['utmatra_test']['options'] = array( ConversionWebhook::OPTION_URL => 'https://hooks.example.test/token/abc?key=1' );
		$request                            = new WP_REST_Request();
		$request->set_param( 'retention_days', 90 );
		$request->set_header( 'X-WP-Nonce', 'valid-nonce' );
		$response = SettingsController::save_settings( $request );
		utmatra_assert_same( 200, $response->get_status() );
		utmatra_assert_same( 'https://hooks.example.test/token/abc?key=1', $response->get_data()['webhook_url'] );
	},

	'other save responses return only the webhook host'      => static function () {
		foreach ( array( null, 'forged-nonce' ) as $nonce ) {
			$GLOBALS['utmatra_test']['options'] = array( ConversionWebhook::OPTION_URL => 'https://hooks.example.test/token/abc?key=1' );
			$request                            = new WP_REST_Request();
			$request->set_param( 'retention_days', 90 );
			if ( null !== $nonce ) {
				$request->set_header( 'X-WP-Nonce', $nonce );
			}
			$response = SettingsController::save_settings( $request );
			utmatra_assert_same( 200, $response->get_status() );
			utmatra_assert_same( 'hooks.example.test', $response->get_data()['webhook_url'] );
			utmatra_assert_same( 90, $response->get_data()['retention_days'] );
			utmatra_assert_same( 'https://hooks.example.test/token/abc?key=1', $GLOBALS['utmatra_test']['options'][ ConversionWebhook::OPTION_URL ] );
		}
	},

	'an unset webhook url stays empty in a save response'    => static function () {
		$GLOBALS['utmatra_test']['options'] = array();
		$request                            = new WP_REST_Request();
		$request->set_param( 'retention_days', 90 );
		utmatra_assert_same( '', SettingsController::save_settings( $request )->get_data()['webhook_url'] );
	},

	'a sent webhook secret is never saved'                   => static function () {
		foreach ( array( null, 'valid-nonce' ) as $nonce ) {
			$GLOBALS['utmatra_test']['options'] = array( 'utmatra_webhook_secret' => 'site-secret' );
			$request                            = new WP_REST_Request();
			$request->set_param( 'webhook_secret', 'attacker-secret' );
			if ( null !== $nonce ) {
				$request->set_header( 'X-WP-Nonce', $nonce );
			}
			utmatra_assert_same( 200, SettingsController::save_settings( $request )->get_status() );
			utmatra_assert_same( 'site-secret', $GLOBALS['utmatra_test']['options']['utmatra_webhook_secret'] );
		}
	},

	'custom params sent as a string are sanitized as before' => static function () {
		utmatra_assert_same( sanitize_text_field( ' Coupon, <b>aff</b> ' ), SettingsController::sanitize_custom_params( ' Coupon, <b>aff</b> ' ) );
		utmatra_assert_same( '', SettingsController::sanitize_custom_params( '' ) );
	},

	'custom params sent as a list are joined with commas'    => static function () {
		utmatra_assert_same( 'coupon,aff', SettingsController::sanitize_custom_params( array( 'coupon', 'aff' ) ) );
		utmatra_assert_same( '', SettingsController::sanitize_custom_params( array() ) );
	},

	'a custom params list is saved instead of clearing them' => static function () {
		$GLOBALS['utmatra_test']['options']['utmatra_custom_params'] = array( 'promo' );
		$request = new WP_REST_Request();
		$request->set_param( 'custom_params', SettingsController::sanitize_custom_params( array( 'Coupon', 'aff' ) ) );
		$response = SettingsController::save_settings( $request );
		utmatra_assert_same( 200, $response->get_status() );
		utmatra_assert_same( array( 'coupon', 'aff' ), $GLOBALS['utmatra_test']['options']['utmatra_custom_params'] );
	},

	'a custom params list with a reserved name is rejected'  => static function () {
		$GLOBALS['utmatra_test']['options']['utmatra_custom_params'] = array( 'promo' );
		$request = new WP_REST_Request();
		$request->set_param( 'custom_params', SettingsController::sanitize_custom_params( array( 'coupon', 'utm_extra' ) ) );
		$response = SettingsController::save_settings( $request );
		utmatra_assert_same( 400, $response->get_status() );
		utmatra_assert_same( array( 'promo' ), $GLOBALS['utmatra_test']['options']['utmatra_custom_params'] );
	},

	'a custom params list with a non-string item is a 400'   => static function () {
		foreach ( array( array( 'aff' ), false, true, null, 1 ) as $item ) {
			$error = SettingsController::sanitize_custom_params( array( 'coupon', $item ) );
			utmatra_assert_instance_of( WP_Error::class, $error );
			utmatra_assert_same( 'rest_invalid_param', $error->get_error_code() );
			utmatra_assert_same( 400, $error->get_error_data()['status'] );
		}
	},
);
