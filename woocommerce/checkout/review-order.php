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
    <div class="space-y-6 mb-8">
        <?php
        do_action('woocommerce_review_order_before_cart_contents');

        foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
            $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);

            if ($_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters('woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key)) {
                ?>
                <div
                    class="<?php echo esc_attr(apply_filters('woocommerce_cart_item_class', 'flex gap-4', $cart_item, $cart_item_key)); ?>">
                    <div
                        class="relative flex-shrink-0 size-20 rounded-xl bg-slate-100 overflow-hidden border border-slate-100 dark:border-slate-800">
                        <?php
                        $thumbnail = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image(), $cart_item, $cart_item_key);
                        echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        ?>
                    </div>
                    <div class="flex flex-col justify-center flex-1 min-w-0">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white truncate capitalize">
                            <?php 
                            $product_name = apply_filters('woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key);
                            echo ucwords(strtolower($product_name)) . '&nbsp;';
                            ?>
                        </h3>
                        <?php echo wc_get_formatted_cart_item_data($cart_item); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                    <div class="flex flex-col justify-center items-end">
                        <span class="text-xs text-slate-500 mb-1">
                            <?php echo sprintf(esc_html__('Cantidad: %s', '_wt'), $cart_item['quantity']); ?>
                        </span>
                        <span class="text-sm font-bold text-slate-900 dark:text-white">
                            <?php echo apply_filters('woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal($_product, $cart_item['quantity']), $cart_item, $cart_item_key); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                    </div>
                </div>
                <?php
            }
        }

        do_action('woocommerce_review_order_after_cart_contents');
        ?>
    </div>

    <!-- Price Breakdown -->
    <div class="space-y-3 pt-6 border-t border-slate-100 dark:border-slate-800">
        <!-- Subtotal -->
        <div class="flex justify-between text-sm cart-subtotal">
            <span class="text-slate-500">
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
            <div class="flex justify-between text-sm shipping-section">
                <span class="text-slate-500">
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
                    } elseif ($has_methods) {
                        esc_html_e('Gratis', '_wt');
                    } else {
                        esc_html_e('Gratis', '_wt');
                    }
                    ?>
                </span>
            </div>
            <?php do_action('woocommerce_review_order_after_shipping'); ?>
        <?php endif; ?>

        <!-- Fees -->
        <?php foreach (WC()->cart->get_fees() as $fee): ?>
            <div class="flex justify-between text-sm fee">
                <span class="text-slate-500">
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
                        <span class="text-slate-500">
                            <?php echo esc_html($tax->label); ?>
                        </span>
                        <span class="font-medium text-slate-900 dark:text-white">
                            <?php echo wp_kses_post($tax->formatted_amount); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="flex justify-between text-sm tax-total">
                    <span class="text-slate-500">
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
        <div
            class="flex justify-between text-lg font-black pt-3 border-t border-slate-100 dark:border-slate-800 order-total">
            <span class="text-slate-900 dark:text-white uppercase tracking-tighter">
                <?php esc_html_e('Total', 'woocommerce'); ?>
            </span>
            <div class="text-slate-900 dark:text-white">
                <?php wc_cart_totals_order_total_html(); ?>
            </div>
        </div>
        <?php do_action('woocommerce_review_order_after_order_total'); ?>
    </div>

</div>