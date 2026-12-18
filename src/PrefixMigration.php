<?php
/**
 * Moves a site's data from Where to Buy, as Recommendation Shelf was called before 0.15.0 (prefix wtb_), to
 * Recommendation Shelf's names (prefix bignall_rs_), as wordpress.org asks plugins to use prefixes of at
 * least four letters.
 *
 * Runs once per site, the first time Recommendation Shelf loads there, before WP Foundation starts (it keeps
 * its own version in a prefixed option, so that has to move first or the site would look like a
 * new install). Each step only moves what's still under the old name, so a second run does
 * nothing and an interrupted run finishes on the next request.
 *
 *   options    wtb_settings → bignall_rs_settings, wtb_stores → bignall_rs_sources, and the rest,
 *              WP Foundation's included (not the Affiliate Tools add-on's wtb_ai*: it moves its own)
 *   meta       _wtb_links → _bignall_rs_links, the social posts and to-do meta, and user meta
 *   content    post type wtb_item → bignall_rs_item, taxonomy wtb_item_category →
 *              bignall_rs_category, saved block templates, menu items, blocks saved in posts
 *              (where-to-buy/item → bignall-recommendation-shelf/item), and shortcodes in posts
 *              and widgets ([where_to_buy …] → [bignall_rs …])
 *   scheduled  the daily to-do check, keeping its time
 *
 * The list page title stays as it was: without one set, the list page was called "Where to Buy",
 * and it keeps that name rather than becoming "Picks".
 *
 * Old names in queries (post_type wtb_item, the wtb_item_category taxonomy) keep working: see
 * oldQueryNames().
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS;

final class PrefixMigration {

	private const LOCK = 'bignall_rs_migrating';

	public const OLD_PLUGIN = 'where-to-buy/where-to-buy.php';

	public const OLD_POST_TYPE = 'wtb_item';

	public const OLD_TAXONOMY = 'wtb_item_category';

	/** Options whose new name isn't simply bignall_rs_ + the rest. */
	private const OPTIONS = array(
		'wtb_stores' => 'bignall_rs_sources',
	);

	/** Old post meta keys. Each becomes _bignall_rs_ + the rest. */
	private const POST_META = array( '_wtb_links', '_wtb_social_short', '_wtb_social_long', '_wtb_social_tags', '_wtb_social_status', '_wtb_todo_sent' );

	private const CRON = array( 'wtb_todo_check' => 'bignall_rs_todo_check' );

	/** Saved block templates: old slug => new slug. */
	private const TEMPLATES = array(
		'single-wtb_item'               => 'single-bignall_rs_item',
		'archive-wtb_item'              => 'archive-bignall_rs_item',
		'taxonomy-wtb_item_category'    => 'taxonomy-bignall_rs_category',
	);

	/** Run if this site still has data under the old names. */
	public static function maybeRun(): void {
		if ( false === get_option( 'wtb_version' ) && false === get_option( 'wtb_settings' ) ) {
			return;
		}
		if ( ! add_option( self::LOCK, time(), '', false ) ) {
			// Another request is migrating; a lock older than five minutes is from a run that died.
			if ( (int) get_option( self::LOCK ) > time() - 5 * MINUTE_IN_SECONDS ) {
				return;
			}
			update_option( self::LOCK, time(), false );
		}
		try {
			self::run();
		} finally {
			delete_option( self::LOCK );
		}
	}

	public static function run(): void {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- a one-time rename of the plugin's own data.

		// Content first, while the old version option still marks the migration as unfinished.
		$wpdb->update( $wpdb->posts, array( 'post_type' => 'bignall_rs_item' ), array( 'post_type' => self::OLD_POST_TYPE ) );
		$wpdb->update( $wpdb->term_taxonomy, array( 'taxonomy' => 'bignall_rs_category' ), array( 'taxonomy' => self::OLD_TAXONOMY ) );
		foreach ( self::TEMPLATES as $old => $new ) {
			foreach ( array( 'wp_template', 'wp_template_part' ) as $type ) {
				$wpdb->update(
					$wpdb->posts,
					array( 'post_name' => $new ),
					array(
						'post_name' => $old,
						'post_type' => $type,
					)
				);
			}
		}
		foreach ( array( self::OLD_POST_TYPE => 'bignall_rs_item', self::OLD_TAXONOMY => 'bignall_rs_category' ) as $old => $new ) {
			$wpdb->update(
				$wpdb->postmeta,
				array( 'meta_value' => $new ),
				array(
					'meta_key'   => '_menu_item_object',
					'meta_value' => $old,
				)
			);
		}
		self::updateContent();

		foreach ( self::POST_META as $old ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_key' => '_bignall_rs_' . substr( $old, 5 ) ), array( 'meta_key' => $old ) );
		}
		// User meta, such as WP Foundation's "hide the support box" (not the add-on's wtb_ai*).
		$keys = (array) $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE ( meta_key LIKE %s OR meta_key LIKE %s ) AND meta_key NOT LIKE %s",
				$wpdb->esc_like( 'wtb_' ) . '%',
				$wpdb->esc_like( '_wtb_' ) . '%',
				'%' . $wpdb->esc_like( 'wtb_ai' ) . '%'
			)
		);
		foreach ( $keys as $old ) {
			$old = (string) $old;
			$new = str_starts_with( $old, '_' ) ? '_bignall_rs_' . substr( $old, 5 ) : 'bignall_rs_' . substr( $old, 4 );
			$wpdb->update( $wpdb->usermeta, array( 'meta_key' => $new ), array( 'meta_key' => $old ) );
		}

		// Scheduled events: same times and arguments, new hook names.
		$cron = _get_cron_array();
		if ( is_array( $cron ) ) {
			foreach ( $cron as $time => $hooks ) {
				foreach ( self::CRON as $old => $new ) {
					if ( isset( $hooks[ $old ] ) ) {
						$cron[ $time ][ $new ] = array_merge( $cron[ $time ][ $new ] ?? array(), $hooks[ $old ] );
						unset( $cron[ $time ][ $old ] );
					}
				}
			}
			_set_cron_array( $cron );
		}

		// Keep the list page's name: without a title set, it was "Where to Buy".
		$settings = get_option( 'wtb_settings' );
		if ( is_array( $settings ) && '' === (string) ( $settings['archive_title'] ?? '' ) ) {
			$settings['archive_title'] = 'Where to Buy';
			update_option( 'wtb_settings', $settings );
		}

		// Options, the version last.
		$names = (array) $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name NOT LIKE %s AND option_name <> %s",
				$wpdb->esc_like( 'wtb_' ) . '%',
				$wpdb->esc_like( 'wtb_ai' ) . '%',
				'wtb_version'
			)
		);
		$names[] = 'wtb_version';
		// WordPress's cache of the old taxonomy's term tree: dropped, it rebuilds for the new one.
		delete_option( self::OLD_TAXONOMY . '_children' );
		$names = array_diff( $names, array( self::OLD_TAXONOMY . '_children' ) );
		foreach ( $names as $old ) {
			$old = (string) $old;
			self::renameOption( $old, self::OPTIONS[ $old ] ?? 'bignall_rs_' . substr( $old, 4 ) );
		}
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE ( option_name LIKE %s OR option_name LIKE %s ) AND option_name NOT LIKE %s",
				$wpdb->esc_like( '_transient_wtb_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_wtb_' ) . '%',
				'%' . $wpdb->esc_like( 'wtb_ai' ) . '%'
			)
		);
		// phpcs:enable
		wp_cache_flush();
	}

	/**
	 * Blocks saved in posts and templates take the new names, and templates, template parts and
	 * reusable blocks that query items (a Query Loop with postType wtb_item) query the new ones.
	 */
	private static function updateContent(): void {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$ids = (array) $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE %s OR post_content LIKE %s OR ( post_type IN ( 'wp_template', 'wp_template_part', 'wp_block' ) AND post_content LIKE %s )",
				'%' . $wpdb->esc_like( 'wp:where-to-buy/' ) . '%',
				'%' . $wpdb->esc_like( 'where_to_buy' ) . '%',
				'%' . $wpdb->esc_like( 'wtb_item' ) . '%'
			)
		);
		foreach ( $ids as $id ) {
			$post = $wpdb->get_row( $wpdb->prepare( "SELECT ID, post_type, post_content FROM {$wpdb->posts} WHERE ID = %d", (int) $id ) );
			if ( ! $post ) {
				continue;
			}
			$content = self::newNames( (string) $post->post_content );
			if ( in_array( $post->post_type, array( 'wp_template', 'wp_template_part', 'wp_block' ), true ) ) {
				$content = str_replace( array( self::OLD_TAXONOMY, self::OLD_POST_TYPE ), array( 'bignall_rs_category', 'bignall_rs_item' ), $content );
			}
			if ( $content !== $post->post_content ) {
				$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => (int) $post->ID ) );
				clean_post_cache( (int) $post->ID );
			}
		}
		// phpcs:enable

		// Widgets keep their content in options.
		foreach ( array( 'widget_block', 'widget_text', 'widget_custom_html' ) as $option ) {
			$widgets = get_option( $option );
			if ( is_array( $widgets ) ) {
				$updated = map_deep( $widgets, static fn ( $value ) => is_string( $value ) ? self::newNames( $value ) : $value );
				if ( $updated !== $widgets ) {
					update_option( $option, $updated );
				}
			}
		}
	}

	/** Content with the old blocks and shortcodes under their new names. */
	public static function newNames( string $content ): string {
		$content = str_replace( array( '<!-- wp:where-to-buy/', '<!-- /wp:where-to-buy/' ), array( '<!-- wp:bignall-recommendation-shelf/', '<!-- /wp:bignall-recommendation-shelf/' ), $content );
		return (string) preg_replace( '#\\[(/?)where_to_buy(?=(?:_buttons|_list|_intro|_disclosure|_back|_categories)?[\\s\\]/])#', '[$1bignall_rs', $content );
	}

	private static function renameOption( string $old, string $new ): void {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name = %s", $old ) );
		if ( ! $exists ) {
			return;
		}
		$taken = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name = %s", $new ) );
		if ( $taken ) {
			// Already there (an earlier, interrupted run, or the old plugin running again): the old copy goes.
			$wpdb->delete( $wpdb->options, array( 'option_name' => $old ) );
			return;
		}
		$wpdb->update( $wpdb->options, array( 'option_name' => $new ), array( 'option_name' => $old ) );
		// phpcs:enable
	}

	/**
	 * Turn Where to Buy off when Recommendation Shelf is active, since Recommendation Shelf replaces it, and say so on
	 * the Plugins screen.
	 *
	 * @param string $file Recommendation Shelf's main plugin file.
	 */
	public static function replaceOldPlugin( string $file ): void {
		register_activation_hook( $file, array( self::class, 'deactivateOld' ) );
		add_action( 'admin_init', array( self::class, 'deactivateOld' ) );
		add_action( 'pre_get_posts', array( self::class, 'oldQueryNames' ) );
		add_action(
			'admin_notices',
			static function (): void {
				$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
				if ( ! $screen || 'plugins' !== $screen->id || ! get_transient( 'bignall_rs_replaced_old' ) ) {
					return;
				}
				delete_transient( 'bignall_rs_replaced_old' );
				echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Where to Buy is now Bignall Recommendation Shelf. Your items, link sources and settings are in Recommendation Shelf, and Where to Buy has been deactivated. You can delete it.', 'bignall-recommendation-shelf' ) . '</p></div>';
			}
		);
	}

	public static function deactivateOld(): void {
		if ( ! is_plugin_active( self::OLD_PLUGIN ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		deactivate_plugins( self::OLD_PLUGIN, true );
		set_transient( 'bignall_rs_replaced_old', 1, HOUR_IN_SECONDS );
		// Anything the old plugin saved again in this request moves on the next one.
		self::maybeRun();
	}

	/**
	 * Queries that still name the old post type or taxonomy, such as a page builder's saved
	 * loop, get the new names.
	 */
	public static function oldQueryNames( \WP_Query $query ): void {
		$type = $query->get( 'post_type' );
		if ( self::OLD_POST_TYPE === $type ) {
			$query->set( 'post_type', Items::POST_TYPE );
		} elseif ( is_array( $type ) && in_array( self::OLD_POST_TYPE, $type, true ) ) {
			$query->set( 'post_type', array_map( static fn ( $t ) => self::OLD_POST_TYPE === $t ? Items::POST_TYPE : $t, $type ) );
		}
		$old_term = $query->get( self::OLD_TAXONOMY );
		if ( is_string( $old_term ) && '' !== $old_term ) {
			$query->set( Items::TAXONOMY, $old_term );
			$query->set( self::OLD_TAXONOMY, '' );
		}
		$tax = $query->get( 'tax_query' );
		if ( is_array( $tax ) ) {
			array_walk_recursive(
				$tax,
				static function ( &$value, $key ): void {
					if ( 'taxonomy' === $key && self::OLD_TAXONOMY === $value ) {
						$value = Items::TAXONOMY;
					}
				}
			);
			$query->set( 'tax_query', $tax );
		}
	}
}
