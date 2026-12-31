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

	public function test_an_answer_without_a_post_is_not_a_post(): void {
		$this->assertSame( 'failed', SharedPosts::readBluesky( null )['status'] );
		$this->assertSame( 'missing', SharedPosts::readBluesky( array( 'posts' => array() ) )['status'] );
		$this->assertSame( 'failed', SharedPosts::readMastodon( null, 'm.example' )['status'] );
		$this->assertSame( 'none', SharedPosts::readMastodon( array( 'content' => '<p>Hi</p>', 'visibility' => 'private' ), 'm.example' )['status'] );
		$this->assertSame( 'none', SharedPosts::readBluesky( array( 'posts' => array( array( 'author' => array( 'labels' => array( array( 'val' => '!no-unauthenticated' ) ) ), 'record' => array( 'text' => 'Hi' ) ) ) ) )['status'] );
	}
}
