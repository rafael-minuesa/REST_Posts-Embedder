# Changelog

All notable changes to ProWoos REST Posts Embedder will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [3.12.1] - 2026-12-27

The wordpress.org plugin review asked for a distinctive name.

### Changed
- **The plugin is now named ProWoos REST Posts Embedder.** The settings screen stays under Settings > REST Posts Embedder, at the same address, and shortcodes, blocks and settings are unchanged.
- Text domain and language files renamed from `rest-posts-embedder` to `prowoos-rest-posts-embedder`.
- The wordpress.org edition uses the folder `prowoos-rest-posts-embedder`. The self-hosted edition stays in `restpostsembedder`.

## [3.12.0] - 2026-12-02

Changes asked for by the wordpress.org plugin review.

### Changed
- **The shortcode is `[rest_posts_embedder]`.** The self-hosted edition still accepts `[posts_embedder]`, so existing pages keep working; the wordpress.org edition has only the new name. The settings screens and the documentation show the new name.
- The `shortcode_atts_posts_embedder` filter is now `shortcode_atts_rest_posts_embedder`.
- The transient that remembers a failed page count request is named `rest_posts_embedder_tpf_<hash>` (was `rest_posts_embedder_tp_<hash>_f`).
- Tested up to WordPress 7.2.

### Removed (wordpress.org edition only)
- The Custom CSS field. wordpress.org does not accept plugins that store CSS; use Appearance > Customize > Additional CSS there. The self-hosted edition keeps the field.
- The `[prowoos_posts_grid]` shortcode alias.
- The Spanish translation files. wordpress.org delivers translations from translate.wordpress.org.

## [3.11.3] - 2026-11-30

### Fixed
- Posts Grid block: the "Manage feed sources" link in the sidebar sat directly on the "Number of posts" label. It has a gap now.

### Changed
- `readme.txt`: a Screenshots section, a new short description, and the tag `block` in place of `load more`.

## [3.11.2] - 2026-11-30

### Changed
- Failed feed requests are written to the PHP error log only when `WP_DEBUG` is on. Administrators still see the failure message where the feed is shown.
- Custom CSS is stripped of tags again where it is printed, not only when it is saved.
- The wordpress.org edition has no default endpoint: a feed there always names its source or its endpoint. The self-hosted edition is unchanged.
- The notice shown to administrators above a feed uses the class `embed-posts-admin-notice` instead of `embed-posts-demo-notice`.

### Removed
- `settings_init()` and `sanitize_endpoint_url()`, which registered two settings in a group no form used.

### Fixed
- `uninstall.php` no longer wraps its own functions in `function_exists()`; its routines are closures.

## [3.11.1] - 2026-11-30

### Fixed
- **Removing the demo source now stops every request to the demo feed.** Deleting, disabling or re-pointing the "ProWoos Demo Feed" source left the stored default endpoint, so `[posts_embedder]` without a source kept fetching prowoos.com, and activating the plugin again recreated the source. A site that deleted its demo source in an earlier version and still has a bare `[posts_embedder]` now shows nothing there (administrators see the "No feed source yet" notice).
- Load More buttons of a shortcode without a source expire when the site's default endpoint changes or is removed.
- Installing the self-hosted and the wordpress.org edition on the same site no longer ends in a fatal error. The second copy refuses to be activated and shows a notice, and deleting one edition keeps the feed sources and settings while the other is still installed.
- `LICENSE` holds the GPL version 2 text the plugin declares, instead of version 3.

### Changed
- Custom CSS can be changed only by users with the `edit_css` capability. Site administrators of a network, and everyone on a site with `DISALLOW_UNFILTERED_HTML`, see the field disabled and keep the stored CSS when they save the other styling settings.
- The wordpress.org edition (`./build-zip.sh --wporg`) has no demo feed: no button, no demo strings and no prowoos.com endpoint. Its build makes the translation template again from the stripped code, which needs WP-CLI.
- The main plugin file only checks for a second copy and loads the new `plugin.php`, which holds what the main file held.
- The readme's "External services" section describes the server-side feed requests, the image requests made by visitors' browsers, and the `endpoint` shortcode attribute.

### Added
- Spanish translation of every front-end string, of the Posts Grid block in the editor and of the new messages.
- "Two editions" section in `README.md`, with the steps to move a site to the wordpress.org edition.

## [3.11.0] - 2026-11-29

### Changed
- **A new install has no feed source and contacts no other site.** The ProWoos demo feed is added only when an administrator clicks "Add the demo feed" under Settings → REST Posts Embedder. Sites updated from an earlier version keep the sources they have. A shortcode on a site without a source shows a notice to administrators and nothing to visitors.
- Text domain and language files renamed from `restpostsembedder` to `rest-posts-embedder`.
- Settings are stored under `rest_posts_embedder_*` names instead of `embed_posts_*`. The update copies the existing values on first load and leaves the old ones in place, so a rollback to 3.10.0 finds its settings. The settings page address is now `options-general.php?page=rest-posts-embedder-settings`.
- The settings page script is a file loaded on that page only, instead of inline JavaScript.
- Card fields are escaped where they are printed, and admin form input is unslashed and sanitized before use.
- Code formatted to the WordPress Coding Standards.

### Added
- `./build-zip.sh --wporg` builds the wordpress.org edition (folder `rest-posts-embedder`) from the same code, without the prowoos.com update checker, the `Update URI` header and the settings migration.
- "External services" section in the readme.
- Spanish translation of the new strings.

## [3.10.0] - 2026-11-27
### Added
- Card layouts. A Layout setting on the Styling tab, a Layout field on each feed source and a `layout` shortcode attribute choose how posts are displayed. The current look is the Classic layout and stays the default, with unchanged markup.
- Grid layout: cards with the image on top (16:10), then the date, title, excerpt and a "Read More" link, with a hover lift. The look of the ProWoos Posts Grid plugin.
- `columns` and `columns_tablet` shortcode attributes, for any layout. The Styling tab's column settings stay the defaults.
- Posts from this site: `[posts_embedder source="this-site"]` reads the site's own published posts with WP_Query, with every layout and Load More. It accepts `category`, `tag`, `orderby`, `order` and `offset`, and it is not cached. On multilingual sites Load More keeps the page's language. New filters `rest_posts_embedder_local_query_args` and `rest_posts_embedder_local_carried_query_vars`.
- `excerpt_words` attribute: excerpt length in words, for any feed.
- `[prowoos_posts_grid]` from the merged ProWoos Posts Grid plugin: a "This site" feed in the Grid layout with the same attributes (excerpt length in words). No Load More button unless `load_more="yes"`, as in ProWoos Posts Grid. Registered only while ProWoos Posts Grid itself is inactive.
- `load_more="no"` shortcode attribute and a block setting to hide the Load More button.
- "This site" cards show the date in the site's own date format.
- Posts Grid block for the block editor: source, number of posts, category and order, layout, columns and excerpt length in the sidebar, live preview, server-rendered through the shortcode code. Plain JavaScript, no build step.
- `rest_posts_embedder_layouts` filter to register more layouts as template files, and a `$layout` argument on `rest_posts_embedder_post_html`.

## [3.9.0] - 2026-11-27

### Added
- `Update URI` plugin header pointing at the prowoos.com manifest, so WordPress 5.8 and later treat the plugin as self-hosted and never match it against a wordpress.org plugin.

### Changed
- **Deleting the plugin now removes everything it stored**: feed sources, styling and cache settings, cached feeds and Load More data, on every site of a multisite network. Until now the sources and most settings were left behind and came back on reinstall. To keep them, deactivate the plugin and replace its folder instead of deleting it.
- `dev-tools/publish-prowoos.sh` publishes releases to a root-owned directory outside the web root (`/srv/plugin-updates/rpe-updates`, mapped to the same public URL by nginx) instead of handing the files to the web user. It refuses to publish if any parent directory is writable by another user, stages uploads outside `/tmp`, and checks that the public URL serves the exact bytes it uploaded.

### Security
- **Load More buttons outlived their feed.** A button on a cached page kept fetching from a source after that source was disabled, deleted or pointed at another endpoint. Buttons of named sources now record the source and its endpoint and batch size, and stop working ("This feed has expired") while any of those differ. Undoing the change makes the same button work again. Renaming a source or changing its excerpt length does not affect them. Buttons rendered by 3.8.0 or earlier keep working while they match an enabled source or the default endpoint, and expire otherwise. On a page cached before the update, the button of a shortcode with an inline `endpoint` therefore shows "This feed has expired" until that page is rebuilt.
- **The public Load More handler fetched any page number.** Each request past the end of a feed caused a failing remote request and a log line. The number of pages is now taken from the remote site's own page count and remembered on the server; a page past it is answered as the end of the list without a request, and the button is removed.
- **Failed feed requests logged the full endpoint URL.** A feed with an API key or a signed URL had that credential copied into the PHP error log. The log now shows scheme, host and path only.
- **A visitor could clear the site's plugin update list.** Any request with `?force-check` cleared the cached manifest and WordPress's shared `update_plugins` transient whenever `is_admin()` was true, which includes anonymous calls to `admin-ajax.php`. The refresh now runs only on Dashboard > Updates ("Check again") for a user who can update plugins. `?force-check` on other admin screens no longer does anything.

### Fixed
- **Cached posts could appear in another visitor's language.** The cache keys of the first page and of Load More pages did not include the locale, so on a multilingual site a feed first rendered in English kept showing "Read more..." on Spanish pages. Both keys now include the display locale. The Load More button reports the locale of its page, and appended posts are rendered in it when that language is installed on the site.
- **A DNS failure hid a feed that was already cached.** The endpoint's hostname was resolved before the cache was read, so a resolution failure showed "Invalid endpoint URL" although a valid cached copy existed. The cache is read first, and the URL is checked only when a request is needed.
- **A blank custom cache duration made cache entries permanent.** An empty "Custom Hours" field was saved as 0, and WordPress treats an expiration of 0 as "never expires". The value is kept within 1 to 168 hours when saved and when read.
- **The byline could show the wrong day.** The date was parsed from the remote site's local `modified` time as if it were UTC. It is now read from `modified_gmt`, parsed as UTC and shown in this site's timezone. A post without a valid date shows the author alone ("by Ada").
- **Turning off desktop images also hid them on mobile.** The desktop rule had no media query and applied at every width. It is now limited to widths from 769px.
- **Unexpected field types in a feed could stop the page.** A title, link, date, excerpt, author or image field that was not text (for example an array) reached functions that require a string, which is a fatal error on PHP 8. Such fields now count as missing, and feed items that are not post objects are skipped, so the rest of the feed still renders.
- **Sources with a non-Latin name could not be used.** A source named "東京" got a percent-encoded ID, and the shortcode, the Edit link and Delete all stripped the percent signs when reading it back, so the source was never found. New IDs use lowercase ASCII letters, digits, hyphens and underscores only (a name with none of those gets `feed_<timestamp>`), and two sources saved in the same second no longer overwrite each other. IDs already stored keep their value, so existing shortcodes stay valid, and are now found in every form they arrive in.
- **On a multisite network, only the site the plugin was activated on had a default feed.** On every other site a bare `[posts_embedder]` answered "Invalid endpoint URL" and `source="default"` was not found. A site that has never stored its sources or endpoint now uses the demo feed defaults directly, which also covers sites created after activation.
- **WP-Cron dropped the self-hosted update.** The update checker loaded only in wp-admin and WP-CLI, so the plugin check WordPress runs from cron rebuilt the update list without the available release. The notice disappeared until the next check from wp-admin, and automatic updates never saw it. The checker now loads on every request.
- **Truncating an excerpt stopped the page on hosts without mbstring.** The code called `mb_strrpos()`, which WordPress does not provide a fallback for, so any excerpt longer than the limit raised a fatal error in the shortcode and in Load More. Truncation now uses only `mb_strlen()` and `mb_substr()`, which WordPress always provides, and counts characters on every host.

## [3.8.0] - 2026-09-15

### Added
- **Demo feed notice.** Feeds that use the bundled ProWoos demo endpoint show administrators a notice above the posts, saying it is a demo and linking to the settings page. The notice is kept out of the cached HTML, so visitors never see it.
- The Feed Sources tab explains the demo feed and the steps to show your own posts, marks demo sources with a "Demo" badge, and flags the demo endpoint on the edit form. New installs name the demo source "ProWoos Demo Feed".
- CSS custom properties `--rpe-card-background`, `--rpe-card-shadow`, `--rpe-card-border-color` and `--rpe-grid-gap`, overridable on `.embed-posts-container`.
- Spanish translations for the new strings.

### Changed
- The demo feed shows English posts only (`?lang=en`). Feeds still stored with the previous all-language demo URL use the English one automatically.
- The Load More token context is stored in a non-autoloaded option (`rest_posts_embedder_lm_<token>`) instead of a transient. Contexts from 3.7.0 transients are carried over on first use.
- "Clear All Cache Now" starts a new cache generation that is part of every cache key. The notice no longer reports a row count.
- Requires at least WordPress 5.3 (was 5.0; `wp_date()` needs 5.3) and PHP 7.4 (was 7.2). Tested up to 7.1.
- `readme.txt` and `README.md` rewritten: demo feed, how to show your own posts, shortcode attributes, corrected FAQ.
- `dev-tools/publish-prowoos.sh` reads the manifest's `tested`, `requires` and `requires_php` from `readme.txt`.

### Fixed
- **Plugin CSS restyled the host theme.** Unprefixed `hr` and `.wrapper` rules, loaded on every front-end page, changed theme elements. They are removed, and the generic `:root` variables are replaced by the prefixed ones above.
- **Load More stopped working on page-cached pages.** The nonce in cached HTML expired within 24 hours and the token transient after the cache time plus one day. The public, read-only endpoint no longer uses a nonce, and the token context no longer expires.
- **"Clear All Cache Now" did nothing with a persistent object cache** (Redis, Memcached), where transients are not stored in `wp_options`.

### Security
- Feeds are fetched with `wp_safe_remote_get()`, so every redirect is validated. An allowed endpoint that redirected to an internal address was previously fetched and rendered.

## [3.7.0] - 2026-06-16

### Added
- **"Load More" button** at the bottom of each feed. When the source has more posts than fit in one batch, a button (localised to "Cargar más" in Spanish) loads the next page of posts via AJAX and appends them to the grid, without reloading the page. The button disappears automatically when the last page is reached.
- **Per-feed excerpt length**, measured in characters. Each feed source has its own *Excerpt Length* field; a global *Default Excerpt Length* on the Styling tab applies to feeds that don't set their own. Excerpts are truncated on a word boundary with an ellipsis (multibyte-safe). Default: 200 characters; `0` shows the full excerpt from the source. Can also be overridden inline with `[posts_embedder excerpt_length="150"]`.

### Changed
- The source *Number of Posts* setting is now the **batch size** (posts loaded per page / per "Load More" click) rather than a hard total.
- Each fetched page is cached separately, so repeated "Load More" clicks don't re-hit the remote site within the cache window.

### Security
- The "Load More" AJAX endpoint never receives the remote URL from the browser: the button carries an opaque server-issued token that maps back to the feed's endpoint/count/excerpt via a transient, preserving the existing SSRF protections.

## [3.6.1] - 2026-06-14

### Fixed
- **Blurry featured images** - the renderer always used the 300px `medium` size, which the grid upscaled (e.g. shown at ~600px). It now emits a responsive `srcset`/`sizes` built from every available image size and defaults `src` to the largest, so the browser loads a sharp source for the rendered slot.
- **Updater now loads under WP-CLI** (`is_admin() || WP_CLI`), so `wp plugin update` and cron-based fleet updaters pick up new releases (previously the checker only ran in wp-admin).

## [3.6.0] - 2026-06-14

### Fixed
- **"Unknown Author" on embedded posts** - the REST request now always forces `_embed`, so the author and featured image are returned inside `_embedded` regardless of whether the configured endpoint includes `?_embed`.
- Author archive link now reads the embedded author's `link` property instead of the non-existent `source_url` (which only exists on media objects), so the byline links to the real author page.
- Author name/link now degrade gracefully (no empty `href=""`) when a field is missing.

### Added
- **Self-hosted auto-updates** via a prowoos.com JSON manifest (`REST_Posts_Embedder_Update_Checker`). New releases appear on the wp-admin Plugins/Updates screen like any other plugin; supports `?force-check`.
- **Spanish (es_ES) translation** plus a translatable byline date format, so the byline reads `8 de junio 2026, por Autor` on Spanish sites and `8th of June 2026, by Author` on English ones (driven by the site locale via `wp_date`/gettext).

### Security
- Restricted the shortcode `endpoint` attribute to `http`/`https` and added `wp_http_validate_url()` to reduce the SSRF surface from a shortcode-supplied URL.
- Added `wp_unslash()` and `isset()` guards to the `$_POST`/nonce reads in the source add/edit/delete handler.

### Changed
- Retired the non-functional WordPress.org deploy workflow in favour of the self-hosted update channel.
- `readme.txt` Stable tag corrected (was `1.5`, now matches the plugin version).

## [3.5.2] - 2025-10-25

### Fixed
- **CRITICAL: Grid layout structure** - Fixed posts stacking vertically instead of displaying in columns
- Moved `.wrapper` and `.embed-posts-wrapper` containers outside the foreach loop
- Changed from N individual grid containers (one per post) to 1 grid container with N items
- Grid columns now properly display posts side-by-side as configured

### Technical Details
- Restructured HTML in `shortcodes/functions.php`:
  - Grid container now wraps all posts collectively instead of individually
  - Each post is now an `<article>` element within a shared grid
  - Proper CSS grid layout now functions as intended

## [3.5.1] - 2025-10-25

### Fixed
- **Featured images not displaying** - Added multiple fallback sizes (medium → thumbnail → full → source_url)
- **Grid layout broken** - Fixed `.wrapper` CSS causing posts to stack instead of display side-by-side
- **CSS width issues** - Changed wrapper from 50% width with float to 100% width without float
- Grid columns now properly applied and posts display in configured columns

### Added
- **Show/Hide Featured Images** settings in Styling tab:
  - Option to show/hide images on Desktop
  - Option to show/hide images on Mobile
  - Independent control for each device type
- Dynamic CSS to hide images based on settings

### Improved
- Featured image detection now tries multiple image sizes before giving up
- Better fallback handling when medium size doesn't exist
- More robust image URL extraction from REST API response

### Technical Details
- New options: `embed_posts_show_images_desktop`, `embed_posts_show_images_mobile`
- Wrapper CSS override in inline styles to fix layout
- Conditional CSS injection for image visibility

## [3.5.0] - 2025-10-25

### Summary
Complete admin interface overhaul with styling controls, custom CSS, configurable caching, and comprehensive documentation. This version represents the culmination of all v3.x improvements.

### All Features from v3.1.0 - v3.4.0
- Comprehensive API endpoint documentation
- Styling tab with column controls
- Custom CSS support
- Configurable cache expiration
- Enhanced user experience throughout

---

## [3.4.0] - 2025-10-25

### Added
- **Configurable Cache Expiration** - Choose how long to cache API responses:
  - Preset options: 1 hour, 3 hours, 6 hours, 12 hours, 24 hours
  - Custom hours option (1-168 hours / 1 week maximum)
  - Dynamic JavaScript to show/hide custom hours field
- New function: `get_cache_expiration()` to calculate cache time dynamically

### Changed
- Cache Management tab reorganized with separate sections
- Cache duration no longer hardcoded to 1 hour
- Shortcode now uses configurable cache expiration

### Technical Details
- New options: `embed_posts_cache_expiration`, `embed_posts_cache_custom_hours`
- Dynamic cache calculation based on user selection
- Supports preset and custom durations

---

## [3.3.0] - 2025-10-25

### Added
- **Custom CSS Textarea** in Styling tab
  - Large code-formatted textarea for custom styles
  - Helpful examples and usage instructions
  - Automatically enqueued on frontend
  - No need for `<style>` tags
- Custom CSS sanitization and validation

### Technical Details
- New option: `embed_posts_custom_css`
- Inline CSS injection via `wp_add_inline_style()`
- Automatic sanitization with `wp_strip_all_tags()`

---

## [3.2.0] - 2025-10-24

### Added
- **Column Configuration** for responsive grid layouts:
  - Desktop columns: 1-5 columns (default: 2)
  - Mobile columns: 1-3 columns (default: 1)
  - Responsive breakpoint at 768px
- Dynamic CSS grid generation based on settings
- Column validation with min/max constraints

### Changed
- CSS grid columns now dynamically set via inline CSS
- Removed hardcoded `auto-fit` grid template

### Technical Details
- New options: `embed_posts_columns_desktop`, `embed_posts_columns_mobile`
- New sanitization functions: `sanitize_columns_desktop()`, `sanitize_columns_mobile()`
- Inline CSS generated on every page load with current settings

---

## [3.1.0] - 2025-10-23

### Added
- **Comprehensive API Endpoint Documentation** in Feed Sources tab:
  - How to construct REST API endpoint URLs
  - Basic endpoint example with `?_embed` parameter
  - Filter by categories with example (`?categories=111`)
  - Filter by tags with example (`?tags=222`)
  - Combine multiple filters example
  - Instructions on finding category/tag IDs in WordPress admin
  - Note about importance of `?_embed` parameter
- Info box with prominent styling and clear examples

### Changed
- Renamed "Legacy Settings" tab to "Styling"
- Removed REST API Endpoint field from Styling tab
- Endpoint configuration now only in Feed Sources tab
- Improved admin interface organization

### Improved
- Better user guidance throughout admin
- Clearer separation of concerns between tabs
- More helpful field descriptions

## [3.0.0] - 2025-10-22

### 🚀 Major Feature: Multi-Source Feed Support

This is a **major release** with breaking changes in the admin interface, but full backward compatibility for existing installations.

### Added
- **Multiple feed source management** - Configure and manage unlimited REST API sources
- **New admin interface** with tabbed navigation:
  - **Feed Sources tab** - Add, edit, delete, and manage multiple sources
  - **Legacy Settings tab** - Backward compatible single-source settings
  - **Cache Management tab** - Dedicated cache clearing interface
- **Source-specific shortcodes** - Use `[posts_embedder source="source-id"]` to display different feeds
- **Source enable/disable toggle** - Control which sources are active
- **Source metadata** - Each source has unique ID, name, endpoint, and post count
- **Automatic migration** - Existing single-source configurations automatically migrate to new format
- **Visual source status indicators** - See at a glance which sources are enabled/disabled

### Changed
- Admin interface completely redesigned with tabbed navigation
- Settings page now focuses on multi-source management
- Old single-source settings moved to "Legacy Settings" tab
- Cache management moved to dedicated tab

### Technical Details
- New database option: `rest_posts_embedder_sources` (array of source configurations)
- Source structure: `id`, `name`, `endpoint`, `count`, `enabled`
- Shortcode accepts new `source` parameter
- Full backward compatibility maintained for existing installations

### Usage Examples

**Display default source (backward compatible):**
```
[posts_embedder]
```

**Display specific source:**
```
[posts_embedder source="my-blog"]
[posts_embedder source="news-feed"]
[posts_embedder source="portfolio-posts"]
```

**Override source settings:**
```
[posts_embedder source="my-blog" count="10"]
```

### Migration Notes
- Existing single-source configurations automatically convert to a "default" source on activation
- Legacy settings still work and are available in the "Legacy Settings" tab
- No action required from users - everything continues to work as before

## [2.9.0] - 2025-10-21

### Added
- **PHPDoc comments** for all functions with detailed descriptions and parameters
- **Plugin constants** for default values (endpoint, count, cache expiration, min/max values)
- **Cache management** section in admin with clear cache button
- **Lazy loading** for featured images using native `loading="lazy"` attribute
- **Developer filters/hooks** for extensibility:
  - `rest_posts_embedder_endpoint` - Filter endpoint URL
  - `rest_posts_embedder_count` - Filter post count
  - `rest_posts_embedder_post_html` - Filter individual post HTML
  - `rest_posts_embedder_output` - Filter complete output HTML
- **Admin notices** with success/error messages for settings and cache operations
- **Nonce verification** for cache clear action

### Improved
- **Error messages** now include specific details (error codes, endpoint URLs) for easier debugging
- Error messages include helpful suggestions for resolution
- All default values now use centralized constants
- CSS version now uses plugin version constant for automatic cache busting
- Better code organization with comprehensive documentation

### Changed
- Replaced hardcoded default values with constants throughout codebase
- Enhanced validation error messages with context and ranges
- Cache expiration now uses constant instead of hardcoded value

## [2.8.1] - 2025-10-10

### Fixed
- Replaced deprecated `date_i18n()` with modern `wp_date()` function for better timezone handling
- Removed overly specific CSS selectors targeting post ID #1423
- Added generic `.embed-posts-inline` class for reusable inline image layouts

### Improved
- Added REST API endpoint URL validation with warning messages
- Added check for "wp-json" in endpoint URL to ensure valid WordPress REST API
- Improved CSS portability across different sites and themes
- Better responsive design for inline image layouts

## [2.8.0] - 2025-10-20

### Fixed
- Fixed namespace issues in admin and shortcode action/filter hooks
- Added server-side validation for post count (1-20 range)
- Added JSON decode error handling with proper error messages
- Replaced deprecated `_e()` translation functions with `esc_html_e()`
- Updated CSS versioning to use plugin version instead of hardcoded value

### Improved
- Enhanced error handling with specific messages for JSON parsing failures
- Added validation error messages for admin settings
- Better array validation for remote posts response

## [2.7.1] - 2025-10-17

### Fixed
- Fixed namespace inconsistency in hook registrations (plugins_loaded, plugin_action_links, shortcode)
- Fixed incorrect uninstall constant check (WP_UNINSTALL_HOOK → WP_UNINSTALL_PLUGIN)
- Fixed cache cleanup to properly delete all transients with plugin prefix pattern

### Security
- Added rel="noopener noreferrer" to all external links to prevent tabnabbing attacks

## [2.7.0] - 2024-12-14
- Enhanced features (existing version)

## [2.0.1] - 2023-11-10
- Added internationalization support
- Improved error handling
- Enhanced caching mechanism

## [1.5.2] - 2022-10-25
- Enhanced features (existing version)

## [1.4.0] - 2022-10-28
- Added admin panel

## [1.0] - 2022-10-11 
- Initial release
