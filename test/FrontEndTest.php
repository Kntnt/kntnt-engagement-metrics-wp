<?php
/**
 * The front end through WordPress's hooks: which script tags a request gets,
 * and with which attributes.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

use Kntnt\Engagement_Metrics_WP\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * A request is set up, the plugin wired, and WordPress's enqueueing run.
 */
final class FrontEndTest extends TestCase {

	private const string JS = 'https://example.test/wp-content/plugins/kntnt-engagement-metrics-wp/js/';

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
		new Plugin( dirname( __DIR__ ) . '/kntnt-engagement-metrics-wp.php' );
		do_action( 'wp_enqueue_scripts' );
		return kntnt_em_test_script_tags();
	}

	public function test_a_visitor_on_a_post_gets_the_core_and_the_matomo_add_on_deferred(): void {
		$tags = $this->request();
		$this->assertSame( [ 'kntnt-engagement-metrics', 'kntnt-engagement-metrics-matomo' ], array_keys( $tags ) );
		$this->assertStringStartsWith( self::JS . 'kntnt-engagement-metrics.min.js?ver=', $tags['kntnt-engagement-metrics']['src'] );
		$this->assertStringStartsWith( self::JS . 'kntnt-engagement-metrics-matomo.min.js?ver=', $tags['kntnt-engagement-metrics-matomo']['src'] );
		$this->assertTrue( $tags['kntnt-engagement-metrics']['defer'] );
		$this->assertTrue( $tags['kntnt-engagement-metrics-matomo']['defer'] );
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
		new Plugin( dirname( __DIR__ ) . '/kntnt-engagement-metrics-wp.php' );
		do_action( 'wp_enqueue_scripts' );
		$core = kntnt_em_test_script_tags()['kntnt-engagement-metrics'];
		$this->assertSame( [ 'data-root' => '.entry-content', 'data-reading-speed' => '1000' ], $received );
		$this->assertArrayNotHasKey( 'data-root', $core );
		$this->assertSame( '1000', $core['data-reading-speed'] );
		$this->assertSame( '10 20 30', $core['data-scroll-depth-milestones'] );
		$this->assertTrue( $core['data-observe'] );
	}

	public function test_the_attributes_filter_cannot_change_anything_but_data_attributes(): void {
		kntnt_em_test_reset();
		add_filter( 'kntnt_engagement_metrics_wp_attributes', static fn(): array => [ 'src' => 'https://evil.test/x.js', 'onload' => 'alert(1)', 'data-start' => 'manual' ] );
		new Plugin( dirname( __DIR__ ) . '/kntnt-engagement-metrics-wp.php' );
		do_action( 'wp_enqueue_scripts' );
		$core = kntnt_em_test_script_tags()['kntnt-engagement-metrics'];
		$this->assertStringStartsWith( self::JS, $core['src'] );
		$this->assertArrayNotHasKey( 'onload', $core );
		$this->assertSame( 'manual', $core['data-start'] );
	}

}
