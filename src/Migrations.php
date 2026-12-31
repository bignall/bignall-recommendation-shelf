<?php
/**
 * Versioned upgrades, run by WP Foundation when the plugin version goes up.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

final class Migrations {

	/**
	 * 0.26.0: what a shared post says is now part of the share. 0.25.0 looked it up on the network and
	 * kept it apart; move those words over. Nothing is looked up any more.
	 */
	public static function keepSharedWords(): void {
		$old   = '_bignall_rs_shared_posts';
		$items = get_posts( array( 'post_type' => Items::POST_TYPE, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => $old ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- once, on update.
		foreach ( $items as $id ) {
			$found = get_post_meta( $id, $old, true );
			$rows  = Shares::get( $id );
			foreach ( $rows as $i => $row ) {
				$post = is_array( $found ) ? ( $found[ $row['url'] ] ?? null ) : null;
				if ( ! is_array( $post ) || '' !== $row['text'] ) {
					continue;
				}
				$rows[ $i ]['text']   = (string) ( $post['text'] ?? '' );
				$rows[ $i ]['author'] = (string) ( $post['author'] ?? '' );
				if ( 'gone' === ( $post['status'] ?? '' ) ) {
					$rows[ $i ]['show'] = false; // Deleted on the network, so it wasn't showing.
				}
			}
			Shares::save( $id, $rows );
			delete_post_meta( $id, $old );
		}
		wp_unschedule_hook( 'bignall_rs_shared_posts' );
	}

	/**
	 * 0.21.1: until then, each save on the edit screen escaped the short description once more, so
	 * "don't" became "don&#039;t", then "don&amp;#039;t". Put the characters back.
	 * Run again in 0.22.0, which also knows &#39;, as WordPress writes it when a scheduled job saves.
	 */
	public static function repairDescriptions(): void {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_excerpt FROM {$wpdb->posts} WHERE post_type = %s AND post_excerpt LIKE %s", Items::POST_TYPE, '%' . $wpdb->esc_like( '&' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $rows as $row ) {
			$fixed = self::unescape( (string) $row->post_excerpt );
			if ( $fixed === $row->post_excerpt ) {
				continue;
			}
			// Anything that's a tag again goes through the same check as a saved description.
			$fixed = str_contains( $fixed, '<' ) ? wp_kses_post( $fixed ) : $fixed;
			$wpdb->update( $wpdb->posts, array( 'post_excerpt' => $fixed ), array( 'ID' => (int) $row->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( (int) $row->ID );
		}
	}

	/**
	 * Undo repeated escaping. Only text with something nobody types, such as &#039; or &amp;amp;, is
	 * changed: a single &amp; or &lt; may be meant.
	 */
	public static function unescape( string $text ): string {
		if ( ! preg_match( '/&(amp;)*(#0*39|quot);|&(amp;)+(amp|lt|gt);/', $text ) ) {
			return $text;
		}
		for ( $i = 0; $i < 50; $i++ ) {
			$next = htmlspecialchars_decode( $text, ENT_QUOTES );
			if ( $next === $text ) {
				break;
			}
			$text = $next;
		}
		return $text;
	}

	/**
	 * 0.3.0: settings split into General and Store pages. The default button image moves from
	 * the general settings option to its own option, saved with the stores.
	 */
	public static function moveDefaultImage(): void {
		$settings = get_option( Settings::OPTION );
		if ( ! is_array( $settings ) || ! array_key_exists( 'default_image_id', $settings ) ) {
			return;
		}
		update_option( Stores::DEFAULT_IMAGE_OPTION, absint( $settings['default_image_id'] ) );
		unset( $settings['default_image_id'] );
		update_option( Settings::OPTION, $settings );
	}

	/**
	 * 0.2.0: "Picks" became "Recommendation Shelf" items. Move posts and categories to the new
	 * post type and taxonomy, and update Pick blocks saved in post content.
	 */
	public static function renamePicksToItems(): void {
		global $wpdb;

		$wpdb->update( $wpdb->posts, array( 'post_type' => Items::POST_TYPE ), array( 'post_type' => 'wtb_pick' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( $wpdb->term_taxonomy, array( 'taxonomy' => Items::TAXONOMY ), array( 'taxonomy' => 'wtb_pick_category' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		// <!-- wp:where-to-buy/pick {"pickId":12} /--> becomes <!-- wp:bignall-recommendation-shelf/item {"itemId":12} /-->.
		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE '%wp:where-to-buy/pick%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $ids as $id ) {
			$post = get_post( (int) $id );
			if ( ! $post ) {
				continue;
			}
			$content = preg_replace_callback(
				'#<!-- wp:where-to-buy/pick(\s+\{[^}]*\})?\s*/-->#',
				static fn ( array $m ): string => '<!-- wp:bignall-recommendation-shelf/item' . str_replace( '"pickId"', '"itemId"', $m[1] ?? '' ) . ' /-->',
				$post->post_content
			);
			if ( is_string( $content ) && $content !== $post->post_content ) {
				$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $post->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				clean_post_cache( $post->ID );
			}
		}
	}
}
