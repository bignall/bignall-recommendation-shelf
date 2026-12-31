<?php
/**
 * Where an item has been shared, and when: social posts, groups, newsletters and anywhere else.
 * It's the owner's own record. Shares with a link can also show as cards on the item's page (see SharedPosts).
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

final class Shares {

	public const META = '_bignall_rs_shares';

	/**
	 * An item's shares, newest first.
	 *
	 * @return list<array{date: string, place: string, url: string, note: string, text: string, author: string, show: bool}> date is Y-m-d, or '' if it isn't known. text: what the post says. author: who posted it, as the network shows it. show: whether it may show on the item's page.
	 */
	public static function get( int $item_id ): array {
		$saved = get_post_meta( $item_id, self::META, true );
		return self::clean( is_array( $saved ) ? $saved : array() );
	}

	/** @param array<mixed> $rows Rows with date, place, url, note, text, author and show, unslashed. Empty rows are left out. */
	public static function save( int $item_id, array $rows ): void {
		$rows = self::clean( $rows );
		if ( $rows ) {
			update_post_meta( $item_id, self::META, wp_slash( $rows ) );
		} else {
			delete_post_meta( $item_id, self::META );
		}
	}

	/**
	 * Add one share, for other plugins that post items. The same post (by its address) isn't added twice.
	 *
	 * @param array{date?: string, place?: string, url?: string, note?: string, text?: string, author?: string, show?: bool} $share Without a date, it's today. text is what the post says, for its card. Shown on the item's page unless show is false.
	 */
	public static function add( int $item_id, array $share ): void {
		$new = self::clean( array( $share + array( 'date' => wp_date( 'Y-m-d' ) ) ) );
		if ( ! $new ) {
			return;
		}
		$rows = self::get( $item_id );
		if ( '' !== $new[0]['url'] && in_array( $new[0]['url'], array_column( $rows, 'url' ), true ) ) {
			return;
		}
		self::save( $item_id, array_merge( $new, $rows ) );
		if ( $new[0]['show'] && '' !== $new[0]['url'] ) {
			SharedPosts::flush( $item_id );
		}
	}

	/**
	 * Tidy rows: valid dates and addresses, plain text, no empty rows, newest first.
	 *
	 * @param array<mixed> $rows Rows.
	 * @return list<array{date: string, place: string, url: string, note: string, text: string, author: string, show: bool}>
	 */
	public static function clean( array $rows ): array {
		$clean = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$text = static fn ( string $key ): string => is_scalar( $row[ $key ] ?? null ) ? trim( (string) $row[ $key ] ) : '';
			$url  = $text( 'url' );
			if ( '' !== $url && ! preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) ) {
				$url = 'https://' . ltrim( $url, '/' );
			}
			$share = array(
				'date'   => self::isDate( $text( 'date' ) ) ? $text( 'date' ) : '',
				'place'  => sanitize_text_field( $text( 'place' ) ),
				'url'    => '' !== $url ? sanitize_url( $url, array( 'http', 'https' ) ) : '',
				'note'   => sanitize_text_field( $text( 'note' ) ),
				'text'   => mb_substr( trim( sanitize_textarea_field( str_replace( "\r\n", "\n", $text( 'text' ) ) ) ), 0, 5000 ),
				'author' => sanitize_text_field( $text( 'author' ) ),
				'show'   => ! array_key_exists( 'show', $row ) || ! empty( $row['show'] ),
			);
			if ( '' !== $share['place'] . $share['url'] . $share['note'] . $share['text'] ) {
				$clean[] = $share;
			}
		}
		usort( $clean, static fn ( array $a, array $b ): int => strcmp( $b['date'], $a['date'] ) );
		return $clean;
	}

	private static function isDate( string $date ): bool {
		return 1 === preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	/**
	 * Suggestions for where something was shared: places already used on any item, then common ones.
	 *
	 * @return list<string>
	 */
	public static function places(): array {
		$items = get_posts(
			array(
				'post_type'      => Items::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- edit screen only.
				'no_found_rows'  => true,
			)
		);
		$used = array();
		foreach ( $items as $item ) {
			$used = array_merge( $used, array_column( self::get( $item->ID ), 'place' ) );
		}
		$used = array_unique( array_filter( $used ) );
		sort( $used, SORT_NATURAL | SORT_FLAG_CASE );
		$common = array( 'Facebook', 'Instagram', 'Threads', 'Bluesky', 'Mastodon', 'X', 'LinkedIn', 'Pinterest', 'TikTok', 'YouTube', 'Reddit', __( 'Facebook group', 'bignall-recommendation-shelf' ), __( 'Email newsletter', 'bignall-recommendation-shelf' ), __( 'Blog post', 'bignall-recommendation-shelf' ) );
		return array_values( array_unique( array_merge( $used, $common ) ) );
	}

	/** A share's date the way the site shows dates. */
	public static function dateLabel( string $date ): string {
		return '' !== $date ? (string) mysql2date( (string) get_option( 'date_format' ), $date . ' 00:00:00' ) : '';
	}
}
