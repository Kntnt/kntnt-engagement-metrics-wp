<?php
/**
 * The settings page through WordPress's admin hooks: who may reach it, and
 * what a submitted form is saved as.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

use PHPUnit\Framework\TestCase;

/**
 * An admin request with the plugin wired and the admin's hooks run.
 */
final class SettingsTest extends TestCase {

	/**
	 * Saves a submitted form as WordPress does, through the setting's
	 * sanitising callback.
	 *
	 * @param mixed                $input The form's value for the option.
	 * @param array<string, mixed> $saved The option as saved before.
	 *
	 * @return mixed What would be saved.
	 */
	private function save( mixed $input, array $saved = [] ): mixed {
		kntnt_em_test_reset( [ 'admin' => true, 'options' => [ 'kntnt_engagement_metrics_wp' => $saved ] ] );
		kntnt_em_test_boot();
		do_action( 'admin_init' );
		$sanitize = $GLOBALS['kntnt_em_test']['settings']['kntnt_engagement_metrics_wp']['sanitize_callback'];
		return $sanitize( $input );
	}

	public function test_a_valid_form_is_saved_as_typed_values(): void {
		$saved = $this->save( [ 'root' => '.entry-content', 'exclude' => '.related, .comments', 'reading_speed' => '1000', 'post_types' => [ 'post', 'magasin' ], 'matomo' => '1', 'gtag' => '1', 'measurement_ids' => 'G-AAA111 G-BBB222' ] );
		$this->assertSame( [ 'root' => '.entry-content', 'exclude' => '.related, .comments', 'reading_speed' => 1000, 'post_types' => [ 'post', 'magasin' ], 'matomo' => true, 'gtag' => true, 'measurement_ids' => 'G-AAA111 G-BBB222' ], $saved );
		$this->assertSame( [], $GLOBALS['kntnt_em_test']['settings_errors'] );
	}

	public function test_selectors_lose_tags_line_breaks_and_surrounding_space(): void {
		$saved = $this->save( [ 'root' => "  <b>.entry</b>\n", 'exclude' => "\t.related,\n.comments ", 'reading_speed' => '', 'post_types' => [] ] );
		$this->assertSame( '.entry', $saved['root'] );
		$this->assertSame( '.related, .comments', $saved['exclude'] );
	}

	public function test_an_empty_reading_speed_is_saved_as_the_library_default(): void {
		$this->assertNull( $this->save( [ 'reading_speed' => '  ' ], [ 'reading_speed' => 900 ] )['reading_speed'] );
	}

	public function test_a_reading_speed_that_is_not_a_positive_whole_number_keeps_the_saved_one_with_an_error(): void {
		foreach ( [ 'abc', '-5', '0', '12.5', '1e3' ] as $input ) {
			$this->assertSame( 900, $this->save( [ 'reading_speed' => $input ], [ 'reading_speed' => 900 ] )['reading_speed'], $input );
			$this->assertSame( [ 'kntnt_engagement_metrics_wp' ], array_column( $GLOBALS['kntnt_em_test']['settings_errors'], 'setting' ), $input );
		}
	}

	public function test_saving_what_was_just_saved_changes_nothing(): void {
		$sanitized = [ 'root' => '.entry', 'exclude' => '', 'reading_speed' => 1000, 'post_types' => [ 'page' ], 'matomo' => false, 'gtag' => true, 'measurement_ids' => 'G-AAA111' ];
		$this->assertSame( $sanitized, $this->save( $sanitized ) );
		$this->assertSame( [], $GLOBALS['kntnt_em_test']['settings_errors'] );
	}

	public function test_only_public_post_types_are_kept_and_none_ticked_is_none(): void {
		$this->assertSame( [ 'page' ], $this->save( [ 'post_types' => [ 'page', 'nav_menu_item', 'no-such-type', [ 'post' ] ] ] )['post_types'] );
		$this->assertSame( [], $this->save( [ 'root' => '' ], [ 'post_types' => [ 'post' ] ] )['post_types'] );
	}

	public function test_a_form_that_is_not_a_form_keeps_the_saved_settings(): void {
		$saved = [ 'root' => '.entry', 'exclude' => '', 'reading_speed' => 1000, 'post_types' => [ 'page' ], 'matomo' => false, 'gtag' => true, 'measurement_ids' => 'G-AAA111' ];
		$this->assertSame( $saved, $this->save( 'not an array', $saved ) );
	}

	public function test_settings_saved_before_the_tools_were_offered_send_to_matomo_alone(): void {
		$saved = $this->save( 'not an array', [ 'root' => '.entry', 'exclude' => '', 'reading_speed' => null, 'post_types' => [ 'post' ] ] );
		$this->assertTrue( $saved['matomo'] );
		$this->assertFalse( $saved['gtag'] );
		$this->assertSame( '', $saved['measurement_ids'] );
	}

	public function test_a_tool_left_unticked_is_saved_as_off(): void {
		$saved = $this->save( [ 'post_types' => [ 'post' ] ], [ 'matomo' => true, 'gtag' => true ] );
		$this->assertFalse( $saved['matomo'] );
		$this->assertFalse( $saved['gtag'] );
	}

	public function test_measurement_ids_are_saved_in_capitals_once_each_separated_by_spaces(): void {
		$saved = $this->save( [ 'measurement_ids' => " g-aaa111,  G-BBB222\tg-aaa111 " ] );
		$this->assertSame( 'G-AAA111 G-BBB222', $saved['measurement_ids'] );
		$this->assertSame( [], $GLOBALS['kntnt_em_test']['settings_errors'] );
	}

	public function test_a_measurement_id_that_is_not_one_keeps_the_saved_ids_with_an_error(): void {
		foreach ( [ 'UA-12345-1', 'G-AAA111 AW-123', 'G-', 'G-AAA 111', '"><script>', 'G-AAA111"' ] as $input ) {
			$this->assertSame( 'G-SAVED1', $this->save( [ 'measurement_ids' => $input ], [ 'measurement_ids' => 'G-SAVED1' ] )['measurement_ids'], $input );
			$this->assertSame( [ 'measurement_ids' ], array_column( $GLOBALS['kntnt_em_test']['settings_errors'], 'code' ), $input );
		}
	}

	public function test_the_page_is_under_settings_for_those_who_can_manage_options(): void {
		$this->save( [] );
		do_action( 'admin_menu' );
		$this->assertSame( 'manage_options', $GLOBALS['kntnt_em_test']['options_pages']['kntnt-engagement-metrics-wp']['capability'] );
	}

}
