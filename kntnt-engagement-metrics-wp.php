<?php
/**
 * Plugin Name:       Kntnt Engagement Metrics
 * Description:       Measures how long, and how much of a page's text, visitors actually read, with Kntnt Engagement Metrics, and reports it to the site's Matomo.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.3
 * Plugin URI:        https://www.kntnt.se/
 * Author:            Kntnt
 * Author URI:        https://www.kntnt.se/
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       kntnt-engagement-metrics-wp
 * Domain Path:       /languages
 * Update URI:        false
 *
 * @package Kntnt\Engagement_Metrics_WP
 * @since   0.1.0
 */

declare( strict_types = 1 );

// Prevent direct file access outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/autoloader.php';

new \Kntnt\Engagement_Metrics_WP\Plugin( __FILE__ );
