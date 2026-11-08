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
