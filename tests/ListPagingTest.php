<?php
/**
 * The separate list paging download (list-paging/) keeps up with the plugin.
 *
 * @package BignallRS
 */

declare(strict_types=1);

namespace BignallRS\Tests;

use BignallRS\Items;
use BignallRS\StorePages;
use PHPUnit\Framework\TestCase;

final class ListPagingTest extends TestCase {

	private const SNIPPET = __DIR__ . '/../list-paging/list-paging.php';

	public function testUsesThePluginsPostTypeAndTaxonomy(): void {
		$code = (string) file_get_contents( self::SNIPPET );
		preg_match_all( "/is_post_type_archive\( '([^']+)' \)/", $code, $types );
		preg_match_all( "/is_tax\( array\( '([^']+)', '([^']+)' \) \)/", $code, $taxonomies );
		$this->assertSame( array( Items::POST_TYPE ), array_values( array_unique( $types[1] ) ) );
		$this->assertSame( array( Items::TAXONOMY ), array_values( array_unique( $taxonomies[1] ) ) );
		$this->assertSame( array( StorePages::TAXONOMY ), array_values( array_unique( $taxonomies[2] ) ) );
	}

	public function testImportFileHoldsTheSameCode(): void {
		$json    = (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/../bin/code-snippets-export.php' ) . ' ' . escapeshellarg( self::SNIPPET ) );
		$snippet = json_decode( $json, true, 512, JSON_THROW_ON_ERROR )['snippets'][0];
		$this->assertStringStartsWith( '/**', $snippet['code'] );
		$this->assertSame( trim( (string) file_get_contents( self::SNIPPET ) ), "<?php\n" . $snippet['code'] );
	}
}
