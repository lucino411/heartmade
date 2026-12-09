<?php

// Fix: Asegurar que la zona horaria sea Colombia
if ( get_option( 'timezone_string' ) !== 'America/Bogota' ) {
    update_option( 'timezone_string', 'America/Bogota' );
    update_option( 'gmt_offset', -5 );
}
/**
 * Remove downloads endpoint from My Account menu
 */
add_filter('woocommerce_account_menu_items', function ($items) {
    unset($items['downloads']);
    return $items;
});

/**
 * Quitar la opción "Regenerar los permisos de descarga" y agregar opciones personalizadas
 */
add_filter( 'woocommerce_order_actions', function( $actions ) {
    // Quitar opción que no usamos
    unset( $actions['regenerate_download_permissions'] );
    
    // Agregar nuevas opciones
    $actions['resend_processing_email'] = 'Reenviar correo de Pago Recibido';
    $actions['resend_en_camino_email']  = 'Reenviar correo de Pedido en Camino';
    
    return $actions;
});

/**
 * Lógica para ejecutar la acción y enviar el correo de Pago Recibido
 */
add_action( 'woocommerce_order_action_resend_processing_email', function( $order ) {
    $mailer = WC()->mailer();
    $emails = $mailer->get_emails();
    
    if ( isset( $emails['WC_Email_Customer_Processing_Order'] ) ) {
        $emails['WC_Email_Customer_Processing_Order']->trigger( $order->get_id(), $order );
        $order->add_order_note( 'Se ha reenviado manualmente el correo de Pago Recibido al cliente.', false, true );
    }
});

/**
 * Lógica para ejecutar la acción y enviar el correo de En Camino
 */
add_action( 'woocommerce_order_action_resend_en_camino_email', function( $order ) {
    $mailer = WC()->mailer();
    $emails = $mailer->get_emails();
    
    if ( isset( $emails['WC_Email_En_Camino'] ) ) {
        $emails['WC_Email_En_Camino']->trigger( $order->get_id(), $order );
        $order->add_order_note( 'Se ha reenviado manualmente el correo de Pedido en Camino al cliente.', false, true );
    }
});

// Configure Contact Form 7 reCAPTCHA v3 keys programmatically
add_filter('option_wpcf7_recaptcha', function($value) {
    return array(
        'sitekey' => '6LdyB6ItAAAAAPB6PIqJ0zMh5AYu8xZ0xgFdfDJ5',
        'secret' => '6LdyB6ItAAAAANO0N3mCfY_50y6g57sqjNHSbNHH',
    );
});

/**
 * Require login for purchasing and viewing cart
 */
// 1. Redirect guests from Cart and Checkout pages to My Account (Login)
add_action( 'template_redirect', 'heartmade_redirect_guest_pages' );
function heartmade_redirect_guest_pages() {
    if ( ! is_user_logged_in() && ( is_cart() || is_checkout() ) ) {
        $target_url = is_checkout() ? wc_get_checkout_url() : wc_get_cart_url();
        $login_url = add_query_arg( 'redirect_to', urlencode( $target_url ), home_url('/login/') );
        wp_safe_redirect( $login_url );
        exit;
    }
}

// 2. Intercept "Add to Cart" requests for guests and redirect to Login
add_action( 'wp_loaded', 'heartmade_intercept_guest_add_to_cart', 10 );
function heartmade_intercept_guest_add_to_cart() {
    if ( ! is_user_logged_in() && isset( $_REQUEST['add-to-cart'] ) ) {
        $product_id = absint( $_REQUEST['add-to-cart'] );
        $product_url = $product_id ? get_permalink( $product_id ) : wp_get_referer();
        if ( ! $product_url ) {
            $product_url = home_url('/');
        }
        wc_add_notice( __( 'Debes iniciar sesión para añadir productos al carrito.', '_wt' ), 'notice' );
        $login_url = add_query_arg( 'redirect_to', urlencode( $product_url ), home_url('/login/') );
        wp_safe_redirect( $login_url );
        exit;
    }
}

// 3. Remove AJAX add to cart for guests on product archives so the interceptor works
add_filter( 'woocommerce_loop_add_to_cart_args', 'heartmade_remove_ajax_add_to_cart_for_guests', 10, 2 );
function heartmade_remove_ajax_add_to_cart_for_guests( $args, $product ) {
    if ( ! is_user_logged_in() && isset( $args['class'] ) ) {
        $args['class'] = str_replace( 'ajax_add_to_cart', '', $args['class'] );
    }
    return $args;
}

/**
 * _wt functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package _wt
 */

if (!defined('_WT_VERSION')) {
    // Usar filemtime para romper caché automáticamente cuando cambie styles.css
    $version = file_exists(get_template_directory() . '/assets/css/styles.css') 
        ? filemtime(get_template_directory() . '/assets/css/styles.css') 
        : '0.0.1';
    define('_WT_VERSION', $version);
}

if (!defined('_WT_TYPOGRAPHY_CLASSES')) {
    /*
     * Set Tailwind Typography classes for the front end, block editor and
     * classic editor using the constant below.
     *
     * For the front end, these classes are added by the `_wt_content_class`
     * function. You will see that function used everywhere an `entry-content`
     * or `page-content` class has been added to a wrapper element.
     *
     * For the block editor, these classes are converted to a JavaScript array
     * and then used by the `./javascript/block-editor.js` file, which adds
     * them to the appropriate elements in the block editor (and adds them
     * again when they're removed.)
     *
     * For the classic editor (and anything using TinyMCE, like Advanced Custom
     * Fields), these classes are added to TinyMCE's body class when it
     * initializes.
     */
    define(
        '_WT_TYPOGRAPHY_CLASSES',
        'prose prose-neutral max-w-none prose-a:text-primary'
    );
}

if (!function_exists('_wt_setup')):
    /**
     * Sets up theme defaults and registers support for various WordPress features.
     *
     * Note that this function is hooked into the after_setup_theme hook, which
     * runs before the init hook. The init hook is too late for some features, such
     * as indicating support for post thumbnails.
     */
    function _wt_setup()
    {
        /*
         * Make theme available for translation.
         * Translations can be filed in the /languages/ directory.
         * If you're building a theme based on _wt, use a find and replace
         * to change '_wt' to the name of your theme in all the template files.
         */
        load_theme_textdomain('_wt', get_template_directory() . '/languages');

        // Force Spanish on front-end so theme and WooCommerce (cart, checkout, my account) use Spanish.
        add_filter('locale', '_wt_front_end_locale_es');
        add_filter('nav_menu_item_title', '_wt_translate_menu_item_title_es', 10, 4);

        // Add default posts and comments RSS feed links to head.
        add_theme_support('automatic-feed-links');

        /*
         * Let WordPress manage the document title.
         * By adding theme support, we declare that this theme does not use a
         * hard-coded <title> tag in the document head, and expect WordPress to
         * provide it for us.
         */
        add_theme_support('title-tag');

        /*
         * Enable support for Post Thumbnails on posts and pages.
         *
         * @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
         */
        add_theme_support('post-thumbnails');

        // This theme uses wp_nav_menu() in two locations.
        register_nav_menus(
            array(
                'menu-1' => __('Primary', '_wt'),
                'menu-2' => __('Empresa', '_wt'),
                'menu-3' => __('Soporte', '_wt'),
                'menu-4' => __('Legal', '_wt'),
            )
        );

        /*
         * Switch default core markup for search form, comment form, and comments
         * to output valid HTML5.
         */
        add_theme_support(
            'html5',
            array(
                'search-form',
                'comment-form',
                'comment-list',
                'gallery',
                'caption',
                'style',
                'script',
            )
        );

        // Add theme support for selective refresh for widgets.
        add_theme_support('customize-selective-refresh-widgets');

        // Add support for editor styles.
        add_theme_support('editor-styles');

        // Enqueue editor styles.
        // add_editor_style( 'style-editor.css' );
        // add_editor_style( 'style-editor-extra.css' );

        // Add support for responsive embedded content.
        add_theme_support('responsive-embeds');

        // Remove support for block templates.
        remove_theme_support('block-templates');

        // Add support for custom logo.
        add_theme_support('custom-logo', array(
            'height' => 250,
            'width' => 250,
            'flex-width' => true,
            'flex-height' => true,
        ));

        // Add WooCommerce support.
        add_theme_support('woocommerce');
        add_theme_support('woocommerce-block-theme-has-button-styles');
        add_theme_support('wc-product-gallery-zoom');
        add_theme_support('wc-product-gallery-lightbox');
        add_theme_support('wc-product-gallery-slider');
    }
endif;
add_action('after_setup_theme', '_wt_setup');

/**
 * Remove WooCommerce default styles. 
 * This prevents WooCommerce from loading its own CSS files, 
 * giving full control to our Tailwind-based design.
 */
add_filter('woocommerce_enqueue_styles', '__return_empty_array');

/**
 * Remove the auto-generated headings inside WooCommerce product tab panels
 * so they don't duplicate the tab button labels.
 */
add_filter('woocommerce_product_description_heading', '__return_false');
add_filter('woocommerce_reviews_title', '__return_false');

/**
 * Format product dimensions with descriptive labels (Largo, Ancho, Alto)
 * Data in bold, 'x' separator without bold.
 */
add_filter('woocommerce_format_dimensions', '_wt_format_dimensions_with_labels', 10, 2);
function _wt_format_dimensions_with_labels($dimension_string, $dimensions)
{
    if (empty($dimensions) || !is_array($dimensions)) {
        return $dimension_string;
    }

    $unit = get_option('woocommerce_dimension_unit', 'cm');
    $parts = array();

    if (!empty($dimensions['length'])) {
        $parts[] = '<strong>' . esc_html__('Largo', '_wt') . ': ' . wc_format_localized_decimal($dimensions['length']) . ' ' . $unit . '</strong>';
    }
    if (!empty($dimensions['width'])) {
        $parts[] = '<strong>' . esc_html__('Ancho', '_wt') . ': ' . wc_format_localized_decimal($dimensions['width']) . ' ' . $unit . '</strong>';
    }
    if (!empty($dimensions['height'])) {
        $parts[] = '<strong>' . esc_html__('Alto', '_wt') . ': ' . wc_format_localized_decimal($dimensions['height']) . ' ' . $unit . '</strong>';
    }

    return !empty($parts) ? implode(' <span class="font-normal text-slate-400 dark:text-slate-500">&times;</span> ', $parts) : $dimension_string;
}

/**
 * Custom reviews template for single product page
 * Replaces WooCommerce default reviews with custom styled template
 */
add_filter('woocommerce_product_tabs', '_wt_custom_reviews_tab', 20);
function _wt_custom_reviews_tab($tabs)
{
    if (isset($tabs['reviews'])) {
        $tabs['reviews']['callback'] = '_wt_custom_reviews_tab_content';
    }
    return $tabs;
}

function _wt_custom_reviews_tab_content($slug, $tab)
{
    wc_get_template('single-product-reviews.php');
}

/**
 * Force Spanish locale on front-end so theme and WooCommerce (cart, checkout, my account) use Spanish.
 * Requires Spanish language pack: Settings > General > Site Language = Español.
 */
function _wt_front_end_locale_es($locale)
{
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || (defined('DOING_CRON') && DOING_CRON)) {
        return $locale;
    }
    return 'es_ES';
}

/**
 * Translate common menu item titles to Spanish when locale is es_ES.
 */
function _wt_translate_menu_item_title_es($title, $item, $args, $depth)
{
    if (get_locale() !== 'es_ES') {
        return $title;
    }
    $map = array(
        'Home' => 'Inicio',
        'Shop' => 'Productos',
        'Tienda' => 'Productos',
        'Cart' => 'Carrito',
        'My Account' => 'Mi cuenta',
        'Checkout' => 'Finalizar compra',
        'Proceed to Checkout' => 'Ir a pagar',
        "Pay" => "Pagar",
        'Product' => 'Producto',
        'About Us' => 'Sobre nosotros',
        'About' => 'Sobre nosotros',
        'Contact' => 'Contacto',
        'Journal' => 'Blog',
        'Blog' => 'Blog',
        'Sustainability' => 'Sostenibilidad',
        'Newsletter' => 'Newsletter',
        'Privacy Policy' => 'Política de privacidad',
        'Terms of Service' => 'Términos de servicio',
        'Orders' => 'Pedidos',
        'Logout' => 'Cerrar sesión',
    );
    $trimmed = trim($title);
    return isset($map[$trimmed]) ? $map[$trimmed] : $title;
}

/**
 * Register widget area.
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 */
function _wt_widgets_init()
{
    register_sidebar(
        array(
            'name' => __('Footer', '_wt'),
            'id' => 'sidebar-1',
            'description' => __('Add widgets here to appear in your footer.', '_wt'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h2 class="widget-title">',
            'after_title' => '</h2>',
        )
    );

    register_sidebar(
        array(
            'name' => __('Shop Sidebar', '_wt'),
            'id' => 'sidebar-shop',
            'description' => __('Add filters and widgets here for the shop page.', '_wt'),
            'before_widget' => '<div id="%1$s" class="mb-8 widget %2$s">',
            'after_widget' => '</div>',
            'before_title' => '<h3 class="text-[#0d141b] dark:text-white text-sm font-bold mb-3 widget-title">',
            'after_title' => '</h3>',
        )
    );
}
add_action('widgets_init', '_wt_widgets_init');

/**
 * Enqueue scripts and styles.
 */
function _wt_scripts()
{
    $css_version = file_exists(get_template_directory() . '/assets/css/styles.css') ? filemtime(get_template_directory() . '/assets/css/styles.css') : _WT_VERSION;
    wp_enqueue_style('_wt-style', get_stylesheet_uri(), array(), _WT_VERSION);
    wp_enqueue_style('_wt-custom-styles', get_template_directory_uri() . '/assets/css/styles.css', array('_wt-style'), $css_version);
    wp_enqueue_style('toastr', 'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css', array(), '2.1.4');
    wp_enqueue_script('toastr', 'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js', array('jquery'), '2.1.4', true);
    wp_enqueue_script('_wt-script', get_template_directory_uri() . '/assets/js/script.min.js', array(), _WT_VERSION, true);
    wp_enqueue_script('wishlist', get_template_directory_uri() . '/assets/js/wishlist.js', array('toastr'), _WT_VERSION, true);
    wp_localize_script('wishlist', 'wt_wishlist_params', array(
        'i18n_added' => esc_html__('Se agregó a favoritos', '_wt'),
        'i18n_removed' => esc_html__('Se eliminó de favoritos', '_wt')
    ));

    // Blog scripts
    if (is_page('blog') || is_post_type_archive('blog')) {
        wp_enqueue_script('wt-blog', get_template_directory_uri() . '/assets/js/blog.js', array('jquery'), _WT_VERSION, true);
        wp_localize_script('wt-blog', 'wtBlogData', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wt_blog_nonce'),
        ));
    }
    if (is_singular('blog')) {
        wp_enqueue_script('wt-single-blog', get_template_directory_uri() . '/assets/js/single-blog.js', array(), _WT_VERSION, true);
    }

    if (is_singular() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }

    if (is_shop() || is_product_category() || is_product_tag() || is_product() || is_cart() || is_account_page()) {
        wp_enqueue_script('wt-cart-ajax', get_template_directory_uri() . '/assets/js/cart-ajax.js', array('jquery', 'toastr'), time(), true);
        wp_localize_script('wt-cart-ajax', 'wt_cart_params', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wt-cart-nonce'),
            'i18n_added_to_cart' => esc_html__('Se agregó el producto al carrito', '_wt'),
            'i18n_added_reserva' => esc_html__('Se agregó el producto a tus reservas en el carrito', '_wt'),
            'i18n_qty_updated' => esc_html__('Cantidad actualizada', '_wt')
        ));
    }

    // Centralized scripts
    $nav_js_ver = file_exists(get_template_directory() . '/assets/js/navigation.js') ? filemtime(get_template_directory() . '/assets/js/navigation.js') : _WT_VERSION;
    wp_enqueue_script('wt-navigation', get_template_directory_uri() . '/assets/js/navigation.js', array(), $nav_js_ver, true);
    wp_enqueue_script('wt-quantity', get_template_directory_uri() . '/assets/js/quantity.js', array('jquery'), _WT_VERSION, true);

    if (is_front_page()) {
        $front_js_ver = file_exists(get_template_directory() . '/assets/js/front-page.js') ? filemtime(get_template_directory() . '/assets/js/front-page.js') : _WT_VERSION;
        wp_enqueue_script('wt-home', get_template_directory_uri() . '/assets/js/front-page.js', array(), $front_js_ver, true);
        wp_localize_script('wt-home', 'wt_front_params', array(
            'prev_slide' => esc_html__('Previous slide', '_wt'),
            'next_slide' => esc_html__('Next slide', '_wt'),
        ));
    }

    if (is_product()) {
        $product = wc_get_product( get_the_ID() );
        $product_js_ver = file_exists(get_template_directory() . '/assets/js/product.js') ? filemtime(get_template_directory() . '/assets/js/product.js') : _WT_VERSION;
        wp_enqueue_script('wt-product', get_template_directory_uri() . '/assets/js/product.js', array('jquery'), $product_js_ver, true);
        wp_localize_script('wt-product', 'wt_product_params', array(
            'default_price' => is_a( $product, 'WC_Product' ) ? $product->get_price_html() : '',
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
 * Render the side cart inner content
 */
function wt_render_side_cart()
{
    ob_start();
    $cart_contents = (function_exists('WC') && WC()->cart) ? WC()->cart->get_cart() : array();
    $cart_items = array_filter($cart_contents, function($item) {
        return empty($item['is_direct_checkout']) && empty($item['is_buy_now']);
    });

    if (empty($cart_items)): ?>
        <div class="flex flex-col items-center justify-center py-12 px-5 text-center">
            <?php echo wt_get_icon('shopping_cart', 'text-4xl text-slate-200 mb-4'); ?>
            <p class="text-xs font-bold text-slate-400 uppercase tracking-widest leading-relaxed">
                <?php esc_html_e('Tu carrito está vacío', '_wt'); ?>
            </p>
            <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>"
                class="mt-6 text-[10px] font-black text-primary uppercase tracking-[0.2em] border-b-2 border-primary/20 hover:border-primary transition-all pb-1">
                <?php esc_html_e('Empezar a comprar', '_wt'); ?>
            </a>
        </div>
    <?php else: 
        $side_subtotal = 0;
        $side_item_count = 0;
        foreach ($cart_items as $ci) {
            if (!empty($ci['quantity'])) {
                $side_item_count += intval($ci['quantity']);
            }
            if (isset($ci['line_total'])) {
                $side_subtotal += floatval($ci['line_total']);
            }
        }
        ?>
        <div class="flex flex-col h-full overflow-hidden">
            <!-- Bloque Superior Fijo (AliExpress Style): Total + CTA + Envío -->
            <div class="flex-shrink-0 px-3.5 pt-3.5 pb-3 border-b border-[#e7edf3] dark:border-slate-800 bg-white dark:bg-slate-900 z-10 shadow-2xs">
                <div class="flex justify-between items-baseline mb-2.5">
                    <span class="text-sm sm:text-base font-black text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                        <?php esc_html_e('TOTAL', '_wt'); ?>
                    </span>
                    <div class="text-lg font-black text-[#d23435] dark:text-rose-400">
                        <?php echo wc_price($side_subtotal); ?>
                    </div>
                </div>

                <a href="<?php echo esc_url(wc_get_cart_url()); ?>"
                    class="w-full h-10 bg-[#d23435] text-white text-[0.85rem] font-bold rounded-md hover:bg-[#b8292a] transition-all flex items-center justify-center uppercase tracking-wider shadow-md shadow-[#d23435]/15 mb-2">
                    <?php esc_html_e('IR A TU CARRITO', '_wt'); ?>
                </a>

                <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <?php echo wt_get_icon('local_shipping', 'text-base text-slate-400'); ?>
                    <span><?php esc_html_e('Envío gratis', '_wt'); ?></span>
                </div>
            </div>

            <!-- Lista de productos (Área scrolleable con zona de WhatsApp desocupada al final: pb-28) -->
            <div class="flex-1 overflow-y-auto px-3 py-2">
                <div class="flow-root pb-28">
                    <ul class="-my-2 divide-y divide-[#e7edf3] dark:divide-slate-800" role="list">
                        <?php 
                        foreach ($cart_items as $cart_item_key => $cart_item):
                            $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);

                            if ($_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters('woocommerce_cart_item_visible', true, $cart_item, $cart_item_key)):
                                ?>
                                <li class="py-6 flex flex-col items-center">
                                    <div
                                        class="flex-shrink-0 w-36 h-36 aspect-square bg-slate-100 dark:bg-slate-800 rounded-xl overflow-hidden mb-3.5 shadow-2xs border border-slate-100 dark:border-slate-800 transition-all">
                                        <?php echo $_product->get_image('medium', array('class' => 'w-full h-full object-cover')); ?>
                                    </div>

                                    <div class="flex flex-col items-center gap-3 w-full">
                                        <?php if (!empty($cart_item['is_reserva'])): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary/10 text-primary border border-primary/20 uppercase tracking-wider">
                                                <?php esc_html_e('Reserva', '_wt'); ?>
                                            </span>
                                        <?php endif; ?>

                                        <p class="text-sm font-bold text-[#0d141b] dark:text-white text-center">
                                            <?php echo apply_filters('woocommerce_cart_item_price', WC()->cart->get_product_price($_product), $cart_item, $cart_item_key); ?>
                                        </p>

                                        <?php
                                        // ✅ Show product attributes in the side cart
                                        $item_data = array();
                                        if (!empty($cart_item['variation']) && is_array($cart_item['variation'])) {
                                            foreach ($cart_item['variation'] as $name => $value) {
                                                $taxonomy = wc_attribute_taxonomy_name( str_replace( 'attribute_pa_', '', urldecode( $name ) ) );
                                                if ( taxonomy_exists( $taxonomy ) ) {
                                                    $term = get_term_by( 'slug', $value, $taxonomy );
                                                    if ( ! is_wp_error( $term ) && $term && $term->name ) {
                                                        $value = $term->name;
                                                    }
                                                    $label = wc_attribute_label( $taxonomy );
                                                } else {
                                                    $value = apply_filters( 'woocommerce_variation_option_name', $value, null, $taxonomy, $_product );
                                                    $label = wc_attribute_label( str_replace( 'attribute_', '', $name ), $_product );
                                                }
                                                if ( '' === $value ) continue;
                                                $item_data[] = $label . ': ' . $value;
                                            }
                                        } elseif ($_product->is_type('simple')) {
                                            $subtitle = wt_get_product_card_subtitle($_product);
                                            if ($subtitle) {
                                                $item_data[] = $subtitle;
                                            }
                                        }
                                        
                                        if (!empty($item_data)) {
                                            echo '<div class="text-secondary/80 font-label-md text-xs text-center mt-1 cart-item-variations">';
                                            echo esc_html(implode(' | ', $item_data));
                                            echo '</div>';
                                        }
                                        ?>

                                        <div class="flex items-center justify-between border-2 border-[#f5c341] rounded-full px-3 py-1.5 w-28 bg-white dark:bg-slate-900 shadow-sm"
                                            data-cart-key="<?php echo esc_attr($cart_item_key); ?>">
                                            <button
                                                class="cart-qty-btn minus text-slate-900 dark:text-white hover:text-rose-500 transition-colors flex items-center justify-center p-0.5"
                                                aria-label="<?php esc_attr_e('Decrease quantity', '_wt'); ?>">
                                                    <?php echo wt_get_icon(($cart_item['quantity'] > 1) ? 'remove' : 'delete', 'text-base'); ?>
                                            </button>
                                            <span
                                                class="text-xs font-bold text-[#0d141b] dark:text-white cart-qty-value"><?php echo $cart_item['quantity']; ?></span>
                                            <button
                                                class="cart-qty-btn plus text-slate-900 dark:text-white hover:text-primary transition-colors flex items-center justify-center p-0.5"
                                                aria-label="<?php esc_attr_e('Increase quantity', '_wt'); ?>">
                                                <?php echo wt_get_icon('add', 'text-base'); ?>
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            <?php endif;
                        endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif;
    return ob_get_clean();
}

/**
 * Devuelve el número de artículos del carrito persistente (incluye reservas y excluye compras directas)
 */
function wt_get_persistent_cart_count()
{
    $count = 0;
    $seen_keys = array();
    if (function_exists('WC')) {
        if (WC()->session) {
            $backup = WC()->session->get('wt_persistent_cart_backup') ?: WC()->session->get('wt_parked_cart_items');
            if (!empty($backup) && is_array($backup)) {
                foreach ($backup as $key => $item) {
                    if (empty($item['is_direct_checkout']) && empty($item['is_buy_now'])) {
                        $seen_keys[$key] = true;
                        $count += isset($item['quantity']) ? intval($item['quantity']) : 1;
                    }
                }
            }
        }

        if (WC()->cart) {
            foreach (WC()->cart->get_cart() as $key => $item) {
                if (!isset($seen_keys[$key]) && empty($item['is_direct_checkout']) && empty($item['is_buy_now'])) {
                    $count += isset($item['quantity']) ? intval($item['quantity']) : 1;
                }
            }
        }
    }
    return $count;
}

/**
 * Render the header cart count inner content
 */
function wt_render_header_cart_count()
{
    ob_start();
    $count = wt_get_persistent_cart_count();
    if ($count > 0): ?>
        <span
            class="absolute -top-1 -right-2 bg-primary text-on-primary text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center shadow-sm">
            <?php echo $count; ?>
        </span>
    <?php endif;
    return ob_get_clean();
}

/**
 * Render the cart page bag count badge
 */
function wt_render_cart_bag_count_badge()
{
    $count = (function_exists('WC') && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0;
    ob_start();
    ?>
    <span id="cart-bag-count-badge" class="text-xs sm:text-sm font-semibold px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-secondary border border-slate-200/60 dark:border-slate-700/60">
        <?php printf(_n('%d artículo en tu carrito', '%d artículos en tu carrito', $count, '_wt'), $count); ?>
    </span>
    <?php
    return ob_get_clean();
}

/**
 * Update cart fragments to include the side cart, header count, and group badges
 */
function wt_add_to_cart_fragments($fragments)
{
    $count = wt_get_persistent_cart_count();
    $fragments['#side-cart-wrapper'] = '<div id="side-cart-wrapper" class="h-full flex flex-col overflow-hidden">' . wt_render_side_cart() . '</div>';
    $fragments['#side-cart-status'] = '<div id="side-cart-status" class="hidden" data-items-count="' . $count . '"></div>';
    $fragments['#header-cart-count'] = '<div id="header-cart-count">' . wt_render_header_cart_count() . '</div>';
    $fragments['#cart-bag-count-badge'] = wt_render_cart_bag_count_badge();
    $fragments['.woocommerce-notices-wrapper'] = '<div class="woocommerce-notices-wrapper">' . wc_print_notices(true) . '</div>';

    if (function_exists('wt_get_cart_groups')) {
        $groups = wt_get_cart_groups();
        if (function_exists('wt_render_cart_both_groups_banner')) {
            $fragments['#cart-both-groups-banner-wrapper'] = wt_render_cart_both_groups_banner($groups);
        }

        $normal_qty = 0;
        if (!empty($groups['normal_items'])) {
            foreach ($groups['normal_items'] as $item) {
                $normal_qty += isset($item['quantity']) ? intval($item['quantity']) : 0;
            }
        }
        $reserva_qty = 0;
        if (!empty($groups['reserva_items'])) {
            foreach ($groups['reserva_items'] as $item) {
                $reserva_qty += isset($item['quantity']) ? intval($item['quantity']) : 0;
            }
        }

        $fragments['#cart-normal-count-badge'] = '<span id="cart-normal-count-badge" class="text-xs sm:text-sm font-semibold px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-secondary border border-slate-200/60 dark:border-slate-700/60">' . sprintf(_n('%d artículo en tu carrito', '%d artículos en tu carrito', $normal_qty, '_wt'), $normal_qty) . '</span>';
        $fragments['#cart-reserva-count-badge'] = '<span id="cart-reserva-count-badge" class="text-xs sm:text-sm font-semibold px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-secondary border border-slate-200/60 dark:border-slate-700/60">' . sprintf(_n('%d artículo en reserva', '%d artículos en reserva', $reserva_qty, '_wt'), $reserva_qty) . '</span>';
    }

    return $fragments;
}
add_filter('woocommerce_add_to_cart_fragments', 'wt_add_to_cart_fragments');

/**
 * Force product titles to be Uppercase globally
 */
function wt_uppercase_product_titles($title, $id = null)
{
    if (!is_admin() && $id && get_post_type($id) === 'product') {
        return mb_strtoupper($title, 'UTF-8');
    }
    return $title;
}
add_filter('the_title', 'wt_uppercase_product_titles', 10, 2);
add_filter('woocommerce_product_title', 'wt_uppercase_product_titles', 10, 2);

/**
 * AJAX handler for updating cart quantity
 */
function wt_update_cart_qty()
{
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wt-cart-nonce')) {
        wp_send_json_error('Invalid nonce');
    }

    $cart_key = sanitize_text_field($_POST['cart_key']);
    $new_qty = intval($_POST['new_qty']);

    if ($new_qty <= 0) {
        WC()->cart->remove_cart_item($cart_key);
    } else {
        WC()->cart->set_quantity($cart_key, $new_qty);
    }

    WC()->cart->calculate_totals();

    // Explicitly get fragments
    $fragments = apply_filters('woocommerce_add_to_cart_fragments', array());

    wp_send_json_success(array(
        'fragments' => $fragments,
        'cart_hash' => WC()->cart->get_cart_hash(),
    ));
}

add_filter('woocommerce_cart_totals_shipping_html', 'wt_modify_shipping_html');

function wt_modify_shipping_html($html)
{
    $html = str_replace(__('Envío', 'woocommerce') . ' ', '', $html);
    return $html;
}

add_filter('woocommerce_gateway_title', 'wt_translate_payment_gateway_title', 100, 2);

function wt_translate_payment_gateway_title($title, $gateway_id)
{
    $translations = array(
        'Direct bank transfer' => 'Transferencia bancaria',
        'Bank Transfer' => 'Transferencia bancaria',
        'Cash on delivery' => 'Contra reembolso',
        'Cash On Delivery' => 'Contra reembolso',
        'PayPal' => 'PayPal',
        'Credit Card' => 'Tarjeta de crédito',
        'Credit/Debit Card' => 'Tarjeta de crédito/débito',
        'WooPayments' => 'WooPayments',
    );
    return isset($translations[$title]) ? $translations[$title] : $title;
}

add_filter('woocommerce_gateway_description', 'wt_translate_payment_gateway_description', 100, 2);

function wt_translate_payment_gateway_description($description, $gateway_id)
{
    $translations = array(
        'Make your payment directly into our bank account. Please use your Order ID as the payment reference. Your order won\'t be shipped until the funds have cleared in our account.' => 'Realiza tu pago directamente en nuestra cuenta bancaria. Por favor usa tu ID de pedido como referencia de pago. Tu pedido no será enviado hasta que los fondos se hayan acreditado en nuestra cuenta.',
        'Pay with cash upon delivery.' => 'Paga en efectivo al recibir tu pedido.',
    );
    foreach ($translations as $en => $es) {
        $description = str_replace($en, $es, $description);
    }
    return $description;
}

add_filter('gettext', 'wt_translate_checkout_text', 10, 3);
add_filter('gettext_woocommerce', 'wt_translate_checkout_text_woo', 10, 3);

// Force WooCommerce to load our custom templates (bypasses transient caching issues)
add_filter('wc_get_template', function($template, $template_name, $args, $template_path, $default_path) {
    $bypassed_templates = array(
        'myaccount/form-lost-password.php', 
        'myaccount/form-reset-password.php',
        'myaccount/lost-password-confirmation.php'
    );
    if (in_array($template_name, $bypassed_templates)) {
        $custom_template = get_stylesheet_directory() . '/woocommerce/' . $template_name;
        if (file_exists($custom_template)) {
            return $custom_template;
        }
    }
    return $template;
}, 10, 5);

// Add WhatsApp setting to Customizer
add_action('customize_register', function($wp_customize) {
    $wp_customize->add_section('heartmade_options', array(
        'title'    => __('Heartmade Opciones', '_wt'),
        'priority' => 120,
    ));

    $wp_customize->add_setting('whatsapp_number', array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('whatsapp_number', array(
        'label'       => __('Número de WhatsApp', '_wt'),
        'description' => __('Ingresa el número con el código de país (ej: 573001234567) para mostrar el botón flotante.', '_wt'),
        'section'     => 'heartmade_options',
        'type'        => 'text',
    ));

    $wp_customize->add_setting('whatsapp_message', array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('whatsapp_message', array(
        'label'       => __('Mensaje predefinido', '_wt'),
        'description' => __('Ingresa el mensaje por defecto al abrir WhatsApp.', '_wt'),
        'section'     => 'heartmade_options',
        'type'        => 'textarea',
    ));
});

function wt_translate_checkout_text($translation, $text, $domain)
{
    if ($domain === 'woocommerce') {
        $translations = array(
            'Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our' => 'Tus datos personales serán utilizados para procesar tu pedido, mejorar tu experiencia en este sitio web y para otros propósitos descritos en nuestra',
            'Your personal data will be used to support your experience throughout this website, to manage access to your account, and for other purposes described in our' => 'Tus datos personales serán utilizados para mejorar tu experiencia en este sitio web, gestionar el acceso a tu cuenta y para otros propósitos descritos en nuestra',
            'privacy policy' => '<span style="color: #ec5b12;">política de privacidad</span>',
            'privacy policy.' => '<span style="color: #ec5b12;">política de privacidad</span>.',
            'I have read and agree to the website terms and conditions' => 'He leído y acepto los términos y condiciones del sitio web',
            'terms and conditions' => 'términos y condiciones',
            'I have read and accept the' => 'He leído y acepto los',
            'Terms & Conditions' => 'Términos y Condiciones',
            'Place order' => 'PAGAR',
        );
        if (isset($translations[$text])) {
            return $translations[$text];
        }
    }
    return $translation;
}

function wt_translate_checkout_text_woo($translation, $text, $domain)
{
    $translations = array(
        'Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our' => 'Tus datos personales serán utilizados para procesar tu pedido, mejorar tu experiencia en este sitio web y para otros propósitos descritos en nuestra',
        'Your personal data will be used to support your experience throughout this website, to manage access to your account, and for other purposes described in our' => 'Tus datos personales serán utilizados para mejorar tu experiencia en este sitio web, gestionar el acceso a tu cuenta y para otros propósitos descritos en nuestra',
        'privacy policy' => '<span style="color: #ec5b12;">política de privacidad</span>',
        'privacy policy.' => '<span style="color: #ec5b12;">política de privacidad</span>.',
    );
    if (isset($translations[$translation])) {
        return $translations[$translation];
    }
    foreach ($translations as $en => $es) {
        if (strpos($translation, $en) !== false) {
            return str_replace($en, $es, $translation);
        }
    }
    return $translation;
}

// Fix "Mostrando los X productos" to "Mostrando X productos" in WooCommerce
add_filter('gettext', function ($translation, $text, $domain) {
    if ($domain === 'woocommerce' || $domain === '_wt') {
        $translation = str_replace('Mostrando los ', 'Mostrando ', $translation);
    }
    return $translation;
}, 10, 3);

add_action('wp_ajax_wt_update_cart_qty', 'wt_update_cart_qty');
add_action('wp_ajax_nopriv_wt_update_cart_qty', 'wt_update_cart_qty');

/**
 * AJAX handler for updating cart page (main cart with totals)
 */
function wt_update_cart_page()
{
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'woocommerce-cart')) {
        wp_send_json_error('Invalid nonce');
    }

    parse_str($_POST['cart'], $cart_data);

    if (!empty($cart_data['cart'])) {
        foreach ($cart_data['cart'] as $cart_key => $cart_values) {
            if (isset($cart_values['qty'])) {
                $quantity = floatval($cart_values['qty']);
                if ($quantity <= 0) {
                    WC()->cart->remove_cart_item($cart_key);
                } else {
                    WC()->cart->set_quantity($cart_key, $quantity);
                }
            }
        }
    }

    WC()->cart->calculate_totals();

    $groups = function_exists('wt_get_cart_groups') ? wt_get_cart_groups() : array('both' => false, 'normal_items' => array(), 'reserva_items' => array(), 'normal_subtotal' => 0, 'reserva_subtotal' => 0);
    $active_group = function_exists('wt_get_active_cart_group') ? wt_get_active_cart_group() : 'normal';

    $normal_qty = 0;
    if (!empty($groups['normal_items'])) {
        foreach ($groups['normal_items'] as $item) {
            $normal_qty += isset($item['quantity']) ? intval($item['quantity']) : 0;
        }
    }
    $reserva_qty = 0;
    if (!empty($groups['reserva_items'])) {
        foreach ($groups['reserva_items'] as $item) {
            $reserva_qty += isset($item['quantity']) ? intval($item['quantity']) : 0;
        }
    }

    ob_start();
    ?>
    <div class="flex justify-between items-center cart-subtotal">
        <span class="text-secondary text-sm font-medium"><?php esc_html_e('Subtotal', 'woocommerce'); ?></span>
        <span class="text-on-surface font-semibold text-sm sm:text-base" id="summary-subtotal-val"
            data-title="<?php esc_attr_e('Subtotal', 'woocommerce'); ?>">
            <?php
            if (!empty($groups['both'])) {
                echo wc_price(($active_group === 'reserva') ? $groups['reserva_subtotal'] : $groups['normal_subtotal']);
            } else {
                wc_cart_totals_subtotal_html();
            }
            ?>
        </span>
    </div>
    <?php
    $subtotal_html = ob_get_clean();

    ob_start();
    ?>
    <div class="pt-4 border-t border-slate-200/80 dark:border-slate-800 flex justify-between items-baseline order-total">
        <span class="text-on-surface text-base sm:text-lg font-bold"><?php esc_html_e('Total', 'woocommerce'); ?></span>
        <span class="text-on-surface text-2xl font-black tracking-tight" id="summary-total-val"
            data-title="<?php esc_attr_e('Total', 'woocommerce'); ?>">
            <?php
            if (!empty($groups['both'])) {
                echo wc_price(($active_group === 'reserva') ? $groups['reserva_subtotal'] : $groups['normal_subtotal']);
            } else {
                wc_cart_totals_order_total_html();
            }
            ?>
        </span>
    </div>
    <?php
    $total_html = ob_get_clean();

    $count = wt_get_persistent_cart_count();

    $fragments = array(
        'div.cart-subtotal' => $subtotal_html,
        'div.order-total' => $total_html,
        '#side-cart-wrapper' => '<div id="side-cart-wrapper" class="h-full flex flex-col overflow-hidden">' . wt_render_side_cart() . '</div>',
        '#side-cart-status' => '<div id="side-cart-status" class="hidden" data-items-count="' . $count . '"></div>',
        '#cart-bag-count-badge' => wt_render_cart_bag_count_badge(),
        '#header-cart-count' => '<div id="header-cart-count">' . wt_render_header_cart_count() . '</div>',
        '#cart-normal-count-badge' => '<span id="cart-normal-count-badge" class="text-xs sm:text-sm font-semibold px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-secondary border border-slate-200/60 dark:border-slate-700/60">' . sprintf(_n('%d artículo en tu carrito', '%d artículos en tu carrito', $normal_qty, '_wt'), $normal_qty) . '</span>',
        '#cart-reserva-count-badge' => '<span id="cart-reserva-count-badge" class="text-xs sm:text-sm font-semibold px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-secondary border border-slate-200/60 dark:border-slate-700/60">' . sprintf(_n('%d artículo en reserva', '%d artículos en reserva', $reserva_qty, '_wt'), $reserva_qty) . '</span>',
    );

    if (function_exists('wt_render_cart_both_groups_banner')) {
        $fragments['#cart-both-groups-banner-wrapper'] = wt_render_cart_both_groups_banner($groups);
    }

    // Product subtotals
    foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
        $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
        if ($_product && $_product->exists()) {
            $product_subtotal = WC()->cart->get_product_subtotal($_product, $cart_item['quantity']);
            $fragments['td.product-subtotal[data-cart-key="' . $cart_item_key . '"]'] = '<td class="px-3 sm:px-4 py-4 sm:py-5 text-right text-on-surface font-bold text-base sm:text-lg product-subtotal" data-cart-key="' . esc_attr($cart_item_key) . '" data-title="' . esc_attr__('Total', 'woocommerce') . '">' . $product_subtotal . '</td>';
        }
    }

    wp_send_json_success(array(
        'fragments' => $fragments,
        'cart_hash' => WC()->cart->get_cart_hash(),
    ));
}

add_action('wp_ajax_wt_update_cart_page', 'wt_update_cart_page');
add_action('wp_ajax_nopriv_wt_update_cart_page', 'wt_update_cart_page');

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
 * Add the Tailwind Typography classes to TinyMCE.
 *
 * @param array $settings TinyMCE settings.
 * @return array
 */
function _wt_tinymce_add_class($settings)
{
    $settings['body_class'] = _WT_TYPOGRAPHY_CLASSES;
    return $settings;
}
add_filter('tiny_mce_before_init', '_wt_tinymce_add_class');

/**
 * Limit the block editor to heading levels supported by Tailwind Typography.
 *
 * @param array  $args Array of arguments for registering a block type.
 * @param string $block_type Block type name including namespace.
 * @return array
 */
function _wt_modify_heading_levels($args, $block_type)
{
    if ('core/heading' !== $block_type) {
        return $args;
    }

    // Remove <h1>, <h5> and <h6>.
    $args['attributes']['levelOptions']['default'] = array(2, 3, 4);

    return $args;
}
add_filter('register_block_type_args', '_wt_modify_heading_levels', 10, 2);

/**
 * Require files
 */
require get_template_directory() . '/inc/icons.php';
require get_template_directory() . '/inc/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template-functions.php';

/**
 * Load WindPress compatibility file.
 */
require get_template_directory() . '/inc/windpress.php';

/**
 * Custom Menu Walker.
 */
require get_template_directory() . '/inc/menu-walker.php';

/**
 * Load ACF Partner fields.
 */
require get_template_directory() . '/inc/acf-partners.php';

/**
 * Load ACF Hero Slide fields.
 */
require get_template_directory() . '/inc/acf-hero.php';

/**
 * Load ACF Product fields (Novedades poster, etc.).
 */
require get_template_directory() . '/inc/acf-products.php';

/**
 * Load ACF Product Category fields (Mega Menu).
 */
require get_template_directory() . '/inc/acf-product-categories.php';

/**
 * Load ACF Homepage settings fields.
 */
require get_template_directory() . '/inc/acf-homepage.php';

/**
 * Load ACF Contact Page fields.
 */
require get_template_directory() . '/inc/acf-contact.php';

/**
 * Load ACF Blog fields (principal image, etc.).
 */
require get_template_directory() . '/inc/acf-blog.php';

/**
 * Sistema de Reservas y Pedidos Anticipados Heartmade.
 */
require get_template_directory() . '/inc/sistema-reservas-functions.php';

/**
 * Register Partner Custom Post Type.
 * This is used as an alternative to the ACF Pro Repeater field for partner logos.
 */
function _wt_register_partner_cpt()
{
    $labels = array(
        'name' => _x('Partners', 'Post Type General Name', '_wt'),
        'singular_name' => _x('Partner', 'Post Type Singular Name', '_wt'),
        'menu_name' => __('Partners', '_wt'),
        'name_admin_bar' => __('Partner', '_wt'),
        'archives' => __('Partner Archives', '_wt'),
        'attributes' => __('Partner Attributes', '_wt'),
        'parent_item_colon' => __('Parent Partner:', '_wt'),
        'all_items' => __('All Partners', '_wt'),
        'add_new_item' => __('Add New Partner', '_wt'),
        'add_new' => __('Add New', '_wt'),
        'new_item' => __('New Partner', '_wt'),
        'edit_item' => __('Edit Partner', '_wt'),
        'update_item' => __('Update Partner', '_wt'),
        'view_item' => __('View Partner', '_wt'),
        'view_items' => __('View Partners', '_wt'),
        'search_items' => __('Search Partner', '_wt'),
        'not_found' => __('Not found', '_wt'),
        'not_found_in_trash' => __('Not found in Trash', '_wt'),
        'featured_image' => __('Partner Logo', '_wt'),
        'set_featured_image' => __('Set partner logo', '_wt'),
        'remove_featured_image' => __('Remove partner logo', '_wt'),
        'use_featured_image' => __('Use as partner logo', '_wt'),
        'insert_into_item' => __('Insert into partner', '_wt'),
        'uploaded_to_this_item' => __('Uploaded to this partner', '_wt'),
        'items_list' => __('Partners list', '_wt'),
        'items_list_navigation' => __('Partners list navigation', '_wt'),
        'filter_items_list' => __('Filter partners list', '_wt'),
    );
    $args = array(
        'label' => __('Partner', '_wt'),
        'description' => __('Manage partner logos for the homepage footer', '_wt'),
        'labels' => $labels,
        'supports' => array('title', 'thumbnail'),
        'hierarchical' => false,
        'public' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_position' => 20,
        'menu_icon' => 'dashicons-groups',
        'show_in_admin_bar' => true,
        'show_in_nav_menus' => false,
        'can_export' => true,
        'has_archive' => false,
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'capability_type' => 'post',
    );
    register_post_type('partner', $args);

    // Register Brand Taxonomy for Products
    /*
    $brand_labels = array(
        'name' => _x('Brands', 'Taxonomy General Name', '_wt'),
        'singular_name' => _x('Brand', 'Taxonomy Singular Name', '_wt'),
        'menu_name' => __('Brands', '_wt'),
        'all_items' => __('All Brands', '_wt'),
        'parent_item' => __('Parent Brand', '_wt'),
        'parent_item_colon' => __('Parent Brand:', '_wt'),
        'new_item_name' => __('New Brand Name', '_wt'),
        'add_new_item' => __('Add New Brand', '_wt'),
        'edit_item' => __('Edit Brand', '_wt'),
        'update_item' => __('Update Brand', '_wt'),
        'view_item' => __('View Brand', '_wt'),
        'separate_items_with_commas' => __('Separate brands with commas', '_wt'),
        'add_or_remove_items' => __('Add or remove brands', '_wt'),
        'choose_from_most_used' => __('Choose from the most used', '_wt'),
        'popular_items' => __('Popular Brands', '_wt'),
        'search_items' => __('Search Brands', '_wt'),
        'not_found' => __('Not Found', '_wt'),
        'no_terms' => __('No brands', '_wt'),
        'items_list' => __('Brands list', '_wt'),
        'items_list_navigation' => __('Brands list navigation', '_wt'),
    );
    $brand_args = array(
        'labels' => $brand_labels,
        'hierarchical' => true,
        'public' => true,
        'show_ui' => true,
        'show_admin_column' => true,
        'show_in_nav_menus' => true,
        'show_tagcloud' => true,
        'show_in_rest' => true,
    );
    register_taxonomy('product_brand', array('product'), $brand_args);
    */

    // Register Hero Slide Custom Post Type
    $hero_labels = array(
        'name' => _x('Hero Slides', 'Post Type General Name', '_wt'),
        'singular_name' => _x('Hero Slide', 'Post Type Singular Name', '_wt'),
        'menu_name' => __('Hero Slides', '_wt'),
        'name_admin_bar' => __('Hero Slide', '_wt'),
        'all_items' => __('All Slides', '_wt'),
        'add_new_item' => __('Add New Slide', '_wt'),
        'add_new' => __('Add New', '_wt'),
        'new_item' => __('New Slide', '_wt'),
        'edit_item' => __('Edit Slide', '_wt'),
        'update_item' => __('Update Slide', '_wt'),
        'view_item' => __('View Slide', '_wt'),
        'view_items' => __('View Slides', '_wt'),
        'search_items' => __('Search Slide', '_wt'),
        'not_found' => __('Not found', '_wt'),
        'not_found_in_trash' => __('Not found in Trash', '_wt'),
        'featured_image' => __('Slide Thumbnail', '_wt'),
        'set_featured_image' => __('Set slide thumbnail', '_wt'),
    );
    $hero_args = array(
        'label' => __('Hero Slide', '_wt'),
        'description' => __('Manage hero slider slides for the homepage.', '_wt'),
        'labels' => $hero_labels,
        'supports' => array('title', 'page-attributes'),
        'hierarchical' => false,
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_position' => 21,
        'menu_icon' => 'dashicons-images-alt2',
        'show_in_admin_bar' => true,
        'show_in_nav_menus' => false,
        'can_export' => true,
        'has_archive' => false,
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'capability_type' => 'post',
    );
    register_post_type('hero_slide', $hero_args);
}
add_action('init', '_wt_register_partner_cpt', 0);

/**
 * Register Blog CPT
 */
function _wt_register_blog_cpt()
{
    $labels = array(
        'name' => 'Blog',
        'singular_name' => 'Entrada',
        'menu_name' => 'Blog',
        'add_new' => 'Nueva entrada',
        'add_new_item' => 'Nueva entrada',
        'edit_item' => 'Editar entrada',
        'new_item' => 'Nueva entrada',
        'view_item' => 'Ver entrada',
        'search_items' => 'Buscar entradas',
        'not_found' => 'No se encontraron entradas',
        'not_found_in_trash' => 'No se encontraron entradas en la papelera',
    );

    $args = array(
        'label' => 'Blog',
        'description' => 'Entradas del blog',
        'labels' => $labels,
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt', 'revisions'),
        'public' => true,
        'show_in_menu' => true,
        'menu_position' => 5,
        'menu_icon' => 'dashicons-welcome-write-blog',
        'has_archive' => true,
        'rewrite' => array('slug' => 'noticia'),
        'taxonomies' => array('blog_category'),
    );

    register_post_type('blog', $args);

    register_taxonomy('blog_category', 'blog', array(
        'labels' => array(
            'name' => 'Categorías',
            'singular_name' => 'Categoría',
            'menu_name' => 'Categorías',
            'all_items' => 'Todas las categorías',
            'edit_item' => 'Editar categoría',
            'view_item' => 'Ver categoría',
            'update_item' => 'Actualizar categoría',
            'add_new_item' => 'Añadir nueva categoría',
            'new_item_name' => 'Nuevo nombre de categoría',
            'search_items' => 'Buscar categorías',
        ),
        'hierarchical' => true,
        'show_admin_column' => true,
        'rewrite' => array('slug' => 'categoria-blog'),
        'show_in_rest' => true,
    ));
}
add_action('init', '_wt_register_blog_cpt', 0);

/**
 * AJAX: Get Blog Posts (Hero + Grid)
 */
function _wt_ajax_get_blog_posts()
{
    check_ajax_referer('wt_blog_nonce', 'nonce');

    $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
    $exclude = isset($_POST['exclude']) ? intval($_POST['exclude']) : 0;
    $paged = isset($_POST['paged']) ? intval($_POST['paged']) : 1;
    $show_hero = isset($_POST['show_hero']) ? (bool)$_POST['show_hero'] : true;

    $args = array(
        'post_type' => 'blog',
        'posts_per_page' => $show_hero ? 7 : 7,
        'paged' => $paged,
        'post_status' => 'publish',
    );

    if ($exclude) {
        $args['post__not_in'] = array($exclude);
    }

    if ($category) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'blog_category',
                'field' => 'slug',
                'terms' => $category,
            ),
        );
    }

    $blog_query = new WP_Query($args);
    $hero_post = null;
    $grid_posts = array();

    if ($blog_query->have_posts()) {
        while ($blog_query->have_posts()) {
            $blog_query->the_post();
            $post = _wt_format_blog_post($blog_query->post);
            
            // Always set first post as hero on page 1
            if (!$hero_post && $paged == 1) {
                $hero_post = $post;
                continue;
            }
            
            $grid_posts[] = $post;
        }
        wp_reset_postdata();
    }

    $response = array(
        'hero' => $hero_post,
        'posts' => $grid_posts,
        'total_pages' => $blog_query->max_num_pages,
        'current_page' => $paged,
    );

    wp_send_json_success($response);
}

function _wt_format_blog_post($post_obj)
{
    $post_data = array(
        'id' => $post_obj->ID,
        'title' => $post_obj->post_title,
        'excerpt' => wp_trim_words($post_obj->post_excerpt ? $post_obj->post_excerpt : strip_tags($post_obj->post_content), 30),
        'date' => get_the_date('d M Y', $post_obj->ID),
        'permalink' => get_permalink($post_obj->ID),
        'thumbnail' => '',
    );

    if (has_post_thumbnail($post_obj->ID)) {
        $post_data['thumbnail'] = get_the_post_thumbnail_url($post_obj->ID, 'large');
    }

    $post_cats = get_the_terms($post_obj->ID, 'blog_category');
    if ($post_cats) {
        $post_data['category'] = $post_cats[0]->name;
    }

    return $post_data;
}

add_action('wp_ajax_get_blog_posts', '_wt_ajax_get_blog_posts');
add_action('wp_ajax_nopriv_get_blog_posts', '_wt_ajax_get_blog_posts');

/**
 * Remove Posts from admin menu
 */
function _wt_remove_posts_menu()
{
    remove_menu_page('edit.php');
}
add_action('admin_menu', '_wt_remove_posts_menu');

/**
 * Hide Posts from admin bar
 */
function _wt_hide_posts_admin_bar($wp_admin_bar)
{
    $wp_admin_bar->remove_node('new-post');
}
add_action('admin_bar_menu', '_wt_hide_posts_admin_bar', 999);

/**
 * Customize the "Proceed to Checkout" button class.
 */
function _wt_custom_checkout_button_class($class)
{
    return 'w-full py-4 bg-primary text-white font-bold rounded-lg shadow-lg shadow-primary/20 hover:bg-primary/90 transition-all text-center block';
}
add_filter('woocommerce_loop_add_to_cart_link', function ($html, $product) {
    // This is for loops, but let's keep it in mind
    return $html;
}, 10, 2);

// For the cart page Specifically (Dynamic: Comprar vs Finalizar Reserva)
add_action('woocommerce_proceed_to_checkout', function () {
    remove_action('woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20);
    $active_group = function_exists('wt_get_active_cart_group') ? wt_get_active_cart_group() : 'normal';
    $btn_text = ($active_group === 'reserva') ? __('Finalizar Reserva', '_wt') : __('Finalizar Compra', '_wt');
    echo '<a href="' . esc_url(wc_get_checkout_url()) . '" id="btn-cart-proceed" class="w-full py-3.5 sm:py-4 px-6 bg-[#d23435] text-white font-bold rounded-xl shadow-md shadow-[#d23435]/20 hover:bg-[#b82728] hover:shadow-lg active:scale-[0.99] transition-all text-center text-base sm:text-lg flex items-center justify-center gap-2"><span>' . esc_html($btn_text) . '</span></a>';
}, 1);

/**
 * Handle custom shop filtering via woocommerce_product_query.
 */
function _wt_woocommerce_product_query($q)
{
    if (is_admin()) {
        return;
    }

    $our_tax_query = array();

    // Filter by Categories (multiple)
    if (!empty($_GET['f_cat'])) {
        $cats = array_filter((array) $_GET['f_cat']);
        if (!empty($cats)) {
            $our_tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field' => 'slug',
                'terms' => array_map('sanitize_title', $cats),
                'operator' => 'IN',
            );
        }
    }

    // Filter by Brands (multiple)
    /*
    if (!empty($_GET['f_brand'])) {
        $brands = array_filter((array) $_GET['f_brand']);
        if (!empty($brands)) {
            $our_tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field' => 'slug',
                'terms' => array_map('sanitize_title', $brands),
                'operator' => 'IN',
            );
        }
    }
    */

    // Filter by Featured Products
    if (!empty($_GET['f_featured'])) {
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
        
        if (!empty($featured_ids)) {
            $q->set('post__in', $featured_ids);
        } else {
            $q->set('post__in', array(0));
        }
    }

    // Filter by Wishlist/Favorites
    if (isset($_GET['view']) && $_GET['view'] === 'wishlist') {
        $wishlist_ids = isset($_COOKIE['heartmade_wishlist_ids']) ? explode(',', $_COOKIE['heartmade_wishlist_ids']) : array();
        $wishlist_ids = array_filter(array_map('intval', $wishlist_ids));

        if (!empty($wishlist_ids)) {
            $q->set('post__in', $wishlist_ids);
        } else {
            $q->set('post__in', array(0)); // Show nothing if wishlist is empty
        }
    }

    // Handle category filters for taxonomy pages
    // When on a taxonomy page with f_cat filters, replace the taxonomy query with the filter
    $is_product_cat_taxonomy = false;
    $queried_object = get_queried_object();
    if (is_a($queried_object, 'WP_Term') && $queried_object->taxonomy === 'product_cat') {
        $is_product_cat_taxonomy = true;
    }

    if (!empty($_GET['f_cat']) && $is_product_cat_taxonomy) {
        $cats = array_filter((array) $_GET['f_cat']);

        if (!empty($cats)) {
            // Remove the main query for product_cat and replace with f_cat filter
            $q->set('product_cat', '');
            $q->set('product_cat_id', '');
            $q->set('taxonomy', '');
            $q->set('term', '');

            $q->set('tax_query', array(
                array(
                    'taxonomy' => 'product_cat',
                    'field' => 'slug',
                    'terms' => array_map('sanitize_title', $cats),
                    'operator' => 'IN',
                    'include_children' => true,
                )
            ));
        }
    } elseif (!empty($our_tax_query)) {
        $tax_query = (array) $q->get('tax_query');

        // Add each filter part individually to the main tax_query
        // This ensures they are merged correctly with any existing category archive filters.
        foreach ($our_tax_query as $key => $value) {
            if ($key === 'relation') {
                continue;
            }
            $tax_query[] = $value;
        }

        if (count($tax_query) > 1 && !isset($tax_query['relation'])) {
            $tax_query['relation'] = 'AND';
        }

        $q->set('tax_query', $tax_query);
    }

    // Handle Price Filter (using f_min_price / f_max_price to avoid WC conflicts)
    if ((isset($_GET['f_min_price']) && $_GET['f_min_price'] !== '') || (isset($_GET['f_max_price']) && $_GET['f_max_price'] !== '')) {
        $meta_query = (array) $q->get('meta_query');
        $price_filter = array('relation' => 'AND');

        if (isset($_GET['f_min_price']) && $_GET['f_min_price'] !== '') {
            $min_val = preg_replace('/[^0-9.]/', '', $_GET['f_min_price']);
            $price_filter[] = array(
                'key' => '_price',
                'value' => floatval($min_val),
                'compare' => '>=',
                'type' => 'NUMERIC',
            );
        }

        if (isset($_GET['f_max_price']) && $_GET['f_max_price'] !== '') {
            $max_val = preg_replace('/[^0-9.]/', '', $_GET['f_max_price']);
            $price_filter[] = array(
                'key' => '_price',
                'value' => floatval($max_val),
                'compare' => '<=',
                'type' => 'NUMERIC',
            );
        }

        if (count($price_filter) > 1) {
            $meta_query[] = $price_filter;
            $q->set('meta_query', $meta_query);
        }
    }
}
add_action('woocommerce_product_query', '_wt_woocommerce_product_query');

/**
 * Add f_brand filter to brand links in footer menu (menu-4 - Empresa).
 */
add_filter('nav_menu_link_attributes', function($atts, $item, $args, $depth) {
    // Apply to Tienda menu (menu-3) - Categories
    if (isset($args->theme_location) && $args->theme_location === 'menu-3') {
        $url = isset($atts['href']) ? $atts['href'] : '';
        
        $cat_tax_url = home_url('/product-category/');
        if (strpos($url, $cat_tax_url) !== false) {
            $cat_slug = str_replace($cat_tax_url, '', $url);
            $cat_slug = trim($cat_slug, '/');
            
            if ($cat_slug) {
                $shop_url = get_permalink(wc_get_page_id('shop'));
                $atts['href'] = add_query_arg('f_cat', $cat_slug, $shop_url);
            }
        }
    }
    
    // Apply to Empresa menu (menu-4) - Brands
    if (isset($args->theme_location) && $args->theme_location === 'menu-4') {
        $url = isset($atts['href']) ? $atts['href'] : '';
        
        $brand_tax_url = home_url('/marca/');
        if (strpos($url, $brand_tax_url) !== false) {
            $brand_slug = str_replace($brand_tax_url, '', $url);
            $brand_slug = trim($brand_slug, '/');
            
            if ($brand_slug) {
                $atts['href'] = add_query_arg('f_brand', $brand_slug, $url);
            }
        }
    }
    
    return $atts;
}, 10, 4);

/**
 * Add color classes to footer menu links.
 */
add_filter('nav_menu_link_attributes', function($atts, $item, $args, $depth) {
    // Apply to footer menus (menu-2: Empresa, menu-3: Soporte, menu-4: Legal)
    if (isset($args->theme_location) && in_array($args->theme_location, ['menu-2', 'menu-3', 'menu-4'])) {
        $atts['class'] = isset($atts['class']) ? $atts['class'] . ' ' : '';
        $atts['class'] .= 'text-[#4c739a] dark:text-slate-400 hover:text-primary transition-colors';
    }
    return $atts;
}, 11, 4);

/**
 * Track product views to support "Most Popular" sorting.
 */
function _wt_track_product_views()
{
    if (is_product()) {
        $post_id = get_the_ID();

        // Track global product views (for "Most Popular" sorting)
        $views = get_post_meta($post_id, '_product_views_count', true);
        $views = $views ? (int) $views + 1 : 1;
        update_post_meta($post_id, '_product_views_count', $views);

        // Track viewed products per user (for "Recently Viewed" recommendations)
        $viewed_products = isset($_COOKIE['wt_viewed_products']) ? explode(',', $_COOKIE['wt_viewed_products']) : array();
        $viewed_products = array_filter(array_map('intval', $viewed_products));

        // Remove if already exists (to move to front) and add current product
        $viewed_products = array_diff($viewed_products, array($post_id));
        array_unshift($viewed_products, $post_id);

        // Keep only last 20 products
        $viewed_products = array_slice($viewed_products, 0, 20);

        // Set cookie for 30 days
        setcookie('wt_viewed_products', implode(',', $viewed_products), time() + (30 * DAY_IN_SECONDS), '/');
    }
}
add_action('wp_head', '_wt_track_product_views');

/**
 * Add custom "visits" sorting option labels.
 */
add_filter('woocommerce_catalog_orderby', function ($options) {
    // Replace all default options with the specific 4 requested by the user
    return array(
        'date' => __('Newest', '_wt'),
        'price' => __('Price: Low-High', '_wt'),
        'price-desc' => __('Price: High-Low', '_wt'),
        'visits' => __('Most Popular', '_wt'),
    );
});

/**
 * Handle the custom "visits" sorting logic.
 */
add_filter('woocommerce_get_catalog_ordering_args', function ($args, $orderby, $order) {
    if ('visits' === $orderby) {
        $args['meta_key'] = '_product_views_count';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'DESC';
    }
    return $args;
}, 10, 3);


/**
 * ============================================================
 * SISTEMA DE LOGOUT, REGISTRO Y VERFICACION POR EMAIL - Heartmade
 * ============================================================
 */

/**
 * Redirige a la home después de logout
 */

// Redirigir al home después de login si no se especifica redirect_to
add_filter('login_redirect', function ($redirect_to, $request, $user) {
    if (empty($redirect_to) || strpos($redirect_to, 'wp-admin') !== false) {
        return home_url('/');
    }
    return $redirect_to;
}, 10, 3);


// Redirigir usuarios deslogueados que visitan /my-account/ a la home
add_action('template_redirect', function () {
    if (!is_user_logged_in() && function_exists('wc_get_page_permalink')) {
        $myaccount_url = wc_get_page_permalink('myaccount');
        $current_url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        // Normalizar URLs para comparar solo la ruta
        $myaccount_path = wp_parse_url($myaccount_url, PHP_URL_PATH);
        $current_path = wp_parse_url($current_url, PHP_URL_PATH);
        if (rtrim($current_path, '/') === rtrim($myaccount_path, '/')) {
            wp_safe_redirect(home_url('/'));
            exit;
        }
    }
});


/**
 * Renderiza el formulario de login personalizado con Tailwind
 * @param string $redirect URL de redirección tras login exitoso
 */
function render_luxe_login_form($redirect = '')
{
    $target_redirect = '';
    if (!empty($_REQUEST['redirect_to'])) {
        $target_redirect = esc_url_raw(wp_unslash($_REQUEST['redirect_to']));
    } elseif (!empty($redirect) && $redirect !== '/' && $redirect !== home_url() && $redirect !== home_url('/')) {
        $target_redirect = $redirect;
    } else {
        $referer = wp_get_referer();
        if ($referer && strpos($referer, '/login') === false && strpos($referer, '/register') === false && strpos($referer, '/verify-email') === false) {
            $target_redirect = $referer;
        }
    }

    $redirect = $target_redirect ? wp_validate_redirect($target_redirect, home_url('/')) : home_url('/');

    // Procesar login si se envió el formulario
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['luxe_login_submit'])) {
        if (!empty($_POST['redirect_to'])) {
            $redirect = wp_validate_redirect(esc_url_raw(wp_unslash($_POST['redirect_to'])), $redirect);
        }
        handle_luxe_login($redirect);
        return; // No renderizar formulario si ya se procesó
    }

    // Si ya está logueado, mostrar mensaje alternativo
    if (is_user_logged_in()) {
        $current_user = wp_get_current_user();
        ?>
        <div
            class="bg-white dark:bg-slate-900 p-8 rounded-xl shadow-xl border border-slate-100 dark:border-slate-800 text-center">
            <?php echo wt_get_icon('check_circle', 'text-4xl text-primary mb-4'); ?>
            <h2 class="text-2xl font-black text-slate-900 dark:text-white mb-2">
                <?php printf(esc_html__('¡Bienvenido, %s!', '_wt'), esc_html($current_user->display_name)); ?>
            </h2>
            <p class="text-slate-500 dark:text-slate-400 mb-6"><?php esc_html_e('Ya has iniciado sesión en Heartmade', '_wt'); ?></p>
            <a href="<?php echo esc_url(wp_logout_url($redirect)); ?>"
                class="inline-flex items-center gap-2 px-6 py-3 bg-primary hover:bg-primary/90 text-white font-bold rounded-lg transition-all shadow-lg shadow-primary/20">
                <?php echo wt_get_icon('logout', ''); ?>
                <?php esc_html_e('Cerrar sesión', '_wt'); ?>
            </a>
        </div>
        <?php
        return;
    }

    // Obtener errores de la URL
    $login_error = isset($_GET['login_error']) ? sanitize_text_field($_GET['login_error']) : '';
    $verified_success = isset($_GET['verified']) && $_GET['verified'] === 'success';
    $error_message = '';

    switch ($login_error) {
        case 'empty':
            $error_message = 'Por favor completa todos los campos';
            break;
        case 'invalid':
            $error_message = 'Usuario o contraseña incorrectos';
            break;
        case 'disabled':
            $error_message = 'Esta cuenta está desactivada';
            break;
        case 'email_not_verified':
            $error_message = 'Tu correo electrónico aún no ha sido verificado. Revisa tu bandeja de entrada.';
            break;
        default:
            $error_message = '';
    }
    ?>

    <div class="w-full max-w-md">
        <div
            class="bg-white dark:bg-slate-900 p-8 rounded-xl shadow-xl shadow-slate-200/50 dark:shadow-none border border-slate-100 dark:border-slate-800">
            <!-- 👇 Mensaje de éxito por verificación (antes del formulario) 👇 -->
            <?php if ($verified_success): ?>
                <div
                    class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg flex items-start gap-3">
                    <?php echo wt_get_icon('check_circle', 'text-green-500 flex-shrink-0 mt-0.5'); ?>
                    <div>
                        <p class="text-sm font-semibold text-green-700 dark:text-green-400">
                            <?php esc_html_e('¡Email verificado exitosamente!', '_wt'); ?>
                        </p>
                        <p class="text-sm text-green-600 dark:text-green-500 mt-1">
                            <?php esc_html_e('Bienvenido a Heartmade. Por favor inicia sesión con tu cuenta.', '_wt'); ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
            <!-- 👆 FIN MENSAJE DE ÉXITO 👆 -->
            <!-- Texto de bienvenida -->
            <div class="mb-8 text-center">
                <h1 class="text-3xl font-black text-slate-900 dark:text-white mb-2">
                    <?php esc_html_e('Iniciar sesión', '_wt'); ?>
                </h1>
                <p class="text-slate-500 dark:text-slate-400">
                    <?php esc_html_e('Bienvenido de nuevo a Heartmade e-commerce', '_wt'); ?>
                </p>
            </div>
            <!-- Mensaje de error -->
            <?php if ($error_message): ?>
                <div
                    class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg flex items-start gap-3">
                    <?php echo wt_get_icon('error', 'text-red-500 flex-shrink-0 mt-0.5'); ?>
                    <p class="text-sm text-red-600 dark:text-red-400"><?php echo esc_html($error_message); ?></p>
                </div>
            <?php endif; ?>
            <form method="post" action="" class="space-y-6" id="luxe-login-form">
                <!-- Campo Email/Usuario -->
                <div class="space-y-2">
                    <label class="text-sm font-semibold text-slate-700 dark:text-slate-300 ml-1" for="luxe_user_login">
                        <?php esc_html_e('Usuario o correo electrónico', '_wt'); ?>
                    </label>
                    <input
                        class="w-full h-12 px-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all placeholder:text-slate-400 dark:placeholder:text-slate-500"
                        id="luxe_user_login" name="log" placeholder="<?php esc_attr_e('Ingresa tu usuario o correo', '_wt'); ?>"
                        type="text" value="<?php echo esc_attr(stripslashes($_POST['log'] ?? '')); ?>" required
                        autocomplete="username" />
                </div>
                <!-- Campo Contraseña -->
                <div class="space-y-2">
                    <div class="flex justify-between items-center">
                        <label class="text-sm font-semibold text-slate-700 dark:text-slate-300 ml-1" for="luxe_user_pass">
                            <?php esc_html_e('Contraseña', '_wt'); ?>
                        </label>
                        <a class="text-xs font-medium text-primary hover:underline"
                            href="<?php echo esc_url(wp_lostpassword_url()); ?>">
                            <?php esc_html_e('¿Olvidaste tu contraseña?', '_wt'); ?>
                        </a>
                    </div>
                    <div class="relative">
                        <input
                            class="w-full h-12 px-4 pr-12 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all placeholder:text-slate-400 dark:placeholder:text-slate-500"
                            id="luxe_user_pass" name="pwd"
                            placeholder="<?php esc_attr_e('Ingresa tu contraseña', '_wt'); ?>" type="password" required
                            autocomplete="current-password" />
                        <button
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors"
                            type="button" id="toggle-password"
                            aria-label="<?php esc_attr_e('Mostrar/ocultar contraseña', '_wt'); ?>">
                            <?php echo wt_get_icon('visibility', 'text-xl'); ?>
                        </button>
                    </div>
                </div>
                <!-- Recordarme + Submit -->
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="rememberme" value="forever"
                            class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/20 dark:bg-slate-800 dark:border-slate-600" />
                        <span
                            class="text-sm text-slate-600 dark:text-slate-400"><?php esc_html_e('Recordarme', '_wt'); ?></span>
                    </label>
                </div>
                <!-- Campos ocultos + seguridad -->
                <input type="hidden" name="redirect_to" value="<?php echo esc_attr($redirect); ?>">
                <input type="hidden" name="luxe_login_submit" value="1">
                <?php wp_nonce_field('luxe_login_action', 'luxe_login_nonce'); ?>
                <!-- Botón Iniciar sesión -->
                <button
                    class="w-full h-12 bg-primary hover:bg-primary/90 text-white font-bold rounded-lg shadow-lg shadow-primary/20 transition-all flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                    type="submit" id="luxe-login-submit" name="luxe_login">
                    <?php echo wt_get_icon('login', ''); ?>
                    <?php esc_html_e('Iniciar sesión', '_wt'); ?>
                </button>
                
                <?php if (class_exists('NextendSocialLogin')): 
                    $google_login_url = site_url('wp-login.php?loginSocial=google');
                    if (!empty($redirect)) {
                        $google_login_url = add_query_arg('redirect', urlencode($redirect), $google_login_url);
                    }
                ?>
                    <div class="relative flex py-2 items-center">
                        <div class="flex-grow border-t border-slate-200 dark:border-slate-700"></div>
                        <span class="flex-shrink-0 mx-4 text-slate-400 text-sm">O continúa con</span>
                        <div class="flex-grow border-t border-slate-200 dark:border-slate-700"></div>
                    </div>
                    <div class="nextend-custom-login-wrapper">
                        <a href="<?php echo esc_url($google_login_url); ?>" class="flex items-center justify-center px-4 py-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors w-full h-12 shadow-sm text-slate-700 dark:text-slate-200 font-semibold text-sm">
                            <svg class="w-5 h-5 mr-3" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4" />
                                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853" />
                                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05" />
                                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 12-4.53z" fill="#EA4335" />
                            </svg>
                            Continuar con Google
                        </a>
                    </div>

                <?php endif; ?>
            </form>
        </div>
        <!-- Footer Link -->
        <div class="mt-10 text-center">
            <p class="text-slate-600 dark:text-slate-400 text-sm">
                <?php esc_html_e('¿No tienes una cuenta?', '_wt'); ?>
                <a class="text-primary font-bold hover:underline ml-1" href="<?php echo esc_url(wp_registration_url()); ?>">
                    <?php esc_html_e('Crear cuenta', '_wt'); ?>
                </a>
            </p>
        </div>
        <!-- Mensajes adicionales -->
        <div
            class="mt-8 flex justify-center gap-8 text-[10px] uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 font-bold">
            <span><?php esc_html_e('Envío gratis', '_wt'); ?></span>
            <span class="w-1 h-1 bg-slate-300 dark:bg-slate-700 rounded-full self-center"></span>
            <span><?php esc_html_e('Pagos seguros', '_wt'); ?></span>
        </div>
    </div>

    <!-- JS para toggle de contraseña -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('toggle-password');
            const passwordInput = document.getElementById('luxe_user_pass');
            const toggleIcon = document.getElementById('toggle-password-icon');

            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function () {
                    const type = passwordInput.type === 'password' ? 'text' : 'password';
                    passwordInput.type = type;
                    toggleIcon.textContent = type === 'password' ? 'visibility' : 'visibility_off';
                });
            }

            // Loading state en el botón de submit
            const form = document.getElementById('luxe-login-form');
            const submitBtn = document.getElementById('luxe-login-submit');

            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<?php echo wt_get_icon('progress_activity', 'animate-spin'); ?> Signing in...';
                });
            }
        });
    </script>
    <?php
}

/**
 * Procesa el login personalizado con validación y seguridad
 */
function handle_luxe_login($redirect)
{
    // Obtener la URL actual sin el parámetro de error de forma segura
    $current_url = home_url( $_SERVER['REQUEST_URI'] ?? '' );
    $error_redirect = remove_query_arg( 'login_error', $current_url );

    // 1. Verificar nonce de seguridad
    if (!isset($_POST['luxe_login_nonce']) || !wp_verify_nonce($_POST['luxe_login_nonce'], 'luxe_login_action')) {
        wp_safe_redirect(add_query_arg('login_error', 'invalid', $error_redirect));
        exit;
    }

    // 2. Sanitizar inputs
    $username = sanitize_user($_POST['log'] ?? '', true);
    $password = $_POST['pwd'] ?? '';
    $remember = !empty($_POST['rememberme']);

    // 3. Validar campos requeridos
    if (empty($username) || empty($password)) {
        wp_safe_redirect(add_query_arg('login_error', 'empty', $error_redirect));
        exit;
    }

    // 4. Intentar autenticar
    $creds = [
        'user_login' => $username,
        'user_password' => $password,
        'remember' => $remember,
    ];

    $user = wp_signon($creds, false);

    // 5. Manejar resultado
    if (is_wp_error($user)) {
        $error_code = $user->get_error_code();

        if ($error_code === 'email_not_verified') {
            wp_safe_redirect(add_query_arg('login_error', 'email_not_verified', $error_redirect));
            exit;
        }

        // Mapear errores de WordPress a nuestros códigos
        $error_map = [
            'invalid_username' => 'invalid',
            'invalid_email' => 'invalid',
            'invalid_password' => 'invalid',
            'empty_username' => 'empty',
            'empty_password' => 'empty',
        ];

        $error_type = $error_map[$error_code] ?? 'invalid';
        wp_safe_redirect(add_query_arg('login_error', $error_type, $error_redirect));
        exit;
    }

    // 6. Login exitoso: redirigir
    // Si hay un redirect_to válido y es interno, usarlo
    if (!empty($_POST['redirect_to'])) {
        $redirect = wp_validate_redirect(esc_url_raw(wp_unslash($_POST['redirect_to'])), $redirect);
    }
    $safe_redirect = wp_validate_redirect($redirect, home_url('/'));
    wp_safe_redirect($safe_redirect);
    exit;
}

/**
 * Shortcode para usar el formulario en cualquier página
 * Uso: [luxe_login redirect="/mi-cuenta"]
 */
add_shortcode('luxe_login', function ($atts) {
    $atts = shortcode_atts(['redirect' => home_url()], $atts);

    // Buffer de salida para capturar el HTML
    ob_start();
    render_luxe_login_form($atts['redirect']);
    return ob_get_clean();
});



/**
 * Renderiza el formulario de registro personalizado con Tailwind
 * @param string $redirect URL de redirección tras registro exitoso
 */
function render_luxe_registration_form($redirect = '')
{
    $redirect = $redirect ?: wp_get_referer() ?: home_url();

    // Procesar registro si se envió el formulario
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['luxe_register_submit'])) {
        handle_luxe_registration($redirect);
        return;
    }

    // Si ya está logueado, mostrar mensaje alternativo
    if (is_user_logged_in()) {
        $current_user = wp_get_current_user();
        ?>
        <div
            class="bg-white dark:bg-slate-900 p-8 rounded-xl shadow-xl border border-slate-100 dark:border-slate-800 text-center">
            <?php echo wt_get_icon('check_circle', 'text-4xl text-primary mb-4'); ?>
            <h2 class="text-2xl font-black text-slate-900 dark:text-white mb-2">
                <?php printf(esc_html__('¡Hola, %s!', '_wt'), esc_html($current_user->display_name)); ?>
            </h2>
            <p class="text-slate-500 dark:text-slate-400 mb-6"><?php esc_html_e('Ya tienes una cuenta en Heartmade', '_wt'); ?></p>
            <a href="<?php echo esc_url(wp_logout_url($redirect)); ?>"
                class="inline-flex items-center gap-2 px-6 py-3 bg-primary hover:bg-primary/90 text-white font-bold rounded-lg transition-all shadow-lg shadow-primary/20">
                <?php echo wt_get_icon('logout', ''); ?>
                <?php esc_html_e('Cerrar sesión', '_wt'); ?>
            </a>
        </div>
        <?php
        return;
    }

    // Obtener errores y valores previos
    $errors = isset($_GET['register_error']) ? explode(',', sanitize_text_field($_GET['register_error'])) : [];
    $error_messages = [
        'empty_name' => __('Por favor ingresa tu nombre completo', '_wt'),
        'empty_email' => __('Por favor ingresa tu correo electrónico', '_wt'),
        'invalid_email' => __('El correo electrónico no es válido', '_wt'),
        'email_exists' => __('Este correo ya está registrado', '_wt'),
        'empty_password' => __('Por favor ingresa una contraseña', '_wt'),
        'password_mismatch' => __('Las contraseñas no coinciden', '_wt'),
        'password_weak' => __('La contraseña es muy débil. Usa al menos 8 caracteres', '_wt'),
        'terms_required' => __('Debes aceptar los términos y condiciones', '_wt'),
        'registration_disabled' => __('El registro de nuevos usuarios está desactivado', '_wt'),
        'unknown' => __('Ocurrió un error al crear tu cuenta', '_wt'),
    ];

    $prev_name = isset($_POST['full_name']) ? stripslashes($_POST['full_name']) : '';
    $prev_email = isset($_POST['user_email']) ? stripslashes($_POST['user_email']) : '';
    ?>

    <div class="w-full max-w-lg">
        <div
            class="bg-white dark:bg-slate-900 shadow-xl shadow-slate-200/50 dark:shadow-none rounded-xl overflow-hidden border border-slate-100 dark:border-slate-800">
            <div class="p-8 sm:p-12">

                <!-- Header -->
                <div class="text-center mb-10">
                    <h2 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight mb-2">
                        <?php esc_html_e('Crear una cuenta', '_wt'); ?>
                    </h2>
                    <p class="text-slate-500 dark:text-slate-400 text-base">
                        <?php esc_html_e('Únete a la comunidad Heartmade y disfruta de una experiencia personalizada.', '_wt'); ?>
                    </p>
                </div>

                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="mb-6 space-y-2">
                        <?php foreach ($errors as $error):
                            $msg = $error_messages[$error] ?? $error_messages['unknown'];
                            ?>
                            <div
                                class="p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg flex items-start gap-3">
                                <?php echo wt_get_icon('error', 'text-red-500 flex-shrink-0 mt-0.5'); ?>
                                <p class="text-sm text-red-600 dark:text-red-400"><?php echo esc_html($msg); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Registration Form -->
                <form method="post" action="" class="space-y-6" id="luxe-register-form">

                    <!-- Full Name -->
                    <div class="space-y-1">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300" for="luxe_full_name">
                            <?php esc_html_e('Nombre completo', '_wt'); ?>
                        </label>
                        <div class="relative">
                            <input
                                class="block w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                                id="luxe_full_name" name="full_name"
                                placeholder="<?php esc_attr_e('Ingresa tu nombre completo', '_wt'); ?>" type="text"
                                value="<?php echo esc_attr($prev_name); ?>" required autocomplete="name" />
                        </div>
                    </div>

                    <!-- Email Address -->
                    <div class="space-y-1">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300" for="luxe_user_email">
                            <?php esc_html_e('Correo electrónico', '_wt'); ?>
                        </label>
                        <div class="relative">
                            <input
                                class="block w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                                id="luxe_user_email" name="user_email"
                                placeholder="<?php esc_attr_e('nombre@ejemplo.com', '_wt'); ?>" type="email"
                                value="<?php echo esc_attr($prev_email); ?>" required autocomplete="email" />
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="space-y-1">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300" for="luxe_user_pass">
                            <?php esc_html_e('Contraseña', '_wt'); ?>
                        </label>
                        <div class="relative">
                            <input
                                class="block w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                                id="luxe_user_pass" name="user_pass"
                                placeholder="<?php esc_attr_e('Mínimo 8 caracteres', '_wt'); ?>" type="password" required
                                autocomplete="new-password" minlength="8" />
                            <button
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors"
                                type="button" id="toggle-password">
                                <?php echo wt_get_icon('visibility', 'text-[20px]'); ?>
                            </button>
                        </div>
                        <!-- Password strength indicator (opcional) -->
                        <div id="password-strength" class="hidden mt-1 text-xs"></div>
                    </div>

                    <!-- Confirm Password -->
                    <div class="space-y-1">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300"
                            for="luxe_confirm_pass">
                            <?php esc_html_e('Confirmar contraseña', '_wt'); ?>
                        </label>
                        <div class="relative">
                            <input
                                class="block w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                                id="luxe_confirm_pass" name="confirm_pass"
                                placeholder="<?php esc_attr_e('Vuelve a escribir tu contraseña', '_wt'); ?>" type="password" required
                                autocomplete="new-password" />
                        </div>
                    </div>

                    <!-- Terms of Service -->
                    <div class="flex items-start">
                        <div class="flex items-center h-5">
                            <input
                                class="h-4 w-4 text-primary focus:ring-primary border-slate-300 dark:border-slate-700 rounded"
                                id="luxe_terms" name="terms" type="checkbox" required oninvalid="this.setCustomValidity('<?php esc_attr_e('Por favor, marca esta casilla para continuar.', '_wt'); ?>')" oninput="this.setCustomValidity('')" />
                        </div>
                        <div class="ml-3 text-xs">
                            <label class="text-slate-500 dark:text-slate-400" for="luxe_terms">
                                <?php esc_html_e('Al crear una cuenta, aceptas nuestros', '_wt'); ?>
                                <a class="text-primary font-medium hover:underline"
                                    href="<?php echo esc_url(get_privacy_policy_url() ?: '#'); ?>" target="_blank">
                                    <?php esc_html_e('Términos y condiciones', '_wt'); ?>
                                </a>
                                <?php esc_html_e('y la', '_wt'); ?>
                                <a class="text-primary font-medium hover:underline"
                                    href="<?php echo esc_url(get_privacy_policy_url() ?: '#'); ?>" target="_blank">
                                    <?php esc_html_e('Política de privacidad', '_wt'); ?>
                                </a>.
                            </label>
                        </div>
                    </div>

                    <!-- Hidden Fields + Security -->
                    <input type="hidden" name="redirect_to" value="<?php echo esc_attr($redirect); ?>">
                    <input type="hidden" name="luxe_register_submit" value="1">
                    <?php wp_nonce_field('luxe_register_action', 'luxe_register_nonce'); ?>

                    <!-- Submit Button -->
                    <div>
                        <button
                            class="w-full flex justify-center items-center px-4 py-4 border border-transparent rounded-lg shadow-sm text-base font-bold text-white bg-primary hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-all transform active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed"
                            type="submit" id="luxe-register-submit">
                            <?php esc_html_e('Crear cuenta', '_wt'); ?>
                        </button>
                    </div>
                </form>

                <?php if (class_exists('NextendSocialLogin')): ?>
                    <div class="nextend-custom-login-wrapper mt-6">
                        <a href="<?php echo esc_url(site_url('wp-login.php?loginSocial=google')); ?>" class="flex items-center justify-center px-4 py-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors w-full h-12 shadow-sm text-slate-700 dark:text-slate-200 font-semibold text-sm">
                            <svg class="w-5 h-5 mr-3" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4" />
                                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853" />
                                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05" />
                                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 12-4.53z" fill="#EA4335" />
                            </svg>
                            Continuar con Google
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Footer Link -->
                <div class="mt-10 text-center">
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        <?php esc_html_e('¿Ya tienes una cuenta?', '_wt'); ?>
                        <a class="font-bold text-primary hover:text-primary/80 transition-colors ml-1"
                            href="<?php echo esc_url(wp_login_url($redirect)); ?>">
                            <?php esc_html_e('Iniciar sesión', '_wt'); ?>
                        </a>
                    </p>
                </div>

            </div>
        </div>

        <!-- Footer Info -->
        <div class="mt-8 text-center">
            <p class="text-xs text-slate-400 dark:text-slate-600">
                © <?php echo date('Y'); ?> Heartmade Global. <?php esc_html_e('Todos los derechos reservados.', '_wt'); ?>
            </p>
        </div>
    </div>

    <!-- JS para toggle de contraseña y validación -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Toggle password visibility
            const toggleBtn = document.getElementById('toggle-password');
            const passwordInput = document.getElementById('luxe_user_pass');
            const toggleIcon = document.getElementById('toggle-password-icon');

            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function () {
                    const type = passwordInput.type === 'password' ? 'text' : 'password';
                    passwordInput.type = type;
                    toggleIcon.textContent = type === 'password' ? 'visibility' : 'visibility_off';
                });
            }

            // Validación: confirmar contraseña
            const form = document.getElementById('luxe-register-form');
            const pass = document.getElementById('luxe_user_pass');
            const confirm = document.getElementById('luxe_confirm_pass');
            const submitBtn = document.getElementById('luxe-register-submit');

            if (form && pass && confirm) {
                form.addEventListener('submit', function (e) {
                    if (pass.value !== confirm.value) {
                        e.preventDefault();
                        if (typeof toastr !== 'undefined') {
                            toastr.error('<?php echo esc_js(__('Las contraseñas no coinciden', '_wt')); ?>');
                        }
                        confirm.focus();
                        confirm.classList.add('border-red-500');
                        setTimeout(() => confirm.classList.remove('border-red-500'), 2000);
                        return false;
                    }

                    // Loading state
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<?php echo wt_get_icon('progress_activity', 'animate-spin mr-2'); ?> <?php echo esc_js(__('Creando cuenta...', '_wt')); ?>';
                });
            }

            // Validación en tiempo real: confirmar contraseña
            if (confirm && pass) {
                confirm.addEventListener('input', function () {
                    if (confirm.value && pass.value !== confirm.value) {
                        confirm.classList.add('border-red-500');
                    } else {
                        confirm.classList.remove('border-red-500');
                    }
                });
            }
        });
    </script>
    <?php
}

/**
 * Procesa el registro personalizado con validación y seguridad y enviar email de verificación
 */
function handle_luxe_registration($redirect)
{
    // 1. Verificar nonce
    if (!isset($_POST['luxe_register_nonce']) || !wp_verify_nonce($_POST['luxe_register_nonce'], 'luxe_register_action')) {
        wp_safe_redirect(add_query_arg('register_error', 'unknown', $redirect));
        exit;
    }

    // 2. Verificar si el registro está habilitado
    if (!get_option('users_can_register')) {
        wp_safe_redirect(add_query_arg('register_error', 'registration_disabled', $redirect));
        exit;
    }

    // 3. Sanitizar y validar inputs
    $full_name = sanitize_text_field($_POST['full_name'] ?? '');
    $user_email = sanitize_email($_POST['user_email'] ?? '');
    $user_pass = $_POST['user_pass'] ?? '';
    $confirm_pass = $_POST['confirm_pass'] ?? '';
    $terms = isset($_POST['terms']);

    $errors = [];

    // Validar nombre
    if (empty($full_name)) {
        $errors[] = 'empty_name';
    }

    // Validar email
    if (empty($user_email)) {
        $errors[] = 'empty_email';
    } elseif (!is_email($user_email)) {
        $errors[] = 'invalid_email';
    } elseif (email_exists($user_email)) {
        $errors[] = 'email_exists';
    }

    // Validar contraseña
    if (empty($user_pass)) {
        $errors[] = 'empty_password';
    } elseif (strlen($user_pass) < 8) {
        $errors[] = 'password_weak';
    } elseif ($user_pass !== $confirm_pass) {
        $errors[] = 'password_mismatch';
    }

    // Validar términos
    if (!$terms) {
        $errors[] = 'terms_required';
    }

    // Si hay errores, redirigir con mensajes
    if (!empty($errors)) {
        $error_query = implode(',', array_unique($errors));
        wp_safe_redirect(add_query_arg('register_error', $error_query, $redirect));
        exit;
    }

    // 4. Crear usuario (pero NO loguear automáticamente)
    $username_base = sanitize_user(current(explode('@', $user_email)), true);
    $username = $username_base;
    $counter = 1;

    while (username_exists($username)) {
        $username = $username_base . $counter;
        $counter++;
    }

    $user_id = wp_create_user($username, $user_pass, $user_email);

    if (is_wp_error($user_id)) {
        wp_safe_redirect(add_query_arg('register_error', 'unknown', $redirect));
        exit;
    }

    // 5. Actualizar datos del usuario
    $name_parts = explode(' ', trim($full_name), 2);
    wp_update_user([
        'ID' => $user_id,
        'first_name' => $name_parts[0] ?? '',
        'last_name' => $name_parts[1] ?? '',
        'display_name' => $full_name,
    ]);

    // 6. Generar token y enviar email de verificación
    $token = luxe_generate_verification_token($user_id);
    luxe_send_verification_email($user_id, $token);

    // 7. Redirigir a página de "verifica tu email" (NO loguear automáticamente)
    $verification_page = home_url('/verify-email?pending=' . $user_id);
    wp_safe_redirect($verification_page);
    exit;
}

/**
 * Shortcode para usar el formulario de registro en cualquier página
 * Uso: [luxe_register redirect="/mi-cuenta"]
 */
add_shortcode('luxe_register', function ($atts) {
    $atts = shortcode_atts(['redirect' => home_url()], $atts);

    ob_start();
    render_luxe_registration_form($atts['redirect']);
    return ob_get_clean();
});

/**
 * Conectar botones de registro social con Nextend
 * (Reutiliza la misma lógica del login)
 */
add_action('wp_footer', function () {
    if (!class_exists('NextendSocialLogin'))
        return;

    $login_url = wp_login_url();
    $google_url = add_query_arg('loginSocial', 'google', $login_url);
    $facebook_url = add_query_arg('loginSocial', 'facebook', $login_url);

    $google_config = get_option('nextend_social_login_google');
    $facebook_config = get_option('nextend_social_login_facebook');

    $google_enabled = !empty($google_config['clientId']) && !empty($google_config['clientSecret']);
    $facebook_enabled = !empty($facebook_config['appId']) && !empty($facebook_config['appSecret']);

    if (!$google_enabled && !$facebook_enabled)
        return;
    ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Google Register
            const googleBtn = document.getElementById('google-register-btn');
            if (googleBtn && <?php echo $google_enabled ? 'true' : 'false'; ?>) {
                googleBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    // Nextend maneja registro/login con el mismo endpoint
                    window.location.href = '<?php echo esc_js($google_url); ?>';
                });
                googleBtn.disabled = false;
                googleBtn.style.cursor = 'pointer';
                googleBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }

            // Facebook Register
            const facebookBtn = document.getElementById('facebook-register-btn');
            if (facebookBtn && <?php echo $facebook_enabled ? 'true' : 'false'; ?>) {
                facebookBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    window.location.href = '<?php echo esc_js($facebook_url); ?>';
                });
                facebookBtn.disabled = false;
                facebookBtn.style.cursor = 'pointer';
                facebookBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        });
    </script>
    <?php
});


/**
 * Redirigir registro nativo de WordPress a tu página personalizada
 */
add_action('login_init', function () {
    // Solo si estamos en la acción de registro
    if (isset($_GET['action']) && $_GET['action'] === 'register') {

        // URL de tu página de registro personalizada
        $custom_register_url = home_url('/register'); // Cambia '/register' si tu slug es diferente

        // Redirigir
        wp_safe_redirect($custom_register_url);
        exit;
    }
});


/**
 * ============================================
 * SISTEMA DE VERIFICACIÓN REGISTRO USUARIO POR EMAIL - Heartmade
 * ============================================
 */

/**
 * Generar token de verificación único
 */
function luxe_generate_verification_token($user_id)
{
    $token = wp_generate_password(32, false);
    $expires = time() + (24 * HOUR_IN_SECONDS); // 24 horas

    update_user_meta($user_id, '_luxe_verification_token', hash('sha256', $token));
    update_user_meta($user_id, '_luxe_verification_expires', $expires);
    update_user_meta($user_id, '_luxe_email_verified', '0');

    return $token;
}

/**
 * Enviar email de verificación
 */
function luxe_send_verification_email($user_id, $token)
{
    $user = get_user_by('ID', $user_id);

    if (!$user)
        return false;

    // URL de verificación que redirige al login personalizado tras verificar
    $verification_url = add_query_arg([
        'luxe_verify' => $token,
        'user_id' => $user_id,
        'redirect_to' => home_url('/login')
    ], home_url('/verify-email'));

    // Asunto y mensaje
    $subject = sprintf(__('Verifica tu email - %s', '_wt'), get_bloginfo('name'));

    $message = sprintf(
        __("
    <h2>¡Bienvenido a %s!</h2>
    <p>Gracias por registrarte. Para activar tu cuenta, por favor verifica tu correo electrónico.</p>
    <p>Haz clic en el siguiente botón para verificar:</p>
    <p style='text-align: center; margin: 30px 0;'>
        <a href='%s' style='background-color: #d23435; color: #ffffff; padding: 12px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;'>
            Verificar Email
        </a>
    </p>
    <p>O copia y pega este enlace en tu navegador:</p>
    <p style='word-break: break-all; color: #666;'>%s</p>
    <p>Este enlace expira en 24 horas.</p>
    <p>Si no creaste esta cuenta, simplemente ignora este email.</p>
    <hr>
    <p style='color: #999; font-size: 12px;'>© %s Heartmade. Todos los derechos reservados.</p>
    ", '_wt'),
        get_bloginfo('name'),
        esc_url($verification_url),
        esc_url($verification_url),
        date('Y')
    );

    // Headers para HTML
    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
    ];

    // Enviar email
    $sent = wp_mail($user->user_email, $subject, $message, $headers);

    // Log para debug (opcional)
    if (!$sent) {
        error_log('[Heartmade] Email de verificación fallido para user_id: ' . $user_id);
    }

    return $sent;
}


/**
 * Procesar verificación de email
 */
add_action('template_redirect', function () {
    // Solo si estamos en la página de verificación
    if (isset($_GET['luxe_verify']) && isset($_GET['user_id'])) {

        $token = sanitize_text_field($_GET['luxe_verify']);
        $user_id = intval($_GET['user_id']);

        $user = get_user_by('ID', $user_id);

        if (!$user) {
            wp_safe_redirect(add_query_arg('verify_status', 'invalid_user', home_url('/verify-email')));
            exit;
        }

        // Verificar token
        $stored_token = get_user_meta($user_id, '_luxe_verification_token', true);
        $expires = get_user_meta($user_id, '_luxe_verification_expires', true);
        $already_verified = get_user_meta($user_id, '_luxe_email_verified', true);

        // Ya verificado
        if ($already_verified === '1') {
            wp_safe_redirect(add_query_arg('verify_status', 'already_verified', home_url('/verify-email')));
            exit;
        }

        // Token expirado
        if ($expires && time() > $expires) {
            wp_safe_redirect(add_query_arg('verify_status', 'expired', home_url('/verify-email')));
            exit;
        }

        // Token inválido
        if (hash('sha256', $token) !== $stored_token) {
            wp_safe_redirect(add_query_arg('verify_status', 'invalid', home_url('/verify-email')));
            exit;
        }

        // ✅ Verificación exitosa
        if (hash('sha256', $token) === $stored_token) {
            update_user_meta($user_id, '_luxe_email_verified', '1');
            delete_user_meta($user_id, '_luxe_verification_token');
            delete_user_meta($user_id, '_luxe_verification_expires');
            // Redirigir al template de verificación con mensaje de éxito
            wp_safe_redirect(add_query_arg('verify_status', 'success', home_url('/verify-email')));
            exit;
        }

        update_user_meta($user_id, '_luxe_email_verified', '1');
        delete_user_meta($user_id, '_luxe_verification_token');
        delete_user_meta($user_id, '_luxe_verification_expires');

        // Opcional: Enviar email de bienvenida después de verificar
        // wp_new_user_notification($user_id, null, 'user');

        // Redirigir con estado de éxito
        wp_safe_redirect(add_query_arg('verify_status', 'success', home_url('/verify-email')));
        // wp_safe_redirect(add_query_arg('verify_status', 'success', home_url('/login')));
        exit;
    }
});

/**
 * Prevenir login si el email no está verificado
 */
add_filter('wp_authenticate_user', function ($user, $password) {
    if (is_wp_error($user)) {
        return $user;
    }

    $verified = get_user_meta($user->ID, '_luxe_email_verified', true);

    // Si no está verificado (y no es admin)
    if ($verified !== '1' && !in_array('administrator', $user->roles)) {
        return new WP_Error(
            'email_not_verified',
            __('Tu correo electrónico aún no ha sido verificado. Por favor revisa tu bandeja de entrada.', '_wt')
        );
    }

    return $user;
}, 10, 2);

/**
 * Shortcode para página de verificación
 * Uso: [luxe_verify_email]
 */
add_shortcode('luxe_verify_email', function () {
    ob_start();
    render_luxe_verify_email_page();
    return ob_get_clean();
});

/**
 * Renderizar página de verificación de email
 */
function render_luxe_verify_email_page()
{
    $status = isset($_GET['verify_status']) ? sanitize_text_field($_GET['verify_status']) : '';
    $pending_user = isset($_GET['pending']) ? intval($_GET['pending']) : 0;

    // Mensajes según el estado
    $messages = [
        'success' => [
            'type' => 'success',
            'icon' => 'check_circle',
            'title' => __('¡Email verificado!', '_wt'),
            'message' => __('Tu correo electrónico ha sido verificado exitosamente. Ahora puedes iniciar sesión.', '_wt'),
            'button' => __('Iniciar sesión', '_wt'),
            'button_url' => home_url('/login'),
        ],
        'already_verified' => [
            'type' => 'info',
            'icon' => 'info',
            'title' => __('Email ya verificado', '_wt'),
            'message' => __('Tu correo electrónico ya fue verificado previamente.', '_wt'),
            'button' => __('Iniciar sesión', '_wt'),
            'button_url' => home_url('/login'),
        ],
        'expired' => [
            'type' => 'warning',
            'icon' => 'schedule',
            'title' => __('Enlace expirado', '_wt'),
            'message' => __('El enlace de verificación ha expirado (24 horas). Solicita uno nuevo.', '_wt'),
            'button' => __('Reenviar email', '_wt'),
            'button_url' => home_url('/register'),
        ],
        'invalid' => [
            'type' => 'error',
            'icon' => 'error',
            'title' => __('Enlace inválido', '_wt'),
            'message' => __('El enlace de verificación no es válido.', '_wt'),
            'button' => __('Volver al registro', '_wt'),
            'button_url' => home_url('/register'),
        ],
        'invalid_user' => [
            'type' => 'error',
            'icon' => 'error',
            'title' => __('Usuario no encontrado', '_wt'),
            'message' => __('No se pudo encontrar el usuario.', '_wt'),
            'button' => __('Volver al inicio', '_wt'),
            'button_url' => home_url(),
        ],
        'pending' => [
            'type' => 'pending',
            'icon' => 'mail',
            'title' => __('Verifica tu email', '_wt'),
            'message' => __('Hemos enviado un email de verificación a tu correo. Por favor revisa tu bandeja de entrada (y spam).', '_wt'),
            'button' => __('Reenviar email', '_wt'),
            'button_url' => '#',
            'user_id' => $pending_user,
        ],
    ];

    $msg = $messages[$status] ?? $messages['pending'];

    // Colores por tipo
    $colors = [
        'success' => ['bg' => 'bg-green-50', 'border' => 'border-green-200', 'text' => 'text-green-700', 'icon' => 'text-green-500'],
        'info' => ['bg' => 'bg-blue-50', 'border' => 'border-blue-200', 'text' => 'text-blue-700', 'icon' => 'text-blue-500'],
        'warning' => ['bg' => 'bg-yellow-50', 'border' => 'border-yellow-200', 'text' => 'text-yellow-700', 'icon' => 'text-yellow-500'],
        'error' => ['bg' => 'bg-red-50', 'border' => 'border-red-200', 'text' => 'text-red-700', 'icon' => 'text-red-500'],
        'pending' => ['bg' => 'bg-blue-50', 'border' => 'border-blue-200', 'text' => 'text-blue-700', 'icon' => 'text-blue-500'],
    ];

    $color = $colors[$msg['type']] ?? $colors['pending'];
    ?>

    <div class="w-full max-w-md">
        <div
            class="bg-white dark:bg-slate-900 p-8 rounded-xl shadow-xl border border-slate-100 dark:border-slate-800 text-center">

            <!-- Icon -->
            <div class="mb-6">
                <?php echo wt_get_icon($msg['icon'], 'text-6xl ' . $color['icon']); ?>
            </div>

            <!-- Title -->
            <h2 class="text-2xl font-black text-slate-900 dark:text-white mb-3">
                <?php echo esc_html($msg['title']); ?>
            </h2>

            <!-- Message -->
            <p class="text-slate-600 dark:text-slate-400 mb-8">
                <?php echo esc_html($msg['message']); ?>
            </p>

            <!-- Button -->
            <?php if ($msg['type'] === 'pending' && $msg['user_id']): ?>
                <button
                    class="inline-flex items-center gap-2 px-6 py-3 bg-primary hover:bg-primary/90 text-white font-bold rounded-lg transition-all shadow-lg shadow-primary/20"
                    onclick="luxeResendVerification(<?php echo esc_attr($msg['user_id']); ?>)" id="resend-email-btn">
                    <?php echo wt_get_icon('send', ''); ?>
                    <?php echo esc_html($msg['button']); ?>
                </button>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-4" id="resend-message"></p>
            <?php else: ?>
                <a href="<?php echo esc_url($msg['button_url']); ?>"
                    class="inline-flex items-center gap-2 px-6 py-3 bg-primary hover:bg-primary/90 text-white font-bold rounded-lg transition-all shadow-lg shadow-primary/20">
                    <?php echo wt_get_icon($msg['type'] === 'success' ? 'login' : 'arrow_forward', ''); ?>
                    <?php echo esc_html($msg['button']); ?>
                </a>
            <?php endif; ?>

        </div>

        <!-- Additional Info -->
        <div class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
            <p><?php esc_html_e('¿No recibiste el email? Revisa tu carpeta de spam o solicita uno nuevo.', '_wt'); ?></p>
        </div>
    </div>

    <!-- Script para reenviar email -->
    <script>
        function luxeResendVerification(userId) {
            const btn = document.getElementById('resend-email-btn');
            const msg = document.getElementById('resend-message');

            if (!btn || btn.disabled) return;

            btn.disabled = true;
            btn.innerHTML = '<?php echo wt_get_icon('progress_activity', 'animate-spin'); ?> Enviando...';

            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'luxe_resend_verification',
                    user_id: userId,
                    nonce: '<?php echo wp_create_nonce('luxe_resend_verification'); ?>'
                })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (typeof toastr !== 'undefined') {
                            toastr.success(data.data.message);
                        } else {
                            msg.textContent = '✅ ' + data.data.message;
                            msg.className = 'text-xs text-green-600 dark:text-green-400 mt-4';
                        }
                    } else {
                        if (typeof toastr !== 'undefined') {
                            toastr.error(data.data.message);
                        } else {
                            msg.textContent = '❌ ' + data.data.message;
                            msg.className = 'text-xs text-red-600 dark:text-red-400 mt-4';
                        }
                    }
                    btn.disabled = false;
                    btn.innerHTML = '<?php echo wt_get_icon('send', ''); ?> <?php echo esc_js(__('Reenviar email', '_wt')); ?>';
                })
                .catch(error => {
                    if (typeof toastr !== 'undefined') {
                        toastr.error('<?php echo esc_js(__('Error de conexión', '_wt')); ?>');
                    } else {
                        msg.textContent = '❌ Error de conexión';
                        msg.className = 'text-xs text-red-600 dark:text-red-400 mt-4';
                    }
                    btn.disabled = false;
                });
        }
    </script>
    <?php
}

/**
 * AJAX: Reenviar email de verificación
 */

function wp_ajax_luxe_resend_verification()
{
    check_ajax_referer('luxe_resend_verification', 'nonce');
    $user_id = intval($_POST['user_id'] ?? 0);
    $user = get_user_by('ID', $user_id);
    if (!$user) {
        wp_send_json_error(['message' => __('Usuario no encontrado', '_wt')]);
    }
    // Verificar que no esté ya verificado
    $verified = get_user_meta($user_id, '_luxe_email_verified', true);
    if ($verified === '1') {
        wp_send_json_error(['message' => __('Email ya verificado', '_wt')]);
    }
    // Generar nuevo token y enviar email
    $token = luxe_generate_verification_token($user_id);
    $sent = luxe_send_verification_email($user_id, $token);
    if ($sent) {
        wp_send_json_success(['message' => __('Email reenviado. Revisa tu bandeja de entrada.', '_wt')]);
    } else {
        wp_send_json_error(['message' => __('Error al enviar el email. Intenta nuevamente.', '_wt')]);
    }
}
add_action('wp_ajax_luxe_resend_verification', 'wp_ajax_luxe_resend_verification');
add_action('wp_ajax_nopriv_luxe_resend_verification', 'wp_ajax_luxe_resend_verification');

















/*
 * Limitar registros por IP (anti-abuso)
 */
// En handle_luxe_registration(), al inicio:
// function check_registration_rate_limit() {
//     $ip = $_SERVER['REMOTE_ADDR'];
//     $transient_key = 'reg_limit_' . md5($ip);
//     $attempts = get_transient($transient_key) ?: 0;

//     if ($attempts >= 3) { // Máximo 3 registros por hora por IP
//         return false;
//     }

//     set_transient($transient_key, $attempts + 1, HOUR_IN_SECONDS);
//     return true;
// }

// Usar en la función:
// if (!check_registration_rate_limit()) {
//     wp_safe_redirect(add_query_arg('register_error', 'rate_limit', $redirect));
//     exit;
// }


/**
 * SISTEMA DE AVATAR PERSONALIZADO - Heartmade
 */

// 1. AJAX Handler para subir el avatar
function wp_ajax_wt_update_avatar()
{
    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => __('No autorizado', '_wt')]);
    }

    check_ajax_referer('wt-avatar-nonce', 'nonce');

    if (!isset($_FILES['avatar'])) {
        wp_send_json_error(['message' => __('No se detectó el archivo', '_wt')]);
    }

    require_once(ABSPATH . 'wp-admin/includes/image.php');
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/media.php');

    // Subir el archivo como attachment
    $attachment_id = media_handle_upload('avatar', 0);

    if (is_wp_error($attachment_id)) {
        wp_send_json_error(['message' => $attachment_id->get_error_message()]);
    }

    // Guardar el ID del attachment en el user meta
    update_user_meta(get_current_user_id(), '_wt_custom_avatar_id', $attachment_id);

    wp_send_json_success([
        'message' => __('Foto de perfil actualizada correctamente.', '_wt'),
        'url' => wp_get_attachment_image_url($attachment_id, 'thumbnail')
    ]);
}
add_action('wp_ajax_wt_update_avatar', 'wp_ajax_wt_update_avatar');

// 2. Filtrar el avatar para mostrar el personalizado
add_filter('get_avatar_data', function ($args, $id_or_email) {
    $user_id = 0;
    if (is_numeric($id_or_email)) {
        $user_id = (int) $id_or_email;
    } elseif (is_string($id_or_email) && ($user = get_user_by('email', $id_or_email))) {
        $user_id = $user->ID;
    } elseif ($id_or_email instanceof WP_User) {
        $user_id = $id_or_email->ID;
    } elseif ($id_or_email instanceof WP_Post) {
        $user_id = (int) $id_or_email->post_author;
    } elseif ($id_or_email instanceof WP_Comment) {
        $user_id = (int) $id_or_email->user_id;
    }

    if ($user_id) {
        $custom_avatar_id = get_user_meta($user_id, '_wt_custom_avatar_id', true);
        if ($custom_avatar_id) {
            $avatar_url = wp_get_attachment_image_url($custom_avatar_id, 'full');
            if ($avatar_url) {
                $args['url'] = $avatar_url;
            }
        }
    }

    return $args;
}, 10, 2);
/**
 * Custom WooCommerce Checkout Field Styles
 * Applies Tailwind CSS classes while avoiding duplication.
 */
add_filter('woocommerce_form_field_args', function ($args, $key, $value) {
    // Add custom classes to the field wrapper
    if (!isset($args['class'])) {
        $args['class'] = array();
    }
    if (!in_array('mb-4', $args['class'])) {
        $args['class'][] = 'mb-4';
    }

    // Add custom classes to the label
    if (!isset($args['label_class'])) {
        $args['label_class'] = array();
    }
    if (!in_array('text-sm', $args['label_class'])) {
        $args['label_class'] = array(); // Clear and reset for exact match
        $args['label_class'][] = 'block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1';
    }

    // Define unique styling classes for inputs matching mockup
    $input_classes = array('block', 'w-full', 'px-4', 'py-3', 'rounded-lg', 'border', 'border-slate-200', 'dark:border-slate-700', 'dark:bg-slate-800', 'text-slate-900', 'dark:text-slate-100', 'focus:ring-primary', 'focus:border-primary');

    if (!isset($args['input_class'])) {
        $args['input_class'] = array();
    }

    // Only add classes that aren't already present
    foreach ($input_classes as $class) {
        if (!in_array($class, $args['input_class'])) {
            $args['input_class'][] = $class;
        }
    }

    return $args;
}, 20, 3);

/**
 * Force Classic Checkout instead of Blocks
 * This allows the theme template overrides to work.
 */
add_filter('the_content', function ($content) {
    if (is_checkout() && !is_wc_endpoint_url('order-received') && !is_wc_endpoint_url('order-pay')) {
        // If the content contains the checkout block, replace it with the shortcode
        if (strpos($content, 'wp:woocommerce/checkout') !== false) {
            return '[woocommerce_checkout]';
        }
    }
    return $content;
}, 5);

/**
 * Clean up shipping display in checkout
 */
add_filter('woocommerce_shipping_package_name', function ($name, $i, $package) {
    return __('Envío', 'woocommerce');
}, 10, 3);

add_filter('woocommerce_shipping_no_methods_message', function ($message) {
    $city = WC()->customer->get_shipping_city();
    if ($city) {
        return sprintf(esc_html__('Calculando para %s...', '_wt'), $city);
    }
    return $message;
});
/**
 * Force redirect to the current product page after adding to cart
 * This prevents the browser from resubmitting the form POST data upon refresh (F5).
 */
function wt_redirect_after_add_to_cart($url)
{
    if (wp_doing_ajax()) {
        return $url;
    }
    if (empty($url) && isset($_POST['add-to-cart'])) {
        return wp_get_referer() ? remove_query_arg('add-to-cart', wp_get_referer()) : get_permalink(absint($_POST['add-to-cart']));
    }
    return $url;
}
add_filter('woocommerce_add_to_cart_redirect', 'wt_redirect_after_add_to_cart', 99);

/**
 * Handle custom AJAX add to cart for single product pages
 */
function wt_ajax_add_to_cart()
{
    if ( ! is_user_logged_in() ) {
        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $product_url = $product_id ? get_permalink( $product_id ) : wp_get_referer();
        if ( ! $product_url ) {
            $product_url = home_url('/');
        }
        $login_url = add_query_arg( 'redirect_to', urlencode( $product_url ), home_url('/login/') );
        wp_send_json( array(
            'error' => true,
            'product_url' => $login_url
        ) );
    }
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wt-cart-nonce')) {
        wp_send_json_error('Invalid nonce');
    }

    $product_id = apply_filters('woocommerce_add_to_cart_product_id', absint($_POST['product_id']));
    $quantity = empty($_POST['quantity']) ? 1 : wc_stock_amount($_POST['quantity']);
    $variation_id = isset($_POST['variation_id']) ? absint($_POST['variation_id']) : 0;

    // Extract any attributes if present (for variable products)
    $variations = array();
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'attribute_') === 0 && !empty($value)) {
            $variations[$key] = sanitize_text_field($value);
        }
    }

    $passed_validation = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variations);
    $product_status = get_post_status($product_id);

    if ($passed_validation && WC()->cart->add_to_cart($product_id, $quantity, $variation_id, $variations) && 'publish' === $product_status) {
        do_action('woocommerce_ajax_added_to_cart', $product_id);

        if ('yes' === get_option('woocommerce_cart_redirect_after_add')) {
            wc_add_to_cart_message(array($product_id => $quantity), true);
        }

        // Return standard fragments response
        WC_AJAX::get_refreshed_fragments();
    } else {
        // If there was an error, WC will have added notices
        $data = array(
            'error' => true,
            'fragments' => apply_filters('woocommerce_add_to_cart_fragments', array()),
            'product_url' => apply_filters('woocommerce_cart_redirect_after_error', get_permalink($product_id), $product_id)
        );

        wp_send_json($data);
    }
}
add_action('wp_ajax_wt_ajax_add_to_cart', 'wt_ajax_add_to_cart');
add_action('wp_ajax_nopriv_wt_ajax_add_to_cart', 'wt_ajax_add_to_cart');

/**
 * Custom error message for missing variations
 */
function wt_custom_choose_options_message($translated_text, $text, $domain) {
    if ($domain === 'woocommerce' && $text === 'Please choose product options by visiting <a href="%1$s" title="%2$s">%2$s</a>.') {
        return 'Por favor, selecciona una opción antes de añadir al carrito.';
    }
    return $translated_text;
}
add_filter('gettext', 'wt_custom_choose_options_message', 10, 3);

/**
 * Register FAQ Custom Post Type
 */
function register_faq_post_type() {
    $labels = array(
        'name'                  => _x('Preguntas Frecuentes', 'Post type general name', '_wt'),
        'singular_name'         => _x('Pregunta Frecuente', 'Post type singular name', '_wt'),
        'menu_name'             => _x('FAQ', 'Admin Menu text', '_wt'),
        'name_admin_bar'        => _x('Pregunta FAQ', 'Add New on Toolbar', '_wt'),
        'add_new'               => __('Añadir Nueva', '_wt'),
        'add_new_item'          => __('Añadir Nueva Pregunta', '_wt'),
        'new_item'              => __('Nueva Pregunta', '_wt'),
        'edit_item'             => __('Editar Pregunta', '_wt'),
        'view_item'             => __('Ver Pregunta', '_wt'),
        'all_items'             => __('Todas las Preguntas', '_wt'),
        'search_items'          => __('Buscar Preguntas', '_wt'),
        'not_found'             => __('No se encontraron preguntas.', '_wt'),
        'not_found_in_trash'    => __('No se encontraron preguntas en la papelera.', '_wt'),
    );
    $args = array(
        'labels'                => $labels,
        'public'                => true,
        'publicly_queryable'    => true,
        'show_ui'               => true,
        'show_in_menu'          => true,
        'query_var'             => true,
        'rewrite'               => array('slug' => 'faq'),
        'capability_type'       => 'post',
        'has_archive'           => true,
        'hierarchical'          => false,
        'menu_position'         => 25,
        'menu_icon'             => 'dashicons-editor-help',
        'supports'              => array('title', 'editor'),
        'show_in_rest'          => true,
    );
    register_post_type('faq', $args);
}
add_action('init', 'register_faq_post_type');

/**
 * Register FAQ Category Taxonomy
 */
function register_faq_taxonomy() {
    $labels = array(
        'name'              => _x('Categorías FAQ', 'taxonomy general name', '_wt'),
        'singular_name'     => _x('Categoría FAQ', 'taxonomy singular name', '_wt'),
        'search_items'      => __('Buscar Categorías', '_wt'),
        'all_items'         => __('Todas las Categorías', '_wt'),
        'parent_item'       => __('Categoría Padre', '_wt'),
        'parent_item_colon' => __('Categoría Padre:', '_wt'),
        'edit_item'         => __('Editar Categoría', '_wt'),
        'update_item'       => __('Actualizar Categoría', '_wt'),
        'add_new_item'      => __('Añadir Nueva Categoría', '_wt'),
        'new_item_name'     => __('Nuevo Nombre de Categoría', '_wt'),
        'menu_name'         => __('Categorías', '_wt'),
    );
    $args = array(
        'hierarchical'      => true,
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'rewrite'           => array('slug' => 'faq-category'),
        'show_in_rest'      => true,
    );
    register_taxonomy('faq_category', array('faq'), $args);
}
add_action('init', 'register_faq_taxonomy');



/**
 * Enqueue Inter font only for FAQ archive
 */
function enqueue_faq_assets() {
    if (is_post_type_archive('faq')) {
        wp_enqueue_style('inter-font', 'https://fonts.googleapis.com/css2?family=Inter:wght@100;300;400;500;600;700;800;900&display=swap', array(), null);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_faq_assets');

/**
 * Flush rewrite rules once after FAQ CPT is registered
 */
function flush_faq_rewrite_rules() {
    if (!get_option('faq_rewrite_flushed')) {
        flush_rewrite_rules(false);
        update_option('faq_rewrite_flushed', true);
    }
}
add_action('init', 'flush_faq_rewrite_rules', 20);

/**
 * Create hidden FAQ Settings page on theme activation
 */
function create_faq_settings_page() {
    $page = get_page_by_path('faq-settings');
    
    if (!$page) {
        $page_id = wp_insert_post(array(
            'post_title'    => 'FAQ Settings',
            'post_name'     => 'faq-settings',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_content'  => '',
            'post_excerpt'  => '',
            'comment_status' => 'closed',
        ));
    }
}
add_action('after_switch_theme', 'create_faq_settings_page');

// ACF Fields for Sobre Nosotros
add_action('acf/init', 'register_sobre_nosotros_acf_fields');
function register_sobre_nosotros_acf_fields() {
  if (function_exists('acf_add_local_field_group')) {
    acf_add_local_field_group(array(
      'key' => 'group_sobre_nosotros',
      'title' => 'Sobre Nosotros',
      'fields' => array(
        array('key' => 'field_hero_title', 'label' => 'Hero Title', 'name' => 'hero_title', 'type' => 'text', 'default_value' => 'Nuestra Esencia'),
        array('key' => 'field_hero_image', 'label' => 'Hero Image', 'name' => 'hero_image', 'type' => 'image', 'return_format' => 'url'),
        array('key' => 'field_history_eyebrow', 'label' => 'Historia Eyebrow', 'name' => 'history_eyebrow', 'type' => 'text', 'default_value' => 'Origin Story'),
        array('key' => 'field_history_title', 'label' => 'Historia Title', 'name' => 'history_title', 'type' => 'text', 'default_value' => 'Redefiniendo el espacio a través del silencio.'),
        array('key' => 'field_history_paragraph_1', 'label' => 'Historia Paragraph 1', 'name' => 'history_paragraph_1', 'type' => 'textarea', 'default_value' => 'Heartmade nació de la convicción de que el diseño excepcional no grita; respira. Fundada en 2018, nuestra firma comenzó como un pequeño taller dedicado a curar elementos arquitectónicos que priorizan la función y la pureza estética por encima de la decoración superflua.'),
        array('key' => 'field_history_paragraph_2', 'label' => 'Historia Paragraph 2', 'name' => 'history_paragraph_2', 'type' => 'textarea', 'default_value' => 'Hoy, nos posicionamos como el puente entre la visión arquitectónica y la realidad tangible. Cada pieza que seleccionamos para nuestro catálogo es una oda al minimalismo estructural y a la calidad inalterable de los materiales nobles.'),
        array('key' => 'field_mission_icon', 'label' => 'Misión Icon (Material Symbols)', 'name' => 'mission_icon', 'type' => 'text', 'default_value' => 'architecture'),
        array('key' => 'field_mission_title', 'label' => 'Misión Title', 'name' => 'mission_title', 'type' => 'text', 'default_value' => 'Misión'),
        array('key' => 'field_mission_text', 'label' => 'Misión Text', 'name' => 'mission_text', 'type' => 'textarea', 'default_value' => 'Proveer soluciones espaciales que eleven la calidad de vida mediante la simplicidad sofisticada y la precisión técnica en cada detalle.'),
        array('key' => 'field_vision_icon', 'label' => 'Visión Icon (Material Symbols)', 'name' => 'vision_icon', 'type' => 'text', 'default_value' => 'visibility'),
        array('key' => 'field_vision_title', 'label' => 'Visión Title', 'name' => 'vision_title', 'type' => 'text', 'default_value' => 'Visión'),
        array('key' => 'field_vision_text', 'label' => 'Visión Text', 'name' => 'vision_text', 'type' => 'textarea', 'default_value' => 'Convertirnos en el referente global del lujo silencioso, donde la arquitectura y el diseño de interiores convergen en una armonía perfecta.'),
        array('key' => 'field_testimonial_1_name', 'label' => 'Testimonio 1 Nombre', 'name' => 'testimonial_1_name', 'type' => 'text', 'default_value' => 'Adrián Moreno'),
        array('key' => 'field_testimonial_1_text', 'label' => 'Testimonio 1 Texto', 'name' => 'testimonial_1_text', 'type' => 'textarea', 'default_value' => 'La atención al detalle en cada componente es simplemente inigualable. Heartmade transformó nuestra oficina en un santuario de productividad.'),
        array('key' => 'field_testimonial_1_rating', 'label' => 'Testimonio 1 Rating (1-5)', 'name' => 'testimonial_1_rating', 'type' => 'number', 'min' => 1, 'max' => 5, 'default_value' => 5),
        array('key' => 'field_testimonial_2_name', 'label' => 'Testimonio 2 Nombre', 'name' => 'testimonial_2_name', 'type' => 'text', 'default_value' => 'Elena Valls'),
        array('key' => 'field_testimonial_2_text', 'label' => 'Testimonio 2 Texto', 'name' => 'testimonial_2_text', 'type' => 'textarea', 'default_value' => 'Minimalismo en su máxima expresión. No solo compramos mobiliario, adquirimos una nueva perspectiva del diseño moderno.'),
        array('key' => 'field_testimonial_2_rating', 'label' => 'Testimonio 2 Rating (1-5)', 'name' => 'testimonial_2_rating', 'type' => 'number', 'min' => 1, 'max' => 5, 'default_value' => 5),
        array('key' => 'field_testimonial_3_name', 'label' => 'Testimonio 3 Nombre', 'name' => 'testimonial_3_name', 'type' => 'text', 'default_value' => 'Marc Soler'),
        array('key' => 'field_testimonial_3_text', 'label' => 'Testimonio 3 Texto', 'name' => 'testimonial_3_text', 'type' => 'textarea', 'default_value' => 'La curaduría de materiales es exquisita. Heartmade entiende que la elegancia reside en la discreción.'),
        array('key' => 'field_testimonial_3_rating', 'label' => 'Testimonio 3 Rating (1-5)', 'name' => 'testimonial_3_rating', 'type' => 'number', 'min' => 1, 'max' => 5, 'default_value' => 5),
        array('key' => 'field_alliance_1_image', 'label' => 'Alianza 1 Imagen', 'name' => 'alliance_1_image', 'type' => 'image', 'return_format' => 'url'),
        array('key' => 'field_alliance_2_image', 'label' => 'Alianza 2 Imagen', 'name' => 'alliance_2_image', 'type' => 'image', 'return_format' => 'url'),
        array('key' => 'field_alliance_3_image', 'label' => 'Alianza 3 Imagen', 'name' => 'alliance_3_image', 'type' => 'image', 'return_format' => 'url'),
        array('key' => 'field_alliance_4_image', 'label' => 'Alianza 4 Imagen', 'name' => 'alliance_4_image', 'type' => 'image', 'return_format' => 'url'),
        
        // Seccion Valores
        array('key' => 'field_valor_1_title', 'label' => 'Valor 1 Título', 'name' => 'valor_1_title', 'type' => 'text', 'default_value' => 'Integridad'),
        array('key' => 'field_valor_1_text', 'label' => 'Valor 1 Texto', 'name' => 'valor_1_text', 'type' => 'textarea', 'default_value' => 'Actuamos con honestidad y transparencia en cada paso de nuestro proceso, desde la selección de ingredientes hasta la entrega final.'),
        array('key' => 'field_valor_2_title', 'label' => 'Valor 2 Título', 'name' => 'valor_2_title', 'type' => 'text', 'default_value' => 'Autenticidad'),
        array('key' => 'field_valor_2_text', 'label' => 'Valor 2 Texto', 'name' => 'valor_2_text', 'type' => 'textarea', 'default_value' => 'Celebramos los sabores reales y las recetas genuinas que transmiten nuestra verdadera esencia en cada bocado.'),
        array('key' => 'field_valor_3_title', 'label' => 'Valor 3 Título', 'name' => 'valor_3_title', 'type' => 'text', 'default_value' => 'Amor por el Detalle'),
        array('key' => 'field_valor_3_text', 'label' => 'Valor 3 Texto', 'name' => 'valor_3_text', 'type' => 'textarea', 'default_value' => 'Creemos que la magia está en las pequeñas cosas; por eso, cuidamos meticulosamente la presentación y el acabado de cada creación.'),
        array('key' => 'field_valor_4_title', 'label' => 'Valor 4 Título', 'name' => 'valor_4_title', 'type' => 'text', 'default_value' => 'Cercanía'),
        array('key' => 'field_valor_4_text', 'label' => 'Valor 4 Texto', 'name' => 'valor_4_text', 'type' => 'textarea', 'default_value' => 'Construimos relaciones cálidas y de confianza con nuestros clientes, acompañándolos en sus momentos más especiales.'),
        array('key' => 'field_valor_5_title', 'label' => 'Valor 5 Título', 'name' => 'valor_5_title', 'type' => 'text', 'default_value' => 'Excelencia'),
        array('key' => 'field_valor_5_text', 'label' => 'Valor 5 Texto', 'name' => 'valor_5_text', 'type' => 'textarea', 'default_value' => 'Buscamos la perfección en cada receta, utilizando siempre los mejores ingredientes disponibles.'),
        array('key' => 'field_valor_6_title', 'label' => 'Valor 6 Título', 'name' => 'valor_6_title', 'type' => 'text', 'default_value' => 'Constancia'),
        array('key' => 'field_valor_6_text', 'label' => 'Valor 6 Texto', 'name' => 'valor_6_text', 'type' => 'textarea', 'default_value' => 'Nos esforzamos por mantener la más alta calidad día tras día, en cada creación que sale de nuestra cocina.'),
      ),
      'location' => array(
        array(
          array('param' => 'page_template', 'operator' => '==', 'value' => 'page-sobre-nosotros.php')
        )
      )
    ));
  }
}

add_action('wp_enqueue_scripts', 'enqueue_sobre_nosotros_assets');
function enqueue_sobre_nosotros_assets() {
  if (is_page_template('page-sobre-nosotros.php')) {
    wp_enqueue_script('sobre-nosotros-js', get_template_directory_uri() . '/assets/js/sobre_nosotros.js', array(), null, true);
  }
}

// ACF Fields for Homepage (Temporada de Eventos)
add_action('acf/init', 'register_homepage_acf_fields');
function register_homepage_acf_fields() {
  if (function_exists('acf_add_local_field_group')) {
    acf_add_local_field_group(array(
      'key' => 'group_homepage_temporada_eventos',
      'title' => 'Sección: Temporada de Eventos',
      'fields' => array(
        array(
            'key' => 'field_home_promo_enabled',
            'label' => 'Mostrar sección',
            'name' => 'home_promo_enabled',
            'type' => 'true_false',
            'default_value' => 1,
            'ui' => 1,
        ),
        array(
            'key' => 'field_home_promo_title',
            'label' => 'Título',
            'name' => 'home_promo_title',
            'type' => 'text',
            'default_value' => 'Temporada de Eventos',
        ),
        array(
            'key' => 'field_home_promo_description',
            'label' => 'Descripción',
            'name' => 'home_promo_description',
            'type' => 'textarea',
            'default_value' => 'Reserva tu torta con anticipación y obtén un <strong class="text-primary font-bold">15% de descuento</strong> en pedidos mayores a $200.',
        ),
        array(
            'key' => 'field_home_promo_image',
            'label' => 'Imagen',
            'name' => 'home_promo_image',
            'type' => 'image',
            'return_format' => 'url',
        ),
        array(
            'key' => 'field_home_promo_video',
            'label' => 'Video (Opcional)',
            'name' => 'home_promo_video',
            'type' => 'file',
            'instructions' => 'Sube un video MP4 para usar de fondo en lugar de la imagen.',
            'return_format' => 'url',
            'library' => 'all',
            'mime_types' => 'mp4',
        ),
        array(
            'key' => 'field_home_promo_btn_text',
            'label' => 'Texto del Botón',
            'name' => 'home_promo_btn_text',
            'type' => 'text',
            'default_value' => 'Reservar ahora',
        ),
        array(
            'key' => 'field_home_promo_btn_url',
            'label' => 'URL del Botón (Por defecto: Tienda)',
            'name' => 'home_promo_btn_url',
            'type' => 'url',
            'default_value' => '',
        ),
      ),
      'location' => array(
        array(
            array(
                'param' => 'page_type',
                'operator' => '==',
                'value' => 'front_page',
            ),
        ),
      ),
      'menu_order' => 0,
      'position' => 'normal',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'hide_on_screen' => '',
      'active' => true,
      'description' => '',
    ));
  }
}

/**
 * Returns the subtitle (attribute or variation text) for a product card.
 */
function wt_get_product_card_subtitle($product) {
    if (!$product || !is_a($product, 'WC_Product')) {
        return '';
    }

    if ($product->is_type('variable')) {
        $attributes = $product->get_attributes();
        $target_label = '';

        if (!empty($attributes)) {
            // Priorizar atributo utilizado para variaciones
            foreach ($attributes as $attr) {
                if (is_a($attr, 'WC_Product_Attribute') && $attr->get_variation()) {
                    $target_label = wc_attribute_label($attr->get_name(), $product);
                    break;
                }
            }
            // Si ninguno está marcado explícitamente como variación, tomar el primero
            if (!$target_label) {
                $first_attr = reset($attributes);
                if (is_a($first_attr, 'WC_Product_Attribute')) {
                    $target_label = wc_attribute_label($first_attr->get_name(), $product);
                }
            }
        }

        if ($target_label) {
            $slug = sanitize_title($target_label);

            if (strpos($slug, 'forma') !== false) {
                return __('Varias formas disponibles', '_wt');
            } elseif (strpos($slug, 'tamano') !== false || strpos($slug, 'medida') !== false || strpos($slug, 'dimension') !== false || strpos($slug, 'talla') !== false) {
                return __('Varios tamaños disponibles', '_wt');
            } elseif (strpos($slug, 'porcion') !== false) {
                return __('Varias porciones disponibles', '_wt');
            } elseif (strpos($slug, 'peso') !== false || strpos($slug, 'gramaje') !== false) {
                return __('Varios pesos disponibles', '_wt');
            } elseif (strpos($slug, 'sabor') !== false || strpos($slug, 'bizcocho') !== false || strpos($slug, 'masa') !== false) {
                return __('Varios sabores disponibles', '_wt');
            } elseif (strpos($slug, 'relleno') !== false) {
                return __('Varios rellenos disponibles', '_wt');
            } elseif (strpos($slug, 'cobertura') !== false || strpos($slug, 'cubierta') !== false || strpos($slug, 'acabado') !== false) {
                return __('Varias coberturas disponibles', '_wt');
            } elseif (strpos($slug, 'presentacion') !== false || strpos($slug, 'empaque') !== false) {
                return __('Varias presentaciones disponibles', '_wt');
            } elseif (strpos($slug, 'version') !== false || strpos($slug, 'linea') !== false || strpos($slug, 'tipo') !== false) {
                return __('Varias versiones disponibles', '_wt');
            } elseif (strpos($slug, 'piso') !== false || strpos($slug, 'nivel') !== false) {
                return __('Varios niveles disponibles', '_wt');
            } elseif (strpos($slug, 'color') !== false) {
                return __('Varios colores disponibles', '_wt');
            } elseif (strpos($slug, 'estilo') !== false || strpos($slug, 'decoracion') !== false) {
                return __('Varios estilos disponibles', '_wt');
            }
        }

        return __('Varias opciones disponibles', '_wt');
    } else {
        $attributes = $product->get_attributes();
        if (!empty($attributes)) {
            foreach ($attributes as $attribute) {
                $label = wc_attribute_label($attribute->get_name());
                $values_str = '';
                
                if ($attribute->is_taxonomy()) {
                    $terms = wp_get_post_terms($product->get_id(), $attribute->get_name(), array('fields' => 'names'));
                    if (!empty($terms) && !is_wp_error($terms)) {
                        $values_str = implode(', ', $terms);
                    }
                } else {
                    $options = $attribute->get_options();
                    if (!empty($options)) {
                        $values_str = implode(', ', $options);
                    }
                }
                
                if ($values_str) {
                    return $label . ' ' . $values_str;
                }
            }
        }
    }
    return '';
}

/**
 * Agrega el subtitulo (atributos) de productos simples al carrito y checkout
 */
add_filter('woocommerce_get_item_data', 'wt_add_simple_product_attributes_to_cart', 10, 2);
function wt_add_simple_product_attributes_to_cart($item_data, $cart_item) {
    $_product = $cart_item['data'];
    if ($_product && $_product->is_type('simple')) {
        $subtitle = wt_get_product_card_subtitle($_product);
        if ($subtitle) {
            $item_data[] = array(
                'key'   => __('Opción', '_wt'),
                'value' => $subtitle
            );
        }
    }
    return $item_data;
}

/**
 * Traduce globalmente "Shop" o "Tienda" a "Productos" en las migas de pan (breadcrumbs)
 */
add_filter('woocommerce_get_breadcrumb', function($crumbs, $breadcrumb) {
    $shop_id = wc_get_page_id('shop');
    $shop_url = $shop_id ? untrailingslashit(get_permalink($shop_id)) : '';

    foreach($crumbs as &$crumb) {
        $text = strtolower(trim($crumb[0]));
        $crumb_url = isset($crumb[1]) ? untrailingslashit($crumb[1]) : '';

        if ($text === 'shop' || $text === 'tienda' || ($shop_url && $crumb_url === $shop_url)) {
            $crumb[0] = __('Productos', '_wt');
        }
    }
    return $crumbs;
}, 20, 2);

/**
 * Traduce globalmente el título de página de WooCommerce de "Tienda" a "Productos"
 */
add_filter('woocommerce_page_title', function($title) {
    if (is_shop() || strcasecmp($title, 'Tienda') === 0 || strcasecmp($title, 'Shop') === 0) {
        return __('Productos', '_wt');
    }
    return $title;
}, 20);

/**
 * Ocultar "Marcas" (product_brand) nativo de WooCommerce de forma segura
 * Modificamos los argumentos de la taxonomía para ocultarla de la interfaz de administración,
 * eliminando así las columnas, filtros y menús sin desregistrarla de la base de datos.
 */
add_filter('register_taxonomy_args', function($args, $taxonomy) {
    if ($taxonomy === 'product_brand') {
        $args['show_ui'] = false;
        $args['show_in_menu'] = false;
        $args['show_admin_column'] = false;
        $args['show_in_quick_edit'] = false;
        $args['meta_box_cb'] = false;
    }
    return $args;
}, 999, 2);

// Eliminar la columna agresiva de Marcas que inyecta WooCommerce 9.6+
add_filter('manage_product_posts_columns', function($columns) {
    unset($columns['taxonomy-product_brand']);
    return $columns;
}, 999);

// Ocultar el filtro desplegable mediante CSS en el panel de administración
add_action('admin_head', function() {
    echo '<style>
        select[name="product_brand"] { display: none !important; }
    </style>';
});

/**
 * Forzar método de envío gratuito para evitar el error de "No hay método de envío"
 * y hacer que el envío sea siempre gratis sin que el usuario deba seleccionar nada.
 */
add_filter('woocommerce_package_rates', 'wt_force_free_shipping_barranquilla', 10, 2);
function wt_force_free_shipping_barranquilla($rates, $package) {
    // Siempre forzar al menos un método de envío gratis
    if (empty($rates)) {
        $rates['wt_free_shipping'] = new WC_Shipping_Rate('wt_free_shipping', 'Envío Gratis', 0, array(), 'free_shipping');
    } else {
        foreach ($rates as $rate_id => $rate) {
            $rates[$rate_id]->cost = 0;
            $rates[$rate_id]->label = 'Envío Gratis';
        }
    }
    return $rates;
}

/**
 * Restringir la ciudad a un menú desplegable con solo Barranquilla y su zona metropolitana
 */
add_filter('woocommerce_default_address_fields', 'wt_restrict_city_to_barranquilla');
function wt_restrict_city_to_barranquilla($fields) {
    $fields['city']['type'] = 'select';
    $fields['city']['options'] = array(
        '' => __('Selecciona tu ciudad', '_wt'),
        'Barranquilla' => 'Barranquilla',
        'Soledad' => 'Soledad',
        'Puerto Colombia' => 'Puerto Colombia',
        'Malambo' => 'Malambo',
        'Galapa' => 'Galapa'
    );
    return $fields;
}

/**
 * Restringir el departamento (Estado) solo a Atlántico para Colombia
 */
add_filter('woocommerce_states', 'wt_restrict_states_to_atlantico');
function wt_restrict_states_to_atlantico($states) {
    // Si el país es Colombia ('CO'), sobreescribir la lista de departamentos
    if (isset($states['CO'])) {
        $states['CO'] = array(
            'ATL' => 'Atlántico'
        );
    }
    return $states;
}

/**
 * Ocultar el Código Postal (Zip Code) a nivel global (Checkout y Mi Cuenta)
 */
add_filter('woocommerce_default_address_fields', 'wt_remove_postcode_global');
function wt_remove_postcode_global($fields) {
    if (isset($fields['postcode'])) {
        unset($fields['postcode']);
    }
    return $fields;
}

/**
 * Añadir teléfono a envío y hacer ambos teléfonos obligatorios
 */
add_filter('woocommerce_billing_fields', 'wt_make_billing_phone_required', 9999);
function wt_make_billing_phone_required($fields) {
    if (isset($fields['billing_phone'])) {
        $fields['billing_phone']['required'] = true;
    }
    
    // Remove billing_email field from My Account address edit page
    if (is_account_page() && !is_checkout() && isset($fields['billing_email'])) {
        unset($fields['billing_email']);
    }
    
    return $fields;
}

add_filter('woocommerce_shipping_fields', 'wt_add_shipping_phone', 9999);
function wt_add_shipping_phone($fields) {
    if (!isset($fields['shipping_phone'])) {
        $fields['shipping_phone'] = array(
            'label' => __('Teléfono', 'woocommerce'),
            'required' => true,
            'class' => array('form-row-wide'),
            'clear' => true,
            'type' => 'tel',
        );
    } else {
        $fields['shipping_phone']['required'] = true;
    }
    return $fields;
}

/**
 * Asegurar que en el Checkout también sean obligatorios
 */
add_filter('woocommerce_checkout_fields', 'wt_enforce_phone_required_checkout', 9999);
function wt_enforce_phone_required_checkout($fields) {
    if (isset($fields['billing']['billing_phone'])) {
        $fields['billing']['billing_phone']['required'] = true;
        $fields['billing']['billing_phone']['label'] = 'Teléfono';
    }
    if (isset($fields['shipping']['shipping_phone'])) {
        $fields['shipping']['shipping_phone']['required'] = true;
        $fields['shipping']['shipping_phone']['label'] = 'Teléfono';
    }
    return $fields;
}

/**
 * Personalizar mensajes de error de campos requeridos y orden/valores por defecto
 */
add_filter( 'woocommerce_checkout_required_field_notice', 'wt_custom_checkout_required_field_notice', 10, 2 );
function wt_custom_checkout_required_field_notice( $notice, $field_name ) {
    $notice = str_ireplace( array('Facturación ', 'Facturacion ', 'Envío ', 'Envio '), '', $notice );
    $notice = str_ireplace( array('Dirección de la calle', 'Direccion de la calle'), 'Dirección', $notice );
    return ucfirst( $notice );
}

add_filter( 'woocommerce_default_address_fields', 'wt_custom_default_address_fields', 10000 );
function wt_custom_default_address_fields( $fields ) {
    if ( isset( $fields['address_1'] ) ) {
        $fields['address_1']['label'] = 'Dirección';
        $fields['address_1']['placeholder'] = 'Ej: Calle 12 #34-56, Apto 101';
    }
    if ( isset( $fields['address_2'] ) ) {
        $fields['address_2']['label'] = 'Indicaciones para llegar';
        $fields['address_2']['placeholder'] = 'Ej: Casa blanca de dos pisos, frente al parque...';
        $fields['address_2']['type'] = 'textarea';
    }
    return $fields;
}

add_filter( 'woocommerce_checkout_fields', 'wt_custom_checkout_fields_defaults', 10000 );
function wt_custom_checkout_fields_defaults( $fields ) {
    if ( isset( $fields['billing']['billing_state'] ) ) {
        $fields['billing']['billing_state']['default'] = 'ATL';
    }
    if ( isset( $fields['shipping']['shipping_state'] ) ) {
        $fields['shipping']['shipping_state']['default'] = 'ATL';
    }
    
    // Forzar etiquetas y placeholders en el checkout
    if ( isset( $fields['billing']['billing_address_1'] ) ) {
        $fields['billing']['billing_address_1']['label'] = 'Dirección';
        $fields['billing']['billing_address_1']['placeholder'] = 'Ej: Calle 12 #34-56, Apto 101';
    }
    if ( isset( $fields['shipping']['shipping_address_1'] ) ) {
        $fields['shipping']['shipping_address_1']['label'] = 'Dirección';
        $fields['shipping']['shipping_address_1']['placeholder'] = 'Ej: Calle 12 #34-56, Apto 101';
    }
    
    if ( isset( $fields['billing']['billing_address_2'] ) ) {
        $fields['billing']['billing_address_2']['label'] = 'Indicaciones para llegar';
        $fields['billing']['billing_address_2']['placeholder'] = 'Ej: Casa blanca de dos pisos, frente al parque...';
        $fields['billing']['billing_address_2']['type'] = 'textarea';
    }
    if ( isset( $fields['shipping']['shipping_address_2'] ) ) {
        $fields['shipping']['shipping_address_2']['label'] = 'Indicaciones para llegar';
        $fields['shipping']['shipping_address_2']['placeholder'] = 'Ej: Casa blanca de dos pisos, frente al parque...';
        $fields['shipping']['shipping_address_2']['type'] = 'textarea';
    }
    
    return $fields;
}

add_filter( 'woocommerce_billing_fields', 'wt_enforce_phone_billing', 9999 );
function wt_enforce_phone_billing( $fields ) {
    if ( isset( $fields['billing_phone'] ) ) {
        $fields['billing_phone']['required'] = true;
        $fields['billing_phone']['label'] = 'Teléfono';
    }
    return $fields;
}

add_filter( 'woocommerce_shipping_fields', 'wt_enforce_phone_shipping', 9999 );
function wt_enforce_phone_shipping( $fields ) {
    if ( isset( $fields['shipping_phone'] ) ) {
        $fields['shipping_phone']['required'] = true;
        $fields['shipping_phone']['label'] = 'Teléfono';
    }
    return $fields;
}

// Asegurar que el estado "Atlántico" salga seleccionado por defecto si está vacío
add_filter( 'default_checkout_billing_state', 'wt_default_state' );
add_filter( 'default_checkout_shipping_state', 'wt_default_state' );
function wt_default_state() {
    return 'ATL';
}

add_filter( 'woocommerce_customer_get_billing_state', 'wt_customer_default_state' );
add_filter( 'woocommerce_customer_get_shipping_state', 'wt_customer_default_state' );
function wt_customer_default_state( $state ) {
    return empty( $state ) ? 'ATL' : $state;
}

/**
 * Desactivar SelectWoo (Select2) en WooCommerce para que los selectores (País, Estado, etc.) 
 * usen los estilos nativos uniformes del tema (Tailwind).
 */
add_action('wp_enqueue_scripts', 'wt_disable_selectwoo', 100);
function wt_disable_selectwoo() {
    if (class_exists('woocommerce')) {
        wp_dequeue_style('select2');
        wp_deregister_style('select2');
        wp_dequeue_script('selectWoo');
        wp_deregister_script('selectWoo');
    }
}

/**
 * Modificar el formato de las direcciones para ocultar el código postal y mostrar el teléfono
 */
add_filter('woocommerce_localisation_address_formats', 'wt_custom_address_formats');
function wt_custom_address_formats($formats) {
    // Redefinir el formato de Colombia para quitar {postcode} y agregar {phone}
    $formats['CO'] = "{name}\n{company}\n{address_1}\n{address_2}\n{city}, {state}\n{country}\nTel: {phone}";
    return $formats;
}

add_filter('woocommerce_formatted_address_replacements', 'wt_custom_address_replacements', 10, 2);
function wt_custom_address_replacements($replacements, $args) {
    // Asegurarnos de que el postcode siempre esté vacío visualmente
    $replacements['{postcode}'] = '';
    $replacements['{postcode_upper}'] = '';
    
    // Reemplazar {phone} solo con el número, WooCommerce se encarga del <br> con los \n
    $replacements['{phone}'] = isset($args['phone']) ? $args['phone'] : '';
    
    return $replacements;
}

add_filter('woocommerce_my_account_my_address_formatted_address', 'wt_add_phone_to_my_account_address', 10, 3);
function wt_add_phone_to_my_account_address($address, $customer_id, $name) {
    if ('billing' === $name) {
        $address['phone'] = get_user_meta($customer_id, 'billing_phone', true);
    } else {
        $address['phone'] = get_user_meta($customer_id, 'shipping_phone', true);
    }
    return $address;
}

/**
 * ------------------------------------------------------------------------------------
 * CAMPO PERSONALIZADO: FECHA DE ENTREGA
 * ------------------------------------------------------------------------------------
 */

// 1. Mostrar el campo en la página de Checkout antes de las notas
add_action('woocommerce_before_order_notes', 'wt_add_delivery_date_field');
function wt_add_delivery_date_field($checkout) {
    echo '<div id="wt_custom_checkout_field" class="mb-10">';
    echo '<h2 class="text-xl font-bold text-slate-900 dark:text-white mb-6">' . __('Fecha y hora de entrega', '_wt') . '</h2>';
    echo '<p class="text-xs font-semibold text-slate-500 uppercase mb-4">' . __('Entregas L-V (8 AM - 5 PM) y Sáb. (8 AM - 12 PM). No entregamos domingos.', '_wt') . '</p>';
    
    // Obtenemos la fecha de hoy para el atributo HTML "min" (bloquea fechas pasadas en el navegador)
    $today = date('Y-m-d');
    
    // Comprobar si el pedido actual corresponde a una reserva con fecha predefinida o sin fecha aún
    $fecha_reserva = function_exists('wt_cart_has_reserva') ? wt_cart_has_reserva() : false;
    $is_reserva_mode = function_exists('wt_cart_is_reserva') && wt_cart_is_reserva();

    if ($fecha_reserva) {
        // En modalidad reserva con fecha ya predefinida: mostramos la fecha fijada y bloqueada
        $fecha_formateada = function_exists('wt_format_reserva_date') ? wt_format_reserva_date($fecha_reserva) : $fecha_reserva;
        ?>
        <div class="mb-4">
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                <?php esc_html_e('Fecha de entrega seleccionada', '_wt'); ?> <abbr class="required text-rose-500" title="<?php esc_attr_e('obligatorio', '_wt'); ?>">*</abbr>
            </label>
            <div class="flex items-center justify-between px-4 py-3 bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-lg">
                <div class="flex items-center gap-3">
                    <span class="text-xl">📅</span>
                    <span class="font-bold text-slate-900 dark:text-white capitalize sm:text-base text-sm">
                        <?php echo esc_html($fecha_formateada); ?>
                    </span>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50">
                    ✓ <?php esc_html_e('Fijada en la reserva', '_wt'); ?>
                </span>
            </div>
            <input type="hidden" name="delivery_date" id="delivery_date" value="<?php echo esc_attr($fecha_reserva); ?>" />
        </div>
        <?php

        // Opciones de horario habilitadas según el día de la semana de la fecha de reserva
        $timestamp_reserva = strtotime($fecha_reserva . ' 12:00:00');
        $dia_semana = (int) date('w', $timestamp_reserva);

        if ($dia_semana === 6) { // Sábado (8 AM - 12 PM)
            $time_options = array(
                ''                    => __('Selecciona un horario', '_wt'),
                '8:00 AM - 10:00 AM'  => '8:00 AM - 10:00 AM',
                '10:00 AM - 12:00 PM' => '10:00 AM - 12:00 PM',
            );
        } else { // Lunes a Viernes (8 AM - 5 PM)
            $time_options = array(
                ''                    => __('Selecciona un horario', '_wt'),
                '8:00 AM - 10:00 AM'  => '8:00 AM - 10:00 AM',
                '10:00 AM - 12:00 PM' => '10:00 AM - 12:00 PM',
                '12:00 PM - 2:00 PM'  => '12:00 PM - 2:00 PM',
                '2:00 PM - 5:00 PM'   => '2:00 PM - 5:00 PM',
            );
        }

        woocommerce_form_field('delivery_time', array(
            'type'        => 'select',
            'class'       => array('form-row-last'),
            'label'       => __('Horario de entrega', '_wt'),
            'required'    => true,
            'options'     => $time_options,
        ), $checkout->get_value('delivery_time'));

    } else {
        // En compras normales o reservas donde la fecha se selecciona en checkout:
        $field_label = $is_reserva_mode ? __('Fecha de entrega de tu reserva', '_wt') : __('Fecha deseada', '_wt');
        $min_date = $is_reserva_mode ? date('Y-m-d', strtotime('+1 day')) : $today;

        woocommerce_form_field('delivery_date', array(
            'type'          => 'date',
            'class'         => array('form-row-first'),
            'label'         => $field_label,
            'required'      => true,
            'custom_attributes' => array(
                'min' => $min_date
            )
        ), $checkout->get_value('delivery_date'));

        woocommerce_form_field('delivery_time', array(
            'type'          => 'select',
            'class'         => array('form-row-last'),
            'label'         => __('Horario de entrega', '_wt'),
            'required'      => true,
            'options'       => array(
                ''                     => __('Selecciona una fecha primero', '_wt'),
                '8:00 AM - 10:00 AM'   => '8:00 AM - 10:00 AM',
                '10:00 AM - 12:00 PM'  => '10:00 AM - 12:00 PM',
                '12:00 PM - 2:00 PM'   => '12:00 PM - 2:00 PM',
                '2:00 PM - 5:00 PM'    => '2:00 PM - 5:00 PM'
            )
        ), $checkout->get_value('delivery_time'));

        if ($is_reserva_mode) {
            echo '<div id="checkout-reserva-feedback" class="hidden my-3 p-3.5 rounded-xl border text-xs"></div>';
        }
    }
    
    echo '<div class="clear"></div>';
    
    // Script para manejar domingos y sábados y validación de cupos
    ?>
    <script>
    jQuery(document).ready(function($) {
        var $dateField = $('#delivery_date');
        var $timeSelect = $('#delivery_time');
        var isReservaFijada = <?php echo $fecha_reserva ? 'true' : 'false'; ?>;
        var isReservaMode = <?php echo $is_reserva_mode ? 'true' : 'false'; ?>;
        
        // Si no es reserva fijada y no hay fecha seleccionada, deshabilitar selector de hora
        if (!isReservaFijada && !$dateField.val()) {
            $timeSelect.empty().append('<option value="">' + <?php echo json_encode(__('Selecciona una fecha primero', '_wt')); ?> + '</option>');
            $timeSelect.prop('disabled', true);
        }
        
        $dateField.on('change', function() {
            var dateVal = $(this).val();
            var prevTime = $timeSelect.val();
            $timeSelect.empty();
            
            if (!dateVal) {
                $timeSelect.append('<option value="">' + <?php echo json_encode(__('Selecciona una fecha primero', '_wt')); ?> + '</option>');
                $timeSelect.prop('disabled', true);
                $('#checkout-reserva-feedback').addClass('hidden');
                return;
            }
            
            $timeSelect.prop('disabled', false);
            var d = new Date(dateVal + 'T00:00:00'); 
            var day = d.getDay();
            
            if (day === 0) { // Sunday
                alert('Lo sentimos, no realizamos entregas los días Domingo. Por favor selecciona otra fecha.');
                $(this).val('');
                $timeSelect.append('<option value="">' + <?php echo json_encode(__('Selecciona una fecha primero', '_wt')); ?> + '</option>');
                $timeSelect.prop('disabled', true);
                $('#checkout-reserva-feedback').addClass('hidden');
                return;
            } else if (day === 6) { // Saturday
                $timeSelect.append('<option value="">' + <?php echo json_encode(__('Selecciona un horario', '_wt')); ?> + '</option>');
                $timeSelect.append('<option value="8:00 AM - 10:00 AM">8:00 AM - 10:00 AM</option>');
                $timeSelect.append('<option value="10:00 AM - 12:00 PM">10:00 AM - 12:00 PM</option>');
            } else { // Mon-Fri
                $timeSelect.append('<option value="">' + <?php echo json_encode(__('Selecciona un horario', '_wt')); ?> + '</option>');
                $timeSelect.append('<option value="8:00 AM - 10:00 AM">8:00 AM - 10:00 AM</option>');
                $timeSelect.append('<option value="10:00 AM - 12:00 PM">10:00 AM - 12:00 PM</option>');
                $timeSelect.append('<option value="12:00 PM - 2:00 PM">12:00 PM - 2:00 PM</option>');
                $timeSelect.append('<option value="2:00 PM - 5:00 PM">2:00 PM - 5:00 PM</option>');
            }

            if (prevTime) {
                $timeSelect.val(prevTime);
            }

            // Si es reserva, validar cupos en tiempo real con la cocina
            if (isReservaMode && dateVal) {
                var $feedback = $('#checkout-reserva-feedback');
                if ($feedback.length) {
                    $feedback.removeClass('hidden').attr('class', 'my-3 p-3.5 rounded-xl border text-xs bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 flex items-center gap-2');
                    $feedback.html('<svg class="animate-spin h-4 w-4 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> <span>Verificando disponibilidad en cocina...</span>');
                }

                $.ajax({
                    url: '/wp-admin/admin-ajax.php',
                    type: 'POST',
                    data: {
                        action: 'wt_check_fecha_disponibilidad',
                        fecha: dateVal
                    },
                    success: function(res) {
                        if (res.success && res.data.disponible) {
                            if ($feedback.length) {
                                $feedback.attr('class', 'my-3 p-3.5 rounded-xl border text-xs bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200');
                                $feedback.html('<strong>✓ Cupo libre en cocina:</strong> ' + res.data.message + ' (Quedan ' + res.data.cupo_libre + ' cupos)');
                            }
                        } else {
                            if ($feedback.length) {
                                $feedback.attr('class', 'my-3 p-3.5 rounded-xl border text-xs bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200');
                                $feedback.html('<strong>✗ Fecha no disponible:</strong> ' + (res.data && res.data.message ? res.data.message : 'No hay cupos en cocina para esta fecha. Por favor elige otro día.'));
                            }
                            $dateField.val('');
                            $timeSelect.empty().append('<option value="">' + <?php echo json_encode(__('Selecciona una fecha primero', '_wt')); ?> + '</option>').prop('disabled', true);
                        }
                    }
                });
            }
        });
        
        // Disparar en carga si hay valor previo y no es reserva fija
        if ($dateField.val() && !isReservaFijada) {
            $dateField.trigger('change');
        }
    });
    </script>
    <?php
    echo '</div>';
}

// 2. Validar que no se envíe vacío ni con fecha pasada (por seguridad en el servidor)
add_action('woocommerce_checkout_process', 'wt_validate_delivery_date');
function wt_validate_delivery_date() {
    if (empty($_POST['delivery_date'])) {
        wc_add_notice(__('Por favor, selecciona la fecha para la que necesitas tu pedido.', '_wt'), 'error');
    } else {
        $selected_date = strtotime($_POST['delivery_date']);
        $today = strtotime(date('Y-m-d'));
        if ($selected_date < $today) {
            wc_add_notice(__('La fecha de entrega no puede ser en el pasado. Por favor selecciona una fecha válida.', '_wt'), 'error');
        }
        // Validar que no sea domingo
        if (date('w', $selected_date) == 0) {
            wc_add_notice(__('Lo sentimos, no realizamos entregas los domingos. Por favor selecciona otra fecha.', '_wt'), 'error');
        }
    }
    
    if (empty($_POST['delivery_time'])) {
        wc_add_notice(__('Por favor, indica la hora o el rango de tiempo en el que necesitas la entrega.', '_wt'), 'error');
    }
}

// 3. Guardar el campo en la base de datos (Metadatos del pedido)
add_action('woocommerce_checkout_update_order_meta', 'wt_save_delivery_date_field');
function wt_save_delivery_date_field($order_id) {
    if (!empty($_POST['delivery_date'])) {
        update_post_meta($order_id, 'Fecha de entrega', sanitize_text_field($_POST['delivery_date']));
    }
    if (!empty($_POST['delivery_time'])) {
        $hora = sanitize_text_field($_POST['delivery_time']);
        update_post_meta($order_id, 'Hora de entrega', $hora);
        update_post_meta($order_id, '_hora_entrega_reserva', $hora);
    }
}

// 4. Mostrar el campo en la página de detalles del pedido en el panel de WordPress (Admin)
add_action('woocommerce_admin_order_data_after_billing_address', 'wt_display_delivery_date_in_admin', 10, 1);
function wt_display_delivery_date_in_admin($order) {
    $delivery_date = get_post_meta($order->get_id(), 'Fecha de entrega', true);
    $delivery_time = get_post_meta($order->get_id(), 'Hora de entrega', true);
    
    if ($delivery_date) {
        echo '<p><strong>' . __('Fecha de entrega', '_wt') . ':</strong> <span style="color: #d63638; font-weight:bold;">' . esc_html($delivery_date) . '</span></p>';
    }
    if ($delivery_time) {
        echo '<p><strong>' . __('Hora de entrega', '_wt') . ':</strong> <span style="color: #d63638; font-weight:bold;">' . esc_html($delivery_time) . '</span></p>';
    }
}

// 5. Mostrar el campo en los correos electrónicos enviados al cliente y al administrador
add_filter('woocommerce_email_order_meta_fields', 'wt_delivery_date_email', 10, 3);
function wt_delivery_date_email($fields, $sent_to_admin, $order) {
    $delivery_date = get_post_meta($order->get_id(), 'Fecha de entrega', true);
    $delivery_time = get_post_meta($order->get_id(), 'Hora de entrega', true);
    
    if ($delivery_date) {
        $fields['delivery_date'] = array(
            'label' => __('Fecha de entrega', '_wt'),
            'value' => esc_html($delivery_date),
        );
    }
    if ($delivery_time) {
        $fields['delivery_time'] = array(
            'label' => __('Hora de entrega', '_wt'),
            'value' => esc_html($delivery_time),
        );
    }
    return $fields;
}

// 6. Redirect all default WordPress login links to the custom login page
add_filter('login_url', function($login_url, $redirect, $force_reauth) {
    // Evitar bloquear el acceso al panel de administración (wp-admin)
    if (strpos($redirect, 'wp-admin') !== false || current_user_can('manage_options')) {
        return $login_url;
    }
    
    $url = home_url('/login/');
    if (!empty($redirect)) {
        $url = add_query_arg('redirect_to', urlencode($redirect), $url);
    }
    return $url;
}, 10, 3);

// 7. Redirect back to checkout after saving address if they came from checkout
add_action('woocommerce_customer_save_address', function($user_id, $load_address) {
    $is_from_checkout = (isset($_POST['from_checkout']) && (string) $_POST['from_checkout'] === '1')
        || (isset($_GET['from_checkout']) && (string) $_GET['from_checkout'] === '1');
    if ($is_from_checkout) {
        wp_safe_redirect(wc_get_checkout_url());
        exit;
    }
}, 10, 2);

// Modify breadcrumbs for wishlist view
add_filter('woocommerce_get_breadcrumb', 'wt_custom_wishlist_breadcrumb', 20, 2);
function wt_custom_wishlist_breadcrumb($crumbs, $breadcrumb) {
    if (is_shop() && isset($_GET['view']) && $_GET['view'] === 'wishlist') {
        $crumbs[] = array(__('Mis antojos', '_wt'), '');
    }
    return $crumbs;
}

// ==========================================
// Custom WooCommerce Order Statuses
// ==========================================

// 1. Rename existing order statuses (WooCommerce menus)
add_filter('wc_order_statuses', 'wt_rename_order_statuses', 99);
function wt_rename_order_statuses($order_statuses) {
    if (isset($order_statuses['wc-on-hold'])) {
        $order_statuses['wc-on-hold'] = 'Pago en proceso';
    }
    if (isset($order_statuses['wc-processing'])) {
        $order_statuses['wc-processing'] = 'Pago recibido - Horneando';
    }
    if (isset($order_statuses['wc-completed'])) {
        $order_statuses['wc-completed'] = 'Entregado';
    }
    return $order_statuses;
}

// 1.5 Rename existing order statuses (WP Admin Global)
add_action('init', 'wt_rename_post_statuses', 99);
function wt_rename_post_statuses() {
    global $wp_post_statuses;

    if (isset($wp_post_statuses['wc-on-hold'])) {
        $wp_post_statuses['wc-on-hold']->label = 'Pago en proceso';
        $wp_post_statuses['wc-on-hold']->label_count = _n_noop('Pago en proceso <span class="count">(%s)</span>', 'Pago en proceso <span class="count">(%s)</span>', 'woocommerce');
    }
    if (isset($wp_post_statuses['wc-processing'])) {
        $wp_post_statuses['wc-processing']->label = 'Pago recibido - Horneando';
        $wp_post_statuses['wc-processing']->label_count = _n_noop('Pago recibido - Horneando <span class="count">(%s)</span>', 'Pago recibido - Horneando <span class="count">(%s)</span>', 'woocommerce');
    }
    if (isset($wp_post_statuses['wc-completed'])) {
        $wp_post_statuses['wc-completed']->label = 'Entregado';
        $wp_post_statuses['wc-completed']->label_count = _n_noop('Entregado <span class="count">(%s)</span>', 'Entregado <span class="count">(%s)</span>', 'woocommerce');
    }
}

// 2. Register New Order Status "Pedido en camino"
add_action('init', 'wt_register_en_camino_status');
function wt_register_en_camino_status() {
    register_post_status('wc-en-camino', array(
        'label'                     => 'Pedido en camino',
        'public'                    => true,
        'exclude_from_search'       => false,
        'show_in_admin_all_list'    => true,
        'show_in_admin_status_list' => true,
        /* translators: %s: count */
        'label_count'               => _n_noop('Pedido en camino <span class="count">(%s)</span>', 'Pedidos en camino <span class="count">(%s)</span>')
    ));
}

// Add the custom status to the list of WC order statuses
add_filter('wc_order_statuses', 'wt_add_en_camino_to_order_statuses');
function wt_add_en_camino_to_order_statuses($order_statuses) {
    $new_order_statuses = array();
    foreach ($order_statuses as $key => $status) {
        $new_order_statuses[$key] = $status;
        if ('wc-processing' === $key) {
            $new_order_statuses['wc-en-camino'] = _x('Pedido en camino', 'Order status', 'woocommerce');
        }
    }
    return $new_order_statuses;
}

// ==========================================
// Custom Email for "Pedido en camino"
// ==========================================
add_filter('woocommerce_email_classes', 'wt_add_en_camino_email_class');
function wt_add_en_camino_email_class($email_classes) {
    require_once get_stylesheet_directory() . '/inc/class-wc-email-en-camino.php';
    $email_classes['WC_Email_En_Camino'] = new WC_Email_En_Camino();
    return $email_classes;
}

add_filter('woocommerce_email_actions', 'wt_add_en_camino_email_action');
function wt_add_en_camino_email_action($actions) {
    $actions[] = 'woocommerce_order_status_en-camino';
    return $actions;
}

/**
 * Traducir y personalizar los asuntos y encabezados de los correos
 */
add_filter('woocommerce_email_subject_customer_on_hold_order', function($subject, $order) {
    return sprintf('Hemos recibido tu pedido en %s 🍰', get_bloginfo('name'));
}, 10, 2);

add_filter('woocommerce_email_heading_customer_on_hold_order', function($heading, $order) {
    return '¡Tu pedido está en proceso de pago!';
}, 10, 2);

add_filter('woocommerce_email_subject_customer_processing_order', function($subject, $order) {
    return sprintf('¡Tu pedido en %s se está horneando! 🧁', get_bloginfo('name'));
}, 10, 2);

add_filter('woocommerce_email_heading_customer_processing_order', function($heading, $order) {
    return '¡Manos a la masa!';
}, 10, 2);

add_filter('woocommerce_email_subject_customer_completed_order', function($subject, $order) {
    return sprintf('¡Tu pedido en %s ha sido entregado! 🎉', get_bloginfo('name'));
}, 10, 2);

add_filter('woocommerce_email_heading_customer_completed_order', function($heading, $order) {
    return '¡Esperamos que lo disfrutes muchísimo!';
}, 10, 2);

add_filter('woocommerce_email_subject_customer_cancelled_order', function($subject, $order) {
    return sprintf('Tu pedido en %s ha sido cancelado', get_bloginfo('name'));
}, 10, 2);

add_filter('woocommerce_email_heading_customer_cancelled_order', function($heading, $order) {
    return 'Pedido cancelado';
}, 10, 2);

add_filter('woocommerce_email_subject_customer_failed_order', function($subject, $order) {
    return sprintf('Hubo un problema con tu pedido en %s', get_bloginfo('name'));
}, 10, 2);

add_filter('woocommerce_email_heading_customer_failed_order', function($heading, $order) {
    return 'Pago fallido';
}, 10, 2);

add_filter('woocommerce_email_subject_customer_refunded_order', function($subject, $order) {
    return sprintf('Tu pedido en %s ha sido reembolsado', get_bloginfo('name'));
}, 10, 2);

add_filter('woocommerce_email_heading_customer_refunded_order', function($heading, $order) {
    return 'Pedido reembolsado';
}, 10, 2);

/**
 * Reemplazar el "Additional content" de WooCommerce (el texto en inglés del final)
 * por un mensaje en español con botón de WhatsApp.
 */
$email_ids_for_footer = array(
    'customer_on_hold_order',
    'customer_processing_order',
    'customer_completed_order',
    'customer_en_camino_order',
    'customer_cancelled_order',
    'customer_failed_order',
    'customer_refunded_order'
);

foreach ($email_ids_for_footer as $email_id) {
    add_filter('woocommerce_email_additional_content_' . $email_id, function($content, $order, $email) {
        // Obtener el número de WhatsApp desde el Customizer (con fallback al hardcodeado)
        $whatsapp_number = get_theme_mod('whatsapp_number');
        if (empty($whatsapp_number)) {
            $whatsapp_number = '+57 320 3769115';
        }
        
        $clean_number = preg_replace('/[^0-9]/', '', $whatsapp_number);
        
        return '¡Gracias de nuevo! Si tienes alguna duda con tu pedido, escríbenos a nuestro WhatsApp:<br><br>' .
               '<a href="https://wa.me/' . $clean_number . '" style="display:inline-block; background-color:#25D366; color:#ffffff; padding:10px 20px; text-decoration:none; border-radius:5px; font-weight:bold;">' .
               '<img src="https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg" width="18" style="vertical-align:middle; margin-right:8px;" alt="WhatsApp"/> ' . $whatsapp_number . '</a>';
    }, 10, 3);
}

/**
 * Usar el logo de la página (Heartmade by Eliana) en la cabecera de los correos
 */
add_filter('pre_option_woocommerce_email_header_image', function($default) {
    if (has_custom_logo()) {
        $custom_logo_id = get_theme_mod('custom_logo');
        $image = wp_get_attachment_image_src($custom_logo_id, 'full');
        if ($image) {
            return $image[0];
        }
    }
    return $default;
});

/**
 * Aumentar el tamaño del logo en los correos (por defecto es 120px)
 */
add_filter('pre_option_woocommerce_email_header_image_width', function($default) {
    return '360';
});

/**
 * Forzar el envío de correo de pedido cancelado al cliente (sin importar el estado anterior)
 */
add_action('woocommerce_order_status_changed', function($order_id, $old_status, $new_status, $order) {
    if ($new_status === 'cancelled') {
        $emails = WC()->mailer()->get_emails();
        if (isset($emails['WC_Email_Customer_Cancelled_Order'])) {
            $emails['WC_Email_Customer_Cancelled_Order']->trigger($order_id, $order);
        }
    }
}, 10, 4);

/**
 * Asegurarnos de que el correo de cancelación para el cliente esté SIEMPRE activado,
 * ignorando lo que diga la base de datos (por si se activó el de Administrador por error).
 */
add_filter('option_woocommerce_customer_cancelled_order_settings', function($settings) {
    if (!is_array($settings)) {
        $settings = array();
    }
    $settings['enabled'] = 'yes';
    return $settings;
});

/**
 * ==========================================
 * MEJORAS DE VALORACIONES (REVIEWS)
 * ==========================================
 */

/**
 * 1. Forzar que las valoraciones solo las puedan dejar propietarios verificados
 */
add_filter('pre_option_woocommerce_review_rating_verification_required', function($default) {
    return 'yes';
});

/**
 * 2. Añadir botón de "Calificar producto" en el detalle de Mi Cuenta > Pedidos
 *    Solo aparece si el pedido está en estado 'completed' (Entregado)
 */
add_action('woocommerce_order_item_meta_end', function($item_id, $item, $order) {
    if ($order->get_status() === 'completed') {
        $product = $item->get_product();
        if ($product) {
            $product_url = $product->get_permalink();
            echo '<div style="margin-top: 10px;">
                <a href="' . esc_url($product_url . '#tab-reviews') . '" class="button" style="font-size: 0.85em; padding: 5px 10px; display: inline-block; background-color: #3b82f6; color: #fff; border-radius: 5px; text-decoration: none;">⭐ Calificar producto</a>
            </div>';
        }
    }
}, 10, 3);

/**
 * 3. Desactivar la confirmación de email de WooCommerce (para evitar avisos atascados)
 */
/**
 * 3. Desactivar el aviso de verificación de email interno de WooCommerce ("CustomerEmailVerification")
 * Sincronizando la meta _wc_email_verified para que WooCommerce crea que el usuario ya está verificado,
 * evitando así que muestre el Toastr en Mi Cuenta > Pedidos.
 */
add_action('wp', function() {
    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        $wc_verified = get_user_meta($user->ID, '_wc_email_verified', true);
        if ($wc_verified !== $user->user_email) {
            update_user_meta($user->ID, '_wc_email_verified', $user->user_email);
        }
    }
});

/**
 * Mostrar el estado actual del pedido en los correos dirigidos al cliente.
 * Útil para que cuando se reenvíe un correo manualmente, el cliente pueda ver el estado actual real.
 */
add_action( 'woocommerce_email_order_details', function( $order, $sent_to_admin, $plain_text, $email ) {
    $allowed_emails = array( 
        'customer_processing_order', 
        'customer_en_camino_order', 
        'customer_completed_order' 
    );
    
    // Solo si el correo va dirigido al cliente y es de los tipos de seguimiento
    if ( $email && in_array( $email->id, $allowed_emails ) && ! $sent_to_admin ) {
        
        $status = wc_get_order_status_name( $order->get_status() );
        $base_color = '#ec5b12'; // Color principal de Heartmade
        
        if ( $plain_text ) {
            echo "\n=== ESTADO ACTUAL DEL PEDIDO: " . mb_strtoupper( $status ) . " ===\n\n";
        } else {
            echo '<div style="margin-bottom: 25px; padding: 12px 15px; background-color: #fef5f1; border-left: 4px solid ' . esc_attr( $base_color ) . '; border-radius: 4px;">';
            echo '<p style="margin: 0; font-size: 15px;"><strong style="color: #333333;">Estado actual de tu pedido:</strong> <span style="color: ' . esc_attr( $base_color ) . '; font-weight: bold;">' . esc_html( $status ) . '</span></p>';
            echo '</div>';
        }
    }
}, 5, 4 );

/**
 * Remove WooCommerce's default rating select field from the review form.
 * This prevents the default select field from overriding our custom star rating input.
 */
add_action('init', function() {
    if (class_exists('WC_Comments')) {
        remove_action('comment_form_logged_in_after', array('WC_Comments', 'comment_form_rating'), 0);
        remove_action('comment_form_before_fields', array('WC_Comments', 'comment_form_rating'), 0);
    }
});

/**
 * Enforce product review rules: only buyers, and only one review per user.
 */
add_filter('preprocess_comment', function($commentdata) {
    // Only apply to product reviews
    if (!isset($commentdata['comment_post_ID'])) {
        return $commentdata;
    }
    
    $post_id = absint($commentdata['comment_post_ID']);
    if ('product' !== get_post_type($post_id)) {
        return $commentdata;
    }
    
    // Permitir a los administradores y gestores de la tienda responder/comentar libremente
    if (current_user_can('manage_woocommerce')) {
        return $commentdata;
    }
    
    $user_id = $commentdata['user_ID'] ?? 0;
    $user_email = $commentdata['comment_author_email'] ?? '';
    
    if (!$user_id && empty($user_email)) {
        wp_die(esc_html__('Debes iniciar sesión o proporcionar un correo electrónico válido para valorar este producto.', '_wt'));
        exit;
    }
    
    // 1. Enforce verified buyer
    $has_bought = false;
    if ($user_id) {
        $has_bought = wc_customer_bought_product($user_email, $user_id, $post_id);
    } else {
        $has_bought = wc_customer_bought_product($user_email, 0, $post_id);
    }
    
    if (!$has_bought) {
        wp_die(esc_html__('Solo los clientes que han comprado este producto pueden dejar una valoración.', '_wt'));
        exit;
    }
    
    // 2. Enforce one review per user
    global $wpdb;
    $existing_review_query = $wpdb->prepare(
        "SELECT comment_ID FROM $wpdb->comments WHERE comment_post_ID = %d AND ( comment_author_email = %s OR ( user_id > 0 AND user_id = %d ) ) AND comment_type IN ('review', '') AND comment_approved != 'trash' LIMIT 1",
        $post_id,
        $user_email,
        $user_id
    );
    
    $existing_review = $wpdb->get_var($existing_review_query);
    
    if ($existing_review) {
        wp_die(esc_html__('Ya has dejado una valoración para este producto anteriormente. Solo se permite una valoración por cliente.', '_wt'));
        exit;
    }
    
    return $commentdata;
});

// Force admin approval for all product reviews
add_filter('pre_comment_approved', function($approved, $commentdata) {
    if (isset($commentdata['comment_type']) && $commentdata['comment_type'] === 'review') {
        return 0; // pending approval
    }
    return $approved;
}, 10, 2);

/**
 * Disable footnotes to fix "Could not update the meta value of footnotes in database" error.
 * Wipe the corrupted meta from the database completely.
 */
add_action('init', function() {
    unregister_meta_key('post', 'footnotes');
    unregister_meta_key('page', 'footnotes');
    delete_post_meta_by_key('footnotes');
}, 99);

/**
 * Datos estructurados para Google Search Console (Fichas de Comerciante).
 * Resuelve: brand, hasMerchantReturnPolicy, shippingDetails, validFrom.
 */
add_filter('rank_math/snippet/rich_snippet_product_entity', 'wt_enhance_google_merchant_product_schema');
function wt_enhance_google_merchant_product_schema($entity) {
    if (empty($entity) || !is_array($entity)) {
        return $entity;
    }

    global $product;
    if (!is_a($product, 'WC_Product') && !empty($GLOBALS['post']->ID)) {
        $product = wc_get_product($GLOBALS['post']->ID);
    }

    // 1. Marca (Brand)
    if (empty($entity['brand'])) {
        $entity['brand'] = array(
            '@type' => 'Brand',
            'name'  => 'Heartmade',
        );
    }

    // 2. Vigencia del precio (validFrom) desde la publicación del producto
    $valid_from = date('Y-m-d');
    if ($product && $product->get_date_created()) {
        $valid_from = $product->get_date_created()->date('Y-m-d');
    }

    // 3. Política de devoluciones para repostería artesanal (alimentos perecederos)
    $return_policy = array(
        '@type'                => 'MerchantReturnPolicy',
        'applicableCountry'    => 'CO',
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted',
        'merchantReturnDays'   => 0,
        'returnMethod'         => 'https://schema.org/ReturnNotPermitted',
        'returnFees'           => 'https://schema.org/FreeReturn',
    );

    // 4. Detalles de envío (Envío gratis en zona de entrega local)
    $shipping_details = array(
        '@type'               => 'OfferShippingDetails',
        'shippingRate'        => array(
            '@type'    => 'MonetaryAmount',
            'value'    => '0',
            'currency' => 'COP',
        ),
        'shippingDestination' => array(
            '@type'          => 'DefinedRegion',
            'addressCountry' => 'CO',
            'addressRegion'  => 'Atlántico',
        ),
        'deliveryTime'        => array(
            '@type'        => 'ShippingDeliveryTime',
            'handlingTime' => array(
                '@type'    => 'QuantitativeValue',
                'minValue' => 0,
                'maxValue' => 1,
                'unitCode' => 'DAY',
            ),
            'transitTime'  => array(
                '@type'    => 'QuantitativeValue',
                'minValue' => 0,
                'maxValue' => 1,
                'unitCode' => 'DAY',
            ),
        ),
    );

    // Asignar a offers (individual o array de variantes)
    if (!empty($entity['offers'])) {
        if (isset($entity['offers']['@type'])) {
            $entity['offers']['validFrom'] = $valid_from;
            $entity['offers']['hasMerchantReturnPolicy'] = $return_policy;
            $entity['offers']['shippingDetails'] = $shipping_details;
        } elseif (is_array($entity['offers'])) {
            foreach ($entity['offers'] as $key => $offer) {
                if (is_array($offer)) {
                    $entity['offers'][$key]['validFrom'] = $valid_from;
                    $entity['offers'][$key]['hasMerchantReturnPolicy'] = $return_policy;
                    $entity['offers'][$key]['shippingDetails'] = $shipping_details;
                }
            }
        }
    }

    return $entity;
}

// Compatibilidad nativa con WooCommerce
add_filter('woocommerce_structured_data_product', function($markup, $product) {
    if (empty($markup['brand'])) {
        $markup['brand'] = array(
            '@type' => 'Brand',
            'name'  => 'Heartmade',
        );
    }
    return $markup;
}, 10, 2);

add_filter('woocommerce_structured_data_product_offer', function($offer, $product) {
    if (!is_a($product, 'WC_Product')) {
        return $offer;
    }

    $valid_from = date('Y-m-d');
    if ($product->get_date_created()) {
        $valid_from = $product->get_date_created()->date('Y-m-d');
    }

    $offer['validFrom'] = $valid_from;
    $offer['hasMerchantReturnPolicy'] = array(
        '@type'                => 'MerchantReturnPolicy',
        'applicableCountry'    => 'CO',
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted',
        'merchantReturnDays'   => 0,
        'returnMethod'         => 'https://schema.org/ReturnNotPermitted',
        'returnFees'           => 'https://schema.org/FreeReturn',
    );
    $offer['shippingDetails'] = array(
        '@type'               => 'OfferShippingDetails',
        'shippingRate'        => array(
            '@type'    => 'MonetaryAmount',
            'value'    => '0',
            'currency' => 'COP',
        ),
        'shippingDestination' => array(
            '@type'          => 'DefinedRegion',
            'addressCountry' => 'CO',
            'addressRegion'  => 'Atlántico',
        ),
        'deliveryTime'        => array(
            '@type'        => 'ShippingDeliveryTime',
            'handlingTime' => array(
                '@type'    => 'QuantitativeValue',
                'minValue' => 0,
                'maxValue' => 1,
                'unitCode' => 'DAY',
            ),
            'transitTime'  => array(
                '@type'    => 'QuantitativeValue',
                'minValue' => 0,
                'maxValue' => 1,
                'unitCode' => 'DAY',
            ),
        ),
    );

    return $offer;
}, 10, 2);

/**
 * Default SVG Site Icon (Heartmade heart) when no Site Icon is configured in WP Customizer.
 */
function wt_default_svg_site_icon()
{
    if (function_exists('has_site_icon') && has_site_icon()) {
        return;
    }

    $favicon_rel = '/assets/img/heartmade-favicon.svg';
    $favicon_path = get_template_directory() . $favicon_rel;
    if (!file_exists($favicon_path)) {
        return;
    }

    $favicon_url = add_query_arg(
        'v',
        filemtime($favicon_path),
        get_template_directory_uri() . $favicon_rel
    );

    echo '<link rel="icon" type="image/svg+xml" href="' . esc_url($favicon_url) . '" />' . "\n";
}
add_action('wp_head', 'wt_default_svg_site_icon', 99);
add_action('admin_head', 'wt_default_svg_site_icon', 99);
add_action('login_head', 'wt_default_svg_site_icon', 99);
