<?php
/**
 * Taint annotations for the WordPress functions the plugin passes data
 * through, for Psalm's taint analysis (psalm.xml).
 *
 * WordPress's stubs declare functions without bodies, so Psalm follows no
 * data through them: without these, a value from $_POST that went through
 * wp_unslash() or into the option and back out of get_option() would reach
 * an echo unseen. These declarations replace the stubs' for these functions
 * only. Never loaded by WordPress.
 *
 * - **Sources:** what a request or a setting brings in. The settings are
 *   sources because a site's administrator on a network may not post HTML
 *   (docs/security.md, *Against whom*, 3), and GitHub's answer because a
 *   release is someone else's text.
 * - **Flows:** functions that pass their input on unescaped.
 * - **Escapes:** functions whose output is safe in the context named.
 *
 * @package Kntnt\Engagement_Metrics_WP
 */

// Sources.

/**
 * @psalm-taint-source input
 */
function get_option( string $option, mixed $default_value = false ): mixed {}

/**
 * @psalm-taint-source input
 */
function get_user_meta( int $user_id, string $key = '', bool $single = false ): mixed {}

/**
 * @psalm-taint-source input
 */
function get_site_transient( string $transient ): mixed {}

/**
 * @psalm-taint-source input
 */
function wp_remote_retrieve_body( array|\WP_Error $response ): string {}

/**
 * Filters let other code change a value, so what comes back is input.
 *
 * @psalm-taint-source input
 */
function apply_filters( string $hook_name, mixed $value, mixed ...$args ): mixed {}

// Flows.

/**
 * @psalm-flow ($value) -> return
 */
function wp_unslash( string|array $value ): string|array {}

/**
 * Strips tags and line breaks, but leaves quotes.
 *
 * @psalm-flow ($str) -> return
 * @psalm-taint-escape html
 */
function sanitize_text_field( string $str ): string {}

/**
 * @psalm-flow ($text) -> return
 */
function wpautop( string $text, bool $br = true ): string {}

// Escapes.

/**
 * @psalm-flow ($text) -> return
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 */
function esc_html( string $text ): string {}

/**
 * @psalm-flow ($text) -> return
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 */
function esc_attr( string $text ): string {}

/**
 * @psalm-flow ($url) -> return
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 */
function esc_url( string $url, ?array $protocols = null, string $_context = 'display' ): string {}

/**
 * Leaves only the HTML a post may hold, with its attributes quoted.
 *
 * @psalm-flow ($data) -> return
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 */
function wp_kses_post( string $data ): string {}

/**
 * Lowercase letters, digits, dashes and underscores only.
 *
 * @psalm-taint-escape input
 */
function sanitize_key( string $key ): string {}
