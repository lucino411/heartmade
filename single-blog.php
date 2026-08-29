<?php
/**
 * Template for single blog posts (single-blog)
 *
 * @package _wt
 */

get_header();

while (have_posts()):
    the_post();

    $current_post_id = get_the_ID();
    $principal_image = get_field('principal_image', $current_post_id);
    $categories = get_the_terms($current_post_id, 'blog_category');
    $category_id = $categories ? $categories[0]->term_id : 0;
    $category_name = $categories ? $categories[0]->name : '';
    $author_name = get_the_author();
    $author_id = get_the_author_meta('ID');
    $post_date = get_the_date('d M Y');
    $post_datetime = get_the_date('c');
?>

<main class="pt-0 pb-20">
    <!-- Hero Section -->
    <header class="w-full h-[500px] md:h-[716px] relative overflow-hidden bg-slate-100 dark:bg-slate-900 z-0">
        <?php if ($principal_image): ?>
            <img src="<?php echo esc_url($principal_image); ?>" class="w-full h-full object-cover object-position-top" alt="<?php the_title_attribute(); ?>">
        <?php elseif (has_post_thumbnail()): ?>
            <?php the_post_thumbnail('full', array('class' => 'w-full h-full object-cover object-position-top', 'alt' => get_the_title())); ?>
        <?php else: ?>
            <div class="w-full h-full bg-gradient-to-br from-slate-100 to-slate-200 dark:from-slate-800 dark:to-slate-900 flex items-center justify-center">
                <span class="material-symbols-outlined text-9xl text-slate-300 dark:text-slate-700">article</span>
            </div>
        <?php endif; ?>
        <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"></div>
    </header>

    <!-- Article Content -->
    <div class="max-w-screen-2xl mx-auto px-6 md:px-10 grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 py-12 lg:py-16">
        <!-- Main Column -->
        <article class="lg:col-span-8 space-y-10">
            <!-- Back to Blog Link -->
            <a href="<?php echo esc_url(get_post_type_archive_link('blog')); ?>" class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-slate-500 hover:text-primary transition-colors dark:text-slate-400 dark:hover:text-primary -mb-4">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                <?php esc_html_e('Volver al blog', '_wt'); ?>
            </a>

            <!-- Metadata & Title -->
            <div class="space-y-6">
                <div class="flex items-center gap-4 text-xs font-bold uppercase tracking-widest text-primary">
                    <?php if ($category_name): ?>
                        <span><?php echo esc_html($category_name); ?></span>
                        <span class="w-8 h-[1px] bg-slate-300 dark:bg-slate-600"></span>
                    <?php endif; ?>
                    <span class="text-slate-500 dark:text-slate-400"><?php echo esc_html($post_date); ?></span>
                </div>
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-black tracking-tighter text-slate-900 dark:text-white leading-[1.1]">
                    <?php the_title(); ?>
                </h1>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                        <?php echo get_avatar($author_id, 40, '', '', array('class' => 'w-full h-full object-cover')); ?>
                    </div>
                    <div class="text-sm">
                        <p class="font-bold text-slate-900 dark:text-white"><?php echo esc_html($author_name); ?></p>
                        <p class="text-slate-500 dark:text-slate-400"><?php esc_html_e('Editor', '_wt'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Body Text -->
            <div class="prose prose-lg max-w-none text-slate-600 dark:text-slate-300 leading-relaxed font-display">
                <?php the_content(); ?>
            </div>

            <!-- Social Sharing -->
            <div class="pt-8 border-t border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <span class="text-xs font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400"><?php esc_html_e('Compartir esta historia', '_wt'); ?></span>
                <div class="flex gap-3">
                    <button class="share-btn w-10 h-10 flex md:hidden items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-primary hover:text-white transition-all" data-platform="share" aria-label="<?php esc_attr_e('Compartir', '_wt'); ?>">
                        <span class="material-symbols-outlined text-sm">share</span>
                    </button>
                    <button class="share-btn px-4 py-2 flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-black dark:hover:bg-white dark:hover:text-black hover:text-white transition-colors text-xs font-bold uppercase tracking-tighter" data-platform="x" aria-label="<?php esc_attr_e('X', '_wt'); ?>">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z"/></svg>
                        <span>Post</span>
                    </button>
                    <button class="share-btn px-4 py-2 flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-[#1877f2] hover:text-white transition-colors text-xs font-bold uppercase tracking-tighter" data-platform="facebook" aria-label="<?php esc_attr_e('Facebook', '_wt'); ?>">
                        <span class="material-symbols-outlined text-base">thumb_up</span>
                        <span>Facebook</span>
                    </button>
                    <?php $contact_instagram = get_field('contact_instagram', 256); ?>
                    <button class="share-btn px-4 py-2 flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-gradient-to-tr hover:from-[#f09433] hover:via-[#dc2743] hover:to-[#bc1888] hover:text-white transition-all text-xs font-bold uppercase tracking-tighter" data-platform="instagram" data-url="<?php echo esc_url($contact_instagram ? $contact_instagram : 'https://instagram.com'); ?>" aria-label="<?php esc_attr_e('Instagram', '_wt'); ?>">
                        <span class="material-symbols-outlined text-base">photo_camera</span>
                        <span>Instagram</span>
                    </button>
                </div>
            </div>
        </article>

        <!-- Sidebar -->
        <aside class="lg:col-span-4 space-y-12">
            <!-- Related Articles Section -->
            <section class="space-y-8">
                <h3 class="text-xs font-black uppercase tracking-[0.2em] text-slate-900 dark:text-white pb-4 border-b-2 border-primary w-fit"><?php esc_html_e('Relacionados', '_wt'); ?></h3>
                <div class="space-y-10">
                    <?php
                    $related_articles = array();

                    if ($category_id) {
                        $same_category_articles = new WP_Query(array(
                            'post_type' => 'blog',
                            'post_status' => 'publish',
                            'posts_per_page' => 3,
                            'post__not_in' => array($current_post_id),
                            'tax_query' => array(
                                array(
                                    'taxonomy' => 'blog_category',
                                    'field' => 'term_id',
                                    'terms' => $category_id,
                                ),
                            ),
                            'orderby' => 'date',
                            'order' => 'DESC',
                        ));

                        if ($same_category_articles->have_posts()) {
                            while ($same_category_articles->have_posts()) {
                                $same_category_articles->the_post();
                                $related_articles[] = get_post();
                            }
                        }
                        wp_reset_postdata();
                    }

                    $articles_needed = 3 - count($related_articles);

                    if ($articles_needed > 0 && $category_id) {
                        $other_articles = new WP_Query(array(
                            'post_type' => 'blog',
                            'post_status' => 'publish',
                            'posts_per_page' => $articles_needed,
                            'post__not_in' => array_merge(array($current_post_id), wp_list_pluck($related_articles, 'ID')),
                            'tax_query' => array(
                                'relation' => 'OR',
                                array(
                                    'taxonomy' => 'blog_category',
                                    'field' => 'term_id',
                                    'terms' => $category_id,
                                    'operator' => 'NOT IN',
                                ),
                            ),
                            'orderby' => 'date',
                            'order' => 'DESC',
                        ));

                        if ($other_articles->have_posts()) {
                            while ($other_articles->have_posts()) {
                                $other_articles->the_post();
                                $related_articles[] = get_post();
                            }
                        }
                        wp_reset_postdata();
                    }

                    if (count($related_articles) < 3) {
                        $articles_needed = 3 - count($related_articles);
                        $exclude_ids = array_merge(array($current_post_id), wp_list_pluck($related_articles, 'ID'));

                        $fallback_articles = new WP_Query(array(
                            'post_type' => 'blog',
                            'post_status' => 'publish',
                            'posts_per_page' => $articles_needed,
                            'post__not_in' => $exclude_ids,
                            'orderby' => 'date',
                            'order' => 'DESC',
                        ));

                        if ($fallback_articles->have_posts()) {
                            while ($fallback_articles->have_posts()) {
                                $fallback_articles->the_post();
                                $related_articles[] = get_post();
                            }
                        }
                        wp_reset_postdata();
                    }

                    if ($related_articles):
                        foreach (array_slice($related_articles, 0, 3) as $related_post):
                            setup_postdata($related_post);
                            $related_categories = get_the_terms($related_post->ID, 'blog_category');
                            $related_category_name = $related_categories ? $related_categories[0]->name : '';
                    ?>
                    <div class="group cursor-pointer" onclick="window.location.href='<?php echo esc_url(get_permalink($related_post->ID)); ?>'">
                        <div class="aspect-[4/3] overflow-hidden rounded-xl mb-4 bg-slate-100 dark:bg-slate-800">
                            <?php if (has_post_thumbnail($related_post->ID)): ?>
                                <?php echo get_the_post_thumbnail($related_post->ID, 'medium', array('class' => 'w-full h-full object-cover object-position-top transition-transform duration-500 group-hover:scale-110')); ?>
                            <?php else: ?>
                                <div class="w-full h-full bg-slate-200 dark:bg-slate-700 flex items-center justify-center">
                                    <span class="material-symbols-outlined text-4xl text-slate-400">article</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if ($related_category_name): ?>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-primary"><?php echo esc_html($related_category_name); ?></span>
                        <?php endif; ?>
                        <h4 class="font-bold text-lg mt-1 leading-tight text-slate-900 dark:text-white group-hover:text-primary transition-colors">
                            <?php echo esc_html(get_the_title($related_post->ID)); ?>
                        </h4>
                    </div>
                    <?php
                        endforeach;
                        wp_reset_postdata();
                    else:
                    ?>
                    <p class="text-sm text-slate-500 dark:text-slate-400"><?php esc_html_e('No hay noticias relacionadas.', '_wt'); ?></p>
                    <?php endif; ?>
                </div>
            </section>
        </aside>
    </div>
</main>

<?php
endwhile;

get_footer();