<?php
/**
 * Unit tests for PresetsService.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Services\PresetsService;

return array(
	'non-ASCII name gets an id the delete route accepts'   => static function () {
		$GLOBALS['utmatra_test']['options'] = array();

		$result = PresetsService::create( array( 'name' => '日本 Campaign' ) );
		$id     = $result->data()['id'];

		utmatra_assert_same( 201, $result->status() );
		utmatra_assert_same( 1, preg_match( '/^[a-z0-9_-]+$/', $id ) );
		utmatra_assert_true( PresetsService::delete( $id )->is_ok() );
		utmatra_assert_same( array(), get_option( 'utmatra_presets' ) );
	},

	'ASCII name keeps its slug id'                         => static function () {
		$GLOBALS['utmatra_test']['options'] = array();

		utmatra_assert_same( 'spring-promo', PresetsService::create( array( 'name' => 'Spring Promo' ) )->data()['id'] );
	},

	'empty name is rejected'                               => static function () {
		$GLOBALS['utmatra_test']['options'] = array();

		utmatra_assert_same( 400, PresetsService::create( array( 'name' => '   ' ) )->status() );
	},

	'emoji-only name still gets a valid id'                => static function () {
		$GLOBALS['utmatra_test']['options'] = array();

		$result = PresetsService::create( array( 'name' => '🎉' ) );

		utmatra_assert_same( 201, $result->status() );
		utmatra_assert_same( 1, preg_match( '/^[a-z0-9_-]+$/', $result->data()['id'] ) );
	},

	'numeric name can be created and deleted'              => static function () {
		$GLOBALS['utmatra_test']['options'] = array();

		$id = PresetsService::create( array( 'name' => '2024' ) )->data()['id'];

		utmatra_assert_same( '2024', $id );
		utmatra_assert_true( PresetsService::delete( $id )->is_ok() );
	},

	'saving keeps a legacy preset with another name under its new id' => static function () {
		$legacy                             = sanitize_title( '日' );
		$GLOBALS['utmatra_test']['options'] = array(
			'utmatra_presets' => array( $legacy => array( 'name' => '日' ) ),
		);

		$id = PresetsService::create( array( 'name' => '本' ) )->data()['id'];

		utmatra_assert_same( array( '--e6--97--a5', $id ), array_keys( get_option( 'utmatra_presets' ) ) );
	},

	're-saving replaces the legacy percent-encoded entry' => static function () {
		$legacy                             = sanitize_title( '日本 Campaign' );
		$GLOBALS['utmatra_test']['options'] = array(
			'utmatra_presets' => array(
				$legacy        => array( 'name' => '日本 Campaign' ),
				'spring-promo' => array( 'name' => 'Spring Promo' ),
			),
		);

		$id = PresetsService::create( array( 'name' => '日本 Campaign' ) )->data()['id'];

		utmatra_assert_true( $legacy !== $id );
		utmatra_assert_same( array( $id, 'spring-promo' ), array_keys( get_option( 'utmatra_presets' ) ) );
	},

	'hex-literal name and the non-ASCII name it spells keep separate ids' => static function () {
		$GLOBALS['utmatra_test']['options'] = array();

		$hex = str_replace( '%', '', sanitize_title( '日本' ) );
		$cjk = PresetsService::create(
			array(
				'name'       => '日本',
				'utm_source' => 'cjk',
			)
		)->data()['id'];
		$lit = PresetsService::create(
			array(
				'name'       => $hex,
				'utm_source' => 'hex',
			)
		)->data()['id'];

		utmatra_assert_true( $cjk !== $lit );
		utmatra_assert_same( 2, count( PresetsService::all() ) );

		utmatra_assert_true( PresetsService::delete( $lit )->is_ok() );
		$left = PresetsService::all();
		utmatra_assert_same( array( $cjk ), array_column( $left, 'id' ) );
		utmatra_assert_same( 'cjk', $left[0]['utm_source'] );

		utmatra_assert_true( PresetsService::delete( $cjk )->is_ok() );
		utmatra_assert_same( array(), PresetsService::all() );
	},

	'saving a hex-literal name over a legacy encoded id keeps the non-ASCII preset' => static function () {
		$hex                                = str_replace( '%', '', sanitize_title( '日本' ) );
		$GLOBALS['utmatra_test']['options'] = array(
			'utmatra_presets' => array( $hex => array( 'name' => '日本' ) ),
		);

		PresetsService::create( array( 'name' => $hex ) );

		utmatra_assert_same( array( '日本', $hex ), array_column( PresetsService::all(), 'name' ) );
	},

	'non-ASCII ids never match an ASCII slug'               => static function () {
		$GLOBALS['utmatra_test']['options'] = array();

		$id = PresetsService::create( array( 'name' => 'a日' ) )->data()['id'];

		utmatra_assert_same( 1, preg_match( '/^[a-z0-9_-]+$/', $id ) );
		utmatra_assert_true( false !== strpos( $id, '--' ) );
		utmatra_assert_true( false === strpos( PresetsService::create( array( 'name' => 'a -- e6 -- 97' ) )->data()['id'], '--' ) );
	},

	'legacy 1.0.0 and 1.1.0 ids list and delete under the new id' => static function () {
		$GLOBALS['utmatra_test']['options'] = array(
			'utmatra_presets' => array(
				sanitize_title( '日本' )                          => array( 'name' => '日本' ),
				str_replace( '%', '', sanitize_title( '한국' ) ) => array( 'name' => '한국' ),
				'spring-promo'                                    => array( 'name' => 'Spring Promo' ),
			),
		);

		$ids = array_column( PresetsService::all(), 'id' );

		utmatra_assert_same( 'spring-promo', $ids[2] );
		foreach ( $ids as $id ) {
			utmatra_assert_same( 1, preg_match( '/^[a-z0-9_-]+$/', $id ) );
			utmatra_assert_true( PresetsService::delete( $id )->is_ok() );
		}
		utmatra_assert_same( array(), get_option( 'utmatra_presets' ) );
	},

	'a name cut in its id gets a hash suffix; shorter names keep their id' => static function () {
		$short = PresetsService::create( array( 'name' => str_repeat( 'あ', 22 ) ) )->data()['id'];
		$long  = PresetsService::create( array( 'name' => str_repeat( 'あ', 23 ) ) )->data()['id'];

		utmatra_assert_same( str_replace( '%', '--', sanitize_title( str_repeat( 'あ', 22 ) ) ), $short );
		utmatra_assert_same( 1, preg_match( '/^[a-z0-9_-]+_[0-9a-f]{8}$/', $long ) );
		utmatra_assert_same( str_repeat( 'a', 199 ), PresetsService::create( array( 'name' => str_repeat( 'a', 199 ) ) )->data()['id'] );
		utmatra_assert_same( str_repeat( 'a', 200 ) . '_' . substr( md5( str_repeat( 'a', 200 ) ), 0, 8 ), PresetsService::create( array( 'name' => str_repeat( 'a', 200 ) ) )->data()['id'] );
	},

	'two long names sharing a start keep separate presets'        => static function () {
		$prefix = str_repeat( 'あ', 25 );
		$first  = PresetsService::create( array( 'name' => $prefix . 'A', 'utm_source' => 'a' ) )->data()['id'];
		$second = PresetsService::create( array( 'name' => $prefix . 'B', 'utm_source' => 'b' ) )->data()['id'];

		utmatra_assert_true( $first !== $second );
		utmatra_assert_same( array( 'a', 'b' ), array_column( PresetsService::all(), 'utm_source' ) );
		utmatra_assert_true( 1 === preg_match( '/^[a-z0-9_-]+$/', $first ) );
	},

	'an existing long-named preset still lists, re-saves and deletes' => static function () {
		$name                               = str_repeat( 'あ', 25 );
		$GLOBALS['utmatra_test']['options'] = array(
			'utmatra_presets' => array(
				sanitize_title( $name ) => array(
					'name'       => $name,
					'utm_source' => 'old',
				),
			),
		);

		$listed = PresetsService::all();
		utmatra_assert_same( array( $name ), array_column( $listed, 'name' ) );

		$saved = PresetsService::create( array( 'name' => $name, 'utm_source' => 'new' ) );
		utmatra_assert_same( $listed[0]['id'], $saved->data()['id'] );
		utmatra_assert_same( array( 'new' ), array_column( PresetsService::all(), 'utm_source' ) );

		utmatra_assert_true( PresetsService::delete( $listed[0]['id'] )->is_ok() );
		utmatra_assert_same( array(), PresetsService::all() );
	},
);
