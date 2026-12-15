<?php
/**
 * PresetsController — REST adapter for the UTM preset routes.
 *
 * Routes (registered by register_routes()):
 *   POST   utmatra/v1/presets      — save a UTM preset
 *   DELETE utmatra/v1/presets/<id> — delete a UTM preset
 *
 * Presets are listed by GET utmatra/v1/links (see LinksController).
 *
 * @since 1.1.0
 *
 * @package Utmatra\Rest\Controllers
 */

namespace Utmatra\Rest\Controllers;

use Utmatra\Admin\RestController;
use Utmatra\Services\PresetsService;
use Utmatra\Services\Support\ResultAdapter;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * PresetsController
 *
 * Passes the request params to PresetsService and returns its Result as
 * the REST response.
 *
 * @since 1.1.0
 */
class PresetsController {

	/**
	 * Register the UTM preset routes.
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
			'/presets',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'create_preset' ),
				'permission_callback' => array( RestController::class, 'check_links_permission' ),
			)
		);

		register_rest_route(
			'utmatra/v1',
			'/presets/(?P<id>[a-z0-9_\-]+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( self::class, 'delete_preset' ),
				'permission_callback' => array( RestController::class, 'check_links_permission' ),
				'args'                => array(
					'id' => array(
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);
	}

	/**
	 * POST utmatra/v1/presets — save a named UTM preset.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Moved from RestController; delegates to PresetsService.
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response
	 */
	public static function create_preset( WP_REST_Request $request ): WP_REST_Response {
		return ResultAdapter::to_rest_response( PresetsService::create( RequestInput::pick( $request, array_merge( array( 'name' ), PresetsService::UTM_FIELDS ) ) ) );
	}

	/**
	 * DELETE utmatra/v1/presets/<id> — delete a saved UTM preset.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Moved from RestController; delegates to PresetsService.
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response
	 */
	public static function delete_preset( WP_REST_Request $request ): WP_REST_Response {
		return ResultAdapter::to_rest_response( PresetsService::delete( (string) $request->get_param( 'id' ) ) );
	}
}
