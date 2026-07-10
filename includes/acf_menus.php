<?php
class Podcast_Importer_ACF_Menus{

    public function create_menus()
    {          
        if (function_exists('acf_add_options_sub_page')) {
            acf_add_options_sub_page(array(
                'page_title'     => 'All Shows',
                'menu_title'    => 'All Shows',
                'parent_slug'    => 'edit.php?post_type='.PODCAST_IMPORTER_EPISODE_SLUG,
            ));

            acf_add_options_sub_page(array(
                'page_title'     => 'Settings',
                'menu_title'    => 'Settings',
                'menu_slug'      => 'podcast-importer-settings',
                'parent_slug'    => 'edit.php?post_type='.PODCAST_IMPORTER_EPISODE_SLUG,
            ));
            
        }
    }
}