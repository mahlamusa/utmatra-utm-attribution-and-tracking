<?php
/**
 * Unit tests for conversions from a user Tracker::should_record_user()
 * excludes: the WooCommerce order and the form lead are recorded with no
 * touch, and customers keep theirs.
 *
 * Recorder is loaded inside the tests, after LeadActionTest has run,
 * because that test relies on Recorder being absent.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Insights\Recorder;
use Utmatra\Integrations\WooCommerce;
use Utmatra\Reports\ConversionWebhook;
use Utmatra\Tracking\Attribution;

if ( ! class_exists( 'WC_Order' ) ) {
	/**
	 * Minimal WC_Order holding meta in memory.
	 *
	 * @since 1.1.0
	 */
	class WC_Order {

		/**
		 * Order meta, keyed by meta key.
		 *
		 * @since 1.1.0
		 * @var array<string, mixed>
		 */
		public $meta = array();

		/**
		 * Read one meta value.
		 *
		 * @since 1.1.0
		 *
		 * @param string $key Meta key.
		 * @return mixed The value, or '' when unset.
		 */
		public function get_meta( $key ) {
			return $this->meta[ $key ] ?? '';
		}

		/**
		 * Set one meta value.
		 *
		 * @since 1.1.0
		 *
		 * @param string $key   Meta key.
		 * @param mixed  $value Meta value.
		 * @return void
		 */
		public function update_meta_data( $key, $value ) {
			$this->meta[ $key ] = $value;
		}

		/**
		 * Stub of WC_Order::save().
		 *
		 * @since 1.1.0
		 * @return int
		 */
		public function save() {
			return 1;
		}
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	/**
	 * Stub of wp_unslash().
	 *
	 * @since 1.1.0
	 *
	 * @param string|array $value Value to unslash.
	 * @return string|array
	 */
	function wp_unslash( $value ) {
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}
}

if ( ! function_exists( 'wp_is_uuid' ) ) {
	/**
	 * Stub of wp_is_uuid() for version 4 ids.
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $uuid    Value to check.
	 * @param int   $version UUID version (unused).
	 * @return bool
	 */
	function wp_is_uuid( $uuid, $version = null ) {
		return is_string( $uuid ) && 1 === preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid );
	}
}

/**
 * Give the request an attribution cookie and a visitor id cookie.
 *
 * @since 1.1.0
 *
 * @return void
 */
function utmatra_test_attribution_cookie(): void {
	$_COOKIE[ Attribution::VISITOR_COOKIE_NAME ] = '3f2b8c1e-5d4a-4b7c-9e1f-0a2b3c4d5e6f';

	( static function () {
		self::$decoded_done  = true;
		self::$decoded_cache = array(
			'first' => array( 'utm_source' => 'news' ),
			'last'  => array(
				'utm_source'   => 'ads',
				'utm_campaign' => 'spring',
			),
		);
	} )->bindTo( null, Attribution::class )();
}

/**
 * Drop the attribution and visitor id cookies, so no other test sees them.
 *
 * @since 1.1.0
 *
 * @return void
 */
function utmatra_test_clear_attribution_cookie(): void {
	unset( $_COOKIE[ Attribution::VISITOR_COOKIE_NAME ] );

	( static function () {
		self::$decoded_done  = false;
		self::$decoded_cache = null;
	} )->bindTo( null, Attribution::class )();
}

/**
 * Log the test user in as an administrator.
 *
 * @since 1.1.0
 *
 * @return void
 */
function utmatra_test_as_admin(): void {
	$GLOBALS['utmatra_test']['logged_in'] = true;
	$GLOBALS['utmatra_test']['caps']      = array( 'manage_options' );
}

/**
 * Run WooCommerce::attach_attribution() on a fresh order.
 *
 * @since 1.1.0
 *
 * @return array<string, mixed> The order meta written.
 */
function utmatra_test_checkout_meta(): array {
	require_once dirname( __DIR__, 2 ) . '/src/Integrations/WooCommerce.php';

	$order = new WC_Order();
	( static function ( WC_Order $order ) {
		self::attach_attribution( $order, true );
	} )->bindTo( null, WooCommerce::class )( $order );

	return $order->meta;
}

/**
 * Build the lead event row Recorder would insert.
 *
 * @since 1.1.0
 *
 * @param array<string, mixed> $record     The record.
 * @param bool                 $attributed Whether the lead is attributed.
 * @return array<string, mixed>
 */
function utmatra_test_lead_event( array $record, bool $attributed ): array {
	require_once dirname( __DIR__, 2 ) . '/src/Insights/Recorder.php';

	return ( static function ( array $record, bool $attributed ) {
		return self::lead_event( 'contact-form-7', $record, 'https://example.test/contact/', $attributed );
	} )->bindTo( null, Recorder::class )( $record, $attributed );
}

/**
 * Build the lead webhook payload for a record.
 *
 * @since 1.1.0
 *
 * @param array<string, mixed> $record The record.
 * @return array<string, mixed>
 */
function utmatra_test_lead_payload( array $record ): array {
	return ( static function ( array $record ) {
		return self::build_lead_payload( 'contact-form-7', $record );
	} )->bindTo( null, ConversionWebhook::class )( $record );
}

$utmatra_cases = array(
	'a customer checkout attaches both touches and the visitor id' => static function () {
		utmatra_test_attribution_cookie();

		$meta = utmatra_test_checkout_meta();

		utmatra_assert_same( 'ads', $meta[ WooCommerce::META_LAST ]['utm_source'] );
		utmatra_assert_same( 'news', $meta[ WooCommerce::META_FIRST ]['utm_source'] );
		utmatra_assert_same( '3f2b8c1e-5d4a-4b7c-9e1f-0a2b3c4d5e6f', $meta[ WooCommerce::META_VISITOR ] );
		utmatra_assert_same( 1, $meta[ WooCommerce::META_AWAITING ] );
	},

	'an administrator checkout is flagged to record with no touch' => static function () {
		utmatra_test_attribution_cookie();
		utmatra_test_as_admin();

		utmatra_assert_same(
			array( WooCommerce::META_AWAITING => WooCommerce::AWAITING_UNATTRIBUTED ),
			utmatra_test_checkout_meta()
		);
	},

	'the filter attributes an administrator checkout' => static function () {
		utmatra_test_attribution_cookie();
		utmatra_test_as_admin();
		add_filter(
			'utmatra_track_logged_in_users',
			static function () {
				return true;
			}
		);

		$meta = utmatra_test_checkout_meta();

		utmatra_assert_same( 'ads', $meta[ WooCommerce::META_LAST ]['utm_source'] );
		utmatra_assert_same( 1, $meta[ WooCommerce::META_AWAITING ] );
	},

	'an administrator without an attribution cookie flags nothing' => static function () {
		utmatra_test_as_admin();

		utmatra_assert_same( array(), utmatra_test_checkout_meta() );
	},

	'a lead without a lead id raises no warning' => static function () {
		set_error_handler(
			static function ( $severity, $message ) {
				throw new ErrorException( $message, 0, $severity );
			}
		);
		try {
			$event = utmatra_test_lead_event( array( 'posted' => array( 'utm_source' => 'ads' ) ), true );
		} finally {
			restore_error_handler();
		}

		utmatra_assert_same(
			array(
				'integration' => 'contact-form-7',
				'form_id'     => '',
				'form_title'  => '',
			),
			$event['meta']
		);
		utmatra_assert_same( 'ads', $event['utm_source'] );
	},

	'a lead id is stored in the event meta' => static function () {
		$event = utmatra_test_lead_event( array( 'lead_id' => 42 ), true );

		utmatra_assert_same( '42', $event['meta']['lead_id'] );
	},

	'an unattributed lead event carries no visitor id' => static function () {
		utmatra_test_attribution_cookie();

		utmatra_assert_same( '3f2b8c1e-5d4a-4b7c-9e1f-0a2b3c4d5e6f', utmatra_test_lead_event( array(), true )['visitor_id'] );
		utmatra_assert_same( '', utmatra_test_lead_event( array(), false )['visitor_id'] );
	},

	'the lead webhook sends no touch for an administrator' => static function () {
		utmatra_test_attribution_cookie();
		utmatra_test_as_admin();

		$payload = utmatra_test_lead_payload( array( 'posted' => array() ) );

		utmatra_assert_same( array(), $payload['first_touch'] );
		utmatra_assert_same( array(), $payload['last_touch'] );
		utmatra_assert_same( '', $payload['visitor_id'] );
	},

	'the lead webhook sends a customer first touch and visitor id' => static function () {
		utmatra_test_attribution_cookie();

		$payload = utmatra_test_lead_payload( array( 'posted' => array( 'utm_source' => 'ads' ) ) );

		utmatra_assert_same( 'news', $payload['first_touch']['utm_source'] );
		utmatra_assert_same( '3f2b8c1e-5d4a-4b7c-9e1f-0a2b3c4d5e6f', $payload['visitor_id'] );
	},
);

return array_map(
	static function ( callable $test_case ) {
		return static function () use ( $test_case ) {
			try {
				$test_case();
			} finally {
				utmatra_test_clear_attribution_cookie();
			}
		};
	},
	$utmatra_cases
);
