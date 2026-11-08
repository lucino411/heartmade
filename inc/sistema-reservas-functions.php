<?php
/**
 * Heartmade - Sistema de Reservas y Pedidos Anticipados
 * Funciones backend, control de cupos diarios y estados de WooCommerce.
 *
 * @package _wt
 */

if (!defined('ABSPATH')) {
    exit;
}

// ==========================================
// 1. Constantes y Configuración de Capacidad
// ==========================================

if (!defined('WT_RESERVA_LIMITE_TORTAS')) {
    define('WT_RESERVA_LIMITE_TORTAS', 12);
}
if (!defined('WT_RESERVA_LIMITE_POSTRES')) {
    define('WT_RESERVA_LIMITE_POSTRES', 60);
}
if (!defined('WT_RESERVA_LIMITE_GALLETAS')) {
    define('WT_RESERVA_LIMITE_GALLETAS', 96);
}
if (!defined('WT_RESERVA_MIN_DIAS')) {
    define('WT_RESERVA_MIN_DIAS', 2); // Mínimo 48 horas de anticipación
}
if (!defined('WT_RESERVA_MAX_DIAS')) {
    define('WT_RESERVA_MAX_DIAS', 365); // Hasta 1 año de antelación
}

/**
 * Obtener límite diario configurable por categoría
 *
 * @param string $tipo 'tortas', 'postres' o 'galletas'
 * @return int
 */
function wt_get_reserva_daily_limit($tipo = 'tortas') {
    $defaults = array(
        'tortas'   => WT_RESERVA_LIMITE_TORTAS,
        'postres'  => WT_RESERVA_LIMITE_POSTRES,
        'galletas' => WT_RESERVA_LIMITE_GALLETAS,
    );

    $limit = get_option('wt_reserva_limite_' . $tipo, $defaults[$tipo] ?? 12);
    return absint($limit);
}

// ==========================================
// 2. Registro de Estado: "Reserva confirmada"
// ==========================================

add_action('init', 'wt_register_reserva_order_status');
function wt_register_reserva_order_status() {
    register_post_status('wc-reserva', array(
        'label'                     => _x('Reserva confirmada', 'Order status', '_wt'),
        'public'                    => true,
        'exclude_from_search'       => false,
        'show_in_admin_all_list'    => true,
        'show_in_admin_status_list' => true,
        /* translators: %s: count */
        'label_count'               => _n_noop('Reserva confirmada <span class="count">(%s)</span>', 'Reservas confirmadas <span class="count">(%s)</span>', '_wt')
    ));
}

add_filter('wc_order_statuses', 'wt_add_reserva_to_order_statuses', 20);
function wt_add_reserva_to_order_statuses($order_statuses) {
    $new_statuses = array();
    // Se coloca al inicio para fácil identificación en el panel
    $new_statuses['wc-reserva'] = _x('Reserva confirmada', 'Order status', '_wt');
    foreach ($order_statuses as $key => $status) {
        $new_statuses[$key] = $status;
    }
    return $new_statuses;
}

// ==========================================
// 3. Detección de Categoría del Producto
// ==========================================

/**
 * Determina el tipo de producto para reservas (tortas, postres o galletas)
 *
 * @param int $product_id
 * @return string 'tortas'|'postres'|'galletas'
 */
function wt_get_product_reserva_type($product_id) {
    if (!$product_id) {
        return 'tortas';
    }

    $terms = wp_get_post_terms($product_id, 'product_cat');
    if (!empty($terms) && !is_wp_error($terms)) {
        foreach ($terms as $term) {
            $slug = strtolower($term->slug);
            $name = strtolower($term->name);

            if (strpos($slug, 'galleta') !== false || strpos($name, 'galleta') !== false) {
                return 'galletas';
            }
            if (strpos($slug, 'postre') !== false || strpos($name, 'postre') !== false) {
                return 'postres';
            }
            if (strpos($slug, 'torta') !== false || strpos($name, 'torta') !== false) {
                return 'tortas';
            }
        }
    }

    // Por defecto asume torta (la especialidad principal)
    return 'tortas';
}

// ==========================================
// 4. Conteo de Cupos y Disponibilidad
// ==========================================

/**
 * Cuenta cuántos productos de un tipo están reservados para una fecha dada
 *
 * @param string $fecha Formato YYYY-MM-DD
 * @param string $tipo 'tortas', 'postres' o 'galletas'
 * @return int Cantidad de unidades ocupadas
 */
function wt_get_reservas_count_for_date($fecha, $tipo = 'tortas') {
    if (empty($fecha)) {
        return 0;
    }

    // Estados de pedidos que consumen cupo en cocina para esa fecha
    $active_statuses = array('wc-reserva', 'wc-on-hold', 'wc-processing', 'wc-en-camino');

    $orders = wc_get_orders(array(
        'status'     => $active_statuses,
        'limit'      => -1,
        'meta_key'   => '_fecha_entrega_reserva',
        'meta_value' => sanitize_text_field($fecha),
    ));

    $total_units = 0;

    foreach ($orders as $order) {
        foreach ($order->get_items() as $item) {
            $prod_id = $item->get_product_id();
            $item_type = wt_get_product_reserva_type($prod_id);

            if ($item_type === $tipo) {
                $total_units += $item->get_quantity();
            }
        }
    }

    return $total_units;
}

/**
 * Retorna el cupo disponible para una fecha y tipo de producto
 *
 * @param string $fecha Formato YYYY-MM-DD
 * @param string $tipo 'tortas'|'postres'|'galletas'
 * @return int Cupos libres (>= 0)
 */
function wt_get_available_reserva_capacity($fecha, $tipo = 'tortas') {
    $limit = wt_get_reserva_daily_limit($tipo);
    $used  = wt_get_reservas_count_for_date($fecha, $tipo);
    return max(0, $limit - $used);
}

// ==========================================
// 5. Regla: Máximo 1 Reserva Activa por Cliente
// ==========================================

/**
 * Verifica si un cliente ya tiene una reserva activa (pendiente de entrega)
 *
 * @param int|string|null $user_or_email ID de usuario o correo electrónico
 * @return array ['has_active' => bool, 'order_id' => int|null, 'fecha_entrega' => string|null]
 */
function wt_customer_has_active_reserva($user_or_email = null) {
    if (empty($user_or_email)) {
        if (is_user_logged_in()) {
            $user_or_email = get_current_user_id();
        } else {
            return array('has_active' => false);
        }
    }

    $args = array(
        'status' => array('wc-reserva'),
        'limit'  => 1,
    );

    if (is_numeric($user_or_email)) {
        $args['customer_id'] = absint($user_or_email);
    } elseif (is_email($user_or_email)) {
        $args['billing_email'] = sanitize_email($user_or_email);
    } else {
        return array('has_active' => false);
    }

    $orders = wc_get_orders($args);

    if (!empty($orders)) {
        $order = reset($orders);
        $fecha_entrega = $order->get_meta('_fecha_entrega_reserva');
        $hoy = date_i18n('Y-m-d');

        // Solo cuenta si la fecha de entrega aún no ha pasado
        if (empty($fecha_entrega) || $fecha_entrega >= $hoy) {
            return array(
                'has_active'    => true,
                'order_id'      => $order->get_id(),
                'fecha_entrega' => $fecha_entrega,
            );
        }
    }

    return array('has_active' => false);
}

// ==========================================
// 6. Endpoint AJAX para Validación del Calendario
// ==========================================

add_action('wp_ajax_wt_check_fecha_disponibilidad', 'wt_ajax_check_fecha_disponibilidad');
add_action('wp_ajax_nopriv_wt_check_fecha_disponibilidad', 'wt_ajax_check_fecha_disponibilidad');

function wt_ajax_check_fecha_disponibilidad() {
    $fecha = isset($_POST['fecha']) ? sanitize_text_field(wp_unslash($_POST['fecha'])) : '';
    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
    $qty = isset($_POST['qty']) ? max(1, absint($_POST['qty'])) : 1;

    if (empty($fecha) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        wp_send_json_error(array('message' => __('Por favor selecciona una fecha válida.', '_wt')));
    }

    $hoy = date_i18n('Y-m-d');
    $min_fecha = date_i18n('Y-m-d', strtotime('+' . WT_RESERVA_MIN_DIAS . ' days'));
    $max_fecha = date_i18n('Y-m-d', strtotime('+' . WT_RESERVA_MAX_DIAS . ' days'));

    if ($fecha < $min_fecha) {
        wp_send_json_error(array(
            'message' => sprintf(__('Las reservas deben realizarse con al menos %d días de anticipación.', '_wt'), WT_RESERVA_MIN_DIAS)
        ));
    }

    if ($fecha > $max_fecha) {
        wp_send_json_error(array(
            'message' => __('No es posible reservar con más de 1 año de antelación.', '_wt')
        ));
    }

    // Determinar categoría y cupo
    $tipo = wt_get_product_reserva_type($product_id);
    $limit = wt_get_reserva_daily_limit($tipo);
    $available = wt_get_available_reserva_capacity($fecha, $tipo);

    $tipo_nombres = array(
        'tortas'   => 'tortas',
        'postres'  => 'postres',
        'galletas' => 'galletas',
    );
    $nombre_cat = $tipo_nombres[$tipo] ?? 'productos';

    if ($available <= 0) {
        wp_send_json_error(array(
            'disponible' => false,
            'cupo_libre' => 0,
            'message'    => sprintf(
                __('Lo sentimos, nuestro cupo de horneado para %s el día %s está completo (límite: %d al día). Por favor elige otra fecha o escríbenos por WhatsApp.', '_wt'),
                $nombre_cat,
                wt_format_reserva_date($fecha),
                $limit
            )
        ));
    }

    if ($qty > $available) {
        wp_send_json_error(array(
            'disponible' => false,
            'cupo_libre' => $available,
            'message'    => sprintf(
                __('Solo quedan %d cupos de %s disponibles para el día %s. Por favor reduce la cantidad o contáctanos por WhatsApp.', '_wt'),
                $available,
                $nombre_cat,
                wt_format_reserva_date($fecha)
            )
        ));
    }

    // Verificar si el usuario ya tiene reserva activa (si está logueado)
    $active_check = wt_customer_has_active_reserva();
    $warning_cliente = '';
    if ($active_check['has_active']) {
        $warning_cliente = sprintf(
            __('Nota: Ya tienes una reserva activa programada para el %s. Recuerda que la web permite 1 reserva activa por cliente.', '_wt'),
            wt_format_reserva_date($active_check['fecha_entrega'])
        );
    }

    wp_send_json_success(array(
        'disponible'       => true,
        'cupo_libre'       => $available,
        'fecha_formateada' => wt_format_reserva_date($fecha),
        'fecha_raw'        => $fecha,
        'warning_cliente'  => $warning_cliente,
        'message'          => sprintf(__('¡Cupo disponible para el %s!', '_wt'), wt_format_reserva_date($fecha))
    ));
}

// ==========================================
// 7. Funciones Auxiliares de Formato
// ==========================================

/**
 * Formatea una fecha YYYY-MM-DD en texto amigable en español
 *
 * @param string $fecha YYYY-MM-DD
 * @return string Ej: "Sábado, 15 de Noviembre de 2026"
 */
function wt_format_reserva_date($fecha) {
    if (empty($fecha)) {
        return '';
    }
    $timestamp = strtotime($fecha . ' 12:00:00');
    return date_i18n('l, j \d\e F \d\e Y', $timestamp);
}

// ==========================================
// 8. Integración con el Carrito de WooCommerce
// ==========================================

/**
 * Captura los datos de reserva al añadir el producto al carrito
 */
add_filter('woocommerce_add_cart_item_data', 'wt_add_reserva_cart_item_data', 10, 3);
function wt_add_reserva_cart_item_data($cart_item_data, $product_id, $variation_id) {
    if (!empty($_POST['is_reserva']) && $_POST['is_reserva'] == '1' && !empty($_POST['fecha_entrega_reserva'])) {
        $fecha = sanitize_text_field(wp_unslash($_POST['fecha_entrega_reserva']));
        $cart_item_data['is_reserva'] = true;
        $cart_item_data['fecha_entrega_reserva'] = $fecha;
        $cart_item_data['unique_key'] = md5(microtime() . rand());
    }
    return $cart_item_data;
}

/**
 * Muestra la información de la reserva en el carrito y checkout
 */
add_filter('woocommerce_get_item_data', 'wt_display_reserva_item_data_in_cart', 10, 2);
function wt_display_reserva_item_data_in_cart($item_data, $cart_item) {
    if (!empty($cart_item['is_reserva']) && !empty($cart_item['fecha_entrega_reserva'])) {
        $item_data[] = array(
            'key'     => __('Modalidad', '_wt'),
            'value'   => '<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-primary/10 text-primary">Reserva (Pagas 24h antes)</span>',
            'display' => '',
        );
        $item_data[] = array(
            'key'     => __('Fecha de entrega', '_wt'),
            'value'   => '<strong>' . esc_html(wt_format_reserva_date($cart_item['fecha_entrega_reserva'])) . '</strong>',
            'display' => '',
        );
    }
    return $item_data;
}

/**
 * Valida reglas de reserva antes de añadir al carrito
 */
add_filter('woocommerce_add_to_cart_validation', 'wt_validate_cart_reserva_rules', 10, 3);
function wt_validate_cart_reserva_rules($passed, $product_id, $quantity) {
    $is_new_reserva = !empty($_POST['is_reserva']) && $_POST['is_reserva'] == '1';

    if ($is_new_reserva) {
        // 1. Verificar si el cliente ya tiene una reserva activa
        $active = wt_customer_has_active_reserva();
        if ($active['has_active']) {
            wc_add_notice(
                sprintf(
                    __('Ya tienes una reserva activa programada para el %s. La web permite un máximo de 1 reserva por cliente. Si deseas pedidos adicionales, por favor contáctanos por WhatsApp.', '_wt'),
                    wt_format_reserva_date($active['fecha_entrega'])
                ),
                'error'
            );
            return false;
        }

        // 2. Si el carrito ya tiene productos, vaciarlo para que la reserva sea única y dedicada
        if (WC()->cart && !WC()->cart->is_empty()) {
            WC()->cart->empty_cart();
        }
    } else {
        // Si es compra normal y en el carrito había una reserva, se reemplaza por la compra normal
        if (WC()->cart && !WC()->cart->is_empty()) {
            foreach (WC()->cart->get_cart() as $cart_item) {
                if (!empty($cart_item['is_reserva'])) {
                    WC()->cart->empty_cart();
                    break;
                }
            }
        }
    }

    return $passed;
}

// ==========================================
// 9. Guardar Metadatos y Estado en el Pedido
// ==========================================

/**
 * Transfiere la fecha de reserva a cada línea de producto del pedido
 */
add_action('woocommerce_checkout_create_order_line_item', 'wt_add_reserva_to_order_line_item', 10, 4);
function wt_add_reserva_to_order_line_item($item, $cart_item_key, $values, $order) {
    if (!empty($values['is_reserva']) && !empty($values['fecha_entrega_reserva'])) {
        $item->add_meta_data('_is_reserva', '1', true);
        $item->add_meta_data('_fecha_entrega_reserva', $values['fecha_entrega_reserva'], true);
        $item->add_meta_data(__('Fecha de entrega', '_wt'), wt_format_reserva_date($values['fecha_entrega_reserva']), true);
        $item->add_meta_data(__('Modalidad', '_wt'), 'Reserva (Pagar 24h antes por Nequi)', true);
    }
}

/**
 * Si el pedido contiene una reserva, asigna el estado personalizado y metadatos globales
 */
add_action('woocommerce_checkout_create_order', 'wt_mark_order_as_reserva_if_applicable', 20, 2);
function wt_mark_order_as_reserva_if_applicable($order, $data) {
    $is_reserva = false;
    $fecha_reserva = '';

    if (WC()->cart) {
        foreach (WC()->cart->get_cart() as $cart_item) {
            if (!empty($cart_item['is_reserva']) && !empty($cart_item['fecha_entrega_reserva'])) {
                $is_reserva = true;
                $fecha_reserva = $cart_item['fecha_entrega_reserva'];
                break;
            }
        }
    }

    if ($is_reserva && !empty($fecha_reserva)) {
        $order->update_meta_data('_is_reserva', '1');
        $order->update_meta_data('_fecha_entrega_reserva', $fecha_reserva);
        $order->set_status('wc-reserva', sprintf(__('Reserva programada para entrega el %s. Pago pendiente por Nequi 24 horas antes.', '_wt'), wt_format_reserva_date($fecha_reserva)));
    }
}

/**
 * Inyecta variables JS para el frontend en páginas de producto
 */
// ==========================================
// 10. Helpers y Vistas de Carrito / Checkout
// ==========================================

/**
 * Verifica si el carrito actual contiene un producto en reserva y devuelve su fecha
 *
 * @return string|false Fecha YYYY-MM-DD o false
 */
function wt_cart_has_reserva() {
    if (!did_action('woocommerce_load_cart_from_session') && !did_action('woocommerce_cart_loaded_from_session')) {
        if (!function_exists('WC') || !WC()->cart) {
            return false;
        }
    }
    if (function_exists('WC') && WC()->cart) {
        foreach (WC()->cart->get_cart() as $cart_item) {
            if (!empty($cart_item['is_reserva']) && !empty($cart_item['fecha_entrega_reserva'])) {
                return $cart_item['fecha_entrega_reserva'];
            }
        }
    }
    return false;
}

/**
 * Renderiza el banner informativo de Reserva en la página del Carrito
 */
add_action('woocommerce_before_cart', 'wt_render_cart_reserva_banner', 5);
function wt_render_cart_reserva_banner() {
    $fecha_reserva = wt_cart_has_reserva();
    if (!$fecha_reserva) {
        return;
    }
    ?>
    <div class="mb-8 p-5 sm:p-6 bg-primary/[0.07] dark:bg-primary/20 border-2 border-primary/40 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-xl bg-primary text-white flex items-center justify-center text-2xl flex-shrink-0 shadow-md">
                <?php echo wt_get_icon('calendar_month', 'text-2xl'); ?>
            </div>
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-primary text-white mb-1.5">
                    <span><?php esc_html_e('Modalidad: Pedido en Reserva', '_wt'); ?></span>
                </div>
                <h3 class="text-base sm:text-lg font-bold text-on-surface">
                    <?php printf(esc_html__('Fecha de entrega programada: %s', '_wt'), wt_format_reserva_date($fecha_reserva)); ?>
                </h3>
                <p class="text-xs text-secondary mt-1 max-w-xl">
                    <?php esc_html_e('No debes pagar nada en este momento. Tu cupo de horneado en cocina está apartado. El valor total se cancela por Nequi 24 horas antes de la entrega para hornear tu pedido fresco.', '_wt'); ?>
                </p>
            </div>
        </div>
        <div class="flex-shrink-0">
            <a href="<?php echo esc_url(wc_get_checkout_url()); ?>" class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary text-white rounded-xl text-xs font-bold hover:bg-primary-container transition-all shadow-sm">
                <span><?php esc_html_e('Finalizar Reserva', '_wt'); ?></span>
                <?php echo wt_get_icon('arrow_forward', 'text-xs'); ?>
            </a>
        </div>
    </div>
    <?php
}

/**
 * Renderiza el banner informativo de Reserva en el Checkout
 */
add_action('woocommerce_before_checkout_form', 'wt_render_checkout_reserva_banner', 5);
function wt_render_checkout_reserva_banner() {
    $fecha_reserva = wt_cart_has_reserva();
    if (!$fecha_reserva) {
        return;
    }
    ?>
    <div class="mb-8 p-5 sm:p-6 bg-primary/[0.07] dark:bg-primary/20 border-2 border-primary/40 rounded-2xl flex items-start gap-4">
        <div class="w-12 h-12 rounded-xl bg-primary text-white flex items-center justify-center text-2xl flex-shrink-0 shadow-md">
            <?php echo wt_get_icon('calendar_month', 'text-2xl'); ?>
        </div>
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-primary text-white mb-1.5">
                <span><?php esc_html_e('Finalizando Pedido en Reserva', '_wt'); ?></span>
            </div>
            <h3 class="text-base sm:text-lg font-bold text-on-surface">
                <?php printf(esc_html__('Fecha de entrega de tu pedido: %s', '_wt'), wt_format_reserva_date($fecha_reserva)); ?>
            </h3>
            <p class="text-xs text-secondary mt-1 max-w-2xl leading-relaxed">
                <?php esc_html_e('Tu reserva aparta el cupo de horneado en nuestra cocina. Te enviaremos un correo con el recordatorio y datos de Nequi para realizar el pago 24 horas antes de la entrega.', '_wt'); ?>
            </p>
        </div>
    </div>
    <?php
}

/**
 * Validación estricta al procesar el Checkout:
 * Si es una reserva, comprueba que el cliente no tenga ya una reserva activa.
 */
add_action('woocommerce_checkout_process', 'wt_validate_customer_single_reserva_at_checkout');
function wt_validate_customer_single_reserva_at_checkout() {
    $fecha_reserva = wt_cart_has_reserva();
    if (!$fecha_reserva) {
        return; // Es compra normal, no aplica restricción
    }

    $billing_email = isset($_POST['billing_email']) ? sanitize_email(wp_unslash($_POST['billing_email'])) : '';
    $user_id = get_current_user_id();

    $identifier = $user_id ? $user_id : $billing_email;
    if (!empty($identifier)) {
        $check = wt_customer_has_active_reserva($identifier);
        if ($check['has_active']) {
            wc_add_notice(
                sprintf(
                    __('No se puede completar la reserva: Ya cuentas con una reserva activa programada para el %s. Recuerda que la tienda permite máximo 1 reserva activa por cliente. Si deseas pedidos adicionales, por favor contáctanos por WhatsApp.', '_wt'),
                    wt_format_reserva_date($check['fecha_entrega'])
                ),
                'error'
            );
        }
    }
}

/**
 * Personaliza el título del botón de orden en el checkout para reservas
 */
add_filter('woocommerce_order_button_text', 'wt_custom_reserva_order_button_text', 20);
function wt_custom_reserva_order_button_text($text) {
    if (wt_cart_has_reserva()) {
        return __('CONFIRMAR RESERVA', '_wt');
    }
    return $text;
}

/**
 * Personaliza los textos del método de pago para pedidos en reserva
 */
add_filter('woocommerce_gateway_title', 'wt_custom_reserva_gateway_title', 20, 2);
function wt_custom_reserva_gateway_title($title, $gateway_id) {
    if (wt_cart_has_reserva()) {
        if ($gateway_id === 'bacs' || $gateway_id === 'cod' || $gateway_id === 'cheque') {
            return __('Reserva (Pagas 24h antes por Nequi)', '_wt');
        }
    }
    return $title;
}

add_filter('woocommerce_gateway_description', 'wt_custom_reserva_gateway_description', 20, 2);
function wt_custom_reserva_gateway_description($description, $gateway_id) {
    if ($fecha = wt_cart_has_reserva()) {
        return sprintf(
            __('Tu cupo de horneado quedará asegurado para el %s. No debes pagar nada hoy; 24 horas antes de la entrega te notificaremos para transferir el valor por Nequi e iniciar la preparación.', '_wt'),
            wt_format_reserva_date($fecha)
        );
    }
    return $description;
}

/**
 * Inyecta variables JS para el frontend en páginas de producto
 */
add_action('wp_enqueue_scripts', 'wt_enqueue_reserva_scripts', 25);
function wt_enqueue_reserva_scripts() {
    if (is_product()) {
        wp_localize_script('wt-product', 'wt_reservas_data', array(
            'ajax_url'   => admin_url('admin-ajax.php'),
            'min_dias'   => WT_RESERVA_MIN_DIAS,
            'max_dias'   => WT_RESERVA_MAX_DIAS,
            'i18n'       => array(
                'checking'    => __('Verificando cupos de horneado...', '_wt'),
                'select_date' => __('Elige una fecha para reservar', '_wt'),
                'confirm_btn' => __('Confirmar Reserva para el %s', '_wt'),
            )
        ));
    }
}

// ==========================================
// 11. Panel de Administración de WooCommerce
// ==========================================

/**
 * Añade la columna "Fecha de Entrega" al listado de pedidos en el admin (Legacy & HPOS)
 */
add_filter('manage_edit-shop_order_columns', 'wt_add_order_reserva_column', 20);
add_filter('manage_woocommerce_page_wc-orders_columns', 'wt_add_order_reserva_column', 20);
function wt_add_order_reserva_column($columns) {
    $new_columns = array();
    foreach ($columns as $key => $column) {
        $new_columns[$key] = $column;
        if ('order_status' === $key) {
            $new_columns['reserva_entrega'] = __('Fecha de Entrega', '_wt');
        }
    }
    if (!isset($new_columns['reserva_entrega'])) {
        $new_columns['reserva_entrega'] = __('Fecha de Entrega', '_wt');
    }
    return $new_columns;
}

/**
 * Muestra el contenido de la columna "Fecha de Entrega" en el listado de pedidos
 */
add_action('manage_shop_order_posts_custom_column', 'wt_render_order_reserva_column', 20, 2);
add_action('manage_woocommerce_page_wc-orders_custom_column', 'wt_render_order_reserva_column_hpos', 20, 2);

function wt_render_order_reserva_column($column, $post_id) {
    if ('reserva_entrega' === $column) {
        $order = wc_get_order($post_id);
        if ($order) {
            wt_display_reserva_column_content($order);
        }
    }
}

function wt_render_order_reserva_column_hpos($column, $order) {
    if ('reserva_entrega' === $column && $order) {
        wt_display_reserva_column_content($order);
    }
}

function wt_display_reserva_column_content($order) {
    $is_reserva = $order->get_meta('_is_reserva') === '1';
    $fecha = $order->get_meta('_fecha_entrega_reserva');

    if ($is_reserva && !empty($fecha)) {
        echo '<span style="display:inline-flex; align-items:center; gap:5px; padding:3px 9px; border-radius:6px; font-weight:700; font-size:11px; background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; white-space:nowrap;">';
        echo '📅 ' . esc_html(wt_format_reserva_date($fecha));
        echo '</span>';
    } else {
        echo '<span style="color:#94a3b8; font-size:11px;">' . esc_html__('Entrega habitual', '_wt') . '</span>';
    }
}

/**
 * Muestra una tarjeta destacada con los detalles de la reserva en el detalle del pedido
 */
add_action('woocommerce_admin_order_data_after_order_details', 'wt_render_order_reserva_admin_metabox');
function wt_render_order_reserva_admin_metabox($order) {
    if (!$order || $order->get_meta('_is_reserva') !== '1') {
        return;
    }

    $fecha = $order->get_meta('_fecha_entrega_reserva');
    if (empty($fecha)) return;

    $fecha_formateada = wt_format_reserva_date($fecha);
    $fecha_limite = date_i18n('l, j \d\e F (24 horas antes)', strtotime($fecha . ' -1 day'));
    ?>
    <div class="order_data_column" style="width:100%; margin-top:15px; padding:16px 20px; background:#fff1f2; border:2px solid #fda4af; border-radius:10px; clear:both;">
        <h3 style="margin:0 0 10px 0; color:#9f1239; font-size:14px; font-weight:bold; display:flex; align-items:center; gap:8px;">
            <span>🎂 PEDIDO EN MODALIDAD RESERVA</span>
        </h3>
        <p style="margin:5px 0; font-size:13px; color:#1e293b;">
            <strong>📅 Fecha de entrega programada:</strong> <?php echo esc_html($fecha_formateada); ?>
        </p>
        <p style="margin:5px 0; font-size:13px; color:#1e293b;">
            <strong>⏰ Fecha límite de pago por Nequi:</strong> <?php echo esc_html($fecha_limite); ?>
        </p>
        <p style="margin:10px 0 0 0; font-size:12px; color:#64748b; line-height:1.5;">
            <em>Instrucción operativa: El cliente debe transferir el valor por Nequi antes de la fecha límite. Al verificar el dinero en la app Nequi, cambie el estado a <strong>"Pago recibido - Horneando"</strong>. Si vencen las 24 horas sin pago, cambie el estado a <strong>"Cancelado"</strong>.</em>
        </p>
    </div>
    <?php
}

// ==========================================
// 12. Notificaciones por Correo de la Reserva
// ==========================================

/**
 * Inserta los datos clave de la reserva en todos los correos de WooCommerce
 */
add_action('woocommerce_email_order_meta', 'wt_add_reserva_info_to_email', 10, 3);
function wt_add_reserva_info_to_email($order, $sent_to_admin, $plain_text) {
    if (!$order || $order->get_meta('_is_reserva') !== '1') {
        return;
    }
    $fecha = $order->get_meta('_fecha_entrega_reserva');
    if (empty($fecha)) return;

    $fecha_formateada = wt_format_reserva_date($fecha);
    $fecha_limite = date_i18n('l, j \d\e F', strtotime($fecha . ' -1 day'));

    if ($plain_text) {
        echo "\n" . "========================================\n";
        echo "DATOS DE TU RESERVA HEARTMADE\n";
        echo "Fecha de entrega: " . $fecha_formateada . "\n";
        echo "Fecha límite de pago (24h antes): " . $fecha_limite . "\n";
        echo "Instrucciones: Recuerda transferir por Nequi antes de la fecha límite y enviar el comprobante a nuestro WhatsApp para iniciar el horneado de tu pedido fresco.\n";
        echo "========================================\n\n";
    } else {
        ?>
        <div style="margin: 24px 0; padding: 20px; background-color: #fef2f2; border: 2px solid #fecaca; border-radius: 12px; font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif;">
            <h3 style="margin: 0 0 10px 0; color: #b91c1c; font-size: 16px; font-weight: bold;">
                📅 ¡Tu reserva está apartada!
            </h3>
            <p style="margin: 5px 0; font-size: 14px; color: #1f2937;">
                <strong>Fecha de entrega programada:</strong> <?php echo esc_html($fecha_formateada); ?>
            </p>
            <p style="margin: 5px 0; font-size: 14px; color: #1f2937;">
                <strong>Fecha límite de pago (24 horas antes):</strong> <?php echo esc_html($fecha_limite); ?>
            </p>
            <p style="margin: 12px 0 0 0; font-size: 12px; color: #4b5563; line-height: 1.5;">
                <em>No realizaste ningún pago al reservar. Recuerda transferir el total al Nequi de Heartmade a más tardar el <?php echo esc_html($fecha_limite); ?> y enviar el comprobante a nuestro WhatsApp para que Eliana y su equipo inicien el horneado.</em>
            </p>
        </div>
        <?php
    }
}

/**
 * Dispara el correo de confirmación al cliente cuando el pedido se crea como wc-reserva
 */
add_action('woocommerce_order_status_reserva', 'wt_trigger_reserva_customer_notification', 10, 2);
function wt_trigger_reserva_customer_notification($order_id, $order) {
    if (!$order_id) return;
    $mailer = WC()->mailer();
    if ($mailer) {
        $notification = $mailer->get_emails()['WC_Email_Customer_On_Hold_Order'] ?? null;
        if ($notification) {
            $notification->trigger($order_id);
        }
    }
}

/**
 * Personaliza el asunto y encabezado del correo para reservas
 */
add_filter('woocommerce_email_subject_customer_on_hold_order', 'wt_reserva_email_subject_filter', 20, 2);
function wt_reserva_email_subject_filter($subject, $order) {
    if ($order && $order->get_meta('_is_reserva') === '1') {
        $fecha = $order->get_meta('_fecha_entrega_reserva');
        return sprintf(
            __('¡Tu reserva en %s para el %s ha sido confirmada! 🎂', '_wt'),
            get_bloginfo('name'),
            $fecha ? date_i18n('j M', strtotime($fecha)) : ''
        );
    }
    return $subject;
}

add_filter('woocommerce_email_heading_customer_on_hold_order', 'wt_reserva_email_heading_filter', 20, 2);
function wt_reserva_email_heading_filter($heading, $order) {
    if ($order && $order->get_meta('_is_reserva') === '1') {
        return __('¡Tu reserva ha sido apartada con éxito!', '_wt');
    }
    return $heading;
}




