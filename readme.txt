=== REST Posts Embedder ===
Contributors: rafaelminuesa, prowoos
Donate link: https://prowoos.com/
Tags: rest api, embed posts, posts grid, shortcode, block
Requires at least: 5.3
Tested up to: 7.1
Stable tag: 3.12.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display posts from WordPress sites in a responsive grid. Save feed sources, embed them with a block or shortcode, and let readers load more posts.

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
* Spanish (es_ES) translation of what visitors see, of the block and of part of the settings

The plugin shows nothing and contacts no other site until you add a feed source.

= Show your own posts =

1. Go to Settings → REST Posts Embedder → Feed Sources and click "Add New Source".
2. Enter a name and the REST API endpoint of the site whose posts you want to show, for example `https://example.com/wp-json/wp/v2/posts`.
3. Save, then place the shortcode shown for that source on any page or post, for example `[rest_posts_embedder source="my-feed_1757923200"]`.

To show a single category or tag, add it to the endpoint, for example `https://example.com/wp-json/wp/v2/posts?categories=12` or `https://example.com/wp-json/wp/v2/posts?tags=34`. The Feed Sources tab explains how to find category and tag IDs.

`[rest_posts_embedder]` without a `source` or `endpoint` attribute shows nothing to visitors. Administrators see a notice that points to the settings.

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

`[rest_posts_embedder source="this-site"]` shows this site's own published posts, with the same layouts and Load More button. It is not cached, so a new post shows at once.

`[prowoos_posts_grid]`, the shortcode of the merged ProWoos Posts Grid plugin, keeps working as a "This site" feed in the Grid layout, without a Load More button unless `load_more="yes"`.

`load_more="no"` hides the Load More button of any feed.

In the block editor, the Posts Grid block offers the same options in its sidebar, with a live preview.

When `source` is set, the source's endpoint and post count are used and the `endpoint` and `count` attributes are ignored. `excerpt_length` and `layout` still override the source settings.

== External services ==

This plugin shows posts from other WordPress sites, which it reads through their public REST API. It has no service of its own and contacts only the sites named on your site, in one of two places.

* A feed source that an administrator adds under Settings → REST Posts Embedder.
* The `endpoint` attribute of a `[rest_posts_embedder]` shortcode, which anyone who can edit a post or page on your site can write.

A new install has neither, and contacts no other site.

**What your server sends.** When a page shows a feed that is not in the cache, or a visitor clicks "Load More", your server requests the posts from that site's REST API endpoint (for example `https://example.com/wp-json/wp/v2/posts`). The request carries the query of the feed (number of posts, page number and the filters in the endpoint), your server's IP address, and the standard WordPress user agent, which contains your WordPress version and your site's address. It carries nothing about the visitor. Results are cached, for one hour by default, so most page views send no request.

**What visitors' browsers send.** The cards link to the posts and show their featured images at the addresses the source site gives, which can be on that site or on a media host or CDN it uses. A visitor's browser loads those images directly, so the host of the images receives the visitor's IP address and the usual browser request headers, such as the user agent and the referring page.

**Terms and privacy.** Each source site, and the host of its images, is run by its own owner under its own terms of use and privacy policy. Check them for every site you add, and mention the embedded content in your own privacy policy where your law asks for it.

== Installation ==

1. In WordPress, go to Plugins → Add Plugin → Upload Plugin and upload the plugin zip, or extract it into `/wp-content/plugins/`.
2. Activate the plugin on the Plugins screen.
3. Go to Settings → REST Posts Embedder and follow "Show your own posts" above.

== Frequently Asked Questions ==

= How do I change the number of posts? =

Set "Number of Posts" on the feed source. Each "Load More" click loads another batch of that size.

= Which languages are available? =

English and Spanish (es_ES). The Spanish translation covers everything visitors see, the Posts Grid block and part of the settings screens, which are otherwise in English. It is bundled with the plugin and was tested on WordPress 7.1. Older WordPress versions, tested with 5.3, do not load a translation bundled with a plugin and show English until a wordpress.org language pack exists.

= New posts don't appear right away =

Feeds are cached for one hour by default. Change the duration, or clear the cache, under Settings → REST Posts Embedder → Cache Management.

== Screenshots ==

1. The Grid layout displays featured images, excerpts and a Load More button.
2. Choose a feed and adjust its display in the Posts Grid block with a live preview.
3. Save a feed's REST API endpoint, batch size and layout, then copy its shortcode.

== Changelog ==

= 3.12.0 =
* The shortcode is now `[rest_posts_embedder]`.
* Removed the Custom CSS field. Use Appearance > Customize > Additional CSS.
* Translations are delivered by translate.wordpress.org.

= 3.11.3 =
* Posts Grid block: fixed the spacing under the "Manage feed sources" link in the sidebar.
* Screenshots and a new short description in the readme.

= 3.11.2 =
* Failed feed requests are written to the error log only when WP_DEBUG is on.
* Code cleanup in the uninstaller and the settings.

= 3.11.1 =
* Load More buttons of a shortcode without a source stop working when the site's default endpoint changes.
* Installing two copies of the plugin on one site no longer causes an error, and deleting one keeps the settings while the other is installed.
* The Spanish translation now covers everything visitors see and the Posts Grid block.
* The "External services" section describes the requests in more detail.
* The license file holds the GPL version 2 text.

= 3.11.0 =
* A new install has no feed source and contacts no other site until you add one. Existing sites keep their sources.
* A shortcode on a site without a feed source shows a notice to administrators and nothing to visitors.
* Settings are stored under the plugin's own prefix.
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
* New CSS custom properties for card colors and grid gap.
* Requires WordPress 5.3 and PHP 7.4. Tested up to WordPress 7.1.

= 3.7.0 =
* Added a "Load More" button (localized "Cargar más") at the bottom of each feed; it loads the next page of posts via AJAX and appends them without a page reload.
* Added per-feed excerpt length, in characters: each feed source has its own Excerpt Length field, plus a global default on the Styling tab. Use 0 to show the full excerpt. Can be overridden inline with [rest_posts_embedder excerpt_length="150"].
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
