<?php
/**
 * Unit tests for the record Recorder hands to lead listeners.
 *
 * Recorder::record() writes to the database, so only the listener copy and
 * the recent-leads widget output are tested. The class is loaded inside the test, after LeadActionTest has run,
 * because that test relies on Recorder being absent.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Admin\DashboardWidget;
use Utmatra\Capabilities;
use Utmatra\Insights\Recorder;

return array(
	'the lead listener record holds no order key' => static function () {
		require_once dirname( __DIR__, 2 ) . '/src/Insights/Recorder.php';

		$record = array(
			'form_id'  => 3,
			'page_url' => 'https://example.test/checkout/order-pay/5/?pay_for_order=true&key=wc_order_abc',
			'posted'   => array(
				'utm_source' => 'news',
				'lp'         => 'https://example.test/wc_order_abc/?utm_source=news',
				'rf'         => 'wc_order_abc',
			),
			'fields'   => array( 'Message' => 'Hello' ),
		);
		$listener = ( static function ( array $record ) {
			return self::listener_record( $record );
		} )->bindTo( null, Recorder::class )( $record );

		utmatra_assert_same( 'https://example.test/checkout/order-pay/5/?pay_for_order=true', $listener['page_url'] );
		utmatra_assert_same(
			array(
				'utm_source' => 'news',
				'lp'         => 'https://example.test/?utm_source=news',
				'rf'         => '',
			),
			$listener['posted']
		);
		utmatra_assert_same( 3, $listener['form_id'] );
		utmatra_assert_same( array( 'Message' => 'Hello' ), $listener['fields'] );
	},

	'the recent leads widget shows no order key and keeps the stored lead' => static function () {
		require_once dirname( __DIR__, 2 ) . '/src/Insights/Recorder.php';
		require_once dirname( __DIR__, 2 ) . '/src/Insights/Insights.php';

		$stored = array(
			'contact-form-7' => array(
				array(
					'form_title' => 'Contact',
					'posted'     => array(
						'utm_source'   => 'news',
						'utm_medium'   => 'email',
						'utm_campaign' => 'spring wc_order_abc',
					),
				),
			),
		);
		$GLOBALS['utmatra_test']['options'][ Recorder::OPTION ] = $stored;
		$GLOBALS['utmatra_test']['caps']                        = array( Capabilities::VIEW_REPORTS );

		ob_start();
		DashboardWidget::render();
		$html = (string) ob_get_clean();

		utmatra_assert_true( false !== strpos( $html, 'Contact' ) );
		utmatra_assert_false( stripos( $html, 'wc_order_' ) );
		utmatra_assert_same( $stored, $GLOBALS['utmatra_test']['options'][ Recorder::OPTION ] );
	},
);
