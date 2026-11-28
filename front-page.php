<?php
/**
 * The template for displaying the home page.
 *
 * @package _wt
 */

get_header(); ?>

<main class="flex-1 flex flex-col w-full pb-20">
    <!-- Hero Section -->
    <?php
    $hero_slides_query = new WP_Query(array(
        'post_type' => 'hero_slide',
        'posts_per_page' => -1,
        'orderby' => 'menu_order',
        'order' => 'ASC',
        'post_status' => 'publish',
    ));
    $has_slides = $hero_slides_query->have_posts();
    $default_bg = 'https://lh3.googleusercontent.com/aida-public/AB6AXuDmFRoY_URyZf9cwl8GmCWs1o8qOqjRAmyxFjVa1BIa949Ycgy_tOQ5tE_lp3m3VnPhf39wrQvbuvwf8MWxj0jqUMBwMSE2qTeIyv26dTsLPbKQuOB0oyyc-5UYnYdaBE3AYxWhpybFY14npH6ZEzwZcO2sGsvb0tp5W3yFy7JWH2uNVml_FPzLvXXIYsksiSR1LxqaV3fWvdHqaQt4HldrfENevO5sMZH-anT9feHxHmWxRsKun9GP1JaepTFvhLHzLYU1B9-6pfo';
    ?>
    <section class="relative w-full overflow-hidden hero-slider-section">

        <!-- Swiper container -->
        <div class="swiper hero-swiper h-full w-full">
            <div class="swiper-wrapper">
                <?php if ($has_slides):
                    while ($hero_slides_query->have_posts()):
                        $hero_slides_query->the_post();
                        $slide_bg = get_field('hero_slide_background') ?: $default_bg;
                        $slide_bg_mobile = get_field('hero_slide_background_mobile');
                        $slide_image_fit = get_field('hero_slide_image_fit') ?: 'cover';
                        if (!in_array($slide_image_fit, array('cover', 'contain'), true)) {
                            $slide_image_fit = 'cover';
                        }
                        $slide_bg_color = sanitize_hex_color((string) get_field('hero_slide_bg_color')) ?: '#0d0d0d';
                        $slide_video = get_field('hero_slide_video');
                        $slide_img_fit_class = ($slide_image_fit === 'contain') ? 'object-contain' : 'object-cover';
                        $slide_style_attr = (!$slide_video && $slide_image_fit === 'contain')
                            ? ' style="background-color: ' . esc_attr($slide_bg_color) . ';"'
                            : '';
                        $is_first_slide = ($hero_slides_query->current_post === 0);
                        $show_logo = (bool) get_field('hero_slide_show_logo');
                        $logo_position_map = array(
                            'top-left'      => 'items-start justify-start pt-6 sm:pt-8 md:pt-10 lg:pt-12 px-6 sm:px-10 md:px-14 lg:px-16',
                            'top'           => 'items-start justify-center pt-6 sm:pt-8 md:pt-10 lg:pt-12 px-6',
                            'top-right'     => 'items-start justify-end pt-6 sm:pt-8 md:pt-10 lg:pt-12 px-6 sm:px-10 md:px-14 lg:px-16',
                            'center-left'   => 'items-center justify-start py-6 px-14 sm:px-20 md:px-24',
                            'center'        => 'items-center justify-center p-6',
                            'center-right'  => 'items-center justify-end py-6 px-14 sm:px-20 md:px-24',
                            'bottom-left'   => 'items-end justify-start pb-14 sm:pb-16 px-6 sm:px-10 md:px-14 lg:px-16',
                            'bottom-center' => 'items-end justify-center pb-14 sm:pb-16 px-6',
                            'bottom-right'  => 'items-end justify-end pb-14 sm:pb-16 px-6 sm:px-10 md:px-14 lg:px-16',
                        );
                        $logo_position = get_field('hero_slide_logo_position') ?: 'top';
                        if (!isset($logo_position_map[$logo_position])) {
                            $logo_position = 'top';
                        }
                        $logo_tone = get_field('hero_slide_logo_tone') ?: 'dark';
                        if (!in_array($logo_tone, array('dark', 'light'), true)) {
                            $logo_tone = 'dark';
                        }
                        $logo_effect = get_field('hero_slide_logo_effect') ?: 'halo';
                        if (!in_array($logo_effect, array('halo', 'glass', 'blur-only'), true)) {
                            $logo_effect = 'halo';
                        }
                        $logo_intervals = array();
                        $logo_intervals_raw = trim((string) get_field('hero_slide_logo_intervals'));
                        if ($show_logo && !empty($slide_video) && $logo_intervals_raw !== '') {
                            $parts = preg_split('/[,;]+/', $logo_intervals_raw);
                            foreach ($parts as $part) {
                                $part = trim($part);
                                if ($part === '') {
                                    continue;
                                }
                                if (preg_match('/^(\d+(?:\.\d+)?)\s*-\s*(\d+(?:\.\d+)?|fin|end)?$/i', $part, $m)) {
                                    $start = (float) $m[1];
                                    $end_raw = isset($m[2]) ? strtolower(trim($m[2])) : '';
                                    $end = ($end_raw === '' || $end_raw === 'fin' || $end_raw === 'end') ? null : (float) $m[2];
                                    if ($end === null || $end > $start) {
                                        $logo_intervals[] = array(
                                            'start' => $start,
                                            'end'   => $end,
                                        );
                                    }
                                }
                            }
                        }
                        $has_timed_logo = !empty($logo_intervals);
                        $logo_anim_class = $has_timed_logo ? 'hero-logo-timed is-logo-hidden' : 'hero-logo-reveal';
                        $logo_intervals_attr = $has_timed_logo ? ' data-logo-intervals="' . esc_attr(wp_json_encode($logo_intervals)) . '"' : '';
                        $logo_tone_class = ($logo_tone === 'light') ? 'text-white' : 'text-[#2b2b2b]';
                        $logo_wrap_classes = sprintf(
                            '%s hero-logo-effect--%s hero-logo-tone--%s %s w-[230px] sm:w-[290px] md:w-[340px] lg:w-[390px] max-w-[82vw]',
                            $logo_anim_class,
                            $logo_effect,
                            $logo_tone,
                            $logo_tone_class
                        );
                        $slide_title = get_field('hero_slide_title');
                        $slide_subtitle = get_field('hero_slide_subtitle');
                        $cta_label = get_field('hero_slide_cta_label');
                        $cta_url = get_field('hero_slide_cta_url');
                        $slide_link = get_field('hero_slide_link');
                        $slide_link_target = get_field('hero_slide_link_target') ? '_blank' : '_self';
                        $text_color = get_field('hero_slide_text_color') ?: '#ffffff';
                        $btn_bg_color = get_field('hero_slide_btn_bg_color') ?: '';
                        $btn_text_color = get_field('hero_slide_btn_text_color') ?: '#ffffff';
                        $has_content = $slide_title || $slide_subtitle || $cta_label;
                        ?>
                        <div class="swiper-slide relative"<?php echo $slide_style_attr; ?>>
                            <?php if ($slide_video): ?>
                                <video class="absolute inset-0 w-full h-full object-cover z-0 pointer-events-none" autoplay loop muted playsinline poster="<?php echo esc_url($slide_bg); ?>">
                                    <source src="<?php echo esc_url($slide_video); ?>" type="video/mp4">
                                </video>
                            <?php else: ?>
                                <picture class="absolute inset-0 w-full h-full z-0 pointer-events-none">
                                    <?php if ($slide_bg_mobile): ?>
                                        <source media="(max-width: 767px)" srcset="<?php echo esc_url($slide_bg_mobile); ?>">
                                    <?php endif; ?>
                                    <img src="<?php echo esc_url($slide_bg); ?>"
                                        alt="<?php echo esc_attr($slide_title ?: get_the_title()); ?>"
                                        class="w-full h-full <?php echo esc_attr($slide_img_fit_class); ?> object-center"
                                        loading="<?php echo $is_first_slide ? 'eager' : 'lazy'; ?>"
                                        <?php if ($is_first_slide): ?>fetchpriority="high"<?php endif; ?> />
                                </picture>
                            <?php endif; ?>
                            <?php if ($show_logo): ?>
                                <div class="absolute inset-0 z-10 pointer-events-none flex <?php echo esc_attr($logo_position_map[$logo_position]); ?>">
                                    <div class="<?php echo esc_attr($logo_wrap_classes); ?>"<?php echo $logo_intervals_attr; ?>>
                                        <?php get_template_part('template-parts/hero-logo', 'svg', array('class' => 'w-full h-auto block')); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if ($slide_link): ?>
                                <a href="<?php echo esc_url($slide_link); ?>"
                                    target="<?php echo esc_attr($slide_link_target); ?>"
                                    <?php if ($slide_link_target === '_blank'): ?>rel="noopener noreferrer"<?php endif; ?>
                                    class="hero-slide-link-overlay absolute inset-0 z-[15]"
                                    aria-label="<?php echo esc_attr($slide_title ?: get_the_title()); ?>">
                                    <span class="sr-only"><?php echo esc_html($slide_title ?: get_the_title()); ?></span>
                                </a>
                            <?php endif; ?>
                            <?php
                            $slide_alignment = get_field('hero_slide_alignment') ?: 'center';
                            if (!in_array($slide_alignment, array('left', 'center', 'right'), true)) {
                                $slide_alignment = 'center';
                            }
                            $align_classes = 'items-center text-center px-6 md:px-8';
                            if ($slide_alignment === 'left') {
                                $align_classes = 'items-start text-left px-6 md:px-24';
                            } elseif ($slide_alignment === 'right') {
                                $align_classes = 'items-end text-right px-6 md:px-24';
                            }
                            ?>
                            <?php if ($has_content): ?>
                            <div class="absolute inset-0 z-[5] pointer-events-none hero-content-scrim hero-content-scrim--<?php echo esc_attr($slide_alignment); ?>"></div>
                            <div class="relative z-20 pointer-events-none h-full flex flex-col <?php echo esc_attr($align_classes); ?> justify-center py-6 md:py-8">
                                <?php if ($slide_title): ?>
                                    <h1
                                        class="text-white max-w-2xl mb-3 md:mb-4 hero-slide-title"
                                        style="color: <?php echo esc_attr($text_color); ?>;">
                                        <?php echo esc_html($slide_title); ?>
                                    </h1>
                                <?php endif; ?>
                                <?php if ($slide_subtitle): ?>
                                    <p class="text-white max-w-xl mb-6 md:mb-8 hero-slide-subtitle"
                                        style="color: <?php echo esc_attr($text_color); ?>; opacity: 0.95;">
                                        <?php echo esc_html($slide_subtitle); ?>
                                    </p>
                                <?php endif; ?>
                                <?php if ($cta_label && $cta_url): ?>
                                    <div class="flex flex-col sm:flex-row gap-4">
                                        <a href="<?php echo esc_url($cta_url); ?>"
                                            class="hero-cta-btn pointer-events-auto inline-flex min-w-[180px] cursor-pointer items-center justify-center rounded-xl h-12 md:h-14 px-8 bg-primary text-white text-sm md:text-base font-semibold tracking-wide shadow-lg shadow-black/25 hover:brightness-110 transition-all"
                                            style="<?php echo $btn_bg_color ? 'background-color: ' . esc_attr($btn_bg_color) . ';' : ''; ?> color: <?php echo esc_attr($btn_text_color); ?>;">
                                            <?php echo esc_html($cta_label); ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>

                    <?php endwhile;
                    wp_reset_postdata();
                else: // Fallback: no slides created yet ?>
                    <div class="swiper-slide relative">
                        <div class="absolute inset-0 bg-cover bg-center"
                            style='background-image: url("<?php echo esc_url($default_bg); ?>");'>
                        </div>
                        <div class="relative h-full flex flex-col items-center justify-center text-center p-6 md:p-8">
                            <h1
                                class="text-white text-4xl font-black leading-tight tracking-[-0.033em] md:text-7xl max-w-4xl mb-6">
                                <?php esc_html_e('Timeless Modernism', '_wt'); ?>
                            </h1>
                            <p class="text-white/90 text-base md:text-xl font-normal leading-relaxed max-w-2xl mb-10">
                                <?php esc_html_e('Transform your space with our curated collection of artisanal furniture and interior essentials. Pure forms, natural materials.', '_wt'); ?>
                            </p>
                            <div class="flex flex-col sm:flex-row gap-4">
                                <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>"
                                    class="flex min-w-[180px] cursor-pointer items-center justify-center rounded-lg h-12 md:h-14 px-8 bg-primary text-white text-base font-semibold tracking-[0.015em] hover:brightness-110 transition-all">
                                    <?php esc_html_e('Shop Now', '_wt'); ?>
                                </a>
                                <a href="#"
                                    class="flex min-w-[180px] cursor-pointer items-center justify-center rounded-lg h-12 md:h-14 px-8 bg-white/10 backdrop-blur-md text-white border border-white/30 text-base font-semibold tracking-[0.015em] hover:bg-white/20 transition-all">
                                    <?php esc_html_e('View Lookbook', '_wt'); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div><!-- /.swiper-wrapper -->

            <?php if ($hero_slides_query->post_count > 1): ?>
                <!-- Swiper Pagination (dots) -->
                <div class="swiper-pagination hero-pagination z-20"></div>
            <?php endif; ?>
        </div><!-- /.swiper -->

        <?php if ($hero_slides_query->post_count > 1): ?>
            <!-- Swiper Navigation Arrows -->
            <button id="hero-prev"
                class="absolute left-4 md:left-6 top-1/2 -translate-y-1/2 z-20 w-12 h-12 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white flex items-center justify-center hover:bg-white/30 transition-all opacity-0 hover:opacity-100 focus:opacity-100 hero-nav-btn">
                <?php echo wt_get_icon('chevron_left', ''); ?>
            </button>
            <button id="hero-next"
                class="absolute right-4 md:right-6 top-1/2 -translate-y-1/2 z-20 w-12 h-12 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white flex items-center justify-center hover:bg-white/30 transition-all opacity-0 hover:opacity-100 focus:opacity-100 hero-nav-btn">
                <?php echo wt_get_icon('chevron_right', ''); ?>
            </button>
        <?php endif; ?>

        <?php /* Estilos movidos a assets/css/styles.css */ ?>

        <?php /* Hero Slider movido a assets/js/front-page.js */ ?>
        <!--
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                new Swiper('.hero-swiper', {
                    loop: true,
                    speed: 700,
                    autoplay: {
                        delay: 5000,
                        disableOnInteraction: false,
                        pauseOnMouseEnter: true,
                    },
                    effect: 'fade',
                    fadeEffect: { crossFade: true },
                    pagination: {
                        el: '.hero-pagination',
                        clickable: true,
                    },
                    navigation: {
                        nextEl: '#hero-next',
                        prevEl: '#hero-prev',
                    },
                    a11y: {
                        prevSlideMessage: '<?php esc_html_e('Previous slide', '_wt'); ?>',
                        nextSlideMessage: '<?php esc_html_e('Next slide', '_wt'); ?>',
                    },
                    on: {
                        click: function (swiper, event) {
                            // Ignore clicks that originate from the CTA button
                            if (event.target.closest('.hero-cta-btn')) return;

                            const activeSlide = swiper.slides[swiper.activeIndex];
                            const link = activeSlide ? activeSlide.dataset.link : null;
                            const target = activeSlide ? activeSlide.dataset.target : '_self';

                            if (link) {
                                window.open(link, target);
                            }
                        },
                    },
                });
            });
        </script>
        -->
    </section>

    <div class="max-w-[1400px] mx-auto w-full">
        <!-- Modalidades de Compra y Pedido (Inspirado en Magnolia Bakery) -->
        <section class="px-6 md:px-10 pt-10 md:pt-16 pb-6">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="text-primary font-bold text-xs uppercase tracking-widest bg-primary/10 px-3.5 py-1.5 rounded-full inline-block mb-3">
                    <?php esc_html_e('¿Cómo deseas ordenar hoy?', '_wt'); ?>
                </span>
                <h2 class="text-slate-900 dark:text-white text-2xl md:text-4xl font-headline-lg font-bold tracking-tight">
                    <?php esc_html_e('Diseñado para cada momento dulce', '_wt'); ?>
                </h2>
                <p class="text-secondary text-sm md:text-base mt-2">
                    <?php esc_html_e('Pide para disfrutar hoy, aparta tu fecha con reserva anticipada o cotiza mesas de postres para grandes eventos.', '_wt'); ?>
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
                <!-- Tarjeta 1: Pagar y Llevar Hoy -->
                <div class="group relative bg-surface-container-lowest dark:bg-slate-800/80 rounded-3xl p-6 sm:p-8 border border-outline-variant/30 hover:border-amber-500/50 transition-all duration-300 shadow-sm hover:shadow-xl flex flex-col justify-between">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-14 h-14 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                            <?php echo wt_get_icon('shopping_bag', 'text-3xl'); ?>
                        </div>
                        <span class="inline-block text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400 bg-amber-100/70 dark:bg-amber-900/40 px-2.5 py-1 rounded-full">
                            <?php esc_html_e('Entrega Inmediata', '_wt'); ?>
                        </span>
                        <h3 class="text-xl font-bold text-on-surface mt-3 mb-2">
                            <?php esc_html_e('Comprar para Hoy', '_wt'); ?>
                        </h3>
                        <p class="text-secondary text-sm leading-relaxed mb-6">
                            <?php esc_html_e('Tortas y postres listos para despacho a domicilio o recogida inmediata hoy mismo. Pago directo y seguro por Nequi al ordenar.', '_wt'); ?>
                        </p>
                    </div>
                    <a href="<?php echo esc_url(add_query_arg('f_featured', '1', get_permalink(wc_get_page_id('shop')))); ?>" 
                        class="w-full py-3.5 px-6 rounded-xl bg-slate-900 dark:bg-slate-700 hover:bg-primary text-white text-sm font-bold text-center transition-all flex items-center justify-center gap-2 shadow-sm">
                        <span><?php esc_html_e('Ver listas para llevar', '_wt'); ?></span>
                        <?php echo wt_get_icon('arrow_forward', 'text-base'); ?>
                    </a>
                </div>

                <!-- Tarjeta 2: Reservar con Anticipación (Destacada) -->
                <div class="group relative bg-gradient-to-b from-rose-50/60 to-white dark:from-slate-800 dark:to-slate-900 rounded-3xl p-6 sm:p-8 border-2 border-primary/40 hover:border-primary transition-all duration-300 shadow-md hover:shadow-2xl flex flex-col justify-between">
                    <span class="absolute -top-3 left-1/2 -translate-x-1/2 bg-primary text-white text-[11px] font-bold px-3 py-0.5 rounded-full uppercase tracking-wider shadow-sm">
                        <?php esc_html_e('Más Popular', '_wt'); ?>
                    </span>
                    <div class="flex flex-col items-center text-center">
                        <div class="w-14 h-14 rounded-2xl bg-primary/10 text-primary flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                            <?php echo wt_get_icon('calendar_month', 'text-3xl'); ?>
                        </div>
                        <span class="inline-block text-[11px] font-bold uppercase tracking-wider text-primary bg-primary/10 px-2.5 py-1 rounded-full">
                            <?php esc_html_e('Horneado Fresco Garantizado', '_wt'); ?>
                        </span>
                        <h3 class="text-xl font-bold text-on-surface mt-3 mb-2">
                            <?php esc_html_e('Reservar con Anticipación', '_wt'); ?>
                        </h3>
                        <p class="text-secondary text-sm leading-relaxed mb-6">
                            <?php esc_html_e('Aparta tu fecha de 2 días hasta 1 año antes. Aseguramos tu cupo en el horno sin pago inicial; pagas 24 horas antes por Nequi.', '_wt'); ?>
                        </p>
                    </div>
                    <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>" 
                        class="w-full py-3.5 px-6 rounded-xl bg-primary hover:brightness-110 text-white text-sm font-bold text-center transition-all flex items-center justify-center gap-2 shadow-md">
                        <span><?php esc_html_e('Ver catálogo y reservar', '_wt'); ?></span>
                        <?php echo wt_get_icon('arrow_forward', 'text-base'); ?>
                    </a>
                </div>

                <!-- Tarjeta 3: Eventos Especiales & Celebraciones (WhatsApp) -->
                <?php
                $wa_number = get_theme_mod('whatsapp_number', '+57 320 3769115');
                $wa_clean = preg_replace('/[^0-9]/', '', $wa_number);
                $wa_catering_url = 'https://wa.me/' . $wa_clean . '?text=' . rawurlencode('Hola Heartmade, me gustaría cotizar un pedido especial para un evento o celebración (+12 tortas/postres).');
                ?>
                <div class="group relative bg-surface-container-lowest dark:bg-slate-800/80 rounded-3xl p-6 sm:p-8 border border-outline-variant/30 hover:border-emerald-500/50 transition-all duration-300 shadow-sm hover:shadow-xl flex flex-col justify-between">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                            <?php echo wt_get_icon('celebration', 'text-3xl'); ?>
                        </div>
                        <span class="inline-block text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400 bg-emerald-100/70 dark:bg-emerald-900/40 px-2.5 py-1 rounded-full">
                            <?php esc_html_e('Grandes Ocasiones', '_wt'); ?>
                        </span>
                        <h3 class="text-xl font-bold text-on-surface mt-3 mb-2">
                            <?php esc_html_e('Eventos & Celebraciones', '_wt'); ?>
                        </h3>
                        <p class="text-secondary text-sm leading-relaxed mb-6">
                            <?php esc_html_e('¿Boda, fiesta o más de 12 tortas? Asesoría directa con Eliana para crear una propuesta dulce totalmente personalizada.', '_wt'); ?>
                        </p>
                    </div>
                    <a href="<?php echo esc_url($wa_catering_url); ?>" target="_blank" rel="noopener noreferrer"
                        class="w-full py-3.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold text-center transition-all flex items-center justify-center gap-2 shadow-sm">
                        <span><?php esc_html_e('Cotizar por WhatsApp', '_wt'); ?></span>
                        <?php echo wt_get_icon('chat', 'text-base'); ?>
                    </a>
                </div>
            </div>
        </section>

        <!-- Featured Products -->
        <?php
        $featured_ids = wc_get_featured_product_ids();
        if (empty($featured_ids)) {
            $featured_ids = get_posts(array(
                'post_type' => 'product',
                'post_status' => 'publish',
                'meta_key' => '_featured',
                'meta_value' => 'yes',
                'fields' => 'ids',
                'posts_per_page' => -1,
            ));
        }

        if (!empty($featured_ids)):
            $featured_query = new WP_Query(array(
                'post_type' => 'product',
                'posts_per_page' => 4,
                'post_status' => 'publish',
                'post__in' => $featured_ids,
                'orderby' => 'post__in',
            ));
            
            $loop = $featured_query;
            if ($loop->have_posts()):
        ?>
        <div class="px-6 md:px-10 pt-12 md:pt-20 pb-2">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-8 gap-4">
                <div>
                    <h2
                        class="text-slate-900 dark:text-white text-2xl md:text-3xl font-semibold leading-tight tracking-[-0.015em]">
                        <?php esc_html_e('Featured Products', '_wt'); ?>
                    </h2>
                    <p class="text-[#4c739a] text-sm md:text-base mt-1">
                        <?php echo esc_html(get_field('featured_products_subtitle') ?: __('Nuestras creaciones favoritas hechas con amor', '_wt')); ?>
                    </p>
                </div>
                <a class="text-primary font-semibold flex items-center gap-1 hover:underline"
                    href="<?php echo esc_url(add_query_arg('f_featured', '1', get_permalink(wc_get_page_id('shop')))); ?>">
                    <?php esc_html_e('View All', '_wt'); ?> <?php echo wt_get_icon('arrow_forward', 'text-sm'); ?>
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8">
                <?php
                    while ($loop->have_posts()):
                        $loop->the_post();
                        global $product;
                        $thumbnail_bg_color = "";
                        $bg_color_style = $thumbnail_bg_color ? 'background-color: ' . esc_attr($thumbnail_bg_color) . ';' : 'background-color: #eff0ef;';
                        ?>
                        <div class="flex flex-col gap-3 group">
                            <div class="relative w-full bg-center bg-no-repeat aspect-square bg-contain rounded-xl overflow-hidden shadow-sm dark:bg-slate-800"
                                style='<?php echo $bg_color_style; ?> background-image: url("<?php echo get_the_post_thumbnail_url(get_the_ID(), 'large'); ?>");'>
                                <?php if ($product->is_featured()): ?>
                                    <span class="absolute top-3 left-3 bg-primary text-white text-[10px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider z-20 shadow-sm pointer-events-none" style="top: 12px; left: 12px;">
                                        <?php esc_html_e('Lista para llevar', '_wt'); ?>
                                    </span>
                                <?php endif; ?>
                                <a href="<?php the_permalink(); ?>" class="absolute inset-0 z-10"></a>
                                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 transition-colors duration-300">
                                </div>
                                <a href="<?php echo esc_url($product->add_to_cart_url()); ?>"
                                    class="absolute bottom-4 left-4 right-4 bg-white/90 dark:bg-slate-900/90 py-3 rounded-lg text-slate-900 dark:text-white text-center font-semibold opacity-0 translate-y-2 group-hover:opacity-100 group-hover:translate-y-0 transition-all duration-300 z-20">
                                    <?php echo $product->is_type('variable') ? esc_html__('Elegir opciones', '_wt') : esc_html__('Quick Add', '_wt'); ?>
                                </a>
                            </div>
                            <div class="mt-2">
                                <a href="<?php the_permalink(); ?>">
                                    <p
                                        class="text-slate-900 dark:text-white text-lg font-semibold leading-normal hover:text-primary transition-colors">
                                        <?php the_title(); ?>
                                    </p>
                                </a>
                                <?php if ($subtitle = wt_get_product_card_subtitle($product)): ?>
                                    <p class="font-label-md text-label-md text-secondary/80 mb-1 leading-normal"><?php echo esc_html($subtitle); ?></p>
                                <?php endif; ?>
                                <p class="font-label-md text-label-md text-secondary wc-price-wrapper">
                                    <?php echo $product->get_price_html(); ?>
                                </p>
                            </div>
                        </div>
                        <?php
                    endwhile;
                ?>
            </div>
        </div>
        <?php
                wp_reset_postdata();
            endif;
        endif;
        ?>

        <!-- New Products -->
        <div class="px-6 md:px-10 py-12 md:py-20">
            <h2
                class="text-slate-900 dark:text-white text-2xl md:text-3xl font-semibold leading-tight tracking-[-0.015em] mb-8">
                <?php esc_html_e('New Products', '_wt'); ?>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <?php
                $args_new = array(
                    'post_type' => 'product',
                    'posts_per_page' => 4,
                    'orderby' => 'date',
                    'order' => 'DESC',
                );
                $loop_new = new WP_Query($args_new);
                if ($loop_new->have_posts()):
                    while ($loop_new->have_posts()):
                        $loop_new->the_post();
                        global $product;
                        ?>
                        <?php
                        $poster_image = get_field('poster_image', get_the_ID());
                        $display_image = $poster_image ?: get_the_post_thumbnail_url(get_the_ID(), 'large');
                        $thumbnail_bg_color = "";
                        $bg_color_style = $thumbnail_bg_color ? 'background-color: ' . esc_attr($thumbnail_bg_color) . ';' : 'background-color: #eff0ef;';
                        ?>
                        <div class="flex flex-col gap-3 group">
                            <div class="relative w-full bg-center bg-no-repeat aspect-square bg-contain rounded-xl overflow-hidden shadow-sm dark:bg-slate-800"
                                style='<?php echo $bg_color_style; ?> background-image: url("<?php echo esc_url($display_image); ?>");'>
                                <?php if ($product->is_featured()): ?>
                                    <span class="absolute top-3 left-3 bg-primary text-white text-[10px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider z-20 shadow-sm pointer-events-none" style="top: 12px; left: 12px;">
                                        <?php esc_html_e('Lista para llevar', '_wt'); ?>
                                    </span>
                                <?php endif; ?>
                                <a href="<?php the_permalink(); ?>" class="absolute inset-0 z-10"></a>
                                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 transition-colors duration-300">
                                </div>
                                <a href="<?php echo esc_url($product->add_to_cart_url()); ?>"
                                    class="absolute bottom-4 left-4 right-4 bg-white/90 dark:bg-slate-900/90 py-3 rounded-lg text-slate-900 dark:text-white text-center font-semibold opacity-0 translate-y-2 group-hover:opacity-100 group-hover:translate-y-0 transition-all duration-300 z-20">
                                    <?php echo $product->is_type('variable') ? esc_html__('Elegir opciones', '_wt') : esc_html__('Quick Add', '_wt'); ?>
                                </a>
                            </div>
                            <div class="mt-2">
                                <a href="<?php the_permalink(); ?>">
                                    <p
                                        class="text-slate-900 dark:text-white text-lg font-semibold leading-normal hover:text-primary transition-colors">
                                        <?php the_title(); ?>
                                    </p>
                                </a>
                                <?php if ($subtitle = wt_get_product_card_subtitle($product)): ?>
                                    <p class="font-label-md text-label-md text-secondary/80 mb-1 leading-normal"><?php echo esc_html($subtitle); ?></p>
                                <?php endif; ?>
                                <p class="font-label-md text-label-md text-secondary wc-price-wrapper">
                                    <?php echo $product->get_price_html(); ?>
                                </p>
                            </div>
                        </div>
                        <?php
                    endwhile;
                    wp_reset_postdata();
                endif;
                ?>
            </div>
        </div>

        <!-- Recomendados para ti -->
        <?php
        $recommended_products = array();

        // Check for viewed products in cookies
        $viewed_products = isset($_COOKIE['wt_viewed_products']) ? explode(',', $_COOKIE['wt_viewed_products']) : array();
        $viewed_products = array_filter(array_map('intval', $viewed_products));

        $viewed_count = count($viewed_products);

        if ($viewed_count > 0) {
            // Get viewed products (most recent first)
            $viewed_products = array_reverse($viewed_products);
            
            // Get as many viewed products as available (max 4)
            $viewed_to_show = array_slice($viewed_products, 0, 4);
            
            $recommended_products = wc_get_products(array(
                'limit' => 4,
                'status' => 'publish',
                'include' => $viewed_to_show,
            ));

            // Use all viewed IDs (including ones that may not exist anymore) to avoid duplicates
            $viewed_product_ids = $viewed_to_show;
            $current_count = count($recommended_products);
            
            if ($current_count < 4) {
                $bestsellers_query = new WP_Query(array(
                    'post_type' => 'product',
                    'posts_per_page' => 8,
                    'post_status' => 'publish',
                    'post__not_in' => $viewed_product_ids,
                    'meta_key' => 'total_sales',
                    'orderby' => 'meta_value_num',
                    'order' => 'DESC',
                    'no_found_rows' => true,
                    'fields' => 'ids',
                ));
                
                // Add best sellers that are not already in viewed products
                foreach ($bestsellers_query->posts as $bestseller_id) {
                    if ($current_count >= 4) break;
                    $bestseller_product = wc_get_product($bestseller_id);
                    if ($bestseller_product) {
                        $recommended_products[] = $bestseller_product;
                        $current_count++;
                    }
                }
            }
        } else {
            // If no viewed products, get best selling products for new users
            $bestsellers_query = new WP_Query(array(
                'post_type' => 'product',
                'posts_per_page' => 4,
                'post_status' => 'publish',
                'meta_key' => 'total_sales',
                'orderby' => 'meta_value_num',
                'order' => 'DESC',
                'no_found_rows' => true,
            ));
            
            $recommended_products = array();
            foreach ($bestsellers_query->posts as $bestseller_id) {
                $bestseller_product = wc_get_product($bestseller_id);
                if ($bestseller_product) {
                    $recommended_products[] = $bestseller_product;
                }
            }
        }

        if (!empty($recommended_products)) :
        ?>
        <div class="px-6 md:px-10 py-12 md:py-20">
            <h2 class="text-slate-900 dark:text-white text-2xl md:text-3xl font-semibold leading-tight tracking-[-0.015em] mb-8">
                <?php esc_html_e('Recomendados para ti', '_wt'); ?>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <?php foreach ($recommended_products as $product) : 
                    $poster_image = get_field('poster_image', $product->get_id());
                    $display_image = $poster_image ?: wp_get_attachment_url($product->get_image_id(), 'large');
                    $thumbnail_bg_color = "";
                    $bg_color_style = $thumbnail_bg_color ? 'background-color: ' . esc_attr($thumbnail_bg_color) . ';' : 'background-color: #eff0ef;';
                ?>
                <div class="flex flex-col gap-3 group">
                    <div class="relative w-full bg-center bg-no-repeat aspect-square bg-contain rounded-xl overflow-hidden shadow-sm dark:bg-slate-800"
                        style='<?php echo $bg_color_style; ?> background-image: url("<?php echo esc_url($display_image); ?>");'>
                        <?php if ($product->is_featured()): ?>
                            <span class="absolute top-3 left-3 bg-primary text-white text-[10px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider z-20 shadow-sm pointer-events-none" style="top: 12px; left: 12px;">
                                <?php esc_html_e('Lista para llevar', '_wt'); ?>
                            </span>
                        <?php endif; ?>
                        <a href="<?php echo esc_url(get_permalink($product->get_id())); ?>" class="absolute inset-0 z-10"></a>
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 transition-colors duration-300">
                        </div>
                        <a href="<?php echo esc_url($product->add_to_cart_url()); ?>"
                            class="absolute bottom-4 left-4 right-4 bg-white/90 dark:bg-slate-900/90 py-3 rounded-lg text-slate-900 dark:text-white text-center font-semibold opacity-0 translate-y-2 group-hover:opacity-100 group-hover:translate-y-0 transition-all duration-300 z-20">
                            <?php echo $product->is_type('variable') ? esc_html__('Elegir opciones', '_wt') : esc_html__('Quick Add', '_wt'); ?>
                        </a>
                    </div>
                    <div class="mt-2">
                        <a href="<?php echo esc_url(get_permalink($product->get_id())); ?>">
                            <p class="text-slate-900 dark:text-white text-lg font-semibold leading-normal hover:text-primary transition-colors">
                                <?php echo esc_html($product->get_name()); ?>
                            </p>
                        </a>
                        <?php if ($subtitle = wt_get_product_card_subtitle($product)): ?>
                            <p class="font-label-md text-label-md text-secondary/80 mb-1 leading-normal"><?php echo esc_html($subtitle); ?></p>
                        <?php endif; ?>
                        <p class="font-label-md text-label-md text-secondary wc-price-wrapper">
                            <?php echo $product->get_price_html(); ?>
                        </p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <!-- Temporada de Eventos -->
        <?php
        $promo_enabled = get_field('home_promo_enabled');
        if ($promo_enabled === null || $promo_enabled): // Show by default if not set
            $promo_title = get_field('home_promo_title') ?: 'Temporada de Eventos';
            $promo_desc = get_field('home_promo_description') ?: 'Reserva tu torta con anticipación y obtén un <strong class="text-primary font-bold">15% de descuento</strong> en pedidos mayores a $200.';
            $promo_img = get_field('home_promo_image') ?: 'https://images.unsplash.com/photo-1535141192574-5d4897c12636?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80';
            $promo_btn_text = get_field('home_promo_btn_text') ?: 'Reservar ahora';
            $promo_btn_url = get_field('home_promo_btn_url') ?: get_permalink(wc_get_page_id('shop'));
        ?>
        <div class="px-6 md:px-10 py-12 md:py-20">
            <div class="flex flex-col lg:flex-row gap-12 items-center">
                <!-- Text Content -->
                <div class="flex-1 flex flex-col justify-center items-start gap-6 lg:pr-8 order-2 lg:order-1">
                    <h2 class="text-on-surface text-3xl md:text-4xl lg:text-5xl font-headline-lg font-bold leading-tight tracking-tight">
                        <?php echo esc_html($promo_title); ?>
                    </h2>
                    <div class="text-secondary text-lg md:text-xl font-body-lg leading-relaxed">
                        <?php echo wp_kses_post($promo_desc); ?>
                    </div>
                    <?php if ($promo_btn_text && $promo_btn_url): ?>
                    <div class="mt-4">
                        <a href="<?php echo esc_url($promo_btn_url); ?>" class="inline-flex items-center justify-center rounded-full h-14 px-10 bg-primary text-white text-base font-semibold tracking-wide hover:brightness-110 transition-all shadow-sm hover:shadow-md">
                            <?php echo esc_html($promo_btn_text); ?>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Single Image -->
                <div class="flex-1 order-1 lg:order-2 w-full">
                    <div class="rounded-3xl overflow-hidden shadow-sm relative group aspect-[4/3]">
                        <img src="<?php echo esc_url($promo_img); ?>" alt="<?php echo esc_attr(strip_tags($promo_title)); ?>" class="w-full h-full object-cover object-center hover:scale-105 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 transition-colors duration-300"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Novedades -->
        <?php
        $novedades_query = new WP_Query(array(
            'post_type' => 'product',
            'posts_per_page' => 1,
            'meta_query' => array(
                array(
                    'key' => 'novedades_poster',
                    'value' => '',
                    'compare' => '!=',
                ),
            ),
        ));
        if ($novedades_query->have_posts()):
            $novedades_query->the_post();
            $poster_vertical = get_field('novedades_poster');
            $video_vertical = get_field('novedades_video_vertical');
            $poster_horizontal = get_field('novedades_poster_horizontal') ?: $poster_vertical;
            $promo_title = get_field('novedades_promo_title') ?: 'Promoción Irresistible';
            $promo_desc = get_field('novedades_promo_desc') ?: get_the_excerpt();
            $promo_btn_text = get_field('novedades_promo_btn_text') ?: 'Pedir la tuya ahora';
            $product_link = get_permalink();
            $product_title = get_the_title();
            
            // Optional fallback description
            if (empty($promo_desc)) {
                $promo_desc = 'Descubre nuestra nueva creación. Hecha con amor para acompañar tus mejores momentos.';
            }
            ?>
            <section class="py-12 mt-12">
                <div class="px-6 md:px-10">
                    <h2 class="font-headline-lg text-headline-lg text-on-surface mb-12 text-center">
                        <?php esc_html_e('Novedades', '_wt'); ?>
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Left Promo Card (Vertical) -->
                        <a href="<?php echo esc_url($product_link); ?>" class="relative overflow-hidden rounded-xl bg-white shadow-sm group block">
                            <div class="aspect-[3/4] relative">
                                <?php if ($video_vertical): ?>
                                    <video class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" autoplay loop muted playsinline>
                                        <source src="<?php echo esc_url($video_vertical); ?>" type="video/mp4">
                                    </video>
                                <?php else: ?>
                                    <img src="<?php echo esc_url($poster_vertical); ?>" alt="<?php echo esc_attr($product_title); ?>" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                                <?php endif; ?>
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent flex flex-col justify-end p-6">
                                    <h3 class="text-white font-headline-md text-headline-md mb-2"><?php echo esc_html($product_title); ?></h3>
                                    <button class="self-start px-6 py-2 bg-primary text-white font-label-md rounded-full hover:bg-surface-tint transition-colors mt-4">Descubrir</button>
                                </div>
                            </div>
                        </a>
                        
                        <!-- Right Promo Card (Horizontal) -->
                        <div class="relative overflow-hidden rounded-xl bg-white shadow-sm group md:col-span-2">
                            <div class="aspect-[3/4] md:aspect-auto md:h-full relative flex flex-col md:flex-row">
                                <div class="flex-1 p-8 md:p-12 flex flex-col justify-center bg-primary-container text-on-primary-container z-10">
                                    <h3 class="font-headline-lg text-headline-lg mb-4"><?php echo esc_html($promo_title); ?></h3>
                                    <div class="font-body-lg text-body-lg mb-8 opacity-90"><?php echo wp_kses_post($promo_desc); ?></div>
                                    <a href="<?php echo esc_url($product_link); ?>" class="self-start inline-flex items-center justify-center px-8 py-3 bg-white text-primary font-label-md rounded hover:bg-surface transition-colors shadow-sm">
                                        <?php echo esc_html($promo_btn_text); ?>
                                    </a>
                                </div>
                                <div class="flex-1 relative h-64 md:h-auto overflow-hidden">
                                    <img src="<?php echo esc_url($poster_horizontal); ?>" alt="<?php echo esc_attr($product_title); ?>" class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <?php 
            wp_reset_postdata();
        endif; ?>

        <!-- Categories -->

        <?php if (false): // Temporarily hidden ?>

    

        <div class="px-6 md:px-10 py-12 md:py-20">
            <h2
                class="text-slate-900 dark:text-white text-[18px] md:text-[22px] font-semibold leading-tight tracking-[0.2em] mb-12 text-center uppercase">
                <?php esc_html_e('Shop By Category', '_wt'); ?>
            </h2>
            <div class="flex flex-wrap justify-center gap-6 md:gap-12">
                <?php
                $selected_cats = get_field('homepage_categories');

                if (!empty($selected_cats)) {
                    $categories = array_slice((array) $selected_cats, 0, 6);
                } else {
                    $uncategorized_id = get_term_by('slug', 'uncategorized', 'product_cat');
                    $categories = get_terms(array(
                        'taxonomy' => 'product_cat',
                        'hide_empty' => true,
                        'number' => 6,
                        'exclude' => $uncategorized_id ? array($uncategorized_id->term_id) : array(),
                    ));
                }

                foreach ($categories as $category):
                    if ($category->slug === 'uncategorized')
                        continue;
                    $thumbnail_id = get_term_meta($category->term_id, 'thumbnail_id', true);
                    $image = wp_get_attachment_url($thumbnail_id) ?: 'https://via.placeholder.com/150';
                    ?>
                    <a href="<?php echo esc_url(add_query_arg('f_cat', $category->slug, get_permalink(wc_get_page_id('shop')))); ?>"
                        class="flex flex-col items-center gap-4 cursor-pointer group">
                        <div class="size-24 md:size-32 rounded-full bg-center bg-cover border-2 border-transparent group-hover:border-primary transition-all p-1"
                            style='background-image: url("<?php echo esc_url($image); ?>");'></div>
                        <p
                            class="font-semibold text-sm md:text-base text-slate-900 dark:text-white group-hover:text-primary transition-colors">
                            <?php echo esc_html($category->name); ?>
                        </p>
                    </a>
                <?php endforeach; ?>

            </div>
        </div>


    

        <!-- Brands / Partners -->
        <div class="px-6 md:px-10 py-12 md:py-20 border-t border-slate-100 dark:border-slate-800">
            <h2
                class="text-slate-900 dark:text-white text-[18px] md:text-[22px] font-semibold leading-tight tracking-[0.2em] mb-12 text-center uppercase">
                <?php esc_html_e('Shop by Brand', '_wt'); ?>
            </h2>
            <div class="relative group/carousel w-full max-w-[1200px] mx-auto overflow-visible">
                <button id="brand-prev"
                    class="absolute left-0 top-1/2 -translate-y-1/2 -translate-x-0 md:-translate-x-12 z-20 w-10 md:h-12 md:w-12 h-10 rounded-full bg-white dark:bg-slate-800 shadow-lg border border-slate-100 dark:border-slate-700 text-slate-900 dark:text-white flex items-center justify-center hover:bg-primary hover:text-white transition-all cursor-pointer">
                    <?php echo wt_get_icon('chevron_left', ''); ?>
                </button>
                <button id="brand-next"
                    class="absolute right-0 top-1/2 -translate-y-1/2 translate-x-0 md:translate-x-12 z-20 w-10 md:h-12 md:w-12 h-10 rounded-full bg-white dark:bg-slate-800 shadow-lg border border-slate-100 dark:border-slate-700 text-slate-900 dark:text-white flex items-center justify-center hover:bg-primary hover:text-white transition-all cursor-pointer">
                    <?php echo wt_get_icon('chevron_right', ''); ?>
                </button>
                <div class="swiper brand-swiper overflow-hidden">
                    <div class="swiper-wrapper">
                        <?php
                        $partners_query = new WP_Query(array(
                            'post_type' => 'partner',
                            'posts_per_page' => -1,
                            'orderby' => 'menu_order',
                            'order' => 'ASC',
                        ));

                        if ($partners_query->have_posts()):
                            while ($partners_query->have_posts()):
                                $partners_query->the_post();
                                $logo_url = get_the_post_thumbnail_url(get_the_ID(), 'full');
                                $bg_color = get_field('background_color');
                                $brand_obj = get_field('brand_link');
                                $container_style = $bg_color ? 'background-color: ' . esc_attr($bg_color) . ';' : '';
                                $brand_url = $brand_obj ? add_query_arg('f_brand', $brand_obj->slug, get_permalink(wc_get_page_id('shop'))) : '#';

                                if ($logo_url):
                                    ?>
                                    <div class="swiper-slide flex flex-col items-center gap-4 group">
                                        <a href="<?php echo esc_url($brand_url); ?>"
                                            class="size-28 md:size-36 rounded-full bg-white dark:bg-slate-800 border-2 border-transparent group-hover:border-primary transition-all p-2 md:p-3 shadow-sm flex items-center justify-center overflow-hidden"
                                            style="<?php echo $container_style; ?>">
                                            <div class="w-full h-full bg-center bg-no-repeat bg-contain"
                                                style='background-image: url("<?php echo esc_url($logo_url); ?>");'></div>
                                        </a>
                                        <p
                                            class="font-semibold text-slate-900 dark:text-white group-hover:text-primary transition-colors text-[10px] md:text-sm uppercase tracking-widest text-center">
                                            <?php the_title(); ?>
                                        </p>
                                    </div>
                                    <?php
                                endif;
                            endwhile;
                            wp_reset_postdata();
                        else: ?>
                            <!-- Placeholders if no partners -->
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                                <div class="swiper-slide flex flex-col items-center gap-4 group">
                                    <div
                                        class="size-28 md:size-36 rounded-full bg-white dark:bg-slate-800 border-2 border-transparent group-hover:border-primary transition-all p-2 md:p-3 shadow-sm flex items-center justify-center overflow-hidden">
                                        <div class="w-full h-full bg-[#eff0ef] dark:bg-slate-700 rounded-full"></div>
                                    </div>
                                    <p
                                        class="font-semibold text-slate-900 dark:text-white group-hover:text-primary transition-colors text-[10px] md:text-sm uppercase tracking-widest text-center">
                                        <?php esc_html_e('Brand Name', '_wt'); ?>
                                    </p>
                                </div>
                            <?php endfor; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>


            <?php endif; ?>


            <?php /* Brand Slider movido a assets/js/front-page.js */ ?>
            <!--
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const swiper = new Swiper('.brand-swiper', {
                        slidesPerView: 2,
                        spaceBetween: 16,
                        loop: true,
                        autoplay: {
                            delay: 3000,
                            disableOnInteraction: false,
                        },
                        navigation: {
                            nextEl: '#brand-next',
                            prevEl: '#brand-prev',
                        },
                        breakpoints: {
                            640: {
                                slidesPerView: 3,
                                spaceBetween: 24,
                            },
                            768: {
                                slidesPerView: 4,
                                spaceBetween: 32,
                            },
                            1024: {
                                slidesPerView: 5,
                                spaceBetween: 40,
                            },
                        }
                    });
                });
            </script>
            -->
        </div>
    </div>
</main>

<?php get_footer(); ?>