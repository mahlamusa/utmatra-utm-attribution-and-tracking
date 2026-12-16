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
use Utmatra\Services\Support\OptionLock;
use Utmatra\Services\Support\Result;

defined( 'ABSPATH' ) || exit;

/**
 * NotificationsService
 *
 * Holds the test send logic shared by the REST test routes and the test
 * send abilities. Takes plain values, never request objects, and returns
 * a Result carrying the `{ sent }` body the routes answer with, or a 429
 * error when the same user sent the same test less than
 * TEST_SEND_INTERVAL seconds ago (a 400 error when WordPress refuses the
 * saved webhook URL). A test webhook refused before any request went out
 * does not count as a send.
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
	 * @return Result `{ sent }` (whether wp_mail() accepted the email), the 429 `utmatra_test_send_throttled` error, or a 503 error when the lock times out.
	 */
	public static function send_test_email(): Result {
		return self::throttle( 'email' ) ?? Result::ok( array( 'sent' => WeeklyEmail::send( true ) ) );
	}

	/**
	 * Send a synthetic payload to the configured webhook URL now.
	 *
	 * Sends nothing (sent:false) when the settings refuse the test (see
	 * ConversionWebhook::run_test()); such a test does not start the user's
	 * window, so the admin can fix the setting and retry at once. A test the
	 * receiver did not accept still starts it. A saved URL WordPress refuses
	 * to send to (an internal host, see ConversionWebhook::url_refused())
	 * returns the 400 `utmatra_webhook_url_refused` error with a message
	 * the admin can act on, and does not start the window either.
	 *
	 * @since 1.1.0
	 *
	 * @param string    $preset Overrides the saved preset when it is a known preset.
	 * @param bool|null $leads  Overrides the saved leads toggle when not null.
	 *
	 * @return Result `{ sent }` (whether the receiver accepted the payload), the 400 `utmatra_webhook_url_refused` error, the 429 `utmatra_test_send_throttled` error, or a 503 error when the lock times out.
	 */
	public static function send_test_webhook( string $preset = '', ?bool $leads = null ): Result {
		$throttled = self::throttle( 'webhook' );
		if ( null !== $throttled ) {
			return $throttled;
		}

		$sent = ConversionWebhook::run_test( $preset, $leads );
		if ( null === $sent ) {
			delete_transient( self::transient( 'webhook' ) );

			if ( ConversionWebhook::url_refused() ) {
				return Result::error( 'utmatra_webhook_url_refused', ConversionWebhook::refused_message(), 400 );
			}
		}

		return Result::ok( array( 'sent' => true === $sent ) );
	}

	/**
	 * Count a test send for the current user, or refuse it inside the window.
	 *
	 * Every send that goes ahead starts a window of TEST_SEND_INTERVAL
	 * seconds, kept in a transient per user and test, so one user's sends
	 * never hold back another's and the email and webhook tests are limited
	 * separately. The check and the claim run under OptionLock, so parallel
	 * requests cannot all pass the check before one of them claims the
	 * window. send_test_webhook() ends the window again when the test was
	 * refused before any request went out.
	 *
	 * @since 1.1.0
	 *
	 * @param string $test Which test: 'email' or 'webhook'.
	 *
	 * @return Result|null Null when the send may go ahead, the 429 error (or OptionLock's 503 when the lock times out) otherwise.
	 */
	private static function throttle( string $test ): ?Result {
		$transient = self::transient( $test );
		$claim     = OptionLock::run(
			'_transient_' . $transient,
			static function () use ( $transient ): Result {
				$last = get_transient( $transient );
				$now  = time();
				$wait = is_numeric( $last ) ? self::TEST_SEND_INTERVAL - ( $now - (int) $last ) : 0;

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

				return Result::ok();
			}
		);

		return $claim->is_error() ? $claim : null;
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
