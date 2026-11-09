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

    <?php
    $groups = function_exists('wt_get_cart_groups') ? wt_get_cart_groups() : array('both' => false, 'has_reserva' => false);
    $active_group = function_exists('wt_get_active_cart_group') ? wt_get_active_cart_group() : 'normal';
    ?>

    <h2 class="text-[#0d141b] dark:text-white text-2xl font-bold mb-4" id="summary-title">
        <?php echo esc_html(($active_group === 'reserva') ? __('Resumen de la reserva', '_wt') : __('Resumen del pedido', '_wt')); ?>
    </h2>

    <!-- Tarjeta informativa de la modalidad activa (Estilo AliExpress) -->
    <div id="cart-summary-mode-banner">
        <?php if ($active_group === 'reserva' && !empty($groups['reserva_date'])): ?>
            <div class="summary-reserva-badge p-4 bg-primary/[0.08] dark:bg-primary/20 border border-primary/30 rounded-xl mb-6">
                <div class="flex items-center gap-2 text-primary font-bold text-xs uppercase tracking-wider mb-1">
                    <?php echo wt_get_icon('calendar_month', 'text-base'); ?>
                    <span><?php esc_html_e('Tramitando Reserva', '_wt'); ?></span>
                </div>
                <p class="text-sm font-bold text-on-surface">
                    <?php echo esc_html(wt_format_reserva_date($groups['reserva_date'])); ?>
                </p>
                <p class="text-[11px] text-secondary mt-1.5 leading-snug">
                    <?php esc_html_e('No pagas nada hoy. Cupo asegurado en horno. Se transfiere por Nequi 24 horas antes.', '_wt'); ?>
                </p>
            </div>
        <?php elseif ($groups['both'] && $active_group === 'normal'): ?>
            <div class="summary-normal-badge p-3.5 bg-slate-100 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl mb-6 text-xs text-secondary flex items-start gap-2.5">
                <span class="text-base">🛍️</span>
                <div>
                    <span class="font-bold text-on-surface block"><?php esc_html_e('Tramitando Compra Inmediata', '_wt'); ?></span>
                    <span class="text-[11px] text-secondary"><?php esc_html_e('Productos listos para entrega habitual. Tu reserva sigue guardada en el carrito.', '_wt'); ?></span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="space-y-4 mb-8">
        <!-- Subtotal -->
        <div class="flex justify-between items-center cart-subtotal">
            <span class="text-[#4c739a] font-medium"><?php esc_html_e('Subtotal', 'woocommerce'); ?></span>
            <span class="text-[#0d141b] dark:text-slate-50 font-bold" id="summary-subtotal-val"
                data-title="<?php esc_attr_e('Subtotal', 'woocommerce'); ?>">
                <?php
                if ($groups['both']) {
                    echo wc_price(($active_group === 'reserva') ? $groups['reserva_subtotal'] : $groups['normal_subtotal']);
                } else {
                    wc_cart_totals_subtotal_html();
                }
                ?>
            </span>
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
            <span class="text-[#0d141b] dark:text-white text-2xl font-black" id="summary-total-val"
                data-title="<?php esc_attr_e('Total', 'woocommerce'); ?>">
                <?php
                if ($groups['both']) {
                    echo wc_price(($active_group === 'reserva') ? $groups['reserva_subtotal'] : $groups['normal_subtotal']);
                } else {
                    wc_cart_totals_order_total_html();
                }
                ?>
            </span>
        </div>

        <div id="summary-reserva-paytoday" class="<?php echo ($active_group === 'reserva') ? '' : 'hidden'; ?> mt-2 text-right">
            <span class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-100/70 dark:bg-emerald-950/40 px-2.5 py-1 rounded-full inline-block">
                <?php esc_html_e('Total a pagar hoy: $0 (Pagas 24h antes)', '_wt'); ?>
            </span>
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
            <?php echo wt_get_icon('local_shipping', 'text-primary'); ?>
            <span
                class="text-[10px] font-bold text-[#4c739a] uppercase"><?php esc_html_e('Envío gratis', '_wt'); ?></span>
        </div>
        <!-- <div class="flex flex-col items-center gap-2 text-center">
            <?php echo wt_get_icon('verified_user', 'text-primary'); ?>
            <span
                class="text-[10px] font-bold text-[#4c739a] uppercase"><?php // esc_html_e('2-Year Warranty', '_wt'); ?></span>
        </div> -->
    </div>

    <?php do_action('woocommerce_after_cart_totals'); ?>

</div>