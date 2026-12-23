<?php
/**
 * List paging for Bignall Recommendation Shelf.
 *
 * Splits a long recommendations list into pages with their own addresses (/page/2/ and so on),
 * so search engines can index them, and adds a button that loads the next page onto the same page.
 *
 * Turn it on with a snippets plugin or your child theme's functions.php, then put
 * [bignall_rs_pages] under the list in your list page template. See README.md.
 */

add_action( 'pre_get_posts', function ( $query ) {
	// How many items to a page. If your template sets its own number, make the two match.
	$per_page = 24;

	if ( is_admin() || ! $query->is_main_query() || $query->is_feed() ) {
		return;
	}
	if ( $query->is_post_type_archive( 'bignall_rs_item' ) || $query->is_tax( array( 'bignall_rs_category', 'bignall_rs_store' ) ) ) {
		$query->set( 'posts_per_page', $per_page );
	}
} );

/*
 * [bignall_rs_pages] prints the button and the page numbers, or nothing when everything fits on one page.
 *   button  The button's text.
 *   list    CSS selector of the element that directly holds the items, if yours isn't found.
 */
add_shortcode( 'bignall_rs_pages', function ( $atts ) {
	global $wp_query;

	$atts  = shortcode_atts(
		array(
			'button' => 'Show more',
			'list'   => '.wtb-grid, .wtb-rows, .wp-block-post-template',
		),
		$atts,
		'bignall_rs_pages'
	);
	$total = (int) $wp_query->max_num_pages;
	if ( $total < 2 || ! ( is_post_type_archive( 'bignall_rs_item' ) || is_tax( array( 'bignall_rs_category', 'bignall_rs_store' ) ) ) ) {
		return '';
	}

	// Leave out tracking codes such as ?utm_source=, so each page has one address.
	$link = static function ( $number ) {
		$url = get_pagenum_link( $number, false );
		return get_option( 'permalink_structure' ) ? strtok( $url, '?' ) : $url;
	};
	$page = max( 1, (int) get_query_var( 'paged' ) );
	$html = '<nav class="wtb-pages" aria-label="Pages" data-list="' . esc_attr( $atts['list'] ) . '">';
	if ( $page < $total ) {
		$html .= sprintf( '<a class="wtb-pages__more" rel="next" href="%s">%s</a>', esc_url( $link( $page + 1 ) ), esc_html( $atts['button'] ) );
	}
	$html .= '<div class="wtb-pages__numbers">';
	for ( $i = 1; $i <= $total; $i++ ) {
		$html .= sprintf( '<a href="%1$s" aria-label="Page %2$d"%3$s>%2$d</a>', esc_url( $link( $i ) ), $i, $i === $page ? ' aria-current="page"' : '' );
	}
	return $html . '</div></nav>';
} );

/* The look, using your theme's own font and text color. */
add_action( 'wp_head', function () {
	if ( ! is_post_type_archive( 'bignall_rs_item' ) && ! is_tax( array( 'bignall_rs_category', 'bignall_rs_store' ) ) ) {
		return;
	}
	?>
<style>
.wtb-pages { display: flex; flex-direction: column; align-items: center; gap: 1.25rem; margin-block-start: 3rem; }
.wtb-pages a { color: inherit; text-decoration: none; }
.wtb-pages a:hover { text-decoration: underline; text-underline-offset: 0.25em; }
.wtb-pages a:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
.wtb-pages__more { padding: 0.75em 1.6em; border: 1px solid currentColor; border-radius: 999px; }
.wtb-pages__more[aria-busy] { opacity: 0.6; }
.wtb-pages__numbers { display: flex; flex-wrap: wrap; justify-content: center; gap: 0.5rem; }
.wtb-pages__numbers a { min-inline-size: 2.25em; padding: 0.35em 0.5em; border-radius: 0.4em; text-align: center; }
.wtb-pages__numbers a[aria-current="page"] { background-color: color-mix(in srgb, currentColor 14%, transparent); }
</style>
	<?php
} );

/* The button adds the next page's items here. Without JavaScript it opens the next page instead. */
add_action( 'wp_footer', function () {
	if ( ! is_post_type_archive( 'bignall_rs_item' ) && ! is_tax( array( 'bignall_rs_category', 'bignall_rs_store' ) ) ) {
		return;
	}
	?>
<script type="module">
document.addEventListener('click', async (event) => {
	const more = event.target.closest('.wtb-pages__more');
	if (!more || event.metaKey || event.ctrlKey || event.shiftKey) return;
	const pages = more.closest('.wtb-pages');
	const list = document.querySelector(pages.dataset.list);
	if (!list) return;
	event.preventDefault();
	if (more.hasAttribute('aria-busy')) return;
	more.setAttribute('aria-busy', 'true');
	try {
		const response = await fetch(more.href);
		if (!response.ok) throw new Error(response.status);
		const next = new DOMParser().parseFromString(await response.text(), 'text/html');
		const items = [...(next.querySelector(pages.dataset.list)?.children ?? [])];
		if (!items.length) throw new Error('No items');
		list.append(...items);
		pages.replaceChildren(...(next.querySelector('.wtb-pages')?.childNodes ?? []));
		items[0].querySelector('a:not([tabindex="-1"])')?.focus({ preventScroll: true });
	} catch {
		location.href = more.href;
	}
});
</script>
	<?php
} );
