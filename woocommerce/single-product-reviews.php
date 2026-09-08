<?php
/**
 * Product reviews template
 *
 * @package WooCommerce\Templates
 * @version 8.8.0
 */

defined('ABSPATH') || exit;

global $product;

if (!comments_open()) {
    return;
}

$rating_count = $product->get_rating_count();
$review_count = $product->get_review_count();
$average      = $product->get_average_rating();

$reviews_per_page = 10;
$current_page     = get_query_var('paged') ? absint(get_query_var('paged')) : 1;
$offset           = ($current_page - 1) * $reviews_per_page;

$comments_args = array(
    'post_id'     => $product->get_id(),
    'status'      => 'approve',
    'type'        => 'review',
    'number'      => $reviews_per_page,
    'offset'      => $offset,
    'orderby'     => 'comment_date',
    'order'       => 'DESC',
);

$comments = get_comments($comments_args);
$total_comments = get_comments(array(
    'post_id'     => $product->get_id(),
    'status'      => 'approve',
    'type'        => 'review',
    'count'       => true,
));

$total_pages = ceil($total_comments / $reviews_per_page);

$rating_counts = array();
for ($i = 1; $i <= 5; $i++) {
    $count = get_comments(array(
        'post_id'   => $product->get_id(),
        'status'    => 'approve',
        'type'      => 'review',
        'meta_key'  => 'rating',
        'meta_value' => $i,
        'count'     => true,
    ));
    $rating_counts[$i] = $count;
}
?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-12 items-start">
    <!-- Rating Summary -->
    <div class="flex flex-col gap-4">
        <h3 class="text-2xl font-bold text-slate-900 dark:text-white">
            <?php esc_html_e('Opiniones de los clientes', '_wt'); ?>
        </h3>
        
        <div class="flex items-center gap-4">
            <span class="text-5xl font-black text-slate-900 dark:text-white">
                <?php echo number_format($average, 1); ?>
            </span>
            <div class="flex flex-col justify-center">
                <div class="flex text-primary mb-0.5">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <?php if ($i <= floor($average)): ?>
                            <?php echo wt_get_icon('star', 'font-fill text-xl'); ?>
                        <?php elseif ($i - 0.5 <= $average): ?>
                            <?php echo wt_get_icon('star_half', 'text-xl'); ?>
                        <?php else: ?>
                            <?php echo wt_get_icon('star', 'text-xl'); ?>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
                <span class="text-sm text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    <?php printf(
                        esc_html__('Basado en %d valoraciones', '_wt'),
                        $review_count
                    ); ?>
                </span>
            </div>
        </div>

        <div class="mt-4 space-y-3">
            <?php for ($i = 5; $i >= 1; $i--): 
                $percentage = $review_count > 0 ? ($rating_counts[$i] / $review_count) * 100 : 0;
                ?>
                <div class="flex items-center gap-3">
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-300 flex-shrink-0 w-8">
                        <?php printf(_n('%d ★', '%d ★', $i, '_wt'), $i); ?>
                    </span>
                    <div class="flex-1 h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                        <div class="h-full bg-primary" style="width: <?php echo esc_attr($percentage); ?>%"></div>
                    </div>
                    <span class="text-xs text-slate-500 min-w-[32px] text-right">
                        <?php echo $rating_counts[$i]; ?>
                    </span>
                </div>
            <?php endfor; ?>
        </div>

        <?php
        $user_id = get_current_user_id();
        $user_email = $user_id ? wp_get_current_user()->user_email : '';
        $can_review = false;
        $review_error = '';

        if ($user_id || $user_email) {
            if (wc_customer_bought_product($user_email, $user_id, $product->get_id())) {
                global $wpdb;
                $existing_review = $wpdb->get_var($wpdb->prepare(
                    "SELECT comment_ID FROM $wpdb->comments WHERE comment_post_ID = %d AND ( comment_author_email = %s OR ( user_id > 0 AND user_id = %d ) ) AND comment_type IN ('review', '') AND comment_approved != 'trash' LIMIT 1",
                    $product->get_id(),
                    $user_email,
                    $user_id
                ));
                
                if ($existing_review) {
                    $review_error = esc_html__('Ya valoraste este producto.', '_wt');
                } else {
                    $can_review = true;
                }
            } else {
                $review_error = esc_html__('Solo los compradores verificados pueden valorar este producto.', '_wt');
            }
        } else {
            $review_error = esc_html__('Debes iniciar sesión para valorar este producto.', '_wt');
        }
        ?>

        <?php if (!is_user_logged_in()): ?>
            <div class="mt-6 p-6 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-100 dark:border-slate-800">
                <h4 class="font-bold text-slate-900 dark:text-white mb-4"><?php esc_html_e('Inicia sesión para valorar', '_wt'); ?></h4>
                <?php
                woocommerce_login_form(array(
                    'message'  => '',
                    'redirect' => get_permalink() . '#reviews',
                    'hidden'   => false,
                ));
                ?>
            </div>
        <?php elseif ($can_review): ?>
            <button class="mt-6 w-full py-3 border-2 border-primary text-primary font-bold rounded-lg hover:bg-primary/5 transition-colors review-form-toggle">
                <?php esc_html_e('Escribir una valoración', '_wt'); ?>
            </button>
        <?php else: ?>
            <div class="mt-6 w-full py-3 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-sm font-medium rounded-lg text-center">
                <?php echo $review_error; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Reviews List -->
    <div class="md:col-span-2 flex flex-col gap-10">
        <?php if (empty($comments)): ?>
            <p class="text-slate-500 text-sm">
                <?php esc_html_e('No hay reseñas todavía. ¡Sé el primero en valorar este producto!', '_wt'); ?>
            </p>
        <?php else: ?>
            <?php foreach ($comments as $comment): 
                $rating = get_comment_meta($comment->comment_ID, 'rating', true);
                if (empty($rating)) {
                    $rating = 0;
                }
                $review_date = get_comment_date('M j, Y', $comment->comment_ID);
                $author = $comment->comment_author;
                $is_verified = wc_review_is_from_verified_owner($comment->comment_ID);
                ?>
                <div class="flex flex-col gap-4 pb-8 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex justify-between items-start">
                        <div class="flex flex-col gap-1">
                            <div class="flex text-primary">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php if ($i <= intval($rating)): ?>
                                        <?php echo wt_get_icon('star', 'text-sm font-fill'); ?>
                                    <?php else: ?>
                                        <?php echo wt_get_icon('star', 'text-sm'); ?>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <?php if (!empty($comment->comment_title)): ?>
                            <h4 class="font-bold text-slate-900 dark:text-white">
                                <?php echo esc_html($comment->comment_title); ?>
                            </h4>
                            <?php endif; ?>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-bold text-slate-900 dark:text-white">
                                <?php echo esc_html($author); ?>
                            </p>
                            <p class="text-xs text-slate-500">
                                <?php echo esc_html($review_date); ?>
                            </p>
                        </div>
                    </div>

                    <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed">
                        <?php echo wp_kses_post($comment->comment_content); ?>
                    </p>

                    <!-- Review Reply (if exists) -->
                    <?php 
                    // Get child comments (replies) for this review using a direct query for better performance
                    global $wpdb;
                    
                    $child_comments = $wpdb->get_results($wpdb->prepare(
                        "SELECT * FROM $wpdb->comments 
                        WHERE comment_post_ID = %d 
                        AND comment_parent = %d 
                        AND comment_approved = '1' 
                        ORDER BY comment_date ASC",
                        $product->get_id(),
                        $comment->comment_ID
                    ));
                    
                    if (!empty($child_comments)): ?>
                        <?php foreach ($child_comments as $reply): 
                            $reply_user_id = $reply->user_id;
                            ?>
                            <div class="mt-6 ml-4 pl-6 border-l-2 border-[#FF6B00] flex flex-col gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="size-10 bg-slate-200 dark:bg-slate-800 rounded-full flex items-center justify-center overflow-hidden">
                                        <?php echo wt_get_icon('person', 'text-slate-400 text-2xl'); ?>
                                    </div>
                                    <div class="flex flex-col">
                                        <div class="flex items-center gap-2">
                                            <p class="text-sm font-bold text-slate-900 dark:text-white">
                                                <?php echo esc_html($reply->comment_author); ?>
                                            </p>
                                            <?php if ($reply_user_id && user_can($reply_user_id, 'manage_options')): ?>
                                                <span class="text-[10px] bg-slate-100 dark:bg-slate-800 text-slate-500 px-1.5 py-0.5 rounded uppercase tracking-wider font-bold">
                                                    <?php esc_html_e('Staff', '_wt'); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-xs text-slate-500">
                                            <?php echo get_comment_date('M j, Y', $reply->comment_ID); ?>
                                        </p>
                                    </div>
                                </div>
                                <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed italic">
                                    <?php echo wp_kses_post($reply->comment_content); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="flex justify-center gap-2">
                    <?php 
                    $paginate_args = array(
                        'base'      => get_permalink() . 'reviews/page/%#%',
                        'format'    => '?paged=%#%',
                        'current'   => $current_page,
                        'total'     => $total_pages,
                        'prev_text' => wt_get_icon('chevron_left'),
                        'next_text' => wt_get_icon('chevron_right'),
                        'mid_size'  => 1,
                    );
                    echo paginate_links($paginate_args);
                    ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($can_review): ?>
        <!-- Review Form (Hidden by default) -->
        <div id="review_form_wrapper" class="review-form-wrapper hidden mt-8 p-6 bg-slate-50 dark:bg-slate-800 rounded-xl">
            <h3 class="text-xl font-bold text-slate-900 dark:text-white mb-6">
                <?php esc_html_e('Escribir una valoración', '_wt'); ?>
            </h3>
            
            <?php 
            $rating_stars = '<div class="mb-4 custom-star-rating-wrapper"><p class="comment-form-rating"><label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">' . esc_html__('Tu puntuación', '_wt') . '</label></p><div class="custom-stars flex gap-1 cursor-pointer">';
            for ($i = 1; $i <= 5; $i++) {
                $rating_stars .= '<a href="#" class="custom-star-' . $i . ' inline-block px-1 text-slate-300 transition-colors" data-value="' . $i . '">';
                $rating_stars .= '<span class="icon-empty block">' . wt_get_icon('star', 'text-3xl') . '</span>';
                $rating_stars .= '<span class="icon-filled hidden">' . wt_get_icon('star_filled', 'text-3xl') . '</span>';
                $rating_stars .= '</a>';
            }
            $rating_stars .= '</div><input type="hidden" name="rating" id="custom_rating" value="" /></div>';
            
            $comment_form = array(
                'title_reply'         => '',
                'submit_button'       => '<button type="submit" class="mt-6 w-full py-3 bg-primary text-white font-bold rounded-lg hover:bg-primary/90 transition-colors">' . esc_html__('Enviar valoración', '_wt') . '</button>',
                'comment_field'       => $rating_stars . '<div class="mb-4"><label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">' . esc_html__('Tu valoración', '_wt') . '</label><textarea class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:ring-1 focus:ring-primary focus:border-primary" rows="5" name="comment" placeholder="' . esc_attr__('Escribe tu opinión sobre el producto...', '_wt') . '" required></textarea></div>',
                'fields'              => array(
                    'author' => '<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4"><div><label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">' . esc_html__('Nombre', '_wt') . '</label><input type="text" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:ring-1 focus:ring-primary focus:border-primary" name="author" required></div>',
                    'email'  => '<div><label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">' . esc_html__('Email', '_wt') . '</label><input type="email" class="w-full p-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:ring-1 focus:ring-primary focus:border-primary" name="email" required></div></div>',
                ),
                'logged_in_as'        => '',
                'comment_notes_before' => '',
            );
            
            $comment_form = apply_filters('woocommerce_product_review_comment_form_args', $comment_form);
            
            comment_form($comment_form, $product->get_id());
            ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.querySelector('.review-form-toggle');
    const formWrapper = document.getElementById('review_form_wrapper');
    
    if (toggleBtn && formWrapper) {
        toggleBtn.addEventListener('click', function() {
            formWrapper.classList.toggle('hidden');
            if (!formWrapper.classList.contains('hidden')) {
                formWrapper.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    // Star rating hover and click functionality
    // Usamos .custom-stars en lugar de .stars para evitar el conflicto con el JS nativo de WooCommerce
    const starLinks = document.querySelectorAll('.custom-stars a');
    const ratingInput = document.getElementById('custom_rating');
    
    if (starLinks.length > 0) {
        starLinks.forEach(function(star, index) {
            star.addEventListener('mouseenter', function() {
                starLinks.forEach(function(s, i) {
                    const iconEmpty = s.querySelector('.icon-empty');
                    const iconFilled = s.querySelector('.icon-filled');
                    if (iconEmpty && iconFilled) {
                        s.style.color = i <= index ? '#ec5b12' : '#cbd5e1';
                        if (i <= index) {
                            iconEmpty.classList.replace('block', 'hidden');
                            iconFilled.classList.replace('hidden', 'block');
                        } else {
                            iconEmpty.classList.replace('hidden', 'block');
                            iconFilled.classList.replace('block', 'hidden');
                        }
                    }
                });
            });

            star.addEventListener('mouseleave', function() {
                const currentRating = ratingInput && ratingInput.value ? parseInt(ratingInput.value, 10) : 0;
                starLinks.forEach(function(s, i) {
                    const iconEmpty = s.querySelector('.icon-empty');
                    const iconFilled = s.querySelector('.icon-filled');
                    if (iconEmpty && iconFilled) {
                        if (currentRating > 0 && i < currentRating) {
                            s.style.color = '#ec5b12';
                            iconEmpty.classList.replace('block', 'hidden');
                            iconFilled.classList.replace('hidden', 'block');
                        } else {
                            s.style.color = '#cbd5e1';
                            iconEmpty.classList.replace('hidden', 'block');
                            iconFilled.classList.replace('block', 'hidden');
                        }
                    }
                });
            });

            star.addEventListener('click', function(e) {
                e.preventDefault();
                const value = parseInt(star.getAttribute('data-value'), 10);
                if (ratingInput) {
                    ratingInput.value = value;
                }
                starLinks.forEach(function(s, i) {
                    const iconEmpty = s.querySelector('.icon-empty');
                    const iconFilled = s.querySelector('.icon-filled');
                    if (iconEmpty && iconFilled) {
                        if (i < value) {
                            s.style.color = '#ec5b12';
                            iconEmpty.classList.replace('block', 'hidden');
                            iconFilled.classList.replace('hidden', 'block');
                        } else {
                            s.style.color = '#cbd5e1';
                            iconEmpty.classList.replace('hidden', 'block');
                            iconFilled.classList.replace('block', 'hidden');
                        }
                    }
                });
            });
        });
    }
});
</script>
