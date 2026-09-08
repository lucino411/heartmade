<?php
/**
 * Thankyou Template
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/thankyou.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$order = !empty($order) ? $order : false;
?>

<div class="max-w-4xl mx-auto px-4 py-12">
    <?php
    if ($order):
        $order_id = $order->get_id();
        do_action('woocommerce_before_thankyou', $order_id);
        ?>

        <!-- Success Message -->
        <div class="text-center mb-12">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-primary/10 text-primary mb-6">
                <?php echo wt_get_icon('check_circle', '!text-5xl'); ?>
            </div>
            <h2 class="text-3xl font-bold text-slate-900 dark:text-white mb-2">
                <?php esc_html_e('Gracias. Tu pedido ha sido recibido.', 'woocommerce'); ?>
            </h2>
            <p class="text-slate-500 dark:text-slate-400">
                <?php esc_html_e('Te hemos enviado un correo electrónico con los detalles de tu compra.', 'woocommerce'); ?>
            </p>
        </div>

        <!-- Payment Instructions (BACS, etc.) -->
        <?php 
        if ($order->get_payment_method()) {
            ob_start();
            do_action('woocommerce_thankyou_' . $order->get_payment_method(), $order_id);
            $payment_instructions = ob_get_clean();
            
            if (trim($payment_instructions)) {
                echo '<div class="mb-12 bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-8 prose prose-slate max-w-none">';
                echo $payment_instructions;
                echo '</div>';
            }
        }
        ?>

        <!-- Order Quick Info Grid -->
        <div class="grid grid-cols-2 md:grid-cols-3 gap-6 mb-12 border-y border-slate-200 dark:border-slate-800 py-8">

            <!-- Número de pedido -->
            <div class="flex flex-col gap-1">
                <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">
                    <?php esc_html_e('Número de pedido', 'woocommerce'); ?>
                </span>
                <span class="font-bold text-slate-900 dark:text-white">
                    <?php echo $order->get_order_number(); ?>
                </span>
            </div>

            <!-- Fecha (con borde izquierdo) -->
            <div class="flex flex-col gap-1 border-l border-slate-200 dark:border-slate-800 pl-6 md:pl-4">
                <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">
                    <?php esc_html_e('Fecha', 'woocommerce'); ?>
                </span>
                <span class="font-bold text-slate-900 dark:text-white">
                    <?php echo date_i18n('F j, Y', $order->get_date_created()->getTimestamp()); ?>
                </span>
            </div>

            <!-- Email (con borde izquierdo, oculto en móvil) -->
            <div class="flex flex-col gap-1 border-l border-slate-200 dark:border-slate-800 pl-6 md:pl-4 hidden md:flex">
                <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">
                    <?php esc_html_e('Email', 'woocommerce'); ?>
                </span>
                <span class="font-bold text-slate-900 dark:text-white">
                    <?php echo $order->get_billing_email(); ?>
                </span>
            </div>

        </div>

        <!-- Detailed Order List -->
        <div
            class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden mb-12">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50">
                <h3 class="text-lg font-bold">
                    <?php esc_html_e('Detalles del pedido', 'woocommerce'); ?>
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-slate-400 text-xs uppercase tracking-wider font-semibold">
                            <th class="px-6 py-4"><?php esc_html_e('Producto', 'woocommerce'); ?></th>
                            <th class="px-6 py-4 text-right"><?php esc_html_e('Total', 'woocommerce'); ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php
                        foreach ($order->get_items() as $item_id => $item) {
                            $product = $item->get_product();
                            ?>
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 bg-slate-100 dark:bg-slate-800 rounded overflow-hidden flex-shrink-0 flex items-center justify-center">
                                            <?php
                                            if ($product && $product->get_image_id()) {
                                                echo wp_get_attachment_image($product->get_image_id(), 'thumbnail', false, array('class' => 'w-full h-full object-cover object-center !m-0 !p-0'));
                                            } elseif ($product) {
                                                echo wc_placeholder_img('thumbnail', array('class' => 'w-full h-full object-cover object-center !m-0 !p-0'));
                                            }
                                            ?>
                                        </div>
                                        <div>
                                            <span class="text-slate-900 dark:text-white font-medium">
                                                <?php echo apply_filters('woocommerce_order_item_name', $item->get_name(), $item, false); ?>
                                            </span>
                                            <span class="text-slate-400 text-sm ml-2">
                                                x <?php echo $item->get_quantity(); ?>
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right font-medium">
                                    <?php echo $order->get_formatted_line_subtotal($item); ?>
                                </td>
                            </tr>
                            <?php
                        }
                        ?>
                    </tbody>
                    <tfoot class="bg-slate-50/50 dark:bg-slate-800/30">
                        <tr>
                            <td class="px-6 py-3 text-slate-500 dark:text-slate-400 font-medium">
                                <?php esc_html_e('Subtotal', 'woocommerce'); ?>
                            </td>
                            <td class="px-6 py-3 text-right text-slate-900 dark:text-white font-medium">
                                <?php echo $order->get_subtotal_to_display(); ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 text-slate-500 dark:text-slate-400 font-medium">
                                <?php esc_html_e('Envío', 'woocommerce'); ?>
                            </td>
                            <td class="px-6 py-3 text-right text-slate-900 dark:text-white font-medium">
                                <?php
                                if ($order->get_shipping_method()) {
                                    echo $order->get_shipping_method();
                                } else {
                                    esc_html_e('Precio fijo', 'woocommerce');
                                }
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 text-slate-500 dark:text-slate-400 font-medium">
                                <?php esc_html_e('Método de pago', 'woocommerce'); ?>
                            </td>
                            <td class="px-6 py-3 text-right text-slate-900 dark:text-white font-medium">
                                <?php echo $order->get_payment_method_title(); ?>
                            </td>
                        </tr>
                        <tr class="border-t-2 border-slate-200 dark:border-slate-700">
                            <td class="px-6 py-5 text-lg font-bold">
                                <?php esc_html_e('Total', 'woocommerce'); ?>
                            </td>
                            <td class="px-6 py-5 text-right text-lg font-bold text-primary">
                                <?php echo $order->get_formatted_order_total(); ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Billing and Shipping Addresses -->
        <div class="grid md:grid-cols-2 gap-8 mb-12">
            <div class="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800">
                <h4 class="text-lg font-bold mb-4 flex items-center gap-2">
                    <?php echo wt_get_icon('receipt', 'text-primary'); ?>
                    <?php esc_html_e('Dirección de Facturación', 'woocommerce'); ?>
                </h4>
                <div class="space-y-1 text-slate-600 dark:text-slate-400">
                    <p class="font-bold text-slate-900 dark:text-white">
                        <?php echo $order->get_formatted_billing_full_name(); ?>
                    </p>
                    <?php
                    $billing_address = $order->get_billing_address_1();
                    if ($order->get_billing_address_2()) {
                        $billing_address .= ', ' . $order->get_billing_address_2();
                    }
                    ?>
                    <p><?php echo $billing_address; ?></p>
                    <p>
                        <?php
                        echo $order->get_billing_city() . ', ' . $order->get_billing_state();
                        if ($order->get_billing_postcode()) {
                            echo ' ' . $order->get_billing_postcode();
                        }
                        ?>
                    </p>
                    <?php if ($order->get_billing_phone()): ?>
                        <p class="pt-2 flex items-center gap-2">
                            <?php echo wt_get_icon('phone', 'text-sm'); ?>
                            <?php echo $order->get_billing_phone(); ?>
                        </p>
                    <?php endif; ?>
                    <p class="flex items-center gap-2">
                        <?php echo wt_get_icon('mail', 'text-sm'); ?>
                        <?php echo $order->get_billing_email(); ?>
                    </p>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800">
                <h4 class="text-lg font-bold mb-4 flex items-center gap-2">
                    <?php echo wt_get_icon('local_shipping', 'text-primary'); ?>
                    <?php esc_html_e('Dirección de Envío', 'woocommerce'); ?>
                </h4>
                <div class="space-y-1 text-slate-600 dark:text-slate-400">
                    <p class="font-bold text-slate-900 dark:text-white">
                        <?php echo $order->get_formatted_shipping_full_name(); ?>
                    </p>
                    <?php
                    $shipping_address = $order->get_shipping_address_1();
                    if ($order->get_shipping_address_2()) {
                        $shipping_address .= ', ' . $order->get_shipping_address_2();
                    }
                    ?>
                    <p><?php echo $shipping_address; ?></p>
                    <p>
                        <?php
                        echo $order->get_shipping_city() . ', ' . $order->get_shipping_state();
                        if ($order->get_shipping_postcode()) {
                            echo ' ' . $order->get_shipping_postcode();
                        }
                        ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>"
                class="w-full sm:w-auto px-8 py-3 bg-primary text-white font-bold rounded-lg hover:bg-primary/90 transition-colors shadow-lg shadow-primary/20">
                <?php esc_html_e('Volver a la tienda', '_wt'); ?>
            </a>
        </div>

        <?php do_action('woocommerce_after_thankyou', $order_id); ?>

    <?php else: ?>

        <!-- Success Message (without order) -->
        <div class="text-center mb-12">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-primary/10 text-primary mb-6">
                <?php echo wt_get_icon('check_circle', '!text-5xl'); ?>
            </div>
            <h2 class="text-3xl font-bold text-slate-900 dark:text-white mb-2">
                <?php esc_html_e('Gracias. Tu pedido ha sido recibido.', 'woocommerce'); ?>
            </h2>
            <p class="text-slate-500 dark:text-slate-400">
                <?php esc_html_e('Te hemos enviado un correo electrónico con los detalles de tu compra.', 'woocommerce'); ?>
            </p>
        </div>

        <!-- Actions -->
        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>"
                class="w-full sm:w-auto px-8 py-3 bg-primary text-white font-bold rounded-lg hover:bg-primary/90 transition-colors shadow-lg shadow-primary/20">
                <?php esc_html_e('Volver a la tienda', '_wt'); ?>
            </a>
        </div>

    <?php endif; ?>
</div>