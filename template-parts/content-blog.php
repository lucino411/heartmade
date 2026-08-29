<?php
/**
 * Template part for displaying blog post cards
 *
 * @package _wt
 */

$post_id = get_the_ID();
$post_title = get_the_title();
$post_permalink = get_permalink();
$post_date = get_the_date('d M Y');
$post_excerpt = has_excerpt() ? get_the_excerpt() : wp_trim_words(get_the_content(), 20);
$post_cats = get_the_terms($post_id, 'blog_category');
?>

<article class="group">
    <a href="<?php echo esc_url($post_permalink); ?>" class="block">
        <div class="aspect-[4/5] overflow-hidden rounded-xl mb-4 relative bg-slate-100 dark:bg-slate-800">
            <?php if (has_post_thumbnail()): ?>
            <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                 src="<?php echo get_the_post_thumbnail_url($post_id, 'large'); ?>"
                 alt="<?php echo esc_attr($post_title); ?>">
            <?php else: ?>
            <div class="w-full h-full flex items-center justify-center">
                <span class="material-symbols-outlined text-5xl text-slate-300">image</span>
            </div>
            <?php endif; ?>
            
            <?php if ($post_cats): ?>
            <div class="absolute top-4 left-4">
                <span class="bg-primary text-white text-[10px] font-black px-3 py-1.5 rounded uppercase tracking-widest">
                    <?php echo esc_html($post_cats[0]->name); ?>
                </span>
            </div>
            <?php endif; ?>
        </div>
        <div class="space-y-2">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                <?php echo esc_html($post_date); ?>
            </span>
            <h2 class="text-lg font-black tracking-tight text-slate-900 dark:text-white group-hover:text-primary transition-colors leading-tight">
                <?php echo esc_html($post_title); ?>
            </h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 font-light line-clamp-2 leading-relaxed">
                <?php echo esc_html($post_excerpt); ?>
            </p>
        </div>
    </a>
</article>
