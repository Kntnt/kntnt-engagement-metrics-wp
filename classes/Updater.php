<?php
/**
 * Updates the plugin from its GitHub releases.
 *
 * The plugin is not on wordpress.org, so WordPress learns of a new version
 * here. This is the only request the plugin makes, and it runs where
 * WordPress checks for updates, in the admin and from cron, never for a
 * visitor.
 *
 * @package Kntnt\Engagement_Metrics_WP
 * @since   0.2.0
 */

declare( strict_types = 1 );

namespace Kntnt\Engagement_Metrics_WP;

// Prevent direct file access outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Offers the latest GitHub release as an update, and describes it.
 *
 * The release's zip is found by its content type, not its name, so the
 * file keeps the same name in every release, as `bin/build-release-assets`
 * builds it.
 *
 * @since 0.2.0
 */
final class Updater {

	/**
	 * The site transient that caches the latest release.
	 *
	 * Public, so that uninstall.php and the tests name the same key. The
	 * cache exists because the update filter runs several times per admin
	 * page, while GitHub allows 60 unauthenticated requests per hour.
	 *
	 * @since 0.2.0
	 */
	public const string RELEASE_TRANSIENT = 'kntnt_engagement_metrics_wp_release';

	/**
	 * How long a release is cached: six hours, in seconds.
	 *
	 * @since 0.2.0
	 */
	private const int RELEASE_CACHE_TTL = 21600;

	/**
	 * How long a failed lookup is cached: 15 minutes, in seconds. Short, so
	 * that a GitHub that refused or was unreachable is asked again soon, but
	 * not on every page.
	 *
	 * @since 0.2.0
	 */
	private const int FAILURE_CACHE_TTL = 900;

	/**
	 * Cached instead of a release after a failed lookup. Any cached value
	 * that is not an array counts as this.
	 *
	 * @since 0.2.0
	 */
	private const string FAILURE_SENTINEL = 'unavailable';

	/**
	 * Adds the latest release to WordPress's list of updates, when it is
	 * newer than the installed version and has a zip.
	 *
	 * The callback of `pre_set_site_transient_update_plugins`. The value is
	 * `mixed`, because any code can set the transient to something other
	 * than an object, such as false to clear it.
	 *
	 * @since 0.2.0
	 *
	 * @param mixed $transient The update transient.
	 *
	 * @return mixed The transient, with this plugin's update when there is
	 *               one.
	 */
	public function check_for_updates( mixed $transient ): mixed {

		// Only WordPress's own object, after a check that listed the
		// installed plugins, is worth adding to.
		if ( ! $transient instanceof \stdClass || empty( $transient->checked ) ) {
			return $transient;
		}

		$plugin_data = Plugin::get_plugin_data();
		$release = $this->latest_release();
		if ( $release === null ) {
			return $transient;
		}

		// Nothing to offer unless the release is newer and installable.
		$version = $this->version( $release );
		$package = $this->zip_url( $release );
		if ( $package === null || ! version_compare( $this->str_field( $plugin_data, 'Version' ), $version, '<' ) ) {
			return $transient;
		}

		// `tested` means tested up to, so it carries the running WordPress.
		// The floors come from the header, so that WordPress never installs
		// the update on a site that no longer meets them.
		$plugin = plugin_basename( Plugin::get_plugin_file() );
		$update = (object) [
			'slug' => dirname( $plugin ),
			'plugin' => $plugin,
			'new_version' => $version,
			'url' => $this->str_field( $release, 'html_url' ),
			'package' => $package,
			'tested' => get_bloginfo( 'version' ),
			'requires' => $this->str_field( $plugin_data, 'RequiresWP' ),
			'requires_php' => $this->str_field( $plugin_data, 'RequiresPHP' ),
		];

		// The union keeps this update over any earlier one for the plugin.
		$responses = is_array( $transient->response ?? null ) ? $transient->response : [];
		$transient->response = [ $plugin => $update ] + $responses;

		return $transient;

	}

	/**
	 * Describes the latest release in the "View version details" dialog.
	 *
	 * The callback of `plugins_api`. The dialog asks wordpress.org, which
	 * does not know the plugin, so for this plugin's slug the answer is
	 * built here from the header and the cached release. Every other
	 * request passes through.
	 *
	 * @since 0.2.0
	 *
	 * @param mixed  $result The answer so far, false when there is none.
	 * @param string $action What is asked for.
	 * @param mixed  $args   The request, an object with a `slug`.
	 *
	 * @return mixed The description of this plugin, or `$result`.
	 */
	public function plugin_information( mixed $result, string $action, mixed $args ): mixed {

		$slug = dirname( plugin_basename( Plugin::get_plugin_file() ) );
		if ( $action !== 'plugin_information' || ! is_object( $args ) || ( $args->slug ?? null ) !== $slug ) {
			return $result;
		}

		$release = $this->latest_release();
		if ( $release === null ) {
			return $result;
		}

		// The release's notes are its section of CHANGELOG.md, in Markdown;
		// shown as paragraphs, they are readable enough.
		$plugin_data = Plugin::get_plugin_data();
		return (object) [
			'name' => $this->str_field( $plugin_data, 'Name' ),
			'slug' => $slug,
			'version' => $this->version( $release ),
			'author' => $this->str_field( $plugin_data, 'Author' ),
			'homepage' => $this->str_field( $plugin_data, 'PluginURI' ),
			'requires' => $this->str_field( $plugin_data, 'RequiresWP' ),
			'requires_php' => $this->str_field( $plugin_data, 'RequiresPHP' ),
			'tested' => get_bloginfo( 'version' ),
			'download_link' => $this->zip_url( $release ) ?? '',
			'sections' => [
				'changelog' => wp_kses_post( wpautop( $this->str_field( $release, 'body' ) ) ),
			],
		];

	}

	/**
	 * Gives the latest release, from the cache or from GitHub.
	 *
	 * A failed lookup is cached for a short time, so that a GitHub that
	 * refuses is not asked on every page, and logged at the level `debug`.
	 *
	 * @since 0.2.0
	 *
	 * @return array<mixed>|null The release as GitHub describes it, or null.
	 */
	private function latest_release(): ?array {

		// A cached array is a release; anything else cached is a failure
		// still in force.
		$cached = get_site_transient( self::RELEASE_TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		if ( $cached !== false ) {
			return null;
		}

		$repository = $this->repository();
		if ( $repository === null ) {
			return null;
		}

		// A short timeout, because the request holds up an admin page.
		$response = wp_remote_get(
			"https://api.github.com/repos/{$repository}/releases/latest",
			[
				'timeout' => 5,
				'headers' => [ 'Accept' => 'application/vnd.github+json' ],
			],
		);

		if ( is_wp_error( $response ) ) {
			return $this->unavailable( "The lookup of the latest release of {$repository} failed: {$response->get_error_message()}." );
		}
		$status = wp_remote_retrieve_response_code( $response );
		if ( $status !== 200 ) {
			return $this->unavailable( "The lookup of the latest release of {$repository} failed with the status {$status}." );
		}

		$release = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $release ) || ! isset( $release['tag_name'] ) ) {
			return $this->unavailable( "The lookup of the latest release of {$repository} gave no release." );
		}

		set_site_transient( self::RELEASE_TRANSIENT, $release, self::RELEASE_CACHE_TTL );
		return $release;

	}

	/**
	 * Logs a failed lookup at the level `debug`, and caches it for a short
	 * time.
	 *
	 * @since 0.2.0
	 *
	 * @param string $message What went wrong.
	 *
	 * @return null No release, for the caller to return.
	 */
	private function unavailable( string $message ): null {
		Plugin::debug( $message );
		set_site_transient( self::RELEASE_TRANSIENT, self::FAILURE_SENTINEL, self::FAILURE_CACHE_TTL );
		return null;
	}

	/**
	 * Gives the release's version, its tag without the leading `v`.
	 *
	 * @since 0.2.0
	 *
	 * @param array<mixed> $release The release.
	 *
	 * @return string The version, such as `1.2.3`.
	 */
	private function version( array $release ): string {
		return ltrim( $this->str_field( $release, 'tag_name' ), 'v' );
	}

	/**
	 * Gives the address of the release's zip.
	 *
	 * @since 0.2.0
	 *
	 * @param array<mixed> $release The release.
	 *
	 * @return string|null The address of its first asset of the type
	 *                     `application/zip`, or null without one.
	 */
	private function zip_url( array $release ): ?string {

		$assets = $release['assets'] ?? null;
		$zip = is_array( $assets ) ? array_find( $assets, static fn( mixed $asset ): bool => is_array( $asset ) && ( $asset['content_type'] ?? null ) === 'application/zip' ) : null;
		$url = is_array( $zip ) ? $zip['browser_download_url'] ?? null : null;

		return is_string( $url ) ? $url : null;

	}

	/**
	 * Gives the GitHub repository from the header's Plugin URI.
	 *
	 * @since 0.2.0
	 *
	 * @return string|null The repository as `owner/name`, or null when the
	 *                     Plugin URI is not a GitHub repository.
	 */
	private function repository(): ?string {

		$uri = $this->str_field( Plugin::get_plugin_data(), 'PluginURI' );
		if ( wp_parse_url( $uri, PHP_URL_HOST ) !== 'github.com' ) {
			return null;
		}

		$path = wp_parse_url( $uri, PHP_URL_PATH );
		$parts = is_string( $path ) ? explode( '/', trim( $path, '/' ) ) : [];
		return count( $parts ) >= 2 ? "{$parts[0]}/{$parts[1]}" : null;

	}

	/**
	 * Reads a string from an array of unknown values.
	 *
	 * @since 0.2.0
	 *
	 * @param array<mixed> $data The array.
	 * @param string       $key  The key.
	 *
	 * @return string The value, or an empty string when it is missing or not
	 *                a string.
	 */
	private function str_field( array $data, string $key ): string {
		$value = $data[ $key ] ?? null;
		return is_string( $value ) ? $value : '';
	}

}
