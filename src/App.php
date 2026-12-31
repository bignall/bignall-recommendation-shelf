<?php
/**
 * Wires the plugin's runtime services once WP Foundation says it's ready.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

use BignallRS\Vendor\Bignall\WPFoundation\Plugin;

final class App {

	private static ?Plugin $plugin = null;

	public static function boot( Plugin $plugin ): void {
		self::$plugin = $plugin;


		Items::init();
		StorePages::init();
		Settings::init();
		Render::init();
		Reviews::init();
		SharedPosts::init();
		Shortcodes::init();
		Block::init();
		Templates::init();
		Todo::init();
		Moved::init();
		Social::init();

		if ( is_admin() ) {
			Admin\ItemEditor::init();
			Admin\SettingsPage::init( $plugin );
			Admin\AddOns::init( $plugin );
			Admin\SetupPage::init();
			Admin\HelpPage::init();
			Admin\AboutPage::init();
			Admin\Footer::init();
			Admin\TransferPage::init();
			Admin\SocialBox::init();
			Admin\SharedTab::init();
		}
	}

	public static function plugin(): Plugin {
		if ( null === self::$plugin ) {
			throw new \LogicException( 'Recommendation Shelf is not ready yet.' );
		}
		return self::$plugin;
	}

	public static function url( string $path = '' ): string {
		return plugins_url( $path, BIGNALL_RS_FILE );
	}

	public static function path( string $path = '' ): string {
		return plugin_dir_path( BIGNALL_RS_FILE ) . ltrim( $path, '/' );
	}

	public static function version(): string {
		return null !== self::$plugin ? self::$plugin->currentVersion() : '0';
	}
}
