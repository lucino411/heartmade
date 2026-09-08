<?php
/**
 * Template for Contact page
 *
 * @package _wt
 */

/*
 * Template Name: Contacto
 */

get_header();

while (have_posts()):
    the_post();
?>

<?php /* Estilos movidos a assets/css/styles.css */ ?>

<main class="pt-28 md:pt-36" style="padding-bottom: 0;">
    <section class="max-w-7xl mx-auto px-6 md:px-10 mb-16">
        <h1 class="text-5xl md:text-7xl font-black tracking-tighter uppercase leading-none text-slate-900 dark:text-white">
            <?php esc_html_e('Contacto', '_wt'); ?>
        </h1>
        <div class="w-16 h-1.5 bg-primary mt-6"></div>
    </section>

    <section class="max-w-7xl mx-auto px-6 md:px-10 grid grid-cols-1 md:grid-cols-12 gap-10 md:gap-14 mb-20">
        <div class="md:col-span-4 bg-white rounded-2xl p-7 sm:p-8 border border-gray-100 shadow-[0_4px_20px_-2px_rgba(26,34,50,0.05),0_2px_6px_-1px_rgba(26,34,50,0.03)] space-y-8">
            <?php if (get_field('contact_address')): ?>
            <div>
                <h3 class="text-[10px] font-black tracking-[0.2em] uppercase text-slate-400 mb-4">
                    <?php esc_html_e('Dirección', '_wt'); ?>
                </h3>
                <p class="text-lg font-semibold leading-relaxed text-slate-900 dark:text-white">
                    <?php echo esc_html(get_field('contact_address')); ?>
                </p>
            </div>
            <?php endif; ?>

            <?php if (get_field('contact_phone')): ?>
            <div>
                <h3 class="text-[10px] font-black tracking-[0.2em] uppercase text-slate-400 mb-4">
                    <?php esc_html_e('Teléfono', '_wt'); ?>
                </h3>
                <a href="tel:<?php echo esc_attr(preg_replace('/\s+/', '', get_field('contact_phone'))); ?>"
                   class="text-lg font-semibold text-slate-900 dark:text-white hover:text-primary transition-colors">
                    <?php echo esc_html(get_field('contact_phone')); ?>
                </a>
            </div>
            <?php endif; ?>

            <?php if (get_field('contact_email')): ?>
            <div>
                <h3 class="text-[10px] font-black tracking-[0.2em] uppercase text-slate-400 mb-4">
                    <?php esc_html_e('Email', '_wt'); ?>
                </h3>
                <a href="mailto:<?php echo esc_attr(get_field('contact_email')); ?>"
                   class="text-lg font-semibold text-primary hover:underline transition-all">
                    <?php echo esc_html(get_field('contact_email')); ?>
                </a>
            </div>
            <?php endif; ?>

            <?php if (get_field('contact_instagram') || get_field('contact_facebook') || get_field('contact_tiktok')): ?>
            <div class="pt-8 border-t border-slate-200 dark:border-slate-700">
                <h3 class="text-[10px] font-black tracking-[0.2em] uppercase text-slate-400 mb-4">
                    <?php esc_html_e('Redes Sociales', '_wt'); ?>
                </h3>
                <div class="flex gap-4">
                    <?php if (get_field('contact_facebook')): ?>
                    <a href="<?php echo esc_url(get_field('contact_facebook')); ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="flex items-center justify-center text-slate-500 hover:text-[#1877F2] transition-all">
                        <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.469h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.469h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                    <?php endif; ?>
                    <?php if (get_field('contact_instagram')): ?>
                    <a href="<?php echo esc_url(get_field('contact_instagram')); ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="flex items-center justify-center text-slate-500 hover:text-[#E4405F] transition-all">
                        <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                    </a>
                    <?php endif; ?>
                    <?php if (get_field('contact_tiktok')): ?>
                    <a href="<?php echo esc_url(get_field('contact_tiktok')); ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="flex items-center justify-center text-slate-500 hover:text-black dark:hover:text-white transition-all">
                        <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.16-3.44-3.35-3.46-5.71-.02-1.29.26-2.54.85-3.65.68-1.35 1.84-2.4 3.19-2.94 1.25-.53 2.65-.67 3.97-.47.16.03.32.06.49.09V14c-1.57-.46-3.32-.05-4.52 1.05-1.02.94-1.5 2.37-1.19 3.73.28 1.13 1.05 2.11 2.06 2.6 1.42.67 3.17.47 4.39-.53 1.18-.94 1.83-2.4 1.8-3.92-.05-3.87-.02-7.75-.03-11.62-.01-1.76-.01-3.52-.01-5.29z"/></svg>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="md:col-span-8 contact-form-wrapper bg-white rounded-2xl p-6 sm:p-10 border border-gray-100 shadow-[0_4px_20px_-2px_rgba(26,34,50,0.05),0_2px_6px_-1px_rgba(26,34,50,0.03)]">
            <?php the_content(); ?>
            <p style="font-size: 11px; color: #9ca3af; margin-top: 20px; text-align: center;">
                Este sitio está protegido por reCAPTCHA y se aplican la 
                <a href="https://policies.google.com/privacy" style="color: #6b7280; text-decoration: underline;" target="_blank">Política de Privacidad</a> y los 
                <a href="https://policies.google.com/terms" style="color: #6b7280; text-decoration: underline;" target="_blank">Términos de Servicio</a> de Google.
            </p>
        </div>
    </section>

    <section id="mapa-cobertura" class="w-full h-[400px] md:h-[500px] bg-slate-100 dark:bg-slate-800 relative overflow-hidden scroll-mt-24">
        <?php if (get_field('contact_map')): ?>
            <div class="contact-map-wrapper" style="width: 100%; height: 100%;">
                <?php echo get_field('contact_map'); ?>
            </div>
            <style>
                .contact-map-wrapper iframe {
                    width: 100% !important;
                    height: 100% !important;
                }
            </style>
        <?php else: ?>
        <div class="absolute inset-0 flex items-center justify-center">
            <div class="text-center">
                <?php echo wt_get_icon('map', 'text-5xl text-slate-400 mb-4'); ?>
                <p class="text-slate-500 font-semibold"><?php esc_html_e('Mapa de Google', '_wt'); ?></p>
                <p class="text-slate-400 text-sm mt-1"><?php esc_html_e('Añadir embed de Google Maps en los campos ACF', '_wt'); ?></p>
            </div>
        </div>
        <?php endif; ?>
    </section>
</main>

<?php
endwhile;

get_footer();