<?php
/**
 * Custom Menu Walker for the navigation to match the provided design.
 */
class Minimal_Menu_Walker extends Walker_Nav_Menu
{
    function start_el(&$output, $item, $depth = 0, $args = null, $id = 0)
    {
        $classes = empty($item->classes) ? array() : (array) $item->classes;

        $active_classes = array('current-menu-item', 'current-menu-parent', 'current-menu-ancestor', 'current_page_item', 'current_page_parent', 'current_page_ancestor', 'current-product-ancestor', 'current-product_cat-ancestor');
        $is_active = !empty(array_intersect($active_classes, $classes));
        
        // Custom active state logic for WooCommerce categories and products
        if (!$is_active) {
            $current_url = home_url($_SERVER['REQUEST_URI']);
            if (!empty($item->url) && untrailingslashit($current_url) === untrailingslashit($item->url)) {
                $is_active = true;
            } elseif (function_exists('is_product') && is_product()) {
                $current_product_id = get_queried_object_id();
                // If the menu item is the exact product being viewed
                if (!empty($item->object_id) && $item->object === 'product' && $current_product_id == $item->object_id) {
                    $is_active = true;
                }
                // If the menu item is a category, check if product belongs to it
                elseif (!empty($item->url)) {
                    $product_cats = wp_get_post_terms($current_product_id, 'product_cat');
                    if (!empty($product_cats) && !is_wp_error($product_cats)) {
                        foreach ($product_cats as $cat) {
                            $cat_link = get_term_link($cat);
                            if (!is_wp_error($cat_link) && untrailingslashit($cat_link) === untrailingslashit($item->url)) {
                                $is_active = true;
                                break;
                            }
                        }
                    }
                }
            } elseif (function_exists('is_product_category') && is_product_category()) {
                $queried_object = get_queried_object();
                if ($queried_object && isset($queried_object->term_id) && !empty($item->url)) {
                    $cat_link = get_term_link($queried_object);
                    if (!is_wp_error($cat_link) && untrailingslashit($cat_link) === untrailingslashit($item->url)) {
                        $is_active = true;
                    }
                }
            }
        }

        $active_class = $is_active
            ? 'border-b-primary text-primary'
            : 'border-b-transparent text-[#4c739a] dark:text-slate-400 hover:text-primary hover:border-b-primary';

        // Check if this menu item is a Boutique Megamenu ("Selección Dulce", etc.)
        $title_clean = remove_accents(mb_strtolower($item->title, 'UTF-8'));
        $is_boutique_megamenu = (
            strpos($title_clean, 'seleccion dulce') !== false ||
            strpos($title_clean, 'seleccion') !== false ||
            strpos($title_clean, 'creaciones') !== false ||
            strpos($title_clean, 'carta dulce') !== false ||
            in_array('mega-menu', $classes) ||
            in_array('boutique-menu', $classes)
        );

        // Check if this menu item is a product category with subcategories (Luxe fallback)
        $category_id = 0;
        $has_subcategories = false;

        // Check if item is a product_cat
        if (!empty($item->object) && $item->object === 'product_cat') {
            $category_id = intval($item->object_id);
        }
        // Try to find by title if not object
        elseif (!empty($item->title)) {
            $cats = get_terms(array(
                'taxonomy' => 'product_cat',
                'name' => $item->title,
                'hide_empty' => false,
            ));
            if (!empty($cats) && !is_wp_error($cats)) {
                $category_id = intval($cats[0]->term_id);
            }
        }

        // Check for subcategories
        if ($category_id > 0) {
            $subcats = get_terms(array(
                'taxonomy' => 'product_cat',
                'hide_empty' => true,
                'parent' => $category_id,
            ));
            $has_subcategories = !empty($subcats) && !is_wp_error($subcats);
        }

        $is_category_megamenu = ($category_id > 0) && $has_subcategories;
        $has_megamenu = $is_boutique_megamenu || $is_category_megamenu;

        $output .= '<a href="' . esc_url($item->url) . '" class="mega-menu-trigger relative flex items-center justify-center border-b-[3px] pb-[13px] pt-4 ' . $active_class . '"';
        if ($has_megamenu) {
            $output .= ' data-mega-menu="' . esc_attr($item->ID) . '"';
            if ($category_id > 0) {
                $output .= ' data-category-id="' . esc_attr($category_id) . '"';
            }
        }
        $output .= '>';
        $output .= '<p class="text-sm font-bold leading-normal tracking-[0.015em]">' . esc_html($item->title) . '</p>';

        if ($has_megamenu) {
            $output .= wt_get_icon('expand_more', 'text-xs ml-1.5 opacity-60 group-hover:opacity-100 transition-opacity');
            $output .= '</a>';

            $shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');

            if ($is_boutique_megamenu) {
                // Pre-fetch categories and their products for dynamic 3-column interaction
                $uncategorized = get_term_by('slug', 'uncategorized', 'product_cat');
                $exclude_cats = $uncategorized ? array($uncategorized->term_id) : array();
                $menu_cats = get_terms(array(
                    'taxonomy'   => 'product_cat',
                    'hide_empty' => true,
                    'parent'     => 0,
                    'exclude'    => $exclude_cats,
                    'number'     => 6,
                ));

                // Preload category data: products and promo images
                $categories_data = array();
                if (!empty($menu_cats) && !is_wp_error($menu_cats)) {
                    foreach ($menu_cats as $cat) {
                        $p_query = new WP_Query(array(
                            'post_type'      => 'product',
                            'post_status'    => 'publish',
                            'posts_per_page' => 3,
                            'tax_query'      => array(
                                array(
                                    'taxonomy'         => 'product_cat',
                                    'field'            => 'term_id',
                                    'terms'            => $cat->term_id,
                                    'include_children' => true,
                                ),
                            ),
                        ));

                        $cat_products = array();
                        $first_prod_img = '';
                        if ($p_query->have_posts()) {
                            while ($p_query->have_posts()) {
                                $p_query->the_post();
                                $prod_id = get_the_ID();
                                $prod_obj = wc_get_product($prod_id);
                                if (!$prod_obj) continue;

                                $prod_thumb = wp_get_attachment_image_url($prod_obj->get_image_id(), 'thumbnail') ?: (function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src() : '');
                                $prod_large = wp_get_attachment_image_url($prod_obj->get_image_id(), 'large');

                                if (empty($first_prod_img) && !empty($prod_large)) {
                                    $first_prod_img = $prod_large;
                                }

                                $cat_products[] = array(
                                    'id'         => $prod_id,
                                    'title'      => get_the_title(),
                                    'url'        => get_permalink($prod_id),
                                    'price_html' => $prod_obj->get_price_html(),
                                    'thumb'      => $prod_thumb,
                                );
                            }
                            wp_reset_postdata();
                        }

                        // Determine Lead / Promo Image for Column 3
                        $cat_thumb_id = get_term_meta($cat->term_id, 'thumbnail_id', true);
                        $cat_img = $cat_thumb_id ? wp_get_attachment_image_url($cat_thumb_id, 'large') : '';
                        if (empty($cat_img)) {
                            $acf_megamenu_img = function_exists('get_field') ? get_field('megamenu_image', 'product_cat_' . $cat->term_id) : '';
                            $cat_img = $acf_megamenu_img ?: $first_prod_img;
                        }
                        if (empty($cat_img)) {
                            $cat_img = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src() : '';
                        }

                        $categories_data[] = array(
                            'term_id'     => $cat->term_id,
                            'name'        => $cat->name,
                            'count'       => $cat->count,
                            'url'         => get_term_link($cat),
                            'description' => $cat->description ?: __('Recetas artesanales preparadas con ingredientes seleccionados y amor por los detalles.', '_wt'),
                            'products'    => $cat_products,
                            'image'       => $cat_img,
                        );
                    }
                }

                // Render Megamenu Container (Floating Card Style)
                $output .= '<div class="mega-menu-content absolute top-[calc(100%+18px)] left-0 right-0 mx-auto w-[95%] max-w-[1180px] bg-surface-container-lowest dark:bg-slate-900 shadow-[0_25px_60px_-15px_rgba(74,74,74,0.22)] border border-outline-variant/30 dark:border-slate-800 rounded-3xl overflow-hidden z-[150] before:content-[\'\'] before:absolute before:-top-6 before:left-0 before:w-full before:h-6" data-menu-id="' . esc_attr($item->ID) . '">';
                $output .= '<div class="w-full px-8 lg:px-10 pt-8 pb-6 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">';

                // Column 1: Categorías de la Tienda (col-span-4)
                $output .= '<div class="lg:col-span-4 flex flex-col justify-between border-b lg:border-b-0 lg:border-r border-outline-variant/20 dark:border-slate-800 pb-6 lg:pb-0 lg:pr-8">';
                $output .= '<div>';
                $output .= '<div class="flex items-center gap-2 mb-4">';
                $output .= wt_get_icon('favorite', 'text-primary text-sm');
                $output .= '<span class="text-[11px] font-black uppercase tracking-[0.2em] text-primary">' . esc_html__('Nuestras Categorías', '_wt') . '</span>';
                $output .= '</div>';
                $output .= '<div class="space-y-1">';

                if (!empty($categories_data)) {
                    foreach ($categories_data as $idx => $cdata) {
                        $is_first = ($idx === 0);
                        $active_tab_cls = $is_first
                            ? 'active border-l-[3px] border-primary bg-primary/[0.07] text-primary font-bold dark:bg-primary/20 pl-3.5'
                            : 'text-on-surface/80 dark:text-slate-200 hover:text-primary hover:bg-surface-container-low/80 border-l-[3px] border-transparent pl-3.5';
                        $arrow_cls = $is_first ? '' : 'opacity-0 -translate-x-1';

                        $output .= '<a href="' . esc_url($cdata['url']) . '" class="megamenu-category-tab flex items-center justify-between py-2.5 pr-3 rounded-r-xl group/tab transition-all duration-150 ' . $active_tab_cls . '" data-cat-target="cat-' . esc_attr($cdata['term_id']) . '">';
                        $output .= '<div class="flex items-center gap-2.5 min-w-0">';
                        $output .= '<span class="text-sm truncate group-hover/tab:text-primary transition-colors font-medium">' . esc_html($cdata['name']) . '</span>';
                        if ($cdata['count'] > 0) {
                            $output .= '<span class="text-[11px] px-2 py-0.5 rounded-full bg-surface-container text-secondary group-hover/tab:bg-primary/10 group-hover/tab:text-primary transition-colors font-medium">' . esc_html($cdata['count']) . '</span>';
                        }
                        $output .= '</div>';
                        $output .= '<span class="megamenu-tab-arrow text-primary transition-all duration-200 ' . $arrow_cls . ' group-hover/tab:opacity-100 group-hover/tab:translate-x-0">';
                        $output .= wt_get_icon('chevron_right', 'text-sm');
                        $output .= '</span>';
                        $output .= '</a>';
                    }
                }

                $output .= '</div>';
                $output .= '</div>';
                $output .= '<div class="pt-5 border-t border-outline-variant/20 dark:border-slate-800 mt-4">';
                $output .= '<a href="' . esc_url($shop_url) . '" class="inline-flex items-center gap-2 text-xs font-bold text-primary hover:gap-3 transition-all">';
                $output .= '<span>' . esc_html__('Ver todas las categorías', '_wt') . '</span>';
                $output .= wt_get_icon('arrow_forward', 'text-xs');
                $output .= '</a>';
                $output .= '</div>';
                $output .= '</div>';

                // Column 2: Productos de la Categoría Activa (col-span-4)
                $output .= '<div class="lg:col-span-4 flex flex-col justify-between border-b lg:border-b-0 lg:border-r border-outline-variant/20 dark:border-slate-800 pb-6 lg:pb-0 lg:pr-8">';
                $output .= '<div>';

                if (!empty($categories_data)) {
                    foreach ($categories_data as $idx => $cdata) {
                        $is_first = ($idx === 0);
                        $panel_hide = $is_first ? 'megamenu-panel-enter' : 'hidden';

                        $output .= '<div class="megamenu-products-panel ' . $panel_hide . '" data-cat-panel="cat-' . esc_attr($cdata['term_id']) . '">';
                        $output .= '<div class="flex items-center justify-between mb-4">';
                        $output .= '<div class="flex items-center gap-2">';
                        $output .= wt_get_icon('package', 'text-primary text-sm');
                        $output .= '<span class="text-[11px] font-black uppercase tracking-[0.2em] text-primary">' . esc_html($cdata['name']) . '</span>';
                        $output .= '</div>';
                        $output .= '<a href="' . esc_url($cdata['url']) . '" class="text-[11px] font-bold text-primary hover:underline transition-colors flex items-center gap-1">';
                        $output .= '<span>' . esc_html__('Ver todos', '_wt') . '</span>';
                        $output .= wt_get_icon('arrow_forward', 'text-[10px]');
                        $output .= '</a>';
                        $output .= '</div>';

                        $output .= '<div class="space-y-2">';
                        if (!empty($cdata['products'])) {
                            foreach ($cdata['products'] as $prod) {
                                $output .= '<a href="' . esc_url($prod['url']) . '" class="flex items-center gap-3.5 p-2 rounded-xl hover:bg-surface-container-low/80 dark:hover:bg-slate-800/60 group/p transition-colors border border-transparent hover:border-outline-variant/20">';
                                $output .= '<div class="size-[58px] rounded-xl bg-center bg-cover flex-shrink-0 shadow-xs border border-outline-variant/30 bg-surface-container-low group-hover/p:scale-105 transition-transform duration-300" style="background-image: url(\'' . esc_url($prod['thumb']) . '\');"></div>';
                                $output .= '<div class="flex-1 min-w-0">';
                                $output .= '<h4 class="text-sm font-semibold text-on-surface dark:text-white truncate group-hover/p:text-primary transition-colors">' . esc_html($prod['title']) . '</h4>';
                                $output .= '<p class="text-xs text-primary font-bold mt-1">' . $prod['price_html'] . '</p>';
                                $output .= '</div>';
                                $output .= '<span class="text-secondary/40 group-hover/p:text-primary group-hover/p:translate-x-0.5 transition-all text-xs mr-1">';
                                $output .= wt_get_icon('chevron_right', 'text-xs');
                                $output .= '</span>';
                                $output .= '</a>';
                            }
                        } else {
                            $output .= '<div class="py-10 text-center flex flex-col items-center justify-center gap-2">';
                            $output .= wt_get_icon('favorite', 'text-secondary/30 text-xl');
                            $output .= '<p class="text-xs text-secondary/70 dark:text-slate-400 italic">' . esc_html__('Próximamente más delicias en esta categoría.', '_wt') . '</p>';
                            $output .= '</div>';
                        }
                        $output .= '</div>'; // end space-y-2

                        $output .= '<div class="pt-4 border-t border-outline-variant/20 dark:border-slate-800 mt-3">';
                        $output .= '<a href="' . esc_url($cdata['url']) . '" class="inline-flex items-center gap-2 text-xs font-bold text-primary hover:gap-3 transition-all">';
                        $output .= '<span>' . sprintf(esc_html__('Explorar %s', '_wt'), esc_html($cdata['name'])) . '</span>';
                        $output .= wt_get_icon('arrow_forward', 'text-xs');
                        $output .= '</a>';
                        $output .= '</div>';

                        $output .= '</div>'; // end megamenu-products-panel
                    }
                }

                $output .= '</div>';
                $output .= '</div>';

                // Column 3: Tarjeta Visual Dinámica de la Categoría Activa (col-span-4)
                $output .= '<div class="lg:col-span-4 flex flex-col justify-center">';

                if (!empty($categories_data)) {
                    foreach ($categories_data as $idx => $cdata) {
                        $is_first = ($idx === 0);
                        $card_hide = $is_first ? 'megamenu-panel-enter' : 'hidden';

                        $output .= '<div class="megamenu-card-panel h-full flex flex-col justify-center ' . $card_hide . '" data-cat-card="cat-' . esc_attr($cdata['term_id']) . '">';
                        $output .= '<a href="' . esc_url($cdata['url']) . '" class="relative rounded-2xl overflow-hidden bg-on-surface text-white p-7 flex flex-col justify-end min-h-[270px] lg:min-h-[290px] group/card shadow-sm border border-outline-variant/20 block">';
                        $output .= '<div class="absolute inset-0 bg-cover bg-center transition-transform duration-700 ease-out group-hover/card:scale-105" style="background-image: url(\'' . esc_url($cdata['image']) . '\');"></div>';
                        $output .= '<div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/35 to-black/5"></div>';
                        $output .= '<div class="relative z-10">';
                        $output .= '<span class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#ffdad8] mb-1.5 block">' . esc_html__('Colección Especial', '_wt') . '</span>';
                        $output .= '<h3 class="text-xl font-headline font-bold uppercase tracking-tight text-white mb-1.5 leading-tight group-hover/card:text-[#ffdad8] transition-colors">' . esc_html($cdata['name']) . '</h3>';
                        $output .= '<p class="text-xs text-white/85 line-clamp-2 font-normal leading-relaxed">' . esc_html(wp_strip_all_tags($cdata['description'])) . '</p>';
                        $output .= '</div>'; // end relative z-10
                        $output .= '</a>'; // end relative rounded-2xl
                        $output .= '</div>'; // end megamenu-card-panel
                    }
                }

                $output .= '</div>'; // end col-span-4

                $output .= '</div>'; // end grid

                // Bottom Callout Bar (Estilo Blasting Experts)
                $whatsapp_number = get_theme_mod('whatsapp_number', '');
                $clean_wa_number = preg_replace('/[^0-9]/', '', $whatsapp_number);
                $wa_url = !empty($clean_wa_number) ? 'https://wa.me/' . $clean_wa_number . '?text=' . rawurlencode(__('Hola! Quisiera cotizar una torta personalizada.', '_wt')) : home_url('/contacto/');

                $output .= '<div class="px-8 lg:px-10 pb-5">';
                $output .= '<div class="px-6 py-4 bg-surface-container-low dark:bg-slate-800/60 rounded-2xl flex flex-col sm:flex-row items-center justify-between gap-4 border border-outline-variant/25">';
                $output .= '<div class="flex items-center gap-3.5">';
                $output .= '<div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center flex-shrink-0">';
                $output .= wt_get_icon('favorite', 'text-lg');
                $output .= '</div>';
                $output .= '<div>';
                $output .= '<p class="text-xs font-bold text-on-surface dark:text-white">' . esc_html__('¿Deseas una torta personalizada o para un evento especial?', '_wt') . '</p>';
                $output .= '<p class="text-[11px] text-secondary dark:text-slate-400 mt-0.5">' . esc_html__('Diseñamos recetas artesanales exclusivas con amor por cada detalle para tu celebración.', '_wt') . '</p>';
                $output .= '</div>';
                $output .= '</div>';
                $output .= '<a href="' . esc_url($wa_url) . '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary hover:bg-primary-container text-white rounded-full text-xs font-bold shadow-sm hover:shadow transition-all whitespace-nowrap">';
                $output .= '<span>' . esc_html__('Cotizar Pedido Especial', '_wt') . '</span>';
                $output .= wt_get_icon('arrow_forward', 'text-xs');
                $output .= '</a>';
                $output .= '</div>';
                $output .= '</div>';

                $output .= '</div>'; // end mega-menu-content
            } else {
                // Category-specific subcategories fallback (Luxe legacy)
                $subcategories = get_terms(array(
                    'taxonomy' => 'product_cat',
                    'hide_empty' => true,
                    'parent' => $category_id,
                    'orderby' => 'menu_order',
                    'order' => 'ASC',
                ));

                if (!empty($subcategories) && !is_wp_error($subcategories)) {
                    $megamenu_image = get_field('megamenu_image', 'product_cat_' . $category_id);
                    $megamenu_label = get_field('megamenu_label', 'product_cat_' . $category_id);
                    $megamenu_title = get_field('megamenu_title', 'product_cat_' . $category_id);
                    $megamenu_cta = get_field('megamenu_cta', 'product_cat_' . $category_id);
                    $megamenu_cta_link = get_field('megamenu_cta_link', 'product_cat_' . $category_id);

                    if (empty($megamenu_cta_link)) {
                        $megamenu_cta_link = get_term_link($category_id, 'product_cat');
                    }

                    $col_span = $megamenu_image ? '8' : '12';
                    $num_cols = count($subcategories);
                    if ($num_cols > 4)
                        $num_cols = 4;
                    $col_class = 'grid-cols-' . $num_cols;

                    $output .= '<div class="mega-menu-content absolute top-full left-0 w-full bg-white dark:bg-slate-900 shadow-2xl border-t border-slate-100 dark:border-slate-800 overflow-hidden" data-menu-id="' . esc_attr($item->ID) . '">';
                    $output .= '<div class="w-full grid grid-cols-12 gap-8 px-10 py-12">';
                    $output .= '<div class="col-span-' . $col_span . ' grid ' . $col_class . ' gap-8">';

                    foreach ($subcategories as $subcat) {
                        $grandchildren = get_terms(array(
                            'taxonomy' => 'product_cat',
                            'hide_empty' => true,
                            'parent' => $subcat->term_id,
                        ));
                        $has_grandchildren = !empty($grandchildren) && !is_wp_error($grandchildren);

                        $output .= '<div>';

                        // Subcategory heading
                        $output .= '<a href="' . esc_url(get_term_link($subcat)) . '" class="block text-sm font-bold text-slate-900 dark:text-white mb-3 hover:text-primary transition-colors">';
                        $output .= esc_html($subcat->name);
                        $output .= '</a>';

                        foreach ($grandchildren as $grandchild) {
                            $output .= '<a href="' . esc_url(get_term_link($grandchild)) . '" class="block py-1 text-sm text-slate-500 dark:text-slate-400 hover:text-primary transition-colors">';
                            $output .= esc_html($grandchild->name);
                            $output .= '</a>';
                        }

                        $output .= '</div>';
                    }

                    $output .= '</div>';

                    if ($megamenu_image) {
                        $output .= '<div class="col-span-4">';
                        $output .= '<a href="' . esc_url($megamenu_cta_link) . '" class="relative block rounded-xl overflow-hidden group/promo cursor-pointer h-64">';
                        $output .= '<div class="absolute inset-0 bg-cover bg-center transition-transform duration-500 group-hover/promo:scale-105" style="background-image: url(\'' . esc_url($megamenu_image) . '\');"></div>';
                        $output .= '<div class="absolute inset-0 bg-black/30 group-hover/promo:bg-black/40 transition-colors"></div>';
                        $output .= '<div class="absolute bottom-6 left-6 right-6 text-white">';

                        if ($megamenu_label) {
                            $output .= '<p class="text-[10px] font-bold uppercase tracking-widest mb-1 opacity-80">' . esc_html($megamenu_label) . '</p>';
                        }
                        if ($megamenu_title) {
                            $output .= '<h4 class="text-xl font-black italic uppercase leading-none mb-2">' . esc_html($megamenu_title) . '</h4>';
                        }
                        if ($megamenu_cta) {
                            $output .= '<button class="text-xs font-bold underline underline-offset-4 hover:text-primary transition-colors">' . esc_html($megamenu_cta) . '</button>';
                        }

                        $output .= '</div></a></div>';
                    }

                    $output .= '</div></div>';
                }
            }

            return;
        }

        $output .= '</a>';
    }

    function end_el(&$output, $item, $depth = 0, $args = null)
    {
        $output .= "\n";
    }
}

class Mobile_Menu_Walker extends Walker_Nav_Menu
{
    function start_el(&$output, $item, $depth = 0, $args = null, $id = 0)
    {
        $output .= '<a href="' . esc_url($item->url) . '" class="flex items-center justify-between py-4 text-slate-900 dark:text-white font-bold text-2xl border-b border-slate-50 dark:border-slate-800">';
        $output .= esc_html($item->title);
        $output .= wt_get_icon('chevron_right', 'text-slate-400');
    }

    function end_el(&$output, $item, $depth = 0, $args = null)
    {
        $output .= "</a>\n";
    }
}
