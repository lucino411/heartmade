<?php
/**
 * Checkout billing form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-billing.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 * @global WC_Checkout $checkout
 */

defined('ABSPATH') || exit;
?>
<div class="woocommerce-billing-fields not-prose">
    <?php if (wc_ship_to_billing_address_only() && WC()->cart->needs_shipping()): ?>
        <h2 class="text-xl font-bold text-slate-900 dark:text-white mb-6">
            <?php esc_html_e('Billing &amp; Shipping', 'woocommerce'); ?>
        </h2>
    <?php else: ?>
        <!-- Delivery Info Section -->
        <section class="pb-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">
                    <?php esc_html_e('Información de envío', '_wt'); ?>
                </h2>
                <?php if (is_user_logged_in()): ?>
                    <a href="<?php echo esc_url(add_query_arg('from_checkout', '1', wc_get_endpoint_url('edit-address', 'shipping', wc_get_page_permalink('myaccount')))); ?>"
                        id="wt-edit-address-link"
                        class="flex items-center gap-1.5 text-sm font-bold text-primary hover:opacity-80 transition-opacity uppercase tracking-wider">
                        <span class="material-symbols-outlined text-base">edit</span>
                        <?php esc_html_e('EDITAR INFORMACIÓN', '_wt'); ?>
                    </a>
                <?php elseif ($checkout->is_registration_enabled()): ?>
                    <span class="text-sm text-slate-500">
                        <?php esc_html_e('¿Ya tienes cuenta?', '_wt'); ?> <a class="text-primary font-medium hover:underline"
                            href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">
                            <?php esc_html_e('Inicia sesión', '_wt'); ?>
                        </a>
                    </span>
                <?php endif; ?>
            </div>

            <?php if (is_user_logged_in()): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 text-sm">
                    <!-- Contact Detail -->
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase mb-2 tracking-wider">
                            <?php esc_html_e('Contacto', '_wt'); ?>
                        </p>
                        <p class="text-slate-900 dark:text-slate-100 font-medium">
                            <?php 
                            $s_first = $checkout->get_value('shipping_first_name') ?: $checkout->get_value('billing_first_name');
                            $s_last = $checkout->get_value('shipping_last_name') ?: $checkout->get_value('billing_last_name');
                            if ($s_first || $s_last) {
                                echo esc_html(trim($s_first . ' ' . $s_last)) . '<br>';
                            }
                            $current_user = wp_get_current_user();
                            $contact_email = $current_user->user_email ? $current_user->user_email : $checkout->get_value('billing_email');
                            echo esc_html($contact_email); 
                            ?>
                        </p>
                        <?php $s_phone = $checkout->get_value('shipping_phone') ?: $checkout->get_value('billing_phone'); ?>
                        <p class="text-slate-500 mt-1"><?php echo $s_phone ? esc_html('Tel. ' . $s_phone) : ''; ?></p>
                        <input type="hidden" name="billing_email"
                            value="<?php echo esc_attr($contact_email); ?>">
                    </div>

                    <!-- Address Detail -->
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase mb-2 tracking-wider">
                            <?php esc_html_e('Dirección de envío', '_wt'); ?>
                        </p>
                        <div class="not-italic text-slate-500 font-normal">
                            <?php
                            $s_addr1 = $checkout->get_value('shipping_address_1') ?: $checkout->get_value('billing_address_1');
                            $s_addr2 = $checkout->get_value('shipping_address_2') ?: $checkout->get_value('billing_address_2');
                            $s_city = $checkout->get_value('shipping_city') ?: $checkout->get_value('billing_city');
                            $s_state = $checkout->get_value('shipping_state') ?: $checkout->get_value('billing_state');
                            $s_country = $checkout->get_value('shipping_country') ?: $checkout->get_value('billing_country');
                            
                            $states = WC()->countries->get_states($s_country);
                            $full_state = (isset($states[$s_state]) && !empty($states[$s_state])) ? $states[$s_state] : $s_state;

                            // Mostrar solo si han llenado los campos esenciales
                            if ( $s_addr1 && $s_city ) {
                                echo esc_html($s_addr1);
                                if ($s_addr2) {
                                    echo ', ' . esc_html($s_addr2);
                                }
                                echo '<br>' . esc_html($s_city) . ', ' . esc_html($full_state);
                            } else {
                                echo '<span class="italic text-slate-400 text-sm">' . esc_html__('Aún no has ingresado tu dirección completa.', '_wt') . '</span>';
                            }
                            ?>
                            <?php if ($checkout->get_value('shipping_first_name')): ?>
                                <input type="hidden" name="ship_to_different_address" value="1">
                            <?php endif; ?>
                            <?php
                            // Output all billing fields as hidden inputs
                            foreach ($checkout->get_checkout_fields('billing') as $key => $field) {
                                if ($key === 'billing_email')
                                    continue; // Handled above
                                
                                $value = $checkout->get_value($key);
                                // Fallback to shipping address if billing is empty
                                $shipping_key = str_replace('billing_', 'shipping_', $key);
                                if (empty($value) && !empty($checkout->get_value($shipping_key))) {
                                    $value = $checkout->get_value($shipping_key);
                                }
                                
                                echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
                            }
                            
                            // Output all shipping fields as hidden inputs
                            if ($checkout->get_value('shipping_first_name')) {
                                foreach ($checkout->get_checkout_fields('shipping') as $key => $field) {
                                    $value = $checkout->get_value($key);
                                    // Fallback to billing if shipping field is empty
                                    if (empty($value)) {
                                        $billing_key = str_replace('shipping_', 'billing_', $key);
                                        $value = $checkout->get_value($billing_key);
                                    }
                                    echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="space-y-4 mb-8">
                    <?php
                    $fields = $checkout->get_checkout_fields('billing');
                    if (isset($fields['billing_email'])) {
                        woocommerce_form_field('billing_email', $fields['billing_email'], $checkout->get_value('billing_email'));
                        unset($fields['billing_email']);
                    }
                    ?>
                </div>

                <?php do_action('woocommerce_before_checkout_billing_form', $checkout); ?>

                <div class="woocommerce-billing-fields__field-wrapper grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php
                    foreach ($fields as $key => $field) {
                        woocommerce_form_field($key, $field, $checkout->get_value($key));
                    }
                    ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php do_action('woocommerce_after_checkout_billing_form', $checkout); ?>
</div>

<?php if (!is_user_logged_in() && $checkout->is_registration_enabled()): ?>
    <div class="woocommerce-account-fields mt-8 pt-8 border-t border-slate-100 dark:border-slate-800">
        <?php if (!$checkout->is_registration_required()): ?>

            <p class="form-row form-row-wide create-account">
                <label
                    class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox flex items-center gap-2 cursor-pointer">
                    <input
                        class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox h-4 w-4 text-primary border-slate-300 rounded focus:ring-primary"
                        id="createaccount" <?php checked((true === $checkout->get_value('createaccount') || (int) 1 === $checkout->get_value('createaccount')), true); ?> type="checkbox" name="createaccount" value="1" />
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-300">
                        <?php esc_html_e('Create an account?', 'woocommerce'); ?>
                    </span>
                </label>
            </p>

        <?php endif; ?>

        <?php do_action('woocommerce_before_checkout_registration_form', $checkout); ?>

        <?php if ($checkout->get_checkout_fields('account')): ?>

            <div class="create-account-fields grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                <?php foreach ($checkout->get_checkout_fields('account') as $key => $field): ?>
                    <?php woocommerce_form_field($key, $field, $checkout->get_value($key)); ?>
                <?php endforeach; ?>
                <div class="clear"></div>
            </div>

        <?php endif; ?>

        <?php do_action('woocommerce_after_checkout_registration_form', $checkout); ?>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var editLink = document.getElementById('wt-edit-address-link');
    var fields = ['order_comments', 'delivery_date', 'delivery_time'];

    // Restore fields from sessionStorage (Delayed slightly so jQuery scripts finish first)
    var savedData = sessionStorage.getItem('wt_checkout_draft');
    if (savedData) {
        // Clear it immediately so it doesn't bleed into future checkout sessions
        sessionStorage.removeItem('wt_checkout_draft');
        
        setTimeout(function() {
            try {
                var data = JSON.parse(savedData);
                fields.forEach(function(fieldName) {
                    var el = document.querySelector('[name="' + fieldName + '"]');
                    if (el && data[fieldName]) {
                        el.value = data[fieldName];
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            } catch(e) {}
        }, 150); // 150ms delay to let other DOM ready scripts run
    }

    // Save fields before going to edit address
    if (editLink) {
        editLink.addEventListener('click', function(e) {
            var checkoutData = {};
            fields.forEach(function(fieldName) {
                var el = document.querySelector('[name="' + fieldName + '"]');
                if (el) {
                    checkoutData[fieldName] = el.value;
                }
            });
            sessionStorage.setItem('wt_checkout_draft', JSON.stringify(checkoutData));
        });
    }
});
</script>