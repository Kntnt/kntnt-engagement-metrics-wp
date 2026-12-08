<?php
/**
 * Bootstraps the unit tests, which need no WordPress: the little of it they
 * reach is stood in for below, and the end-to-end suite covers the rest.
 *
 * A test sets the request in `$GLOBALS['kntnt_em_test']`: `options`,
 * `logged_in`, `admin`, `feed`, and `singular`, the post type of the singular
 * view or null for any other view. The logged-in user is `user_id`, with the
 * capabilities in `caps` and the meta in `user_meta`, by user and key, and
 * `nonce` says whether the request's nonce is valid. The stand-ins keep what
 * the plugin registers there too: `hooks`, `scripts`, `settings`,
 * `settings_errors` and `options_pages`, and what it does: `nocache`, true
 * once it has sent the headers against caching. `wp_die()` and
 * `wp_safe_redirect()` throw a `Kntnt_Em_Test_Exit`, which stands for the end
 * of the request. For the updater, `site_transients` holds the site
 * transients, `http` the answer to the next request, as a `WP_Error` or an
 * array with `code` and `body`, and `requests` the addresses requested.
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
		'site_transients' => [],
		'http' => [ 'code' => 404, 'body' => '' ],
		'requests' => [],
		'logged_in' => false,
		'user_id' => 0,
		'caps' => [],
		'user_meta' => [],
		'nonce' => true,
		'nocache' => false,
		'admin' => false,
		'feed' => false,
		'singular' => 'post',
		'site_id' => 1,
		'switched' => [],
		...$state,
	];
}

/**
 * Stands for the end of a request, by `wp_die()` or after a redirect, so that
 * a test can see how a request ended without exiting.
 */
final class Kntnt_Em_Test_Exit extends Exception {

	/**
	 * Keeps how the request ended.
	 *
	 * @param string $how      `die` or `redirect`.
	 * @param string $detail   The message, or the address redirected to.
	 * @param int    $response The HTTP status.
	 */
	public function __construct( public readonly string $how, public readonly string $detail, public readonly int $response ) {
		parent::__construct( "{$how}: {$detail}" );
	}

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
 * Stands in for WordPress's test of a network, which the test makes one by
 * giving its sites' options under `sites`, by site ID.
 *
 * @return bool Whether the site is part of a network.
 */
function is_multisite(): bool {
	return isset( $GLOBALS['kntnt_em_test']['sites'] );
}

/**
 * Stands in for WordPress's query of a network's sites, here only for the
 * IDs of all of them.
 *
 * @param array<string, mixed> $args The query.
 *
 * @return list<int> The sites' IDs.
 */
function get_sites( array $args = [] ): array {
	if ( ( $args['fields'] ?? null ) !== 'ids' || ( $args['number'] ?? 100 ) !== 0 ) {
		throw new LogicException( 'The stand-in gives only the IDs of every site.' );
	}
	return array_keys( $GLOBALS['kntnt_em_test']['sites'] );
}

/**
 * Stands in for WordPress's switch to another site of the network: that
 * site's options become the current ones.
 *
 * @param int $site_id The site.
 *
 * @return bool Always true.
 */
function switch_to_blog( int $site_id ): bool {
	$test = &$GLOBALS['kntnt_em_test'];
	$test['sites'][ $test['site_id'] ] = $test['options'];
	$test['switched'][] = $test['site_id'];
	$test['site_id'] = $site_id;
	$test['options'] = $test['sites'][ $site_id ];
	return true;
}

/**
 * Stands in for WordPress's switch back to the site before the last
 * switch_to_blog().
 *
 * @return bool Whether there was a switch to undo.
 */
function restore_current_blog(): bool {
	$test = &$GLOBALS['kntnt_em_test'];
	if ( $test['switched'] === [] ) {
		return false;
	}
	$test['sites'][ $test['site_id'] ] = $test['options'];
	$test['site_id'] = array_pop( $test['switched'] );
	$test['options'] = $test['sites'][ $test['site_id'] ];
	return true;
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
 * Stands in for WordPress's current user's id.
 *
 * @return int The id, or 0 when nobody is logged in.
 */
function get_current_user_id(): int {
	return $GLOBALS['kntnt_em_test']['logged_in'] ? $GLOBALS['kntnt_em_test']['user_id'] : 0;
}

/**
 * Stands in for WordPress's capability check of the current user.
 *
 * @param string $capability The capability.
 * @param mixed  ...$args    Ignored.
 *
 * @return bool True when the user is logged in and has it.
 */
function current_user_can( string $capability, mixed ...$args ): bool {
	return $GLOBALS['kntnt_em_test']['logged_in'] && in_array( $capability, $GLOBALS['kntnt_em_test']['caps'], true );
}

/**
 * Stands in for WordPress's user meta, read as a single value.
 *
 * @param int    $user_id The user.
 * @param string $key     The key.
 * @param bool   $single  Ignored: always a single value.
 *
 * @return mixed The value, or '' when there is none.
 */
function get_user_meta( int $user_id, string $key = '', bool $single = false ): mixed {
	return $GLOBALS['kntnt_em_test']['user_meta'][ $user_id ][ $key ] ?? '';
}

/**
 * Stands in for WordPress's user meta writer.
 *
 * @param int    $user_id The user.
 * @param string $key     The key.
 * @param mixed  $value   The value.
 *
 * @return bool Always true.
 */
function update_user_meta( int $user_id, string $key, mixed $value ): bool {
	$GLOBALS['kntnt_em_test']['user_meta'][ $user_id ][ $key ] = $value;
	return true;
}

/**
 * Stands in for WordPress's user meta remover.
 *
 * @param int    $user_id The user.
 * @param string $key     The key.
 *
 * @return bool True when it was there.
 */
function delete_user_meta( int $user_id, string $key ): bool {
	$found = isset( $GLOBALS['kntnt_em_test']['user_meta'][ $user_id ][ $key ] );
	unset( $GLOBALS['kntnt_em_test']['user_meta'][ $user_id ][ $key ] );
	return $found;
}

/**
 * Stands in for WordPress's metadata remover, here only for every user's
 * value of a key, as `delete_metadata( 'user', 0, $key, '', true )` removes
 * it.
 *
 * @param string $meta_type  Only `user`.
 * @param int    $object_id  Ignored with `$delete_all`.
 * @param string $meta_key   The key.
 * @param mixed  $meta_value Ignored.
 * @param bool   $delete_all Must be true.
 *
 * @return bool True.
 */
function delete_metadata( string $meta_type, int $object_id, string $meta_key, mixed $meta_value = '', bool $delete_all = false ): bool {
	if ( $meta_type !== 'user' || ! $delete_all ) {
		throw new LogicException( 'The stand-in removes only every user\'s value of a key.' );
	}
	foreach ( array_keys( $GLOBALS['kntnt_em_test']['user_meta'] ) as $user_id ) {
		unset( $GLOBALS['kntnt_em_test']['user_meta'][ $user_id ][ $meta_key ] );
	}
	return true;
}

/**
 * Stands in for WordPress's headers against caching, noting that they were
 * sent.
 */
function nocache_headers(): void {
	$GLOBALS['kntnt_em_test']['nocache'] = true;
}

/**
 * Stands in for WordPress's check of an admin form's nonce, which ends the
 * request with 403 when it fails.
 *
 * @param string $action    The nonce's action.
 * @param string $query_arg The field that holds it.
 *
 * @return int 1 when it is valid.
 */
function check_admin_referer( string $action = '', string $query_arg = '_wpnonce' ): int {
	if ( ! $GLOBALS['kntnt_em_test']['nonce'] ) {
		wp_die( 'The link you followed has expired.', '', [ 'response' => 403 ] );
	}
	return 1;
}

/**
 * Stands in for WordPress's end of a request with a message.
 *
 * @param string               $message The message.
 * @param string               $title   Ignored.
 * @param array<string, mixed> $args    `response`, the status.
 *
 * @throws Kntnt_Em_Test_Exit Always.
 */
function wp_die( string $message = '', string $title = '', array $args = [] ): never {
	throw new Kntnt_Em_Test_Exit( 'die', $message, (int) ( $args['response'] ?? 500 ) );
}

/**
 * Stands in for WordPress's redirect within the site, which the caller
 * follows with `exit`.
 *
 * @param string $location The address.
 * @param int    $status   The status.
 *
 * @throws Kntnt_Em_Test_Exit Always.
 */
function wp_safe_redirect( string $location, int $status = 302 ): never {
	throw new Kntnt_Em_Test_Exit( 'redirect', $location, $status );
}

/**
 * Stands in for WordPress's address of an admin page.
 *
 * @param string $path The page, relative to wp-admin.
 *
 * @return string The address.
 */
function admin_url( string $path = '' ): string {
	return 'https://example.test/wp-admin/' . $path;
}

/**
 * Stands in for WordPress's removal of the slashes it adds to request data.
 *
 * @param mixed $value The value.
 *
 * @return mixed The value without them.
 */
function wp_unslash( mixed $value ): mixed {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}

/**
 * Stands in for WordPress's sanitiser of a key: lowercase letters, digits,
 * dashes and underscores.
 *
 * @param string $key The key.
 *
 * @return string The key.
 */
function sanitize_key( string $key ): string {
	return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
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

/**
 * Stands in for WordPress's translation and escaping for HTML, here into
 * English.
 *
 * @param string $text   The text.
 * @param string $domain The text domain.
 *
 * @return string The text, escaped.
 */
function esc_html__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES );
}

/**
 * Stands in for WordPress's error object, as far as the updater reads it.
 */
final class WP_Error {

	/**
	 * Keeps the message.
	 *
	 * @param string $code    The error's code.
	 * @param string $message The message.
	 */
	public function __construct( private string $code = '', private string $message = '' ) {}

	/**
	 * Gives the message.
	 *
	 * @return string The message.
	 */
	public function get_error_message(): string {
		return $this->message;
	}

}

/**
 * Stands in for WordPress's plugin upgrader, as far as its check of an
 * unpacked package goes: it records the package and gives the answer the
 * test set, or the package when there is none.
 */
final class Plugin_Upgrader {

	/**
	 * The packages checked, in order.
	 *
	 * @var list<mixed>
	 */
	public array $checked = [];

	/**
	 * Keeps the answer.
	 *
	 * @param mixed $answer What the check gives, such as a WP_Error.
	 */
	public function __construct( private mixed $answer = null ) {}

	/**
	 * Records the package and gives the answer.
	 *
	 * @param mixed $source The unpacked package's directory.
	 *
	 * @return mixed The answer, or the package.
	 */
	public function check_package( mixed $source ): mixed {
		$this->checked[] = $source;
		return $this->answer ?? $source;
	}

}

/**
 * Stands in for WordPress's test of an error.
 *
 * @param mixed $thing What to test.
 *
 * @return bool True for a WP_Error.
 */
function is_wp_error( mixed $thing ): bool {
	return $thing instanceof WP_Error;
}

/**
 * Stands in for WordPress's site transients, which never expire here.
 *
 * @param string $transient The transient.
 *
 * @return mixed Its value, or false.
 */
function get_site_transient( string $transient ): mixed {
	return $GLOBALS['kntnt_em_test']['site_transients'][ $transient ]['value'] ?? false;
}

/**
 * Stands in for WordPress's site transients, keeping the expiry to test it.
 *
 * @param string $transient  The transient.
 * @param mixed  $value      Its value.
 * @param int    $expiration Its lifetime in seconds.
 *
 * @return bool Always true.
 */
function set_site_transient( string $transient, mixed $value, int $expiration = 0 ): bool {
	$GLOBALS['kntnt_em_test']['site_transients'][ $transient ] = [ 'value' => $value, 'expiration' => $expiration ];
	return true;
}

/**
 * Stands in for WordPress's site transients.
 *
 * @param string $transient The transient.
 *
 * @return bool True when it was there.
 */
function delete_site_transient( string $transient ): bool {
	$found = isset( $GLOBALS['kntnt_em_test']['site_transients'][ $transient ] );
	unset( $GLOBALS['kntnt_em_test']['site_transients'][ $transient ] );
	return $found;
}

/**
 * Stands in for WordPress's HTTP client: records the address and gives the
 * answer the test set.
 *
 * @param string               $url  The address.
 * @param array<string, mixed> $args The request's arguments.
 *
 * @return array<string, mixed>|WP_Error The answer.
 */
function wp_remote_get( string $url, array $args = [] ): array|WP_Error {
	$GLOBALS['kntnt_em_test']['requests'][] = $url;
	return $GLOBALS['kntnt_em_test']['http'];
}

/**
 * Stands in for WordPress's reader of an answer's status.
 *
 * @param array<string, mixed>|WP_Error $response The answer.
 *
 * @return int|string The status, or '' for an error.
 */
function wp_remote_retrieve_response_code( array|WP_Error $response ): int|string {
	return is_array( $response ) ? $response['code'] : '';
}

/**
 * Stands in for WordPress's reader of an answer's body.
 *
 * @param array<string, mixed>|WP_Error $response The answer.
 *
 * @return string The body, or '' for an error.
 */
function wp_remote_retrieve_body( array|WP_Error $response ): string {
	return is_array( $response ) ? $response['body'] : '';
}

/**
 * Stands in for WordPress's URL parser.
 *
 * @param string $url       The address.
 * @param int    $component The part, as for parse_url().
 *
 * @return mixed The part.
 */
function wp_parse_url( string $url, int $component = -1 ): mixed {
	return parse_url( $url, $component );
}

/**
 * Stands in for WordPress's reader of a file's header, as WordPress reads
 * it: each field from the first line that names it.
 *
 * @param string                $file    The file.
 * @param array<string, string> $headers The fields, by key.
 *
 * @return array<string, string> The values, by key.
 */
function get_file_data( string $file, array $headers ): array {
	$text = (string) file_get_contents( $file );
	$values = [];
	foreach ( $headers as $key => $field ) {
		$found = preg_match( '/^(?:[ \t]*<\?php)?[ \t\/*#@]*' . preg_quote( $field, '/' ) . ':(.*)$/mi', $text, $match );
		$values[ $key ] = $found ? trim( $match[1] ) : '';
	}
	return $values;
}

/**
 * Stands in for WordPress's name of a plugin file, relative to the plugins
 * directory.
 *
 * @param string $file The file.
 *
 * @return string Its directory and name.
 */
function plugin_basename( string $file ): string {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}

/**
 * Stands in for WordPress's site information, here only its version.
 *
 * @param string $show What to give.
 *
 * @return string The WordPress version for `version`, else ''.
 */
function get_bloginfo( string $show = '' ): string {
	return $show === 'version' ? '6.9' : '';
}

/**
 * Stands in for WordPress's paragraph formatter.
 *
 * @param string $text The text.
 *
 * @return string The text in paragraphs.
 */
function wpautop( string $text ): string {
	return '<p>' . str_replace( "\n\n", "</p>\n<p>", trim( $text ) ) . '</p>';
}

/**
 * Stands in for WordPress's filter of post HTML, which lets this through.
 *
 * @param string $text The HTML.
 *
 * @return string The HTML.
 */
function wp_kses_post( string $text ): string {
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
