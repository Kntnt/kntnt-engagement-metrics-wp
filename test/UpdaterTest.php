<?php
/**
 * Updates from the plugin's GitHub releases, through WordPress's hooks.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

use Kntnt\Engagement_Metrics_WP\Plugin;
use Kntnt\Engagement_Metrics_WP\Updater;
use PHPUnit\Framework\TestCase;

/**
 * WordPress's update check and its "View version details" dialog, with
 * GitHub's answer set by the test.
 */
final class UpdaterTest extends TestCase {

	private const string PLUGIN = 'kntnt-engagement-metrics-wp/kntnt-engagement-metrics-wp.php';

	/**
	 * The latest release, asked for by the repository's ID, which its name's
	 * next owner cannot take.
	 */
	private const string LATEST = 'https://api.github.com/repositories/1483562701/releases/latest';

	private const string ZIP = 'https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/download/v9.0.0/kntnt-engagement-metrics-wp.zip';

	/**
	 * The main file at the release's tag, whose header holds the new
	 * version's floors.
	 */
	private const string HEADER = 'https://api.github.com/repositories/1483562701/contents/kntnt-engagement-metrics-wp.php?ref=v9.0.0';

	/**
	 * The main file at a release's tag, as far as its header.
	 *
	 * @param string $wp  Its `Requires at least`.
	 * @param string $php Its `Requires PHP`.
	 *
	 * @return array<string, mixed> GitHub's answer.
	 */
	private function header( string $wp = '6.5', string $php = '8.5' ): array {
		$text = "<?php\n/**\n * Plugin Name:       Kntnt Engagement Metrics\n * Version:           9.0.0\n * Requires at least: {$wp}\n * Requires PHP:      {$php}\n */\n";
		return [ 'code' => 200, 'body' => $text ];
	}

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
	 * Starts a request in which GitHub gives the answers.
	 *
	 * @param array<string, mixed>|WP_Error      $http   GitHub's answer about the latest release.
	 * @param array<string, mixed>|WP_Error|null $header Its answer about the main file at v9.0.0.
	 */
	private function boot( array|WP_Error $http, array|WP_Error|null $header = null ): void {
		kntnt_em_test_reset(
			[
				'http' => $http,
				'http_by_url' => [ self::HEADER => $header ?? $this->header() ],
			],
		);
		kntnt_em_test_boot();
	}

	/**
	 * WordPress's question to the plugins whose Update URI is on github.com,
	 * as wp_update_plugins() asks it for each, after wordpress.org has
	 * answered.
	 *
	 * @param string $plugin The plugin asked about.
	 * @param mixed  $update The answer so far.
	 *
	 * @return mixed The answer.
	 */
	private function offer( string $plugin = self::PLUGIN, mixed $update = false ): mixed {
		return apply_filters( 'update_plugins_github.com', $update, [ 'Version' => '0.1.0' ], $plugin, [] );
	}

	public function test_a_release_with_a_zip_is_offered_with_its_version_and_its_own_floors(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ] );
		$update = $this->offer();
		$this->assertIsArray( $update );
		$this->assertSame( 'kntnt-engagement-metrics-wp', $update['slug'] );
		$this->assertSame( '9.0.0', $update['version'] );
		$this->assertSame( self::ZIP, $update['package'] );
		$this->assertSame( 'https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/tag/v9.0.0', $update['url'] );
		$this->assertSame( '6.5', $update['requires'] );
		$this->assertSame( '8.5', $update['requires_php'] );
	}

	public function test_a_release_that_needs_a_newer_php_is_offered_with_that_floor_so_that_wordpress_does_not_install_it(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ], $this->header( '6.4', '99.0' ) );
		$this->assertSame( '99.0', $this->offer()['requires_php'] );
	}

	public function test_a_release_that_needs_a_newer_wordpress_is_not_offered_since_wordpress_would_install_it_anyway(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ], $this->header( '99.0', '8.4' ) );
		$update = $this->offer();

		// The installed version, as wordpress.org gives a plugin whose new
		// version the site cannot run, so that WordPress files it under no
		// update and the Plugins screen keeps the plugin's update controls.
		$this->assertIsArray( $update );
		$this->assertSame( Plugin::get_plugin_data()['Version'], $update['version'] );
		$this->assertSame( '', $update['package'] );
		$this->assertSame( '6.4', $update['requires'] );
		$this->assertSame( '8.4', $update['requires_php'] );
	}

	public function test_a_release_whose_floors_cannot_be_read_offers_nothing_and_is_not_asked_for_again_for_15_minutes(): void {
		$headers = [
			[ 'code' => 404, 'body' => '' ],
			new WP_Error( 'http_request_failed', 'timed out' ),
			[ 'code' => 200, 'body' => "<?php\n/**\n * Plugin Name: Kntnt Engagement Metrics\n */\n" ],
			$this->header( '6.4', '8.4<script>' ),
			$this->header( 'latest', '8.4' ),
		];
		foreach ( $headers as $header ) {
			$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ], $header );
			$this->assertFalse( $this->offer() );
			$this->assertFalse( $this->offer() );
			$this->assertSame( 900, $GLOBALS['kntnt_em_test']['site_transients'][ Updater::RELEASE_TRANSIENT ]['expiration'] );
			$this->assertSame( [ self::LATEST, self::HEADER ], $GLOBALS['kntnt_em_test']['requests'] );
		}
	}

	public function test_the_release_is_asked_for_by_the_repositorys_id_not_its_name(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ] );
		$this->offer();
		$this->assertSame( [ self::LATEST, self::HEADER ], $GLOBALS['kntnt_em_test']['requests'] );
	}

	public function test_another_plugin_updated_from_github_is_left_alone_without_a_request(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ] );
		$this->assertFalse( $this->offer( 'other/other.php' ) );
		$theirs = [ 'version' => '2.0.0' ];
		$this->assertSame( $theirs, $this->offer( 'other/other.php', $theirs ) );
		$this->assertSame( [], $GLOBALS['kntnt_em_test']['requests'] );
	}

	public function test_a_release_without_a_zip_offers_nothing(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release( assets: [] ) ) ] );
		$this->assertFalse( $this->offer() );
	}

	public function test_a_tag_that_is_not_v_and_three_numbers_offers_nothing_and_is_not_asked_for_again_for_15_minutes(): void {
		$tags = [ 'v9.0.0<img src=x onerror=alert(1)>', 'v9.0.0"', "v9.0.0\n", '9.0.0', 'vv9.0.0', 'v9.0', 'v9.0.0-beta', 'release', 9, null ];
		foreach ( $tags as $tag ) {
			$this->boot( [ 'code' => 200, 'body' => json_encode( [ ...$this->release(), 'tag_name' => $tag ] ) ] );
			$this->assertFalse( $this->offer(), var_export( $tag, true ) );
			$this->assertFalse( $this->offer() );
			$this->assertSame( 900, $GLOBALS['kntnt_em_test']['site_transients'][ Updater::RELEASE_TRANSIENT ]['expiration'] );
			$this->assertCount( 1, $GLOBALS['kntnt_em_test']['requests'] );
		}
	}

	public function test_the_release_is_cached_for_six_hours_and_asked_for_once(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ] );
		$this->offer();
		$this->assertSame( '9.0.0', $this->offer()['version'] );
		$this->assertSame( 21600, $GLOBALS['kntnt_em_test']['site_transients'][ Updater::RELEASE_TRANSIENT ]['expiration'] );
		$this->assertCount( 2, $GLOBALS['kntnt_em_test']['requests'] );
	}

	public function test_a_failed_lookup_offers_nothing_and_is_not_repeated_for_15_minutes(): void {
		foreach ( [ [ 'code' => 403, 'body' => '' ], new WP_Error( 'http_request_failed', 'timed out' ), [ 'code' => 200, 'body' => 'not json' ] ] as $http ) {
			$this->boot( $http );
			$this->assertFalse( $this->offer() );
			$this->assertFalse( $this->offer() );
			$this->assertSame( 900, $GLOBALS['kntnt_em_test']['site_transients'][ Updater::RELEASE_TRANSIENT ]['expiration'] );
			$this->assertCount( 1, $GLOBALS['kntnt_em_test']['requests'] );
		}
	}

	public function test_a_release_cached_as_github_described_it_by_an_earlier_version_is_asked_for_again(): void {
		kntnt_em_test_reset(
			[
				'http' => [ 'code' => 200, 'body' => json_encode( $this->release() ) ],
				'http_by_url' => [ self::HEADER => $this->header() ],
				'site_transients' => [ Updater::RELEASE_TRANSIENT => [ 'value' => $this->release( 'v8.0.0' ), 'expiration' => 21600 ] ],
			],
		);
		kntnt_em_test_boot();
		$this->assertSame( '9.0.0', $this->offer()['version'] );
		$this->assertCount( 2, $GLOBALS['kntnt_em_test']['requests'] );
	}

	public function test_the_version_details_describe_the_release_for_this_plugin_only(): void {
		$this->boot( [ 'code' => 200, 'body' => json_encode( $this->release() ) ] );
		$info = apply_filters( 'plugins_api', false, 'plugin_information', (object) [ 'slug' => 'kntnt-engagement-metrics-wp' ] );
		$this->assertSame( 'Kntnt Engagement Metrics', $info->name );
		$this->assertSame( '9.0.0', $info->version );
		$this->assertSame( self::ZIP, $info->download_link );
		$this->assertSame( 'https://github.com/Kntnt/kntnt-engagement-metrics-wp', $info->homepage );
		$this->assertSame( '6.5', $info->requires );
		$this->assertSame( '8.5', $info->requires_php );
		$this->assertStringContainsString( 'Something new.', $info->sections['changelog'] );

		$this->assertFalse( apply_filters( 'plugins_api', false, 'plugin_information', (object) [ 'slug' => 'akismet' ] ) );
		$this->assertFalse( apply_filters( 'plugins_api', false, 'query_plugins', (object) [ 'slug' => 'kntnt-engagement-metrics-wp' ] ) );
	}

	public function test_without_a_release_the_version_details_say_so_rather_than_ask_wordpress_org_for_the_slug(): void {
		foreach ( [ [ 'code' => 403, 'body' => '' ], [ 'code' => 200, 'body' => json_encode( [ ...$this->release(), 'tag_name' => 'latest' ] ) ] ] as $http ) {
			$this->boot( $http );
			$info = apply_filters( 'plugins_api', false, 'plugin_information', (object) [ 'slug' => 'kntnt-engagement-metrics-wp' ] );
			$this->assertInstanceOf( WP_Error::class, $info );
		}
	}

	public function test_the_update_filters_are_added_on_the_front_end_too_since_cron_checks_there(): void {
		$this->boot( [ 'code' => 404, 'body' => '' ] );
		$this->assertArrayHasKey( 'update_plugins_github.com', $GLOBALS['kntnt_em_test']['hooks'] );
		$this->assertArrayHasKey( 'plugins_api', $GLOBALS['kntnt_em_test']['hooks'] );

		// Not where WordPress's check of its own can run it before it has
		// saved the time of the check, and on an anonymous request.
		$this->assertArrayNotHasKey( 'pre_set_site_transient_update_plugins', $GLOBALS['kntnt_em_test']['hooks'] );
	}

}
