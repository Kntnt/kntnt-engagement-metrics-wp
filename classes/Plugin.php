<?php
/**
 * Wires the plugin into WordPress.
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
 * Connects the parts to WordPress's hooks.
 *
 * @since 0.1.0
 */
final class Plugin {

	/**
	 * Registers the plugin's hooks.
	 *
	 * @since 0.1.0
	 *
	 * @param string $plugin_file The main plugin file.
	 */
	public function __construct( string $plugin_file ) {

		$settings = new Settings();

		$scripts = new Scripts( $settings, $plugin_file );
		add_action( 'wp_enqueue_scripts', $scripts->enqueue( ... ) );
		add_filter( 'wp_script_attributes', $scripts->add_attributes( ... ) );
		( new Optimizer_Exclusions() )->register();

		// Only the settings page has text to translate.
		if ( is_admin() ) {
			add_action(
				'init',
				static function () use ( $plugin_file ): void {
					load_plugin_textdomain( 'kntnt-engagement-metrics-wp', false, dirname( plugin_basename( $plugin_file ) ) . '/languages' );
				},
			);
			$page = new Settings_Page( $settings );
			add_action( 'admin_init', $page->register( ... ) );
			add_action( 'admin_menu', $page->add_page( ... ) );
		}

	}

}
