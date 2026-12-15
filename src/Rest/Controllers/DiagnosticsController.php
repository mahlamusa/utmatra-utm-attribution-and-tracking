<?php
/**
 * DiagnosticsController — thin REST adapter for GET utmatra/v1/diagnostics.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Rest\Controllers
 */

namespace Utmatra\Rest\Controllers;

use Utmatra\Admin\RestController;
use Utmatra\Services\DiagnosticsService;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * DiagnosticsController
 *
 * Registers its route and wraps DiagnosticsService's result in a response.
 *
 * @since 1.1.0
 */
class DiagnosticsController {

	/**
	 * Register GET utmatra/v1/diagnostics.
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
			'/diagnostics',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'get_diagnostics' ),
				'permission_callback' => array( RestController::class, 'check_permission' ),
			)
		);
	}

	/**
	 * GET utmatra/v1/diagnostics — run the Tracking Doctor checks.
	 *
	 * @since 1.1.0
	 *
	 * @return WP_REST_Response
	 */
	public static function get_diagnostics(): WP_REST_Response {
		return new WP_REST_Response( DiagnosticsService::run(), 200 );
	}
}
