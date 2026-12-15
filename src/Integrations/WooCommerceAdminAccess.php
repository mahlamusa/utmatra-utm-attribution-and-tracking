<?php
/**
 * WooCommerce admin access — let Utmatra users into wp-admin.
 *
 * WooCommerce sends every user without `edit_posts`, `manage_woocommerce`
 * or `view_admin_dashboard` from wp-admin to My Account, so a role holding
 * only `read` and a Utmatra capability could not open the Utmatra
 * dashboard. This lifts that redirect for users who hold a Utmatra
 * capability. It grants no capability: they get the menus their role
 * gives them. Users without one keep WooCommerce's behaviour.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Integrations
 */

namespace Utmatra\Integrations;

use Utmatra\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerceAdminAccess
 *
 * @since 1.1.0
 */
class WooCommerceAdminAccess {

	/**
	 * Register the admin access filter, only when WooCommerce is active.
	 *
	 * Hooked on `plugins_loaded` priority 20, like the WooCommerce
	 * integration, so WooCommerce has loaded whatever the plugin order.
	 *
	 * @since 1.1.0
	 *
	 * @return void
	 */
	public static function maybe_init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_filter( 'woocommerce_prevent_admin_access', array( self::class, 'allow_utmatra_users' ) );
	}

	/**
	 * Keep users who hold a Utmatra capability out of WooCommerce's redirect.
	 *
	 * Only ever turns a redirect off: a value that already allows access is
	 * returned unchanged. The view capability check covers all three tiers
	 * and the `utmatra_capability_map` filter.
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $prevent_access Whether WooCommerce redirects the current user away from wp-admin.
	 *
	 * @return mixed False for a user who holds a Utmatra capability, otherwise $prevent_access.
	 */
	public static function allow_utmatra_users( $prevent_access ) {
		if ( $prevent_access && Capabilities::can( Capabilities::VIEW_REPORTS ) ) {
			return false;
		}

		return $prevent_access;
	}
}
