# List paging for Recommendation Shelf

For when your recommendations list gets long. It splits the list into pages:

- **For visitors:** a **Show more** button loads the next items onto the same page.
- **For search engines:** each page also has its own address, such as `/recommendations/page/2/`, linked by page numbers under the button.

Category and store pages work the same way. Nothing shows until there are more items than fit on one page.

**Do you need it?** If you use the plugin's own block theme list page, you already have separate pages with previous, next and number links. Use this if you want the Show more button too, or if your list page comes from Etch, a page builder or your own theme.

## 1. Add the snippet

**With the Code Snippets plugin:** go to **Snippets → Import**, choose `list-paging.code-snippets.json`, then turn on **Recommendation Shelf: list paging** in your list of snippets.

**Without it:** copy everything in `list-paging.php` after the first line (`<?php`) into your snippets plugin, set to run on the front end, or to the end of your child theme's `functions.php`.

## 2. Add the button to your list page

Put this shortcode right under the list, in the template for your list page:

```
[bignall_rs_pages]
```

- **Etch:** open your list page template and add a Raw HTML element after the list, outside the loop, with the shortcode in it. If the shortcode shows as plain text or comes up empty, allow unsafe HTML on that element.
- **Block themes:** go to **Appearance → Editor → Templates** and open the Recommendation Shelf list template. Inside the Query Loop, replace the Pagination block with a Shortcode block.
- **Page builders:** add a shortcode element under the list. The list has to show the page's own query, often called the "current query" or "main query".
- **Your own PHP template:** add `<?php echo do_shortcode( '[bignall_rs_pages]' ); ?>` after the loop.

## 3. Set how many items to a page

It's 24. To change it, edit `$per_page = 24;` near the top of the snippet.

**If your template has its own number, set it to the same one.** In Etch that's the `$count` on the list's loop (24 in the Recommendation Shelf Templates designs). If the two don't match, some items are skipped or pages come up empty. Block themes use the snippet's number, so there's nothing else to change.

For a grid, pick a number that divides by your columns: 12, 24 and 36 fill two, three or four columns.

## Options

| Option | What it does |
|---|---|
| `button="More picks"` | The button's text. |
| `list=".my-grid"` | The CSS selector of the element that directly holds the items. Needed when the list isn't a Recommendation Shelf Templates design or a block theme's Query Loop. |

Example: `[bignall_rs_pages button="More picks" list=".my-grid"]`

The button and numbers use your theme's font and text color. To restyle them, use `.wtb-pages`, `.wtb-pages__more` and `.wtb-pages__numbers`.

## Check that it works

1. Set `$per_page` (and your template's number) to something small, like 3, and clear your site's cache.
2. Open your list page and click **Show more**. The next items should appear under the others.
3. Open `/recommendations/page/2/`, with your own list address in place of `recommendations`. It should show the second set of items.
4. Put the numbers back and clear the cache again.

If **Show more** opens the next page instead of adding to this one, the list wasn't found: set the `list` option.

## Removing it

Turn off the snippet and take the shortcode out of your template. Your items aren't affected.
