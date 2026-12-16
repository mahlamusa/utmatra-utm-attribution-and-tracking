<?php
/**
 * EventRow — what an event row says about itself: its kind and its public destination.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Services\Support
 */

namespace Utmatra\Services\Support;

defined( 'ABSPATH' ) || exit;

/**
 * EventRow
 *
 * Derives the values the event reads and the export share from a stored
 * row, so EventsService and EventsExportService both depend on this class
 * instead of on each other.
 *
 * @since 1.1.0
 */
class EventRow {

	/**
	 * Derive an event's kind from its row.
	 *
	 * Never stored: `lead` rows are form submissions, `order` covers the
	 * WooCommerce rows plus legacy seeded conversions (which were only ever
	 * orders), `visit` is an untagged landing, and everything else —
	 * `incoming` tagged visits and short-link slugs — is a click, matching
	 * how every existing click metric counts them.
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, mixed> $row Event row (ARRAY_A).
	 *
	 * @return string One of 'click', 'visit', 'order', 'lead'.
	 */
	public static function kind( array $row ): string {
		$link_id = (string) ( $row['link_id'] ?? '' );

		if ( 'lead' === $link_id ) {
			return 'lead';
		}
		if ( 'order' === $link_id || ! empty( $row['is_conversion'] ) ) {
			return 'order';
		}
		if ( 'visit' === $link_id ) {
			return 'visit';
		}
		return 'click';
	}

	/**
	 * An event's destination as the read routes and the export return it.
	 *
	 * WooCommerce stores order rows with the order-received URL, whose `key`
	 * argument is the WooCommerce order key: for a guest order it opens the
	 * order's thank-you page and pay link. Order rows lose any `key`
	 * argument; every other row loses it only when it holds a WooCommerce
	 * order key (see OrderKeyStripper::strip()).
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, mixed> $row Event row (ARRAY_A).
	 *
	 * @return string
	 */
	public static function public_destination( array $row ): string {
		return OrderKeyStripper::strip( (string) ( $row['destination'] ?? '' ), 'order' === self::kind( $row ) );
	}
}
