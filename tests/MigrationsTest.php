<?php
/**
 * @package BignallRS
 */

use BignallRS\Migrations;
use PHPUnit\Framework\TestCase;

final class MigrationsTest extends TestCase {

	public function test_undoes_any_number_of_layers(): void {
		$text = "I don't \"get\" R&D <em>it</em>";
		$bad  = $text;
		for ( $i = 0; $i < 4; $i++ ) {
			$bad = htmlspecialchars( $bad, ENT_QUOTES );
			$this->assertSame( $text, Migrations::unescape( $bad ) );
		}
	}

	public function test_knows_the_short_apostrophe_code(): void {
		foreach ( array( 'don&#39;t', 'don&amp;#39;t', 'don&amp;amp;#39;t' ) as $bad ) {
			$this->assertSame( "don't", Migrations::unescape( $bad ) );
		}
	}

	public function test_leaves_ordinary_text_alone(): void {
		foreach ( array( "Don't & won't", 'Salt &amp; pepper', 'Use &lt;b&gt; for bold', 'It&#8217;s', '' ) as $text ) {
			$this->assertSame( $text, Migrations::unescape( $text ) );
		}
	}
}
