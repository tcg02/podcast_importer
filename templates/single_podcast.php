<?php
/**
 * Single episode template.
 *
 * Theme-agnostic: uses core template tags plus the plugin's audio-player
 * filter. A theme can override this by placing single-podcast.php in its
 * own directory.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

while ( have_posts() ) :
    the_post();
    $episode_id = get_the_ID();
    $shows      = get_the_terms( $episode_id, PODCAST_IMPORTER_SHOW_SLUG );
    ?>
    <article <?php post_class( 'podcast-episode' ); ?>>
        <header class="podcast-episode__header">
            <?php if ( ! empty( $shows ) && ! is_wp_error( $shows ) ) : ?>
                <p class="podcast-episode__show">
                    <a href="<?php echo esc_url( get_term_link( $shows[0] ) ); ?>">
                        <?php echo esc_html( $shows[0]->name ); ?>
                    </a>
                </p>
            <?php endif; ?>

            <h1 class="podcast-episode__title"><?php the_title(); ?></h1>
            <p class="podcast-episode__date"><?php echo esc_html( get_the_date() ); ?></p>
        </header>

        <?php
        // Render the audio player unless the content already embeds it via shortcode.
        if ( ! has_shortcode( get_the_content(), 'podcast_episode' ) ) {
            echo apply_filters( 'podcast_importer_get_episode_audio_player', $episode_id, false );
        }
        ?>

        <div class="podcast-episode__content">
            <?php the_content(); ?>
        </div>
    </article>
    <?php
endwhile;

get_footer();
