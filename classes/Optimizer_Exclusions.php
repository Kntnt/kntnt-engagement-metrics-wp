<?php
/**
 * Keeps the library's script tags away from optimisation plugins.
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
 * Excludes both script tags from the JavaScript optimisation of LiteSpeed
 * Cache, WP Rocket and Perfmatters.
 *
 * The core reads its settings from its own tag through
 * `document.currentScript`. Minifying it into a cache file, combining it
 * with other files, or delaying it until the visitor interacts can drop the
 * data- attributes, break `document.currentScript`, or hold the start back,
 * so both tags must reach the browser as they are printed. Each plugin's
 * documented attribute or filter does it, and does nothing where that plugin
 * is absent.
 *
 * @since 0.1.0
 */
final class Optimizer_Exclusions {

	/**
	 * The attributes each tag gets, by the plugin that reads them.
	 *
	 * - LiteSpeed Cache 7.9.4, `src/optimize.cls.php`: `Optimize::_parse_js()`
	 *   skips a tag with a non-empty `data-no-optimize` from minifying,
	 *   combining, deferring and delaying, and `Optimize::_js_defer()` skips
	 *   one with `data-no-defer` from deferring and delaying. Both are its
	 *   documented attributes.
	 * - WP Rocket 3.24.3: `nowprocket` excludes a tag from Delay JavaScript
	 *   Execution (docs.wp-rocket.me/article/1349; first entry of
	 *   `delay_js_exclusions` in `dynamic-lists.json`), and
	 *   `data-no-minify="1"` from minifying and combining
	 *   (docs.wp-rocket.me/article/1351;
	 *   `exclude_js_template` in `dynamic-lists.json`, matched in
	 *   `AbstractJSOptimization::is_minify_excluded_file()`).
	 *
	 * @since 0.1.0
	 */
	private const array ATTRIBUTES = [
		'data-no-optimize' => '1',
		'data-no-defer' => '1',
		'data-no-minify' => '1',
		'nowprocket' => true,
	];

	/**
	 * The exclusion lists that get both files' names, by the plugin that
	 * reads them. Each entry is matched against the tag or its address as a
	 * substring or a regular expression fragment, which a file name is in
	 * either case, wherever the plugin is installed.
	 *
	 * - WP Rocket 3.24.3, as a second line behind the attributes, which its
	 *   remotely updated lists could change: `rocket_exclude_js` for minifying
	 *   and combining (`AbstractJSOptimization::get_excluded_files()`),
	 *   `rocket_exclude_defer_js` for Load JavaScript Deferred
	 *   (`DeferJS::get_excluded()`) and `rocket_delay_js_exclusions` for Delay
	 *   JavaScript Execution (`DelayJS\HTML::delay_js()`).
	 * - Perfmatters, which documents no attribute:
	 *   `perfmatters_minify_js_exclusions`, `perfmatters_defer_js_exclusions`
	 *   and `perfmatters_delay_js_exclusions` (perfmatters.io/docs/filters/).
	 *
	 * @since 0.1.0
	 */
	private const array FILTERS = [
		'rocket_exclude_js',
		'rocket_exclude_defer_js',
		'rocket_delay_js_exclusions',
		'perfmatters_minify_js_exclusions',
		'perfmatters_defer_js_exclusions',
		'perfmatters_delay_js_exclusions',
	];

	/**
	 * The handles of the tags to exclude.
	 *
	 * @since 0.1.0
	 */
	private const array HANDLES = [ Scripts::CORE, Scripts::MATOMO ];

	/**
	 * Registers the attributes and the exclusion lists.
	 *
	 * @since 0.1.0
	 */
	public function register(): void {

		add_filter( 'wp_script_attributes', $this->add_attributes( ... ) );
		foreach ( self::FILTERS as $filter ) {
			add_filter( $filter, $this->add_files( ... ) );
		}

	}

	/**
	 * Adds the exclusion attributes to both tags.
	 *
	 * @since 0.1.0
	 *
	 * @param array<string, mixed> $attributes A script tag's attributes.
	 * @return array<string, mixed> The attributes, with the exclusions on ours.
	 */
	public function add_attributes( array $attributes ): array {

		$ids = array_map( static fn( string $handle ): string => "{$handle}-js", self::HANDLES );
		if ( ! in_array( $attributes['id'] ?? null, $ids, true ) ) {
			return $attributes;
		}

		return [ ...$attributes, ...self::ATTRIBUTES ];

	}

	/**
	 * Adds both files' names to an optimisation plugin's exclusion list.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $exclusions The list, as the plugin or an earlier callback
	 *                          left it.
	 * @return array<mixed> The list with both files' names last.
	 */
	public function add_files( mixed $exclusions ): array {

		$files = array_map( static fn( string $handle ): string => "{$handle}.min.js", self::HANDLES );
		return [ ...(array) $exclusions, ...$files ];

	}

}
