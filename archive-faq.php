<?php
/**
 * The template for displaying FAQ archive
 *
 * @package _wt
 */

get_header();

// Obtener la página de configuración FAQ
$faq_settings_page = get_page_by_path('faq-settings');
$faq_settings_id = $faq_settings_page ? $faq_settings_page->ID : 0;
?>

<main class="flex-grow pt-32 pb-24 font-inter">
    <!-- Hero Title Section -->
    <section class="max-w-screen-2xl mx-auto px-6 mb-20">
        <div class="max-w-4xl">
            <?php 
            $hero_subtitle = $faq_settings_id ? get_field('faq_hero_subtitle', $faq_settings_id) : '';
            $hero_title = $faq_settings_id ? get_field('faq_hero_title', $faq_settings_id) : '';
            $hero_description = $faq_settings_id ? get_field('faq_hero_description', $faq_settings_id) : '';
            
            if (empty($hero_subtitle)) $hero_subtitle = 'CENTRO DE AYUDA';
            if (empty($hero_title)) $hero_title = 'Preguntas Frecuentes';
            if (empty($hero_description)) $hero_description = 'Todo lo que necesitas saber sobre el universo Heartmade. Encuentra respuestas rápidas sobre envíos, productos y nuestra visión arquitectónica.';
            ?>
            <span class="text-primary text-xs font-black tracking-[0.2em] uppercase mb-4 block"><?php echo esc_html($hero_subtitle); ?></span>
            <h1 class="text-[3rem] leading-[1] font-extrabold tracking-tighter text-on-surface mb-6"><?php echo esc_html($hero_title); ?></h1>
            <p class="text-on-surface-variant text-lg max-w-xl font-medium leading-relaxed">
                <?php echo wp_kses_post($hero_description); ?>
            </p>
        </div>
    </section>

    <!-- FAQ Layout: Sidebar + Content -->
    <section class="max-w-screen-2xl mx-auto px-6 grid grid-cols-1 md:grid-cols-12 gap-16 items-start">
        <!-- Sidebar Navigation -->
        <aside class="md:col-span-3 md:sticky md:top-32">
            <nav class="space-y-1">
                <?php
                $faq_categories = get_terms(array(
                    'taxonomy' => 'faq_category',
                    'hide_empty' => true,
                ));

                // Map category names to Material Symbols icons
                $category_icons = array(
                    'Pedidos' => 'package_2',
                    'Envíos' => 'local_shipping',
                    'Pagos' => 'payments',
                    'Devoluciones' => 'assignment_return',
                    'Sostenibilidad' => 'eco'
                );

                foreach ($faq_categories as $index => $category) :
                    $icon = isset($category_icons[$category->name]) ? $category_icons[$category->name] : 'help';
                    $is_first = $index === 0;
                ?>
                    <a href="#<?php echo esc_attr($category->slug); ?>" 
                       class="flex items-center gap-3 px-4 py-3 rounded-lg <?php echo $is_first ? 'bg-surface-container-high text-primary font-bold' : 'text-secondary font-semibold hover:bg-surface-container'; ?> transition-all">
                        <span class="material-symbols-outlined <?php echo $is_first ? '' : 'text-inherit'; ?>" <?php echo $is_first ? 'data-weight="fill"' : ''; ?>><?php echo esc_html($icon); ?></span>
                        <?php echo esc_html($category->name); ?>
                    </a>
                <?php endforeach; ?>
            </nav>


        </aside>

        <!-- Main FAQ Content -->
        <div class="md:col-span-9 space-y-16">
            <?php
            if (!empty($faq_categories) && !is_wp_error($faq_categories)) :
                foreach ($faq_categories as $category) :
                    $faq_args = array(
                        'post_type' => 'faq',
                        'posts_per_page' => -1,
                        'tax_query' => array(
                            array(
                                'taxonomy' => 'faq_category',
                                'field' => 'term_id',
                                'terms' => $category->term_id,
                            ),
                        ),
                        'orderby' => 'date',
                        'order' => 'ASC',
                    );
                    $faq_query = new WP_Query($faq_args);

                    if ($faq_query->have_posts()) :
            ?>
                        <div id="<?php echo esc_attr($category->slug); ?>" style="scroll-margin-top: 120px;">
                            <h2 class="text-2xl font-black tracking-tight mb-8 pb-4 border-b-2 border-surface-container"><?php echo esc_html($category->name); ?></h2>
                            <div class="space-y-4">
                                <?php while ($faq_query->have_posts()) : $faq_query->the_post(); ?>
                                    <details class="group bg-surface-container-low rounded-xl overflow-hidden">
                                        <summary class="flex items-center justify-between p-6 cursor-pointer list-none">
                                            <span class="font-bold text-lg text-on-surface"><?php the_title(); ?></span>
                                            <span class="material-symbols-outlined text-primary transition-transform group-open:rotate-180">expand_more</span>
                                        </summary>
                                        <div class="px-6 pb-6 text-on-surface-variant font-medium leading-relaxed">
                                            <?php the_content(); ?>
                                        </div>
                                    </details>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    <?php
                        wp_reset_postdata();
                    endif;
                endforeach;
            endif;
            ?>
            
            <?php
            // Obtener campos ACF con valores por defecto
            $cta_title = $faq_settings_id ? get_field('faq_cta_title', $faq_settings_id) : '';
            $cta_description = $faq_settings_id ? get_field('faq_cta_description', $faq_settings_id) : '';
            $cta_button_text = $faq_settings_id ? get_field('faq_cta_button_text', $faq_settings_id) : '';
            $cta_button_url = $faq_settings_id ? get_field('faq_cta_button_url', $faq_settings_id) : '';
            $cta_image = $faq_settings_id ? get_field('faq_cta_image', $faq_settings_id) : '';
            $cta_image_alt = $faq_settings_id ? get_field('faq_cta_image_alt', $faq_settings_id) : '';

            // Valores por defecto si están vacíos
            if (empty($cta_title)) $cta_title = '¿Aún tienes dudas?';
            if (empty($cta_description)) $cta_description = 'Nuestro equipo de atención al cliente está listo para ayudarte con cualquier consulta técnica o estética.';
            if (empty($cta_button_text)) $cta_button_text = 'Contáctanos Ahora';
            if (empty($cta_button_url)) $cta_button_url = home_url('/contacto/');
            if (empty($cta_image)) $cta_image = 'https://lh3.googleusercontent.com/aida-public/AB6AXuAKE__zEJGPkxHswoMP_fFDeJ9d7zmltiBd56pu2t68znb_6udo6aDBeMiaGxuTUSAvwLpXxGOHx7ByusVUIbGv1L2-qfJUhTsINl_7IL7QUFK7czVoI669VAcuHvQCty6HVHpZ8nbXBBmVTpCrYI5I4-eIHQfsWqOqy2re0iYI9a0_5c6TCWREKNB7BleGGyaEiLdqnVCo-ft10DtFGztSDmfCy-AFt2zR0cERoKKPvIZEwRtwLpp-oOkIjhawvqC4jPs0KWkpMzA';
            if (empty($cta_image_alt)) $cta_image_alt = 'Heartmade Office Space';
            ?>

            <!-- Contact CTA Section (Asymmetric Bento Style) -->
            <div class="mt-24 grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="bg-surface-container p-12 rounded-xl flex flex-col justify-between">
                    <div>
                        <h3 class="text-3xl font-black mb-4"><?php echo esc_html($cta_title); ?></h3>
                        <p class="text-on-surface-variant mb-8 text-lg font-medium"><?php echo esc_html($cta_description); ?></p>
                    </div>
                    <a href="<?php echo esc_url($cta_button_url); ?>" class="w-fit bg-primary text-white font-black px-10 py-4 rounded-lg shadow-lg shadow-primary/20 active:scale-95 transition-all inline-block">
                        <?php echo esc_html($cta_button_text); ?>
                    </a>
                </div>
                <div class="relative h-80 rounded-xl overflow-hidden">
                    <img alt="<?php echo esc_attr($cta_image_alt); ?>" class="w-full h-full object-cover"
                         src="<?php echo esc_url($cta_image); ?>"
                         data-alt="<?php echo esc_attr($cta_image_alt); ?>">
                    <div class="absolute inset-0 bg-black/10"></div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php
get_footer();
