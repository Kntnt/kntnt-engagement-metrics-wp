<?php
/**
 * The plugin's entry point: wires the parts into WordPress, and gives the
 * rest of the plugin its main file, its header and a log.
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
 * Connects the parts to WordPress's hooks, once per request.
 *
 * Usage from outside:
 *   Plugin::get_instance( $file ) – bootstrap; a no-op after the first call.
 *   Plugin::get_plugin_file()     – the main plugin file.
 *   Plugin::get_plugin_data()     – its parsed header.
 *   Plugin::error( $message ), warning(), info(), debug() – the log.
 *
 * @since 0.1.0
 */
final class Plugin {

	/**
	 * The log levels by severity: a message is written when its level is at
	 * or below the threshold. `none` silences the log.
	 *
	 * @since 0.2.0
	 * @var array<string, int>
	 */
	private const array LOG_LEVELS = [
		'none' => -1,
		'error' => 0,
		'warning' => 1,
		'info' => 2,
		'debug' => 3,
	];

	/**
	 * The one instance.
	 *
	 * @since 0.2.0
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * The main plugin file, set at bootstrap.
	 *
	 * @since 0.2.0
	 * @var string
	 */
	private static string $plugin_file = '';

	/**
	 * The parsed plugin header, read on first use.
	 *
	 * @since 0.2.0
	 * @var array<mixed>|null
	 */
	private static ?array $plugin_data = null;

	/**
	 * Gives the instance, and on the first call creates it, which registers
	 * the plugin's hooks.
	 *
	 * @since 0.2.0
	 *
	 * @param string $plugin_file The main plugin file. Ignored after the
	 *                            first call.
	 *
	 * @return self The instance.
	 */
	public static function get_instance( string $plugin_file = '' ): self {

		if ( self::$instance === null ) {
			self::$plugin_file = $plugin_file;
			self::$plugin_data = null;
			self::$instance = new self();
		}

		return self::$instance;

	}

	/**
	 * Gives the main plugin file.
	 *
	 * @since 0.2.0
	 *
	 * @return string Its absolute path.
	 */
	public static function get_plugin_file(): string {
		return self::$plugin_file;
	}

	/**
	 * Gives the main plugin file's header, parsed once.
	 *
	 * The keys are those of WordPress's get_plugin_data(), such as `Name`,
	 * `Version`, `PluginURI`, `RequiresWP` and `RequiresPHP`.
	 *
	 * @since 0.2.0
	 *
	 * @return array<mixed> The header's fields.
	 */
	public static function get_plugin_data(): array {

		if ( self::$plugin_data !== null ) {
			return self::$plugin_data;
		}

		// get_plugin_data() is loaded only in the admin; the update check
		// also runs from cron, where get_file_data() reads the same fields.
		if ( function_exists( 'get_plugin_data' ) ) {
			self::$plugin_data = get_plugin_data( self::$plugin_file, false, false );
		} else {
			self::$plugin_data = get_file_data(
				self::$plugin_file,
				[
					'Name' => 'Plugin Name',
					'PluginURI' => 'Plugin URI',
					'Version' => 'Version',
					'Description' => 'Description',
					'Author' => 'Author',
					'AuthorURI' => 'Author URI',
					'TextDomain' => 'Text Domain',
					'DomainPath' => 'Domain Path',
					'RequiresWP' => 'Requires at least',
					'RequiresPHP' => 'Requires PHP',
					'UpdateURI' => 'Update URI',
				],
			);
		}

		return self::$plugin_data;

	}

	/**
	 * Logs a message at the level `error`, written unless the log is off.
	 *
	 * @since 0.2.0
	 *
	 * @param string $message The message.
	 */
	public static function error( string $message ): void {
		self::log( 'error', $message );
	}

	/**
	 * Logs a message at the level `warning`.
	 *
	 * @since 0.2.0
	 *
	 * @param string $message The message.
	 */
	public static function warning( string $message ): void {
		self::log( 'warning', $message );
	}

	/**
	 * Logs a message at the level `info`.
	 *
	 * @since 0.2.0
	 *
	 * @param string $message The message.
	 */
	public static function info( string $message ): void {
		self::log( 'info', $message );
	}

	/**
	 * Logs a message at the level `debug`, the most verbose.
	 *
	 * @since 0.2.0
	 *
	 * @param string $message The message.
	 */
	public static function debug( string $message ): void {
		self::log( 'debug', $message );
	}

	/**
	 * Writes a message to PHP's error log when its level passes the
	 * threshold, as `[kntnt-engagement-metrics-wp] [LEVEL] message`.
	 *
	 * The threshold is the constant `KNTNT_ENGAGEMENT_METRICS_WP_LOG_LEVEL`,
	 * one of the keys of LOG_LEVELS, and `error` when it is not set.
	 *
	 * @since 0.2.0
	 *
	 * @param string $level   The message's level.
	 * @param string $message The message.
	 */
	private static function log( string $level, string $message ): void {

		$setting = defined( 'KNTNT_ENGAGEMENT_METRICS_WP_LOG_LEVEL' ) ? constant( 'KNTNT_ENGAGEMENT_METRICS_WP_LOG_LEVEL' ) : null;
		$threshold = self::LOG_LEVELS[ is_string( $setting ) && isset( self::LOG_LEVELS[ $setting ] ) ? $setting : 'error' ];
		if ( $threshold < 0 || self::LOG_LEVELS[ $level ] > $threshold ) {
			return;
		}

		// The plugin's log is PHP's error log, so error_log() is the point.
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( '[kntnt-engagement-metrics-wp] [' . strtoupper( $level ) . '] ' . $message );

	}

	/**
	 * Creates the parts in the order they depend on each other, and
	 * registers their hooks: the one place to read the hook graph from.
	 *
	 * @since 0.1.0
	 */
	private function __construct() {

		$settings = new Settings();

		// The script tags on the measured views, and their exclusion from
		// the optimisation plugins that would break them.
		$scripts = new Scripts( $settings, self::$plugin_file );
		add_action( 'wp_enqueue_scripts', $scripts->enqueue( ... ) );
		add_filter( 'wp_script_attributes', $scripts->add_attributes( ... ) );
		( new Optimizer_Exclusions() )->register();

		// Only the admin has text to translate.
		if ( is_admin() ) {
			add_action( 'init', $this->load_textdomain( ... ) );
			$page = new Settings_Page( $settings );
			add_action( 'admin_init', $page->register( ... ) );
			add_action( 'admin_menu', $page->add_page( ... ) );
		}

		// Updates from the plugin's GitHub releases, since the plugin is not
		// on wordpress.org. WordPress checks for updates from cron too, so
		// these filters are added on every request; they cost nothing until
		// a check runs.
		$updater = new Updater();
		add_filter( 'pre_set_site_transient_update_plugins', $updater->check_for_updates( ... ) );
		add_filter( 'plugins_api', $updater->plugin_information( ... ), 10, 3 );

	}

	/**
	 * Loads the translations from the plugin's `languages/`, the only place
	 * they come from, since the plugin is not on wordpress.org.
	 *
	 * @since 0.2.0
	 */
	private function load_textdomain(): void {
		load_plugin_textdomain( 'kntnt-engagement-metrics-wp', false, dirname( plugin_basename( self::$plugin_file ) ) . '/languages' );
	}

}
