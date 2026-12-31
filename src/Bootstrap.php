<?php
/**
 * Plugin definition: lifecycle handled by WP Foundation.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

use BignallRS\Admin\SettingsPage;
use BignallRS\Admin\SetupPage;
use BignallRS\Vendor\Bignall\WPFoundation\Plugin;
use BignallRS\Vendor\Bignall\WPFoundation\Support\Handlers\RemoteRegistrationHandler;
use BignallRS\Vendor\Bignall\WPFoundation\Support\Support;

final class Bootstrap {

	public const PREFIX = 'bignall_rs';

	public const SUPPORT_URL = 'https://rbcreativesolutions.net/support/';

	public const PRIVACY_URL = 'https://rbcreativesolutions.net/privacy-policy/';

	public const REGISTER_URL = 'https://rbcreativesolutions.net/wp-json/rb-registrations/v1/register';

	/**
	 * The support box on the settings screens, with optional free registration. Shared with the
	 * other RB Creative Solutions plugins, so registering once covers them all.
	 */
	public static function support(): Support {
		return Support::make( self::SUPPORT_URL )
			->author( 'RB Creative Solutions' )
			->group( 'rb-creative-solutions' )
			->registration(
				new RemoteRegistrationHandler( self::REGISTER_URL ),
				perks: array(
					__( 'Priority email support', 'bignall-recommendation-shelf' ),
					__( 'Early access to new versions', 'bignall-recommendation-shelf' ),
					__( 'Setup tips for Recommendation Shelf', 'bignall-recommendation-shelf' ),
				),
				privacyUrl: self::PRIVACY_URL,
				confirmByEmail: true
			)
			->screens(
				Items::POST_TYPE . '_page_' . SettingsPage::SLUG,
				Items::POST_TYPE . '_page_' . SettingsPage::STORES_SLUG
			);
	}

	public static function plugin( string $file ): Plugin {
		// Here rather than in Settings::init(), which hasn't run yet when the plugin is activated.
		add_action( 'add_option_' . Settings::OPTION, array( Settings::class, 'onAdd' ), 10, 2 );

		return Plugin::create( $file, self::PREFIX )
			->requires( php: '8.1', wp: '6.4' )
			->options(
				array(
					Settings::OPTION => Settings::defaults(),
					Stores::OPTION   => Stores::defaults(),
					Stores::DEFAULT_IMAGE_OPTION => 0,
				),
				merge: false
			)
			->options( array( Todo::REVIEW_OPTION => 0 ) )
			->options( array( SetupPage::OPTION => array() ) )
			->cron( Todo::CRON_HOOK, 'daily' )
			->postTypes( Items::POST_TYPE )
			->taxonomies( Items::TAXONOMY, StorePages::TAXONOMY )
			->flushRewriteRules()
			->migration( '0.2.0', array( Migrations::class, 'renamePicksToItems' ) )
			->migration( '0.3.0', array( Migrations::class, 'moveDefaultImage' ) )
			->migration( '0.21.1', array( Migrations::class, 'repairDescriptions' ) )
			->migration( '0.22.0', array( Migrations::class, 'repairDescriptions' ) )
			->migration( '0.26.0', array( Migrations::class, 'keepSharedWords' ) )
			->deactivationSurvey()
			->deleteDataOnUninstall( static fn (): bool => (bool) Settings::get( 'remove_data' ) )
			->onReady( static fn ( Plugin $plugin ) => App::boot( $plugin ) )
			// On init, so its translated text isn't loaded too early.
			->onReady(
				static function ( Plugin $plugin ): void {
					add_action( 'init', static fn () => $plugin->support( self::support() ) );
				}
			);
	}
}
