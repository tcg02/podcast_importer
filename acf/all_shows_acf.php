<?php
if( function_exists('acf_add_local_field_group') ):

    acf_add_local_field_group(array(
        'key' => 'group_606ce090b4c5c',
        'title' => 'All Shows',
        'fields' => array(
            array(
                'key' => 'field_606d0e40d9284',
                'label' => '',
                'name' => '',
                'type' => 'message',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ),
                'message' => '<style> .all_shows_btn{border:#333 solid thin; padding: 10px 30px; font-size:30px;text-decoration:none;} .all_shows_btn:hover{font-color:#000;}
    </style>
    <a class=\'all_shows_btn\' href=\'/shows\' target=\'_blank\'>View All Shows</a>',
                'new_lines' => 'wpautop',
                'esc_html' => 0,
            ),
            array(
                'key' => 'field_606ce0a2f26b4',
                'label' => 'Shows Feed Type',
                'name' => 'shows_feed_type',
                'type' => 'radio',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ),
                'choices' => array(
                    'Automatic' => 'Automatic',
                    'Manual' => 'Manual',
                ),
                'allow_null' => 0,
                'other_choice' => 0,
                'default_value' => 'Automatic',
                'layout' => 'horizontal',
                'return_format' => 'value',
                'save_other_choice' => 0,
            ),
            array(
                'key' => 'field_606ce0d6f26b5',
                'label' => 'Manual Entry',
                'name' => 'manual_entry',
                'type' => 'repeater',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => array(
                    array(
                        array(
                            'field' => 'field_606ce0a2f26b4',
                            'operator' => '==',
                            'value' => 'Manual',
                        ),
                    ),
                ),
                'wrapper' => array(
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ),
                'collapsed' => '',
                'min' => 0,
                'max' => 0,
                'layout' => 'row',
                'button_label' => 'Add Show',
                'sub_fields' => array(
                    array(
                        'key' => 'field_606ce0f3f26b6',
                        'label' => 'Show',
                        'name' => 'show',
                        'type' => 'taxonomy',
                        'instructions' => 'Select a show',
                        'required' => 0,
                        'conditional_logic' => array(
                            array(
                                array(
                                    'field' => 'field_606ce0a2f26b4',
                                    'operator' => '==',
                                    'value' => 'Manual',
                                ),
                            ),
                        ),
                        'wrapper' => array(
                            'width' => '',
                            'class' => '',
                            'id' => '',
                        ),
                        'taxonomy' => 'shows',
                        'field_type' => 'select',
                        'allow_null' => 0,
                        'add_term' => 0,
                        'save_terms' => 0,
                        'load_terms' => 0,
                        'return_format' => 'object',
                        'multiple' => 0,
                    ),
                ),
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'options_page',
                    'operator' => '==',
                    'value' => 'acf-options-all-shows',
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