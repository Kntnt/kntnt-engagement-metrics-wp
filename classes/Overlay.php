<?php
/**
 * The switch with which a user who may change the settings turns the
 * library's overlay on for themselves.
 *
 * @package Kntnt\Engagement_Metrics_WP
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace Kntnt\Engagement_Metrics_WP;

// Prevent direct file access outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps each user's switch in their user meta, and saves it from the
 * settings page's form, posted to admin-post.php.
 *
 * The overlay is a developer tool that the library says is never to be
 * loaded in production. It is therefore turned on per user, never for the
 * site, so that turning it on cannot show it to anyone else, and only by
 * those who may change the settings whose effect it shows.
 *
 * @since 1.0.0
 */
final readonly class Overlay {

	/**
	 * The user meta that is '1' while the overlay is on for the user.
	 *
	 * @since 1.0.0
	 */
	public const string USER_META = 'kntnt_engagement_metrics_wp_overlay';

	/**
	 * The admin-post.php action that saves the switch, and its nonce's action.
	 *
	 * @since 1.0.0
	 */
	public const string ACTION = 'kntnt_engagement_metrics_wp_overlay';

	/**
	 * Tells whether the overlay is on for the current user.
	 *
	 * A user who has lost the capability since turning it on no longer gets
	 * it.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True when the user may change the settings and turned it on.
	 */
	public static function is_on(): bool {
		return current_user_can( Settings_Page::CAPABILITY ) && get_user_meta( get_current_user_id(), self::USER_META, true ) === '1';
	}

	/**
	 * Saves the switch for the current user from the posted form, and returns
	 * to the settings page.
	 *
	 * The field `overlay` is `on` to turn it on, and anything else turns it
	 * off.
	 *
	 * @since 1.0.0
	 */
	public function save(): void {

		// Refuse a user who may not change the settings, and a request forged
		// from another site, before anything changes.
		if ( ! current_user_can( Settings_Page::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change these settings.', 'kntnt-engagement-metrics-wp' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( self::ACTION );

		// Change the switch of the user who posted it, and nobody else's.
		$user_id = get_current_user_id();
		$overlay = isset( $_POST['overlay'] ) && is_string( $_POST['overlay'] ) ? sanitize_key( wp_unslash( $_POST['overlay'] ) ) : '';
		if ( $overlay === 'on' ) {
			update_user_meta( $user_id, self::USER_META, '1' );
		} else {
			delete_user_meta( $user_id, self::USER_META );
		}

		wp_safe_redirect( admin_url( 'options-general.php?page=' . Settings_Page::SLUG ) );
		exit;

	}

}
