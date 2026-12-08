<?php
/**
 * Updates the plugin from its GitHub releases.
 *
 * The plugin is not on wordpress.org, so WordPress learns of a new version
 * here. This is the only request the plugin makes. It runs within
 * WordPress's own check for updates, once WordPress has saved the time of the
 * check and wordpress.org has answered: in the admin, from cron, and on a
 * request to wp-admin, admin-post.php included, when that check is due.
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
	 * cache exists because WordPress checks for updates several times a day
	 * and the dialog asks again, while GitHub allows 60 unauthenticated
	 * requests per hour.
	 *
	 * @since 0.2.0
	 */
	public const string RELEASE_TRANSIENT = 'kntnt_engagement_metrics_wp_release';

	/**
	 * The repository's ID on GitHub, which the releases are asked for by.
	 *
	 * Not its name: the name can change hands. If the organisation Kntnt were
	 * renamed or deleted, anyone could take the old name, create a
	 * repository of the same name, and publish a release that every site
	 * would install. The ID survives a rename or a transfer, and no one else
	 * can take it.
	 *
	 * @since 1.0.0
	 */
	private const int REPOSITORY_ID = 1483562701;

	/**
	 * A release's tag: `v` and three numbers, as `/code:release` tags. The
	 * version is offered as it is, and WordPress's Updates screen prints it
	 * without escaping, so a tag of any other form, such as one with markup,
	 * offers no update.
	 *
	 * @since 1.0.0
	 */
	private const string TAG = '/\Av(\d+\.\d+\.\d+)\z/';

	/**
	 * How long a release is cached: six hours, in seconds.
	 *
	 * @since 0.2.0
	 */
	private const int RELEASE_CACHE_TTL = 21600;

	/**
	 * How long a failed lookup is cached: 15 minutes, in seconds. Short, so
	 * that a GitHub that refused or was unreachable is asked again soon, but
	 * not on every check.
	 *
	 * @since 0.2.0
	 */
	private const int FAILURE_CACHE_TTL = 900;

	/**
	 * Cached instead of a release after a failed lookup. Any cached value
	 * that is neither an array nor false counts as this.
	 *
	 * @since 0.2.0
	 */
	private const string FAILURE_SENTINEL = 'unavailable';

	/**
	 * Gives the latest release as this plugin's update, when it has a zip.
	 *
	 * The callback of `update_plugins_github.com`, which WordPress applies for
	 * each plugin whose Update URI is on github.com, from within its own check
	 * for updates. It runs only once WordPress has saved the time of the
	 * check, so that the requests that start a check at the same time do not
	 * all ask GitHub, and only once wordpress.org has answered. WordPress
	 * compares the version with the installed one itself.
	 *
	 * @since 0.2.0
	 *
	 * @param mixed $update      The update so far, false when there is none.
	 * @param mixed $plugin_data The plugin's header.
	 * @param mixed $plugin_file The plugin asked about.
	 *
	 * @return mixed This plugin's update, or `$update`.
	 */
	public function check_for_updates( mixed $update, mixed $plugin_data, mixed $plugin_file ): mixed {

		$plugin = plugin_basename( Plugin::get_plugin_file() );
		if ( $plugin_file !== $plugin ) {
			return $update;
		}

		// Nothing to offer without a zip to install.
		$release = $this->latest_release();
		if ( $release === null || $release['package'] === null ) {
			return $update;
		}

		// `tested` means tested up to, so it carries the running WordPress.
		// The floors are the installed version's, since the release says its
		// own only once it is unpacked; check_package() refuses it then if the
		// site does not meet them.
		$header = Plugin::get_plugin_data();
		return [
			'slug' => dirname( $plugin ),
			'version' => $release['version'],
			'url' => $release['url'],
			'package' => $release['package'],
			'tested' => get_bloginfo( 'version' ),
			'requires' => $this->str_field( $header, 'RequiresWP' ),
			'requires_php' => $this->str_field( $header, 'RequiresPHP' ),
		];

	}

	/**
	 * Refuses this plugin's update when the new version's own header asks for
	 * a newer PHP or WordPress than the site has.
	 *
	 * The callback of `upgrader_source_selection`, which runs once the
	 * package is unpacked. WordPress makes this check itself only when it
	 * updates plugins in a batch, as the update button does. An automatic
	 * update, and the update link without JavaScript, would install the
	 * package anyway, and on a site that cannot run it the measurement would
	 * stop. Here WordPress's own check runs for this plugin on every path:
	 * the update fails, and the installed version stays.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $source        The unpacked package's directory, or an error.
	 * @param mixed $remote_source Where it was unpacked.
	 * @param mixed $upgrader      The upgrader.
	 * @param mixed $hook_extra    What is being updated.
	 *
	 * @return mixed `$source`, or the error that refuses it.
	 */
	public function check_package( mixed $source, mixed $remote_source, mixed $upgrader, mixed $hook_extra ): mixed {

		// An error from an earlier step passes through as it is.
		$plugin = plugin_basename( Plugin::get_plugin_file() );
		if ( ! is_string( $source ) || ! $upgrader instanceof \Plugin_Upgrader || ! is_array( $hook_extra ) || ( $hook_extra['plugin'] ?? null ) !== $plugin ) {
			return $source;
		}

		return $upgrader->check_package( $source );

	}

	/**
	 * Describes the latest release in the "View version details" dialog.
	 *
	 * The callback of `plugins_api`. The dialog asks wordpress.org, which
	 * does not know the plugin, so for this plugin's slug the answer is
	 * built here from the header and the cached release. Without a release
	 * it is an error, never a question to wordpress.org, where a plugin of
	 * the same slug would describe itself instead. Every other request
	 * passes through.
	 *
	 * @since 0.2.0
	 *
	 * @param mixed  $result The answer so far, false when there is none.
	 * @param string $action What is asked for.
	 * @param mixed  $args   The request, an object with a `slug`.
	 *
	 * @return mixed The description of this plugin, an error, or `$result`.
	 */
	public function plugin_information( mixed $result, string $action, mixed $args ): mixed {

		$slug = dirname( plugin_basename( Plugin::get_plugin_file() ) );
		if ( $action !== 'plugin_information' || ! is_object( $args ) || ( $args->slug ?? null ) !== $slug ) {
			return $result;
		}

		$release = $this->latest_release();
		if ( $release === null ) {
			return new \WP_Error( 'plugins_api_failed', __( 'The plugin’s releases on GitHub could not be reached. Try again in a few minutes.', 'kntnt-engagement-metrics-wp' ) );
		}

		// The release's notes are its section of CHANGELOG.md, in Markdown;
		// shown as paragraphs, they are readable enough.
		$plugin_data = Plugin::get_plugin_data();
		return (object) [
			'name' => $this->str_field( $plugin_data, 'Name' ),
			'slug' => $slug,
			'version' => $release['version'],
			'author' => $this->str_field( $plugin_data, 'Author' ),
			'homepage' => $this->str_field( $plugin_data, 'PluginURI' ),
			'requires' => $this->str_field( $plugin_data, 'RequiresWP' ),
			'requires_php' => $this->str_field( $plugin_data, 'RequiresPHP' ),
			'tested' => get_bloginfo( 'version' ),
			'download_link' => $release['package'] ?? '',
			'sections' => [
				'changelog' => wp_kses_post( wpautop( $release['notes'] ) ),
			],
		];

	}

	/**
	 * Gives the latest release, from the cache or from GitHub.
	 *
	 * Only what the plugin uses of the release is cached, once its tag has
	 * been found to be a version. A failed lookup is cached for a short time,
	 * so that a GitHub that refuses is not asked on every check, and logged
	 * at the level `debug`.
	 *
	 * @since 0.2.0
	 *
	 * @return array{version: string, url: string, notes: string, package: string|null}|null
	 *         The release, or null.
	 */
	private function latest_release(): ?array {

		// A release as this version caches it, a failure still in force, or
		// nothing. An array of another shape is a release as GitHub described
		// it, cached by 0.2, and is asked for again.
		$cached = get_site_transient( self::RELEASE_TRANSIENT );
		if ( $this->is_release( $cached ) ) {
			return $cached;
		}
		if ( $cached !== false && ! is_array( $cached ) ) {
			return null;
		}

		// A short timeout, because the request holds up the check.
		$id = self::REPOSITORY_ID;
		$response = wp_remote_get(
			"https://api.github.com/repositories/{$id}/releases/latest",
			[
				'timeout' => 5,
				'headers' => [ 'Accept' => 'application/vnd.github+json' ],
			],
		);

		if ( is_wp_error( $response ) ) {
			return $this->unavailable( "The lookup of the latest release failed: {$response->get_error_message()}." );
		}
		$status = wp_remote_retrieve_response_code( $response );
		if ( $status !== 200 ) {
			return $this->unavailable( "The lookup of the latest release failed with the status {$status}." );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$release = is_array( $data ) ? $this->release_from( $data ) : null;
		if ( $release === null ) {
			return $this->unavailable( 'The lookup of the latest release gave no release whose tag is a version.' );
		}

		set_site_transient( self::RELEASE_TRANSIENT, $release, self::RELEASE_CACHE_TTL );
		return $release;

	}

	/**
	 * Takes what the plugin uses from a release as GitHub describes it.
	 *
	 * @since 1.0.0
	 *
	 * @param array<mixed> $data The release.
	 *
	 * @return array{version: string, url: string, notes: string, package: string|null}|null
	 *         The release, or null when its tag is not a version.
	 */
	private function release_from( array $data ): ?array {

		$tag = $data['tag_name'] ?? null;
		if ( ! is_string( $tag ) || preg_match( self::TAG, $tag, $match ) !== 1 ) {
			return null;
		}

		return [
			'version' => $match[1],
			'url' => $this->str_field( $data, 'html_url' ),
			'notes' => $this->str_field( $data, 'body' ),
			'package' => $this->zip_url( $data ),
		];

	}

	/**
	 * Tells a release as this version caches it.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value The cached value.
	 *
	 * @return bool Whether it is one.
	 *
	 * @phpstan-assert-if-true array{version: string, url: string, notes: string, package: string|null} $value
	 */
	private function is_release( mixed $value ): bool {
		return is_array( $value )
			&& is_string( $value['version'] ?? null )
			&& preg_match( '/\A\d+\.\d+\.\d+\z/', $value['version'] ) === 1
			&& is_string( $value['url'] ?? null )
			&& is_string( $value['notes'] ?? null )
			&& array_key_exists( 'package', $value )
			&& ( $value['package'] === null || is_string( $value['package'] ) );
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
	 * Gives the address of the release's zip.
	 *
	 * @since 0.2.0
	 *
	 * @param array<mixed> $release The release as GitHub describes it.
	 *
	 * @return string|null The address of its first asset of the type
	 *                     `application/zip`, or null without one.
	 */
	private function zip_url( array $release ): ?string {

		$assets = $release['assets'] ?? null;
		$zip = is_array( $assets ) ? array_find( $assets, static fn( mixed $asset ): bool => is_array( $asset ) && ( $asset['content_type'] ?? null ) === 'application/zip' ) : null;
		$url = is_array( $zip ) ? $zip['browser_download_url'] ?? null : null;

		return is_string( $url ) && $url !== '' ? $url : null;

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
