<?php
/**
 * Register ACF fields for Contact Page
 *
 * @package _wt
 */

if (function_exists('acf_add_local_field_group')):
    add_action('acf/init', function() {
        acf_add_local_field_group(array(
            'key' => 'group_contact_info_v2',
            'title' => __('Contacto', '_wt'),
            'fields' => array(
                array(
                    'key' => 'field_contact_address_v2',
                    'label' => __('Dirección', '_wt'),
                    'name' => 'contact_address',
                    'type' => 'text',
                    'instructions' => __('Dirección física del negocio.', '_wt'),
                    'required' => 0,
                    'conditional_logic' => 0,
                    'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                ),
                array(
                    'key' => 'field_contact_phone_v2',
                    'label' => __('Teléfono', '_wt'),
                    'name' => 'contact_phone',
                    'type' => 'text',
                    'instructions' => __('Número de teléfono de contacto.', '_wt'),
                    'required' => 0,
                    'conditional_logic' => 0,
                    'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                ),
                array(
                    'key' => 'field_contact_email_v2',
                    'label' => __('Email', '_wt'),
                    'name' => 'contact_email',
                    'type' => 'email',
                    'instructions' => __('Email de contacto.', '_wt'),
                    'required' => 0,
                    'conditional_logic' => 0,
                    'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                ),
                array(
                    'key' => 'field_contact_instagram_v2',
                    'label' => __('Instagram', '_wt'),
                    'name' => 'contact_instagram',
                    'type' => 'url',
                    'instructions' => __('URL del perfil de Instagram.', '_wt'),
                    'required' => 0,
                    'conditional_logic' => 0,
                    'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                ),
                array(
                    'key' => 'field_contact_facebook_v2',
                    'label' => __('Facebook', '_wt'),
                    'name' => 'contact_facebook',
                    'type' => 'url',
                    'instructions' => __('URL del perfil de Facebook.', '_wt'),
                    'required' => 0,
                    'conditional_logic' => 0,
                    'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                ),
                array(
                    'key' => 'field_contact_tiktok_v2',
                    'label' => __('TikTok', '_wt'),
                    'name' => 'contact_tiktok',
                    'type' => 'url',
                    'instructions' => __('URL del perfil de TikTok.', '_wt'),
                    'required' => 0,
                    'conditional_logic' => 0,
                    'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                ),
                array(
                    'key' => 'field_contact_map_v2',
                    'label' => __('Mapa de Google', '_wt'),
                    'name' => 'contact_map',
                    'type' => 'textarea',
                    'instructions' => __('Pegar el código iframe completo de Google Maps.', '_wt'),
                    'required' => 0,
                    'conditional_logic' => 0,
                    'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                    'rows' => 4,
                ),
            ),
            'location' => array(
                array(
                    array(
                        'param' => 'page_template',
                        'operator' => '==',
                        'value' => 'page-contacto.php',
                    ),
                ),
                array(
                    array(
                        'param' => 'page',
                        'operator' => '==',
                        'value' => '256',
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
    });
endif;