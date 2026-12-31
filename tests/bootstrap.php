<?php
/**
 * Test bootstrap: Composer's autoloader plus the few WordPress functions plain-PHP tests reach.
 *
 * @package BignallRS
 */

declare(strict_types=1);

require dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! function_exists( 'wp_parse_url' ) ) {
	/**
	 * Same as WordPress's wrapper for the URLs these tests use.
	 *
	 * @param string $url       URL.
	 * @param int    $component PHP_URL_* constant, or -1 for all parts.
	 * @return mixed
	 */
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- test stand-in.
	}
}

if ( ! function_exists( 'sanitize_url' ) ) {
	/** Good enough for the plain addresses these tests use. */
	function sanitize_url( $url, $protocols = null ) {
		return $url;
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/** The parts of WordPress's version that matter here: one line, no tags, no %-encoded characters. */
	function sanitize_text_field( $text ) {
		return trim( (string) preg_replace( array( '/%[a-f0-9]{2}/i', '/\s+/' ), array( '', ' ' ), strip_tags( $text ) ) );
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	/** The parts of WordPress's version that matter here: no tags, line breaks kept. */
	function sanitize_textarea_field( $text ) {
		return trim( strip_tags( $text ) );
	}
}
