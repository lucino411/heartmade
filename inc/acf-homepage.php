<?php
/**
 * Register ACF fields for the Home Page
 *
 * @package _wt
 */

if (function_exists('acf_add_local_field_group')):

    acf_add_local_field_group(array(
        'key' => 'group_homepage_settings',
        'title' => __('Homepage Settings', '_wt'),
        'fields' => array(

            // ── Shop By Category ──────────────────────────────────────
            array(
                'key' => 'field_homepage_categories',
                'label' => __('Shop By Category — Featured Categories', '_wt'),
                'name' => 'homepage_categories',
                'type' => 'taxonomy',
                'instructions' => __('Choose up to 6 categories to display in the "Shop By Category" section. If none are selected, the section will automatically show the first 6 non-empty categories.', '_wt'),
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                'taxonomy' => 'product_cat',
                'add_term' => 0,
                'save_terms' => 0,
                'load_terms' => 0,
                'return_format' => 'object',
                'field_type' => 'checkbox',
                'allow_null' => 1,
                'multiple' => 0,
            ),

        ),
        'location' => array(
            array(
                array(
                    'param' => 'page_type',
                    'operator' => '==',
                    'value' => 'front_page',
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
