<?php
/**
 * Register ACF fields for Products
 *
 * @package _wt
 */

if (function_exists('acf_add_local_field_group')):

    /**
     * "Novedades Poster" field group.
     *
     * Adds a dedicated poster image to products that should appear
     * in the "Novedades" front-page section. This image is ONLY used
     * in that section; the regular product thumbnail is used everywhere else.
     */
    acf_add_local_field_group(array(
        'key' => 'group_product_novedades',
        'title' => __('Novedades Section', '_wt'),
        'fields' => array(
            array(
                'key' => 'field_novedades_poster',
                'label' => __('Novedades Poster Vertical (Izquierda)', '_wt'),
                'name' => 'novedades_poster',
                'type' => 'image',
                'instructions' => __('Upload a special poster image for this product to appear in the "Novedades" section on the homepage. If left empty, this product will NOT appear in that section. This image does NOT replace the regular product thumbnail.', '_wt'),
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
                'key' => 'field_novedades_video_vertical',
                'label' => __('Video Vertical (Izquierda - Opcional)', '_wt'),
                'name' => 'novedades_video_vertical',
                'type' => 'file',
                'instructions' => __('Sube un video MP4 para usar de fondo en lugar de la imagen.', '_wt'),
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                'return_format' => 'url',
                'library' => 'all',
                'mime_types' => 'mp4',
            ),
            array(
                'key' => 'field_novedades_poster_horizontal',
                'label' => __('Novedades Poster Apaisado (Derecha)', '_wt'),
                'name' => 'novedades_poster_horizontal',
                'type' => 'image',
                'instructions' => __('Upload the landscape image for the right side of the Novedades section.', '_wt'),
                'return_format' => 'url',
            ),
            array(
                'key' => 'field_novedades_promo_title',
                'label' => __('Título Promocional', '_wt'),
                'name' => 'novedades_promo_title',
                'type' => 'text',
                'default_value' => 'Promoción Irresistible',
            ),
            array(
                'key' => 'field_novedades_promo_desc',
                'label' => __('Descripción Promocional', '_wt'),
                'name' => 'novedades_promo_desc',
                'type' => 'textarea',
            ),
            array(
                'key' => 'field_novedades_promo_btn_text',
                'label' => __('Texto del Botón Promocional', '_wt'),
                'name' => 'novedades_promo_btn_text',
                'type' => 'text',
                'default_value' => 'Pedir la tuya ahora',
            ),
            array(
                'key' => 'field_thumbnail_bg_color',
                'label' => __('Color de fondo de miniatura', '_wt'),
                'name' => 'thumbnail_bg_color',
                'type' => 'color_picker',
                'instructions' => __('Selecciona el color de fondo para la miniatura del producto. Dejar en blanco para usar el color por defecto (#eff0ef).', '_wt'),
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array('width' => '', 'class' => '', 'id' => ''),
                'default_value' => '#eff0ef',
                'enable_opacity' => 0,
                'return_format' => 'value',
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'product',
                ),
            ),
        ),
        'menu_order' => 5,
        'position' => 'side',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => '',
        'show_in_rest' => 0,
    ));

endif;
