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
        <?php
        $is_reserva = $order->get_meta('_is_reserva') === '1';
        $fecha_reserva = $order->get_meta('_fecha_entrega_reserva');

        if ($is_reserva && !empty($fecha_reserva)):
            $fecha_pago_limite = date_i18n('l, j \d\e F', strtotime($fecha_reserva . ' -1 day'));
        ?>
            <div class="text-center mb-10">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-primary/10 text-primary mb-4">
                    <?php echo wt_get_icon('calendar_month', '!text-5xl'); ?>
                </div>
                <div class="flex justify-center mb-4">
                    <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-sm sm:text-base font-bold bg-primary text-white shadow-xs">
                        <?php echo wt_get_icon('check_circle', 'text-base sm:text-lg text-white'); ?>
                        <?php esc_html_e('¡Reserva confirmada con éxito!', '_wt'); ?>
                    </span>
                </div>
                <h2 class="text-3xl font-bold text-slate-900 dark:text-white mb-2">
                    <?php esc_html_e('Tu cupo de horneado ha sido apartado', '_wt'); ?>
                </h2>
                <p class="text-slate-700 dark:text-slate-200 max-w-xl mx-auto text-base sm:text-lg leading-relaxed mt-2">
                    <?php printf(
                        esc_html__('Hemos programado tu pedido para entrega el %s.', '_wt'),
                        '<strong class="text-primary dark:text-rose-400 font-bold bg-primary/10 dark:bg-primary/20 px-2.5 py-0.5 rounded-lg inline-block">' . esc_html(function_exists('wt_format_reserva_date') ? wt_format_reserva_date($fecha_reserva) : $fecha_reserva) . '</strong>'
                    ); ?>
                </p>
            </div>

            <!-- Tarjeta instructiva de Nequi 24h antes -->
            <div class="mb-10 p-6 bg-surface-container-low dark:bg-slate-800/60 border border-outline-variant/30 rounded-2xl">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-primary/15 text-primary flex items-center justify-center text-xl flex-shrink-0">
                        <?php echo wt_get_icon('payments', 'text-xl'); ?>
                    </div>
                    <div>
                        <h4 class="font-bold text-base text-on-surface"><?php esc_html_e('¿Cuándo y cómo debes pagar?', '_wt'); ?></h4>
                        <p class="text-sm text-secondary dark:text-slate-300 mt-1.5 leading-relaxed">
                            <?php printf(
                                esc_html__('No realizaste ningún pago hoy. Recuerda transferir el total de tu pedido al número Nequi de Heartmade a más tardar el %s (24 horas antes de la entrega) y enviar el comprobante a nuestro WhatsApp para iniciar el horneado de tu pedido fresco.', '_wt'),
                                '<strong class="text-slate-900 dark:text-white font-bold">' . esc_html($fecha_pago_limite) . '</strong>'
                            ); ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php else: ?>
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
        <?php endif; ?>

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
        <div class="grid grid-cols-2 <?php echo ($is_reserva && !empty($fecha_reserva)) ? 'md:grid-cols-4' : 'md:grid-cols-3'; ?> gap-6 mb-12 border-y border-slate-200 dark:border-slate-800 py-8">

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
                    <?php esc_html_e('Fecha de orden', '_wt'); ?>
                </span>
                <span class="font-bold text-slate-900 dark:text-white">
                    <?php echo date_i18n('F j, Y', $order->get_date_created()->getTimestamp()); ?>
                </span>
            </div>

            <?php if ($is_reserva && !empty($fecha_reserva)): ?>
            <!-- Fecha de entrega de reserva -->
            <div class="flex flex-col gap-1 border-l border-slate-200 dark:border-slate-800 pl-6 md:pl-4">
                <span class="text-xs uppercase tracking-wider text-primary font-bold">
                    <?php esc_html_e('Fecha de entrega', '_wt'); ?>
                </span>
                <span class="font-bold text-primary">
                    <?php echo esc_html(function_exists('wt_format_reserva_date') ? wt_format_reserva_date($fecha_reserva) : $fecha_reserva); ?>
                </span>
            </div>
            <?php endif; ?>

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