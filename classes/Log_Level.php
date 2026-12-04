<?php
/**
 * The levels of the plugin's log.
 *
 * @package Kntnt\Engagement_Metrics_WP
 * @since   0.2.0
 */

declare( strict_types = 1 );

namespace Kntnt\Engagement_Metrics_WP;

// Prevent direct file access outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A message's level, and the threshold a message must pass to be written.
 *
 * Backed by the names that `KNTNT_ENGAGEMENT_METRICS_WP_LOG_LEVEL` takes in
 * wp-config.php.
 *
 * @since 0.2.0
 */
enum Log_Level: string {

	case None = 'none';
	case Error = 'error';
	case Warning = 'warning';
	case Info = 'info';
	case Debug = 'debug';

	/**
	 * Gives the threshold set in wp-config.php, or `error` when none is set
	 * or the one set is not a level.
	 *
	 * @since 0.2.0
	 *
	 * @return self The threshold.
	 */
	public static function threshold(): self {
		$setting = defined( 'KNTNT_ENGAGEMENT_METRICS_WP_LOG_LEVEL' ) ? constant( 'KNTNT_ENGAGEMENT_METRICS_WP_LOG_LEVEL' ) : null;
		return is_string( $setting ) ? self::tryFrom( $setting ) ?? self::Error : self::Error;
	}

	/**
	 * Tells whether a message at a level passes this threshold. Nothing
	 * passes `none`.
	 *
	 * @since 0.2.0
	 *
	 * @param self $level The message's level.
	 *
	 * @return bool True when the message is to be written.
	 */
	public function admits( self $level ): bool {
		return $level !== self::None && $level->rank() <= $this->rank();
	}

	/**
	 * Gives the level's verbosity.
	 *
	 * @since 0.2.0
	 *
	 * @return int 0 for `none`, up to 4 for `debug`.
	 */
	private function rank(): int {
		return match ( $this ) {
			self::None => 0,
			self::Error => 1,
			self::Warning => 2,
			self::Info => 3,
			self::Debug => 4,
		};
	}

}
