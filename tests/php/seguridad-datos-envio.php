<?php
/**
 * Auditoría de seguridad del carnet y los datos de envío: correos (admin completo, cliente enmascarado), Telegram
 * (completo, sin token en logs, una sola vez), meta privada, REST, vistas del cliente y exportador/borrado. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/seguridad-datos-envio.php
 * Crea pedidos, productos y usuarios de prueba y los borra al acabar. No envía correos ni llama a Telegram (los intercepta)
 * y no imprime datos personales: solo el nombre de cada comprobación.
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

const ISLABEYA_T_CARD  = '90010112345';
const ISLABEYA_T_MASK  = '••••••••345';
const ISLABEYA_T_TOKEN = '123456789:AAFakeTokenForTestsOnly_0123456789abcdef';

if ( ! defined( 'ISLABEYA_TELEGRAM_TOKEN' ) ) {
	define( 'ISLABEYA_TELEGRAM_TOKEN', ISLABEYA_T_TOKEN );
	define( 'ISLABEYA_TELEGRAM_CHAT_ID', '-100111' );
	define( 'ISLABEYA_TELEGRAM_CHAT_ID_PERSONAL', '222' );
}

// Nada sale de verdad: ni correo ni Telegram. Se registra cada llamada a la API.
$islabeya_calls = array();
$islabeya_mode  = 'ok';
$islabeya_mid   = 100;
add_filter( 'pre_wp_mail', '__return_true' );
add_filter(
	'pre_http_request',
	static function ( $pre, $args, $url ) use ( &$islabeya_calls, &$islabeya_mode, &$islabeya_mid ) {
		if ( false === strpos( $url, 'api.telegram.org' ) ) {
			return $pre;
		}
		$islabeya_calls[] = array(
			'url'  => $url,
			'args' => $args,
			'body' => json_decode( $args['body'], true ),
		);
		if ( 'neterr' === $islabeya_mode ) {
			return new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 5000 ms for ' . $url );
		}
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode( array( 'ok' => true, 'result' => array( 'message_id' => ++$islabeya_mid ) ) ),
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'cookies'  => array(),
			'filename' => null,
		);
	},
	10,
	3
);
// Los avisos automáticos de estado no interfieren: el test llama a Telegram a mano.
remove_action( 'woocommerce_new_order', 'islabeya_tg_on_new_order', 10 );
remove_action( 'woocommerce_order_status_changed', 'islabeya_tg_on_status_change', 10 );

$islabeya_users    = array();
$islabeya_orders   = array();
$islabeya_products = array();
$islabeya_mkuser   = static function ( $role ) use ( &$islabeya_users ) {
	$id = wp_insert_user(
		array(
			'user_login' => 'sec_' . wp_generate_password( 8, false ),
			'user_pass'  => wp_generate_password( 20 ),
			'user_email' => 'sec_' . wp_generate_password( 8, false ) . '@example.test',
			'role'       => $role,
		)
	);
	$islabeya_users[] = $id;
	return $id;
};
$islabeya_mkproduct = static function ( $author ) use ( &$islabeya_products ) {
	$p = new WC_Product_Simple();
	$p->set_name( 'Producto seguridad test' );
	$p->set_regular_price( '10' );
	$p->set_status( 'publish' );
	$id = $p->save();
	wp_update_post( array( 'ID' => $id, 'post_author' => $author ) );
	$islabeya_products[] = $id;
	return wc_get_product( $id );
};
$islabeya_mkorder = static function ( $customer, $product, $status = 'processing', $name = 'Dest' ) use ( &$islabeya_orders ) {
	$o = wc_create_order( array( 'customer_id' => $customer ) );
	$o->add_product( $product, 1 );
	$o->set_billing_first_name( $name );
	$o->set_billing_last_name( 'Comprador' );
	$o->set_billing_email( 'sec_buyer_' . wp_generate_password( 6, false ) . '@example.test' );
	$o->set_billing_phone( '+5351234567' );
	$o->set_shipping_first_name( 'Destino' );
	$o->set_shipping_last_name( 'Natario' );
	$o->set_shipping_address_1( 'Calle Falsa 123' );
	$o->set_shipping_city( 'Plaza' );
	$o->set_shipping_country( 'CU' );
	$o->set_shipping_phone( '+5355550000' );
	$o->update_meta_data( '_shipping_identity_card', ISLABEYA_T_CARD );
	$o->update_meta_data( '_shipping_carnet', ISLABEYA_T_CARD );
	$o->update_meta_data( '_shipping_house_number', '12B' );
	$o->calculate_totals();
	$o->set_status( $status );
	$o->save();
	$islabeya_orders[] = $o->get_id();
	return $o;
};
$islabeya_has = static function ( $haystack, $needle ) {
	return false !== strpos( (string) $haystack, $needle );
};
$islabeya_rest = static function ( $method, $route, $user, $params = array() ) {
	wp_set_current_user( $user );
	$req = new WP_REST_Request( $method, $route );
	$req->set_query_params( $params );
	$res = rest_do_request( $req );
	wp_set_current_user( 0 );
	return array( $res->get_status(), wp_json_encode( $res->get_data() ) );
};
$islabeya_logfile = islabeya_tg_log_file();
if ( file_exists( $islabeya_logfile ) ) {
	unlink( $islabeya_logfile );
}

try {
	$islabeya_customer = $islabeya_mkuser( 'customer' );
	$islabeya_vendor1  = $islabeya_mkuser( 'seller' );
	$islabeya_vendor2  = $islabeya_mkuser( 'seller' );
	foreach ( array( $islabeya_vendor1, $islabeya_vendor2 ) as $islabeya_v ) {
		update_user_meta( $islabeya_v, 'dokan_enable_selling', 'yes' );
		update_user_meta( $islabeya_v, 'dokan_profile_settings', array( 'store_name' => 'Tienda test ' . $islabeya_v ) );
	}
	$islabeya_product = $islabeya_mkproduct( $islabeya_vendor1 );
	$islabeya_order   = $islabeya_mkorder( $islabeya_customer, $islabeya_product );
	$islabeya_oid     = $islabeya_order->get_id();
	if ( function_exists( 'dokan_sync_insert_order' ) ) {
		dokan_sync_insert_order( $islabeya_oid );
	}

	// ---- Función de máscara -------------------------------------------------------------------------------------
	$islabeya_chk( 'máscara: 11 dígitos -> 8 puntos y 3 últimos', ISLABEYA_T_MASK === islabeya_carnet_mask( ISLABEYA_T_CARD ) );
	$islabeya_chk( 'máscara: vacío', '' === islabeya_carnet_mask( '' ) );
	$islabeya_chk( 'máscara: corto no revela nada', ! preg_match( '/\d/', islabeya_carnet_mask( '123' ) ) );

	// ---- Meta privada y reposo ----------------------------------------------------------------------------------
	$islabeya_order = wc_get_order( $islabeya_oid );
	$islabeya_keys  = array();
	$islabeya_enc   = array();
	foreach ( $islabeya_order->get_meta_data() as $islabeya_m ) {
		if ( $islabeya_has( is_scalar( $islabeya_m->value ) ? $islabeya_m->value : '', ISLABEYA_T_CARD ) ) {
			$islabeya_keys[] = $islabeya_m->key;
		}
		if ( in_array( $islabeya_m->key, islabeya_carnet_meta_keys(), true ) ) {
			$islabeya_enc[] = islabeya_is_encrypted( $islabeya_m->value );
		}
	}
	$islabeya_chk( 'meta: el carnet no está en claro en ninguna meta, solo cifrado en claves con prefijo _', ! $islabeya_keys && $islabeya_enc && ! in_array( false, $islabeya_enc, true ) );
	$islabeya_like = '%' . $wpdb->esc_like( ISLABEYA_T_CARD ) . '%';
	$islabeya_rows = array_merge(
		(array) $wpdb->get_col( $wpdb->prepare( "SELECT meta_key FROM {$wpdb->prefix}wc_orders_meta WHERE meta_value LIKE %s", $islabeya_like ) ),
		(array) $wpdb->get_col( $wpdb->prepare( "SELECT meta_key FROM {$wpdb->postmeta} WHERE meta_value LIKE %s", $islabeya_like ) )
	);
	$islabeya_chk( 'BD: ninguna meta pública con el carnet', ! array_filter( $islabeya_rows, static fn( $k ) => 0 !== strpos( $k, '_' ) ) );
	$islabeya_chk( 'BD: ni opciones ni notas con el carnet', 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_value LIKE %s", $islabeya_like ) ) + (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_content LIKE %s", $islabeya_like ) ) );

	// ---- Correos ------------------------------------------------------------------------------------------------
	$islabeya_emails = WC()->mailer()->get_emails();
	$islabeya_render = static function ( $id, $plain = false ) use ( $islabeya_emails, $islabeya_order ) {
		$e         = $islabeya_emails[ $id ];
		$e->object = $islabeya_order;
		if ( 'WC_Email_Customer_Note' === $id ) {
			$e->customer_note = 'Nota de prueba';
		}
		return $plain ? $e->get_content_plain() : $e->get_content_html();
	};
	$islabeya_admin = $islabeya_render( 'WC_Email_New_Order' );
	$islabeya_chk( 'email admin nuevo pedido: carnet completo', $islabeya_has( $islabeya_admin, ISLABEYA_T_CARD ) );
	$islabeya_chk( 'email admin nuevo pedido: casa, teléfono y dirección', $islabeya_has( $islabeya_admin, '12B' ) && $islabeya_has( $islabeya_admin, '+5355550000' ) && $islabeya_has( $islabeya_admin, 'Calle Falsa 123' ) );
	foreach ( array( 'WC_Email_Cancelled_Order', 'WC_Email_Failed_Order' ) as $islabeya_id ) {
		$islabeya_html = $islabeya_render( $islabeya_id );
		$islabeya_chk( "email admin {$islabeya_id}: carnet completo", $islabeya_has( $islabeya_html, ISLABEYA_T_CARD ) );
	}
	foreach ( array( 'WC_Email_Customer_Processing_Order', 'WC_Email_Customer_Completed_Order', 'WC_Email_Customer_On_Hold_Order', 'WC_Email_Customer_Invoice' ) as $islabeya_id ) {
		$islabeya_html = $islabeya_render( $islabeya_id );
		$islabeya_chk( "email cliente {$islabeya_id}: sin carnet completo", ! $islabeya_has( $islabeya_html, ISLABEYA_T_CARD ) );
		$islabeya_chk( "email cliente {$islabeya_id}: carnet enmascarado y resto de envío", $islabeya_has( $islabeya_html, ISLABEYA_T_MASK ) && $islabeya_has( $islabeya_html, '12B' ) && $islabeya_has( $islabeya_html, 'Calle Falsa 123' ) );
	}
	foreach ( array( 'WC_Email_Customer_Processing_Order', 'WC_Email_Customer_On_Hold_Order', 'WC_Email_Customer_Note', 'WC_Email_Customer_Completed_Order' ) as $islabeya_id ) {
		$islabeya_txt = $islabeya_render( $islabeya_id, true );
		$islabeya_chk( "email cliente texto plano {$islabeya_id}: sin carnet completo", ! $islabeya_has( $islabeya_txt, ISLABEYA_T_CARD ) );
	}
	$islabeya_chk( 'email cliente nota: sin carnet completo (HTML)', ! $islabeya_has( $islabeya_render( 'WC_Email_Customer_Note' ), ISLABEYA_T_CARD ) );
	// Los destinatarios: el correo de administración va al administrador, nunca al cliente.
	$islabeya_new = $islabeya_emails['WC_Email_New_Order'];
	$islabeya_new->object = $islabeya_order;
	$islabeya_chk( 'destinatario admin: no incluye al cliente', ! $islabeya_has( $islabeya_new->get_recipient(), $islabeya_order->get_billing_email() ) );
	$islabeya_chk( 'cabeceras del correo admin: sin CC/BCC (el Reply-To al cliente es de WooCommerce y el correo va solo al administrador)', ! preg_match( '/cc:|bcc:/i', $islabeya_new->get_headers() ) );

	// ---- Dirección formateada según quién mira ------------------------------------------------------------------
	$islabeya_fmt = static function () use ( $islabeya_oid ) {
		return apply_filters( 'woocommerce_order_formatted_shipping_address', array(), wc_get_order( $islabeya_oid ) );
	};
	$islabeya_chk( 'dirección formateada, web pública: sin carnet', empty( $islabeya_fmt()['identity_card'] ) );
	wp_set_current_user( $islabeya_customer );
	$islabeya_chk( 'dirección formateada, cliente en su cuenta: sin carnet', empty( $islabeya_fmt()['identity_card'] ) && ! $islabeya_has( wc_get_order( $islabeya_oid )->get_formatted_shipping_address(), ISLABEYA_T_CARD ) );
	wp_set_current_user( $islabeya_vendor2 );
	$islabeya_chk( 'dirección formateada, vendedor de otra tienda: sin carnet', empty( $islabeya_fmt()['identity_card'] ) );
	wp_set_current_user( $islabeya_vendor1 );
	$islabeya_seller = function_exists( 'dokan_get_seller_id_by_order' ) ? (int) dokan_get_seller_id_by_order( $islabeya_oid ) : 0;
	$islabeya_chk( 'dirección formateada, vendedor del pedido: ve el carnet (decisión pendiente) o no según Dokan', $islabeya_seller === $islabeya_vendor1 ? $islabeya_has( $islabeya_fmt()['identity_card'] ?? '', ISLABEYA_T_CARD ) : true );
	wp_set_current_user( 1 );
	set_current_screen( 'dashboard' );
	$islabeya_chk( 'dirección formateada, administrador en el admin: carnet completo', $islabeya_has( $islabeya_fmt()['identity_card'] ?? '', ISLABEYA_T_CARD ) );
	$GLOBALS['current_screen'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	wp_set_current_user( 0 );
	islabeya_email_audience( 'customer' );
	$islabeya_chk( 'dirección formateada, correo cliente: enmascarado', $islabeya_has( $islabeya_fmt()['identity_card'] ?? '', ISLABEYA_T_MASK ) && ! $islabeya_has( $islabeya_fmt()['identity_card'] ?? '', ISLABEYA_T_CARD ) );
	islabeya_email_audience( '' );

	// ---- Telegram: contenido, una sola vez, formato, límite -----------------------------------------------------
	$islabeya_msg = islabeya_tg_build_message( wc_get_order( $islabeya_oid ) );
	$islabeya_chk( 'telegram: carnet completo y datos de envío', $islabeya_has( $islabeya_msg, ISLABEYA_T_CARD ) && $islabeya_has( $islabeya_msg, '12B' ) && $islabeya_has( $islabeya_msg, 'Calle Falsa 123' ) && $islabeya_has( $islabeya_msg, '5355550000' ) );
	$islabeya_chk( 'telegram: sin enlace del cliente con la clave del pedido', ! $islabeya_has( $islabeya_msg, 'key=wc_order' ) );

	$islabeya_calls = array();
	islabeya_tg_process_notification( array( 'order_id' => $islabeya_oid, 'source' => 'test' ) );
	$islabeya_sends = array_filter( $islabeya_calls, static fn( $c ) => 'sendMessage' === basename( $c['url'] ) );
	$islabeya_chk( 'telegram: un mensaje por chat la primera vez', 2 === count( $islabeya_sends ) );
	$islabeya_first = reset( $islabeya_calls );
	$islabeya_chk( 'telegram: HTTPS, certificado verificado y tiempo corto', 0 === strpos( $islabeya_first['url'], 'https://' ) && true === $islabeya_first['args']['sslverify'] && $islabeya_first['args']['timeout'] <= 10 );
	islabeya_tg_process_notification( array( 'order_id' => $islabeya_oid, 'source' => 'test2' ) );
	$islabeya_sends = array_filter( $islabeya_calls, static fn( $c ) => 'sendMessage' === basename( $c['url'] ) );
	$islabeya_chk( 'telegram: la segunda notificación edita y no reenvía', 2 === count( $islabeya_sends ) && 2 === count( array_filter( $islabeya_calls, static fn( $c ) => 'editMessageText' === basename( $c['url'] ) ) ) );
	$islabeya_chk( 'telegram: cerrojo liberado', false === get_option( 'islabeya_tg_lock_' . $islabeya_oid ) );

	$islabeya_draft = $islabeya_mkorder( $islabeya_customer, $islabeya_product, 'checkout-draft' );
	$islabeya_calls = array();
	islabeya_tg_process_notification( array( 'order_id' => $islabeya_draft->get_id(), 'source' => 'test' ) );
	$islabeya_chk( 'telegram: no notifica borradores', array() === $islabeya_calls );
	$islabeya_calls = array();
	islabeya_tg_process_notification( array( 'order_id' => 99999999, 'source' => 'test' ) );
	$islabeya_chk( 'telegram: no notifica pedidos inexistentes', array() === $islabeya_calls );

	$islabeya_evil = $islabeya_mkorder( $islabeya_customer, $islabeya_product, 'processing', 'Ev*il_[x](http://e.example)' );
	$islabeya_evil->set_customer_note( str_repeat( 'Nota larga. _*[]()~`>#+-=|{}.! ', 400 ) );
	$islabeya_evil->save();
	$islabeya_msg = islabeya_tg_build_message( wc_get_order( $islabeya_evil->get_id() ) );
	$islabeya_chk( 'telegram: el contenido del cliente no inyecta formato', ! $islabeya_has( $islabeya_msg, '[x](http' ) && $islabeya_has( $islabeya_msg, 'Ev\\*il\\_\\[x\\]\\(http' ) );
	$islabeya_chk( 'telegram: mensaje largo recortado bajo 4096 y con el pie intacto', mb_strlen( $islabeya_msg, 'UTF-8' ) <= 4096 && $islabeya_has( $islabeya_msg, 'recortado' ) );

	// ---- Telegram: el token no sale en logs aunque falle la red -------------------------------------------------
	$islabeya_mode = 'neterr';
	$islabeya_tgo  = $islabeya_mkorder( $islabeya_customer, $islabeya_product );
	islabeya_tg_process_notification( array( 'order_id' => $islabeya_tgo->get_id(), 'source' => 'test-neterr' ) );
	$islabeya_log = file_exists( $islabeya_logfile ) ? (string) file_get_contents( $islabeya_logfile ) : '';
	$islabeya_chk( 'log: se registró el fallo de red', $islabeya_has( $islabeya_log, 'Error de red' ) );
	$islabeya_chk( 'log: el token no aparece', ! $islabeya_has( $islabeya_log, ISLABEYA_T_TOKEN ) && ! $islabeya_has( $islabeya_log, 'AAFakeTokenForTestsOnly' ) && ! $islabeya_has( $islabeya_log, '123456789:' ) );
	$islabeya_chk( 'log: no contiene el carnet ni el correo del cliente', ! $islabeya_has( $islabeya_log, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_log, $islabeya_tgo->get_billing_email() ) );
	$islabeya_chk( 'log: fuera de la ruta pública antigua', false === strpos( $islabeya_logfile, '/uploads/telegram-islabeya.log' ) && is_file( dirname( $islabeya_logfile ) . '/.htaccess' ) );
	$islabeya_chk( 'redact: quita tokens con forma de token', ! $islabeya_has( islabeya_tg_redact( 'x https://api.telegram.org/bot987654321:ZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZ/send' ), 'ZZZZZZZZ' ) );
	$islabeya_mode = 'ok';
	$islabeya_chk( 'ajustes: el token solo sale de la constante', ISLABEYA_T_TOKEN === islabeya_tg_get_settings()['bot_token'] );

	// ---- REST ---------------------------------------------------------------------------------------------------
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( 'GET', "/wc/v3/orders/{$islabeya_oid}", 0 );
	$islabeya_chk( 'REST WC sin autenticar: denegado y sin carnet', $islabeya_st >= 401 && ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) );
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( 'GET', "/wc/v3/orders/{$islabeya_oid}", $islabeya_customer );
	$islabeya_chk( 'REST WC como cliente dueño: denegado y sin carnet', $islabeya_st >= 401 && ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) );
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( 'GET', '/wc/v3/orders', $islabeya_customer );
	$islabeya_chk( 'REST WC listado como cliente: denegado y sin carnet', $islabeya_st >= 401 && ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) );
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest(
		'GET',
		"/wc/store/v1/order/{$islabeya_oid}",
		0,
		array(
			'key'           => $islabeya_order->get_order_key(),
			'billing_email' => $islabeya_order->get_billing_email(),
		)
	);
	$islabeya_chk( 'Store API con la clave del pedido: sin carnet', ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) );
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( 'GET', "/wc/v3/orders/{$islabeya_oid}", 1 );
	$islabeya_admin_rest_card = $islabeya_has( $islabeya_js, ISLABEYA_T_CARD );
	$islabeya_chk( 'REST WC como administrador: carnet descifrado y sin su cifrado en meta_data', 200 === $islabeya_st && $islabeya_admin_rest_card && ! $islabeya_has( $islabeya_js, '"v1:' ) && ! $islabeya_has( $islabeya_js, '"v1g:' ) );
	foreach ( array( 'vendor2' => $islabeya_vendor2, 'customer' => $islabeya_customer, 'anon' => 0 ) as $islabeya_who => $islabeya_uid ) {
		list( $islabeya_st, $islabeya_js ) = $islabeya_rest( 'GET', "/dokan/v1/orders/{$islabeya_oid}", $islabeya_uid );
		$islabeya_chk( "REST Dokan como {$islabeya_who}: sin carnet", ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) );
		list( $islabeya_st, $islabeya_js ) = $islabeya_rest( 'GET', "/wc/v3/orders/{$islabeya_oid}", $islabeya_uid );
		$islabeya_chk( "REST WC como {$islabeya_who}: sin carnet", ! $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) );
	}
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( 'GET', "/dokan/v1/orders/{$islabeya_oid}", 1 );
	$islabeya_chk( 'REST Dokan como administrador (pedido de otra tienda): carnet descifrado y sin su cifrado', 200 === $islabeya_st && $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_js, '"v1:' ) );
	list( $islabeya_st, $islabeya_js ) = $islabeya_rest( 'GET', "/dokan/v1/orders/{$islabeya_oid}", $islabeya_vendor1 );
	$islabeya_dokan_owner = array( $islabeya_st, $islabeya_has( $islabeya_js, ISLABEYA_T_CARD ), $islabeya_seller );
	$islabeya_chk( 'REST Dokan como vendedor propietario: carnet descifrado y sin su cifrado', 200 === $islabeya_st && $islabeya_dokan_owner[1] && ! $islabeya_has( $islabeya_js, '"v1:' ) && ! $islabeya_has( $islabeya_js, '"v1g:' ) );

	// ---- Vistas del cliente -------------------------------------------------------------------------------------
	$islabeya_html = wc_get_template_html( 'order/tracking.php', array( 'order' => $islabeya_order ) );
	$islabeya_chk( 'seguimiento: renderiza sin datos personales', '' !== trim( $islabeya_html ) && ! $islabeya_has( $islabeya_html, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_html, 'Calle Falsa' ) && ! $islabeya_has( $islabeya_html, $islabeya_order->get_billing_email() ) );
	$islabeya_html = wc_get_template_html( 'checkout/thankyou.php', array( 'order' => $islabeya_order ) );
	$islabeya_chk( 'confirmación: sin carnet', ! $islabeya_has( $islabeya_html, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_html, ISLABEYA_T_MASK ) );
	global $wp;
	$wp->query_vars['view-order'] = $islabeya_oid;
	wp_set_current_user( $islabeya_customer );
	ob_start();
	wc_get_template( 'myaccount/view-order.php' );
	$islabeya_html = ob_get_clean();
	wp_set_current_user( 0 );
	$islabeya_chk( 'Mi cuenta (view-order): renderiza y sin carnet', '' !== trim( $islabeya_html ) && ! $islabeya_has( $islabeya_html, ISLABEYA_T_CARD ) );
	$islabeya_note = $islabeya_order->add_order_note( 'Nota al cliente', true );
	$islabeya_chk( 'notas del pedido: sin carnet', ! $islabeya_has( get_comment( $islabeya_note )->comment_content, ISLABEYA_T_CARD ) );

	// ---- Exportador y borrado de datos personales ---------------------------------------------------------------
	$islabeya_exp = WC_Privacy_Exporters::order_data_exporter( $islabeya_order->get_billing_email(), 1 );
	$islabeya_chk( 'exportador: incluye el carnet del pedido', $islabeya_has( wp_json_encode( $islabeya_exp ), ISLABEYA_T_CARD ) );
	WC_Privacy_Erasers::remove_order_personal_data( wc_get_order( $islabeya_oid ) );
	$islabeya_after = wc_get_order( $islabeya_oid );
	$islabeya_all   = '';
	foreach ( $islabeya_after->get_meta_data() as $islabeya_m ) {
		$islabeya_all .= is_scalar( $islabeya_m->value ) ? $islabeya_m->value . '|' : '';
	}
	$islabeya_chk( 'borrado: carnet y nº de casa anonimizados', ! $islabeya_has( $islabeya_all, ISLABEYA_T_CARD ) && ! $islabeya_has( $islabeya_all, '12B' ) );
	$islabeya_chk( 'borrado: ya no queda carnet en la BD', 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_orders_meta WHERE meta_value LIKE %s AND order_id = %d", $islabeya_like, $islabeya_oid ) ) );
} catch ( Throwable $islabeya_e ) {
	$islabeya_fail[] = 'EXCEPCIÓN: ' . get_class( $islabeya_e ) . ' en ' . basename( $islabeya_e->getFile() ) . ':' . $islabeya_e->getLine() . ' ' . $islabeya_e->getMessage();
} finally {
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
	if ( file_exists( $islabeya_logfile ) ) {
		unlink( $islabeya_logfile );
	}
}

echo ( $islabeya_n - count( $islabeya_fail ) ) . "/{$islabeya_n} comprobaciones correctas\n";
if ( isset( $islabeya_admin_rest_card ) ) {
	echo 'INFO REST WC como administrador devuelve el carnet: ' . ( $islabeya_admin_rest_card ? 'sí' : 'no' ) . "\n";
}
if ( isset( $islabeya_dokan_owner ) ) {
	echo "INFO REST Dokan como vendedor del pedido (Dokan lo asigna al vendedor 1: " . ( $islabeya_dokan_owner[2] === $islabeya_vendor1 ? "sí" : "no" ) . "): HTTP {$islabeya_dokan_owner[0]}, carnet: " . ( $islabeya_dokan_owner[1] ? 'sí' : 'no' ) . "\n";
}
if ( $islabeya_fail ) {
	echo "FALLAN:\n - " . implode( "\n - ", $islabeya_fail ) . "\n";
	exit( 1 );
}
