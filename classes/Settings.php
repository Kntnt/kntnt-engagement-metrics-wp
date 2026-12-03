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
	 * Sanitises the settings form into what is saved.
	 *
	 * WordPress runs this twice when the option is first added, the second
	 * time on its own result, which must therefore come back unchanged and
	 * without a second error.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $input The form's value for the option.
	 * @return array{
	 *     root: string,
	 *     exclude: string,
	 *     reading_speed: int|null,
	 *     post_types: list<string>,
	 * } The settings to save.
	 */
	public function sanitize( mixed $input ): array {

		// The option posted as anything but the form's array, as only a
		// crafted request can, changes nothing.
		if ( ! is_array( $input ) ) {
			return $this->all();
		}

		return [
			'root' => $this->sanitize_selector( $input['root'] ?? '' ),
			'exclude' => $this->sanitize_selector( $input['exclude'] ?? '' ),
			'reading_speed' => $this->sanitize_reading_speed( $input['reading_speed'] ?? null ),
			'post_types' => $this->sanitize_post_types( $input['post_types'] ?? [] ),
		];

	}

	/**
	 * Gives all the settings, as saved or by default.
	 *
	 * @since 0.1.0
	 *
	 * @return array{
	 *     root: string,
	 *     exclude: string,
	 *     reading_speed: int|null,
	 *     post_types: list<string>,
	 * } The settings.
	 */
	private function all(): array {

		return [
			'root' => $this->root(),
			'exclude' => $this->exclude(),
			'reading_speed' => $this->reading_speed(),
			'post_types' => $this->post_types(),
		];

	}

	/**
	 * Sanitises a CSS selector as a line of text.
	 *
	 * Whether it is a valid selector only the browser can tell; the library
	 * warns in the console about one that is not, and measures as if it were
	 * not set.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $input The field's value.
	 * @return string The selector, or '' for none.
	 */
	private function sanitize_selector( mixed $input ): string {

		return is_string( $input ) ? sanitize_text_field( $input ) : '';

	}

	/**
	 * Sanitises the reading speed: empty for the library's default, or a
	 * whole number greater than 0. Anything else keeps the saved value and
	 * says so.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $input The field's value, or the int saved by the first run.
	 * @return int|null Letters per minute, or null for the library's default.
	 */
	private function sanitize_reading_speed( mixed $input ): ?int {

		if ( is_int( $input ) && $input > 0 ) {
			return $input;
		}

		$input = is_string( $input ) ? trim( $input ) : '';
		if ( $input === '' ) {
			return null;
		}

		if ( ctype_digit( $input ) && (int) $input > 0 ) {
			return (int) $input;
		}

		add_settings_error(
			self::OPTION,
			'reading_speed',
			__( 'The reading speed must be a whole number of letters per minute, greater than 0. The previous value is kept.', 'kntnt-engagement-metrics-wp' ),
		);
		return $this->reading_speed();

	}

	/**
	 * Sanitises the ticked post types to public ones, the only kind the page
	 * offers.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $input The ticked post types; missing when none is ticked.
	 * @return list<string> The post types' names.
	 */
	private function sanitize_post_types( mixed $input ): array {

		$public = get_post_types( [ 'public' => true ] );
		$ticked = array_filter(
			is_array( $input ) ? $input : [],
			static fn( mixed $post_type ): bool => is_string( $post_type ) && isset( $public[ $post_type ] ),
		);
		return array_values( array_unique( $ticked ) );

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
