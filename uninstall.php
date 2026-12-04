<?php
/**
 * Removes the plugin's data when the plugin is deleted.
 *
 * Runs without the autoloader, so the option and the transient are named
 * here rather than through `Settings::OPTION` and
 * `Updater::RELEASE_TRANSIENT`.
 *
 * @package Kntnt\Engagement_Metrics_WP
 * @since   0.1.0
 */

declare( strict_types = 1 );

// Only WordPress may run this.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// The settings.
delete_option( 'kntnt_engagement_metrics_wp' );

// The updater's cached release. Through the API, which covers both a single
// site's options and a network's site meta.
delete_site_transient( 'kntnt_engagement_metrics_wp_release' );
