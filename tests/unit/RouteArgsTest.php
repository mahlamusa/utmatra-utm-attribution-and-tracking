<?php
/**
 * Unit tests for RouteArgs and the routes each controller registers.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Admin\RestController;
use Utmatra\Rest\Controllers\DiagnosticsController;
use Utmatra\Rest\Controllers\EventsController;
use Utmatra\Rest\Controllers\JourneysController;
use Utmatra\Rest\Controllers\LinksController;
use Utmatra\Rest\Controllers\NotificationsController;
use Utmatra\Rest\Controllers\PresetsController;
use Utmatra\Rest\Controllers\RouteArgs;
use Utmatra\Rest\Controllers\SettingsController;
use Utmatra\Rest\Controllers\StatsController;

return array(
	'date range args with and without the campaign'   => static function () {
		utmatra_assert_same( array( 'period', 'campaign', 'since', 'until' ), array_keys( RouteArgs::date_range() ) );
		utmatra_assert_same( array( 'period', 'since', 'until' ), array_keys( RouteArgs::date_range( false ) ) );
		utmatra_assert_same( 30, RouteArgs::date_range()['period']['default'] );
	},

	'pagination args default to the first page of 50' => static function () {
		$args = RouteArgs::pagination();

		utmatra_assert_same( 1, $args['page']['default'] );
		utmatra_assert_same( 50, $args['per_page']['default'] );
		utmatra_assert_same( 'absint', $args['per_page']['sanitize_callback'] );
	},

	'each controller registers only its own routes, in the bootstrap order' => static function () {
		$owners = array(
			StatsController::class         => array( 'GET /utmatra/v1/stats' ),
			LinksController::class         => array( 'GET /utmatra/v1/links', 'POST /utmatra/v1/links', 'PUT /utmatra/v1/links/(?P<id>[a-z0-9_\-]+)', 'DELETE /utmatra/v1/links/(?P<id>[a-z0-9_\-]+)' ),
			EventsController::class        => array( 'GET /utmatra/v1/export', 'GET /utmatra/v1/events' ),
			JourneysController::class      => array( 'GET /utmatra/v1/journeys', 'GET /utmatra/v1/journeys/(?P<visitor_id>[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12})' ),
			PresetsController::class       => array( 'POST /utmatra/v1/presets', 'DELETE /utmatra/v1/presets/(?P<id>[a-z0-9_\-]+)' ),
			NotificationsController::class => array( 'POST /utmatra/v1/test-email', 'POST /utmatra/v1/test-webhook' ),
			SettingsController::class      => array( 'POST /utmatra/v1/settings' ),
			DiagnosticsController::class   => array( 'GET /utmatra/v1/diagnostics' ),
		);

		$all = array();
		foreach ( $owners as $controller => $routes ) {
			$GLOBALS['utmatra_test']['routes'] = array();
			$controller::register_routes();
			utmatra_assert_same( $routes, array_keys( $GLOBALS['utmatra_test']['routes'] ), $controller );
			foreach ( $GLOBALS['utmatra_test']['routes'] as $endpoint ) {
				utmatra_assert_same( $controller, $endpoint['callback'][0], $controller );
				utmatra_assert_same( RestController::class, $endpoint['permission_callback'][0], $controller );
			}
			$all = array_merge( $all, $routes );
		}

		$GLOBALS['utmatra_test']['routes'] = array();
		RestController::register_routes();
		utmatra_assert_same( $all, array_keys( $GLOBALS['utmatra_test']['routes'] ) );
	},
);
