<?php
/**
 * The switch with which a user who may change the settings turns the overlay
 * on and off for themselves, posted from the settings page to admin-post.php.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

use PHPUnit\Framework\TestCase;

/**
 * An admin-post.php request with the plugin wired, as WordPress runs it.
 */
final class OverlayTest extends TestCase {

	private const string META = 'kntnt_engagement_metrics_wp_overlay';

	private const string SETTINGS_PAGE = 'https://example.test/wp-admin/options-general.php?page=kntnt-engagement-metrics-wp';

	/**
	 * Posts the switch as the settings page's form does, as a user who may
	 * change the settings unless the state says otherwise.
	 *
	 * @param array<string, string> $post  The form's fields.
	 * @param array<string, mixed>  $state What differs in the request.
	 *
	 * @return Kntnt_Em_Test_Exit How the request ended.
	 */
	private function post( array $post, array $state = [] ): Kntnt_Em_Test_Exit {
		kntnt_em_test_reset( [ 'admin' => true, 'logged_in' => true, 'user_id' => 7, 'caps' => [ 'manage_options' ], ...$state ] );
		kntnt_em_test_boot();
		$_POST = $post;
		try {
			do_action( 'admin_post_kntnt_engagement_metrics_wp_overlay' );
		} catch ( Kntnt_Em_Test_Exit $exit ) {
			return $exit;
		} finally {
			$_POST = [];
		}
		$this->fail( 'The request was not ended.' );
	}

	public function test_turning_it_on_sets_it_for_the_user_alone_and_returns_to_the_settings_page(): void {
		$exit = $this->post( [ 'overlay' => 'on' ], [ 'user_meta' => [ 8 => [ self::META => '' ] ] ] );
		$this->assertSame( [ 'redirect', self::SETTINGS_PAGE ], [ $exit->how, $exit->detail ] );
		$this->assertSame( '1', $GLOBALS['kntnt_em_test']['user_meta'][7][ self::META ] );
		$this->assertSame( '', $GLOBALS['kntnt_em_test']['user_meta'][8][ self::META ] );
	}

	public function test_turning_it_off_removes_the_users_switch(): void {
		$exit = $this->post( [ 'overlay' => 'off' ], [ 'user_meta' => [ 7 => [ self::META => '1' ] ] ] );
		$this->assertSame( 'redirect', $exit->how );
		$this->assertArrayNotHasKey( self::META, $GLOBALS['kntnt_em_test']['user_meta'][7] );
	}

	public function test_a_user_who_may_not_change_the_settings_is_refused_and_nothing_changes(): void {
		$exit = $this->post( [ 'overlay' => 'on' ], [ 'caps' => [ 'edit_posts' ] ] );
		$this->assertSame( [ 'die', 403 ], [ $exit->how, $exit->response ] );
		$this->assertSame( [], $GLOBALS['kntnt_em_test']['user_meta'] );
	}

	public function test_a_request_without_a_valid_nonce_is_refused_and_nothing_changes(): void {
		$exit = $this->post( [ 'overlay' => 'on' ], [ 'nonce' => false ] );
		$this->assertSame( [ 'die', 403 ], [ $exit->how, $exit->response ] );
		$this->assertSame( [], $GLOBALS['kntnt_em_test']['user_meta'] );
	}

	public function test_anything_but_on_turns_it_off(): void {
		foreach ( [ [ 'overlay' => 'yes' ], [ 'overlay' => '1' ], [] ] as $post ) {
			$this->post( $post, [ 'user_meta' => [ 7 => [ self::META => '1' ] ] ] );
			$this->assertArrayNotHasKey( self::META, $GLOBALS['kntnt_em_test']['user_meta'][7], (string) json_encode( $post ) );
		}
	}

}
