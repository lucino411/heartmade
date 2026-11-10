<?php
/**
 * Checkout Payment Section
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/payment.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.0.1
 */

defined('ABSPATH') || exit;

if (!is_ajax()) {
    do_action('woocommerce_review_order_before_payment');
}
?>
<div id="payment"
    class="woocommerce-checkout-payment !bg-transparent pt-8 border-t border-slate-100 dark:border-slate-800 not-prose">
    <h2 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-4">
        <?php esc_html_e('Método de pago', '_wt'); ?>
    </h2>

    <?php if (WC()->cart->needs_payment()): ?>
        <ul class="wc_payment_methods payment_methods methods space-y-3">
            <?php
            if (!empty($available_gateways)) {
                foreach ($available_gateways as $gateway) {
                    wc_get_template('checkout/payment-method.php', array('gateway' => $gateway));
                }
            } else {
                echo '<li class="woocommerce-notice woocommerce-notice--info woocommerce-info">' . apply_filters('woocommerce_no_available_payment_methods_message', WC()->customer->get_billing_country() ? esc_html__('Sorry, it seems that there are no available payment methods for your state. Please contact us if you require assistance or wish to make alternate arrangements.', 'woocommerce') : esc_html__('Please fill in your details above to see available payment methods.', 'woocommerce')) . '</li>'; // @codingStandardsIgnoreLine
            }
            ?>
        </ul>
    <?php endif; ?>

    <div class="form-row place-order mt-8">
        <noscript>
            <?php
            /* translators: $1 and $2 opening and closing emphasis tags respectively */
            printf(esc_html__('Since your browser does not support JavaScript, or it is disabled, please ensure you click the %1$sUpdate Totals%2$s button before placing your order. You may be charged more than the amount stated above if you fail to do so.', 'woocommerce'), '<em>', '</em>');
            ?>
            <br /><button type="submit" class="button alt" name="woocommerce_checkout_update_totals"
                value="<?php esc_attr_e('Update totals', 'woocommerce'); ?>">
                <?php esc_html_e('Update totals', 'woocommerce'); ?>
            </button>
        </noscript>

        <?php wc_get_template('checkout/terms.php'); ?>

        <?php do_action('woocommerce_review_order_before_submit'); ?>

        <?php 
        $is_reserva_cart = function_exists('wt_cart_is_reserva') ? wt_cart_is_reserva() : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
        $order_button_text = $is_reserva_cart ? __('CONFIRMAR RESERVA', '_wt') : __('PAGAR', 'woocommerce');
        echo apply_filters('woocommerce_order_button_html', '<button type="submit" class="w-full mt-8 hover:bg-[#d23435]/90 text-white font-bold py-4 rounded-xl shadow-lg shadow-[#d23435]/20 transition-all active:scale-[0.98] uppercase tracking-wider text-sm font-black" style="background-color: #d23435;" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr($order_button_text) . '" data-value="' . esc_attr($order_button_text) . '">' . esc_html($order_button_text) . '</button>'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
        ?>

        <?php do_action('woocommerce_review_order_after_submit'); ?>

        <?php wp_nonce_field('woocommerce-process_checkout', 'woocommerce-process-checkout-nonce'); ?>

        <p class="mt-4 text-xs text-center text-slate-500 leading-relaxed px-4">
            <?php esc_html_e('Al finalizar el pedido, aceptas nuestros Términos de Servicio y Política de Privacidad.', '_wt'); ?>
        </p>
    </div>
</div>
<?php
if (!is_ajax()) {
    do_action('woocommerce_review_order_after_payment');
}
