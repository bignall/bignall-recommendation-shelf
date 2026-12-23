<?php
/**
 * Shortcodes:
 *   [bignall_rs id="12"] or [bignall_rs slug="my-harness"]       the item as a card (photo, title, description, buttons)
 *   [bignall_rs id="12" show="buttons"]                    just the buy box
 *   [bignall_rs_buttons]                                   the buy box for the current item (for templates)
 *   [bignall_rs_buttons notes="0" heading=""]               just the buttons (for list templates)
 *   [bignall_rs_list category="service-dog-gear" count="6"]    a grid of item cards
 *   [bignall_rs_intro]                                     the list page introduction from settings
 *   [bignall_rs_disclosure]                                the list page disclosure from settings
 *   [bignall_rs_back label="← All items"]                 a link back to the list page
 *   [bignall_rs_categories all="Everything"]               links to the list page and each category
 *   [bignall_rs_store]                                     the current store page's description, link and review
 *   [bignall_rs_store id="amazon"]                         the same for a chosen link source, anywhere
 *   [bignall_rs_store show="about"]                        just the images, description and link; show="review" for the review
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

final class Shortcodes {

	public static function init(): void {
		$codes = array(
			''            => array( self::class, 'item' ),
			'_buttons'    => array( self::class, 'buttons' ),
			'_list'       => array( self::class, 'grid' ),
			'_intro'      => array( Render::class, 'intro' ),
			'_disclosure' => array( Render::class, 'disclosure' ),
			'_back'       => array( self::class, 'back' ),
			'_categories' => array( self::class, 'categories' ),
			'_store'      => array( self::class, 'store' ),
		);
		foreach ( $codes as $suffix => $callback ) {
			add_shortcode( 'bignall_rs' . $suffix, $callback );
		}
	}

	/** Whether content places the buy box itself. */
	public static function placesButtons( string $content ): bool {
		return has_shortcode( $content, 'bignall_rs_buttons' );
	}

	/** Find an item by id or slug. */
	public static function findId( array $atts ): int {
		$id = absint( $atts['id'] ?? 0 );
		if ( $id > 0 ) {
			return Items::POST_TYPE === get_post_type( $id ) ? $id : 0;
		}
		$slug = sanitize_title( (string) ( $atts['slug'] ?? '' ) );
		if ( '' === $slug ) {
			return 0;
		}
		$post = get_page_by_path( $slug, OBJECT, Items::POST_TYPE );
		return $post ? (int) $post->ID : 0;
	}

	/** @param array<string, string>|string $atts */
	public static function item( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'            => '',
				'slug'          => '',
				'show'          => 'card',
				'heading_level' => '3',
			),
			(array) $atts,
			'bignall_rs'
		);
		$id = self::findId( $atts );
		if ( ! $id ) {
			return '';
		}
		if ( 'buttons' === $atts['show'] ) {
			return 'publish' === get_post_status( $id ) ? Render::box( $id ) : '';
		}
		return Render::card( $id, array( 'heading_level' => (int) $atts['heading_level'] ) );
	}

	/** @param array<string, string>|string $atts */
	public static function buttons( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'      => '',
				'slug'    => '',
				'heading' => null,
				'notes'   => '1',
			),
			(array) $atts,
			'bignall_rs_buttons'
		);
		$id = self::findId( $atts );
		if ( ! $id ) {
			$post = get_post();
			$id   = $post && Items::POST_TYPE === $post->post_type ? (int) $post->ID : 0;
		}
		if ( ! $id ) {
			return '';
		}
		$args = null !== $atts['heading'] ? array( 'heading' => (string) $atts['heading'] ) : array();
		if ( '0' === (string) $atts['notes'] ) {
			$args['notes'] = false;
		}
		return Render::box( $id, $args );
	}

	/** @param array<string, string>|string $atts */
	public static function back( $atts ): string {
		$atts = shortcode_atts( array( 'label' => '' ), (array) $atts, 'bignall_rs_back' );
		return Render::backLink( (string) $atts['label'] );
	}

	/** @param array<string, string>|string $atts */
	public static function categories( $atts ): string {
		$atts = shortcode_atts( array( 'all' => '' ), (array) $atts, 'bignall_rs_categories' );
		return Render::categories( (string) $atts['all'] );
	}

	/** @param array<string, string>|string $atts */
	public static function store( $atts ): string {
		$atts  = shortcode_atts( array( 'id' => '', 'show' => 'all' ), (array) $atts, 'bignall_rs_store' );
		$store = '' !== $atts['id'] ? Stores::find( sanitize_key( (string) $atts['id'] ) ) : StorePages::current();
		return null !== $store ? StorePages::render( $store, (string) $atts['show'] ) : '';
	}

	/** @param array<string, string>|string $atts */
	public static function grid( $atts ): string {
		$atts = shortcode_atts(
			array(
				'category'      => '',
				'count'         => '12',
				'orderby'       => 'date',
				'order'         => 'DESC',
				'buttons'       => '1',
				'heading_level' => '3',
			),
			(array) $atts,
			'bignall_rs_list'
		);

		$query = array(
			'post_type'      => Items::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, min( 100, (int) $atts['count'] ) ),
			'orderby'        => in_array( $atts['orderby'], array( 'date', 'title', 'menu_order', 'rand', 'modified' ), true ) ? $atts['orderby'] : 'date',
			'order'          => 'ASC' === strtoupper( (string) $atts['order'] ) ? 'ASC' : 'DESC',
			'no_found_rows'  => true,
		);
		$cats = array_filter( array_map( 'sanitize_title', explode( ',', (string) $atts['category'] ) ) );
		if ( $cats ) {
			$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => Items::TAXONOMY,
					'field'    => 'slug',
					'terms'    => $cats,
				),
			);
		}

		$ids = get_posts( array_merge( $query, array( 'fields' => 'ids' ) ) );
		if ( ! $ids ) {
			return '';
		}
		$cards = '';
		foreach ( $ids as $id ) {
			$cards .= Render::card(
				(int) $id,
				array(
					'buttons'       => '0' !== (string) $atts['buttons'],
					'heading_level' => (int) $atts['heading_level'],
				)
			);
		}
		return '<div class="wtb-items">' . $cards . '</div>';
	}
}
