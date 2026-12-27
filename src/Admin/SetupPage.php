<?php
/**
 * Recommendation Shelf → Setup Checklist: what's left to set up, with progress in the menu.
 *
 * Steps tick themselves when they're done. Those that can also be done some other way, or that
 * aren't for everyone, can be ticked by hand. Once every step is ticked, or when the owner hides
 * it, the checklist leaves the menu; Help and About still link to it.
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

final class SetupPage {

	public const SLUG = 'bignall-rs-setup';

	/** Steps ticked by hand, whether it's hidden or has been opened, and the last count of steps done. */
	public const OPTION = 'bignall_rs_setup';

	private const ACTION = 'bignall_rs_setup';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 97 );
		add_action( 'admin_head', array( self::class, 'menuProgress' ) );
		add_action( 'adminmenu', array( self::class, 'moveFirst' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle' ) );
		add_action( 'admin_notices', array( self::class, 'notice' ) );
	}

	public static function url(): string {
		return admin_url( self::parent() . '&page=' . self::SLUG );
	}

	private static function parent(): string {
		return 'edit.php?post_type=' . Items::POST_TYPE;
	}

	/** @return array{done: list<string>, hidden: bool, seen: bool, progress: list<int>} */
	private static function state(): array {
		$state = get_option( self::OPTION, array() );
		$state = is_array( $state ) ? $state : array();
		return array(
			'done'     => array_values( array_map( 'strval', (array) ( $state['done'] ?? array() ) ) ),
			'hidden'   => ! empty( $state['hidden'] ),
			'seen'     => ! empty( $state['seen'] ),
			'progress' => array_values( array_map( 'intval', (array) ( $state['progress'] ?? array() ) ) ),
		);
	}

	/** @param array{done: list<string>, hidden: bool, seen: bool, progress: list<int>} $state */
	private static function save( array $state ): void {
		update_option( self::OPTION, $state, false );
	}

	public static function menu(): void {
		add_submenu_page( self::parent(), __( 'Recommendation Shelf Setup Checklist', 'bignall-recommendation-shelf' ), __( 'Setup Checklist', 'bignall-recommendation-shelf' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	private static function isCurrent(): bool {
		$screen = get_current_screen();
		return null !== $screen && Items::POST_TYPE . '_page_' . self::SLUG === $screen->id;
	}

	/**
	 * Just before the menu is printed: add the progress bar, or take the checklist out of the menu
	 * when it's finished or hidden. (Taking it out any earlier would stop the page from opening.)
	 */
	public static function menuProgress(): void {
		global $submenu;
		if ( ! current_user_can( 'manage_options' ) || empty( $submenu[ self::parent() ] ) ) {
			return;
		}
		$state = self::state();
		if ( ! $state['hidden'] ) {
			// Only counted afresh on our own screens, so other screens don't pay for it.
			if ( 2 !== count( $state['progress'] ) || Footer::isOurs() ) {
				$progress = self::progress( self::groups() );
				if ( $progress !== $state['progress'] ) {
					$state['progress'] = $progress;
					self::save( $state );
				}
			}
			list( $done, $total ) = $state['progress'];
			if ( $done < $total || self::isCurrent() ) {
				foreach ( $submenu[ self::parent() ] as $i => $item ) {
					if ( self::SLUG === $item[2] ) {
						$submenu[ self::parent() ][ $i ][0] .= self::bar( $done, $total ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- no other way to update a menu title.
					}
				}
				return;
			}
		}
		remove_submenu_page( self::parent(), self::SLUG );
	}

	/** Steps done as a bar, and in words for screen readers. */
	private static function bar( int $done, int $total ): string {
		return sprintf(
			'<span class="wtb-setup-bar" aria-hidden="true"><span style="width:%1$d%%"></span></span><span class="screen-reader-text"> %2$s</span>',
			$total > 0 ? (int) round( 100 * $done / $total ) : 0,
			esc_html( self::count( $done, $total ) )
		);
	}

	private static function count( int $done, int $total ): string {
		/* translators: 1: number of steps done, 2: number of steps */
		return sprintf( __( '%1$s of %2$s done', 'bignall-recommendation-shelf' ), number_format_i18n( $done ), number_format_i18n( $total ) );
	}

	/**
	 * Right after the menu is printed: move the checklist to the top of ours. Registering it first
	 * would also make "Recommendation Shelf" itself open the checklist instead of the items.
	 */
	public static function moveFirst(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_print_inline_script_tag(
			'(function(){var a=document.querySelector(\'#adminmenu .wp-submenu a[href$="page=' . self::SLUG . '"]\');if(!a){return;}'
			. 'var li=a.parentNode,ul=li.parentNode,head=ul.querySelector(".wp-submenu-head");ul.insertBefore(li,head?head.nextSibling:ul.firstChild);})();'
		);
	}

	public static function assets( string $hook ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// The menu, on every screen.
		wp_register_style( 'bignall-rs-setup-menu', false, array(), App::version() );
		wp_enqueue_style( 'bignall-rs-setup-menu' );
		wp_add_inline_style(
			'bignall-rs-setup-menu',
			'#adminmenu .wtb-setup-bar{display:block;height:4px;margin:7px 0 3px;border-radius:2px;background:rgba(140,143,148,.4);overflow:hidden}'
			. '#adminmenu .wtb-setup-bar span{display:block;height:100%;border-radius:2px;background:#4ab866}'
		);
		if ( Items::POST_TYPE . '_page_' . self::SLUG === $hook ) {
			// About's styles too, for "Made with ♥" at the bottom.
			wp_enqueue_style( 'bignall-rs-about', App::url( 'assets/about.css' ), array(), App::version() );
			wp_enqueue_style( 'bignall-rs-setup', App::url( 'assets/setup.css' ), array( 'dashicons' ), App::version() );
		}
	}

	/**
	 * The steps, in groups. "manual" is the text of the link that ticks a step by hand, or '' for
	 * steps that can only tick themselves.
	 *
	 * @return array<string, list<array{key: string, title: string, text: string, done: bool, ticked: bool, optional: bool, url: string, button: string, manual: string}>>
	 */
	private static function groups(): array {
		$ticked  = self::state()['done'];
		$other   = __( 'I’ve done this another way', 'bignall-recommendation-shelf' );
		$skip    = __( 'Skip this', 'bignall-recommendation-shelf' );
		$sources = SettingsPage::storesUrl();
		$new     = admin_url( 'post-new.php?post_type=' . Items::POST_TYPE );
		$latest  = self::published();
		$edit    = $latest ? admin_url( 'post.php?post=' . $latest . '&action=edit' ) : $new;
		$s       = Settings::all();
		$default = Settings::defaults();
		$stores  = Stores::all();
		$enabled = Stores::enabled();

		$step = static function ( string $key, string $title, string $text, bool $done, string $url, string $button, string $manual = '', bool $optional = false ) use ( $ticked ): array {
			return array(
				'key'      => $key,
				'title'    => $title,
				'text'     => $text,
				'done'     => $done,
				'ticked'   => ! $done && '' !== $manual && in_array( $key, $ticked, true ),
				'optional' => $optional,
				'url'      => $url,
				'button'   => $button,
				'manual'   => $manual,
			);
		};

		return array(
			__( 'Get your shelf ready', 'bignall-recommendation-shelf' ) => array(
				$step(
					'permalinks',
					__( 'Turn on readable page addresses', 'bignall-recommendation-shelf' ),
					__( 'Your items and list page need them. In WordPress’s Permalinks settings, choose anything except “Plain”.', 'bignall-recommendation-shelf' ),
					'' !== (string) get_option( 'permalink_structure' ),
					admin_url( 'options-permalink.php' ),
					__( 'Open Permalinks', 'bignall-recommendation-shelf' )
				),
				$step(
					'sources',
					__( 'Choose your link sources', 'bignall-recommendation-shelf' ),
					__( 'These are the stores and sites your links go to. Add yours, and remove any you don’t use.', 'bignall-recommendation-shelf' ),
					array_map( static fn ( array $d ): array => array_merge( Stores::blank(), $d ), Stores::defaults() ) != $stores, // phpcs:ignore Universal.Operators.StrictComparisons -- saving can turn numbers into text.
					$sources,
					__( 'Open Link Sources', 'bignall-recommendation-shelf' ),
					__( 'They’re fine as they are', 'bignall-recommendation-shelf' )
				),
				$step(
					'tag',
					__( 'Add your affiliate tag', 'bignall-recommendation-shelf' ),
					__( 'If a store pays you for sales, enter your tag once and it’s added to your links there. Skip this if you don’t use affiliate links.', 'bignall-recommendation-shelf' ),
					array() !== array_filter( $enabled, static fn ( array $store ): bool => ! empty( $store['affiliate'] ) && '' !== (string) $store['tag_value'] ),
					$sources,
					__( 'Add your tag', 'bignall-recommendation-shelf' ),
					$skip,
					true
				),
				$step(
					'disclosure',
					__( 'Check your disclosure', 'bignall-recommendation-shelf' ),
					__( 'It tells readers that you may earn from some links. Change the wording if you like, and choose your disclosure page if you have one.', 'bignall-recommendation-shelf' ),
					(int) $s['disclosure_page'] > 0 || $s['disclosure'] !== $default['disclosure'] || $s['note'] !== $default['note'],
					SettingsPage::url() . '#wtb-list',
					__( 'Check the wording', 'bignall-recommendation-shelf' ),
					__( 'It’s fine as it is', 'bignall-recommendation-shelf' )
				),
			),
			__( 'Add your first recommendation', 'bignall-recommendation-shelf' ) => array(
				$step(
					'item',
					__( 'Publish an item', 'bignall-recommendation-shelf' ),
					__( 'Something you’d tell a friend about. A name and a sentence or two are enough to start.', 'bignall-recommendation-shelf' ),
					$latest > 0,
					$new,
					__( 'Add an item', 'bignall-recommendation-shelf' )
				),
				$step(
					'photo',
					__( 'Give it a photo', 'bignall-recommendation-shelf' ),
					__( 'Set the item’s featured image. It shows on the list page and on the item’s own page.', 'bignall-recommendation-shelf' ),
					self::published( '_thumbnail_id' ) > 0,
					$edit,
					__( 'Add a photo', 'bignall-recommendation-shelf' )
				),
				$step(
					'link',
					__( 'Link to where people can get it', 'bignall-recommendation-shelf' ),
					__( 'On the item’s Links tab, choose a store and paste the link. It becomes a button.', 'bignall-recommendation-shelf' ),
					self::published( Items::META ) > 0,
					$edit,
					__( 'Add a link', 'bignall-recommendation-shelf' )
				),
			),
			__( 'Show it to your readers', 'bignall-recommendation-shelf' ) => array(
				$step(
					'intro',
					__( 'Introduce your list page', 'bignall-recommendation-shelf' ),
					__( 'All your items are listed on one page. Give it a title or a short introduction of your own.', 'bignall-recommendation-shelf' ),
					'' !== (string) $s['archive_title'] || '' !== (string) $s['archive_intro'],
					SettingsPage::url() . '#wtb-list',
					__( 'Write an introduction', 'bignall-recommendation-shelf' ),
					$other
				),
				$step(
					'menu',
					__( 'Link to your list page', 'bignall-recommendation-shelf' ),
					sprintf(
						/* translators: %s: address of the list page */
						__( 'Add %s to your site’s menu, so people can find it.', 'bignall-recommendation-shelf' ),
						(string) get_post_type_archive_link( Items::POST_TYPE )
					),
					self::isLinked(),
					wp_is_block_theme() ? admin_url( 'site-editor.php' ) : admin_url( 'nav-menus.php' ),
					wp_is_block_theme() ? __( 'Open the Site Editor', 'bignall-recommendation-shelf' ) : __( 'Open Menus', 'bignall-recommendation-shelf' ),
					$other
				),
				$step(
					'store-page',
					__( 'Give a store its own page', 'bignall-recommendation-shelf' ),
					__( 'Add a description or a review to a link source, and it gets a page with everything you recommend from it.', 'bignall-recommendation-shelf' ),
					array() !== array_filter( $stores, array( StorePages::class, 'hasPage' ) ),
					$sources,
					__( 'Describe a store', 'bignall-recommendation-shelf' ),
					$skip,
					true
				),
			),
		);
	}

	/** The newest published item, or the newest with this post meta. 0 for none. */
	private static function published( string $meta_key = '' ): int {
		$args = array(
			'post_type'        => Items::POST_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams -- a setup check, whatever filters the lists.
		);
		if ( '' !== $meta_key ) {
			$args['meta_key']     = $meta_key; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one row, on our own screens.
			$args['meta_compare'] = 'EXISTS';
		}
		$ids = get_posts( $args );
		return (int) ( $ids[0] ?? 0 );
	}

	/** Whether a menu, page, template or reusable block links to the list page. */
	private static function isLinked(): bool {
		global $wpdb;
		$path = '%' . $wpdb->esc_like( '/' . Items::slug() );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- a search WordPress has no function for.
		$in_menu = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'nav_menu_item' AND p.post_status = 'publish'
				WHERE ( m.meta_key = '_menu_item_url' AND ( m.meta_value LIKE %s OR m.meta_value LIKE %s ) ) OR ( m.meta_key = '_menu_item_object' AND m.meta_value = %s ) LIMIT 1",
				$path,
				$path . '/',
				Items::POST_TYPE
			)
		);
		if ( $in_menu ) {
			return true;
		}
		// Not the item and list templates themselves: they link back to the list.
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ( 'wp_navigation', 'wp_template', 'wp_template_part', 'wp_block', 'page' )
				AND post_name NOT LIKE %s AND ( post_content LIKE %s OR post_content LIKE %s ) LIMIT 1",
				'%' . $wpdb->esc_like( 'bignall_rs' ) . '%',
				$path . '"%',
				$path . '/"%'
			)
		);
		// phpcs:enable
	}

	/**
	 * @param array<string, list<array<string, mixed>>> $groups
	 * @return array{0: int, 1: int} Steps done or ticked, and all steps.
	 */
	private static function progress( array $groups ): array {
		$steps = array_merge( ...array_values( $groups ) );
		return array( count( array_filter( $steps, array( self::class, 'isDone' ) ) ), count( $steps ) );
	}

	/** @param array<string, mixed> $step */
	private static function isDone( array $step ): bool {
		return $step['done'] || $step['ticked'];
	}

	public static function render(): void {
		$state = self::state();
		if ( ! $state['seen'] ) {
			$state['seen'] = true;
			self::save( $state );
		}
		$groups               = self::groups();
		list( $done, $total ) = self::progress( $groups );
		?>
		<div class="wrap wtb-about wtb-setup">
			<header class="wtb-setup__top">
				<img src="<?php echo esc_url( App::url( 'assets/img/shelf.svg' ) ); ?>" alt="" width="64" height="64" />
				<div>
					<h1><?php esc_html_e( 'Recommendation Shelf Setup Checklist', 'bignall-recommendation-shelf' ); ?></h1>
					<p>
						<?php
						echo esc_html(
							$done < $total
								? __( 'Steps tick themselves as you finish them. Do them in any order.', 'bignall-recommendation-shelf' )
								: __( 'You’re all set! This checklist now leaves the menu. You can open it again from Help or About.', 'bignall-recommendation-shelf' )
						);
						?>
					</p>
				</div>
			</header>
			<hr class="wp-header-end" />
			<div class="wtb-setup__progress">
				<span class="wtb-setup__track" aria-hidden="true"><span style="width:<?php echo esc_attr( (string) (int) round( 100 * $done / $total ) ); ?>%"></span></span>
				<strong><?php echo esc_html( self::count( $done, $total ) ); ?></strong>
			</div>

			<?php
			foreach ( $groups as $title => $steps ) {
				self::group( $title, $steps );
			}
			self::plugins();
			?>

			<?php if ( $done < $total ) : ?>
				<p class="wtb-setup__hide">
					<?php if ( $state['hidden'] ) : ?>
						<a href="<?php echo esc_url( self::actionUrl( 'show' ) ); ?>"><?php esc_html_e( 'Show this checklist in the menu', 'bignall-recommendation-shelf' ); ?></a>
					<?php else : ?>
						<a href="<?php echo esc_url( self::actionUrl( 'hide' ) ); ?>"><?php esc_html_e( 'Hide this checklist from the menu', 'bignall-recommendation-shelf' ); ?></a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
			<?php AboutPage::madeBy(); ?>
		</div>
		<?php
	}

	/** @param list<array{key: string, title: string, text: string, done: bool, ticked: bool, optional: bool, url: string, button: string, manual: string}> $steps */
	private static function group( string $title, array $steps ): void {
		$complete = count( $steps ) === count( array_filter( $steps, array( self::class, 'isDone' ) ) );
		?>
		<details class="wtb-setup__card"<?php echo $complete ? '' : ' open'; ?>>
			<summary>
				<h2><?php echo esc_html( $title ); ?></h2>
				<span class="wtb-setup__pill<?php echo $complete ? ' wtb-setup__pill--done' : ''; ?>"><?php echo esc_html( $complete ? __( 'Complete', 'bignall-recommendation-shelf' ) : __( 'Incomplete', 'bignall-recommendation-shelf' ) ); ?></span>
			</summary>
			<ul class="wtb-setup__steps">
				<?php foreach ( $steps as $step ) : ?>
					<li>
						<span class="wtb-setup__mark<?php echo self::isDone( $step ) ? ' wtb-setup__mark--done dashicons dashicons-yes' : ''; ?>" aria-hidden="true"></span>
						<div class="wtb-setup__text">
							<h3>
								<?php echo esc_html( $step['title'] ); ?>
								<?php if ( $step['optional'] ) : ?>
									<span class="wtb-setup__optional"><?php esc_html_e( '(optional)', 'bignall-recommendation-shelf' ); ?></span>
								<?php endif; ?>
								<?php if ( self::isDone( $step ) ) : ?>
									<span class="screen-reader-text"><?php esc_html_e( '(done)', 'bignall-recommendation-shelf' ); ?></span>
								<?php endif; ?>
							</h3>
							<p><?php echo esc_html( $step['text'] ); ?></p>
						</div>
						<?php if ( ! $step['done'] ) : ?>
							<div class="wtb-setup__do">
								<?php if ( $step['ticked'] ) : ?>
									<a href="<?php echo esc_url( self::actionUrl( 'untick', $step['key'] ) ); ?>"><?php esc_html_e( 'Untick', 'bignall-recommendation-shelf' ); ?><span class="screen-reader-text"> <?php echo esc_html( $step['title'] ); ?></span></a>
								<?php else : ?>
									<a class="button" href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['button'] ); ?></a>
									<?php if ( '' !== $step['manual'] ) : ?>
										<a href="<?php echo esc_url( self::actionUrl( 'tick', $step['key'] ) ); ?>"><?php echo esc_html( $step['manual'] ); ?><span class="screen-reader-text"> <?php echo esc_html( $step['title'] ); ?></span></a>
									<?php endif; ?>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</details>
		<?php
	}

	/** The free plugins that work with this one. They don't count towards being set up. */
	private static function plugins(): void {
		$cards = array_merge(
			array(
				array(
					'name'  => __( 'Affiliate Tools', 'bignall-recommendation-shelf' ),
					'about' => __( 'First drafts written with AI, your WarriorPlus and JVZoo offers turned into items, and an email when a link stops working.', 'bignall-recommendation-shelf' ),
					'url'   => AddOns::all()[ AddOns::AFFILIATE_TOOLS ]['url'],
					'repo'  => 'bignall-recommendation-shelf-affiliate-tools',
				),
			),
			AboutPage::companions()
		);
		?>
		<details class="wtb-setup__card" open>
			<summary>
				<h2><?php esc_html_e( 'Do more with free plugins', 'bignall-recommendation-shelf' ); ?></h2>
				<span class="wtb-setup__note"><?php esc_html_e( 'Only if you want them. They don’t count towards your progress.', 'bignall-recommendation-shelf' ); ?></span>
			</summary>
			<ul class="wtb-setup__plugins">
				<?php foreach ( $cards as $card ) : ?>
					<?php $state = AboutPage::pluginState( $card['repo'] . '.php' ); ?>
					<li>
						<h3><?php echo esc_html( $card['name'] ); ?></h3>
						<p><?php echo esc_html( $card['about'] ); ?></p>
						<p class="wtb-setup__links">
							<?php
							if ( 'active' === $state['status'] ) {
								echo '<span class="wtb-about__status--active">' . esc_html__( 'Active', 'bignall-recommendation-shelf' ) . '</span> ';
							} elseif ( 'inactive' === $state['status'] ) {
								echo AboutPage::activateButton( $state['file'], $card['name'], '' ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in activateButton().
							} else {
								echo AboutPage::anchor( AboutPage::releaseUrl( $card['repo'] ), __( 'Download', 'bignall-recommendation-shelf' ), '', $card['name'] ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in anchor().
							}
							echo AboutPage::anchor( $card['url'], __( 'Learn more', 'bignall-recommendation-shelf' ), '', $card['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in anchor().
							?>
						</p>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php AboutPage::howToInstall(); ?>
		</details>
		<?php
	}

	private static function actionUrl( string $change, string $step = '' ): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'change' => $change,
					'step'   => $step,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
	}

	/** Tick or untick a step, or hide or show the checklist. */
	public static function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'bignall-recommendation-shelf' ), 403 );
		}
		check_admin_referer( self::ACTION );
		$change = isset( $_GET['change'] ) ? sanitize_key( wp_unslash( $_GET['change'] ) ) : '';
		$step   = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '';
		$state  = self::state();
		if ( 'tick' === $change && in_array( $step, array_column( array_merge( ...array_values( self::groups() ) ), 'key' ), true ) ) {
			$state['done'] = array_values( array_unique( array_merge( $state['done'], array( $step ) ) ) );
		} elseif ( 'untick' === $change ) {
			$state['done'] = array_values( array_diff( $state['done'], array( $step ) ) );
		} elseif ( 'hide' === $change || 'show' === $change ) {
			$state['hidden'] = 'hide' === $change;
		}
		self::save( $state );
		wp_safe_redirect( self::url() );
		exit;
	}

	/** On a new site, a notice that leads to the checklist, until it's been opened. */
	public static function notice(): void {
		$screen = get_current_screen();
		if ( null === $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$state = self::state();
		if ( $state['seen'] || $state['hidden'] || self::published() > 0 ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a> &nbsp;<a href="%5$s">%6$s</a></p></div>',
			esc_html__( 'Recommendation Shelf is ready to set up.', 'bignall-recommendation-shelf' ),
			esc_html__( 'A short checklist takes you from here to your first recommendation.', 'bignall-recommendation-shelf' ),
			esc_url( self::url() ),
			esc_html__( 'Open the checklist', 'bignall-recommendation-shelf' ),
			esc_url( self::actionUrl( 'hide' ) ),
			esc_html__( 'No thanks', 'bignall-recommendation-shelf' )
		);
	}
}
