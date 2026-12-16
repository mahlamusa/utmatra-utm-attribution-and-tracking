<?php
/**
 * SettingsController — the REST adapter for POST utmatra/v1/settings.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Rest\Controllers
 */

namespace Utmatra\Rest\Controllers;

use Utmatra\Admin\RestController;
use Utmatra\Reports\ConversionWebhook;
use Utmatra\Services\SettingsService;
use Utmatra\Services\Support\Result;
use Utmatra\Services\Support\ResultAdapter;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * SettingsController
 *
 * Passes the sent settings to SettingsService and returns its Result as
 * the REST response. The route is registered by register_routes().
 *
 * @since 1.1.0
 */
class SettingsController {

	/**
	 * Settings the route accepts.
	 *
	 * @since 1.1.0
	 *
	 * @var string[]
	 */
	private const KEYS = array(
		'retention_days',
		'weekly_email',
		'cookie_days',
		'webhook_url',
		'webhook_preset',
		'webhook_orders',
		'webhook_leads',
		'consent_category',
		'track_visits',
		'custom_params',
		'allow_agent_settings',
	);

	/**
	 * Settings saved only from the dashboard (see from_dashboard()).
	 *
	 * @since 1.1.0
	 *
	 * @var string[]
	 */
	private const DASHBOARD_ONLY_KEYS = array(
		'allow_agent_settings',
		'webhook_url',
	);

	/**
	 * Register POST utmatra/v1/settings.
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
			'/settings',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'save_settings' ),
				'permission_callback' => array( RestController::class, 'check_settings_permission' ),
				'args'                => array(
					'retention_days'       => array(
						'sanitize_callback' => 'absint',
					),
					'weekly_email'         => array(
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
					'cookie_days'          => array(
						'sanitize_callback' => 'absint',
					),
					'webhook_url'          => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'webhook_preset'       => array(
						'sanitize_callback' => 'sanitize_key',
						'validate_callback' => static function ( $value ) {
							return in_array( $value, ConversionWebhook::PRESETS, true );
						},
					),
					'webhook_orders'       => array(
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
					'webhook_leads'        => array(
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
					'consent_category'     => array(
						'sanitize_callback' => 'sanitize_key',
					),
					'track_visits'         => array(
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
					'custom_params'        => array(
						'sanitize_callback' => array( self::class, 'sanitize_custom_params' ),
					),
					'allow_agent_settings' => array(
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
				),
			)
		);
	}

	/**
	 * POST utmatra/v1/settings
	 *
	 * Only the settings actually sent are changed (see SettingsService::save()).
	 * `allow_agent_settings` and `webhook_url` are saved only from the
	 * dashboard, so an agent calling the route with the user's credentials
	 * (an application password, say) cannot opt itself in or send the
	 * conversion data to a receiver of its choice; without a valid nonce
	 * they are ignored and the other settings are saved. For the same reason
	 * the response carries the full `webhook_url` only for the dashboard;
	 * other callers get its host, as the get-settings ability returns it,
	 * because its path or query can embed a token.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Moved from RestController; delegates to SettingsService, accepts `allow_agent_settings` and saves it and `webhook_url` only with a valid dashboard nonce; returns the full `webhook_url` only with that nonce, its host otherwise.
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response
	 */
	public static function save_settings( WP_REST_Request $request ): WP_REST_Response {
		$params    = array();
		$dashboard = self::from_dashboard( $request );
		$keys      = $dashboard ? self::KEYS : array_diff( self::KEYS, self::DASHBOARD_ONLY_KEYS );
		// Only sent params: SettingsService::save() keeps a setting whose key is
		// absent, so RequestInput::pick() (null for absent keys) would reset it.
		foreach ( $keys as $key ) {
			if ( $request->has_param( $key ) ) {
				$params[ $key ] = $request->get_param( $key );
			}
		}

		$result = SettingsService::save( $params );
		if ( ! $dashboard && $result->is_ok() ) {
			$data                = $result->data();
			$data['webhook_url'] = SettingsService::webhook_host( $data['webhook_url'] );
			$result              = Result::ok( $data, $result->status() );
		}

		return ResultAdapter::to_rest_response( $result );
	}

	/**
	 * Sanitize callback for the `custom_params` route argument.
	 *
	 * Accepts the comma/space separated string the dashboard sends, or a
	 * list of names (the shape the settings are read back in), which is
	 * joined with commas. Both then go through the same sanitize_text_field()
	 * and SettingsService validation, so a list is never turned into an
	 * empty string that removes every custom parameter; only an empty list
	 * removes them all, like an empty string.
	 *
	 * @since 1.1.0 Accepts a list of names as well as the comma separated string.
	 *
	 * @param mixed $value Raw argument value.
	 *
	 * @return string|WP_Error The sanitized string, or a 400 error for a list holding anything but strings.
	 */
	public static function sanitize_custom_params( $value ) {
		if ( is_array( $value ) ) {
			if ( count( array_filter( $value, 'is_string' ) ) !== count( $value ) ) {
				return new WP_Error(
					'rest_invalid_param',
					__( 'custom_params must be a comma separated string or a list of parameter names.', 'utmatra-utm-attribution-and-tracking' ),
					array( 'status' => 400 )
				);
			}
			$value = implode( ',', $value );
		}

		return sanitize_text_field( $value );
	}

	/**
	 * Whether the request comes from the dashboard: it carries a valid REST nonce.
	 *
	 * Only a logged-in browser session has one; application passwords and
	 * other credential-based authentication do not.
	 *
	 * @since 1.1.0
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return bool
	 */
	private static function from_dashboard( WP_REST_Request $request ): bool {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		return is_string( $nonce ) && false !== wp_verify_nonce( $nonce, 'wp_rest' );
	}
}
