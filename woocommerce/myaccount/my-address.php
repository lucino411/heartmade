<?php
/**
 * My Addresses
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/my-address.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 2.6.0
 */

defined('ABSPATH') || exit;

$customer_id = get_current_user_id();

if (!wc_ship_to_billing_address_only() && wc_shipping_enabled()) {
    $get_addresses = apply_filters(
        'woocommerce_my_account_get_addresses',
        array(
            'shipping' => __('Shipping address', 'woocommerce'),
            'billing'  => __('Billing address', 'woocommerce'),
        ),
        $customer_id
    );
} else {
    $get_addresses = apply_filters(
        'woocommerce_my_account_get_addresses',
        array(
            'billing' => __('Billing address', 'woocommerce'),
        ),
        $customer_id
    );
}

$oldcol = 1;
$col = 1;
?>

<div class="mb-8 not-prose">
    <h1 class="text-3xl font-black tracking-tight text-slate-900 dark:text-white">
        <?php echo apply_filters('woocommerce_my_account_my_address_title', __('Addresses', 'woocommerce')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </h1>
    <p class="mt-2 text-slate-600 dark:text-slate-400 max-w-2xl">
        <?php echo apply_filters('woocommerce_my_account_my_address_description', esc_html__('The following addresses will be used on the checkout page by default.', 'woocommerce')); ?>
    </p>
</div>

<?php if (!wc_ship_to_billing_address_only() && wc_shipping_enabled()): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 not-prose">
    <?php endif; ?>

    <?php foreach ($get_addresses as $name => $address_title): ?>
        <?php
        $address = wc_get_account_formatted_address($name);
        $col = $col * -1;
        $icon = ($name === 'billing') ? 'receipt_long' : 'local_shipping';
        $action_label = $address ? __('Edit', 'woocommerce') : __('Add', 'woocommerce');
        $action_icon = $address ? 'edit' : 'add';
        ?>

        <div
            class="bg-white dark:bg-slate-900/50 rounded-xl border border-slate-200 dark:border-slate-800 p-4 md:p-6 flex flex-col h-full shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-2 text-primary min-w-0">
                    <?php echo wt_get_icon($icon); ?>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white leading-snug">
                        <?php echo esc_html($address_title); ?>
                    </h3>
                </div>
                <a href="<?php echo esc_url(wc_get_endpoint_url('edit-address', $name)); ?>"
                    aria-label="<?php echo esc_attr(sprintf('%s %s', $action_label, $address_title)); ?>"
                    title="<?php echo esc_attr($action_label); ?>"
                    class="flex-shrink-0 inline-flex items-center justify-center w-9 h-9 sm:w-auto sm:h-auto sm:px-3 sm:py-1.5 sm:gap-1.5 rounded-lg bg-primary/10 hover:bg-primary/15 dark:bg-primary/20 dark:hover:bg-primary/30 text-primary text-xs font-bold uppercase tracking-wider active:scale-95 transition-all">
                    <?php echo wt_get_icon($action_icon, 'text-base'); ?>
                    <span class="hidden sm:inline"><?php echo esc_html($action_label); ?></span>
                </a>
            </div>

            <div class="flex-1 space-y-1 text-slate-600 dark:text-slate-400 text-sm leading-relaxed">
                <?php if ($address): ?>
                    <address class="not-italic">
                        <?php echo wp_kses_post($address); ?>
                    </address>
                <?php else: ?>
                    <p class="italic opacity-50">
                        <?php esc_html_e('You have not set up this type of address yet.', 'woocommerce'); ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-50 dark:border-slate-800/50">
                <?php if ($name === 'billing'): ?>
                    <p class="text-xs text-slate-400 italic">
                        <?php esc_html_e('Esta dirección se asocia a tus métodos de pago.', '_wt'); ?>
                    </p>
                <?php else: ?>
                    <p class="text-xs text-slate-400 italic">
                        <?php esc_html_e('Dirección principal para la entrega de tus pedidos.', '_wt'); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

    <?php endforeach; ?>

    <?php if (!wc_ship_to_billing_address_only() && wc_shipping_enabled()): ?>
    </div>
<?php endif; ?>