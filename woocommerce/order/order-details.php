<?php
/**
 * Order details (Theme Override)
 */
defined('ABSPATH') || exit;

$order = wc_get_order($order_id);

if (!$order) {
	return;
}

$order_items        = $order->get_items(apply_filters('woocommerce_purchase_order_item_types', 'line_item'));
$show_purchase_note = $order->has_status(apply_filters('woocommerce_purchase_note_order_statuses', array('completed', 'processing')));
$downloads          = $order->get_downloadable_items();
$actions            = array_filter(
	wc_get_account_orders_actions($order),
	function ($key) {
		return 'view' !== $key;
	},
	ARRAY_FILTER_USE_KEY
);

$show_customer_details = $order->get_user_id() === get_current_user_id();

if ($show_downloads) {
	wc_get_template(
		'order/order-downloads.php',
		array(
			'downloads'  => $downloads,
			'show_title' => true,
		)
	);
}
?>
<section class="bg-white dark:bg-slate-900 rounded-2xl p-6 md:p-8 shadow-xs border border-slate-200/80 dark:border-slate-800 mb-8 not-prose">
	<?php do_action('woocommerce_order_details_before_order_table', $order); ?>

	<div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800 mb-6">
		<div class="flex items-center gap-2.5">
			<?php echo wt_get_icon('inventory_2', 'text-primary text-2xl'); ?>
			<h2 class="text-xl font-bold text-slate-900 dark:text-white"><?php esc_html_e('Detalles del pedido', '_wt'); ?></h2>
		</div>

		<a href="<?php echo esc_url(wc_get_endpoint_url('orders')); ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-primary transition-colors">
			<?php echo wt_get_icon('arrow_back', 'text-sm'); ?>
			<span><?php esc_html_e('Volver a mis pedidos', '_wt'); ?></span>
		</a>
	</div>

	<div class="overflow-x-auto w-full">
		<table class="w-full text-left border-collapse">
			<thead>
				<tr class="border-b border-slate-200/80 dark:border-slate-800 text-slate-400 dark:text-slate-500 text-xs font-bold uppercase tracking-wider">
					<th class="pb-3"><?php esc_html_e('Producto', 'woocommerce'); ?></th>
					<th class="pb-3 text-right"><?php esc_html_e('Total', 'woocommerce'); ?></th>
				</tr>
			</thead>

			<tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
				<?php
				do_action('woocommerce_order_details_before_order_table_items', $order);

				foreach ($order_items as $item_id => $item) {
					$product = $item->get_product();

					wc_get_template(
						'order/order-details-item.php',
						array(
							'order'              => $order,
							'item_id'            => $item_id,
							'item'               => $item,
							'show_purchase_note' => $show_purchase_note,
							'purchase_note'      => $product ? $product->get_purchase_note() : '',
							'product'            => $product,
						)
					);
				}

				do_action('woocommerce_order_details_after_order_table_items', $order);
				?>
			</tbody>

			<tfoot class="text-slate-900 dark:text-slate-100">
				<?php
				$totals = $order->get_order_item_totals();

				foreach ($totals as $key => $total) {
					$is_order_total = ('order_total' === $key);
					$row_class = $is_order_total
						? 'border-t-2 border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white'
						: 'border-t border-slate-100 dark:border-slate-800/80 text-slate-600 dark:text-slate-400';
					$label_class = $is_order_total
						? 'pt-4 pb-2 text-base sm:text-lg font-black text-right pr-6'
						: 'pt-3 pb-2 text-xs sm:text-sm font-medium text-right pr-6';
					$value_class = $is_order_total
						? 'pt-4 pb-2 text-base sm:text-lg font-black text-right text-primary dark:text-rose-400'
						: 'pt-3 pb-2 text-xs sm:text-sm font-bold text-right text-slate-900 dark:text-white';
					?>
					<tr class="<?php echo esc_attr($row_class); ?>">
						<th scope="row" class="<?php echo esc_attr($label_class); ?>"><?php echo esc_html($total['label']); ?></th>
						<td class="<?php echo esc_attr($value_class); ?>"><?php echo wp_kses_post($total['value']); ?></td>
					</tr>
					<?php
				}
				?>
				<?php if ($order->get_customer_note()): ?>
					<tr class="border-t border-slate-100 dark:border-slate-800">
						<th class="pt-3 pb-2 text-xs sm:text-sm font-medium text-slate-500 text-right pr-6"><?php esc_html_e('Nota:', 'woocommerce'); ?></th>
						<td class="pt-3 pb-2 text-xs sm:text-sm text-right text-slate-800 dark:text-slate-200">
						<?php
						$customer_note = wc_wptexturize_order_note($order->get_customer_note());
						echo wp_kses(nl2br($customer_note), array('br' => array()));
						?>
						</td>
					</tr>
				<?php endif; ?>
			</tfoot>
		</table>
	</div>

	<?php
	remove_action('woocommerce_order_details_after_order_table', 'woocommerce_order_again_button');
	$has_order_again = $order->has_status(apply_filters('woocommerce_valid_order_statuses_for_order_again', array('completed')));
	if ($has_order_again || !empty($actions)) {
		?>
		<div class="mt-8 pt-6 border-t border-slate-100 dark:border-slate-800 flex flex-wrap justify-end gap-3 items-center">
			<?php if (!empty($actions)): ?>
				<?php foreach ($actions as $key => $action): ?>
					<?php if ('cancel' === $key): ?>
						<a href="<?php echo esc_url($action['url']); ?>" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-rose-300 dark:border-rose-800 text-rose-600 dark:text-rose-400 font-bold text-xs hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-all shadow-2xs" onclick="return confirm('<?php echo esc_js(__('¿Estás seguro de que deseas cancelar este pedido? Si es una reserva, esta acción liberará tu cupo en el horno.', '_wt')); ?>');">
							<?php echo wt_get_icon('close', 'text-sm'); ?>
							<?php echo esc_html($action['name']); ?>
						</a>
					<?php else: ?>
						<a href="<?php echo esc_url($action['url']); ?>" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold text-xs hover:bg-slate-200 transition-all">
							<?php echo esc_html($action['name']); ?>
						</a>
					<?php endif; ?>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ($has_order_again): ?>
				<a href="<?php echo esc_url(wp_nonce_url(add_query_arg('order_again', $order->get_id(), wc_get_cart_url()), 'woocommerce-order_again')); ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary text-white font-bold text-xs sm:text-sm transition-all hover:bg-primary/90 shadow-xs hover:shadow-sm active:scale-95">
					<?php echo wt_get_icon('shopping_cart', 'text-base'); ?>
					<?php esc_html_e('Volver a pedirlo', '_wt'); ?>
				</a>
			<?php endif; ?>
		</div>
		<?php
	}
	?>

	<?php do_action('woocommerce_order_details_after_order_table', $order); ?>
</section>

<?php
do_action('woocommerce_after_order_details', $order);

if ($show_customer_details) {
	wc_get_template('order/order-details-customer.php', array('order' => $order));
}
?>
