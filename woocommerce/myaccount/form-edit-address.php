<?php
/**
 * Edit address form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/form-edit-address.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.3.0
 */

defined('ABSPATH') || exit;

$page_title = ('billing' === $load_address) ? esc_html__('Billing address', 'woocommerce') : esc_html__('Shipping address', 'woocommerce');
$is_from_checkout = (isset($_GET['from_checkout']) && (string) $_GET['from_checkout'] === '1')
    || (isset($_POST['from_checkout']) && (string) $_POST['from_checkout'] === '1');
$is_reserva_checkout = function_exists('wt_cart_is_reserva')
    ? wt_cart_is_reserva()
    : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
$back_to_checkout_label = $is_reserva_checkout
    ? __('Volver a Finalizar Reserva', '_wt')
    : __('Volver a Finalizar Compra', '_wt');

do_action('woocommerce_before_edit_account_address_form');
?>

<?php if (!$load_address) : ?>
    <?php wc_get_template('myaccount/my-address.php'); ?>
<?php else : ?>

    <form method="post" novalidate class="woocommerce-address-form">

        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-slate-900 dark:text-white"><?php echo apply_filters('woocommerce_my_account_edit_address_title', $page_title, $load_address); ?></h2>
            <?php if ($is_from_checkout): ?>
                <a href="<?php echo esc_url(wc_get_checkout_url()); ?>" class="text-sm font-bold text-primary hover:opacity-80 transition-opacity flex items-center gap-1">
                    <?php echo wt_get_icon('arrow_back', 'text-base'); ?>
                    <?php echo esc_html($back_to_checkout_label); ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="woocommerce-address-fields">
            <?php do_action("woocommerce_before_edit_address_form_{$load_address}"); ?>

            <div class="woocommerce-address-fields__field-wrapper grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php
                foreach ($address as $key => $field) {
                    woocommerce_form_field($key, $field, wc_get_post_data_by_key($key, $field['value']));
                }
                ?>
            </div>

            <?php do_action("woocommerce_after_edit_address_form_{$load_address}"); ?>

            <p class="mt-6">
                <button type="submit" 
                    class="button !bg-[#0d141b] !text-white !font-bold !py-3 !px-6 !rounded-lg hover:!bg-[#1a2736] transition-colors" 
                    name="save_address" 
                    value="<?php esc_attr_e('Guardar dirección', 'woocommerce'); ?>">
                    <?php esc_html_e('Guardar dirección', 'woocommerce'); ?>
                </button>
                <?php wp_nonce_field('woocommerce-edit_address', 'woocommerce-edit-address-nonce'); ?>
                <input type="hidden" name="action" value="edit_address" />
                <?php if ($is_from_checkout): ?>
                    <input type="hidden" name="from_checkout" value="1" />
                <?php endif; ?>
            </p>
        </div>

    </form>

<?php endif; ?>

<?php do_action('woocommerce_after_edit_account_address_form'); ?>

<!-- Script para mostrar errores persistidos y estáticos con Toastr -->
<script>
jQuery(document).ready(function($) {
    // 1. Mostrar errores persistidos desde Finalizar Compra
    var storedErrors = sessionStorage.getItem('wt_checkout_address_errors');
    if (storedErrors) {
        try {
            var errors = JSON.parse(storedErrors);
            if (errors && errors.length > 0 && typeof toastr !== 'undefined') {
                setTimeout(function() {
                    toastr.info('Por favor, diligencia el formulario de dirección de envío para poder continuar.', '', {
                        timeOut: 10000,
                        extendedTimeOut: 5000,
                        closeButton: true
                    });
                }, 500);
            }
        } catch(e) {
            console.error('Error parsing checkout errors from sessionStorage:', e);
        }
        sessionStorage.removeItem('wt_checkout_address_errors');
    }

    // 2. Interceptar mensajes nativos de WooCommerce (recarga de página tras guardar) y pasarlos a Toastr
    var $notices = $('.woocommerce-error, .woocommerce-message, .woocommerce-info');
    if ($notices.length && typeof toastr !== 'undefined') {
        $notices.each(function() {
            var $noticeBlock = $(this);
            var isError = $noticeBlock.hasClass('woocommerce-error');
            var isSuccess = $noticeBlock.hasClass('woocommerce-message');
            
            // Si tiene <li>
            if ($noticeBlock.find('li').length) {
                $noticeBlock.find('li').each(function() {
                    var msg = $(this).text().trim();
                    if (msg) {
                        if (isError) toastr.error(msg, '', { timeOut: 10000, closeButton: true });
                        else if (isSuccess) toastr.success(msg, '', { timeOut: 10000, closeButton: true });
                        else toastr.info(msg, '', { timeOut: 10000, closeButton: true });
                    }
                });
            } else {
                // Si es solo texto
                var msg = $noticeBlock.text().trim();
                if (msg) {
                    if (isError) toastr.error(msg, '', { timeOut: 10000, closeButton: true });
                    else if (isSuccess) toastr.success(msg, '', { timeOut: 10000, closeButton: true });
                    else toastr.info(msg, '', { timeOut: 10000, closeButton: true });
                }
            }
        });
        
        // Ocultar los mensajes originales de WooCommerce
        $notices.hide();
    }
});
</script>
