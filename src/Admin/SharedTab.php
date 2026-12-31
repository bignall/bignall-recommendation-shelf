<?php
/**
 * The "Shared" tab on the item editor: where the item has been shared, and when.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS\Admin;

use BignallRS\App;
use BignallRS\Items;
use BignallRS\SharedPosts;
use BignallRS\Shares;

final class SharedTab {

	private const NONCE = 'bignall_rs_shares_nonce';
	private const FIELD = 'bignall_rs_shares';

	public static function init(): void {
		add_action( 'add_meta_boxes_' . Items::POST_TYPE, array( self::class, 'addBox' ), 30 );
		add_action( 'save_post_' . Items::POST_TYPE, array( self::class, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/** A meta box only in the block editor; the classic editor shows this as a tab (see ItemEditor). */
	public static function addBox(): void {
		if ( use_block_editor_for_post_type( Items::POST_TYPE ) ) {
			add_meta_box( 'bignall-rs-shared', __( 'Shared', 'bignall-recommendation-shelf' ), array( self::class, 'render' ), Items::POST_TYPE, 'normal', 'default' );
		}
	}

	public static function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( $screen && Items::POST_TYPE === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_script( 'bignall-rs-shares', App::url( 'assets/shares.js' ), array(), App::version(), true );
		}
	}

	public static function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE );
		?>
		<div class="wtb-shares">
			<p class="description"><?php esc_html_e( 'Keep track of where you’ve shared this item, and when. Shares with a link can also show on the item’s page, as a card with the post; untick any you don’t want there.', 'bignall-recommendation-shelf' ); ?></p>
			<p><button type="button" class="button wtb-shares__add"><?php esc_html_e( 'Add a share', 'bignall-recommendation-shelf' ); ?></button></p>
			<ul class="wtb-shares__list" data-empty="<?php esc_attr_e( 'Not shared anywhere yet.', 'bignall-recommendation-shelf' ); ?>">
				<?php
				$found = SharedPosts::found( $post->ID );
				foreach ( Shares::get( $post->ID ) as $i => $share ) {
					self::row( (string) $i, $share, self::status( $share, $found[ $share['url'] ] ?? null ) );
				}
				?>
			</ul>
			<template class="wtb-shares__template"><?php self::row( '__i__', array( 'date' => (string) wp_date( 'Y-m-d' ), 'place' => '', 'url' => '', 'note' => '', 'show' => true ) ); ?></template>
			<datalist id="wtb-share-places">
				<?php foreach ( Shares::places() as $place ) : ?>
					<option value="<?php echo esc_attr( $place ); ?>"></option>
				<?php endforeach; ?>
			</datalist>
			<p class="description"><?php esc_html_e( 'Newest first after you save. The link and the note are optional.', 'bignall-recommendation-shelf' ); ?></p>
		</div>
		<?php
	}

	/**
	 * What visitors see for a share.
	 *
	 * @param array{url: string, show: bool, ...} $share
	 * @param array{status: string, text: string, ...}|null $found
	 */
	private static function status( array $share, ?array $found ): string {
		if ( ! $share['show'] || '' === $share['url'] ) {
			return '';
		}
		return match ( $found['status'] ?? '' ) {
			/* translators: %s: the start of the post */
			'ok'    => sprintf( __( 'The card says: “%s”', 'bignall-recommendation-shelf' ), wp_trim_words( $found['text'] ?? '', 16 ) ),
			'gone'  => __( 'This post isn’t there any more, so its card is left out.', 'bignall-recommendation-shelf' ),
			'none'  => __( 'The card has a link but not the post’s words, because this place doesn’t let other sites read them.', 'bignall-recommendation-shelf' ),
			default => __( 'The post couldn’t be read yet, so for now the card only has a link. It’s tried again soon, and when you save.', 'bignall-recommendation-shelf' ),
		};
	}

	/** @param array{date: string, place: string, url: string, note: string, show: bool} $share */
	private static function row( string $i, array $share, string $status = '' ): void {
		$name = self::FIELD . '[' . $i . ']';
		?>
		<li class="wtb-share">
			<label class="wtb-share__date"><?php esc_html_e( 'Date', 'bignall-recommendation-shelf' ); ?>
				<input type="date" name="<?php echo esc_attr( $name ); ?>[date]" value="<?php echo esc_attr( $share['date'] ); ?>" /></label>
			<label class="wtb-share__place"><?php esc_html_e( 'Where', 'bignall-recommendation-shelf' ); ?>
				<input type="text" name="<?php echo esc_attr( $name ); ?>[place]" value="<?php echo esc_attr( $share['place'] ); ?>" list="wtb-share-places" autocomplete="off" /></label>
			<label class="wtb-share__url"><span><?php esc_html_e( 'Link to the post', 'bignall-recommendation-shelf' ); ?></span>
				<?php // Not type="url": the browser would refuse to save an address without https://, from a tab that may not be showing. ?>
				<input type="text" inputmode="url" name="<?php echo esc_attr( $name ); ?>[url]" value="<?php echo esc_attr( $share['url'] ); ?>" placeholder="https://" /></label>
			<label class="wtb-share__note"><?php esc_html_e( 'Note (only you see it)', 'bignall-recommendation-shelf' ); ?>
				<input type="text" name="<?php echo esc_attr( $name ); ?>[note]" value="<?php echo esc_attr( $share['note'] ); ?>" /></label>
			<div class="wtb-share__show">
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[show]" value="0" />
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show]" value="1" <?php checked( $share['show'] ); ?> /> <?php esc_html_e( 'Show on the item’s page', 'bignall-recommendation-shelf' ); ?></label>
				<span class="description wtb-share__needs"><?php esc_html_e( 'Needs a link to show.', 'bignall-recommendation-shelf' ); ?></span>
				<?php if ( '' !== $status ) : ?>
					<span class="description wtb-share__status"><?php echo esc_html( $status ); ?></span>
				<?php endif; ?>
			</div>
			<div class="wtb-share__actions">
				<?php if ( '' !== $share['url'] ) : ?>
					<a href="<?php echo esc_url( $share['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See it', 'bignall-recommendation-shelf' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'bignall-recommendation-shelf' ); ?></span></a>
				<?php endif; ?>
				<button type="button" class="button-link button-link-delete wtb-share__remove"><?php esc_html_e( 'Remove', 'bignall-recommendation-shelf' ); ?></button>
			</div>
		</li>
		<?php
	}

	public static function save( int $post_id ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// No rows at all means the last one was removed.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Shares::clean() cleans each address as a URL and the rest as text; cleaning it all as text would strip %-encoded parts of addresses.
		$rows = isset( $_POST[ self::FIELD ] ) && is_array( $_POST[ self::FIELD ] ) ? wp_unslash( $_POST[ self::FIELD ] ) : array();
		Shares::save( $post_id, $rows );
		if ( ! SharedPosts::refresh( $post_id ) ) {
			SharedPosts::schedule( $post_id, 1 );
		}
	}
}
