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

<nav class="flex flex-wrap gap-2 py-4 mb-2 items-center" aria-label="<?php esc_attr_e('Breadcrumb', 'woocommerce'); ?>">
    <a class="text-slate-500 dark:text-slate-400 text-sm font-medium leading-normal hover:text-primary transition-colors" href="<?php echo esc_url(home_url('/')); ?>">
        <?php esc_html_e('Home', 'woocommerce'); ?>
    </a>
    <span class="text-slate-400 text-sm font-medium leading-normal">/</span>
    <span class="text-slate-900 dark:text-white text-sm font-medium leading-normal">
        <?php esc_html_e('Carrito de compras', '_wt'); ?>
    </span>
</nav>

<?php
$groups = function_exists('wt_get_cart_groups') ? wt_get_cart_groups() : array('both' => false, 'has_normal' => true, 'has_reserva' => false);
$active_group = function_exists('wt_get_active_cart_group') ? wt_get_active_cart_group() : 'normal';

if (function_exists('wt_render_cart_both_groups_banner')) {
    echo wt_render_cart_both_groups_banner($groups);
} else {
    ?>
    <div id="cart-both-groups-banner-wrapper">
        <?php if (!empty($groups['both'])): ?>
        <div id="cart-both-groups-banner" class="mb-8 p-4 sm:p-5 rounded-2xl bg-amber-500/[0.08] dark:bg-amber-500/[0.12] border border-amber-300/60 dark:border-amber-700/50 text-amber-950 dark:text-amber-200 flex items-center gap-3.5 shadow-xs">
            <div class="w-9 h-9 rounded-full bg-amber-100 dark:bg-amber-900/60 flex items-center justify-center flex-shrink-0 text-lg">
                💡
            </div>
            <div class="text-sm sm:text-base leading-relaxed">
                <strong class="font-bold text-amber-950 dark:text-amber-100"><?php esc_html_e('Tienes productos para hoy y pedidos en reserva:', '_wt'); ?></strong>
                <span class="text-amber-900/90 dark:text-amber-200/90 ml-1"><?php esc_html_e('Selecciona con el botón circular qué pedido deseas tramitar. Los demás productos quedarán guardados en tu bolsa para tu próxima compra.', '_wt'); ?></span>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php
}
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
    <div class="lg:col-span-7 xl:col-span-8">
        <form class="woocommerce-cart-form" action="<?php echo esc_url(wc_get_cart_url()); ?>" method="post">
            <?php do_action('woocommerce_before_cart_table'); ?>

            <div class="@container">
                <!-- GRUPO 1: ENTREGA INMEDIATA (PAGAR YA) -->
                <?php if (!empty($groups['normal_items'])): ?>
                <div class="cart-section-normal mb-8">
                    <!-- Título Dinámico Carrito Pagar -->
                    <div class="flex flex-wrap justify-between items-center gap-3 pb-3 border-b border-slate-200/80 dark:border-slate-800 mb-5">
                        <div>
                            <h2 class="text-on-surface text-xl sm:text-2xl font-bold tracking-tight">
                                <?php echo esc_html(!empty($groups['both']) ? __('Carrito de compras (Pagar ya)', '_wt') : __('Carrito de compras', '_wt')); ?>
                            </h2>
                            <p class="text-sm text-secondary mt-1">
                                <?php esc_html_e('Productos listos para entrega inmediata o recogida hoy.', '_wt'); ?>
                            </p>
                        </div>
                        <span class="text-xs sm:text-sm font-semibold px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-secondary border border-slate-200/60 dark:border-slate-700/60">
                            <?php printf(_n('%d artículo en tu bolsa', '%d artículos en tu bolsa', $groups['normal_count'], '_wt'), $groups['normal_count']); ?>
                        </span>
                    </div>

                    <div class="cart-group-box p-4 sm:p-5 rounded-2xl border-2 transition-all duration-300 <?php echo ($active_group === 'normal') ? 'border-slate-900 dark:border-slate-100 bg-white dark:bg-slate-900 shadow-md ring-2 ring-slate-900/10 is-active-group' : 'border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 opacity-70 hover:opacity-100 is-inactive-group'; ?>" data-group="normal">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-separate border-spacing-y-3 woocommerce-cart-form__contents" cellspacing="0">
                                <thead>
                                    <tr class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm font-semibold uppercase tracking-wider border-b border-slate-100 dark:border-slate-800/80">
                                        <th class="px-3 sm:px-4 py-3 font-semibold"><?php esc_html_e('Product', 'woocommerce'); ?></th>
                                        <th class="px-3 sm:px-4 py-3 font-semibold"><?php esc_html_e('Price', 'woocommerce'); ?></th>
                                        <th class="px-3 sm:px-4 py-3 font-semibold text-center"><?php esc_html_e('Quantity', 'woocommerce'); ?></th>
                                        <th class="px-3 sm:px-4 py-3 font-semibold text-right"><?php esc_html_e('Total', 'woocommerce'); ?></th>
                                        <th class="px-3 sm:px-4 py-3"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    foreach ($groups['normal_items'] as $cart_item_key => $cart_item) {
                                        wt_render_cart_item_row($cart_item_key, $cart_item, 'normal', !empty($groups['both']), $active_group === 'normal');
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- GRUPO 2: PEDIDO EN RESERVA -->
                <?php if (!empty($groups['reserva_items'])): ?>
                <div class="cart-section-reserva mb-8">
                    <!-- Título Dinámico Carrito Reserva -->
                    <div class="flex flex-wrap justify-between items-center gap-3 pb-3 border-b border-slate-200/80 dark:border-slate-800 mb-5 <?php echo $groups['has_normal'] ? 'mt-10' : ''; ?>">
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h2 class="text-on-surface text-xl sm:text-2xl font-bold tracking-tight">
                                    <?php esc_html_e('Carrito de Reservas', '_wt'); ?>
                                </h2>
                                <?php if (!empty($groups['reserva_date'])): ?>
                                <span class="text-xs sm:text-sm font-bold px-3 py-1 rounded-full bg-primary/10 text-primary border border-primary/20 flex items-center gap-1.5">
                                    <?php echo wt_get_icon('calendar_month', 'text-xs'); ?>
                                    <span><?php echo esc_html(wt_format_reserva_date($groups['reserva_date'])); ?></span>
                                </span>
                                <?php endif; ?>
                            </div>
                            <p class="text-sm text-secondary mt-1">
                                <?php esc_html_e('Cupo apartado en horno. No pagas nada hoy; pagas 24 horas antes por Nequi.', '_wt'); ?>
                            </p>
                        </div>
                        <span class="text-xs sm:text-sm font-semibold px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-secondary border border-slate-200/60 dark:border-slate-700/60">
                            <?php printf(_n('%d artículo en reserva', '%d artículos en reserva', $groups['reserva_count'], '_wt'), $groups['reserva_count']); ?>
                        </span>
                    </div>

                    <div class="cart-group-box p-4 sm:p-5 rounded-2xl border-2 transition-all duration-300 <?php echo ($active_group === 'reserva') ? 'border-primary bg-primary/[0.03] dark:bg-primary/[0.08] shadow-md ring-2 ring-primary/20 is-active-group' : 'border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 opacity-70 hover:opacity-100 is-inactive-group'; ?>" data-group="reserva">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-separate border-spacing-y-3 woocommerce-cart-form__contents" cellspacing="0">
                                <thead>
                                    <tr class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm font-semibold uppercase tracking-wider border-b border-slate-100 dark:border-slate-800/80">
                                        <th class="px-3 sm:px-4 py-3 font-semibold"><?php esc_html_e('Product', 'woocommerce'); ?></th>
                                        <th class="px-3 sm:px-4 py-3 font-semibold"><?php esc_html_e('Price', 'woocommerce'); ?></th>
                                        <th class="px-3 sm:px-4 py-3 font-semibold text-center"><?php esc_html_e('Quantity', 'woocommerce'); ?></th>
                                        <th class="px-3 sm:px-4 py-3 font-semibold text-right"><?php esc_html_e('Total', 'woocommerce'); ?></th>
                                        <th class="px-3 sm:px-4 py-3"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    foreach ($groups['reserva_items'] as $cart_item_key => $cart_item) {
                                        wt_render_cart_item_row($cart_item_key, $cart_item, 'reserva', !empty($groups['both']), $active_group === 'reserva');
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="actions-wrapper flex justify-end mb-4">
                    <?php do_action('woocommerce_cart_actions'); ?>
                    <?php wp_nonce_field('woocommerce-cart', 'woocommerce-cart-nonce'); ?>
                </div>

                <div class="mt-4">
                    <a class="inline-flex items-center gap-2 text-sm font-semibold text-primary hover:text-primary/80 transition-colors"
                        href="<?php echo esc_url(apply_filters('woocommerce_return_to_shop_redirect', wc_get_page_permalink('shop'))); ?>">
                        <?php echo wt_get_icon('arrow_back', 'text-sm'); ?>
                        <?php esc_html_e('Continue Shopping', '_wt'); ?>
                    </a>
                </div>
            </div>

            <?php do_action('woocommerce_after_cart_table'); ?>
        </form>
    </div>

    <aside class="lg:col-span-5 xl:col-span-4 w-full">
        <div
            class="sticky top-28 bg-white dark:bg-slate-900 p-6 sm:p-7 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-sm transition-shadow hover:shadow-md"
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