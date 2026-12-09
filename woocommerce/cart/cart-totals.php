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
    $groups = function_exists('wt_get_cart_groups') ? wt_get_cart_groups() : array('both' => false, 'has_reserva' => false, 'normal_subtotal' => 0, 'reserva_subtotal' => 0, 'reserva_date' => '');
    $active_group = function_exists('wt_get_active_cart_group') ? wt_get_active_cart_group() : 'normal';
    ?>

    <h2 class="text-on-surface text-lg sm:text-xl font-bold tracking-tight pb-3 border-b border-slate-100 dark:border-slate-800 mb-5" id="summary-title">
        <?php echo esc_html(($active_group === 'reserva') ? __('Resumen de la reserva', '_wt') : __('Resumen del pedido', '_wt')); ?>
    </h2>

    <div class="space-y-3.5 mb-6">
        <!-- Subtotal -->
        <div class="flex justify-between items-center cart-subtotal">
            <span class="text-secondary text-sm font-medium"><?php esc_html_e('Subtotal', 'woocommerce'); ?></span>
            <span class="text-on-surface font-semibold text-sm sm:text-base" id="summary-subtotal-val"
                data-title="<?php esc_attr_e('Subtotal', 'woocommerce'); ?>">
                <?php
                if (!empty($groups['both'])) {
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
                <span class="text-secondary text-sm font-medium"><?php wc_cart_totals_coupon_label($coupon); ?></span>
                <span class="text-on-surface font-semibold text-sm sm:text-base"
                    data-title="<?php echo esc_attr(wc_cart_totals_coupon_label($coupon, false)); ?>"><?php wc_cart_totals_coupon_html($coupon); ?></span>
            </div>
        <?php endforeach; ?>

        <!-- Shipping -->
        <?php if (WC()->cart->needs_shipping() && WC()->cart->show_shipping()): ?>
            <?php do_action('woocommerce_cart_totals_before_shipping'); ?>
            <div class="flex justify-between items-center shipping">
                <span class="text-secondary text-sm font-medium"><?php esc_html_e('Envío', '_wt'); ?></span>
                <?php
                $packages = WC()->shipping->get_packages();
                foreach ($packages as $i => $package) {
                    $chosen_method = WC()->session->get('chosen_shipping_methods')[$i] ?? '';
                    $methods = $package['rates'];
                    foreach ($methods as $method) {
                        if ($chosen_method === $method->id || (empty($chosen_method) && $i === 0)) {
                            echo '<span class="text-on-surface font-semibold text-sm sm:text-base">' . wc_price($method->cost) . '</span>';
                            break;
                        }
                    }
                }
                ?>
            </div>
            <?php do_action('woocommerce_cart_totals_after_shipping'); ?>
        <?php elseif (WC()->cart->needs_shipping() && 'yes' === get_option('woocommerce_enable_shipping_calc')): ?>
            <div class="flex justify-between items-center shipping">
                <span class="text-secondary text-sm font-medium"><?php esc_html_e('Estimated Shipping', 'woocommerce'); ?></span>
                <span class="text-secondary text-sm font-medium italic"
                    data-title="<?php esc_attr_e('Shipping', 'woocommerce'); ?>"><?php esc_html_e('Calculated at checkout', '_wt'); ?></span>
            </div>
        <?php endif; ?>

        <!-- Fees -->
        <?php foreach (WC()->cart->get_fees() as $fee): ?>
            <div class="flex justify-between items-center fee">
                <span class="text-secondary text-sm font-medium"><?php echo esc_html($fee->name); ?></span>
                <span class="text-on-surface font-semibold text-sm sm:text-base"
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
                            class="text-secondary text-sm font-medium"><?php echo esc_html($tax->label) . $estimated_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <span class="text-on-surface font-semibold text-sm sm:text-base"
                            data-title="<?php echo esc_attr($tax->label); ?>"><?php echo wp_kses_post($tax->formatted_amount); ?></span>
                    </div>
                    <?php
                }
            } else {
                ?>
                <div class="flex justify-between items-center tax-total">
                    <span
                        class="text-secondary text-sm font-medium"><?php echo esc_html(WC()->countries->tax_or_vat()) . $estimated_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <span class="text-on-surface font-semibold text-sm sm:text-base"
                        data-title="<?php echo esc_attr(WC()->countries->tax_or_vat()); ?>"><?php wc_cart_totals_taxes_total_html(); ?></span>
                </div>
                <?php
            }
        }
        ?>

        <?php do_action('woocommerce_cart_totals_before_order_total'); ?>

        <!-- Total -->
        <div class="pt-4 border-t border-slate-200/80 dark:border-slate-800 flex justify-between items-baseline order-total">
            <span
                class="text-on-surface text-base sm:text-lg font-bold"><?php esc_html_e('Total', 'woocommerce'); ?></span>
            <span class="text-on-surface text-2xl font-black tracking-tight" id="summary-total-val"
                data-title="<?php esc_attr_e('Total', 'woocommerce'); ?>">
                <?php
                if (!empty($groups['both'])) {
                    echo wc_price(($active_group === 'reserva') ? $groups['reserva_subtotal'] : $groups['normal_subtotal']);
                } else {
                    wc_cart_totals_order_total_html();
                }
                ?>
            </span>
        </div>

        <div id="summary-normal-badge-bottom" class="<?php echo (!empty($groups['both']) && $active_group === 'normal') ? '' : 'hidden'; ?> mt-4 p-4 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80 rounded-xl flex items-start gap-3">
            <span class="text-xl leading-none">🛍️</span>
            <div class="leading-normal">
                <span class="font-bold text-on-surface block text-sm"><?php esc_html_e('Tramitando Pedido', '_wt'); ?></span>
                <span class="text-xs sm:text-sm text-secondary mt-0.5 block"><?php esc_html_e('Tu cupo en el horno se confirma al pagar (entrega en 24 horas). Tu reserva sigue guardada en el carrito.', '_wt'); ?></span>
            </div>
        </div>

        <div id="summary-reserva-badge-bottom" class="<?php echo ($active_group === 'reserva') ? '' : 'hidden'; ?> mt-4 p-4 bg-primary/[0.04] dark:bg-primary/[0.08] border border-primary/20 rounded-xl">
            <div class="flex items-center gap-1.5 text-primary font-bold text-xs uppercase tracking-wider mb-1">
                <?php echo wt_get_icon('calendar_month', 'text-sm'); ?>
                <span><?php esc_html_e('Tramitando Reserva', '_wt'); ?></span>
            </div>
            <p class="text-base font-bold text-on-surface<?php echo empty($groups['reserva_date']) ? ' hidden' : ''; ?>" id="summary-reserva-date-val">
                <?php echo !empty($groups['reserva_date']) ? esc_html(wt_format_reserva_date($groups['reserva_date'])) : ''; ?>
            </p>
            <p class="text-xs sm:text-sm text-secondary mt-1 leading-normal">
                <?php esc_html_e('Apartas tu cupo en el horno para una fecha futura sin pagar hoy. Elegirás la fecha en el siguiente paso y pagas por Nequi 24 horas antes.', '_wt'); ?>
            </p>
        </div>

        <?php do_action('woocommerce_cart_totals_after_order_total'); ?>
    </div>

    <div class="wc-proceed-to-checkout space-y-4">
        <?php do_action('woocommerce_proceed_to_checkout'); ?>
    </div>

    <!-- Promo Code Section -->
    <?php if (wc_coupons_enabled()) { ?>
        <div class="mt-6 pt-5 border-t border-slate-100 dark:border-slate-800 promo-code-section">
            <label for="coupon_code"
                class="block text-xs sm:text-sm font-bold text-secondary uppercase tracking-wider mb-2"><?php esc_html_e('¿Tienes un código de descuento?', '_wt'); ?></label>
            <div class="flex gap-2">
                <input type="text" name="coupon_code"
                    class="flex-1 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary h-11 transition-all"
                    id="coupon_code" value="" placeholder="<?php esc_attr_e('Ingresar código', '_wt'); ?>" />
                <button type="submit"
                    class="px-5 py-2 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors h-11 text-on-surface button"
                    name="apply_coupon"
                    value="<?php esc_attr_e('Apply coupon', 'woocommerce'); ?>"><?php esc_html_e('Aplicar', '_wt'); ?></button>
            </div>
            <?php do_action('woocommerce_cart_coupon'); ?>
        </div>
    <?php } ?>

    <!-- Trust Icons -->
    <div class="mt-6 pt-5 border-t border-slate-100 dark:border-slate-800">
        <div class="flex items-center justify-center gap-2 text-xs sm:text-sm font-medium text-secondary/80 bg-slate-50 dark:bg-slate-800/40 py-2.5 px-4 rounded-xl border border-slate-100 dark:border-slate-800/80">
            <?php echo wt_get_icon('local_shipping', 'text-primary text-base'); ?>
            <span><?php esc_html_e('Envío gratis en compras seleccionadas', '_wt'); ?></span>
        </div>
    </div>

    <?php do_action('woocommerce_after_cart_totals'); ?>

</div>
