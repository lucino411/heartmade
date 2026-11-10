<?php
/**
 * Order Item Details (Theme Override)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! apply_filters( 'woocommerce_order_item_visible', true, $item ) ) {
	return;
}

$is_visible        = $product && $product->is_visible();
$product_permalink = apply_filters( 'woocommerce_order_item_permalink', $is_visible ? $product->get_permalink( $item ) : '', $item, $order );
$thumbnail         = $product ? $product->get_image( array( 64, 64 ), array( 'class' => 'w-full h-full object-cover' ) ) : '';
$qty               = $item->get_quantity();
$refunded_qty      = $order->get_qty_refunded_for_item( $item_id );

if ( $refunded_qty ) {
	$qty_display = '<del class="opacity-60">' . esc_html( $qty ) . '</del> <ins class="no-underline font-bold">' . esc_html( $qty - ( $refunded_qty * -1 ) ) . '</ins>';
} else {
	$qty_display = esc_html( $qty );
}
?>
<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_order_item_class', 'woocommerce-table__line-item order_item', $item, $order ) ); ?>">

	<td class="py-5 pr-4 align-top">
		<div class="flex items-start gap-4">
			<?php if ( $thumbnail ) : ?>
				<div class="w-16 h-16 rounded-xl overflow-hidden bg-slate-50 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/80 flex-shrink-0 shadow-2xs">
					<?php echo $thumbnail; ?>
				</div>
			<?php endif; ?>

			<div class="flex-1 min-w-0">
				<div class="flex flex-wrap items-baseline gap-2">
					<?php if ( $product_permalink ) : ?>
						<a href="<?php echo esc_url( $product_permalink ); ?>" class="font-bold text-slate-900 dark:text-white hover:text-primary transition-colors text-sm sm:text-base">
							<?php echo esc_html( $item->get_name() ); ?>
						</a>
					<?php else : ?>
						<span class="font-bold text-slate-900 dark:text-white text-sm sm:text-base">
							<?php echo esc_html( $item->get_name() ); ?>
						</span>
					<?php endif; ?>

					<span class="text-xs font-bold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-md">
						<?php printf( '&times;&nbsp;%s', $qty_display ); ?>
					</span>
				</div>

				<?php
				do_action( 'woocommerce_order_item_meta_start', $item_id, $item, $order, false );
				?>
				<div class="mt-2 text-xs text-slate-600 dark:text-slate-400 space-y-1.5 [&_ul]:space-y-1.5 [&_li]:flex [&_li]:flex-wrap [&_li]:items-baseline [&_li]:gap-1 [&_strong]:font-bold [&_strong]:text-slate-700 dark:[&_strong]:text-slate-300 [&_p]:m-0">
					<?php wc_display_item_meta( $item ); ?>
				</div>
				<?php
				do_action( 'woocommerce_order_item_meta_end', $item_id, $item, $order, false );
				?>
			</div>
		</div>
	</td>

	<td class="py-5 text-right align-top font-bold text-slate-900 dark:text-white text-sm sm:text-base whitespace-nowrap">
		<?php echo $order->get_formatted_line_subtotal( $item ); ?>
	</td>

</tr>

<?php if ( $show_purchase_note && $purchase_note ) : ?>
<tr class="woocommerce-table__product-purchase-note product-purchase-note">
	<td colspan="2" class="pb-4 text-xs text-slate-500 italic bg-amber-50/50 dark:bg-amber-950/20 p-3 rounded-xl border border-amber-100 dark:border-amber-900/40 mt-2 block">
		<?php echo wpautop( do_shortcode( wp_kses_post( $purchase_note ) ) ); ?>
	</td>
</tr>
<?php endif; ?>
