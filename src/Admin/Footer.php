<?php
/**
 * The line at the bottom of every Recommendation Shelf screen: a request for a review where
 * WordPress says "Thank you for creating with WordPress", and this plugin's version.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS\Admin;

use BignallRS\App;
use BignallRS\Items;

final class Footer {

	private const REVIEWS = 'https://wordpress.org/support/plugin/bignall-recommendation-shelf/reviews/#new-post';

	public static function init(): void {
		// After the shared support box's own footer line.
		add_filter( 'admin_footer_text', array( self::class, 'text' ), 20 );
		add_filter( 'update_footer', array( self::class, 'version' ), 20 );
	}

	/** Whether this is one of our screens: items, their categories, and every page in our menu, the add-ons' included. */
	private static function isOurs(): bool {
		$screen = get_current_screen();
		return null !== $screen
			&& ( Items::POST_TYPE === $screen->post_type || str_starts_with( $screen->id, Items::POST_TYPE . '_page_' ) );
	}

	/**
	 * @param mixed $text Footer text.
	 * @return mixed
	 */
	public static function text( $text ) {
		if ( ! self::isOurs() ) {
			return $text;
		}
		$line = sprintf(
			/* translators: 1: Recommendation Shelf, 2: five stars, 3: link to WordPress.org, 4: link to RB Creative Solutions */
			esc_html__( 'Please rate %1$s %2$s on %3$s to help spread the word. Thank you from %4$s!', 'bignall-recommendation-shelf' ),
			'<strong>Recommendation Shelf</strong>',
			'<a style="letter-spacing:1px;text-decoration:none;white-space:nowrap" href="' . esc_url( self::REVIEWS ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr__( 'Rate Recommendation Shelf (opens in a new tab)', 'bignall-recommendation-shelf' ) . '">★★★★★</a>',
			AboutPage::anchor( self::REVIEWS, 'WordPress.org' ),
			AboutPage::anchor( AboutPage::SITE, 'RB Creative Solutions' )
		);
		// Someone who hid the support box gets "Show the support box" in the line this replaces, and
		// nowhere else: keep it.
		if ( is_string( $text ) && preg_match( '#<a [^>]*admin-post\.php\?action=[^>]*>.*?</a>#s', $text, $show ) ) {
			$line .= ' ' . $show[0];
		}
		return $line;
	}

	/**
	 * @param mixed $text Footer text.
	 * @return mixed
	 */
	public static function version( $text ) {
		return self::isOurs() ? esc_html( 'Recommendation Shelf ' . App::version() ) : $text;
	}
}
