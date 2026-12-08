<?php
/**
 * The settings page under Settings.
 *
 * @package Kntnt\Engagement_Metrics_WP
 * @since   0.1.0
 */

declare( strict_types = 1 );

namespace Kntnt\Engagement_Metrics_WP;

// Prevent direct file access outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the option with the Settings API and renders its form, and below
 * it the current user's switch of the overlay.
 *
 * @since 0.1.0
 */
final readonly class Settings_Page {

	/**
	 * The page's slug, which is also the settings group and the section's page.
	 *
	 * @since 0.1.0
	 */
	public const string SLUG = 'kntnt-engagement-metrics-wp';

	/**
	 * The capability that reaches the page and saves it, and turns the
	 * overlay on.
	 *
	 * @since 0.1.0
	 */
	public const string CAPABILITY = 'manage_options';

	/**
	 * The one section the fields are in.
	 *
	 * @since 0.1.0
	 */
	private const string SECTION = 'kntnt-engagement-metrics-wp-main';

	/**
	 * Where a report of how GA4 works, or a contribution, is welcome.
	 *
	 * @since 1.0.0
	 */
	private const string ISSUES = 'https://github.com/Kntnt/kntnt-engagement-metrics-wp/issues';

	/**
	 * Keeps the settings the page shows and saves.
	 *
	 * @since 0.1.0
	 *
	 * @param Settings $settings The settings.
	 */
	public function __construct( private Settings $settings ) {}

	/**
	 * Registers the option, its section and its fields.
	 *
	 * @since 0.1.0
	 */
	public function register(): void {

		register_setting(
			self::SLUG,
			Settings::OPTION,
			[
				'type' => 'array',
				'sanitize_callback' => $this->settings->sanitize( ... ),
			],
		);

		add_settings_section( self::SECTION, '', $this->render_introduction( ... ), self::SLUG );

		$fields = [
			'root' => [ __( 'Text root', 'kntnt-engagement-metrics-wp' ), $this->render_root( ... ) ],
			'exclude' => [ __( 'Exclude', 'kntnt-engagement-metrics-wp' ), $this->render_exclude( ... ) ],
			'reading_speed' => [ __( 'Reading speed', 'kntnt-engagement-metrics-wp' ), $this->render_reading_speed( ... ) ],
			'post_types' => [ __( 'Post types', 'kntnt-engagement-metrics-wp' ), $this->render_post_types( ... ) ],
			'tools' => [ __( 'Analytics tools', 'kntnt-engagement-metrics-wp' ), $this->render_tools( ... ) ],
			'measurement_ids' => [ __( 'GA4 measurement IDs', 'kntnt-engagement-metrics-wp' ), $this->render_measurement_ids( ... ) ],
		];
		// Each field's title labels its input; the checkboxes of the post types
		// and the tools are labelled one by one instead.
		foreach ( $fields as $key => [ $title, $render ] ) {
			$args = in_array( $key, [ 'post_types', 'tools' ], true ) ? [] : [ 'label_for' => self::id( $key ) ];
			add_settings_field( $key, $title, $render, self::SLUG, self::SECTION, $args );
		}

	}

	/**
	 * Adds the page under Settings.
	 *
	 * @since 0.1.0
	 */
	public function add_page(): void {

		add_options_page(
			__( 'Kntnt Engagement Metrics', 'kntnt-engagement-metrics-wp' ),
			__( 'Engagement Metrics', 'kntnt-engagement-metrics-wp' ),
			self::CAPABILITY,
			self::SLUG,
			$this->render( ... ),
		);

	}

	/**
	 * Renders the page: the settings' form, and the overlay's switch in a
	 * form of its own, which saves to the user rather than to the option.
	 *
	 * @since 0.1.0
	 */
	public function render(): void {

		echo '<div class="wrap"><h1>' . esc_html( get_admin_page_title() ) . '</h1><form action="options.php" method="post">';
		settings_fields( self::SLUG );
		do_settings_sections( self::SLUG );
		submit_button();
		echo '</form>';
		$this->render_overlay();
		echo '</div>';

	}

	/**
	 * Renders what the plugin does, above the fields.
	 *
	 * @since 0.1.0
	 */
	public function render_introduction(): void {

		echo '<p>' . esc_html__( 'Kntnt Engagement Metrics estimates how long each visitor actually read a page\'s text, and how much of it, and reports it to the analytics tools ticked below: to Matomo as events in the category Reading, and to Google Analytics 4 as events such as read_50pct. It measures singular views of the post types ticked below, for visitors who are not logged in.', 'kntnt-engagement-metrics-wp' ) . '</p>';
		printf(
			'<p>%s</p>',
			esc_html(
				sprintf(
					/* translators: 1: The bundled library's version. 2: The commit it was built from. */
					__( 'Bundled library: version %1$s, commit %2$s.', 'kntnt-engagement-metrics-wp' ),
					Library::VERSION,
					substr( Library::COMMIT, 0, 7 ),
				),
			),
		);

	}

	/**
	 * Renders the text root's field.
	 *
	 * @since 0.1.0
	 */
	public function render_root(): void {

		$this->render_text( 'root', $this->settings->root(), '.entry-content' );
		$this->render_description( __( 'A CSS selector for the part of the page that holds the text. Empty means the first <article>, else the first <main>, else the whole page. If the theme has neither <article> nor <main>, set it, or menus, sidebars and footers are measured as text.', 'kntnt-engagement-metrics-wp' ) );

	}

	/**
	 * Renders the exclusion's field.
	 *
	 * @since 0.1.0
	 */
	public function render_exclude(): void {

		$this->render_text( 'exclude', $this->settings->exclude(), 'table, nav, form, .related, .comments' );
		$this->render_description( __( 'A CSS selector for text inside the text root that is not measured, such as related posts or comments. Empty means the library\'s default, table, nav, form, which leaves out tables, navigation and forms. A selector of your own replaces it, so add table, nav, form to it to keep them left out.', 'kntnt-engagement-metrics-wp' ) );

	}

	/**
	 * Renders the reading speed's field.
	 *
	 * @since 0.1.0
	 */
	public function render_reading_speed(): void {

		printf(
			'<input type="number" min="1" step="1" class="small-text" id="%s" name="%s" value="%s" placeholder="1100">',
			esc_attr( self::id( 'reading_speed' ) ),
			esc_attr( self::name( 'reading_speed' ) ),
			esc_attr( (string) $this->settings->reading_speed() ),
		);
		$this->render_description( __( 'Letters per minute. Letters are letters and digits; spaces and punctuation are not counted. Empty means the library\'s default, 1100, the rate for English.', 'kntnt-engagement-metrics-wp' ) );

	}

	/**
	 * Renders a checkbox for each public post type.
	 *
	 * @since 0.1.0
	 */
	public function render_post_types(): void {

		$selected = $this->settings->post_types();
		echo '<fieldset>';
		foreach ( get_post_types( [ 'public' => true ], 'objects' ) as $name => $post_type ) {
			printf(
				'<label><input type="checkbox" name="%s[]" value="%s"%s> %s <code>%s</code></label><br>',
				esc_attr( self::name( 'post_types' ) ),
				esc_attr( $name ),
				checked( in_array( $name, $selected, true ), true, false ),
				esc_html( $post_type->label ),
				esc_html( $name ),
			);
		}
		echo '</fieldset>';
		$this->render_description( __( 'Singular views of the ticked post types are measured.', 'kntnt-engagement-metrics-wp' ) );

	}

	/**
	 * Renders a checkbox for each analytics tool, and says that GA4 is
	 * untested where it is turned on, since the person who turns it on reads
	 * this page.
	 *
	 * @since 1.0.0
	 */
	public function render_tools(): void {

		$tools = [
			'matomo' => [ 'Matomo', $this->settings->matomo() ],
			'gtag' => [ 'Google Analytics 4', $this->settings->gtag() ],
		];
		echo '<fieldset>';
		foreach ( $tools as $key => [ $label, $on ] ) {
			printf(
				'<label><input type="checkbox" name="%s" value="1"%s> %s</label><br>',
				esc_attr( self::name( $key ) ),
				checked( $on, true, false ),
				esc_html( $label ),
			);
		}
		echo '</fieldset>';
		$this->render_description( __( 'The reports go to the tools ticked, through the tracking code already on the site. The plugin never loads a tool and never calls a consent function, so each tool\'s consent settings decide what reaches it.', 'kntnt-engagement-metrics-wp' ) );
		printf(
			'<p class="description"><strong>%s</strong> %s <a href="%s">%s</a></p>',
			esc_html__( 'Google Analytics 4 is untested.', 'kntnt-engagement-metrics-wp' ),
			esc_html__( 'The plugin\'s maintainer has not tested it on a real GA4 site. Reports of how it works, and contributions, are welcome:', 'kntnt-engagement-metrics-wp' ),
			esc_url( self::ISSUES ),
			esc_html__( 'the plugin\'s issues on GitHub', 'kntnt-engagement-metrics-wp' ),
		);

	}

	/**
	 * Renders the GA4 measurement IDs' field.
	 *
	 * @since 1.0.0
	 */
	public function render_measurement_ids(): void {

		$this->render_text( 'measurement_ids', $this->settings->measurement_ids(), 'G-AB12CD34EF' );
		$this->render_description( __( 'Optional, for Google Analytics 4: one or more measurement IDs, separated by spaces. Empty means the IDs that the page loads. With IDs, the events go only to those of them that the page loads, and wait until it loads one.', 'kntnt-engagement-metrics-wp' ) );

	}

	/**
	 * Renders the current user's switch of the overlay, which shows the
	 * effect of the settings on the measured pages, as a form of its own
	 * that posts to admin-post.php.
	 *
	 * @since 1.0.0
	 */
	private function render_overlay(): void {

		echo '<h2>' . esc_html__( 'Overlay', 'kntnt-engagement-metrics-wp' ) . '</h2>';
		echo '<p>' . esc_html__( 'The overlay shows on the measured pages what the library measures there: the reading zone, covered and credited text, and the metrics as they change, with sliders for the reading speed and the reading zone. It shows only for you, while you are logged in, and your reading is then not reported. Pages that show it are never cached. Ctrl+Shift+D hides it and shows it again.', 'kntnt-engagement-metrics-wp' ) . '</p>';

		// The switch's state, and the button that changes it.
		$on = Overlay::is_on();
		echo '<p>' . ( $on ? esc_html__( 'The overlay is on for you.', 'kntnt-engagement-metrics-wp' ) : esc_html__( 'The overlay is off for you.', 'kntnt-engagement-metrics-wp' ) ) . '</p>';
		printf(
			'<form action="%s" method="post"><input type="hidden" name="action" value="%s"><input type="hidden" name="overlay" value="%s">',
			esc_url( admin_url( 'admin-post.php' ) ),
			esc_attr( Overlay::ACTION ),
			$on ? 'off' : 'on',
		);
		wp_nonce_field( Overlay::ACTION );
		submit_button( $on ? __( 'Hide the overlay for me', 'kntnt-engagement-metrics-wp' ) : __( 'Show the overlay for me', 'kntnt-engagement-metrics-wp' ), 'secondary', 'kntnt-engagement-metrics-wp-overlay' );
		echo '</form>';

	}

	/**
	 * Renders a text field, for a CSS selector or the measurement IDs.
	 *
	 * @since 0.1.0
	 *
	 * @param string $key         The setting.
	 * @param string $value       Its value.
	 * @param string $placeholder An example.
	 */
	private function render_text( string $key, string $value, string $placeholder ): void {

		printf(
			'<input type="text" class="regular-text code" id="%s" name="%s" value="%s" placeholder="%s">',
			esc_attr( self::id( $key ) ),
			esc_attr( self::name( $key ) ),
			esc_attr( $value ),
			esc_attr( $placeholder ),
		);

	}

	/**
	 * Renders a field's description.
	 *
	 * @since 0.1.0
	 *
	 * @param string $text The description, translated.
	 */
	private function render_description( string $text ): void {

		echo '<p class="description">' . esc_html( $text ) . '</p>';

	}

	/**
	 * Gives a field's id, for its label.
	 *
	 * @since 0.1.0
	 *
	 * @param string $key The setting.
	 * @return string The id.
	 */
	private static function id( string $key ): string {

		return self::SLUG . '-' . str_replace( '_', '-', $key );

	}

	/**
	 * Gives a field's name, which posts it as a key of the option.
	 *
	 * @since 0.1.0
	 *
	 * @param string $key The setting.
	 * @return string The name.
	 */
	private static function name( string $key ): string {

		return Settings::OPTION . "[{$key}]";

	}

}
