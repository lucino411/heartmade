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

<main class="<?php echo WC()->cart->is_empty() ? 'max-w-[1200px]' : 'max-w-[1500px]'; ?> mx-auto w-full px-4 py-8 transition-all duration-300 flex flex-col lg:flex-row gap-8 items-start" id="single-product-main">
    <div class="flex-1 w-full">
        <?php while (have_posts()): ?>
            <?php the_post(); ?>

            <?php wc_get_template_part('content', 'single-product'); ?>

        <?php endwhile; // end of the loop. ?>
    </div>

    <!-- Cart Sidebar -->
    <aside class="flex-shrink-0 border-l border-slate-200 dark:border-slate-800 bg-white dark:bg-background-dark w-full lg:w-40 sticky top-24 h-fit <?php echo WC()->cart->is_empty() ? 'hidden' : ''; ?>" id="persistent-cart">
        <div id="side-cart-wrapper">
            <?php echo wt_render_side_cart(); ?>
        </div>
        <div id="side-cart-status" class="hidden" data-items-count="<?php echo WC()->cart->get_cart_contents_count(); ?>"></div>
    </aside>
</main>

<?php
get_footer('shop');
