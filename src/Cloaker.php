<?php
/**
 * Optional link-up with Bignall Offer Links: an item's store can use one of its cloaked
 * /go/ links instead of a pasted URL. Clicks are then counted by the cloaker, with the item's
 * slug as the sub-ID, and links the cloaker marks as dead are hidden.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

final class Cloaker {

	/**
	 * Its Links class, by the constant it sets while it's running: under its own name, and from
	 * before 0.7.0, when it was called Offer Link Cloaker.
	 */
	private const LINKS_CLASSES = array(
		'BIGNALL_OL_FILE' => 'BignallOL\\Links',
		'ALC_FILE'        => 'AffLinkCloaker\\Links',
	);

	/** The active plugin's Links class, or "". */
	public static function linksClass(): string {
		foreach ( self::LINKS_CLASSES as $constant => $class ) {
			if ( defined( $constant ) && class_exists( $class ) ) {
				return $class;
			}
		}
		return '';
	}

	public static function active(): bool {
		return '' !== self::linksClass();
	}

	/**
	 * @return array{href: string, target: string, reason: string}
	 */
	public static function resolve( int $link_id, int $item_id = 0 ): array {
		$fail = static fn ( string $reason ): array => array( 'href' => '', 'target' => '', 'reason' => $reason );
		$cls  = self::linksClass();

		$post = '' !== $cls ? get_post( $link_id ) : null;
		if ( ! $post || $cls::POST_TYPE !== $post->post_type ) {
			return $fail( __( 'The cloaked link it uses was deleted.', 'bignall-recommendation-shelf' ) );
		}
		if ( 'publish' !== $post->post_status ) {
			return $fail( __( 'The cloaked link it uses isn’t published.', 'bignall-recommendation-shelf' ) );
		}
		if ( $cls::isDead( $link_id ) ) {
			return $fail( __( 'The cloaker says this offer no longer pays (paused, banned or ended).', 'bignall-recommendation-shelf' ) );
		}

		$subid = $item_id > 0 ? (string) get_post_field( 'post_name', $item_id ) : '';
		return array(
			'href'   => (string) $cls::cloakedUrl( $link_id, $subid ),
			'target' => (string) $cls::meta( $link_id, 'target_url' ),
			'reason' => '',
		);
	}

	/** Where a cloaked link goes, whether or not it's published or still pays; '' if it's gone. */
	public static function target( int $link_id ): string {
		$cls = self::linksClass();
		return '' !== $cls && $cls::POST_TYPE === get_post_type( $link_id ) ? (string) $cls::meta( $link_id, 'target_url' ) : '';
	}

	/** @return array<int, string> Every published cloaked link, id => title, for the item editor. */
	public static function choices(): array {
		if ( ! self::active() ) {
			return array();
		}
		$cls   = self::linksClass();
		$posts = get_posts(
			array(
				'post_type'              => $cls::POST_TYPE,
				'post_status'            => 'publish',
				'numberposts'            => -1,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'suppress_filters'       => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$out = array();
		foreach ( $posts as $p ) {
			$out[ $p->ID ] = '' !== $p->post_title ? $p->post_title : '/' . $p->post_name . '/';
		}
		return $out;
	}
}
