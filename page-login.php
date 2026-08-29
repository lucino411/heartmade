<?php
/**
 * The template for displaying the cart page
 *
 * @package _wt
 */

get_header(); 
?>

<main class="flex-grow flex items-center justify-center px-4 py-12">
    <?php echo do_shortcode('[luxe_login redirect="/"]'); ?>
</main>

<?php 
get_footer();