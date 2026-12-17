<?php
/**
 * Unit test bootstrap: minimal WordPress stubs plus the classes under test.
 *
 * Only what the tested classes call is stubbed. State lives in
 * $GLOBALS['utmatra_test'] and is reset before every test by
 * utmatra_test_reset().
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Services\Support\OrderKeyStripper;
use Utmatra\Tracking\Tracker;

define( 'ABSPATH', __DIR__ . '/' );
define( 'LOGGED_IN_COOKIE', 'wordpress_logged_in_test' );
define( 'MINUTE_IN_SECONDS', 60 );

/**
 * Reset the stubbed WordPress state.
 *
 * @since 1.1.0
 *
 * @return void
 */
function utmatra_test_reset(): void {
	$GLOBALS['utmatra_test'] = array(
		'options'    => array(),
		'caps'       => array(),
		'filters'    => array(),
		'applied'    => array(),
		'actions'    => array(),
		'categories' => array(),
		'abilities'  => array(),
		'routes'     => array(),
		'did_actions' => array(),
		'queries'    => array(),
		'db_rows'    => array(),
		'db_var'     => '0',
		'logged_in'           => false,
		'role_caps_refreshed' => 0,
		'role_caps_seen'      => array(),
		'lock_var'   => '1',
		'cache_deleted' => array(),
		'rewrite_rules' => array(),
		'roles'      => array(
			'administrator' => array( 'manage_options' => true ),
			'editor'        => array( 'edit_posts' => true ),
		),
	);
	utmatra_test_reset_order_key_prefixes();
	utmatra_test_reset_rest_cookie_user();
}

/**
 * Forget the order key prefixes OrderKeyStripper worked out, so each test
 * reads the order key filter afresh.
 *
 * @since 1.1.0
 *
 * @return void
 */
function utmatra_test_reset_order_key_prefixes(): void {
	if ( ! class_exists( OrderKeyStripper::class, false ) ) {
		return;
	}
	( static function () {
		self::$prefixes = null;
	} )->bindTo( null, OrderKeyStripper::class )();
}
/**
 * Forget the user id Tracker resolved from the logged-in cookie, and drop
 * that cookie, so each test resolves it afresh.
 *
 * @since 1.1.0
 *
 * @return void
 */
function utmatra_test_reset_rest_cookie_user(): void {
	unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
	if ( ! class_exists( Tracker::class, false ) ) {
		return;
	}
	( static function () {
		self::$rest_cookie_user_id = null;
	} )->bindTo( null, Tracker::class )();
}
utmatra_test_reset();

if ( ! function_exists( 'add_rewrite_rule' ) ) {
	/**
	 * Stub of add_rewrite_rule(): records the rule.
	 *
	 * @since 1.1.0
	 *
	 * @param string $regex    Rule regex.
	 * @param string $query    Query string it maps to.
	 * @param string $after    Ignored.
	 *
	 * @return void
	 */
	function add_rewrite_rule( $regex, $query, $after = 'bottom' ) {
		$GLOBALS['utmatra_test']['rewrite_rules'][ $regex ] = $query;
	}
}

/**
 * Stub of add_filter().
 *
 * @since 1.1.0
 *
 * @param string   $hook     Hook name.
 * @param callable $callback Callback.
 * @param int      $priority Ignored.
 * @param int      $args     Ignored.
 *
 * @return true
 */
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['utmatra_test']['filters'][ $hook ][] = $callback;
	return true;
}

/**
 * Stub of add_action(); records the hook and callback.
 *
 * @since 1.1.0
 *
 * @param string   $hook     Hook name.
 * @param callable $callback Callback.
 * @param int      $priority Ignored.
 * @param int      $args     Ignored.
 *
 * @return true
 */
function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['utmatra_test']['actions'][ $hook ][] = $callback;
	return true;
}

/**
 * Stub of has_filter(); whether a callback is hooked.
 *
 * @since 1.1.0
 *
 * @param string $hook Hook name.
 *
 * @return bool
 */
function has_filter( $hook ) {
	return ! empty( $GLOBALS['utmatra_test']['filters'][ $hook ] );
}

/**
 * Stub of apply_filters().
 *
 * @since 1.1.0
 *
 * @param string $hook  Hook name.
 * @param mixed  $value Value to filter.
 * @param mixed  ...$args Extra arguments.
 *
 * @return mixed
 */
function apply_filters( $hook, $value, ...$args ) {
	$GLOBALS['utmatra_test']['applied'][] = $hook;
	foreach ( $GLOBALS['utmatra_test']['filters'][ $hook ] ?? array() as $callback ) {
		$value = $callback( $value, ...$args );
	}
	return $value;
}

/**
 * Stub of get_option().
 *
 * @since 1.1.0
 *
 * @param string $name    Option name.
 * @param mixed  $default Default value.
 *
 * @return mixed
 */
function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['utmatra_test']['options'] ) ? $GLOBALS['utmatra_test']['options'][ $name ] : $default;
}

/**
 * Stub of current_user_can(); true for capabilities in the test state.
 *
 * @since 1.1.0
 *
 * @param string $cap Capability.
 *
 * @return bool
 */
function current_user_can( $cap ) {
	return in_array( $cap, $GLOBALS['utmatra_test']['caps'], true );
}

/**
 * Stub of wp_validate_auth_cookie(); the test state's `cookie_user`, else false.
 *
 * Counts its calls in the test state's `cookie_checks`.
 *
 * @since 1.1.0
 *
 * @param string $cookie Cookie value (unused).
 * @param string $scheme Cookie scheme (unused).
 *
 * @return int|false
 */
function wp_validate_auth_cookie( $cookie = '', $scheme = '' ) {
	$GLOBALS['utmatra_test']['cookie_checks'] = ( $GLOBALS['utmatra_test']['cookie_checks'] ?? 0 ) + 1;
	return $GLOBALS['utmatra_test']['cookie_user'] ?? false;
}

/**
 * Stub of wp_is_serving_rest_request(); the test state's `rest` flag.
 *
 * @since 1.1.0
 *
 * @return bool
 */
function wp_is_serving_rest_request() {
	return ! empty( $GLOBALS['utmatra_test']['rest'] );
}

/**
 * Stub of user_can(); checks the test state's capabilities.
 *
 * @since 1.1.0
 *
 * @param int    $user User id (unused).
 * @param string $cap  Capability.
 *
 * @return bool
 */
function user_can( $user, $cap ) {
	return in_array( $cap, $GLOBALS['utmatra_test']['caps'], true );
}

/**
 * Stub of update_option().
 *
 * @since 1.1.0
 *
 * @param string $name  Option name.
 * @param mixed  $value Option value.
 *
 * @return true
 */
function update_option( $name, $value ) {
	$GLOBALS['utmatra_test']['options'][ $name ] = $value;
	return true;
}

/**
 * Stub of delete_option().
 *
 * @since 1.1.0
 *
 * @param string $name Option name.
 *
 * @return true
 */
function delete_option( $name ) {
	unset( $GLOBALS['utmatra_test']['options'][ $name ] );
	return true;
}

/**
 * Stub of get_role(); roles live in the test state.
 *
 * @since 1.1.0
 *
 * @param string $name Role name.
 *
 * @return Utmatra_Test_Role|null
 */
function get_role( $name ) {
	return isset( $GLOBALS['utmatra_test']['roles'][ $name ] ) ? new Utmatra_Test_Role( $name ) : null;
}

/**
 * Stub of wp_roles(); exposes every test role as `role_objects`.
 *
 * @since 1.1.0
 *
 * @return object
 */
function wp_roles() {
	$roles = array();
	foreach ( array_keys( $GLOBALS['utmatra_test']['roles'] ) as $name ) {
		$roles[ $name ] = new Utmatra_Test_Role( $name );
	}
	return (object) array( 'role_objects' => $roles );
}

/**
 * Minimal WP_Role whose capabilities are stored in the test state.
 *
 * @since 1.1.0
 */
class Utmatra_Test_Role {

	/**
	 * Role name.
	 *
	 * @var string
	 */
	public $name;

	/**
	 * Capability => grant, as read when the role was fetched.
	 *
	 * @var array<string, bool>
	 */
	public $capabilities;

	/**
	 * Load a role from the test state.
	 *
	 * @since 1.1.0
	 *
	 * @param string $name Role name.
	 */
	public function __construct( $name ) {
		$this->name         = $name;
		$this->capabilities = $GLOBALS['utmatra_test']['roles'][ $name ];
	}

	/**
	 * Grant a capability.
	 *
	 * @since 1.1.0
	 *
	 * @param string $cap Capability.
	 *
	 * @return void
	 */
	public function add_cap( $cap ) {
		$GLOBALS['utmatra_test']['roles'][ $this->name ][ $cap ] = true;
		$this->capabilities[ $cap ]                              = true;
	}

	/**
	 * Remove a capability.
	 *
	 * @since 1.1.0
	 *
	 * @param string $cap Capability.
	 *
	 * @return void
	 */
	public function remove_cap( $cap ) {
		unset( $GLOBALS['utmatra_test']['roles'][ $this->name ][ $cap ], $this->capabilities[ $cap ] );
	}
}

/**
 * Stub of register_rest_route(); records each method's endpoint by "METHOD route".
 *
 * @since 1.1.0
 *
 * @param string $route_namespace Route namespace.
 * @param string $route           Route pattern.
 * @param array  $args            One endpoint, or a list of endpoints.
 *
 * @return true
 */
function register_rest_route( $route_namespace, $route, $args ) {
	$endpoints = isset( $args['methods'] ) ? array( $args ) : $args;
	foreach ( $endpoints as $endpoint ) {
		$GLOBALS['utmatra_test']['routes'][ $endpoint['methods'] . ' /' . $route_namespace . $route ] = $endpoint;
	}
	return true;
}

/**
 * Stub of __(); returns the text untranslated.
 *
 * @since 1.1.0
 *
 * @param string $text   Text.
 * @param string $domain Text domain.
 *
 * @return string
 */
function __( $text, $domain = 'default' ) {
	return $text;
}

/**
 * Stub of wp_register_ability_category(); records the call.
 *
 * @since 1.1.0
 *
 * @param string $slug Category slug.
 * @param array  $args Category arguments.
 *
 * @return null
 */
function wp_register_ability_category( $slug, $args ) {
	$GLOBALS['utmatra_test']['categories'][ $slug ] = $args;
	return null;
}

/**
 * Stub of wp_register_ability(); records the call.
 *
 * @since 1.1.0
 *
 * @param string $name Ability name.
 * @param array  $args Ability arguments.
 *
 * @return null
 */
function wp_register_ability( $name, $args ) {
	$GLOBALS['utmatra_test']['abilities'][ $name ] = $args;
	return null;
}

if ( ! function_exists( 'sanitize_key' ) ) {
	/**
	 * Stub of sanitize_key().
	 *
	 * @since 1.1.0
	 *
	 * @param string $key Key.
	 *
	 * @return string
	 */
	function sanitize_key( $key ) {
		return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}

if ( ! function_exists( 'sanitize_title' ) ) {
	/**
	 * Stub of sanitize_title(): lowercases, percent-encodes non-ASCII bytes
	 * and cuts the result at 200 characters, never inside a character, the
	 * way utf8_uri_encode() does, dashes everything else and collapses dash
	 * runs.
	 *
	 * @since 1.1.0
	 *
	 * @param string $title Title.
	 *
	 * @return string
	 */
	function sanitize_title( $title ) {
		$encoded = '';
		foreach ( mb_str_split( strtolower( trim( (string) $title ) ) ) as $char ) {
			$char = strlen( $char ) > 1 ? '%' . implode( '%', str_split( bin2hex( $char ), 2 ) ) : $char;
			if ( strlen( $encoded . $char ) > 200 ) {
				break;
			}
			$encoded .= $char;
		}
		$title = $encoded;
		$title = (string) preg_replace( '/[^%a-z0-9_\-]+/', '-', $title );
		$title = (string) preg_replace( '/-+/', '-', $title );
		return trim( $title, '-' );
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	/**
	 * Minimal WP_REST_Request: parameters and headers.
	 *
	 * @since 1.1.0
	 */
	class WP_REST_Request {

		/**
		 * Parameters.
		 *
		 * @var array<string, mixed>
		 */
		private $params = array();

		/**
		 * Headers, keyed by canonical name (see canonicalize_header_name()).
		 *
		 * @var array<string, string>
		 */
		private $headers = array();

		/**
		 * Whether a parameter is set, even to null.
		 *
		 * @since 1.1.0
		 *
		 * @param string $key Parameter name.
		 *
		 * @return bool
		 */
		public function has_param( $key ) {
			return array_key_exists( $key, $this->params );
		}

		/**
		 * Set a header.
		 *
		 * @since 1.1.0
		 *
		 * @param string $key   Header name.
		 * @param string $value Header value.
		 *
		 * @return void
		 */
		public function set_header( $key, $value ) {
			$this->headers[ self::canonicalize_header_name( $key ) ] = $value;
		}

		/**
		 * Get a header; null when absent.
		 *
		 * @since 1.1.0
		 *
		 * @param string $key Header name.
		 *
		 * @return string|null
		 */
		public function get_header( $key ) {
			return $this->headers[ self::canonicalize_header_name( $key ) ] ?? null;
		}

		/**
		 * Canonical header name, as WordPress stores it: lowercase, dashes as underscores.
		 *
		 * @since 1.1.0
		 *
		 * @param string $key Header name.
		 *
		 * @return string
		 */
		public static function canonicalize_header_name( $key ) {
			return str_replace( '-', '_', strtolower( $key ) );
		}

		/**
		 * Set a parameter.
		 *
		 * @since 1.1.0
		 *
		 * @param string $key   Parameter name.
		 * @param mixed  $value Parameter value.
		 *
		 * @return void
		 */
		public function set_param( $key, $value ) {
			$this->params[ $key ] = $value;
		}

		/**
		 * Get a parameter; null when absent.
		 *
		 * @since 1.1.0
		 *
		 * @param string $key Parameter name.
		 *
		 * @return mixed
		 */
		public function get_param( $key ) {
			return $this->params[ $key ] ?? null;
		}
	}
}

/**
 * Stub of wp_parse_url(); parse_url() without the PHP < 5.4.7 fixes.
 *
 * @since 1.1.0
 *
 * @param string $url       URL.
 * @param int    $component Component, or -1 for all.
 *
 * @return mixed
 */
function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
}

/**
 * Stub of wp_parse_str(); parse_str() without the filter.
 *
 * @since 1.1.0
 *
 * @param string $input_string Query string.
 * @param array  $result       Receives the parsed variables.
 *
 * @return void
 */
function wp_parse_str( $input_string, &$result ) {
	parse_str( (string) $input_string, $result );
}

/**
 * Stub of sanitize_text_field(); strips tags and trims.
 *
 * @since 1.1.0
 *
 * @param string $value Value.
 *
 * @return string
 */
function sanitize_text_field( $value ) {
	return trim( strip_tags( (string) $value ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
}

/**
 * Stub of wp_verify_nonce(); only `valid-nonce` for the `wp_rest` action verifies.
 *
 * @since 1.1.0
 *
 * @param string $nonce  Nonce.
 * @param string $action Action the nonce was created for.
 *
 * @return int|false 1 when valid, false otherwise.
 */
function wp_verify_nonce( $nonce, $action = -1 ) {
	return 'valid-nonce' === $nonce && 'wp_rest' === $action ? 1 : false;
}

/**
 * Stub of do_action(); records each call's arguments under `did_actions`.
 *
 * @since 1.1.0
 *
 * @param string $hook    Hook name.
 * @param mixed  ...$args Arguments.
 *
 * @return void
 */
function do_action( $hook, ...$args ) {
	$GLOBALS['utmatra_test']['did_actions'][ $hook ][] = $args;
}

/**
 * Stub of get_current_user_id(); 7 unless the test state sets `user_id`.
 *
 * @since 1.1.0
 *
 * @return int
 */
function get_current_user_id() {
	return $GLOBALS['utmatra_test']['user_id'] ?? 7;
}

/**
 * Stub of is_user_logged_in(); reads the test state.
 *
 * @since 1.1.0
 *
 * @return bool
 */
function is_user_logged_in() {
	return $GLOBALS['utmatra_test']['logged_in'];
}

/**
 * Stub of wp_get_current_user(); counts get_role_caps() calls.
 *
 * @since 1.1.0
 *
 * @return Utmatra_Test_User
 */
function wp_get_current_user() {
	return new Utmatra_Test_User();
}

/**
 * Minimal WP_User that records capability refreshes in the test state.
 *
 * @since 1.1.0
 */
class Utmatra_Test_User {

	/**
	 * Stub of WP_User::get_role_caps(); records the administrator caps it
	 * would read, so tests can tell a refresh ran after the grant.
	 *
	 * @since 1.1.0
	 *
	 * @return array
	 */
	public function get_role_caps() {
		++$GLOBALS['utmatra_test']['role_caps_refreshed'];
		$GLOBALS['utmatra_test']['role_caps_seen'] = $GLOBALS['utmatra_test']['roles']['administrator'] ?? array();
		return $GLOBALS['utmatra_test']['role_caps_seen'];
	}
}

/**
 * Minimal WP: the public query vars Tracker reserves.
 *
 * @since 1.1.0
 */
class WP {

	/**
	 * Public query variables.
	 *
	 * @var string[]
	 */
	public $public_query_vars = array( 'p', 'page', 's' );
}

/**
 * Minimal WP_Error.
 *
 * @since 1.1.0
 */
class WP_Error {

	/**
	 * Error code.
	 *
	 * @var string
	 */
	public $code;

	/**
	 * Error message.
	 *
	 * @var string
	 */
	public $message;

	/**
	 * Error data.
	 *
	 * @var mixed
	 */
	public $data;

	/**
	 * Constructor.
	 *
	 * @since 1.1.0
	 *
	 * @param string $code    Error code.
	 * @param string $message Error message.
	 * @param mixed  $data    Error data.
	 */
	public function __construct( $code = '', $message = '', $data = '' ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}

	/**
	 * Error code.
	 *
	 * @since 1.1.0
	 *
	 * @return string
	 */
	public function get_error_code() {
		return $this->code;
	}

	/**
	 * Error message.
	 *
	 * @since 1.1.0
	 *
	 * @return string
	 */
	public function get_error_message() {
		return $this->message;
	}

	/**
	 * Error data.
	 *
	 * @since 1.1.0
	 *
	 * @return mixed
	 */
	public function get_error_data() {
		return $this->data;
	}
}

/**
 * Minimal WP_REST_Response.
 *
 * @since 1.1.0
 */
class WP_REST_Response {

	/**
	 * Response data.
	 *
	 * @var mixed
	 */
	private $data;

	/**
	 * HTTP status.
	 *
	 * @var int
	 */
	private $status;

	/**
	 * Constructor.
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $data   Response data.
	 * @param int   $status HTTP status.
	 */
	public function __construct( $data = null, $status = 200 ) {
		$this->data   = $data;
		$this->status = $status;
	}

	/**
	 * Response data.
	 *
	 * @since 1.1.0
	 *
	 * @return mixed
	 */
	public function get_data() {
		return $this->data;
	}

	/**
	 * HTTP status.
	 *
	 * @since 1.1.0
	 *
	 * @return int
	 */
	public function get_status() {
		return $this->status;
	}
}

/**
 * Minimal $wpdb: prepare() quotes %s and casts %d like wpdb does; the
 * read methods record each query in the `queries` test state.
 *
 * @since 1.1.0
 */
class Utmatra_Test_Wpdb {

	/**
	 * Table prefix.
	 *
	 * @since 1.1.0
	 *
	 * @var string
	 */
	public $prefix = 'wp_';

	/**
	 * Database name.
	 *
	 * @since 1.1.0
	 *
	 * @var string
	 */
	public $dbname = 'wordpress';

	/**
	 * Options table.
	 *
	 * @since 1.1.0
	 *
	 * @var string
	 */
	public $options = 'wp_options';

	/**
	 * Substitute the placeholders.
	 *
	 * @since 1.1.0
	 *
	 * @param string $query Query with %s / %d placeholders.
	 * @param mixed  ...$args Values.
	 *
	 * @return string
	 */
	public function prepare( $query, ...$args ) {
		return (string) preg_replace_callback(
			'/%([sd])/',
			static function ( $match ) use ( &$args ) {
				$value = array_shift( $args );
				return 'd' === $match[1] ? (string) (int) $value : "'" . addslashes( (string) $value ) . "'";
			},
			$query
		);
	}

	/**
	 * Record the query and return the `db_rows` test state (no rows by default).
	 *
	 * When the `db_results` test state holds a callable, the rows it returns
	 * for the query are returned instead.
	 *
	 * @since 1.1.0
	 *
	 * @param string $query  SQL.
	 * @param string $output Ignored.
	 *
	 * @return array
	 */
	public function get_results( $query, $output = 'OBJECT' ) {
		$GLOBALS['utmatra_test']['queries'][] = $query;
		if ( isset( $GLOBALS['utmatra_test']['db_results'] ) ) {
			return ( $GLOBALS['utmatra_test']['db_results'] )( $query );
		}
		return $GLOBALS['utmatra_test']['db_rows'];
	}

	/**
	 * Record the query and return the `db_var` test state (a zero count by default).
	 *
	 * A GET_LOCK query returns the `lock_var` test state instead (acquired by default).
	 *
	 * @since 1.1.0
	 *
	 * @param string $query SQL.
	 *
	 * @return mixed
	 */
	public function get_var( $query ) {
		$GLOBALS['utmatra_test']['queries'][] = $query;
		if ( 0 === strpos( $query, 'SELECT GET_LOCK(' ) ) {
			return $GLOBALS['utmatra_test']['lock_var'];
		}
		return $GLOBALS['utmatra_test']['db_var'];
	}

	/**
	 * Record the query; return the `db_col` test state (no values by default).
	 *
	 * @since 1.1.0
	 *
	 * @param string $query SQL.
	 *
	 * @return array
	 */
	public function get_col( $query ) {
		$GLOBALS['utmatra_test']['queries'][] = $query;
		return $GLOBALS['utmatra_test']['db_col'] ?? array();
	}

	/**
	 * Record the row in the `inserted` test state.
	 *
	 * @since 1.1.0
	 *
	 * @param string $table   Table name.
	 * @param array  $data    Row.
	 * @param array  $formats Ignored.
	 *
	 * @return int One row inserted.
	 */
	public function insert( $table, $data, $formats = array() ) {
		$GLOBALS['utmatra_test']['inserted'][] = $data;
		return 1;
	}
}
$GLOBALS['wpdb'] = new Utmatra_Test_Wpdb();

define( 'ARRAY_A', 'ARRAY_A' );

/**
 * The lock queries recorded in the test state.
 *
 * @since 1.1.0
 *
 * @return string[]
 */
function utmatra_test_lock_queries(): array {
	return array_values(
		array_filter(
			$GLOBALS['utmatra_test']['queries'],
			static function ( $query ) {
				return false !== strpos( $query, '_LOCK(' );
			}
		)
	);
}

/**
 * Stub of wp_cache_delete(); records the group and key.
 *
 * Calls the `on_cache_delete` test state callable, when set, with the
 * group and key, so a test can change stored options the moment a lock
 * drops the cache.
 *
 * @since 1.1.0
 *
 * @param string $key   Cache key.
 * @param string $group Cache group.
 *
 * @return bool
 */
function wp_cache_delete( $key, $group = '' ) {
	$GLOBALS['utmatra_test']['cache_deleted'][] = $group . ':' . $key;
	if ( isset( $GLOBALS['utmatra_test']['on_cache_delete'] ) ) {
		( $GLOBALS['utmatra_test']['on_cache_delete'] )( $group, $key );
	}
	return true;
}

/**
 * Stub of wp_timezone(); the site runs on UTC.
 *
 * @since 1.1.0
 *
 * @return DateTimeZone
 */
function wp_timezone() {
	return new DateTimeZone( 'UTC' );
}

/**
 * Stub of esc_sql().
 *
 * @since 1.1.0
 *
 * @param string $value Value.
 *
 * @return string
 */
function esc_sql( $value ) {
	return addslashes( (string) $value );
}

/**
 * Stub of home_url().
 *
 * @since 1.1.0
 *
 * @return string
 */
function home_url() {
	return 'https://example.test';
}

/**
 * Stub of esc_url_raw(); keeps a URL whose scheme is allowed, else returns ''.
 *
 * @since 1.1.0
 *
 * @param string   $url       URL.
 * @param string[] $protocols Allowed schemes.
 *
 * @return string
 */
function esc_url_raw( $url, $protocols = array( 'http', 'https' ) ) {
	return in_array( (string) wp_parse_url( $url, PHP_URL_SCHEME ), $protocols, true ) ? $url : '';
}

/**
 * Stub of add_query_arg() for a single key and value.
 *
 * @since 1.1.0
 *
 * @param string $key   Query key.
 * @param string $value Query value.
 * @param string $url   URL.
 *
 * @return string
 */
function add_query_arg( $key, $value, $url ) {
	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $key . '=' . $value;
}

/**
 * Stub of absint().
 *
 * @since 1.1.0
 *
 * @param mixed $value Value.
 *
 * @return int
 */
function absint( $value ) {
	return abs( (int) $value );
}

/**
 * Stub of rest_sanitize_boolean().
 *
 * @since 1.1.0
 *
 * @param bool|string $value Value.
 *
 * @return bool
 */
function rest_sanitize_boolean( $value ) {
	if ( is_string( $value ) ) {
		$value = strtolower( $value );
		if ( in_array( $value, array( 'false', '0' ), true ) ) {
			$value = false;
		}
	}

	return (bool) $value;
}

/**
 * Stub of rest_sanitize_value_from_schema(): object, boolean, integer and
 * string types only.
 *
 * @since 1.1.0
 *
 * @param mixed                $value Value.
 * @param array<string, mixed> $args  Schema.
 * @param string               $param Ignored.
 *
 * @return mixed
 */
function rest_sanitize_value_from_schema( $value, $args, $param = '' ) {
	switch ( $args['type'] ?? '' ) {
		case 'object':
			$value = (array) $value;
			foreach ( $value as $property => $v ) {
				if ( isset( $args['properties'][ $property ] ) ) {
					$value[ $property ] = rest_sanitize_value_from_schema( $v, $args['properties'][ $property ], $param );
				} elseif ( isset( $args['additionalProperties'] ) && false === $args['additionalProperties'] ) {
					unset( $value[ $property ] );
				}
			}
			return $value;
		case 'boolean':
			return rest_sanitize_boolean( $value );
		case 'integer':
			return (int) $value;
		case 'string':
			return (string) $value;
	}

	return $value;
}

/**
 * Stub of get_transient(); reads `transients` in the test state.
 *
 * @since 1.1.0
 *
 * @param string $transient Transient name.
 *
 * @return mixed The stored value, or false when none.
 */
function get_transient( $transient ) {
	return $GLOBALS['utmatra_test']['transients'][ $transient ] ?? false;
}

/**
 * Stub of set_transient(); stores the value under `transients` (no expiry).
 *
 * @since 1.1.0
 *
 * @param string $transient  Transient name.
 * @param mixed  $value      Value.
 * @param int    $expiration Ignored.
 *
 * @return true
 */
function set_transient( $transient, $value, $expiration = 0 ) {
	$GLOBALS['utmatra_test']['transients'][ $transient ] = $value;
	return true;
}

/**
 * Stub of delete_transient(); removes the value from `transients`.
 *
 * @since 1.1.0
 *
 * @param string $transient Transient name.
 *
 * @return true
 */
function delete_transient( $transient ) {
	unset( $GLOBALS['utmatra_test']['transients'][ $transient ] );
	return true;
}

/**
 * Stub of _n().
 *
 * @since 1.1.0
 *
 * @param string $single Singular text.
 * @param string $plural Plural text.
 * @param int    $number Count.
 * @param string $domain Ignored.
 *
 * @return string
 */
function _n( $single, $plural, $number, $domain = 'default' ) {
	return 1 === (int) $number ? $single : $plural;
}

/**
 * Stub of wp_json_encode().
 *
 * @since 1.1.0
 *
 * @param mixed $data  Data.
 * @param int   $flags JSON flags.
 *
 * @return string|false
 */
function wp_json_encode( $data, $flags = 0 ) {
	return json_encode( $data, $flags ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- the stub of the wrapper itself.
}

/**
 * Stub of wp_http_validate_url(); refuses the URL while the `url_refused` test state is true.
 *
 * @since 1.1.0
 *
 * @param string $url URL.
 *
 * @return string|false
 */
function wp_http_validate_url( $url ) {
	return empty( $GLOBALS['utmatra_test']['url_refused'] ) ? $url : false;
}

/**
 * Stub of wp_safe_remote_post(); records each request under `http` and answers the `http_code` test state (200 by default).
 *
 * @since 1.1.0
 *
 * @param string               $url  URL.
 * @param array<string, mixed> $args Request arguments.
 *
 * @return array<string, mixed>
 */
function wp_safe_remote_post( $url, $args = array() ) {
	$GLOBALS['utmatra_test']['http'][] = array(
		'url'  => $url,
		'args' => $args,
	);
	return array(
		'response' => array( 'code' => $GLOBALS['utmatra_test']['http_code'] ?? 200 ),
		'body'     => '',
	);
}

/**
 * Stub of wp_strip_all_tags().
 *
 * @since 1.1.0
 *
 * @param string $text Text.
 *
 * @return string
 */
function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

/**
 * Stub of is_wp_error().
 *
 * @since 1.1.0
 *
 * @param mixed $thing Value.
 *
 * @return bool
 */
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

/**
 * Stub of wp_remote_retrieve_response_code().
 *
 * @since 1.1.0
 *
 * @param array<string, mixed> $response Response.
 *
 * @return int
 */
function wp_remote_retrieve_response_code( $response ) {
	return (int) ( $response['response']['code'] ?? 0 );
}

/**
 * Stub of wp_remote_retrieve_body().
 *
 * @since 1.1.0
 *
 * @param array<string, mixed> $response Response.
 *
 * @return string
 */
function wp_remote_retrieve_body( $response ) {
	return (string) ( $response['body'] ?? '' );
}

/**
 * Stub of is_email().
 *
 * @since 1.1.0
 *
 * @param string $email Candidate address.
 *
 * @return string|false
 */
function is_email( $email ) {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : false;
}

/**
 * Stub of remove_accents(); returns the text unchanged.
 *
 * @since 1.1.0
 *
 * @param string $text Text.
 *
 * @return string
 */
function remove_accents( $text ) {
	return $text;
}

/**
 * Stub of rest_url().
 *
 * @since 1.1.0
 *
 * @param string $path REST route path.
 *
 * @return string
 */
function rest_url( $path = '' ) {
	return 'https://example.com/wp-json/' . ltrim( $path, '/' );
}

/**
 * Stub of is_ssl().
 *
 * @since 1.1.0
 *
 * @return bool
 */
function is_ssl() {
	return true;
}

// Escaping and template stubs so the dashboard view can be rendered.
define( 'UTMATRA_URL', 'https://example.com/wp-content/plugins/utmatra-utm-attribution-and-tracking/' );

/**
 * Stub of esc_html().
 *
 * @since 1.1.0
 *
 * @param string $text Text.
 *
 * @return string
 */
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

/**
 * Stub of esc_attr().
 *
 * @since 1.1.0
 *
 * @param string $text Text.
 *
 * @return string
 */
function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

/**
 * Stub of esc_html__().
 *
 * @since 1.1.0
 *
 * @param string $text   Text.
 * @param string $domain Text domain.
 *
 * @return string
 */
function esc_html__( $text, $domain = 'default' ) {
	return esc_html( __( $text, $domain ) );
}

/**
 * Stub of esc_html_e().
 *
 * @since 1.1.0
 *
 * @param string $text   Text.
 * @param string $domain Text domain.
 *
 * @return void
 */
function esc_html_e( $text, $domain = 'default' ) {
	echo esc_html__( $text, $domain ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the stub above.
}

/**
 * Stub of esc_attr_e().
 *
 * @since 1.1.0
 *
 * @param string $text   Text.
 * @param string $domain Text domain.
 *
 * @return void
 */
function esc_attr_e( $text, $domain = 'default' ) {
	echo esc_attr( __( $text, $domain ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the stub above.
}

/**
 * Stub of esc_url().
 *
 * @since 1.1.0
 *
 * @param string $url URL.
 *
 * @return string
 */
function esc_url( $url ) {
	return esc_attr( $url );
}

/**
 * Stub of wp_kses(); returns the content unchanged.
 *
 * @since 1.1.0
 *
 * @param string $content Content.
 * @param mixed  $allowed Ignored.
 *
 * @return string
 */
function wp_kses( $content, $allowed ) {
	return $content;
}

/**
 * Stub of admin_url().
 *
 * @since 1.1.0
 *
 * @param string $path Path.
 *
 * @return string
 */
function admin_url( $path = '' ) {
	return 'https://example.com/wp-admin/' . ltrim( $path, '/' );
}

/**
 * Stub of disabled().
 *
 * @since 1.1.0
 *
 * @param mixed $disabled Whether to print the attribute.
 *
 * @return string
 */
function disabled( $disabled ) {
	$attr = $disabled ? " disabled='disabled'" : '';
	echo $attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute.
	return $attr;
}

/**
 * Stub of wp_add_inline_script(); prints nothing.
 *
 * @since 1.1.0
 *
 * @param string $handle   Script handle.
 * @param string $data     Script.
 * @param string $position Ignored.
 *
 * @return bool
 */
function wp_add_inline_script( $handle, $data, $position = 'after' ) {
	return true;
}

/**
 * Stub of wp_unslash(); strips slashes from a string.
 *
 * @since 1.1.0
 *
 * @param string|array $value Value.
 *
 * @return string|array
 */
function wp_unslash( $value ) {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}

/**
 * Stub of wp_is_uuid(); checks the UUID v4 shape.
 *
 * @since 1.1.0
 *
 * @param mixed    $uuid    Value.
 * @param int|null $version Ignored; only v4 is checked.
 *
 * @return bool
 */
function wp_is_uuid( $uuid, $version = null ) {
	return is_string( $uuid ) && 1 === preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid );
}

/**
 * Stub of current_time(); the current UTC time in MySQL format.
 *
 * @since 1.1.0
 *
 * @param string $type Ignored.
 * @param bool   $gmt  Ignored.
 *
 * @return string
 */
function current_time( $type, $gmt = false ) {
	return gmdate( 'Y-m-d H:i:s' );
}

$utmatra_src = dirname( __DIR__, 2 ) . '/src/';
require_once $utmatra_src . 'Tracking/Attribution.php';
require_once $utmatra_src . 'Tracking/Tracker.php';
require_once $utmatra_src . 'Tracking/LinkManager.php';
require_once $utmatra_src . 'Tracking/Rewrites.php';
require_once $utmatra_src . 'Reports/ConversionWebhook.php';
require_once $utmatra_src . 'Insights/LeadAction.php';
require_once $utmatra_src . 'Capabilities.php';
require_once $utmatra_src . 'Integrations/WooCommerceAdminAccess.php';
require_once $utmatra_src . 'Services/Support/Result.php';
require_once $utmatra_src . 'Services/Support/ResultAdapter.php';
require_once $utmatra_src . 'Services/Support/DateRange.php';
require_once $utmatra_src . 'Services/Support/InputValue.php';
require_once $utmatra_src . 'Services/Support/OptionLock.php';
require_once $utmatra_src . 'Services/Support/UtmNormalizer.php';
require_once $utmatra_src . 'Services/Support/OrderKeyStripper.php';
require_once $utmatra_src . 'Services/Support/EventRow.php';
require_once $utmatra_src . 'Services/LinkValidator.php';
require_once $utmatra_src . 'Services/PresetsService.php';
require_once $utmatra_src . 'Services/LinksService.php';
require_once $utmatra_src . 'Rest/CollectController.php';
require_once $utmatra_src . 'Rest/Controllers/RequestInput.php';
require_once $utmatra_src . 'Rest/Controllers/RouteArgs.php';
require_once $utmatra_src . 'Rest/Controllers/LinksController.php';
require_once $utmatra_src . 'Rest/Controllers/PresetsController.php';
require_once $utmatra_src . 'Services/SettingsService.php';
require_once $utmatra_src . 'Rest/Controllers/SettingsController.php';
require_once $utmatra_src . 'DB/Schema.php';
require_once $utmatra_src . 'Tracking/TrafficSource.php';
require_once $utmatra_src . 'Services/StatsBreakdowns.php';
require_once $utmatra_src . 'Services/StatsService.php';
require_once $utmatra_src . 'Rest/Controllers/StatsController.php';
require_once $utmatra_src . 'Services/EventsService.php';
require_once $utmatra_src . 'Services/EventsExportService.php';
require_once $utmatra_src . 'Rest/Controllers/EventsController.php';
require_once $utmatra_src . 'Services/NotificationsService.php';
require_once $utmatra_src . 'Rest/Controllers/NotificationsController.php';
require_once $utmatra_src . 'Services/DiagnosticsService.php';
require_once $utmatra_src . 'Rest/Controllers/DiagnosticsController.php';
require_once $utmatra_src . 'Services/JourneysService.php';
require_once $utmatra_src . 'Rest/Controllers/JourneysController.php';
require_once $utmatra_src . 'Abilities/AbilityDefinition.php';
require_once $utmatra_src . 'Abilities/EventSchema.php';
require_once $utmatra_src . 'Abilities/OptIn.php';
require_once $utmatra_src . 'Abilities/SettingsSchema.php';
require_once $utmatra_src . 'Abilities/LinkAbilities.php';
require_once $utmatra_src . 'Abilities/AbilitiesRegistrar.php';
require_once $utmatra_src . 'Admin/RestController.php';
require_once $utmatra_src . 'Admin/DashboardWidget.php';
require_once $utmatra_src . 'Plugin.php';
