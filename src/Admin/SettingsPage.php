<?php
/**
 * Recommendation Shelf → General Settings (web address, buy box) and Recommendation Shelf → Link Sources
 * (the places links go to, sortable, with images, plus the default button image).
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS\Admin;

use BignallRS\App;
use BignallRS\Items;
use BignallRS\Settings;
use BignallRS\StorePages;
use BignallRS\Stores;
use BignallRS\Vendor\Bignall\WPFoundation\Admin\Tabs;
use BignallRS\Vendor\Bignall\WPFoundation\Plugin;

final class SettingsPage {

	public const SLUG        = 'bignall-rs-settings';
	public const STORES_SLUG = 'bignall-rs-sources';

	public static function init( Plugin $plugin ): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_filter( 'plugin_action_links_' . $plugin->basename(), array( self::class, 'pluginLinks' ) );
	}

	/** URL of the General Settings page. */
	public static function url(): string {
		return admin_url( 'edit.php?post_type=' . Items::POST_TYPE . '&page=' . self::SLUG );
	}

	/** URL of the Link Sources page. */
	public static function storesUrl(): string {
		return admin_url( 'edit.php?post_type=' . Items::POST_TYPE . '&page=' . self::STORES_SLUG );
	}

	public static function menu(): void {
		$parent = 'edit.php?post_type=' . Items::POST_TYPE;
		add_submenu_page( $parent, __( 'Recommendation Shelf: General Settings', 'bignall-recommendation-shelf' ), __( 'General Settings', 'bignall-recommendation-shelf' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
		add_submenu_page( $parent, __( 'Recommendation Shelf: Link Sources', 'bignall-recommendation-shelf' ), __( 'Link Sources', 'bignall-recommendation-shelf' ), 'manage_options', self::STORES_SLUG, array( self::class, 'renderStores' ) );
	}

	/**
	 * @param array<string, string> $links Action links.
	 * @return array<string, string>
	 */
	public static function pluginLinks( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'bignall-recommendation-shelf' ) . '</a>' );
		return $links;
	}

	public static function assets( string $hook ): void {
		$pages = array( Items::POST_TYPE . '_page_' . self::SLUG, Items::POST_TYPE . '_page_' . self::STORES_SLUG );
		if ( ! in_array( $hook, $pages, true ) ) {
			return;
		}
		wp_enqueue_media();
		$tabs = Tabs::enqueue();
		if ( Items::POST_TYPE . '_page_' . self::SLUG === $hook ) {
			wp_enqueue_script( 'bignall-rs-uninstall-warning', App::url( 'assets/uninstall-warning.js' ), array( $tabs ), App::version(), true );
		}
		wp_enqueue_style( 'bignall-rs-admin', App::url( 'assets/admin.css' ), array(), App::version() );
		wp_enqueue_script( 'bignall-rs-settings', App::url( 'assets/settings.js' ), array( 'jquery', 'jquery-ui-sortable' ), App::version(), true );
		wp_localize_script(
			'bignall-rs-settings',
			'bignallRsSettings',
			array(
				'chooseImage' => __( 'Choose image', 'bignall-recommendation-shelf' ),
				'useImage'    => __( 'Use this image', 'bignall-recommendation-shelf' ),
				'confirmDrop' => __( 'Remove this link source? Links to it on your items will stop showing.', 'bignall-recommendation-shelf' ),
				'mediaUrl'    => rest_url( 'wp/v2/media' ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'catalog'     => array_map(
					static fn ( array $s ): array => array_intersect_key( $s, array_flip( array( 'id', 'name', 'domains', 'tag_param', 'note', 'logo' ) ) ),
					Stores::catalog()
				),
				'uploading'   => __( 'Uploading…', 'bignall-recommendation-shelf' ),
				/* translators: %s: file name */
				'uploadFail'  => __( 'Couldn’t upload %s.', 'bignall-recommendation-shelf' ),
				/* translators: %s: list of link source names */
				'logosAdded'  => __( 'Logos added for %s. Save changes to keep them.', 'bignall-recommendation-shelf' ),
				/* translators: %s: list of file names */
				'logosSkipped' => __( 'Not matched to a link source, so not uploaded: %s. Name a file after its source (for example amazon.png), or use Upload on that source.', 'bignall-recommendation-shelf' ),
				/* translators: %d: number of files */
				'logosOthers' => __( '%d other versions weren’t needed (each link source gets one logo; use Upload on a source to pick a different one).', 'bignall-recommendation-shelf' ),
				'logosNone'   => __( 'None of those files matched a link source. Name a file after its source (for example amazon.png), or use Upload on that source.', 'bignall-recommendation-shelf' ),
				'added'       => __( 'added', 'bignall-recommendation-shelf' ),
			)
		);
	}

	/** Image picker: hidden id field, preview, choose and remove buttons. */
	private static function imageField( string $name, int $image_id, string $empty_text ): void {
		$src = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
		?>
		<div class="wtb-image">
			<input type="hidden" class="wtb-image__id" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $image_id ); ?>" />
			<span class="wtb-image__preview">
				<?php if ( $src ) : ?>
					<img src="<?php echo esc_url( $src ); ?>" alt="" />
				<?php else : ?>
					<span class="wtb-image__empty"><?php echo esc_html( $empty_text ); ?></span>
				<?php endif; ?>
			</span>
			<button type="button" class="button wtb-image__upload"><?php esc_html_e( 'Upload', 'bignall-recommendation-shelf' ); ?></button>
			<button type="button" class="button wtb-image__choose" title="<?php esc_attr_e( 'Choose from the Media Library', 'bignall-recommendation-shelf' ); ?>"><?php esc_html_e( 'Choose', 'bignall-recommendation-shelf' ); ?></button>
			<input type="file" class="wtb-image__file" accept="image/png,image/jpeg,image/gif,image/webp" hidden />
			<button type="button" class="button-link wtb-image__remove" <?php echo $image_id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'bignall-recommendation-shelf' ); ?></button>
			<span class="wtb-image__status" aria-live="polite"></span>
			<template class="wtb-image__empty-tpl"><span class="wtb-image__empty"><?php echo esc_html( $empty_text ); ?></span></template>
		</div>
		<?php
	}

	/** Text input for a web address, with a link to open the saved one. */
	private static function urlField( string $name, string $value, string $label, string $help ): void {
		// Not type="url": the browser can't point to an invalid field in a closed panel, so Save would do nothing.
		?>
		<div class="wtb-field">
			<label><span><?php echo esc_html( $label ); ?></span>
				<input type="text" inputmode="url" class="large-text" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="https://" />
			</label>
			<p class="description">
				<?php echo esc_html( $help ); ?>
				<?php if ( '' !== $value ) : ?>
					<a href="<?php echo esc_url( $value ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open saved page', 'bignall-recommendation-shelf' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'bignall-recommendation-shelf' ); ?></span></a>
				<?php endif; ?>
			</p>
		</div>
		<?php
	}

	private static function textareaField( string $name, string $value, string $label, string $help, int $rows ): void {
		?>
		<div class="wtb-field">
			<label><span><?php echo esc_html( $label ); ?></span>
				<textarea class="large-text" rows="<?php echo esc_attr( (string) $rows ); ?>" name="<?php echo esc_attr( $name ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
			</label>
			<p class="description"><?php echo esc_html( $help ); ?></p>
		</div>
		<?php
	}

	/**
	 * One link source: a bar with its image and name that opens to its fields.
	 *
	 * @param array<string, string|int> $store
	 */
	private static function storeRow( string $index, array $store, bool $open = false ): void {
		$n   = Stores::OPTION . '[' . $index . ']';
		$src = (int) $store['image_id'] ? wp_get_attachment_image_url( (int) $store['image_id'], 'medium' ) : '';
		?>
		<div class="wtb-store-row">
			<span class="wtb-store-row__handle" title="<?php esc_attr_e( 'Drag to reorder', 'bignall-recommendation-shelf' ); ?>"><span class="dashicons dashicons-menu" aria-hidden="true"></span></span>
			<details class="wtb-store-row__panel" <?php echo $open ? 'open' : ''; ?>>
				<summary class="wtb-store-row__bar">
					<span class="wtb-store-row__thumb"><?php if ( $src ) : ?><img src="<?php echo esc_url( $src ); ?>" alt="" /><?php endif; ?></span>
					<strong class="wtb-store-row__title" data-empty="<?php esc_attr_e( 'New link source', 'bignall-recommendation-shelf' ); ?>"><?php echo esc_html( '' !== (string) $store['name'] ? (string) $store['name'] : __( 'New link source', 'bignall-recommendation-shelf' ) ); ?></strong>
					<span class="wtb-status wtb-status--ok wtb-store-row__is-affiliate"><?php esc_html_e( 'Affiliate', 'bignall-recommendation-shelf' ); ?></span>
					<span class="wtb-status wtb-status--off wtb-store-row__is-off"><?php esc_html_e( 'Links hidden', 'bignall-recommendation-shelf' ); ?></span>
				</summary>
				<div class="wtb-store-row__body">
					<input type="hidden" name="<?php echo esc_attr( $n ); ?>[id]" value="<?php echo esc_attr( (string) $store['id'] ); ?>" />
					<div class="wtb-store-row__cols">
						<label class="wtb-field"><span><?php esc_html_e( 'Name', 'bignall-recommendation-shelf' ); ?></span>
							<input type="text" class="large-text wtb-store-row__name" name="<?php echo esc_attr( $n ); ?>[name]" value="<?php echo esc_attr( (string) $store['name'] ); ?>" />
						</label>
						<label class="wtb-field"><span><?php esc_html_e( 'Domains', 'bignall-recommendation-shelf' ); ?></span>
							<input type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[domains]" value="<?php echo esc_attr( (string) $store['domains'] ); ?>" placeholder="example.com, exm.pl" />
						</label>
						<?php
						self::urlField( $n . '[store_url]', (string) $store['store_url'], __( 'Main store link', 'bignall-recommendation-shelf' ), __( 'The store’s home page, or your affiliate link to it. Shown on its store page.', 'bignall-recommendation-shelf' ) );
						self::urlField( $n . '[info_url]', (string) $store['info_url'], __( 'Affiliate or information page', 'bignall-recommendation-shelf' ), __( 'Where you manage your affiliate account, or another page about this source. Only you see this.', 'bignall-recommendation-shelf' ) );
						?>
					</div>
					<div class="wtb-field wtb-store-row__button"><span><?php esc_html_e( 'Button image', 'bignall-recommendation-shelf' ); ?></span>
						<?php self::imageField( $n . '[image_id]', (int) $store['image_id'], __( 'Default image', 'bignall-recommendation-shelf' ) ); ?>
					</div>
					<label class="wtb-field wtb-field--inline wtb-store-row__enabled"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[enabled]" value="1" <?php checked( ! empty( $store['enabled'] ) ); ?> /> <?php esc_html_e( 'Show links from this source', 'bignall-recommendation-shelf' ); ?></label>
					<label class="wtb-field wtb-field--inline wtb-store-row__affiliate"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[affiliate]" value="1" <?php checked( ! empty( $store['affiliate'] ) ); ?> /> <?php esc_html_e( 'These are affiliate links', 'bignall-recommendation-shelf' ); ?></label>
					<div class="wtb-store-row__more">
						<p class="description"><?php esc_html_e( 'Affiliate links are marked as sponsored, get your tag added, and show the disclosure note.', 'bignall-recommendation-shelf' ); ?></p>
						<div class="wtb-store-row__tag">
							<label class="wtb-field"><span><?php esc_html_e( 'Tag parameter', 'bignall-recommendation-shelf' ); ?></span>
								<input type="text" class="wtb-field__short" name="<?php echo esc_attr( $n ); ?>[tag_param]" value="<?php echo esc_attr( (string) $store['tag_param'] ); ?>" placeholder="tag" />
							</label>
							<label class="wtb-field"><span><?php esc_html_e( 'Your tag', 'bignall-recommendation-shelf' ); ?></span>
								<input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[tag_value]" value="<?php echo esc_attr( (string) $store['tag_value'] ); ?>" placeholder="yourname-20" />
							</label>
						</div>
						<p class="description"><?php esc_html_e( 'Added to pasted links that don’t already have it. Not added to cloaked links.', 'bignall-recommendation-shelf' ); ?></p>
						<label class="wtb-field"><span><?php esc_html_e( 'Extra disclosure', 'bignall-recommendation-shelf' ); ?></span>
							<input type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[note]" value="<?php echo esc_attr( (string) $store['note'] ); ?>" />
						</label>
						<p class="description"><?php esc_html_e( 'Shown under the note whenever this source’s button shows. Amazon requires its own sentence.', 'bignall-recommendation-shelf' ); ?></p>
					</div>
					<h3 class="wtb-store-row__heading"><?php esc_html_e( 'Store page', 'bignall-recommendation-shelf' ); ?></h3>
					<p class="description">
						<?php
						$page = StorePages::url( (string) $store['id'] );
						if ( '' !== $page ) {
							printf( '<a href="%1$s">%1$s</a>', esc_url( $page ) );
						} elseif ( ! empty( $store['enabled'] ) ) {
							esc_html_e( 'Add a description or a review and save, and this store gets its own page with its main link and your items from it.', 'bignall-recommendation-shelf' );
						} else {
							esc_html_e( 'No page while “Show links from this source” is off.', 'bignall-recommendation-shelf' );
						}
						?>
					</p>
					<div class="wtb-field wtb-store-row__featured"><span><?php esc_html_e( 'Featured image', 'bignall-recommendation-shelf' ); ?></span>
						<?php self::imageField( $n . '[featured_id]', (int) $store['featured_id'], __( 'None', 'bignall-recommendation-shelf' ) ); ?>
						<p class="description"><?php esc_html_e( 'A photo or banner for the top of the store’s page. The page still needs a description or a review.', 'bignall-recommendation-shelf' ); ?></p>
					</div>
					<?php
					self::textareaField( $n . '[description]', (string) $store['description'], __( 'Store description', 'bignall-recommendation-shelf' ), __( 'What this store is and what it sells. HTML is allowed.', 'bignall-recommendation-shelf' ), 4 );
					self::textareaField( $n . '[review]', (string) $store['review'], __( 'Store review', 'bignall-recommendation-shelf' ), __( 'What you think of this store. HTML is allowed.', 'bignall-recommendation-shelf' ), 6 );
					self::textareaField( $n . '[private_notes]', (string) $store['private_notes'], __( 'Private notes', 'bignall-recommendation-shelf' ), __( 'Just for you: never shown on your site. Included in the Move or back up file.', 'bignall-recommendation-shelf' ), 3 );
					?>
					<p class="wtb-store-row__actions"><button type="button" class="button-link button-link-delete wtb-store-row__remove"><?php esc_html_e( 'Remove this link source', 'bignall-recommendation-shelf' ); ?></button></p>
				</div>
			</details>
		</div>
		<?php
	}

	public static function render(): void {
		$s    = Settings::all();
		$name = Settings::OPTION;
		$flag = static function ( string $key, string $label ) use ( $s, $name ): void {
			printf(
				'<label><input type="checkbox" name="%s[%s]" value="1" %s /> %s</label><br>',
				esc_attr( $name ),
				esc_attr( $key ),
				checked( (int) $s[ $key ], 1, false ),
				esc_html( $label )
			);
		};
		?>
		<div class="wrap wtb-settings">
			<h1><?php esc_html_e( 'Recommendation Shelf: General Settings', 'bignall-recommendation-shelf' ); ?></h1>
			<?php settings_errors(); ?>
			<form method="post" action="options.php" id="wtb-settings-form">
				<?php
				settings_fields( Settings::GROUP );
				$tabs = ( new Tabs( 'wtb-settings-tabs', __( 'Settings sections', 'bignall-recommendation-shelf' ) ) )
			->tab(
				'wtb-web',
				__( 'Web address', 'bignall-recommendation-shelf' ),
				static function () use ( $s, $name, $flag ): void {
					?>
				<table class="form-table">
					<tr>
						<th><label for="bignall_rs_slug"><?php esc_html_e( 'URL slug', 'bignall-recommendation-shelf' ); ?></label></th>
						<td>
							<code><?php echo esc_html( trailingslashit( home_url() ) ); ?></code><input type="text" id="bignall_rs_slug" class="regular-text wtb-slug" name="<?php echo esc_attr( $name ); ?>[slug]" value="<?php echo esc_attr( (string) $s['slug'] ); ?>" /><code>/</code>
							<p class="description">
								<?php
								$base = trailingslashit( home_url() ) . Items::slug();
								echo esc_html(
									sprintf(
										/* translators: 1: list URL, 2: example item URL, 3: category URL */
										__( 'List page: %1$s/ · Items: %2$s/your-item/ · Categories: %3$s/category/name/. Changing this breaks links you’ve already shared.', 'bignall-recommendation-shelf' ),
										$base,
										$base,
										$base
									)
								);
								?>
							</p>
						</td>
					</tr>
					<tr>
						<th><label for="bignall_rs_moved_to"><?php esc_html_e( 'Moved to', 'bignall-recommendation-shelf' ); ?></label></th>
						<td>
							<input type="url" id="bignall_rs_moved_to" class="regular-text" placeholder="https://example.com/recommendations/" name="<?php echo esc_attr( $name ); ?>[moved_to]" value="<?php echo esc_attr( (string) $s['moved_to'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Only after moving Recommendation Shelf to another site (see the Move or back up tab): its list page address there. Visitors to item, list and category pages here are then sent to the same item there. Leave empty otherwise.', 'bignall-recommendation-shelf' ); ?></p>
						</td>
					</tr>
				</table>

					<?php
				}
			)
			->tab(
				'wtb-list',
				__( 'List page', 'bignall-recommendation-shelf' ),
				static function () use ( $s, $name, $flag ): void {
					?>
				<p class="description"><?php echo wp_kses_post( __( 'Used by the list page templates. In your own templates: <code>[bignall_rs_intro]</code>, <code>[bignall_rs_disclosure]</code> and <code>[bignall_rs_back]</code>.', 'bignall-recommendation-shelf' ) ); ?></p>
				<table class="form-table">
					<tr>
						<th><label for="bignall_rs_archive_title"><?php esc_html_e( 'Title', 'bignall-recommendation-shelf' ); ?></label></th>
						<td><input type="text" id="bignall_rs_archive_title" class="regular-text" name="<?php echo esc_attr( $name ); ?>[archive_title]" value="<?php echo esc_attr( (string) $s['archive_title'] ); ?>" placeholder="<?php esc_attr_e( 'Recommendations', 'bignall-recommendation-shelf' ); ?>" /></td>
					</tr>
					<tr>
						<th><label for="bignall_rs_archive_intro"><?php esc_html_e( 'Introduction', 'bignall-recommendation-shelf' ); ?></label></th>
						<td><textarea id="bignall_rs_archive_intro" class="large-text" rows="2" name="<?php echo esc_attr( $name ); ?>[archive_intro]"><?php echo esc_textarea( (string) $s['archive_intro'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Long lists', 'bignall-recommendation-shelf' ); ?></th>
						<td>
							<p class="description"><?php
								printf(
									/* translators: 1: link to the list paging download, 2: link to its instructions */
									esc_html__( 'Lots of items? %1$s to split the list into pages search engines can index, with a Show more button for visitors. %2$s.', 'bignall-recommendation-shelf' ),
									'<a href="https://github.com/bignall/bignall-recommendation-shelf/releases/latest/download/bignall-recommendation-shelf-list-paging.zip">' . esc_html__( 'Download the list paging snippet', 'bignall-recommendation-shelf' ) . '</a>',
									'<a href="https://bignall.github.io/bignall-recommendation-shelf/guide.html#paging">' . esc_html__( 'How to use it', 'bignall-recommendation-shelf' ) . '</a>'
								);
							?></p>
						</td>
					</tr>
					<tr>
						<th><label for="bignall_rs_disclosure"><?php esc_html_e( 'Disclosure', 'bignall-recommendation-shelf' ); ?></label></th>
						<td>
							<textarea id="bignall_rs_disclosure" class="large-text" rows="2" name="<?php echo esc_attr( $name ); ?>[disclosure]"><?php echo esc_textarea( (string) $s['disclosure'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Shown once at the top of the list page, followed by the extra disclosure of each link source that is switched on (such as Amazon’s).', 'bignall-recommendation-shelf' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="bignall_rs_disclosure_page"><?php esc_html_e( 'Disclosure page', 'bignall-recommendation-shelf' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( $name ) . '[disclosure_page]',
									'id'                => 'bignall_rs_disclosure_page',
									'selected'          => (int) $s['disclosure_page'],
									'show_option_none'  => esc_html__( 'None', 'bignall-recommendation-shelf' ),
									'option_none_value' => '0',
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'Adds a “Read the disclosure” link after the disclosure.', 'bignall-recommendation-shelf' ); ?></p>
						</td>
					</tr>
				</table>

					<?php
				}
			)
			->tab(
				'wtb-buy-box',
				__( 'Buy box', 'bignall-recommendation-shelf' ),
				static function () use ( $s, $name, $flag ): void {
					?>
				<table class="form-table">
					<tr>
						<th><label for="bignall_rs_heading"><?php esc_html_e( 'Heading', 'bignall-recommendation-shelf' ); ?></label></th>
						<td><input type="text" id="bignall_rs_heading" class="regular-text" name="<?php echo esc_attr( $name ); ?>[heading]" value="<?php echo esc_attr( (string) $s['heading'] ); ?>" /></td>
					</tr>
					<tr>
						<th><label for="bignall_rs_note"><?php esc_html_e( 'Disclosure note', 'bignall-recommendation-shelf' ); ?></label></th>
						<td>
							<textarea id="bignall_rs_note" class="large-text" rows="2" name="<?php echo esc_attr( $name ); ?>[note]"><?php echo esc_textarea( (string) $s['note'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Shown right under the buttons, only when at least one of them is an affiliate link.', 'bignall-recommendation-shelf' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Links', 'bignall-recommendation-shelf' ); ?></th>
						<td>
							<?php $flag( 'new_tab', __( 'Open links in a new tab', 'bignall-recommendation-shelf' ) ); ?>
							<p class="description"><?php esc_html_e( 'Links from affiliate link sources carry rel="sponsored nofollow", as Google asks.', 'bignall-recommendation-shelf' ); ?></p>
							<?php $flag( 'shorten_amazon', __( 'Shorten Amazon links', 'bignall-recommendation-shelf' ) ); ?>
							<p class="description"><?php esc_html_e( 'When an item is saved, Amazon product links are trimmed to amazon.com/dp/ASIN/?tag=yourtag, dropping the search tracking. The link’s own tag is kept, otherwise your Amazon tag from Link Sources is used. amzn.to and a.co links are followed to find the product.', 'bignall-recommendation-shelf' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Item pages', 'bignall-recommendation-shelf' ); ?></th>
						<td>
							<?php $flag( 'auto_append', __( 'Add the buy box after the content on each item’s page', 'bignall-recommendation-shelf' ) ); ?>
							<p class="description"><?php echo wp_kses_post( __( 'Turn off if your template places it with the <code>[bignall_rs_buttons]</code> shortcode or the Recommendation Shelf Buttons block.', 'bignall-recommendation-shelf' ) ); ?></p>
							<?php $flag( 'auto_review', __( 'Add the review after the full description on each item’s page', 'bignall-recommendation-shelf' ) ); ?>
							<p class="description"><?php echo wp_kses_post( __( 'Turn off if your template places it with the <code>[bignall_rs_review]</code> shortcode.', 'bignall-recommendation-shelf' ) ); ?></p>
							<?php $flag( 'auto_shared', __( 'Add the posts you’ve shared it in after the review on each item’s page', 'bignall-recommendation-shelf' ) ); ?>
							<p class="description"><?php echo wp_kses_post( __( 'Choose which ones in the item’s Shared tab. Turn off if your template places them with the <code>[bignall_rs_shared]</code> shortcode.', 'bignall-recommendation-shelf' ) ); ?></p>
						</td>
					</tr>
				</table>
					<?php
				}
			)
			->tab(
				'wtb-transfer',
				__( 'Move or back up', 'bignall-recommendation-shelf' ),
				static function (): void {
					TransferPage::render();
				}
			);
				// Only when an add-on isn't active yet; the box is empty otherwise.
				if ( array() !== AddOns::missing() ) {
					$tabs->tab(
						'wtb-add-ons',
						__( 'Add-ons', 'bignall-recommendation-shelf' ),
						static function (): void {
							AddOns::render();
						}
					);
				}
				if ( function_exists( 'todo_hub_add' ) ) {
					$tabs->tab(
						'wtb-todo',
						__( 'To-do', 'bignall-recommendation-shelf' ),
						static function () use ( $flag ): void {
							?>
							<table class="form-table">
								<tr>
									<th><?php esc_html_e( 'To-do list', 'bignall-recommendation-shelf' ); ?></th>
									<td>
										<?php $flag( 'todo_tasks', __( 'Add tasks to To-do Hub when items need attention', 'bignall-recommendation-shelf' ) ); ?>
										<p class="description"><?php esc_html_e( 'A task for each published item whose links don’t all show, and one for items waiting for review. They’re marked done when fixed. Checked when items are saved and once a day.', 'bignall-recommendation-shelf' ); ?></p>
									</td>
								</tr>
							</table>
							<?php
						}
					);
				}
				$tabs->tab(
					'wtb-uninstall',
					__( 'Uninstall', 'bignall-recommendation-shelf' ),
					static function () use ( $flag ): void {
						?>
						<table class="form-table">
							<tr>
								<th><?php esc_html_e( 'Uninstall', 'bignall-recommendation-shelf' ); ?></th>
								<td>
									<?php $flag( 'remove_data', __( 'Delete all items, their categories and these settings when the plugin is deleted', 'bignall-recommendation-shelf' ) ); ?>
									<p class="description"><?php esc_html_e( 'Turning the plugin off always keeps everything. Deleting it does too, unless you tick this box.', 'bignall-recommendation-shelf' ); ?></p>
								</td>
							</tr>
						</table>
						<?php
					},
					attention: (bool) $s['remove_data']
				);
				$tabs->footer(
				static function (): void {
					submit_button();
				}
			)
			->warnOnLeave()
			->render();
				?>
			</form>
			<?php TransferPage::form(); ?>
			<?php self::uninstallWarning(); ?>
		</div>
		<?php
	}

	/** Asked by uninstall-warning.js before saving with the uninstall box ticked. */
	private static function uninstallWarning(): void {
		$count = array_sum( array_map( 'intval', array_diff_key( (array) wp_count_posts( Items::POST_TYPE ), array( 'auto-draft' => 0 ) ) ) );
		?>
		<dialog id="wtb-uninstall-warning" class="wtb-warning" aria-labelledby="wtb-uninstall-warning-title" data-mark="<?php esc_attr_e( 'Deleting the plugin will delete your items', 'bignall-recommendation-shelf' ); ?>">
			<h2 id="wtb-uninstall-warning-title"><?php esc_html_e( 'Are you sure you want your items deleted?', 'bignall-recommendation-shelf' ); ?></h2>
			<p><?php esc_html_e( 'You ticked “Delete all items, their categories and these settings”. If you save this and later delete Recommendation Shelf from this site, you’ll lose:', 'bignall-recommendation-shelf' ); ?></p>
			<ul>
				<?php if ( $count ) : ?>
					<li>
						<?php
						/* translators: %s: number of items */
						echo esc_html( sprintf( _n( '%s item, with its descriptions, review, links and categories', 'All %s items, with their descriptions, reviews, links and categories', $count, 'bignall-recommendation-shelf' ), number_format_i18n( $count ) ) );
						?>
					</li>
				<?php endif; ?>
				<li><?php esc_html_e( 'Your link sources, with your affiliate tags, store descriptions and store reviews', 'bignall-recommendation-shelf' ); ?></li>
				<li><?php esc_html_e( 'Your settings', 'bignall-recommendation-shelf' ); ?></li>
			</ul>
			<p><strong><?php esc_html_e( 'Your item, list and store pages will be gone, and this can’t be undone.', 'bignall-recommendation-shelf' ); ?></strong></p>
			<p><?php esc_html_e( 'Nothing is deleted today, and turning the plugin off never deletes anything. To save a copy first, go back and use Export everything on the Move or back up tab.', 'bignall-recommendation-shelf' ); ?></p>
			<p class="wtb-warning__buttons">
				<button type="button" class="button button-primary" data-answer="keep" autofocus><?php esc_html_e( 'Keep my data', 'bignall-recommendation-shelf' ); ?></button>
				<button type="button" class="button wtb-warning__delete" data-answer="delete"><?php esc_html_e( 'Yes, delete it all with the plugin', 'bignall-recommendation-shelf' ); ?></button>
				<button type="button" class="button-link" data-answer="back"><?php esc_html_e( 'Go back', 'bignall-recommendation-shelf' ); ?></button>
			</p>
			<p class="description"><?php esc_html_e( '“Keep my data” unticks the box and saves your other changes. “Go back” saves nothing.', 'bignall-recommendation-shelf' ); ?></p>
		</dialog>
		<?php
	}

	public static function renderStores(): void {
		?>
		<div class="wrap wtb-settings">
			<h1><?php esc_html_e( 'Recommendation Shelf: Link Sources', 'bignall-recommendation-shelf' ); ?></h1>
			<?php
			settings_errors();
			/**
			 * Print something at the top of Link Sources, above the form.
			 */
			do_action( 'bignall_rs_link_sources_top' );
			?>
			<form method="post" action="options.php">
				<?php settings_fields( Stores::GROUP ); ?>

				<p class="description"><?php esc_html_e( 'A link source is a place your links go: a store, a marketplace, a maker’s own site. Click one to open it, and drag to set the order they’re offered in when adding a link to an item. A link only shows if it goes to one of its source’s domains (subdomains count). Leave Domains empty to accept any site.', 'bignall-recommendation-shelf' ); ?></p>
				<div class="wtb-logos">
					<p class="description"><?php
						printf(
							/* translators: %s: link to the logos download */
							esc_html__( 'Need button images? %s, unzip it, then add them here. Pick as many logos as you like at once: each goes to the link source it’s named after (amazon.png goes to Amazon).', 'bignall-recommendation-shelf' ),
							'<a href="https://github.com/bignall/bignall-recommendation-shelf/releases/latest/download/bignall-recommendation-shelf-store-logos.zip">' . esc_html__( 'Download the store logos', 'bignall-recommendation-shelf' ) . '</a>'
						);
					?></p>
					<p>
						<button type="button" class="button wtb-logos__upload"><?php esc_html_e( 'Add logos from your computer', 'bignall-recommendation-shelf' ); ?></button>
						<input type="file" class="wtb-logos__file" accept="image/png,image/jpeg,image/gif,image/webp" multiple hidden />
						<span class="wtb-logos__status" aria-live="polite"></span>
					</p>
				</div>
				<input type="hidden" name="<?php echo esc_attr( Stores::OPTION ); ?>[__keep]" value="" />
				<div class="wtb-stores__rows">
					<?php
					foreach ( Stores::all() as $i => $store ) {
						self::storeRow( (string) $i, $store );
					}
					?>
				</div>
				<p><button type="button" class="button wtb-stores__add" aria-expanded="false" aria-controls="wtb-store-picker"><?php esc_html_e( 'Add a link source', 'bignall-recommendation-shelf' ); ?></button></p>
				<div class="wtb-store-picker" id="wtb-store-picker" hidden>
					<p class="wtb-store-picker__title"><strong><?php esc_html_e( 'Which one?', 'bignall-recommendation-shelf' ); ?></strong> <?php esc_html_e( 'These come with their domains (and Amazon with its tag and disclosure) filled in.', 'bignall-recommendation-shelf' ); ?></p>
					<div class="wtb-store-picker__list">
						<?php foreach ( Stores::catalog() as $known ) : ?>
							<button type="button" class="button wtb-store-picker__store" data-store="<?php echo esc_attr( (string) $known['id'] ); ?>"><?php echo esc_html( (string) $known['name'] ); ?></button>
						<?php endforeach; ?>
						<button type="button" class="button button-primary wtb-store-picker__store" data-store=""><?php esc_html_e( 'Your own (fill it in)', 'bignall-recommendation-shelf' ); ?></button>
					</div>
					<p><button type="button" class="button-link wtb-store-picker__cancel"><?php esc_html_e( 'Cancel', 'bignall-recommendation-shelf' ); ?></button></p>
				</div>
				<template id="wtb-store-template"><?php self::storeRow( '__i__', Stores::blank(), true ); ?></template>

				<h2><?php esc_html_e( 'Default image', 'bignall-recommendation-shelf' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Default image', 'bignall-recommendation-shelf' ); ?></th>
						<td>
							<?php self::imageField( Stores::DEFAULT_IMAGE_OPTION, Stores::defaultImageId(), __( 'None: store name as text', 'bignall-recommendation-shelf' ) ); ?>
							<p class="description"><?php esc_html_e( 'Used for link sources without their own image, with the source’s name beside it. With no default image, those show as text buttons.', 'bignall-recommendation-shelf' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
