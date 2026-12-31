<?php
/**
 * The "Where to buy" box on the item editor, and the store count column in the Items list.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS\Admin;

use BignallRS\App;
use BignallRS\Cloaker;
use BignallRS\Items;
use BignallRS\Render;
use BignallRS\Reviews;
use BignallRS\Shares;
use BignallRS\Stores;
use BignallRS\Vendor\Bignall\WPFoundation\Admin\Tabs;

final class ItemEditor {

	private const NONCE = 'bignall_rs_item_links';

	/** The tabs' container id; each tab's id starts with it. */
	public const TABS = 'wtb-item';

	/** The review editor's id. TinyMCE wants only lowercase letters and underscores. */
	public const REVIEW_EDITOR = 'bignall_rs_review';

	public static function init(): void {
		add_filter( 'use_block_editor_for_post_type', array( self::class, 'useBlockEditor' ), 10, 2 );
		add_filter( 'wp_editor_expand', array( self::class, 'editorExpand' ), 10, 2 );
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
		wp_enqueue_style( 'bignall-rs-admin', App::url( 'assets/admin.css' ), array(), App::version() );
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && ! use_block_editor_for_post_type( Items::POST_TYPE ) ) {
			$tabs = Tabs::enqueue();
			wp_enqueue_script( 'bignall-rs-item-links', App::url( 'assets/item-links.js' ), array( $tabs, 'jquery-ui-sortable' ), App::version(), true );
		}
	}

	/**
	 * Items use the classic editor: one plain screen with every field visible. The block
	 * editor tucks meta boxes away in a collapsed panel. Posts and pages are unaffected.
	 */
	public static function useBlockEditor( bool $use, string $post_type ): bool {
		/**
		 * Filter whether Recommendation Shelf items use the block editor.
		 *
		 * @param bool $use Default false.
		 */
		if ( Items::POST_TYPE !== $post_type ) {
			return $use;
		}
		$block = false;
		return (bool) apply_filters( 'bignall_rs_item_block_editor', $block );
	}

	/**
	 * In the classic editor the links, descriptions and add-ons' sections are tabs under
	 * the title (see afterTitle()). Only the block editor, if a site turns it on, gets meta boxes.
	 */
	public static function addBox(): void {
		if ( ! use_block_editor_for_post_type( Items::POST_TYPE ) ) {
			// Core's Excerpt box is hidden by default; the Description tab has it.
			remove_meta_box( 'postexcerpt', Items::POST_TYPE, 'normal' );
			return;
		}
		add_meta_box( 'bignall-rs-links', __( 'Links', 'bignall-recommendation-shelf' ), array( self::class, 'render' ), Items::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'bignall-rs-review', __( 'Review', 'bignall-recommendation-shelf' ), array( self::class, 'renderReview' ), Items::POST_TYPE, 'normal', 'default' );
	}

	/**
	 * "Item published. View item" instead of the generic post wording.
	 *
	 * @param array<string, array<int, string>> $messages Messages by post type.
	 * @return array<string, array<int, string>>
	 */
	public static function messages( array $messages ): array {
		$post = get_post();
		$view = $post ? ' <a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . esc_html__( 'View item', 'bignall-recommendation-shelf' ) . '</a>' : '';
		$messages[ Items::POST_TYPE ] = array(
			0  => '',
			1  => __( 'Item updated.', 'bignall-recommendation-shelf' ) . $view,
			4  => __( 'Item updated.', 'bignall-recommendation-shelf' ),
			6  => __( 'Item published.', 'bignall-recommendation-shelf' ) . $view,
			7  => __( 'Item saved.', 'bignall-recommendation-shelf' ),
			8  => __( 'Item submitted.', 'bignall-recommendation-shelf' ),
			9  => __( 'Item scheduled.', 'bignall-recommendation-shelf' ),
			10 => __( 'Item draft updated.', 'bignall-recommendation-shelf' ),
		);
		return $messages;
	}

	/**
	 * The full description's editor is inside a tab, so it can't grow with the page and pin its
	 * toolbar, which WordPress works out from the editor's place on a page without tabs.
	 */
	public static function editorExpand( bool $expand, string $post_type = '' ): bool {
		return Items::POST_TYPE === $post_type ? false : $expand;
	}

	/** Print the tabs under the title. The main editor is in the Description tab. */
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

		$shares = count( Shares::get( $post->ID ) );
		$tabs   = ( new Tabs( self::TABS, __( 'Item sections', 'bignall-recommendation-shelf' ) ) )
			->tab(
				self::TABS . '-links',
				__( 'Links', 'bignall-recommendation-shelf' ),
				static function () use ( $post ): void {
					self::tabTitle( __( 'Links', 'bignall-recommendation-shelf' ) );
					self::render( $post );
				},
				badge: $links ? (string) count( $links ) : '',
				attention: $bad
			)
			->tab(
				self::TABS . '-description',
				__( 'Description', 'bignall-recommendation-shelf' ),
				static function () use ( $post ): void {
					self::tabTitle( __( 'Description', 'bignall-recommendation-shelf' ) );
					self::renderDescription( $post );
				}
			)
			->tab(
				self::TABS . '-review',
				__( 'Review', 'bignall-recommendation-shelf' ),
				static function () use ( $post ): void {
					self::tabTitle( __( 'Review', 'bignall-recommendation-shelf' ) );
					self::renderReview( $post );
				}
			)
			->tab(
				self::TABS . '-social',
				__( 'Social posts', 'bignall-recommendation-shelf' ),
				static function () use ( $post ): void {
					self::tabTitle( __( 'Social posts', 'bignall-recommendation-shelf' ) );
					SocialBox::render( $post );
				}
			)
			->tab(
				self::TABS . '-shared',
				__( 'Shared', 'bignall-recommendation-shelf' ),
				static function () use ( $post ): void {
					self::tabTitle( __( 'Shared', 'bignall-recommendation-shelf' ) );
					SharedTab::render( $post );
				},
				badge: $shares ? (string) $shares : ''
			);

		/**
		 * Add tabs to the item editor, after Links, Description, Review, Social posts and Shared.
		 *
		 * @param list<array{id: string, label: string, render: callable, badge?: string, attention?: bool}> $extra Tabs. render() gets the item.
		 * @param \WP_Post $post Item.
		 */
		$extra = (array) apply_filters( 'bignall_rs_item_tabs', array(), $post );
		foreach ( $extra as $tab ) {
			if ( ! is_array( $tab ) || empty( $tab['id'] ) || empty( $tab['label'] ) || ! is_callable( $tab['render'] ?? null ) ) {
				continue;
			}
			$render = $tab['render'];
			$tabs->tab(
				sanitize_html_class( (string) $tab['id'] ),
				(string) $tab['label'],
				static function () use ( $render, $post, $tab ): void {
					self::tabTitle( (string) $tab['label'] );
					$render( $post );
				},
				badge: (string) ( $tab['badge'] ?? '' ),
				attention: ! empty( $tab['attention'] )
			);
		}
		$tabs->warnOnLeave()->render();
		// The main editor has been printed in the Description tab, so WordPress shouldn't print it
		// again after this. It checks for support right after this action; saving isn't affected.
		remove_post_type_support( Items::POST_TYPE, 'editor' );
	}

	/** A tab's name again as a title, so its panel doesn't open straight into a field. */
	private static function tabTitle( string $title ): void {
		echo '<h2 class="wtb-tab-title">' . esc_html( $title ) . '</h2>';
	}

	/** The excerpt and the main editor. Core saves the `excerpt` and `content` fields itself. */
	public static function renderDescription( \WP_Post $post ): void {
		// Not $post->post_excerpt: on the edit screen WordPress has already escaped that one, and
		// escaping it again would save another layer of &amp;#039; and the like each time.
		$short = (string) get_post_field( 'post_excerpt', $post->ID, 'raw' );
		?>
		<label class="wtb-description-label" for="excerpt"><?php esc_html_e( 'Short description', 'bignall-recommendation-shelf' ); ?></label>
		<textarea rows="3" cols="40" name="excerpt" id="excerpt" class="large-text"><?php echo esc_textarea( $short ); ?></textarea>
		<p class="description"><?php esc_html_e( 'A sentence or two. Shown with the photo wherever this item is listed or placed in a post.', 'bignall-recommendation-shelf' ); ?></p>
		<label class="wtb-description-label" for="content"><?php esc_html_e( 'Full description', 'bignall-recommendation-shelf' ); ?> <span><?php esc_html_e( '(optional, shown on the item’s own page)', 'bignall-recommendation-shelf' ); ?></span></label>
		<?php
		// The ids are the ones WordPress's own scripts look for (word count, autosave, resizing).
		echo '<div id="postdivrich" class="postarea">';
		wp_editor(
			$post->post_content,
			'content',
			array(
				'drag_drop_upload' => true,
				'editor_height'    => 300,
				'tinymce'          => array(
					'resize'             => false,
					'add_unload_trigger' => false,
				),
			)
		);
		?>
		<table id="post-status-info" role="presentation"><tbody><tr>
			<td id="wp-word-count" class="hide-if-no-js"><?php echo wp_kses_post( sprintf( /* translators: %s: number of words */ __( 'Word count: %s', 'bignall-recommendation-shelf' ), '<span class="word-count">0</span>' ) ); ?></td>
			<td class="autosave-info"><span class="autosave-message">&nbsp;</span></td>
			<td id="content-resize-handle" class="hide-if-no-js"><br /></td>
		</tr></tbody></table>
		</div>
		<?php
	}

	/** What the owner thinks of the item, and links to other reviews. Saved with the links, in save(). */
	public static function renderReview( \WP_Post $post ): void {
		?>
		<label class="wtb-description-label" for="<?php echo esc_attr( self::REVIEW_EDITOR ); ?>"><?php esc_html_e( 'Your review', 'bignall-recommendation-shelf' ); ?> <span><?php esc_html_e( '(optional, shown under its own heading on the item’s page)', 'bignall-recommendation-shelf' ); ?></span></label>
		<?php
		wp_editor(
			Reviews::get( $post->ID ),
			self::REVIEW_EDITOR,
			array(
				'textarea_name'    => 'bignall_rs_review',
				'drag_drop_upload' => true,
				'editor_height'    => 300,
			)
		);
		?>
		<label class="wtb-description-label" for="wtb-review-links"><?php esc_html_e( 'Other reviews', 'bignall-recommendation-shelf' ); ?> <span><?php esc_html_e( '(for your reference, not shown on the site)', 'bignall-recommendation-shelf' ); ?></span></label>
		<textarea rows="4" cols="40" name="bignall_rs_review_links" id="wtb-review-links" class="large-text" placeholder="https://"><?php echo esc_textarea( Reviews::linksText( Reviews::links( $post->ID ) ) ); ?></textarea>
		<p class="description"><?php esc_html_e( 'Links to other people’s reviews of this, one per line. You can add a note after a link.', 'bignall-recommendation-shelf' ); ?></p>
		<?php
		/**
		 * Print extra content at the end of the item editor's Review tab (for example an AI writing button).
		 *
		 * @param \WP_Post $post Item.
		 */
		do_action( 'bignall_rs_review_box_bottom', $post );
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
			echo '<p>' . wp_kses_post( sprintf( /* translators: %s: settings URL */ __( 'No link sources yet. Add them in <a href="%s">Recommendation Shelf → Link Sources</a>.', 'bignall-recommendation-shelf' ), esc_url( $settings ) ) ) . '</p>';
			return;
		}
		?>
		<p class="description">
			<?php esc_html_e( 'Add a link for each place that sells or offers this, in the order they should show. Only links that work show on the site.', 'bignall-recommendation-shelf' ); ?>
			<a href="<?php echo esc_url( $settings ); ?>"><?php esc_html_e( 'Manage link sources', 'bignall-recommendation-shelf' ); ?></a>
		</p>
		<ul class="wtb-links" data-empty="<?php esc_attr_e( 'No links yet.', 'bignall-recommendation-shelf' ); ?>">
			<?php
			foreach ( $links as $id => $entry ) {
				if ( isset( $stores[ $id ] ) ) {
					self::linkRow( $stores[ $id ], $entry, $post );
				}
			}
			?>
		</ul>
		<div class="wtb-links__add">
			<button type="button" class="button wtb-links__add-button" aria-expanded="false" aria-controls="wtb-links-picker"><?php esc_html_e( 'Add a link', 'bignall-recommendation-shelf' ); ?></button>
			<div class="wtb-links__picker" id="wtb-links-picker" hidden>
				<p><strong><?php esc_html_e( 'Where does the link go?', 'bignall-recommendation-shelf' ); ?></strong></p>
				<div class="wtb-links__choices">
					<?php foreach ( $stores as $id => $store ) : ?>
						<button type="button" class="button wtb-links__choice" data-source="<?php echo esc_attr( (string) $id ); ?>" <?php echo isset( $links[ $id ] ) ? 'hidden' : ''; ?>>
							<?php echo esc_html( (string) $store['name'] ); ?>
							<?php if ( empty( $store['enabled'] ) ) : ?>
								<span class="wtb-links__choice-off">(<?php esc_html_e( 'switched off', 'bignall-recommendation-shelf' ); ?>)</span>
							<?php endif; ?>
						</button>
					<?php endforeach; ?>
				</div>
				<p class="wtb-links__none" hidden><?php esc_html_e( 'This item already has a link from every link source.', 'bignall-recommendation-shelf' ); ?></p>
				<p><button type="button" class="button-link wtb-links__cancel"><?php esc_html_e( 'Cancel', 'bignall-recommendation-shelf' ); ?></button></p>
			</div>
		</div>
		<?php foreach ( $stores as $id => $store ) : ?>
			<template class="wtb-links__template" data-source="<?php echo esc_attr( (string) $id ); ?>"><?php self::linkRow( $store, array( 'url' => '', 'alc' => 0, 'hidden' => false ), $post, true ); ?></template>
		<?php endforeach; ?>
		<template class="wtb-links__cloaked-options"><?php self::cloakedOptions( 0 ); ?></template>
		<p class="description"><?php esc_html_e( 'A cloaked link, if chosen, is used instead of the pasted link. Whether a link shows is checked again when you save.', 'bignall-recommendation-shelf' ); ?></p>
		<?php
	}

	/**
	 * Every cloaked link, for the "use cloaked link" menus.
	 *
	 * @return array<int, string>
	 */
	private static function cloaked(): array {
		static $cloaked = null;
		return $cloaked = $cloaked ?? Cloaker::choices();
	}

	private static function cloakedOptions( int $chosen ): void {
		foreach ( self::cloaked() as $link_id => $title ) {
			echo '<option value="' . esc_attr( (string) $link_id ) . '"' . selected( $chosen, $link_id, false ) . '>' . esc_html( $title ) . '</option>';
		}
	}

	/** Name for a chosen cloaked link that can't be used: its title if it still exists. */
	private static function missingCloaked( int $link_id ): string {
		$title = '' !== Cloaker::linksClass() && Cloaker::linksClass()::POST_TYPE === get_post_type( $link_id ) ? html_entity_decode( get_the_title( $link_id ), ENT_QUOTES ) : '';
		return '' !== $title
			/* translators: %s: name of a cloaked link that is a draft or in the trash */
			? sprintf( __( '%s (not published)', 'bignall-recommendation-shelf' ), $title )
			/* translators: %d: link ID */
			: sprintf( __( 'Link #%d (unavailable)', 'bignall-recommendation-shelf' ), $link_id );
	}

	/**
	 * One link in the Links tab.
	 *
	 * @param array<string, string|int>                  $store    Link source.
	 * @param array{url: string, alc: int, hidden: bool} $entry    Saved link.
	 * @param bool                                       $template For "Add a link": the script fills in the cloaked links.
	 */
	private static function linkRow( array $store, array $entry, \WP_Post $post, bool $template = false ): void {
		$cloaked = self::cloaked();
		$visit   = $entry['alc'] > 0 ? Cloaker::target( $entry['alc'] ) : $entry['url'];
		$id      = (string) $store['id'];
		$field   = 'bignall_rs_links[' . $id . ']';
		$img     = Render::storeImageUrl( $store );
		$state   = self::status( $store, $entry, $post->ID );
		$name    = (string) $store['name'];
		?>
		<li class="wtb-link<?php echo empty( $store['enabled'] ) ? ' wtb-link--off' : ''; ?>" data-source="<?php echo esc_attr( $id ); ?>">
			<span class="wtb-link__handle" title="<?php esc_attr_e( 'Drag to reorder', 'bignall-recommendation-shelf' ); ?>"><span class="dashicons dashicons-menu" aria-hidden="true"></span></span>
			<div class="wtb-link__source">
				<?php if ( '' !== $img ) : ?>
					<img src="<?php echo esc_url( $img ); ?>" alt="" />
				<?php endif; ?>
				<strong><?php echo esc_html( $name ); ?></strong>
			</div>
			<div class="wtb-link__fields">
				<input type="url" class="large-text wtb-link__url" name="<?php echo esc_attr( $field ); ?>[url]" value="<?php echo esc_attr( $entry['url'] ); ?>" placeholder="https://" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: link source */ __( '%s link', 'bignall-recommendation-shelf' ), $name ) ); ?>" />
				<?php if ( $cloaked || $entry['alc'] > 0 ) : ?>
					<label class="wtb-links__cloaked">
						<?php esc_html_e( 'or use cloaked link', 'bignall-recommendation-shelf' ); ?>
						<select name="<?php echo esc_attr( $field ); ?>[alc]">
							<option value="0"><?php esc_html_e( '— none —', 'bignall-recommendation-shelf' ); ?></option>
							<?php if ( $entry['alc'] > 0 && ! isset( $cloaked[ $entry['alc'] ] ) ) : ?>
								<option value="<?php echo esc_attr( (string) $entry['alc'] ); ?>" selected><?php echo esc_html( self::missingCloaked( $entry['alc'] ) ); ?></option>
							<?php endif; ?>
							<?php
							if ( ! $template ) {
								self::cloakedOptions( $entry['alc'] );
							}
							?>
						</select>
					</label>
				<?php endif; ?>
				<?php
				/**
				 * Print more fields under a link in the item editor. Field names should start with
				 * "bignall_rs_links[<source id>]" so they arrive with the link on save.
				 *
				 * @param array<string, string|int>                  $store Link source.
				 * @param array{url: string, alc: int, hidden: bool} $entry Saved link.
				 * @param \WP_Post                                   $post  Item.
				 */
				do_action( 'bignall_rs_item_link_fields', $store, $entry, $post );
				?>
				<div class="wtb-link__options">
					<label><input type="checkbox" name="<?php echo esc_attr( $field ); ?>[hidden]" value="1" <?php checked( $entry['hidden'] ); ?> /> <?php esc_html_e( 'Hide this link on this item', 'bignall-recommendation-shelf' ); ?></label>
					<?php // Straight to the store, not through the cloaked link, so your own visits aren't counted as clicks. ?>
					<a class="wtb-link__visit" href="<?php echo esc_url( $visit ); ?>" data-alc="<?php echo esc_attr( (string) $entry['alc'] ); ?>" data-target="<?php echo esc_url( $visit ); ?>" target="_blank" rel="noopener noreferrer" <?php echo '' === esc_url( $visit ) ? 'hidden' : ''; ?>><?php esc_html_e( 'Visit this offer', 'bignall-recommendation-shelf' ); ?><span class="screen-reader-text"> <?php echo esc_html( sprintf( /* translators: %s: link source */ __( 'at %s (opens in a new tab)', 'bignall-recommendation-shelf' ), $name ) ); ?></span></a>
				</div>
			</div>
			<div class="wtb-link__status">
				<span class="wtb-status wtb-status--<?php echo esc_attr( $state['class'] ); ?>"><?php echo esc_html( $state['label'] ); ?></span>
				<?php if ( '' !== $state['detail'] ) : ?>
					<span class="wtb-status__detail"><?php echo esc_html( $state['detail'] ); ?></span>
				<?php endif; ?>
			</div>
			<div class="wtb-link__actions">
				<button type="button" class="button-link wtb-link__up" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: link source */ __( 'Move the %s link up', 'bignall-recommendation-shelf' ), $name ) ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
				<button type="button" class="button-link wtb-link__down" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: link source */ __( 'Move the %s link down', 'bignall-recommendation-shelf' ), $name ) ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
				<button type="button" class="button-link button-link-delete wtb-link__remove"><?php esc_html_e( 'Remove', 'bignall-recommendation-shelf' ); ?><span class="screen-reader-text"> <?php echo esc_html( $name ); ?></span></button>
			</div>
		</li>
		<?php
	}

	/**
	 * @param array<string, string|int>                  $store Store.
	 * @param array{url: string, alc: int, hidden: bool} $entry Saved link.
	 * @return array{class: string, label: string, detail: string}
	 */
	private static function status( array $store, array $entry, int $item_id ): array {
		if ( '' === $entry['url'] && 0 === $entry['alc'] ) {
			return array( 'class' => 'none', 'label' => '—', 'detail' => '' );
		}
		if ( $entry['hidden'] ) {
			return array( 'class' => 'off', 'label' => __( 'Hidden', 'bignall-recommendation-shelf' ), 'detail' => __( 'You’ve hidden it on this item.', 'bignall-recommendation-shelf' ) );
		}
		$check = Items::check( $store, $entry, $item_id );
		if ( ! $check['ok'] ) {
			return array( 'class' => 'bad', 'label' => __( 'Hidden', 'bignall-recommendation-shelf' ), 'detail' => $check['reason'] );
		}
		if ( empty( $store['enabled'] ) ) {
			return array( 'class' => 'off', 'label' => __( 'Hidden', 'bignall-recommendation-shelf' ), 'detail' => __( 'This link source is switched off in Link Sources.', 'bignall-recommendation-shelf' ) );
		}
		return array( 'class' => 'ok', 'label' => __( 'Shows', 'bignall-recommendation-shelf' ), 'detail' => '' );
	}

	public static function save( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['bignall_rs_review'] ) && is_string( $_POST['bignall_rs_review'] ) ) {
			Reviews::save( $post_id, wp_kses_post( wp_unslash( $_POST['bignall_rs_review'] ) ) );
		}
		if ( isset( $_POST['bignall_rs_review_links'] ) && is_string( $_POST['bignall_rs_review_links'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parseLinks() cleans each address as a URL and each note as text; cleaning it all as text would strip %-encoded parts of addresses.
			Reviews::saveLinks( $post_id, wp_unslash( $_POST['bignall_rs_review_links'] ) );
		}

		// Every submitted value is sanitized as plain text here; URLs are sanitized again as URLs below.
		$raw   = isset( $_POST['bignall_rs_links'] ) && is_array( $_POST['bignall_rs_links'] ) ? map_deep( wp_unslash( $_POST['bignall_rs_links'] ), 'sanitize_text_field' ) : array();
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
			$url = isset( $_POST['bignall_rs_links'][ $id ]['url'] ) && is_string( $_POST['bignall_rs_links'][ $id ]['url'] ) ? sanitize_url( wp_unslash( $_POST['bignall_rs_links'][ $id ]['url'] ), array( 'http', 'https' ) ) : '';
			$url = '' !== $url ? Items::normalizeUrl( $store, $url ) : '';
			$raw[ $id ]['url'] = $url;
			$links[ $id ]      = array(
				'url'    => $url,
				'alc'    => absint( $raw[ $id ]['alc'] ?? 0 ),
				'hidden' => ! empty( $raw[ $id ]['hidden'] ),
			);
		}
		Items::saveLinks( $post_id, $links );

		/**
		 * After an item's store links are saved from the item editor.
		 *
		 * @param int                                                        $post_id Item ID.
		 * @param array<string, array{url: string, alc: int, hidden: bool}> $links   Saved links by store id.
		 * @param array<string, mixed>                                       $raw     Submitted bignall_rs_links rows, for add-ons' own fields, each value sanitized as plain text.
		 */
		do_action( 'bignall_rs_item_links_saved', $post_id, $links, $raw );
	}

	/** @param array<string, string> $cols */
	public static function columns( array $cols ): array {
		$new = array();
		foreach ( $cols as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['bignall_rs_sources'] = __( 'Links', 'bignall-recommendation-shelf' );
			}
		}
		return $new;
	}

	public static function column( string $col, int $post_id ): void {
		if ( 'bignall_rs_sources' !== $col ) {
			return;
		}
		$names = array_map( static fn ( array $b ): string => (string) $b['store']['name'], Items::buttons( $post_id ) );
		if ( ! $names && ! Items::shownLinks( $post_id ) && Items::links( $post_id ) ) {
			echo '<span class="wtb-status wtb-status--off">' . esc_html__( 'Links hidden', 'bignall-recommendation-shelf' ) . '</span>';
			return;
		}
		echo $names ? esc_html( implode( ', ', $names ) ) : '<span class="wtb-status wtb-status--bad">' . esc_html__( 'No valid links', 'bignall-recommendation-shelf' ) . '</span>';
	}
}
