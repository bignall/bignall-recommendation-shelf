<?php
/**
 * @package BignallRS
 */

declare(strict_types=1);

use BignallRS\PrefixMigration;
use PHPUnit\Framework\TestCase;

final class PrefixMigrationTest extends TestCase {

	/** @dataProvider content */
	public function test_old_blocks_and_shortcodes_take_the_new_names( string $old, string $new ): void {
		self::assertSame( $new, PrefixMigration::newNames( $old ) );
	}

	/** @return array<string, array{string, string}> */
	public static function content(): array {
		return array(
			'item'           => array( 'See [where_to_buy id="12"].', 'See [bignall_rs id="12"].' ),
			'bare'           => array( '[where_to_buy_buttons]', '[bignall_rs_buttons]' ),
			'self-closing'   => array( '[where_to_buy_list count="3"/]', '[bignall_rs_list count="3"/]' ),
			'escaped'        => array( '[[where_to_buy_intro]]', '[[bignall_rs_intro]]' ),
			'block'          => array( '<!-- wp:where-to-buy/item {"itemId":12} /-->', '<!-- wp:bignall-recommendation-shelf/item {"itemId":12} /-->' ),
			'other shortcode' => array( '[where_to_buy_lunch]', '[where_to_buy_lunch]' ),
			'plain text'     => array( 'where_to_buy and /where-to-buy/', 'where_to_buy and /where-to-buy/' ),
		);
	}
}
