<?php
/**
 * Deleting the plugin leaves nothing of it in the database.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

use PHPUnit\Framework\TestCase;

/**
 * WordPress runs uninstall.php with WP_UNINSTALL_PLUGIN defined.
 */
final class UninstallTest extends TestCase {

	public function test_uninstalling_removes_the_option_and_nothing_else(): void {
		kntnt_em_test_reset( [ 'options' => [ 'kntnt_engagement_metrics_wp' => [ 'root' => '.entry' ], 'blogname' => 'Test site' ] ] );
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'kntnt-engagement-metrics-wp/kntnt-engagement-metrics-wp.php' );
		}
		require dirname( __DIR__ ) . '/uninstall.php';
		$this->assertSame( [ 'blogname' => 'Test site' ], $GLOBALS['kntnt_em_test']['options'] );
	}

}
