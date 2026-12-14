<?php
// ============================================
// GUARDAR CAMPO DE TIPO DE ENVÍO
// ============================================

/**
 * Guarda el tipo de envío cuando se guarda un producto desde:
 * - Dokan (nuevo producto o actualización)
 * - Admin de WooCommerce
 *
 * Solo se admiten gratuito, gratis-provincia y recogida; cualquier otro valor se ignora y se conserva el anterior.
 * Precedencia (inc/delivery-info.php): el valor explícito `gratuito` manda sobre los términos de `provincia` que el
 * producto tenga de antes; con `gratis-provincia` (o sin valor) esos términos definen las provincias de envío gratis.
 */
add_action('dokan_new_product_added', 'save_shipping_type', 20);
add_action('dokan_product_updated', 'save_shipping_type', 20);
add_action('woocommerce_process_product_meta', 'save_shipping_type', 20);

function save_shipping_type($product_id) {
    $allowed = array('gratuito', 'gratis-provincia', 'recogida');
    $type    = isset($_POST['shipping_type']) && is_string($_POST['shipping_type']) ? sanitize_key(wp_unslash($_POST['shipping_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
    if (in_array($type, $allowed, true)) {
        update_post_meta($product_id, '_shipping_type', $type);
    }
}
