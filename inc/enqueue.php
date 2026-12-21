<?php
/**
 * Heartmade - Asset Enqueues (Styles & Scripts)
 * Centralizes theme stylesheets, scripts, localized data, and dequeue rules.
 *
 * @package _wt
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Return filemtime-based version for local theme assets, falling back to _WT_VERSION.
 *
 * @param string $relative_path Path relative to theme root, starting with '/'.
 * @return int|string
 */
function wt_asset_version($relative_path)
{
    $full_path = get_template_directory() . $relative_path;
    if (file_exists($full_path)) {
        return filemtime($full_path);
    }
    return defined('_WT_VERSION') ? _WT_VERSION : '1.0.0';
}

/**
 * Remove WooCommerce default styles.
 * This prevents WooCommerce from loading its own CSS files,
 * giving full control to our Tailwind-based design.
 */
add_filter('woocommerce_enqueue_styles', '__return_empty_array');

/**
 * Enqueue scripts and styles.
 */
function _wt_scripts()
{
    $css_version = wt_asset_version('/assets/css/styles.css');
    wp_enqueue_style('_wt-style', get_stylesheet_uri(), array(), _WT_VERSION);
    wp_enqueue_style('_wt-custom-styles', get_template_directory_uri() . '/assets/css/styles.css', array('_wt-style'), $css_version);
    $toast_js_ver = wt_asset_version('/assets/js/toast.js');
    wp_enqueue_script('wt-toast', get_template_directory_uri() . '/assets/js/toast.js', array(), $toast_js_ver, true);
    wp_enqueue_script('_wt-script', get_template_directory_uri() . '/assets/js/script.min.js', array(), _WT_VERSION, true);
    $wishlist_js_ver = wt_asset_version('/assets/js/wishlist.js');
    wp_enqueue_script('wishlist', get_template_directory_uri() . '/assets/js/wishlist.js', array('wt-toast'), $wishlist_js_ver, true);
    wp_localize_script('wishlist', 'wt_wishlist_params', array(
        'i18n_added'   => esc_html__('Se agregó a favoritos', '_wt'),
        'i18n_removed' => esc_html__('Se eliminó de favoritos', '_wt'),
    ));

    // Blog scripts
    if (is_page('blog') || is_post_type_archive('blog')) {
        wp_enqueue_script('wt-blog', get_template_directory_uri() . '/assets/js/blog.js', array('jquery'), _WT_VERSION, true);
        wp_localize_script('wt-blog', 'wtBlogData', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('wt_blog_nonce'),
        ));
    }
    if (is_singular('blog')) {
        wp_enqueue_script('wt-single-blog', get_template_directory_uri() . '/assets/js/single-blog.js', array(), _WT_VERSION, true);
    }

    if (is_singular() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }

    if (is_shop() || is_product_category() || is_product_tag() || is_product() || is_cart() || is_account_page()) {
        $cart_ajax_ver = wt_asset_version('/assets/js/cart-ajax.js');
        wp_enqueue_script('wt-cart-ajax', get_template_directory_uri() . '/assets/js/cart-ajax.js', array('jquery', 'wt-toast'), $cart_ajax_ver, true);
        wp_localize_script('wt-cart-ajax', 'wt_cart_params', array(
            'ajax_url'           => admin_url('admin-ajax.php'),
            'nonce'              => wp_create_nonce('wt-cart-nonce'),
            'i18n_added_to_cart' => esc_html__('Se agregó el producto al carrito', '_wt'),
            'i18n_added_reserva' => esc_html__('Se agregó el producto a tus reservas en el carrito', '_wt'),
            'i18n_qty_updated'   => esc_html__('Cantidad actualizada', '_wt'),
        ));
    }

    // Centralized scripts
    $nav_js_ver = wt_asset_version('/assets/js/navigation.js');
    wp_enqueue_script('wt-navigation', get_template_directory_uri() . '/assets/js/navigation.js', array(), $nav_js_ver, true);
    wp_enqueue_script('wt-quantity', get_template_directory_uri() . '/assets/js/quantity.js', array('jquery'), _WT_VERSION, true);

    if (is_front_page()) {
        $front_js_ver = wt_asset_version('/assets/js/front-page.js');
        wp_enqueue_script('wt-home', get_template_directory_uri() . '/assets/js/front-page.js', array(), $front_js_ver, true);
        wp_localize_script('wt-home', 'wt_front_params', array(
            'prev_slide' => esc_html__('Previous slide', '_wt'),
            'next_slide' => esc_html__('Next slide', '_wt'),
        ));
    }

    if (is_product()) {
        $product = wc_get_product(get_the_ID());
        $product_js_ver = wt_asset_version('/assets/js/product.js');
        wp_enqueue_script('wt-product', get_template_directory_uri() . '/assets/js/product.js', array('jquery'), $product_js_ver, true);
        wp_localize_script('wt-product', 'wt_product_params', array(
            'default_price' => is_a($product, 'WC_Product') ? $product->get_price_html() : '',
        ));
    }

    // Add custom checkout spinner style
    if (function_exists('is_checkout') && is_checkout()) {
        $custom_css = '
            form.checkout.processing {
                position: relative;
            }
            form.checkout.processing::after {
                content: "";
                position: fixed;
                top: 50%;
                left: 50%;
                width: 60px;
                height: 60px;
                margin-top: -30px;
                margin-left: -30px;
                border: 6px solid rgba(220, 38, 38, 0.2);
                border-left-color: #dc2626;
                border-radius: 50%;
                animation: wt-spin 1s linear infinite;
                z-index: 100000;
            }
            @keyframes wt-spin {
                to { transform: rotate(360deg); }
            }
        ';
        wp_add_inline_style('_wt-custom-styles', $custom_css);
    }
}
add_action('wp_enqueue_scripts', '_wt_scripts');

/**
 * Enqueue the block editor script.
 */
function _wt_enqueue_block_editor_script()
{
    $current_screen = function_exists('get_current_screen') ? get_current_screen() : null;

    if (
        $current_screen &&
        $current_screen->is_block_editor() &&
        'widgets' !== $current_screen->id
    ) {
        wp_enqueue_script(
            '_wt-editor',
            get_template_directory_uri() . '/assets/js/block-editor.min.js',
            array(
                'wp-blocks',
                'wp-edit-post',
            ),
            _WT_VERSION,
            true
        );
        wp_add_inline_script('_wt-editor', "tailwindTypographyClasses = '" . esc_attr(_WT_TYPOGRAPHY_CLASSES) . "'.split(' ');", 'before');
    }
}
add_action('enqueue_block_assets', '_wt_enqueue_block_editor_script');

/**
 * Enqueue Inter font only for FAQ archive
 */
function enqueue_faq_assets()
{
    if (is_post_type_archive('faq')) {
        wp_enqueue_style('inter-font', 'https://fonts.googleapis.com/css2?family=Inter:wght@100;300;400;500;600;700;800;900&display=swap', array(), null);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_faq_assets');

/**
 * Enqueue scripts only for Sobre Nosotros template
 */
function enqueue_sobre_nosotros_assets()
{
    if (is_page_template('page-sobre-nosotros.php')) {
        $sobre_js_ver = wt_asset_version('/assets/js/sobre_nosotros.js');
        wp_enqueue_script('sobre-nosotros-js', get_template_directory_uri() . '/assets/js/sobre_nosotros.js', array(), $sobre_js_ver, true);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_sobre_nosotros_assets');

/**
 * Desactivar SelectWoo (Select2) en WooCommerce para que los selectores (País, Estado, etc.)
 * usen los estilos nativos uniformes del tema (Tailwind).
 */
function wt_disable_selectwoo()
{
    if (class_exists('woocommerce')) {
        wp_dequeue_style('select2');
        wp_deregister_style('select2');
        wp_dequeue_script('selectWoo');
        wp_deregister_script('selectWoo');
    }
}
add_action('wp_enqueue_scripts', 'wt_disable_selectwoo', 100);
