<?php
/**
 * Ayudas de la tienda de un producto (nombre y dirección del vendedor, Comboxpress y provincia de la tienda).
 * Los antiguos shortcodes [badge_envio_producto] y [badge_envio] (sin uso, ubicación retirada) se eliminaron;
 * la entrega la calcula islabeya_delivery_info().
 */

// 2. Función auxiliar para obtener info de tienda
function obtener_info_tienda_completa($product_id) {
    $vendor_id = get_post_field('post_author', $product_id);
    if (empty($vendor_id)) return array('nombre' => 'Tienda Local', 'direccion' => 'Dirección a convenir');
    $nombre_tienda = get_the_author_meta('display_name', $vendor_id);
    $direccion = '';
    if (function_exists('dokan_get_store_info')) {
        $store_info = dokan_get_store_info($vendor_id);
        if (!empty($store_info['store_name'])) $nombre_tienda = $store_info['store_name'];
        $address_parts = array();
        if (!empty($store_info['address']['street_1'])) $address_parts[] = $store_info['address']['street_1'];
        if (!empty($store_info['address']['city'])) $address_parts[] = $store_info['address']['city'];
        if (!empty($store_info['address']['state'])) $address_parts[] = $store_info['address']['state'];
        $direccion = implode(', ', $address_parts);
    } 
    if (empty($direccion)) $direccion = obtener_provincia_tienda($product_id); 
    return array('nombre' => $nombre_tienda, 'direccion' => !empty($direccion) ? $direccion : 'Dirección no disponible');
}

// NUEVA FUNCIÓN: Verificar si el producto pertenece a la tienda Comboxpress
function es_tienda_comboxpress($product_id) {
    $vendor_id = get_post_field('post_author', $product_id);
    if (empty($vendor_id)) return false;
    
    // Opción 1: Verificar por el nombre exacto de la tienda
    if (function_exists('dokan_get_store_info')) {
        $store_info = dokan_get_store_info($vendor_id);
        $store_name = isset($store_info['store_name']) ? $store_info['store_name'] : '';
        if (strtolower(trim($store_name)) === 'comboxpress') {
            return true;
        }
    }
    
    // Opción 2: Verificar por el display_name del autor
    $display_name = get_the_author_meta('display_name', $vendor_id);
    if (strtolower(trim($display_name)) === 'comboxpress') {
        return true;
    }
    
    return false;
}

/**
 * Obtiene la provincia de la tienda del vendedor (para badges de recogida)
 */
function obtener_provincia_tienda($product_id) {
    // Obtener el vendedor del producto
    $vendor_id = get_post_field('post_author', $product_id);
    
    if (empty($vendor_id)) {
        return '';
    }
    
    // Intentar obtener la provincia del vendedor desde diferentes fuentes
    
    // 1. Desde los metadatos del usuario
    $provincia = get_user_meta($vendor_id, 'dokan_store_address', true);
    if (!empty($provincia) && is_array($provincia) && isset($provincia['state'])) {
        return $provincia['state'];
    }
    
    // 2. Desde la dirección de la tienda Dokan
    if (function_exists('dokan_get_store_info')) {
        $store_info = dokan_get_store_info($vendor_id);
        if (!empty($store_info['address']['state'])) {
            return $store_info['address']['state'];
        }
    }
    
    // 3. Desde la dirección de envío predeterminada
    $customer = new WC_Customer($vendor_id);
    if ($customer) {
        $state = $customer->get_shipping_state();
        if (!empty($state)) {
            return $state;
        }
    }
    
    // Si no se encuentra provincia, devolver 'Local'
    return 'Local';
}
