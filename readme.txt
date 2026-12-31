=== Bignall Recommendation Shelf ===
Contributors: bignall
Donate link: https://rbcreativesolutions.net/support/?plugin=bignall-recommendation-shelf
Tags: recommendations, affiliate, product, amazon, disclosure
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.25.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A shelf of the things you recommend: each with a photo, a short description and buttons to where to get it, with affiliate disclosures built in.

== Description ==

Website and guide: https://bignall.github.io/bignall-recommendation-shelf/

Bignall Recommendation Shelf keeps your recommendations in one place: the books, gear and tools you'd point a friend to. Each pick has its own page, they're listed together on a list page, and you can place any of them in a post.

* A Recommendation Shelf menu with its own items at /recommendations/your-item/, a list page at /recommendations/ and categories at /recommendations/category/name/. The address can be changed in settings. Each item has a title, your photo (featured image), a short description and optional longer notes.
* Link sources are set up once in Recommendation Shelf → Link Sources: the stores, marketplaces and sites your links go to, each with a name, a button image and the domains its links must go to. Mark the ones that are affiliate links, and add an affiliate tag (such as Amazon's tag=you-20, added to links that don't have it) and an extra disclosure (Amazon's "As an Amazon Associate I earn from qualifying purchases." comes filled in).
* Store pages: give a link source a description or a review and it gets its own page at /recommendations/store/name/, with its link and every item that links to it. Each source also has private notes and a link to its affiliate page, which only you see.
* On each item, choose Add a link, pick where it goes, and paste the link. Drag the links into the order they should show. A link only shows when it's a full web address on one of its source's domains, and the editor says which links show and why the others don't.
* The item editor is in tabs: Links, Description, Review, Social posts and Shared, with add-ons adding their own.
* Buttons use the source's image. Sources without one use the default image with the name beside it, or a text button when there's no default image either.
* Affiliate links carry rel="sponsored nofollow noopener", and the disclosure note ("Note: Commissions may be earned from the links above.", editable) shows right under the buttons whenever at least one of them is an affiliate link, plus each shown source's extra disclosure.
* Works with Bignall Offer Links: any link can use one of its cloaked /go/ links instead of a pasted address. Clicks are counted by the cloaker with the item's slug as the sub-ID, and links the cloaker marks dead (paused, banned, ended) are hidden.
* Social posts on each item: a short post (Bluesky, X, Threads, Mastodon), a longer post (Facebook, LinkedIn, Pinterest) and hashtags, with a "Reviewed" tick. Other plugins (such as RB Site Kit) post only reviewed items. The Items list has a Social column and filter.
* Password-protected items keep their links hidden until the password is entered.
* Move or back up: export everything to one file and import it on another site.

Bignall Recommendation Shelf was called Where to Buy before version 0.15.0. Updating moves everything over: see the changelog.

== Installation ==

1. Install from Plugins → Add New, or upload the zip.
2. Recommendation Shelf → Link Sources: check the sources, mark the affiliate ones and add your affiliate tags (for example Amazon's tag).
3. Recommendation Shelf → Add Item: add a photo, a short description, and a link for each place that has it.
4. Put the item on a page with the "Recommendation Shelf item" block or a shortcode, or link to its own page.

== Frequently Asked Questions ==

= Do I need affiliate links? =

No. A link source can be any site. Only sources marked as affiliate links get the sponsored marking, your tag and the disclosure note.

= I used Where to Buy. What happens when I install Bignall Recommendation Shelf? =

Recommendation Shelf moves your items, categories, link sources, settings and saved templates to its own names, keeps your item addresses, and turns Where to Buy off. Its blocks and shortcodes in your posts, templates and widgets are updated to the new names too. Custom code that uses the old hooks needs the new names, listed under Hooks below.

== Add-ons ==

Two free add-ons from RB Creative Solutions. Recommendation Shelf is complete without them.

* [Bignall Recommendation Shelf Affiliate Tools](https://rbcreativesolutions.net/bignall-recommendation-shelf-affiliate-tools/) writes item descriptions and social posts with AI (with your own Anthropic API key), turns your WarriorPlus and JVZoo offers into items, cloaks links from the item screen, counts clicks for each item and link, and emails you when a link stops paying. Needs Bignall Offer Links.
* [Bignall Recommendation Shelf Templates](https://rbcreativesolutions.net/bignall-recommendation-shelf-templates/) adds ready-made item and list pages in two layouts, for Etch or any block theme.

== Placing items ==

On an item's own page the buy box is added after the content (turn this off in settings if your template places it).

Blocks: "Recommendation Shelf item" (choose an item; show the full card or just the buttons) and "Recommendation Shelf: Buttons" (the buttons for the current item, for templates and Query Loops; heading and disclosure notes can be switched off).

Templates: with a block theme on WordPress 6.7+, the plugin supplies basic templates for an item's page, the list page (also used for categories) and store pages. Your theme's own templates, or ones you edit in the Site Editor, take over. Turn them off with the `bignall_rs_block_templates` filter. The list page title, introduction and disclosure are set in General Settings → List page.

Shortcodes:

    [bignall_rs id="12"]                                        card: photo, title, description, buttons
    [bignall_rs slug="everyday-harness" show="buttons"]         just the buy box
    [bignall_rs_buttons]                                        buy box for the current item (for templates)
    [bignall_rs_buttons heading="" notes="0"]                   just the buttons, no heading or notes
    [bignall_rs_list category="service-dog-gear" count="6"]    grid of cards; orderby, order, buttons="0"
    [bignall_rs_intro]                                          list page introduction (not on category pages)
    [bignall_rs_disclosure]                                     list page disclosure, link and source disclosures
    [bignall_rs_back label="← All items"]                      link back to the list page
    [bignall_rs_categories all="Everything"]                    links to the list page and each category
    [bignall_rs_review]                                         the current item's review; add id="12" for another item's, heading="" to leave out the heading
    [bignall_rs_shared]                                         the posts you've shared the current item in, as cards; add id="12" or heading="" as above
    [bignall_rs_store]                                          the current store page's images, description, link and review
    [bignall_rs_store id="amazon" show="about"]                 a chosen store's, anywhere; show="about" or "review" for one part

The shortcodes from before 0.15.0 ([where_to_buy …]) are changed to these names in your posts, templates and widgets when you update.

REST: items are at /wp-json/wp/v2/bignall_rs_item with a read-only `bignall_rs_buttons` field (store, name, url, image).

== Styling ==

Colours follow Automatic.css tokens (--primary, --text-dark, --text-light) when present. Override --wtb-ink, --wtb-accent, --wtb-accent-ink, --wtb-surface, --wtb-line, --wtb-radius and --wtb-button-height on .wtb-box / .wtb-item to restyle. Classes: .wtb-box, .wtb-box__heading, .wtb-box__stores, .wtb-store (--image, --default, --text, --{source-id}), .wtb-box__note, .wtb-item, .wtb-item__photo, .wtb-item__title, .wtb-item__desc, .wtb-items. The class names are unchanged from Where to Buy, so existing styles keep working.

== Hooks ==

* `bignall_rs_item_slug` (default: the slug from settings): URL base.
* `bignall_rs_buttons( $buttons, $item_id )`: filter the buttons that show.
* `bignall_rs_item_tabs( $tabs, $post )`: add tabs to the item editor. Each tab is an array with `id`, `label` and `render` (called with the item), and optional `badge` and `attention`.
* `bignall_rs_item_link_fields( $source, $entry, $post )`: print extra fields under a link in the item editor.
* `bignall_rs_item_links_saved( $post_id, $links, $submitted )`: runs after the item editor saves the links. `$submitted` holds the posted rows, each value already sanitized as plain text.
* `bignall_rs_box_html( $html, $item_id )`, `bignall_rs_card_html( $html, $item_id )`, `bignall_rs_disclosure_html( $html )`: filter the output.
* `bignall_rs_review_html( $html, $item_id )`: filter an item's review.
* `bignall_rs_store_html( $html, $store, $show )`: filter a store's section on its page.
* `bignall_rs_block_templates` (default true): register the basic block theme templates.
* `bignall_rs_link_sources_top`: print something at the top of Link Sources.
* `bignall_rs_shared_html( $html, $item_id )`: filter an item's shared posts.
* `bignall_rs_look_up_shared_post( $allowed, $url )`: return false to leave a shared post's words off its card, and not ask its network for them.
* `bignall_rs_review_box_bottom( $post )`: add to the end of the Review tab.
* `bignall_rs_social_box_top( $post )`, `bignall_rs_social_box_saved( $post_id, $submitted )`: add fields to the Social posts tab and save them.
* `bignall_rs_normalize_store_url( $url, $pasted_url, $source )`, `bignall_rs_resolve_amazon_short_links` (default true), `bignall_rs_item_block_editor` (default false).

The names from before 0.15.0 (`where_to_buy_…` and `wtb_…`) no longer work: use these instead.

== Notes ==

* Use your own photos. Amazon's Associates agreement doesn't allow downloading and re-hosting its product images.
* Logos for the common stores are a separate download: https://github.com/bignall/bignall-recommendation-shelf/releases/latest/download/bignall-recommendation-shelf-store-logos.zip (public domain files from Wikimedia Commons). They are trademarks; check each store's brand rules before using theirs.
* Long list? The list paging snippet is a separate download: https://github.com/bignall/bignall-recommendation-shelf/releases/latest/download/bignall-recommendation-shelf-list-paging.zip. It splits your list page into pages search engines can index and adds a Show more button. Instructions are in the zip and at https://bignall.github.io/bignall-recommendation-shelf/guide.html#paging

== External services ==

Recommendation Shelf makes these outside requests. When you save an Amazon short link (amzn.to or a.co) on an item, it asks that address where it redirects, so it can save the full Amazon link with your tag. Only the short link is sent, and only when you save an item. Amazon's terms: https://www.amazon.com/gp/help/customer/display.html?nodeId=508088 and privacy notice: https://www.amazon.com/gp/help/customer/display.html?nodeId=468496. Turn this off with the `bignall_rs_resolve_amazon_short_links` filter.

When you save an item whose Shared tab has a link that's set to show on the item's page, it looks up that post's public text and author on the network the link is for, so its card can show them. It does the same shortly after another plugin records a share, or after an import. Only the post's address or id is sent, by your site and never by visitors' browsers. Untick "Show on the item's page" to stop it for a post, or use the `bignall_rs_look_up_shared_post` filter to stop it altogether. The networks it can ask:

* Bluesky, at public.api.bsky.app. Terms: https://bsky.social/about/support/tos and privacy policy: https://bsky.social/about/support/privacy-policy
* The Mastodon site the link is on, such as mastodon.social. Each has its own terms and privacy policy, at /about and /privacy-policy on that site.
* Sites WordPress itself can embed, such as X, TikTok, YouTube, Pinterest and Reddit, in the same way as when you paste their address into a post. WordPress lists them, and each one's own terms and privacy policy apply: https://wordpress.org/documentation/article/embeds/

If you choose to register (free, optional, from the box on the settings screens or the About page), Recommendation Shelf sends your name, email address, site address, plugin version, WordPress version and language to RB Creative Solutions at rbcreativesolutions.net, and only when you submit the form. Nothing is sent if you don't register, and the plugin works the same either way. You confirm your address by email first. Registering means occasional emails about plugin updates; regular tips and news need their own tick box. Every email has an unsubscribe link. Privacy policy: https://rbcreativesolutions.net/privacy-policy/

Nothing else is sent anywhere. The deactivation survey keeps answers on your own site.

== Screenshots ==

1. An item on a post: your photo, a short description, a button for each link and the disclosure note.
2. Editing an item: add a link from a link source, put the links in order, and see which will show and why the others won't.
3. Link Sources: each source opens to its domains, links, button image, affiliate tag and extra disclosure.

== Changelog ==

= 0.25.0 =
* Item pages can show the posts you've shared an item in, as cards after the review. Each card has the post's own words where the network allows it (Bluesky, Mastodon, X and others), the date and a link to it. Nothing from the networks loads in your visitors' browsers.
* The Shared tab has a "Show on the item's page" box for each share. Only shares with a link show.
* New setting (General Settings, Item pages) to leave the cards out, and the [bignall_rs_shared] shortcode to place them yourself.

= 0.24.0 =
* New Shared tab on the item editor: keep track of where you've shared an item, with the date, a link to the post and a note. Only you see it.
* The Items list says how often an item was shared and when it was last, and you can filter it by Shared or Not shared yet.
* For other plugins: `BignallRS\Shares::add()` records a share.

= 0.23.5 =
* General Settings: the uninstall option has a tab of its own. If you choose to delete your data with the plugin, the tab shows a red mark, and saving asks you to confirm first.
* Fixed: saving General Settings while To-do Hub was off also turned off adding tasks to it.

= 0.23.4 =
* With Bignall Offer Links 0.9.2 or newer active, Link Sources and Categories have a link to its Shelf Sync page, where you can copy categories and link sources between the two plugins.
* New action `bignall_rs_link_sources_top`: print something at the top of Link Sources.

= 0.23.3 =
* The All Items screen is now headed Recommendations instead of Picks. So is your list page, unless you've given it a title in General Settings → List page.
* New sites start with the address /recommendations/ instead of /picks/. If the site already has a page there, it starts with /picks/, so that page keeps working. Sites already using the plugin keep their address.
* The heading above the items on store pages is now "Recommendations from this store" in the basic block theme template.

= 0.23.1 =
* New: a Setup Checklist, first in the Recommendation Shelf menu, with a progress bar. Steps tick themselves as you finish them, and ones that aren't for you can be skipped. It leaves the menu when everything is done, or when you hide it, and you can open it again from Help or About.

= 0.22.3 =
* The line at the bottom of the Help and About pages is now on every Recommendation Shelf screen.

= 0.22.2 =
* RB Creative Solutions is now a link in the line at the bottom of the Help and About pages.

= 0.22.1 =
* New: Recommendation Shelf → Help answers common questions, with links to the settings each answer is about, and gives you your version details to copy when you ask in the support forum.
* Fixed: the short description repair from 0.21.1 missed one way of writing an apostrophe. Updating runs it again.

= 0.21.1 =
* Fixed: saving an item turned apostrophes, quotes and & in its short description into codes such as &#039;, with more added each time. Updating also repairs descriptions this has already happened to.

= 0.21.0 =
* About page: each plugin shows whether it's installed or active, with a button to download or activate it. The courses have buttons too.
* About page: a new footer with support and guide links, and a link to rate Recommendation Shelf.

= 0.20.1 =
* New About page, last in the Recommendation Shelf menu: links to get started, free registration, how to support development, the free add-ons and plugins that work with Recommendation Shelf, and free courses.

= 0.19.0 =
* Hide one link on one item: tick "Hide this link on this item" in the Links tab. The link stays saved, and the store's links on your other items still show.
* "Visit this offer" under each link in the Links tab opens the store's page in a new tab. It goes straight there, so your own visits aren't counted as clicks on a cloaked link.
* Fixed: the cloaked link menu stopped at 500 links, so on sites with more, some couldn't be chosen, and one already in use showed as "Link #123 (unavailable)".
* Fixed: wide store logos were cut off at the sides in the Links tab.

= 0.18.0 =
* The Review tab has the same editor as the full description, with formatting, links and images. Reviews you've already written stay as they are.
* New Other reviews field in the Review tab: links to other people's reviews of the item, one per line, each with an optional note. They're for your reference and aren't shown on the site. They're included in Move or back up.
* For add-ons: the `bignall_rs_review_box_bottom` hook, and `BignallRS\Reviews::links()`.

= 0.17.4 =
* Store pages: a link source with a description or a review gets its own page, such as /picks/store/amazon/, with its featured image, button image, description, main link, review and every item that links to it. Sources without either don't get a page.
* Link Sources is tidier: each source is a bar with its button image and name that opens to its settings.
* New fields for each link source: main store link, featured image, store description and store review (both can use HTML), and two only you see, an affiliate or information page and private notes. They're all included in Move or back up.
* Reviews: items have a Review tab for what you think of them. The review shows under its own heading after the full description on the item's page, in any theme or template.
* The item editor's Description tab has the short description and the full description (it was called Longer notes, below the tabs). Each tab starts with its title.
* New shortcodes [bignall_rs_store] and [bignall_rs_review], and filters `bignall_rs_store_html` and `bignall_rs_review_html`.
* The list paging download covers store pages too. If you use it, replace your copy of the snippet.

= 0.16.1 =
* Works with Bignall Offer Links, the new name of Offer Link Cloaker. Versions from before the rename keep working too.

= 0.16.0 =
* New list paging download for long lists: a snippet that splits your list page and category pages into pages search engines can index, with a Show more button that loads the next items onto the same page. It's a separate download, linked with instructions from General Settings → List page.

= 0.15.0 =
* Where to Buy is now Bignall Recommendation Shelf, a name that fits what it's for: a shelf of the things you recommend. Installing it moves your items, categories, link sources, settings and saved templates over, keeps item addresses as they are, and turns Where to Buy off. Shortcodes, blocks and hooks have new names (`bignall_rs_…`). The ones in your posts, templates and widgets are changed for you; custom code needs the new hook names.
* Stores are now link sources, and each one says whether its links are affiliate links. Only affiliate links are marked sponsored, get your tag, and bring up the disclosure note.
* The item editor is in tabs: Links, Short description and Social posts. Links: choose Add a link and pick where it goes, instead of a row for every store, and drag the links into the order they show.
* General Settings is in tabs too, with Move or back up and the add-ons in their own tabs.
* Password-protected items keep their links hidden (buy box, block, shortcodes and REST) until the password is entered.
* A link may start with http:// as well as https://, and the editor now says so.
* Add-ons get the submitted link and social fields already sanitized.
* Built on WP Foundation 0.1.11.

= 0.14.1 =
* Where to Buy Pro and Where to Buy Templates are now free. The Add-ons box and readme say so, and mention Pro's Write with AI.
* Readme: the filter for the block templates is `where_to_buy_block_templates`.

= 0.14.0 =
* Hooks now start with `where_to_buy_` instead of `wtb_`, for example `where_to_buy_buttons`. The old names still work and show a deprecation notice when debugging is on.
* Clearer readme for WordPress.org: what registering sends, screenshots and licence.

= 0.13.2 =
* Registered with the wrong address? The support box now has a link to register with a different email.
* Built on WP Foundation 0.1.10.

= 0.13.1 =
* Registering now sends a confirmation email, and the support box tells you to click its link (and to check your spam folder).
* The registration form says registering means occasional emails about plugin updates; the tick box is for regular tips and news on top of that.
* If you hide the support box, a Show the support box link in the admin footer brings it back.
* Built on WP Foundation 0.1.9.

= 0.13.0 =
* A support box on the General Settings and Store Settings screens, with optional free registration. Registering is never needed to use the plugin, nothing is sent until you submit the form, and each user can hide the box.
* Built on WP Foundation 0.1.8.

= 0.12.0 =
* Social posts on items: short post, longer post, hashtags and a Reviewed tick, with a Social column, filter and REST fields. WhereToBuy\Social::get(), ::isReady() and ::readyItems() for other plugins (RB Site Kit posts only reviewed items).
* Hooks for add-ons in the Social posts box: wtb_social_box_top and wtb_social_box_saved. Where to Buy Pro adds Write with AI there.
* Built on WP Foundation 0.1.6; Strauss now runs from tools/strauss.

= 0.11.0 =
* Ready for WordPress.org: tested with WordPress 7.1, an External services section in this readme, and fixes from Plugin Check.
* Links to the paid add-ons, Where to Buy Pro and Where to Buy Templates: under the plugin on the Plugins screen and in a short Add-ons box at the bottom of General Settings. Each one disappears once that add-on is active.

= 0.10.0 =
* New hooks for add-ons: `wtb_item_link_fields` (extra fields under a store's link in the item editor) and `wtb_item_links_saved` (after the links are saved).

= 0.9.1 =
* The store logos download now covers Etsy, Barnes & Noble, The Home Depot, Lowe's, Costco, Petco and PetSmart too (with white versions of Petco and Barnes & Noble), and Add logos from your computer matches them to those stores.

= 0.9.0 =
* Add store now offers a list of known stores with their domains filled in (Amazon, Walmart, Best Buy, Target, Chewy, eBay, Etsy, Bookshop.org, Barnes & Noble, The Home Depot, Lowe's, Costco, Petco, PetSmart, REI), or a blank store for your own. Stores you already have are crossed out.
* Button images can be uploaded straight from your computer: Upload on each store adds the file to the Media Library and uses it.
* Add logos from your computer: pick several logos at once (such as the store logos download) and each goes to the store it's named after.

= 0.8.0 =
* eBay is one of the stores new installs start with (domains ebay.com and ebay.us). Existing sites can add it in Store Settings.
* Store logos are now a separate download, linked from Store Settings: Amazon, Walmart, Best Buy, Target, Chewy and eBay, with icon and white versions where available.

= 0.7.0 =
* Move or back up (General Settings): export everything to one file, and import it on another site. The file holds your stores (affiliate tags, disclosures, button images), settings, categories, and every item with its links and images, with the images inside the file. Importing matches stores by name, skips items that are already there, keeps the new site's URL slug, and matches cloaked links by name or links straight to the store.
* Moved to (General Settings → Web address): after a move, the old site's item, list and category pages redirect to the same page on the new site (301).

= 0.6.1 =
* The plugin's author is now RB Creative Solutions.

= 0.6.0 =
* Works with To-do Hub: adds "Fix store links on <item>" when a published item's store links don't all show (high priority when no button shows), and "Review N items waiting for approval" while items are pending. Tasks are marked done when fixed. Checked on save, when store settings change, and daily. Turn off under General Settings → To-do list.

= 0.5.0 =
* Basic templates for block themes (WordPress 6.7+): an item's page and the list page, used until your theme or the Site Editor provides its own.
* New "Where to Buy: Store buttons" block for templates and Query Loops.
* General Settings → List page: title, introduction, disclosure and disclosure page. New shortcodes [where_to_buy_intro], [where_to_buy_disclosure], [where_to_buy_back] and [where_to_buy_categories]; [where_to_buy_buttons] takes notes="0".
* The buy box is no longer added twice when a template already shows it above the content.

= 0.4.2 =
* Category pages use the Where to Buy list page's template when the theme has no category template, instead of the theme's bare default. A taxonomy-wtb_item_category template in the theme still takes over.

= 0.4.1 =
* Fixed category pages such as /where-to-buy/category/books/ showing "not found". The item address rules were catching them first.

= 0.4.0 =
* Amazon product links are shortened when an item is saved: search tracking is dropped and the link becomes amazon.com/dp/ASIN/?tag=yourtag, keeping the link's own tag or your Amazon tag from Store Settings. Works for other Amazon sites and for amzn.to and a.co links. Turn it off with "Shorten Amazon links" in General Settings, or with the `wtb_normalize_store_url` filter.

= 0.3.1 =
* Items use the classic editor, with the short description and store links right under the title. Use the `wtb_item_block_editor` filter to switch back.

= 0.3.0 =
* Settings split into General Settings (web address, buy box) and Store Settings (stores and the default button image).

= 0.2.0 =
* Renamed Picks to Where to Buy. Default address is now /where-to-buy/, and it can be changed in settings. Shortcodes are now [where_to_buy], [where_to_buy_buttons] and [where_to_buy_list]. Existing items and blocks are moved over on upgrade.
* Fixed a "translation loading was triggered too early" notice on activation.

= 0.1.0 =
* First version.
