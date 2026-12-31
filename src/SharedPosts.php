<?php
/**
 * The posts an item was shared in, as cards on the item's page.
 *
 * Shares with a link that are set to show get a card. The post's own words are looked up from the
 * network when the item is saved (or shortly after another plugin records a share) and kept with the
 * item, so visitors' browsers never contact the network and nothing from it runs on the page. Networks
 * that don't let other sites read a post get a card with a link and no text.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

use BignallRS\Vendor\Bignall\WPFoundation\Share\Icons;

final class SharedPosts {

	/** What was found for each shown post, by its address. */
	public const META = '_bignall_rs_shared_posts';

	private const EVENT = 'bignall_rs_shared_posts';

	/** Seconds to wait before each try at looking up posts in the background. */
	private const TRIES = array( 60, 600, 3600 );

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
		add_action( self::EVENT, array( self::class, 'later' ), 10, 2 );
	}

	/**
	 * The shares that get a card: set to show, with a link, and not found to be deleted.
	 *
	 * @return list<array{date: string, place: string, url: string, note: string, show: bool}>
	 */
	public static function shown( int $item_id ): array {
		$found = self::found( $item_id );
		return array_values(
			array_filter(
				Shares::get( $item_id ),
				static fn ( array $s ): bool => $s['show'] && '' !== $s['url'] && 'gone' !== ( $found[ $s['url'] ]['status'] ?? '' )
			)
		);
	}

	/** @return array<string, array{status: string, text: string, author: string, time: int}> status is ok, none (the text can't be read) or gone. */
	public static function found( int $item_id ): array {
		$saved = get_post_meta( $item_id, self::META, true );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Look up the shown posts that are new or were last looked up over a day ago.
	 *
	 * @return bool False if a network didn't answer, or doesn't have the post yet, so it's worth trying again.
	 */
	public static function refresh( int $item_id ): bool {
		$old  = self::found( $item_id );
		$new  = array();
		$done = true;
		foreach ( Shares::get( $item_id ) as $share ) {
			$url = $share['url'];
			if ( ! $share['show'] || '' === $url || isset( $new[ $url ] ) ) {
				continue;
			}
			$had = $old[ $url ] ?? null;
			if ( $had && $had['time'] > time() - DAY_IN_SECONDS ) {
				$new[ $url ] = $had;
				continue;
			}
			$post = self::lookUp( $url );
			if ( 'missing' === $post['status'] ) {
				// A post that was there before has been deleted. A new one may just not be ready to read.
				$post['status'] = $had && 'none' !== $had['status'] ? 'gone' : 'failed';
			}
			if ( 'failed' === $post['status'] ) {
				$done = false;
				if ( $had ) {
					$new[ $url ] = $had;
				}
				continue;
			}
			$new[ $url ] = $post + array( 'time' => time() );
		}
		if ( $new !== $old ) {
			if ( $new ) {
				update_post_meta( $item_id, self::META, wp_slash( $new ) );
			} else {
				delete_post_meta( $item_id, self::META );
			}
			self::flush( $item_id );
		}
		return $done;
	}

	/** Look the posts up soon, in the background. */
	public static function schedule( int $item_id, int $try = 0 ): void {
		if ( isset( self::TRIES[ $try ] ) && self::shown( $item_id ) ) {
			wp_schedule_single_event( time() + self::TRIES[ $try ], self::EVENT, array( $item_id, $try ) );
		}
	}

	public static function later( int $item_id, int $try = 0 ): void {
		if ( Items::POST_TYPE === get_post_type( $item_id ) && ! self::refresh( $item_id ) ) {
			self::schedule( $item_id, $try + 1 );
		}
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
		return null !== self::mastodon( $url ) ? 'mastodon' : '';
	}

	/** @return array{host: string, id: string}|null Mastodon runs on many sites, so it's known by the shape of its addresses. */
	private static function mastodon( string $url ): ?array {
		return preg_match( '#^https://([^/?\#]+)/(?:@[\w.-]+(?:@[\w.-]+)?|users/[\w.-]+/statuses)/(\d{6,})/?(?:[?\#].*)?$#i', $url, $m )
			? array( 'host' => strtolower( $m[1] ), 'id' => $m[2] )
			: null;
	}

	/** @return array{status: string, text: string, author: string} status can also be failed or missing here. */
	private static function lookUp( string $url ): array {
		/**
		 * Whether to look up a shared post's text on its network. Without it, the card is just a link.
		 *
		 * @param bool   $allowed Whether to look it up.
		 * @param string $url     The post's address.
		 */
		if ( ! apply_filters( 'bignall_rs_look_up_shared_post', true, $url ) ) {
			return self::post( 'none' );
		}
		$masto = self::mastodon( $url );
		if ( 'bluesky' === self::network( $url ) ) {
			return self::blueskyPost( $url );
		}
		return $masto ? self::mastodonPost( $masto['host'], $masto['id'] ) : self::otherPost( $url );
	}

	/** @return array{status: string, text: string, author: string} */
	private static function post( string $status, string $text = '', string $author = '' ): array {
		return array(
			'status' => $status,
			'text'   => $text,
			'author' => $author,
		);
	}

	/** @return array{status: string, text: string, author: string} */
	private static function blueskyPost( string $url ): array {
		if ( ! preg_match( '#/profile/([\w.:%-]+)/post/(\w+)#', $url, $m ) ) {
			return self::post( 'none' );
		}
		$api = 'https://public.api.bsky.app/xrpc/';
		$who = rawurldecode( $m[1] );
		if ( ! str_starts_with( $who, 'did:' ) ) {
			$data = self::json( $api . 'com.atproto.identity.resolveHandle?handle=' . rawurlencode( $who ) );
			$who  = is_string( $data['did'] ?? null ) ? $data['did'] : '';
			if ( '' === $who ) {
				return self::post( 'failed' );
			}
		}
		$data = self::json( $api . 'app.bsky.feed.getPosts?uris=' . rawurlencode( 'at://' . $who . '/app.bsky.feed.post/' . $m[2] ) );
		return self::readBluesky( $data );
	}

	/**
	 * @param array<mixed>|null $data Bluesky's answer.
	 * @return array{status: string, text: string, author: string}
	 */
	public static function readBluesky( ?array $data ): array {
		if ( ! is_array( $data['posts'] ?? null ) ) {
			return self::post( 'failed' );
		}
		$post = $data['posts'][0] ?? null;
		if ( ! is_array( $post ) ) {
			return self::post( 'missing' );
		}
		$author = is_array( $post['author'] ?? null ) ? $post['author'] : array();
		foreach ( (array) ( $author['labels'] ?? array() ) as $label ) {
			// The account asks for its posts to be shown only to people signed in to Bluesky.
			if ( '!no-unauthenticated' === ( $label['val'] ?? '' ) ) {
				return self::post( 'none' );
			}
		}
		return self::words( (string) ( $post['record']['text'] ?? '' ), self::author( (string) ( $author['displayName'] ?? '' ), (string) ( $author['handle'] ?? '' ) ) );
	}

	/** @return array{status: string, text: string, author: string} */
	private static function mastodonPost( string $host, string $id ): array {
		$code = 0;
		$data = self::json( 'https://' . $host . '/api/v1/statuses/' . $id, $code );
		if ( 404 === $code || 410 === $code ) {
			return self::post( 'missing' );
		}
		return 401 === $code || 403 === $code ? self::post( 'none' ) : self::readMastodon( $data, $host );
	}

	/**
	 * @param array<mixed>|null $data Mastodon's answer.
	 * @return array{status: string, text: string, author: string}
	 */
	public static function readMastodon( ?array $data, string $host ): array {
		if ( ! is_string( $data['content'] ?? null ) ) {
			return self::post( 'failed' );
		}
		if ( ! in_array( $data['visibility'] ?? '', array( 'public', 'unlisted' ), true ) || ! empty( $data['spoiler_text'] ) ) {
			return self::post( 'none' );
		}
		$acct = (string) ( $data['account']['acct'] ?? '' );
		return self::words( self::plain( $data['content'] ), self::author( (string) ( $data['account']['display_name'] ?? '' ), '' !== $acct && ! str_contains( $acct, '@' ) ? $acct . '@' . $host : $acct ) );
	}

	/**
	 * Networks WordPress itself knows how to ask, such as X, TikTok, YouTube, Pinterest and Reddit.
	 *
	 * @return array{status: string, text: string, author: string}
	 */
	private static function otherPost( string $url ): array {
		if ( ! function_exists( '_wp_oembed_get_object' ) ) {
			require_once ABSPATH . WPINC . '/class-wp-oembed.php';
		}
		$data = _wp_oembed_get_object()->get_data( $url, array( 'discover' => false ) );
		if ( ! is_object( $data ) ) {
			return self::post( 'none' );
		}
		$html = is_string( $data->html ?? null ) ? $data->html : '';
		$text = is_string( $data->title ?? null ) ? $data->title : '';
		if ( '' === $text && preg_match( '#<blockquote[^>]*>\s*<p[^>]*>(.*?)</p>#is', $html, $m ) ) {
			$text = $m[1];
		}
		return self::words( self::plain( $text ), is_string( $data->author_name ?? null ) ? $data->author_name : '' );
	}

	/** @return array{status: string, text: string, author: string} */
	private static function words( string $text, string $author ): array {
		// The post usually ends with this page's own address, which is no use on the page itself.
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( '' !== $host ) {
			$text = (string) preg_replace( '#(?:https?://)?(?:www\.)?' . preg_quote( (string) preg_replace( '/^www\./', '', $host ), '#' ) . '/\S*#i', '', $text );
		}
		$text = trim( (string) preg_replace( array( '/[ \t]+(?=\n|$)/', '/\n{3,}/' ), array( '', "\n\n" ), sanitize_textarea_field( $text ) ) );
		if ( mb_strlen( $text ) > 1000 ) {
			$text = rtrim( mb_substr( $text, 0, 1000 ) ) . '…';
		}
		return self::post( '' !== $text ? 'ok' : 'none', $text, sanitize_text_field( $author ) );
	}

	private static function author( string $name, string $handle ): string {
		$handle = '' !== $handle ? '@' . $handle : '';
		return trim( $name ) !== '' ? trim( trim( $name ) . ' ' . $handle ) : $handle;
	}

	/** HTML as plain text with its line breaks. */
	private static function plain( string $html ): string {
		$html = (string) preg_replace( array( '#<br\s*/?>#i', '#</p>\s*#i' ), array( "\n", "\n\n" ), $html );
		return html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/** @return array<mixed>|null */
	private static function json( string $url, int &$code = 0 ): ?array {
		$answer = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 5,
				'limit_response_size' => 500000,
				'headers'             => array( 'Accept' => 'application/json' ),
				'user-agent'          => 'Recommendation Shelf for WordPress',
			)
		);
		$code   = (int) wp_remote_retrieve_response_code( $answer );
		$data   = 200 === $code ? json_decode( wp_remote_retrieve_body( $answer ), true ) : null;
		return is_array( $data ) ? $data : null;
	}

	/** The cards with their heading, or '' when there are none to show. An empty heading leaves it out. */
	public static function render( int $item_id, ?string $heading = null ): string {
		$shares = post_password_required( $item_id ) ? array() : self::shown( $item_id );
		if ( ! $shares ) {
			return '';
		}
		Render::useStyle();
		$found   = self::found( $item_id );
		// Shares from before their words were looked up: fetch them in the background, trying at most once a day.
		$waiting = 'bignall_rs_shared_posts_' . $item_id;
		if ( array_diff( array_column( $shares, 'url' ), array_keys( $found ) ) && ! get_transient( $waiting ) ) {
			set_transient( $waiting, 1, DAY_IN_SECONDS );
			self::schedule( $item_id );
		}
		$heading = $heading ?? __( 'Shared on social media', 'bignall-recommendation-shelf' );
		$new_tab = (bool) Settings::get( 'new_tab' );
		$cards   = '';
		foreach ( $shares as $share ) {
			$post    = $found[ $share['url'] ] ?? self::post( 'none' );
			$network = self::network( $share['url'] );
			$place   = '' !== $share['place'] ? $share['place'] : (string) preg_replace( '/^www\./', '', (string) wp_parse_url( $share['url'], PHP_URL_HOST ) );
			/* translators: %s: where the post is, such as Bluesky */
			$link   = esc_html( sprintf( __( 'See the post on %s', 'bignall-recommendation-shelf' ), $place ) );
			$cards .= '<li class="wtb-post' . ( '' !== $network ? ' wtb-post--' . $network : '' ) . '">'
				. '<p class="wtb-post__place">' . Icons::svg( '' !== $network ? $network : 'link', 'wtb-post__icon' ) . '<span>' . esc_html( $place ) . '</span></p>'
				. ( '' !== $post['author'] ? '<p class="wtb-post__author">' . esc_html( $post['author'] ) . '</p>' : '' )
				. ( '' !== $post['text'] ? '<div class="wtb-post__text">' . wpautop( esc_html( $post['text'] ) ) . '</div>' : '' )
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
