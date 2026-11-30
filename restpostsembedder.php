<?php
/**
 * Plugin Name: REST Posts Embedder
 * Description: Embed posts from a specified REST API endpoint with enhanced features.
 * Plugin URI:  https://github.com/rafael-minuesa/REST_Posts-Embedder
 * Author:      Rafael Minuesa
 * Author URI:  https://www.linkedin.com/in/rafaelminuesa/
 * Version:     3.11.0
 * Requires at least: 5.3
 * Requires PHP: 7.4
 * Update URI:  https://prowoos.com/wp-content/uploads/rpe-updates/restpostsembedder.json
 * Text Domain: rest-posts-embedder
 * Domain Path: /languages
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package rest-posts-embedder
 */

// Define the namespace
namespace RestPostsEmbedder;

// Disable direct file access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The plugin exists in two editions with different folder names, the
// self-hosted one (restpostsembedder) and the wordpress.org one
// (rest-posts-embedder). They share their code and settings, so only one can
// run. When a copy is already running, this one stays out of the way: it
// refuses to be activated and tells administrators what to do. Everything
// else lives in plugin.php, because PHP declares the functions of a file
// before it runs the file's first line.
if ( defined( 'REST_POSTS_EMBEDDER_FILE' ) ) {
	if ( REST_POSTS_EMBEDDER_FILE !== __FILE__ ) {
		$rest_posts_embedder_conflict = static function () {
			return sprintf(
				/* translators: 1: folder of the copy that is running, 2: folder of the second copy. */
				__( 'REST Posts Embedder is installed twice, in the folders %1$s and %2$s. Only one copy can run, and %1$s is the one running. Deactivate and delete the copy you do not want. Your feed sources and settings are kept as long as one copy stays installed.', 'rest-posts-embedder' ),
				basename( dirname( plugin_basename( REST_POSTS_EMBEDDER_FILE ) ) ),
				basename( dirname( plugin_basename( __FILE__ ) ) )
			);
		};
		register_activation_hook(
			__FILE__,
			static function () use ( $rest_posts_embedder_conflict ) {
				wp_die( esc_html( $rest_posts_embedder_conflict() ), '', array( 'back_link' => true ) );
			}
		);
		add_action(
			'admin_notices',
			static function () use ( $rest_posts_embedder_conflict ) {
				if ( current_user_can( 'activate_plugins' ) ) {
					echo '<div class="notice notice-error"><p>' . esc_html( $rest_posts_embedder_conflict() ) . '</p></div>';
				}
			}
		);
		unset( $rest_posts_embedder_conflict );
	}
	return;
}
define( 'REST_POSTS_EMBEDDER_FILE', __FILE__ );

// Define plugin constants
if ( ! defined( 'REST_POSTS_EMBEDDER_VERSION' ) ) {
	define( 'REST_POSTS_EMBEDDER_VERSION', '3.11.0' );
}

require __DIR__ . '/plugin.php';
