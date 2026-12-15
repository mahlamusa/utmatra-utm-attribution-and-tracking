<?php
/**
 * Unit tests for WooCommerceAdminAccess, which lets users holding a
 * Utmatra capability past WooCommerce's wp-admin redirect.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Capabilities;
use Utmatra\Integrations\WooCommerceAdminAccess;

return array(
	'each tier lifts the redirect'                     => static function () {
		foreach ( array( Capabilities::VIEW_REPORTS, Capabilities::MANAGE_LINKS, Capabilities::MANAGE_SETTINGS ) as $cap ) {
			$GLOBALS['utmatra_test']['caps'] = array( 'read', $cap );
			utmatra_assert_false( WooCommerceAdminAccess::allow_utmatra_users( true ), $cap );
		}
	},

	'a user without a tier is still redirected'        => static function () {
		$GLOBALS['utmatra_test']['caps'] = array( 'read' );
		utmatra_assert_true( WooCommerceAdminAccess::allow_utmatra_users( true ) );
	},

	'access already allowed is left unchanged'         => static function () {
		utmatra_assert_false( WooCommerceAdminAccess::allow_utmatra_users( false ) );

		$GLOBALS['utmatra_test']['caps'] = array( Capabilities::VIEW_REPORTS );
		utmatra_assert_false( WooCommerceAdminAccess::allow_utmatra_users( false ) );
	},

	'a redirect value from another filter is kept'     => static function () {
		utmatra_assert_same( 1, WooCommerceAdminAccess::allow_utmatra_users( 1 ) );
	},

	'the capability map is honoured'                   => static function () {
		add_filter(
			'utmatra_capability_map',
			static function ( $map ) {
				$map[ Capabilities::VIEW_REPORTS ] = 'view_shop_reports';
				return $map;
			}
		);

		$GLOBALS['utmatra_test']['caps'] = array( 'read', 'view_shop_reports' );
		utmatra_assert_false( WooCommerceAdminAccess::allow_utmatra_users( true ) );

		$GLOBALS['utmatra_test']['caps'] = array( 'read', Capabilities::VIEW_REPORTS );
		utmatra_assert_true( WooCommerceAdminAccess::allow_utmatra_users( true ) );
	},

	'without WooCommerce no filter is added'           => static function () {
		WooCommerceAdminAccess::maybe_init();

		utmatra_assert_false( isset( $GLOBALS['utmatra_test']['filters']['woocommerce_prevent_admin_access'] ) );
	},
);
