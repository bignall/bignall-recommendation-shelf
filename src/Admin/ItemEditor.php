<?php
/**
 * The "Where to buy" box on the item editor, and the store count column in the Items list.
 *
 * @package PickShelf
 */

declare(strict_types=1);

namespace PickShelf\Admin;

use PickShelf\App;
use PickShelf\Cloaker;
use PickShelf\Items;
use PickShelf\Render;
use PickShelf\Stores;
use PickShelf\Vendor\Bignall\WPFoundation\Admin\Tabs;

final class ItemEditor {

	private const NONCE = 'pickshelf_item_links';

	/** The tabs' container id; each tab's id starts with it. */
	public const TABS = 'wtb-item';

	public static function init(): void {
		add_filter( 'use_block_editor_for_post_type', array( self::class, 'useBlockEditor' ), 10, 2 );
		add_action( 'edit_form_after_title', array( self::class, 'afterTitle' ) );
		add_filter( 'post_updated_messages', array( self::class, 'messages' ) );
		add_action( 'add_meta_boxes_' . Items::POST_TYPE, array( self::class, 'addBox' ) );
		add_action( 'save_post_' . Items::POST_TYPE, array( self::class, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_filter( 'manage_' . Items::POST_TYPE . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . Items::POST_TYPE . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
	}

	public static function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || Items::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'pickshelf-admin', App::url( 'assets/admin.css' ), array(), App::version() );
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && ! use_block_editor_for_post_type( Items::POST_TYPE ) ) {
			$tabs = Tabs::enqueue();
			wp_enqueue_script( 'pickshelf-item-links', App::url( 'assets/item-links.js' ), array( $tabs, 'jquery-ui-sortable' ), App::version(), true );
		}
	}

	/**
	 * Items use the classic editor: one plain screen with every field visible. The block
	 * editor tucks meta boxes away in a collapsed panel. Posts and pages are unaffected.
	 */
	public static function useBlockEditor( bool $use, string $post_type ): bool {
		/**
		 * Filter whether PickShelf items use the block editor.
		 *
		 * @param bool $use Default false.
		 */
		if ( Items::POST_TYPE !== $post_type ) {
			return $use;
		}
		$block = apply_filters_deprecated( 'wtb_item_block_editor', array( false ), '0.14.0', 'pickshelf_item_block_editor' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Old name, kept working for existing code.
		$block = apply_filters_deprecated( 'where_to_buy_item_block_editor', array( $block ), '0.15.0', 'pickshelf_item_block_editor' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Name before PickShelf, kept working for existing code.
		return (bool) apply_filters( 'pickshelf_item_block_editor', $block );
	}

	/**
	 * In the classic editor the links, short description and add-ons' sections are tabs under
	 * the title (see afterTitle()). Only the block editor, if a site turns it on, gets meta boxes.
	 */
	public static function addBox(): void {
		if ( ! use_block_editor_for_post_type( Items::POST_TYPE ) ) {
			// Core's Excerpt box is hidden by default; the Short description tab replaces it.
			remove_meta_box( 'postexcerpt', Items::POST_TYPE, 'normal' );
			return;
		}
		add_meta_box( 'wtb-links', __( 'Links', 'pickshelf' ), array( self::class, 'render' ), Items::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * "Item published. View item" instead of the generic post wording.
	 *
	 * @param array<string, array<int, string>> $messages Messages by post type.
	 * @return array<string, array<int, string>>
	 */
	public static function messages( array $messages ): array {
		$post = get_post();
		$view = $post ? ' <a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . esc_html__( 'View item', 'pickshelf' ) . '</a>' : '';
		$messages[ Items::POST_TYPE ] = array(
			0  => '',
			1  => __( 'Item updated.', 'pickshelf' ) . $view,
			4  => __( 'Item updated.', 'pickshelf' ),
			6  => __( 'Item published.', 'pickshelf' ) . $view,
			7  => __( 'Item saved.', 'pickshelf' ),
			8  => __( 'Item submitted.', 'pickshelf' ),
			9  => __( 'Item scheduled.', 'pickshelf' ),
			10 => __( 'Item draft updated.', 'pickshelf' ),
		);
		return $messages;
	}

	/** Print the tabs under the title, then a label for the notes editor. */
	public static function afterTitle( \WP_Post $post ): void {
		if ( Items::POST_TYPE !== $post->post_type || use_block_editor_for_post_type( Items::POST_TYPE ) ) {
			return;
		}
		$links = Items::links( $post->ID );
		$bad   = false;
		foreach ( $links as $id => $entry ) {
			$store = Stores::find( (string) $id );
			$bad   = $bad || ( null !== $store && 'bad' === self::status( $store, $entry, $post->ID )['class'] );
		}

		$tabs = ( new Tabs( self::TABS, __( 'Item sections', 'pickshelf' ) ) )
			->tab(
				self::TABS . '-links',
				__( 'Links', 'pickshelf' ),
				static function () use ( $post ): void {
					self::render( $post );
				},
				badge: $links ? (string) count( $links ) : '',
				attention: $bad
			)
			->tab(
				self::TABS . '-description',
				__( 'Short description', 'pickshelf' ),
				static function () use ( $post ): void {
					self::renderDescription( $post );
				}
			)
			->tab(
				self::TABS . '-social',
				__( 'Social posts', 'pickshelf' ),
				static function () use ( $post ): void {
					SocialBox::render( $post );
				}
			);

		/**
		 * Add tabs to the item editor, after Links, Short description and Social posts.
		 *
		 * @param list<array{id: string, label: string, render: callable, badge?: string, attention?: bool}> $extra Tabs. render() gets the item.
		 * @param \WP_Post $post Item.
		 */
		$extra = (array) apply_filters( 'pickshelf_item_tabs', array(), $post );
		foreach ( $extra as $tab ) {
			if ( ! is_array( $tab ) || empty( $tab['id'] ) || empty( $tab['label'] ) || ! is_callable( $tab['render'] ?? null ) ) {
				continue;
			}
			$render = $tab['render'];
			$tabs->tab(
				sanitize_html_class( (string) $tab['id'] ),
				(string) $tab['label'],
				static function () use ( $render, $post ): void {
					$render( $post );
				},
				badge: (string) ( $tab['badge'] ?? '' ),
				attention: ! empty( $tab['attention'] )
			);
		}
		$tabs->warnOnLeave()->render();
		echo '<h2 class="wtb-notes-heading">' . esc_html__( 'Longer notes', 'pickshelf' ) . ' <span>' . esc_html__( '(optional, shown on the item’s own page)', 'pickshelf' ) . '</span></h2>';
	}

	/** The excerpt, as "Short description". Core saves the `excerpt` field itself. */
	public static function renderDescription( \WP_Post $post ): void {
		?>
		<label class="screen-reader-text" for="excerpt"><?php esc_html_e( 'Short description', 'pickshelf' ); ?></label>
		<textarea rows="3" cols="40" name="excerpt" id="excerpt" class="large-text"><?php echo esc_textarea( $post->post_excerpt ); ?></textarea>
		<p class="description"><?php esc_html_e( 'A sentence or two. Shown with the photo wherever this item is listed or placed in a post.', 'pickshelf' ); ?></p>
		<?php
	}

	/**
	 * The Links tab: the item's links, in the order they show, and "Add a link" to add one from
	 * a link source. Only the sources an item uses are listed, however many the site has.
	 */
	public static function render( \WP_Post $post ): void {
		$links    = Items::links( $post->ID );
		$stores   = array_column( Stores::all(), null, 'id' );
		$settings = SettingsPage::storesUrl();

		wp_nonce_field( self::NONCE, self::NONCE );

		if ( ! $stores ) {
			echo '<p>' . wp_kses_post( sprintf( /* translators: %s: settings URL */ __( 'No link sources yet. Add them in <a href="%s">PickShelf → Link Sources</a>.', 'pickshelf' ), esc_url( $settings ) ) ) . '</p>';
			return;
		}
		?>
		<p class="description">
			<?php esc_html_e( 'Add a link for each place that sells or offers this, in the order they should show. Only links that work show on the site.', 'pickshelf' ); ?>
			<a href="<?php echo esc_url( $settings ); ?>"><?php esc_html_e( 'Manage link sources', 'pickshelf' ); ?></a>
		</p>
		<ul class="wtb-links" data-empty="<?php esc_attr_e( 'No links yet.', 'pickshelf' ); ?>">
			<?php
			foreach ( $links as $id => $entry ) {
				if ( isset( $stores[ $id ] ) ) {
					self::linkRow( $stores[ $id ], $entry, $post );
				}
			}
			?>
		</ul>
		<div class="wtb-links__add">
			<button type="button" class="button wtb-links__add-button" aria-expanded="false" aria-controls="wtb-links-picker"><?php esc_html_e( 'Add a link', 'pickshelf' ); ?></button>
			<div class="wtb-links__picker" id="wtb-links-picker" hidden>
				<p><strong><?php esc_html_e( 'Where does the link go?', 'pickshelf' ); ?></strong></p>
				<div class="wtb-links__choices">
					<?php foreach ( $stores as $id => $store ) : ?>
						<button type="button" class="button wtb-links__choice" data-source="<?php echo esc_attr( (string) $id ); ?>" <?php echo isset( $links[ $id ] ) ? 'hidden' : ''; ?>>
							<?php echo esc_html( (string) $store['name'] ); ?>
							<?php if ( empty( $store['enabled'] ) ) : ?>
								<span class="wtb-links__choice-off">(<?php esc_html_e( 'switched off', 'pickshelf' ); ?>)</span>
							<?php endif; ?>
						</button>
					<?php endforeach; ?>
				</div>
				<p class="wtb-links__none" hidden><?php esc_html_e( 'This item already has a link from every link source.', 'pickshelf' ); ?></p>
				<p><button type="button" class="button-link wtb-links__cancel"><?php esc_html_e( 'Cancel', 'pickshelf' ); ?></button></p>
			</div>
		</div>
		<?php foreach ( $stores as $id => $store ) : ?>
			<template class="wtb-links__template" data-source="<?php echo esc_attr( (string) $id ); ?>"><?php self::linkRow( $store, array( 'url' => '', 'alc' => 0 ), $post ); ?></template>
		<?php endforeach; ?>
		<p class="description"><?php esc_html_e( 'A cloaked link, if chosen, is used instead of the pasted link. Whether a link shows is checked again when you save.', 'pickshelf' ); ?></p>
		<?php
	}

	/**
	 * One link in the Links tab.
	 *
	 * @param array<string, string|int>    $store Link source.
	 * @param array{url: string, alc: int} $entry Saved link.
	 */
	private static function linkRow( array $store, array $entry, \WP_Post $post ): void {
		static $cloaked = null;
		$cloaked = $cloaked ?? Cloaker::choices();
		$id      = (string) $store['id'];
		$field   = 'pickshelf_links[' . $id . ']';
		$img     = Render::storeImageUrl( $store, 'thumbnail' );
		$state   = self::status( $store, $entry, $post->ID );
		$name    = (string) $store['name'];
		?>
		<li class="wtb-link<?php echo empty( $store['enabled'] ) ? ' wtb-link--off' : ''; ?>" data-source="<?php echo esc_attr( $id ); ?>">
			<span class="wtb-link__handle" title="<?php esc_attr_e( 'Drag to reorder', 'pickshelf' ); ?>"><span class="dashicons dashicons-menu" aria-hidden="true"></span></span>
			<div class="wtb-link__source">
				<?php if ( '' !== $img ) : ?>
					<img src="<?php echo esc_url( $img ); ?>" alt="" />
				<?php endif; ?>
				<strong><?php echo esc_html( $name ); ?></strong>
			</div>
			<div class="wtb-link__fields">
				<input type="url" class="large-text wtb-link__url" name="<?php echo esc_attr( $field ); ?>[url]" value="<?php echo esc_attr( $entry['url'] ); ?>" placeholder="https://" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: link source */ __( '%s link', 'pickshelf' ), $name ) ); ?>" />
				<?php if ( $cloaked || $entry['alc'] > 0 ) : ?>
					<label class="wtb-links__cloaked">
						<?php esc_html_e( 'or use cloaked link', 'pickshelf' ); ?>
						<select name="<?php echo esc_attr( $field ); ?>[alc]">
							<option value="0"><?php esc_html_e( '— none —', 'pickshelf' ); ?></option>
							<?php if ( $entry['alc'] > 0 && ! isset( $cloaked[ $entry['alc'] ] ) ) : ?>
								<option value="<?php echo esc_attr( (string) $entry['alc'] ); ?>" selected><?php echo esc_html( sprintf( /* translators: %d: link ID */ __( 'Link #%d (unavailable)', 'pickshelf' ), $entry['alc'] ) ); ?></option>
							<?php endif; ?>
							<?php foreach ( $cloaked as $link_id => $title ) : ?>
								<option value="<?php echo esc_attr( (string) $link_id ); ?>" <?php selected( $entry['alc'], $link_id ); ?>><?php echo esc_html( $title ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
				<?php
				/**
				 * Print more fields under a link in the item editor. Field names should start with
				 * "pickshelf_links[<source id>]" so they arrive with the link on save.
				 *
				 * @param array<string, string|int>    $store Link source.
				 * @param array{url: string, alc: int} $entry Saved link.
				 * @param \WP_Post                     $post  Item.
				 */
				do_action_deprecated( 'wtb_item_link_fields', array( $store, $entry, $post ), '0.14.0', 'pickshelf_item_link_fields' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Old name, kept working for existing code.
				do_action_deprecated( 'where_to_buy_item_link_fields', array( $store, $entry, $post ), '0.15.0', 'pickshelf_item_link_fields' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Name before PickShelf, kept working for existing code.
				do_action( 'pickshelf_item_link_fields', $store, $entry, $post );
				?>
			</div>
			<div class="wtb-link__status">
				<span class="wtb-status wtb-status--<?php echo esc_attr( $state['class'] ); ?>"><?php echo esc_html( $state['label'] ); ?></span>
				<?php if ( '' !== $state['detail'] ) : ?>
					<span class="wtb-status__detail"><?php echo esc_html( $state['detail'] ); ?></span>
				<?php endif; ?>
			</div>
			<div class="wtb-link__actions">
				<button type="button" class="button-link wtb-link__up" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: link source */ __( 'Move the %s link up', 'pickshelf' ), $name ) ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
				<button type="button" class="button-link wtb-link__down" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: link source */ __( 'Move the %s link down', 'pickshelf' ), $name ) ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
				<button type="button" class="button-link button-link-delete wtb-link__remove"><?php esc_html_e( 'Remove', 'pickshelf' ); ?><span class="screen-reader-text"> <?php echo esc_html( $name ); ?></span></button>
			</div>
		</li>
		<?php
	}

	/**
	 * @param array<string, string|int>    $store Store.
	 * @param array{url: string, alc: int} $entry Saved link.
	 * @return array{class: string, label: string, detail: string}
	 */
	private static function status( array $store, array $entry, int $item_id ): array {
		if ( '' === $entry['url'] && 0 === $entry['alc'] ) {
			return array( 'class' => 'none', 'label' => '—', 'detail' => '' );
		}
		$check = Items::check( $store, $entry, $item_id );
		if ( ! $check['ok'] ) {
			return array( 'class' => 'bad', 'label' => __( 'Hidden', 'pickshelf' ), 'detail' => $check['reason'] );
		}
		if ( empty( $store['enabled'] ) ) {
			return array( 'class' => 'off', 'label' => __( 'Hidden', 'pickshelf' ), 'detail' => __( 'This link source is switched off in Link Sources.', 'pickshelf' ) );
		}
		return array( 'class' => 'ok', 'label' => __( 'Shows', 'pickshelf' ), 'detail' => '' );
	}

	public static function save( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Every submitted value is sanitized as plain text here; URLs are sanitized again as URLs below.
		$raw   = isset( $_POST['pickshelf_links'] ) && is_array( $_POST['pickshelf_links'] ) ? map_deep( wp_unslash( $_POST['pickshelf_links'] ), 'sanitize_text_field' ) : array();
		// Links are kept in the order they were posted, which is the order they're listed in.
		$stores = array_column( Stores::all(), null, 'id' );
		$links  = array();
		foreach ( array_keys( $raw ) as $id ) {
			$id = (string) $id;
			if ( ! isset( $stores[ $id ] ) || ! is_array( $raw[ $id ] ) ) {
				continue;
			}
			$store = $stores[ $id ];
			// The URL is read on its own: sanitize_text_field() above would strip its %-encoded parts.
			// The field is type="url", so the browser has already trimmed spaces from both ends.
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked at the top.
			$url = isset( $_POST['pickshelf_links'][ $id ]['url'] ) && is_string( $_POST['pickshelf_links'][ $id ]['url'] ) ? sanitize_url( wp_unslash( $_POST['pickshelf_links'][ $id ]['url'] ), array( 'http', 'https' ) ) : '';
			$url = '' !== $url ? Items::normalizeUrl( $store, $url ) : '';
			$raw[ $id ]['url'] = $url;
			$links[ $id ]      = array(
				'url' => $url,
				'alc' => absint( $raw[ $id ]['alc'] ?? 0 ),
			);
		}
		Items::saveLinks( $post_id, $links );

		/**
		 * After an item's store links are saved from the item editor.
		 *
		 * @param int                                          $post_id Item ID.
		 * @param array<string, array{url: string, alc: int}> $links   Saved links by store id.
		 * @param array<string, mixed>                         $raw     Submitted pickshelf_links rows, for add-ons' own fields, each value sanitized as plain text.
		 */
		do_action_deprecated( 'wtb_item_links_saved', array( $post_id, $links, $raw ), '0.14.0', 'pickshelf_item_links_saved' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Old name, kept working for existing code.
		do_action_deprecated( 'where_to_buy_item_links_saved', array( $post_id, $links, $raw ), '0.15.0', 'pickshelf_item_links_saved' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Name before PickShelf, kept working for existing code.
		do_action( 'pickshelf_item_links_saved', $post_id, $links, $raw );
	}

	/** @param array<string, string> $cols */
	public static function columns( array $cols ): array {
		$new = array();
		foreach ( $cols as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['pickshelf_sources'] = __( 'Links', 'pickshelf' );
			}
		}
		return $new;
	}

	public static function column( string $col, int $post_id ): void {
		if ( 'pickshelf_sources' !== $col ) {
			return;
		}
		$names = array_map( static fn ( array $b ): string => (string) $b['store']['name'], Items::buttons( $post_id ) );
		echo $names ? esc_html( implode( ', ', $names ) ) : '<span class="wtb-status wtb-status--bad">' . esc_html__( 'No valid links', 'pickshelf' ) . '</span>';
	}
}
