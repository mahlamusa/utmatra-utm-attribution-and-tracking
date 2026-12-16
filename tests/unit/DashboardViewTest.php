<?php
/**
 * Unit tests for the capability-dependent copy in the dashboard view.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Capabilities;

/**
 * Render the dashboard view for the given capabilities.
 *
 * @since 1.1.0
 *
 * @param string[] $caps Capabilities the current user holds.
 *
 * @return string The rendered HTML.
 */
function utmatra_render_dashboard_view( array $caps ): string {
	$GLOBALS['utmatra_test']['caps'] = $caps;
	ob_start();
	include dirname( __DIR__, 2 ) . '/views/dashboard.php';
	return (string) ob_get_clean();
}

return array(
	'view only user is asked to get a link from a link manager' => static function () {
		$html = utmatra_render_dashboard_view( array( Capabilities::VIEW_REPORTS ) );
		utmatra_assert_true( false !== strpos( $html, 'Or use a tracked short link' ) );
		utmatra_assert_true( false !== strpos( $html, 'Ask someone who manages Utmatra links to create one' ) );
		utmatra_assert_false( strpos( $html, 'Or create a tracked short link' ) );
		utmatra_assert_false( strpos( $html, 'utmatra-onboarding-add' ) );
	},

	'view only user is asked to get untagged tracking turned on' => static function () {
		$html = utmatra_render_dashboard_view( array( Capabilities::VIEW_REPORTS ) );
		utmatra_assert_true( false !== strpos( $html, 'Ask someone who manages Utmatra settings to turn it on' ) );
		utmatra_assert_false( strpos( $html, 'Turn it on in Settings' ) );
	},

	'settings manager without link rights gets the link ask'    => static function () {
		$html = utmatra_render_dashboard_view( array( Capabilities::MANAGE_SETTINGS ) );
		utmatra_assert_true( false !== strpos( $html, 'Ask someone who manages Utmatra links to create one' ) );
		utmatra_assert_true( false !== strpos( $html, 'Turn it on in Settings' ) );
	},

	'link manager gets the create step but the settings ask' => static function () {
		$html = utmatra_render_dashboard_view( array( Capabilities::MANAGE_LINKS ) );
		utmatra_assert_true( false !== strpos( $html, 'Or create a tracked short link' ) );
		utmatra_assert_true( false !== strpos( $html, 'id="utmatra-onboarding-add"' ) );
		utmatra_assert_false( strpos( $html, 'Ask someone who manages Utmatra links' ) );
		utmatra_assert_true( false !== strpos( $html, 'Ask someone who manages Utmatra settings to turn it on' ) );
	},

	'full manager is pointed at Settings'                       => static function () {
		$html = utmatra_render_dashboard_view( array( Capabilities::MANAGE_LINKS, Capabilities::MANAGE_SETTINGS ) );
		utmatra_assert_true( false !== strpos( $html, 'Or create a tracked short link' ) );
		utmatra_assert_true( false !== strpos( $html, 'Turn it on in Settings' ) );
		utmatra_assert_false( strpos( $html, 'Ask someone who manages Utmatra' ) );
	},
);
