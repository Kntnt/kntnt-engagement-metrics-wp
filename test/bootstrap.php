<?php
/**
 * Bootstraps the unit tests, which need no WordPress: the little of it they
 * reach is stood in for below, and the end-to-end suite covers the rest.
 *
 * A test sets the request in `$GLOBALS['kntnt_em_test']`: `options`,
 * `logged_in`, `admin`, `feed`, and `singular`, the post type of the singular
 * view or null for any other view. The stand-ins keep what the plugin
 * registers there too: `hooks`, `scripts`, `settings`, `settings_errors` and
 * `options_pages`.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

declare( strict_types = 1 );

define( 'ABSPATH', __DIR__ . '/' );

/**
 * Starts a request: no hooks, no scripts, no options, a visitor who is not
 * logged in, on the front end, on a single post.
 *
 * @param array<string, mixed> $state What differs from that.
 */
function kntnt_em_test_reset( array $state = [] ): void {
	$GLOBALS['kntnt_em_test'] = [
		'hooks' => [],
		'scripts' => [],
		'options' => [],
		'settings' => [],
		'settings_errors' => [],
		'options_pages' => [],
		'logged_in' => false,
		'admin' => false,
		'feed' => false,
		'singular' => 'post',
		...$state,
	];
}

kntnt_em_test_reset();

/**
 * Stands in for WordPress's action registry.
 *
 * @param string   $hook          The action.
 * @param callable $callback      The callback.
 * @param int      $priority      Ignored: callbacks run in the order added.
 * @param int      $accepted_args How many arguments the callback takes.
 *
 * @return bool Always true.
 */
function add_action( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	$GLOBALS['kntnt_em_test']['hooks'][ $hook ][] = [ $callback, $accepted_args ];
	return true;
}

/**
 * Stands in for WordPress's filter registry, which shares the action's.
 *
 * @param string   $hook          The filter.
 * @param callable $callback      The callback.
 * @param int      $priority      Ignored.
 * @param int      $accepted_args How many arguments the callback takes.
 *
 * @return bool Always true.
 */
function add_filter( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	return add_action( $hook, $callback, $priority, $accepted_args );
}

/**
 * Stands in for WordPress's action runner.
 *
 * @param string $hook    The action.
 * @param mixed  ...$args Its arguments.
 */
function do_action( string $hook, mixed ...$args ): void {
	foreach ( $GLOBALS['kntnt_em_test']['hooks'][ $hook ] ?? [] as [ $callback, $accepted_args ] ) {
		$callback( ...array_slice( $args, 0, $accepted_args ) );
	}
}

/**
 * Stands in for WordPress's filter runner.
 *
 * @param string $hook    The filter.
 * @param mixed  $value   The value to filter.
 * @param mixed  ...$args Further arguments.
 *
 * @return mixed The filtered value.
 */
function apply_filters( string $hook, mixed $value, mixed ...$args ): mixed {
	foreach ( $GLOBALS['kntnt_em_test']['hooks'][ $hook ] ?? [] as [ $callback, $accepted_args ] ) {
		$value = $callback( ...array_slice( [ $value, ...$args ], 0, $accepted_args ) );
	}
	return $value;
}

/**
 * Stands in for WordPress's option reader.
 *
 * @param string $name          The option.
 * @param mixed  $default_value What to give when it is missing.
 *
 * @return mixed The option's value.
 */
function get_option( string $name, mixed $default_value = false ): mixed {
	return $GLOBALS['kntnt_em_test']['options'][ $name ] ?? $default_value;
}

/**
 * Stands in for WordPress's option remover.
 *
 * @param string $name The option.
 *
 * @return bool True when it was there.
 */
function delete_option( string $name ): bool {
	$found = array_key_exists( $name, $GLOBALS['kntnt_em_test']['options'] );
	unset( $GLOBALS['kntnt_em_test']['options'][ $name ] );
	return $found;
}

/**
 * Stands in for WordPress's test of a logged-in visitor.
 *
 * @return bool As the test set it.
 */
function is_user_logged_in(): bool {
	return $GLOBALS['kntnt_em_test']['logged_in'];
}

/**
 * Stands in for WordPress's test of an admin request.
 *
 * @return bool As the test set it.
 */
function is_admin(): bool {
	return $GLOBALS['kntnt_em_test']['admin'];
}

/**
 * Stands in for WordPress's test of a feed.
 *
 * @return bool As the test set it.
 */
function is_feed(): bool {
	return $GLOBALS['kntnt_em_test']['feed'];
}

/**
 * Stands in for WordPress's test of a singular view, with its quirk: with
 * no post types given, any singular view passes.
 *
 * @param string|array<string> $post_types The post types to test for.
 *
 * @return bool True on a singular view of one of them.
 */
function is_singular( string|array $post_types = '' ): bool {
	$current = $GLOBALS['kntnt_em_test']['singular'];
	if ( $current === null ) {
		return false;
	}
	return empty( $post_types ) || in_array( $current, (array) $post_types, true );
}

/**
 * Stands in for WordPress's address of a file in a plugin.
 *
 * @param string $path   The file, relative to the plugin.
 * @param string $plugin A file in the plugin's directory.
 *
 * @return string The address.
 */
function plugins_url( string $path = '', string $plugin = '' ): string {
	return 'https://example.test/wp-content/plugins/' . basename( dirname( $plugin ) ) . '/' . $path;
}

/**
 * Stands in for WordPress's script queue, which keeps each script.
 *
 * @param string                                    $handle The handle.
 * @param string                                    $src    The address.
 * @param array<string>                             $deps   Its dependencies.
 * @param string|bool|null                          $ver    Its version.
 * @param array{strategy?: string, in_footer?: bool} $args  Its loading.
 */
function wp_enqueue_script( string $handle, string $src = '', array $deps = [], string|bool|null $ver = false, array $args = [] ): void {
	$GLOBALS['kntnt_em_test']['scripts'][ $handle ] = [ 'src' => $src, 'ver' => $ver, 'args' => $args ];
}

/**
 * Gives the attributes of each enqueued script's tag, as WordPress's script
 * printer assembles them and passes them through `wp_script_attributes`
 * (`WP_Scripts::do_item()` and `wp_get_script_tag()`).
 *
 * @return array<string, array<string, mixed>> The attributes, by handle.
 */
function kntnt_em_test_script_tags(): array {
	$tags = [];
	foreach ( $GLOBALS['kntnt_em_test']['scripts'] as $handle => $script ) {
		$attributes = [
			'src' => $script['src'] . ( is_string( $script['ver'] ) ? '?ver=' . $script['ver'] : '' ),
			'id' => "{$handle}-js",
		];
		if ( isset( $script['args']['strategy'] ) ) {
			$attributes[ $script['args']['strategy'] ] = true;
			$attributes['data-wp-strategy'] = $script['args']['strategy'];
		}
		$tags[ $handle ] = apply_filters( 'wp_script_attributes', $attributes );
	}
	return $tags;
}

/**
 * Stands in for WordPress's registry of settings, which keeps each one's
 * arguments, its sanitising callback among them.
 *
 * @param string               $option_group The settings group.
 * @param string               $option_name  The option.
 * @param array<string, mixed> $args         The arguments.
 */
function register_setting( string $option_group, string $option_name, array $args = [] ): void {
	$GLOBALS['kntnt_em_test']['settings'][ $option_name ] = [ 'group' => $option_group, ...$args ];
}

/**
 * Stands in for WordPress's queue of messages from saving a setting.
 *
 * @param string $setting The setting.
 * @param string $code    The message's code.
 * @param string $message The message.
 * @param string $type    Its type.
 */
function add_settings_error( string $setting, string $code, string $message, string $type = 'error' ): void {
	$GLOBALS['kntnt_em_test']['settings_errors'][] = [ 'setting' => $setting, 'code' => $code, 'message' => $message, 'type' => $type ];
}

/**
 * Stands in for WordPress's admin page registry, keeping each page under
 * Settings by its slug.
 *
 * @param string   $page_title The page's title.
 * @param string   $menu_title The menu item.
 * @param string   $capability Who may see it.
 * @param string   $menu_slug  The slug.
 * @param callable $callback   What renders it.
 *
 * @return string The page's hook name.
 */
function add_options_page( string $page_title, string $menu_title, string $capability, string $menu_slug, callable $callback ): string {
	$GLOBALS['kntnt_em_test']['options_pages'][ $menu_slug ] = [ 'capability' => $capability, 'callback' => $callback ];
	return "settings_page_{$menu_slug}";
}

/**
 * Stands in for WordPress's settings sections, which the tests do not render.
 *
 * @param string   $id       The section.
 * @param string   $title    Its title.
 * @param callable $callback What renders its introduction.
 * @param string   $page     The page.
 */
function add_settings_section( string $id, string $title, callable $callback, string $page ): void {}

/**
 * Stands in for WordPress's settings fields, which the tests do not render.
 *
 * @param string               $id       The field.
 * @param string               $title    Its label.
 * @param callable             $callback What renders it.
 * @param string               $page     The page.
 * @param string               $section  The section.
 * @param array<string, mixed> $args     Further arguments.
 */
function add_settings_field( string $id, string $title, callable $callback, string $page, string $section = 'default', array $args = [] ): void {}

/**
 * Stands in for WordPress's post types, as on a site with the client's
 * `magasin`: the public ones by name.
 *
 * @param array<string, mixed> $args   Only `public` is honoured.
 * @param string               $output Ignored: names.
 *
 * @return array<string, string> The names, by name.
 */
function get_post_types( array $args = [], string $output = 'names' ): array {
	$public = [ 'post', 'page', 'attachment', 'magasin' ];
	$names = ( $args['public'] ?? false ) ? $public : [ ...$public, 'revision', 'nav_menu_item' ];
	return array_combine( $names, $names );
}

/**
 * Stands in for WordPress's sanitiser of a line of text: no tags, no line
 * breaks or tabs, no runs of spaces, nothing around it.
 *
 * @param string $str The text.
 *
 * @return string The sanitised text.
 */
function sanitize_text_field( string $str ): string {
	return trim( (string) preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( $str ) ) );
}

/**
 * Stands in for WordPress's translation, here into English.
 *
 * @param string $text   The text.
 * @param string $domain The text domain.
 *
 * @return string The text.
 */
function __( string $text, string $domain = 'default' ): string {
	return $text;
}

require __DIR__ . '/../autoloader.php';

/**
 * Wires the plugin into the current request, as its main file does, from
 * scratch: the plugin is a singleton, and each test starts a new request.
 */
function kntnt_em_test_boot(): void {
	$plugin = new ReflectionClass( \Kntnt\Engagement_Metrics_WP\Plugin::class );
	$plugin->setStaticPropertyValue( 'instance', null );
	\Kntnt\Engagement_Metrics_WP\Plugin::get_instance( dirname( __DIR__ ) . '/kntnt-engagement-metrics-wp.php' );
}
