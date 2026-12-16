<?php
/**
 * NotificationsController — the REST adapter for the test email and test webhook routes.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Rest\Controllers
 */

namespace Utmatra\Rest\Controllers;

use Utmatra\Admin\RestController;
use Utmatra\Services\NotificationsService;
use Utmatra\Services\Support\ResultAdapter;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * NotificationsController
 *
 * Passes the route arguments to NotificationsService and returns its
 * `{ sent }` body, or its 429 `{ message }` when the user sent the same
 * test a moment ago. The routes are registered by register_routes().
 *
 * @since 1.1.0
 */
class NotificationsController {

	/**
	 * Register POST utmatra/v1/test-email and POST utmatra/v1/test-webhook.
	 *
	 * Called by RestController::register_routes() on `rest_api_init`.
	 *
	 * @since 1.1.0
	 *
	 * @return void
	 */
	public static function register_routes(): void {
		register_rest_route(
			'utmatra/v1',
			'/test-email',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'send_test_email' ),
				'permission_callback' => array( RestController::class, 'check_settings_permission' ),
			)
		);

		register_rest_route(
			'utmatra/v1',
			'/test-webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'send_test_webhook' ),
				'permission_callback' => array( RestController::class, 'check_settings_permission' ),
				'args'                => array(
					'preset' => array(
						'sanitize_callback' => 'sanitize_key',
					),
					'leads'  => array(
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
				),
			)
		);
	}

	/**
	 * POST utmatra/v1/test-email — send the weekly summary now.
	 *
	 * Sends the report regardless of the weekly toggle so admins can preview
	 * the email and confirm delivery works before enabling the schedule.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Moved from RestController; delegates to NotificationsService and answers 429 when the user sent a test email a moment ago.
	 *
	 * @return WP_REST_Response
	 */
	public static function send_test_email(): WP_REST_Response {
		return ResultAdapter::to_rest_response( NotificationsService::send_test_email() );
	}

	/**
	 * POST utmatra/v1/test-webhook — send a synthetic payload now.
	 *
	 * Lets the admin verify their receiver and HMAC signature checking work
	 * before relying on it for real events. The optional `preset` and
	 * `leads` args forward the live settings-form values so a preset can be
	 * tested before it is saved. No-ops (returns sent:false) when no URL is
	 * configured or no event is enabled. Answers 400 with a message when
	 * WordPress refuses the saved URL (an internal host).
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Moved from RestController; delegates to NotificationsService, answers 429 when the user sent a test webhook a moment ago and 400 when WordPress refuses the saved URL.
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response
	 */
	public static function send_test_webhook( WP_REST_Request $request ): WP_REST_Response {
		$result = NotificationsService::send_test_webhook(
			(string) $request->get_param( 'preset' ),
			$request->has_param( 'leads' ) ? (bool) $request->get_param( 'leads' ) : null
		);

		return ResultAdapter::to_rest_response( $result );
	}
}
