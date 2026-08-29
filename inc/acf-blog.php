<?php
/**
 * Register ACF fields for Blog posts
 *
 * @package _wt
 */

if (function_exists('acf_add_local_field_group')):

    /**
     * "Blog - Imagen Principal" field group.
     *
     * Adds a principal image to blog posts that appears in the
     * single-blog.php header. If left empty, the featured
     * image will be used as fallback.
     */
    acf_add_local_field_group(array(
        'key' => 'group_blog_principal_image',
        'title' => __('Imagen Principal del Blog', '_wt'),
        'fields' => array(
            array(
                'key' => 'field_principal_image',
                'label' => __('Imagen principal', '_wt'),
                'name' => 'principal_image',
                'type' => 'image',
                'instructions' => __('Tamaño sugerido: 1920 × 716 px. Esta imagen aparece en el header de la noticia. Si se deja vacía, se usará la imagen destacada.', '_wt'),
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
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'blog',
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