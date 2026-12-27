<?php
/**
 * Grid card layout: image on top, then date, title, excerpt and a link.
 *
 * The look of the ProWoos Posts Grid plugin: 16:10 image, hover lift, date
 * above the title. Styles are in assets/css/custom.css under
 * .embed-posts-card.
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
?>
<article class="embed-posts-card">
<?php if ( '' !== $card['image_src'] ) : ?>
    <a href="<?php echo esc_url( $card['link'] ); ?>"<?php if ( $rest_posts_embedder_new_tab ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?> class="embed-posts-card-image" aria-hidden="true" tabindex="-1"><img src="<?php echo esc_url( $card['image_src'] ); ?>"<?php if ( '' !== $card['image_srcset'] ) : ?> srcset="<?php echo esc_attr( $card['image_srcset'] ); ?>" sizes="<?php echo esc_attr( $card['image_sizes'] ); ?>"<?php endif; ?> alt="" loading="lazy" /></a>
<?php endif; ?>
    <div class="embed-posts-card-body">
<?php if ( '' !== $card['date'] ) : ?>
        <time class="embed-posts-card-date" datetime="<?php echo esc_attr( $card['date_iso'] ); ?>"><?php echo esc_html( $card['date'] ); ?></time>
<?php endif; ?>
        <h3 class="embed-posts-card-title"><a href="<?php echo esc_url( $card['link'] ); ?>"<?php if ( $rest_posts_embedder_new_tab ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php echo esc_html( $card['title'] ); ?></a></h3>
<?php if ( '' !== $card['excerpt'] ) : ?>
        <div class="embed-posts-card-excerpt"><?php echo wp_kses_post( $card['excerpt'] ); ?></div>
<?php endif; ?>
        <a href="<?php echo esc_url( $card['link'] ); ?>"<?php if ( $rest_posts_embedder_new_tab ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?> class="embed-posts-card-readmore"><?php esc_html_e( 'Read More', 'prowoos-rest-posts-embedder' ); ?> <span aria-hidden="true">&rarr;</span></a>
    </div>
</article>
