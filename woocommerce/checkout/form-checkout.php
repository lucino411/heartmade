<?php
/**
 * Checkout Form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-checkout.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// If checkout registration is disabled and not logged in, the user cannot checkout.
if (!$checkout->is_registration_enabled() && $checkout->is_registration_required() && !is_user_logged_in()) {
    echo esc_html(apply_filters('woocommerce_checkout_must_be_logged_in_message', __('You must be logged in to checkout.', 'woocommerce')));
    return;
}

$is_reserva = function_exists('wt_cart_is_reserva') ? wt_cart_is_reserva() : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
$page_title = $is_reserva ? __('Finalizar Reserva', '_wt') : __('Finalizar compra', '_wt');
$summary_title = $is_reserva ? __('Resumen de la reserva', '_wt') : __('Resumen del pedido', '_wt');
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 not-prose">
    <?php do_action('woocommerce_before_checkout_form', $checkout); ?>
    
    <!-- Script to ensure Toastr notifications work on checkout regardless of cart-ajax.js caching -->
    <?php
    $edit_address_url = esc_url(add_query_arg('from_checkout', '1', wc_get_endpoint_url('edit-address', 'shipping', wc_get_page_permalink('myaccount'))));
    ?>
    <script>
    var wt_edit_address_url = "<?php echo $edit_address_url; ?>";
    jQuery(document).ready(function($) {
        $(document.body).on('checkout_error', function() {
            // Wait for WooCommerce to inject the error into the DOM
            setTimeout(function() {
                var $errorList = $('.woocommerce-NoticeGroup-checkout .woocommerce-error');
                var hasAddressError = false;
                
                function checkAddressError(msg) {
                    var lowerMsg = msg.toLowerCase();
                    return lowerMsg.indexOf('direcci') !== -1 || 
                           lowerMsg.indexOf('ciudad') !== -1 || 
                           lowerMsg.indexOf('provincia') !== -1 || 
                           lowerMsg.indexOf('barrio') !== -1 ||
                           lowerMsg.indexOf('localidad') !== -1 ||
                           lowerMsg.indexOf('código postal') !== -1 ||
                           lowerMsg.indexOf('codigo postal') !== -1;
                }

                if ($errorList.length) {
                    var errorMessages = [];
                    $errorList.find('li').each(function() {
                        var msg = $(this).text().trim();
                        if (msg) {
                            errorMessages.push(msg);
                        }
                    });
                    
                    var addressErrors = [];
                    var otherErrors = [];
                    
                    $.each(errorMessages, function(index, msg) {
                        if (checkAddressError(msg)) {
                            addressErrors.push(msg);
                            hasAddressError = true;
                        } else {
                            otherErrors.push(msg);
                        }
                    });
                    
                    // Invertir ambos arrays para mantener el orden visual del formulario
                    addressErrors.reverse();
                    otherErrors.reverse();
                    
                    // Guardar los errores de dirección en sessionStorage si vamos a redirigir
                    if (hasAddressError) {
                        sessionStorage.setItem('wt_checkout_address_errors', JSON.stringify(addressErrors));
                    }
                    
                    // Concatenar: primero otros errores, luego dirección. Así los de dirección se muestran de últimos y quedan ARRIBA en toastr
                    var sortedMessages = otherErrors.concat(addressErrors);
                    
                    $.each(sortedMessages, function(index, msg) {
                        if (typeof toastr !== 'undefined') {
                            toastr.error(msg, '', {
                                timeOut: 10000,
                                extendedTimeOut: 5000,
                                closeButton: true
                            });
                        } else {
                            alert(msg);
                        }
                    });
                } else {
                    // Fallback if the error isn't in a ul list
                    var $noticeGroup = $('.woocommerce-NoticeGroup-checkout');
                    var msg = $noticeGroup.text().trim();
                    if (msg) {
                        if (checkAddressError(msg)) {
                            hasAddressError = true;
                        }
                        if (typeof toastr !== 'undefined') {
                            toastr.error(msg, '', {
                                timeOut: 10000,
                                extendedTimeOut: 5000,
                                closeButton: true
                            });
                        } else {
                            alert(msg);
                        }
                    }
                }
                
                if (hasAddressError) {
                    if (typeof toastr !== 'undefined') {
                        toastr.info('Serás redirigido para completar tus datos de envío...', '', { timeOut: 5000 });
                    }
                    setTimeout(function() {
                        window.location.href = wt_edit_address_url;
                    }, 5000);
                }
                
                // Hide the raw text injected by WooCommerce
                $('.woocommerce-NoticeGroup').hide();
                $('.woocommerce-NoticeGroup-checkout').hide();
                
                // Also scroll back down slightly if WooCommerce scrolled too far up
                // (Toastr is fixed on screen, so no need to scroll to top)
            }, 50);
        });
    });
    </script>
    
    <form name="checkout" method="post" class="checkout woocommerce-checkout"
        action="<?php echo esc_url(wc_get_checkout_url()); ?>" enctype="multipart/form-data" novalidate="novalidate">

        <!-- Breadcrumbs -->
        <div class="flex items-center gap-2 text-sm text-slate-500 mb-8">
            <a class="hover:text-primary transition-colors uppercase tracking-widest text-[11px] font-bold"
                href="<?php echo esc_url(wc_get_cart_url()); ?>"><?php esc_html_e('Carrito', '_wt'); ?></a>
            <?php echo wt_get_icon('chevron_right', 'text-sm opacity-30'); ?>
            <span
                class="font-bold text-slate-900 dark:text-white uppercase tracking-widest text-[11px]"><?php echo esc_html($page_title); ?></span>
        </div>

        <div class="flex flex-col lg:flex-row gap-12">
            <!-- Left Column: Checkout Form -->
            <div class="flex-1 min-w-0 space-y-12">
                <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">
                    <?php echo esc_html($page_title); ?>
                </h1>

                <?php if ($checkout->get_checkout_fields()): ?>

                    <?php do_action('woocommerce_checkout_before_customer_details'); ?>

                    <div id="customer_details">
                        <!-- Billing / Shipping Info -->
                        <div class="checkout-billing">
                            <?php do_action('woocommerce_checkout_billing'); ?>
                        </div>

                        <!-- Order Notes -->
                        <div class="checkout-notes mt-8 pt-8 border-t border-slate-200 dark:border-slate-800">
                            <?php do_action('woocommerce_checkout_shipping'); ?>
                        </div>
                    </div>

                    <?php do_action('woocommerce_checkout_after_customer_details'); ?>

                <?php endif; ?>

                <?php do_action('woocommerce_checkout_before_order_review_heading'); ?>
            </div>

            <!-- Right Column: Order Summary (Sticky) -->
            <div class="lg:w-96">
                <div class="sticky top-24 space-y-6">
                    <div id="order_review_wrapper"
                        class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
                        <h2 id="order_review_heading" class="text-xl font-bold text-slate-900 dark:text-white pb-3.5 border-b border-slate-100 dark:border-slate-800 mb-5">
                            <?php echo esc_html($summary_title); ?>
                        </h2>

                        <?php do_action('woocommerce_checkout_before_order_review'); ?>

                        <div id="order_review" class="woocommerce-checkout-review-order">
                            <?php do_action('woocommerce_checkout_order_review'); ?>
                        </div>

                        <?php do_action('woocommerce_checkout_after_order_review'); ?>
                    </div>

                    <!-- Trust Badges -->
                    <div class="flex justify-center items-center gap-6 py-4">
                        <div class="flex flex-col items-center gap-1 opacity-50 grayscale hover:grayscale-0 hover:opacity-100 transition-all cursor-default"
                            title="Pago Seguro">
                            <?php echo wt_get_icon('verified_user', 'text-2xl'); ?>
                            <span class="text-[9px] font-bold uppercase">Seguro</span>
                        </div>
                        <div class="flex flex-col items-center gap-1 opacity-50 grayscale hover:grayscale-0 hover:opacity-100 transition-all cursor-default"
                            title="Envío Rápido">
                            <?php echo wt_get_icon('local_shipping', 'text-2xl'); ?>
                            <span class="text-[9px] font-bold uppercase">Rápido</span>
                        </div>
                        <div class="flex flex-col items-center gap-1 opacity-50 grayscale hover:grayscale-0 hover:opacity-100 transition-all cursor-default"
                            title="Eco Sostenible">
                            <?php echo wt_get_icon('eco', 'text-2xl'); ?>
                            <span class="text-[9px] font-bold uppercase">Sostenible</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </form>
</div>

<?php do_action('woocommerce_after_checkout_form', $checkout); ?>