<?php
/**
 * Plugin Name:       Kntnt Engagement Metrics
 * Plugin URI:        https://github.com/Kntnt/kntnt-engagement-metrics-wp
 * Description:       Estimates how long visitors actually read a page's text, and how much of it, and reports it to the site's Matomo or Google Analytics 4.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.4
 * Author:            Kntnt
 * Author URI:        https://www.kntnt.se/
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       kntnt-engagement-metrics-wp
 * Domain Path:       /languages
 * Update URI:        https://github.com/Kntnt/kntnt-engagement-metrics-wp
 *
 * @package Kntnt\Engagement_Metrics_WP
 * @since   0.1.0
 */

declare( strict_types = 1 );

// Prevent direct file access outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Guards against a PHP older than the plugin needs.
 *
 * WordPress refuses to activate the plugin on an older PHP, but a host can
 * downgrade PHP later, and the classes would then fail to parse. When the
 * requirement is not met, this shows an admin notice and deactivates the
 * plugin instead.
 *
 * @since 0.2.0
 *
 * @return bool True when PHP is 8.4 or later.
 */
function kntnt_engagement_metrics_wp_php_version_check(): bool {

	// Nothing to do when the runtime meets the requirement.
	if ( version_compare( PHP_VERSION, '8.4', '>=' ) ) {
		return true;
	}

	// Say why the plugin stops, to those who can do something about it. No
	// trailing commas in this file: it must parse on the old PHP it guards
	// against, and they need PHP 7.3.
	add_action(
		'admin_notices',
		static function (): void {
			// Plugin, which otherwise loads the translations, never runs here.
			load_plugin_textdomain( 'kntnt-engagement-metrics-wp', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
			/* translators: 1: required PHP version, 2: the server's PHP version */
			$template = esc_html__( 'Kntnt Engagement Metrics needs PHP %1$s or later, but the server runs %2$s. The plugin has been deactivated.', 'kntnt-engagement-metrics-wp' );
			$message = sprintf( $template, '8.4', PHP_VERSION );
			// Escaped by esc_html__() above.
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<div class="notice notice-error"><p>' . $message . '</p></div>';
		}
	);

	// Deactivate, so WordPress does not load the plugin again.
	add_action(
		'admin_init',
		static function (): void {
			deactivate_plugins( plugin_basename( __FILE__ ) );
		}
	);

	return false;

}

// Load nothing more when the guard fires.
if ( ! kntnt_engagement_metrics_wp_php_version_check() ) {
	return;
}

require_once __DIR__ . '/autoloader.php';

// The plugin has nothing to set up on activation: its one option is created
// when the settings are first saved, and the defaults apply until then. So
// there is no install.php.
\Kntnt\Engagement_Metrics_WP\Plugin::get_instance( __FILE__ );
