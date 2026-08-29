<?php
/**
 * Template Name: Verify Email
 * Description: Página personalizada para verificación de email tras registro.
 * @package _wt
 */

get_header();
?>
<main class="flex-grow flex items-center justify-center px-4 pt-24 pb-12">
    <?php echo do_shortcode('[luxe_verify_email]'); ?>
</main>
<?php get_footer(); ?>
