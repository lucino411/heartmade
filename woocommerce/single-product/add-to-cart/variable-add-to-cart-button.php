<?php
/**
 * Variable product add to cart button
 *
 * @package WooCommerce\Templates
 * @version 6.1.0
 */

defined('ABSPATH') || exit;

global $product;
?>
<div class="flex flex-col gap-4">
	<div class="flex gap-4">
		<div
			class="flex items-center border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden bg-white dark:bg-slate-900">
			<button type="button" class="px-4 py-3 text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800 qty-minus">
				<span class="material-symbols-outlined">remove</span>
			</button>
			<input type="number"
				class="w-12 text-center border-none focus:ring-0 bg-transparent text-slate-900 dark:text-white font-bold qty-input"
				name="quantity" value="1" min="<?php echo esc_attr($product->get_min_purchase_quantity()); ?>"
				max="<?php echo esc_attr($product->get_max_purchase_quantity() > 0 ? $product->get_max_purchase_quantity() : ''); ?>" />
			<button type="button" class="px-4 py-3 text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800 qty-plus">
				<span class="material-symbols-outlined">add</span>
			</button>
		</div>

		<button type="submit"
			class="flex-1 flex items-center justify-center gap-2 bg-primary text-white px-8 py-3 rounded-lg font-bold hover:bg-primary/90 transition-all shadow-lg shadow-primary/20 single_add_to_cart_button button alt">
			<span class="material-symbols-outlined">shopping_bag</span>
			<?php echo esc_html($product->single_add_to_cart_text()); ?>
		</button>

		<input type="hidden" name="add-to-cart" value="<?php echo absint($product->get_id()); ?>" />
		<input type="hidden" name="product_id" value="<?php echo absint($product->get_id()); ?>" />
		<input type="hidden" name="variation_id" class="variation_id" value="0" />

		<button type="button"
			class="flex items-center justify-center w-14 h-14 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400 hover:text-red-500 hover:border-red-200 transition-all wishlist-btn"
			data-product-id="<?php echo esc_attr($product->get_id()); ?>">
			<span class="material-symbols-outlined">favorite</span>
		</button>
	</div>
</div>