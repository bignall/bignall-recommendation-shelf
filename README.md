# Recommendation Shelf

**Website and guide: https://bignall.github.io/bignall-recommendation-shelf/**

A WordPress plugin for the things you recommend: a shelf of picks, each with a photo, a short description and buttons to where to get it. Only links that work are shown, and affiliate links get their disclosure added for you. Recommendation Shelf was called Where to Buy before 0.15.0.

![An item in a blog post: photo, title, description, buttons and disclosure notes](site/assets/img/item-card.png)

- **Link sources, set up once:** the stores and sites your links go to, each with a button image, allowed domains and, for affiliate links, your tag and extra disclosure.
- **A page for each store:** add a description or a review to a link source and it gets its own page, with its link and every item you recommend from it.
- **Add a link, pick where it goes:** each item lists only its own links, in the order you drag them into.
- **Only working links show:** each link must go to its source's own site, and the editor says why any link is hidden.
- **Disclosures built in:** your note under the buttons whenever an affiliate link shows, plus Amazon's required Associates sentence whenever an Amazon button shows.
- **Place items anywhere:** item pages, a list page, the Recommendation Shelf blocks, and shortcodes.
- **Works with [Bignall Offer Links](https://bignall.github.io/bignall-offer-links/)** for counted, cloaked links.
- **Move to another site:** export everything to one file (images included) and import it elsewhere; the old site then redirects to the new one.
- **Works with [To-do Hub](https://github.com/bignall/todo-hub):** adds a task when an item's links don't show or items are waiting for review, and marks it done when fixed.

## Install

In WordPress, go to **Plugins → Add New** and search for **Bignall Recommendation Shelf**, or get it from [WordPress.org](https://wordpress.org/plugins/bignall-recommendation-shelf/). Zips are also attached to each [release](https://github.com/bignall/bignall-recommendation-shelf/releases/latest). Requires PHP 8.1+ and WordPress 6.4+.

## Build from source

```bash
composer install      # installs WP Foundation and prefixes it with Strauss
composer test         # runs the unit tests (PHPUnit)
bin/build-zip.sh      # writes dist/bignall-recommendation-shelf-<version>.zip
```

Pushing a tag such as `v0.15.0` that matches the `Version:` header builds the zip and publishes a GitHub release. Notes come from `release-notes/<tag>.md`.

Built on [WP Foundation](https://bignall.github.io/wp-foundation/). GPL-2.0-or-later.
