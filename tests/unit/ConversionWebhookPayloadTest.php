<?php
/**
 * Unit tests for ConversionWebhook: no WooCommerce order key reaches the receiver.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Reports\ConversionWebhook;
use Utmatra\Services\Support\OrderKeyStripper;

/**
 * Point the webhook at a test receiver with the given preset.
 *
 * @since 1.1.0
 *
 * @param string $preset One of ConversionWebhook::PRESETS.
 *
 * @return void
 */
function utmatra_test_webhook_options( string $preset ): void {
	$GLOBALS['utmatra_test']['options'][ ConversionWebhook::OPTION_URL ]    = 'https://hooks.example.test/in';
	$GLOBALS['utmatra_test']['options']['utmatra_webhook_secret']          = 'secret';
	$GLOBALS['utmatra_test']['options'][ ConversionWebhook::OPTION_PRESET ] = $preset;
	$GLOBALS['utmatra_test']['http']                                       = array();
}

/**
 * A touch whose landing page and custom value carry order keys in every known form.
 *
 * @since 1.1.0
 *
 * @return array<string, string>
 */
function utmatra_test_keyed_touch(): array {
	return array(
		'utm_source'   => 'newsletter',
		'utm_campaign' => 'spring-sale',
		'lp'           => 'https://example.test/checkout/order-received/5/?key=wc_order_abc&utm_source=newsletter#k=wc_order_frag',
		'coupon'       => 'https://example.test/?next=https%253A%252F%252Fexample.test%252F%253Fkey%253Dwc%255Forder_double&a=1',
		'key'          => 'wc_order_bare',
	);
}

/**
 * The body of the only request sent.
 *
 * @since 1.1.0
 *
 * @return string
 */
function utmatra_test_sent_body(): string {
	utmatra_assert_same( 1, count( $GLOBALS['utmatra_test']['http'] ) );
	return (string) $GLOBALS['utmatra_test']['http'][0]['args']['body'];
}

return array(
	'an order payload carries no order key in any preset' => static function () {
		foreach ( array( 'generic', 'zapier', 'make', 'gohighlevel' ) as $preset ) {
			utmatra_test_webhook_options( $preset );
			utmatra_assert_true( ConversionWebhook::send_conversion( 5, 10.0, 'USD', utmatra_test_keyed_touch(), utmatra_test_keyed_touch() ) );

			$body = utmatra_test_sent_body();
			utmatra_assert_false( OrderKeyStripper::contains_order_key( $body ) );
			utmatra_assert_true( false !== strpos( $body, 'order-received\/5\/?utm_source=newsletter' ) );
			utmatra_assert_true( false !== strpos( $body, 'spring-sale' ) );
		}
	},

	'a lead payload carries no order key in any preset'   => static function () {
		$record = array(
			'form_id'    => 3,
			'form_title' => 'Contact',
			'posted'     => utmatra_test_keyed_touch(),
			'created_at' => 1700000000,
			'page_url'   => 'https://example.test/checkout/order-pay/5/?pay_for_order=true&key=wc_order_abc',
			'fields'     => array(
				'Email'   => 'lead@example.test',
				'Return'  => 'https://example.test/?download_file=9&order=wc_order_abc&a=1',
				'Message' => 'Where is my order? It is wc_order_abc',
				'Ref'     => 'wc_order_abc',
			),
		);
		foreach ( ConversionWebhook::PRESETS as $preset ) {
			utmatra_test_webhook_options( $preset );
			utmatra_assert_true( ConversionWebhook::send_lead( 'contact-form-7', $record ) );

			$body = utmatra_test_sent_body();
			utmatra_assert_false( OrderKeyStripper::contains_order_key( $body ) );
			utmatra_assert_true( false !== strpos( $body, 'order-pay\/5\/?pay_for_order=true' ) );
		}

		utmatra_test_webhook_options( 'generic' );
		ConversionWebhook::send_lead( 'contact-form-7', $record );
		$fields = json_decode( utmatra_test_sent_body(), true )['fields'];
		utmatra_assert_same( 'https://example.test/?download_file=9&a=1', $fields['Return'] );
		utmatra_assert_same( 'Where is my order', $fields['Message'] );
		utmatra_assert_same( '', $fields['Ref'] );
		utmatra_assert_same( 'lead@example.test', $fields['Email'] );
	},

	'a payload without an order key is sent unchanged'    => static function () {
		utmatra_test_webhook_options( 'generic' );
		$touch = array(
			'utm_source' => 'newsletter',
			'lp'         => 'https://example.test/?q=a+b&c%20d=1#top',
		);
		ConversionWebhook::send_conversion( 5, 10.0, 'USD', $touch, $touch );

		$payload = json_decode( utmatra_test_sent_body(), true );
		utmatra_assert_same( $touch, $payload['first_touch'] );
		utmatra_assert_same( $touch, $payload['last_touch'] );
	},

	'a delivery to a url wordpress refuses sends nothing and records why' => static function () {
		utmatra_test_webhook_options( 'generic' );
		$GLOBALS['utmatra_test']['url_refused'] = true;

		utmatra_assert_true( ConversionWebhook::url_refused() );
		utmatra_assert_false( ConversionWebhook::send_conversion( 5, 10.0, 'USD', array(), array() ) );
		utmatra_assert_false( ConversionWebhook::send_lead( 'contact-form-7', array() ) );
		utmatra_assert_same( array(), $GLOBALS['utmatra_test']['http'] ?? array() );
		utmatra_assert_false( ConversionWebhook::last_delivery()['ok'] );
		utmatra_assert_same( ConversionWebhook::refused_message(), ConversionWebhook::last_delivery()['detail'] );
	},

	'no saved url is never reported as refused'            => static function () {
		$GLOBALS['utmatra_test']['url_refused'] = true;
		utmatra_assert_false( ConversionWebhook::url_refused() );
	},
);
