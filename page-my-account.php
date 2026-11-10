<?php
/**
 * Template Name: Mi Cuenta
 * Description: Plantilla para la página de Mi Cuenta de WooCommerce
 *
 * @package _wt
 */

get_header();
?>

<main class="flex-1 w-full" id="primary">
    <?php
    while (have_posts()):
        the_post();
        the_content();
    endwhile;
    ?>
</main>

<?php
get_footer();
