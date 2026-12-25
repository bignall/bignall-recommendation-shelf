<?php
/**
 * A public page for each link source: its description, review, link and the items it has.
 *
 * Each page is the archive of a term in a taxonomy that mirrors the sources (term slug = source id),
 * so themes, paging, sitemaps, SEO plugins and menus treat it like any other archive. The terms are
 * kept in step with Link Sources and the items' links here; nobody edits them directly.
 *
 * A source has a page while it's switched on and has a description or a review.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

final class StorePages {

	public const TAXONOMY = 'bignall_rs_store';

	public static function init(): void {
		// Before the item post type, for the same reason as the categories (see Items::register()).
		add_action( 'init', array( self::class, 'register' ), 9 );
		add_action( 'add_option_' . Stores::OPTION, array( self::class, 'sync' ), 10, 0 );
		add_action( 'update_option_' . Stores::OPTION, array( self::class, 'sync' ), 10, 0 );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( self::class, 'onItemMeta' ), 10, 3 );
		}
		add_filter( 'taxonomy_template_hierarchy', array( self::class, 'templates' ) );
		add_filter( 'get_the_archive_description', array( self::class, 'archiveDescription' ) );
	}

	public static function register(): void {
		register_taxonomy(
			self::TAXONOMY,
			Items::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Stores', 'bignall-recommendation-shelf' ),
					'singular_name' => __( 'Store', 'bignall-recommendation-shelf' ),
				),
				'public'            => true,
				'hierarchical'      => false,
				'show_ui'           => false, // Managed on the Link Sources page.
				'show_in_nav_menus' => true,
				'show_in_rest'      => true,
				'capabilities'      => array(
					'manage_terms' => 'do_not_allow',
					'edit_terms'   => 'do_not_allow',
					'delete_terms' => 'do_not_allow',
					'assign_terms' => 'do_not_allow',
				),
				'rewrite'           => array( 'slug' => Items::slug() . '/store', 'with_front' => false ),
			)
		);
	}

	/** @param array<string, string|int> $store */
	public static function hasPage( array $store ): bool {
		return ! empty( $store['enabled'] ) && ( '' !== (string) $store['description'] || '' !== (string) $store['review'] );
	}

	/** Address of a source's page, or '' when it has none. */
	public static function url( string $store_id ): string {
		$url = '' !== $store_id ? get_term_link( $store_id, self::TAXONOMY ) : '';
		return is_string( $url ) ? $url : '';
	}

	/** The source whose page is being shown. @return array<string, string|int>|null */
	public static function current(): ?array {
		$term = is_tax( self::TAXONOMY ) ? get_queried_object() : null;
		return $term instanceof \WP_Term ? Stores::find( $term->slug ) : null;
	}

	/** Bring the terms in line with the link sources. */
	public static function sync(): void {
		if ( ! taxonomy_exists( self::TAXONOMY ) ) {
			return;
		}
		$stores = array_column( array_filter( Stores::all(), array( self::class, 'hasPage' ) ), null, 'id' );
		$terms  = self::terms();
		foreach ( $terms as $slug => $term ) {
			if ( ! isset( $stores[ $slug ] ) ) {
				wp_delete_term( $term->term_id, self::TAXONOMY );
			}
		}

		$added = false;
		foreach ( $stores as $id => $store ) {
			$id   = (string) $id;
			$term = $terms[ $id ] ?? null;
			$name = (string) $store['name'];
			// Plain text, for SEO plugins and themes. The page itself shows the full HTML.
			$text = wp_strip_all_tags( (string) $store['description'], true );
			if ( null === $term ) {
				$result = wp_insert_term( wp_slash( $name ), self::TAXONOMY, array( 'slug' => $id, 'description' => wp_slash( $text ) ) );
				$added  = $added || ! is_wp_error( $result );
			} elseif ( wp_specialchars_decode( $term->name, ENT_QUOTES ) !== $name || wp_specialchars_decode( $term->description, ENT_QUOTES ) !== $text ) {
				wp_update_term( $term->term_id, self::TAXONOMY, array( 'name' => wp_slash( $name ), 'description' => wp_slash( $text ) ) );
			}
		}

		// A new page needs the items that already link to its store.
		if ( $added ) {
			$items = get_posts(
				array(
					'post_type'      => Items::POST_TYPE,
					'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ),
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			foreach ( $items as $item_id ) {
				self::assign( (int) $item_id );
			}
		}
	}

	/** @return array<string, \WP_Term> Terms keyed by source id. */
	private static function terms(): array {
		$terms = get_terms( array( 'taxonomy' => self::TAXONOMY, 'hide_empty' => false ) );
		return is_array( $terms ) ? array_column( $terms, null, 'slug' ) : array();
	}

	/** List an item on the page of each store it links to, unless that link is hidden. */
	private static function assign( int $item_id ): void {
		$terms = array_intersect_key( self::terms(), Items::shownLinks( $item_id ) );
		wp_set_object_terms( $item_id, array_map( 'intval', array_values( wp_list_pluck( $terms, 'term_id' ) ) ), self::TAXONOMY );
	}

	/**
	 * @param mixed $meta_id Unused.
	 * @param mixed $post_id Post the meta belongs to.
	 * @param mixed $key     Meta key.
	 */
	public static function onItemMeta( $meta_id, $post_id, $key ): void {
		if ( Items::META === $key && Items::POST_TYPE === get_post_type( (int) $post_id ) && taxonomy_exists( self::TAXONOMY ) ) {
			self::assign( (int) $post_id );
		}
	}

	/**
	 * Without a store template, use the item list's, as the categories do.
	 *
	 * @param list<string> $templates Template candidates, most specific first.
	 * @return list<string>
	 */
	public static function templates( array $templates ): array {
		return is_tax( self::TAXONOMY ) ? Items::withListTemplate( $templates ) : $templates;
	}

	/**
	 * Classic themes print the archive description above the list: give them the whole store section.
	 *
	 * @param mixed $description Description.
	 */
	public static function archiveDescription( $description ): string {
		$store = wp_is_block_theme() ? null : self::current();
		return null !== $store ? self::render( $store ) : (string) $description;
	}

	/**
	 * A store's featured image, logo, description, link and review, or one half of it for templates that place them
	 * apart. '' when there's nothing to show.
	 *
	 * @param array<string, string|int> $store
	 * @param string                    $show  'all', 'about' (featured image, logo, description and link) or 'review'.
	 */
	public static function render( array $store, string $show = 'all' ): string {
		if ( ! self::hasPage( $store ) ) {
			return '';
		}
		$about = 'review' !== $show;
		Render::useStyle();
		$name   = (string) $store['name'];
		$photo  = $about && (int) $store['featured_id'] > 0 ? wp_get_attachment_image( (int) $store['featured_id'], 'large', false, array( 'class' => 'wtb-about__featured', 'loading' => 'eager' ) ) : '';
		$logo   = $about && (int) $store['image_id'] > 0 ? wp_get_attachment_image( (int) $store['image_id'], 'medium', false, array( 'class' => 'wtb-about__logo', 'alt' => '' ) ) : '';
		$text   = static fn ( string $html ): string => wpautop( wp_kses_post( $html ) );
		$review = 'about' !== $show ? (string) $store['review'] : '';

		$html = $photo . $logo;
		if ( $about && '' !== (string) $store['description'] ) {
			$html .= '<div class="wtb-about__description">' . $text( (string) $store['description'] ) . '</div>';
		}
		if ( $about && '' !== (string) $store['store_url'] ) {
			$new_tab = (bool) Settings::get( 'new_tab' );
			$html   .= sprintf(
				'<p class="wtb-about__visit"><a class="wtb-about__link" href="%1$s" rel="%2$s"%3$s>%4$s%5$s</a></p>',
				esc_url( Items::withTag( $store, (string) $store['store_url'] ) ),
				! empty( $store['affiliate'] ) ? 'sponsored nofollow noopener' : 'noopener',
				$new_tab ? ' target="_blank"' : '',
				/* translators: %s: store name */
				esc_html( sprintf( __( 'Visit %s', 'bignall-recommendation-shelf' ), $name ) ),
				$new_tab ? '<span class="wtb-sr"> ' . esc_html__( '(opens in a new tab)', 'bignall-recommendation-shelf' ) . '</span>' : ''
			);
		}
		if ( '' !== $review ) {
			$html .= '<div class="wtb-about__review"><h2 class="wtb-about__heading">' . esc_html__( 'Review', 'bignall-recommendation-shelf' ) . '</h2><div class="wtb-about__text">' . $text( $review ) . '</div></div>';
		}
		if ( '' === $html ) {
			return '';
		}
		$html = '<div class="wtb-about wtb-about--' . esc_attr( (string) $store['id'] ) . '">' . $html . '</div>';

		/**
		 * Filter a store's section on its page.
		 *
		 * @param string $html  Markup.
		 * @param array  $store Link source.
		 * @param string $show  Which part: 'all', 'about' or 'review'.
		 */
		return (string) apply_filters( 'bignall_rs_store_html', $html, $store, $show );
	}
}
