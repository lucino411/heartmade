<?php
/**
 * The template for displaying product content within loops
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/content-product.php.
 *
 * @see     https://docs.woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

defined('ABSPATH') || exit;

global $product;

$thumbnail_bg_color = "";
$bg_color_style = $thumbnail_bg_color ? 'background-color: ' . esc_attr($thumbnail_bg_color) . ';' : 'background-color: #eff0ef;';

// Check if the product is a valid WooCommerce product and ensure its visibility before proceeding.
if (!is_a($product, WC_Product::class) || !$product->is_visible()) {
    return;
}
?>
<div <?php wc_product_class('group relative flex flex-col !flex-nowrap p-0 m-0', $product); ?>>
    <div class="relative aspect-square rounded-xl overflow-hidden mb-4 shadow-sm w-full dark:bg-slate-800" style="<?php echo $bg_color_style; ?>">
        <a href="<?php the_permalink(); ?>" class="absolute inset-0 z-10"></a>
        <?php
        /**
         * Product Image - Ensure object-contain and 100% height/width
         */
        $image_id = $product->get_image_id();
        if ($image_id) {
            echo wp_get_attachment_image($image_id, 'large', false, array(
                'class' => 'w-full h-full min-h-full object-contain group-hover:scale-105 transition-transform duration-500',
                'style' => 'height: 100% !important; width: 100% !important;'
            ));
        } else {
            echo wc_placeholder_img('large', array(
                'class' => 'w-full h-full min-h-full object-contain',
                'style' => 'height: 100% !important; width: 100% !important;'
            ));
        }
        ?>

        <?php if ($product->is_featured()): ?>
            <span
                class="absolute top-4 left-4 bg-primary text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-widest z-20 shadow-sm pointer-events-none" style="top: 12px; left: 12px;">
                <?php esc_html_e('Lista para llevar', '_wt'); ?>
            </span>
        <?php elseif ($product->is_on_sale()): ?>
            <span
                class="absolute top-4 left-4 bg-rose-500 text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-widest z-20">
                <?php esc_html_e('Sale', 'woocommerce'); ?>
            </span>
        <?php elseif ($product->get_date_created() > date('Y-m-d', strtotime('-30 days'))): ?>
            <span
                class="absolute top-4 left-4 bg-primary text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-widest z-20">
                <?php esc_html_e('New', '_wt'); ?>
            </span>
        <?php endif; ?>

        <!-- Badge de Reserva Anticipada -->
        <span class="absolute top-3 right-3 bg-white/95 dark:bg-slate-900/95 backdrop-blur-sm text-primary text-[10px] font-bold px-2.5 py-1 rounded-full shadow-sm flex items-center gap-1 z-20 pointer-events-none border border-primary/20">
            <?php echo wt_get_icon('calendar_month', 'text-xs'); ?>
            <span><?php esc_html_e('Acepta Reserva', '_wt'); ?></span>
        </span>

        <div
            class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-4 gap-2 z-30 pointer-events-none">
            <a href="<?php echo esc_url($product->add_to_cart_url()); ?>"
                class="flex-1 h-10 bg-white dark:bg-slate-900 text-[#0d141b] dark:text-white text-xs font-bold rounded-lg flex items-center justify-center gap-2 shadow-xl hover:bg-primary hover:text-white transition-all ajax_add_to_cart add_to_cart_button pointer-events-auto"
                data-product_id="<?php echo esc_attr($product->get_id()); ?>"
                data-product_sku="<?php echo esc_attr($product->get_sku()); ?>">
                <?php echo wt_get_icon('shopping_bag', 'text-lg'); ?>
                <?php echo esc_html($product->is_type('variable') ? __('Elegir opciones', '_wt') : $product->add_to_cart_text()); ?>
            </a>
            <button
                class="wishlist-btn w-10 h-10 bg-white dark:bg-slate-900 text-[#0d141b] dark:text-white rounded-lg flex items-center justify-center shadow-xl hover:text-primary transition-all pointer-events-auto"
                data-product-id="<?php echo esc_attr($product->get_id()); ?>">
                <?php echo wt_get_icon('favorite', 'text-lg'); ?>
            </button>
        </div>
    </div>

    <div class="product-info flex-1 flex flex-col">
        <a href="<?php the_permalink(); ?>" class="block">
            <h4
                class="text-sm font-semibold text-[#0d141b] dark:text-white capitalize mb-1 hover:text-primary transition-colors">
                <?php the_title(); ?>
            </h4>
        </a>
        
        <?php if ($subtitle = wt_get_product_card_subtitle($product)): ?>
            <p class="font-label-md text-label-md text-secondary/80 mb-1 leading-normal"><?php echo esc_html($subtitle); ?></p>
        <?php endif; ?>

        <div class="text-sm font-medium mt-auto wc-price-wrapper text-secondary font-label-md">
            <?php if ($product->is_on_sale() && $product->get_regular_price()): ?>
                <div class="flex items-center">
                    <span
                        class="text-outline-variant line-through mr-2 font-label-md text-label-md"><?php echo wc_price($product->get_regular_price()); ?></span>
                    <span class="text-secondary font-label-md text-label-md"><?php echo wc_price($product->get_price()); ?></span>
                </div>
            <?php else: ?>
                <p class="text-secondary font-label-md text-label-md"><?php echo $product->get_price_html(); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>