<?php
/*
    Plugin Name: Podcast Importer
    Description: Imports podcast episodes from RSS feeds into WordPress on a schedule. Registers a "Shows" taxonomy and an "Episode" post type, deduplicates by GUID, imports cover art, exposes a REST API, and renders an audio player via shortcode. Built around Advanced Custom Fields.
    Author: Santosh Dahal
    Version: 1.1.0
    License: GPL-2.0-or-later
    Requires PHP: 7.4
    Text Domain: podcast-importer
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

define('PODCAST_IMPORTER_PLUGIN' , __FILE__);
define('PODCAST_IMPORTER_PLUGIN_DIR' , __DIR__);
define('PODCAST_IMPORTER_PLUGIN_URL' , plugin_dir_url( __FILE__ ));
define('PODCAST_IMPORTER_TEMPLATE_DIR' , PODCAST_IMPORTER_PLUGIN_DIR.'/templates/');
define('PODCAST_IMPORTER_NAME','Podcast Importer');
define('PODCAST_IMPORTER_SHOW_PAGE','podcast_importer_show');
define('PODCAST_IMPORTER_SHOW_SLUG', 'shows');  
define('PODCAST_IMPORTER_EPISODE_SLUG','podcast');
define('PODCAST_IMPORTER_ASSET_VERSION', '1.0');



class Podcast_Importer{ 
    private $acf_menus, $obj_podcast, $obj_podcast_player,$rest_api, $all_shows_archive = 'shows';
    public function __construct(){
        // Register activate hooks and setup cron tasks        
        register_activation_hook(PODCAST_IMPORTER_PLUGIN, array($this,'activation'));        
        register_deactivation_hook(PODCAST_IMPORTER_PLUGIN, array($this,'deactivation'));        

        add_action('init',array($this,'init'));
        add_action('podcast_importer_refresh_all', array($this,'fetch_all_feeds'));
        //add_action('podcast_importer_refresh_show', array($this,'fetch_single_show'),10,2);
        add_action('podcast_importer_refresh_show', array($this,'fetch_requested_feed'));

        require_once(PODCAST_IMPORTER_PLUGIN_DIR."/includes/podcast.php");
        require_once(PODCAST_IMPORTER_PLUGIN_DIR."/includes/podcast_player.php");
        require_once(PODCAST_IMPORTER_PLUGIN_DIR."/includes/acf_menus.php");
        require_once(PODCAST_IMPORTER_PLUGIN_DIR."/includes/rest_api.php");

        $this->obj_podcast = new Podcast_Importer_Episode($this);
        $this->obj_podcast_player = new Podcast_Importer_Player($this);
        $this->acf_menus = new Podcast_Importer_ACF_Menus();
        $this->rest_api  = new Podcast_Importer_REST_API();

        add_action('plugins_loaded', array($this->acf_menus, 'create_menus')); 
        add_filter('cron_schedules', array($this,'add_cron_recurrence_interval'));        
        //Templates 
        add_filter( 'taxonomy_template', array($this,'custom_post_tax_template' ) );
        add_filter('template_include', array($this, 'set_shows_archive_template'));        
        add_filter('podcast_importer_show_image_url', array($this, 'get_show_image_url'), 10, 2); 
        
        //Actions
        add_action("create_".PODCAST_IMPORTER_SHOW_SLUG,array($this,'update_this_show'),10,2); 
        add_action("saved_".PODCAST_IMPORTER_SHOW_SLUG,array($this,'show_updated'),10,2); 
        add_action("delete_".PODCAST_IMPORTER_SHOW_SLUG,array($this,'show_updated'),10,2);
        //add_action('save_post', array($this, 'init_save_podcast_mp3'),10 ,2); 
        

        // Add podcast image
        //add_image_size('podcast-importer-podcast-image', 1280, 1280, true);
        add_image_size('podcast-importer-image', 500, 500, true);   

        add_action('widgets_init',array($this,'setupsidebar'));

        $this->_set_schedule();

        $this->rest_api->_set_rest_api();
    }

    
    
    public function init(){        
        $this->reg_show_taxonomy(); 
        require_once(PODCAST_IMPORTER_PLUGIN_DIR . '/acf/shows_acf.php');    
        require_once(PODCAST_IMPORTER_PLUGIN_DIR . '/acf/podcast_acf.php');
        require_once(PODCAST_IMPORTER_PLUGIN_DIR . '/acf/all_shows_acf.php');
        require_once(PODCAST_IMPORTER_PLUGIN_DIR . '/acf/settings_acf.php');

        add_shortcode('podcast_episode',array(__CLASS__,'podcast_importer_podcast_shortcode'));
    }   

    
 
    public function get_show_image_url($id, $image_size = 'post_vert_33') { 
        $image_id = get_field('featured_image',PODCAST_IMPORTER_SHOW_SLUG."_$id");          
        $image_url = wp_get_attachment_image_src($image_id,$image_size)[0];    
        // Fallback for image URL so the player does not break
        if(empty($image_url)) {
            $image_url = $this->obj_podcast_player->get_default_image_url();
        }

        return $image_url;
    }
    

    public function custom_post_tax_template($tax_template){
        if(is_tax(PODCAST_IMPORTER_SHOW_SLUG)){
           return  PODCAST_IMPORTER_TEMPLATE_DIR . '/archive_shows.php';
        }
        return $tax_template;
    }

    
    
    public function reg_show_taxonomy(){
        $rewrite = array(
            'slug'                       => PODCAST_IMPORTER_SHOW_SLUG,
            'with_front'                 => true,
            'hierarchical'               => true,
        );
        $label = array(
            'name'                       => PODCAST_IMPORTER_NAME,
            'singular_name'              => 'Show',
            'search_items'               => 'Search Show',
            'all_items'                  => 'All Shows',
            'edit_item'                  => 'Edit Show',
            'update_item'                => 'Update Show',
            'add_new_item'               => 'Add Show',
            'new_item_name'              => 'New Show',
            'separate_items_with_commas' => 'Shows separated by comma',
            'add_or_remove_items'        => 'Add or remove Shows',
            'menu_name'                  => 'Shows',
        );
        $args = array(
            'labels'            => $label,
			'hierarchical'      => true,
			'public'            => true,
			'show_in_nav_menus' => true,
			'show_ui'           => true,
			'show_admin_column' => true,
            'show_in_rest'      => true,
			'query_var'         => 'shows',
			'rewrite'           => $rewrite,
			'capabilities'      => array(
				'manage_terms'  => 'edit_posts',
				'edit_terms'    => 'edit_posts',
				'delete_terms'  => 'edit_posts',
				'assign_terms'  => 'edit_posts'
			),
			
		);

        register_taxonomy(PODCAST_IMPORTER_SHOW_SLUG, PODCAST_IMPORTER_EPISODE_SLUG, $args); 
         
    } 

     

    public function add_cron_recurrence_interval($schedules) {
        $schedules['every_five_minutes'] = array(
            'interval' => (MINUTE_IN_SECONDS * 5),
            'display'  => 'Every 5 Minutes',
        );
        
        $schedules['every_hour'] = array(
            'interval' => (MINUTE_IN_SECONDS * 60),
            'display'  => 'Every 1 Hour',
        );
        return $schedules;
    }

    private function _set_schedule(){
        $hook = "podcast_importer_refresh_all";
        $interval = "every_hour";
		if (! wp_next_scheduled ( $hook )) {
            wp_schedule_event( time() , $interval , $hook );
        }
        
        $hook = "podcast_importer_refresh_show";
        $interval = "every_five_minutes";
		if (! wp_next_scheduled ( $hook )) {
            wp_schedule_event( time() , $interval , $hook );
        }
     }

     /**
     * Fetch feeds for all podcasts
     */
    public function fetch_all_feeds() {        
        $shows = get_terms([
            'taxonomy' => PODCAST_IMPORTER_SHOW_SLUG,
            'hide_empty' => false,
        ]);
        
        foreach($shows as $i=>$show){  
            $podcast_feed_acf_grp = get_field('podcast_feed',$show->taxonomy."_".$show->term_id);
            if(!$podcast_feed_acf_grp['refresh_feed_on_update']) continue;
            $feed_url = $podcast_feed_acf_grp['feed_url'];            
            $this->fetch_feed($show->term_id,$feed_url); 
            $update_dateTime = @current_datetime()->format("Y/m/d H:i:s");
            update_field("podcast_feed_podcast_importer_show_last_updated","{$update_dateTime}",$show->taxonomy."_".$show->term_id);  
            
        } 
        
    }      

    /*
    *Fetch feed for show that is flag "update_this_show" set 
    */
    public function fetch_requested_feed(){ 
        //error_log("Function called!".PHP_EOL);
        if(!defined('DOING_CRON')):
            error_log('Not doing cron!');
            //exit;
        endif;
        $shows = get_terms([
            'taxonomy' => PODCAST_IMPORTER_SHOW_SLUG,
            'hide_empty' => false,
        ]);
        foreach($shows as $show){
            if(get_term_meta($show->term_id,'update_this_show',true)){ 
                //error_log("Meta Found!".PHP_EOL);
                $podcast_feed_acf_grp = get_field('podcast_feed',$show->taxonomy."_".$show->term_id);
                if(!$podcast_feed_acf_grp['refresh_feed_on_update']) continue;

                $podcast_feed_acf_grp = get_field('podcast_feed',$show->taxonomy."_".$show->term_id);
                $feed_url = $podcast_feed_acf_grp['feed_url'];  
                $this->fetch_feed($show->term_id,$feed_url);
                
                $update_dateTime = @current_datetime()->format("Y/m/d H:i:s");
                update_field("podcast_feed_podcast_importer_show_last_updated","{$update_dateTime}",$show->taxonomy."_".$show->term_id); 
                update_term_meta($show->term_id,'update_this_show',false);
            } 
        }
        ////exit;
        
    }
    
    public function fetch_single_show($show_id=null, $taxonomy=null){
        if($show_id==null || $taxonomy==null)return;

        if(get_term_meta($show_id,'update_this_show',true))return;       

        $podcast_feed = get_field('podcast_feed', $taxonomy."_".$show_id); 
        if($podcast_feed['refresh_feed_on_update']){
            $feed_url = $podcast_feed['feed_url'];
            if(empty($feed_url)){
                error_log( "Skipping podcast $show_id since it doesn't have a feed URL.");
                return;
            }            
           $this->fetch_feed($show_id,$feed_url, ["episodes"]); 
           $update_dateTime = @current_datetime()->format("Y/m/d H:i:s");
           update_field("podcast_feed_podcast_importer_show_last_updated","{$update_dateTime}",$taxonomy."_".$show_id); 
           update_term_meta($show_id,'update_this_show',false);
        } 
    }

    public function setupsidebar(){
        register_sidebar( array(
            'name'          => __( 'Podcast', 'podcast-importer' ),
            'id'            => 'podcast',
            'before_widget' => '',
            'after_widget'  => '',
            'before_title'  => '',
            'after_title'   => '',
        ) );
    }

    public static function podcast_importer_podcast_shortcode($atts){
        $parm = shortcode_atts(array(
            'podcastid'=>'',
            'playlist'=>false
        ), $atts);
        if(empty($atts['podcastid'])){return false;}
        $podcastid = $atts['podcastid'];  
        $playlist = $atts['playlist']; 
        return apply_filters('podcast_importer_get_episode_audio_player',$podcastid, $playlist);        
    }

    public function set_shows_archive_template($template){
        if (is_page($this->all_shows_archive)) {
            $template = PODCAST_IMPORTER_TEMPLATE_DIR . 'all_shows.php'; 
        } 
        return $template;
    }

    public function create_all_shows_page(){
        $all_shows_page_id = $this->create_page("Shows", $this->all_shows_archive);
        return $all_shows_page_id;         
    } 

    public function update_this_show($show_id, $tt_id){ 
        remove_action('create_'.PODCAST_IMPORTER_SHOW_SLUG, array($this,'update_this_show'));        
        add_term_meta($show_id,'update_this_show',true);  
    }


    public function fetch_feed($show_id,$feed_url=null, $actions=["image","description","episodes"]){
        // if(!defined('DOING_CRON')):
        //     error_log('Not doing cron!');
        // endif;
        if(!$feed_url || !$show_id) return;
        $feed = fetch_feed($feed_url); 
        if(in_array("description",$actions)){
            $description = @$feed->get_description()?:"";
            if(!empty($description))
            $this->update_description_info($show_id, $description);
        }
        
        if(in_array("image",$actions)){      
            $image_url = @$feed->get_image_url()?:"";  
            if(!empty($image_url))
            $this->update_featured_image($show_id, $image_url); 
        }
        
        if(in_array("episodes",$actions)){       
            $feed_title = $feed->get_title();
            $episodes = $feed->get_items();
            $count = @count($episodes);
            $term = get_term_by('id', $show_id, PODCAST_IMPORTER_SHOW_SLUG);
            error_log($term->count);
            error_log($count);
            //if($term->count < $count):
                foreach ($episodes as $episode) { 
                    $episode->show_id = $show_id;
                    //$this->obj_podcast->save_episode($episode);
                     if(!$this->obj_podcast->save_episode($episode)){
                         break;
                     }
                } 
            // else:                
            // error_log("New episode not found for show $show_id!");      
            // endif;
        }    
    }

    public function update_description_info($show_id, $description) {
        if(!empty(term_description($show_id)) || empty($description)) {
            return;
        }

        //error_log( "Updating Description and Excerpt." ); 

        wp_update_term($show_id, PODCAST_IMPORTER_SHOW_SLUG, array('description' => $description));
        update_field('show_bio', $description, PODCAST_IMPORTER_SHOW_SLUG."_".$show_id);
    }

    public function update_featured_image($show_id, $image_url) {        
        
        $featured_img_field = PODCAST_IMPORTER_SHOW_SLUG."_$show_id";
        $show_fetured_image = get_field('featured_image',$featured_img_field); 
        if(!empty($show_fetured_image)) {
            return;
        }
        require_once(ABSPATH . "wp-admin" . '/includes/image.php');
        require_once(ABSPATH . "wp-admin" . '/includes/file.php');
        require_once(ABSPATH . "wp-admin" . '/includes/media.php');
        //error_log( "Updating Featured Image" );
        $image_name = "$show_id-image-".time().".jpg";
        $tmp = download_url( $image_url );
        $file_array = array(
            'name' => $image_name,
            'tmp_name' => $tmp
        );

        /**
         * Check for download errors
         * if there are error unlink the temp file name
         */
        if ( is_wp_error( $tmp ) ) {
            @unlink( $file_array[ 'tmp_name' ] );
            error_log( "Error Downloading Featured Image." );
            return $tmp;
        }

        $id = media_handle_sideload( $file_array, $show_id );

        /**
         * We don't want to pass something to $id
         * if there were upload errors.
         * So this checks for errors
         */
        if ( is_wp_error( $id ) ) {
            @unlink( $file_array['tmp_name'] );
            error_log( "Error Saving Featured Image." );
            return $id;
        }

        // Set featured image
        update_field('featured_image',$id,$featured_img_field); 
    }

    public function destroy_page($slug)
    {
        $args = array(
            'name'        => $slug,
            'post_type'   => 'page',
            'post_status' => 'publish',
            'numberposts' => 1
        );
        $result = get_posts($args);
        if ($result) {
            return wp_delete_post($result[0]->ID, true);
        }
    }

    public function create_page($page_name, $page_slug)
    {
        $create_page = array(
            'post_title'    => wp_strip_all_tags($page_name),
            'post_content'  => 'Page created using Podcast Importer plugin!',
            'post_name'     => $page_slug,
            'post_status'   => 'publish',
            'post_author'   => 1,
            'post_type'     => 'page'
        );
        return wp_insert_post($create_page);
    }
 

    public function activation() {
        $this->create_all_shows_page();
    }

    public function deactivation() {
        wp_clear_scheduled_hook('podcast_importer_refresh_all');
        wp_clear_scheduled_hook('podcast_importer_refresh_show');
        $this->destroy_page($this->all_shows_archive);
    }
 

    public function show_updated($term_id, $tt_id ){
        $this->fetch_single_show($term_id,PODCAST_IMPORTER_SHOW_SLUG);
        $this->purge_cache($term_id,'shows');
    }

    /**
     * Emit surrogate/cache keys for whatever CDN or full-page cache the host uses.
     *
     * Rather than couple to a specific provider, this fires an action carrying
     * the keys that changed. A host can hook it to purge Fastly, Varnish,
     * Cloudflare, WP Super Cache, etc. Keys follow the convention p-{postID}
     * for posts and t-{termID} for terms.
     *
     * @param int    $current_id Post ID (episode) or term ID (show).
     * @param string $type       'podcast' for an episode, otherwise a show/term.
     */
    public function purge_cache($current_id, $type = 'shows'){
        if ($type === 'podcast') {
            $keys = ['p-' . $current_id];
        } else {
            $keys = ['t-' . $current_id];
            $showspage = get_page_by_path(PODCAST_IMPORTER_SHOW_SLUG);
            if ($showspage) {
                $keys[] = 'p-' . $showspage->ID;
            }
        }

        /**
         * Fires when podcast content changes so caches can be purged.
         *
         * @param string[] $keys       Surrogate keys that were invalidated.
         * @param int      $current_id The post or term ID that changed.
         * @param string   $type       'podcast' or 'shows'.
         */
        do_action('podcast_importer_purge_cache', $keys, $current_id, $type);
    }
}

$GLOBALS['podcast_importer'] = new Podcast_Importer();