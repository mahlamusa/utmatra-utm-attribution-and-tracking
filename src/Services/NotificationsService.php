<?php
/**
 * NotificationsService — sends the test weekly email and test webhook.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Services
 */

namespace Utmatra\Services;

use Utmatra\Reports\ConversionWebhook;
use Utmatra\Reports\WeeklyEmail;
use Utmatra\Services\Support\Result;

defined( 'ABSPATH' ) || exit;

/**
 * NotificationsService
 *
 * Holds the test send logic shared by the REST test routes and the test
 * send abilities. Takes plain values, never request objects, and returns
 * a Result carrying the `{ sent }` body the routes answer with, or a 429
 * error when the same user sent the same test less than
 * TEST_SEND_INTERVAL seconds ago.
 *
 * @since 1.1.0
 */
class NotificationsService {

	/**
	 * Seconds a user waits between two sends of the same test.
	 *
	 * @since 1.1.0
	 *
	 * @var int
	 */
	public const TEST_SEND_INTERVAL = 30;

	/**
	 * Send the weekly summary now, even when the weekly email is off.
	 *
	 * @since 1.1.0
	 *
	 * @return Result `{ sent }` (whether wp_mail() accepted the email), or the 429 `utmatra_test_send_throttled` error.
	 */
	public static function send_test_email(): Result {
		return self::throttle( 'email' ) ?? self::sent( 'email', WeeklyEmail::send( true ) );
	}

	/**
	 * Send a synthetic payload to the configured webhook URL now.
	 *
	 * Sends nothing (sent:false) when no URL is configured or no event is
	 * enabled.
	 *
	 * @since 1.1.0
	 *
	 * @param string    $preset Overrides the saved preset when it is a known preset.
	 * @param bool|null $leads  Overrides the saved leads toggle when not null.
	 *
	 * @return Result `{ sent }` (whether the receiver accepted the payload), or the 429 `utmatra_test_send_throttled` error.
	 */
	public static function send_test_webhook( string $preset = '', ?bool $leads = null ): Result {
		return self::throttle( 'webhook' ) ?? self::sent( 'webhook', ConversionWebhook::send_test( $preset, $leads ) );
	}

	/**
	 * Count a test send for the current user, or refuse it inside the window.
	 *
	 * Every send that goes ahead starts a window of TEST_SEND_INTERVAL
	 * seconds, kept in a transient per user and test, so one user's sends
	 * never hold back another's and the email and webhook tests are limited
	 * separately. sent() ends the window again when the send reports
	 * sent:false.
	 *
	 * @since 1.1.0
	 *
	 * @param string $test Which test: 'email' or 'webhook'.
	 *
	 * @return Result|null Null when the send may go ahead, the 429 error otherwise.
	 */
	private static function throttle( string $test ): ?Result {
		$transient = self::transient( $test );
		$last      = get_transient( $transient );
		$now       = time();
		$wait      = is_numeric( $last ) ? self::TEST_SEND_INTERVAL - ( $now - (int) $last ) : 0;

		if ( $wait > 0 ) {
			return Result::error(
				'utmatra_test_send_throttled',
				sprintf(
					/* translators: %d: seconds to wait before sending the test again. */
					_n( 'A test was sent a moment ago. Try again in %d second.', 'A test was sent a moment ago. Try again in %d seconds.', $wait, 'utmatra-utm-attribution-and-tracking' ),
					$wait
				),
				429
			);
		}

		set_transient( $transient, $now, self::TEST_SEND_INTERVAL );

		return null;
	}

	/**
	 * The `{ sent }` result of a send that went ahead.
	 *
	 * A send that reports sent:false ends the user's window for that test,
	 * so an admin who fixes the setting that stopped it (no webhook URL, the
	 * HubSpot preset without form leads) can retry at once. A receiver or
	 * mailer that refused the send is retried at once too.
	 *
	 * @since 1.1.0
	 *
	 * @param string $test Which test: 'email' or 'webhook'.
	 * @param bool   $sent Whether the send was accepted.
	 *
	 * @return Result `{ sent }`.
	 */
	private static function sent( string $test, bool $sent ): Result {
		if ( ! $sent ) {
			delete_transient( self::transient( $test ) );
		}

		return Result::ok( array( 'sent' => $sent ) );
	}

	/**
	 * The transient holding the current user's last send of a test.
	 *
	 * @since 1.1.0
	 *
	 * @param string $test Which test: 'email' or 'webhook'.
	 *
	 * @return string
	 */
	private static function transient( string $test ): string {
		return 'utmatra_test_send_' . $test . '_' . get_current_user_id();
	}
}
