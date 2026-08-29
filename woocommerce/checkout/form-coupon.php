<?php
/**
 * Checkout coupon form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-coupon.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.0.1
 */

defined('ABSPATH') || exit;

if (!wc_coupons_enabled()) { // @codingStandardsIgnoreLine
    return;
}

?>
<div class="checkout_coupon woocommerce-form-coupon mt-6 p-6 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-100 dark:border-slate-800/50 space-y-4"
    style="display:none">
    <p class="text-sm text-slate-600 dark:text-slate-400">
        <?php esc_html_e('Si tienes un código de cupón, por favor aplícalo abajo.', 'woocommerce'); ?>
    </p>

    <div class="flex flex-col sm:flex-row gap-3">
        <div class="flex-grow">
            <input type="text" name="coupon_code"
                class="input-text w-full px-4 py-3 rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:ring-primary focus:border-primary text-sm transition-all"
                placeholder="<?php esc_attr_e('Código de cupón', 'woocommerce'); ?>" id="coupon_code" value="" />
        </div>
        <button type="submit"
            class="button px-6 py-3 bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-bold rounded-xl hover:bg-slate-800 dark:hover:bg-slate-100 transition-all text-sm whitespace-nowrap"
            name="apply_coupon" value="<?php esc_attr_e('Aplicar cupón', 'woocommerce'); ?>">
            <?php esc_html_e('Aplicar cupón', 'woocommerce'); ?>
        </button>
    </div>
</div>