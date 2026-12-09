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
if (!defined('WT_RESERVA_MAX_ACTIVAS_CLIENTE')) {
    define('WT_RESERVA_MAX_ACTIVAS_CLIENTE', 3); // Máximo de reservas activas (sin pagar) por cliente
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
// 5. Regla: Máximo 3 Reservas Activas por Cliente
// ==========================================

/**
 * Verifica si un cliente alcanzó el límite de reservas activas (sin pagar, pendientes de entrega)
 *
 * @param int|string|null $user_or_email ID de usuario o correo electrónico
 * @return array ['has_active' => bool, 'active_count' => int, 'max_allowed' => int, 'order_id' => int|null, 'fecha_entrega' => string|null]
 */
function wt_customer_has_active_reserva($user_or_email = null) {
    $max_allowed = WT_RESERVA_MAX_ACTIVAS_CLIENTE;
    $empty_result = array(
        'has_active'    => false,
        'active_count'  => 0,
        'max_allowed'   => $max_allowed,
        'order_id'      => null,
        'fecha_entrega' => null,
    );

    if (empty($user_or_email)) {
        if (is_user_logged_in()) {
            $user_or_email = get_current_user_id();
        } else {
            return $empty_result;
        }
    }

    $args = array(
        'status' => array('wc-reserva'),
        'limit'  => -1,
    );

    if (is_numeric($user_or_email)) {
        $args['customer_id'] = absint($user_or_email);
    } elseif (is_email($user_or_email)) {
        $args['billing_email'] = sanitize_email($user_or_email);
    } else {
        return $empty_result;
    }

    $orders = wc_get_orders($args);
    $active_count = 0;
    $first_order_id = null;
    $first_fecha = null;
    $hoy = date_i18n('Y-m-d');

    if (!empty($orders)) {
        foreach ($orders as $order) {
            $fecha_entrega = $order->get_meta('_fecha_entrega_reserva');
            // Solo cuenta si la fecha de entrega aún no ha pasado (o si no tiene fecha fijada)
            if (empty($fecha_entrega) || $fecha_entrega >= $hoy) {
                $active_count++;
                if ($first_order_id === null) {
                    $first_order_id = $order->get_id();
                    $first_fecha = $fecha_entrega;
                }
            }
        }
    }

    return array(
        'has_active'    => ($active_count >= $max_allowed),
        'active_count'  => $active_count,
        'max_allowed'   => $max_allowed,
        'order_id'      => $first_order_id,
        'fecha_entrega' => $first_fecha,
    );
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

    // Verificar si el usuario alcanzó el límite de reservas activas (si está logueado)
    $active_check = wt_customer_has_active_reserva();
    $warning_cliente = '';
    if ($active_check['has_active']) {
        $warning_cliente = sprintf(
            __('Nota: Ya tienes %1$d de %2$d reservas activas sin pagar. Al pagar una de tus reservas se libera un cupo para una nueva.', '_wt'),
            $active_check['active_count'],
            $active_check['max_allowed']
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
    $is_buy_now = !empty($_POST['wt_buy_now']) && $_POST['wt_buy_now'] == '1';
    $is_reserva_request = !empty($_POST['is_reserva']) && $_POST['is_reserva'] == '1';

    if ($is_buy_now) {
        $cart_item_data['is_buy_now'] = true;
        $cart_item_data['is_direct_checkout'] = true;
        $cart_item_data['unique_key'] = md5(microtime() . rand());
    } elseif ($is_reserva_request) {
        $cart_item_data['is_reserva'] = true;
        if (!empty($_POST['fecha_entrega_reserva'])) {
            $fecha = sanitize_text_field(wp_unslash($_POST['fecha_entrega_reserva']));
            $cart_item_data['fecha_entrega_reserva'] = $fecha;
        }
    }
    return $cart_item_data;
}

/**
 * Muestra la información de la reserva en el carrito y checkout
 */
add_filter('woocommerce_get_item_data', 'wt_display_reserva_item_data_in_cart', 10, 2);
function wt_display_reserva_item_data_in_cart($item_data, $cart_item) {
    if (!empty($cart_item['is_reserva'])) {
        $item_data[] = array(
            'key'     => __('Modalidad', '_wt'),
            'value'   => '<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-primary/10 text-primary">Reserva (Pagas 24h antes)</span>',
            'display' => '',
        );
        if (!empty($cart_item['fecha_entrega_reserva'])) {
            $item_data[] = array(
                'key'     => __('Fecha de entrega', '_wt'),
                'value'   => '<strong>' . esc_html(wt_format_reserva_date($cart_item['fecha_entrega_reserva'])) . '</strong>',
                'display' => '',
            );
        }
    }
    return $item_data;
}

/**
 * Valida reglas de reserva antes de añadir al carrito (Permite convivencia estilo AliExpress)
 */
add_filter('woocommerce_add_to_cart_validation', 'wt_validate_cart_reserva_rules', 10, 3);
function wt_validate_cart_reserva_rules($passed, $product_id, $quantity) {
    $is_new_reserva = !empty($_POST['is_reserva']) && $_POST['is_reserva'] == '1';

    if ($is_new_reserva) {
        // 1. Verificar si el cliente alcanzó el máximo de reservas activas sin pagar
        $active = wt_customer_has_active_reserva();
        if ($active['has_active']) {
            wc_add_notice(
                sprintf(
                    __('Ya tienes el máximo de %1$d reservas activas pendientes de pago (%2$d/%1$d). Cuando pagues alguna de ellas se liberará un cupo automáticamente. Si necesitas más pedidos, escríbenos por WhatsApp.', '_wt'),
                    $active['max_allowed'],
                    $active['active_count']
                ),
                'error'
            );
            return false;
        }

        // 2. Si el carrito ya tiene una reserva con OTRA fecha, bloquear
        $nueva_fecha = isset($_POST['fecha_entrega_reserva']) ? sanitize_text_field(wp_unslash($_POST['fecha_entrega_reserva'])) : '';
        if (WC()->cart && !WC()->cart->is_empty()) {
            foreach (WC()->cart->get_cart() as $cart_item) {
                if (!empty($cart_item['is_reserva']) && !empty($cart_item['fecha_entrega_reserva'])) {
                    if ($nueva_fecha && $cart_item['fecha_entrega_reserva'] !== $nueva_fecha) {
                        wc_add_notice(
                            sprintf(
                                __('Tu carrito ya contiene una reserva para el %s. Para reservar para una fecha diferente, tramita o elimina la reserva actual.', '_wt'),
                                wt_format_reserva_date($cart_item['fecha_entrega_reserva'])
                            ),
                            'error'
                        );
                        return false;
                    }
                }
            }
        }

        // Al añadir una reserva, activar el grupo de reserva en sesión
        if (function_exists('WC') && WC()->session) {
            WC()->session->set('wt_active_cart_group', 'reserva');
        }
    } else {
        // Al añadir producto normal, si no había grupo seleccionado, activar normal
        if (function_exists('WC') && WC()->session) {
            if (!WC()->session->get('wt_active_cart_group')) {
                WC()->session->set('wt_active_cart_group', 'normal');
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
    if (!empty($values['is_reserva'])) {
        $fecha = !empty($values['fecha_entrega_reserva']) ? $values['fecha_entrega_reserva'] : (!empty($_POST['delivery_date']) ? sanitize_text_field(wp_unslash($_POST['delivery_date'])) : '');
        $item->add_meta_data('_is_reserva', '1', true);
        if ($fecha) {
            $item->add_meta_data('_fecha_entrega_reserva', $fecha, true);
            $item->add_meta_data(__('Fecha de entrega', '_wt'), wt_format_reserva_date($fecha), true);
        }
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
            if (!empty($cart_item['is_reserva'])) {
                $is_reserva = true;
                if (!empty($cart_item['fecha_entrega_reserva'])) {
                    $fecha_reserva = $cart_item['fecha_entrega_reserva'];
                }
                break;
            }
        }
    }

    // Si la fecha no venía fijada previamente pero se eligió en Checkout ($_POST['delivery_date'])
    if ($is_reserva && empty($fecha_reserva) && !empty($_POST['delivery_date'])) {
        $fecha_reserva = sanitize_text_field(wp_unslash($_POST['delivery_date']));
    }

    if ($is_reserva) {
        $order->update_meta_data('_is_reserva', '1');
        if (!empty($fecha_reserva)) {
            $order->update_meta_data('_fecha_entrega_reserva', $fecha_reserva);
            $order->update_meta_data('Fecha de entrega', $fecha_reserva);
            $note = sprintf(__('Reserva programada para entrega el %s. Pago pendiente por Nequi 24 horas antes.', '_wt'), wt_format_reserva_date($fecha_reserva));
        } else {
            $note = __('Reserva confirmada. Pago pendiente por Nequi 24 horas antes de la entrega.', '_wt');
        }
        $order->set_status('wc-reserva', $note);
    }
}

/**
 * Evita que la pasarela BACS sobrescriba el estado 'wc-reserva' a 'on-hold' al procesar el pago
 */
add_filter('woocommerce_bacs_process_payment_order_status', 'wt_keep_reserva_status_on_bacs', 20, 2);
function wt_keep_reserva_status_on_bacs($status, $order) {
    if ($order instanceof WC_Order && $order->get_meta('_is_reserva') === '1') {
        return 'reserva';
    }
    return $status;
}

/**
 * Inyecta variables JS para el frontend en páginas de producto
 */
/**
 * Renderiza una fila de producto en la tabla del carrito (Compartida por grupos estilo AliExpress)
 */
function wt_render_cart_item_row($cart_item_key, $cart_item, $group_type = 'normal', $show_radio = false, $is_active = true) {
    $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'] ?? null, $cart_item, $cart_item_key);

    if (!$_product || !is_object($_product) || !$_product->exists() || empty($cart_item['quantity']) || $cart_item['quantity'] <= 0 || !apply_filters('woocommerce_cart_item_visible', true, $cart_item, $cart_item_key)) {
        return;
    }

    $product_id = apply_filters('woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key);
    $product_name = apply_filters('woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key);
    $product_permalink = apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
    ?>
    <tr class="woocommerce-cart-form__cart-item bg-white dark:bg-slate-900/50 rounded-xl transition-shadow hover:shadow-xs <?php echo esc_attr(apply_filters('woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key)); ?>">
        <td class="px-3 sm:px-4 py-4 sm:py-5 rounded-l-xl product-name" data-title="<?php esc_attr_e('Product', 'woocommerce'); ?>">
            <div class="flex items-center gap-3 sm:gap-3.5">
                <?php if ($show_radio): ?>
                    <label class="flex items-center justify-center cursor-pointer flex-shrink-0 mr-0.5">
                        <input type="radio" 
                            name="wt_cart_group_select" 
                            value="<?php echo esc_attr($group_type); ?>" 
                            <?php checked($is_active); ?> 
                            class="w-4.5 h-4.5 text-primary border-slate-300 focus:ring-primary focus:ring-offset-1 radio-cart-group cursor-pointer transition-all">
                    </label>
                <?php endif; ?>

                <div class="w-20 h-20 sm:w-22 sm:h-22 flex-shrink-0 rounded-xl overflow-hidden border border-slate-100 dark:border-slate-800 shadow-2xs bg-slate-50 dark:bg-slate-800/60">
                    <?php
                    $thumbnail = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image('woocommerce_thumbnail', array('class' => 'w-full h-full object-cover')), $cart_item, $cart_item_key);
                    if (!$product_permalink) {
                        echo $thumbnail;
                    } else {
                        printf('<a href="%s" class="block w-full h-full">%s</a>', esc_url($product_permalink), $thumbnail);
                    }
                    ?>
                </div>
                <div class="min-w-0 flex-1">
                    <?php
                    if ($_product->is_type('variation') && $_product->get_parent_id()) {
                        $parent_product = wc_get_product($_product->get_parent_id());
                        $product_name = $parent_product ? $parent_product->get_name() : $_product->get_name();
                    } else {
                        $product_name = $_product->get_name();
                    }
                    $product_name = mb_convert_case($product_name, MB_CASE_TITLE, 'UTF-8');

                    if (!$product_permalink) {
                        echo wp_kses_post('<p class="text-on-surface font-bold text-base sm:text-lg leading-snug">' . $product_name . '</p>');
                    } else {
                        echo wp_kses_post(sprintf(
                            '<a href="%s" class="text-on-surface font-bold text-base sm:text-lg hover:text-primary transition-colors leading-snug line-clamp-2">%s</a>',
                            esc_url($product_permalink),
                            $product_name
                        ));
                    }

                    do_action('woocommerce_after_cart_item_name', $cart_item, $cart_item_key);

                    $item_data = array();
                    if (!empty($cart_item['variation']) && is_array($cart_item['variation'])) {
                        foreach ($cart_item['variation'] as $name => $value) {
                            $taxonomy = wc_attribute_taxonomy_name(str_replace('attribute_pa_', '', urldecode($name)));
                            if (taxonomy_exists($taxonomy)) {
                                $term = get_term_by('slug', $value, $taxonomy);
                                if (!is_wp_error($term) && $term && $term->name) {
                                    $value = $term->name;
                                }
                                $label = wc_attribute_label($taxonomy);
                            } else {
                                $value = apply_filters('woocommerce_variation_option_name', $value, null, $taxonomy, $_product);
                                $label = wc_attribute_label(str_replace('attribute_', '', $name), $_product);
                            }
                            if ('' === $value) continue;
                            $item_data[] = $label . ': ' . $value;
                        }
                    } elseif ($_product->is_type('simple')) {
                        $subtitle = function_exists('wt_get_product_card_subtitle') ? wt_get_product_card_subtitle($_product) : '';
                        if ($subtitle) {
                            $item_data[] = $subtitle;
                        }
                    }

                    if (!empty($item_data)) {
                        echo '<div class="flex flex-wrap gap-1.5 mt-1.5 cart-item-variations">';
                        foreach ($item_data as $data_str) {
                            echo '<span class="inline-block px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800/80 text-xs sm:text-sm font-medium text-secondary">';
                            echo esc_html($data_str);
                            echo '</span>';
                        }
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>
        </td>

        <td class="px-3 sm:px-4 py-4 sm:py-5 text-secondary text-sm sm:text-base font-medium product-price" data-title="<?php esc_attr_e('Price', 'woocommerce'); ?>">
            <?php echo apply_filters('woocommerce_cart_item_price', WC()->cart->get_product_price($_product), $cart_item, $cart_item_key); ?>
        </td>

        <td class="px-3 sm:px-4 py-4 sm:py-5 text-center product-quantity" data-title="<?php esc_attr_e('Quantity', 'woocommerce'); ?>">
            <?php
            if ($_product->is_sold_individually()) {
                $min_quantity = 1;
                $max_quantity = 1;
            } else {
                $min_quantity = 1;
                $max_quantity = $_product->get_max_purchase_quantity();
            }

            $product_quantity = woocommerce_quantity_input(
                array(
                    'input_name'   => "cart[{$cart_item_key}][qty]",
                    'input_value'  => $cart_item['quantity'],
                    'max_value'    => $max_quantity,
                    'min_value'    => $min_quantity,
                    'product_name' => $product_name,
                ),
                $_product,
                false
            );

            echo apply_filters('woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item);
            ?>
        </td>

        <td class="px-3 sm:px-4 py-4 sm:py-5 text-right text-on-surface font-bold text-base sm:text-lg product-subtotal" data-title="<?php esc_attr_e('Total', 'woocommerce'); ?>" data-cart-key="<?php echo esc_attr($cart_item_key); ?>">
            <?php echo apply_filters('woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal($_product, $cart_item['quantity']), $cart_item, $cart_item_key); ?>
        </td>

        <td class="px-3 sm:px-4 py-4 sm:py-5 rounded-r-xl text-right product-remove">
            <?php
            echo apply_filters(
                'woocommerce_cart_item_remove_link',
                sprintf(
                    '<a href="%s" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-all" aria-label="%s" data-product_id="%s" data-product_sku="%s">' . wt_get_icon('delete', 'text-lg') . '</a>',
                    esc_url(wc_get_cart_remove_url($cart_item_key)),
                    esc_attr(sprintf(__('Remove %s from cart', 'woocommerce'), wp_strip_all_tags($product_name))),
                    esc_attr($product_id),
                    esc_attr($_product->get_sku())
                ),
                $cart_item_key
            );
            ?>
        </td>
    </tr>
    <?php
}

// ==========================================
// 10. Helpers y Vistas de Carrito / Checkout (Estilo AliExpress)
// ==========================================

/**
 * Clasifica los artículos del carrito en dos grupos: Normales y Reservas
 */
function wt_get_cart_groups() {
    $normal_items = array();
    $reserva_items = array();
    $reserva_date = '';
    $normal_subtotal = 0;
    $reserva_subtotal = 0;

    if (function_exists('WC') && WC()->cart) {
        $cart_contents = WC()->cart->get_cart();
        foreach ($cart_contents as $cart_item_key => $cart_item) {
            // Validar y asegurar hidratación de $_product
            $_product = isset($cart_item['data']) && is_object($cart_item['data']) ? $cart_item['data'] : null;

            if (!$_product || !$_product->exists()) {
                $prod_id = !empty($cart_item['variation_id']) ? $cart_item['variation_id'] : ($cart_item['product_id'] ?? 0);
                if ($prod_id) {
                    $_product = wc_get_product($prod_id);
                    if ($_product && $_product->exists()) {
                        WC()->cart->cart_contents[$cart_item_key]['data'] = $_product;
                        $cart_item['data'] = $_product;
                    }
                }
            }

            // Si el producto sigue sin existir o la cantidad es inválida, purgar ítem fantasma de la sesión
            if (!$_product || !is_object($_product) || !$_product->exists() || empty($cart_item['quantity']) || $cart_item['quantity'] <= 0) {
                WC()->cart->remove_cart_item($cart_item_key);
                continue;
            }

            // Verificar visibilidad del ítem
            if (!apply_filters('woocommerce_cart_item_visible', true, $cart_item, $cart_item_key)) {
                continue;
            }

            $line_total = isset($cart_item['line_total']) ? floatval($cart_item['line_total']) : 0;
            if (!empty($cart_item['is_reserva'])) {
                $reserva_items[$cart_item_key] = $cart_item;
                $reserva_subtotal += $line_total;
                if (empty($reserva_date) && !empty($cart_item['fecha_entrega_reserva'])) {
                    $reserva_date = $cart_item['fecha_entrega_reserva'];
                }
            } else {
                $normal_items[$cart_item_key] = $cart_item;
                $normal_subtotal += $line_total;
            }
        }
    }

    $has_normal = !empty($normal_items);
    $has_reserva = !empty($reserva_items);

    return array(
        'has_normal'       => $has_normal,
        'has_reserva'      => $has_reserva,
        'both'             => ($has_normal && $has_reserva),
        'normal_items'     => $normal_items,
        'reserva_items'    => $reserva_items,
        'normal_count'     => count($normal_items),
        'reserva_count'    => count($reserva_items),
        'reserva_date'     => $reserva_date,
        'normal_subtotal'  => $normal_subtotal,
        'reserva_subtotal' => $reserva_subtotal,
    );
}

/**
 * Obtiene el grupo actualmente activo en el carrito ('normal' o 'reserva')
 */
function wt_get_active_cart_group() {
    $groups = wt_get_cart_groups();

    // Si solo hay uno de los dos, se auto-selecciona
    if ($groups['has_reserva'] && !$groups['has_normal']) {
        return 'reserva';
    }
    if ($groups['has_normal'] && !$groups['has_reserva']) {
        return 'normal';
    }

    // Si hay ambos, consultar la sesión
    if (function_exists('WC') && WC()->session) {
        $saved = WC()->session->get('wt_active_cart_group');
        if ($saved === 'reserva' && $groups['has_reserva']) {
            return 'reserva';
        }
        if ($saved === 'normal' && $groups['has_normal']) {
            return 'normal';
        }
    }

    return 'normal';
}

/**
 * Endpoint AJAX para cambiar el grupo activo del carrito (Estilo AliExpress)
 */
add_action('wp_ajax_wt_switch_cart_group', 'wt_ajax_switch_cart_group');
add_action('wp_ajax_nopriv_wt_switch_cart_group', 'wt_ajax_switch_cart_group');

function wt_ajax_switch_cart_group() {
    $group = isset($_POST['group']) ? sanitize_text_field(wp_unslash($_POST['group'])) : 'normal';
    if (!in_array($group, array('normal', 'reserva'), true)) {
        $group = 'normal';
    }

    if (function_exists('WC') && WC()->session) {
        WC()->session->set('wt_active_cart_group', $group);
    }

    $groups = wt_get_cart_groups();
    $subtotal = ($group === 'reserva') ? $groups['reserva_subtotal'] : $groups['normal_subtotal'];
    $count = ($group === 'reserva') ? $groups['reserva_count'] : $groups['normal_count'];

    wp_send_json_success(array(
        'active_group'     => $group,
        'summary_title'    => ($group === 'reserva') ? __('Resumen de la reserva', '_wt') : __('Resumen del pedido', '_wt'),
        'subtotal_html'    => wc_price($subtotal),
        'items_count'      => $count,
        'button_text'      => ($group === 'reserva') ? __('Finalizar Reserva', '_wt') : __('Finalizar Compra', '_wt'),
        'is_reserva'       => ($group === 'reserva'),
        'reserva_date'     => $groups['reserva_date'] ? wt_format_reserva_date($groups['reserva_date']) : '',
    ));
}

/**
 * Restaura los artículos aparcados del carrito persistente cuando corresponde
 */
function wt_restore_persistent_cart_backup() {
    if (!function_exists('WC') || !WC()->cart || !WC()->session) {
        return false;
    }

    $backup = WC()->session->get('wt_persistent_cart_backup') ?: WC()->session->get('wt_parked_cart_items');
    if (empty($backup) || !is_array($backup)) {
        return false;
    }

    $restored = false;
    foreach ($backup as $key => $cart_item) {
        if (!isset(WC()->cart->cart_contents[$key])) {
            if (empty($cart_item['data']) || !is_object($cart_item['data']) || !$cart_item['data']->exists()) {
                $prod_id = !empty($cart_item['variation_id']) ? $cart_item['variation_id'] : ($cart_item['product_id'] ?? 0);
                if ($prod_id) {
                    $cart_item['data'] = wc_get_product($prod_id);
                }
            }
            if (!empty($cart_item['data']) && is_object($cart_item['data']) && $cart_item['data']->exists()) {
                WC()->cart->cart_contents[$key] = $cart_item;
                $restored = true;
            }
        }
    }

    WC()->session->__unset('wt_persistent_cart_backup');
    WC()->session->__unset('wt_parked_cart_items');
    WC()->session->__unset('wt_direct_checkout_key');
    WC()->session->__unset('wt_buy_now_item_key');
    WC()->session->__unset('wt_reserva_item_key');

    if ($restored) {
        WC()->cart->set_session();
        WC()->cart->calculate_totals();
    }

    return $restored;
}

/**
 * Red de seguridad en Thank You para restaurar el otro grupo del carrito si quedó aparcado
 */
add_action('woocommerce_thankyou', 'wt_restore_parked_items_on_thankyou', 5, 1);
function wt_restore_parked_items_on_thankyou($order_id) {
    wt_restore_persistent_cart_backup();
}

/**
 * Manejo de "Aparcado" de productos al ir a Checkout y Restauración en Carrito (Estilo AliExpress / Comprar ahora)
 */
add_action('template_redirect', 'wt_handle_checkout_cart_parking', 5);
function wt_handle_checkout_cart_parking() {
    if (!function_exists('WC') || !WC()->cart || !WC()->session) return;

    // CASO 1: En Checkout (no página de gracias) -> Aislamiento por "Comprar ahora" o por grupo activo (Normal vs Reserva)
    if (is_checkout() && !is_order_received_page()) {
        $direct_key = WC()->session->get('wt_direct_checkout_key') ?: WC()->session->get('wt_buy_now_item_key');

        // Subcaso 1A: "Comprar ahora" (aísla ese único ítem y respalda todo lo demás)
        if ($direct_key && isset(WC()->cart->get_cart()[$direct_key])) {
            $parked = array();
            foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
                if ($cart_item_key !== $direct_key) {
                    $parked[$cart_item_key] = $cart_item;
                    WC()->cart->remove_cart_item($cart_item_key);
                }
            }
            if (!empty($parked)) {
                $prev_backup = WC()->session->get('wt_persistent_cart_backup') ?: array();
                WC()->session->set('wt_persistent_cart_backup', array_merge($prev_backup, $parked));
            }

            WC()->session->set('wt_active_cart_group', 'normal');
            WC()->cart->set_session();
            WC()->cart->calculate_totals();
            return;
        }

        // Subcaso 1B: Checkout desde Carrito con ambos grupos (Normal + Reserva) -> Aísla solo el grupo activo
        $groups = wt_get_cart_groups();
        if (!empty($groups['both'])) {
            $active_group = wt_get_active_cart_group();
            $parked = array();
            foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
                $is_reserva_item = !empty($cart_item['is_reserva']);
                $belongs_to_inactive = ($active_group === 'normal' && $is_reserva_item)
                    || ($active_group === 'reserva' && !$is_reserva_item);

                if ($belongs_to_inactive) {
                    $parked[$cart_item_key] = $cart_item;
                    WC()->cart->remove_cart_item($cart_item_key);
                }
            }
            if (!empty($parked)) {
                $prev_backup = WC()->session->get('wt_persistent_cart_backup') ?: array();
                WC()->session->set('wt_persistent_cart_backup', array_merge($prev_backup, $parked));
                WC()->cart->set_session();
                WC()->cart->calculate_totals();
            }
        }
        return;
    }

    // CASO 1.5: Editando dirección desde Checkout / Reserva -> Conservar producto directo y respaldo del carrito
    $is_from_checkout_param = (isset($_GET['from_checkout']) && (string) $_GET['from_checkout'] === '1')
        || (isset($_POST['from_checkout']) && (string) $_POST['from_checkout'] === '1');
    if ($is_from_checkout_param && function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('edit-address')) {
        return;
    }

    // CASO 2: Fuera de Checkout (Carrito, Tienda, Home, Producto, Página de Gracias, etc.)
    // Purgar únicamente ítems temporales de "Comprar ahora" (NUNCA purgar reservas del carrito) y restaurar lo aparcado.
    $has_direct_item = false;
    foreach (WC()->cart->get_cart() as $cart_key => $cart_item) {
        if (!empty($cart_item['is_direct_checkout']) || !empty($cart_item['is_buy_now'])) {
            WC()->cart->remove_cart_item($cart_key);
            $has_direct_item = true;
        }
    }

    $restored = wt_restore_persistent_cart_backup();
    if (!$restored && $has_direct_item) {
        WC()->cart->set_session();
        WC()->cart->calculate_totals();
    }

    WC()->session->__unset('wt_direct_checkout_key');
    WC()->session->__unset('wt_buy_now_item_key');
    WC()->session->__unset('wt_reserva_item_key');

    // Validar que wt_active_cart_group sea coherente con el carrito actual sin forzarlo a 'normal' si solo hay reservas
    $groups = wt_get_cart_groups();
    $saved_group = WC()->session->get('wt_active_cart_group');
    if ($saved_group === 'reserva' && empty($groups['has_reserva'])) {
        WC()->session->__unset('wt_active_cart_group');
    } elseif ($saved_group === 'normal' && empty($groups['has_normal'])) {
        WC()->session->__unset('wt_active_cart_group');
    }
}

/**
 * Captura y aislamiento exclusivo para "Comprar ahora": respalda el carrito persistente (normal + reservas)
 */
add_action('woocommerce_add_to_cart', 'wt_handle_buy_now_session', 20, 6);
function wt_handle_buy_now_session($cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data) {
    $is_buy_now = !empty($cart_item_data['is_buy_now']) || (!empty($_POST['wt_buy_now']) && $_POST['wt_buy_now'] == '1');

    if ($is_buy_now) {
        if (function_exists('WC') && WC()->session && WC()->cart) {
            // Respaldar cualquier producto que estaba previamente en el carrito (normales y reservas)
            $existing_items = array();
            foreach (WC()->cart->get_cart() as $key => $item) {
                if ($key !== $cart_item_key && empty($item['is_direct_checkout']) && empty($item['is_buy_now'])) {
                    $existing_items[$key] = $item;
                    WC()->cart->remove_cart_item($key);
                }
            }
            if (!empty($existing_items)) {
                $prev_backup = WC()->session->get('wt_persistent_cart_backup') ?: array();
                WC()->session->set('wt_persistent_cart_backup', array_merge($prev_backup, $existing_items));
            }

            WC()->session->set('wt_direct_checkout_key', $cart_item_key);
            WC()->session->set('wt_buy_now_item_key', $cart_item_key);
            WC()->session->__unset('wt_reserva_item_key');
            WC()->session->set('wt_active_cart_group', 'normal');

            WC()->cart->calculate_totals();
        }
    }
}

add_filter('woocommerce_add_to_cart_redirect', 'wt_buy_now_redirect_to_checkout', 20, 2);
function wt_buy_now_redirect_to_checkout($url, $adding_to_cart = null) {
    if (!empty($_POST['wt_buy_now']) && $_POST['wt_buy_now'] == '1') {
        return wc_get_checkout_url();
    }
    return $url;
}

/**
 * Verifica si el carrito actual contiene un producto en reserva y devuelve su fecha fijada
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
        $groups = wt_get_cart_groups();
        if (!$groups['has_reserva']) {
            return false;
        }
        $active_group = wt_get_active_cart_group();
        if ((is_cart() || is_checkout()) && $active_group !== 'reserva') {
            return false;
        }
        return !empty($groups['reserva_date']) ? $groups['reserva_date'] : false;
    }
    return false;
}

/**
 * Verifica si el pedido actual en carrito/checkout corresponde a una reserva (con o sin fecha previa fijada)
 *
 * @return bool True si es pedido de reserva
 */
function wt_cart_is_reserva() {
    if (!did_action('woocommerce_load_cart_from_session') && !did_action('woocommerce_cart_loaded_from_session')) {
        if (!function_exists('WC') || !WC()->cart) {
            return false;
        }
    }
    if (function_exists('WC') && WC()->cart) {
        $groups = wt_get_cart_groups();
        if (!$groups['has_reserva']) {
            return false;
        }
        $active_group = wt_get_active_cart_group();
        if ((is_cart() || is_checkout()) && $active_group !== 'reserva') {
            return false;
        }
        return true;
    }
    return false;
}

/**
 * Renderiza el contenedor y banner estilo AliExpress cuando coexisten productos normales y en reserva
 */
function wt_render_cart_both_groups_banner($groups = null) {
    if ($groups === null && function_exists('wt_get_cart_groups')) {
        $groups = wt_get_cart_groups();
    }
    ob_start();
    ?>
    <div id="cart-both-groups-banner-wrapper">
        <?php if (!empty($groups['both'])): ?>
        <!-- Mensajito general superior estilo AliExpress -->
        <div id="cart-both-groups-banner" class="mb-8 p-4 sm:p-5 rounded-2xl bg-amber-500/[0.08] dark:bg-amber-500/[0.12] border border-amber-300/60 dark:border-amber-700/50 text-amber-950 dark:text-amber-200 flex items-center gap-3.5 shadow-xs">
            <div class="w-9 h-9 rounded-full bg-amber-100 dark:bg-amber-900/60 flex items-center justify-center flex-shrink-0 text-lg">
                💡
            </div>
            <div class="text-sm sm:text-base leading-relaxed">
                <strong class="font-bold text-amber-950 dark:text-amber-100"><?php esc_html_e('Tienes productos en tu carrito y pedidos en reserva:', '_wt'); ?></strong>
                <span class="text-amber-900/90 dark:text-amber-200/90 ml-1"><?php esc_html_e('Selecciona con el botón circular cuál deseas tramitar primero. Los demás productos quedarán guardados en tu carrito.', '_wt'); ?></span>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Asigna la plantilla especializada page-finalizar-compra.php a la página de Checkout
 */
add_filter('template_include', 'wt_checkout_template_hierarchy', 99);
function wt_checkout_template_hierarchy($template) {
    if (function_exists('is_checkout') && is_checkout()) {
        $checkout_tpl = locate_template('page-finalizar-compra.php');
        if ($checkout_tpl) {
            return $checkout_tpl;
        }
    }
    return $template;
}

/**
 * Validación estricta al procesar el Checkout:
 * Si es una reserva, comprueba que el cliente no haya alcanzado el límite de reservas activas sin pagar.
 */
add_action('woocommerce_checkout_process', 'wt_validate_customer_single_reserva_at_checkout');
function wt_validate_customer_single_reserva_at_checkout() {
    $is_reserva = function_exists('wt_cart_is_reserva') ? wt_cart_is_reserva() : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
    if (!$is_reserva) {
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
                    __('No se puede completar la reserva: Ya tienes el máximo de %1$d reservas activas pendientes de pago (%2$d/%1$d). Al pagar una de tus reservas se liberará un cupo automáticamente. Si deseas pedidos adicionales, por favor contáctanos por WhatsApp.', '_wt'),
                    $check['max_allowed'],
                    $check['active_count']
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
    $is_reserva = function_exists('wt_cart_is_reserva') ? wt_cart_is_reserva() : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
    if ($is_reserva) {
        return __('CONFIRMAR RESERVA', '_wt');
    }
    return $text;
}

/**
 * Personaliza los textos del método de pago para pedidos en reserva
 */
add_filter('woocommerce_gateway_title', 'wt_custom_reserva_gateway_title', 20, 2);
function wt_custom_reserva_gateway_title($title, $gateway_id) {
    $is_reserva = function_exists('wt_cart_is_reserva') ? wt_cart_is_reserva() : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
    if ($is_reserva) {
        if ($gateway_id === 'bacs' || $gateway_id === 'cod' || $gateway_id === 'cheque') {
            return __('Reserva (Pagas 24h antes por Nequi)', '_wt');
        }
    }
    return $title;
}

add_filter('woocommerce_gateway_description', 'wt_custom_reserva_gateway_description', 20, 2);
function wt_custom_reserva_gateway_description($description, $gateway_id) {
    $is_reserva = function_exists('wt_cart_is_reserva') ? wt_cart_is_reserva() : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
    if ($is_reserva) {
        $fecha = function_exists('wt_cart_has_reserva') ? wt_cart_has_reserva() : false;
        if ($fecha) {
            return sprintf(
                __('<strong class="font-bold text-amber-950 dark:text-amber-100">Tu cupo de horneado quedará asegurado</strong> para el %s. No debes pagar nada hoy; 24 horas antes de la entrega te notificaremos para transferir el valor por Nequi e iniciar la preparación.', '_wt'),
                wt_format_reserva_date($fecha)
            );
        } else {
            return __('<strong class="font-bold text-amber-950 dark:text-amber-100">Tu cupo de horneado quedará asegurado</strong> para la fecha seleccionada. No debes pagar nada hoy; 24 horas antes de la entrega te notificaremos para transferir el valor por Nequi e iniciar la preparación.', '_wt');
        }
    }
    return $description;
}

/**
 * Filtra las pasarelas de pago disponibles en checkout según sea compra normal o reserva
 */
add_filter('woocommerce_available_payment_gateways', 'wt_filter_reserva_payment_gateways', 20, 1);
function wt_filter_reserva_payment_gateways($available_gateways) {
    if (is_admin()) {
        return $available_gateways;
    }

    $is_reserva = function_exists('wt_cart_is_reserva') ? wt_cart_is_reserva() : (function_exists('wt_cart_has_reserva') && wt_cart_has_reserva());
    if ($is_reserva && !empty($available_gateways)) {
        // En reservas, solo permitimos BACS (Transferencia bancaria / Nequi) y ocultamos métodos incompatibles como cheque
        foreach ($available_gateways as $id => $gateway) {
            if ($id !== 'bacs') {
                unset($available_gateways[$id]);
            }
        }
    }
    return $available_gateways;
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
        <?php if ($hora = $order->get_meta('Hora de entrega')): ?>
        <p style="margin:5px 0; font-size:13px; color:#1e293b;">
            <strong>⏰ Horario de entrega:</strong> <?php echo esc_html($hora); ?>
        </p>
        <?php endif; ?>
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
    $hora_entrega = $order->get_meta('Hora de entrega');

    if ($plain_text) {
        echo "\n" . "========================================\n";
        echo "DATOS DE TU RESERVA HEARTMADE\n";
        echo "Fecha de entrega: " . $fecha_formateada . "\n";
        if (!empty($hora_entrega)) {
            echo "Horario de entrega: " . $hora_entrega . "\n";
        }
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
            <?php if (!empty($hora_entrega)): ?>
            <p style="margin: 5px 0; font-size: 14px; color: #1f2937;">
                <strong>Horario de entrega:</strong> <?php echo esc_html($hora_entrega); ?>
            </p>
            <?php endif; ?>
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

// ==========================================
// 14. Cancelación de Reservas por el Cliente
// ==========================================

/**
 * Permite que WooCommerce reconozca el estado 'reserva' como cancelable por el cliente,
 * siempre que falten al menos 24 horas para la fecha de entrega.
 */
add_filter('woocommerce_valid_order_statuses_for_cancel', 'wt_valid_order_statuses_for_cancel', 10, 2);
function wt_valid_order_statuses_for_cancel($statuses, $order = null) {
    if (!is_array($statuses)) {
        $statuses = array('pending', 'failed');
    }

    if ($order instanceof WC_Order && $order->get_status() === 'reserva') {
        $fecha_reserva = $order->get_meta('_fecha_entrega_reserva');
        if ($fecha_reserva) {
            $entrega_ts = strtotime($fecha_reserva . ' 00:00:00');
            $ahora = current_time('timestamp');
            // Solo cancelable si faltan al menos 24 horas antes del día de entrega
            if (($entrega_ts - $ahora) >= (24 * HOUR_IN_SECONDS)) {
                $statuses[] = 'reserva';
            }
        } else {
            $statuses[] = 'reserva';
        }
    }

    return array_unique($statuses);
}

/**
 * Muestra y personaliza la acción "Cancelar Reserva" en Mi Cuenta > Pedidos
 */
add_filter('woocommerce_my_account_my_orders_actions', 'wt_filter_reserva_my_account_order_actions', 10, 2);
function wt_filter_reserva_my_account_order_actions($actions, $order) {
    if (!$order instanceof WC_Order) {
        return $actions;
    }

    if ($order->get_status() === 'reserva') {
        $fecha_reserva = $order->get_meta('_fecha_entrega_reserva');
        $cancelable = true;

        if ($fecha_reserva) {
            $entrega_ts = strtotime($fecha_reserva . ' 00:00:00');
            $ahora = current_time('timestamp');
            if (($entrega_ts - $ahora) < (24 * HOUR_IN_SECONDS)) {
                $cancelable = false;
            }
        }

        if ($cancelable) {
            $actions['cancel'] = array(
                'url'  => $order->get_cancel_order_url(wc_get_account_endpoint_url('orders')),
                'name' => __('Cancelar Reserva', '_wt'),
            );
        } else {
            unset($actions['cancel']);
        }
    }

    return $actions;
}

/**
 * Nota en el pedido y confirmación cuando una reserva es cancelada
 */
add_action('woocommerce_order_status_reserva_to_cancelled', 'wt_on_reserva_cancelled_note', 10, 2);
function wt_on_reserva_cancelled_note($order_id, $order) {
    if ($order instanceof WC_Order) {
        $fecha = $order->get_meta('_fecha_entrega_reserva');
        if ($fecha) {
            $order->add_order_note(sprintf(
                __('Reserva cancelada por el cliente. El cupo de horneado para el %s ha sido liberado automáticamente.', '_wt'),
                wt_format_reserva_date($fecha)
            ));
        }
    }
}





