<?php
/**
 * @package BignallRS
 */

declare(strict_types=1);

use BignallRS\Shares;
use PHPUnit\Framework\TestCase;

final class SharesTest extends TestCase {

	public function test_sorts_newest_first_and_drops_empty_rows(): void {
		$rows = Shares::clean(
			array(
				array( 'date' => '2026-12-01', 'place' => 'Facebook' ),
				array( 'date' => '2026-12-31', 'place' => '', 'url' => '', 'note' => ' ' ),
				array( 'date' => '2026-12-30', 'place' => 'Bluesky', 'url' => 'https://example.com/a%20b' ),
				'junk',
			)
		);
		$this->assertSame( array( 'Bluesky', 'Facebook' ), array_column( $rows, 'place' ) );
		$this->assertSame( 'https://example.com/a%20b', $rows[0]['url'] );
	}

	public function test_adds_https_to_an_address_without_it(): void {
		$rows = Shares::clean(
			array(
				array( 'place' => 'A', 'url' => 'facebook.com/groups/1' ),
			)
		);
		$this->assertSame( array( 'https://facebook.com/groups/1' ), array_column( $rows, 'url' ) );
	}

	public function test_an_impossible_date_is_left_blank(): void {
		$rows = Shares::clean( array( array( 'date' => '2026-02-30', 'place' => 'X' ), array( 'date' => 'yesterday', 'place' => 'Y' ) ) );
		$this->assertSame( array( '', '' ), array_column( $rows, 'date' ) );
	}
}
