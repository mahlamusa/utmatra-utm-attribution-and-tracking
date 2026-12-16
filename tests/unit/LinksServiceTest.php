<?php
/**
 * Unit tests for LinksService writes under the links option lock.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Tests
 */

use Utmatra\Services\LinksService;
use Utmatra\Tracking\Rewrites;

return array(
	'creating the same slug twice returns 201 then 409' => static function () {
		$input = array(
			'id'          => 'spring',
			'destination' => 'https://example.com/',
		);

		utmatra_assert_same( 201, LinksService::create( $input )->status() );
		$second = LinksService::create( $input );

		utmatra_assert_same( 409, $second->status() );
		utmatra_assert_same( 'utmatra_link_exists', $second->code() );
		utmatra_assert_same( array( 'spring' ), array_keys( get_option( 'utmatra_links' ) ) );
	},

	'the slug 0 is rejected as invalid, from the id or the label' => static function () {
		foreach ( array( array( 'id' => '0' ), array( 'label' => '0' ) ) as $slug_input ) {
			$result = LinksService::create( $slug_input + array( 'destination' => 'https://example.com/' ) );

			utmatra_assert_same( 400, $result->status() );
			utmatra_assert_same( 'utmatra_invalid_slug', $result->code() );
		}
		utmatra_assert_same( null, get_option( 'utmatra_links', null ) );
	},

	'all-digit slugs other than 0 are still accepted' => static function () {
		utmatra_assert_same( 201, LinksService::create( array( 'id' => '00', 'destination' => 'https://example.com/' ) )->status() );
		utmatra_assert_same( 201, LinksService::create( array( 'id' => '123', 'destination' => 'https://example.com/' ) )->status() );
	},

	'update returns the saved link with its click count and keeps unconfigured custom values' => static function () {
		$GLOBALS['utmatra_test']['options']['utmatra_links'] = array(
			'spring' => array(
				'label'       => 'Spring',
				'destination' => 'https://example.com/',
				'custom'      => array( 'coupon' => 'SAVE10' ),
			),
		);
		$GLOBALS['utmatra_test']['db_var']                   = '7';

		$result = LinksService::update(
			'spring',
			array(
				'label'       => 'Spring sale',
				'destination' => 'https://example.com/sale',
			)
		);

		utmatra_assert_same( 200, $result->status() );
		utmatra_assert_same( 'Spring sale', $result->data()['label'] );
		utmatra_assert_same( 7, $result->data()['clicks'] );
		utmatra_assert_same( array( 'coupon' => 'SAVE10' ), get_option( 'utmatra_links' )['spring']['custom'] );
	},

	'update and delete of an unknown slug return 404'   => static function () {
		utmatra_assert_same( 404, LinksService::update( 'missing', array( 'destination' => 'https://example.com/' ) )->status() );
		utmatra_assert_same( 404, LinksService::delete( 'missing' )->status() );
	},

	'delete removes the link'                           => static function () {
		$GLOBALS['utmatra_test']['options']['utmatra_links'] = array( 'spring' => array( 'label' => 'Spring' ) );

		utmatra_assert_same( array( 'deleted' => true ), LinksService::delete( 'spring' )->data() );
		utmatra_assert_same( array(), get_option( 'utmatra_links' ) );
	},

	'an explicit slug with characters the redirect cannot match is rejected' => static function () {
		foreach ( array( 'Spring', 'spring sale', 'spring.sale', 'früh', 'spring/sale', "spring\n", str_repeat( 'x', 65 ) ) as $slug ) {
			$result = LinksService::create( array( 'id' => $slug, 'destination' => 'https://example.com/' ) );

			utmatra_assert_same( 400, $result->status() );
			utmatra_assert_same( 'utmatra_invalid_slug', $result->code() );
		}
		utmatra_assert_same( null, get_option( 'utmatra_links', null ) );
	},

	'every accepted slug matches the /go/ rewrite rule' => static function () {
		Rewrites::add_rules();
		$rule = '#' . array_key_first( $GLOBALS['utmatra_test']['rewrite_rules'] ) . '#';

		foreach ( array( array( 'id' => '-' ), array( 'id' => 'a_b-1' ), array( 'id' => str_repeat( 'x', 64 ) ), array( 'label' => str_repeat( 'Long label ', 10 ) ), array( 'label' => '日本語 Ünï Campaign!' ) ) as $slug_input ) {
			$result = LinksService::create( $slug_input + array( 'destination' => 'https://example.com/' ) );

			utmatra_assert_same( 201, $result->status() );
			utmatra_assert_same( 1, preg_match( $rule, 'go/' . $result->data()['id'] . '/' ) );
		}
	},

	'an existing link whose slug is now rejected stays editable' => static function () {
		$slug                                                = str_repeat( 'y', 70 );
		$GLOBALS['utmatra_test']['options']['utmatra_links'] = array(
			$slug => array(
				'label'       => 'Legacy',
				'destination' => 'https://example.com/',
			),
		);

		$result = LinksService::update( $slug, array( 'destination' => 'https://example.com/new' ) );

		utmatra_assert_same( 200, $result->status() );
		utmatra_assert_same( array( $slug ), array_keys( get_option( 'utmatra_links' ) ) );
	},
);
