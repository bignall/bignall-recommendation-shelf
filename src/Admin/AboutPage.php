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
use BignallRS\Cloaker;
use BignallRS\Items;

final class AboutPage {

	public const SLUG = 'bignall-rs-about';

	private const SITE = 'https://rbcreativesolutions.net/';

	public static function init(): void {
		// After the add-ons' pages, so it's the last in the menu.
		add_action( 'admin_menu', array( self::class, 'menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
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
						<?php self::link( 'https://bignall.github.io/bignall-recommendation-shelf/guide.html', __( 'Read the guide', 'bignall-recommendation-shelf' ), 'button' ); ?>
					</p>
				</div>
				<a class="wtb-about__logo" href="<?php echo esc_url( self::SITE . 'bignall-recommendation-shelf/' ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( App::url( 'assets/img/shelf.svg' ) ); ?>" alt="<?php esc_attr_e( 'Recommendation Shelf website (opens in a new tab)', 'bignall-recommendation-shelf' ); ?>" width="128" height="128" /></a>
			</header>
			<hr class="wp-header-end" />

			<?php
			// Always here, even for someone who hid the box on the settings screens.
			echo Bootstrap::support() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render().
				->withText(
					__( 'Help keep Recommendation Shelf free', 'bignall-recommendation-shelf' ),
					__( 'Every feature is free, with nothing locked away. If it saves you time or earns you a commission, you can help pay for updates, fixes and new features, once or monthly.', 'bignall-recommendation-shelf' )
				)
				->render( App::plugin() );

			self::affiliateTools();
			self::cards( __( 'Works well with', 'bignall-recommendation-shelf' ), self::companions(), __( 'More plugins', 'bignall-recommendation-shelf' ) );
			self::cards( __( 'More from RB Creative Solutions', 'bignall-recommendation-shelf' ), self::more(), __( 'More projects', 'bignall-recommendation-shelf' ) );
			?>

			<p class="wtb-about__credits"><?php self::credits(); ?></p>
		</div>
		<?php
	}

	/** The big panel about the Affiliate Tools add-on. */
	private static function affiliateTools(): void {
		$active   = is_plugin_active( AddOns::AFFILIATE_TOOLS );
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
				} else {
					self::link( AddOns::all()[ AddOns::AFFILIATE_TOOLS ]['url'], __( 'Get Affiliate Tools', 'bignall-recommendation-shelf' ), 'wtb-about__button' );
				}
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

	/** @return list<array{name: string, about: string, url: string, active?: bool}> Plugins that link up with this one. */
	private static function companions(): array {
		return array(
			array(
				'name'   => __( 'Recommendation Shelf Templates', 'bignall-recommendation-shelf' ),
				'about'  => __( 'Ready-made item, list and store pages in two layouts, for Etch or any block theme. Pick one and install it with a click.', 'bignall-recommendation-shelf' ),
				'url'    => AddOns::all()[ AddOns::TEMPLATES ]['url'],
				'active' => is_plugin_active( AddOns::TEMPLATES ),
			),
			array(
				'name'   => __( 'Bignall Offer Links', 'bignall-recommendation-shelf' ),
				'about'  => __( 'Turns affiliate offers into short links on your own site. Use them on your items: clicks are counted, and an offer that ends is hidden for you.', 'bignall-recommendation-shelf' ),
				'url'    => self::SITE . 'bignall-offer-links/',
				'active' => Cloaker::active(),
			),
			array(
				'name'   => __( 'To-do Hub', 'bignall-recommendation-shelf' ),
				'about'  => __( 'One to-do list for your site. Recommendation Shelf adds a task when an item’s links need fixing or an item is waiting for review, and ticks it off when it’s done.', 'bignall-recommendation-shelf' ),
				'url'    => self::SITE . 'projects/todo-hub/',
				'active' => function_exists( 'todo_hub_add' ),
			),
		);
	}

	/** @return list<array{name: string, about: string, url: string, kind: string}> Things that don't need this plugin. */
	private static function more(): array {
		$course = __( 'Free email course', 'bignall-recommendation-shelf' );
		return array(
			array(
				'name'  => __( 'The Honest Affiliate', 'bignall-recommendation-shelf' ),
				'about' => __( 'Ten days on affiliate marketing built on trust: choosing programs that fit your readers, disclosing clearly and writing honest reviews.', 'bignall-recommendation-shelf' ),
				'url'   => self::SITE . 'honest-affiliate/',
				'kind'  => $course,
			),
			array(
				'name'  => __( 'The Welcome List', 'bignall-recommendation-shelf' ),
				'about' => __( 'Ten days to an email list people are glad to be on, from your first form to a welcome sequence and selling without being pushy.', 'bignall-recommendation-shelf' ),
				'url'   => self::SITE . 'welcome-list/',
				'kind'  => $course,
			),
			array(
				'name'  => __( 'Find Your Power Niche', 'bignall-recommendation-shelf' ),
				'about' => __( 'Seven days to narrow a big market down to a corner you can own, and test it in two weeks.', 'bignall-recommendation-shelf' ),
				'url'   => self::SITE . 'power-niches/',
				'kind'  => $course,
			),
			array(
				'name'  => __( '$5 A Day', 'bignall-recommendation-shelf' ),
				'about' => __( 'Seven days on building one small online project that earns a little each day, then repeating what works.', 'bignall-recommendation-shelf' ),
				'url'   => self::SITE . 'five-dollars-a-day/',
				'kind'  => $course,
			),
			array(
				'name'  => __( 'Pulse Question', 'bignall-recommendation-shelf' ),
				'about' => __( 'A question of the day for your site. Members answer, vote and reply, and each new question goes out by email and to social media.', 'bignall-recommendation-shelf' ),
				'url'   => self::SITE . 'pulse-question/',
				'kind'  => __( 'Free WordPress plugin', 'bignall-recommendation-shelf' ),
			),
			array(
				'name'  => __( 'Websites and custom software', 'bignall-recommendation-shelf' ),
				'about' => __( 'Need more than a plugin? I design and build simple, fast websites and custom tools for small businesses.', 'bignall-recommendation-shelf' ),
				'url'   => self::SITE,
				'kind'  => __( 'Services', 'bignall-recommendation-shelf' ),
			),
		);
	}

	/** The last line: version, who makes it, support forum and reviews. */
	private static function credits(): void {
		/* translators: 1: version number, 2: link to RB Creative Solutions */
		$by = esc_html__( 'Recommendation Shelf version %1$s by %2$s', 'bignall-recommendation-shelf' );
		$links = array(
			sprintf( $by, esc_html( App::version() ), self::anchor( self::SITE, 'RB Creative Solutions' ) ),
			self::anchor( 'https://wordpress.org/support/plugin/bignall-recommendation-shelf/', __( 'Support forum', 'bignall-recommendation-shelf' ) ),
			self::anchor( 'https://wordpress.org/support/plugin/bignall-recommendation-shelf/reviews/#new-post', __( 'Review Recommendation Shelf', 'bignall-recommendation-shelf' ) ),
		);
		echo implode( ' - ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above and in anchor().
	}

	/**
	 * @param list<array{name: string, about: string, url: string, kind?: string, active?: bool}> $cards Cards.
	 * @param string $more Text of the link to all projects, after the cards.
	 */
	private static function cards( string $title, array $cards, string $more ): void {
		?>
		<section class="wtb-about__section">
			<h2><?php echo esc_html( $title ); ?></h2>
			<ul class="wtb-about__cards">
				<?php foreach ( $cards as $card ) : ?>
					<li>
						<?php if ( isset( $card['kind'] ) ) : ?>
							<p class="wtb-about__kind"><?php echo esc_html( $card['kind'] ); ?></p>
						<?php endif; ?>
						<h3>
							<?php echo esc_html( $card['name'] ); ?>
							<?php if ( ! empty( $card['active'] ) ) : ?>
								<span class="wtb-about__active"><?php esc_html_e( 'Active', 'bignall-recommendation-shelf' ); ?></span>
							<?php endif; ?>
						</h3>
						<p><?php echo esc_html( $card['about'] ); ?></p>
						<p class="wtb-about__more"><?php self::link( $card['url'], __( 'Learn more', 'bignall-recommendation-shelf' ), '', $card['name'] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="wtb-about__all"><?php self::link( self::SITE . 'projects/', $more ); ?></p>
		</section>
		<?php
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
