<?php
/**
 * Checkout shipping form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-shipping.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 * @global WC_Checkout $checkout
 */

defined('ABSPATH') || exit;
?>
<div class="woocommerce-shipping-fields not-prose">
    <div class="shipping_address" style="display:none !important;">
        <?php do_action('woocommerce_before_checkout_shipping_form', $checkout); ?>
        <?php do_action('woocommerce_after_checkout_shipping_form', $checkout); ?>
    </div>
</div>
<div class="woocommerce-additional-fields not-prose">
    <?php do_action('woocommerce_before_order_notes', $checkout); ?>

    <?php if (apply_filters('woocommerce_enable_order_notes_field', 'yes' === get_option('woocommerce_enable_order_comments', 'yes'))): ?>

        <h2 class="text-xl font-bold text-slate-900 dark:text-white mb-6">
            <?php esc_html_e('Notas del pedido (opcional)', '_wt'); ?>
        </h2>

        <div class="space-y-4">
            <label class="block text-xs font-semibold text-slate-500 uppercase mb-1" for="order_notes">
                <?php esc_html_e('Instrucciones especiales para el envío', '_wt'); ?>
            </label>
            <textarea class="block w-full px-4 py-3 rounded-lg border border-slate-200 dark:border-slate-700 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-primary focus:border-primary placeholder-slate-400 sm:text-sm" id="order_notes" placeholder="<?php esc_attr_e('Escribe aquí cualquier nota o instrucción para tu pedido...', '_wt'); ?>" rows="4" name="order_comments"></textarea>
        </div>

    <?php endif; ?>

    <?php do_action('woocommerce_after_order_notes', $checkout); ?>
</div>