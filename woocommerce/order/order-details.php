<?php
/**
 * Order details (Theme Override)
 */
defined( 'ABSPATH' ) || exit;

$order = wc_get_order( $order_id );

if ( ! $order ) {
	return;
}

$order_items        = $order->get_items( apply_filters( 'woocommerce_purchase_order_item_types', 'line_item' ) );
$show_purchase_note = $order->has_status( apply_filters( 'woocommerce_purchase_note_order_statuses', array( 'completed', 'processing' ) ) );
$downloads          = $order->get_downloadable_items();
$actions            = array_filter(
	wc_get_account_orders_actions( $order ),
	function ( $key ) {
		return 'view' !== $key;
	},
	ARRAY_FILTER_USE_KEY
);

$show_customer_details = $order->get_user_id() === get_current_user_id();

if ( $show_downloads ) {
	wc_get_template(
		'order/order-downloads.php',
		array(
			'downloads'  => $downloads,
			'show_title' => true,
		)
	);
}
?>
<section class="bg-surface-container-lowest rounded-2xl p-6 md:p-8 shadow-sm border border-outline-variant mt-8 mb-8 not-prose">
	<?php do_action( 'woocommerce_order_details_before_order_table', $order ); ?>

	<h2 class="text-xl font-bold text-slate-900 dark:text-white mb-6"><?php esc_html_e( 'Detalles del pedido', '_wt' ); ?></h2>

	<div class="overflow-x-auto w-full">
		<table class="w-full text-left border-collapse">
			<thead>
				<tr class="border-b border-outline-variant text-slate-500 text-sm">
					<th class="pb-3 font-semibold uppercase tracking-wider"><?php esc_html_e( 'Producto', 'woocommerce' ); ?></th>
					<th class="pb-3 font-semibold uppercase tracking-wider text-right"><?php esc_html_e( 'Total', 'woocommerce' ); ?></th>
				</tr>
			</thead>

			<tbody class="text-slate-900 dark:text-slate-100 text-sm divide-y divide-slate-100 dark:divide-slate-800">
				<?php
				do_action( 'woocommerce_order_details_before_order_table_items', $order );

				foreach ( $order_items as $item_id => $item ) {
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

				do_action( 'woocommerce_order_details_after_order_table_items', $order );
				?>
			</tbody>

			<tfoot class="text-slate-900 dark:text-slate-100 text-sm">
				<?php
				foreach ( $order->get_order_item_totals() as $key => $total ) {
					?>
						<tr class="border-t border-slate-100 dark:border-slate-800">
							<th scope="row" class="pt-4 pb-2 font-medium text-slate-500 text-right pr-4"><?php echo esc_html( $total['label'] ); ?></th>
							<td class="pt-4 pb-2 font-bold text-right"><?php echo wp_kses_post( $total['value'] ); ?></td>
						</tr>
						<?php
				}
				?>
				<?php if ( $order->get_customer_note() ) : ?>
					<tr class="border-t border-slate-100 dark:border-slate-800">
						<th class="pt-4 pb-2 font-medium text-slate-500 text-right pr-4"><?php esc_html_e( 'Note:', 'woocommerce' ); ?></th>
						<td class="pt-4 pb-2 text-right">
						<?php
						$customer_note = wc_wptexturize_order_note( $order->get_customer_note() );
						echo wp_kses( nl2br( $customer_note ), array( 'br' => array() ) );
						?>
						</td>
					</tr>
				<?php endif; ?>
			</tfoot>
		</table>
	</div>

	<?php
	remove_action( 'woocommerce_order_details_after_order_table', 'woocommerce_order_again_button' );
	if ( $order->has_status( apply_filters( 'woocommerce_valid_order_statuses_for_order_again', array( 'completed' ) ) ) ) {
		?>
		<div class="mt-8 flex justify-end">
			<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'order_again', $order->get_id(), wc_get_cart_url() ), 'woocommerce-order_again' ) ); ?>" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-primary text-on-primary font-bold text-sm transition-transform hover:scale-105 shadow-sm hover:shadow-md">
				<span class="material-symbols-outlined text-[20px]">shopping_cart</span>
				<?php esc_html_e( 'Volver a pedirlo', '_wt' ); ?>
			</a>
		</div>
		<?php
	}
	?>

	<?php do_action( 'woocommerce_order_details_after_order_table', $order ); ?>
</section>

<?php
do_action( 'woocommerce_after_order_details', $order );

if ( $show_customer_details ) {
	wc_get_template( 'order/order-details-customer.php', array( 'order' => $order ) );
}
?>
