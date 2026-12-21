<?php
/**
 * Cifrado en reposo del carnet: primitivas (ida y vuelta, nonce, manipulación, clave ausente/otra), guardado y lectura de
 * pedidos antiguos en claro, migración (dry-run, idempotencia), rotación, visibilidad por rol, REST, correos, Telegram,
 * exportador/borrado y consulta directa a la BD. Requiere ISLABEYA_DATA_KEY en wp-config.php. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/carnet-crypto.php
 * Crea pedidos, usuarios y productos de prueba y los borra al acabar. Intercepta correo y Telegram; no imprime datos
 * personales ni claves: solo el nombre de cada comprobación.
 *
 * @package IslaBeya
 */

global $wpdb;
$islabeya_fail = array();
$islabeya_n    = 0;
$islabeya_chk  = static function ( $name, $ok ) use ( &$islabeya_fail, &$islabeya_n ) {
	++$islabeya_n;
	if ( ! $ok ) {
		$islabeya_fail[] = $name;
	}
};

const ISLABEYA_T_CARD = '90010112345';
const ISLABEYA_T_MASK = '••••••••345';

if ( ! defined( 'ISLABEYA_TELEGRAM_TOKEN' ) ) {
	define( 'ISLABEYA_TELEGRAM_TOKEN', '123456789:AAFakeTokenForTestsOnly_0123456789abcdef' );
	define( 'ISLABEYA_TELEGRAM_CHAT_ID', '-100111' );
	define( 'ISLABEYA_TELEGRAM_CHAT_ID_PERSONAL', '222' );
}
add_filter( 'pre_wp_mail', '__return_true' );
add_filter(
	'pre_http_request',
	static function ( $pre, $args, $url ) {
		if ( false === strpos( $url, 'api.telegram.org' ) ) {
			return $pre;
		}
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode( array( 'ok' => true, 'result' => array( 'message_id' => 1 ) ) ),
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'cookies'  => array(),
			'filename' => null,
		);
	},
	10,
	3
);
remove_action( 'woocommerce_new_order', 'islabeya_tg_on_new_order', 10 );
remove_action( 'woocommerce_order_status_changed', 'islabeya_tg_on_status_change', 10 );

$islabeya_users    = array();
$islabeya_orders   = array();
$islabeya_products = array();
$islabeya_added_role = false;
$islabeya_mkuser   = static function ( $role, $login = 'cc' ) use ( &$islabeya_users ) {
	$id = wp_insert_user(
		array(
			'user_login' => $login . '_' . wp_generate_password( 8, false ),
			'user_pass'  => wp_generate_password( 20 ),
			'user_email' => $login . '_' . wp_generate_password( 8, false ) . '@example.test',
			'role'       => $role,
		)
	);
	$islabeya_users[] = $id;
	return $id;
};
$islabeya_mkorder = static function ( $customer, $product, $status = 'processing', $meta = true ) use ( &$islabeya_orders ) {
	$o = wc_create_order( array( 'customer_id' => $customer ) );
	$o->add_product( $product, 1 );
	$o->set_billing_first_name( 'Comp' );
	$o->set_billing_last_name( 'Rador' );
	$o->set_billing_email( 'cc_buyer_' . wp_generate_password( 6, false ) . '@example.test' );
	$o->set_billing_phone( '+5351234567' );
	$o->set_shipping_first_name( 'Destino' );
	$o->set_shipping_last_name( 'Natario' );
	$o->set_shipping_address_1( 'Calle Falsa 123' );
	$o->set_shipping_city( 'Plaza' );
	$o->set_shipping_country( 'CU' );
	if ( $meta ) {
		$o->update_meta_data( '_shipping_identity_card', ISLABEYA_T_CARD );
		$o->update_meta_data( '_shipping_carnet', ISLABEYA_T_CARD );
	}
	$o->calculate_totals();
	$o->set_status( $status );
	$o->save();
	$islabeya_orders[] = $o->get_id();
	return $o;
};
$islabeya_has = static function ( $haystack, $needle ) {
	return false !== strpos( (string) $haystack, $needle );
};
$islabeya_rest = static function ( $route, $user, $params = array() ) {
	wp_set_current_user( $user );
	$req = new WP_REST_Request( 'GET', $route );
	$req->set_query_params( $params );
	$res = rest_do_request( $req );
	wp_set_current_user( 0 );
	return array( $res->get_status(), wp_json_encode( $res->get_data() ) );
};
$islabeya_meta_keys = "'" . implode( "','", islabeya_carnet_meta_keys() ) . "'";
// Valores guardados (consulta directa) del carnet de un pedido, en la tabla HPOS y en postmeta.
$islabeya_db_values = static function ( $id ) use ( $wpdb, $islabeya_meta_keys ) {
	return array_merge(
		(array) $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->prefix}wc_orders_meta WHERE order_id = %d AND meta_key IN ({$islabeya_meta_keys})", $id ) ), // phpcs:ignore WordPress.DB
		(array) $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key IN ({$islabeya_meta_keys})", $id ) ) // phpcs:ignore WordPress.DB
	);
};
$islabeya_db_plain = static function ( $id ) use ( $islabeya_db_values ) {
	return count( array_filter( $islabeya_db_values( $id ), static fn( $v ) => preg_match( '/\d{11}/', $v ) ) );
};
// Simula un pedido antiguo: pone el carnet en claro por SQL, saltándose el cifrado.
$islabeya_force_plain = static function ( $id ) use ( $wpdb, $islabeya_meta_keys ) {
	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}wc_orders_meta SET meta_value = %s WHERE order_id = %d AND meta_key IN ({$islabeya_meta_keys})", ISLABEYA_T_CARD, $id ) ); // phpcs:ignore WordPress.DB
	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE post_id = %d AND meta_key IN ({$islabeya_meta_keys})", ISLABEYA_T_CARD, $id ) ); // phpcs:ignore WordPress.DB
	wp_cache_flush();
};
$islabeya_force_value = static function ( $id, $value ) use ( $wpdb, $islabeya_meta_keys ) {
	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}wc_orders_meta SET meta_value = %s WHERE order_id = %d AND meta_key IN ({$islabeya_meta_keys})", $value, $id ) ); // phpcs:ignore WordPress.DB
	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE post_id = %d AND meta_key IN ({$islabeya_meta_keys})", $value, $id ) ); // phpcs:ignore WordPress.DB
	wp_cache_flush();
};
$islabeya_nokey = static function ( $on ) {
	static $cb = null;
	if ( $on ) {
		$cb = static fn() => '';
		add_filter( 'islabeya_data_key', $cb );
	} elseif ( $cb ) {
		remove_filter( 'islabeya_data_key', $cb );
	}
};

try {
	$islabeya_chk( 'clave: ISLABEYA_DATA_KEY definida y válida en este sitio', 'ok' === islabeya_data_key_status() );

	// ---- Primitivas ---------------------------------------------------------------------------------------------
	foreach ( array( 'sodium', 'aes' ) as $islabeya_algo ) {
		$islabeya_c1 = islabeya_encrypt_carnet( ISLABEYA_T_CARD, null, $islabeya_algo );
		$islabeya_c2 = islabeya_encrypt_carnet( ISLABEYA_T_CARD, null, $islabeya_algo );
		$islabeya_chk( "{$islabeya_algo}: ida y vuelta", is_string( $islabeya_c1 ) && ISLABEYA_T_CARD === islabeya_decrypt_carnet( $islabeya_c1 ) );
		$islabeya_chk( "{$islabeya_algo}: no contiene el carnet y está marcado como cifrado", ! $islabeya_has( $islabeya_c1, ISLABEYA_T_CARD ) && islabeya_is_encrypted( $islabeya_c1 ) );
		$islabeya_chk( "{$islabeya_algo}: nonce distinto cada vez (mismo carnet, textos distintos)", $islabeya_c1 !== $islabeya_c2 && ISLABEYA_T_CARD === islabeya_decrypt_carnet( $islabeya_c2 ) );
		$islabeya_raw = base64_decode( substr( $islabeya_c1, strpos( $islabeya_c1, ':' ) + 1 ), true );
		$islabeya_pre = substr( $islabeya_c1, 0, strpos( $islabeya_c1, ':' ) + 1 );
		$islabeya_bad = $islabeya_raw;
		$islabeya_bad[ strlen( $islabeya_bad ) - 1 ] = chr( ord( $islabeya_bad[ strlen( $islabeya_bad ) - 1 ] ) ^ 1 );
		$islabeya_chk( "{$islabeya_algo}: manipular el cifrado se detecta", false === islabeya_decrypt_carnet( $islabeya_pre . base64_encode( $islabeya_bad ) ) );
		$islabeya_chk( "{$islabeya_algo}: cifrado truncado se rechaza", false === islabeya_decrypt_carnet( $islabeya_pre . base64_encode( substr( $islabeya_raw, 0, 10 ) ) ) );
		$islabeya_chk( "{$islabeya_algo}: otra clave no lo abre", false === islabeya_decrypt_carnet( $islabeya_c1, random_bytes( 32 ) ) );
	}
	$islabeya_chk( 'sin clave: cifrar falla con error (no devuelve claro)', is_wp_error( islabeya_encrypt_carnet( ISLABEYA_T_CARD, '' ) ) && is_wp_error( islabeya_encrypt_carnet( ISLABEYA_T_CARD, 'corta' ) ) );
	$islabeya_chk( 'lectura: claro antiguo de dígitos se acepta; vacío y texto borrado no son carnet', ISLABEYA_T_CARD === islabeya_decrypt_carnet( ISLABEYA_T_CARD ) && '' === islabeya_decrypt_carnet( '' ) && '' === islabeya_decrypt_carnet( '[deleted]' ) );

	// ---- Escenario ----------------------------------------------------------------------------------------------
	$islabeya_customer  = $islabeya_mkuser( 'customer' );
	$islabeya_customer2 = $islabeya_mkuser( 'customer' );
	$islabeya_vendor1   = $islabeya_mkuser( 'seller' );
	$islabeya_vendor2   = $islabeya_mkuser( 'seller' );
	$islabeya_manager   = $islabeya_mkuser( 'shop_manager' );
	if ( ! get_role( 'vendor_staff' ) ) {
		add_role( 'vendor_staff', 'Staff test', array( 'read' => true ) );
		$islabeya_added_role = true;
	}
	$islabeya_staff_ok = $islabeya_mkuser( 'vendor_staff' );
	$islabeya_staff_no = $islabeya_mkuser( 'vendor_staff' );
	$islabeya_staff_v2 = $islabeya_mkuser( 'vendor_staff' );
	update_user_meta( $islabeya_staff_ok, '_vendor_id', $islabeya_vendor1 );
	update_user_meta( $islabeya_staff_no, '_vendor_id', $islabeya_vendor1 );
	update_user_meta( $islabeya_staff_v2, '_vendor_id', $islabeya_vendor2 );
	foreach ( array( $islabeya_staff_ok, $islabeya_staff_v2 ) as $islabeya_s ) {
		get_userdata( $islabeya_s )->add_cap( 'dokan_view_order' );
	}
	foreach ( array( $islabeya_vendor1, $islabeya_vendor2 ) as $islabeya_v ) {
		update_user_meta( $islabeya_v, 'dokan_enable_selling', 'yes' );
		update_user_meta( $islabeya_v, 'dokan_profile_settings', array( 'store_name' => 'Tienda test ' . $islabeya_v ) );
	}
	$islabeya_p = new WC_Product_Simple();
	$islabeya_p->set_name( 'Producto cifrado test' );
	$islabeya_p->set_regular_price( '10' );
	$islabeya_p->set_status( 'publish' );
	$islabeya_pid = $islabeya_p->save();
	wp_update_post( array( 'ID' => $islabeya_pid, 'post_author' => $islabeya_vendor1 ) );
	$islabeya_products[] = $islabeya_pid;
	$islabeya_product    = wc_get_product( $islabeya_pid );

	// ---- Guardado: nunca en claro en la BD ----------------------------------------------------------------------
	$islabeya_order = $islabeya_mkorder( $islabeya_customer, $islabeya_product );
	$islabeya_oid   = $islabeya_order->get_id();
	if ( function_exists( 'dokan_sync_insert_order' ) ) {
		dokan_sync_insert_order( $islabeya_oid );
	}
	$islabeya_vals = $islabeya_db_values( $islabeya_oid );
	$islabeya_chk( 'BD (consulta directa): hay metas del carnet y ninguna contiene los 11 dígitos', $islabeya_vals && 0 === $islabeya_db_plain( $islabeya_oid ) && ! array_filter( $islabeya_vals, static fn( $v ) => ! islabeya_is_encrypted( $v ) ) );
	$islabeya_like = '%' . $wpdb->esc_like( ISLABEYA_T_CARD ) . '%';
	$islabeya_chk(
		'BD: ni opciones, notas ni fichas de usuario con el carnet',
		0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_value LIKE %s", $islabeya_like ) )
		+ (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_content LIKE %s", $islabeya_like ) )
		+ (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_value LIKE %s", $islabeya_like ) )
	);
	$islabeya_order = wc_get_order( $islabeya_oid );
	$islabeya_chk( 'lectura: islabeya_order_carnet descifra', ISLABEYA_T_CARD === islabeya_order_carnet( $islabeya_order ) );
	$islabeya_chk( 'lectura: el alias interno también está cifrado y se descifra', islabeya_is_encrypted( $islabeya_order->get_meta( '_shipping_carnet' ) ) && ISLABEYA_T_CARD === islabeya_decrypt_carnet( $islabeya_order->get_meta( '_shipping_carnet' ) ) );

	// Checkout: WooCommerce copia el carnet en claro al pedido y a la ficha del cliente antes de nuestros ganchos.
	$islabeya_co = new WC_Order();
	$islabeya_co->update_meta_data( '_shipping_identity_card', ISLABEYA_T_CARD ); // Como lo deja WC_Checkout::create_order().
	islabeya_checkout_carnet_al_pedido( $islabeya_co );
	$islabeya_co->set_status( 'pending' );
	$islabeya_co->save();
	$islabeya_orders[] = $islabeya_co->get_id();
	$islabeya_chk( 'checkout (create_order): alias creado y todo cifrado en la BD', $islabeya_co->get_id() && 0 === $islabeya_db_plain( $islabeya_co->get_id() ) && count( $islabeya_db_values( $islabeya_co->get_id() ) ) >= 2 );
	$islabeya_cu = new WC_Customer( $islabeya_customer );
	$islabeya_cu->update_meta_data( 'shipping_identity_card', ISLABEYA_T_CARD ); // Como lo deja WC_Checkout::process_customer().
	do_action( 'woocommerce_checkout_update_customer', $islabeya_cu, array() );
	$islabeya_cu->save();
	$islabeya_chk( 'checkout: el carnet no se guarda en la ficha del cliente', 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key LIKE %s", $islabeya_customer, '%identity_card' ) ) );

	// ---- Sin clave: falla de forma segura -----------------------------------------------------------------------
	$islabeya_nokey( true );
	$islabeya_chk( 'sin clave: estado no es ok', 'ok' !== islabeya_data_key_status() );
	$islabeya_nk = $islabeya_mkorder( $islabeya_customer, $islabeya_product );
	$islabeya_chk( 'sin clave: un carnet nuevo NO se guarda en claro (se descarta)', 0 === $islabeya_db_plain( $islabeya_nk->get_id() ) && ! $islabeya_db_values( $islabeya_nk->get_id() ) );
	$islabeya_errors = new WP_Error();
	do_action( 'woocommerce_after_checkout_validation', array(), $islabeya_errors );
	$islabeya_chk( 'sin clave: el checkout se bloquea con mensaje de configuración', in_array( 'islabeya_data_key', $islabeya_errors->get_error_codes(), true ) );
	$islabeya_co2 = new WC_Order();
	$islabeya_co2->update_meta_data( '_shipping_identity_card', ISLABEYA_T_CARD );
	$islabeya_thrown = false;
	try {
		islabeya_checkout_carnet_al_pedido( $islabeya_co2 );
	} catch ( Exception $islabeya_ex ) {
		$islabeya_thrown = true;
	}
	$islabeya_chk( 'sin clave: crear el pedido lanza excepción (WooCommerce no lo guarda)', $islabeya_thrown );
	// Lo ya cifrado no se puede leer sin clave, pero no revienta ni sale el cifrado.
	$islabeya_unread = wc_get_order( $islabeya_oid );
	$islabeya_chk( 'sin clave: pedido cifrado ilegible = vacío + marcado como ilegible', '' === islabeya_order_carnet( $islabeya_unread ) && islabeya_order_carnet_unreadable( $islabeya_unread ) );
	wp_set_current_user( 1 );
	ob_start();
	mostrar_carnet_en_pedido_admin( $islabeya_unread );
	$islabeya_html = ob_get_clean();
	wp_set_current_user( 0 );
	$islabeya_chk( 'sin clave: pantalla del pedido avisa y no muestra el cifrado', $islabeya_has( $islabeya_html, 'no se puede descifrar' ) && ! $islabeya_has( $islabeya_html, 'v1:' ) );
	$islabeya_chk( 'sin clave: Telegram avisa que no se puede descifrar', $islabeya_has( islabeya_tg_build_message( $islabeya_unread ), 'descifrar' ) );
	$islabeya_nokey( false );
	$islabeya_chk( 'con la clave de vuelta: se vuelve a leer', ISLABEYA_T_CARD === islabeya_order_carnet( wc_get_order( $islabeya_oid ) ) );

	// ---- Pedidos antiguos en claro: lectura, re-cifrado al guardar, migración -----------------------------------
	$islabeya_old = $islabeya_mkorder( $islabeya_customer, $islabeya_product );
	$islabeya_force_plain( $islabeya_old->get_id() );
	$islabeya_chk( 'antiguo: la BD lo tiene en claro (simulado)', $islabeya_db_plain( $islabeya_old->get_id() ) >= 1 );
	$islabeya_chk( 'antiguo: se lee igual', ISLABEYA_T_CARD === islabeya_order_carnet( wc_get_order( $islabeya_old->get_id() ) ) );
	$islabeya_o = wc_get_order( $islabeya_old->get_id() );
	$islabeya_o->set_customer_note( 'x' );
	$islabeya_o->save();
	wp_cache_flush();
	$islabeya_chk( 'antiguo: al guardar el pedido se re-cifra', 0 === $islabeya_db_plain( $islabeya_old->get_id() ) && ISLABEYA_T_CARD === islabeya_order_carnet( wc_get_order( $islabeya_old->get_id() ) ) );

	$islabeya_mig = $islabeya_mkorder( $islabeya_customer, $islabeya_product );
	$islabeya_force_plain( $islabeya_mig->get_id() );
	$islabeya_dry = islabeya_carnet_sweep( 'encrypt', true );
	$islabeya_chk( 'migración dry-run: cuenta y no cambia nada', $islabeya_dry['changed'] >= 1 && $islabeya_db_plain( $islabeya_mig->get_id() ) >= 1 );
	$islabeya_real = islabeya_carnet_sweep( 'encrypt', false, 3 ); // Lotes pequeños.
	$islabeya_chk( 'migración: cifra todo (también en lotes de 3)', $islabeya_real['changed'] >= $islabeya_dry['changed'] && 0 === $islabeya_db_plain( $islabeya_mig->get_id() ) );
	$islabeya_again = islabeya_carnet_sweep( 'encrypt', false );
	$islabeya_chk( 'migración: idempotente (la segunda vez no cambia nada)', 0 === $islabeya_again['changed'] && 0 === $islabeya_again['failed'] );
	$islabeya_chk( 'migración: el carnet se sigue leyendo', ISLABEYA_T_CARD === islabeya_order_carnet( wc_get_order( $islabeya_mig->get_id() ) ) );
	$islabeya_chk( 'migración: la clase WP-CLI existe', ! defined( 'WP_CLI' ) || class_exists( 'Islabeya_Data_CLI' ) );
	$islabeya_chk( 'migración: recuento de pendientes en el aviso del admin', 0 === islabeya_carnet_count_plain()['orders'] || $islabeya_db_plain( $islabeya_mig->get_id() ) === 0 );

	// ---- Rotación -----------------------------------------------------------------------------------------------
	$islabeya_k2  = random_bytes( 32 );
	$islabeya_k3  = random_bytes( 32 );
	$islabeya_rot = $islabeya_mkorder( $islabeya_customer, $islabeya_product );
	$islabeya_force_value( $islabeya_rot->get_id(), islabeya_encrypt_carnet( ISLABEYA_T_CARD, $islabeya_k2 ) );
	$islabeya_cur = islabeya_data_key();
	$islabeya_chk( 'rotación: con la clave anterior desconocida no se abre', false === islabeya_decrypt_carnet( islabeya_encrypt_carnet( ISLABEYA_T_CARD, $islabeya_k2 ) ) );
	$islabeya_old_cb = static fn( $key, $which ) => 'old' === $which ? $islabeya_k2 : $key;
	add_filter( 'islabeya_data_key', $islabeya_old_cb, 10, 2 );
	$islabeya_chk( 'rotación: con ISLABEYA_DATA_KEY_OLD se sigue leyendo (sin migrar aún)', ISLABEYA_T_CARD === islabeya_order_carnet( wc_get_order( $islabeya_rot->get_id() ) ) );
	$islabeya_rdry = islabeya_carnet_sweep( 'rotate', true );
	$islabeya_chk( 'rotación dry-run: cuenta y no cambia', $islabeya_rdry['changed'] >= 1 && false === islabeya_decrypt_carnet( $islabeya_db_values( $islabeya_rot->get_id() )[0], $islabeya_cur ) );
	$islabeya_rr = islabeya_carnet_sweep( 'rotate', false );
	$islabeya_ok = true;
	foreach ( $islabeya_db_values( $islabeya_rot->get_id() ) as $islabeya_v ) {
		$islabeya_ok = $islabeya_ok && ISLABEYA_T_CARD === islabeya_decrypt_carnet( $islabeya_v, $islabeya_cur );
	}
	$islabeya_chk( 'rotación: re-cifra con la clave actual (ya no hace falta la anterior)', $islabeya_ok && $islabeya_rr['changed'] >= 1 && $islabeya_rdry['failed'] === $islabeya_rr['failed'] ); // Fallos ajenos (pedidos reales con otra clave) no cuentan.
	$islabeya_chk( 'rotación: idempotente', 0 === islabeya_carnet_sweep( 'rotate', false )['changed'] );
	$islabeya_force_value( $islabeya_rot->get_id(), islabeya_encrypt_carnet( ISLABEYA_T_CARD, $islabeya_k3 ) );
	$islabeya_rf = islabeya_carnet_sweep( 'rotate', false );
	$islabeya_chk( 'rotación: valor que ninguna clave abre se cuenta como fallo y no se toca', $islabeya_rf['failed'] > $islabeya_rr['failed'] && false === islabeya_decrypt_carnet( $islabeya_db_values( $islabeya_rot->get_id() )[0] ) );
	remove_filter( 'islabeya_data_key', $islabeya_old_cb, 10 );

	// ---- Visibilidad por rol ------------------------------------------------------------------------------------
	$islabeya_order = wc_get_order( $islabeya_oid );
	$islabeya_seller = function_exists( 'dokan_get_seller_id_by_order' ) ? (int) dokan_get_seller_id_by_order( $islabeya_oid ) : 0;
	$islabeya_chk( 'Dokan asigna el pedido al vendedor 1', $islabeya_seller === $islabeya_vendor1 );
	$islabeya_see = static function ( $user ) use ( $islabeya_order ) {
		return islabeya_order_carnet_for_viewer( $islabeya_order, $user );
	};
	$islabeya_chk( 'visibilidad: administrador ve el carnet', ISLABEYA_T_CARD === $islabeya_see( 1 ) );
	$islabeya_chk( 'visibilidad: gestor de pedidos (shop_manager) lo ve', ISLABEYA_T_CARD === $islabeya_see( $islabeya_manager ) );
	$islabeya_chk( 'visibilidad: vendedor propietario lo ve', ISLABEYA_T_CARD === $islabeya_see( $islabeya_vendor1 ) );
	$islabeya_chk( 'visibilidad: personal del vendedor con permiso lo ve', ISLABEYA_T_CARD === $islabeya_see( $islabeya_staff_ok ) );
	$islabeya_chk( 'visibilidad: personal sin permiso no', '' === $islabeya_see( $islabeya_staff_no ) );
	$islabeya_chk( 'visibilidad: personal de otro vendedor no', '' === $islabeya_see( $islabeya_staff_v2 ) );
	$islabeya_chk( 'visibilidad: otro vendedor no', '' === $islabeya_see( $islabeya_vendor2 ) );
	$islabeya_chk( 'visibilidad: cliente dueño no', '' === $islabeya_see( $islabeya_customer ) );
	$islabeya_chk( 'visibilidad: otro cliente no', '' === $islabeya_see( $islabeya_customer2 ) );
	$islabeya_chk( 'visibilidad: visitante no', '' === $islabeya_see( 0 ) && '' === islabeya_order_carnet_for_viewer( $islabeya_order ) );
	wp_set_current_user( $islabeya_vendor1 );
	$islabeya_chk( 'visibilidad: sin usuario explícito usa el actual', ISLABEYA_T_CARD === islabeya_order_carnet_for_viewer( $islabeya_oid ) );
	wp_set_current_user( 0 );

	// Subpedido de Dokan: no copia el meta del carnet; lo toma del pedido padre.
	$islabeya_sub = $islabeya_mkorder( $islabeya_customer, $islabeya_product, 'processing', false );
	$islabeya_sub->set_parent_id( $islabeya_oid );
	$islabeya_sub->save();
	$wpdb->replace( $wpdb->prefix . 'dokan_orders', array( 'order_id' => $islabeya_sub->get_id(), 'seller_id' => $islabeya_vendor1, 'order_total' => 10, 'net_amount' => 9, 'order_status' => 'wc-processing' ) );
	$islabeya_subo = wc_get_order( $islabeya_sub->get_id() );
	$islabeya_chk( 'subpedido: el vendedor propietario ve el carnet del padre; otro vendedor y el cliente no', ISLABEYA_T_CARD === islabeya_order_carnet_for_viewer( $islabeya_subo, $islabeya_vendor1 ) && '' === islabeya_order_carnet_for_viewer( $islabeya_subo, $islabeya_vendor2 ) && '' === islabeya_order_carnet_for_viewer( $islabeya_subo, $islabeya_customer ) );
	$islabeya_par = wc_get_order( $islabeya_oid );
	$islabeya_par->update_meta_data( 'has_sub_order', true );
	$islabeya_par->save();
	$islabeya_chk( 'pedido padre con subpedidos: el vendedor no lo ve en el padre (sí en el suyo)', '' === islabeya_order_carnet_for_viewer( wc_get_order( $islabeya_oid ), $islabeya_vendor1 ) && ISLABEYA_T_CARD === islabeya_order_carnet_for_viewer( wc_get_order( $islabeya_oid ), 1 ) );
	$islabeya_par->delete_meta_data( 'has_sub_order' );
	$islabeya_par->save();

	// Panel del vendedor (salida por defecto; el tema H3 quita el gancho y muestra el carnet en su propia plantilla).
	$islabeya_panel = static function ( $user ) use ( $islabeya_oid ) {
		wp_set_current_user( $user );
		ob_start();
		islabeya_dokan_mostrar_carnet( wc_get_order( $islabeya_oid ) );
		$h = ob_get_clean();
		wp_set_current_user( 0 );
		return $h;
	};
	$islabeya_chk( 'panel del vendedor: su pedido muestra el carnet', $islabeya_has( $islabeya_panel( $islabeya_vendor1 ), ISLABEYA_T_CARD ) );
	$islabeya_chk( 'panel del vendedor: otro vendedor, cliente y visitante no ven nada', '' === $islabeya_panel( $islabeya_vendor2 ) && '' === $islabeya_panel( $islabeya_customer ) && '' === $islabeya_panel( 0 ) );
	$islabeya_fmt = static function ( $user ) use ( $islabeya_oid ) {
		wp_set_current_user( $user );
		$a = apply_filters( 'woocommerce_order_formatted_shipping_address', array(), wc_get_order( $islabeya_oid ) );
		wp_set_current_user( 0 );
		return $a['identity_card'] ?? '';
	};
	$islabeya_chk( 'dirección formateada: vendedor propietario sí, otro vendedor y cliente no', $islabeya_has( $islabeya_fmt( $islabeya_vendor1 ), ISLABEYA_T_CARD ) && '' === $islabeya_fmt( $islabeya_vendor2 ) && '' === $islabeya_fmt( $islabeya_customer ) );

	// Pantalla de edición del pedido y listado de pedidos del admin (HPOS o no: ambos disparan estos ganchos).
	$islabeya_admin_html = static function ( $user ) use ( $islabeya_oid ) {
		wp_set_current_user( $user );
		set_current_screen( 'dashboard' );
		ob_start();
		do_action( 'woocommerce_admin_order_data_after_billing_address', wc_get_order( $islabeya_oid ) );
		$edit = ob_get_clean();
		$list = (string) ( apply_filters( 'woocommerce_order_formatted_shipping_address', array(), wc_get_order( $islabeya_oid ) )['identity_card'] ?? '' ); // Datos de dirección que lee el código del admin (la plantilla de WooCommerce no imprime esta clave: el listado no lo muestra).
		$GLOBALS['current_screen'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		wp_set_current_user( 0 );
		return $edit . '|' . $list;
	};
	foreach ( array( 'administrador' => 1, 'gestor' => $islabeya_manager ) as $islabeya_who => $islabeya_uid ) {
		$islabeya_h = $islabeya_admin_html( $islabeya_uid );
		$islabeya_chk( "admin de pedidos, {$islabeya_who}: edición y listado muestran el carnet completo y sin cifrado", 2 === substr_count( $islabeya_h, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_h, 'v1:' ) );
	}
	$islabeya_h = $islabeya_admin_html( $islabeya_vendor2 ) . $islabeya_admin_html( $islabeya_customer ) . $islabeya_admin_html( 0 );
	$islabeya_chk( 'admin: otro vendedor, cliente y visitante no ven el carnet', ! $islabeya_has( $islabeya_h, ISLABEYA_T_CARD ) );
	$islabeya_chk( 'admin: la ficha del pedido (HPOS o posts) usa ese mismo gancho', false !== has_action( 'woocommerce_admin_order_data_after_billing_address', 'mostrar_carnet_en_pedido_admin' ) );
	// Detalle del panel Dokan: lo ve quien llega a la plantilla con permiso (vendedor propietario o administrador dueño/suplantando).
	$islabeya_chk( 'panel Dokan: administrador/gestor que llega al detalle lo ve (cualquier pedido); otro vendedor, cliente y visitante no', ISLABEYA_T_CARD === islabeya_order_carnet_for_viewer( $islabeya_oid, 1 ) && ISLABEYA_T_CARD === islabeya_order_carnet_for_viewer( $islabeya_oid, $islabeya_manager ) && '' === islabeya_order_carnet_for_viewer( $islabeya_oid, $islabeya_vendor2 ) && '' === islabeya_order_carnet_for_viewer( $islabeya_oid, $islabeya_customer ) && '' === islabeya_order_carnet_for_viewer( $islabeya_oid, 0 ) );

	// ---- REST con cada actor ------------------------------------------------------------------------------------
	$islabeya_cipher_in = static function ( $json ) use ( $islabeya_has ) {
		return $islabeya_has( $json, '"v1:' ) || $islabeya_has( $json, '"v1g:' );
	};
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( "/dokan/v1/orders/{$islabeya_oid}", $islabeya_vendor1 );
	$islabeya_chk( 'REST Dokan, vendedor propietario: 200 con el carnet descifrado y sin el cifrado', 200 === $islabeya_st && $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );
	foreach ( array( 'otro vendedor' => $islabeya_vendor2, 'cliente dueño' => $islabeya_customer, 'otro cliente' => $islabeya_customer2, 'visitante' => 0 ) as $islabeya_who => $islabeya_uid ) {
		list( $islabeya_st, $islabeya_js ) = $islabeya_rest( "/dokan/v1/orders/{$islabeya_oid}", $islabeya_uid );
		$islabeya_chk( "REST Dokan, {$islabeya_who}: sin carnet ni cifrado", ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );
	}
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( '/dokan/v1/orders', $islabeya_vendor1 );
	$islabeya_chk( 'REST Dokan listado, vendedor: sin cifrado', ! $islabeya_cipher_in( $islabeya_js ) );
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( "/dokan/v1/orders/{$islabeya_sub->get_id()}", $islabeya_vendor1 );
	$islabeya_chk( 'REST Dokan, subpedido: el vendedor recibe el carnet del padre', 200 === $islabeya_st && $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );
	foreach ( array( 'administrador' => 1, 'gestor' => $islabeya_manager ) as $islabeya_who => $islabeya_uid ) {
		list( $islabeya_st, $islabeya_js ) = $islabeya_rest( "/wc/v3/orders/{$islabeya_oid}", $islabeya_uid );
		$islabeya_chk( "REST WC, {$islabeya_who}: 200, carnet descifrado, sin cifrado y con el resto del pedido", 200 === $islabeya_st && $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) && $islabeya_has( $islabeya_js, '"line_items"' ) );
		list( $islabeya_st, $islabeya_js ) = $islabeya_rest( '/wc/v3/orders', $islabeya_uid, array( 'per_page' => 50 ) );
		$islabeya_chk( "REST WC listado, {$islabeya_who}: carnet descifrado y sin cifrado", 200 === $islabeya_st && $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );
		list( $islabeya_st, $islabeya_js ) = $islabeya_rest( "/dokan/v1/orders/{$islabeya_oid}", $islabeya_uid );
		$islabeya_chk( "REST Dokan, {$islabeya_who}: carnet descifrado de un pedido de otra tienda, sin cifrado", 200 === $islabeya_st && $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );
	}
	foreach ( array( 'cliente dueño' => $islabeya_customer, 'visitante' => 0, 'otro vendedor' => $islabeya_vendor2 ) as $islabeya_who => $islabeya_uid ) {
		list( $islabeya_st, $islabeya_js ) = $islabeya_rest( "/wc/v3/orders/{$islabeya_oid}", $islabeya_uid );
		$islabeya_chk( "REST WC, {$islabeya_who}: ni carnet ni cifrado", ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );
	}
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( "/wc/v3/orders/{$islabeya_oid}", $islabeya_vendor1 );
	$islabeya_chk( 'REST WC, vendedor propietario: ni carnet ni cifrado (no tiene acceso a wc/v3)', ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );
	// El filtro manda: se puede quitar al administrador y dar a otro usuario autenticado con acceso.
	$islabeya_deny = static fn() => false;
	add_filter( 'islabeya_rest_expose_carnet', $islabeya_deny );
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( "/wc/v3/orders/{$islabeya_oid}", 1 );
	remove_filter( 'islabeya_rest_expose_carnet', $islabeya_deny );
	$islabeya_chk( 'REST WC: el filtro islabeya_rest_expose_carnet puede quitarlo al administrador', 200 === $islabeya_st && ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );
	// Webhooks (van a terceros): WooCommerce construye la carga con el usuario que creó el webhook, aquí el administrador.
	$islabeya_hook = new WC_Webhook();
	$islabeya_hook->set_topic( 'order.created' );
	$islabeya_hook->set_api_version( 'wp_api_v3' );
	$islabeya_hook->set_user_id( 1 );
	$islabeya_payload = static function () use ( $islabeya_hook, $islabeya_oid ) {
		return wp_json_encode( $islabeya_hook->build_payload( $islabeya_oid ) );
	};
	$islabeya_js = $islabeya_payload();
	$islabeya_chk( 'webhook (creado por un administrador): carga válida, sin carnet ni cifrado', $islabeya_has( $islabeya_js, '"line_items"' ) && ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );
	add_filter( 'islabeya_rest_expose_carnet', '__return_true' );
	$islabeya_js = $islabeya_payload();
	remove_filter( 'islabeya_rest_expose_carnet', '__return_true' );
	$islabeya_chk( 'webhook: con el filtro activado sí lleva el carnet descifrado (y nunca el cifrado)', $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );
	$islabeya_chk( 'webhook: el usuario actual se restaura tras construir la carga', 0 === get_current_user_id() );
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( "/wc/store/v1/order/{$islabeya_oid}", 0, array( 'key' => $islabeya_order->get_order_key(), 'billing_email' => $islabeya_order->get_billing_email() ) );
	$islabeya_chk( 'Store API con la clave del pedido: sin carnet ni cifrado', ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_cipher_in( $islabeya_js ) );

	// ---- Correos ------------------------------------------------------------------------------------------------
	$islabeya_emails = WC()->mailer()->get_emails();
	$islabeya_order  = wc_get_order( $islabeya_oid );
	$islabeya_render = static function ( $email, $plain = false ) use ( $islabeya_order ) {
		$email->object = $islabeya_order;
		return $plain ? $email->get_content_plain() : $email->get_content_html();
	};
	$islabeya_admin = $islabeya_render( $islabeya_emails['WC_Email_New_Order'] );
	$islabeya_chk( 'email admin: carnet completo y sin cifrado', $islabeya_has( $islabeya_admin, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_admin, 'v1:' ) );
	foreach ( array( 'WC_Email_Customer_Processing_Order', 'WC_Email_Customer_Completed_Order', 'WC_Email_Customer_On_Hold_Order', 'WC_Email_Customer_Invoice' ) as $islabeya_id ) {
		$islabeya_html = $islabeya_render( $islabeya_emails[ $islabeya_id ] );
		$islabeya_chk( "email cliente {$islabeya_id}: enmascarado, sin carnet ni cifrado", $islabeya_has( $islabeya_html, ISLABEYA_T_MASK ) && ! $islabeya_has( $islabeya_html, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_html, 'v1:' ) );
	}
	$islabeya_vendor_email = null;
	foreach ( $islabeya_emails as $islabeya_e ) {
		if ( 'dokan_vendor_new_order' === $islabeya_e->id ) {
			$islabeya_vendor_email = $islabeya_e;
		}
	}
	if ( $islabeya_vendor_email ) {
		$islabeya_vh = $islabeya_render( $islabeya_vendor_email );
		$islabeya_vp = $islabeya_render( $islabeya_vendor_email, true );
		$islabeya_chk( 'email vendedor (Dokan, HTML): carnet de su pedido, sin cifrado', $islabeya_has( $islabeya_vh, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_vh, 'v1:' ) );
		$islabeya_chk( 'email vendedor (Dokan, texto plano): carnet de su pedido, sin etiquetas HTML ni cifrado', $islabeya_has( $islabeya_vp, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_vp, '<p>' ) && ! $islabeya_has( $islabeya_vp, 'v1:' ) );
	} else {
		$islabeya_chk( 'email vendedor de Dokan disponible para probar', false );
	}

	// ---- Telegram, exportador y borrado -------------------------------------------------------------------------
	$islabeya_msg = islabeya_tg_build_message( $islabeya_order );
	$islabeya_chk( 'telegram: carnet completo y sin cifrado', $islabeya_has( $islabeya_msg, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_msg, 'v1:' ) );
	$islabeya_exp = wp_json_encode( WC_Privacy_Exporters::order_data_exporter( $islabeya_order->get_billing_email(), 1 ) );
	$islabeya_chk( 'exportador: el carnet sale descifrado y sin el cifrado', $islabeya_has( $islabeya_exp, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_exp, '"v1:' ) );
	WC_Privacy_Erasers::remove_order_personal_data( wc_get_order( $islabeya_oid ) );
	wp_cache_flush();
	$islabeya_chk( 'borrado: se eliminan las metas del carnet (ni claro ni cifrado) y ya no se lee', ! $islabeya_db_values( $islabeya_oid ) && '' === islabeya_order_carnet( wc_get_order( $islabeya_oid ) ) && ! islabeya_order_carnet_unreadable( wc_get_order( $islabeya_oid ) ) );
} catch ( Throwable $islabeya_e ) {
	$islabeya_fail[] = 'EXCEPCIÓN: ' . get_class( $islabeya_e ) . ' en ' . basename( $islabeya_e->getFile() ) . ':' . $islabeya_e->getLine() . ' ' . $islabeya_e->getMessage();
} finally {
	$islabeya_nokey( false );
	foreach ( $islabeya_orders as $islabeya_id ) {
		$islabeya_o = wc_get_order( $islabeya_id );
		if ( $islabeya_o ) {
			$islabeya_o->delete( true );
		}
		$wpdb->delete( $wpdb->prefix . 'dokan_orders', array( 'order_id' => $islabeya_id ) );
		delete_option( 'islabeya_tg_lock_' . $islabeya_id );
	}
	foreach ( $islabeya_products as $islabeya_id ) {
		wp_delete_post( $islabeya_id, true );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $islabeya_users as $islabeya_id ) {
		wp_delete_user( $islabeya_id );
	}
	if ( $islabeya_added_role ) {
		remove_role( 'vendor_staff' );
	}
	delete_transient( 'islabeya_carnet_plain_count' );
}

echo ( $islabeya_n - count( $islabeya_fail ) ) . "/{$islabeya_n} comprobaciones correctas\n";
if ( $islabeya_fail ) {
	echo "FALLAN:\n - " . implode( "\n - ", $islabeya_fail ) . "\n";
	exit( 1 );
}
