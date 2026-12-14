<?php
/**
 * The "Social posts" box on the item editor, and the Social column and filter in the Items list.
 *
 * Add-ons can add to the box with the where_to_buy_social_box_top action (printed above the
 * fields) and save their own fields with where_to_buy_social_box_saved. Recommendation Shelf Affiliate Tools adds Write with AI this way.
 *
 * @package Recommendation Shelf
 */

declare(strict_types=1);

namespace BignallRS\Admin;

use BignallRS\App;
use BignallRS\Items;
use BignallRS\Social;

final class SocialBox {

	private const NONCE  = 'bignall_rs_social_nonce';
	private const FILTER = 'bignall_rs_social';

	public static function init(): void {
		add_action( 'add_meta_boxes_' . Items::POST_TYPE, array( self::class, 'addBox' ), 20 );
		add_action( 'save_post_' . Items::POST_TYPE, array( self::class, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_filter( 'manage_' . Items::POST_TYPE . '_posts_columns', array( self::class, 'columns' ), 20 );
		add_action( 'manage_' . Items::POST_TYPE . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( self::class, 'filterMenu' ) );
		add_action( 'pre_get_posts', array( self::class, 'filterQuery' ) );
	}

	/** A meta box only in the block editor; the classic editor shows this as a tab (see ItemEditor). */
	public static function addBox(): void {
		if ( use_block_editor_for_post_type( Items::POST_TYPE ) ) {
			add_meta_box( 'bignall-rs-social', __( 'Social posts', 'bignall-recommendation-shelf' ), array( self::class, 'render' ), Items::POST_TYPE, 'normal', 'default' );
		}
	}

	public static function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || Items::POST_TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_script( 'bignall-rs-social', App::url( 'assets/social.js' ), array(), App::version(), true );
	}

	public static function render( \WP_Post $post ): void {
		$s = Social::get( $post->ID );
		wp_nonce_field( self::NONCE, self::NONCE );
		/**
		 * Print extra content at the top of the Social posts box (for example an AI writing button).
		 *
		 * @param \WP_Post $post Item.
		 */
		do_action_deprecated( 'wtb_social_box_top', array( $post ), '0.14.0', 'bignall_rs_social_box_top' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Old name, kept working for existing code.
		do_action_deprecated( 'where_to_buy_social_box_top', array( $post ), '0.15.0', 'bignall_rs_social_box_top' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Name before Recommendation Shelf, kept working for existing code.
		do_action( 'bignall_rs_social_box_top', $post );
		?>
		<p>
			<label for="wtb-social-short"><strong><?php esc_html_e( 'Short post', 'bignall-recommendation-shelf' ); ?></strong>
			<span class="description"><?php esc_html_e( 'Bluesky, X, Threads and Mastodon. A link to this item and a disclosure are added when it’s posted.', 'bignall-recommendation-shelf' ); ?></span></label>
			<textarea id="wtb-social-short" name="bignall_rs_social[short]" rows="3" class="large-text wtb-count" data-max="<?php echo esc_attr( (string) Social::SHORT_MAX ); ?>"><?php echo esc_textarea( $s['short'] ); ?></textarea>
			<span class="wtb-count__out description"></span>
		</p>
		<p>
			<label for="wtb-social-long"><strong><?php esc_html_e( 'Longer post', 'bignall-recommendation-shelf' ); ?></strong>
			<span class="description"><?php esc_html_e( 'Facebook, LinkedIn and Pinterest.', 'bignall-recommendation-shelf' ); ?></span></label>
			<textarea id="wtb-social-long" name="bignall_rs_social[long]" rows="5" class="large-text wtb-count" data-max="<?php echo esc_attr( (string) Social::LONG_MAX ); ?>"><?php echo esc_textarea( $s['long'] ); ?></textarea>
			<span class="wtb-count__out description"></span>
		</p>
		<p>
			<label for="wtb-social-tags"><strong><?php esc_html_e( 'Hashtags', 'bignall-recommendation-shelf' ); ?></strong></label>
			<input type="text" id="wtb-social-tags" name="bignall_rs_social[tags]" class="large-text" value="<?php echo esc_attr( implode( ' ', $s['tags'] ) ); ?>" placeholder="#servicedogs #books" />
		</p>
		<p class="wtb-social__review">
			<label><input type="checkbox" name="bignall_rs_social[reviewed]" value="1" <?php checked( $s['reviewed'] ); ?> />
			<strong><?php esc_html_e( 'Reviewed: ready for social posts', 'bignall-recommendation-shelf' ); ?></strong></label>
			<?php if ( Social::NEEDS_REVIEW === $s['status'] ) : ?>
				<span class="wtb-status wtb-status--warn"><?php esc_html_e( 'Needs review', 'bignall-recommendation-shelf' ); ?></span>
			<?php endif; ?>
		</p>
		<?php
	}

	public static function save( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw    = isset( $_POST['bignall_rs_social'] ) && is_array( $_POST['bignall_rs_social'] ) ? map_deep( wp_unslash( $_POST['bignall_rs_social'] ), 'sanitize_textarea_field' ) : array();
		$status = ! empty( $raw['reviewed'] ) ? Social::REVIEWED : ( Social::NEEDS_REVIEW === Social::get( $post_id )['status'] ? Social::NEEDS_REVIEW : '' );
		Social::save(
			$post_id,
			array(
				'short'  => (string) ( $raw['short'] ?? '' ),
				'long'   => (string) ( $raw['long'] ?? '' ),
				'tags'   => (string) ( $raw['tags'] ?? '' ),
				'status' => $status,
			)
		);
		/**
		 * After the Social posts box is saved, for add-ons' own fields in it.
		 *
		 * @param int                  $post_id Item.
		 * @param array<string, mixed> $raw     Submitted bignall_rs_social fields, each value sanitized as plain text.
		 */
		do_action_deprecated( 'wtb_social_box_saved', array( $post_id, $raw ), '0.14.0', 'bignall_rs_social_box_saved' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Old name, kept working for existing code.
		do_action_deprecated( 'where_to_buy_social_box_saved', array( $post_id, $raw ), '0.15.0', 'bignall_rs_social_box_saved' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Name before Recommendation Shelf, kept working for existing code.
		do_action( 'bignall_rs_social_box_saved', $post_id, $raw );
	}

	/** @param array<string, string> $cols */
	public static function columns( array $cols ): array {
		$new = array();
		foreach ( $cols as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'bignall_rs_sources' === $key ) {
				$new['bignall_rs_social'] = __( 'Social', 'bignall-recommendation-shelf' );
			}
		}
		if ( ! isset( $new['bignall_rs_social'] ) ) {
			$new['bignall_rs_social'] = __( 'Social', 'bignall-recommendation-shelf' );
		}
		return $new;
	}

	public static function column( string $col, int $post_id ): void {
		if ( 'bignall_rs_social' !== $col ) {
			return;
		}
		$s = Social::get( $post_id );
		if ( '' === $s['short'] ) {
			echo '<span class="description">—</span>';
		} elseif ( $s['reviewed'] ) {
			echo '<span class="wtb-status wtb-status--ok">' . esc_html__( 'Ready', 'bignall-recommendation-shelf' ) . '</span>';
		} else {
			echo '<span class="wtb-status wtb-status--warn">' . esc_html__( 'Needs review', 'bignall-recommendation-shelf' ) . '</span>';
		}
	}

	public static function filterMenu( string $post_type ): void {
		if ( Items::POST_TYPE !== $post_type ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- list filter.
		$current = isset( $_GET[ self::FILTER ] ) ? sanitize_key( wp_unslash( $_GET[ self::FILTER ] ) ) : '';
		$choices = array(
			''             => __( 'All social posts', 'bignall-recommendation-shelf' ),
			'ready'        => __( 'Ready for social', 'bignall-recommendation-shelf' ),
			'needs_review' => __( 'Needs review', 'bignall-recommendation-shelf' ),
			'none'         => __( 'No social posts', 'bignall-recommendation-shelf' ),
		);
		echo '<label class="screen-reader-text" for="wtb-social-filter">' . esc_html__( 'Filter by social posts', 'bignall-recommendation-shelf' ) . '</label>';
		echo '<select name="' . esc_attr( self::FILTER ) . '" id="wtb-social-filter">';
		foreach ( $choices as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	public static function filterQuery( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || Items::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- list filter.
		$filter = isset( $_GET[ self::FILTER ] ) ? sanitize_key( wp_unslash( $_GET[ self::FILTER ] ) ) : '';
		$meta   = (array) $query->get( 'meta_query' );
		if ( 'ready' === $filter ) {
			$meta[] = array(
				'key'   => Social::STATUS,
				'value' => Social::REVIEWED,
			);
		} elseif ( 'needs_review' === $filter ) {
			$meta[] = array(
				'key'   => Social::STATUS,
				'value' => Social::NEEDS_REVIEW,
			);
		} elseif ( 'none' === $filter ) {
			$meta[] = array(
				'key'     => Social::SHORT,
				'compare' => 'NOT EXISTS',
			);
		} else {
			return;
		}
		$query->set( 'meta_query', $meta );
	}
}
