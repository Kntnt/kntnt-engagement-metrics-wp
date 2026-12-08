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
 * Enqueues the core and the add-ons for a visitor, and the core and the
 * overlay for a user who turned the overlay on.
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
	 * The GA4 add-on's handle.
	 *
	 * @since 1.0.0
	 */
	public const string GTAG = 'kntnt-engagement-metrics-gtag';

	/**
	 * The overlay's handle.
	 *
	 * @since 1.0.0
	 */
	public const string OVERLAY = 'kntnt-engagement-metrics-overlay';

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
	 * Enqueues the files the request gets, deferred, in the head: the core,
	 * the add-ons of the tools that are on when it is measured, and the
	 * overlay when it shows it.
	 *
	 * A user who turned the overlay on is logged in, and so not measured
	 * unless a filter says otherwise, so the overlay comes without the
	 * add-ons: the user's own reading reaches no analytics tool.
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

		$measure = $this->should_measure();
		$overlay = $this->shows_overlay();
		if ( ! $measure && ! $overlay ) {
			return;
		}

		// Again where the overlay's tag is decided: a theme or plugin that
		// renders the page from `template_redirect` and exits, or changes the
		// main query after it, would otherwise print the overlay on a page
		// that prevent_caching() did not mark.
		if ( $overlay ) {
			$this->forbid_caching();
		}

		$add_ons = array_keys(
			array_filter(
				[
					self::MATOMO => $this->settings->matomo(),
					self::GTAG => $this->settings->gtag(),
				],
			),
		);
		$handles = [ self::CORE, ...( $measure ? $add_ons : [] ), ...( $overlay ? [ self::OVERLAY ] : [] ) ];
		$build = Library::version();
		foreach ( $handles as $handle ) {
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
	 * Tells every page cache not to store a page that shows the overlay, so
	 * that no visitor ever gets one.
	 *
	 * Hooked to `template_redirect`, the first hook at which the view is
	 * known and the headers are still to be sent. enqueue() tells them again
	 * where it adds the overlay.
	 *
	 * @since 1.0.0
	 */
	public function prevent_caching(): void {
		if ( $this->shows_overlay() ) {
			$this->forbid_caching();
		}
	}

	/**
	 * Tells the page caches not to store this page: with `DONOTCACHEPAGE`,
	 * which the page caches of WordPress plugins read when the page is done,
	 * and with HTTP headers against caching, which other caches read, while
	 * they can still be sent.
	 *
	 * @since 1.0.0
	 */
	private function forbid_caching(): void {

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		// Once the page has begun, a header would only raise a warning.
		if ( ! headers_sent() ) {
			nocache_headers();
		}

	}

	/**
	 * Adds the settings to the core's tag, and the measurement IDs to the GA4
	 * add-on's, as their data- attributes.
	 *
	 * Hooked to `wp_script_attributes`, which every script tag passes
	 * through; each tag is known by its id.
	 *
	 * @since 0.1.0
	 *
	 * @param array<string, mixed> $attributes A script tag's attributes.
	 * @return array<string, mixed> The attributes, with the tag's settings.
	 */
	public function add_attributes( array $attributes ): array {

		return match ( $attributes['id'] ?? null ) {
			self::CORE . '-js' => [ ...$attributes, ...$this->data_attributes() ],
			self::GTAG . '-js' => [ ...$attributes, ...array_filter( [ 'data-measurement-id' => $this->settings->measurement_ids() ] ) ],
			default => $attributes,
		};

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
	 * Decides whether the overlay shows: on a view that the settings select,
	 * for a user who turned it on.
	 *
	 * The filter of the decision to measure has no say, since it decides
	 * what visitors get.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True to show the overlay.
	 */
	private function shows_overlay(): bool {
		return $this->is_selected_view() && Overlay::is_on();
	}

	/**
	 * Decides whether the request is measured: a selected view, for a
	 * visitor who is not logged in.
	 *
	 * Logged-in users are left out so that editors reading their own texts
	 * are not counted as readers.
	 *
	 * @since 0.1.0
	 *
	 * @return bool True to measure.
	 */
	private function should_measure(): bool {

		$measure = $this->is_selected_view() && ! is_user_logged_in();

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

	/**
	 * Decides whether the view is one the settings select: a singular view of
	 * a selected post type on the front end, not a feed.
	 *
	 * Feeds and the admin are ruled out by name, so that the decision the
	 * measure filter receives means what it says wherever it is made: a
	 * single post's comment feed is a singular view too.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True for a selected view.
	 */
	private function is_selected_view(): bool {

		// With no post type selected no view is; is_singular() with an empty
		// list would instead pass every singular view.
		$post_types = $this->settings->post_types();
		return $post_types !== [] && ! is_admin() && ! is_feed() && is_singular( $post_types );

	}

}
