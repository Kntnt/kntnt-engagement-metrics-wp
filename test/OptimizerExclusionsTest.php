<?php
/**
 * The two script tags are kept out of what LiteSpeed Cache, WP Rocket and
 * Perfmatters do to scripts: the core must reach the browser as its own
 * classic tag, with its data- attributes, at once.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

use Kntnt\Engagement_Metrics_WP\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * A measured request, with the optimisation plugins' hooks run as they run
 * them.
 */
final class OptimizerExclusionsTest extends TestCase {

	protected function setUp(): void {
		kntnt_em_test_reset();
		new Plugin( dirname( __DIR__ ) . '/kntnt-engagement-metrics-wp.php' );
		do_action( 'wp_enqueue_scripts' );
	}

	public function test_both_tags_carry_the_attributes_that_litespeed_and_wp_rocket_skip(): void {
		foreach ( kntnt_em_test_script_tags() as $handle => $tag ) {
			$this->assertSame( '1', $tag['data-no-optimize'] ?? null, $handle );
			$this->assertSame( '1', $tag['data-no-defer'] ?? null, $handle );
			$this->assertSame( '1', $tag['data-no-minify'] ?? null, $handle );
			$this->assertTrue( $tag['nowprocket'] ?? null, $handle );
		}
	}

	public function test_other_script_tags_are_left_alone(): void {
		$tag = [ 'src' => 'https://example.test/other.js', 'id' => 'other-js' ];
		$this->assertSame( $tag, apply_filters( 'wp_script_attributes', $tag ) );
	}

	public function test_wp_rockets_and_perfmatters_exclusion_lists_get_both_files_and_keep_their_own(): void {
		$filters = [
			'rocket_exclude_js',
			'rocket_exclude_defer_js',
			'rocket_delay_js_exclusions',
			'perfmatters_minify_js_exclusions',
			'perfmatters_defer_js_exclusions',
			'perfmatters_delay_js_exclusions',
		];
		foreach ( $filters as $filter ) {
			$this->assertSame(
				[ 'jquery.min.js', 'kntnt-engagement-metrics.min.js', 'kntnt-engagement-metrics-matomo.min.js' ],
				apply_filters( $filter, [ 'jquery.min.js' ] ),
				$filter,
			);
		}
	}

}
