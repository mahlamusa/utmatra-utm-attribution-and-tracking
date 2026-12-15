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
		$throttled = self::throttle( 'email' );
		if ( null !== $throttled ) {
			return $throttled;
		}

		return Result::ok( array( 'sent' => WeeklyEmail::send( true ) ) );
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
		$throttled = self::throttle( 'webhook' );
		if ( null !== $throttled ) {
			return $throttled;
		}

		return Result::ok( array( 'sent' => ConversionWebhook::send_test( $preset, $leads ) ) );
	}

	/**
	 * Count a test send for the current user, or refuse it inside the window.
	 *
	 * Every send that goes ahead, whatever its outcome (including sent:false
	 * when no webhook URL is saved), starts a window of TEST_SEND_INTERVAL
	 * seconds, kept in a transient per user and test, so one user's sends
	 * never hold back another's and the email and webhook tests are limited
	 * separately.
	 *
	 * @since 1.1.0
	 *
	 * @param string $test Which test: 'email' or 'webhook'.
	 *
	 * @return Result|null Null when the send may go ahead, the 429 error otherwise.
	 */
	private static function throttle( string $test ): ?Result {
		$transient = 'utmatra_test_send_' . $test . '_' . get_current_user_id();
		$last      = get_transient( $transient );
		$now       = time();

		if ( is_numeric( $last ) && $now - (int) $last < self::TEST_SEND_INTERVAL ) {
			$wait = max( 1, self::TEST_SEND_INTERVAL - ( $now - (int) $last ) );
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
}
