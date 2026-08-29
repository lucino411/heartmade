<?php
/**
 * Register ACF fields for Product Categories
 *
 * @package _wt
 */

if (function_exists('acf_add_local_field_group')):

    acf_add_local_field_group(array(
        'key' => 'group_product_cat_megamenu',
        'title' => __('Mega Menu', '_wt'),
        'fields' => array(
            array(
                'key' => 'field_cat_megamenu_image',
                'label' => __('Imagen promocional', '_wt'),
                'name' => 'megamenu_image',
                'type' => 'image',
                'instructions' => __('Imagen que se mostrará en el mega menú de esta categoría.', '_wt'),
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                'return_format' => 'url',
                'preview_size' => 'medium',
                'library' => 'all',
                'min_width' => '',
                'min_height' => '',
                'max_width' => '',
                'max_height' => '',
            ),
            array(
                'key' => 'field_cat_megamenu_label',
                'label' => __('Etiqueta promocional', '_wt'),
                'name' => 'megamenu_label',
                'type' => 'text',
                'instructions' => __('Etiqueta pequeña que aparece sobre el título (ej: "Nueva", "Oferta").', '_wt'),
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ),
            array(
                'key' => 'field_cat_megamenu_title',
                'label' => __('Título promocional', '_wt'),
                'name' => 'megamenu_title',
                'type' => 'text',
                'instructions' => __('Título grande que aparece en la imagen promocional.', '_wt'),
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ),
            array(
                'key' => 'field_cat_megamenu_cta',
                'label' => __('Texto del botón', '_wt'),
                'name' => 'megamenu_cta',
                'type' => 'text',
                'instructions' => __('Texto del botón de llamada a la acción (ej: "Ver colección").', '_wt'),
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                'default_value' => 'Ver colección',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ),
            array(
                'key' => 'field_cat_megamenu_cta_link',
                'label' => __('Enlace del botón', '_wt'),
                'name' => 'megamenu_cta_link',
                'type' => 'text',
                'instructions' => __('URL a la que dirige el botón.', '_wt'),
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'taxonomy',
                    'operator' => '==',
                    'value' => 'product_cat',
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
