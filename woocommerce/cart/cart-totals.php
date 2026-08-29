<?php
/**
 * Cart totals
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart-totals.php.
 *
 * @package WooCommerce\Templates
 * @version 2.3.6
 */

defined('ABSPATH') || exit;

?>
<div class="cart_totals <?php echo (WC()->customer->has_calculated_shipping()) ? 'calculated_shipping' : ''; ?>">

    <?php do_action('woocommerce_before_cart_totals'); ?>

    <h2 class="text-[#0d141b] dark:text-white text-2xl font-bold mb-6"><?php esc_html_e('Order Summary', '_wt'); ?>
    </h2>

    <div class="space-y-4 mb-8">
        <!-- Subtotal -->
        <div class="flex justify-between items-center cart-subtotal">
            <span class="text-[#4c739a] font-medium"><?php esc_html_e('Subtotal', 'woocommerce'); ?></span>
            <span class="text-[#0d141b] dark:text-slate-50 font-bold"
                data-title="<?php esc_attr_e('Subtotal', 'woocommerce'); ?>"><?php wc_cart_totals_subtotal_html(); ?></span>
        </div>

        <!-- Coupons -->
        <?php foreach (WC()->cart->get_coupons() as $code => $coupon): ?>
            <div
                class="flex justify-between items-center cart-discount coupon-<?php echo esc_attr(sanitize_title($code)); ?>">
                <span class="text-[#4c739a] font-medium"><?php wc_cart_totals_coupon_label($coupon); ?></span>
                <span class="text-[#0d141b] dark:text-slate-50 font-bold"
                    data-title="<?php echo esc_attr(wc_cart_totals_coupon_label($coupon, false)); ?>"><?php wc_cart_totals_coupon_html($coupon); ?></span>
            </div>
        <?php endforeach; ?>

        <!-- Shipping -->
        <?php if (WC()->cart->needs_shipping() && WC()->cart->show_shipping()): ?>
            <?php do_action('woocommerce_cart_totals_before_shipping'); ?>
            <div class="flex justify-between items-center shipping">
                <span class="text-[#4c739a] font-medium"><?php esc_html_e('Envío', '_wt'); ?></span>
                <?php
                $packages = WC()->shipping->get_packages();
                foreach ($packages as $i => $package) {
                    $chosen_method = WC()->session->get('chosen_shipping_methods')[$i] ?? '';
                    $methods = $package['rates'];
                    foreach ($methods as $method) {
                        if ($chosen_method === $method->id || (empty($chosen_method) && $i === 0)) {
                            echo '<span class="text-[#0d141b] dark:text-slate-50 font-bold">' . wc_price($method->cost) . '</span>';
                            break;
                        }
                    }
                }
                ?>
            </div>
            <?php do_action('woocommerce_cart_totals_after_shipping'); ?>
        <?php elseif (WC()->cart->needs_shipping() && 'yes' === get_option('woocommerce_enable_shipping_calc')): ?>
            <div class="flex justify-between items-center shipping">
                <span class="text-[#4c739a] font-medium"><?php esc_html_e('Estimated Shipping', 'woocommerce'); ?></span>
                <span class="text-[#4c739a] font-medium italic"
                    data-title="<?php esc_attr_e('Shipping', 'woocommerce'); ?>"><?php esc_html_e('Calculated at checkout', '_wt'); ?></span>
            </div>
        <?php endif; ?>

        <!-- Fees -->
        <?php foreach (WC()->cart->get_fees() as $fee): ?>
            <div class="flex justify-between items-center fee">
                <span class="text-[#4c739a] font-medium"><?php echo esc_html($fee->name); ?></span>
                <span class="text-[#0d141b] dark:text-slate-50 font-bold"
                    data-title="<?php echo esc_attr($fee->name); ?>"><?php wc_cart_totals_fee_html($fee); ?></span>
            </div>
        <?php endforeach; ?>

        <!-- Taxes -->
        <?php
        if (wc_tax_enabled() && !WC()->cart->display_prices_including_tax()) {
            $taxable_address = WC()->customer->get_taxable_address();
            $estimated_text = '';

            if (WC()->customer->is_customer_outside_base() && !WC()->customer->has_calculated_shipping()) {
                /* translators: %s location. */
                $estimated_text = sprintf(' <small>' . esc_html__('(estimated for %s)', 'woocommerce') . '</small>', WC()->countries->estimated_for_prefix($taxable_address[0]) . WC()->countries->countries[$taxable_address[0]]);
            }

            if ('itemized' === get_option('woocommerce_tax_total_display')) {
                foreach (WC()->cart->get_tax_totals() as $code => $tax) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
                    ?>
                    <div class="flex justify-between items-center tax-rate tax-rate-<?php echo esc_attr(sanitize_title($code)); ?>">
                        <span
                            class="text-[#4c739a] font-medium"><?php echo esc_html($tax->label) . $estimated_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <span class="text-[#0d141b] dark:text-slate-50 font-bold"
                            data-title="<?php echo esc_attr($tax->label); ?>"><?php echo wp_kses_post($tax->formatted_amount); ?></span>
                    </div>
                    <?php
                }
            } else {
                ?>
                <div class="flex justify-between items-center tax-total">
                    <span
                        class="text-[#4c739a] font-medium"><?php echo esc_html(WC()->countries->tax_or_vat()) . $estimated_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <span class="text-[#0d141b] dark:text-slate-50 font-bold"
                        data-title="<?php echo esc_attr(WC()->countries->tax_or_vat()); ?>"><?php wc_cart_totals_taxes_total_html(); ?></span>
                </div>
                <?php
            }
        }
        ?>

        <?php do_action('woocommerce_cart_totals_before_order_total'); ?>

        <!-- Total -->
        <div class="pt-4 border-t border-[#e7edf3] dark:border-slate-800 flex justify-between items-center order-total">
            <span
                class="text-[#0d141b] dark:text-white text-xl font-black"><?php esc_html_e('Total', 'woocommerce'); ?></span>
            <span class="text-[#0d141b] dark:text-white text-2xl font-black"
                data-title="<?php esc_attr_e('Total', 'woocommerce'); ?>"><?php wc_cart_totals_order_total_html(); ?></span>
        </div>

        <?php do_action('woocommerce_cart_totals_after_order_total'); ?>
    </div>

    <div class="wc-proceed-to-checkout space-y-4">
        <!-- The button is wrapped in a hook-rendered element usually, but we want the styling -->
        <?php do_action('woocommerce_proceed_to_checkout'); ?>
    </div>

    <!-- Promo Code Section -->
    <?php if (wc_coupons_enabled()) { ?>
        <div class="mt-8 promo-code-section">
            <label for="coupon_code"
                class="block text-xs font-bold text-[#4c739a] uppercase tracking-wider mb-2"><?php esc_html_e('Have a promo code?', '_wt'); ?></label>
            <div class="flex gap-2">
                <input type="text" name="coupon_code"
                    class="flex-1 bg-background-light dark:bg-slate-800 border-none rounded-lg px-4 text-sm focus:ring-1 focus:ring-primary h-10"
                    id="coupon_code" value="" placeholder="<?php esc_attr_e('Enter code', '_wt'); ?>" />
                <button type="submit"
                    class="px-4 py-2 border border-[#cfdbe7] dark:border-slate-700 rounded-lg text-sm font-bold hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors h-10 button"
                    name="apply_coupon"
                    value="<?php esc_attr_e('Apply coupon', 'woocommerce'); ?>"><?php esc_html_e('Apply', 'woocommerce'); ?></button>
            </div>
            <?php do_action('woocommerce_cart_coupon'); ?>
        </div>
    <?php } ?>

    <!-- Trust Icons -->
    <div class="mt-8 pt-8 border-t border-[#e7edf3] dark:border-slate-800 flex justify-center gap-4">
        <div class="flex flex-col items-center gap-2 text-center">
            <span class="material-symbols-outlined text-primary">local_shipping</span>
            <span
                class="text-[10px] font-bold text-[#4c739a] uppercase"><?php esc_html_e('Envío gratis', '_wt'); ?></span>
        </div>
        <!-- <div class="flex flex-col items-center gap-2 text-center">
            <span class="material-symbols-outlined text-primary">verified_user</span>
            <span
                class="text-[10px] font-bold text-[#4c739a] uppercase"><?php // esc_html_e('2-Year Warranty', '_wt'); ?></span>
        </div> -->
    </div>

    <?php do_action('woocommerce_after_cart_totals'); ?>

</div>