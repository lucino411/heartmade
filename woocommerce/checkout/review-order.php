<?php
/**
 * Review order table
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/review-order.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 5.2.0
 */

defined('ABSPATH') || exit;
?>
<div class="woocommerce-checkout-review-order-table not-prose">
    <!-- Product List -->
    <div class="space-y-3.5 mb-6">
        <?php
        do_action('woocommerce_review_order_before_cart_contents');

        foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
            $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);

            if ($_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters('woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key)) {
                $product_name = apply_filters('woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key);
                $is_reserva = !empty($cart_item['is_reserva']) && !empty($cart_item['fecha_entrega_reserva']);
                $fecha_reserva = $is_reserva ? $cart_item['fecha_entrega_reserva'] : '';

                // Obtener opciones de variación o subtítulo del producto
                $item_options = array();
                if (!empty($cart_item['variation']) && is_array($cart_item['variation'])) {
                    foreach ($cart_item['variation'] as $name => $value) {
                        $taxonomy = wc_attribute_taxonomy_name(str_replace('attribute_pa_', '', urldecode($name)));
                        if (taxonomy_exists($taxonomy)) {
                            $term = get_term_by('slug', $value, $taxonomy);
                            if (!is_wp_error($term) && $term && $term->name) {
                                $value = $term->name;
                            }
                        } else {
                            $value = apply_filters('woocommerce_variation_option_name', $value, null, $taxonomy, $_product);
                        }
                        if ('' !== $value) {
                            $item_options[] = $value;
                        }
                    }
                } elseif ($_product->is_type('simple')) {
                    $subtitle = function_exists('wt_get_product_card_subtitle') ? wt_get_product_card_subtitle($_product) : '';
                    if ($subtitle) {
                        $item_options[] = $subtitle;
                    }
                }

                // Identificar otros metadatos adicionales si existieran
                $other_item_data = array();
                $raw_item_data = apply_filters('woocommerce_get_item_data', array(), $cart_item);
                if (!empty($raw_item_data) && is_array($raw_item_data)) {
                    foreach ($raw_item_data as $data) {
                        $key_lower = strtolower(trim($data['key'] ?? ''));
                        if (!in_array($key_lower, array('modalidad', 'fecha de entrega', 'opción', 'opcion'), true)) {
                            $other_item_data[] = $data;
                        }
                    }
                }
                ?>
                <div class="<?php echo esc_attr(apply_filters('woocommerce_cart_item_class', 'flex gap-3 sm:gap-3.5 items-start p-3 sm:p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800/80 transition-colors', $cart_item, $cart_item_key)); ?>">
                    <!-- Thumbnail -->
                    <div class="relative flex-shrink-0 w-16 h-16 sm:w-20 sm:h-20 rounded-xl bg-white dark:bg-slate-800 overflow-hidden border border-slate-200/80 dark:border-slate-700/60 shadow-2xs [&_img]:w-full [&_img]:h-full [&_img]:object-cover">
                        <?php
                        $thumbnail = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image(), $cart_item, $cart_item_key);
                        echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        ?>
                        <?php if ($cart_item['quantity'] > 1): ?>
                            <span class="absolute top-1 right-1 bg-slate-900/85 backdrop-blur-xs text-white text-[10px] font-black rounded-full size-5 flex items-center justify-center shadow-xs">
                                <?php echo esc_html($cart_item['quantity']); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Product Details -->
                    <div class="flex-1 min-w-0">
                        <!-- Top Row: Name & Subtotal -->
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white capitalize leading-snug line-clamp-2">
                                <?php echo ucwords(strtolower($product_name)); ?>
                            </h3>
                            <span class="text-sm font-black text-slate-900 dark:text-white flex-shrink-0 whitespace-nowrap ml-1">
                                <?php echo apply_filters('woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal($_product, $cart_item['quantity']), $cart_item, $cart_item_key); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                        </div>

                        <!-- Middle Row: Badges, Options & Quantity -->
                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                            <?php foreach ($item_options as $option): ?>
                                <span class="inline-flex items-center text-xs font-medium text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-800/90 px-2 py-0.5 rounded-md border border-slate-200/80 dark:border-slate-700 shadow-2xs">
                                    <?php echo esc_html($option); ?>
                                </span>
                            <?php endforeach; ?>

                            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                                <?php echo sprintf(esc_html__('Cant: %s', '_wt'), $cart_item['quantity']); ?>
                            </span>

                            <?php if ($is_reserva): ?>
                                <span class="inline-flex items-center text-[11px] font-bold px-2 py-0.5 rounded-md bg-primary/10 text-primary border border-primary/20">
                                    <?php esc_html_e('Reserva', '_wt'); ?>
                                </span>
                            <?php endif; ?>

                            <?php if (!empty($other_item_data)): ?>
                                <?php foreach ($other_item_data as $data): ?>
                                    <span class="inline-flex items-center text-xs text-slate-600 dark:text-slate-400">
                                        <?php echo esc_html($data['key']); ?>: <?php echo wp_kses_post($data['display'] ?: $data['value']); ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Bottom Row: Scheduled Delivery Date (if reserva) -->
                        <?php if ($is_reserva && !empty($fecha_reserva)): ?>
                            <div class="mt-2.5 pt-2 border-t border-slate-200/60 dark:border-slate-700/60 flex items-center gap-1.5 text-xs text-slate-700 dark:text-slate-300">
                                <span class="text-sm">📅</span>
                                <span class="text-slate-500 dark:text-slate-400 text-[11px]"><?php esc_html_e('Entrega:', '_wt'); ?></span>
                                <strong class="font-bold text-slate-900 dark:text-slate-100 capitalize text-xs">
                                    <?php echo esc_html(function_exists('wt_format_reserva_date') ? wt_format_reserva_date($fecha_reserva) : $fecha_reserva); ?>
                                </strong>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
            }
        }

        do_action('woocommerce_review_order_after_cart_contents');
        ?>
    </div>

    <!-- Price Breakdown -->
    <div class="space-y-3 pt-5 border-t border-slate-200/80 dark:border-slate-800">
        <!-- Subtotal -->
        <div class="flex justify-between text-sm cart-subtotal">
            <span class="text-slate-500 dark:text-slate-400">
                <?php esc_html_e('Subtotal', 'woocommerce'); ?>
            </span>
            <span class="font-medium text-slate-900 dark:text-white">
                <?php wc_cart_totals_subtotal_html(); ?>
            </span>
        </div>

        <!-- Coupons -->
        <?php foreach (WC()->cart->get_coupons() as $code => $coupon): ?>
            <div class="flex justify-between text-sm cart-discount coupon-<?php echo esc_attr(sanitize_title($code)); ?>">
                <span class="text-primary italic font-medium">
                    <?php wc_cart_totals_coupon_label($coupon); ?>
                </span>
                <span class="font-medium text-primary">
                    <?php wc_cart_totals_coupon_html($coupon); ?>
                </span>
            </div>
        <?php endforeach; ?>

        <!-- Shipping -->
        <?php if (WC()->cart->needs_shipping() && WC()->cart->show_shipping()): ?>
            <?php do_action('woocommerce_review_order_before_shipping'); ?>
            <div class="flex justify-between text-sm items-center shipping-section">
                <span class="text-slate-500 dark:text-slate-400">
                    <?php esc_html_e('Envío', 'woocommerce'); ?>
                </span>
                <span class="font-medium text-slate-900 dark:text-white">
                    <?php
                    $packages = WC()->shipping()->get_packages();
                    $has_methods = false;
                    $shipping_total = 0;

                    foreach ($packages as $i => $package) {
                        if (!empty($package['rates'])) {
                            $has_methods = true;
                            foreach ($package['rates'] as $rate) {
                                if ($rate->cost > 0) {
                                    $shipping_total = max($shipping_total, $rate->cost);
                                }
                            }
                        }
                    }

                    if ($has_methods && $shipping_total > 0) {
                        echo wc_price($shipping_total);
                    } else {
                        echo '<span class="inline-flex items-center text-xs font-semibold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/40">' . esc_html__('Gratis', '_wt') . '</span>';
                    }
                    ?>
                </span>
            </div>
            <?php do_action('woocommerce_review_order_after_shipping'); ?>
        <?php endif; ?>

        <!-- Fees -->
        <?php foreach (WC()->cart->get_fees() as $fee): ?>
            <div class="flex justify-between text-sm fee">
                <span class="text-slate-500 dark:text-slate-400">
                    <?php echo esc_html($fee->name); ?>
                </span>
                <span class="font-medium text-slate-900 dark:text-white">
                    <?php wc_cart_totals_fee_html($fee); ?>
                </span>
            </div>
        <?php endforeach; ?>

        <!-- Taxes -->
        <?php if (wc_tax_enabled() && !WC()->cart->display_prices_including_tax()): ?>
            <?php if ('itemized' === get_option('woocommerce_tax_total_display')): ?>
                <?php foreach (WC()->cart->get_tax_totals() as $code => $tax): // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited ?>
                    <div class="flex justify-between text-sm tax-rate tax-rate-<?php echo esc_attr(sanitize_title($code)); ?>">
                        <span class="text-slate-500 dark:text-slate-400">
                            <?php echo esc_html($tax->label); ?>
                        </span>
                        <span class="font-medium text-slate-900 dark:text-white">
                            <?php echo wp_kses_post($tax->formatted_amount); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="flex justify-between text-sm tax-total">
                    <span class="text-slate-500 dark:text-slate-400">
                        <?php echo esc_html(WC()->countries->tax_or_vat()); ?>
                    </span>
                    <span class="font-medium text-slate-900 dark:text-white">
                        <?php wc_cart_totals_taxes_total_html(); ?>
                    </span>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Total -->
        <?php do_action('woocommerce_review_order_before_order_total'); ?>
        <div class="flex justify-between items-baseline pt-4 border-t border-slate-200/80 dark:border-slate-800 order-total">
            <span class="text-base font-bold text-slate-900 dark:text-white uppercase tracking-wider">
                <?php esc_html_e('Total', 'woocommerce'); ?>
            </span>
            <div class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white">
                <?php wc_cart_totals_order_total_html(); ?>
            </div>
        </div>
        <?php
        $is_reserva_cart = function_exists('wt_cart_has_reserva') && wt_cart_has_reserva();
        if ($is_reserva_cart):
        ?>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-snug">
                <?php esc_html_e('No pagas nada hoy. Cupo de horneado apartado. Se transfiere por Nequi 24h antes.', '_wt'); ?>
            </p>
        <?php endif; ?>
        <?php do_action('woocommerce_review_order_after_order_total'); ?>
    </div>

</div>