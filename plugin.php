<?php
/**
 * The plugin itself: constants, feed sources, activation and the files that
 * make up the admin screens, the shortcodes and the block. Loaded by the main
 * plugin file once it knows no other copy of the plugin is running.
 *
 * @package prowoos-rest-posts-embedder
 */

namespace RestPostsEmbedder;

// Disable direct file access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// self-hosted-build-only:start
// The wordpress.org build has no demo feed: it contacts only the sites an
// administrator enters as feed sources.
// Demo feed of English ProWoos posts (prowoos.com filters by language with
// ?lang=). Since 3.11.0 a site uses it only after an administrator adds it
// with the "Add the demo feed" button; sites that had it before keep it.
// Administrators see a notice above it on the front end.
if ( ! defined( 'REST_POSTS_EMBEDDER_DEFAULT_ENDPOINT' ) ) {
	define( 'REST_POSTS_EMBEDDER_DEFAULT_ENDPOINT', 'https://prowoos.com/wp-json/wp/v2/posts?lang=en&_embed' );
}
// Demo endpoint used before the feed was limited to English. Still stored in
// the options of existing installs; recognized as the demo and upgraded to
// REST_POSTS_EMBEDDER_DEFAULT_ENDPOINT when rendered.
if ( ! defined( 'REST_POSTS_EMBEDDER_LEGACY_DEMO_ENDPOINT' ) ) {
	define( 'REST_POSTS_EMBEDDER_LEGACY_DEMO_ENDPOINT', 'https://prowoos.com/wp-json/wp/v2/posts?_embed' );
}
// self-hosted-build-only:end
if ( ! defined( 'REST_POSTS_EMBEDDER_DEFAULT_COUNT' ) ) {
	define( 'REST_POSTS_EMBEDDER_DEFAULT_COUNT', 5 );
}
if ( ! defined( 'REST_POSTS_EMBEDDER_MIN_COUNT' ) ) {
	define( 'REST_POSTS_EMBEDDER_MIN_COUNT', 1 );
}
if ( ! defined( 'REST_POSTS_EMBEDDER_MAX_COUNT' ) ) {
	define( 'REST_POSTS_EMBEDDER_MAX_COUNT', 20 );
}
if ( ! defined( 'REST_POSTS_EMBEDDER_CACHE_EXPIRATION' ) ) {
	define( 'REST_POSTS_EMBEDDER_CACHE_EXPIRATION', HOUR_IN_SECONDS );
}
// Excerpt length is measured in characters. 0 means "no truncation" (use the
// full excerpt returned by the remote site). The default is a reasonable card
// length and can be overridden globally or per feed source.
if ( ! defined( 'REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH' ) ) {
	define( 'REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH', 200 );
}
if ( ! defined( 'REST_POSTS_EMBEDDER_MAX_COLUMNS' ) ) {
	define( 'REST_POSTS_EMBEDDER_MAX_COLUMNS', 5 );
}
if ( ! defined( 'REST_POSTS_EMBEDDER_MAX_EXCERPT_LENGTH' ) ) {
	define( 'REST_POSTS_EMBEDDER_MAX_EXCERPT_LENGTH', 2000 );
}
// self-hosted-build-only:start
// A wordpress.org install never had the embed_posts_ options, and options of
// that name there would belong to something else, so its build has no migration.
/**
 * Settings stored under the generic embed_posts_ names before 3.11.0, and
 * the names that replace them.
 *
 * @since 3.11.0
 * @return array Old option name => new option name.
 */
function legacy_option_names() {
	$names = array();
	foreach ( array( 'endpoint', 'count', 'layout', 'excerpt_length', 'columns_desktop', 'columns_mobile', 'show_images_desktop', 'show_images_mobile', 'custom_css', 'cache_expiration', 'cache_custom_hours' ) as $setting ) {
		$names[ 'embed_posts_' . $setting ] = 'rest_posts_embedder_' . $setting;
	}
	return $names;
}

/**
 * Copy the settings of a site updated from before 3.11.0 to their new names.
 *
 * Runs once per site, when the plugin loads, so every later read finds the
 * settings. On a network each site copies its own the first time it loads.
 * A setting already stored under its new name is never overwritten. The old
 * options stay in place, so going back to an earlier version loses nothing;
 * uninstalling removes both.
 *
 * @since 3.11.0
 * @return void
 */
function migrate_legacy_options() {
	if ( '1' === get_option( 'rest_posts_embedder_options_version' ) ) {
		return;
	}

	$missing = new \stdClass();
	foreach ( legacy_option_names() as $old => $new ) {
		$value = get_option( $old, $missing );
		if ( $value !== $missing && get_option( $new, $missing ) === $missing ) {
			add_option( $new, $value );
		}
	}
	update_option( 'rest_posts_embedder_options_version', '1' );
}
migrate_legacy_options();
// self-hosted-build-only:end

// self-hosted-build-only:start
// wordpress.org delivers translations as language packs, which WordPress loads
// on its own, so its build has no load_plugin_textdomain() call. The bundled
// files in /languages are found through the Domain Path header.
/**
 * Load plugin text domain for internationalization.
 *
 * @since 2.9.0
 * @return void
 */
function rest_posts_embedder_load_textdomain() {
	load_plugin_textdomain( 'prowoos-rest-posts-embedder', false, dirname( plugin_basename( REST_POSTS_EMBEDDER_FILE ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'RestPostsEmbedder\\rest_posts_embedder_load_textdomain' );
// self-hosted-build-only:end

/**
 * Feed sources a site starts with before it has saved any.
 *
 * A site starts without a source: the plugin contacts no other site until
 * an administrator adds one.
 *
 * @since 3.9.0
 * @since 3.11.0 No source by default.
 * @return array Sources keyed by ID.
 */
function default_sources() {
	// self-hosted-build-only:start
	// A site that still has the single endpoint of versions before 3.0 gets
	// it as its "Default Source".
	$old_endpoint = get_option( 'rest_posts_embedder_endpoint', '' );
	if ( is_string( $old_endpoint ) && '' !== $old_endpoint ) {
		return array(
			'default' => array(
				'id'             => 'default',
				'name'           => __( 'Default Source', 'prowoos-rest-posts-embedder' ),
				'endpoint'       => $old_endpoint,
				'count'          => get_option( 'rest_posts_embedder_count', REST_POSTS_EMBEDDER_DEFAULT_COUNT ),
				'excerpt_length' => REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH,
				'enabled'        => true,
			),
		);
	}
	// self-hosted-build-only:end
	return array();
}

// self-hosted-build-only:start
/**
 * Add the ProWoos demo feed to this site, on an administrator's request.
 *
 * Adds a "ProWoos Demo Feed" source, unless a source already uses the demo
 * endpoint, and makes the shortcode without a source show the demo feed when
 * the site has no default endpoint of its own.
 *
 * @since 3.11.0
 * @return void
 */
function add_demo_feed() {
	$sources  = get_sources();
	$has_demo = false;
	foreach ( $sources as $source ) {
		if ( isset( $source['endpoint'] ) && Shortcodes\is_demo_endpoint( $source['endpoint'] ) ) {
			$has_demo = true;
		}
	}

	if ( ! $has_demo ) {
		$source_id = 'default';
		for ( $i = 2; isset( $sources[ $source_id ] ); $i++ ) {
			$source_id = 'demo-' . $i;
		}
		$sources[ $source_id ] = array(
			'id'             => $source_id,
			'name'           => __( 'ProWoos Demo Feed', 'prowoos-rest-posts-embedder' ),
			'endpoint'       => REST_POSTS_EMBEDDER_DEFAULT_ENDPOINT,
			'count'          => REST_POSTS_EMBEDDER_DEFAULT_COUNT,
			'excerpt_length' => REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH,
			'enabled'        => true,
		);
		update_option( 'rest_posts_embedder_sources', $sources );
	}

	if ( '' === get_default_endpoint() ) {
		update_option( 'rest_posts_embedder_endpoint', REST_POSTS_EMBEDDER_DEFAULT_ENDPOINT );
	}
}

/**
 * Whether this site shows the ProWoos demo feed: it has an enabled feed
 * source that fetches the demo endpoint.
 *
 * Deleting that source, disabling it or pointing it at another site ends the
 * site's use of the demo feed everywhere, see get_default_endpoint().
 *
 * @since 3.11.1
 * @return bool
 */
function demo_feed_enabled() {
	foreach ( get_sources() as $source ) {
		if ( is_array( $source ) && ! empty( $source['enabled'] ) && isset( $source['endpoint'] ) && Shortcodes\is_demo_endpoint( $source['endpoint'] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Remove the stored default endpoint when it is the demo feed and no feed
 * source uses the demo feed any more.
 *
 * Called after the sources change. A demo source that is only disabled keeps
 * the stored endpoint, so enabling it again restores the feed of the
 * shortcode without a source.
 *
 * @since 3.11.1
 * @return void
 */
function forget_unused_demo_endpoint() {
	if ( ! Shortcodes\is_demo_endpoint( get_option( 'rest_posts_embedder_endpoint', '' ) ) ) {
		return;
	}
	foreach ( get_sources() as $source ) {
		if ( is_array( $source ) && isset( $source['endpoint'] ) && Shortcodes\is_demo_endpoint( $source['endpoint'] ) ) {
			return;
		}
	}
	delete_option( 'rest_posts_embedder_endpoint' );
}
// self-hosted-build-only:end

/**
 * The current site's feed sources.
 *
 * Activation stores the defaults for the site it runs on only. On a
 * multisite network every other site, and every site created later, has no
 * stored sources, so they are worked out here when read instead: a site that
 * never saved its sources behaves exactly like a freshly activated one. A
 * site that deleted all its sources has an empty list stored and keeps it.
 *
 * @since 3.9.0
 * @return array Sources keyed by ID.
 */
function get_sources() {
	$sources = get_option( 'rest_posts_embedder_sources', null );
	if ( null === $sources || false === $sources ) {
		return default_sources();
	}
	return is_array( $sources ) ? $sources : array();
}

/**
 * The endpoint of a shortcode that names neither a source nor an endpoint.
 *
 * @since 3.9.0
 * @since 3.11.0 Empty on a site that stored none.
 * @return string Endpoint URL, or '' when the site has none.
 */
function get_default_endpoint() {
	// self-hosted-build-only:start
	// A default endpoint is stored by versions before 3.0 and by the demo
	// feed. The demo endpoint counts only while the site has an enabled
	// source for it, so removing that source stops every request to it.
	$endpoint = get_option( 'rest_posts_embedder_endpoint', '' );
	if ( is_string( $endpoint ) && '' !== $endpoint && ( ! Shortcodes\is_demo_endpoint( $endpoint ) || demo_feed_enabled() ) ) {
		return $endpoint;
	}
	// self-hosted-build-only:end
	return '';
}

/**
 * Plugin activation hook.
 * Stores the default options for the current site. Other sites of a network
 * need no setup: see get_sources() and get_default_endpoint().
 *
 * @since 1.0.0
 * @return void
 */
function rest_posts_embedder_activate() {
	// Only a site that never stored its sources gets the defaults. An empty
	// list is a site that deleted them all, and it stays empty.
	$stored_sources = get_option( 'rest_posts_embedder_sources', null );
	if ( null === $stored_sources || false === $stored_sources ) {
		update_option( 'rest_posts_embedder_sources', default_sources() );
	}

	// Keep old options for backward compatibility. No default endpoint is
	// stored.
	if ( ! get_option( 'rest_posts_embedder_count' ) ) {
		add_option( 'rest_posts_embedder_count', REST_POSTS_EMBEDDER_DEFAULT_COUNT );
	}
}
register_activation_hook( REST_POSTS_EMBEDDER_FILE, 'RestPostsEmbedder\\rest_posts_embedder_activate' );

/**
 * Plugin deactivation hook.
 * Cleans up all plugin transients on deactivation.
 *
 * @since 1.0.0
 * @return void
 */
function rest_posts_embedder_deactivate() {
	global $wpdb;
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_rest_posts_embedder_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_rest_posts_embedder_' ) . '%'
		)
	);
}
register_deactivation_hook( REST_POSTS_EMBEDDER_FILE, 'RestPostsEmbedder\\rest_posts_embedder_deactivate' );

// Uninstalling is handled by uninstall.php, which WordPress runs when the
// plugin is deleted.

/**
 * Add settings link to plugin action links.
 *
 * @since 1.0.0
 * @param array $links Existing plugin action links.
 * @return array Modified plugin action links.
 */
function rest_posts_embedder_settings_link( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=rest-posts-embedder-settings' ) ) . '">' . esc_html__( 'Settings', 'prowoos-rest-posts-embedder' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( REST_POSTS_EMBEDDER_FILE ), 'RestPostsEmbedder\\rest_posts_embedder_settings_link' );

// Include admin functions
require plugin_dir_path( REST_POSTS_EMBEDDER_FILE ) . 'admin/functions.php';

// Include shortcode functions
require plugin_dir_path( REST_POSTS_EMBEDDER_FILE ) . 'shortcodes/layouts.php';
require plugin_dir_path( REST_POSTS_EMBEDDER_FILE ) . 'shortcodes/functions.php';
require plugin_dir_path( REST_POSTS_EMBEDDER_FILE ) . 'shortcodes/local.php';
// self-hosted-build-only:start
// [prowoos_posts_grid], the shortcode of the ProWoos Posts Grid plugin, for
// sites that moved from it. The wordpress.org build has no such alias.
require plugin_dir_path( REST_POSTS_EMBEDDER_FILE ) . 'shortcodes/posts-grid-alias.php';
// self-hosted-build-only:end

// Block editor block
require plugin_dir_path( REST_POSTS_EMBEDDER_FILE ) . 'blocks/posts-grid.php';

// Register shortcode
add_shortcode( 'rest_posts_embedder', 'RestPostsEmbedder\\Shortcodes\\rest_posts_embedder' );
// self-hosted-build-only:start
// [posts_embedder] was the shortcode before 3.12.0. Pages written with it keep
// working on the sites that update from prowoos.com.
add_shortcode( 'posts_embedder', 'RestPostsEmbedder\\Shortcodes\\rest_posts_embedder' );
// self-hosted-build-only:end

// AJAX handler for the "Load More" button (front-end, available to logged-out
// visitors too). It fetches the next page of posts using a server-issued token
// so an arbitrary endpoint URL can never be supplied by the client.
add_action( 'wp_ajax_rest_posts_embedder_load_more', 'RestPostsEmbedder\\Shortcodes\\rest_posts_embedder_load_more' );
add_action( 'wp_ajax_nopriv_rest_posts_embedder_load_more', 'RestPostsEmbedder\\Shortcodes\\rest_posts_embedder_load_more' );

// self-hosted-build-only:start
// The wordpress.org build (./build-zip.sh --wporg) drops this block, the class
// file and the Update URI header: wordpress.org serves its own updates.
// Self-hosted update checker. Polls a prowoos.com JSON manifest so new releases
// show up in wp-admin like any other plugin update. Loaded on every request:
// WordPress also rebuilds its plugin update list from WP-Cron (including cron
// run inside a front-end request with ALTERNATE_WP_CRON), WP-CLI and the REST
// API, and a rebuild without this filter drops the self-hosted release from
// the list, so the update notice disappears and auto-updates never see it.
// The checker only registers hooks; the manifest is fetched when WordPress
// runs an update check.
require plugin_dir_path( REST_POSTS_EMBEDDER_FILE ) . 'includes/class-update-checker.php';
new \REST_Posts_Embedder_Update_Checker( plugin_basename( REST_POSTS_EMBEDDER_FILE ) );
// self-hosted-build-only:end
