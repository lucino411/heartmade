<?php
/**
 * My Account page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/my-account.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

defined('ABSPATH') || exit;
?>

<div class="max-w-[1504px] mx-auto px-4 md:px-10 py-6 md:py-20 transition-all duration-300">

    <!-- Page Title -->
    <div class="mb-8 md:mb-16 not-prose">
        <h1 class="text-4xl md:text-5xl font-black text-slate-900 dark:text-white tracking-tight">
            <?php
            if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url()) {
                $endpoint = WC()->query->get_current_endpoint();
                if ($endpoint) {
                    echo esc_html(WC()->query->get_endpoint_title($endpoint));
                } else {
                    the_title();
                }
            } else {
                esc_html_e('My Account', 'woocommerce');
            }
            ?>
        </h1>
        <div class="h-1.5 w-20 bg-primary mt-4 rounded-full"></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
        <?php
        /**
         * My Account navigation.
         *
         * @since 2.6.0
         */
        do_action('woocommerce_account_navigation'); ?>

        <section class="lg:col-span-9">
            <div
                class="bg-white dark:bg-slate-900 rounded-3xl p-4 md:p-12 shadow-sm border border-slate-100 dark:border-slate-800">
                <?php
                /**
                 * My Account content.
                 *
                 * @since 2.6.0
                 */
                do_action('woocommerce_account_content');
                ?>
            </div>
        </section>
    </div>
</div>