<?php
/**
 * The front end through WordPress's hooks: which script tags a request gets,
 * and with which attributes.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

use Kntnt\Engagement_Metrics_WP\Library;
use PHPUnit\Framework\TestCase;

/**
 * A request is set up, the plugin wired, and WordPress's enqueueing run.
 */
final class FrontEndTest extends TestCase {

	private const string PLUGIN_URL = 'https://example.test/wp-content/plugins/kntnt-engagement-metrics-wp/';

	/**
	 * A logged-in user who may change the settings and turned the overlay on.
	 */
	private const array OVERLAY_USER = [
		'logged_in' => true,
		'user_id' => 7,
		'caps' => [ 'manage_options' ],
		'user_meta' => [ 7 => [ 'kntnt_engagement_metrics_wp_overlay' => '1' ] ],
	];

	/**
	 * Runs a request through the plugin.
	 *
	 * @param array<string, mixed> $state   The request, as kntnt_em_test_reset() takes it.
	 * @param callable|null        $measure A callback for the filter of the decision.
	 *
	 * @return array<string, array<string, mixed>> The tags' attributes, by handle.
	 */
	private function request( array $state = [], ?callable $measure = null ): array {
		kntnt_em_test_reset( $state );
		if ( $measure !== null ) {
			add_filter( 'kntnt_engagement_metrics_wp_measure', $measure );
		}
		kntnt_em_test_boot();
		do_action( 'wp_enqueue_scripts' );
		return kntnt_em_test_script_tags();
	}

	/**
	 * Runs a request through the plugin as far as `template_redirect`, where
	 * the headers are still to be sent.
	 *
	 * @param array<string, mixed> $state The request, as kntnt_em_test_reset() takes it.
	 *
	 * @return bool Whether the plugin sent the headers against caching.
	 */
	private function template_redirect( array $state = [] ): bool {
		kntnt_em_test_reset( $state );
		kntnt_em_test_boot();
		do_action( 'template_redirect' );
		return $GLOBALS['kntnt_em_test']['nocache'];
	}

	public function test_a_visitor_on_a_post_gets_the_core_and_the_matomo_add_on_deferred(): void {
		$tags = $this->request();
		$this->assertSame( [ 'kntnt-engagement-metrics', 'kntnt-engagement-metrics-matomo' ], array_keys( $tags ) );
		$this->assertTrue( $tags['kntnt-engagement-metrics']['defer'] );
		$this->assertTrue( $tags['kntnt-engagement-metrics-matomo']['defer'] );
	}

	public function test_each_tag_loads_a_shipped_file_from_the_builds_directory_without_a_query_string(): void {
		foreach ( $this->request() as $handle => $tag ) {
			$path = 'js/' . Library::version() . "/{$handle}.min.js";
			$this->assertSame( self::PLUGIN_URL . $path, $tag['src'] );
			$this->assertFileExists( dirname( __DIR__ ) . "/{$path}" );
		}
	}

	public function test_a_logged_in_visitor_gets_no_tags(): void {
		$this->assertSame( [], $this->request( [ 'logged_in' => true ] ) );
	}

	public function test_a_post_type_outside_the_default_post_and_page_gets_no_tags(): void {
		$this->assertNotSame( [], $this->request( [ 'singular' => 'page' ] ) );
		$this->assertSame( [], $this->request( [ 'singular' => 'magasin' ] ) );
	}

	public function test_a_view_that_is_not_singular_gets_no_tags(): void {
		$this->assertSame( [], $this->request( [ 'singular' => null ] ) );
	}

	public function test_a_post_type_selected_in_the_settings_gets_the_tags_and_one_unselected_none(): void {
		$options = [ 'kntnt_engagement_metrics_wp' => [ 'post_types' => [ 'magasin' ] ] ];
		$this->assertNotSame( [], $this->request( [ 'singular' => 'magasin', 'options' => $options ] ) );
		$this->assertSame( [], $this->request( [ 'singular' => 'post', 'options' => $options ] ) );
	}

	public function test_with_no_post_type_selected_nothing_gets_the_tags(): void {
		$options = [ 'kntnt_engagement_metrics_wp' => [ 'post_types' => [] ] ];
		$this->assertSame( [], $this->request( [ 'singular' => 'post', 'options' => $options ] ) );
	}

	public function test_an_admin_request_gets_no_tags(): void {
		$this->assertSame( [], $this->request( [ 'admin' => true ] ) );
	}

	public function test_a_feed_gets_no_tags(): void {
		$this->assertSame( [], $this->request( [ 'feed' => true ] ) );
	}

	public function test_the_measure_filter_gets_the_decision_and_can_turn_it_either_way(): void {
		$decisions = [];
		$spy = static function ( bool $measure ) use ( &$decisions ): bool {
			$decisions[] = $measure;
			return $measure;
		};
		$this->request( [ 'singular' => 'post' ], $spy );
		$this->request( [ 'singular' => null ], $spy );
		$this->assertSame( [ true, false ], $decisions );
		$this->assertNotSame( [], $this->request( [ 'singular' => null ], static fn(): bool => true ) );
		$this->assertSame( [], $this->request( [ 'singular' => 'post' ], static fn(): bool => false ) );
	}

	public function test_without_settings_the_core_gets_no_settings_attributes_and_the_library_defaults_apply(): void {
		$core = $this->request()['kntnt-engagement-metrics'];
		$this->assertArrayNotHasKey( 'data-root', $core );
		$this->assertArrayNotHasKey( 'data-exclude', $core );
		$this->assertArrayNotHasKey( 'data-reading-speed', $core );
	}

	public function test_the_settings_become_data_attributes_on_the_core_only(): void {
		$options = [
			'kntnt_engagement_metrics_wp' => [
				'root' => '.entry-content',
				'exclude' => '.related, .comments',
				'reading_speed' => 1000,
				'post_types' => [ 'post' ],
			],
		];
		$tags = $this->request( [ 'options' => $options ] );
		$this->assertSame( '.entry-content', $tags['kntnt-engagement-metrics']['data-root'] );
		$this->assertSame( '.related, .comments', $tags['kntnt-engagement-metrics']['data-exclude'] );
		$this->assertSame( '1000', $tags['kntnt-engagement-metrics']['data-reading-speed'] );
		$this->assertSame( [], preg_grep( '/^data-(root|exclude|reading-speed)$/', array_keys( $tags['kntnt-engagement-metrics-matomo'] ) ) );
	}

	public function test_the_attributes_filter_gets_the_cores_data_attributes_and_sets_any_option(): void {
		$received = null;
		kntnt_em_test_reset( [ 'options' => [ 'kntnt_engagement_metrics_wp' => [ 'root' => '.entry-content', 'reading_speed' => 1000 ] ] ] );
		add_filter(
			'kntnt_engagement_metrics_wp_attributes',
			static function ( array $attributes ) use ( &$received ): array {
				$received = $attributes;
				unset( $attributes['data-root'] );
				return [ ...$attributes, 'data-scroll-depth-milestones' => '10 20 30', 'data-observe' => true ];
			},
		);
		kntnt_em_test_boot();
		do_action( 'wp_enqueue_scripts' );
		$core = kntnt_em_test_script_tags()['kntnt-engagement-metrics'];
		$this->assertSame( [ 'data-root' => '.entry-content', 'data-reading-speed' => '1000' ], $received );
		$this->assertArrayNotHasKey( 'data-root', $core );
		$this->assertSame( '1000', $core['data-reading-speed'] );
		$this->assertSame( '10 20 30', $core['data-scroll-depth-milestones'] );
		$this->assertTrue( $core['data-observe'] );
	}

	public function test_with_ga4_on_and_matomo_off_a_visitor_gets_the_core_and_the_ga4_add_on_deferred(): void {
		$options = [ 'kntnt_engagement_metrics_wp' => [ 'matomo' => false, 'gtag' => true ] ];
		$tags = $this->request( [ 'options' => $options ] );
		$this->assertSame( [ 'kntnt-engagement-metrics', 'kntnt-engagement-metrics-gtag' ], array_keys( $tags ) );
		$this->assertTrue( $tags['kntnt-engagement-metrics-gtag']['defer'] );
	}

	public function test_with_both_tools_on_a_visitor_gets_both_add_ons_and_with_neither_the_core_alone(): void {
		$both = [ 'kntnt_engagement_metrics_wp' => [ 'matomo' => true, 'gtag' => true ] ];
		$this->assertSame( [ 'kntnt-engagement-metrics', 'kntnt-engagement-metrics-matomo', 'kntnt-engagement-metrics-gtag' ], array_keys( $this->request( [ 'options' => $both ] ) ) );
		$neither = [ 'kntnt_engagement_metrics_wp' => [ 'matomo' => false, 'gtag' => false ] ];
		$this->assertSame( [ 'kntnt-engagement-metrics' ], array_keys( $this->request( [ 'options' => $neither ] ) ) );
	}

	public function test_the_measurement_ids_go_on_the_ga4_tag_only_and_none_leaves_the_attribute_out(): void {
		$options = [ 'kntnt_engagement_metrics_wp' => [ 'gtag' => true, 'measurement_ids' => 'G-AAA111 G-BBB222' ] ];
		$tags = $this->request( [ 'options' => $options ] );
		$this->assertSame( 'G-AAA111 G-BBB222', $tags['kntnt-engagement-metrics-gtag']['data-measurement-id'] );
		$this->assertArrayNotHasKey( 'data-measurement-id', $tags['kntnt-engagement-metrics'] );
		$options = [ 'kntnt_engagement_metrics_wp' => [ 'gtag' => true, 'measurement_ids' => '' ] ];
		$this->assertArrayNotHasKey( 'data-measurement-id', $this->request( [ 'options' => $options ] )['kntnt-engagement-metrics-gtag'] );
	}

	public function test_a_user_who_turned_the_overlay_on_gets_the_core_and_the_overlay_and_no_add_on(): void {
		$options = [ 'kntnt_engagement_metrics_wp' => [ 'matomo' => true, 'gtag' => true ] ];
		$tags = $this->request( [ ...self::OVERLAY_USER, 'options' => $options ] );
		$this->assertSame( [ 'kntnt-engagement-metrics', 'kntnt-engagement-metrics-overlay' ], array_keys( $tags ) );
		$this->assertTrue( $tags['kntnt-engagement-metrics-overlay']['defer'] );
		$path = 'js/' . Library::version() . '/kntnt-engagement-metrics-overlay.min.js';
		$this->assertSame( self::PLUGIN_URL . $path, $tags['kntnt-engagement-metrics-overlay']['src'] );
		$this->assertFileExists( dirname( __DIR__ ) . "/{$path}" );
	}

	public function test_the_overlay_needs_both_the_switch_and_the_capability(): void {
		$this->assertSame( [], $this->request( [ ...self::OVERLAY_USER, 'user_meta' => [] ] ) );
		$this->assertSame( [], $this->request( [ ...self::OVERLAY_USER, 'caps' => [ 'edit_posts' ] ] ) );
		$this->assertSame( [ 'kntnt-engagement-metrics', 'kntnt-engagement-metrics-matomo' ], array_keys( $this->request( [ ...self::OVERLAY_USER, 'logged_in' => false ] ) ) );
	}

	public function test_the_overlay_shows_only_on_the_views_that_are_measured(): void {
		$this->assertSame( [], $this->request( [ ...self::OVERLAY_USER, 'singular' => null ] ) );
		$this->assertSame( [], $this->request( [ ...self::OVERLAY_USER, 'singular' => 'magasin' ] ) );
		$this->assertSame( [], $this->request( [ ...self::OVERLAY_USER, 'feed' => true ] ) );
		$this->assertSame( [], $this->request( [ ...self::OVERLAY_USER, 'admin' => true ] ) );
	}

	public function test_a_page_with_the_overlay_sends_the_headers_against_caching_and_others_do_not(): void {
		$this->assertTrue( $this->template_redirect( self::OVERLAY_USER ) );
		$this->assertFalse( $this->template_redirect() );
		$this->assertFalse( $this->template_redirect( [ ...self::OVERLAY_USER, 'user_meta' => [] ] ) );
		$this->assertFalse( $this->template_redirect( [ ...self::OVERLAY_USER, 'singular' => null ] ) );
	}

	#[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
	public function test_a_page_with_the_overlay_tells_the_page_caches_not_to_store_it(): void {
		$this->template_redirect( self::OVERLAY_USER );
		$this->assertTrue( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE );
	}

	#[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
	public function test_a_page_that_prints_the_overlay_tells_the_page_caches_not_to_store_it_even_past_template_redirect(): void {
		// As when a theme renders the page from template_redirect, before the
		// plugin's callback, and exits, or changes the main query after it.
		$this->assertArrayHasKey( 'kntnt-engagement-metrics-overlay', $this->request( self::OVERLAY_USER ) );
		$this->assertTrue( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE );
	}

	#[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
	public function test_a_page_without_the_overlay_leaves_the_page_caches_alone(): void {
		$this->template_redirect();
		$this->template_redirect( [ ...self::OVERLAY_USER, 'user_meta' => [] ] );
		$this->request();
		$this->request( [ ...self::OVERLAY_USER, 'user_meta' => [] ] );
		$this->assertFalse( defined( 'DONOTCACHEPAGE' ) );
	}

	public function test_the_attributes_filter_cannot_change_anything_but_data_attributes(): void {
		kntnt_em_test_reset();
		add_filter( 'kntnt_engagement_metrics_wp_attributes', static fn(): array => [ 'src' => 'https://evil.test/x.js', 'onload' => 'alert(1)', 'data-start' => 'manual' ] );
		kntnt_em_test_boot();
		do_action( 'wp_enqueue_scripts' );
		$core = kntnt_em_test_script_tags()['kntnt-engagement-metrics'];
		$this->assertStringStartsWith( self::PLUGIN_URL . 'js/', $core['src'] );
		$this->assertArrayNotHasKey( 'onload', $core );
		$this->assertSame( 'manual', $core['data-start'] );
	}

}
