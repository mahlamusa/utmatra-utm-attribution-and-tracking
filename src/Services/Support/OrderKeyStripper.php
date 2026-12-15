<?php
/**
 * OrderKeyStripper — removes WooCommerce order keys from stored URLs.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Services\Support
 */

namespace Utmatra\Services\Support;

defined( 'ABSPATH' ) || exit;

/**
 * OrderKeyStripper
 *
 * A WooCommerce order key opens a guest order's thank-you page and pay
 * link, so it must never leave the site in a URL the plugin returns or
 * sends. Used by EventsService and EventsExportService for event
 * destinations and referrers.
 *
 * @since 1.1.0
 */
class OrderKeyStripper {

	/**
	 * A URL without its WooCommerce order key.
	 *
	 * Visit, incoming and lead rows store the landing or form page and every
	 * row stores the referring page, so an order-received, order-pay or
	 * download link carries its order key into them (as `key`, or as `order`
	 * on download links, or inside an encoded URL such as `redirect_to`).
	 * Every query argument whose decoded pair contains `wc_order_` (any
	 * case, duplicates and array forms included; a bracketed name drops the
	 * whole argument, and nameless pairs go together) is removed, plus `key`
	 * whatever it holds when `$any_key` is set. Names are compared as PHP
	 * parses them (decoded, `[]` dropped, `.` and spaces read as `_`). The
	 * remaining pairs and the fragment are kept exactly as stored, and a URL
	 * without such an argument is returned unchanged.
	 *
	 * @since 1.1.0
	 *
	 * @param string $url     Stored URL.
	 * @param bool   $any_key Whether to remove a `key` argument whatever its value.
	 *
	 * @return string
	 */
	public static function strip( string $url, bool $any_key = false ): string {
		$fragment = '';
		$hash     = strpos( $url, '#' );
		if ( false !== $hash ) {
			$fragment = substr( $url, $hash );
			$url      = substr( $url, 0, $hash );
		}
		$question = strpos( $url, '?' );
		if ( false === $question ) {
			return $url . $fragment;
		}

		$pairs = array();
		$names = array();
		foreach ( explode( '&', substr( $url, $question + 1 ) ) as $pair ) {
			// The argument name as PHP parses it (decoded, `[]` dropped).
			wp_parse_str( explode( '=', $pair, 2 )[0] . '=', $parsed );
			$name = (string) key( $parsed );
			if ( ( $any_key && 'key' === $name ) || false !== stripos( urldecode( $pair ), 'wc_order_' ) ) {
				$names[ $name ] = true;
			}
			$pairs[] = array( $name, $pair );
		}
		if ( ! $names ) {
			return $url . $fragment;
		}

		$kept = array();
		foreach ( $pairs as $pair ) {
			if ( ! isset( $names[ $pair[0] ] ) ) {
				$kept[] = $pair[1];
			}
		}
		$query = implode( '&', $kept );

		return substr( $url, 0, $question ) . ( '' === $query ? '' : '?' . $query ) . $fragment;
	}
}
