<?php
/**
 * PresetsService — saved UTM presets for the add-link form.
 *
 * @since 1.1.0
 *
 * @package Utmatra\Services
 */

namespace Utmatra\Services;

use Utmatra\Services\Support\InputValue;
use Utmatra\Services\Support\OptionLock;
use Utmatra\Services\Support\Result;
use Utmatra\Services\Support\UtmNormalizer;

defined( 'ABSPATH' ) || exit;

/**
 * PresetsService
 *
 * A preset is a reusable source/medium/term/content combination (e.g.
 * "Instagram Story") the admin can apply to the add-link form instead of
 * retyping the same values for every new campaign link. Presets are kept
 * in the `utmatra_presets` option, keyed by the slug of their name.
 *
 * @since 1.1.0
 */
class PresetsService {

	/**
	 * Option holding the presets.
	 *
	 * @since 1.1.0
	 *
	 * @var string
	 */
	private const OPTION = 'utmatra_presets';

	/**
	 * The UTM fields a preset stores.
	 *
	 * @since 1.1.0
	 *
	 * @var string[]
	 */
	public const UTM_FIELDS = array( 'utm_source', 'utm_medium', 'utm_term', 'utm_content' );

	/**
	 * Return the saved UTM presets for the add-link form's preset dropdown.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Moved from RestController::presets(); lists each preset under the id derived from its name.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function all(): array {
		$out = array();
		foreach ( self::stored() as $id => $preset ) {
			if ( ! is_array( $preset ) ) {
				continue;
			}
			$out[] = array(
				'id'          => (string) $id,
				'name'        => (string) ( $preset['name'] ?? $id ),
				'utm_source'  => (string) ( $preset['utm_source'] ?? '' ),
				'utm_medium'  => (string) ( $preset['utm_medium'] ?? '' ),
				'utm_term'    => (string) ( $preset['utm_term'] ?? '' ),
				'utm_content' => (string) ( $preset['utm_content'] ?? '' ),
			);
		}
		return $out;
	}

	/**
	 * Save a named UTM preset.
	 *
	 * Saving a name that already exists overwrites that preset — this is an
	 * explicit, low-stakes admin action, not data with history worth
	 * preserving.
	 *
	 * A preset stored under an older id format is moved to the id derived
	 * from its name, so re-saving the same name replaces it.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Moved from RestController::create_preset(); takes an input array and returns a Result, runs under the presets option lock, restricts the id to `[a-z0-9_-]`, encodes non-ASCII names so they never share an id with an ASCII name, gives a long name cut in its id a hash suffix so it never shares an id with another name, and moves presets stored under older ids to their name's id.
	 *
	 * @param array<string, mixed> $input Keys `name`, `utm_source`, `utm_medium`, `utm_term`, `utm_content`.
	 *
	 * @return Result The saved preset with its `id` (201), a 400 error when the name is empty, or a 503 error when the lock times out.
	 */
	public static function create( array $input ): Result {
		$name = sanitize_text_field( InputValue::string( $input, 'name' ) );
		$id   = self::id_for( $name );

		if ( '' === $id ) {
			return Result::error(
				'utmatra_invalid_preset_name',
				__( 'Please provide a preset name.', 'utmatra-utm-attribution-and-tracking' ),
				400
			);
		}

		$preset = array( 'name' => $name );
		foreach ( self::UTM_FIELDS as $key ) {
			$preset[ $key ] = UtmNormalizer::normalize( sanitize_text_field( InputValue::string( $input, $key ) ) );
		}

		return OptionLock::run(
			self::OPTION,
			static function () use ( $id, $preset ): Result {
				$presets        = self::stored();
				$presets[ $id ] = $preset;
				update_option( self::OPTION, $presets );

				return Result::ok( array_merge( array( 'id' => $id ), $preset ), 201 );
			}
		);
	}

	/**
	 * Derive a preset id from its name.
	 *
	 * Limited to `[a-z0-9_-]` so the delete route and ability can reach it.
	 * sanitize_title() percent-encodes non-ASCII characters; each `%` becomes
	 * `--`, which sanitize_title() never leaves in a slug (it collapses dash
	 * runs), so a non-ASCII name can never get the same id as an ASCII name
	 * such as the hex string it encodes to.
	 *
	 * sanitize_title() cuts the URL-encoded name at 200 characters (about 23
	 * Japanese characters), so two long names with the same start would get
	 * the same id and replace each other. A name that reaches the cut gets
	 * `_` and the first 8 hex characters of the MD5 of its lowercased name
	 * appended, so it keeps an id of its own; re-saving the same name gives
	 * the same id. A name is treated as cut when adding a character to it
	 * leaves sanitize_title() unchanged, which checks against core's own cut.
	 *
	 * @since 1.1.0
	 *
	 * @param string $name Preset name.
	 *
	 * @return string The preset id, or an empty string when the name has no usable characters.
	 */
	private static function id_for( string $name ): string {
		$title = sanitize_title( $name );
		if ( '' !== $title && sanitize_title( $name . 'z' ) === $title ) {
			$title .= '_' . substr( md5( mb_strtolower( $name ) ), 0, 8 );
		}

		return sanitize_key( str_replace( '%', '--', $title ) );
	}

	/**
	 * Read the stored presets keyed by the id derived from each name.
	 *
	 * Presets saved by 1.0.0 (percent-encoded ids) or by earlier 1.1.0 builds
	 * (hex ids) are listed, replaced and deleted under the current id; the
	 * next write stores them under it. An entry without a usable name keeps
	 * its stored key.
	 *
	 * @since 1.1.0
	 *
	 * @return array<string, mixed>
	 */
	private static function stored(): array {
		$presets = array();
		foreach ( (array) get_option( self::OPTION, array() ) as $key => $preset ) {
			$id = is_array( $preset ) ? self::id_for( (string) ( $preset['name'] ?? '' ) ) : '';

			$presets[ '' !== $id ? $id : (string) $key ] = $preset;
		}
		return $presets;
	}

	/**
	 * Delete a saved UTM preset.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Moved from RestController::delete_preset(); takes the id and returns a Result, runs under the presets option lock and finds presets saved under older ids by their name's id.
	 *
	 * @param string $id Preset id.
	 *
	 * @return Result `{ deleted: true }`, a 404 error for an unknown id, or a 503 error when the lock times out.
	 */
	public static function delete( string $id ): Result {
		return OptionLock::run(
			self::OPTION,
			static function () use ( $id ): Result {
				$presets = self::stored();

				if ( ! isset( $presets[ $id ] ) ) {
					return Result::error(
						'utmatra_preset_not_found',
						__( 'Preset not found.', 'utmatra-utm-attribution-and-tracking' ),
						404
					);
				}

				unset( $presets[ $id ] );
				update_option( self::OPTION, $presets );

				return Result::ok( array( 'deleted' => true ) );
			}
		);
	}
}
