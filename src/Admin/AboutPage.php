<?php
/**
 * Recommendation Shelf → About: a welcome, registration and support, the free add-ons and plugins
 * that work with it, and what else RB Creative Solutions makes.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS\Admin;

use BignallRS\App;
use BignallRS\Bootstrap;
use BignallRS\Items;

final class AboutPage {

	public const SLUG = 'bignall-rs-about';

	private const SITE = 'https://rbcreativesolutions.net/';

	private const GUIDE = 'https://bignall.github.io/bignall-recommendation-shelf/guide.html';

	public static function init(): void {
		// After the add-ons' pages, so it's the last in the menu.
		add_action( 'admin_menu', array( self::class, 'menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_filter( 'admin_footer_text', array( self::class, 'footerText' ), 20 );
		add_filter( 'update_footer', array( self::class, 'footerVersion' ), 20 );
	}

	public static function url(): string {
		return admin_url( 'edit.php?post_type=' . Items::POST_TYPE . '&page=' . self::SLUG );
	}

	public static function menu(): void {
		add_submenu_page( 'edit.php?post_type=' . Items::POST_TYPE, __( 'About Recommendation Shelf', 'bignall-recommendation-shelf' ), __( 'About', 'bignall-recommendation-shelf' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	public static function assets( string $hook ): void {
		if ( Items::POST_TYPE . '_page_' . self::SLUG === $hook ) {
			wp_enqueue_style( 'bignall-rs-about', App::url( 'assets/about.css' ), array(), App::version() );
		}
	}

	public static function render(): void {
		?>
		<div class="wrap wtb-about">
			<header class="wtb-about__top">
				<div>
					<h1>
						<?php
						/* translators: %s: version number */
						echo esc_html( sprintf( __( 'Recommendation Shelf %s', 'bignall-recommendation-shelf' ), App::version() ) );
						?>
					</h1>
					<p class="wtb-about__lead"><?php esc_html_e( 'Thank you for choosing Recommendation Shelf! I hope it makes sharing the things you love quick and easy, with your links and disclosures kept in order for you.', 'bignall-recommendation-shelf' ); ?></p>
					<p class="wtb-about__actions">
						<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Items::POST_TYPE ) ); ?>"><?php esc_html_e( 'Add an item', 'bignall-recommendation-shelf' ); ?></a>
						<a class="button" href="<?php echo esc_url( SettingsPage::storesUrl() ); ?>"><?php esc_html_e( 'Set up link sources', 'bignall-recommendation-shelf' ); ?></a>
						<?php self::link( self::GUIDE, __( 'Read the guide', 'bignall-recommendation-shelf' ), 'button' ); ?>
					</p>
				</div>
				<a class="wtb-about__logo" href="<?php echo esc_url( self::SITE . 'bignall-recommendation-shelf/' ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( App::url( 'assets/img/shelf.svg' ) ); ?>" alt="<?php esc_attr_e( 'Recommendation Shelf website (opens in a new tab)', 'bignall-recommendation-shelf' ); ?>" width="128" height="128" /></a>
			</header>
			<hr class="wp-header-end" />

			<?php
			// Always here, even for someone who hid the box on the settings screens.
			$support = Bootstrap::support()
				->withText(
					__( 'Help keep Recommendation Shelf free', 'bignall-recommendation-shelf' ),
					__( 'Every feature is free, with nothing locked away. If it saves you time or earns you a commission, you can help pay for updates, fixes and new features, once or monthly.', 'bignall-recommendation-shelf' )
				)
				->render( App::plugin() );
			echo $support; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render().

			self::affiliateTools();
			self::cards( __( 'Works well with', 'bignall-recommendation-shelf' ), self::companions(), __( 'More plugins', 'bignall-recommendation-shelf' ) );
			self::howToInstall();
			self::cards( __( 'More from RB Creative Solutions', 'bignall-recommendation-shelf' ), self::more(), __( 'More projects', 'bignall-recommendation-shelf' ) );
			?>

			<?php self::madeBy(); ?>
		</div>
		<?php
	}

	/** The big panel about the Affiliate Tools add-on. */
	private static function affiliateTools(): void {
		$name     = __( 'Affiliate Tools', 'bignall-recommendation-shelf' );
		$state    = self::pluginState( basename( AddOns::AFFILIATE_TOOLS ) );
		$active   = 'active' === $state['status'];
		$features = array(
			__( 'Write with AI', 'bignall-recommendation-shelf' )            => __( 'Get a first draft of an item’s description or social posts from Claude, using your own Anthropic API key. You edit it before anything is published.', 'bignall-recommendation-shelf' ),
			__( 'Import your offers', 'bignall-recommendation-shelf' )       => __( 'Turn the WarriorPlus and JVZoo offers you promote into items, a whole batch at a time.', 'bignall-recommendation-shelf' ),
			__( 'Add from any product page', 'bignall-recommendation-shelf' ) => __( 'A browser extension picks up the title, text and images from the page you’re on and makes the item for you.', 'bignall-recommendation-shelf' ),
			__( 'Cloak links as you go', 'bignall-recommendation-shelf' )    => __( 'Tick a box under a link on the item screen to give it a short link on your own site.', 'bignall-recommendation-shelf' ),
			__( 'See what gets clicked', 'bignall-recommendation-shelf' )    => __( 'Clicks are counted for each item and each link, so you know which recommendations people act on.', 'bignall-recommendation-shelf' ),
			__( 'Weekly link check', 'bignall-recommendation-shelf' )        => __( 'Get an email when an offer is paused or a link stops working, before your readers find out.', 'bignall-recommendation-shelf' ),
		);
		?>
		<section class="wtb-about__panel" aria-labelledby="wtb-about-tools">
			<p class="wtb-about__tag"><?php echo esc_html( $active ? __( 'Active on this site', 'bignall-recommendation-shelf' ) : __( 'Free add-on', 'bignall-recommendation-shelf' ) ); ?></p>
			<h2 id="wtb-about-tools"><?php esc_html_e( 'Do more with Affiliate Tools', 'bignall-recommendation-shelf' ); ?></h2>
			<p class="wtb-about__intro"><?php esc_html_e( 'For when your recommendations earn commissions: less typing, tidier links, and a warning when one stops paying. Needs the free Bignall Offer Links plugin.', 'bignall-recommendation-shelf' ); ?></p>
			<p>
				<?php
				if ( $active ) {
					printf( '<a class="wtb-about__button" href="%s">%s</a>', esc_url( admin_url( 'edit.php?post_type=' . Items::POST_TYPE . '&page=wtbp-settings' ) ), esc_html__( 'Open Affiliate Tools', 'bignall-recommendation-shelf' ) );
				} elseif ( 'inactive' === $state['status'] ) {
					echo self::activateButton( $state['file'], $name, 'wtb-about__button' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in activateButton().
				} else {
					self::link( self::releaseUrl( 'bignall-recommendation-shelf-affiliate-tools' ), __( 'Download Affiliate Tools', 'bignall-recommendation-shelf' ), 'wtb-about__button' );
				}
				self::link( AddOns::all()[ AddOns::AFFILIATE_TOOLS ]['url'], __( 'Learn more', 'bignall-recommendation-shelf' ), 'wtb-about__plain', $name );
				?>
			</p>
			<ul class="wtb-about__features">
				<?php foreach ( $features as $title => $text ) : ?>
					<li><h3><?php echo esc_html( $title ); ?></h3><p><?php echo esc_html( $text ); ?></p></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}

	/** @return list<array{name: string, about: string, url: string, repo: string}> Plugins that link up with this one. */
	private static function companions(): array {
		return array(
			array(
				'name'  => __( 'Recommendation Shelf Templates', 'bignall-recommendation-shelf' ),
				'about' => __( 'Ready-made item, list and store pages in two layouts, for Etch or any block theme. Pick one and install it with a click.', 'bignall-recommendation-shelf' ),
				'url'   => AddOns::all()[ AddOns::TEMPLATES ]['url'],
				'repo'  => 'bignall-recommendation-shelf-templates',
			),
			array(
				'name'  => __( 'Bignall Offer Links', 'bignall-recommendation-shelf' ),
				'about' => __( 'Turns affiliate offers into short links on your own site. Use them on your items: clicks are counted, and an offer that ends is hidden for you.', 'bignall-recommendation-shelf' ),
				'url'   => self::SITE . 'bignall-offer-links/',
				'repo'  => 'bignall-offer-links',
			),
			array(
				'name'  => __( 'To-do Hub', 'bignall-recommendation-shelf' ),
				'about' => __( 'One to-do list for your site. Recommendation Shelf adds a task when an item’s links need fixing or an item is waiting for review, and ticks it off when it’s done.', 'bignall-recommendation-shelf' ),
				'url'   => self::SITE . 'projects/todo-hub/',
				'repo'  => 'todo-hub',
			),
		);
	}

	/** @return list<array{name: string, about: string, url: string, kind?: string, button?: string, repo?: string}> Things that don't need this plugin. */
	private static function more(): array {
		$course = __( 'Free email course', 'bignall-recommendation-shelf' );
		return array(
			array(
				'name'   => __( 'The Honest Affiliate', 'bignall-recommendation-shelf' ),
				'about'  => __( 'Ten days on affiliate marketing built on trust: choosing programs that fit your readers, disclosing clearly and writing honest reviews.', 'bignall-recommendation-shelf' ),
				'url'    => self::SITE . 'honest-affiliate/',
				'kind'   => $course,
				'button' => __( 'Start the course', 'bignall-recommendation-shelf' ),
			),
			array(
				'name'   => __( 'The Welcome List', 'bignall-recommendation-shelf' ),
				'about'  => __( 'Ten days to an email list people are glad to be on, from your first form to a welcome sequence and selling without being pushy.', 'bignall-recommendation-shelf' ),
				'url'    => self::SITE . 'welcome-list/',
				'kind'   => $course,
				'button' => __( 'Start the course', 'bignall-recommendation-shelf' ),
			),
			array(
				'name'   => __( 'Find Your Power Niche', 'bignall-recommendation-shelf' ),
				'about'  => __( 'Seven days to narrow a big market down to a corner you can own, and test it in two weeks.', 'bignall-recommendation-shelf' ),
				'url'    => self::SITE . 'power-niches/',
				'kind'   => $course,
				'button' => __( 'Start the course', 'bignall-recommendation-shelf' ),
			),
			array(
				'name'   => __( '$5 A Day', 'bignall-recommendation-shelf' ),
				'about'  => __( 'Seven days on building one small online project that earns a little each day, then repeating what works.', 'bignall-recommendation-shelf' ),
				'url'    => self::SITE . 'five-dollars-a-day/',
				'kind'   => $course,
				'button' => __( 'Start the course', 'bignall-recommendation-shelf' ),
			),
			array(
				'name'  => __( 'Pulse Question', 'bignall-recommendation-shelf' ),
				'about' => __( 'A question of the day for your site. Members answer, vote and reply, and each new question goes out by email and to social media.', 'bignall-recommendation-shelf' ),
				'url'   => self::SITE . 'pulse-question/',
				'repo'  => 'pulse-question',
			),
			array(
				'name'   => __( 'Websites and custom software', 'bignall-recommendation-shelf' ),
				'about'  => __( 'Need more than a plugin? I design and build simple, fast websites and custom tools for small businesses.', 'bignall-recommendation-shelf' ),
				'url'    => self::SITE,
				'kind'   => __( 'Services', 'bignall-recommendation-shelf' ),
				'button' => __( 'See services', 'bignall-recommendation-shelf' ),
			),
		);
	}

	/**
	 * Where a plugin stands on this site.
	 *
	 * @param string $main Its main file's name, such as "todo-hub.php", whatever its folder is called.
	 * @return array{status: string, file: string} "active", "inactive" or "missing", and its plugin file.
	 */
	private static function pluginState( string $main ): array {
		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( basename( $file ) === $main ) {
				return array(
					'status' => is_plugin_active( $file ) ? 'active' : 'inactive',
					'file'   => $file,
				);
			}
		}
		return array(
			'status' => 'missing',
			'file'   => '',
		);
	}

	/** Its newest release on GitHub, with the zip to download. */
	private static function releaseUrl( string $repo ): string {
		return 'https://github.com/bignall/' . $repo . '/releases/latest';
	}

	/** How to install a downloaded plugin. WordPress can't fetch these itself: they're on GitHub. */
	private static function howToInstall(): void {
		if ( ! current_user_can( 'upload_plugins' ) ) {
			return;
		}
		printf(
			'<p class="wtb-about__how">%s</p>',
			sprintf(
				/* translators: %s: link to the Upload Plugin screen */
				esc_html__( 'To install a plugin you’ve downloaded, choose its zip file under %s.', 'bignall-recommendation-shelf' ),
				'<a href="' . esc_url( admin_url( 'plugin-install.php?tab=upload' ) ) . '">' . esc_html__( 'Plugins → Add Plugin → Upload Plugin', 'bignall-recommendation-shelf' ) . '</a>'
			)
		);
	}

	/** "Activate" for an installed plugin, or "" when this user can't. */
	private static function activateButton( string $file, string $name, string $class ): string {
		if ( ! current_user_can( 'activate_plugin', $file ) ) {
			return '';
		}
		return sprintf(
			'<a class="%1$s" href="%2$s">%3$s<span class="screen-reader-text"> %4$s</span></a>',
			esc_attr( $class ),
			esc_url( wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file ) ),
			esc_html__( 'Activate', 'bignall-recommendation-shelf' ),
			esc_html( $name )
		);
	}

	/**
	 * @param list<array{name: string, about: string, url: string, kind?: string, button?: string, repo?: string}> $cards Cards. A plugin's has its GitHub repo; others have what they are and the button's text.
	 * @param string $more Text of the link to all projects, after the cards.
	 */
	private static function cards( string $title, array $cards, string $more ): void {
		$labels = array(
			'active'   => __( 'Active', 'bignall-recommendation-shelf' ),
			'inactive' => __( 'Installed, not active', 'bignall-recommendation-shelf' ),
			'missing'  => __( 'Not installed', 'bignall-recommendation-shelf' ),
		);
		?>
		<section class="wtb-about__section">
			<h2><?php echo esc_html( $title ); ?></h2>
			<ul class="wtb-about__cards">
				<?php
				foreach ( $cards as $card ) :
					$state = isset( $card['repo'] ) ? self::pluginState( $card['repo'] . '.php' ) : null;
					?>
					<li>
						<div class="wtb-about__body">
							<h3><?php echo esc_html( $card['name'] ); ?></h3>
							<p><?php echo esc_html( $card['about'] ); ?></p>
							<?php if ( null !== $state ) : ?>
								<p><?php self::link( $card['url'], __( 'Learn more', 'bignall-recommendation-shelf' ), '', $card['name'] ); ?></p>
							<?php endif; ?>
						</div>
						<div class="wtb-about__foot">
							<?php if ( null === $state ) : ?>
								<span><?php echo esc_html( $card['kind'] ?? '' ); ?></span>
								<?php self::link( $card['url'], $card['button'] ?? '', 'button button-primary', $card['name'] ); ?>
							<?php else : ?>
								<span><strong><?php esc_html_e( 'Status:', 'bignall-recommendation-shelf' ); ?></strong> <span class="wtb-about__status wtb-about__status--<?php echo esc_attr( $state['status'] ); ?>"><?php echo esc_html( $labels[ $state['status'] ] ); ?></span></span>
								<?php
								if ( 'missing' === $state['status'] ) {
									self::link( self::releaseUrl( $card['repo'] ), __( 'Download plugin', 'bignall-recommendation-shelf' ), 'button button-primary', $card['name'] );
								} elseif ( 'inactive' === $state['status'] ) {
									echo self::activateButton( $state['file'], $card['name'], 'button button-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in activateButton().
								}
								?>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="wtb-about__all"><?php self::link( self::SITE . 'projects/', $more ); ?></p>
		</section>
		<?php
	}

	/** "Made with ♥", and the support, guide and plugins links. */
	private static function madeBy(): void {
		?>
		<footer class="wtb-about__made">
			<p class="wtb-about__love">
				<?php
				printf(
					/* translators: 1: a heart, 2: RB Creative Solutions */
					esc_html__( 'Made with %1$s by %2$s', 'bignall-recommendation-shelf' ),
					'<span class="wtb-about__heart" aria-hidden="true">♥</span><span class="screen-reader-text">' . esc_html__( 'love', 'bignall-recommendation-shelf' ) . '</span>',
					self::anchor( self::SITE, 'RB Creative Solutions' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in anchor().
				);
				?>
			</p>
			<ul>
				<li><a href="<?php echo esc_url( HelpPage::url() ); ?>"><?php esc_html_e( 'Help', 'bignall-recommendation-shelf' ); ?></a></li>
				<li><?php self::link( HelpPage::FORUM, __( 'Support forum', 'bignall-recommendation-shelf' ) ); ?></li>
				<li><?php self::link( self::GUIDE, __( 'Guide', 'bignall-recommendation-shelf' ) ); ?></li>
				<li><?php self::link( self::SITE . 'projects/', __( 'Free plugins', 'bignall-recommendation-shelf' ) ); ?></li>
			</ul>
		</footer>
		<?php
	}

	/** Whether this is the About or Help page, which share the footer. */
	private static function hasFooter(): bool {
		$screen = get_current_screen();
		return null !== $screen && in_array( $screen->id, array( Items::POST_TYPE . '_page_' . self::SLUG, Items::POST_TYPE . '_page_' . HelpPage::SLUG ), true );
	}

	/**
	 * On these pages, ask for a review where WordPress says "Thank you for creating with WordPress".
	 *
	 * @param mixed $text Footer text.
	 * @return mixed
	 */
	public static function footerText( $text ) {
		if ( ! self::hasFooter() ) {
			return $text;
		}
		$url = 'https://wordpress.org/support/plugin/bignall-recommendation-shelf/reviews/#new-post';
		return sprintf(
			/* translators: 1: Recommendation Shelf, 2: five stars, 3: link to WordPress.org, 4: link to RB Creative Solutions */
			esc_html__( 'Please rate %1$s %2$s on %3$s to help spread the word. Thank you from %4$s!', 'bignall-recommendation-shelf' ),
			'<strong>Recommendation Shelf</strong>',
			'<a class="wtb-about__stars" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr__( 'Rate Recommendation Shelf (opens in a new tab)', 'bignall-recommendation-shelf' ) . '">★★★★★</a>',
			self::anchor( $url, 'WordPress.org' ),
			self::anchor( self::SITE, 'RB Creative Solutions' )
		);
	}

	/**
	 * On these pages, this plugin's version where WordPress shows its own.
	 *
	 * @param mixed $text Footer text.
	 * @return mixed
	 */
	public static function footerVersion( $text ) {
		return self::hasFooter() ? esc_html( 'Recommendation Shelf ' . App::version() ) : $text;
	}

	/** Print a link that opens in a new tab. $about says what it's about, for screen readers. */
	private static function link( string $url, string $text, string $class = '', string $about = '' ): void {
		echo self::anchor( $url, $text, $class, $about ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in anchor().
	}

	private static function anchor( string $url, string $text, string $class = '', string $about = '' ): string {
		return sprintf(
			'<a href="%1$s"%2$s target="_blank" rel="noopener">%3$s<span class="screen-reader-text"> %4$s</span></a>',
			esc_url( $url ),
			'' !== $class ? ' class="' . esc_attr( $class ) . '"' : '',
			esc_html( $text ),
			esc_html( trim( $about . ' ' . __( '(opens in a new tab)', 'bignall-recommendation-shelf' ) ) )
		);
	}
}
