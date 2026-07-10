<?php
class Podcast_Importer_REST_API{
    public function __construct ( ) {
        
    }

    public function _set_rest_api(){
      // The custom Shows/Episodes endpoints are opt-in via the plugin settings.
      if( ! get_field('podcast_importer_enable_rest_api','option') ){
          return;
      }

          add_action( 'rest_api_init', array( $this, 'register_shows_rest_api' ) );

          add_filter( 'rest_shows_query', function ( $args, $request ) {
              if ($key = $request->get_param('meta_key')) {
                  $args['meta_key'] = $key;                
              }    
              return $args;
          }, 10, 2 );

          add_filter( 'rest_podcast_query', function ( $args, $request ) { 
              if ($show = $request->get_param('show')) {
                  $request->set_param('shows',$show);                
              }    
              return $args;
          }, 10, 2 );
          
          add_filter('rest_prepare_podcast', array( $this, 'prepare_podcast') , 10, 3);
    }
    public function prepare_podcast ($response, $post, $request){
        $response->data['show'] = $response->data['shows'];
        return $response;
    }
    public function register_shows_rest_api(){ 
            register_rest_field( 'podcast',
              'meta',
              array(
                'get_callback'    => array( $this, 'podcast_meta_get_callback' ),
                'update_callback' => null,
                'schema'          => null,
              )
            );     
            
            register_rest_field( 'shows',
              'featured_image',
              array(
                'get_callback'    => array( $this, 'shows_featured_image_callback' ),
                'update_callback' => null,
                'schema'          => null,
              )
            ); 
            register_rest_route( 'wp/v2', '/show/?', array(
                'callback' => array( $this , 'reroute_to_shows' ) ,
                'permission_callback' => '__return_true'
              ) );

            register_rest_route( 'wp/v2', 
            '/audio/?', 
            array(
              'callback' => array( $this , 'reroute_to_podcast' 
              ) ,
              true
            ) );

            
    }
    public function reroute_to_podcast($request){
      $route = preg_replace("/\/audio/","/podcast", $request->get_route() ); 
      $wp_rest = new WP_REST_Request( 'GET', $route );
      $url_params = $request->get_query_params();
      if(array_key_exists('show',$url_params)){
        $url_params['shows'] = $url_params['show']; 
      } 
      $wp_rest->set_query_params( $url_params );
      $response = rest_do_request( $wp_rest );
      return rest_ensure_response( $response );
  }
    public function reroute_to_shows($request){

        $keys = array();
        $terms = get_terms( array(
              'taxonomy' => 'shows',
              'hide_empty' => false,
            ) );
        if ( $terms ) {
          foreach ($terms as $term) {
              if (isset($term->term_id)) {
                  $keys[] = 't-' . $term->term_id;
              }
          }
        }
        // Add the "shows" page surrogate key
        $showspage = get_page_by_path ( PODCAST_IMPORTER_SHOW_SLUG );
        if ( $showspage ) {
            $keys[] = 'p-' .  $showspage->ID ;
        }

        $this->_set_surrogate_keys( $keys );

        $route = preg_replace("/\/show/","/shows", $request->get_route() );
        $wp_rest = new WP_REST_Request( 'GET', $route );
        $url_params = $request->get_query_params();
        $wp_rest->set_query_params( $url_params );
        $response = rest_do_request( $wp_rest );
        $response->header( "Expires", gmdate( 'D, d M Y H:i:s', time() + DAY_IN_SECONDS ) . ' GMT' );
        return rest_ensure_response( $response );
    }
    public function podcast_meta_get_callback( $object, $field_name, $request ) {
        if( has_post_thumbnail( $object['id'] ) ) {
          $artwork_url = get_the_post_thumbnail_url( $object['id'], 'full' );
        } else {
          $podcast_shows = wp_get_post_terms( $object['id'], 'shows' ); 
          $show_id = $podcast_shows[0]->term_id;
          $show_featured_image_id = get_field('featured_image',PODCAST_IMPORTER_SHOW_SLUG."_$show_id"); 
          $artwork_url = wp_get_attachment_url( $show_featured_image_id );
        }

        $episode_details = get_field('episode_details',$object['id']);
        
        $meta_keys = array(
          'pid' => get_post_meta( $object['id'], 'guid', TRUE ),
          'audio_url' => $episode_details['audio_file_url'],
          'artwork_url' => $artwork_url
        );

        return $meta_keys;
      }
 
      /*
       * Return the featured_image for the show category
       */
    public function shows_featured_image_callback( $object, $field_name, $request ){
        $id = $object['id'];
        $attachment_id = get_field('featured_image',PODCAST_IMPORTER_SHOW_SLUG."_$id");//attachment_url_to_postid( get_field( 'default_graphic', 'show_' . $object['id'] ) );
        return  wp_get_attachment_image_src( $attachment_id, 'podcast-importer-image' )[0];
    }

    /**
     * Attach surrogate keys to the REST response so a CDN can purge by key.
     *
     * Emits a standard Surrogate-Key header (understood by Fastly, Akamai and
     * others). The Surrogate-Control TTL is filterable so each host can tune
     * it without editing the plugin.
     *
     * @param string[] $keys Surrogate keys for the current response.
     */
    private function _set_surrogate_keys( $keys = array() ){
        if ( empty( $keys ) ) {
            return;
        }

        $server = rest_get_server();
        $server->send_header( 'Surrogate-Key', implode( ' ', array_map( 'sanitize_text_field', $keys ) ) );

        /**
         * Filters the Surrogate-Control max-age (seconds) for podcast REST responses.
         *
         * @param int $ttl Default one day. Return 0 to omit the header.
         */
        $ttl = (int) apply_filters( 'podcast_importer_surrogate_ttl', DAY_IN_SECONDS );
        if ( $ttl > 0 ) {
            $server->send_header( 'Surrogate-Control', 'max-age=' . $ttl );
        }
    }
}