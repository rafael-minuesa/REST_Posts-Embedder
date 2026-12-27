<?php
/**
 * Classic card layout: title, byline, image, excerpt and a "Read more..." link.
 *
 * The markup is the one every release before 3.10.0 printed, kept exactly so
 * existing custom CSS and rest_posts_embedder_post_html filters still match.
 *
 * @package prowoos-rest-posts-embedder
 * @since 3.10.0
 *
 * @var array $card Card data, see RestPostsEmbedder\Shortcodes\prepare_card().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The card fields arrive escaped from prepare_card(). They are escaped again
// here, where they are printed, so the template is safe on its own.
$rest_posts_embedder_new_tab = '' !== $card['link_target'];

echo '<article class="embed-posts">
                    <a href="' . esc_url( $card['link'] ) . '"';
if ( $rest_posts_embedder_new_tab ) {
	echo ' target="_blank" rel="noopener noreferrer"';
}
echo '>
                        <h3>' . esc_html( $card['title'] ) . '</h3>
                    </a>
                    <small>' . wp_kses_post( $card['byline'] ) . '</small>
                    <div class="embed-post-content">
                        ';
if ( '' !== $card['image_src'] ) {
	echo '<a href="' . esc_url( $card['link'] ) . '"';
	if ( $rest_posts_embedder_new_tab ) {
		echo ' target="_blank" rel="noopener noreferrer"';
	}
	echo '><img src="' . esc_url( $card['image_src'] ) . '"';
	if ( '' !== $card['image_srcset'] ) {
		echo ' srcset="' . esc_attr( $card['image_srcset'] ) . '" sizes="' . esc_attr( $card['image_sizes'] ) . '"';
	}
	echo ' alt="' . esc_attr( $card['image_alt'] ) . '" loading="lazy" /></a>';
}
echo '
                        ' . wp_kses_post( $card['excerpt'] ) . '
                        <a href="' . esc_url( $card['link'] ) . '"';
if ( $rest_posts_embedder_new_tab ) {
	echo ' target="_blank" rel="noopener noreferrer"';
}
echo ' class="read-more">
                            <b>' . esc_html( $card['read_more'] ) . '</b>
                        </a>
                    </div>
                </article>';
