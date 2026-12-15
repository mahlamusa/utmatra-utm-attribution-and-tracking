<?php
/**
 * JourneysController — the GET utmatra/v1/journeys and utmatra/v1/journeys/<visitor_id> handlers.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Rest\Controllers
 */

namespace Utmatra\Rest\Controllers;

use Utmatra\Admin\RestController;
use Utmatra\Services\JourneysService;
use Utmatra\Services\Support\ResultAdapter;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * JourneysController
 *
 * Thin REST adapter: reads the route parameters and returns the
 * JourneysService result. The routes are registered by register_routes().
 *
 * @since 1.1.0
 */
class JourneysController {

	/**
	 * Register the GET utmatra/v1/journeys routes.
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
			'/journeys',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'get_journeys' ),
				'permission_callback' => array( RestController::class, 'check_permission' ),
				'args'                => array_merge(
					RouteArgs::pagination(),
					RouteArgs::date_range( false )
				),
			)
		);

		register_rest_route(
			'utmatra/v1',
			'/journeys/(?P<visitor_id>[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12})',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'get_journey' ),
				'permission_callback' => array( RestController::class, 'check_permission' ),
				'args'                => array(
					'visitor_id' => array(
						'type'              => 'string',
						'format'            => 'uuid',
						'validate_callback' => 'rest_validate_request_arg',
					),
				),
			)
		);
	}

	/**
	 * GET utmatra/v1/journeys — conversions with their preceding touches.
	 *
	 * @see JourneysService::get_journeys()
	 *
	 * @since 1.1.0 Moved from RestController::get_journeys().
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_journeys( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response( JourneysService::get_journeys( RequestInput::pick( $request, array( 'period', 'since', 'until', 'page', 'per_page' ) ) ), 200 );
	}

	/**
	 * GET utmatra/v1/journeys/<visitor_id> — one visitor's full event list.
	 *
	 * Answers an unknown visitor with a core-style WP_Error (404), as 1.0.0 did.
	 *
	 * @see JourneysService::get_journey()
	 *
	 * @since 1.1.0 Moved from RestController::get_journey().
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_journey( WP_REST_Request $request ) {
		$result = JourneysService::get_journey( (string) $request->get_param( 'visitor_id' ) );

		return $result->is_ok() ? ResultAdapter::to_rest_response( $result ) : ResultAdapter::to_wp_error( $result );
	}
}
