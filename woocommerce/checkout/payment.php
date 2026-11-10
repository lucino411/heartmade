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
    class="woocommerce-checkout-payment !bg-transparent pt-5 border-t border-slate-100 dark:border-slate-800 not-prose mt-1">
    <h2 class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2.5">
        <?php esc_html_e('Método de pago', '_wt'); ?>
    </h2>

    <?php if (WC()->cart->needs_payment()): ?>
        <ul class="wc_payment_methods payment_methods methods space-y-2">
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

    <div class="form-row place-order mt-4">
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

        <?php do_action('woocommerce_review_order_before_submit'); ?>

        <?php 
        $is_reserva_cart = function_exists('wt_cart_is_reserva') ? wt_cart_is_reserva() : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
        $order_button_text = $is_reserva_cart ? __('CONFIRMAR RESERVA', '_wt') : __('PAGAR', 'woocommerce');
        echo apply_filters('woocommerce_order_button_html', '<button type="submit" class="w-full bg-[#d23435] hover:bg-[#b8292a] text-white font-bold py-3.5 px-6 rounded-xl shadow-md shadow-[#d23435]/25 transition-all active:scale-[0.99] uppercase tracking-wider text-sm font-black cursor-pointer" style="background-color: #d23435;" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr($order_button_text) . '" data-value="' . esc_attr($order_button_text) . '">' . esc_html($order_button_text) . '</button>'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
        ?>

        <?php do_action('woocommerce_review_order_after_submit'); ?>

        <?php wp_nonce_field('woocommerce-process_checkout', 'woocommerce-process-checkout-nonce'); ?>

        <!-- Textos legales y tratamiento de datos unificados debajo del botón de acción -->
        <div class="checkout-legal-disclaimer text-[11px] text-slate-400 dark:text-slate-500 leading-normal text-center mt-3 space-y-1.5 px-2 [&_p]:text-[11px] [&_p]:leading-normal [&_p]:m-0 [&_a]:text-slate-600 dark:[&_a]:text-slate-300 [&_a]:underline hover:[&_a]:text-primary">
            <?php wc_get_template('checkout/terms.php'); ?>
            <p class="text-[10px] text-slate-400 dark:text-slate-500">
                <?php esc_html_e('Al finalizar el pedido, aceptas nuestros Términos de Servicio y Política de Privacidad.', '_wt'); ?>
            </p>
        </div>
    </div>
</div>
<?php
if (!is_ajax()) {
    do_action('woocommerce_review_order_after_payment');
}
