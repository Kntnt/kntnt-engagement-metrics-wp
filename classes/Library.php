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
 * Names the build of the library in `js/`. `bin/update-library` copies the
 * files there and rewrites both constants; never edit them by hand.
 *
 * @since 0.1.0
 */
final class Library {

	/**
	 * The library's version, from its `packages/core/package.json`.
	 *
	 * @since 0.1.0
	 */
	public const string VERSION = '2.0.0';

	/**
	 * The commit of the library's repository the files were built from.
	 *
	 * @since 0.1.0
	 */
	public const string COMMIT = '10780f247e1185d9f9b6350b49f7731c94a3d824';

	/**
	 * Gives the version the script tags carry for cache busting.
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
