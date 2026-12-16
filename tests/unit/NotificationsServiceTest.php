<?php
/**
 * Unit tests for the test send rate limit in NotificationsService and its adapters.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Abilities\Definitions\SendTestEmail;
use Utmatra\Abilities\Definitions\SendTestWebhook;
use Utmatra\Reports\ConversionWebhook;
use Utmatra\Reports\WeeklyEmail;
use Utmatra\Rest\Controllers\NotificationsController;
use Utmatra\Services\NotificationsService;

// The real weekly email needs WordPress the unit bootstrap does not stub.
if ( ! class_exists( WeeklyEmail::class ) ) {
	require_once __DIR__ . '/fixtures/WeeklyEmailStub.php';
}
require_once dirname( __DIR__, 2 ) . '/src/Abilities/Definitions/SendTestEmail.php';
require_once dirname( __DIR__, 2 ) . '/src/Abilities/Definitions/SendTestWebhook.php';

/**
 * Save a webhook URL, so a test webhook is sent rather than refused.
 *
 * @since 1.1.0
 *
 * @return void
 */
function utmatra_test_notifications_webhook_url(): void {
	$GLOBALS['utmatra_test']['options'][ ConversionWebhook::OPTION_URL ] = 'https://hooks.example.test/in';
	$GLOBALS['utmatra_test']['options']['utmatra_webhook_secret']       = 'secret';
}

return array(
	'a second test email inside the window is a 429'           => static function () {
		utmatra_assert_same( array( 'sent' => true ), NotificationsService::send_test_email()->data() );

		$result = NotificationsService::send_test_email();
		utmatra_assert_true( $result->is_error() );
		utmatra_assert_same( 429, $result->status() );
		utmatra_assert_same( 'utmatra_test_send_throttled', $result->code() );
		utmatra_assert_true( 1 === preg_match( '/^A test was sent a moment ago\. Try again in (29|30) seconds\.$/', $result->message() ) );
		utmatra_assert_same( array( true ), $GLOBALS['utmatra_test']['emails'] );
	},

	'a second test webhook inside the window is a 429'         => static function () {
		utmatra_test_notifications_webhook_url();
		utmatra_assert_same( array( 'sent' => true ), NotificationsService::send_test_webhook()->data() );
		utmatra_assert_same( 429, NotificationsService::send_test_webhook( 'zapier', true )->status() );
	},

	'the window is per test and per user'                      => static function () {
		utmatra_assert_true( NotificationsService::send_test_email()->is_ok() );
		utmatra_assert_true( NotificationsService::send_test_webhook()->is_ok() );

		$GLOBALS['utmatra_test']['user_id'] = 8;
		utmatra_assert_true( NotificationsService::send_test_email()->is_ok() );
		utmatra_assert_true( NotificationsService::send_test_webhook()->is_ok() );
	},

	'a send is allowed again once the window has passed'       => static function () {
		$GLOBALS['utmatra_test']['transients']['utmatra_test_send_email_7'] = time() - NotificationsService::TEST_SEND_INTERVAL;
		utmatra_assert_true( NotificationsService::send_test_email()->is_ok() );

		$GLOBALS['utmatra_test']['transients']['utmatra_test_send_email_7'] = time() - NotificationsService::TEST_SEND_INTERVAL + 5;
		$result = NotificationsService::send_test_email();
		utmatra_assert_same( 429, $result->status() );
		utmatra_assert_true( 1 === preg_match( '/Try again in [45] seconds\.$/', $result->message() ) );
	},

	'the rest routes answer a throttled send with a 429'       => static function () {
		utmatra_assert_same( 200, NotificationsController::send_test_email()->get_status() );
		$response = NotificationsController::send_test_email();
		utmatra_assert_same( 429, $response->get_status() );
		utmatra_assert_same( array( 'message' ), array_keys( $response->get_data() ) );
		utmatra_assert_true( 0 === strpos( $response->get_data()['message'], 'A test was sent a moment ago.' ) );

		utmatra_test_notifications_webhook_url();
		utmatra_assert_same( 200, NotificationsController::send_test_webhook( new WP_REST_Request() )->get_status() );
		utmatra_assert_same( 429, NotificationsController::send_test_webhook( new WP_REST_Request() )->get_status() );
	},

	'the abilities return a 429 error and fire nothing'        => static function () {
		utmatra_test_notifications_webhook_url();
		foreach ( array( SendTestEmail::class, SendTestWebhook::class ) as $class ) {
			$GLOBALS['utmatra_test']['did_actions'] = array();
			utmatra_assert_true( is_array( $class::execute( array() ) ) );

			$error = $class::execute( array() );
			utmatra_assert_instance_of( WP_Error::class, $error );
			utmatra_assert_same( 'utmatra_test_send_throttled', $error->get_error_code() );
			utmatra_assert_same( array( 'status' => 429 ), $error->get_error_data() );
			utmatra_assert_same( 1, count( $GLOBALS['utmatra_test']['did_actions']['utmatra_ability_executed'] ) );
		}
	},

	'a webhook test that sent nothing does not hold back the next' => static function () {
		utmatra_assert_same( array( 'sent' => false ), NotificationsService::send_test_webhook()->data() );
		utmatra_assert_same( array(), $GLOBALS['utmatra_test']['transients'] );

		utmatra_test_notifications_webhook_url();
		utmatra_assert_same( array( 'sent' => false ), NotificationsService::send_test_webhook( 'hubspot', false )->data() );
		utmatra_assert_same( array( 'sent' => true ), NotificationsService::send_test_webhook( 'zapier', true )->data() );
		utmatra_assert_same( 429, NotificationsService::send_test_webhook( 'zapier', true )->status() );
	},

	'a webhook the receiver refused still starts the window'    => static function () {
		utmatra_test_notifications_webhook_url();
		$GLOBALS['utmatra_test']['http_code'] = 500;
		utmatra_assert_same( array( 'sent' => false ), NotificationsService::send_test_webhook()->data() );
		utmatra_assert_same( 1, count( $GLOBALS['utmatra_test']['http'] ) );
		utmatra_assert_same( 429, NotificationsService::send_test_webhook()->status() );
		utmatra_assert_same( 1, count( $GLOBALS['utmatra_test']['http'] ) );
	},

	'a webhook url wordpress refuses is a 400 with a clear message and no window' => static function () {
		utmatra_test_notifications_webhook_url();
		$GLOBALS['utmatra_test']['url_refused'] = true;

		$result = NotificationsService::send_test_webhook();
		utmatra_assert_same( 400, $result->status() );
		utmatra_assert_same( 'utmatra_webhook_url_refused', $result->code() );
		utmatra_assert_same( ConversionWebhook::refused_message(), $result->message() );
		utmatra_assert_true( false !== strpos( $result->message(), 'http_request_host_is_external' ) );
		utmatra_assert_same( array(), $GLOBALS['utmatra_test']['http'] ?? array() );
		utmatra_assert_same( array(), $GLOBALS['utmatra_test']['transients'] );
		utmatra_assert_same( ConversionWebhook::refused_message(), ConversionWebhook::last_delivery()['detail'] );
		utmatra_assert_false( ConversionWebhook::last_delivery()['ok'] );

		$response = NotificationsController::send_test_webhook( new WP_REST_Request() );
		utmatra_assert_same( 400, $response->get_status() );
		utmatra_assert_same( array( 'message' => ConversionWebhook::refused_message() ), $response->get_data() );

		$error = SendTestWebhook::execute( array() );
		utmatra_assert_instance_of( WP_Error::class, $error );
		utmatra_assert_same( 'utmatra_webhook_url_refused', $error->get_error_code() );
		utmatra_assert_same( array( 'status' => 400 ), $error->get_error_data() );

		$GLOBALS['utmatra_test']['url_refused'] = false;
		utmatra_assert_same( array( 'sent' => true ), NotificationsService::send_test_webhook()->data() );
		utmatra_assert_same( 1, count( $GLOBALS['utmatra_test']['http'] ) );
	},

	'a refused url wins over a test the settings would refuse' => static function () {
		utmatra_test_notifications_webhook_url();
		$GLOBALS['utmatra_test']['url_refused'] = true;

		$result = NotificationsService::send_test_webhook( 'hubspot', false );
		utmatra_assert_same( 'utmatra_webhook_url_refused', $result->code() );
		utmatra_assert_same( ConversionWebhook::refused_message(), ConversionWebhook::last_delivery()['detail'] );
		utmatra_assert_same( array(), $GLOBALS['utmatra_test']['transients'] );
	},

	'an email the mailer refused still starts the window'      => static function () {
		$GLOBALS['utmatra_test']['mail_ok'] = false;
		utmatra_assert_same( array( 'sent' => false ), NotificationsService::send_test_email()->data() );
		utmatra_assert_same( 429, NotificationsService::send_test_email()->status() );
	},

	'the window is claimed under the option lock'              => static function () {
		utmatra_assert_true( NotificationsService::send_test_email()->is_ok() );
		utmatra_assert_true( 0 === strpos( $GLOBALS['utmatra_test']['queries'][0], 'SELECT GET_LOCK(' ) );

		$GLOBALS['utmatra_test']['transients'] = array();
		$GLOBALS['utmatra_test']['lock_var']   = '0';
		utmatra_assert_same( 503, NotificationsService::send_test_email()->status() );
		utmatra_assert_same( array(), $GLOBALS['utmatra_test']['transients'] );
	},

	'a refused send leaves another user and test window alone'  => static function () {
		utmatra_assert_true( NotificationsService::send_test_email()->is_ok() );
		utmatra_assert_same( array( 'sent' => false ), NotificationsService::send_test_webhook()->data() );
		utmatra_assert_same( 429, NotificationsService::send_test_email()->status() );
	},

	'the rest route and ability let the user retry after sent false' => static function () {
		utmatra_assert_same( array( 'sent' => false ), NotificationsController::send_test_webhook( new WP_REST_Request() )->get_data() );
		utmatra_assert_same( array( 'sent' => false ), SendTestWebhook::execute( array() ) );

		utmatra_test_notifications_webhook_url();
		utmatra_assert_same( array( 'sent' => true ), SendTestWebhook::execute( array() ) );
		utmatra_assert_instance_of( WP_Error::class, SendTestWebhook::execute( array() ) );
	},
);
