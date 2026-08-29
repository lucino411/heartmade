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
<li class="wc_payment_method payment_method_<?php echo esc_attr($gateway->id); ?> not-prose">
    <label for="payment_method_<?php echo esc_attr($gateway->id); ?>"
        class="flex items-center p-3 border rounded-xl cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-800 transition-all <?php echo $gateway->chosen ? 'border-[#F26F21] bg-[#F26F21]/5' : 'border-slate-200 dark:border-slate-800'; ?>">
        <input id="payment_method_<?php echo esc_attr($gateway->id); ?>" type="radio"
            class="input-radio h-4 w-4 text-[#F26F21] border-slate-300 focus:ring-[#F26F21]" name="payment_method"
            value="<?php echo esc_attr($gateway->id); ?>" <?php checked($gateway->chosen, true); ?>
        data-order_button_text="<?php echo esc_attr($gateway->order_button_text); ?>" />

        <div class="ml-3 flex items-center justify-between w-full">
            <span class="text-sm font-medium text-slate-900 dark:text-white">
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
            <?php if ($gateway->id === 'bacs'): ?>
                <span class="material-symbols-outlined text-slate-400 text-lg">account_balance</span>
            <?php elseif ($gateway->id === 'cod'): ?>
                <span class="material-symbols-outlined text-slate-400 text-lg">payments</span>
            <?php elseif ($gateway->id === 'paypal'): ?>
                <span class="text-[10px] text-slate-400 italic">Redirigir</span>
            <?php else: ?>
                <span class="material-symbols-outlined text-slate-400 text-lg">credit_card</span>
            <?php endif; ?>
        </div>
    </label>
    <?php if ($gateway->has_fields() || $gateway->get_description()): ?>
        <div class="payment_box payment_method_<?php echo esc_attr($gateway->id); ?> mt-3 p-4 bg-slate-50 dark:bg-slate-800/50 rounded-xl space-y-4"
            <?php if (!$gateway->chosen):  /* phpcs:ignore PHPCompatibility.FunctionDeclarations.NewReturnTypeDeclarations.voidFound */ ?>style="display:none;"
            <?php endif; ?>>
            <?php $gateway->payment_fields(); ?>
        </div>
    <?php endif; ?>
</li>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('input[name="payment_method"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.wc_payment_method label').forEach(function(label) {
                    label.classList.remove('border-[#F26F21]', 'bg-[#F26F21]/5');
                    label.classList.add('border-slate-200', 'dark:border-slate-800');
                });
                var selectedLabel = this.closest('label');
                if (selectedLabel) {
                    selectedLabel.classList.add('border-[#F26F21]', 'bg-[#F26F21]/5');
                    selectedLabel.classList.remove('border-slate-200', 'dark:border-slate-800');
                }
            });
        });
    });
</script>