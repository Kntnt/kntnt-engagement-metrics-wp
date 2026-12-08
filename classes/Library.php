<?php
/**
 * The bundled build of Kntnt Engagement Metrics.
 *
 * @package Kntnt\Engagement_Metrics_WP
 * @since   0.1.0
 */

declare( strict_types = 1 );

namespace Kntnt\Engagement_Metrics_WP;

// Prevent direct file access outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Names the build of the library, whose files are in `js/<version()>/`.
 * `bin/update-library` copies the files there and rewrites both constants;
 * never edit them by hand.
 *
 * @since 0.1.0
 */
final class Library {

	/**
	 * The library's version, from its `packages/core/package.json`.
	 *
	 * @since 0.1.0
	 */
	public const string VERSION = '2.1.0';

	/**
	 * The commit of the library's repository the files were built from.
	 *
	 * @since 0.1.0
	 */
	public const string COMMIT = '67d65bc4a1d4cb6032488b4d1229764803d1aa92';

	/**
	 * Gives the build's name: the directory in `js/` that holds its files,
	 * and so a part of the script tags' addresses, which changes with every
	 * build so that browsers fetch the new files after an update.
	 *
	 * The commit is part of it, because files built between two releases
	 * share the version of the earlier one.
	 *
	 * @since 0.1.0
	 *
	 * @return string The version and the commit's short hash, such as
	 *                `2.0.0-24c54e7`.
	 */
	public static function version(): string {

		return self::VERSION . '-' . substr( self::COMMIT, 0, 7 );

	}

}
