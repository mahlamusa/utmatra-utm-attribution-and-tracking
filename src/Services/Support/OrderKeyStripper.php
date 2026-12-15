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
 * destinations and referrers, and by ConversionWebhook for the payload.
 *
 * @since 1.1.0
 */
class OrderKeyStripper {

	/**
	 * URL decoding passes contains_order_key() runs before it stops.
	 *
	 * Each pass removes one layer of encoding, so an unbounded loop costs
	 * time quadratic in the length of a deeply nested `%2525...` value,
	 * which a visitor can plant in an event row or a lead.
	 *
	 * @since 1.1.0
	 *
	 * @var int
	 */
	private const MAX_DECODE_PASSES = 8;

	/**
	 * A URL without its WooCommerce order key.
	 *
	 * Visit, incoming and lead rows store the landing or form page and every
	 * row stores the referring page, so an order-received, order-pay or
	 * download link carries its order key into them (as `key`, or as `order`
	 * on download links, or inside an encoded URL such as `redirect_to`).
	 * Every query argument holding an order key (see contains_order_key(),
	 * so any case and URL encoded up to MAX_DECODE_PASSES times; duplicates and array forms
	 * included; a bracketed name drops the whole argument, and nameless
	 * pairs go together) is removed, plus `key` whatever it holds when
	 * `$any_key` is set. Names are compared as PHP parses them (decoded,
	 * `[]` dropped, `.` and spaces read as `_`). A fragment holding an order
	 * key loses the `&` separated pairs that hold it when it is query
	 * shaped (`#a=1&key=...` or `#/path?a=1&key=...`), and is dropped whole
	 * otherwise. Everything else is kept exactly as stored, and a URL
	 * without an order key (or, with `$any_key`, a `key` argument) is
	 * returned unchanged.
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
			if ( self::contains_order_key( $fragment ) ) {
				$fragment = self::strip_fragment( $fragment );
			}
		}
		$question = strpos( $url, '?' );
		if ( false === $question ) {
			return $url . $fragment;
		}

		$query = substr( $url, $question + 1 );
		$kept  = self::without_key_pairs( $query, $any_key );
		if ( $kept === $query ) {
			return $url . $fragment;
		}

		return substr( $url, 0, $question ) . ( '' === $kept ? '' : '?' . $kept ) . $fragment;
	}

	/**
	 * Whether a text holds a WooCommerce order key (`wc_order_`, any case).
	 *
	 * The text is URL-decoded until it no longer changes, so a key inside a
	 * URL encoded once, twice or more (`%253D`, `wc%255Forder_`) is found too.
	 * A text still changing after MAX_DECODE_PASSES passes is treated as
	 * holding a key, so a deeper nest can neither hide one nor make the
	 * check slow.
	 *
	 * @since 1.1.0
	 *
	 * @param string $text URL, query pair or any other stored text.
	 *
	 * @return bool
	 */
	public static function contains_order_key( string $text ): bool {
		for ( $pass = 0; $pass < self::MAX_DECODE_PASSES; $pass++ ) {
			if ( false !== stripos( $text, 'wc_order_' ) ) {
				return true;
			}
			$decoded = urldecode( $text );
			if ( $decoded === $text ) {
				return false;
			}
			$text = $decoded;
		}

		return true;
	}

	/**
	 * A URL fragment that holds an order key, without it.
	 *
	 * A query shaped fragment keeps its path and the pairs without a key;
	 * any other fragment (or one whose path itself holds the key) is
	 * dropped whole.
	 *
	 * @since 1.1.0
	 *
	 * @param string $fragment The fragment, starting with `#`.
	 *
	 * @return string The fragment without the key, or '' when nothing is left.
	 */
	private static function strip_fragment( string $fragment ): string {
		$body     = substr( $fragment, 1 );
		$question = strpos( $body, '?' );
		if ( false !== $question ) {
			$kept = self::without_key_pairs( substr( $body, $question + 1 ), false );
			$body = substr( $body, 0, $question ) . ( '' === $kept ? '' : '?' . $kept );
		} elseif ( false !== strpos( $body, '=' ) ) {
			$body = self::without_key_pairs( $body, false );
		} else {
			return '';
		}

		return '' === $body || self::contains_order_key( $body ) ? '' : '#' . $body;
	}

	/**
	 * A query string without the arguments that hold an order key.
	 *
	 * Returns the query unchanged when no argument holds one.
	 *
	 * @since 1.1.0
	 *
	 * @param string $query   Query string without the leading `?`.
	 * @param bool   $any_key Whether to remove a `key` argument whatever its value.
	 *
	 * @return string
	 */
	private static function without_key_pairs( string $query, bool $any_key ): string {
		$pairs = array();
		$names = array();
		foreach ( explode( '&', $query ) as $pair ) {
			// The argument name as PHP parses it (decoded, `[]` dropped).
			wp_parse_str( explode( '=', $pair, 2 )[0] . '=', $parsed );
			$name = (string) key( $parsed );
			if ( ( $any_key && 'key' === $name ) || self::contains_order_key( $pair ) ) {
				$names[ $name ] = true;
			}
			$pairs[] = array( $name, $pair );
		}
		if ( ! $names ) {
			return $query;
		}

		$kept = array();
		foreach ( $pairs as $pair ) {
			if ( ! isset( $names[ $pair[0] ] ) ) {
				$kept[] = $pair[1];
			}
		}

		return implode( '&', $kept );
	}
}
