<?php
/**
 * Template for single blog posts
 *
 * @package _wt
 */

get_header();

while (have_posts()):
    the_post();
?>

<main class="pt-28 md:pt-36 pb-20">
    <article>
        <section class="max-w-7xl mx-auto px-6 md:px-10 mb-12">
            <a href="<?php echo esc_url(home_url('/blog')); ?>"
               class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-primary transition-colors mb-6">
                <span class="material-symbols-outlined">arrow_back</span>
                <?php esc_html_e('Volver al Blog', '_wt'); ?>
            </a>
            <h1 class="text-4xl md:text-5xl font-black tracking-tighter leading-none text-slate-900 dark:text-white">
                <?php the_title(); ?>
            </h1>
            <div class="flex items-center gap-4 mt-4 text-sm text-slate-500 dark:text-slate-400">
                <time datetime="<?php echo get_the_date('c'); ?>">
                    <?php echo get_the_date('d M Y'); ?>
                </time>
                <?php
                $categories = get_the_terms(get_the_ID(), 'blog_category');
                if ($categories):
                    echo ' • ';
                    echo esc_html($categories[0]->name);
                endif;
                ?>
            </div>
        </section>

        <?php if (has_post_thumbnail()): ?>
        <section class="max-w-7xl mx-auto mb-12">
            <div class="aspect-[21/9] overflow-hidden rounded-xl">
                <?php the_post_thumbnail('full', array('class' => 'w-full h-full object-cover')); ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="max-w-3xl mx-auto px-6 md:px-10">
            <div class="prose prose-lg max-w-none prose-headings:font-black prose-headings:tracking-tight prose-a:text-primary dark:prose-invert">
                <?php the_content(); ?>
            </div>

            <?php
            the_post_navigation(
                array(
                    'next_text' => '<span class="text-sm text-slate-500">' . __('Siguiente', '_wt') . '</span><span class="block font-bold text-slate-900 dark:text-white">%title</span>',
                    'prev_text' => '<span class="text-sm text-slate-500">' . __('Anterior', '_wt') . '</span><span class="block font-bold text-slate-900 dark:text-white">%title</span>',
                )
            );
            ?>
        </section>
    </article>
</main>

<?php
endwhile;

get_footer();