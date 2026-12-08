<?php
/**
 * Plugin Name: Kntnt Engagement Metrics E2E site
 * Description: Test fixtures for the end-to-end suite. Never install it anywhere but the throwaway test site.
 *
 * Gives the throwaway site what the suite needs and a real site has of its
 * own: a custom post type like the client's, stand-ins for Matomo and GA4, a
 * script for LiteSpeed Cache to optimise, a mark of a page that the page
 * caches are told not to store, stand-ins for GitHub's and wordpress.org's
 * answers to update checks, and a WP-CLI command that seeds the content.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

// Prevent direct file access outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// A public post type like the client's `magasin`, which the plugin's
// settings leave unticked by default.
add_action(
	'init',
	static function (): void {
		register_post_type(
			'magasin',
			[
				'label' => 'Magasin',
				'public' => true,
				'has_archive' => true,
				'show_in_rest' => true,
			],
		);
	},
);

// The Matomo stub of the library's docs/testing-strategy.md, *Analytics
// stubs*: the snippet's `_paq` array, and Matomo loaded and initialised with
// one async tracker, as Matomo Cloud's classic code leaves it. Matomo's
// tracker is GPL-licensed and unneeded, so only what the add-on reads is
// here. It is kept out of LiteSpeed Cache's optimisation, which would
// otherwise delay it until the visitor interacts: how the site's real Matomo
// loads under LiteSpeed is the site's own configuration, not the plugin's.
add_action(
	'wp_head',
	static function (): void {
		wp_print_inline_script_tag(
			"window._paq = window._paq || []; window._paq.push(['trackPageView']);\n" .
			"window.Matomo = { initialized: true, getAsyncTrackers: () => [{}] };",
			[
				'id' => 'e2e-matomo-stub',
				'data-no-optimize' => '1',
				'data-no-defer' => '1',
			],
		);
	},
	1,
);

// The GA4 stub of the library's docs/testing-strategy.md, *Analytics stubs*:
// gtag() pushing to the data layer, as Google's snippet defines it, and one
// measurement ID loaded, which the GA4 add-on finds among the keys of
// `google_tag_manager`. Google's tag is unneeded, so only what the add-on
// reads is here, kept out of LiteSpeed Cache's optimisation as Matomo's is.
add_action(
	'wp_head',
	static function (): void {
		wp_print_inline_script_tag(
			"window.dataLayer = window.dataLayer || []; window.gtag = function () { window.dataLayer.push(arguments); };\n" .
			"window.google_tag_manager = { 'G-E2E0000001': {} };",
			[
				'id' => 'e2e-gtag-stub',
				'data-no-optimize' => '1',
				'data-no-defer' => '1',
			],
		);
	},
	1,
);

// Marks a page that asked the page caches not to store it, with
// DONOTCACHEPAGE, which no header shows on a server without a page cache.
// The footer comes after `template_redirect`, where the plugin decides.
add_action(
	'wp_footer',
	static function (): void {
		if ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) {
			echo '<meta name="e2e-donotcachepage" content="1">';
		}
	},
);

// GitHub's answer to the plugin's updater, and wordpress.org's to WordPress's
// own check for updates, while updater.spec.ts sets the option `e2e_github`
// to a release in JSON, or to `fail`. The new version's header, which the
// updater reads its floors from, has the floors in the option
// `e2e_github_floors`, `Requires at least` and `Requires PHP` separated by a
// space, or 6.4 and 8.4. The site lets no request leave the machine, and
// WordPress asks GitHub only once wordpress.org has answered. When GitHub is
// asked for the release, the time of WordPress's check as it is saved then
// is kept for the test, and a question to wordpress.org about the plugin
// fails with a message of its own.
add_filter(
	'pre_http_request',
	static function ( mixed $response, array $args, string $url ): mixed {

		$github = get_option( 'e2e_github' );
		if ( ! is_string( $github ) ) {
			return $response;
		}

		$answer = static fn( string $body ): array => [
			'headers' => [],
			'body' => $body,
			'response' => [
				'code' => 200,
				'message' => 'OK',
			],
			'cookies' => [],
			'filename' => null,
		];

		if ( str_starts_with( $url, 'https://api.wordpress.org/plugins/update-check/' ) ) {
			return $answer(
				(string) wp_json_encode(
					[
						'plugins' => [],
						'translations' => [],
						'no_update' => [],
					],
				),
			);
		}

		if ( $url === 'https://api.github.com/repositories/1483562701/releases/latest' ) {
			$check = get_site_transient( 'update_plugins' );
			update_option( 'e2e_github_asked_after', is_object( $check ) && isset( $check->last_checked ) ? $check->last_checked : 0 );
			return $github === 'fail' ? new WP_Error( 'http_request_failed', 'GitHub cannot be reached.' ) : $answer( $github );
		}

		if ( str_starts_with( $url, 'https://api.github.com/repositories/1483562701/contents/kntnt-engagement-metrics-wp.php?ref=' ) ) {
			[ $wp, $php ] = explode( ' ', (string) get_option( 'e2e_github_floors', '6.4 8.4' ) ) + [ '', '' ];
			return $answer( "<?php\n/**\n * Plugin Name:       Kntnt Engagement Metrics\n * Requires at least: {$wp}\n * Requires PHP:      {$php}\n */\n" );
		}

		if ( str_starts_with( $url, 'https://api.wordpress.org/plugins/info/' ) ) {
			return new WP_Error( 'http_request_failed', 'The plugin asked wordpress.org.' );
		}

		return $response;

	},
	10,
	3,
);

// A core script that LiteSpeed Cache's defaults do not exclude, so a test can
// see that its JavaScript optimisation is on.
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_script( 'wp-dom-ready' );
	},
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {

	/**
	 * Seeds the content the suite visits: an article long enough to scroll,
	 * a page, a `magasin` post, and an editor.
	 *
	 * ## EXAMPLES
	 *
	 *     wp e2e-seed
	 */
	WP_CLI::add_command(
		'e2e-seed',
		static function (): void {

			// Fifteen paragraphs under a few headings, so the article is longer
			// than the window and its first screen holds well over ten seconds
			// of reading at 1100 letters per minute.
			$paragraph = 'Reading is not the same as visiting. A visitor who opens an article and leaves it in a tab behind other work has not read it, and a visitor who flicks to the bottom in three seconds has not read it either. What matters is how much of the text could have been read, in the time the visitor actually gave it, at a pace a person can keep up.';
			$blocks = [];
			for ( $i = 1; $i <= 15; ++$i ) {
				if ( $i % 5 === 1 ) {
					$blocks[] = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Section {$i}</h2>\n<!-- /wp:heading -->";
				}
				$blocks[] = "<!-- wp:paragraph -->\n<p>{$paragraph}</p>\n<!-- /wp:paragraph -->";
			}
			$content = implode( "\n\n", $blocks );

			// One post of each kind the suite needs, found by its slug.
			$posts = [
				[ 'post', 'e2e-article', 'Why we stopped counting page views' ],
				[ 'page', 'e2e-page', 'About reading' ],
				[ 'magasin', 'e2e-magasin', 'A magazine story' ],
			];
			foreach ( $posts as [ $type, $slug, $title ] ) {
				wp_insert_post(
					[
						'post_type' => $type,
						'post_name' => $slug,
						'post_title' => $title,
						'post_content' => $content,
						'post_status' => 'publish',
					],
				);
			}

			// A logged-in reader who is not an administrator.
			wp_insert_user(
				[
					'user_login' => 'e2e-editor',
					'user_email' => 'e2e-editor@example.test',
					'user_pass' => 'e2e-editor-password',
					'role' => 'editor',
				],
			);

			flush_rewrite_rules();
			WP_CLI::success( 'Seeded.' );

		},
	);

}
