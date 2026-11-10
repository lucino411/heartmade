<?php
/**
 * The Template for displaying product category archives
 *
 * @package _wt
 */

defined('ABSPATH') || exit;

get_header('shop');

$queried_object = get_queried_object();
$category_name = $queried_object->name ?? '';
$category_id = $queried_object->term_id ?? 0;
$category_parent = $queried_object->parent ?? 0;
$category_level = 0;
$filter_parent_id = 0;

if ($category_id) {
    $ancestors = get_ancestors($category_id, 'product_cat');
    $category_level = count($ancestors) + 1;

    if ($category_level === 1) {
        $filter_parent_id = $category_id;
    } elseif ($category_level >= 2) {
        // At level 2 or higher, we want to maintain the level 2 category as the root
        // to show consistent subcategories (level 3) across the branch
        $filter_parent_id = ($category_level === 2) ? $category_id : $ancestors[0];
    }
}

$show_taxonomy_filters = ($category_level >= 1);
?>

<main
    class="<?php echo WC()->cart->is_empty() ? 'max-w-[1504px]' : 'max-w-[1800px]'; ?> mx-auto px-10 py-8 w-full transition-all duration-300">

    <!-- Breadcrumbs -->
    <div id="shop-breadcrumbs">
        <nav class="flex items-center gap-2 mb-8">
            <?php woocommerce_breadcrumb(array(
                'delimiter' => wt_get_icon('chevron_right', 'text-slate-400 text-xs'),
                'wrap_before' => '',
                'wrap_after' => '',
                'before' => '<span class="text-slate-500 dark:text-slate-400 text-sm font-medium hover:text-primary transition-colors">',
                'after' => '</span>',
                'home' => _x('Home', 'breadcrumb', 'woocommerce'),
            )); ?>
        </nav>
    </div>

    <div class="flex flex-row gap-10" style="display: flex !important;">

        <!-- Sidebar Filters -->
        <?php
        set_query_var('show_taxonomy_filters', $show_taxonomy_filters);
        set_query_var('filter_parent_id', $filter_parent_id);
        set_query_var('current_category_id', $category_id);
        get_template_part('template-parts/shop/sidebar-taxonomy');
        ?>

        <!-- Product Listing -->
        <section class="flex-1" id="shop-content-wrapper">

            <!-- Category Title -->
            <div class="mb-10">
                <h1
                    class="text-3xl md:text-5xl font-extrabold dark:text-white uppercase text-on-surface leading-none letter-spacing-[-0.05em]">
                    <?php
                    if (!empty($_GET['f_cat'])) {
                        $f_cat_slugs = (array) $_GET['f_cat'];
                        $f_cat_names = array();
                        foreach ($f_cat_slugs as $slug) {
                            $term = get_term_by('slug', sanitize_title($slug), 'product_cat');
                            if ($term) {
                                $f_cat_names[] = $term->name;
                            }
                        }
                        echo esc_html(!empty($f_cat_names) ? implode(', ', $f_cat_names) : $category_name);
                    } else {
                        echo esc_html($category_name);
                    }
                    ?>
                </h1>
                <?php
                $category_description = term_description();
                if ($category_description): ?>
                    <p class="text-[#4c739a] dark:text-slate-400 mt-4 max-w-lg text-sm md:text-base">
                        <?php echo wp_kses_post($category_description); ?>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Toolbar -->
            <div class="flex items-center justify-between mb-8 pb-4 border-b border-[#e7edf3] dark:border-slate-800">
                <div class="woocommerce-result-count-wrapper">
                    <?php
                    $paged = max(1, $GLOBALS['wp_query']->get('paged'));
                    $per_page = $GLOBALS['wp_query']->get('posts_per_page');
                    $total = $GLOBALS['wp_query']->found_posts;
                    $first = ($per_page * ($paged - 1)) + 1;
                    $last = min($total, $per_page * $paged);

                    if ($total <= $per_page) {
                        printf(__('<p class="text-sm text-[#4c739a] dark:text-slate-400">Showing all <span class="font-bold text-[#0d141b] dark:text-white">%d</span> products</p>', '_wt'), $total);
                    } else {
                        printf(__('<p class="text-sm text-[#4c739a] dark:text-slate-400">Showing <span class="font-bold text-[#0d141b] dark:text-white">%d–%d</span> of <span class="font-bold text-[#0d141b] dark:text-white">%d</span> products</p>', '_wt'), $first, $last, $total);
                    }
                    ?>
                </div>

                <div class="flex items-center gap-6">
                    <div class="flex items-center gap-2">
                        <span
                            class="text-sm text-[#4c739a] dark:text-slate-400"><?php esc_html_e('Sort by:', '_wt'); ?></span>
                        <form class="woocommerce-ordering !m-0" method="get">
                            <select name="orderby"
                                class="border-none bg-transparent text-sm font-bold focus:ring-0 cursor-pointer text-[#0d141b] dark:text-white">
                                <?php
                                $catalog_orderby_options = apply_filters('woocommerce_catalog_orderby', array());
                                $orderby = isset($_GET['orderby']) ? wc_clean(wp_unslash($_GET['orderby'])) : 'menu_order';

                                foreach ($catalog_orderby_options as $id => $name): ?>
                                    <option value="<?php echo esc_attr($id); ?>" <?php selected($orderby, $id); ?>>
                                        <?php echo esc_html($name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="paged" value="1" />
                            <?php wc_query_string_form_fields(null, array('orderby', 'submit', 'paged', 'product-page')); ?>
                        </form>
                    </div>
                </div>
            </div>

            <?php
            if (woocommerce_product_loop()) {
                ?>
                <div id="products-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-12">
                    <?php

                    if (wc_get_loop_prop('total')) {
                        while (have_posts()) {
                            the_post();

                            /**
                             * Hook: woocommerce_shop_loop.
                             */
                            do_action('woocommerce_shop_loop');

                            wc_get_template_part('content', 'product');
                        }
                    }

                    ?>
                </div>
                <?php

                /**
                 * Hook: woocommerce_after_shop_loop.
                 *
                 * @hooked woocommerce_pagination - 10
                 */
                ?>
                <div class="mt-16 flex justify-center custom-pagination">
                    <?php
                    $args = array(
                        'base' => esc_url_raw(str_replace(999999999, '%#%', remove_query_arg('add-to-cart', get_pagenum_link(999999999, false)))),
                        'format' => '',
                        'add_args' => false,
                        'current' => max(1, get_query_var('paged')),
                        'total' => $GLOBALS['wp_query']->max_num_pages,
                        'prev_text' => wt_get_icon('chevron_left', ''),
                        'next_text' => wt_get_icon('chevron_right', ''),
                        'type' => 'array',
                        'end_size' => 1,
                        'mid_size' => 2,
                    );

                    $pages = paginate_links($args);

                    if (is_array($pages)) {
                        echo '<nav class="flex items-center gap-2">';
                        foreach ($pages as $page) {
                            // Convert standard links to our styled buttons
                            if (strpos($page, 'current') !== false) {
                                echo str_replace('page-numbers current', 'w-10 h-10 rounded-lg flex items-center justify-center bg-primary text-white font-bold text-sm', $page);
                            } elseif (strpos($page, 'dots') !== false) {
                                echo '<span class="px-2 text-slate-400">...</span>';
                            } else {
                                echo str_replace('page-numbers', 'w-10 h-10 rounded-lg flex items-center justify-center hover:bg-[#e7edf3] dark:hover:bg-slate-800 transition-colors font-medium text-sm', $page);
                            }
                        }
                        echo '</nav>';
                    }
                    ?>
                </div>
                <?php
            } else {
                /**
                 * Hook: woocommerce_no_products_found.
                 *
                 * @hooked wc_no_products_found - 10
                 */
                do_action('woocommerce_no_products_found');
            }
            ?>
        </section>

        <?php
        $side_count = function_exists('wt_get_persistent_cart_count') ? wt_get_persistent_cart_count() : (!WC()->cart->is_empty() ? WC()->cart->get_cart_contents_count() : 0);
        ?>
        <aside
            class="flex-shrink-0 border-l border-[#e7edf3] dark:border-slate-800 bg-white dark:bg-background-dark w-full lg:w-40 sticky top-20 h-fit <?php echo ($side_count === 0) ? 'hidden' : ''; ?>"
            id="persistent-cart">
            <div id="side-cart-wrapper">
                <?php echo wt_render_side_cart(); ?>
            </div>
            <div id="side-cart-status" class="hidden"
                data-items-count="<?php echo $side_count; ?>"></div>
        </aside>
    </div>
</main>

<?php
get_footer('shop');
