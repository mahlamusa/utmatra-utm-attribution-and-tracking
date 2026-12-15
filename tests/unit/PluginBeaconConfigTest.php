<?php
/**
 * Unit tests for Plugin::beacon_config(): the beacon is told to send
 * nothing for a viewer whose events are not recorded.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Plugin;

return array(
	'visitors are recorded'                                => static function () {
		$config = Plugin::beacon_config( false );

		utmatra_assert_false( $config['skipRecord'] );
		utmatra_assert_true( $config['visitEnabled'] );
	},

	'logged in non administrators are recorded'            => static function () {
		$GLOBALS['utmatra_test']['logged_in'] = true;
		$GLOBALS['utmatra_test']['caps']      = array( 'read' );

		utmatra_assert_false( Plugin::beacon_config( false )['skipRecord'] );
	},

	'logged in administrators are skipped by default'      => static function () {
		$GLOBALS['utmatra_test']['logged_in'] = true;
		$GLOBALS['utmatra_test']['caps']      = array( 'manage_options' );
		$config                               = Plugin::beacon_config( false );

		utmatra_assert_true( $config['skipRecord'] );
		utmatra_assert_false( $config['visitEnabled'] );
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

		utmatra_assert_false( Plugin::beacon_config( false )['skipRecord'] );
	},

	'the visit setting does not change skipRecord'         => static function () {
		update_option( 'utmatra_track_visits', 0 );
		$config = Plugin::beacon_config( false );

		utmatra_assert_false( $config['skipRecord'] );
		utmatra_assert_false( $config['visitEnabled'] );
	},
);
