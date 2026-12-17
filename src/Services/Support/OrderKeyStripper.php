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
 * sends. Used by EventRow, EventsService and EventsExportService for event
 * destinations, referrers and custom or meta values, by StatsBreakdowns
 * for landing page and UTM labels (also in the weekly email), by
 * ConversionWebhook for the payload and by
 * Recorder for the `utmatra_lead_recorded` record.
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
	 * Stand-in for the random part of an order key, used to probe the
	 * `woocommerce_generate_order_key` filter (13 characters, as WooCommerce
	 * generates).
	 *
	 * @since 1.1.0
	 *
	 * @var string
	 */
	private const PROBE = 'utmatraprobe7';

	/**
	 * The order key prefixes of this request, see prefixes().
	 *
	 * @since 1.1.0
	 *
	 * @var string[]|null
	 */
	private static $prefixes = null;

	/**
	 * The prefixes an order key on this site starts with.
	 *
	 * WooCommerce builds a key as `wc_` plus the `woocommerce_generate_order_key`
	 * filter applied to `order_` and 13 random characters, so the key is
	 * `wc_order_...` unless a site filters it. `wc_order_` is always matched
	 * (keys made before a filter was added keep it); when the filter keeps the
	 * random part and puts something else before it, that prefix (`wc_` plus
	 * the text before the random part) is matched too. A prefix of `wc_`
	 * alone is never used: it would match text that holds no key. The filter
	 * is only applied when a callback is hooked to it, so a site without one
	 * never runs it. Worked out once per request.
	 *
	 * @since 1.1.0
	 *
	 * @return string[]
	 */
	private static function prefixes(): array {
		if ( null !== self::$prefixes ) {
			return self::$prefixes;
		}

		self::$prefixes = array( 'wc_order_' );
		if ( ! has_filter( 'woocommerce_generate_order_key' ) ) {
			return self::$prefixes;
		}
		$filtered = apply_filters( 'woocommerce_generate_order_key', 'order_' . self::PROBE ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook, applied read-only to learn the site's order key prefix.
		$at       = is_string( $filtered ) ? stripos( $filtered, self::PROBE ) : false;
		if ( false !== $at && $at > 0 ) {
			$prefix = 'wc_' . substr( $filtered, 0, $at );
			if ( 0 !== strcasecmp( $prefix, 'wc_order_' ) ) {
				self::$prefixes[] = $prefix;
			}
		}

		return self::$prefixes;
	}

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
	 * otherwise. A path segment holding an order key (plain or URL encoded)
	 * is removed, and a URL whose scheme or host part holds one is dropped
	 * whole. Everything else is kept exactly as stored, and a URL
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
		if ( ! $any_key && ! self::contains_order_key( $url ) ) {
			return $url;
		}

		$fragment = '';
		$hash     = strpos( $url, '#' );
		if ( false !== $hash ) {
			$fragment = substr( $url, $hash );
			$url      = substr( $url, 0, $hash );
			if ( self::contains_order_key( $fragment ) ) {
				$fragment = self::strip_fragment( $fragment );
			}
		}
		$query    = '';
		$question = strpos( $url, '?' );
		if ( false !== $question ) {
			$query = substr( $url, $question );
			$url   = substr( $url, 0, $question );
			$kept  = self::without_key_pairs( substr( $query, 1 ), $any_key );
			if ( '?' . $kept !== $query ) {
				$query = '' === $kept ? '' : '?' . $kept;
			}
		}
		if ( self::contains_order_key( $url ) ) {
			$url = self::without_key_segments( $url );
			if ( null === $url ) {
				return '';
			}
		}

		return $url . $query . $fragment;
	}

	/**
	 * A URL before its query string, without the path segments holding an order key.
	 *
	 * The scheme and host are kept; when they hold a key (say in a `user@`
	 * part) the whole URL is to be dropped.
	 *
	 * @since 1.1.0
	 *
	 * @param string $url URL without its query string and fragment.
	 *
	 * @return string|null The URL without the segments, or null when the scheme and host hold a key.
	 */
	private static function without_key_segments( string $url ): ?string {
		$origin = '';
		if ( 1 === preg_match( '#^[a-z][a-z0-9+.\-]*://[^/]*#i', $url, $match ) ) {
			$origin = $match[0];
			$url    = substr( $url, strlen( $origin ) );
		}
		if ( self::contains_order_key( $origin ) ) {
			return null;
		}

		$kept = array();
		foreach ( explode( '/', $url ) as $segment ) {
			if ( ! self::contains_order_key( $segment ) ) {
				$kept[] = $segment;
			}
		}
		$path = implode( '/', $kept );

		return $origin . ( '' === $path && '' !== $origin && '' !== $url ? '/' : $path );
	}

	/**
	 * Every string value of an array, at any depth, without its order key.
	 *
	 * A value holding an order key goes through strip(), and a value that
	 * still holds one after that (a bare key, say a custom parameter captured
	 * before `key` was reserved) is emptied. strip() reads the text after a
	 * `?` as a query, so a free-text value such as "Where is my order?
	 * wc_order_..." keeps only the part before the `?`. Values without a key
	 * are kept exactly.
	 *
	 * @since 1.1.0
	 *
	 * @param array<mixed> $values Values, such as a webhook payload.
	 *
	 * @return array<mixed>
	 */
	public static function strip_values( array $values ): array {
		array_walk_recursive(
			$values,
			static function ( &$value ) {
				if ( ! is_string( $value ) || ! self::contains_order_key( $value ) ) {
					return;
				}
				$value = self::strip( $value );
				if ( self::contains_order_key( $value ) ) {
					$value = '';
				}
			}
		);

		return $values;
	}

	/**
	 * Whether a text holds a WooCommerce order key (`wc_order_`, any case).
	 *
	 * A site that filters the key's prefix is covered too (see prefixes()).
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
		$prefixes = self::prefixes();
		for ( $pass = 0; $pass < self::MAX_DECODE_PASSES; $pass++ ) {
			foreach ( $prefixes as $prefix ) {
				if ( false !== stripos( $text, $prefix ) ) {
					return true;
				}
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
