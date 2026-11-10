<?php
/**
 * The Template for displaying all single products
 *
 * @package WooCommerce\Templates
 * @version 1.6.4
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

get_header('shop'); ?>

<?php
$cart_count = function_exists('wt_get_persistent_cart_count') ? wt_get_persistent_cart_count() : ((function_exists('WC') && WC()->cart && !WC()->cart->is_empty()) ? WC()->cart->get_cart_contents_count() : 0);
$cart_has_items = $cart_count > 0;
?>

<main class="max-w-[1200px] mx-auto w-full px-4 py-8 transition-all duration-300 <?php echo $cart_has_items ? 'has-persistent-cart' : ''; ?>" id="single-product-main">
    <div class="w-full">
        <?php while (have_posts()): ?>
            <?php the_post(); ?>

            <?php wc_get_template_part('content', 'single-product'); ?>

        <?php endwhile; // end of the loop. ?>
    </div>

    <!-- Cart Sidebar Pegado al Borde Derecho (Estilo Amazon / AliExpress) -->
    <aside class="bg-white dark:bg-background-dark <?php echo !$cart_has_items ? 'hidden' : ''; ?>" id="persistent-cart">
        <div id="side-cart-wrapper" class="h-full flex flex-col overflow-hidden">
            <?php echo wt_render_side_cart(); ?>
        </div>
        <div id="side-cart-status" class="hidden" data-items-count="<?php echo $cart_count; ?>"></div>
    </aside>
</main>

<?php
get_footer('shop');
