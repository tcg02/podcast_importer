<?php
/**
 * Episode audio player.
 *
 * Renders a self-contained HTML5 <audio> player for an episode, with cover
 * art and an optional "next episodes" playlist drawn from the same show.
 * The markup is intentionally dependency-free so it works in any theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Podcast_Importer_Player {

    private $plugin = null;

    public function __construct( $plugin = null ) {
        $this->plugin = $plugin;

        add_filter( 'podcast_importer_episode_image_url', array( $this, 'get_episode_image_url' ), 10, 2 );
        add_filter( 'podcast_importer_get_episode_audio_player', array( $this, 'get_episode_audio_player' ), 10, 2 );
    }

    /**
     * Filter callback: return the player markup for an episode.
     *
     * @param int  $id       Episode post ID.
     * @param bool $playlist Whether to render the show playlist beneath the player.
     * @return string
     */
    public function get_episode_audio_player( $id, $playlist = false ) {
        if ( empty( get_post( $id ) ) ) {
            return '';
        }

        return $this->render_player( $id, (bool) $playlist );
    }

    private function render_player( $id, $playlist = false ) {
        $track_url = $this->get_episode_track_url( $id );
        if ( empty( $track_url ) ) {
            return '';
        }

        $cover_url = $this->get_episode_image_url( $id, 'thumbnail' );

        ob_start();
        ?>
        <div class="podcast-player" data-episode="<?php echo esc_attr( $id ); ?>">
            <div class="podcast-player__main">
                <?php if ( $cover_url ) : ?>
                    <img class="podcast-player__cover" src="<?php echo esc_url( $cover_url ); ?>"
                         alt="<?php echo esc_attr( get_the_title( $id ) ); ?>" width="120" height="120" loading="lazy" />
                <?php endif; ?>
                <div class="podcast-player__body">
                    <p class="podcast-player__title"><?php echo esc_html( get_the_title( $id ) ); ?></p>
                    <audio class="podcast-player__audio" controls preload="none"
                           src="<?php echo esc_url( $track_url ); ?>"></audio>
                </div>
            </div>
            <?php
            if ( $playlist ) {
                echo $this->render_playlist( $id ); // Escaped per-item inside.
            }
            ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_playlist( $id ) {
        $episodes = $this->get_show_playlist( $id );
        if ( empty( $episodes ) ) {
            return '';
        }

        $out  = '<ol class="podcast-player__playlist">';
        foreach ( $episodes as $episode ) {
            $out .= sprintf(
                '<li class="podcast-player__playlist-item"><a href="%s">%s</a></li>',
                esc_url( $episode->link ),
                esc_html( $episode->title )
            );
        }
        $out .= '</ol>';

        return $out;
    }

    /**
     * Up to three sibling episodes from the same show, newest first.
     *
     * @param int $id Episode post ID.
     * @return object[]
     */
    public function get_show_playlist( $id ) {
        $show = wp_get_post_terms( $id, PODCAST_IMPORTER_SHOW_SLUG );
        if ( empty( $show ) || is_wp_error( $show ) ) {
            return array();
        }

        $query = new WP_Query( array(
            'post_type'      => PODCAST_IMPORTER_EPISODE_SLUG,
            'posts_per_page' => 3,
            'post__not_in'   => array( $id ),
            'no_found_rows'  => true,
            'tax_query'      => array(
                array(
                    'taxonomy' => PODCAST_IMPORTER_SHOW_SLUG,
                    'field'    => 'term_id',
                    'terms'    => $show[0]->term_id,
                ),
            ),
        ) );

        $episodes = array();
        foreach ( $query->posts as $post ) {
            $item             = new stdClass();
            $item->title      = get_the_title( $post );
            $item->link       = get_permalink( $post );
            $item->cover_url  = $this->get_episode_image_url( $post->ID, 'thumbnail' );
            $item->track_url  = $this->get_episode_track_url( $post->ID );
            $episodes[]       = $item;
        }

        return $episodes;
    }

    /**
     * Resolve an episode's cover image, falling back to the parent show's
     * featured image and finally to a filterable placeholder.
     *
     * @param int    $id         Episode post ID.
     * @param string $image_size Registered image size.
     * @return string
     */
    public function get_episode_image_url( $id, $image_size = 'podcast-importer-image' ) {
        if ( has_post_thumbnail( $id ) ) {
            $url = get_the_post_thumbnail_url( $id, $image_size );
        } else {
            $parent_term = wp_get_post_terms( $id, PODCAST_IMPORTER_SHOW_SLUG );
            $url = '';
            if ( ! empty( $parent_term ) && ! is_wp_error( $parent_term ) ) {
                $image_id = get_field( 'featured_image', PODCAST_IMPORTER_SHOW_SLUG . '_' . $parent_term[0]->term_id );
                $src      = wp_get_attachment_image_src( $image_id, $image_size );
                $url      = $src ? $src[0] : '';
            }
        }

        if ( empty( $url ) ) {
            $url = $this->get_default_image_url();
        }

        return $url;
    }

    public function get_episode_track_url( $id = null ) {
        if ( $id === null ) {
            $id = get_the_ID();
        }
        $episode_details = get_field( 'episode_details', $id );
        return isset( $episode_details['audio_file_url'] ) ? $episode_details['audio_file_url'] : '';
    }

    /**
     * Placeholder cover image URL. Filterable so a theme can supply its own
     * without bundling an asset in the plugin.
     */
    public function get_default_image_url() {
        return (string) apply_filters( 'podcast_importer_default_cover_url', '' );
    }
}
