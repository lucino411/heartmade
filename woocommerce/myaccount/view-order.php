<?php
/**
 * View Order
 *
 * Shows the details of a particular order on the account page.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.6.0
 */

defined('ABSPATH') || exit;

$order = wc_get_order($order_id);
if (!$order) {
    return;
}

$notes = $order->get_customer_order_notes();
$status = $order->get_status();
$status_name = wc_get_order_status_name($status);
$is_reserva = $order->get_meta('_is_reserva') === '1';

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

<!-- Banner de Estado Superior -->
<div class="mb-6 p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs flex flex-wrap items-center justify-between gap-4 not-prose">
    <div class="flex items-center gap-3.5">
        <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center text-xl flex-shrink-0">
            <?php echo wt_get_icon('receipt_long', 'text-xl'); ?>
        </div>
        <div>
            <div class="flex items-center gap-2">
                <span class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                    <?php printf(esc_html__('Pedido #%s', '_wt'), $order->get_order_number()); ?>
                </span>
                <?php if ($is_reserva): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary/10 text-primary dark:bg-primary/20 dark:text-rose-300">
                        <?php esc_html_e('Reserva', '_wt'); ?>
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                <?php printf(esc_html__('Realizado el %s', '_wt'), wc_format_datetime($order->get_date_created())); ?>
            </p>
        </div>
    </div>

    <div>
        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border <?php echo esc_attr($status_classes); ?>">
            <span class="w-2 h-2 rounded-full bg-current opacity-80"></span>
            <?php echo esc_html($status_name); ?>
        </span>
    </div>
</div>

<?php if ($notes): ?>
    <div class="mb-6 p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 text-xs text-amber-900 dark:text-amber-200 not-prose">
        <h4 class="font-bold mb-2 flex items-center gap-1.5 text-sm">
            <?php echo wt_get_icon('info', 'text-base'); ?>
            <?php esc_html_e('Actualizaciones del pedido', 'woocommerce'); ?>
        </h4>
        <ul class="space-y-2">
            <?php foreach ($notes as $note): ?>
                <li class="p-2.5 rounded-xl bg-white/80 dark:bg-slate-900/60 border border-amber-200/50">
                    <p class="font-medium"><?php echo wp_kses_post($note->content); ?></p>
                    <time class="text-[10px] text-slate-500 dark:text-slate-400 mt-1 block"><?php echo esc_html(wc_format_datetime($note->date_created)); ?></time>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php do_action('woocommerce_view_order', $order_id); ?>
