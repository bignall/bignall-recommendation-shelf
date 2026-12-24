<?php
/**
 * An item's review: what the site owner thinks of it, kept apart from the description, and links to
 * other people's reviews of it. The links are for the owner's reference and aren't shown on the site.
 *
 * It's added after the full description on the item's own page, so it shows in any theme or template. A
 * template that places it with [bignall_rs_review] can turn that off in settings.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

final class Reviews {

	public const META       = '_bignall_rs_review';
	public const LINKS_META = '_bignall_rs_review_links';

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

	/**
	 * Links to other reviews of the item, for reference. Not shown on the site.
	 *
	 * @return list<array{url: string, note: string}> url is '' for a line that's only a note.
	 */
	public static function links( int $item_id ): array {
		$saved = get_post_meta( $item_id, self::LINKS_META, true );
		$links = array();
		foreach ( is_array( $saved ) ? $saved : array() as $row ) {
			$link = array(
				'url'  => (string) ( $row['url'] ?? '' ),
				'note' => (string) ( $row['note'] ?? '' ),
			);
			if ( '' !== $link['url'] . $link['note'] ) {
				$links[] = $link;
			}
		}
		return $links;
	}

	/** @param string $text One link per line, unslashed. See parseLinks(). */
	public static function saveLinks( int $item_id, string $text ): void {
		$links = self::parseLinks( $text );
		if ( $links ) {
			update_post_meta( $item_id, self::LINKS_META, wp_slash( $links ) );
		} else {
			delete_post_meta( $item_id, self::LINKS_META );
		}
	}

	/**
	 * Read a list of links: one per line, with an optional note before or after the address.
	 *
	 * @return list<array{url: string, note: string}>
	 */
	public static function parseLinks( string $text ): array {
		$links = array();
		foreach ( (array) preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			$line = (string) $line;
			$urls = preg_match_all( '#https?://\S+#i', $line, $m ) ? $m[0] : array();
			$note = trim( sanitize_text_field( (string) preg_replace( '#https?://\S+#i', ' ', $line ) ) );
			$urls = array_values( array_filter( array_map( static fn ( string $u ): string => sanitize_url( rtrim( $u, ',;' ), array( 'http', 'https' ) ), $urls ) ) );
			// The note goes with the line's first address; any others get a line of their own.
			foreach ( $urls ? $urls : array( '' ) as $i => $url ) {
				if ( '' !== $url . $note ) {
					$links[] = array(
						'url'  => $url,
						'note' => 0 === $i ? $note : '',
					);
				}
			}
		}
		return $links;
	}

	/**
	 * The links as text for a field, one per line, as parseLinks() reads them.
	 *
	 * @param list<array{url: string, note: string}> $links Links.
	 */
	public static function linksText( array $links ): string {
		return implode( "\n", array_map( static fn ( array $l ): string => trim( $l['url'] . ' ' . $l['note'] ), $links ) );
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
