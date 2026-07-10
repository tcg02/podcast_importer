<?php
class Podcast_Importer_Episode{
    private $plugin = null;
    public function __construct($plugin=null){
        $this->plugin = $plugin;
        add_action('init',array($this,'init'));     

        add_action('save_post', array($this,'save_podcast_action'), 10, 2); 
        add_action('post_submitbox_start', array($this, 'display_podcast_import_button'), 10, 3);     
        add_filter('podcast_importer_episode_created_time', array($this,'return_podcast_date'), 10, 1);     
    }
    public function init(){        
        $this->reg_podcast_post_type();
        add_action( 'pre_get_posts', array($this,'add_podcast_to_category_query' ),99);
        add_filter('single_template', array($this,'single_podcast')); 
        add_filter( 'post_type_link', array( $this, 'filter_permalink_structure' ), 10, 2 );
    }
    public function single_podcast($single){
        global $post;
        /* Checks for single template by post type */
        if ( $post->post_type == PODCAST_IMPORTER_EPISODE_SLUG ) {
            if ( file_exists( PODCAST_IMPORTER_TEMPLATE_DIR . '/single_podcast.php' ) ) {
                return PODCAST_IMPORTER_TEMPLATE_DIR . '/single_podcast.php';
            }
        }

        return $single;
    }

    public function add_podcast_to_category_query($query){ 
        if(is_category()  && empty( $query->query_vars['suppress_filters'] )):
            $post_types = $query->get('post_type');  
            if(!is_array($post_types) && !empty($post_types)){
                $post_types = explode(',', $post_types);
            } 

            if(empty($post_types) ){
                $post_types = array();
                $post_types[] = 'post';                
            }  
            $post_types[] = PODCAST_IMPORTER_EPISODE_SLUG; 
            $post_types = array_map('trim', $post_types);       // Trim every element, just in case
            $post_types = array_filter($post_types); // Remove any empty elements, just in case

            $query->set('post_type', $post_types);
        endif;
        return $query; 
    }
    
    /**
     * Save podcast and attach to existing show
     *
     * @param $podcast/episode
     * @param null $podcast_id
     * @param null $podcast_url
     * @tip If you are debugging and need to quickly purge episodes with wp-cli, use this one-liner:
     * wp post delete --force $(wp post list --post_type=episode --format=ids)
     */
    public function save_episode($episode) {
        // Get episode guid and hash.
        // Guid is used to check if episode exists in system, but hash checks if episode has changed.
        // If true is passed to get_id(), SimplePie returns a unique MD5 hash.
        // If false, it will check <guid>, <link>, and <title> before defaulting to hash.
        // http://simplepie.org/wiki/reference/simplepie_item/get_id       

        $episode_guid = $episode->get_id();
        if($this->isDuplicatePodcast($episode_guid)){
            error_log( "Episode already exists: GUID=\"$episode_guid\"");
            return false;
        }
        $episode_hash = $episode->get_id(true);
        // get other episode attributes
        $author_id = get_post_meta($episode->show_id,'episode_author', true);
        $episode_title = $episode->get_title();
        $episode_title_decoded = wp_specialchars_decode($episode_title, ENT_QUOTES);
        $episode_description = $episode->get_description() ?? '';
        $episode_feed_url = $episode->feed->feed_url;
        $episode_date_gmt = $episode->get_date('Y-m-d H:i:s');
        $episode_date_local = get_date_from_gmt($episode_date_gmt);
        $episode_enclosure = $episode->get_enclosure()->link;
        $episode_duration = $episode->get_enclosure()->get_duration();
 

	    // If no enclosure attached, set the post status to "Pending"
	    $episode_post_status = (empty($episode_enclosure)) ? 'pending' : 'publish';

        $episode_id = wp_insert_post(array(
            'post_author' => $author_id,
            'post_title' => $episode_title_decoded,
            'post_content' => $episode_description,
            'post_date' => $episode_date_local,
            'post_date_gmt' => $episode_date_gmt,
            'post_status' => $episode_post_status,
            'post_type' => PODCAST_IMPORTER_EPISODE_SLUG,
            'guid' => $episode_guid,
            'meta_input' => array(
                'guid' => $episode_guid                
            )
        ), true);

        wp_set_object_terms($episode_id,$episode->show_id,PODCAST_IMPORTER_SHOW_SLUG);

        $episode_acf_meta = array(
            //'show' => $episode->show_id,
            'guid' => $episode_guid,
            'feed' => $episode_feed_url,
            'imported_at' => current_time('mysql'),
            'audio_file_url' => $episode_enclosure,
            'duration' => $episode_duration,
            'hash' => $episode_hash,
        );        
        update_field('episode_details',$episode_acf_meta,$episode_id);
        update_field('short_code',"[podcast_episode podcastid='$episode_id']",$episode_id);
        

        // Discontinue if there was an error saving this post
        if ( !is_int($episode_id) && is_wp_error( $episode_id ) ) {
            $error_string = $episode_id->get_error_message();
            trigger_error($error_string);
            return false;
        } else {
            // Otherwise, success
            error_log( "Saved episode $episode_id: \"$episode_title_decoded\"" ); 
        }
        return true;

    }

    public function update_episode($episode_id,$episode) {
        $episode_guid = $episode->get_id();        
        $episode_hash = $episode->get_id(true);
        // get other episode attributes
        $author_id = get_post_meta($episode->show_id,'episode_author', true);
        $episode_title = $episode->get_title();
        $episode_title_decoded = wp_specialchars_decode($episode_title, ENT_QUOTES);
        $episode_description = $episode->get_description() ?? '';
        $episode_feed_url = $episode->feed->feed_url;
        $episode_date_gmt = $episode->get_date('Y-m-d H:i:s');
        $episode_date_local = get_date_from_gmt($episode_date_gmt);
        $episode_enclosure = $episode->get_enclosure()->link;
        $episode_duration = $episode->get_enclosure()->get_duration();
 

	    // If no enclosure attached, set the post status to "Pending"
	    $episode_post_status = (empty($episode_enclosure)) ? 'pending' : 'publish';

        wp_update_post(array(
            'ID'          => $episode_id,
            'post_author' => $author_id,
            'post_title' => $episode_title_decoded,
            'post_content' => $episode_description,
            'post_date' => $episode_date_local,
            'post_date_gmt' => $episode_date_gmt,
            'post_status' => $episode_post_status,
            'post_type' => PODCAST_IMPORTER_EPISODE_SLUG,
            'guid' => $episode_guid,
            'meta_input' => array(
                'guid' => $episode_guid                
            )
        ), true);

        //wp_set_object_terms($episode_id,$episode->show_id,PODCAST_IMPORTER_SHOW_SLUG);

        $episode_acf_meta = array(
            //'show' => $episode->show_id,
            'guid' => $episode_guid,
            'feed' => $episode_feed_url,
            'imported_at' => current_time('mysql'),
            'audio_file_url' => $episode_enclosure,
            'duration' => $episode_duration,
            'hash' => $episode_hash,
        );        
        update_field('episode_details',$episode_acf_meta,$episode_id);
        update_field('short_code',"[podcast_episode podcastid='$episode_id']",$episode_id);
        

        // Discontinue if there was an error saving this post
        if ( is_wp_error( $episode_id ) ) {
            $error_string = $episode_id->get_error_message();
            trigger_error($error_string);
            return false;
        } else {
            // Otherwise, success
            error_log( "Updated episode $episode_id: \"$episode_title_decoded\"" ); 
        }
        return true;

    }

    public function isDuplicatePodcast($episode_guid){
        global $wpdb;
        // Look up an existing episode by its feed GUID. The value comes from a
        // remote feed, so it is bound through $wpdb->prepare() rather than
        // interpolated into the SQL string.
        $post_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = 'guid' AND meta_value = %s LIMIT 1",
            $episode_guid
        ) );

        return ! empty( $post_id );
    }
   
    public function return_podcast_date($podcast_id,$date_type="published"){ 
        if(empty(get_post($podcast_id))) {
            return;
        } 
        if($date_type=="published"){
            return get_the_date('F j, Y',$podcast_id);
        }

        $podcast_detail = get_field('episode_details',$podcast_id);
        $imported_at = $podcast_detail['imported_at']; 
        if(empty($imported_at)){
            return;
        }
        $d = new DateTime($imported_at);        
        return $d->format('F j, Y');
    }

    public function filter_permalink_structure($post_link, $post){ 
        if ($post->post_type==PODCAST_IMPORTER_EPISODE_SLUG  && false !== strpos( $post_link, '%podcast_show_name%' ) ) {
            $term = get_the_terms( $post, PODCAST_IMPORTER_SHOW_SLUG );
            $show_slug = $term[0]->slug; 
            $post_link = str_replace( '%podcast_show_name%', $show_slug, $post_link );
        }
        return $post_link;
    }

    public function display_podcast_import_button( $post){
        if($post->post_type == PODCAST_IMPORTER_EPISODE_SLUG) {
            echo '<div id="podcast-import-btn" style="width:100%; padding:5px;">';            
            submit_button('Import From Feed','secondary','import_podcast_from_feed',false);
            echo '</div>';
        }
    }

    public function import_podcast_from_feed($podcast){
        if(!isset($_POST['import_podcast_from_feed']) || empty($podcast))return;

        $episode_details = get_field('episode_details',$podcast->ID);
        $guid            = $episode_details['guid'];
        $terms        = wp_get_post_terms($podcast->ID,PODCAST_IMPORTER_SHOW_SLUG);
        $show_id      = $terms[0]->term_id;
        $podcast_feed = get_field('podcast_feed',PODCAST_IMPORTER_SHOW_SLUG."_$show_id");     
        $feed_url     = $podcast_feed['feed_url'];
        if(!$feed_url) return;
        $feed = fetch_feed($feed_url); 
        $episodes = $feed->get_items();
        foreach ($episodes as $episode) { 
            $episode->show_id = $show_id; 
            $episode_guid = $episode->get_id();          
            if($episode_guid==$guid){
                error_log("about to updated episode");
                $this->update_episode($podcast->ID, $episode);
                break;
            }
        } 
        
    }

    public function save_podcast_action($podcast_id, $podcast){ 
        if(!is_object($podcast) || $podcast->post_type !="podcast") {
            return;
        }
        remove_action("save_post",array($this,'save_podcast_action'), 10);
        $this->import_podcast_from_feed($podcast);
        $this->plugin->purge_cache($podcast_id,'podcast');
        add_action('save_post', array($this,'save_podcast_action'), 10, 2); 
    }

    public function reg_podcast_post_type(){
        add_rewrite_tag('%podcast_show_name%', '([^/]+)', PODCAST_IMPORTER_SHOW_SLUG . '=' );
        $args = array (
            'label' => esc_html__( 'Podcasts', 'podcast-importer' ),
            'labels' => array(
                'menu_name' => esc_html__( 'Podcast Importer', 'podcast-importer' ),
                'name_admin_bar' => esc_html__( 'Podcast', 'podcast-importer' ),
                'add_new' => esc_html__( 'Add new', 'podcast-importer' ),
                'add_new_item' => esc_html__( 'Add new Podcast', 'podcast-importer' ),
                'new_item' => esc_html__( 'New Podcast', 'podcast-importer' ),
                'edit_item' => esc_html__( 'Edit Podcast', 'podcast-importer' ),
                'view_item' => esc_html__( 'View Podcast', 'podcast-importer' ),
                'update_item' => esc_html__( 'Update Podcast', 'podcast-importer' ),
                'all_items' => esc_html__( 'All Podcasts', 'podcast-importer' ),
                'search_items' => esc_html__( 'Search Podcasts', 'podcast-importer' ),
                'parent_item_colon' => esc_html__( 'Parent Podcast', 'podcast-importer' ),
                'not_found' => esc_html__( 'No Podcasts found', 'podcast-importer' ),
                'not_found_in_trash' => esc_html__( 'No Podcasts found in Trash', 'podcast-importer' ),
                'name' => esc_html__( 'Podcasts', 'podcast-importer' ),
                'singular_name' => esc_html__( 'Podcast', 'podcast-importer' ),
            ),
            'public' => true,
            'description' => 'A podcast is an individual episode of a show.',
            'exclude_from_search' => false,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_nav_menus' => true,
            'show_in_menu' => true,
            'show_in_admin_bar' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-controls-play',
            'capability_type' => 'podcast',
            'capabilities'  => array(
                'edit_post'             => 'edit_posts',
                'read_post'             => 'edit_posts',
                'delete_post'           => 'edit_posts',
                'edit_posts'            => 'edit_posts',
                'edit_others_posts'     => 'edit_posts',
                'publish_posts'         => 'edit_posts',
                'read_private_posts'    => 'edit_others_posts',
                'delete_others_posts'   => 'edit_others_posts',
            ),
            'hierarchical' => false,
            'has_archive' => true,
            'query_var' => true,
            'can_export' => true,
            'menu_position' => 4,
            'taxonomies' => array( PODCAST_IMPORTER_SHOW_SLUG, 'category' ),
            'supports' => array(
                'title',
                'editor',
                'thumbnail',
                'revisions',
                'excerpt'
            ),
            'rewrite' => array(
                'slug' => PODCAST_IMPORTER_EPISODE_SLUG."/%podcast_show_name%"
            ),
        );

        register_post_type(PODCAST_IMPORTER_EPISODE_SLUG, $args );
    }

    
        
}

function is_podcast_page() {
    if (get_post_type(get_the_ID()) == 'podcast') :
        return true;
    endif;
    return false;
}