<?php
/**
 * Print a Code Snippets import file (Snippets → Import) for the list paging snippet.
 * Usage: php bin/code-snippets-export.php list-paging/list-paging.php
 *
 * @package BignallRS
 */

declare(strict_types=1);

$source = (string) file_get_contents( $argv[1] );

echo json_encode(
	array(
		'generator'    => 'Code Snippets v3.6.0',
		'date_created' => gmdate( 'Y-m-d H:i' ),
		'snippets'     => array(
			array(
				'name'  => 'Recommendation Shelf: list paging',
				'desc'  => 'Splits a long recommendations list into pages and adds a Show more button. Put [bignall_rs_pages] under the list in your list page template.',
				'tags'  => array( 'recommendation-shelf' ),
				'scope' => 'front-end',
				'code'  => rtrim( (string) preg_replace( '/^<\?php\s*/', '', $source ) ),
			),
		),
	),
	JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
), "\n";
