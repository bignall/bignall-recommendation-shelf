<?php

declare(strict_types=1);

namespace BignallRS\Tests;

use BignallRS\Items;
use PHPUnit\Framework\TestCase;

final class ItemLinksTest extends TestCase {

	public function testHiddenIsStoredOnlyWhenSet(): void {
		$packed = Items::packLinks(
			array(
				'amazon' => array( 'url' => 'https://a.test/', 'alc' => 0, 'hidden' => false ),
				'ebay'   => array( 'url' => '', 'alc' => 7, 'hidden' => true ),
				'etsy'   => array( 'url' => 'https://e.test/', 'alc' => 0 ),
			)
		);
		self::assertSame(
			array(
				'amazon' => array( 'url' => 'https://a.test/', 'alc' => 0 ),
				'ebay'   => array( 'url' => '', 'alc' => 7, 'hidden' => true ),
				'etsy'   => array( 'url' => 'https://e.test/', 'alc' => 0 ),
			),
			$packed
		);
	}

	public function testEmptyLinksAreDroppedEvenIfHidden(): void {
		self::assertSame( array(), Items::packLinks( array( 'ebay' => array( 'url' => '', 'alc' => 0, 'hidden' => true ) ) ) );
	}
}
