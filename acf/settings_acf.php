<?php
if( function_exists('acf_add_local_field_group') ):

    acf_add_local_field_group(array(
        'key' => 'group_61396ea3822b7',
        'title' => 'Podcast Importer Settings',
        'fields' => array(
            array(
                'key' => 'field_61396ec7bc632',
                'label' => 'Enable REST API',
                'name' => 'podcast_importer_enable_rest_api',
                'type' => 'true_false',
                'instructions' => 'Expose the custom Shows and Episodes REST API endpoints.',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ),
                'message' => '',
                'default_value' => 0,
                'ui' => 1,
                'ui_on_text' => 'Enable',
                'ui_off_text' => 'Disable',
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'options_page',
                    'operator' => '==',
                    'value' => 'podcast-importer-settings',
                ),
            ),
        ),
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => '',
        'is_acf_component' => 0,
        'acf_component_defaults' => array(
            'repeatable' => '0',
            'min' => '',
            'max' => '',
            'layout' => 'block',
            'button_label' => '',
            'appearances' => '',
        ),
    ));
    
    endif;