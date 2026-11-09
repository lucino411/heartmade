<?php
/**
 * The template for displaying the cart page
 *
 * @package _wt
 */

get_header();
?>

<main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 sm:py-10 max-w-[1400px] mx-auto w-full">
    <?php
    while (have_posts()):
        the_post();
        echo do_shortcode('[woocommerce_cart]');
    endwhile;
    ?>
</main>

<?php
get_footer();
