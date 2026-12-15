<?php
/**
 * RouteArgs — argument definitions shared by several utmatra/v1 routes.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Rest\Controllers
 */

namespace Utmatra\Rest\Controllers;

defined( 'ABSPATH' ) || exit;

/**
 * RouteArgs
 *
 * The date range and pagination arguments of the read routes, so every
 * controller registering such a route declares them the same way.
 *
 * @since 1.1.0
 */
class RouteArgs {

	/**
	 * Shared page/per_page argument definitions for the paginated read routes.
	 *
	 * The handlers clamp the values (1..200 for /events, 1..100 for
	 * /journeys) and force page >= 1, so an out-of-range request degrades
	 * instead of erroring.
	 *
	 * @since 1.1.0
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function pagination(): array {
		return array(
			'page'     => array(
				'default'           => 1,
				'sanitize_callback' => 'absint',
			),
			'per_page' => array(
				'default'           => 50,
				'sanitize_callback' => 'absint',
			),
		);
	}

	/**
	 * Shared period/campaign/since/until argument definitions for the date-ranged read routes.
	 *
	 * @since 1.1.0
	 *
	 * @param bool $with_campaign Whether to include the campaign filter (the journeys route has none).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function date_range( bool $with_campaign = true ): array {
		$args = array(
			'period'   => array(
				'default'           => 30,
				'sanitize_callback' => 'absint',
			),
			'campaign' => array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'since'    => array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'until'    => array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
		);

		if ( ! $with_campaign ) {
			unset( $args['campaign'] );
		}

		return $args;
	}
}
