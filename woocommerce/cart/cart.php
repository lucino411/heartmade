<?php
/**
 * Cart Page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart.php.
 *
 * @package WooCommerce\Templates
 * @version 10.1.0
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_cart'); ?>

<div class="flex flex-wrap gap-2 py-4">
    <a class="text-[#4c739a] text-sm font-medium hover:text-primary"
        href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', '_wt'); ?></a>
    <span class="text-[#4c739a] text-sm font-medium">/</span>
    <span
        class="text-[#0d141b] dark:text-slate-50 text-sm font-medium"><?php esc_html_e('Carrito de compras', '_wt'); ?></span>
</div>

<div class="flex flex-wrap justify-between items-end gap-3 py-6 border-b border-[#e7edf3] dark:border-slate-800 mb-8">
    <h1 class="text-[#0d141b] dark:text-white text-4xl font-black leading-tight tracking-[-0.033em]">
        <?php esc_html_e('Carrito de compras', '_wt'); ?>
    </h1>
    <p class="text-[#4c739a] text-lg" id="cart-items-count">
        <?php
        $count = WC()->cart->get_cart_contents_count();
        printf(_n('%d artículo en tu bolsa', '%d artículos en tu bolsa', $count, '_wt'), $count);
        ?>
    </p>
</div>

<div class="flex flex-col lg:flex-row gap-12">
    <div class="flex-grow">
        <?php
        $groups = function_exists('wt_get_cart_groups') ? wt_get_cart_groups() : array('both' => false, 'has_normal' => true, 'has_reserva' => false);
        $active_group = function_exists('wt_get_active_cart_group') ? wt_get_active_cart_group() : 'normal';
        ?>

        <form class="woocommerce-cart-form" action="<?php echo esc_url(wc_get_cart_url()); ?>" method="post">
            <?php do_action('woocommerce_before_cart_table'); ?>

            <div class="@container">
                <?php if ($groups['both']): ?>
                <!-- Notificación explicativa estilo AliExpress -->
                <div class="mb-6 p-4 rounded-2xl bg-amber-50/90 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/40 text-xs text-amber-950 dark:text-amber-200 flex items-center justify-between gap-3 shadow-sm">
                    <div class="flex items-center gap-2.5">
                        <span class="text-base">💡</span>
                        <span><strong><?php esc_html_e('Tienes productos para hoy y pedidos en reserva:', '_wt'); ?></strong> <?php esc_html_e('Selecciona qué grupo deseas tramitar. Los demás productos quedarán guardados en tu bolsa para tu próxima compra.', '_wt'); ?></span>
                    </div>
                </div>
                <?php endif; ?>

                <!-- GRUPO 1: ENTREGA INMEDIATA (PAGAR YA) -->
                <?php if (!empty($groups['normal_items'])): ?>
                <div class="cart-group-box mb-8 p-5 sm:p-6 rounded-3xl border-2 transition-all duration-300 <?php echo ($active_group === 'normal') ? 'border-slate-900 dark:border-slate-100 bg-white dark:bg-slate-900 shadow-md ring-2 ring-slate-900/10' : 'border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 opacity-70 hover:opacity-100'; ?>" data-group="normal">
                    <?php if ($groups['both']): ?>
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100 dark:border-slate-800">
                        <label class="flex items-center gap-3.5 cursor-pointer select-none">
                            <input type="radio" name="wt_cart_group_select" value="normal" <?php checked($active_group, 'normal'); ?> class="w-5 h-5 text-primary border-slate-300 focus:ring-primary radio-cart-group">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-base sm:text-lg text-on-surface"><?php esc_html_e('Entrega Inmediata (Pagar ya)', '_wt'); ?></span>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                    <?php printf(_n('%d artículo', '%d artículos', $groups['normal_count'], '_wt'), $groups['normal_count']); ?>
                                </span>
                            </div>
                        </label>
                        <span class="text-sm font-bold text-on-surface"><?php echo wc_price($groups['normal_subtotal']); ?></span>
                    </div>
                    <?php endif; ?>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-separate border-spacing-y-4 woocommerce-cart-form__contents" cellspacing="0">
                            <thead>
                                <tr class="text-[#4c739a] text-sm font-medium uppercase tracking-wider">
                                    <th class="px-4 py-2 font-medium"><?php esc_html_e('Product', 'woocommerce'); ?></th>
                                    <th class="px-4 py-2 font-medium"><?php esc_html_e('Price', 'woocommerce'); ?></th>
                                    <th class="px-4 py-2 font-medium"><?php esc_html_e('Quantity', 'woocommerce'); ?></th>
                                    <th class="px-4 py-2 font-medium text-right"><?php esc_html_e('Total', 'woocommerce'); ?></th>
                                    <th class="px-4 py-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                foreach ($groups['normal_items'] as $cart_item_key => $cart_item) {
                                    wt_render_cart_item_row($cart_item_key, $cart_item);
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- GRUPO 2: PEDIDO EN RESERVA -->
                <?php if (!empty($groups['reserva_items'])): ?>
                <div class="cart-group-box mb-8 p-5 sm:p-6 rounded-3xl border-2 transition-all duration-300 <?php echo ($active_group === 'reserva') ? 'border-primary bg-primary/[0.03] dark:bg-primary/[0.08] shadow-md ring-2 ring-primary/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 opacity-70 hover:opacity-100'; ?>" data-group="reserva">
                    <?php if ($groups['both']): ?>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 mb-4 border-b border-slate-100 dark:border-slate-800 gap-2">
                        <label class="flex items-center gap-3.5 cursor-pointer select-none">
                            <input type="radio" name="wt_cart_group_select" value="reserva" <?php checked($active_group, 'reserva'); ?> class="w-5 h-5 text-primary border-slate-300 focus:ring-primary radio-cart-group">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-base sm:text-lg text-on-surface"><?php esc_html_e('Pedido en Reserva', '_wt'); ?></span>
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-primary/10 text-primary flex items-center gap-1">
                                    <?php echo wt_get_icon('calendar_month', 'text-xs'); ?>
                                    <span><?php echo esc_html(wt_format_reserva_date($groups['reserva_date'])); ?></span>
                                </span>
                            </div>
                        </label>
                        <span class="text-sm font-bold text-primary sm:text-right"><?php echo wc_price($groups['reserva_subtotal']); ?></span>
                    </div>
                    <p class="text-xs text-secondary mb-4 pl-8">
                        <?php esc_html_e('Pagas 24 horas antes por Nequi para hornear fresco. Cupo apartado en cocina.', '_wt'); ?>
                    </p>
                    <?php endif; ?>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-separate border-spacing-y-4 woocommerce-cart-form__contents" cellspacing="0">
                            <thead>
                                <tr class="text-[#4c739a] text-sm font-medium uppercase tracking-wider">
                                    <th class="px-4 py-2 font-medium"><?php esc_html_e('Product', 'woocommerce'); ?></th>
                                    <th class="px-4 py-2 font-medium"><?php esc_html_e('Price', 'woocommerce'); ?></th>
                                    <th class="px-4 py-2 font-medium"><?php esc_html_e('Quantity', 'woocommerce'); ?></th>
                                    <th class="px-4 py-2 font-medium text-right"><?php esc_html_e('Total', 'woocommerce'); ?></th>
                                    <th class="px-4 py-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                foreach ($groups['reserva_items'] as $cart_item_key => $cart_item) {
                                    wt_render_cart_item_row($cart_item_key, $cart_item);
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <div class="actions-wrapper flex justify-end mb-6">
                    <?php do_action('woocommerce_cart_actions'); ?>
                    <?php wp_nonce_field('woocommerce-cart', 'woocommerce-cart-nonce'); ?>
                </div>

                <div class="mt-4">
                    <a class="inline-flex items-center gap-2 text-primary font-medium hover:underline"
                        href="<?php echo esc_url(apply_filters('woocommerce_return_to_shop_redirect', wc_get_page_permalink('shop'))); ?>">
                        <?php echo wt_get_icon('arrow_back', 'text-sm'); ?>
                        <?php esc_html_e('Continue Shopping', '_wt'); ?>
                    </a>
                </div>
            </div>

            <?php do_action('woocommerce_after_cart_table'); ?>
        </form>
    </div>

    <aside class="w-full lg:w-96">
        <div
            class="sticky top-28 bg-white dark:bg-slate-900 p-8 rounded-xl border border-[#e7edf3] dark:border-slate-800 shadow-sm"
            id="cart-summary-sidebar"
            data-subtotal-normal="<?php echo esc_attr($groups['normal_subtotal']); ?>"
            data-subtotal-reserva="<?php echo esc_attr($groups['reserva_subtotal']); ?>">
            <?php
            /**
             * Cart collaterals hook.
             *
             * @hooked woocommerce_cross_sell_display
             * @hooked woocommerce_cart_totals - 10
             */
            do_action('woocommerce_cart_collaterals');
            ?>
        </div>
    </aside>
</div>

<?php do_action('woocommerce_after_cart'); ?>