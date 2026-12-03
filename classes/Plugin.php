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

		$scripts = new Scripts( new Settings(), $plugin_file );
		add_action( 'wp_enqueue_scripts', $scripts->enqueue( ... ) );
		add_filter( 'wp_script_attributes', $scripts->add_attributes( ... ) );
		( new Optimizer_Exclusions() )->register();

	}

}
