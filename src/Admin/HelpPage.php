<?php
/**
 * Recommendation Shelf → Help: answers to common questions, with links to the screens that fix
 * them, and what to include when asking for help.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS\Admin;

use BignallRS\App;
use BignallRS\Items;

final class HelpPage {

	public const SLUG = 'bignall-rs-help';

	public const FORUM = 'https://wordpress.org/support/plugin/bignall-recommendation-shelf/';

	private const GUIDE = 'https://bignall.github.io/bignall-recommendation-shelf/guide.html';

	/** What an answer may contain. */
	private const HTML = array(
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
		'span'   => array( 'class' => true ),
		'strong' => array(),
		'code'   => array(),
	);

	public static function init(): void {
		// Just before About, which is the last in the menu.
		add_action( 'admin_menu', array( self::class, 'menu' ), 98 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function url(): string {
		return admin_url( 'edit.php?post_type=' . Items::POST_TYPE . '&page=' . self::SLUG );
	}

	public static function menu(): void {
		add_submenu_page( 'edit.php?post_type=' . Items::POST_TYPE, __( 'Recommendation Shelf Help', 'bignall-recommendation-shelf' ), __( 'Help', 'bignall-recommendation-shelf' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	public static function assets( string $hook ): void {
		if ( Items::POST_TYPE . '_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'bignall-rs-help', App::url( 'assets/help.css' ), array(), App::version() );
		wp_enqueue_script( 'bignall-rs-help', App::url( 'assets/help.js' ), array(), App::version(), true );
		wp_localize_script(
			'bignall-rs-help',
			'bignallRsHelp',
			array(
				'copied' => __( 'Copied.', 'bignall-recommendation-shelf' ),
				'manual' => __( 'Selected. Press Ctrl+C (or ⌘C on a Mac) to copy.', 'bignall-recommendation-shelf' ),
			)
		);
	}

	public static function render(): void {
		?>
		<div class="wrap wtb-help">
			<h1><?php esc_html_e( 'Recommendation Shelf Help', 'bignall-recommendation-shelf' ); ?></h1>
			<hr class="wp-header-end" />
			<p class="wtb-help__lead">
				<?php
				echo wp_kses(
					sprintf(
						/* translators: 1: link to the guide, 2: link to the "Still stuck?" section */
						__( 'Click a question to see the answer. For step-by-step instructions, %1$s. If your question isn’t here, see %2$s', 'bignall-recommendation-shelf' ),
						self::out( self::GUIDE, __( 'read the guide', 'bignall-recommendation-shelf' ) ),
						'<a href="#wtb-help-stuck">' . esc_html__( 'Still stuck?', 'bignall-recommendation-shelf' ) . '</a>'
					),
					self::HTML
				);
				?>
			</p>
			<div class="wtb-help__groups">
				<?php foreach ( self::groups() as $title => $questions ) : ?>
					<section class="wtb-help__group">
						<h2><?php echo esc_html( $title ); ?></h2>
						<?php foreach ( $questions as $question => $paragraphs ) : ?>
							<details>
								<summary><?php echo esc_html( $question ); ?></summary>
								<div class="wtb-help__answer">
									<?php foreach ( $paragraphs as $paragraph ) : ?>
										<p><?php echo wp_kses( $paragraph, self::HTML ); ?></p>
									<?php endforeach; ?>
								</div>
							</details>
						<?php endforeach; ?>
					</section>
				<?php endforeach; ?>
			</div>
			<?php self::stuck(); ?>
		</div>
		<?php
	}

	/** @return array<string, array<string, list<string>>> Section title => question => the answer's paragraphs, as HTML. */
	private static function groups(): array {
		$items   = admin_url( 'edit.php?post_type=' . Items::POST_TYPE );
		$sources = self::to( SettingsPage::storesUrl(), __( 'Link Sources', 'bignall-recommendation-shelf' ) );
		$list    = (string) get_post_type_archive_link( Items::POST_TYPE );

		$groups = array(
			__( 'Getting started', 'bignall-recommendation-shelf' )  => array(
				__( 'What should I do first?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: link to the Setup Checklist */
					sprintf( __( 'Follow the %s. It takes you through each step and ticks them off as you go.', 'bignall-recommendation-shelf' ), self::to( SetupPage::url(), __( 'Setup Checklist', 'bignall-recommendation-shelf' ) ) ),
					/* translators: %s: Link Sources */
					sprintf( __( 'The short version: open %s and check the stores you link to. If you have an affiliate tag, enter it there.', 'bignall-recommendation-shelf' ), $sources ),
					/* translators: %s: add an item */
					sprintf( __( 'Then %s: give it a name, a photo, a short description and at least one link, and publish it.', 'bignall-recommendation-shelf' ), self::to( admin_url( 'post-new.php?post_type=' . Items::POST_TYPE ), __( 'add an item', 'bignall-recommendation-shelf' ) ) ),
				),
				__( 'Where do my items show on my site?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: address of the list page */
					sprintf( __( 'All your published items are on your list page: %s. Each one also has its own page.', 'bignall-recommendation-shelf' ), self::out( $list, $list ) ),
					__( 'To put the list in your site’s menu, add its address there as a custom link.', 'bignall-recommendation-shelf' ),
				),
				__( 'How do I put an item in a post or page?', 'bignall-recommendation-shelf' ) => array(
					__( 'Add the <strong>Recommendation Shelf item</strong> block and choose the item. It can show the whole card or just the buttons.', 'bignall-recommendation-shelf' ),
					__( 'Without the block editor, use a shortcode with the item’s slug, such as <code>[bignall_rs slug="item-name"]</code>. For a grid of items from one category, use <code>[bignall_rs_list category="category-slug"]</code>.', 'bignall-recommendation-shelf' ),
				),
				__( 'Do I need affiliate links?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: Link Sources */
					sprintf( __( 'No. An item can link to any site. For sources that don’t pay you, untick <strong>These are affiliate links</strong> in %s, and their links won’t get a tag or bring up the disclosure note.', 'bignall-recommendation-shelf' ), $sources ),
				),
			),
			__( 'Links and buttons', 'bignall-recommendation-shelf' ) => array(
				__( 'Why isn’t a store button showing?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: All Items */
					sprintf( __( 'Open the item from %s and look at its Links tab. Each link says <strong>Shows</strong> or <strong>Hidden</strong>, and why.', 'bignall-recommendation-shelf' ), self::to( $items, __( 'All Items', 'bignall-recommendation-shelf' ) ) ),
					__( 'The usual reasons: the link goes to a site that isn’t in that source’s domains, the source is switched off, the link was hidden on this item, or its cloaked link’s offer has ended.', 'bignall-recommendation-shelf' ),
				),
				__( 'It says my link “Doesn’t go to” the store. How do I fix that?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: Link Sources */
					sprintf( __( 'Each source lists the domains its links may go to, which catches links pasted in the wrong place. If your link is right, for example because it goes through an affiliate network, open the source in %s and add that domain.', 'bignall-recommendation-shelf' ), $sources ),
				),
				__( 'Why isn’t my affiliate tag being added?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: Link Sources */
					sprintf( __( 'Open the source in %s. <strong>These are affiliate links</strong> must be ticked, and both <strong>Tag parameter</strong> and <strong>Your tag</strong> filled in. For Amazon, the parameter is <code>tag</code>.', 'bignall-recommendation-shelf' ), $sources ),
					__( 'A link that already has a tag keeps it, and nothing is added to cloaked links.', 'bignall-recommendation-shelf' ),
				),
				__( 'Why did my Amazon link change when I saved?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: link to the Buy box settings */
					sprintf( __( 'Amazon product links are shortened to the part that matters, and your tag is kept. You can turn off <strong>Shorten Amazon links</strong> in %s.', 'bignall-recommendation-shelf' ), self::settings( 'wtb-buy-box', __( 'General Settings → Buy box', 'bignall-recommendation-shelf' ) ) ),
				),
				__( 'How do I change the order of the buttons?', 'bignall-recommendation-shelf' ) => array(
					__( 'Drag the links into order in the item’s Links tab. The order in Link Sources is only the order they’re offered in when you add a link.', 'bignall-recommendation-shelf' ),
				),
				__( 'Why isn’t the disclosure note showing?', 'bignall-recommendation-shelf' ) => array(
					/* translators: 1: link to the Buy box settings, 2: Link Sources */
					sprintf( __( 'It shows only when at least one of the item’s buttons is an affiliate link. Check that the <strong>Disclosure note</strong> isn’t empty in %1$s, and that <strong>These are affiliate links</strong> is ticked for the source in %2$s.', 'bignall-recommendation-shelf' ), self::settings( 'wtb-buy-box', __( 'General Settings → Buy box', 'bignall-recommendation-shelf' ) ), $sources ),
				),
			),
			__( 'Pages and display', 'bignall-recommendation-shelf' ) => array(
				__( 'Why do I get “Page not found” for my items or list?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: Settings → Permalinks */
					sprintf( __( 'Go to %s, choose anything except “Plain”, and click <strong>Save Changes</strong>, even if you didn’t change anything. That makes WordPress rebuild its page addresses.', 'bignall-recommendation-shelf' ), self::to( admin_url( 'options-permalink.php' ), __( 'Settings → Permalinks', 'bignall-recommendation-shelf' ) ) ),
					__( 'If it’s one item, check that it’s published.', 'bignall-recommendation-shelf' ),
				),
				__( 'Why do the buttons or the review show twice on an item’s page?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: link to the Buy box settings */
					sprintf( __( 'Your theme’s template already places them, and Recommendation Shelf adds them too. Under <strong>Item pages</strong> in %s, untick the one that’s doubled.', 'bignall-recommendation-shelf' ), self::settings( 'wtb-buy-box', __( 'General Settings → Buy box', 'bignall-recommendation-shelf' ) ) ),
				),
				__( 'How do I change the title or introduction of the list page?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: link to the List page settings */
					sprintf( __( 'Both are in %s. If they don’t change on your site, your theme or page builder has its own template for that page, so edit them there.', 'bignall-recommendation-shelf' ), self::settings( 'wtb-list', __( 'General Settings → List page', 'bignall-recommendation-shelf' ) ) ),
				),
				__( 'Why doesn’t a store have its own page?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: Link Sources */
					sprintf( __( 'A store gets a page once it has a description or a review. Add one in %s, and make sure <strong>Show links from this source</strong> is ticked. The page’s address then shows under <strong>Store page</strong>.', 'bignall-recommendation-shelf' ), $sources ),
				),
				__( 'I changed something. Why does my site still look the same?', 'bignall-recommendation-shelf' ) => array(
					__( 'Usually a saved copy of the page is being shown. Clear the cache in your caching plugin or your web host’s tools, then reload the page.', 'bignall-recommendation-shelf' ),
				),
				__( 'My list is getting long. Can I split it into pages?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: link to the instructions */
					sprintf( __( 'Yes, with a free snippet that adds pages and a Show more button. %s.', 'bignall-recommendation-shelf' ), self::out( self::GUIDE . '#paging', __( 'See how to add it', 'bignall-recommendation-shelf' ) ) ),
				),
			),
			__( 'Updating, moving and removing', 'bignall-recommendation-shelf' ) => array(
				__( 'How do I back up my items?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: link to the Move or back up settings */
					sprintf( __( 'Use <strong>Export everything</strong> in %s. You get one file with your items, images, categories, link sources and settings.', 'bignall-recommendation-shelf' ), self::settings( 'wtb-transfer', __( 'General Settings → Move or back up', 'bignall-recommendation-shelf' ) ) ),
				),
				__( 'How do I move everything to another site?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: link to the instructions */
					sprintf( __( 'Export on the old site and import the file on the new one. Your old item addresses can then send visitors to the new site. %s.', 'bignall-recommendation-shelf' ), self::out( self::GUIDE . '#moving', __( 'Follow the steps', 'bignall-recommendation-shelf' ) ) ),
				),
				__( 'Will I lose my items if I deactivate or delete the plugin?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: link to the To-do and uninstall settings */
					sprintf( __( 'No. They’re kept, and come back when you install it again. They’re only deleted if you delete the plugin after ticking <strong>Delete all items, their categories and these settings</strong> in %s.', 'bignall-recommendation-shelf' ), self::settings( 'wtb-more', __( 'General Settings → To-do and uninstall', 'bignall-recommendation-shelf' ) ) ),
				),
				__( 'I changed the URL slug and my old links stopped working. What now?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: link to the Web address settings */
					sprintf( __( 'Every item’s address includes the slug. Put the old one back in %s and the old links work again.', 'bignall-recommendation-shelf' ), self::settings( 'wtb-web', __( 'General Settings → Web address', 'bignall-recommendation-shelf' ) ) ),
				),
			),
		);

		if ( defined( 'BIGNALL_RS_AFFILIATE_TOOLS_FILE' ) ) {
			$groups[ __( 'Affiliate Tools', 'bignall-recommendation-shelf' ) ] = array(
				__( 'What does Write with AI cost?', 'bignall-recommendation-shelf' ) => array(
					__( 'The plugin is free. The writing uses your own Anthropic API key, and Anthropic bills you for what you use. It reads the linked pages first, so each use may cost several cents or more.', 'bignall-recommendation-shelf' ),
				),
				__( 'Why won’t the browser extension connect?', 'bignall-recommendation-shelf' ) => array(
					/* translators: %s: Users → Profile */
					sprintf( __( 'It needs your site’s address, your WordPress user name, and an Application Password from %s, not the password you log in with. Your site’s address must start with https.', 'bignall-recommendation-shelf' ), self::to( admin_url( 'profile.php#application-passwords-section' ), __( 'Users → Profile', 'bignall-recommendation-shelf' ) ) ),
					__( 'Some web hosts check visitors for robots and block the extension. Open your site in a browser tab, wait until it shows, then try again.', 'bignall-recommendation-shelf' ),
				),
			);
		}
		return $groups;
	}

	/** Where to ask, and the details to include. */
	private static function stuck(): void {
		?>
		<section class="wtb-help__stuck" id="wtb-help-stuck" aria-labelledby="wtb-help-stuck-title">
			<div>
				<h2 id="wtb-help-stuck-title"><?php esc_html_e( 'Still stuck?', 'bignall-recommendation-shelf' ); ?></h2>
				<p><?php esc_html_e( 'Ask in the support forum. Say what you expected, what happened instead, and which page it’s on, and include these details about your site.', 'bignall-recommendation-shelf' ); ?></p>
				<p><?php esc_html_e( 'The forum is public, so don’t post passwords, API keys or anything private.', 'bignall-recommendation-shelf' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( self::FORUM ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ask in the support forum', 'bignall-recommendation-shelf' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'bignall-recommendation-shelf' ); ?></span></a></p>
			</div>
			<div>
				<label for="wtb-help-details"><?php esc_html_e( 'Details to include', 'bignall-recommendation-shelf' ); ?></label>
				<textarea id="wtb-help-details" rows="7" readonly><?php echo esc_textarea( self::details() ); ?></textarea>
				<p><button type="button" class="button" id="wtb-help-copy"><?php esc_html_e( 'Copy details', 'bignall-recommendation-shelf' ); ?></button> <span id="wtb-help-copied" role="status"></span></p>
			</div>
		</section>
		<?php
	}

	/** Versions and the theme. In English, for the forum, and without the site's address. */
	private static function details(): string {
		$theme = wp_get_theme();
		$lines = array(
			'Recommendation Shelf: ' . App::version(),
			'WordPress: ' . get_bloginfo( 'version' ),
			'PHP: ' . PHP_VERSION,
			'Theme: ' . $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
			'Permalinks: ' . ( '' === (string) get_option( 'permalink_structure' ) ? 'Plain' : 'OK' ),
		);
		$ours  = array( AddOns::AFFILIATE_TOOLS, AddOns::TEMPLATES, 'bignall-offer-links/bignall-offer-links.php', 'todo-hub/todo-hub.php' );
		$names = array_map( 'basename', $ours );
		foreach ( get_plugins() as $file => $plugin ) {
			if ( in_array( basename( $file ), $names, true ) && is_plugin_active( $file ) ) {
				$lines[] = $plugin['Name'] . ': ' . $plugin['Version'];
			}
		}
		return implode( "\n", $lines );
	}

	/** A link to another admin screen. */
	private static function to( string $url, string $text ): string {
		return '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
	}

	/** A link to a tab of General Settings. */
	private static function settings( string $tab, string $text ): string {
		return self::to( SettingsPage::url() . '#' . $tab, $text );
	}

	/** A link that opens in a new tab. */
	private static function out( string $url, string $text ): string {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'bignall-recommendation-shelf' ) . '</span></a>';
	}
}
