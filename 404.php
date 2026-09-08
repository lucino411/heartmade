<?php
/**
 * The template for displaying 404 pages (not found)
 *
 * @link https://codex.wordpress.org/Creating_an_Error_404_Page
 *
 * @package _wt
 */

get_header();
?>

<section id="primary" class="content-area">
    <main id="main" class="site-main">
        <div class="error-404 not-found" style="text-align: center; padding: 100px 20px; max-width: 600px; margin: 0 auto;">
            <header class="page-header">
                <h1 class="page-title" style="font-size: 80px; color: #d67a7a; margin-bottom: 20px; font-weight: bold;">¡Ups! 🍰</h1>
                <h2 style="font-size: 32px; color: #333; margin-bottom: 30px; font-weight: 600;">Parece que nos comimos esta página...</h2>
            </header>

            <div class="page-content">
                <p style="font-size: 18px; color: #666; margin-bottom: 40px; line-height: 1.6;">
                    La página que buscas no existe, ha sido movida o simplemente desapareció. Pero no te preocupes, ¡todavía tenemos muchas tortas deliciosas para ti!
                </p>
                
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="display: inline-block; background-color: #d67a7a; color: #fff; padding: 15px 30px; border-radius: 30px; text-decoration: none; font-weight: bold; font-size: 16px; transition: opacity 0.3s; margin-bottom: 40px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">Volver al inicio</a>
                
                <div style="margin-top: 40px; border-top: 1px solid #eee; padding-top: 40px;">
                    <p style="margin-bottom: 20px; color: #888; font-size: 15px;">¿Buscas algo en específico?</p>
                    <div style="max-width: 400px; margin: 0 auto;">
                        <?php get_search_form(); ?>
                    </div>
                </div>
            </div><!-- .page-content -->
        </div>
    </main><!-- #main -->
</section><!-- #primary -->

<?php
get_footer();
