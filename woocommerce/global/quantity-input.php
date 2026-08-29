<?php
/**
 * Product quantity inputs
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/global/quantity-input.php.
 *
 * @package WooCommerce\Templates
 * @version 9.4.0
 *
 * @var bool   $readonly If the input is readonly.
 * @var string $type     Type of the input.
 */

defined('ABSPATH') || exit;

/* translators: %s: Quantity. */
$label = !empty($args['product_name']) ? sprintf(esc_html__('%s quantity', 'woocommerce'), wp_strip_all_tags($args['product_name'])) : esc_html__('Quantity', 'woocommerce');

?>
<style>
.quantity input.qty::-webkit-outer-spin-button,
.quantity input.qty::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
.quantity input.qty {
    -moz-appearance: textfield;
}
</style>
<div
    class="quantity flex items-center border border-[#cfdbe7] dark:border-slate-700 rounded-lg w-fit bg-[#f6f7f8] dark:bg-slate-800 h-10 overflow-hidden">
    <?php
    /**
     * Hook to output something before the quantity input field.
     *
     * @since 7.2.0
     */
    do_action('woocommerce_before_quantity_input_field');
    ?>

    <button type="button"
        class="minus px-3 py-1 hover:text-primary transition-colors flex items-center justify-center h-full">
        <span class="material-symbols-outlined text-sm">remove</span>
    </button>

    <label class="screen-reader-text" for="<?php echo esc_attr($input_id); ?>">
        <?php echo esc_html($label); ?>
    </label>
    <input type="<?php echo esc_attr($type); ?>" <?php echo $readonly ? 'readonly' : ''; ?>
        id="<?php echo esc_attr($input_id); ?>"
        class="qty <?php echo esc_attr((!empty($classes)) ? join(' ', (array) $classes) : ''); ?> bg-transparent border-none text-center w-12 text-sm font-bold focus:ring-0 p-0 h-full appearance-none"
        name="<?php echo esc_attr($input_name); ?>" value="<?php echo esc_attr($input_value); ?>"
        aria-label="<?php esc_attr_e('Product quantity', 'woocommerce'); ?>" size="4"
        min="<?php echo esc_attr($min_value); ?>" max="<?php echo esc_attr(0 < $max_value ? $max_value : ''); ?>" <?php if (!$readonly): ?> step="<?php echo esc_attr($step); ?>" placeholder="<?php echo esc_attr($placeholder); ?>"
            inputmode="<?php echo esc_attr($inputmode); ?>"
            autocomplete="<?php echo esc_attr(isset($autocomplete) ? $autocomplete : 'on'); ?>" <?php endif; ?> />

    <button type="button"
        class="plus px-3 py-1 hover:text-primary transition-colors flex items-center justify-center h-full">
        <span class="material-symbols-outlined text-sm">add</span>
    </button>

    <?php
    /**
     * Hook to output something after the quantity input field.
     *
     * @since 7.2.0
     */
    do_action('woocommerce_after_quantity_input_field');
    ?>
</div>