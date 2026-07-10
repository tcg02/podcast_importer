<?php
/**
 * "All Shows" landing page: a grid of every show.
 *
 * Assigned to the auto-created "shows" page via the `template_include` filter.
 * The list source (all terms, or a manually curated set) is chosen in the
 * plugin settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$feed_type = get_field( 'shows_feed_type', 'option' );

if ( $feed_type === 'Manual' ) {
    $manual = get_field( 'manual_entry', 'option' );
    $terms  = array();
    if ( $manual ) {
        foreach ( $manual as $row ) {
            if ( ! empty( $row['show'] ) ) {
                $terms[] = $row['show'];
            }
        }
    }
} else {
    $terms = get_terms( array(
        'taxonomy'   => PODCAST_IMPORTER_SHOW_SLUG,
        'hide_empty' => false,
    ) );
}
?>

<section class="podcast-shows-grid">
    <h1 class="podcast-shows-grid__title"><?php esc_html_e( 'Shows', 'podcast-importer' ); ?></h1>

    <div class="podcast-shows-grid__items">
        <?php
        if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) :
            foreach ( $terms as $term ) :
                if ( ! $term instanceof WP_Term ) {
                    continue;
                }
                $cover = apply_filters( 'podcast_importer_show_image_url', $term->term_id, 'large' );
                $link  = get_term_link( $term );
                if ( is_wp_error( $link ) ) {
                    continue;
                }
                ?>
                <article class="podcast-shows-grid__item">
                    <?php if ( $cover ) : ?>
                        <a class="podcast-shows-grid__cover" href="<?php echo esc_url( $link ); ?>">
                            <img src="<?php echo esc_url( $cover ); ?>" alt="<?php echo esc_attr( $term->name ); ?>" loading="lazy" />
                        </a>
                    <?php endif; ?>
                    <h2 class="podcast-shows-grid__name">
                        <a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $term->name ); ?></a>
                    </h2>
                    <div class="podcast-shows-grid__desc"><?php echo esc_html( $term->description ); ?></div>
                </article>
                <?php
            endforeach;
        endif;
        ?>
    </div>
</section>

<?php
get_footer();
