<?php
/**
 * Plugin Name:       Bignall Recommendation Shelf
 * Plugin URI:        https://rbcreativesolutions.net/bignall-recommendation-shelf/
 * Description:       A shelf of the things you recommend: each with a photo, a short description and buttons to where people can get it. Only links that work show, and affiliate links get their disclosure added for you.
 * Version:           0.15.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            RB Creative Solutions
 * Author URI:        https://rbcreativesolutions.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bignall-recommendation-shelf
 *
 * @package Recommendation Shelf
 */

defined( 'ABSPATH' ) || exit;

// Keep this file PHP 5.6-compatible so old hosts get a notice instead of a parse error.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Recommendation Shelf requires PHP 8.1 or newer.', 'bignall-recommendation-shelf' ) . '</p></div>';
		}
	);
	return;
}

if ( ! file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Recommendation Shelf is missing its dependencies. Run "composer install" in the plugin folder, or install a release zip.', 'bignall-recommendation-shelf' ) . '</p></div>';
		}
	);
	return;
}

if ( file_exists( __DIR__ . '/vendor-prefixed/autoload.php' ) ) {
	require_once __DIR__ . '/vendor-prefixed/autoload.php';
}
require_once __DIR__ . '/vendor/autoload.php';

define( 'BIGNALL_RS_FILE', __FILE__ );

// Sites that ran Where to Buy, as Recommendation Shelf was called before 0.15.0: move its data to the new
// names before WP Foundation starts, and turn the old plugin off.
BignallRS\PrefixMigration::maybeRun();
BignallRS\PrefixMigration::replaceOldPlugin( __FILE__ );

BignallRS\Bootstrap::plugin( __FILE__ )->boot();
