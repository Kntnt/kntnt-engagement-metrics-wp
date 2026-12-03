<?php
/**
 * The plugin's settings, kept in one option.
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
 * Reads the settings, with their defaults where none is saved.
 *
 * @since 0.1.0
 */
final class Settings {

	/**
	 * The option that holds the settings.
	 *
	 * @since 0.1.0
	 */
	public const string OPTION = 'kntnt_engagement_metrics_wp';

	/**
	 * Each setting's value until one is saved.
	 *
	 * @since 0.1.0
	 */
	private const array DEFAULTS = [
		'root' => '',
		'exclude' => '',
		'reading_speed' => null,
		'post_types' => [ 'post', 'page' ],
	];

	/**
	 * Gives the CSS selector of the text root.
	 *
	 * @since 0.1.0
	 *
	 * @return string The selector, or '' for the library's default.
	 */
	public function root(): string {

		$root = $this->value( 'root' );
		return is_string( $root ) ? $root : '';

	}

	/**
	 * Gives the CSS selector of the text that is not measured.
	 *
	 * @since 0.1.0
	 *
	 * @return string The selector, or '' for none.
	 */
	public function exclude(): string {

		$exclude = $this->value( 'exclude' );
		return is_string( $exclude ) ? $exclude : '';

	}

	/**
	 * Gives the reading speed.
	 *
	 * @since 0.1.0
	 *
	 * @return int|null Letters per minute, or null for the library's default.
	 */
	public function reading_speed(): ?int {

		$reading_speed = $this->value( 'reading_speed' );
		return is_int( $reading_speed ) ? $reading_speed : null;

	}

	/**
	 * Gives the post types whose singular views are measured.
	 *
	 * @since 0.1.0
	 *
	 * @return list<string> The post types' names, possibly none.
	 */
	public function post_types(): array {

		$post_types = $this->value( 'post_types' );
		return is_array( $post_types ) ? array_values( array_filter( $post_types, is_string( ... ) ) ) : [];

	}

	/**
	 * Gives a setting as saved, or its default.
	 *
	 * @since 0.1.0
	 *
	 * @param string $key The setting.
	 * @return mixed Its value.
	 */
	private function value( string $key ): mixed {

		$saved = get_option( self::OPTION );
		return is_array( $saved ) && array_key_exists( $key, $saved ) ? $saved[ $key ] : self::DEFAULTS[ $key ];

	}

}
