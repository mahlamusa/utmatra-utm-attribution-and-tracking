<?php
/**
 * REST Controller — registers the utmatra/v1 routes the dashboard uses.
 *
 * Routes:
 *   GET    utmatra/v1/stats       — aggregated click data
 *   GET    utmatra/v1/links       — managed links with per-link click counts
 *   POST   utmatra/v1/links       — create a managed link
 *   PUT    utmatra/v1/links/<id>  — update a managed link
 *   DELETE utmatra/v1/links/<id>  — delete a managed link
 *   GET    utmatra/v1/export      — raw event rows for CSV export
 *   POST   utmatra/v1/presets     — save a UTM preset
 *   DELETE utmatra/v1/presets/<id> — delete a UTM preset
 *   POST   utmatra/v1/test-email  — send a test weekly report email
 *   POST   utmatra/v1/test-webhook — send a test webhook
 *   POST   utmatra/v1/settings    — save the dashboard settings
 *   GET    utmatra/v1/diagnostics — Tracking Doctor diagnostic check results
 *   GET    utmatra/v1/events      — paginated, filterable event rows
 *   GET    utmatra/v1/journeys    — conversions with their preceding touches
 *   GET    utmatra/v1/journeys/<visitor_id> — one visitor's full event list
 *
 * Each route is registered by its controller in Rest\Controllers, using
 * the permission callbacks below. Reads require `utmatra_view_reports`;
 * link and preset writes require `utmatra_manage_links`; settings, test
 * email and test webhook require `utmatra_manage_settings` (see
 * Capabilities for the hierarchy).
 *
 * @since 1.0.0
 * @since 1.0.0 Keeps a link's stored values for parameters no longer configured.
 * @since 1.1.0 Thin bootstrap: the handlers and route registrations moved to Rest\Controllers and Services; routes check the custom capabilities instead of manage_options.
 *
 * @package Utmatra\Admin
 */

namespace Utmatra\Admin;

use Utmatra\Capabilities;
use Utmatra\Rest\Controllers\NotificationsController;
use Utmatra\Rest\Controllers\SettingsController;
use Utmatra\Rest\Controllers\DiagnosticsController;
use Utmatra\Rest\Controllers\EventsController;
use Utmatra\Rest\Controllers\JourneysController;
use Utmatra\Rest\Controllers\StatsController;
use Utmatra\Rest\Controllers\LinksController;
use Utmatra\Rest\Controllers\PresetsController;

defined( 'ABSPATH' ) || exit;

/**
 * RestController
 *
 * @since 1.0.0
 * @since 1.1.0 Thin bootstrap: the handlers and route registrations moved to Rest\Controllers and Services; routes check the custom capabilities instead of manage_options.
 */
class RestController {

	/**
	 * Register REST routes.
	 *
	 * Each controller in Rest\Controllers registers its own routes; they are
	 * called in the order the routes were always registered.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Each controller in Rest\Controllers registers its own routes, with the custom capability checks below.
	 *
	 * @return void
	 */
	public static function register_routes(): void {
		StatsController::register_routes();
		LinksController::register_routes();
		EventsController::register_routes();
		JourneysController::register_routes();
		PresetsController::register_routes();
		NotificationsController::register_routes();
		SettingsController::register_routes();
		DiagnosticsController::register_routes();
	}

	/**
	 * Permission check for the read routes — view reports (any tier implies it).
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Checks the view reports capability instead of manage_options.
	 *
	 * @return bool
	 */
	public static function check_permission(): bool {
		return Capabilities::can( Capabilities::VIEW_REPORTS );
	}

	/**
	 * Permission check for the link and preset write routes — manage links.
	 *
	 * @since 1.1.0
	 *
	 * @return bool
	 */
	public static function check_links_permission(): bool {
		return Capabilities::can( Capabilities::MANAGE_LINKS );
	}

	/**
	 * Permission check for the settings, test email and test webhook routes — manage settings.
	 *
	 * @since 1.1.0
	 *
	 * @return bool
	 */
	public static function check_settings_permission(): bool {
		return Capabilities::can( Capabilities::MANAGE_SETTINGS );
	}
}
