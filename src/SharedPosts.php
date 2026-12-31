<?php
/**
 * The posts an item was shared in, as cards on the item's page.
 *
 * Shares with a link that are set to show get a card, with the words saved for the share. Those are
 * pasted in on the Shared tab, or passed along by the plugin that sent the post (see Shares::add()).
 * Nothing is ever fetched from a social network, by this site or by visitors' browsers.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

use BignallRS\Vendor\Bignall\WPFoundation\Share\Icons;

final class SharedPosts {

	private const NETWORKS = array(
		'bluesky'   => array( 'bsky.app' ),
		'facebook'  => array( 'facebook.com', 'fb.com', 'fb.watch' ),
		'x'         => array( 'x.com', 'twitter.com' ),
		'linkedin'  => array( 'linkedin.com', 'lnkd.in' ),
		'pinterest' => array( 'pinterest.com', 'pin.it' ),
		'threads'   => array( 'threads.net', 'threads.com' ),
	);

	/** @var array<int, true> Items whose posts a shortcode has already printed on this request. */
	private static array $placed = array();

	public static function init(): void {
		// After the review (15), before the buy box (20).
		add_filter( 'the_content', array( self::class, 'append' ), 16 );
		add_shortcode( 'bignall_rs_shared', array( self::class, 'shortcode' ) );
	}

	/**
	 * The shares that get a card: set to show, with a link.
	 *
	 * @return list<array{date: string, place: string, url: string, note: string, text: string, author: string, show: bool}>
	 */
	public static function shown( int $item_id ): array {
		return array_values( array_filter( Shares::get( $item_id ), static fn ( array $s ): bool => $s['show'] && '' !== $s['url'] ) );
	}

	/** Have the item's page made afresh, where a cache keeps a copy. */
	public static function flush( int $item_id ): void {
		clean_post_cache( $item_id );
		$url = get_permalink( $item_id );
		if ( $url && function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache( $url );
		}

		/**
		 * An item's shared posts changed outside the editor, for clearing a page cache.
		 *
		 * @param int $item_id Item ID.
		 */
		do_action( 'bignall_rs_shared_posts_changed', $item_id );
	}

	/** Which network an address is on: bluesky, mastodon, facebook… or '' if it isn't one we know. */
	public static function network( string $url ): string {
		$host = (string) preg_replace( '/^(www|m|mobile)\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
		foreach ( self::NETWORKS as $network => $hosts ) {
			foreach ( $hosts as $known ) {
				if ( $host === $known || str_ends_with( $host, '.' . $known ) ) {
					return $network;
				}
			}
		}
		// Mastodon runs on many sites, so it's known by the shape of its addresses.
		return preg_match( '#^https://[^/?\#]+/(?:@[\w.-]+(?:@[\w.-]+)?|users/[\w.-]+/statuses)/\d{6,}/?(?:[?\#].*)?$#i', $url ) ? 'mastodon' : '';
	}

	/** A post's words for its card. It usually ends with this page's own address, which is no use on the page itself. */
	public static function words( string $text, string $home ): string {
		$host = (string) preg_replace( '/^www\./', '', (string) wp_parse_url( $home, PHP_URL_HOST ) );
		if ( '' !== $host ) {
			$text = (string) preg_replace( '#(?<![\w.-])(?:https?://)?(?:www\.)?' . preg_quote( $host, '#' ) . '/\S*#i', '', $text );
		}
		return trim( (string) preg_replace( array( '/[ \t]+(?=\n|$)/', '/\n{3,}/' ), array( '', "\n\n" ), $text ) );
	}

	/** The cards with their heading, or '' when there are none to show. An empty heading leaves it out. */
	public static function render( int $item_id, ?string $heading = null ): string {
		$shares = post_password_required( $item_id ) ? array() : self::shown( $item_id );
		if ( ! $shares ) {
			return '';
		}
		Render::useStyle();
		$heading = $heading ?? __( 'Shared on social media', 'bignall-recommendation-shelf' );
		$new_tab = (bool) Settings::get( 'new_tab' );
		$cards   = '';
		foreach ( $shares as $share ) {
			$text    = self::words( $share['text'], home_url() );
			$network = self::network( $share['url'] );
			$place   = '' !== $share['place'] ? $share['place'] : (string) preg_replace( '/^www\./', '', (string) wp_parse_url( $share['url'], PHP_URL_HOST ) );
			/* translators: %s: where the post is, such as Bluesky */
			$link   = esc_html( sprintf( __( 'See the post on %s', 'bignall-recommendation-shelf' ), $place ) );
			$cards .= '<li class="wtb-post' . ( '' !== $network ? ' wtb-post--' . $network : '' ) . '">'
				. '<p class="wtb-post__place">' . Icons::svg( '' !== $network ? $network : 'link', 'wtb-post__icon' ) . '<span>' . esc_html( $place ) . '</span></p>'
				. ( '' !== $share['author'] ? '<p class="wtb-post__author">' . esc_html( $share['author'] ) . '</p>' : '' )
				. ( '' !== $text ? '<div class="wtb-post__text">' . wpautop( esc_html( $text ) ) . '</div>' : '' )
				. '<p class="wtb-post__foot">'
				. ( '' !== $share['date'] ? '<time datetime="' . esc_attr( $share['date'] ) . '">' . esc_html( Shares::dateLabel( $share['date'] ) ) . '</time>' : '' )
				. '<a href="' . esc_url( $share['url'] ) . '"' . ( $new_tab ? ' target="_blank" rel="noopener"' : '' ) . '>' . $link
				. ( $new_tab ? '<span class="wtb-sr"> ' . esc_html__( '(opens in a new tab)', 'bignall-recommendation-shelf' ) . '</span>' : '' ) . '</a></p></li>';
		}
		$html = '<div class="wtb-shared">'
			. ( '' !== $heading ? '<h2 class="wtb-shared__heading">' . esc_html( $heading ) . '</h2>' : '' )
			. '<ul class="wtb-shared__list" role="list">' . $cards . '</ul></div>';

		/**
		 * Filter the HTML of an item's shared posts.
		 *
		 * @param string $html    Markup.
		 * @param int    $item_id Item ID.
		 */
		return (string) apply_filters( 'bignall_rs_shared_html', $html, $item_id );
	}

	/** @param array<string, string>|string $atts */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'id' => '', 'slug' => '', 'heading' => null ), (array) $atts, 'bignall_rs_shared' );
		$id   = Shortcodes::findId( $atts );
		if ( ! $id && '' === $atts['id'] && '' === $atts['slug'] ) {
			$post = get_post();
			$id   = $post && Items::POST_TYPE === $post->post_type ? (int) $post->ID : 0;
		}
		// Placed by id in a post, only a published item's posts show, as with its card.
		if ( ! $id || ( 'publish' !== get_post_status( $id ) && (int) get_queried_object_id() !== $id ) ) {
			return '';
		}
		self::$placed[ $id ] = true;
		return self::render( $id, null !== $atts['heading'] ? (string) $atts['heading'] : null );
	}

	/** Add the cards after the description and review on an item's own page, unless they're placed there already. */
	public static function append( string $content ): string {
		if ( is_admin() || is_feed() || doing_filter( 'get_the_excerpt' ) || ! Settings::get( 'auto_shared' ) ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post || Items::POST_TYPE !== $post->post_type || ! is_singular( Items::POST_TYPE ) || (int) get_queried_object_id() !== $post->ID ) {
			return $content;
		}
		if ( isset( self::$placed[ $post->ID ] ) || has_shortcode( $post->post_content, 'bignall_rs_shared' ) ) {
			return $content;
		}
		return $content . self::render( $post->ID );
	}
}
