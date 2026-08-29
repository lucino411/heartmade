<?php
/**
 * Register ACF fields for Partners
 *
 * @package _wt
 */

if (function_exists('acf_add_local_field_group')):

    acf_add_local_field_group(array(
        'key' => 'group_partner_settings',
        'title' => __('Partner Settings', '_wt'),
        'fields' => array(
            array(
                'key' => 'field_partner_bg_color',
                'label' => __('Background Color', '_wt'),
                'name' => 'background_color',
                'type' => 'color_picker',
                'instructions' => __('Select a background color for the logo container (default is white/slate).', '_wt'),
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ),
                'default_value' => '',
                'enable_opacity' => 0,
                'return_format' => 'string',
            ),
            /*
            array(
                'key' => 'field_partner_brand_link',
                'label' => __('Link to Brand', '_wt'),
                'name' => 'brand_link',
                'type' => 'taxonomy',
                'instructions' => __('Select the brand this partner represents to link the logo to its products.', '_wt'),
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ),
                'taxonomy' => 'product_brand',
                'add_term' => 0,
                'save_terms' => 0,
                'load_terms' => 0,
                'return_format' => 'object',
                'field_type' => 'select',
                'allow_null' => 1,
                'multiple' => 0,
            ),
            */
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'partner',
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
        'show_in_rest' => 0,
    ));

endif;
