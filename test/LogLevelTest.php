<?php
/**
 * The levels of the plugin's log.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

use Kntnt\Engagement_Metrics_WP\Log_Level;
use PHPUnit\Framework\TestCase;

/**
 * Which messages a threshold lets through, and the threshold's default.
 */
final class LogLevelTest extends TestCase {

	public function test_a_threshold_admits_its_own_level_and_the_less_verbose_ones(): void {
		$this->assertTrue( Log_Level::Warning->admits( Log_Level::Error ) );
		$this->assertTrue( Log_Level::Warning->admits( Log_Level::Warning ) );
		$this->assertFalse( Log_Level::Warning->admits( Log_Level::Info ) );
		$this->assertTrue( Log_Level::Debug->admits( Log_Level::Debug ) );
		$this->assertFalse( Log_Level::Error->admits( Log_Level::Debug ) );
	}

	public function test_none_admits_nothing(): void {
		foreach ( Log_Level::cases() as $level ) {
			$this->assertFalse( Log_Level::None->admits( $level ), $level->value );
		}
	}

	public function test_without_the_constant_the_threshold_is_error(): void {
		$this->assertFalse( defined( 'KNTNT_ENGAGEMENT_METRICS_WP_LOG_LEVEL' ) );
		$this->assertSame( Log_Level::Error, Log_Level::threshold() );
	}

	public function test_the_levels_are_the_names_the_constant_takes(): void {
		$this->assertSame( [ 'none', 'error', 'warning', 'info', 'debug' ], array_column( Log_Level::cases(), 'value' ) );
	}

}
