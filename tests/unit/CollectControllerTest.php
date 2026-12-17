<?php
/**
 * Unit tests for the collect endpoint skipping visitors
 * Tracker::should_record_user() excludes.
 *
 * The beacon can still fire for an excluded visitor from a page cached for
 * guests, so the endpoint checks on the server too.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Rest\CollectController;

/**
 * Build a same-origin collect request for a tagged page view.
 *
 * @since 1.1.0
 *
 * @return WP_REST_Request
 */
function utmatra_test_collect_request(): WP_REST_Request {
	$GLOBALS['utmatra_test']['rest']                   = true;
	$GLOBALS['utmatra_test']['options']['utmatra_salt'] = 'salt';
	$_SERVER['REMOTE_ADDR']                            = '203.0.113.7';

	$request = new WP_REST_Request();
	$request->set_header( 'origin', home_url() );
	$request->set_header( 'user-agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/130.0' );
	$request->set_param( 'utm_source', 'news' );
	$request->set_param( 'page_url', home_url() . '/?utm_source=news' );
	$request->set_param( 'referrer', '' );
	$request->set_param( 'vid', '' );
	return $request;
}

return array(
	'a guest visit is recorded without a cookie check' => static function () {
		$response = CollectController::collect( utmatra_test_collect_request() );

		utmatra_assert_same( 200, $response->get_status() );
		utmatra_assert_same( array( 'recorded' => true ), $response->get_data() );
		utmatra_assert_same( 1, count( $GLOBALS['utmatra_test']['inserted'] ?? array() ) );
		utmatra_assert_same( 0, $GLOBALS['utmatra_test']['cookie_checks'] ?? 0 );
	},

	'an administrator known by the logged in cookie is not recorded' => static function () {
		$request                                = utmatra_test_collect_request();
		$GLOBALS['utmatra_test']['cookie_user'] = 1;
		$GLOBALS['utmatra_test']['caps']        = array( 'manage_options' );
		$_COOKIE[ LOGGED_IN_COOKIE ]            = 'admin|cookie';

		$response = CollectController::collect( $request );

		utmatra_assert_same( 200, $response->get_status() );
		utmatra_assert_same( array( 'recorded' => false ), $response->get_data() );
		utmatra_assert_same( 0, count( $GLOBALS['utmatra_test']['inserted'] ?? array() ) );
		utmatra_assert_same( 1, $GLOBALS['utmatra_test']['cookie_checks'] );
	},

	'the filter records administrators again' => static function () {
		$request                                = utmatra_test_collect_request();
		$GLOBALS['utmatra_test']['cookie_user'] = 1;
		$GLOBALS['utmatra_test']['caps']        = array( 'manage_options' );
		$_COOKIE[ LOGGED_IN_COOKIE ]            = 'admin|cookie';
		add_filter(
			'utmatra_track_logged_in_users',
			static function () {
				return true;
			}
		);

		$response = CollectController::collect( $request );

		utmatra_assert_same( array( 'recorded' => true ), $response->get_data() );
		utmatra_assert_same( 1, count( $GLOBALS['utmatra_test']['inserted'] ?? array() ) );
	},

	'a malformed request from an administrator still gets its error' => static function () {
		$request = utmatra_test_collect_request();
		$request->set_param( 'utm_source', '' );
		$GLOBALS['utmatra_test']['cookie_user'] = 1;
		$GLOBALS['utmatra_test']['caps']        = array( 'manage_options' );
		$_COOKIE[ LOGGED_IN_COOKIE ]            = 'admin|cookie';

		$response = CollectController::collect( $request );

		utmatra_assert_same( 400, $response->get_status() );
		utmatra_assert_same( 0, $GLOBALS['utmatra_test']['cookie_checks'] ?? 0 );
	},
);
