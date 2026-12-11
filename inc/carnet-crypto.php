<?php
/**
 * Cifrado en reposo del carnet de identidad del destinatario (11 dígitos). Ver docs/cifrado-carnet.md.
 *
 * - Clave: constante ISLABEYA_DATA_KEY (wp-config.php), 32 bytes en base64. Nunca en BD, repo ni logs.
 *   ISLABEYA_DATA_KEY_OLD (opcional) solo sirve para leer valores cifrados con la clave anterior (rotación).
 * - Formato guardado: 'v1:' + base64( nonce | sodium_crypto_secretbox ) o, sin libsodium, 'v1g:' + base64( nonce | tag | AES-256-GCM ).
 * - Todo escritor pasa por woocommerce_before_order_object_save: el pedido nunca guarda el carnet en claro con clave
 *   disponible. Sin clave se bloquea (checkout) o se descarta el valor nuevo con aviso privado: jamás se guarda en claro.
 * - Los valores en claro de pedidos antiguos se leen igual y se re-cifran al guardar el pedido o con
 *   `wp islabeya encrypt-carnets` (inc/carnet-cli.php).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Metas del pedido que guardan el carnet (el segundo de cada par es el alias interno).
 *
 * @return string[]
 */
function islabeya_carnet_meta_keys() {
	return array( '_shipping_identity_card', '_shipping_carnet', '_billing_identity_card', '_billing_carnet' );
}

/**
 * Clave binaria de 32 bytes o '' si no hay (o no es válida). `$which`: 'current' o 'old'.
 * El filtro `islabeya_data_key` permite servirla desde otro almacén de secretos.
 *
 * @param string $which current|old.
 * @return string
 */
function islabeya_data_key( $which = 'current' ) {
	$const = 'old' === $which ? 'ISLABEYA_DATA_KEY_OLD' : 'ISLABEYA_DATA_KEY';
	$raw   = defined( $const ) ? base64_decode( trim( (string) constant( $const ) ), true ) : false;
	$key   = ( false !== $raw && 32 === strlen( $raw ) ) ? $raw : '';
	$key   = (string) apply_filters( 'islabeya_data_key', $key, $which );
	return 32 === strlen( $key ) ? $key : '';
}

/**
 * Estado de la clave: ok, missing (no definida) o invalid (definida pero no son 32 bytes en base64).
 *
 * @return string
 */
function islabeya_data_key_status() {
	if ( '' !== islabeya_data_key() ) {
		return 'ok';
	}
	return defined( 'ISLABEYA_DATA_KEY' ) ? 'invalid' : 'missing';
}

/**
 * Aviso privado (sin datos personales ni claves) en el log protegido de uploads/islabeya-private.
 *
 * @param string $message Mensaje.
 */
function islabeya_carnet_log( $message ) {
	if ( function_exists( 'islabeya_tg_log' ) ) {
		islabeya_tg_log( '[carnet] ' . $message );
	}
}

/**
 * ¿Es un valor ya cifrado por islabeya_encrypt_carnet()?
 *
 * @param mixed $value Valor guardado.
 * @return bool
 */
function islabeya_is_encrypted( $value ) {
	return is_string( $value ) && (bool) preg_match( '#^v1g?:[A-Za-z0-9+/]+={0,2}$#', $value );
}

/**
 * Cifra un carnet. Nonce aleatorio por valor: el mismo carnet da cada vez un texto distinto.
 *
 * @param string      $plain Carnet en claro.
 * @param string|null $key   Clave binaria (por defecto la de wp-config.php).
 * @param string      $algo  '' (libsodium si existe, si no AES-256-GCM), 'sodium' o 'aes'.
 * @return string|WP_Error '' si el carnet está vacío.
 */
function islabeya_encrypt_carnet( $plain, $key = null, $algo = '' ) {
	$plain = (string) $plain;
	if ( '' === $plain ) {
		return '';
	}
	$key = null === $key ? islabeya_data_key() : $key;
	if ( 32 !== strlen( $key ) ) {
		return new WP_Error( 'islabeya_no_key', __( 'Falta la clave de cifrado ISLABEYA_DATA_KEY en wp-config.php.', 'temaislabeya' ) );
	}
	if ( 'aes' !== $algo && function_exists( 'sodium_crypto_secretbox' ) ) {
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		return 'v1:' . base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, $key ) );
	}
	if ( function_exists( 'openssl_encrypt' ) && in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true ) ) {
		$nonce  = random_bytes( 12 );
		$tag    = '';
		$cipher = openssl_encrypt( $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, '', 16 );
		if ( false !== $cipher && 16 === strlen( $tag ) ) {
			return 'v1g:' . base64_encode( $nonce . $tag . $cipher );
		}
	}
	return new WP_Error( 'islabeya_no_cipher', __( 'El servidor no tiene libsodium ni OpenSSL AES-256-GCM.', 'temaislabeya' ) );
}

/**
 * Descifra un valor guardado. Acepta el carnet en claro de pedidos antiguos (solo dígitos).
 * Con la clave por defecto prueba también ISLABEYA_DATA_KEY_OLD (rotación en curso).
 *
 * @param string      $stored Valor del meta.
 * @param string|null $key    Clave binaria concreta (por defecto las de wp-config.php).
 * @return string|false Carnet; '' si no hay nada que descifrar; false si está cifrado y no se puede abrir
 *                      (clave ausente o incorrecta, o valor manipulado).
 */
function islabeya_decrypt_carnet( $stored, $key = null ) {
	$stored = is_string( $stored ) ? $stored : '';
	if ( '' === $stored ) {
		return '';
	}
	if ( ! islabeya_is_encrypted( $stored ) ) {
		return preg_match( '/^[0-9]{1,20}$/', $stored ) ? $stored : ''; // Claro antiguo; otro texto (borrado) no es un carnet.
	}
	$raw = base64_decode( substr( $stored, strpos( $stored, ':' ) + 1 ), true );
	if ( false === $raw ) {
		return false;
	}
	$keys = null === $key ? array( islabeya_data_key(), islabeya_data_key( 'old' ) ) : array( $key );
	foreach ( $keys as $k ) {
		if ( 32 !== strlen( (string) $k ) ) {
			continue;
		}
		$plain = false;
		if ( 0 === strpos( $stored, 'v1g:' ) ) {
			if ( strlen( $raw ) > 28 && function_exists( 'openssl_decrypt' ) ) {
				$plain = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', $k, OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
			}
		} elseif ( function_exists( 'sodium_crypto_secretbox_open' ) && strlen( $raw ) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			$plain = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), $k );
		}
		if ( false !== $plain ) {
			return (string) $plain;
		}
	}
	return false;
}

/**
 * Valor guardado (cifrado o antiguo en claro) del carnet de un pedido; los subpedidos de Dokan no copian el meta
 * del carnet, así que se recurre al pedido padre.
 *
 * @param WC_Order $order Pedido.
 * @return string
 */
function islabeya_order_carnet_raw( $order ) {
	foreach ( islabeya_carnet_meta_keys() as $key ) {
		$value = (string) $order->get_meta( $key );
		if ( '' !== $value ) {
			return $value;
		}
	}
	$parent = $order->get_parent_id() ? wc_get_order( $order->get_parent_id() ) : null;
	return $parent ? islabeya_order_carnet_raw( $parent ) : '';
}

/**
 * Carnet del pedido en claro, sin decidir quién lo ve (eso lo hacen los llamadores: islabeya_carnet_view(),
 * islabeya_order_carnet_for_viewer()). El de envío si existe y, si no, el de facturación. '' si no hay o no se puede descifrar.
 *
 * @param WC_Order $order Pedido.
 * @return string
 */
function islabeya_order_carnet( $order ) {
	$plain = islabeya_decrypt_carnet( islabeya_order_carnet_raw( $order ) );
	return false === $plain ? '' : $plain;
}

/**
 * ¿Hay un carnet cifrado que no se puede abrir (falta o es incorrecta la clave, o el valor fue manipulado)?
 *
 * @param WC_Order $order Pedido.
 * @return bool
 */
function islabeya_order_carnet_unreadable( $order ) {
	return false === islabeya_decrypt_carnet( islabeya_order_carnet_raw( $order ) );
}

/**
 * ¿Es $user el vendedor Dokan dueño del pedido (o personal suyo con permiso de ver pedidos)?
 *
 * @param WC_Order     $order Pedido.
 * @param WP_User|null $user  Usuario.
 * @return bool
 */
function islabeya_user_is_order_vendor( $order, $user ) {
	if ( ! $order instanceof WC_Order || ! $user instanceof WP_User || ! $user->exists() || ! function_exists( 'dokan_get_seller_id_by_order' ) || $order->get_meta( 'has_sub_order' ) ) {
		return false;
	}
	$vendor = $user->ID;
	if ( user_can( $user, 'vendor_staff' ) ) { // Personal del vendedor (Dokan Pro).
		$vendor = user_can( $user, 'dokan_view_order' ) ? (int) get_user_meta( $user->ID, '_vendor_id', true ) : 0;
	}
	return $vendor > 0 && (int) dokan_get_seller_id_by_order( $order->get_id() ) === (int) $vendor;
}

/**
 * Carnet descifrado para quien mira: administrador/gestor de pedidos (manage_woocommerce) o vendedor Dokan dueño
 * del pedido (o su personal). '' para cualquier otro (cliente, otro vendedor, visitante). Es LA función que debe usar
 * el panel Dokan HTML (pedido del vendedor) para mostrar el carnet.
 *
 * @param WC_Order|int      $order Pedido.
 * @param WP_User|int|null  $user  Usuario; por defecto el actual.
 * @return string
 */
function islabeya_order_carnet_for_viewer( $order, $user = null ) {
	$order = is_numeric( $order ) ? wc_get_order( (int) $order ) : $order;
	$user  = null === $user ? wp_get_current_user() : ( $user instanceof WP_User ? $user : get_userdata( (int) $user ) );
	if ( ! $order instanceof WC_Order || ! $user instanceof WP_User || ! $user->exists() ) {
		return '';
	}
	if ( user_can( $user, 'manage_woocommerce' ) || islabeya_user_is_order_vendor( $order, $user ) ) {
		return islabeya_order_carnet( $order );
	}
	return '';
}

/**
 * Cifra al guardar cualquier pedido (checkout, REST, código, pedidos antiguos). Sin clave, un carnet nuevo o cambiado se
 * descarta con aviso privado antes que guardarlo en claro; uno antiguo sin tocar se deja (no se rompe el pedido).
 *
 * @param WC_Order $order Pedido.
 */
function islabeya_order_cifrar_carnets( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	foreach ( $order->get_meta_data() as $meta ) {
		$data = $meta->get_data();
		if ( ! in_array( $data['key'], islabeya_carnet_meta_keys(), true ) || ! is_string( $data['value'] ) || ! preg_match( '/^[0-9]{1,20}$/', $data['value'] ) ) {
			continue;
		}
		$cipher = islabeya_encrypt_carnet( $data['value'] );
		if ( ! is_wp_error( $cipher ) ) {
			$order->update_meta_data( $data['key'], $cipher );
		} elseif ( empty( $data['id'] ) || $meta->get_changes() ) {
			$order->delete_meta_data( $data['key'] );
			islabeya_carnet_log( 'Carnet no guardado en el pedido #' . $order->get_id() . ': ' . $cipher->get_error_code() );
		}
	}
}
add_action( 'woocommerce_before_order_object_save', 'islabeya_order_cifrar_carnets', 5 );

/**
 * Checkout: el alias interno sale del carnet del formulario y, sin clave, el pedido NO se crea (WooCommerce muestra el
 * mensaje de la excepción). Va antes de guardar: el valor en claro que WooCommerce copia del formulario nunca llega a la BD.
 *
 * @param WC_Order $order Pedido.
 * @throws Exception Sin clave de cifrado.
 */
function islabeya_checkout_carnet_al_pedido( $order ) {
	foreach ( array( 'shipping', 'billing' ) as $section ) {
		$card = preg_replace( '/\D/', '', (string) $order->get_meta( "_{$section}_identity_card" ) );
		if ( '' !== $card ) {
			$order->update_meta_data( "_{$section}_identity_card", $card );
			$order->update_meta_data( "_{$section}_carnet", $card );
		}
	}
	if ( '' !== islabeya_order_carnet_raw( $order ) && 'ok' !== islabeya_data_key_status() ) {
		islabeya_carnet_log( 'Pedido bloqueado: ISLABEYA_DATA_KEY ' . islabeya_data_key_status() );
		throw new Exception( islabeya_carnet_config_message() ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
add_action( 'woocommerce_checkout_create_order', 'islabeya_checkout_carnet_al_pedido', 30 );

/**
 * Mensaje de «falta la clave»: claro para el administrador, neutro para el cliente.
 *
 * @return string
 */
function islabeya_carnet_config_message() {
	if ( current_user_can( 'manage_woocommerce' ) ) {
		return __( 'Configuración pendiente: define ISLABEYA_DATA_KEY en wp-config.php (32 bytes en base64) para poder guardar el carnet cifrado. Ver docs/cifrado-carnet.md.', 'temaislabeya' );
	}
	return __( 'No podemos confirmar el pedido ahora mismo por un problema de configuración de la tienda. Avisa al administrador.', 'temaislabeya' );
}

add_action(
	'woocommerce_after_checkout_validation',
	static function ( $data, $errors ) {
		if ( 'ok' !== islabeya_data_key_status() ) {
			$errors->add( 'islabeya_data_key', islabeya_carnet_config_message() );
		}
	},
	40,
	2
);

/**
 * WooCommerce copia a la ficha del cliente todo campo con prefijo billing_ o shipping_ del checkout: el carnet no se guarda en el
 * perfil (RF-041.CA10), solo cifrado en el pedido. También borra el que quedara de pedidos anteriores.
 *
 * @param WC_Customer $customer Cliente.
 */
add_action(
	'woocommerce_checkout_update_customer',
	static function ( $customer ) {
		$customer->delete_meta_data( 'shipping_identity_card' );
		$customer->delete_meta_data( 'billing_identity_card' );
	}
);

/**
 * ¿Se está construyendo la carga de un webhook de WooCommerce? Va a terceros, y WooCommerce la construye con el usuario
 * que creó el webhook (normalmente un administrador), así que no basta con mirar el usuario.
 *
 * @return bool
 */
function islabeya_is_webhook_payload() {
	foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) as $frame ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace
		if ( 'build_payload' === ( $frame['function'] ?? '' ) && 'WC_Webhook' === ( $frame['class'] ?? '' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * REST (WooCommerce y Dokan): ni el valor cifrado ni el claro salen en `meta_data` salvo para el administrador o gestor
 * (`manage_woocommerce`) y para el vendedor dueño del pedido (carnet descifrado, también en subpedidos). Los webhooks no lo
 * llevan por defecto (van a terceros). El filtro `islabeya_rest_expose_carnet( $expose, $order, $user )` decide en ambos casos.
 *
 * @param WP_REST_Response $response Respuesta.
 * @param WC_Order         $order    Pedido.
 * @return WP_REST_Response
 */
function islabeya_rest_filtrar_carnet( $response, $order ) {
	$data = $response instanceof WP_REST_Response ? $response->get_data() : null;
	if ( ! is_array( $data ) || ! isset( $data['meta_data'] ) || ! $order instanceof WC_Order ) {
		return $response;
	}
	$keys = islabeya_carnet_meta_keys();
	$meta = array();
	foreach ( (array) $data['meta_data'] as $m ) {
		$key = $m instanceof WC_Meta_Data ? $m->get_data()['key'] : ( $m['key'] ?? '' );
		if ( ! in_array( $key, $keys, true ) ) {
			$meta[] = $m;
		}
	}
	$user   = wp_get_current_user();
	$expose = ! islabeya_is_webhook_payload() && ( user_can( $user, 'manage_woocommerce' ) || islabeya_user_is_order_vendor( $order, $user ) );
	if ( apply_filters( 'islabeya_rest_expose_carnet', $expose, $order, $user ) ) {
		$card = islabeya_order_carnet( $order );
		if ( '' !== $card ) {
			$meta[] = new WC_Meta_Data( array( 'id' => 0, 'key' => '_shipping_identity_card', 'value' => $card ) );
		}
	}
	$data['meta_data'] = $meta;
	$response->set_data( $data );
	return $response;
}
add_filter( 'woocommerce_rest_prepare_shop_order_object', 'islabeya_rest_filtrar_carnet', 99, 2 );
add_filter( 'dokan_rest_prepare_shop_order_object', 'islabeya_rest_filtrar_carnet', 99, 2 );

/**
 * Exportador de datos personales: sale descifrado. Borrado: el meta se elimina (valor vacío = delete_meta_data).
 */
add_filter(
	'woocommerce_privacy_export_order_personal_data_meta_value',
	static function ( $value, $meta_key ) {
		if ( in_array( $meta_key, islabeya_carnet_meta_keys(), true ) ) {
			$plain = islabeya_decrypt_carnet( $value );
			return false === $plain ? '' : $plain;
		}
		return $value;
	},
	10,
	2
);
add_filter(
	'woocommerce_privacy_remove_order_personal_data_meta_value',
	static function ( $anon, $meta_key ) {
		return in_array( $meta_key, islabeya_carnet_meta_keys(), true ) ? '' : $anon;
	},
	10,
	2
);

/**
 * Panel del vendedor Dokan (detalle del pedido): carnet solo para el vendedor dueño. Es la salida por defecto hasta que
 * el rediseño del panel (H3) llame a islabeya_order_carnet_for_viewer() donde le convenga (y quite este hook).
 *
 * @param WC_Order $order Pedido.
 */
function islabeya_dokan_mostrar_carnet( $order ) {
	$card = islabeya_order_carnet_for_viewer( $order );
	if ( '' === $card || ! islabeya_user_is_order_vendor( $order, wp_get_current_user() ) ) {
		return;
	}
	echo '<div class="dokan-panel dokan-panel-default dokan-order-carnet"><div class="dokan-panel-heading"><strong>' . esc_html__( 'Carnet de identidad del destinatario', 'temaislabeya' ) . '</strong></div><div class="dokan-panel-body">' . esc_html( $card ) . '</div></div>';
}
add_action( 'dokan_order_detail_after_order_items', 'islabeya_dokan_mostrar_carnet' );

/**
 * Cuántos carnets quedan en claro (pedidos HPOS, posts y copias en fichas de clientes). Para el aviso del admin y WP-CLI.
 *
 * @return array{orders: int, profiles: int}
 */
function islabeya_carnet_count_plain() {
	global $wpdb;
	$in     = "'" . implode( "','", islabeya_carnet_meta_keys() ) . "'";
	$orders = 0;
	foreach ( array( $wpdb->prefix . 'wc_orders_meta', $wpdb->postmeta ) as $table ) {
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
			$orders += (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE meta_key IN ({$in}) AND meta_value REGEXP '^[0-9]{1,20}$'" ); // phpcs:ignore WordPress.DB
		}
	}
	return array(
		'orders'   => $orders,
		'profiles' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key IN ('shipping_identity_card','billing_identity_card') AND meta_value <> ''" ), // phpcs:ignore WordPress.DB
	);
}

/**
 * Avisos del administrador: falta la clave, o quedan carnets sin cifrar (el recuento se guarda 1 h).
 */
add_action(
	'admin_notices',
	static function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$status = islabeya_data_key_status();
		if ( 'ok' !== $status ) {
			$what = 'invalid' === $status ? 'ISLABEYA_DATA_KEY no es válida (32 bytes en base64).' : 'Falta ISLABEYA_DATA_KEY en wp-config.php.';
			echo '<div class="notice notice-error"><p><strong>IslaBeya:</strong> ' . esc_html( $what . ' Sin ella no se pueden guardar ni leer los carnets de identidad (cifrados). Ver docs/cifrado-carnet.md.' ) . '</p></div>';
			return;
		}
		$count = get_transient( 'islabeya_carnet_plain_count' );
		if ( false === $count ) {
			$count = islabeya_carnet_count_plain();
			set_transient( 'islabeya_carnet_plain_count', $count, HOUR_IN_SECONDS );
		}
		if ( $count['orders'] || $count['profiles'] ) {
			echo '<div class="notice notice-warning"><p><strong>IslaBeya:</strong> ' . esc_html( sprintf( 'Quedan %1$d carnets de pedidos y %2$d de fichas de clientes sin cifrar. Ejecuta: wp islabeya encrypt-carnets --purge-profile', $count['orders'], $count['profiles'] ) ) . '</p></div>';
		}
	}
);
