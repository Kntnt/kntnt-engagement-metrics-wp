<?php
/**
 * Updates the plugin from its GitHub releases.
 *
 * The plugin is not on wordpress.org, so WordPress learns of a new version
 * here. These are the only requests the plugin makes. They run within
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
	 * A floor in the header, such as `8.4` or `6.4.2`. WordPress prints it,
	 * so a floor of any other form offers no update either.
	 *
	 * @since 1.0.0
	 */
	private const string FLOOR = '/\A\d+(?:\.\d+){0,2}\z/';

	/**
	 * How much of the main file WordPress reads for its header, in bytes, and
	 * so how much of it is kept.
	 *
	 * @since 1.0.0
	 */
	private const int HEADER_BYTES = 8192;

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

		// Nor a version that needs a newer WordPress: WordPress checks only
		// an update's PHP floor before it installs it, in an automatic update
		// and in the update link, and would install it on a site that cannot
		// run it. The installed version is given instead, as wordpress.org
		// gives it, so that WordPress files the plugin under no update and the
		// Plugins screen keeps its controls for automatic updates.
		if ( ! is_wp_version_compatible( $release['requires'] ) ) {
			return $this->installed( $plugin, $release['url'] );
		}

		// The new version's own floors, from its header at its tag, from
		// which its zip is built. With a PHP floor that the site does not
		// meet, WordPress says so, and none of its own ways to update, nor
		// WP-CLI, installs it. `tested` means tested up to, so it carries the
		// running WordPress.
		return [
			'slug' => dirname( $plugin ),
			'version' => $release['version'],
			'url' => $release['url'],
			'package' => $release['package'],
			'tested' => get_bloginfo( 'version' ),
			'requires' => $release['requires'],
			'requires_php' => $release['requires_php'],
		];

	}

	/**
	 * The installed version as an update, which WordPress files under no
	 * update.
	 *
	 * @since 1.0.0
	 *
	 * @param string $plugin The plugin's basename.
	 * @param string $url    The latest release's page.
	 *
	 * @return array<string, string> The update.
	 */
	private function installed( string $plugin, string $url ): array {
		$header = Plugin::get_plugin_data();
		return [
			'slug' => dirname( $plugin ),
			'version' => $this->str_field( $header, 'Version' ),
			'url' => $url,
			'package' => '',
			'tested' => get_bloginfo( 'version' ),
			'requires' => $this->str_field( $header, 'RequiresWP' ),
			'requires_php' => $this->str_field( $header, 'RequiresPHP' ),
		];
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
			'requires' => $release['requires'],
			'requires_php' => $release['requires_php'],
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
	 * been found to be a version and its floors have been read. A failed
	 * lookup is cached for a short time, so that a GitHub that refuses is
	 * not asked on every check, and logged at the level `debug`.
	 *
	 * @since 0.2.0
	 *
	 * @return array{version: string, url: string, notes: string, package: string|null, requires: string, requires_php: string}|null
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

		$floors = $this->floors( $release['version'] );
		if ( $floors === null ) {
			return $this->unavailable( "The floors of version {$release['version']} could not be read from its header." );
		}

		$release = [ ...$release, ...$floors ];
		set_site_transient( self::RELEASE_TRANSIENT, $release, self::RELEASE_CACHE_TTL );
		return $release;

	}

	/**
	 * Reads a version's floors from its main file's header at its tag.
	 *
	 * The release says them nowhere else before its zip is unpacked, and the
	 * zip is built from that tag. Only the start of the file is kept, as much
	 * as WordPress reads for a header.
	 *
	 * @since 1.0.0
	 *
	 * @param string $version The version, whose tag is `v` and it.
	 *
	 * @return array{requires: string, requires_php: string}|null The floors,
	 *         or null when they cannot be read or are not versions.
	 */
	private function floors( string $version ): ?array {

		$id = self::REPOSITORY_ID;
		$file = rawurlencode( basename( Plugin::get_plugin_file() ) );
		$response = wp_remote_get(
			"https://api.github.com/repositories/{$id}/contents/{$file}?ref=v{$version}",
			[
				'timeout' => 5,
				'headers' => [ 'Accept' => 'application/vnd.github.raw+json' ],
				'limit_response_size' => self::HEADER_BYTES,
			],
		);
		if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
			return null;
		}

		$header = substr( wp_remote_retrieve_body( $response ), 0, self::HEADER_BYTES );
		$floors = [
			'requires' => $this->header_field( $header, 'Requires at least' ),
			'requires_php' => $this->header_field( $header, 'Requires PHP' ),
		];

		return array_all( $floors, static fn( string $floor ): bool => preg_match( self::FLOOR, $floor ) === 1 ) ? $floors : null;

	}

	/**
	 * Reads a field from a plugin's header, as WordPress's get_file_data()
	 * reads it from a file.
	 *
	 * @since 1.0.0
	 *
	 * @param string $header The start of the file.
	 * @param string $field  The field's name.
	 *
	 * @return string Its value, or an empty string without one.
	 */
	private function header_field( string $header, string $field ): string {
		if ( preg_match( '/^(?:[ \t]*<\?php)?[ \t\/*#@]*' . preg_quote( $field, '/' ) . ':(.*)$/mi', $header, $match ) !== 1 ) {
			return '';
		}
		return trim( (string) preg_replace( '/\s*(?:\*\/|\?>).*/', '', $match[1] ) );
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
	 * @phpstan-assert-if-true array{version: string, url: string, notes: string, package: string|null, requires: string, requires_php: string} $value
	 */
	private function is_release( mixed $value ): bool {
		return is_array( $value )
			&& is_string( $value['version'] ?? null )
			&& preg_match( '/\A\d+\.\d+\.\d+\z/', $value['version'] ) === 1
			&& is_string( $value['url'] ?? null )
			&& is_string( $value['notes'] ?? null )
			&& array_key_exists( 'package', $value )
			&& ( $value['package'] === null || is_string( $value['package'] ) )
			&& is_string( $value['requires'] ?? null )
			&& preg_match( self::FLOOR, $value['requires'] ) === 1
			&& is_string( $value['requires_php'] ?? null )
			&& preg_match( self::FLOOR, $value['requires_php'] ) === 1;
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
