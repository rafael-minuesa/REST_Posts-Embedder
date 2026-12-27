
![repository-open-graph](https://github.com/user-attachments/assets/016efde7-a836-4f32-8c25-d60bc7d4c3fe)

# ProWoos REST Posts Embedder
Show posts from any WordPress site on your own site, using the WordPress REST API and a shortcode.

[![Version on wordpress.org](https://img.shields.io/wordpress/plugin/v/prowoos-rest-posts-embedder)](https://wordpress.org/plugins/prowoos-rest-posts-embedder/)

**Available on wordpress.org: https://wordpress.org/plugins/prowoos-rest-posts-embedder/**

Requires WordPress 5.3+ and PHP 7.4+. Tested up to WordPress 7.2.

## Installation

In your WordPress admin, go to **Plugins → Add New Plugin**, search for "ProWoos REST Posts Embedder", then install and activate it. Updates come from wordpress.org.

The zips on this repository's [Releases](https://github.com/rafael-minuesa/REST_Posts-Embedder/releases) page are a separate self-hosted edition with a few extras. See [Two editions](#two-editions) for the differences and for how to move a site from one to the other.

## Demo feed

The plugin shows nothing and contacts no other site until you add a feed source. In the self-hosted edition, to see how embedded posts look first, click "Add the demo feed" on the Feed Sources tab. It adds a feed of English posts from [ProWoos](https://prowoos.com/), for demonstration only. On pages that show it, administrators see a notice above the posts explaining how to replace it. Visitors never see that notice. Delete the demo source when you no longer need it.

## Show your own posts

1. Go to **Settings → REST Posts Embedder → Feed Sources** and click **Add New Source**.
2. Enter a name and the REST API endpoint of the site whose posts you want to show, for example `https://example.com/wp-json/wp/v2/posts`.
3. Save, then place the shortcode shown for that source on any page or post, for example `[rest_posts_embedder source="my-feed_1757923200"]`.

To show a single category or tag, add it to the endpoint, for example `?categories=12` or `?tags=34`.

`[rest_posts_embedder]` without a `source` attribute shows the demo feed once you have added it, and nothing before that. `[posts_embedder]`, the shortcode's name before 3.12.0, still works in the self-hosted edition.

## Usage

```
[rest_posts_embedder source="my-feed-id"]
[rest_posts_embedder endpoint="https://example.com/wp-json/wp/v2/posts" count="6" excerpt_length="150"]
```

### Shortcode attributes

| Attribute        | Description                                                                 |
|------------------|-----------------------------------------------------------------------------|
| `source`         | ID of a configured feed source (Feed Sources tab).                          |
| `endpoint`       | REST API endpoint URL, for use without a source.                            |
| `count`          | Posts per batch (1 to 20). Each "Load More" click loads another batch.      |
| `excerpt_length` | Excerpt length in characters. `0` shows the full excerpt. Default `200`.    |
| `excerpt_words`  | Excerpt length in words (1 to 200). Wins over `excerpt_length`.            |
| `layout`         | Card layout: `classic` or `grid`. Default: the source's layout, then the site's. |
| `columns`        | Columns on desktop (1 to 5). Default: the Styling setting.                  |
| `columns_tablet` | Columns on tablets (1 to 5), for layouts with a tablet step such as Grid. Default: the smaller of `columns` and 2. |
| `load_more`      | `no` hides the Load More button. Default: shown.                            |
| `category`, `tag` | `source="this-site"` only: category or tag slugs, comma-separated (any of them). |
| `orderby`, `order` | `source="this-site"` only: `date` (default), `modified`, `title` or `comment_count`, and `DESC` (default) or `ASC`. |
| `offset`         | `source="this-site"` only: posts to skip at the start (0 to 100).           |

When `source` is set, the source's endpoint and post count are used and the `endpoint` and `count` attributes are ignored. `excerpt_length` and `layout` still override the source settings.

### Block editor

The **Posts Grid** block (Widgets category) does the same as the shortcode, with settings in the sidebar: source (this site or a feed source), number of posts, category and order for this site's posts, layout, columns, excerpt length in words or characters, and whether to show the Load More button. It is rendered by the server like the shortcode, and the editor shows a live preview. It needs no build step and works with WordPress 5.3 and later.

### Posts from this site

`[rest_posts_embedder source="this-site"]` shows this site's own published posts, read from its database instead of a REST API. It works with every layout, the column attributes and Load More, and accepts `category`, `tag`, `orderby`, `order` and `offset`. It is not cached, so a new post shows at once. Cards show the publication date, and links open in the same tab. On a multilingual site (WC Multilang, Polylang) each language shows its own posts, on the page and in Load More.

### ProWoos Posts Grid shortcode

The ProWoos Posts Grid plugin is merged into this one. `[prowoos_posts_grid]` keeps working: it shows a `source="this-site"` feed in the Grid layout, with `posts`, `columns`, `columns_tablet`, `category`, `excerpt_length` (in words), `orderby`, `order` and `offset` as before. Like ProWoos Posts Grid it has no Load More button; `load_more="yes"` adds one. `show_date`, `show_excerpt`, `show_readmore` and `readmore_text` are not supported. While ProWoos Posts Grid is still active, its own shortcode is used; deactivate it afterwards.

### Layouts

The card layout is chosen on the Styling tab for the whole site, per feed source, or per shortcode with `layout`. The plugin ships two layouts. Classic shows the title and byline above the image. Grid shows cards with the image on top, then the date, title, excerpt and a "Read More" link, in 1, 2 or 3 columns by screen width (phone, tablet from 544px, desktop from 921px). A theme or plugin can add one with the `rest_posts_embedder_layouts` filter, giving a label and a template file. The template receives the card data as `$card`, already escaped (see `prepare_card()` in `shortcodes/functions.php`).

### Features

- **Load More button** at the bottom of each feed (localized "Cargar más"), loading the next page of posts via AJAX.
- **Per-feed excerpt length** (characters), set per source or via a global default on the Styling tab.
- Responsive grid, featured-image `srcset`, per-page caching and automatic updates. The self-hosted edition includes a Spanish (es_ES) translation; the wordpress.org edition takes translations from translate.wordpress.org.

## Two editions

The plugin is built in two editions from the same code:

- **The [wordpress.org edition](https://wordpress.org/plugins/prowoos-rest-posts-embedder/)**, in the folder `prowoos-rest-posts-embedder`, updates from wordpress.org. This is the one to use on a new site. `./build-zip.sh --wporg` builds it.
- **The self-hosted edition**, this repository's releases, in the folder `restpostsembedder`, updates from prowoos.com. It also has the optional ProWoos demo feed, a Custom CSS field and the older shortcode names. `./build-zip.sh` builds it.

Both editions use the same feed sources and settings, and only one can run on a site. If both are installed, the second one refuses to be activated and shows a notice. From version 3.12.1, deleting one of them on the Plugins screen keeps the feed sources and settings as long as the other is still installed.

To move a site from the self-hosted edition to the wordpress.org edition:

1. Update the self-hosted edition to 3.12.1 or later and open any page of the site once. This matters: older versions do not recognize the wordpress.org edition, and deleting one in step 4 would delete your feed sources and settings. Versions before 3.11.0 also stored their styling and cache settings under other names, and only the self-hosted edition copies them to the names both editions read. On a multisite network, open a page of each site that uses the plugin.
2. Deactivate the self-hosted edition. Do not delete it yet.
3. Install and activate the wordpress.org edition.
4. Delete the self-hosted edition. The feed sources and settings stay.

Blocks and feed sources work unchanged. A source that uses the ProWoos demo feed keeps working as an ordinary feed source. Three things differ in the wordpress.org edition, so change them before step 2:

- The shortcode is `[rest_posts_embedder]` only. The self-hosted edition also accepts the older `[posts_embedder]` and the `[prowoos_posts_grid]` alias; rename both in your pages.
- There is no default endpoint, so a bare shortcode that showed the demo feed, or the single endpoint of versions before 3.0, shows nothing there: give it the `source` attribute of the feed it should show.
- There is no Custom CSS field. Copy your CSS from the Styling tab to Appearance > Customize > Additional CSS.
