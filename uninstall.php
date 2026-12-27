<?php
/**
 * Removes everything the plugin stored, on every site of a network.
 *
 * Deleting the plugin deletes its feed sources and settings too. To keep them
 * across a reinstall, deactivate the plugin and replace its folder instead.
 *
 * @package prowoos-rest-posts-embedder
 */

// If uninstall is not called from WordPress, exit
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit();
}

// A site can hold a second copy of this plugin in another folder: the plugin
// directory uses prowoos-rest-posts-embedder, and zips from the plugin's repository
// use restpostsembedder. Both copies use the same feed sources and settings.
// While the other copy is still installed, deleting this one must leave that
// data alone.
$rest_posts_embedder_other_edition = ( 0 === strpos( (string) WP_UNINSTALL_PLUGIN, 'prowoos-rest-posts-embedder/' ) )
	? 'restpostsembedder/restpostsembedder.php'
	: 'prowoos-rest-posts-embedder/prowoos-rest-posts-embedder.php';
$rest_posts_embedder_keep_shared   = file_exists( WP_PLUGIN_DIR . '/' . $rest_posts_embedder_other_edition );

// self-hosted-build-only:start
/**
 * Remove what only the self-hosted edition stores on the current site.
 *
 * @return void
 */
$rest_posts_embedder_uninstall_self_hosted_data = static function () {
	global $wpdb;

	// Data only a site updated from the self-hosted releases can have: the
	// settings under their names before 3.11.0 (the update leaves them in
	// place), the update manifest, and the Load More transients of 3.7.0.
	foreach ( array( 'embed_posts_endpoint', 'embed_posts_count', 'embed_posts_layout', 'embed_posts_excerpt_length', 'embed_posts_columns_desktop', 'embed_posts_columns_mobile', 'embed_posts_show_images_desktop', 'embed_posts_show_images_mobile', 'embed_posts_custom_css', 'embed_posts_cache_expiration', 'embed_posts_cache_custom_hours' ) as $legacy_option ) {
		delete_option( $legacy_option );
	}
	delete_transient( 'rest_posts_embedder_update_data' );
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_rpe_lm_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_rpe_lm_' ) . '%'
		)
	);
};
// self-hosted-build-only:end

/**
 * Remove the plugin's data from the current site.
 *
 * A closure, so that deleting two copies of the plugin in one request does
 * not declare the same function twice.
 *
 * @param bool $keep_shared Keep the data the other copy of the plugin uses
 *                          too, because it is still installed.
 * @return void
 */
$rest_posts_embedder_uninstall_site = static function ( $keep_shared ) {
	global $wpdb;

	if ( $keep_shared ) {
		return;
	}

	$options = array(
		// Feed sources and the pre-3.0 single endpoint.
		'rest_posts_embedder_sources',
		'rest_posts_embedder_endpoint',
		'rest_posts_embedder_count',
		// Styling settings.
		'rest_posts_embedder_layout',
		'rest_posts_embedder_excerpt_length',
		'rest_posts_embedder_columns_desktop',
		'rest_posts_embedder_columns_mobile',
		'rest_posts_embedder_show_images_desktop',
		'rest_posts_embedder_show_images_mobile',
		// Written only by the copy from the plugin's repository.
		'rest_posts_embedder_custom_css',
		// Cache settings.
		'rest_posts_embedder_cache_expiration',
		'rest_posts_embedder_cache_custom_hours',
		'rest_posts_embedder_cache_generation',
		'rest_posts_embedder_options_version',
	);
	foreach ( $options as $option ) {
		delete_option( $option );
	}

	// Cached feeds and page counts (hashed names). With a persistent object
	// cache these are not in the options table and simply expire.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_rest_posts_embedder_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_rest_posts_embedder_' ) . '%'
		)
	);

	// Load More token contexts (one non-autoloaded option per feed)
	$lm_options = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( 'rest_posts_embedder_lm_' ) . '%'
		)
	);
	foreach ( $lm_options as $lm_option ) {
		delete_option( $lm_option );
	}
};

if ( is_multisite() ) {
	$rest_posts_embedder_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $rest_posts_embedder_site_ids as $rest_posts_embedder_site_id ) {
		switch_to_blog( $rest_posts_embedder_site_id );
		// self-hosted-build-only:start
		$rest_posts_embedder_uninstall_self_hosted_data();
		// self-hosted-build-only:end
		$rest_posts_embedder_uninstall_site( $rest_posts_embedder_keep_shared );
		restore_current_blog();
	}
} else {
	// self-hosted-build-only:start
	$rest_posts_embedder_uninstall_self_hosted_data();
	// self-hosted-build-only:end
	$rest_posts_embedder_uninstall_site( $rest_posts_embedder_keep_shared );
}
