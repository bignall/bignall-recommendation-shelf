<?php
/**
 * The Item post type, its categories, and each item's store links.
 *
 * An item's links are saved as one meta array: store id => [ 'url' => '', 'alc' => 0 ], where
 * `alc` is an Offer Link Cloaker link id used instead of a pasted URL.
 *
 * @package Recommendation Shelf
 */

declare(strict_types=1);

namespace BignallRS;

final class Items {

	public const POST_TYPE = 'bignall_rs_item';
	public const TAXONOMY  = 'bignall_rs_category';
	public const META      = '_bignall_rs_links';

	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'rest_api_init', array( self::class, 'restFields' ) );
		add_filter( 'taxonomy_template_hierarchy', array( self::class, 'categoryTemplates' ) );
	}

	public static function register(): void {
		// Taxonomy first: WordPress orders rewrite rules by registration, and the item rules
		// (including /where-to-buy/<item>/<attachment>/) would otherwise catch
		// /where-to-buy/category/<name>/ before the category rule sees it.
		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Item Categories', 'bignall-recommendation-shelf' ),
					'singular_name' => __( 'Item Category', 'bignall-recommendation-shelf' ),
					'menu_name'     => __( 'Categories', 'bignall-recommendation-shelf' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => self::slug() . '/category', 'with_front' => false ),
			)
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'        => array(
					'name'               => __( 'Picks', 'bignall-recommendation-shelf' ),
					'singular_name'      => __( 'Item', 'bignall-recommendation-shelf' ),
					'add_new_item'       => __( 'Add Item', 'bignall-recommendation-shelf' ),
					'edit_item'          => __( 'Edit Item', 'bignall-recommendation-shelf' ),
					'new_item'           => __( 'New Item', 'bignall-recommendation-shelf' ),
					'view_item'          => __( 'View Item', 'bignall-recommendation-shelf' ),
					'view_items'         => __( 'View Items', 'bignall-recommendation-shelf' ),
					'search_items'       => __( 'Search Items', 'bignall-recommendation-shelf' ),
					'not_found'          => __( 'No items found.', 'bignall-recommendation-shelf' ),
					'all_items'          => __( 'All Items', 'bignall-recommendation-shelf' ),
					'archives'           => __( 'Picks', 'bignall-recommendation-shelf' ),
					'featured_image'     => __( 'Item photo', 'bignall-recommendation-shelf' ),
					'set_featured_image' => __( 'Set item photo', 'bignall-recommendation-shelf' ),
					'menu_name'          => __( 'Recommendation Shelf', 'bignall-recommendation-shelf' ),
					'name_admin_bar'     => __( 'Recommendation Shelf item', 'bignall-recommendation-shelf' ),
				),
				'description'   => __( 'Things I recommend, and where to buy them.', 'bignall-recommendation-shelf' ),
				'public'        => true,
				'has_archive'   => self::slug(),
				'rewrite'       => array( 'slug' => self::slug(), 'with_front' => false ),
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-cart',
				'menu_position' => 21,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			)
		);

	}

	/**
	 * Category pages use the item list page's template when the theme has no category template.
	 * Without this, themes with no taxonomy template (such as Etch) fall back to a bare default.
	 * A taxonomy-bignall_rs_category template, if the theme has one, still wins.
	 *
	 * @param list<string> $templates Template candidates, most specific first.
	 * @return list<string>
	 */
	public static function categoryTemplates( array $templates ): array {
		if ( ! is_tax( self::TAXONOMY ) ) {
			return $templates;
		}
		$list = 'archive-' . self::POST_TYPE . '.php';
		$at   = array_search( 'taxonomy.php', $templates, true );
		if ( false === $at ) {
			$templates[] = $list;
		} else {
			array_splice( $templates, $at, 0, array( $list ) );
		}
		return array_values( array_unique( $templates ) );
	}

	/** URL base for items and their list page, e.g. /where-to-buy/my-harness/. Set in settings. */
	public static function slug(): string {
		$slug = sanitize_title( (string) Settings::get( 'slug' ) );
		/**
		 * Filter the URL base for items and the item list page.
		 *
		 * @param string $slug From settings; default "where-to-buy".
		 */
		$slug = '' !== $slug ? $slug : Settings::DEFAULT_SLUG;
		$slug = apply_filters_deprecated( 'wtb_item_slug', array( $slug ), '0.14.0', 'bignall_rs_item_slug' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Old name, kept working for existing code.
		$slug = apply_filters_deprecated( 'where_to_buy_item_slug', array( $slug ), '0.15.0', 'bignall_rs_item_slug' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Name before Recommendation Shelf, kept working for existing code.
		$slug = sanitize_title( (string) apply_filters( 'bignall_rs_item_slug', $slug ) );
		return '' !== $slug ? $slug : Settings::DEFAULT_SLUG;
	}

	/** @return array<string, array{url: string, alc: int}> Saved links keyed by store id. */
	public static function links( int $item_id ): array {
		$raw = get_post_meta( $item_id, self::META, true );
		$out = array();
		if ( is_array( $raw ) ) {
			foreach ( $raw as $store_id => $entry ) {
				if ( is_array( $entry ) ) {
					$out[ (string) $store_id ] = array(
						'url' => (string) ( $entry['url'] ?? '' ),
						'alc' => (int) ( $entry['alc'] ?? 0 ),
					);
				}
			}
		}
		return $out;
	}

	/** @param array<string, array{url: string, alc: int}> $links */
	public static function saveLinks( int $item_id, array $links ): void {
		$links = array_filter( $links, static fn ( array $e ): bool => '' !== $e['url'] || $e['alc'] > 0 );
		if ( $links ) {
			update_post_meta( $item_id, self::META, $links );
		} else {
			delete_post_meta( $item_id, self::META );
		}
	}

	/**
	 * Check one store's link for an item.
	 *
	 * @param array<string, string|int> $store Store from Stores.
	 * @param array{url: string, alc: int} $entry Saved link.
	 * @return array{ok: bool, href: string, reason: string}
	 */
	public static function check( array $store, array $entry, int $item_id = 0 ): array {
		$no = static fn ( string $reason ): array => array( 'ok' => false, 'href' => '', 'reason' => $reason );

		if ( $entry['alc'] > 0 ) {
			if ( ! Cloaker::active() ) {
				return $no( __( 'Uses a cloaked link, but Offer Link Cloaker is not active.', 'bignall-recommendation-shelf' ) );
			}
			$cloaked = Cloaker::resolve( $entry['alc'], $item_id );
			if ( '' !== $cloaked['reason'] ) {
				return $no( $cloaked['reason'] );
			}
			$target = $cloaked['target'];
			$href   = $cloaked['href'];
		} elseif ( '' !== $entry['url'] ) {
			$target = $entry['url'];
			$href   = self::withTag( $store, $entry['url'] );
		} else {
			return $no( __( 'No link.', 'bignall-recommendation-shelf' ) );
		}

		if ( ! self::isUrl( $target ) ) {
			return $no( __( 'Not a full web address (it must start with http:// or https://).', 'bignall-recommendation-shelf' ) );
		}
		if ( ! self::hostAllowed( $store, $target ) ) {
			return $no(
				sprintf(
					/* translators: 1: store name, 2: domain list */
					__( 'Doesn’t go to %1$s (allowed: %2$s). Add the domain in Recommendation Shelf → Link Sources if it’s right.', 'bignall-recommendation-shelf' ),
					(string) $store['name'],
					implode( ', ', Stores::domains( $store ) )
				)
			);
		}
		return array( 'ok' => true, 'href' => $href, 'reason' => '' );
	}

	/**
	 * The store buttons that should show for an item: enabled stores, in order, with valid links.
	 *
	 * @return list<array{store: array<string, string|int>, href: string}>
	 */
	public static function buttons( int $item_id ): array {
		// In the item's own order, as listed in its Links tab.
		$stores = array_column( Stores::enabled(), null, 'id' );
		$out    = array();
		foreach ( self::links( $item_id ) as $id => $entry ) {
			$store = $stores[ (string) $id ] ?? null;
			if ( null === $store ) {
				continue;
			}
			$result = self::check( $store, $entry, $item_id );
			if ( $result['ok'] ) {
				$out[] = array( 'store' => $store, 'href' => $result['href'] );
			}
		}

		/**
		 * Filter the store buttons shown for an item.
		 *
		 * @param list<array{store: array, href: string}> $out     Buttons.
		 * @param int                                     $item_id Item ID.
		 */
		$out = apply_filters_deprecated( 'wtb_buttons', array( $out, $item_id ), '0.14.0', 'bignall_rs_buttons' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Old name, kept working for existing code.
		$out = apply_filters_deprecated( 'where_to_buy_buttons', array( $out, $item_id ), '0.15.0', 'bignall_rs_buttons' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Name before Recommendation Shelf, kept working for existing code.
		return apply_filters( 'bignall_rs_buttons', $out, $item_id );
	}

	/** Absolute http(s) URL with a real-looking host and nothing that could break out of an attribute. */
	public static function isUrl( string $url ): bool {
		if ( '' === $url || preg_match( '/[\s<>"]/', $url ) ) {
			return false;
		}
		$parts = wp_parse_url( $url );
		return is_array( $parts )
			&& isset( $parts['scheme'], $parts['host'] )
			&& in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true )
			&& (bool) preg_match( '/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+$/i', $parts['host'] );
	}

	/** True when the URL's host is one of the store's domains or a subdomain of one. No domains = any host. */
	public static function hostAllowed( array $store, string $url ): bool {
		$domains = Stores::domains( $store );
		if ( ! $domains ) {
			return true;
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		foreach ( $domains as $domain ) {
			if ( $host === $domain || str_ends_with( $host, '.' . $domain ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Tidy a pasted link before it's saved. Amazon product links (when "Shorten Amazon links" is
	 * on) become https://www.amazon.com/dp/ASIN/?tag=TAG, keeping the link's own tag or else the
	 * store's. amzn.to and a.co links are followed to find the product.
	 *
	 * @param array<string, string|int> $store Store the link is for.
	 */
	public static function normalizeUrl( array $store, string $url ): string {
		$normalized = $url;
		if ( '' !== $url && Settings::get( 'shorten_amazon' ) && AmazonLinks::isAmazon( $url ) ) {
			/**
			 * Whether to follow amzn.to and a.co short links (one web request each) to shorten them.
			 *
			 * @param bool $resolve Default true.
			 */
			$resolve    = apply_filters_deprecated( 'wtb_resolve_amazon_short_links', array( true ), '0.14.0', 'bignall_rs_resolve_amazon_short_links' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Old name, kept working for existing code.
			$resolve = apply_filters_deprecated( 'where_to_buy_resolve_amazon_short_links', array( $resolve ), '0.15.0', 'bignall_rs_resolve_amazon_short_links' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Name before Recommendation Shelf, kept working for existing code.
			$resolve    = apply_filters( 'bignall_rs_resolve_amazon_short_links', $resolve ) ? array( self::class, 'resolveRedirect' ) : null;
			$normalized = AmazonLinks::shorten( $url, (string) $store['tag_value'], (string) $store['tag_param'], $resolve );
		}

		/**
		 * Filter a store link as it's saved. Return `$url` to keep links exactly as pasted.
		 *
		 * @param string $normalized Link after shortening.
		 * @param string $url        Link as pasted.
		 * @param array  $store      Store the link is for.
		 */
		$normalized = apply_filters_deprecated( 'wtb_normalize_store_url', array( $normalized, $url, $store ), '0.14.0', 'bignall_rs_normalize_store_url' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Old name, kept working for existing code.
		$normalized = apply_filters_deprecated( 'where_to_buy_normalize_store_url', array( $normalized, $url, $store ), '0.15.0', 'bignall_rs_normalize_store_url' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Name before Recommendation Shelf, kept working for existing code.
		return (string) apply_filters( 'bignall_rs_normalize_store_url', $normalized, $url, $store );
	}

	/** Follow a short link's redirects (up to 5) to the Amazon page it points at. '' on failure. */
	public static function resolveRedirect( string $url ): string {
		for ( $hop = 0; $hop < 5 && AmazonLinks::isShortLink( $url ); $hop++ ) {
			$response = wp_safe_remote_head( $url, array( 'redirection' => 0, 'timeout' => 5 ) );
			$location = is_wp_error( $response ) ? '' : (string) wp_remote_retrieve_header( $response, 'location' );
			if ( '' === $location ) {
				return '';
			}
			$url = str_starts_with( $location, '/' ) ? 'https://' . wp_parse_url( $url, PHP_URL_HOST ) . $location : $location;
		}
		return AmazonLinks::isShortLink( $url ) ? '' : $url;
	}

	/** Add an affiliate source's tag (e.g. Amazon's tag=you-20) unless the link already has one. */
	public static function withTag( array $store, string $url ): string {
		if ( empty( $store['affiliate'] ) ) {
			return $url;
		}
		$param = (string) $store['tag_param'];
		$value = (string) $store['tag_value'];
		if ( '' === $param || '' === $value ) {
			return $url;
		}
		$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
		parse_str( $query, $args );
		if ( isset( $args[ $param ] ) && '' !== $args[ $param ] ) {
			return $url;
		}
		return add_query_arg( $param, rawurlencode( $value ), $url );
	}

	/** Read-only `wtb_buttons` field on items in the REST API, for templates and headless use. */
	public static function restFields(): void {
		register_rest_field(
			self::POST_TYPE,
			'bignall_rs_buttons',
			array(
				'get_callback' => static function ( array $post ): array {
					$id = (int) $post['id'];
					if ( post_password_required( $id ) && ! current_user_can( 'edit_post', $id ) ) {
						return array();
					}
					return array_map(
						static fn ( array $b ): array => array(
							'store' => (string) $b['store']['id'],
							'name'  => (string) $b['store']['name'],
							'url'   => $b['href'],
							'image' => Render::storeImageUrl( $b['store'] ),
						),
						self::buttons( $id )
					);
				},
				'schema'       => array(
					'description' => __( 'Store buttons that show for this item.', 'bignall-recommendation-shelf' ),
					'type'        => 'array',
					'context'     => array( 'view', 'edit' ),
					'readonly'    => true,
				),
			)
		);
	}
}
