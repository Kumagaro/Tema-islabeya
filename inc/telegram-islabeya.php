<?php
/**
 * Telegram Notifications para Islabeya
 * 
 * @package Islabeya
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ============================================================
// CONSTANTES Y HELPERS
// ============================================================

define( 'ISLABEYA_TG_OPTION_KEY', 'islabeya_telegram_settings' );

/**
 * Valor de una constante de wp-config.php o, si no, de una variable de entorno. Nunca del repo ni de la BD.
 *
 * @param string $name Nombre.
 * @return string
 */
function islabeya_tg_secret( $name ) {
    if ( defined( $name ) ) {
        return trim( (string) constant( $name ) );
    }
    $env = getenv( $name );
    return false === $env ? '' : trim( (string) $env );
}

/**
 * Ajustes. El token SOLO sale de ISLABEYA_TELEGRAM_TOKEN (wp-config.php o entorno); los chat ids, de
 * ISLABEYA_TELEGRAM_CHAT_ID (grupo) e ISLABEYA_TELEGRAM_CHAT_ID_PERSONAL, o de la opción si no hay constante.
 */
function islabeya_tg_get_settings() {
    $saved = get_option( ISLABEYA_TG_OPTION_KEY, array() );
    $saved = is_array( $saved ) ? $saved : array();

    if ( isset( $saved['chat_id'] ) && ! isset( $saved['chat_id_group'] ) ) {
        $saved['chat_id_group'] = $saved['chat_id'];
    }
    $group    = islabeya_tg_secret( 'ISLABEYA_TELEGRAM_CHAT_ID' );
    $personal = islabeya_tg_secret( 'ISLABEYA_TELEGRAM_CHAT_ID_PERSONAL' );

    return array(
        'bot_token'        => islabeya_tg_secret( 'ISLABEYA_TELEGRAM_TOKEN' ),
        'chat_id_group'    => '' !== $group ? $group : ( isset( $saved['chat_id_group'] ) ? (string) $saved['chat_id_group'] : '' ),
        'chat_id_personal' => '' !== $personal ? $personal : ( isset( $saved['chat_id_personal'] ) ? (string) $saved['chat_id_personal'] : '' ),
        'enabled'          => isset( $saved['enabled'] ) ? (int) $saved['enabled'] : 1,
    );
}

// Un token guardado en la BD por versiones anteriores se borra: ya solo se lee de wp-config.php.
add_action(
    'admin_init',
    static function () {
        $saved = get_option( ISLABEYA_TG_OPTION_KEY, array() );
        if ( is_array( $saved ) && isset( $saved['bot_token'] ) ) {
            unset( $saved['bot_token'] );
            update_option( ISLABEYA_TG_OPTION_KEY, $saved, false );
        }
    }
);

/**
 * Quita el token (y cualquier cosa con forma de token) de un texto antes de registrarlo o mostrarlo.
 *
 * @param string $text Texto.
 * @return string
 */
function islabeya_tg_redact( $text ) {
    $text  = (string) $text;
    $token = islabeya_tg_secret( 'ISLABEYA_TELEGRAM_TOKEN' );
    if ( '' !== $token ) {
        $text = str_replace( $token, '[token]', $text );
    }
    return preg_replace( '/(bot)?\d{6,}:[A-Za-z0-9_-]{20,}/', '[token]', $text );
}

/**
 * Ruta del log: carpeta privada de uploads (con .htaccess que lo deniega) y nombre no adivinable.
 * Borra el log antiguo, que estaba en una ruta pública fija.
 */
function islabeya_tg_log_file() {
    static $file = null;
    if ( null !== $file ) {
        return $file;
    }
    $uploads = wp_upload_dir( null, false );
    $dir     = $uploads['basedir'] . '/islabeya-private';
    if ( ! is_dir( $dir ) ) {
        wp_mkdir_p( $dir );
        file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" );
        file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
    }
    foreach ( array( '', '.old' ) as $suffix ) {
        if ( file_exists( $uploads['basedir'] . '/telegram-islabeya.log' . $suffix ) ) {
            @unlink( $uploads['basedir'] . '/telegram-islabeya.log' . $suffix ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
        }
    }
    $file = $dir . '/telegram-' . substr( hash_hmac( 'sha256', 'islabeya-tg-log', wp_salt() ), 0, 16 ) . '.log';
    return $file;
}

function islabeya_tg_log( $message ) {
    $timestamp = wp_date( 'Y-m-d H:i:s' );
    $line      = "[{$timestamp}] " . mb_substr( islabeya_tg_redact( $message ), 0, 600 ) . PHP_EOL;
    $file      = islabeya_tg_log_file();

    if ( file_exists( $file ) && filesize( $file ) > 1048576 ) {
        rename( $file, $file . '.old' );
    }
    error_log( $line, 3, $file );
}

function islabeya_tg_get_admin_email() {
    return get_option( 'admin_email' );
}

/**
 * Escapa caracteres especiales para MarkdownV2.
 * IMPORTANTE: escapar el backslash PRIMERO.
 */
function islabeya_tg_escape( $texto ) {
    $texto = str_replace( '\\', '\\\\', $texto );
    $chars = array( '_', '*', '[', ']', '(', ')', '~', '`', '>', '#', '+', '-', '=', '|', '{', '}', '.', '!' );
    foreach ( $chars as $char ) {
        $texto = str_replace( $char, '\\' . $char, $texto );
    }
    return $texto;
}

// ============================================================
// 1. CAPTURA: FILTROS DE WOOCOMMERCE + HOOKS DIRECTOS
// ============================================================

$GLOBALS['islabeya_tg_processed_orders'] = array();

/**
 * Filtro universal que captura emails al admin.
 * Recibe 3 args: recipient, order, email.
 * Si $order es null/false → es un email de PRUEBA de WooCommerce.
 */
function islabeya_tg_capture_woo_email( $recipient, $order = null, $email = null ) {

    // === CASO A: Email de PRUEBA (WooCommerce envía sin order) ===
    if ( ! $order instanceof WC_Order || $order->get_id() === 0 ) {

        // Anti-duplicados en la misma request
        static $test_procesados = array();
        $email_id = ( $email && isset( $email->id ) ) ? $email->id : 'unknown';
        if ( isset( $test_procesados[ $email_id ] ) ) {
            return $recipient;
        }
        $test_procesados[ $email_id ] = true;

        islabeya_tg_log( "Email de PRUEBA WC detectado: '{$email_id}' → {$recipient}" );
        islabeya_tg_send_test_notification( $email_id, $recipient );

        return $recipient;
    }

    // === CASO B: Email real de pedido ===
    $admin_email = islabeya_tg_get_admin_email();
    if ( strpos( $recipient, $admin_email ) === false ) {
        return $recipient;
    }

    $order_id = $order->get_id();
    if ( in_array( $order_id, $GLOBALS['islabeya_tg_processed_orders'], true ) ) {
        return $recipient;
    }
    $GLOBALS['islabeya_tg_processed_orders'][] = $order_id;

    islabeya_tg_schedule_notification( $order_id, 'wc_email_filter' );

    return $recipient;
}

// Registrar con 3 argumentos para recibir el objeto $email
foreach ( array( 'new_order', 'cancelled_order', 'failed_order' ) as $email_id ) {
    add_filter( "woocommerce_email_recipient_{$email_id}", 'islabeya_tg_capture_woo_email', 20, 3 );
}

// Emails de Dokan al admin
foreach ( array( 'dokan_new_seller', 'dokan_new_product', 'dokan_product_published', 'dokan_withdraw_request', 'dokan_contact_seller' ) as $email_id ) {
    add_filter( "woocommerce_email_recipient_{$email_id}", 'islabeya_tg_capture_woo_email', 20, 3 );
}

/**
 * Envía un mensaje informativo cuando se manda un email de prueba
 * desde WooCommerce → Ajustes → Emails.
 */
function islabeya_tg_send_test_notification( $email_id, $recipient ) {

    $settings = islabeya_tg_get_settings();

    $msg  = "🧪 *Email de PRUEBA de WooCommerce*\n\n";
    $msg .= "📧 *Tipo:* " . islabeya_tg_escape( $email_id ) . "\n";
    $msg .= "👤 *Destinatario:* " . islabeya_tg_escape( $recipient ) . "\n";
    $msg .= "📅 *Fecha:* " . islabeya_tg_escape( wp_date( 'd/m/Y H:i:s' ) ) . "\n\n";
    $msg .= "Si ves este mensaje, el sistema de notificaciones de Telegram funciona correctamente\\.";

    // Enviar al grupo
    if ( ! empty( $settings['chat_id_group'] ) ) {
        $r = islabeya_tg_send_message( $settings['bot_token'], $settings['chat_id_group'], $msg );
        islabeya_tg_log( "Test notification a 'group': " . ( $r ? 'OK' : 'FALLO' ) );
    }
    // Enviar al personal
    if ( ! empty( $settings['chat_id_personal'] ) ) {
        $r = islabeya_tg_send_message( $settings['bot_token'], $settings['chat_id_personal'], $msg );
        islabeya_tg_log( "Test notification a 'personal': " . ( $r ? 'OK' : 'FALLO' ) );
    }
}

/**
 * Hook DIRECTO para cambios de estado.
 */
add_action( 'woocommerce_order_status_changed', 'islabeya_tg_on_status_change', 10, 4 );
function islabeya_tg_on_status_change( $order_id, $from, $to, $order ) {
    islabeya_tg_schedule_notification( $order_id, "status:{$from}->{$to}" );
}

/**
 * Hook para pedidos nuevos.
 */
add_action( 'woocommerce_new_order', 'islabeya_tg_on_new_order', 10, 1 );
function islabeya_tg_on_new_order( $order_id ) {
    islabeya_tg_schedule_notification( $order_id, 'new_order_hook' );
}

// ============================================================
// 2. HOOK DE RESPALDO: wp_mail
// ============================================================

add_filter( 'wp_mail', 'islabeya_tg_backup_wp_mail', 20 );
function islabeya_tg_backup_wp_mail( $atts ) {

    if ( ! empty( $GLOBALS['islabeya_tg_processed_orders'] ) ) {
        return $atts;
    }

    $to = is_array( $atts['to'] ) ? implode( ',', $atts['to'] ) : $atts['to'];
    $admin_email = islabeya_tg_get_admin_email();
    if ( strpos( $to, $admin_email ) === false ) {
        return $atts;
    }

    $order_id = islabeya_tg_extract_order_id( $atts['subject'] );
    if ( ! $order_id ) {
        return $atts;
    }

    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return $atts;
    }

    $GLOBALS['islabeya_tg_processed_orders'][] = $order_id;

    islabeya_tg_log( "Backup wp_mail: detectado pedido #{$order_id} (asunto: {$atts['subject']})" );
    islabeya_tg_schedule_notification( $order_id, 'wp_mail_backup' );

    return $atts;
}

function islabeya_tg_extract_order_id( $subject ) {
    if ( preg_match( '/#(\d{1,10})/', $subject, $m ) ) {
        return (int) $m[1];
    }
    if ( preg_match( '/(?:pedido|order|compra)\s+(\d{1,10})/i', $subject, $m ) ) {
        return (int) $m[1];
    }
    return 0;
}

// ============================================================
// 3. EJECUCIÓN EN SHUTDOWN
// ============================================================

function islabeya_tg_schedule_notification( $order_id, $source = 'unknown' ) {

    static $ya_programados = array();
    if ( isset( $ya_programados[ $order_id ] ) ) {
        return;
    }
    $ya_programados[ $order_id ] = true;

    add_action( 'shutdown', function() use ( $order_id, $source ) {
        // La respuesta al cliente ya está cerrada: el envío a Telegram no retrasa ni rompe el checkout.
        if ( function_exists( 'fastcgi_finish_request' ) ) {
            fastcgi_finish_request();
        }
        try {
            islabeya_tg_process_notification( array(
                'order_id' => $order_id,
                'source'   => $source,
            ) );
        } catch ( \Throwable $e ) {
            islabeya_tg_log( 'Excepción al notificar el pedido #' . (int) $order_id . ': ' . get_class( $e ) );
        }
    }, 9999 );

    islabeya_tg_log( "Programado en shutdown: pedido #{$order_id} (origen: {$source})" );
}

function islabeya_tg_process_notification( $args ) {

    islabeya_tg_log( ">>> INICIO process_notification: pedido #{$args['order_id']} (origen: {$args['source']})" );

    if ( empty( $args['order_id'] ) ) return;

    $settings = islabeya_tg_get_settings();
    if ( empty( $settings['enabled'] ) ) {
        islabeya_tg_log( "!!! Notificaciones desactivadas" );
        return;
    }
    if ( '' === $settings['bot_token'] ) {
        islabeya_tg_log( "!!! Sin token: define ISLABEYA_TELEGRAM_TOKEN en wp-config.php" );
        return;
    }

    $order = wc_get_order( $args['order_id'] );
    if ( ! $order instanceof WC_Order || in_array( $order->get_status(), array( 'auto-draft', 'checkout-draft', 'trash' ), true ) || ! $order->get_items() ) {
        islabeya_tg_log( "!!! Pedido no válido para notificar (no existe, borrador o sin productos)" );
        return;
    }

    // Cerrojo por pedido (add_option es atómico): dos peticiones a la vez no envían el mensaje dos veces.
    $lock_key = 'islabeya_tg_lock_' . (int) $order->get_id();
    $lock_at  = (int) get_option( $lock_key, 0 );
    if ( $lock_at && time() - $lock_at < 60 ) {
        islabeya_tg_log( "!!! Pedido #{$args['order_id']} ya se está notificando" );
        return;
    }
    delete_option( $lock_key );
    if ( ! add_option( $lock_key, time(), '', 'no' ) ) {
        return;
    }
    try {
        islabeya_tg_deliver( $order, $settings );
    } finally {
        delete_option( $lock_key );
    }
    islabeya_tg_log( ">>> FIN process_notification pedido #{$args['order_id']}" );
}

/**
 * Envía el mensaje del pedido a cada chat, o lo edita si ya se envió (una sola vez por chat: meta de «ya enviado»).
 *
 * @param WC_Order $order    Pedido.
 * @param array    $settings Ajustes.
 */
function islabeya_tg_deliver( $order, $settings ) {

    $mensaje = islabeya_tg_build_message( $order );
    islabeya_tg_log( ">>> Mensaje construido (" . strlen( $mensaje ) . " bytes)" );

    $chats = array();
    if ( ! empty( $settings['chat_id_group'] ) ) {
        $chats['group'] = $settings['chat_id_group'];
    }
    if ( ! empty( $settings['chat_id_personal'] ) ) {
        $chats['personal'] = $settings['chat_id_personal'];
    }

    if ( empty( $chats ) ) return;

    $messages = $order->get_meta( '_islabeya_telegram_messages' );
    if ( ! is_array( $messages ) ) {
        $messages = array();
    }

    foreach ( $chats as $key => $chat_id ) {

        $existing_id = isset( $messages[ $key ] ) ? $messages[ $key ] : 0;

        if ( $existing_id ) {
            $ok = islabeya_tg_edit_message( $settings['bot_token'], $chat_id, $existing_id, $mensaje );
            islabeya_tg_log( "Editado mensaje {$existing_id} en '{$key}': " . ( $ok ? 'OK' : 'FALLO' ) );
        } else {
            $result = islabeya_tg_send_message( $settings['bot_token'], $chat_id, $mensaje );
            if ( $result && ! empty( $result['message_id'] ) ) {
                $messages[ $key ] = $result['message_id'];
                islabeya_tg_log( "Enviado mensaje {$result['message_id']} a '{$key}': OK" );
            } else {
                islabeya_tg_log( "Fallo al enviar a '{$key}'" );
            }
        }
    }

    $order->update_meta_data( '_islabeya_telegram_messages', $messages );
    $order->save_meta_data();
}

// ============================================================
// 4. CONSTRUCCIÓN DEL MENSAJE
// ============================================================

function islabeya_tg_get_dokan_vendors( $order ) {
    if ( ! function_exists( 'dokan_get_store_info' ) ) {
        return array();
    }

    $vendor_ids = array();
    foreach ( $order->get_items() as $item ) {
        $vid = $item->get_meta( '_dokan_vendor_id' );
        if ( ! $vid ) $vid = $item->get_meta( 'dokan_vendor_id' );
        if ( $vid ) $vendor_ids[ (int) $vid ] = true;
    }

    if ( empty( $vendor_ids ) && function_exists( 'dokan_get_seller_id_by_order' ) ) {
        $sid = dokan_get_seller_id_by_order( $order->get_id() );
        if ( $sid ) $vendor_ids[ (int) $sid ] = true;
    }

    $vendors = array();
    foreach ( array_keys( $vendor_ids ) as $vid ) {
        $store = dokan_get_store_info( $vid );
        $user  = get_userdata( $vid );

        $commission = 0;
        foreach ( $order->get_items() as $item ) {
            $item_vid = $item->get_meta( '_dokan_vendor_id' );
            if ( (int) $item_vid !== (int) $vid ) continue;
            $earning = $item->get_meta( '_dokan_vendor_earning' );
            if ( ! $earning ) $earning = $item->get_meta( 'dokan_commission' );
            if ( ! $earning ) $earning = $item->get_meta( '_dokan_line_item_commission' );
            $commission += floatval( $earning );
        }

        $vendors[] = array(
            'store_name' => ! empty( $store['store_name'] ) ? $store['store_name'] : ( $user ? $user->display_name : "Vendedor #{$vid}" ),
            'commission' => $commission,
        );
    }

    return $vendors;
}

/**
 * Format an order address as escaped, labeled Telegram lines.
 *
 * @param WC_Order $order Order to read.
 * @param string   $type  Address type: billing or shipping.
 * @return string
 */
function islabeya_tg_format_order_address( $order, $type ) {
    $prefix = 'shipping' === $type ? 'shipping' : 'billing';
    $get    = static function( $field ) use ( $order, $prefix ) {
        $method = 'get_' . $prefix . '_' . $field;
        return method_exists( $order, $method ) ? $order->{$method}() : '';
    };

    $name = trim( $get( 'first_name' ) . ' ' . $get( 'last_name' ) );
    $country_code = $get( 'country' );
    $country_name = $country_code;
    $state_name   = $get( 'state' );

    if ( function_exists( 'WC' ) && WC() && WC()->countries ) {
        $countries = WC()->countries->get_countries();
        if ( isset( $countries[ $country_code ] ) ) {
            $country_name = $countries[ $country_code ];
        }

        $states = WC()->countries->get_states( $country_code );
        if ( is_array( $states ) && isset( $states[ $state_name ] ) ) {
            $state_name = $states[ $state_name ];
        }
    }

    $fields = array(
        'Nombre'         => $name,
        'Empresa'        => $get( 'company' ),
        'Dirección'      => $get( 'address_1' ),
        'Apto./interior' => $get( 'address_2' ),
        'Municipio'      => $get( 'city' ),
        'Provincia'      => $state_name,
        'Código postal'  => $get( 'postcode' ),
        'País'           => $country_name,
    );

    $phone_method = 'get_' . $prefix . '_phone';
    if ( method_exists( $order, $phone_method ) ) {
        $fields['Teléfono'] = $order->{$phone_method}();
    } elseif ( 'shipping' === $prefix ) {
        $fields['Teléfono'] = $order->get_billing_phone();
    } else {
        $fields['Teléfono'] = $order->get_billing_phone();
    }

    if ( 'billing' === $prefix ) {
        $fields['Correo'] = $order->get_billing_email();
    } else {
        $shipping_email = $order->get_meta( '_shipping_email' );
        if ( ! $shipping_email ) {
            $shipping_email = $order->get_meta( 'shipping_email' );
        }
        $fields['Correo'] = $shipping_email;
    }

    if ( 'shipping' === $prefix ) {
        // Nº casa y carnet (el teléfono de entrega ya sale arriba).
        // Telegram es de administración: carnet completo (sin enmascarar).
        $fields += array_diff_key( islabeya_order_shipping_extra( $order, false ), array( __( 'Teléfono de entrega', 'temaislabeya' ) => 1 ) );
    }

    $lines = array();
    foreach ( $fields as $label => $value ) {
        if ( ! is_scalar( $value ) ) {
            continue;
        }

        $value = trim( preg_replace( '/\s+/u', ' ', (string) $value ) );
        if ( '' === $value ) {
            continue;
        }

        $lines[] = '• *' . islabeya_tg_escape( $label ) . ':* ' . islabeya_tg_escape( $value );
    }

    return implode( "\n", $lines );
}

function islabeya_tg_build_message( $order ) {

    $order_id     = $order->get_id();
    $order_num    = $order->get_order_number();
    $status       = wc_get_order_status_name( $order->get_status() );
    $moneda       = $order->get_currency();

    $nombre       = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
    $telefono     = $order->get_billing_phone();
    $email        = $order->get_billing_email();
    $dir_factura  = islabeya_tg_format_order_address( $order, 'billing' );
    $dir_envio    = islabeya_tg_format_order_address( $order, 'shipping' );
    $direccion_factura_original = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $order->get_formatted_billing_address() ) ) );
    $direccion_envio_original   = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $order->get_formatted_shipping_address() ) ) );
    $metodo_pago  = $order->get_payment_method_title();
    $metodo_envio = $order->get_shipping_method();
    $notas        = $order->get_customer_note();
    $cupones      = $order->get_coupon_codes();

    $fecha = $order->get_date_created();
    $fecha_str = $fecha ? wp_date( 'd/m/Y H:i', $fecha->getTimestamp() ) : '—';

    $enlace_admin = $order->get_edit_order_url();

    $price = function( $amount ) use ( $moneda ) {
        return islabeya_tg_escape( html_entity_decode( wp_strip_all_tags( wc_price( $amount, array( 'currency' => $moneda ) ) ), ENT_QUOTES, 'UTF-8' ) );
    };

    $msg  = "🛒 *PEDIDO \\#" . islabeya_tg_escape( $order_num ) . "* — " . islabeya_tg_escape( $status ) . "\n";
    $msg .= "📅 " . islabeya_tg_escape( $fecha_str ) . "\n\n";

    $msg .= "👤 *Cliente:* " . islabeya_tg_escape( $nombre ) . "\n";
    if ( $telefono ) $msg .= "📞 " . islabeya_tg_escape( $telefono ) . "\n";
    if ( $email )    $msg .= "✉️ " . islabeya_tg_escape( $email ) . "\n";
    $msg .= "\n";

    if ( $dir_factura ) {
        $msg .= "🏠 *Facturación:*\n" . $dir_factura . "\n\n";
    }
    if ( $dir_envio && $direccion_envio_original !== $direccion_factura_original ) {
        $msg .= "🚚 *Envío:*\n" . $dir_envio . "\n\n";
    }

    $msg .= "📦 *Productos:*\n";
    foreach ( $order->get_items() as $item ) {
        $cant = $item->get_quantity();
        $prod = $item->get_name();
        $sub  = $item->get_subtotal();
        $msg .= "• {$cant}x " . islabeya_tg_escape( $prod ) . " — " . $price( $sub ) . "\n";
        if ( $item instanceof WC_Order_Item_Product ) {
            $view = islabeya_entrega_linea_vista( $item, $order );
            $icon = islabeya_entrega_estilos()[ $view['forma'] ]['emoji'];
            foreach ( islabeya_entrega_linea_texto( $view ) as $i => $line ) {
                $msg .= "    " . ( 0 === $i ? $icon . ' ' : '' ) . islabeya_tg_escape( $line ) . "\n";
            }
        }

        if ( method_exists( $item, 'get_variation_id' ) && $item->get_variation_id() && method_exists( $item, 'get_formatted_meta_data' ) ) {
            foreach ( $item->get_formatted_meta_data() as $meta ) {
                $label = isset( $meta->display_key ) && is_scalar( $meta->display_key ) ? trim( wp_strip_all_tags( (string) $meta->display_key ) ) : '';
                $value = isset( $meta->display_value ) && is_scalar( $meta->display_value ) ? trim( wp_strip_all_tags( (string) $meta->display_value ) ) : '';
                if ( '' !== $label && '' !== $value ) {
                    $msg .= "    " . islabeya_tg_escape( $label ) . ': ' . islabeya_tg_escape( $value ) . "\n";
                }
            }
        }
    }
    $entrega = islabeya_entrega_pedido_vista( $order );
    foreach ( $entrega['fees'] as $f ) {
        $msg .= "🚚 *" . islabeya_tg_escape( $f['name'] ) . ":* " . $price( $f['total'] ) . "\n";
    }
    if ( $entrega['ack'] ) {
        $msg .= "✅ " . islabeya_tg_escape( islabeya_entrega_ack_texto( $entrega['ack'] ) ) . "\n";
    }
    $msg .= "\n";

    $vendors = islabeya_tg_get_dokan_vendors( $order );
    if ( ! empty( $vendors ) ) {
        $msg .= "🏪 *Vendedores:*\n";
        foreach ( $vendors as $v ) {
            $line = "• " . islabeya_tg_escape( $v['store_name'] );
            if ( $v['commission'] > 0 ) {
                $line .= " — Comisión: " . $price( $v['commission'] );
            }
            $msg .= $line . "\n";
        }
        $msg .= "\n";
    }

    $msg .= "💰 *Subtotal:* " . $price( $order->get_subtotal() ) . "\n";
    if ( $order->get_shipping_total() > 0 ) {
        $msg .= "🚚 *Envío:* " . $price( $order->get_shipping_total() ) . "\n";
    }
    if ( $order->get_total_discount() > 0 ) {
        $msg .= "🏷️ *Descuento:* -" . $price( $order->get_total_discount() ) . "\n";
    }
    if ( $order->get_total_tax() > 0 ) {
        $msg .= "📊 *Impuestos:* " . $price( $order->get_total_tax() ) . "\n";
    }
    $msg .= "💵 *TOTAL: " . $price( $order->get_total() ) . "*\n\n";

    if ( $metodo_pago )  $msg .= "💳 *Pago:* " . islabeya_tg_escape( $metodo_pago ) . "\n";
    if ( $metodo_envio && $order->get_shipping_total() > 0 ) $msg .= "📦 *Envío:* " . islabeya_tg_escape( $metodo_envio ) . "\n";
    if ( ! empty( $cupones ) ) $msg .= "🎟️ *Cupón:* " . islabeya_tg_escape( implode( ', ', $cupones ) ) . "\n";

    if ( $notas ) {
        $msg .= "\n📝 *Notas:* " . islabeya_tg_escape( $notas ) . "\n";
    }

    // Sin el enlace «Ver pedido» del cliente: lleva la clave del pedido y daría acceso a quien reciba el mensaje.
    $url_admin_safe = str_replace( array( '\\', ')' ), array( '\\\\', '\\)' ), $enlace_admin );

    $msg .= "\n🔗 [Ver en Admin](" . $url_admin_safe . ")\n";

    return islabeya_tg_truncate( $msg );
}

/**
 * Recorta el mensaje por líneas completas (así no se parte ningún escape de MarkdownV2) para no pasar el límite de
 * 4096 caracteres de Telegram, que rechazaría el mensaje entero.
 *
 * @param string $msg Mensaje ya escapado.
 * @param int    $max Máximo de caracteres (margen bajo el límite).
 * @return string
 */
function islabeya_tg_truncate( $msg, $max = 3900 ) {
    if ( mb_strlen( $msg, 'UTF-8' ) <= $max ) {
        return $msg;
    }
    $cut = mb_substr( $msg, 0, $max, 'UTF-8' );
    $pos = strrpos( $cut, "\n" );
    if ( false !== $pos ) {
        $cut = substr( $cut, 0, $pos );
    }
    return $cut . "\n\n" . islabeya_tg_escape( '(mensaje recortado, ver el pedido en el admin)' );
}

// ============================================================
// 5. API DE TELEGRAM
// ============================================================

/**
 * Llama a la API de Telegram (solo HTTPS, verificando el certificado, con tiempo límite corto).
 * La URL lleva el token: ningún error ni log lo repite (islabeya_tg_redact).
 *
 * @param string $token   Token del bot.
 * @param string $method  sendMessage | editMessageText.
 * @param array   $payload Cuerpo.
 * @return array{code: int, body: array}|false False si falla la red.
 */
function islabeya_tg_api( $token, $method, $payload ) {

    if ( '' === $token ) {
        return false;
    }

    $response = wp_remote_post( "https://api.telegram.org/bot{$token}/{$method}", array(
        'timeout'     => 5,
        'redirection' => 0,
        'sslverify'   => true,
        'headers'     => array( 'Content-Type' => 'application/json' ),
        'body'        => wp_json_encode( $payload ),
    ) );

    if ( is_wp_error( $response ) ) {
        islabeya_tg_log( "Error de red en {$method} ({$response->get_error_code()}): " . $response->get_error_message() );
        return false;
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    return array(
        'code' => (int) wp_remote_retrieve_response_code( $response ),
        'body' => is_array( $body ) ? $body : array(),
    );
}

/**
 * Envía con MarkdownV2 y, si Telegram rechaza el formato, una vez más en texto plano.
 *
 * @param string $token   Token.
 * @param string $method  Método de la API.
 * @param array  $payload Cuerpo con `text`.
 * @return array|false Respuesta correcta (`result`) o false.
 */
function islabeya_tg_call( $token, $method, $payload ) {

    $payload += array(
        'parse_mode'               => 'MarkdownV2',
        'disable_web_page_preview' => true,
    );
    $r = islabeya_tg_api( $token, $method, $payload );
    if ( ! $r ) {
        return false;
    }
    if ( 200 === $r['code'] && ! empty( $r['body']['ok'] ) ) {
        return isset( $r['body']['result'] ) && is_array( $r['body']['result'] ) ? $r['body']['result'] : array();
    }

    $desc = isset( $r['body']['description'] ) ? (string) $r['body']['description'] : '';
    if ( false !== strpos( $desc, 'message is not modified' ) ) {
        islabeya_tg_log( 'Edit ignorado: contenido idéntico. OK.' );
        return array();
    }
    if ( false === strpos( $desc, 'parse entities' ) ) {
        islabeya_tg_log( "Error API {$method} (HTTP {$r['code']}): {$desc}" );
        return false;
    }

    islabeya_tg_log( "MarkdownV2 falló en {$method}, reintentando sin formato: {$desc}" );
    unset( $payload['parse_mode'] );
    $payload['text'] = preg_replace( '/\\\\(.)/', '$1', $payload['text'] );
    $r               = islabeya_tg_api( $token, $method, $payload );
    if ( $r && 200 === $r['code'] && ! empty( $r['body']['ok'] ) ) {
        return isset( $r['body']['result'] ) && is_array( $r['body']['result'] ) ? $r['body']['result'] : array();
    }
    $desc2 = $r && isset( $r['body']['description'] ) ? (string) $r['body']['description'] : '';
    if ( false !== strpos( $desc2, 'message is not modified' ) ) {
        return array();
    }
    islabeya_tg_log( "Fallback sin formato también falló en {$method}: {$desc2}" );
    return false;
}

function islabeya_tg_send_message( $token, $chat_id, $texto ) {

    $result = islabeya_tg_call( $token, 'sendMessage', array(
        'chat_id' => $chat_id,
        'text'    => $texto,
    ) );

    return is_array( $result ) && isset( $result['message_id'] ) ? array( 'message_id' => $result['message_id'] ) : false;
}

function islabeya_tg_edit_message( $token, $chat_id, $message_id, $texto ) {

    return false !== islabeya_tg_call( $token, 'editMessageText', array(
        'chat_id'    => $chat_id,
        'message_id' => $message_id,
        'text'       => $texto,
    ) );
}

// ============================================================
// 6. PANEL DE ADMINISTRACIÓN
// ============================================================

add_action( 'admin_menu', 'islabeya_tg_admin_menu' );
function islabeya_tg_admin_menu() {
    add_menu_page(
        'Telegram Islabeya', 'Telegram Islabeya', 'manage_options',
        'islabeya-telegram', 'islabeya_tg_admin_page', 'dashicons-email', 30
    );
}

function islabeya_tg_admin_page() {

    if ( isset( $_POST['islabeya_tg_save'] ) && check_admin_referer( 'islabeya_tg_settings' ) ) {
        // El token NO se guarda en la BD: solo ISLABEYA_TELEGRAM_TOKEN de wp-config.php.
        $settings = array(
            'chat_id_group'    => sanitize_text_field( wp_unslash( $_POST['chat_id_group'] ?? '' ) ),
            'chat_id_personal' => sanitize_text_field( wp_unslash( $_POST['chat_id_personal'] ?? '' ) ),
            'enabled'          => isset( $_POST['enabled'] ) ? 1 : 0,
        );
        update_option( ISLABEYA_TG_OPTION_KEY, $settings );
        echo '<div class="notice notice-success"><p>Configuración guardada.</p></div>';
    }

    if ( isset( $_POST['islabeya_tg_clear_log'] ) && check_admin_referer( 'islabeya_tg_clear_log' ) ) {
        if ( file_exists( islabeya_tg_log_file() ) ) unlink( islabeya_tg_log_file() );
        echo '<div class="notice notice-success"><p>Log limpiado.</p></div>';
    }

    if ( isset( $_POST['islabeya_tg_test'] ) && check_admin_referer( 'islabeya_tg_settings' ) ) {
        $s = islabeya_tg_get_settings();
        $test_msg = "🧪 *Prueba desde Islabeya*\n\nSi ves esto, todo funciona\\.";
        $r1 = islabeya_tg_send_message( $s['bot_token'], $s['chat_id_group'], $test_msg );
        $r2 = islabeya_tg_send_message( $s['bot_token'], $s['chat_id_personal'], $test_msg );
        echo '<div class="notice notice-info"><p>Grupo: ' . ( $r1 ? '✅' : '❌' ) . ' | Personal: ' . ( $r2 ? '✅' : '❌' ) . '</p></div>';
    }

    if ( isset( $_POST['islabeya_tg_resend'] ) && check_admin_referer( 'islabeya_tg_settings' ) ) {
        $oid = (int) $_POST['resend_order_id'];
        if ( $oid && wc_get_order( $oid ) ) {
            $order = wc_get_order( $oid );
            $order->delete_meta_data( '_islabeya_telegram_messages' );
            $order->save();
            islabeya_tg_process_notification( array( 'order_id' => $oid, 'source' => 'manual_resend' ) );
            echo '<div class="notice notice-success"><p>Pedido #' . $oid . ' reenviado.</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>Pedido no válido.</p></div>';
        }
    }

    $settings = islabeya_tg_get_settings();
    $log_content = file_exists( islabeya_tg_log_file() ) ? islabeya_tg_redact( file_get_contents( islabeya_tg_log_file() ) ) : 'Sin registros.';
    ?>
    <div class="wrap">
        <h1>📬 Telegram Islabeya</h1>

        <div style="display: flex; gap: 20px; flex-wrap: wrap;">

            <div style="flex: 1; min-width: 320px; background: #fff; padding: 20px; border: 1px solid #ccd0d4;">
                <h2>Configuración</h2>
                <form method="post">
                    <?php wp_nonce_field( 'islabeya_tg_settings' ); ?>
                    <table class="form-table">
                        <tr>
                            <th>Bot Token</th>
                            <td>
                                <?php echo '' !== $settings['bot_token'] ? '✅ Configurado' : '❌ Falta'; ?>
                                <p class="description">Se define en <code>wp-config.php</code> con <code>ISLABEYA_TELEGRAM_TOKEN</code> (no se guarda en la base de datos). Opcional: <code>ISLABEYA_TELEGRAM_CHAT_ID</code> e <code>ISLABEYA_TELEGRAM_CHAT_ID_PERSONAL</code>.</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="chat_id_group">Chat ID del grupo</label></th>
                            <td>
                                <input type="text" name="chat_id_group" id="chat_id_group" value="<?php echo esc_attr( $settings['chat_id_group'] ); ?>" class="regular-text" />
                                <p class="description">Mejor en <code>wp-config.php</code> (<code>ISLABEYA_TELEGRAM_CHAT_ID</code>).</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="chat_id_personal">Chat ID personal</label></th>
                            <td>
                                <input type="text" name="chat_id_personal" id="chat_id_personal" value="<?php echo esc_attr( $settings['chat_id_personal'] ); ?>" class="regular-text" />
                                <p class="description">Deja vacío para no enviar.</p>
                            </td>
                        </tr>
                        <tr>
                            <th>Activo</th>
                            <td>
                                <label>
                                    <input type="checkbox" name="enabled" value="1" <?php checked( $settings['enabled'], 1 ); ?> />
                                    Enviar notificaciones
                                </label>
                            </td>
                        </tr>
                    </table>
                    <p>
                        <input type="submit" name="islabeya_tg_save" class="button button-primary" value="Guardar cambios" />
                        <input type="submit" name="islabeya_tg_test" class="button" value="Enviar mensaje de prueba" />
                    </p>

                    <hr style="margin: 20px 0;">
                    <h3>Reenviar pedido manualmente</h3>
                    <p>
                        <input type="number" name="resend_order_id" placeholder="ID del pedido" style="width: 140px;" />
                        <input type="submit" name="islabeya_tg_resend" class="button" value="Reenviar al bot" />
                    </p>
                    <p class="description">
                        <strong>Nota:</strong> Los emails de prueba que envíes desde <em>WooCommerce → Ajustes → Emails → "Enviar email de prueba"</em> 
                        también generarán un mensaje aquí como confirmación (con encabezado "🧪 Email de PRUEBA de WooCommerce").
                    </p>
                </form>
            </div>

            <div style="flex: 2; min-width: 420px; background: #fff; padding: 20px; border: 1px solid #ccd0d4;">
                <h2>Log de actividad</h2>
                <form method="post" style="margin-bottom: 10px;">
                    <?php wp_nonce_field( 'islabeya_tg_clear_log' ); ?>
                    <input type="submit" name="islabeya_tg_clear_log" class="button" value="Limpiar log" onclick="return confirm('¿Limpiar el log?');" />
                </form>
                <pre style="background: #f1f1f1; padding: 15px; max-height: 500px; overflow: auto; font-size: 12px; line-height: 1.6; white-space: pre-wrap; word-break: break-all;"><?php echo esc_html( $log_content ); ?></pre>
            </div>

        </div>
    </div>
    <?php
}