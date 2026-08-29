<?php
/**
 * Template part for displaying the shop sidebar filters
 *
 * @package _wt
 */

$show_taxonomy_filters = get_query_var('show_taxonomy_filters', false);
$filter_parent_id = get_query_var('filter_parent_id', 0);
$current_category_id = get_query_var('current_category_id', 0);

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

// Get current filter values from URL
$current_cats = isset($_GET['f_cat']) ? (array) $_GET['f_cat'] : array();
$current_brands = isset($_GET['f_brand']) ? (array) $_GET['f_brand'] : array();

// Sanitize and set current min/max for the inputs
$current_min = isset($_GET['f_min_price']) ? floatval(preg_replace('/[^0-9.]/', '', $_GET['f_min_price'])) : $shop_min_price;
$current_max = isset($_GET['f_max_price']) ? floatval(preg_replace('/[^0-9.]/', '', $_GET['f_max_price'])) : $shop_max_price;

$shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');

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
    <form action="<?php echo esc_url($shop_url); ?>" method="get" id="shop-filter-form">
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
                    <a href="<?php echo esc_url($shop_url); ?>" id="reset-all-filters"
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
                            $filter_parent = get_term_by('term_id', $filter_parent_id, 'product_cat');
                            
                            if ($filter_parent && $filter_parent->parent > 0) {
                                $grandparent_id = $filter_parent->parent;
                                $parent_categories = get_terms(array(
                                    'taxonomy' => 'product_cat',
                                    'hide_empty' => true,
                                    'parent' => $grandparent_id,
                                ));
                                
                                if (!empty($parent_categories)) {
                                    foreach ($parent_categories as $parent_cat) {
                                        $subcategories = get_terms(array(
                                            'taxonomy' => 'product_cat',
                                            'hide_empty' => true,
                                            'parent' => $parent_cat->term_id,
                                        ));
                                        
                                        if (!is_wp_error($subcategories) && !empty($subcategories)) {
                                            echo '<div class="mb-3 pb-2 border-b border-slate-100 dark:border-slate-800">';
                                            echo '<p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wide mb-2">' . esc_html($parent_cat->name) . '</p>';
                                            
                                            foreach ($subcategories as $subcat) {
                                                $is_checked = ($current_category_id === $subcat->term_id);
                                                echo '<label class="flex items-center gap-3 py-1 cursor-pointer group">';
                                                echo '<input type="checkbox" name="f_cat[]" class="h-4 w-4 rounded border-[#cfdbe7] dark:border-slate-700 text-primary focus:ring-primary" value="' . esc_attr($subcat->slug) . '" ' . checked($is_checked, true, false) . ' />';
                                                echo '<span class="text-sm text-slate-600 dark:text-slate-300 group-hover:text-primary transition-colors ' . ($is_checked ? 'text-primary font-bold' : '') . '">' . esc_html($subcat->name) . '</span>';
                                                echo '</label>';
                                            }
                                            echo '</div>';
                                        }
                                    }
                                }
                            } elseif ($filter_parent && $filter_parent->parent == 0) {
                                echo '<div class="mb-3 pb-2 border-b border-slate-100 dark:border-slate-800">';
                                $parent_is_checked = ($current_category_id === $filter_parent->term_id);
                                echo '<label class="flex items-center gap-3 py-1 cursor-pointer group mb-2">';
                                echo '<input type="checkbox" name="f_cat[]" class="h-4 w-4 rounded border-[#cfdbe7] dark:border-slate-700 text-primary focus:ring-primary" value="' . esc_attr($filter_parent->slug) . '" ' . checked($parent_is_checked, true, false) . ' />';
                                echo '<span class="text-sm text-slate-600 dark:text-slate-300 group-hover:text-primary transition-colors ' . ($parent_is_checked ? 'text-primary font-bold' : '') . '">' . esc_html($filter_parent->name) . '</span>';
                                echo '</label>';
                                
                                $subcategories = get_terms(array(
                                    'taxonomy' => 'product_cat',
                                    'hide_empty' => true,
                                    'parent' => $filter_parent->term_id,
                                ));
                                
                                if (!is_wp_error($subcategories) && !empty($subcategories)) {
                                    foreach ($subcategories as $subcat) {
                                        $is_checked = ($current_category_id === $subcat->term_id);
                                        echo '<label class="flex items-center gap-3 py-1 cursor-pointer group">';
                                        echo '<input type="checkbox" name="f_cat[]" class="h-4 w-4 rounded border-[#cfdbe7] dark:border-slate-700 text-primary focus:ring-primary" value="' . esc_attr($subcat->slug) . '" ' . checked($is_checked, true, false) . ' />';
                                        echo '<span class="text-sm text-slate-600 dark:text-slate-300 group-hover:text-primary transition-colors ' . ($is_checked ? 'text-primary font-bold' : '') . '">' . esc_html($subcat->name) . '</span>';
                                        echo '</label>';
                                    }
                                }
                                echo '</div>';
                            }
                        } else {
                            $categories = get_terms(array(
                                'taxonomy' => 'product_cat',
                                'hide_empty' => true,
                                'parent' => 0,
                            ));
                            if (!is_wp_error($categories)) {
                                $categories = array_filter($categories, function($cat) {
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
        filterForm = document.getElementById('shop-filter-form');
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

        // Form submit
        if (filterForm) {
            filterForm.onsubmit = function (e) {
                e.preventDefault();
                triggerAjax();
            };

            filterForm.addEventListener('change', function (e) {
                if (e.target.type === 'checkbox') {
                    triggerAjax();
                }
            });
        }

        // Reset button
        const resetBtn = document.getElementById('reset-all-filters');
        if (resetBtn) {
            resetBtn.addEventListener('click', function (e) {
                e.preventDefault();
                filterForm.reset();
                minSlider.value = minLimit;
                maxSlider.value = maxLimit;
                updateSlider();
                triggerAjax(this.getAttribute('href'));
            });
        }

        // Slider change events
        minSlider.addEventListener('change', () => triggerAjax());
        maxSlider.addEventListener('change', () => triggerAjax());

        // Sorting change
        document.addEventListener('change', function (e) {
            if (e.target.name === 'orderby' && e.target.closest('.woocommerce-ordering')) {
                triggerAjax();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initSidebarEvents();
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

        contentWrapper.classList.add('is-loading');

        if (!url) {
            const formData = new FormData(filterForm);
            const params = new URLSearchParams(formData);

            const orderby = document.querySelector('.woocommerce-ordering select[name="orderby"]');
            if (orderby) {
                params.set('orderby', orderby.value);
            }

            url = filterForm.getAttribute('action') + '?' + params.toString();
        }

        fetch(url)
            .then(response => response.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContent = doc.getElementById('shop-content-wrapper');
                const newSidebarContent = doc.getElementById('shop-sidebar-content');

                if (newContent) {
                    contentWrapper.innerHTML = newContent.innerHTML;

                    if (newSidebarContent) {
                        const sidebarContent = document.getElementById('shop-sidebar-content');
                        if (sidebarContent) {
                            sidebarContent.innerHTML = newSidebarContent.innerHTML;
                            initSidebarEvents();
                        }
                    }

                    window.history.pushState({ path: url }, '', url);
                    bindPagination();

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
