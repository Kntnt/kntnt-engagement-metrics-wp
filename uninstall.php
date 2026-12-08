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

// The settings, of every site on a network. WordPress runs this file once,
// on the main site, whether the plugin was active on the network or on some
// of its sites, and each site keeps its own option.
if ( is_multisite() ) {
	$kntnt_engagement_metrics_wp_sites = get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		],
	);
	foreach ( $kntnt_engagement_metrics_wp_sites as $kntnt_engagement_metrics_wp_site ) {
		switch_to_blog( (int) $kntnt_engagement_metrics_wp_site );
		delete_option( 'kntnt_engagement_metrics_wp' );
		restore_current_blog();
	}
} else {
	delete_option( 'kntnt_engagement_metrics_wp' );
}

// Each user's switch of the overlay, Overlay::USER_META. A network's users
// are shared, so this covers every site.
delete_metadata( 'user', 0, 'kntnt_engagement_metrics_wp_overlay', '', true );

// The updater's cached release. Through the API, which covers both a single
// site's options and a network's site meta.
delete_site_transient( 'kntnt_engagement_metrics_wp_release' );
