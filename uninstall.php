<?php
/**
 * Removes the plugin's data when the plugin is deleted.
 *
 * Runs without the autoloader, so the option, the user meta and the
 * transient are named here rather than through `Settings::OPTION`,
 * `Overlay::USER_META` and `Updater::RELEASE_TRANSIENT`.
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

// Each user's switch of the overlay, Overlay::USER_META.
delete_metadata( 'user', 0, 'kntnt_engagement_metrics_wp_overlay', '', true );

// The updater's cached release. Through the API, which covers both a single
// site's options and a network's site meta.
delete_site_transient( 'kntnt_engagement_metrics_wp_release' );
