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



<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
    <div class="lg:col-span-7 xl:col-span-8">
        <form class="woocommerce-cart-form" action="<?php echo esc_url(wc_get_cart_url()); ?>" method="post">
            <?php do_action('woocommerce_before_cart_table'); ?>

            <div class="@container">
                <div class="cart-section-main mb-8">
                    <!-- Título Carrito -->
                    <div class="flex flex-wrap justify-between items-center gap-3 pb-3 border-b border-slate-200/80 dark:border-slate-800 mb-5">
                        <div>
                            <h2 class="text-on-surface text-xl sm:text-2xl font-bold tracking-tight">
                                <?php esc_html_e('Carrito de compras', '_wt'); ?>
                            </h2>
                            <p class="text-sm text-secondary mt-1">
                                <?php esc_html_e('Revisa tus productos antes de finalizar la compra.', '_wt'); ?>
                            </p>
                        </div>
                        <span class="text-xs sm:text-sm font-semibold px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-secondary border border-slate-200/60 dark:border-slate-700/60">
                            <?php 
                            $count = (function_exists('WC') && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0;
                            printf(_n('%d artículo en tu bolsa', '%d artículos en tu bolsa', $count, '_wt'), $count); 
                            ?>
                        </span>
                    </div>

                    <div class="cart-group-box p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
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
                                    if (function_exists('WC') && WC()->cart) {
                                        foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
                                            wt_render_cart_item_row($cart_item_key, $cart_item, 'normal', false, true);
                                        }
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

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
            id="cart-summary-sidebar">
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