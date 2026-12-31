<?php
/**
 * @package BignallRS
 */

declare(strict_types=1);

use BignallRS\SharedPosts;
use BignallRS\Shares;
use PHPUnit\Framework\TestCase;

final class SharedPostsTest extends TestCase {

	public function test_knows_the_network_from_the_address(): void {
		$this->assertSame( 'bluesky', SharedPosts::network( 'https://bsky.app/profile/a.bsky.social/post/3n' ) );
		$this->assertSame( 'mastodon', SharedPosts::network( 'https://mastodon.social/@bignall/117882481004410553' ) );
		$this->assertSame( 'facebook', SharedPosts::network( 'https://www.facebook.com/groups/1/posts/2' ) );
		$this->assertSame( 'x', SharedPosts::network( 'https://x.com/a/status/123456789' ) );
		$this->assertSame( '', SharedPosts::network( 'https://notx.com/a' ) );
		$this->assertSame( '', SharedPosts::network( 'https://medium.com/@a/some-post-123456789' ) );
	}

	public function test_shares_show_unless_turned_off(): void {
		$rows = Shares::clean( array( array( 'place' => 'A' ), array( 'place' => 'B', 'show' => '0' ), array( 'place' => 'C', 'show' => '1' ), array( 'place' => 'D', 'show' => false ) ) );
		$this->assertSame( array( true, false, true, false ), array_column( $rows, 'show' ) );
	}

	public function test_words_leave_out_this_sites_own_address(): void {
		$text = "Hello.\n\n#One #Two\n\nhttps://example.com/items/lamp/";
		$this->assertSame( "Hello.\n\n#One #Two", SharedPosts::words( $text, 'https://www.example.com' ) );
		$this->assertSame( 'See notexample.com/a', SharedPosts::words( 'See notexample.com/a', 'https://example.com' ) );
		$this->assertSame( 'See https://other.test/a', SharedPosts::words( 'See https://other.test/a', 'https://example.com' ) );
	}

	public function test_a_share_keeps_what_the_post_says(): void {
		$row = Shares::clean( array( array( 'text' => "One\r\n\r\nTwo", 'author' => '@me' ) ) )[0];
		$this->assertSame( array( "One\n\nTwo", '@me' ), array( $row['text'], $row['author'] ) );
	}
}
