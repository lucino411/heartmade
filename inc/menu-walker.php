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

        // Check if this menu item is a product category with subcategories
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

        $is_product_category = ($category_id > 0) && $has_subcategories;

        $output .= '<a href="' . esc_url($item->url) . '" class="mega-menu-trigger relative flex items-center justify-center border-b-[3px] pb-[13px] pt-4 ' . $active_class . '"';
        if ($is_product_category) {
            $output .= ' data-mega-menu="' . esc_attr($item->ID) . '" data-category-id="' . esc_attr($category_id) . '"';
        }
        $output .= '>';
        $output .= '<p class="text-sm font-bold leading-normal tracking-[0.015em]">' . esc_html($item->title) . '</p>';

        if ($is_product_category) {
            $output .= wt_get_icon('expand_more', 'text-xs ml-1 opacity-10 transition-opacity');
            $output .= '</a>';

            // Generate mega menu content inline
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
