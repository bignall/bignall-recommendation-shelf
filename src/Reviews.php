<?php
/**
 * An item's review: what the site owner thinks of it, kept apart from the description.
 *
 * It's added after the full description on the item's own page, so it shows in any theme or template. A
 * template that places it with [bignall_rs_review] can turn that off in settings.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

final class Reviews {

	public const META = '_bignall_rs_review';

	/** @var array<int, true> Items whose review a shortcode has already printed on this request. */
	private static array $placed = array();

	public static function init(): void {
		// After WordPress has formatted the description, before the buy box (20).
		add_filter( 'the_content', array( self::class, 'append' ), 15 );
		add_shortcode( 'bignall_rs_review', array( self::class, 'shortcode' ) );
	}

	/** The saved review (HTML), or ''. */
	public static function get( int $item_id ): string {
		return (string) get_post_meta( $item_id, self::META, true );
	}

	/** @param string $review HTML, unslashed. */
	public static function save( int $item_id, string $review ): void {
		$review = trim( wp_kses_post( $review ) );
		if ( '' !== $review ) {
			update_post_meta( $item_id, self::META, wp_slash( $review ) );
		} else {
			delete_post_meta( $item_id, self::META );
		}
	}

	/** The review with its heading, or '' when there's none to show. An empty heading leaves it out. */
	public static function render( int $item_id, ?string $heading = null ): string {
		$review = post_password_required( $item_id ) ? '' : self::get( $item_id );
		if ( '' === $review ) {
			return '';
		}
		Render::useStyle();
		$heading = $heading ?? __( 'Review', 'bignall-recommendation-shelf' );
		$html    = '<div class="wtb-review">'
			. ( '' !== $heading ? '<h2 class="wtb-review__heading">' . esc_html( $heading ) . '</h2>' : '' )
			. '<div class="wtb-review__text">' . wpautop( wp_kses_post( $review ) ) . '</div></div>';

		/**
		 * Filter an item's review HTML.
		 *
		 * @param string $html    Markup.
		 * @param int    $item_id Item ID.
		 */
		return (string) apply_filters( 'bignall_rs_review_html', $html, $item_id );
	}

	/** @param array<string, string>|string $atts */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'id' => '', 'slug' => '', 'heading' => null ), (array) $atts, 'bignall_rs_review' );
		$id   = Shortcodes::findId( $atts );
		if ( ! $id && '' === $atts['id'] && '' === $atts['slug'] ) {
			$post = get_post();
			$id   = $post && Items::POST_TYPE === $post->post_type ? (int) $post->ID : 0;
		}
		// Placed by id in a post, only a published item's review shows, as with its card.
		if ( ! $id || ( 'publish' !== get_post_status( $id ) && (int) get_queried_object_id() !== $id ) ) {
			return '';
		}
		self::$placed[ $id ] = true;
		return self::render( $id, null !== $atts['heading'] ? (string) $atts['heading'] : null );
	}

	/** Add the review after the full description on an item's own page, unless it's placed there already. */
	public static function append( string $content ): string {
		if ( is_admin() || is_feed() || doing_filter( 'get_the_excerpt' ) || ! Settings::get( 'auto_review' ) ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post || Items::POST_TYPE !== $post->post_type || ! is_singular( Items::POST_TYPE ) || (int) get_queried_object_id() !== $post->ID ) {
			return $content;
		}
		if ( isset( self::$placed[ $post->ID ] ) || has_shortcode( $post->post_content, 'bignall_rs_review' ) ) {
			return $content;
		}
		return $content . self::render( $post->ID );
	}
}
