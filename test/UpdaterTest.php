<?php
/**
 * Updates from the plugin's GitHub releases, through WordPress's hooks.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

use Kntnt\Engagement_Metrics_WP\Updater;
use PHPUnit\Framework\TestCase;

/**
 * WordPress's update check and its "View version details" dialog, with
 * GitHub's answer set by the test.
 */
final class UpdaterTest extends TestCase {

	private const string PLUGIN = 'kntnt-engagement-metrics-wp/kntnt-engagement-metrics-wp.php';

	private const string LATEST = 'https://api.github.com/repos/Kntnt/kntnt-engagement-metrics-wp/releases/latest';

	private const string ZIP = 'https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/download/v9.0.0/kntnt-engagement-metrics-wp.zip';

	/**
	 * A release as GitHub's API describes it.
	 *
	 * @param string                           $tag    Its tag.
	 * @param array<int, array<string, mixed>> $assets Its files.
	 *
	 * @return array<string, mixed> The release.
	 */
	private function release( string $tag = 'v9.0.0', ?array $assets = null ): array {
		return [
			'tag_name' => $tag,
			'html_url' => "https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/tag/{$tag}",
			'body' => "### Added\n\n- Something new.",
			'assets' => $assets ?? [
				[ 'name' => 'SHA256SUMS', 'content_type' => 'text/plain', 'browser_download_url' => 'https://example.test/sums' ],
				[ 'name' => 'kntnt-engagement-metrics-wp.zip', 'content_type' => 'application/zip', 'browser_download_url' => self::ZIP ],
			],
		];
	}

	/**
	 * Starts a request in which GitHub gives the answer.
	 *
	 * @param array<string, mixed>|WP_Error $http GitHub's answer.
	 */
	private function boot( array|WP_Error $http ): void {
		kntnt_em_test_reset( [ 'http' => $http ] );
		kntnt_em_test_boot();
	}

	/**
	 * WordPress's update transient after a check that listed the plugins.
	 *
	 * @return stdClass The transient.
	 */
	private function checked(): stdClass {
		$transient = new stdClass();
		$transient->checked = [ self::PLUGIN => '0.1.0' ];
		$transient->response = [];
		return $transient;
	}

	public function test_a_newer_release_with_a_zip_is_offered_with_the_headers_floors(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ] );
		$transient = apply_filters( 'pre_set_site_transient_update_plugins', $this->checked() );
		$update = $transient->response[ self::PLUGIN ];
		$this->assertSame( 'kntnt-engagement-metrics-wp', $update->slug );
		$this->assertSame( self::PLUGIN, $update->plugin );
		$this->assertSame( '9.0.0', $update->new_version );
		$this->assertSame( self::ZIP, $update->package );
		$this->assertSame( '6.4', $update->requires );
		$this->assertSame( '8.4', $update->requires_php );
		$this->assertSame( [ self::LATEST ], $GLOBALS['kntnt_em_test']['requests'] );
	}

	public function test_a_release_that_is_not_newer_is_not_offered(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release( 'v0.1.0' ) ) ] );
		$transient = apply_filters( 'pre_set_site_transient_update_plugins', $this->checked() );
		$this->assertSame( [], $transient->response );
	}

	public function test_a_release_without_a_zip_is_not_offered(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release( assets: [] ) ) ] );
		$transient = apply_filters( 'pre_set_site_transient_update_plugins', $this->checked() );
		$this->assertSame( [], $transient->response );
	}

	public function test_a_transient_that_is_not_wordpresss_object_passes_through_without_a_request(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ] );
		$this->assertFalse( apply_filters( 'pre_set_site_transient_update_plugins', false ) );
		$unchecked = new stdClass();
		$this->assertSame( $unchecked, apply_filters( 'pre_set_site_transient_update_plugins', $unchecked ) );
		$this->assertSame( [], $GLOBALS['kntnt_em_test']['requests'] );
	}

	public function test_the_release_is_cached_for_six_hours_and_asked_for_once(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ] );
		apply_filters( 'pre_set_site_transient_update_plugins', $this->checked() );
		$transient = apply_filters( 'pre_set_site_transient_update_plugins', $this->checked() );
		$this->assertSame( '9.0.0', $transient->response[ self::PLUGIN ]->new_version );
		$this->assertSame( 21600, $GLOBALS['kntnt_em_test']['site_transients'][ Updater::RELEASE_TRANSIENT ]['expiration'] );
		$this->assertCount( 1, $GLOBALS['kntnt_em_test']['requests'] );
	}

	public function test_a_failed_lookup_offers_nothing_and_is_not_repeated_for_15_minutes(): void {
		foreach ( [ [ 'code' => 403, 'body' => '' ], new WP_Error( 'http_request_failed', 'timed out' ), [ 'code' => 200, 'body' => 'not json' ] ] as $http ) {
			$this->boot( $http );
			$transient = apply_filters( 'pre_set_site_transient_update_plugins', $this->checked() );
			apply_filters( 'pre_set_site_transient_update_plugins', $this->checked() );
			$this->assertSame( [], $transient->response );
			$this->assertSame( 900, $GLOBALS['kntnt_em_test']['site_transients'][ Updater::RELEASE_TRANSIENT ]['expiration'] );
			$this->assertCount( 1, $GLOBALS['kntnt_em_test']['requests'] );
		}
	}

	public function test_the_version_details_describe_the_release_for_this_plugin_only(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ] );
		$info = apply_filters( 'plugins_api', false, 'plugin_information', (object) [ 'slug' => 'kntnt-engagement-metrics-wp' ] );
		$this->assertSame( 'Kntnt Engagement Metrics', $info->name );
		$this->assertSame( '9.0.0', $info->version );
		$this->assertSame( self::ZIP, $info->download_link );
		$this->assertSame( 'https://github.com/Kntnt/kntnt-engagement-metrics-wp', $info->homepage );
		$this->assertStringContainsString( 'Something new.', $info->sections['changelog'] );

		$this->assertFalse( apply_filters( 'plugins_api', false, 'plugin_information', (object) [ 'slug' => 'akismet' ] ) );
		$this->assertFalse( apply_filters( 'plugins_api', false, 'query_plugins', (object) [ 'slug' => 'kntnt-engagement-metrics-wp' ] ) );
	}

	public function test_the_update_filters_are_added_on_the_front_end_too_since_cron_checks_there(): void {
		$this->boot( [ 'code' => 404, 'body' => '' ] );
		$this->assertArrayHasKey( 'pre_set_site_transient_update_plugins', $GLOBALS['kntnt_em_test']['hooks'] );
		$this->assertArrayHasKey( 'plugins_api', $GLOBALS['kntnt_em_test']['hooks'] );
	}

}
