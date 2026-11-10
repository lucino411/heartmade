<?php
/**
 * Orders
 *
 * Shows orders on the account page.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/orders.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.5.0
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_account_orders', $has_orders); ?>

<?php if ($has_orders): ?>

    <div class="mb-6 not-prose">
        <h3 class="text-xl font-bold text-slate-900 dark:text-white">
            <?php esc_html_e('Historial de Pedidos', '_wt'); ?>
        </h3>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
            <?php esc_html_e('Consulta el estado de tus compras, fechas de entrega y el detalle de cada pedido.', '_wt'); ?>
        </p>
    </div>

    <div class="overflow-x-auto w-full rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
        <table class="w-full text-left border-collapse woocommerce-orders-table account-orders-table">
            <thead>
                <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200/80 dark:border-slate-800">
                    <?php foreach (wc_get_account_orders_columns() as $column_id => $column_name): 
                        $is_actions = ('order-actions' === $column_id);
                        $is_total = ('order-total' === $column_id);
                    ?>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 <?php echo $is_actions ? 'text-right' : ($is_total ? 'text-left' : ''); ?>">
                            <span class="nobr"><?php echo esc_html($column_name); ?></span>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                <?php
                foreach ($customer_orders->orders as $customer_order) {
                    $order      = wc_get_order($customer_order); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
                    $item_count = $order->get_item_count() - $order->get_item_count_refunded();
                    $is_reserva = $order->get_meta('_is_reserva') === '1';
                    ?>
                    <tr class="woocommerce-orders-table__row woocommerce-orders-table__row--status-<?php echo esc_attr($order->get_status()); ?> hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                        <?php foreach (wc_get_account_orders_columns() as $column_id => $column_name):
                            $is_order_number = 'order-number' === $column_id;
                            $is_actions = 'order-actions' === $column_id;
                        ?>
                            <td class="px-5 py-4.5 align-middle text-sm <?php echo $is_actions ? 'text-right' : ''; ?>" data-title="<?php echo esc_attr($column_name); ?>">

                                <?php if (has_action('woocommerce_my_account_my_orders_column_' . $column_id)): ?>
                                    <?php do_action('woocommerce_my_account_my_orders_column_' . $column_id, $order); ?>

                                <?php elseif ($is_order_number): ?>
                                    <div class="flex items-center gap-2">
                                        <a href="<?php echo esc_url($order->get_view_order_url()); ?>" class="font-black text-slate-900 dark:text-white hover:text-primary transition-colors">
                                            <?php echo esc_html('#' . $order->get_order_number()); ?>
                                        </a>
                                        <?php if ($is_reserva): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary/10 text-primary dark:bg-primary/20 dark:text-rose-300">
                                                <?php esc_html_e('Reserva', '_wt'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                <?php elseif ('order-date' === $column_id): ?>
                                    <time datetime="<?php echo esc_attr($order->get_date_created()->date('c')); ?>" class="text-slate-600 dark:text-slate-300 font-medium">
                                        <?php echo esc_html(wc_format_datetime($order->get_date_created())); ?>
                                    </time>

                                <?php elseif ('order-status' === $column_id): 
                                    $status = $order->get_status();
                                    $status_name = wc_get_order_status_name($status);

                                    $status_classes = 'bg-slate-100 text-slate-700 border-slate-200/70 dark:bg-slate-800 dark:text-slate-300';
                                    switch ($status) {
                                        case 'completed':
                                            $status_classes = 'bg-emerald-50 text-emerald-700 border-emerald-200/70 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/50';
                                            break;
                                        case 'processing':
                                            $status_classes = 'bg-sky-50 text-sky-700 border-sky-200/70 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800/50';
                                            break;
                                        case 'on-hold':
                                        case 'pending':
                                            $status_classes = 'bg-amber-50 text-amber-700 border-amber-200/70 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/50';
                                            break;
                                        case 'cancelled':
                                        case 'failed':
                                            $status_classes = 'bg-rose-50 text-rose-700 border-rose-200/70 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/50';
                                            break;
                                        case 'refunded':
                                            $status_classes = 'bg-purple-50 text-purple-700 border-purple-200/70 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800/50';
                                            break;
                                    }
                                ?>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border <?php echo esc_attr($status_classes); ?>">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current opacity-80"></span>
                                        <?php echo esc_html($status_name); ?>
                                    </span>

                                <?php elseif ('order-total' === $column_id): ?>
                                    <div class="font-bold text-slate-900 dark:text-white">
                                        <?php echo $order->get_formatted_order_total(); ?>
                                    </div>
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">
                                        <?php printf(_n('%d artículo', '%d artículos', $item_count, '_wt'), $item_count); ?>
                                    </div>

                                <?php elseif ('order-actions' === $column_id): ?>
                                    <?php
                                    $actions = wc_get_account_orders_actions($order);

                                    if (!empty($actions)) {
                                        echo '<div class="flex items-center justify-end gap-2">';
                                        foreach ($actions as $key => $action) {
                                            $is_view = ($key === 'view');
                                            $is_pay = ($key === 'pay');
                                            $is_cancel = ($key === 'cancel');

                                            $btn_class = 'bg-primary text-white hover:bg-primary/90 shadow-2xs hover:shadow-xs';
                                            $btn_icon = wt_get_icon('visibility', 'text-sm');

                                            if ($is_pay) {
                                                $btn_class = 'bg-emerald-600 text-white hover:bg-emerald-700 shadow-2xs';
                                                $btn_icon = wt_get_icon('payments', 'text-sm');
                                            } elseif ($is_cancel) {
                                                $btn_class = 'bg-slate-100 text-slate-600 hover:text-rose-600 hover:bg-rose-50 dark:bg-slate-800 dark:text-slate-300';
                                                $btn_icon = wt_get_icon('close', 'text-sm');
                                            }

                                            echo '<a href="' . esc_url($action['url']) . '" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all active:scale-95 ' . esc_attr($btn_class) . ' ' . sanitize_html_class($key) . '" aria-label="' . esc_attr($action['name']) . '">';
                                            echo $btn_icon;
                                            echo '<span>' . esc_html($action['name']) . '</span>';
                                            echo '</a>';
                                        }
                                        echo '</div>';
                                    }
                                    ?>
                                <?php endif; ?>

                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>

    <?php do_action('woocommerce_before_account_orders_pagination'); ?>

    <?php if (1 < $customer_orders->max_num_pages): ?>
        <div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination mt-6 flex items-center justify-between">
            <div>
                <?php if (1 !== $current_page): ?>
                    <a class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors" href="<?php echo esc_url(wc_get_endpoint_url('orders', $current_page - 1)); ?>">
                        <?php echo wt_get_icon('arrow_back', 'text-sm'); ?>
                        <span><?php esc_html_e('Anterior', '_wt'); ?></span>
                    </a>
                <?php endif; ?>
            </div>

            <div>
                <?php if (intval($customer_orders->max_num_pages) !== $current_page): ?>
                    <a class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors" href="<?php echo esc_url(wc_get_endpoint_url('orders', $current_page + 1)); ?>">
                        <span><?php esc_html_e('Siguiente', '_wt'); ?></span>
                        <?php echo wt_get_icon('arrow_forward', 'text-sm'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

<?php else: ?>

    <div class="py-12 px-4 text-center max-w-md mx-auto">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-primary/10 text-primary mb-4">
            <?php echo wt_get_icon('shopping_bag', 'text-3xl'); ?>
        </div>
        <h3 class="text-xl font-bold text-slate-900 dark:text-white mb-1.5">
            <?php esc_html_e('Aún no tienes pedidos', '_wt'); ?>
        </h3>
        <p class="text-sm text-slate-500 dark:text-slate-400 mb-6 leading-relaxed">
            <?php esc_html_e('Explora nuestras tortas artesanales y realiza tu primera compra o reserva.', '_wt'); ?>
        </p>
        <a href="<?php echo esc_url(apply_filters('woocommerce_return_to_shop_redirect', wc_get_page_permalink('shop'))); ?>"
            class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-primary text-white font-bold text-sm shadow-md hover:bg-primary/90 transition-all active:scale-95">
            <?php echo wt_get_icon('storefront', 'text-lg'); ?>
            <span><?php esc_html_e('Ir a la tienda', '_wt'); ?></span>
        </a>
    </div>

<?php endif; ?>

<?php do_action('woocommerce_after_account_orders', $has_orders); ?>
