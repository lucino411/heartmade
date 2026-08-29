<?php
/**
 * Order Customer Details (Theme Override)
 */
defined( 'ABSPATH' ) || exit;

$show_shipping = ! wc_ship_to_billing_address_only() && $order->needs_shipping_address();
?>
<section class="mt-8 mb-8">
	<h2 class="text-xl font-bold text-slate-900 dark:text-white mb-6"><?php esc_html_e( 'Direcciones', '_wt' ); ?></h2>

	<div class="grid grid-cols-1 md:grid-cols-2 gap-6 not-prose">

		<?php if ( $show_shipping ) : ?>
			<!-- Shipping Address (Left) -->
			<div class="bg-white dark:bg-slate-900/50 rounded-xl border border-slate-200 dark:border-slate-800 p-4 md:p-6 flex flex-col h-full shadow-sm">
				<div class="flex items-center gap-2 text-primary mb-4">
					<span class="material-symbols-outlined">local_shipping</span>
					<h3 class="text-lg font-bold text-slate-900 dark:text-white"><?php esc_html_e( 'Shipping address', 'woocommerce' ); ?></h3>
				</div>
				<address class="not-italic text-slate-600 dark:text-slate-400 text-sm leading-relaxed flex-1 space-y-1">
					<?php echo wp_kses_post( $order->get_formatted_shipping_address( esc_html__( 'N/A', 'woocommerce' ) ) ); ?>
					<?php do_action( 'woocommerce_order_details_after_customer_address', 'shipping', $order ); ?>
				</address>
			</div>
		<?php endif; ?>

		<!-- Billing Address (Right) -->
		<div class="bg-white dark:bg-slate-900/50 rounded-xl border border-slate-200 dark:border-slate-800 p-4 md:p-6 flex flex-col h-full shadow-sm">
			<div class="flex items-center gap-2 text-primary mb-4">
				<span class="material-symbols-outlined">receipt_long</span>
				<h3 class="text-lg font-bold text-slate-900 dark:text-white"><?php esc_html_e( 'Billing address', 'woocommerce' ); ?></h3>
			</div>
			<address class="not-italic text-slate-600 dark:text-slate-400 text-sm leading-relaxed flex-1 space-y-1">
				<?php echo wp_kses_post( $order->get_formatted_billing_address( esc_html__( 'N/A', 'woocommerce' ) ) ); ?>
				<?php if ( $order->get_billing_email() ) : ?>
					<p class="text-slate-900 font-medium"><?php echo esc_html( $order->get_billing_email() ); ?></p>
				<?php endif; ?>
				<?php do_action( 'woocommerce_order_details_after_customer_address', 'billing', $order ); ?>
			</address>
		</div>

	</div>
	<?php do_action( 'woocommerce_order_details_after_customer_details', $order ); ?>
</section>
