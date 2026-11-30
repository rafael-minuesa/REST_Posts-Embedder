=== REST Posts Embedder ===
Contributors: rafaelminuesa
Donate link: https://prowoos.com/
Tags: rest api, embed posts, posts grid, shortcode, load more
Requires at least: 5.3
Tested up to: 7.1
Stable tag: 3.11.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show posts from any WordPress site on your own site, using the WordPress REST API and a shortcode.

== Description ==

REST Posts Embedder displays posts from any WordPress site as a responsive grid of cards. Each feed has its own endpoint, batch size and excerpt length, and visitors can load more posts without reloading the page.

* Multiple feed sources, each with its own shortcode
* Filter by category, tag or any other REST API parameter
* Responsive grid with separate column settings for desktop and mobile
* Featured images with a responsive srcset
* "Load More" button, which can be turned off per feed
* Classic and Grid card layouts, with column settings per feed
* Posts from this site too, with category, tag and order
* Posts Grid block for the block editor
* Excerpt length per feed
* Built-in caching, with a button to clear it
* Spanish (es_ES) translation included

= Demo feed =

The plugin shows nothing and contacts no other site until you add a feed source. To see how embedded posts look first, click "Add the demo feed" on the Feed Sources tab. It adds a feed of English posts from [ProWoos](https://prowoos.com/), for demonstration only. On pages that show it, administrators see a notice above the posts explaining how to replace it. Visitors never see that notice. Delete the demo source when you no longer need it.

= Show your own posts =

1. Go to Settings → REST Posts Embedder → Feed Sources and click "Add New Source".
2. Enter a name and the REST API endpoint of the site whose posts you want to show, for example `https://example.com/wp-json/wp/v2/posts`.
3. Save, then place the shortcode shown for that source on any page or post, for example `[posts_embedder source="my-feed_1757923200"]`.

To show a single category or tag, add it to the endpoint, for example `https://example.com/wp-json/wp/v2/posts?categories=12` or `https://example.com/wp-json/wp/v2/posts?tags=34`. The Feed Sources tab explains how to find category and tag IDs.

`[posts_embedder]` without a `source` attribute shows the demo feed once you have added it, and nothing before that.

= Shortcode attributes =

* `source` is the ID of a configured feed source.
* `endpoint` is a REST API endpoint URL, for use without a source.
* `count` is the number of posts per batch (1 to 20). Each "Load More" click loads another batch.
* `excerpt_length` is the excerpt length in characters. `0` shows the full excerpt. The default is 200.
* `excerpt_words` is the excerpt length in words (1 to 200). It wins over `excerpt_length`.
* `layout` is the card layout, `classic` or `grid`. Without it the source's layout is used, then the one set on the Styling tab.
* `columns` is the number of columns on desktops (1 to 5). The default is the Styling setting.
* `columns_tablet` is the number of columns on tablets (1 to 5), for layouts with a tablet step such as Grid. The default is the smaller of `columns` and 2.
* `category`, `tag`, `orderby`, `order` and `offset` filter and sort a `source="this-site"` feed: category or tag slugs (comma-separated), `date`, `modified`, `title` or `comment_count`, `DESC` or `ASC`, and the number of posts to skip.

`[posts_embedder source="this-site"]` shows this site's own published posts, with the same layouts and Load More button. It is not cached, so a new post shows at once.

`[prowoos_posts_grid]`, the shortcode of the merged ProWoos Posts Grid plugin, keeps working as a "This site" feed in the Grid layout, without a Load More button unless `load_more="yes"`.

`load_more="no"` hides the Load More button of any feed.

In the block editor, the Posts Grid block offers the same options in its sidebar, with a live preview.

When `source` is set, the source's endpoint and post count are used and the `endpoint` and `count` attributes are ignored. `excerpt_length` and `layout` still override the source settings.

== External services ==

This plugin fetches posts from other WordPress sites through their public REST API. It contacts only the sites you configure.

* **The sites you add as feed sources.** When a page shows a feed, and the feed is not in the cache, your server requests the posts from the REST API endpoint you entered for that source (for example `https://example.com/wp-json/wp/v2/posts`). The request carries the query of the feed (number of posts, page, and the filters in your endpoint) and your server's IP address, as any HTTP request does. No data about your visitors is sent. Visitors' browsers load the featured images directly from the source site. Each source site has its own terms and privacy policy.
* **The ProWoos demo feed (optional).** Only if you click "Add the demo feed", your server requests posts from `https://prowoos.com/wp-json/wp/v2/posts` in the same way, and visitors' browsers load the images of those posts from prowoos.com. ProWoos is the plugin author's site: [terms and conditions](https://prowoos.com/en/terms-and-conditions/), [privacy policy](https://prowoos.com/en/privacy-policy/). Deleting the demo source stops these requests.

== Installation ==

1. In WordPress, go to Plugins → Add Plugin → Upload Plugin and upload the plugin zip, or extract it into `/wp-content/plugins/`.
2. Activate the plugin on the Plugins screen.
3. Go to Settings → REST Posts Embedder and follow "Show your own posts" above, or click "Add the demo feed" there to try the plugin first.

== Frequently Asked Questions ==

= Why do I see posts from ProWoos? =

That is the demo feed, which an administrator of your site added. Follow "Show your own posts" to replace it with posts from the site of your choice, then delete the demo source.

= How do I change the number of posts? =

Set "Number of Posts" on the feed source. Each "Load More" click loads another batch of that size.

= New posts don't appear right away =

Feeds are cached for one hour by default. Change the duration, or clear the cache, under Settings → REST Posts Embedder → Cache Management.

== Changelog ==

= 3.11.0 =
* A new install has no feed source and contacts no other site. The ProWoos demo feed is added only when you click "Add the demo feed" under Settings → REST Posts Embedder. Existing sites keep their sources.
* A shortcode on a site without a feed source shows a notice to administrators and nothing to visitors.
* Settings are stored under the plugin's own prefix. Existing settings are carried over by the update.
* Text domain renamed to `rest-posts-embedder`.
* Stricter escaping of post cards and sanitizing of the settings forms.

= 3.10.0 =
* New Grid layout (image on top, date, title, excerpt, "Read More"), next to the existing Classic layout. Choose it on the Styling tab, per feed source, or with `layout="grid"`.
* New `columns` and `columns_tablet` attributes.
* New `source="this-site"`: shows this site's own posts, with category, tag, order and offset. On multilingual sites each language shows its own posts.
* New `excerpt_words` attribute for an excerpt length in words.
* New `load_more="no"` attribute to hide the Load More button.
* New Posts Grid block for the block editor, with a live preview.
* The ProWoos Posts Grid plugin is merged in: `[prowoos_posts_grid]` keeps working once that plugin is deactivated.

= 3.9.0 =
* Security: Load More buttons stop working once their feed source is disabled, deleted or pointed elsewhere, and requests past the end of a feed no longer reach the remote site.
* Security: failed feed requests no longer write the endpoint's query string (API keys, signed URLs) to the error log.
* Deleting the plugin now removes all its data, including feed sources and settings, on every site of a network.
* Fixed cached posts appearing in another visitor's language on multilingual sites.
* Fixed the byline showing the wrong day; it now uses the post's GMT date in this site's timezone.
* Fixed "hide images on desktop" also hiding them on mobile.
* Fixed a cached feed being replaced by "Invalid endpoint URL" during a DNS failure.
* Fixed a blank custom cache duration making cached feeds permanent.
* Fixed feeds with unexpected field types stopping the page, and a fatal error on hosts without mbstring.
* Fixed sources with non-Latin names (for example Japanese or Arabic) not being found.
* Fixed network sites without a default feed.

= 3.8.0 =
* Security: feeds are fetched with wp_safe_remote_get(), so redirects to internal addresses are blocked.
* Fixed plugin CSS restyling theme elements (hr and .wrapper) on every page.
* Fixed "Load More" stopping on page-cached pages after a day.
* Fixed "Clear All Cache Now" doing nothing on sites with a persistent object cache (Redis, Memcached).
* The demo feed now shows English posts from ProWoos, and administrators see a notice above it explaining how to show their own posts.
* The Feed Sources tab explains the demo feed and marks demo sources with a "Demo" badge.
* New CSS custom properties for card colors and grid gap.
* Requires WordPress 5.3 and PHP 7.4. Tested up to WordPress 7.1.

= 3.7.0 =
* Added a "Load More" button (localized "Cargar más") at the bottom of each feed; it loads the next page of posts via AJAX and appends them without a page reload.
* Added per-feed excerpt length, in characters: each feed source has its own Excerpt Length field, plus a global default on the Styling tab. Use 0 to show the full excerpt. Can be overridden inline with [posts_embedder excerpt_length="150"].
* The source "Number of Posts" setting is now the per-batch size (posts loaded per "Load More" click).
* Each fetched page is cached separately so repeated clicks don't re-hit the remote site.

= 3.6.1 =
* Fixed blurry featured images. Images now use a responsive srcset and default to the largest available size.

= 3.6.0 =
* Fixed "Unknown Author": the request now forces _embed and the author link reads the correct REST field.
* Added Spanish (es_ES) translation and a locale-aware byline ("8 de junio 2026, por Autor").
* Security: restricted the shortcode endpoint to http/https and hardened admin input handling.

= 3.5.2 =
* Fixed grid layout structure so posts display in columns.
