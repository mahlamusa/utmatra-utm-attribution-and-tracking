<?php
/**
 * Unit tests for Tracker::should_record_user(), shared by click recording
 * and the beacon's visit tracking switch.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Tracking\Tracker;

return array(
	'visitors and non administrators are recorded'         => static function () {
		utmatra_assert_true( Tracker::should_record_user() );

		$GLOBALS['utmatra_test']['logged_in'] = true;
		$GLOBALS['utmatra_test']['caps']      = array( 'edit_posts' );
		utmatra_assert_true( Tracker::should_record_user() );
	},

	'logged in administrators are not recorded by default' => static function () {
		$GLOBALS['utmatra_test']['logged_in'] = true;
		$GLOBALS['utmatra_test']['caps']      = array( 'manage_options' );

		utmatra_assert_false( Tracker::should_record_user() );
	},

	'an administrator known only by the logged in cookie is not recorded' => static function () {
		$GLOBALS['utmatra_test']['rest']        = true;
		$GLOBALS['utmatra_test']['cookie_user'] = 1;
		$GLOBALS['utmatra_test']['caps']        = array( 'manage_options' );
		$_COOKIE[ LOGGED_IN_COOKIE ]            = 'admin|cookie';

		utmatra_assert_false( Tracker::should_record_user() );
	},

	'the logged in cookie is only checked on REST requests' => static function () {
		$GLOBALS['utmatra_test']['cookie_user'] = 1;
		$GLOBALS['utmatra_test']['caps']        = array( 'manage_options' );
		$_COOKIE[ LOGGED_IN_COOKIE ]            = 'admin|cookie';

		utmatra_assert_true( Tracker::should_record_user() );
		utmatra_assert_same( 0, $GLOBALS['utmatra_test']['cookie_checks'] ?? 0 );
	},

	'a non administrator known only by the logged in cookie is recorded' => static function () {
		$GLOBALS['utmatra_test']['rest']        = true;
		$GLOBALS['utmatra_test']['cookie_user'] = 2;
		$GLOBALS['utmatra_test']['caps']        = array( 'edit_posts' );
		$_COOKIE[ LOGGED_IN_COOKIE ]            = 'editor|cookie';

		utmatra_assert_true( Tracker::should_record_user() );
	},

	'without a logged in cookie the cookie is never validated' => static function () {
		$GLOBALS['utmatra_test']['rest']        = true;
		$GLOBALS['utmatra_test']['cookie_user'] = 1;
		$GLOBALS['utmatra_test']['caps']        = array( 'manage_options' );

		utmatra_assert_true( Tracker::should_record_user() );
		utmatra_assert_same( 0, $GLOBALS['utmatra_test']['cookie_checks'] ?? 0 );
	},

	'the logged in cookie is validated at most once per request' => static function () {
		$GLOBALS['utmatra_test']['rest']        = true;
		$GLOBALS['utmatra_test']['cookie_user'] = 1;
		$GLOBALS['utmatra_test']['caps']        = array( 'manage_options' );
		$_COOKIE[ LOGGED_IN_COOKIE ]            = 'admin|cookie';

		utmatra_assert_false( Tracker::should_record_user() );
		utmatra_assert_false( Tracker::should_record_user() );
		utmatra_assert_false( Tracker::should_record_user() );
		utmatra_assert_same( 1, $GLOBALS['utmatra_test']['cookie_checks'] );
	},

	'an invalid logged in cookie is validated once and recorded' => static function () {
		$GLOBALS['utmatra_test']['rest'] = true;
		$_COOKIE[ LOGGED_IN_COOKIE ]     = 'bad|cookie';

		utmatra_assert_true( Tracker::should_record_user() );
		utmatra_assert_true( Tracker::should_record_user() );
		utmatra_assert_same( 1, $GLOBALS['utmatra_test']['cookie_checks'] );
	},

	'the filter lets administrators be recorded'           => static function () {
		$GLOBALS['utmatra_test']['logged_in'] = true;
		$GLOBALS['utmatra_test']['caps']      = array( 'manage_options' );
		add_filter(
			'utmatra_track_logged_in_users',
			static function () {
				return true;
			}
		);

		utmatra_assert_true( Tracker::should_record_user() );
	},

	'the filter is only asked about logged in administrators' => static function () {
		$calls = 0;
		add_filter(
			'utmatra_track_logged_in_users',
			static function ( $value ) use ( &$calls ) {
				++$calls;
				return $value;
			}
		);

		Tracker::should_record_user();
		$GLOBALS['utmatra_test']['logged_in'] = true;
		Tracker::should_record_user();
		utmatra_assert_same( 0, $calls );

		$GLOBALS['utmatra_test']['caps'] = array( 'manage_options' );
		Tracker::should_record_user();
		utmatra_assert_same( 1, $calls );
	},
);
