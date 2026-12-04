<?php
/**
 * Puts the library's script tags on the pages it measures.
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
 * Enqueues the core and the Matomo add-on.
 *
 * Each handle is also its file's name in the build's directory under `js/`,
 * and gives its tag the id `<handle>-js`.
 *
 * @since 0.1.0
 */
final readonly class Scripts {

	/**
	 * The core's handle.
	 *
	 * @since 0.1.0
	 */
	public const string CORE = 'kntnt-engagement-metrics';

	/**
	 * The Matomo add-on's handle.
	 *
	 * @since 0.1.0
	 */
	public const string MATOMO = 'kntnt-engagement-metrics-matomo';

	/**
	 * Keeps what the tags are built from.
	 *
	 * @since 0.1.0
	 *
	 * @param Settings $settings    The settings.
	 * @param string   $plugin_file The main plugin file, to address `js/` by.
	 */
	public function __construct( private Settings $settings, private string $plugin_file ) {}

	/**
	 * Enqueues both files, deferred, in the head.
	 *
	 * Deferred, because the core starts once the document has been parsed
	 * anyway; in the head, so the browser fetches them early.
	 *
	 * The build's directory in the address, not a query string, makes a
	 * browser fetch the files anew after an update: optimisation plugins and
	 * CDNs drop or ignore query strings, so the version is `null`, which
	 * prints none.
	 *
	 * @since 0.1.0
	 */
	public function enqueue(): void {

		if ( ! $this->should_measure() ) {
			return;
		}

		$build = Library::version();
		foreach ( [ self::CORE, self::MATOMO ] as $handle ) {
			wp_enqueue_script(
				$handle,
				plugins_url( "js/{$build}/{$handle}.min.js", $this->plugin_file ),
				[],
				null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the build's directory in the address versions the files.
				[
					'strategy' => 'defer',
					'in_footer' => false,
				],
			);
		}

	}

	/**
	 * Adds the settings to the core's tag as its data- attributes.
	 *
	 * Hooked to `wp_script_attributes`, which every script tag passes
	 * through; the core's is known by its id.
	 *
	 * @since 0.1.0
	 *
	 * @param array<string, mixed> $attributes A script tag's attributes.
	 * @return array<string, mixed> The attributes, with the core's settings.
	 */
	public function add_attributes( array $attributes ): array {

		if ( ( $attributes['id'] ?? null ) !== self::CORE . '-js' ) {
			return $attributes;
		}

		return [ ...$attributes, ...$this->data_attributes() ];

	}

	/**
	 * Gives the core's data- attributes: those of the settings, each only
	 * when it is set so that the library's own default applies otherwise, as
	 * a developer's filter leaves them.
	 *
	 * @since 0.1.0
	 *
	 * @return array<string, string|int|float|bool> The attributes.
	 */
	private function data_attributes(): array {

		$attributes = array_filter(
			[
				'data-root' => $this->settings->root(),
				'data-exclude' => $this->settings->exclude(),
				'data-reading-speed' => (string) $this->settings->reading_speed(),
			],
			static fn( string $value ): bool => $value !== '',
		);

		/**
		 * Filters the data- attributes of the core's script tag, through
		 * which a developer can set any option of the library's Config,
		 * such as `data-scroll-depth-milestones`.
		 *
		 * Write each value as the library reads it: a number as a decimal
		 * string, a list as numbers separated by spaces, and a boolean as
		 * true, which prints the attribute without a value.
		 *
		 * @since 0.1.0
		 *
		 * @param array<string, string> $attributes The attributes from the
		 *                                          settings, by name.
		 */
		$attributes = apply_filters( 'kntnt_engagement_metrics_wp_attributes', $attributes );

		// Keep only data- attributes with a printable value, so that a filter
		// cannot change the tag's address, id or loading.
		return array_filter(
			is_array( $attributes ) ? $attributes : [],
			static fn( mixed $value, int|string $name ): bool => is_string( $name ) && str_starts_with( $name, 'data-' ) && is_scalar( $value ),
			ARRAY_FILTER_USE_BOTH,
		);

	}

	/**
	 * Decides whether the request is measured: a singular view of a selected
	 * post type on the front end, not a feed, for a visitor who is not
	 * logged in.
	 *
	 * Logged-in users are left out so that editors reading their own texts
	 * are not counted as readers. Feeds and the admin are ruled out by name,
	 * so that the decision the filter receives means what it says wherever it
	 * is made: a single post's comment feed is a singular view too.
	 *
	 * @since 0.1.0
	 *
	 * @return bool True to measure.
	 */
	private function should_measure(): bool {

		// With no post type selected nothing is measured; is_singular() with
		// an empty list would instead pass every singular view.
		$post_types = $this->settings->post_types();
		$measure = $post_types !== [] && ! is_admin() && ! is_feed() && ! is_user_logged_in() && is_singular( $post_types );

		/**
		 * Filters whether the request is measured, that is, gets the script
		 * tags.
		 *
		 * @since 0.1.0
		 *
		 * @param bool $measure True for a singular view of a selected post type
		 *                      on the front end, not a feed, for a visitor who
		 *                      is not logged in.
		 */
		return (bool) apply_filters( 'kntnt_engagement_metrics_wp_measure', $measure );

	}

}
