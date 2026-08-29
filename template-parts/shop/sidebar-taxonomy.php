<?php
/**
 * Template part for displaying the shop sidebar filters on taxonomy pages
 *
 * @package _wt
 */

$show_taxonomy_filters = get_query_var('show_taxonomy_filters', false);
$filter_parent_id = get_query_var('filter_parent_id', 0);
$current_category_id = get_query_var('current_category_id', 0);

// Check if we have f_cat in URL - if empty or not present, don't apply filters
$has_f_cat_in_url = isset($_GET['f_cat']) && !empty($_GET['f_cat']);

// Get the clean taxonomy URL without filter parameters
// If we have a filter context, the "no-filters" root should be the Level 1 ancestor
$taxonomy_url = get_term_link($current_category_id, 'product_cat');
if ($filter_parent_id > 0) {
    $ancestors = get_ancestors($filter_parent_id, 'product_cat');
    $root_id = !empty($ancestors) ? end($ancestors) : $filter_parent_id;
    $root_link = get_term_link($root_id, 'product_cat');
    if (!is_wp_error($root_link)) {
        $taxonomy_url = $root_link;
    }
}
$taxonomy_url = remove_query_arg(array('f_cat', 'f_brand', 'f_min_price', 'f_max_price', 'paged'), $taxonomy_url);

// Get dynamic min/max prices from the shop
global $wpdb;
$price_query = $wpdb->get_row("
    SELECT MIN(CAST(meta_value AS DECIMAL(10,2))) as min_price, 
           MAX(CAST(meta_value AS DECIMAL(10,2))) as max_price 
    FROM {$wpdb->postmeta} 
    WHERE meta_key = '_price' 
    AND post_id IN (SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish')
");

$shop_min_price = floor($price_query->min_price ?? 0);
$shop_max_price = ceil($price_query->max_price ?? 500);

// Get current filter values from URL - handle both array and string formats
// Remove duplicates and empty values
$current_cats_raw = isset($_GET['f_cat']) ? $_GET['f_cat'] : array();
if (is_array($current_cats_raw)) {
    $current_cats = array_unique(array_filter(array_map('sanitize_text_field', $current_cats_raw)));
} elseif ($current_cats_raw) {
    $current_cats = array(sanitize_text_field($current_cats_raw));
} else {
    $current_cats = array();
}

$current_brands_raw = isset($_GET['f_brand']) ? $_GET['f_brand'] : array();
if (is_array($current_brands_raw)) {
    $current_brands = array_unique(array_filter(array_map('sanitize_text_field', $current_brands_raw)));
} elseif ($current_brands_raw) {
    $current_brands = array(sanitize_text_field($current_brands_raw));
} else {
    $current_brands = array();
}

// Sanitize and set current min/max for the inputs
$current_min = isset($_GET['f_min_price']) ? floatval(preg_replace('/[^0-9.]/', '', $_GET['f_min_price'])) : $shop_min_price;
$current_max = isset($_GET['f_max_price']) ? floatval(preg_replace('/[^0-9.]/', '', $_GET['f_max_price'])) : $shop_max_price;

?>
<style>
    .price-range-wrapper {
        position: relative;
        height: 24px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
    }

    .price-range-inputs {
        position: absolute;
        width: 100%;
        height: 4px;
        background: none;
        pointer-events: none;
        z-index: 10;
    }

    .price-range-inputs input {
        position: absolute;
        width: 100%;
        height: 4px;
        top: 0;
        background: none;
        pointer-events: none;
        -webkit-appearance: none;
        appearance: none;
        margin: 0;
    }

    .price-range-inputs input::-webkit-slider-thumb {
        height: 20px;
        width: 20px;
        border-radius: 50%;
        background: transparent;
        border: none;
        pointer-events: auto;
        -webkit-appearance: none;
        cursor: pointer;
    }

    .price-range-inputs input::-moz-range-thumb {
        height: 20px;
        width: 20px;
        border-radius: 50%;
        background: transparent;
        border: none;
        pointer-events: auto;
        cursor: pointer;
    }

    /* Fix checkbox focus ring clipping */
    .filter-section .no-scrollbar {
        padding-left: 4px;
        padding-right: 4px;
        margin-left: -4px;
        margin-right: -4px;
    }

    /* AJAX Loading State */
    #shop-content-wrapper {
        transition: opacity 0.3s ease;
    }

    #shop-content-wrapper.is-loading {
        opacity: 0.35;
        pointer-events: none;
        cursor: wait;
    }

    #shop-content-wrapper {
        scroll-margin-top: 100px;
    }
</style>

<aside class="w-80 flex-shrink-0 hidden md:block">
    <form action="<?php echo esc_url($taxonomy_url); ?>" method="get" id="shop-filter-form">
        <div id="shop-sidebar-content"
            class="sticky top-20 bg-white dark:bg-slate-900/50 p-6 rounded-xl border border-[#e7edf3] dark:border-slate-800 shadow-sm">
            <div class="mb-6 flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <h1 class="text-[#0d141b] dark:text-white text-lg font-bold">
                        <?php esc_html_e('Filters', '_wt'); ?>
                    </h1>
                </div>

                <div id="active-filters-container">
                    <?php
                    $has_filters = !empty($current_cats) || !empty($current_brands) || $current_min > $shop_min_price || $current_max < $shop_max_price;
                    if (!$has_filters): ?>
                        <p class="text-[#4c739a] dark:text-slate-400 text-xs">
                            <?php esc_html_e('Refine your selection', '_wt'); ?>
                        </p>
                    <?php else: ?>
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            <?php foreach ($current_cats as $cat_slug):
                                $term = get_term_by('slug', $cat_slug, 'product_cat');
                                if ($term): ?>
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-primary/10 text-primary border border-primary/20">
                                        <?php echo esc_html($term->name); ?>
                                    </span>
                                <?php endif;
                            endforeach; ?>

                            <?php foreach ($current_brands as $brand_slug):
                                $term = get_term_by('slug', $brand_slug, 'product_brand');
                                if ($term): ?>
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                        <?php echo esc_html($term->name); ?>
                                    </span>
                                <?php endif;
                            endforeach; ?>

                            <?php if ($current_min > $shop_min_price || $current_max < $shop_max_price): ?>
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                                    <?php echo '$' . $current_min . ' - $' . $current_max; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($has_filters): ?>
                    <div>
                        <a href="<?php echo esc_url($taxonomy_url); ?>" id="reset-all-filters"
                            class="text-primary text-xs font-semibold hover:underline">
                            <?php esc_html_e('Reset All Filters', '_wt'); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="shop-filters-widgets space-y-8">
                <!-- Categories -->
                <div class="filter-section">
                    <h3 class="text-[#0d141b] dark:text-white text-sm font-bold mb-3">
                        <?php esc_html_e('Categories', '_wt'); ?>
                    </h3>
                    <div class="space-y-1 max-h-96 overflow-y-auto no-scrollbar">
                        <?php
                        if ($show_taxonomy_filters && $filter_parent_id > 0) {
                            // Find the Level 1 root ancestor
                            $root_id = $filter_parent_id;
                            $ancestors = get_ancestors($filter_parent_id, 'product_cat');
                            if (!empty($ancestors)) {
                                // $ancestors is [parent, grandparent, ...]
                                // If filter_parent_id is level 2, ancestors[0] is level 1
                                // if filter_parent_id is level 3, ancestors[1] is level 1
                                $root_id = end($ancestors);
                            }

                            // Get all Level 2 categories under the Root (Level 1)
                            $l2_categories = get_terms(array(
                                'taxonomy' => 'product_cat',
                                'hide_empty' => true,
                                'parent' => $root_id,
                            ));

                            if (!is_wp_error($l2_categories) && !empty($l2_categories)) {
                                foreach ($l2_categories as $l2_cat) {
                                    // Get all Level 3 categories under this Level 2
                                    $l3_categories = get_terms(array(
                                        'taxonomy' => 'product_cat',
                                        'hide_empty' => true,
                                        'parent' => $l2_cat->term_id,
                                    ));

                                    if (!is_wp_error($l3_categories) && !empty($l3_categories)) {
                                        echo '<div class="mb-3 pb-2 border-b border-slate-100 dark:border-slate-800">';
                                        echo '<p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wide mb-2">' . esc_html($l2_cat->name) . '</p>';

                                        foreach ($l3_categories as $l3_cat) {
                                            // Check if in URL params OR if it's the current category page (and no other filters active)
                                            $is_checked = in_array($l3_cat->slug, $current_cats) || ($current_category_id === $l3_cat->term_id && empty($current_cats));
                                            $term_url = get_term_link($l3_cat->term_id, 'product_cat');
                                            echo '<label class="flex items-center gap-3 py-1 cursor-pointer group">';
                                            echo '<input type="checkbox" name="f_cat[]" class="h-4 w-4 rounded border-[#cfdbe7] dark:border-slate-700 text-primary focus:ring-primary" value="' . esc_attr($l3_cat->slug) . '" data-taxonomy-url="' . esc_url($term_url) . '" ' . checked($is_checked, true, false) . ' />';
                                            echo '<span class="text-sm text-slate-600 dark:text-slate-300 group-hover:text-primary transition-colors ' . ($is_checked ? 'text-primary font-bold' : '') . '">' . esc_html($l3_cat->name) . '</span>';
                                            echo '</label>';
                                        }
                                        echo '</div>';
                                    }
                                }
                            }
                        } else {
                            // Non-taxonomy or fallback: Show root categories
                            $categories = get_terms(array(
                                'taxonomy' => 'product_cat',
                                'hide_empty' => true,
                                'parent' => 0,
                            ));
                            if (!is_wp_error($categories)) {
                                $categories = array_filter($categories, function ($cat) {
                                    return $cat->slug !== 'uncategorized';
                                });
                                foreach ($categories as $cat) { ?>
                                    <label class="flex items-center gap-3 py-1 cursor-pointer group">
                                        <input type="checkbox" name="f_cat[]"
                                            class="h-4 w-4 rounded border-[#cfdbe7] dark:border-slate-700 text-primary focus:ring-primary"
                                            value="<?php echo esc_attr($cat->slug); ?>" <?php checked(in_array($cat->slug, $current_cats)); ?> />
                                        <span
                                            class="text-sm text-slate-600 dark:text-slate-300 group-hover:text-primary transition-colors <?php echo in_array($cat->slug, $current_cats) ? 'text-primary font-bold' : ''; ?>">
                                            <?php echo esc_html($cat->name); ?>
                                        </span>
                                    </label>
                                <?php }
                            }
                        }
                        ?>
                    </div>
                </div>

                <!-- Brands -->
                <div class="filter-section">
                    <h3 class="text-[#0d141b] dark:text-white text-sm font-bold mb-3">
                        <?php esc_html_e('Brands', '_wt'); ?>
                    </h3>
                    <div class="space-y-1 max-h-48 overflow-y-auto no-scrollbar">
                        <?php
                        $brands = get_terms(array(
                            'taxonomy' => 'product_brand',
                            'hide_empty' => true,
                        ));
                        if (!is_wp_error($brands) && !empty($brands)):
                            foreach ($brands as $brand): ?>
                                <label class="flex items-center gap-3 py-1 cursor-pointer group">
                                    <input type="checkbox" name="f_brand[]"
                                        class="h-4 w-4 rounded border-[#cfdbe7] dark:border-slate-700 text-primary focus:ring-primary"
                                        value="<?php echo esc_attr($brand->slug); ?>" <?php checked(in_array($brand->slug, $current_brands)); ?> />
                                    <span
                                        class="text-sm text-slate-600 dark:text-slate-300 group-hover:text-primary transition-colors <?php echo in_array($brand->slug, $current_brands) ? 'text-primary font-bold' : ''; ?>">
                                        <?php echo esc_html($brand->name); ?>
                                    </span>
                                </label>
                            <?php endforeach;
                        else: ?>
                            <p class="text-xs text-slate-400 italic"><?php esc_html_e('No brands found', '_wt'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Price Range -->
                <div class="mb-8" id="price-slider-container" data-min-limit="<?php echo esc_attr($shop_min_price); ?>"
                    data-max-limit="<?php echo esc_attr($shop_max_price); ?>">
                    <h3 class="text-[#0d141b] dark:text-white text-sm font-bold mb-4">
                        <?php esc_html_e('Price Range', '_wt'); ?>
                    </h3>
                    <div class="price-range-wrapper">
                        <!-- Visual Tracker -->
                        <div class="relative h-1 w-full bg-slate-200 dark:bg-slate-700 rounded-full">
                            <div id="slider-progress" class="absolute h-full bg-primary rounded-full"
                                style="left: 0%; right: 0%;"></div>
                            <div id="min-thumb"
                                class="absolute -top-2 w-5 h-5 bg-white border-2 border-primary rounded-full shadow-sm cursor-pointer"
                                style="left: 0%;"></div>
                            <div id="max-thumb"
                                class="absolute -top-2 w-5 h-5 bg-white border-2 border-primary rounded-full shadow-sm cursor-pointer"
                                style="left: 100%; transform: translateX(-100%);"></div>
                        </div>
                        <!-- Functional Inputs -->
                        <div class="price-range-inputs">
                            <input type="range" id="min-slider" min="<?php echo esc_attr($shop_min_price); ?>"
                                max="<?php echo esc_attr($shop_max_price); ?>" step="1"
                                value="<?php echo esc_attr($current_min); ?>">
                            <input type="range" id="max-slider" min="<?php echo esc_attr($shop_min_price); ?>"
                                max="<?php echo esc_attr($shop_max_price); ?>" step="1"
                                value="<?php echo esc_attr($current_max); ?>">
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <input name="f_min_price" id="min-price-input"
                            class="w-1/2 h-9 text-xs rounded border-[#cfdbe7] dark:bg-slate-800 dark:border-slate-700 text-center focus:ring-primary focus:border-primary"
                            type="text" value="<?php echo '$' . $current_min; ?>" />
                        <span class="text-slate-400">-</span>
                        <input name="f_max_price" id="max-price-input"
                            class="w-1/2 h-9 text-xs rounded border-[#cfdbe7] dark:bg-slate-800 dark:border-slate-700 text-center focus:ring-primary focus:border-primary"
                            type="text" value="<?php echo '$' . $current_max; ?>" />
                    </div>
                </div>
            </div>

        </div>

        <!-- Preserve other query vars like orderby -->
        <input type="hidden" name="post_type" value="product">
        <?php if (isset($_GET['orderby'])): ?>
            <input type="hidden" name="orderby" value="<?php echo esc_attr($_GET['orderby']); ?>">
        <?php endif; ?>
    </form>
</aside>

<script>
    let filterForm, minSlider, maxSlider, minInput, maxInput, progress, minThumb, maxThumb, container, contentWrapper;

    function initSidebarEvents() {
        minSlider = document.getElementById('min-slider');
        maxSlider = document.getElementById('max-slider');
        minInput = document.getElementById('min-price-input');
        maxInput = document.getElementById('max-price-input');
        progress = document.getElementById('slider-progress');
        minThumb = document.getElementById('min-thumb');
        maxThumb = document.getElementById('max-thumb');
        container = document.getElementById('price-slider-container');
        contentWrapper = document.getElementById('shop-content-wrapper');

        if (!minSlider || !maxSlider) return;

        const minLimit = parseInt(container.dataset.minLimit);
        const maxLimit = parseInt(container.dataset.maxLimit);
        const gap = (maxLimit - minLimit) * 0.05;

        function updateSlider(e) {
            let minVal = parseInt(minSlider.value);
            let maxVal = parseInt(maxSlider.value);

            if (maxVal - minVal < gap) {
                if (e && e.target === minSlider) {
                    minSlider.value = maxVal - gap;
                    minVal = maxVal - gap;
                } else {
                    maxSlider.value = minVal + gap;
                    maxVal = minVal + gap;
                }
            }

            const leftPercent = ((minVal - minLimit) / (maxLimit - minLimit)) * 100;
            const rightPercent = ((maxVal - minLimit) / (maxLimit - minLimit)) * 100;

            progress.style.left = leftPercent + '%';
            progress.style.right = (100 - rightPercent) + '%';
            minThumb.style.left = leftPercent + '%';
            maxThumb.style.left = rightPercent + '%';
            maxThumb.style.transform = `translateX(-${rightPercent}%)`;
            minThumb.style.transform = `translateX(-${leftPercent}%)`;

            minInput.value = '$' + minVal;
            maxInput.value = '$' + maxVal;
        }

        minSlider.addEventListener('input', updateSlider);
        maxSlider.addEventListener('input', updateSlider);
        updateSlider();

        minInput.onchange = function () {
            let val = parseInt(this.value.replace(/[^0-9]/g, ''));
            if (isNaN(val) || val < minLimit) val = minLimit;
            if (val > parseInt(maxSlider.value) - gap) val = parseInt(maxSlider.value) - gap;
            minSlider.value = val;
            updateSlider();
            triggerAjax();
        };

        maxInput.onchange = function () {
            let val = parseInt(this.value.replace(/[^0-9]/g, ''));
            if (isNaN(val) || val > maxLimit) val = maxLimit;
            if (val < parseInt(minSlider.value) + gap) val = parseInt(minSlider.value) + gap;
            maxSlider.value = val;
            updateSlider();
            triggerAjax();
        };

        // Slider change events
        minSlider.addEventListener('change', () => triggerAjax());
        maxSlider.addEventListener('change', () => triggerAjax());
    }

    document.addEventListener('DOMContentLoaded', function () {
        filterForm = document.getElementById('shop-filter-form');
        initSidebarEvents();

        if (filterForm) {
            // Form submit - only attach once
            filterForm.onsubmit = function (e) {
                e.preventDefault();
                triggerAjax();
            };

            // Delegated change listener - only attach once
            filterForm.onchange = function (e) {
                // Don't trigger if it was a manual input change already handled
                if (e.target.id !== 'min-price-input' && e.target.id !== 'max-price-input') {
                    triggerAjax();
                }
            };
        }

        // Reset button
        document.body.addEventListener('click', function (e) {
            const resetBtn = e.target.closest('#reset-all-filters');
            if (resetBtn) {
                e.preventDefault();
                filterForm.reset();
                const container = document.getElementById('price-slider-container');
                if (container) {
                    const minSlider = document.getElementById('min-slider');
                    const maxSlider = document.getElementById('max-slider');
                    minSlider.value = container.dataset.minLimit;
                    maxSlider.value = container.dataset.maxLimit;
                    // Note: updateSlider is called inside initSidebarEvents which is called by triggerAjax
                }
                triggerAjax(resetBtn.getAttribute('href'));
            }
        });

        // Sorting change
        document.addEventListener('change', function (e) {
            if (e.target.name === 'orderby' && e.target.closest('.woocommerce-ordering')) {
                triggerAjax();
            }
        });
    });

    function bindPagination() {
        const paginationLinks = contentWrapper.querySelectorAll('.custom-pagination a');
        paginationLinks.forEach(link => {
            link.onclick = function (e) {
                e.preventDefault();
                triggerAjax(this.getAttribute('href'));
            };
        });
    }

    // --- AJAX Logic ---
    function triggerAjax(url = null) {
        if (!contentWrapper) return;

        // Prevent multiple simultaneous requests
        if (contentWrapper.classList.contains('is-loading')) return;

        contentWrapper.classList.add('is-loading');

        if (!url) {
            const formData = new FormData(filterForm);
            const params = new URLSearchParams(formData);

            const orderby = document.querySelector('.woocommerce-ordering select[name="orderby"]');
            if (orderby) {
                params.set('orderby', orderby.value);
            }

            const action = filterForm.getAttribute('action');
            url = action + (action.includes('?') ? '&' : '?') + params.toString();
            console.log('Filter URL:', url);
        }

        fetch(url)
            .then(response => response.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContent = doc.getElementById('shop-content-wrapper');
                const newSidebarContent = doc.getElementById('shop-sidebar-content');
                const newBreadcrumbs = doc.getElementById('shop-breadcrumbs');

                if (newContent) {
                    contentWrapper.innerHTML = newContent.innerHTML;

                    if (newBreadcrumbs) {
                        const breadcrumbs = document.getElementById('shop-breadcrumbs');
                        if (breadcrumbs) {
                            breadcrumbs.innerHTML = newBreadcrumbs.innerHTML;
                        }
                    }

                    if (newSidebarContent) {
                        const sidebarContent = document.getElementById('shop-sidebar-content');
                        if (sidebarContent) {
                            sidebarContent.innerHTML = newSidebarContent.innerHTML;
                            initSidebarEvents();
                        }
                    }

                    window.history.pushState({ path: url }, '', url);
                    bindPagination();

                    // Trigger WooCommerce and theme events for re-initialization
                    if (window.jQuery) {
                        jQuery(document.body).trigger('updated_wc_div');
                        jQuery(document.body).trigger('post-load');
                    }

                    if (window.scrollY > contentWrapper.offsetTop - 80) {
                        contentWrapper.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
                contentWrapper.classList.remove('is-loading');
            })
            .catch(error => {
                console.error('Error fetching filtered products:', error);
                if (typeof toastr !== 'undefined') {
                    toastr.error('<?php echo esc_js(__('Error al cargar los productos', '_wt')); ?>');
                }
                contentWrapper.classList.remove('is-loading');
            });
    }
</script>