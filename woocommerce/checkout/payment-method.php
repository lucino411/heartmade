<?php
/**
 * Output a single payment method
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/payment-method.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<li class="wc_payment_method payment_method_<?php echo esc_attr($gateway->id); ?> not-prose list-none">
    <?php
    $is_reserva_method = function_exists('wt_cart_is_reserva') ? wt_cart_is_reserva() : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
    ?>
    <label for="payment_method_<?php echo esc_attr($gateway->id); ?>"
        class="flex items-center p-3 sm:p-3.5 border rounded-xl cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-all <?php echo $gateway->chosen ? 'border-primary/50 bg-primary/[0.04] dark:bg-primary/[0.08] shadow-2xs' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/40'; ?>">
        <input id="payment_method_<?php echo esc_attr($gateway->id); ?>" type="radio"
            class="input-radio h-4 w-4 text-primary border-slate-300 focus:ring-primary focus:ring-offset-0 cursor-pointer" name="payment_method"
            value="<?php echo esc_attr($gateway->id); ?>" <?php checked($gateway->chosen, true); ?>
            data-order_button_text="<?php echo esc_attr($gateway->order_button_text); ?>" />

        <div class="ml-3 flex items-center justify-between w-full">
            <span class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white leading-tight">
                <?php 
                $title = $gateway->get_title();
                $translations = array(
                    'Direct bank transfer' => 'Transferencia bancaria',
                    'Cash on delivery' => 'Contra reembolso',
                    'PayPal' => 'PayPal',
                    'Credit Card' => 'Tarjeta de crédito',
                    'Bank Transfer' => 'Transferencia bancaria',
                    'Credit/Debit Card' => 'Tarjeta de crédito/débito',
                );
                echo isset($translations[$title]) ? esc_html($translations[$title]) : $title;
                ?>
            </span>
            <span class="text-slate-400 text-lg flex-shrink-0 ml-2">
                <?php if ($gateway->id === 'bacs'): ?>
                    <?php echo wt_get_icon('account_balance', 'text-slate-400 text-lg'); ?>
                <?php elseif ($gateway->id === 'cod'): ?>
                    <?php echo wt_get_icon('payments', 'text-slate-400 text-lg'); ?>
                <?php elseif ($gateway->id === 'paypal'): ?>
                    <span class="text-[10px] text-slate-400 italic">Redirigir</span>
                <?php else: ?>
                    <?php echo wt_get_icon('credit_card', 'text-slate-400 text-lg'); ?>
                <?php endif; ?>
            </span>
        </div>
    </label>
    <?php if ($gateway->has_fields() || $gateway->get_description()): ?>
        <?php if ($is_reserva_method): ?>
            <div class="payment_box payment_method_<?php echo esc_attr($gateway->id); ?> mt-2 p-3.5 bg-amber-500/[0.08] dark:bg-amber-500/[0.12] border border-amber-300/60 dark:border-amber-700/50 rounded-xl text-xs sm:text-[13px] text-amber-950 dark:text-amber-100 leading-relaxed shadow-2xs"
                <?php if (!$gateway->chosen): ?>style="display:none;"<?php endif; ?>>
                <div class="flex items-start gap-2">
                    <span class="text-sm leading-none mt-0.5 select-none">💡</span>
                    <div class="flex-1 min-w-0">
                        <?php $gateway->payment_fields(); ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="payment_box payment_method_<?php echo esc_attr($gateway->id); ?> mt-2 p-3.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/60 rounded-xl text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed space-y-2"
                <?php if (!$gateway->chosen): ?>style="display:none;"<?php endif; ?>>
                <?php $gateway->payment_fields(); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</li>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('input[name="payment_method"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.wc_payment_method label').forEach(function(label) {
                    label.classList.remove('border-primary', 'bg-primary/[0.04]');
                    label.classList.add('border-slate-200', 'dark:border-slate-800');
                });
                var selectedLabel = this.closest('label');
                if (selectedLabel) {
                    selectedLabel.classList.add('border-primary', 'bg-primary/[0.04]');
                    selectedLabel.classList.remove('border-slate-200', 'dark:border-slate-800');
                }
            });
        });
    });
</script>