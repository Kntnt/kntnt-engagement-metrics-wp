<?php
/**
 * Removes the plugin's data when the plugin is deleted.
 *
 * Runs without the autoloader, so the option is named here rather than
 * through `Settings::OPTION`.
 *
 * @package Kntnt\Engagement_Metrics_WP
 * @since   0.1.0
 */

declare( strict_types = 1 );

// Only WordPress may run this.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'kntnt_engagement_metrics_wp' );
