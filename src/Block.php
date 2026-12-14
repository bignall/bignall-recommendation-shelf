<?php
/**
 * Blocks, both rendered on the server:
 *   bignall-recommendation-shelf/item     a chosen item as a card or buy box
 *   bignall-recommendation-shelf/buttons  the buy box for the current item (templates and Query Loops)
 *
 * @package Recommendation Shelf
 */

declare(strict_types=1);

namespace BignallRS;

final class Block {

	public const NAME    = 'bignall-recommendation-shelf/item';
	public const BUTTONS = 'bignall-recommendation-shelf/buttons';

	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
	}

	public static function register(): void {
		Render::registerStyle();
		register_block_type(
			App::path( 'blocks/item' ),
			array( 'render_callback' => array( self::class, 'render' ) )
		);
		register_block_type(
			App::path( 'blocks/buttons' ),
			array( 'render_callback' => array( self::class, 'renderButtons' ) )
		);

		// The names from before Recommendation Shelf, for blocks saved somewhere the update couldn't reach
		// (such as a theme's own template files). They render as before; they can't be inserted.
		register_block_type(
			'where-to-buy/item',
			array(
				'render_callback' => array( self::class, 'render' ),
				'attributes'      => array(
					'itemId' => array( 'type' => 'number' ),
					'show'   => array( 'type' => 'string', 'default' => 'card' ),
				),
				'supports'        => array( 'inserter' => false ),
			)
		);
		register_block_type(
			'where-to-buy/buttons',
			array(
				'render_callback' => array( self::class, 'renderButtons' ),
				'uses_context'    => array( 'postId', 'postType' ),
				'attributes'      => array(
					'showHeading' => array( 'type' => 'boolean', 'default' => true ),
					'showNotes'   => array( 'type' => 'boolean', 'default' => true ),
				),
				'supports'        => array( 'inserter' => false ),
			)
		);
	}

	/**
	 * @param array<string, mixed> $attrs
	 * @param string               $content Unused.
	 * @param \WP_Block|null       $block   Gives the item from a Query Loop or template.
	 */
	public static function renderButtons( array $attrs, $content = '', $block = null ): string {
		$id = $block instanceof \WP_Block ? absint( $block->context['postId'] ?? 0 ) : 0;
		if ( ! $id ) {
			$id = (int) get_the_ID();
		}
		if ( ! $id || Items::POST_TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		$args = array();
		if ( empty( $attrs['showHeading'] ) && isset( $attrs['showHeading'] ) ) {
			$args['heading'] = '';
		}
		if ( empty( $attrs['showNotes'] ) && isset( $attrs['showNotes'] ) ) {
			$args['notes'] = false;
		}
		$html = Render::box( $id, $args );
		return '' === $html ? '' : '<div ' . get_block_wrapper_attributes( array( 'class' => 'wtb-block' ) ) . '>' . $html . '</div>';
	}

	/** @param array<string, mixed> $attrs */
	public static function render( array $attrs ): string {
		$id = absint( $attrs['itemId'] ?? 0 );
		if ( ! $id || Items::POST_TYPE !== get_post_type( $id ) ) {
			return '';
		}
		$html = 'buttons' === ( $attrs['show'] ?? 'card' )
			? ( 'publish' === get_post_status( $id ) ? Render::box( $id ) : '' )
			: Render::card( $id );
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'wtb-block' ) ) . '>' . $html . '</div>';
	}
}
