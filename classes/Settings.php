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
		'matomo' => true,
		'gtag' => false,
		'measurement_ids' => '',
	];

	/**
	 * A GA4 measurement ID, as Google writes it: `G-` and letters and digits.
	 *
	 * @since 1.0.0
	 */
	private const string MEASUREMENT_ID = '/^G-[A-Z0-9]+$/';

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
	 * Tells whether the reports go to Matomo, as they did before the plugin
	 * offered GA4, so that a site that updates changes nothing.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True to load the Matomo add-on.
	 */
	public function matomo(): bool {
		return $this->value( 'matomo' ) === true;
	}

	/**
	 * Tells whether the reports go to Google Analytics 4.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True to load the GA4 add-on.
	 */
	public function gtag(): bool {
		return $this->value( 'gtag' ) === true;
	}

	/**
	 * Gives the GA4 measurement IDs the reports are sent to.
	 *
	 * @since 1.0.0
	 *
	 * @return string The IDs separated by spaces, as the GA4 add-on reads
	 *                them, or '' for the IDs loaded on the page.
	 */
	public function measurement_ids(): string {

		$measurement_ids = $this->value( 'measurement_ids' );
		return is_string( $measurement_ids ) ? $measurement_ids : '';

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
	 *     matomo: bool,
	 *     gtag: bool,
	 *     measurement_ids: string,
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
			'matomo' => $this->sanitize_checkbox( $input['matomo'] ?? false ),
			'gtag' => $this->sanitize_checkbox( $input['gtag'] ?? false ),
			'measurement_ids' => $this->sanitize_measurement_ids( $input['measurement_ids'] ?? '' ),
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
	 *     matomo: bool,
	 *     gtag: bool,
	 *     measurement_ids: string,
	 * } The settings.
	 */
	private function all(): array {

		return [
			'root' => $this->root(),
			'exclude' => $this->exclude(),
			'reading_speed' => $this->reading_speed(),
			'post_types' => $this->post_types(),
			'matomo' => $this->matomo(),
			'gtag' => $this->gtag(),
			'measurement_ids' => $this->measurement_ids(),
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
	 * Sanitises a checkbox, which the form posts as '1' when it is ticked and
	 * leaves out when it is not.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $input The field's value, or the bool saved by the first run.
	 * @return bool True when it is ticked.
	 */
	private function sanitize_checkbox( mixed $input ): bool {
		return $input === true || $input === '1';
	}

	/**
	 * Sanitises the GA4 measurement IDs: empty for those loaded on the page,
	 * or one or more IDs, separated by spaces or commas, which are saved in
	 * capitals, once each, separated by spaces. Anything that is not an ID
	 * keeps the saved IDs and says so, since an ID that is mistyped would
	 * hold the events back for good (the library's ADR-0011).
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $input The field's value.
	 * @return string The IDs, or '' for those loaded on the page.
	 */
	private function sanitize_measurement_ids( mixed $input ): string {

		// The IDs, however the field separates them.
		$text = str_replace( ',', ' ', strtoupper( sanitize_text_field( is_string( $input ) ? $input : '' ) ) );
		$ids = array_filter( explode( ' ', $text ), static fn( string $id ): bool => $id !== '' );

		// Keep them only if each is an ID.
		if ( array_all( $ids, static fn( string $id ): bool => preg_match( self::MEASUREMENT_ID, $id ) === 1 ) ) {
			return implode( ' ', array_unique( $ids ) );
		}

		add_settings_error(
			self::OPTION,
			'measurement_ids',
			__( 'A GA4 measurement ID begins with G- and goes on with letters and digits, such as G-AB12CD34EF. The previous IDs are kept.', 'kntnt-engagement-metrics-wp' ),
		);
		return $this->measurement_ids();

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
