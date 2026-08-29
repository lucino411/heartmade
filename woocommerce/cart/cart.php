<?php
/**
 * Cart Page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart.php.
 *
 * @package WooCommerce\Templates
 * @version 10.1.0
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_cart'); ?>

<div class="flex flex-wrap gap-2 py-4">
    <a class="text-[#4c739a] text-sm font-medium hover:text-primary"
        href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', '_wt'); ?></a>
    <span class="text-[#4c739a] text-sm font-medium">/</span>
    <span
        class="text-[#0d141b] dark:text-slate-50 text-sm font-medium"><?php esc_html_e('Carrito de compras', '_wt'); ?></span>
</div>

<div class="flex flex-wrap justify-between items-end gap-3 py-6 border-b border-[#e7edf3] dark:border-slate-800 mb-8">
    <h1 class="text-[#0d141b] dark:text-white text-4xl font-black leading-tight tracking-[-0.033em]">
        <?php esc_html_e('Carrito de compras', '_wt'); ?>
    </h1>
    <p class="text-[#4c739a] text-lg" id="cart-items-count">
        <?php
        $count = WC()->cart->get_cart_contents_count();
        printf(_n('%d artículo en tu bolsa', '%d artículos en tu bolsa', $count, '_wt'), $count);
        ?>
    </p>
</div>

<div class="flex flex-col lg:flex-row gap-12">
    <div class="flex-grow">
        <form class="woocommerce-cart-form" action="<?php echo esc_url(wc_get_cart_url()); ?>" method="post">
            <?php do_action('woocommerce_before_cart_table'); ?>

            <div class="@container">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-separate border-spacing-y-4 woocommerce-cart-form__contents"
                        cellspacing="0">
                        <thead>
                            <tr class="text-[#4c739a] text-sm font-medium uppercase tracking-wider">
                                <th class="px-4 py-2 font-medium"><?php esc_html_e('Product', 'woocommerce'); ?></th>
                                <th class="px-4 py-2 font-medium"><?php esc_html_e('Price', 'woocommerce'); ?></th>
                                <th class="px-4 py-2 font-medium"><?php esc_html_e('Quantity', 'woocommerce'); ?></th>
                                <th class="px-4 py-2 font-medium text-right">
                                    <?php esc_html_e('Total', 'woocommerce'); ?>
                                </th>
                                <th class="px-4 py-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php do_action('woocommerce_before_cart_contents'); ?>

                            <?php
                            foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
                                $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
                                $product_id = apply_filters('woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key);
                                $product_name = apply_filters('woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key);

                                if ($_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters('woocommerce_cart_item_visible', true, $cart_item, $cart_item_key)) {
                                    $product_permalink = apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
                                    ?>
                                    <tr
                                        class="woocommerce-cart-form__cart-item bg-white dark:bg-slate-900/50 rounded-xl transition-shadow hover:shadow-sm <?php echo esc_attr(apply_filters('woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key)); ?>">

                                        <td class="px-4 py-6 rounded-l-xl product-name"
                                            data-title="<?php esc_attr_e('Product', 'woocommerce'); ?>">
                                            <div class="flex items-center gap-4">
                                                <div
                                                    class="h-24 w-24 flex-shrink-0 bg-center bg-no-repeat bg-cover rounded-lg bg-slate-100 dark:bg-slate-800">
                                                    <?php
                                                    $thumbnail = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image(), $cart_item, $cart_item_key);
                                                    if (!$product_permalink) {
                                                        echo $thumbnail; // PHPCS: XSS ok.
                                                    } else {
                                                        printf('<a href="%s" class="block w-full h-full">%s</a>', esc_url($product_permalink), $thumbnail); // PHPCS: XSS ok.
                                                    }
                                                    ?>
                                                </div>

                                                <div>
                                                    <?php
                                                    // ✅ Obtener nombre del producto PADRE (sin variaciones)
                                                    if ($_product->is_type('variation') && $_product->get_parent_id()) {
                                                        $parent_product = wc_get_product($_product->get_parent_id());
                                                        $product_name = $parent_product ? $parent_product->get_name() : $_product->get_name();
                                                    } else {
                                                        $product_name = $_product->get_name();
                                                    }

                                                    // ✅ Capitalizar el nombre del producto (ej: "tailored flax pants" → "Tailored Flax Pants")
                                                    $product_name = mb_convert_case($product_name, MB_CASE_TITLE, 'UTF-8');

                                                    // ✅ Nombre del producto SIN atributos
                                                    if (!$product_permalink) {
                                                        echo wp_kses_post('<p class="text-[#0d141b] dark:text-slate-50 font-bold text-lg">' . $product_name . '</p>');
                                                    } else {
                                                        echo wp_kses_post(sprintf(
                                                            '<a href="%s" class="text-[#0d141b] dark:text-slate-50 font-bold text-lg hover:text-primary transition-colors">%s</a>',
                                                            esc_url($product_permalink),
                                                            $product_name
                                                        ));
                                                    }

                                                    do_action('woocommerce_after_cart_item_name', $cart_item, $cart_item_key);

                                                    // ✅ Show product attributes
                                                    $item_data = array();
                                                    if (!empty($cart_item['variation']) && is_array($cart_item['variation'])) {
                                                        foreach ($cart_item['variation'] as $name => $value) {
                                                            $taxonomy = wc_attribute_taxonomy_name( str_replace( 'attribute_pa_', '', urldecode( $name ) ) );
                                                            if ( taxonomy_exists( $taxonomy ) ) {
                                                                $term = get_term_by( 'slug', $value, $taxonomy );
                                                                if ( ! is_wp_error( $term ) && $term && $term->name ) {
                                                                    $value = $term->name;
                                                                }
                                                                $label = wc_attribute_label( $taxonomy );
                                                            } else {
                                                                $value = apply_filters( 'woocommerce_variation_option_name', $value, null, $taxonomy, $_product );
                                                                $label = wc_attribute_label( str_replace( 'attribute_', '', $name ), $_product );
                                                            }
                                                            if ( '' === $value ) continue;
                                                            $item_data[] = $label . ': ' . $value;
                                                        }
                                                    } elseif ($_product->is_type('simple')) {
                                                        $subtitle = wt_get_product_card_subtitle($_product);
                                                        if ($subtitle) {
                                                            $item_data[] = $subtitle;
                                                        }
                                                    }
                                                    
                                                    if (!empty($item_data)) {
                                                        echo '<div class="text-secondary/80 font-label-md text-sm mt-1 mb-2 cart-item-variations">';
                                                        echo esc_html(implode(' | ', $item_data));
                                                        echo '</div>';
                                                    }

                                                    // Backorder notification
                                                    if ($_product->backorders_require_notification() && $_product->is_on_backorder($cart_item['quantity'])) {
                                                        echo wp_kses_post(apply_filters(
                                                            'woocommerce_cart_item_backorder_notification',
                                                            '<p class="backorder_notification text-xs italic mt-1">' . esc_html__('Available on backorder', 'woocommerce') . '</p>',
                                                            $product_id
                                                        ));
                                                    }
                                                    ?>
                                                </div>

                                            </div>
                                        </td>

                                        <td class="px-4 py-6 text-[#0d141b] dark:text-slate-50 font-medium product-price"
                                            data-title="<?php esc_attr_e('Price', 'woocommerce'); ?>">
                                            <?php
                                            echo apply_filters('woocommerce_cart_item_price', WC()->cart->get_product_price($_product), $cart_item, $cart_item_key); // PHPCS: XSS ok.
                                            ?>
                                        </td>

                                        <td class="px-4 py-6 product-quantity"
                                            data-title="<?php esc_attr_e('Quantity', 'woocommerce'); ?>">
                                            <?php
                                            if ($_product->is_sold_individually()) {
                                                $min_quantity = 1;
                                                $max_quantity = 1;
                                            } else {
                                                $min_quantity = 1;
                                                $max_quantity = $_product->get_max_purchase_quantity();
                                            }

                                            $product_quantity = woocommerce_quantity_input(
                                                array(
                                                    'input_name' => "cart[{$cart_item_key}][qty]",
                                                    'input_value' => $cart_item['quantity'],
                                                    'max_value' => $max_quantity,
                                                    'min_value' => $min_quantity,
                                                    'product_name' => $product_name,
                                                ),
                                                $_product,
                                                false
                                            );

                                            echo apply_filters('woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item); // PHPCS: XSS ok.
                                            ?>
                                        </td>

                                        <td class="px-4 py-6 text-right text-[#0d141b] dark:text-slate-50 font-bold product-subtotal"
                                            data-title="<?php esc_attr_e('Total', 'woocommerce'); ?>"
                                            data-cart-key="<?php echo esc_attr($cart_item_key); ?>">
                                            <?php
                                            echo apply_filters('woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal($_product, $cart_item['quantity']), $cart_item, $cart_item_key); // PHPCS: XSS ok.
                                            ?>
                                        </td>

                                        <td class="px-4 py-6 rounded-r-xl text-right product-remove">
                                            <?php
                                            echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                                'woocommerce_cart_item_remove_link',
                                                sprintf(
                                                    '<a href="%s" class="text-[#4c739a] hover:text-red-500 transition-colors" aria-label="%s" data-product_id="%s" data-product_sku="%s"><span class="material-symbols-outlined">delete</span></a>',
                                                    esc_url(wc_get_cart_remove_url($cart_item_key)),
                                                    /* translators: %s is the product name */
                                                    esc_attr(sprintf(__('Remove %s from cart', 'woocommerce'), wp_strip_all_tags($product_name))),
                                                    esc_attr($product_id),
                                                    esc_attr($_product->get_sku())
                                                ),
                                                $cart_item_key
                                            );
                                            ?>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            }
                            ?>

                            <?php do_action('woocommerce_cart_contents'); ?>

                            <tr class="actions-row">
                                <td colspan="5" class="px-4 py-6 actions">
                                    <div class="flex flex-col md:flex-row justify-end items-center gap-4">
                                        <?php do_action('woocommerce_cart_actions'); ?>

                                        <?php wp_nonce_field('woocommerce-cart', 'woocommerce-cart-nonce'); ?>
                                    </div>
                                </td>
                            </tr>

                            <?php do_action('woocommerce_after_cart_contents'); ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-8">
                    <a class="inline-flex items-center gap-2 text-primary font-medium hover:underline"
                        href="<?php echo esc_url(apply_filters('woocommerce_return_to_shop_redirect', wc_get_page_permalink('shop'))); ?>">
                        <span class="material-symbols-outlined text-sm">arrow_back</span>
                        <?php esc_html_e('Continue Shopping', '_wt'); ?>
                    </a>
                </div>
            </div>

            <?php do_action('woocommerce_after_cart_table'); ?>
        </form>
    </div>

    <aside class="w-full lg:w-96">
        <div
            class="sticky top-28 bg-white dark:bg-slate-900 p-8 rounded-xl border border-[#e7edf3] dark:border-slate-800 shadow-sm">
            <?php
            /**
             * Cart collaterals hook.
             *
             * @hooked woocommerce_cross_sell_display
             * @hooked woocommerce_cart_totals - 10
             */
            do_action('woocommerce_cart_collaterals');
            ?>
        </div>
    </aside>
</div>

<?php do_action('woocommerce_after_cart'); ?>