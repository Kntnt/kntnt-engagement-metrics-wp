<?php
/**
 * Deleting the plugin leaves nothing of it in the database.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

use Kntnt\Engagement_Metrics_WP\Updater;
use PHPUnit\Framework\TestCase;

/**
 * WordPress runs uninstall.php with WP_UNINSTALL_PLUGIN defined.
 */
final class UninstallTest extends TestCase {

	public function test_uninstalling_removes_the_option_the_cached_release_and_each_users_overlay_and_nothing_else(): void {
		kntnt_em_test_reset(
			[
				'options' => [ 'kntnt_engagement_metrics_wp' => [ 'root' => '.entry' ], 'blogname' => 'Test site' ],
				'site_transients' => [ Updater::RELEASE_TRANSIENT => [ 'value' => [ 'tag_name' => 'v9.0.0' ], 'expiration' => 21600 ], 'update_plugins' => [ 'value' => [], 'expiration' => 0 ] ],
				'user_meta' => [ 1 => [ 'kntnt_engagement_metrics_wp_overlay' => '1', 'locale' => 'sv_SE' ], 2 => [ 'kntnt_engagement_metrics_wp_overlay' => '1' ] ],
			],
		);
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'kntnt-engagement-metrics-wp/kntnt-engagement-metrics-wp.php' );
		}
		require dirname( __DIR__ ) . '/uninstall.php';
		$this->assertSame( [ 'blogname' => 'Test site' ], $GLOBALS['kntnt_em_test']['options'] );
		$this->assertSame( [ 'update_plugins' ], array_keys( $GLOBALS['kntnt_em_test']['site_transients'] ) );
		$this->assertSame( [ 1 => [ 'locale' => 'sv_SE' ], 2 => [] ], $GLOBALS['kntnt_em_test']['user_meta'] );
	}

	public function test_on_a_network_uninstalling_removes_the_option_of_every_site_not_only_the_main_sites(): void {
		// WordPress runs uninstall.php once, on the main site, whether the
		// plugin was active on the network or on some of its sites.
		kntnt_em_test_reset(
			[
				'options' => [ 'kntnt_engagement_metrics_wp' => [ 'root' => '.entry' ], 'blogname' => 'Main' ],
				'sites' => [
					1 => [],
					2 => [ 'kntnt_engagement_metrics_wp' => [ 'root' => 'main' ], 'blogname' => 'Two' ],
					3 => [ 'blogname' => 'Three' ],
				],
			],
		);
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'kntnt-engagement-metrics-wp/kntnt-engagement-metrics-wp.php' );
		}
		require dirname( __DIR__ ) . '/uninstall.php';
		$this->assertSame( 1, $GLOBALS['kntnt_em_test']['site_id'] );
		$this->assertSame( [ 'blogname' => 'Main' ], $GLOBALS['kntnt_em_test']['options'] );
		$this->assertSame( [ 'blogname' => 'Two' ], $GLOBALS['kntnt_em_test']['sites'][2] );
		$this->assertSame( [ 'blogname' => 'Three' ], $GLOBALS['kntnt_em_test']['sites'][3] );
	}

}
