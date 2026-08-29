<?php
/**
 * Empty cart page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart-empty.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.0.1
 */

defined('ABSPATH') || exit;
?>

<div class="min-h-screen pt-16 flex items-center justify-center px-4">
    <div class="max-w-xl w-full text-center">
        <!-- Empty Cart Illustration/Icon Section -->
        <div class="mb-8 flex justify-center">
            <div class="relative w-64 h-64 flex items-center justify-center">
                <!-- Decorative Soft Background -->
                <div class="absolute inset-0 bg-primary/5 rounded-full scale-75 blur-3xl"></div>
                <!-- Icon Layer -->
                <div class="relative flex flex-col items-center">
                    <div class="bg-slate-50 dark:bg-slate-800 w-32 h-32 rounded-full flex items-center justify-center shadow-sm mb-4 border border-slate-100 dark:border-slate-700">
                        <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-7xl font-light">shopping_bag</span>
                    </div>
                    <div class="absolute -bottom-2 -right-2 bg-white dark:bg-background-dark p-2 rounded-full shadow-lg border border-slate-50 dark:border-slate-800">
                        <span class="material-symbols-outlined text-primary text-3xl">add_shopping_cart</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message Section -->
        <div class="space-y-4">
            <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">
                <?php esc_html_e('Tu carrito está actualmente vacío', 'woocommerce'); ?>
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-lg max-w-sm mx-auto leading-relaxed">
                <?php esc_html_e('Parece que aún no has seleccionado ninguna pieza de nuestra colección exclusiva. ¡Explora nuestras novedades!', 'woocommerce'); ?>
            </p>
        </div>

        <!-- CTA Button -->
        <div class="mt-10">
            <a class="inline-flex items-center justify-center px-8 py-3.5 text-base font-semibold text-white bg-primary hover:bg-primary/90 rounded-lg shadow-lg shadow-primary/20 transition-all active:scale-95" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">
                <?php esc_html_e('Volver a la tienda', 'woocommerce'); ?>
                <span class="material-symbols-outlined ml-2 text-xl">arrow_right_alt</span>
            </a>
        </div>

        <!-- Quick Suggestions Section -->
        <?php
        $recommended_products = array();

        // Check for viewed products in cookies
        $viewed_products = isset($_COOKIE['wt_viewed_products']) ? explode(',', $_COOKIE['wt_viewed_products']) : array();
        $viewed_products = array_filter(array_map('intval', $viewed_products));

        $viewed_count = count($viewed_products);

        if ($viewed_count > 0) {
            // Get viewed products (most recent first)
            $viewed_products = array_reverse($viewed_products);
            
            // Get as many viewed products as available (max 4)
            $viewed_to_show = array_slice($viewed_products, 0, 4);
            
            $recommended_products = wc_get_products(array(
                'limit' => 4,
                'status' => 'publish',
                'include' => $viewed_to_show,
            ));

            // Use all viewed IDs (including ones that may not exist anymore) to avoid duplicates
            $viewed_product_ids = $viewed_to_show;
            $current_count = count($recommended_products);
            
            if ($current_count < 4) {
                $bestsellers_query = new WP_Query(array(
                    'post_type' => 'product',
                    'posts_per_page' => 8,
                    'post_status' => 'publish',
                    'post__not_in' => $viewed_product_ids,
                    'meta_key' => 'total_sales',
                    'orderby' => 'meta_value_num',
                    'order' => 'DESC',
                    'no_found_rows' => true,
                    'fields' => 'ids',
                ));
                
                // Add best sellers that are not already in viewed products
                foreach ($bestsellers_query->posts as $bestseller_id) {
                    if ($current_count >= 4) break;
                    $bestseller_product = wc_get_product($bestseller_id);
                    if ($bestseller_product) {
                        $recommended_products[] = $bestseller_product;
                        $current_count++;
                    }
                }
            }
        } else {
            // If no viewed products, get best selling products for new users
            $bestsellers_query = new WP_Query(array(
                'post_type' => 'product',
                'posts_per_page' => 4,
                'post_status' => 'publish',
                'meta_key' => 'total_sales',
                'orderby' => 'meta_value_num',
                'order' => 'DESC',
                'no_found_rows' => true,
            ));
            
            $recommended_products = array();
            foreach ($bestsellers_query->posts as $bestseller_id) {
                $bestseller_product = wc_get_product($bestseller_id);
                if ($bestseller_product) {
                    $recommended_products[] = $bestseller_product;
                }
            }
        }

        if (!empty($recommended_products)) :
        ?>
        <div class="mt-20 border-t border-slate-100 dark:border-slate-800 pt-10">
            <h3 class="text-sm font-semibold text-slate-400 uppercase tracking-widest mb-8">
                <?php esc_html_e('Recomendados para ti', 'woocommerce'); ?>
            </h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-6">
                <?php foreach ($recommended_products as $product) : 
                    $thumbnail_bg_color = get_post_meta($product->get_id(), 'thumbnail_bg_color', true);
                    $bg_color_style = $thumbnail_bg_color ? 'background-color: ' . esc_attr($thumbnail_bg_color) . ';' : 'background-color: #eff0ef;';
                ?>
                <a href="<?php echo esc_url(get_permalink($product->get_id())); ?>" class="group cursor-pointer">
                    <div class="aspect-square rounded-lg dark:bg-slate-800 overflow-hidden mb-3 flex items-center justify-center" style="<?php echo $bg_color_style; ?>">
                        <?php echo $product->get_image('medium', array('class' => 'w-full h-full object-contain group-hover:scale-110 transition-transform duration-500')); ?>
                    </div>
                    <div class="text-left">
                        <?php
                        $categories = $product->get_category_ids();
                        if (!empty($categories)) {
                            $category = get_term($categories[0], 'product_cat');
                            if ($category) {
                                echo '<p class="text-xs text-slate-400">' . esc_html($category->name) . '</p>';
                            }
                        }
                        ?>
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300 line-clamp-2">
                            <?php echo esc_html(ucwords(mb_strtolower($product->get_name()))); ?>
                        </p>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
