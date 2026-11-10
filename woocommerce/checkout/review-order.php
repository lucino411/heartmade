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
    <div class="space-y-3.5 mb-5">
        <?php
        do_action('woocommerce_review_order_before_cart_contents');

        foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
            $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);

            if ($_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters('woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key)) {
                // Obtener nombre base limpio sin el sufijo de variación
                if ($_product->is_type('variation') && $_product->get_parent_id()) {
                    $parent_product = wc_get_product($_product->get_parent_id());
                    $base_name = $parent_product ? $parent_product->get_name() : $_product->get_name();
                } else {
                    $base_name = $_product->get_name();
                }
                $product_name = apply_filters('woocommerce_cart_item_name', $base_name, $cart_item, $cart_item_key);
                $is_reserva = !empty($cart_item['is_reserva']);

                // Obtener opciones de variación o subtítulo del producto con sus etiquetas
                $item_options = array();
                $attribute_keys_shown = array('modalidad', 'fecha de entrega', 'opción', 'opcion');

                if (!empty($cart_item['variation']) && is_array($cart_item['variation'])) {
                    foreach ($cart_item['variation'] as $name => $value) {
                        $clean_name = str_replace('attribute_pa_', '', urldecode($name));
                        $clean_name = str_replace('attribute_', '', $clean_name);
                        $taxonomy = wc_attribute_taxonomy_name($clean_name);
                        $label = '';

                        if (taxonomy_exists($taxonomy)) {
                            $term = get_term_by('slug', $value, $taxonomy);
                            if (!is_wp_error($term) && $term && $term->name) {
                                $value = $term->name;
                            }
                            $label = wc_attribute_label($taxonomy);
                        } else {
                            $value = apply_filters('woocommerce_variation_option_name', $value, null, $taxonomy, $_product);
                            $label = wc_attribute_label($clean_name, $_product);
                        }

                        if ('' !== $value) {
                            $label_formatted = $label ? ucfirst(trim($label)) : '';
                            $item_options[] = $label_formatted ? ($label_formatted . ': ' . $value) : $value;
                            if ($label) {
                                $attribute_keys_shown[] = strtolower(trim($label));
                            }
                            $attribute_keys_shown[] = strtolower($clean_name);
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
                        if (!in_array($key_lower, $attribute_keys_shown, true)) {
                            $other_item_data[] = $data;
                        }
                    }
                }
                ?>
                <div class="<?php echo esc_attr(apply_filters('woocommerce_cart_item_class', 'flex gap-3.5 sm:gap-4 items-center p-3.5 sm:p-4 rounded-xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-800 transition-colors', $cart_item, $cart_item_key)); ?>">
                    <!-- Thumbnail -->
                    <div class="relative flex-shrink-0 w-16 h-16 sm:w-18 sm:h-18 rounded-xl bg-white dark:bg-slate-800 overflow-hidden border border-slate-200/80 dark:border-slate-700/60 shadow-2xs [&_img]:w-full [&_img]:h-full [&_img]:object-cover">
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

                    <!-- Details -->
                    <div class="flex-1 min-w-0">
                        <!-- Name & Subtotal -->
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-base font-bold text-slate-900 dark:text-white capitalize leading-snug line-clamp-2">
                                <?php echo esc_html(mb_convert_case($product_name, MB_CASE_TITLE, 'UTF-8')); ?>
                            </h3>
                            <span class="text-base font-black text-slate-900 dark:text-white flex-shrink-0 whitespace-nowrap ml-2">
                                <?php echo apply_filters('woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal($_product, $cart_item['quantity']), $cart_item, $cart_item_key); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                        </div>

                        <!-- Options & Units -->
                        <div class="flex flex-wrap items-center gap-2 mt-1.5 text-sm text-slate-600 dark:text-slate-400">
                            <?php if (!empty($item_options)): ?>
                                <span class="font-medium text-slate-700 dark:text-slate-300">
                                    <?php echo esc_html(implode(', ', $item_options)); ?>
                                </span>
                                <span class="text-slate-300 dark:text-slate-600">·</span>
                            <?php endif; ?>

                            <span class="font-medium text-slate-500 dark:text-slate-400">
                                <?php echo sprintf(esc_html__('%s unidad', '%s unidades', $cart_item['quantity'], '_wt'), $cart_item['quantity']); ?>
                            </span>

                            <?php if ($is_reserva): ?>
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-md bg-primary/10 text-primary border border-primary/20">
                                    <?php echo wt_get_icon('calendar_month', 'text-xs'); ?>
                                    <span><?php esc_html_e('Reserva (Pagas 24h antes)', '_wt'); ?></span>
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
                    </div>
                </div>
                <?php
            }
        }

        do_action('woocommerce_review_order_after_cart_contents');
        ?>
    </div>

    <?php
    // Bloque destacado para la fecha de entrega de la reserva
    $fecha_reserva_global = function_exists('wt_cart_has_reserva') ? wt_cart_has_reserva() : false;
    if ($fecha_reserva_global):
    ?>
        <div class="mb-6 p-4 rounded-xl bg-primary/[0.04] dark:bg-primary/[0.08] border border-primary/25">
            <div class="flex items-center gap-2 text-primary font-bold text-xs uppercase tracking-wider mb-1.5">
                <span class="text-base leading-none">📅</span>
                <span><?php esc_html_e('Fecha de entrega programada', '_wt'); ?></span>
            </div>
            <p class="text-base sm:text-lg font-black text-slate-900 dark:text-white capitalize leading-snug">
                <?php echo esc_html(function_exists('wt_format_reserva_date') ? wt_format_reserva_date($fecha_reserva_global) : $fecha_reserva_global); ?>
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                <?php esc_html_e('Cupo asegurado en cocina. Horneado fresco para este día.', '_wt'); ?>
            </p>
        </div>
    <?php endif; ?>

    <!-- Price Breakdown -->
    <div class="space-y-3.5 pt-5 border-t border-slate-200/80 dark:border-slate-800">
        <!-- Subtotal -->
        <div class="flex justify-between items-center text-sm cart-subtotal">
            <span class="text-slate-600 dark:text-slate-400 font-medium">
                <?php esc_html_e('Subtotal', 'woocommerce'); ?>
            </span>
            <span class="text-base font-semibold text-slate-900 dark:text-white">
                <?php wc_cart_totals_subtotal_html(); ?>
            </span>
        </div>

        <!-- Coupons -->
        <?php foreach (WC()->cart->get_coupons() as $code => $coupon): ?>
            <div class="flex justify-between items-center text-sm cart-discount coupon-<?php echo esc_attr(sanitize_title($code)); ?>">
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
            <div class="flex justify-between items-center text-sm shipping-section">
                <span class="text-slate-600 dark:text-slate-400 font-medium">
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
                        echo '<span class="inline-flex items-center text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/40">' . esc_html__('Gratis', '_wt') . '</span>';
                    }
                    ?>
                </span>
            </div>
            <?php do_action('woocommerce_review_order_after_shipping'); ?>
        <?php endif; ?>

        <!-- Fees -->
        <?php foreach (WC()->cart->get_fees() as $fee): ?>
            <div class="flex justify-between items-center text-sm fee">
                <span class="text-slate-600 dark:text-slate-400 font-medium">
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
                    <div class="flex justify-between items-center text-sm tax-rate tax-rate-<?php echo esc_attr(sanitize_title($code)); ?>">
                        <span class="text-slate-600 dark:text-slate-400 font-medium">
                            <?php echo esc_html($tax->label); ?>
                        </span>
                        <span class="font-medium text-slate-900 dark:text-white">
                            <?php echo wp_kses_post($tax->formatted_amount); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="flex justify-between items-center text-sm tax-total">
                    <span class="text-slate-600 dark:text-slate-400 font-medium">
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
            <div class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                <?php wc_cart_totals_order_total_html(); ?>
            </div>
        </div>
        <?php
        $is_reserva_cart = function_exists('wt_cart_is_reserva') ? wt_cart_is_reserva() : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
        if ($is_reserva_cart):
        ?>
            <p class="text-xs text-emerald-700 dark:text-emerald-400 font-semibold flex items-center gap-1.5 pt-1">
                <span class="text-sm">✓</span>
                <span><?php esc_html_e('Pagas $0 hoy (Pago 24h antes por Nequi)', '_wt'); ?></span>
            </p>
        <?php endif; ?>
        <?php do_action('woocommerce_review_order_after_order_total'); ?>
    </div>

</div>