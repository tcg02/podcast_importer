<?php
/**
 * Single show archive: the show's header plus its latest episodes.
 *
 * Registered via the `taxonomy_template` filter for the Shows taxonomy.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$the_term = get_queried_object();

if ( ! $the_term instanceof WP_Term ) {
    get_footer();
    return;
}

$featured_image = apply_filters( 'podcast_importer_show_image_url', $the_term->term_id, 'large' );
?>

<section class="podcast-show">
    <header class="podcast-show__header">
        <?php if ( $featured_image ) : ?>
            <img class="podcast-show__cover" src="<?php echo esc_url( $featured_image ); ?>"
                 alt="<?php echo esc_attr( $the_term->name ); ?>" />
        <?php endif; ?>
        <h1 class="podcast-show__title"><?php echo esc_html( $the_term->name ); ?></h1>
        <?php if ( $the_term->description ) : ?>
            <div class="podcast-show__desc"><?php echo wp_kses_post( wpautop( $the_term->description ) ); ?></div>
        <?php endif; ?>
    </header>

    <?php if ( have_posts() ) : ?>
        <h2 class="podcast-show__latest"><?php esc_html_e( 'Latest Episodes', 'podcast-importer' ); ?></h2>
        <ul class="podcast-show__episodes">
            <?php
            while ( have_posts() ) :
                the_post();
                $episode_id = get_the_ID();
                $cover      = apply_filters( 'podcast_importer_episode_image_url', $episode_id, 'thumbnail' );
                ?>
                <li <?php post_class( 'podcast-show__episode' ); ?>>
                    <?php if ( $cover ) : ?>
                        <a class="podcast-show__episode-cover" href="<?php the_permalink(); ?>">
                            <img src="<?php echo esc_url( $cover ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" />
                        </a>
                    <?php endif; ?>
                    <div class="podcast-show__episode-body">
                        <a class="podcast-show__episode-title" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        <div class="podcast-show__episode-excerpt"><?php the_excerpt(); ?></div>
                        <span class="podcast-show__episode-date">
                            <?php echo esc_html( apply_filters( 'podcast_importer_episode_created_time', $episode_id ) ); ?>
                        </span>
                    </div>
                </li>
                <?php
            endwhile;
            ?>
        </ul>

        <nav class="podcast-show__pagination"><?php echo paginate_links(); ?></nav>
    <?php endif; ?>
</section>

<?php
get_footer();
