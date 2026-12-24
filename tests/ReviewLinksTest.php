<?php
/**
 * @package BignallRS
 */

declare(strict_types=1);

use BignallRS\Reviews;
use PHPUnit\Framework\TestCase;

final class ReviewLinksTest extends TestCase {

	public function test_reads_a_link_per_line_with_notes(): void {
		$links = Reviews::parseLinks( "https://example.com/review?a=1%20b\r\n\r\nhttps://example.org/x  good on sizing\nThe one in the magazine https://example.net/m\n" );
		$this->assertSame(
			array(
				array( 'url' => 'https://example.com/review?a=1%20b', 'note' => '' ),
				array( 'url' => 'https://example.org/x', 'note' => 'good on sizing' ),
				array( 'url' => 'https://example.net/m', 'note' => 'The one in the magazine' ),
			),
			$links
		);
	}

	public function test_keeps_lines_without_a_link_and_splits_several_links(): void {
		$links = Reviews::parseLinks( "Ask Sam about theirs\nhttps://example.com/a, https://example.com/b" );
		$this->assertSame( array( '', 'https://example.com/a', 'https://example.com/b' ), array_column( $links, 'url' ) );
		$this->assertSame( 'Ask Sam about theirs', $links[0]['note'] );
	}

	public function test_text_round_trips(): void {
		$text = "https://example.com/a%2Fb good on sizing\nA note alone\nhttps://example.org/";
		$this->assertSame( $text, Reviews::linksText( Reviews::parseLinks( $text ) ) );
		$this->assertSame( array(), Reviews::parseLinks( " \n\n" ) );
	}
}
