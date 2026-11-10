<?php
/**
 * The template for displaying product content in the single-product.php template
 *
 * @package WooCommerce\Templates
 * @version 3.6.0
 */

defined('ABSPATH') || exit;

global $product;

/**
 * Hook: woocommerce_before_single_product.
 *
 * @hooked woocommerce_output_all_notices - 10
 */
do_action('woocommerce_before_single_product');

if (post_password_required()) {
    echo get_the_password_form(); // WPCS: XSS ok.
    return;
}
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class('flex flex-col', $product); ?>>

    <!-- Breadcrumbs -->
    <nav class="flex flex-wrap gap-2 py-4 mb-4 items-center" aria-label="<?php esc_attr_e('Breadcrumb', 'woocommerce'); ?>">
        <a class="text-slate-500 dark:text-slate-400 text-sm font-medium leading-normal hover:text-primary transition-colors" href="<?php echo esc_url(home_url('/')); ?>">
            <?php esc_html_e('Home', 'woocommerce'); ?>
        </a>
        <span class="text-slate-400 text-sm font-medium leading-normal">/</span>
        <a class="text-slate-500 dark:text-slate-400 text-sm font-medium leading-normal hover:text-primary transition-colors" href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>">
            <?php esc_html_e('Tienda', '_wt'); ?>
        </a>
        <?php
        $breadcrumb_terms = wc_get_product_terms($product->get_id(), 'product_cat', array('orderby' => 'parent', 'order' => 'DESC'));
        if (!empty($breadcrumb_terms) && !is_wp_error($breadcrumb_terms)) {
            $main_term = $breadcrumb_terms[0];
            $ancestors = get_ancestors($main_term->term_id, 'product_cat');
            $ancestors = array_reverse($ancestors);
            foreach ($ancestors as $ancestor_id) {
                $ancestor = get_term($ancestor_id, 'product_cat');
                if ($ancestor && !is_wp_error($ancestor) && $ancestor->slug !== 'uncategorized') {
                    echo '<span class="text-slate-400 text-sm font-medium leading-normal">/</span>';
                    echo '<a class="text-slate-500 dark:text-slate-400 text-sm font-medium leading-normal hover:text-primary transition-colors" href="' . esc_url(get_term_link($ancestor)) . '">';
                    echo esc_html($ancestor->name);
                    echo '</a>';
                }
            }
            if ($main_term->slug !== 'uncategorized') {
                echo '<span class="text-slate-400 text-sm font-medium leading-normal">/</span>';
                echo '<a class="text-slate-500 dark:text-slate-400 text-sm font-medium leading-normal hover:text-primary transition-colors" href="' . esc_url(get_term_link($main_term)) . '">';
                echo esc_html($main_term->name);
                echo '</a>';
            }
        }
        ?>
        <span class="text-slate-400 text-sm font-medium leading-normal">/</span>
        <span class="text-slate-900 dark:text-white text-sm font-medium leading-normal">
            <?php echo ucwords(mb_strtolower(get_the_title(), 'UTF-8')); ?>
        </span>
    </nav>

    <?php
    // For variable products: get variations and build image map (color/finish => variation image)
    $available_variations = $product->is_type('variable') ? $product->get_available_variations() : array();
    $variations_image_map = array(); // JSON for JS: [{ attributes: {}, image: url, thumbnails: [], price: html }, ...]
    $main_image_id = $product->get_image_id();
    $default_main_url = wp_get_attachment_image_url($main_image_id ?: get_post_thumbnail_id(), 'large');

    if ($product->is_type('variable') && !empty($available_variations)) {
        foreach ($available_variations as $v) {
            $attrs = isset($v['attributes']) ? $v['attributes'] : array();
            // Normalize attribute keys to match select names (attribute_color, attribute_pa_color, etc.)
            $normalized_attrs = array();
            foreach ($attrs as $key => $value) {
                // WooCommerce uses 'attribute_pa_color' or 'attribute_color' format
                // Ensure key matches the select name format
                if (strpos($key, 'attribute_') === 0) {
                    $normalized_attrs[$key] = $value;
                } else {
                    // If key is just 'pa_color' or 'color', convert to 'attribute_pa_color' or 'attribute_color'
                    $normalized_attrs['attribute_' . $key] = $value;
                }
            }
            $img = isset($v['image']) ? $v['image'] : null;
            $thumbnails = array();
            if ($img && !empty($img['src'])) {
                $thumbnails[] = $img['src'];
            }
            if ($img && !empty($img['full_src'])) {
                $thumbnails[] = $img['full_src'];
            }

            // Get variation product to get the price, weight, dimensions
            $variation_product = wc_get_product($v['variation_id']);
            $variation_price_html = $variation_product ? $variation_product->get_price_html() : '';

            $v_weight = '';
            if (!empty($v['weight_html'])) {
                $v_weight = $v['weight_html'];
            } elseif ($variation_product && $variation_product->get_weight()) {
                $v_weight = wc_format_weight($variation_product->get_weight());
            } elseif ($product->get_weight()) {
                $v_weight = wc_format_weight($product->get_weight());
            }

            $v_dimensions = '';
            if (!empty($v['dimensions_html'])) {
                $v_dimensions = $v['dimensions_html'];
            } elseif ($variation_product && $variation_product->has_dimensions()) {
                $v_dimensions = wc_format_dimensions($variation_product->get_dimensions(false));
            } elseif ($product->has_dimensions()) {
                $v_dimensions = wc_format_dimensions($product->get_dimensions(false));
            }

            $variations_image_map[] = array(
                'attributes' => $normalized_attrs,
                'image' => $img ? (isset($img['full_src']) ? $img['full_src'] : $img['src']) : $default_main_url,
                'thumbnails' => array_values(array_unique($thumbnails)),
                'variation_id' => isset($v['variation_id']) ? (int) $v['variation_id'] : 0,
                'price' => $variation_price_html,
                'price_html' => isset($v['price_html']) ? $v['price_html'] : '',
                'description' => isset($v['variation_description']) ? $v['variation_description'] : '',
                'weight' => $v_weight,
                'dimensions' => $v_dimensions,
            );
        }
    }
    ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">
        <!-- Gallery -->
        <div class="flex flex-col gap-4 product-gallery-wrapper">
            <div class="flex-1 relative overflow-hidden rounded-xl product-image-container" id="product-image-container">
                <div class="aspect-square w-full bg-center bg-no-repeat bg-cover rounded-xl shadow-sm product-main-image"
                    data-default-image="<?php echo esc_url($default_main_url); ?>"
                    style='background-image: url("<?php echo esc_url($default_main_url); ?>");'></div>
            </div>
            <?php
            $attachment_ids = $product->get_gallery_image_ids();
            $all_images = $main_image_id ? array_merge(array($main_image_id), $attachment_ids) : $attachment_ids;

            if (!empty($all_images)):
                ?>
                <div class="grid grid-cols-6 gap-2 md:gap-3 product-thumbs">
                    <?php foreach (array_slice($all_images, 0, 6) as $index => $img_id):
                        $image_url = wp_get_attachment_url($img_id);
                        $is_main = $index === 0;
                        ?>
                        <div class="aspect-square rounded-lg bg-center bg-cover border-2 <?php echo $is_main ? 'border-primary' : 'border-transparent hover:border-primary/50'; ?> cursor-pointer transition-all product-thumb"
                            data-image="<?php echo esc_url($image_url); ?>"
                            data-alt="<?php echo esc_attr(get_post_meta($img_id, '_wp_attachment_image_alt', true) ?: get_the_title()); ?>"
                            style='background-image: url("<?php echo esc_url($image_url); ?>");'></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Product Info -->
        <div class="flex flex-col gap-6">
            <div>
                <?php
                // Get product categories for eyebrow link
                $raw_cats = wp_get_post_terms($product->get_id(), 'product_cat');
                $categories = (!empty($raw_cats) && !is_wp_error($raw_cats)) ? array_filter($raw_cats, function($c) { return $c->slug !== 'uncategorized'; }) : array();
                $main_category = !empty($categories) ? reset($categories) : null;
                $is_featured = $product->is_featured();
                ?>
                <?php if ($main_category || $is_featured): ?>
                <div class="flex items-center gap-3 mb-2 flex-wrap">
                    <?php if ($main_category): ?>
                        <a href="<?php echo esc_url(get_term_link($main_category)); ?>" 
                           class="text-primary text-sm font-bold uppercase tracking-wider hover:underline transition-colors">
                            <?php echo esc_html($main_category->name); ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($is_featured): ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-primary/10 text-primary border border-primary/20">
                            <?php esc_html_e('Lista para llevar', '_wt'); ?>
                        </span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <h1 class="text-slate-900 dark:text-white text-4xl font-black leading-tight tracking-[-0.033em] mb-3">
                    <?php the_title(); ?>
                </h1>

                <?php 
                if ($product->is_type('simple')): 
                    $subtitle = wt_get_product_card_subtitle($product);
                    if ($subtitle):
                ?>
                    <p class="font-label-md text-label-md text-secondary/80 mb-4 leading-normal"><?php echo esc_html($subtitle); ?></p>
                <?php 
                    endif;
                endif; 
                ?>

                <?php
                $rating_count = $product->get_rating_count();
                $review_count = $product->get_review_count();
                $average      = $product->get_average_rating();
                ?>
                <?php if ($review_count > 0): ?>
                <div class="flex items-center gap-2 mb-4">
                    <div class="flex">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <?php if ($i <= floor($average)): ?>
                                <?php echo wt_get_icon('star_filled', 'text-sm text-primary'); ?>
                            <?php elseif ($i - 0.5 <= $average): ?>
                                <?php echo wt_get_icon('star_half', 'text-sm text-primary'); ?>
                            <?php else: ?>
                                <?php echo wt_get_icon('star', 'text-sm text-slate-300'); ?>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <a href="#tab-reviews" class="text-sm font-bold text-slate-900 dark:text-white hover:text-primary"><?php echo number_format($average, 1); ?></a>
                    <a href="#tab-reviews" class="text-sm text-slate-500 dark:text-slate-400 hover:text-primary">Basado en <?php echo $review_count; ?> valoraciones</a>
                </div>
                <?php endif; ?>

                <div class="flex items-center gap-4 product-price-wrapper">
                    <?php if ($product->is_type('variable')): ?>
                        <!-- Variable product: price will be updated by WooCommerce variation script -->
                        <p class="text-slate-900 dark:text-white text-2xl font-bold leading-normal product-price-display">
                            <?php echo $product->get_price_html(); ?>
                        </p>
                        <span class="product-stock-badge"></span>
                    <?php else: ?>
                        <!-- Simple product: static price -->
                        <p class="text-slate-900 dark:text-white text-2xl font-bold leading-normal">
                            <?php echo $product->get_price_html(); ?>
                        </p>
                        <?php if ($product->is_in_stock()): ?>
                            <span
                                class="bg-green-100 text-green-700 text-xs font-bold px-2.5 py-1 rounded-full dark:bg-green-900/30 dark:text-green-400">
                                <?php esc_html_e('In Stock', '_wt'); ?>
                            </span>
                        <?php else: ?>
                            <span
                                class="bg-red-100 text-red-700 text-xs font-bold px-2.5 py-1 rounded-full dark:bg-red-900/30 dark:text-red-400">
                                <?php esc_html_e('Out of Stock', '_wt'); ?>
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($product->is_type('variable')): ?>
                <?php
                $attributes = $product->get_variation_attributes();
                // Hidden selects for WooCommerce variation form (required for add to cart and for WC script)
                $attribute_keys = array_keys($attributes);
                ?>
                <form class="variations_form cart"
                    action="<?php echo esc_url(apply_filters('woocommerce_add_to_cart_form_action', $product->get_permalink())); ?>"
                    method="post" enctype='multipart/form-data' data-product_id="<?php echo absint($product->get_id()); ?>"
                    data-product_variations="<?php echo htmlspecialchars(wp_json_encode($available_variations)); ?>"
                    data-variations_image_map="<?php echo htmlspecialchars(wp_json_encode($variations_image_map)); ?>">
                    <div class="variations hidden" style="display:none;">
                        <?php
                        // Hidden attribute selects (WooCommerce expects these)
                        foreach ($attributes as $attribute_name => $options):
                            $select_name = 'attribute_' . sanitize_title($attribute_name);
                            ?>
                            <select name="<?php echo esc_attr($select_name); ?>"
                                data-attribute_name="<?php echo esc_attr($select_name); ?>" class="wc-variation-select hidden"
                                style="display:none !important;">
                                <option value="">
                                    <?php esc_html_e('Choose an option', 'woocommerce'); ?>
                                </option>
                                <?php foreach ($options as $option):
                                    // WooCommerce uses slugs for taxonomy attributes, but raw values for custom attributes
                                    $is_taxonomy = taxonomy_exists($attribute_name);
                                    $option_value = $is_taxonomy ? sanitize_title($option) : $option;
                                    
                                    $option_label = $option;
                                    if ($is_taxonomy) {
                                        $term = get_term_by('slug', $option, $attribute_name);
                                        if ($term) {
                                            $option_label = $term->name;
                                        }
                                    } else {
                                        $option_label = apply_filters('woocommerce_variation_option_name', $option, null, $attribute_name, $product);
                                    }
                                    ?>
                                    <option value="<?php echo esc_attr($option_value); ?>" <?php selected($option_value, isset($_REQUEST[$select_name]) ? wc_clean($_REQUEST[$select_name]) : ''); ?>>
                                        <?php echo esc_html($option_label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endforeach; ?>
                    </div>


                    <div class="flex flex-col gap-6">
                        <!-- Select Color -->
                        <?php if (isset($attributes['pa_color']) || isset($attributes['color'])):
                            $color_attr = isset($attributes['pa_color']) ? 'pa_color' : 'color';
                            $color_options = $attributes[$color_attr];
                            $selected_color = isset($_REQUEST['attribute_' . sanitize_title($color_attr)]) ? wc_clean($_REQUEST['attribute_' . sanitize_title($color_attr)]) : '';
                            $first_color_slug = is_array($color_options) ? sanitize_title(reset($color_options)) : '';
                            $first_color_label = is_array($color_options) ? apply_filters('woocommerce_variation_option_name', reset($color_options), null, $color_attr, $product) : '';
                            ?>
                            <div class="flex flex-col gap-3">
                                <span class="text-sm font-bold text-slate-700 dark:text-slate-300">
                                    <?php esc_html_e('Select Color:', '_wt'); ?>
                                    <span class="font-normal text-slate-500 color-selected-label">
                                        <?php echo esc_html($selected_color ? $selected_color : $first_color_label); ?>
                                    </span>
                                </span>
                                <div class="flex gap-3">
                                    <?php foreach ($color_options as $color):
                                        $color_slug = sanitize_title($color);
                                        $color_label = apply_filters('woocommerce_variation_option_name', $color, null, $color_attr, $product);
                                        $color_lower = strtolower($color);
                                        $is_selected = ($selected_color === $color_slug || $selected_color === $color || (!$selected_color && $color === reset($color_options)));
                                        // Map colors to hex values - Colores en español, minusculas, sin tildes
                                        $color_hex = '#d2b48c'; // Default beige
                            
                                        // Negro
                                        if (strpos($color_lower, 'negro') !== false || strpos($color_lower, 'black') !== false) {
                                            $color_hex = '#000000';
                                        }
                                        // Blanco
                                        elseif (strpos($color_lower, 'blanco') !== false || strpos($color_lower, 'white') !== false || strpos($color_lower, 'cream') !== false) {
                                            $color_hex = '#ffffff';
                                        }
                                        // Rojo
                                        elseif (strpos($color_lower, 'rojo') !== false || strpos($color_lower, 'red') !== false || strpos($color_lower, 'crimson') !== false) {
                                            $color_hex = '#dc2626';
                                        }
                                        // Azul
                                        elseif (strpos($color_lower, 'azul') !== false || strpos($color_lower, 'blue') !== false || strpos($color_lower, 'navy') !== false) {
                                            $color_hex = '#2563eb';
                                        }
                                        // Rosa
                                        elseif (strpos($color_lower, 'rosa') !== false || strpos($color_lower, 'pink') !== false || strpos($color_lower, 'rose') !== false) {
                                            $color_hex = '#ec4899';
                                        }
                                        // Verde
                                        elseif (strpos($color_lower, 'verde') !== false || strpos($color_lower, 'green') !== false || strpos($color_lower, 'emerald') !== false) {
                                            $color_hex = '#10b981';
                                        }
                                        // Amarillo
                                        elseif (strpos($color_lower, 'amarillo') !== false || strpos($color_lower, 'yellow') !== false || strpos($color_lower, 'gold') !== false) {
                                            $color_hex = '#fbbf24';
                                        }
                                        // Naranja
                                        elseif (strpos($color_lower, 'naranja') !== false || strpos($color_lower, 'orange') !== false) {
                                            $color_hex = '#f97316';
                                        }
                                        // Morado
                                        elseif (strpos($color_lower, 'morado') !== false || strpos($color_lower, 'purple') !== false || strpos($color_lower, 'violet') !== false) {
                                            $color_hex = '#a855f7';
                                        }
                                        // Marron / Cafe
                                        elseif (strpos($color_lower, 'marron') !== false || strpos($color_lower, 'cafe') !== false || strpos($color_lower, 'brown') !== false) {
                                            $color_hex = '#92400e';
                                        }
                                        // Gris
                                        elseif (strpos($color_lower, 'gris') !== false || strpos($color_lower, 'charcoal') !== false || strpos($color_lower, 'grey') !== false || strpos($color_lower, 'gray') !== false) {
                                            $color_hex = '#1e293b';
                                        }
                                        // Beige
                                        elseif (strpos($color_lower, 'beige') !== false || strpos($color_lower, 'tan') !== false) {
                                            $color_hex = '#d2b48c';
                                        }
                                        // Dorado
                                        elseif (strpos($color_lower, 'dorado') !== false || strpos($color_lower, 'gold') !== false || strpos($color_lower, 'dor') !== false) {
                                            $color_hex = '#D4AF37';
                                        }
                                        // Plateado
                                        elseif (strpos($color_lower, 'plateado') !== false || strpos($color_lower, 'silver') !== false || strpos($color_lower, 'plata') !== false) {
                                            $color_hex = '#C0C0C0';
                                        }
                                        // Bronce
                                        elseif (strpos($color_lower, 'bronce') !== false || strpos($color_lower, 'bronze') !== false) {
                                            $color_hex = '#CD7F32';
                                        }
                                        // Turquesa
                                        elseif (strpos($color_lower, 'turquesa') !== false || strpos($color_lower, 'turquoise') !== false || strpos($color_lower, 'teal') !== false || strpos($color_lower, 'petroleo') !== false) {
                                            $color_hex = '#40E0D0';
                                        }
                                        // Lavanda
                                        elseif (strpos($color_lower, 'lavanda') !== false || strpos($color_lower, 'lilac') !== false || strpos($color_lower, 'lila') !== false) {
                                            $color_hex = '#E6E6FA';
                                        }
                                        // Azul marino
                                        elseif (strpos($color_lower, 'azul marino') !== false || strpos($color_lower, 'navy blue') !== false || strpos($color_lower, 'marino') !== false) {
                                            $color_hex = '#000080';
                                        }
                                        // Verde esmeralda
                                        elseif (strpos($color_lower, 'verde esmeralda') !== false || strpos($color_lower, 'emerald green') !== false || strpos($color_lower, 'esmeralda') !== false) {
                                            $color_hex = '#50C878';
                                        }
                                        // Verde oliva
                                        elseif (strpos($color_lower, 'verde oliva') !== false || strpos($color_lower, 'olive green') !== false || strpos($color_lower, 'oliva') !== false) {
                                            $color_hex = '#808000';
                                        }
                                        // Verde bosque
                                        elseif (strpos($color_lower, 'verde bosque') !== false || strpos($color_lower, 'forest green') !== false || strpos($color_lower, 'bosque') !== false) {
                                            $color_hex = '#228B22';
                                        }
                                        // Verde menta
                                        elseif (strpos($color_lower, 'verde menta') !== false || strpos($color_lower, 'mint green') !== false || strpos($color_lower, 'menta') !== false) {
                                            $color_hex = '#98FF98';
                                        }
                                        // Amarillo limon
                                        elseif (strpos($color_lower, 'amarillo limon') !== false || strpos($color_lower, 'lemon yellow') !== false || strpos($color_lower, 'limon') !== false) {
                                            $color_hex = '#FFF44F';
                                        }
                                        // Amarillo dorado
                                        elseif (strpos($color_lower, 'amarillo dorado') !== false || strpos($color_lower, 'golden yellow') !== false || strpos($color_lower, 'dorado') !== false) {
                                            $color_hex = '#FFD700';
                                        }
                                        // Naranja mandarina
                                        elseif (strpos($color_lower, 'naranja mandarina') !== false || strpos($color_lower, 'tangerine') !== false || strpos($color_lower, 'mandarina') !== false) {
                                            $color_hex = '#FF8833';
                                        }
                                        // Morado oscuro
                                        elseif (strpos($color_lower, 'morado oscuro') !== false || strpos($color_lower, 'dark purple') !== false || strpos($color_lower, 'morado profundo') !== false) {
                                            $color_hex = '#800080';
                                        }
                                        // Violeta
                                        elseif (strpos($color_lower, 'violeta') !== false || strpos($color_lower, 'violet') !== false) {
                                            $color_hex = '#EE82EE';
                                        }
                                        // Rosa palo
                                        elseif (strpos($color_lower, 'rosa palo') !== false || strpos($color_lower, 'rosewood') !== false || strpos($color_lower, 'palo') !== false) {
                                            $color_hex = '#FFB6C1';
                                        }
                                        // Rosa bebé
                                        elseif (strpos($color_lower, 'rosa bebe') !== false || strpos($color_lower, 'baby pink') !== false || strpos($color_lower, 'rosa claro') !== false) {
                                            $color_hex = '#F4C2C2';
                                        }
                                        // Azul bebé
                                        elseif (strpos($color_lower, 'azul bebe') !== false || strpos($color_lower, 'baby blue') !== false || strpos($color_lower, 'azul claro') !== false) {
                                            $color_hex = '#89CFF0';
                                        }
                                        // Verde lima
                                        elseif (strpos($color_lower, 'verde lima') !== false || strpos($color_lower, 'lime green') !== false || strpos($color_lower, 'lima') !== false) {
                                            $color_hex = '#32CD32';
                                        }
                                        // Marron chocolate
                                        elseif (strpos($color_lower, 'marron chocolate') !== false || strpos($color_lower, 'chocolate brown') !== false || strpos($color_lower, 'chocolate') !== false) {
                                            $color_hex = '#7B3F00';
                                        }
                                        // Marron claro
                                        elseif (strpos($color_lower, 'marron claro') !== false || strpos($color_lower, 'light brown') !== false || strpos($color_lower, 'marron claro') !== false) {
                                            $color_hex = '#A52A2A';
                                        }
                                        // Gris claro
                                        elseif (strpos($color_lower, 'gris claro') !== false || strpos($color_lower, 'light gray') !== false || strpos($color_lower, 'gris claro') !== false) {
                                            $color_hex = '#D3D3D3';
                                        }
                                        // Gris oscuro
                                        elseif (strpos($color_lower, 'gris oscuro') !== false || strpos($color_lower, 'dark gray') !== false || strpos($color_lower, 'gris oscuro') !== false) {
                                            $color_hex = '#A9A9A9';
                                        }
                                        // Gris humo
                                        elseif (strpos($color_lower, 'gris humo') !== false || strpos($color_lower, 'smoke gray') !== false || strpos($color_lower, 'humo') !== false) {
                                            $color_hex = '#708090';
                                        }
                                        // Rosa oscuro
                                        elseif (strpos($color_lower, 'rosa oscuro') !== false || strpos($color_lower, 'dark pink') !== false || strpos($color_lower, 'rosa intenso') !== false) {
                                            $color_hex = '#C71585';
                                        }
                                        // Azul oscuro
                                        elseif (strpos($color_lower, 'azul oscuro') !== false || strpos($color_lower, 'dark blue') !== false || strpos($color_lower, 'azul profundo') !== false) {
                                            $color_hex = '#00008B';
                                        }
                                        // Verde oscuro
                                        elseif (strpos($color_lower, 'verde oscuro') !== false || strpos($color_lower, 'dark green') !== false || strpos($color_lower, 'verde militar') !== false) {
                                            $color_hex = '#006400';
                                        }
                                        // Amarillo oscuro
                                        elseif (strpos($color_lower, 'amarillo oscuro') !== false || strpos($color_lower, 'dark yellow') !== false || strpos($color_lower, 'mostaza') !== false) {
                                            $color_hex = '#B8860B';
                                        }
                                        // Naranja oscuro
                                        elseif (strpos($color_lower, 'naranja oscuro') !== false || strpos($color_lower, 'dark orange') !== false || strpos($color_lower, 'naranja intenso') !== false) {
                                            $color_hex = '#FF4500';
                                        }
                                        // Morado claro
                                        elseif (strpos($color_lower, 'morado claro') !== false || strpos($color_lower, 'light purple') !== false || strpos($color_lower, 'morado suave') !== false) {
                                            $color_hex = '#9370DB';
                                        }
                                        // Rosa intenso
                                        elseif (strpos($color_lower, 'rosa intenso') !== false || strpos($color_lower, 'hot pink') !== false || strpos($color_lower, 'fucsia') !== false) {
                                            $color_hex = '#FF1493';
                                        }
                                        // Azul intenso
                                        elseif (strpos($color_lower, 'azul intenso') !== false || strpos($color_lower, 'bright blue') !== false || strpos($color_lower, 'azul electrico') !== false) {
                                            $color_hex = '#0000FF';
                                        }
                                        // Verde intenso
                                        elseif (strpos($color_lower, 'verde intenso') !== false || strpos($color_lower, 'bright green') !== false || strpos($color_lower, 'verde fluorescente') !== false) {
                                            $color_hex = '#00FF00';
                                        }
                                        // Amarillo intenso
                                        elseif (strpos($color_lower, 'amarillo intenso') !== false || strpos($color_lower, 'bright yellow') !== false || strpos($color_lower, 'amarillo fluorescente') !== false) {
                                            $color_hex = '#FFFF00';
                                        }
                                        // Naranja intenso
                                        elseif (strpos($color_lower, 'naranja intenso') !== false || strpos($color_lower, 'bright orange') !== false || strpos($color_lower, 'naranja brillante') !== false) {
                                            $color_hex = '#FFA500';
                                        }
                                        // Morado intenso
                                        elseif (strpos($color_lower, 'morado intenso') !== false || strpos($color_lower, 'bright purple') !== false || strpos($color_lower, 'morado brillante') !== false) {
                                            $color_hex = '#800080';
                                        }
                                        // Cobre
                                        elseif (strpos($color_lower, 'cobre') !== false || strpos($color_lower, 'copper') !== false) {
                                            $color_hex = '#B87333';
                                        }
                                        // Rosa nude
                                        elseif (strpos($color_lower, 'rosa nude') !== false || strpos($color_lower, 'nude pink') !== false || strpos($color_lower, 'nude') !== false) {
                                            $color_hex = '#E0BFB4';
                                        }
                                        // Azul denim
                                        elseif (strpos($color_lower, 'azul denim') !== false || strpos($color_lower, 'denim blue') !== false || strpos($color_lower, 'vaquero') !== false) {
                                            $color_hex = '#1560BD';
                                        }
                                        // Verde militar
                                        elseif (strpos($color_lower, 'verde militar') !== false || strpos($color_lower, 'military green') !== false || strpos($color_lower, 'militar') !== false) {
                                            $color_hex = '#4B5320';
                                        }
                                        // Verde kaki
                                        elseif (strpos($color_lower, 'verde kaki') !== false || strpos($color_lower, 'khaki green') !== false || strpos($color_lower, 'kaki') !== false) {
                                            $color_hex = '#C3B091';
                                        }
                                        // Azul petróleo
                                        elseif (strpos($color_lower, 'azul petroleo') !== false || strpos($color_lower, 'petrol blue') !== false || strpos($color_lower, 'petroleo') !== false) {
                                            $color_hex = '#005F63';
                                        }
                                        // Verde esmeralda oscuro
                                        elseif (strpos($color_lower, 'verde esmeralda oscuro') !== false || strpos($color_lower, 'dark emerald') !== false || strpos($color_lower, 'esmeralda oscuro') !== false) {
                                            $color_hex = '#05668D';
                                        }
                                        // Rosa champán
                                        elseif (strpos($color_lower, 'rosa champán') !== false || strpos($color_lower, 'champagne pink') !== false || strpos($color_lower, 'champán') !== false) {
                                            $color_hex = '#F7E7CE';
                                        }
                                        // Azul acero
                                        elseif (strpos($color_lower, 'azul acero') !== false || strpos($color_lower, 'steel blue') !== false || strpos($color_lower, 'acero') !== false) {
                                            $color_hex = '#4682B4';
                                        }
                                        // Marrón tierra
                                        elseif (strpos($color_lower, 'marron tierra') !== false || strpos($color_lower, 'earth brown') !== false || strpos($color_lower, 'tierra') !== false) {
                                            $color_hex = '#795548';
                                        }
                                        // Gris perla
                                        elseif (strpos($color_lower, 'gris perla') !== false || strpos($color_lower, 'pearl gray') !== false || strpos($color_lower, 'perla') !== false) {
                                            $color_hex = '#EAE0C8';
                                        }
                                        // Rosa coral
                                        elseif (strpos($color_lower, 'rosa coral') !== false || strpos($color_lower, 'coral pink') !== false || strpos($color_lower, 'coral') !== false) {
                                            $color_hex = '#F88379';
                                        }
                                        // Azul hielo
                                        elseif (strpos($color_lower, 'azul hielo') !== false || strpos($color_lower, 'ice blue') !== false || strpos($color_lower, 'hielo') !== false) {
                                            $color_hex = '#B9FFFF';
                                        }
                                        // Verde jade
                                        elseif (strpos($color_lower, 'verde jade') !== false || strpos($color_lower, 'jade green') !== false || strpos($color_lower, 'jade') !== false) {
                                            $color_hex = '#00A86B';
                                        }
                                        // Azul zafiro
                                        elseif (strpos($color_lower, 'azul zafiro') !== false || strpos($color_lower, 'sapphire blue') !== false || strpos($color_lower, 'zafiro') !== false) {
                                            $color_hex = '#0F52BA';
                                        }
                                        // Rosa rubí
                                        elseif (strpos($color_lower, 'rosa rubi') !== false || strpos($color_lower, 'ruby pink') !== false || strpos($color_lower, 'rubi') !== false) {
                                            $color_hex = '#E0115F';
                                        }
                                        // Azul real
                                        elseif (strpos($color_lower, 'azul real') !== false || strpos($color_lower, 'royal blue') !== false || strpos($color_lower, 'real') !== false) {
                                            $color_hex = '#0047AB';
                                        }
                                        // Azul cobalto
                                        elseif (strpos($color_lower, 'azul cobalto') !== false || strpos($color_lower, 'cobalt blue') !== false || strpos($color_lower, 'cobalto') !== false) {
                                            $color_hex = '#0047AB';
                                        }
                                        // Marrón rojizo
                                        elseif (strpos($color_lower, 'marron rojizo') !== false || strpos($color_lower, 'red brown') !== false || strpos($color_lower, 'rojizo') !== false) {
                                            $color_hex = '#8B4513';
                                        }
                                        // Gris pizarra
                                        elseif (strpos($color_lower, 'gris pizarra') !== false || strpos($color_lower, 'slate gray') !== false || strpos($color_lower, 'pizarra') !== false) {
                                            $color_hex = '#708090';
                                        }
                                        // Rosa pálido
                                        elseif (strpos($color_lower, 'rosa palido') !== false || strpos($color_lower, 'pale pink') !== false || strpos($color_lower, 'palido') !== false) {
                                            $color_hex = '#FFDAB9';
                                        }
                                        // Azul pálido
                                        elseif (strpos($color_lower, 'azul palido') !== false || strpos($color_lower, 'pale blue') !== false || strpos($color_lower, 'azul suave') !== false) {
                                            $color_hex = '#87CEFA';
                                        }
                                        // Verde pálido
                                        elseif (strpos($color_lower, 'verde palido') !== false || strpos($color_lower, 'pale green') !== false || strpos($color_lower, 'verde suave') !== false) {
                                            $color_hex = '#98FB98';
                                        }
                                        // Amarillo pálido
                                        elseif (strpos($color_lower, 'amarillo palido') !== false || strpos($color_lower, 'pale yellow') !== false || strpos($color_lower, 'amarillo suave') !== false) {
                                            $color_hex = '#FFFFE0';
                                        }
                                        // Naranja pálido
                                        elseif (strpos($color_lower, 'naranja palido') !== false || strpos($color_lower, 'pale orange') !== false || strpos($color_lower, 'naranja suave') !== false) {
                                            $color_hex = '#FFEBCD';
                                        }
                                        // Morado pálido
                                        elseif (strpos($color_lower, 'morado palido') !== false || strpos($color_lower, 'pale purple') !== false || strpos($color_lower, 'morado suave') !== false) {
                                            $color_hex = '#E6E6FA';
                                        }
                                        // Rosa fuerte
                                        elseif (strpos($color_lower, 'rosa fuerte') !== false || strpos($color_lower, 'strong pink') !== false || strpos($color_lower, 'rosa brillante') !== false) {
                                            $color_hex = '#FF1493';
                                        }
                                        // Azul fuerte
                                        elseif (strpos($color_lower, 'azul fuerte') !== false || strpos($color_lower, 'strong blue') !== false || strpos($color_lower, 'azul brillante') !== false) {
                                            $color_hex = '#0000FF';
                                        }
                                        // Verde fuerte
                                        elseif (strpos($color_lower, 'verde fuerte') !== false || strpos($color_lower, 'strong green') !== false || strpos($color_lower, 'verde brillante') !== false) {
                                            $color_hex = '#00FF00';
                                        }
                                        // Amarillo fuerte
                                        elseif (strpos($color_lower, 'amarillo fuerte') !== false || strpos($color_lower, 'strong yellow') !== false || strpos($color_lower, 'amarillo brillante') !== false) {
                                            $color_hex = '#FFFF00';
                                        }
                                        // Naranja fuerte
                                        elseif (strpos($color_lower, 'naranja fuerte') !== false || strpos($color_lower, 'strong orange') !== false || strpos($color_lower, 'naranja brillante') !== false) {
                                            $color_hex = '#FFA500';
                                        }
                                        // Morado fuerte
                                        elseif (strpos($color_lower, 'morado fuerte') !== false || strpos($color_lower, 'strong purple') !== false || strpos($color_lower, 'morado brillante') !== false) {
                                            $color_hex = '#800080';
                                        }

                                        ?>
                                        <button type="button"
                                            class="w-8 h-8 rounded-full ring-2 ring-offset-2 <?php echo $is_selected ? 'ring-primary' : 'ring-transparent hover:ring-slate-300'; ?> transition-all color-option"
                                            data-attribute="<?php echo esc_attr($color_attr); ?>"
                                            data-value="<?php echo esc_attr($color_slug); ?>"
                                            data-value-label="<?php echo esc_attr($color_label); ?>"
                                            style="background-color: <?php echo esc_attr($color_hex); ?>;"></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Select Size/Talla -->
                        <?php if (isset($attributes['pa_talla']) || isset($attributes['talla']) || isset($attributes['pa_size']) || isset($attributes['size'])):
                            $size_attr = isset($attributes['pa_talla']) ? 'pa_talla' : (isset($attributes['talla']) ? 'talla' : (isset($attributes['pa_size']) ? 'pa_size' : 'size'));
                            $size_options = $attributes[$size_attr];
                            $selected_size = isset($_REQUEST['attribute_' . sanitize_title($size_attr)]) ? wc_clean($_REQUEST['attribute_' . sanitize_title($size_attr)]) : '';
                            $first_size_slug = is_array($size_options) ? sanitize_title(reset($size_options)) : '';
                            $first_size_label = is_array($size_options) ? apply_filters('woocommerce_variation_option_name', reset($size_options), null, $size_attr, $product) : '';

                            // Define literal sizes (in Spanish, lowercase, no accents)
                            $literal_sizes = array('xxs', 'xs', 's', 'm', 'l', 'xl', 'xxl', 'xxxl', '4xl', '5xl');
                            // Define numeric sizes
                            $numeric_sizes = array('4', '6', '8', '10', '12', '14', '28', '30', '32', '34', '36', '38', '40', '42', '44', '46', '48', '50', '52', '54', '56');
                            ?>
                            <div class="flex flex-col gap-3">
                                <span class="text-sm font-bold text-slate-700 dark:text-slate-300">
                                    <?php esc_html_e('Select Size:', '_wt'); ?>
                                    <span class="font-normal text-slate-500 size-selected-label">
                                        <?php echo esc_html($selected_size ? $selected_size : $first_size_label); ?>
                                    </span>
                                </span>
                                <div class="flex gap-2 flex-wrap">
                                    <?php foreach ($size_options as $size):
                                        $size_slug = sanitize_title($size);
                                        $size_label = apply_filters('woocommerce_variation_option_name', $size, null, $size_attr, $product);
                                        $size_lower = strtolower(remove_accents($size));
                                        $is_selected = ($selected_size === $size_slug || $selected_size === $size || (!$selected_size && $size === reset($size_options)));

                                        // Determine if it's a literal or numeric size
                                        $is_literal = in_array($size_lower, $literal_sizes);
                                        $is_numeric = in_array($size_lower, $numeric_sizes);
                                        ?>
                                        <button type="button"
                                            class="py-2 px-4 rounded-lg border-2 <?php echo $is_selected ? 'border-primary bg-primary/5 text-primary font-bold' : 'border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 font-medium hover:border-slate-300'; ?> text-sm transition-all size-option"
                                            data-attribute="<?php echo esc_attr($size_attr); ?>"
                                            data-value="<?php echo esc_attr($size_slug); ?>"
                                            data-value-label="<?php echo esc_attr($size_label); ?>">
                                            <?php echo esc_html($size_label); ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Frame Finish -->

                        <?php if (isset($attributes['pa_frame-finish']) || isset($attributes['pa_frame_finish']) || isset($attributes['frame-finish']) || isset($attributes['frame_finish'])):
                            $finish_attr = isset($attributes['pa_frame-finish']) ? 'pa_frame-finish' : (isset($attributes['pa_frame_finish']) ? 'pa_frame_finish' : (isset($attributes['frame-finish']) ? 'frame-finish' : 'frame_finish'));
                            $finish_options = $attributes[$finish_attr];
                            $selected_finish = isset($_REQUEST['attribute_' . sanitize_title($finish_attr)]) ? wc_clean($_REQUEST['attribute_' . sanitize_title($finish_attr)]) : '';
                            ?>
                            <div class="flex flex-col gap-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-sm font-bold text-slate-700 dark:text-slate-300">
                                        <?php esc_html_e('Frame Finish:', '_wt'); ?>
                                    </span>
                                    <a class="text-xs text-primary font-medium hover:underline" href="#">
                                        <?php esc_html_e('View material guide', '_wt'); ?>
                                    </a>
                                </div>
                                <div class="grid grid-cols-3 gap-3">
                                    <?php foreach ($finish_options as $finish):
                                        $finish_slug = sanitize_title($finish);
                                        $is_selected = ($selected_finish === $finish_slug || $selected_finish === $finish || (!$selected_finish && $finish === reset($finish_options)));
                                        ?>
                                        <button type="button"
                                            class="py-3 px-4 rounded-lg border-2 <?php echo $is_selected ? 'border-primary bg-primary/5 text-primary font-bold' : 'border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 font-medium hover:border-slate-300'; ?> text-sm transition-all finish-option"
                                            data-attribute="<?php echo esc_attr($finish_attr); ?>"
                                            data-value="<?php echo esc_attr($finish_slug); ?>">
                                            <?php echo esc_html(apply_filters('woocommerce_variation_option_name', $finish, null, $finish_attr, $product)); ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Generic Fallback for Other Attributes (e.g. Porciones, Material, etc) -->
                        <?php
                        $handled_attributes = array(
                            'pa_color', 'color',
                            'pa_talla', 'talla', 'pa_size', 'size',
                            'pa_frame-finish', 'pa_frame_finish', 'frame-finish', 'frame_finish'
                        );
                        
                        foreach ($attributes as $attribute_name => $options):
                            if (in_array($attribute_name, $handled_attributes)) {
                                continue;
                            }
                            
                            $selected_value = isset($_REQUEST['attribute_' . sanitize_title($attribute_name)]) ? wc_clean($_REQUEST['attribute_' . sanitize_title($attribute_name)]) : '';
                            $selected_label = $selected_value;
                            if ($selected_value && taxonomy_exists($attribute_name)) {
                                $term = get_term_by('slug', $selected_value, $attribute_name);
                                if ($term) {
                                    $selected_label = $term->name;
                                }
                            }

                            $first_value_label = is_array($options) ? apply_filters('woocommerce_variation_option_name', reset($options), null, $attribute_name, $product) : '';
                            $attr_label = wc_attribute_label($attribute_name);
                            ?>
                            <div class="flex flex-col gap-3 generic-attribute-container" data-attribute="<?php echo esc_attr(sanitize_title($attribute_name)); ?>">
                                <span class="text-sm font-bold text-slate-700 dark:text-slate-300">
                                    <?php echo esc_html($attr_label) . ':'; ?>
                                    <span class="font-normal text-slate-500 generic-selected-label">
                                        <?php echo esc_html($selected_label ? $selected_label : ''); ?>
                                    </span>
                                </span>
                                <div class="flex gap-2 flex-wrap">
                                    <?php foreach ($options as $option):
                                        $is_taxonomy = taxonomy_exists($attribute_name);
                                        $option_value = $is_taxonomy ? sanitize_title($option) : $option;
                                        
                                        $option_label = $option;
                                        if ($is_taxonomy) {
                                            $term = get_term_by('slug', $option, $attribute_name);
                                            if ($term) {
                                                $option_label = $term->name;
                                            }
                                        } else {
                                            $option_label = apply_filters('woocommerce_variation_option_name', $option, null, $attribute_name, $product);
                                        }

                                        $is_selected = ($selected_value === $option_value || $selected_value === $option);
                                        ?>
                                        <button type="button"
                                            class="py-2 px-4 rounded-lg border-2 <?php echo $is_selected ? 'border-primary bg-primary/5 text-primary font-bold' : 'border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 font-medium hover:border-slate-300'; ?> text-sm transition-all generic-option"
                                            data-attribute="<?php echo esc_attr(sanitize_title($attribute_name)); ?>"
                                            data-value="<?php echo esc_attr($option_value); ?>"
                                            data-value-label="<?php echo esc_attr($option_label); ?>">
                                            <?php echo esc_html($option_label); ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    </div>

                    <?php woocommerce_single_variation(); ?>

                    <!-- Variable product add to cart button -->
                    <div class="flex flex-col gap-4 mt-8">
                        <!-- Fila 1: Selector de cantidad + Lista de deseos -->
                        <div class="flex items-center justify-between gap-4">
                            <div
                                class="flex items-center border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900 h-12 shadow-2xs">
                                <button type="button"
                                    class="px-4 h-full text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800 qty-minus flex items-center justify-center transition-colors"
                                    onclick="return false;">
                                    <?php echo wt_get_icon('remove', ''); ?>
                                </button>
                                <input type="number"
                                    class="w-12 p-0 text-center border-none focus:ring-0 bg-transparent text-slate-900 dark:text-white font-bold qty-input"
                                    name="quantity" value="1"
                                    min="<?php echo esc_attr($product->get_min_purchase_quantity() ?: 1); ?>"
                                    max="<?php echo esc_attr($product->get_max_purchase_quantity() > 0 ? $product->get_max_purchase_quantity() : ''); ?>" />
                                <button type="button"
                                    class="px-4 h-full text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800 qty-plus flex items-center justify-center transition-colors"
                                    onclick="return false;">
                                    <?php echo wt_get_icon('add', ''); ?>
                                </button>
                            </div>

                            <button type="button"
                                class="flex items-center justify-center w-12 h-12 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-400 hover:text-red-500 hover:border-red-200 transition-all wishlist-btn bg-white dark:bg-slate-900 shadow-2xs"
                                data-product-id="<?php echo esc_attr($product->get_id()); ?>"
                                title="<?php esc_attr_e('Guardar en favoritos', '_wt'); ?>">
                                <?php echo wt_get_icon('favorite', 'text-xl'); ?>
                            </button>
                        </div>

                        <input type="hidden" name="add-to-cart" value="<?php echo absint($product->get_id()); ?>" />
                        <input type="hidden" name="product_id" value="<?php echo absint($product->get_id()); ?>" />
                        <input type="hidden" name="variation_id" class="variation_id" value="0" />
                        <input type="hidden" name="is_reserva" class="input-is-reserva" value="0" />
                        <input type="hidden" name="fecha_entrega_reserva" class="input-fecha-reserva" value="" />
                        <input type="hidden" name="wt_buy_now" class="input-buy-now" value="0" />
                        <input type="hidden" name="wt_reserva_now" class="input-reserva-now" value="0" />

                        <!-- Botones de Acción Estilo Mercado Libre -->
                        <div class="flex flex-col mt-3">
                            <!-- Botón 1: Comprar ahora (Sólido Primario - Máxima Jerarquía) -->
                            <button type="button"
                                class="btn-comprar-ahora w-full flex items-center justify-center gap-2 bg-primary hover:bg-primary/90 text-white py-3.5 px-6 rounded-xl font-bold text-sm sm:text-base transition-all shadow-md shadow-primary/20 hover:shadow-lg active:scale-[0.99] cursor-pointer mb-3"
                                style="margin-bottom: 12px;">
                                <?php echo wt_get_icon('bolt', 'text-lg md:text-xl text-amber-300'); ?>
                                <span><?php esc_html_e('Comprar ahora', '_wt'); ?></span>
                            </button>

                            <!-- Botón 2: Reservar con anticipación (Tintado Suave de Marca - Jerarquía Destacada) -->
                            <button type="button"
                                class="btn-abrir-reserva w-full flex items-center justify-center gap-2 bg-primary/10 hover:bg-primary/15 dark:bg-primary/20 dark:hover:bg-primary/30 text-primary border border-primary/20 hover:border-primary/30 py-3.5 px-6 rounded-xl font-bold text-sm sm:text-base transition-all shadow-2xs hover:shadow-md active:scale-[0.99] group cursor-pointer mb-3"
                                style="margin-bottom: 12px;">
                                <?php echo wt_get_icon('calendar_month', 'text-lg md:text-xl text-primary group-hover:scale-110 transition-transform'); ?>
                                <span><?php esc_html_e('Reservar (Pagas 24h antes)', '_wt'); ?></span>
                            </button>

                            <!-- Botón 3: Añadir al carrito (Fondo Blanco con Borde de Marca Armónico) -->
                            <button type="submit"
                                class="single_add_to_cart_button button alt w-full flex items-center justify-center gap-2 bg-white dark:bg-slate-900 border border-primary/30 dark:border-primary/40 hover:border-primary text-slate-800 dark:text-slate-100 hover:text-primary hover:bg-primary/[0.02] py-3.5 px-6 rounded-xl font-bold text-sm sm:text-base transition-all shadow-2xs active:scale-[0.99] group cursor-pointer">
                                <?php echo wt_get_icon('shopping_bag', 'text-lg md:text-xl text-slate-600 dark:text-slate-300 group-hover:text-primary transition-colors'); ?>
                                <span><?php esc_html_e('Añadir al carrito', '_wt'); ?></span>
                            </button>
                        </div>

                        <?php
                        $wa_number_prod = get_theme_mod('whatsapp_number', '+57 320 3769115');
                        $wa_clean_prod = preg_replace('/[^0-9]/', '', $wa_number_prod);
                        $wa_prod_url = 'https://wa.me/' . $wa_clean_prod . '?text=' . rawurlencode('Hola Heartmade, me interesa ' . get_the_title() . ' para un evento especial (+12 unidades).');
                        ?>
                        <div class="mt-1 text-center">
                            <a href="<?php echo esc_url($wa_prod_url); ?>" target="_blank" rel="noopener noreferrer" 
                               class="inline-flex items-center gap-1 text-[11px] text-secondary hover:text-emerald-600 transition-colors py-1">
                                <span><?php esc_html_e('¿Evento especial o pedido mayor a 12 unidades?', '_wt'); ?></span>
                                <strong class="font-semibold underline"><?php esc_html_e('Cotizar por WhatsApp', '_wt'); ?> &rarr;</strong>
                            </a>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <!-- Simple Product Add to Cart -->
                <form class="cart flex flex-col gap-4 mt-6"
                    action="<?php echo esc_url(apply_filters('woocommerce_add_to_cart_form_action', $product->get_permalink())); ?>"
                    method="post" enctype='multipart/form-data'>
                    <!-- Fila 1: Selector de cantidad + Lista de deseos -->
                    <div class="flex items-center justify-between gap-4">
                        <div
                            class="flex items-center border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900 h-12 shadow-2xs">
                            <button type="button"
                                class="px-4 h-full text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800 qty-minus flex items-center justify-center transition-colors"
                                onclick="return false;">
                                <?php echo wt_get_icon('remove', ''); ?>
                            </button>
                            <input type="number"
                                class="w-12 p-0 text-center border-none focus:ring-0 bg-transparent text-slate-900 dark:text-white font-bold qty-input"
                                name="quantity" value="1"
                                min="<?php echo esc_attr($product->get_min_purchase_quantity()); ?>"
                                max="<?php echo esc_attr($product->get_max_purchase_quantity() > 0 ? $product->get_max_purchase_quantity() : ''); ?>" />
                            <button type="button"
                                class="px-4 h-full text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800 qty-plus flex items-center justify-center transition-colors"
                                onclick="return false;">
                                <?php echo wt_get_icon('add', ''); ?>
                            </button>
                        </div>

                        <button type="button"
                            class="flex items-center justify-center w-12 h-12 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-400 hover:text-red-500 hover:border-red-200 transition-all wishlist-btn bg-white dark:bg-slate-900 shadow-2xs"
                            data-product-id="<?php echo esc_attr($product->get_id()); ?>"
                            title="<?php esc_attr_e('Guardar en favoritos', '_wt'); ?>">
                            <?php echo wt_get_icon('favorite', 'text-xl'); ?>
                        </button>
                    </div>

                    <input type="hidden" name="add-to-cart" value="<?php echo absint($product->get_id()); ?>" />
                    <input type="hidden" name="product_id" value="<?php echo absint($product->get_id()); ?>" />
                    <input type="hidden" name="is_reserva" class="input-is-reserva" value="0" />
                    <input type="hidden" name="fecha_entrega_reserva" class="input-fecha-reserva" value="" />
                    <input type="hidden" name="wt_buy_now" class="input-buy-now" value="0" />
                    <input type="hidden" name="wt_reserva_now" class="input-reserva-now" value="0" />

                    <!-- Botones de Acción Estilo Mercado Libre -->
                    <div class="flex flex-col mt-3">
                        <!-- Botón 1: Comprar ahora (Sólido Primario - Máxima Jerarquía) -->
                        <button type="button"
                            class="btn-comprar-ahora w-full flex items-center justify-center gap-2 bg-primary hover:bg-primary/90 text-white py-3.5 px-6 rounded-xl font-bold text-sm sm:text-base transition-all shadow-md shadow-primary/20 hover:shadow-lg active:scale-[0.99] cursor-pointer mb-3"
                            style="margin-bottom: 12px;">
                            <?php echo wt_get_icon('bolt', 'text-lg md:text-xl text-amber-300'); ?>
                            <span><?php esc_html_e('Comprar ahora', '_wt'); ?></span>
                        </button>

                        <!-- Botón 2: Reservar con anticipación (Tintado Suave de Marca - Jerarquía Destacada) -->
                        <button type="button"
                            class="btn-abrir-reserva w-full flex items-center justify-center gap-2 bg-primary/10 hover:bg-primary/15 dark:bg-primary/20 dark:hover:bg-primary/30 text-primary border border-primary/20 hover:border-primary/30 py-3.5 px-6 rounded-xl font-bold text-sm sm:text-base transition-all shadow-2xs hover:shadow-md active:scale-[0.99] group cursor-pointer mb-3"
                            style="margin-bottom: 12px;">
                            <?php echo wt_get_icon('calendar_month', 'text-lg md:text-xl text-primary group-hover:scale-110 transition-transform'); ?>
                            <span><?php esc_html_e('Reservar (Pagas 24h antes)', '_wt'); ?></span>
                        </button>

                        <!-- Botón 3: Añadir al carrito (Fondo Blanco con Borde de Marca Armónico) -->
                        <button type="submit"
                            class="single_add_to_cart_button button alt w-full flex items-center justify-center gap-2 bg-white dark:bg-slate-900 border border-primary/30 dark:border-primary/40 hover:border-primary text-slate-800 dark:text-slate-100 hover:text-primary hover:bg-primary/[0.02] py-3.5 px-6 rounded-xl font-bold text-sm sm:text-base transition-all shadow-2xs active:scale-[0.99] group cursor-pointer">
                            <?php echo wt_get_icon('shopping_bag', 'text-lg md:text-xl text-slate-600 dark:text-slate-300 group-hover:text-primary transition-colors'); ?>
                            <span><?php esc_html_e('Añadir al carrito', '_wt'); ?></span>
                        </button>
                    </div>

                    <div class="mt-1 text-center">
                        <a href="<?php echo esc_url($wa_prod_url); ?>" target="_blank" rel="noopener noreferrer" 
                           class="inline-flex items-center gap-1 text-[11px] text-secondary hover:text-emerald-600 transition-colors py-1">
                            <span><?php esc_html_e('¿Evento especial o pedido mayor a 12 unidades?', '_wt'); ?></span>
                            <strong class="font-semibold underline"><?php esc_html_e('Cotizar por WhatsApp', '_wt'); ?> &rarr;</strong>
                        </a>
                    </div>
                </form>
            <?php endif; ?>

            <div class="grid grid-cols-2 gap-4 pt-6 border-t border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <?php echo wt_get_icon('local_shipping', 'text-slate-400'); ?>
                    <span class="text-xs text-slate-600 dark:text-slate-400 font-medium">
                        <?php esc_html_e('Envío gratis', '_wt'); ?>
                    </span>
                </div>
                <!-- 
                <div class="flex items-center gap-3">
                    <?php echo wt_get_icon('verified', 'text-slate-400'); ?>
                    <span class="text-xs text-slate-600 dark:text-slate-400 font-medium">
                        <?php esc_html_e('2 Year Warranty', '_wt'); ?>
                    </span>
                </div>
                -->
            </div>

            <?php if (!empty($categories)): ?>
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <span class="font-medium text-slate-700 dark:text-slate-300"><?php esc_html_e('Categoría:', '_wt'); ?></span>
                    <div class="flex flex-wrap gap-1.5">
                        <?php 
                        $cat_count = count($categories);
                        $i = 0;
                        foreach ($categories as $cat): 
                            $i++;
                            ?>
                            <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="text-primary hover:underline font-medium">
                                <?php echo esc_html($cat->name); ?>
                            </a><?php if ($i < $cat_count) echo '<span class="text-slate-300">,</span>'; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tabs / Description -->
    <div class="mt-20 border-t border-slate-200 dark:border-slate-800">
        <?php
        $tabs = apply_filters('woocommerce_product_tabs', array());
        if (!empty($tabs)):
            ?>
            <div class="flex gap-10" role="tablist">
                <?php $first = true;
                foreach ($tabs as $key => $product_tab): ?>
                    <button
                        class="py-6 border-b-2 <?php echo $first ? 'border-primary text-slate-900 dark:text-white font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 font-medium hover:text-slate-900 dark:hover:text-white'; ?> text-base tab-button transition-all"
                        data-tab="<?php echo esc_attr($key); ?>" role="tab" aria-controls="tab-<?php echo esc_attr($key); ?>">
                        <?php
                        $tab_title = wp_kses_post(apply_filters('woocommerce_product_' . $key . '_tab_title', $product_tab['title'], $key));
                        echo $tab_title;
                        ?>
                    </button>
                    <?php $first = false; ?>
                <?php endforeach; ?>
            </div>

            <?php foreach ($tabs as $key => $product_tab): ?>
                <div class="tab-content py-10 <?php echo $key === array_key_first($tabs) ? '' : 'hidden'; ?>"
                    id="tab-<?php echo esc_attr($key); ?>" role="tabpanel">
                    <?php if ($key === 'description'): ?>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
                            <div class="md:col-span-2 space-y-6">
                                <?php
                                $default_desc = '';
                                if (isset($product_tab['callback'])) {
                                    ob_start();
                                    call_user_func($product_tab['callback'], $key, $product_tab);
                                    $default_desc = ob_get_clean();
                                }

                                $initial_desc = '';
                                if ($product->is_type('variable') && !empty($available_variations)) {
                                    $default_attributes = $product->get_default_attributes();
                                    if (!empty($default_attributes)) {
                                        foreach ($available_variations as $v) {
                                            $match = true;
                                            foreach ($default_attributes as $def_key => $def_val) {
                                                $attr_key = 'attribute_' . sanitize_title($def_key);
                                                if (isset($v['attributes'][$attr_key]) && $v['attributes'][$attr_key] !== '' && $v['attributes'][$attr_key] !== $def_val) {
                                                    $match = false;
                                                    break;
                                                }
                                            }
                                            if ($match && !empty($v['variation_description'])) {
                                                $initial_desc = $v['variation_description'];
                                                break;
                                            }
                                        }
                                    }
                                    if (empty($initial_desc) && !empty($available_variations[0]['variation_description'])) {
                                        $initial_desc = $available_variations[0]['variation_description'];
                                    }
                                }
                                ?>
                                <div id="tab-description-content" class="prose max-w-none text-slate-600 dark:text-slate-400 space-y-4" data-default-description="<?php echo esc_attr($default_desc); ?>">
                                    <?php
                                    if (!empty($initial_desc)) {
                                        echo $initial_desc;
                                    } else {
                                        echo $default_desc;
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="bg-slate-100 dark:bg-slate-900 p-8 rounded-xl flex flex-col gap-4 self-start">
                                <h4 class="font-bold text-slate-900 dark:text-white uppercase text-xs tracking-widest">
                                    <?php esc_html_e('Detalles Destacados', '_wt'); ?>
                                </h4>
                                <?php
                                $short_desc = $product->get_short_description();
                                // Extract <li> items from the short description
                                $feature_items = array();
                                if (!empty($short_desc)) {
                                    preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $short_desc, $matches);
                                    if (!empty($matches[1])) {
                                        $feature_items = $matches[1];
                                    } else {
                                        // No list markup — use the stripped plain text as one item
                                        $plain = trim(wp_strip_all_tags($short_desc));
                                        if ($plain) {
                                            $feature_items = array($plain);
                                        }
                                    }
                                }
                                if (!empty($feature_items)): ?>
                                    <ul class="space-y-4">
                                        <?php foreach ($feature_items as $item): ?>
                                            <li class="flex items-start gap-3">
                                                <?php echo wt_get_icon('check_circle', 'text-primary text-sm mt-1'); ?>
                                                <span class="text-sm text-slate-600 dark:text-slate-400">
                                                    <?php echo wp_kses_post($item); ?>
                                                </span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-sm text-slate-400 italic">
                                        <?php esc_html_e('Agrega una descripción corta al producto para mostrar sus características principales.', '_wt'); ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                        </div>
                    <?php elseif ($key === 'additional_information'): ?>
                        <div class="space-y-6">
                            <?php if ($product->is_type('variable')): ?>
                                <?php
                                $initial_var = !empty($available_variations) ? $available_variations[0] : null;
                                $initial_v_product = $initial_var ? wc_get_product($initial_var['variation_id']) : null;
                                
                                $init_weight = '';
                                if ($initial_v_product && $initial_v_product->get_weight()) {
                                    $init_weight = wc_format_weight($initial_v_product->get_weight());
                                } elseif ($product->get_weight()) {
                                    $init_weight = wc_format_weight($product->get_weight());
                                }

                                $init_dimensions = '';
                                if ($initial_v_product && $initial_v_product->has_dimensions()) {
                                    $init_dimensions = wc_format_dimensions($initial_v_product->get_dimensions(false));
                                } elseif ($product->has_dimensions()) {
                                    $init_dimensions = wc_format_dimensions($product->get_dimensions(false));
                                }

                                $product_attributes = $product->get_variation_attributes();
                                ?>
                                <table class="woocommerce-product-attributes shop_attributes" aria-label="<?php esc_attr_e('Product Details', 'woocommerce'); ?>">
                                    <tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--weight" id="attr-row-weight" style="<?php echo empty($init_weight) ? 'display: none;' : ''; ?>">
                                        <th class="woocommerce-product-attributes-item__label" scope="row"><?php esc_html_e('Peso', 'woocommerce'); ?></th>
                                        <td class="woocommerce-product-attributes-item__value" id="attr-val-weight"><?php echo esc_html($init_weight); ?></td>
                                    </tr>
                                    <tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--dimensions" id="attr-row-dimensions" style="<?php echo empty($init_dimensions) ? 'display: none;' : ''; ?>">
                                        <th class="woocommerce-product-attributes-item__label" scope="row"><?php esc_html_e('Dimensiones', 'woocommerce'); ?></th>
                                        <td class="woocommerce-product-attributes-item__value" id="attr-val-dimensions"><?php echo wp_kses_post($init_dimensions); ?></td>
                                    </tr>
                                    <?php
                                    if (!empty($product_attributes)):
                                        foreach ($product_attributes as $attribute_name => $options):
                                            $attr_slug = sanitize_title($attribute_name);
                                            $attr_label = wc_attribute_label($attribute_name);
                                            
                                            $attr_val_display = '';
                                            if ($initial_var && isset($initial_var['attributes']['attribute_' . $attr_slug])) {
                                                $raw_val = $initial_var['attributes']['attribute_' . $attr_slug];
                                                if (taxonomy_exists($attribute_name)) {
                                                    $term = get_term_by('slug', $raw_val, $attribute_name);
                                                    $attr_val_display = $term ? $term->name : $raw_val;
                                                } else {
                                                    $attr_val_display = apply_filters('woocommerce_variation_option_name', $raw_val, null, $attribute_name, $product);
                                                }
                                            }
                                            ?>
                                            <tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--attribute_<?php echo esc_attr($attr_slug); ?>" id="attr-row-<?php echo esc_attr($attr_slug); ?>" data-attribute="<?php echo esc_attr($attr_slug); ?>">
                                                <th class="woocommerce-product-attributes-item__label" scope="row"><?php echo esc_html($attr_label); ?></th>
                                                <td class="woocommerce-product-attributes-item__value" id="attr-val-<?php echo esc_attr($attr_slug); ?>"><?php echo esc_html($attr_val_display); ?></td>
                                            </tr>
                                        <?php endforeach;
                                    endif;
                                    ?>
                                </table>
                            <?php else: ?>
                                <?php
                                if (isset($product_tab['callback'])) {
                                    call_user_func($product_tab['callback'], $key, $product_tab);
                                }
                                ?>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="space-y-6">
                            <?php
                            if (isset($product_tab['callback'])) {
                                call_user_func($product_tab['callback'], $key, $product_tab);
                            }
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Related Products / Complete the look -->
    <div class="mt-16 mb-20">
        <?php
        $related_products = wc_get_related_products($product->get_id(), 4);
        if (!empty($related_products)):
            ?>
            <div class="flex justify-between items-end mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 dark:text-white">
                        <?php esc_html_e('También te podría gustar', '_wt'); ?>
                    </h2>
                    <p class="text-slate-500 text-sm mt-1">
                        <?php esc_html_e('Acompaña tu pedido con estas opciones recomendadas', '_wt'); ?>
                    </p>
                </div>
                <a class="text-primary font-bold text-sm hover:underline"
                    href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>">
                    <?php esc_html_e('Ver todo el menú', '_wt'); ?>
                </a>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <?php foreach ($related_products as $related_id):
                    $related_product = wc_get_product($related_id);
                    if (!$related_product)
                        continue;
                    $related_image = wp_get_attachment_image_url($related_product->get_image_id(), 'large');
                    ?>
                    <a href="<?php echo esc_url($related_product->get_permalink()); ?>" class="group cursor-pointer">
                        <div class="w-full bg-center bg-no-repeat aspect-square bg-cover rounded-xl mb-3 overflow-hidden"
                            style='background-image: url("<?php echo esc_url($related_image ?: wc_placeholder_img_src()); ?>");'>
                            <div class="w-full h-full bg-black/0 group-hover:bg-black/5 transition-all"></div>
                        </div>
                        <h3 class="text-slate-900 dark:text-white font-bold text-sm">
                            <?php echo esc_html($related_product->get_name()); ?>
                        </h3>
                        <p class="text-slate-500 text-sm">
                            <?php echo $related_product->get_price_html(); ?>
                        </p>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php /* Lógica de producto movida a assets/js/product.js */ ?>
<!--
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('.variations_form.cart');
        const mainImage = document.querySelector('.product-main-image');
        const thumbs = document.querySelectorAll('.product-thumb');
        let variationsImageMap = [];

        // Product Image Zoom Effect
        (function() {
            const container = document.getElementById('product-image-container');
            
            if (!container || !mainImage) return;

            const zoomLevel = 2;

            container.addEventListener('mousemove', function(e) {
                const rect = container.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                const xPercent = (x / rect.width) * 100;
                const yPercent = (y / rect.height) * 100;
                
                mainImage.style.transformOrigin = xPercent + '% ' + yPercent + '%';
                mainImage.style.transform = 'scale(' + zoomLevel + ')';
            });

            container.addEventListener('mouseleave', function() {
                mainImage.style.transform = 'scale(1)';
                mainImage.style.transformOrigin = 'center center';
            });

            container.addEventListener('mouseenter', function() {
                mainImage.style.transition = 'transform 0.1s ease-out';
            });
        })();

        if (form && mainImage) {
            try {
                const mapJson = form.getAttribute('data-variations_image_map');
                if (mapJson) {
                    variationsImageMap = JSON.parse(mapJson);
                }
            } catch (e) { }

            function getCurrentSelections() {
                const selects = form.querySelectorAll('select.wc-variation-select');
                const obj = {};
                selects.forEach(function (s) {
                    const name = s.getAttribute('name');
                    if (name && s.value) {
                        obj[name] = s.value;
                    }
                });
                return obj;
            }

            function normalizeForComparison(val) {
                return String(val).toLowerCase().trim();
            }

            function compareValues(val1, val2) {
                const normalized1 = normalizeForComparison(val1);
                const normalized2 = normalizeForComparison(val2);

                // Try exact match first
                if (normalized1 === normalized2) return true;

                // Try comparing slugs
                const slug1 = normalized1.replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
                const slug2 = normalized2.replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
                return slug1 === slug2;
            }

            function findVariationBySelection() {
                const current = getCurrentSelections();
                if (Object.keys(current).length === 0) return null;

                for (let i = 0; i < variationsImageMap.length; i++) {
                    const v = variationsImageMap[i];
                    const attrs = v.attributes || {};
                    let match = true;
                    let matchedKeys = 0;

                    // Check if all current selections match this variation
                    for (const key in current) {
                        if (attrs.hasOwnProperty(key)) {
                            if (compareValues(current[key], attrs[key])) {
                                matchedKeys++;
                            } else {
                                match = false;
                                break;
                            }
                        } else {
                            match = false;
                            break;
                        }
                    }

                    // Also check that we matched all required attributes
                    if (match && matchedKeys === Object.keys(current).length) {
                        return v;
                    }
                }
                return null;
            }

            function getValidValuesForAttribute(attributeName) {
                const current = getCurrentSelections();
                const validValues = new Set();

                // Look through all variations
                for (let i = 0; i < variationsImageMap.length; i++) {
                    const v = variationsImageMap[i];
                    const attrs = v.attributes || {};
                    let isCompatible = true;

                    // Check if all current selections (except the one we're checking) match
                    for (const key in current) {
                        if (key !== attributeName) {
                            if (attrs.hasOwnProperty(key)) {
                                if (!compareValues(current[key], attrs[key])) {
                                    isCompatible = false;
                                    break;
                                }
                            } else {
                                isCompatible = false;
                                break;
                            }
                        }
                    }

                    // If this variation is compatible with current selections, add its value for this attribute
                    if (isCompatible && attrs.hasOwnProperty(attributeName)) {
                        const rawVal = String(attrs[attributeName]).toLowerCase().trim();
                        const slugVal = rawVal.replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
                        validValues.add(rawVal);
                        validValues.add(slugVal);
                    }
                }

                return validValues;
            }

            function updateOptionStates() {
                // Update color options
                const colorOptions = document.querySelectorAll('.color-option');
                if (colorOptions.length > 0) {
                    const colorAttr = colorOptions[0].getAttribute('data-attribute');
                    const colorSelectName = 'attribute_' + (colorAttr.startsWith('attribute_') ? colorAttr.substring(10) : colorAttr);
                    const validColors = getValidValuesForAttribute(colorSelectName);

                    colorOptions.forEach(opt => {
                        const optValue = normalizeForComparison(opt.getAttribute('data-value'));
                        const isValid = validColors.has(optValue) || validColors.size === 0;
                        opt.disabled = !isValid;
                        opt.style.opacity = isValid ? '1' : '0.5';
                        opt.style.cursor = isValid ? 'pointer' : 'not-allowed';
                    });
                }

                // Update size options
                const sizeOptions = document.querySelectorAll('.size-option');
                if (sizeOptions.length > 0) {
                    const sizeAttr = sizeOptions[0].getAttribute('data-attribute');
                    const sizeSelectName = 'attribute_' + (sizeAttr.startsWith('attribute_') ? sizeAttr.substring(10) : sizeAttr);
                    const validSizes = getValidValuesForAttribute(sizeSelectName);

                    sizeOptions.forEach(opt => {
                        const optValue = normalizeForComparison(opt.getAttribute('data-value'));
                        const isValid = validSizes.has(optValue) || validSizes.size === 0;
                        opt.disabled = !isValid;
                        opt.style.opacity = isValid ? '1' : '0.5';
                        opt.style.cursor = isValid ? 'pointer' : 'not-allowed';
                    });
                }

                const genericContainers = document.querySelectorAll('.generic-attribute-container');
                genericContainers.forEach(container => {
                    const genericAttr = container.getAttribute('data-attribute');
                    const genericSelectName = 'attribute_' + (genericAttr.startsWith('attribute_') ? genericAttr.substring(10) : genericAttr);
                    const validValues = getValidValuesForAttribute(genericSelectName);
                    
                    const options = container.querySelectorAll('.generic-option');
                    options.forEach(opt => {
                        const optValue = normalizeForComparison(opt.getAttribute('data-value'));
                        const isValid = validValues.has(optValue) || validValues.size === 0;
                        opt.disabled = !isValid;
                        opt.style.opacity = isValid ? '1' : '0.5';
                        opt.style.cursor = isValid ? 'pointer' : 'not-allowed';
                    });
                });
            }

            function findVariationImage() {
                const variation = findVariationBySelection();
                return variation ? variation.image : null;
            }

            function updateMainImageFromVariation() {
                const imageUrl = findVariationImage();
                if (imageUrl) {
                    mainImage.style.backgroundImage = 'url("' + imageUrl + '")';
                } else {
                    const defaultUrl = mainImage.getAttribute('data-default-image');
                    if (defaultUrl) {
                        mainImage.style.backgroundImage = 'url("' + defaultUrl + '")';
                    }
                }
            }

            function setAttributeSelect(attributeName, value) {
                // Normalize attribute name: if it's "color" or "pa_color", convert to "attribute_color" or "attribute_pa_color"
                let selectName = attributeName;
                if (!selectName.startsWith('attribute_')) {
                    selectName = 'attribute_' + selectName;
                }
                const select = form.querySelector('select[name="' + selectName + '"]');
                if (select && value) {
                    // Check if the value exists in the select options
                    const optionExists = Array.from(select.options).some(opt => opt.value === value);
                    if (!optionExists) {
                        console.warn('Value "' + value + '" not found in select "' + selectName + '". Available values:', Array.from(select.options).map(o => o.value));
                    }
                    select.value = value;

                    // Trigger change event for WooCommerce (use jQuery if available for better compatibility)
                    if (typeof jQuery !== 'undefined') {
                        jQuery(select).trigger('change');
                    } else {
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        select.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                } else {
                    console.warn('Select not found:', selectName, 'or value is empty:', value);
                    console.log('Available selects:', Array.from(form.querySelectorAll('select.wc-variation-select')).map(s => s.getAttribute('name')));
                }
                // Small delay to ensure WooCommerce processes the change
                setTimeout(function () {
                    updateMainImageFromVariation();
                    updatePriceFromVariation();
                }, 200);
            }

            // Size buttons: sync with hidden select and update main image and price
            const sizeOptions = document.querySelectorAll('.size-option');
            const sizeLabel = document.querySelector('.size-selected-label');
            sizeOptions.forEach(option => {
                option.addEventListener('click', function () {
                    if (this.disabled) return; // Don't allow selecting disabled options
                    const attr = this.getAttribute('data-attribute');
                    const val = this.getAttribute('data-value');
                    const label = this.getAttribute('data-value-label') || val;
                    sizeOptions.forEach(opt => {
                        opt.classList.remove('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                        opt.classList.add('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                    });
                    this.classList.remove('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                    this.classList.add('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                    if (sizeLabel) sizeLabel.textContent = label;
                    setAttributeSelect(attr, val);
                    setTimeout(updateOptionStates, 250); // Update disabled states after selection
                });
            });

            // Color buttons: sync with hidden select and update main image
            const colorOptions = document.querySelectorAll('.color-option');
            const colorLabel = document.querySelector('.color-selected-label');
            colorOptions.forEach(option => {
                option.addEventListener('click', function () {
                    if (this.disabled) return; // Don't allow selecting disabled options
                    const attr = this.getAttribute('data-attribute');
                    const val = this.getAttribute('data-value');
                    const label = this.getAttribute('data-value-label') || val;
                    colorOptions.forEach(opt => {
                        opt.classList.remove('ring-primary');
                        opt.classList.add('ring-transparent');
                    });
                    this.classList.remove('ring-transparent');
                    this.classList.add('ring-primary');
                    if (colorLabel) colorLabel.textContent = label;
                    setAttributeSelect(attr, val);
                    setTimeout(updateOptionStates, 250); // Update disabled states after selection
                });
            });

            // Generic options: sync with hidden select and update main image
            const genericOptions = document.querySelectorAll('.generic-option');
            genericOptions.forEach(option => {
                option.addEventListener('click', function () {
                    if (this.disabled) return;
                    const container = this.closest('.generic-attribute-container');
                    const labelElement = container.querySelector('.generic-selected-label');
                    const attr = this.getAttribute('data-attribute');
                    const val = this.getAttribute('data-value');
                    const label = this.getAttribute('data-value-label') || val;
                    
                    container.querySelectorAll('.generic-option').forEach(opt => {
                        opt.classList.remove('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                        opt.classList.add('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                    });
                    
                    this.classList.remove('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                    this.classList.add('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                    
                    if (labelElement) labelElement.textContent = label;
                    
                    setAttributeSelect(attr, val);
                    setTimeout(updateOptionStates, 250);
                });
            });

            // Finish buttons: sync with hidden select and update main image
            const finishOptions = document.querySelectorAll('.finish-option');
            finishOptions.forEach(option => {
                option.addEventListener('click', function () {
                    const attr = this.getAttribute('data-attribute');
                    const val = this.getAttribute('data-value');
                    finishOptions.forEach(opt => {
                        opt.classList.remove('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                        opt.classList.add('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                    });
                    this.classList.remove('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                    this.classList.add('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                    setAttributeSelect(attr, val);
                });
            });

            // When hidden selects change (e.g. from WooCommerce script), update image and price
            form.querySelectorAll('select.wc-variation-select').forEach(function (select) {
                select.addEventListener('change', function () {
                    updateMainImageFromVariation();
                    updatePriceFromVariation();
                });
            });

            // Update price and stock badge when variation changes (WooCommerce hook)
            function updatePriceFromVariation() {
                const priceDisplay = document.querySelector('.product-price-display');
                const variationIdInput = form.querySelector('input[name="variation_id"]');
                const variation = findVariationBySelection();

                // Manually populate the variation ID for standard WooCommerce submission
                if (variationIdInput) {
                    variationIdInput.value = variation ? variation.variation_id : '0';
                }

                if (priceDisplay && variation && variation.price) {
                    priceDisplay.innerHTML = variation.price;
                } else if (priceDisplay && !variation) {
                    // Reset to default price if no variation selected
                    priceDisplay.innerHTML = '<?php echo esc_js($product->get_price_html()); ?>';
                }
            }

            // Use MutationObserver to watch for WooCommerce variation price/availability updates
            const variationContainer = document.querySelector('.woocommerce-variation');
            if (variationContainer) {
                const observer = new MutationObserver(function (mutations) {
                    updatePriceFromVariation();
                });
                observer.observe(variationContainer, { childList: true, subtree: true, characterData: true });
            }

            // Also listen for WooCommerce events if jQuery is available (more reliable)
            if (typeof jQuery !== 'undefined') {
                jQuery(document.body).on('found_variation', '.variations_form', function (event, variation) {
                    setTimeout(function () {
                        updatePriceFromVariation();
                    }, 50);
                });

                jQuery(document.body).on('reset_data', '.variations_form', function () {
                    const priceDisplay = document.querySelector('.product-price-display');
                    if (priceDisplay) {
                        priceDisplay.innerHTML = '<?php echo esc_js($product->get_price_html()); ?>';
                    }
                });

                // Also trigger on variation select change
                jQuery('.variations_form select').on('change', function () {
                    setTimeout(function () {
                        updatePriceFromVariation();
                    }, 50);
                });
            }

            // On load: if no variation selected yet, set first color so main image matches first variation
            setTimeout(function () {
                const currentSelections = getCurrentSelections();
                if (variationsImageMap.length > 0 && Object.keys(currentSelections).length === 0) {
                    const firstColorBtn = form.querySelector('.color-option');
                    const firstSizeBtn = form.querySelector('.size-option');

                    // Check if we have color options
                    if (firstColorBtn && !firstColorBtn.disabled) {
                        const attr = firstColorBtn.getAttribute('data-attribute');
                        const val = firstColorBtn.getAttribute('data-value');
                        if (attr && val) {
                            setAttributeSelect(attr, val);
                        }
                    }
                    // If no color but we have size options, select first size
                    else if (firstSizeBtn && !firstSizeBtn.disabled) {
                        const attr = firstSizeBtn.getAttribute('data-attribute');
                        const val = firstSizeBtn.getAttribute('data-value');
                        if (attr && val) {
                            setAttributeSelect(attr, val);
                        }
                    }
                } else if (Object.keys(currentSelections).length > 0) {
                    // If there's already a selection, update image
                    updateMainImageFromVariation();
                }
                // Update disabled states on load
                setTimeout(updateOptionStates, 250);
            });
        }

        // Gallery thumbnail click (simple products or when no variation image)
        thumbs.forEach(thumb => {
            thumb.addEventListener('click', function () {
                const imageUrl = this.dataset.image;
                if (mainImage && imageUrl) {
                    mainImage.style.backgroundImage = 'url("' + imageUrl + '")';
                    thumbs.forEach(t => {
                        t.classList.remove('border-primary');
                        t.classList.add('border-transparent');
                    });
                    this.classList.remove('border-transparent');
                    this.classList.add('border-primary');
                }
            });
        });

        // Quantity controls
        setTimeout(function () {
            const qtyInput = document.querySelector('.qty-input');
            const qtyMinus = document.querySelector('.qty-minus');
            const qtyPlus = document.querySelector('.qty-plus');
            if (qtyInput && qtyMinus && qtyPlus) {
                qtyMinus.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var current = parseInt(qtyInput.value, 10) || 1;
                    var min = parseInt(qtyInput.min, 10) || 1;
                    if (current > min) qtyInput.value = current - 1;
                });
                qtyPlus.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var current = parseInt(qtyInput.value, 10) || 1;
                    var max = parseInt(qtyInput.max, 10) || 9999;
                    if (current < max) qtyInput.value = current + 1;
                });
            }
        }, 100);

        // Tab switching
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabContents = document.querySelectorAll('.tab-content');
        tabButtons.forEach(button => {
            button.addEventListener('click', function () {
                var targetTab = this.dataset.tab;
                tabButtons.forEach(btn => {
                    btn.classList.remove('border-primary', 'text-slate-900', 'dark:text-white', 'font-bold');
                    btn.classList.add('border-transparent', 'text-slate-500', 'dark:text-slate-400', 'font-medium');
                });
                this.classList.remove('border-transparent', 'text-slate-500', 'dark:text-slate-400', 'font-medium');
                this.classList.add('border-primary', 'text-slate-900', 'dark:text-white', 'font-bold');
                tabContents.forEach(content => content.classList.add('hidden'));
                var targetContent = document.getElementById('tab-' + targetTab);
                if (targetContent) targetContent.classList.remove('hidden');
            });
        });

        // -----------------------------------------------
        // Star Rating: hover fills all stars up to hovered,
        // click locks the selection.
        // -----------------------------------------------
        (function () {
            var starLinks = document.querySelectorAll('.comment-form-rating p.stars a');
            var ratingSelect = document.querySelector('.comment-form-rating select[name="rating"]');
            var starsP = document.querySelector('.comment-form-rating p.stars');

            if (!starLinks.length || !starsP) return;

            starLinks.forEach(function (star, index) {
                star.addEventListener('mouseenter', function () {
                    starLinks.forEach(function (s, i) {
                        s.classList.toggle('active', i <= index);
                    });
                });

                star.addEventListener('mouseleave', function () {
                    if (!starsP.classList.contains('selected')) {
                        starLinks.forEach(function (s) { s.classList.remove('active'); });
                    } else {
                        var val = ratingSelect ? parseInt(ratingSelect.value, 10) : 0;
                        starLinks.forEach(function (s, i) {
                            s.classList.toggle('active', i < val);
                        });
                    }
                });

                star.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (ratingSelect) ratingSelect.value = index + 1;
                    starsP.classList.add('selected');
                    starLinks.forEach(function (s, i) {
                        s.classList.toggle('active', i <= index);
                    });
                });
            });
        })();

        // Handle hash navigation to reviews tab
        (function() {
            if (window.location.hash === '#tab-reviews') {
                // Find and click the reviews tab button
                var reviewsTabBtn = document.querySelector('.tab-button[data-tab="reviews"]');
                if (reviewsTabBtn) {
                    setTimeout(function() {
                        reviewsTabBtn.click();
                        var reviewsSection = document.getElementById('tab-reviews');
                        if (reviewsSection) {
                            reviewsSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }, 100);
                }
            }

            // Handle click on review links
            document.querySelectorAll('a[href="#tab-reviews"]').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    var reviewsTabBtn = document.querySelector('.tab-button[data-tab="reviews"]');
                    if (reviewsTabBtn) {
                        reviewsTabBtn.click();
                        var reviewsSection = document.getElementById('tab-reviews');
                        if (reviewsSection) {
                            reviewsSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }
                    window.location.hash = '#tab-reviews';
                });
            });
        })();
    });
</script>
-->

<?php if (false): /* ========================================================
 * MODAL RESERVA INLINE (PRESERVADO PARA USO FUTURO SI HEARTMADE PERMITE MÁS DE 1 RESERVA)
 * ======================================================== */ ?>
<!-- Modal de Reserva con Anticipación -->
<div id="modal-reserva" class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm opacity-0 pointer-events-none transition-all duration-300">
    <div class="relative w-full max-w-lg bg-surface dark:bg-slate-900 border border-outline-variant/30 dark:border-slate-800 rounded-3xl shadow-2xl p-6 sm:p-8 transform scale-95 transition-transform duration-300 max-h-[90vh] overflow-y-auto">
        <!-- Close button -->
        <button type="button" id="btn-cerrar-reserva" class="absolute top-5 right-5 text-secondary hover:text-on-surface p-2 rounded-full hover:bg-surface-container transition-colors" aria-label="<?php esc_attr_e('Cerrar', '_wt'); ?>">
            <?php echo wt_get_icon('close', 'text-xl'); ?>
        </button>

        <!-- Header -->
        <div class="flex items-center gap-3.5 mb-5 pr-8">
            <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center text-2xl flex-shrink-0">
                <?php echo wt_get_icon('calendar_month', 'text-2xl'); ?>
            </div>
            <div>
                <h3 class="font-headline-sm text-lg sm:text-xl font-bold text-on-surface"><?php esc_html_e('Reserva tu fecha especial', '_wt'); ?></h3>
                <p class="text-xs text-secondary mt-0.5"><?php esc_html_e('Asegura el cupo de horneado en nuestra cocina', '_wt'); ?></p>
            </div>
        </div>

        <!-- Explicación amigable y políticas estilo Magnolia -->
        <div class="space-y-3 mb-5">
            <div class="p-4 bg-surface-container-low dark:bg-slate-800/60 rounded-2xl border border-outline-variant/20 text-xs text-secondary dark:text-slate-300 leading-relaxed space-y-2">
                <div class="flex items-start gap-2">
                    <span class="text-primary font-bold text-sm leading-none">✓</span>
                    <p><strong><?php esc_html_e('Sin abono inicial:', '_wt'); ?></strong> <?php esc_html_e('Apartas tu cupo en el horno hoy sin pagar nada.', '_wt'); ?></p>
                </div>
                <div class="flex items-start gap-2">
                    <span class="text-primary font-bold text-sm leading-none">✓</span>
                    <p><strong><?php esc_html_e('Pago 24h antes por Nequi:', '_wt'); ?></strong> <?php esc_html_e('Transfieres el total a más tardar 24 horas antes de la fecha elegida para iniciar el horneado.', '_wt'); ?></p>
                </div>
                <div class="flex items-start gap-2">
                    <span class="text-primary font-bold text-sm leading-none">✓</span>
                    <p><strong><?php esc_html_e('Cupos limitados por día:', '_wt'); ?></strong> <?php esc_html_e('Máx. 12 tortas por día para garantizar calidad artesanal y horneado fresco.', '_wt'); ?></p>
                </div>
            </div>

            <?php
            $wa_number_modal = get_theme_mod('whatsapp_number', '+57 320 3769115');
            $wa_clean_modal = preg_replace('/[^0-9]/', '', $wa_number_modal);
            $wa_event_url = 'https://wa.me/' . $wa_clean_modal . '?text=' . rawurlencode('Hola Heartmade, deseo consultar disponibilidad para un evento especial o un pedido mayor a 12 tortas.');
            ?>
            <div class="px-3 py-2 bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50 rounded-xl flex items-center justify-between text-[11px] text-emerald-800 dark:text-emerald-300">
                <span><?php esc_html_e('¿Necesitas más de 12 tortas o un evento especial?', '_wt'); ?></span>
                <a href="<?php echo esc_url($wa_event_url); ?>" target="_blank" rel="noopener noreferrer" class="font-bold underline hover:text-emerald-950 flex items-center gap-1">
                    <?php esc_html_e('WhatsApp', '_wt'); ?> &rarr;
                </a>
            </div>
        </div>

        <!-- Selector de fecha -->
        <div class="mb-5">
            <label for="reserva-fecha-input" class="block text-xs font-bold uppercase tracking-wider text-secondary mb-2">
                <?php esc_html_e('Fecha de entrega deseada:', '_wt'); ?>
            </label>
            <div class="relative">
                <input type="date" id="reserva-fecha-input" 
                    min="<?php echo esc_attr(date_i18n('Y-m-d', strtotime('+' . WT_RESERVA_MIN_DIAS . ' days'))); ?>" 
                    max="<?php echo esc_attr(date_i18n('Y-m-d', strtotime('+' . WT_RESERVA_MAX_DIAS . ' days'))); ?>"
                    class="w-full bg-surface-container-lowest text-on-surface rounded-xl py-3 px-4 border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none font-medium text-sm transition-all" />
            </div>
            <p class="text-[11px] text-secondary mt-1.5 flex items-center justify-between">
                <span><?php printf(esc_html__('Antelación mínima: %d días.', '_wt'), WT_RESERVA_MIN_DIAS); ?></span>
                <span><?php printf(esc_html__('Hasta %d días en el futuro.', '_wt'), WT_RESERVA_MAX_DIAS); ?></span>
            </p>
        </div>

        <!-- Feedback de disponibilidad (Cargando / Éxito / Alerta) -->
        <div id="reserva-feedback" class="hidden mb-5 p-4 rounded-xl border text-xs transition-all"></div>

        <!-- Botón de Confirmación dentro del modal -->
        <div class="flex flex-col gap-2">
            <button type="button" id="btn-confirmar-reserva" disabled
                class="w-full py-3.5 px-6 rounded-xl bg-primary text-white font-bold text-sm shadow-md hover:bg-primary-container transition-all disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                <?php echo wt_get_icon('check_circle', 'text-lg'); ?>
                <span id="btn-confirmar-reserva-text"><?php esc_html_e('Elige una fecha para reservar', '_wt'); ?></span>
            </button>
            <p class="text-[11px] text-center text-secondary">
                <?php esc_html_e('Máximo 1 reserva activa por cliente en la web.', '_wt'); ?>
            </p>
        </div>
    </div>
</div>
<?php endif; /* FIN MODAL RESERVA PRESERVADO */ ?>

<?php do_action('woocommerce_after_single_product'); ?>