<?php
/**
 * Template for Blog archive (archive-blog)
 * Displays the list of blog posts for the 'blog' CPT
 *
 * @package _wt
 */

get_header();

$paged = get_query_var('paged') ? get_query_var('paged') : 1;
$posts_per_page_grid = 6;

$featured_post = false;
$exclude_ids = array();

$hero_args = array(
    'post_type' => 'blog',
    'posts_per_page' => 1,
    'post_status' => 'publish',
    'orderby' => 'date',
    'order' => 'DESC',
    'no_found_rows' => true,
);
$hero_query = new WP_Query($hero_args);
if ($hero_query->have_posts()) {
    $hero_query->the_post();
    $featured_post = $hero_query->post;
    $exclude_ids[] = $featured_post->ID;
}
wp_reset_postdata();

$grid_args = array(
    'post_type' => 'blog',
    'posts_per_page' => $posts_per_page_grid,
    'paged' => $paged,
    'post_status' => 'publish',
    'post__not_in' => $exclude_ids,
    'orderby' => 'date',
    'order' => 'DESC',
);

$grid_query = new WP_Query($grid_args);
$total_pages = $grid_query->max_num_pages;

$categories = get_terms(array('taxonomy' => 'blog_category', 'hide_empty' => true));
?>

<main class="pt-24 md:pt-28 pb-20" id="blog-main">
<?php if ($featured_post && $paged == 1): ?>
    <section class="px-6 md:px-10 mb-20" id="blog-hero-section">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-0 bg-slate-50 dark:bg-slate-800/50 overflow-hidden rounded-xl shadow-sm">
            <div class="lg:col-span-7 h-[400px] lg:h-[500px] relative">
                <?php
                $principal_image = get_field('principal_image', $featured_post->ID);
                if ($principal_image):
                ?>
                <img class="absolute inset-0 w-full h-full object-cover object-top"
                     src="<?php echo esc_url($principal_image); ?>"
                     alt="<?php echo esc_attr($featured_post->post_title); ?>">
                <?php elseif (has_post_thumbnail($featured_post->ID)): ?>
                <img class="absolute inset-0 w-full h-full object-cover object-top"
                     src="<?php echo get_the_post_thumbnail_url($featured_post->ID, 'large'); ?>"
                     alt="<?php echo esc_attr($featured_post->post_title); ?>">
                <?php else: ?>
                <div class="absolute inset-0 w-full h-full bg-slate-200 dark:bg-slate-700 flex items-center justify-center">
                    <span class="material-symbols-outlined text-6xl text-slate-400">image</span>
                </div>
                <?php endif; ?>
            </div>
            <div class="lg:col-span-5 flex flex-col justify-center p-10 lg:p-16 bg-slate-50 dark:bg-slate-800/50">
                <span class="text-xs font-black tracking-widest text-primary uppercase mb-6">
                    <?php esc_html_e('Historia Destacada', '_wt'); ?>
                </span>
                <h1 class="text-3xl lg:text-4xl font-black tracking-tighter text-slate-900 dark:text-white mb-6 leading-tight">
                    <?php echo esc_html($featured_post->post_title); ?>
                </h1>
                <p class="text-slate-600 dark:text-slate-400 text-base mb-8 leading-relaxed font-light">
                    <?php echo wp_trim_words($featured_post->post_excerpt ? $featured_post->post_excerpt : strip_tags($featured_post->post_content), 30); ?>
                </p>
                <div>
                    <a class="inline-block bg-primary text-white font-black px-8 py-3 rounded-lg shadow-lg shadow-primary/20 hover:opacity-90 transition-all duration-300 uppercase tracking-widest text-xs"
                       href="<?php echo get_permalink($featured_post->ID); ?>">
                        <?php esc_html_e('Leer más', '_wt'); ?>
                    </a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

    <div class="px-6 md:px-10 grid grid-cols-1 lg:grid-cols-12 gap-10">
        <aside class="lg:col-span-2">
            <div>
                <h3 class="text-xs font-black tracking-widest text-slate-900 dark:text-white uppercase mb-6">
                    <?php esc_html_e('Categorías', '_wt'); ?>
                </h3>
                <ul class="space-y-3" id="blog-categories">
                    <li>
                        <a class="blog-category-link text-sm font-medium text-primary border-l-2 border-primary pl-3 transition-colors cursor-pointer"
                           data-category="">
                            <?php esc_html_e('Todas', '_wt'); ?>
                    </a>
                    </li>
                    <?php foreach ($categories as $cat): ?>
                    <li>
                        <a class="blog-category-link text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-primary transition-colors cursor-pointer"
                           data-category="<?php echo esc_attr($cat->slug); ?>">
                            <?php echo esc_html($cat->name); ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>

        <div class="lg:col-span-10" id="blog-grid-container">
            <?php
            $grid_posts = array();
            if ($grid_query->have_posts()) {
                while ($grid_query->have_posts()) {
                    $grid_query->the_post();
                    $grid_posts[] = $grid_query->post;
                }
                wp_reset_postdata();
            }
            ?>
            <?php if (!empty($grid_posts)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-10" id="blog-grid">
                <?php 
                foreach ($grid_posts as $post): 
                    setup_postdata($post);
                    get_template_part('template-parts/content', 'blog');
                endforeach; 
                wp_reset_postdata();
                ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="mt-16 flex justify-center" id="blog-load-more-container">
                <button id="blog-load-more" 
                        class="bg-primary text-white font-black px-10 py-4 rounded-xl shadow-lg shadow-primary/20 hover:opacity-90 transition-all duration-300 uppercase tracking-widest text-xs flex items-center gap-3"
                        data-page="1" 
                        data-total="<?php echo $total_pages; ?>"
                        data-url="<?php echo admin_url('admin-ajax.php'); ?>">
                    <span><?php esc_html_e('Cargar más artículos', '_wt'); ?></span>
                    <span class="material-symbols-outlined text-sm animate-spin hidden" id="blog-loader">sync</span>
                </button>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="text-center py-20" id="blog-empty">
                <span class="material-symbols-outlined text-6xl text-slate-300 mb-4">article</span>
                <p class="text-lg text-slate-500"><?php esc_html_e('No hay entradas publicadas aún.', '_wt'); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php wp_reset_postdata(); ?>

<?php
get_footer();