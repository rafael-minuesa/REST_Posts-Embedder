<?php
/**
 * Admin functions for REST Posts Embedder.
 *
 * @package rest-posts-embedder
 * @since 1.0.0
 */

namespace RestPostsEmbedder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the settings page in WordPress admin menu.
 *
 * @since 1.0.0
 * @return void
 */
function settings_page() {
	add_options_page(
		__( 'REST Posts Embedder Settings', 'rest-posts-embedder' ),
		__( 'REST Posts Embedder', 'rest-posts-embedder' ),
		'manage_options',
		'rest-posts-embedder-settings',
		'RestPostsEmbedder\\Admin\\settings_page_html'
	);
}
add_action( 'admin_menu', 'RestPostsEmbedder\\Admin\\settings_page' );

/**
 * Load the settings page script.
 *
 * @since 3.11.0
 * @param string $hook_suffix Current admin page.
 * @return void
 */
function enqueue_settings_script( $hook_suffix ) {
	if ( 'settings_page_rest-posts-embedder-settings' !== $hook_suffix ) {
		return;
	}
	wp_enqueue_script(
		'rest-posts-embedder-admin-settings',
		plugin_dir_url( __DIR__ ) . 'assets/js/admin-settings.js',
		array(),
		REST_POSTS_EMBEDDER_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'RestPostsEmbedder\\Admin\\enqueue_settings_script' );

/**
 * Generate the ID of a new feed source from its name.
 *
 * The ID is typed into shortcodes and travels through URLs and form fields,
 * so it is limited to characters every one of those keeps unchanged: lowercase
 * ASCII letters, digits, hyphens and underscores. sanitize_title() alone
 * percent-encodes non-Latin names ("東京" becomes "%e6%9d%b1%e4%ba%ac"), and
 * sanitize_key() then strips the percent signs when the ID is read back, so
 * such a source could not be found again.
 *
 * @since 3.9.0
 * @param string $name    Source name.
 * @param array  $sources Existing sources, keyed by ID.
 * @return string New, unused ID.
 */
function generate_source_id( $name, $sources ) {
	$slug = preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( (string) $name ) ) );
	$slug = substr( trim( $slug, '-' ), 0, 60 );
	if ( '' === $slug ) {
		// Nothing usable in the name, e.g. one written entirely in CJK.
		$slug = 'feed';
	}

	$base      = $slug . '_' . time();
	$source_id = $base;
	// Two sources saved within the same second must not overwrite each other.
	for ( $i = 2; isset( $sources[ $source_id ] ); $i++ ) {
		$source_id = $base . '-' . $i;
	}
	return $source_id;
}

/**
 * Handle source management actions (add, edit, delete).
 *
 * @since 3.0.0
 * @return void
 */
function handle_source_actions() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// self-hosted-build-only:start
	// Add the demo feed, on request only: the plugin contacts prowoos.com for
	// it from then on.
	if ( isset( $_POST['add_demo_feed'] ) ) {
		if ( ! isset( $_POST['demo_feed_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['demo_feed_nonce'] ) ), 'rest_posts_embedder_add_demo_feed' ) ) {
			return;
		}
		\RestPostsEmbedder\add_demo_feed();
		add_settings_error( 'rest_posts_embedder_messages', 'demo_feed_added', __( 'Demo feed added.', 'rest-posts-embedder' ), 'success' );
		return;
	}
	// self-hosted-build-only:end

	$sources = \RestPostsEmbedder\get_sources();

	// Handle delete source
	if ( isset( $_POST['delete_source'] ) && isset( $_POST['source_id'] ) ) {
		if ( ! isset( $_POST['source_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['source_nonce'] ) ), 'rest_posts_embedder_manage_source' ) ) {
			return;
		}

		$source_id = \RestPostsEmbedder\Shortcodes\resolve_source_id( $sources, sanitize_title( wp_unslash( $_POST['source_id'] ) ) );
		if ( '' !== $source_id ) {
			unset( $sources[ $source_id ] );
			update_option( 'rest_posts_embedder_sources', $sources );
			// self-hosted-build-only:start
			\RestPostsEmbedder\forget_unused_demo_endpoint();
			// self-hosted-build-only:end
			add_settings_error(
				'rest_posts_embedder_messages',
				'source_deleted',
				__( 'Source deleted successfully!', 'rest-posts-embedder' ),
				'success'
			);
		}
	}

	// Handle add/edit source
	if ( isset( $_POST['save_source'] ) ) {
		if ( ! isset( $_POST['source_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['source_nonce'] ) ), 'rest_posts_embedder_manage_source' ) ) {
			return;
		}

		// Empty for a new source. An ID that matches no stored source is treated
		// as new too, so a request cannot choose its own ID.
		$source_id             = isset( $_POST['source_id'] )
			? \RestPostsEmbedder\Shortcodes\resolve_source_id( $sources, sanitize_title( wp_unslash( $_POST['source_id'] ) ) )
			: '';
		$source_name           = isset( $_POST['source_name'] ) ? sanitize_text_field( wp_unslash( $_POST['source_name'] ) ) : '';
		$source_endpoint       = isset( $_POST['source_endpoint'] ) ? esc_url_raw( wp_unslash( $_POST['source_endpoint'] ), array( 'http', 'https' ) ) : '';
		$source_count          = isset( $_POST['source_count'] ) ? absint( wp_unslash( $_POST['source_count'] ) ) : REST_POSTS_EMBEDDER_DEFAULT_COUNT;
		$source_excerpt_length = isset( $_POST['source_excerpt_length'] )
			? \RestPostsEmbedder\Shortcodes\sanitize_excerpt_length( sanitize_text_field( wp_unslash( $_POST['source_excerpt_length'] ) ) )
			: REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH;
		$source_enabled        = isset( $_POST['source_enabled'] ) ? true : false;
		// '' = the site's layout setting.
		$source_layout = isset( $_POST['source_layout'] )
			? \RestPostsEmbedder\Shortcodes\sanitize_layout( sanitize_key( wp_unslash( $_POST['source_layout'] ) ) )
			: '';

		// Validate
		if ( empty( $source_name ) || empty( $source_endpoint ) ) {
			add_settings_error(
				'rest_posts_embedder_messages',
				'invalid_source',
				__( 'Error: Source name and endpoint are required.', 'rest-posts-embedder' ),
				'error'
			);
			return;
		}

		// Generate ID if new
		if ( '' === $source_id ) {
			$source_id = generate_source_id( $source_name, $sources );
		}

		$sources[ $source_id ] = array(
			'id'             => $source_id,
			'name'           => $source_name,
			'endpoint'       => $source_endpoint,
			'count'          => $source_count,
			'excerpt_length' => $source_excerpt_length,
			'layout'         => $source_layout,
			'enabled'        => $source_enabled,
		);

		update_option( 'rest_posts_embedder_sources', $sources );
		// self-hosted-build-only:start
		\RestPostsEmbedder\forget_unused_demo_endpoint();
		// self-hosted-build-only:end
		add_settings_error(
			'rest_posts_embedder_messages',
			'source_saved',
			__( 'Source saved successfully!', 'rest-posts-embedder' ),
			'success'
		);
	}
}

/**
 * Sanitize the Custom CSS setting when the Styling form is saved.
 *
 * WordPress lets only users with the edit_css capability write CSS (not the
 * administrators of a site in a network, and nobody when
 * DISALLOW_UNFILTERED_HTML is set). Such a user can save the other styling
 * settings, and the CSS that is stored stays as it is.
 *
 * @since 3.11.1
 * @param mixed $css Submitted CSS.
 * @return string CSS to store.
 */
function sanitize_custom_css( $css ) {
	if ( ! current_user_can( 'edit_css' ) ) {
		$stored = get_option( 'rest_posts_embedder_custom_css', '' );
		return is_string( $stored ) ? $stored : '';
	}
	return is_string( $css ) ? wp_strip_all_tags( $css ) : '';
}

/**
 * Handle cache clearing action.
 *
 * @since 2.9.0
 * @return void
 */
function handle_cache_clear() {
	if ( ! isset( $_POST['clear_cache_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['clear_cache_nonce'] ) ), 'rest_posts_embedder_clear_cache' ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Start a new cache generation. Every cache key includes it, so all
	// previously cached feeds are bypassed at once. This is what actually
	// clears the cache on sites with a persistent object cache (Redis,
	// Memcached), where transients never reach the options table.
	update_option( 'rest_posts_embedder_cache_generation', uniqid( '', true ) );

	// Without a persistent object cache the old transients sit in the options
	// table until they expire, so remove them now as well.
	global $wpdb;
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_rest_posts_embedder_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_rest_posts_embedder_' ) . '%'
		)
	);

	add_settings_error(
		'rest_posts_embedder_messages',
		'cache_cleared',
		__( 'Cache cleared successfully!', 'rest-posts-embedder' ),
		'success'
	);
}

/**
 * Render the settings page HTML.
 *
 * @since 1.0.0
 * @return void
 */
function settings_page_html() {
	// Check user capabilities
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Handle actions
	handle_source_actions();
	// Does nothing without its own valid nonce, which only the Clear Cache form sends.
	handle_cache_clear();

	// Get current tab
	$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'sources';
	$edit_source = '';
	if ( isset( $_GET['edit'] ) ) {
		$edit_source = sanitize_title( wp_unslash( $_GET['edit'] ) );
		if ( 'new' !== $edit_source ) {
			$edit_source = \RestPostsEmbedder\Shortcodes\resolve_source_id( \RestPostsEmbedder\get_sources(), $edit_source );
		}
	}

	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<?php settings_errors( 'rest_posts_embedder_messages' ); ?>

		<h2 class="nav-tab-wrapper">
			<a href="?page=rest-posts-embedder-settings&tab=sources" class="nav-tab <?php echo 'sources' === $current_tab ? 'nav-tab-active' : ''; ?>">
				<?php esc_html_e( 'Feed Sources', 'rest-posts-embedder' ); ?>
			</a>
			<a href="?page=rest-posts-embedder-settings&tab=styling" class="nav-tab <?php echo 'styling' === $current_tab ? 'nav-tab-active' : ''; ?>">
				<?php esc_html_e( 'Styling', 'rest-posts-embedder' ); ?>
			</a>
			<a href="?page=rest-posts-embedder-settings&tab=cache" class="nav-tab <?php echo 'cache' === $current_tab ? 'nav-tab-active' : ''; ?>">
				<?php esc_html_e( 'Cache Management', 'rest-posts-embedder' ); ?>
			</a>
		</h2>

		<?php
		if ( 'sources' === $current_tab ) {
			if ( 'new' === $edit_source || ! empty( $edit_source ) ) {
				render_source_form( $edit_source );
			} else {
				render_sources_list();
			}
		} elseif ( 'styling' === $current_tab ) {
			render_styling_settings();
		} elseif ( 'cache' === $current_tab ) {
			render_cache_management();
		}
		?>
	</div>
	<?php
}

/**
 * Render the list of feed sources.
 *
 * @since 3.0.0
 * @return void
 */
function render_sources_list() {
	$sources = \RestPostsEmbedder\get_sources();

	// self-hosted-build-only:start
	// Explain the demo feed while any part of the site still uses it.
	$bare_shortcode_is_demo = \RestPostsEmbedder\Shortcodes\is_demo_endpoint( \RestPostsEmbedder\get_default_endpoint() );
	$demo_in_use            = $bare_shortcode_is_demo;
	foreach ( $sources as $source ) {
		if ( \RestPostsEmbedder\Shortcodes\is_demo_endpoint( $source['endpoint'] ) ) {
			$demo_in_use = true;
		}
	}
	// self-hosted-build-only:end
	?>
	<div class="wrap">
		<h2><?php esc_html_e( 'Manage Feed Sources', 'rest-posts-embedder' ); ?>
			<a href="?page=rest-posts-embedder-settings&tab=sources&edit=new" class="page-title-action">
				<?php esc_html_e( 'Add New Source', 'rest-posts-embedder' ); ?>
			</a>
		</h2>

		<?php // self-hosted-build-only:start ?>
		<?php if ( $demo_in_use ) : ?>
			<div class="notice notice-warning inline" style="padding: 5px 15px;">
				<h3><?php esc_html_e( 'About the Demo Feed', 'rest-posts-embedder' ); ?></h3>
				<p><?php esc_html_e( 'This site shows a demo feed of posts fetched from prowoos.com, so you can see how embedded posts look. It is for demonstration only. Sources that use it are marked "Demo" below.', 'rest-posts-embedder' ); ?></p>
				<p><strong><?php esc_html_e( 'To show your own posts:', 'rest-posts-embedder' ); ?></strong></p>
				<ol>
					<li><?php esc_html_e( 'Click "Add New Source", or edit the demo source.', 'rest-posts-embedder' ); ?></li>
					<li><?php esc_html_e( 'Enter the REST API endpoint of the site whose posts you want to show (see the examples on this page) and save.', 'rest-posts-embedder' ); ?></li>
					<li>
					<?php
						printf(
							/* translators: %s: example shortcode. */
							esc_html__( 'Place the shortcode shown for that source on any page, for example %s.', 'rest-posts-embedder' ),
							'<code>[posts_embedder source="your-source-id"]</code>'
						);
					?>
						</li>
				</ol>
				<?php if ( $bare_shortcode_is_demo ) : ?>
					<p>
					<?php
						printf(
							/* translators: %s: the shortcode without attributes. */
							esc_html__( 'The shortcode without a source, %s, always shows the demo feed.', 'rest-posts-embedder' ),
							'<code>[posts_embedder]</code>'
						);
					?>
						</p>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<div class="notice notice-info inline" style="padding: 5px 15px;">
				<h3><?php esc_html_e( 'Try the Demo Feed', 'rest-posts-embedder' ); ?></h3>
				<p><?php esc_html_e( 'To see how embedded posts look before you add your own source, you can add a demo feed of English posts from ProWoos. This site then fetches those posts from prowoos.com whenever the demo feed is shown. You can delete the demo source at any time.', 'rest-posts-embedder' ); ?></p>
				<form method="post" action="">
					<?php wp_nonce_field( 'rest_posts_embedder_add_demo_feed', 'demo_feed_nonce' ); ?>
					<p><input type="submit" name="add_demo_feed" class="button button-secondary" value="<?php esc_attr_e( 'Add the demo feed', 'rest-posts-embedder' ); ?>"></p>
				</form>
			</div>
		<?php endif; ?>
		<?php // self-hosted-build-only:end ?>

		<div class="notice notice-info" style="padding: 15px;">
			<h3><?php esc_html_e( 'How to Get Your REST API Endpoint URL', 'rest-posts-embedder' ); ?></h3>
			<p><?php esc_html_e( 'To get posts from any WordPress site, use this format:', 'rest-posts-embedder' ); ?></p>
			<p><strong><?php esc_html_e( 'Basic endpoint:', 'rest-posts-embedder' ); ?></strong></p>
			<p><code>https://example.com/wp-json/wp/v2/posts?_embed</code></p>

			<p><strong><?php esc_html_e( 'Filter by categories:', 'rest-posts-embedder' ); ?></strong></p>
			<p><code>https://example.com/wp-json/wp/v2/posts?categories=111&_embed</code></p>
			<p class="description"><?php esc_html_e( 'Replace "111" with your category ID. To find category IDs, go to Posts → Categories in the WordPress admin.', 'rest-posts-embedder' ); ?></p>

			<p><strong><?php esc_html_e( 'Filter by tags:', 'rest-posts-embedder' ); ?></strong></p>
			<p><code>https://example.com/wp-json/wp/v2/posts?tags=222&_embed</code></p>
			<p class="description"><?php esc_html_e( 'Replace "222" with your tag ID. To find tag IDs, go to Posts → Tags in the WordPress admin.', 'rest-posts-embedder' ); ?></p>

			<p><strong><?php esc_html_e( 'Combine multiple filters:', 'rest-posts-embedder' ); ?></strong></p>
			<p><code>https://example.com/wp-json/wp/v2/posts?categories=111&tags=222&_embed</code></p>
			<p class="description"><?php esc_html_e( 'You can combine categories, tags, and other WordPress REST API parameters.', 'rest-posts-embedder' ); ?></p>

			<p><strong><?php esc_html_e( 'Note:', 'rest-posts-embedder' ); ?></strong>
			   <?php esc_html_e( 'The ?_embed parameter includes featured images and author information. Always include it for best results.', 'rest-posts-embedder' ); ?></p>
		</div>

		<p><?php esc_html_e( 'Configure multiple REST API feed sources. Use the source ID in your shortcode to display posts from different sources.', 'rest-posts-embedder' ); ?></p>
		<p><strong><?php esc_html_e( 'Example:', 'rest-posts-embedder' ); ?></strong> <code>[posts_embedder source="source-id"]</code></p>
		<p>
		<?php
			printf(
				/* translators: 1: shortcode for this site's posts, 2: list of attributes. */
				esc_html__( 'To show posts from this site, no source is needed: use %1$s. It accepts %2$s.', 'rest-posts-embedder' ),
				'<code>[posts_embedder source="this-site"]</code>',
				'<code>category</code>, <code>tag</code>, <code>orderby</code>, <code>order</code>, <code>offset</code>'
			);
		?>
			</p>

		<?php if ( empty( $sources ) ) : ?>
			<p><?php esc_html_e( 'No sources configured yet. Click "Add New Source" to create your first feed source.', 'rest-posts-embedder' ); ?></p>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Name', 'rest-posts-embedder' ); ?></th>
						<th><?php esc_html_e( 'Source ID', 'rest-posts-embedder' ); ?></th>
						<th><?php esc_html_e( 'Endpoint', 'rest-posts-embedder' ); ?></th>
						<th><?php esc_html_e( 'Post Count', 'rest-posts-embedder' ); ?></th>
						<th><?php esc_html_e( 'Excerpt', 'rest-posts-embedder' ); ?></th>
						<th><?php esc_html_e( 'Status', 'rest-posts-embedder' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'rest-posts-embedder' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $sources as $source ) : ?>
						<tr>
							<td>
								<strong><?php echo esc_html( $source['name'] ); ?></strong>
								<?php // self-hosted-build-only:start ?>
								<?php if ( \RestPostsEmbedder\Shortcodes\is_demo_endpoint( $source['endpoint'] ) ) : ?>
									<span style="display: inline-block; margin-left: 6px; padding: 0 6px; border-radius: 3px; background: #dba617; color: #1d2327; font-size: 11px; line-height: 18px; font-weight: 600;"><?php esc_html_e( 'Demo', 'rest-posts-embedder' ); ?></span>
								<?php endif; ?>
								<?php // self-hosted-build-only:end ?>
							</td>
							<td><code><?php echo esc_html( $source['id'] ); ?></code></td>
							<td><?php echo esc_html( strlen( $source['endpoint'] ) > 50 ? substr( $source['endpoint'], 0, 50 ) . '...' : $source['endpoint'] ); ?></td>
							<td><?php echo esc_html( $source['count'] ); ?></td>
							<td>
								<?php
								$src_excerpt = isset( $source['excerpt_length'] ) ? (int) $source['excerpt_length'] : (int) get_option( 'rest_posts_embedder_excerpt_length', REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH );
								echo $src_excerpt > 0
									/* translators: %d: excerpt length in characters. */
									? esc_html( sprintf( __( '%d chars', 'rest-posts-embedder' ), $src_excerpt ) )
									: esc_html__( 'Full', 'rest-posts-embedder' );
								?>
							</td>
							<td>
								<?php if ( $source['enabled'] ) : ?>
									<span style="color: green;">●</span> <?php esc_html_e( 'Enabled', 'rest-posts-embedder' ); ?>
								<?php else : ?>
									<span style="color: red;">●</span> <?php esc_html_e( 'Disabled', 'rest-posts-embedder' ); ?>
								<?php endif; ?>
							</td>
							<td>
								<a href="?page=rest-posts-embedder-settings&tab=sources&edit=<?php echo esc_attr( rawurlencode( $source['id'] ) ); ?>" class="button button-small">
									<?php esc_html_e( 'Edit', 'rest-posts-embedder' ); ?>
								</a>
								<form method="post" style="display: inline;">
									<?php wp_nonce_field( 'rest_posts_embedder_manage_source', 'source_nonce' ); ?>
									<input type="hidden" name="source_id" value="<?php echo esc_attr( $source['id'] ); ?>">
									<button type="submit" name="delete_source" class="button button-small button-link-delete"
											onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete this source?', 'rest-posts-embedder' ) ); ?>');">
										<?php esc_html_e( 'Delete', 'rest-posts-embedder' ); ?>
									</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Render the source add/edit form.
 *
 * @since 3.0.0
 * @param string $source_id The source ID to edit, or 'new' for a new source.
 * @return void
 */
function render_source_form( $source_id ) {
	$sources = \RestPostsEmbedder\get_sources();
	$is_new  = ( 'new' === $source_id );
	$source  = $is_new ? array(
		'id'             => '',
		'name'           => '',
		'endpoint'       => '',
		'count'          => REST_POSTS_EMBEDDER_DEFAULT_COUNT,
		'excerpt_length' => (int) get_option( 'rest_posts_embedder_excerpt_length', REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH ),
		'layout'         => '',
		'enabled'        => true,
	) : ( isset( $sources[ $source_id ] ) ? $sources[ $source_id ] : null );

	// Sources saved before per-feed excerpts existed have no excerpt_length;
	// fall back to the global default for the form.
	if ( is_array( $source ) && ! isset( $source['excerpt_length'] ) ) {
		$source['excerpt_length'] = (int) get_option( 'rest_posts_embedder_excerpt_length', REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH );
	}

	if ( ! $source && ! $is_new ) {
		echo '<p>' . esc_html__( 'Source not found.', 'rest-posts-embedder' ) . '</p>';
		return;
	}
	?>
	<div class="wrap">
		<h2>
			<a href="?page=rest-posts-embedder-settings&tab=sources">&larr; <?php esc_html_e( 'Back to Sources', 'rest-posts-embedder' ); ?></a>
		</h2>
		<h2><?php echo $is_new ? esc_html__( 'Add New Source', 'rest-posts-embedder' ) : esc_html__( 'Edit Source', 'rest-posts-embedder' ); ?></h2>

		<form method="post" action="?page=rest-posts-embedder-settings&tab=sources">
			<?php wp_nonce_field( 'rest_posts_embedder_manage_source', 'source_nonce' ); ?>
			<?php if ( ! $is_new ) : ?>
				<input type="hidden" name="source_id" value="<?php echo esc_attr( $source['id'] ); ?>">
			<?php endif; ?>

			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="source_name"><?php esc_html_e( 'Source Name', 'rest-posts-embedder' ); ?> <span style="color: red;">*</span></label>
					</th>
					<td>
						<input type="text" id="source_name" name="source_name" value="<?php echo esc_attr( $source['name'] ); ?>"
							   class="regular-text" required>
						<p class="description"><?php esc_html_e( 'A friendly name for this feed source.', 'rest-posts-embedder' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="source_endpoint"><?php esc_html_e( 'REST API Endpoint', 'rest-posts-embedder' ); ?> <span style="color: red;">*</span></label>
					</th>
					<td>
						<input type="url" id="source_endpoint" name="source_endpoint" value="<?php echo esc_attr( $source['endpoint'] ); ?>"
							   class="large-text" required>
						<p class="description"><?php esc_html_e( 'Full REST API endpoint URL (e.g., https://example.com/wp-json/wp/v2/posts?_embed)', 'rest-posts-embedder' ); ?></p>
						<?php // self-hosted-build-only:start ?>
						<?php if ( ! $is_new && \RestPostsEmbedder\Shortcodes\is_demo_endpoint( $source['endpoint'] ) ) : ?>
							<p class="description"><strong><?php esc_html_e( 'This is the ProWoos demo feed. Replace it with the endpoint of the site whose posts you want to show.', 'rest-posts-embedder' ); ?></strong></p>
						<?php endif; ?>
						<?php // self-hosted-build-only:end ?>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="source_count"><?php esc_html_e( 'Number of Posts', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<input type="number" id="source_count" name="source_count" value="<?php echo esc_attr( $source['count'] ); ?>"
							   min="<?php echo esc_attr( REST_POSTS_EMBEDDER_MIN_COUNT ); ?>"
							   max="<?php echo esc_attr( REST_POSTS_EMBEDDER_MAX_COUNT ); ?>"
							   class="small-text">
						<p class="description">
							<?php
							printf(
								/* translators: 1: smallest number of posts, 2: largest number of posts. */
								esc_html__( 'Number of posts to load per batch (%1$d-%2$d). Each "Load More" click loads another batch.', 'rest-posts-embedder' ),
								(int) REST_POSTS_EMBEDDER_MIN_COUNT,
								(int) REST_POSTS_EMBEDDER_MAX_COUNT
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="source_excerpt_length"><?php esc_html_e( 'Excerpt Length', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<input type="number" id="source_excerpt_length" name="source_excerpt_length" value="<?php echo esc_attr( $source['excerpt_length'] ); ?>"
							   min="0"
							   max="<?php echo (int) REST_POSTS_EMBEDDER_MAX_EXCERPT_LENGTH; ?>"
							   step="10"
							   class="small-text">
						<?php esc_html_e( 'characters', 'rest-posts-embedder' ); ?>
						<p class="description">
							<?php
							printf(
								/* translators: 1: largest excerpt length, 2: default excerpt length. */
								esc_html__( 'Maximum excerpt length for this feed, in characters (0-%1$d). Use 0 to show the full excerpt from the source. Default: %2$d.', 'rest-posts-embedder' ),
								(int) REST_POSTS_EMBEDDER_MAX_EXCERPT_LENGTH,
								(int) REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="source_layout"><?php esc_html_e( 'Layout', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<?php $source_layout = isset( $source['layout'] ) ? \RestPostsEmbedder\Shortcodes\sanitize_layout( $source['layout'] ) : ''; ?>
						<select id="source_layout" name="source_layout">
							<option value="" <?php selected( $source_layout, '' ); ?>><?php esc_html_e( 'Site default (Styling tab)', 'rest-posts-embedder' ); ?></option>
							<?php foreach ( \RestPostsEmbedder\Shortcodes\get_layouts() as $layout_id => $layout ) : ?>
								<option value="<?php echo esc_attr( $layout_id ); ?>" <?php selected( $source_layout, $layout_id ); ?>><?php echo esc_html( $layout['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'How the posts of this feed are displayed. A layout attribute in the shortcode overrides it.', 'rest-posts-embedder' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="source_enabled"><?php esc_html_e( 'Status', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="source_enabled" name="source_enabled" value="1"
								   <?php checked( $source['enabled'], true ); ?>>
							<?php esc_html_e( 'Enable this source', 'rest-posts-embedder' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Disabled sources cannot be used in shortcodes.', 'rest-posts-embedder' ); ?></p>
					</td>
				</tr>
			</table>

			<?php if ( ! $is_new ) : ?>
				<p><strong><?php esc_html_e( 'Shortcode:', 'rest-posts-embedder' ); ?></strong>
				   <code>[posts_embedder source="<?php echo esc_attr( $source['id'] ); ?>"]</code></p>
			<?php endif; ?>

			<p class="submit">
				<button type="submit" name="save_source" class="button button-primary">
					<?php echo $is_new ? esc_html__( 'Add Source', 'rest-posts-embedder' ) : esc_html__( 'Update Source', 'rest-posts-embedder' ); ?>
				</button>
				<a href="?page=rest-posts-embedder-settings&tab=sources" class="button">
					<?php esc_html_e( 'Cancel', 'rest-posts-embedder' ); ?>
				</a>
			</p>
		</form>
	</div>
	<?php
}

/**
 * Render the styling settings.
 *
 * @since 3.0.1
 * @return void
 */
function render_styling_settings() {
	?>
	<div class="wrap">
		<h2><?php esc_html_e( 'Styling Settings', 'rest-posts-embedder' ); ?></h2>
		<p><?php esc_html_e( 'Configure the display and appearance of embedded posts.', 'rest-posts-embedder' ); ?></p>

		<form method="post" action="options.php">
			<?php
			settings_fields( 'rest_posts_embedder_styling_group' );
			do_settings_sections( 'rest_posts_embedder_styling_group' );
			?>
			<table class="form-table">
				<tr valign="top">
					<th scope="row">
						<label for="rest_posts_embedder_layout"><?php esc_html_e( 'Layout', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<?php $default_layout = \RestPostsEmbedder\Shortcodes\get_default_layout(); ?>
						<select id="rest_posts_embedder_layout" name="rest_posts_embedder_layout">
							<?php foreach ( \RestPostsEmbedder\Shortcodes\get_layouts() as $layout_id => $layout ) : ?>
								<option value="<?php echo esc_attr( $layout_id ); ?>" <?php selected( $default_layout, $layout_id ); ?>><?php echo esc_html( $layout['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php
							printf(
								/* translators: %s: example shortcode attribute. */
								esc_html__( 'How embedded posts are displayed. Each feed source can choose its own, and a shortcode can override both with %s.', 'rest-posts-embedder' ),
								'<code>layout="classic"</code>'
							);
							?>
						</p>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="rest_posts_embedder_count"><?php esc_html_e( 'Number of Posts', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<input type="number"
							   id="rest_posts_embedder_count"
							   name="rest_posts_embedder_count"
							   value="<?php echo esc_attr( get_option( 'rest_posts_embedder_count', REST_POSTS_EMBEDDER_DEFAULT_COUNT ) ); ?>"
							   min="<?php echo esc_attr( REST_POSTS_EMBEDDER_MIN_COUNT ); ?>"
							   max="<?php echo esc_attr( REST_POSTS_EMBEDDER_MAX_COUNT ); ?>"
							   class="small-text"
						/>
						<p class="description">
							<?php
							printf(
								/* translators: 1: smallest number of posts, 2: largest number of posts. */
								esc_html__( 'Default number of posts to display (%1$d-%2$d). Can be overridden in shortcode.', 'rest-posts-embedder' ),
								(int) REST_POSTS_EMBEDDER_MIN_COUNT,
								(int) REST_POSTS_EMBEDDER_MAX_COUNT
							);
							?>
						</p>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="rest_posts_embedder_excerpt_length"><?php esc_html_e( 'Default Excerpt Length', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<input type="number"
							   id="rest_posts_embedder_excerpt_length"
							   name="rest_posts_embedder_excerpt_length"
							   value="<?php echo esc_attr( get_option( 'rest_posts_embedder_excerpt_length', REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH ) ); ?>"
							   min="0"
							   max="<?php echo (int) REST_POSTS_EMBEDDER_MAX_EXCERPT_LENGTH; ?>"
							   step="10"
							   class="small-text"
						/> <?php esc_html_e( 'characters', 'rest-posts-embedder' ); ?>
						<p class="description">
							<?php
							printf(
								/* translators: 1: largest excerpt length, 2: default excerpt length. */
								esc_html__( 'Default maximum excerpt length, in characters (0-%1$d). Use 0 to show the full excerpt from the source. Default: %2$d. Each feed source can override this.', 'rest-posts-embedder' ),
								(int) REST_POSTS_EMBEDDER_MAX_EXCERPT_LENGTH,
								(int) REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH
							);
							?>
						</p>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="rest_posts_embedder_columns_desktop"><?php esc_html_e( 'Number of Columns (Desktop)', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<input type="number"
							   id="rest_posts_embedder_columns_desktop"
							   name="rest_posts_embedder_columns_desktop"
							   value="<?php echo esc_attr( get_option( 'rest_posts_embedder_columns_desktop', 2 ) ); ?>"
							   min="1"
							   max="5"
							   class="small-text"
						/>
						<p class="description">
							<?php esc_html_e( 'Number of columns to display on desktop (1-5). Default: 2', 'rest-posts-embedder' ); ?>
						</p>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="rest_posts_embedder_columns_mobile"><?php esc_html_e( 'Number of Columns (Mobile)', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<input type="number"
							   id="rest_posts_embedder_columns_mobile"
							   name="rest_posts_embedder_columns_mobile"
							   value="<?php echo esc_attr( get_option( 'rest_posts_embedder_columns_mobile', 1 ) ); ?>"
							   min="1"
							   max="3"
							   class="small-text"
						/>
						<p class="description">
							<?php esc_html_e( 'Number of columns to display on mobile devices (1-3). Default: 1', 'rest-posts-embedder' ); ?>
						</p>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label><?php esc_html_e( 'Show Featured Images', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="rest_posts_embedder_show_images_desktop" name="rest_posts_embedder_show_images_desktop" value="1"
								   <?php checked( get_option( 'rest_posts_embedder_show_images_desktop', 1 ), 1 ); ?>>
							<?php esc_html_e( 'Show on Desktop', 'rest-posts-embedder' ); ?>
						</label>
						<br>
						<label>
							<input type="checkbox" id="rest_posts_embedder_show_images_mobile" name="rest_posts_embedder_show_images_mobile" value="1"
								   <?php checked( get_option( 'rest_posts_embedder_show_images_mobile', 1 ), 1 ); ?>>
							<?php esc_html_e( 'Show on Mobile', 'rest-posts-embedder' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Control whether featured images are displayed on different devices.', 'rest-posts-embedder' ); ?>
						</p>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">
						<label for="rest_posts_embedder_custom_css"><?php esc_html_e( 'Custom CSS', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<textarea id="rest_posts_embedder_custom_css"
								  name="rest_posts_embedder_custom_css"
								  rows="10"
								  class="large-text code"<?php disabled( ! current_user_can( 'edit_css' ) ); ?>><?php echo esc_textarea( get_option( 'rest_posts_embedder_custom_css', '' ) ); ?></textarea>
						<?php if ( ! current_user_can( 'edit_css' ) ) : ?>
							<p class="description"><strong><?php esc_html_e( 'Your account is not allowed to edit CSS on this site, so this field cannot be changed. The other settings can.', 'rest-posts-embedder' ); ?></strong></p>
						<?php endif; ?>
						<p class="description">
							<?php esc_html_e( 'Add your custom CSS here. It will be applied to all embedded posts. Do not include <style> tags.', 'rest-posts-embedder' ); ?>
						</p>
						<p class="description">
							<strong><?php esc_html_e( 'Example:', 'rest-posts-embedder' ); ?></strong><br>
							<code>.embed-posts { border: 2px solid #000; }<br>
							.embed-posts h3 { color: #ff0000; }</code>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button( esc_html__( 'Save Styling Settings', 'rest-posts-embedder' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Render the cache management tab.
 *
 * @since 3.0.0
 * @return void
 */
function render_cache_management() {
	?>
	<div class="wrap">
		<h2><?php esc_html_e( 'Cache Management', 'rest-posts-embedder' ); ?></h2>

		<h3><?php esc_html_e( 'Clear Cache', 'rest-posts-embedder' ); ?></h3>
		<p><?php esc_html_e( 'Clear all cached REST API responses. This will force the plugin to fetch fresh data from the API on the next request.', 'rest-posts-embedder' ); ?></p>
		<form method="post" action="?page=rest-posts-embedder-settings&tab=cache">
			<?php wp_nonce_field( 'rest_posts_embedder_clear_cache', 'clear_cache_nonce' ); ?>
			<p class="submit">
				<input type="submit" name="clear_cache" class="button button-secondary" value="<?php esc_attr_e( 'Clear All Cache Now', 'rest-posts-embedder' ); ?>">
			</p>
		</form>

		<hr>

		<h3><?php esc_html_e( 'Cache Expiration Settings', 'rest-posts-embedder' ); ?></h3>
		<p><?php esc_html_e( 'Configure how long cached data should be stored before automatically refreshing.', 'rest-posts-embedder' ); ?></p>
		<form method="post" action="options.php">
			<?php
			settings_fields( 'rest_posts_embedder_cache_group' );
			do_settings_sections( 'rest_posts_embedder_cache_group' );
			?>
			<table class="form-table">
				<tr valign="top">
					<th scope="row">
						<label for="rest_posts_embedder_cache_expiration"><?php esc_html_e( 'Cache Expiration', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<?php $cache_expiration = get_option( 'rest_posts_embedder_cache_expiration', 'hour' ); ?>
						<select id="rest_posts_embedder_cache_expiration" name="rest_posts_embedder_cache_expiration" class="regular-text">
							<option value="hour" <?php selected( $cache_expiration, 'hour' ); ?>><?php esc_html_e( '1 Hour', 'rest-posts-embedder' ); ?></option>
							<option value="3hours" <?php selected( $cache_expiration, '3hours' ); ?>><?php esc_html_e( '3 Hours', 'rest-posts-embedder' ); ?></option>
							<option value="6hours" <?php selected( $cache_expiration, '6hours' ); ?>><?php esc_html_e( '6 Hours', 'rest-posts-embedder' ); ?></option>
							<option value="12hours" <?php selected( $cache_expiration, '12hours' ); ?>><?php esc_html_e( '12 Hours', 'rest-posts-embedder' ); ?></option>
							<option value="day" <?php selected( $cache_expiration, 'day' ); ?>><?php esc_html_e( '24 Hours (1 Day)', 'rest-posts-embedder' ); ?></option>
							<option value="custom" <?php selected( $cache_expiration, 'custom' ); ?>><?php esc_html_e( 'Custom', 'rest-posts-embedder' ); ?></option>
						</select>
						<p class="description">
							<?php esc_html_e( 'How often the cache should expire and fetch fresh data from the REST API.', 'rest-posts-embedder' ); ?>
						</p>
					</td>
				</tr>
				<tr valign="top" id="custom_cache_hours_row" style="display: <?php echo ( 'custom' === $cache_expiration ) ? 'table-row' : 'none'; ?>;">
					<th scope="row">
						<label for="rest_posts_embedder_cache_custom_hours"><?php esc_html_e( 'Custom Hours', 'rest-posts-embedder' ); ?></label>
					</th>
					<td>
						<input type="number"
							   id="rest_posts_embedder_cache_custom_hours"
							   name="rest_posts_embedder_cache_custom_hours"
							   value="<?php echo esc_attr( sanitize_cache_custom_hours( get_option( 'rest_posts_embedder_cache_custom_hours', 1 ) ) ); ?>"
							   min="1"
							   max="168"
							   class="small-text"
						/> <?php esc_html_e( 'hours', 'rest-posts-embedder' ); ?>
						<p class="description">
							<?php esc_html_e( 'Enter a custom number of hours (1-168). Max: 1 week.', 'rest-posts-embedder' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<?php submit_button( esc_html__( 'Save Cache Settings', 'rest-posts-embedder' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Register plugin settings and their sanitization callbacks.
 *
 * @since 1.0.0
 * @return void
 */
function settings_init() {
	register_setting(
		'rest_posts_embedder_settings_group',
		'rest_posts_embedder_endpoint',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'RestPostsEmbedder\\Admin\\sanitize_endpoint_url',
			'default'           => '',
		)
	);

	register_setting(
		'rest_posts_embedder_settings_group',
		'rest_posts_embedder_count',
		array(
			'type'              => 'number',
			'sanitize_callback' => 'RestPostsEmbedder\\Admin\\sanitize_posts_count',
			'default'           => REST_POSTS_EMBEDDER_DEFAULT_COUNT,
		)
	);
}
add_action( 'admin_init', 'RestPostsEmbedder\\Admin\\settings_init' );

/**
 * Register styling settings.
 *
 * @since 3.0.1
 * @return void
 */
function styling_init() {
	register_setting(
		'rest_posts_embedder_styling_group',
		'rest_posts_embedder_count',
		array(
			'type'              => 'number',
			'sanitize_callback' => 'RestPostsEmbedder\\Admin\\sanitize_posts_count',
			'default'           => REST_POSTS_EMBEDDER_DEFAULT_COUNT,
		)
	);

	register_setting(
		'rest_posts_embedder_styling_group',
		'rest_posts_embedder_layout',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'RestPostsEmbedder\\Admin\\sanitize_layout_setting',
			'default'           => \RestPostsEmbedder\Shortcodes\DEFAULT_LAYOUT,
		)
	);

	register_setting(
		'rest_posts_embedder_styling_group',
		'rest_posts_embedder_excerpt_length',
		array(
			'type'              => 'number',
			'sanitize_callback' => 'RestPostsEmbedder\\Shortcodes\\sanitize_excerpt_length',
			'default'           => REST_POSTS_EMBEDDER_DEFAULT_EXCERPT_LENGTH,
		)
	);

	register_setting(
		'rest_posts_embedder_styling_group',
		'rest_posts_embedder_columns_desktop',
		array(
			'type'              => 'number',
			'sanitize_callback' => 'RestPostsEmbedder\\Admin\\sanitize_columns_desktop',
			'default'           => 2,
		)
	);

	register_setting(
		'rest_posts_embedder_styling_group',
		'rest_posts_embedder_columns_mobile',
		array(
			'type'              => 'number',
			'sanitize_callback' => 'RestPostsEmbedder\\Admin\\sanitize_columns_mobile',
			'default'           => 1,
		)
	);

	register_setting(
		'rest_posts_embedder_styling_group',
		'rest_posts_embedder_show_images_desktop',
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'absint',
			'default'           => 1,
		)
	);

	register_setting(
		'rest_posts_embedder_styling_group',
		'rest_posts_embedder_show_images_mobile',
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'absint',
			'default'           => 1,
		)
	);

	register_setting(
		'rest_posts_embedder_styling_group',
		'rest_posts_embedder_custom_css',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'RestPostsEmbedder\\Admin\\sanitize_custom_css',
			'default'           => '',
		)
	);
}
add_action( 'admin_init', 'RestPostsEmbedder\\Admin\\styling_init' );

/**
 * Register cache settings.
 *
 * @since 3.0.1
 * @return void
 */
function cache_init() {
	register_setting(
		'rest_posts_embedder_cache_group',
		'rest_posts_embedder_cache_expiration',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => 'hour',
		)
	);

	register_setting(
		'rest_posts_embedder_cache_group',
		'rest_posts_embedder_cache_custom_hours',
		array(
			'type'              => 'number',
			'sanitize_callback' => 'RestPostsEmbedder\\Admin\\sanitize_cache_custom_hours',
			'default'           => 1,
		)
	);
}
add_action( 'admin_init', 'RestPostsEmbedder\\Admin\\cache_init' );

/**
 * Sanitize the site's layout setting: a registered layout, or Classic.
 *
 * @since 3.10.0
 * @param mixed $value Submitted value.
 * @return string Layout ID.
 */
function sanitize_layout_setting( $value ) {
	$layout = \RestPostsEmbedder\Shortcodes\sanitize_layout( $value );
	return '' !== $layout ? $layout : \RestPostsEmbedder\Shortcodes\DEFAULT_LAYOUT;
}

/**
 * Keep the custom cache duration within the documented 1-168 hours.
 *
 * A blank or zero value must never reach set_transient(): WordPress treats an
 * expiration of 0 as "never expires", so the feed would stop refreshing.
 *
 * @since 3.9.0
 * @param mixed $value Raw hours (form field or stored option).
 * @return int Hours, between 1 and 168.
 */
function sanitize_cache_custom_hours( $value ) {
	return max( 1, min( 168, absint( $value ) ) );
}

/**
 * Sanitize and validate the REST API endpoint URL.
 *
 * @since 2.8.1
 * @param string $value The endpoint URL to sanitize.
 * @return string The sanitized URL or default value if invalid.
 */
function sanitize_endpoint_url( $value ) {
	$url = esc_url_raw( $value );

	if ( empty( $url ) ) {
		add_settings_error(
			'rest_posts_embedder_endpoint',
			'invalid_url',
			__( 'Error: Please enter a valid URL for the REST API endpoint.', 'rest-posts-embedder' ),
			'error'
		);
		return get_option( 'rest_posts_embedder_endpoint', '' );
	}

	// Check if URL contains wp-json (WordPress REST API indicator)
	if ( strpos( $url, 'wp-json' ) === false ) {
		add_settings_error(
			'rest_posts_embedder_endpoint',
			'not_rest_api',
			__( 'Warning: The URL does not appear to be a WordPress REST API endpoint. Make sure it contains "wp-json" and returns valid JSON data.', 'rest-posts-embedder' ),
			'warning'
		);
	}

	return $url;
}

/**
 * Sanitize and validate the post count setting.
 *
 * @since 2.8.0
 * @param int $value The post count to validate.
 * @return int The validated post count or default value if invalid.
 */
function sanitize_posts_count( $value ) {
	$count = absint( $value );
	if ( $count < REST_POSTS_EMBEDDER_MIN_COUNT || $count > REST_POSTS_EMBEDDER_MAX_COUNT ) {
		add_settings_error(
			'rest_posts_embedder_count',
			'invalid_count',
			sprintf(
				/* translators: 1: smallest number of posts, 2: largest number of posts. */
				__( 'Error: Number of posts must be between %1$d and %2$d. Value has been reset to default.', 'rest-posts-embedder' ),
				REST_POSTS_EMBEDDER_MIN_COUNT,
				REST_POSTS_EMBEDDER_MAX_COUNT
			),
			'error'
		);
		return get_option( 'rest_posts_embedder_count', REST_POSTS_EMBEDDER_DEFAULT_COUNT );
	}
	return $count;
}

/**
 * Sanitize and validate the desktop columns setting.
 *
 * @since 3.0.1
 * @param int $value The column count to validate.
 * @return int The validated column count or default value if invalid.
 */
function sanitize_columns_desktop( $value ) {
	$columns = absint( $value );
	if ( $columns < 1 || $columns > 5 ) {
		return 2; // Default
	}
	return $columns;
}

/**
 * Sanitize and validate the mobile columns setting.
 *
 * @since 3.0.1
 * @param int $value The column count to validate.
 * @return int The validated column count or default value if invalid.
 */
function sanitize_columns_mobile( $value ) {
	$columns = absint( $value );
	if ( $columns < 1 || $columns > 3 ) {
		return 1; // Default
	}
	return $columns;
}

/**
 * Get the current cache generation.
 *
 * Included in every feed cache key. Clearing the cache starts a new
 * generation instead of deleting entries by name, which a persistent object
 * cache does not allow.
 *
 * @since 3.8.0
 * @return string Cache generation identifier ('0' until the cache is first cleared).
 */
function get_cache_generation() {
	return (string) get_option( 'rest_posts_embedder_cache_generation', '0' );
}

/**
 * Get cache expiration time in seconds based on settings.
 *
 * @since 3.0.1
 * @return int Cache expiration time in seconds.
 */
function get_cache_expiration() {
	$expiration_setting = get_option( 'rest_posts_embedder_cache_expiration', 'hour' );

	switch ( $expiration_setting ) {
		case '3hours':
			return 3 * HOUR_IN_SECONDS;
		case '6hours':
			return 6 * HOUR_IN_SECONDS;
		case '12hours':
			return 12 * HOUR_IN_SECONDS;
		case 'day':
			return DAY_IN_SECONDS;
		case 'custom':
			// Clamp on read as well: values saved by earlier versions can be 0.
			$custom_hours = sanitize_cache_custom_hours( get_option( 'rest_posts_embedder_cache_custom_hours', 1 ) );
			return $custom_hours * HOUR_IN_SECONDS;
		default: // 'hour'
			return HOUR_IN_SECONDS;
	}
}
