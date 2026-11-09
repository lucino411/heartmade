<?php
/**
 * Template Name: Finalizar Compra
 * Description: Plantilla para la página de Checkout (Finalizar Compra / Finalizar Reserva)
 *
 * @package _wt
 */

get_header();
?>

<main class="flex-1 w-full">
    <?php
    while (have_posts()):
        the_post();
        the_content();
    endwhile;
    ?>
</main>

<?php
get_footer();

